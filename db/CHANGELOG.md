# Changelog Skema Database

Perubahan skema setelah baseline dicatat di sini. Setiap entri berisi nama file migrasi, deskripsi, dan tanggal.

(Belum ada migrasi tambahan setelah baseline E0)

| Tanggal | File Migrasi | Deskripsi |
|---------|--------------|-----------|
| 2026-12-15 | database/migrations/2026_12_13_000000_add_workshop_settings_e1.php | Menambahkan kunci workshop_settings E1 (hours.weekly, inspection.template, public.whatsapp_number, booking.max_pending_per_phone) untuk semua cabang, ON CONFLICT DO NOTHING |
