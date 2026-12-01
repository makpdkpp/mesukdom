# Architecture Review: Go-live Fixes (Tech Lead) — DRAFT

อ้างอิงจากการอ่านโค้ด ไม่ใช่ผลรันบน production. ใช้เป็น guideline สำหรับ Full Stack/QA และเป็น checklist ตอน code review.

## 1. Tenant scope: fail-closed แต่ system jobs ต้อง explicit
ปัญหา: `BelongsToTenant` global scope ไม่กรองเมื่อ `TenantContext` ว่าง และ `SetCurrentTenant` มี fallback เป็น tenant แรก.
แนวทาง:
- Global scope: ถ้า context ว่าง ให้คืนผลว่าง (`whereRaw('1 = 0')`) หรือ throw ใน local/test; ห้ามอ่านข้ามทุก tenant โดยปริยาย. การสร้าง record ที่ไม่มี tenant ต้อง throw.
- เอา fallback "tenant แรก" ออก ให้ 404/redirect เมื่อหา tenant ไม่ได้.
- งานระบบที่ต้องข้าม tenant (scheduler commands, admin, webhook ที่ resolve tenant เอง) ใช้ API ที่ชัดเจน เช่น `TenantContext::runAs($tenant, fn)` สำหรับรายต่อ tenant และ `Model::withoutTenantScope()`/`forAllTenants()` ที่ตั้งชื่อชัดสำหรับ admin; ห้าม `withoutGlobalScopes()` กระจายทั่ว (ปัจจุบัน tests ใช้มากเพื่อ setup — ยอมรับใน test แต่ไม่ใน app code ที่ไม่ผ่าน review).
- Queue job ต้อง serialize `tenant_id` และ set/clear context ใน `handle()` (ใช้ middleware ของ job + `finally` ล้าง context).
- ต้องทำก่อนเปลี่ยน: ค้นหาการใช้ `withoutGlobalScopes` ใน `app/` และ commands เพื่อจัดกลุ่มเป็น "system explicit" ก่อน เพื่อไม่ให้ scheduler/webhook พัง.
Tests: guest/ไม่มี context อ่านไม่ได้; cross-tenant by ID ได้ 404; scheduler/LINE/Stripe job ยังทำงานครบหลังเปลี่ยน; context ถูกล้างหลัง job.
Risk: การเปลี่ยน fail-closed อาจทำให้ command/job เดิมคืนค่าว่างเงียบ ๆ → ต้องรัน full suite และเพิ่ม test ต่อ command.

## 2. Resident pay-slip POST ต้องผูกลายเซ็น
- ย้าย POST `/resident/invoices/{invoice}/pay-slip` เข้ากลุ่ม `signed` (ฟอร์มใช้ signed route สำหรับ POST ด้วย URL ที่ `URL::signedRoute`/`temporarySignedRoute` แยกจากหน้าแสดง) หรือส่งโทเคนแบบ one-time ที่ตรวจฝั่ง server และผูกกับ invoice + tenant.
- ตรวจว่า invoice อยู่ใน tenant ของลิงก์เสมอ (ไม่เชื่อ public ID อย่างเดียว); `throttle` ต่อ IP/ต่อ invoice; จำกัดขนาด/ชนิดไฟล์; กันส่งซ้ำเมื่อมี pending slip.
- เรียก SlipOK เฉพาะเมื่อผ่านการตรวจข้างต้น และบันทึกผลแบบ idempotent (hash ไฟล์/ref ของสลิป unique).
Tests: ไม่มีลายเซ็น → 403; ลายเซ็นของ invoice อื่น → 403/404; เกิน throttle → 429; สลิปซ้ำ → ไม่สร้าง payment ที่สอง.

## 3. Invoice/payment idempotency และ constraint ใน DB
- ย้ายการเปลี่ยนสถานะ (submit slip, approve, reject, mark paid, Stripe paid) ไปบริการเดียว (เช่น `PaymentService`) ภายใน `DB::transaction` + `lockForUpdate()` บน invoice; ตรวจสถานะภายใน lock ก่อนเขียน.
- Constraints (migration ใหม่ ต้อง reversible, backfill/ตรวจข้อมูลซ้ำก่อนเพิ่ม): unique `(tenant_id, invoice_id, slip_ref/transaction_ref)` สำหรับ payment ที่อ้างอิงภายนอก; unique `(contract_id, billing_month)` สำหรับ invoice รายเดือน และ backfill `billing_month` จาก `due_date`/`created_at` ให้ legacy invoice (แก้ปัญหา SchedulerTest duplicate และการเช็กซ้ำที่อิง `created_at`); FK/ตรวจ `tenant_id` ของ payment ตรงกับ invoice.
- Idempotency key สำหรับ Stripe event อยู่แล้ว (event id unique) — ทำให้ handler ย้อนซ้ำได้ปลอดภัยเมื่อ queued.
- ข้อควรระวัง: การเพิ่ม unique บนข้อมูล production ที่อาจมีซ้ำ → ต้องรัน query ตรวจซ้ำบน staging copy ก่อน และมีแผนแก้ข้อมูล; ทดสอบกับ MySQL ไม่ใช่แค่ SQLite.
Tests: เรียกอนุมัติ/ส่งซ้ำพร้อมกัน (หรือซ้ำ 2 ครั้ง) ได้ payment เดียว; invoice ที่จ่ายแล้วไม่ถูกจ่ายซ้ำ; ออกบิลซ้ำเดือนเดียวกันไม่เกิดแม้ legacy ไม่มี billing_month.

## 4. ข้อเสนอเพิ่มเติมที่ review ต้องจับ
- Stripe webhook: บันทึก event แล้ว dispatch เข้าคิว `stripe` + มี worker (ดู runbook §3) แทน `dispatchSync`; ตอบ 2xx เร็ว.
- Admin: ลบ/ปิด route migrate/rollback บนเว็บใน production และไม่ส่ง trace ลง session.
- Permission matrix owner/staff (policies) ก่อนเพิ่ม role; ChatController/แชตที่ไม่มี route ให้ตัดสินเปิดหรือถอด.
- แยกการเปลี่ยนเป็น PR เล็ก: (1) tenant fail-closed (2) signed pay-slip (3) payment/invoice service+constraints (4) Stripe queued (5) admin/migration/permissions.

## 5. Review checklist ต่อ PR
tenant_id ไม่รับจาก input; มี negative test ข้าม tenant; transaction+lock+constraint ในจุดเงิน; migration reversible และมี backfill note; ไม่มี secret/ข้อมูลลูกค้าใน log; PHPStan/Pint/phpunit เขียว; อัปเดต runbook เมื่อกระทบ ops (worker/cron/env).
