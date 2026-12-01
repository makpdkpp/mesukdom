# MesukDorm UX/UI baseline — 1 ธันวาคม 2026

รอบนี้เป็นข้อกำหนดการออกแบบก่อน pilot ไม่ใช่การแก้หน้าใช้งานจริง แหล่งข้อมูลคือ `routes/web.php`, `php artisan route:list --json`, Blade ใน `resources/views`, `resources/css/app.css` และการเปิด `http://mesukdom.test` ผ่าน OpenBot browser ที่ desktop 1440×900 และ mobile 390×844 เมื่อ 1 ธันวาคม 2026

เอกสาร:

1. [screen-inventory-and-journeys.md](screen-inventory-and-journeys.md) — ทุกหน้าที่มี route, view ที่ยังไม่ถูก route เรียก, เส้นทางงานหลัก และหลักฐานการเข้าถึง
2. [design-system.md](design-system.md) — ภาษาไทย, สี, ตัวอักษร, ระยะ, ส่วนประกอบ, สถานะ, accessibility และ responsive
3. [screen-backlog.md](screen-backlog.md) — ข้อเสนอรายหน้า, priority และเกณฑ์รับงาน
4. [wireframes.md](wireframes.md) — reference layout desktop/mobile สำหรับ P0/P1 พร้อมข้อกำหนดส่งต่อ Dev

**ขอบเขตหลักฐาน:** เปิดจริงได้เฉพาะ public และ auth ก่อนเข้าสู่ระบบ; `/app/dashboard` และ `/admin` พาไป `/login` จึงยังไม่ได้ทดสอบ workflow หลังล็อกอินหรือข้อมูลจริงของแต่ละ role. หน้าผู้เช่าต้องใช้ signed link ที่ถูกต้อง จึงอ่าน Blade/route เท่านั้น. การระบุปัญหาของหน้ากลุ่มนี้เป็นข้อสังเกตจากโค้ด ไม่ใช่ผล visual QA. ไม่มีการสมัคร, ส่งฟอร์ม, ชำระเงิน หรือเปลี่ยนข้อมูล.

**การส่งต่อ:** รอบแรกแก้เฉพาะ `docs/ux-ui/`. ไฟล์ Blade/controller/route ที่ทีม Dev/QA กำลังแก้เป็นพื้นที่ร่วม; ตรวจ `git status` และคุยกับเจ้าของไฟล์ก่อนนำข้อเสนอนี้ไปทำจริง. PM ยืนยันลำดับ pilot แล้ว; Dev ยังต้องยืนยันข้อจำกัดข้อมูลและ state, QA ผูก acceptance criteria กับ regression ของบิล/ชำระ/สิทธิ์/tenant.

**อัปเดตจาก Mesukdom PM:** ยืนยันลำดับ pilot 5 flow คือ (1) landing→pricing→register, (2) อาคาร/ห้อง→ผู้เช่า/เอกสาร→สัญญา, (3) มิเตอร์→บิล→PDF/ลิงก์ผู้เช่า, (4) signed invoice→สลิป→ตรวจ/อนุมัติ→ใบเสร็จ, (5) เจ้าของหอดูแพ็กเกจ/ชำระ SaaS/สถานะ trial. LINE อยู่ใน pilot, email เป็นทางเลือก, ไม่มี SMS, และ Chat Dashboard เลื่อนออก. PM ระบุช่วง read-only 7 วันแล้ว billing-only; ยังต้องยืนยันจุดเริ่มนับช่วงนี้กับ PM/Tech Lead ก่อนลงมือ. ข้อกำหนดนี้เป็นข้อมูลจาก PM ที่ยังไม่ได้ตรวจหน้าจอหลังล็อกอิน.

**อัปเดตจาก Mesukdom Full Stack/QA (งานยังดำเนินอยู่):** P0 กำลังแก้ tenant context, signed resident link/สลิป, บิลและ payment ซ้ำ, เอกสารผู้เช่าแบบ private และ admin migration safety. UX รอบนี้ยังอยู่ในเอกสารเท่านั้น. QA กำลังเพิ่ม regression tests แต่ยังไม่มีผลทดสอบยืนยัน; production/Plesk ยังไม่ถูกทดสอบ. เกณฑ์ที่ต้องรักษาอยู่ใน `screen-backlog.md` และ `wireframes.md`.
