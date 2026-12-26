<?php
// Tekrar: son tarih varsa görevin kopyaları baştan oluşturulur (takvim, hatırlatıcı ve çakışma ek kod istemesin).
// Son tarih yoksa (seriler.surekli) tek açık görev vardır; tamamlanınca ya da çöpe atılınca sıradaki() yenisini oluşturur.
// Kopyalar notlar.seri_id ile bağlıdır (ilk görevin id'si; yabancı anahtar değildir: ilk görev kalıcı silinse de bağ sürer).
// Kural seriler'dedir (sıklık, başlangıç); günler başlangıç + k × adımdır, ay sonu bu yüzden kaymaz (31 Oca, 28 Şub, 31 Mar).
// Kopyalar bağımsızdır: birini düzenlemek ötekileri değiştirmez. Her sorgu kullanici_id ile süzülür.

class Tekrar
{
    public const EN_COK = 52;   // serideki açık görev; ilk görev dahil
    private const ADIM_GUN = ['gun' => 1, 'hafta' => 7, 'iki_hafta' => 14, 'ay' => null];   // seriler.siklik => gün (ay: takvim ayı)

    /**
     * Görevi $sonGun'e ('Y-m-d', dahil) kadar kopyalar; oluşan kopya sayısını verir.
     * $sonGun null: süresiz tekrar başlar, kopya oluşmaz (0). Süresiz tekrarı olan görevde eski tekrar biter, plan bu görevin gününden yeniden kurulur.
     * $siklik verilirse yeni seri başlar; null ise görevin serisi uzatılır: yalnızca son görevden sonraki günler, bu görevin bugünkü hâlinden. Hepsi tek işlemdedir: biri olmazsa hiçbiri olmaz.
     * $ilkiDenetle: görevin kendi çakışması da listeye girer (görev bu istekte oluşturuluyorsa; tek pencerede sorulsun).
     * Kopyalanmayan: dosya eklentileri, tamamlanma. Yerel saat korunur (yaz saati geçişinde ders saati kaymaz).
     * @throws DogrulamaHatasi görev yok 404, çöpte 409, zaman yok / sıklık, tarih ya da kota uygun değil / zaten tekrarlanıyor / uzatılacak seri yok 422
     * @throws CakismaHatasi bütün kopyaların çakışmaları birlikte
     */
    public static function olustur(int $notId, int $kullaniciId, string $tz, ?string $siklik, ?string $sonGun, bool $ilkiDenetle = false): int
    {
        return Veritabani::islem(function () use ($notId, $kullaniciId, $tz, $siklik, $sonGun, $ilkiDenetle): int {
            $pdo = Veritabani::baglan();
            Kota::kilitle($kullaniciId);
            $s = $pdo->prepare('SELECT * FROM notlar WHERE id = ? AND kullanici_id = ? FOR UPDATE');
            $s->execute([$notId, $kullaniciId]);
            $not = $s->fetch();
            if ($not === false) {
                throw new DogrulamaHatasi('Görev bulunamadı.', [], 404);
            }
            if ($not['silindi_at'] !== null) {
                throw new DogrulamaHatasi('Çöpteki görev düzenlenemez.', [], 409);
            }
            $seri = self::bilgi($not, $tz);
            $uzat = $siklik === null;
            $surekli = $seri['surekli'] ?? false;
            if ($uzat !== (($seri['toplam'] ?? 1) > 1 && !$surekli)) {
                throw new DogrulamaHatasi($uzat ? 'Bu görev tekrarlanmıyor.' : 'Bu görev zaten tekrarlanıyor.');
            }
            if (!$uzat && !array_key_exists($siklik, self::ADIM_GUN)) {
                throw new DogrulamaHatasi('Tekrar sıklığını seçin.', ['siklik' => 'Geçersiz sıklık.']);
            }
            if ($sonGun === null && $uzat) {
                self::reddet('Son tarihi seçin.');
            }
            if ($sonGun === null && $not['tamamlandi_at'] !== null) {
                throw new DogrulamaHatasi('Tamamlanmış görev süresiz tekrarlanamaz. Önce yeniden açın.');
            }
            $zaman = self::zaman($notId, $kullaniciId);
            $ilk = EklentiBicim::deger('tarih', $zaman, $tz);
            if (!$uzat) {
                $seri = ['siklik' => $siklik, 'baslangic' => $ilk['tarih'], 'son' => $ilk['tarih'], 'acik' => 1];
            }
            $gunler = [];
            for ($k = 0; $sonGun !== null && count($gunler) + $seri['acik'] <= self::EN_COK; $k++) {   // sınırın bir fazlasına kadar: aşıldığı anlaşılsın
                $g = self::gun($seri['baslangic'], $seri['siklik'], $k);
                if ($g <= $seri['son']) {
                    continue;
                }
                if ($g > $sonGun) {
                    break;
                }
                $gunler[] = $g;
            }
            if ($sonGun !== null && $gunler === [] && $seri['acik'] <= self::EN_COK) {
                self::reddet('Son tarih, sıradaki tekrardan (' . date('d.m.Y', strtotime($g)) . ') önce olamaz.');
            }
            if (count($gunler) + $seri['acik'] > self::EN_COK) {
                self::reddet('Bir tekrarda en çok ' . self::EN_COK . ' açık görev olabilir. Daha yakın bir son tarih seçin.');
            }
            $adet = count($gunler);
            $zamanlar = self::zamanlar($zaman, $gunler, $tz);
            self::kotaDenetle($not, $adet);

            if (!NotEklentisi::$cakismaOnayli) {
                $cakismalar = [];
                foreach ([...($ilkiDenetle ? [$zaman] : []), ...$zamanlar] as $z) {
                    $cakismalar += array_column(NotEklentisi::cakismalar($kullaniciId, $notId, $z, $tz), null, 'id');   // aynı görev bir kez yazılır
                }
                if ($cakismalar) {
                    throw new CakismaHatasi(array_slice(array_values($cakismalar), 0, 5), count($cakismalar));
                }
            }

            if ($surekli) {
                self::durdur($not);
            }
            $seriId = $uzat ? (int) $not['seri_id'] : $notId;
            if (!$uzat) {
                $pdo->prepare('UPDATE notlar SET seri_id = id, seri_gun = ? WHERE id = ? AND kullanici_id = ?')->execute([$ilk['tarih'], $notId, $kullaniciId]);
            }
            // Satır zaten varsa: ya uzatmadır (değerler aynı) ya da kopyaları silinmiş eski seri yeni kuralla baştan başlıyordur
            $pdo->prepare('INSERT INTO seriler (id, kullanici_id, siklik, baslangic, surekli) VALUES (?, ?, ?, ?, ?)
                           ON DUPLICATE KEY UPDATE siklik = VALUES(siklik), baslangic = VALUES(baslangic), surekli = VALUES(surekli)')
                ->execute([$seriId, $kullaniciId, $seri['siklik'], $seri['baslangic'], (int) ($sonGun === null)]);
            self::kopyala($not, $zaman, $zamanlar, $seriId, Not::sonSira((int) $not['bolum_id']), $tz);
            return $adet;
        });
    }

    /**
     * Süresiz tekrarda sıradaki görevi, bu görevin şimdiki hâlinden oluşturur; çakışma sorulmaz (cron'da soracak kimse yok).
     * Çağıran transaction içindedir ve kullanıcıyı kilitlemiştir. Çağıranlar: tamamlama (Not::guncelle, cron) ve yalnizBunuCopeAt.
     * Oluşamazsa (kota, zamanı kaldırılmış görev) çağıranın işi yine geçerlidir: hata atılmaz, nedeni döner.
     * @return array [] sıradaki gerekmiyor (süresiz değil ya da ilerisi zaten var) | ['olusan' => not nesnesi] | ['olusmadi' => neden]
     */
    public static function siradaki(int $notId, int $kullaniciId, string $tz): array
    {
        $not = Not::bul($notId, $kullaniciId);
        $gun = self::bilgi($not, $tz)['siradaki'] ?? null;
        if ($gun === null) {
            return [];
        }
        try {
            // shortcut: yaz saatinin atlanan saatine denk gelen gün oluşmaz ve tekrar orada durur; İstanbul dışı kullanıcı olursa sonraki güne geç
            $id = Veritabani::islem(function () use ($not, $gun, $tz): int {
                $zaman = self::zaman((int) $not['id'], (int) $not['kullanici_id']);
                self::kotaDenetle($not, 1);
                return self::kopyala($not, $zaman, self::zamanlar($zaman, [$gun], $tz), (int) $not['seri_id'], (int) $not['sira'], $tz);   // biten görevin yerine geçer
            });
        } catch (DogrulamaHatasi $h) {
            return ['olusmadi' => $h->getMessage()];
        }
        return ['olusan' => Not::nesne($id, $kullaniciId, $tz)];
    }

    /**
     * Süresiz tekrarı bitirir; görev(ler) tekrarsız görev olarak kalır. Görev kullanıcının değilse false.
     * @throws DogrulamaHatasi süresiz tekrarı yok 422
     */
    public static function bitir(int $notId, int $kullaniciId): bool
    {
        return Veritabani::islem(function () use ($notId, $kullaniciId): bool {
            Kota::kilitle($kullaniciId);
            $not = Not::bul($notId, $kullaniciId);
            if ($not !== null && !self::durdur($not)) {
                throw new DogrulamaHatasi('Bu görevin süresiz tekrarı yok.');
            }
            return $not !== null;
        });
    }

    /** Görevin serisi süresizse kuralı siler ve bütün görevlerini tekrarsız yapar (tamamlananlar bağlı kalsa son tarihli seri sanılır, uzatılabilirdi); durdurduysa true. */
    private static function durdur(array $not): bool
    {
        $pdo = Veritabani::baglan();
        $s = $pdo->prepare('DELETE FROM seriler WHERE id = ? AND kullanici_id = ? AND surekli = 1');
        $s->execute([$not['seri_id'], $not['kullanici_id']]);
        if ($s->rowCount() === 0) {
            return false;
        }
        $pdo->prepare('UPDATE notlar SET seri_id = NULL, seri_gun = NULL WHERE seri_id = ? AND kullanici_id = ?')
            ->execute([$not['seri_id'], $not['kullanici_id']]);
        return true;
    }

    private static function zaman(int $notId, int $kullaniciId): array
    {
        $s = Veritabani::baglan()->prepare('SELECT tur_id, deger_tarih, deger_bitis, saat_var, guvence, sira FROM not_eklentileri WHERE not_id = ? AND kullanici_id = ? AND ana_tarih = 1');
        $s->execute([$notId, $kullaniciId]);
        return $s->fetch() ?: throw new DogrulamaHatasi('Tekrar için önce göreve zaman ekleyin.');
    }

    /** Zamanın verilen günlere taşınmış sütunları; yerel saat ve süre korunur. @return array<string, array> gün => sütunlar */
    private static function zamanlar(array $zaman, array $gunler, string $tz): array
    {
        $ilk = EklentiBicim::deger('tarih', $zaman, $tz);
        $sure = $ilk['bitis_tarih'] === null ? null : (new DateTimeImmutable($ilk['tarih']))->diff(new DateTimeImmutable($ilk['bitis_tarih']))->days;
        $sonuc = [];
        foreach ($gunler as $g) {
            $d = ['tarih' => $g, 'bitis_tarih' => $sure === null ? null : self::gun($g, 'gun', $sure)] + $ilk;
            $sonuc[$g] = EklentiBicim::sutunlar('tarih', [], $d, $tz);
        }
        return $sonuc;
    }

    /** Görevin $adet kopyası sığmıyorsa DogrulamaHatasi. */
    private static function kotaDenetle(array $not, int $adet): void
    {
        $kullaniciId = (int) $not['kullanici_id'];
        Kota::notDenetle($kullaniciId, $adet);
        Not::listeDoluysaReddet($kullaniciId, (int) $not['liste_id'], $adet);
        $s = Veritabani::baglan()->prepare('SELECT COALESCE(SUM(LENGTH(deger_metin)), 0) FROM not_eklentileri WHERE not_id = ? AND kullanici_id = ?');
        $s->execute([$not['id'], $kullaniciId]);
        Kota::metinDenetle($kullaniciId, $adet * (int) $s->fetchColumn());
    }

    /** Görevi $zamanlar'daki (zamanlar()) her gün için kopyalar; son kopyanın id'sini verir (kopya yoksa 0). */
    private static function kopyala(array $not, array $zaman, array $zamanlar, int $seriId, int $sira, string $tz): int
    {
        $pdo = Veritabani::baglan();
        $notId = (int) $not['id'];
        $kullaniciId = (int) $not['kullanici_id'];
        $id = 0;
        $kopya = $pdo->prepare('INSERT INTO notlar (kullanici_id, baslik, liste_id, bolum_id, onem, sira, seri_id, seri_gun) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $zamanEkle = $pdo->prepare('INSERT INTO not_eklentileri (kullanici_id, not_id, tur_id, deger_tarih, deger_bitis, saat_var, guvence, ana_tarih, sira) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)');
        $eklentiler = $pdo->prepare(
            "INSERT INTO not_eklentileri (kullanici_id, not_id, tur_id, deger_metin, deger_sayi, sira)
             SELECT e.kullanici_id, ?, e.tur_id, e.deger_metin, e.deger_sayi, e.sira FROM not_eklentileri e
             JOIN eklenti_turleri t ON t.id = e.tur_id WHERE e.not_id = ? AND e.kullanici_id = ? AND t.tip NOT IN ('tarih', 'dosya')"
        );
        $etiketler = $pdo->prepare('INSERT INTO not_etiketleri (not_id, etiket_id) SELECT ?, etiket_id FROM not_etiketleri WHERE not_id = ?');
        // gonderildi = 1 eklenir; yenile() geleceğe düşen tetikleri açar (Hatirlatici::kaydet ile aynı yol)
        $hatirlaticilar = $pdo->prepare('INSERT INTO hatirlaticilar (kullanici_id, not_id, once_dakika, gonderildi) SELECT kullanici_id, ?, once_dakika, 1 FROM hatirlaticilar WHERE not_id = ? AND kullanici_id = ?');
        foreach ($zamanlar as $gun => $z) {
            $kopya->execute([$kullaniciId, $not['baslik'], $not['liste_id'], $not['bolum_id'], $not['onem'], $sira++, $seriId, $gun]);
            $id = (int) $pdo->lastInsertId();
            $zamanEkle->execute([$kullaniciId, $id, $zaman['tur_id'], $z['deger_tarih'], $z['deger_bitis'], $z['saat_var'], $z['guvence'], $zaman['sira']]);
            $eklentiler->execute([$id, $notId, $kullaniciId]);
            $etiketler->execute([$id, $notId]);
            $hatirlaticilar->execute([$id, $notId, $kullaniciId]);
            Hatirlatici::yenile($id, $kullaniciId, $tz);
        }
        return $id;
    }

    /**
     * Görevin tekrar bilgisi; seride değilse null.
     * @param array $not notlar satırı
     * @return array{siklik:string, baslangic:string, surekli:bool, son:string, toplam:int, acik:int, sonraki:int, siradaki:?string}|null
     *   son: planın ulaştığı en ileri yerel gün; toplam: çöpte olmayanlar (bu dahil); acik: tamamlanmamışlar; sonraki: sonrakileriCopeAt'ın atacağı görev sayısı
     *   siradaki: süresiz tekrarda bu görev bitince oluşacak görevin günü; süresiz değilse ya da planda daha ileri açık görev varsa null
     */
    public static function bilgi(array $not, string $tz): ?array
    {
        if ($not['seri_id'] === null) {
            return null;
        }
        $pdo = Veritabani::baglan();
        $s = $pdo->prepare('SELECT n.id, n.tamamlandi_at, n.seri_gun, e.deger_tarih, e.deger_bitis, e.saat_var FROM notlar n
                            LEFT JOIN not_eklentileri e ON e.not_id = n.id AND e.ana_tarih = 1
                            WHERE n.kullanici_id = ? AND n.seri_id = ? AND n.silindi_at IS NULL');
        $s->execute([$not['kullanici_id'], $not['seri_id']]);
        $uyeler = $s->fetchAll();
        $sonraya = $not['seri_gun'];   // sıradaki gün bundan sonra: görevin planı ve şimdiki gününün geç olanı
        $ileride = false;
        foreach ($uyeler as $u) {
            if ((int) $u['id'] === (int) $not['id']) {
                $sonraya = max($sonraya, $u['deger_tarih'] === null ? null : EklentiBicim::deger('tarih', $u, $tz)['tarih']);
            }
            $ileride = $ileride || ($u['tamamlandi_at'] === null && $u['seri_gun'] > $not['seri_gun']);
        }
        // Plandaki gün sayılır: başka güne alınmış görev planı kaydırmaz. Göç 015 öncesi görevin planı bilinmez, şimdiki günü alınır
        $gunler = array_filter(array_map(fn(array $u) => $u['seri_gun']
            ?? ($u['deger_tarih'] === null ? null : EklentiBicim::deger('tarih', $u, $tz)['tarih']), $uyeler)) ?: [gmdate('Y-m-d')];
        $s = $pdo->prepare('SELECT siklik, baslangic, surekli FROM seriler WHERE id = ? AND kullanici_id = ?');
        $s->execute([$not['seri_id'], $not['kullanici_id']]);
        $kural = $s->fetch();
        if ($kural === false) {   // göç 015 öncesi seri: haftalık; başka güne alınmış tek tük görev değil, en sık geçen hafta günü belirler
            $haftaGunu = fn(string $g) => date('N', strtotime($g));
            $sayilar = array_count_values(array_map($haftaGunu, $gunler));
            $kural = ['siklik' => 'hafta', 'baslangic' => min(array_filter($gunler, fn(string $g) => $sayilar[$haftaGunu($g)] === max($sayilar))), 'surekli' => 0];
        }
        $kural['surekli'] = (int) $kural['surekli'] === 1;
        $siradaki = null;
        if ($kural['surekli'] && !$ileride) {
            $sonraya = max($sonraya, max($gunler));
            $bugun = (new DateTimeImmutable('now', new DateTimeZone($tz)))->format('Y-m-d');
            for ($k = 0; $siradaki === null; $k++) {   // kaçırılan günler birikmez: plandaki ilk geçmemiş gün
                $g = self::gun($kural['baslangic'], $kural['siklik'], $k);
                $siradaki = $g > $sonraya && $g >= $bugun ? $g : null;
            }
        }
        return $kural + [
            'son' => max($gunler),
            'toplam' => count($uyeler),
            'acik' => count(array_filter($uyeler, fn(array $u) => $u['tamamlandi_at'] === null)),
            'sonraki' => count(self::sonrakiler($not)),
            'siradaki' => $siradaki,
        ];
    }

    /** Serinin $k. günü ('Y-m-d'). Ayda o gün yoksa ayın son günü. */
    private static function gun(string $baslangic, string $siklik, int $k): string
    {
        $b = new DateTimeImmutable($baslangic, new DateTimeZone('UTC'));
        if (self::ADIM_GUN[$siklik] !== null) {
            return $b->modify('+' . $k * self::ADIM_GUN[$siklik] . ' days')->format('Y-m-d');
        }
        $ay = $b->modify('first day of this month')->modify("+$k months");
        return $ay->format('Y-m-') . sprintf('%02d', min((int) $b->format('j'), (int) $ay->format('t')));
    }

    /** Görevi çöpe atar; açık görevse ve tekrarı süresizse sıradaki oluşur (siradaki()). Görev kullanıcının değilse null. */
    public static function yalnizBunuCopeAt(int $notId, int $kullaniciId, string $tz): ?array
    {
        return Veritabani::islem(function () use ($notId, $kullaniciId, $tz): ?array {
            Kota::kilitle($kullaniciId);
            $not = Not::bul($notId, $kullaniciId);
            if ($not === null) {
                return null;
            }
            $ek = $not['tamamlandi_at'] === null && $not['silindi_at'] === null ? self::siradaki($notId, $kullaniciId, $tz) : [];
            Not::copeAt($notId, $kullaniciId);
            return $ek;
        });
    }

    /** Görevi ve serideki daha ileri tarihli açık görevleri çöpe atar, süresiz tekrarı bitirir; atılan sayısını verir. Görev kullanıcının değilse null. */
    public static function sonrakileriCopeAt(int $notId, int $kullaniciId): ?int
    {
        return Veritabani::islem(function () use ($notId, $kullaniciId): ?int {
            Kota::kilitle($kullaniciId);
            $not = Not::bul($notId, $kullaniciId);
            if ($not === null) {
                return null;
            }
            $idler = [$notId, ...self::sonrakiler($not)];
            self::durdur($not);
            foreach ($idler as $id) {
                Not::copeAt($id, $kullaniciId);
            }
            return count($idler);
        });
    }

    /** Aynı serinin, tarihi bu görevden sonra olan, tamamlanmamış ve çöpte olmayan görevleri. Zamanı kaldırılmış görev hiçbir yere sıralanamaz. */
    private static function sonrakiler(array $not): array
    {
        $s = Veritabani::baglan()->prepare(
            'SELECT n.id FROM not_eklentileri bu
             JOIN notlar n ON n.kullanici_id = bu.kullanici_id AND n.seri_id = ? AND n.id <> bu.not_id
             JOIN not_eklentileri e ON e.not_id = n.id AND e.ana_tarih = 1
             WHERE bu.not_id = ? AND bu.kullanici_id = ? AND bu.ana_tarih = 1 AND e.deger_tarih > bu.deger_tarih
               AND n.tamamlandi_at IS NULL AND n.silindi_at IS NULL'
        );
        $s->execute([$not['seri_id'], $not['id'], $not['kullanici_id']]);
        return array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN));
    }

    private static function reddet(string $m): never
    {
        throw new DogrulamaHatasi($m, ['son_tarih' => $m]);
    }
}
