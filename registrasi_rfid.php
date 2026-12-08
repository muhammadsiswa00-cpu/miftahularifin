<?php
/**
 * ==============================================================================
 * SISTEM INFORMASI AKADEMIK & KESISWAAN (SIAKAD) TERPADU MIFA
 * MODUL REGISTRASI & PENGELOLAAN KARTU RFID SANTRI (ESP32 - RC522)
 * ==============================================================================
 */

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/includes/data_helper.php';

// ==============================================================================
// 1. ENDPOINT AJAX: POLLING UID TERAKHIR DARI ESP32 (registrasi_rfid.php?get_last_uid=1)
// ==============================================================================
if (isset($_GET['get_last_uid']) || (isset($_GET['action']) && $_GET['action'] === 'get_last_uid')) {
    header('Content-Type: application/json; charset=utf-8');
    
    $files = [
        __DIR__ . '/data/rfid_unregistered.txt',
        __DIR__ . '/rfid_unregistered.txt'
    ];
    
    $uidFound = '';
    $timestamp = 0;
    $timeStr = '';
    
    foreach ($files as $f) {
        if (file_exists($f)) {
            $raw = trim((string)@file_get_contents($f));
            if (!empty($raw)) {
                $lines = explode("\n", $raw);
                $firstLine = trim($lines[0] ?? '');
                
                // Cek baris kedua jika berisi JSON
                if (isset($lines[1])) {
                    $json = json_decode(trim($lines[1]), true);
                    if ($json && !empty($json['uid'])) {
                        $uidFound = strtoupper(trim($json['uid']));
                        $timeStr = $json['time'] ?? date('H:i:s');
                        $timestamp = (int)($json['timestamp'] ?? time());
                    }
                }
                
                // Fallback baris pertama
                if (empty($uidFound) && !empty($firstLine)) {
                    $uidFound = strtoupper(preg_replace('/[^A-Fa-f0-9]/', '', $firstLine));
                    $timeStr = date('H:i:s', filemtime($f));
                    $timestamp = filemtime($f);
                }
                
                if (!empty($uidFound)) {
                    break;
                }
            }
        }
    }
    
    if (!empty($uidFound)) {
        echo json_encode([
            'status' => 'success',
            'success' => true,
            'uid' => $uidFound,
            'time' => $timeStr,
            'timestamp' => $timestamp
        ], JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode([
            'status' => 'empty',
            'success' => false,
            'uid' => ''
        ], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

// Redirect browser traffic to official SIAKAD admin RFID module
header('Location: admin/index.php?menu=rfid_santri');
exit;

// ==============================================================================
// 2. OTOMATISASI STRUKTUR DATABASE (ALTER TABLE santri ADD uid_rfid)
// ==============================================================================
if (!function_exists('get_mifa_pdo')) {
    function get_mifa_pdo() {
        static $pdoInstance = null;
        static $attempted = false;
        if ($attempted) return $pdoInstance;
        $attempted = true;

        // Quick port check (0.2s) agar tidak ada delay jika MySQL belum aktif
        $fp = @fsockopen('127.0.0.1', 3306, $errno, $errstr, 0.2);
        if (!$fp) {
            $fp = @fsockopen('localhost', 3306, $errno, $errstr, 0.2);
        }
        if (!$fp) {
            return null;
        }
        fclose($fp);

        $databases = ['mifa_siakad', 'madin_mifa'];
        foreach ($databases as $db) {
            try {
                $pdo = new PDO("mysql:host=localhost;dbname={$db};charset=utf8mb4", "root", "", [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT,
                    PDO::ATTR_TIMEOUT => 1
                ]);
                $pdoInstance = $pdo;
                return $pdoInstance;
            } catch (Exception $e) {
                continue;
            }
        }
        return null;
    }
}

if (!function_exists('auto_check_and_alter_db')) {
    function auto_check_and_alter_db() {
        $pdo = get_mifa_pdo();
        if ($pdo) {
            try {
                // Cek apakah tabel santri ada
                $tStmt = $pdo->query("SHOW TABLES LIKE 'santri'");
                if ($tStmt && $tStmt->fetch()) {
                    // Cek kolom uid_rfid
                    $cStmt = $pdo->query("SHOW COLUMNS FROM `santri` LIKE 'uid_rfid'");
                    if (!$cStmt || !$cStmt->fetch()) {
                        @$pdo->exec("ALTER TABLE `santri` ADD COLUMN `uid_rfid` VARCHAR(50) UNIQUE NULL AFTER `qr_token`");
                    }
                }
            } catch (Exception $e) {
                // Silently pass
            }
        }

        // Pastikan seluruh data di JSON data/santri.json memiliki key uid_rfid
        $santriList = get_all_santri();
        $dirty = false;
        foreach ($santriList as &$s) {
            if (!array_key_exists('uid_rfid', $s)) {
                $s['uid_rfid'] = null;
                $dirty = true;
            }
        }
        if ($dirty) {
            save_all_santri($santriList);
        }
    }
}

// Sinkronisasi ke MySQL jika server MySQL aktif
if (!function_exists('sync_santri_rfid_mysql')) {
    function sync_santri_rfid_mysql($nis, $uid) {
        $pdo = get_mifa_pdo();
        if ($pdo) {
            try {
                $stmt = $pdo->prepare("UPDATE `santri` SET `uid_rfid` = :uid WHERE `nis` = :nis");
                $stmt->execute([':uid' => $uid, ':nis' => $nis]);
                return true;
            } catch (Exception $e) {
                // Silently pass
            }
        }
        return false;
    }
}

// Jalankan auto-check database
auto_check_and_alter_db();

// ==============================================================================
// 3. PROSES SIMPAN / LEPAS KARTU RFID (POST HANDLER)
// ==============================================================================
$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_rfid') {
        $nis = trim($_POST['nis'] ?? '');
        $uid = strtoupper(preg_replace('/[^A-Fa-f0-9]/', '', trim($_POST['uid_rfid'] ?? '')));

        if (empty($nis)) {
            $error_msg = 'Silakan pilih santri terlebih dahulu dari daftar dropdown!';
        } elseif (empty($uid)) {
            $error_msg = 'UID Kartu RFID tidak boleh kosong. Tempelkan kartu ke ESP32 atau masukkan kode hex manual!';
        } else {
            $res = update_santri_rfid($nis, $uid);
            if ($res['success']) {
                $success_msg = $res['message'];
                sync_santri_rfid_mysql($nis, $uid);

                // Hapus / bersihkan file rfid_unregistered.txt sesuai instruksi
                @file_put_contents(__DIR__ . '/data/rfid_unregistered.txt', '');
                @file_put_contents(__DIR__ . '/rfid_unregistered.txt', '');
                @unlink(__DIR__ . '/rfid_unregistered.txt');
                @unlink(__DIR__ . '/data/rfid_unregistered.txt');
            } else {
                $error_msg = $res['message'];
            }
        }
    } elseif ($action === 'remove_rfid') {
        $nis = trim($_POST['nis'] ?? '');
        if (empty($nis)) {
            $error_msg = 'Santri tidak valid.';
        } else {
            $res = remove_santri_rfid($nis);
            if ($res['success']) {
                $success_msg = $res['message'];
                sync_santri_rfid_mysql($nis, null);
            } else {
                $error_msg = $res['message'];
            }
        }
    }
}

// ==============================================================================
// 4. LOAD DATA & STATISTIK
// ==============================================================================
$santriList = get_all_santri();
$site_data = get_site_content();
$logoUrl = !empty($site_data['identitas']['logo']) ? $site_data['identitas']['logo'] : 'images/logo-mifa.png';

$userRole = $_SESSION['mifa_admin_role'] ?? 'admin';
$userName = $_SESSION['mifa_user_nama'] ?? 'Administrator Utama';
$userUsername = $_SESSION['mifa_admin_user'] ?? 'admin';

$totalSantri = count($santriList);
$totalRfidTerdaftar = 0;
foreach ($santriList as $s) {
    if (!empty($s['uid_rfid'])) {
        $totalRfidTerdaftar++;
    }
}
$totalBelumRfid = $totalSantri - $totalRfidTerdaftar;

// Ambil UID terakhir jika file ada
$lastUnregistered = get_last_unregistered_rfid();
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Registrasi Kartu RFID Santri - WEB MIFA</title>
  <link rel="icon" type="image/png" href="<?php echo htmlspecialchars($logoUrl); ?>?v=<?php echo time(); ?>">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="css/custom.css">
  <style>
    body {
      background-color: #02100c;
      color: #e2e8f0;
      font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
    }
    ::-webkit-scrollbar { width: 6px; height: 6px; }
    ::-webkit-scrollbar-track { background: #031510; }
    ::-webkit-scrollbar-thumb { background: #064e3b; border-radius: 4px; }
    ::-webkit-scrollbar-thumb:hover { background: #059669; }
    .glass-panel {
      background: linear-gradient(145deg, rgba(6, 41, 30, 0.7) 0%, rgba(3, 21, 16, 0.9) 100%);
      backdrop-filter: blur(12px);
      border: 1px solid rgba(16, 185, 129, 0.2);
    }
    .sidebar-link.active {
      background: linear-gradient(90deg, #059669 0%, #047857 100%);
      color: #ffffff;
      box-shadow: 0 4px 14px 0 rgba(5, 150, 105, 0.35);
    }
    @keyframes pulse-ring {
      0% { transform: scale(0.95); opacity: 0.8; }
      50% { transform: scale(1.15); opacity: 0.3; }
      100% { transform: scale(0.95); opacity: 0.8; }
    }
    .pulse-indicator {
      animation: pulse-ring 2s infinite ease-in-out;
    }
    .highlight-flash {
      animation: flash-border 1.5s ease-out;
    }
    @keyframes flash-border {
      0% { border-color: #fbbf24; box-shadow: 0 0 20px rgba(251, 191, 36, 0.8); }
      100% { border-color: rgba(16, 185, 129, 0.4); box-shadow: none; }
    }
  </style>
</head>
<body class="min-h-screen flex flex-col lg:flex-row antialiased">

  <!-- ==================== SIDEBAR KIRI ==================== -->
  <aside id="sidebar" class="w-full lg:w-72 bg-[#041a14] border-r border-emerald-900/60 shrink-0 flex flex-col justify-between hidden lg:flex z-40 transition-all">
    <div class="p-5 overflow-y-auto max-h-[calc(100vh-80px)]">
      <!-- BRAND LOGO -->
      <a href="index.php" class="flex items-center space-x-3 mb-8 px-2 py-1">
        <img src="<?php echo htmlspecialchars($logoUrl); ?>?v=<?php echo time(); ?>" alt="Logo" class="w-10 h-10 object-contain drop-shadow-md">
        <div>
          <div class="text-sm font-black text-amber-400 tracking-wider uppercase leading-none">WEB MIFA</div>
          <div class="text-[10px] text-emerald-400 font-bold mt-1">PP Miftahul Arifin Patokan</div>
        </div>
      </a>

      <!-- USER PROFILE MINI -->
      <div class="p-3 mb-6 rounded-2xl bg-[#031510] border border-emerald-800/60 flex items-center space-x-3">
        <div class="w-9 h-9 rounded-xl bg-emerald-600/30 text-emerald-400 flex items-center justify-center font-bold text-sm shrink-0 border border-emerald-500/40">
          <i class="fas fa-user-shield"></i>
        </div>
        <div class="truncate">
          <div class="text-xs font-black text-white truncate"><?php echo htmlspecialchars($userName); ?></div>
          <div class="text-[10px] text-amber-400 font-bold capitalize">Administrator Utama</div>
        </div>
      </div>

      <!-- NAVIGASI MENU -->
      <div class="space-y-6 text-xs">
        <!-- GROUP 1: UTAMA -->
        <div>
          <div class="px-3 mb-2 text-[10px] font-black uppercase tracking-wider text-emerald-400/80">Utama</div>
          <div class="space-y-1">
            <a href="admin/index.php?menu=dashboard" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition">
              <i class="fas fa-th-large w-5 text-center text-teal-400"></i>
              <span>Dashboard</span>
            </a>
          </div>
        </div>

        <!-- GROUP 2: KESISWAAN & SANTRI -->
        <div>
          <div class="px-3 mb-2 text-[10px] font-black uppercase tracking-wider text-emerald-400/80">Kesiswaan & Santri</div>
          <div class="space-y-1">
            <a href="admin/index.php?menu=santri" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition">
              <i class="fas fa-user-graduate w-5 text-center text-emerald-400"></i>
              <span>Data Seluruh Santri</span>
            </a>
            <a href="admin/index.php?menu=asrama" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition">
              <i class="fas fa-bed w-5 text-center text-cyan-400"></i>
              <span>Santri Mondok & Asrama</span>
            </a>
            <a href="admin/index.php?menu=kartu_qr" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition">
              <i class="fas fa-qrcode w-5 text-center text-rose-400"></i>
              <span>Cetak Kartu QR Santri</span>
            </a>
            <!-- MENU REGISTRASI KARTU RFID (AKTIF) -->
            <a href="registrasi_rfid.php" class="sidebar-link active flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold transition">
              <i class="fas fa-id-card w-5 text-center text-amber-300"></i>
              <span>Registrasi Kartu RFID</span>
            </a>
          </div>
        </div>

        <!-- GROUP 3: PRESENSI & GERBANG -->
        <div>
          <div class="px-3 mb-2 text-[10px] font-black uppercase tracking-wider text-emerald-400/80">Presensi & Kehadiran</div>
          <div class="space-y-1">
            <a href="admin/index.php?menu=scanner_piket" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition">
              <i class="fas fa-qrcode w-5 text-center text-amber-400"></i>
              <span>Scanner Gerbang (Datang/Pulang)</span>
            </a>
            <a href="admin/index.php?menu=log_piket" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition">
              <i class="fas fa-clipboard-list w-5 text-center text-rose-400"></i>
              <span>Log Presensi Gerbang</span>
            </a>
            <a href="admin/index.php?menu=jadwal_piket" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition">
              <i class="fas fa-calendar-check w-5 text-center text-emerald-400"></i>
              <span>Jadwal Guru Piket</span>
            </a>
          </div>
        </div>

        <!-- GROUP 4: KEUANGAN & SPP -->
        <div>
          <div class="px-3 mb-2 text-[10px] font-black uppercase tracking-wider text-emerald-400/80">Keuangan</div>
          <div class="space-y-1">
            <a href="admin/index.php?menu=spp" class="sidebar-link flex items-center space-x-3 px-3 py-2.5 rounded-xl font-bold text-slate-300 hover:text-white hover:bg-emerald-900/40 transition">
              <i class="fas fa-wallet w-5 text-center text-amber-400"></i>
              <span>Tagihan & SPP Santri</span>
            </a>
          </div>
        </div>
      </div>
    </div>

    <!-- SIDEBAR FOOTER -->
    <div class="p-4 border-t border-emerald-900/60 bg-[#031510] flex items-center justify-between text-xs">
      <a href="index.php" target="_blank" class="text-emerald-400 hover:text-white transition flex items-center space-x-1.5 font-bold">
        <i class="fas fa-globe"></i>
        <span>Web Publik</span>
      </a>
      <a href="admin/logout.php" class="text-rose-400 hover:text-rose-300 transition flex items-center space-x-1.5 font-bold">
        <i class="fas fa-sign-out-alt"></i>
        <span>Keluar</span>
      </a>
    </div>
  </aside>

  <!-- ==================== AREA KONTEN UTAMA ==================== -->
  <div class="flex-1 flex flex-col min-w-0">
    
    <!-- TOPBAR -->
    <header class="h-16 bg-[#041a14]/90 border-b border-emerald-900/60 backdrop-blur px-4 sm:px-8 flex items-center justify-between sticky top-0 z-30">
      <div class="flex items-center space-x-3">
        <button type="button" onclick="document.getElementById('sidebar').classList.toggle('hidden')" class="lg:hidden w-10 h-10 rounded-xl bg-emerald-950 text-emerald-400 flex items-center justify-center hover:bg-emerald-900 transition">
          <i class="fas fa-bars"></i>
        </button>
        <div>
          <h1 class="text-base sm:text-lg font-black text-white flex items-center space-x-2">
            <span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span>
            <span>Registrasi Kartu RFID Santri</span>
          </h1>
          <p class="text-[11px] text-slate-400 hidden sm:block">ESP32 RC522 Reader Integration &amp; Instant Auto-Detect</p>
        </div>
      </div>
      <div class="flex items-center space-x-3">
        <a href="admin/index.php?menu=scanner_piket" class="hidden sm:inline-flex items-center space-x-2 px-3 py-1.5 rounded-xl bg-[#041d16] hover:bg-emerald-900/50 border border-emerald-800 text-emerald-300 text-xs font-bold transition">
          <i class="fas fa-qrcode text-amber-400"></i>
          <span>Scanner Gerbang</span>
        </a>
        <a href="admin/index.php?menu=santri" class="hidden sm:inline-flex items-center space-x-2 px-3 py-1.5 rounded-xl bg-[#041d16] hover:bg-emerald-900/50 border border-emerald-800 text-emerald-300 text-xs font-bold transition">
          <i class="fas fa-users"></i>
          <span>Data Santri</span>
        </a>
        <div class="px-3 py-1.5 rounded-xl bg-amber-500/20 text-amber-300 border border-amber-500/40 text-xs font-bold flex items-center space-x-2">
          <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
          <span>Online</span>
        </div>
      </div>
    </header>

    <!-- CONTENT BODY -->
    <main class="p-4 sm:p-6 lg:p-8 space-y-6 flex-1">

      <!-- ALERT MESSAGE -->
      <?php if (!empty($success_msg)): ?>
        <div class="p-4 rounded-2xl bg-emerald-950/80 border-2 border-emerald-500 text-emerald-200 text-xs shadow-xl flex items-center justify-between">
          <div class="flex items-center space-x-3">
            <div class="w-8 h-8 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-base shrink-0">
              <i class="fas fa-check-circle"></i>
            </div>
            <div>
              <div class="font-black text-white">Berhasil!</div>
              <div><?php echo htmlspecialchars($success_msg); ?></div>
            </div>
          </div>
          <button type="button" onclick="this.parentElement.remove()" class="text-emerald-400 hover:text-white"><i class="fas fa-times"></i></button>
        </div>
      <?php endif; ?>

      <?php if (!empty($error_msg)): ?>
        <div class="p-4 rounded-2xl bg-rose-950/80 border-2 border-rose-500 text-rose-200 text-xs shadow-xl flex items-center justify-between">
          <div class="flex items-center space-x-3">
            <div class="w-8 h-8 rounded-xl bg-rose-500/20 text-rose-400 flex items-center justify-center text-base shrink-0">
              <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div>
              <div class="font-black text-white">Perhatian:</div>
              <div><?php echo htmlspecialchars($error_msg); ?></div>
            </div>
          </div>
          <button type="button" onclick="this.parentElement.remove()" class="text-rose-400 hover:text-white"><i class="fas fa-times"></i></button>
        </div>
      <?php endif; ?>

      <!-- STATISTIK KARTU (4 KARTU) -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- CARD 1: TOTAL SANTRI -->
        <div class="glass-panel p-4 rounded-2xl border border-emerald-900/60 flex items-center space-x-3.5">
          <div class="w-11 h-11 rounded-xl bg-teal-500/20 text-teal-300 flex items-center justify-center text-lg shrink-0 border border-teal-500/40">
            <i class="fas fa-user-graduate"></i>
          </div>
          <div>
            <div class="text-[11px] font-bold text-slate-400">Total Santri</div>
            <div class="text-xl font-black text-white"><?php echo $totalSantri; ?> <span class="text-xs font-normal text-slate-400">Santri</span></div>
          </div>
        </div>

        <!-- CARD 2: KARTU TERDAFTAR -->
        <div class="glass-panel p-4 rounded-2xl border border-emerald-900/60 flex items-center space-x-3.5">
          <div class="w-11 h-11 rounded-xl bg-amber-500/20 text-amber-300 flex items-center justify-center text-lg shrink-0 border border-amber-500/40">
            <i class="fas fa-id-card"></i>
          </div>
          <div>
            <div class="text-[11px] font-bold text-amber-300/90">Sudah Punya RFID</div>
            <div class="text-xl font-black text-amber-400"><?php echo $totalRfidTerdaftar; ?> <span class="text-xs font-normal text-slate-400">Santri</span></div>
          </div>
        </div>

        <!-- CARD 3: BELUM TERDAFTAR -->
        <div class="glass-panel p-4 rounded-2xl border border-emerald-900/60 flex items-center space-x-3.5">
          <div class="w-11 h-11 rounded-xl bg-slate-800 text-slate-400 flex items-center justify-center text-lg shrink-0 border border-slate-700/60">
            <i class="fas fa-id-badge"></i>
          </div>
          <div>
            <div class="text-[11px] font-bold text-slate-400">Belum Ada Kartu</div>
            <div class="text-xl font-black text-slate-200"><?php echo $totalBelumRfid; ?> <span class="text-xs font-normal text-slate-400">Santri</span></div>
          </div>
        </div>

        <!-- CARD 4: ESP32 LIVE SENSOR -->
        <div class="glass-panel p-4 rounded-2xl border border-cyan-800/60 bg-gradient-to-br from-[#06291e] to-[#041a14] flex items-center space-x-3.5">
          <div class="relative w-11 h-11 rounded-xl bg-cyan-500/20 text-cyan-300 flex items-center justify-center text-lg shrink-0 border border-cyan-500/40">
            <i class="fas fa-microchip"></i>
            <span class="absolute -top-1 -right-1 w-3 h-3 rounded-full bg-cyan-400 pulse-indicator"></span>
          </div>
          <div>
            <div class="text-[11px] font-bold text-cyan-300">ESP32 RFID Sensor</div>
            <div class="text-xs font-bold text-white flex items-center space-x-1.5 mt-0.5" id="reader-stat-text">
              <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
              <span>Polling Aktif (1.5s)</span>
            </div>
          </div>
        </div>
      </div>

      <!-- ==================== DUA KOLOM: FORM (KIRI) & TABEL (KANAN) ==================== -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        <!-- ==================== KOLOM KIRI (FORM AKTIVASI KARTU RFID) ==================== -->
        <div class="lg:col-span-5 glass-panel p-5 sm:p-6 rounded-3xl border border-emerald-700/60 shadow-2xl relative">
          
          <div class="flex items-center justify-between pb-4 mb-5 border-b border-emerald-900/60">
            <div>
              <h2 class="text-base font-black text-white flex items-center space-x-2">
                <span class="w-8 h-8 rounded-xl bg-amber-500/20 text-amber-300 flex items-center justify-center text-sm border border-amber-500/30">
                  <i class="fas fa-id-card"></i>
                </span>
                <span>Aktivasi Kartu Santri</span>
              </h2>
              <p class="text-[11px] text-slate-400 mt-0.5">Tempel kartu ke ESP32, UID terisi otomatis.</p>
            </div>
            
            <!-- TOGGLE AUTO-DETECT -->
            <label class="flex items-center cursor-pointer space-x-2 text-[11px] font-bold text-emerald-300 bg-[#02100c] px-2.5 py-1.5 rounded-xl border border-emerald-800">
              <span>Auto-Detect</span>
              <input type="checkbox" id="toggle-polling" checked onchange="togglePolling(this.checked)" class="sr-only peer">
              <div class="w-8 h-4 bg-slate-800 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-3 after:w-3 after:transition-all peer-checked:bg-emerald-500 relative"></div>
            </label>
          </div>

          <!-- BANNER INDIKATOR ESP32 POLLING -->
          <div id="polling-banner" class="mb-5 p-3 rounded-2xl bg-[#031510] border border-cyan-800/80 flex items-center justify-between text-xs transition-all">
            <div class="flex items-center space-x-2.5">
              <span class="relative flex h-3 w-3">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-cyan-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-3 w-3 bg-cyan-500"></span>
              </span>
              <div>
                <span class="font-bold text-white text-[11px]" id="polling-status-desc">Mendengarkan Kartu Baru ESP32...</span>
                <span class="text-[10px] text-slate-400 block" id="polling-sub-desc">Tempelkan kartu RFID baru ke alat sensor</span>
              </div>
            </div>
            <button type="button" onclick="fetchLastUid(true)" title="Periksa UID Sekarang" class="px-2.5 py-1 rounded-lg bg-cyan-950 hover:bg-cyan-900 border border-cyan-700/60 text-cyan-300 text-[10px] font-bold transition flex items-center space-x-1">
              <i class="fas fa-sync-alt" id="refresh-icon"></i>
              <span>Cek</span>
            </button>
          </div>

          <!-- FORM REGISTRASI -->
          <form method="POST" action="registrasi_rfid.php" id="form-registrasi" class="space-y-4">
            <input type="hidden" name="action" value="save_rfid">

            <!-- 1. INPUT UID RFID -->
            <div>
              <label for="uid_rfid" class="block text-xs font-black text-amber-300 mb-1.5 flex items-center justify-between">
                <span><i class="fas fa-fingerprint mr-1"></i> UID KARTU RFID (HEX UPPERCASE)</span>
                <span class="text-[10px] text-slate-400 font-normal">Otomatis / Manual</span>
              </label>
              <div class="relative">
                <input 
                  type="text" 
                  name="uid_rfid" 
                  id="uid_rfid" 
                  required
                  placeholder="Contoh: A3B42C19"
                  autocomplete="off"
                  class="w-full pl-10 pr-24 py-3 rounded-xl bg-[#02100c] border-2 border-emerald-600/70 text-amber-300 font-mono font-black text-lg tracking-widest uppercase focus:outline-none focus:border-amber-400 transition"
                  oninput="this.value = this.value.toUpperCase().replace(/[^A-F0-9]/g, '')"
                >
                <div class="absolute left-3.5 top-3.5 text-slate-500">
                  <i class="fas fa-id-card"></i>
                </div>
                <button 
                  type="button" 
                  onclick="fetchLastUid(true)" 
                  class="absolute right-2 top-2 px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-xs shadow transition flex items-center space-x-1"
                >
                  <i class="fas fa-download text-[10px]"></i>
                  <span>Ambil</span>
                </button>
              </div>
              <p class="text-[10px] text-slate-400 mt-1 flex items-center space-x-1">
                <i class="fas fa-info-circle text-emerald-400"></i>
                <span>Kolom ini otomatis terisi saat kartu baru ditempelkan ke ESP32.</span>
              </p>
            </div>

            <!-- 2. DROPDOWN PILIH SANTRI -->
            <div>
              <label for="select-nis" class="block text-xs font-black text-emerald-300 mb-1.5 flex items-center justify-between">
                <span><i class="fas fa-user-graduate mr-1"></i> PILIH SANTRI DARI DATABASE</span>
                <span class="text-[10px] text-slate-400 font-normal"><?php echo $totalSantri; ?> Santri Terdata</span>
              </label>
              <select 
                name="nis" 
                id="select-nis" 
                required 
                onchange="updateSelectedSantriPreview(this.value)"
                class="w-full px-3.5 py-3 rounded-xl bg-[#02100c] border border-emerald-700/80 text-white font-bold text-xs focus:outline-none focus:border-emerald-400 transition"
              >
                <option value="">-- Cari / Pilih Santri Berdasarkan NIS &amp; Nama --</option>
                <?php foreach ($santriList as $s): ?>
                  <?php 
                    $hasRfid = !empty($s['uid_rfid']);
                    $rfidText = $hasRfid ? " [RFID: {$s['uid_rfid']}]" : " [BELUM ADA KARTU]";
                    $kelasText = $s['sekolah_formal'] ?: ($s['kelas_madin'] ?: 'Santri');
                  ?>
                  <option 
                    value="<?php echo htmlspecialchars($s['nis']); ?>"
                    data-nama="<?php echo htmlspecialchars($s['nama']); ?>"
                    data-kelas="<?php echo htmlspecialchars($kelasText); ?>"
                    data-asrama="<?php echo htmlspecialchars($s['asrama'] ?? '-'); ?>"
                    data-uid="<?php echo htmlspecialchars($s['uid_rfid'] ?? ''); ?>"
                    data-gender="<?php echo htmlspecialchars($s['gender'] ?? 'Putra'); ?>"
                  >
                    <?php echo htmlspecialchars($s['nis'] . ' - ' . $s['nama'] . ' (' . $kelasText . ')' . $rfidText); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <!-- 3. PREVIEW SANTRI YANG DIPILIH -->
            <div id="santri-preview-card" class="p-3.5 rounded-2xl bg-[#031510] border border-emerald-900/60 hidden transition-all">
              <div class="flex items-center space-x-3">
                <img id="preview-avatar" src="images/avatar-santri-putra.svg" alt="Avatar" class="w-12 h-12 rounded-xl object-cover bg-emerald-950 border border-emerald-700/50 shrink-0">
                <div class="min-w-0 flex-1">
                  <div class="font-black text-white text-xs truncate" id="preview-nama">Nama Santri</div>
                  <div class="text-[10px] text-slate-400 font-mono mt-0.5" id="preview-nis">NIS: -</div>
                  <div class="text-[10px] text-emerald-400 mt-0.5" id="preview-kelas">Kelas: -</div>
                </div>
                <div class="text-right" id="preview-status-badge">
                  <!-- status badge inserted by js -->
                </div>
              </div>
            </div>

            <!-- 4. TOMBOL SUBMIT -->
            <div class="pt-2 flex items-center space-x-2.5">
              <button 
                type="submit" 
                class="flex-1 py-3 px-4 rounded-xl bg-gradient-to-r from-emerald-600 via-emerald-500 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-black text-xs shadow-lg shadow-emerald-950 transition flex items-center justify-center space-x-2"
              >
                <i class="fas fa-check-circle text-sm"></i>
                <span>Simpan &amp; Aktifkan Kartu</span>
              </button>
              <button 
                type="button" 
                onclick="resetFormAktivasi()" 
                class="px-4 py-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs transition"
                title="Reset Form"
              >
                <i class="fas fa-undo"></i>
              </button>
            </div>
          </form>

          <!-- PETUNJUK RINGKAS -->
          <div class="mt-5 p-3 rounded-xl bg-emerald-950/40 border border-emerald-900/60 text-[11px] text-slate-400 space-y-1">
            <div class="font-bold text-emerald-300 flex items-center space-x-1.5">
              <i class="fas fa-lightbulb text-amber-400"></i>
              <span>Cara Cepat Mendaftarkan Kartu Baru:</span>
            </div>
            <ol class="list-decimal list-inside space-y-0.5 pl-1 text-[10.5px]">
              <li>Tempelkan kartu RFID baru ke alat sensor ESP32 di gerbang/meja.</li>
              <li>Kolom <strong>UID Kartu RFID</strong> akan terisi otomatis secara *real-time*.</li>
              <li>Pilih nama santri dari dropdown, lalu klik <strong>Simpan &amp; Aktifkan Kartu</strong>.</li>
            </ol>
          </div>

        </div>

        <!-- ==================== KOLOM KANAN (TABEL SELURUH SANTRI & PENCARIAN) ==================== -->
        <div class="lg:col-span-7 glass-panel p-5 sm:p-6 rounded-3xl border border-emerald-800/60 shadow-2xl space-y-4">
          
          <!-- HEADER & FILTER PENCARIAN -->
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-emerald-900/60">
            <div>
              <h2 class="text-base font-black text-white flex items-center space-x-2">
                <span class="w-8 h-8 rounded-xl bg-emerald-600/30 text-emerald-400 flex items-center justify-center text-sm border border-emerald-500/40">
                  <i class="fas fa-list-check"></i>
                </span>
                <span>Daftar Kartu RFID Seluruh Santri</span>
              </h2>
              <p class="text-[11px] text-slate-400 mt-0.5">Kelola, ganti, atau reset kepemilikan kartu RFID santri.</p>
            </div>

            <!-- QUICK FILTER PILLS -->
            <div class="flex items-center space-x-1.5 text-[11px] font-bold">
              <button type="button" onclick="setTableFilter('all')" id="filter-btn-all" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white transition">Semua (<?php echo $totalSantri; ?>)</button>
              <button type="button" onclick="setTableFilter('has_rfid')" id="filter-btn-has" class="px-2.5 py-1 rounded-lg bg-[#031510] border border-emerald-900 text-amber-300 hover:text-white transition">Ber-RFID (<?php echo $totalRfidTerdaftar; ?>)</button>
              <button type="button" onclick="setTableFilter('no_rfid')" id="filter-btn-no" class="px-2.5 py-1 rounded-lg bg-[#031510] border border-emerald-900 text-slate-400 hover:text-white transition">Belum (<?php echo $totalBelumRfid; ?>)</button>
            </div>
          </div>

          <!-- SEARCH INPUT BAR -->
          <div class="relative">
            <input 
              type="text" 
              id="search-input" 
              placeholder="Cari berdasarkan Nama Santri, NIS, UID Kartu, Kelas, atau Asrama..." 
              oninput="filterSantriTable()"
              class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-[#02100c] border border-emerald-700/70 text-white text-xs focus:outline-none focus:border-amber-400 transition"
            >
            <div class="absolute left-3.5 top-3 text-slate-500 text-xs">
              <i class="fas fa-search"></i>
            </div>
            <button 
              type="button" 
              onclick="document.getElementById('search-input').value=''; filterSantriTable();" 
              class="absolute right-3 top-2.5 text-slate-500 hover:text-white text-xs"
              title="Bersihkan Pencarian"
            >
              <i class="fas fa-times"></i>
            </button>
          </div>

          <!-- TABEL DATA SANTRI -->
          <div class="overflow-x-auto rounded-2xl border border-emerald-900/60">
            <table class="w-full text-left text-xs text-slate-300 divide-y divide-emerald-900/60" id="table-santri">
              <thead class="bg-[#031510] text-[11px] font-black uppercase tracking-wider text-slate-400">
                <tr>
                  <th class="py-3 px-3 text-center w-10">No</th>
                  <th class="py-3 px-3">Santri &amp; NIS</th>
                  <th class="py-3 px-3">Kelas &amp; Asrama</th>
                  <th class="py-3 px-3">Status Kartu RFID</th>
                  <th class="py-3 px-3 text-center w-28">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-emerald-950/60 bg-[#041a14]/60" id="tbody-santri">
                <?php if (empty($santriList)): ?>
                  <tr>
                    <td colspan="5" class="py-8 text-center text-slate-500 font-bold">Belum ada data santri di sistem.</td>
                  </tr>
                <?php else: ?>
                  <?php $no = 1; foreach ($santriList as $s): ?>
                    <?php 
                      $hasRfid = !empty($s['uid_rfid']);
                      $uidVal = $hasRfid ? strtoupper($s['uid_rfid']) : '';
                      $avatar = ($s['gender'] ?? 'Putra') === 'Putri' ? 'images/avatar-santri-putri.svg' : 'images/avatar-santri-putra.svg';
                      $kelasFormal = $s['sekolah_formal'] ?: '-';
                      $kelasMadin = $s['kelas_madin'] ?: '-';
                      $asrama = $s['asrama'] ?: 'Santri Laju';
                    ?>
                    <tr 
                      class="hover:bg-emerald-900/20 transition santri-row"
                      data-nama="<?php echo htmlspecialchars(strtolower($s['nama'])); ?>"
                      data-nis="<?php echo htmlspecialchars(strtolower($s['nis'])); ?>"
                      data-uid="<?php echo htmlspecialchars(strtolower($uidVal)); ?>"
                      data-kelas="<?php echo htmlspecialchars(strtolower($kelasFormal . ' ' . $kelasMadin)); ?>"
                      data-asrama="<?php echo htmlspecialchars(strtolower($asrama)); ?>"
                      data-has-rfid="<?php echo $hasRfid ? '1' : '0'; ?>"
                    >
                      <td class="py-3 px-3 text-center font-mono text-slate-500 text-[11px]"><?php echo $no++; ?></td>
                      <td class="py-3 px-3">
                        <div class="flex items-center space-x-2.5">
                          <img src="<?php echo htmlspecialchars($avatar); ?>" alt="Avatar" class="w-8 h-8 rounded-lg bg-emerald-950 border border-emerald-800/40 object-cover shrink-0">
                          <div class="min-w-0">
                            <div class="font-black text-white text-xs truncate max-w-[160px] sm:max-w-[200px]"><?php echo htmlspecialchars($s['nama']); ?></div>
                            <div class="text-[10px] text-slate-400 font-mono">NIS: <?php echo htmlspecialchars($s['nis']); ?></div>
                          </div>
                        </div>
                      </td>
                      <td class="py-3 px-3 text-[11px]">
                        <div class="text-white font-bold truncate max-w-[140px]"><?php echo htmlspecialchars($kelasFormal); ?></div>
                        <div class="text-[10px] text-emerald-400 truncate max-w-[140px]">Madin: <?php echo htmlspecialchars($kelasMadin); ?></div>
                      </td>
                      <td class="py-3 px-3 whitespace-nowrap">
                        <?php if ($hasRfid): ?>
                          <span class="inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-lg bg-amber-500/20 text-amber-300 border border-amber-500/50 font-mono font-black text-xs shadow-sm">
                            <i class="fas fa-id-card text-amber-400"></i>
                            <span>UID: <?php echo htmlspecialchars($uidVal); ?></span>
                          </span>
                        <?php else: ?>
                          <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg bg-slate-800 text-slate-400 border border-slate-700/60 text-[10px] font-bold">
                            <i class="fas fa-times-circle text-slate-500"></i>
                            <span>Belum terdaftar</span>
                          </span>
                        <?php endif; ?>
                      </td>
                      <td class="py-3 px-3 text-center whitespace-nowrap">
                        <div class="inline-flex items-center space-x-1.5">
                          <!-- TOMBOL GANTI KARTU -->
                          <button 
                            type="button" 
                            onclick="selectSantriForEdit('<?php echo htmlspecialchars($s['nis']); ?>', '<?php echo htmlspecialchars($uidVal); ?>')"
                            class="px-2.5 py-1 rounded-lg bg-emerald-700/50 hover:bg-emerald-600 text-emerald-200 hover:text-white border border-emerald-600/50 text-[10px] font-bold transition flex items-center space-x-1"
                            title="Ganti / Pasang Kartu RFID"
                          >
                            <i class="fas fa-exchange-alt"></i>
                            <span>Ganti</span>
                          </button>
                          
                          <!-- TOMBOL LEPAS / RESET KARTU -->
                          <?php if ($hasRfid): ?>
                            <button 
                              type="button" 
                              onclick="confirmResetKartu('<?php echo htmlspecialchars($s['nis']); ?>', '<?php echo htmlspecialchars($s['nama']); ?>', '<?php echo htmlspecialchars($uidVal); ?>')"
                              class="px-2.5 py-1 rounded-lg bg-rose-950/60 hover:bg-rose-800 text-rose-300 hover:text-white border border-rose-700/50 text-[10px] font-bold transition flex items-center space-x-1"
                              title="Lepas / Reset Kartu Ini"
                            >
                              <i class="fas fa-trash-alt"></i>
                              <span>Lepas</span>
                            </button>
                          <?php else: ?>
                            <button disabled class="px-2.5 py-1 rounded-lg bg-slate-900 text-slate-600 text-[10px] font-bold cursor-not-allowed">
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

          <!-- KETERANGAN BAWAH TABEL -->
          <div class="flex items-center justify-between text-[11px] text-slate-400 pt-2 border-t border-emerald-900/60">
            <span id="showing-counter">Menampilkan <?php echo $totalSantri; ?> santri</span>
            <span class="text-amber-400 font-bold"><i class="fas fa-shield-alt mr-1"></i> Data Tersinkronisasi Otomatis</span>
          </div>

        </div>

      </div>

    </main>

  </div>

  <!-- ==================== MODAL KONFIRMASI LEPAS KARTU ==================== -->
  <div id="modal-reset" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="glass-panel p-6 rounded-3xl border border-rose-700/60 max-w-md w-full shadow-2xl animate-fade-in text-center">
      <div class="w-14 h-14 rounded-2xl bg-rose-500/20 text-rose-400 flex items-center justify-center text-2xl mx-auto mb-4 border border-rose-500/30">
        <i class="fas fa-exclamation-triangle"></i>
      </div>
      <h3 class="text-base font-black text-white mb-1">Lepas Kartu RFID Santri?</h3>
      <p class="text-xs text-slate-300 leading-relaxed mb-4">
        Kartu RFID dengan kode UID <strong class="text-amber-300 font-mono font-bold" id="modal-reset-uid">-</strong> milik <strong class="text-white" id="modal-reset-nama">-</strong> akan dilepas dan dinonaktifkan dari sistem absensi gerbang.
      </p>

      <form method="POST" action="registrasi_rfid.php" class="flex items-center justify-center space-x-3">
        <input type="hidden" name="action" value="remove_rfid">
        <input type="hidden" name="nis" id="modal-reset-nis" value="">
        <button 
          type="button" 
          onclick="document.getElementById('modal-reset').classList.add('hidden')" 
          class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs transition"
        >
          Batal
        </button>
        <button 
          type="submit" 
          class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-black text-xs shadow-lg shadow-rose-950 transition flex items-center space-x-1.5"
        >
          <i class="fas fa-trash-alt"></i>
          <span>Ya, Lepas Kartu</span>
        </button>
      </form>
    </div>
  </div>

  <!-- ==================== CLIENT JAVASCRIPT ==================== -->
  <script>
    // Audio Context Synthesizer untuk Beep Sukses
    let audioCtx = null;
    function playBeepChime() {
      try {
        if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        if (audioCtx.state === 'suspended') audioCtx.resume();
        const now = audioCtx.currentTime;
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.type = 'sine';
        osc.frequency.setValueAtTime(659.25, now); // E5
        osc.frequency.setValueAtTime(880.00, now + 0.1); // A5
        gain.gain.setValueAtTime(0.2, now);
        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.35);
        osc.start(now);
        osc.stop(now + 0.35);
      } catch (e) {
        console.warn('Audio synth error:', e);
      }
    }

    // =========================================================================
    // 1. POLLING OTOMATIS SETIAP 1.5 DETIK KE registrasi_rfid.php?get_last_uid=1
    // =========================================================================
    let isPollingActive = true;
    let lastDetectedUid = '';
    let pollingTimer = null;

    function togglePolling(isActive) {
      isPollingActive = isActive;
      const desc = document.getElementById('polling-status-desc');
      const sub = document.getElementById('polling-sub-desc');
      const stat = document.getElementById('reader-stat-text');

      if (isActive) {
        desc.innerText = 'Mendengarkan Kartu Baru ESP32...';
        sub.innerText = 'Tempelkan kartu RFID baru ke alat sensor';
        stat.innerHTML = '<span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span><span>Polling Aktif (1.5s)</span>';
      } else {
        desc.innerText = 'Auto-Detect Dijeda Manual';
        sub.innerText = 'Aktifkan toggle untuk mendengarkan kartu baru';
        stat.innerHTML = '<span class="w-2 h-2 rounded-full bg-slate-500"></span><span>Polling Dijeda</span>';
      }
    }

    function fetchLastUid(manual = false) {
      if (!isPollingActive && !manual) return;

      const refreshIcon = document.getElementById('refresh-icon');
      if (manual && refreshIcon) refreshIcon.classList.add('fa-spin');

      fetch('registrasi_rfid.php?get_last_uid=1')
        .then(res => res.json())
        .then(data => {
          if (data && data.success && data.uid) {
            const uidInput = document.getElementById('uid_rfid');
            const newUid = data.uid.toUpperCase();

            // Jika UID baru berbeda dari yang sebelumnya atau manual diminta
            if (newUid !== lastDetectedUid || manual) {
              lastDetectedUid = newUid;
              uidInput.value = newUid;

              // Efek Flash & Suara Chime
              uidInput.classList.remove('highlight-flash');
              void uidInput.offsetWidth; // re-trigger animation
              uidInput.classList.add('highlight-flash');
              playBeepChime();

              // Update deskripsi
              document.getElementById('polling-status-desc').innerText = 'Kartu Terdeteksi: ' + newUid;
              document.getElementById('polling-sub-desc').innerText = 'Waktu Tap: ' + (data.time || 'Baru Saja') + ' WIB';
            }
          } else if (manual) {
            alert('Belum ada kartu baru yang terdeteksi di alat ESP32.');
          }
        })
        .catch(err => {
          console.warn('Polling error:', err);
        })
        .finally(() => {
          if (refreshIcon) refreshIcon.classList.remove('fa-spin');
        });
    }

    // Jalankan timer polling setiap 1500 ms (1.5 detik)
    pollingTimer = setInterval(() => {
      fetchLastUid(false);
    }, 1500);

    // =========================================================================
    // 2. PREVIEW SANTRI YANG DIPILIH DARI DROPDOWN
    // =========================================================================
    function updateSelectedSantriPreview(nis) {
      const select = document.getElementById('select-nis');
      const card = document.getElementById('santri-preview-card');
      if (!nis) {
        card.classList.add('hidden');
        return;
      }

      const opt = select.options[select.selectedIndex];
      if (!opt) return;

      const nama = opt.getAttribute('data-nama') || '-';
      const kelas = opt.getAttribute('data-kelas') || '-';
      const asrama = opt.getAttribute('data-asrama') || '-';
      const uid = opt.getAttribute('data-uid') || '';
      const gender = opt.getAttribute('data-gender') || 'Putra';

      document.getElementById('preview-nama').innerText = nama;
      document.getElementById('preview-nis').innerText = 'NIS: ' + nis;
      document.getElementById('preview-kelas').innerText = kelas + ' • ' + asrama;
      document.getElementById('preview-avatar').src = gender === 'Putri' ? 'images/avatar-santri-putri.svg' : 'images/avatar-santri-putra.svg';

      const badgeWrap = document.getElementById('preview-status-badge');
      if (uid) {
        badgeWrap.innerHTML = `
          <span class="px-2.5 py-1 rounded-lg bg-amber-500/20 text-amber-300 border border-amber-500/40 text-[10px] font-mono font-bold block">
            <i class="fas fa-id-card mr-1"></i>${uid}
          </span>
          <span class="text-[9px] text-amber-400/80 block mt-0.5">Sudah Ada Kartu</span>
        `;
      } else {
        badgeWrap.innerHTML = `
          <span class="px-2.5 py-1 rounded-lg bg-slate-800 text-slate-400 border border-slate-700/60 text-[10px] font-bold block">
            Belum Ber-RFID
          </span>
        `;
      }

      card.classList.remove('hidden');
    }

    // =========================================================================
    // 3. GANTI / PASANG KARTU DARI TABEL
    // =========================================================================
    function selectSantriForEdit(nis, currentUid) {
      const select = document.getElementById('select-nis');
      select.value = nis;
      updateSelectedSantriPreview(nis);

      const uidInput = document.getElementById('uid_rfid');
      if (currentUid) {
        uidInput.value = currentUid;
      }
      
      // Scroll halus ke form dan beri fokus
      document.getElementById('form-registrasi').scrollIntoView({ behavior: 'smooth', block: 'center' });
      uidInput.focus();
      uidInput.select();
    }

    function resetFormAktivasi() {
      document.getElementById('uid_rfid').value = '';
      document.getElementById('select-nis').value = '';
      document.getElementById('santri-preview-card').classList.add('hidden');
    }

    // =========================================================================
    // 4. MODAL KONFIRMASI RESET KARTU
    // =========================================================================
    function confirmResetKartu(nis, nama, uid) {
      document.getElementById('modal-reset-nis').value = nis;
      document.getElementById('modal-reset-nama').innerText = nama;
      document.getElementById('modal-reset-uid').innerText = uid;
      document.getElementById('modal-reset').classList.remove('hidden');
    }

    // =========================================================================
    // 5. PENCARIAN & FILTER TABEL SANTRI
    // =========================================================================
    let currentTableFilter = 'all';

    function setTableFilter(filter) {
      currentTableFilter = filter;
      document.getElementById('filter-btn-all').className = filter === 'all' ? 'px-2.5 py-1 rounded-lg bg-emerald-600 text-white transition' : 'px-2.5 py-1 rounded-lg bg-[#031510] border border-emerald-900 text-slate-400 hover:text-white transition';
      document.getElementById('filter-btn-has').className = filter === 'has_rfid' ? 'px-2.5 py-1 rounded-lg bg-amber-600 text-white transition' : 'px-2.5 py-1 rounded-lg bg-[#031510] border border-emerald-900 text-amber-300 hover:text-white transition';
      document.getElementById('filter-btn-no').className = filter === 'no_rfid' ? 'px-2.5 py-1 rounded-lg bg-slate-700 text-white transition' : 'px-2.5 py-1 rounded-lg bg-[#031510] border border-emerald-900 text-slate-400 hover:text-white transition';
      filterSantriTable();
    }

    function filterSantriTable() {
      const q = (document.getElementById('search-input').value || '').toLowerCase().trim();
      const rows = document.querySelectorAll('.santri-row');
      let visibleCount = 0;

      rows.forEach(row => {
        const nama = row.getAttribute('data-nama') || '';
        const nis = row.getAttribute('data-nis') || '';
        const uid = row.getAttribute('data-uid') || '';
        const kelas = row.getAttribute('data-kelas') || '';
        const asrama = row.getAttribute('data-asrama') || '';
        const hasRfid = row.getAttribute('data-has-rfid') === '1';

        // Filter tab check
        let matchFilter = true;
        if (currentTableFilter === 'has_rfid') matchFilter = hasRfid;
        if (currentTableFilter === 'no_rfid') matchFilter = !hasRfid;

        // Query text search check
        let matchSearch = true;
        if (q) {
          matchSearch = nama.includes(q) || nis.includes(q) || uid.includes(q) || kelas.includes(q) || asrama.includes(q);
        }

        if (matchFilter && matchSearch) {
          row.style.display = '';
          visibleCount++;
        } else {
          row.style.display = 'none';
        }
      });

      document.getElementById('showing-counter').innerText = 'Menampilkan ' + visibleCount + ' santri';
    }
  </script>

</body>
</html>
