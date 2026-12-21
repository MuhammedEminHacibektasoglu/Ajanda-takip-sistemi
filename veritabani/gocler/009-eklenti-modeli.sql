-- Aşama 15 Faz 1: eklenti modeli yeniden tanımı. BİR KEZ çalıştırılır (tekrarı zararsız görünse de desteklenmez: yedekten dönüp baştan çalıştırın).
-- Adım 2-7 (veri dönüşümü) tek işlemdedir: hata olursa veri yarım kalmaz. DDL adımları (1 ve 8) işlem dışıdır.
-- ADD COLUMN IF NOT EXISTS MariaDB'ye özgüdür (hedef: Hostinger MariaDB 12).
-- Kodla birlikte (aynı yayında) uygulanmalı; öncesinde veritabanının yedeğini alın.
--
-- Sonuç: hazır türler yalnızca Tarih, Zaman aralığı, Açıklama, Para, Adres, Dosya. Kullanıcı yalnızca kendi sayı türünü tutar.
-- Görevde en çok bir tarih-tipli eklenti (ana_tarih = 1). Silinen türlerin değerleri silinir; silinen dosya eklentilerinin yükleme
-- satırları bağsız kalır (ON DELETE SET NULL) ve Temizlik cron'u 24 saat sonra dosyalarıyla birlikte siler.
-- İstemci için: mysql --default-character-set=utf8mb4 … < 009-eklenti-modeli.sql
-- (Yorumlarda noktalı virgül kullanmayın: betik çalıştırıcıları deyimleri ona göre böler.)
SET NAMES utf8mb4;

-- 1. Zamansal güvence sütunu (yalnızca Zaman aralığı eklentisinde 1 olabilir)
ALTER TABLE not_eklentileri ADD COLUMN IF NOT EXISTS guvence TINYINT(1) NOT NULL DEFAULT 0 AFTER saat_var;

START TRANSACTION;

-- 2. Hazır tür adlarıyla çakışan kullanıcı sayı türleri "<ad> (<id>)" olur
-- Eski adı {Ad} biçiminde içeren, o kullanıcının şablon başlık kalıpları boşaltılır (yer tutucu artık başka türe işaret ederdi)
UPDATE asistan_sablonlari a JOIN eklenti_turleri t ON t.kullanici_id = a.kullanici_id
SET a.baslik_kalibi = NULL
WHERE t.tip = 'sayi' AND t.ad IN ('Zaman aralığı', 'Para', 'Adres', 'Dosya')
  AND a.baslik_kalibi IS NOT NULL AND LOCATE(CONCAT('{', t.ad, '}'), a.baslik_kalibi) > 0;
UPDATE eklenti_turleri SET ad = CONCAT(ad, ' (', id, ')')
WHERE kullanici_id IS NOT NULL AND tip = 'sayi' AND ad IN ('Zaman aralığı', 'Para', 'Adres', 'Dosya');

-- 3. Hazır türler: Tarih (bitişsiz), yeni Zaman aralığı (bitiş zorunlu), yeniden adlandırmalar
INSERT IGNORE INTO eklenti_turleri (kullanici_id, ad, tip, ayarlar, sira) VALUES
    (NULL, 'Zaman aralığı', 'tarih', '{"saat": true, "bitis": true}', 2);
SELECT id INTO @tarih_id FROM eklenti_turleri WHERE kullanici_id IS NULL AND ad = 'Tarih';
SELECT id INTO @zaman_id FROM eklenti_turleri WHERE kullanici_id IS NULL AND ad = 'Zaman aralığı';
UPDATE eklenti_turleri SET ayarlar = '{"saat": true, "bitis": false}', sira = 1 WHERE id = @tarih_id;
UPDATE eklenti_turleri SET sira = 3 WHERE kullanici_id IS NULL AND ad = 'Açıklama';
UPDATE eklenti_turleri SET ad = 'Para',  sira = 4 WHERE kullanici_id IS NULL AND ad = 'Harcama';
UPDATE eklenti_turleri SET ad = 'Adres', sira = 5 WHERE kullanici_id IS NULL AND ad = 'Konum';
UPDATE eklenti_turleri SET ad = 'Dosya', sira = 6 WHERE kullanici_id IS NULL AND ad = 'Döküman';
-- Adres en çok 250 karakter
UPDATE not_eklentileri e JOIN eklenti_turleri t ON t.id = e.tur_id
SET e.deger_metin = LEFT(e.deger_metin, 250)
WHERE t.kullanici_id IS NULL AND t.tip = 'konum';

-- 4. Görev başına tek zaman eklentisi
-- Güvenlik: tarih eklentisi olup ana tarihi olmayan görevde en küçük id'li eklenti ana olur (değişmez gereği zaten böyle olmalı)
UPDATE not_eklentileri e
JOIN (SELECT MIN(x.id) AS id FROM not_eklentileri x JOIN eklenti_turleri t ON t.id = x.tur_id
      WHERE t.tip = 'tarih' GROUP BY x.not_id HAVING COUNT(x.ana_tarih) = 0) k ON k.id = e.id
SET e.ana_tarih = 1;
-- Ana olmayan tarih eklentileri silinir
DELETE e FROM not_eklentileri e JOIN eklenti_turleri t ON t.id = e.tur_id
WHERE t.tip = 'tarih' AND e.ana_tarih IS NULL;
-- Bitişi gerçekten olanlar (bitiş başlangıçtan sonra) Zaman aralığına, olmayanlar Tarih'e taşınır (Teslim tarihi ve kullanıcı tarih türleri dahil)
UPDATE not_eklentileri e JOIN eklenti_turleri t ON t.id = e.tur_id
SET e.tur_id = @zaman_id
WHERE t.tip = 'tarih' AND e.deger_bitis IS NOT NULL AND e.deger_bitis > e.deger_tarih;
UPDATE not_eklentileri e JOIN eklenti_turleri t ON t.id = e.tur_id
SET e.tur_id = @tarih_id, e.deger_bitis = NULL
WHERE t.tip = 'tarih' AND e.tur_id <> @zaman_id;

-- 5. Kaldırılacak türler: hazır Süre, Bağlantı, Ders, Uyku kalitesi, Teslim tarihi ve kullanıcıların sayı olmayan türleri
CREATE TEMPORARY TABLE kalkan_tur (
    id INT UNSIGNED NOT NULL PRIMARY KEY,
    kullanici_id INT UNSIGNED NULL,
    ad VARCHAR(40) NOT NULL
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO kalkan_tur (id, kullanici_id, ad)
SELECT id, kullanici_id, ad FROM eklenti_turleri
WHERE (kullanici_id IS NULL AND (tip IN ('metin', 'sure', 'baglanti', 'secim', 'evet_hayir') OR ad = 'Teslim tarihi'))
   OR (kullanici_id IS NOT NULL AND tip <> 'sayi');

-- 6. Asistan
-- 6a. Tarih-tipli kaldırılan türlerdeki sorular (Teslim tarihi, kullanıcı tarih türleri) hazır Tarih'e taşınır (soru kaybolmasın)
UPDATE asistan_sorulari q JOIN eklenti_turleri t ON t.id = q.eklenti_turu_id
SET q.eklenti_turu_id = @tarih_id
WHERE t.tip = 'tarih' AND t.id NOT IN (@tarih_id, @zaman_id);
-- 6b. Başlık kalıbı: yeniden adlandırılan türlerin yer tutucuları güncellenir, kaldırılan türe atıf yapan kalıp boşaltılır
UPDATE asistan_sablonlari SET baslik_kalibi = REPLACE(REPLACE(baslik_kalibi, '{Harcama}', '{Para}'), '{Konum}', '{Adres}')
WHERE baslik_kalibi IS NOT NULL;
UPDATE asistan_sablonlari a SET a.baslik_kalibi = NULL
WHERE a.baslik_kalibi IS NOT NULL AND EXISTS (
    SELECT 1 FROM kalkan_tur k
    WHERE (k.kullanici_id IS NULL OR k.kullanici_id = a.kullanici_id) AND LOCATE(CONCAT('{', k.ad, '}'), a.baslik_kalibi) > 0
);
-- 6c. Hazır Ödev ve Uyku düzeni (ve kullanıcıdaki etkinleştirme kopyaları) yeni sorulara getirilir. Haftalık harcama aynen (tür kimliği aynı kaldı)
CREATE TEMPORARY TABLE hedef_sablon (
    sablon_id INT UNSIGNED NOT NULL PRIMARY KEY,
    hazir_ad VARCHAR(60) NOT NULL
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO hedef_sablon (sablon_id, hazir_ad)
SELECT id, ad FROM asistan_sablonlari WHERE kullanici_id IS NULL AND ad IN ('Ödev', 'Uyku düzeni');
INSERT INTO hedef_sablon (sablon_id, hazir_ad)
SELECT c.id, h.ad FROM asistan_sablonlari c JOIN asistan_sablonlari h ON h.id = c.kaynak_sablon_id
WHERE h.kullanici_id IS NULL AND h.ad IN ('Ödev', 'Uyku düzeni');
DELETE FROM asistan_sorulari WHERE sablon_id IN (SELECT sablon_id FROM hedef_sablon);
CREATE TEMPORARY TABLE yeni_soru (
    hazir_ad VARCHAR(60) NOT NULL,
    sira INT NOT NULL,
    metin VARCHAR(200) NOT NULL,
    tur_ad VARCHAR(40) NOT NULL,
    zorunlu TINYINT(1) NOT NULL
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO yeni_soru (hazir_ad, sira, metin, tur_ad, zorunlu) VALUES
    ('Ödev', 1, 'Son teslim tarihi ne?', 'Tarih', 1),
    ('Ödev', 2, 'Ödevin açıklaması?', 'Açıklama', 0),
    ('Ödev', 3, 'Verilen bir döküman var mı?', 'Dosya', 0),
    ('Uyku düzeni', 1, 'Ne zaman yattın, ne zaman kalktın?', 'Zaman aralığı', 1);
INSERT INTO asistan_sorulari (sablon_id, sira, metin, eklenti_turu_id, zorunlu)
SELECT h.sablon_id, y.sira, y.metin, t.id, y.zorunlu
FROM hedef_sablon h
JOIN yeni_soru y ON y.hazir_ad = h.hazir_ad
JOIN eklenti_turleri t ON t.kullanici_id IS NULL AND t.ad = y.tur_ad;
UPDATE asistan_sablonlari a JOIN hedef_sablon h ON h.sablon_id = a.id SET a.baslik_kalibi = NULL WHERE h.hazir_ad = 'Ödev';
-- 6d. Kaldırılan türlere bağlı kalan sorular silinir
DELETE q FROM asistan_sorulari q JOIN kalkan_tur k ON k.id = q.eklenti_turu_id;
-- 6e. Sıra düzeltilir, birden çok tarih sorusu kalan şablonda ilki dışındakiler silinir, sıra yeniden düzeltilir
UPDATE asistan_sorulari q
JOIN (SELECT id, ROW_NUMBER() OVER (PARTITION BY sablon_id ORDER BY sira, id) AS yeni FROM asistan_sorulari) r ON r.id = q.id
SET q.sira = r.yeni;
DELETE q FROM asistan_sorulari q
JOIN eklenti_turleri t ON t.id = q.eklenti_turu_id AND t.tip = 'tarih'
JOIN (SELECT q2.sablon_id, MIN(q2.sira) AS ilk FROM asistan_sorulari q2
      JOIN eklenti_turleri t2 ON t2.id = q2.eklenti_turu_id AND t2.tip = 'tarih' GROUP BY q2.sablon_id) m ON m.sablon_id = q.sablon_id
WHERE q.sira > m.ilk;
UPDATE asistan_sorulari q
JOIN (SELECT id, ROW_NUMBER() OVER (PARTITION BY sablon_id ORDER BY sira, id) AS yeni FROM asistan_sorulari) r ON r.id = q.id
SET q.sira = r.yeni;
-- 6f. Sorusu kalmayan kullanıcı şablonları silinir (bekleyen kayıtları CASCADE ile gider, bildirimleri okundu olur)
UPDATE bildirimler b JOIN asistan_sablonlari a ON a.id = b.sablon_id SET b.okundu = 1
WHERE a.kullanici_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM asistan_sorulari q WHERE q.sablon_id = a.id);
DELETE a FROM asistan_sablonlari a
WHERE a.kullanici_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM asistan_sorulari q WHERE q.sablon_id = a.id);

-- 7. Kaldırılan türler silinir (değerleri CASCADE ile gider)
DELETE t FROM eklenti_turleri t JOIN kalkan_tur k ON k.id = t.id;
DROP TEMPORARY TABLE kalkan_tur;
DROP TEMPORARY TABLE hedef_sablon;
DROP TEMPORARY TABLE yeni_soru;

COMMIT;

-- 8. Tip listesi daraltılır, kullanılmayan soru sütunları (secenekler, ana_tarih_mi) düşürülür
ALTER TABLE eklenti_turleri MODIFY tip ENUM('tarih', 'uzun_metin', 'sayi', 'para', 'konum', 'dosya') NOT NULL;
ALTER TABLE asistan_sorulari DROP COLUMN secenekler, DROP COLUMN ana_tarih_mi;
