<?php
// ==============================================================================
// MODUL PRESENSI & EVALUASI DEWAN GURU (FOTO LIVE, GPS & REKAP KEPALA SEKOLAH)
// ==============================================================================
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_absen_guru') {
        $fotoBase64 = $_POST['foto_base64'] ?? '';
        if ($userRole === 'guru' && !empty($guruId)) {
            $_POST['guru_id'] = $guruId;
            $_POST['guru_nama'] = $guruNama;
            $_POST['jabatan'] = $guruJabatan;
        }
        $res = record_presensi_guru_mandiri($_POST, $fotoBase64);
        if (!empty($res['success'])) {
            $success_msg = $res['message'];
        } else {
            $error_msg = $res['message'] ?? 'Gagal memproses presensi guru.';
        }
        $absenGuruList = get_all_absen_guru();
    } elseif ($action === 'admin_edit_absen_guru') {
        $res = admin_save_or_edit_absen_guru($_POST);
        if ($res) {
            $success_msg = "Data presensi guru berhasil diperbarui oleh Administrator.";
        } else {
            $error_msg = "Gagal memperbarui data presensi guru.";
        }
        $absenGuruList = get_all_absen_guru();
    } elseif ($action === 'save_absen_config') {
        $newCfg = [
            'lat_sekolah' => (float)($_POST['lat_sekolah'] ?? -7.816400),
            'lng_sekolah' => (float)($_POST['lng_sekolah'] ?? 113.208100),
            'radius_meter' => (int)($_POST['radius_meter'] ?? 100),
            'jam_masuk_guru' => trim($_POST['jam_masuk_guru'] ?? '07:00'),
            'jam_pulang_guru' => trim($_POST['jam_pulang_guru'] ?? '14:00'),
            'opsi_hari_kbm' => trim($_POST['opsi_hari_kbm'] ?? 'kalender_bulan'),
            'hari_efektif_custom' => (int)($_POST['hari_efektif_custom'] ?? 0),
            'hari_libur' => isset($_POST['hari_libur']) ? (array)$_POST['hari_libur'] : ['Jumat', 'Ahad']
        ];
        save_absen_guru_config($newCfg);
        $absenCfg = $newCfg;
        $success_msg = "Pengaturan titik koordinat sekolah, radius, jam masuk, dan perhitungan hari KBM berhasil disimpan!";
    } elseif ($action === 'delete_absen_guru') {
        $id = $_POST['id'] ?? '';
        $res = delete_absen_guru($id);
        if ($res) {
            $success_msg = "Catatan presensi guru berhasil dihapus.";
        } else {
            $error_msg = "Gagal menghapus catatan presensi guru.";
        }
        $absenGuruList = get_all_absen_guru();
    }
}
?>
  <?php
    if (!isset($absenGuruList) || !is_array($absenGuruList)) {
        $absenGuruList = get_all_absen_guru();
    }
    if (!isset($absenCfg)) {
        $absenCfg = get_absen_guru_config();
    }

    $filter_tgl = trim($_GET['f_tgl'] ?? '');
    $filter_guru = trim($_GET['f_guru'] ?? '');
    $filter_tipe = trim($_GET['f_tipe'] ?? '');
    $filter_bulan = (int)($_GET['f_bln'] ?? date('n'));
    $filter_tahun = (int)($_GET['f_thn'] ?? date('Y'));
    $filter_unit = strtolower(trim($_GET['unit'] ?? ($_GET['f_unit'] ?? 'all')));
    if (!in_array($filter_unit, ['all', 'smp', 'sma', 'madin'])) {
        $filter_unit = 'all';
    }
    $admin_tab = trim($_GET['tab'] ?? 'evaluasi'); // 'evaluasi' or 'log'

    if (!isset($guruList) || !is_array($guruList)) {
        $guruList = get_all_guru();
    }

    $guruUnitMap = [];
    foreach ($guruList as $g) {
        $guruUnitMap[$g['id']] = strtoupper($g['kategori'] ?? 'SMP');
    }

    $countAll = count($guruList);
    $countSMP = count(array_filter($guruList, fn($g) => strtoupper($g['kategori'] ?? '') === 'SMP'));
    $countSMA = count(array_filter($guruList, fn($g) => strtoupper($g['kategori'] ?? '') === 'SMA'));
    $countMadin = count(array_filter($guruList, fn($g) => strtoupper($g['kategori'] ?? '') === 'MADIN'));

    $rekapEvaluasi = hitung_rekap_evaluasi_guru($filter_bulan, $filter_tahun);
    $hariEfektifBulan = $rekapEvaluasi['hari_efektif'];
    $top3Guru = $rekapEvaluasi['top_3'];
    $rekapGuruList = $rekapEvaluasi['rekap_list'];

    $top3All = array_slice($rekapGuruList, 0, 3);
    $top3SMP = array_slice(array_values(array_filter($rekapGuruList, fn($r) => strtoupper($r['kategori'] ?? '') === 'SMP')), 0, 3);
    $top3SMA = array_slice(array_values(array_filter($rekapGuruList, fn($r) => strtoupper($r['kategori'] ?? '') === 'SMA')), 0, 3);
    $top3Madin = array_slice(array_values(array_filter($rekapGuruList, fn($r) => strtoupper($r['kategori'] ?? '') === 'MADIN')), 0, 3);

    // Filter log absensi
    $filteredAbsenGuru = array_filter($absenGuruList, function($ag) use ($filter_tgl, $filter_guru, $filter_tipe, $filter_unit, $guruUnitMap) {
        if ($filter_tgl && ($ag['tanggal'] ?? '') !== $filter_tgl) return false;
        if ($filter_guru && (string)($ag['guru_id'] ?? '') !== $filter_guru && stripos($ag['guru_nama'] ?? '', $filter_guru) === false) return false;
        if ($filter_unit !== 'all') {
            $u = strtolower($guruUnitMap[$ag['guru_id'] ?? ''] ?? '');
            if ($u !== $filter_unit) return false;
        }
        if ($filter_tipe) {
            $agSt = strtolower($ag['status'] ?? '');
            $ft = strtolower($filter_tipe);
            if (in_array($ft, ['telat', 'terlambat'])) {
                if (!in_array($agSt, ['telat', 'terlambat'])) return false;
            } elseif (in_array($ft, ['tepat waktu', 'hadir'])) {
                if (!in_array($agSt, ['tepat waktu', 'hadir'])) return false;
            } else {
                if ($agSt !== $ft) return false;
            }
        }
        return true;
    });

    $todayStr = date('Y-m-d');
    $absenToday = array_filter($absenGuruList, fn($a) => ($a['tanggal'] ?? '') === $todayStr);
    $totalToday = count($absenToday);
    $totalMasukToday = count(array_filter($absenToday, fn($a) => !empty($a['jam_masuk'])));
    $totalPulangToday = count(array_filter($absenToday, fn($a) => !empty($a['jam_pulang'])));
    $totalIzinSakit = count(array_filter($absenToday, fn($a) => in_array(strtolower($a['status'] ?? ''), ['izin', 'sakit'])));

    // Data riwayat khusus guru yang login
    $myAbsenList = [];
    $myAbsenList = [];
    $myAbsenFilteredList = [];
    $myAbsenToday = null;
    $myPointsThisMonth = 0;
    $myTepatWaktu = 0;
    $myTelat = 0;
    $myIzinSakit = 0;

    $gFilterTgl = trim($_GET['g_tgl'] ?? '');
    $gFilterBln = $_GET['g_bln'] ?? date('m');
    $gFilterThn = $_GET['g_thn'] ?? date('Y');
    $currentMonthPrefix = ($gFilterBln === 'all')
        ? ($gFilterThn === 'all' ? '' : ($gFilterThn . '-'))
        : (($gFilterThn === 'all' ? date('Y') : $gFilterThn) . '-' . str_pad($gFilterBln, 2, '0', STR_PAD_LEFT));

    if ($userRole === 'guru') {
        foreach ($absenGuruList as $ag) {
            $isMine = (($ag['guru_id'] ?? '') === $guruId) || (!empty($guruNama) && ($ag['guru_nama'] ?? '') === $guruNama);
            if ($isMine) {
                $myAbsenList[] = $ag;
                if (($ag['tanggal'] ?? '') === $todayStr) {
                    $myAbsenToday = $ag;
                }
                $tglRec = $ag['tanggal'] ?? '';
                $matchPeriod = ($currentMonthPrefix === '') || (strpos($tglRec, $currentMonthPrefix) === 0);
                if ($matchPeriod) {
                    $st = strtolower($ag['status'] ?? '');
                    if ($st === 'tepat waktu' || $st === 'hadir') {
                        $myTepatWaktu++;
                        $myPointsThisMonth += 100;
                    } elseif ($st === 'telat' || $st === 'terlambat') {
                        $myTelat++;
                        $myPointsThisMonth += 70;
                    } elseif ($st === 'izin' || $st === 'sakit') {
                        $myIzinSakit++;
                        $myPointsThisMonth += 50;
                    }
                }
                if ($gFilterTgl !== '') {
                    if ($tglRec === $gFilterTgl) {
                        $myAbsenFilteredList[] = $ag;
                    }
                } elseif ($matchPeriod) {
                    $myAbsenFilteredList[] = $ag;
                }
            }
        }
    }
  ?>

  <?php if ($userRole === 'guru'): ?>
    <!-- ========================================================================= -->
    <!-- 1. TAMPILAN KHUSUS PORTAL DEWAN GURU (PRESENSI SELFIE LIVE & VERIFIKASI GPS) -->
    <!-- ========================================================================= -->

    <!-- Header Halaman Dewan Guru -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
      <div>
        <h2 class="text-xl sm:text-2xl font-black text-white flex items-center space-x-2">
          <span class="w-10 h-10 rounded-xl bg-teal-600/30 text-teal-400 flex items-center justify-center shrink-0">
            <i class="fas fa-camera-retro"></i>
          </span>
          <span>Presensi Mandiri Dewan Guru (Foto &amp; GPS)</span>
        </h2>
        <p class="text-xs text-slate-400 mt-1">Presensi kehadiran guru dengan kamera depan live &amp; verifikasi radius koordinat pesantren.</p>
      </div>

      <!-- Badge Info Guru & Ketentuan -->
      <div class="flex flex-wrap items-center gap-2">
        <div class="px-3 py-1.5 rounded-xl bg-[#041d16] border border-emerald-800 text-xs flex items-center space-x-2">
          <i class="fas fa-clock text-amber-400"></i>
          <span class="text-slate-300">Batas Masuk: <strong class="text-amber-300 font-mono"><?php echo htmlspecialchars($absenCfg['jam_masuk_guru']); ?> WIB</strong></span>
        </div>
        <div class="px-3 py-1.5 rounded-xl bg-[#041d16] border border-emerald-800 text-xs flex items-center space-x-2">
          <i class="fas fa-map-marker-alt text-teal-400"></i>
          <span class="text-slate-300">Radius Max: <strong class="text-teal-300 font-mono"><?php echo htmlspecialchars($absenCfg['radius_meter']); ?> Meter</strong></span>
        </div>
      </div>
    </div>

    <!-- FORMULIR UTAMA PRESENSI GURU MANDIRI -->
    <div class="glass-panel p-5 sm:p-6 rounded-3xl border border-emerald-800/60 bg-[#041d16] mb-8 shadow-2xl">
      <form method="POST" action="index.php?menu=absen_guru" id="form-presensi-guru-mandiri" onsubmit="return handlePresensiGuruMandiriSubmit(event);" class="space-y-6">
        <input type="hidden" name="action" value="add_absen_guru">
        <input type="hidden" name="guru_id" value="<?php echo htmlspecialchars($guruId); ?>">
        <input type="hidden" name="guru_nama" value="<?php echo htmlspecialchars($guruNama); ?>">
        <input type="hidden" name="jabatan" value="<?php echo htmlspecialchars($guruJabatan); ?>">
        <input type="hidden" name="latitude" id="guru-gps-lat" value="0">
        <input type="hidden" name="longitude" id="guru-gps-lng" value="0">
        <input type="hidden" name="jarak_meter" id="guru-gps-dist" value="0">
        <input type="hidden" name="foto_base64" id="presensi-foto-base64" value="">
        <input type="hidden" name="is_manual_kamera" id="is-manual-kamera" value="0">

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
          
          <!-- KOLOM KIRI (7 Kolom): KAMERA LIVE & INDIKATOR GPS -->
          <div class="lg:col-span-7 space-y-4">
            <div>
              <div class="flex items-center justify-between mb-2">
                <label class="block font-bold text-slate-200 text-xs flex items-center space-x-2">
                  <i class="fas fa-camera text-teal-400"></i>
                  <span id="label-cam-header">Kamera Live Depan (Selfie Wajah)</span>
                </label>
                <span id="cam-status-label" class="text-[10px] text-emerald-400 font-semibold flex items-center space-x-1">
                  <i class="fas fa-circle text-[7px] animate-pulse"></i>
                  <span>Kamera Siap</span>
                </span>
              </div>

              <!-- Viewfinder Kamera Live -->
              <div id="box-cam-live" class="relative rounded-2xl overflow-hidden border-2 border-teal-500/60 bg-black aspect-video flex items-center justify-center shadow-xl">
                <video id="guru-cam-video" autoplay playsinline class="w-full h-full object-cover"></video>
                
                <!-- Overlay Jam & Waktu Live -->
                <div class="absolute top-3 left-3 px-3 py-1.5 rounded-xl bg-black/80 border border-emerald-500/40 text-[11px] font-mono text-emerald-300 font-bold backdrop-blur-md flex items-center space-x-2">
                  <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                  <span id="guru-live-clock">Memuat waktu...</span>
                </div>

                <button type="button" onclick="toggleGuruCamFacing()" class="absolute top-3 right-3 px-2.5 py-1.5 rounded-xl bg-black/80 hover:bg-black border border-emerald-700 text-[11px] font-bold text-slate-200 transition backdrop-blur-md flex items-center space-x-1">
                  <i class="fas fa-sync-alt"></i>
                  <span>Putar Kamera</span>
                </button>
              </div>

              <!-- Viewfinder Preview Hasil Foto (Dari Kamera / Upload) -->
              <div id="box-cam-preview" class="hidden relative rounded-2xl overflow-hidden border-2 border-amber-400 bg-black aspect-video flex items-center justify-center shadow-xl">
                <img id="img-cam-result" src="" alt="Hasil Foto Presensi" class="w-full h-full object-contain">
                <div class="absolute top-3 left-3 px-3 py-1.5 rounded-xl bg-black/85 border border-amber-400/50 text-[11px] text-amber-300 font-bold backdrop-blur-md flex items-center space-x-1.5">
                  <i class="fas fa-check-circle text-emerald-400"></i>
                  <span id="label-foto-watermark-status">Foto &amp; Watermark Stempel Terverifikasi</span>
                </div>
              </div>

              <!-- Viewfinder Mode Absen Manual (Kamera Rusak / Error) -->
              <div id="box-cam-manual" class="hidden relative rounded-2xl overflow-hidden border-2 border-amber-500/70 bg-gradient-to-br from-[#021812] via-[#052319] to-[#0b3326] aspect-video flex flex-col items-center justify-center p-6 text-center shadow-xl">
                <div class="w-14 h-14 rounded-2xl bg-amber-500/20 text-amber-400 border border-amber-500/40 flex items-center justify-center text-2xl mb-2.5 shadow-lg">
                  <i class="fas fa-camera-slash"></i>
                </div>
                <h4 class="font-black text-white text-sm sm:text-base">Mode Absen Manual (Kamera HP Rusak)</h4>
                <p class="text-xs text-amber-200/90 mt-1 max-w-sm">
                  Kamera dinonaktifkan. Presensi tetap dicatat sah menggunakan identitas resmi guru &amp; verifikasi radius GPS pesantren.
                </p>
                <div class="mt-3 px-3 py-1.5 rounded-xl bg-black/70 border border-emerald-500/40 text-[11px] font-mono text-emerald-300 flex items-center space-x-2">
                  <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                  <span id="guru-manual-clock">Memuat waktu...</span>
                </div>
                <button type="button" onclick="toggleGuruManualMode()" class="mt-3 px-3 py-1 rounded-xl bg-slate-800 hover:bg-slate-700 text-[11px] text-teal-300 font-bold border border-teal-500/40 transition">
                  <i class="fas fa-video mr-1"></i> Beralih ke Kamera Live
                </button>
              </div>

              <!-- Canvas Stempel Watermark Tersembunyi -->
              <canvas id="guru-watermark-canvas" class="hidden"></canvas>
            </div>

            <!-- Tombol Aksi Jepret / Ulang -->
            <div class="space-y-2.5">
              <div class="flex items-center gap-3">
                <div id="ctrl-live-cam" class="flex-1">
                  <button type="button" onclick="captureGuruSelfie()" class="w-full py-3 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-black text-xs flex items-center justify-center space-x-2 shadow-lg shadow-emerald-950 transition">
                    <i class="fas fa-camera text-sm"></i>
                    <span>Ambil Foto Selfie Sekarang</span>
                  </button>
                </div>
                <div id="ctrl-preview-cam" class="hidden flex-1 flex items-center gap-2">
                  <button type="button" onclick="retakeGuruSelfie()" class="w-full py-3 rounded-2xl bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold text-xs flex items-center justify-center space-x-1.5 border border-emerald-800 transition">
                    <i class="fas fa-redo"></i>
                    <span>Foto Ulang</span>
                  </button>
                </div>
              </div>

              <!-- OPSI ALTERNATIF JIKA KAMERA HP RUSAK -->
              <div class="p-3 rounded-2xl bg-[#02130e] border border-amber-500/40 flex flex-wrap items-center justify-between gap-2.5 text-xs shadow-lg">
                <div class="flex items-center space-x-2.5">
                  <div class="w-7 h-7 rounded-lg bg-amber-500/20 text-amber-400 border border-amber-500/30 flex items-center justify-center text-xs shrink-0">
                    <i class="fas fa-tools"></i>
                  </div>
                  <div>
                    <span class="font-bold text-slate-200 block text-[11px]">Kamera HP Bermasalah / Rusak?</span>
                    <span class="text-[10px] text-slate-400">Pilih tombol absen manual atau unggah file foto dari HP.</span>
                  </div>
                </div>
                <div class="flex items-center gap-2">
                  <label class="cursor-pointer px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-600 text-slate-200 font-bold text-[11px] flex items-center space-x-1.5 transition shadow">
                    <i class="fas fa-file-upload text-teal-400"></i>
                    <span>Upload Foto</span>
                    <input type="file" id="input-upload-foto-guru" accept="image/*" class="hidden" onchange="handleGuruUploadFoto(event)">
                  </label>
                  <button type="button" id="btn-toggle-manual-kamera" onclick="toggleGuruManualMode()" class="px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-400 hover:to-amber-500 text-slate-950 font-black text-[11px] flex items-center space-x-1.5 transition shadow">
                    <i class="fas fa-clipboard-check"></i>
                    <span id="label-btn-manual-kamera">Absen Manual (Kamera Rusak)</span>
                  </button>
                </div>
              </div>
            </div>

            <!-- INDIKATOR STATUS GPS REAL-TIME -->
            <div id="gps-status-box" class="p-3.5 rounded-2xl bg-slate-900/90 border border-slate-700 text-slate-300 text-xs flex items-center justify-between gap-3">
              <div class="flex items-center space-x-2.5">
                <i class="fas fa-satellite-dish text-amber-400 text-base animate-pulse"></i>
                <div class="text-[11px]">
                  <span class="font-bold text-white block">Mendeteksi Posisi GPS...</span>
                  <span class="text-slate-400">Mohon izinkan akses lokasi pada browser perangkat Anda.</span>
                </div>
              </div>
              <button type="button" onclick="detectGuruGPS()" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-[10px] font-bold border border-slate-600 shrink-0">
                <i class="fas fa-sync-alt mr-1"></i> Refresh GPS
              </button>
            </div>

          </div>

          <!-- KOLOM KANAN (5 Kolom): DATA DIRI, STATUS HARI INI & PILIHAN PRESENSI -->
          <div class="lg:col-span-5 flex flex-col justify-between space-y-4">
            
            <!-- Kartu Identitas Guru Terkunci -->
            <div class="p-4 rounded-2xl bg-black/40 border border-emerald-900/60">
              <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Identitas Dewan Guru (Terkunci)</span>
              <div class="flex items-center space-x-3">
                <div class="w-11 h-11 rounded-xl bg-emerald-950 text-amber-400 border border-emerald-700/50 flex items-center justify-center text-lg font-bold shrink-0">
                  <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <div class="min-w-0">
                  <div class="font-black text-white text-sm truncate"><?php echo htmlspecialchars($guruNama); ?></div>
                  <div class="text-[11px] text-emerald-400 font-semibold truncate"><?php echo htmlspecialchars($guruJabatan); ?></div>
                  <div class="text-[10px] text-slate-400 mt-0.5">ID Guru: <code class="font-mono text-amber-400"><?php echo htmlspecialchars($guruId); ?></code></div>
                </div>
              </div>
            </div>

            <!-- Status Hari Ini -->
            <div class="p-4 rounded-2xl bg-emerald-950/40 border border-emerald-800/60">
              <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-400 block mb-2">Status Presensi Hari Ini (<?php echo date('d M Y'); ?>)</span>
              <?php if (!$myAbsenToday): ?>
                <div class="flex items-center space-x-2 text-xs text-amber-300 font-semibold">
                  <i class="fas fa-info-circle text-amber-400"></i>
                  <span>Anda belum melakukan presensi hari ini.</span>
                </div>
              <?php else: ?>
                <div class="space-y-1.5 text-xs text-slate-200">
                  <div class="flex items-center justify-between">
                    <span class="text-slate-400">Status Kehadiran:</span>
                    <?php
                      $stToday = $myAbsenToday['status'] ?? '';
                      $isTodayTelat = in_array(strtolower($stToday), ['telat', 'terlambat']);
                      $displayTodaySt = $isTodayTelat ? 'Terlambat' : htmlspecialchars($stToday);
                      $todayBadgeClass = (strtolower($stToday) === 'tepat waktu' || strtolower($stToday) === 'hadir') 
                        ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40' 
                        : ($isTodayTelat 
                          ? 'bg-amber-500/20 text-amber-300 border border-amber-500/40' 
                          : 'bg-blue-500/20 text-blue-300 border border-blue-500/40');
                    ?>
                    <span class="font-bold px-2 py-0.5 rounded text-[10px] inline-flex items-center space-x-1 <?php echo $todayBadgeClass; ?>">
                      <?php if ($isTodayTelat): ?>
                        <i class="fas fa-exclamation-circle text-[9px]"></i>
                      <?php elseif (strtolower($stToday) === 'tepat waktu'): ?>
                        <i class="fas fa-check-circle text-[9px]"></i>
                      <?php endif; ?>
                      <span><?php echo $displayTodaySt; ?></span>
                      <?php if (!empty($myAbsenToday['menit_telat'])): ?>
                        <span>(+<?php echo $myAbsenToday['menit_telat']; ?> mnt)</span>
                      <?php endif; ?>
                    </span>
                  </div>
                  <div class="flex items-center justify-between">
                    <span class="text-slate-400">Jam Masuk:</span>
                    <span class="font-mono font-bold text-white"><?php echo htmlspecialchars($myAbsenToday['jam_masuk'] ?? '-'); ?> WIB</span>
                  </div>
                  <div class="flex items-center justify-between">
                    <span class="text-slate-400">Jam Pulang:</span>
                    <span class="font-mono font-bold text-cyan-300"><?php echo !empty($myAbsenToday['jam_pulang']) ? htmlspecialchars($myAbsenToday['jam_pulang']) . ' WIB' : 'Belum Pulang'; ?></span>
                  </div>
                </div>
              <?php endif; ?>
            </div>

            <!-- Pilihan Jenis Presensi -->
            <div>
              <label class="block font-bold text-slate-300 text-xs mb-2">Pilih Aksi / Jenis Presensi <span class="text-rose-400">*</span></label>
              <div class="grid grid-cols-2 gap-2" id="presensi-tipe-selector">
                <label class="p-3 rounded-2xl border border-emerald-800 bg-[#031510] cursor-pointer hover:border-emerald-500 transition flex items-center justify-between text-xs font-bold text-slate-200">
                  <div class="flex items-center space-x-2">
                    <input type="radio" name="tipe" value="masuk" checked onchange="handleTipeChange(this.value)" class="text-emerald-500 focus:ring-emerald-400">
                    <span>Absen Masuk</span>
                  </div>
                  <span id="badge-jam-masuk-live" class="text-[9px] px-1.5 py-0.5 rounded font-mono"></span>
                </label>
                <label class="p-3 rounded-2xl border border-emerald-800 bg-[#031510] cursor-pointer hover:border-emerald-500 transition flex items-center space-x-2 text-xs font-bold text-slate-200">
                  <input type="radio" name="tipe" value="pulang" onchange="handleTipeChange(this.value)" class="text-cyan-500 focus:ring-cyan-400">
                  <span>Absen Pulang</span>
                </label>
                <label class="p-3 rounded-2xl border border-emerald-800 bg-[#031510] cursor-pointer hover:border-emerald-500 transition flex items-center space-x-2 text-xs font-bold text-slate-200">
                  <input type="radio" name="tipe" value="izin" onchange="handleTipeChange(this.value)" class="text-amber-500 focus:ring-amber-400">
                  <span>Izin (Keperluan)</span>
                </label>
                <label class="p-3 rounded-2xl border border-emerald-800 bg-[#031510] cursor-pointer hover:border-emerald-500 transition flex items-center space-x-2 text-xs font-bold text-slate-200">
                  <input type="radio" name="tipe" value="sakit" onchange="handleTipeChange(this.value)" class="text-purple-500 focus:ring-purple-400">
                  <span>Sakit (Kondisi)</span>
                </label>
              </div>
            </div>

            <!-- Catatan Tambahan -->
            <div>
              <label class="block font-bold text-slate-300 text-xs mb-1">Catatan / Keterangan Tambahan</label>
              <input type="text" name="catatan" id="guru-catatan" placeholder="Contoh: KBM Kitab / Izin Keperluan Keluarga..." class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2.5 text-xs text-white focus:outline-none focus:border-teal-400">
            </div>

            <!-- Error Notification Box -->
            <div id="presensi-form-error" class="hidden p-3 rounded-xl bg-rose-950/80 border border-rose-800 text-rose-300 font-bold text-[11px]"></div>

            <!-- Tombol Submit Presensi -->
            <div>
              <button type="submit" id="btn-submit-presensi" class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-amber-500 via-emerald-600 to-teal-600 hover:from-amber-400 hover:to-teal-500 text-slate-950 font-black text-sm flex items-center justify-center space-x-2 shadow-xl shadow-emerald-950 transition disabled:opacity-50 disabled:cursor-not-allowed">
                <i class="fas fa-paper-plane"></i>
                <span id="btn-submit-text">Kirim Presensi Sekarang</span>
              </button>
              <p id="lock-warning-text" class="hidden text-[10px] text-rose-400 font-semibold text-center mt-2">
                <i class="fas fa-lock"></i> Tombol terkunci karena Anda berada di luar area pesantren.
              </p>
            </div>

          </div>

        </div>
      </form>
    </div>

    <!-- RIWAYAT PRESENSI PRIBADI -->
    <?php
      $namaBulanGuru = [
          '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
          '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
          '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
      ];
      $labelBulanGuru = ($gFilterBln === 'all')
          ? ('Semua Bulan ' . ($gFilterThn === 'all' ? '' : $gFilterThn))
          : (($namaBulanGuru[$gFilterBln] ?? $gFilterBln) . ' ' . ($gFilterThn === 'all' ? '' : $gFilterThn));
    ?>
    <div class="mb-8">
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 mb-4">
        <div>
          <h3 class="text-base sm:text-lg font-black text-white flex items-center space-x-2">
            <i class="fas fa-history text-amber-400"></i>
            <span>Riwayat Presensi Pribadi Anda</span>
          </h3>
          <p class="text-xs text-slate-400 mt-0.5">
            <?php if ($gFilterTgl !== ''): ?>
              Menampilkan riwayat tanggal <strong class="text-amber-300 font-mono"><?php echo htmlspecialchars($gFilterTgl); ?></strong>.
            <?php else: ?>
              Catatan kehadiran mandiri Anda periode <strong class="text-emerald-300"><?php echo htmlspecialchars($labelBulanGuru); ?></strong>.
            <?php endif; ?>
          </p>
        </div>

        <!-- Filter Tanggal, Bulan & Tahun Riwayat Guru -->
        <form method="GET" action="index.php" class="flex flex-wrap items-center gap-2 text-xs">
          <input type="hidden" name="menu" value="absen_guru">
          <div>
            <input type="date" name="g_tgl" value="<?php echo htmlspecialchars($gFilterTgl); ?>" title="Filter Tanggal Tertentu" class="bg-[#031510] border border-emerald-800/70 rounded-xl px-2.5 py-2 text-white font-mono focus:outline-none focus:border-amber-400">
          </div>
          <div>
            <select name="g_bln" class="bg-[#031510] border border-emerald-800/70 rounded-xl px-2.5 py-2 text-white font-bold focus:outline-none focus:border-amber-400">
              <option value="all" <?php echo $gFilterBln === 'all' ? 'selected' : ''; ?>>Semua Bulan</option>
              <?php foreach ($namaBulanGuru as $kB => $vB): ?>
                <option value="<?php echo $kB; ?>" <?php echo $gFilterBln === $kB ? 'selected' : ''; ?>><?php echo $vB; ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <select name="g_thn" class="bg-[#031510] border border-emerald-800/70 rounded-xl px-2.5 py-2 text-white font-mono font-bold focus:outline-none focus:border-amber-400">
              <option value="all" <?php echo $gFilterThn === 'all' ? 'selected' : ''; ?>>Semua Tahun</option>
              <?php for ($y = (int)date('Y') - 1; $y <= (int)date('Y') + 1; $y++): ?>
                <option value="<?php echo $y; ?>" <?php echo (string)$gFilterThn === (string)$y ? 'selected' : ''; ?>><?php echo $y; ?></option>
              <?php endfor; ?>
            </select>
          </div>
          <button type="submit" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold transition flex items-center space-x-1">
            <i class="fas fa-filter"></i>
            <span>Filter</span>
          </button>
          <?php if ($gFilterTgl !== '' || $gFilterBln !== date('m') || (string)$gFilterThn !== date('Y')): ?>
            <a href="?menu=absen_guru" class="px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold transition">Reset</a>
          <?php endif; ?>
        </form>
      </div>

      <!-- Ringkasan Statistik Pribadi -->
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5">
        <div class="glass-panel p-4 rounded-2xl border border-amber-500/40 bg-[#041a14] shadow-lg">
          <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Poin Disiplin</span>
          <div class="text-2xl sm:text-3xl font-black text-amber-400 mt-1"><?php echo $myPointsThisMonth; ?> <span class="text-xs font-semibold text-slate-400">Poin</span></div>
          <span class="text-[10px] text-amber-300/80 mt-1 inline-block"><?php echo htmlspecialchars($labelBulanGuru); ?></span>
        </div>
        <div class="glass-panel p-4 rounded-2xl border border-emerald-500/40 bg-[#041a14] shadow-lg">
          <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Tepat Waktu</span>
          <div class="text-2xl sm:text-3xl font-black text-emerald-400 mt-1"><?php echo $myTepatWaktu; ?> <span class="text-xs font-semibold text-slate-400">Hari</span></div>
          <span class="text-[10px] text-emerald-300/80 mt-1 inline-block">100 poin per hari</span>
        </div>
        <div class="glass-panel p-4 rounded-2xl border border-teal-500/40 bg-[#041a14] shadow-lg">
          <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Terlambat</span>
          <div class="text-2xl sm:text-3xl font-black text-amber-300 mt-1"><?php echo $myTelat; ?> <span class="text-xs font-semibold text-slate-400">Hari</span></div>
          <span class="text-[10px] text-amber-400/80 mt-1 inline-block">70 poin per hari</span>
        </div>
        <div class="glass-panel p-4 rounded-2xl border border-cyan-500/40 bg-[#041a14] shadow-lg">
          <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Izin / Sakit</span>
          <div class="text-2xl sm:text-3xl font-black text-cyan-300 mt-1"><?php echo $myIzinSakit; ?> <span class="text-xs font-semibold text-slate-400">Hari</span></div>
          <span class="text-[10px] text-cyan-300/80 mt-1 inline-block">50 poin per hari</span>
        </div>
      </div>

      <!-- Tabel Riwayat Pribadi (TERKUNCI DARI EDIT/HAPUS) -->
      <div class="glass-panel rounded-3xl border border-emerald-800/40 bg-[#031510] overflow-hidden shadow-2xl">
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="border-b border-emerald-900 bg-emerald-950/80 text-[11px] font-black uppercase tracking-wider text-slate-300">
                <th class="py-3 px-4">Tanggal &amp; Hari</th>
                <th class="py-3 px-4">Jam Masuk</th>
                <th class="py-3 px-4">Jam Pulang</th>
                <th class="py-3 px-4">Status &amp; Keterlambatan</th>
                <th class="py-3 px-4">Verifikasi GPS</th>
                <th class="py-3 px-4 text-center">Foto Bukti</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-emerald-950/60">
              <?php if (empty($myAbsenFilteredList)): ?>
                <tr>
                  <td colspan="6" class="py-10 text-center text-slate-400 italic">
                    Belum ada riwayat presensi yang tercatat untuk periode/tanggal yang dipilih.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($myAbsenFilteredList as $ag): ?>
                  <tr class="hover:bg-emerald-900/20 transition">
                    <td class="py-3 px-4 whitespace-nowrap">
                      <div class="font-bold text-white"><?php echo htmlspecialchars($ag['tanggal_format'] ?? $ag['tanggal']); ?></div>
                      <div class="text-[10px] text-slate-400"><?php echo htmlspecialchars($ag['tanggal']); ?></div>
                    </td>
                    <td class="py-3 px-4 whitespace-nowrap font-mono font-bold text-emerald-400">
                      <?php echo htmlspecialchars($ag['jam_masuk'] ?? '-'); ?>
                    </td>
                    <td class="py-3 px-4 whitespace-nowrap font-mono font-bold text-cyan-400">
                      <?php echo !empty($ag['jam_pulang']) ? htmlspecialchars($ag['jam_pulang']) : '-'; ?>
                    </td>
                    <td class="py-3 px-4 whitespace-nowrap">
                      <?php
                        $st = $ag['status'] ?? 'Tepat Waktu';
                        $isTelat = in_array(strtolower($st), ['telat', 'terlambat']);
                        $isTepat = in_array(strtolower($st), ['tepat waktu', 'hadir']);
                        $badgeBg = $isTepat ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' : ($isTelat ? 'bg-amber-500/20 text-amber-300 border-amber-500/40' : 'bg-blue-500/20 text-blue-300 border-blue-500/40');
                        $displaySt = $isTelat ? 'Terlambat' : htmlspecialchars($st);
                      ?>
                      <span class="px-2.5 py-1 rounded-full text-[10px] font-black border <?php echo $badgeBg; ?> inline-flex items-center space-x-1">
                        <?php if ($isTelat): ?>
                          <i class="fas fa-exclamation-circle text-[9px]"></i>
                        <?php elseif ($isTepat): ?>
                          <i class="fas fa-check-circle text-[9px]"></i>
                        <?php endif; ?>
                        <span><?php echo $displaySt; ?></span>
                        <?php if (!empty($ag['menit_telat'])): ?>
                          <span class="font-normal">(+<?php echo $ag['menit_telat']; ?> mnt)</span>
                        <?php endif; ?>
                      </span>
                    </td>
                    <td class="py-3 px-4 whitespace-nowrap text-[11px] text-slate-300">
                      <div class="flex items-center space-x-1">
                        <i class="fas fa-location-arrow text-teal-400 text-[10px]"></i>
                        <span>Jarak: <strong><?php echo (int)($ag['jarak_meter'] ?? 0); ?> m</strong></span>
                      </div>
                    </td>
                    <td class="py-3 px-4 text-center whitespace-nowrap">
                      <?php if (!empty($ag['foto_bukti']) || !empty($ag['foto'])): ?>
                        <?php $fImg = !empty($ag['foto_bukti']) ? $ag['foto_bukti'] : $ag['foto']; ?>
                        <button type="button" onclick='openModalViewFotoGuru(<?php echo json_encode($ag, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)' class="w-9 h-9 rounded-xl bg-black border border-emerald-700/60 overflow-hidden inline-block hover:scale-105 transition shadow">
                          <img src="../<?php echo htmlspecialchars($fImg); ?>" alt="Thumbnail" class="w-full h-full object-cover">
                        </button>
                      <?php else: ?>
                        <span class="text-slate-500 text-[10px]">-</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  <?php else: ?>
    <?php
    if (!function_exists('renderPodiumHtml')) {
        function renderPodiumHtml($top3List, $unitLabel, $periodeStr) {
            $j1 = $top3List[0] ?? null;
            $j2 = $top3List[1] ?? null;
            $j3 = $top3List[2] ?? null;
            $labelSuffix = !empty($unitLabel) ? (' ' . htmlspecialchars($unitLabel)) : '';
    ?>
            <div class="text-center mb-5">
              <span class="text-[10px] font-black uppercase tracking-widest text-amber-400">Penghargaan Disiplin Guru<?php echo $labelSuffix; ?></span>
              <h3 class="text-lg sm:text-xl font-black text-white">Top 3 Guru<?php echo $labelSuffix; ?> Paling Disiplin &bull; <?php echo htmlspecialchars($periodeStr); ?></h3>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end max-w-4xl mx-auto">
              
              <!-- JUARA 2 (PERAK) -->
              <div class="glass-panel p-5 rounded-3xl border border-slate-400/30 bg-gradient-to-t from-[#02140f] to-[#0a271f] text-center shadow-xl order-2 md:order-1 transform hover:-translate-y-1 transition duration-300">
                <div class="w-10 h-10 rounded-full bg-slate-400/20 text-slate-200 border border-slate-300 font-black text-sm flex items-center justify-center mx-auto mb-2">#2</div>
                <div class="w-16 h-16 rounded-2xl bg-emerald-950 border-2 border-slate-300 overflow-hidden mx-auto mb-3 shadow-lg">
                  <img src="../<?php echo htmlspecialchars($j2['foto'] ?? 'images/avatar-guru-putra.svg'); ?>" alt="Avatar" class="w-full h-full object-cover">
                </div>
                <h4 class="font-black text-white text-sm truncate"><?php echo htmlspecialchars($j2['nama'] ?? 'Belum Ada'); ?></h4>
                <p class="text-[10px] text-emerald-400 font-semibold truncate"><?php echo htmlspecialchars($j2['jabatan'] ?? '-'); ?></p>
                <div class="mt-3 py-1.5 px-3 rounded-xl bg-slate-800/80 border border-slate-600 inline-block">
                  <span class="text-base font-black text-slate-100 font-mono"><?php echo $j2['total_poin'] ?? 0; ?></span>
                  <span class="text-[10px] text-slate-300 uppercase font-bold">Poin</span>
                </div>
                <div class="text-[10px] text-slate-400 mt-2">Hadir: <?php echo $j2['persen_hadir'] ?? 0; ?>% | Tepat Waktu: <?php echo $j2['tepat_waktu'] ?? 0; ?>x</div>
              </div>

              <!-- JUARA 1 (EMAS / UTAMA) -->
              <div class="glass-panel p-6 rounded-3xl border-2 border-amber-400/80 bg-gradient-to-t from-[#061d15] via-[#093225] to-[#124233] text-center shadow-2xl order-1 md:order-2 transform hover:-translate-y-2 transition duration-300 relative">
                <div class="absolute -top-3.5 left-1/2 -translate-x-1/2 px-3 py-1 rounded-full bg-gradient-to-r from-amber-400 to-amber-500 text-slate-950 font-black text-[10px] shadow-lg flex items-center space-x-1 whitespace-nowrap">
                  <i class="fas fa-crown text-amber-950"></i>
                  <span>JUARA 1 TERDISIPLIN<?php echo $labelSuffix; ?></span>
                </div>
                <div class="w-12 h-12 rounded-full bg-amber-400/20 text-amber-300 border border-amber-400 font-black text-base flex items-center justify-center mx-auto mb-2 mt-2">#1</div>
                <div class="w-20 h-20 rounded-2xl bg-emerald-950 border-2 border-amber-400 overflow-hidden mx-auto mb-3 shadow-xl">
                  <img src="../<?php echo htmlspecialchars($j1['foto'] ?? 'images/avatar-guru-putra.svg'); ?>" alt="Avatar" class="w-full h-full object-cover">
                </div>
                <h4 class="font-black text-white text-base truncate"><?php echo htmlspecialchars($j1['nama'] ?? 'Belum Ada'); ?></h4>
                <p class="text-[11px] text-amber-300 font-semibold truncate"><?php echo htmlspecialchars($j1['jabatan'] ?? '-'); ?></p>
                <div class="mt-3.5 py-2 px-4 rounded-xl bg-amber-500/20 border border-amber-400/50 inline-block">
                  <span class="text-xl font-black text-amber-300 font-mono"><?php echo $j1['total_poin'] ?? 0; ?></span>
                  <span class="text-xs text-amber-200 uppercase font-bold">Poin</span>
                </div>
                <div class="text-[11px] text-emerald-300 font-semibold mt-2">Kehadiran: <?php echo $j1['persen_hadir'] ?? 0; ?>% &bull; Tepat Waktu: <?php echo $j1['tepat_waktu'] ?? 0; ?>x</div>
              </div>

              <!-- JUARA 3 (PERUNGGU) -->
              <div class="glass-panel p-5 rounded-3xl border border-amber-700/40 bg-gradient-to-t from-[#02140f] to-[#0a271f] text-center shadow-xl order-3 md:order-3 transform hover:-translate-y-1 transition duration-300">
                <div class="w-10 h-10 rounded-full bg-amber-700/20 text-amber-400 border border-amber-600 font-black text-sm flex items-center justify-center mx-auto mb-2">#3</div>
                <div class="w-16 h-16 rounded-2xl bg-emerald-950 border-2 border-amber-600 overflow-hidden mx-auto mb-3 shadow-lg">
                  <img src="../<?php echo htmlspecialchars($j3['foto'] ?? 'images/avatar-guru-putra.svg'); ?>" alt="Avatar" class="w-full h-full object-cover">
                </div>
                <h4 class="font-black text-white text-sm truncate"><?php echo htmlspecialchars($j3['nama'] ?? 'Belum Ada'); ?></h4>
                <p class="text-[10px] text-emerald-400 font-semibold truncate"><?php echo htmlspecialchars($j3['jabatan'] ?? '-'); ?></p>
                <div class="mt-3 py-1.5 px-3 rounded-xl bg-amber-950/60 border border-amber-700/50 inline-block">
                  <span class="text-base font-black text-amber-300 font-mono"><?php echo $j3['total_poin'] ?? 0; ?></span>
                  <span class="text-[10px] text-amber-400 uppercase font-bold">Poin</span>
                </div>
                <div class="text-[10px] text-slate-400 mt-2">Hadir: <?php echo $j3['persen_hadir'] ?? 0; ?>% | Tepat Waktu: <?php echo $j3['tepat_waktu'] ?? 0; ?>x</div>
              </div>

            </div>
    <?php
        }
    }
    ?>
    <!-- ========================================================================= -->
    <!-- 2. TAMPILAN KHUSUS PORTAL ADMINISTRATOR & KEPALA SEKOLAH                  -->
    <!-- ========================================================================= -->

    <!-- Header Administrator -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 no-print">
      <div>
        <h2 class="text-xl sm:text-2xl font-black text-white flex items-center space-x-2">
          <span class="w-10 h-10 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center shrink-0">
            <i class="fas fa-award"></i>
          </span>
          <span>Presensi &amp; Rekap Evaluasi Disiplin Dewan Guru</span>
        </h2>
        <p class="text-xs text-slate-400 mt-1">Sistem penilaian poin kehadiran Kepala Sekolah, verifikasi stempel foto, koordinat GPS, &amp; manajemen hak edit.</p>
      </div>

      <div class="flex items-center gap-2">
        <button type="button" onclick="document.getElementById('panel-config-absen').classList.toggle('hidden');" class="px-4 py-2.5 rounded-xl bg-[#031c15] hover:bg-emerald-900/50 border border-emerald-800 text-emerald-300 font-bold text-xs flex items-center space-x-2 transition">
          <i class="fas fa-cog text-amber-400"></i>
          <span>Pengaturan Koordinat &amp; Jam</span>
        </button>
        <button type="button" onclick="window.print()" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-400 hover:to-amber-500 text-slate-950 font-black text-xs flex items-center space-x-2 shadow-lg transition">
          <i class="fas fa-print"></i>
          <span>Cetak Laporan</span>
        </button>
      </div>
    </div>

    <!-- PANEL PENGATURAN GLOBAL PRESENSI (COLLAPSIBLE) -->
    <div id="panel-config-absen" class="hidden glass-panel p-5 rounded-3xl border border-amber-500/40 bg-[#041a14] mb-6 shadow-2xl no-print">
      <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60 mb-4">
        <h3 class="text-sm font-black text-white flex items-center space-x-2">
          <i class="fas fa-map-marked-alt text-amber-400"></i>
          <span>Konfigurasi Koordinat Lokasi Sekolah &amp; Batas Jam Kehadiran Guru</span>
        </h3>
        <button type="button" onclick="document.getElementById('panel-config-absen').classList.add('hidden');" class="text-slate-400 hover:text-white"><i class="fas fa-times"></i></button>
      </div>

      <form method="POST" action="index.php?menu=absen_guru" class="space-y-4">
        <input type="hidden" name="action" value="save_absen_config">

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
          <div>
            <label class="block font-bold text-slate-300 mb-1">Latitude Sekolah</label>
            <input type="text" name="lat_sekolah" id="cfg-lat" value="<?php echo htmlspecialchars($absenCfg['lat_sekolah'] ?? -7.816400); ?>" required class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-mono">
          </div>
          <div>
            <label class="block font-bold text-slate-300 mb-1">Longitude Sekolah</label>
            <input type="text" name="lng_sekolah" id="cfg-lng" value="<?php echo htmlspecialchars($absenCfg['lng_sekolah'] ?? 113.208100); ?>" required class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-mono">
          </div>
          <div>
            <label class="block font-bold text-slate-300 mb-1">Radius Maksimal (Meter)</label>
            <input type="number" name="radius_meter" value="<?php echo htmlspecialchars($absenCfg['radius_meter'] ?? 100); ?>" min="10" max="5000" required class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-mono">
          </div>
          <div>
            <label class="block font-bold text-slate-300 mb-1">Batas Jam Masuk (WIB)</label>
            <input type="text" name="jam_masuk_guru" value="<?php echo htmlspecialchars($absenCfg['jam_masuk_guru'] ?? '07:00'); ?>" placeholder="07:00" required class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-mono">
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs pt-1">
          <div>
            <label class="block font-bold text-slate-300 mb-1">Jam Pulang Guru (WIB)</label>
            <input type="text" name="jam_pulang_guru" value="<?php echo htmlspecialchars($absenCfg['jam_pulang_guru'] ?? '14:00'); ?>" placeholder="14:00" required class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-mono">
          </div>
          <div>
            <label class="block font-bold text-slate-300 mb-1">Hari Libur Mingguan (Bukan Hari Efektif KBM)</label>
            <div class="flex items-center space-x-4 pt-1">
              <?php $curLibur = (array)($absenCfg['hari_libur'] ?? ['Jumat', 'Ahad']); ?>
              <label class="inline-flex items-center space-x-1.5 cursor-pointer text-slate-300 font-semibold">
                <input type="checkbox" name="hari_libur[]" value="Jumat" <?php echo in_array('Jumat', $curLibur) ? 'checked' : ''; ?> class="rounded text-amber-500">
                <span>Jum'at</span>
              </label>
              <label class="inline-flex items-center space-x-1.5 cursor-pointer text-slate-300 font-semibold">
                <input type="checkbox" name="hari_libur[]" value="Ahad" <?php echo in_array('Ahad', $curLibur) ? 'checked' : ''; ?> class="rounded text-amber-500">
                <span>Ahad (Minggu)</span>
              </label>
              <label class="inline-flex items-center space-x-1.5 cursor-pointer text-slate-300 font-semibold">
                <input type="checkbox" name="hari_libur[]" value="Sabtu" <?php echo in_array('Sabtu', $curLibur) ? 'checked' : ''; ?> class="rounded text-amber-500">
                <span>Sabtu</span>
              </label>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs pt-1">
          <div>
            <label class="block font-bold text-slate-300 mb-1">Perhitungan Hari KBM di Rekap Admin</label>
            <select name="opsi_hari_kbm" class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-semibold">
              <option value="kalender_bulan" <?php echo (($absenCfg['opsi_hari_kbm'] ?? 'kalender_bulan') === 'kalender_bulan') ? 'selected' : ''; ?>>
                Otomatis Sesuai Kalender Bulan Penuh (Nov=30, Des=31, Feb=28/29, dst.)
              </option>
              <option value="hari_kerja" <?php echo (($absenCfg['opsi_hari_kbm'] ?? '') === 'hari_kerja') ? 'selected' : ''; ?>>
                Hari Efektif Sebulan Penuh (Total Hari Bulan - Hari Libur Mingguan)
              </option>
              <option value="custom" <?php echo (($absenCfg['opsi_hari_kbm'] ?? '') === 'custom') ? 'selected' : ''; ?>>
                Input Manual Hari Efektif KBM (Isi angka di samping)
              </option>
            </select>
          </div>
          <div>
            <label class="block font-bold text-slate-300 mb-1">Angka Hari Efektif KBM Khusus (Jika Pilih Manual)</label>
            <input type="number" name="hari_efektif_custom" min="1" max="31" value="<?php echo htmlspecialchars($absenCfg['hari_efektif_custom'] ?? ''); ?>" placeholder="Contoh: 25 (Kosongkan jika otomatis)" class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-mono">
          </div>
        </div>

        <div class="flex items-center justify-between pt-3 border-t border-emerald-900/60">
          <button type="button" onclick="getAdminCurrentLocation()" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-teal-300 text-xs font-bold flex items-center space-x-1.5 transition">
            <i class="fas fa-crosshairs"></i>
            <span>Ambil Koordinat Lokasi Saya Saat Ini</span>
          </button>
          <button type="submit" class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs shadow-lg transition">
            <i class="fas fa-save mr-1"></i> Simpan Pengaturan Presensi
          </button>
        </div>
      </form>
    </div>

    <!-- TAB NAVIGASI ADMINISTRATOR -->
    <div class="flex items-center space-x-2 border-b border-emerald-900/60 mb-6 no-print">
      <button type="button" onclick="switchAdminAbsenTab('evaluasi')" id="btn-tab-evaluasi" class="px-5 py-3 font-black text-xs rounded-t-2xl border-b-2 transition flex items-center space-x-2 <?php echo ($admin_tab === 'evaluasi') ? 'border-amber-400 text-amber-300 bg-emerald-900/40' : 'border-transparent text-slate-400 hover:text-white'; ?>">
        <i class="fas fa-medal"></i>
        <span>Peringkat Poin &amp; Rekap Evaluasi Kepala Sekolah</span>
      </button>
      <button type="button" onclick="switchAdminAbsenTab('log')" id="btn-tab-log" class="px-5 py-3 font-black text-xs rounded-t-2xl border-b-2 transition flex items-center space-x-2 <?php echo ($admin_tab === 'log') ? 'border-amber-400 text-amber-300 bg-emerald-900/40' : 'border-transparent text-slate-400 hover:text-white'; ?>">
        <i class="fas fa-list-alt"></i>
        <span>Log Harian &amp; Hak Edit Admin</span>
      </button>
    </div>

    <!-- ================= TAB 1: EVALUASI KEPALA SEKOLAH & PODIUM ================= -->
    <div id="content-tab-evaluasi" class="<?php echo ($admin_tab === 'evaluasi') ? '' : 'hidden'; ?> space-y-6">
      
      <!-- Filter Bulan & Tahun -->
      <div class="glass-panel p-4 rounded-2xl border border-emerald-800/40 bg-[#031711] shadow-xl no-print text-xs">
        <form method="GET" action="index.php" class="flex flex-wrap items-end gap-3">
          <input type="hidden" name="menu" value="absen_guru">
          <input type="hidden" name="tab" value="evaluasi">
          <div>
            <label class="block font-bold text-slate-300 mb-1">Pilih Bulan</label>
            <select name="f_bln" class="bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-semibold">
              <?php
                $bulanNames = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
                foreach ($bulanNames as $n => $bName):
              ?>
                <option value="<?php echo $n; ?>" <?php echo ($filter_bulan === $n) ? 'selected' : ''; ?>><?php echo $bName; ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block font-bold text-slate-300 mb-1">Pilih Tahun</label>
            <select name="f_thn" class="bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-semibold">
              <?php for ($y = 2024; $y <= 2027; $y++): ?>
                <option value="<?php echo $y; ?>" <?php echo ($filter_tahun === $y) ? 'selected' : ''; ?>><?php echo $y; ?></option>
              <?php endfor; ?>
            </select>
          </div>
          <button type="submit" class="px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-500 text-white font-bold transition">Terapkan Filter</button>
          
          <div class="ml-auto text-right text-[11px] text-slate-400">
            <div>Hari KBM Bulan <?php echo $rekapEvaluasi['bulan_nama']; ?>: <strong class="text-amber-400 font-mono"><?php echo $hariEfektifBulan; ?> Hari</strong></div>
            <div class="text-[10px] text-emerald-400">Poin: Tepat Waktu=100 | Terlambat=70 | Izin/Sakit=50 | Alpa=0</div>
          </div>
        </form>
      </div>

      <!-- ================= SUMMARY STAT WIDGETS GURU (KLIK UNTUK FILTER CEPAT) ================= -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 mb-6 no-print">
        <!-- Card 1: Semua Guru -->
        <div onclick="filterAbsenUnit('all')" id="stat-absen-all" class="absen-stat-card glass-panel p-4 rounded-2xl border border-emerald-800/40 bg-[#041a14] hover:bg-[#06241c] hover:border-emerald-500/60 transition cursor-pointer flex flex-col justify-between shadow-lg group <?php echo $filter_unit === 'all' ? 'ring-2 ring-emerald-400' : ''; ?>">
          <div class="flex items-center justify-between mb-2">
            <span class="text-[11px] font-bold text-slate-300 group-hover:text-white transition">Semua Pendidik</span>
            <span class="w-8 h-8 rounded-xl bg-emerald-500/15 text-emerald-400 flex items-center justify-center text-xs group-hover:scale-110 transition">
              <i class="fas fa-users"></i>
            </span>
          </div>
          <div class="text-2xl font-black text-white"><?php echo $countAll; ?> <span class="text-xs font-normal text-slate-400">Guru</span></div>
          <div class="text-[10px] text-emerald-400 font-semibold mt-1 flex items-center space-x-1">
            <span>Seluruh jenjang pendidikan</span>
            <i class="fas fa-chevron-right text-[8px] opacity-70"></i>
          </div>
        </div>

        <!-- Card 2: Guru SMP -->
        <div onclick="filterAbsenUnit('smp')" id="stat-absen-smp" class="absen-stat-card glass-panel p-4 rounded-2xl border border-cyan-800/40 bg-[#041a14] hover:bg-[#062228] hover:border-cyan-500/60 transition cursor-pointer flex flex-col justify-between shadow-lg group <?php echo $filter_unit === 'smp' ? 'ring-2 ring-cyan-400' : ''; ?>">
          <div class="flex items-center justify-between mb-2">
            <span class="text-[11px] font-bold text-cyan-300 group-hover:text-white transition">Guru SMP MIFA</span>
            <span class="w-8 h-8 rounded-xl bg-cyan-500/15 text-cyan-400 flex items-center justify-center text-xs group-hover:scale-110 transition">
              <i class="fas fa-school"></i>
            </span>
          </div>
          <div class="text-2xl font-black text-cyan-300"><?php echo $countSMP; ?> <span class="text-xs font-normal text-slate-400">Guru</span></div>
          <div class="text-[10px] text-cyan-400 font-semibold mt-1 flex items-center space-x-1">
            <span>Formal SMP Miftahul Arifin</span>
            <i class="fas fa-chevron-right text-[8px] opacity-70"></i>
          </div>
        </div>

        <!-- Card 3: Guru SMA -->
        <div onclick="filterAbsenUnit('sma')" id="stat-absen-sma" class="absen-stat-card glass-panel p-4 rounded-2xl border border-amber-800/40 bg-[#041a14] hover:bg-[#251e06] hover:border-amber-500/60 transition cursor-pointer flex flex-col justify-between shadow-lg group <?php echo $filter_unit === 'sma' ? 'ring-2 ring-amber-400' : ''; ?>">
          <div class="flex items-center justify-between mb-2">
            <span class="text-[11px] font-bold text-amber-300 group-hover:text-white transition">Guru SMA MIFA</span>
            <span class="w-8 h-8 rounded-xl bg-amber-500/15 text-amber-400 flex items-center justify-center text-xs group-hover:scale-110 transition">
              <i class="fas fa-graduation-cap"></i>
            </span>
          </div>
          <div class="text-2xl font-black text-amber-300"><?php echo $countSMA; ?> <span class="text-xs font-normal text-slate-400">Guru</span></div>
          <div class="text-[10px] text-amber-400 font-semibold mt-1 flex items-center space-x-1">
            <span>Formal SMA Miftahul Arifin</span>
            <i class="fas fa-chevron-right text-[8px] opacity-70"></i>
          </div>
        </div>

        <!-- Card 4: Asatidz Madin -->
        <div onclick="filterAbsenUnit('madin')" id="stat-absen-madin" class="absen-stat-card glass-panel p-4 rounded-2xl border border-teal-800/40 bg-[#041a14] hover:bg-[#06241e] hover:border-teal-500/60 transition cursor-pointer flex flex-col justify-between shadow-lg group <?php echo $filter_unit === 'madin' ? 'ring-2 ring-teal-400' : ''; ?>">
          <div class="flex items-center justify-between mb-2">
            <span class="text-[11px] font-bold text-teal-300 group-hover:text-white transition">Asatidz Madin</span>
            <span class="w-8 h-8 rounded-xl bg-teal-500/15 text-teal-400 flex items-center justify-center text-xs group-hover:scale-110 transition">
              <i class="fas fa-book-reader"></i>
            </span>
          </div>
          <div class="text-2xl font-black text-teal-300"><?php echo $countMadin; ?> <span class="text-xs font-normal text-slate-400">Asatidz</span></div>
          <div class="text-[10px] text-teal-400 font-semibold mt-1 flex items-center space-x-1">
            <span>Madrasah Diniyah Salaf</span>
            <i class="fas fa-chevron-right text-[8px] opacity-70"></i>
          </div>
        </div>
      </div>

      <!-- ================= TOOLBAR FILTER JENJANG & LIVE SEARCH ================= -->
      <div class="glass-panel p-3.5 rounded-2xl border border-emerald-800/40 bg-[#041a14] mb-6 flex flex-col md:flex-row md:items-center justify-between gap-3 shadow-md no-print">
        <!-- Tab Filter Buttons -->
        <div class="flex flex-wrap items-center gap-1.5" id="absen-filter-tabs">
          <button type="button" onclick="filterAbsenUnit('all')" data-unit-tab="all" class="absen-unit-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 <?php echo $filter_unit === 'all' ? 'bg-emerald-600 text-white shadow-md' : 'bg-emerald-950/60 text-slate-300 hover:text-white hover:bg-emerald-900/60 border border-emerald-800/50'; ?>">
            <i class="fas fa-users text-xs"></i>
            <span>Semua Guru</span>
            <span class="text-[10px] px-1.5 py-0.2 rounded-full bg-black/40 text-emerald-200"><?php echo $countAll; ?></span>
          </button>
          <button type="button" onclick="filterAbsenUnit('smp')" data-unit-tab="smp" class="absen-unit-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 <?php echo $filter_unit === 'smp' ? 'bg-cyan-600 text-white shadow-md' : 'bg-emerald-950/60 text-slate-300 hover:text-white hover:bg-emerald-900/60 border border-emerald-800/50'; ?>">
            <i class="fas fa-school text-xs text-cyan-400"></i>
            <span>Guru SMP</span>
            <span class="text-[10px] px-1.5 py-0.2 rounded-full bg-black/40 text-cyan-200"><?php echo $countSMP; ?></span>
          </button>
          <button type="button" onclick="filterAbsenUnit('sma')" data-unit-tab="sma" class="absen-unit-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 <?php echo $filter_unit === 'sma' ? 'bg-amber-600 text-white shadow-md' : 'bg-emerald-950/60 text-slate-300 hover:text-white hover:bg-emerald-900/60 border border-emerald-800/50'; ?>">
            <i class="fas fa-graduation-cap text-xs text-amber-400"></i>
            <span>Guru SMA</span>
            <span class="text-[10px] px-1.5 py-0.2 rounded-full bg-black/40 text-amber-200"><?php echo $countSMA; ?></span>
          </button>
          <button type="button" onclick="filterAbsenUnit('madin')" data-unit-tab="madin" class="absen-unit-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 <?php echo $filter_unit === 'madin' ? 'bg-teal-600 text-white shadow-md' : 'bg-emerald-950/60 text-slate-300 hover:text-white hover:bg-emerald-900/60 border border-emerald-800/50'; ?>">
            <i class="fas fa-book-reader text-xs text-teal-400"></i>
            <span>Asatidz Madin</span>
            <span class="text-[10px] px-1.5 py-0.2 rounded-full bg-black/40 text-teal-200"><?php echo $countMadin; ?></span>
          </button>
        </div>

        <!-- Live Search Box -->
        <div class="relative w-full md:w-72">
          <input type="text" id="rekap-guru-search-input" oninput="applyRekapGuruFilter()" placeholder="Cari nama guru atau jabatan..." class="w-full bg-[#02100c] border border-emerald-800/60 rounded-xl pl-9 pr-8 py-2 text-xs text-white placeholder-slate-400 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
          <i class="fas fa-search absolute left-3 top-2.5 text-xs text-emerald-400"></i>
          <button type="button" id="rekap-guru-search-clear" onclick="clearRekapGuruSearch()" class="hidden absolute right-2.5 top-2 text-slate-400 hover:text-white text-xs">
            <i class="fas fa-times"></i>
          </button>
        </div>
      </div>

      <!-- PODIUM TOP 3 GURU PALING DISIPLIN (DINAMIS SEMUA / SMP / SMA / MADIN) -->
      <div class="mb-8">
        <div id="podium-wrapper-all" class="podium-wrapper <?php echo $filter_unit === 'all' ? '' : 'hidden'; ?>">
          <?php renderPodiumHtml($top3All, '', $rekapEvaluasi['bulan_nama'] . ' ' . $rekapEvaluasi['tahun']); ?>
        </div>
        <div id="podium-wrapper-smp" class="podium-wrapper <?php echo $filter_unit === 'smp' ? '' : 'hidden'; ?>">
          <?php renderPodiumHtml($top3SMP, 'SMP MIFA', $rekapEvaluasi['bulan_nama'] . ' ' . $rekapEvaluasi['tahun']); ?>
        </div>
        <div id="podium-wrapper-sma" class="podium-wrapper <?php echo $filter_unit === 'sma' ? '' : 'hidden'; ?>">
          <?php renderPodiumHtml($top3SMA, 'SMA MIFA', $rekapEvaluasi['bulan_nama'] . ' ' . $rekapEvaluasi['tahun']); ?>
        </div>
        <div id="podium-wrapper-madin" class="podium-wrapper <?php echo $filter_unit === 'madin' ? '' : 'hidden'; ?>">
          <?php renderPodiumHtml($top3Madin, 'Madin', $rekapEvaluasi['bulan_nama'] . ' ' . $rekapEvaluasi['tahun']); ?>
        </div>
      </div>

      <!-- TABEL REKAPITULASI EVALUASI SELURUH GURU -->
      <div class="glass-panel rounded-3xl border border-emerald-800/40 bg-[#031510] overflow-hidden shadow-2xl">
        <div class="p-4 border-b border-emerald-900/60 flex items-center justify-between">
          <h4 class="text-sm font-black text-white flex items-center space-x-2">
            <i class="fas fa-list-ol text-amber-400"></i>
            <span>Tabel Peringkat Disiplin Dewan Guru (Urut Poin Tertinggi ke Terendah)</span>
          </h4>
          <span class="text-[11px] text-slate-400">Menampilkan: <strong id="rekap-guru-visible-count"><?php echo count($rekapGuruList); ?></strong> Guru</span>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs" id="table-rekap-guru">
            <thead>
              <tr class="border-b border-emerald-900 bg-emerald-950/80 text-[11px] font-black uppercase tracking-wider text-slate-300">
                <th class="py-3 px-3 text-center">Rank</th>
                <th class="py-3 px-4">Nama Guru &amp; Jabatan</th>
                <th class="py-3 px-3 text-center">Total Poin</th>
                <th class="py-3 px-3 text-center">Kehadiran (%)</th>
                <th class="py-3 px-3 text-center">Tepat Waktu</th>
                <th class="py-3 px-3 text-center">Terlambat</th>
                <th class="py-3 px-3 text-center">Izin / Sakit</th>
                <th class="py-3 px-3 text-center">Alpa</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-emerald-950/60">
              <tr id="rekap-guru-empty-row" class="hidden">
                <td colspan="8" class="py-12 text-center text-slate-400 italic">
                  <i class="fas fa-search text-3xl text-slate-600 mb-2 block"></i>
                  <p class="text-xs font-semibold">Tidak ditemukan guru yang sesuai kriteria filter atau pencarian.</p>
                  <button type="button" onclick="filterAbsenUnit('all'); clearRekapGuruSearch();" class="mt-2.5 px-3 py-1.5 rounded-lg bg-emerald-800/80 hover:bg-emerald-700 text-white text-[11px] font-bold transition">
                    Reset Filter &amp; Pencarian
                  </button>
                </td>
              </tr>
              <?php foreach ($rekapGuruList as $rg): 
                $uClass = strtolower($rg['kategori'] ?? 'smp');
                $uUpper = strtoupper($rg['kategori'] ?? 'SMP');
                $rank = $rg['peringkat'];
                $rankBadge = ($rank === 1) ? 'bg-amber-400 text-slate-950 font-black' : (($rank === 2) ? 'bg-slate-300 text-slate-950 font-black' : (($rank === 3) ? 'bg-amber-700 text-white font-black' : 'bg-slate-800 text-slate-300 font-bold'));
                $searchRow = strtolower(trim(($rg['nama'] ?? '') . ' ' . ($rg['jabatan'] ?? '') . ' ' . $uUpper));
              ?>
                <tr class="rekap-guru-row hover:bg-emerald-900/20 transition"
                    data-unit="<?php echo $uClass; ?>"
                    data-search="<?php echo htmlspecialchars($searchRow); ?>">
                  <td class="py-3 px-3 text-center whitespace-nowrap row-rank-cell">
                    <span class="w-6 h-6 rounded-full inline-flex items-center justify-center text-[10px] <?php echo $rankBadge; ?> row-rank-badge">
                      <?php echo $rank; ?>
                    </span>
                  </td>
                  <td class="py-3 px-4 whitespace-nowrap">
                    <div class="flex items-center space-x-2.5">
                      <img src="../<?php echo htmlspecialchars($rg['foto']); ?>" alt="Foto" class="w-8 h-8 rounded-lg object-cover bg-emerald-950 border border-emerald-800">
                      <div>
                        <div class="flex items-center space-x-2">
                          <span class="font-black text-white"><?php echo htmlspecialchars($rg['nama']); ?></span>
                          <?php if ($uUpper === 'SMA'): ?>
                            <span class="px-1.5 py-0.2 rounded-full text-[9px] font-black bg-amber-500/20 text-amber-300 border border-amber-500/40">SMA</span>
                          <?php elseif ($uUpper === 'MADIN'): ?>
                            <span class="px-1.5 py-0.2 rounded-full text-[9px] font-black bg-teal-500/20 text-teal-300 border border-teal-500/40">MADIN</span>
                          <?php else: ?>
                            <span class="px-1.5 py-0.2 rounded-full text-[9px] font-black bg-cyan-500/20 text-cyan-300 border border-cyan-500/40">SMP</span>
                          <?php endif; ?>
                        </div>
                        <div class="text-[10px] text-emerald-400 font-semibold"><?php echo htmlspecialchars($rg['jabatan']); ?></div>
                      </div>
                    </div>
                  </td>
                  <td class="py-3 px-3 text-center whitespace-nowrap">
                    <span class="font-mono font-black text-amber-300 text-sm"><?php echo $rg['total_poin']; ?></span>
                  </td>
                  <td class="py-3 px-3 text-center whitespace-nowrap">
                    <div class="font-bold text-white"><?php echo $rg['persen_hadir']; ?>%</div>
                    <div class="w-16 h-1.5 bg-slate-800 rounded-full mx-auto mt-1 overflow-hidden">
                      <div class="h-full bg-emerald-500 rounded-full" style="width: <?php echo min(100, $rg['persen_hadir']); ?>%"></div>
                    </div>
                  </td>
                  <td class="py-3 px-3 text-center whitespace-nowrap font-bold text-emerald-400">
                    <?php echo $rg['tepat_waktu']; ?> hari
                  </td>
                  <td class="py-3 px-3 text-center whitespace-nowrap">
                    <?php if ($rg['telat'] > 0): ?>
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-500/20 text-amber-300 border border-amber-500/40 inline-flex items-center space-x-1">
                        <i class="fas fa-clock text-[9px]"></i>
                        <span><?php echo $rg['telat']; ?>x Terlambat</span>
                      </span>
                      <span class="text-[10px] text-slate-400 block mt-0.5 font-mono">(+<?php echo $rg['total_menit_telat']; ?> mnt)</span>
                    <?php else: ?>
                      <span class="text-slate-500 font-semibold">0</span>
                    <?php endif; ?>
                  </td>
                  <td class="py-3 px-3 text-center whitespace-nowrap font-bold text-cyan-400">
                    <?php echo $rg['izin_sakit']; ?> kali
                  </td>
                  <td class="py-3 px-3 text-center whitespace-nowrap">
                    <?php if ($rg['alpa'] > 0): ?>
                      <span class="px-2 py-0.5 rounded text-[10px] font-black bg-rose-500/20 text-rose-300 border border-rose-500/30"><?php echo $rg['alpa']; ?> alpa</span>
                    <?php else: ?>
                      <span class="text-slate-500">0</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

    <!-- ================= TAB 2: LOG HARIAN & HAK EDIT ADMIN ================= -->
    <div id="content-tab-log" class="<?php echo ($admin_tab === 'log') ? '' : 'hidden'; ?> space-y-6">
      
      <!-- Filter Bar Log Harian & Tombol Input Manual -->
      <div class="glass-panel p-4 rounded-2xl border border-emerald-800/40 bg-[#031711] shadow-xl no-print text-xs flex flex-wrap items-end justify-between gap-4">
        <form method="GET" action="index.php" class="flex flex-wrap items-end gap-3 flex-1">
          <input type="hidden" name="menu" value="absen_guru">
          <input type="hidden" name="tab" value="log">
          <div>
            <label class="block font-bold text-slate-300 mb-1">Tanggal</label>
            <input type="date" name="f_tgl" value="<?php echo htmlspecialchars($filter_tgl); ?>" class="bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white">
          </div>
          <div>
            <label class="block font-bold text-slate-300 mb-1">Unit / Jenjang</label>
            <select name="unit" class="bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-semibold">
              <option value="all" <?php echo ($filter_unit === 'all') ? 'selected' : ''; ?>>-- Semua Unit --</option>
              <option value="smp" <?php echo ($filter_unit === 'smp') ? 'selected' : ''; ?>>Guru SMP MIFA</option>
              <option value="sma" <?php echo ($filter_unit === 'sma') ? 'selected' : ''; ?>>Guru SMA MIFA</option>
              <option value="madin" <?php echo ($filter_unit === 'madin') ? 'selected' : ''; ?>>Asatidz Madin</option>
            </select>
          </div>
          <div>
            <label class="block font-bold text-slate-300 mb-1">Guru / Asatidz</label>
            <select name="f_guru" class="bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-semibold">
              <option value="">-- Semua Dewan Guru --</option>
              <?php foreach ($guruList as $g): 
                $u = strtoupper($g['kategori'] ?? 'SMP');
              ?>
                <option value="<?php echo htmlspecialchars($g['id']); ?>" <?php echo ($filter_guru === $g['id']) ? 'selected' : ''; ?>>
                  [<?php echo $u; ?>] <?php echo htmlspecialchars($g['nama']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block font-bold text-slate-300 mb-1">Status</label>
            <select name="f_tipe" class="bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-semibold">
              <option value="">-- Semua Status --</option>
              <option value="Tepat Waktu" <?php echo ($filter_tipe === 'Tepat Waktu') ? 'selected' : ''; ?>>Tepat Waktu</option>
              <option value="Terlambat" <?php echo (in_array(strtolower($filter_tipe), ['telat', 'terlambat'])) ? 'selected' : ''; ?>>Terlambat</option>
              <option value="Izin" <?php echo ($filter_tipe === 'Izin') ? 'selected' : ''; ?>>Izin</option>
              <option value="Sakit" <?php echo ($filter_tipe === 'Sakit') ? 'selected' : ''; ?>>Sakit</option>
            </select>
          </div>
          <button type="submit" class="px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-500 text-white font-bold transition">Filter</button>
          <?php if (!empty($filter_tgl) || !empty($filter_guru) || !empty($filter_tipe) || $filter_unit !== 'all'): ?>
            <a href="?menu=absen_guru&tab=log" class="px-3 py-2 rounded-xl bg-slate-800 text-slate-300 hover:text-white font-bold">Reset</a>
          <?php endif; ?>
        </form>

        <button type="button" onclick="openModalManualAbsenGuru()" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-black text-xs flex items-center space-x-2 shadow-lg transition">
          <i class="fas fa-plus"></i>
          <span>+ Input Izin / Presensi Manual Guru</span>
        </button>
      </div>

      <!-- TABEL LOG PRESENSI HARIAN DENGAN HAK EDIT ADMIN -->
      <div class="glass-panel rounded-3xl border border-emerald-800/40 bg-[#031510] overflow-hidden shadow-2xl">
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="border-b border-emerald-900 bg-emerald-950/80 text-[11px] font-black uppercase tracking-wider text-slate-300">
                <th class="py-3 px-4">Tanggal &amp; Hari</th>
                <th class="py-3 px-4">Nama Guru &amp; Jabatan</th>
                <th class="py-3 px-3">Jam Masuk</th>
                <th class="py-3 px-3">Jam Pulang</th>
                <th class="py-3 px-3">Status</th>
                <th class="py-3 px-3 text-center">Foto Bukti</th>
                <th class="py-3 px-4">Verifikasi GPS &amp; Peta</th>
                <th class="py-3 px-4">Catatan</th>
                <th class="py-3 px-4 text-center">Aksi Admin</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-emerald-950/60">
              <?php if (empty($filteredAbsenGuru)): ?>
                <tr>
                  <td colspan="9" class="py-10 text-center text-slate-400 italic">
                    Belum ada data rekaman presensi guru yang sesuai filter.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($filteredAbsenGuru as $ag): ?>
                  <tr class="hover:bg-emerald-900/20 transition">
                    <td class="py-3 px-4 whitespace-nowrap">
                      <div class="font-bold text-white"><?php echo htmlspecialchars($ag['tanggal_format'] ?? $ag['tanggal']); ?></div>
                      <div class="text-[10px] text-slate-400"><?php echo htmlspecialchars($ag['tanggal']); ?></div>
                    </td>
                    <td class="py-3 px-4 whitespace-nowrap">
                      <div class="flex items-center space-x-2">
                        <span class="font-black text-white"><?php echo htmlspecialchars($ag['guru_nama']); ?></span>
                        <?php 
                          $logUnit = strtoupper($guruUnitMap[$ag['guru_id'] ?? ''] ?? 'SMP');
                          if ($logUnit === 'SMA'): ?>
                            <span class="px-1.5 py-0.2 rounded-full text-[9px] font-black bg-amber-500/20 text-amber-300 border border-amber-500/40">SMA</span>
                        <?php elseif ($logUnit === 'MADIN'): ?>
                            <span class="px-1.5 py-0.2 rounded-full text-[9px] font-black bg-teal-500/20 text-teal-300 border border-teal-500/40">MADIN</span>
                        <?php else: ?>
                            <span class="px-1.5 py-0.2 rounded-full text-[9px] font-black bg-cyan-500/20 text-cyan-300 border border-cyan-500/40">SMP</span>
                        <?php endif; ?>
                      </div>
                      <div class="text-[10px] text-emerald-400 font-semibold"><?php echo htmlspecialchars($ag['jabatan'] ?? 'Dewan Guru'); ?></div>
                    </td>
                    <td class="py-3 px-3 whitespace-nowrap font-mono font-bold text-emerald-300">
                      <?php echo htmlspecialchars($ag['jam_masuk'] ?? '-'); ?>
                    </td>
                    <td class="py-3 px-3 whitespace-nowrap font-mono font-bold text-cyan-300">
                      <?php echo !empty($ag['jam_pulang']) ? htmlspecialchars($ag['jam_pulang']) : '-'; ?>
                    </td>
                    <td class="py-3 px-3 whitespace-nowrap">
                      <?php
                        $st = $ag['status'] ?? 'Tepat Waktu';
                        $isTelat = in_array(strtolower($st), ['telat', 'terlambat']);
                        $isTepat = in_array(strtolower($st), ['tepat waktu', 'hadir']);
                        $badgeBg = $isTepat ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' : ($isTelat ? 'bg-amber-500/20 text-amber-300 border-amber-500/40' : 'bg-blue-500/20 text-blue-300 border-blue-500/40');
                        $displayStatus = $isTelat ? 'Terlambat' : htmlspecialchars($st);
                      ?>
                      <span class="px-2 py-0.5 rounded text-[10px] font-black border <?php echo $badgeBg; ?> inline-flex items-center space-x-1">
                        <?php if ($isTelat): ?>
                          <i class="fas fa-exclamation-circle text-[9px]"></i>
                        <?php elseif ($isTepat): ?>
                          <i class="fas fa-check-circle text-[9px]"></i>
                        <?php endif; ?>
                        <span><?php echo $displayStatus; ?></span>
                        <?php if (!empty($ag['menit_telat'])): ?>
                          <span class="font-normal">(+<?php echo $ag['menit_telat']; ?>m)</span>
                        <?php endif; ?>
                      </span>
                    </td>
                    <td class="py-3 px-3 text-center whitespace-nowrap">
                      <?php if (!empty($ag['foto_bukti']) || !empty($ag['foto'])): ?>
                        <?php $fImg = !empty($ag['foto_bukti']) ? $ag['foto_bukti'] : $ag['foto']; ?>
                        <button type="button" onclick='openModalViewFotoGuru(<?php echo json_encode($ag, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)' class="w-9 h-9 rounded-xl bg-black border border-emerald-700/60 overflow-hidden inline-block hover:scale-105 transition shadow">
                          <img src="../<?php echo htmlspecialchars($fImg); ?>" alt="Thumbnail" class="w-full h-full object-cover">
                        </button>
                      <?php else: ?>
                        <span class="text-slate-500 text-[10px]">-</span>
                      <?php endif; ?>
                    </td>
                    <td class="py-3 px-4 whitespace-nowrap text-[11px]">
                      <div>
                        <span class="font-bold text-slate-200"><?php echo (int)($ag['jarak_meter'] ?? 0); ?> meter</span>
                        <?php if ((int)($ag['jarak_meter'] ?? 0) <= (int)$absenCfg['radius_meter']): ?>
                          <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">Valid</span>
                        <?php else: ?>
                          <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-rose-500/20 text-rose-300 border border-rose-500/30">Luar Area</span>
                        <?php endif; ?>
                      </div>
                      <?php if (!empty($ag['latitude']) && !empty($ag['longitude'])): ?>
                        <a href="https://www.google.com/maps?q=<?php echo $ag['latitude']; ?>,<?php echo $ag['longitude']; ?>" target="_blank" class="text-[10px] text-teal-400 hover:text-white flex items-center space-x-1 mt-0.5">
                          <i class="fas fa-external-link-alt text-[8px]"></i>
                          <span>Buka Peta GPS</span>
                        </a>
                      <?php endif; ?>
                    </td>
                    <td class="py-3 px-4 max-w-xs text-[11px] text-slate-300" title="<?php echo htmlspecialchars($ag['catatan'] ?? ''); ?>">
                      <div><?php echo htmlspecialchars($ag['catatan'] ?? '-'); ?></div>
                      <?php if (!empty($ag['is_manual']) || stripos($ag['catatan'] ?? '', 'kamera') !== false): ?>
                        <span class="inline-flex items-center space-x-1 px-1.5 py-0.5 rounded text-[9px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/40 mt-1">
                          <i class="fas fa-camera-slash text-[8px]"></i>
                          <span>Absen Manual (Kamera Rusak)</span>
                        </span>
                      <?php endif; ?>
                    </td>
                    <td class="py-3 px-4 text-center whitespace-nowrap">
                      <div class="flex items-center justify-center space-x-1.5">
                        <button type="button" onclick='openModalEditAbsenGuru(<?php echo json_encode($ag, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)' class="p-1.5 rounded-lg bg-amber-500/20 hover:bg-amber-500/40 text-amber-300 border border-amber-500/40 transition" title="Koreksi / Edit Presensi">
                          <i class="fas fa-edit"></i>
                        </button>
                        <form method="POST" action="index.php?menu=absen_guru&tab=log" onsubmit="return confirm('Hapus rekaman presensi ini? Tindakan ini akan memperbarui perhitungan poin.');" class="inline">
                          <input type="hidden" name="action" value="delete_absen_guru">
                          <input type="hidden" name="id" value="<?php echo htmlspecialchars($ag['id']); ?>">
                          <button type="submit" class="p-1.5 rounded-lg bg-rose-500/20 hover:bg-rose-500/40 text-rose-300 border border-rose-500/40 transition" title="Hapus Data">
                            <i class="fas fa-trash-alt"></i>
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>

    <!-- MODAL EDIT DATA PRESENSI GURU (ADMIN) -->
    <div id="modal-edit-absen-guru" class="hidden fixed inset-0 z-50 bg-black/80 flex items-center justify-center p-4">
      <div class="glass-panel w-full max-w-md rounded-3xl p-6 border border-amber-500/40 bg-[#041d16] text-xs shadow-2xl">
        <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60 mb-4">
          <h3 class="text-sm font-black text-white flex items-center space-x-2">
            <i class="fas fa-edit text-amber-400"></i>
            <span>Koreksi / Edit Presensi Guru</span>
          </h3>
          <button type="button" onclick="closeModalEditAbsenGuru()" class="text-slate-400 hover:text-white"><i class="fas fa-times"></i></button>
        </div>

        <form method="POST" action="index.php?menu=absen_guru&tab=log" class="space-y-3">
          <input type="hidden" name="action" value="admin_edit_absen_guru">
          <input type="hidden" name="id" id="edit-absen-id">

          <div>
            <label class="block font-bold text-slate-300 mb-1">Nama Guru</label>
            <input type="text" id="edit-absen-nama" disabled class="w-full bg-[#020e0b] border border-emerald-900 rounded-xl px-3 py-2 text-slate-400 font-bold">
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-bold text-slate-300 mb-1">Tanggal</label>
              <input type="date" name="tanggal" id="edit-absen-tgl" required class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white">
            </div>
            <div>
              <label class="block font-bold text-slate-300 mb-1">Status Kehadiran</label>
              <select name="status" id="edit-absen-status" class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-bold">
                <option value="Tepat Waktu">Tepat Waktu (100 Poin)</option>
                <option value="Terlambat">Terlambat (70 Poin)</option>
                <option value="Izin">Izin (50 Poin)</option>
                <option value="Sakit">Sakit (50 Poin)</option>
                <option value="Alpa">Alpa (0 Poin)</option>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-bold text-slate-300 mb-1">Jam Masuk (WIB)</label>
              <input type="text" name="jam_masuk" id="edit-absen-masuk" placeholder="06:45:00" class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-mono">
            </div>
            <div>
              <label class="block font-bold text-slate-300 mb-1">Jam Pulang (WIB)</label>
              <input type="text" name="jam_pulang" id="edit-absen-pulang" placeholder="14:00:00" class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-mono">
            </div>
          </div>

          <div>
            <label class="block font-bold text-slate-300 mb-1">Menit Terlambat (Jika Telat)</label>
            <input type="number" name="menit_telat" id="edit-absen-telat" min="0" value="0" class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-mono">
          </div>

          <div>
            <label class="block font-bold text-slate-300 mb-1">Catatan / Keterangan Koreksi</label>
            <textarea name="catatan" id="edit-absen-catatan" rows="2" class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white"></textarea>
          </div>

          <div class="flex items-center justify-end space-x-2 pt-3 border-t border-emerald-900/60">
            <button type="button" onclick="closeModalEditAbsenGuru()" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 hover:text-white font-bold">Batal</button>
            <button type="submit" class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black shadow-lg transition">Simpan Perubahan</button>
          </div>
        </form>
      </div>
    </div>

    <!-- MODAL INPUT IZIN / PRESENSI MANUAL GURU (ADMIN) -->
    <div id="modal-manual-absen-guru" class="hidden fixed inset-0 z-50 bg-black/80 flex items-center justify-center p-4">
      <div class="glass-panel w-full max-w-md rounded-3xl p-6 border border-emerald-500/40 bg-[#041d16] text-xs shadow-2xl">
        <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60 mb-4">
          <h3 class="text-sm font-black text-white flex items-center space-x-2">
            <i class="fas fa-calendar-plus text-emerald-400"></i>
            <span>Input Presensi / Izin Guru Manual</span>
          </h3>
          <button type="button" onclick="closeModalManualAbsenGuru()" class="text-slate-400 hover:text-white"><i class="fas fa-times"></i></button>
        </div>

        <form method="POST" action="index.php?menu=absen_guru&tab=log" class="space-y-3">
          <input type="hidden" name="action" value="admin_edit_absen_guru">

          <div>
            <label class="block font-bold text-slate-300 mb-1">Pilih Guru / Asatidz <span class="text-rose-400">*</span></label>
            <select name="guru_id" required class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-bold">
              <option value="" disabled selected>-- Pilih Guru --</option>
              <?php foreach ($guruList as $g): 
                $u = strtoupper($g['kategori'] ?? 'SMP');
              ?>
                <option value="<?php echo htmlspecialchars($g['id']); ?>">[<?php echo $u; ?>] <?php echo htmlspecialchars($g['nama']); ?> (<?php echo htmlspecialchars($g['jabatan'] ?? 'Guru'); ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-bold text-slate-300 mb-1">Tanggal <span class="text-rose-400">*</span></label>
              <input type="date" name="tanggal" value="<?php echo date('Y-m-d'); ?>" required class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white">
            </div>
            <div>
              <label class="block font-bold text-slate-300 mb-1">Status Kehadiran <span class="text-rose-400">*</span></label>
              <select name="status" required class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-bold">
                <option value="Izin" selected>Izin (50 Poin)</option>
                <option value="Sakit">Sakit (50 Poin)</option>
                <option value="Tepat Waktu">Hadir Tepat Waktu (100 Poin)</option>
                <option value="Terlambat">Hadir Terlambat (70 Poin)</option>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-bold text-slate-300 mb-1">Jam Masuk (Opsional)</label>
              <input type="text" name="jam_masuk" value="07:00:00" class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-mono">
            </div>
            <div>
              <label class="block font-bold text-slate-300 mb-1">Jam Pulang (Opsional)</label>
              <input type="text" name="jam_pulang" value="14:00:00" class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-mono">
            </div>
          </div>

          <div>
            <label class="block font-bold text-slate-300 mb-1">Catatan / Surat Keterangan</label>
            <textarea name="catatan" placeholder="Contoh: Izin menghadiri seminar / Sakit demam..." rows="2" class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white"></textarea>
          </div>

          <div class="flex items-center justify-end space-x-2 pt-3 border-t border-emerald-900/60">
            <button type="button" onclick="closeModalManualAbsenGuru()" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 hover:text-white font-bold">Batal</button>
            <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-black shadow-lg transition">Simpan Presensi</button>
          </div>
        </form>
      </div>
    </div>

  <?php endif; ?>

  <!-- ================= MODAL LIHAT FOTO WATERMARK BESAR (SHARED) ================= -->
  <div id="modal-view-foto-guru" class="hidden fixed inset-0 z-50 bg-black/90 flex items-center justify-center p-3 sm:p-4">
    <div class="glass-panel w-full max-w-2xl rounded-3xl p-5 border border-teal-500/50 bg-[#041d16] text-xs shadow-2xl flex flex-col max-h-[95vh]">
      <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60 mb-3">
        <div>
          <h3 class="text-sm font-black text-white" id="view-guru-title">Foto Presensi Guru</h3>
          <p class="text-[11px] text-emerald-400 font-semibold" id="view-guru-subtitle">-</p>
        </div>
        <button type="button" onclick="closeModalViewFotoGuru()" class="text-slate-400 hover:text-white text-base"><i class="fas fa-times"></i></button>
      </div>

      <div class="flex-1 overflow-auto rounded-2xl bg-black border border-emerald-900/60 flex items-center justify-center mb-4">
        <img id="view-guru-img" src="" alt="Foto Presensi Besar" class="max-w-full max-h-[65vh] object-contain rounded-xl">
      </div>

      <div class="flex items-center justify-between pt-2 border-t border-emerald-900/60 text-slate-300 text-[11px]">
        <span id="view-guru-meta">Format Tanggal &amp; Waktu Tertera pada Foto</span>
        <a id="view-guru-download" href="#" download="presensi_guru.jpg" class="px-3 py-1.5 rounded-xl bg-teal-600 hover:bg-teal-500 text-white font-bold flex items-center space-x-1 transition">
          <i class="fas fa-download"></i>
          <span>Unduh Foto</span>
        </a>
      </div>
    </div>
  </div>

  <!-- PRINT-FRIENDLY FORMAL REPORT KEPALA SEKOLAH (MEDIA PRINT) -->
  <div class="hidden print:block print:w-full text-black bg-white p-6">
    <div class="text-center border-b-2 border-black pb-4 mb-4">
      <h1 class="text-xl font-bold uppercase tracking-wider">PONDOK PESANTREN MIFTAHUL ARIFIN</h1>
      <p class="text-xs">Patokan, Bantaran, Kab. Probolinggo - Jawa Timur | Kode Pos: 67261</p>
      <h2 class="text-sm font-bold uppercase mt-2">REKAPITULASI POIN &amp; EVALUASI KEDISIPLINAN DEWAN GURU</h2>
      <p class="text-xs">Periode: <?php echo $rekapEvaluasi['bulan_nama'] . ' ' . $rekapEvaluasi['tahun']; ?> | Hari KBM: <?php echo $hariEfektifBulan; ?> Hari</p>
    </div>

    <table class="w-full text-left border-collapse text-xs border border-black mb-6">
      <thead>
        <tr class="bg-slate-200 border-b border-black text-center font-bold">
          <th class="border border-black p-2">Rank</th>
          <th class="border border-black p-2">Nama Guru &amp; Gelar</th>
          <th class="border border-black p-2">Unit</th>
          <th class="border border-black p-2">Jabatan / Mapel</th>
          <th class="border border-black p-2">Total Poin</th>
          <th class="border border-black p-2">Kehadiran</th>
          <th class="border border-black p-2">Tepat Waktu</th>
          <th class="border border-black p-2">Terlambat</th>
          <th class="border border-black p-2">Izin/Sakit</th>
          <th class="border border-black p-2">Alpa</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rekapGuruList as $rg): ?>
          <tr class="border-b border-black">
            <td class="border border-black p-2 text-center font-bold"><?php echo $rg['peringkat']; ?></td>
            <td class="border border-black p-2 font-bold"><?php echo htmlspecialchars($rg['nama']); ?></td>
            <td class="border border-black p-2 text-center font-bold"><?php echo strtoupper($rg['kategori'] ?? 'SMP'); ?></td>
            <td class="border border-black p-2"><?php echo htmlspecialchars($rg['jabatan']); ?></td>
            <td class="border border-black p-2 text-center font-bold"><?php echo $rg['total_poin']; ?></td>
            <td class="border border-black p-2 text-center"><?php echo $rg['persen_hadir']; ?>%</td>
            <td class="border border-black p-2 text-center"><?php echo $rg['tepat_waktu']; ?> hari</td>
            <td class="border border-black p-2 text-center"><?php echo $rg['telat']; ?> hari terlambat</td>
            <td class="border border-black p-2 text-center"><?php echo $rg['izin_sakit']; ?> kali</td>
            <td class="border border-black p-2 text-center"><?php echo $rg['alpa']; ?> alpa</td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div class="flex justify-between text-xs mt-8">
      <div class="text-center w-48">
        <p>Mengetahui,</p>
        <p class="font-bold">Kepala Sekolah / Pengasuh</p>
        <div class="h-16"></div>
        <p class="font-bold underline">Ustadz H. Sholehuddin, S.Pd.I</p>
      </div>
      <div class="text-center w-48">
        <p>Probolinggo, <?php echo date('d') . ' ' . $rekapEvaluasi['bulan_nama'] . ' ' . date('Y'); ?></p>
        <p class="font-bold">Bagian Kurikulum &amp; Kesiswaan</p>
        <div class="h-16"></div>
        <p class="font-bold underline">Ustadz Ahmad Fauzi, S.Kom.</p>
      </div>
    </div>
  </div>



<script>
  let guruMediaStream = null;
  let guruClockInterval = null;
  let currentCamFacing = 'user';
  const schoolCoords = {
    lat: <?php echo (float)($absenCfg['lat_sekolah'] ?? -7.816400); ?>,
    lng: <?php echo (float)($absenCfg['lng_sekolah'] ?? 113.208100); ?>,
    radius: <?php echo (int)($absenCfg['radius_meter'] ?? 100); ?>
  };
  let guruGPS = { lat: 0, lng: 0, distance: 0, verified: false };

  function getHaversineDistance(lat1, lon1, lat2, lon2) {
    if (!lat1 || !lon1 || !lat2 || !lon2) return 999999;
    const R = 6371000;
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
              Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
              Math.sin(dLon/2) * Math.sin(dLon/2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    return Math.round(R * c);
  }

  function updateGuruLiveClock() {
    const el = document.getElementById('guru-live-clock');
    const elManual = document.getElementById('guru-manual-clock');
    const badgeMasuk = document.getElementById('badge-jam-masuk-live');
    const now = new Date();
    const hariList = ['Ahad', 'Senin', 'Selasa', 'Rabu', 'Kamis', "Jum'at", 'Sabtu'];
    const bulanList = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const hari = hariList[now.getDay()];
    const tgl = now.getDate();
    const bln = bulanList[now.getMonth()];
    const thn = now.getFullYear();
    const jam = String(now.getHours()).padStart(2, '0');
    const mnt = String(now.getMinutes()).padStart(2, '0');
    const dtk = String(now.getSeconds()).padStart(2, '0');
    const timeStr = `${hari}, ${tgl} ${bln} ${thn} • ${jam}:${mnt}:${dtk} WIB`;
    if (el) {
      el.textContent = timeStr;
    }
    if (elManual) {
      elManual.textContent = timeStr;
    }
    if (badgeMasuk) {
      const jamMasukCfg = "<?php echo addslashes($absenCfg['jam_masuk_guru'] ?? '07:00'); ?>";
      const batasParts = jamMasukCfg.split(':');
      const batasHour = parseInt(batasParts[0] || '7', 10);
      const batasMin = parseInt(batasParts[1] || '0', 10);
      const diffSec = (now.getHours() * 3600 + now.getMinutes() * 60 + now.getSeconds()) - (batasHour * 3600 + batasMin * 60);
      if (diffSec > 0) {
        const mntTelat = Math.ceil(diffSec / 60);
        badgeMasuk.className = "text-[9px] px-1.5 py-0.5 rounded font-bold bg-amber-500/20 text-amber-300 border border-amber-500/40 inline-flex items-center space-x-1";
        badgeMasuk.innerHTML = `<i class="fas fa-exclamation-circle text-[8px]"></i><span>Terlambat (+${mntTelat}m)</span>`;
      } else {
        badgeMasuk.className = "text-[9px] px-1.5 py-0.5 rounded font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 inline-flex items-center space-x-1";
        badgeMasuk.innerHTML = `<i class="fas fa-check-circle text-[8px]"></i><span>Tepat Waktu (Batas ${jamMasukCfg})</span>`;
      }
    }
  }

  function startGuruCamera() {
    const video = document.getElementById('guru-cam-video');
    const statusLabel = document.getElementById('cam-status-label');
    if (!video) return;

    stopGuruCamera();

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      if (statusLabel) {
        statusLabel.innerHTML = '<span class="text-rose-400 font-bold"><i class="fas fa-exclamation-triangle"></i> Kamera tidak didukung</span>';
      }
      return;
    }

    navigator.mediaDevices.getUserMedia({
      video: {
        facingMode: { ideal: currentCamFacing },
        width: { ideal: 1280 },
        height: { ideal: 720 }
      },
      audio: false
    }).then(stream => {
      guruMediaStream = stream;
      video.srcObject = stream;
      if (statusLabel) {
        statusLabel.innerHTML = '<span class="text-emerald-400 font-semibold"><i class="fas fa-circle text-[7px] animate-pulse"></i> Kamera Aktif</span>';
      }
    }).catch(err => {
      console.warn('Gagal akses kamera:', err);
      if (statusLabel) {
        statusLabel.innerHTML = '<span class="text-amber-400 font-bold"><i class="fas fa-exclamation-circle"></i> Izin kamera diblokir</span>';
      }
    });
  }

  function stopGuruCamera() {
    if (guruMediaStream) {
      guruMediaStream.getTracks().forEach(t => t.stop());
      guruMediaStream = null;
    }
    const video = document.getElementById('guru-cam-video');
    if (video) video.srcObject = null;
  }

  function toggleGuruCamFacing() {
    currentCamFacing = (currentCamFacing === 'user') ? 'environment' : 'user';
    startGuruCamera();
  }

  function detectGuruGPS() {
    const box = document.getElementById('gps-status-box');
    if (!box) return;

    box.innerHTML = `
      <div class="flex items-center space-x-2.5">
        <i class="fas fa-satellite-dish text-amber-400 text-base animate-pulse"></i>
        <div class="text-[11px]">
          <span class="font-bold text-white block">Mendeteksi Posisi GPS...</span>
          <span class="text-slate-400">Menghubungkan ke satelit geolocation browser...</span>
        </div>
      </div>
    `;

    if (!navigator.geolocation) {
      box.innerHTML = `
        <div class="flex items-center space-x-2.5 text-rose-300">
          <i class="fas fa-exclamation-triangle text-base text-rose-400"></i>
          <div class="text-[11px]">
            <span class="font-bold block">GPS Tidak Didukung</span>
            <span>Browser Anda tidak mendukung layanan Geolocation.</span>
          </div>
        </div>
      `;
      return;
    }

    navigator.geolocation.getCurrentPosition(pos => {
      const lat = pos.coords.latitude;
      const lng = pos.coords.longitude;
      const dist = getHaversineDistance(schoolCoords.lat, schoolCoords.lng, lat, lng);

      guruGPS.lat = lat;
      guruGPS.lng = lng;
      guruGPS.distance = dist;
      guruGPS.verified = (dist <= schoolCoords.radius);

      const latInput = document.getElementById('guru-gps-lat');
      const lngInput = document.getElementById('guru-gps-lng');
      const distInput = document.getElementById('guru-gps-dist');
      if (latInput) latInput.value = lat;
      if (lngInput) lngInput.value = lng;
      if (distInput) distInput.value = dist;

      if (guruGPS.verified) {
        box.className = "p-3.5 rounded-2xl bg-emerald-950/80 border border-emerald-500 text-emerald-200 text-xs flex items-center justify-between gap-3 shadow-lg";
        box.innerHTML = `
          <div class="flex items-center space-x-2.5">
            <div class="w-8 h-8 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center shrink-0">
              <i class="fas fa-check-circle text-base"></i>
            </div>
            <div class="text-[11px]">
              <span class="font-black text-white block">Lokasi Terverifikasi: Di Area Sekolah</span>
              <span class="text-emerald-300">Jarak: <strong class="font-mono font-bold">${dist} meter</strong> dari titik pusat pesantren (Radius Max: ${schoolCoords.radius}m).</span>
            </div>
          </div>
          <button type="button" onclick="detectGuruGPS()" class="px-2.5 py-1 rounded-lg bg-emerald-900/60 hover:bg-emerald-800 text-emerald-200 text-[10px] font-bold border border-emerald-700 shrink-0">
            <i class="fas fa-sync-alt mr-1"></i> Refresh
          </button>
        `;
      } else {
        box.className = "p-3.5 rounded-2xl bg-rose-950/80 border border-rose-500 text-rose-200 text-xs flex items-center justify-between gap-3 shadow-lg";
        box.innerHTML = `
          <div class="flex items-center space-x-2.5">
            <div class="w-8 h-8 rounded-xl bg-rose-500/20 text-rose-400 flex items-center justify-center shrink-0">
              <i class="fas fa-exclamation-triangle text-base"></i>
            </div>
            <div class="text-[11px]">
              <span class="font-black text-white block">Di Luar Area Sekolah</span>
              <span class="text-rose-300">Jarak: <strong class="font-mono font-bold">${dist} meter</strong> dari pesantren (Maksimal: ${schoolCoords.radius} meter). Presensi Masuk/Pulang dikunci.</span>
            </div>
          </div>
          <button type="button" onclick="detectGuruGPS()" class="px-2.5 py-1 rounded-lg bg-rose-900/60 hover:bg-rose-800 text-rose-200 text-[10px] font-bold border border-rose-700 shrink-0">
            <i class="fas fa-sync-alt mr-1"></i> Refresh
          </button>
        `;
      }

      validatePresensiLock();
    }, err => {
      console.warn('Geolocation error:', err);
      box.className = "p-3.5 rounded-2xl bg-amber-950/80 border border-amber-600 text-amber-200 text-xs flex items-center justify-between gap-3 shadow-lg";
      box.innerHTML = `
        <div class="flex items-center space-x-2.5">
          <i class="fas fa-exclamation-circle text-amber-400 text-base"></i>
          <div class="text-[11px]">
            <span class="font-bold block">Akses Lokasi GPS Ditolak / Tidak Terdeteksi</span>
            <span>Pastikan GPS/Lokasi perangkat aktif dan browser diizinkan mengakses lokasi.</span>
          </div>
        </div>
        <button type="button" onclick="detectGuruGPS()" class="px-3 py-1.5 rounded-xl bg-amber-500 text-slate-950 text-[10px] font-bold shrink-0">
          <i class="fas fa-sync-alt mr-1"></i> Coba Lagi
        </button>
      `;
      validatePresensiLock();
    }, {
      enableHighAccuracy: true,
      timeout: 10000,
      maximumAge: 0
    });
  }

  function handleTipeChange(val) {
    const catInput = document.getElementById('guru-catatan');
    if (catInput) {
      if (val === 'izin') {
        catInput.placeholder = 'Tuliskan alasan izin (Wajib)...';
      } else if (val === 'sakit') {
        catInput.placeholder = 'Tuliskan keterangan sakit & kondisi (Wajib)...';
      } else if (val === 'pulang') {
        catInput.placeholder = 'Catatan jam kepulangan / agenda selesai...';
      } else {
        catInput.placeholder = 'Contoh: KBM Kitab / Tugas Piket...';
      }
    }
    validatePresensiLock();
  }

  function validatePresensiLock() {
    const btn = document.getElementById('btn-submit-presensi');
    const lockWarning = document.getElementById('lock-warning-text');
    if (!btn) return;

    const checkedRadio = document.querySelector('input[name="tipe"]:checked');
    const tipe = checkedRadio ? checkedRadio.value : 'masuk';

    if (tipe === 'izin' || tipe === 'sakit') {
      btn.disabled = false;
      if (lockWarning) lockWarning.classList.add('hidden');
    } else {
      if (guruGPS.lat !== 0 && !guruGPS.verified) {
        btn.disabled = true;
        if (lockWarning) lockWarning.classList.remove('hidden');
      } else {
        btn.disabled = false;
        if (lockWarning) lockWarning.classList.add('hidden');
      }
    }
  }

  function captureGuruSelfie() {
    const video = document.getElementById('guru-cam-video');
    const errBox = document.getElementById('presensi-form-error');

    if (!video || !guruMediaStream) {
      alert('Kamera belum aktif. Silakan tunggu kamera terhubung atau refresh halaman.');
      return;
    }

    if (video.videoWidth === 0 || video.videoHeight === 0) {
      alert('Kamera sedang memuat, silakan tunggu 1 detik lalu klik kembali.');
      return;
    }

    const canvas = document.getElementById('guru-watermark-canvas');
    const ctx = canvas.getContext('2d');
    const width = 1000;
    const height = 750;
    canvas.width = width;
    canvas.height = height;

    ctx.drawImage(video, 0, 0, width, height);

    const guruNama = "<?php echo addslashes($guruNama ?? 'Dewan Guru'); ?>";
    const jabatan = "<?php echo addslashes($guruJabatan ?? 'Pengajar'); ?>";
    const checkedRadio = document.querySelector('input[name="tipe"]:checked');
    const tipe = checkedRadio ? checkedRadio.value.toUpperCase() : 'MASUK';
    const dist = guruGPS.distance || 0;

    const now = new Date();
    const hariList = ['Ahad', 'Senin', 'Selasa', 'Rabu', 'Kamis', "Jum'at", 'Sabtu'];
    const bulanList = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const strTgl = `${hariList[now.getDay()]}, ${String(now.getDate()).padStart(2, '0')} ${bulanList[now.getMonth()]} ${now.getFullYear()}`;
    const strJam = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}:${String(now.getSeconds()).padStart(2, '0')} WIB`;

    ctx.fillStyle = 'rgba(2, 16, 12, 0.85)';
    ctx.fillRect(16, 16, 380, 36);
    ctx.strokeStyle = '#eab308';
    ctx.lineWidth = 1.5;
    ctx.strokeRect(16, 16, 380, 36);

    ctx.fillStyle = '#fef08a';
    ctx.font = 'bold 12px "Segoe UI", Arial, sans-serif';
    ctx.fillText('PP MIFTAHUL ARIFIN PATOKAN BANTARAN', 28, 38);

    const bannerH = 130;
    const bannerY = height - bannerH;

    const grad = ctx.createLinearGradient(0, bannerY, 0, height);
    grad.addColorStop(0, 'rgba(2, 15, 12, 0.88)');
    grad.addColorStop(1, 'rgba(1, 8, 6, 0.98)');
    ctx.fillStyle = grad;
    ctx.fillRect(0, bannerY, width, bannerH);

    ctx.fillStyle = '#eab308';
    ctx.fillRect(0, bannerY, width, 4);

    ctx.fillStyle = '#ffffff';
    ctx.font = 'bold 21px "Segoe UI", Arial, sans-serif';
    ctx.fillText('NAMA: ' + guruNama, 24, bannerY + 36);

    ctx.fillStyle = '#34d399';
    ctx.font = '14px "Segoe UI", Arial, sans-serif';
    ctx.fillText('JABATAN: ' + jabatan, 24, bannerY + 64);

    ctx.fillStyle = '#94a3b8';
    ctx.font = '12px "Segoe UI", Arial, sans-serif';
    ctx.fillText(`GPS: Jarak ${dist}m ke Pesantren • Lokasi: Patokan Bantaran`, 24, bannerY + 92);

    ctx.fillStyle = '#cbd5e1';
    ctx.font = '11px monospace';
    ctx.fillText('VERIFIKASI: WEB MIFA REAL-TIME CAMERA & GPS TIMESTAMP', 24, bannerY + 114);

    ctx.textAlign = 'right';
    let labelTipe = `PRESENSI: ${tipe}`;
    if (tipe === 'MASUK') {
      const jamMasukCfg = "<?php echo addslashes($absenCfg['jam_masuk_guru'] ?? '07:00'); ?>";
      const batasParts = jamMasukCfg.split(':');
      const batasHour = parseInt(batasParts[0] || '7', 10);
      const batasMin = parseInt(batasParts[1] || '0', 10);
      const diffSec = (now.getHours() * 3600 + now.getMinutes() * 60 + now.getSeconds()) - (batasHour * 3600 + batasMin * 60);
      if (diffSec > 0) {
        const mntTelatWatermark = Math.ceil(diffSec / 60);
        ctx.fillStyle = '#f59e0b';
        labelTipe = `PRESENSI: MASUK (TERLAMBAT +${mntTelatWatermark}m)`;
      } else {
        ctx.fillStyle = '#4ade80';
        labelTipe = `PRESENSI: MASUK (TEPAT WAKTU)`;
      }
    } else if (tipe === 'PULANG') {
      ctx.fillStyle = '#22d3ee';
    } else {
      ctx.fillStyle = '#f59e0b';
    }
    ctx.font = 'bold 16px "Segoe UI", Arial, sans-serif';
    ctx.fillText(labelTipe, width - 24, bannerY + 36);

    ctx.fillStyle = '#fde047';
    ctx.font = '15px "Segoe UI", Arial, sans-serif';
    ctx.fillText(`TANGGAL: ${strTgl}`, width - 24, bannerY + 64);

    ctx.fillStyle = '#ffffff';
    ctx.font = 'bold 26px monospace';
    ctx.fillText(`WAKTU: ${strJam}`, width - 24, bannerY + 98);

    ctx.textAlign = 'left';

    const base64Data = canvas.toDataURL('image/jpeg', 0.88);
    document.getElementById('presensi-foto-base64').value = base64Data;
    document.getElementById('img-cam-result').src = base64Data;

    document.getElementById('box-cam-live').classList.add('hidden');
    document.getElementById('box-cam-preview').classList.remove('hidden');
    document.getElementById('ctrl-live-cam').classList.add('hidden');
    document.getElementById('ctrl-preview-cam').classList.remove('hidden');

    stopGuruCamera();
  }

  function retakeGuruSelfie() {
    document.getElementById('presensi-foto-base64').value = '';
    document.getElementById('box-cam-live').classList.remove('hidden');
    document.getElementById('box-cam-preview').classList.add('hidden');
    document.getElementById('box-cam-manual').classList.add('hidden');
    document.getElementById('ctrl-live-cam').classList.remove('hidden');
    document.getElementById('ctrl-preview-cam').classList.add('hidden');
    document.getElementById('is-manual-kamera').value = '0';

    startGuruCamera();
  }

  let isManualModeActive = false;

  function toggleGuruManualMode() {
    isManualModeActive = !isManualModeActive;
    const boxLive = document.getElementById('box-cam-live');
    const boxPreview = document.getElementById('box-cam-preview');
    const boxManual = document.getElementById('box-cam-manual');
    const ctrlLive = document.getElementById('ctrl-live-cam');
    const ctrlPreview = document.getElementById('ctrl-preview-cam');
    const isManualInput = document.getElementById('is-manual-kamera');
    const btnLabel = document.getElementById('label-btn-manual-kamera');
    const btn = document.getElementById('btn-toggle-manual-kamera');
    const statusLabel = document.getElementById('cam-status-label');
    const errBox = document.getElementById('presensi-form-error');
    const catatanInput = document.getElementById('guru-catatan');

    if (errBox) errBox.classList.add('hidden');

    if (isManualModeActive) {
      stopGuruCamera();
      if (boxLive) boxLive.classList.add('hidden');
      if (boxPreview) boxPreview.classList.add('hidden');
      if (boxManual) boxManual.classList.remove('hidden');
      if (ctrlLive) ctrlLive.classList.add('hidden');
      if (ctrlPreview) ctrlPreview.classList.add('hidden');
      if (isManualInput) isManualInput.value = '1';
      if (btnLabel) btnLabel.textContent = 'Beralih ke Kamera Live';
      if (btn) btn.className = 'px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-black text-[11px] flex items-center space-x-1.5 transition shadow';
      if (statusLabel) {
        statusLabel.innerHTML = '<span class="text-amber-400 font-bold"><i class="fas fa-tools"></i> Mode Absen Manual</span>';
      }
      if (catatanInput && !catatanInput.value.trim()) {
        catatanInput.value = 'Absen Manual (Kamera HP Rusak / Tidak Berfungsi)';
      }
    } else {
      if (boxManual) boxManual.classList.add('hidden');
      if (boxPreview) boxPreview.classList.add('hidden');
      if (boxLive) boxLive.classList.remove('hidden');
      if (ctrlLive) ctrlLive.classList.remove('hidden');
      if (ctrlPreview) ctrlPreview.classList.add('hidden');
      if (isManualInput) isManualInput.value = '0';
      if (btnLabel) btnLabel.textContent = 'Absen Manual (Kamera Rusak)';
      if (btn) btn.className = 'px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-400 hover:to-amber-500 text-slate-950 font-black text-[11px] flex items-center space-x-1.5 transition shadow';
      if (catatanInput && catatanInput.value === 'Absen Manual (Kamera HP Rusak / Tidak Berfungsi)') {
        catatanInput.value = '';
      }
      startGuruCamera();
    }
  }

  function handleGuruUploadFoto(event) {
    const file = event.target.files && event.target.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = function(e) {
      const img = new Image();
      img.onload = function() {
        const canvas = document.getElementById('guru-watermark-canvas');
        const ctx = canvas.getContext('2d');
        const width = 1000;
        const height = 750;
        canvas.width = width;
        canvas.height = height;

        ctx.drawImage(img, 0, 0, width, height);

        const guruNama = "<?php echo addslashes($guruNama ?? 'Dewan Guru'); ?>";
        const jabatan = "<?php echo addslashes($guruJabatan ?? 'Pengajar'); ?>";
        const checkedRadio = document.querySelector('input[name="tipe"]:checked');
        const tipe = checkedRadio ? checkedRadio.value.toUpperCase() : 'MASUK';
        const dist = guruGPS.distance || 0;

        const now = new Date();
        const hariList = ['Ahad', 'Senin', 'Selasa', 'Rabu', 'Kamis', "Jum'at", 'Sabtu'];
        const bulanList = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        const strTgl = `${hariList[now.getDay()]}, ${String(now.getDate()).padStart(2, '0')} ${bulanList[now.getMonth()]} ${now.getFullYear()}`;
        const strJam = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}:${String(now.getSeconds()).padStart(2, '0')} WIB`;

        ctx.fillStyle = 'rgba(2, 16, 12, 0.85)';
        ctx.fillRect(16, 16, 380, 36);
        ctx.strokeStyle = '#eab308';
        ctx.lineWidth = 1.5;
        ctx.strokeRect(16, 16, 380, 36);

        ctx.fillStyle = '#fef08a';
        ctx.font = 'bold 12px "Segoe UI", Arial, sans-serif';
        ctx.fillText('PP MIFTAHUL ARIFIN PATOKAN BANTARAN', 28, 38);

        const bannerH = 130;
        const bannerY = height - bannerH;

        const grad = ctx.createLinearGradient(0, bannerY, 0, height);
        grad.addColorStop(0, 'rgba(2, 15, 12, 0.88)');
        grad.addColorStop(1, 'rgba(1, 8, 6, 0.98)');
        ctx.fillStyle = grad;
        ctx.fillRect(0, bannerY, width, bannerH);

        ctx.fillStyle = '#eab308';
        ctx.fillRect(0, bannerY, width, 4);

        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 21px "Segoe UI", Arial, sans-serif';
        ctx.fillText('NAMA: ' + guruNama, 24, bannerY + 36);

        ctx.fillStyle = '#34d399';
        ctx.font = '14px "Segoe UI", Arial, sans-serif';
        ctx.fillText('JABATAN: ' + jabatan, 24, bannerY + 64);

        ctx.fillStyle = '#94a3b8';
        ctx.font = '12px "Segoe UI", Arial, sans-serif';
        ctx.fillText(`GPS: Jarak ${dist}m ke Pesantren • Lokasi: Patokan Bantaran`, 24, bannerY + 92);

        ctx.fillStyle = '#cbd5e1';
        ctx.font = '11px monospace';
        ctx.fillText('VERIFIKASI: WEB MIFA REAL-TIME FILE UPLOAD & TIMESTAMP', 24, bannerY + 114);

        ctx.textAlign = 'right';
        let labelTipe = `PRESENSI: ${tipe}`;
        if (tipe === 'MASUK') {
          const jamMasukCfg = "<?php echo addslashes($absenCfg['jam_masuk_guru'] ?? '07:00'); ?>";
          const batasParts = jamMasukCfg.split(':');
          const batasHour = parseInt(batasParts[0] || '7', 10);
          const batasMin = parseInt(batasParts[1] || '0', 10);
          const diffSec = (now.getHours() * 3600 + now.getMinutes() * 60 + now.getSeconds()) - (batasHour * 3600 + batasMin * 60);
          if (diffSec > 0) {
            const mntTelatWatermark = Math.ceil(diffSec / 60);
            ctx.fillStyle = '#f59e0b';
            labelTipe = `PRESENSI: MASUK (TERLAMBAT +${mntTelatWatermark}m)`;
          } else {
            ctx.fillStyle = '#4ade80';
            labelTipe = `PRESENSI: MASUK (TEPAT WAKTU)`;
          }
        } else if (tipe === 'PULANG') {
          ctx.fillStyle = '#22d3ee';
        } else {
          ctx.fillStyle = '#f59e0b';
        }
        ctx.font = 'bold 16px "Segoe UI", Arial, sans-serif';
        ctx.fillText(labelTipe, width - 24, bannerY + 36);

        ctx.fillStyle = '#fde047';
        ctx.font = '15px "Segoe UI", Arial, sans-serif';
        ctx.fillText(`TANGGAL: ${strTgl}`, width - 24, bannerY + 64);

        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 26px monospace';
        ctx.fillText(`WAKTU: ${strJam}`, width - 24, bannerY + 98);

        ctx.textAlign = 'left';

        const base64Data = canvas.toDataURL('image/jpeg', 0.88);
        document.getElementById('presensi-foto-base64').value = base64Data;
        document.getElementById('img-cam-result').src = base64Data;

        stopGuruCamera();
        isManualModeActive = false;
        document.getElementById('is-manual-kamera').value = '0';
        document.getElementById('box-cam-live').classList.add('hidden');
        document.getElementById('box-cam-manual').classList.add('hidden');
        document.getElementById('box-cam-preview').classList.remove('hidden');
        document.getElementById('ctrl-live-cam').classList.add('hidden');
        document.getElementById('ctrl-preview-cam').classList.remove('hidden');
      };
      img.src = e.target.result;
    };
    reader.readAsDataURL(file);
  }

  function handlePresensiGuruMandiriSubmit(e) {
    const checkedRadio = document.querySelector('input[name="tipe"]:checked');
    const tipe = checkedRadio ? checkedRadio.value : 'masuk';
    const foto = document.getElementById('presensi-foto-base64').value;
    const isManualKamera = document.getElementById('is-manual-kamera').value === '1';
    const errBox = document.getElementById('presensi-form-error');

    if (errBox) errBox.classList.add('hidden');

    if (tipe === 'masuk' || tipe === 'pulang') {
      if (!foto && !isManualKamera) {
        e.preventDefault();
        errBox.innerHTML = `
          <div class="space-y-1">
            <div class="flex items-center space-x-1.5 font-black text-rose-300">
              <i class="fas fa-exclamation-triangle"></i>
              <span>Foto selfie presensi belum diambil!</span>
            </div>
            <p class="text-[10px] text-slate-300">Silakan klik tombol <strong>"Ambil Foto Selfie Sekarang"</strong>, atau jika kamera HP Anda rusak/tidak bisa terbuka, silakan klik tombol <strong>"Absen Manual (Kamera Rusak)"</strong> atau unggah foto dari HP.</p>
          </div>
        `;
        errBox.classList.remove('hidden');
        return false;
      }

      if (guruGPS.lat !== 0 && !guruGPS.verified) {
        e.preventDefault();
        errBox.textContent = `Presensi ditolak: Posisi Anda berada di luar area sekolah (${guruGPS.distance} meter dari pesantren, batas radius: ${schoolCoords.radius} meter).`;
        errBox.classList.remove('hidden');
        return false;
      }
    } else if (tipe === 'izin' || tipe === 'sakit') {
      const cat = document.getElementById('guru-catatan').value.trim();
      if (!cat) {
        e.preventDefault();
        errBox.textContent = 'Untuk presensi Izin / Sakit, mohon tuliskan alasan/keterangan pada kolom catatan.';
        errBox.classList.remove('hidden');
        return false;
      }
    }

    return true;
  }

  function switchAdminAbsenTab(tab) {
    const btnEval = document.getElementById('btn-tab-evaluasi');
    const btnLog = document.getElementById('btn-tab-log');
    const contentEval = document.getElementById('content-tab-evaluasi');
    const contentLog = document.getElementById('content-tab-log');

    if (tab === 'evaluasi') {
      if (contentEval) contentEval.classList.remove('hidden');
      if (contentLog) contentLog.classList.add('hidden');
      if (btnEval) btnEval.className = "px-5 py-3 font-black text-xs rounded-t-2xl border-b-2 transition flex items-center space-x-2 border-amber-400 text-amber-300 bg-emerald-900/40";
      if (btnLog) btnLog.className = "px-5 py-3 font-black text-xs rounded-t-2xl border-b-2 transition flex items-center space-x-2 border-transparent text-slate-400 hover:text-white";
    } else {
      if (contentEval) contentEval.classList.add('hidden');
      if (contentLog) contentLog.classList.remove('hidden');
      if (btnEval) btnEval.className = "px-5 py-3 font-black text-xs rounded-t-2xl border-b-2 transition flex items-center space-x-2 border-transparent text-slate-400 hover:text-white";
      if (btnLog) btnLog.className = "px-5 py-3 font-black text-xs rounded-t-2xl border-b-2 transition flex items-center space-x-2 border-amber-400 text-amber-300 bg-emerald-900/40";
    }
  }

  function getAdminCurrentLocation() {
    if (!navigator.geolocation) {
      alert('Geolocation tidak didukung oleh browser Anda.');
      return;
    }
    navigator.geolocation.getCurrentPosition(pos => {
      document.getElementById('cfg-lat').value = pos.coords.latitude.toFixed(6);
      document.getElementById('cfg-lng').value = pos.coords.longitude.toFixed(6);
      alert(`Koordinat berhasil diambil dari GPS Anda:\nLatitude: ${pos.coords.latitude.toFixed(6)}\nLongitude: ${pos.coords.longitude.toFixed(6)}`);
    }, err => {
      alert('Gagal mengambil koordinat: ' + err.message + '. Pastikan izin GPS diaktifkan.');
    }, {
      enableHighAccuracy: true,
      timeout: 10000
    });
  }

  function openModalEditAbsenGuru(ag) {
    if (!ag) return;
    document.getElementById('edit-absen-id').value = ag.id || '';
    document.getElementById('edit-absen-nama').value = (ag.guru_nama || '') + ' (' + (ag.jabatan || 'Guru') + ')';
    document.getElementById('edit-absen-tgl').value = ag.tanggal || '';
    let stVal = ag.status || 'Tepat Waktu';
    if (stVal.toLowerCase() === 'telat') stVal = 'Terlambat';
    document.getElementById('edit-absen-status').value = stVal;
    document.getElementById('edit-absen-masuk').value = ag.jam_masuk || '';
    document.getElementById('edit-absen-pulang').value = ag.jam_pulang || '';
    document.getElementById('edit-absen-telat').value = ag.menit_telat || 0;
    document.getElementById('edit-absen-catatan').value = ag.catatan || '';

    document.getElementById('modal-edit-absen-guru').classList.remove('hidden');
  }

  function closeModalEditAbsenGuru() {
    const modal = document.getElementById('modal-edit-absen-guru');
    if (modal) modal.classList.add('hidden');
  }

  function openModalManualAbsenGuru() {
    const modal = document.getElementById('modal-manual-absen-guru');
    if (modal) modal.classList.remove('hidden');
  }

  function closeModalManualAbsenGuru() {
    const modal = document.getElementById('modal-manual-absen-guru');
    if (modal) modal.classList.add('hidden');
  }

  function openModalViewFotoGuru(ag) {
    if (!ag) return;
    document.getElementById('view-guru-title').textContent = ag.guru_nama || 'Dewan Guru';
    document.getElementById('view-guru-subtitle').textContent = (ag.jabatan || 'Pengajar') + ' • Status: ' + (ag.status || 'Tepat Waktu') + (ag.menit_telat ? ` (+${ag.menit_telat} menit)` : '');
    
    const imgPath = ag.foto_bukti ? ('../' + ag.foto_bukti) : (ag.foto ? ('../' + ag.foto) : '');
    document.getElementById('view-guru-img').src = imgPath;
    document.getElementById('view-guru-download').href = imgPath;
    document.getElementById('view-guru-meta').textContent = (ag.tanggal_format || ag.tanggal) + ' • Masuk: ' + (ag.jam_masuk || '-') + ' WIB • Pulang: ' + (ag.jam_pulang || '-') + ' WIB • Jarak: ' + (ag.jarak_meter || 0) + 'm';

    document.getElementById('modal-view-foto-guru').classList.remove('hidden');
  }

  function closeModalViewFotoGuru() {
    document.getElementById('modal-view-foto-guru').classList.add('hidden');
  }

  function filterAbsenUnit(unit) {
    unit = (unit || 'all').toLowerCase();
    
    // 1. Highlight summary stat cards
    document.querySelectorAll('.absen-stat-card').forEach(card => {
      card.classList.remove('ring-2', 'ring-emerald-400', 'ring-cyan-400', 'ring-amber-400', 'ring-teal-400');
    });
    const activeStat = document.getElementById('stat-absen-' + unit);
    if (activeStat) {
      if (unit === 'smp') activeStat.classList.add('ring-2', 'ring-cyan-400');
      else if (unit === 'sma') activeStat.classList.add('ring-2', 'ring-amber-400');
      else if (unit === 'madin') activeStat.classList.add('ring-2', 'ring-teal-400');
      else activeStat.classList.add('ring-2', 'ring-emerald-400');
    }

    // 2. Tab buttons highlight
    document.querySelectorAll('.absen-unit-tab-btn').forEach(btn => {
      const btnUnit = btn.getAttribute('data-unit-tab');
      if (btnUnit === unit) {
        if (unit === 'smp') {
          btn.className = "absen-unit-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 bg-cyan-600 text-white shadow-md";
        } else if (unit === 'sma') {
          btn.className = "absen-unit-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 bg-amber-600 text-white shadow-md";
        } else if (unit === 'madin') {
          btn.className = "absen-unit-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 bg-teal-600 text-white shadow-md";
        } else {
          btn.className = "absen-unit-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 bg-emerald-600 text-white shadow-md";
        }
      } else {
        btn.className = "absen-unit-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 bg-emerald-950/60 text-slate-300 hover:text-white hover:bg-emerald-900/60 border border-emerald-800/50";
      }
    });

    // 3. Switch Podium
    document.querySelectorAll('.podium-wrapper').forEach(p => p.classList.add('hidden'));
    const activePodium = document.getElementById('podium-wrapper-' + unit);
    if (activePodium) {
      activePodium.classList.remove('hidden');
    }

    // 4. Apply table filter & re-ranking
    applyRekapGuruFilter(unit);

    // 5. Update URL query parameter without page reload
    try {
      const url = new URL(window.location);
      if (unit === 'all') {
        url.searchParams.delete('unit');
      } else {
        url.searchParams.set('unit', unit);
      }
      window.history.replaceState({}, '', url);
    } catch (e) {}
  }

  function applyRekapGuruFilter(currentUnit) {
    if (!currentUnit) {
      const activeBtn = document.querySelector('.absen-unit-tab-btn.bg-cyan-600, .absen-unit-tab-btn.bg-amber-600, .absen-unit-tab-btn.bg-teal-600, .absen-unit-tab-btn.bg-emerald-600');
      currentUnit = activeBtn ? activeBtn.getAttribute('data-unit-tab') : 'all';
    }
    const searchInput = document.getElementById('rekap-guru-search-input');
    const query = searchInput ? searchInput.value.toLowerCase().trim() : '';
    const clearBtn = document.getElementById('rekap-guru-search-clear');
    if (clearBtn) {
      if (query.length > 0) clearBtn.classList.remove('hidden');
      else clearBtn.classList.add('hidden');
    }

    const rows = document.querySelectorAll('.rekap-guru-row');
    let visibleCount = 0;
    rows.forEach(row => {
      const rowUnit = row.getAttribute('data-unit');
      const rowSearch = row.getAttribute('data-search') || '';
      const matchUnit = (currentUnit === 'all' || rowUnit === currentUnit);
      const matchSearch = (!query || rowSearch.includes(query));

      if (matchUnit && matchSearch) {
        row.style.display = '';
        visibleCount++;
      } else {
        row.style.display = 'none';
      }
    });

    // Dynamic ranking badges within visible rows
    let rankCounter = 1;
    rows.forEach(row => {
      if (row.style.display !== 'none') {
        const badge = row.querySelector('.row-rank-badge');
        if (badge) {
          badge.textContent = rankCounter;
          badge.className = "w-6 h-6 rounded-full inline-flex items-center justify-center text-[10px] row-rank-badge " + 
            (rankCounter === 1 ? 'bg-amber-400 text-slate-950 font-black' : 
            (rankCounter === 2 ? 'bg-slate-300 text-slate-950 font-black' : 
            (rankCounter === 3 ? 'bg-amber-700 text-white font-black' : 'bg-slate-800 text-slate-300 font-bold')));
        }
        rankCounter++;
      }
    });

    const emptyRow = document.getElementById('rekap-guru-empty-row');
    if (emptyRow) {
      if (visibleCount === 0) emptyRow.classList.remove('hidden');
      else emptyRow.classList.add('hidden');
    }

    const counterEl = document.getElementById('rekap-guru-visible-count');
    if (counterEl) {
      counterEl.textContent = visibleCount;
    }
  }

  function clearRekapGuruSearch() {
    const searchInput = document.getElementById('rekap-guru-search-input');
    if (searchInput) {
      searchInput.value = '';
      searchInput.focus();
    }
    applyRekapGuruFilter();
  }

  document.addEventListener('DOMContentLoaded', () => {
    const camLive = document.getElementById('box-cam-live');
    if (camLive) {
      startGuruCamera();
      detectGuruGPS();
      updateGuruLiveClock();
      if (guruClockInterval) clearInterval(guruClockInterval);
      guruClockInterval = setInterval(updateGuruLiveClock, 1000);
    }

    const initialUnit = "<?php echo addslashes($filter_unit); ?>";
    if (initialUnit && initialUnit !== 'all') {
      filterAbsenUnit(initialUnit);
    }
  });
</script>
