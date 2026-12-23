<?php
// Tanıtım ve Yardım sayfaları.

class SayfaDenetleyici
{
    public function tanitim(): void
    {
        // Giriş yapmış kullanıcı doğrudan uygulamaya gider
        if (Oturum::girisliMi()) {
            Yanit::yonlendir('/gelen-kutusu');
        }
        Yanit::html(Gorunum::cizdir('tanitim', [
            'baslik'  => 'Görevini kısaca yaz, gerisini eklentiler hatırlasın',
            'markaAd' => trim((string) Yapilandirma::al('uygulama.ad', '')) ?: 'Ajanda',
            'depo'    => GitHub::depo(),
        ], 'tanitim'));
    }

    public function yardim(): void
    {
        Yanit::html(Gorunum::cizdir('yardim', ['baslik' => 'Yardım', 'kimlik' => 'yardim']));
    }
}
