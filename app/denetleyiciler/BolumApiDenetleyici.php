<?php
// /api/bolumler/{id}: bölümü yeniden adlandır, sil (notlar seçilen bölüme taşınır). İş modelde (Liste).

class BolumApiDenetleyici extends ApiDenetleyici
{
    public function guncelle(array $p): void
    {
        $this->yap(function () use ($p) {
            $g = $this->govde();
            $this->metinAlani($g, 'ad');
            return Liste::bolumAdlandir($this->id($p), $this->kullaniciId(), $g['ad'] ?? '') ?? throw $this->bulunamadi('Bölüm');
        });
    }

    public function sil(array $p): void
    {
        $this->yap(function () use ($p) {
            $g = $this->govde();
            $hedef = $this->tamSayiAlani($g, 'hedef_bolum_id');
            return Liste::bolumSil($this->id($p), $this->kullaniciId(), $hedef) ?? throw $this->bulunamadi('Bölüm');
        });
    }
}
