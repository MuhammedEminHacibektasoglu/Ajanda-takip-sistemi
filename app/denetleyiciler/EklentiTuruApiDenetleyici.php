<?php
// /api/eklenti-turleri: hazır + kullanıcının türleri. Hazırlar salt okunur; tür silme kuralları modeldedir.

class EklentiTuruApiDenetleyici extends ApiDenetleyici
{
    public function listele(): void
    {
        $this->yap(fn() => EklentiTuru::hepsi($this->kullaniciId()));
    }

    public function olustur(): void
    {
        $this->yap(function () {
            $g = $this->govde();
            return EklentiTuru::olustur($this->kullaniciId(), (string) ($g['ad'] ?? ''), (string) ($g['tip'] ?? ''), $g['ayarlar'] ?? null);
        }, 201);
    }

    public function guncelle(array $p): void
    {
        $this->yap(fn() => EklentiTuru::guncelle($this->id($p), $this->kullaniciId(), $this->govde()) ?? throw $this->bulunamadi('Eklenti türü'));
    }

    public function sil(array $p): void
    {
        $this->yap(function () use ($p) {
            $silinen = EklentiTuru::sil($this->id($p), $this->kullaniciId()) ?? throw $this->bulunamadi('Eklenti türü');
            return ['silinen_eklenti' => $silinen];
        });
    }
}
