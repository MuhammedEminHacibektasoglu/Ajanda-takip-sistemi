<?php
// Kullanıcının bildirim tercihleri (bildirim_ayarlari) ve saat dilimi. Her sorgu kullanici_id ile süzülür.

class BildirimAyari
{
    public const SIKLIKLAR = ['gunluk' => 'Günlük', 'haftalik' => 'Haftalık', 'kapali' => 'Kapalı'];
    public const VARSAYILAN_GUN_SAYISI = 7;

    /**
     * Ayarlar (satır yoksa varsayılanla oluşturulur).
     * @return array{eposta_acik:bool, siklik:string, gonderim_saati:string, gun_sayisi:int, tarayici_bildirimi:bool, son_ozet:?string, saat_dilimi:string}
     */
    public static function bul(int $kullaniciId): array
    {
        $pdo = Veritabani::baglan();
        $pdo->prepare('INSERT IGNORE INTO bildirim_ayarlari (kullanici_id) VALUES (?)')->execute([$kullaniciId]);
        $s = $pdo->prepare('SELECT * FROM bildirim_ayarlari WHERE kullanici_id = ?');
        $s->execute([$kullaniciId]);
        $a = $s->fetch();
        return [
            'eposta_acik' => (int) $a['eposta_acik'] === 1,
            'siklik' => $a['siklik'],
            'gonderim_saati' => substr($a['gonderim_saati'], 0, 5),
            'gun_sayisi' => (int) $a['gun_sayisi'],
            'tarayici_bildirimi' => (int) $a['tarayici_bildirimi'] === 1,
            'son_ozet' => $a['son_ozet'],
            'saat_dilimi' => Kullanici::saatDilimi($kullaniciId),
        ];
    }

    /** Tarayıcı bildirimleri açık mı (her sayfada okunur: satır yoksa oluşturulmaz). */
    public static function tarayiciAcikMi(int $kullaniciId): bool
    {
        $s = Veritabani::baglan()->prepare('SELECT tarayici_bildirimi FROM bildirim_ayarlari WHERE kullanici_id = ?');
        $s->execute([$kullaniciId]);
        return (int) $s->fetchColumn() === 1;
    }

    /** Yalnızca "Yaklaşan" gün sayısı (Gelen Kutusu'nda sorgu başına tek ayar okumak için). */
    public static function gunSayisi(int $kullaniciId): int
    {
        $s = Veritabani::baglan()->prepare('SELECT gun_sayisi FROM bildirim_ayarlari WHERE kullanici_id = ?');
        $s->execute([$kullaniciId]);
        $n = $s->fetchColumn();
        return $n === false ? self::VARSAYILAN_GUN_SAYISI : max(1, min(30, (int) $n));
    }

    /**
     * Ayarları doğrulayıp kaydeder. Saat dilimi değişirse hatırlatıcı tetikleri yeniden hesaplanır (aynı transaction).
     * @param array $girdi eposta_acik, siklik, gonderim_saati ('HH:MM'), gun_sayisi, tarayici_bildirimi, saat_dilimi
     * @throws DogrulamaHatasi alanlar: siklik, gonderim_saati, gun_sayisi, saat_dilimi
     */
    public static function kaydet(int $kullaniciId, array $girdi): void
    {
        $hatalar = [];
        $siklik = $girdi['siklik'] ?? '';
        if (!is_string($siklik) || !isset(self::SIKLIKLAR[$siklik])) {
            $hatalar['siklik'] = 'Bir sıklık seçin.';
        }
        $saat = $girdi['gonderim_saati'] ?? '';
        if (!is_string($saat) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $saat)) {
            $hatalar['gonderim_saati'] = 'Saat SS:DD biçiminde olmalı.';
        }
        $gun = $girdi['gun_sayisi'] ?? null;
        if (!is_int($gun) || $gun < 1 || $gun > 30) {
            $hatalar['gun_sayisi'] = 'Gün sayısı 1 ile 30 arasında olmalı.';
        }
        $tz = $girdi['saat_dilimi'] ?? '';
        if (!is_string($tz) || !in_array($tz, DateTimeZone::listIdentifiers(), true)) {
            $hatalar['saat_dilimi'] = 'Listeden bir saat dilimi seçin.';
        }
        if ($hatalar) {
            throw new DogrulamaHatasi('Ayarlar kaydedilemedi. Işaretli alanları düzeltin.', $hatalar, 422);
        }
        Veritabani::islem(function () use ($kullaniciId, $girdi, $siklik, $saat, $gun, $tz): void {
            Veritabani::baglan()->prepare(
                'INSERT INTO bildirim_ayarlari (kullanici_id, eposta_acik, siklik, gonderim_saati, gun_sayisi, tarayici_bildirimi)
                 VALUES (?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE eposta_acik = VALUES(eposta_acik), siklik = VALUES(siklik), gonderim_saati = VALUES(gonderim_saati),
                                         gun_sayisi = VALUES(gun_sayisi), tarayici_bildirimi = VALUES(tarayici_bildirimi)'
            )->execute([$kullaniciId, !empty($girdi['eposta_acik']) ? 1 : 0, $siklik, $saat . ':00', $gun, !empty($girdi['tarayici_bildirimi']) ? 1 : 0]);
            if ($tz !== Kullanici::saatDilimi($kullaniciId)) {
                Kullanici::saatDilimiYaz($kullaniciId, $tz);
                Hatirlatici::kullaniciyiYenile($kullaniciId, $tz);   // tek sorgu, notlar kilitli, saat dilimi bir kez
                AsistanSablonu::kullaniciyiYenile($kullaniciId, $tz);   // periyodik soruların sonraki zamanı yeni saat dilimine göre
            }
        });
    }
}
