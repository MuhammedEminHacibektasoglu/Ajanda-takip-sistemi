<?php
// Tanıtım sayfası.

class SayfaDenetleyici
{
    public function tanitim(): void
    {
        // Giriş yapmış kullanıcı doğrudan uygulamaya gider
        if (Oturum::girisliMi()) {
            Yanit::yonlendir('/gelen-kutusu');
        }
        $depo = GitHub::depo();
        $yildiz = $depo !== null ? GitHub::yildizSayisi() : null;
        Yanit::html(Gorunum::cizdir('tanitim', [
            'baslik'  => 'Görevini kısaca yaz, gerisini eklentiler hatırlasın',
            'markaAd' => trim((string) Yapilandirma::al('uygulama.ad', '')) ?: 'Ajanda',
            'depo'    => $depo,
            'yildiz'  => $yildiz,
        ], 'tanitim'));
    }
}
