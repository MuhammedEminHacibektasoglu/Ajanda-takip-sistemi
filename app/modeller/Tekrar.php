<?php
// Tekrar: görevin kopyaları son tarihe kadar baştan oluşturulur (takvim, hatırlatıcı ve çakışma ek kod istemesin).
// Kopyalar notlar.seri_id ile bağlıdır (ilk görevin id'si; yabancı anahtar değildir: ilk görev kalıcı silinse de bağ sürer).
// Kural seriler'dedir (sıklık, başlangıç); günler başlangıç + k × adımdır, ay sonu bu yüzden kaymaz (31 Oca, 28 Şub, 31 Mar).
// Kopyalar bağımsızdır: birini düzenlemek ötekileri değiştirmez. Her sorgu kullanici_id ile süzülür.

class Tekrar
{
    public const EN_COK = 52;   // serideki açık görev; ilk görev dahil
    private const ADIM_GUN = ['gun' => 1, 'hafta' => 7, 'iki_hafta' => 14, 'ay' => null];   // seriler.siklik => gün (ay: takvim ayı)

    /**
     * Görevi $sonGun'e ('Y-m-d', dahil) kadar kopyalar; oluşan kopya sayısını verir.
     * $siklik verilirse yeni seri başlar; null ise görevin serisi uzatılır: yalnızca son görevden sonraki günler, bu görevin bugünkü hâlinden. Hepsi tek işlemdedir: biri olmazsa hiçbiri olmaz.
     * $ilkiDenetle: görevin kendi çakışması da listeye girer (görev bu istekte oluşturuluyorsa; tek pencerede sorulsun).
     * Kopyalanmayan: dosya eklentileri, tamamlanma. Yerel saat korunur (yaz saati geçişinde ders saati kaymaz).
     * @throws DogrulamaHatasi görev yok 404, çöpte 409, zaman yok / sıklık, tarih ya da kota uygun değil / zaten tekrarlanıyor / uzatılacak seri yok 422
     * @throws CakismaHatasi bütün kopyaların çakışmaları birlikte
     */
    public static function olustur(int $notId, int $kullaniciId, string $tz, ?string $siklik, string $sonGun, bool $ilkiDenetle = false): int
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
            if ($uzat !== (($seri['toplam'] ?? 1) > 1)) {
                throw new DogrulamaHatasi($uzat ? 'Bu görev tekrarlanmıyor.' : 'Bu görev zaten tekrarlanıyor.');
            }
            if (!$uzat && !array_key_exists($siklik, self::ADIM_GUN)) {
                throw new DogrulamaHatasi('Tekrar sıklığını seçin.', ['siklik' => 'Geçersiz sıklık.']);
            }
            $s = $pdo->prepare('SELECT tur_id, deger_tarih, deger_bitis, saat_var, guvence, sira FROM not_eklentileri WHERE not_id = ? AND kullanici_id = ? AND ana_tarih = 1');
            $s->execute([$notId, $kullaniciId]);
            $zaman = $s->fetch();
            if ($zaman === false) {
                throw new DogrulamaHatasi('Tekrar için önce göreve zaman ekleyin.');
            }

            $ilk = EklentiBicim::deger('tarih', $zaman, $tz);
            if (!$uzat) {
                $seri = ['siklik' => $siklik, 'baslangic' => $ilk['tarih'], 'son' => $ilk['tarih'], 'acik' => 1];
            }
            $gunler = [];
            for ($k = 0; count($gunler) + $seri['acik'] <= self::EN_COK; $k++) {   // sınırın bir fazlasına kadar: aşıldığı anlaşılsın
                $g = self::gun($seri['baslangic'], $seri['siklik'], $k);
                if ($g <= $seri['son']) {
                    continue;
                }
                if ($g > $sonGun) {
                    break;
                }
                $gunler[] = $g;
            }
            if ($gunler === [] && $seri['acik'] <= self::EN_COK) {
                self::reddet('Son tarih, sıradaki tekrardan (' . date('d.m.Y', strtotime($g)) . ') önce olamaz.');
            }
            if (count($gunler) + $seri['acik'] > self::EN_COK) {
                self::reddet('Bir tekrarda en çok ' . self::EN_COK . ' açık görev olabilir. Daha yakın bir son tarih seçin.');
            }
            $adet = count($gunler);
            $sure = $ilk['bitis_tarih'] === null ? null : (new DateTimeImmutable($ilk['tarih']))->diff(new DateTimeImmutable($ilk['bitis_tarih']))->days;
            $zamanlar = [];
            foreach ($gunler as $g) {
                $d = ['tarih' => $g, 'bitis_tarih' => $sure === null ? null : self::gun($g, 'gun', $sure)] + $ilk;
                $zamanlar[] = EklentiBicim::sutunlar('tarih', [], $d, $tz);
            }

            Kota::notDenetle($kullaniciId, $adet);
            Not::listeDoluysaReddet($kullaniciId, (int) $not['liste_id'], $adet);
            $s = $pdo->prepare('SELECT COALESCE(SUM(LENGTH(deger_metin)), 0) FROM not_eklentileri WHERE not_id = ? AND kullanici_id = ?');
            $s->execute([$notId, $kullaniciId]);
            Kota::metinDenetle($kullaniciId, $adet * (int) $s->fetchColumn());

            if (!NotEklentisi::$cakismaOnayli) {
                $cakismalar = [];
                foreach ([...($ilkiDenetle ? [$zaman] : []), ...$zamanlar] as $z) {
                    $cakismalar += array_column(NotEklentisi::cakismalar($kullaniciId, $notId, $z, $tz), null, 'id');   // aynı görev bir kez yazılır
                }
                if ($cakismalar) {
                    throw new CakismaHatasi(array_slice(array_values($cakismalar), 0, 5), count($cakismalar));
                }
            }

            $seriId = $uzat ? (int) $not['seri_id'] : $notId;
            if (!$uzat) {
                $pdo->prepare('UPDATE notlar SET seri_id = id, seri_gun = ? WHERE id = ? AND kullanici_id = ?')->execute([$ilk['tarih'], $notId, $kullaniciId]);
            }
            // Satır zaten varsa: ya uzatmadır (değerler aynı) ya da kopyaları silinmiş eski seri yeni kuralla baştan başlıyordur
            $pdo->prepare('INSERT INTO seriler (id, kullanici_id, siklik, baslangic) VALUES (?, ?, ?, ?)
                           ON DUPLICATE KEY UPDATE siklik = VALUES(siklik), baslangic = VALUES(baslangic)')
                ->execute([$seriId, $kullaniciId, $seri['siklik'], $seri['baslangic']]);
            $sira = Not::sonSira((int) $not['bolum_id']);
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
            foreach ($zamanlar as $i => $z) {
                $kopya->execute([$kullaniciId, $not['baslik'], $not['liste_id'], $not['bolum_id'], $not['onem'], $sira + $i, $seriId, $gunler[$i]]);
                $id = (int) $pdo->lastInsertId();
                $zamanEkle->execute([$kullaniciId, $id, $zaman['tur_id'], $z['deger_tarih'], $z['deger_bitis'], $z['saat_var'], $z['guvence'], $zaman['sira']]);
                $eklentiler->execute([$id, $notId, $kullaniciId]);
                $etiketler->execute([$id, $notId]);
                $hatirlaticilar->execute([$id, $notId, $kullaniciId]);
                Hatirlatici::yenile($id, $kullaniciId, $tz);
            }
            return $adet;
        });
    }

    /**
     * Görevin tekrar bilgisi; seride değilse null.
     * @param array $not notlar satırı
     * @return array{siklik:string, baslangic:string, son:string, toplam:int, acik:int, sonraki:int}|null
     *   son: planın ulaştığı en ileri yerel gün; toplam: çöpte olmayanlar (bu dahil); acik: tamamlanmamışlar; sonraki: sonrakileriCopeAt'ın atacağı görev sayısı
     */
    public static function bilgi(array $not, string $tz): ?array
    {
        if ($not['seri_id'] === null) {
            return null;
        }
        $pdo = Veritabani::baglan();
        $s = $pdo->prepare('SELECT n.tamamlandi_at, n.seri_gun, e.deger_tarih, e.deger_bitis, e.saat_var FROM notlar n
                            LEFT JOIN not_eklentileri e ON e.not_id = n.id AND e.ana_tarih = 1
                            WHERE n.kullanici_id = ? AND n.seri_id = ? AND n.silindi_at IS NULL');
        $s->execute([$not['kullanici_id'], $not['seri_id']]);
        $uyeler = $s->fetchAll();
        // Plandaki gün sayılır: başka güne alınmış görev planı kaydırmaz. Göç 015 öncesi görevin planı bilinmez, şimdiki günü alınır
        $gunler = array_filter(array_map(fn(array $u) => $u['seri_gun']
            ?? ($u['deger_tarih'] === null ? null : EklentiBicim::deger('tarih', $u, $tz)['tarih']), $uyeler)) ?: [gmdate('Y-m-d')];
        $s = $pdo->prepare('SELECT siklik, baslangic FROM seriler WHERE id = ? AND kullanici_id = ?');
        $s->execute([$not['seri_id'], $not['kullanici_id']]);
        $kural = $s->fetch();
        if ($kural === false) {   // göç 015 öncesi seri: haftalık; başka güne alınmış tek tük görev değil, en sık geçen hafta günü belirler
            $haftaGunu = fn(string $g) => date('N', strtotime($g));
            $sayilar = array_count_values(array_map($haftaGunu, $gunler));
            $kural = ['siklik' => 'hafta', 'baslangic' => min(array_filter($gunler, fn(string $g) => $sayilar[$haftaGunu($g)] === max($sayilar)))];
        }
        return $kural + [
            'son' => max($gunler),
            'toplam' => count($uyeler),
            'acik' => count(array_filter($uyeler, fn(array $u) => $u['tamamlandi_at'] === null)),
            'sonraki' => count(self::sonrakiler($not)),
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

    /** Görevi ve serideki daha ileri tarihli açık görevleri çöpe atar; atılan sayısını verir. Görev kullanıcının değilse null. */
    public static function sonrakileriCopeAt(int $notId, int $kullaniciId): ?int
    {
        return Veritabani::islem(function () use ($notId, $kullaniciId): ?int {
            Kota::kilitle($kullaniciId);
            $not = Not::bul($notId, $kullaniciId);
            if ($not === null) {
                return null;
            }
            $idler = [$notId, ...self::sonrakiler($not)];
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
