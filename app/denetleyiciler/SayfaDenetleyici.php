<?php
// Geçici, içeriksiz sayfalar. Gerçek denetleyiciler sonraki aşamalarda gelir.

class SayfaDenetleyici
{
    public function tanitim(): void
    {
        Yanit::html(Gorunum::cizdir('tanitim', ['baslik' => 'Günlük Ajanda'], 'acik'));
    }

    /** "Yakında" gövdeli sayfa. $yerlesim: 'uygulama' | 'acik' */
    public static function yakinda(string $baslik, string $kimlik, string $yerlesim = 'uygulama'): void
    {
        Yanit::html(Gorunum::cizdir('yakinda', ['baslik' => $baslik, 'kimlik' => $kimlik], $yerlesim));
    }
}
