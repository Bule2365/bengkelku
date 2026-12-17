# Changelog Skema Database

Perubahan skema setelah baseline dicatat di sini. Setiap entri berisi nama file migrasi, deskripsi, dan tanggal.

(Belum ada migrasi tambahan setelah baseline E0)

| Tanggal | File Migrasi | Deskripsi |
|---------|--------------|-----------|
| 2026-12-15 | database/migrations/2026_12_13_000000_add_workshop_settings_e1.php | Menambahkan kunci workshop_settings E1 (hours.weekly, inspection.template, public.whatsapp_number, booking.max_pending_per_phone) untuk semua cabang, ON CONFLICT DO NOTHING |
| 2026-12-17 | database/migrations/2026_12_16_000000_add_workshop_settings_e61.php | Menambahkan kunci workshop_settings E6.1 (approval.stock_adjustment_value, approval.opname_diff_percent, approval.invoice_discount_value), ON CONFLICT DO NOTHING |
