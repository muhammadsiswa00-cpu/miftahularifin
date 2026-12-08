<?php
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
require_once __DIR__ . '/../includes/data_helper.php';

// If already logged in, redirect according to role (unless explicitly switching to wali login)
if (!empty($_SESSION['mifa_admin_logged'])) {
    if (($_SESSION['mifa_admin_role'] ?? '') === 'wali') {
        if (empty($_GET['nis'])) {
            header('Location: ../portal-wali.php');
            exit;
        }
    } elseif (($_GET['role'] ?? '') !== 'wali') {
        header('Location: index.php');
        exit;
    }
}

$content = get_site_content();
$masterAuth = $content['admin_auth'] ?? ['username' => 'admin', 'password' => 'admin123'];
$guruList = get_all_guru();
$jadwalHariIni = get_jadwal_piket_hari_ini();
$petugasHariIniStr = $jadwalHariIni['petugas1'];
if (!empty($jadwalHariIni['petugas2'])) {
    $petugasHariIniStr .= ' & ' . $jadwalHariIni['petugas2'];
}

$roles_config = [
    'admin' => [
        'key' => 'admin',
        'name' => 'Admin Utama',
        'title' => 'Administrator Utama',
        'desc' => 'Akses penuh ke seluruh sistem, kesiswaan, asrama, & website',
        'icon' => 'fas fa-user-shield',
        'color' => 'amber',
        'badge' => 'Full Akses',
        'default_user' => 'admin',
        'default_pass' => 'admin123'
    ],
    'guru' => [
        'key' => 'guru',
        'name' => 'Dewan Guru',
        'title' => 'Dewan Guru & Asatidz',
        'desc' => 'Akses kesiswaan, data guru, serta kurikulum Madin, SMP & SMA',
        'icon' => 'fas fa-chalkboard-teacher',
        'color' => 'teal',
        'badge' => 'Akademik & KBM',
        'default_user' => 'guru',
        'default_pass' => 'guru123'
    ],
    'guru_piket' => [
        'key' => 'guru_piket',
        'name' => 'Guru Piket',
        'title' => 'Petugas Guru Piket',
        'desc' => 'Pengawasan gerbang, presensi santri QR, keasramaan & kedisiplinan',
        'icon' => 'fas fa-clipboard-check',
        'color' => 'cyan',
        'badge' => 'Piket & Asrama',
        'default_user' => '',
        'default_pass' => ''
    ],
    'yayasan' => [
        'key' => 'yayasan',
        'name' => 'Yayasan',
        'title' => 'Pimpinan & Yayasan',
        'desc' => 'Monitoring rekapitulasi santri, statistik pondok, & profil lembaga',
        'icon' => 'fas fa-landmark',
        'color' => 'indigo',
        'badge' => 'Monitoring Eksekutif',
        'default_user' => 'yayasan',
        'default_pass' => 'yayasan123'
    ]
];

// Active role from GET or default to admin
$selected_role = $_GET['role'] ?? 'admin';
if (!array_key_exists($selected_role, $roles_config)) {
    $selected_role = 'admin';
}
$prefillNis = trim((string)($_GET['nis'] ?? ''));

$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $post_role = trim($_POST['role'] ?? 'admin');
    if (!array_key_exists($post_role, $roles_config)) {
        $post_role = 'admin';
    }
    $selected_role = $post_role;
    $roleInfo = $roles_config[$selected_role];

    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $guru_id = trim($_POST['guru_id'] ?? '');

    $loginSuccess = false;

    // 1. Khusus Peran Dewan Guru & Guru Piket: Login berdasarkan pilihan Guru + Sandi + Verifikasi Jadwal Piket
    if ($post_role === 'guru' || $post_role === 'guru_piket') {
        if (!empty($guru_id)) {
            $targetGuru = find_guru_by_id($guru_id);
            if ($targetGuru) {
                $expectedPass = $targetGuru['password'] ?? 'guru123';
                if ($password === $expectedPass || ($password === $masterAuth['password'])) {
                    // Validasi ketat khusus peran Guru Piket: Guru harus terjadwal piket hari ini!
                    if ($post_role === 'guru_piket') {
                        $isScheduled = is_guru_piket_hari_ini($targetGuru['nama'], $targetGuru['id']);
                        if (!$isScheduled) {
                            $error = "Akses Ditolak: Ustadz/Ustadzah " . htmlspecialchars($targetGuru['nama']) . " tidak terjadwal sebagai Petugas Guru Piket hari ini (" . htmlspecialchars($jadwalHariIni['hari']) . "). Petugas piket hari ini: " . htmlspecialchars($petugasHariIniStr ?: 'Belum diatur') . ". Silakan login melalui portal Dewan Guru.";
                        } else {
                            $loginSuccess = true;
                            $_SESSION['mifa_user_nama'] = $targetGuru['nama'];
                            $_SESSION['mifa_user_guru_id'] = $targetGuru['id'];
                            $_SESSION['mifa_user_jabatan'] = $targetGuru['jabatan'] ?? ($targetGuru['mapel'] ?? 'Petugas Guru Piket');
                            $_SESSION['mifa_user_kategori'] = $targetGuru['kategori'] ?? 'SMP';
                            $_SESSION['guru_id'] = $targetGuru['id'];
                            $_SESSION['guru_nama'] = $targetGuru['nama'];
                            $_SESSION['guru_jabatan'] = $targetGuru['jabatan'] ?? ($targetGuru['mapel'] ?? 'Petugas Guru Piket');
                            $username = $targetGuru['nama'];
                        }
                    } else {
                        // Dewan Guru
                        $loginSuccess = true;
                        $_SESSION['mifa_user_nama'] = $targetGuru['nama'];
                        $_SESSION['mifa_user_guru_id'] = $targetGuru['id'];
                        $_SESSION['mifa_user_jabatan'] = $targetGuru['jabatan'] ?? ($targetGuru['mapel'] ?? 'Dewan Guru');
                        $_SESSION['mifa_user_kategori'] = $targetGuru['kategori'] ?? 'SMP';
                        $_SESSION['guru_id'] = $targetGuru['id'];
                        $_SESSION['guru_nama'] = $targetGuru['nama'];
                        $_SESSION['guru_jabatan'] = $targetGuru['jabatan'] ?? ($targetGuru['mapel'] ?? 'Dewan Guru');
                        $username = $targetGuru['nama'];
                    }
                } else {
                    $error = 'Kata sandi tidak sesuai untuk guru yang dipilih. Silakan periksa kembali atau hubungi Admin.';
                }
            } else {
                $error = 'Data guru tidak ditemukan pada sistem.';
            }
        } elseif (!empty($username) && $post_role === 'guru') {
            // Fallback: master admin or default demo guru
            if ($username === $masterAuth['username'] && $password === $masterAuth['password']) {
                $loginSuccess = true;
                $_SESSION['mifa_user_nama'] = 'Administrator Utama';
            } elseif ($username === $roleInfo['default_user'] && $password === $roleInfo['default_pass']) {
                $loginSuccess = true;
                $_SESSION['mifa_user_nama'] = 'Dewan Guru & Asatidz';
            }
        }

        if (!$loginSuccess && empty($error)) {
            if (empty($guru_id)) {
                $error = ($post_role === 'guru_piket')
                    ? 'Silakan pilih nama Anda pada daftar Petugas Guru Piket.'
                    : 'Silakan pilih nama Anda pada daftar Dewan Guru & Asatidz.';
            } else {
                $error = 'Kata sandi tidak sesuai untuk guru yang dipilih. Silakan periksa kembali atau hubungi Admin.';
            }
        }
    } else {
        // 2. Peran selain Dewan Guru & Guru Piket (Admin Utama, Yayasan, Wali)
        $userRecord = find_user_by_username($username);

        if ($userRecord && $userRecord['password'] === $password) {
            $loginSuccess = true;
            $selected_role = $userRecord['role'] ?? $selected_role;
            $roleInfo = $roles_config[$selected_role] ?? $roleInfo;
            $_SESSION['mifa_user_nama'] = $userRecord['nama_lengkap'];
            unset($_SESSION['mifa_wali_nis']);
        } elseif (($selected_role === 'wali' || $selected_role === 'admin') && ($santriWali = find_santri_by_nis($username))) {
            $tglLahir = trim((string)($santriWali['tanggal_lahir'] ?? ''));
            $validPasses = [];
            if ($tglLahir !== '') {
                $validPasses[] = $tglLahir; // YYYY-MM-DD
                if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tglLahir, $m)) {
                    $validPasses[] = $m[3] . '-' . $m[2] . '-' . $m[1]; // DD-MM-YYYY
                    $validPasses[] = $m[3] . $m[2] . $m[1]; // DDMMYYYY
                }
            } else {
                $validPasses[] = $santriWali['nis'];
            }
            if (in_array($password, $validPasses, true)) {
                $loginSuccess = true;
                $selected_role = 'wali';
                $roleInfo = $roles_config['wali'];
                $_SESSION['mifa_wali_nis'] = $santriWali['nis'];
                $namaWaliSantri = trim((string)($santriWali['wali'] ?? ''));
                $_SESSION['mifa_user_nama'] = $namaWaliSantri !== '' ? ('Bapak/Ibu ' . $namaWaliSantri) : ('Wali ' . $santriWali['nama']);
            }
        } elseif ($username === $masterAuth['username'] && $password === $masterAuth['password']) {
            $loginSuccess = true;
            $_SESSION['mifa_user_nama'] = 'Administrator Utama';
            unset($_SESSION['mifa_wali_nis']);
        } elseif (!empty($roleInfo['default_user']) && $username === $roleInfo['default_user'] && $password === $roleInfo['default_pass']) {
            $loginSuccess = true;
            $_SESSION['mifa_user_nama'] = $roleInfo['title'];
            unset($_SESSION['mifa_wali_nis']);
        }

        if (!$loginSuccess) {
            $error = 'Username atau Password salah untuk peran ' . htmlspecialchars($roleInfo['title']) . '. Silakan periksa kembali.';
        }
    }

    if ($loginSuccess) {
        $_SESSION['mifa_admin_logged'] = true;
        $_SESSION['mifa_admin_user'] = $username;
        $_SESSION['mifa_admin_role'] = $selected_role;
        $_SESSION['mifa_admin_role_title'] = $roleInfo['title'];

        // Redirect sesuai role
        if ($selected_role === 'wali') {
            header('Location: ../portal-wali.php');
            exit;
        } elseif ($selected_role === 'guru_piket') {
            header('Location: index.php?menu=scanner_piket');
            exit;
        } elseif ($selected_role === 'guru') {
            header('Location: index.php?menu=dashboard');
            exit;
        } else {
            header('Location: index.php?menu=dashboard');
            exit;
        }
    }
}

$currentRoleInfo = $roles_config[$selected_role];
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Portal Masuk WEB MIFA - PP Miftahul Arifin</title>
  <link rel="icon" type="image/png" href="../images/logo.png">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="../css/custom.css">
</head>
<body class="bg-[#051813] text-slate-100 flex items-center justify-center min-h-screen p-4 selection:bg-emerald-600 selection:text-white">

  <div class="w-full max-w-lg">
    <!-- Card Container -->
    <div class="glass-panel rounded-3xl p-6 sm:p-8 border border-emerald-500/30 shadow-2xl relative overflow-hidden">
      
      <!-- Top Glow -->
      <div class="absolute -top-12 -right-12 w-32 h-32 bg-amber-400/10 rounded-full blur-2xl pointer-events-none"></div>

      <!-- Header / Logo -->
      <div class="text-center mb-6">
        <a href="../index.php" title="Kembali ke Beranda">
          <img src="../images/logo.png" alt="Logo Pesantren" class="w-16 h-16 mx-auto object-contain filter drop-shadow-xl hover:scale-105 transition-transform duration-300">
        </a>
        <h1 class="text-2xl font-black text-white mt-3">Portal Masuk WEB MIFA</h1>
        <p class="text-xs text-emerald-400 font-semibold tracking-wide mt-0.5">
          Pondok Pesantren Miftahul Arifin Patokan Bantaran
        </p>
      </div>

      <!-- ROLE SELECTOR CARDS -->
      <div class="mb-5">
        <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-2 text-center">
          Pilih Peran Masuk (Login As)
        </label>
        
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
          <?php foreach ($roles_config as $k => $r): ?>
            <?php $isActive = ($k === $selected_role); ?>
            <button type="button" onclick="selectRole('<?php echo $k; ?>')" 
                    id="btn-role-<?php echo $k; ?>" 
                    class="role-btn p-3 rounded-2xl border text-center transition duration-200 flex flex-col items-center justify-center <?php echo $isActive ? 'bg-emerald-600/30 border-amber-400 text-white shadow-md shadow-amber-400/10' : 'bg-[#031510]/80 border-emerald-900/60 text-slate-400 hover:text-slate-200 hover:border-emerald-600/50'; ?>">
              <div class="w-9 h-9 rounded-xl flex items-center justify-center text-base mb-1.5 <?php echo $isActive ? 'bg-amber-400 text-slate-950 font-bold' : 'bg-emerald-950 text-emerald-400'; ?>" id="icon-box-<?php echo $k; ?>">
                <i class="<?php echo $r['icon']; ?>"></i>
              </div>
              <span class="text-xs font-bold leading-tight"><?php echo $r['name']; ?></span>
              <span class="text-[9px] mt-0.5 opacity-75 font-mono"><?php echo $r['badge']; ?></span>
            </button>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Active Role Banner -->
      <div id="role-info-banner" class="mb-5 p-3 rounded-2xl bg-[#04241b] border border-emerald-600/40 flex items-center space-x-3">
        <div id="role-info-icon" class="w-10 h-10 rounded-xl bg-amber-400 text-slate-950 flex items-center justify-center text-lg flex-shrink-0 font-bold">
          <i class="<?php echo $currentRoleInfo['icon']; ?>"></i>
        </div>
        <div class="flex-1 min-w-0">
          <div class="flex items-center space-x-2">
            <span id="role-info-title" class="text-xs font-black text-amber-300"><?php echo $currentRoleInfo['title']; ?></span>
            <span id="role-info-badge" class="px-2 py-0.2 rounded text-[9px] font-bold bg-amber-400/20 text-amber-200 border border-amber-400/30"><?php echo $currentRoleInfo['badge']; ?></span>
          </div>
          <p id="role-info-desc" class="text-[11px] text-slate-300 truncate mt-0.5"><?php echo $currentRoleInfo['desc']; ?></p>
        </div>
      </div>

      <!-- Alert Error -->
      <?php if (!empty($error)): ?>
        <div class="mb-5 p-3.5 rounded-xl bg-rose-500/20 border border-rose-500/40 text-rose-300 text-xs flex items-center space-x-2">
          <i class="fas fa-exclamation-triangle flex-shrink-0"></i>
          <span><?php echo htmlspecialchars($error); ?></span>
        </div>
      <?php endif; ?>

      <!-- Login Form -->
      <form method="POST" action="login.php" class="space-y-4" id="login-form">
        <input type="hidden" name="role" id="input-role" value="<?php echo htmlspecialchars($selected_role); ?>">

        <!-- FIELD KHUSUS DEWAN GURU & GURU PIKET (DROPDOWN PILIH NAMA GURU) -->
        <div id="field-guru-wrapper" class="<?php echo ($selected_role === 'guru' || $selected_role === 'guru_piket') ? '' : 'hidden'; ?>">
          <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5 flex items-center justify-between">
            <span id="label-select-guru"><?php echo ($selected_role === 'guru_piket') ? 'PILIH NAMA PETUGAS PIKET' : 'PILIH NAMA GURU / ASATIDZ'; ?></span>
            <span id="badge-guru-status" class="text-[10px] text-amber-400 font-semibold normal-case"><i class="fas fa-check-circle"></i> Terdaftar</span>
          </label>
          <div class="relative">
            <select name="guru_id" id="select-guru" <?php echo ($selected_role === 'guru' || $selected_role === 'guru_piket') ? 'required' : ''; ?> 
                    class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-4 py-3 text-sm text-white focus:outline-none focus:border-amber-400 pl-11 appearance-none cursor-pointer">
              <option value="" disabled <?php echo empty($_POST['guru_id']) ? 'selected' : ''; ?>>-- Pilih Nama Guru / Asatidz --</option>
              <?php foreach ($guruList as $g): ?>
                <?php $isTodayPiket = is_guru_piket_hari_ini($g['nama'], $g['id']); ?>
                <option value="<?php echo htmlspecialchars($g['id']); ?>" <?php echo (($_POST['guru_id'] ?? '') === $g['id']) ? 'selected' : ''; ?> data-is-piket="<?php echo $isTodayPiket ? '1' : '0'; ?>">
                  <?php echo htmlspecialchars($g['nama']); ?><?php echo $isTodayPiket ? ' ★ [Piket Hari Ini - ' . htmlspecialchars($jadwalHariIni['hari']) . ']' : ''; ?> &mdash; <?php echo htmlspecialchars($g['jabatan'] ?? ($g['mapel'] ?? 'Pengajar')); ?>
                </option>
              <?php endforeach; ?>
            </select>
            <i id="icon-select-guru" class="<?php echo ($selected_role === 'guru_piket') ? 'fas fa-clipboard-check text-cyan-400' : 'fas fa-chalkboard-teacher text-amber-400'; ?> absolute left-4 top-3.5 text-sm pointer-events-none"></i>
            <i class="fas fa-chevron-down absolute right-4 top-4 text-slate-400 text-xs pointer-events-none"></i>
          </div>

          <!-- Banner Jadwal Piket Hari Ini (Aktif saat role = guru_piket) -->
          <div id="piket-info-card" class="mt-2.5 p-3 rounded-xl bg-cyan-950/40 border border-cyan-700/50 text-[11px] text-cyan-200 <?php echo ($selected_role === 'guru_piket') ? '' : 'hidden'; ?>">
            <div class="flex items-center space-x-2 font-bold text-cyan-300">
              <i class="fas fa-calendar-check text-cyan-400"></i>
              <span>Jadwal Petugas Hari Ini (<?php echo htmlspecialchars($jadwalHariIni['hari']); ?>):</span>
            </div>
            <div class="mt-1 font-semibold text-white pl-5">
              <?php echo htmlspecialchars($petugasHariIniStr ?: 'Belum diatur'); ?>
            </div>
            <div class="mt-1 text-[10px] text-cyan-300/80 pl-5 flex items-center space-x-1">
              <i class="fas fa-shield-alt text-[9px]"></i>
              <span>Sistem hanya mengizinkan login untuk guru yang bertugas pada hari ini.</span>
            </div>
          </div>
        </div>

        <!-- FIELD STANDAR USERNAME (UNTUK ADMIN, YAYASAN, WALI) -->
        <div id="field-username-wrapper" class="<?php echo ($selected_role === 'guru' || $selected_role === 'guru_piket') ? 'hidden' : ''; ?>">
          <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-1.5" id="label-username">
            <?php echo ($selected_role === 'wali') ? 'NIS Anak / Username Wali' : 'Nama Pengguna (Username)'; ?>
          </label>
          <div class="relative">
            <input type="text" name="username" id="input-username" <?php echo ($selected_role !== 'guru' && $selected_role !== 'guru_piket') ? 'required' : ''; ?> autofocus 
                   value="<?php echo $prefillNis !== '' ? htmlspecialchars($prefillNis) : ($selected_role === 'wali' ? '' : htmlspecialchars($currentRoleInfo['default_user'])); ?>" 
                   placeholder="<?php echo ($selected_role === 'wali') ? 'Masukkan NIS anak (Contoh: 0093217282)' : 'Masukkan username'; ?>" 
                   class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-4 py-3 text-sm text-white focus:outline-none focus:border-amber-400 pl-11">
            <i class="fas fa-user absolute left-4 top-3.5 text-slate-400 text-sm"></i>
          </div>
        </div>

        <!-- FIELD KATA SANDI (PASSWORD) -->
        <div>
          <div class="flex items-center justify-between mb-1.5">
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-300">
              Kata Sandi (Password)
            </label>
            <button type="button" onclick="togglePasswordVisibility()" class="text-[11px] text-slate-400 hover:text-amber-300 flex items-center space-x-1 transition">
              <i class="fas fa-eye" id="toggle-pass-icon"></i>
              <span id="toggle-pass-text">Lihat</span>
            </button>
          </div>
          <div class="relative">
            <input type="password" name="password" id="input-password" required 
                   value="<?php echo ($selected_role === 'guru' || $selected_role === 'guru_piket' || $selected_role === 'wali' || $prefillNis !== '') ? '' : htmlspecialchars($currentRoleInfo['default_pass']); ?>" 
                   placeholder="<?php echo ($selected_role === 'wali') ? 'Tanggal Lahir Anak (YYYY-MM-DD / DD-MM-YYYY)' : (($selected_role === 'guru' || $selected_role === 'guru_piket') ? 'Masukkan kata sandi guru Anda' : 'Masukkan kata sandi'); ?>" 
                   class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-4 py-3 text-sm text-white focus:outline-none focus:border-amber-400 pl-11">
            <i class="fas fa-lock absolute left-4 top-3.5 text-slate-400 text-sm"></i>
          </div>
          <p id="hint-wali-box" class="<?php echo ($selected_role === 'wali') ? '' : 'hidden'; ?> mt-2 text-[11px] text-emerald-300 bg-emerald-950/60 border border-emerald-800/50 rounded-xl px-3 py-2">
            <i class="fas fa-info-circle text-amber-400 mr-1"></i>
            <strong>Login Wali Santri:</strong> Gunakan <strong>NIS Anak</strong> sebagai Username, dan <strong>Tanggal Lahir Anak</strong> (contoh: <code class="text-amber-300 font-mono">2012-01-28</code> atau <code class="text-amber-300 font-mono">28-01-2012</code>) sebagai Kata Sandi.
          </p>
        </div>

        <button type="submit" class="w-full py-3.5 rounded-xl bg-gradient-to-r from-amber-500 via-amber-400 to-yellow-400 hover:from-amber-400 hover:to-yellow-300 text-slate-950 font-black text-sm shadow-xl shadow-amber-500/20 flex items-center justify-center space-x-2 transition duration-200">
          <i class="fas fa-sign-in-alt"></i>
          <span id="btn-submit-text">Masuk Sebagai <?php echo $currentRoleInfo['name']; ?></span>
        </button>
      </form>

      <!-- Info Cepat Akun Demo & Petunjuk Khusus Guru -->
      <div class="mt-5 p-3.5 rounded-2xl bg-[#031510] border border-emerald-900/60 text-center">
        <!-- Khusus Dewan Guru & Guru Piket -->
        <div id="hint-guru" class="<?php echo ($selected_role === 'guru' || $selected_role === 'guru_piket') ? '' : 'hidden'; ?>">
          <div class="flex items-start space-x-2.5 text-left">
            <span class="w-6 h-6 rounded-lg bg-amber-400/20 text-amber-300 flex items-center justify-center shrink-0 mt-0.5 text-xs">
              <i class="fas fa-info-circle"></i>
            </span>
            <div class="text-[11px] text-slate-300">
              <p class="font-semibold text-slate-200 leading-snug" id="hint-guru-text">
                <?php if ($selected_role === 'guru_piket'): ?>
                  Pilih nama Anda pada daftar Guru Piket, lalu masukkan kata sandi akun guru Anda. Hanya guru yang terjadwal piket hari ini yang dapat masuk ke fitur Guru Piket.
                <?php else: ?>
                  Silakan pilih nama Anda pada daftar Dewan Guru & Asatidz, lalu masukkan kata sandi yang telah diberikan oleh Admin.
                <?php endif; ?>
              </p>
              <p class="text-[10px] text-slate-400 mt-1">
                Kata sandi standar: <code class="text-amber-400 font-mono font-bold">guru123</code> (Akun dan sandi sama persis dengan portal Dewan Guru).
              </p>
            </div>
          </div>
        </div>

        <!-- Khusus Peran Standar Lainnya -->
        <div id="hint-standard" class="<?php echo ($selected_role === 'guru' || $selected_role === 'guru_piket') ? 'hidden' : ''; ?>">
          <div class="text-[11px] text-slate-400">
            Username & Password default untuk <span id="hint-role-name" class="text-amber-300 font-bold"><?php echo $currentRoleInfo['name']; ?></span>:
            <div class="mt-1 font-mono text-emerald-300 font-bold text-xs" id="hint-credentials">
              user: <?php echo $currentRoleInfo['default_user']; ?> | pass: <?php echo $currentRoleInfo['default_pass']; ?>
            </div>
            <div class="text-[10px] text-slate-500 mt-1">
              (Atau gunakan akun master: <span class="font-mono text-slate-400">admin / admin123</span>)
            </div>
          </div>
        </div>
      </div>

      <!-- Back to website -->
      <div class="mt-5 text-center">
        <a href="../index.php" class="text-xs text-emerald-400 hover:text-white transition inline-flex items-center space-x-1.5">
          <i class="fas fa-arrow-left text-[10px]"></i>
          <span>Kembali ke Halaman Utama Website</span>
        </a>
      </div>

    </div>
  </div>

  <script>
    const rolesData = <?php echo json_encode($roles_config, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

    function selectRole(roleKey) {
      const r = rolesData[roleKey];
      if (!r) return;

      document.getElementById('input-role').value = roleKey;

      const guruWrapper = document.getElementById('field-guru-wrapper');
      const userWrapper = document.getElementById('field-username-wrapper');
      const selectGuru = document.getElementById('select-guru');
      const inputUsername = document.getElementById('input-username');
      const inputPassword = document.getElementById('input-password');
      const hintGuru = document.getElementById('hint-guru');
      const hintStandard = document.getElementById('hint-standard');

      if (roleKey === 'guru' || roleKey === 'guru_piket') {
        guruWrapper.classList.remove('hidden');
        userWrapper.classList.add('hidden');
        selectGuru.required = true;
        inputUsername.required = false;
        inputUsername.value = '';
        inputPassword.value = '';
        inputPassword.placeholder = (roleKey === 'guru_piket') ? 'Masukkan kata sandi guru Anda' : 'Masukkan kata sandi login Anda';

        hintGuru.classList.remove('hidden');
        hintStandard.classList.add('hidden');

        const piketCard = document.getElementById('piket-info-card');
        const labelSelectGuru = document.getElementById('label-select-guru');
        const iconSelectGuru = document.getElementById('icon-select-guru');
        const hintGuruText = document.getElementById('hint-guru-text');

        if (roleKey === 'guru_piket') {
          if (piketCard) piketCard.classList.remove('hidden');
          if (labelSelectGuru) labelSelectGuru.textContent = 'PILIH NAMA PETUGAS PIKET';
          if (iconSelectGuru) iconSelectGuru.className = 'fas fa-clipboard-check text-cyan-400 absolute left-4 top-3.5 text-sm pointer-events-none';
          if (hintGuruText) hintGuruText.textContent = 'Pilih nama Anda pada daftar Guru Piket, lalu masukkan kata sandi akun guru Anda. Hanya guru yang terjadwal piket hari ini yang dapat masuk ke fitur Guru Piket.';
        } else {
          if (piketCard) piketCard.classList.add('hidden');
          if (labelSelectGuru) labelSelectGuru.textContent = 'PILIH NAMA GURU / ASATIDZ';
          if (iconSelectGuru) iconSelectGuru.className = 'fas fa-chalkboard-teacher text-amber-400 absolute left-4 top-3.5 text-sm pointer-events-none';
          if (hintGuruText) hintGuruText.textContent = 'Silakan pilih nama Anda pada daftar Dewan Guru & Asatidz, lalu masukkan kata sandi yang telah diberikan oleh Admin.';
        }
      } else {
        guruWrapper.classList.add('hidden');
        userWrapper.classList.remove('hidden');
        selectGuru.required = false;
        inputUsername.required = true;
        const labelUser = document.getElementById('label-username');
        const hintWaliBox = document.getElementById('hint-wali-box');
        if (roleKey === 'wali') {
          if (labelUser) labelUser.textContent = 'NIS Anak / Username Wali';
          inputUsername.value = '';
          inputUsername.placeholder = 'Masukkan NIS anak (Contoh: 0093217282)';
          inputPassword.value = '';
          inputPassword.placeholder = 'Tanggal Lahir Anak (YYYY-MM-DD / DD-MM-YYYY)';
          if (hintWaliBox) hintWaliBox.classList.remove('hidden');
        } else {
          if (labelUser) labelUser.textContent = 'Nama Pengguna (Username)';
          inputUsername.value = r.default_user || '';
          inputUsername.placeholder = 'Masukkan username';
          inputPassword.value = r.default_pass || '';
          inputPassword.placeholder = 'Masukkan kata sandi';
          if (hintWaliBox) hintWaliBox.classList.add('hidden');
        }

        hintGuru.classList.add('hidden');
        hintStandard.classList.remove('hidden');

        const piketCard = document.getElementById('piket-info-card');
        if (piketCard) piketCard.classList.add('hidden');
      }

      // Update UI Header & Banner
      document.getElementById('role-info-title').textContent = r.title;
      document.getElementById('role-info-badge').textContent = r.badge;
      document.getElementById('role-info-desc').textContent = r.desc;
      document.getElementById('role-info-icon').innerHTML = `<i class="${r.icon}"></i>`;
      document.getElementById('btn-submit-text').textContent = `Masuk Sebagai ${r.name}`;
      document.getElementById('hint-role-name').textContent = r.name;
      document.getElementById('hint-credentials').textContent = `user: ${r.default_user} | pass: ${r.default_pass}`;

      // Update button styling
      for (const k in rolesData) {
        const btn = document.getElementById(`btn-role-${k}`);
        const iconBox = document.getElementById(`icon-box-${k}`);
        if (btn && iconBox) {
          if (k === roleKey) {
            btn.className = "role-btn p-3 rounded-2xl border text-center transition duration-200 flex flex-col items-center justify-center bg-emerald-600/30 border-amber-400 text-white shadow-md shadow-amber-400/10";
            iconBox.className = "w-9 h-9 rounded-xl flex items-center justify-center text-base mb-1.5 bg-amber-400 text-slate-950 font-bold";
          } else {
            btn.className = "role-btn p-3 rounded-2xl border text-center transition duration-200 flex flex-col items-center justify-center bg-[#031510]/80 border-emerald-900/60 text-slate-400 hover:text-slate-200 hover:border-emerald-600/50";
            iconBox.className = "w-9 h-9 rounded-xl flex items-center justify-center text-base mb-1.5 bg-emerald-950 text-emerald-400";
          }
        }
      }
    }

    function togglePasswordVisibility() {
      const passInput = document.getElementById('input-password');
      const passIcon = document.getElementById('toggle-pass-icon');
      const passText = document.getElementById('toggle-pass-text');

      if (passInput.type === 'password') {
        passInput.type = 'text';
        passIcon.className = 'fas fa-eye-slash text-amber-400';
        passText.textContent = 'Tutup';
      } else {
        passInput.type = 'password';
        passIcon.className = 'fas fa-eye text-slate-400';
        passText.textContent = 'Lihat';
      }
    }
  </script>

</body>
</html>