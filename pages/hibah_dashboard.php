<?php
require_once APP_ROOT . '/lib/dasbor.php';
$subjudul = 'Dashboard hibah';
$dh = dsb_hibah();
$th = $dh['total'];
$warnaH = ['diusulkan' => '#2468d8', 'direview' => '#f2a600', 'disetujui' => '#008a17', 'berjalan' => '#6a4ce2', 'selesai' => '#00b894', 'ditolak' => '#dc3c3d'];
$irisanH = [];
foreach (HIBAH_STATUS as $s => $x) {
    $irisanH[] = [$x['label'], $dh['status'][$s] ?? 0, $warnaH[$s]];
}
$sumberH = array_map(static function ($x) { return [$x[0], $x[1], dsb_rp($x[1]), angka($x[3]) . ' usulan · diusulkan ' . dsb_rp($x[2])]; }, $dh['sumber']);
echo hibah_navigasi($h);
?>
<?= dsb_muat() ?>
<div class="dsb">
  <section class="dsb-seksi">
    <?= dsb_kepala('Perencanaan dan Hibah', 'hibah', '#2a9d97', url('hibah'), 'Daftar hibah') ?>
    <?= dsb_ubin([
        ['Usulan hibah', angka($th['jumlah']), 'catatan', '#2a9d97', '<em>' . angka($dh['menunggu']) . '</em> menunggu keputusan', dsb_meter($th['diputuskan'], $th['jumlah']), url('hibah')],
        ['Didanai', angka($th['didanai']), 'centang', '#008a17', '<em>' . dsb_persen($th['didanai'], $th['jumlah']) . '</em> dari usulan', dsb_meter($th['didanai'], $th['jumlah']), url('hibah')],
        ['Dana diusulkan', dsb_rp($th['diusulkan']), 'unggah', '#2468d8', $th['jumlah'] ? 'rata-rata <em>' . e(dsb_rp($th['diusulkan'] / $th['jumlah'])) . '</em>' : 'belum ada usulan', dsb_spark($dh['diusulkan']), url('hibah_rekap')],
        ['Dana disetujui', dsb_rp($th['disetujui']), 'unduh', '#6a4ce2', '<em>' . dsb_persen($th['disetujui'], $th['diusulkan']) . '</em> dari diusulkan', dsb_meter($th['disetujui'], $th['diusulkan']), url('hibah_rekap')],
    ]) ?>
    <div class="dsb-tiga">
      <?= dsb_kartu('Dana hibah per tahun', $dh['label'] ? dsb_kolom($dh['label'], [['Diusulkan', '#2468d8', $dh['diusulkan']], ['Disetujui', '#00a37a', $dh['disetujui']]], ['uang' => true, 'kepala' => 'Tahun', 'aria' => 'Dana hibah diusulkan dan disetujui per tahun']) : dsb_kosong('Belum ada usulan hibah')) ?>
      <?= dsb_kartu('Status usulan', $th['jumlah'] ? dsb_donat($irisanH, 'usulan') : dsb_kosong('Belum ada usulan hibah')) ?>
      <?= dsb_kartu('Dana disetujui per sumber', $sumberH ? '<div style="--b:#2a9d97">' . dsb_batang($sumberH) . '</div>' : dsb_kosong('Belum ada sumber dana')) ?>
    </div>
  </section>
</div>
