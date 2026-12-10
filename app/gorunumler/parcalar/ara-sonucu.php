<?php
// Tek arama sonucu (sunucu çizimi; ara.js aynı yapıyı DOM ile kurar). Beklenen: $sonuc (NotArama::ara satırı)
$parcalar = static function (array $liste): void {
    foreach ($liste as $p) {
        echo $p['e'] ? '<mark>' . e($p['t']) . '</mark>' : e($p['t']);
    }
};
?>
<li class="ara-sonuc<?= $sonuc['tamamlandi'] ? ' ara-sonuc--bitti' : '' ?>" data-renk="<?= e($sonuc['liste_renk']) ?>">
    <a class="ara-sonuc__baglanti" href="<?= e($sonuc['adres']) ?>" data-not-id="<?= (int) $sonuc['id'] ?>">
        <span class="ara-sonuc__baslik"><?php $parcalar($sonuc['baslik_parcalar']); ?></span>
        <span class="ara-sonuc__bilgi">
            <span class="ara-sonuc__liste"><span class="ara-sonuc__nokta" aria-hidden="true"></span><?= e($sonuc['liste_ad']) ?></span>
            <?php if ($sonuc['ana_tarih'] !== null): ?><span class="ara-sonuc__tarih"><?= e($sonuc['ana_tarih']) ?></span><?php endif; ?>
            <?php if ($sonuc['tamamlandi']): ?><span class="ara-sonuc__durum">Tamamlandı</span><?php endif; ?>
        </span>
        <?php if ($sonuc['alinti'] !== null): $a = $sonuc['alinti']; ?>
            <span class="ara-sonuc__alinti"><span class="ara-sonuc__tur"><?php $parcalar($a['tur_parcalar']); ?>:</span>
                <?= $a['bas_kesik'] ? '…' : '' ?><?php $parcalar($a['parcalar']); ?><?= $a['son_kesik'] ? '…' : '' ?></span>
        <?php endif; ?>
    </a>
</li>
