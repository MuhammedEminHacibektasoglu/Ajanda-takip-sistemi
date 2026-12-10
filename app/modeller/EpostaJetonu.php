<?php
// E-posta jetonları (doğrulama, şifre sıfırlama). Veritabanında jetonun kendisi değil
// SHA-256 özeti saklanır; ham jeton yalnızca e-postadaki bağlantıda bulunur.

class EpostaJetonu
{
    public const DOGRULAMA = 'dogrulama';
    public const SIFIRLAMA = 'sifirlama';
    public const DEGISTIR  = 'eposta_degistir';

    /** Yeni jeton üretir, özetini saklar, ham jetonu verir. */
    public static function uret(int $kullaniciId, string $tur, int $gecerlilikSaniye, ?string $yeniEposta = null): string
    {
        $jeton = bin2hex(random_bytes(32));
        Veritabani::baglan()->prepare(
            'INSERT INTO eposta_jetonlari (kullanici_id, tur, jeton_ozeti, yeni_eposta, son_gecerlilik)
             VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND))'
        )->execute([$kullaniciId, $tur, hash('sha256', $jeton), $yeniEposta, $gecerlilikSaniye]);
        return $jeton;
    }

    /** Geçerli (süresi dolmamış, kullanılmamış) jetonun kaydı; yoksa null. Hiçbir şeyi değiştirmez. */
    public static function bul(string $tur, string $jeton): ?array
    {
        if (!preg_match('/^[0-9a-f]{64}$/', $jeton)) {
            return null;
        }
        $s = Veritabani::baglan()->prepare(
            'SELECT * FROM eposta_jetonlari
             WHERE tur = ? AND jeton_ozeti = ? AND kullanildi = 0 AND son_gecerlilik > NOW()'
        );
        $s->execute([$tur, hash('sha256', $jeton)]);
        return $s->fetch() ?: null;
    }

    /** Jetonu harcar. Tek kullanımlıktır: aynı anda iki istek gelirse yalnızca biri true alır. */
    public static function tuket(int $id): bool
    {
        $s = Veritabani::baglan()->prepare(
            'UPDATE eposta_jetonlari SET kullanildi = 1 WHERE id = ? AND kullanildi = 0 AND son_gecerlilik > NOW()'
        );
        $s->execute([$id]);
        return $s->rowCount() === 1;
    }

    /** Kullanıcının bekleyen tüm jetonlarını geçersiz kılar (şifre sıfırlanınca). */
    public static function hepsiniGecersizKil(int $kullaniciId): void
    {
        Veritabani::baglan()
            ->prepare('UPDATE eposta_jetonlari SET kullanildi = 1 WHERE kullanici_id = ? AND kullanildi = 0')
            ->execute([$kullaniciId]);
    }

    /** Bir türdeki bekleyen jetonları geçersiz kılar (yeni e-posta değiştirme isteği eskisini iptal eder). */
    public static function turuGecersizKil(int $kullaniciId, string $tur): void
    {
        Veritabani::baglan()
            ->prepare('UPDATE eposta_jetonlari SET kullanildi = 1 WHERE kullanici_id = ? AND tur = ? AND kullanildi = 0')
            ->execute([$kullaniciId, $tur]);
    }

    /** Bu türden en son jeton kaç saniye önce üretildi? Hiç yoksa null (yeniden gönderme sınırı için). */
    public static function sonUretimdenBeri(int $kullaniciId, string $tur): ?int
    {
        $s = Veritabani::baglan()->prepare(
            'SELECT TIMESTAMPDIFF(SECOND, MAX(olusturma), NOW()) FROM eposta_jetonlari WHERE kullanici_id = ? AND tur = ?'
        );
        $s->execute([$kullaniciId, $tur]);
        $deger = $s->fetchColumn();
        return $deger === null || $deger === false ? null : (int) $deger;
    }
}
