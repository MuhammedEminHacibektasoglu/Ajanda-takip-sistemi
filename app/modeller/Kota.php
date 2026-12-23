<?php
// Kullanıcı başına veri kotaları (bir hesabın veritabanını şişirmesini önler).
// Sınırlar config → 'kota' ile değiştirilebilir; yazılmayan anahtarın varsayılanı aşağıdadır:
//   not (çöp dahil) 20.000 · liste 50 · liste başına bölüm 30 · eklenti türü 50 · etiket 200 · görev başına etiket 20 · not başına eklenti 30 · toplam eklenti metni 5 MB
// Denetimler transaction içinde, kullanıcı satırı FOR UPDATE ile kilitliyken yapılır (Kota::kilitle): eş zamanlı istekler sınırı aşamaz.
// Aşılınca DogrulamaHatasi (422) atılır.

class Kota
{
    private const VARSAYILAN = [
        'not' => 20000, 'liste' => 50, 'bolum' => 30, 'tur' => 50, 'not_eklenti' => 30, 'metin_mb' => 5,
        'etiket' => 200, 'not_etiket' => 20,
    ];

    /** Kullanıcı satırını kilitler (Veritabani::islem içinde çağrılır). */
    public static function kilitle(int $kullaniciId): void
    {
        Veritabani::baglan()->prepare('SELECT id FROM kullanicilar WHERE id = ? FOR UPDATE')->execute([$kullaniciId]);
    }

    public static function sinir(string $ad): int
    {
        $d = Yapilandirma::al('kota.' . $ad, self::VARSAYILAN[$ad]);
        return is_numeric($d) ? max(0, (int) $d) : self::VARSAYILAN[$ad];
    }

    /** Hesaptaki not sayısına (çöp dahil) $eklenecek not daha eklenebilir mi? */
    public static function notDenetle(int $kullaniciId, int $eklenecek = 1): void
    {
        $sayi = self::say('SELECT COUNT(*) FROM notlar WHERE kullanici_id = ?', [$kullaniciId]);
        if ($sayi + $eklenecek > self::sinir('not')) {
            self::reddet('Hesabındaki görev sınırına ulaştın (' . self::sayiMetni(self::sinir('not')) . '). Çöpteki görevleri kalıcı silerek yer açabilirsin.');
        }
    }

    public static function listeDenetle(int $kullaniciId): void
    {
        if (self::say('SELECT COUNT(*) FROM listeler WHERE kullanici_id = ?', [$kullaniciId]) + 1 > self::sinir('liste')) {
            self::reddet('Hesabındaki liste sınırına ulaştın (' . self::sayiMetni(self::sinir('liste')) . ').');
        }
    }

    public static function bolumDenetle(int $listeId): void
    {
        if (self::say('SELECT COUNT(*) FROM bolumler WHERE liste_id = ?', [$listeId]) + 1 > self::sinir('bolum')) {
            self::reddet('Bir listede en çok ' . self::sayiMetni(self::sinir('bolum')) . ' bölüm olabilir.');
        }
    }

    public static function turDenetle(int $kullaniciId): void
    {
        if (self::say('SELECT COUNT(*) FROM eklenti_turleri WHERE kullanici_id = ?', [$kullaniciId]) + 1 > self::sinir('tur')) {
            self::reddet('Hesabındaki eklenti türü sınırına ulaştın (' . self::sayiMetni(self::sinir('tur')) . ').');
        }
    }

    public static function etiketDenetle(int $kullaniciId): void
    {
        if (self::say('SELECT COUNT(*) FROM etiketler WHERE kullanici_id = ?', [$kullaniciId]) + 1 > self::sinir('etiket')) {
            self::reddet('Hesabındaki etiket sınırına ulaştın (' . self::sayiMetni(self::sinir('etiket')) . ').');
        }
    }

    /** Bir görevdeki toplam etiket sayısı sınırı aşıyor mu? */
    public static function gorevEtiketDenetle(int $toplam): void
    {
        if ($toplam > self::sinir('not_etiket')) {
            self::reddet('Bir görevde en çok ' . self::sayiMetni(self::sinir('not_etiket')) . ' etiket olabilir.');
        }
    }

    /** Bir notta (mevcut + $eklenecek) eklenti sayısı sınırı aşıyor mu? $mevcut null ise yeni nottur (0). */
    public static function notEklentiDenetle(?int $notId, int $eklenecek): void
    {
        $mevcut = $notId === null ? 0 : self::say('SELECT COUNT(*) FROM not_eklentileri WHERE not_id = ?', [$notId]);
        self::notEklentiSayisiDenetle($mevcut + $eklenecek);
    }

    /** Bir nottaki toplam eklenti sayısı (yeni not için doğrudan sayı) sınırı aşıyor mu? */
    public static function notEklentiSayisiDenetle(int $toplam): void
    {
        if ($toplam > self::sinir('not_eklenti')) {
            self::reddet('Bir görevde en çok ' . self::sayiMetni(self::sinir('not_eklenti')) . ' eklenti olabilir.');
        }
    }

    /**
     * Kullanıcının tüm eklenti metinleri (deger_metin bayt toplamı) $fark bayt artınca sınırı aşıyor mu?
     * $fark ≤ 0 ise (küçülen/değişmeyen metin) sorgulanmaz.
     */
    public static function metinDenetle(int $kullaniciId, int $fark): void
    {
        if ($fark <= 0) {
            return;
        }
        $simdi = self::say('SELECT COALESCE(SUM(LENGTH(deger_metin)), 0) FROM not_eklentileri WHERE kullanici_id = ?', [$kullaniciId]);
        if ($simdi + $fark > self::sinir('metin_mb') * 1048576) {
            self::reddet('Eklenti metinleri için ayrılan alan doldu (' . self::sinir('metin_mb') . ' MB). Eski görevleri ya da uzun metinleri silerek yer açabilirsin.');
        }
    }

    private static function say(string $sql, array $degerler): int
    {
        $s = Veritabani::baglan()->prepare($sql); // $sql yalnızca bu sınıftaki sabit sorgulardır
        $s->execute($degerler);
        return (int) $s->fetchColumn();
    }

    private static function sayiMetni(int $n): string
    {
        return number_format($n, 0, ',', '.');
    }

    private static function reddet(string $mesaj): never
    {
        throw new DogrulamaHatasi($mesaj, [], 422);
    }
}
