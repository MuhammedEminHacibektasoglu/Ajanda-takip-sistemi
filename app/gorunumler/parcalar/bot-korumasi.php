<?php
// Kayıt ve şifremi unuttum formlarına bot koruması alanları. Beklenen: $form ('kayit' | 'unuttum')
?>
<div class="bal-kupu" aria-hidden="true">
    <label for="alan-bos-birak-x">Bu alanı boş bırakın</label>
    <input type="text" id="alan-bos-birak-x" name="<?= e(BotKorumasi::BAL_KUPU) ?>" value="" tabindex="-1" autocomplete="off">
</div>
<input type="hidden" name="<?= e(BotKorumasi::DAMGA) ?>" value="<?= e(BotKorumasi::damga($form)) ?>">
<?php if (Recaptcha::acikMi()): ?>
    <div class="alan">
        <div class="g-recaptcha" data-sitekey="<?= e(Recaptcha::siteAnahtari()) ?>"></div>
        <p class="alan__yardim">Bu form Google reCAPTCHA ile korunur; Google'ın
            <a href="https://policies.google.com/privacy" target="_blank" rel="noopener">Gizlilik Politikası</a> ve
            <a href="https://policies.google.com/terms" target="_blank" rel="noopener">Hizmet Şartları</a> geçerlidir.
            <span class="gorsel-gizli">(Bağlantılar yeni sekmede açılır.)</span></p>
    </div>
    <noscript><p class="bildirim bildirim--hata">Bu formu göndermek için JavaScript'in açık olması gerekir.</p></noscript>
    <script src="https://www.google.com/recaptcha/api.js?hl=tr" async defer></script>
<?php endif; ?>
