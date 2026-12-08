<?php
/**
 * Website Resmi Pondok Pesantren Miftahul Arifin
 * Patokan, Bantaran, Kab. Probolinggo
 * Terhubung dengan Sistem Manajemen Konten (CMS) Admin
 */
require_once __DIR__ . '/includes/data_helper.php';

$site = get_site_content();
$identitas = $site['identitas'] ?? [];
$statistik = $site['statistik'] ?? [];
$profil = $site['profil'] ?? [];
$informasi = $site['informasi'] ?? [];
$berita = $site['berita'] ?? [];
$galeri = $site['galeri'] ?? [];
$prestasi = $site['prestasi'] ?? [];

$nama_pesantren = $identitas['nama_pesantren'] ?? "Pondok Pesantren Miftahul Arifin";
$lokasi_pesantren = $identitas['sub_tagline'] ?? "Patokan, Bantaran, Kab. Probolinggo";
$tahun_sekarang = date("Y");
$logoFile = __DIR__ . '/images/logo.png';
$logoVer = file_exists($logoFile) ? filemtime($logoFile) : time();
$logoUrl = (!empty($identitas['logo']) ? htmlspecialchars($identitas['logo']) : 'images/logo.png') . '?v=' . $logoVer;
$bgHeroUrl = !empty($identitas['bg_hero']) ? htmlspecialchars($identitas['bg_hero']) : 'images/gedung-pesantren.jpg';
$rawVideoProfile = !empty($identitas['video_url']) ? $identitas['video_url'] : (!empty($identitas['link_tiktok']) ? $identitas['link_tiktok'] : 'https://vt.tiktok.com/ZSsBnXhy2/');
$videoTitle = !empty($identitas['video_title']) ? htmlspecialchars($identitas['video_title']) : 'Video Profil Pesantren';
$videoProfilePlatform = !empty($identitas['video_platform']) ? $identitas['video_platform'] : '';
if (empty($videoProfilePlatform) || $videoProfilePlatform === 'auto') {
    if (strpos($rawVideoProfile, 'tiktok.com') !== false) {
        $videoProfilePlatform = 'tiktok';
    } elseif (strpos($rawVideoProfile, 'instagram.com') !== false || strpos($rawVideoProfile, 'instagr.am') !== false) {
        $videoProfilePlatform = 'instagram';
    } else {
        $videoProfilePlatform = 'youtube';
    }
}

$videoProfileEmbed = !empty($identitas['video_embed_url']) ? $identitas['video_embed_url'] : '';
$videoProfileId = !empty($identitas['video_id']) ? $identitas['video_id'] : '';
if ($videoProfilePlatform === 'tiktok') {
    if (empty($videoProfileId) && preg_match('/video\/(\d+)/', $rawVideoProfile, $m)) {
        $videoProfileId = $m[1];
    }
    if (empty($videoProfileId) && (strpos($rawVideoProfile, 'ZSsBnXhy2') !== false || empty($rawVideoProfile))) {
        $videoProfileId = '7407850437166075142';
    }
    if (!empty($videoProfileId)) {
        $videoProfileEmbed = "https://www.tiktok.com/player/v1/{$videoProfileId}?music_info=1&description=1";
    } elseif (empty($videoProfileEmbed) || strpos($videoProfileEmbed, 'vt.tiktok.com') !== false || strpos($videoProfileEmbed, 'embed_from=oembed') !== false) {
        $videoProfileId = '7407850437166075142';
        $videoProfileEmbed = "https://www.tiktok.com/player/v1/7407850437166075142?music_info=1&description=1";
    }
} elseif ($videoProfilePlatform === 'instagram') {
    if (preg_match('/(?:p|reel|tv)\/([a-zA-Z0-9_-]+)/', $rawVideoProfile, $m)) {
        $videoProfileEmbed = "https://www.instagram.com/reel/{$m[1]}/embed/";
    } else {
        $videoProfileEmbed = rtrim($rawVideoProfile, '/') . '/embed/';
    }
} else {
    $ytId = !empty($identitas['video_youtube_id']) ? $identitas['video_youtube_id'] : 'N-I-hmOoo0s';
    if (strpos($ytId, 'http') === 0 || $ytId === 'https://vt.tiktok.com/ZSsBnXhy2/') {
        $ytId = 'N-I-hmOoo0s';
    }
    $videoYoutubeId = $ytId;
    $videoProfileEmbed = "https://www.youtube.com/embed/{$ytId}?autoplay=1";
}

$linkTiktok = !empty($identitas['link_tiktok']) ? htmlspecialchars($identitas['link_tiktok']) : ($videoProfilePlatform === 'tiktok' ? htmlspecialchars($rawVideoProfile) : '');
$linkIg = !empty($identitas['link_ig']) ? htmlspecialchars($identitas['link_ig']) : ($videoProfilePlatform === 'instagram' ? htmlspecialchars($rawVideoProfile) : '');
$linkFb = !empty($identitas['link_fb']) ? htmlspecialchars($identitas['link_fb']) : '';

// Handle Pesan Kontak Masuk dari Pengunjung
$alert_msg = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['send_contact'])) {
    $nama = trim($_POST['nama'] ?? '');
    $wa = trim($_POST['wa'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $pesan = trim($_POST['pesan'] ?? '');

    if (!empty($nama) && !empty($wa) && !empty($pesan)) {
        save_contact_message($nama, $wa, $kategori, $pesan);
        $alert_msg = "Alhamdulillah! Pesan Anda telah terkirim kepada Sekretariat PP Miftahul Arifin.";
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="dark scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($nama_pesantren); ?> - <?php echo htmlspecialchars($lokasi_pesantren); ?></title>
  <meta name="description" content="Website resmi <?php echo htmlspecialchars($nama_pesantren); ?>. <?php echo htmlspecialchars($identitas['tagline'] ?? ''); ?>">
  
  <!-- Favicon -->
  <link rel="icon" type="image/png" href="<?php echo $logoUrl; ?>">

  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          colors: {
            islamic: {
              50: '#f0fdf4',
              100: '#dcfce7',
              200: '#bbf7d0',
              300: '#86efac',
              400: '#4ade80',
              500: '#22c55e',
              600: '#16a34a',
              700: '#15803d',
              800: '#166534',
              900: '#064e3b',
              950: '#03281f'
            },
            gold: {
              300: '#fde047',
              400: '#facc15',
              500: '#eab308',
              600: '#ca8a04',
              700: '#a16207'
            }
          }
        }
      }
    }
  </script>

  <!-- Font Awesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  
  <!-- Custom CSS with Cache Buster -->
  <link rel="stylesheet" href="css/custom.css?v=<?= time() ?>">
  
  <style>
    /* Exact Dual-Tone Glowing Border on Prayer Card (Gold on left, Neon Emerald on right - matches reference photo 2) */
    .prayer-card-glow {
      position: relative !important;
      background: rgba(6, 26, 20, 0.84) !important;
      backdrop-filter: blur(16px) !important;
      -webkit-backdrop-filter: blur(16px) !important;
      border: 1.5px solid transparent !important;
      border-radius: 1.5rem !important;
      background-clip: padding-box, border-box !important;
      background-origin: padding-box, border-box !important;
      background-image: 
        linear-gradient(rgba(6, 26, 20, 0.86), rgba(6, 26, 20, 0.86)), 
        linear-gradient(135deg, #fbbf24 0%, #f59e0b 25%, #10b981 70%, #34d399 100%) !important;
      box-shadow: 
        0 18px 40px -10px rgba(0, 0, 0, 0.85),
        -5px 0 20px -2px rgba(245, 158, 11, 0.45),
        7px 0 25px -2px rgba(52, 211, 153, 0.65),
        0 0 12px 1px rgba(52, 211, 153, 0.25) !important;
      transition: transform 0.3s ease, box-shadow 0.3s ease !important;
    }
    .prayer-card-glow:hover {
      transform: translateY(-2px) !important;
      box-shadow: 
        0 22px 48px -10px rgba(0, 0, 0, 0.9),
        -6px 0 25px -2px rgba(245, 158, 11, 0.55),
        8px 0 30px -2px rgba(52, 211, 153, 0.8),
        0 0 16px 2px rgba(52, 211, 153, 0.35) !important;
    }
  </style>
</head>
<body class="bg-slate-950 text-slate-100 dark:bg-[#071713] dark:text-slate-100 antialiased selection:bg-emerald-600 selection:text-white">

  <!-- ================= TOP NAVIGATION BAR ================= -->
  <header class="sticky top-0 z-50 bg-[#061e18]/90 dark:bg-[#061e18]/90 backdrop-blur-md border-b border-emerald-900/40">
    <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">
      <div class="flex items-center justify-between h-16 sm:h-20 gap-2">
        
        <!-- Left: Logo & Pesantren Name -->
        <a href="#beranda" class="flex items-center space-x-2 sm:space-x-3.5 group min-w-0 flex-1">
          <img src="<?php echo $logoUrl; ?>" alt="Logo Pondok Pesantren Miftahul Arifin" class="w-9 h-9 sm:w-14 sm:h-14 object-contain shrink-0 group-hover:scale-105 transition-transform duration-300 filter drop-shadow">
          <div class="min-w-0">
            <span class="hidden sm:block text-xs font-bold tracking-widest text-amber-400 uppercase font-arabic text-right truncate"><?php echo htmlspecialchars($identitas['nama_arab'] ?? 'معهد مفتاح العارفين'); ?></span>
            <span class="text-[13px] sm:text-lg font-black tracking-tight text-white group-hover:text-emerald-400 transition block truncate leading-tight"><?php echo htmlspecialchars($identitas['singkatan'] ?? 'MIFTAHUL ARIFIN'); ?></span>
            <span class="text-[10px] sm:text-[11px] block font-semibold text-emerald-400/90 truncate leading-tight"><?php echo htmlspecialchars($identitas['lokasi_singkat'] ?? 'Patokan • Bantaran • Probolinggo'); ?></span>
          </div>
        </a>

        <!-- Middle: Nav Links (Reference Style) -->
        <nav class="hidden lg:flex items-center space-x-1.5">
          <!-- Beranda (Active Pill Button) -->
          <a href="#beranda" class="flex items-center space-x-2 px-5 py-2.5 rounded-full bg-emerald-800/90 text-white font-semibold text-sm shadow-md shadow-emerald-900/50 hover:bg-emerald-700 transition">
            <i class="fas fa-home text-sm"></i>
            <span>Beranda</span>
          </a>

          <!-- Profil Dropdown -->
          <div class="relative dropdown-group">
            <button class="dropdown-trigger flex items-center space-x-1.5 px-4 py-2 rounded-full text-slate-200 hover:text-white hover:bg-emerald-900/30 font-medium text-sm transition">
              <i class="far fa-user text-xs text-emerald-400"></i>
              <span>Profil</span>
              <i class="fas fa-chevron-down text-[10px] ml-1 opacity-70"></i>
            </button>
            <div class="dropdown-menu absolute left-0 mt-2 w-64 rounded-2xl bg-[#092b23] border border-emerald-500/20 shadow-2xl p-2 opacity-0 invisible translate-y-2 transition-all duration-200 z-50">
              <a href="#profil-visimisi" class="flex items-center space-x-3 p-3 rounded-xl hover:bg-emerald-800/50 text-slate-200 hover:text-white text-sm transition">
                <div class="w-8 h-8 rounded-lg bg-emerald-700/40 flex items-center justify-center text-amber-400"><i class="fas fa-bullseye text-xs"></i></div>
                <div>
                  <div class="font-bold">Visi & Misi</div>
                  <div class="text-[11px] text-slate-400">Arah & tujuan luhur pondok</div>
                </div>
              </a>
              <a href="#profil-struktur" class="flex items-center space-x-3 p-3 rounded-xl hover:bg-emerald-800/50 text-slate-200 hover:text-white text-sm transition">
                <div class="w-8 h-8 rounded-lg bg-emerald-700/40 flex items-center justify-center text-amber-400"><i class="fas fa-sitemap text-xs"></i></div>
                <div>
                  <div class="font-bold">Struktur Lembaga</div>
                  <div class="text-[11px] text-slate-400">Susunan pimpinan & yayasan</div>
                </div>
              </a>
              <a href="#profil-pendidikan" class="flex items-center space-x-3 p-3 rounded-xl hover:bg-emerald-800/50 text-slate-200 hover:text-white text-sm transition">
                <div class="w-8 h-8 rounded-lg bg-emerald-700/40 flex items-center justify-center text-amber-400"><i class="fas fa-graduation-cap text-xs"></i></div>
                <div>
                  <div class="font-bold">Program Pendidikan</div>
                  <div class="text-[11px] text-slate-400">Formal, Non-Formal & Ekskul</div>
                </div>
              </a>
            </div>
          </div>

          <!-- Informasi Dropdown -->
          <div class="relative dropdown-group">
            <button class="dropdown-trigger flex items-center space-x-1.5 px-4 py-2 rounded-full text-slate-200 hover:text-white hover:bg-emerald-900/30 font-medium text-sm transition">
              <i class="far fa-folder-open text-xs text-emerald-400"></i>
              <span>Informasi</span>
              <i class="fas fa-chevron-down text-[10px] ml-1 opacity-70"></i>
            </button>
            <div class="dropdown-menu absolute left-0 mt-2 w-72 rounded-2xl bg-[#092b23] border border-emerald-500/20 shadow-2xl p-2.5 opacity-0 invisible translate-y-2 transition-all duration-200 z-50">
              <a href="#informasi-sejarah" class="flex items-center space-x-3 p-2.5 rounded-xl hover:bg-emerald-800/50 text-slate-200 hover:text-white text-sm transition">
                <i class="fas fa-history text-amber-400 w-5 text-center"></i>
                <span class="font-medium">Sejarah Pesantren</span>
              </a>
              <a href="#informasi-santri" class="flex items-center space-x-3 p-2.5 rounded-xl hover:bg-emerald-800/50 text-slate-200 hover:text-white text-sm transition">
                <i class="fas fa-user-graduate text-emerald-400 w-5 text-center"></i>
                <span class="font-medium">Santri & Keseharian</span>
              </a>
              <a href="#informasi-pengurus" class="flex items-center space-x-3 p-2.5 rounded-xl hover:bg-emerald-800/50 text-slate-200 hover:text-white text-sm transition">
                <i class="fas fa-users-cog text-cyan-400 w-5 text-center"></i>
                <span class="font-medium">Struktur Pengurus</span>
              </a>
              <a href="#informasi-pendidikan" class="flex items-center space-x-3 p-2.5 rounded-xl hover:bg-emerald-800/50 text-slate-200 hover:text-white text-sm transition">
                <i class="fas fa-book-open text-yellow-400 w-5 text-center"></i>
                <span class="font-medium">Sistem Pendidikan</span>
              </a>
              <a href="#informasi-keorganisasian" class="flex items-center space-x-3 p-2.5 rounded-xl hover:bg-emerald-800/50 text-slate-200 hover:text-white text-sm transition">
                <i class="fas fa-network-wired text-purple-400 w-5 text-center"></i>
                <span class="font-medium">Keorganisasian Santri</span>
              </a>
              <a href="#informasi-prestasi" class="flex items-center space-x-3 p-2.5 rounded-xl hover:bg-emerald-800/50 text-slate-200 hover:text-white text-sm transition group">
                <i class="fas fa-trophy text-amber-400 w-5 text-center group-hover:scale-110 transition-transform"></i>
                <div>
                  <span class="font-semibold text-amber-300">Prestasi Santri & Siswa</span>
                  <div class="text-[11px] text-slate-400">Kejuaraan & piala penghargaan</div>
                </div>
              </a>
              <div class="my-1 border-t border-emerald-900/60"></div>
              <a href="#informasi-wali" class="flex items-center space-x-3 p-2.5 rounded-xl hover:bg-emerald-800/50 text-slate-200 hover:text-white text-sm transition">
                <i class="fas fa-hands-helping text-amber-400 w-5 text-center"></i>
                <div>
                  <span class="font-semibold text-amber-300">Orang Tua / Wali</span>
                  <div class="text-[11px] text-slate-400">Tata tertib kunjungan & maklumat</div>
                </div>
              </a>
            </div>
          </div>

          <!-- Berita -->
          <a href="#berita" class="flex items-center space-x-1.5 px-4 py-2 rounded-full text-slate-200 hover:text-white hover:bg-emerald-900/30 font-medium text-sm transition">
            <i class="far fa-newspaper text-xs text-emerald-400"></i>
            <span>Berita</span>
          </a>

          <!-- Galeri -->
          <a href="#galeri" class="flex items-center space-x-1.5 px-4 py-2 rounded-full text-slate-200 hover:text-white hover:bg-emerald-900/30 font-medium text-sm transition">
            <i class="far fa-images text-xs text-emerald-400"></i>
            <span>Galeri</span>
          </a>

          <!-- Kontak -->
          <a href="#kontak" class="flex items-center space-x-1.5 px-4 py-2 rounded-full text-slate-200 hover:text-white hover:bg-emerald-900/30 font-medium text-sm transition">
            <i class="far fa-envelope text-xs text-emerald-400"></i>
            <span>Kontak</span>
          </a>
        </nav>

        <!-- Right: Actions (PSB Online, Login/Portal, Theme Toggle, Search, Mobile Toggle) -->
        <div class="flex items-center space-x-1 sm:space-x-2 shrink-0">
          <!-- Tombol PSB Online (Emerald & Gold) - di HP tersedia di menu & hero agar navbar tidak sesak -->
          <a href="psb-online.php" class="hidden md:flex items-center space-x-1.5 px-3 sm:px-4 py-2 rounded-full bg-[#064e3b] hover:bg-[#047857] text-emerald-100 hover:text-white border border-emerald-500/40 font-bold text-xs shadow-md shadow-emerald-950/40 hover:scale-105 transition whitespace-nowrap" title="Pendaftaran Santri Baru Online">
            <i class="fas fa-graduation-cap text-amber-400 text-xs"></i>
            <span>PSB Online</span>
          </a>

          <!-- Tombol Login / Portal (Gold & Amber) -->
          <button onclick="openPortalRoleModal()" class="flex items-center space-x-1 sm:space-x-1.5 px-2.5 sm:px-4 py-1.5 sm:py-2 rounded-full bg-gradient-to-r from-amber-500 via-amber-400 to-yellow-400 hover:from-amber-400 hover:to-yellow-300 text-slate-950 font-black text-[11px] sm:text-xs shadow-md shadow-amber-500/25 hover:scale-105 transition whitespace-nowrap" title="Portal Masuk Multi-Role (Admin, Guru, Piket, Yayasan, Wali)">
            <i class="fas fa-user-lock text-[11px] sm:text-xs"></i>
            <span class="sm:hidden">Portal</span>
            <span class="hidden sm:inline">Login / Portal</span>
          </button>

          <!-- Theme Toggle Button -->
          <button id="theme-toggle" class="w-8 h-8 sm:w-10 sm:h-10 rounded-full bg-emerald-950/70 border border-emerald-700/30 flex items-center justify-center text-slate-300 hover:text-amber-400 hover:border-amber-400/40 transition shrink-0" title="Ganti Tema">
            <i id="theme-icon" class="fas fa-sun text-amber-400 text-xs sm:text-sm"></i>
          </button>

          <!-- Search Button -->
          <button id="search-btn" class="w-8 h-8 sm:w-10 sm:h-10 rounded-full bg-emerald-950/70 border border-emerald-700/30 flex items-center justify-center text-slate-300 hover:text-emerald-400 hover:border-emerald-500/40 transition shrink-0" title="Pencarian">
            <i class="fas fa-search text-xs sm:text-sm"></i>
          </button>

          <!-- Mobile Hamburger -->
          <button id="mobile-menu-btn" class="lg:hidden w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-emerald-900/60 border border-emerald-600/30 flex items-center justify-center text-white shrink-0">
            <i class="fas fa-bars text-sm sm:text-base"></i>
          </button>
        </div>

      </div>
    </div>
  </header>

  <!-- ================= NOTIFIKASI PESAN ================= -->
  <?php if (!empty($alert_msg)): ?>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
      <div class="p-4 rounded-2xl bg-emerald-500/20 border border-emerald-400/40 text-emerald-200 text-sm flex items-center justify-between shadow-xl">
        <div class="flex items-center space-x-3">
          <i class="fas fa-check-circle text-emerald-400 text-xl"></i>
          <span class="font-semibold"><?php echo htmlspecialchars($alert_msg); ?></span>
        </div>
        <button onclick="this.parentElement.remove();" class="text-slate-400 hover:text-white"><i class="fas fa-times"></i></button>
      </div>
    </div>
  <?php endif; ?>

  <!-- ================= HERO SECTION (WITH BUILDING BACKGROUND) ================= -->
  <section id="beranda" class="relative min-h-0 lg:min-h-[92vh] flex items-center py-8 sm:py-12 lg:py-20 border-b border-emerald-900/40 overflow-hidden">
    <!-- Layer 1: Latar Belakang Foto Gedung Pesantren dengan Ken Burns Effect, Dark Emerald Atmosphere & Parallax -->
    <div class="absolute inset-0 z-0 overflow-hidden pointer-events-none">
      <img src="<?php echo $bgHeroUrl; ?>" alt="Gedung Pondok Pesantren Miftahul Arifin" class="w-full h-full object-cover object-center filter brightness-[0.78] contrast-[1.08] saturate-[1.10] ken-burns-hero">
      <!-- Dark Emerald Vignette: Natural, clear view of building and sky without muddy brown tint -->
      <div class="absolute inset-0 bg-gradient-to-r from-[#031812]/92 via-[#031812]/55 to-[#031812]/20"></div>
      <div class="absolute inset-0 bg-gradient-to-t from-[#02100c] via-transparent to-[#02100c]/20"></div>
      <!-- Islamic Pattern Subtle Overlay -->
      <div class="absolute inset-0 opacity-15" style="background-image: url('images/pattern.svg'); background-repeat: repeat; background-size: 130px 130px;"></div>
      <!-- Ambient Lighting Glows -->
      <div class="absolute top-1/4 left-5 w-80 h-80 bg-emerald-500/15 rounded-full filter blur-3xl pointer-events-none"></div>
      <div class="absolute bottom-1/4 right-5 w-80 h-80 bg-emerald-500/10 rounded-full filter blur-3xl pointer-events-none"></div>
    </div>

    <!-- Layer 3: Ornamen Geometris Islami / Mandala Berputar (SVG) - Ukuran Kompak & Anggun di Sudut Kiri Atas -->
    <div id="hero-mandala-container" class="absolute -top-12 -left-12 sm:-top-14 sm:-left-14 lg:-top-16 lg:-left-16 w-[260px] h-[260px] sm:w-[320px] sm:h-[320px] lg:w-[360px] lg:h-[360px] pointer-events-none z-[2] opacity-45 select-none">
      <svg id="hero-mandala-svg" class="w-full h-full animate-spin-mandala" viewBox="0 0 600 600" fill="none" xmlns="http://www.w3.org/2000/svg" style="filter: drop-shadow(0 0 4px rgba(245, 158, 11, 0.3));">
        <defs>
          <linearGradient id="goldGrad" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#f59e0b" stop-opacity="0.60"/>
            <stop offset="40%" stop-color="#fbbf24" stop-opacity="0.75"/>
            <stop offset="80%" stop-color="#fef08a" stop-opacity="0.60"/>
            <stop offset="100%" stop-color="#34d399" stop-opacity="0.40"/>
          </linearGradient>
          <radialGradient id="centerGlow" cx="50%" cy="50%" r="50%">
            <stop offset="0%" stop-color="#fbbf24" stop-opacity="0.10"/>
            <stop offset="70%" stop-color="#10b981" stop-opacity="0.04"/>
            <stop offset="100%" stop-color="#000000" stop-opacity="0"/>
          </radialGradient>
        </defs>
        <circle cx="300" cy="300" r="280" fill="url(#centerGlow)"/>
        <circle cx="300" cy="300" r="285" stroke="url(#goldGrad)" stroke-width="0.9" stroke-dasharray="4 6"/>
        <circle cx="300" cy="300" r="275" stroke="url(#goldGrad)" stroke-width="1.1"/>
        <circle cx="300" cy="300" r="255" stroke="url(#goldGrad)" stroke-width="0.8" stroke-dasharray="6 4"/>
        <circle cx="575.00" cy="300.00" r="2" fill="#fbbf24" fill-opacity="0.4"/>
        <circle cx="554.07" cy="405.24" r="2" fill="#fbbf24" fill-opacity="0.4"/>
        <circle cx="494.45" cy="494.45" r="2" fill="#fbbf24" fill-opacity="0.4"/>
        <circle cx="405.24" cy="554.07" r="2" fill="#fbbf24" fill-opacity="0.4"/>
        <circle cx="300.00" cy="575.00" r="2" fill="#fbbf24" fill-opacity="0.4"/>
        <circle cx="194.76" cy="554.07" r="2" fill="#fbbf24" fill-opacity="0.4"/>
        <circle cx="105.55" cy="494.45" r="2" fill="#fbbf24" fill-opacity="0.4"/>
        <circle cx="45.93" cy="405.24" r="2" fill="#fbbf24" fill-opacity="0.4"/>
        <circle cx="25.00" cy="300.00" r="2" fill="#fbbf24" fill-opacity="0.4"/>
        <circle cx="45.93" cy="194.76" r="2" fill="#fbbf24" fill-opacity="0.4"/>
        <circle cx="105.55" cy="105.55" r="2" fill="#fbbf24" fill-opacity="0.4"/>
        <circle cx="194.76" cy="45.93" r="2" fill="#fbbf24" fill-opacity="0.4"/>
        <circle cx="300.00" cy="25.00" r="2" fill="#fbbf24" fill-opacity="0.4"/>
        <circle cx="405.24" cy="45.93" r="2" fill="#fbbf24" fill-opacity="0.4"/>
        <circle cx="494.45" cy="105.55" r="2" fill="#fbbf24" fill-opacity="0.4"/>
        <circle cx="554.07" cy="194.76" r="2" fill="#fbbf24" fill-opacity="0.4"/>
        <polygon points="545.00,300.00 461.68,366.97 473.24,473.24 366.97,461.68 300.00,545.00 233.03,461.68 126.76,473.24 138.32,366.97 55.00,300.00 138.32,233.03 126.76,126.76 233.03,138.32 300.00,55.00 366.97,138.32 473.24,126.76 461.68,233.03" stroke="url(#goldGrad)" stroke-width="1.1"/>
        <polygon points="526.35,393.76 423.74,423.74 393.76,526.35 300.00,475.00 206.24,526.35 176.26,423.74 73.65,393.76 125.00,300.00 73.65,206.24 176.26,176.26 206.24,73.65 300.00,125.00 393.76,73.65 423.74,176.26 526.35,206.24 475.00,300.00" stroke="url(#goldGrad)" stroke-width="1.1"/>
        <circle cx="420.00" cy="300.00" r="85" stroke="url(#goldGrad)" stroke-width="0.8"/>
        <circle cx="384.85" cy="384.85" r="85" stroke="url(#goldGrad)" stroke-width="0.8"/>
        <circle cx="300.00" cy="420.00" r="85" stroke="url(#goldGrad)" stroke-width="0.8"/>
        <circle cx="215.15" cy="384.85" r="85" stroke="url(#goldGrad)" stroke-width="0.8"/>
        <circle cx="180.00" cy="300.00" r="85" stroke="url(#goldGrad)" stroke-width="0.8"/>
        <circle cx="215.15" cy="215.15" r="85" stroke="url(#goldGrad)" stroke-width="0.8"/>
        <circle cx="300.00" cy="180.00" r="85" stroke="url(#goldGrad)" stroke-width="0.8"/>
        <circle cx="384.85" cy="215.15" r="85" stroke="url(#goldGrad)" stroke-width="0.8"/>
        <circle cx="300" cy="300" r="175" stroke="url(#goldGrad)" stroke-width="0.9"/>
        <polygon points="456.93,331.21 391.46,361.11 388.89,433.04 321.46,407.89 268.79,456.93 238.89,391.46 166.96,388.89 192.11,321.46 143.07,268.79 208.54,238.89 211.11,166.96 278.54,192.11 331.21,143.07 361.11,208.54 433.04,211.11 407.89,278.54" stroke="url(#goldGrad)" stroke-width="1.0"/>
        <polygon points="433.04,388.89 361.11,391.46 331.21,456.93 278.54,407.89 211.11,433.04 208.54,361.11 143.07,331.21 192.11,278.54 166.96,211.11 238.89,208.54 268.79,143.07 321.46,192.11 388.89,166.96 391.46,238.89 456.93,268.79 407.89,321.46" stroke="url(#goldGrad)" stroke-width="1.0"/>
        <circle cx="300" cy="300" r="110" stroke="url(#goldGrad)" stroke-width="0.8" stroke-dasharray="4 3"/>
        <circle cx="300" cy="300" r="85" stroke="url(#goldGrad)" stroke-width="0.9"/>
        <polygon points="380.00,300.00 346.19,319.13 356.57,356.57 319.13,346.19 300.00,380.00 280.87,346.19 243.43,356.57 253.81,319.13 220.00,300.00 253.81,280.87 243.43,243.43 280.87,253.81 300.00,220.00 319.13,253.81 356.57,243.43 346.19,280.87" stroke="url(#goldGrad)" stroke-width="1.1"/>
        <polygon points="373.91,330.61 335.36,335.36 330.61,373.91 300.00,350.00 269.39,373.91 264.64,335.36 226.09,330.61 250.00,300.00 226.09,269.39 264.64,264.64 269.39,226.09 300.00,250.00 330.61,226.09 335.36,264.64 373.91,269.39 350.00,300.00" stroke="url(#goldGrad)" stroke-width="1.1"/>
        <circle cx="300" cy="300" r="45" stroke="url(#goldGrad)" stroke-width="0.9"/>
        <circle cx="300" cy="300" r="22" stroke="url(#goldGrad)" stroke-width="0.8" stroke-dasharray="2 3"/>
        <circle cx="300" cy="300" r="8" fill="#fbbf24" fill-opacity="0.4"/>
      </svg>
    </div>

    <!-- Layer 2: Partikel Cahaya Bokeh Emas yang Melayang (HTML5 Canvas) -->
    <canvas id="hero-bokeh-canvas" class="absolute inset-0 z-[4] w-full h-full pointer-events-none"></canvas>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full relative z-10">
      
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
        
        <!-- Hero Left Column -->
        <div class="lg:col-span-7 space-y-4 sm:space-y-6">
          
          <!-- Top Badges: Hijri Date & Real-time Clock (Like in reference) -->
          <div class="flex flex-wrap items-center gap-2 sm:gap-3">
            <div id="hijri-badge" class="px-3 sm:px-4 py-1 sm:py-1.5 rounded-full bg-emerald-900/60 border border-emerald-500/30 text-emerald-300 text-[11px] sm:text-sm font-semibold flex items-center shadow-inner">
              <i class="fas fa-moon text-emerald-400 mr-1.5 sm:mr-2"></i> 14 Jumadilakhir 1448 H
            </div>
            <div id="live-clock" class="px-3 sm:px-4 py-1 sm:py-1.5 rounded-full bg-emerald-950/80 border border-amber-500/30 text-amber-400 text-[11px] sm:text-sm font-bold font-mono flex items-center shadow-inner">
              <i class="far fa-clock text-amber-400 mr-1.5 sm:mr-2"></i> 01.52.31 WIB
            </div>
          </div>

          <!-- Basmalah Calligraphy -->
          <div class="pt-1 sm:pt-2">
            <p class="font-arabic text-xl sm:text-3xl font-bold tracking-wide select-none drop-shadow-[0_2px_10px_rgba(0,0,0,0.9)] text-amber-300">
              بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ
            </p>
          </div>

          <!-- Pesantren Headline & Title (White Base with Flowing Color Sheen) -->
          <div class="space-y-2">
            <div class="flex items-center space-x-3 sm:space-x-4">
              <img src="<?php echo $logoUrl; ?>" alt="Logo PP Miftahul Arifin" class="w-12 h-12 sm:w-20 sm:h-20 object-contain filter drop-shadow-[0_6px_20px_rgba(16,185,129,0.35)] flex-shrink-0 animate-float">
              <div class="min-w-0">
                <div class="inline-flex items-center space-x-1.5 px-2.5 sm:px-3 py-0.5 sm:py-1 rounded-full bg-emerald-950/80 border border-emerald-400/50 text-emerald-300 text-[10px] sm:text-sm font-black tracking-widest uppercase shadow-md shadow-emerald-950/50 backdrop-blur-md mb-1 sm:mb-1.5">
                  <i class="fas fa-mosque text-amber-400 text-[10px] sm:text-xs"></i>
                  <span class="tracking-widest"><?php echo htmlspecialchars(!empty($identitas['nama_pesantren']) ? $identitas['nama_pesantren'] : 'YAYASAN'); ?></span>
                </div>
                <div class="hero-glow-wrap">
                  <h1 class="text-2xl sm:text-5xl lg:text-6xl font-black tracking-tight leading-tight flowing-white-title">
                    <?php echo htmlspecialchars($identitas['singkatan'] ?? 'MIFTAHUL ARIFIN'); ?>
                  </h1>
                </div>
              </div>
            </div>
            <div class="inline-flex items-center space-x-2 text-[11px] sm:text-sm font-bold tracking-wide pl-0.5 sm:pl-2">
              <span class="w-4 h-4 sm:w-5 sm:h-5 rounded-full bg-amber-500/25 text-amber-300 border border-amber-500/50 flex items-center justify-center text-[9px] sm:text-[10px] shrink-0 shadow-sm shadow-amber-500/30">
                <i class="fas fa-map-marker-alt"></i>
              </span>
              <span class="text-amber-300 font-bold drop-shadow-[0_2px_6px_rgba(0,0,0,0.9)]">
                <?php echo htmlspecialchars($identitas['sub_tagline'] ?? 'Patokan, Bantaran, Kab. Probolinggo - Jawa Timur'); ?>
              </span>
            </div>
          </div>

          <!-- Tagline (White Base with Flowing Color Sheen) -->
          <div class="space-y-2.5 sm:space-y-3 pt-1 sm:pt-2">
            <div class="hero-glow-wrap">
              <h2 class="text-xl sm:text-4xl font-extrabold leading-snug flowing-white-headline">
                <?php echo htmlspecialchars($identitas['tagline'] ?? 'Membentuk Generasi Rabbani & Berakhlak, Unggul di Era Global.'); ?>
              </h2>
            </div>
            <p class="text-slate-100 text-xs sm:text-base max-w-2xl leading-relaxed font-normal drop-shadow-[0_2px_8px_rgba(0,0,0,0.95)]">
              Memadukan kemurnian tradisi keilmuan <strong class="text-emerald-300 font-bold">Islam Salaf</strong> <span class="text-amber-300 font-semibold">(Kajian Kitab Kuning &amp; Tahfidzul Qur'an)</span> dengan <span class="text-cyan-200 font-semibold">kecakapan intelektual, kemandirian, dan kepemimpinan modern</span>.
            </p>
          </div>

          <!-- Hero Action Buttons (Reference: Portal Santri & Wali, Video Profil, Jelajahi) -->
          <div class="flex flex-wrap items-center gap-2.5 sm:gap-4 pt-2 sm:pt-4">
            <!-- Portal Santri & Wali Button -->
            <button class="open-portal-btn px-5 sm:px-7 py-3 sm:py-3.5 rounded-xl sm:rounded-2xl bg-gradient-to-r from-amber-500 via-amber-400 to-yellow-400 hover:from-amber-400 hover:to-yellow-300 text-slate-950 font-black text-xs sm:text-base shadow-xl shadow-amber-500/25 flex items-center space-x-2 group transform hover:-translate-y-0.5 transition duration-200">
              <span>Portal Santri & Wali</span>
              <i class="fas fa-arrow-right text-[11px] sm:text-xs transform group-hover:translate-x-1 transition duration-200"></i>
            </button>

            <!-- Video Profil Button -->
            <button id="open-video-btn" onclick="openVideoProfileModal()" class="px-4 sm:px-6 py-3 sm:py-3.5 rounded-xl sm:rounded-2xl bg-[#09261f]/80 hover:bg-[#0c332a] border border-emerald-500/40 text-white font-bold text-xs sm:text-base shadow-lg flex items-center space-x-2.5 sm:space-x-3 transition group cursor-pointer">
              <span class="w-6 h-6 sm:w-7 sm:h-7 rounded-full bg-emerald-500 text-slate-950 flex items-center justify-center text-[10px] sm:text-xs group-hover:scale-110 transition">
                <i class="fas fa-play ml-0.5"></i>
              </span>
              <span>Video Profil</span>
            </button>

            <!-- Tautan Cepat Media Sosial (TikTok, Instagram, Facebook) -->
            <?php if (!empty($linkTiktok) || !empty($linkIg) || !empty($linkFb)): ?>
            <div class="inline-flex items-center space-x-2 p-1.5 rounded-2xl bg-[#061e18]/90 border border-emerald-700/50 shadow-md backdrop-blur-md">
              <?php if (!empty($linkTiktok)): ?>
              <a href="<?php echo $linkTiktok; ?>" target="_blank" title="Kunjungi Akun TikTok" class="w-9 h-9 rounded-xl bg-black hover:bg-slate-900 text-cyan-400 flex items-center justify-center text-sm border border-cyan-500/40 hover:scale-110 transition shadow">
                <i class="fab fa-tiktok"></i>
              </a>
              <?php endif; ?>
              <?php if (!empty($linkIg)): ?>
              <a href="<?php echo $linkIg; ?>" target="_blank" title="Kunjungi Akun Instagram" class="w-9 h-9 rounded-xl bg-gradient-to-tr from-yellow-500 via-pink-500 to-purple-600 text-white flex items-center justify-center text-sm hover:scale-110 transition shadow">
                <i class="fab fa-instagram"></i>
              </a>
              <?php endif; ?>
              <?php if (!empty($linkFb)): ?>
              <a href="<?php echo $linkFb; ?>" target="_blank" title="Kunjungi Akun Facebook" class="w-9 h-9 rounded-xl bg-blue-600 hover:bg-blue-500 text-white flex items-center justify-center text-sm hover:scale-110 transition shadow">
                <i class="fab fa-facebook-f"></i>
              </a>
              <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Jelajahi Pesantren Link -->
            <a href="#profil-visimisi" class="text-sm font-semibold text-emerald-300 hover:text-white flex items-center space-x-1.5 px-3 py-2 transition">
              <span>Jelajahi Pesantren</span>
              <i class="fas fa-chevron-down text-xs animate-bounce mt-0.5"></i>
            </a>
          </div>

        </div>

        <!-- Hero Right Column: Live Prayer Schedule Card (Exact widget like in reference) -->
        <div class="lg:col-span-5 flex justify-center lg:justify-end">
          <div class="glass-panel rounded-2xl sm:rounded-3xl p-4 sm:p-5 relative overflow-hidden max-w-[340px] sm:max-w-[370px] w-full prayer-card-glow">
            
            <!-- Header Widget -->
            <div class="flex items-start justify-between pb-3.5 border-b border-emerald-900/50">
              <div class="flex items-center space-x-3">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-700 text-white flex items-center justify-center shadow-md shadow-emerald-500/30 text-sm">
                  <i class="far fa-clock"></i>
                </div>
                <div>
                  <h3 class="text-sm sm:text-base font-bold text-white flex items-center">
                    Jadwal Sholat Live
                  </h3>
                  <div id="prayer-countdown" class="text-[11px] sm:text-xs text-emerald-300 font-medium">
                    Menuju Subuh: <strong class="text-amber-300">1 jam 50 mnt</strong> lagi
                  </div>
                </div>
              </div>
            </div>

            <!-- Wilayah / Lokasi Selector -->
            <div class="py-3">
              <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">
                WILAYAH / LOKASI
              </label>
              <div class="relative">
                <select id="location-selector" class="w-full bg-[#051813] border border-emerald-700/40 rounded-xl px-3 py-2 text-xs text-white font-semibold focus:outline-none focus:border-emerald-400 appearance-none cursor-pointer">
                  <option value="probolinggo_kab" selected>KAB. PROBOLINGGO (Bantaran & Sekitarnya)</option>
                  <option value="probolinggo_kota">KOTA PROBOLINGGO</option>
                  <option value="pasuruan_kab">KAB. PASURUAN</option>
                  <option value="lumajang_kab">KAB. LUMAJANG</option>
                  <option value="jember_kab">KAB. JEMBER</option>
                  <option value="surabaya_kota">KOTA SURABAYA</option>
                  <option value="malang_kota">KOTA MALANG</option>
                  <option value="kediri_kab">KAB. KEDIRI</option>
                </select>
                <i class="fas fa-chevron-down absolute right-3 top-2.5 text-xs text-emerald-400 pointer-events-none"></i>
              </div>
            </div>

            <!-- Prayer Times Table (Subuh, Dzuhur, Ashar, Maghrib, Isya) -->
            <div class="space-y-1.5 pt-0.5" id="prayer-table">
              
              <!-- Subuh -->
              <div id="row-subuh" class="flex items-center justify-between px-3 py-1.5 sm:py-2 rounded-xl transition duration-150 border border-transparent">
                <div class="flex items-center space-x-2.5">
                  <span class="w-5 text-center text-blue-400"><i class="fas fa-cloud-sun text-xs sm:text-sm"></i></span>
                  <span class="text-xs sm:text-[13px] font-semibold text-slate-200">Subuh</span>
                </div>
                <div class="flex items-center space-x-2">
                  <span id="badge-subuh" class="hidden text-[9px] bg-emerald-500/30 text-emerald-300 px-2 py-0.5 rounded-full border border-emerald-400/30 font-bold">Aktif</span>
                  <span id="time-subuh" class="font-mono text-xs sm:text-sm font-bold text-white">03:36</span>
                </div>
              </div>

              <!-- Dzuhur -->
              <div id="row-dzuhur" class="flex items-center justify-between px-3 py-1.5 sm:py-2 rounded-xl transition duration-150 border border-transparent">
                <div class="flex items-center space-x-2.5">
                  <span class="w-5 text-center text-amber-400"><i class="fas fa-sun text-xs sm:text-sm"></i></span>
                  <span class="text-xs sm:text-[13px] font-semibold text-slate-200">Dzuhur</span>
                </div>
                <div class="flex items-center space-x-2">
                  <span id="badge-dzuhur" class="hidden text-[9px] bg-emerald-500/30 text-emerald-300 px-2 py-0.5 rounded-full border border-emerald-400/30 font-bold">Aktif</span>
                  <span id="time-dzuhur" class="font-mono text-xs sm:text-sm font-bold text-white">11:16</span>
                </div>
              </div>

              <!-- Ashar -->
              <div id="row-ashar" class="flex items-center justify-between px-3 py-1.5 sm:py-2 rounded-xl transition duration-150 border border-transparent">
                <div class="flex items-center space-x-2.5">
                  <span class="w-5 text-center text-orange-400"><i class="fas fa-sun-plant-wilt text-xs sm:text-sm"></i></span>
                  <span class="text-xs sm:text-[13px] font-semibold text-slate-200">Ashar</span>
                </div>
                <div class="flex items-center space-x-2">
                  <span id="badge-ashar" class="hidden text-[9px] bg-emerald-500/30 text-emerald-300 px-2 py-0.5 rounded-full border border-emerald-400/30 font-bold">Aktif</span>
                  <span id="time-ashar" class="font-mono text-xs sm:text-sm font-bold text-white">14:40</span>
                </div>
              </div>

              <!-- Maghrib -->
              <div id="row-maghrib" class="flex items-center justify-between px-3 py-1.5 sm:py-2 rounded-xl transition duration-150 border border-transparent">
                <div class="flex items-center space-x-2.5">
                  <span class="w-5 text-center text-rose-400"><i class="fas fa-cloud-moon text-xs sm:text-sm"></i></span>
                  <span class="text-xs sm:text-[13px] font-semibold text-slate-200">Maghrib</span>
                </div>
                <div class="flex items-center space-x-2">
                  <span id="badge-maghrib" class="hidden text-[9px] bg-emerald-500/30 text-emerald-300 px-2 py-0.5 rounded-full border border-emerald-400/30 font-bold">Aktif</span>
                  <span id="time-maghrib" class="font-mono text-xs sm:text-sm font-bold text-white">17:31</span>
                </div>
              </div>

              <!-- Isya -->
              <div id="row-isya" class="prayer-active flex items-center justify-between px-3 py-1.5 sm:py-2 rounded-xl transition duration-150 border border-transparent">
                <div class="flex items-center space-x-2.5">
                  <span class="w-5 text-center text-indigo-400"><i class="fas fa-moon text-xs sm:text-sm"></i></span>
                  <span class="text-xs sm:text-[13px] font-semibold text-slate-200">Isya</span>
                </div>
                <div class="flex items-center space-x-2">
                  <span id="badge-isya" class="text-[9px] bg-emerald-500/30 text-emerald-300 px-2 py-0.5 rounded-full border border-emerald-400/30 font-bold">Aktif</span>
                  <span id="time-isya" class="font-mono text-xs sm:text-sm font-bold text-white">18:46</span>
                </div>
              </div>

            </div>

            <!-- Footer of Prayer Widget -->
            <div class="mt-3.5 pt-2.5 border-t border-emerald-900/50 flex items-center justify-between text-[10px] sm:text-[11px] text-slate-400">
              <span class="flex items-center"><i class="fas fa-check-circle text-emerald-400 mr-1.5"></i> Sumber: Kemenag RI</span>
              <span id="current-date" class="font-semibold text-emerald-300">Selasa, 24/11/2026</span>
            </div>

          </div>
        </div>


      </div>

    </div>
  </section>

  <!-- ================= SECTION: STATISTIK & KEUNGGULAN ================= -->
  <section class="py-12 bg-[#051511] border-b border-emerald-900/30">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="grid grid-cols-2 md:grid-cols-4 gap-6 text-center">
        <div class="p-6 rounded-2xl bg-emerald-950/40 border border-emerald-800/30">
          <div class="text-3xl sm:text-4xl font-black text-amber-400"><?php echo htmlspecialchars($statistik['total_santri'] ?? '450+'); ?></div>
          <div class="text-xs sm:text-sm font-medium text-slate-300 mt-1">Santri Putra & Putri</div>
        </div>
        <div class="p-6 rounded-2xl bg-emerald-950/40 border border-emerald-800/30">
          <div class="text-3xl sm:text-4xl font-black text-emerald-400"><?php echo htmlspecialchars($statistik['total_asatidz'] ?? '35+'); ?></div>
          <div class="text-xs sm:text-sm font-medium text-slate-300 mt-1">Dewan Asatidz & Masyayikh</div>
        </div>
        <div class="p-6 rounded-2xl bg-emerald-950/40 border border-emerald-800/30">
          <div class="text-3xl sm:text-4xl font-black text-cyan-400"><?php echo htmlspecialchars($statistik['sanad'] ?? '100%'); ?></div>
          <div class="text-xs sm:text-sm font-medium text-slate-300 mt-1">Sanad Kitab Mu'tabarah</div>
        </div>
        <div class="p-6 rounded-2xl bg-emerald-950/40 border border-emerald-800/30">
          <div class="text-3xl sm:text-4xl font-black text-amber-400"><?php echo htmlspecialchars($statistik['layanan'] ?? '24 Jam'); ?></div>
          <div class="text-xs sm:text-sm font-medium text-slate-300 mt-1">Pengasuhan & Bimbingan</div>
        </div>
      </div>
    </div>
  </section>

  <!-- ================= SECTION 1: PROFIL (VISI-MISI & STRUKTUR) ================= -->
  <section id="profil-visimisi" class="py-20 bg-[#071a15] relative">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      
      <!-- Section Heading -->
      <div class="text-center max-w-3xl mx-auto mb-12">
        <span class="px-3.5 py-1 rounded-full bg-emerald-500/10 text-emerald-400 text-xs font-bold tracking-widest uppercase border border-emerald-500/20">
          PROFIL PESANTREN
        </span>
        <h2 class="text-3xl sm:text-4xl font-extrabold text-white mt-3">
          Landasan Filosofis & Struktur Kepengurusan
        </h2>
        <p class="text-slate-400 text-sm sm:text-base mt-2">
          Mengenal lebih dekat pondasi cita-cita dan tatanan keorganisasian Pondok Pesantren Miftahul Arifin Patokan.
        </p>

        <!-- Profile Nav Tabs -->
        <div class="flex flex-wrap justify-center mt-8 gap-3">
          <button data-tab="tab-visimisi" class="profil-tab-btn tab-active px-5 sm:px-6 py-2.5 rounded-xl font-bold text-sm transition">
            <i class="fas fa-bullseye mr-2"></i> Visi & Misi
          </button>
          <button data-tab="tab-struktur" class="profil-tab-btn tab-inactive px-5 sm:px-6 py-2.5 rounded-xl font-bold text-sm transition">
            <i class="fas fa-sitemap mr-2"></i> Struktur Lembaga
          </button>
          <button data-tab="tab-pendidikan" class="profil-tab-btn tab-inactive px-5 sm:px-6 py-2.5 rounded-xl font-bold text-sm transition">
            <i class="fas fa-graduation-cap mr-2"></i> Program Pendidikan
          </button>
        </div>
      </div>

      <!-- Panel 1: Visi & Misi -->
      <div id="tab-visimisi" class="profil-tab-panel">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-stretch">
          
          <!-- Visi Card -->
          <div class="lg:col-span-5 p-8 rounded-3xl bg-gradient-to-br from-emerald-950/70 to-[#07241c] border border-emerald-500/30 flex flex-col justify-between shadow-xl">
            <div>
              <div class="w-12 h-12 rounded-2xl bg-amber-400 text-slate-950 flex items-center justify-center text-xl font-bold mb-6 shadow-md shadow-amber-400/20">
                <i class="fas fa-eye"></i>
              </div>
              <h3 class="text-2xl font-black text-white">Visi Pesantren</h3>
              <div class="w-16 h-1 bg-amber-400 rounded-full my-4"></div>
              <p class="text-lg text-emerald-200 font-medium leading-relaxed italic">
                "<?php echo htmlspecialchars($profil['visi'] ?? 'Terwujudnya Generasi Muslim yang Tafaqquh Fiddin, Berakhlakul Karimah, Mandiri, dan Bermanfaat bagi Umat serta Bangsa.'); ?>"
              </p>
            </div>
            <div class="mt-8 pt-6 border-t border-emerald-900/60">
              <span class="text-xs uppercase tracking-wider text-slate-400 font-bold block mb-2">5 Nilai Luhur (Panca Jiwa):</span>
              <div class="flex flex-wrap gap-2">
                <?php foreach (($profil['panca_jiwa'] ?? ['Keikhlasan', 'Kesederhanaan', 'Kemandirian', 'Ukhuwah Islamiyah', 'Bebas & Bertanggung Jawab']) as $jiwa): ?>
                  <span class="px-2.5 py-1 rounded-lg bg-emerald-900/50 text-emerald-300 text-xs font-semibold"><?php echo htmlspecialchars($jiwa); ?></span>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <!-- Misi Card -->
          <div class="lg:col-span-7 p-8 rounded-3xl bg-[#092820]/80 border border-emerald-700/30 shadow-xl flex flex-col justify-between">
            <div>
              <div class="w-12 h-12 rounded-2xl bg-emerald-500 text-slate-950 flex items-center justify-center text-xl font-bold mb-6 shadow-md shadow-emerald-500/20">
                <i class="fas fa-tasks"></i>
              </div>
              <h3 class="text-2xl font-black text-white">Misi Pesantren</h3>
              <div class="w-16 h-1 bg-emerald-400 rounded-full my-4"></div>
              
              <div class="space-y-4 text-slate-200 text-sm sm:text-base">
                <?php 
                $misi_list = $profil['misi'] ?? [];
                $misi_idx = 1;
                foreach ($misi_list as $m): ?>
                  <div class="flex items-start space-x-3.5">
                    <span class="w-6 h-6 rounded-full bg-emerald-500/20 text-emerald-400 text-xs font-bold flex items-center justify-center flex-shrink-0 mt-0.5"><?php echo $misi_idx++; ?></span>
                    <p><?php echo htmlspecialchars($m); ?></p>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
            
            <div class="mt-6 pt-4 border-t border-emerald-900/60 flex items-center justify-between text-xs text-slate-400">
              <span>Mencetak Ulama yang Intelek & Intelektual yang Ulama</span>
              <span class="text-amber-400 font-bold"><?php echo htmlspecialchars($identitas['singkatan'] ?? 'PP Miftahul Arifin'); ?></span>
            </div>
          </div>

        </div>
      </div>

      <!-- Panel 2: Struktur Organisasi Lembaga -->
      <div id="tab-struktur" class="profil-tab-panel hidden">
        <div id="profil-struktur" class="p-6 sm:p-10 rounded-3xl bg-[#092920]/90 border border-emerald-600/30 shadow-2xl">
          <div class="text-center max-w-2xl mx-auto mb-10">
            <span class="px-3 py-1 rounded-full bg-amber-500/10 text-amber-400 text-xs font-bold uppercase tracking-widest border border-amber-500/20">
              STRUKTUR KEPEMIMPINAN
            </span>
            <h3 class="text-2xl sm:text-3xl font-black text-white mt-2">Bagan Kepemimpinan & Dewan Guru</h3>
            <p class="text-xs sm:text-sm text-slate-300 mt-1">Hierarki pimpinan pengasuh, kepala sekolah formal SMP-SMA, serta dewan guru & asatidz Pondok Pesantren Miftahul Arifin.</p>
          </div>

          <?php 
            $st = $profil['struktur_lembaga'] ?? [];
            $foto_pengasuh = !empty($st['pengasuh']['foto']) ? $st['pengasuh']['foto'] : 'images/avatar-kyai.svg';
            $foto_wakil = !empty($st['wakil_pengasuh']['foto']) ? $st['wakil_pengasuh']['foto'] : 'images/avatar-wakil.svg';
            $foto_smp = !empty($st['kepala_smp']['foto']) ? $st['kepala_smp']['foto'] : 'images/avatar-guru-putra.svg';
            $foto_sma = !empty($st['kepala_sma']['foto']) ? $st['kepala_sma']['foto'] : 'images/avatar-guru-putra.svg';
            $guru_list = $st['guru_list'] ?? [];
          ?>

          <!-- Bagan Struktur Visual -->
          <div class="space-y-6 max-w-4xl mx-auto">
            
            <!-- TIER 1: PENGASUH PESANTREN (DENGAN FOTO) -->
            <div class="flex justify-center">
              <div class="w-full max-w-lg p-6 sm:p-8 rounded-3xl bg-gradient-to-br from-emerald-900 via-[#073629] to-emerald-950 border-2 border-amber-400/90 text-center shadow-2xl relative overflow-hidden group hover:border-amber-300 transition duration-300">
                <div class="absolute -right-6 -bottom-6 text-amber-400/10 text-9xl pointer-events-none">
                  <i class="fas fa-quran"></i>
                </div>
                
                <!-- Foto Pengasuh -->
                <div class="relative w-28 h-28 mx-auto mb-4">
                  <div class="w-full h-full rounded-full p-1 bg-gradient-to-tr from-amber-400 via-amber-200 to-amber-500 shadow-xl overflow-hidden">
                    <img src="<?php echo htmlspecialchars($foto_pengasuh); ?>" alt="Foto Pengasuh" class="w-full h-full object-cover rounded-full bg-slate-900">
                  </div>
                  <div class="absolute -bottom-2 -right-1 w-8 h-8 rounded-full bg-amber-500 text-slate-950 flex items-center justify-center text-xs font-black shadow-lg border-2 border-[#092920]">
                    <i class="fas fa-crown text-[11px]"></i>
                  </div>
                </div>

                <span class="px-3.5 py-1 rounded-full bg-amber-400/20 text-amber-300 text-[10px] uppercase font-bold tracking-widest border border-amber-400/30">
                  <?php echo htmlspecialchars($st['pengasuh']['jabatan'] ?? 'Pengasuh Pondok Pesantren'); ?>
                </span>
                <h4 class="text-xl sm:text-2xl font-black text-white mt-2"><?php echo htmlspecialchars($st['pengasuh']['nama'] ?? 'KH. Pengasuh Miftahul Arifin'); ?></h4>
                <p class="text-xs text-slate-300 mt-2 leading-relaxed max-w-md mx-auto"><?php echo htmlspecialchars($st['pengasuh']['tugas'] ?? 'Pimpinan tertinggi, pengasuh spiritual santri, dan penentu kebijakan pondok pesantren.'); ?></p>
              </div>
            </div>

            <!-- Vertical Connector line -->
            <div class="flex flex-col items-center">
              <div class="w-0.5 h-6 bg-gradient-to-b from-amber-400 to-emerald-500"></div>
              <div class="w-2.5 h-2.5 rounded-full bg-amber-400 -mt-1 shadow"></div>
            </div>

            <!-- TIER 2: WAKIL PENGASUH PESANTREN (DENGAN FOTO) -->
            <div class="flex justify-center">
              <div class="w-full max-w-md p-5 rounded-2xl bg-[#06241b] border border-emerald-500/60 text-center shadow-lg hover:border-emerald-400 transition">
                <div class="relative w-20 h-20 mx-auto mb-3">
                  <div class="w-full h-full rounded-full p-1 bg-gradient-to-tr from-emerald-400 via-teal-300 to-emerald-500 shadow-md overflow-hidden">
                    <img src="<?php echo htmlspecialchars($foto_wakil); ?>" alt="Foto Wakil Pengasuh" class="w-full h-full object-cover rounded-full bg-slate-900">
                  </div>
                  <div class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[10px] shadow border-2 border-[#06241b]">
                    <i class="fas fa-user-shield"></i>
                  </div>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-emerald-900/60 text-emerald-300 text-[10px] uppercase font-bold tracking-wider border border-emerald-700/40">
                  <?php echo htmlspecialchars($st['wakil_pengasuh']['jabatan'] ?? 'Wakil Pengasuh Pondok Pesantren'); ?>
                </span>
                <h5 class="text-lg font-bold text-white mt-1.5"><?php echo htmlspecialchars($st['wakil_pengasuh']['nama'] ?? 'Kiai / Ustadz Wakil Pengasuh'); ?></h5>
                <p class="text-xs text-slate-300 mt-1"><?php echo htmlspecialchars($st['wakil_pengasuh']['tugas'] ?? 'Mendampingi pengasuh dan mengoordinasikan seluruh unit pendidikan.'); ?></p>
              </div>
            </div>

            <!-- Vertical Connector line fanning to formal schools -->
            <div class="flex flex-col items-center">
              <div class="w-0.5 h-6 bg-emerald-500/60"></div>
              <div class="w-2.5 h-2.5 rounded-full bg-emerald-400 -mt-1"></div>
            </div>

            <!-- TIER 3: KEPALA SEKOLAH SMP & SMA (DENGAN FOTO) -->
            <div>
              <div class="text-center mb-3">
                <span class="text-[11px] font-bold text-amber-300 uppercase tracking-widest">KEPALA SEKOLAH FORMAL TERPADU</span>
              </div>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-5 max-w-3xl mx-auto">
                <!-- Kepala Sekolah SMP -->
                <div class="p-5 rounded-2xl bg-[#06241b] border border-cyan-500/40 text-center shadow-md hover:border-cyan-400 transition flex flex-col items-center">
                  <div class="relative w-16 h-16 mb-2.5">
                    <div class="w-full h-full rounded-full p-1 bg-gradient-to-tr from-cyan-400 to-blue-500 shadow overflow-hidden">
                      <img src="<?php echo htmlspecialchars($foto_smp); ?>" alt="Foto Kepala Sekolah SMP" class="w-full h-full object-cover rounded-full bg-slate-900">
                    </div>
                    <div class="absolute -bottom-1 -right-1 w-5 h-5 rounded-full bg-cyan-600 text-white flex items-center justify-center text-[9px] shadow border border-[#06241b]">
                      <i class="fas fa-school"></i>
                    </div>
                  </div>
                  <span class="px-2.5 py-0.5 rounded-full bg-cyan-950 text-cyan-300 text-[10px] uppercase font-bold tracking-wider border border-cyan-800/40">
                    <?php echo htmlspecialchars($st['kepala_smp']['jabatan'] ?? 'Kepala Sekolah SMP'); ?>
                  </span>
                  <h5 class="text-base font-bold text-white mt-1.5"><?php echo htmlspecialchars($st['kepala_smp']['nama'] ?? 'Kepala Sekolah SMP Terpadu, S.Pd.'); ?></h5>
                  <p class="text-xs text-slate-300 mt-1"><?php echo htmlspecialchars($st['kepala_smp']['tugas'] ?? 'Manajemen kurikulum nasional & pembinaan kesiswaan tingkat SMP.'); ?></p>
                </div>

                <!-- Kepala Sekolah SMA -->
                <div class="p-5 rounded-2xl bg-[#06241b] border border-indigo-500/40 text-center shadow-md hover:border-indigo-400 transition flex flex-col items-center">
                  <div class="relative w-16 h-16 mb-2.5">
                    <div class="w-full h-full rounded-full p-1 bg-gradient-to-tr from-indigo-400 to-purple-500 shadow overflow-hidden">
                      <img src="<?php echo htmlspecialchars($foto_sma); ?>" alt="Foto Kepala Sekolah SMA" class="w-full h-full object-cover rounded-full bg-slate-900">
                    </div>
                    <div class="absolute -bottom-1 -right-1 w-5 h-5 rounded-full bg-indigo-600 text-white flex items-center justify-center text-[9px] shadow border border-[#06241b]">
                      <i class="fas fa-graduation-cap"></i>
                    </div>
                  </div>
                  <span class="px-2.5 py-0.5 rounded-full bg-indigo-950 text-indigo-300 text-[10px] uppercase font-bold tracking-wider border border-indigo-800/40">
                    <?php echo htmlspecialchars($st['kepala_sma']['jabatan'] ?? 'Kepala Sekolah SMA'); ?>
                  </span>
                  <h5 class="text-base font-bold text-white mt-1.5"><?php echo htmlspecialchars($st['kepala_sma']['nama'] ?? 'Kepala Sekolah SMA Terpadu, M.Pd.'); ?></h5>
                  <p class="text-xs text-slate-300 mt-1"><?php echo htmlspecialchars($st['kepala_sma']['tugas'] ?? 'Manajemen akademik SMA, peminatan siswa, dan persiapan kelulusan/kampus.'); ?></p>
                </div>
              </div>
            </div>

            <!-- Vertical Connector line fanning to teachers -->
            <div class="flex flex-col items-center">
              <div class="w-0.5 h-6 bg-emerald-500/60"></div>
              <div class="w-2.5 h-2.5 rounded-full bg-emerald-400 -mt-1"></div>
            </div>

            <!-- TIER 4: DEWAN GURU & ASATIDZ PENGAJAR -->
            <div>
              <div class="text-center mb-4">
                <span class="text-[11px] font-bold text-emerald-400 uppercase tracking-widest">DEWAN GURU & ASATIDZ PENGAJAR</span>
                <h4 class="text-lg sm:text-xl font-bold text-white mt-1">Daftar Pendidik & Pengajar Miftahul Arifin</h4>
              </div>

              <!-- Filter Tab Guru -->
              <div class="flex flex-wrap items-center justify-center gap-2 mb-6">
                <button type="button" class="public-guru-filter-btn px-4 py-1.5 rounded-full text-xs font-bold transition bg-emerald-600 text-white shadow-md" data-cat="all">
                  Semua Guru & Asatidz
                </button>
                <button type="button" class="public-guru-filter-btn px-4 py-1.5 rounded-full text-xs font-bold transition bg-emerald-950/80 text-slate-300 hover:text-white" data-cat="SMP">
                  <i class="fas fa-school mr-1 text-cyan-400"></i> Guru SMP
                </button>
                <button type="button" class="public-guru-filter-btn px-4 py-1.5 rounded-full text-xs font-bold transition bg-emerald-950/80 text-slate-300 hover:text-white" data-cat="SMA">
                  <i class="fas fa-graduation-cap mr-1 text-indigo-400"></i> Guru SMA
                </button>
                <button type="button" class="public-guru-filter-btn px-4 py-1.5 rounded-full text-xs font-bold transition bg-emerald-950/80 text-slate-300 hover:text-white" data-cat="Madin">
                  <i class="fas fa-quran mr-1 text-amber-400"></i> Asatidz Madin
                </button>
              </div>

              <!-- Grid Kartu Foto Guru -->
              <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4" id="public-guru-grid">
                <?php foreach ($guru_list as $g): ?>
                  <?php $fg = !empty($g['foto']) ? $g['foto'] : 'images/avatar-guru-putra.svg'; ?>
                  <div class="public-guru-card p-4 rounded-2xl bg-[#061e18] border border-emerald-800/60 hover:border-emerald-500 transition duration-300 flex items-center space-x-3.5 shadow-sm group" data-cat="<?php echo htmlspecialchars($g['kategori'] ?? ''); ?>">
                    <div class="relative w-14 h-14 rounded-2xl bg-emerald-950 border border-emerald-600/40 overflow-hidden flex-shrink-0 group-hover:border-amber-400 transition">
                      <img src="<?php echo htmlspecialchars($fg); ?>" alt="<?php echo htmlspecialchars($g['nama']); ?>" class="w-full h-full object-cover">
                    </div>
                    <div class="flex-1 min-w-0">
                      <div class="flex items-center space-x-2">
                        <span class="px-2 py-0.5 rounded text-[9px] font-bold tracking-wide uppercase <?php 
                          echo ($g['kategori'] === 'SMP') ? 'bg-cyan-950 text-cyan-300 border border-cyan-800/50' : (($g['kategori'] === 'SMA') ? 'bg-indigo-950 text-indigo-300 border border-indigo-800/50' : 'bg-amber-950 text-amber-300 border border-amber-800/50'); 
                        ?>">
                          <?php echo htmlspecialchars($g['kategori']); ?>
                        </span>
                      </div>
                      <h5 class="text-sm font-bold text-white truncate mt-1 group-hover:text-amber-300 transition"><?php echo htmlspecialchars($g['nama']); ?></h5>
                      <p class="text-xs text-slate-300 truncate mt-0.5"><?php echo htmlspecialchars($g['jabatan']); ?></p>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>

              <!-- Rumpun Summary Cards -->
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-8 pt-6 border-t border-emerald-900/40">
                <?php 
                $dewan_guru = $st['dewan_guru'] ?? [];
                foreach ($dewan_guru as $dg): ?>
                  <div class="p-4 rounded-2xl bg-[#061e18]/60 border border-emerald-900/60 text-xs">
                    <div class="w-8 h-8 rounded-lg bg-emerald-800/40 text-amber-400 flex items-center justify-center text-xs mb-2">
                      <i class="<?php echo htmlspecialchars($dg['icon']); ?>"></i>
                    </div>
                    <h6 class="font-bold text-white"><?php echo htmlspecialchars($dg['kategori']); ?></h6>
                    <p class="text-slate-400 text-[11px] mt-1"><?php echo htmlspecialchars($dg['desc']); ?></p>
                    <div class="mt-2 text-emerald-400 text-[10px] font-medium border-t border-emerald-900/40 pt-1.5">
                      <i class="fas fa-check-circle mr-1"></i><?php echo htmlspecialchars($dg['anggota']); ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>

            </div>

          </div>

        </div>
      </div>

      <!-- Panel 3: Program Pendidikan (Formal, Non-Formal, Ekstrakurikuler) -->
      <?php
        $pendidikanData = $profil['pendidikan'] ?? [];
        $formalList = $pendidikanData['formal'] ?? [];
        $nonFormalList = $pendidikanData['non_formal'] ?? [];
        $ekskulList = $pendidikanData['ekstrakurikuler'] ?? [];
      ?>
      <div id="tab-pendidikan" class="profil-tab-panel hidden">
        <div id="profil-pendidikan" class="p-6 sm:p-10 rounded-3xl bg-[#092920]/90 border border-emerald-600/30 shadow-2xl">
          <div class="text-center max-w-2xl mx-auto mb-10">
            <span class="px-3 py-1 rounded-full bg-emerald-500/10 text-emerald-400 text-xs font-bold uppercase tracking-widest border border-emerald-500/20">
              PROGRAM PENDIDIKAN & PENGEMBANGAN SANTRI
            </span>
            <h3 class="text-2xl sm:text-3xl font-black text-white mt-2">Kurikulum Terintegrasi Salaf & Modern</h3>
            <p class="text-xs sm:text-sm text-slate-300 mt-1">
              Menyeimbangkan keilmuan agama berkarakter salafus sholih, pendidikan formal terakreditasi nasional, serta pembinaan minat & bakat santri.
            </p>
          </div>

          <!-- BAGIAN 1: PENDIDIKAN FORMAL (SMP & SMA) -->
          <div class="mb-12">
            <div class="flex items-center space-x-3 mb-6 pb-3 border-b border-emerald-800/60">
              <div class="w-10 h-10 rounded-xl bg-amber-400 text-slate-950 flex items-center justify-center text-lg font-black shadow-md shadow-amber-400/20">
                <i class="fas fa-school"></i>
              </div>
              <div>
                <h4 class="text-lg sm:text-xl font-black text-white">1. Pendidikan Formal (SMP & SMA)</h4>
                <p class="text-xs text-emerald-300">Sekolah formal terakreditasi Kurikulum Merdeka nasional di bawah naungan Kemendikbudristek RI</p>
              </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
              <?php foreach ($formalList as $item): ?>
                <div class="p-6 sm:p-7 rounded-2xl bg-[#061e18]/80 border border-emerald-500/30 hover:border-amber-400/50 transition-all duration-300 shadow-xl flex flex-col justify-between group">
                  <div>
                    <!-- Header Kartu: Logo & Nama -->
                    <div class="flex items-start space-x-4 mb-4">
                      <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-2xl p-2 bg-[#031510] border-2 border-emerald-500/40 flex items-center justify-center shrink-0 shadow-lg group-hover:scale-105 transition-transform">
                        <img src="<?php echo htmlspecialchars($item['logo'] ?? 'images/logo.png'); ?>" alt="Logo <?php echo htmlspecialchars($item['nama'] ?? 'Sekolah'); ?>" class="w-full h-full object-contain">
                      </div>
                      <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                          <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-400 text-slate-950 uppercase tracking-wider">
                            <?php echo htmlspecialchars($item['akreditasi'] ?? 'Terakreditasi'); ?>
                          </span>
                          <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-900/80 text-emerald-300 border border-emerald-700/50">
                            Formal
                          </span>
                        </div>
                        <h5 class="text-lg sm:text-xl font-black text-white group-hover:text-amber-300 transition-colors">
                          <?php echo htmlspecialchars($item['nama'] ?? ''); ?>
                        </h5>
                        <p class="text-xs text-slate-400 mt-0.5"><?php echo htmlspecialchars($item['jenjang'] ?? ''); ?></p>
                      </div>
                    </div>

                    <!-- Deskripsi -->
                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed mb-4">
                      <?php echo htmlspecialchars($item['deskripsi'] ?? ''); ?>
                    </p>

                    <!-- Info Box: Kurikulum, Fasilitas, Keunggulan -->
                    <div class="space-y-2 text-xs">
                      <?php if (!empty($item['kurikulum'])): ?>
                        <div class="p-2.5 rounded-xl bg-[#031510]/70 border border-emerald-900/60 flex items-start space-x-2">
                          <i class="fas fa-book-open text-amber-400 mt-0.5"></i>
                          <div>
                            <strong class="text-slate-200">Kurikulum:</strong>
                            <span class="text-slate-300"><?php echo htmlspecialchars($item['kurikulum']); ?></span>
                          </div>
                        </div>
                      <?php endif; ?>

                      <?php if (!empty($item['fasilitas'])): ?>
                        <div class="p-2.5 rounded-xl bg-[#031510]/70 border border-emerald-900/60 flex items-start space-x-2">
                          <i class="fas fa-chalkboard text-emerald-400 mt-0.5"></i>
                          <div>
                            <strong class="text-slate-200">Fasilitas:</strong>
                            <span class="text-slate-300"><?php echo htmlspecialchars($item['fasilitas']); ?></span>
                          </div>
                        </div>
                      <?php endif; ?>

                      <?php if (!empty($item['keunggulan'])): ?>
                        <div class="p-2.5 rounded-xl bg-emerald-950/40 border border-emerald-700/40 flex items-start space-x-2">
                          <i class="fas fa-star text-amber-400 mt-0.5"></i>
                          <div>
                            <strong class="text-amber-300">Keunggulan:</strong>
                            <span class="text-slate-200"><?php echo htmlspecialchars($item['keunggulan']); ?></span>
                          </div>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>

                  <!-- Footer Kartu -->
                  <div class="mt-6 pt-4 border-t border-emerald-900/60 flex items-center justify-between text-xs">
                    <span class="text-slate-400 text-[11px]"><i class="fas fa-check-circle text-emerald-400 mr-1"></i> Ijazah Resmi Negara</span>
                    <a href="psb-online.php" class="px-3.5 py-1.5 rounded-xl bg-emerald-600/30 hover:bg-emerald-600 text-emerald-300 hover:text-white font-bold transition flex items-center space-x-1.5">
                      <span>Daftar Sekarang</span>
                      <i class="fas fa-arrow-right text-[10px]"></i>
                    </a>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- BAGIAN 2: PENDIDIKAN NON-FORMAL (MADIN) -->
          <div class="mb-12">
            <div class="flex items-center space-x-3 mb-6 pb-3 border-b border-emerald-800/60">
              <div class="w-10 h-10 rounded-xl bg-emerald-500 text-slate-950 flex items-center justify-center text-lg font-black shadow-md shadow-emerald-500/20">
                <i class="fas fa-quran"></i>
              </div>
              <div>
                <h4 class="text-lg sm:text-xl font-black text-white">2. Pendidikan Non-Formal (Madrasah Diniyah / MADIN)</h4>
                <p class="text-xs text-emerald-300">Pendidikan salafiyah kitab kuning berjenjang (Ula, Wustho, Ulya) di bawah naungan Kemenag RI</p>
              </div>
            </div>

            <?php foreach ($nonFormalList as $item): ?>
              <div class="p-6 sm:p-8 rounded-2xl bg-gradient-to-br from-[#06241c] via-[#041a14] to-[#02130e] border border-emerald-500/40 shadow-xl">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                  <!-- Logo Madin -->
                  <div class="lg:col-span-3 flex flex-col items-center text-center">
                    <div class="w-28 h-28 sm:w-32 sm:h-32 rounded-3xl p-3 bg-[#031510] border-2 border-amber-400/50 flex items-center justify-center shadow-xl mb-3">
                      <img src="<?php echo htmlspecialchars($item['logo'] ?? 'images/logo-madin.svg'); ?>" alt="Logo <?php echo htmlspecialchars($item['nama'] ?? 'MADIN'); ?>" class="w-full h-full object-contain">
                    </div>
                    <span class="px-3 py-1 rounded-full text-[11px] font-black bg-amber-400/20 text-amber-300 border border-amber-400/30">
                      Ruh Salaf Pesantren
                    </span>
                  </div>

                  <!-- Konten Madin -->
                  <div class="lg:col-span-9 space-y-4">
                    <div>
                      <h5 class="text-xl sm:text-2xl font-black text-white flex items-center flex-wrap gap-2">
                        <span><?php echo htmlspecialchars($item['nama'] ?? ''); ?></span>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-600/30 text-emerald-300 border border-emerald-500/30">
                          Non-Formal
                        </span>
                      </h5>
                      <p class="text-xs sm:text-sm text-amber-300 font-semibold mt-0.5">
                        <?php echo htmlspecialchars($item['jenjang'] ?? ''); ?>
                      </p>
                    </div>

                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                      <?php echo htmlspecialchars($item['deskripsi'] ?? ''); ?>
                    </p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs pt-1">
                      <?php if (!empty($item['jenjang_kelas'])): ?>
                        <div class="p-3 rounded-xl bg-[#031510]/80 border border-emerald-900/60">
                          <div class="font-bold text-amber-300 mb-1 flex items-center space-x-1.5">
                            <i class="fas fa-layer-group"></i>
                            <span>Tingkatan Kelas:</span>
                          </div>
                          <p class="text-slate-300 text-[11px]"><?php echo htmlspecialchars($item['jenjang_kelas']); ?></p>
                        </div>
                      <?php endif; ?>

                      <?php if (!empty($item['kurikulum'])): ?>
                        <div class="p-3 rounded-xl bg-[#031510]/80 border border-emerald-900/60">
                          <div class="font-bold text-emerald-400 mb-1 flex items-center space-x-1.5">
                            <i class="fas fa-scroll"></i>
                            <span>Kurikulum Salafiyah:</span>
                          </div>
                          <p class="text-slate-300 text-[11px]"><?php echo htmlspecialchars($item['kurikulum']); ?></p>
                        </div>
                      <?php endif; ?>
                    </div>

                    <?php if (!empty($item['kitab_inti'])): ?>
                      <div class="p-3 rounded-xl bg-[#031510]/80 border border-emerald-900/60 text-xs">
                        <div class="font-bold text-slate-200 mb-1 flex items-center space-x-1.5">
                          <i class="fas fa-book text-amber-400"></i>
                          <span>Kitab Kuning Rujukan Inti:</span>
                        </div>
                        <p class="text-emerald-200 text-[11px] font-mono leading-relaxed">
                          <?php echo htmlspecialchars($item['kitab_inti']); ?>
                        </p>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <!-- BAGIAN 3: EKSTRAKURIKULER (KARATE, SENI HADROH) -->
          <div>
            <div class="flex items-center space-x-3 mb-6 pb-3 border-b border-emerald-800/60">
              <div class="w-10 h-10 rounded-xl bg-purple-500 text-white flex items-center justify-center text-lg font-black shadow-md shadow-purple-500/20">
                <i class="fas fa-star"></i>
              </div>
              <div>
                <h4 class="text-lg sm:text-xl font-black text-white">3. Ekstrakurikuler & Pengembangan Bakat</h4>
                <p class="text-xs text-emerald-300">Penyaluran minat santri dalam bidang bela diri, seni budaya islami, dan kepemimpinan</p>
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <?php foreach ($ekskulList as $item): ?>
                <div class="p-6 rounded-2xl bg-[#061e18]/80 border border-emerald-500/30 hover:border-amber-400/50 transition-all duration-300 shadow-xl flex flex-col justify-between group">
                  <div>
                    <div class="flex items-center space-x-4 mb-4">
                      <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl p-2 bg-[#031510] border-2 border-emerald-500/40 flex items-center justify-center shrink-0 shadow-lg group-hover:scale-105 transition-transform">
                        <img src="<?php echo htmlspecialchars($item['logo'] ?? 'images/logo.png'); ?>" alt="Logo <?php echo htmlspecialchars($item['nama'] ?? 'Ekskul'); ?>" class="w-full h-full object-contain">
                      </div>
                      <div class="flex-1 min-w-0">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-purple-900/60 text-purple-300 border border-purple-700/50">
                          <?php echo htmlspecialchars($item['kategori'] ?? 'Ekstrakurikuler'); ?>
                        </span>
                        <h5 class="text-lg sm:text-xl font-black text-white group-hover:text-amber-300 transition-colors mt-1">
                          <?php echo htmlspecialchars($item['nama'] ?? ''); ?>
                        </h5>
                      </div>
                    </div>

                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed mb-4">
                      <?php echo htmlspecialchars($item['deskripsi'] ?? ''); ?>
                    </p>

                    <div class="space-y-2 text-xs">
                      <?php if (!empty($item['jadwal'])): ?>
                        <div class="p-2.5 rounded-xl bg-[#031510]/70 border border-emerald-900/60 flex items-center space-x-2">
                          <i class="far fa-clock text-amber-400"></i>
                          <div>
                            <strong class="text-slate-300">Jadwal:</strong>
                            <span class="text-emerald-300 font-medium"><?php echo htmlspecialchars($item['jadwal']); ?></span>
                          </div>
                        </div>
                      <?php endif; ?>

                      <?php if (!empty($item['pembina'])): ?>
                        <div class="p-2.5 rounded-xl bg-[#031510]/70 border border-emerald-900/60 flex items-center space-x-2">
                          <i class="fas fa-user-tie text-emerald-400"></i>
                          <div>
                            <strong class="text-slate-300">Pembina:</strong>
                            <span class="text-slate-200"><?php echo htmlspecialchars($item['pembina']); ?></span>
                          </div>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>

                  <div class="mt-5 pt-3 border-t border-emerald-900/60 flex items-center justify-between text-xs text-slate-400">
                    <span><i class="fas fa-medal text-amber-400 mr-1"></i> Prestasi & Karakter</span>
                    <span class="text-emerald-400 font-bold">Aktif Santri</span>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- Bottom Action CTA -->
          <div class="mt-12 p-6 sm:p-8 rounded-3xl bg-gradient-to-r from-emerald-900/80 via-emerald-950 to-[#041d16] border border-emerald-500/40 text-center flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="text-left">
              <h4 class="text-lg font-black text-white">Ingin Bergabung Menjadi Santri MIFA?</h4>
              <p class="text-xs text-slate-300 mt-0.5">Pendaftaran Santri Baru (PSB) dibuka untuk jenjang SMP, SMA, dan Madin Salafiyah.</p>
            </div>
            <div class="flex flex-wrap gap-2.5 shrink-0">
              <a href="psb-online.php" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-yellow-400 hover:from-amber-400 hover:to-yellow-300 text-slate-950 font-black text-xs shadow-lg transition">
                <i class="fas fa-user-plus mr-1.5"></i> Daftar Santri Baru (PSB)
              </a>
              <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $identitas['whatsapp_1'] ?? '6281234567890'); ?>?text=Halo%20Admin%20MIFA,%20saya%20ingin%20bertanya%20seputar%20Program%20Pendidikan%20Pesantren" target="_blank" class="px-4 py-2.5 rounded-xl bg-emerald-700/60 hover:bg-emerald-600 text-white font-bold text-xs border border-emerald-500/40 transition">
                <i class="fab fa-whatsapp mr-1.5"></i> Tanya Informasi
              </a>
            </div>
          </div>

        </div>
      </div>

    </div>
  </section>

  <!-- ================= SECTION 2: INFORMASI LENGKAP ================= -->
  <!-- Sejarah, Santri, Struktur Pengurus, Sistem Pendidikan, Keorganisasian, Orang Tua / Wali -->
  <section id="informasi" class="py-20 bg-[#061a14] border-t border-b border-emerald-900/40 relative">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      
      <!-- Section Header -->
      <div class="text-center max-w-3xl mx-auto mb-12">
        <span class="px-3.5 py-1 rounded-full bg-amber-500/10 text-amber-400 text-xs font-bold tracking-widest uppercase border border-amber-500/20">
          INFORMASI PESANTREN
        </span>
        <h2 class="text-3xl sm:text-4xl font-extrabold text-white mt-3">
          Pusat Informasi & Layanan Terpadu
        </h2>
        <p class="text-slate-400 text-sm sm:text-base mt-2">
          Jelajahi sejarah, kehidupan santri, sistem pendidikan, hingga panduan lengkap bagi orang tua/wali santri.
        </p>

        <!-- Information Sub-tabs Navigation -->
        <div class="flex flex-wrap justify-center gap-2 mt-8">
          <button data-tab="info-sejarah" class="info-tab-btn tab-active px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center space-x-1.5">
            <i class="fas fa-history text-amber-400"></i>
            <span>Sejarah</span>
          </button>
          <button data-tab="info-santri" class="info-tab-btn tab-inactive px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center space-x-1.5">
            <i class="fas fa-user-graduate text-emerald-400"></i>
            <span>Santri</span>
          </button>
          <button data-tab="info-pengurus" class="info-tab-btn tab-inactive px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center space-x-1.5">
            <i class="fas fa-users-cog text-cyan-400"></i>
            <span>Struktur Pengurus</span>
          </button>
          <button data-tab="info-pendidikan" class="info-tab-btn tab-inactive px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center space-x-1.5">
            <i class="fas fa-book-open text-yellow-400"></i>
            <span>Sistem Pendidikan</span>
          </button>
          <button data-tab="info-keorganisasian" class="info-tab-btn tab-inactive px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center space-x-1.5">
            <i class="fas fa-network-wired text-purple-400"></i>
            <span>Keorganisasian</span>
          </button>
          <button data-tab="info-prestasi" class="info-tab-btn tab-inactive px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center space-x-1.5">
            <i class="fas fa-trophy text-amber-400"></i>
            <span class="text-amber-300 font-bold">Prestasi Santri</span>
          </button>
          <button data-tab="info-wali" class="info-tab-btn tab-inactive px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center space-x-1.5">
            <i class="fas fa-hands-helping text-amber-400"></i>
            <span class="text-amber-300 font-black">Orang Tua / Wali</span>
          </button>
        </div>
      </div>

      <!-- Tab 1: Sejarah -->
      <div id="info-sejarah" class="info-tab-panel">
        <div id="informasi-sejarah" class="p-8 sm:p-10 rounded-3xl bg-[#092920]/80 border border-emerald-600/30 shadow-2xl">
          <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-7 space-y-4">
              <span class="text-amber-400 font-bold text-xs uppercase tracking-widest">TAPAK TILAS & PERJUANGAN</span>
              <h3 class="text-2xl sm:text-3xl font-black text-white"><?php echo htmlspecialchars($informasi['sejarah']['judul'] ?? 'Sejarah Berdirinya Pondok Pesantren'); ?></h3>
              <p class="text-slate-300 text-sm sm:text-base leading-relaxed">
                <?php echo htmlspecialchars($informasi['sejarah']['paragraf1'] ?? ''); ?>
              </p>
              <p class="text-slate-300 text-sm sm:text-base leading-relaxed">
                <?php echo htmlspecialchars($informasi['sejarah']['paragraf2'] ?? ''); ?>
              </p>
              <div class="p-4 rounded-xl bg-emerald-950/60 border-l-4 border-amber-400 text-sm text-emerald-200 italic">
                "<?php echo htmlspecialchars($informasi['sejarah']['kutipan'] ?? ''); ?>"
              </div>
            </div>
            <div class="lg:col-span-5">
              <div class="relative rounded-2xl overflow-hidden border border-emerald-500/30 p-6 bg-gradient-to-br from-emerald-950 to-[#07241c]">
                <div class="text-center space-y-4">
                  <div class="w-16 h-16 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center mx-auto text-2xl">
                    <i class="fas fa-monument"></i>
                  </div>
                  <h4 class="text-lg font-bold text-white">Tonggak Perkembangan</h4>
                  <ul class="text-left space-y-2.5 text-xs sm:text-sm text-slate-300">
                    <?php 
                    $tonggaks = $informasi['sejarah']['tonggak'] ?? [];
                    foreach ($tonggaks as $tg): ?>
                      <li class="flex items-center space-x-2">
                        <i class="fas fa-check text-emerald-400"></i>
                        <span><?php echo htmlspecialchars($tg); ?></span>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Tab 2: Santri -->
      <div id="info-santri" class="info-tab-panel hidden">
        <div id="informasi-santri" class="p-8 sm:p-10 rounded-3xl bg-[#092920]/80 border border-emerald-600/30 shadow-2xl space-y-8">
          <div class="text-center max-w-2xl mx-auto">
            <span class="text-amber-400 font-bold text-xs uppercase tracking-widest">KEHIDUPAN & PEMBINAAN</span>
            <h3 class="text-2xl sm:text-3xl font-black text-white mt-1">Dunia Santri Miftahul Arifin</h3>
            <p class="text-xs sm:text-sm text-slate-300 mt-2">
              <?php echo htmlspecialchars($informasi['santri']['deskripsi'] ?? ''); ?>
            </p>
          </div>

          <!-- 24-Hour Schedule Breakdown -->
          <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="p-5 rounded-2xl bg-emerald-950/60 border border-emerald-700/40">
              <div class="flex items-center space-x-3 mb-3">
                <div class="w-8 h-8 rounded-lg bg-blue-500/20 text-blue-400 flex items-center justify-center font-bold text-xs"><i class="fas fa-sun"></i></div>
                <h4 class="font-bold text-white text-sm">Pagi Hari</h4>
              </div>
              <ul class="text-xs text-slate-300 space-y-2">
                <?php foreach (($informasi['santri']['jadwal_pagi'] ?? []) as $jp): ?>
                  <li>• <?php echo htmlspecialchars($jp); ?></li>
                <?php endforeach; ?>
              </ul>
            </div>

            <div class="p-5 rounded-2xl bg-emerald-950/60 border border-emerald-700/40">
              <div class="flex items-center space-x-3 mb-3">
                <div class="w-8 h-8 rounded-lg bg-amber-500/20 text-amber-400 flex items-center justify-center font-bold text-xs"><i class="fas fa-cloud-sun"></i></div>
                <h4 class="font-bold text-white text-sm">Siang - Sore</h4>
              </div>
              <ul class="text-xs text-slate-300 space-y-2">
                <?php foreach (($informasi['santri']['jadwal_siang'] ?? []) as $js): ?>
                  <li>• <?php echo htmlspecialchars($js); ?></li>
                <?php endforeach; ?>
              </ul>
            </div>

            <div class="p-5 rounded-2xl bg-emerald-950/60 border border-emerald-700/40">
              <div class="flex items-center space-x-3 mb-3">
                <div class="w-8 h-8 rounded-lg bg-indigo-500/20 text-indigo-400 flex items-center justify-center font-bold text-xs"><i class="fas fa-moon"></i></div>
                <h4 class="font-bold text-white text-sm">Malam Hari</h4>
              </div>
              <ul class="text-xs text-slate-300 space-y-2">
                <?php foreach (($informasi['santri']['jadwal_malam'] ?? []) as $jm): ?>
                  <li>• <?php echo htmlspecialchars($jm); ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>
        </div>
      </div>

      <!-- Tab 3: Struktur Pengurus -->
      <div id="info-pengurus" class="info-tab-panel hidden">
        <div id="informasi-pengurus" class="p-8 sm:p-10 rounded-3xl bg-[#092920]/80 border border-emerald-600/30 shadow-2xl space-y-8">
          <div class="text-center max-w-2xl mx-auto">
            <span class="text-cyan-400 font-bold text-xs uppercase tracking-widest">TATA KELOLA INTERNAL</span>
            <h3 class="text-2xl sm:text-3xl font-black text-white mt-1">Struktur Pengurus Pondok Pesantren</h3>
            <p class="text-xs sm:text-sm text-slate-300 mt-2">
              Jajaran pengurus harian yang mengawal ketertiban, keamanan, kebersihan, serta ibadah harian para santri.
            </p>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach (($informasi['pengurus'] ?? []) as $pgr): ?>
              <div class="p-5 rounded-2xl bg-emerald-950/60 border border-emerald-700/40 flex items-start space-x-4">
                <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-lg flex-shrink-0">
                  <i class="<?php echo htmlspecialchars($pgr['icon'] ?? 'fas fa-user'); ?>"></i>
                </div>
                <div>
                  <h4 class="font-bold text-white text-sm"><?php echo htmlspecialchars($pgr['jabatan']); ?></h4>
                  <p class="text-xs text-slate-400 mt-1"><?php echo htmlspecialchars($pgr['tugas']); ?></p>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- Tab 4: Sistem Pendidikan -->
      <div id="info-pendidikan" class="info-tab-panel hidden">
        <div id="informasi-pendidikan" class="p-8 sm:p-10 rounded-3xl bg-[#092920]/80 border border-emerald-600/30 shadow-2xl space-y-8">
          <div class="text-center max-w-2xl mx-auto">
            <span class="text-yellow-400 font-bold text-xs uppercase tracking-widest">KURIKULUM & PEMBELAJARAN</span>
            <h3 class="text-2xl sm:text-3xl font-black text-white mt-1">Sistem Pendidikan & Pengajaran</h3>
            <p class="text-xs sm:text-sm text-slate-300 mt-2">
              Kombinasi kurikulum Salafiyah berbasis kitab kuning otentik serta pendidikan tahfidz dan formal.
            </p>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <?php foreach (($informasi['pendidikan'] ?? []) as $pdd): ?>
              <div class="p-6 rounded-2xl bg-emerald-950/60 border border-emerald-700/40">
                <div class="flex items-center space-x-3 mb-3">
                  <span class="w-9 h-9 rounded-xl bg-amber-400/20 text-amber-400 flex items-center justify-center font-bold"><i class="<?php echo htmlspecialchars($pdd['icon'] ?? 'fas fa-book'); ?>"></i></span>
                  <h4 class="text-base font-bold text-white"><?php echo htmlspecialchars($pdd['nama']); ?></h4>
                </div>
                <p class="text-xs sm:text-sm text-slate-300 leading-relaxed mb-3">
                  <?php echo htmlspecialchars($pdd['desc']); ?>
                </p>
                <div class="text-[11px] text-emerald-400 font-medium"><?php echo htmlspecialchars($pdd['metode']); ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- Tab 5: Keorganisasian -->
      <div id="info-keorganisasian" class="info-tab-panel hidden">
        <div id="informasi-keorganisasian" class="p-8 sm:p-10 rounded-3xl bg-[#092920]/80 border border-emerald-600/30 shadow-2xl space-y-8">
          <div class="text-center max-w-2xl mx-auto">
            <span class="text-purple-400 font-bold text-xs uppercase tracking-widest">WADAH KEPEMIMPINAN</span>
            <h3 class="text-2xl sm:text-3xl font-black text-white mt-1">Keorganisasian Santri</h3>
            <p class="text-xs sm:text-sm text-slate-300 mt-2">
              Melatih kemampuan berorganisasi, tanggung jawab sosial, kepemimpinan, dan ukhuwah islamiyah santri.
            </p>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <?php foreach (($informasi['keorganisasian'] ?? []) as $org): ?>
              <div class="p-6 rounded-2xl bg-emerald-950/60 border border-emerald-700/40 text-center">
                <div class="w-14 h-14 rounded-2xl bg-purple-500/20 text-purple-400 flex items-center justify-center text-2xl mx-auto mb-4">
                  <i class="<?php echo htmlspecialchars($org['icon'] ?? 'fas fa-star'); ?>"></i>
                </div>
                <h4 class="font-bold text-white text-base"><?php echo htmlspecialchars($org['nama']); ?></h4>
                <p class="text-xs text-slate-300 mt-2 leading-relaxed">
                  <?php echo htmlspecialchars($org['desc']); ?>
                </p>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- Tab 6: Orang Tua / Wali Santri -->
      <div id="info-wali" class="info-tab-panel hidden">
        <div id="informasi-wali" class="p-8 sm:p-10 rounded-3xl bg-gradient-to-br from-[#0a2f24] to-[#071c16] border-2 border-amber-400/40 shadow-2xl space-y-8">
          <div class="text-center max-w-3xl mx-auto">
            <span class="text-amber-400 font-bold text-xs uppercase tracking-widest px-3 py-1 bg-amber-400/10 rounded-full border border-amber-400/30">
              PANDUAN ORANG TUA / WALI SANTRI
            </span>
            <h3 class="text-2xl sm:text-3xl font-black text-white mt-2">Kemitraan Wali Santri & Pesantren</h3>
            <p class="text-xs sm:text-sm text-slate-300 mt-2">
              Keberhasilan pembinaan santri terwujud melalui keselarasan doa, keteladanan, serta kepatuhan pada aturan yang ditetapkan oleh dewan masyayikh.
            </p>
          </div>

          <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- 1. Jadwal Kunjungan / Sambangan -->
            <div class="p-6 rounded-2xl bg-emerald-950/80 border border-emerald-600/40">
              <div class="w-10 h-10 rounded-xl bg-amber-400/20 text-amber-400 flex items-center justify-center text-lg mb-3">
                <i class="far fa-calendar-check"></i>
              </div>
              <h4 class="font-bold text-white text-base">Jadwal Sowan & Sambangan</h4>
              <div class="mt-3 space-y-2 text-xs text-slate-300 leading-relaxed">
                <p>• <strong>Hari Kunjungan:</strong> <?php echo htmlspecialchars($informasi['wali']['jadwal']['hari'] ?? ''); ?></p>
                <p>• <strong>Waktu Buka:</strong> <?php echo htmlspecialchars($informasi['wali']['jadwal']['jam'] ?? ''); ?></p>
                <p>• <strong>Lokasi Bertemu:</strong> <?php echo htmlspecialchars($informasi['wali']['jadwal']['lokasi'] ?? ''); ?></p>
              </div>
            </div>

            <!-- 2. Tata Tertib Kunjungan -->
            <div class="p-6 rounded-2xl bg-emerald-950/80 border border-emerald-600/40">
              <div class="w-10 h-10 rounded-xl bg-emerald-400/20 text-emerald-400 flex items-center justify-center text-lg mb-3">
                <i class="fas fa-clipboard-list"></i>
              </div>
              <h4 class="font-bold text-white text-base">Tata Tertib Wali Santri</h4>
              <div class="mt-3 space-y-2 text-xs text-slate-300 leading-relaxed">
                <?php foreach (($informasi['wali']['tata_tertib'] ?? []) as $tt): ?>
                  <p>• <?php echo htmlspecialchars($tt); ?></p>
                <?php endforeach; ?>
              </div>
            </div>

            <!-- 3. Administrasi & Syahriah -->
            <div class="p-6 rounded-2xl bg-emerald-950/80 border border-emerald-600/40">
              <div class="w-10 h-10 rounded-xl bg-cyan-400/20 text-cyan-400 flex items-center justify-center text-lg mb-3">
                <i class="fas fa-wallet"></i>
              </div>
              <h4 class="font-bold text-white text-base">Informasi Administrasi / Syahriah</h4>
              <div class="mt-3 space-y-2 text-xs text-slate-300 leading-relaxed">
                <?php foreach (($informasi['wali']['administrasi'] ?? []) as $ad): ?>
                  <p>• <?php echo htmlspecialchars($ad); ?></p>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <!-- Quick Portal CTA for Parents -->
          <div class="p-5 rounded-2xl bg-amber-500/10 border border-amber-400/30 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center space-x-3">
              <i class="fas fa-id-card text-2xl text-amber-400"></i>
              <div>
                <h5 class="text-sm font-bold text-white">Ingin mengecek status & perkembangan putra/putri Anda?</h5>
                <p class="text-xs text-slate-300">Gunakan Portal Santri & Wali dengan memasukkan NIS (Nomor Induk Santri).</p>
              </div>
            </div>
            <button class="open-portal-btn px-5 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-bold text-xs whitespace-nowrap shadow-md">
              Buka Portal Santri & Wali &rarr;
            </button>
          </div>

        </div>
      </div>

      <!-- Tab 7: Prestasi & Kejuaraan Santri / Siswa -->
      <div id="info-prestasi" class="info-tab-panel hidden">
        <div id="informasi-prestasi" class="p-6 sm:p-10 rounded-3xl bg-[#092920]/80 border border-emerald-600/30 shadow-2xl">
          
          <!-- Header Prestasi -->
          <div class="flex flex-col md:flex-row md:items-end justify-between pb-6 mb-8 border-b border-emerald-800/60 gap-4">
            <div>
              <div class="flex items-center space-x-2">
                <span class="w-8 h-8 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center text-sm shadow">
                  <i class="fas fa-trophy"></i>
                </span>
                <span class="text-amber-400 font-bold text-xs uppercase tracking-widest">
                  TOREHAN KEJUARAAN & PENGHARGAAN
                </span>
              </div>
              <h3 class="text-2xl sm:text-3xl font-black text-white mt-2">
                Prestasi Santri & Siswa Terkini
              </h3>
              <p class="text-slate-300 text-sm mt-1 max-w-2xl">
                Bukti nyata dedikasi dan gemilangnya santri Yayasan Miftahul Arifin dalam mengharumkan nama pesantren di bidang olahraga bela diri karate, seni hadroh sholawat, musabaqah kitab kuning (MQK), hingga olimpiade akademik.
              </p>
            </div>

            <!-- Filter Kategori Cepat -->
            <div class="flex flex-wrap gap-1.5 self-start md:self-end">
              <button onclick="filterPrestasi('all', this)" class="prestasi-filter-btn px-3 py-1.5 rounded-xl bg-amber-400 text-slate-950 font-bold text-xs shadow transition cursor-pointer">
                Semua
              </button>
              <button onclick="filterPrestasi('karate', this)" class="prestasi-filter-btn px-3 py-1.5 rounded-xl bg-emerald-950/80 hover:bg-emerald-900 text-slate-300 font-medium text-xs border border-emerald-800/60 transition cursor-pointer">
                Karate
              </button>
              <button onclick="filterPrestasi('hadroh', this)" class="prestasi-filter-btn px-3 py-1.5 rounded-xl bg-emerald-950/80 hover:bg-emerald-900 text-slate-300 font-medium text-xs border border-emerald-800/60 transition cursor-pointer">
                Hadroh
              </button>
              <button onclick="filterPrestasi('kitab', this)" class="prestasi-filter-btn px-3 py-1.5 rounded-xl bg-emerald-950/80 hover:bg-emerald-900 text-slate-300 font-medium text-xs border border-emerald-800/60 transition cursor-pointer">
                MQK / Kitab
              </button>
              <button onclick="filterPrestasi('akademik', this)" class="prestasi-filter-btn px-3 py-1.5 rounded-xl bg-emerald-950/80 hover:bg-emerald-900 text-slate-300 font-medium text-xs border border-emerald-800/60 transition cursor-pointer">
                Akademik
              </button>
            </div>
          </div>

          <!-- Grid Daftar Kartu Prestasi -->
          <?php if (empty($prestasi)): ?>
            <div class="text-center py-16 text-slate-400">
              <i class="fas fa-trophy text-5xl text-emerald-800/80 mb-3"></i>
              <p class="text-base font-semibold text-slate-300">Belum ada dokumentasi prestasi yang dipublikasikan.</p>
              <p class="text-xs text-slate-500 mt-1">Admin dapat mengunggah foto kejuaraan melalui Pengaturan Web Publik.</p>
            </div>
          <?php else: ?>
            <div id="prestasi-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
              <?php foreach ($prestasi as $p): 
                $fotoPath = !empty($p['foto']) ? htmlspecialchars($p['foto']) : 'images/ekskul-karate.svg';
                $kat = htmlspecialchars($p['kategori'] ?? 'Lainnya');
              ?>
                <div class="prestasi-card group rounded-2xl bg-[#062018]/90 border border-emerald-700/40 hover:border-amber-400/50 shadow-xl overflow-hidden flex flex-col justify-between transition-all duration-300 hover:-translate-y-1" data-kategori="<?php echo strtolower($kat); ?>">
                  
                  <!-- Foto Kejuaraan dengan Hover Lightbox -->
                  <div class="relative h-48 bg-slate-950 overflow-hidden cursor-pointer" onclick="openPrestasiModal('<?php echo $fotoPath; ?>', '<?php echo htmlspecialchars(addslashes($p['judul'] ?? '')); ?>', '<?php echo htmlspecialchars(addslashes($p['santri'] ?? '')); ?>', '<?php echo htmlspecialchars(addslashes($p['tingkat'] ?? '')); ?>')">
                    <img src="<?php echo $fotoPath; ?>" alt="<?php echo htmlspecialchars($p['judul'] ?? ''); ?>" class="w-full h-full object-cover group-hover:scale-110 transition duration-500 filter brightness-95 group-hover:brightness-105">
                    
                    <!-- Overlay Badge Tingkat -->
                    <div class="absolute top-2.5 left-2.5">
                      <span class="px-2.5 py-1 rounded-lg bg-slate-950/80 backdrop-blur-md text-amber-300 border border-amber-400/40 text-[10px] font-black uppercase tracking-wider shadow">
                        <i class="fas fa-medal text-amber-400 mr-1"></i>
                        <?php echo htmlspecialchars($p['tingkat'] ?? 'Kejuaraan'); ?>
                      </span>
                    </div>

                    <!-- Tahun Badge -->
                    <div class="absolute top-2.5 right-2.5">
                      <span class="px-2 py-0.5 rounded-md bg-emerald-950/85 backdrop-blur-md text-emerald-300 border border-emerald-600/40 text-[10px] font-bold">
                        <?php echo htmlspecialchars($p['tahun'] ?? date('Y')); ?>
                      </span>
                    </div>

                    <!-- Klik untuk Perbesar Overlay -->
                    <div class="absolute inset-0 bg-emerald-950/50 opacity-0 group-hover:opacity-100 flex items-center justify-center transition backdrop-blur-[2px]">
                      <span class="px-3 py-1.5 rounded-xl bg-amber-400 text-slate-950 font-black text-xs shadow flex items-center space-x-1.5">
                        <i class="fas fa-search-plus"></i>
                        <span>Lihat Foto Penuh</span>
                      </span>
                    </div>
                  </div>

                  <!-- Konten Info Prestasi -->
                  <div class="p-4 flex-1 flex flex-col justify-between">
                    <div>
                      <div class="flex items-center space-x-2 text-[11px] text-emerald-400 font-bold mb-1.5">
                        <span class="px-2 py-0.5 rounded bg-emerald-900/60 border border-emerald-700/50">
                          <?php echo $kat; ?>
                        </span>
                      </div>
                      <h4 class="text-sm font-bold text-white line-clamp-2 leading-snug group-hover:text-amber-300 transition">
                        <?php echo htmlspecialchars($p['judul'] ?? ''); ?>
                      </h4>
                      <p class="text-xs text-slate-300/80 line-clamp-2 mt-2 leading-relaxed">
                        <?php echo htmlspecialchars($p['deskripsi'] ?? ''); ?>
                      </p>
                    </div>

                    <div class="mt-4 pt-3 border-t border-emerald-900/70 flex items-center justify-between">
                      <div class="flex items-center space-x-2 min-w-0">
                        <span class="w-6 h-6 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-[10px] shrink-0">
                          <i class="fas fa-user-graduate"></i>
                        </span>
                        <span class="text-xs font-semibold text-slate-200 truncate">
                          <?php echo htmlspecialchars($p['santri'] ?? 'Santri Mifa'); ?>
                        </span>
                      </div>
                      <i class="fas fa-award text-amber-400 text-sm shrink-0"></i>
                    </div>
                  </div>

                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

        </div>
      </div>

    </div>
  </section>

  <!-- ================= SECTION: BERITA & AGENDA ================= -->
  <section id="berita" class="py-20 bg-[#071a15]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      
      <div class="flex flex-col md:flex-row md:items-end justify-between mb-12">
        <div>
          <span class="px-3.5 py-1 rounded-full bg-emerald-500/10 text-emerald-400 text-xs font-bold tracking-widest uppercase border border-emerald-500/20">
            WARTA TERKINI
          </span>
          <h2 class="text-3xl sm:text-4xl font-extrabold text-white mt-3">
            Berita & Agenda Pesantren
          </h2>
          <p class="text-slate-400 text-sm mt-1">Kabar kegiatan harian dan pengumuman resmi Pondok Pesantren Miftahul Arifin.</p>
        </div>
        <a href="#kontak" class="mt-4 md:mt-0 text-sm font-bold text-amber-400 hover:text-amber-300 flex items-center space-x-1">
          <span>Lihat Semua Kabar</span>
          <i class="fas fa-arrow-right text-xs"></i>
        </a>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        <?php foreach ($berita as $b): ?>
          <div class="rounded-3xl bg-[#092820] border border-emerald-700/30 overflow-hidden shadow-xl hover:border-emerald-500/50 transition duration-300 group">
            <div class="h-48 bg-gradient-to-br from-emerald-900 to-slate-900 relative p-6 flex flex-col justify-between overflow-hidden">
              <?php if (!empty($b['foto'])): ?>
                <img src="<?php echo htmlspecialchars($b['foto']); ?>" alt="<?php echo htmlspecialchars($b['judul']); ?>" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition duration-500">
                <div class="absolute inset-0 bg-gradient-to-t from-[#092820] via-slate-950/40 to-transparent"></div>
              <?php endif; ?>
              <span class="relative z-10 px-3 py-1 rounded-full bg-emerald-500/40 text-emerald-300 text-[11px] font-bold backdrop-blur-md self-start border border-emerald-400/30"><?php echo htmlspecialchars($b['badge']); ?></span>
              <div class="relative z-10 text-white font-arabic text-2xl text-right opacity-60"><?php echo htmlspecialchars($b['arabic'] ?? ''); ?></div>
            </div>
            <div class="p-6 space-y-3">
              <div class="text-xs text-amber-400 font-semibold flex items-center space-x-2">
                <i class="far fa-calendar-alt"></i>
                <span><?php echo htmlspecialchars($b['tanggal']); ?></span>
              </div>
              <h3 class="text-lg font-bold text-white group-hover:text-emerald-400 transition">
                <?php echo htmlspecialchars($b['judul']); ?>
              </h3>
              <p class="text-xs text-slate-300 leading-relaxed">
                <?php echo htmlspecialchars($b['ringkasan']); ?>
              </p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

    </div>
  </section>

  <!-- ================= SECTION: GALERI KEGIATAN & FASILITAS ================= -->
  <section id="galeri" class="py-20 bg-[#051612] border-t border-emerald-900/40 relative">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      
      <div class="text-center max-w-2xl mx-auto mb-8">
        <span class="px-3.5 py-1 rounded-full bg-emerald-500/10 text-emerald-400 text-xs font-bold tracking-widest uppercase border border-emerald-500/20">
          DOKUMENTASI PESANTREN
        </span>
        <h2 class="text-3xl sm:text-4xl font-extrabold text-white mt-3">
          Galeri Foto & Video Kegiatan
        </h2>
        <p class="text-slate-400 text-sm mt-1">Suasana asrama, kajian kitab, latihan kepramukaan, dan dokumentasi multimedia di PP Miftahul Arifin.</p>
      </div>

      <!-- Filter Tabs: Semua, Foto, Video -->
      <div class="flex items-center justify-center gap-2 mb-10 flex-wrap">
        <button type="button" onclick="filterGallery('semua', this)" class="gallery-filter-btn px-4 py-2 rounded-xl text-xs font-bold transition duration-200 bg-emerald-600 text-white shadow-md shadow-emerald-900/40 border border-emerald-500/50">
          <i class="fas fa-th-large mr-1.5"></i> Semua (<?php echo count($galeri); ?>)
        </button>
        <button type="button" onclick="filterGallery('foto', this)" class="gallery-filter-btn px-4 py-2 rounded-xl text-xs font-bold transition duration-200 bg-[#092820] text-slate-300 hover:text-white border border-emerald-800/40 hover:border-emerald-600">
          <i class="far fa-image mr-1.5 text-emerald-400"></i> Foto Dokumentasi
        </button>
        <button type="button" onclick="filterGallery('video', this)" class="gallery-filter-btn px-4 py-2 rounded-xl text-xs font-bold transition duration-200 bg-[#092820] text-slate-300 hover:text-white border border-emerald-800/40 hover:border-rose-500/50">
          <i class="fas fa-play-circle mr-1.5 text-rose-400"></i> Video (YouTube / TikTok / IG)
        </button>
      </div>

      <!-- Gallery Grid -->
      <div id="gallery-grid" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5">
        <?php foreach ($galeri as $g): ?>
          <?php 
            $isVid = ($g['tipe'] ?? '') === 'video';
            $plat = $g['platform'] ?? 'youtube';
            $thumb = !empty($g['foto']) ? $g['foto'] : ($isVid && !empty($g['video_id']) ? "https://img.youtube.com/vi/{$g['video_id']}/hqdefault.jpg" : 'images/gedung-pesantren.jpg');
            $embed = $g['embed_url'] ?? '';
            if ($isVid && empty($embed) && !empty($g['video_id'])) {
                $embed = "https://www.youtube-nocookie.com/embed/{$g['video_id']}?autoplay=1";
            }
          ?>
          <div class="gallery-item relative group rounded-2xl overflow-hidden aspect-video sm:aspect-square bg-emerald-950/70 border border-emerald-800/40 p-4 flex flex-col justify-end shadow-lg hover:border-amber-400/80 transition duration-300 cursor-pointer"
               data-tipe="<?php echo $isVid ? 'video' : 'foto'; ?>"
               data-platform="<?php echo htmlspecialchars($plat); ?>"
               data-embed="<?php echo htmlspecialchars($embed); ?>"
               data-video-url="<?php echo htmlspecialchars($g['video_url'] ?? ''); ?>"
               data-foto="<?php echo htmlspecialchars($thumb); ?>"
               data-judul="<?php echo htmlspecialchars($g['judul'] ?? ''); ?>"
               data-kategori="<?php echo htmlspecialchars($g['kategori'] ?? ''); ?>"
               onclick="openGalleryModal(this)">
            
            <!-- Thumbnail Image -->
            <img src="<?php echo htmlspecialchars($thumb); ?>" alt="<?php echo htmlspecialchars($g['judul'] ?? ''); ?>" class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition duration-500">
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/40 to-black/30 z-10"></div>
            
            <!-- Badges Top Row -->
            <div class="relative z-20 flex items-center justify-between w-full">
              <span class="px-2.5 py-1 rounded-full bg-black/60 backdrop-blur-md text-amber-300 text-[10px] font-bold uppercase tracking-wider border border-white/10">
                <?php echo htmlspecialchars($g['kategori'] ?? 'Kegiatan'); ?>
              </span>

              <?php if ($isVid): ?>
                <?php if ($plat === 'tiktok'): ?>
                  <span class="px-2.5 py-1 rounded-full bg-black/90 text-white text-[10px] font-black backdrop-blur-md flex items-center space-x-1 shadow border border-white/20">
                    <i class="fab fa-tiktok text-cyan-400"></i>
                    <span>TikTok</span>
                  </span>
                <?php elseif ($plat === 'instagram'): ?>
                  <span class="px-2.5 py-1 rounded-full bg-gradient-to-r from-purple-600 to-pink-500 text-white text-[10px] font-black backdrop-blur-md flex items-center space-x-1 shadow">
                    <i class="fab fa-instagram"></i>
                    <span>Instagram</span>
                  </span>
                <?php else: ?>
                  <span class="px-2.5 py-1 rounded-full bg-red-600/90 text-white text-[10px] font-black backdrop-blur-md flex items-center space-x-1 shadow">
                    <i class="fab fa-youtube"></i>
                    <span>YouTube</span>
                  </span>
                <?php endif; ?>
              <?php else: ?>
                <span class="px-2.5 py-1 rounded-full bg-emerald-900/80 text-emerald-300 text-[10px] font-bold backdrop-blur-md flex items-center space-x-1 border border-emerald-500/30">
                  <i class="far fa-image"></i>
                  <span>Foto</span>
                </span>
              <?php endif; ?>
            </div>

            <!-- Center Play Icon for Video -->
            <?php if ($isVid): ?>
              <div class="absolute inset-0 flex items-center justify-center z-20 pointer-events-none">
                <span class="w-12 h-12 rounded-full bg-emerald-500/90 text-slate-950 flex items-center justify-center text-base shadow-xl shadow-emerald-500/50 group-hover:scale-125 group-hover:bg-amber-400 transition duration-300">
                  <i class="fas fa-play ml-0.5"></i>
                </span>
              </div>
            <?php endif; ?>

            <!-- Card Bottom Info -->
            <div class="relative z-20">
              <h4 class="text-sm font-bold text-white mt-0.5 line-clamp-2 group-hover:text-amber-300 transition">
                <?php echo htmlspecialchars($g['judul'] ?? ''); ?>
              </h4>
              <p class="text-[11px] text-slate-300 flex items-center space-x-1 mt-1">
                <span><?php echo $isVid ? 'Klik untuk putar video' : 'Klik untuk perbesar foto'; ?></span>
                <i class="fas fa-arrow-right text-[9px] text-amber-400 group-hover:translate-x-1 transition"></i>
              </p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

    </div>
  </section>

  <!-- ================= SECTION: KONTAK & PETA LOKASI ================= -->
  <section id="kontak" class="py-20 bg-[#071914] border-t border-emerald-900/40">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
        
        <!-- Contact Info Left -->
        <div class="lg:col-span-5 space-y-6">
          <span class="px-3.5 py-1 rounded-full bg-emerald-500/10 text-emerald-400 text-xs font-bold tracking-widest uppercase border border-emerald-500/20">
            HUBUNGI KAMI
          </span>
          <h2 class="text-3xl font-black text-white">
            <?php echo htmlspecialchars($nama_pesantren); ?>
          </h2>
          <p class="text-slate-300 text-sm leading-relaxed">
            Silakan berkunjung atau menghubungi kami melalui nomor layanan resmi dan formulir pesan di bawah ini. Kami siap melayani silaturahmi, pendaftaran santri baru, dan informasi kelembagaan.
          </p>

          <div class="space-y-4 pt-2">
            <div class="flex items-start space-x-3.5 text-sm">
              <div class="w-10 h-10 rounded-xl bg-emerald-900/60 border border-emerald-700/40 flex items-center justify-center text-amber-400 flex-shrink-0">
                <i class="fas fa-map-marker-alt"></i>
              </div>
              <div>
                <span class="font-bold text-white block">Alamat Pesantren</span>
                <span class="text-slate-300 text-xs"><?php echo htmlspecialchars($identitas['alamat'] ?? ''); ?></span>
              </div>
            </div>

            <div class="flex items-start space-x-3.5 text-sm">
              <div class="w-10 h-10 rounded-xl bg-emerald-900/60 border border-emerald-700/40 flex items-center justify-center text-emerald-400 flex-shrink-0">
                <i class="fab fa-whatsapp"></i>
              </div>
              <div>
                <span class="font-bold text-white block">Layanan WhatsApp Resmi</span>
                <span class="text-slate-300 text-xs"><?php echo htmlspecialchars($identitas['whatsapp_1'] ?? ''); ?> / <?php echo htmlspecialchars($identitas['whatsapp_2'] ?? ''); ?></span>
              </div>
            </div>

            <div class="flex items-start space-x-3.5 text-sm">
              <div class="w-10 h-10 rounded-xl bg-emerald-900/60 border border-emerald-700/40 flex items-center justify-center text-cyan-400 flex-shrink-0">
                <i class="far fa-envelope"></i>
              </div>
              <div>
                <span class="font-bold text-white block">Surel / Email</span>
                <span class="text-slate-300 text-xs"><?php echo htmlspecialchars($identitas['email'] ?? ''); ?></span>
              </div>
            </div>
          </div>
        </div>

        <!-- Contact Form Right -->
        <div class="lg:col-span-7">
          <div class="p-8 rounded-3xl bg-[#092820] border border-emerald-600/30 shadow-2xl">
            <h3 class="text-xl font-bold text-white mb-6 flex items-center space-x-2">
              <i class="far fa-comment-dots text-amber-400"></i>
              <span>Kirim Pesan / Pertanyaan</span>
            </h3>

            <form method="POST" action="#kontak" class="space-y-4">
              <input type="hidden" name="send_contact" value="1">

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label class="block text-xs font-semibold text-slate-300 mb-1.5">Nama Lengkap</label>
                  <input type="text" name="nama" required placeholder="Contoh: Ahmad Fauzi" class="w-full bg-[#051913] border border-emerald-800/60 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-400">
                </div>
                <div>
                  <label class="block text-xs font-semibold text-slate-300 mb-1.5">No. WhatsApp</label>
                  <input type="tel" name="wa" required placeholder="Contoh: 08123456789" class="w-full bg-[#051913] border border-emerald-800/60 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-400">
                </div>
              </div>

              <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">Kategori Pertanyaan</label>
                <select name="kategori" class="w-full bg-[#051913] border border-emerald-800/60 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-400">
                  <option value="Penerimaan Santri Baru (PSB)">Penerimaan Santri Baru (PSB)</option>
                  <option value="Informasi Wali Santri / Sambangan">Informasi Wali Santri / Sambangan</option>
                  <option value="Konsultasi Kurikulum & Kitab">Konsultasi Kurikulum & Kitab</option>
                  <option value="Silaturahmi / Kunjungan Masyayikh">Silaturahmi / Kunjungan Masyayikh</option>
                </select>
              </div>

              <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">Isi Pesan</label>
                <textarea name="pesan" rows="4" required placeholder="Tuliskan pertanyaan atau keperluan Anda di sini..." class="w-full bg-[#051913] border border-emerald-800/60 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-400"></textarea>
              </div>

              <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-emerald-600 to-emerald-700 hover:from-emerald-500 hover:to-emerald-600 text-white font-bold text-sm shadow-lg shadow-emerald-700/30 transition">
                Kirim Pesan Sekarang
              </button>
            </form>
          </div>
        </div>

      </div>

    </div>
  </section>

  <!-- ================= FOOTER ================= -->
  <footer class="bg-[#04120e] text-slate-400 py-12 border-t border-emerald-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="grid grid-cols-1 md:grid-cols-4 gap-8 pb-8 border-b border-emerald-900/40">
        
        <!-- Col 1 -->
        <div class="space-y-3 md:col-span-2">
          <div class="flex items-center space-x-3.5">
            <img src="images/logo.png" alt="Logo PP Miftahul Arifin" class="w-12 h-12 object-contain filter drop-shadow">
            <div>
              <span class="text-base font-extrabold text-white block"><?php echo htmlspecialchars($identitas['singkatan'] ?? 'PP MIFTAHUL ARIFIN'); ?></span>
              <span class="text-xs text-emerald-400"><?php echo htmlspecialchars($identitas['lokasi_singkat'] ?? 'Patokan • Bantaran • Kab. Probolinggo'); ?></span>
            </div>
          </div>
          <p class="text-xs text-slate-400 leading-relaxed max-w-sm">
            Membentuk generasi muslim yang kokoh akidah salafussolih, berjiwa qur'ani, beradab mulia, dan siap mengabdi untuk kemaslahatan umat dan bangsa.
          </p>
          <?php if (!empty($linkTiktok) || !empty($linkIg) || !empty($linkFb) || !empty($videoYoutubeId)): ?>
          <div class="flex items-center space-x-2 pt-2">
            <?php if (!empty($linkTiktok)): ?>
            <a href="<?php echo $linkTiktok; ?>" target="_blank" class="w-8 h-8 rounded-xl bg-black text-cyan-400 border border-cyan-800/60 flex items-center justify-center text-xs hover:scale-110 transition shadow" title="TikTok Resmi">
              <i class="fab fa-tiktok"></i>
            </a>
            <?php endif; ?>
            <?php if (!empty($linkIg)): ?>
            <a href="<?php echo $linkIg; ?>" target="_blank" class="w-8 h-8 rounded-xl bg-gradient-to-tr from-yellow-500 via-pink-500 to-purple-600 text-white flex items-center justify-center text-xs hover:scale-110 transition shadow" title="Instagram Resmi">
              <i class="fab fa-instagram"></i>
            </a>
            <?php endif; ?>
            <?php if (!empty($linkFb)): ?>
            <a href="<?php echo $linkFb; ?>" target="_blank" class="w-8 h-8 rounded-xl bg-blue-600 text-white flex items-center justify-center text-xs hover:scale-110 transition shadow" title="Facebook Resmi">
              <i class="fab fa-facebook-f"></i>
            </a>
            <?php endif; ?>
            <?php if (!empty($videoYoutubeId)): ?>
            <a href="https://www.youtube.com/watch?v=<?php echo $videoYoutubeId; ?>" target="_blank" class="w-8 h-8 rounded-xl bg-red-600 text-white flex items-center justify-center text-xs hover:scale-110 transition shadow" title="YouTube Resmi">
              <i class="fab fa-youtube"></i>
            </a>
            <?php endif; ?>
          </div>
          <?php endif; ?>
        </div>

        <!-- Col 2 -->
        <div>
          <h4 class="text-sm font-bold text-white mb-3 uppercase tracking-wider">Navigasi Utama</h4>
          <ul class="space-y-2 text-xs">
            <li><a href="#beranda" class="hover:text-amber-400 transition">Beranda</a></li>
            <li><a href="#profil-visimisi" class="hover:text-amber-400 transition">Visi & Misi</a></li>
            <li><a href="#profil-struktur" class="hover:text-amber-400 transition">Struktur Lembaga</a></li>
            <li><a href="#profil-pendidikan" class="hover:text-amber-400 transition">Program Pendidikan & Ekskul</a></li>
            <li><a href="#informasi-sejarah" class="hover:text-amber-400 transition">Sejarah Pesantren</a></li>
            <li><a href="#informasi-wali" class="hover:text-amber-400 transition">Portal Wali Santri</a></li>
            <li>
              <button type="button" onclick="openPortalRoleModal()" class="text-emerald-400 hover:text-amber-400 transition flex items-center space-x-1.5 font-bold mt-2 pt-2 border-t border-emerald-900/50 text-left w-full">
                <i class="fas fa-user-shield text-[11px] text-amber-400"></i>
                <span>Fitur Admin & Pilihan Peran</span>
              </button>
            </li>
          </ul>
        </div>

        <!-- Col 3 -->
        <div>
          <h4 class="text-sm font-bold text-white mb-3 uppercase tracking-wider">Lokasi & Jam Sowan</h4>
          <p class="text-xs text-slate-400 leading-relaxed">
            <?php echo htmlspecialchars($identitas['alamat'] ?? ''); ?><br><br>
            <strong class="text-amber-400">Jam Layanan Kantor:</strong><br>
            Sabtu - Kamis: 08.00 - 16.00 WIB<br>
            (Jumat Libur Operasional Kantor)
          </p>
        </div>

      </div>

      <div class="pt-6 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-500">
        <p>&copy; <?php echo $tahun_sekarang; ?> <?php echo htmlspecialchars($nama_pesantren); ?>. All Rights Reserved.</p>
        <p class="mt-2 sm:mt-0 font-arabic text-sm text-emerald-400/70">الحمد لله رب العالمين</p>
      </div>
    </div>
  </footer>

  <!-- ================= FLOATING WHATSAPP BUTTON ================= -->
  <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $identitas['whatsapp_1'] ?? '6282141234567'); ?>?text=Assalamu'alaikum%20Admin%20Pondok%20Pesantren%20Miftahul%20Arifin%20Patokan%20Bantaran,%20saya%20ingin%20bertanya%20informasi%20pesantren..." 
     target="_blank" 
     class="wa-pulse fixed bottom-4 right-4 sm:bottom-6 sm:right-6 z-50 w-11 h-11 sm:w-14 sm:h-14 rounded-full bg-[#25D366] text-white flex items-center justify-center text-xl sm:text-2xl shadow-2xl hover:scale-110 transition duration-300"
     title="Hubungi Admin Pesantren via WhatsApp">
    <i class="fab fa-whatsapp"></i>
  </a>

  <!-- ================= MODAL: VIDEO PROFIL (TERPADU: YOUTUBE / TIKTOK / INSTAGRAM) ================= -->
  <div id="video-modal" onclick="if(event.target === this) closeVideoProfileModal()" class="fixed inset-0 z-50 bg-slate-950/85 backdrop-blur-md hidden flex items-center justify-center p-4">
    <div id="video-modal-dialog" class="bg-[#09261f] border border-emerald-500/40 rounded-3xl <?php echo ($videoProfilePlatform === 'tiktok' || $videoProfilePlatform === 'instagram') ? 'max-w-md' : 'max-w-3xl'; ?> w-full p-5 sm:p-6 shadow-2xl relative max-h-[95vh] overflow-y-auto">
      
      <!-- Modal Header -->
      <div class="flex items-center justify-between pb-3.5 border-b border-emerald-900/60 mb-4">
        <div class="flex items-center space-x-2.5">
          <span class="w-8 h-8 rounded-xl <?php echo $videoProfilePlatform === 'tiktok' ? 'bg-black text-cyan-400 border border-cyan-800/60' : ($videoProfilePlatform === 'instagram' ? 'bg-gradient-to-tr from-yellow-500 via-pink-500 to-purple-600 text-white' : 'bg-red-600/30 text-red-400'); ?> flex items-center justify-center text-sm shadow">
            <?php if ($videoProfilePlatform === 'tiktok'): ?>
              <i class="fab fa-tiktok"></i>
            <?php elseif ($videoProfilePlatform === 'instagram'): ?>
              <i class="fab fa-instagram"></i>
            <?php else: ?>
              <i class="fab fa-youtube"></i>
            <?php endif; ?>
          </span>
          <div>
            <span class="text-[10px] font-bold text-amber-400 uppercase tracking-wider block">
              Video Profil <?php echo ucfirst($videoProfilePlatform); ?>
            </span>
            <h3 class="text-sm sm:text-base font-bold text-white line-clamp-1"><?php echo htmlspecialchars($videoTitle); ?></h3>
          </div>
        </div>
        <button id="close-video-modal" onclick="closeVideoProfileModal()" class="w-8 h-8 rounded-full bg-emerald-950 hover:bg-emerald-900 text-slate-400 hover:text-white flex items-center justify-center transition">
          <i class="fas fa-times"></i>
        </button>
      </div>

      <!-- Container Video Player (Langsung Berputar di Sini) -->
      <div class="py-2">
        <div class="relative w-full rounded-2xl bg-black overflow-hidden border border-emerald-700/40 shadow-2xl flex items-center justify-center">
          <div id="video-modal-player-container" class="w-full <?php echo ($videoProfilePlatform === 'tiktok' || $videoProfilePlatform === 'instagram') ? 'h-[580px] max-h-[82vh]' : 'aspect-video'; ?> bg-black flex items-center justify-center">
            <iframe id="video-frame" class="w-full h-full border-0" 
                    src="<?php echo htmlspecialchars($videoProfileEmbed); ?>" 
                    data-src="<?php echo htmlspecialchars($videoProfileEmbed); ?>" 
                    title="<?php echo htmlspecialchars($videoTitle); ?>" 
                    frameborder="0" 
                    referrerpolicy="no-referrer-when-downgrade" 
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; fullscreen; gyroscope; picture-in-picture; web-share" 
                    allowfullscreen></iframe>
          </div>
        </div>

        <!-- Tombol Tonton Langsung / Buka di Aplikasi Resmi -->
        <div class="mt-4 pt-3 border-t border-emerald-900/60 flex items-center justify-between flex-wrap gap-2">
          <span class="text-[11px] text-slate-400">Putar di platform resmi:</span>
          <?php if ($videoProfilePlatform === 'tiktok'): ?>
            <a href="<?php echo htmlspecialchars($rawVideoProfile ?: $videoProfileEmbed); ?>" target="_blank" class="px-4 py-2 rounded-xl bg-black hover:bg-slate-900 text-white border border-cyan-500/60 font-bold text-xs flex items-center space-x-2 transition shadow hover:scale-105">
              <i class="fab fa-tiktok text-cyan-400"></i>
              <span>Tonton Langsung di TikTok</span>
              <i class="fas fa-external-link-alt text-[10px] text-cyan-400 opacity-80"></i>
            </a>
          <?php elseif ($videoProfilePlatform === 'instagram'): ?>
            <a href="<?php echo htmlspecialchars($rawVideoProfile ?: $videoProfileEmbed); ?>" target="_blank" class="px-4 py-2 rounded-xl bg-gradient-to-r from-pink-600 via-purple-600 to-amber-600 text-white font-bold text-xs flex items-center space-x-2 transition shadow hover:scale-105">
              <i class="fab fa-instagram"></i>
              <span>Tonton di Instagram Reels</span>
              <i class="fas fa-external-link-alt text-[10px] opacity-80"></i>
            </a>
          <?php else: ?>
            <a href="https://www.youtube.com/watch?v=<?php echo htmlspecialchars($videoYoutubeId); ?>" target="_blank" class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-500 text-white font-bold text-xs flex items-center space-x-2 transition shadow hover:scale-105">
              <i class="fab fa-youtube"></i>
              <span>Tonton di YouTube</span>
              <i class="fas fa-external-link-alt text-[10px] opacity-80"></i>
            </a>
          <?php endif; ?>
        </div>

        <p class="text-xs text-slate-400 text-center mt-3">
          Dokumentasi sekilas lingkungan, kegiatan belajar mengajar, dan pengasuhan santri di <?php echo htmlspecialchars($nama_pesantren); ?>.
        </p>
      </div>
    </div>
  </div>

  <!-- ================= MODAL: GALERI MEDIA (FOTO & VIDEO YOUTUBE/TIKTOK/IG) ================= -->
  <div id="gallery-media-modal" class="fixed inset-0 z-50 bg-slate-950/85 backdrop-blur-md hidden flex items-center justify-center p-4">
    <div id="gallery-modal-dialog" class="bg-[#09261f] border border-emerald-500/40 rounded-3xl max-w-3xl w-full p-5 sm:p-6 shadow-2xl relative max-h-[95vh] overflow-y-auto">
      
      <!-- Modal Header -->
      <div class="flex items-center justify-between pb-3.5 border-b border-emerald-900/60 mb-4">
        <div class="flex items-center space-x-2.5">
          <span id="gallery-modal-icon-badge" class="w-8 h-8 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-sm">
            <i class="fas fa-photo-video"></i>
          </span>
          <div>
            <span id="gallery-modal-category" class="text-[10px] font-bold text-amber-400 uppercase tracking-wider block">Kategori</span>
            <h3 id="gallery-modal-title" class="text-sm sm:text-base font-bold text-white line-clamp-1">Judul Media</h3>
          </div>
        </div>
        <button id="close-gallery-modal" onclick="closeGalleryModal()" class="w-8 h-8 rounded-full bg-emerald-950 hover:bg-emerald-900 text-slate-400 hover:text-white flex items-center justify-center transition">
          <i class="fas fa-times"></i>
        </button>
      </div>

      <!-- Container Video / Foto -->
      <div class="relative w-full rounded-2xl bg-black overflow-hidden flex items-center justify-center border border-emerald-800/40">
        <!-- Video Player Frame -->
        <div id="gallery-video-container" class="w-full aspect-video hidden">
          <iframe id="gallery-video-iframe" class="w-full h-full border-0" src="" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
        </div>
        <!-- Photo Lightbox -->
        <div id="gallery-photo-container" class="w-full max-h-[70vh] flex items-center justify-center hidden bg-black/60 p-2">
          <img id="gallery-photo-img" src="" alt="" class="max-w-full max-h-[65vh] object-contain rounded-xl">
        </div>
      </div>

      <!-- Modal Footer with Platform Action Link -->
      <div class="pt-3.5 mt-3 border-t border-emerald-900/50 flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="text-slate-400 text-[11px] flex items-center space-x-2">
          <i class="fas fa-shield-alt text-emerald-400"></i>
          <span>Dokumentasi Resmi <?php echo htmlspecialchars($nama_pesantren); ?></span>
        </div>
        <a id="gallery-open-external-btn" href="#" target="_blank" rel="noopener noreferrer" class="hidden px-4 py-1.5 rounded-xl bg-emerald-700/60 hover:bg-emerald-600 text-emerald-200 hover:text-white font-bold text-xs flex items-center space-x-1.5 transition">
          <span id="gallery-external-text">Buka di Aplikasi</span>
          <i class="fas fa-external-link-alt text-[10px]"></i>
        </a>
      </div>
    </div>
  </div>

  <!-- ================= MODAL: LIHAT FOTO PRESTASI PENUH ================= -->
  <div id="prestasi-photo-modal" onclick="if(event.target === this) closePrestasiModal()" class="fixed inset-0 z-50 bg-slate-950/90 backdrop-blur-md hidden flex items-center justify-center p-4">
    <div class="bg-[#09261f] border border-amber-500/40 rounded-3xl max-w-2xl w-full p-5 sm:p-6 shadow-2xl relative max-h-[95vh] overflow-y-auto">
      <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60 mb-4">
        <div class="flex items-center space-x-2.5">
          <span class="w-8 h-8 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center text-sm">
            <i class="fas fa-trophy"></i>
          </span>
          <div>
            <span id="modal-prestasi-tingkat" class="text-[10px] font-bold text-amber-400 uppercase tracking-wider block">Tingkat Kejuaraan</span>
            <h3 id="modal-prestasi-title" class="text-sm sm:text-base font-bold text-white line-clamp-1">Judul Prestasi</h3>
          </div>
        </div>
        <button onclick="closePrestasiModal()" class="w-8 h-8 rounded-full bg-emerald-950 hover:bg-emerald-900 text-slate-400 hover:text-white flex items-center justify-center transition">
          <i class="fas fa-times"></i>
        </button>
      </div>

      <div class="relative w-full rounded-2xl bg-black/80 overflow-hidden flex items-center justify-center border border-emerald-800/40 p-2">
        <img id="modal-prestasi-img" src="" alt="Dokumentasi Prestasi" class="max-w-full max-h-[65vh] object-contain rounded-xl shadow-2xl">
      </div>

      <div class="mt-4 pt-3 border-t border-emerald-900/60 flex items-center justify-between">
        <div class="flex items-center space-x-2">
          <i class="fas fa-user-graduate text-emerald-400 text-sm"></i>
          <span id="modal-prestasi-santri" class="text-xs text-slate-200 font-semibold">Nama Santri</span>
        </div>
        <a id="modal-prestasi-download" href="#" target="_blank" class="px-3.5 py-1.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-bold text-xs flex items-center space-x-1.5 transition">
          <i class="fas fa-external-link-alt text-[10px]"></i>
          <span>Buka Foto Penuh</span>
        </a>
      </div>
    </div>
  </div>

  <!-- ================= MODAL: PORTAL SANTRI & WALI ================= -->
  <div id="portal-modal" class="fixed inset-0 z-50 bg-slate-950/85 backdrop-blur-md hidden flex items-center justify-center p-4">
    <div class="bg-[#092920] border border-amber-400/40 rounded-3xl max-w-md w-full p-6 sm:p-7 shadow-2xl relative">
      <div class="flex items-center justify-between pb-4 border-b border-emerald-900/60">
        <div class="flex items-center space-x-3">
          <img src="images/logo.png" alt="Logo PP Miftahul Arifin" class="w-11 h-11 object-contain filter drop-shadow">
          <div>
            <h3 class="text-base font-bold text-white">Portal Santri & Wali</h3>
            <span class="text-[11px] text-emerald-400">Sistem Informasi Akademik & Syahriah</span>
          </div>
        </div>
        <button id="close-portal-modal" class="w-8 h-8 rounded-full bg-emerald-950 text-slate-400 hover:text-white flex items-center justify-center">
          <i class="fas fa-times"></i>
        </button>
      </div>

      <form id="portal-wali-login-form" method="POST" action="portal-wali.php" class="py-5 space-y-4">
        <?php if (!empty($_GET['wali_err'])): ?>
          <div class="p-3 rounded-xl bg-rose-500/20 border border-rose-500/40 text-rose-200 text-xs flex items-center space-x-2">
            <i class="fas fa-exclamation-triangle text-rose-400"></i>
            <span>NIS atau Tanggal Lahir anak tidak cocok. Pastikan format tanggal lahir benar (contoh: <code>2012-01-28</code> atau <code>28-01-2012</code>).</span>
          </div>
        <?php endif; ?>

        <div>
          <label class="block text-xs font-semibold text-slate-300 mb-1.5">Nomor Induk Santri (NIS) Anak</label>
          <div class="relative">
            <input type="text" name="nis" id="portal-nis" required value="<?php echo htmlspecialchars($_GET['nis'] ?? ''); ?>" placeholder="Contoh: 0093217282" class="w-full bg-[#051913] border border-emerald-700/50 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-amber-400 pl-10 font-mono">
            <i class="fas fa-id-badge absolute left-3.5 top-3.5 text-xs text-slate-400"></i>
          </div>
        </div>

        <div>
          <div class="flex items-center justify-between mb-1.5">
            <label class="block text-xs font-semibold text-slate-300">Tanggal Lahir Anak</label>
            <button type="button" onclick="var el=document.getElementById('portal-tgl-lahir'); el.type = (el.type==='password'?'text':'password');" class="text-[11px] text-amber-300 hover:text-amber-200 font-semibold">Lihat / Sembunyikan</button>
          </div>
          <div class="relative">
            <input type="text" name="tanggal_lahir" id="portal-tgl-lahir" required placeholder="Contoh: 07/08/2010 atau 2010-08-07" class="w-full bg-[#051913] border border-emerald-700/50 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-amber-400 pl-10 font-mono">
            <i class="fas fa-calendar-alt absolute left-3.5 top-3.5 text-xs text-slate-400"></i>
          </div>
        </div>

        <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-amber-500 to-amber-400 hover:from-amber-400 hover:to-yellow-300 text-slate-950 font-black text-sm shadow-lg shadow-amber-500/20 transition flex items-center justify-center space-x-2">
          <i class="fas fa-sign-in-alt"></i>
          <span>Masuk Portal Wali</span>
        </button>
      </form>

      <div class="pt-3 border-t border-emerald-900/60 text-center">
        <p class="text-xs text-slate-400">
          Masuk untuk melihat <strong>Profil Anak</strong>, <strong>Tagihan SPP/Ekstra</strong>, dan <strong>Rekap Absensi Pribadi</strong>.
        </p>
      </div>
    </div>
  </div>
  <?php if (!empty($_GET['wali_err']) || !empty($_GET['open_portal'])): ?>
    <script>
      document.addEventListener('DOMContentLoaded', function() {
        var pm = document.getElementById('portal-modal');
        if (pm) pm.classList.remove('hidden');
      });
    </script>
  <?php endif; ?>

  <!-- ================= MODAL: PENCARIAN CEPAT (SEARCH) ================= -->
  <div id="search-modal" class="fixed inset-0 z-50 bg-slate-950/85 backdrop-blur-md hidden flex items-start justify-center pt-20 px-4">
    <div class="bg-[#092920] border border-emerald-500/40 rounded-3xl max-w-xl w-full p-5 shadow-2xl relative">
      <div class="flex items-center space-x-3 pb-3 border-b border-emerald-900/60">
        <i class="fas fa-search text-emerald-400"></i>
        <input id="search-input" type="text" placeholder="Cari informasi: visi, sejarah, santri, wali, jadwal..." class="w-full bg-transparent text-white text-base focus:outline-none placeholder-slate-400">
        <button id="close-search" class="w-8 h-8 rounded-full bg-emerald-950 text-slate-400 hover:text-white flex items-center justify-center">
          <i class="fas fa-times"></i>
        </button>
      </div>

      <div id="search-results" class="max-h-80 overflow-y-auto mt-3 space-y-1">
        <div class="p-6 text-center text-slate-400 text-sm">
          Ketik kata kunci untuk mencari informasi di website resmi.
        </div>
      </div>
    </div>
  </div>

  <!-- ================= MODAL: FITUR ADMIN / PILIHAN PERAN ================= -->
  <div id="modal-portal-role" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-md hidden flex items-center justify-center p-4">
    <div class="bg-[#07241b] border border-emerald-500/40 rounded-3xl max-w-2xl w-full p-6 sm:p-8 shadow-2xl relative max-h-[92vh] overflow-y-auto">
      
      <!-- Close button -->
      <button onclick="closePortalRoleModal()" class="absolute top-5 right-5 w-8 h-8 rounded-full bg-emerald-950/80 border border-emerald-700/40 text-slate-400 hover:text-white flex items-center justify-center transition">
        <i class="fas fa-times text-sm"></i>
      </button>

      <!-- Modal Header -->
      <div class="text-center mb-6">
        <div class="w-14 h-14 rounded-2xl bg-amber-400/10 border border-amber-400/30 text-amber-400 flex items-center justify-center text-2xl mx-auto mb-3">
          <i class="fas fa-user-shield"></i>
        </div>
        <h3 class="text-xl sm:text-2xl font-black text-white">Fitur Admin & Portal Pengelola</h3>
        <p class="text-xs text-emerald-300 mt-1 max-w-md mx-auto">
          Silakan pilih peran Anda untuk masuk ke sistem WEB MIFA Pondok Pesantren Miftahul Arifin:
        </p>
      </div>

      <!-- 4 Role Choices Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 mb-6">
        
        <!-- Pilihan 1: Administrator Utama -->
        <a href="admin/login.php?role=admin" class="group p-4 rounded-2xl bg-[#041a13] hover:bg-[#062e22] border border-amber-500/30 hover:border-amber-400 transition-all duration-200 flex items-start space-x-3.5 hover:shadow-lg hover:shadow-amber-500/10">
          <div class="w-12 h-12 rounded-xl bg-amber-400 text-slate-950 flex items-center justify-center text-xl flex-shrink-0 font-bold group-hover:scale-105 transition">
            <i class="fas fa-user-shield"></i>
          </div>
          <div class="flex-1 min-w-0">
            <div class="flex items-center justify-between">
              <h4 class="font-extrabold text-white text-sm group-hover:text-amber-300 transition">Administrator Utama</h4>
              <span class="text-[9px] font-bold px-2 py-0.5 rounded bg-amber-400/20 text-amber-300 border border-amber-400/30">Full Akses</span>
            </div>
            <p class="text-xs text-slate-300 mt-1 leading-relaxed">
              Pengelolaan menyeluruh data santri, asrama, dewan guru, akademik, serta pengaturan website.
            </p>
            <span class="inline-flex items-center space-x-1 text-xs font-bold text-amber-400 mt-2 group-hover:translate-x-1 transition-transform">
              <span>Masuk Sebagai Admin</span>
              <i class="fas fa-arrow-right text-[10px]"></i>
            </span>
          </div>
        </a>

        <!-- Pilihan 2: Dewan Guru -->
        <a href="admin/login.php?role=guru" class="group p-4 rounded-2xl bg-[#041a13] hover:bg-[#062e22] border border-teal-500/30 hover:border-teal-400 transition-all duration-200 flex items-start space-x-3.5 hover:shadow-lg hover:shadow-teal-500/10">
          <div class="w-12 h-12 rounded-xl bg-teal-500 text-white flex items-center justify-center text-xl flex-shrink-0 font-bold group-hover:scale-105 transition">
            <i class="fas fa-chalkboard-teacher"></i>
          </div>
          <div class="flex-1 min-w-0">
            <div class="flex items-center justify-between">
              <h4 class="font-extrabold text-white text-sm group-hover:text-teal-300 transition">Dewan Guru / Asatidz</h4>
              <span class="text-[9px] font-bold px-2 py-0.5 rounded bg-teal-500/20 text-teal-300 border border-teal-500/30">Akademik</span>
            </div>
            <p class="text-xs text-slate-300 mt-1 leading-relaxed">
              Akses informasi santri, rekapitulasi data guru, serta struktur jenjang kurikulum Madin, SMP & SMA.
            </p>
            <span class="inline-flex items-center space-x-1 text-xs font-bold text-teal-400 mt-2 group-hover:translate-x-1 transition-transform">
              <span>Masuk Sebagai Guru</span>
              <i class="fas fa-arrow-right text-[10px]"></i>
            </span>
          </div>
        </a>

        <!-- Pilihan 3: Guru Piket -->
        <a href="admin/login.php?role=guru_piket" class="group p-4 rounded-2xl bg-[#041a13] hover:bg-[#062e22] border border-cyan-500/30 hover:border-cyan-400 transition-all duration-200 flex items-start space-x-3.5 hover:shadow-lg hover:shadow-cyan-500/10">
          <div class="w-12 h-12 rounded-xl bg-cyan-500 text-white flex items-center justify-center text-xl flex-shrink-0 font-bold group-hover:scale-105 transition">
            <i class="fas fa-clipboard-check"></i>
          </div>
          <div class="flex-1 min-w-0">
            <div class="flex items-center justify-between">
              <h4 class="font-extrabold text-white text-sm group-hover:text-cyan-300 transition">Petugas Guru Piket</h4>
              <span class="text-[9px] font-bold px-2 py-0.5 rounded bg-cyan-500/20 text-cyan-300 border border-cyan-500/30">Keasramaan</span>
            </div>
            <p class="text-xs text-slate-300 mt-1 leading-relaxed">
              Pengawasan santri mukim di asrama, pemantauan santri laju (tidak mondok), & kapasitas kamar.
            </p>
            <span class="inline-flex items-center space-x-1 text-xs font-bold text-cyan-400 mt-2 group-hover:translate-x-1 transition-transform">
              <span>Masuk Sebagai Guru Piket</span>
              <i class="fas fa-arrow-right text-[10px]"></i>
            </span>
          </div>
        </a>

        <!-- Pilihan 4: Yayasan -->
        <a href="admin/login.php?role=yayasan" class="group p-4 rounded-2xl bg-[#041a13] hover:bg-[#062e22] border border-indigo-500/30 hover:border-indigo-400 transition-all duration-200 flex items-start space-x-3.5 hover:shadow-lg hover:shadow-indigo-500/10">
          <div class="w-12 h-12 rounded-xl bg-indigo-500 text-white flex items-center justify-center text-xl flex-shrink-0 font-bold group-hover:scale-105 transition">
            <i class="fas fa-landmark"></i>
          </div>
          <div class="flex-1 min-w-0">
            <div class="flex items-center justify-between">
              <h4 class="font-extrabold text-white text-sm group-hover:text-indigo-300 transition">Pimpinan & Yayasan</h4>
              <span class="text-[9px] font-bold px-2 py-0.5 rounded bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">Monitoring</span>
            </div>
            <p class="text-xs text-slate-300 mt-1 leading-relaxed">
              Monitoring data keseluruhan santri, dewan guru, alumni, serta publikasi berita & profil pondok.
            </p>
            <span class="inline-flex items-center space-x-1 text-xs font-bold text-indigo-400 mt-2 group-hover:translate-x-1 transition-transform">
              <span>Masuk Sebagai Yayasan</span>
              <i class="fas fa-arrow-right text-[10px]"></i>
            </span>
          </div>
        </a>

      </div>

      <div class="p-3.5 rounded-2xl bg-emerald-950/70 border border-emerald-900/60 text-center text-xs text-slate-300">
        <i class="fas fa-info-circle text-amber-400 mr-1.5"></i>
        <span>Setiap peran memiliki kredensial dan tampilan modul sesuai wewenang tugas di pesantren.</span>
      </div>

    </div>
  </div>

  <!-- ================= MOBILE DRAWER MENU ================= -->
  <div id="mobile-backdrop" class="fixed inset-0 bg-black/70 z-50 hidden backdrop-blur-sm"></div>
  <div id="mobile-drawer" class="fixed top-0 right-0 bottom-0 w-72 sm:w-80 max-w-[85vw] bg-[#071d17] z-50 border-l border-emerald-800/40 p-5 sm:p-6 transform translate-x-full transition-transform duration-300 ease-in-out flex flex-col justify-between overflow-y-auto">
    <div>
      <div class="flex items-center justify-between pb-4 border-b border-emerald-900/60">
        <div class="flex items-center space-x-3">
          <img src="<?php echo $logoUrl; ?>" alt="Logo PP Miftahul Arifin" class="w-10 h-10 object-contain filter drop-shadow">
          <div>
            <span class="font-bold text-white text-base block"><?php echo htmlspecialchars($identitas['singkatan'] ?? 'Miftahul Arifin'); ?></span>
            <span class="text-[10px] text-emerald-400 block -mt-0.5"><?php echo htmlspecialchars($identitas['lokasi_singkat'] ?? 'Patokan • Bantaran'); ?></span>
          </div>
        </div>
        <button id="close-mobile-menu" class="w-8 h-8 rounded-full bg-emerald-950 text-slate-300 flex items-center justify-center shrink-0">
          <i class="fas fa-times"></i>
        </button>
      </div>

      <!-- Tombol Aksi Cepat di HP (PSB & Portal) -->
      <div class="grid grid-cols-2 gap-2 pt-4">
        <a href="psb-online.php" class="flex items-center justify-center space-x-1.5 px-3 py-2.5 rounded-xl bg-[#064e3b] hover:bg-[#047857] text-emerald-100 border border-emerald-500/40 font-bold text-xs shadow">
          <i class="fas fa-graduation-cap text-amber-400"></i>
          <span>PSB Online</span>
        </a>
        <button type="button" onclick="closeMobileDrawer(); openPortalRoleModal();" class="flex items-center justify-center space-x-1.5 px-3 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-yellow-400 text-slate-950 font-black text-xs shadow">
          <i class="fas fa-user-lock"></i>
          <span>Login / Portal</span>
        </button>
      </div>

      <nav class="py-4 space-y-1.5 text-sm font-semibold">
        <a href="#beranda" class="mobile-nav-link flex items-center space-x-3 p-3 rounded-xl bg-emerald-800/50 text-white">
          <i class="fas fa-home text-amber-400 w-5"></i>
          <span>Beranda</span>
        </a>
        <a href="#profil-visimisi" class="mobile-nav-link flex items-center space-x-3 p-3 rounded-xl text-slate-300 hover:bg-emerald-900/40 hover:text-white">
          <i class="fas fa-bullseye text-emerald-400 w-5"></i>
          <span>Visi & Misi</span>
        </a>
        <a href="#profil-struktur" class="mobile-nav-link flex items-center space-x-3 p-3 rounded-xl text-slate-300 hover:bg-emerald-900/40 hover:text-white">
          <i class="fas fa-sitemap text-emerald-400 w-5"></i>
          <span>Struktur Lembaga</span>
        </a>
        <a href="#profil-pendidikan" class="mobile-nav-link flex items-center space-x-3 p-3 rounded-xl text-slate-300 hover:bg-emerald-900/40 hover:text-white">
          <i class="fas fa-graduation-cap text-amber-400 w-5"></i>
          <span>Program Pendidikan</span>
        </a>
        <a href="#informasi-sejarah" class="mobile-nav-link flex items-center space-x-3 p-3 rounded-xl text-slate-300 hover:bg-emerald-900/40 hover:text-white">
          <i class="fas fa-history text-amber-400 w-5"></i>
          <span>Sejarah Pesantren</span>
        </a>
        <a href="#informasi-santri" class="mobile-nav-link flex items-center space-x-3 p-3 rounded-xl text-slate-300 hover:bg-emerald-900/40 hover:text-white">
          <i class="fas fa-user-graduate text-emerald-400 w-5"></i>
          <span>Santri & Keseharian</span>
        </a>
        <a href="#informasi-pengurus" class="mobile-nav-link flex items-center space-x-3 p-3 rounded-xl text-slate-300 hover:bg-emerald-900/40 hover:text-white">
          <i class="fas fa-users-cog text-cyan-400 w-5"></i>
          <span>Struktur Pengurus</span>
        </a>
        <a href="#informasi-pendidikan" class="mobile-nav-link flex items-center space-x-3 p-3 rounded-xl text-slate-300 hover:bg-emerald-900/40 hover:text-white">
          <i class="fas fa-book-open text-yellow-400 w-5"></i>
          <span>Sistem Pendidikan</span>
        </a>
        <a href="#informasi-keorganisasian" class="mobile-nav-link flex items-center space-x-3 p-3 rounded-xl text-slate-300 hover:bg-emerald-900/40 hover:text-white">
          <i class="fas fa-network-wired text-purple-400 w-5"></i>
          <span>Keorganisasian Santri</span>
        </a>
        <a href="#informasi-prestasi" class="mobile-nav-link flex items-center space-x-3 p-3 rounded-xl text-amber-300 hover:bg-emerald-900/40">
          <i class="fas fa-trophy text-amber-400 w-5"></i>
          <span>Prestasi Santri & Siswa</span>
        </a>
        <a href="#informasi-wali" class="mobile-nav-link flex items-center space-x-3 p-3 rounded-xl text-amber-300 hover:bg-emerald-900/40">
          <i class="fas fa-hands-helping text-amber-400 w-5"></i>
          <span>Orang Tua / Wali Santri</span>
        </a>
        <a href="#berita" class="mobile-nav-link flex items-center space-x-3 p-3 rounded-xl text-slate-300 hover:bg-emerald-900/40 hover:text-white">
          <i class="far fa-newspaper text-emerald-400 w-5"></i>
          <span>Berita & Agenda</span>
        </a>
        <a href="#kontak" class="mobile-nav-link flex items-center space-x-3 p-3 rounded-xl text-slate-300 hover:bg-emerald-900/40 hover:text-white">
          <i class="far fa-envelope text-emerald-400 w-5"></i>
          <span>Kontak & Lokasi</span>
        </a>
        <a href="psb-online.php" class="mobile-nav-link flex items-center space-x-3 p-3 rounded-xl text-emerald-300 hover:bg-emerald-900/40 font-bold border-t border-emerald-900/50 mt-3 pt-3">
          <i class="fas fa-graduation-cap text-amber-400 w-5 text-center"></i>
          <span>PSB Online (Pendaftaran Baru)</span>
        </a>
        <button type="button" onclick="closeMobileDrawer(); openPortalRoleModal();" class="w-full text-left mobile-nav-link flex items-center justify-between p-3 rounded-xl text-amber-400 hover:bg-emerald-900/40 font-bold">
          <div class="flex items-center space-x-3">
            <i class="fas fa-user-lock text-amber-400 w-5 text-center"></i>
            <span>Login / Portal Sistem</span>
          </div>
          <span class="text-[9px] px-2 py-0.5 rounded-full bg-amber-400/20 text-amber-300 border border-amber-400/30">Pilih Peran</span>
        </button>
      </nav>
    </div>

    <div>
      <button class="open-portal-btn w-full py-3 rounded-xl bg-amber-400 text-slate-950 font-bold text-xs shadow-md">
        Portal Santri & Wali &rarr;
      </button>
    </div>
  </div>

  <!-- Scripts -->
  <script>
    function openPortalRoleModal() {
      const modal = document.getElementById('modal-portal-role');
      if (modal) modal.classList.remove('hidden');
    }

        // Gallery Filter and Modal Interactions
    function openGalleryModal(el) {
      const tipe = el.getAttribute('data-tipe');
      const platform = el.getAttribute('data-platform') || 'youtube';
      const embed = el.getAttribute('data-embed') || '';
      const videoUrl = el.getAttribute('data-video-url') || '';
      const foto = el.getAttribute('data-foto') || '';
      const judul = el.getAttribute('data-judul') || 'Dokumentasi Pesantren';
      const kategori = el.getAttribute('data-kategori') || 'Kegiatan';

      const modal = document.getElementById('gallery-media-modal');
      const modalDialog = document.getElementById('gallery-modal-dialog');
      const titleEl = document.getElementById('gallery-modal-title');
      const catEl = document.getElementById('gallery-modal-category');
      const iconBadge = document.getElementById('gallery-modal-icon-badge');
      const videoContainer = document.getElementById('gallery-video-container');
      const videoIframe = document.getElementById('gallery-video-iframe');
      const photoContainer = document.getElementById('gallery-photo-container');
      const photoImg = document.getElementById('gallery-photo-img');
      const externalBtn = document.getElementById('gallery-open-external-btn');
      const externalText = document.getElementById('gallery-external-text');

      if (!modal) return;

      titleEl.textContent = judul;
      catEl.textContent = kategori;

      if (tipe === 'video') {
        photoContainer.classList.add('hidden');
        photoImg.src = '';

        if (platform === 'tiktok' || platform === 'instagram') {
          modalDialog.classList.remove('max-w-3xl');
          modalDialog.classList.add('max-w-md');
          videoContainer.className = 'w-full h-[540px]';
        } else {
          modalDialog.classList.remove('max-w-md');
          modalDialog.classList.add('max-w-3xl');
          videoContainer.className = 'w-full aspect-video';
        }

        videoIframe.src = embed || videoUrl;
        videoContainer.classList.remove('hidden');

        if (platform === 'tiktok') {
          iconBadge.className = 'w-8 h-8 rounded-xl bg-black text-cyan-400 flex items-center justify-center text-sm shadow';
          iconBadge.innerHTML = '<i class="fab fa-tiktok"></i>';
          if (externalBtn) {
            externalBtn.href = videoUrl || 'https://www.tiktok.com';
            externalText.textContent = 'Buka di TikTok';
            externalBtn.classList.remove('hidden');
          }
        } else if (platform === 'instagram') {
          iconBadge.className = 'w-8 h-8 rounded-xl bg-gradient-to-tr from-yellow-500 via-pink-500 to-purple-600 text-white flex items-center justify-center text-sm shadow';
          iconBadge.innerHTML = '<i class="fab fa-instagram"></i>';
          if (externalBtn) {
            externalBtn.href = videoUrl || 'https://www.instagram.com';
            externalText.textContent = 'Buka di Instagram';
            externalBtn.classList.remove('hidden');
          }
        } else {
          iconBadge.className = 'w-8 h-8 rounded-xl bg-red-600/30 text-red-400 flex items-center justify-center text-sm';
          iconBadge.innerHTML = '<i class="fab fa-youtube"></i>';
          if (externalBtn) {
            externalBtn.href = videoUrl || embed;
            externalText.textContent = 'Buka di YouTube';
            externalBtn.classList.remove('hidden');
          }
        }
      } else {
        modalDialog.classList.remove('max-w-md');
        modalDialog.classList.add('max-w-3xl');
        videoContainer.classList.add('hidden');
        videoIframe.src = '';
        
        photoImg.src = foto;
        photoContainer.classList.remove('hidden');
        iconBadge.className = 'w-8 h-8 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-sm';
        iconBadge.innerHTML = '<i class="far fa-image"></i>';

        if (externalBtn) {
          externalBtn.href = foto;
          externalText.textContent = 'Lihat Foto Penuh';
          externalBtn.classList.remove('hidden');
        }
      }

      modal.classList.remove('hidden');
    }

    function closeGalleryModal() {
      const modal = document.getElementById('gallery-media-modal');
      const videoIframe = document.getElementById('gallery-video-iframe');
      if (modal) {
        modal.classList.add('hidden');
        if (videoIframe) {
          videoIframe.src = '';
        }
      }
    }

    function filterGallery(type, btn) {
      const buttons = document.querySelectorAll('.gallery-filter-btn');
      buttons.forEach(b => {
        b.className = 'gallery-filter-btn px-4 py-2 rounded-xl text-xs font-bold transition duration-200 bg-[#092820] text-slate-300 hover:text-white border border-emerald-800/40';
      });
      if (btn) {
        btn.className = 'gallery-filter-btn px-4 py-2 rounded-xl text-xs font-bold transition duration-200 bg-emerald-600 text-white shadow-md shadow-emerald-900/40 border border-emerald-500/50';
      }

      const items = document.querySelectorAll('.gallery-item');
      items.forEach(item => {
        const itemType = item.getAttribute('data-tipe');
        if (type === 'semua' || itemType === type) {
          item.style.display = '';
        } else {
          item.style.display = 'none';
        }
      });
    }

    // Close gallery modal on backdrop click
    document.addEventListener('DOMContentLoaded', function() {
      const gModal = document.getElementById('gallery-media-modal');
      if (gModal) {
        gModal.addEventListener('click', function(e) {
          if (e.target === gModal) {
            closeGalleryModal();
          }
        });
      }
      document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
          closeGalleryModal();
        }
      });
    });

    function openVideoProfileModal() {
      const modal = document.getElementById('video-modal');
      const videoFrame = document.getElementById('video-frame');
      if (modal) {
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        if (videoFrame) {
          const targetSrc = videoFrame.getAttribute('data-src');
          if (targetSrc && (!videoFrame.src || videoFrame.src === 'about:blank' || videoFrame.src.indexOf('about:blank') !== -1)) {
            videoFrame.src = targetSrc;
          }
        }
      }
    }

    function closeVideoProfileModal() {
      const modal = document.getElementById('video-modal');
      const videoFrame = document.getElementById('video-frame');
      if (modal) {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        if (videoFrame) {
          videoFrame.src = 'about:blank';
        }
      }
    }

    function closePortalRoleModal() {
      const modal = document.getElementById('modal-portal-role');
      if (modal) modal.classList.add('hidden');
    }

    function openPrestasiModal(imgSrc, title, santri, tingkat) {
      const modal = document.getElementById('prestasi-photo-modal');
      const img = document.getElementById('modal-prestasi-img');
      const titleEl = document.getElementById('modal-prestasi-title');
      const santriEl = document.getElementById('modal-prestasi-santri');
      const tingkatEl = document.getElementById('modal-prestasi-tingkat');
      const downloadLink = document.getElementById('modal-prestasi-download');

      if (modal) {
        if (img) img.src = imgSrc;
        if (titleEl) titleEl.textContent = title;
        if (santriEl) santriEl.textContent = santri;
        if (tingkatEl) tingkatEl.textContent = tingkat;
        if (downloadLink) downloadLink.href = imgSrc;
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
      }
    }

    function closePrestasiModal() {
      const modal = document.getElementById('prestasi-photo-modal');
      if (modal) {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
      }
    }

    function filterPrestasi(kategori, btn) {
      const cards = document.querySelectorAll('.prestasi-card');
      const buttons = document.querySelectorAll('.prestasi-filter-btn');

      buttons.forEach(b => {
        b.className = 'prestasi-filter-btn px-3 py-1.5 rounded-xl bg-emerald-950/80 hover:bg-emerald-900 text-slate-300 font-medium text-xs border border-emerald-800/60 transition cursor-pointer';
      });
      if (btn) {
        btn.className = 'prestasi-filter-btn px-3 py-1.5 rounded-xl bg-amber-400 text-slate-950 font-bold text-xs shadow transition cursor-pointer';
      }

      const kat = (kategori || '').toLowerCase();
      cards.forEach(card => {
        const cardKat = (card.getAttribute('data-kategori') || '').toLowerCase();
        if (kat === 'all' || cardKat.indexOf(kat) !== -1 || kat.indexOf(cardKat) !== -1) {
          card.classList.remove('hidden');
        } else {
          card.classList.add('hidden');
        }
      });
    }

    window.ALL_SANTRI = <?php echo json_encode(array_map(function($s) {
      return [
        'nis' => $s['nis'],
        'nama' => $s['nama'],
        'gender' => $s['gender'],
        'formal' => $s['sekolah_formal'],
        'madin' => $s['kelas_madin'],
        'asrama' => $s['asrama'],
        'wali' => $s['wali'],
        'status' => $s['status']
      ];
    }, get_all_santri()), JSON_UNESCAPED_UNICODE); ?>;
  </script>
  <script src="js/prayer-times.js?v=<?= time() ?>"></script>
  <script src="js/app.js?v=<?= time() ?>"></script>
</body>
</html>
