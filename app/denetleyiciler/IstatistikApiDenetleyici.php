<?php
// GET /api/istatistik?donem=hafta|ay — son 12 haftanın ya da ayın istatistikleri. İş modelde (Istatistik).

class IstatistikApiDenetleyici extends ApiDenetleyici
{
    public function getir(): void
    {
        $this->yap(function () {
            $donem = $_GET['donem'] ?? 'hafta';
            if ($donem !== 'hafta' && $donem !== 'ay') {
                throw new DogrulamaHatasi('donem hafta ya da ay olmalı.', ['donem' => 'Geçersiz dönem.'], 422);
            }
            return Istatistik::hesapla($this->kullaniciId(), $this->saatDilimi(), $donem);
        });
    }
}
