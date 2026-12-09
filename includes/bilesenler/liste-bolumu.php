<?php
// Bir bölüm: Liste'de açılır/kapanır bölüm, Kanban'da sütun (aynı DOM, CSS farklı gösterir).
// Başlık (ad + not sayısı), "+" ile bu bölüme hızlı ekleme, "…" ile yeniden adlandırma/silme ve notlar.
// Bölümler dosyaya özeldir ve görünümler arasında paylaşılır (includes/veri/dosyalar.php).
//
// Koleksiyon kipi (Etiket ve Tamamlandı sayfaları): grup bir dosyadır; "+", "…" ve satır içi ekleme yoktur,
// başlıkta dosya ikonu görünür, notu kalmayan grup gizlenir.
//
// Beklenen değişkenler: $bolum ['id', 'ad'], $satirlar [[not, sıra], ...], $etiketHaritasi
// Koleksiyon kipi için ayrıca: $koleksiyon = true, $bolum['renk'] ve $bolum['ikon'], $gizli (not yoksa true)
/** @var array $bolum */
/** @var array $satirlar */
/** @var array $etiketHaritasi */

$id = $bolum['id'];
$koleksiyonKipi = !empty($koleksiyon);
?>
<section class="ls-bolum" data-bolum="<?= e($id) ?>"<?= $koleksiyonKipi ? ' data-renk="' . e($bolum['renk']) . '"' : '' ?>
         aria-labelledby="bolum-<?= e($id) ?>-baslik"<?= $koleksiyonKipi && !empty($gizli) ? ' hidden' : '' ?>>
    <header class="ls-bolum__ust">
        <h2 class="ls-bolum__baslik" id="bolum-<?= e($id) ?>-baslik">
            <button type="button" class="ls-bolum__ac" data-bolum-ac aria-expanded="true" aria-controls="bolum-<?= e($id) ?>-govde">
                <span class="ls-bolum__ok"><?= ikon('asagi', 16) ?></span>
                <?php if ($koleksiyonKipi): ?><span class="ls-bolum__dosya-ikon"><?= ikon($bolum['ikon'], 16) ?></span><?php endif; ?>
                <span data-bolum-ad><?= e($bolum['ad']) ?></span>
            </button>
        </h2>
        <span class="sayac"><span data-sayac><?= count($satirlar) ?></span><span class="gorsel-gizli"> not</span></span>
        <?php if (!$koleksiyonKipi): ?>
        <button type="button" class="dugme dugme--ikon dugme--hayalet ls-bolum__arti" data-bolum-arti
                aria-label="<?= e($bolum['ad']) ?> bölümüne not ekle"><?= ikon('arti', 18) ?></button>
        <button type="button" class="dugme dugme--ikon dugme--hayalet ls-bolum__daha" data-bolum-panel data-duzenle
                popovertarget="panel-bolum" aria-label="<?= e($bolum['ad']) ?> bölümünü düzenle"><?= ikon('daha', 18) ?></button>
        <?php endif; ?>
    </header>

    <div class="ls-bolum__govde" id="bolum-<?= e($id) ?>-govde">
        <?php if (!$koleksiyonKipi): ?>
        <form class="ls-ekle" data-bolum-ekle hidden>
            <label class="gorsel-gizli" for="ekle-<?= e($id) ?>"><?= e($bolum['ad']) ?> bölümüne not</label>
            <input type="text" class="girdi" id="ekle-<?= e($id) ?>" maxlength="80" autocomplete="off"
                   placeholder="Not yaz, Enter ile ekle. Esc vazgeçer.">
        </form>
        <div class="oneri-alani" data-oneri aria-live="polite"></div>
        <?php endif; ?>
        <ul class="ls-liste" data-liste<?= $satirlar ? '' : ' hidden' ?>>
            <?php foreach ($satirlar as [$not, $sira]): ?>
                <?php require __DIR__ . '/liste-satiri.php'; ?>
            <?php endforeach; ?>
        </ul>
        <p class="bos-durum ls-bolum__bos" data-bos<?= $satirlar ? ' hidden' : '' ?>>Bu bölümde not yok.</p>
    </div>
</section>
