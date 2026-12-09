<?php
// Tek PDO bağlantısı. Sorgular yalnızca hazırlıklı (prepared) yazılır.

class Veritabani
{
    private static ?PDO $baglanti = null;
    private static int $kayitNoktasi = 0;
    private const YENIDEN_DENENIR = [1020, 1213];

    public static function baglan(): PDO
    {
        if (self::$baglanti === null) {
            $c = Yapilandirma::al('veritabani');
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $c['sunucu'], $c['port'], $c['ad']
            );
            $pdo = new PDO($dsn, $c['kullanici'], $c['sifre'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            // Katı mod: taşan/yanlış veri sessizce kırpılmaz, hata verir.
            // Tarihler veritabanında UTC tutulur.
            $pdo->exec("SET sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION', time_zone = '+00:00'");
            self::$baglanti = $pdo;
        }
        return self::$baglanti;
    }

    /**
     * Verilen işi tek transaction içinde çalıştırır: hata olursa hepsi geri alınır.
     * İç içe çağrıda SAVEPOINT kullanılır: iç iş hata verirse yalnızca kendi değişiklikleri geri alınır
     * (hata yukarı fırlatılır; dış iş yakalarsa kalan işini sürdürebilir, yakalamazsa tamamı geri alınır).
     * En dış işlem 1020/1213 hatasında bir kez yeniden denenir ($is bu yüzden tekrar çalışabilir olmalı).
     */
    public static function islem(callable $is)
    {
        $pdo = self::baglan();
        if ($pdo->inTransaction()) {
            $ad = 'sp_' . (++self::$kayitNoktasi);
            $pdo->exec("SAVEPOINT $ad"); // $ad yalnızca sayaçtan üretilir
            try {
                $sonuc = $is();
                $pdo->exec("RELEASE SAVEPOINT $ad");
                return $sonuc;
            } catch (Throwable $hata) {
                // Bağlantı ya da dış transaction bir hatayla (ör. kilitlenme) çoktan bittiyse geri alma sessizce atlanır
                if ($pdo->inTransaction()) {
                    try {
                        $pdo->exec("ROLLBACK TO SAVEPOINT $ad");
                    } catch (Throwable) {
                    }
                }
                throw $hata;
            }
        }
        // En dış işlem: 1020 (kayıt okunduktan sonra değişti; MariaDB anlık görüntü yalıtımı) ve 1213 (kilitlenme)
        // transaction geri alındığı için güvenle bir kez yeniden denenir. İç savepoint'lerde yeniden deneme yapılmaz.
        for ($deneme = 1; ; $deneme++) {
            $pdo->beginTransaction();
            try {
                $sonuc = $is();
                $pdo->commit();
                return $sonuc;
            } catch (Throwable $hata) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $kod = $hata instanceof PDOException ? (int) ($hata->errorInfo[1] ?? 0) : 0;
                if ($deneme < 2 && in_array($kod, self::YENIDEN_DENENIR, true)) {
                    Gunluk::yaz('uyari', 'Veritabanı çakışması, işlem yeniden deneniyor (' . $kod . ').');
                    continue;
                }
                throw $hata;
            }
        }
    }
}
