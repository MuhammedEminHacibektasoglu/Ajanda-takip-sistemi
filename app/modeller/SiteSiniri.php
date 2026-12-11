<?php
// Siteye bütün olarak uygulanan (IP'den bağımsız) sayaçlar: saatlik başarılı kayıt sayısı ve günlük giden e-posta sayısı.
// Saklama: yeni tablo gerekmez; mevcut hiz_kayitlari kullanılır (eylem 'site_kayit' / 'site_eposta', ip '*'). Eski satırları cron (e) siler.
// Yarış güvenliği: "say, sonra ekle" iki eşzamanlı istekte sınırı aşabilir. Bu yüzden ÖNCE satır eklenir (atomik INSERT),
// sonra pencere içindeki satırlar sayılır; sayı sınırı aşıyorsa kendi satırımız silinir ve istek reddedilir.
// Eşzamanlı isteklerde en kötü ihtimal gereksiz bir ret olur; sınırın aşılması olmaz. Kilit tutulmaz.

class SiteSiniri
{
    private const IP = '*';
    private const VARSAYILAN_KAYIT_SAATLIK = 30;
    private const VARSAYILAN_POSTA_GUNLUK = 300;

    /** Pencere ifadeleri sabittir (kullanıcı girdisi sorguya girmez). Veritabanı saati UTC'dir. */
    private const PENCERE = [
        'saat' => 'zaman > DATE_SUB(NOW(), INTERVAL 1 HOUR)',
        'gun'  => 'zaman >= UTC_DATE()',
    ];

    /** Bir kayıt kontenjanı ayırır; yer yoksa null. Kayıt başarısız olursa kayitBirak() ile geri verilir. */
    public static function kayitAyir(): ?int
    {
        return self::ayir('site_kayit', self::sinir('bot.kayit_saatlik', self::VARSAYILAN_KAYIT_SAATLIK), 'saat');
    }

    public static function kayitBirak(int $id): void
    {
        Veritabani::baglan()->prepare('DELETE FROM hiz_kayitlari WHERE id = ?')->execute([$id]);
    }

    /** Bugün (UTC) için bir giden e-posta hakkı ayırır; günlük sınır dolmuşsa false. Sınır 0 ise denetim kapalıdır. */
    public static function postaAyir(): bool
    {
        $sinir = self::sinir('posta.gunluk_sinir', self::VARSAYILAN_POSTA_GUNLUK);
        return $sinir <= 0 || self::ayir('site_eposta', $sinir, 'gun') !== null;
    }

    private static function sinir(string $anahtar, int $varsayilan): int
    {
        $d = Yapilandirma::al($anahtar, $varsayilan);
        return is_numeric($d) ? (int) $d : $varsayilan;
    }

    private static function ayir(string $eylem, int $sinir, string $pencere): ?int
    {
        $pdo = Veritabani::baglan();
        $pdo->prepare('INSERT INTO hiz_kayitlari (eylem, ip) VALUES (?, ?)')->execute([$eylem, self::IP]);
        $id = (int) $pdo->lastInsertId();
        $s = $pdo->prepare('SELECT COUNT(*) FROM hiz_kayitlari WHERE eylem = ? AND ip = ? AND ' . self::PENCERE[$pencere]);
        $s->execute([$eylem, self::IP]);
        if ((int) $s->fetchColumn() > $sinir) {
            self::kayitBirak($id);
            return null;
        }
        return $id;
    }
}
