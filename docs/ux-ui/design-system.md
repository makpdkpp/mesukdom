# Design system สำหรับ pilot

## หลักการและสถานะ

ใช้ภาษาเดียวกันตลอด journey และแสดงข้อมูลที่ช่วยตัดสินใจ ณ จุดทำงาน. Public ปัจจุบันใช้โทน sand/amber/teal จาก `components/public-layout.blade.php`; portal ใช้ AdminLTE 3, Bootstrap, Font Awesome จาก `layouts/adminlte.blade.php` จึงยังเป็นสองระบบภาพ. Token ด้านล่างเป็น **ข้อเสนอ** ให้ Dev นำไปผูกกับ CSS/Tailwind/Bootstrap ภายหลัง ไม่ใช่ token ที่ใช้อยู่แล้วทุกหน้า.

## ภาษาและรูปแบบข้อมูล

| ความหมาย | ใช้บนหน้าจอ | หลีกเลี่ยงในข้อความผู้ใช้ |
|---|---|---|
| tenant | หอพัก / โครงการ (เลือกคำตามบริบท) | tenant, tenant context |
| owner/staff | เจ้าของหอ / พนักงาน | owner account, role |
| plan | แพ็กเกจ | plan selection |
| utility | ค่าน้ำค่าไฟ | utility |
| invoice/payment | ใบแจ้งหนี้ / การชำระเงิน | invoice, payment |
| pending/approved/rejected | รอตรวจสอบ / ยืนยันแล้ว / ไม่ผ่านการตรวจสอบ | Pending, Approved, Rejected |
| slip verification | ตรวจสลิปอัตโนมัติ | Slip verification addon |

- ตัวเลขเงิน: `฿1,250.00` หรือ `1,250.00 บาท` แบบเดียวใน portal; อธิบายรอบเป็น `ต่อเดือน` หรือ `ชำระรายปี` ให้ตรงจำนวนที่ต้องจ่ายจริง. วันที่ `1 ธ.ค. 2569` และเดือนบิล `ธันวาคม 2569` ถ้า locale ไทย; ใส่ timezone เมื่อเป็นเวลาระบบ/ประวัติ.
- ปุ่มใช้กริยาและผล: `สร้างใบแจ้งหนี้`, `บันทึกค่าน้ำค่าไฟ`, `ยืนยันการชำระเงิน`; การกระทำเสี่ยงใช้ `ระงับหอพัก…` และแสดงชื่อเป้าหมายก่อนยืนยัน.
- ข้อความช่วย: บอกผลต่อผู้ใช้ ไม่บอก implementation. ตัวอย่าง `เลือกจำนวนห้องที่ต้องการใช้ ระบบจะแสดงราคารวมก่อนสมัคร`; ข้อผิดพลาด `จำนวนห้องต้องไม่น้อยกว่า 10 ห้อง`.
- หลีกเลี่ยงคำอ้างที่ยังตรวจไม่ได้ เช่น `ตั้งค่าเสร็จใน 5 นาที`, `ส่งอัตโนมัติ`, `ย้าย Excel ได้` จนกว่าจะพิสูจน์ flow และข้อมูลรองรับ. ไม่มีหลักฐานพอให้แสดงสถิติ 3 โครงการ/0 ห้องเป็น social proof; ซ่อนทั้งกลุ่มหรือใช้ประโยชน์ที่ตรวจสอบได้.

## Token ที่เสนอ

| Token | ค่า | การใช้ |
|---|---|---|
| `ink` | `#0F172A` | หัวข้อและข้อความหลัก |
| `muted` | `#475569` | คำอธิบาย |
| `surface` | `#FFFFFF` | card/form |
| `canvas` | `#F8FAFC` | พื้น portal |
| `brand` | `#B45309` | primary action บนพื้นขาว |
| `brand-soft` | `#FFF7ED` | พื้นเน้น |
| `teal` | `#0F766E` | ผลสำเร็จ/ข้อมูลสนับสนุนเมื่อไม่สื่อสถานะจ่ายเงิน |
| `error` | `#B42318` | ผิดพลาด/การปฏิเสธ |
| `warning` | `#92400E` | รอตรวจ/ครบกำหนด |
| `border` | `#CBD5E1` | เส้น input/card |
| `focus` | `#0F766E` + outline 3px | focus keyboard |

สีทุกคู่ข้อความ/พื้นต้องผ่าน WCAG AA: ข้อความปกติ ≥4.5:1, ข้อความใหญ่ ≥3:1. สีสถานะต้องมีคำกำกับและ icon/รูปแบบร่วม ไม่ใช้สีล้วน. เก็บ amber อ่อนของ public ได้ แต่ห้ามใช้ amber อ่อนเป็นข้อความบนพื้นขาว. ตรวจ contrast จริงเมื่อ Dev ผูก token.

## ตัวอักษรและระยะ

- ภาษาไทย: `Noto Sans Thai`, `Sarabun`, sans-serif; ตัวเลข/Latin ใช้ `Manrope` เป็นทางเลือก. ปัจจุบัน public โหลด Manrope/Space Grotesk และ portal รับ AdminLTE; ต้องทดสอบการตัดบรรทัดไทยก่อนเปลี่ยน. หัวข้อไทยไม่ใช้ Space Grotesk เป็น font หลัก.
- ขนาด: body 16px/line-height 1.6; helper 14px/1.5; H1 32–40 desktop, 28–32 mobile; H2 24–28; H3 20–22. ตารางอ่านได้อย่างน้อย 14px. น้ำหนัก 400/600/700.
- ระยะ 4px base: 4, 8, 12, 16, 24, 32, 48, 64. ระหว่าง label กับ control 8; ระหว่างฟิลด์ 16–24; card padding 24 desktop / 16 mobile; section 48–64 desktop / 32 mobile.
- ความกว้าง: content max 1200px; form max 640px; บรรทัดคำอธิบาย max 65–75 ตัวอักษรโดยประมาณ. ปุ่ม/ช่องกรอกสูงขั้นต่ำ 44px; touch target อย่างน้อย 44×44px.

## Components และ states

| Component | ข้อกำหนด |
|---|---|
| App shell | บอกหอพักปัจจุบันและ role แบบภาษาไทย; navigation ตามงาน `ภาพรวม`, `ห้องและผู้เช่า`, `บิลและชำระ`, `สื่อสาร`, `ตั้งค่า`; แสดง active item และ breadcrumb เมื่อเข้าหน้าย่อย |
| Page header | H1 หนึ่งอัน, คำอธิบาย 1 บรรทัด, primary action 1 อัน, เดือน/หอพักถ้าเกี่ยวกับข้อมูลตามรอบ |
| Form field | label ผูก `for/id`, required บอกชัด, helper สั้น, inline error อยู่ติดฟิลด์, ค่าที่กรอกยังอยู่หลัง validation fail |
| Data list/table | ค้นหา/กรอง, จำนวนผล, header ชัด, จัดตัวเลขขวา, action เป็นข้อความ, mobile แปลงเป็น card ตามลำดับข้อมูล ไม่บังคับเลื่อนแนวนอนทั้งหน้า |
| Status badge | ไทย + ความหมาย: `ร่าง`, `ส่งแล้ว`, `เกินกำหนด`, `ชำระแล้ว`; payment เพิ่ม `รอตรวจสอบ`, `ยืนยันแล้ว`, `ไม่ผ่าน` |
| Empty state | บอกสาเหตุที่เป็นไปได้และ action ถัดไป เช่น `ยังไม่มีห้องพัก` → `เพิ่มห้องแรก`; ถ้าตัวกรองทำให้ว่างให้ `ล้างตัวกรอง` |
| Feedback | หลังบันทึกแจ้งผล/ข้อมูลอ้างอิง; pending ไม่ใช้ข้อความที่ชวนเข้าใจว่าอนุมัติแล้ว; error ระบุวิธีแก้; loading ป้องกันส่งซ้ำและมีข้อความ `กำลังบันทึก…` |
| Dialog | งานลบ/ปฏิเสธ/ระงับ/ส่ง broadcast แสดงเป้าหมาย, ผลกระทบ, ปุ่มกลับ, ปุ่มยืนยันที่ตั้งชื่อ action; โฟกัสอยู่ใน dialog และคืนโฟกัสเมื่อปิด |

### States ที่ต้องมีในทุกงาน P0

Default, hover, keyboard focus, disabled, loading, success, validation error, network/server error, empty data, empty filter, และ permission denied. งานการเงินเพิ่ม pending review, approved, rejected, duplicate submission และ stale data (สถานะเปลี่ยนโดยผู้อื่น). ไม่ให้ UI เรียกสถานะ `ชำระแล้ว` ก่อน backend ยืนยัน.

## Responsive และ accessibility

- Breakpoint ตรวจจริง: mobile 360/390, tablet 768, desktop 1280/1440. ที่ mobile ต้องไม่มี page-level horizontal scroll; card/table อาจมี scroll ภายในเฉพาะเมื่อข้อมูลแปลงไม่ได้ และต้องบอกว่ามีคอลัมน์เพิ่ม.
- Navigation mobile ใช้ปุ่มเมนูที่มี accessible name, `aria-expanded` และปิดได้ด้วย Escape; CTA สำคัญต้องยังมองเห็น. Dialog/accordion/tooltip ใช้ keyboard ได้; ลำดับ tab ตามการอ่าน.
- HTML `lang="th"` สำหรับหน้าภาษาไทย. `layouts/adminlte.blade.php` และ `resident/invoice.blade.php` ปัจจุบันเป็น `lang="en"` จากโค้ด; ปรับเมื่อทำจริง.
- ใช้ `h1` หนึ่งต่อหน้าและลำดับ h2/h3 ตามโครง ไม่ใช้ heading แทนขนาด. Icon มีข้อความหรือ `aria-label`; decorative icon `aria-hidden`.
- ข้อผิดพลาดเชื่อม `aria-describedby`/`aria-invalid`; summary ด้านบนพาไปฟิลด์แรก. สถานะหลังส่งฟอร์มใช้ live region ที่ไม่ขัดกับ focus. ใบแจ้งหนี้/QR มีข้อความยอดและวิธีชำระเป็นข้อความอ่านได้.
- `prefers-reduced-motion` มีใน public layout แล้ว; portal และ mockup ที่นำไปทำจริงต้องรักษาแนวนี้.

## สิ่งที่ต้องตรวจขณะ implement

1. Contrast จริงทุก state, zoom 200%, keyboard-only, screen reader อย่างน้อยหนึ่งตัว, และตัวอักษรไทยเมื่อโหลด font ไม่ได้.
2. 360/390/768/1440: ไม่มีข้อมูลหรือปุ่มหลักถูกตัด; modal และตารางเลื่อน/โฟกัสได้.
3. รูปแบบจำนวนเงิน/เดือน/สถานะสอดคล้อง backend และเอกสาร PDF/LINE; QA ตรวจข้อความที่ยืนยันชำระเงินจริง.
