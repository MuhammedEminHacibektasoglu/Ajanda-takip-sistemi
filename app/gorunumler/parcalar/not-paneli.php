<?php
// Not ayrıntı paneli kabuğu (sağdan açılan). Doldurma ve kaydetme public/assets/js/not-paneli.js'tedir.
// Sabit kipte (kur({sabit:true}); ≥1280px, görev sayfalarında ≥1100px) panel sağda hep görünür, rol 'complementary' olur; seçili görev yokken #np-bos görünür.
// JS bu kabuğu <body>'nin sonuna taşır: açıkken ana yerleşim (menü + içerik) inert yapılabilsin diye.
?>
<aside class="np" id="not-paneli" role="dialog" aria-modal="false" aria-labelledby="np-ust-baslik" tabindex="-1" hidden>
    <header class="np__ust">
        <h2 id="np-ust-baslik" class="np__etiket">Görev Ayrıntısı</h2>
        <button type="button" class="ikon-dugme" id="np-kapat" aria-label="Paneli kapat"><?= ikon('kapat', 24) ?></button>
    </header>

    <div class="np__govde">
        <div id="np-bos" class="bos-durum np__bos" hidden>
            <p><?= e($bosMetin ?? 'Ayrıntılarını görmek için bir görev seçin.') ?></p>
        </div>
        <p id="np-yukleniyor" class="soluk">Yükleniyor…</p>
        <p id="np-hata" class="bildirim bildirim--hata" role="alert" hidden></p>

        <div id="np-icerik" hidden>
            <label class="gorsel-gizli" for="np-baslik">Başlık</label>
            <input type="text" id="np-baslik" class="np__baslik" maxlength="120" autocomplete="off" aria-describedby="np-baslik-hata">
            <p id="np-baslik-hata" class="alan__hata" role="alert" hidden></p>

            <div class="np__satir">
                <label class="np__tamam"><input type="checkbox" id="np-tamamlandi"><span>Tamamlandı</span></label>
                <button type="button" id="np-onemli" class="onemli-dugme" data-onem="0" aria-label="Önem yok. Değiştirmek için basın"><?= ikon('bayrak', 18) ?>Önem yok</button>
            </div>

            <div class="np__alanlar">
                <div class="np__alan"><label for="np-liste">Liste</label><select id="np-liste" class="girdi"></select></div>
                <div class="np__alan"><label for="np-bolum">Bölüm</label><select id="np-bolum" class="girdi"></select></div>
            </div>

            <section aria-labelledby="np-eklentiler-baslik" class="np__eklentiler">
                <h3 id="np-eklentiler-baslik" class="np__alt-baslik">Eklentiler</h3>
                <ul id="np-eklentiler" class="eklenti-liste"></ul>
                <button type="button" id="np-eklenti-ekle" class="eklenti-ekle-dugme" aria-haspopup="listbox" aria-expanded="false">
                    <?= ikon('arti', 18) ?><span>Eklenti ekle</span>
                </button>
            </section>

            <section aria-labelledby="np-hatirlatici-baslik" class="np__hatirlatici">
                <h3 id="np-hatirlatici-baslik" class="np__alt-baslik">Hatırlatıcı</h3>
                <fieldset class="np__hat-grup" id="np-hatirlatici" aria-describedby="np-hatirlatici-yardim">
                    <legend class="gorsel-gizli">Görevin zamanından ne kadar önce hatırlatılsın (en çok <?= (int) Hatirlatici::EN_COK ?>)</legend>
                    <?php foreach (Hatirlatici::SECENEKLER as $dk): ?>
                        <label class="np__hat" data-gun="<?= in_array($dk, Hatirlatici::GUN_SECENEKLERI, true) ? '1' : '0' ?>"><input type="checkbox" value="<?= (int) $dk ?>"><span data-ad="<?= e(Hatirlatici::secenekAdi($dk)) ?>" data-saatsiz-ad="<?= e(Hatirlatici::secenekAdi($dk, true)) ?>"><?= e(Hatirlatici::secenekAdi($dk)) ?></span></label>
                    <?php endforeach; ?>
                </fieldset>
                <p id="np-hatirlatici-yardim" class="alan__yardim"></p>
            </section>

            <p class="soluk np__olusturma">Oluşturulma: <span id="np-olusturma"></span></p>
            <div class="np__eylemler">
                <a class="dugme dugme--ikincil" id="np-sablon-yap" href="/asistan/sablon/yeni">Bu görevi şablon yap</a>
                <button type="button" id="np-cope-at" class="dugme dugme--tehlike"><?= ikon('cop', 18) ?><span>Çöpe at</span></button>
            </div>
        </div>
    </div>
    <div id="np-bildirim" class="np__bildirim" role="status" aria-live="polite"></div>
</aside>
<div class="np-ortu" id="np-ortu" hidden></div>
