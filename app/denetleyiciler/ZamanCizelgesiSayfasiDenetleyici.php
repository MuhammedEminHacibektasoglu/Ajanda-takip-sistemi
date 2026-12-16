<?php
// /zaman-cizelgesi — sayfa kabuğu. Tüm listelerin ana tarihli görevleri, görünen aralık için /api/takvim ile alınır
// (aralık hesabı JS'te); kaydırdıkça aralık genişler. Liste süzgeci Takvim ile aynı localStorage tercihini kullanır.

class ZamanCizelgesiSayfasiDenetleyici
{
    public function goster(): void
    {
        $kid = (int) Oturum::kullanici()['id'];
        $tz = Kullanici::saatDilimi($kid);
        $listeler = Liste::hepsi($kid);
        // Sayfadan eklenen görevler sistem listesine ("Görevlerim") gider
        $sistemId = 0;
        foreach ($listeler as $l) {
            if ($l['sistem']) {
                $sistemId = $l['id'];
            }
        }
        Yanit::html(Gorunum::cizdir('zaman-cizelgesi', [
            'baslik' => 'Zaman çizelgesi',
            'kimlik' => 'zaman-cizelgesi',
            'css' => ['eklentiler', 'not-paneli', 'notlar', 'takvim'],
            'js' => ['eklentiler', 'not-paneli', 'notlar-ortak', 'takvim-tarih', 'zaman-cizelgesi', 'zaman-sayfasi'],
            'menuListeleri' => $listeler,
            'sayfaVerisi' => [
                'bugun' => (new DateTimeImmutable('now', new DateTimeZone($tz)))->format('Y-m-d'),
                'sistem_liste_id' => $sistemId,
                'turler' => EklentiTuru::hepsi($kid),
            ],
        ]));
    }
}
