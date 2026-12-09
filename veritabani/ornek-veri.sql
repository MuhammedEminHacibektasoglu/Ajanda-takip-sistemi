-- Hazır eklenti türleri ve asistan şablonları (kullanici_id NULL = herkese açık).
-- sema.sql'den sonra çalıştırılır. Kullanıcı eklemez (kayıt uygulamadan yapılır).

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- ---------------------------------------------------------------------------
-- Hazır eklenti türleri
-- ---------------------------------------------------------------------------
INSERT INTO eklenti_turleri (kullanici_id, ad, tip, ayarlar, sira) VALUES
    (NULL, 'Tarih',         'tarih',      '{"saat": true, "bitis": true}',   1),
    (NULL, 'Teslim tarihi', 'tarih',      '{"saat": true, "bitis": false}',  2),
    (NULL, 'Açıklama',      'uzun_metin', NULL,                              3),
    (NULL, 'Konum',         'konum',      NULL,                              4),
    (NULL, 'Harcama',       'para',       '{"para_birimi": "TRY"}',          5),
    (NULL, 'Süre',          'sure',       '{"birim": "dakika"}',             6),
    (NULL, 'Döküman',       'dosya',      NULL,                              7),
    (NULL, 'Bağlantı',      'baglanti',   NULL,                              8),
    (NULL, 'Ders',          'metin',      NULL,                              9);

-- ---------------------------------------------------------------------------
-- Hazır asistan şablonları (hedef liste/bölüm NULL: kullanıcının "Notlar" listesi)
-- ---------------------------------------------------------------------------
INSERT INTO asistan_sablonlari (kullanici_id, ad, tur, baslik_kalibi, siklik, gun, saat, aktif) VALUES
    (NULL, 'Ödev',             'not',       '{Ders} ödevi',          NULL,       NULL, NULL,       1),
    (NULL, 'Haftalık harcama', 'periyodik', 'Harcama · {tarih}',     'haftalik', 7,    '20:00:00', 1),
    (NULL, 'Uyku düzeni',      'periyodik', 'Uyku · {tarih}',        'gunluk',   NULL, '09:00:00', 1);

-- Ödev
INSERT INTO asistan_sorulari (sablon_id, sira, metin, eklenti_turu_id, zorunlu, ana_tarih_mi) VALUES
    ((SELECT id FROM asistan_sablonlari WHERE ad = 'Ödev' AND kullanici_id IS NULL), 1,
     'Ödev hangi dersin?',
     (SELECT id FROM eklenti_turleri WHERE ad = 'Ders' AND kullanici_id IS NULL), 1, 0),
    ((SELECT id FROM asistan_sablonlari WHERE ad = 'Ödev' AND kullanici_id IS NULL), 2,
     'Son teslim tarihi ne?',
     (SELECT id FROM eklenti_turleri WHERE ad = 'Teslim tarihi' AND kullanici_id IS NULL), 1, 1),
    ((SELECT id FROM asistan_sablonlari WHERE ad = 'Ödev' AND kullanici_id IS NULL), 3,
     'Ödev için verilen bir döküman var mı?',
     (SELECT id FROM eklenti_turleri WHERE ad = 'Döküman' AND kullanici_id IS NULL), 0, 0);

-- Haftalık harcama (haftalık, pazar 20:00)
INSERT INTO asistan_sorulari (sablon_id, sira, metin, eklenti_turu_id, zorunlu, ana_tarih_mi) VALUES
    ((SELECT id FROM asistan_sablonlari WHERE ad = 'Haftalık harcama' AND kullanici_id IS NULL), 1,
     'Bu hafta ne kadar harcadın?',
     (SELECT id FROM eklenti_turleri WHERE ad = 'Harcama' AND kullanici_id IS NULL), 1, 0);

-- Uyku düzeni (günlük, 09:00)
INSERT INTO asistan_sorulari (sablon_id, sira, metin, eklenti_turu_id, zorunlu, ana_tarih_mi) VALUES
    ((SELECT id FROM asistan_sablonlari WHERE ad = 'Uyku düzeni' AND kullanici_id IS NULL), 1,
     'Dün gece kaç saat uyudun?',
     (SELECT id FROM eklenti_turleri WHERE ad = 'Süre' AND kullanici_id IS NULL), 1, 0);
