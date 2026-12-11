<?php
// Yönetim paneli denetim kaydı: kim, kime, ne yaptı. Kayıt, işlemle aynı transaction'da yazılır.

class YonetimKaydi
{
    public const ISLEMLER = [
        'askiya_al'        => 'Askıya aldı',
        'etkinlestir'      => 'Etkinleştirdi',
        'yonetici_yap'     => 'Yönetici yaptı',
        'yetkiyi_al'       => 'Yönetici yetkisini aldı',
        'sil'              => 'Hesabı sildi',
        'kendini_sil'      => 'Kendi hesabını sildi',
        'otomatik_sil'     => 'Doğrulanmamış hesap otomatik silindi',
        'dogrulama_gonder' => 'Doğrulama e-postasını yeniden gönderdi',
    ];

    /** Kayıtlar (hedefin e-postasıyla birlikte) bu kadar gün saklanır; KVKK metni ve cron temizliği buna dayanır. */
    public const SAKLAMA_GUN = 365;

    /** Saklama süresini aşan kayıtları siler (cron). Silinen satır sayısını verir; $bitis (microtime) dolunca durur. */
    public static function temizle(DateTimeImmutable $simdi, ?float $bitis = null): int
    {
        $sinir = $simdi->setTimezone(new DateTimeZone('UTC'))->modify('-' . self::SAKLAMA_GUN . ' days')->format('Y-m-d H:i:s');
        $s = Veritabani::baglan()->prepare('DELETE FROM yonetim_kayitlari WHERE zaman < ? LIMIT 2000');
        $toplam = 0;
        do {
            $s->execute([$sinir]);
            $n = $s->rowCount();
            $toplam += $n;
        } while ($n === 2000 && ($bitis === null || microtime(true) < $bitis));
        return $toplam;
    }

    /** Kayıt ekler. Yönetici ve hedefin e-postası ayrıntıya da yazılır (hesap silinse bile kim olduğu bilinsin). */
    public static function yaz(array $yonetici, array $hedef, string $islem, array $ayrinti = []): void
    {
        $ayrinti = ['yonetici_eposta' => $yonetici['eposta'], 'hedef_id' => (int) $hedef['id'], 'hedef_eposta' => $hedef['eposta']] + $ayrinti;
        // Hesap bu işlemle siliniyorsa hedef sütunu NULL kalır (yabancı anahtar)
        $hedefId = in_array($islem, ['sil', 'kendini_sil', 'otomatik_sil'], true) ? null : (int) $hedef['id'];
        Veritabani::baglan()->prepare(
            'INSERT INTO yonetim_kayitlari (yonetici_id, hedef_kullanici_id, islem, ayrinti) VALUES (?, ?, ?, ?)'
        )->execute([(int) $yonetici['id'], $hedefId, $islem, json_encode($ayrinti, JSON_UNESCAPED_UNICODE)]);
    }

    /**
     * En yeni kayıtlar. $hedefId verilirse yalnızca o kullanıcının kayıtları (hesap silindiyse ayrıntıdaki hedef_id ile de eşleşir).
     * @return array[] her biri: id, islem, ayrinti (dizi), zaman (UTC), yonetici_id, hedef_kullanici_id
     */
    public static function son(int $sinir, ?int $hedefId = null): array
    {
        $sinir = max(1, min(500, $sinir));
        $sql = 'SELECT id, yonetici_id, hedef_kullanici_id, islem, ayrinti, zaman FROM yonetim_kayitlari';
        $arg = [];
        if ($hedefId !== null) {
            $sql .= ' WHERE hedef_kullanici_id = ?';
            $arg[] = $hedefId;
        }
        $s = Veritabani::baglan()->prepare($sql . ' ORDER BY id DESC LIMIT ' . $sinir); // $sinir tam sayıya sıkıştırıldı
        $s->execute($arg);
        $satirlar = $s->fetchAll();
        foreach ($satirlar as &$k) {
            $k['ayrinti'] = json_decode((string) $k['ayrinti'], true) ?: [];
        }
        return $satirlar;
    }
}
