<?php
// Asistan şablon kartı. Beklenen: $s (AsistanSablonu nesnesi), $tz. Düğmeler public/assets/js/asistan.js ile çalışır (data-eylem).
$periyodik = $s['tur'] === 'periyodik';
$duzenleId = $s['hazir'] ? ($s['kopya_id'] ?? null) : $s['id'];   // hazır periyodikte, kullanıcı etkinleştirdiyse kendi kopyası
$sonraki = AsistanSablonu::sonrakiMetni($s['sonraki_calisma'], $tz);
$kartId = 'as-kart-' . (int) $s['id'];
?>
<li class="as-kart" id="<?= e($kartId) ?>" data-sablon="<?= (int) $s['id'] ?>" data-tur="<?= e($s['tur']) ?>" data-ad="<?= e($s['ad']) ?>">
    <div class="as-kart__ust">
        <h3 class="as-kart__ad"><?= e($s['ad']) ?></h3>
        <?php if ($s['hazir']): ?><span class="rozet">Hazır</span><?php endif; ?>
    </div>
    <p class="as-kart__bilgi soluk">
        <?= (int) $s['soru_sayisi'] ?> soru · Hedef: <?= e($s['hedef_ad']) ?>
    </p>
    <?php if ($periyodik): ?>
        <p class="as-kart__bilgi soluk">
            <?= $s['siklik'] === 'haftalik' ? 'Haftalık' : 'Günlük' ?> · <?= e($s['siklik_metni']) ?>
            <span data-sonraki><?= $s['aktif'] && $sonraki !== null ? ' · Sonraki: ' . e($sonraki) : '' ?></span>
        </p>
    <?php endif; ?>
    <div class="as-kart__eylemler">
        <?php if ($periyodik): ?>
            <button type="button" role="switch" class="as-anahtar" data-eylem="anahtar" aria-checked="<?= $s['aktif'] ? 'true' : 'false' ?>"
                    aria-label="<?= e($s['ad']) ?> takip sorusu">
                <span class="as-anahtar__dugme" aria-hidden="true"></span>
                <span data-anahtar-yazi><?= $s['aktif'] ? 'Açık' : 'Kapalı' ?></span>
            </button>
        <?php else: ?>
            <a class="dugme dugme--birincil" href="/asistan/kullan/<?= (int) $s['id'] ?>" aria-label="<?= e($s['ad']) ?> şablonunu kullan">Kullan</a>
        <?php endif; ?>
        <?php if ($duzenleId !== null): ?>
            <a class="dugme dugme--ikincil" data-duzenle href="/asistan/sablon/<?= (int) $duzenleId ?>" aria-label="<?= e($s['ad']) ?> şablonunu düzenle">Düzenle</a>
        <?php else: ?>
            <a class="dugme dugme--ikincil" data-duzenle href="/asistan/sablon/<?= (int) $s['id'] ?>" aria-label="<?= e($s['ad']) ?> şablonunu incele">İncele</a>
        <?php endif; ?>
        <?php if ($s['hazir']): ?>
            <button type="button" class="dugme dugme--ikincil" data-eylem="kopyala" aria-label="<?= e($s['ad']) ?> şablonunu kopyala">Kopyala</button>
        <?php endif; ?>
        <?php if ($duzenleId !== null && !$s['hazir']): ?>
            <button type="button" class="dugme dugme--tehlike" data-eylem="sil" aria-label="<?= e($s['ad']) ?> şablonunu sil">Sil</button>
        <?php endif; ?>
    </div>
</li>
