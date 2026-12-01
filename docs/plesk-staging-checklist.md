# Plesk Staging Checklist (DRAFT — ใช้ร่วมกับ docs/plesk-runbook.md)

ป้าย: **[ยืนยันแล้ว]** = ตรวจจากโค้ด/ไฟล์ใน repo แล้ว · **[ต้องถาม hosting]** = ต้องตรวจ/ขอจาก hosting จริง · **[ทำไม่ได้ตอนนี้]** = ยังทำไม่ได้จนกว่ามีสิ่งที่ระบุ
ข้อห้าม: ห้าม deploy จนกว่าเลขายืนยัน · ห้ามแตะ production · ห้ามใส่ secret/.env ในแชตหรือ git · ห้าม migrate กับข้อมูลจริง · ห้ามเปิด Stripe/LINE live

## 1. สร้าง staging บน Plesk
| # | ขั้นตอน | สถานะ |
|---|---|---|
| 1.1 | สร้าง subdomain แยก (demo.meesukdome.com) เป็น subscription/โฟลเดอร์แยกจาก production | ต้องถาม hosting (แพ็กเกจให้สร้างได้ไหม) |
| 1.2 | Document root = `<โฟลเดอร์>/public` เท่านั้น | ต้องถาม hosting; ตรวจเอง: เปิด /.env, /vendor/, /storage/logs/laravel.log ต้องได้ 403/404 |
| 1.3 | PHP >= 8.3 (composer.json `^8.3`; dev ใช้ 8.3.30) | ต้องถาม hosting ว่าเลือกเวอร์ชันได้ |
| 1.4 | SSL ใบรับรอง (Let's Encrypt) + redirect http→https | ต้องถาม hosting; ตรวจเอง: เปิด https ได้ใบรับรองถูก |
| 1.5 | MySQL/MariaDB ฐานข้อมูลใหม่ + user เฉพาะ ชื่อ/รหัสผ่านต่างจาก production (utf8mb4) | ต้องถาม hosting (เวอร์ชัน/จำนวน DB ที่สร้างได้) |
| 1.6 | ปิดการเข้าถึงสาธารณะ/index: ตั้ง robots noindex หรือ basic auth บน staging | ต้องถาม hosting (Plesk Password-protected directories) |

## 2. ตั้งค่า env บน staging (ตั้งผ่าน Plesk/ไฟล์ .env ของ staging เอง — ไม่เปิด .env ของ production)
รายชื่อตัวแปรอ้างอิงจาก .env.example และ config/ **[ยืนยันแล้ว]** ค่า secret ให้ผู้ใช้/hosting กรอกเอง ห้ามส่งในแชต
| ตัวแปร | ค่าสำหรับ staging | หมายเหตุ |
|---|---|---|
| APP_ENV | `staging` (หรือ `production` ถ้าต้องการพฤติกรรมเหมือนจริง) | หมายเหตุ: ปุ่ม migrate บนเว็บถูกปิดเมื่อ APP_ENV=production |
| APP_DEBUG | `false` | |
| APP_KEY | สร้างใหม่ (`php artisan key:generate`) ห้ามใช้ซ้ำกับ production | |
| APP_URL | https://demo.meesukdome.com | ใช้สร้าง signed URL ของ resident/webhook |
| APP_TIMEZONE | Asia/Bangkok (default ใน config/app.php) | [ยืนยันแล้ว] ต้องถาม hosting ว่า server TZ/ cron ตรงกัน |
| DB_CONNECTION/HOST/PORT/DATABASE/USERNAME/PASSWORD | mysql + DB staging ใหม่ | |
| SESSION_DRIVER / CACHE_STORE / QUEUE_CONNECTION | ค่าที่ hosting รองรับ (database ถ้าไม่มี Redis) | ต้องถาม hosting เรื่อง Redis |
| LINE_QUEUE_CONNECTION / LINE_QUEUE / REDIS_* | ใช้ Redis เฉพาะเมื่อมี; ถ้าไม่มีให้ตั้ง connection เป็น database (ต้องให้ Full Stack/QA ยืนยันว่าทำงานก่อน) | worker ตัวอย่างใช้ `line-redis` |
| LOG_CHANNEL / LOG_STACK / LOG_LEVEL / LOG_DAILY_DAYS | `daily` + level warning/info | default เป็น single ไม่หมุน |
| MAIL_MAILER และ MAIL_* | sandbox (Mailpit/Mailtrap) หรือ `log` ห้ามส่งหาผู้เช่าจริง | |
| STRIPE_WEBHOOK_RATE_LIMIT / LINE_WEBHOOK_RATE_LIMIT | ค่า default ได้ | |
| API_MONITOR_* | ตามที่ใช้ | |
| คีย์ Stripe / SlipOK / LINE | ในโค้ดไม่พบ STRIPE_* ใน env (พบเฉพาะ rate limit); มีหน้า admin ตั้งค่า Stripe/SlipOK และ LINE ต่อ tenant/platform เก็บใน DB → ตั้งผ่านหน้า admin ของ staging ด้วยคีย์ **test/sandbox** เท่านั้น หรือเว้นว่างเพื่อไม่ส่งจริง | [ยืนยันแล้ว] จากโค้ด; ต้องให้ผู้ใช้ออก Stripe test key และ LINE channel ทดสอบ (หรือเลือกไม่ทดสอบการส่งจริง) |
| Stripe webhook secret ของ staging | ลงทะเบียน endpoint staging ใน Stripe **test mode** แล้วใช้ signing secret ของ test | ต้องให้ผู้ใช้ทำ |

## 3. ข้อมูลทดสอบ (ห้ามใช้ข้อมูลลูกค้าจริง)
| รายการ | สถานะ |
|---|---|
| Seed: PlanSeeder (แผนบริการ) — ใช้ `php artisan db:seed --class=PlanSeeder` หรือ DatabaseSeeder ตามที่ QA ยืนยัน | [ยืนยันแล้ว] มีไฟล์ seeders/PlanSeeder.php, DatabaseSeeder.php |
| Tenant A และ B อย่างน้อย 2 หอ (ชื่อ/โดเมนสมมติ) แต่ละหอมีอาคาร ห้อง ผู้เช่า สัญญา บิล payment | ทำได้หลังมี staging; QA เตรียมสคริปต์/ขั้นตอนใน test plan |
| บัญชี: owner A, staff A, owner B, support_admin, super_admin (อีเมลสมมติ/โดเมนทดสอบ รหัสผ่านสุ่มแยกต่อบัญชี ส่งผ่านช่องทางปลอดภัย) | ต้องให้ QA/ผู้ใช้สร้าง; ห้ามเก็บรหัสผ่านใน git |
| ผู้เช่าทดสอบ: ลิงก์ resident signed ต่อ tenant ทั้งสองหอ (ทดสอบข้าม tenant ต้อง 403/404) | ทำได้หลังมี staging |
| Anonymize ถ้าคัดลอกข้อมูลจริง: **ไม่แนะนำ** ให้สร้างข้อมูลสังเคราะห์แทน; ถ้าจำเป็นต้องมีสคริปต์ anonymize ชื่อ เบอร์ อีเมล LINE ID เลขบัตร/เอกสาร สลิป ที่ผ่านการตรวจก่อนนำเข้า staging | ทำไม่ได้ตอนนี้ (ยังไม่มีสคริปต์ anonymize และไม่ควรสร้างจนกว่าผู้ใช้อนุมัติแหล่งข้อมูล) |
| ไฟล์ทดสอบ: สลิป/เอกสารตัวอย่างที่ไม่ใช่ข้อมูลจริง | QA เตรียม |

## 4. ตรวจความสามารถ hosting (ตรวจเอง vs ถาม)
| หัวข้อ | วิธีตรวจ | สถานะ |
|---|---|---|
| เวอร์ชัน PHP + CLI | `php -v` (CLI และ FPM อาจต่างเวอร์ชัน) | ตรวจเองได้ถ้ามี SSH; ไม่งั้นต้องถาม hosting |
| Extensions | `php -m` และ `composer check-platform-reqs`; ต้องมี ctype, curl, dom, fileinfo, gd/imagick, intl, mbstring, openssl, pdo_mysql, tokenizer, xml, zip, bcmath (สำหรับ dompdf/QR/Stripe SDK) | ตรวจเองได้ถ้ามี SSH/Composer; ไม่งั้นต้องถาม hosting |
| SSH + Composer | ล็อกอิน SSH, `composer -V` | ต้องถาม hosting (แพ็กเกจรองรับ SSH/Composer หรือไม่) |
| Node/Vite build | ถ้า build บน hosting ไม่ได้ ให้ build บนเครื่อง dev/CI แล้วอัปโหลด public/build | ต้องถาม hosting; มีทางเลี่ยง |
| MySQL เวอร์ชัน | `SELECT VERSION();` / ดูใน Plesk Databases | ตรวจเองได้ใน Plesk |
| Redis | `redis-cli ping` หรือถามว่ามี service ไหม; โค้ด LINE worker และ predis ใช้ Redis | ต้องถาม hosting (ถ้าไม่มี ต้องเปลี่ยน queue connection) |
| Cron ทุกนาที | Plesk Scheduled Tasks ตั้ง `php artisan schedule:run` ทุกนาที แล้วดู `schedule:list` + log | ต้องถาม hosting ความถี่ขั้นต่ำของแพ็กเกจ; ตรวจเองได้หลังตั้ง |
| Worker ถาวร | ถามว่ารองรับ Supervisor/systemd หรือ process ยาวไหม; ถ้าไม่ ใช้ cron `queue:work --stop-when-empty` | ต้องถาม hosting; สำหรับ staging ยอมรับทางเลือก cron ได้ แต่ production ต้องตัดสินใจ |
| Timezone | `php -r "echo date_default_timezone_get();"` และ `date`; แอปตั้ง Asia/Bangkok ใน config | ตรวจเองได้ (SSH); ต้องถามถ้า cron ใช้ TZ ต่างกัน |
| สิทธิ์เขียน storage/ bootstrap/cache และ storage:link | `php artisan storage:link`, อัปโหลดไฟล์ทดสอบ | ตรวจเองได้ |
| Outbound ไป Stripe/LINE/SlipOK | `curl -I https://api.stripe.com` ฯลฯ จาก server | ตรวจเองได้ถ้ามี SSH; ไม่งั้นต้องถาม hosting |
| Backup/restore ของ staging DB+storage | Plesk Backup Manager; ทดสอบ restore ลง DB อื่น | ต้องถาม hosting (นโยบาย/ที่เก็บ/RPO-RTO) |

## 5. Deploy ไป staging และ rollback (ทำเมื่อเลขายืนยันเท่านั้น)
1. ยืนยันกับเลขาว่าอนุมัติ deploy staging; deploy จาก branch `pilot-readiness-fixes` (ยังไม่ merge เข้า main) และจด commit ที่ deploy (ควรเป็น tag/commit ที่ QA ผ่าน phpunit บน dev)
2. สำรอง DB และ storage ของ staging (ถ้ามีข้อมูล) ก่อนเปลี่ยน
3. ดึงโค้ด: `composer install --no-dev --optimize-autoloader`; assets: อัปโหลด build หรือ `npm ci && npm run build`
4. ตั้ง env ตาม §2 (ไม่ commit/ไม่ส่งในแชต)
5. `php artisan migrate --force` กับ **DB staging เปล่าเท่านั้น** (ครั้งแรกตรวจ migration บน MySQL จริง — ตรวจ unique/constraint ใหม่เรื่อง payment/invoice ผ่านจริง) แล้ว `php artisan db:seed --class=PlanSeeder`
6. `php artisan storage:link`; `config:cache route:cache view:cache`; `queue:restart`
7. ตั้ง cron/worker ตาม §4; smoke test: landing, สมัคร trial 7 วัน, login owner/staff, billing owner-only (staff ต้องเข้าไม่ได้), resident signed link + ส่งสลิป (unsigned ต้อง 403), เอกสารลูกค้าไม่เปิดตรงผ่าน URL, webhook LINE/Stripe test, scheduler ออกบิลไม่ซ้ำ, overdue warning
8. รัน suite ทดสอบฝั่ง QA บน MySQL (ถ้ามีวิธีรัน phpunit กับ DB ทดสอบแยกต่างหากบน staging โดยไม่แตะข้อมูล staging — ต้องให้ QA/Full Stack ยืนยันวิธี ห้ามรัน RefreshDatabase กับ DB ที่มีข้อมูล)
9. Rollback: คืนโค้ดเป็น commit/tag ก่อนหน้า + `composer install` + clear/rebuild cache + `queue:restart`; ถ้า migration เปลี่ยน schema ให้คืน DB staging จาก backup (ห้ามใช้ rollback ผ่านเว็บ); ตรวจ smoke test ซ้ำ

## 6. ต้องให้ผู้ใช้/hosting ตัดสินหรือให้ข้อมูล
- Hosting: PHP/extensions ที่เปิดได้, SSH/Composer/Node, Redis, process ถาวร หรือ cron-only (ความถี่ขั้นต่ำ), จำนวน DB/subdomain, backup/RPO-RTO, outbound, timezone
- ผู้ใช้: อนุมัติ deploy staging; Stripe test key + webhook secret ของ staging; LINE channel ทดสอบ หรือเลือกไม่ทดสอบการส่งจริง; ผู้ให้บริการอีเมลทดสอบ; ยืนยันว่าจะไม่ใช้ข้อมูลลูกค้าจริง; production ต้องมี worker ถาวรหรือยอมรับ cron-based queue
- QA/Full Stack: ยืนยันการเปลี่ยน LINE queue เป็น database ถ้าไม่มี Redis, วิธีรัน phpunit บน MySQL แยก DB, สคริปต์สร้างข้อมูลสังเคราะห์
