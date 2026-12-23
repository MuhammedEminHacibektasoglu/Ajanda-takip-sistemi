<?php
// Haftalık tekrar: görevin kopyaları baştan, birer hafta arayla oluşturulur (takvim, hatırlatıcı ve çakışma ek kod istemesin).
// Kopyalar notlar.seri_id ile bağlıdır (ilk görevin id'si; yabancı anahtar değildir: ilk görev kalıcı silinse de bağ sürer).
// Kopyalar bağımsızdır: birini düzenlemek ötekileri değiştirmez. Her sorgu kullanici_id ile süzülür.

class Tekrar
{
    public const EN_COK = 52;   // ilk görev dahil

    /**
     * Görevi $sonGun'e ('Y-m-d', dahil) kadar her hafta kopyalar; oluşan kopya sayısını verir. Hepsi tek işlemdedir: biri olmazsa hiçbiri olmaz.
     * Kopyalanmayan: dosya eklentileri, tamamlanma. Yerel saat korunur (yaz saati geçişinde ders saati kaymaz).
     * @throws DogrulamaHatasi görev yok 404, çöpte 409, zaman yok / tarih ya da kota uygun değil / zaten tekrarlanıyor 422
     * @throws CakismaHatasi bütün kopyaların çakışmaları birlikte
     */
    public static function olustur(int $notId, int $kullaniciId, string $tz, string $sonGun): int
    {
        return Veritabani::islem(function () use ($notId, $kullaniciId, $tz, $sonGun): int {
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
            if ((self::bilgi($not)['toplam'] ?? 1) > 1) {
                throw new DogrulamaHatasi('Bu görev zaten haftalık tekrarlanıyor.');
            }
            $s = $pdo->prepare('SELECT tur_id, deger_tarih, deger_bitis, saat_var, guvence, sira FROM not_eklentileri WHERE not_id = ? AND kullanici_id = ? AND ana_tarih = 1');
            $s->execute([$notId, $kullaniciId]);
            $zaman = $s->fetch();
            if ($zaman === false) {
                throw new DogrulamaHatasi('Tekrar için önce göreve zaman ekleyin.');
            }

            $ilk = EklentiBicim::deger('tarih', $zaman, $tz);
            $gun = fn(string $g, int $hafta) => (new DateTimeImmutable($g, new DateTimeZone('UTC')))->modify("+$hafta weeks")->format('Y-m-d');
            $adet = 0;
            while ($adet < self::EN_COK && $gun($ilk['tarih'], $adet + 1) <= $sonGun) {
                $adet++;
            }
            if ($adet === 0) {
                self::reddet('Son tarih, görevin gününden en az bir hafta sonra olmalı.');
            }
            if ($adet >= self::EN_COK) {
                self::reddet('Tekrar en çok ' . self::EN_COK . ' görev olabilir. Daha yakın bir son tarih seçin.');
            }
            $zamanlar = [];
            for ($i = 1; $i <= $adet; $i++) {
                $d = $ilk;
                $d['tarih'] = $gun($ilk['tarih'], $i);
                $d['bitis_tarih'] = $ilk['bitis_tarih'] === null ? null : $gun($ilk['bitis_tarih'], $i);
                $zamanlar[] = EklentiBicim::sutunlar('tarih', [], $d, $tz);
            }

            Kota::notDenetle($kullaniciId, $adet);
            Not::listeDoluysaReddet($kullaniciId, (int) $not['liste_id'], $adet);
            $s = $pdo->prepare('SELECT COALESCE(SUM(LENGTH(deger_metin)), 0) FROM not_eklentileri WHERE not_id = ? AND kullanici_id = ?');
            $s->execute([$notId, $kullaniciId]);
            Kota::metinDenetle($kullaniciId, $adet * (int) $s->fetchColumn());

            if (!NotEklentisi::$cakismaOnayli) {
                $cakismalar = [];
                foreach ($zamanlar as $z) {
                    $cakismalar += array_column(NotEklentisi::cakismalar($kullaniciId, $notId, $z, $tz), null, 'id');   // aynı görev bir kez yazılır
                }
                if ($cakismalar) {
                    throw new CakismaHatasi(array_slice(array_values($cakismalar), 0, 5), count($cakismalar));
                }
            }

            $pdo->prepare('UPDATE notlar SET seri_id = id WHERE id = ? AND kullanici_id = ?')->execute([$notId, $kullaniciId]);
            $sira = Not::sonSira((int) $not['bolum_id']);
            $kopya = $pdo->prepare('INSERT INTO notlar (kullanici_id, baslik, liste_id, bolum_id, onem, sira, seri_id) VALUES (?, ?, ?, ?, ?, ?, ?)');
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
                $kopya->execute([$kullaniciId, $not['baslik'], $not['liste_id'], $not['bolum_id'], $not['onem'], $sira + $i, $notId]);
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
     * @return array{toplam:int, sonraki:int}|null toplam: çöpte olmayanlar (bu dahil); sonraki: sonrakileriCopeAt'ın atacağı görev sayısı
     */
    public static function bilgi(array $not): ?array
    {
        if ($not['seri_id'] === null) {
            return null;
        }
        $s = Veritabani::baglan()->prepare('SELECT COUNT(*) FROM notlar WHERE kullanici_id = ? AND seri_id = ? AND silindi_at IS NULL');
        $s->execute([$not['kullanici_id'], $not['seri_id']]);
        return ['toplam' => (int) $s->fetchColumn(), 'sonraki' => count(self::sonrakiler($not))];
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
