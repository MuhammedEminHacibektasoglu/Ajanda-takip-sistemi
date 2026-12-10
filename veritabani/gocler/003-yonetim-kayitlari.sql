-- Aşama 10: yönetim paneli denetim kaydı. (Başarılı girişler de giris_denemeleri'ne basarili=1 olarak yazılır; şema değişmez.)
-- Yönetici ya da hedef kullanıcı silinince kayıt kalır (sütun NULL olur); kim olduğu ayrinti JSON'undadır.
CREATE TABLE yonetim_kayitlari (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    yonetici_id         INT UNSIGNED NULL,
    hedef_kullanici_id  INT UNSIGNED NULL,
    islem               VARCHAR(32)  NOT NULL,   -- askiya_al | etkinlestir | yonetici_yap | yetkiyi_al | sil | dogrulama_gonder
    ayrinti             JSON         NULL,       -- yonetici_eposta, hedef_id, hedef_eposta, gerekce …
    zaman               DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_yonetim_hedef (hedef_kullanici_id, zaman),
    KEY ix_yonetim_zaman (zaman),
    CONSTRAINT fk_yonetim_yonetici FOREIGN KEY (yonetici_id) REFERENCES kullanicilar (id) ON DELETE SET NULL,
    CONSTRAINT fk_yonetim_hedef FOREIGN KEY (hedef_kullanici_id) REFERENCES kullanicilar (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
