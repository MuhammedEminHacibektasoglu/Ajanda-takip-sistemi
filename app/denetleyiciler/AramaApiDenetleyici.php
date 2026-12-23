<?php
// GET /api/ara?q=&liste=&etiket=&tamamlanan=1&baslangic=&bitis=&sayfa= → {sonuclar[], toplam, sayfa, sayfa_boyu}. İş modelde (NotArama).

class AramaApiDenetleyici extends ApiDenetleyici
{
    public function ara(): void
    {
        $this->yap(function () {
            $c = NotArama::filtreCoz($_GET, $this->kullaniciId());
            if ($c['filtre']['q'] === '' && !isset($c['hatalar']['q'])) {
                $c['hatalar']['q'] = 'Aramak için en az ' . Arama::EN_AZ_KARAKTER . ' karakter yazın.';
            }
            if ($c['hatalar']) {
                throw new DogrulamaHatasi(reset($c['hatalar']), $c['hatalar'], 422);
            }
            $sonuc = NotArama::ara($this->kullaniciId(), $this->saatDilimi(), $c['filtre']);
            $sonuc['sayfa_boyu'] = NotArama::SAYFA_BOYU;
            return $sonuc;
        });
    }
}
