<?php
// Site içi bildirimler. İş modelde (Bildirim).
//   GET  /api/bildirimler?sonra=<id>   → {bildirimler: [en yeni üstte, en çok 30], okunmamis: sayı, tarayici: bool}; sonra verilirse yalnızca daha yeniler
//   POST /api/bildirimler/{id}/okundu  → {okunmamis}
//   POST /api/bildirimler/okundu       → tümünü okundu yapar, {okunmamis: 0}

class BildirimApiDenetleyici extends ApiDenetleyici
{
    public function listele(): void
    {
        $this->yap(fn() => [
            'bildirimler' => Bildirim::liste($this->kullaniciId(), $this->sorguId('sonra')),
            'okunmamis' => Bildirim::okunmamisSayisi($this->kullaniciId()),
            'tarayici' => BildirimAyari::tarayiciAcikMi($this->kullaniciId()),   // Ayarlar'da değişince sayfa yenilenmeden yansır
        ]);
    }

    public function okundu(array $p): void
    {
        $this->yap(function () use ($p) {
            if (!Bildirim::okundu($this->id($p), $this->kullaniciId())) {
                throw $this->bulunamadi('Bildirim');
            }
            return ['okunmamis' => Bildirim::okunmamisSayisi($this->kullaniciId())];
        });
    }

    public function hepsiOkundu(): void
    {
        $this->yap(function () {
            Bildirim::hepsiniOkunduYap($this->kullaniciId());
            return ['okunmamis' => 0];
        });
    }
}
