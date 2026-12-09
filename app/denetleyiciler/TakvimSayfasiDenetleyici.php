<?php
// /takvim?gorunum=gun|hafta|ay|yil&tarih=Y-m-d — sayfa kabuğu. Notlar sayfa açılınca /api/takvim ile alınır
// (aralık hesabı tek yerde, JS'te); ‹ › gezinmesi sayfayı yenilemez.

class TakvimSayfasiDenetleyici
{
    private const GORUNUMLER = ['gun', 'hafta', 'ay', 'yil'];

    public function goster(): void
    {
        $kid = (int) Oturum::kullanici()['id'];
        $tz = Kullanici::saatDilimi($kid);
        $simdi = new DateTimeImmutable('now', new DateTimeZone($tz));
        $bugun = $simdi->format('Y-m-d');

        $gorunum = $_GET['gorunum'] ?? '';
        $gorunum = is_string($gorunum) && in_array($gorunum, self::GORUNUMLER, true) ? $gorunum : 'ay';
        $tarih = $_GET['tarih'] ?? '';
        $gecerli = is_string($tarih) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tarih, $e)
            && checkdate((int) $e[2], (int) $e[3], (int) $e[1]) && $e[1] >= 1970 && $e[1] <= 2100;

        $listeler = Liste::hepsi($kid);
        Yanit::html(Gorunum::cizdir('takvim', [
            'baslik' => 'Takvim',
            'kimlik' => 'takvim',
            'css' => ['eklentiler', 'not-paneli', 'takvim'],
            'js' => ['eklentiler', 'not-paneli', 'notlar-ortak', 'takvim-tarih', 'takvim-ekle', 'takvim-izgara', 'takvim'],
            'menuListeleri' => $listeler,
            'sayfaVerisi' => [
                'gorunum' => $gorunum,
                'tarih' => $gecerli ? $tarih : $bugun,
                'bugun' => $bugun,
                // Şimdi: kullanıcının saat diliminde gün başından geçen dakika ("şimdi" çizgisi için; tarayıcı saat dilimi kullanılmaz)
                'simdi_dk' => (int) $simdi->format('G') * 60 + (int) $simdi->format('i'),
                'turler' => EklentiTuru::hepsi($kid),
            ],
        ]));
    }
}
