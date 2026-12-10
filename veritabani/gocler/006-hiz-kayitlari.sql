-- Aşama 11a: IP başına hız sınırı (kayıt, şifremi unuttum, doğrulama yeniden gönderme, e-posta değiştirme).
-- Her deneme bir satırdır; sınır aşılıp aşılmadığı pencere içindeki satır sayısından bakılır. Eski satırlar cron (e) adımıyla silinir.
CREATE TABLE hiz_kayitlari (
    id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    eylem  VARCHAR(24)  NOT NULL,
    ip     VARCHAR(45)  NOT NULL,
    zaman  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_hiz_eylem (eylem, ip, zaman),
    KEY ix_hiz_zaman (zaman)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
