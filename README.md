# SIM-MAGANG ICON+

Sistem Informasi Monitoring Magang PLN Icon Plus (PHP + MySQL).

## Deploy di Railway

1. **Deploy dari GitHub**: Pilih repository ini di Railway (Railpack otomatis mendeteksi `composer.json` dan menjalankan PHP dengan ekstensi `pdo_mysql`, `zip`, `simplexml`, `openssl`, `mbstring`).
2. **Tambahkan Layanan MySQL**: Di project Railway yang sama, klik **New Service → Database → MySQL**.
3. **Hubungkan Environment Variables** pada service web PHP di tab **Variables**:
   - Tambahkan `MYSQL_URL` = `${{MySQL.MYSQL_URL}}` *(atau gunakan `MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`, `MYSQLPASSWORD`)*
   - Tabel database beserta akun admin bawaan (`admin@iconplus.co.id` / `Admin@123`) akan dibuat otomatis saat aplikasi pertama kali diakses jika database masih kosong.
4. **Konfigurasi Email Reset Password (Opsional)** di tab **Variables**:
   - `MAIL_HOST` = `smtp.gmail.com`
   - `MAIL_PORT` = `587`
   - `MAIL_ENCRYPTION` = `tls`
   - `MAIL_USERNAME` = email pengirim Anda
   - `MAIL_PASSWORD` = App Password SMTP Anda
   - `MAIL_FROM_EMAIL` = email pengirim Anda
   - `MAIL_FROM_NAME` = `SIM-MAGANG ICON+`
