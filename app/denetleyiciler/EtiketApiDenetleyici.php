<?php
// /api/etiketler ve görevin etiketleri. İş modelde (Etiket). Görev uçları güncel görev nesnesini döndürür.

class EtiketApiDenetleyici extends ApiDenetleyici
{
    public function listele(): void
    {
        $this->yap(fn() => Etiket::hepsi($this->kullaniciId()));
    }

    public function olustur(): void
    {
        $this->yap(fn() => Etiket::olustur($this->kullaniciId(), $this->metinAlani($this->govde(), 'ad')), 201);
    }

    public function guncelle(array $p): void
    {
        $this->yap(fn() => Etiket::adlandir($this->id($p), $this->kullaniciId(), $this->metinAlani($this->govde(), 'ad'))
            ?? throw $this->bulunamadi('Etiket'));
    }

    public function sil(array $p): void
    {
        $this->yap(function () use ($p) {
            if (!Etiket::sil($this->id($p), $this->kullaniciId())) {
                throw $this->bulunamadi('Etiket');
            }
            return null;
        });
    }

    public function goreveEkle(array $p): void
    {
        $this->yap(function () use ($p) {
            $id = $this->id($p);
            if (!Etiket::goreveEkle($id, $this->kullaniciId(), $this->metinAlani($this->govde(), 'ad'))) {
                throw $this->bulunamadi('Görev');
            }
            return Not::nesne($id, $this->kullaniciId(), $this->saatDilimi());
        });
    }

    public function gorevdenCikar(array $p): void
    {
        $this->yap(function () use ($p) {
            $id = $this->id($p);
            if (!Etiket::gorevdenCikar($id, $this->id($p, 'etiket'), $this->kullaniciId())) {
                throw $this->bulunamadi('Görev ya da etiket');
            }
            return Not::nesne($id, $this->kullaniciId(), $this->saatDilimi());
        });
    }
}
