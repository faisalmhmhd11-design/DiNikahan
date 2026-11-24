# DiNikahan

Website booking wedding mobile-first berbasis Laravel 13. Aplikasi customer mencakup katalog paket, galeri, kalender ketersediaan, booking bertahap, simulasi DP, profil, riwayat, dan kebijakan pembatalan. Tidak ada panel admin.

## Struktur proyek

```text
app/
  Http/Controllers/Customer/  Halaman, autentikasi, booking, pembayaran
  Models/                     User, package, addon, booking, payment, konten
  Services/                   Kedaluwarsa booking yang belum dibayar
database/
  migrations/                 Skema MySQL dan foreign key
  seeders/                    Paket, fitur, add-on, galeri, testimoni, tanggal penuh
resources/
  css/app.css                 Tema cream, sage, rose gold; layout responsif
  js/app.js                   Kalender, stepper, menu mobile, countdown
  views/                      Template Blade halaman customer
routes/
  web.php                     Rute halaman dan form customer
  console.php                 Perintah dan jadwal kedaluwarsa booking
tests/Feature/                Tes skema, master data, booking dan pembayaran
```

**Stack:** PHP 8.3, Laravel 13, Blade, Tailwind CSS 4, JavaScript/Vite, MySQL, dan session Laravel. Laravel dipakai langsung karena fondasi aplikasi sudah tersedia, sehingga form web memakai CSRF/session bawaan tanpa perlu menambah server REST terpisah. Endpoint kalender menyediakan JSON; alur customer lainnya memakai rute web terproteksi.

## Skema database

DDL kanonis dikelola di `database/migrations/` dan dijalankan melalui `php artisan migrate`.

| Tabel | Kolom/data utama | Relasi dan aturan |
| --- | --- | --- |
| `users` | nama, email, hash password, telepon, alamat | Memiliki banyak booking |
| `packages` | slug, deskripsi, harga rupiah, kapasitas, foto, syarat | Memiliki fitur dan booking |
| `package_features` | nama fitur dan urutan tampilan | Terhapus bersama paket |
| `addons` | nama, deskripsi, harga rupiah, status aktif | Master pilihan biaya tambahan |
| `bookings` | kode, tanggal acara, data customer/acara, biaya tambahan, total, status, tenggat DP | Milik user opsional dan satu paket |
| `booking_addons` | harga dan jumlah add-on saat booking | Snapshot harga agar riwayat tidak berubah bila master harga diubah |
| `payments` | tipe, jumlah, status, metode, lokasi file bukti, waktu kirim/bayar | Milik satu booking |
| `gallery` | judul, kategori, URL foto, urutan, status publikasi | Kategori dekorasi, venue, dokumentasi |
| `testimonials` | nama, kutipan, rating, foto, status publikasi | Rating 1–5 |
| `blocked_dates` | tanggal dan alasan | Tanggal unik |

`bookings.reserved_date` memiliki unique index nullable. Saat booking aktif, nilainya sama dengan tanggal acara; saat booking kedaluwarsa, dibatalkan, atau selesai, nilainya dikosongkan. Database mencegah dua booking aktif mengambil tanggal yang sama, termasuk saat permintaan bersamaan. Tanggal di `blocked_dates` juga divalidasi sebelum booking disimpan.

Harga disimpan sebagai bilangan rupiah tanpa pecahan. Total dihitung server dari harga paket + add-on yang dipilih, bukan dari nominal yang dikirim browser. Simulasi DP saat ini 30% dari total. Booking tanpa bukti DP memiliki batas bayar 24 jam; task terjadwal mengubah status menjadi `expired` dan melepaskan tanggal. Status yang tersedia: `pending_payment`, `deposit_paid`, `confirmed`, `completed`, `cancelled`, `expired`.

## Instalasi dan menjalankan

1. Pastikan PHP 8.3+, Composer, Node.js 20.19+ (atau 22.12+), npm, dan MySQL tersedia.
2. Dari PowerShell di root proyek:

   ```powershell
   composer install
   Copy-Item .env.example .env
   php artisan key:generate
   npm install
   ```

3. Buat database MySQL `dinikahan`, lalu sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`.
4. Buat skema dan isi data master:

   ```powershell
   php artisan migrate --seed
   ```

   Seeder menambahkan 3 paket dengan 15 fitur, 3 add-on, 6 item galeri, 3 testimoni, dan 5 tanggal penuh. Tidak ada akun admin atau user demo.

5. Build asset dan jalankan aplikasi:

   ```powershell
   npm run build
   php artisan serve
   ```

   Untuk pengembangan, jalankan `npm run dev` di terminal terpisah.
6. Kedaluwarsa booking membutuhkan scheduler Laravel. Jalankan di terminal terpisah selama development:

   ```powershell
   php artisan schedule:work
   ```

   Pada production, konfigurasi Laravel Scheduler sesuai dokumentasi server.
7. Atur `WHATSAPP_NUMBER` dan konfigurasi mail pada `.env`. Reset password memakai Laravel Password Broker; pada konfigurasi lokal bawaan tautan reset dicatat oleh mailer `log`.

**Pembayaran masih simulasi:** rekening yang tampil hanya contoh dan tidak boleh digunakan untuk transfer. Bukti transfer disimpan di local private disk, dibatasi JPG/PNG/PDF maksimal 5 MB, dan hanya dapat diunduh pemilik booking. Integrasikan rekening/payment gateway dan proses verifikasi sebelum digunakan secara nyata.

## Endpoint customer

| Method | Path | Keterangan |
| --- | --- | --- |
| GET | `/` | Beranda, paket unggulan, galeri, testimoni |
| GET | `/packages` | Katalog dan filter harga |
| GET | `/packages/{slug}` | Detail paket |
| GET | `/gallery` | Galeri dengan filter kategori |
| GET | `/availability?month=YYYY-MM` | JSON tanggal yang tidak tersedia |
| GET | `/about`, `/faq`, `/contact`, `/cancellation-policy` | Halaman informasi |
| GET/POST | `/register` | Registrasi customer |
| GET/POST | `/login` | Login session |
| POST | `/logout` | Keluar |
| GET/POST | `/forgot-password` | Minta tautan reset password |
| GET/POST | `/reset-password/{token}` | Form dan pemrosesan reset password |
| GET/PUT | `/account` | Lihat dan perbarui profil |
| GET | `/bookings/create` | Form booking bertahap (login diperlukan) |
| POST | `/bookings` | Validasi, hitung total, reservasi tanggal dan buat tagihan DP |
| GET | `/bookings` | Riwayat booking customer |
| GET | `/bookings/{id}` | Detail booking dan status |
| POST | `/bookings/{id}/cancel` | Pembatalan sesuai kebijakan |
| GET/POST | `/bookings/{id}/payment` | Detail DP dan unggah bukti pembayaran |
| GET | `/bookings/{id}/payments/{payment}/proof` | Unduh bukti milik pemilik booking |
| CLI | `php artisan bookings:expire` | Proses booking melewati batas bayar |

## Tes

```powershell
php artisan test
```

Tes menggunakan SQLite in-memory sesuai konfigurasi PHPUnit dan memeriksa seeder idempotent, reservasi unik, harga server-side termasuk add-on, upload bukti, dan pelepasan tanggal setelah kedaluwarsa.
