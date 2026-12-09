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
            // Tarihler veritabanında UTC tutulur
            $pdo->exec("SET time_zone = '+00:00'");
            self::$baglanti = $pdo;
        }
        return self::$baglanti;
    }
}
