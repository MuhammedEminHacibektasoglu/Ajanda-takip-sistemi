<?php
// /not/{id}: notun tam sayfa görünümü. Şimdilik ayrıntı panelini sınamak içindir (Aşama 4'te
// Notlar sayfası ve Takvim aynı paneli kendi sayfalarında açacak).

class NotSayfasiDenetleyici
{
    public function goster(array $p): void
    {
        $kid = (int) Oturum::kullanici()['id'];
        $id = ctype_digit($p['id']) ? (int) $p['id'] : 0;
        $not = $id > 0 ? Not::bul($id, $kid) : null;
        if ($not === null || $not['silindi_at'] !== null) {
            Yanit::hata(404, 'Not bulunamadı ya da çöpe atılmış.');
            return;
        }
        Yanit::html(Gorunum::cizdir('not-sayfasi', [
            'baslik' => $not['baslik'],
            'kimlik' => 'notlar',
            'css'    => ['eklentiler', 'not-paneli'],
            'js'     => ['eklentiler', 'not-paneli', 'not-sayfasi'],
            'notId'  => $id,
            'sayfaVerisi' => ['turler' => EklentiTuru::hepsi($kid), 'listeler' => Liste::hepsi($kid)],
        ]));
    }
}
