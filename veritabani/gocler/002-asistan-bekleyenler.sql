-- Aşama 7: periyodik sorular için bekleyen kayıt.
-- Cron, zamanı gelen etkin periyodik şablon için bir satır ekler; kullanıcı Gelen Kutusu'ndan cevaplar (→ not_id dolar),
-- atlar ya da yenisi gelince "kacirildi" olur. Bir şablonun en çok bir "bekliyor" satırı olur (uygulama sağlar).
CREATE TABLE asistan_bekleyenler (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kullanici_id  INT UNSIGNED NOT NULL,
    sablon_id     INT UNSIGNED NOT NULL,
    durum         ENUM('bekliyor','cevaplandi','atlandi','kacirildi') NOT NULL DEFAULT 'bekliyor',
    not_id        INT UNSIGNED NULL,            -- cevaptan oluşan not
    olusturma     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_bekleyen_kullanici (kullanici_id, durum),
    KEY ix_bekleyen_sablon (sablon_id, durum),
    KEY ix_bekleyen_not (not_id),
    CONSTRAINT fk_bekleyen_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id) ON DELETE CASCADE,
    CONSTRAINT fk_bekleyen_sablon FOREIGN KEY (sablon_id) REFERENCES asistan_sablonlari (id) ON DELETE CASCADE,
    CONSTRAINT fk_bekleyen_not FOREIGN KEY (not_id) REFERENCES notlar (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
