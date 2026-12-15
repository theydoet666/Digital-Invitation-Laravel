# Development Rules — Digital Invitation

Aturan wajib pengembangan yang diturunkan dari **Master Instruction** dan **Bab 11–12** pada `DIGITAL_INVITATION_SPEC.md`.

---

## 1. Prinsip Arsitektur & Kode
1. **Ikuti fase berurutan:** Kerjakan hanya fase yang diminta. Jangan melompat ke fase berikutnya sebelum fase berjalan teruji dan bebas error kritis.
2. **Thin Controllers, Rich Services:** Jangan menaruh logika bisnis kompleks di controller. Gunakan `FormRequest` untuk validasi, `Service` untuk logika bisnis, dan `Policy` untuk authorization.
3. **Database Transaction:** Proses multi-tabel yang harus konsisten (pembuatan undangan + relasi, order + kupon, verifikasi pembayaran + aktivasi subscription, publish) wajib menggunakan `DB::transaction()`.
4. **Dilarang data fiktif atau fitur dummy:** Jangan menampilkan testimoni palsu atau tombol yang tidak memiliki fungsi nyata. Jangan mengklaim autosave jika belum diimplementasikan.

---

## 2. Keamanan & Multi-Tenancy
1. **Ownership wajib diverifikasi:** Jangan pernah mempercayai `user_id`, `role`, `price`, `payment_status`, atau `subscription_status` dari request input. Selalu ambil owner dari `auth()->id()`.
2. **Isolasi Customer:** Setiap query ke `invitations` dan turunannya untuk customer harus di-scope ke pemilik dan dilindungi `Policy`. Wajib diuji dengan minimal dua akun customer berbeda.
3. **Proteksi Role:** Registrasi publik hanya menghasilkan role `customer`. `admin` tidak boleh mempromosikan diri menjadi `super_admin`.
4. **Template Whitelist:** Admin hanya mengelola metadata dan memilih `view_path` yang sudah di-whitelist developer. Dilarang mengizinkan upload atau eksekusi kode Blade/PHP bebas.
5. **Output Escaping:** Gunakan `{{ ... }}` untuk seluruh input pengguna. Dilarang merender HTML mentah `{!! ... !!}` dari input user tanpa sanitasi ketat.
6. **File Upload & Private Storage:**
   - Validasi MIME type dan ukuran file; tolak file executable.
   - Simpan dengan nama file acak.
   - Bukti transfer manual **wajib** disimpan di `storage/app/private` dan diakses melalui controller berotorisasi, bukan symlink publik.
7. **Token & CSV:** Token tamu (`guest_token`) harus acak secara kriptografis (bukan ID database). Export CSV wajib mencegah formula injection (`=`, `+`, `-`, `@`).

---

## 3. Pembayaran, Paket, & Subscription
1. **Snapshot Historis:** Perubahan harga/fitur paket oleh admin tidak boleh memengaruhi `orders.package_snapshot` dan `subscriptions.price_snapshot`/`features_snapshot` yang sudah tercipta.
2. **Pemisahan Status:** Status `Order`, `Payment`, dan `Subscription` harus dikelola terpisah.
3. **Anti-Aktivasi Ganda & Webhook:**
   - Satu `invitation_id` hanya boleh memiliki maksimal satu `subscription` berstatus `active`.
   - Redirect browser dari payment gateway **bukan** bukti pembayaran.
   - Webhook harus memverifikasi signature dan idempotency (`payment_webhook_events`).
4. **No Hardcoded Pending Decisions:** Keputusan bisnis yang belum final (harga paket, durasi, aturan start date subscription) harus configurable di database/config, bukan hardcoded.

---

## 4. Routing & Performa
1. **Route Catch-All Paling Akhir:** `Route::get('/{slug}', ...)` harus didaftarkan paling bawah di `routes/web.php`, dengan daftar reserved slugs (`admin`, `login`, `register`, `dashboard`, `api`, `storage`, dll.).
2. **Query Efisien:** Gunakan eager loading (`with(...)`) untuk menghindari N+1 query, dan pagination untuk daftar panjang.
3. **Privasi Analytics:** Hindari menyimpan IP mentah pengunjung tanpa dasar yang jelas; gunakan `visitor_token` anonim.
4. **Musik Undangan:** Pemutaran musik pada undangan publik hanya dimulai setelah interaksi pengguna (klik tombol buka undangan).

---

## 5. Git & Verifikasi Wajib Setiap Fase
- Setelah setiap fase selesai, jalankan migration/test yang relevan (`php artisan test`, `npm run build` jika ada aset).
- Laporkan: ringkasan, file dibuat/diubah, migration, route, fitur selesai, hasil test, masalah tersisa, dan cara verifikasi.
- Commit Git dilakukan setelah fase stabil.
