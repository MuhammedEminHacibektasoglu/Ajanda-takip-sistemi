<?php
// Zamansal güvence çakışması (409): kullanıcı onaylarsa istek `onayla: true` ile yinelenir.
//   cakismalar: [{id, baslik, aralik}] (en çok 5), toplam: çakışan görev sayısı.

class CakismaHatasi extends DogrulamaHatasi
{
    public const MESAJ = 'Bu zaman aralığı güvenceli başka görevlerle çakışıyor.';

    public function __construct(public array $cakismalar, public int $toplam)
    {
        parent::__construct(self::MESAJ, [], 409);
    }
}
