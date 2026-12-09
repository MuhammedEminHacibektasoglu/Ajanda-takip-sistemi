<?php
// JSON API denetleyicilerinin ortak tabanı. Yetki ve CSRF yönlendirici ara katmanlarında kontrol edilir
// (giris_gerekli + POST'larda csrf); burada yalnızca ortak yardımcılar vardır.
// Yapıcıda iş yapılmaz: yönlendirici her istekte denetleyiciyi yaratır.

abstract class ApiDenetleyici
{
    private static ?string $saatDilimi = null;

    protected function kullaniciId(): int
    {
        return (int) Oturum::kullanici()['id'];
    }

    /** Kullanıcının saat dilimi (geçersizse varsayılan). */
    protected function saatDilimi(): string
    {
        if (self::$saatDilimi === null) {
            $tz = (string) (Kullanici::bul($this->kullaniciId())['saat_dilimi'] ?? '');
            self::$saatDilimi = in_array($tz, DateTimeZone::listIdentifiers(), true) ? $tz : 'Europe/Istanbul';
        }
        return self::$saatDilimi;
    }

    /** İstek gövdesindeki JSON nesnesi. */
    protected function govde(): array
    {
        $ham = file_get_contents('php://input', false, null, 0, 1048577);
        if ($ham === false || strlen($ham) > 1048576) {
            throw new DogrulamaHatasi('İstek çok büyük.', [], 413);
        }
        $veri = json_decode($ham, true);
        if (!is_array($veri) || array_is_list($veri) && $veri !== []) {
            throw new DogrulamaHatasi('Geçersiz istek gövdesi.', [], 400);
        }
        return $veri;
    }

    /** Yol parametresini pozitif tam sayıya çevirir; olmazsa 404. */
    protected function id(array $parametreler, string $ad = 'id'): int
    {
        $d = $parametreler[$ad] ?? '';
        if (!ctype_digit($d) || (int) $d < 1) {
            throw $this->bulunamadi();
        }
        return (int) $d;
    }

    protected function bulunamadi(string $nesne = 'Kayıt'): DogrulamaHatasi
    {
        return new DogrulamaHatasi("$nesne bulunamadı.", [], 404);
    }

    /** Sorgu dizgesindeki isteğe bağlı pozitif tam sayı. */
    protected function sorguId(string $ad): ?int
    {
        $d = $_GET[$ad] ?? null;
        return is_string($d) && ctype_digit($d) && (int) $d > 0 ? (int) $d : null;
    }

    /** İşi çalıştırır; DogrulamaHatasi'nı API hata yanıtına çevirir. $is veriyi döndürür. */
    protected function yap(callable $is, int $kod = 200): void
    {
        try {
            Yanit::json($is(), $kod);
        } catch (DogrulamaHatasi $h) {
            Yanit::jsonHata($h->getMessage(), $h->http, $h->alanlar);
        }
    }
}
