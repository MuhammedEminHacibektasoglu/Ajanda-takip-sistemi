<?php
// Kullanıcı hesabı sorguları. Yalnızca hazırlıklı sorgu.

class Kullanici
{
    public static function bul(int $id): ?array
    {
        $s = Veritabani::baglan()->prepare('SELECT * FROM kullanicilar WHERE id = ?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    /** Kullanıcının saat dilimi (kayıtlı değer geçersizse varsayılan). */
    public static function saatDilimi(int $id): string
    {
        $tz = (string) (self::bul($id)['saat_dilimi'] ?? '');
        return in_array($tz, DateTimeZone::listIdentifiers(), true) ? $tz : 'Europe/Istanbul';
    }

    /** Saat dilimini kaydeder (çağıran IANA adını doğrulamış olmalı). Hatırlatıcı tetikleri ayrıca yenilenir (BildirimAyari::kaydet). */
    public static function saatDilimiYaz(int $id, string $tz): void
    {
        Veritabani::baglan()->prepare('UPDATE kullanicilar SET saat_dilimi = ? WHERE id = ?')->execute([$tz, $id]);
    }

    public static function epostayaGore(string $eposta): ?array
    {
        $s = Veritabani::baglan()->prepare('SELECT * FROM kullanicilar WHERE eposta = ?');
        $s->execute([$eposta]);
        return $s->fetch() ?: null;
    }

    /**
     * Hesabı, sistem "Notlar" listesini ("Genel" bölümüyle) ve varsayılan bildirim ayarlarını
     * tek transaction'da oluşturur. Yeni kullanıcının id'sini verir; e-posta zaten kayıtlıysa null.
     */
    public static function kayitOlustur(string $eposta, string $sifre, string $ad): ?int
    {
        $pdo = Veritabani::baglan();
        $pdo->beginTransaction();
        try {
            $s = $pdo->prepare('INSERT INTO kullanicilar (eposta, sifre_hash, ad) VALUES (?, ?, ?)');
            $s->execute([$eposta, password_hash($sifre, PASSWORD_DEFAULT), $ad]);
            $id = (int) $pdo->lastInsertId();

            Liste::sistemListesiKur($id);

            $pdo->prepare('INSERT INTO bildirim_ayarlari (kullanici_id) VALUES (?)')->execute([$id]);
            $pdo->commit();
            return $id;
        } catch (PDOException $hata) {
            $pdo->rollBack();
            // 1062: yinelenen anahtar = bu e-posta zaten kayıtlı
            if (($hata->errorInfo[1] ?? 0) === 1062) {
                return null;
            }
            throw $hata;
        }
    }

    public static function sonGirisiGuncelle(int $id): void
    {
        Veritabani::baglan()->prepare('UPDATE kullanicilar SET son_giris = NOW() WHERE id = ?')->execute([$id]);
    }

    public static function sifreyiGuncelle(int $id, string $sifre): void
    {
        Veritabani::baglan()
            ->prepare('UPDATE kullanicilar SET sifre_hash = ? WHERE id = ?')
            ->execute([password_hash($sifre, PASSWORD_DEFAULT), $id]);
    }

    public static function epostayiDogrulandiYap(int $id): void
    {
        Veritabani::baglan()->prepare('UPDATE kullanicilar SET eposta_dogrulandi = 1 WHERE id = ?')->execute([$id]);
    }
}
