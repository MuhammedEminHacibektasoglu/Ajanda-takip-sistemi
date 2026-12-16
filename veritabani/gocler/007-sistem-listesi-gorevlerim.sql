-- Arayüz revizyonu (Faz 1): silinemez sistem listesinin adı "Notlar" -> "Görevlerim".
-- Kullanıcı içinde liste adı benzersiz (uq_liste_ad) olduğundan, "Görevlerim" adlı sıradan bir kullanıcı listesi
-- önce "Görevlerim (<id>)" olur (en çok 23 karakter; 24 sınırı içinde, id her liste için ayrı olduğundan çakışmaz).
-- İstemci için: mysql --default-character-set=utf8mb4 … < 007-sistem-listesi-gorevlerim.sql
SET NAMES utf8mb4;

UPDATE listeler SET ad = CONCAT('Görevlerim (', id, ')') WHERE sistem = 0 AND ad = 'Görevlerim';
UPDATE listeler SET ad = 'Görevlerim' WHERE sistem = 1 AND ad = 'Notlar';
