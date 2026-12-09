<?php

function kb_berkas(): string
{
    return APP_ROOT . '/uploads/kegiatan/bersama.json';
}

function kb_baca(): array
{
    $isi = is_file(kb_berkas()) ? json_decode((string) @file_get_contents(kb_berkas()), true) : null;
    return is_array($isi) ? $isi : [];
}

function kb_ubah(callable $ubah): void
{
    $dir = dirname(kb_berkas());
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
        return;
    }
    $kunci = @fopen($dir . '/.kunci-bersama', 'c');
    if (!$kunci || !flock($kunci, LOCK_EX)) {
        return;
    }
    $data = kb_baca();
    $ubah($data);
    $sementara = kb_berkas() . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($sementara, json_encode((object) $data, JSON_UNESCAPED_UNICODE)) !== false && !@rename($sementara, kb_berkas())) {
        @unlink(kb_berkas());
        @rename($sementara, kb_berkas());
    }
    @unlink($sementara);
    flock($kunci, LOCK_UN);
    fclose($kunci);
}

function kb_calon(): array
{
    return rows(
        "SELECT p.id, p.nama, p.jabatan FROM pengguna p JOIN peran r ON r.id = p.peran_id
          WHERE p.aktif = 1 AND p.id <> ? AND r.kode NOT IN ('admin', 'cs') ORDER BY p.nama",
        [uid()]
    );
}

function kb_medan(): string
{
    static $skrip = false;
    $calon = kb_calon();
    if (!$calon) {
        return '';
    }
    $h = '<div class="form-baris kb-wadah" data-kb data-hanya-kerja><label class="fl" title="Kegiatan ini otomatis tersimpan juga di catatan harian peserta yang dipilih, tanpa perlu mengisi ulang.">Catat juga untuk peserta lain <small class="lemah">(opsional)</small></label>'
       . '<div class="kb-kotak"><span class="kb-chip-wadah" data-kb-chip></span><input type="search" data-kb-cari placeholder="Ketik nama pegawai yang ikut serta…" autocomplete="off" aria-label="Cari pegawai"></div>'
       . '<div class="kb-daftar" data-kb-daftar hidden>';
    foreach ($calon as $c) {
        $h .= '<label class="kb-butir" data-nama="' . e(mb_strtolower($c['nama'] . ' ' . $c['jabatan'])) . '"><input type="checkbox" name="peserta[]" value="' . (int) $c['id'] . '" data-teks="' . e($c['nama']) . '">'
            . '<span><b>' . e($c['nama']) . '</b><small>' . e($c['jabatan'] ?: '-') . '</small></span></label>';
    }
    $h .= '<p class="kb-kosong" data-kb-kosong hidden>Tidak ada nama yang cocok</p></div>'
        . '</div>';
    if (!$skrip) {
        $skrip = true;
        $h .= '<script nonce="' . csp_nonce() . '">(function () {'
            . 'document.querySelectorAll("[data-kb]").forEach(function (w) {'
            . 'var cari = w.querySelector("[data-kb-cari]"), daftar = w.querySelector("[data-kb-daftar]"), chip = w.querySelector("[data-kb-chip]"), kosong = w.querySelector("[data-kb-kosong]");'
            . 'var butir = Array.prototype.slice.call(w.querySelectorAll(".kb-butir"));'
            . 'var segar = function () { chip.textContent = ""; butir.forEach(function (b) { var c = b.querySelector("input"); b.classList.toggle("dipilih", c.checked); if (!c.checked) return;'
            . 'var s = document.createElement("button"); s.type = "button"; s.className = "kb-chip"; s.textContent = c.getAttribute("data-teks") + " ×"; s.addEventListener("click", function () { c.checked = false; segar(); }); chip.appendChild(s); }); };'
            . 'var saring = function () { var k = cari.value.toLowerCase().trim().split(/\s+/).filter(Boolean), n = 0; butir.forEach(function (b) { var t = b.getAttribute("data-nama"); var cocok = k.every(function (x) { return t.indexOf(x) !== -1; }); b.hidden = !cocok; if (cocok) n++; }); kosong.hidden = n > 0; };'
            . 'cari.addEventListener("focus", function () { daftar.hidden = false; saring(); }); cari.addEventListener("input", function () { daftar.hidden = false; saring(); });'
            . 'cari.addEventListener("keydown", function (e) { if (e.key === "Enter") { e.preventDefault(); e.stopPropagation(); var b = butir.filter(function (x) { return !x.hidden; })[0]; if (b) { var c = b.querySelector("input"); c.checked = !c.checked; segar(); cari.value = ""; saring(); } } else if (e.key === "Escape") { daftar.hidden = true; } });'
            . 'butir.forEach(function (b) { b.querySelector("input").addEventListener("change", segar); });'
            . 'document.addEventListener("mousedown", function (e) { if (!w.contains(e.target)) daftar.hidden = true; });'
            . 'segar(); }); })();</script>';
    }
    return $h;
}

function kb_salin(int $asalId, array $data, array $idPeserta, bool $draft): array
{
    $hasil = ['ok' => [], 'lewat' => []];
    $calon = array_column(kb_calon(), null, 'id');
    $pencatat = (string) (user()['nama'] ?? '');
    foreach (array_values(array_unique(array_map('intval', $idPeserta))) as $idP) {
        if (!isset($calon[$idP])) {
            continue;
        }
        $nama = (string) $calon[$idP]['nama'];
        $ada = (int) val(
            'SELECT COUNT(*) FROM kegiatan WHERE periode_id = ? AND pengguna_id = ? AND tanggal = ? AND judul = ? AND jam_mulai <=> ? AND jam_selesai <=> ?',
            [pid(), $idP, $data['tanggal'], $data['judul'], $data['jam_mulai'], $data['jam_selesai']],
            0
        );
        if ($ada > 0) {
            $hasil['lewat'][] = $nama;
            continue;
        }
        $langsung = !$draft && !punya_atasan($idP);
        $salinan = $data;
        $salinan['catatan_atasan'] = '';
        $salinan['status'] = $langsung ? 'disetujui' : 'diajukan';
        $salinan['diverifikasi_oleh'] = $langsung ? $idP : null;
        $salinan['diverifikasi_pada'] = $langsung ? date('Y-m-d H:i:s') : null;
        $baru = insert('kegiatan', $salinan + ['periode_id' => pid(), 'pengguna_id' => $idP]);
        atur_kegiatan_draft((int) $baru, $draft);
        foreach (foto_kegiatan_semua($asalId) as $foto) {
            $ext = strtolower(pathinfo($foto, PATHINFO_EXTENSION));
            @copy(APP_ROOT . '/uploads/kegiatan/' . $foto, APP_ROOT . '/uploads/kegiatan/k' . $baru . '-' . bin2hex(random_bytes(8)) . '.' . $ext);
        }
        catat_log('tambah_kegiatan_bersama', 'kegiatan', (int) $baru, $data['judul'] . ' (dicatat oleh ' . $pencatat . ')');
        kb_ubah(static function (array &$d) use ($baru, $asalId, $pencatat): void {
            $d[(string) $baru] = ['t' => 'salinan', 'oleh' => $pencatat, 'asal' => $asalId];
        });
        $hasil['ok'][] = $nama;
    }
    if ($hasil['ok']) {
        kb_ubah(static function (array &$d) use ($asalId, $hasil): void {
            $d[(string) $asalId] = ['t' => 'asal', 'untuk' => array_merge((array) ($d[(string) $asalId]['untuk'] ?? []), $hasil['ok'])];
        });
        peta_foto_kegiatan(true);
    }
    return $hasil;
}

function kb_hapus(int $id): void
{
    if (isset(kb_baca()[(string) $id])) {
        kb_ubah(static function (array &$d) use ($id): void {
            unset($d[(string) $id]);
        });
    }
}

function kb_penanda(int $id): string
{
    static $semua = null;
    $semua = $semua ?? kb_baca();
    $i = $semua[(string) $id] ?? null;
    if (!$i) {
        return '';
    }
    if (($i['t'] ?? '') === 'salinan') {
        return '<span class="sub kb-tanda">' . ikon('grup', 13) . ' Dicatat bersama oleh ' . e((string) ($i['oleh'] ?? '-')) . '</span>';
    }
    $untuk = array_values(array_filter((array) ($i['untuk'] ?? []), 'is_string'));
    return $untuk ? '<span class="sub kb-tanda">' . ikon('grup', 13) . ' Dicatat juga untuk ' . e(implode(', ', $untuk)) . '</span>' : '';
}
