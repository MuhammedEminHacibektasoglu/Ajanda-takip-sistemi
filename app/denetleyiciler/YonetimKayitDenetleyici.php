<?php
// Yönetim paneli: son 100 denetim kaydı.

class YonetimKayitDenetleyici
{
    public function liste(): void
    {
        Yanit::html(Gorunum::cizdir('yonetim-kayitlar', [
            'baslik'   => 'Yönetim kayıtları',
            'kimlik'   => 'yonetim',
            'css'      => ['yonetim'],
            'kayitlar' => YonetimKaydi::son(100),
            'tz'       => Kullanici::saatDilimi((int) Oturum::kullanici()['id']),
        ]));
    }
}
