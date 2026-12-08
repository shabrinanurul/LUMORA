ALTER TABLE karya_seni
    ADD COLUMN IF NOT EXISTS alasan_revisi VARCHAR(100) NULL AFTER status_moderasi,
    ADD COLUMN IF NOT EXISTS catatan_revisi TEXT NULL AFTER alasan_revisi;