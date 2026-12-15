# Implementation Plan — Digital Invitation

Rencana pengerjaan bertahap mengikuti **Prompt 00–20** pada `DIGITAL_INVITATION_SPEC.md`. Setiap fase harus selesai dan lolos verifikasi/test sebelum lanjut ke fase berikutnya.

---

## Ringkasan Fase & Dependensi

| Fase | Judul | Dependensi | Output Utama |
| :--- | :--- | :--- | :--- |
| **00** | Audit Proyek & Perencanaan Teknis | — | Audit lingkungan, `docs/PROJECT_OVERVIEW.md`, `ARCHITECTURE.md`, `IMPLEMENTATION_PLAN.md`, `DEVELOPMENT_RULES.md` |
| **01** | Setup Laravel & Konfigurasi Dasar | Fase 00 | Proyek Laravel 12, `.env` MySQL `db_digital_invitation`, Vite + Bootstrap 5 + Alpine.js + Bootstrap Icons, layout dasar |
| **02** | Database Migration, Model, Relasi | Fase 01 | 27 tabel bisnis + tabel Laravel, Models, Enums, Factories, Seeders, `docs/ERD.md` |
| **03** | Authentication & Role Management | Fase 02 | Register (`customer`), Login, Logout, Forgot/Reset Password, Profile, Middleware Role/Active, Rate Limit, Tests |
| **04** | Landing Page & Layout | Fase 03 | Landing page dinamis (Hybrid Elegant + Modern), layout Admin/Customer/Auth/Public |
| **05** | Admin Dashboard | Fase 04 | KPI cards, grafik pendapatan & pertumbuhan (Chart.js), pending payments, aktivitas terbaru |
| **06** | Manajemen Pengguna | Fase 05 | CRUD/list user, filter, detail customer, histori order, proteksi eskalasi `super_admin` |
| **07** | Kategori & Template Management | Fase 04 | CRUD kategori & metadata template, thumbnail/preview, whitelist `view_path`, seeder 3 template awal |
| **08** | Package Management & Fitur Dinamis | Fase 02, 05 | CRUD paket (`Free`, `Basic`, `Premium`), `PackageFeatureService`, snapshot fitur, tests |
| **09** | Customer Dashboard & Undangan | Fase 07, 08 | Dashboard customer, CRUD undangan, slug & reserved slug validation, `InvitationPolicy`, tests isolasi tenant |
| **10** | Invitation Form Editor | Fase 09 | Form editor lengkap (mempelai, acara, story, galeri, musik, rekening, section settings), validasi kuota paket |
| **11** | Template Rendering Engine | Fase 07, 10 | `TemplateResolver` whitelist + 3 template Blade (`elegant-01`, `minimalist-01`, `luxury-01`) |
| **12** | Preview, Publish, & Slug Publik | Fase 11 | Preview privat, `InvitationPublishService`, publish/unpublish, route catch-all `/{slug}` |
| **13** | Guest Management | Fase 09, 12 | CRUD tamu, token acak, link personal `?to=`, import/export CSV aman, QR code |
| **14** | RSVP & Guestbook | Fase 12, 13 | Form RSVP & ucapan publik (rate limit, anti-spam), moderasi ucapan customer |
| **15** | Order & Pembayaran Manual | Fase 08, 09 | Order + snapshot, upload bukti ke private storage, verifikasi/reject admin, audit trail |
| **16** | Payment Gateway Abstraction | Fase 15 | `PaymentGatewayInterface`, `PaymentGatewayManager`, `PaymentWebhookEvent`, `MockPaymentGateway` |
| **17** | Subscription Management | Fase 15, 16 | `SubscriptionService` (1 active per invitation), `subscription_logs`, scheduler expiry |
| **18** | Analytics & Reporting | Fase 05, 14, 15 | `AnalyticsService`, visitor anonim, Chart.js admin & customer, filter tanggal |
| **19** | System Settings, SEO, & Email | Fase 15, 17 | Settings platform, rekening manual, SEO/OG, konfigurasi SMTP aman, queued notifications |
| **20** | Final QA, Security Audit, Deployment | Fase 01–19 | Full test suite, audit keamanan, `TEST_REPORT.md`, `SECURITY_AUDIT.md`, `DEPLOYMENT_GUIDE.md`, `USER_GUIDE.md` |

---

## Urutan Teknis Prioritas Saat Ini
1. Selesaikan review audit Fase 00 bersama pemilik proyek (pastikan PHP 8.3+ dan MySQL Laragon aktif).
2. Lanjutkan ke **Fase 01** untuk instalasi Laravel 12 dan verifikasi koneksi ke `db_digital_invitation`.
3. Bangun fondasi database (Fase 02) dan keamanan auth/tenant (Fase 03) sebelum membangun modul fitur.
