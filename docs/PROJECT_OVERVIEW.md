# Project Overview — Digital Invitation

**Versi Spesifikasi Acuan:** `DIGITAL_INVITATION_SPEC.md` v1.0 (14 Desember 2026)  
**Nama Proyek:** Digital Invitation  
**Database:** `db_digital_invitation`  
**Status Saat Ini:** Fase 00 — Audit Proyek & Perencanaan Teknis (belum ada instalasi Laravel 12 di workspace)

---

## 1. Ringkasan Produk

**Digital Invitation** adalah platform SaaS untuk pembuatan, pengelolaan, dan publikasi undangan digital pernikahan. Pelanggan mendaftar, memilih template yang disediakan admin, mengisi data pernikahan melalui editor berbasis form, melakukan pembayaran paket (jika berbayar), dan menerbitkan undangan pada URL unik `domain.com/{slug}`.

### Tiga Area Utama
1. **Public Website** — Landing page, informasi fitur, katalog template, paket harga, FAQ, login, registrasi, dan halaman undangan publik (`/{slug}`).
2. **Admin Panel (`/admin/*`)** — Pengelolaan pengguna (admin & customer), kategori template, metadata template, paket & fitur dinamis, pesanan, verifikasi pembayaran manual, kupon promo, analitik/laporan, dan pengaturan sistem.
3. **Customer Dashboard (`/dashboard/*`)** — Pengelolaan undangan milik sendiri, editor form pernikahan, daftar tamu & link personal, RSVP & moderasi ucapan, pesanan & upload bukti bayar, serta statistik undangan.

---

## 2. Keputusan Produk & Stack Teknis (Baseline)

| Aspek | Keputusan |
| :--- | :--- |
| Jenis undangan tahap awal | Pernikahan saja |
| Model bisnis | SaaS (subscription per undangan pada versi awal) |
| Arsitektur multi-tenant | Shared application, shared database (`user_id` ownership) |
| Format URL undangan | `domain.com/{slug}` (route catch-all paling akhir) |
| Editor undangan | Form-based (bukan drag-and-drop) |
| Template | Blade view disediakan developer, metadata dikelola admin |
| Role | `super_admin`, `admin`, `customer` (+ tamu publik tanpa akun) |
| Pembayaran awal | Transfer manual + verifikasi admin |
| Payment gateway | Belum dipilih; disiapkan abstraction layer (`PaymentGatewayInterface`) |
| Backend | Laravel 12 (PHP 8.3+) |
| Database | MySQL 8 (`InnoDB`, `utf8mb4`) |
| Frontend | Blade, Bootstrap 5, Alpine.js, Vite, Bootstrap Icons, Chart.js |
| Gaya visual | Hybrid Elegant + Modern (`#243B35`, `#D6B77A`, `#F7F5F0`, `#333333`) |

---

## 3. Ruang Lingkup Versi Awal

### Termasuk
- Landing page dinamis (template & paket dari database)
- Authentication (register customer, login, logout, forgot/reset password, profile)
- Role & permission (`super_admin`, `admin`, `customer`)
- Admin dashboard & Customer dashboard
- Manajemen kategori & metadata template (3 template awal: `Elegant 01`, `Minimalist 01`, `Luxury 01`)
- Manajemen paket (`Free`, `Basic`, `Premium`) & fitur dinamis dengan snapshot pembelian
- CRUD undangan, form editor lengkap, preview privat, dan publish/unpublish
- Manajemen tamu, link personal bertoken acak (`?to=TOKEN`), import/export CSV, QR code (sesuai paket)
- RSVP & Guestbook dengan moderasi (`pending`/`approved`/`rejected`)
- Order, transfer manual (bukti di private storage), dan verifikasi admin
- Subscription per undangan, log status, dan scheduler expiry
- Analytics dasar & System settings / email notifications
- Payment gateway abstraction (tanpa mengunci provider tertentu)

### Tidak Termasuk (Kecuali Diputuskan Kemudian)
- Jenis undangan selain pernikahan
- Drag-and-drop page builder
- Aplikasi mobile native
- Multi-language penuh
- Integrasi payment gateway spesifik sebelum provider dipilih
- Integrasi WhatsApp API berbayar
- Upload/eksekusi kode Blade/PHP bebas dari admin
- Pemisahan database per pelanggan

---

## 4. Pending Business Decisions

Keputusan berikut **tidak boleh dikarang di dalam kode** dan harus disimpan sebagai konfigurasi yang dapat diubah admin atau menunggu konfirmasi pemilik produk:
1. Harga dan durasi final paket `Free`, `Basic`, dan `Premium`.
2. Masa berlaku paket dan kebijakan perpanjangan.
3. Titik mulai masa aktif subscription (sejak pembayaran disetujui vs sejak undangan diterbitkan).
4. Kebijakan refund, pembatalan, dan sengketa pembayaran.
5. Provider payment gateway yang akan dipakai.
6. Provider email transaksional dan konfigurasi SMTP produksi.
7. Domain produksi, kapasitas hosting, backup, dan kebijakan retensi data.
8. Dokumen hukum (Syarat Layanan, Kebijakan Privasi, persetujuan data).
9. Ketentuan pajak dan administrasi bisnis.
