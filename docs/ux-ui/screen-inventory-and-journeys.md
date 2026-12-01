# Screen inventory และ user journeys

## วิธีอ่าน

- **เปิดจริง D/M** = เปิดใน OpenBot browser ที่ desktop/mobile โดยไม่ล็อกอิน; **โค้ด** = พบ route และอ่าน Blade/controller แต่ยังไม่ทดสอบหน้าจอจริง
- รายการนี้นับหน้าที่ผู้ใช้เห็น ไม่ได้นับ POST/PATCH/DELETE เป็นหน้าใหม่; action สำคัญระบุใน journey
- `routes/web.php` เป็น route ของแอป; auth/profile ของ Fortify/Jetstream ดูจาก `php artisan route:list --json` เพิ่มเติม

## Public และ auth

| URL / route | View | สิ่งที่ผู้ใช้ทำ | หลักฐาน |
|---|---|---|---|
| `/` landing | `landing.blade.php` | รู้จักระบบ, ดูภาพรวม, เลือกแพ็กเกจ, เริ่มสมัคร | เปิดจริง D/M |
| `/pricing` pricing | `pricing.blade.php` | เทียบแพ็กเกจ, กำหนดจำนวนห้อง, ไปสมัคร | เปิดจริง D/M |
| `/register` register | `auth/register.blade.php` | กรอกเจ้าของหอ, ชื่อหอ, แพ็กเกจ, บัญชี | เปิดจริง D/M; ทดสอบลิงก์ Trial → `/register?plan=1` |
| `/login` login | `auth/login.blade.php` | เข้าสู่ระบบ | เปิดจริง D/M; ไม่ส่งฟอร์ม |
| `/forgot-password` password.request | `auth/forgot-password.blade.php` | ขออีเมลรีเซ็ตรหัสผ่าน | เปิดจริง D/M; ไม่ส่งฟอร์ม |
| `/reset-password/{token}` password.reset | `auth/reset-password.blade.php` | ตั้งรหัสผ่านใหม่ | โค้ด; ต้องมี token |
| `/email/verify` verification.notice | `auth/verify-email.blade.php` | ยืนยันอีเมล/ขอส่งใหม่ | โค้ด; ต้องล็อกอิน |
| `/two-factor-challenge` two-factor.login | `auth/two-factor-challenge.blade.php` | ใส่รหัส 2FA | โค้ด; ต้องอยู่ใน flow เข้าสู่ระบบ |
| `/user/confirm-password` password.confirm | `auth/confirm-password.blade.php` | ยืนยันรหัสผ่านก่อนงานสำคัญ | โค้ด |
| `/user/profile` profile.show | `profile/show.blade.php` + `profile/*-form.blade.php` | ข้อมูลบัญชี, รหัสผ่าน, 2FA, sessions, ลบบัญชี | โค้ด; ต้องล็อกอิน |

`terms.blade.php` และ `policy.blade.php` มีไฟล์ แต่ `/terms` และ `/policy` เปิดจริงได้ 404 และ route list ไม่แสดงสองหน้านี้; ตรวจ feature/route ก่อนวางลิงก์ในงานสมัคร. ส่วน `welcome.blade.php` เป็น view ที่ยังไม่เห็น route เรียกตรง.

## เจ้าของหอและพนักงาน: tenant portal

ทุกหน้า `/app/*` ด้านล่างต้อง `auth`, `verified`, role owner/staff และ tenant active. หน้างานส่วนใหญ่เพิ่ม `tenant.write`. เปิด `/app/dashboard` โดยไม่ล็อกอินแล้วถูกส่งไป `/login`.

| URL | View | จุดประสงค์ | หลักฐาน |
|---|---|---|---|
| `/app/dashboard` | `dashboard/index.blade.php` | KPI, รายได้, บิลล่าสุด, ทางลัด | โค้ด |
| `/app/room-status` | `dashboard/room-status.blade.php` | ดูผัง/สถานะห้อง | โค้ด |
| `/app/buildings` | `dashboard/buildings.blade.php` | เพิ่ม/แก้อาคาร | โค้ด |
| `/app/rooms` | `dashboard/rooms.blade.php` | เพิ่ม/แก้ห้อง | โค้ด |
| `/app/customers` | `dashboard/customers.blade.php` | ผู้เช่า, LINE link, เอกสาร | โค้ด; ไฟล์มีการแก้ร่วมอยู่ |
| `/app/contracts` | `dashboard/contracts.blade.php` | ผูกผู้เช่ากับห้อง, ค่าเช่า/มัดจำ | โค้ด |
| `/app/utility` | `dashboard/utility.blade.php` | เลือกเดือนและบันทึกน้ำ/ไฟ/ค่าอื่นตามสัญญา | โค้ด |
| `/app/invoices` | `dashboard/invoices.blade.php` | ออกบิล, PDF, resident link, เตือน LINE | โค้ด |
| `/app/payments` | `dashboard/payments.blade.php` | บันทึก/ตรวจสลิป/อนุมัติ/ปฏิเสธ/ใบเสร็จ | โค้ด |
| `/app/repairs` | `dashboard/repairs.blade.php` | กรองและเปลี่ยนสถานะแจ้งซ่อม | โค้ด |
| `/app/broadcasts` | `dashboard/broadcasts.blade.php` | ส่งข้อความและดูประวัติ | โค้ด |
| `/app/line-activity` | `dashboard/line-activity.blade.php` | ดูการเชื่อม LINE/กิจกรรมข้อความ | โค้ด |
| `/app/settings` | `dashboard/settings.blade.php` | PromptPay, LINE OA, ค่าน้ำ/ไฟเริ่มต้น | โค้ด |
| `/app/billing` | `dashboard/billing.blade.php` | แพ็กเกจ/สิทธิ์/ประวัติบิลบริการ | โค้ด |
| `/app/billing/packages` | `dashboard/billing-packages.blade.php` | เลือกแพ็กเกจและจำนวนห้อง | โค้ด |
| `/app/billing/success`, `/app/billing/cancel` | `dashboard/billing-success.blade.php`, `billing-cancel.blade.php` | ผลหลัง checkout | โค้ด |

`/dashboard` เป็น redirect ไป `/app/dashboard`. URL PDF/QR/สลิป/เอกสาร/ใบเสร็จเป็นผลลัพธ์หรือไฟล์ ไม่ใช่หน้ารายการใหม่; ต้องตรวจสิทธิ์และลิงก์จากหน้าที่เปิดไฟล์. `dashboard/chat.blade.php`, `api/index.blade.php`, `api/api-token-manager.blade.php` พบใน views แต่ไม่พบ route หน้าเว็บที่เรียกใน route list รอบนี้; อย่านำไปนับเป็นหน้าพร้อมใช้.

## ผู้ดูแลระบบ platform admin

ทุกหน้า `/admin/*` ต้อง `auth`, `verified`, role super_admin/support_admin. เปิด `/admin` แบบไม่ล็อกอินแล้วถูกส่งไป `/login`. `/admin/profile` ใช้ `profile/show.blade.php` ร่วม.

| URL | View | จุดประสงค์ | หลักฐาน |
|---|---|---|---|
| `/admin` | `dashboard/admin-dashboard.blade.php` | ภาพรวม platform | โค้ด |
| `/admin/tenants` | `dashboard/admin-tenants.blade.php` | ค้นหา/จัดการหอและสถานะ | โค้ด |
| `/admin/packages` | `dashboard/admin-packages.blade.php` | สร้าง/แก้แพ็กเกจ | โค้ด |
| `/admin/cost-settings` | `dashboard/admin-cost-settings.blade.php` | ต้นทุนและค่าบริการ | โค้ด |
| `/admin/platform` | `dashboard/admin.blade.php` | ค่าระบบ Slip/Stripe | โค้ด |
| `/admin/notifications` | `dashboard/admin-notifications.blade.php` | ค่าแจ้งเตือนเริ่มต้น | โค้ด |
| `/admin/platform-line` | `dashboard/admin-platform-line.blade.php` | LINE OA platform และ broadcast | โค้ด |
| `/admin/system-monitor` | `dashboard/admin-system-monitor.blade.php` | สุขภาพระบบ/notification/payment logs | โค้ด |
| `/admin/api-monitor` | `dashboard/admin-api-monitor.blade.php` | ปริมาณ/ข้อผิดพลาด API | โค้ด |
| `/admin/dbmigration` | `dashboard/admin-dbmigration.blade.php` | migration/rollback | โค้ด; ไฟล์มีการแก้ร่วมอยู่ |

## ผู้เช่า: signed link

| URL | View | สิ่งที่ผู้เช่าทำ | หลักฐาน |
|---|---|---|---|
| `/resident/invoices/{invoice}` | `resident/invoice.blade.php` | ดูบิล/QR, แนบสลิป, ดาวน์โหลดใบเสร็จ | โค้ด; ต้องมี signed URL; ไฟล์มีการแก้ร่วมอยู่ |
| `/resident/line/link/{tenant}` | `resident/line-link.blade.php` | ยืนยันรหัสเชื่อมห้องกับ LINE | โค้ด; ต้องมี signed URL |
| `/resident/line/repair/{customer}` | `resident/repair-request.blade.php` | แจ้งซ่อม | โค้ด; ต้องมี signed URL |

## Journeys ที่ต้องทดสอบก่อน pilot

1. **เจ้าของหอเริ่มต้น:** landing/pricing → register (เก็บแพ็กเกจและจำนวนห้อง) → ยืนยันอีเมล → dashboard → settings (ค่ามิเตอร์/PromptPay ตามที่จำเป็น) → buildings → rooms → customers → contracts. แสดงขั้นที่ยังไม่เสร็จและทางไปขั้นต่อไป; ไม่กล่าวว่า onboarding เสร็จจากการสมัครเพียงอย่างเดียว.
2. **ปิดรอบรายเดือน:** utility เลือกเดือน → กรอกหน่วย/ค่าอื่น → ตรวจยอด → invoices สร้างบิลเดือนเดียวกัน → ดู PDF/resident link → ส่ง LINE → payments ตรวจหลักฐาน → อนุมัติหรือปฏิเสธ → ใบเสร็จและสถานะบิล. ต้องแสดงเดือน, ห้อง, ผู้เช่า, ยอด และสถานะทุกจุดที่ตัดสินใจ.
3. **แจ้งซ่อม:** ผู้เช่าเปิด signed link → กรอกเรื่องและรายละเอียด → ทีมเห็นใน `/app/repairs` → รับเรื่อง/กำลังดำเนินการ/เสร็จแล้ว. ต้องแสดงเวลาและสถานะล่าสุด.
4. **Admin:** dashboard → tenants ค้นหา/ดูสถานะ → packages/notifications/platform settings ตามสิทธิ์ → monitors ตรวจผล. คำสั่ง suspend, restore, migration, broadcast เป็นงานเสี่ยง ต้องเห็นผลกระทบและยืนยัน scope ก่อนทำ.
5. **Resident:** ได้ลิงก์บิลที่ลงนาม → เห็นเลขบิล ห้อง ยอด กำหนดชำระ และรายการค่าใช้จ่าย → สแกน QR → แนบสลิป → เห็นสถานะรอตรวจ/อนุมัติ/ถูกปฏิเสธ → ดาวน์โหลดใบเสร็จเมื่ออนุมัติ. อีกทาง: เชื่อม LINE และแจ้งซ่อมจาก signed link.
6. **เจ้าของหอจัดการแพ็กเกจ SaaS:** dashboard/billing → เห็นแพ็กเกจ, วันสิ้นสุดสิทธิ์ และช่วง read-only/billing-only ตามนโยบายที่ PM ยืนยัน → ดูราคาและยอดรวม → checkout → กลับมาเห็นผลที่ตรวจสอบกับ provider แล้ว. Staff ไม่เห็นรายการจัดการ subscription และเปิด URL ตรงไม่ได้. **ต้องยืนยันจุดเริ่มนับ read-only 7 วัน** ก่อนทำ state จริง.

สำหรับ pilot ให้คงการส่งผ่าน LINE; email เป็นทางเลือกและไม่วาง SMS เป็นช่องทาง. Chat Dashboard เลื่อนออกจาก pilot ตาม PM. สิทธิ์ staff ในการอนุมัติเงิน/ลบเอกสารยังรอการตัดสินใจ จึงไม่สมมติสิทธิ์เพิ่มใน wireframe.

**ช่องว่างการตรวจ:** ยังไม่มี account ทดสอบแต่ละ role และ signed links ที่ปลอดภัยสำหรับ dev; จึงยังยืนยันการนำทางหลังล็อกอิน, empty/error state จริง, การอนุญาต และ layout ของ portal/mobile ไม่ได้.

**ข้อจำกัดของ flow ที่ Dev/QA แจ้งระหว่างทำ P0:** ลิงก์ผู้เช่าเปิดใบแจ้งหนี้ได้โดยไม่ต้อง login แต่ GET, POST สลิป และใบเสร็จต้องใช้ signed URL ตาม route ที่กำหนด; เอกสารผู้เช่าเปิดผ่าน endpoint ที่ต้อง login และอยู่ใน tenant เดียวกันเท่านั้น. เมื่อ tenant context ว่างต้องไม่เห็นข้อมูลหอใด. หนึ่งหอ+สัญญา+เดือนบิลต้องไม่เกิดบิลซ้ำ และ payment ที่ pending/approved แล้วต้องกันการส่งซ้ำ. ข้อความนี้เป็นข้อกำหนดร่วมที่ยังรอผล regression tests.
