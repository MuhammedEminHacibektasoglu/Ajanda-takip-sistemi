<?php
// Geçici, içeriksiz sayfalar. Gerçek denetleyiciler sonraki aşamalarda gelir.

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

    /** "Yakında" gövdeli sayfa. $yerlesim: 'uygulama' | 'acik' */
    public static function yakinda(string $baslik, string $kimlik, string $yerlesim = 'uygulama'): void
    {
        Yanit::html(Gorunum::cizdir('yakinda', ['baslik' => $baslik, 'kimlik' => $kimlik], $yerlesim));
    }
}
