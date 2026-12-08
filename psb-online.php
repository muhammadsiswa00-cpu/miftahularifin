<?php
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
require_once __DIR__ . '/includes/data_helper.php';

$content = get_site_content();
$identitas = $content['identitas'] ?? [];

$success_reg = null;
$error_msg = null;
$search_result = null;

// Handle Form Submission
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'register') {
        $nama = trim($_POST['nama'] ?? '');
        $wa_wali = trim($_POST['wa_wali'] ?? '');
        $programs = $_POST['program'] ?? [];

        if (empty($nama) || empty($wa_wali)) {
            $error_msg = "Nama lengkap dan nomor WhatsApp wali santri wajib diisi!";
        } elseif (empty($programs)) {
            $error_msg = "Silakan pilih minimal satu program / unit pendidikan (Pondok, Madin, SMP, atau SMA)!";
        } else {
            // Handle file uploads
            $uploadDir = __DIR__ . '/uploads/psb/';
            if (!is_dir($uploadDir)) @mkdir($uploadDir, 0777, true);

            $uploadedFiles = [];
            $allowed = ['jpg', 'jpeg', 'png', 'pdf', 'webp'];

            foreach (['berkas_kk', 'berkas_akta', 'berkas_ijazah'] as $fileKey) {
                if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($_FILES[$fileKey]['name'], PATHINFO_EXTENSION));
                    if (in_array($ext, $allowed)) {
                        $newFileName = $fileKey . '_' . time() . '_' . rand(100, 999) . '.' . $ext;
                        if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $uploadDir . $newFileName)) {
                            $uploadedFiles[$fileKey] = 'uploads/psb/' . $newFileName;
                        }
                    }
                }
            }

            $entry = add_psb_entry($_POST, $uploadedFiles);
            $success_reg = $entry;

            // Optional: Send WA notification confirmation if gateway active
            $waTemplate = "Assalamu'alaikum Wr. Wb. Bpk/Ibu Wali dari ananda *{$entry['nama']}*.\n\nAlhamdulillah, pendaftaran santri baru Pondok Pesantren Miftahul Arifin telah kami terima.\n\n*No. Pendaftaran:* {$entry['no_daftar']}\n*Program Pilihan:* " . implode(', ', (array)$entry['programs']) . "\n*Status:* Menunggu Validasi Panitia PSB\n\nSimpan No. Pendaftaran ini untuk memantau status kelulusan di website resmi. Terima kasih.";
            @send_wa_message($entry['wa_wali'], $waTemplate);
        }
    } elseif ($action === 'check_status') {
        $keyword = trim($_POST['keyword'] ?? '');
        if (!empty($keyword)) {
            $allPsb = get_all_psb();
            foreach ($allPsb as $p) {
                if (strcasecmp($p['no_daftar'], $keyword) === 0 || ($p['nik'] ?? '') === $keyword || strcasecmp($p['nama'], $keyword) === 0) {
                    $search_result = $p;
                    break;
                }
            }
            if (!$search_result) {
                $error_msg = "Data pendaftar dengan nomor atau kata kunci '$keyword' tidak ditemukan!";
            }
        } else {
            $error_msg = "Masukkan Nomor Pendaftaran atau NIK untuk memeriksa status.";
        }
    }
}

// Pre-fill search if from query param
if (isset($_GET['no_daftar'])) {
    $q = trim($_GET['no_daftar']);
    foreach (get_all_psb() as $p) {
        if ($p['no_daftar'] === $q) {
            $search_result = $p;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PSB Online - Pondok Pesantren Miftahul Arifin</title>
  <link rel="icon" type="image/png" href="images/logo.png">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="css/custom.css">
  <style>
    @media print {
      body * { visibility: hidden; }
      #printable-receipt, #printable-receipt * { visibility: visible; }
      #printable-receipt { position: absolute; left: 0; top: 0; width: 100%; }
      .no-print { display: none !important; }
    }
  </style>
</head>
<body class="bg-slate-950 text-slate-100 dark:bg-[#061813] antialiased min-h-screen selection:bg-emerald-600 selection:text-white">

  <!-- Header -->
  <header class="sticky top-0 z-40 bg-[#051f18]/90 backdrop-blur-md border-b border-emerald-900/50 no-print">
    <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between">
      <a href="index.php" class="flex items-center space-x-3 group">
        <img src="images/logo.png" alt="Logo" class="w-11 h-11 object-contain filter drop-shadow">
        <div>
          <span class="text-xs font-bold text-amber-400 block tracking-widest uppercase">Penerimaan Santri Baru</span>
          <span class="text-base font-black text-white group-hover:text-emerald-400 transition">PP MIFTAHUL ARIFIN</span>
        </div>
      </a>
      <div class="flex items-center space-x-2">
        <button onclick="switchTab('check')" class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-emerald-900/60 hover:bg-emerald-800 text-emerald-300 border border-emerald-700/40 transition">
          <i class="fas fa-search mr-1"></i> Cek Status
        </button>
        <a href="index.php" class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#031510] hover:bg-emerald-900/40 text-slate-300 hover:text-white border border-emerald-800/50 transition">
          <i class="fas fa-arrow-left mr-1"></i> Beranda
        </a>
      </div>
    </div>
  </header>

  <main class="max-w-5xl mx-auto px-4 py-8">
    
    <!-- Hero Banner -->
    <div class="relative rounded-3xl p-6 sm:p-8 bg-gradient-to-r from-[#042f24] via-[#064e3b] to-[#042f24] border border-emerald-500/30 shadow-2xl mb-8 overflow-hidden no-print">
      <div class="absolute -top-12 -right-12 w-48 h-48 bg-amber-400/10 rounded-full blur-3xl pointer-events-none"></div>
      <div class="relative z-10 max-w-2xl">
        <span class="px-3 py-1 rounded-full bg-amber-400/20 text-amber-300 text-xs font-bold uppercase tracking-wider border border-amber-400/30 inline-block mb-3">
          Tahun Ajaran <?php echo date('Y') . '/' . (date('Y') + 1); ?>
        </span>
        <h1 class="text-2xl sm:text-3xl font-black text-white leading-tight">
          Pendaftaran Santri Baru (PSB) Online Terpadu
        </h1>
        <p class="text-xs sm:text-sm text-slate-200 mt-2 leading-relaxed">
          Pondok Pesantren Miftahul Arifin Patokan Bantaran menerima santri baru untuk jenjang Pondok/Asrama (Mukim), Madrasah Diniyah Takmiliyah, SMP Miftahul Arifin, dan SMA Terpadu.
        </p>
      </div>

      <!-- Tab Buttons -->
      <div class="mt-6 flex flex-wrap gap-2 pt-4 border-t border-emerald-700/40">
        <button onclick="switchTab('form')" id="tab-btn-form" class="px-4 py-2 rounded-xl text-xs font-bold bg-amber-400 text-slate-950 shadow-md transition flex items-center space-x-2">
          <i class="fas fa-user-plus"></i>
          <span>Formulir Pendaftaran Baru</span>
        </button>
        <button onclick="switchTab('check')" id="tab-btn-check" class="px-4 py-2 rounded-xl text-xs font-bold bg-emerald-900/60 text-slate-300 hover:text-white border border-emerald-700/50 transition flex items-center space-x-2">
          <i class="fas fa-search"></i>
          <span>Cek Status & Cetak Bukti</span>
        </button>
      </div>
    </div>

    <!-- Alert Success Registration -->
    <?php if ($success_reg): ?>
      <div id="printable-receipt" class="mb-8 p-6 sm:p-8 rounded-3xl bg-white text-slate-900 shadow-2xl border-2 border-emerald-500">
        <div class="text-center pb-5 border-b-2 border-slate-200">
          <img src="images/logo.png" alt="Logo" class="w-16 h-16 mx-auto object-contain mb-2">
          <h2 class="text-xl font-black text-emerald-900 uppercase">Tanda Bukti Pendaftaran Santri Baru</h2>
          <p class="text-xs text-slate-600 font-semibold">Pondok Pesantren Miftahul Arifin Patokan Bantaran Probolinggo</p>
        </div>

        <div class="py-5 grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
          <div>
            <span class="text-slate-500 block">Nomor Pendaftaran:</span>
            <span class="text-base font-black text-emerald-800 font-mono"><?php echo htmlspecialchars($success_reg['no_daftar']); ?></span>
          </div>
          <div>
            <span class="text-slate-500 block">Tanggal Registrasi:</span>
            <span class="font-bold text-slate-800"><?php echo htmlspecialchars($success_reg['tanggal']); ?></span>
          </div>
          <div>
            <span class="text-slate-500 block">Nama Lengkap Santri:</span>
            <span class="text-sm font-bold text-slate-900"><?php echo htmlspecialchars($success_reg['nama']); ?></span>
          </div>
          <div>
            <span class="text-slate-500 block">Jenis Kelamin / Asal Sekolah:</span>
            <span class="font-semibold text-slate-800"><?php echo htmlspecialchars($success_reg['gender']); ?> • <?php echo htmlspecialchars($success_reg['asal_sekolah']); ?></span>
          </div>
          <div>
            <span class="text-slate-500 block">Program Pilihan:</span>
            <div class="flex flex-wrap gap-1 mt-1">
              <?php foreach ((array)$success_reg['programs'] as $prog): ?>
                <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px]"><?php echo htmlspecialchars($prog); ?></span>
              <?php endforeach; ?>
            </div>
          </div>
          <div>
            <span class="text-slate-500 block">Nama Wali & WhatsApp:</span>
            <span class="font-bold text-slate-800"><?php echo htmlspecialchars($success_reg['nama_wali']); ?> (<?php echo htmlspecialchars($success_reg['wa_wali']); ?>)</span>
          </div>
          <div class="sm:col-span-2 p-3 bg-amber-50 rounded-xl border border-amber-200">
            <span class="text-[11px] font-bold text-amber-900 block">Status Saat Ini:</span>
            <span class="text-xs font-extrabold text-amber-800"><?php echo htmlspecialchars($success_reg['status']); ?></span>
            <p class="text-[10px] text-amber-700 mt-0.5">Berkas pendaftaran sedang dalam antrean verifikasi panitia. Pantau terus status kelulusan di website.</p>
          </div>
        </div>

        <div class="pt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3 no-print">
          <button onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs shadow-md flex items-center space-x-2">
            <i class="fas fa-print"></i>
            <span>Cetak Bukti Pendaftaran (PDF / Print)</span>
          </button>
          <a href="psb-online.php" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs">
            Daftar Lagi / Kembali
          </a>
        </div>
      </div>
    <?php endif; ?>

    <!-- Error Alert -->
    <?php if ($error_msg): ?>
      <div class="mb-6 p-4 rounded-2xl bg-rose-500/20 border border-rose-500/40 text-rose-200 text-xs flex items-center space-x-2 shadow-sm no-print">
        <i class="fas fa-exclamation-triangle text-rose-400"></i>
        <span><?php echo htmlspecialchars($error_msg); ?></span>
      </div>
    <?php endif; ?>

    <!-- SECTION 1: FORMULIR PENDAFTARAN -->
    <div id="section-form" class="bg-[#051c16] rounded-3xl p-6 sm:p-8 border border-emerald-500/30 shadow-2xl no-print <?php echo ($search_result || isset($_GET['check'])) ? 'hidden' : ''; ?>">
      <div class="pb-4 mb-6 border-b border-emerald-900/60">
        <h2 class="text-xl font-bold text-white flex items-center space-x-2.5">
          <i class="fas fa-edit text-amber-400"></i>
          <span>Formulir Pendaftaran Santri Baru</span>
        </h2>
        <p class="text-xs text-slate-400 mt-1">Lengkapi data diri calon santri, orang tua/wali, serta unggah berkas persyaratan yang diperlukan.</p>
      </div>

      <form method="POST" action="psb-online.php" enctype="multipart/form-data" class="space-y-6 text-xs">
        <input type="hidden" name="action" value="register">

        <!-- 1. Pilihan Program / Unit (Multi-Choice) -->
        <div class="p-4 rounded-2xl bg-[#031510] border border-emerald-800/60 space-y-3">
          <label class="block font-bold text-amber-300 uppercase tracking-wider text-[11px]">
            1. Pilihan Program & Unit Pendidikan * (Bisa Pilih Kombinasi)
          </label>
          <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
            <label class="p-3 rounded-xl border border-emerald-700/50 bg-emerald-950/40 hover:bg-emerald-900/30 cursor-pointer flex items-center space-x-3 transition">
              <input type="checkbox" name="program[]" value="Pondok/Asrama" checked class="w-4 h-4 text-emerald-600 rounded focus:ring-emerald-500">
              <div>
                <span class="font-bold text-white block">Pondok / Asrama</span>
                <span class="text-[10px] text-slate-400">Santri Mukim (Mondok)</span>
              </div>
            </label>

            <label class="p-3 rounded-xl border border-emerald-700/50 bg-emerald-950/40 hover:bg-emerald-900/30 cursor-pointer flex items-center space-x-3 transition">
              <input type="checkbox" name="program[]" value="Madin" checked class="w-4 h-4 text-emerald-600 rounded focus:ring-emerald-500">
              <div>
                <span class="font-bold text-white block">Madrasah Diniyah</span>
                <span class="text-[10px] text-slate-400">Kitab Kuning & Turats</span>
              </div>
            </label>

            <label class="p-3 rounded-xl border border-cyan-700/50 bg-cyan-950/40 hover:bg-cyan-900/30 cursor-pointer flex items-center space-x-3 transition">
              <input type="checkbox" name="program[]" value="SMP" class="w-4 h-4 text-cyan-600 rounded focus:ring-cyan-500">
              <div>
                <span class="font-bold text-white block">SMP Miftahul Arifin</span>
                <span class="text-[10px] text-slate-400">Formal Kelas 7 - 9</span>
              </div>
            </label>

            <label class="p-3 rounded-xl border border-indigo-700/50 bg-indigo-950/40 hover:bg-indigo-900/30 cursor-pointer flex items-center space-x-3 transition">
              <input type="checkbox" name="program[]" value="SMA" class="w-4 h-4 text-indigo-600 rounded focus:ring-indigo-500">
              <div>
                <span class="font-bold text-white block">SMA Terpadu</span>
                <span class="text-[10px] text-slate-400">Formal Kelas 10 - 12</span>
              </div>
            </label>
          </div>
        </div>

        <!-- 2. Data Calon Santri -->
        <div class="space-y-4">
          <h3 class="font-bold text-emerald-400 uppercase tracking-wider text-[11px]">2. Identitas Calon Santri</h3>
          
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block font-semibold text-slate-300 mb-1">Nama Lengkap Santri *</label>
              <input type="text" name="nama" required placeholder="Sesuai Akta Kelahiran / KK" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-amber-400">
            </div>
            <div>
              <label class="block font-semibold text-slate-300 mb-1">NIK Santri / NISN (Opsional)</label>
              <input type="text" name="nik" placeholder="16 Digit NIK atau NISN" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3.5 py-2.5 text-white font-mono focus:outline-none focus:border-amber-400">
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
              <label class="block font-semibold text-slate-300 mb-1">Jenis Kelamin *</label>
              <select name="gender" required class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3.5 py-2.5 text-white font-bold focus:outline-none focus:border-amber-400">
                <option value="Putra">Putra (Laki-laki)</option>
                <option value="Putri">Putri (Perempuan)</option>
              </select>
            </div>
            <div>
              <label class="block font-semibold text-slate-300 mb-1">Tempat Lahir</label>
              <input type="text" name="tempat_lahir" placeholder="Contoh: Probolinggo" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-amber-400">
            </div>
            <div>
              <label class="block font-semibold text-slate-300 mb-1">Tanggal Lahir</label>
              <input type="date" name="tanggal_lahir" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-amber-400">
            </div>
          </div>

          <div>
            <label class="block font-semibold text-slate-300 mb-1">Asal Sekolah / Madrasah Terakhir *</label>
            <input type="text" name="asal_sekolah" required placeholder="Contoh: SDN Bantaran 1 / MI Miftahul Huda" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-amber-400">
          </div>
        </div>

        <!-- 3. Data Orang Tua / Wali -->
        <div class="space-y-4 pt-4 border-t border-emerald-900/60">
          <h3 class="font-bold text-emerald-400 uppercase tracking-wider text-[11px]">3. Data Orang Tua / Wali Santri</h3>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block font-semibold text-slate-300 mb-1">Nama Lengkap Orang Tua / Wali *</label>
              <input type="text" name="nama_wali" required placeholder="Nama Ayah / Ibu / Wali" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-amber-400">
            </div>
            <div>
              <label class="block font-semibold text-slate-300 mb-1">Nomor WhatsApp Aktif * (Untuk Notifikasi)</label>
              <input type="text" name="wa_wali" required placeholder="Contoh: 081234567890" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3.5 py-2.5 text-white font-mono focus:outline-none focus:border-amber-400">
            </div>
          </div>

          <div>
            <label class="block font-semibold text-slate-300 mb-1">Alamat Domisili Lengkap</label>
            <textarea name="alamat" rows="2" placeholder="Dusun, RT/RW, Desa, Kecamatan, Kabupaten..." class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-amber-400"></textarea>
          </div>
        </div>

        <!-- 4. Upload Berkas Persyaratan -->
        <div class="space-y-4 pt-4 border-t border-emerald-900/60">
          <h3 class="font-bold text-emerald-400 uppercase tracking-wider text-[11px]">4. Unggah Berkas Persyaratan (JPG, PNG, PDF - Opsional/Bisa Menyusul)</h3>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="p-3.5 rounded-xl bg-[#031510] border border-emerald-800/60">
              <label class="block font-semibold text-slate-200 mb-1">Kartu Keluarga (KK)</label>
              <input type="file" name="berkas_kk" accept="image/*,.pdf" class="w-full text-[11px] text-slate-400 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[10px] file:font-bold file:bg-emerald-800 file:text-white">
            </div>

            <div class="p-3.5 rounded-xl bg-[#031510] border border-emerald-800/60">
              <label class="block font-semibold text-slate-200 mb-1">Akta Kelahiran</label>
              <input type="file" name="berkas_akta" accept="image/*,.pdf" class="w-full text-[11px] text-slate-400 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[10px] file:font-bold file:bg-emerald-800 file:text-white">
            </div>

            <div class="p-3.5 rounded-xl bg-[#031510] border border-emerald-800/60">
              <label class="block font-semibold text-slate-200 mb-1">Ijazah / SKL / Rapor</label>
              <input type="file" name="berkas_ijazah" accept="image/*,.pdf" class="w-full text-[11px] text-slate-400 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[10px] file:font-bold file:bg-emerald-800 file:text-white">
            </div>
          </div>
        </div>

        <div class="pt-5 border-t border-emerald-900/60 flex items-center justify-end space-x-3">
          <button type="reset" class="px-5 py-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold transition">
            Reset Form
          </button>
          <button type="submit" class="px-7 py-3 rounded-xl bg-gradient-to-r from-amber-500 via-amber-400 to-yellow-400 hover:from-amber-400 hover:to-yellow-300 text-slate-950 font-black text-sm shadow-xl shadow-amber-500/20 flex items-center space-x-2 transition">
            <i class="fas fa-paper-plane"></i>
            <span>Kirim Pendaftaran & Dapatkan Bukti</span>
          </button>
        </div>
      </form>
    </div>

    <!-- SECTION 2: CEK STATUS PENDAFTARAN -->
    <div id="section-check" class="bg-[#051c16] rounded-3xl p-6 sm:p-8 border border-emerald-500/30 shadow-2xl no-print <?php echo ($search_result || isset($_GET['check'])) ? '' : 'hidden'; ?>">
      <div class="pb-4 mb-6 border-b border-emerald-900/60">
        <h2 class="text-xl font-bold text-white flex items-center space-x-2.5">
          <i class="fas fa-search text-amber-400"></i>
          <span>Cek Status Kelulusan & Verifikasi PSB</span>
        </h2>
        <p class="text-xs text-slate-400 mt-1">Masukkan Nomor Pendaftaran (misal: <code>PSB-2025-001</code>) atau NIK santri.</p>
      </div>

      <form method="POST" action="psb-online.php" class="max-w-xl mx-auto mb-8">
        <input type="hidden" name="action" value="check_status">
        <div class="flex items-center space-x-2">
          <div class="relative flex-1">
            <input type="text" name="keyword" required placeholder="Contoh: PSB-2025-001 atau NIK..." class="w-full bg-[#031510] border border-emerald-700/60 rounded-xl px-4 py-3 text-sm text-white focus:outline-none focus:border-amber-400 pl-11 font-mono">
            <i class="fas fa-barcode absolute left-4 top-3.5 text-slate-400"></i>
          </div>
          <button type="submit" class="px-6 py-3 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-black text-xs sm:text-sm shadow-md transition">
            Periksa
          </button>
        </div>
      </form>

      <!-- Search Result Display -->
      <?php if ($search_result): ?>
        <div class="p-6 rounded-2xl bg-[#031510] border border-emerald-700/50 space-y-4">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-emerald-900/60 gap-2">
            <div>
              <span class="text-xs text-slate-400 block">Nomor Pendaftaran:</span>
              <span class="text-lg font-black text-amber-300 font-mono"><?php echo htmlspecialchars($search_result['no_daftar']); ?></span>
            </div>
            <div>
              <?php
                $st = $search_result['status'] ?? 'Menunggu Validasi';
                $badge = match($st) {
                  'Diterima' => 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40',
                  'Ditolak' => 'bg-rose-500/20 text-rose-300 border-rose-500/40',
                  default => 'bg-amber-500/20 text-amber-300 border-amber-500/40'
                };
              ?>
              <span class="px-3.5 py-1.5 rounded-full text-xs font-black uppercase tracking-wider border <?php echo $badge; ?>">
                Status: <?php echo htmlspecialchars($st); ?>
              </span>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
            <div>
              <span class="text-slate-400 block">Nama Calon Santri:</span>
              <span class="text-sm font-bold text-white"><?php echo htmlspecialchars($search_result['nama']); ?></span>
            </div>
            <div>
              <span class="text-slate-400 block">Asal Sekolah:</span>
              <span class="font-bold text-slate-200"><?php echo htmlspecialchars($search_result['asal_sekolah']); ?></span>
            </div>
            <div>
              <span class="text-slate-400 block">Nama Wali:</span>
              <span class="font-bold text-slate-200"><?php echo htmlspecialchars($search_result['nama_wali'] ?? '-'); ?></span>
            </div>
            <div>
              <span class="text-slate-400 block">Program Pilihan:</span>
              <span class="font-bold text-emerald-400"><?php echo implode(', ', (array)($search_result['programs'] ?? [$search_result['pilihan_formal'] ?? 'SMP'])); ?></span>
            </div>
            <?php if (!empty($search_result['catatan'])): ?>
              <div class="sm:col-span-2 p-3 rounded-xl bg-slate-900/60 border border-slate-700/60">
                <span class="text-[11px] font-bold text-amber-300 block">Catatan Verifikasi Panitia:</span>
                <p class="text-slate-300 mt-0.5"><?php echo htmlspecialchars($search_result['catatan']); ?></p>
              </div>
            <?php endif; ?>
          </div>

          <div class="pt-4 border-t border-emerald-900/60 flex items-center justify-between">
            <button onclick="window.print()" class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs shadow transition flex items-center space-x-1.5">
              <i class="fas fa-print"></i>
              <span>Cetak Bukti Pendaftaran</span>
            </button>
            <a href="psb-online.php" class="text-xs text-slate-400 hover:text-white">Cari yang lain &rarr;</a>
          </div>
        </div>
      <?php endif; ?>
    </div>

  </main>

  <script>
    function switchTab(tab) {
      const formSec = document.getElementById('section-form');
      const checkSec = document.getElementById('section-check');
      const btnForm = document.getElementById('tab-btn-form');
      const btnCheck = document.getElementById('tab-btn-check');

      if (tab === 'form') {
        formSec.classList.remove('hidden');
        checkSec.classList.add('hidden');
        btnForm.className = "px-4 py-2 rounded-xl text-xs font-bold bg-amber-400 text-slate-950 shadow-md transition flex items-center space-x-2";
        btnCheck.className = "px-4 py-2 rounded-xl text-xs font-bold bg-emerald-900/60 text-slate-300 hover:text-white border border-emerald-700/50 transition flex items-center space-x-2";
      } else {
        formSec.classList.add('hidden');
        checkSec.classList.remove('hidden');
        btnCheck.className = "px-4 py-2 rounded-xl text-xs font-bold bg-amber-400 text-slate-950 shadow-md transition flex items-center space-x-2";
        btnForm.className = "px-4 py-2 rounded-xl text-xs font-bold bg-emerald-900/60 text-slate-300 hover:text-white border border-emerald-700/50 transition flex items-center space-x-2";
      }
    }
  </script>

</body>
</html>