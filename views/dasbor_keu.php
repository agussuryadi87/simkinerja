<?php
require_once APP_ROOT . '/lib/dasbor.php';
$dk = dsb_keu_format();
$taDiminta = (string) ($_GET['ta'] ?? '');
$taK = in_array($taDiminta, RAPB_TAHUN_AKADEMIK, true) ? $taDiminta : $dk['ta'];
$kk = $dk['perTa'][$taK];
$tk = $kk['total'];
$selisih = $tk['pend'] - $tk['bel'];
$terisi = count($kk['baris']);
$semuaProdi = count(RAPB_PRODI);
$persen = static function (float $a, float $b): float {
    return $b > 0 ? $a / $b * 100 : 0.0;
};
$angkaPersen = static function (float $a, float $b): string {
    return $b > 0 ? angka($a / $b * 100, 1) . '%' : '0%';
};

$namaGrup = [];
$urutPend = [];
$urutBel = [];
foreach (RAPB_PENDAPATAN as $g) {
    $namaGrup[$g[0]] = $g[2];
    $urutPend[] = $g[0];
}
foreach (RAPB_BELANJA as $b) {
    if ($b[0] === 'g') {
        $namaGrup[$b[1]] = $b[3];
        $urutBel[] = $b[1];
    }
}
$jumlahGrup = [];
$perProdi = [];
foreach (RAPB_PRODI as $kode => $info) {
    $data = rapb_data_prodi($taK, $kode);
    $ada = $data && !empty($data['nilai']);
    $baris = ['kode' => $kode, 'nama' => $info['nama'], 'fakultas' => $info['fakultas'], 'ada' => $ada, 'pend' => 0.0, 'rpend' => 0.0, 'bel' => 0.0, 'rbel' => 0.0];
    if ($ada) {
        $grup = rapb_hitung_grup($data);
        foreach ($grup as $gk => $nilai) {
            $jumlahGrup[$gk] = ($jumlahGrup[$gk] ?? 0) + $nilai['jumlah'];
        }
        $p = rapb_jumlah_grup($grup, RAPB_KELOMPOK_TOTAL['pendapatan']);
        $bl = rapb_jumlah_grup($grup, RAPB_KELOMPOK_TOTAL['belanja']);
        $baris = array_merge($baris, ['pend' => $p['jumlah'], 'rpend' => $p['realisasi'], 'bel' => $bl['jumlah'], 'rbel' => $bl['realisasi']]);
    }
    $perProdi[] = $baris;
}
usort($perProdi, static function ($a, $b) { return [$b['ada'], $b['bel']] <=> [$a['ada'], $a['bel']]; });

$warnaPend = ['#0f7a52', '#2468d8', '#d97a12', '#6a4ce2', '#0f8a8a'];
$irisanPend = [];
foreach ($urutPend as $i => $gk) {
    $irisanPend[] = [$namaGrup[$gk], (int) round($jumlahGrup[$gk] ?? 0), $warnaPend[$i % 5]];
}
$belanja = [];
foreach ($urutBel as $gk) {
    if (($jumlahGrup[$gk] ?? 0) > 0) {
        $belanja[] = [$namaGrup[$gk], $jumlahGrup[$gk]];
    }
}
usort($belanja, static function ($a, $b) { return $b[1] <=> $a[1]; });
$barisBelanja = array_map(static function ($x) use ($tk, $angkaPersen) { return [$x[0], $x[1], dsb_rp($x[1]), $angkaPersen($x[1], $tk['bel']) . ' dari belanja']; }, array_slice($belanja, 0, 6));

$labelTa = array_map('rapb_ta_label', RAPB_TAHUN_AKADEMIK);
$seriPend = array_map(static function ($t) use ($dk) { return $dk['perTa'][$t]['total']['pend']; }, RAPB_TAHUN_AKADEMIK);
$seriBel = array_map(static function ($t) use ($dk) { return $dk['perTa'][$t]['total']['bel']; }, RAPB_TAHUN_AKADEMIK);

$cincin = static function (float $p, string $warna): string {
    $r = 52;
    $k = 2 * M_PI * $r;
    $isi = max(0, min(100, $p)) / 100 * $k;
    return '<svg viewBox="0 0 130 130" aria-hidden="true"><circle cx="65" cy="65" r="' . $r . '" class="jalur"/><circle cx="65" cy="65" r="' . $r . '" class="isi" stroke="' . $warna . '" stroke-dasharray="' . round($isi, 2) . ' ' . round($k, 2) . '" transform="rotate(-90 65 65)"/></svg>';
};
?>
<?= dsb_muat() ?>
<div class="dsb dkeu">
  <section class="dkeu-puncak">
    <div class="dkeu-puncak-kepala">
      <div><span>Dashboard Keuangan</span><h2>Tahun Anggaran <?= e(rapb_ta_label($taK)) ?></h2></div>
      <form method="get" class="no-cetak"><input type="hidden" name="h" value="rapb">
        <select name="ta" data-auto-kirim data-tanpa-cari aria-label="Tahun anggaran"><?php foreach (RAPB_TAHUN_AKADEMIK as $t): ?><option value="<?= e($t) ?>"<?= $t === $taK ? ' selected' : '' ?>><?= e(rapb_ta_label($t)) ?></option><?php endforeach; ?></select></form>
    </div>
    <div class="dkeu-puncak-angka">
      <div><span>Anggaran pendapatan</span><b><?= e(dsb_rp($tk['pend'])) ?></b><small>Realisasi <?= e(dsb_rp($tk['rpend'])) ?></small></div>
      <div><span>Anggaran belanja</span><b><?= e(dsb_rp($tk['bel'])) ?></b><small>Realisasi <?= e(dsb_rp($tk['rbel'])) ?></small></div>
      <div><span><?= $selisih < 0 ? 'Defisit' : 'Surplus' ?> anggaran</span><b class="<?= $selisih < 0 ? 'minus' : 'plus' ?>"><?= e(($selisih < 0 ? '− ' : '') . dsb_rp(abs($selisih))) ?></b><small>Pendapatan dikurangi belanja</small></div>
      <div><span>Pengisian RAPB</span><b><?= $terisi ?> <i>/ <?= $semuaProdi ?></i></b><small>program studi</small></div>
    </div>
  </section>

  <div class="dsb-tiga">
    <section class="dsb-kartu dkeu-serap">
      <header class="dsb-kepala"><div><h3>Realisasi pendapatan</h3></div></header>
      <div class="dkeu-cincin"><?= $cincin($persen($tk['rpend'], $tk['pend']), '#0f7a52') ?><span><b><?= e($angkaPersen($tk['rpend'], $tk['pend'])) ?></b><small>tercapai</small></span></div>
      <dl><dt>Sudah diterima</dt><dd><?= e(dsb_rp($tk['rpend'])) ?></dd><dt>Belum diterima</dt><dd><?= e(dsb_rp(max(0, $tk['pend'] - $tk['rpend']))) ?></dd></dl>
    </section>
    <section class="dsb-kartu dkeu-serap">
      <header class="dsb-kepala"><div><h3>Serapan belanja</h3></div></header>
      <div class="dkeu-cincin"><?= $cincin($persen($tk['rbel'], $tk['bel']), '#2468d8') ?><span><b><?= e($angkaPersen($tk['rbel'], $tk['bel'])) ?></b><small>terserap</small></span></div>
      <dl><dt>Sudah dibelanjakan</dt><dd><?= e(dsb_rp($tk['rbel'])) ?></dd><dt>Sisa anggaran</dt><dd><?= e(dsb_rp(max(0, $tk['bel'] - $tk['rbel']))) ?></dd></dl>
    </section>
    <section class="dsb-kartu dkeu-serap">
      <header class="dsb-kepala"><div><h3>Audit independen</h3></div></header>
      <div class="dkeu-cincin"><?= $cincin($persen($dk['temuan'] - $dk['temuanBuka'], $dk['temuan']), '#6a4ce2') ?><span><b><?= angka($dk['temuan'] - $dk['temuanBuka']) ?>/<?= angka($dk['temuan']) ?></b><small>temuan selesai</small></span></div>
      <dl><dt>Laporan audit</dt><dd><?= angka($dk['auditJumlah']) ?> (<?= angka($dk['auditSelesai']) ?> selesai)</dd><dt>Temuan terbuka</dt><dd><?= angka($dk['temuanBuka']) ?></dd></dl>
    </section>
  </div>

  <div class="dsb-dua">
    <?= dsb_kartu('Tren pendapatan dan belanja', array_sum($seriPend) + array_sum($seriBel) > 0 ? dsb_kolom($labelTa, [['Pendapatan', '#0f7a52', $seriPend], ['Belanja', '#2468d8', $seriBel]], ['uang' => true, 'kepala' => 'Tahun anggaran', 'aria' => 'Anggaran pendapatan dan belanja per tahun']) : dsb_kosong('Belum ada data RAPB')) ?>
    <?= dsb_kartu('Audit per tahun buku', $dk['audit'] ? dsb_audit($dk['audit']) : dsb_kosong('Belum ada data audit')) ?>
  </div>

  <div class="dsb-dua">
    <?= dsb_kartu('Belanja terbesar menurut kelompok', $barisBelanja ? dsb_batang($barisBelanja) : dsb_kosong('Belum ada anggaran belanja')) ?>
    <?= dsb_kartu('Sumber pendapatan', array_sum(array_column($irisanPend, 1)) > 0 ? '<div class="dkeu-sumber">' . dsb_pita('Komposisi anggaran (Rp)', $irisanPend) . '</div>' : dsb_kosong('Belum ada anggaran pendapatan')) ?>
  </div>

  <section class="dsb-kartu">
    <header class="dsb-kepala"><div><h3>Ringkasan per program studi</h3></div><a class="dkeu-tautan no-cetak" href="<?= e(url('rapb_upps', ['ta' => $taK])) ?>">Rekap UPPS <?= ikon('kanan', 13) ?></a></header>
    <div class="dkeu-tabel"><table>
      <thead><tr><th>No</th><th>Program studi</th><th>Pendapatan</th><th>Belanja</th><th>Realisasi belanja</th><th>Serapan</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($perProdi as $no => $x): $s = $persen($x['rbel'], $x['bel']); ?>
        <tr>
          <td><?= $no + 1 ?></td>
          <td class="kiri"><a href="<?= e(url('rapb_prodi', ['fakultas' => $x['fakultas'], 'prodi' => $x['kode'], 'ta' => $taK])) ?>"><?= e($x['nama']) ?></a></td>
          <td class="kanan"><?= $x['ada'] ? e('Rp ' . angka($x['pend'])) : '-' ?></td>
          <td class="kanan"><?= $x['ada'] ? e('Rp ' . angka($x['bel'])) : '-' ?></td>
          <td class="kanan"><?= $x['ada'] ? e('Rp ' . angka($x['rbel'])) : '-' ?></td>
          <td class="serap"><span><i style="width:<?= round(min(100, $s), 1) ?>%"></i></span><b><?= $x['ada'] ? e($angkaPersen($x['rbel'], $x['bel'])) : '-' ?></b></td>
          <td><em class="<?= $x['ada'] ? 'ok' : 'belum' ?>"><?= $x['ada'] ? 'Sudah diisi' : 'Belum diisi' ?></em></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><td colspan="2" class="kiri">Jumlah</td><td class="kanan"><?= e('Rp ' . angka($tk['pend'])) ?></td><td class="kanan"><?= e('Rp ' . angka($tk['bel'])) ?></td><td class="kanan"><?= e('Rp ' . angka($tk['rbel'])) ?></td><td class="serap"><span><i style="width:<?= round(min(100, $persen($tk['rbel'], $tk['bel'])), 1) ?>%"></i></span><b><?= e($angkaPersen($tk['rbel'], $tk['bel'])) ?></b></td><td></td></tr></tfoot>
    </table></div>
  </section>
</div>
