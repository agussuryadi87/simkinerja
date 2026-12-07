<?php

function dsb_persen(float $bagian, float $total): string
{
    if ($total <= 0) {
        return '0%';
    }
    $p = $bagian / $total * 100;
    return number_format($p, ($p > 0 && $p < 10) || ($p > 99 && $p < 100) ? 1 : 0, ',', '.') . '%';
}

function dsb_ringkas(float $n): string
{
    foreach ([[1e12, ' T', 2], [1e9, ' M', 2], [1e6, ' jt', 1], [1e3, ' rb', 0]] as [$batas, $satuan, $desimal]) {
        if (abs($n) >= $batas) {
            return angka_ringkas($n / $batas, $desimal) . $satuan;
        }
    }
    return angka($n);
}

function dsb_skala(float $maks, bool $bulat = true): array
{
    $maks = $maks > 0 ? $maks : 1;
    $kasar = $maks * 1.12 / 4;
    $pangkat = 10 ** floor(log10($kasar));
    $langkah = $pangkat * 10;
    foreach ([1, 2, 2.5, 5, 10] as $k) {
        $calon = $k * $pangkat;
        if ($bulat && abs($calon - round($calon)) > 1e-9) {
            continue;
        }
        if ($calon >= $kasar) {
            $langkah = $calon;
            break;
        }
    }
    if ($bulat) {
        $langkah = max(1, round($langkah));
    }
    return [ceil($maks * 1.12 / $langkah) * $langkah, $langkah];
}

function dsb_batang(array $baris): string
{
    $maks = max(array_merge([1], array_column($baris, 1)));
    $s = '<ul class="dsb-batang">';
    foreach ($baris as $b) {
        [$label, $n, $teks, $ket] = $b;
        $s .= '<li' . (empty($b[4]) ? '' : ' style="--b:' . $b[4] . '"') . ' tabindex="0" data-tip="' . e($label . "\n" . $teks . ($ket !== '' ? ' · ' . $ket : '')) . '"><span>' . e($label) . '</span><b>' . e($teks) . '</b>'
            . '<div><i style="width:' . round($n / $maks * 100, 2) . '%' . ($n > 0 ? ';min-width:8px' : '') . '"></i></div>' . ($ket !== '' ? '<small>' . e($ket) . '</small>' : '') . '</li>';
    }
    return $s . '</ul>';
}

function dsb_kolom(array $label, array $seri, array $o = []): string
{
    $tumpuk = !empty($o['tumpuk']);
    $uang = !empty($o['uang']);
    $cara = $o['angka'] ?? ($tumpuk ? 'total' : 'semua');
    $teks = static function (float $v) use ($uang): string { return $uang ? dsb_ringkas($v) : angka($v); };
    $penuh = static function (float $v) use ($uang): string { return $uang ? 'Rp ' . angka($v) : angka($v); };

    $maks = 0.0;
    foreach ($label as $i => $_) {
        $nilai = array_map(static function ($s) use ($i) { return (float) ($s[2][$i] ?? 0); }, $seri);
        $maks = max($maks, $tumpuk ? array_sum($nilai) : max($nilai));
    }
    [$puncak, $langkah] = dsb_skala($maks, !$uang);

    $sumbu = $kisi = '';
    for ($v = 0; $v <= $puncak + $langkah / 2; $v += $langkah) {
        $y = round($v / $puncak * 100, 2);
        $sumbu .= '<span style="bottom:' . $y . '%">' . e($teks($v)) . '</span>';
        $kisi .= '<i class="kisi' . ($v == 0 ? ' dasar' : '') . '" style="bottom:' . $y . '%"></i>';
    }

    $grup = $baris = '';
    foreach ($label as $i => $nama) {
        $tip = [(string) $nama];
        $sel = '';
        $batang = '';
        $total = 0.0;
        foreach ($seri as $k => [$namaSeri, $warna, $nilai]) {
            $v = (float) ($nilai[$i] ?? 0);
            $total += $v;
            $tip[] = $namaSeri . ': ' . $penuh($v);
            $sel .= '<td class="angka">' . e($penuh($v)) . '</td>';
            $tinggi = round($v / $puncak * 100, 2);
            if ($tumpuk) {
                if ($v > 0) {
                    $batang = '<span class="ruas" style="--b:' . $warna . ';height:' . $tinggi . '%"></span>' . $batang;
                }
            } else {
                $berlabel = $cara === 'semua' || ($cara === 'akhir' && ($k === 0 || $i === array_key_last($label)));
                $batang .= '<span class="bt" style="--b:' . $warna . ';height:' . $tinggi . '%' . ($v > 0 ? ';min-height:3px' : '') . '">' . ($berlabel && $v > 0 ? '<em>' . e($teks($v)) . '</em>' : '') . '</span>';
            }
        }
        if ($tumpuk) {
            if (count($seri) > 1) {
                $tip[] = 'Jumlah: ' . $penuh($total);
            }
            $batang = '<span class="tmp">' . ($total > 0 ? '<em style="bottom:' . round($total / $puncak * 100, 2) . '%">' . e($teks($total)) . '</em>' : '') . $batang . '</span>';
        }
        $grup .= '<div class="grup" tabindex="0" data-tip="' . e(implode("\n", $tip)) . '"><div class="isi">' . $batang . '</div><small>' . e((string) $nama) . '</small></div>';
        $baris .= '<tr><td>' . e((string) $nama) . '</td>' . $sel . '</tr>';
    }

    $legenda = $kepalaTabel = '';
    foreach ($seri as [$namaSeri, $warna]) {
        $legenda .= '<li><i style="background:' . $warna . '"></i>' . e($namaSeri) . '</li>';
        $kepalaTabel .= '<th class="angka">' . e($namaSeri) . '</th>';
    }
    return '<div class="dsb-kolom' . (count($label) > 8 ? ' rapat' : '') . ($uang ? ' uang' : '') . '">'
        . (count($seri) > 1 ? '<ul class="dsb-legenda">' . $legenda . '</ul>' : '')
        . '<div class="badan" role="img" aria-label="' . e($o['aria'] ?? 'Grafik kolom') . '"><div class="sumbu">' . $sumbu . '</div><div class="plot">' . $kisi . '<div class="deret">' . $grup . '</div></div></div>'
        . '<details class="dsb-rinci"><summary>Lihat angka</summary><div class="dsb-gulir"><table><thead><tr><th>' . e($o['kepala'] ?? 'Periode') . '</th>' . $kepalaTabel . '</tr></thead><tbody>' . $baris . '</tbody></table></div></details></div>';
}

function dsb_pita(string $judul, array $irisan): string
{
    $total = (float) array_sum(array_column($irisan, 1));
    $pita = $ket = '';
    foreach ($irisan as [$label, $n, $warna]) {
        if ($n > 0) {
            $pita .= '<i style="flex-grow:' . (float) $n . ';background:' . $warna . '" tabindex="0" data-tip="' . e(angka($n) . ' (' . dsb_persen($n, $total) . ")\n" . $label) . '"></i>';
        }
        $ket .= '<li><i style="background:' . $warna . '"></i><span>' . e($label) . '</span><b>' . angka($n) . '</b><em>' . dsb_persen($n, $total) . '</em></li>';
    }
    return '<div class="dsb-pita"><h3>' . e($judul) . '</h3><div class="pita">' . $pita . '</div><ul>' . $ket . '</ul></div>';
}

function dsb_spark(array $v): string
{
    $v = array_values($v);
    if (count($v) < 2) {
        return '';
    }
    $maks = max(1, max($v));
    $n = count($v) - 1;
    $t = [];
    foreach ($v as $i => $nilai) {
        $t[] = round($i / $n * 100, 2) . ' ' . round(31 - $nilai / $maks * 27, 2);
    }
    $j = 'M' . implode('L', $t);
    return '<svg class="dsb-spark" viewBox="0 0 100 34" preserveAspectRatio="none" aria-hidden="true"><path class="isi" d="' . $j . 'L100 34L0 34Z"/><path class="grs" d="' . $j . '" fill="none" vector-effect="non-scaling-stroke"/></svg>';
}

function dsb_meter(float $bagian, float $total): string
{
    return '<span class="dsb-meter"><i style="width:' . ($total > 0 ? round(min(100, $bagian / $total * 100), 1) : 0) . '%' . ($bagian > 0 ? ';min-width:6px' : '') . '"></i></span>';
}

function dsb_prodi(array $prodi): string
{
    $maks = max(array_merge([1], array_map(static function ($p) { return (int) $p['n']; }, $prodi)));
    $s = '<ul class="dsb-prodi"><li class="kepala" aria-hidden="true"><span>Program studi</span><span></span><span class="n">Dosen</span><span class="n">Serdos</span><span class="n">S3</span></li>';
    foreach ($prodi as $p) {
        $n = (int) $p['n'];
        $serdos = (int) $p['serdos'];
        $nama = trim((string) $p['prodi']) === '' ? 'Belum diisi' : (string) $p['prodi'];
        $s .= '<li tabindex="0" data-tip="' . e($nama . "\n" . angka($n) . ' dosen' . "\nTersertifikasi: " . angka($serdos) . ' (' . dsb_persen($serdos, $n) . ")\nBerpendidikan S3: " . angka((int) $p['s3'])) . '">'
            . '<span class="nm">' . e($nama) . '</span><span class="lajur"><span style="width:' . round($n / $maks * 100, 2) . '%">'
            . ($serdos ? '<i class="sudah" style="flex-grow:' . $serdos . '"></i>' : '') . ($n - $serdos ? '<i class="belum" style="flex-grow:' . ($n - $serdos) . '"></i>' : '') . '</span></span>'
            . '<span class="n"><b>' . angka($n) . '</b></span><span class="n">' . angka($serdos) . '</span><span class="n">' . angka((int) $p['s3']) . '</span></li>';
    }
    return $s . '</ul><ul class="dsb-legenda bawah"><li><i class="sudah"></i>Tersertifikasi</li><li><i class="belum"></i>Belum tersertifikasi</li></ul>';
}

function dsb_jad(): array
{
    $per = [];
    foreach (rows("SELECT tahun, COUNT(*) AS n, SUM(tersertifikasi = 1) AS serdos, SUM(pendidikan = 'S3') AS s3 FROM dosen_data GROUP BY tahun ORDER BY tahun") as $r) {
        $per[(int) $r['tahun']] = ['n' => (int) $r['n'], 'serdos' => (int) $r['serdos'], 's3' => (int) $r['s3']];
    }
    $per = array_slice($per, -6, null, true);
    $tahun = $per ? (int) array_key_last($per) : (int) date('Y');
    $kini = $per[$tahun] ?? ['n' => 0, 'serdos' => 0, 's3' => 0];
    $lalu = count($per) > 1 ? array_values($per)[count($per) - 2] : null;

    $jafung = ['Tenaga Pendidik / Belum Jafung' => 0, 'Asisten Ahli' => 0, 'Lektor' => 0, 'Lektor Kepala' => 0, 'Guru Besar' => 0];
    foreach (rows('SELECT jafung, COUNT(*) AS n FROM dosen_data WHERE tahun = ? GROUP BY jafung', [$tahun]) as $r) {
        $jafung[jad_jafung_baku((string) $r['jafung'])] += (int) $r['n'];
    }
    $kelompok = static function (string $kolom) use ($tahun): array {
        $h = [];
        foreach (rows("SELECT $kolom AS k, COUNT(*) AS n FROM dosen_data WHERE tahun = ? GROUP BY $kolom ORDER BY n DESC", [$tahun]) as $r) {
            $h[trim((string) $r['k']) === '' ? 'Belum diisi' : (string) $r['k']] = (int) $r['n'];
        }
        return $h;
    };
    $prodi = rows('SELECT prodi, COUNT(*) AS n, SUM(tersertifikasi = 1) AS serdos, SUM(pendidikan = \'S3\') AS s3 FROM dosen_data WHERE tahun = ? GROUP BY prodi ORDER BY n DESC, prodi', [$tahun]);
    $eligible = ['gb' => 0, 'lk' => 0, 'lektor' => 0];
    foreach (rows('SELECT kategori, COUNT(*) AS n FROM dosen_eligible GROUP BY kategori') as $r) {
        $eligible[$r['kategori']] = (int) $r['n'];
    }
    return ['per' => $per, 'tahun' => $tahun, 'kini' => $kini, 'lalu' => $lalu, 'jafung' => $jafung,
        'pendidikan' => $kelompok('pendidikan'), 'ikatan' => $kelompok('status_dosen'), 'prodi' => $prodi, 'eligible' => $eligible];
}

function dsb_rp(float $n): string
{
    return 'Rp ' . dsb_ringkas($n);
}

function dsb_donat(array $irisan, string $satuan): string
{
    $total = (int) array_sum(array_column($irisan, 1));
    $r = 64;
    $k = 2 * M_PI * $r;
    $busur = $ket = '';
    $geser = 0.0;
    $isi = count(array_filter($irisan, static function ($s) { return $s[1] > 0; }));
    foreach ($irisan as [$label, $n, $warna]) {
        $ket .= '<li' . ($n ? '' : ' class="nol"') . '><i style="background:' . $warna . '"></i><span>' . e($label) . '</span><b>' . angka($n) . '</b><em>' . dsb_persen($n, $total) . '</em></li>';
        if ($n <= 0) {
            continue;
        }
        $panjang = $n / $total * $k;
        $garis = max(0.8, $panjang - ($isi > 1 ? 2.2 : 0));
        $busur .= '<circle class="iris" cx="80" cy="80" r="' . $r . '" stroke="' . $warna . '" stroke-dasharray="' . round($garis, 2) . ' ' . round($k - $garis, 2) . '" stroke-dashoffset="' . round(-$geser, 2)
            . '" tabindex="0" data-tip="' . e(angka($n) . ' ' . $satuan . "\n" . $label . ' · ' . dsb_persen($n, $total)) . '"/>';
        $geser += $panjang;
    }
    return '<div class="dsb-donat"><div class="dsb-donat-gbr"><svg viewBox="0 0 160 160" role="img" aria-label="' . e('Diagram ' . $satuan) . '"><circle class="jalur" cx="80" cy="80" r="' . $r . '"/>'
        . '<g transform="rotate(-90 80 80)">' . $busur . '</g></svg><span><b>' . angka($total) . '</b><small>' . e($satuan) . '</small></span></div><ul>' . $ket . '</ul></div>';
}

function dsb_audit(array $audit): string
{
    $opini = ['wtp' => ['WTP', 'Wajar Tanpa Pengecualian', '#008a17'], 'wdp' => ['WDP', 'Wajar Dengan Pengecualian', '#d98e00'],
        'tmp' => ['TMP', 'Tidak Menyatakan Pendapat', '#dc3c3d'], 'tw' => ['TW', 'Tidak Wajar', '#dc3c3d']];
    $s = '<ol class="dsb-audit">';
    foreach ($audit as $a) {
        [$singkat, $panjang, $warna] = $opini[$a['opini']] ?? ($a['status'] === 'selesai' ? ['Selesai', 'Selesai, opini belum dicatat', '#6a4ce2'] : ['Proses', 'Audit masih berjalan', '#2468d8']);
        $s .= '<li style="--c:' . $warna . '" class="' . ($a['status'] === 'selesai' ? 'selesai' : 'jalan') . '" tabindex="0" data-tip="' . e('Tahun buku ' . $a['tahun'] . "\n" . $panjang . ($a['auditor'] !== '' ? "\nAuditor: " . $a['auditor'] : '')) . '">'
            . '<span>' . (int) $a['tahun'] . '</span><b>' . e($singkat) . '</b><small>' . e($a['status'] === 'selesai' ? 'Selesai' : 'Berjalan') . '</small></li>';
    }
    return $s . '</ol>';
}

function dsb_alur(array $tahap): string
{
    $s = '<ol class="dsb-alur">';
    foreach ($tahap as [$label, $n, $nilai, $ket, $warna, $url]) {
        $s .= '<li style="--c:' . $warna . '" class="' . ($n ? '' : 'nol') . '"><a href="' . e($url) . '"><b>' . angka($n) . '</b><span>' . e($label) . ($ket !== '' ? '<small>' . e($ket) . '</small>' : '') . '</span><em>' . ($nilai > 0 ? e(dsb_rp($nilai)) : '-') . '</em></a></li>';
    }
    return $s . '</ol>';
}

function dsb_aset(): array
{
    $d = ['kondisi' => ['baik' => 0, 'rusak_ringan' => 0, 'rusak_berat' => 0, 'hilang' => 0], 'unit' => 0, 'nilai' => 0.0];
    foreach (rows("SELECT kondisi, COALESCE(SUM(jumlah), 0) AS u, COALESCE(SUM(jumlah * COALESCE(harga, 0)), 0) AS v FROM aset_barang WHERE status = 'aktif' GROUP BY kondisi") as $r) {
        if (isset($d['kondisi'][$r['kondisi']])) {
            $d['kondisi'][$r['kondisi']] = (int) $r['u'];
            $d['unit'] += (int) $r['u'];
            $d['nilai'] += (float) $r['v'];
        }
    }

    $namaKategori = array_column(rows('SELECT kode, nama FROM aset_kategori'), 'nama', 'kode');
    $kat = [];
    foreach (rows("SELECT kategori, COALESCE(SUM(jumlah), 0) AS u, COALESCE(SUM(jumlah * COALESCE(harga, 0)), 0) AS v FROM aset_barang WHERE status = 'aktif' GROUP BY kategori ORDER BY u DESC") as $r) {
        $kat[] = [(string) ($namaKategori[$r['kategori']] ?? ASET_KATEGORI[$r['kategori']] ?? $r['kategori']), (int) $r['u'], (float) $r['v']];
    }
    if (count($kat) > 7) {
        $ekor = array_splice($kat, 6);
        $kat[] = [count($ekor) . ' kategori lain', array_sum(array_column($ekor, 1)), array_sum(array_column($ekor, 2))];
    }
    $d['kategori'] = $kat;

    
    $thn = [];
    $d['tanpaTahun'] = 0;
    foreach (rows("SELECT tahun, COALESCE(SUM(jumlah), 0) AS u FROM aset_barang WHERE status = 'aktif' GROUP BY tahun") as $r) {
        $t = (int) $r['tahun'];
        if ($t < 1950 || $t > (int) date('Y') + 1) {
            $d['tanpaTahun'] += (int) $r['u'];
        } else {
            $thn[$t] = (int) $r['u'];
        }
    }
    $d['perolehan'] = [];
    if ($thn) {
        $akhir = max(array_keys($thn));
        $awal = max(min(array_keys($thn)), $akhir - 11);
        $lama = array_sum(array_filter($thn, static function ($t) use ($awal) { return $t < $awal; }, ARRAY_FILTER_USE_KEY));
        if ($lama) {
            $d['perolehan']['<' . $awal] = $lama;
        }
        for ($t = $awal; $t <= $akhir; $t++) {
            $d['perolehan'][(string) $t] = $thn[$t] ?? 0;
        }
    }

    $d['ruang'] = (int) val('SELECT COUNT(*) FROM aset_ruang WHERE aktif = 1', [], 0);
    $d['ruangTerisi'] = (int) val("SELECT COUNT(DISTINCT r.id) FROM aset_ruang r JOIN aset_barang b ON b.ruang_id = r.id AND b.status = 'aktif' WHERE r.aktif = 1", [], 0);

    $rusak = ['dilaporkan' => 0, 'diproses' => 0, 'selesai' => 0, 'ditolak' => 0];
    $buka = ['sarana' => 0, 'prasarana' => 0];
    foreach (rows('SELECT jenis, status, COUNT(*) AS n FROM aset_kerusakan GROUP BY jenis, status') as $r) {
        $rusak[$r['status']] = ($rusak[$r['status']] ?? 0) + (int) $r['n'];
        if (in_array($r['status'], ['dilaporkan', 'diproses'], true)) {
            $buka[$r['jenis']] = ($buka[$r['jenis']] ?? 0) + (int) $r['n'];
        }
    }
    $d['rusak'] = $rusak;
    $d['rusakBuka'] = $buka;

    $bln = [];
    for ($i = 5; $i >= 0; $i--) {
        $ts = strtotime(date('Y-m-01') . " -$i months");
        $bln[date('Y-m', $ts)] = mb_substr(NAMA_BULAN[(int) date('n', $ts)], 0, 3) . ' ' . date('y', $ts);
    }
    $pb = ['sarana' => array_fill_keys(array_keys($bln), 0), 'prasarana' => array_fill_keys(array_keys($bln), 0)];
    foreach (rows("SELECT DATE_FORMAT(tanggal_lapor, '%Y-%m') AS ym, jenis, COUNT(*) AS n FROM aset_kerusakan WHERE tanggal_lapor >= ? GROUP BY ym, jenis", [array_key_first($bln) . '-01']) as $r) {
        if (isset($pb[$r['jenis']][$r['ym']])) {
            $pb[$r['jenis']][$r['ym']] = (int) $r['n'];
        }
    }
    $d['bulan'] = array_values($bln);
    $d['rusakBulan'] = ['sarana' => array_values($pb['sarana']), 'prasarana' => array_values($pb['prasarana'])];

    
    $alur = [];
    foreach (['diajukan', 'disetujui', 'dibeli', 'diterima', 'ditolak'] as $s) {
        $alur[$s] = ['n' => 0, 'nilai' => 0.0];
    }
    $tambahan = aset_pengajuan_item_tambahan_semua();
    foreach (rows('SELECT * FROM aset_pengajuan') as $p) {
        if (!isset($alur[$p['status']])) {
            continue;
        }
        $nilai = $p['nilai_realisasi'] !== null && in_array($p['status'], ['dibeli', 'diterima'], true)
            ? (float) $p['nilai_realisasi']
            : (float) aset_pengajuan_total_item(aset_pengajuan_semua_item($p, $tambahan));
        $alur[$p['status']]['n']++;
        $alur[$p['status']]['nilai'] += $nilai;
    }
    $d['alur'] = $alur;
    $d['opnameJalan'] = (int) val("SELECT COUNT(*) FROM aset_opname WHERE status = 'berjalan'", [], 0);
    return $d;
}

function dsb_hibah(): array
{
    $semua = hibah_semua();
    $tahun = hibah_kelompok($semua, 'tahun');
    ksort($tahun);
    $d = ['total' => hibah_total($semua), 'label' => [], 'diusulkan' => [], 'disetujui' => [], 'status' => [], 'sumber' => [], 'contoh' => false, 'menunggu' => 0];
    foreach (array_slice($tahun, -6, null, true) as $t => $daftar) {
        $n = hibah_total($daftar);
        $d['label'][] = (string) $t;
        $d['diusulkan'][] = $n['diusulkan'];
        $d['disetujui'][] = $n['disetujui'];
    }
    foreach (array_keys(HIBAH_STATUS) as $s) {
        $d['status'][$s] = 0;
    }
    foreach ($semua as $x) {
        $s = (string) ($x['status'] ?? 'diusulkan');
        $d['status'][$s] = ($d['status'][$s] ?? 0) + 1;
        $d['contoh'] = $d['contoh'] || stripos((string) ($x['keterangan'] ?? ''), '[CONTOH]') !== false;
    }
    $d['menunggu'] = ($d['status']['diusulkan'] ?? 0) + ($d['status']['direview'] ?? 0);
    foreach (hibah_kelompok($semua, 'sumber') as $nama => $daftar) {
        $n = hibah_total($daftar);
        $d['sumber'][] = [(string) $nama === '-' ? 'Belum diisi' : (string) $nama, $n['disetujui'], $n['diusulkan'], $n['jumlah']];
    }
    usort($d['sumber'], static function ($a, $b) { return [$b[1], $b[2]] <=> [$a[1], $a[2]]; });
    if (count($d['sumber']) > 6) {
        $ekor = array_splice($d['sumber'], 5);
        $d['sumber'][] = ['Sumber lainnya', array_sum(array_column($ekor, 1)), array_sum(array_column($ekor, 2)), array_sum(array_column($ekor, 3))];
    }
    return $d;
}

function dsb_muat(): string
{
    $v = static function (string $f): string {
        return base_url($f) . '?v=' . (is_file(APP_ROOT . '/' . $f) ? filemtime(APP_ROOT . '/' . $f) : APP_VER);
    };
    return '<link rel="stylesheet" href="' . e($v('assets/css/dasbor.css')) . '"><script src="' . e($v('assets/js/dasbor.js')) . '" defer></script>';
}

function dsb_kepala(string $judul, string $ikonNama, string $warna, string $url = '', string $teksUrl = ''): string
{
    return '<header class="dsb-bidang" style="--c:' . $warna . '"><span class="lambang">' . ikon($ikonNama, 22) . '</span><div><h2>' . e($judul) . '</h2></div>'
        . ($url !== '' ? '<a class="buka no-cetak" href="' . e($url) . '">' . e($teksUrl) . ' ' . ikon('kanan', 14) . '</a>' : '') . '</header>';
}

function dsb_ubin(array $daftar): string
{
    $s = '<div class="dsb-angka">';
    foreach ($daftar as [$label, $nilai, $ikonNama, $warna, $ket, $gambar, $url]) {
        $s .= '<a class="dsb-kartu dsb-tile" style="--c:' . $warna . '" href="' . e($url) . '"><span class="dsb-tile-atas"><span class="dsb-ikon" style="--c:' . $warna . '">' . ikon($ikonNama, 17) . '</span><span>' . e($label) . '</span></span>'
            . '<strong' . (mb_strlen($nilai) > 9 ? ' class="panjang"' : '') . '>' . e($nilai) . '</strong><span class="dsb-tile-ket">' . $ket . '</span>' . $gambar . '</a>';
    }
    return $s . '</div>';
}

function dsb_kartu(string $judul, string $isi): string
{
    return '<section class="dsb-kartu"><header class="dsb-kepala"><div><h3>' . e($judul) . '</h3></div></header>' . $isi . '</section>';
}

function dsb_kosong(string $teks): string
{
    return '<p class="dsb-kosong">' . ikon('kosong', 30) . e($teks) . '</p>';
}

function dsb_keu_format(): array
{
    $bulan = (int) date('n');
    $tahun = (int) date('Y');
    $kini = $bulan >= 8 ? $tahun . '-' . ($tahun + 1) : ($tahun - 1) . '-' . $tahun;
    $perTa = [];
    foreach (RAPB_TAHUN_AKADEMIK as $ta) {
        $baris = [];
        $total = ['pend' => 0.0, 'rpend' => 0.0, 'bel' => 0.0, 'rbel' => 0.0];
        foreach (RAPB_PRODI as $kode => $info) {
            $data = rapb_data_prodi($ta, $kode);
            if (!$data || empty($data['nilai'])) {
                continue;
            }
            $grup = rapb_hitung_grup($data);
            $p = rapb_jumlah_grup($grup, RAPB_KELOMPOK_TOTAL['pendapatan']);
            $b = rapb_jumlah_grup($grup, RAPB_KELOMPOK_TOTAL['belanja']);
            $baris[] = ['nama' => $info['nama'], 'pend' => $p['jumlah'], 'rpend' => $p['realisasi'], 'bel' => $b['jumlah'], 'rbel' => $b['realisasi']];
            $total['pend'] += $p['jumlah'];
            $total['rpend'] += $p['realisasi'];
            $total['bel'] += $b['jumlah'];
            $total['rbel'] += $b['realisasi'];
        }
        $perTa[$ta] = ['baris' => $baris, 'total' => $total];
    }
    $pilih = in_array($kini, RAPB_TAHUN_AKADEMIK, true) ? $kini : RAPB_TAHUN_AKADEMIK[count(RAPB_TAHUN_AKADEMIK) - 1];
    if (empty($perTa[$pilih]['baris'])) {
        foreach (array_reverse(RAPB_TAHUN_AKADEMIK) as $ta) {
            if (!empty($perTa[$ta]['baris'])) {
                $pilih = $ta;
                break;
            }
        }
    }
    $audit = rows('SELECT tahun, status, opini, auditor FROM keu_audit ORDER BY tahun DESC, id DESC LIMIT 8');
    return [
        'ta' => $pilih,
        'perTa' => $perTa,
        'audit' => array_reverse($audit),
        'auditJumlah' => (int) val('SELECT COUNT(*) FROM keu_audit', [], 0),
        'auditSelesai' => (int) val("SELECT COUNT(*) FROM keu_audit WHERE status = 'selesai'", [], 0),
        'temuan' => (int) val('SELECT COUNT(*) FROM keu_temuan', [], 0),
        'temuanBuka' => (int) val("SELECT COUNT(*) FROM keu_temuan WHERE status <> 'selesai'", [], 0),
    ];
}

function dsb_surat(): array
{
    $daftar = rapat_daftar_terlihat();
    $ids = array_map('intval', array_column($daftar, 'id'));
    $bln = [];
    for ($i = 5; $i >= 0; $i--) {
        $ts = strtotime(date('Y-m-01') . " -$i months");
        $bln[date('Y-m', $ts)] = mb_substr(NAMA_BULAN[(int) date('n', $ts)], 0, 3) . ' ' . date('y', $ts);
    }
    $perBulan = array_fill_keys(array_keys($bln), 0);
    $d = ['jumlah' => count($daftar), 'final' => 0, 'peserta' => 0, 'hadir' => 0, 'foto' => 0, 'berfoto' => 0];
    foreach ($daftar as $r) {
        $ym = substr((string) $r['tanggal'], 0, 7);
        if (isset($perBulan[$ym])) {
            $perBulan[$ym]++;
        }
        $d['final'] += ($r['status'] ?? '') === 'final' ? 1 : 0;
        $d['peserta'] += (int) ($r['jml_peserta'] ?? 0);
        $d['hadir'] += (int) ($r['jml_hadir'] ?? 0);
        $d['foto'] += (int) ($r['jml_dok'] ?? 0);
        $d['berfoto'] += (int) ($r['jml_dok'] ?? 0) > 0 ? 1 : 0;
    }
    $rtl = [];
    if ($ids) {
        foreach (rows('SELECT status, COUNT(*) AS n FROM rapat_rtl WHERE rapat_id IN (' . in_placeholder($ids) . ') GROUP BY status', $ids) as $r) {
            $rtl[(string) $r['status']] = (int) $r['n'];
        }
    }
    $d['rtl'] = $rtl;
    $d['rtlTotal'] = array_sum($rtl);
    $d['rtlSelesai'] = $rtl['selesai'] ?? 0;
    $d['bulan'] = array_values($bln);
    $d['perBulan'] = array_values($perBulan);
    return $d;
}
