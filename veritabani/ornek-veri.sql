-- Hazır eklenti türleri ve asistan şablonları (kullanici_id NULL = herkese açık).
-- Tekrar çalıştırılabilir: var olan hazır tür/şablon/soru yeniden eklenmez.
-- sema.sql'den sonra çalıştırılır. Kullanıcı eklemez (kayıt uygulamadan yapılır).

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- ---------------------------------------------------------------------------
-- Hazır eklenti türleri (yalnızca bunlar; kullanıcı yalnızca kendi sayı türünü ekler)
-- Zaman: tek tarih-tipli hazır tür (başlangıç gün + isteğe bağlı saat, isteğe bağlı bitiş)
-- ---------------------------------------------------------------------------
INSERT IGNORE INTO eklenti_turleri (kullanici_id, ad, tip, ayarlar, sira) VALUES
    (NULL, 'Zaman',    'tarih',      '{"saat": true}',                  1),
    (NULL, 'Açıklama', 'uzun_metin', NULL,                              2),
    (NULL, 'Para',     'para',       '{"para_birimi": "TRY"}',          3),
    (NULL, 'Adres',    'konum',      NULL,                              4),
    (NULL, 'Dosya',    'dosya',      NULL,                              5);

-- ---------------------------------------------------------------------------
-- Hazır asistan şablonları (hedef liste/bölüm NULL: kullanıcının "Görevlerim" listesi)
-- ---------------------------------------------------------------------------
-- Her satır yalnızca aynı adlı hazır şablon yoksa eklenir.
INSERT INTO asistan_sablonlari (kullanici_id, ad, tur, baslik_kalibi, siklik, gun, saat, aktif)
SELECT NULL, v.ad, v.tur, v.baslik_kalibi, v.siklik, v.gun, v.saat, 0   -- hazır şablon çalışmaz; kullanıcı etkinleştirince kopyası çalışır
FROM (
    SELECT 'Ödev' AS ad, 'not' AS tur, NULL AS baslik_kalibi, NULL AS siklik, NULL AS gun, NULL AS saat
    UNION ALL SELECT 'Haftalık harcama', 'periyodik', 'Harcama · {tarih}', 'haftalik', 7, '20:00:00'
    UNION ALL SELECT 'Uyku düzeni', 'periyodik', 'Uyku · {tarih}', 'gunluk', NULL, '09:00:00'
) AS v
WHERE NOT EXISTS (
    SELECT 1 FROM asistan_sablonlari a WHERE a.ad = v.ad AND a.kullanici_id IS NULL
);

-- Sorular: (şablon, sıra) çifti yoksa eklenir.
INSERT INTO asistan_sorulari (sablon_id, sira, metin, eklenti_turu_id, zorunlu, bitis_sor)
SELECT s.id, v.sira, v.metin, t.id, v.zorunlu, v.bitis_sor
FROM (
    SELECT 'Ödev' AS sablon, 1 AS sira, 'Son teslim tarihi ne?' AS metin, 'Zaman' AS tur, 1 AS zorunlu, 0 AS bitis_sor
    UNION ALL SELECT 'Ödev', 2, 'Ödevin açıklaması?', 'Açıklama', 0, 0
    UNION ALL SELECT 'Ödev', 3, 'Verilen bir döküman var mı?', 'Dosya', 0, 0
    UNION ALL SELECT 'Haftalık harcama', 1, 'Bu hafta ne kadar harcadın?', 'Para', 1, 0
    UNION ALL SELECT 'Uyku düzeni', 1, 'Ne zaman yattın, ne zaman kalktın?', 'Zaman', 1, 1
) AS v
JOIN asistan_sablonlari s ON s.ad = v.sablon AND s.kullanici_id IS NULL
JOIN eklenti_turleri t ON t.ad = v.tur AND t.kullanici_id IS NULL
WHERE NOT EXISTS (
    SELECT 1 FROM asistan_sorulari q WHERE q.sablon_id = s.id AND q.sira = v.sira
);
