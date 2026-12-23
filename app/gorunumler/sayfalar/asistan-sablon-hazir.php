<?php
// Hazır şablonun salt okunur görünümü. Beklenen: $sablon. Hazır şablonlar değiştirilemez; "Kopyala" kullanıcıya kendi kopyasını verir.
?>
<nav aria-label="Konum" class="ekmek"><a href="/asistan">Şablonlar</a> <span aria-hidden="true">/</span> <span aria-current="page"><?= e($sablon['ad']) ?></span></nav>
<div class="as as--dar" data-sablon="<?= (int) $sablon['id'] ?>" data-ad="<?= e($sablon['ad']) ?>">
    <header class="as__ust">
        <h1 class="sayfa-baslik"><?= e($sablon['ad']) ?> <span class="rozet">Hazır</span></h1>
        <button type="button" class="dugme dugme--birincil" data-eylem="kopyala">Kopyala ve düzenle</button>
    </header>
    <p id="as-bildirim" class="as__bildirim" role="status" aria-live="polite"></p>
    <p class="soluk">Hazır şablonlar değiştirilemez. Kopyalayınca kendi şablonun olur; soruları ve başlığı istediğin gibi değiştirebilirsin.</p>
    <dl class="as-ozet">
        <dt>Tür</dt><dd><?= $sablon['tur'] === 'periyodik' ? 'Takip sorusu (periyodik)' : 'Görev şablonu' ?></dd>
        <?php if ($sablon['baslik_kalibi_etkin'] !== null): ?>
            <dt>Başlık kalıbı</dt><dd><?= e($sablon['baslik_kalibi_etkin']) ?></dd>
        <?php endif; ?>
        <dt>Hedef</dt><dd><?= e($sablon['hedef_ad']) ?></dd>
        <?php if ($sablon['tur'] === 'periyodik'): ?>
            <dt>Sıklık</dt><dd><?= $sablon['siklik'] === 'haftalik' ? 'Haftalık' : 'Günlük' ?> · <?= e($sablon['siklik_metni']) ?></dd>
        <?php endif; ?>
    </dl>
    <h2 class="as__alt-baslik">Sorular</h2>
    <ol class="as-sorular-ozet">
        <?php foreach ($sablon['sorular'] as $q): ?>
            <li>
                <span><?= e($q['metin']) ?></span>
                <span class="soluk"><?= e($q['tur_ad']) ?> · <?= $q['zorunlu'] ? 'zorunlu' : 'atlanabilir' ?><?= $q['bitis_sor'] ? ' · bitişi de sorulur' : '' ?></span>
            </li>
        <?php endforeach; ?>
    </ol>
</div>
