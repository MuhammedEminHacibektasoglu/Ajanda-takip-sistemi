<?php
// Kullanıcının düzeltebileceği hata (geçersiz girdi, yetkisiz, çakışma). Denetleyici bunu yakalayıp
// {"tamam": false, "hata": …, "alanlar": …} olarak döndürür.
//   alanlar: alan adı => mesaj (ör. 'baslik' => '…', 'eklentiler.2' => '…')
//   http:    HTTP durum kodu (422 geçersiz girdi, 400 bozuk istek, 403 yasak, 404 yok, 409 çakışma)

class DogrulamaHatasi extends RuntimeException
{
    public function __construct(string $mesaj, public array $alanlar = [], public int $http = 422)
    {
        parent::__construct($mesaj);
    }
}
