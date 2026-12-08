<?php
// ==============================================================================
// MODUL REGISTRASI & PENGELOLAAN KARTU RFID SANTRI (ESP32 RC522)
// WEB MIFA PP MIFTAHUL ARIFIN
// ==============================================================================

$guruListRfid = get_all_guru();
$kepsekSmp = 'Ustadz H. Sholehuddin, S.Pd.I';
$kepsekSma = 'Ustadz Dr. Zainal Fanani, M.Pd.';
foreach ($guruListRfid as $gItem) {
    $jabLower = strtolower($gItem['jabatan'] ?? '');
    $katUpper = strtoupper($gItem['kategori'] ?? '');
    if (strpos($jabLower, 'kepala sekolah') !== false || strpos($jabLower, 'kepsek') !== false) {
        if ($katUpper === 'SMP' || strpos($jabLower, 'smp') !== false) {
            $kepsekSmp = $gItem['nama'];
        } elseif ($katUpper === 'SMA' || strpos($jabLower, 'sma') !== false) {
            $kepsekSma = $gItem['nama'];
        }
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($userRole === 'yayasan') {
        $error_msg = 'Akses Ditolak: Akun Pimpinan & Yayasan bersifat Read-Only.';
    } else {
        if ($action === 'register_rfid') {
            $nis = trim($_POST['nis'] ?? '');
            $uid = trim($_POST['uid_rfid'] ?? '');

            if (empty($nis)) {
                $error_msg = "Pilih santri terlebih dahulu!";
            } elseif (empty($uid)) {
                $error_msg = "Kode UID Kartu RFID tidak boleh kosong!";
            } else {
                $res = update_santri_rfid($nis, $uid);
                if ($res['success']) {
                    $success_msg = $res['message'];
                } else {
                    $error_msg = $res['message'];
                }
            }
            $santriList = get_all_santri();
        } elseif ($action === 'update_santri_full') {
            $nis = trim($_POST['nis'] ?? '');
            $nama = trim($_POST['nama'] ?? '');
            $tempat_lahir = trim($_POST['tempat_lahir'] ?? '');
            $tanggal_lahir = trim($_POST['tanggal_lahir'] ?? '');
            $alamat = trim($_POST['alamat'] ?? '');
            $uid_rfid = trim($_POST['uid_rfid'] ?? '');

            if (empty($nis)) {
                $error_msg = "NIS Santri tidak valid!";
            } elseif (empty($nama)) {
                $error_msg = "Nama lengkap santri tidak boleh kosong!";
            } else {
                $dataUpdate = [
                    'nama' => $nama,
                    'tempat_lahir' => $tempat_lahir,
                    'tanggal_lahir' => $tanggal_lahir,
                    'alamat' => $alamat,
                    'uid_rfid' => $uid_rfid
                ];
                $fotoFile = (!empty($_FILES['foto_santri']['tmp_name'])) ? $_FILES['foto_santri'] : null;
                $res = update_santri_full_detail($nis, $dataUpdate, $fotoFile);
                if ($res['success']) {
                    $success_msg = $res['message'];
                } else {
                    $error_msg = $res['message'];
                }
            }
            $santriList = get_all_santri();
        } elseif ($action === 'reset_rfid') {
            $nis = trim($_POST['nis'] ?? '');
            $res = remove_santri_rfid($nis);
            if ($res['success']) {
                $success_msg = $res['message'];
            } else {
                $error_msg = $res['message'];
            }
            $santriList = get_all_santri();
        } elseif ($action === 'clear_unregistered_file') {
            clear_registered_rfid_from_unregistered();
            $success_msg = "Cache kartu RFID yang belum terdaftar berhasil dibersihkan!";
        }
    }
}

// Filter dan pencarian data santri di tabel
$q = strtolower(trim($_GET['q'] ?? ''));
$filter_status_rfid = trim($_GET['status_rfid'] ?? '');
$filter_gender = trim($_GET['gender'] ?? '');
$filter_jenjang = trim($_GET['jenjang'] ?? '');

$totalSantriSemua = count($santriList);
$totalPunyaRfid = count(array_filter($santriList, fn($s) => !empty($s['uid_rfid'])));
$totalBelumRfid = $totalSantriSemua - $totalPunyaRfid;
$persenRfid = $totalSantriSemua > 0 ? round(($totalPunyaRfid / $totalSantriSemua) * 100) : 0;

$lastUnregistered = get_last_unregistered_rfid();
$lastTapEvent = get_last_rfid_tap_event();

$filteredSantri = array_filter($santriList, function($s) use ($q, $filter_status_rfid, $filter_gender, $filter_jenjang) {
    if ($filter_gender && ($s['gender'] ?? '') !== $filter_gender) return false;
    
    if ($filter_status_rfid === 'registered') {
        if (empty($s['uid_rfid'])) return false;
    } elseif ($filter_status_rfid === 'unregistered') {
        if (!empty($s['uid_rfid'])) return false;
    }

    if ($filter_jenjang) {
        if ($filter_jenjang === 'smp' && stripos($s['sekolah_formal'] ?? '', 'smp') === false) return false;
        if ($filter_jenjang === 'sma' && stripos($s['sekolah_formal'] ?? '', 'sma') === false) return false;
        if ($filter_jenjang === 'mondok' && strtolower($s['status_mondok'] ?? '') !== 'mondok') return false;
        if ($filter_jenjang === 'laju' && strtolower($s['status_mondok'] ?? '') === 'mondok') return false;
    }

    if ($q) {
        $hay = strtolower(($s['nis'] ?? '') . ' ' . ($s['nama'] ?? '') . ' ' . ($s['uid_rfid'] ?? '') . ' ' . ($s['asrama'] ?? '') . ' ' . ($s['kelas_madin'] ?? '') . ' ' . ($s['sekolah_formal'] ?? ''));
        if (strpos($hay, $q) === false) return false;
    }

    return true;
});
?>

<!-- Header Section -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h2 class="text-xl sm:text-2xl font-black text-white flex items-center space-x-2">
      <span class="w-10 h-10 rounded-xl bg-emerald-600/30 text-emerald-400 flex items-center justify-center shrink-0 border border-emerald-500/30 shadow-lg">
        <i class="fas fa-id-card"></i>
      </span>
      <span>Registrasi &amp; Pengelolaan Kartu RFID Santri</span>
    </h2>
    <p class="text-xs text-slate-400 mt-1">
      Integrasi modul sensor RFID-RC522 (ESP32) untuk presensi santri otomatis di gerbang pondok dengan feedback LCD 16x2.
    </p>
  </div>
  <div class="flex flex-wrap items-center gap-2">
    <a href="?menu=scanner_piket" class="px-4 py-2.5 rounded-xl bg-[#041d16] hover:bg-emerald-900/50 border border-emerald-800 text-emerald-300 font-bold text-xs inline-flex items-center space-x-2 transition shadow">
      <i class="fas fa-satellite-dish text-amber-400"></i>
      <span>Buka Scanner Gerbang</span>
    </a>
    <button type="button" onclick="openPrintAllRfidCards()" class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs shadow-lg inline-flex items-center space-x-2 transition">
      <i class="fas fa-print"></i>
      <span>Cetak Kartu RFID Santri</span>
    </button>
  </div>
</div>

<!-- ================= SUMMARY STATISTIK KARTU RFID ================= -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 mb-6">
  <!-- Card 1: Total Santri -->
  <div class="glass-panel p-4 rounded-2xl border border-emerald-800/40 bg-[#041a14] flex flex-col justify-between shadow-lg">
    <div class="flex items-center justify-between mb-2">
      <span class="text-[11px] font-bold text-slate-300">Total Seluruh Santri</span>
      <span class="w-8 h-8 rounded-xl bg-emerald-500/15 text-emerald-400 flex items-center justify-center text-xs">
        <i class="fas fa-user-graduate"></i>
      </span>
    </div>
    <div class="text-2xl font-black text-white"><?php echo $totalSantriSemua; ?> <span class="text-xs font-normal text-slate-400">Siswa</span></div>
    <div class="text-[10px] text-emerald-400 font-semibold mt-1">Data aktif terdaftar di sistem</div>
  </div>

  <!-- Card 2: Sudah Punya RFID -->
  <div class="glass-panel p-4 rounded-2xl border border-teal-800/40 bg-[#041a14] flex flex-col justify-between shadow-lg">
    <div class="flex items-center justify-between mb-2">
      <span class="text-[11px] font-bold text-teal-300">Kartu RFID Terdaftar</span>
      <span class="w-8 h-8 rounded-xl bg-teal-500/15 text-teal-400 flex items-center justify-center text-xs">
        <i class="fas fa-wifi rotate-90"></i>
      </span>
    </div>
    <div class="text-2xl font-black text-teal-300"><?php echo $totalPunyaRfid; ?> <span class="text-xs font-normal text-slate-400">Santri (<?php echo $persenRfid; ?>%)</span></div>
    <div class="text-[10px] text-teal-400 font-semibold mt-1 flex items-center space-x-1">
      <i class="fas fa-check-circle text-[9px]"></i>
      <span>Siap tap di sensor ESP32</span>
    </div>
  </div>

  <!-- Card 3: Belum Punya RFID -->
  <div class="glass-panel p-4 rounded-2xl border border-amber-800/40 bg-[#041a14] flex flex-col justify-between shadow-lg">
    <div class="flex items-center justify-between mb-2">
      <span class="text-[11px] font-bold text-amber-300">Belum Memiliki RFID</span>
      <span class="w-8 h-8 rounded-xl bg-amber-500/15 text-amber-400 flex items-center justify-center text-xs">
        <i class="fas fa-exclamation-triangle"></i>
      </span>
    </div>
    <div class="text-2xl font-black text-amber-300"><?php echo $totalBelumRfid; ?> <span class="text-xs font-normal text-slate-400">Santri</span></div>
    <div class="text-[10px] text-amber-400 font-semibold mt-1 flex items-center space-x-1">
      <i class="fas fa-clock text-[9px]"></i>
      <span>Perlu didaftarkan kartu fisik</span>
    </div>
  </div>

  <!-- Card 4: Tap Terakhir dari ESP32 -->
  <div class="glass-panel p-4 rounded-2xl border border-cyan-800/40 bg-[#041a14] flex flex-col justify-between shadow-lg" id="stat-card-last-rfid">
    <div class="flex items-center justify-between mb-2">
      <span class="text-[11px] font-bold text-cyan-300">Kartu Terakhir Terdeteksi</span>
      <span class="w-8 h-8 rounded-xl bg-cyan-500/15 text-cyan-400 flex items-center justify-center text-xs animate-pulse">
        <i class="fas fa-microchip"></i>
      </span>
    </div>
    <div class="text-lg font-black text-cyan-300 font-mono truncate" id="live-stat-uid">
      <?php echo !empty($lastUnregistered['uid']) ? htmlspecialchars($lastUnregistered['uid']) : (!empty($lastTapEvent['uid']) ? htmlspecialchars($lastTapEvent['uid']) : 'Belum Ada Tap'); ?>
    </div>
    <div class="text-[10px] text-slate-400 mt-1 flex items-center justify-between">
      <span id="live-stat-time"><?php echo !empty($lastUnregistered['time']) ? htmlspecialchars($lastUnregistered['time']) : (!empty($lastTapEvent['time']) ? $lastTapEvent['time'] : '-'); ?></span>
      <span class="text-[9px] px-1.5 py-0.2 rounded font-bold bg-cyan-950 text-cyan-300 border border-cyan-700/60">ESP32 Live</span>
    </div>
  </div>
</div>

<!-- ================= PANEL UTAMA: FORM DAFTAR & AUTO-DETECT RFID ================= -->
<div class="glass-panel p-6 rounded-3xl border border-emerald-800/40 bg-[#041a14] mb-8 shadow-2xl relative overflow-hidden">
  <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-emerald-900/60 mb-5">
    <div>
      <h3 class="text-base font-black text-white flex items-center space-x-2">
        <i class="fas fa-plus-circle text-emerald-400"></i>
        <span>Formulir Pendaftaran &amp; Pairing Kartu RFID</span>
      </h3>
      <p class="text-xs text-slate-400 mt-0.5">Pilih santri dan tempelkan kartu RFID ke alat ESP32-RC522 untuk mengisi kode UID otomatis.</p>
    </div>

    <!-- Switch Mode Auto-Detect Live -->
    <div class="flex items-center space-x-3 bg-[#031510] px-4 py-2 rounded-2xl border border-emerald-800/80">
      <div class="flex flex-col">
        <span class="text-xs font-bold text-white flex items-center space-x-1.5">
          <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping inline-block"></span>
          <span>Auto-Detect dari ESP32</span>
        </span>
        <span class="text-[10px] text-slate-400" id="auto-detect-label">Polling otomatis aktif (1 detik)</span>
      </div>
      <label class="relative inline-flex items-center cursor-pointer">
        <input type="checkbox" id="toggle-auto-detect" checked onchange="toggleAutoDetect(this.checked)" class="sr-only peer">
        <div class="w-11 h-6 bg-slate-800 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600"></div>
      </label>
    </div>
  </div>

  <form method="POST" action="index.php?menu=rfid_santri" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-end" id="form-register-rfid">
    <input type="hidden" name="action" value="register_rfid">

    <!-- Pilih Santri -->
    <div class="lg:col-span-5">
      <label class="block text-xs font-bold text-slate-300 mb-1.5">
        <span>Pilih Santri / Siswa</span>
        <span class="text-rose-400">*</span>
      </label>
      <div class="relative">
        <select name="nis" id="select-santri" required onchange="onSantriSelected(this)" class="w-full bg-[#02100c] border border-emerald-800/80 rounded-xl px-3.5 py-2.5 text-xs text-white font-semibold focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
          <option value="" disabled selected>-- Cari Nama atau NIS Santri --</option>
          <?php foreach ($santriList as $s): ?>
            <?php 
              $hasRfid = !empty($s['uid_rfid']);
              $statusBadge = $hasRfid ? "✓ RFID: {$s['uid_rfid']}" : "✕ Belum Ada RFID";
            ?>
            <option value="<?php echo htmlspecialchars($s['nis']); ?>" 
                    data-nama="<?php echo htmlspecialchars($s['nama']); ?>"
                    data-kelas="<?php echo htmlspecialchars($s['sekolah_formal'] ?: $s['kelas_madin']); ?>"
                    data-asrama="<?php echo htmlspecialchars($s['asrama'] ?? ''); ?>"
                    data-current-rfid="<?php echo htmlspecialchars($s['uid_rfid'] ?? ''); ?>">
              [<?php echo htmlspecialchars($s['nis']); ?>] <?php echo htmlspecialchars($s['nama']); ?> - (<?php echo $statusBadge; ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div id="selected-santri-preview" class="hidden mt-2 p-2.5 rounded-xl bg-[#031510] border border-emerald-800/60 text-[11px] flex items-center justify-between">
        <div>
          <span class="text-white font-bold" id="preview-nama">-</span>
          <span class="text-slate-400 block text-[10px]" id="preview-info">-</span>
        </div>
        <span id="preview-rfid-status" class="px-2 py-0.5 rounded text-[10px] font-mono font-bold">-</span>
      </div>
    </div>

    <!-- Input UID Kartu RFID -->
    <div class="lg:col-span-4">
      <div class="flex items-center justify-between mb-1.5">
        <label class="text-xs font-bold text-slate-300 flex items-center space-x-1.5">
          <i class="fas fa-barcode text-amber-400"></i>
          <span>UID Kartu RFID (Hex)</span>
          <span class="text-rose-400">*</span>
        </label>
        <button type="button" onclick="fetchLastUnregisteredUid(true)" class="text-[10px] text-cyan-400 hover:text-cyan-300 font-bold flex items-center space-x-1 transition cursor-pointer" title="Ambil UID dari tap kartu terakhir di alat">
          <i class="fas fa-sync-alt" id="icon-btn-ambil"></i>
          <span>Ambil UID Terakhir</span>
        </button>
      </div>
      <div class="relative">
        <input type="text" 
               name="uid_rfid" 
               id="input-uid-rfid" 
               required
               value="<?php echo htmlspecialchars($lastUnregistered['uid'] ?? ''); ?>"
               placeholder="Contoh: A3B42C19 (Tempel kartu ke alat)" 
               class="w-full bg-[#02100c] border border-emerald-800/80 rounded-xl px-3.5 py-2.5 text-xs text-amber-300 font-mono font-black tracking-wider uppercase focus:outline-none focus:border-amber-400 focus:ring-1 focus:ring-amber-400 transition"
               autocomplete="off"
               oninput="this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '')">
        <div id="badge-auto-fill" class="hidden absolute right-2.5 top-2.5 px-2 py-0.5 rounded-md bg-emerald-500 text-slate-950 font-black text-[9px] uppercase tracking-wider animate-bounce">
          Auto Terisi!
        </div>
      </div>
      <span class="text-[10px] text-slate-400 mt-1 block flex items-center space-x-1" id="uid-detect-hint">
        <i class="fas fa-info-circle text-emerald-400"></i>
        <span>Tempelkan kartu baru pada sensor RC522 untuk auto-detect.</span>
      </span>
    </div>

    <!-- Tombol Simpan -->
    <div class="lg:col-span-3 flex items-center space-x-2">
      <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-black text-xs shadow-lg shadow-emerald-950/60 flex items-center justify-center space-x-2 transition cursor-pointer">
        <i class="fas fa-link"></i>
        <span>Pasangkan Kartu RFID</span>
      </button>
      <button type="button" onclick="clearFormRegister()" class="px-3 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold transition" title="Kosongkan Form">
        <i class="fas fa-redo"></i>
      </button>
    </div>
  </form>

  <!-- Banner Feedback Live Detection -->
  <div id="box-live-detection" class="hidden mt-4 p-3.5 rounded-2xl bg-gradient-to-r from-emerald-950/80 via-[#062920] to-[#041a14] border border-emerald-500/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs shadow-lg animate-fade-in">
    <div class="flex items-center space-x-3">
      <div class="w-9 h-9 rounded-xl bg-emerald-500/20 text-emerald-300 flex items-center justify-center text-lg shrink-0 border border-emerald-500/40">
        <i class="fas fa-check-circle"></i>
      </div>
      <div>
        <div class="font-black text-white flex items-center space-x-2">
          <span>Kartu RFID Terdeteksi dari ESP32!</span>
          <span class="font-mono text-amber-300 font-bold px-2 py-0.2 rounded bg-black/40 border border-amber-400/40" id="detected-uid-val">-</span>
        </div>
        <div class="text-[10px] text-slate-300 mt-0.5" id="detected-uid-time">Terdeteksi pada beberapa detik lalu</div>
      </div>
    </div>
    <div class="flex items-center space-x-2">
      <button type="button" onclick="useDetectedUid()" class="px-3 py-1.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-black text-xs transition">
        Gunakan UID Ini
      </button>
      <button type="button" onclick="document.getElementById('box-live-detection').classList.add('hidden')" class="text-slate-400 hover:text-white px-2">
        <i class="fas fa-times"></i>
      </button>
    </div>
  </div>
</div>

<!-- ================= TABEL DATA KARTU RFID SANTRI ================= -->
<div class="glass-panel rounded-3xl border border-emerald-800/40 bg-[#041a14] overflow-hidden shadow-2xl">
  <!-- Toolbar Filter -->
  <div class="p-4 border-b border-emerald-900/60 flex flex-col md:flex-row md:items-center justify-between gap-3">
    <div class="flex items-center space-x-2">
      <i class="fas fa-list text-amber-400"></i>
      <h3 class="text-sm font-black text-white">Daftar Santri &amp; Status Kartu RFID</h3>
      <span class="text-[10px] px-2 py-0.5 rounded-full bg-emerald-950 text-emerald-300 border border-emerald-700/50 font-bold">
        <?php echo count($filteredSantri); ?> Santri
      </span>
    </div>

    <!-- Filter Form -->
    <form method="GET" action="index.php" class="flex flex-wrap items-center gap-2 text-xs">
      <input type="hidden" name="menu" value="rfid_santri">
      
      <!-- Filter Status RFID -->
      <select name="status_rfid" onchange="this.form.submit();" class="bg-[#02100c] border border-emerald-800/80 rounded-xl px-2.5 py-1.5 text-slate-200 text-xs font-semibold">
        <option value="">Semua Status RFID</option>
        <option value="registered" <?php echo $filter_status_rfid === 'registered' ? 'selected' : ''; ?>>✓ Sudah Punya RFID</option>
        <option value="unregistered" <?php echo $filter_status_rfid === 'unregistered' ? 'selected' : ''; ?>>✕ Belum Ada RFID</option>
      </select>

      <!-- Filter Jenjang / Asrama -->
      <select name="jenjang" onchange="this.form.submit();" class="bg-[#02100c] border border-emerald-800/80 rounded-xl px-2.5 py-1.5 text-slate-200 text-xs font-semibold">
        <option value="">Semua Jenjang</option>
        <option value="smp" <?php echo $filter_jenjang === 'smp' ? 'selected' : ''; ?>>SMP</option>
        <option value="sma" <?php echo $filter_jenjang === 'sma' ? 'selected' : ''; ?>>SMA</option>
        <option value="mondok" <?php echo $filter_jenjang === 'mondok' ? 'selected' : ''; ?>>Santri Mondok</option>
        <option value="laju" <?php echo $filter_jenjang === 'laju' ? 'selected' : ''; ?>>Santri Laju</option>
      </select>

      <!-- Live Search -->
      <div class="relative">
        <input type="text" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Cari nama, NIS, UID..." class="bg-[#02100c] border border-emerald-800/80 rounded-xl pl-7 pr-3 py-1.5 text-xs text-white placeholder-slate-400 focus:outline-none focus:border-emerald-500 w-44">
        <i class="fas fa-search absolute left-2.5 top-2 text-[10px] text-slate-400"></i>
      </div>

      <button type="submit" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold transition">
        Filter
      </button>
      <?php if (!empty($q) || !empty($filter_status_rfid) || !empty($filter_jenjang) || !empty($filter_gender)): ?>
        <a href="?menu=rfid_santri" class="px-2.5 py-1.5 rounded-xl bg-slate-800 text-slate-300 hover:text-white transition">Reset</a>
      <?php endif; ?>
    </form>
  </div>

  <!-- Table Body -->
  <div class="overflow-x-auto">
    <table class="w-full text-left border-collapse text-xs">
      <thead>
        <tr class="border-b border-emerald-900 bg-emerald-950/80 text-[11px] font-black uppercase tracking-wider text-slate-300">
          <th class="py-3 px-4">Santri</th>
          <th class="py-3 px-4">NIS</th>
          <th class="py-3 px-4">Pendidikan (Formal / Madin)</th>
          <th class="py-3 px-4">Asrama / Mondok</th>
          <th class="py-3 px-4 text-center">Kode UID RFID</th>
          <th class="py-3 px-3 text-center">Status Kartu</th>
          <th class="py-3 px-4 text-center">Aksi Pengelolaan</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-emerald-950/60">
        <?php if (empty($filteredSantri)): ?>
          <tr>
            <td colspan="7" class="py-12 text-center text-slate-400 italic">
              <i class="fas fa-id-card-alt text-4xl text-slate-600 mb-2 block"></i>
              Tidak ada data santri yang cocok dengan kriteria filter.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($filteredSantri as $s): ?>
            <?php
              $hasRfid = !empty($s['uid_rfid']);
              $hasFoto = !empty($s['foto']) && file_exists(__DIR__ . '/../../' . ltrim($s['foto'], '/'));
              $fotoUrl = $hasFoto ? ('../' . ltrim($s['foto'], '/')) : '';
              $initials = get_santri_initials($s['nama']);
              $jsonSantri = json_encode($s, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
            ?>
            <tr class="hover:bg-emerald-900/20 transition">
              <!-- Santri & Foto (Avatar Lingkaran Bisa Diklik Langsung untuk Buka Modal Edit) -->
              <td class="py-3 px-4 whitespace-nowrap">
                <div class="flex items-center space-x-3">
                  <div onclick='openModalEditRfid(<?php echo $jsonSantri; ?>)' 
                       class="relative group cursor-pointer" 
                       title="Klik untuk edit data permanen &amp; upload foto santri">
                    <?php if ($hasFoto): ?>
                      <img src="<?php echo htmlspecialchars($fotoUrl); ?>" alt="<?php echo htmlspecialchars($s['nama']); ?>" class="w-9 h-9 rounded-full object-cover bg-emerald-950 border-2 border-emerald-500/70 shadow group-hover:ring-2 group-hover:ring-amber-400 group-hover:scale-105 transition shrink-0">
                    <?php else: ?>
                      <div class="w-9 h-9 rounded-full bg-gradient-to-br from-emerald-800 to-teal-900 text-amber-300 font-black text-xs flex items-center justify-center border-2 border-emerald-600/70 shadow group-hover:ring-2 group-hover:ring-amber-400 group-hover:scale-105 transition shrink-0 tracking-wider">
                        <?php echo htmlspecialchars($initials); ?>
                      </div>
                    <?php endif; ?>
                    <span class="absolute -bottom-0.5 -right-0.5 w-3.5 h-3.5 rounded-full bg-emerald-500 text-white flex items-center justify-center text-[8px] border border-black shadow opacity-0 group-hover:opacity-100 transition">
                      <i class="fas fa-camera"></i>
                    </span>
                  </div>
                  <div>
                    <div class="font-black text-white text-xs hover:text-amber-300 cursor-pointer transition flex items-center space-x-1.5" onclick='openModalEditRfid(<?php echo $jsonSantri; ?>)'>
                      <span><?php echo htmlspecialchars($s['nama']); ?></span>
                      <i class="fas fa-pen text-[9px] text-slate-500 opacity-60"></i>
                    </div>
                    <div class="text-[10px] text-slate-400"><?php echo htmlspecialchars($s['gender'] ?? 'Putra'); ?> &bull; Wali: <?php echo htmlspecialchars($s['wali'] ?? '-'); ?></div>
                  </div>
                </div>
              </td>

              <!-- NIS -->
              <td class="py-3 px-4 whitespace-nowrap font-mono font-bold text-amber-300 text-xs">
                <?php echo htmlspecialchars($s['nis']); ?>
              </td>

              <!-- Pendidikan -->
              <td class="py-3 px-4 whitespace-nowrap">
                <div class="font-bold text-white"><?php echo htmlspecialchars($s['sekolah_formal'] ?: '-'); ?></div>
                <div class="text-[10px] text-emerald-400">Madin: <?php echo htmlspecialchars($s['kelas_madin'] ?: '-'); ?></div>
              </td>

              <!-- Asrama -->
              <td class="py-3 px-4 whitespace-nowrap">
                <div class="font-bold text-slate-300"><?php echo htmlspecialchars($s['asrama'] ?? 'Santri Laju'); ?></div>
                <span class="text-[9px] px-1.5 py-0.2 rounded font-bold <?php echo ($s['status_mondok'] ?? '') === 'Mondok' ? 'bg-teal-950 text-teal-300 border border-teal-700/50' : 'bg-slate-900 text-slate-400 border border-slate-700/50'; ?>">
                  <?php echo htmlspecialchars($s['status_mondok'] ?? 'Tidak Mondok'); ?>
                </span>
              </td>

              <!-- Kode UID RFID -->
              <td class="py-3 px-4 whitespace-nowrap text-center">
                <?php if ($hasRfid): ?>
                  <span class="px-2.5 py-1 rounded-xl bg-black/60 text-amber-300 border border-amber-500/40 font-mono font-black text-xs inline-flex items-center space-x-1.5 shadow">
                    <i class="fas fa-microchip text-amber-400 text-[10px]"></i>
                    <span><?php echo htmlspecialchars($s['uid_rfid']); ?></span>
                  </span>
                <?php else: ?>
                  <span class="px-2.5 py-1 rounded-xl bg-slate-900/60 text-slate-500 border border-slate-800 text-[11px] font-mono italic">
                    Belum Didaftarkan
                  </span>
                <?php endif; ?>
              </td>

              <!-- Status Kartu -->
              <td class="py-3 px-3 whitespace-nowrap text-center">
                <?php if ($hasRfid): ?>
                  <span class="px-2.5 py-1 rounded-full text-[10px] font-black bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 inline-flex items-center space-x-1">
                    <i class="fas fa-check-circle text-[9px]"></i>
                    <span>Terdaftar</span>
                  </span>
                <?php else: ?>
                  <span class="px-2.5 py-1 rounded-full text-[10px] font-black bg-amber-500/20 text-amber-300 border border-amber-500/40 inline-flex items-center space-x-1">
                    <i class="fas fa-exclamation-circle text-[9px]"></i>
                    <span>Belum Aktif</span>
                  </span>
                <?php endif; ?>
              </td>

              <!-- Aksi Pengelolaan -->
              <td class="py-3 px-4 whitespace-nowrap text-center">
                <div class="inline-flex items-center space-x-1.5">
                  <!-- Tombol Edit (ikon pensil SELALU MUNCUL DI SEMUA BARIS SANTRI) -->
                  <button type="button" 
                          onclick='openModalEditRfid(<?php echo $jsonSantri; ?>)' 
                          class="p-1.5 rounded-lg bg-teal-950 hover:bg-teal-700 text-teal-300 hover:text-white border border-teal-700/60 text-xs transition" 
                          title="Edit Data Identitas, Foto &amp; UID RFID">
                    <i class="fas fa-pencil-alt"></i>
                  </button>

                  <!-- Tombol Cetak / Pratinjau Kartu RFID -->
                  <button type="button" 
                          onclick='previewSingleRfidCard(<?php echo $jsonSantri; ?>)' 
                          class="p-1.5 rounded-lg bg-amber-950 hover:bg-amber-500 text-amber-300 hover:text-slate-950 border border-amber-700/60 text-xs transition" 
                          title="Pratinjau &amp; Cetak Kartu Santri Permanen (CR80)">
                    <i class="fas fa-id-card"></i>
                  </button>

                  <!-- Tombol Reset / Hapus UID -->
                  <?php if ($hasRfid && $userRole !== 'yayasan'): ?>
                    <button type="button" 
                            onclick="confirmResetRfid('<?php echo htmlspecialchars($s['nis']); ?>', '<?php echo htmlspecialchars(addslashes($s['nama'])); ?>', '<?php echo htmlspecialchars($s['uid_rfid']); ?>')" 
                            class="p-1.5 rounded-lg bg-rose-950 hover:bg-rose-700 text-rose-300 hover:text-white border border-rose-800/60 text-xs transition" 
                            title="Hapus / Reset Kartu RFID">
                      <i class="fas fa-trash-alt"></i>
                    </button>
                  <?php else: ?>
                    <button disabled class="p-1.5 rounded-lg bg-slate-900/40 text-slate-700 border border-slate-800/40 text-xs cursor-not-allowed" title="Belum memiliki kartu RFID">
                      <i class="fas fa-minus"></i>
                    </button>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ================= MODAL 1: EDIT DATA PERMANEN, FOTO & KARTU RFID TERPADU ================= -->
<div id="modal-edit-rfid" class="hidden fixed inset-0 z-50 bg-black/85 backdrop-blur-sm flex items-center justify-center p-4 overflow-y-auto">
  <div class="glass-panel w-full max-w-xl rounded-3xl p-6 sm:p-7 border border-emerald-500/40 bg-[#041d16] text-xs shadow-2xl relative my-8">
    <div class="flex items-center justify-between pb-3.5 border-b border-emerald-900/70 mb-5">
      <div class="flex items-center space-x-2.5">
        <span class="w-9 h-9 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-sm border border-emerald-500/40">
          <i class="fas fa-user-edit"></i>
        </span>
        <div>
          <h3 class="text-sm font-black text-white">Edit Identitas &amp; Kartu RFID Santri</h3>
          <p class="text-[10.5px] text-slate-400">Pembaruan data permanen, pasang foto resmi, dan aktivasi kartu RFID.</p>
        </div>
      </div>
      <button type="button" onclick="closeModalEditRfid()" class="text-slate-400 hover:text-white p-1 rounded-lg hover:bg-emerald-900/40 transition">
        <i class="fas fa-times text-base"></i>
      </button>
    </div>

    <form method="POST" action="index.php?menu=rfid_santri" enctype="multipart/form-data" class="space-y-4">
      <input type="hidden" name="action" value="update_santri_full">
      <input type="hidden" name="nis" id="modal-edit-nis">

      <!-- BAGIAN 1: UPLOAD & PREVIEW FOTO SANTRI -->
      <div class="p-4 rounded-2xl bg-[#02100c] border border-emerald-800/80 flex flex-col sm:flex-row items-center gap-4">
        <!-- Kotak Preview Foto / Inisial -->
        <div class="relative shrink-0">
          <img id="modal-edit-img-preview" src="" alt="Preview Foto" class="w-20 h-24 rounded-2xl object-cover bg-emerald-950 border-2 border-amber-400/80 shadow-md hidden">
          <div id="modal-edit-initials-preview" class="w-20 h-24 rounded-2xl bg-gradient-to-br from-emerald-800 to-teal-950 border-2 border-emerald-600/80 shadow-md flex items-center justify-center font-black text-amber-300 text-xl tracking-wider">
            SN
          </div>
          <span class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[10px] border border-black shadow">
            <i class="fas fa-camera"></i>
          </span>
        </div>

        <!-- Tombol & Keterangan Upload -->
        <div class="flex-1 text-center sm:text-left space-y-2">
          <div>
            <div class="text-xs font-black text-white">Foto Profil Resmi Santri</div>
            <p class="text-[10px] text-slate-400 leading-tight mt-0.5">Format JPG, JPEG, PNG, atau WEBP. Ukuran file maksimal 2MB. Foto lama otomatis terhapus saat diganti.</p>
          </div>
          <div>
            <label for="modal-edit-foto-file" class="cursor-pointer inline-flex items-center space-x-2 px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-xs shadow transition">
              <i class="fas fa-cloud-upload-alt"></i>
              <span>Pilih / Ganti Foto</span>
            </label>
            <input type="file" name="foto_santri" id="modal-edit-foto-file" accept="image/jpeg,image/png,image/webp" class="hidden" onchange="previewEditPhoto(this)">
            <span id="modal-edit-file-name" class="text-[10px] text-slate-400 block mt-1 font-mono italic">Belum ada file baru dipilih</span>
          </div>
        </div>
      </div>

      <!-- BAGIAN 2: DATA IDENTITAS PERMANEN SANTRI -->
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
        <!-- Nama Lengkap -->
        <div class="sm:col-span-2">
          <label class="block font-bold text-slate-300 mb-1">Nama Lengkap Santri <span class="text-rose-400">*</span></label>
          <input type="text" name="nama" id="modal-edit-nama" required class="w-full bg-[#02100c] border border-emerald-800 rounded-xl px-3.5 py-2 text-white font-bold text-xs focus:outline-none focus:border-emerald-400 transition">
        </div>

        <!-- NIS (Readonly Permanen) -->
        <div>
          <label class="block font-bold text-slate-400 mb-1">NIS Santri (Nomor Induk Permanen)</label>
          <input type="text" id="modal-edit-nis-display" readonly class="w-full bg-[#02100c]/60 border border-emerald-950 rounded-xl px-3.5 py-2 text-amber-300 font-mono font-bold text-xs cursor-not-allowed opacity-80">
        </div>

        <!-- Tempat Lahir -->
        <div>
          <label class="block font-bold text-slate-300 mb-1">Tempat Lahir</label>
          <input type="text" name="tempat_lahir" id="modal-edit-tempat-lahir" placeholder="Contoh: Probolinggo" class="w-full bg-[#02100c] border border-emerald-800 rounded-xl px-3.5 py-2 text-white font-bold text-xs focus:outline-none focus:border-emerald-400 transition">
        </div>

        <!-- Tanggal Lahir -->
        <div>
          <label class="block font-bold text-slate-300 mb-1">Tanggal Lahir</label>
          <input type="date" name="tanggal_lahir" id="modal-edit-tanggal-lahir" class="w-full bg-[#02100c] border border-emerald-800 rounded-xl px-3.5 py-2 text-white font-bold text-xs focus:outline-none focus:border-emerald-400 transition">
        </div>

        <!-- Alamat Domisili -->
        <div class="sm:col-span-2">
          <label class="block font-bold text-slate-300 mb-1">Alamat Domisili Santri</label>
          <textarea name="alamat" id="modal-edit-alamat" rows="2" placeholder="Dusun, RT/RW, Desa, Kecamatan, Kabupaten..." class="w-full bg-[#02100c] border border-emerald-800 rounded-xl px-3.5 py-2 text-white text-xs focus:outline-none focus:border-emerald-400 transition"></textarea>
        </div>
      </div>

      <!-- BAGIAN 3: KODE UID KARTU RFID ESP32 -->
      <div class="p-3.5 rounded-2xl bg-[#02100c] border border-amber-500/50 space-y-2">
        <div class="flex items-center justify-between">
          <label class="font-bold text-amber-300 flex items-center space-x-1.5">
            <i class="fas fa-fingerprint"></i>
            <span>Kode UID Kartu RFID (ESP32)</span>
          </label>
          <button type="button" onclick="modalFetchLastUid()" class="px-2.5 py-1 rounded-lg bg-cyan-950 hover:bg-cyan-900 border border-cyan-700/60 text-cyan-300 text-[10px] font-bold transition flex items-center space-x-1">
            <i class="fas fa-sync-alt" id="modal-edit-fetch-icon"></i>
            <span>Ambil UID Terakhir</span>
          </button>
        </div>
        <div class="relative">
          <input type="text" 
                 name="uid_rfid" 
                 id="modal-edit-uid" 
                 placeholder="Contoh: A3B42C19 (Boleh kosongkan jika belum punya kartu)" 
                 class="w-full bg-[#041a14] border border-emerald-700 rounded-xl px-3.5 py-2.5 text-amber-300 font-mono font-black text-sm uppercase tracking-wider focus:outline-none focus:border-amber-400 transition"
                 oninput="this.value = this.value.toUpperCase().replace(/[^A-F0-9]/g, '')">
          <button type="button" onclick="document.getElementById('modal-edit-uid').value=''" class="absolute right-2.5 top-2.5 text-slate-500 hover:text-white text-xs" title="Kosongkan UID">
            <i class="fas fa-times-circle"></i>
          </button>
        </div>
        <p class="text-[10px] text-slate-400 flex items-center space-x-1">
          <i class="fas fa-info-circle text-emerald-400"></i>
          <span>Tempel kartu baru ke alat ESP32 atau klik "Ambil UID Terakhir" untuk mengisi otomatis tanpa mengetik manual.</span>
        </p>
      </div>

      <!-- FOOTER BUTTONS -->
      <div class="flex items-center justify-end space-x-2.5 pt-3 border-t border-emerald-900/60">
        <button type="button" onclick="closeModalEditRfid()" class="px-4 py-2.5 rounded-xl bg-slate-800 text-slate-300 hover:text-white font-bold transition">Batal</button>
        <button type="submit" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 via-emerald-500 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-black shadow-lg shadow-emerald-950 transition flex items-center space-x-1.5">
          <i class="fas fa-check-circle"></i>
          <span>Simpan Perubahan &amp; Kartu</span>
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ================= MODAL 2: KONFIRMASI RESET / HAPUS UID RFID ================= -->
<div id="modal-confirm-reset-rfid" class="hidden fixed inset-0 z-50 bg-black/80 flex items-center justify-center p-4">
  <div class="glass-panel w-full max-w-sm rounded-3xl p-6 border border-rose-500/40 bg-[#0f0404] text-xs shadow-2xl text-center">
    <div class="w-14 h-14 rounded-2xl bg-rose-500/20 text-rose-400 border border-rose-500/30 flex items-center justify-center text-2xl mx-auto mb-4">
      <i class="fas fa-trash-alt"></i>
    </div>
    <h3 class="text-sm font-black text-white mb-1">Reset Kartu RFID?</h3>
    <p class="text-slate-400 text-xs mb-4">
      Anda akan menghapus pasangan UID <strong class="text-amber-300 font-mono" id="reset-uid-display">-</strong> dari santri <strong class="text-white" id="reset-nama-display">-</strong>.
    </p>

    <form method="POST" action="index.php?menu=rfid_santri" class="flex items-center justify-center space-x-2">
      <input type="hidden" name="action" value="reset_rfid">
      <input type="hidden" name="nis" id="reset-nis-val">
      <button type="button" onclick="document.getElementById('modal-confirm-reset-rfid').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 hover:text-white font-bold">Batal</button>
      <button type="submit" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-black shadow-lg transition">Ya, Hapus Kartu</button>
    </form>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<!-- ================= MODAL 3: PREVIEW & CETAK KARTU TANDA SANTRI RFID ================= -->
<div id="modal-preview-card" class="hidden fixed inset-0 z-50 bg-black/90 flex items-center justify-center p-4 overflow-y-auto">
  <div class="glass-panel w-full max-w-3xl rounded-3xl p-6 border border-amber-400/40 bg-[#041a14] text-xs shadow-2xl relative">
    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-emerald-900/60 mb-5">
      <div class="flex items-center space-x-2">
        <i class="fas fa-id-badge text-amber-400 text-base"></i>
        <h3 class="text-sm font-black text-white">Templat Kartu Santri RFID (CR80 Standard)</h3>
      </div>
      <div class="flex items-center space-x-2">
        <button type="button" id="btn-download-pdf-card" onclick="downloadRfidCardPdf()" class="px-3.5 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-black text-xs flex items-center space-x-1.5 transition shadow">
          <i class="fas fa-file-pdf" id="icon-download-pdf"></i>
          <span id="text-download-pdf">Download PDF</span>
        </button>
        <button type="button" onclick="printRfidCardPreview()" class="px-3.5 py-1.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-black text-xs flex items-center space-x-1.5 transition">
          <i class="fas fa-print"></i>
          <span>Cetak Sekarang</span>
        </button>
        <button type="button" onclick="closePreviewCardModal()" class="text-slate-400 hover:text-white p-1">
          <i class="fas fa-times"></i>
        </button>
      </div>
    </div>

    <!-- Tampilan Visual Kartu RFID Standar CR80 (Depan & Belakang) -->
    <div id="rfid-card-printable-area" class="flex flex-col md:flex-row items-center justify-center gap-6 py-2">
      
      <!-- SISI DEPAN KARTU RFID -->
      <div class="w-full max-w-[360px] min-h-[260px] rounded-2xl p-3.5 bg-[#0369a1] border-2 border-sky-300/90 shadow-2xl relative overflow-hidden flex flex-col justify-between text-white select-none">
        <!-- Background Foto Pesantren -->
        <img src="../uploads/site/bg_kartu_mifa.jpg" alt="" class="absolute inset-0 w-full h-full object-cover opacity-30 pointer-events-none">
        <div class="absolute inset-0 bg-gradient-to-br from-[#0284c7]/85 via-[#0ea5e9]/75 to-[#0c4a6e]/90 pointer-events-none"></div>

        <!-- Header Kartu -->
        <div class="flex items-center justify-between border-b border-sky-200/30 pb-2 relative z-10">
          <div class="flex items-center space-x-2.5">
            <img id="card-front-logo" src="../uploads/site/logo_smp_mifa.png" alt="Logo" class="w-9 h-9 object-contain drop-shadow">
            <div>
              <div class="text-[8px] font-black text-amber-300 tracking-widest uppercase">KARTU SISWA DIGITAL</div>
              <div class="text-xs font-black text-white leading-tight" id="card-front-school-name">SMP MIFTAHUL ARIFIN</div>
              <div class="text-[7.5px] text-sky-100">Patokan Bantaran Probolinggo</div>
            </div>
          </div>
          <!-- Contactless & Smartchip Icon -->
          <div class="flex items-center space-x-1 text-amber-300 text-base">
            <i class="fas fa-wifi rotate-90 text-sm" title="Contactless RFID"></i>
          </div>
        </div>

        <!-- Body Kartu: Foto, Chip Grafis & Format Identitas (Nama, NIS, TTL, Alamat) -->
        <div class="flex items-start space-x-3 my-2.5 relative z-10">
          <div class="relative shrink-0">
            <img id="card-front-foto" src="" alt="Foto" class="w-16 h-20 rounded-xl object-cover bg-sky-950 border-2 border-sky-200/80 shadow">
            <div id="card-front-initials" class="hidden w-16 h-20 rounded-xl bg-gradient-to-br from-sky-800 to-sky-950 border-2 border-sky-200/80 shadow flex items-center justify-center font-black text-amber-300 text-lg">
              SN
            </div>
            <!-- Chip Graphic Mockup -->
            <div class="absolute -bottom-1 -right-1 w-5 h-4 rounded bg-amber-400/95 border border-amber-600 flex items-center justify-center text-[7px] text-slate-950 shadow font-black">
              <i class="fas fa-microchip"></i>
            </div>
          </div>
          <div class="flex-1 min-w-0 space-y-1 text-[8.5px]">
            <div class="flex items-baseline">
              <span class="w-12 shrink-0 text-sky-100/90 font-semibold">Nama</span>
              <span class="mr-1 text-sky-100/90">:</span>
              <span class="font-black text-white text-[11px] leading-tight truncate uppercase" id="card-front-nama">Nama Santri</span>
            </div>
            <div class="flex items-baseline">
              <span class="w-12 shrink-0 text-sky-100/90 font-semibold">NIS/NISN</span>
              <span class="mr-1 text-sky-100/90">:</span>
              <span class="font-mono text-amber-300 font-bold tracking-wider" id="card-front-nis">MIFA-XXXX</span>
            </div>
            <div class="flex items-baseline">
              <span class="w-12 shrink-0 text-sky-100/90 font-semibold">TTL</span>
              <span class="mr-1 text-sky-100/90">:</span>
              <span class="text-white leading-tight truncate" id="card-front-ttl">Probolinggo, 12 Mei 2012</span>
            </div>
            <div class="flex items-start">
              <span class="w-12 shrink-0 text-sky-100/90 font-semibold">Alamat</span>
              <span class="mr-1 text-sky-100/90">:</span>
              <span class="text-white/95 leading-tight line-clamp-2" id="card-front-alamat">Dsn. Krajan, Desa Patokan, Kec. Bantaran</span>
            </div>
          </div>
        </div>

        <!-- Footer Kartu: UID RFID (Kiri) & TTD Kepala Sekolah (Pojok Kanan Bawah) -->
        <div class="border-t border-sky-200/30 pt-1.5 flex items-end justify-between text-[8px] relative z-10">
          <div class="flex items-center space-x-1 font-mono text-amber-300 font-bold pb-0.5">
            <i class="fas fa-tag text-[7px]"></i>
            <span id="card-front-uid">RFID: A3B42C19</span>
          </div>
          <div class="text-right text-[6.5px] leading-tight relative">
            <div class="text-sky-100">Bantaran, Probolinggo</div>
            <div class="font-bold text-white" id="card-back-jabatan">Kepala Sekolah</div>
            <div class="h-6 flex items-center justify-end relative">
              <img id="card-front-ttd" src="../uploads/site/ttd_kepsek_sma.png" alt="TTD" class="h-9 w-auto object-contain drop-shadow-[0_0_2px_rgba(255,255,255,0.85)] pointer-events-none">
            </div>
            <div class="font-bold text-amber-300 underline relative z-10" id="card-back-kepsek"><?php echo htmlspecialchars($kepsekSmp); ?></div>
          </div>
        </div>
      </div>

      <!-- SISI BELAKANG KARTU RFID -->
      <div class="w-full max-w-[360px] min-h-[260px] rounded-2xl p-3.5 bg-gradient-to-br from-[#075985] via-[#0369a1] to-[#0c4a6e] border-2 border-sky-300/80 shadow-2xl relative overflow-hidden flex flex-col justify-between text-white select-none">
        <!-- Magnetic Stripe Bar / Smart Header -->
        <div>
          <div class="h-5 w-full bg-sky-950/90 border-y border-sky-400/40 -mx-3.5 mb-2 flex items-center px-3.5">
            <span class="text-[7.5px] font-mono tracking-widest text-sky-200/70">ELECTRONIC IDENTIFICATION SMART CARD</span>
          </div>

          <div class="text-[7.5px] text-sky-50 space-y-1 mt-1">
            <div class="text-center">
              <div class="font-black text-amber-300 uppercase tracking-wider text-[9px]">IKRAR SISWA</div>
              <div class="font-bold text-white text-[8px]">Kami Siswa/siswi <span id="card-back-school-intro">SMA Islam Miftahul Arifin</span></div>
            </div>
            <ol class="list-decimal pl-3.5 space-y-0.5 text-[6.8px] text-sky-50 leading-snug">
              <li>Beriman dan bertaqwa kepada Tuhan yang Maha Esa</li>
              <li>Setia Kepada Pancasila dan Undang-undang Dasar 1945</li>
              <li>Berbudi pekerti luhur, senantiasa dan menjunjung tinggi Nama baik sekolah</li>
              <li>Hormat dan taat kepada Kepala Sekolah, Orang Tua, Guru, Sesama teman dan sesama manusia</li>
              <li>Mentaati tata tertib sekolah yang berlaku di <span id="card-back-school-point5">SMA Islam Miftahul Arifin</span></li>
              <li>Rajin Belajar dan senantiasa mengembangkan wawasan keilmuan Serta memiliki kepedulian terhadap lingkungan</li>
            </ol>
          </div>
        </div>

        <!-- QR Code Mini -->
        <div class="flex items-center justify-between border-t border-sky-200/30 pt-2 text-[8px] relative z-10">
          <div class="flex items-center space-x-2">
            <img id="card-back-qr" crossorigin="anonymous" src="" alt="QR" class="w-11 h-11 bg-white p-0.5 rounded shadow">
            <div>
              <div class="text-[7px] text-sky-100">Scan Cadangan Gerbang</div>
              <div class="font-mono text-amber-300 text-[8px] font-bold" id="card-back-nis">NIS</div>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>

<!-- ================= TEMPLAT PRINT CETAK SEMUA KARTU (MEDIA PRINT HIDDEN IN SCREEN) ================= -->
<div id="print-all-cards-container" class="hidden print:block text-black bg-white">
  <div class="grid grid-cols-2 gap-4 p-4">
    <?php foreach ($santriList as $s): ?>
      <?php
        $avatarDefault = ($s['gender'] ?? 'Putra') === 'Putri' ? 'images/avatar-santri-putri.svg' : 'images/avatar-santri-putra.svg';
        $avatarUrl = !empty($s['foto']) ? ('../' . $s['foto']) : ('../' . $avatarDefault);
        $qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode($s['nis']);
      ?>
      <?php
        $isSmaCard = stripos($s['sekolah_formal'] ?? '', 'SMA') !== false;
        $cardUnitLogo = $isSmaCard ? '../uploads/site/logo_sma_mifa.png' : '../uploads/site/logo_smp_mifa.png';
        $cardUnitName = $isSmaCard ? 'SMAS MIFTAHUL ARIFIN' : 'SMP MIFTAHUL ARIFIN';
      ?>
      <div class="border-2 border-sky-300/90 rounded-2xl p-4 bg-[#0369a1] text-white flex flex-col justify-between min-h-[220px] break-inside-avoid shadow relative overflow-hidden">
        <img src="../uploads/site/bg_kartu_mifa.jpg" alt="" class="absolute inset-0 w-full h-full object-cover opacity-30 pointer-events-none">
        <div class="absolute inset-0 bg-gradient-to-br from-[#0284c7]/85 via-[#0ea5e9]/75 to-[#0c4a6e]/90 pointer-events-none"></div>
        <div class="flex items-center justify-between border-b border-sky-200/30 pb-1.5 mb-1.5 relative z-10">
          <div class="flex items-center space-x-2">
            <img src="<?php echo htmlspecialchars($cardUnitLogo); ?>" alt="Logo" class="w-8 h-8 object-contain">
            <div>
              <div class="text-[7px] font-bold text-amber-300 uppercase">KARTU SISWA DIGITAL</div>
              <div class="text-[10px] font-black text-white"><?php echo htmlspecialchars($cardUnitName); ?></div>
            </div>
          </div>
          <i class="fas fa-wifi rotate-90 text-amber-300 text-xs"></i>
        </div>

        <div class="flex items-start space-x-3 my-1.5 relative z-10">
          <?php if (!empty($s['foto']) && file_exists(__DIR__ . '/../../' . ltrim($s['foto'], '/'))): ?>
            <img src="../<?php echo htmlspecialchars(ltrim($s['foto'], '/')); ?>" alt="Foto" class="w-14 h-16 rounded-lg object-cover bg-black border border-amber-400/60 shrink-0">
          <?php else: ?>
            <div class="w-14 h-16 rounded-lg bg-gradient-to-br from-emerald-900 to-teal-950 border border-amber-400/60 flex items-center justify-center font-black text-amber-300 text-sm shrink-0">
              <?php echo htmlspecialchars(get_santri_initials($s['nama'])); ?>
            </div>
          <?php endif; ?>
          <div class="text-[8px] leading-tight flex-1 min-w-0 space-y-1">
            <div class="flex items-baseline">
              <span class="w-11 shrink-0 text-sky-100/90 font-semibold">Nama</span>
              <span class="mr-1 text-sky-100/90">:</span>
              <span class="font-black text-white text-[10px] truncate uppercase"><?php echo htmlspecialchars($s['nama']); ?></span>
            </div>
            <div class="flex items-baseline">
              <span class="w-11 shrink-0 text-sky-100/90 font-semibold">NIS/NISN</span>
              <span class="mr-1 text-sky-100/90">:</span>
              <span class="text-amber-300 font-mono font-bold"><?php echo htmlspecialchars($s['nis']); ?></span>
            </div>
            <div class="flex items-baseline">
              <span class="w-11 shrink-0 text-sky-100/90 font-semibold">TTL</span>
              <span class="mr-1 text-sky-100/90">:</span>
              <span class="text-white truncate"><?php echo htmlspecialchars(!empty($s['tempat_lahir']) || !empty($s['tanggal_lahir']) ? trim(($s['tempat_lahir'] ?? '') . (!empty($s['tempat_lahir']) && !empty($s['tanggal_lahir']) ? ', ' : '') . (!empty($s['tanggal_lahir']) ? format_indo_date($s['tanggal_lahir']) : '')) : '-'); ?></span>
            </div>
            <div class="flex items-start">
              <span class="w-11 shrink-0 text-sky-100/90 font-semibold">Alamat</span>
              <span class="mr-1 text-sky-100/90">:</span>
              <span class="text-white/95 line-clamp-2 leading-tight"><?php echo htmlspecialchars($s['alamat'] ?? '-'); ?></span>
            </div>
          </div>
        </div>

        <div class="border-t border-sky-200/30 pt-1 flex items-end justify-between text-[7.5px] relative z-10">
          <span class="font-mono text-amber-300 font-bold pb-0.5">RFID: <?php echo htmlspecialchars($s['uid_rfid'] ?: 'BELUM TERDAFTAR'); ?></span>
          <div class="text-right text-[6px] leading-tight relative">
            <div class="text-sky-100">Bantaran, Probolinggo</div>
            <div class="font-bold text-white"><?php echo $isSmaCard ? 'Kepala Sekolah SMA' : 'Kepala Sekolah SMP'; ?></div>
            <div class="h-5 flex items-center justify-end">
              <?php
                $ttdMassFile = ($isSmaCard || !file_exists(__DIR__ . '/../../uploads/site/ttd_kepsek_smp.png'))
                  ? '../uploads/site/ttd_kepsek_sma.png'
                  : ('../uploads/site/ttd_kepsek_smp.png?v=' . @filemtime(__DIR__ . '/../../uploads/site/ttd_kepsek_smp.png'));
              ?>
              <img src="<?php echo htmlspecialchars($ttdMassFile); ?>" alt="TTD" class="h-8 w-auto object-contain drop-shadow-[0_0_2px_rgba(255,255,255,0.85)] pointer-events-none">
            </div>
            <div class="font-bold text-amber-300 underline relative z-10"><?php echo htmlspecialchars($isSmaCard ? $kepsekSma : $kepsekSmp); ?></div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- ================= JAVASCRIPT REAL-TIME AUTO-DETECT & LOGIC ================= -->
<script>
  let autoDetectInterval = null;
  let lastSeenUnregisteredUid = "<?php echo addslashes($lastUnregistered['uid'] ?? ''); ?>";
  let isAutoDetectActive = true;

  // Toggle Auto-Detect
  function toggleAutoDetect(isActive) {
    isAutoDetectActive = isActive;
    const label = document.getElementById('auto-detect-label');
    if (isActive) {
      if (label) label.innerText = 'Polling otomatis aktif (1 detik)';
      startAutoDetectPolling();
    } else {
      if (label) label.innerText = 'Polling otomatis dinonaktifkan';
      stopAutoDetectPolling();
    }
  }

  function startAutoDetectPolling() {
    stopAutoDetectPolling();
    autoDetectInterval = setInterval(() => {
      if (!isAutoDetectActive) return;
      fetchLastUnregisteredUid(false);
    }, 1200);
  }

  function stopAutoDetectPolling() {
    if (autoDetectInterval) {
      clearInterval(autoDetectInterval);
      autoDetectInterval = null;
    }
  }

  // Fetch UID terakhir yang belum terdaftar dari alat ESP32
  function fetchLastUnregisteredUid(manualClick = false) {
    const btnIcon = document.getElementById('icon-btn-ambil');
    if (manualClick && btnIcon) {
      btnIcon.classList.add('fa-spin');
    }

    const apiUrl = window.location.pathname.includes('/admin') 
      ? '../api_rfid.php?action=get_last_unregistered' 
      : 'api_rfid.php?action=get_last_unregistered';

    fetch(apiUrl)
      .then(res => res.json())
      .then(res => {
        if (res && res.success && res.data && res.data.uid) {
          const detectedUid = res.data.uid.toUpperCase();
          const detectedTime = res.data.time || 'Baru saja';

          // Update live stat box
          const liveStatUid = document.getElementById('live-stat-uid');
          const liveStatTime = document.getElementById('live-stat-time');
          if (liveStatUid) liveStatUid.innerText = detectedUid;
          if (liveStatTime) liveStatTime.innerText = detectedTime;

          const inputField = document.getElementById('input-uid-rfid');
          // Jika ada UID baru atau tombol manual diklik atau input masih kosong
          if (manualClick || detectedUid !== lastSeenUnregisteredUid || (inputField && !inputField.value.trim())) {
            lastSeenUnregisteredUid = detectedUid;

            // Isi langsung ke form input jika kosong atau pengguna sedang di form
            if (inputField && (!inputField.value.trim() || manualClick || detectedUid !== lastSeenUnregisteredUid)) {
              inputField.value = detectedUid;
              inputField.classList.add('ring-2', 'ring-emerald-400');
              setTimeout(() => inputField.classList.remove('ring-2', 'ring-emerald-400'), 1500);

              const autoBadge = document.getElementById('badge-auto-fill');
              if (autoBadge) {
                autoBadge.classList.remove('hidden');
                setTimeout(() => autoBadge.classList.add('hidden'), 3000);
              }
            }

            // Tampilkan banner notifikasi live detection
            const boxDetection = document.getElementById('box-live-detection');
            const detectedVal = document.getElementById('detected-uid-val');
            const detectedTimeEl = document.getElementById('detected-uid-time');
            if (boxDetection && detectedVal) {
              detectedVal.innerText = detectedUid;
              if (detectedTimeEl) detectedTimeEl.innerText = 'Tap kartu terbaca pada: ' + detectedTime;
              boxDetection.classList.remove('hidden');
            }
          }
        } else if (manualClick) {
          alert('Belum ada tap kartu RFID baru yang terdeteksi dari ESP32. Silakan tempelkan kartu pada sensor RC522 terlebih dahulu.');
        }
      })
      .catch(err => {
        if (manualClick) {
          console.error('Gagal mengambil UID RFID:', err);
        }
      })
      .finally(() => {
        if (manualClick && btnIcon) {
          setTimeout(() => btnIcon.classList.remove('fa-spin'), 600);
        }
      });
  }

  function useDetectedUid() {
    const detectedVal = document.getElementById('detected-uid-val');
    if (detectedVal) {
      const uid = detectedVal.innerText.trim();
      const input = document.getElementById('input-uid-rfid');
      if (input && uid && uid !== '-') {
        input.value = uid;
        input.focus();
      }
    }
    const box = document.getElementById('box-live-detection');
    if (box) box.classList.add('hidden');
  }

  function onSantriSelected(sel) {
    const opt = sel.options[sel.selectedIndex];
    const preview = document.getElementById('selected-santri-preview');
    if (!opt || !preview) return;

    const nama = opt.getAttribute('data-nama') || '-';
    const kelas = opt.getAttribute('data-kelas') || '-';
    const asrama = opt.getAttribute('data-asrama') || '-';
    const currentRfid = opt.getAttribute('data-current-rfid') || '';

    document.getElementById('preview-nama').innerText = nama;
    document.getElementById('preview-info').innerText = `${kelas} • ${asrama}`;

    const rfidBadge = document.getElementById('preview-rfid-status');
    if (currentRfid) {
      rfidBadge.className = 'px-2 py-0.5 rounded text-[10px] font-mono font-black bg-emerald-500/20 text-emerald-300 border border-emerald-500/40';
      rfidBadge.innerText = '✓ RFID: ' + currentRfid;
      // Pre-fill input if empty
      const input = document.getElementById('input-uid-rfid');
      if (input && !input.value) {
        input.value = currentRfid;
      }
    } else {
      rfidBadge.className = 'px-2 py-0.5 rounded text-[10px] font-mono font-black bg-amber-500/20 text-amber-300 border border-amber-500/40';
      rfidBadge.innerText = '✕ Belum Terdaftar';
    }

    preview.classList.remove('hidden');
  }

  function clearFormRegister() {
    const form = document.getElementById('form-register-rfid');
    if (form) form.reset();
    const preview = document.getElementById('selected-santri-preview');
    if (preview) preview.classList.add('hidden');
  }

  // Client Date & Initial Helper
  function formatIndoDateClient(dateStr) {
    if (!dateStr || dateStr === '0000-00-00') return '-';
    const parts = dateStr.split('-');
    if (parts.length !== 3) return dateStr;
    const bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const day = parseInt(parts[2], 10);
    const mIdx = parseInt(parts[1], 10);
    const year = parts[0];
    return day + ' ' + (bulan[mIdx] || parts[1]) + ' ' + year;
  }

  function getInitialsClient(name) {
    if (!name) return 'SN';
    const clean = name.trim().replace(/[^a-zA-Z0-9\s]/g, '');
    const words = clean.split(/\s+/);
    if (words.length === 1) return words[0].substring(0, 2).toUpperCase();
    return (words[0][0] + words[1][0]).toUpperCase();
  }

  // Live Preview Foto yang Baru Dipilih di Modal Edit
  function previewEditPhoto(input) {
    const previewImg = document.getElementById('modal-edit-img-preview');
    const previewInitials = document.getElementById('modal-edit-initials-preview');
    const labelFile = document.getElementById('modal-edit-file-name');

    if (input.files && input.files[0]) {
      const file = input.files[0];
      if (file.size > 2 * 1024 * 1024) {
        alert('Ukuran file foto melebihi batas maksimal 2MB!');
        input.value = '';
        if (labelFile) labelFile.innerText = 'Belum ada file baru dipilih';
        return;
      }

      const reader = new FileReader();
      reader.onload = function(e) {
        previewImg.src = e.target.result;
        previewImg.classList.remove('hidden');
        previewInitials.classList.add('hidden');
      };
      reader.readAsDataURL(file);

      if (labelFile) {
        labelFile.innerText = file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
      }
    }
  }

  // Modal Edit Identitas Permanen, Foto & UID RFID
  function openModalEditRfid(santri) {
    if (!santri) return;

    document.getElementById('modal-edit-nis').value = santri.nis || '';
    document.getElementById('modal-edit-nis-display').value = santri.nis || '';
    document.getElementById('modal-edit-nama').value = santri.nama || '';
    document.getElementById('modal-edit-tempat-lahir').value = santri.tempat_lahir || '';
    document.getElementById('modal-edit-tanggal-lahir').value = santri.tanggal_lahir || '';
    document.getElementById('modal-edit-alamat').value = santri.alamat || '';
    document.getElementById('modal-edit-uid').value = santri.uid_rfid || '';

    // Reset input file
    const fileInput = document.getElementById('modal-edit-foto-file');
    if (fileInput) fileInput.value = '';
    const labelFile = document.getElementById('modal-edit-file-name');
    if (labelFile) labelFile.innerText = 'Belum ada file baru dipilih';

    // Preview Foto / Inisial
    const imgPreview = document.getElementById('modal-edit-img-preview');
    const initialsPreview = document.getElementById('modal-edit-initials-preview');
    if (santri.foto) {
      imgPreview.src = '../' + santri.foto.replace(/^\/+/, '');
      imgPreview.classList.remove('hidden');
      initialsPreview.classList.add('hidden');
    } else {
      imgPreview.classList.add('hidden');
      initialsPreview.innerText = getInitialsClient(santri.nama);
      initialsPreview.classList.remove('hidden');
    }

    document.getElementById('modal-edit-rfid').classList.remove('hidden');
  }

  function closeModalEditRfid() {
    document.getElementById('modal-edit-rfid').classList.add('hidden');
  }

  function modalFetchLastUid() {
    const icon = document.getElementById('modal-edit-fetch-icon');
    if (icon) icon.classList.add('fa-spin');

    const apiUrl = window.location.pathname.includes('/admin') 
      ? '../api_rfid.php?action=get_last_unregistered' 
      : 'api_rfid.php?action=get_last_unregistered';

    fetch(apiUrl)
      .then(res => res.json())
      .then(res => {
        if (res && res.success && res.data && res.data.uid) {
          const uidInput = document.getElementById('modal-edit-uid');
          uidInput.value = res.data.uid.toUpperCase();
          uidInput.focus();
        } else {
          alert('Belum ada kartu baru yang di-tap pada alat ESP32.');
        }
      })
      .catch(err => {
        alert('Gagal mengambil UID dari alat ESP32: ' + err.message);
      })
      .finally(() => {
        if (icon) icon.classList.remove('fa-spin');
      });
  }

  // Modal Confirm Reset UID
  function confirmResetRfid(nis, nama, uid) {
    document.getElementById('reset-nis-val').value = nis;
    document.getElementById('reset-nama-display').innerText = nama;
    document.getElementById('reset-uid-display').innerText = uid || '-';
    document.getElementById('modal-confirm-reset-rfid').classList.remove('hidden');
  }

  // Preview & Cetak Kartu RFID Tunggal (Format Permanen Seumur Hidup)
  function previewSingleRfidCard(santri) {
    if (!santri) return;
    const qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=" + encodeURIComponent(santri.nis || '');

    const fotoEl = document.getElementById('card-front-foto');
    const initialsEl = document.getElementById('card-front-initials');

    if (santri.foto) {
      fotoEl.src = '../' + santri.foto.replace(/^\/+/, '');
      fotoEl.classList.remove('hidden');
      initialsEl.classList.add('hidden');
    } else {
      fotoEl.classList.add('hidden');
      initialsEl.innerText = getInitialsClient(santri.nama);
      initialsEl.classList.remove('hidden');
    }

    document.getElementById('card-front-nama').innerText = santri.nama || 'Nama Santri';
    document.getElementById('card-front-nis').innerText = santri.nis || '-';

    // Format TTL Indo
    let ttlText = '-';
    if (santri.tempat_lahir && santri.tanggal_lahir) {
      ttlText = santri.tempat_lahir + ', ' + formatIndoDateClient(santri.tanggal_lahir);
    } else if (santri.tempat_lahir) {
      ttlText = santri.tempat_lahir;
    } else if (santri.tanggal_lahir) {
      ttlText = formatIndoDateClient(santri.tanggal_lahir);
    }
    document.getElementById('card-front-ttl').innerText = ttlText;

    // Alamat
    document.getElementById('card-front-alamat').innerText = santri.alamat || '-';

    // UID
    document.getElementById('card-front-uid').innerText = 'RFID: ' + (santri.uid_rfid || 'BELUM TERDAFTAR');

    // Sisi Belakang & Logo Unit (SMP / SMA) sesuai jenjang santri
    document.getElementById('card-back-qr').src = qrUrl;
    document.getElementById('card-back-nis').innerText = santri.nis || '-';
    const jenjangFormal = (santri.sekolah_formal || '').toUpperCase();
    const kepsekSmpName = <?php echo json_encode($kepsekSmp); ?>;
    const kepsekSmaName = <?php echo json_encode($kepsekSma); ?>;
    const jabEl = document.getElementById('card-back-jabatan');
    const kepsekEl = document.getElementById('card-back-kepsek');
    const frontLogoEl = document.getElementById('card-front-logo');
    const frontSchoolEl = document.getElementById('card-front-school-name');
    const frontTtdEl = document.getElementById('card-front-ttd');
    const ttdSmpSrc = <?php echo json_encode(file_exists(__DIR__ . '/../../uploads/site/ttd_kepsek_smp.png') ? ('../uploads/site/ttd_kepsek_smp.png?v=' . @filemtime(__DIR__ . '/../../uploads/site/ttd_kepsek_smp.png')) : '../uploads/site/ttd_kepsek_sma.png'); ?>;
    const ttdSmaSrc = '../uploads/site/ttd_kepsek_sma.png';
    const backIntroEl = document.getElementById('card-back-school-intro');
    const backPoint5El = document.getElementById('card-back-school-point5');
    if (jenjangFormal.includes('SMA')) {
      if (jabEl) jabEl.innerText = 'Kepala Sekolah SMA';
      if (kepsekEl) kepsekEl.innerText = kepsekSmaName;
      if (frontLogoEl) frontLogoEl.src = '../uploads/site/logo_sma_mifa.png';
      if (frontSchoolEl) frontSchoolEl.innerText = 'SMAS MIFTAHUL ARIFIN';
      if (frontTtdEl) {
        frontTtdEl.src = ttdSmaSrc;
        frontTtdEl.classList.remove('hidden');
      }
      if (backIntroEl) backIntroEl.innerText = 'SMA Islam Miftahul Arifin';
      if (backPoint5El) backPoint5El.innerText = 'SMA Islam Miftahul Arifin';
    } else {
      if (jabEl) jabEl.innerText = 'Kepala Sekolah SMP';
      if (kepsekEl) kepsekEl.innerText = kepsekSmpName;
      if (frontLogoEl) frontLogoEl.src = '../uploads/site/logo_smp_mifa.png';
      if (frontSchoolEl) frontSchoolEl.innerText = 'SMP MIFTAHUL ARIFIN';
      if (frontTtdEl) {
        frontTtdEl.src = ttdSmpSrc;
        frontTtdEl.classList.remove('hidden');
      }
      if (backIntroEl) backIntroEl.innerText = 'SMP Miftahul Arifin';
      if (backPoint5El) backPoint5El.innerText = 'SMP Miftahul Arifin';
    }

    document.getElementById('modal-preview-card').classList.remove('hidden');
  }

  function closePreviewCardModal() {
    document.getElementById('modal-preview-card').classList.add('hidden');
  }

  function downloadRfidCardPdf() {
    const element = document.getElementById('rfid-card-printable-area');
    if (!element) return;

    if (typeof html2pdf === 'undefined') {
      alert('Library PDF sedang dimuat atau koneksi internet tidak tersedia. Gunakan tombol "Cetak Sekarang" lalu pilih "Save as PDF".');
      return;
    }

    const btn = document.getElementById('btn-download-pdf-card');
    const icon = document.getElementById('icon-download-pdf');
    const txt = document.getElementById('text-download-pdf');
    if (btn) btn.disabled = true;
    if (icon) icon.className = 'fas fa-spinner fa-spin';
    if (txt) txt.innerText = 'Membuat PDF...';

    // Clone ke container bersih (lepas dari modal fixed agar html2canvas tidak blank putih)
    const cloneWrapper = document.createElement('div');
    cloneWrapper.style.width = '780px';
    cloneWrapper.style.padding = '20px';
    cloneWrapper.style.backgroundColor = '#ffffff';
    cloneWrapper.style.display = 'flex';
    cloneWrapper.style.flexDirection = 'row';
    cloneWrapper.style.justifyContent = 'center';
    cloneWrapper.style.alignItems = 'stretch';
    cloneWrapper.style.gap = '24px';

    const clonedCards = element.cloneNode(true);
    clonedCards.removeAttribute('id');
    clonedCards.className = 'flex flex-row items-stretch justify-center gap-6 w-full';
    Array.from(clonedCards.children).forEach(card => {
      card.style.width = '355px';
      card.style.minHeight = '228px';
      card.style.flexShrink = '0';
    });
    cloneWrapper.appendChild(clonedCards);

    const namaSantri = (document.getElementById('card-front-nama')?.innerText || 'Santri').trim().replace(/[^a-zA-Z0-9_-]/g, '_');
    const opt = {
      margin:       [10, 10, 10, 10],
      filename:     'Kartu_RFID_' + namaSantri + '.pdf',
      image:        { type: 'jpeg', quality: 0.98 },
      html2canvas:  { scale: 3, useCORS: true, allowTaint: false, backgroundColor: '#ffffff', scrollX: 0, scrollY: 0 },
      jsPDF:        { unit: 'mm', format: 'a4', orientation: 'landscape' }
    };

    html2pdf().set(opt).from(cloneWrapper).save().then(() => {
      if (btn) btn.disabled = false;
      if (icon) icon.className = 'fas fa-file-pdf';
      if (txt) txt.innerText = 'Download PDF';
    }).catch(err => {
      console.error('PDF error:', err);
      alert('Gagal membuat PDF otomatis. Silakan gunakan tombol "Cetak Sekarang" -> Save as PDF.');
      if (btn) btn.disabled = false;
      if (icon) icon.className = 'fas fa-file-pdf';
      if (txt) txt.innerText = 'Download PDF';
    });
  }

  function printRfidCardPreview() {
    const cardContent = document.getElementById('rfid-card-printable-area');
    if (!cardContent) return;

    const printWin = window.open('', '_blank', 'width=780,height=560');
    printWin.document.open();
    printWin.document.write(`
      <!DOCTYPE html>
      <html>
      <head>
        <title>Cetak Kartu Tanda Santri RFID</title>
        <script src="https://cdn.tailwindcss.com"><\/script>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <style>
          @page { size: auto; margin: 8mm; }
          body { -webkit-print-color-adjust: exact; print-color-adjust: exact; background: white; padding: 15px; font-family: sans-serif; }
          .card-wrapper { display: flex; flex-wrap: wrap; gap: 20px; justify-content: center; align-items: center; }
        </style>
      </head>
      <body>
        <div class="card-wrapper">
          ${cardContent.innerHTML}
        </div>
        <script>
          window.onload = function() {
            setTimeout(function() {
              window.print();
              window.close();
            }, 500);
          };
        <\/script>
      </body>
      </html>
    `);
    printWin.document.close();
  }

  function openPrintAllRfidCards() {
    window.print();
  }

  // Mulai auto-detect saat halaman dimuat
  document.addEventListener('DOMContentLoaded', () => {
    startAutoDetectPolling();
  });
</script>
