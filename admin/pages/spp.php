<?php
// ==============================================================================
// MODUL TAGIHAN, PENGATURAN TARIF & PEMBAYARAN SPP (PONDOK VS FORMAL/EKSTRA)
// ==============================================================================
$sppConfig = get_spp_config();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($userRole === 'yayasan') {
        $error_msg = 'Akses Ditolak: Akun Pimpinan & Yayasan bersifat Read-Only.';
    } else {
        if ($action === 'save_spp_config') {
            $parseRincian = function($names, $noms) {
                $out = [];
                $sum = 0;
                if (is_array($names)) {
                    foreach ($names as $idx => $nm) {
                        $nmClean = trim((string)$nm);
                        $nomVal = (float)($noms[$idx] ?? 0);
                        if ($nmClean !== '' && $nomVal >= 0) {
                            $out[] = ['nama' => $nmClean, 'nominal' => $nomVal];
                            $sum += $nomVal;
                        }
                    }
                }
                return [$out, $sum];
            };
            [$rPondok, $sumPondok] = $parseRincian($_POST['rincian_pondok_nama'] ?? [], $_POST['rincian_pondok_nominal'] ?? []);
            [$rEkstra, $sumEkstra] = $parseRincian($_POST['rincian_ekstra_nama'] ?? [], $_POST['rincian_ekstra_nominal'] ?? []);

            $newCfg = [
                'nama_tagihan_pondok' => trim($_POST['nama_tagihan_pondok'] ?? 'Syahriah / Bulanan Pondok'),
                'nominal_pondok' => !empty($rPondok) ? $sumPondok : (float)($_POST['nominal_pondok'] ?? 350000),
                'rincian_pondok' => $rPondok,
                'nama_tagihan_ekstra' => trim($_POST['nama_tagihan_ekstra'] ?? 'Ekstra Sekolah Formal'),
                'nominal_ekstra' => !empty($rEkstra) ? $sumEkstra : (float)($_POST['nominal_ekstra'] ?? 50000),
                'rincian_ekstra' => $rEkstra,
                'mondok_plus_formal_kena_ekstra' => !empty($_POST['mondok_plus_formal_kena_ekstra']) ? 1 : 0,
                'nama_bank' => trim($_POST['nama_bank'] ?? 'BSI (Bank Syariah Indonesia)'),
                'no_rekening' => trim($_POST['no_rekening'] ?? ''),
                'atas_nama_rekening' => trim($_POST['atas_nama_rekening'] ?? ''),
                'lokasi_bayar_manual' => trim($_POST['lokasi_bayar_manual'] ?? 'Bendahara Sekolah atau Yayasan PP Miftahul Arifin'),
                'wa_bendahara' => trim($_POST['wa_bendahara'] ?? ''),
                'info_pembayaran' => trim($_POST['info_pembayaran'] ?? '')
            ];
            save_spp_config($newCfg);
            $sppConfig = get_spp_config();
            $success_msg = "Pengaturan tarif & rincian SPP Pondok & Formal berhasil disimpan.";
        } elseif ($action === 'generate_spp_batch') {
            $bln = $_POST['bulan'] ?? date('n');
            $thn = (int)($_POST['tahun'] ?? date('Y'));
            $target = $_POST['target_sistem'] ?? 'all';
            $incMondok = ($target === 'all' || $target === 'mondok');
            $incTidak = ($target === 'all' || $target === 'ekstra');
            $res = generate_spp_batch($bln, $thn, $incMondok, $incTidak);
            $success_msg = "Generate tagihan massal selesai: {$res['created']} tagihan baru dibuat" . ($res['skipped'] > 0 ? ", {$res['skipped']} dilewati (sudah ada)" : "") . ".";
            $sppList = get_all_spp();
        } elseif ($action === 'add_spp_bill') {
            $nis = $_POST['nis'] ?? '';
            $unit = $_POST['unit'] ?? ($sppConfig['nama_tagihan_ekstra'] ?? 'Ekstra Sekolah Formal');
            $bln = $_POST['bulan'] ?? date('n');
            $thn = $_POST['tahun'] ?? date('Y');
            $nom = (int)($_POST['nominal'] ?? 0);
            $res = add_spp_bill($nis, $unit, $bln, $thn, $nom);
            if ($res) {
                $success_msg = "Tagihan " . htmlspecialchars($unit) . " berhasil dibuat untuk santri NIS " . htmlspecialchars($nis) . ".";
            }
            $sppList = get_all_spp();
        } elseif ($action === 'bayar_spp') {
            $id = $_POST['id'] ?? '';
            $metode = $_POST['metode'] ?? 'Tunai';
            $res = pay_spp_bill($id, $metode, $userName);
            if ($res) {
                $success_msg = "Pembayaran tagihan #" . htmlspecialchars($id) . " berhasil diproses (LUNAS). Kwitansi siap dicetak.";
            }
            $sppList = get_all_spp();
        } elseif ($action === 'delete_spp_bill') {
            $id = $_POST['id'] ?? '';
            delete_spp_bill($id);
            $success_msg = "Tagihan #" . htmlspecialchars($id) . " berhasil dihapus.";
            $sppList = get_all_spp();
        } elseif ($action === 'reject_bukti_spp') {
            $id = $_POST['id'] ?? '';
            reject_spp_bukti_transfer($id);
            $success_msg = "Bukti transfer tagihan #" . htmlspecialchars($id) . " ditolak. Status dikembalikan ke Belum Lunas.";
            $sppList = get_all_spp();
        }
    }
}

$santriByNis = [];
$countMondok = 0;
$countTidakMondok = 0;
$countFormalTotal = 0;
foreach ($santriList as $stCheck) {
    $nisKey = trim((string)($stCheck['nis'] ?? ''));
    if ($nisKey !== '') {
        $santriByNis[$nisKey] = $stCheck;
    }
    if (is_santri_mondok($stCheck)) $countMondok++;
    else $countTidakMondok++;
    if (is_santri_formal($stCheck)) $countFormalTotal++;
}

$viewSistem = $_GET['view_sistem'] ?? 'all';
if (!in_array($viewSistem, ['all', 'pondok', 'formal'], true)) {
    $viewSistem = 'all';
}

$qSpp = strtolower(trim($_GET['q_spp'] ?? ''));
$fStatusSpp = $_GET['filter_status_spp'] ?? '';
$fSistemSpp = $_GET['filter_sistem_spp'] ?? '';

$filteredSpp = array_values(array_filter($sppList, function($sp) use ($qSpp, $fStatusSpp, $fSistemSpp, $viewSistem, $santriByNis) {
    $nis = trim((string)($sp['santri_nis'] ?? ''));
    $st = $santriByNis[$nis] ?? null;
    $isM = $st ? is_santri_mondok($st) : false;
    $isF = $st ? is_santri_formal($st) : true;

    $unitLower = strtolower((string)($sp['jenis_unit'] ?? ($sp['unit'] ?? '')));
    $kat = strtolower((string)($sp['kategori_sistem'] ?? ''));
    $isEkstraBill = ($kat === 'ekstra' || strpos($unitLower, 'ekstra') !== false || strpos($unitLower, 'extra') !== false);

    // Filter mode tab: Pondok vs Formal
    if ($viewSistem === 'pondok') {
        if (!$isM) return false; // Hanya anak mondok (jika mondok + formal, semua tagihannya tampil)
    } elseif ($viewSistem === 'formal') {
        if (!$isF) return false; // Hanya anak sekolah formal
        if (!$isM && !$isEkstraBill) return false; // Jika formal saja (tidak mondok), hanya tampilkan ekstra
    } else {
        if ($st && !$isM && !$isEkstraBill) return false;
    }

    if ($fStatusSpp && ($sp['status'] ?? 'Belum Lunas') !== $fStatusSpp) return false;
    if ($fSistemSpp === 'pondok' && strpos($unitLower, 'pondok') === false && strpos($unitLower, 'syahriah') === false && strpos($unitLower, 'asrama') === false) return false;
    if ($fSistemSpp === 'ekstra' && strpos($unitLower, 'ekstra') === false) return false;
    if ($qSpp) {
        $hay = strtolower(($sp['nama_santri'] ?? '') . ' ' . $nis . ' ' . $unitLower);
        if (strpos($hay, $qSpp) === false) return false;
    }
    return true;
}));

$totalSppLunas = 0;
$totalSppBelum = 0;
$totalNominalBelum = 0;
foreach ($filteredSpp as $spItem) {
    if (($spItem['status'] ?? '') === 'Lunas') {
        $totalSppLunas++;
    } else {
        $totalSppBelum++;
        $totalNominalBelum += (float)($spItem['nominal'] ?? 0);
    }
}
?>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
          <div>
            <h2 class="text-xl sm:text-2xl font-black text-white flex items-center space-x-2">
              <span class="w-10 h-10 rounded-xl bg-emerald-600/30 text-emerald-400 flex items-center justify-center">
                <i class="fas fa-file-invoice-dollar"></i>
              </span>
              <span>Pengaturan &amp; Tagihan SPP (Pondok &amp; Formal)</span>
            </h2>
            <p class="text-xs text-slate-400 mt-1">
              Aturan otomatis: Santri <strong>Mondok (<?php echo $countMondok; ?>)</strong> dikenakan tagihan bulanan Pondok, sedangkan Santri <strong>Tidak Mondok (<?php echo $countTidakMondok; ?>)</strong> hanya dikenakan tagihan Ekstra Formal.
            </p>
          </div>
          <?php if ($userRole === 'admin'): ?>
            <div class="flex flex-wrap items-center gap-2">
              <button onclick="document.getElementById('modal-generate-spp').classList.remove('hidden');" class="px-4 py-2.5 rounded-xl bg-amber-500/20 hover:bg-amber-500/30 border border-amber-400/50 text-amber-300 font-bold text-xs shadow flex items-center space-x-1.5 transition">
                <i class="fas fa-magic"></i>
                <span>Generate Massal</span>
              </button>
              <button onclick="document.getElementById('modal-add-spp').classList.remove('hidden');" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow flex items-center space-x-1.5 transition">
                <i class="fas fa-plus"></i>
                <span>Buat Tagihan Satuan</span>
              </button>
            </div>
          <?php endif; ?>
        </div>

        <!-- PANEL PENGATURAN TARIF PONDOK & EKSTRA FORMAL (ADMIN) -->
        <?php if ($userRole === 'admin'): ?>
          <div class="glass-panel rounded-3xl p-5 border border-emerald-800/50 bg-[#041a14] mb-6">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-emerald-900/60">
              <h3 class="text-sm font-black text-white flex items-center space-x-2">
                <i class="fas fa-sliders-h text-amber-400"></i>
                <span>Pengaturan Tarif Sistem Pondok &amp; Sekolah Formal (Tersinkron ke Portal Wali)</span>
              </h3>
              <span class="text-[10px] px-2.5 py-0.5 rounded-full bg-emerald-950 text-emerald-300 border border-emerald-700/50 font-bold">Auto-Rule Aktif</span>
            </div>
            <form method="POST" action="index.php?menu=spp" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
              <input type="hidden" name="action" value="save_spp_config">
              <div class="p-4 rounded-2xl bg-[#031510] border border-emerald-900/60 space-y-3">
                <div class="flex items-center justify-between">
                  <span class="font-black text-emerald-300 text-xs"><i class="fas fa-mosque mr-1"></i> Santri Mondok (SPP Bulanan Pondok)</span>
                  <span class="text-[10px] text-slate-400"><?php echo $countMondok; ?> santri</span>
                </div>
                <div>
                  <label class="block text-[10px] font-bold text-slate-400 mb-1">Nama Tagihan Utama Pondok</label>
                  <input type="text" name="nama_tagihan_pondok" value="<?php echo htmlspecialchars($sppConfig['nama_tagihan_pondok']); ?>" required class="w-full bg-[#041a14] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                </div>
                <div>
                  <div class="flex items-center justify-between mb-1.5">
                    <label class="text-[10px] font-bold text-emerald-300 uppercase">Rincian Item SPP Pondok</label>
                    <button type="button" onclick="addRincianRow('pondok')" class="px-2 py-0.5 rounded-lg bg-emerald-800/60 hover:bg-emerald-700 text-emerald-200 text-[10px] font-bold">+ Tambah Rincian</button>
                  </div>
                  <div id="rincian-pondok-list" class="space-y-1.5">
                    <?php foreach (($sppConfig['rincian_pondok'] ?? []) as $rp): ?>
                      <div class="flex items-center gap-1.5 rincian-row-pondok">
                        <input type="text" name="rincian_pondok_nama[]" value="<?php echo htmlspecialchars($rp['nama'] ?? ''); ?>" placeholder="Nama item (cth: Syahriah)" class="flex-1 bg-[#041a14] border border-emerald-800/60 rounded-lg px-2.5 py-1.5 text-white text-[11px]">
                        <input type="number" name="rincian_pondok_nominal[]" value="<?php echo (int)($rp['nominal'] ?? 0); ?>" oninput="recalcRincianTotal('pondok')" class="w-28 bg-[#041a14] border border-emerald-800/60 rounded-lg px-2.5 py-1.5 text-amber-300 font-mono font-bold text-[11px]">
                        <button type="button" onclick="this.parentElement.remove(); recalcRincianTotal('pondok');" class="px-2 py-1.5 rounded-lg bg-rose-950/70 text-rose-300 hover:bg-rose-900 text-[10px]"><i class="fas fa-times"></i></button>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
                <div>
                  <label class="block text-[10px] font-bold text-slate-400 mb-1">Total Nominal Bulanan Pondok (Rp)</label>
                  <input type="number" name="nominal_pondok" id="total-nominal-pondok" value="<?php echo (int)$sppConfig['nominal_pondok']; ?>" required class="w-full bg-[#041a14] border border-emerald-800/60 rounded-xl px-3 py-2 text-amber-300 font-mono font-bold">
                </div>
              </div>

              <div class="p-4 rounded-2xl bg-[#031510] border border-cyan-900/50 space-y-3">
                <div class="flex items-center justify-between">
                  <span class="font-black text-cyan-300 text-xs"><i class="fas fa-school mr-1"></i> Sekolah Formal (Ekstra / Tidak Mondok)</span>
                  <span class="text-[10px] text-slate-400"><?php echo $countTidakMondok; ?> siswa</span>
                </div>
                <div>
                  <label class="block text-[10px] font-bold text-slate-400 mb-1">Nama Tagihan Utama Formal / Ekstra</label>
                  <input type="text" name="nama_tagihan_ekstra" value="<?php echo htmlspecialchars($sppConfig['nama_tagihan_ekstra']); ?>" required class="w-full bg-[#041a14] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                </div>
                <div>
                  <div class="flex items-center justify-between mb-1.5">
                    <label class="text-[10px] font-bold text-cyan-300 uppercase">Rincian Item Formal / Ekstra</label>
                    <button type="button" onclick="addRincianRow('ekstra')" class="px-2 py-0.5 rounded-lg bg-cyan-800/60 hover:bg-cyan-700 text-cyan-200 text-[10px] font-bold">+ Tambah Rincian</button>
                  </div>
                  <div id="rincian-ekstra-list" class="space-y-1.5">
                    <?php foreach (($sppConfig['rincian_ekstra'] ?? []) as $re): ?>
                      <div class="flex items-center gap-1.5 rincian-row-ekstra">
                        <input type="text" name="rincian_ekstra_nama[]" value="<?php echo htmlspecialchars($re['nama'] ?? ''); ?>" placeholder="Nama item (cth: Ekstra Pramuka)" class="flex-1 bg-[#041a14] border border-emerald-800/60 rounded-lg px-2.5 py-1.5 text-white text-[11px]">
                        <input type="number" name="rincian_ekstra_nominal[]" value="<?php echo (int)($re['nominal'] ?? 0); ?>" oninput="recalcRincianTotal('ekstra')" class="w-28 bg-[#041a14] border border-emerald-800/60 rounded-lg px-2.5 py-1.5 text-cyan-300 font-mono font-bold text-[11px]">
                        <button type="button" onclick="this.parentElement.remove(); recalcRincianTotal('ekstra');" class="px-2 py-1.5 rounded-lg bg-rose-950/70 text-rose-300 hover:bg-rose-900 text-[10px]"><i class="fas fa-times"></i></button>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
                <div>
                  <label class="block text-[10px] font-bold text-slate-400 mb-1">Total Nominal Formal / Ekstra (Rp)</label>
                  <input type="number" name="nominal_ekstra" id="total-nominal-ekstra" value="<?php echo (int)$sppConfig['nominal_ekstra']; ?>" required class="w-full bg-[#041a14] border border-emerald-800/60 rounded-xl px-3 py-2 text-cyan-300 font-mono font-bold">
                </div>
                <label class="flex items-start space-x-2 pt-1 cursor-pointer text-[11px] text-slate-300">
                  <input type="checkbox" name="mondok_plus_formal_kena_ekstra" value="1" <?php echo !empty($sppConfig['mondok_plus_formal_kena_ekstra']) ? 'checked' : ''; ?> class="mt-0.5 rounded border-emerald-700 bg-[#041a14] text-amber-400">
                  <span>Jika santri <strong>Mondok + Sekolah Formal</strong>, ikut kenakan tagihan Ekstra Formal juga saat Generate Massal.</span>
                </label>
              </div>

              <script>
                function addRincianRow(type) {
                  const list = document.getElementById('rincian-' + type + '-list');
                  if (!list) return;
                  const div = document.createElement('div');
                  div.className = 'flex items-center gap-1.5 rincian-row-' + type;
                  const colorCls = type === 'pondok' ? 'text-amber-300' : 'text-cyan-300';
                  div.innerHTML = `<input type="text" name="rincian_${type}_nama[]" placeholder="Nama rincian..." class="flex-1 bg-[#041a14] border border-emerald-800/60 rounded-lg px-2.5 py-1.5 text-white text-[11px]">`
                    + `<input type="number" name="rincian_${type}_nominal[]" value="0" oninput="recalcRincianTotal('${type}')" class="w-28 bg-[#041a14] border border-emerald-800/60 rounded-lg px-2.5 py-1.5 ${colorCls} font-mono font-bold text-[11px]">`
                    + `<button type="button" onclick="this.parentElement.remove(); recalcRincianTotal('${type}');" class="px-2 py-1.5 rounded-lg bg-rose-950/70 text-rose-300 hover:bg-rose-900 text-[10px]"><i class="fas fa-times"></i></button>`;
                  list.appendChild(div);
                }
                function recalcRincianTotal(type) {
                  const inputs = document.querySelectorAll('input[name="rincian_' + type + '_nominal[]"]');
                  if (!inputs.length) return;
                  let total = 0;
                  inputs.forEach(i => { total += Number(i.value || 0); });
                  const target = document.getElementById('total-nominal-' + type);
                  if (target) target.value = total;
                }
              </script>

              <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-3 gap-3 p-4 rounded-2xl bg-[#031510] border border-emerald-900/60">
                <div>
                  <label class="block text-[10px] font-bold text-amber-300 mb-1">Nama Bank Transfer</label>
                  <input type="text" name="nama_bank" value="<?php echo htmlspecialchars($sppConfig['nama_bank'] ?? 'BSI (Bank Syariah Indonesia)'); ?>" placeholder="Contoh: BSI / BRI / BCA" class="w-full bg-[#041a14] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                </div>
                <div>
                  <label class="block text-[10px] font-bold text-amber-300 mb-1">Nomor Rekening</label>
                  <input type="text" name="no_rekening" value="<?php echo htmlspecialchars($sppConfig['no_rekening'] ?? ''); ?>" placeholder="Contoh: 7123456789" class="w-full bg-[#041a14] border border-emerald-800/60 rounded-xl px-3 py-2 text-emerald-300 font-mono font-bold">
                </div>
                <div>
                  <label class="block text-[10px] font-bold text-amber-300 mb-1">Atas Nama Rekening</label>
                  <input type="text" name="atas_nama_rekening" value="<?php echo htmlspecialchars($sppConfig['atas_nama_rekening'] ?? ''); ?>" placeholder="Contoh: PP Miftahul Arifin" class="w-full bg-[#041a14] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                </div>
                <div>
                  <label class="block text-[10px] font-bold text-slate-400 mb-1">No. WA Bendahara (Portal Wali)</label>
                  <input type="text" name="wa_bendahara" value="<?php echo htmlspecialchars($sppConfig['wa_bendahara'] ?? ''); ?>" placeholder="08xxxxxxxxxx" class="w-full bg-[#041a14] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono">
                </div>
                <div>
                  <label class="block text-[10px] font-bold text-slate-400 mb-1">Lokasi Pembayaran Manual (Tunai)</label>
                  <input type="text" name="lokasi_bayar_manual" value="<?php echo htmlspecialchars($sppConfig['lokasi_bayar_manual'] ?? 'Bendahara Sekolah atau Yayasan PP Miftahul Arifin'); ?>" class="w-full bg-[#041a14] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                </div>
                <div>
                  <label class="block text-[10px] font-bold text-slate-400 mb-1">Keterangan Cara Pembayaran</label>
                  <input type="text" name="info_pembayaran" value="<?php echo htmlspecialchars($sppConfig['info_pembayaran'] ?? ''); ?>" class="w-full bg-[#041a14] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                </div>
              </div>

              <div class="md:col-span-2 flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold shadow transition flex items-center space-x-1.5">
                  <i class="fas fa-save"></i>
                  <span>Simpan Pengaturan Tarif &amp; Cara Bayar</span>
                </button>
              </div>
            </form>
          </div>
        <?php endif; ?>

        <!-- TAB PEMILIHAN PONDOK VS SEKOLAH FORMAL -->
        <div class="flex flex-wrap items-center gap-2 mb-4">
          <a href="index.php?menu=spp&view_sistem=all" class="px-4 py-2.5 rounded-2xl font-black text-xs flex items-center space-x-2 transition <?php echo $viewSistem === 'all' ? 'bg-emerald-600 text-white shadow-lg shadow-emerald-950' : 'bg-[#041a14] text-slate-300 hover:text-white border border-emerald-900/60'; ?>">
            <i class="fas fa-layer-group"></i>
            <span>Semua Rekap Tagihan</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] <?php echo $viewSistem === 'all' ? 'bg-white/20 text-white' : 'bg-emerald-950 text-emerald-400'; ?>"><?php echo count($santriList); ?></span>
          </a>

          <a href="index.php?menu=spp&view_sistem=pondok" class="px-4 py-2.5 rounded-2xl font-black text-xs flex items-center space-x-2 transition <?php echo $viewSistem === 'pondok' ? 'bg-amber-500 text-slate-950 shadow-lg ring-2 ring-amber-300/40' : 'bg-[#041a14] text-slate-300 hover:text-white border border-emerald-900/60'; ?>">
            <i class="fas fa-mosque"></i>
            <span>Khusus Pondok (Santri Mondok)</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] <?php echo $viewSistem === 'pondok' ? 'bg-slate-950/20 text-slate-950' : 'bg-emerald-950 text-amber-300'; ?>"><?php echo $countMondok; ?></span>
          </a>

          <a href="index.php?menu=spp&view_sistem=formal" class="px-4 py-2.5 rounded-2xl font-black text-xs flex items-center space-x-2 transition <?php echo $viewSistem === 'formal' ? 'bg-cyan-600 text-white shadow-lg ring-2 ring-cyan-400/40' : 'bg-[#041a14] text-slate-300 hover:text-white border border-emerald-900/60'; ?>">
            <i class="fas fa-school"></i>
            <span>Khusus Sekolah Formal</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] <?php echo $viewSistem === 'formal' ? 'bg-white/20 text-white' : 'bg-cyan-950 text-cyan-300'; ?>"><?php echo $countFormalTotal; ?></span>
          </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6 text-center text-xs">
          <div class="glass-panel p-4 rounded-2xl border border-emerald-800/40 bg-[#06241c]">
            <span class="text-[10px] text-slate-400 uppercase font-bold block">Tagihan Ditampilkan</span>
            <div class="text-2xl font-black text-white mt-1"><?php echo count($filteredSpp); ?></div>
          </div>
          <div class="glass-panel p-4 rounded-2xl border border-emerald-800/40 bg-[#06241c]">
            <span class="text-[10px] text-slate-400 uppercase font-bold block">Status Lunas</span>
            <div class="text-2xl font-black text-emerald-400 mt-1"><?php echo $totalSppLunas; ?></div>
          </div>
          <div class="glass-panel p-4 rounded-2xl border border-emerald-800/40 bg-[#06241c]">
            <span class="text-[10px] text-slate-400 uppercase font-bold block">Belum Lunas (<?php echo $totalSppBelum; ?>)</span>
            <div class="text-2xl font-black text-amber-400 mt-1">Rp <?php echo number_format($totalNominalBelum, 0, ',', '.'); ?></div>
          </div>
        </div>

        <!-- Filter Bar Tagihan -->
        <form method="GET" action="index.php" class="p-4 rounded-2xl bg-[#041a14] border border-emerald-900/60 mb-4 grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs">
          <input type="hidden" name="menu" value="spp">
          <input type="hidden" name="view_sistem" value="<?php echo htmlspecialchars($viewSistem); ?>">
          <div>
            <input type="text" name="q_spp" value="<?php echo htmlspecialchars($qSpp); ?>" placeholder="Cari nama / NIS santri..." class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
          </div>
          <div>
            <select name="filter_sistem_spp" onchange="this.form.submit();" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
              <option value="">Semua Jenis Tagihan</option>
              <option value="pondok" <?php echo $fSistemSpp === 'pondok' ? 'selected' : ''; ?>>Bulanan Pondok / Syahriah</option>
              <option value="ekstra" <?php echo $fSistemSpp === 'ekstra' ? 'selected' : ''; ?>>Ekstra Sekolah Formal</option>
            </select>
          </div>
          <div>
            <select name="filter_status_spp" onchange="this.form.submit();" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
              <option value="">Semua Status</option>
              <option value="Belum Lunas" <?php echo $fStatusSpp === 'Belum Lunas' ? 'selected' : ''; ?>>Belum Lunas</option>
              <option value="Menunggu Verifikasi" <?php echo $fStatusSpp === 'Menunggu Verifikasi' ? 'selected' : ''; ?>>Menunggu Verifikasi (Bukti Transfer)</option>
              <option value="Lunas" <?php echo $fStatusSpp === 'Lunas' ? 'selected' : ''; ?>>Lunas</option>
            </select>
          </div>
          <div class="flex space-x-2">
            <button type="submit" class="flex-1 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl py-2 transition">Filter</button>
            <a href="index.php?menu=spp" class="px-3 py-2 rounded-xl bg-slate-800 text-slate-300 font-bold flex items-center">Reset</a>
          </div>
        </form>

        <div class="glass-panel rounded-3xl border border-emerald-900/60 overflow-hidden bg-[#041a14] shadow-2xl">
          <div class="overflow-x-auto text-xs">
            <table class="w-full text-left border-collapse">
              <thead>
                <tr class="bg-[#031510] border-b border-emerald-900/70 text-slate-400 uppercase text-[10px] font-bold">
                  <th class="py-3 px-4">Santri &amp; NIS</th>
                  <th class="py-3 px-4">Jenis Tagihan</th>
                  <th class="py-3 px-4">Periode</th>
                  <th class="py-3 px-4">Nominal</th>
                  <th class="py-3 px-4">Bukti Transfer</th>
                  <th class="py-3 px-4">Status</th>
                  <th class="py-3 px-4 text-center">Aksi / Kwitansi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-emerald-950/60">
                <?php if (empty($filteredSpp)): ?>
                  <tr><td colspan="7" class="py-6 text-center text-slate-400 italic">Belum ada data tagihan SPP sesuai filter.</td></tr>
                <?php else: ?>
                  <?php foreach ($filteredSpp as $sp): ?>
                    <?php
                      $unitLabel = $sp['jenis_unit'] ?? ($sp['unit'] ?? 'Madin');
                      $blnDisplay = isset($sp['periode_bulan']) ? spp_int_to_month($sp['periode_bulan']) : ($sp['bulan'] ?? '');
                      $thnDisplay = $sp['periode_tahun'] ?? ($sp['tahun'] ?? '');
                      $isL = ($sp['status'] ?? '') === 'Lunas';
                      $stRow = $santriByNis[trim((string)($sp['santri_nis'] ?? ''))] ?? null;
                      $rowMondok = $stRow ? is_santri_mondok($stRow) : false;
                      $rowFormal = $stRow ? is_santri_formal($stRow) : false;
                      $rowRincian = !empty($sp['rincian']) && is_array($sp['rincian']) ? $sp['rincian'] : [];
                    ?>
                    <tr class="hover:bg-emerald-900/20 transition">
                      <td class="py-3 px-4">
                        <div class="font-bold text-white"><?php echo htmlspecialchars($sp['nama_santri'] ?? ''); ?></div>
                        <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                          <span class="text-[10px] font-mono text-amber-400"><?php echo htmlspecialchars($sp['santri_nis'] ?? ''); ?></span>
                          <?php if ($rowMondok && $rowFormal): ?>
                            <span class="px-1.5 py-0.2 rounded bg-emerald-950 text-emerald-300 border border-emerald-700/50 text-[9px] font-bold">Mondok + Formal</span>
                          <?php elseif ($rowMondok): ?>
                            <span class="px-1.5 py-0.2 rounded bg-amber-950 text-amber-300 border border-amber-700/50 text-[9px] font-bold">Pondok</span>
                          <?php else: ?>
                            <span class="px-1.5 py-0.2 rounded bg-cyan-950 text-cyan-300 border border-cyan-700/50 text-[9px] font-bold">Formal Saja (Ekstra)</span>
                          <?php endif; ?>
                        </div>
                      </td>
                      <td class="py-3 px-4">
                        <div class="text-cyan-300 font-bold whitespace-nowrap"><?php echo htmlspecialchars($unitLabel); ?></div>
                        <?php if (!empty($rowRincian)): ?>
                          <div class="flex flex-wrap gap-1 mt-1">
                            <?php foreach ($rowRincian as $rr): ?>
                              <span class="px-1.5 py-0.5 rounded bg-[#031510] border border-emerald-900/60 text-[9px] text-slate-300">
                                <?php echo htmlspecialchars($rr['nama'] ?? ''); ?>: Rp <?php echo number_format($rr['nominal'] ?? 0, 0, ',', '.'); ?>
                              </span>
                            <?php endforeach; ?>
                          </div>
                        <?php endif; ?>
                      </td>
                      <td class="py-3 px-4 text-slate-300 whitespace-nowrap"><?php echo htmlspecialchars($blnDisplay . ' ' . $thnDisplay); ?></td>
                      <td class="py-3 px-4 font-mono font-bold text-white whitespace-nowrap">Rp <?php echo number_format($sp['nominal'] ?? 0, 0, ',', '.'); ?></td>
                      <td class="py-3 px-4 whitespace-nowrap">
                        <?php if (!empty($sp['bukti_bayar'])): ?>
                          <button type="button" onclick='openBuktiPreview(<?php echo json_encode(["img" => "../" . $sp["bukti_bayar"], "nama" => $sp["nama_santri"] ?? "", "catatan" => $sp["catatan_wali"] ?? "", "tgl" => $sp["tanggal_upload_bukti"] ?? ""], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)' class="inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-lg bg-cyan-600/30 hover:bg-cyan-600/50 text-cyan-200 border border-cyan-500/40 text-[10px] font-bold transition">
                            <i class="fas fa-image"></i>
                            <span>Lihat Bukti</span>
                          </button>
                        <?php else: ?>
                          <span class="text-[10px] text-slate-500 italic">-</span>
                        <?php endif; ?>
                      </td>
                      <td class="py-3 px-4 whitespace-nowrap">
                        <?php
                          $stStr = $sp['status'] ?? 'Belum Lunas';
                          $stCls = $isL ? 'bg-emerald-950 text-emerald-300 border-emerald-700/50' : ($stStr === 'Menunggu Verifikasi' ? 'bg-cyan-950 text-cyan-300 border-cyan-700/50' : 'bg-amber-950 text-amber-300 border-amber-700/50');
                        ?>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border <?php echo $stCls; ?>">
                          <?php echo htmlspecialchars($stStr); ?>
                        </span>
                      </td>
                      <td class="py-3 px-4 text-center whitespace-nowrap">
                        <?php if ($userRole === 'yayasan'): ?>
                          <span class="text-[11px] text-slate-500 italic">Read-Only</span>
                        <?php else: ?>
                          <div class="inline-flex items-center space-x-1.5">
                            <?php if (!$isL): ?>
                              <form method="POST" action="index.php?menu=spp" class="inline">
                                <input type="hidden" name="action" value="bayar_spp">
                                <input type="hidden" name="id" value="<?php echo htmlspecialchars($sp['id']); ?>">
                                <input type="hidden" name="metode" value="<?php echo !empty($sp['bukti_bayar']) ? 'Transfer Bank' : 'Tunai (Bendahara)'; ?>">
                                <button type="submit" class="px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-[10px] shadow transition">
                                  <i class="fas fa-check"></i> <?php echo !empty($sp['bukti_bayar']) ? 'Acc Lunas' : 'Lunaskan'; ?>
                                </button>
                              </form>
                              <?php if ($stStr === 'Menunggu Verifikasi'): ?>
                                <form method="POST" action="index.php?menu=spp" class="inline" onsubmit="return confirm('Tolak bukti transfer ini?');">
                                  <input type="hidden" name="action" value="reject_bukti_spp">
                                  <input type="hidden" name="id" value="<?php echo htmlspecialchars($sp['id']); ?>">
                                  <button type="submit" class="px-2 py-1 rounded-lg bg-amber-950/70 hover:bg-amber-900 text-amber-300 border border-amber-700/50 text-[10px]" title="Tolak Bukti">
                                    <i class="fas fa-times"></i>
                                  </button>
                                </form>
                              <?php endif; ?>
                            <?php else: ?>
                              <button onclick="alert('Kwitansi LUNAS: ' + '<?php echo htmlspecialchars($sp['no_kwitansi'] ?? $sp['id']); ?>' + ' atas nama ' + '<?php echo htmlspecialchars($sp['nama_santri']); ?>' + ' siap dicetak.'); window.print();" class="px-3 py-1 rounded-lg bg-[#031510] border border-emerald-700 text-emerald-300 hover:text-white font-bold text-[10px] transition">
                                <i class="fas fa-print"></i> Kwitansi
                              </button>
                            <?php endif; ?>
                            <form method="POST" action="index.php?menu=spp" class="inline" onsubmit="return confirm('Hapus tagihan ini?');">
                              <input type="hidden" name="action" value="delete_spp_bill">
                              <input type="hidden" name="id" value="<?php echo htmlspecialchars($sp['id']); ?>">
                              <button type="submit" class="px-2 py-1 rounded-lg bg-rose-950/70 hover:bg-rose-900 text-rose-300 border border-rose-800/50 text-[10px]" title="Hapus Tagihan">
                                <i class="fas fa-trash"></i>
                              </button>
                            </form>
                          </div>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Modal Generate Tagihan Massal (Otomatis Pondok vs Tidak Mondok) -->
        <?php if ($userRole === 'admin'): ?>
          <div id="modal-generate-spp" class="hidden fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4">
            <div class="glass-panel w-full max-w-md rounded-3xl p-6 border border-amber-500/40 bg-[#041d16] text-xs">
              <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60 mb-4">
                <h3 class="text-sm font-black text-white flex items-center space-x-2">
                  <i class="fas fa-magic text-amber-400"></i>
                  <span>Generate Tagihan Bulanan Massal</span>
                </h3>
                <button onclick="document.getElementById('modal-generate-spp').classList.add('hidden');" class="text-slate-400 hover:text-white"><i class="fas fa-times"></i></button>
              </div>
              <form method="POST" action="index.php?menu=spp" class="space-y-3">
                <input type="hidden" name="action" value="generate_spp_batch">
                <div class="p-3 rounded-xl bg-[#031510] border border-emerald-800/50 text-[11px] text-slate-300 space-y-1">
                  <p><strong class="text-emerald-300">• Santri Mondok:</strong> dibuatkan <em><?php echo htmlspecialchars($sppConfig['nama_tagihan_pondok']); ?></em> (Rp <?php echo number_format($sppConfig['nominal_pondok'], 0, ',', '.'); ?>)</p>
                  <p><strong class="text-cyan-300">• Tidak Mondok:</strong> dibuatkan <em><?php echo htmlspecialchars($sppConfig['nama_tagihan_ekstra']); ?></em> (Rp <?php echo number_format($sppConfig['nominal_ekstra'], 0, ',', '.'); ?>)</p>
                </div>
                <div class="grid grid-cols-2 gap-3">
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Bulan</label>
                    <select name="bulan" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                      <?php
                        for ($mIdx = 1; $mIdx <= 12; $mIdx++) {
                            $sel = ($mIdx === (int)date('n')) ? 'selected' : '';
                            echo "<option value='$mIdx' $sel>" . spp_int_to_month($mIdx) . "</option>";
                        }
                      ?>
                    </select>
                  </div>
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Tahun</label>
                    <input type="number" name="tahun" value="<?php echo date('Y'); ?>" required class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono">
                  </div>
                </div>
                <div>
                  <label class="block font-bold text-slate-300 mb-1">Target Santri</label>
                  <select name="target_sistem" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                    <option value="all">Semua Santri (Otomatis sesuai Status Mondok)</option>
                    <option value="mondok">Hanya Santri Mondok (Bulanan Pondok)</option>
                    <option value="ekstra">Hanya Santri Tidak Mondok (Ekstra Formal)</option>
                  </select>
                </div>
                <div class="pt-3 flex justify-end space-x-2">
                  <button type="button" onclick="document.getElementById('modal-generate-spp').classList.add('hidden');" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300">Batal</button>
                  <button type="submit" class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black">Generate Sekarang</button>
                </div>
              </form>
            </div>
          </div>

          <!-- Modal Buat Tagihan Satuan (Admin) -->
          <div id="modal-add-spp" class="hidden fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4">
            <div class="glass-panel w-full max-w-md rounded-3xl p-6 border border-emerald-600/40 bg-[#041d16] text-xs">
              <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60 mb-4">
                <h3 class="text-sm font-black text-white flex items-center space-x-2">
                  <i class="fas fa-plus text-amber-400"></i>
                  <span>Buat Tagihan SPP Satuan</span>
                </h3>
                <button onclick="document.getElementById('modal-add-spp').classList.add('hidden');" class="text-slate-400 hover:text-white"><i class="fas fa-times"></i></button>
              </div>
              <form method="POST" action="index.php?menu=spp" class="space-y-3">
                <input type="hidden" name="action" value="add_spp_bill">
                <div>
                  <label class="block font-bold text-slate-300 mb-1">Pilih Santri</label>
                  <select name="nis" required class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                    <?php foreach ($santriList as $stx): ?>
                      <?php $stMondok = is_santri_mondok($stx) ? 'Mondok' : 'Tidak Mondok'; ?>
                      <option value="<?php echo htmlspecialchars($stx['nis']); ?>"><?php echo htmlspecialchars($stx['nama'] . ' (' . $stx['nis'] . ' - ' . $stMondok . ')'); ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="grid grid-cols-3 gap-3">
                  <div class="col-span-3">
                    <label class="block font-bold text-slate-300 mb-1">Jenis Tagihan</label>
                    <select name="unit" id="add-spp-unit" onchange="var nom=this.options[this.selectedIndex].getAttribute('data-nom'); if(nom) document.getElementById('add-spp-nominal').value=nom;" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                      <option value="<?php echo htmlspecialchars($sppConfig['nama_tagihan_pondok']); ?>" data-nom="<?php echo (int)$sppConfig['nominal_pondok']; ?>"><?php echo htmlspecialchars($sppConfig['nama_tagihan_pondok']); ?> (Santri Mondok)</option>
                      <option value="<?php echo htmlspecialchars($sppConfig['nama_tagihan_ekstra']); ?>" data-nom="<?php echo (int)$sppConfig['nominal_ekstra']; ?>"><?php echo htmlspecialchars($sppConfig['nama_tagihan_ekstra']); ?> (Tidak Mondok)</option>
                      <option value="Madin" data-nom="75000">Madin</option>
                    </select>
                  </div>
                  <div class="col-span-2">
                    <label class="block font-bold text-slate-300 mb-1">Bulan</label>
                    <select name="bulan" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                      <?php
                        for ($mIdx = 1; $mIdx <= 12; $mIdx++) {
                            $sel = ($mIdx === (int)date('n')) ? 'selected' : '';
                            echo "<option value='$mIdx' $sel>" . spp_int_to_month($mIdx) . "</option>";
                        }
                      ?>
                    </select>
                  </div>
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Tahun</label>
                    <input type="number" name="tahun" value="<?php echo date('Y'); ?>" required class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono">
                  </div>
                </div>
                <div>
                  <label class="block font-bold text-slate-300 mb-1">Nominal (Rp)</label>
                  <input type="number" name="nominal" id="add-spp-nominal" value="<?php echo (int)$sppConfig['nominal_pondok']; ?>" required class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono">
                </div>
                <div class="pt-3 flex justify-end space-x-2">
                  <button type="button" onclick="document.getElementById('modal-add-spp').classList.add('hidden');" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300">Batal</button>
                  <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold">Terbitkan Tagihan</button>
                </div>
              </form>
            </div>
          </div>
        <?php endif; ?>

        <!-- Modal Preview Bukti Pembayaran Wali -->
        <div id="modal-bukti-spp" class="hidden fixed inset-0 z-50 bg-black/80 flex items-center justify-center p-4">
          <div class="glass-panel w-full max-w-lg rounded-3xl p-6 border border-cyan-500/40 bg-[#041d16] text-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60">
              <h3 class="text-sm font-black text-white flex items-center space-x-2">
                <i class="fas fa-image text-cyan-400"></i>
                <span>Bukti Pembayaran Transfer Wali</span>
              </h3>
              <button type="button" onclick="document.getElementById('modal-bukti-spp').classList.add('hidden');" class="text-slate-400 hover:text-white"><i class="fas fa-times"></i></button>
            </div>
            <div class="space-y-1">
              <div class="text-white font-bold" id="bukti-nama-santri"></div>
              <div class="text-[11px] text-slate-400" id="bukti-tgl-upload"></div>
              <div class="text-[11px] text-amber-300 italic" id="bukti-catatan-wali"></div>
            </div>
            <div class="rounded-2xl overflow-hidden bg-[#031510] border border-emerald-900/60 p-2 text-center max-h-96 overflow-y-auto">
              <img id="bukti-img-preview" src="" alt="Bukti Transfer" class="max-w-full mx-auto rounded-xl">
              <a id="bukti-link-file" href="" target="_blank" class="inline-block mt-2 text-cyan-300 hover:underline font-bold">Buka File di Tab Baru</a>
            </div>
          </div>
        </div>
        <script>
          function openBuktiPreview(data) {
            document.getElementById('bukti-nama-santri').textContent = 'Santri: ' + (data.nama || '-');
            document.getElementById('bukti-tgl-upload').textContent = data.tgl ? ('Diunggah: ' + data.tgl) : '';
            document.getElementById('bukti-catatan-wali').textContent = data.catatan ? ('Catatan Wali: "' + data.catatan + '"') : '';
            const img = document.getElementById('bukti-img-preview');
            const link = document.getElementById('bukti-link-file');
            link.href = data.img;
            if ((data.img || '').toLowerCase().endsWith('.pdf')) {
              img.classList.add('hidden');
            } else {
              img.src = data.img;
              img.classList.remove('hidden');
            }
            document.getElementById('modal-bukti-spp').classList.remove('hidden');
          }
        </script>
