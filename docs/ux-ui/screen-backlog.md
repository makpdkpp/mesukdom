# ข้อเสนอรายหน้าและเกณฑ์รับงาน

**สถานะ:** Mesukdom PM ยืนยันลำดับ pilot 5 flow: public→สมัคร, ตั้งหอ/ห้อง/ผู้เช่า/สัญญา, มิเตอร์→บิล, resident→ชำระ, owner→แพ็กเกจ SaaS. P0 = ผู้ใช้ทำงานหลักไม่ได้หรือเสี่ยงเข้าใจผิดด้านเงิน/ข้อมูล; P1 = ลดความสับสนและเพิ่มความครบของ flow; P2 = ปรับคุณภาพหลัง flow หลักนิ่ง. สำหรับหน้าที่ไม่ได้เปิดจริง เกณฑ์ด้านหน้าตาเป็น specification ที่ต้องตรวจอีกครั้งด้วย account/signed link. รายละเอียดช่วง read-only 7 วันยังรอยืนยันจุดเริ่มนับ.

## P0 — ก่อน pilot

| หน้า | ปัญหา/ข้อเสนอ | Acceptance criteria |
|---|---|---|
| `/pricing` | เอา copy ภายใน เช่น `Pricing ที่ดูพรีเมียมพอ...`, `tenant`, `product usage`, `featured property` ออกจากหน้าขาย. ซ่อนสถิติ/ชื่อหอจริงที่ยังไม่ใช่หลักฐานน่าเชื่อถือ และแสดงแพ็กเกจโดยราคา/รอบชำระ/จำนวนห้อง/บริการเสริมที่เข้าใจได้ | ผู้ใช้บอกยอดที่ต้องจ่ายและรอบจ่ายของแต่ละแพ็กเกจได้จากการอ่านหน้าเดียว; ไม่มีข้อความเชิง implementation หรือสถิติ 0 ที่ชวนเข้าใจผิด; CTA พาไป `/register` พร้อมแพ็กเกจและจำนวนห้องที่เลือก; 390px ไม่มี page scroll แนวนอน |
| `/` landing | ตัด 3 โครงการ/0 ห้อง/0% จากส่วน social proof จนมีข้อมูลอ้างอิงที่เหมาะสม; ตรวจคำอ้าง `5 นาที`, `ย้าย Excel`, `LINE อัตโนมัติ` กับของที่ใช้ได้จริง; แก้ mobile overflow จาก decorative `signal-dot` | ทุกคำอ้างมีหลักฐานหรือปรับเป็นข้อความที่อธิบายความสามารถจริง; CTA สมัคร/แพ็กเกจใช้งานได้; 360–1440px ไม่มี horizontal scroll ทั้งหน้า |
| `/register` | แปลง `Create Tenant`, `owner account`, `tenant context`, `Dormitory / Tenant Name`, ปุ่ม `Register` เป็นภาษาไทยผู้ใช้; สรุปแพ็กเกจและราคารวมก่อนสมัคร | ผู้ใช้เห็นชื่อหอ, แพ็กเกจ, จำนวนห้อง, รอบจ่ายและยอดก่อนส่ง; เลือกจาก pricing แล้วค่าเดิมอยู่; error ติดฟิลด์และค่ากรอกไม่หาย; ปุ่มระบุ `สร้างบัญชีและเริ่มใช้งาน` |
| `/app/dashboard` | เปลี่ยน quick access เป็น checklist เริ่มต้นเมื่อยังไม่มีข้อมูล; KPI ระบุช่วงเวลาและความหมาย | หอใหม่เห็นขั้นถัดไปตั้งค่าหอ→ห้อง→ผู้เช่า→สัญญา; หอที่มีข้อมูลเห็น KPI พร้อมเดือน/หน่วย/สถานะ; ทางลัดไม่พาไปงานที่ข้อมูลตั้งต้นยังไม่ครบโดยไร้คำอธิบาย |
| `/app/buildings`, `/app/rooms`, `/app/customers`, `/app/contracts` | ทำลำดับเพิ่มข้อมูลสัมพันธ์กันและ empty state ไม่ให้ผู้ใช้ติดทางตัน; เอกสารบัตร/สัญญาเป็นข้อมูลส่วนตัว | เพิ่มอาคารก่อนห้อง, ห้องก่อนสัญญา; หน้าที่ขาด prerequisite มีลิงก์ไปสร้าง; form ระบุ required และข้อผิดพลาด; ไม่แสดง action ลบที่ทำให้ข้อมูลสัมพันธ์พังโดยไม่เตือนผลกระทบ; preview/download เอกสารใช้ endpoint ที่ต้อง login และตรวจ tenant+parent record ไม่สร้าง public URL; ถ้า tenant context ว่างไม่แสดงแถวของหออื่น |
| `/app/utility` | จากตาราง input แนวนอนและศัพท์ Water/Electricity เป็นหน้าเลือกเดือนพร้อมหน่วย/อัตรา/ยอดต่อห้องที่ตรวจได้ | เดือนบิลชัด; แต่ละห้องเห็นค่าที่ใช้และยอดคำนวณ; ค่า 0, ค่าว่าง และ validation แยกกัน; บันทึกแล้วแสดงผลและย้อนตรวจได้; mobile กรอกได้โดยไม่เลื่อนทั้งหน้าแนวนอน |
| `/app/invoices` | แยก `สร้างบิล` กับรายการบิล; เพิ่มเดือนบิลและ preview ยอด, สถานะ, วันที่ครบกำหนด; ไม่ให้เลือก `paid` ตอนสร้างบิลหากยังไม่มี payment ที่ยืนยัน | ผู้ใช้ตรวจห้อง/ผู้เช่า/เดือนบิล/วันครบกำหนด/รายการ/ยอดก่อนสร้าง; วันครบกำหนดไม่ถูกใช้แทนเดือนบิล; หนึ่ง tenant+สัญญา+เดือนบิลไม่มีบิลซ้ำ แม้กดส่งซ้ำ; ถ้าบิลรอบนั้นมีอยู่แล้วแสดงลิงก์ไปบิลเดิม; ส่ง LINE แสดงผลส่งจริงหรือข้อผิดพลาด; resident link ยังเป็น signed URL |
| `/app/payments` | ซ้ำ label สลิป 2 ครั้งจาก Blade; สถานะและ action `Approve/Reject` ต้องอธิบายผลและแยก `รอตรวจ` จาก `ชำระแล้ว` | เลือกบิลที่ยังรับชำระได้ตามกฎ backend; payment pending/approved กันการส่งครั้งที่สองทั้งหน้าและ backend; สลิปแนบครั้งเดียวพร้อมชนิด/ขนาด; ก่อนอนุมัติเห็นบิล/ห้อง/ผู้เช่า/ยอด/ผลตรวจ; กดอนุมัติซ้ำไม่สร้างผลหรือใบเสร็จซ้ำ; rejected มีเหตุผลและทางกลับไปแก้; receipt เฉพาะ approved |
| `/resident/invoices/{invoice}` | ผู้เช่าเห็นบิลภาษาอังกฤษเกือบทั้งหมด; ต้องอ่านยอดและสถานะได้ทันทีบนมือถือ รวมทั้ง QR/สลิป | เปิดจาก signed GET link ได้โดยไม่ login; form ส่งสลิปด้วย signed POST URL เดิมเท่านั้น, ไม่มี unsigned fallback; บน 390px เลขบิล, ห้อง, ยอด, วันครบกำหนด, รายการค่าใช้จ่าย และสถานะอยู่ก่อนฟอร์ม; ลิงก์หมดอายุ/ผิดแสดงทางติดต่อโดยไม่เผยข้อมูล; แนบสลิปแล้วแสดง `รอตรวจสอบ`; ส่งซ้ำระหว่าง pending/approved ไม่สร้าง payment/receipt อีก; approved เท่านั้นที่มี signed receipt link; ไม่มีข้อมูลผู้เช่ารายอื่น |
| `/app/billing`, `/app/billing/packages`, `/app/billing/success`, `/app/billing/cancel` | PM ยืนยัน owner-only subscription และ state read-only 7 วันแล้ว billing-only; หน้าแพ็กเกจต้องแสดงยอดรวม/รอบจ่าย/สิทธิ์. โค้ดปัจจุบันเปิด `/app/billing*` ให้ `owner,staff`, จึงมีช่องว่างเรื่องสิทธิ์ที่ต้องแก้ร่วมกับ backend | Owner เห็นวันสิ้นสุด/ช่วงสิทธิ์/งานที่ยังทำได้ชัด, ยอดรวมก่อน checkout, ผลจ่ายหลัง provider ยืนยัน; staff ไม่เห็นเมนูและเข้า URL ตรงหรือเรียก checkout/portal ไม่ได้; ทดสอบก่อน/ระหว่าง/หลังช่วง read-only 7 วันและ billing-only ตาม timeline ที่ PM/Tech Lead ยืนยัน; success/cancel ไม่สื่อว่าจ่ายสำเร็จก่อนตรวจจริง |

## P1 — เตรียม pilot ให้ใช้งานต่อเนื่อง

| หน้า | ข้อเสนอ | Acceptance criteria |
|---|---|---|
| `/login`, `/forgot-password`, `/reset-password/{token}` | แปล form/button/link และลด aside ที่พูดถึงระบบภายใน; แจ้งขั้นต่อไปของรีเซ็ต | มี label ไทยครบ, error ไม่เปิดเผยว่าบัญชีใดมีอยู่, กลับเข้าระบบ/ขอใหม่ได้, mobile form ไม่ถูกตัด |
| `/email/verify`, `/two-factor-challenge`, `/user/confirm-password`, `/user/profile`, `/admin/profile` | ทำข้อความสถานะ/2FA/recovery เป็นภาษาคนและปลอดภัย | บอกวิธีดำเนินต่อและสถานะส่งอีเมล, code error ชัด, 2FA recovery codes ไม่แสดงโดยไม่จำเป็น, actions สำคัญมีการยืนยันตามระบบ |
| `/app/room-status` | ผังห้องเน้นว่าง/มีผู้เช่า/ต้องจัดการและตัวกรองอาคาร/ชั้น | สถานะทุกห้องมีข้อความไม่ใช้สีล้วน; แตะห้องถึงรายละเอียดที่เกี่ยวข้อง; mobile กรองได้ |
| `/app/repairs`, `/resident/line/repair/{customer}` | ข้อความและสถานะงานซ่อมใช้คำเดียวกัน; เพิ่มผลหลังส่งและเวลาอัปเดต | ผู้เช่าส่งแล้วรู้ว่าเรื่องถูกบันทึก; staff เห็นห้อง/ปัญหา/เวลารับเรื่องและเปลี่ยนสถานะได้; filter `เปิดอยู่` ตรงกับ pending+in progress |
| `/resident/line/link/{tenant}` | อธิบายรหัสเชื่อมห้องและผลลัพธ์ | ระบุว่ารหัสมาจากไหน, error/หมดอายุบอกวิธีขอใหม่, ไม่เปิดเผยข้อมูลห้องก่อนยืนยัน |
| `/app/settings` | แยกตั้งค่าหอทั่วไป, ค่าน้ำไฟ, PromptPay, LINE OA; credentials อยู่ใน advanced section | เจ้าของหอหาอัตราน้ำ/ไฟและ PromptPay ได้ก่อน; secret ไม่แสดงค่าที่บันทึกแล้วเป็น plain text; validation และ test connection มีสถานะชัด; staff เห็นเฉพาะสิทธิ์ที่ backend อนุญาต |
| `/app/line-activity`, `/app/broadcasts` | แยกสถานะเชื่อม LINE กับประวัติส่งและผลส่ง | filter/ประวัติระบุเวลา/ผู้รับ/ผล; ก่อน broadcast เห็นจำนวนผู้รับและข้อความ preview; ไม่กล่าว `ส่งแล้ว` เมื่อยัง queue/fail |

## P2 — หลัง flow หลักเสถียร

| หน้า | ข้อเสนอ | Acceptance criteria |
|---|---|---|
| `/admin` | KPI platform ระบุช่วงเวลาและนิยาม | ตัวเลขไม่ปะปนหอ, ห้อง, รายได้คนละฐาน; เข้า drill-down ได้ |
| `/admin/tenants` | ค้นหา/กรองและแยก suspend/restore/delete ให้ชัด | action แสดงชื่อหอและผลกระทบ; role ที่ไม่มีสิทธิ์ไม่เห็น/ทำไม่ได้ |
| `/admin/packages`, `/admin/cost-settings` | แบบฟอร์มราคา/ต้นทุนแสดงหน่วยและผลต่อแพ็กเกจ | ค่าเงิน/เปอร์เซ็นต์/โควตาไม่สับสน; preview ก่อนบันทึก; validation และค่าเดิมชัด |
| `/admin/platform`, `/admin/platform-line`, `/admin/notifications` | แยก credentials, default policy, broadcast ตามงาน | secret ปิดบัง, broadcast มี preview/scope, การเปลี่ยน default บอกว่ามีผลต่อใคร |
| `/admin/system-monitor`, `/admin/api-monitor`, `/admin/dbmigration` | ช่วยวินิจฉัยและจำกัด action เสี่ยง | เวลาข้อมูลล่าสุด/ช่วงเวลาชัด; error มีแนวทาง; migration/rollback ระบุ scope และผลกระทบก่อนยืนยัน |

## ไม่จัดเป็นหน้า pilot ปัจจุบัน

- `dashboard/chat.blade.php` และ `api/*` มี view แต่ไม่มี route หน้าเว็บใน route list รอบนี้: ตรวจว่าจะใช้จริงก่อนออกแบบเต็ม.
- PM เลื่อน Chat Dashboard ออกจาก pilot; คง LINE เป็นช่องทาง pilot, email เป็นทางเลือก, ไม่มี SMS.
- `terms.blade.php`, `policy.blade.php` มี view แต่ `/terms` และ `/policy` ได้ 404: ตัดสินใจเปิด route/feature ก่อนนำเข้า journey.
- PDF ใบแจ้งหนี้/ใบเสร็จ, QR, สลิป และเอกสารผู้เช่าเป็น artifact/action จากหน้าหลัก: ตรวจ readability, สิทธิ์, การดาวน์โหลดและข้อความผลใน QA ของ journey ที่เกี่ยวข้อง.

## Release gate ร่วมกับ Dev/QA

1. ทุก P0 ที่ deploy แล้วทดสอบ desktop/mobile ของ role ที่เกี่ยวข้องด้วยข้อมูล dev ไม่ใช้ข้อมูลจริง; แยก owner, staff, admin, resident.
2. การสร้างบิลและรับชำระต้องสอดคล้องกฎ duplicate/idempotency, tenant isolation, การอนุมัติ, signed URL และสิทธิ์การดูเอกสาร; UX ไม่เปลี่ยน semantics ของ backend เอง.
3. ผ่าน keyboard, contrast, error/empty/loading, 360–1440px และไม่มี page-level horizontal scroll; ทดสอบลิงก์กลับและสถานะหลัง action จริง.
4. PM ระบุ audit 1 ปีและ owner-only subscription; QA ตรวจสิทธิ์ด้วย URL/action ตรง ไม่อาศัยการซ่อนปุ่มอย่างเดียว. สิทธิ์ staff อนุมัติเงิน/ลบเอกสารยังไม่ตัดสินใจ ต้องไม่เพิ่มสิทธิ์โดยการออกแบบ UI เอง.
5. QA ตรวจ tenant fail-closed (context ว่าง = ไม่มีข้อมูลหอ), signed resident GET/POST/receipt, private document route พร้อม tenant+parent authorization (ข้ามหอ = 404), และ duplicate invoice/payment/receipt. ตรวจผลจริงหลัง Dev/QA เสร็จ; ณ ตอนรับข้อมูลนี้ regression tests ยังอยู่ระหว่างเพิ่มและ Plesk/production ยังไม่ได้ทดสอบ.
