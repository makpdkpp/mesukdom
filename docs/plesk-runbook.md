# Plesk Staging/Production Runbook (DRAFT)

สถานะ: ร่าง ใช้ได้หลังยืนยันความสามารถของ hosting จริง. ทุกรายการที่ติดป้าย **[CONFIRM]** ต้องตรวจจาก Plesk/hosting จริง ห้ามอนุมานจากเครื่อง dev (Laragon/SQLite).
ห้ามใส่ค่า secret, `.env` หรือรหัสผ่านในเอกสารนี้หรือใน git.

## 0. หลักการ
- Dev (`C:\laragon\www\mesukdom`) ≠ staging ≠ production. ผล phpunit (SQLite :memory:) ไม่ยืนยันพฤติกรรม MySQL, Redis, cron หรือ Plesk.
- Migration รันตอน deploy เท่านั้น (ไม่ผ่าน admin web). ใช้ staging ที่ DB เป็นชนิดเดียวกับ production ก่อนเสมอ.
- Stripe: staging ใช้ test key เท่านั้น; live key ตั้งใน production หลังผ่าน gate.

## 1. Preflight (ทำบน staging ก่อน แล้วทำซ้ำบน production)

| # | หัวข้อ | สิ่งที่ตรวจ | ผ่านเมื่อ |
|---|---|---|---|
| 1 | PHP | เวอร์ชันที่เลือกได้ใน Plesk **[CONFIRM]** | >= 8.3 (composer.json `php: ^8.3`) |
| 2 | Extensions | `php -m` ครอบ ctype, curl, dom, fileinfo, gd (หรือ imagick), intl, mbstring, openssl, pdo_mysql, tokenizer, xml, zip, bcmath **[CONFIRM]**; `composer check-platform-reqs` | ไม่มี missing |
| 3 | Document root | ชี้ที่ `.../public` เท่านั้น **[CONFIRM]** | เปิด `/.env`, `/storage/logs/laravel.log`, `/vendor/` ผ่านเว็บแล้วได้ 403/404 |
| 4 | Writable | `storage/`, `bootstrap/cache/` เขียนได้ด้วย user ของ subscription; `php artisan storage:link` | อัปโหลดสลิป/เอกสารทดสอบได้ |
| 5 | MySQL/MariaDB | เวอร์ชัน, utf8mb4, user สิทธิ์เฉพาะ DB นี้ **[CONFIRM]** | `php artisan migrate --force` บน staging ผ่านครบ, ไม่มี error unique/lock |
| 6 | Env/secrets | ตั้งผ่าน Plesk (Laravel toolkit/ไฟล์นอก webroot สิทธิ์จำกัด) **[CONFIRM]**; `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` แยกต่อ environment | ไม่มี secret ใน git/ไฟล์ใน webroot |
| 7 | Cron / scheduler | Plesk Scheduled Tasks เรียก `php /path/artisan schedule:run` ทุกนาที **[CONFIRM ความถี่ขั้นต่ำของแพ็กเกจ]** | `php artisan schedule:list` ตรงกับ routes/console.php; ทดสอบ command ใน staging เห็นผล |
| 8 | Queue / LINE worker | ดู §3 **[CONFIRM]** | job ทดสอบถูก process; failed jobs มองเห็น |
| 9 | Redis | LINE worker ใช้ connection `line-redis` (deploy/supervisor) และ predis ถูก require ไว้ **[CONFIRM ว่ามี Redis]** | ถ้าไม่มี Redis ต้องเปลี่ยน connection เป็น database และทดสอบใหม่ (เป็นการเปลี่ยน config → ผ่าน Full Stack/QA ก่อน) |
| 10 | Stripe sync | webhook URL เป็น https, ตั้ง signing secret ตาม environment, ทดสอบ event ด้วย Stripe test mode/CLI; Stripe webhook ตอนนี้ dispatchSync (ดู architecture review) | event ทดสอบ 1 ตัวประมวลผลสำเร็จ, ส่งซ้ำไม่ซ้ำผล |
| 11 | SSL | ใบรับรองที่ Plesk ออกให้/ต่ออายุอัตโนมัติ **[CONFIRM]**, redirect http→https | webhook LINE/Stripe เรียกผ่าน https ได้ |
| 12 | Backup/restore | Plesk Backup Manager: ตารางเวลา, ที่เก็บนอกเซิร์ฟเวอร์ **[CONFIRM]**; ครอบ DB + `storage/app` (สลิป/เอกสาร) | restore drill บน staging สำเร็จ 1 ครั้ง, บันทึก RPO/RTO จริง |
| 13 | Logs | ตำแหน่ง Laravel log, Plesk access/error log, การหมุน log, ช่องทางแจ้งเตือน **[CONFIRM]** | log ไม่มีข้อมูลลูกค้า/secret; ตั้ง alert ขั้นต่ำสำหรับ 5xx และ failed jobs |
| 14 | Rollback | มี release/โค้ดก่อนหน้า + backup DB ก่อน deploy | ซ้อม rollback บน staging 1 ครั้ง |

## 2. Deploy checklist (ทุกครั้ง)
1. แจ้ง on-call, ยืนยัน backup ล่าสุด (DB + storage) และจดเลข commit/release ปัจจุบัน.
2. เปิด maintenance: `php artisan down` (ระบุ secret bypass ถ้าต้องการ).
3. สำรอง DB + storage ทันทีก่อนเปลี่ยน.
4. อัปเดตโค้ด (git pull tag/release); `composer install --no-dev --optimize-autoloader`; build asset ถ้าไม่ได้ commit (`npm ci && npm run build` บน build host).
5. `php artisan migrate --force` (ตรวจ migration ที่ทำลายข้อมูลล่วงหน้า; backfill เช่น `billing_month` ต้องรันตามขั้นตอนที่ Full Stack ระบุ).
6. `php artisan config:cache && route:cache && view:cache`.
7. restart queue worker: `php artisan queue:restart`.
8. `php artisan up`; smoke test: หน้า landing, login owner, หน้าใบแจ้งหนี้, ลิงก์ resident (signed), webhook ทดสอบ, queue ว่าง/ไม่มี failed ใหม่.
9. เฝ้าดู log 30 นาที; บันทึกผลใน release note.

## 3. Queue และ LINE worker บน Plesk
ที่ repo มี Supervisor ตัวอย่างใน `deploy/supervisor/` (path `/var/www/mesukdome`, user `www-data` — **ตรวจ path/ชื่อและ user ให้ตรงกับ hosting จริง**). ตัวเลือกตามความสามารถ hosting **[CONFIRM]**:
- A. มี root/VPS: ใช้ Supervisor/systemd ตามตัวอย่าง (worker: `queue:work line-redis --queue=line`, scheduler: `schedule:work` หรือ cron `schedule:run`).
- B. shared hosting ไม่มี process ถาวร: ใช้ Plesk cron เรียก `queue:work --stop-when-empty --queue=line,stripe` ทุกนาที (ความหน่วงสูงขึ้น; ต้องยอมรับได้กับ LINE) และใช้ QUEUE_CONNECTION=database. ห้ามใช้ทางนี้ถ้า hosting ห้าม process ยาว.
- ต้องมี worker สำหรับ queue `stripe` ด้วย เมื่อ Stripe webhook ถูกเปลี่ยนเป็น queued (ปัจจุบันตัวอย่าง Supervisor ไม่มี).
- ตั้ง `--max-time`, ตรวจ `failed_jobs` และแจ้งเตือนเมื่อมีรายการ.

## 4. Acceptance gates
**ก่อน Pilot (1–3 tenant):** P0 ปิดและมี negative tests เขียว (tenant fail-closed, resident pay-slip signed, duplicate payment/invoice); full phpunit บน dev เขียว (รวมแก้ SchedulerTest duplicate และตัดสินเรื่อง ChatDashboard); migrate ผ่านบน staging MySQL; preflight §1 ผ่านทุกข้อบน staging; restore drill ผ่าน; webhook LINE/Stripe ทดสอบบน staging ผ่าน; ไม่มี admin migrate route; มีชื่อ on-call.
**ก่อนเปิดเต็ม:** pilot ≥2 รอบบิลไม่มี P0/P1; ยอดตรงกับ Stripe/ธนาคาร; restore drill จับเวลา; monitoring/alert ทำงาน; permission matrix owner/staff มี tests; Stripe live ผ่านการทดสอบจริง 1 รายการที่ผู้ใช้อนุมัติ.

## 5. Rollback
- Trigger: ข้อมูลข้าม tenant, payment ผิด/ซ้ำ, 5xx ต่อเนื่อง, webhook ล้มเหลวต่อเนื่อง, migration ผิดพลาด.
- โค้ดอย่างเดียว: ย้อนไป release ก่อนหน้า + `composer install` + clear/rebuild cache + `queue:restart`.
- มี migration/ข้อมูลเปลี่ยน: `down` → คืน DB จาก backup ก่อน deploy (ยอมรับว่าข้อมูลหลัง backup หาย; ตรวจ payment ที่เกิดระหว่างนั้นกับ Stripe/ธนาคาร) → คืนโค้ด → `up` → smoke test.
- ห้าม rollback ผ่านหน้าเว็บ admin.

## 6. สิ่งที่ต้องรู้จาก hosting จริง
เวอร์ชัน PHP/extensions ที่เปิดได้; แพ็กเกจรองรับ SSH/Composer/Node หรือไม่; ชนิด/เวอร์ชัน DB; มี Redis หรือไม่; รองรับ process ถาวร (Supervisor) หรือเฉพาะ cron และความถี่ขั้นต่ำ; ขีดจำกัดการเขียน/ขนาดอัปโหลด; นโยบาย backup/ที่เก็บ/RPO/RTO; การเข้าถึง log และ alert; outbound access ไป LINE/Stripe/SlipOK; ผู้ดูแลและช่องทางติดต่อ hosting.
