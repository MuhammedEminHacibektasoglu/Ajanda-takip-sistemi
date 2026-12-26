-- Site sahibi: öbür yöneticiler bu hesabı askıya alamaz, yetkisini alamaz, silemez.
-- Kodla birlikte; var olan veriye dokunmaz, tekrarı zararsızdır. Sonra: php veritabani/yonetici-yap.php eposta --sahip
SET NAMES utf8mb4;

ALTER TABLE kullanicilar
    ADD COLUMN IF NOT EXISTS site_sahibi TINYINT(1) NOT NULL DEFAULT 0 AFTER rol;
