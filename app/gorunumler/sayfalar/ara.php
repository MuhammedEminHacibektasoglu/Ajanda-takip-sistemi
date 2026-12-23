<?php
// Beklenen: $filtre, $etiketler, $hatalar, $sonuc (null | NotArama::ara çıktısı), $menuListeleri, $sayfaVerisi. Yazdıkça arama public/assets/js/ara.js'tedir.
$hata = fn(string $ad) => $hatalar[$ad] ?? null;
$tanim = fn(string $ad) => $hata($ad) ? 'ara-hata-' . $ad : null;
$sayfa = $sonuc['sayfa'] ?? 1;
$goruntulenen = $sonuc ? min($sonuc['toplam'], $sonuc['sayfa'] * NotArama::SAYFA_BOYU) : 0;
$ozet = '';
if ($sonuc !== null) {
    $ozet = $sonuc['toplam'] === 0 ? 'Sonuç bulunamadı.'
        : $sonuc['toplam'] . ' sonuç' . ($goruntulenen < $sonuc['toplam'] ? ' (' . $goruntulenen . ' gösteriliyor)' : '');
}
?>
<div class="ara" id="ara-sayfasi">
    <h1 class="sayfa-baslik" id="ara-baslik" tabindex="-1">Ara</h1>
    <form class="ara__form" id="ara-form" method="get" action="/ara" role="search" novalidate>
        <div class="alan ara__kutu">
            <label for="ara-q">Görevlerde ara</label>
            <input class="girdi ara__girdi" type="search" id="ara-q" name="q" value="<?= e($filtre['q']) ?>" autocomplete="off" autofocus
                   maxlength="<?= (int) Arama::EN_COK_KARAKTER ?>" spellcheck="false" aria-describedby="ara-yardim<?= $tanim('q') ? ' ' . $tanim('q') : '' ?>"
                   <?= $hata('q') ? 'aria-invalid="true"' : '' ?>>
            <p class="alan__yardim" id="ara-yardim">Başlıkta, açıklama, adres ve benzeri metin eklentilerinde ve eklenti adlarında arar. Birden çok kelime yazarsan hepsi geçmeli. Her sayfada <kbd>/</kbd> tuşu arama kutusuna götürür.</p>
            <p class="alan__hata" id="ara-hata-q" <?= $hata('q') ? '' : 'hidden' ?>><?= e($hata('q') ?? '') ?></p>
        </div>

        <div class="ara__suzgec">
            <div class="alan">
                <label for="ara-liste">Liste</label>
                <select class="girdi" id="ara-liste" name="liste">
                    <option value="">Tüm listeler</option>
                    <?php foreach ($menuListeleri as $l): ?>
                        <option value="<?= (int) $l['id'] ?>" <?= $filtre['liste_id'] === $l['id'] ? 'selected' : '' ?>><?= e($l['ad']) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="alan__hata" id="ara-hata-liste" <?= $hata('liste') ? '' : 'hidden' ?>><?= e($hata('liste') ?? '') ?></p>
            </div>
            <div class="alan">
                <label for="ara-etiket">Etiket</label>
                <select class="girdi" id="ara-etiket" name="etiket">
                    <option value="">Tüm etiketler</option>
                    <?php foreach ($etiketler as $et): ?>
                        <option value="<?= (int) $et['id'] ?>" <?= $filtre['etiket_id'] === $et['id'] ? 'selected' : '' ?>><?= e($et['ad']) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="alan__hata" id="ara-hata-etiket" <?= $hata('etiket') ? '' : 'hidden' ?>><?= e($hata('etiket') ?? '') ?></p>
            </div>
            <div class="alan">
                <label for="ara-bas">Tarih: en erken</label>
                <input class="girdi" type="date" id="ara-bas" name="baslangic" value="<?= e($filtre['baslangic'] ?? '') ?>" <?= $hata('baslangic') ? 'aria-invalid="true" aria-describedby="ara-hata-baslangic"' : '' ?>>
                <p class="alan__hata" id="ara-hata-baslangic" <?= $hata('baslangic') ? '' : 'hidden' ?>><?= e($hata('baslangic') ?? '') ?></p>
            </div>
            <div class="alan">
                <label for="ara-bit">Tarih: en geç</label>
                <input class="girdi" type="date" id="ara-bit" name="bitis" value="<?= e($filtre['bitis'] ?? '') ?>" <?= $hata('bitis') ? 'aria-invalid="true" aria-describedby="ara-hata-bitis"' : '' ?>>
                <p class="alan__hata" id="ara-hata-bitis" <?= $hata('bitis') ? '' : 'hidden' ?>><?= e($hata('bitis') ?? '') ?></p>
            </div>
            <label class="onay-satir ara__onay"><input type="checkbox" id="ara-tamam" name="tamamlanan" value="1" <?= $filtre['tamamlanan'] ? 'checked' : '' ?>><span>Tamamlananları da göster</span></label>
            <button type="submit" class="dugme dugme--birincil ara__dugme" id="ara-gonder">Ara</button>
        </div>
    </form>

    <p class="ara__ozet" id="ara-ozet" role="status" aria-live="polite"><?= e($ozet) ?></p>
    <ul class="ara__liste" id="ara-liste-kap" aria-label="Arama sonuçları">
        <?php if ($sonuc !== null): foreach ($sonuc['sonuclar'] as $s): ?>
            <?= Gorunum::parca('ara-sonucu', ['sonuc' => $s]) ?>
        <?php endforeach; endif; ?>
    </ul>
    <p class="ara__bos soluk" id="ara-bos" <?= $sonuc !== null && $sonuc['toplam'] === 0 ? '' : 'hidden' ?>>Bu aramayla eşleşen görev yok. Başka bir kelime dene, süzgeçleri gevşet ya da "Tamamlananları da göster"i aç. Çöpteki görevler aranmaz.</p>
    <p class="ara__bos soluk" id="ara-ilk" <?= $sonuc === null && !$hata('q') ? '' : 'hidden' ?>>Aramak için en az <?= (int) Arama::EN_AZ_KARAKTER ?> karakter yaz.</p>
    <?php $sonrakiVar = $sonuc !== null && $goruntulenen < $sonuc['toplam']; ?>
    <?php
    $sonrakiAdres = '/ara?' . http_build_query(array_filter([
        'q' => $filtre['q'], 'liste' => $filtre['liste_id'], 'etiket' => $filtre['etiket_id'], 'tamamlanan' => $filtre['tamamlanan'] ? '1' : null,
        'baslangic' => $filtre['baslangic'], 'bitis' => $filtre['bitis'], 'sayfa' => $sayfa + 1,
    ], fn($d) => $d !== null && $d !== ''));
    ?>
    <p class="ara__daha"><a class="dugme dugme--ikincil" id="ara-daha" href="<?= e($sonrakiAdres) ?>" <?= $sonrakiVar ? '' : 'hidden' ?>>Daha fazla göster</a></p>
</div>
<?= Gorunum::parca('not-paneli') ?>
<script type="application/json" id="sayfa-verisi"><?= jsonGom($sayfaVerisi) ?></script>
