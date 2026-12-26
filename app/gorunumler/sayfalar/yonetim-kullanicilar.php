<?php
// Beklenen: $ozet, $sonuc (satirlar, toplam, sayfa, sayfa_sayisi, suz), $tz
$suz = $sonuc['suz'];
$sayfaAdresi = function (array $degis) use ($suz, $sonuc): string {
    $q = array_merge(['q' => $suz['q'], 'rol' => $suz['rol'], 'durum' => $suz['durum'], 'sirala' => $suz['sirala'], 'yon' => $suz['yon'], 'sayfa' => $sonuc['sayfa']], $degis);
    return '/yonetim/kullanicilar?' . http_build_query(array_filter($q, fn($v) => $v !== '' && $v !== null));
};
// Sıralanabilir başlık: aynı sütuna basınca yön döner
$baslikSutunlari = ['eposta' => 'E-posta', 'kayit' => 'Kayıt tarihi', 'giris' => 'Son giriş'];
$sirali = fn(string $anahtar, string $yazi) => '<a href="' . e($sayfaAdresi(['sirala' => $anahtar, 'yon' => $suz['sirala'] === $anahtar && $suz['yon'] === 'asc' ? 'desc' : 'asc', 'sayfa' => 1])) . '">' . e($yazi) . '</a>';
$ariaSirala = fn(string $anahtar) => $suz['sirala'] === $anahtar ? ($suz['yon'] === 'asc' ? 'ascending' : 'descending') : 'none';
$filtreVar = $suz['q'] !== '' || $suz['rol'] !== '' || $suz['durum'] !== '';
?>
<h1 class="sayfa-baslik">Yönetim</h1>
<?= Gorunum::parca('yonetim-menu', ['yonetimSayfa' => 'kullanicilar']) ?>

<section aria-label="Özet">
    <ul class="ozet-kartlar">
        <li class="kart"><span class="ozet-kartlar__sayi"><?= (int) $ozet['toplam'] ?></span><span class="soluk">Toplam kullanıcı</span></li>
        <li class="kart"><span class="ozet-kartlar__sayi"><?= (int) $ozet['yeni7'] ?></span><span class="soluk">Son 7 günde kayıt</span></li>
        <li class="kart"><span class="ozet-kartlar__sayi"><?= (int) $ozet['askida'] ?></span><span class="soluk">Askıda</span></li>
        <li class="kart"><span class="ozet-kartlar__sayi"><?= (int) $ozet['yonetici'] ?></span><span class="soluk">Yönetici</span></li>
    </ul>
</section>

<form class="yonetim-suzgec" method="get" action="/yonetim/kullanicilar" role="search" aria-label="Kullanıcı ara ve süz">
    <div class="alan">
        <label for="ys-q">E-posta ya da ad</label>
        <input class="girdi" type="search" id="ys-q" name="q" value="<?= e($suz['q']) ?>" maxlength="100">
    </div>
    <div class="alan">
        <label for="ys-rol">Rol</label>
        <select class="girdi" id="ys-rol" name="rol">
            <option value="">Tümü</option>
            <option value="kullanici" <?= $suz['rol'] === 'kullanici' ? 'selected' : '' ?>>Kullanıcı</option>
            <option value="yonetici" <?= $suz['rol'] === 'yonetici' ? 'selected' : '' ?>>Yönetici</option>
        </select>
    </div>
    <div class="alan">
        <label for="ys-durum">Durum</label>
        <select class="girdi" id="ys-durum" name="durum">
            <option value="">Tümü</option>
            <option value="aktif" <?= $suz['durum'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
            <option value="askida" <?= $suz['durum'] === 'askida' ? 'selected' : '' ?>>Askıda</option>
        </select>
    </div>
    <input type="hidden" name="sirala" value="<?= e($suz['sirala']) ?>">
    <input type="hidden" name="yon" value="<?= e($suz['yon']) ?>">
    <div class="yonetim-suzgec__eylem">
        <button type="submit" class="dugme dugme--birincil">Ara</button>
        <?php if ($filtreVar): ?><a class="dugme dugme--ikincil" href="/yonetim/kullanicilar">Temizle</a><?php endif; ?>
    </div>
</form>

<p class="soluk" role="status"><?= (int) $sonuc['toplam'] ?> kullanıcı<?= $filtreVar ? ' bulundu' : '' ?>.</p>

<?php if (!$sonuc['satirlar']): ?>
    <p class="kart">Bu süzgece uyan kullanıcı yok.</p>
<?php else: ?>
<div class="tablo-sar" role="region" aria-label="Kullanıcı tablosu (yatay kaydırılabilir)" tabindex="0">
    <table class="tablo">
        <caption class="gorsel-gizli">Kullanıcılar: <?= (int) $sonuc['toplam'] ?> kayıt, sayfa <?= (int) $sonuc['sayfa'] ?> / <?= (int) $sonuc['sayfa_sayisi'] ?></caption>
        <thead>
            <tr>
                <th scope="col" aria-sort="<?= $ariaSirala('eposta') ?>"><?= $sirali('eposta', 'E-posta') ?></th>
                <th scope="col">Ad</th>
                <th scope="col">Rol</th>
                <th scope="col">Durum</th>
                <th scope="col">E-posta doğrulandı</th>
                <th scope="col" aria-sort="<?= $ariaSirala('kayit') ?>"><?= $sirali('kayit', 'Kayıt tarihi') ?></th>
                <th scope="col" aria-sort="<?= $ariaSirala('giris') ?>"><?= $sirali('giris', 'Son giriş') ?></th>
                <th scope="col" class="tablo__sayi">Görev</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($sonuc['satirlar'] as $k): ?>
            <tr>
                <th scope="row"><a href="/yonetim/kullanicilar/<?= (int) $k['id'] ?>"><?= e($k['eposta']) ?></a></th>
                <td><?= $k['ad'] !== '' ? e($k['ad']) : '<span class="soluk">—</span>' ?></td>
                <td><span class="rozet"><?= $k['site_sahibi'] ? 'Site sahibi' : ($k['rol'] === 'yonetici' ? 'Yönetici' : 'Kullanıcı') ?></span></td>
                <td><span class="rozet <?= $k['durum'] === 'askida' ? 'rozet--uyari' : '' ?>"><?= $k['durum'] === 'askida' ? 'Askıda' : 'Aktif' ?></span></td>
                <td><?= $k['eposta_dogrulandi'] ? 'Evet' : '<span class="rozet rozet--uyari">Hayır</span>' ?></td>
                <td><?= e(EklentiBicim::zamanMetni($k['olusturma'], $tz)) ?></td>
                <td><?= $k['son_giris'] ? e(EklentiBicim::zamanMetni($k['son_giris'], $tz)) : '<span class="soluk">Hiç girmedi</span>' ?></td>
                <td class="tablo__sayi"><?= (int) $k['not_sayisi'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($sonuc['sayfa_sayisi'] > 1): ?>
<nav class="sayfalama" aria-label="Sayfalar">
    <?php if ($sonuc['sayfa'] > 1): ?><a class="dugme dugme--ikincil" href="<?= e($sayfaAdresi(['sayfa' => $sonuc['sayfa'] - 1])) ?>" rel="prev">Önceki</a><?php endif; ?>
    <span>Sayfa <?= (int) $sonuc['sayfa'] ?> / <?= (int) $sonuc['sayfa_sayisi'] ?></span>
    <?php if ($sonuc['sayfa'] < $sonuc['sayfa_sayisi']): ?><a class="dugme dugme--ikincil" href="<?= e($sayfaAdresi(['sayfa' => $sonuc['sayfa'] + 1])) ?>" rel="next">Sonraki</a><?php endif; ?>
</nav>
<?php endif; ?>
<?php endif; ?>
