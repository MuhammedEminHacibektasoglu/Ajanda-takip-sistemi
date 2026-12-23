-- Aşama 19 Faz 5: haftalık tekrar. Kopyalanan görevler aynı seri_id'yi taşır (ilk görevin id'si).
-- Kodla birlikte; var olan veriye dokunmaz, tekrarı zararsızdır (MariaDB'ye özgü IF NOT EXISTS).
SET NAMES utf8mb4;

ALTER TABLE notlar
    ADD COLUMN IF NOT EXISTS seri_id INT UNSIGNED NULL AFTER takip,
    ADD KEY IF NOT EXISTS ix_not_seri (kullanici_id, seri_id);
