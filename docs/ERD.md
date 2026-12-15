# Entity Relationship Diagram (ERD) — Digital Invitation

Database: `db_digital_invitation` (MySQL 8, InnoDB, `utf8mb4_unicode_ci`)

## 1. Diagram Relasi Utama

```mermaid
erDiagram
    users ||--o{ invitations : owns
    users ||--o{ orders : places
    users ||--o{ subscriptions : has
    users ||--o{ payments : verifies
    users ||--o{ coupon_usages : uses
    users ||--o{ subscription_logs : logs

    template_categories ||--o{ templates : contains
    packages ||--o{ package_features : defines
    packages ||--o{ templates : "minimum_package"
    packages ||--o{ orders : ordered_in
    packages ||--o{ subscriptions : subscribed_as

    templates ||--o{ invitations : renders

    invitations ||--|| invitation_couples : has
    invitations ||--o{ invitation_events : has
    invitations ||--o{ invitation_stories : has
    invitations ||--o{ invitation_galleries : has
    invitations ||--|| invitation_settings : has
    invitations ||--o{ invitation_music : has
    invitations ||--o{ invitation_accounts : has
    invitations ||--o{ invitation_guests : has
    invitations ||--o{ invitation_rsvps : receives
    invitations ||--o{ invitation_comments : receives
    invitations ||--o{ orders : billed_for
    invitations ||--o{ subscriptions : covered_by
    invitations ||--o{ invitation_visitors : tracks
    invitations ||--o{ invitation_views : records

    invitation_guests ||--o{ invitation_rsvps : submits
    invitation_guests ||--o{ invitation_comments : writes

    orders ||--o{ payments : paid_by
    orders ||--o{ coupon_usages : applies
    payment_providers ||--o{ payments : processes
    payment_providers ||--o{ payment_webhook_events : receives

    coupons ||--o{ coupon_usages : tracked_in
    subscriptions ||--o{ subscription_logs : audited_in
    invitation_visitors ||--o{ invitation_views : generates
```

---

## 2. Daftar 27 Tabel Bisnis

| No | Tabel | Tipe Relasi Utama | Keterangan Integritas |
| :-: | :--- | :--- | :--- |
| 1 | `users` | Parent tenant & admin | Soft delete; `role`, `status` terindeks |
| 2 | `settings` | Standalone | `key` unique |
| 3 | `template_categories` | Parent `templates` | `slug` unique, soft delete |
| 4 | `packages` | Parent `package_features`, `orders`, `subscriptions` | `price` `DECIMAL(15,2)`, `slug` unique |
| 5 | `package_features` | Child `packages` | Unique `(package_id, feature_key)` |
| 6 | `templates` | Child `template_categories`, `packages` | `view_path` whitelist, soft delete |
| 7 | `invitations` | Child `users`, `templates` | `slug` unique global, `restrictOnDelete` |
| 8 | `invitation_couples` | 1:1 `invitations` | `invitation_id` unique |
| 9 | `invitation_events` | 1:N `invitations` | Cascade delete dari invitation |
| 10 | `invitation_stories` | 1:N `invitations` | Cascade delete dari invitation |
| 11 | `invitation_galleries` | 1:N `invitations` | Cascade delete dari invitation |
| 12 | `invitation_settings` | 1:1 `invitations` | `invitation_id` unique |
| 13 | `invitation_music` | 1:N `invitations` | Cascade delete dari invitation |
| 14 | `invitation_accounts` | 1:N `invitations` | Cascade delete dari invitation |
| 15 | `invitation_guests` | 1:N `invitations` | `guest_token` unique random |
| 16 | `invitation_rsvps` | 1:N `invitations`, `invitation_guests` | `guest_id` `nullOnDelete` |
| 17 | `invitation_comments` | 1:N `invitations`, `invitation_guests` | Moderasi `pending/approved/rejected` |
| 18 | `orders` | Transaksi | `order_number` unique, `package_snapshot` JSON, **no cascade delete** |
| 19 | `payment_providers` | Gateway config | `code` unique, `credentials` encrypted |
| 20 | `payments` | Transaksi | `proof_path` private, `verified_by`, **no cascade delete** |
| 21 | `payment_webhook_events` | Idempotency log | Unique `(provider, event_id)` |
| 22 | `subscriptions` | Langganan per undangan | `price_snapshot`, `features_snapshot` JSON, **no cascade delete** |
| 23 | `coupons` | Promo | `code` unique, `DECIMAL(15,2)` |
| 24 | `coupon_usages` | Audit kupon | **no cascade delete** |
| 25 | `subscription_logs` | Audit subscription | **no cascade delete** |
| 26 | `invitation_visitors` | Analytics anonim | Unique `(invitation_id, visitor_token)` |
| 27 | `invitation_views` | Analytics page view | `visitor_id` `nullOnDelete` |
