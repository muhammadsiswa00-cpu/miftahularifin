<?php
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
require_once __DIR__ . '/includes/data_helper.php';

// Handle direct login from Portal Santri & Wali modal on index.php
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['nis'])) {
    $inputNis = trim((string)($_POST['nis'] ?? ''));
    $inputPass = trim((string)($_POST['tanggal_lahir'] ?? ''));
    $santriWali = find_santri_by_nis($inputNis);

    if ($santriWali) {
        $tglLahir = trim((string)($santriWali['tanggal_lahir'] ?? ''));
        $validPasses = [];
        if ($tglLahir !== '') {
            $validPasses[] = $tglLahir; // YYYY-MM-DD
            if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tglLahir, $m)) {
                $y = $m[1]; $mo = $m[2]; $d = $m[3];
                $validPasses[] = "$y/$mo/$d";
                $validPasses[] = "$d-$mo-$y";
                $validPasses[] = "$d/$mo/$y";
                $validPasses[] = "$d$mo$y";
                $validPasses[] = "$mo/$d/$y";
                $validPasses[] = "$mo-$d-$y";
                // Also support unpadded day/month e.g. 7/8/2010 or 8/7/2010
                $dInt = (int)$d; $moInt = (int)$mo;
                $validPasses[] = "$dInt/$moInt/$y";
                $validPasses[] = "$dInt-$moInt-$y";
                $validPasses[] = "$moInt/$dInt/$y";
                $validPasses[] = "$moInt-$dInt-$y";
            }
        } else {
            $validPasses[] = $santriWali['nis'];
        }

        if (in_array($inputPass, $validPasses, true)) {
            $_SESSION['mifa_admin_logged'] = true;
            $_SESSION['mifa_admin_role'] = 'wali';
            $_SESSION['mifa_admin_user'] = $santriWali['nis'];
            $_SESSION['mifa_wali_nis'] = $santriWali['nis'];
            $namaWaliSantri = trim((string)($santriWali['wali'] ?? ''));
            $_SESSION['mifa_user_nama'] = $namaWaliSantri !== '' ? ('Bapak/Ibu ' . $namaWaliSantri) : ('Wali ' . $santriWali['nama']);
            header('Location: portal-wali.php');
            exit;
        }
    }

    header('Location: index.php?wali_err=1&nis=' . urlencode($inputNis));
    exit;
}

// Check wali session
if (empty($_SESSION['mifa_admin_logged']) || ($_SESSION['mifa_admin_role'] ?? '') !== 'wali') {
    header('Location: index.php?open_portal=1');
    exit;
}

// Handle Upload Bukti Transfer from Wali
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'upload_bukti_spp') {
    $billId = trim((string)($_POST['bill_id'] ?? ''));
    $billNis = trim((string)($_POST['bill_nis'] ?? ''));
    $catatan = trim((string)($_POST['catatan_wali'] ?? ''));
    $uploadDir = __DIR__ . '/uploads/bukti_spp/';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0777, true);
    }

    if (!empty($_FILES['bukti_bayar']['tmp_name']) && is_uploaded_file($_FILES['bukti_bayar']['tmp_name'])) {
        $origName = $_FILES['bukti_bayar']['name'] ?? 'bukti.jpg';
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
        if (in_array($ext, $allowedExt, true)) {
            $safeName = 'bukti_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $billNis) . '_' . time() . '.' . $ext;
            $destPath = $uploadDir . $safeName;
            if (move_uploaded_file($_FILES['bukti_bayar']['tmp_name'], $destPath)) {
                submit_spp_bukti_transfer($billId, 'uploads/bukti_spp/' . $safeName, $catatan);
                header('Location: portal-wali.php?nis=' . urlencode($billNis) . '&tab=billing&upload_ok=1');
                exit;
            }
        }
        header('Location: portal-wali.php?nis=' . urlencode($billNis) . '&tab=billing&upload_err=Format%20file%20harus%20JPG%2C%20PNG%2C%20WEBP%2C%20atau%20PDF.');
        exit;
    }
    header('Location: portal-wali.php?nis=' . urlencode($billNis) . '&tab=billing&upload_err=Silakan%20pilih%20file%20bukti%20pembayaran%20terlebih%20dahulu.');
    exit;
}

$activeUsername = $_SESSION['mifa_admin_user'] ?? 'wali_santri';
$waliNisSession = $_SESSION['mifa_wali_nis'] ?? '';
$userRecord = find_user_by_username($activeUsername);
$namaWali = $_SESSION['mifa_user_nama'] ?? ($userRecord['nama_lengkap'] ?? 'Bpk/Ibu Wali Santri');

// Fetch children for this wali (supports NIS login & multi-child)
$children = get_wali_children($activeUsername, $waliNisSession);

// Fallback only for demo account when no linked children exist
if (empty($children) && $waliNisSession === '') {
    $all = get_all_santri();
    $children = array_slice($all, 0, 2);
}

// Active selected child
$activeChildNis = $_GET['nis'] ?? ($children[0]['nis'] ?? '');
$activeChild = null;
foreach ($children as $c) {
    if ($c['nis'] === $activeChildNis) {
        $activeChild = $c;
        break;
    }
}
if (!$activeChild && !empty($children)) {
    $activeChild = $children[0];
    $activeChildNis = $activeChild['nis'];
}

$sppConfig = get_spp_config();
$isMondok = $activeChild ? is_santri_mondok($activeChild) : false;
$isFormal = $activeChild ? is_santri_formal($activeChild) : false;

// Child's attendance history (Gerbang & Kelas Mapel)
$allGate = get_all_absen_gerbang();
$childGateHistory = array_values(array_filter($allGate, fn($g) => ($g['santri_nis'] ?? '') === $activeChildNis));

$allAbsenKelas = function_exists('get_all_absensi_kelas') ? get_all_absensi_kelas() : [];
$childAbsenKelas = array_values(array_filter($allAbsenKelas, fn($ak) => trim((string)($ak['santri_nis'] ?? '')) === trim((string)$activeChildNis)));
$rekapAbsen = ['Hadir' => 0, 'Sakit' => 0, 'Izin' => 0, 'Alfa' => 0];
foreach ($childAbsenKelas as $ak) {
    $st = ucfirst(strtolower(trim((string)($ak['status'] ?? 'Hadir'))));
    if (isset($rekapAbsen[$st])) {
        $rekapAbsen[$st]++;
    }
}

// Child's SPP bills (filtered by Mondok vs Tidak Mondok rule)
$rawSpp = get_spp_by_santri($activeChildNis);
$childSpp = $activeChild ? filter_spp_for_santri($rawSpp, $activeChild) : [];

$filterTahun = $_GET['tahun'] ?? '';
$availableYears = [];
$totalTunggakan = 0;
$jumlahBelumLunas = 0;
foreach ($childSpp as $spItem) {
    $thn = (string)($spItem['periode_tahun'] ?? date('Y'));
    if ($thn !== '' && !in_array($thn, $availableYears, true)) {
        $availableYears[] = $thn;
    }
    if (($spItem['status'] ?? '') !== 'Lunas') {
        $totalTunggakan += (float)($spItem['nominal'] ?? 0);
        $jumlahBelumLunas++;
    }
}
rsort($availableYears);

$filteredChildSpp = $filterTahun !== ''
    ? array_values(array_filter($childSpp, fn($b) => (string)($b['periode_tahun'] ?? '') === $filterTahun))
    : $childSpp;

// Child's academic journal & lessons
$allJurnal = get_all_jurnal();
$childJurnal = array_values(array_filter($allJurnal, function($j) use ($activeChild) {
    if (!$activeChild) return false;
    $kls = strtolower($activeChild['sekolah_formal'] ?? '');
    $mad = strtolower($activeChild['kelas_madin'] ?? '');
    $jKls = strtolower($j['kelas'] ?? '');
    return ($jKls !== '' && (str_contains($kls, $jKls) || str_contains($mad, $jKls) || str_contains($jKls, 'smp') || str_contains($jKls, 'sma') || str_contains($jKls, 'madin')));
}));
if (empty($childJurnal)) {
    $childJurnal = array_slice($allJurnal, 0, 3);
}

$activeTab = $_GET['tab'] ?? 'beranda';
$validTabs = ['beranda', 'profil', 'billing', 'akademik', 'absensi'];
if (!in_array($activeTab, $validTabs, true)) {
    $activeTab = 'beranda';
}

$displayWaliName = $namaWali;
if ($activeChild && !empty($activeChild['wali'])) {
    $displayWaliName = 'Bapak/Ibu ' . $activeChild['wali'];
}

function format_tgl_indo_wali($ymd) {
    $ymd = trim((string)$ymd);
    if ($ymd === '') return '-';
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $ymd, $m)) {
        $bln = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];
        return ((int)$m[3]) . ' ' . ($bln[(int)$m[2]] ?? $m[2]) . ' ' . $m[1];
    }
    return $ymd;
}

$waBendaharaRaw = preg_replace('/[^0-9]/', '', (string)($sppConfig['wa_bendahara'] ?? ''));
if (str_starts_with($waBendaharaRaw, '0')) {
    $waBendaharaRaw = '62' . substr($waBendaharaRaw, 1);
}
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Portal Wali Santri - PP Miftahul Arifin</title>
  <link rel="icon" type="image/png" href="images/logo.png">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="css/custom.css">
  <style>
    @media print {
      body * { visibility: hidden; }
      #printable-kwitansi, #printable-kwitansi * { visibility: visible; }
      #printable-kwitansi { position: absolute; left: 0; top: 0; width: 100%; }
      .no-print { display: none !important; }
    }
  </style>
</head>
<body class="bg-slate-950 text-slate-100 dark:bg-[#061813] min-h-screen antialiased selection:bg-emerald-600 selection:text-white pb-20 sm:pb-8">

  <!-- Header Navbar Portal Wali -->
  <header class="sticky top-0 z-40 bg-[#051f18]/95 backdrop-blur-md border-b border-emerald-900/50 no-print">
    <div class="max-w-5xl mx-auto px-4 py-3.5 flex items-center justify-between">
      <div class="flex items-center space-x-3">
        <?php if ($activeTab !== 'beranda'): ?>
          <a href="portal-wali.php?nis=<?php echo urlencode($activeChildNis); ?>&tab=beranda" class="w-9 h-9 rounded-xl bg-emerald-950/90 border border-emerald-700/50 text-emerald-300 hover:text-white flex items-center justify-center transition">
            <i class="fas fa-chevron-left text-xs"></i>
          </a>
        <?php else: ?>
          <a href="index.php">
            <img src="images/logo.png" alt="Logo" class="w-10 h-10 object-contain filter drop-shadow">
          </a>
        <?php endif; ?>
        <div>
          <span class="text-[10px] font-bold text-amber-400 block tracking-widest uppercase font-mono">PORTAL WALI SANTRI</span>
          <h1 class="text-sm sm:text-base font-black text-white leading-tight">PP Miftahul Arifin</h1>
        </div>
      </div>

      <div class="flex items-center space-x-2 text-xs">
        <a href="index.php" class="px-3 py-1.5 rounded-full bg-slate-900 hover:bg-slate-800 text-slate-300 hover:text-white border border-slate-700 font-bold transition">
          <i class="fas fa-home mr-1"></i> <span class="hidden sm:inline">Web</span>
        </a>
        <a href="admin/logout.php?redirect=home" onclick="return confirm('Keluar dari portal wali?');" class="px-3 py-1.5 rounded-full bg-rose-950/60 hover:bg-rose-900 text-rose-300 border border-rose-800/50 font-bold transition">
          <i class="fas fa-sign-out-alt mr-1"></i> <span class="hidden sm:inline">Logout</span>
        </a>
      </div>
    </div>
  </header>

  <main class="max-w-5xl mx-auto px-4 py-5 sm:py-7 space-y-5">

    <?php if (!$activeChild): ?>
      <div class="p-8 rounded-3xl bg-[#051c16] border border-emerald-700/40 text-center space-y-3">
        <i class="fas fa-user-slash text-4xl text-amber-400"></i>
        <h2 class="text-lg font-black text-white">Data Santri Tidak Ditemukan</h2>
        <p class="text-xs text-slate-400">Akun wali ini belum terhubung ke data santri manapun. Silakan login menggunakan NIS anak dan Tanggal Lahir anak.</p>
        <a href="admin/login.php?role=wali" class="inline-block px-5 py-2.5 rounded-xl bg-amber-400 text-slate-950 font-black text-xs">Login Ulang</a>
      </div>
    <?php else: ?>

      <!-- Child Selector (Jika Wali Memiliki > 1 Anak) -->
      <?php if (count($children) > 1): ?>
        <div class="bg-[#031510] p-2.5 rounded-2xl border border-emerald-700/50 flex flex-wrap items-center gap-2 no-print">
          <span class="text-[11px] font-bold text-slate-400 px-2">Pilih Ananda:</span>
          <?php foreach ($children as $c): ?>
            <?php $isAct = ($c['nis'] === $activeChildNis); ?>
            <a href="portal-wali.php?nis=<?php echo urlencode($c['nis']); ?>&tab=<?php echo urlencode($activeTab); ?>" class="px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 <?php echo $isAct ? 'bg-amber-400 text-slate-950 shadow-md font-black' : 'bg-emerald-950/60 text-slate-300 hover:bg-emerald-900/60'; ?>">
              <i class="fas fa-child"></i>
              <span><?php echo htmlspecialchars($c['nama']); ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <!-- Navigation Pills (Desktop & Mobile) -->
      <div class="flex flex-wrap gap-2 no-print">
        <a href="portal-wali.php?nis=<?php echo urlencode($activeChildNis); ?>&tab=beranda" class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 <?php echo $activeTab === 'beranda' ? 'bg-emerald-600 text-white shadow' : 'bg-[#041a14] text-slate-300 border border-emerald-900/60 hover:text-white'; ?>">
          <i class="fas fa-th-large"></i><span>Beranda</span>
        </a>
        <a href="portal-wali.php?nis=<?php echo urlencode($activeChildNis); ?>&tab=profil" class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 <?php echo $activeTab === 'profil' ? 'bg-emerald-600 text-white shadow' : 'bg-[#041a14] text-slate-300 border border-emerald-900/60 hover:text-white'; ?>">
          <i class="fas fa-id-card"></i><span>Profil Anak</span>
        </a>
        <a href="portal-wali.php?nis=<?php echo urlencode($activeChildNis); ?>&tab=billing" class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 <?php echo $activeTab === 'billing' ? 'bg-amber-500 text-slate-950 shadow font-black' : 'bg-[#041a14] text-slate-300 border border-emerald-900/60 hover:text-white'; ?>">
          <i class="fas fa-receipt"></i><span>Tagihan / Billing</span>
          <?php if ($jumlahBelumLunas > 0): ?>
            <span class="px-1.5 py-0.2 rounded-full bg-rose-600 text-white text-[10px] font-black"><?php echo $jumlahBelumLunas; ?></span>
          <?php endif; ?>
        </a>
        <a href="portal-wali.php?nis=<?php echo urlencode($activeChildNis); ?>&tab=akademik" class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 <?php echo $activeTab === 'akademik' ? 'bg-emerald-600 text-white shadow' : 'bg-[#041a14] text-slate-300 border border-emerald-900/60 hover:text-white'; ?>">
          <i class="fas fa-book-reader"></i><span>Madrasah &amp; Formal</span>
        </a>
        <a href="portal-wali.php?nis=<?php echo urlencode($activeChildNis); ?>&tab=absensi" class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 <?php echo $activeTab === 'absensi' ? 'bg-emerald-600 text-white shadow' : 'bg-[#041a14] text-slate-300 border border-emerald-900/60 hover:text-white'; ?>">
          <i class="fas fa-clipboard-check"></i><span>Laporan Absensi</span>
        </a>
      </div>

      <?php if ($activeTab === 'beranda'): ?>
        <!-- ==================== TAB 1: BERANDA (SEPERTI FOTO 2) ==================== -->
        <!-- Kartu Greeting + Quotes Santri -->
        <div class="p-5 sm:p-6 rounded-3xl bg-gradient-to-br from-[#042f24] via-[#064e3b] to-[#04241b] border border-emerald-500/30 shadow-xl space-y-4">
          <div class="text-center border-b border-emerald-400/20 pb-3">
            <p class="text-xs text-emerald-200 font-semibold">Assalamu'alaikum Wr. Wb.</p>
            <h2 class="text-xl sm:text-2xl font-black text-white mt-0.5"><?php echo htmlspecialchars($displayWaliName); ?></h2>
            <p class="text-[11px] text-emerald-200/90 mt-1">
              Wali dari <strong class="text-amber-300"><?php echo htmlspecialchars($activeChild['nama']); ?></strong> (<?php echo htmlspecialchars($activeChild['sekolah_formal'] ?? '-'); ?>)
            </p>
          </div>

          <!-- Kartu Total Tagihan (Seperti Foto 2) -->
          <div class="p-5 rounded-2xl bg-[#031510]/90 border border-emerald-600/40 text-center space-y-2 relative">
            <button type="button" onclick="toggleNominalVisibility()" class="absolute right-4 top-4 text-slate-400 hover:text-amber-300 text-sm" title="Sembunyikan / Tampilkan Nominal">
              <i class="fas fa-eye" id="eye-icon-billing"></i>
            </button>
            <div class="text-xs text-slate-300 font-semibold flex items-center justify-center space-x-1.5">
              <i class="fas fa-credit-card text-amber-400"></i>
              <span>Total Tagihan &bull; <?php echo htmlspecialchars($activeChild['nama']); ?></span>
            </div>
            <div class="text-3xl sm:text-4xl font-black text-emerald-400 font-mono" id="billing-total-text" data-real="Rp <?php echo number_format($totalTunggakan, 0, ',', '.'); ?>">
              Rp <?php echo number_format($totalTunggakan, 0, ',', '.'); ?>
            </div>
            <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
              <?php if ($jumlahBelumLunas > 0): ?>
                <a href="portal-wali.php?nis=<?php echo urlencode($activeChildNis); ?>&tab=billing" class="inline-flex items-center space-x-1.5 px-3.5 py-1 rounded-full bg-amber-500/20 border border-amber-400/40 text-amber-300 text-xs font-bold hover:bg-amber-500/30 transition">
                  <i class="fas fa-exclamation-triangle"></i>
                  <span><?php echo $jumlahBelumLunas; ?> tagihan belum lunas</span>
                </a>
              <?php else: ?>
                <span class="inline-flex items-center space-x-1.5 px-3.5 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 text-xs font-bold">
                  <i class="fas fa-check-circle"></i>
                  <span>Semua tagihan lunas</span>
                </span>
              <?php endif; ?>

              <span class="inline-flex items-center space-x-1 px-3 py-1 rounded-full text-[11px] font-bold border <?php echo $isMondok ? 'bg-emerald-950 text-emerald-300 border-emerald-700/60' : 'bg-cyan-950 text-cyan-300 border-cyan-700/60'; ?>">
                <i class="fas <?php echo $isMondok ? 'fa-mosque' : 'fa-school'; ?>"></i>
                <span>
                  <?php
                    if ($isMondok && $isFormal) echo 'Mondok + Sekolah Formal';
                    elseif ($isMondok) echo 'Santri Mondok (Bulanan Pondok)';
                    else echo 'Tidak Mondok (Hanya Ekstra Formal)';
                  ?>
                </span>
              </span>
            </div>
          </div>
        </div>

        <!-- Grid Menu Cepat (Seperti Foto 2) -->
        <div class="p-5 rounded-3xl bg-[#051c16] border border-emerald-800/50 shadow-lg">
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
            <a href="portal-wali.php?nis=<?php echo urlencode($activeChildNis); ?>&tab=profil" class="p-4 rounded-2xl bg-[#031510] hover:bg-emerald-950/60 border border-emerald-900/60 hover:border-emerald-500/50 transition flex flex-col items-center space-y-2">
              <div class="w-12 h-12 rounded-2xl bg-cyan-500/20 text-cyan-300 flex items-center justify-center text-xl">
                <i class="fas fa-id-card"></i>
              </div>
              <span class="text-xs font-bold text-white">Profil Anak</span>
            </a>

            <a href="portal-wali.php?nis=<?php echo urlencode($activeChildNis); ?>&tab=billing" class="relative p-4 rounded-2xl bg-[#031510] hover:bg-emerald-950/60 border border-emerald-900/60 hover:border-amber-500/50 transition flex flex-col items-center space-y-2">
              <?php if ($jumlahBelumLunas > 0): ?>
                <span class="absolute top-2.5 right-2.5 w-5 h-5 rounded-full bg-rose-600 text-white text-[10px] font-black flex items-center justify-center shadow"><?php echo $jumlahBelumLunas; ?></span>
              <?php endif; ?>
              <div class="w-12 h-12 rounded-2xl bg-amber-500/20 text-amber-300 flex items-center justify-center text-xl">
                <i class="fas fa-file-invoice-dollar"></i>
              </div>
              <span class="text-xs font-bold text-white">Billing / Tagihan</span>
            </a>

            <a href="portal-wali.php?nis=<?php echo urlencode($activeChildNis); ?>&tab=profil#info-asrama" class="p-4 rounded-2xl bg-[#031510] hover:bg-emerald-950/60 border border-emerald-900/60 hover:border-emerald-500/50 transition flex flex-col items-center space-y-2">
              <div class="w-12 h-12 rounded-2xl bg-emerald-500/20 text-emerald-300 flex items-center justify-center text-xl">
                <i class="fas fa-bed"></i>
              </div>
              <span class="text-xs font-bold text-white">Kamar / Asrama</span>
            </a>

            <a href="portal-wali.php?nis=<?php echo urlencode($activeChildNis); ?>&tab=akademik" class="p-4 rounded-2xl bg-[#031510] hover:bg-emerald-950/60 border border-emerald-900/60 hover:border-emerald-500/50 transition flex flex-col items-center space-y-2">
              <div class="w-12 h-12 rounded-2xl bg-teal-500/20 text-teal-300 flex items-center justify-center text-xl">
                <i class="fas fa-mosque"></i>
              </div>
              <span class="text-xs font-bold text-white">Madrasah &amp; Formal</span>
            </a>

            <a href="portal-wali.php?nis=<?php echo urlencode($activeChildNis); ?>&tab=absensi" class="p-4 rounded-2xl bg-[#031510] hover:bg-emerald-950/60 border border-emerald-900/60 hover:border-emerald-500/50 transition flex flex-col items-center space-y-2">
              <div class="w-12 h-12 rounded-2xl bg-indigo-500/20 text-indigo-300 flex items-center justify-center text-xl">
                <i class="fas fa-qrcode"></i>
              </div>
              <span class="text-xs font-bold text-white">Absensi Gerbang</span>
            </a>

            <a href="portal-wali.php?nis=<?php echo urlencode($activeChildNis); ?>&tab=billing#cara-pembayaran" class="p-4 rounded-2xl bg-[#031510] hover:bg-emerald-950/60 border border-emerald-900/60 hover:border-emerald-500/50 transition flex flex-col items-center space-y-2">
              <div class="w-12 h-12 rounded-2xl bg-purple-500/20 text-purple-300 flex items-center justify-center text-xl">
                <i class="fas fa-wallet"></i>
              </div>
              <span class="text-xs font-bold text-white">Cara Pembayaran</span>
            </a>
          </div>
        </div>

      <?php elseif ($activeTab === 'profil'): ?>
        <!-- ==================== TAB 2: PROFIL ANAK (SEPERTI FOTO 3) ==================== -->
        <div class="p-6 rounded-3xl bg-[#051c16] border border-emerald-600/40 shadow-xl space-y-5">
          <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60">
            <h3 class="text-base font-black text-white flex items-center space-x-2">
              <i class="fas fa-id-card text-amber-400"></i>
              <span>Profil Lengkap Santri / Siswa</span>
            </h3>
            <span class="px-2.5 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-[10px] font-bold border border-emerald-500/30">
              <?php echo htmlspecialchars($activeChild['status'] ?? 'Aktif'); ?>
            </span>
          </div>

          <div class="flex flex-col sm:flex-row gap-5 items-start">
            <div class="w-28 h-36 rounded-2xl overflow-hidden bg-[#031510] border-2 border-emerald-500/40 flex items-center justify-center shrink-0 mx-auto sm:mx-0">
              <?php if (!empty($activeChild['foto']) && file_exists(__DIR__ . '/' . $activeChild['foto'])): ?>
                <img src="<?php echo htmlspecialchars($activeChild['foto']); ?>" alt="Foto Santri" class="w-full h-full object-cover">
              <?php else: ?>
                <div class="text-center text-amber-300">
                  <i class="fas fa-user-graduate text-4xl"></i>
                  <span class="block text-[10px] text-slate-400 mt-1">Foto Belum Ada</span>
                </div>
              <?php endif; ?>
            </div>

            <div class="flex-1 w-full space-y-3 text-xs">
              <div>
                <h4 class="text-xl font-black text-white"><?php echo htmlspecialchars($activeChild['nama']); ?></h4>
                <div class="flex flex-wrap items-center gap-2 mt-1.5">
                  <span class="px-2.5 py-1 rounded-lg bg-[#031510] border border-emerald-800/60 font-mono font-bold text-amber-300">
                    <i class="fas fa-id-badge mr-1"></i> NIS <?php echo htmlspecialchars($activeChild['nis']); ?>
                  </span>
                  <span class="px-2.5 py-1 rounded-lg bg-cyan-950/80 border border-cyan-700/50 font-bold text-cyan-300">
                    <i class="fas fa-graduation-cap mr-1"></i> <?php echo htmlspecialchars($activeChild['sekolah_formal'] ?? '-'); ?>
                  </span>
                  <?php if (!empty($activeChild['kelas_madin']) && $activeChild['kelas_madin'] !== '-'): ?>
                    <span class="px-2.5 py-1 rounded-lg bg-emerald-950/80 border border-emerald-700/50 font-bold text-emerald-300">
                      <i class="fas fa-book-open mr-1"></i> Madin: <?php echo htmlspecialchars($activeChild['kelas_madin']); ?>
                    </span>
                  <?php endif; ?>
                </div>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                <div class="p-3 rounded-2xl bg-[#031510] border border-emerald-900/50">
                  <span class="text-[10px] text-slate-400 block">Jenis Kelamin</span>
                  <strong class="text-white"><?php echo ($activeChild['gender'] ?? 'Putra') === 'Putri' ? 'Perempuan (Putri)' : 'Laki-laki (Putra)'; ?></strong>
                </div>
                <div class="p-3 rounded-2xl bg-[#031510] border border-emerald-900/50">
                  <span class="text-[10px] text-slate-400 block">Tempat, Tanggal Lahir</span>
                  <strong class="text-white">
                    <?php echo htmlspecialchars($activeChild['tempat_lahir'] ?? '-'); ?>, <?php echo htmlspecialchars(format_tgl_indo_wali($activeChild['tanggal_lahir'] ?? '')); ?>
                  </strong>
                </div>
                <div class="p-3 rounded-2xl bg-[#031510] border border-emerald-900/50" id="info-asrama">
                  <span class="text-[10px] text-slate-400 block">Status Mondok &amp; Asrama</span>
                  <strong class="<?php echo $isMondok ? 'text-emerald-300' : 'text-cyan-300'; ?>">
                    <?php echo htmlspecialchars($activeChild['asrama'] ?? ($activeChild['status_mondok'] ?? 'Tidak Mondok')); ?>
                  </strong>
                </div>
                <div class="p-3 rounded-2xl bg-[#031510] border border-emerald-900/50">
                  <span class="text-[10px] text-slate-400 block">Nama Orang Tua / Wali &amp; WA</span>
                  <strong class="text-white block"><?php echo htmlspecialchars($activeChild['wali'] ?? '-'); ?></strong>
                  <span class="text-[11px] text-emerald-400 font-mono"><?php echo htmlspecialchars(($activeChild['no_wa_ortu'] ?? '') ?: ($activeChild['wa_wali'] ?? '-')); ?></span>
                </div>
                <div class="sm:col-span-2 p-3 rounded-2xl bg-[#031510] border border-emerald-900/50">
                  <span class="text-[10px] text-slate-400 block">Alamat</span>
                  <strong class="text-white"><?php echo htmlspecialchars($activeChild['alamat'] ?? '-'); ?></strong>
                </div>
              </div>
            </div>
          </div>
        </div>

      <?php elseif ($activeTab === 'billing'): ?>
        <!-- ==================== TAB 3: BILLING / RINCIAN TAGIHAN (SEPERTI FOTO 4) ==================== -->
        <div class="space-y-4">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h3 class="text-base font-black text-white flex items-center space-x-2">
                <i class="fas fa-receipt text-amber-400"></i>
                <span>Billing &amp; Rincian Tagihan</span>
              </h3>
              <p class="text-[11px] text-slate-400 mt-0.5">
                <?php if ($isMondok && $isFormal): ?>
                  Status anak <strong class="text-emerald-300">Mondok + Sekolah Formal</strong> &mdash; menampilkan tagihan bulanan Pondok &amp; Ekstra Formal (sesuai pengaturan Admin).
                <?php elseif ($isMondok): ?>
                  Status anak <strong class="text-emerald-300">Mondok</strong> &mdash; menampilkan tagihan bulanan Pondok / Syahriah.
                <?php else: ?>
                  Status anak <strong class="text-cyan-300">Tidak Mondok (Formal)</strong> &mdash; hanya menampilkan tagihan <strong>Ekstra</strong>.
                <?php endif; ?>
              </p>
            </div>

            <?php if (!empty($availableYears)): ?>
              <form method="GET" action="portal-wali.php" class="flex items-center space-x-2 text-xs">
                <input type="hidden" name="nis" value="<?php echo htmlspecialchars($activeChildNis); ?>">
                <input type="hidden" name="tab" value="billing">
                <select name="tahun" onchange="this.form.submit();" class="bg-[#031510] border border-emerald-700/60 rounded-xl px-3 py-1.5 text-white font-bold">
                  <option value="">Semua Tahun</option>
                  <?php foreach ($availableYears as $yr): ?>
                    <option value="<?php echo htmlspecialchars($yr); ?>" <?php echo $filterTahun === $yr ? 'selected' : ''; ?>>Tahun <?php echo htmlspecialchars($yr); ?></option>
                  <?php endforeach; ?>
                </select>
              </form>
            <?php endif; ?>
          </div>

          <!-- Banner Total Tunggakan (Seperti Foto 4) -->
          <div class="p-5 rounded-3xl bg-gradient-to-r from-amber-600 via-amber-500 to-orange-500 text-slate-950 shadow-xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
            <div>
              <span class="text-xs font-extrabold uppercase tracking-wider opacity-85 block">Total Tunggakan &bull; <?php echo htmlspecialchars($activeChild['nama']); ?></span>
              <div class="text-3xl font-black font-mono mt-0.5">Rp <?php echo number_format($totalTunggakan, 0, ',', '.'); ?></div>
            </div>
            <div class="px-3.5 py-1.5 rounded-full bg-slate-950/15 font-black text-xs">
              <?php echo $jumlahBelumLunas > 0 ? $jumlahBelumLunas . ' Tagihan Belum Lunas' : '✓ Tidak Ada Tunggakan'; ?>
            </div>
          </div>

          <!-- Rincian Komponen Tarif SPP (Pondok / Formal) -->
          <div class="grid grid-cols-1 <?php echo ($isMondok && $isFormal && !empty($sppConfig['mondok_plus_formal_kena_ekstra'])) ? 'sm:grid-cols-2' : ''; ?> gap-3">
            <?php if ($isMondok): ?>
              <div class="p-4 rounded-2xl bg-[#051c16] border border-emerald-700/40 space-y-2 text-xs">
                <div class="flex items-center justify-between pb-1.5 border-b border-emerald-900/60">
                  <span class="font-black text-emerald-300"><i class="fas fa-mosque mr-1"></i> Rincian <?php echo htmlspecialchars($sppConfig['nama_tagihan_pondok'] ?? 'SPP Pondok'); ?></span>
                  <span class="font-mono font-black text-amber-300">Rp <?php echo number_format($sppConfig['nominal_pondok'] ?? 0, 0, ',', '.'); ?></span>
                </div>
                <?php if (!empty($sppConfig['rincian_pondok'])): ?>
                  <div class="space-y-1">
                    <?php foreach ($sppConfig['rincian_pondok'] as $rp): ?>
                      <div class="flex items-center justify-between text-[11px] text-slate-300">
                        <span>&bull; <?php echo htmlspecialchars($rp['nama'] ?? ''); ?></span>
                        <span class="font-mono text-white">Rp <?php echo number_format($rp['nominal'] ?? 0, 0, ',', '.'); ?></span>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>
            <?php endif; ?>

            <?php if (!$isMondok || ($isMondok && $isFormal && !empty($sppConfig['mondok_plus_formal_kena_ekstra']))): ?>
              <div class="p-4 rounded-2xl bg-[#051c16] border border-cyan-700/40 space-y-2 text-xs">
                <div class="flex items-center justify-between pb-1.5 border-b border-emerald-900/60">
                  <span class="font-black text-cyan-300"><i class="fas fa-school mr-1"></i> Rincian <?php echo htmlspecialchars($sppConfig['nama_tagihan_ekstra'] ?? 'Ekstra Sekolah Formal'); ?></span>
                  <span class="font-mono font-black text-cyan-300">Rp <?php echo number_format($sppConfig['nominal_ekstra'] ?? 0, 0, ',', '.'); ?></span>
                </div>
                <?php if (!empty($sppConfig['rincian_ekstra'])): ?>
                  <div class="space-y-1">
                    <?php foreach ($sppConfig['rincian_ekstra'] as $re): ?>
                      <div class="flex items-center justify-between text-[11px] text-slate-300">
                        <span>&bull; <?php echo htmlspecialchars($re['nama'] ?? ''); ?></span>
                        <span class="font-mono text-white">Rp <?php echo number_format($re['nominal'] ?? 0, 0, ',', '.'); ?></span>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>

          <!-- Rincian Tagihan -->
          <div class="p-5 rounded-3xl bg-[#051c16] border border-emerald-700/40 space-y-3">
            <div class="flex items-center justify-between pb-2 border-b border-emerald-900/60">
              <span class="text-xs font-black text-white">Daftar Tagihan Bulanan (<?php echo count($filteredChildSpp); ?>)</span>
              <span class="text-[11px] text-slate-400">
                Tarif <?php echo $isMondok ? 'Pondok' : 'Ekstra'; ?>: <strong class="text-amber-300">Rp <?php echo number_format($isMondok ? ($sppConfig['nominal_pondok'] ?? 350000) : ($sppConfig['nominal_ekstra'] ?? 50000), 0, ',', '.'); ?></strong>/bln
              </span>
            </div>

            <?php if (empty($filteredChildSpp)): ?>
              <div class="p-6 text-center text-slate-400 text-xs space-y-1">
                <i class="fas fa-check-circle text-2xl text-emerald-400 block mb-2"></i>
                <p class="font-bold text-slate-200">Belum ada tagihan <?php echo $isMondok ? 'Bulanan Pondok' : 'Ekstra Formal'; ?> yang diterbitkan untuk ananda.</p>
                <p class="text-[11px] text-slate-400">Jika ada pertanyaan pembayaran, silakan hubungi Bendahara melalui Cara Pembayaran di bawah.</p>
              </div>
            <?php else: ?>
              <div class="divide-y divide-emerald-950/70">
                <?php foreach ($filteredChildSpp as $sp): ?>
                  <?php
                    $isLunas = (($sp['status'] ?? '') === 'Lunas');
                    $unitLabel = $sp['jenis_unit'] ?? ($sp['unit'] ?? ($isMondok ? 'Bulanan Pondok' : 'Ekstra Formal'));
                    $blnLabel = isset($sp['periode_bulan']) ? spp_int_to_month($sp['periode_bulan']) : ($sp['bulan'] ?? '');
                    $thnLabel = $sp['periode_tahun'] ?? ($sp['tahun'] ?? '');
                    $billRincian = !empty($sp['rincian']) && is_array($sp['rincian']) ? $sp['rincian'] : [];
                  ?>
                  <div class="py-3.5 flex items-start justify-between gap-3">
                    <div class="flex items-start space-x-3 min-w-0">
                      <div class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 mt-0.5 <?php echo $isLunas ? 'bg-emerald-500/20 text-emerald-400' : 'bg-rose-500/20 text-rose-400'; ?>">
                        <i class="fas <?php echo $isLunas ? 'fa-check' : 'fa-times'; ?> text-xs"></i>
                      </div>
                      <div class="min-w-0">
                        <div class="font-bold text-white text-xs sm:text-sm truncate"><?php echo htmlspecialchars($unitLabel); ?></div>
                        <div class="text-[11px] <?php echo $isLunas ? 'text-emerald-400' : 'text-slate-400'; ?>">
                          <?php echo htmlspecialchars($blnLabel . ' ' . $thnLabel); ?>
                          <?php if ($isLunas && !empty($sp['tanggal_bayar'])): ?>
                            &bull; Dibayar <?php echo htmlspecialchars(format_tgl_indo_wali(substr($sp['tanggal_bayar'], 0, 10))); ?>
                          <?php endif; ?>
                        </div>
                        <?php if (!empty($billRincian)): ?>
                          <div class="mt-1.5 flex flex-wrap gap-1.5">
                            <?php foreach ($billRincian as $br): ?>
                              <span class="px-2 py-0.5 rounded-md bg-[#031510] border border-emerald-900/60 text-[10px] text-slate-300">
                                <?php echo htmlspecialchars($br['nama'] ?? ''); ?>: <strong class="text-white">Rp <?php echo number_format($br['nominal'] ?? 0, 0, ',', '.'); ?></strong>
                              </span>
                            <?php endforeach; ?>
                          </div>
                        <?php endif; ?>
                      </div>
                    </div>

                    <div class="text-right shrink-0 space-y-1">
                      <div class="font-mono font-black text-white text-xs sm:text-sm">Rp <?php echo number_format($sp['nominal'] ?? 0, 0, ',', '.'); ?></div>
                      <?php if ($isLunas): ?>
                        <div class="flex items-center justify-end space-x-1.5">
                          <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 text-[10px] font-bold">Lunas</span>
                          <button type="button" onclick='showKwitansiWali(<?php echo json_encode($sp, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)' class="px-2 py-0.5 rounded-lg bg-emerald-800 hover:bg-emerald-700 text-white text-[10px] font-bold" title="Cetak Kwitansi">
                            <i class="fas fa-print"></i>
                          </button>
                        </div>
                      <?php elseif (($sp['status'] ?? '') === 'Menunggu Verifikasi'): ?>
                        <div class="flex flex-col items-end space-y-1">
                          <span class="inline-block px-2.5 py-0.5 rounded-full bg-amber-500/20 text-amber-300 border border-amber-500/40 text-[10px] font-bold">Menunggu Verifikasi</span>
                          <?php if (!empty($sp['bukti_bayar'])): ?>
                            <a href="<?php echo htmlspecialchars($sp['bukti_bayar']); ?>" target="_blank" class="text-[10px] text-cyan-300 hover:underline"><i class="fas fa-image mr-0.5"></i> Lihat Bukti</a>
                          <?php endif; ?>
                        </div>
                      <?php else: ?>
                        <div class="flex items-center justify-end space-x-1.5">
                          <span class="inline-block px-2.5 py-0.5 rounded-full bg-rose-500/20 text-rose-300 border border-rose-500/30 text-[10px] font-bold">Belum</span>
                          <button type="button" onclick='openBayarModalWali(<?php echo json_encode($sp, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)' class="px-2.5 py-1 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-[10px] shadow transition">
                            Bayar / Transfer
                          </button>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <?php if (!empty($_GET['upload_ok'])): ?>
            <div class="p-4 rounded-2xl bg-emerald-500/20 border border-emerald-500/40 text-emerald-200 text-xs flex items-center space-x-2">
              <i class="fas fa-check-circle text-emerald-400 text-base"></i>
              <span>Bukti pembayaran berhasil dikirim! Status tagihan kini <strong>Menunggu Verifikasi</strong> Bendahara.</span>
            </div>
          <?php elseif (!empty($_GET['upload_err'])): ?>
            <div class="p-4 rounded-2xl bg-rose-500/20 border border-rose-500/40 text-rose-200 text-xs flex items-center space-x-2">
              <i class="fas fa-exclamation-triangle text-rose-400 text-base"></i>
              <span><?php echo htmlspecialchars($_GET['upload_err']); ?></span>
            </div>
          <?php endif; ?>

          <!-- Cara Pembayaran: Transfer Rekening & Manual (Seperti Permintaan) -->
          <div id="cara-pembayaran" class="p-5 rounded-3xl bg-[#051c16] border border-emerald-700/40 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-emerald-900/60">
              <div class="text-xs font-black text-white flex items-center space-x-2">
                <i class="fas fa-wallet text-amber-400"></i>
                <span>Cara Pembayaran (Transfer Bank / Manual)</span>
              </div>
              <?php if ($waBendaharaRaw !== ''): ?>
                <a href="https://wa.me/<?php echo htmlspecialchars($waBendaharaRaw); ?>?text=<?php echo urlencode('Assalamualaikum, saya wali dari ' . $activeChild['nama'] . ' (NIS: ' . $activeChild['nis'] . ') ingin konfirmasi pembayaran tagihan.'); ?>" target="_blank" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-[11px] inline-flex items-center space-x-1.5 shadow w-fit">
                  <i class="fab fa-whatsapp"></i>
                  <span>Konfirmasi WA Bendahara</span>
                </a>
              <?php endif; ?>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
              <div class="p-4 rounded-2xl bg-[#031510] border border-emerald-800/60 space-y-1.5">
                <div class="font-black text-amber-300 flex items-center space-x-1.5">
                  <i class="fas fa-university"></i>
                  <span>1. Transfer Bank (Lampirkan Bukti)</span>
                </div>
                <div class="text-[11px] text-slate-300">Bank: <strong class="text-white"><?php echo htmlspecialchars($sppConfig['nama_bank'] ?? 'BSI'); ?></strong></div>
                <div class="flex items-center justify-between bg-[#041a14] border border-emerald-900/60 rounded-xl px-3 py-2">
                  <span class="font-mono font-black text-emerald-300 text-sm" id="rek-text-portal"><?php echo htmlspecialchars($sppConfig['no_rekening'] ?? '-'); ?></span>
                  <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('rek-text-portal').textContent.trim()); this.textContent='Tersalin!';" class="px-2 py-0.5 rounded bg-emerald-800 hover:bg-emerald-700 text-white text-[10px] font-bold">Salin</button>
                </div>
                <div class="text-[11px] text-slate-300">a.n. <strong class="text-white"><?php echo htmlspecialchars($sppConfig['atas_nama_rekening'] ?? '-'); ?></strong></div>
                <p class="text-[10px] text-slate-400 pt-1">Setelah transfer, klik tombol <strong>Bayar / Transfer</strong> pada tagihan di atas untuk mengunggah foto bukti pembayaran.</p>
              </div>

              <div class="p-4 rounded-2xl bg-[#031510] border border-cyan-800/50 space-y-1.5">
                <div class="font-black text-cyan-300 flex items-center space-x-1.5">
                  <i class="fas fa-hand-holding-usd"></i>
                  <span>2. Pembayaran Manual (Tunai)</span>
                </div>
                <p class="text-[11px] text-slate-300 leading-relaxed">
                  Jika ingin membayar secara manual/tunai, silakan datang langsung ke:
                </p>
                <div class="p-2.5 rounded-xl bg-[#041a14] border border-cyan-900/50 text-white font-bold text-[11px]">
                  <?php echo htmlspecialchars($sppConfig['lokasi_bayar_manual'] ?? 'Bendahara Sekolah atau Yayasan'); ?>
                </div>
                <p class="text-[10px] text-slate-400 pt-0.5"><?php echo htmlspecialchars($sppConfig['info_pembayaran'] ?? ''); ?></p>
              </div>
            </div>
          </div>
        </div>

      <?php elseif ($activeTab === 'akademik'): ?>
        <!-- ==================== TAB 4: MADRASAH & FORMAL (JURNAL KBM) ==================== -->
        <div class="bg-[#051c16] rounded-3xl p-5 sm:p-6 border border-emerald-500/30 shadow-lg space-y-4">
          <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60">
            <h4 class="font-bold text-sm text-teal-300 flex items-center space-x-2">
              <i class="fas fa-book-reader"></i>
              <span>Perkembangan KBM &amp; Jurnal Guru</span>
            </h4>
            <span class="text-[10px] px-2.5 py-0.5 rounded-full bg-teal-500/20 text-teal-300 border border-teal-500/30 font-bold">
              <?php echo htmlspecialchars($activeChild['sekolah_formal'] ?? '-'); ?>
            </span>
          </div>

          <div class="space-y-3 text-xs">
            <?php if (empty($childJurnal)): ?>
              <div class="p-4 text-center text-slate-500 text-xs">Belum ada jurnal KBM tercatat.</div>
            <?php else: ?>
              <?php foreach ($childJurnal as $cj): ?>
                <div class="p-3.5 rounded-2xl bg-[#031510] border border-emerald-900/60 space-y-1.5">
                  <div class="flex items-center justify-between">
                    <span class="font-bold text-amber-300 text-xs"><?php echo htmlspecialchars($cj['mapel'] ?? '-'); ?></span>
                    <span class="text-[10px] text-slate-400 font-mono"><?php echo htmlspecialchars($cj['tanggal'] ?? '-'); ?></span>
                  </div>
                  <span class="text-[11px] text-emerald-400 block font-medium">Pengampu: <?php echo htmlspecialchars($cj['guru_nama'] ?? '-'); ?></span>
                  <div class="p-2.5 rounded-xl bg-slate-950/80 border border-slate-800 text-[11px] text-slate-300">
                    <strong class="text-white block mb-0.5">Materi:</strong>
                    <?php echo htmlspecialchars($cj['materi'] ?? '-'); ?>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

      <?php elseif ($activeTab === 'absensi'): ?>
        <!-- ==================== TAB 5: LAPORAN ABSENSI ANAK (KELAS & GERBANG) ==================== -->
        <div class="space-y-4">
          <!-- Rekap Absensi Kelas / Mapel -->
          <div class="bg-[#051c16] rounded-3xl p-5 sm:p-6 border border-emerald-500/30 shadow-lg space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60">
              <h4 class="font-bold text-sm text-emerald-300 flex items-center space-x-2">
                <i class="fas fa-clipboard-check"></i>
                <span>Laporan Absensi Kelas / Mapel</span>
              </h4>
              <span class="text-[10px] px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 font-bold">Rekap KBM</span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center text-xs">
              <div class="p-3 rounded-2xl bg-[#031510] border border-emerald-800/50">
                <span class="text-[10px] text-slate-400 block font-bold">Hadir</span>
                <strong class="text-xl font-black text-emerald-400"><?php echo $rekapAbsen['Hadir']; ?></strong>
              </div>
              <div class="p-3 rounded-2xl bg-[#031510] border border-amber-800/50">
                <span class="text-[10px] text-slate-400 block font-bold">Izin</span>
                <strong class="text-xl font-black text-amber-400"><?php echo $rekapAbsen['Izin']; ?></strong>
              </div>
              <div class="p-3 rounded-2xl bg-[#031510] border border-cyan-800/50">
                <span class="text-[10px] text-slate-400 block font-bold">Sakit</span>
                <strong class="text-xl font-black text-cyan-400"><?php echo $rekapAbsen['Sakit']; ?></strong>
              </div>
              <div class="p-3 rounded-2xl bg-[#031510] border border-rose-800/50">
                <span class="text-[10px] text-slate-400 block font-bold">Alfa</span>
                <strong class="text-xl font-black text-rose-400"><?php echo $rekapAbsen['Alfa']; ?></strong>
              </div>
            </div>

            <div class="space-y-2 text-xs">
              <?php if (empty($childAbsenKelas)): ?>
                <div class="p-4 text-center text-slate-500 text-xs">Belum ada catatan absensi kelas/mapel untuk ananda.</div>
              <?php else: ?>
                <?php foreach ($childAbsenKelas as $ak): ?>
                  <?php
                    $stKls = ucfirst(strtolower(trim((string)($ak['status'] ?? 'Hadir'))));
                    $stBadge = $stKls === 'Hadir' ? 'bg-emerald-950 text-emerald-300 border-emerald-700' : ($stKls === 'Alfa' ? 'bg-rose-950 text-rose-300 border-rose-700' : 'bg-amber-950 text-amber-300 border-amber-700');
                  ?>
                  <div class="p-3 rounded-2xl bg-[#031510] border border-emerald-900/50 flex items-center justify-between gap-3">
                    <div>
                      <span class="font-bold text-white block"><?php echo htmlspecialchars($ak['mapel'] ?? '-'); ?> <span class="text-slate-400 font-normal">(&bull; <?php echo htmlspecialchars($ak['kelas'] ?? '-'); ?>)</span></span>
                      <span class="text-[10px] text-slate-400 font-mono"><?php echo htmlspecialchars($ak['tanggal'] ?? '-'); ?> &bull; Guru: <?php echo htmlspecialchars($ak['guru_nama'] ?? '-'); ?></span>
                      <?php if (!empty($ak['catatan'])): ?>
                        <p class="text-[10px] text-amber-300/90 italic mt-0.5">"<?php echo htmlspecialchars($ak['catatan']); ?>"</p>
                      <?php endif; ?>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border <?php echo $stBadge; ?>"><?php echo htmlspecialchars($stKls); ?></span>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>

          <!-- Absensi Gerbang Real-time -->
          <div class="bg-[#051c16] rounded-3xl p-5 sm:p-6 border border-emerald-500/30 shadow-lg space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60">
              <h4 class="font-bold text-sm text-cyan-300 flex items-center space-x-2">
                <i class="fas fa-qrcode"></i>
                <span>Absensi Gerbang Real-time</span>
              </h4>
              <span class="text-[10px] px-2 py-0.5 rounded-full bg-cyan-500/20 text-cyan-300 border border-cyan-500/30 font-bold">QR / RFID</span>
            </div>

          <?php
            $todayAttendance = null;
            foreach ($childGateHistory as $g) {
                if (($g['tanggal'] ?? '') === date('Y-m-d')) {
                    $todayAttendance = $g;
                    break;
                }
            }
          ?>
          <div class="p-4 rounded-2xl bg-[#031510] border border-cyan-800/50 space-y-2">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Presensi Hari Ini (<?php echo date('d M Y'); ?>):</span>
            <?php if ($todayAttendance): ?>
              <div class="grid grid-cols-2 gap-2 text-xs pt-1">
                <div class="p-2.5 rounded-xl bg-emerald-950/60 border border-emerald-800/60">
                  <span class="text-[9px] text-slate-400 block">Jam Masuk (Datang):</span>
                  <strong class="text-emerald-400 font-mono text-sm"><?php echo htmlspecialchars($todayAttendance['jam_datang'] ?? '-'); ?> WIB</strong>
                </div>
                <div class="p-2.5 rounded-xl bg-cyan-950/60 border border-cyan-800/60">
                  <span class="text-[9px] text-slate-400 block">Jam Pulang:</span>
                  <strong class="text-cyan-400 font-mono text-sm"><?php echo !empty($todayAttendance['jam_pulang']) ? htmlspecialchars($todayAttendance['jam_pulang']) . ' WIB' : 'Belum Pulang'; ?></strong>
                </div>
              </div>
            <?php else: ?>
              <div class="p-3 rounded-xl bg-slate-900 text-slate-400 text-xs text-center">
                <i class="far fa-clock text-amber-400 mr-1"></i> Belum ada rekaman scan gerbang hari ini.
              </div>
            <?php endif; ?>
          </div>

          <div class="space-y-2 text-xs">
            <span class="font-bold text-slate-400 block">Riwayat Presensi Sebelumnya:</span>
            <?php if (empty($childGateHistory)): ?>
              <div class="p-4 text-center text-slate-500 text-xs">Belum ada riwayat absensi gerbang.</div>
            <?php else: ?>
              <?php foreach ($childGateHistory as $gh): ?>
                <div class="p-2.5 rounded-xl bg-[#031510] border border-emerald-900/50 flex items-center justify-between">
                  <div>
                    <span class="font-bold text-white block text-xs"><?php echo htmlspecialchars($gh['tanggal'] ?? '-'); ?></span>
                    <span class="text-[10px] text-slate-400 font-mono">
                      D: <?php echo htmlspecialchars($gh['jam_datang'] ?? '-'); ?> | P: <?php echo htmlspecialchars($gh['jam_pulang'] ?? '-'); ?>
                    </span>
                  </div>
                  <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-950 text-emerald-300 border border-emerald-800">
                    <?php echo htmlspecialchars($gh['status'] ?? 'Hadir'); ?>
                  </span>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
        </div>
      <?php endif; ?>

    <?php endif; ?>

  </main>

  <!-- Modal Bayar / Upload Bukti Transfer Wali -->
  <div id="modal-bayar-wali" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-[#051c16] border border-emerald-600/40 rounded-3xl max-w-md w-full p-6 shadow-2xl relative text-xs space-y-4">
      <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60">
        <h3 class="text-sm font-black text-white flex items-center space-x-2">
          <i class="fas fa-money-check-alt text-amber-400"></i>
          <span>Pembayaran Tagihan</span>
        </h3>
        <button type="button" onclick="document.getElementById('modal-bayar-wali').classList.add('hidden');" class="text-slate-400 hover:text-white"><i class="fas fa-times"></i></button>
      </div>

      <div class="p-3 rounded-2xl bg-[#031510] border border-emerald-900/60 flex items-center justify-between">
        <div>
          <div class="font-bold text-white" id="bayar-w-unit">-</div>
          <div class="text-[10px] text-slate-400" id="bayar-w-periode">-</div>
        </div>
        <div class="font-mono font-black text-amber-300 text-sm" id="bayar-w-nominal">Rp 0</div>
      </div>

      <!-- Info Rekening Transfer -->
      <div class="p-3.5 rounded-2xl bg-[#031510] border border-amber-500/30 space-y-1.5">
        <div class="font-black text-amber-300 text-[11px]"><i class="fas fa-university mr-1"></i> Transfer ke Rekening Sekolah / Pondok:</div>
        <div class="text-[11px] text-slate-300"><?php echo htmlspecialchars($sppConfig['nama_bank'] ?? 'BSI'); ?> &bull; a.n. <strong class="text-white"><?php echo htmlspecialchars($sppConfig['atas_nama_rekening'] ?? '-'); ?></strong></div>
        <div class="font-mono font-black text-emerald-300 text-sm"><?php echo htmlspecialchars($sppConfig['no_rekening'] ?? '-'); ?></div>
        <div class="text-[10px] text-cyan-300 pt-1 border-t border-emerald-900/50">
          <i class="fas fa-hand-holding-usd mr-1"></i> Atau <strong>Bayar Manual</strong> langsung datang ke: <strong><?php echo htmlspecialchars($sppConfig['lokasi_bayar_manual'] ?? 'Bendahara Sekolah atau Yayasan'); ?></strong>.
        </div>
      </div>

      <form method="POST" action="portal-wali.php" enctype="multipart/form-data" class="space-y-3">
        <input type="hidden" name="action" value="upload_bukti_spp">
        <input type="hidden" name="bill_id" id="bayar-w-id" value="">
        <input type="hidden" name="bill_nis" value="<?php echo htmlspecialchars($activeChildNis); ?>">
        <div>
          <label class="block font-bold text-slate-300 mb-1">Lampirkan Bukti Transfer (JPG / PNG / PDF)</label>
          <input type="file" name="bukti_bayar" accept="image/*,.pdf" required class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-slate-200 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:bg-amber-400 file:text-slate-950 file:font-bold">
        </div>
        <div>
          <label class="block font-bold text-slate-300 mb-1">Catatan (Opsional)</label>
          <input type="text" name="catatan_wali" placeholder="Contoh: Transfer dari BRI a.n. Budi" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
        </div>
        <div class="pt-2 flex justify-end space-x-2">
          <button type="button" onclick="document.getElementById('modal-bayar-wali').classList.add('hidden');" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 font-bold">Batal</button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-black shadow">Kirim Bukti Pembayaran</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Kwitansi Print Wali -->
  <div id="modal-kwitansi-wali" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div id="printable-kwitansi" class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl relative text-slate-900">
      <div class="text-center pb-4 border-b-2 border-slate-200">
        <img src="images/logo.png" alt="Logo" class="w-12 h-12 mx-auto object-contain mb-1">
        <h3 class="text-base font-black text-emerald-900 uppercase">Kwitansi Pembayaran Resmi</h3>
        <p class="text-[11px] text-slate-600">Pondok Pesantren Miftahul Arifin Patokan Bantaran</p>
      </div>

      <div class="py-4 space-y-2 text-xs">
        <div class="flex justify-between">
          <span class="text-slate-500">Nomor Kwitansi:</span>
          <span class="font-mono font-black text-slate-900" id="kw-w-no"></span>
        </div>
        <div class="flex justify-between">
          <span class="text-slate-500">Nama Santri:</span>
          <span class="font-bold text-slate-900 text-sm" id="kw-w-nama"></span>
        </div>
        <div class="flex justify-between">
          <span class="text-slate-500">Nomor Induk Santri (NIS):</span>
          <span class="font-mono font-bold text-emerald-800" id="kw-w-nis"></span>
        </div>
        <div class="flex justify-between">
          <span class="text-slate-500">Pembayaran Tagihan:</span>
          <span class="font-bold text-slate-800" id="kw-w-unit"></span>
        </div>
        <div class="p-3 bg-emerald-50 rounded-xl border border-emerald-200 flex justify-between items-center mt-2">
          <span class="font-bold text-emerald-950 text-xs">Jumlah Dibayar:</span>
          <span class="text-base font-black text-emerald-900 font-mono" id="kw-w-nominal"></span>
        </div>
      </div>

      <div class="pt-3 border-t border-slate-200 flex items-center justify-between no-print">
        <button onclick="window.print()" class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs shadow flex items-center space-x-1.5">
          <i class="fas fa-print"></i>
          <span>Cetak Kwitansi</span>
        </button>
        <button onclick="document.getElementById('modal-kwitansi-wali').classList.add('hidden');" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs">
          Tutup
        </button>
      </div>
    </div>
  </div>

  <script>
    function toggleNominalVisibility() {
      const el = document.getElementById('billing-total-text');
      const icon = document.getElementById('eye-icon-billing');
      if (!el) return;
      if (el.dataset.hidden === '1') {
        el.textContent = el.dataset.real;
        el.dataset.hidden = '0';
        if (icon) icon.className = 'fas fa-eye';
      } else {
        el.textContent = 'Rp •••••••';
        el.dataset.hidden = '1';
        if (icon) icon.className = 'fas fa-eye-slash';
      }
    }

    function openBayarModalWali(sp) {
      document.getElementById('bayar-w-id').value = sp.id;
      document.getElementById('bayar-w-unit').textContent = sp.jenis_unit || sp.unit || 'Tagihan SPP';
      document.getElementById('bayar-w-periode').textContent = 'Bulan ' + (sp.periode_bulan || sp.bulan || '-') + ' / ' + (sp.periode_tahun || sp.tahun || '-');
      document.getElementById('bayar-w-nominal').textContent = 'Rp ' + Number(sp.nominal || 0).toLocaleString('id-ID');
      document.getElementById('modal-bayar-wali').classList.remove('hidden');
    }

    function showKwitansiWali(sp) {
      document.getElementById('kw-w-no').textContent = sp.no_kwitansi || ('KW-' + sp.id);
      document.getElementById('kw-w-nama').textContent = sp.nama_santri;
      document.getElementById('kw-w-nis').textContent = sp.santri_nis;
      const unitName = sp.jenis_unit || sp.unit || 'SPP';
      document.getElementById('kw-w-unit').textContent = unitName + ' (Bulan ' + (sp.periode_bulan || sp.bulan || '-') + '/' + (sp.periode_tahun || sp.tahun || '-') + ')';
      document.getElementById('kw-w-nominal').textContent = 'Rp ' + Number(sp.nominal || 0).toLocaleString('id-ID');
      document.getElementById('modal-kwitansi-wali').classList.remove('hidden');
    }
  </script>

</body>
</html>
