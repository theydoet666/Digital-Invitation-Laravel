# Architecture Specification — Digital Invitation

Dokumen ini memetakan arsitektur teknis **Digital Invitation** berdasarkan `DIGITAL_INVITATION_SPEC.md`.

---

## 1. Arsitektur Tingkat Tinggi & Multi-Tenancy

- **Model:** Single Laravel 12 application + Single shared MySQL 8 database (`db_digital_invitation`).
- **Isolasi Tenant:**
  - Setiap `Invitation` terikat ke `user_id` (owner).
  - Semua resource turunan (`couple`, `events`, `stories`, `galleries`, `settings`, `music`, `accounts`, `guests`, `rsvps`, `comments`, `orders`, `subscriptions`, `views`, `visitors`) diverifikasi kepemilikannya melalui `InvitationPolicy` dan query yang di-scope ke `auth()->id()`.
  - `user_id`, `role`, `price`, `payment_status`, dan `subscription_status` **tidak pernah** diambil dari input request publik.
  - Admin (`super_admin` / `admin`) mengakses lintas tenant hanya sesuai role dan permission.

---

## 2. Daftar 27 Tabel Bisnis & Urutan Migration

Tabel infrastruktur Laravel standar (`users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`) dibuat di awal, lalu tabel bisnis berurutan sesuai dependensi foreign key:

1. `users` (ditambah kolom `phone`, `role`, `status`, `deleted_at`)
2. `settings`
3. `template_categories`
4. `packages`
5. `package_features` (unique `package_id` + `feature_key`)
6. `templates` (FK ke `template_categories`, `minimum_package_id` nullable ke `packages`)
7. `invitations` (FK ke `users`, `templates`; `slug` unique; `status`, `published_at`, `expired_at`)
8. `invitation_couples` (unique FK `invitation_id`)
9. `invitation_events` (FK `invitation_id`)
10. `invitation_stories` (FK `invitation_id`)
11. `invitation_galleries` (FK `invitation_id`)
12. `invitation_settings` (unique FK `invitation_id`)
13. `invitation_music` (FK `invitation_id`)
14. `invitation_accounts` (FK `invitation_id`)
15. `invitation_guests` (FK `invitation_id`, `guest_token` unique random)
16. `invitation_rsvps` (FK `invitation_id`, `guest_id` nullable)
17. `invitation_comments` (FK `invitation_id`, `guest_id` nullable)
18. `orders` (`order_number` unique, FK `user_id`, `invitation_id`, `package_id`, `package_snapshot` JSON)
19. `payment_providers` (`code` unique, `credentials` encrypted)
20. `payments` (FK `order_id`, `payment_provider_id` nullable, `verified_by` nullable FK `users`)
21. `payment_webhook_events` (FK `payment_provider_id` nullable, unique `provider` + `event_id`)
22. `subscriptions` (FK `user_id`, `invitation_id`, `package_id`, `price_snapshot`, `features_snapshot` JSON)
23. `coupons` (`code` unique)
24. `coupon_usages` (FK `coupon_id`, `user_id`, `order_id`)
25. `subscription_logs` (FK `subscription_id`, `user_id` nullable)
26. `invitation_visitors` (FK `invitation_id`, `visitor_token` anonim)
27. `invitation_views` (FK `invitation_id`, `visitor_id` nullable)

> **Catatan integritas:** Gunakan `DECIMAL(15,2)` untuk seluruh kolom nominal uang. Jangan menggunakan `cascadeOnDelete` pada tabel transaksi historis (`orders`, `payments`, `subscriptions`, `coupon_usages`, `subscription_logs`).

---

## 3. Model Eloquent & Enum

### Enums (`app/Enums/`)
- `UserRole`: `super_admin`, `admin`, `customer`
- `UserStatus`: `active`, `inactive`, `suspended`
- `InvitationStatus`: `draft`, `published`, `suspended`, `expired`, `archived`
- `OrderStatus`: `pending`, `awaiting_payment`, `paid`, `cancelled`, `expired`, `refunded`
- `PaymentStatus`: `pending`, `submitted`, `paid`, `rejected`, `failed`, `expired`, `refunded`
- `SubscriptionStatus`: `pending`, `active`, `expired`, `cancelled`
- `CommentStatus`: `pending`, `approved`, `rejected`
- `AttendanceStatus`: `attending`, `not_attending`

### Models (`app/Models/`)
`User`, `Setting`, `TemplateCategory`, `Template`, `Package`, `PackageFeature`, `Invitation`, `InvitationCouple`, `InvitationEvent`, `InvitationStory`, `InvitationGallery`, `InvitationSetting`, `InvitationMusic`, `InvitationAccount`, `InvitationGuest`, `InvitationRsvp`, `InvitationComment`, `Order`, `PaymentProvider`, `Payment`, `PaymentWebhookEvent`, `Coupon`, `CouponUsage`, `Subscription`, `SubscriptionLog`, `InvitationVisitor`, `InvitationView`.

---

## 4. Service Layer (`app/Services/`)

| Service | Tanggung Jawab |
| :--- | :--- |
| `PackageFeatureService` | Membaca limit & fitur dari `activeSubscription->features_snapshot` (atau paket aktif/default), memvalidasi kuota galeri, tamu, undangan, dan fitur boolean (`rsvp`, `guestbook`, `digital_gift`, `music`, `qr_code`, `premium_templates`, `custom_branding`). |
| `InvitationService` | Membuat/memperbarui undangan & seluruh relasi form editor dalam `DB::transaction`, validasi reserved slug & keunikan slug, upload/hapus media. |
| `InvitationPublishService` | Memverifikasi kelengkapan data wajib, status template aktif, hak paket, status subscription aktif, dan validitas slug sebelum mengubah status ke `published`/`draft`/`expired`. |
| `TemplateResolver` | Memetakan `template->view_path` terhadap daftar whitelist Blade view (`templates.elegant-01.index`, `templates.minimalist-01.index`, `templates.luxury-01.index`) agar tidak ada eksekusi view path sembarangan. |
| `GuestService` | CRUD tamu, generate `guest_token` kriptografis acak (`Str::random(32)` / `bin2hex`), import CSV tervalidasi, export CSV anti-formula-injection, dan pembuatan QR code. |
| `OrderService` | Pembuatan order, perhitungan subtotal/diskon kupon/total, penyimpanan `package_snapshot` JSON, dan pencatatan `coupon_usages`. |
| `PaymentService` | Upload bukti transfer manual ke `storage/app/private`, verifikasi/penolakan admin dalam `DB::transaction`, pencegahan aktivasi ganda, serta koordinasi dengan gateway. |
| `SubscriptionService` | Aktivasi, perpanjangan, expiry, dan pembatalan subscription (hanya 1 `active` per `invitation_id`), pencatatan `subscription_logs`, dan aturan start date yang configurable. |
| `AnalyticsService` | Agregasi statistik admin (pendapatan terverifikasi, pertumbuhan, pending payment) dan customer (views, unique visitors anonim, RSVP, ucapan). |
| `PaymentGatewayInterface` & `PaymentGatewayManager` | Kontrak abstraksi (`createTransaction`, `getPaymentUrl`, `checkStatus`, `verifyWebhook`, `cancel`) + `MockPaymentGateway` untuk pengujian. |

---

## 5. Middleware, Policy & Routing

### Middleware (`app/Http/Middleware/`)
- `EnsureUserHasRole`: membatasi akses route berdasarkan `UserRole` (`super_admin`, `admin`, `customer`).
- `EnsureUserIsActive`: memblokir user dengan status `inactive`/`suspended`.
- `RateLimiting` (Laravel `ThrottleRequests`): diterapkan pada `login`, `register`, `forgot-password`, endpoint RSVP/guestbook publik, dan webhook.

### Policies (`app/Policies/`)
- `InvitationPolicy`: memastikan hanya owner (`$invitation->user_id === $user->id`) atau admin berwenang yang dapat melihat preview, mengedit, mengelola tamu/RSVP/ucapan, atau menghapus draft.
- `OrderPolicy` & `PaymentPolicy`: memastikan customer hanya melihat/mengunggah bukti untuk order miliknya; hanya admin berwenang yang dapat memverifikasi/menolak pembayaran.
- `UserPolicy`: memastikan `admin` tidak dapat mempromosikan diri atau mengubah `super_admin`.

### Struktur Route (`routes/`)
1. `routes/web.php`: Landing page (`/`), katalog publik, Auth routes (`/login`, `/register`, `/forgot-password`, `/reset-password`), endpoint publik RSVP & Guestbook (rate-limited), dan **paling akhir** route catch-all `/{slug}` dengan constraint regex + pengecekan reserved slugs.
2. `routes/admin.php`: Prefix `/admin`, middleware `['auth', 'active', 'role:super_admin,admin']`, mencakup dashboard, users, template-categories, templates, packages, orders, payments (termasuk streaming private proof), coupons, reports, settings.
3. `routes/customer.php`: Prefix `/dashboard`, middleware `['auth', 'active', 'role:customer']`, mencakup dashboard, invitations CRUD, form editor, preview privat, publish/unpublish, guests, rsvps, comments, orders, payments, analytics, profile.
4. `routes/api.php`: Endpoint webhook payment gateway masa depan (verifikasi signature & idempotency).
