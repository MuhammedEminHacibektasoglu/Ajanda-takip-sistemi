-- Aşama 17 Faz 4: etiketler (renksiz ad, görevde çok etiket, kullanıcıya özel). Tekrar çalıştırılabilir (IF NOT EXISTS).
-- Ad harmanlaması utf8mb4_turkish_ci: büyük/küçük harf Türkçe kurallarıyla eşittir, "saç" ile "sac" ayrı etiketlerdir.
-- Kodla birlikte (aynı yayında) uygulanmalı: her uygulama sayfası bu tabloları okur.
-- İstemci için: mysql --default-character-set=utf8mb4 … < 011-etiketler.sql
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS etiketler (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kullanici_id  INT UNSIGNED NOT NULL,
    ad            VARCHAR(50)  CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
    olusturma     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_etiket_ad (kullanici_id, ad),
    CONSTRAINT fk_etiket_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS not_etiketleri (
    not_id     INT UNSIGNED NOT NULL,
    etiket_id  INT UNSIGNED NOT NULL,
    PRIMARY KEY (not_id, etiket_id),
    KEY ix_not_etiket_etiket (etiket_id),
    CONSTRAINT fk_not_etiket_not FOREIGN KEY (not_id) REFERENCES notlar (id) ON DELETE CASCADE,
    CONSTRAINT fk_not_etiket_etiket FOREIGN KEY (etiket_id) REFERENCES etiketler (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
