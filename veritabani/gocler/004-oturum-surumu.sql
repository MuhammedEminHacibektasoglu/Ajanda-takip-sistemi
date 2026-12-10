-- Aşama 8: şifre değişince / "diğer oturumlardan çık" ile diğer oturumları düşürmek için sürüm sayacı.
-- Oturum girişte sürümü saklar, giris_gerekli her istekte karşılaştırır. Göçten önce açılmış oturumlar bir kez düşer (yeniden giriş).
ALTER TABLE kullanicilar ADD COLUMN oturum_surumu INT UNSIGNED NOT NULL DEFAULT 1 AFTER saat_dilimi;
