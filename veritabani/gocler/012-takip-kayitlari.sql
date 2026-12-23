-- Aşama 19 Faz 1: takip kayıtları. Periyodik soruların cevapları açık görev değil, tamamlanmış kayıttır.
-- Kodla birlikte, BİR KEZ. Bekleyen kaydı temizlenmiş (90 günden eski) cevaplar izlenemez, olduğu gibi kalır.
SET NAMES utf8mb4;

ALTER TABLE notlar ADD COLUMN IF NOT EXISTS takip TINYINT(1) NOT NULL DEFAULT 0 AFTER sira;

-- guncelleme kendine atanır: göç, kaydı "bugün düzenlenmiş" göstermesin
UPDATE notlar n
JOIN asistan_bekleyenler b ON b.not_id = n.id AND b.kullanici_id = n.kullanici_id AND b.durum = 'cevaplandi'
SET n.takip = 1, n.tamamlandi_at = COALESCE(n.tamamlandi_at, n.olusturma), n.guncelleme = n.guncelleme;
