# DIGITAL INVITATION

## Dokumen Induk Spesifikasi Sistem, PRD, DDS, UI/UX, Arsitektur, dan Prompt Implementasi

**Versi:** 1.0\
**Status:** Baseline pengembangan\
**Tanggal:** 14 Desember 2026\
**Nama proyek:** Digital Invitation\
**Nama folder proyek:** `digital_invitation`\
**Database:** `db_digital_invitation`

------------------------------------------------------------------------

# 1. Ringkasan Eksekutif

Digital Invitation adalah platform SaaS untuk pembuatan, pengelolaan,
dan publikasi undangan digital pernikahan. Pelanggan mendaftar, memilih
template, mengisi data melalui form, melakukan pembayaran bila
diperlukan, lalu menerbitkan undangan pada URL unik.

Platform memiliki tiga area utama:

1.  **Public website** --- landing page, informasi fitur, katalog
    template, paket, FAQ, login, dan registrasi.
2.  **Admin panel** --- pengelolaan pelanggan, template, kategori,
    paket, pesanan, pembayaran, kupon, laporan, dan pengaturan.
3.  **Customer dashboard** --- pengelolaan undangan, editor form, daftar
    tamu, RSVP, ucapan, pembayaran, dan statistik.

## 1.1 Keputusan produk yang telah ditetapkan

  Aspek                       Keputusan
  --------------------------- -------------------------------------
  Nama produk                 Digital Invitation
  Jenis undangan tahap awal   Pernikahan saja
  Model bisnis                SaaS
  Arsitektur tenant           Shared database, shared application
  URL undangan                `domain.com/{slug}`
  Editor                      Form-based, bukan drag-and-drop
  Template                    Disediakan dan dikelola admin
  Peran                       `super_admin`, `admin`, `customer`
  Pembayaran awal             Transfer manual
  Payment gateway             Belum dipilih; siapkan abstraction
  Hosting                     Lokal dahulu, kemudian online
  Backend                     Laravel 12
  Database                    MySQL
  Frontend                    Blade, Bootstrap 5, Alpine.js, Vite
  Grafik                      Chart.js
  Target perangkat            Desktop, tablet, smartphone
  Gaya visual                 Hybrid Elegant + Modern

## 1.2 Hal yang masih perlu keputusan bisnis

Dokumen ini menetapkan fondasi teknis dan fungsional. Hal-hal berikut
perlu dikonfirmasi sebelum peluncuran komersial:

-   Harga dan durasi paket Free, Basic, Premium.
-   Masa berlaku paket dan kebijakan perpanjangan.
-   Apakah masa aktif dihitung sejak pembayaran atau sejak undangan
    diterbitkan.
-   Kebijakan refund, pembatalan, dan sengketa pembayaran.
-   Provider payment gateway yang akan dipakai.
-   Provider email/transaksional dan konfigurasi SMTP.
-   Domain produksi, kapasitas hosting, backup, dan kebijakan retensi
    data.
-   Dokumen hukum: syarat layanan, kebijakan privasi, dan persetujuan
    penggunaan data.
-   Ketentuan pajak dan administrasi bisnis sesuai model usaha.

Jangan mengarang keputusan tersebut di dalam kode. Simpan sebagai
konfigurasi atau minta keputusan pemilik produk.

------------------------------------------------------------------------

# 2. Tujuan, Ruang Lingkup, dan Pengguna

## 2.1 Tujuan

1.  Memudahkan pelanggan membuat undangan digital tanpa kemampuan
    pemrograman.
2.  Menyediakan template undangan yang dikelola terpusat.
3.  Menyediakan URL unik untuk setiap undangan.
4.  Memfasilitasi pembagian undangan personal kepada tamu.
5.  Mengelola RSVP, ucapan, dan statistik kunjungan.
6.  Menghasilkan model pendapatan SaaS melalui paket dan perpanjangan.
7.  Memberikan panel admin untuk mengendalikan operasional platform.

## 2.2 Ruang lingkup versi awal

Termasuk: - Landing page. - Authentication. - Role dan authorization. -
Admin dashboard. - Customer dashboard. - Template dan kategori. - Paket
dan fitur paket. - CRUD undangan. - Form editor data pernikahan. -
Template rendering engine. - Preview dan publish. - Slug dan link tamu
personal. - Daftar tamu. - RSVP dan guestbook. - Order. - Transfer
manual dan verifikasi admin. - Subscription dan masa aktif. - Analytics
dasar. - Pengaturan sistem. - Persiapan payment gateway melalui
abstraction. - Testing dan deployment.

Tidak termasuk dalam versi awal kecuali diputuskan kemudian: - Undangan
selain pernikahan. - Drag-and-drop page builder. - Aplikasi mobile
native. - Multi-language penuh. - Payment gateway tertentu sebelum
provider dipilih. - Integrasi WhatsApp API berbayar. - Editor kode
template dari admin. - Pemisahan database per pelanggan.

## 2.3 Jenis pengguna

### Super Admin

Memiliki akses penuh terhadap sistem, termasuk pengaturan platform,
pengelolaan admin, pelanggan, template, paket, transaksi, pembayaran,
dan laporan.

### Admin

Mengelola operasional sesuai permission yang diberikan. Dapat mengelola
template, pesanan, dan verifikasi pembayaran. Tidak boleh menaikkan
dirinya sendiri menjadi super admin.

### Customer

Mengelola profil dan hanya data undangan yang dimilikinya. Tidak dapat
mengakses data pelanggan lain.

### Tamu undangan

Tidak harus memiliki akun. Membuka undangan publik, mengirim RSVP, dan
memberikan ucapan. Link personal dapat memuat token tamu.

------------------------------------------------------------------------

# 3. Arsitektur Sistem

## 3.1 Arsitektur tingkat tinggi

``` mermaid
flowchart TB
    Visitor[Pengunjung dan Tamu]
    Admin[Admin Panel]
    Customer[Customer Dashboard]
    Public[Public Invitation]
    App[Laravel 12 Application]
    Services[Business Services]
    DB[(MySQL Shared Database)]
    Storage[Private/Public File Storage]
    Mail[Email Provider]
    Gateway[Payment Gateway - future]

    Visitor --> App
    Admin --> App
    Customer --> App
    Public --> App
    App --> Services
    Services --> DB
    Services --> Storage
    Services --> Mail
    Services -. future integration .-> Gateway
```

## 3.2 Multi-tenant

Gunakan satu aplikasi Laravel dan satu database bersama. Setiap data
milik customer harus memiliki relasi kepemilikan yang dapat ditelusuri,
terutama `user_id` pada `invitations`.

Prinsip wajib: - Jangan mempercayai `user_id` dari request. - Ambil
pemilik dari user yang sedang login. - Gunakan Policy atau scoped
query. - Semua operasi terhadap invitation harus memeriksa ownership. -
Data tamu, RSVP, komentar, pembayaran, dan statistik harus dibatasi
menurut invitation yang dimiliki. - Admin dapat mengakses lintas tenant
hanya sesuai role dan permission. - Uji isolasi data dengan minimal dua
akun customer.

## 3.3 Prinsip arsitektur aplikasi

-   Gunakan Laravel 12 dan fitur framework yang kompatibel dengan versi
    tersebut.
-   Gunakan Blade sebagai server-rendered frontend.
-   Gunakan Bootstrap 5, Alpine.js, Vite.
-   Gunakan Eloquent ORM.
-   Gunakan Form Request untuk validasi.
-   Gunakan Policies/Gates untuk authorization.
-   Gunakan service class untuk logika bisnis.
-   Gunakan database transaction untuk proses multi-tabel yang harus
    konsisten.
-   Gunakan queue untuk email dan pekerjaan asynchronous bila
    diperlukan.
-   Gunakan scheduler untuk tugas berkala, termasuk pemeriksaan
    subscription expired.
-   Hindari controller yang berisi seluruh logika bisnis.
-   Jangan menyimpan secret di repository.

## 3.4 Komponen backend yang disarankan

-   `InvitationService`
-   `InvitationPublishService`
-   `PackageFeatureService`
-   `OrderService`
-   `PaymentService`
-   `SubscriptionService`
-   `AnalyticsService`
-   `GuestService`
-   `TemplateResolver`
-   `PaymentGatewayInterface`
-   `PaymentGatewayManager`

------------------------------------------------------------------------

# 4. Role, Permission, dan Authentication

## 4.1 Role

Nilai role awal: - `super_admin` - `admin` - `customer`

Registrasi publik hanya dapat menghasilkan role `customer`. Pembuatan
super admin dilakukan melalui proses setup/seeder yang aman, bukan form
registrasi publik.

## 4.2 Matriks akses ringkas

  Fitur                           Super Admin         Admin   Customer   Tamu
  ----------------------------- ------------- ------------- ---------- ------
  Pengaturan sistem                     Penuh   Sesuai izin         \-     \-
  Kelola admin                          Penuh            \-         \-     \-
  Kelola customer                       Penuh   Sesuai izin         \-     \-
  Kelola template                       Penuh   Sesuai izin         \-     \-
  Kelola paket                          Penuh   Sesuai izin         \-     \-
  Lihat seluruh order                   Penuh   Sesuai izin         \-     \-
  Verifikasi pembayaran                 Penuh   Sesuai izin         \-     \-
  Kelola undangan sendiri                  \-            \-         Ya     \-
  Kelola daftar tamu sendiri               \-            \-         Ya     \-
  Lihat RSVP undangan sendiri              \-            \-         Ya     \-
  Buka undangan published                  \-            \-         \-     Ya
  Kirim RSVP/ucapan                        \-            \-         \-     Ya

Implementasikan permission granular jika operasional memerlukannya.
Jangan hanya menyembunyikan menu; route dan aksi backend tetap wajib
dilindungi.

## 4.3 Authentication

Fitur: - Register. - Login. - Logout. - Forgot password. - Reset
password. - Profile. - Ubah password. - Verifikasi email bila email
transaksional telah dikonfigurasi.

Keamanan: - Hash password dengan mekanisme Laravel. - Session
regeneration setelah login. - CSRF protection. - Rate limit login dan
endpoint publik. - Jangan pernah mengembalikan password atau hash
password. - Validasi role di server, bukan dari form.

------------------------------------------------------------------------

# 5. Spesifikasi Modul Fungsional

## 5.1 Landing page

Bagian: 1. Navbar dan logo. 2. Hero section dengan CTA. 3. Penjelasan
manfaat. 4. Cara kerja. 5. Galeri template. 6. Fitur platform. 7. Paket
harga. 8. Testimoni (hanya jika data nyata tersedia). 9. FAQ. 10. CTA
registrasi. 11. Footer dan kontak.

Semua informasi paket dan template yang dinamis harus berasal dari
database. Jangan menampilkan testimoni fiktif sebagai testimoni
pelanggan nyata.

## 5.2 Admin dashboard

Kartu dan informasi: - Total pengguna. - Total undangan. - Undangan
draft. - Undangan published. - Total order. - Pendapatan berdasarkan
pembayaran terverifikasi. - Pembayaran menunggu verifikasi. - Grafik
pendapatan bulanan. - Grafik pertumbuhan pengguna/undangan. - Aktivitas
terbaru.

Gunakan query agregasi dan indeks yang tepat. Definisikan secara jelas
apakah pendapatan dihitung dari payment yang berhasil atau order yang
dibuat; rekomendasi: berdasarkan pembayaran terverifikasi/berhasil.

## 5.3 User management

Fitur: - Daftar pengguna. - Pencarian. - Filter role/status. -
Pagination. - Detail customer. - Edit profil. - Aktif/nonaktif akun. -
Lihat undangan dan order milik customer. - Pengelolaan admin sesuai
izin.

Jangan menghapus histori transaksi saat akun dinonaktifkan. Terapkan
kebijakan retensi dan penghapusan data yang disetujui.

## 5.4 Template management

Fitur: - CRUD kategori. - CRUD metadata template. - Thumbnail dan gambar
preview. - Deskripsi. - Featured. - Status aktif/nonaktif. - Sort
order. - Paket minimum atau aturan akses. - Preview.

Kategori awal: - Elegant. - Minimalist. - Luxury. - Romantic. -
Traditional.

Template awal yang direncanakan: - Elegant 01. - Minimalist 01. - Luxury
01.

**Keamanan template:** file Blade merupakan kode server. Admin hanya
boleh mengatur metadata dan memilih template yang telah dipasang serta
di-whitelist developer. Jangan izinkan upload atau eksekusi kode
Blade/PHP dari admin.

## 5.5 Package management

Paket awal: - Free. - Basic. - Premium.

Contoh fitur dinamis: - `max_invitations` - `max_gallery` -
`max_guests` - `rsvp` - `guestbook` - `digital_gift` - `music` -
`qr_code` - `premium_templates` - `custom_branding`

Harga, durasi, dan batas fitur final belum ditetapkan. Admin yang
berwenang dapat mengelolanya melalui panel.

Paket harus memiliki snapshot saat dibeli agar perubahan harga/fitur
paket tidak mengubah pembelian historis.

## 5.6 Customer dashboard

Menampilkan: - Total undangan. - Jumlah draft. - Jumlah published. -
Status masa aktif. - Total tamu. - RSVP hadir/tidak hadir. - Jumlah
ucapan. - Shortcut membuat undangan. - Kartu undangan beserta aksi edit,
preview, bagikan.

## 5.7 Invitation management

Fitur: - Buat undangan. - Pilih template. - Edit judul. - Atur slug. -
Edit data. - Preview. - Publish/unpublish sesuai aturan. - Hapus
draft. - Lihat status.

Status undangan: - `draft` - `published` - `suspended` - `expired` -
`archived`

Slug: - Unik global. - Validasi karakter. - Tidak boleh menggunakan
reserved routes seperti `admin`, `login`, `register`, `dashboard`,
`api`, `storage`, dan nama route sistem lainnya. - Perubahan slug harus
divalidasi dan sebaiknya dicatat. - Route `/{slug}` merupakan catch-all
dan harus didaftarkan paling akhir.

## 5.8 Form editor

Editor berbasis form, bukan drag-and-drop.

### Data mempelai pria

-   Nama lengkap.
-   Nama panggilan.
-   Foto.
-   Nama ayah.
-   Nama ibu.
-   Anak keberapa.
-   Instagram.

### Data mempelai wanita

-   Nama lengkap.
-   Nama panggilan.
-   Foto.
-   Nama ayah.
-   Nama ibu.
-   Anak keberapa.
-   Instagram.

### Data acara

-   Nama acara.
-   Tanggal.
-   Jam mulai.
-   Jam selesai.
-   Timezone.
-   Nama tempat.
-   Alamat.
-   URL Google Maps.
-   Deskripsi.

Satu undangan dapat memiliki beberapa acara, misalnya akad/upacara dan
resepsi.

### Love story

-   Judul.
-   Tanggal.
-   Deskripsi.
-   Urutan tampil.

### Galeri

-   Upload.
-   Caption.
-   Urutan.
-   Hapus.
-   Validasi jumlah sesuai paket.

### Musik

-   Judul.
-   File musik.
-   Status aktif.
-   Musik dimulai setelah interaksi pengguna, misalnya tombol buka
    undangan, karena autoplay sering diblokir browser.

### Digital gift

-   Nama bank.
-   Nomor rekening.
-   Nama pemilik.
-   Informasi lain bila ditetapkan.

### Pengaturan section

-   Countdown.
-   Story.
-   Gallery.
-   RSVP.
-   Guestbook.
-   Digital gift.
-   Guest name.

Setiap section dapat diaktifkan/dinonaktifkan bila template
mendukungnya. Fitur yang tidak termasuk paket harus dibatasi di backend,
bukan hanya disembunyikan di UI.

## 5.9 Template rendering engine

Setiap template menggunakan Blade view yang disediakan kode aplikasi.

Contoh: - `resources/views/templates/elegant-01/index.blade.php` -
`resources/views/templates/minimalist-01/index.blade.php` -
`resources/views/templates/luxury-01/index.blade.php`

Setiap template minimal mendukung: - Cover. - Couple. - Countdown. -
Story. - Events. - Gallery. - RSVP. - Comments. - Gift. - Footer.

Template membaca relasi data undangan. Gunakan escaping Blade untuk
input pengguna. Jangan menjalankan view path bebas dari database tanpa
whitelist.

## 5.10 Preview dan publish

Preview: - Hanya owner dan admin berwenang. - Tidak membuat undangan
publik. - Menampilkan draft sesuai data saat ini.

Publish hanya bila: - Data wajib lengkap. - Template aktif dan
tersedia. - Paket/fitur memenuhi ketentuan. - Subscription aktif bila
paket mensyaratkannya. - Slug valid. - Status akun dan undangan memenuhi
syarat.

Publish dan perubahan status penting harus dilakukan melalui service dan
transaction bila menyentuh beberapa tabel.

## 5.11 Guest management

Fitur: - Tambah/edit/hapus tamu. - Pencarian dan pagination. -
Import/export CSV. - Link personal. - QR code jika paket mendukung.

Contoh: `https://domain.com/andi-sari?to=TOKEN_UNIK`

Token harus acak, tidak dapat ditebak, dan tidak menggunakan ID
database. Jangan menampilkan daftar tamu secara publik. Validasi file
import dan cegah CSV formula injection saat export.

## 5.12 RSVP dan guestbook

RSVP: - Nama tamu. - Status hadir/tidak hadir. - Jumlah orang. -
Pesan. - Waktu pengiriman. - Relasi ke guest jika link personal
digunakan.

Guestbook: - Nama. - Ucapan. - Status moderasi. - Waktu pengiriman.

Fitur: - Customer melihat rekap. - Filter hadir/tidak hadir. - Moderasi
ucapan. - Tampilkan hanya ucapan yang disetujui.

Keamanan: - Validasi input. - Rate limiting. - CSRF. -
Sanitasi/escaping. - Proteksi spam. - Validasi relasi invitation dan
guest.

## 5.13 Order dan pembayaran

Status order, payment, dan subscription harus terpisah.

Contoh status: - Order: `pending`, `awaiting_payment`, `paid`,
`cancelled`, `expired`, `refunded`. - Payment: `pending`, `submitted`,
`paid`, `rejected`, `failed`, `expired`, `refunded`. - Subscription:
`pending`, `active`, `expired`, `cancelled`.

### Transfer manual

1.  Customer memilih paket.
2.  Sistem membuat order.
3.  Sistem menampilkan rekening tujuan.
4.  Customer transfer.
5.  Customer mengunggah bukti.
6.  Admin memverifikasi.
7.  Jika disetujui, subscription diaktifkan.
8.  Jika ditolak, alasan penolakan disampaikan.

Bukti pembayaran disimpan di private storage dan hanya dapat diakses
oleh pemilik yang berwenang serta admin.

### Payment gateway mendatang

Provider belum dipilih. Siapkan interface dan manager tanpa mengunci
pada provider.

Ketentuan: - Credential terenkripsi atau disimpan melalui
environment/secret manager. - Verifikasi signature webhook. -
Idempotency. - Unique event ID. - Logging event. - Jangan mengaktifkan
subscription hanya berdasarkan redirect browser. - Jangan menebak format
webhook provider sebelum provider dipilih.

## 5.14 Subscription

Subscription diterapkan per undangan pada versi awal.

Simpan: - User. - Invitation. - Package. - Start date. - End date. -
Status. - Price snapshot. - Features snapshot.

Satu invitation hanya boleh memiliki satu subscription aktif. Histori
subscription tetap disimpan. Aktivasi/perpanjangan menggunakan
transaction. Perubahan harga paket tidak mengubah pembelian historis.

Aturan apakah masa aktif dihitung sejak pembayaran atau publikasi masih
perlu keputusan produk. Buat service agar aturan tersebut dapat diubah
tanpa mengubah banyak controller.

Scheduler harus memeriksa subscription yang melewati tanggal akhir.
Validasi masa aktif berdasarkan status dan tanggal.

## 5.15 Analytics

Admin: - Total pengguna. - Total undangan. - Total order. -
Pendapatan. - Pembayaran pending. - Tren bulanan.

Customer: - Page views. - Unique visitors. - RSVP hadir/tidak hadir. -
Jumlah tamu. - Jumlah ucapan.

Minimalkan pengumpulan data pribadi. Hindari menyimpan IP mentah tanpa
kebutuhan dan dasar yang jelas. Tetapkan masa retensi.

## 5.16 System settings dan email

Pengaturan: - Nama platform. - Logo. - Favicon. - Deskripsi. - Email. -
Nomor kontak. - WhatsApp. - Alamat. - Rekening manual. - SEO. - Social
links. - Pengaturan email.

Email yang direncanakan: - Reset password. - Verifikasi akun bila
diaktifkan. - Order dibuat. - Bukti pembayaran diterima. - Pembayaran
disetujui/ditolak. - Subscription aktif/akan berakhir.

Jangan menampilkan kembali secret SMTP atau credential sensitif secara
terbuka.

------------------------------------------------------------------------

# 6. Database Design Specification (DDS)

## 6.1 Konvensi

-   Engine: InnoDB.
-   Charset: `utf8mb4`.
-   Primary key: `BIGINT UNSIGNED` auto increment, kecuali kebutuhan
    khusus.
-   Foreign key: tipe konsisten dengan primary key.
-   Uang: `DECIMAL(15,2)`.
-   Tanggal waktu: gunakan tipe yang sesuai dan simpan/konversi timezone
    secara konsisten.
-   Status: string tervalidasi melalui enum PHP atau aturan aplikasi.
-   Gunakan index pada foreign key, slug, status, tanggal, dan kolom
    pencarian.
-   Gunakan soft delete secara selektif.
-   Jangan cascade-delete data transaksi historis.

## 6.2 Daftar tabel bisnis

### 1. `users`

Kolom utama: - `id` - `name` - `email` (unique) - `phone` nullable -
`password` - `role` - `status` - `email_verified_at` nullable -
`remember_token` - timestamps - soft deletes bila kebijakan akun
memerlukannya.

### 2. `settings`

-   `id`
-   `key` unique
-   `value` nullable/text atau JSON sesuai kebutuhan
-   `type` nullable
-   timestamps

Jangan menyimpan secret tanpa enkripsi.

### 3. `template_categories`

-   `id`
-   `name`
-   `slug` unique
-   `description` nullable
-   `status`
-   `sort_order`
-   timestamps
-   soft deletes bila diperlukan.

### 4. `templates`

-   `id`
-   `template_category_id`
-   `name`
-   `slug` unique
-   `description`
-   `thumbnail_path`
-   `preview_path`/metadata preview
-   `view_path` (harus whitelist)
-   `minimum_package_id` nullable atau aturan akses setara
-   `is_featured`
-   `status`
-   `sort_order`
-   timestamps
-   soft deletes bila diperlukan.

### 5. `invitations`

-   `id`
-   `user_id`
-   `template_id`
-   `title`
-   `slug` unique
-   `invitation_type` (awal: wedding)
-   `status`
-   `published_at` nullable
-   `expired_at` nullable
-   timestamps
-   soft deletes bila sesuai.

### 6. `invitation_couples`

Relasi one-to-one ke invitation. - `id` - `invitation_id` unique - data
mempelai pria - data orang tua pria - data mempelai wanita - data orang
tua wanita - foto dan sosial media - timestamps

Gunakan nama kolom konsisten, misalnya `groom_name`, `groom_nickname`,
`groom_father`, `groom_mother`, `groom_photo`, `groom_instagram`, serta
pasangan kolom `bride_*`.

### 7. `invitation_events`

-   `id`
-   `invitation_id`
-   `event_name`
-   `event_date`
-   `start_time`
-   `end_time` nullable
-   `timezone`
-   `venue_name`
-   `address`
-   `maps_url` nullable
-   `description` nullable
-   `sort_order`
-   timestamps

### 8. `invitation_stories`

-   `id`
-   `invitation_id`
-   `title`
-   `story_date` nullable
-   `description`
-   `sort_order`
-   timestamps

### 9. `invitation_galleries`

-   `id`
-   `invitation_id`
-   `image_path`
-   `caption` nullable
-   `sort_order`
-   timestamps

### 10. `invitation_settings`

-   `id`
-   `invitation_id` unique
-   boolean/JSON settings untuk countdown, story, gallery, RSVP,
    comments, gift, guest name
-   timestamps

### 11. `invitation_music`

-   `id`
-   `invitation_id`
-   `title`
-   `file_path`
-   `is_active`
-   timestamps

### 12. `invitation_accounts`

-   `id`
-   `invitation_id`
-   `bank_name`
-   `account_number`
-   `account_holder`
-   `is_active`
-   `sort_order`
-   timestamps

### 13. `invitation_guests`

-   `id`
-   `invitation_id`
-   `guest_name`
-   `phone` nullable
-   `guest_token` unique, random
-   metadata seperlunya
-   timestamps

### 14. `invitation_rsvps`

-   `id`
-   `invitation_id`
-   `guest_id` nullable
-   `guest_name`
-   `attendance_status`
-   `guest_count`
-   `message` nullable
-   `submitted_at`
-   timestamps

### 15. `invitation_comments`

-   `id`
-   `invitation_id`
-   `guest_id` nullable
-   `guest_name`
-   `message`
-   `status` (pending/approved/rejected)
-   `approved_at` nullable
-   timestamps

### 16. `packages`

-   `id`
-   `name`
-   `slug` unique
-   `description`
-   `price`
-   `duration_days` nullable sesuai model paket
-   `status`
-   `sort_order`
-   timestamps

### 17. `package_features`

-   `id`
-   `package_id`
-   `feature_key`
-   `feature_value` (tipe perlu didefinisikan konsisten: integer,
    boolean, string/JSON)
-   timestamps
-   unique gabungan `(package_id, feature_key)`.

### 18. `subscriptions`

-   `id`
-   `user_id`
-   `invitation_id`
-   `package_id`
-   `start_at`
-   `end_at`
-   `status`
-   `price_snapshot`
-   `features_snapshot` JSON
-   `auto_renew` bila fitur digunakan
-   timestamps

Gunakan relasi `hasMany` untuk histori dan query khusus
`activeSubscription`. Jamin satu subscription aktif per invitation
melalui service transaction dan mekanisme constraint yang sesuai
database.

### 19. `orders`

-   `id`
-   `order_number` unique
-   `user_id`
-   `invitation_id`
-   `package_id`
-   `subtotal`
-   `discount_amount`
-   `total_amount`
-   `package_snapshot` JSON
-   `status`
-   `expires_at`
-   timestamps

### 20. `payments`

-   `id`
-   `order_id`
-   `payment_method`
-   `payment_provider_id` nullable
-   `amount`
-   `proof_path` nullable
-   `provider_reference` nullable
-   `status`
-   `paid_at` nullable
-   `verified_by` nullable (FK users)
-   `verified_at` nullable
-   `rejection_reason` nullable
-   timestamps

### 21. `payment_providers`

-   `id`
-   `name`
-   `code` unique
-   `credentials` encrypted JSON/text sesuai implementasi
-   `is_sandbox`
-   `is_active`
-   timestamps

### 22. `payment_webhook_events`

-   `id`
-   `payment_provider_id` nullable
-   `provider`/provider code bila diperlukan
-   `event_id`
-   `payload` JSON
-   `processing_status`
-   `processed_at` nullable
-   timestamps

Buat unique key yang mencegah pemrosesan event yang sama berulang,
misalnya provider + event_id.

### 23. `coupons`

-   `id`
-   `code` unique
-   `discount_type`
-   `discount_value`
-   `starts_at`
-   `ends_at`
-   `usage_limit` nullable
-   `per_user_limit` nullable
-   `status`
-   timestamps

### 24. `coupon_usages`

-   `id`
-   `coupon_id`
-   `user_id`
-   `order_id`
-   `discount_amount`
-   `used_at`
-   timestamps

### 25. `subscription_logs`

-   `id`
-   `subscription_id`
-   `user_id` nullable
-   `action`
-   `old_status` nullable
-   `new_status` nullable
-   `notes` nullable
-   timestamps

### 26. `invitation_views`

-   `id`
-   `invitation_id`
-   `visitor_id` nullable
-   `viewed_at`
-   metadata minimal
-   timestamps

### 27. `invitation_visitors`

-   `id`
-   `invitation_id`
-   `visitor_token` atau identifier anonim yang aman
-   `first_seen_at`
-   `last_seen_at`
-   `visit_count`
-   timestamps

## 6.3 Tabel Laravel pendukung

Buat sesuai kebutuhan Laravel: - `password_reset_tokens` - `sessions` -
`cache` - `cache_locks` - `jobs` - `job_batches` - `failed_jobs`

## 6.4 Urutan migration

Urutan disarankan: 1. Tabel infrastruktur dan users. 2. settings. 3.
template_categories. 4. packages. 5. package_features. 6. templates. 7.
invitations. 8. invitation_couples. 9. invitation_events. 10.
invitation_stories. 11. invitation_galleries. 12. invitation_settings.
13. invitation_music. 14. invitation_accounts. 15. invitation_guests.
16. invitation_rsvps. 17. invitation_comments. 18. orders. 19.
payment_providers. 20. payments. 21. payment_webhook_events. 22.
subscriptions. 23. coupons. 24. coupon_usages. 25. subscription_logs.
26. invitation_visitors. 27. invitation_views.

Urutan akhir dapat disesuaikan dengan dependensi foreign key aktual.
Jangan memaksakan migration sebelum relasi diperiksa.

## 6.5 Relasi model penting

-   User `hasMany` Invitations.
-   Invitation `belongsTo` User dan Template.
-   Invitation `hasOne` Couple.
-   Invitation `hasMany` Events, Stories, Galleries, Guests, RSVPs,
    Comments, Views.
-   Invitation `hasOne` Settings.
-   Invitation `hasMany` Subscriptions.
-   Subscription `belongsTo` Package, User, Invitation.
-   Order `belongsTo` User, Invitation, Package.
-   Order `hasMany` Payments.
-   Payment `belongsTo` Order, Provider, Verifying User.
-   Template `belongsTo` TemplateCategory.
-   Package `hasMany` PackageFeatures.

------------------------------------------------------------------------

# 7. UI/UX Design Specification

## 7.1 Identitas visual

Gaya: Hybrid Elegant + Modern.

Palet: - Forest Green: `#243B35` - Champagne Gold: `#D6B77A` - Warm
White: `#F7F5F0` - Charcoal: `#333333`

Tipografi: - Heading undangan: Playfair Display atau Cormorant
Garamond. - UI dashboard: Inter atau Poppins.

Gunakan warna utama dashboard secara konsisten, tetapi setiap template
undangan boleh memiliki identitas visual sendiri.

## 7.2 Layout utama

### Admin

Sidebar: - Dashboard - Pengguna - Kategori Template - Template
Undangan - Paket Berlangganan - Pesanan - Pembayaran - Kupon Promo -
Laporan - Pengaturan Sistem - Profil dan Logout

### Customer

Sidebar/menu: - Dashboard - Undangan Saya - Buat Undangan Baru - Pilih
Template - Daftar Tamu - Ucapan & RSVP - Statistik Undangan - Pesanan &
Pembayaran - Profil Saya

Sidebar harus collapsible dan responsif.

## 7.3 Halaman admin

Dashboard: - Kartu statistik. - Grafik pendapatan. - Grafik pertumbuhan
undangan. - Pembayaran pending. - Aktivitas terbaru.

Template management: - Grid/list template. - Thumbnail. - Kategori. -
Status. - Featured. - Paket minimum. - Preview dan aksi edit.

Package management: - Tabel paket. - Form harga/durasi. - Pengaturan
fitur dinamis. - Status aktif.

Payment management: - Daftar pembayaran. - Bukti transfer private. -
Verifikasi/reject. - Alasan penolakan. - Riwayat tindakan admin.

## 7.4 Halaman customer

Dashboard: - Statistik undangan. - Status masa aktif. - Kartu
undangan. - CTA buat undangan.

Template gallery: - Filter kategori. - Filter paket. - Preview. -
Gunakan template.

Editor: - Tab atau wizard form. - Data mempelai. - Acara. - Cerita. -
Galeri. - Musik. - Rekening. - Pengaturan section. - Tombol simpan. -
Preview. - Indikator kelengkapan.

Jangan mengklaim autosave jika belum benar-benar diimplementasikan.

## 7.5 Public invitation

Urutan section standar: 1. Cover. 2. Pembukaan. 3. Profil mempelai. 4.
Countdown. 5. Love story. 6. Detail acara. 7. Galeri. 8. RSVP. 9.
Ucapan. 10. Digital gift. 11. Penutup.

Urutan dan tampilan boleh bervariasi per template. Section harus
mengikuti pengaturan dan hak paket.

Fitur: - Mobile-first. - SEO title/description. - Open Graph. - Link
maps. - Link personal tamu. - Tombol buka undangan. - Musik dimulai
setelah interaksi. - RSVP dan ucapan jika aktif.

## 7.6 UX umum

-   Form mempunyai label dan pesan validasi.
-   Tampilkan loading saat proses.
-   Gunakan notifikasi sukses/gagal.
-   Gunakan empty state.
-   Gunakan pagination untuk daftar panjang.
-   Konfirmasi aksi destruktif.
-   Tampilkan status dengan badge.
-   Optimalkan gambar.
-   Hindari elemen terlalu padat di layar HP.
-   Semua tombol harus memiliki fungsi nyata.

------------------------------------------------------------------------

# 8. URL dan Routing

Contoh URL:

  Fungsi               URL
  -------------------- -----------------------------------------------
  Landing              `/`
  Login                `/login`
  Register             `/register`
  Admin dashboard      `/admin/dashboard`
  Template admin       `/admin/templates`
  Paket admin          `/admin/packages`
  Customer dashboard   `/dashboard`
  Daftar undangan      `/dashboard/invitations`
  Buat undangan        `/dashboard/invitations/create`
  Edit undangan        `/dashboard/invitations/{invitation}/edit`
  Preview              `/dashboard/invitations/{invitation}/preview`
  Order                `/dashboard/orders/{order}`
  Public invitation    `/{slug}`

Rute catch-all `/{slug}` harus didaftarkan setelah seluruh rute
eksplisit. Gunakan reserved slug dan validasi parameter.

------------------------------------------------------------------------

# 9. Struktur Folder Laravel

``` text
digital_invitation/
├── app/
│   ├── Enums/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/
│   │   │   ├── Customer/
│   │   │   ├── Public/
│   │   │   └── Auth/
│   │   ├── Middleware/
│   │   └── Requests/
│   │       ├── Admin/
│   │       ├── Customer/
│   │       └── Public/
│   ├── Models/
│   ├── Policies/
│   ├── Services/
│   │   ├── InvitationService.php
│   │   ├── InvitationPublishService.php
│   │   ├── PackageFeatureService.php
│   │   ├── OrderService.php
│   │   ├── PaymentService.php
│   │   ├── SubscriptionService.php
│   │   └── AnalyticsService.php
│   └── Support/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
│       ├── layouts/
│       ├── components/
│       ├── landing/
│       ├── admin/
│       ├── customer/
│       ├── auth/
│       ├── public/
│       └── templates/
│           ├── elegant-01/
│           ├── minimalist-01/
│           └── luxury-01/
├── routes/
│   ├── web.php
│   ├── admin.php
│   ├── customer.php
│   └── api.php
├── storage/
│   └── app/
│       └── private/
├── tests/
│   ├── Feature/
│   │   ├── Admin/
│   │   ├── Customer/
│   │   ├── Invitation/
│   │   ├── Payment/
│   │   └── Public/
│   └── Unit/
├── docs/
├── .env
├── composer.json
├── package.json
└── vite.config.js
```

Struktur ini adalah target organisasi. Ikuti konvensi Laravel 12 dan
jangan membuat file/folder kosong tanpa kebutuhan.

------------------------------------------------------------------------

# 10. Setup Lingkungan Lokal

Target pengembangan: Windows + Laragon.

Versi yang pernah tersedia pada lingkungan pengembangan: - PHP 8.3.x -
MySQL 8.x - Composer 2.x - Node.js 22.x - Laravel 12.x

Periksa versi aktual sebelum instalasi.

``` powershell
cd C:\laragon\www
composer create-project laravel/laravel:^12.0 digital_invitation
cd digital_invitation
php artisan --version
```

Buat database:

``` sql
CREATE DATABASE db_digital_invitation
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

Contoh `.env` lokal:

``` env
APP_NAME="Digital Invitation"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://digital-invitation.test

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_digital_invitation
DB_USERNAME=root
DB_PASSWORD=
```

Kemudian:

``` powershell
php artisan key:generate
npm install
npm run build
php artisan migrate
php artisan serve
```

Sesuaikan host dan kredensial database dengan Laragon. Jangan gunakan
konfigurasi lokal sebagai konfigurasi produksi.

------------------------------------------------------------------------

# 11. Keamanan dan Kualitas

## 11.1 Authorization dan isolasi data

-   Gunakan Policy.
-   Scope query berdasarkan user login.
-   Jangan percaya ID owner dari request.
-   Uji akses silang antarcustomer.
-   Admin akses lintas tenant harus melalui permission.

## 11.2 Input dan output

-   Validasi seluruh request.
-   Gunakan escaping Blade.
-   Jangan render HTML mentah dari user tanpa sanitasi.
-   Gunakan CSRF.
-   Rate limit endpoint sensitif dan publik.

## 11.3 File upload

-   Validasi MIME/type dan ukuran.
-   Gunakan nama file acak.
-   Jangan menerima executable.
-   Simpan bukti pembayaran di private storage.
-   Gunakan path yang tidak dapat ditebak.
-   Batasi jumlah dan ukuran berdasarkan paket.
-   Optimalkan foto untuk performa.

## 11.4 Payment

-   Verifikasi pembayaran di server.
-   Webhook signature verification.
-   Idempotency.
-   Catat event.
-   Cegah aktivasi ganda.
-   Gunakan transaction saat mengubah payment/order/subscription.
-   Simpan snapshot harga dan fitur.

## 11.5 Data pribadi

-   Kumpulkan hanya data yang diperlukan.
-   Batasi akses.
-   Tetapkan masa retensi.
-   Jangan mencatat data sensitif ke log.
-   Jangan menyimpan IP mentah jika tidak diperlukan.
-   Siapkan privacy notice dan syarat layanan sebelum peluncuran.

## 11.6 Backup dan operasional

-   Backup database berkala.
-   Backup file upload.
-   Uji proses restore.
-   Gunakan HTTPS di produksi.
-   `APP_DEBUG=false`.
-   Atur permission storage.
-   Konfigurasikan queue dan scheduler.
-   Pantau log dan kegagalan job.

------------------------------------------------------------------------

# 12. Testing dan Acceptance Criteria

## 12.1 Authentication

-   Customer dapat register/login/logout.
-   Password di-hash.
-   Role tidak dapat dipalsukan dari request.
-   Customer tidak dapat mengakses admin.

## 12.2 Multi-tenant

-   Customer A tidak dapat melihat/mengubah undangan Customer B.
-   Customer A tidak dapat melihat tamu, RSVP, pembayaran, atau
    analytics Customer B.
-   Manipulasi ID di URL tidak melewati authorization.

## 12.3 Template dan invitation

-   Template aktif dapat dipilih.
-   Template tidak aktif tidak dapat digunakan untuk undangan baru.
-   Slug unik dan reserved slug ditolak.
-   Draft tidak terlihat publik.
-   Preview hanya untuk owner/admin berwenang.
-   Publish memeriksa seluruh persyaratan.

## 12.4 Paket

-   Limit dibaca dari database.
-   Perubahan paket tidak mengubah snapshot pembelian historis.
-   Fitur premium tidak bisa dipakai hanya dengan memanipulasi frontend.

## 12.5 Guest dan RSVP

-   Token personal acak.
-   RSVP terkait invitation yang benar.
-   Input divalidasi.
-   Rate limiting aktif.
-   Ucapan pending tidak tampil sebelum disetujui jika moderasi
    diwajibkan.

## 12.6 Pembayaran

-   Order tercatat dengan nominal benar.
-   Bukti transfer private.
-   Customer tidak dapat menyetujui pembayaran sendiri.
-   Admin verifikator tercatat.
-   Pembayaran ganda tidak mengaktifkan subscription ganda.
-   Redirect browser tidak dianggap bukti pembayaran gateway.

## 12.7 Responsive dan performa

-   Halaman utama berjalan di desktop dan HP.
-   Dashboard dapat digunakan di layar kecil.
-   Gambar dioptimalkan.
-   Query memakai eager loading dan pagination sesuai kebutuhan.

------------------------------------------------------------------------

# 13. Tahapan Implementasi

Implementasikan berurutan. Selesaikan dan uji setiap fase sebelum
lanjut.

  Prompt   Fase
  -------- -------------------------------------
  00       Audit proyek dan perencanaan teknis
  01       Setup Laravel dan konfigurasi dasar
  02       Database migration, model, relasi
  03       Authentication dan role
  04       Landing page dan layout
  05       Admin dashboard
  06       Manajemen pengguna
  07       Kategori dan template
  08       Paket dan fitur
  09       Customer dashboard dan undangan
  10       Form editor
  11       Template rendering engine
  12       Preview, publish, slug
  13       Guest management
  14       RSVP dan guestbook
  15       Order dan pembayaran manual
  16       Payment gateway abstraction
  17       Subscription
  18       Analytics dan reporting
  19       System settings, SEO, email
  20       QA, security audit, deployment

------------------------------------------------------------------------

# 14. Master Instruction untuk Antigravity/Cursor

Salin bagian ini ke instruksi proyek/agent rules editor yang digunakan.

> Anda bertindak sebagai Senior Laravel Developer, Software Architect,
> UI/UX Engineer, Database Engineer, dan QA Engineer.
>
> Bangun aplikasi SaaS bernama Digital Invitation untuk undangan digital
> pernikahan menggunakan Laravel 12, PHP 8.3+, MySQL 8, Blade, Bootstrap
> 5, Alpine.js, Vite, Chart.js, dan Bootstrap Icons.
>
> Gunakan gaya Hybrid Elegant + Modern dengan forest green `#243B35`,
> champagne gold `#D6B77A`, warm white `#F7F5F0`, dan charcoal
> `#333333`.
>
> Role: `super_admin`, `admin`, `customer`.
>
> Arsitektur: shared application dan shared database. Setiap customer
> hanya dapat mengakses undangannya sendiri. Setiap invitation memiliki
> `user_id` sebagai owner dan slug unik global.
>
> Gunakan Form Request, Policy, service class, Eloquent relationship,
> database transaction, migration, seeder, factory, dan automated test.
>
> Jangan menaruh seluruh logika bisnis di controller. Jangan mempercayai
> `user_id`, role, harga, status pembayaran, atau status subscription
> dari input frontend.
>
> Semua limit dan fitur paket dibaca dari database dan snapshot
> pembelian. Histori transaksi tidak boleh diubah ketika admin mengubah
> harga paket.
>
> Template adalah Blade view yang disediakan developer dan di-whitelist.
> Jangan izinkan admin mengunggah atau mengeksekusi kode PHP/Blade
> bebas.
>
> Pembayaran awal adalah transfer manual. Siapkan payment gateway
> abstraction tetapi jangan memilih provider sebelum ada keputusan.
> Webhook kelak harus memverifikasi signature dan idempotency. Redirect
> browser bukan bukti pembayaran.
>
> Gunakan private storage untuk bukti pembayaran. Validasi semua upload.
> Terapkan CSRF, rate limiting, escaping output, dan ownership
> authorization.
>
> Musik undangan dimulai setelah interaksi pengguna.
>
> Route catch-all `/{slug}` harus didaftarkan paling akhir.
>
> Kerjakan hanya fase yang diminta. Sebelum mengubah file, periksa
> kondisi proyek. Jangan menghapus atau menimpa file tanpa alasan.
> Jangan membuat fitur dummy yang diklaim berfungsi. Jalankan
> migration/test yang relevan dan perbaiki error sebelum menyatakan
> selesai.
>
> Pada akhir setiap fase laporkan: ringkasan, file dibuat/diubah,
> migration, route, fitur selesai, hasil test, masalah tersisa, dan cara
> verifikasi. Jangan lanjut ke fase berikutnya sebelum instruksi baru.

------------------------------------------------------------------------

# 15. Prompt Implementasi 00--20

Gunakan satu prompt per fase. Master Instruction di atas berlaku untuk
semua prompt.

## Prompt 00 --- Audit proyek dan perencanaan

``` text
FASE 00 — PROJECT AUDIT DAN TECHNICAL PLANNING.

Periksa kondisi proyek Laravel 12 yang sedang digunakan. Periksa versi PHP, Composer, Laravel, Node, npm, koneksi MySQL, struktur folder, konfigurasi, dan file yang sudah ada.

Susun arsitektur Digital Invitation berdasarkan dokumen spesifikasi ini. Identifikasi dependensi modul, daftar migration, model, controller, service, policy, middleware, route, dan urutan pengerjaan.

Buat:
- docs/PROJECT_OVERVIEW.md
- docs/ARCHITECTURE.md
- docs/IMPLEMENTATION_PLAN.md
- docs/DEVELOPMENT_RULES.md

Jangan membangun seluruh fitur dahulu. Jika proyek belum ada, berikan instruksi pembuatan Laravel 12. Jangan mengubah teknologi utama.
```

## Prompt 01 --- Setup proyek

``` text
FASE 01 — PROJECT SETUP.

Konfigurasikan Laravel 12 untuk Digital Invitation. Atur APP_NAME, koneksi MySQL, Bootstrap 5, Vite, Alpine.js, Bootstrap Icons, struktur CSS/JS, layout Blade dasar, dan halaman landing sementara.

Pastikan asset termuat dan koneksi database berfungsi. Jangan membangun modul bisnis dahulu.

Jalankan pemeriksaan Laravel, Vite, dan browser console. Laporkan file yang dibuat/diubah dan cara verifikasi.
```

## Prompt 02 --- Database

``` text
FASE 02 — DATABASE DESIGN DAN MIGRATION.

Implementasikan seluruh tabel yang tercantum pada bagian Database Design Specification dokumen ini. Buat migration, model, relasi, factory, dan seeder yang relevan.

Perhatikan urutan foreign key, unique slug, unique order number, DECIMAL(15,2), JSON snapshot, index, timestamps, soft delete selektif, dan histori transaksi yang tidak boleh cascade-delete.

Buat docs/ERD.md. Jalankan migration pada database pengembangan dan pastikan seluruh relasi valid. Jangan membuat migration duplikat.
```

## Prompt 03 --- Authentication dan role

``` text
FASE 03 — AUTHENTICATION DAN ROLE MANAGEMENT.

Bangun register customer, login, logout, forgot/reset password, profile, role, middleware, dan authorization.

Role: super_admin, admin, customer. Registrasi publik hanya membuat customer. Super admin dibuat melalui setup/seeder aman. Password di-hash, session diregenerasi, CSRF aktif, rate limit login aktif, dan role tidak boleh berasal dari input publik.

Buat UI login/register responsif dan test login, register, logout, serta pembatasan akses.
```

## Prompt 04 --- Landing page dan layout

``` text
FASE 04 — PUBLIC LANDING PAGE DAN LAYOUT.

Bangun landing page dengan gaya Hybrid Elegant + Modern. Bagian: navbar, hero, manfaat, cara kerja, galeri template, fitur, paket, FAQ, CTA, footer.

Buat layout admin, customer, auth, dan public invitation. Gunakan Blade reusable components. Data template dan paket berasal dari database. Pastikan responsif desktop dan HP. Jangan tampilkan testimoni fiktif sebagai data nyata.
```

## Prompt 05 --- Admin dashboard

``` text
FASE 05 — ADMIN DASHBOARD.

Bangun dashboard admin dengan total pengguna, undangan, draft, published, order, pendapatan dari pembayaran terverifikasi, pembayaran pending, grafik pendapatan bulanan, grafik pertumbuhan, dan aktivitas terbaru.

Gunakan query agregasi efisien, Chart.js, filter tanggal bila relevan, authorization, dan empty state. Jangan gunakan data hardcoded.
```

## Prompt 06 --- Manajemen pengguna

``` text
FASE 06 — USER MANAGEMENT.

Bangun daftar pengguna, pencarian, filter, pagination, detail customer, edit profil, aktif/nonaktif akun, daftar undangan, dan histori order.

Password tidak pernah ditampilkan. Admin tidak dapat menaikkan dirinya menjadi super_admin. Jangan menghapus histori transaksi ketika akun dinonaktifkan. Tambahkan test authorization.
```

## Prompt 07 --- Template management

``` text
FASE 07 — TEMPLATE MANAGEMENT.

Bangun CRUD kategori dan template: nama, slug, deskripsi, thumbnail, preview, kategori, featured, status, sort order, dan paket minimum.

Seed Elegant 01, Minimalist 01, Luxury 01. Pastikan file Blade tersedia sebelum template diaktifkan.

Admin hanya mengatur metadata dan memilih view_path whitelist. Jangan menyediakan upload/eksekusi kode Blade atau PHP bebas.
```

## Prompt 08 --- Paket

``` text
FASE 08 — PACKAGE MANAGEMENT.

Bangun CRUD paket Free, Basic, Premium dan fitur dinamis: max_invitations, max_gallery, max_guests, rsvp, guestbook, digital_gift, music, qr_code, premium_templates, custom_branding.

Harga, durasi, dan limit harus dikelola dari database. Buat PackageFeatureService. Simpan snapshot fitur saat pembelian. Tambahkan test limit dan akses fitur.
```

## Prompt 09 --- Customer dashboard dan undangan

``` text
FASE 09 — CUSTOMER DASHBOARD DAN INVITATION MANAGEMENT.

Bangun dashboard customer dan CRUD undangan: pilih template, judul, slug, status, detail, preview, hapus draft.

Semua query harus scoped ke customer login dan dilindungi Policy. Validasi slug unik dan reserved slug. Terapkan limit undangan dari paket. Buat test isolasi data minimal dua customer.
```

## Prompt 10 --- Form editor

``` text
FASE 10 — INVITATION FORM EDITOR.

Bangun form data mempelai pria/wanita, orang tua, foto, Instagram, acara, love story, galeri, musik, rekening digital gift, dan pengaturan section.

Simpan berdasarkan invitation_id setelah verifikasi ownership. Validasi semua input dan upload. Terapkan batas paket di backend. Gunakan transaction untuk penyimpanan multi-tabel yang harus konsisten. Utamakan tombol simpan eksplisit; jangan mengklaim autosave bila belum dibuat.
```

## Prompt 11 --- Template engine

``` text
FASE 11 — TEMPLATE RENDERING ENGINE.

Bangun Blade rendering untuk Elegant 01, Minimalist 01, dan Luxury 01. Setiap template mendukung cover, couple, countdown, story, events, gallery, RSVP, comments, gift, footer.

Baca data melalui relasi invitation. Gunakan escaping Blade. Hanya render view_path whitelist. Terapkan section settings dan fitur paket. Buat template yang benar-benar dapat ditampilkan.
```

## Prompt 12 --- Preview dan publish

``` text
FASE 12 — PREVIEW DAN PUBLISH.

Bangun preview privat, validasi kelengkapan, validasi template, paket, subscription, slug, publish, unpublish, suspended, expired.

Draft tidak boleh terlihat publik. Preview hanya owner/admin berwenang. Publish harus memeriksa syarat. Gunakan InvitationPublishService. Route /{slug} didaftarkan paling akhir. Buat test seluruh alur.
```

## Prompt 13 --- Guest management

``` text
FASE 13 — GUEST MANAGEMENT.

Bangun tambah/edit/hapus tamu, pencarian, pagination, import/export CSV, link personal, dan QR code jika paket mendukung.

Token harus acak dan tidak menggunakan ID database. Validasi token dan ownership. Jangan tampilkan daftar tamu publik. Validasi file import dan cegah CSV formula injection saat export.
```

## Prompt 14 --- RSVP dan guestbook

``` text
FASE 14 — RSVP DAN GUESTBOOK.

Bangun RSVP: nama, hadir/tidak hadir, jumlah tamu, pesan, waktu pengiriman. Bangun guestbook dengan moderasi pending/approved/rejected.

Customer dapat melihat rekap dan memoderasi ucapan. Public hanya melihat ucapan yang disetujui. Terapkan validasi, escaping, rate limiting, CSRF, anti-spam, dan validasi relasi invitation/guest.
```

## Prompt 15 --- Order dan pembayaran manual

``` text
FASE 15 — ORDER DAN MANUAL PAYMENT.

Bangun order number, customer, invitation, package, snapshot, subtotal, diskon, total, status, expiry. Bangun payment method, amount, proof, status, paid_at, verified_by, verified_at, rejection_reason.

Alur: customer membuat order, transfer, upload bukti, admin verifikasi, subscription diaktifkan jika disetujui. Simpan bukti di private storage. Cegah pembayaran ganda. Pisahkan status order, payment, subscription. Gunakan transaction dan audit trail.
```

## Prompt 16 --- Payment gateway abstraction

``` text
FASE 16 — PAYMENT GATEWAY ABSTRACTION.

Provider belum dipilih. Jangan integrasikan provider tertentu. Buat PaymentGatewayInterface, PaymentGatewayManager, PaymentService, konfigurasi provider, webhook event logging, status mapping, dan mock khusus testing.

Kontrak: create transaction, payment URL, check status, verify webhook, cancel bila didukung.

Rancang verifikasi signature, idempotency, unique event ID, credential encryption, dan logging. Jangan mengaktifkan subscription dari redirect browser. Jangan menebak format webhook provider.
```

## Prompt 17 --- Subscription

``` text
FASE 17 — SUBSCRIPTION MANAGEMENT.

Bangun aktivasi, perpanjangan, expired, cancelled, histori paket, dan subscription logs.

Subscription per invitation menyimpan user, invitation, package, start/end, status, price_snapshot, features_snapshot. Jamin hanya satu subscription aktif per invitation melalui transaction dan constraint yang sesuai. Histori tetap ada. Buat scheduler untuk expired. Aturan waktu mulai masa aktif harus configurable sampai keputusan bisnis ditetapkan.
```

## Prompt 18 --- Analytics

``` text
FASE 18 — ANALYTICS DAN REPORTING.

Admin: pengguna, undangan, order, pendapatan, pembayaran pending, tren bulanan. Customer: views, unique visitors, RSVP, tamu hadir/tidak hadir, ucapan.

Gunakan Chart.js, filter tanggal, agregasi efisien, pagination. Minimalkan data pribadi dan hindari IP mentah tanpa kebutuhan jelas. Pastikan isolasi analytics antarcustomer.
```

## Prompt 19 --- Settings, SEO, email

``` text
FASE 19 — SYSTEM SETTINGS, SEO, EMAIL.

Bangun pengaturan nama platform, logo, favicon, deskripsi, email, kontak, WhatsApp, alamat, rekening manual, SEO, social links, email.

Siapkan reset password, verifikasi bila diaktifkan, notifikasi order/payment/subscription. Gunakan queue bila sesuai. Jangan mengekspos credential. Validasi upload dan hak akses.
```

## Prompt 20 --- QA dan deployment

``` text
FASE 20 — FINAL QA, SECURITY AUDIT, DEPLOYMENT.

Uji seluruh fitur dari authentication sampai subscription. Audit authorization, cross-tenant access, CSRF, XSS, SQL injection, upload, private storage, rate limiting, session, webhook, idempotency, dan secret management.

Periksa foreign key, index, transaction, rollback migration, query, eager loading, pagination, asset, dan responsive desktop/tablet/HP.

Buat:
- docs/TEST_REPORT.md
- docs/SECURITY_AUDIT.md
- docs/DEPLOYMENT_GUIDE.md
- docs/USER_GUIDE.md

Siapkan APP_DEBUG=false, HTTPS, storage permissions, queue, scheduler, backup, logging, dan monitoring. Jangan menyatakan production-ready jika test penting gagal atau risiko kritis belum ditangani.
```

------------------------------------------------------------------------

# 16. Prosedur Kerja dengan Antigravity/Cursor

1.  Buka folder proyek `digital_invitation`.
2.  Letakkan dokumen ini di root sebagai `DIGITAL_INVITATION_SPEC.md`.
3.  Masukkan bagian Master Instruction ke project rules/agent rules.
4.  Mulai dengan Prompt 00.
5.  Tinjau hasil audit dan dokumentasi.
6.  Jalankan Prompt 01, lalu Prompt 02, dan seterusnya secara berurutan.
7.  Setelah setiap fase, jalankan aplikasi dan test.
8.  Commit Git setelah fase stabil.
9.  Jangan menjalankan prompt berikutnya jika fase saat ini masih
    memiliki error penting.
10. Jika AI mengubah keputusan arsitektur, minta penjelasan dan
    persetujuan sebelum perubahan diterapkan.

## Git workflow

``` powershell
git init
git add .
git commit -m "Initial project setup"

# Setelah fase selesai dan lolos test:
git add .
git commit -m "Complete database design"
```

------------------------------------------------------------------------

# 17. Checklist Penerimaan Proyek

-   [ ] Audit dan perencanaan teknis selesai.
-   [ ] Laravel 12 berjalan.
-   [ ] Koneksi MySQL berhasil.
-   [ ] Migration dan relasi valid.
-   [ ] Authentication dan role berfungsi.
-   [ ] Landing page selesai.
-   [ ] Admin dashboard selesai.
-   [ ] User management selesai.
-   [ ] Template management selesai.
-   [ ] Package management selesai.
-   [ ] Customer dashboard selesai.
-   [ ] Invitation CRUD selesai.
-   [ ] Form editor selesai.
-   [ ] Template rendering selesai.
-   [ ] Preview dan publish aman.
-   [ ] Guest management selesai.
-   [ ] RSVP dan guestbook selesai.
-   [ ] Order dan pembayaran manual selesai.
-   [ ] Payment gateway abstraction diuji.
-   [ ] Subscription dan expiry berjalan.
-   [ ] Analytics selesai.
-   [ ] System settings dan email selesai.
-   [ ] Automated test lulus.
-   [ ] Security audit dilakukan.
-   [ ] Backup dan restore diuji.
-   [ ] Deployment staging berhasil.
-   [ ] Domain dan HTTPS siap.
-   [ ] Syarat layanan dan kebijakan privasi disiapkan.

------------------------------------------------------------------------

# 18. Catatan Versi dan Perubahan

Dokumen ini adalah **baseline spesifikasi versi 1.0**, bukan bukti bahwa
aplikasi sudah dibangun atau diuji. Setiap keputusan baru harus dicatat
dalam bagian ini atau dokumen perubahan terpisah.

  -----------------------------------------------------------------------
  Versi                   Tanggal                 Perubahan
  ----------------------- ----------------------- -----------------------
  1.0                     14 Desember 2026        Konsolidasi PRD, DDS,
                                                  UI/UX, arsitektur,
                                                  keamanan, dan prompt
                                                  implementasi

  -----------------------------------------------------------------------

**Acuan utama:** gunakan dokumen ini sebagai sumber spesifikasi proyek.
Jika ada keputusan yang belum final, tandai sebagai pending decision dan
jangan mengarang nilainya.
