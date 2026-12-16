-- Faz 4: notlar.onemli (0/1) -> notlar.onem (0 = yok, 1-5). Eski "önemli" notlar 3 olur.
-- Sıra: önce yeni sütun + veri, sonra eski sütunun bağlı dizini ve sütunu (yarıda kalırsa veri kaybı olmaz).
ALTER TABLE notlar ADD COLUMN onem TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER onemli;
UPDATE notlar SET onem = 3 WHERE onemli = 1;
ALTER TABLE notlar DROP INDEX ix_not_onemli;
ALTER TABLE notlar DROP COLUMN onemli;
ALTER TABLE notlar ADD KEY ix_not_onem (kullanici_id, onem, silindi_at);
