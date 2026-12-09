-- Aşama 6: hatırlatıcıların hesaplanmış tetik zamanı ve bildirim listesi dizini.
-- tetik_utc: ana tarihten once_dakika dakika önce (UTC). Ana tarih yoksa NULL (cron yok sayar).
-- Saatsiz ana tarihte "tam zamanında" = o gün kullanıcının saat diliminde 09:00 (config: bildirim.saatsiz_saat).
ALTER TABLE hatirlaticilar
    ADD COLUMN tetik_utc DATETIME NULL AFTER once_dakika,
    DROP KEY ix_hatirlatici_bekleyen,
    ADD KEY ix_hatirlatici_tetik (gonderildi, tetik_utc);

ALTER TABLE bildirimler
    ADD KEY ix_bildirim_liste (kullanici_id, id);
