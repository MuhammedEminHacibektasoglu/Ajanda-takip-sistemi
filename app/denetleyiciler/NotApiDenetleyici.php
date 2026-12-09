<?php
// /api/notlar: not oluştur, getir, listele, güncelle, çöpe at, geri al. İş modelde (Not).
// Güncelleme ve silme de POST'tur (bazı hostinglerde PUT/DELETE kapalıdır).

class NotApiDenetleyici extends ApiDenetleyici
{
    public function listele(): void
    {
        $this->yap(fn() => Not::listele(
            $this->kullaniciId(), $this->saatDilimi(), $this->sorguId('liste_id'), $this->sorguId('bolum_id'),
            ($_GET['silinen'] ?? '') === '1'
        ));
    }

    public function olustur(): void
    {
        $this->yap(function () {
            $g = $this->govde();
            $this->metinAlani($g, 'baslik');
            return Not::olustur($this->kullaniciId(), $this->saatDilimi(), $g);
        }, 201);
    }

    public function getir(array $p): void
    {
        $this->yap(fn() => Not::nesne($this->id($p), $this->kullaniciId(), $this->saatDilimi()) ?? throw $this->bulunamadi('Not'));
    }

    public function guncelle(array $p): void
    {
        $this->yap(function () use ($p) {
            $g = $this->govde();
            $this->metinAlani($g, 'baslik');
            return Not::guncelle($this->id($p), $this->kullaniciId(), $this->saatDilimi(), $g) ?? throw $this->bulunamadi('Not');
        });
    }

    public function copeAt(array $p): void
    {
        $this->yap(function () use ($p) {
            $id = $this->id($p);
            if (!Not::copeAt($id, $this->kullaniciId())) {
                throw $this->bulunamadi('Not');
            }
            return Not::nesne($id, $this->kullaniciId(), $this->saatDilimi());
        });
    }

    public function geriAl(array $p): void
    {
        $this->yap(function () use ($p) {
            $id = $this->id($p);
            if (!Not::geriAl($id, $this->kullaniciId())) {
                throw $this->bulunamadi('Not');
            }
            return Not::nesne($id, $this->kullaniciId(), $this->saatDilimi());
        });
    }

    public function tasi(array $p): void
    {
        $this->yap(function () use ($p) {
            $g = $this->govde();
            foreach (['liste_id', 'bolum_id', 'sira'] as $alan) {
                $this->tamSayiAlani($g, $alan);
            }
            return Not::tasi($this->id($p), $this->kullaniciId(), $this->saatDilimi(), $g) ?? throw $this->bulunamadi('Not');
        });
    }

    public function kaliciSil(array $p): void
    {
        $this->yap(function () use ($p) {
            if (!Not::kaliciSil($this->id($p), $this->kullaniciId())) {
                throw $this->bulunamadi('Not');
            }
            return null;
        });
    }
}
