<?php
// ==============================================================================
// MODUL PENDAFTAR PSB ONLINE DENGAN FITUR FOTO BERKAS & KELENGKAPAN DATA
// ==============================================================================
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($userRole === 'yayasan') {
        $error_msg = 'Akses Ditolak: Akun Pimpinan & Yayasan bersifat Read-Only.';
    } else {
        if ($action === 'update_psb_status') {
            $id = $_POST['id'] ?? '';
            $status = $_POST['status'] ?? 'Menunggu';
            $catatan = trim($_POST['catatan_admin'] ?? '');
            $res = update_psb_status($id, $status, $catatan);
            if ($res) {
                $namaSantri = $res['nama'] ?? ($res['nama_lengkap'] ?? 'Santri');
                $success_msg = "Status pendaftar " . htmlspecialchars($namaSantri) . " berhasil diubah ke: " . htmlspecialchars($status);
                if ($status === 'Diterima') {
                    $success_msg .= " (Otomatis masuk ke Data Santri Umum & notifikasi dipersiapkan).";
                    $santriList = get_all_santri();
                }
            } else {
                $error_msg = "Gagal memperbarui status pendaftar PSB.";
            }
            $psbList = get_all_psb();
        } elseif ($action === 'upload_berkas_admin') {
            $id = $_POST['id'] ?? '';
            $jenisBerkas = $_POST['jenis_berkas'] ?? ''; // berkas_kk, berkas_akta, berkas_ijazah
            
            if (!in_array($jenisBerkas, ['berkas_kk', 'berkas_akta', 'berkas_ijazah'])) {
                $error_msg = "Jenis berkas persyaratan tidak valid.";
            } elseif (!isset($_FILES['file_berkas']) || $_FILES['file_berkas']['error'] !== UPLOAD_ERR_OK) {
                $error_msg = "Silakan pilih file berkas foto/dokumen untuk diunggah.";
            } else {
                $uploadDir = __DIR__ . '/../../uploads/psb/';
                if (!is_dir($uploadDir)) @mkdir($uploadDir, 0777, true);

                $allowed = ['jpg', 'jpeg', 'png', 'pdf', 'webp', 'svg'];
                $ext = strtolower(pathinfo($_FILES['file_berkas']['name'], PATHINFO_EXTENSION));

                if (!in_array($ext, $allowed)) {
                    $error_msg = "Format file tidak didukung! Gunakan format JPG, PNG, PDF, atau SVG.";
                } else {
                    $newFileName = $jenisBerkas . '_' . time() . '_' . rand(100, 999) . '.' . $ext;
                    $dest = $uploadDir . $newFileName;

                    if (move_uploaded_file($_FILES['file_berkas']['tmp_name'], $dest)) {
                        $savedPath = 'uploads/psb/' . $newFileName;
                        
                        // Update in psb.json
                        $allPsb = get_all_psb();
                        $targetNama = '';
                        foreach ($allPsb as &$entry) {
                            if ((string)$entry['id'] === (string)$id || ($entry['no_daftar'] ?? '') === (string)$id) {
                                $entry[$jenisBerkas] = $savedPath;
                                $targetNama = $entry['nama'] ?? 'Santri';
                                break;
                            }
                        }
                        save_all_psb($allPsb);
                        $psbList = $allPsb;
                        
                        $labelMap = [
                            'berkas_kk' => 'Kartu Keluarga (KK)',
                            'berkas_akta' => 'Akta Kelahiran',
                            'berkas_ijazah' => 'Ijazah / SKL'
                        ];
                        $success_msg = "Berkas " . ($labelMap[$jenisBerkas] ?? $jenisBerkas) . " untuk ananda " . htmlspecialchars($targetNama) . " berhasil disimpan!";
                    } else {
                        $error_msg = "Gagal memindahkan file berkas yang diunggah ke folder penyimpanan.";
                    }
                }
            }
        }
    }
}

// Perhitungan Ringkasan Berkas
$totalPendaftar = count($psbList);
$totalMenunggu = count(array_filter($psbList, fn($p) => ($p['status'] ?? '') === 'Menunggu Validasi' || ($p['status'] ?? '') === 'Menunggu'));
$totalDiterima = count(array_filter($psbList, fn($p) => ($p['status'] ?? '') === 'Diterima' || ($p['status'] ?? '') === 'Terverifikasi'));
$totalLengkap = count(array_filter($psbList, function($p) {
    return !empty($p['berkas_kk']) && !empty($p['berkas_akta']) && !empty($p['berkas_ijazah']);
}));
?>

<!-- Header Section -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h2 class="text-xl sm:text-2xl font-black text-white flex items-center space-x-2">
      <span class="w-10 h-10 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center">
        <i class="fas fa-user-plus"></i>
      </span>
      <span>Pendaftar PSB Online Terpadu</span>
    </h2>
    <p class="text-xs text-slate-400 mt-1">Verifikasi kelengkapan berkas persyaratan calon santri (KK, Akta Kelahiran, Ijazah/SKL). Santri yang diterima otomatis masuk ke Data Santri Umum.</p>
  </div>
  <a href="../psb-online.php" target="_blank" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-amber-400 to-yellow-500 hover:from-amber-300 hover:to-yellow-400 text-slate-950 font-black text-xs shadow-lg flex items-center space-x-2 transition shrink-0">
    <i class="fas fa-external-link-alt"></i>
    <span>Formulir PSB Publik</span>
  </a>
</div>

<!-- Ringkasan Statistik Berkas PSB -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4 mb-6">
  <div class="glass-panel p-4 rounded-2xl border border-emerald-800/40 bg-[#041a14] flex items-center space-x-3 shadow-lg">
    <div class="w-10 h-10 rounded-xl bg-blue-500/20 text-blue-400 flex items-center justify-center text-lg">
      <i class="fas fa-users"></i>
    </div>
    <div>
      <div class="text-lg font-black text-white"><?php echo $totalPendaftar; ?></div>
      <div class="text-[11px] text-slate-400">Total Pendaftar</div>
    </div>
  </div>

  <div class="glass-panel p-4 rounded-2xl border border-emerald-800/40 bg-[#041a14] flex items-center space-x-3 shadow-lg">
    <div class="w-10 h-10 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center text-lg">
      <i class="fas fa-clock"></i>
    </div>
    <div>
      <div class="text-lg font-black text-amber-400"><?php echo $totalMenunggu; ?></div>
      <div class="text-[11px] text-slate-400">Perlu Verifikasi</div>
    </div>
  </div>

  <div class="glass-panel p-4 rounded-2xl border border-emerald-800/40 bg-[#041a14] flex items-center space-x-3 shadow-lg">
    <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-lg">
      <i class="fas fa-user-check"></i>
    </div>
    <div>
      <div class="text-lg font-black text-emerald-400"><?php echo $totalDiterima; ?></div>
      <div class="text-[11px] text-slate-400">Diterima / Lulus</div>
    </div>
  </div>

  <div class="glass-panel p-4 rounded-2xl border border-emerald-800/40 bg-[#041a14] flex items-center space-x-3 shadow-lg">
    <div class="w-10 h-10 rounded-xl bg-teal-500/20 text-teal-400 flex items-center justify-center text-lg">
      <i class="fas fa-file-check"></i>
    </div>
    <div>
      <div class="text-lg font-black text-teal-300"><?php echo $totalLengkap; ?> / <?php echo $totalPendaftar; ?></div>
      <div class="text-[11px] text-slate-400">Berkas 100% Lengkap</div>
    </div>
  </div>
</div>

<!-- Tabel Pendaftar PSB -->
<div class="glass-panel rounded-3xl border border-emerald-900/60 overflow-hidden bg-[#041a14] shadow-2xl">
  <div class="overflow-x-auto text-xs">
    <table class="w-full text-left border-collapse">
      <thead>
        <tr class="bg-[#031510] border-b border-emerald-900/70 text-slate-400 uppercase text-[10px] font-bold">
          <th class="py-3.5 px-4">No. Daftar &amp; Nama Santri</th>
          <th class="py-3.5 px-4">Program Pilihan</th>
          <th class="py-3.5 px-4">Wali &amp; Kontak</th>
          <th class="py-3.5 px-4">Foto Kelengkapan Berkas</th>
          <th class="py-3.5 px-4">Status Verifikasi</th>
          <th class="py-3.5 px-4 text-center">Tindakan</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-emerald-950/60">
        <?php if (empty($psbList)): ?>
          <tr><td colspan="6" class="py-8 text-center text-slate-400 italic">Belum ada pendaftar PSB online terdaftar.</td></tr>
        <?php else: ?>
          <?php foreach ($psbList as $p): 
            $noDaftar = !empty($p['no_daftar']) ? $p['no_daftar'] : (!empty($p['no_pendaftaran']) ? $p['no_pendaftaran'] : 'PSB-' . $p['id']);
            $namaWali = !empty($p['nama_wali']) ? $p['nama_wali'] : (!empty($p['wali']) ? $p['wali'] : '-');
            $waWali = !empty($p['wa_wali']) ? $p['wa_wali'] : '-';
            
            // Cek kelengkapan berkas
            $hasKK = !empty($p['berkas_kk']);
            $hasAkta = !empty($p['berkas_akta']);
            $hasIjazah = !empty($p['berkas_ijazah']);
            $countBerkas = ($hasKK ? 1 : 0) + ($hasAkta ? 1 : 0) + ($hasIjazah ? 1 : 0);

            // Program label
            $programStr = '';
            if (!empty($p['programs']) && is_array($p['programs'])) {
                $programStr = implode(', ', $p['programs']);
            } elseif (!empty($p['program'])) {
                $programStr = is_array($p['program']) ? implode(', ', $p['program']) : $p['program'];
            } else {
                $formal = $p['pilihan_formal'] ?? '';
                $madin = $p['pilihan_madin'] ?? '';
                $programStr = trim("$formal / $madin", ' /');
                if (empty($programStr)) $programStr = 'Pondok / Madin';
            }

            // Encode data for modal inspection
            $jsonData = htmlspecialchars(json_encode([
                'id' => $p['id'] ?? '',
                'no_daftar' => $noDaftar,
                'nama' => $p['nama'] ?? '',
                'nik' => $p['nik'] ?? '-',
                'gender' => $p['gender'] ?? 'Putra',
                'tempat_lahir' => $p['tempat_lahir'] ?? '-',
                'tanggal_lahir' => $p['tanggal_lahir'] ?? '-',
                'asal_sekolah' => $p['asal_sekolah'] ?? '-',
                'program' => $programStr,
                'nama_wali' => $namaWali,
                'wa_wali' => $waWali,
                'alamat' => $p['alamat'] ?? '-',
                'berkas_kk' => $p['berkas_kk'] ?? '',
                'berkas_akta' => $p['berkas_akta'] ?? '',
                'berkas_ijazah' => $p['berkas_ijazah'] ?? '',
                'status' => $p['status'] ?? 'Menunggu Validasi',
                'catatan' => $p['catatan'] ?? '',
                'tanggal' => $p['tanggal'] ?? date('Y-m-d')
            ]), ENT_QUOTES, 'UTF-8');
          ?>
            <tr class="hover:bg-emerald-900/20 transition">
              <!-- 1. No. Daftar & Nama -->
              <td class="py-3 px-4">
                <div class="font-bold text-white text-sm"><?php echo htmlspecialchars($p['nama'] ?? ''); ?></div>
                <div class="flex items-center space-x-1.5 mt-0.5">
                  <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-emerald-950/80 text-amber-400 border border-emerald-800/50"><?php echo htmlspecialchars($noDaftar); ?></span>
                  <span class="text-[10px] text-slate-400 font-medium">(<?php echo htmlspecialchars($p['gender'] ?? 'Putra'); ?>)</span>
                </div>
                <?php if (!empty($p['asal_sekolah'])): ?>
                  <div class="text-[10px] text-slate-400 mt-0.5 italic">
                    <i class="fas fa-school text-emerald-500 mr-1"></i><?php echo htmlspecialchars($p['asal_sekolah']); ?>
                  </div>
                <?php endif; ?>
              </td>

              <!-- 2. Program Pilihan -->
              <td class="py-3 px-4">
                <span class="px-2.5 py-1 rounded-xl bg-[#031510] text-emerald-300 border border-emerald-800/60 font-semibold text-[11px] block w-fit">
                  <?php echo htmlspecialchars($programStr); ?>
                </span>
                <span class="text-[10px] text-slate-500 mt-1 block">Daftar: <?php echo htmlspecialchars($p['tanggal'] ?? '-'); ?></span>
              </td>

              <!-- 3. Wali & WhatsApp -->
              <td class="py-3 px-4">
                <div class="font-semibold text-white"><?php echo htmlspecialchars($namaWali); ?></div>
                <?php if ($waWali !== '-'): ?>
                  <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $waWali); ?>?text=Assalamu'alaikum%20Bpk/Ibu%20<?php echo urlencode($namaWali); ?>,%20terkait%20pendaftaran%20ananda%20*<?php echo urlencode($p['nama'] ?? ''); ?>*%20di%20PP%20Miftahul%20Arifin." target="_blank" class="inline-flex items-center space-x-1 text-[11px] text-emerald-400 hover:text-emerald-300 font-mono mt-0.5 transition">
                    <i class="fab fa-whatsapp text-emerald-400"></i>
                    <span><?php echo htmlspecialchars($waWali); ?></span>
                  </a>
                <?php else: ?>
                  <span class="text-[11px] text-slate-500">-</span>
                <?php endif; ?>
              </td>

              <!-- 4. FOTO & KELENGKAPAN BERKAS -->
              <td class="py-3 px-4">
                <div class="space-y-1.5">
                  <!-- Status Ringkasan -->
                  <div class="flex items-center space-x-2">
                    <?php if ($countBerkas === 3): ?>
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-950 text-emerald-300 border border-emerald-600/60 flex items-center space-x-1">
                        <i class="fas fa-check-double text-emerald-400"></i>
                        <span>3/3 Lengkap</span>
                      </span>
                    <?php elseif ($countBerkas > 0): ?>
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-950 text-amber-300 border border-amber-600/60 flex items-center space-x-1">
                        <i class="fas fa-exclamation-circle text-amber-400"></i>
                        <span><?php echo $countBerkas; ?>/3 Berkas</span>
                      </span>
                    <?php else: ?>
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-950 text-rose-300 border border-rose-800/60 flex items-center space-x-1">
                        <i class="fas fa-times-circle text-rose-400"></i>
                        <span>Belum Ada</span>
                      </span>
                    <?php endif; ?>

                    <!-- Tombol Periksa Berkas -->
                    <button type="button" onclick="openModalBerkasPsb(<?php echo $jsonData; ?>)" class="px-2.5 py-1 rounded-xl bg-gradient-to-r from-teal-700 to-emerald-700 hover:from-teal-600 hover:to-emerald-600 text-white font-bold text-[10px] shadow transition flex items-center space-x-1">
                      <i class="fas fa-images"></i>
                      <span>Lihat Berkas</span>
                    </button>
                  </div>

                  <!-- Document Badges (KK, Akta, Ijazah) -->
                  <div class="flex items-center space-x-1 text-[10px]">
                    <span class="px-1.5 py-0.5 rounded <?php echo $hasKK ? 'bg-emerald-900/70 text-emerald-200 border border-emerald-700/60 font-bold' : 'bg-slate-800/50 text-slate-500 line-through'; ?>" title="<?php echo $hasKK ? 'Kartu Keluarga Terunggah' : 'Kartu Keluarga Belum Ada'; ?>">
                      KK
                    </span>
                    <span class="px-1.5 py-0.5 rounded <?php echo $hasAkta ? 'bg-emerald-900/70 text-emerald-200 border border-emerald-700/60 font-bold' : 'bg-slate-800/50 text-slate-500 line-through'; ?>" title="<?php echo $hasAkta ? 'Akta Kelahiran Terunggah' : 'Akta Kelahiran Belum Ada'; ?>">
                      Akta
                    </span>
                    <span class="px-1.5 py-0.5 rounded <?php echo $hasIjazah ? 'bg-emerald-900/70 text-emerald-200 border border-emerald-700/60 font-bold' : 'bg-slate-800/50 text-slate-500 line-through'; ?>" title="<?php echo $hasIjazah ? 'Ijazah / SKL Terunggah' : 'Ijazah / SKL Belum Ada'; ?>">
                      Ijazah
                    </span>
                  </div>
                </div>
              </td>

              <!-- 5. Status Verifikasi -->
              <td class="py-3 px-4">
                <?php
                  $st = $p['status'] ?? 'Menunggu Validasi';
                  $badgeClass = 'bg-amber-950 text-amber-300 border-amber-700/50';
                  if ($st === 'Diterima' || $st === 'Terverifikasi') $badgeClass = 'bg-emerald-950 text-emerald-300 border-emerald-700/50';
                  if ($st === 'Ditolak') $badgeClass = 'bg-rose-950 text-rose-300 border-rose-700/50';
                ?>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold border <?php echo $badgeClass; ?> inline-block">
                  <?php echo htmlspecialchars($st); ?>
                </span>
                <?php if (!empty($p['catatan'])): ?>
                  <div class="text-[10px] text-slate-400 mt-1 italic max-w-xs truncate" title="<?php echo htmlspecialchars($p['catatan']); ?>">
                    "<?php echo htmlspecialchars($p['catatan']); ?>"
                  </div>
                <?php endif; ?>
              </td>

              <!-- 6. Tindakan Cepat -->
              <td class="py-3 px-4 text-center">
                <?php if ($userRole === 'yayasan'): ?>
                  <span class="text-[11px] text-slate-500 italic">Read-Only</span>
                <?php else: ?>
                  <div class="flex items-center justify-center space-x-1.5">
                    <form method="POST" action="index.php?menu=psb_online" class="inline">
                      <input type="hidden" name="action" value="update_psb_status">
                      <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                      <input type="hidden" name="status" value="Diterima">
                      <button type="submit" onclick="return confirm('Terima pendaftaran ananda <?php echo htmlspecialchars(addslashes($p['nama'])); ?>? Data otomatis masuk ke Santri Aktif.');" class="px-2.5 py-1.5 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-[10px] transition shadow flex items-center space-x-1" title="Terima Santri">
                        <i class="fas fa-check"></i> <span>Terima</span>
                      </button>
                    </form>
                    <form method="POST" action="index.php?menu=psb_online" class="inline">
                      <input type="hidden" name="action" value="update_psb_status">
                      <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                      <input type="hidden" name="status" value="Ditolak">
                      <button type="submit" onclick="return confirm('Tolak pendaftaran ananda <?php echo htmlspecialchars(addslashes($p['nama'])); ?>?');" class="px-2.5 py-1.5 rounded-xl bg-rose-800 hover:bg-rose-700 text-white font-bold text-[10px] transition shadow flex items-center space-x-1" title="Tolak Pendaftaran">
                        <i class="fas fa-times"></i> <span>Tolak</span>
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

<!-- ========================================================================= -->
<!-- MODAL DETAIL KELENGKAPAN BERKAS & VALIDASI PSB (MODERN DARK EMERALD)       -->
<!-- ========================================================================= -->
<div id="modal-berkas-psb" class="hidden fixed inset-0 z-50 bg-black/85 flex items-center justify-center p-3 sm:p-4 backdrop-blur-sm">
  <div class="glass-panel w-full max-w-4xl rounded-3xl p-5 sm:p-6 border border-emerald-500/50 bg-[#041d16] text-xs shadow-2xl flex flex-col max-h-[92vh] overflow-hidden">
    
    <!-- Header Modal -->
    <div class="flex items-center justify-between pb-3.5 border-b border-emerald-900/60 mb-4 shrink-0">
      <div class="flex items-center space-x-3">
        <div class="w-10 h-10 rounded-2xl bg-teal-500/20 text-teal-300 flex items-center justify-center text-lg shadow-inner">
          <i class="fas fa-folder-open"></i>
        </div>
        <div>
          <h3 class="text-sm sm:text-base font-black text-white flex items-center space-x-2">
            <span id="modal-psb-nama">Nama Calon Santri</span>
            <span id="modal-psb-badge-status" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-950 text-amber-300 border border-amber-700/60">Menunggu</span>
          </h3>
          <p class="text-[11px] text-emerald-400 font-mono" id="modal-psb-nodp">No. Pendaftaran: PSB-2025-xxx</p>
        </div>
      </div>
      <button type="button" onclick="closeModalBerkasPsb()" class="w-8 h-8 rounded-xl bg-slate-800/80 hover:bg-rose-900/50 text-slate-400 hover:text-white flex items-center justify-center transition">
        <i class="fas fa-times text-sm"></i>
      </button>
    </div>

    <!-- Scrollable Body Container -->
    <div class="flex-1 overflow-y-auto space-y-5 pr-1">

      <!-- Biodata Singkat Card -->
      <div class="p-4 rounded-2xl bg-[#031510] border border-emerald-900/60">
        <h4 class="text-xs font-bold text-amber-400 mb-2 flex items-center space-x-1.5 uppercase tracking-wider">
          <i class="fas fa-id-card"></i>
          <span>Biodata Calon Santri &amp; Orang Tua</span>
        </h4>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-[11px]">
          <div>
            <span class="text-slate-400 block text-[10px]">NIK Santri:</span>
            <strong id="modal-psb-nik" class="text-white font-mono">-</strong>
          </div>
          <div>
            <span class="text-slate-400 block text-[10px]">Jenis Kelamin:</span>
            <strong id="modal-psb-gender" class="text-emerald-300">-</strong>
          </div>
          <div>
            <span class="text-slate-400 block text-[10px]">Tempat, Tgl Lahir:</span>
            <strong id="modal-psb-ttl" class="text-white">-</strong>
          </div>
          <div>
            <span class="text-slate-400 block text-[10px]">Asal Sekolah:</span>
            <strong id="modal-psb-asal" class="text-white">-</strong>
          </div>
          <div>
            <span class="text-slate-400 block text-[10px]">Program Pilihan:</span>
            <strong id="modal-psb-program" class="text-amber-300">-</strong>
          </div>
          <div>
            <span class="text-slate-400 block text-[10px]">Nama Wali Santri:</span>
            <strong id="modal-psb-wali" class="text-white">-</strong>
          </div>
          <div>
            <span class="text-slate-400 block text-[10px]">No. WhatsApp Wali:</span>
            <div id="modal-psb-wa-container" class="mt-0.5"></div>
          </div>
          <div>
            <span class="text-slate-400 block text-[10px]">Tanggal Mendaftar:</span>
            <strong id="modal-psb-tgl" class="text-slate-300 font-mono">-</strong>
          </div>
        </div>
        <div class="mt-2.5 pt-2 border-t border-emerald-900/40 text-[11px]">
          <span class="text-slate-400 text-[10px] block">Alamat Domisili:</span>
          <span id="modal-psb-alamat" class="text-slate-200 italic">-</span>
        </div>
      </div>

      <!-- FOTO BERKAS PERSYARATAN (3 DOKUMEN: KK, AKTA, IJAZAH) -->
      <div>
        <div class="flex items-center justify-between mb-3">
          <h4 class="text-xs sm:text-sm font-black text-white flex items-center space-x-2">
            <span class="w-6 h-6 rounded-lg bg-teal-500/20 text-teal-400 flex items-center justify-center text-xs">
              <i class="fas fa-images"></i>
            </span>
            <span>Foto &amp; Dokumen Persyaratan Santri</span>
          </h4>
          <span class="text-[10px] text-slate-400 italic">Klik foto untuk melihat tampilan penuh / unduh</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

          <!-- 1. KARTU KELUARGA (KK) -->
          <div class="p-3.5 rounded-2xl bg-[#031510] border border-emerald-800/60 flex flex-col justify-between">
            <div>
              <div class="flex items-center justify-between mb-2">
                <span class="font-bold text-white flex items-center space-x-1.5">
                  <i class="fas fa-file-invoice text-emerald-400"></i>
                  <span>Kartu Keluarga (KK)</span>
                </span>
                <span id="badge-status-kk" class="px-2 py-0.5 rounded text-[9px] font-bold">-</span>
              </div>

              <!-- Preview Frame -->
              <div class="relative w-full h-44 rounded-xl overflow-hidden bg-black/60 border border-emerald-900/80 flex items-center justify-center mb-2.5 group">
                <img id="img-preview-kk" src="" alt="Preview Kartu Keluarga" class="w-full h-full object-contain cursor-pointer transition-transform duration-300 group-hover:scale-105" onclick="previewLargeDoc(this.src, 'Kartu Keluarga (KK)')">
                <div id="placeholder-kk" class="hidden text-center p-3 text-slate-500">
                  <i class="fas fa-file-excel text-3xl mb-1 text-slate-600 block"></i>
                  <span class="text-[10px]">Belum Ada Berkas KK</span>
                </div>
              </div>

              <!-- Action Links -->
              <div id="actions-kk" class="flex items-center justify-between text-[11px] mb-2">
                <button type="button" onclick="previewLargeDoc(document.getElementById('img-preview-kk').src, 'Kartu Keluarga (KK)')" class="text-teal-400 hover:text-teal-300 font-bold flex items-center space-x-1">
                  <i class="fas fa-search-plus"></i> <span>Perbesar</span>
                </button>
                <a id="download-kk" href="#" target="_blank" download class="text-amber-400 hover:text-amber-300 font-bold flex items-center space-x-1">
                  <i class="fas fa-download"></i> <span>Unduh</span>
                </a>
              </div>
            </div>

            <!-- Upload / Ganti Form by Admin -->
            <form method="POST" action="index.php?menu=psb_online" enctype="multipart/form-data" class="pt-2 border-t border-emerald-900/40">
              <input type="hidden" name="action" value="upload_berkas_admin">
              <input type="hidden" name="id" id="upload-id-kk">
              <input type="hidden" name="jenis_berkas" value="berkas_kk">
              <label class="block text-[10px] text-slate-400 mb-1">Unggah / Ganti Berkas KK:</label>
              <div class="flex items-center space-x-1.5">
                <input type="file" name="file_berkas" accept="image/*,.pdf,.svg" required class="w-full text-[10px] text-slate-400 file:mr-1.5 file:py-0.5 file:px-2 file:rounded file:border-0 file:text-[9px] file:font-bold file:bg-emerald-800 file:text-white cursor-pointer border border-emerald-900/80 rounded p-0.5 bg-[#02100b]">
                <button type="submit" class="p-1 px-2 rounded bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-[10px] transition" title="Simpan Berkas">
                  <i class="fas fa-upload"></i>
                </button>
              </div>
            </form>
          </div>

          <!-- 2. AKTA KELAHIRAN -->
          <div class="p-3.5 rounded-2xl bg-[#031510] border border-emerald-800/60 flex flex-col justify-between">
            <div>
              <div class="flex items-center justify-between mb-2">
                <span class="font-bold text-white flex items-center space-x-1.5">
                  <i class="fas fa-certificate text-teal-400"></i>
                  <span>Akta Kelahiran</span>
                </span>
                <span id="badge-status-akta" class="px-2 py-0.5 rounded text-[9px] font-bold">-</span>
              </div>

              <!-- Preview Frame -->
              <div class="relative w-full h-44 rounded-xl overflow-hidden bg-black/60 border border-emerald-900/80 flex items-center justify-center mb-2.5 group">
                <img id="img-preview-akta" src="" alt="Preview Akta Kelahiran" class="w-full h-full object-contain cursor-pointer transition-transform duration-300 group-hover:scale-105" onclick="previewLargeDoc(this.src, 'Akta Kelahiran')">
                <div id="placeholder-akta" class="hidden text-center p-3 text-slate-500">
                  <i class="fas fa-file-excel text-3xl mb-1 text-slate-600 block"></i>
                  <span class="text-[10px]">Belum Ada Akta</span>
                </div>
              </div>

              <!-- Action Links -->
              <div id="actions-akta" class="flex items-center justify-between text-[11px] mb-2">
                <button type="button" onclick="previewLargeDoc(document.getElementById('img-preview-akta').src, 'Akta Kelahiran')" class="text-teal-400 hover:text-teal-300 font-bold flex items-center space-x-1">
                  <i class="fas fa-search-plus"></i> <span>Perbesar</span>
                </button>
                <a id="download-akta" href="#" target="_blank" download class="text-amber-400 hover:text-amber-300 font-bold flex items-center space-x-1">
                  <i class="fas fa-download"></i> <span>Unduh</span>
                </a>
              </div>
            </div>

            <!-- Upload / Ganti Form by Admin -->
            <form method="POST" action="index.php?menu=psb_online" enctype="multipart/form-data" class="pt-2 border-t border-emerald-900/40">
              <input type="hidden" name="action" value="upload_berkas_admin">
              <input type="hidden" name="id" id="upload-id-akta">
              <input type="hidden" name="jenis_berkas" value="berkas_akta">
              <label class="block text-[10px] text-slate-400 mb-1">Unggah / Ganti Berkas Akta:</label>
              <div class="flex items-center space-x-1.5">
                <input type="file" name="file_berkas" accept="image/*,.pdf,.svg" required class="w-full text-[10px] text-slate-400 file:mr-1.5 file:py-0.5 file:px-2 file:rounded file:border-0 file:text-[9px] file:font-bold file:bg-emerald-800 file:text-white cursor-pointer border border-emerald-900/80 rounded p-0.5 bg-[#02100b]">
                <button type="submit" class="p-1 px-2 rounded bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-[10px] transition" title="Simpan Berkas">
                  <i class="fas fa-upload"></i>
                </button>
              </div>
            </form>
          </div>

          <!-- 3. IJAZAH / SKL -->
          <div class="p-3.5 rounded-2xl bg-[#031510] border border-emerald-800/60 flex flex-col justify-between">
            <div>
              <div class="flex items-center justify-between mb-2">
                <span class="font-bold text-white flex items-center space-x-1.5">
                  <i class="fas fa-graduation-cap text-amber-400"></i>
                  <span>Ijazah / SKL</span>
                </span>
                <span id="badge-status-ijazah" class="px-2 py-0.5 rounded text-[9px] font-bold">-</span>
              </div>

              <!-- Preview Frame -->
              <div class="relative w-full h-44 rounded-xl overflow-hidden bg-black/60 border border-emerald-900/80 flex items-center justify-center mb-2.5 group">
                <img id="img-preview-ijazah" src="" alt="Preview Ijazah / SKL" class="w-full h-full object-contain cursor-pointer transition-transform duration-300 group-hover:scale-105" onclick="previewLargeDoc(this.src, 'Ijazah / SKL')">
                <div id="placeholder-ijazah" class="hidden text-center p-3 text-slate-500">
                  <i class="fas fa-file-excel text-3xl mb-1 text-slate-600 block"></i>
                  <span class="text-[10px]">Belum Ada Ijazah</span>
                </div>
              </div>

              <!-- Action Links -->
              <div id="actions-ijazah" class="flex items-center justify-between text-[11px] mb-2">
                <button type="button" onclick="previewLargeDoc(document.getElementById('img-preview-ijazah').src, 'Ijazah / SKL')" class="text-teal-400 hover:text-teal-300 font-bold flex items-center space-x-1">
                  <i class="fas fa-search-plus"></i> <span>Perbesar</span>
                </button>
                <a id="download-ijazah" href="#" target="_blank" download class="text-amber-400 hover:text-amber-300 font-bold flex items-center space-x-1">
                  <i class="fas fa-download"></i> <span>Unduh</span>
                </a>
              </div>
            </div>

            <!-- Upload / Ganti Form by Admin -->
            <form method="POST" action="index.php?menu=psb_online" enctype="multipart/form-data" class="pt-2 border-t border-emerald-900/40">
              <input type="hidden" name="action" value="upload_berkas_admin">
              <input type="hidden" name="id" id="upload-id-ijazah">
              <input type="hidden" name="jenis_berkas" value="berkas_ijazah">
              <label class="block text-[10px] text-slate-400 mb-1">Unggah / Ganti Berkas Ijazah:</label>
              <div class="flex items-center space-x-1.5">
                <input type="file" name="file_berkas" accept="image/*,.pdf,.svg" required class="w-full text-[10px] text-slate-400 file:mr-1.5 file:py-0.5 file:px-2 file:rounded file:border-0 file:text-[9px] file:font-bold file:bg-emerald-800 file:text-white cursor-pointer border border-emerald-900/80 rounded p-0.5 bg-[#02100b]">
                <button type="submit" class="p-1 px-2 rounded bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-[10px] transition" title="Simpan Berkas">
                  <i class="fas fa-upload"></i>
                </button>
              </div>
            </form>
          </div>

        </div>
      </div>

      <!-- Action Keputusan Verifikasi Form -->
      <div class="p-4 rounded-2xl bg-[#031510] border border-emerald-900/60">
        <h4 class="text-xs font-bold text-white mb-2 flex items-center space-x-1.5 uppercase tracking-wider">
          <i class="fas fa-clipboard-check text-emerald-400"></i>
          <span>Keputusan Verifikasi Panitia PSB</span>
        </h4>
        
        <form method="POST" action="index.php?menu=psb_online" class="space-y-3">
          <input type="hidden" name="action" value="update_psb_status">
          <input type="hidden" name="id" id="verify-psb-id">
          
          <div>
            <label class="block text-[11px] text-slate-300 font-semibold mb-1">Catatan Evaluasi / Alasan Keputusan (Opsional):</label>
            <input type="text" name="catatan_admin" id="verify-psb-catatan" placeholder="Contoh: Berkas telah lengkap & terverifikasi valid / Dokumen ijazah belum terbaca jelas" class="w-full bg-[#02100b] border border-emerald-800/80 rounded-xl px-3 py-2 text-white text-xs">
          </div>

          <div class="flex flex-wrap items-center justify-end gap-2 pt-1">
            <button type="submit" name="status" value="Menunggu Validasi" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs transition">
              <i class="fas fa-undo mr-1"></i> Set Menunggu
            </button>
            <button type="submit" name="status" value="Ditolak" onclick="return confirm('Tolak pendaftaran ini?');" class="px-4 py-2 rounded-xl bg-rose-800 hover:bg-rose-700 text-white font-bold text-xs transition shadow-lg shadow-rose-900/30">
              <i class="fas fa-times-circle mr-1"></i> Tolak Pendaftaran
            </button>
            <button type="submit" name="status" value="Diterima" onclick="return confirm('Terima calon santri ini? Data otomatis disinkronisasi ke Santri Umum.');" class="px-5 py-2 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-500 hover:from-emerald-500 hover:to-teal-400 text-white font-bold text-xs transition shadow-lg shadow-emerald-700/40">
              <i class="fas fa-check-circle mr-1"></i> Terima Calon Santri (Lulus)
            </button>
          </div>
        </form>
      </div>

    </div>

    <!-- Modal Footer -->
    <div class="pt-3 border-t border-emerald-900/60 flex items-center justify-between text-[11px] text-slate-400 shrink-0">
      <span><i class="fas fa-shield-alt text-emerald-400 mr-1"></i> Dokumen tersimpan aman di server pesantren.</span>
      <button type="button" onclick="closeModalBerkasPsb()" class="px-4 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold transition">Tutup</button>
    </div>

  </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL VIEWER FOTO DOKUMEN BESAR (LIGHTBOX)                                -->
<!-- ========================================================================= -->
<div id="modal-viewer-doc" class="hidden fixed inset-0 z-[60] bg-black/95 flex items-center justify-center p-3 sm:p-5 backdrop-blur-md">
  <div class="relative w-full max-w-4xl max-h-[95vh] flex flex-col bg-[#031510] border border-emerald-500/50 rounded-3xl p-4 shadow-2xl">
    <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60 mb-3">
      <h4 class="text-sm font-bold text-white flex items-center space-x-2">
        <i class="fas fa-file-alt text-amber-400"></i>
        <span id="viewer-doc-title">Lihat Dokumen</span>
      </h4>
      <div class="flex items-center space-x-2">
        <a id="viewer-doc-external" href="#" target="_blank" class="px-3 py-1 rounded-lg bg-teal-800 hover:bg-teal-700 text-white font-bold text-xs transition flex items-center space-x-1">
          <i class="fas fa-external-link-alt text-[10px]"></i>
          <span>Buka Tab Baru</span>
        </a>
        <button type="button" onclick="closeDocViewer()" class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-rose-900/50 text-slate-300 hover:text-white flex items-center justify-center transition">
          <i class="fas fa-times"></i>
        </button>
      </div>
    </div>
    
    <div class="flex-1 overflow-auto flex items-center justify-center bg-black/80 rounded-2xl p-2 min-h-[300px]">
      <img id="viewer-doc-img" src="" alt="Dokumen Penuh" class="max-w-full max-h-[75vh] object-contain rounded-lg shadow-2xl">
    </div>
  </div>
</div>

<script>
  function openModalBerkasPsb(data) {
    if (!data) return;

    // Fill Biodata
    document.getElementById('modal-psb-nama').textContent = data.nama || '-';
    document.getElementById('modal-psb-nodp').textContent = 'No. Pendaftaran: ' + (data.no_daftar || '-');
    document.getElementById('modal-psb-nik').textContent = data.nik || '-';
    document.getElementById('modal-psb-gender').textContent = data.gender || '-';
    document.getElementById('modal-psb-ttl').textContent = (data.tempat_lahir || '-') + ', ' + (data.tanggal_lahir || '-');
    document.getElementById('modal-psb-asal').textContent = data.asal_sekolah || '-';
    document.getElementById('modal-psb-program').textContent = data.program || '-';
    document.getElementById('modal-psb-wali').textContent = data.nama_wali || '-';
    document.getElementById('modal-psb-tgl').textContent = data.tanggal || '-';
    document.getElementById('modal-psb-alamat').textContent = data.alamat || '-';

    // Status Badge in Modal Header
    const badgeSt = document.getElementById('modal-psb-badge-status');
    const st = data.status || 'Menunggu Validasi';
    badgeSt.textContent = st;
    if (st === 'Diterima' || st === 'Terverifikasi') {
      badgeSt.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-950 text-emerald-300 border border-emerald-600';
    } else if (st === 'Ditolak') {
      badgeSt.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-950 text-rose-300 border border-rose-600';
    } else {
      badgeSt.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-950 text-amber-300 border border-amber-600';
    }

    // WA Button
    const waBox = document.getElementById('modal-psb-wa-container');
    const cleanWa = (data.wa_wali || '').replace(/[^0-9]/g, '');
    if (cleanWa) {
      waBox.innerHTML = `
        <a href="https://wa.me/${cleanWa}?text=Assalamu'alaikum%20Bpk/Ibu%20${encodeURIComponent(data.nama_wali || '')},%20terkait%20pendaftaran%20ananda%20*${encodeURIComponent(data.nama || '')}*%20di%20PP%20Miftahul%20Arifin." target="_blank" class="inline-flex items-center space-x-1.5 px-2 py-0.5 rounded-lg bg-emerald-900/60 hover:bg-emerald-800 text-emerald-300 text-[10px] font-mono transition border border-emerald-700/60">
          <i class="fab fa-whatsapp text-emerald-400"></i>
          <span>${data.wa_wali}</span>
        </a>
      `;
    } else {
      waBox.innerHTML = '<span class="text-slate-500 font-mono">-</span>';
    }

    // IDs for upload forms & verify form
    document.getElementById('verify-psb-id').value = data.id || '';
    document.getElementById('verify-psb-catatan').value = data.catatan || '';
    document.getElementById('upload-id-kk').value = data.id || '';
    document.getElementById('upload-id-akta').value = data.id || '';
    document.getElementById('upload-id-ijazah').value = data.id || '';

    // Render 3 Documents
    setupDocCard('kk', data.berkas_kk);
    setupDocCard('akta', data.berkas_akta);
    setupDocCard('ijazah', data.berkas_ijazah);

    // Show Modal
    document.getElementById('modal-berkas-psb').classList.remove('hidden');
  }

  function setupDocCard(type, filePath) {
    const imgEl = document.getElementById('img-preview-' + type);
    const placeholderEl = document.getElementById('placeholder-' + type);
    const badgeEl = document.getElementById('badge-status-' + type);
    const actionsEl = document.getElementById('actions-' + type);
    const downloadEl = document.getElementById('download-' + type);

    if (filePath && filePath.trim() !== '') {
      // Relative path fix for admin
      const fixedPath = filePath.startsWith('http') ? filePath : ('../' + filePath.replace(/^\.\//, ''));
      imgEl.src = fixedPath;
      imgEl.classList.remove('hidden');
      placeholderEl.classList.add('hidden');
      actionsEl.classList.remove('hidden');
      downloadEl.href = fixedPath;

      badgeEl.textContent = 'Terunggah';
      badgeEl.className = 'px-2 py-0.5 rounded text-[9px] font-bold bg-emerald-950 text-emerald-300 border border-emerald-700/60';
    } else {
      imgEl.src = '';
      imgEl.classList.add('hidden');
      placeholderEl.classList.remove('hidden');
      actionsEl.classList.add('hidden');

      badgeEl.textContent = 'Belum Ada';
      badgeEl.className = 'px-2 py-0.5 rounded text-[9px] font-bold bg-rose-950 text-rose-300 border border-rose-800/60';
    }
  }

  function closeModalBerkasPsb() {
    document.getElementById('modal-berkas-psb').classList.add('hidden');
  }

  function previewLargeDoc(src, title) {
    if (!src) return;
    document.getElementById('viewer-doc-title').textContent = title || 'Dokumen Persyaratan PSB';
    document.getElementById('viewer-doc-img').src = src;
    document.getElementById('viewer-doc-external').href = src;
    document.getElementById('modal-viewer-doc').classList.remove('hidden');
  }

  function closeDocViewer() {
    document.getElementById('modal-viewer-doc').classList.add('hidden');
  }

  // Close modals on Escape key
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      closeDocViewer();
      closeModalBerkasPsb();
    }
  });
</script>
