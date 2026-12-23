<?php
// Etkinlik (Aşama 19 Faz 3): tek taraflı çakışma uyarısı, biten etkinliğin cron ile tamamlanması, istatistik dışı kalması.
require __DIR__ . '/ortak.php';

geciciKullanici(function (int $kid): void {
    $tz = 'Europe/Istanbul';
    $turId = (int) Veritabani::baglan()->query("SELECT id FROM eklenti_turleri WHERE kullanici_id IS NULL AND tip = 'tarih'")->fetchColumn();
    $z = fn(string $gun, ?string $s = null, ?string $bg = null, ?string $bs = null, bool $e = false) =>
        ['tarih' => $gun, 'saat' => $s, 'bitis_tarih' => $bg, 'bitis_saat' => $bs, 'guvence' => $e];
    $ekle = fn(string $ad, array $d) => Not::olustur($kid, $tz, ['baslik' => $ad, 'eklentiler' => [['tur_id' => $turId, 'deger' => $d]]]);
    // Çakışan görev adları; çakışma yoksa görev kalıcı olmasın diye silinir
    $dene = function (array $d) use ($ekle, $kid): array {
        try {
            $n = $ekle('deneme', $d);
        } catch (CakismaHatasi $h) {
            return array_column($h->cakismalar, 'baslik');
        }
        Veritabani::baglan()->prepare('DELETE FROM notlar WHERE id = ? AND kullanici_id = ?')->execute([$n['id'], $kid]);
        return [];
    };
    $g = '2027-03-10';

    $ders = $ekle('Ders', $z($g, '10:00', $g, '12:00', true));
    esit('sıradan aralık etkinlikle çakışır', ['Ders'], $dene($z($g, '11:00', $g, '13:00')));
    esit('etkinliğin içindeki an çakışır', ['Ders'], $dene($z($g, '11:00')));
    esit('etkinliğin başındaki an çakışır', ['Ders'], $dene($z($g, '10:00')));
    esit('etkinliğin sonundaki an çakışmaz', [], $dene($z($g, '12:00')));
    esit('uç uca aralık çakışmaz', [], $dene($z($g, '12:00', $g, '13:00', true)));
    esit('saatsiz sıradan görev uyarmaz', [], $dene($z($g)));
    esit('saatsiz etkinlik etkinlikle çakışır', ['Ders'], $dene($z($g, null, $g, null, true)));

    $ekle('Teslim', $z($g, '15:00'));
    $ekle('Gün boyu iş', $z($g));
    esit('iki sıradan görev uyarmaz', [], $dene($z($g, '14:00', $g, '16:00')));
    esit('yeni etkinlik var olan sıradan görevi görür', ['Teslim'], $dene($z($g, '14:00', $g, '16:00', true)));

    $tatil = '2027-04-20';
    $ekle('Bayram', $z($tatil, null, '2027-04-22', null, true));
    esit('saatsiz etkinlik sıradan görevi engellemez', [], $dene($z('2027-04-21', '10:00')));
    esit('saatsiz etkinlik saatli etkinlikle çakışır', ['Bayram'], $dene($z('2027-04-21', '10:00', '2027-04-21', '11:00', true)));

    foreach (['bitişsiz' => $z($g, '10:00', null, null, true), 'süresiz' => $z($g, '10:00', $g, '10:00', true)] as $ad => $d) {
        try {
            EklentiBicim::sutunlar('tarih', ['saat' => true], $d, $tz);
            esit("$ad etkinlik reddedilir", true, false);
        } catch (DogrulamaHatasi) {
            esit("$ad etkinlik reddedilir", true, true);
        }
    }

    // Cron işlevi bütün kullanıcılara bakar: buradan sonrası geri alınır ki yerel veritabanındaki başka görevler tamamlanmasın
    Veritabani::baglan()->beginTransaction();
    try {
        // Cron: Ders 12:00 İstanbul = 09:00 UTC; Bayram 22 Nisan yerel gün sonu = 21:00 UTC
        $utc = fn(string $t) => new DateTimeImmutable($t, new DateTimeZone('UTC'));
        $bitti = function (string $ad) use ($kid): ?string {
            $s = Veritabani::baglan()->prepare('SELECT tamamlandi_at FROM notlar WHERE kullanici_id = ? AND baslik = ?');
            $s->execute([$kid, $ad]);
            return $s->fetchColumn();
        };
        NotEklentisi::gecenEtkinlikleriTamamla($utc("$g 08:59"));
        esit('sürerken tamamlanmaz', null, $bitti('Ders'));
        NotEklentisi::gecenEtkinlikleriTamamla($utc("$g 09:00"));
        esit('bitince bitiş anıyla tamamlanır', "$g 09:00:00", $bitti('Ders'));
        esit('tamamlanan etkinlik çakışmaz', [], $dene($z($g, '11:00')));
        NotEklentisi::guncelle($ders['eklentiler'][0]['id'], $kid, $tz, $z($g, '14:30', $g, '16:00', true));
        esit('tamamlanmış etkinlik düzenlenirken sorulmaz', "$g 09:00:00", $bitti('Ders'));
        NotEklentisi::gecenEtkinlikleriTamamla($utc('2027-04-22 20:59'));
        esit('saatsiz etkinlik son gün sürer', null, $bitti('Bayram'));
        NotEklentisi::gecenEtkinlikleriTamamla($utc('2027-04-22 21:00'));
        esit('saatsiz etkinlik kendi son gününde tamamlanır', '2027-04-22 20:59:59', $bitti('Bayram'));
        esit('sıradan geçmiş görev açık kalır', null, $bitti('Teslim'));

        // İstatistik: dün biten etkinlik ile dün tamamlanan görev
        $dun = (new DateTimeImmutable('-1 day', new DateTimeZone($tz)))->format('Y-m-d');
        $ekle('Dünkü ders', $z($dun, '00:10', $dun, '00:20', true));
        NotEklentisi::gecenEtkinlikleriTamamla(new DateTimeImmutable('now'));
        Not::guncelle($ekle('Görev', $z($dun))['id'], $kid, $tz, ['tamamlandi' => true]);
        $i = Istatistik::hesapla($kid, $tz, 'hafta');
        esit('istatistikte yalnızca görev sayılır', [1, 1], [array_sum($i['tamamlanan']), array_sum($i['zamaninda']['zamaninda']) + array_sum($i['zamaninda']['gec'])]);
    } finally {
        Veritabani::baglan()->rollBack();
    }
});
echo "Hepsi geçti.\n";
