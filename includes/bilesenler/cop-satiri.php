<?php
// Çöp kutusunda silinmiş bir not: başlık, nerede olduğu (dosya › bölüm), zaman, etiketler ve iki eylem.
// "Geri al" notu kendi dosyasına ve bölümüne döndürür; "Kalıcı sil" geri alınamaz, bu yüzden iki adımlıdır.
//
// Beklenen değişkenler: $not, $yer ("Okul › Yapılacak"), $etiketHaritasi
/** @var array $not */
/** @var string $yer */
/** @var array $etiketHaritasi */
?>
<li class="cs" data-id="<?= (int) $not['id'] ?>" data-yer="<?= e($yer) ?>" data-baslik="<?= e($not['baslik']) ?>">
    <div class="cs__bilgi">
        <p class="cs__baslik"><?= e($not['baslik']) ?></p>
        <p class="cs__meta">
            <span class="cs__yer"><?= e($yer) ?></span>
            <span class="cs__zaman"><?= ikon('saat', 14) ?><?= e(notZamanMetni($not)) ?></span>
            <?php foreach ($not['etiketler'] as $etiketId): if (!isset($etiketHaritasi[$etiketId])) continue; $etiket = $etiketHaritasi[$etiketId]; ?>
            <span class="ls__etiket" data-renk="<?= e($etiket['renk']) ?>"><span class="ls__nokta" aria-hidden="true"></span><?= e($etiket['ad']) ?></span>
            <?php endforeach; ?>
            <?php foreach ($not['ozellikler'] as $ozellik): ?>
                <?= ozellikCipi($ozellik) ?>
            <?php endforeach; ?>
        </p>
    </div>

    <div class="cs__eylemler" data-eylemler>
        <button type="button" class="dugme dugme--ikincil" data-geri-al aria-label="Geri al: <?= e($not['baslik']) ?>"><?= ikon('geri', 18) ?> Geri al</button>
        <button type="button" class="dugme dugme--hayalet dugme--tehlike" data-kalici-sil aria-label="Kalıcı sil: <?= e($not['baslik']) ?>"><?= ikon('cop', 18) ?> Kalıcı sil</button>
    </div>

    <!-- Kalıcı silme onayı: geri alınamaz olduğu için ikinci bir adım -->
    <div class="cs__onay" data-onay hidden>
        <p role="alert">“<?= e($not['baslik']) ?>” kalıcı olarak silinecek. Bu geri alınamaz.</p>
        <div class="cs__onay-dugmeler">
            <button type="button" class="dugme dugme--hayalet" data-vazgec>Vazgeç</button>
            <button type="button" class="dugme dugme--tehlike-dolu" data-kalici-evet>Evet, kalıcı sil</button>
        </div>
    </div>
</li>
