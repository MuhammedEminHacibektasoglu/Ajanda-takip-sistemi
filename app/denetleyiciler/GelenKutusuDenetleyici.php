<?php
// /gelen-kutusu?gorunum=gun|hafta&tarih=Y-m-d — giriş sonrası ilk ekran. İlk veri sayfaya gömülür; ‹ › gezinmesi
// ve değişiklikler sayfayı yenilemeden /api/gelen-kutusu ile yürür (public/assets/js/gelen-kutusu.js).

class GelenKutusuDenetleyici
{
    public function goster(): void
    {
        $kid = (int) Oturum::kullanici()['id'];
        $tz = Kullanici::saatDilimi($kid);
        $bugun = (new DateTimeImmutable('now', new DateTimeZone($tz)))->format('Y-m-d');
        [$gorunum, $ref] = GelenKutusu::cozumle($_GET, $bugun);
        $listeler = Liste::hepsi($kid);
        Yanit::html(Gorunum::cizdir('gelen-kutusu', [
            'baslik' => 'Gelen Kutusu',
            'kimlik' => 'gelen-kutusu',
            'css' => ['eklentiler', 'not-paneli', 'gelen-kutusu'],
            'js' => ['eklentiler', 'not-paneli', 'notlar-ortak', 'gelen-kutusu', 'gelen-kutusu-sorular'],
            'bekleyenler' => AsistanBekleyen::liste($kid),   // cevap bekleyen periyodik sorular (üstte kart)
            'menuListeleri' => $listeler,
            'sayfaVerisi' => [
                'veri' => GelenKutusu::veri($kid, $tz, $gorunum, $ref, $bugun, BildirimAyari::gunSayisi($kid)),
                'turler' => EklentiTuru::hepsi($kid),
                'ac_not' => ctype_digit((string) ($_GET['not'] ?? '')) ? (int) $_GET['not'] : null,   // ?not=<id>: ayrıntı paneli açık gelir
            ],
        ]));
    }
}
