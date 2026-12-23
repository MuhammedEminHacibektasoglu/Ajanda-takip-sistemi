<?php
// /ayarlar/istatistik — sayfa kabuğu. Veri JS ile GET /api/istatistik'ten gelir.

class IstatistikSayfasiDenetleyici
{
    public function goster(): void
    {
        Yanit::html(Gorunum::cizdir('istatistik', [
            'baslik' => 'İstatistik',
            'kimlik' => 'istatistik',
            'css' => ['ayarlar', 'istatistik'],
            'js' => ['istatistik'],
        ]));
    }
}
