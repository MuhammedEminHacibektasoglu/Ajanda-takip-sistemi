<?php
// Hesabı ve kullanıcının her şeyini siler. Tek çekirdek: Ayarlar ("hesabımı sil") ve Yönetim paneli ("kullanıcıyı sil") ikisi de buradan geçer.
//
// Kilit: tüm yönetici satırları + hedef (+ işlemi yapan yönetici) id sırasıyla FOR UPDATE; böylece iki yönetici aynı anda kendini/birbirini
// silip sistemi aktif yöneticisiz bırakamaz ve kilit sırası herkeste aynı olduğundan kilitlenme riski azalır.
// Son yönetici kuralı: hedef AKTİF yönetici ve aktif yönetici sayısı ≤ 1 ise silinmez (askıdaki yöneticiler sayılmaz, çünkü giriş yapamazlar).
// Sıra (MySQL 5.7 FK sırası, belgeler/teknik-borc.md): önce kopya şablonlar (kaynak_sablon_id dolu), sonra tüm şablonlar, giriş denemeleri,
// en son kullanıcı satırı (notlar, listeler, eklentiler, yüklemeler, bildirimler vb. CASCADE ile gider).
// Denetim kaydı aynı transaction'da yazılır; disk dosyaları (depo/yuklemeler) transaction BİTİNCE silinir (geri alınırsa satır ile dosya tutarlı kalır).

class HesapSilme
{
    /** Hedef aktif yönetici mi ve tek aktif yönetici mi? (Silinemez; arayüz uyarısı için, kesin denetim sil() içinde kilitle yapılır.) */
    public static function sonYoneticiMi(int $kullaniciId): bool
    {
        $s = Veritabani::baglan()->prepare("SELECT rol, durum FROM kullanicilar WHERE id = ?");
        $s->execute([$kullaniciId]);
        $k = $s->fetch();
        if (!$k || $k['rol'] !== 'yonetici' || $k['durum'] !== 'aktif') {
            return false;
        }
        return (int) Veritabani::baglan()->query("SELECT COUNT(*) FROM kullanicilar WHERE rol = 'yonetici' AND durum = 'aktif'")->fetchColumn() <= 1;
    }

    /**
     * @param int|null    $yoneticiId   yönetim panelinden silen yönetici (null: kullanıcı kendini Ayarlar'dan siliyor)
     * @param string|null $onayEposta   verilirse hedefin e-postasıyla (büyük/küçük harf duyarsız) uyuşmalı (yönetim paneli onayı)
     * @param string|null $otomatikSinir cron "doğrulanmamış hesap temizliği" (UTC 'Y-m-d H:i:s' sınır tarihi): denetim kaydı 'otomatik_sil' olur (yönetici yok).
     *                                  Kilit alındıktan sonra satır yeniden denetlenir (rol kullanici, doğrulanmamış, sınırdan eski); koşul bozulmuşsa
     *                                  (seçimle silme arasında doğrulandı vb.) hiçbir şey silinmez, denetim kaydı yazılmaz ve ['atlandi' => true] döner.
     * @return array{not_sayisi:int, yukleme_sayisi:int, eposta:string, ad:string} silinen hesabın özeti (e-posta bildirimi için)
     * @throws DogrulamaHatasi 403 yönetici yetkisi kalmamış · 404 kullanıcı yok · 409 son aktif yönetici ya da site sahibi · 422 onay e-postası uyuşmuyor
     */
    public static function sil(int $hedefId, ?int $yoneticiId = null, ?string $onayEposta = null, ?string $otomatikSinir = null): array
    {
        $sonuc = Veritabani::islem(function () use ($hedefId, $yoneticiId, $onayEposta, $otomatikSinir): array {
            $pdo = Veritabani::baglan();
            $s = $pdo->prepare("SELECT id, eposta, ad, rol, site_sahibi, durum, eposta_dogrulandi, olusturma FROM kullanicilar WHERE rol = 'yonetici' OR id IN (?, ?) ORDER BY id FOR UPDATE");
            $s->execute([$hedefId, $yoneticiId ?? $hedefId]);
            $satirlar = [];
            foreach ($s->fetchAll() as $r) {
                $satirlar[(int) $r['id']] = $r;
            }
            $yonetici = null;
            if ($yoneticiId !== null) {
                $yonetici = $satirlar[$yoneticiId] ?? null;
                if ($yonetici === null || $yonetici['rol'] !== 'yonetici' || $yonetici['durum'] !== 'aktif') {
                    throw new DogrulamaHatasi('Bu işlem için yönetici yetkiniz kalmadı.', [], 403);
                }
            }
            $hedef = $satirlar[$hedefId] ?? null;
            if ($hedef === null) {
                throw new DogrulamaHatasi('Kullanıcı bulunamadı.', [], 404);
            }
            if ($otomatikSinir !== null
                && ($hedef['rol'] !== 'kullanici' || (int) $hedef['eposta_dogrulandi'] !== 0 || (string) $hedef['olusturma'] >= $otomatikSinir)) {
                return ['atlandi' => true];
            }
            if ($hedef['site_sahibi'] && $yoneticiId !== null) {
                throw new DogrulamaHatasi('Site sahibinin hesabı silinemez.', [], 409);
            }
            if ($hedef['rol'] === 'yonetici' && $hedef['durum'] === 'aktif'
                && count(array_filter($satirlar, fn($r) => $r['rol'] === 'yonetici' && $r['durum'] === 'aktif')) <= 1) {
                throw new DogrulamaHatasi('Sistemdeki son aktif yönetici hesabı silinemez. Önce başka bir kullanıcıya yönetici yetkisi ver.', [], 409);
            }
            if ($onayEposta !== null && epostaNormallestir($onayEposta) !== epostaNormallestir($hedef['eposta'])) {
                throw new DogrulamaHatasi('Yazdığınız e-posta adresi hesapla uyuşmuyor; hesap silinmedi.', ['onay_eposta' => 'E-posta adresi uyuşmuyor.'], 422);
            }

            $y = $pdo->prepare('SELECT depo_adi FROM yuklemeler WHERE kullanici_id = ?');
            $y->execute([$hedefId]);
            $adlar = $y->fetchAll(PDO::FETCH_COLUMN);
            $notSayisi = (int) self::say('SELECT COUNT(*) FROM notlar WHERE kullanici_id = ?', $hedefId);

            // Denetim kaydı: yönetici silerse 'sil'; kullanıcı kendini silerse 'kendini_sil' (yonetici_id = kendisi; silinince FK onu NULL yapar,
            // kim olduğu ayrıntıdaki e-postada kalır). Kayıt kullanıcı satırından ÖNCE yazılır.
            YonetimKaydi::yaz($yonetici ?? $hedef, $hedef, $otomatikSinir !== null ? 'otomatik_sil' : ($yonetici !== null ? 'sil' : 'kendini_sil'),
                ['not_sayisi' => $notSayisi, 'yukleme_sayisi' => count($adlar)] + ($otomatikSinir !== null ? ['neden' => 'dogrulanmamis_hesap'] : []));

            $pdo->prepare('DELETE FROM asistan_sablonlari WHERE kullanici_id = ? AND kaynak_sablon_id IS NOT NULL')->execute([$hedefId]);
            $pdo->prepare('DELETE FROM asistan_sablonlari WHERE kullanici_id = ?')->execute([$hedefId]);
            $pdo->prepare('DELETE FROM giris_denemeleri WHERE eposta = ?')->execute([epostaNormallestir($hedef['eposta'])]);
            $pdo->prepare('DELETE FROM kullanicilar WHERE id = ?')->execute([$hedefId]);
            return [
                'not_sayisi' => $notSayisi, 'yukleme_sayisi' => count($adlar), 'eposta' => $hedef['eposta'], 'ad' => (string) $hedef['ad'],
                'depo_adlari' => $adlar,
            ];
        });
        if (!empty($sonuc['atlandi'])) {
            return $sonuc;
        }
        Yukleme::dosyalariSil($sonuc['depo_adlari']);
        unset($sonuc['depo_adlari']);
        return $sonuc;
    }

    private static function say(string $sql, int $kullaniciId): int
    {
        $s = Veritabani::baglan()->prepare($sql);
        $s->execute([$kullaniciId]);
        return (int) $s->fetchColumn();
    }
}
