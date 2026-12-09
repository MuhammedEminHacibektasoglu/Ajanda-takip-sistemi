<?php
// Özellikler — kullanıcının tanımladığı özellikler kartlar hâlinde.
// Arama, tür filtresi ve sıralama sayfa yenilenmeden JavaScript ile çalışır (assets/js/ozellikler.js).
// TASLAK: tasarım sonra değişecek. Not sorularının yönetimi Sihirbaz sayfasına taşınacak (askıda).
require_once __DIR__ . '/../includes/yardimcilar.php';

$ozellikVerisi = require __DIR__ . '/../includes/veri/ozellikler.php';
$tipler        = $ozellikVerisi['tipler'];
$ozellikler    = $ozellikVerisi['tanimli'];

$sayfa = ['baslik' => 'Özellikler', 'kimlik' => 'ozellikler', 'css' => ['ozellikler'], 'js' => ['ozellikler']];
require __DIR__ . '/../includes/head.php';
?>
<main class="icerik" id="icerik">
    <header class="sayfa-basligi">
        <div>
            <h1>Özellikler <span class="rozet">Taslak</span></h1>
            <p class="sayfa-basligi__alt">Notlarına eklediğin süre, para, metin ve sayı alanları.</p>
        </div>
        <button type="button" class="dugme dugme--birincil" aria-disabled="true" title="Yakında">
            <?= ikon('arti', 18) ?> Yeni özellik
        </button>
    </header>

    <!-- Arama, tür filtresi, sıralama. Form gönderilmez; JS anında süzer. -->
    <form class="kontrol" id="kontrol" role="search" aria-label="Özellikleri ara, süz ve sırala" novalidate>
        <div class="alan kontrol__arama">
            <label for="ozellik-ara">Özellik ara</label>
            <input type="search" id="ozellik-ara" class="girdi" autocomplete="off" placeholder="Örneğin: süre"
                   aria-describedby="sonuc-ozeti">
        </div>

        <fieldset class="kontrol__tur">
            <legend>Tür</legend>
            <div class="kontrol__turler">
                <button type="button" class="secenek" data-tur="" aria-pressed="true">Tümü</button>
                <?php foreach ($tipler as $kimlik => $tip): ?>
                <button type="button" class="secenek" data-tur="<?= e($kimlik) ?>" aria-pressed="false"><?= e($tip['ad']) ?></button>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <div class="alan kontrol__sirala">
            <label for="ozellik-sirala">Sırala</label>
            <select id="ozellik-sirala" class="girdi">
                <option value="ad">Ada göre (A–Z)</option>
                <option value="kullanim">En sık kullanılan</option>
                <option value="eklenme">En son eklenen</option>
            </select>
        </div>
    </form>

    <!-- Sonuç sayısı: ekran okuyucuya da duyurulur -->
    <p class="ipucu kontrol__ozet" id="sonuc-ozeti" role="status" aria-live="polite"><?= count($ozellikler) ?> özellik</p>

    <h2 class="gorsel-gizli">Özellik listesi</h2>
    <ul class="ozellik-izgara" id="ozellik-izgara">
        <?php foreach ($ozellikler as $sira => $ozellik): ?>
        <li class="kart ozellik-karti"
            data-ad="<?= e($ozellik['ad']) ?>" data-tur="<?= e($ozellik['tip']) ?>"
            data-kullanim="<?= (int) $ozellik['kullanim'] ?>" data-eklenme="<?= e($ozellik['eklenme']) ?>">
            <div class="ozellik-karti__ust">
                <span class="ozellik-karti__ikon"><?= ikon($ozellik['tip'], 20) ?></span>
                <div class="ozellik-karti__baslik">
                    <h3><?= e($ozellik['ad']) ?></h3>
                    <p><?= e($tipler[$ozellik['tip']]['ad']) ?></p>
                </div>
            </div>
            <dl class="ozellik-karti__bilgi">
                <div><dt>Kullanım</dt><dd><?= (int) $ozellik['kullanim'] ?> notta</dd></div>
                <div><dt>Eklendi</dt><dd><?= e(goreceliTarih($ozellik['eklenme'])) ?></dd></div>
                <?php if ($ozellik['ust_uste'] !== null): ?>
                <div><dt>Zaman çakışması</dt><dd><?= $ozellik['ust_uste'] ? 'Başka işlerle çakışabilir' : 'Çakışmaz' ?></dd></div>
                <?php endif; ?>
            </dl>
        </li>
        <?php endforeach; ?>
    </ul>

    <!-- Hiç kart eşleşmezse gösterilir -->
    <div class="bos-durum ozellik-bos" id="bos-sonuc" hidden>
        <p class="ozellik-bos__baslik">Eşleşen özellik yok.</p>
        <p id="bos-sonuc-metin"></p>
        <button type="button" class="dugme dugme--ikincil" id="filtreleri-temizle">Filtreleri temizle</button>
    </div>
</main>
<?php require __DIR__ . '/../includes/alt.php'; ?>
