<?php
// IP başına hız sınırı (kayıt, şifremi unuttum, doğrulama yeniden gönderme, e-posta değiştirme).
// Her deneme hiz_kayitlari'na bir satır yazar; pencere içindeki satır sayısı sınıra ulaşmışsa 429 verilir.
// Sınır yalnızca IP'ye bağlıdır (e-postaya değil): "şifremi unuttum"da hesabın var olup olmadığı yanıttan sezilemez.
// Sınırlar config → 'hiz_siniri' ile ezilir: ['kayit' => [adet, saniye], …]

class HizSiniri
{
    public const MESAJ = 'Çok fazla deneme. Biraz sonra tekrar dene.';

    private const VARSAYILAN = [
        'kayit'           => [10, 900],    // 15 dakikada 10 kayıt denemesi
        'sifirlama'       => [5, 3600],    // saatte 5 şifre sıfırlama isteği
        'dogrulama'       => [5, 3600],    // saatte 5 doğrulama e-postası isteği
        'eposta_degistir' => [5, 3600],    // saatte 5 e-posta değiştirme isteği
    ];

    /**
     * Denemeyi sayar. Sınır aşılmamışsa kaydeder ve true verir; aşılmışsa 429 yanıtını kendisi yazar ve false verir
     * (çağıran hemen döner). Reddedilen denemeler sayılmaz: bekleme, ilk denemeler pencereden çıkınca biter.
     */
    public static function izin(string $eylem): bool
    {
        [$adet, $saniye] = self::sinir($eylem);
        $ip = Istek::ip();
        $pdo = Veritabani::baglan();
        $s = $pdo->prepare(
            'SELECT COUNT(*), MIN(zaman) FROM hiz_kayitlari
             WHERE eylem = ? AND ip = ? AND zaman > DATE_SUB(NOW(), INTERVAL ? SECOND)'
        );
        $s->execute([$eylem, $ip, $saniye]);
        [$sayi, $enEski] = $s->fetch(PDO::FETCH_NUM);
        if ((int) $sayi >= $adet) {
            $bekle = max(1, $saniye - (time() - (int) strtotime($enEski . ' UTC')));
            header('Retry-After: ' . $bekle);
            Yanit::hata(429, self::MESAJ);
            return false;
        }
        $pdo->prepare('INSERT INTO hiz_kayitlari (eylem, ip) VALUES (?, ?)')->execute([$eylem, $ip]);
        return true;
    }

    /** @return array{0:int,1:int} [en çok deneme, pencere saniyesi] */
    private static function sinir(string $eylem): array
    {
        $c = Yapilandirma::al('hiz_siniri.' . $eylem);
        if (is_array($c) && count($c) === 2 && (int) $c[0] > 0 && (int) $c[1] > 0) {
            return [(int) $c[0], (int) $c[1]];
        }
        return self::VARSAYILAN[$eylem];
    }
}
