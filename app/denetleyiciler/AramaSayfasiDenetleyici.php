<?php
// /ara?q=&liste=&etiket=&tamamlanan=1&baslangic=&bitis=&sayfa= — arama sayfası. Sonuçlar sunucuda da çizilir (JS yokken form GET ile çalışır);
// JS varsa yazdıkça /api/ara ile sayfa yenilenmeden güncellenir (public/assets/js/ara.js).

class AramaSayfasiDenetleyici
{
    public function goster(): void
    {
        $kid = (int) Oturum::kullanici()['id'];
        $tz = Kullanici::saatDilimi($kid);
        $c = NotArama::filtreCoz($_GET, $kid);
        $filtre = $c['filtre'];
        $sonuc = null;
        if ($filtre['terimler'] && !$c['hatalar']) {
            $sonuc = NotArama::ara($kid, $tz, $filtre);
        }
        $listeler = Liste::hepsi($kid);
        Yanit::html(Gorunum::cizdir('ara', [
            'baslik' => 'Ara',
            'kimlik' => 'ara',
            'css' => ['eklentiler', 'not-paneli', 'ara'],
            'js' => ['eklentiler', 'not-paneli', 'notlar-ortak', 'ara'],
            'menuListeleri' => $listeler,
            'filtre' => $filtre,
            'etiketler' => Etiket::hepsi($kid),
            'hatalar' => $c['hatalar'],
            'sonuc' => $sonuc,
            'sayfaVerisi' => ['turler' => EklentiTuru::hepsi($kid), 'sayfa_boyu' => NotArama::SAYFA_BOYU],
        ]), $c['hatalar'] ? 422 : 200);
    }
}
