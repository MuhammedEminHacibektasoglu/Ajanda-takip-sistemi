-- Aşama 20 Faz 1: tekrar sıklığı ve seri uzatma.
-- Kodla birlikte; var olan veriye dokunmaz, tekrarı zararsızdır. seriler satırı olmayan eski seri haftalıktır (Tekrar::bilgi).
SET NAMES utf8mb4;

ALTER TABLE notlar
    ADD COLUMN IF NOT EXISTS seri_gun DATE NULL AFTER seri_id;

CREATE TABLE IF NOT EXISTS seriler (
    id            INT UNSIGNED NOT NULL,
    kullanici_id  INT UNSIGNED NOT NULL,
    siklik        ENUM('gun','hafta','iki_hafta','ay') NOT NULL,
    baslangic     DATE         NOT NULL,
    surekli       TINYINT(1)   NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY ix_seri_kullanici (kullanici_id),
    CONSTRAINT fk_seri_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
