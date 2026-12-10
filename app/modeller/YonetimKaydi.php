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
        'dogrulama_gonder' => 'Doğrulama e-postasını yeniden gönderdi',
    ];

    /** Kayıt ekler. Yönetici ve hedefin e-postası ayrıntıya da yazılır (hesap silinse bile kim olduğu bilinsin). */
    public static function yaz(array $yonetici, array $hedef, string $islem, array $ayrinti = []): void
    {
        $ayrinti = ['yonetici_eposta' => $yonetici['eposta'], 'hedef_id' => (int) $hedef['id'], 'hedef_eposta' => $hedef['eposta']] + $ayrinti;
        // Hesap bu işlemle siliniyorsa hedef sütunu NULL kalır (yabancı anahtar)
        $hedefId = $islem === 'sil' ? null : (int) $hedef['id'];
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
