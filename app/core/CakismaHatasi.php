<?php
// Etkinlik çakışması (409): kullanıcı onaylarsa istek `onayla: true` ile yinelenir.
//   cakismalar: [{id, baslik, aralik}] (en çok 5), toplam: çakışan görev sayısı.

class CakismaHatasi extends DogrulamaHatasi
{
    public const MESAJ = 'Bu zamanda başka bir görev ya da etkinlik var.';

    public function __construct(public array $cakismalar, public int $toplam)
    {
        parent::__construct(self::MESAJ, [], 409);
    }
}
