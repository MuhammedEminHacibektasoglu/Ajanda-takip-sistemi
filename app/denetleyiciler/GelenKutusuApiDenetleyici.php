<?php
// GET /api/gelen-kutusu?gorunum=gun|hafta&tarih=Y-m-d → {gecikenler[], gunler:[{tarih, notlar[]}], onemli[]} (+ gorunum, tarih, bugun, gun_sayisi).
// İş modelde (GelenKutusu).

class GelenKutusuApiDenetleyici extends ApiDenetleyici
{
    public function getir(): void
    {
        $this->yap(function () {
            $tz = $this->saatDilimi();
            $bugun = (new DateTimeImmutable('now', new DateTimeZone($tz)))->format('Y-m-d');
            [$gorunum, $ref] = GelenKutusu::cozumle($_GET, $bugun);
            return GelenKutusu::veri($this->kullaniciId(), $tz, $gorunum, $ref, $bugun, BildirimAyari::gunSayisi($this->kullaniciId()));
        });
    }
}
