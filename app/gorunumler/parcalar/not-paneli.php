<?php
// Not ayrıntı paneli kabuğu (sağdan açılan). Doldurma ve kaydetme public/assets/js/not-paneli.js'tedir.
// Sabit kipte (kur({sabit:true}); ≥1280px, görev sayfalarında ≥1100px) açık panel içeriğin yanında yer kaplar, rol 'complementary' olur; seçili görev yokken gizlidir.
// JS bu kabuğu <body>'nin sonuna taşır: açıkken ana yerleşim (menü + içerik) inert yapılabilsin diye.
?>
<aside class="np" id="not-paneli" role="dialog" aria-modal="false" aria-labelledby="np-ust-baslik" tabindex="-1" hidden>
    <header class="np__ust">
        <h2 id="np-ust-baslik" class="np__etiket">Görev Ayrıntısı</h2>
        <button type="button" class="ikon-dugme" id="np-kapat" aria-label="Paneli kapat"><?= ikon('kapat', 24) ?></button>
    </header>

    <div class="np__govde">
        <p id="np-yukleniyor" class="soluk">Yükleniyor…</p>
        <p id="np-hata" class="bildirim bildirim--hata" role="alert" hidden></p>

        <div id="np-icerik" hidden>
            <div class="np__bar">
                <label class="np__tamam"><input type="checkbox" id="np-tamamlandi" aria-label="Tamamlandı"></label>
                <span class="np__ayrac" aria-hidden="true"></span>
                <button type="button" id="np-zaman" class="np__zaman" aria-haspopup="dialog" aria-expanded="false" aria-controls="np-zaman-kutu"></button>
                <div id="np-zaman-kutu" class="np__kutu" role="dialog" aria-label="Zaman" hidden>
                    <ul id="np-zaman-satir" class="eklenti-liste"></ul>
                    <div id="np-tekrar" class="np__tekrar" hidden>
                        <p id="np-tekrar-durum" class="soluk" hidden></p>
                        <button type="button" id="np-tekrar-uzat" class="dugme dugme--ikincil" aria-expanded="false" aria-controls="np-tekrar-alan" hidden>Tekrarı uzat</button>
                        <button type="button" id="np-tekrar-bitir" class="dugme dugme--ikincil" hidden>Tekrarı bitir</button>
                        <div id="np-tekrar-secim" class="np__tekrar-alan">
                            <label for="np-tekrar-siklik">Tekrar</label>
                            <select id="np-tekrar-siklik" class="girdi">
                                <option value="">Tekrarlanmaz</option>
                                <option value="gun">Her gün</option>
                                <option value="hafta">Her hafta</option>
                                <option value="iki_hafta">İki haftada bir</option>
                                <option value="ay">Her ay</option>
                            </select>
                        </div>
                        <div id="np-tekrar-alan" class="np__tekrar-alan" hidden>
                            <label for="np-tekrar-son">Son tarih</label>
                            <input type="date" id="np-tekrar-son" class="girdi" aria-describedby="np-tekrar-bilgi">
                            <p id="np-tekrar-bilgi" class="soluk" role="status"></p>
                            <button type="button" id="np-tekrar-olustur" class="dugme dugme--birincil">Görevleri oluştur</button>
                        </div>
                    </div>
                </div>
                <button type="button" id="np-hat-dugme" class="ikon-dugme np__hat-dugme" aria-haspopup="dialog" aria-expanded="false" aria-controls="np-hat-kutu" title="Hatırlatıcı"><?= ikon('zil', 20) ?><span id="np-hat-sayi" class="np__hat-sayi" aria-hidden="true" hidden></span></button>
                <div id="np-hat-kutu" class="np__kutu" role="dialog" aria-label="Hatırlatıcı" hidden>
                    <fieldset class="np__hat-grup" id="np-hatirlatici" aria-describedby="np-hatirlatici-yardim">
                        <legend class="gorsel-gizli">Görevin zamanından ne kadar önce hatırlatılsın (en çok <?= (int) Hatirlatici::EN_COK ?>)</legend>
                        <?php foreach (Hatirlatici::SECENEKLER as $dk): ?>
                            <label class="np__hat" data-gun="<?= in_array($dk, Hatirlatici::GUN_SECENEKLERI, true) ? '1' : '0' ?>"><input type="checkbox" value="<?= (int) $dk ?>"><span data-ad="<?= e(Hatirlatici::secenekAdi($dk)) ?>" data-saatsiz-ad="<?= e(Hatirlatici::secenekAdi($dk, true)) ?>"><?= e(Hatirlatici::secenekAdi($dk)) ?></span></label>
                        <?php endforeach; ?>
                    </fieldset>
                    <p id="np-hatirlatici-yardim" class="alan__yardim"></p>
                </div>
                <button type="button" id="np-onemli" class="onemli-dugme np__onem" data-onem="0" aria-haspopup="menu" aria-expanded="false" aria-label="Önem: Yok"><?= ikon('bayrak', 18) ?></button>
            </div>

            <label class="gorsel-gizli" for="np-baslik">Başlık</label>
            <input type="text" id="np-baslik" class="np__baslik" maxlength="120" autocomplete="off" aria-describedby="np-baslik-hata">
            <p id="np-baslik-hata" class="alan__hata" role="alert" hidden></p>

            <div class="np__yer">
                <label class="gorsel-gizli" for="np-liste">Liste</label><select id="np-liste" class="girdi"></select>
                <span aria-hidden="true">›</span>
                <label class="gorsel-gizli" for="np-bolum">Bölüm</label><select id="np-bolum" class="girdi"></select>
            </div>

            <div id="np-etiketler" class="etiket-alan"></div>

            <section aria-labelledby="np-eklentiler-baslik" class="np__eklentiler">
                <h3 id="np-eklentiler-baslik" class="gorsel-gizli">Eklentiler</h3>
                <ul id="np-eklentiler" class="eklenti-liste"></ul>
                <button type="button" id="np-eklenti-ekle" class="eklenti-ekle-dugme" aria-haspopup="listbox" aria-expanded="false">
                    <?= ikon('arti', 18) ?><span>Eklenti ekle</span>
                </button>
            </section>

            <div class="np__alt">
                <a class="dugme dugme--ikincil" id="np-sablon-yap" href="/asistan/sablon/yeni">Bu görevi şablon yap</a>
                <span class="soluk np__olusturma"><span class="gorsel-gizli">Oluşturulma: </span><span id="np-olusturma"></span></span>
                <button type="button" id="np-cope-at" class="dugme dugme--tehlike np__cop" aria-label="Çöpe at" title="Çöpe at"><?= ikon('cop', 18) ?></button>
            </div>
        </div>
    </div>
    <div id="np-bildirim" class="np__bildirim" role="status" aria-live="polite"></div>
</aside>
<div class="np-ortu" id="np-ortu" hidden></div>
