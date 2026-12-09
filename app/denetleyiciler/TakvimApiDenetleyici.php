<?php
// GET /api/takvim?baslangic=Y-m-d&bitis=Y-m-d&listeler=1,2 — aralıkla kesişen ana tarihli notlar. İş modelde (Takvim).

class TakvimApiDenetleyici extends ApiDenetleyici
{
    public function listele(): void
    {
        $this->yap(function () {
            $bas = $this->gun('baslangic');
            $bit = $this->gun('bitis');
            if ($bit < $bas) {
                throw new DogrulamaHatasi('Bitiş, başlangıçtan önce olamaz.', ['bitis' => 'Bitiş, başlangıçtan önce olamaz.'], 422);
            }
            $gun = (new DateTimeImmutable($bas))->diff(new DateTimeImmutable($bit))->days + 1;
            if ($gun > Takvim::EN_COK_GUN) {
                $m = 'Aralık en çok ' . Takvim::EN_COK_GUN . ' gün olabilir.';
                throw new DogrulamaHatasi($m, ['bitis' => $m], 422);
            }
            return Takvim::notlar($this->kullaniciId(), $this->saatDilimi(), $bas, $bit, $this->listeler());
        });
    }

    /** Zorunlu 'Y-m-d' sorgu parametresi (1970-2100 arası gerçek bir gün). */
    private function gun(string $ad): string
    {
        $d = $_GET[$ad] ?? null;
        if (is_string($d) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $e)
            && checkdate((int) $e[2], (int) $e[3], (int) $e[1]) && $e[1] >= 1970 && $e[1] <= 2100) {
            return $d;
        }
        throw new DogrulamaHatasi("$ad geçerli bir gün olmalı (GGGG-AA-GG).", [$ad => 'Geçersiz tarih.'], 422);
    }

    /** `listeler=1,2`: yalnızca bu listeler. Yoksa null (hepsi). Başkasının liste id'si sonucu etkilemez (not zaten kullanıcıya göre süzülür). */
    private function listeler(): ?array
    {
        if (!isset($_GET['listeler'])) {
            return null;
        }
        $ham = $_GET['listeler'];
        $parcalar = is_string($ham) && $ham !== '' ? explode(',', $ham) : [];
        if (count($parcalar) > 200) {
            throw new DogrulamaHatasi('Çok fazla liste seçildi.', ['listeler' => 'Çok fazla liste seçildi.'], 422);
        }
        $idler = [];
        foreach ($parcalar as $p) {
            if (!ctype_digit($p) || (int) $p < 1) {
                throw new DogrulamaHatasi('listeler virgülle ayrılmış liste numaraları olmalı.', ['listeler' => 'Geçersiz liste.'], 422);
            }
            $idler[] = (int) $p;
        }
        return array_values(array_unique($idler));
    }
}
