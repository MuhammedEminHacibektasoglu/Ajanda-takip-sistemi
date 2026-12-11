<?php
// Beklenen: $girdi (ad, eposta). İsteğe bağlı: $hatalar, $formHatasi, $kabul
$hatalar ??= [];
$formHatasi ??= null;
$kabul ??= false;
?>
<h1 class="sayfa-baslik">Hesap aç</h1>
<form class="kart kart--form" method="post" action="/kayit" novalidate>
    <?= Csrf::alan() ?>
    <?= Gorunum::parca('form-hatasi', ['formHatasi' => $formHatasi]) ?>
    <?= Gorunum::parca('alan', ['ad' => 'ad', 'etiket' => 'Ad (isteğe bağlı)', 'deger' => $girdi['ad'],
        'hata' => $hatalar['ad'] ?? null, 'otomatik' => 'name', 'uzunluk' => 80]) ?>
    <?= Gorunum::parca('alan', ['ad' => 'eposta', 'etiket' => 'E-posta', 'tip' => 'email', 'deger' => $girdi['eposta'],
        'hata' => $hatalar['eposta'] ?? null, 'otomatik' => 'email', 'zorunlu' => true, 'uzunluk' => 190]) ?>
    <?= Gorunum::parca('alan', ['ad' => 'sifre', 'etiket' => 'Şifre', 'tip' => 'password', 'yardim' => 'En az 8 karakter.',
        'hata' => $hatalar['sifre'] ?? null, 'otomatik' => 'new-password', 'zorunlu' => true]) ?>
    <?= Gorunum::parca('alan', ['ad' => 'sifre_tekrar', 'etiket' => 'Şifre (tekrar)', 'tip' => 'password',
        'hata' => $hatalar['sifre_tekrar'] ?? null, 'otomatik' => 'new-password', 'zorunlu' => true]) ?>

    <p class="kayit-uyari" role="note"><strong>Bu site bir üniversite ders projesidir.</strong> Verilerinin güvenliği garanti edilmez; önemli ya da hassas bilgi girme.</p>
    <div class="alan">
        <label class="onay" for="alan-kabul">
            <input type="checkbox" id="alan-kabul" name="kabul" value="1" required <?= $kabul ? 'checked' : '' ?>
                <?= isset($hatalar['kabul']) ? 'aria-invalid="true" aria-describedby="alan-kabul-hata"' : '' ?>>
            <span>
                <a href="/kullanim-sartlari" target="_blank" rel="noopener">Kullanım şartlarını (ders projesi, garanti yok)</a> ve
                <a href="/kvkk" target="_blank" rel="noopener">KVKK aydınlatma metnini</a>
                okudum, kabul ediyorum.
                <span class="gorsel-gizli">(Bağlantılar yeni sekmede açılır.)</span>
            </span>
        </label>
        <?php if (isset($hatalar['kabul'])): ?>
            <p class="alan__hata" id="alan-kabul-hata"><?= e($hatalar['kabul']) ?></p>
        <?php endif; ?>
    </div>

    <?= Gorunum::parca('bot-korumasi', ['form' => 'kayit']) ?>
    <button type="submit" class="dugme dugme--birincil dugme--tam">Hesap aç</button>
    <p class="form-baglantilar">Zaten hesabın var mı? <a href="/giris">Giriş yap</a></p>
</form>
