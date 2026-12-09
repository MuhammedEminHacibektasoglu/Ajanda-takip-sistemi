<?php
// Not çekirdeği: başlık + düzen bilgisi (liste, bölüm, önemli, tamamlandı, çöp, sıra). Başka içerik eklentidedir.
// Her sorgu kullanici_id ile süzülür: başkasının notuna id tahminiyle erişilemez.

class Not
{
    public const BASLIK_EN_COK = 120;

    /**
     * Notu ve eklentilerini tek transaction'da oluşturur.
     * @param array $girdi baslik, liste_id?, bolum_id?, onemli?, eklentiler? [{tur_id, deger, ana_tarih?}]
     * @return array not nesnesi (nesne())
     * @throws DogrulamaHatasi alanlar: baslik, liste_id, 'eklentiler.<sıra>'
     */
    public static function olustur(int $kullaniciId, string $tz, array $girdi): array
    {
        $baslik = self::baslikTemizle($girdi['baslik'] ?? '');
        [$listeId, $bolumId] = self::yeriBelirle($kullaniciId, $girdi['liste_id'] ?? null, $girdi['bolum_id'] ?? null, null);

        // Eklentilerin hepsi önce doğrulanır: hatalar tek yanıtta, satır satır bildirilir
        $hazirlar = [];
        $hatalar = [];
        $anaSayisi = 0;
        $liste = $girdi['eklentiler'] ?? [];
        if (!is_array($liste) || count($liste) > 50) {
            throw new DogrulamaHatasi('Bir notta en çok 50 eklenti olabilir.');
        }
        foreach (array_values($liste) as $i => $e) {
            try {
                $hazirlar[$i] = NotEklentisi::hazirla($kullaniciId, $tz, self::eklentiGirdisi($e));
                $anaSayisi += $hazirlar[$i]['ana_istek'] ? 1 : 0;
            } catch (DogrulamaHatasi $h) {
                $hatalar["eklentiler.$i"] = $h->getMessage();
            }
        }
        if ($anaSayisi > 1) {
            $hatalar['eklentiler'] = 'Yalnızca bir tarih ana tarih olabilir.';
        }
        if ($hatalar) {
            throw new DogrulamaHatasi('Bazı eklentiler geçersiz.', $hatalar);
        }

        $notId = Veritabani::islem(function () use ($kullaniciId, $baslik, $listeId, $bolumId, $girdi, $hazirlar): int {
            $pdo = Veritabani::baglan();
            $pdo->prepare('INSERT INTO notlar (kullanici_id, baslik, liste_id, bolum_id, onemli, sira) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$kullaniciId, $baslik, $listeId, $bolumId, self::mantiksal($girdi['onemli'] ?? false) ? 1 : 0, self::sonSira($bolumId)]);
            $id = (int) $pdo->lastInsertId();
            foreach ($hazirlar as $i => $hazir) {
                try {
                    NotEklentisi::ekleIci($id, $kullaniciId, $hazir);
                } catch (DogrulamaHatasi $h) {
                    // Kayıt sırasında çıkan hata (ör. aynı dosyanın iki eklentide kullanılması) ilgili satıra bağlanır
                    throw new DogrulamaHatasi('Bazı eklentiler geçersiz.', ["eklentiler.$i" => $h->getMessage()], $h->http);
                }
            }
            return $id;
        });
        return self::nesne($notId, $kullaniciId, $tz);
    }

    /** Ham not satırı (çöptekiler dahil); kullanıcının değilse null. */
    public static function bul(int $id, int $kullaniciId): ?array
    {
        $s = Veritabani::baglan()->prepare('SELECT * FROM notlar WHERE id = ? AND kullanici_id = ?');
        $s->execute([$id, $kullaniciId]);
        return $s->fetch() ?: null;
    }

    /** API nesnesi (eklentileriyle); kullanıcının değilse null. */
    public static function nesne(int $id, int $kullaniciId, string $tz): ?array
    {
        $liste = self::sorgula($kullaniciId, $tz, 'n.id = ?', [$id], 'n.id', 1);
        return $liste[0] ?? null;
    }

    /**
     * Notları listeler (eklentileriyle). Aşama 4 genişletir.
     * @param bool $copte true: yalnızca çöptekiler (en son atılan üstte); false: yalnızca çöpte olmayanlar
     */
    public static function listele(int $kullaniciId, string $tz, ?int $listeId = null, ?int $bolumId = null, bool $copte = false): array
    {
        $kosul = $copte ? 'n.silindi_at IS NOT NULL' : 'n.silindi_at IS NULL';
        $degerler = [];
        if ($listeId !== null) {
            $kosul .= ' AND n.liste_id = ?';
            $degerler[] = $listeId;
        }
        if ($bolumId !== null) {
            $kosul .= ' AND n.bolum_id = ?';
            $degerler[] = $bolumId;
        }
        // Sıralama bölüm içinde: tamamlananlar sonda
        $sira = $copte ? 'n.silindi_at DESC, n.id DESC' : 'n.liste_id, n.bolum_id, n.tamamlandi_at IS NOT NULL, n.sira, n.id';
        return self::sorgula($kullaniciId, $tz, $kosul, $degerler, $sira, 1000);
    }

    private static function sorgula(int $kullaniciId, string $tz, string $kosul, array $degerler, string $sira, int $sinir): array
    {
        // $kosul ve $sira bu sınıfın içinden gelen sabit parçalardır; kullanıcı girdisi yalnızca ? ile bağlanır
        $s = Veritabani::baglan()->prepare(
            "SELECT n.*, l.ad AS liste_ad, b.ad AS bolum_ad FROM notlar n
             JOIN listeler l ON l.id = n.liste_id JOIN bolumler b ON b.id = n.bolum_id
             WHERE n.kullanici_id = ? AND $kosul ORDER BY $sira LIMIT $sinir"
        );
        $s->execute(array_merge([$kullaniciId], $degerler));
        $satirlar = $s->fetchAll();
        $eklentiler = NotEklentisi::notlarIcin(array_map('intval', array_column($satirlar, 'id')), $kullaniciId, $tz);
        return array_map(fn(array $n) => self::apiNesnesi($n, $eklentiler[(int) $n['id']] ?? [], $tz), $satirlar);
    }

    private static function apiNesnesi(array $n, array $eklentiler, string $tz): array
    {
        $iso = fn(?string $utc) => $utc === null ? null : str_replace(' ', 'T', $utc) . 'Z';
        return [
            'id' => (int) $n['id'],
            'baslik' => $n['baslik'],
            'liste_id' => (int) $n['liste_id'],
            'liste_ad' => $n['liste_ad'],
            'bolum_id' => (int) $n['bolum_id'],
            'bolum_ad' => $n['bolum_ad'],
            'onemli' => (int) $n['onemli'] === 1,
            'tamamlandi' => $n['tamamlandi_at'] !== null,
            'tamamlandi_at' => $iso($n['tamamlandi_at']),
            'silindi' => $n['silindi_at'] !== null,
            'sira' => (int) $n['sira'],
            'olusturma' => $iso($n['olusturma']),
            'olusturma_gosterim' => EklentiBicim::zamanMetni($n['olusturma'], $tz),
            'eklentiler' => $eklentiler,
        ];
    }

    /**
     * Notun çekirdek alanlarını kısmen günceller: baslik, liste_id, bolum_id, onemli, tamamlandi.
     * Gelmeyen alana dokunulmaz. Çöpteki not güncellenmez (409). Not kullanıcının değilse null.
     */
    public static function guncelle(int $id, int $kullaniciId, string $tz, array $girdi): ?array
    {
        $var = Veritabani::islem(function () use ($id, $kullaniciId, $girdi): bool {
            $pdo = Veritabani::baglan();
            $s = $pdo->prepare('SELECT * FROM notlar WHERE id = ? AND kullanici_id = ? FOR UPDATE');
            $s->execute([$id, $kullaniciId]);
            $mevcut = $s->fetch();
            if ($mevcut === false) {
                return false;
            }
            if ($mevcut['silindi_at'] !== null) {
                throw new DogrulamaHatasi('Çöpteki not düzenlenemez. Önce geri alın.', [], 409);
            }
            $set = [];
            $deger = [];
            if (array_key_exists('baslik', $girdi)) {
                $set[] = 'baslik = ?';
                $deger[] = self::baslikTemizle($girdi['baslik']);
            }
            if (array_key_exists('liste_id', $girdi) || array_key_exists('bolum_id', $girdi)) {
                [$listeId, $bolumId] = self::yeriBelirle($kullaniciId, $girdi['liste_id'] ?? null, $girdi['bolum_id'] ?? null, $mevcut);
                if ($bolumId !== (int) $mevcut['bolum_id']) {
                    array_push($set, 'liste_id = ?', 'bolum_id = ?', 'sira = ?'); // bölüme değişince sona gider
                    array_push($deger, $listeId, $bolumId, self::sonSira($bolumId));
                }
            }
            if (array_key_exists('onemli', $girdi)) {
                $set[] = 'onemli = ?';
                $deger[] = self::mantiksal($girdi['onemli']) ? 1 : 0;
            }
            if (array_key_exists('tamamlandi', $girdi)) {
                $bitti = self::mantiksal($girdi['tamamlandi']);
                if ($bitti && $mevcut['tamamlandi_at'] === null) {
                    $set[] = 'tamamlandi_at = UTC_TIMESTAMP()';
                } elseif (!$bitti) {
                    $set[] = 'tamamlandi_at = NULL';
                }
            }
            if ($set) {
                $deger[] = $id;
                // $set yalnızca yukarıdaki sabit "sütun = ?" parçalarından oluşur
                $pdo->prepare('UPDATE notlar SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($deger);
            }
            return true;
        });
        return $var ? self::nesne($id, $kullaniciId, $tz) : null;
    }

    /** Çöpe atar (silindi_at). Zaten çöpteyse değişmez. Kullanıcının değilse false. */
    public static function copeAt(int $id, int $kullaniciId): bool
    {
        $s = Veritabani::baglan()->prepare(
            'UPDATE notlar SET silindi_at = COALESCE(silindi_at, UTC_TIMESTAMP()) WHERE id = ? AND kullanici_id = ?'
        );
        $s->execute([$id, $kullaniciId]);
        return self::bul($id, $kullaniciId) !== null;
    }

    /** Çöpten geri alır; liste ve bölümü korunduğu için oraya döner. Kullanıcının değilse false. */
    public static function geriAl(int $id, int $kullaniciId): bool
    {
        Veritabani::baglan()->prepare('UPDATE notlar SET silindi_at = NULL WHERE id = ? AND kullanici_id = ?')->execute([$id, $kullaniciId]);
        return self::bul($id, $kullaniciId) !== null;
    }

    // ------------------------------------------------------------------

    /** Başlığı tek satıra indirir, kırpar, doğrular. */
    private static function baslikTemizle(mixed $baslik): string
    {
        if (!is_string($baslik)) {
            throw new DogrulamaHatasi('Başlık boş olamaz.', ['baslik' => 'Başlık boş olamaz.']);
        }
        $baslik = trim((string) preg_replace('/[\p{Cc}\p{Cs}\p{Zl}\p{Zp}]+/u', ' ', $baslik));
        if ($baslik === '') {
            throw new DogrulamaHatasi('Başlık boş olamaz.', ['baslik' => 'Başlık boş olamaz.']);
        }
        if (mb_strlen($baslik) > self::BASLIK_EN_COK) {
            $m = 'Başlık en çok ' . self::BASLIK_EN_COK . ' karakter olabilir.';
            throw new DogrulamaHatasi($m, ['baslik' => $m]);
        }
        return $baslik;
    }

    /**
     * Liste ve bölümü belirler ve kullanıcıya ait olduklarını doğrular.
     *  - ikisi de yok: mevcut yer (yeni notta "Notlar" listesinin ilk bölümü)
     *  - yalnız bölüm: bölümün listesi
     *  - yalnız liste: listenin ilk bölümü (mevcut listeyle aynıysa mevcut bölüm)
     *  - ikisi de var: bölüm o listeye ait olmalı
     * @return array{0:int,1:int} [liste_id, bolum_id]
     */
    private static function yeriBelirle(int $kullaniciId, mixed $listeId, mixed $bolumId, ?array $mevcut): array
    {
        $kimlik = fn($d) => $d === null || $d === '' ? null : (is_int($d) ? $d : (is_string($d) && ctype_digit($d) ? (int) $d : 0));
        $listeId = $kimlik($listeId);
        $bolumId = $kimlik($bolumId);
        if ($listeId === 0 || $bolumId === 0) {
            throw new DogrulamaHatasi('Geçersiz liste ya da bölüm.', ['liste_id' => 'Geçersiz liste ya da bölüm.']);
        }
        if ($bolumId !== null) {
            $gercekListe = Liste::bolumunListesi($kullaniciId, $bolumId);
            if ($gercekListe === 0 || ($listeId !== null && $listeId !== $gercekListe)) {
                throw new DogrulamaHatasi('Bölüm bulunamadı.', ['bolum_id' => 'Bölüm bulunamadı.']);
            }
            return [$gercekListe, $bolumId];
        }
        if ($listeId === null) {
            if ($mevcut !== null) {
                return [(int) $mevcut['liste_id'], (int) $mevcut['bolum_id']];
            }
            $listeId = Liste::sistemListesiId($kullaniciId);
        } elseif ($mevcut !== null && $listeId === (int) $mevcut['liste_id']) {
            return [$listeId, (int) $mevcut['bolum_id']];
        }
        $ilk = Liste::ilkBolumId($kullaniciId, $listeId);
        if ($ilk === 0) {
            throw new DogrulamaHatasi('Liste bulunamadı.', ['liste_id' => 'Liste bulunamadı.']);
        }
        return [$listeId, $ilk];
    }

    private static function sonSira(int $bolumId): int
    {
        $s = Veritabani::baglan()->prepare('SELECT COALESCE(MAX(sira), 0) + 1 FROM notlar WHERE bolum_id = ?');
        $s->execute([$bolumId]);
        return (int) $s->fetchColumn();
    }

    private static function mantiksal(mixed $d): bool
    {
        if (is_bool($d)) {
            return $d;
        }
        if (in_array($d, [1, '1', 'true'], true)) {
            return true;
        }
        if (in_array($d, [0, '0', 'false'], true)) {
            return false;
        }
        throw new DogrulamaHatasi('Evet ya da hayır olmalı.');
    }

    /** Eklenti girdisi bir nesne olmalı. */
    private static function eklentiGirdisi(mixed $e): array
    {
        if (!is_array($e)) {
            throw new DogrulamaHatasi('Geçersiz eklenti.');
        }
        return $e;
    }
}
