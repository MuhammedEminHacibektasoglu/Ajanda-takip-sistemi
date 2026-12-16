<?php
// Denetim kaydı tablosu. Beklenen: $kayitlar, $tz, $hedefSutunu (bool)
if (!$kayitlar): ?>
    <p class="bos-durum">Henüz kayıt yok.</p>
<?php return; endif; ?>
<div class="tablo-sar" role="region" aria-label="Yönetim kayıtları (yatay kaydırılabilir)" tabindex="0">
    <table class="tablo">
        <caption class="gorsel-gizli">Yönetim kayıtları, en yeni üstte</caption>
        <thead>
            <tr>
                <th scope="col">Zaman</th>
                <th scope="col">Yönetici</th>
                <th scope="col">İşlem</th>
                <?php if ($hedefSutunu): ?><th scope="col">Hedef</th><?php endif; ?>
                <th scope="col">Ayrıntı</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($kayitlar as $k): $a = $k['ayrinti']; ?>
            <tr>
                <th scope="row"><?= e(EklentiBicim::zamanMetni($k['zaman'], $tz)) ?></th>
                <td><?= e($k['islem'] === 'otomatik_sil' ? 'Sistem' : ($a['yonetici_eposta'] ?? '—')) ?></td>
                <td><?= e(YonetimKaydi::ISLEMLER[$k['islem']] ?? $k['islem']) ?></td>
                <?php if ($hedefSutunu): ?>
                    <td>
                        <?php if ($k['hedef_kullanici_id']): ?>
                            <a href="/yonetim/kullanicilar/<?= (int) $k['hedef_kullanici_id'] ?>"><?= e($a['hedef_eposta'] ?? '') ?></a>
                        <?php else: ?>
                            <?= e($a['hedef_eposta'] ?? '—') ?> <span class="soluk">(silindi)</span>
                        <?php endif; ?>
                    </td>
                <?php endif; ?>
                <td>
                    <?php
                    $parcalar = [];
                    if (!empty($a['gerekce'])) { $parcalar[] = 'Gerekçe: ' . $a['gerekce']; }
                    if (isset($a['not_sayisi'])) { $parcalar[] = $a['not_sayisi'] . ' görev, ' . ($a['yukleme_sayisi'] ?? 0) . ' dosya silindi'; }
                    if (array_key_exists('gitti', $a)) { $parcalar[] = $a['gitti'] ? 'Gönderildi' : 'Gönderilemedi'; }
                    echo $parcalar ? e(implode(' · ', $parcalar)) : '<span class="soluk">—</span>';
                    ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
