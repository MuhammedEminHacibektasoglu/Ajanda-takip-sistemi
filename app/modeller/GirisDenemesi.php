<?php
// Giriş hız sınırı: aynı e-posta + IP için 15 dakikada 5 hatalı denemeden sonra bekleme.
// Kayıtlı olmayan e-postalar da sayılır (kilit, hesabın var olduğunu belli etmesin).

class GirisDenemesi
{
    public static function hataKaydet(string $eposta, string $ip): void
    {
        Veritabani::baglan()
            ->prepare('INSERT INTO giris_denemeleri (eposta, ip, basarili) VALUES (?, ?, 0)')
            ->execute([$eposta, $ip]);
    }

    /**
     * Başarılı girişi kaydeder (yönetim panelinde "son girişler" için). E-posta başına yalnızca son 10 başarılı giriş tutulur.
     * Hız sınırı yalnızca basarili = 0 satırlarına bakar.
     */
    public static function basariKaydet(string $eposta, string $ip): void
    {
        $pdo = Veritabani::baglan();
        $pdo->prepare('INSERT INTO giris_denemeleri (eposta, ip, basarili) VALUES (?, ?, 1)')->execute([$eposta, $ip]);
        // İç sorgu türetilmiş tablodur: MySQL, silinen tabloyu aynı sorguda doğrudan okutmaz
        $pdo->prepare(
            'DELETE FROM giris_denemeleri WHERE eposta = ? AND basarili = 1 AND id NOT IN (
                 SELECT id FROM (SELECT id FROM giris_denemeleri WHERE eposta = ? AND basarili = 1 ORDER BY id DESC LIMIT 10) AS son)'
        )->execute([$eposta, $eposta]);
    }

    /** Hâlâ beklemesi gereken saniye; sınır aşılmadıysa 0. */
    public static function beklemeSaniyesi(string $eposta, string $ip): int
    {
        // SQL'deki 15 dakika ve OFFSET 4 (= 5. en yeni hata) sabittir; sorguya değişken birleştirilmez.
        // Pencere içindeki son 5 hatadan en eskisi pencereden çıkınca sayı 5'in altına düşer
        $s = Veritabani::baglan()->prepare(
            'SELECT TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(zaman, INTERVAL 15 MINUTE))
             FROM giris_denemeleri
             WHERE eposta = ? AND ip = ? AND basarili = 0
               AND zaman > DATE_SUB(NOW(), INTERVAL 15 MINUTE)
             ORDER BY zaman DESC LIMIT 1 OFFSET 4'
        );
        $s->execute([$eposta, $ip]);
        $saniye = $s->fetchColumn();
        return ($saniye === false || $saniye === null) ? 0 : max(1, (int) $saniye);
    }

    /** Başarılı girişte (ya da şifre sıfırlanınca) bu e-postanın hatalı deneme sayacı sıfırlanır (başarılı giriş kayıtları kalır); $ip null ise tüm IP adresleri. */
    public static function temizle(string $eposta, ?string $ip = null): void
    {
        if ($ip === null) {
            Veritabani::baglan()->prepare('DELETE FROM giris_denemeleri WHERE eposta = ? AND basarili = 0')->execute([$eposta]);
        } else {
            Veritabani::baglan()->prepare('DELETE FROM giris_denemeleri WHERE eposta = ? AND ip = ? AND basarili = 0')->execute([$eposta, $ip]);
        }
    }
}
