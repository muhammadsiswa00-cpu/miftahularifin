<?php
ob_start();
/**
 * Panel SIAKAD Terpadu - Pondok Pesantren Miftahul Arifin
 * Role-Based Access Control (RBAC): Admin, Guru, Guru Piket, Yayasan
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/data_helper.php';

// 1. Session Guard: Pengguna wajib login
if (empty($_SESSION['mifa_admin_logged'])) {
    header('Location: login.php');
    exit;
}

$userRole = $_SESSION['mifa_admin_role'] ?? 'admin';
if ($userRole === 'wali') {
    header('Location: ../portal-wali.php');
    exit;
}
$userName = $_SESSION['mifa_user_nama'] ?? 'Administrator';
$userUsername = $_SESSION['mifa_admin_user'] ?? 'admin';

// 2. Daftar menu yang diizinkan untuk setiap peran (Strict RBAC Whitelist)
$isPiketToday = is_guru_piket_hari_ini($userName, $userUsername);
$piketHariIni = get_jadwal_piket_hari_ini();
$jadwalPiketList = get_all_jadwal_piket();
$guruNotScheduled = false;

$absenCfg = get_absen_guru_config();
$guruId = $_SESSION['guru_id'] ?? ($_SESSION['mifa_user_guru_id'] ?? '');
$guruNama = $_SESSION['guru_nama'] ?? ($_SESSION['mifa_user_nama'] ?? '');
$guruJabatan = $_SESSION['guru_jabatan'] ?? ($_SESSION['mifa_user_jabatan'] ?? '');
if (($userRole === 'guru' || $userRole === 'guru_piket') && empty($guruId)) {
    $matchedGuru = find_guru_by_nama($userName);
    if ($matchedGuru) {
        $guruId = $matchedGuru['id'];
        $guruNama = $matchedGuru['nama'];
        $guruJabatan = $matchedGuru['jabatan'] ?? ($matchedGuru['mapel'] ?? 'Pengajar');
        $_SESSION['guru_id'] = $guruId;
        $_SESSION['guru_nama'] = $guruNama;
        $_SESSION['guru_jabatan'] = $guruJabatan;
    }
}

$roleAllowedMenus = [
    'admin' => [
        'dashboard', 'santri', 'asrama', 'alumni', 'guru', 'absen_guru', 'psb_online', 
        'rfid_santri', 'jadwal', 'absen_kelas', 'jurnal_guru', 
        'jadwal_piket', 'scanner_piket', 'log_piket', 'spp', 'monitoring_presensi', 'web', 
        'pengaturan_web', 'manajemen_akun', 'wa_gateway'
    ],
    'guru' => [
        'dashboard', 'absen_guru', 'jadwal', 'absen_kelas', 'jurnal_guru'
    ],
    'guru_piket' => [
        'scanner_piket', 'log_piket'
    ],
    'yayasan' => [
        'dashboard', 'monitoring_presensi', 'absen_guru', 'absen_kelas', 'jurnal_guru', 
        'santri', 'rfid_santri', 'guru', 'psb_online', 'spp'
    ]
];

// Untuk guru & guru_piket: validasi apakah terjadwal piket hari ini
if ($userRole === 'guru' || $userRole === 'guru_piket') {
    // Pastikan routing scanner & log piket terdaftar
    if (!in_array('scanner_piket', $roleAllowedMenus[$userRole])) {
        $roleAllowedMenus[$userRole][] = 'scanner_piket';
    }
    if (!in_array('log_piket', $roleAllowedMenus[$userRole])) {
        $roleAllowedMenus[$userRole][] = 'log_piket';
    }
    if (!$isPiketToday) {
        if ($userRole === 'guru_piket' || in_array($_GET['menu'] ?? '', ['scanner_piket', 'log_piket'])) {
            $guruNotScheduled = true;
        }
    }
}

$allowedMenus = $roleAllowedMenus[$userRole] ?? ['dashboard'];

// Tangkap menu dari URL
$menu = $_GET['menu'] ?? '';

// 3. Routing Default Sesuai Role jika menu kosong
if (empty($menu)) {
    if ($userRole === 'guru_piket') {
        $menu = 'scanner_piket';
    } elseif ($userRole === 'guru') {
        $menu = 'dashboard';
    } elseif ($userRole === 'yayasan') {
        $menu = 'dashboard';
    } else {
        $menu = 'dashboard';
    }
}

// 4. Proteksi URL / Middleware Guard (Cegah pembobolan role via URL)
if (!in_array($menu, $allowedMenus)) {
    $fallbackMenu = ($userRole === 'guru_piket') ? 'scanner_piket' : 'dashboard';
    header("Location: index.php?menu=" . $fallbackMenu . "&denied=1");
    exit;
}

$success_msg = '';
$error_msg = '';
if (isset($_GET['denied'])) {
    $error_msg = 'Akses Ditolak: Anda tidak memiliki izin untuk mengakses halaman tersebut.';
}

// 5. Muat Data Pokok
$site_data = get_site_content();
$adminLogoUrl = !empty($site_data['identitas']['logo']) ? '../' . ltrim($site_data['identitas']['logo'], '/') : '../uploads/site/logo_yayasan.png';
$santriList = get_all_santri();
$asramaList = get_all_asrama();
$guruList = get_all_guru();
$psbList = get_all_psb();
$alumniList = get_all_alumni();
$jadwalList = get_all_jadwal();
$jadwalPiketList = get_all_jadwal_piket();
$jurnalList = get_all_jurnal();
$absenGuruList = get_all_absen_guru();
$absenKelasList = get_all_absensi_kelas();
$absenGerbangList = get_all_absen_gerbang();
$sppList = get_all_spp();
$usersList = get_all_users();
$waConfig = get_wa_config();

// ==================== AJAX ENDPOINTS FOR SCANNER & BROADCAST ====================
if (isset($_REQUEST['ajax'])) {
    header('Content-Type: application/json; charset=utf-8');
    $ajaxAction = $_REQUEST['ajax'];

    // 1. AJAX SCAN QR LIVE
    if ($ajaxAction === 'scan_qr') {
        if ($userRole === 'yayasan' || $guruNotScheduled) {
            echo json_encode([
                'success' => false,
                'message' => $guruNotScheduled 
                    ? "Akses Ditolak: Anda tidak terjadwal piket hari ini ({$piketHariIni['hari']}). Petugas hari ini: {$piketHariIni['petugas1']}" . (!empty($piketHariIni['petugas2']) ? " & {$piketHariIni['petugas2']}" : "")
                    : "Akses Ditolak: Akun Anda tidak memiliki izin presensi gerbang."
            ]);
            exit;
        }

        $rawInput = file_get_contents('php://input');
        $jsonData = json_decode($rawInput, true);
        $nis = trim($_POST['nis'] ?? ($jsonData['nis'] ?? ''));
        $sendWa = isset($_POST['send_wa']) ? ($_POST['send_wa'] === '1' || $_POST['send_wa'] === 'true' || $_POST['send_wa'] === true) : (isset($jsonData['send_wa']) ? (bool)$jsonData['send_wa'] : true);

        if (empty($nis)) {
            echo json_encode(['success' => false, 'message' => 'NIS Santri tidak boleh kosong!']);
            exit;
        }

        $res = process_gate_qr_scan($nis, $userName, $sendWa);
        echo json_encode($res);
        exit;
    }

    // 2. AJAX BROADCAST WA KATEGORI
    if ($ajaxAction === 'broadcast_wa') {
        if ($userRole === 'yayasan' || $guruNotScheduled) {
            echo json_encode(['success' => false, 'message' => 'Akses Ditolak!']);
            exit;
        }
        $kategori = $_POST['kategori'] ?? 'masuk';
        $selected = isset($_POST['selected_nis']) ? (array)$_POST['selected_nis'] : [];
        $res = broadcast_wa_kategori($kategori, $selected, $userName);
        echo json_encode($res);
        exit;
    }

    // 3. AJAX SINGLE WA KATEGORI
    if ($ajaxAction === 'send_single_wa') {
        if ($userRole === 'yayasan' || $guruNotScheduled) {
            echo json_encode(['success' => false, 'message' => 'Akses Ditolak!']);
            exit;
        }
        $nis = trim($_POST['nis'] ?? '');
        $kategori = $_POST['kategori'] ?? 'masuk';
        $res = send_single_wa_kategori($nis, $kategori, $userName);
        echo json_encode($res);
        exit;
    }

    // 4. AJAX UPDATE STATUS TIDAK MASUK (Alpa, Izin, Sakit)
    if ($ajaxAction === 'update_status_tidak_masuk') {
        if ($userRole === 'yayasan' || $guruNotScheduled) {
            echo json_encode(['success' => false, 'message' => 'Akses Ditolak!']);
            exit;
        }
        $nis = trim($_POST['nis'] ?? '');
        $newStatus = trim($_POST['status'] ?? 'Alpa');
        $ok = update_tidak_masuk_status($nis, $newStatus, $userName);
        echo json_encode(['success' => $ok, 'status' => $newStatus, 'message' => "Status presensi berhasil diubah ke $newStatus"]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Endpoint AJAX tidak dikenal']);
    exit;
}
// Perhitungan Ringkasan Statistik
$totalSantri = count($santriList);
$santriPutra = count(array_filter($santriList, fn($s) => ($s['gender'] ?? '') === 'Putra'));
$santriPutri = count(array_filter($santriList, fn($s) => ($s['gender'] ?? '') === 'Putri'));
$santriMukim = count(array_filter($santriList, fn($s) => ($s['status_mondok'] ?? '') === 'Mondok' || (!empty($s['asrama']) && strpos(strtolower($s['asrama']), 'tidak') === false)));
$santriLaju = $totalSantri - $santriMukim;
$totalGuru = count($guruList);
$totalPsbPending = count(array_filter($psbList, fn($p) => ($p['status'] ?? '') === 'Menunggu Validasi'));
$totalSppLunas = count(array_filter($sppList, fn($s) => ($s['status'] ?? '') === 'Lunas'));
$totalSppBelum = count(array_filter($sppList, fn($s) => ($s['status'] ?? '') === 'Belum Lunas'));

$today = date('Y-m-d');
$scanToday = array_filter($absenGerbangList, fn($a) => ($a['tanggal'] ?? '') === $today);
$totalScanDatang = count(array_filter($scanToday, fn($a) => !empty($a['jam_masuk'])));
$totalScanPulang = count(array_filter($scanToday, fn($a) => !empty($a['jam_pulang'])));
$totalScanAlpa = count(array_filter($scanToday, fn($a) => ($a['status_masuk'] ?? '') === 'Alpa'));

// Role Badges & Info
$roleBadges = [
    'admin' => ['label' => 'Administrator Utama', 'color' => 'bg-amber-400 text-slate-950', 'icon' => 'fas fa-shield-alt'],
    'guru' => ['label' => 'Dewan Guru / Asatidz', 'color' => 'bg-emerald-400 text-slate-950', 'icon' => 'fas fa-chalkboard-teacher'],
    'guru_piket' => ['label' => 'Petugas Guru Piket', 'color' => 'bg-cyan-400 text-slate-950', 'icon' => 'fas fa-clipboard-check'],
    'yayasan' => ['label' => 'Pimpinan & Yayasan (Read-Only)', 'color' => 'bg-indigo-300 text-slate-950', 'icon' => 'fas fa-landmark']
];
$currentBadge = $roleBadges[$userRole] ?? ['label' => $userRole, 'color' => 'bg-slate-300 text-slate-900', 'icon' => 'fas fa-user'];
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>WEB MIFA - Panel <?php echo htmlspecialchars($currentBadge['label']); ?></title>
  <link rel="icon" type="image/png" href="<?php echo htmlspecialchars($adminLogoUrl); ?>?v=<?php echo time(); ?>">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="../css/custom.css">
  <!-- HTML5 QR Code Scanner Library for Guru Piket & Gerbang -->
  <script src="https://unpkg.com/html5-qrcode"></script>
  <style>
    /* Custom Scrollbar for sidebar and tables */
    ::-webkit-scrollbar { width: 6px; height: 6px; }
    ::-webkit-scrollbar-track { background: #031510; }
    ::-webkit-scrollbar-thumb { background: #064e3b; border-radius: 4px; }
    ::-webkit-scrollbar-thumb:hover { background: #059669; }
    .sidebar-link.active {
      background: linear-gradient(90deg, #059669 0%, #047857 100%);
      color: #ffffff;
      box-shadow: 0 4px 14px 0 rgba(5, 150, 105, 0.35);
      border-left: 4px solid #fbbf24;
    }

    /* Sidebar Accordion Smooth Collapse */
    .accordion-content {
      display: grid;
      grid-template-rows: 0fr;
      transition: grid-template-rows 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .accordion-group.is-open .accordion-content {
      grid-template-rows: 1fr;
    }
    .accordion-inner {
      overflow: hidden;
    }
    .accordion-chevron {
      transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .accordion-group.is-open .accordion-chevron {
      transform: rotate(180deg);
    }
    .accordion-group.is-open .accordion-trigger {
      background-color: rgba(6, 78, 59, 0.35);
      color: #facc15;
      border-color: rgba(16, 185, 129, 0.35);
    }

    /* Print Styling for Rekap Presensi & Jurnal */
    @media print {
      body { background: #ffffff !important; color: #000000 !important; }
      #sidebar, header, nav, .no-print, button:not(.allow-print), form:not(.allow-print), .filter-toolbar, .toast-alert, footer { display: none !important; }
      .lg\:pl-72 { padding-left: 0 !important; }
      .print-only { display: block !important; }
      .glass-panel { background: #ffffff !important; border: 1px solid #999 !important; box-shadow: none !important; color: #000000 !important; }
      table { width: 100% !important; border-collapse: collapse !important; color: #000000 !important; }
      th, td { border: 1px solid #444 !important; padding: 6px 8px !important; color: #000000 !important; }
      th { background-color: #f3f4f6 !important; font-weight: bold !important; color: #000000 !important; }
      .badge-status { border: 1px solid #000 !important; color: #000 !important; background: transparent !important; }
    }
  </style>
</head>
<body class="bg-[#051713] text-slate-100 min-h-screen flex antialiased selection:bg-emerald-600 selection:text-white">

  <!-- ================= SIDEBAR NAVIGASI TERPADU (HIJAU TUA EMERALD & EMAS) ================= -->
  <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-72 bg-[#041a14] border-r border-emerald-900/60 flex flex-col transition-transform duration-300 transform -translate-x-full lg:translate-x-0 shadow-2xl">
    
    <!-- Sidebar Header: Brand & Pesantren -->
    <div class="p-5 border-b border-emerald-900/50 flex items-center justify-between bg-[#031510]">
      <div class="flex items-center space-x-3">
        <img src="<?php echo htmlspecialchars($adminLogoUrl); ?>?v=<?php echo time(); ?>" alt="Logo" class="w-10 h-10 object-contain filter drop-shadow">
        <div>
          <h1 class="text-sm font-black text-white tracking-wide flex items-center space-x-1.5">
            <span class="text-[#facc15]">WEB MIFA</span>
            <span class="text-[9px] px-1.5 py-0.5 rounded bg-emerald-900/90 text-amber-300 font-bold">2026</span>
          </h1>
          <p class="text-[10px] text-emerald-400 font-medium truncate max-w-[160px]">Yayasan Miftahul Arifin</p>
        </div>
      </div>
      <!-- Close button on mobile -->
      <button onclick="toggleSidebar()" class="lg:hidden text-slate-400 hover:text-white p-1.5">
        <i class="fas fa-times text-lg"></i>
      </button>
    </div>

    <!-- Active User Profile Card in Sidebar -->
    <div class="px-4 py-3 mx-3 my-3 rounded-2xl bg-[#06241c] border border-emerald-800/40 flex items-center space-x-3">
      <div class="w-10 h-10 rounded-xl <?php echo $currentBadge['color']; ?> flex items-center justify-center font-bold text-lg shadow-md shrink-0">
        <i class="<?php echo $currentBadge['icon']; ?>"></i>
      </div>
      <div class="overflow-hidden flex-1">
        <div class="text-xs font-bold text-white truncate"><?php echo htmlspecialchars($userName); ?></div>
        <div class="text-[10px] text-amber-300 font-semibold truncate"><?php echo htmlspecialchars($currentBadge['label']); ?></div>
      </div>
    </div>

    <!-- Navigation Menu Items (Filtered Strictly by Role) -->
    <nav class="flex-1 overflow-y-auto px-3 py-2 space-y-6 text-xs">

      <!-- ================= 1. MENU UNTUK GURU ================= -->
      <?php if ($userRole === 'guru'): ?>
        <div>
          <div class="px-3 mb-2 text-[10px] font-black uppercase tracking-wider text-emerald-400/80">Menu Guru & Asatidz</div>
          <div class="space-y-1">
            <a href="?menu=dashboard" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'dashboard' ? 'active' : ''; ?>">
              <i class="fas fa-chalkboard-teacher w-5 text-center text-amber-400"></i>
              <span>Dashboard Guru</span>
            </a>
            <a href="?menu=absen_guru" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'absen_guru' ? 'active' : ''; ?>">
              <i class="fas fa-camera-retro w-5 text-center text-teal-400"></i>
              <span>Presensi Guru (Foto)</span>
            </a>
            <a href="?menu=jadwal" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'jadwal' ? 'active' : ''; ?>">
              <i class="fas fa-calendar-alt w-5 text-center text-cyan-400"></i>
              <span>Jadwal Pelajaran</span>
            </a>
            <a href="?menu=absen_kelas" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'absen_kelas' ? 'active' : ''; ?>">
              <i class="fas fa-user-check w-5 text-center text-emerald-400"></i>
              <span>Absensi Kelas (Mapel)</span>
            </a>
            <a href="?menu=jurnal_guru" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'jurnal_guru' ? 'active' : ''; ?>">
              <i class="fas fa-book-reader w-5 text-center text-purple-400"></i>
              <span>Jurnal Mengajar Harian</span>
            </a>
          </div>
        </div>

        <?php if ($isPiketToday): ?>
        <!-- SECTION KHUSUS: GURU SEDANG PIKET HARI INI -->
        <div>
          <div class="px-3 mb-2 flex items-center justify-between">
            <span class="text-[10px] font-black uppercase tracking-wider text-amber-400">Tugas Piket Hari Ini</span>
            <span class="px-2 py-0.5 rounded-full text-[9px] font-black bg-amber-500/20 text-amber-300 border border-amber-500/40 animate-pulse">AKTIF</span>
          </div>
          <div class="space-y-1">
            <a href="?menu=scanner_piket" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'scanner_piket' ? 'active' : ''; ?>">
              <i class="fas fa-qrcode w-5 text-center text-amber-400 text-sm"></i>
              <span>Scanner QR Gerbang</span>
            </a>
            <a href="?menu=log_piket" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'log_piket' ? 'active' : ''; ?>">
              <i class="fas fa-clipboard-list w-5 text-center text-rose-400"></i>
              <span>Log Scan &amp; Alpa</span>
            </a>
          </div>
        </div>
        <?php endif; ?>

      <!-- ================= 2. MENU UNTUK GURU PIKET ================= -->
      <?php elseif ($userRole === 'guru_piket'): ?>
        <div>
          <div class="px-3 mb-2 text-[10px] font-black uppercase tracking-wider text-cyan-400">Gerbang & Presensi QR</div>
          <div class="space-y-1">
            <a href="?menu=scanner_piket" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'scanner_piket' ? 'active' : ''; ?>">
              <i class="fas fa-qrcode w-5 text-center text-amber-400 text-sm"></i>
              <span>Scanner QR (Datang/Pulang)</span>
            </a>
            <a href="?menu=log_piket" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'log_piket' ? 'active' : ''; ?>">
              <i class="fas fa-clipboard-list w-5 text-center text-rose-400"></i>
              <span>Log Scan Hari Ini & Alpa</span>
            </a>
          </div>
        </div>

      <!-- ================= 3. MENU UNTUK YAYASAN (READ-ONLY) ================= -->
      <?php elseif ($userRole === 'yayasan'): ?>
        <div>
          <div class="px-3 mb-2 text-[10px] font-black uppercase tracking-wider text-indigo-300">Monitoring Eksekutif</div>
          <div class="space-y-1">
            <a href="?menu=dashboard" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'dashboard' ? 'active' : ''; ?>">
              <i class="fas fa-chart-line w-5 text-center text-amber-400"></i>
              <span>Dashboard Eksekutif</span>
            </a>
            <a href="?menu=monitoring_presensi" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'monitoring_presensi' ? 'active' : ''; ?>">
              <i class="fas fa-door-open w-5 text-center text-emerald-400"></i>
              <span>Monitoring Presensi Gerbang</span>
            </a>
            <a href="?menu=absen_kelas" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'absen_kelas' ? 'active' : ''; ?>">
              <i class="fas fa-chalkboard w-5 text-center text-cyan-400"></i>
              <span>Presensi Kelas Akademik</span>
            </a>
            <a href="?menu=jurnal_guru" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'jurnal_guru' ? 'active' : ''; ?>">
              <i class="fas fa-book-open w-5 text-center text-purple-400"></i>
              <span>Rekap Keaktifan Guru</span>
            </a>
            <a href="?menu=santri" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'santri' ? 'active' : ''; ?>">
              <i class="fas fa-users w-5 text-center text-blue-400"></i>
              <span>Data Santri & Siswa</span>
            </a>
            <a href="?menu=guru" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'guru' ? 'active' : ''; ?>">
              <i class="fas fa-user-tie w-5 text-center text-teal-400"></i>
              <span>Data Dewan Guru</span>
            </a>
            <a href="?menu=psb_online" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'psb_online' ? 'active' : ''; ?>">
              <i class="fas fa-user-plus w-5 text-center text-amber-300"></i>
              <span>Statistik PSB Online</span>
            </a>
            <a href="?menu=spp" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'spp' ? 'active' : ''; ?>">
              <i class="fas fa-file-invoice-dollar w-5 text-center text-emerald-400"></i>
              <span>Laporan Keuangan SPP</span>
            </a>
          </div>
        </div>

      <!-- ================= 4. MENU UNTUK ADMIN UTAMA (FULL AKSES - ACCORDION) ================= -->
      <?php else:
        $isGroupKesiswaan = in_array($menu, ['santri', 'asrama', 'alumni', 'psb_online', 'rfid_santri']);
        $isGroupAkademik = in_array($menu, ['guru', 'absen_guru', 'jadwal', 'absen_kelas', 'jurnal_guru']);
        $isGroupGerbang = in_array($menu, ['jadwal_piket', 'scanner_piket', 'log_piket']);
        $isGroupKeuangan = in_array($menu, ['spp']);
        $isGroupWeb = ($menu === 'pengaturan_web');
        $activeWebTab = $_GET['tab'] ?? 'identitas';
        $isGroupPengaturan = in_array($menu, ['manajemen_akun', 'wa_gateway']);
      ?>
        <div class="space-y-2.5">
          <!-- GROUP 1: UTAMA (Direct Link) -->
          <div>
            <a href="?menu=dashboard" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'dashboard' ? 'active' : ''; ?>">
              <i class="fas fa-tachometer-alt w-5 text-center text-amber-400"></i>
              <span>Dashboard Admin</span>
            </a>
          </div>

          <!-- GROUP 2: KESISWAAN & PSB (ACCORDION) -->
          <div class="accordion-group <?php echo $isGroupKesiswaan ? 'is-open' : ''; ?>" data-group="kesiswaan">
            <button type="button" onclick="toggleAccordionGroup(this)" class="accordion-trigger w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-[11px] font-black uppercase tracking-wider text-emerald-300/90 hover:text-white hover:bg-emerald-900/30 border border-transparent transition">
              <div class="flex items-center space-x-2.5">
                <i class="fas fa-users w-4 text-center text-emerald-400"></i>
                <span>Kesiswaan &amp; PSB</span>
              </div>
              <div class="flex items-center space-x-2">
                <?php if ($totalPsbPending > 0): ?>
                  <span class="px-1.5 py-0.5 rounded-full bg-amber-500 text-[9px] font-black text-slate-950"><?php echo $totalPsbPending; ?></span>
                <?php endif; ?>
                <i class="fas fa-chevron-down accordion-chevron text-[10px] text-slate-400"></i>
              </div>
            </button>
            <div class="accordion-content">
              <div class="accordion-inner">
                <div class="space-y-1 pt-1 pl-2 border-l border-emerald-800/50 ml-3.5">
                  <a href="?menu=santri" class="sidebar-link flex items-center justify-between px-3 py-2 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'santri' ? 'active' : ''; ?>">
                    <div class="flex items-center space-x-2.5">
                      <i class="fas fa-user-graduate w-4 text-center text-emerald-400"></i>
                      <span>Data Santri (Umum)</span>
                    </div>
                    <span class="px-1.5 py-0.5 rounded-full bg-emerald-950 text-[10px] text-emerald-300 border border-emerald-700/50"><?php echo $totalSantri; ?></span>
                  </a>
                  <a href="?menu=asrama" class="sidebar-link flex items-center space-x-2.5 px-3 py-2 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'asrama' ? 'active' : ''; ?>">
                    <i class="fas fa-bed w-4 text-center text-teal-400"></i>
                    <span>Santri Asrama &amp; Kamar</span>
                  </a>
                  <a href="?menu=alumni" class="sidebar-link flex items-center space-x-2.5 px-3 py-2 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'alumni' ? 'active' : ''; ?>">
                    <i class="fas fa-user-shield w-4 text-center text-cyan-400"></i>
                    <span>Data Alumni</span>
                  </a>
                  <a href="?menu=psb_online" class="sidebar-link flex items-center justify-between px-3 py-2 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'psb_online' ? 'active' : ''; ?>">
                    <div class="flex items-center space-x-2.5">
                      <i class="fas fa-user-plus w-4 text-center text-amber-400"></i>
                      <span>Pendaftar PSB Online</span>
                    </div>
                    <?php if ($totalPsbPending > 0): ?>
                      <span class="px-1.5 py-0.5 rounded-full bg-amber-500 text-[10px] font-black text-slate-950"><?php echo $totalPsbPending; ?></span>
                    <?php endif; ?>
                  </a>
                  <a href="?menu=rfid_santri" class="sidebar-link flex items-center space-x-2.5 px-3 py-2 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'rfid_santri' ? 'active' : ''; ?>">
                    <i class="fas fa-id-card w-4 text-center text-emerald-400"></i>
                    <span>Registrasi Kartu RFID</span>
                  </a>
                </div>
              </div>
            </div>
          </div>

          <!-- GROUP 3: AKADEMIK & KBM (ACCORDION) -->
          <div class="accordion-group <?php echo $isGroupAkademik ? 'is-open' : ''; ?>" data-group="akademik">
            <button type="button" onclick="toggleAccordionGroup(this)" class="accordion-trigger w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-[11px] font-black uppercase tracking-wider text-emerald-300/90 hover:text-white hover:bg-emerald-900/30 border border-transparent transition">
              <div class="flex items-center space-x-2.5">
                <i class="fas fa-book-open w-4 text-center text-amber-300"></i>
                <span>Akademik &amp; KBM</span>
              </div>
              <i class="fas fa-chevron-down accordion-chevron text-[10px] text-slate-400"></i>
            </button>
            <div class="accordion-content">
              <div class="accordion-inner">
                <div class="space-y-1 pt-1 pl-2 border-l border-emerald-800/50 ml-3.5">
                  <a href="?menu=guru" class="sidebar-link flex items-center space-x-2.5 px-3 py-2 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'guru' ? 'active' : ''; ?>">
                    <i class="fas fa-chalkboard-teacher w-4 text-center text-amber-300"></i>
                    <span>Data Guru &amp; Asatidz</span>
                  </a>
                  <?php if ($menu === 'guru'): 
                    $subUnit = strtolower($_GET['unit'] ?? 'all');
                  ?>
                    <div class="ml-6 pl-2 border-l border-emerald-800/60 space-y-1 my-1 text-[11px]">
                      <a href="?menu=guru" class="block py-1 px-2 rounded-lg <?php echo $subUnit === 'all' ? 'text-amber-300 font-bold bg-emerald-950/80' : 'text-slate-400 hover:text-slate-200'; ?>">
                        • Semua Guru (<?php echo $totalGuru; ?>)
                      </a>
                      <a href="?menu=guru&unit=smp" class="block py-1 px-2 rounded-lg <?php echo $subUnit === 'smp' ? 'text-cyan-300 font-bold bg-emerald-950/80' : 'text-slate-400 hover:text-slate-200'; ?>">
                        • List Guru SMP
                      </a>
                      <a href="?menu=guru&unit=sma" class="block py-1 px-2 rounded-lg <?php echo $subUnit === 'sma' ? 'text-amber-300 font-bold bg-emerald-950/80' : 'text-slate-400 hover:text-slate-200'; ?>">
                        • List Guru SMA
                      </a>
                      <a href="?menu=guru&unit=madin" class="block py-1 px-2 rounded-lg <?php echo $subUnit === 'madin' ? 'text-teal-300 font-bold bg-emerald-950/80' : 'text-slate-400 hover:text-slate-200'; ?>">
                        • Asatidz Madin
                      </a>
                    </div>
                  <?php endif; ?>
                  <a href="?menu=absen_guru" class="sidebar-link flex items-center space-x-2.5 px-3 py-2 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'absen_guru' ? 'active' : ''; ?>">
                    <i class="fas fa-camera-retro w-4 text-center text-teal-400"></i>
                    <span>Presensi Dewan Guru (Foto)</span>
                  </a>
                  <?php if ($menu === 'absen_guru'): 
                    $subUnitAbsen = strtolower($_GET['unit'] ?? 'all');
                  ?>
                    <div class="ml-6 pl-2 border-l border-emerald-800/60 space-y-1 my-1 text-[11px]">
                      <a href="?menu=absen_guru&unit=all" class="block py-1 px-2 rounded-lg <?php echo $subUnitAbsen === 'all' ? 'text-amber-300 font-bold bg-emerald-950/80' : 'text-slate-400 hover:text-slate-200'; ?>">
                        • Semua Guru
                      </a>
                      <a href="?menu=absen_guru&unit=smp" class="block py-1 px-2 rounded-lg <?php echo $subUnitAbsen === 'smp' ? 'text-cyan-300 font-bold bg-emerald-950/80' : 'text-slate-400 hover:text-slate-200'; ?>">
                        • Presensi Guru SMP
                      </a>
                      <a href="?menu=absen_guru&unit=sma" class="block py-1 px-2 rounded-lg <?php echo $subUnitAbsen === 'sma' ? 'text-amber-300 font-bold bg-emerald-950/80' : 'text-slate-400 hover:text-slate-200'; ?>">
                        • Presensi Guru SMA
                      </a>
                      <a href="?menu=absen_guru&unit=madin" class="block py-1 px-2 rounded-lg <?php echo $subUnitAbsen === 'madin' ? 'text-teal-300 font-bold bg-emerald-950/80' : 'text-slate-400 hover:text-slate-200'; ?>">
                        • Presensi Asatidz Madin
                      </a>
                    </div>
                  <?php endif; ?>
                  <a href="?menu=jadwal" class="sidebar-link flex items-center space-x-2.5 px-3 py-2 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'jadwal' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-alt w-4 text-center text-cyan-400"></i>
                    <span>Jadwal Pelajaran</span>
                  </a>
                  <a href="?menu=absen_kelas" class="sidebar-link flex items-center space-x-2.5 px-3 py-2 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'absen_kelas' ? 'active' : ''; ?>">
                    <i class="fas fa-user-check w-4 text-center text-emerald-400"></i>
                    <span>Absensi Kelas (Mapel)</span>
                  </a>
                  <a href="?menu=jurnal_guru" class="sidebar-link flex items-center space-x-2.5 px-3 py-2 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'jurnal_guru' ? 'active' : ''; ?>">
                    <i class="fas fa-book-reader w-4 text-center text-purple-400"></i>
                    <span>Jurnal Mengajar Guru</span>
                  </a>
                </div>
              </div>
            </div>
          </div>

          <!-- GROUP 4: KEDISIPLINAN & GERBANG (ACCORDION) -->
          <div class="accordion-group <?php echo $isGroupGerbang ? 'is-open' : ''; ?>" data-group="gerbang">
            <button type="button" onclick="toggleAccordionGroup(this)" class="accordion-trigger w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-[11px] font-black uppercase tracking-wider text-emerald-300/90 hover:text-white hover:bg-emerald-900/30 border border-transparent transition">
              <div class="flex items-center space-x-2.5">
                <i class="fas fa-door-open w-4 text-center text-cyan-400"></i>
                <span>Kedisiplinan &amp; Gerbang</span>
              </div>
              <i class="fas fa-chevron-down accordion-chevron text-[10px] text-slate-400"></i>
            </button>
            <div class="accordion-content">
              <div class="accordion-inner">
                <div class="space-y-1 pt-1 pl-2 border-l border-emerald-800/50 ml-3.5">
                  <a href="?menu=jadwal_piket" class="sidebar-link flex items-center space-x-2.5 px-3 py-2 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'jadwal_piket' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-check w-4 text-center text-teal-400"></i>
                    <span>Jadwal Guru Piket</span>
                  </a>
                  <a href="?menu=scanner_piket" class="sidebar-link flex items-center space-x-2.5 px-3 py-2 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'scanner_piket' ? 'active' : ''; ?>">
                    <i class="fas fa-camera w-4 text-center text-amber-400"></i>
                    <span>Scanner QR Gerbang</span>
                  </a>
                  <a href="?menu=log_piket" class="sidebar-link flex items-center space-x-2.5 px-3 py-2 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'log_piket' ? 'active' : ''; ?>">
                    <i class="fas fa-clipboard-list w-4 text-center text-rose-400"></i>
                    <span>Log Scan &amp; Notif Alpa</span>
                  </a>
                </div>
              </div>
            </div>
          </div>

          <!-- GROUP 5: KEUANGAN & SPP (ACCORDION) -->
          <div class="accordion-group <?php echo $isGroupKeuangan ? 'is-open' : ''; ?>" data-group="keuangan">
            <button type="button" onclick="toggleAccordionGroup(this)" class="accordion-trigger w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-[11px] font-black uppercase tracking-wider text-emerald-300/90 hover:text-white hover:bg-emerald-900/30 border border-transparent transition">
              <div class="flex items-center space-x-2.5">
                <i class="fas fa-wallet w-4 text-center text-emerald-400"></i>
                <span>Keuangan &amp; SPP</span>
              </div>
              <i class="fas fa-chevron-down accordion-chevron text-[10px] text-slate-400"></i>
            </button>
            <div class="accordion-content">
              <div class="accordion-inner">
                <div class="space-y-1 pt-1 pl-2 border-l border-emerald-800/50 ml-3.5">
                  <a href="?menu=spp" class="sidebar-link flex items-center space-x-2.5 px-3 py-2 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'spp' ? 'active' : ''; ?>">
                    <i class="fas fa-money-bill-wave w-4 text-center text-emerald-400"></i>
                    <span>Tagihan &amp; Pembayaran SPP</span>
                  </a>
                </div>
              </div>
            </div>
          </div>

          <!-- GROUP 6: KONTEN WEB PUBLIK (ACCORDION - MIGRASI DARI PENGATURAN WEB) -->
          <div class="accordion-group <?php echo $isGroupWeb ? 'is-open' : ''; ?>" data-group="web">
            <button type="button" onclick="toggleAccordionGroup(this)" class="accordion-trigger w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-[11px] font-black uppercase tracking-wider text-amber-300/90 hover:text-white hover:bg-emerald-900/30 border border-transparent transition">
              <div class="flex items-center space-x-2.5">
                <i class="fas fa-globe w-4 text-center text-amber-400"></i>
                <span>Konten Web Publik</span>
              </div>
              <i class="fas fa-chevron-down accordion-chevron text-[10px] text-slate-400"></i>
            </button>
            <div class="accordion-content">
              <div class="accordion-inner">
                <div class="space-y-1 pt-1 pl-2 border-l border-emerald-800/50 ml-3.5">
                  <a href="?menu=pengaturan_web&tab=identitas" class="sidebar-link flex items-center space-x-2.5 px-3 py-2 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo ($isGroupWeb && $activeWebTab === 'identitas') ? 'active' : ''; ?>">
                    <i class="fas fa-cogs w-4 text-center text-amber-400"></i>
                    <span>Identitas &amp; Hero</span>
                  </a>
                  <a href="?menu=pengaturan_web&tab=struktur" class="sidebar-link flex items-center space-x-2.5 px-3 py-2 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo ($isGroupWeb && $activeWebTab === 'struktur') ? 'active' : ''; ?>">
                    <i class="fas fa-camera w-4 text-center text-emerald-400"></i>
                    <span>Foto Pengasuh &amp; Guru</span>
                  </a>
                  <a href="?menu=pengaturan_web&tab=profil" class="sidebar-link flex items-center space-x-2.5 px-3 py-2 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo ($isGroupWeb && $activeWebTab === 'profil') ? 'active' : ''; ?>">
                    <i class="fas fa-bullseye w-4 text-center text-cyan-400"></i>
                    <span>Visi, Misi &amp; Panca Jiwa</span>
                  </a>
                  <a href="?menu=pengaturan_web&tab=pendidikan" class="sidebar-link flex items-center space-x-2.5 px-3 py-2 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo ($isGroupWeb && $activeWebTab === 'pendidikan') ? 'active' : ''; ?>">
                    <i class="fas fa-graduation-cap w-4 text-center text-teal-400"></i>
                    <span>Pendidikan &amp; Ekskul</span>
                  </a>
                  <a href="?menu=pengaturan_web&tab=statistik" class="sidebar-link flex items-center space-x-2.5 px-3 py-2 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo ($isGroupWeb && $activeWebTab === 'statistik') ? 'active' : ''; ?>">
                    <i class="fas fa-chart-line w-4 text-center text-yellow-400"></i>
                    <span>Statistik Pesantren</span>
                  </a>
                  <a href="?menu=pengaturan_web&tab=berita" class="sidebar-link flex items-center space-x-2.5 px-3 py-2 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo ($isGroupWeb && $activeWebTab === 'berita') ? 'active' : ''; ?>">
                    <i class="far fa-newspaper w-4 text-center text-rose-400"></i>
                    <span>Berita &amp; Agenda</span>
                  </a>
                  <a href="?menu=pengaturan_web&tab=galeri" class="sidebar-link flex items-center space-x-2.5 px-3 py-2 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo ($isGroupWeb && $activeWebTab === 'galeri') ? 'active' : ''; ?>">
                    <i class="far fa-images w-4 text-center text-indigo-400"></i>
                    <span>Galeri Dokumentasi</span>
                  </a>
                  <a href="?menu=pengaturan_web&tab=prestasi" class="sidebar-link flex items-center space-x-2.5 px-3 py-2 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo ($isGroupWeb && $activeWebTab === 'prestasi') ? 'active' : ''; ?>">
                    <i class="fas fa-trophy w-4 text-center text-amber-400"></i>
                    <span>Prestasi Siswa &amp; Santri</span>
                  </a>
                </div>
              </div>
            </div>
          </div>

          <!-- GROUP 7: PENGATURAN SISTEM (ACCORDION) -->
          <div class="accordion-group <?php echo $isGroupPengaturan ? 'is-open' : ''; ?>" data-group="pengaturan">
            <button type="button" onclick="toggleAccordionGroup(this)" class="accordion-trigger w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-[11px] font-black uppercase tracking-wider text-slate-300 hover:text-white hover:bg-emerald-900/30 border border-transparent transition">
              <div class="flex items-center space-x-2.5">
                <i class="fas fa-cogs w-4 text-center text-blue-400"></i>
                <span>Pengaturan Sistem</span>
              </div>
              <i class="fas fa-chevron-down accordion-chevron text-[10px] text-slate-400"></i>
            </button>
            <div class="accordion-content">
              <div class="accordion-inner">
                <div class="space-y-1 pt-1 pl-2 border-l border-emerald-800/50 ml-3.5">
                  <a href="?menu=manajemen_akun" class="sidebar-link flex items-center space-x-2.5 px-3 py-2 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'manajemen_akun' ? 'active' : ''; ?>">
                    <i class="fas fa-users-cog w-4 text-center text-blue-400"></i>
                    <span>Manajemen Akun &amp; Role</span>
                  </a>
                  <a href="?menu=wa_gateway" class="sidebar-link flex items-center space-x-2.5 px-3 py-2 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition <?php echo $menu === 'wa_gateway' ? 'active' : ''; ?>">
                    <i class="fab fa-whatsapp w-4 text-center text-emerald-400"></i>
                    <span>Pengaturan WA Gateway</span>
                  </a>
                </div>
              </div>
            </div>
          </div>
        </div>

      <?php endif; ?>

    </nav>

    <!-- Sidebar Bottom: Link ke Landing Page & Tombol Logout -->
    <div class="p-4 border-t border-emerald-900/50 bg-[#031510] space-y-2">
      <a href="../index.php" target="_blank" class="w-full py-2 px-3 rounded-xl bg-emerald-950/70 hover:bg-emerald-900/70 text-emerald-300 text-xs font-bold flex items-center justify-center space-x-2 border border-emerald-800/40 transition">
        <i class="fas fa-external-link-alt text-[10px]"></i>
        <span>Buka Web Pesantren</span>
      </a>
      <a href="logout.php" onclick="return confirm('Keluar dari sesi login WEB MIFA?');" class="w-full py-2 px-3 rounded-xl bg-rose-950/50 hover:bg-rose-900/70 text-rose-300 text-xs font-bold flex items-center justify-center space-x-2 border border-rose-800/40 transition">
        <i class="fas fa-sign-out-alt"></i>
        <span>Keluar (Logout)</span>
      </a>
    </div>

  </aside>

  <!-- ================= MAIN CONTENT WRAPPER ================= -->
  <div class="flex-1 lg:pl-72 flex flex-col min-w-0 min-h-screen">

    <!-- Top Navbar Bar -->
    <header class="bg-[#07251c] border-b border-emerald-900/60 sticky top-0 z-30 px-4 sm:px-6 py-3.5 flex items-center justify-between">
      <div class="flex items-center space-x-3">
        <button onclick="toggleSidebar()" class="lg:hidden p-2 rounded-xl bg-[#041913] border border-emerald-800/60 text-slate-300 hover:text-white">
          <i class="fas fa-bars"></i>
        </button>
        <div>
          <span class="text-[10px] text-amber-400 font-bold uppercase tracking-wider block">WEB MIFA</span>
          <span class="text-sm font-extrabold text-white">
            <?php
              $menuTitles = [
                  'dashboard' => 'Dashboard Utama',
                  'santri' => 'Data Santri & Siswa (Umum)',
                  'asrama' => 'Santri Mondok & Kelola Asrama',
                  'alumni' => 'Data Alumni Pondok',
                  'guru' => 'Data Guru & Asatidz',
                  'absen_guru' => 'Presensi Dewan Guru (Foto & Watermark)',
                  'psb_online' => 'Verifikasi Pendaftar PSB Online',
                  'rfid_santri' => 'Registrasi & Pengelolaan Kartu RFID Santri',
                  'jadwal' => 'Jadwal Pelajaran Multi-Jenjang',
                  'absen_kelas' => 'Presensi Kelas (KBM Akademik)',
                  'jurnal_guru' => 'Jurnal Mengajar Harian Guru',
                  'jadwal_piket' => 'Jadwal Guru Piket Harian',
                  'scanner_piket' => 'Scanner QR Gerbang (Datang & Pulang)',
                  'log_piket' => 'Log Scan Gerbang & Blast WA Alpa',
                  'spp' => 'Tagihan & Pembayaran SPP Santri',
                  'monitoring_presensi' => 'Monitoring Presensi Gerbang Eksekutif',
                  'pengaturan_web' => 'Pengaturan Konten Web Publik',
                  'manajemen_akun' => 'Manajemen Akun & Role Pengguna',
                  'wa_gateway' => 'Pengaturan WhatsApp Gateway Otomatis'
              ];
              echo htmlspecialchars($menuTitles[$menu] ?? ucfirst($menu));
            ?>
          </span>
        </div>
      </div>

      <div class="flex items-center space-x-3">
        <!-- Role Indicator Pill -->
        <div class="hidden sm:flex items-center space-x-2 px-3 py-1.5 rounded-xl bg-[#041a14] border border-emerald-800/60 text-xs">
          <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
          <span class="text-slate-300 font-medium">Masuk Sebagai:</span>
          <span class="font-bold text-amber-400"><?php echo htmlspecialchars($currentBadge['label']); ?></span>
        </div>
        <a href="logout.php" onclick="return confirm('Keluar dari sesi login?');" class="p-2 rounded-xl bg-rose-500/20 hover:bg-rose-500/30 text-rose-300 border border-rose-500/30 text-xs transition" title="Keluar">
          <i class="fas fa-power-off"></i>
        </a>
      </div>
    </header>

    <!-- Main Workspace Container -->
    <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
      

      <?php
      // =========================================================================
      // ROUTING MODULAR PANEL WEB MIFA
      // =========================================================================
      ob_start();
      switch ($menu) {
          case 'dashboard':
              include __DIR__ . '/pages/dashboard.php';
              break;
          case 'santri':
          case 'asrama':
          case 'alumni':
              include __DIR__ . '/pages/santri.php';
              break;
          case 'psb_online':
              include __DIR__ . '/pages/psb.php';
              break;
          case 'rfid_santri':
              include __DIR__ . '/pages/rfid_santri.php';
              break;
          case 'guru':
              include __DIR__ . '/pages/guru.php';
              break;
          case 'absen_guru':
              include __DIR__ . '/pages/absen_guru.php';
              break;
          case 'jadwal':
          case 'absen_kelas':
          case 'jurnal_guru':
              include __DIR__ . '/pages/akademik.php';
              break;
          case 'jadwal_piket':
          case 'scanner_piket':
          case 'log_piket':
          case 'monitoring_presensi':
              include __DIR__ . '/pages/gerbang_qr.php';
              break;
          case 'spp':
              include __DIR__ . '/pages/spp.php';
              break;
          case 'pengaturan_web':
              include __DIR__ . '/pages/pengaturan_web.php';
              break;
          case 'manajemen_akun':
              include __DIR__ . '/pages/manajemen_akun.php';
              break;
          case 'wa_gateway':
              include __DIR__ . '/pages/wa_gateway.php';
              break;
          default:
              include __DIR__ . '/pages/dashboard.php';
              break;
      }
      $pageContent = ob_get_clean();
      ?>

      <!-- Alert & Toast Feedback -->
      <?php if (!empty($success_msg)): ?>
        <div class="mb-6 p-4 rounded-2xl bg-emerald-500/20 border border-emerald-400/40 text-emerald-200 text-xs sm:text-sm flex items-center justify-between shadow-lg">
          <div class="flex items-center space-x-2.5">
            <i class="fas fa-check-circle text-emerald-400 text-base"></i>
            <span class="font-semibold"><?php echo htmlspecialchars($success_msg); ?></span>
          </div>
          <button onclick="this.parentElement.remove();" class="text-slate-400 hover:text-white"><i class="fas fa-times"></i></button>
        </div>
      <?php endif; ?>

      <?php if (!empty($error_msg)): ?>
        <div class="mb-6 p-4 rounded-2xl bg-rose-500/20 border border-rose-400/40 text-rose-200 text-xs sm:text-sm flex items-center justify-between shadow-lg">
          <div class="flex items-center space-x-2.5">
            <i class="fas fa-exclamation-triangle text-rose-400 text-base"></i>
            <span class="font-semibold"><?php echo htmlspecialchars($error_msg); ?></span>
          </div>
          <button onclick="this.parentElement.remove();" class="text-slate-400 hover:text-white"><i class="fas fa-times"></i></button>
        </div>
      <?php endif; ?>

      <!-- Prominent Read-Only Warning Banner for Yayasan -->
      <?php if ($userRole === 'yayasan'): ?>
        <div class="mb-6 p-4 rounded-2xl bg-indigo-950/70 border border-indigo-700/50 text-indigo-200 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xl">
          <div class="flex items-center space-x-3">
            <div class="w-8 h-8 rounded-xl bg-indigo-800 text-amber-300 flex items-center justify-center shrink-0">
              <i class="fas fa-eye"></i>
            </div>
            <div>
              <div class="font-black text-white">Mode Monitoring Eksekutif (Yayasan - Read Only)</div>
              <p class="text-[11px] text-indigo-300">Hak akses Anda dibatasi untuk monitoring, evaluasi, dan rekapitulasi data. Tombol mutasi data (Tambah, Edit, Hapus) disembunyikan demi integritas data.</p>
            </div>
          </div>
          <span class="px-3 py-1 rounded-full bg-indigo-900 border border-indigo-600/50 text-[10px] font-black text-amber-300 uppercase shrink-0 self-start sm:self-auto">
            Hanya Lihat
          </span>
        </div>
      <?php endif; ?>

      <?php echo $pageContent; ?>
    </main>

    <!-- Footer -->
    <footer class="bg-[#031510] border-t border-emerald-900/50 py-4 px-6 text-center text-xs text-slate-500">
      &copy; <?php echo date('Y'); ?> Pondok Pesantren Miftahul Arifin Patokan Bantaran Probolinggo. Panel WEB MIFA.
    </footer>

  </div>

  <script>
    function toggleSidebar() {
      const sb = document.getElementById('sidebar');
      if (sb) {
        sb.classList.toggle('-translate-x-full');
      }
    }

    function toggleAccordionGroup(btn) {
      const group = btn.closest('.accordion-group');
      if (!group) return;
      const isCurrentlyOpen = group.classList.contains('is-open');

      // Tutup grup accordion lainnya agar sidebar tetap ringkas
      document.querySelectorAll('#sidebar .accordion-group').forEach(g => {
        if (g !== group) {
          g.classList.remove('is-open');
        }
      });

      // Toggle grup yang diklik
      if (isCurrentlyOpen) {
        group.classList.remove('is-open');
      } else {
        group.classList.add('is-open');
      }
    }
  </script>
</body>
</html>
<?php
ob_end_flush();
?>
