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

    /**
     * Şifreyi değiştirir ve oturum sürümünü artırır: diğer tüm oturumlar bir sonraki istekte düşer (şifre değiştirme ve sıfırlama).
     * Bekleyen tüm e-posta jetonları (e-posta değiştirme, sıfırlama, doğrulama) da geçersiz kalır: şifreyi bilmeyen biri
     * eski bir jetonla hesabı sonradan ele geçiremesin. Şifre sıfırlamada kullanılan jeton zaten önce tüketilmiştir; çakışma yoktur.
     * Yeni sürümü verir; çağıran kendi oturumunu Oturum::surumuGuncelle() ile yeni sürüme taşır.
     */
    public static function sifreyiDegistir(int $id, string $sifre): int
    {
        $pdo = Veritabani::baglan();
        $pdo->prepare('UPDATE kullanicilar SET sifre_hash = ?, oturum_surumu = oturum_surumu + 1 WHERE id = ?')
            ->execute([password_hash($sifre, PASSWORD_DEFAULT), $id]);
        EpostaJetonu::hepsiniGecersizKil($id);
        return self::oturumSurumu($id);
    }

    /** Sürümü artırır ("Diğer tüm oturumlardan çıkış yap") ve bekleyen e-posta jetonlarını geçersiz kılar. Yeni sürümü verir. */
    public static function oturumlariDusur(int $id): int
    {
        Veritabani::baglan()->prepare('UPDATE kullanicilar SET oturum_surumu = oturum_surumu + 1 WHERE id = ?')->execute([$id]);
        EpostaJetonu::hepsiniGecersizKil($id);
        return self::oturumSurumu($id);
    }

    /**
     * Yalnızca sürümü artırır: o kullanıcının açık oturumları düşer. Jetonlara dokunmaz (e-posta doğrulamada kullanılır).
     * Yeni sürümü verir; çağıran, düşmemesi gereken oturumu Oturum::surumuGuncelle() ile taşır.
     */
    public static function oturumSurumunuArtir(int $id): int
    {
        Veritabani::baglan()->prepare('UPDATE kullanicilar SET oturum_surumu = oturum_surumu + 1 WHERE id = ?')->execute([$id]);
        return self::oturumSurumu($id);
    }

    private static function oturumSurumu(int $id): int
    {
        $s = Veritabani::baglan()->prepare('SELECT oturum_surumu FROM kullanicilar WHERE id = ?');
        $s->execute([$id]);
        return (int) $s->fetchColumn();
    }

    public static function adiYaz(int $id, string $ad): void
    {
        Veritabani::baglan()->prepare('UPDATE kullanicilar SET ad = ? WHERE id = ?')->execute([$ad, $id]);
    }

    /**
     * E-posta adresini değiştirir ve doğrulanmış sayar (yeni adrese erişim kanıtlandı).
     * Adres başkasında kayıtlıysa (benzersiz anahtar, 1062) false.
     */
    public static function epostayiDegistir(int $id, string $eposta): bool
    {
        try {
            Veritabani::baglan()->prepare('UPDATE kullanicilar SET eposta = ?, eposta_dogrulandi = 1 WHERE id = ?')->execute([$eposta, $id]);
            return true;
        } catch (PDOException $h) {
            if (($h->errorInfo[1] ?? 0) === 1062) {
                return false;
            }
            throw $h;
        }
    }

    public static function epostayiDogrulandiYap(int $id): void
    {
        Veritabani::baglan()->prepare('UPDATE kullanicilar SET eposta_dogrulandi = 1 WHERE id = ?')->execute([$id]);
    }
}
