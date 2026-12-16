<?php
// /yeni-not: boş, geniş not yazma sayfası. Veri sayfaya JSON olarak gömülür; kaydetme JS ile API'ye gider.

class YeniNotDenetleyici
{
    public function goster(): void
    {
        $kid = (int) Oturum::kullanici()['id'];
        Yanit::html(Gorunum::cizdir('yeni-not', [
            'baslik' => 'Yeni Görev',
            'kimlik' => 'yeni-not',
            'css'    => ['eklentiler', 'asistan', 'yeni-not'],
            'js'     => ['eklentiler', 'asistan-akisi', 'yeni-not', 'yeni-not-asistan'],
            'sayfaVerisi' => [
                'turler'          => EklentiTuru::hepsi($kid),
                'listeler'        => Liste::hepsi($kid),
                'varsayilanListe' => Liste::sistemListesiId($kid),
            ],
        ]));
    }
}
