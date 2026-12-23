-- Aşama 19 Faz 4: önem 0-5 yerine 0-3 (1-2 -> 1 düşük, 3 -> 2 orta, 4-5 -> 3 yüksek).
-- Kodla birlikte, BİR KEZ; geri dönüşü yoktur, önce yedek alın.
SET NAMES utf8mb4;

-- Kısıt bilerek dönüşümden ÖNCE eklenir: göç ikinci kez çalışırsa burada "zaten var" hatasıyla durur, değerler yeniden küçülmez.
-- Eski 4-5 değerleri kısıta henüz uymadığından denetim bu oturumda kapatılır (MariaDB'ye özgü).
SET SESSION check_constraint_checks = 0;
ALTER TABLE notlar ADD CONSTRAINT ck_not_onem CHECK (onem <= 3);

-- guncelleme kendine atanır: göç, görevleri "bugün düzenlenmiş" göstermesin
UPDATE notlar SET onem = CASE WHEN onem <= 2 THEN 1 WHEN onem = 3 THEN 2 ELSE 3 END, guncelleme = guncelleme WHERE onem > 0;
SET SESSION check_constraint_checks = 1;
