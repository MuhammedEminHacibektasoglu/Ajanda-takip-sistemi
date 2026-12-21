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
        self::$saatDilimi ??= Kullanici::saatDilimi($this->kullaniciId());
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
        NotEklentisi::$cakismaOnayli = ($veri['onayla'] ?? false) === true;   // zamansal güvence çakışmasına kullanıcı onayı
        return $veri;
    }

    /**
     * İstek gövdesinden metin alanı. Alan yoksa $varsayilan; metin dışı bir tür (dizi, sayı, nesne…) gelirse
     * "Geçersiz değer." (422). Girdi alanları modele (string) dönüşümüyle değil, bu denetimle geçer.
     */
    protected function metinAlani(array $govde, string $ad, ?string $varsayilan = ''): ?string
    {
        if (!array_key_exists($ad, $govde)) {
            return $varsayilan;
        }
        if (!is_string($govde[$ad])) {
            throw new DogrulamaHatasi('Geçersiz değer.', [$ad => 'Geçersiz değer.'], 422);
        }
        return $govde[$ad];
    }

    /** İstek gövdesinden tam sayı alanı (JSON tam sayısı). Alan yoksa $varsayilan; başka tür gelirse "Geçersiz değer." (422). */
    protected function tamSayiAlani(array $govde, string $ad, ?int $varsayilan = null): ?int
    {
        if (!array_key_exists($ad, $govde)) {
            return $varsayilan;
        }
        if (!is_int($govde[$ad])) {
            throw new DogrulamaHatasi('Geçersiz değer.', [$ad => 'Geçersiz değer.'], 422);
        }
        return $govde[$ad];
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

    /**
     * İşi çalıştırır; DogrulamaHatasi'nı API hata yanıtına çevirir. $is veriyi döndürür.
     * Yinelenen anahtar yarışı (1062) güvenle bir kez yeniden denenir; yine olursa 409 verilir.
     * Kilitlenme (1213) ve 1020 çakışmaları Veritabani::islem() içinde yeniden denenir.
     */
    protected function yap(callable $is, int $kod = 200): void
    {
        try {
            try {
                $veri = $is();
            } catch (PDOException $h) {
                if (($h->errorInfo[1] ?? 0) !== 1062) {
                    throw $h;
                }
                try {
                    $veri = $is();
                } catch (PDOException $h2) {
                    if (($h2->errorInfo[1] ?? 0) !== 1062) {
                        throw $h2;
                    }
                    Gunluk::yaz('uyari', 'Veritabanı çakışması (tekrar denendi): ' . $h2->getMessage());
                    throw new DogrulamaHatasi('Çakışma oldu, tekrar dene.', [], 409);
                }
            }
            Yanit::json($veri, $kod);
        } catch (DogrulamaHatasi $h) {
            $ek = $h instanceof CakismaHatasi ? ['cakisma' => true, 'cakismalar' => $h->cakismalar, 'toplam' => $h->toplam] : [];
            Yanit::jsonHata($h->getMessage(), $h->http, $h->alanlar, $ek);
        }
    }
}
