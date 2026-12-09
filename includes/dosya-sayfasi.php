<?php
// Dosya sayfası: bir dosyanın notlarını Liste / Kanban / Zaman çizelgesi görünümlerinden biriyle gösterir.
// public/dosya.php (dosya.php?id=<dosya>&gorunum=liste|kanban|zaman) ve public/index.php (Notlar dosyası) kullanır.
//
// - id yok ya da geçersiz → Notlar; geçersiz görünüm → liste.
// - Dosya son seçilen görünümü hatırlar: PHP oturumunda tutulur (veritabanı gelince dosya kaydına yazılacak).
// - Liste, Kanban ve Zaman çizelgesi aynı sayfada, aynı not modelini paylaşır (Liste/Kanban aynı DOM'u CSS ile farklı
//   gösterir, Zaman çizelgesi modelden JS ile çizilir); görünüm değişince sayfa yenilenmez, böylece bir görünümde
//   yapılan değişiklik (bölüm, not, zaman) öbürlerinde de görünür.
//
// Beklenen değişken: $dosyaId (string)
declare(strict_types=1);

require_once __DIR__ . '/yardimcilar.php';
require_once __DIR__ . '/dosya-gorunum.php';

$dosyaVeri   = require __DIR__ . '/veri/dosyalar.php';
$etiketler   = require __DIR__ . '/veri/etiketler.php';
$tumNotlar   = require __DIR__ . '/veri/notlar.php';
$sorular     = require __DIR__ . '/veri/sorular.php';   // rehberli sorular (kayıttan sonra öneri olarak çıkar)

$dosyaHaritasi = array_column($dosyaVeri['dosyalar'], null, 'id');
$etiketHaritasi = array_column($etiketler, null, 'id');
$dosya = $dosyaHaritasi[$dosyaId] ?? $dosyaHaritasi['notlar'];
$gorunumler = $dosyaVeri['gorunumler'];   // liste | kanban | zaman
$hazirGorunumler = dosyaHazirGorunumler();   // liste, kanban (Zaman çizelgesi bitene kadar yalnızca bunlar hatırlanır)

// --- Görünüm: ?gorunum > oturumda hatırlanan > dosyanın varsayılanı ---
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
$istenen = $_GET['gorunum'] ?? null;
if (is_string($istenen) && isset($gorunumler[$istenen]) && in_array($istenen, $hazirGorunumler, true)) {
    $_SESSION['gorunum'][$dosya['id']] = $istenen;
}
$hatirlanan = $_SESSION['gorunum'][$dosya['id']] ?? null;
session_write_close();
$gorunum = is_string($hatirlanan) && in_array($hatirlanan, $hazirGorunumler, true) ? $hatirlanan : ($dosya['gorunum'] ?? 'liste');
if (is_string($istenen) && isset($gorunumler[$istenen])) {
    $gorunum = $istenen;   // açıkça istenen görünüm (hazır değilse yer tutucu gösterilir)
} elseif (!in_array($gorunum, $hazirGorunumler, true)) {
    $gorunum = 'liste';
}

// --- Bu dosyanın silinmemiş notları; bölümü bilinmeyen not ilk bölüme düşer ---
$ilkBolum = $dosya['bolumler'][0]['id'];
$bolumKimlikleri = array_column($dosya['bolumler'], 'id');
$notlar = [];
$gruplar = array_fill_keys($bolumKimlikleri, []);
foreach ($tumNotlar as $not) {
    if ($not['silindi'] || $not['dosya'] !== $dosya['id']) {
        continue;
    }
    if (!in_array($not['bolum'], $bolumKimlikleri, true)) {
        $not['bolum'] = $ilkBolum;
    }
    $sira = count($notlar);
    $notlar[] = $not;
    $gruplar[$not['bolum']][] = [$not, $sira];
}

// ?not=<id>: Ajanda gibi sayfalardan gelinen not, ayrıntı paneli açık olarak gösterilir (yalnızca bu dosyadaki notlar)
$acNot = null;
if (isset($_GET['not']) && is_string($_GET['not']) && ctype_digit($_GET['not'])) {
    foreach ($notlar as $not) {
        if ($not['id'] === (int) $_GET['not']) {
            $acNot = $not['id'];
            break;
        }
    }
}

/** Bu dosyanın adresi (görünüm verilirse o görünümle). */
$dosyaUrl = fn(string $g): string => '/dosya.php?id=' . $dosya['id'] . '&gorunum=' . $g;

$sayfa = ['baslik' => $dosya['ad'], 'kimlik' => 'dosya', 'dosya' => $dosya['id'],
          'css' => ['dosya'], 'js' => in_array($gorunum, $hazirGorunumler, true) ? ['rehber', 'dosya'] : []];
require __DIR__ . '/head.php';
?>
<main class="icerik dosya" id="icerik">
    <header class="sayfa-basligi">
        <div>
            <h1 class="dosya__baslik" data-renk="<?= e($dosya['renk']) ?>">
                <span class="dosya__ikon"><?= ikon($dosya['ikon'], 22) ?></span>
                <?= e($dosya['ad']) ?>
            </h1>
            <p class="sayfa-basligi__alt"><?= count($notlar) ?> not · <?= count($dosya['bolumler']) ?> bölüm</p>
        </div>
        <nav class="gorunum-secici" aria-label="Dosya görünümü">
            <?php foreach ($gorunumler as $kimlik => $ad): ?>
            <a class="gorunum-secici__oge" href="<?= e($dosyaUrl($kimlik)) ?>" data-gorunum="<?= e($kimlik) ?>"<?= $kimlik === $gorunum ? ' aria-current="page"' : '' ?>><?= e($ad) ?></a>
            <?php endforeach; ?>
        </nav>
    </header>

<?php if (in_array($gorunum, $hazirGorunumler, true)): ?>
    <div class="dosya-duzen" id="dosya-duzen" data-ayrinti-acik="false" data-gorunum="<?= e($gorunum) ?>"<?= $acNot !== null ? ' data-ac-not="' . $acNot . '"' : '' ?>>
        <div class="dosya-liste" id="dosya-liste">
            <!-- Hızlı ekleme: Enter kaydeder, not ilk bölüme girer. Ayrıntılar sonra eklenir. -->
            <form class="hizli-ekle" id="hizli-ekle" novalidate>
                <label class="gorsel-gizli" for="hizli-ekle-girdi">Yeni not</label>
                <input type="text" id="hizli-ekle-girdi" class="girdi hizli-ekle__girdi" maxlength="80" autocomplete="off"
                       placeholder="Not ekle: yaz ve Enter'a bas" aria-describedby="hizli-ekle-hata">
                <button type="submit" class="dugme dugme--birincil"><?= ikon('arti', 18) ?> Ekle</button>
                <p class="not-hata" id="hizli-ekle-hata" role="alert" hidden></p>
            </form>
            <!-- Rehberli soru önerisi: not kaydedildikten sonra buraya çıkar, atlanabilir -->
            <div class="oneri-alani" id="oneri-hizli" aria-live="polite"></div>

            <div class="bolumler" id="bolumler">
                <?php foreach ($dosya['bolumler'] as $bolum): ?>
                    <?php $satirlar = $gruplar[$bolum['id']]; require __DIR__ . '/bilesenler/liste-bolumu.php'; ?>
                <?php endforeach; ?>

                <div class="bolum-ekle" id="bolum-ekle-alani">
                    <button type="button" class="dugme dugme--ikincil" id="bolum-ekle" data-bolum-panel popovertarget="panel-bolum">
                        <?= ikon('arti', 18) ?> Bölüm ekle
                    </button>
                </div>
            </div>

            <!-- Zaman çizelgesi: yalnızca zamanı olan notlar; çubukları dosya.js modelden çizer (gerekçe: dosya.js) -->
            <section class="zaman" id="zaman" data-renk="<?= e($dosya['renk']) ?>" aria-labelledby="zaman-baslik">
                <h2 class="gorsel-gizli" id="zaman-baslik">Zaman çizelgesi</h2>
                <div class="zc-arac">
                    <div class="zc-arac__gezinti">
                        <button type="button" class="dugme dugme--ikon dugme--hayalet" id="zc-onceki" aria-label="Geriye kaydır"><?= ikon('sol') ?></button>
                        <button type="button" class="dugme dugme--ikincil" id="zc-bugun">Bugün</button>
                        <button type="button" class="dugme dugme--ikon dugme--hayalet" id="zc-sonraki" aria-label="İleriye kaydır"><?= ikon('sag') ?></button>
                    </div>
                    <div class="zc-arac__yakin" role="group" aria-label="Yakınlık">
                        <button type="button" class="secenek" data-yakin="gun" aria-pressed="false">Gün</button>
                        <button type="button" class="secenek" data-yakin="hafta" aria-pressed="true">Hafta</button>
                        <button type="button" class="secenek" data-yakin="ay" aria-pressed="false">Ay</button>
                    </div>
                </div>
                <p class="ipucu zc__not" id="zc-not" role="status"></p>
                <div class="zc" id="zc" role="region" tabindex="0" aria-label="Zaman çizelgesi, yatay kaydırılabilir">
                    <div class="zc__ic" id="zc-ic"></div>
                </div>
                <p class="bos-durum" id="zc-bos" hidden>Bu dosyada zamanı olan not yok. Bir notun ayrıntısından başlangıç tarihi eklersen burada çubuk olarak görünür.</p>
            </section>
        </div>

        <?php $dosyalar = $dosyaVeri['dosyalar']; require __DIR__ . '/bilesenler/not-ayrintisi.php'; ?>
    </div>

    <!-- Panel: bölüm ekle / yeniden adlandır / sil (Liste ve Kanban'da ortak) -->
    <div class="acilir-panel acilir-panel--orta" id="panel-bolum" popover aria-labelledby="panel-bolum-baslik">
        <h2 class="acilir-panel__baslik" id="panel-bolum-baslik">Yeni bölüm</h2>
        <form class="acilir-panel__govde" id="bolum-formu" novalidate>
            <div class="alan">
                <label for="bolum-ad">Bölüm adı</label>
                <input type="text" id="bolum-ad" class="girdi" maxlength="24" autocomplete="off"
                       placeholder="Örneğin: Beklemede" aria-describedby="bolum-hata">
                <p class="not-hata" id="bolum-hata" hidden></p>
            </div>

            <!-- Silme: iki adım (önce notlara ne olacağı sorulur; notlar asla silinmez) -->
            <div class="bolum-sil" id="bolum-sil-alani" hidden>
                <button type="button" class="dugme dugme--hayalet dugme--tehlike" id="bolum-sil">
                    <?= ikon('cop', 18) ?> Bölümü sil
                </button>
                <p class="ipucu" id="bolum-sil-ipucu" hidden>Dosyada en az bir bölüm kalmalı, bu yüzden silinemez.</p>
                <div class="bolum-sil__onay" id="bolum-sil-onay" hidden>
                    <p id="bolum-sil-metin" role="alert"></p>
                    <fieldset class="secim-listesi" id="bolum-sil-hedef" hidden>
                        <legend class="gorsel-gizli">Notlar nereye taşınsın?</legend>
                    </fieldset>
                    <div class="acilir-panel__alt">
                        <button type="button" class="dugme dugme--hayalet" id="bolum-sil-vazgec">Vazgeç</button>
                        <button type="button" class="dugme dugme--tehlike-dolu" id="bolum-sil-evet">Evet, sil</button>
                    </div>
                </div>
            </div>

            <div class="acilir-panel__alt">
                <button type="button" class="dugme dugme--hayalet" popovertarget="panel-bolum" popovertargetaction="hide">İptal</button>
                <button type="submit" class="dugme dugme--birincil" id="bolum-kaydet">Ekle</button>
            </div>
        </form>
    </div>

    <!-- JS'in sonradan çizdiği öğeler için şablonlar (yeni bölüm, yeni not satırı) -->
    <template id="sablon-bolum">
        <?php $bolum = ['id' => '__yeni__', 'ad' => '']; $satirlar = []; require __DIR__ . '/bilesenler/liste-bolumu.php'; ?>
    </template>
    <template id="sablon-satir">
        <?php $not = ['id' => 0, 'baslik' => '', 'tamamlandi' => false, 'tarih' => '', 'bitis_tarih' => '', 'saat' => '', 'bitis_saat' => '', 'etiketler' => []]; $sira = 0; require __DIR__ . '/bilesenler/liste-satiri.php'; ?>
    </template>
    <?php require __DIR__ . '/bilesenler/ikon-sablonlari.php'; ?>
    <?= jsonVeri('veri-dosya', ['id' => $dosya['id'], 'ad' => $dosya['ad'], 'bolumler' => $dosya['bolumler']]) ?>
    <?= jsonVeri('veri-dosyalar', array_map(fn($d) => ['id' => $d['id'], 'ad' => $d['ad'], 'bolumler' => $d['bolumler']], $dosyaVeri['dosyalar'])) ?>
    <?= jsonVeri('veri-etiketler', $etiketler) ?>
    <?= jsonVeri('veri-sorular', $sorular) ?>
    <?= jsonVeri('veri-notlar', array_map(fn($n, $i) => $n + ['sira' => $i], $notlar, array_keys($notlar))) ?>
    <?= jsonVeri('veri-baslangic', ['bugun' => date('Y-m-d')]) ?>
<?php endif; ?>
</main>
<?php require __DIR__ . '/alt.php'; ?>
