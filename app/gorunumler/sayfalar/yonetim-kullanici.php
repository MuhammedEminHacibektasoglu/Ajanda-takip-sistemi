<?php
// Beklenen: $k (hesap + istatistik), $kendisi, $girisler, $kayitlar, $tz
// Eylemler POST + CSRF; her biri JS'in açtığı onay penceresinden (<dialog>) gönderilir. Kurallar sunucudadır.
$ist = $k['istatistik'];
$adres = '/yonetim/kullanicilar/' . (int) $k['id'];
$yonetici = $k['rol'] === 'yonetici';
$askida = $k['durum'] === 'askida';
$korunur = $k['site_sahibi'] && !$kendisi;
$boyut = $ist['yukleme_bayt'] >= 1048576 ? number_format($ist['yukleme_bayt'] / 1048576, 1, ',', '.') . ' MB' : number_format($ist['yukleme_bayt'] / 1024, 0, ',', '.') . ' KB';
?>
<nav aria-label="Konum" class="ekmek"><a href="/yonetim/kullanicilar">Kullanıcılar</a> <span aria-hidden="true">/</span> <span aria-current="page"><?= e($k['eposta']) ?></span></nav>
<h1 class="sayfa-baslik yonetim-baslik"><?= e($k['eposta']) ?>
    <span class="rozet"><?= $k['site_sahibi'] ? 'Site sahibi' : ($yonetici ? 'Yönetici' : 'Kullanıcı') ?></span>
    <span class="rozet <?= $askida ? 'rozet--uyari' : '' ?>"><?= $askida ? 'Askıda' : 'Aktif' ?></span>
</h1>
<?= Gorunum::parca('yonetim-menu', ['yonetimSayfa' => 'kullanicilar']) ?>

<div class="yonetim-izgara">
<section class="kart" aria-labelledby="yk-bilgi">
    <h2 id="yk-bilgi">Bilgiler</h2>
    <dl class="bilgi-liste">
        <dt>Ad</dt><dd><?= $k['ad'] !== '' ? e($k['ad']) : '<span class="soluk">—</span>' ?></dd>
        <dt>E-posta doğrulandı</dt><dd><?= $k['eposta_dogrulandi'] ? 'Evet' : 'Hayır' ?></dd>
        <dt>Saat dilimi</dt><dd><?= e($k['saat_dilimi']) ?></dd>
        <dt>Kayıt tarihi</dt><dd><?= e(EklentiBicim::zamanMetni($k['olusturma'], $tz)) ?></dd>
        <dt>Son giriş</dt><dd><?= $k['son_giris'] ? e(EklentiBicim::zamanMetni($k['son_giris'], $tz)) : 'Hiç girmedi' ?></dd>
    </dl>
</section>

<section class="kart" aria-labelledby="yk-ist">
    <h2 id="yk-ist">Kullanım</h2>
    <dl class="bilgi-liste">
        <dt>Görev</dt><dd><?= (int) $ist['notlar'] ?><?= $ist['copte'] ? ' (+ ' . (int) $ist['copte'] . ' çöpte)' : '' ?></dd>
        <dt>Liste</dt><dd><?= (int) $ist['listeler'] ?></dd>
        <dt>Şablon</dt><dd><?= (int) $ist['sablonlar'] ?></dd>
        <dt>Yüklenen dosya</dt><dd><?= (int) $ist['yuklemeler'] ?> (<?= e($boyut) ?>)</dd>
    </dl>
</section>
</div>

<section class="kart" aria-labelledby="yk-eylem">
    <h2 id="yk-eylem">Eylemler</h2>
    <?php if ($kendisi): ?>
        <p class="soluk">Bu sizin hesabınız: kendinizi askıya alamaz, yetkinizi alamaz ya da hesabınızı buradan silemezsiniz.</p>
    <?php elseif ($korunur): ?>
        <p class="soluk">Site sahibi başka bir yönetici tarafından askıya alınamaz, yetkisi alınamaz ve silinemez.</p>
    <?php endif; ?>
    <div class="yonetim-eylemler">
        <?php if (!$kendisi && !$korunur && !$askida): ?>
            <button type="button" class="dugme dugme--ikincil" data-pencere-ac="pencere-askiya">Askıya al</button>
        <?php elseif (!$kendisi && $askida): ?>
            <button type="button" class="dugme dugme--ikincil" data-pencere-ac="pencere-etkinlestir">Etkinleştir</button>
        <?php endif; ?>
        <?php if (!$yonetici && !$askida): ?>
            <button type="button" class="dugme dugme--ikincil" data-pencere-ac="pencere-yonetici-yap">Yönetici yap</button>
        <?php elseif ($yonetici && !$kendisi && !$korunur): ?>
            <button type="button" class="dugme dugme--ikincil" data-pencere-ac="pencere-yetkiyi-al">Yetkiyi al</button>
        <?php endif; ?>
        <?php if (!$k['eposta_dogrulandi']): ?>
            <button type="button" class="dugme dugme--ikincil" data-pencere-ac="pencere-dogrulama">Doğrulama e-postasını yeniden gönder</button>
        <?php endif; ?>
        <?php if (!$kendisi && !$korunur): ?>
            <button type="button" class="dugme dugme--tehlike" data-pencere-ac="pencere-sil">Hesabı sil</button>
        <?php endif; ?>
    </div>
    <p class="alan__yardim">Son aktif yönetici askıya alınamaz, yetkisi alınamaz ve silinemez.</p>
</section>

<section class="kart" aria-labelledby="yk-giris">
    <h2 id="yk-giris">Son giriş denemeleri</h2>
    <?php if (!$girisler): ?>
        <p class="soluk">Kayıtlı deneme yok.</p>
    <?php else: ?>
    <div class="tablo-sar" role="region" aria-label="Son giriş denemeleri (yatay kaydırılabilir)" tabindex="0">
        <table class="tablo">
            <caption class="gorsel-gizli">Bu hesabın son <?= count($girisler) ?> giriş denemesi</caption>
            <thead><tr><th scope="col">Zaman</th><th scope="col">Sonuç</th><th scope="col">IP (kısaltılmış)</th></tr></thead>
            <tbody>
            <?php foreach ($girisler as $g): ?>
                <tr>
                    <th scope="row"><?= e(EklentiBicim::zamanMetni($g['zaman'], $tz)) ?></th>
                    <td><span class="rozet <?= $g['basarili'] ? '' : 'rozet--uyari' ?>"><?= $g['basarili'] ? 'Başarılı' : 'Başarısız' ?></span></td>
                    <td><?= e(YonetimKullanici::ipKisalt($g['ip'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<section class="kart" aria-labelledby="yk-kayit">
    <h2 id="yk-kayit">Bu hesapla ilgili yönetim kayıtları</h2>
    <?= Gorunum::parca('yonetim-kayit-tablosu', ['kayitlar' => $kayitlar, 'tz' => $tz, 'hedefSutunu' => false]) ?>
</section>

<?php /* Onay pencereleri. Odak "Vazgeç"te açılır (autofocus), Esc kapatır. */ ?>
<?php
$pencere = function (string $id, string $baslik, string $eylem, string $dugme, string $govde, string $dugmeSinifi = 'dugme--birincil') use ($adres): void { ?>
<dialog class="pencere" id="<?= e($id) ?>" aria-labelledby="<?= e($id) ?>-baslik">
    <h2 id="<?= e($id) ?>-baslik"><?= e($baslik) ?></h2>
    <form method="post" action="<?= e($adres . '/' . $eylem) ?>">
        <?= Csrf::alan() ?>
        <?= $govde ?>
        <div class="pencere__eylemler">
            <button type="button" class="dugme dugme--ikincil" data-pencere-kapat autofocus>Vazgeç</button>
            <button type="submit" class="dugme <?= e($dugmeSinifi) ?>"<?= $id === 'pencere-sil' ? ' data-onay-gerekli' : '' ?>><?= e($dugme) ?></button>
        </div>
    </form>
</dialog>
<?php };
$kisa = e($k['eposta']);
$pencere('pencere-askiya', 'Hesabı askıya al', 'askiya-al', 'Askıya al',
    '<p><strong>' . $kisa . '</strong> hesabı askıya alınır; açık oturumları bir sonraki istekte düşer ve giriş yapamaz. Kullanıcıya e-posta gider.</p>'
    . '<div class="alan"><label for="gerekce">Gerekçe (isteğe bağlı, e-postaya eklenir)</label>'
    . '<textarea class="girdi" id="gerekce" name="gerekce" rows="3" maxlength="500"></textarea></div>', 'dugme--tehlike-dolu');
$pencere('pencere-etkinlestir', 'Hesabı etkinleştir', 'etkinlestir', 'Etkinleştir',
    '<p><strong>' . $kisa . '</strong> hesabı yeniden etkinleştirilir; kullanıcı giriş yapabilir.</p>');
$pencere('pencere-yonetici-yap', 'Yönetici yap', 'yonetici-yap', 'Yönetici yap',
    '<p><strong>' . $kisa . '</strong> tüm kullanıcıları yönetebilen bir yönetici olur.</p>');
$pencere('pencere-yetkiyi-al', 'Yönetici yetkisini al', 'yetkiyi-al', 'Yetkiyi al',
    '<p><strong>' . $kisa . '</strong> artık yönetim paneline giremez.</p>', 'dugme--tehlike-dolu');
$pencere('pencere-dogrulama', 'Doğrulama e-postasını yeniden gönder', 'dogrulama-gonder', 'Gönder',
    '<p><strong>' . $kisa . '</strong> adresine yeni bir doğrulama bağlantısı gönderilir.</p>');
$pencere('pencere-sil', 'Hesabı kalıcı olarak sil', 'sil', 'Evet, kalıcı sil',
    '<p>Hesap; tüm görevleri, listeleri, şablonları ve yüklenen dosyalarıyla <strong>geri alınamaz</strong> biçimde silinir.</p>'
    . '<div class="alan"><label for="onay-eposta">Onaylamak için hesabın e-posta adresini yazın: <strong data-onay-hedef>' . $kisa . '</strong></label>'
    . '<input class="girdi" type="text" id="onay-eposta" name="onay_eposta" autocomplete="off" spellcheck="false" autocapitalize="none" data-onay-girdi></div>', 'dugme--tehlike-dolu');
