<?php // Beklenen: $girdi, $hatalar (eposta: alan=>mesaj, sifre: alan=>mesaj), $eposta ?>
<div class="ayar-duzen">
    <?= Gorunum::parca('ayarlar-menu', ['aktif' => 'guvenlik']) ?>
    <div class="ayar-icerik">
        <h1 class="sayfa-baslik">Güvenlik</h1>

        <section class="ayar-bolum" aria-labelledby="eposta-degistir">
            <h2 id="eposta-degistir">E-posta adresini değiştir</h2>
            <p class="soluk">Şu anki adres: <strong><?= e($eposta) ?></strong>. Yeni adrese onay bağlantısı gönderilir; onaylayana kadar eski adres geçerli kalır, eski adrese de bilgi e-postası gider.</p>
            <form class="ayar-form" method="post" action="/ayarlar/eposta" novalidate>
                <?= Csrf::alan() ?>
                <?= Gorunum::parca('alan', ['ad' => 'yeni_eposta', 'etiket' => 'Yeni e-posta adresi', 'tip' => 'email', 'deger' => $girdi['yeni_eposta'] ?? '',
                    'hata' => $hatalar['eposta']['yeni_eposta'] ?? null, 'otomatik' => 'email', 'zorunlu' => true, 'uzunluk' => 190]) ?>
                <?= Gorunum::parca('alan', ['ad' => 'sifre', 'etiket' => 'Mevcut şifre', 'tip' => 'password',
                    'hata' => $hatalar['eposta']['sifre'] ?? null, 'otomatik' => 'current-password', 'zorunlu' => true]) ?>
                <button type="submit" class="dugme dugme--birincil">Onay bağlantısı gönder</button>
            </form>
        </section>

        <section class="ayar-bolum" aria-labelledby="sifre-degistir">
            <h2 id="sifre-degistir">Şifreyi değiştir</h2>
            <p class="soluk">Şifreni değiştirince diğer tüm cihazlardaki oturumların kapanır.</p>
            <form class="ayar-form" method="post" action="/ayarlar/sifre" novalidate>
                <?= Csrf::alan() ?>
                <?= Gorunum::parca('alan', ['ad' => 'mevcut', 'etiket' => 'Mevcut şifre', 'tip' => 'password',
                    'hata' => $hatalar['sifre']['mevcut'] ?? null, 'otomatik' => 'current-password', 'zorunlu' => true]) ?>
                <?= Gorunum::parca('alan', ['ad' => 'yeni', 'etiket' => 'Yeni şifre', 'tip' => 'password', 'yardim' => 'En az 8 karakter.',
                    'hata' => $hatalar['sifre']['yeni'] ?? null, 'otomatik' => 'new-password', 'zorunlu' => true]) ?>
                <?= Gorunum::parca('alan', ['ad' => 'yeni_tekrar', 'etiket' => 'Yeni şifre (tekrar)', 'tip' => 'password',
                    'hata' => $hatalar['sifre']['yeni_tekrar'] ?? null, 'otomatik' => 'new-password', 'zorunlu' => true]) ?>
                <button type="submit" class="dugme dugme--birincil">Şifreyi değiştir</button>
            </form>
        </section>

        <section class="ayar-bolum" aria-labelledby="oturumlar">
            <h2 id="oturumlar">Oturumlar</h2>
            <p class="soluk">Başka cihazlarda ya da tarayıcılarda açık kalan oturumları kapat. Bu oturum açık kalır.</p>
            <form method="post" action="/ayarlar/oturumlar-kapat">
                <?= Csrf::alan() ?>
                <button type="submit" class="dugme dugme--ikincil">Diğer tüm oturumlardan çıkış yap</button>
            </form>
        </section>
    </div>
</div>
