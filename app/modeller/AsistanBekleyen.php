<?php
// Periyodik soruların bekleyen kayıtları (asistan_bekleyenler). Cron zamanı gelen etkin şablon için bir kayıt ekler;
// kullanıcı Gelen Kutusu'ndan cevaplar (AsistanNotu::olustur), "Bugün atla" der (atla) ya da yenisi gelince eskisi "kaçırıldı" olur.
// Kural: bir şablonun en çok bir "bekliyor" kaydı vardır, kaçırılan periyotlar birikmez.

class AsistanBekleyen
{
    /** Kullanıcının cevap bekleyen soruları, en yeni üstte. Öğe: {id, sablon_id, ad, zaman_metni, olusturma (UTC ISO Z)}. */
    public static function liste(int $kullaniciId): array
    {
        $s = Veritabani::baglan()->prepare(
            "SELECT b.id, b.sablon_id, b.olusturma, a.ad, a.siklik, a.gun, a.saat
             FROM asistan_bekleyenler b JOIN asistan_sablonlari a ON a.id = b.sablon_id
             WHERE b.kullanici_id = ? AND b.durum = 'bekliyor' ORDER BY b.id DESC LIMIT 50"
        );
        $s->execute([$kullaniciId]);
        return array_map(fn(array $b) => [
            'id' => (int) $b['id'],
            'sablon_id' => (int) $b['sablon_id'],
            'ad' => $b['ad'],
            'zaman_metni' => $b['siklik'] === 'haftalik'
                ? AsistanSablonu::siklikMetni('haftalik', (int) $b['gun'], $b['saat'])
                : AsistanSablonu::siklikMetni('gunluk', null, $b['saat']),
            'olusturma' => str_replace(' ', 'T', $b['olusturma']) . 'Z',
        ], $s->fetchAll());
    }

    /** Ham kayıt (her durumda); kullanıcının değilse null. */
    public static function bul(int $id, int $kullaniciId): ?array
    {
        $s = Veritabani::baglan()->prepare('SELECT * FROM asistan_bekleyenler WHERE id = ? AND kullanici_id = ?');
        $s->execute([$id, $kullaniciId]);
        return $s->fetch() ?: null;
    }

    /** "Bugün atla": kayıt "atlandı" olur, bildirim okundu. Kayıt yoksa 404, artık beklemiyorsa 409. */
    public static function atla(int $id, int $kullaniciId): void
    {
        Veritabani::islem(function () use ($id, $kullaniciId): void {
            $s = Veritabani::baglan()->prepare('SELECT sablon_id, durum FROM asistan_bekleyenler WHERE id = ? AND kullanici_id = ? FOR UPDATE');
            $s->execute([$id, $kullaniciId]);
            $b = $s->fetch();
            if (!$b) {
                throw new DogrulamaHatasi('Soru bulunamadı.', [], 404);
            }
            if ($b['durum'] !== 'bekliyor') {
                throw new DogrulamaHatasi('Bu soru artık beklemiyor.', [], 409);
            }
            Veritabani::baglan()->prepare("UPDATE asistan_bekleyenler SET durum = 'atlandi' WHERE id = ?")->execute([$id]);
            Bildirim::sablonunSorulariniOkunduYap($kullaniciId, (int) $b['sablon_id']);
        });
    }

    /** Şablon kapanır ya da değişirken bekleyen soru "kaçırıldı" olur. Transaction içinde de çağrılabilir. */
    public static function sablonunBekleyenleriniKapat(int $sablonId, int $kullaniciId): void
    {
        Veritabani::baglan()->prepare("UPDATE asistan_bekleyenler SET durum = 'kacirildi' WHERE sablon_id = ? AND kullanici_id = ? AND durum = 'bekliyor'")
            ->execute([$sablonId, $kullaniciId]);
        Bildirim::sablonunSorulariniOkunduYap($kullaniciId, $sablonId);
    }

    /**
     * Cron adımı: zamanı gelmiş etkin periyodik şablonlar için bekleyen kayıt + bildirim ekler, sonraki_calisma'yı ilerletir.
     * Çift çalışma güvenli: şablon satırı kilitlenir ve sonraki_calisma yeniden okunur; ilerletilen şablon ikinci kez işlenmez.
     * Kaçırılan periyotlar birikmez: sonraki zaman "şimdiden sonrası"dır, eski bekleyen kayıt "kaçırıldı" olur.
     * @return array{olusan:int, kacirilan:int, hata:int}
     */
    public static function vadesiGelenleriIsle(DateTimeImmutable $simdi): array
    {
        $simdiUtc = $simdi->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $pdo = Veritabani::baglan();
        $s = $pdo->prepare(
            "SELECT a.id, a.kullanici_id, a.ad FROM asistan_sablonlari a
             JOIN kullanicilar k ON k.id = a.kullanici_id AND k.durum = 'aktif'
             WHERE a.tur = 'periyodik' AND a.aktif = 1 AND a.sonraki_calisma IS NOT NULL AND a.sonraki_calisma <= ?
             ORDER BY a.sonraki_calisma, a.id LIMIT 5000"
        );
        $s->execute([$simdiUtc]);
        $sonuc = ['olusan' => 0, 'kacirilan' => 0, 'hata' => 0];
        foreach ($s->fetchAll() as $a) {
            try {
                $r = Veritabani::islem(function () use ($a, $simdi, $simdiUtc): ?int {
                    $pdo = Veritabani::baglan();
                    $k = $pdo->prepare("SELECT siklik, gun, saat FROM asistan_sablonlari WHERE id = ? AND aktif = 1 AND sonraki_calisma <= ? FOR UPDATE");
                    $k->execute([$a['id'], $simdiUtc]);
                    $t = $k->fetch();
                    if (!$t) {
                        return null;   // başka bir çalıştırma işledi ya da kapatıldı
                    }
                    $kid = (int) $a['kullanici_id'];
                    $kac = $pdo->prepare("UPDATE asistan_bekleyenler SET durum = 'kacirildi' WHERE sablon_id = ? AND durum = 'bekliyor'");
                    $kac->execute([$a['id']]);
                    Bildirim::sablonunSorulariniOkunduYap($kid, (int) $a['id']);
                    $pdo->prepare('INSERT INTO asistan_bekleyenler (kullanici_id, sablon_id, olusturma) VALUES (?, ?, ?)')
                        ->execute([$kid, $a['id'], $simdiUtc]);
                    Bildirim::olustur($kid, 'periyodik_soru', $a['ad'] . ': bugünkü soruları cevapla', null, $simdiUtc, (int) $a['id']);
                    $sonraki = AsistanSablonu::sonrakiCalisma($t['siklik'], $t['gun'] === null ? null : (int) $t['gun'], $t['saat'], Kullanici::saatDilimi($kid), $simdi);
                    $pdo->prepare('UPDATE asistan_sablonlari SET sonraki_calisma = ? WHERE id = ?')->execute([$sonraki, $a['id']]);
                    return $kac->rowCount();
                });
                if ($r !== null) {
                    $sonuc['olusan']++;
                    $sonuc['kacirilan'] += $r;
                }
            } catch (Throwable $h) {
                $sonuc['hata']++;
                Gunluk::yaz('hata', 'Periyodik şablon ' . $a['id'] . ' işlenemedi: ' . $h->getMessage(), 'cron.log');
            }
        }
        return $sonuc;
    }
}
