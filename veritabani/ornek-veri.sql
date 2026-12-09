-- Hazır eklenti türleri ve asistan şablonları (kullanici_id NULL = herkese açık).
-- Tekrar çalıştırılabilir: var olan hazır tür/şablon/soru yeniden eklenmez.
-- sema.sql'den sonra çalıştırılır. Kullanıcı eklemez (kayıt uygulamadan yapılır).

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- ---------------------------------------------------------------------------
-- Hazır eklenti türleri ("Uyku kalitesi": Uyku düzeni şablonunun ikinci sorusu için seçim türü)
-- ---------------------------------------------------------------------------
INSERT IGNORE INTO eklenti_turleri (kullanici_id, ad, tip, ayarlar, sira) VALUES
    (NULL, 'Tarih',         'tarih',      '{"saat": true, "bitis": true}',   1),
    (NULL, 'Teslim tarihi', 'tarih',      '{"saat": true, "bitis": false}',  2),
    (NULL, 'Açıklama',      'uzun_metin', NULL,                              3),
    (NULL, 'Konum',         'konum',      NULL,                              4),
    (NULL, 'Harcama',       'para',       '{"para_birimi": "TRY"}',          5),
    (NULL, 'Süre',          'sure',       '{"birim": "dakika"}',             6),
    (NULL, 'Döküman',       'dosya',      NULL,                              7),
    (NULL, 'Bağlantı',      'baglanti',   NULL,                              8),
    (NULL, 'Ders',          'metin',      NULL,                              9),
    (NULL, 'Uyku kalitesi', 'secim',      '{"secenekler": ["İyi", "Orta", "Kötü"]}', 10);

-- ---------------------------------------------------------------------------
-- Hazır asistan şablonları (hedef liste/bölüm NULL: kullanıcının "Notlar" listesi)
-- ---------------------------------------------------------------------------
-- Her satır yalnızca aynı adlı hazır şablon yoksa eklenir.
INSERT INTO asistan_sablonlari (kullanici_id, ad, tur, baslik_kalibi, siklik, gun, saat, aktif)
SELECT NULL, v.ad, v.tur, v.baslik_kalibi, v.siklik, v.gun, v.saat, 0   -- hazır şablon çalışmaz; kullanıcı etkinleştirince kopyası çalışır
FROM (
    SELECT 'Ödev' AS ad, 'not' AS tur, '{Ders} ödevi' AS baslik_kalibi, NULL AS siklik, NULL AS gun, NULL AS saat
    UNION ALL SELECT 'Haftalık harcama', 'periyodik', 'Harcama · {tarih}', 'haftalik', 7, '20:00:00'
    UNION ALL SELECT 'Uyku düzeni', 'periyodik', 'Uyku · {tarih}', 'gunluk', NULL, '09:00:00'
) AS v
WHERE NOT EXISTS (
    SELECT 1 FROM asistan_sablonlari a WHERE a.ad = v.ad AND a.kullanici_id IS NULL
);

-- Sorular: (şablon, sıra) çifti yoksa eklenir.
INSERT INTO asistan_sorulari (sablon_id, sira, metin, eklenti_turu_id, zorunlu, ana_tarih_mi)
SELECT s.id, v.sira, v.metin, t.id, v.zorunlu, v.ana_tarih_mi
FROM (
    SELECT 'Ödev' AS sablon, 1 AS sira, 'Ödev hangi dersin?' AS metin, 'Ders' AS tur, 1 AS zorunlu, 0 AS ana_tarih_mi
    UNION ALL SELECT 'Ödev', 2, 'Son teslim tarihi ne?', 'Teslim tarihi', 1, 1
    UNION ALL SELECT 'Ödev', 3, 'Ödev için verilen bir döküman var mı?', 'Döküman', 0, 0
    UNION ALL SELECT 'Haftalık harcama', 1, 'Bu hafta ne kadar harcadın?', 'Harcama', 1, 0
    UNION ALL SELECT 'Uyku düzeni', 1, 'Dün gece kaç saat uyudun?', 'Süre', 1, 0
    UNION ALL SELECT 'Uyku düzeni', 2, 'Uykunun kalitesi nasıldı?', 'Uyku kalitesi', 0, 0
) AS v
JOIN asistan_sablonlari s ON s.ad = v.sablon AND s.kullanici_id IS NULL
JOIN eklenti_turleri t ON t.ad = v.tur AND t.kullanici_id IS NULL
WHERE NOT EXISTS (
    SELECT 1 FROM asistan_sorulari q WHERE q.sablon_id = s.id AND q.sira = v.sira
);
