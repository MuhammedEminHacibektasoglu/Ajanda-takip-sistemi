<?php
// /ayarlar ve alt bölümleri. Şimdilik yalnızca eklenti türleri (Aşama 8 profil, şifre vb. ekler).

class AyarlarDenetleyici
{
    public function index(): void
    {
        Yanit::html(Gorunum::cizdir('ayarlar', ['baslik' => 'Ayarlar', 'kimlik' => 'ayarlar', 'css' => ['ayarlar']]));
    }

    public function eklentiler(): void
    {
        Yanit::html(Gorunum::cizdir('ayarlar-eklentiler', [
            'baslik' => 'Eklenti türleri',
            'kimlik' => 'ayarlar',
            'css'    => ['eklentiler', 'ayarlar'],
            'js'     => ['eklentiler', 'ayarlar-eklentiler'],
            'sayfaVerisi' => ['turler' => EklentiTuru::hepsi((int) Oturum::kullanici()['id'])],
        ]));
    }
}
