<?php
// /istatistik — sayfa kabuğu. Veri JS ile GET /api/istatistik'ten gelir.

class IstatistikSayfasiDenetleyici
{
    public function goster(): void
    {
        $kid = (int) Oturum::kullanici()['id'];
        Yanit::html(Gorunum::cizdir('istatistik', [
            'baslik' => 'İstatistik',
            'kimlik' => 'istatistik',
            'css' => ['istatistik'],
            'js' => ['istatistik'],
            'menuListeleri' => Liste::hepsi($kid),
        ]));
    }
}
