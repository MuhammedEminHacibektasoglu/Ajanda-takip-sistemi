<?php
// depo/gunluk/ altına satır satır günlük yazar (zaman damgası UTC).

class Gunluk
{
    public static function yaz(string $duzey, string $mesaj, string $dosya = 'uygulama.log'): void
    {
        $yol = __DIR__ . '/../../depo/gunluk/' . basename($dosya);
        $satir = gmdate('Y-m-d H:i:s') . ' [' . strtoupper($duzey) . '] '
            . str_replace(["\r", "\n"], ' ', $mesaj) . "\n";
        // Günlük yazılamıyorsa uygulamayı çökertme
        @file_put_contents($yol, $satir, FILE_APPEND | LOCK_EX);
    }
}
