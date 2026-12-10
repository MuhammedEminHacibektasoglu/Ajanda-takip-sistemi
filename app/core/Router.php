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
        // Önce yolun tamamı kaçışlanır, sonra {ad} yerleri yakalama grubuna çevrilir:
        // /notlar/{liste} -> #^/notlar/(?P<liste>[^/]+)$#D
        $desen = preg_replace('#\\\{(\w+)\\\}#', '(?P<$1>[^/]+)', preg_quote($yol, '#'));
        $this->yollar[] = [$yontem, '#^' . $desen . '$#D', $isleyici, $ara];
    }

    public function calistir(string $yontem, string $adres): void
    {
        $yol = rawurldecode((string) parse_url($adres, PHP_URL_PATH));
        $yol = $yol === '/' ? '/' : rtrim($yol, '/');

        // HEAD, GET gibi işlenir ama gövde gönderilmez
        if ($yontem === 'HEAD') {
            $yontem = 'GET';
            ob_start(fn() => '');
        }

        $izinli = []; // yol eşleşti ama yöntem uymadı: 405 için Allow başlığı
        foreach ($this->yollar as [$m, $desen, $isleyici, $ara]) {
            if (!preg_match($desen, $yol, $esles)) {
                continue;
            }
            if ($m !== $yontem) {
                $izinli[$m] = true;
                continue;
            }
            // API (JSON) isteğinde giriş denetimi CSRF'den önce yapılır: oturumsuz istemci 419 yerine 401 alır.
            // HTML formlarında sıra aynı kalır (jeton geçersizse forma geri yönlendirme davranışı korunur).
            if (in_array('csrf', $ara, true) && Yanit::jsonIstendiMi()) {
                $giris = array_values(array_intersect($ara, ['giris_gerekli', 'yonetici']));
                $ara = array_merge($giris, array_diff($ara, $giris));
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
        if ($izinli) {
            if (isset($izinli['GET'])) {
                $izinli['HEAD'] = true;
            }
            header('Allow: ' . implode(', ', array_keys($izinli)));
            Yanit::hata(405);
            return;
        }
        Yanit::hata(404);
    }

    /** true: devam et. false: yanıt verildi, dur. */
    private function araKatman(string $ad): bool
    {
        switch ($ad) {
            case 'giris_gerekli':
                if ($this->oturumGecerliMi()) {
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
                if (!$this->oturumGecerliMi()) {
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
                Csrf::basarisiz();
                return false;
        }
        throw new InvalidArgumentException("Bilinmeyen ara katman: $ad");
    }

    /**
     * Oturumdaki kullanıcı hâlâ var ve aktif mi? Her istekte veritabanından bakılır:
     * askıya alınan ya da silinen hesabın açık oturumu hemen düşer, rol ve doğrulama
     * durumu güncel kalır.
     */
    private function oturumGecerliMi(): bool
    {
        $oturum = Oturum::kullanici();
        if ($oturum === null) {
            return false;
        }
        $kayit = Kullanici::bul($oturum['id']);
        if ($kayit === null || $kayit['durum'] !== 'aktif') {
            Oturum::cikisYap();
            return false;
        }
        // Şifre değişti ya da "diğer oturumlardan çık" denildi: eski sürümdeki oturum düşer
        if ((int) ($oturum['surum'] ?? 0) !== (int) $kayit['oturum_surumu']) {
            Oturum::cikisYap();
            return false;
        }
        Oturum::kullaniciyiGuncelle($kayit);
        return true;
    }

    private function girisYonlendir(): void
    {
        if (Yanit::jsonIstendiMi()) {
            Yanit::jsonHata('Giriş yapmanız gerekiyor.', 401);
            return;
        }
        // Giriş sonrası kaldığı yere dönsün (yalnızca GET ve iç yol)
        $adres = '/giris';
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' || ($_SERVER['REQUEST_METHOD'] ?? '') === 'HEAD') {
            $hedef = (string) ($_SERVER['REQUEST_URI'] ?? '');
            if (Yanit::icYolMu($hedef)) {
                $adres .= '?sonraki=' . rawurlencode($hedef);
            }
        }
        Yanit::yonlendir($adres);
    }
}
