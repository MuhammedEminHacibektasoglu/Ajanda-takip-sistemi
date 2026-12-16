<?php // Beklenen: $hatalar, $formHatasi, $sonYonetici ?>
<div class="ayar-duzen">
    <?= Gorunum::parca('ayarlar-menu', ['aktif' => 'hesap']) ?>
    <div class="ayar-icerik">
        <h1 class="sayfa-baslik">Hesap</h1>
        <section class="ayar-bolum" aria-labelledby="hesap-sil">
            <h2 id="hesap-sil">Hesabı sil</h2>
            <p>Hesabını silersen <strong>görevlerin, listelerin, yüklediğin dosyalar, eklenti türlerin ve asistan şablonların kalıcı olarak silinir</strong>. Bu işlem geri alınamaz.</p>
            <?php if ($sonYonetici): ?>
                <p class="bildirim bildirim--bilgi" role="status">Sistemdeki son yönetici sensin; hesabını silmeden önce başka bir kullanıcıya yönetici yetkisi vermelisin.</p>
            <?php endif; ?>
            <?= Gorunum::parca('form-hatasi', ['formHatasi' => $formHatasi]) ?>
            <form class="ayar-form" method="post" action="/ayarlar/hesap-sil" novalidate>
                <?= Csrf::alan() ?>
                <?= Gorunum::parca('alan', ['ad' => 'sifre', 'etiket' => 'Mevcut şifre', 'tip' => 'password',
                    'hata' => $hatalar['sifre'] ?? null, 'otomatik' => 'current-password', 'zorunlu' => true]) ?>
                <div class="alan">
                    <label class="onay-satir"><input type="checkbox" name="onay" value="1" id="alan-onay"
                        <?= isset($hatalar['onay']) ? 'aria-invalid="true" aria-describedby="alan-onay-hata"' : '' ?>><span>Hesabımın ve tüm verilerimin kalıcı olarak silineceğini anlıyorum.</span></label>
                    <?php if (isset($hatalar['onay'])): ?><p class="alan__hata" id="alan-onay-hata"><?= e($hatalar['onay']) ?></p><?php endif; ?>
                </div>
                <button type="submit" class="dugme dugme--tehlike-dolu">Hesabımı sil</button>
            </form>
        </section>
    </div>
</div>
