<?php
// Tek PDO bağlantısı. Sorgular yalnızca hazırlıklı (prepared) yazılır.

class Veritabani
{
    private static ?PDO $baglanti = null;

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
     * Zaten açık bir transaction varsa (iç içe çağrı) yalnızca işi çalıştırır.
     */
    public static function islem(callable $is)
    {
        $pdo = self::baglan();
        if ($pdo->inTransaction()) {
            return $is();
        }
        $pdo->beginTransaction();
        try {
            $sonuc = $is();
            $pdo->commit();
            return $sonuc;
        } catch (Throwable $hata) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $hata;
        }
    }
}
