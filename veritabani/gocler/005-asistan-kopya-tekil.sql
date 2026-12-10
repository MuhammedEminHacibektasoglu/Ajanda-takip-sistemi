-- Aşama 7 düzeltmesi: bir kullanıcının aynı hazır şablondan en çok bir etkinleştirme kopyası olur.
-- Eşzamanlı etkinleştirmeler yinelenen kopya üretmiş olabilir; önce temizlenir (en eski kopya kalır), sonra benzersizlik eklenir.
-- Tekrar çalıştırılamaz (indeks zaten varsa ikinci ADD hata verir); bir kez çalıştırın.

-- 1) Yinelenen kopyaların bekleyen soruları "kaçırıldı" olur
UPDATE asistan_bekleyenler b
JOIN asistan_sablonlari a ON a.id = b.sablon_id
SET b.durum = 'kacirildi'
WHERE b.durum = 'bekliyor'
  AND a.kaynak_sablon_id IS NOT NULL
  AND EXISTS (
      SELECT 1 FROM (SELECT id, kullanici_id, kaynak_sablon_id FROM asistan_sablonlari) e
      WHERE e.kullanici_id = a.kullanici_id AND e.kaynak_sablon_id = a.kaynak_sablon_id AND e.id < a.id
  );

-- 2) Yinelenen kopyaların okunmamış periyodik soru bildirimleri okundu olur
UPDATE bildirimler n
JOIN asistan_sablonlari a ON a.id = n.sablon_id
SET n.okundu = 1
WHERE n.tur = 'periyodik_soru' AND n.okundu = 0
  AND a.kaynak_sablon_id IS NOT NULL
  AND EXISTS (
      SELECT 1 FROM (SELECT id, kullanici_id, kaynak_sablon_id FROM asistan_sablonlari) e
      WHERE e.kullanici_id = a.kullanici_id AND e.kaynak_sablon_id = a.kaynak_sablon_id AND e.id < a.id
  );

-- 3) Yinelenen kopyalar silinir (soruları ve bekleyenleri CASCADE ile gider; üretilmiş notlar kalır)
DELETE a FROM asistan_sablonlari a
JOIN (
    SELECT kullanici_id, kaynak_sablon_id, MIN(id) AS kalan
    FROM asistan_sablonlari
    WHERE kaynak_sablon_id IS NOT NULL
    GROUP BY kullanici_id, kaynak_sablon_id
    HAVING COUNT(*) > 1
) d ON d.kullanici_id = a.kullanici_id AND d.kaynak_sablon_id = a.kaynak_sablon_id AND a.id <> d.kalan;

-- 4) Benzersizlik (kaynak NULL olan bağımsız şablonlar etkilenmez: NULL'lar birbirinden farklıdır)
ALTER TABLE asistan_sablonlari ADD UNIQUE KEY uq_sablon_kopya (kullanici_id, kaynak_sablon_id);
