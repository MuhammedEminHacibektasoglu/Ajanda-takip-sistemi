-- Aşama 16 Faz 1: tek "Zaman" eklentisi. 009'dan SONRA, BİR KEZ çalıştırılır (tekrarı desteklenmez: yedekten dönüp baştan çalıştırın).
-- Hazır "Tarih" ve "Zaman aralığı" türleri tek hazır türde birleşir: ad "Zaman" (tip tarih, ayarlar {"saat": true}), bitiş isteğe bağlıdır.
-- Değerler zaten kendi bitişini (deger_bitis) taşır: Zaman aralığı değerleri yalnızca "Zaman" türüne taşınır, hiçbir değer silinmez.
-- Adım 2-5 (veri dönüşümü) tek işlemdedir: hata olursa veri yarım kalmaz. DDL adımı (1) işlem dışıdır ve önce çalışır.
-- ADD COLUMN IF NOT EXISTS MariaDB'ye özgüdür (hedef: Hostinger MariaDB 12). Kodla birlikte (aynı yayında) uygulanmalı, öncesinde yedek alın.
-- İstemci için: mysql --default-character-set=utf8mb4 … < 010-tek-zaman.sql
-- (Yorumlarda noktalı virgül kullanmayın: betik çalıştırıcıları deyimleri ona göre böler.)
SET NAMES utf8mb4;

-- 1. Asistan sorusunda "bitişi de sor" (yalnızca tarih-tipli soruda 1 olabilir, uygulama zorlar)
ALTER TABLE asistan_sorulari ADD COLUMN IF NOT EXISTS bitis_sor TINYINT(1) NOT NULL DEFAULT 0 AFTER zorunlu;

START TRANSACTION;

-- 2. "Zaman" adlı kullanıcı sayı türü "Zaman (<id>)" olur (hazır tür adıyla aynı ad olmaz), adını {Zaman} yazan şablon kalıpları boşaltılır
UPDATE asistan_sablonlari a JOIN eklenti_turleri t ON t.kullanici_id = a.kullanici_id
SET a.baslik_kalibi = NULL
WHERE t.ad = 'Zaman' AND a.baslik_kalibi IS NOT NULL AND LOCATE('{Zaman}', a.baslik_kalibi) > 0;
UPDATE eklenti_turleri SET ad = CONCAT(ad, ' (', id, ')') WHERE kullanici_id IS NOT NULL AND ad = 'Zaman';

-- 3. Hazır Tarih → Zaman. Zaman aralığı türü ve değerleri/soruları Zaman'a taşınır
SELECT id INTO @tarih_id FROM eklenti_turleri WHERE kullanici_id IS NULL AND ad = 'Tarih';
SELECT id INTO @aralik_id FROM eklenti_turleri WHERE kullanici_id IS NULL AND ad = 'Zaman aralığı';
UPDATE eklenti_turleri SET ad = 'Zaman', ayarlar = '{"saat": true}', sira = 1 WHERE id = @tarih_id;
UPDATE not_eklentileri SET tur_id = @tarih_id WHERE tur_id = @aralik_id;
-- Zaman aralığı soruları (hazır Uyku düzeni ve kullanıcı kopyaları, kullanıcı şablonları) Zaman'a taşınır ve bitişi de sorar
UPDATE asistan_sorulari SET eklenti_turu_id = @tarih_id, bitis_sor = 1 WHERE eklenti_turu_id = @aralik_id;
-- Başlık kalıplarında {Tarih} ve {Zaman aralığı} yer tutucuları {Zaman} olur
UPDATE asistan_sablonlari SET baslik_kalibi = REPLACE(REPLACE(baslik_kalibi, '{Tarih}', '{Zaman}'), '{Zaman aralığı}', '{Zaman}')
WHERE baslik_kalibi IS NOT NULL;

-- 4. Zaman aralığı türü silinir (artık değeri ve sorusu yok)
DELETE FROM eklenti_turleri WHERE id = @aralik_id;

-- 5. Hazır tür sırası
UPDATE eklenti_turleri SET sira = 2 WHERE kullanici_id IS NULL AND ad = 'Açıklama';
UPDATE eklenti_turleri SET sira = 3 WHERE kullanici_id IS NULL AND ad = 'Para';
UPDATE eklenti_turleri SET sira = 4 WHERE kullanici_id IS NULL AND ad = 'Adres';
UPDATE eklenti_turleri SET sira = 5 WHERE kullanici_id IS NULL AND ad = 'Dosya';

COMMIT;
