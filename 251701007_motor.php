<?php
// Öğrenci No: 251701007 (Oyun No: 701007)
declare(strict_types=1);

function adim(array $s, string $a): array {
    if ($s['bitti']) {
        return $s;
    }

    if ($a === 'M') {
        if ($s['gunluk_musteri'] >= 5) {
            return $s;
        }

        $s['musteri_sira']++;
        $s['gunluk_musteri']++;

        $alici = musteri((int)$s['no'], (int)$s['musteri_sira']);
        $secim = $alici['urun'];
        $baslik = $s['urunler'][$secim]['ad'];
        $satirBasi = "👤 {$alici['ad']} ({$alici['tip']}, bütçe {$alici['butce']} TL) {$baslik} istiyor";

        $gerekenAdet = $s['yogunluk'] ? 2 : 1;
        $s['yogunluk'] = false;

        if ($s['elektrik'] > 0) {
            $s['elektrik']--;
            $s['memnuniyet'] = max(0, $s['memnuniyet'] - 8);
            $s['seri'] = 0;
            $s['gunluk_ret']++;
            $s['log'][] = "{$satirBasi} → Satış yok";
        } elseif ($s['urunler'][$secim]['stok'] < $gerekenAdet) {
            $s['memnuniyet'] = max(0, $s['memnuniyet'] - 4);
            $s['seri'] = 0;
            $s['gunluk_ret']++;
            $s['log'][] = "{$satirBasi} → Satış yok";
        } else {
            $tutar = $s['urunler'][$secim]['fiyat'] * $gerekenAdet;

            if ($alici['tip'] === 'Öğrenci' || $alici['tip'] === 'Burslu Öğrenci') {
                $tutar -= intdiv($tutar * 5, 100);
            }

            if ($alici['butce'] < $tutar) {
                $s['memnuniyet'] = max(0, $s['memnuniyet'] - 3);
                $s['seri'] = 0;
                $s['gunluk_ret']++;
                $s['ret_sayac'][$secim]++;

                if ($s['ret_sayac'][$secim] >= 2) {
                    $s['urunler'][$secim]['fiyat'] -= intdiv($s['urunler'][$secim]['fiyat'], 10);
                    $s['ret_sayac'][$secim] = 0;
                }

                $s['log'][] = "{$satirBasi} → Satış yok";
            } else {
                $s['urunler'][$secim]['stok'] -= $gerekenAdet;
                $s['kasa'] += $tutar;
                $s['memnuniyet'] = min(100, $s['memnuniyet'] + 2);
                $s['ret_sayac'][$secim] = 0;
                $s['seri']++;

                if ($s['seri'] >= 3) {
                    $s['kasa'] += 10;
                    $s['seri'] = 0;
                }

                if ($s['urunler'][$secim]['stok'] <= 3 && !$s['zam'][$secim]) {
                    $s['urunler'][$secim]['fiyat'] += 5;
                    $s['zam'][$secim] = true;
                }

                $s['log'][] = "{$satirBasi} → Satış: {$gerekenAdet} adet";
            }
        }

        $olayTuru = olay((int)$s['no'], (int)$s['musteri_sira']);
        if ($olayTuru === 'elektrik') {
            $s['elektrik'] = 1;
            $s['log'][] = '⚡ Elektrik kesintisi';
        } elseif ($olayTuru === 'yogunluk') {
            $s['yogunluk'] = true;
            $s['log'][] = '👥 Öğle yoğunluğu';
        } elseif ($olayTuru === 'tedarik') {
            $enFazlaKod = null;
            $enFazlaMiktar = -1;
            foreach ($s['urunler'] as $kod => $bilgi) {
                if ($bilgi['stok'] > $enFazlaMiktar) {
                    $enFazlaMiktar = $bilgi['stok'];
                    $enFazlaKod = $kod;
                }
            }
            if ($enFazlaKod !== null) {
                $s['urunler'][$enFazlaKod]['stok'] = max(0, $s['urunler'][$enFazlaKod]['stok'] - 2);
            }
            $s['log'][] = '📦 Tedarik sorunu';
        } elseif ($olayTuru === 'bahsis') {
            $s['kasa'] += ($s['memnuniyet'] >= 80) ? 20 : 5;
            $s['log'][] = '😊 Memnun müşteri';
        }

        if ($s['memnuniyet'] <= 0) {
            $s['bitti'] = true;
            $s['kazandi'] = false;
        }

        return $s;
    }

    if ($a === 'G') {
        if ($s['gunluk_musteri'] < 5) {
            return $s;
        }

        $kapanan = $s['gun'];
        $s['kasa'] -= 50 + ($kapanan * 10);

        if ($s['gunluk_ret'] === 0) {
            $s['memnuniyet'] = min(100, $s['memnuniyet'] + 3);
        } elseif ($s['gunluk_ret'] >= 2) {
            $s['memnuniyet'] = max(0, $s['memnuniyet'] - 5);
        }

        $s['urunler']['tost']['stok'] -= intdiv($s['urunler']['tost']['stok'], 2);
        $s['urunler']['hamburger']['stok'] -= intdiv($s['urunler']['hamburger']['stok'], 2);

        $s['gunluk_musteri'] = 0;
        $s['gunluk_ret'] = 0;
        $s['seri'] = 0;
        $s['elektrik'] = 0;
        $s['yogunluk'] = false;
        $s['log'][] = "🌙 Gün {$kapanan} kapandı";

        if ($s['kasa'] < 0 || $s['memnuniyet'] <= 0) {
            $s['bitti'] = true;
            $s['kazandi'] = false;
        } elseif ($s['gun'] >= 5) {
            $s['bitti'] = true;
            $s['kazandi'] = ($s['kasa'] >= 1000 && $s['memnuniyet'] >= 60);
        } else {
            $s['gun']++;
        }

        return $s;
    }

    if (preg_match('/^T-([a-z]+)-(\d+)$/', $a, $m) === 1) {
        $secim = $m[1];
        $talepAdet = (int)$m[2];

        if (!isset($s['urunler'][$secim]) || $talepAdet <= 0) {
            return $s;
        }

        $alisFiyat = $s['urunler'][$secim]['fiyat'] * 2;
        if ($talepAdet >= 5) {
            $alisFiyat = intdiv($alisFiyat * 80, 100);
        }

        $alinabilen = $alisFiyat > 0 ? min($talepAdet, max(0, intdiv($s['kasa'], $alisFiyat))) : 0;
        $s['urunler'][$secim]['stok'] += $alinabilen;
        $s['kasa'] -= $alinabilen * $alisFiyat;
        $s['log'][] = "🚚 {$s['urunler'][$secim]['ad']} tedarik: {$alinabilen} adet";

        return $s;
    }

    return $s;
}