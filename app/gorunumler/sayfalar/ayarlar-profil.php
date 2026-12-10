<?php // Beklenen: $girdi (ad), $hatalar, $eposta, $dogrulandi ?>
<div class="ayar-duzen">
    <?= Gorunum::parca('ayarlar-menu', ['aktif' => 'profil']) ?>
    <div class="ayar-icerik">
        <h1 class="sayfa-baslik">Profil</h1>
        <form class="ayar-form" method="post" action="/ayarlar" novalidate>
            <?= Csrf::alan() ?>
            <?= Gorunum::parca('alan', ['ad' => 'ad', 'etiket' => 'Ad', 'deger' => $girdi['ad'] ?? '', 'hata' => $hatalar['ad'] ?? null,
                'yardim' => 'Ad e-postalarda ve selamlamalarda görünür. Boş bırakabilirsin.', 'otomatik' => 'name', 'uzunluk' => 60]) ?>
            <button type="submit" class="dugme dugme--birincil">Kaydet</button>
        </form>
        <section class="ayar-bolum" aria-labelledby="ap-eposta">
            <h2 id="ap-eposta">E-posta adresi</h2>
            <p><strong><?= e($eposta) ?></strong> <?= $dogrulandi ? '<span class="soluk">(doğrulandı)</span>' : '<span class="soluk">(henüz doğrulanmadı)</span>' ?></p>
            <p><a class="tek-baglanti" href="/ayarlar/guvenlik#eposta-degistir">E-posta adresini değiştir</a></p>
        </section>
    </div>
</div>
