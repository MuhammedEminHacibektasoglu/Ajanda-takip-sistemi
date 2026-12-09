<?php
// Yol eşleştirici. Örnek:
//   $r->get('/notlar/{liste}', [NotDenetleyici::class, 'goster'], ['giris_gerekli']);
// Yakalanan {parametreler} işleyiciye dizi olarak verilir. POST yollarına csrf otomatik eklenir.

class Router
{
    private array $yollar = [];

    public function get(string $yol, callable|array $isleyici, array $ara = []): void
    {
        $this->ekle('GET', $yol, $isleyici, $ara);
    }

    public function post(string $yol, callable|array $isleyici, array $ara = []): void
    {
        $this->ekle('POST', $yol, $isleyici, array_merge(['csrf'], $ara));
    }

    private function ekle(string $yontem, string $yol, callable|array $isleyici, array $ara): void
    {
        // /notlar/{liste} -> #^/notlar/(?P<liste>[^/]+)$#
        $desen = preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $yol);
        $this->yollar[] = [$yontem, '#^' . $desen . '$#', $isleyici, $ara];
    }

    public function calistir(string $yontem, string $adres): void
    {
        $yol = rawurldecode((string) parse_url($adres, PHP_URL_PATH));
        $yol = $yol === '/' ? '/' : rtrim($yol, '/');

        $yontemYanlis = false;
        foreach ($this->yollar as [$m, $desen, $isleyici, $ara]) {
            if (!preg_match($desen, $yol, $esles)) {
                continue;
            }
            if ($m !== $yontem) {
                $yontemYanlis = true;
                continue;
            }
            foreach ($ara as $ad) {
                if (!$this->araKatman($ad)) {
                    return; // ara katman yanıtı kendisi verdi
                }
            }
            $parametreler = array_filter($esles, 'is_string', ARRAY_FILTER_USE_KEY);
            if (is_array($isleyici)) {
                [$sinif, $metot] = $isleyici;
                $isleyici = [new $sinif(), $metot];
            }
            $isleyici($parametreler);
            return;
        }
        Yanit::hata($yontemYanlis ? 405 : 404);
    }

    /** true: devam et. false: yanıt verildi, dur. */
    private function araKatman(string $ad): bool
    {
        switch ($ad) {
            case 'giris_gerekli':
                if (Oturum::girisliMi()) {
                    return true;
                }
                $this->girisYonlendir();
                return false;
            case 'misafir':
                if (!Oturum::girisliMi()) {
                    return true;
                }
                Yanit::yonlendir('/gelen-kutusu');
                return false;
            case 'yonetici':
                if (!Oturum::girisliMi()) {
                    $this->girisYonlendir();
                } elseif (!Oturum::yoneticiMi()) {
                    Yanit::hata(403);
                } else {
                    return true;
                }
                return false;
            case 'csrf':
                if (Csrf::dogrula()) {
                    return true;
                }
                Yanit::hata(419);
                return false;
        }
        throw new InvalidArgumentException("Bilinmeyen ara katman: $ad");
    }

    private function girisYonlendir(): void
    {
        if (Yanit::jsonIstendiMi()) {
            Yanit::jsonHata('Giriş yapmanız gerekiyor.', 401);
        } else {
            Yanit::yonlendir('/giris');
        }
    }
}
