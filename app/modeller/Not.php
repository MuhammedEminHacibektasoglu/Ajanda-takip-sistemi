<?php
// Not çekirdeği: başlık + düzen bilgisi (liste, bölüm, önem (0-3), tamamlandı, çöp, sıra). Başka içerik eklentidedir.
// Her sorgu kullanici_id ile süzülür: başkasının notuna id tahminiyle erişilemez.

class Not
{
    public const BASLIK_EN_COK = 120;
    public const LISTE_SINIRI = 5000; // bir listedeki en çok not (açık + tamamlanmış + çöp) ve tek sayfaya yüklenen en çok not

    /**
     * Notu ve eklentilerini tek transaction'da oluşturur.
     * @param array $girdi baslik, liste_id?, bolum_id?, onem? (0-3), eklentiler? [{tur_id, deger}], etiketler? [ad]
     * @param bool $takip takip kaydı (periyodik cevap): tamamlanmış doğar, çakışma denetimine girmez. İstemci girdisinden okunmaz.
     * @param array{siklik:string, son_tarih:?string}|null $tekrar görevle birlikte kopyaları da oluşur, son_tarih null ise süresizdir (Tekrar::olustur); biri olmazsa hiçbiri olmaz
     * @return array not nesnesi (nesne())
     * @throws DogrulamaHatasi alanlar: baslik, liste_id, etiketler, 'eklentiler.<sıra>'
     */
    public static function olustur(int $kullaniciId, string $tz, array $girdi, bool $takip = false, ?array $tekrar = null): array
    {
        $baslik = self::baslikTemizle($girdi['baslik'] ?? '');
        [$listeId, $bolumId] = self::yeriBelirle($kullaniciId, $girdi['liste_id'] ?? null, $girdi['bolum_id'] ?? null, null);

        $etiketler = $girdi['etiketler'] ?? [];
        if (!is_array($etiketler)) {
            throw new DogrulamaHatasi('Geçersiz etiket listesi.', ['etiketler' => 'Geçersiz etiket listesi.']);
        }
        Kota::gorevEtiketDenetle(count($etiketler));
        try {
            $etiketler = array_map([Etiket::class, 'adiTemizle'], array_values($etiketler));
        } catch (DogrulamaHatasi $h) {
            throw new DogrulamaHatasi($h->getMessage(), ['etiketler' => $h->getMessage()], $h->http);
        }

        // Eklentilerin hepsi önce doğrulanır: hatalar tek yanıtta, satır satır bildirilir
        $hazirlar = [];
        $hatalar = [];
        $liste = $girdi['eklentiler'] ?? [];
        if (!is_array($liste)) {
            throw new DogrulamaHatasi('Geçersiz eklenti listesi.');
        }
        Kota::notEklentiSayisiDenetle(count($liste)); // hazırlama (dosya, tür sorguları) başlamadan ucuz ön denetim
        foreach (array_values($liste) as $i => $e) {
            try {
                $hazirlar[$i] = NotEklentisi::hazirla($kullaniciId, $tz, self::eklentiGirdisi($e));
            } catch (DogrulamaHatasi $h) {
                $hatalar["eklentiler.$i"] = $h->getMessage();
            }
        }
        if (count(array_filter($hazirlar, fn(array $h) => $h['tur']['tip'] === 'tarih')) > 1) {
            $hatalar['eklentiler'] = NotEklentisi::IKINCI_ZAMAN;   // en çok bir zaman
        }
        if ($hatalar) {
            throw new DogrulamaHatasi('Bazı eklentiler geçersiz.', $hatalar);
        }

        $notId = Veritabani::islem(function () use ($kullaniciId, $tz, $baslik, $listeId, $bolumId, $girdi, $hazirlar, $etiketler, $takip, $tekrar): int {
            $pdo = Veritabani::baglan();
            // Kota denetimleri kullanıcı satırı kilitliyken: eş zamanlı istekler sınırı aşamaz
            Kota::kilitle($kullaniciId);
            Kota::notDenetle($kullaniciId);
            Kota::metinDenetle($kullaniciId, array_sum(array_map(fn(array $h) => strlen((string) $h['sutunlar']['deger_metin']), $hazirlar)));
            self::listeDoluysaReddet($kullaniciId, $listeId);
            foreach ($takip || $tekrar ? [] : $hazirlar as $hazir) {
                NotEklentisi::cakismaDenetle($kullaniciId, 0, $hazir['tur']['tip'], $hazir['sutunlar'], $tz);
            }
            $pdo->prepare('INSERT INTO notlar (kullanici_id, baslik, liste_id, bolum_id, onem, sira, takip, tamamlandi_at)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ' . ($takip ? 'UTC_TIMESTAMP()' : 'NULL') . ')')
                ->execute([$kullaniciId, $baslik, $listeId, $bolumId, self::onemDerecesi($girdi['onem'] ?? null), self::sonSira($bolumId), (int) $takip]);
            $id = (int) $pdo->lastInsertId();
            foreach ($etiketler as $ad) {
                Etiket::baglaIci($id, $kullaniciId, $ad);
            }
            foreach ($hazirlar as $i => $hazir) {
                try {
                    NotEklentisi::ekleIci($id, $kullaniciId, $hazir);
                } catch (DogrulamaHatasi $h) {
                    // Kayıt sırasında çıkan hata (ör. aynı dosyanın iki eklentide kullanılması) ilgili satıra bağlanır
                    throw new DogrulamaHatasi('Bazı eklentiler geçersiz.', ["eklentiler.$i" => $h->getMessage()], $h->http);
                }
            }
            if ($tekrar) {
                Tekrar::olustur($id, $kullaniciId, $tz, $tekrar['siklik'], $tekrar['son_tarih'], true);   // çakışmaları da o denetler: tek liste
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
        if (!$liste) {
            return null;
        }
        // Yalnızca tek görev yanıtında: listelerde görev başına ek sorgu olmasın
        return $liste[0] + ['seri' => $liste[0]['seri_id'] === null ? null : Tekrar::bilgi(self::bul($id, $kullaniciId), $tz)];
    }

    /**
     * Notları listeler (eklentileriyle).
     * @param bool $copte true: yalnızca çöptekiler (en son atılan üstte); false: yalnızca çöpte olmayanlar
     * Sıra: bölüm içinde açık notlar `sira` ile, tamamlananlar sonda ve tamamlanma sırasıyla.
     * $kirpildi: sonuç LISTE_SINIRI'nda kesildiyse true olur (sayfa uyarı gösterir).
     */
    public static function listele(int $kullaniciId, string $tz, ?int $listeId = null, ?int $bolumId = null, bool $copte = false, ?bool &$kirpildi = null): array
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
        $sira = $copte
            ? 'n.silindi_at DESC, n.id DESC'
            : 'n.liste_id, n.bolum_id, n.tamamlandi_at IS NOT NULL, IF(n.tamamlandi_at IS NULL, n.sira, 0), n.tamamlandi_at, n.id';
        return self::sorgula($kullaniciId, $tz, $kosul, $degerler, $sira, self::LISTE_SINIRI, $kirpildi);
    }

    /** Tüm listelerdeki tamamlanmış, çöpte olmayan notlar (en son tamamlanan üstte). */
    public static function tamamlananlar(int $kullaniciId, string $tz, ?bool &$kirpildi = null): array
    {
        return self::sorgula($kullaniciId, $tz, 'n.silindi_at IS NULL AND n.tamamlandi_at IS NOT NULL', [], 'n.tamamlandi_at DESC, n.id DESC', self::LISTE_SINIRI, $kirpildi);
    }

    /** Bir etiketi taşıyan, çöpte olmayan görevler (açıklar önce). Etiketin kullanıcıya ait olduğu çağırandan denetlenir. */
    public static function etiketli(int $kullaniciId, string $tz, int $etiketId, ?bool &$kirpildi = null): array
    {
        return self::sorgula($kullaniciId, $tz, 'n.silindi_at IS NULL AND EXISTS (SELECT 1 FROM not_etiketleri ne WHERE ne.not_id = n.id AND ne.etiket_id = ?)',
            [$etiketId], 'n.tamamlandi_at IS NOT NULL, n.liste_id, n.bolum_id, n.sira, n.id', self::LISTE_SINIRI, $kirpildi);
    }

    private static function sorgula(int $kullaniciId, string $tz, string $kosul, array $degerler, string $sira, int $sinir, ?bool &$kirpildi = null): array
    {
        // $kosul ve $sira bu sınıfın içinden gelen sabit parçalardır; kullanıcı girdisi yalnızca ? ile bağlanır
        $s = Veritabani::baglan()->prepare(
            "SELECT n.*, l.ad AS liste_ad, b.ad AS bolum_ad FROM notlar n
             JOIN listeler l ON l.id = n.liste_id JOIN bolumler b ON b.id = n.bolum_id
             WHERE n.kullanici_id = ? AND $kosul ORDER BY $sira LIMIT " . ($sinir + 1) // bir fazla okunur: sınırı aşıp aşmadığı anlaşılsın
        );
        $s->execute(array_merge([$kullaniciId], $degerler));
        $satirlar = $s->fetchAll();
        $kirpildi = count($satirlar) > $sinir;
        $satirlar = array_slice($satirlar, 0, $sinir);
        $idler = array_map('intval', array_column($satirlar, 'id'));
        $eklentiler = NotEklentisi::notlarIcin($idler, $kullaniciId, $tz);
        $hatirlaticilar = Hatirlatici::notlarIcin($idler, $kullaniciId);
        $etiketler = Etiket::notlarIcin($idler, $kullaniciId);
        return array_map(fn(array $n) => self::apiNesnesi($n, $eklentiler[(int) $n['id']] ?? [], $tz, $hatirlaticilar[(int) $n['id']] ?? [])
            + ['etiketler' => $etiketler[(int) $n['id']] ?? []], $satirlar);
    }

    private static function apiNesnesi(array $n, array $eklentiler, string $tz, array $hatirlaticilar): array
    {
        $iso = fn(?string $utc) => $utc === null ? null : str_replace(' ', 'T', $utc) . 'Z';
        return [
            'id' => (int) $n['id'],
            'baslik' => $n['baslik'],
            'liste_id' => (int) $n['liste_id'],
            'liste_ad' => $n['liste_ad'],
            'bolum_id' => (int) $n['bolum_id'],
            'bolum_ad' => $n['bolum_ad'],
            'onem' => (int) $n['onem'],
            'tamamlandi' => $n['tamamlandi_at'] !== null,
            'tamamlandi_at' => $iso($n['tamamlandi_at']),
            'silindi' => $n['silindi_at'] !== null,
            'sira' => (int) $n['sira'],
            'seri_id' => $n['seri_id'] === null ? null : (int) $n['seri_id'],
            'olusturma' => $iso($n['olusturma']),
            'olusturma_gosterim' => EklentiBicim::zamanMetni($n['olusturma'], $tz),
            'eklentiler' => $eklentiler,
            'hatirlaticilar' => $hatirlaticilar, // ana tarihten kaç dakika önce: [0, 15, 1440] (küçükten büyüğe)
        ];
    }

    /**
     * Notun çekirdek alanlarını kısmen günceller: baslik, liste_id, bolum_id, onem (0-3), tamamlandi.
     * Gelmeyen alana dokunulmaz. Çöpteki not güncellenmez (409). Not kullanıcının değilse null.
     * Tamamlanan görevin tekrarı süresizse yanıta `olusan` (sıradaki görevin nesnesi) ya da `olusmadi` (neden) eklenir (Tekrar::siradaki).
     */
    public static function guncelle(int $id, int $kullaniciId, string $tz, array $girdi): ?array
    {
        $ek = [];
        $var = Veritabani::islem(function () use ($id, $kullaniciId, $tz, $girdi, &$ek): bool {
            $pdo = Veritabani::baglan();
            if (array_key_exists('tamamlandi', $girdi)) {
                Kota::kilitle($kullaniciId);   // sıradaki tekrar oluşabilir
            }
            $s = $pdo->prepare('SELECT * FROM notlar WHERE id = ? AND kullanici_id = ? FOR UPDATE');
            $s->execute([$id, $kullaniciId]);
            $mevcut = $s->fetch();
            if ($mevcut === false) {
                return false;
            }
            if ($mevcut['silindi_at'] !== null) {
                throw new DogrulamaHatasi('Çöpteki görev düzenlenemez. Önce geri alın.', [], 409);
            }
            $set = [];
            $deger = [];
            $tamamlandi = false;
            if (array_key_exists('baslik', $girdi)) {
                $set[] = 'baslik = ?';
                $deger[] = self::baslikTemizle($girdi['baslik']);
            }
            if (array_key_exists('liste_id', $girdi) || array_key_exists('bolum_id', $girdi)) {
                [$listeId, $bolumId] = self::yeriBelirle($kullaniciId, $girdi['liste_id'] ?? null, $girdi['bolum_id'] ?? null, $mevcut);
                if ($bolumId !== (int) $mevcut['bolum_id']) {
                    if ($listeId !== (int) $mevcut['liste_id']) {
                        self::listeDoluysaReddet($kullaniciId, $listeId);
                    }
                    array_push($set, 'liste_id = ?', 'bolum_id = ?', 'sira = ?'); // bölüme değişince sona gider
                    array_push($deger, $listeId, $bolumId, self::sonSira($bolumId));
                }
            }
            if (array_key_exists('onem', $girdi)) {
                $set[] = 'onem = ?';
                $deger[] = self::onemDerecesi($girdi['onem']);
            }
            if (array_key_exists('tamamlandi', $girdi)) {
                $bitti = self::mantiksal($girdi['tamamlandi']);
                if ($bitti && $mevcut['tamamlandi_at'] === null) {
                    $set[] = 'tamamlandi_at = UTC_TIMESTAMP()';
                    $tamamlandi = true;
                } elseif (!$bitti) {
                    $set[] = 'tamamlandi_at = NULL';
                }
            }
            if ($set) {
                $deger[] = $id;
                // $set yalnızca yukarıdaki sabit "sütun = ?" parçalarından oluşur
                $pdo->prepare('UPDATE notlar SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($deger);
            }
            $ek = $tamamlandi ? Tekrar::siradaki($id, $kullaniciId, $tz) : [];
            return true;
        });
        return $var ? self::nesne($id, $kullaniciId, $tz) + $ek : null;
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

    /**
     * Notu başka bir bölüme (aynı ya da başka listede) taşır. $sira: hedef bölümdeki AÇIK notlar arasında
     * (kendisi hariç) 0 tabanlı konum; verilmezse sona. Hedefteki açık notların sırası 1..n olarak yeniden yazılır.
     * Tamamlanmış not hedefin sonuna gider (tamamlananlar zaten sonda sıralanır). Çöpteki not taşınmaz (409).
     * Not ya da bölüm kullanıcının değilse null/DogrulamaHatasi (bölüm: 422 alanlar.bolum_id).
     * Başka listeye taşırken hedef liste doluysa 422. Yanıt, not nesnesine ek olarak `etkilenen` taşır:
     * [{bolum_id, notlar: [{id, sira}]}] = sırası yeniden yazılan notlar (istemci yerinde günceller).
     */
    public static function tasi(int $id, int $kullaniciId, string $tz, array $girdi): ?array
    {
        $etkilenen = null;
        $var = Veritabani::islem(function () use ($id, $kullaniciId, $girdi, &$etkilenen): bool {
            $pdo = Veritabani::baglan();
            $s = $pdo->prepare('SELECT * FROM notlar WHERE id = ? AND kullanici_id = ? FOR UPDATE');
            $s->execute([$id, $kullaniciId]);
            $mevcut = $s->fetch();
            if ($mevcut === false) {
                return false;
            }
            if ($mevcut['silindi_at'] !== null) {
                throw new DogrulamaHatasi('Çöpteki görev taşınamaz. Önce geri alın.', [], 409);
            }
            if (!array_key_exists('bolum_id', $girdi)) {
                throw new DogrulamaHatasi('Hedef bölümü seçin.', ['bolum_id' => 'Hedef bölümü seçin.']);
            }
            $sira = $girdi['sira'] ?? null;
            if ($sira !== null && (!is_int($sira) || $sira < 0)) {
                throw new DogrulamaHatasi('Sıra 0 ya da daha büyük bir tam sayı olmalı.', ['sira' => 'Geçersiz sıra.']);
            }
            // Başkasının (ya da olmayan) liste/bölümüne taşıma 404 verir; kendi listesiyle uyuşmayan bölüm 422
            $bolumListesi = is_int($girdi['bolum_id']) ? Liste::bolumunListesi($kullaniciId, $girdi['bolum_id']) : 0;
            $istenenListe = $girdi['liste_id'] ?? null;
            if ($bolumListesi === 0 || ($istenenListe !== null && (!is_int($istenenListe) || !Liste::kullanicininMi($istenenListe, $kullaniciId)))) {
                throw new DogrulamaHatasi('Liste ya da bölüm bulunamadı.', [], 404);
            }
            [$listeId, $bolumId] = self::yeriBelirle($kullaniciId, $istenenListe, $girdi['bolum_id'], null);
            if ($listeId !== (int) $mevcut['liste_id']) {
                self::listeDoluysaReddet($kullaniciId, $listeId);
            }

            if ($mevcut['tamamlandi_at'] !== null) {
                $konumlar = [[$id, self::sonSira($bolumId)]];
            } else {
                $d = $pdo->prepare(
                    'SELECT id FROM notlar WHERE bolum_id = ? AND id <> ? AND silindi_at IS NULL AND tamamlandi_at IS NULL
                     ORDER BY sira, id FOR UPDATE'
                );
                $d->execute([$bolumId, $id]);
                $idler = array_map('intval', $d->fetchAll(PDO::FETCH_COLUMN));
                array_splice($idler, $sira === null ? count($idler) : min($sira, count($idler)), 0, [$id]);
                $konumlar = [];
                foreach ($idler as $i => $notId) {
                    $konumlar[] = [$notId, $i + 1];
                }
            }
            $g = $pdo->prepare('UPDATE notlar SET sira = ? WHERE id = ? AND kullanici_id = ?');
            foreach ($konumlar as [$notId, $yeniSira]) {
                $g->execute([$yeniSira, $notId, $kullaniciId]);
            }
            $pdo->prepare('UPDATE notlar SET liste_id = ?, bolum_id = ? WHERE id = ? AND kullanici_id = ?')
                ->execute([$listeId, $bolumId, $id, $kullaniciId]);
            $etkilenen = [['bolum_id' => $bolumId, 'notlar' => array_map(fn(array $k) => ['id' => $k[0], 'sira' => $k[1]], $konumlar)]];
            return true;
        });
        if (!$var) {
            return null;
        }
        $nesne = self::nesne($id, $kullaniciId, $tz);
        $nesne['etkilenen'] = $etkilenen;
        return $nesne;
    }

    /**
     * Çöpteki notu kalıcı siler: eklentileri (CASCADE) ve yüklenen dosyaları (satır + depo dosyası) gider.
     * Çöpte olmayan not silinmez (409). Not kullanıcının değilse false.
     */
    public static function kaliciSil(int $id, int $kullaniciId): bool
    {
        $dosyalar = Veritabani::islem(function () use ($id, $kullaniciId): ?array {
            $pdo = Veritabani::baglan();
            $s = $pdo->prepare('SELECT silindi_at FROM notlar WHERE id = ? AND kullanici_id = ? FOR UPDATE');
            $s->execute([$id, $kullaniciId]);
            $not = $s->fetch();
            if ($not === false) {
                return null;
            }
            if ($not['silindi_at'] === null) {
                throw new DogrulamaHatasi('Yalnızca çöpteki görev kalıcı olarak silinebilir.', [], 409);
            }
            $e = $pdo->prepare('SELECT id FROM not_eklentileri WHERE not_id = ? AND kullanici_id = ?');
            $e->execute([$id, $kullaniciId]);
            // Yükleme satırları eklenti silinmeden ÖNCE gider (eklenti silinince bağ NULL olur, dosya sahipsiz kalırdı)
            $adlar = Yukleme::eklentilerinSatirlariniSil(array_map('intval', $e->fetchAll(PDO::FETCH_COLUMN)));
            $pdo->prepare('DELETE FROM notlar WHERE id = ? AND kullanici_id = ?')->execute([$id, $kullaniciId]);
            return $adlar;
        });
        if ($dosyalar === null) {
            return false;
        }
        Yukleme::dosyalariSil($dosyalar); // transaction bittikten sonra: geri alınırsa dosya yerinde kalır
        return true;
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

    /** Listeye (açık + tamamlanmış + çöp) $eklenecek not daha LISTE_SINIRI'nı aşırıyorsa 422 verir; sayfa o kadarını yükleyebilir. */
    public static function listeDoluysaReddet(int $kullaniciId, int $listeId, int $eklenecek = 1): void
    {
        $s = Veritabani::baglan()->prepare('SELECT COUNT(*) FROM notlar WHERE kullanici_id = ? AND liste_id = ?');
        $s->execute([$kullaniciId, $listeId]);
        if ((int) $s->fetchColumn() + $eklenecek > self::LISTE_SINIRI) {
            $m = 'Bu liste dolu (en çok ' . self::LISTE_SINIRI . ' görev).';
            throw new DogrulamaHatasi($m, ['liste_id' => $m], 422);
        }
    }

    public static function sonSira(int $bolumId): int
    {
        $s = Veritabani::baglan()->prepare('SELECT COALESCE(MAX(sira), 0) + 1 FROM notlar WHERE bolum_id = ?');
        $s->execute([$bolumId]);
        return (int) $s->fetchColumn();
    }

    /** Önem derecesi: 0 yok, 1 düşük, 2 orta, 3 yüksek; başka her şey 422. */
    private static function onemDerecesi(mixed $d): int
    {
        $d ??= 0; // null = önem yok
        if (is_string($d) && preg_match('/^[0-3]$/', $d) === 1) {
            $d = (int) $d;
        }
        if (!is_int($d) || $d < 0 || $d > 3) {
            throw new DogrulamaHatasi('Önem 0 ile 3 arasında bir sayı olmalı.', ['onem' => 'Önem 0 ile 3 arasında olmalı.']);
        }
        return $d;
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
