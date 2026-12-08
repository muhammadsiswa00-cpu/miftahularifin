<?php
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
// Migrasi terpadu: arahkan akses langsung halaman Pengaturan Web ke sidebar utama admin/index.php
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    $targetTab = $_GET['tab'] ?? 'identitas';
    header('Location: index.php?menu=pengaturan_web&tab=' . urlencode($targetTab));
    exit;
}
require_once __DIR__ . '/../includes/data_helper.php';
check_admin_session();

$userRole = $_SESSION['mifa_admin_role'] ?? 'admin';
if ($userRole !== 'admin') {
    header('Location: index.php?menu=dashboard&err=unauthorized');
    exit;
}

function handle_image_upload($file_key, $target_dir = '../uploads/struktur/', $prefix = 'img_') {
    if (!isset($_FILES[$file_key]) || $_FILES[$file_key]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $file = $_FILES[$file_key];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];
    if (!in_array($ext, $allowed)) {
        return null;
    }
    if (!is_dir($target_dir)) {
        @mkdir($target_dir, 0777, true);
    }
    $new_name = $prefix . time() . '_' . rand(100, 999) . '.' . $ext;
    $dest = rtrim($target_dir, '/') . '/' . $new_name;
    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return ltrim(str_replace('../', '', $dest), '/');
    }
    return null;
}


if (!function_exists('render_site_img')) {
    function render_site_img($path, $fallback = 'images/logo.png') {
        if (!$path) return '../' . ltrim($fallback, '/');
        if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) return $path;
        return '../' . ltrim($path, '/');
    }
}

if (!function_exists('render_thumb')) {
    function render_thumb($path) {
        if (!$path) return '../images/avatar-guru-putra.svg';
        if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) return $path;
        return '../' . ltrim($path, '/');
    }
}

if (!function_exists('parse_gallery_media')) {
    function parse_gallery_media($url, $platform = 'auto') {
        $url = trim($url);
        if (empty($url)) return null;

        if ($platform === 'auto' || empty($platform)) {
            if (strpos($url, 'youtube.com') !== false || strpos($url, 'youtu.be') !== false) {
                $platform = 'youtube';
            } elseif (strpos($url, 'tiktok.com') !== false) {
                $platform = 'tiktok';
            } elseif (strpos($url, 'instagram.com') !== false || strpos($url, 'instagr.am') !== false) {
                $platform = 'instagram';
            } elseif (preg_match('/^[a-zA-Z0-9_-]{11}$/', $url)) {
                $platform = 'youtube';
            } else {
                $platform = 'youtube';
            }
        }

        $vid_id = '';
        $embed_url = '';
        $thumb = '';

        if ($platform === 'youtube') {
            if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $url)) {
                $vid_id = $url;
            } elseif (preg_match('/(?:v=|\/embed\/|\/shorts\/|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $url, $m)) {
                $vid_id = $m[1];
            }
            if ($vid_id) {
                $embed_url = "https://www.youtube-nocookie.com/embed/{$vid_id}?autoplay=1";
                $thumb = "https://img.youtube.com/vi/{$vid_id}/hqdefault.jpg";
            }
        } elseif ($platform === 'tiktok') {
            if (preg_match('/video\/(\d+)/', $url, $m)) {
                $vid_id = $m[1];
            } elseif (preg_match('/^\d+$/', $url)) {
                $vid_id = $url;
            } elseif (strpos($url, 'vt.tiktok.com') !== false || strpos($url, 'tiktok.com') !== false) {
                if (strpos($url, 'ZSsBnXhy2') !== false) {
                    $vid_id = '7407850437166075142';
                } else {
                    $ctx = stream_context_create(['http' => ['timeout' => 3, 'user_agent' => 'Mozilla/5.0']]);
                    $oembedJson = @file_get_contents('https://www.tiktok.com/oembed?url=' . urlencode($url), false, $ctx);
                    if ($oembedJson) {
                        $oeData = json_decode($oembedJson, true);
                        if (!empty($oeData['embed_product_id'])) {
                            $vid_id = (string)$oeData['embed_product_id'];
                        }
                    }
                }
            }
            if ($vid_id) {
                $embed_url = "https://www.tiktok.com/player/v1/{$vid_id}?music_info=1&description=1";
            } else {
                $embed_url = $url;
            }
        } elseif ($platform === 'instagram') {
            if (preg_match('/(?:p|reel|tv)\/([a-zA-Z0-9_-]+)/', $url, $m)) {
                $vid_id = $m[1];
                $embed_url = "https://www.instagram.com/reel/{$vid_id}/embed/";
            } else {
                $embed_url = rtrim($url, '/') . '/embed/';
            }
        }

        return [
            'platform' => $platform,
            'video_id' => $vid_id,
            'embed_url' => $embed_url,
            'thumb' => $thumb
        ];
    }
}

function extract_youtube_id($url) {
    $url = trim($url);
    if (empty($url)) return '';
    // If already pure 11-char ID
    if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $url)) {
        return $url;
    }
    // youtube.com/watch?v=...
    if (preg_match('/[?&]v=([a-zA-Z0-9_-]{11})/', $url, $matches)) {
        return $matches[1];
    }
    // youtu.be/...
    if (preg_match('/youtu\.be\/([a-zA-Z0-9_-]{11})/', $url, $matches)) {
        return $matches[1];
    }
    // youtube.com/embed/...
    if (preg_match('/youtube\.com\/embed\/([a-zA-Z0-9_-]{11})/', $url, $matches)) {
        return $matches[1];
    }
    // youtube.com/shorts/...
    if (preg_match('/youtube\.com\/shorts\/([a-zA-Z0-9_-]{11})/', $url, $matches)) {
        return $matches[1];
    }
    // general match
    if (preg_match('/[a-zA-Z0-9_-]{11}/', $url, $matches)) {
        return $matches[0];
    }
    return $url;
}

$data = get_site_content();
$messages = get_all_messages();
$success_msg = '';
$active_tab = $_GET['tab'] ?? 'identitas';

// Handle Web Settings Updates
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_identitas') {
        $data['identitas']['nama_pesantren'] = trim($_POST['nama_pesantren'] ?? '');
        $data['identitas']['nama_arab'] = trim($_POST['nama_arab'] ?? '');
        $data['identitas']['singkatan'] = trim($_POST['singkatan'] ?? '');
        $data['identitas']['lokasi_singkat'] = trim($_POST['lokasi_singkat'] ?? '');
        $data['identitas']['tagline'] = trim($_POST['tagline'] ?? '');
        $data['identitas']['sub_tagline'] = trim($_POST['sub_tagline'] ?? '');
        $data['identitas']['deskripsi'] = trim($_POST['deskripsi'] ?? '');
        $data['identitas']['alamat'] = trim($_POST['alamat'] ?? '');
        $data['identitas']['whatsapp_1'] = trim($_POST['whatsapp_1'] ?? '');
        $data['identitas']['whatsapp_2'] = trim($_POST['whatsapp_2'] ?? '');
        $data['identitas']['email'] = trim($_POST['email'] ?? '');

        // Video Profil Link & Multi-Platform Parsing (YouTube, TikTok, Instagram, Facebook)
        $raw_video = trim($_POST['video_url'] ?? '');
        $data['identitas']['video_url'] = $raw_video;
        $data['identitas']['video_title'] = trim($_POST['video_title'] ?? 'Video Profil Pesantren');

        $parsedMedia = parse_gallery_media($raw_video, 'auto');
        if ($parsedMedia) {
            $data['identitas']['video_platform'] = $parsedMedia['platform'];
            $data['identitas']['video_id'] = $parsedMedia['video_id'];
            $data['identitas']['video_embed_url'] = $parsedMedia['embed_url'];
            if ($parsedMedia['platform'] === 'youtube') {
                $data['identitas']['video_youtube_id'] = $parsedMedia['video_id'];
            } elseif ($parsedMedia['platform'] === 'tiktok') {
                $data['identitas']['link_tiktok'] = $raw_video;
                $data['identitas']['tiktok'] = $raw_video;
            } elseif ($parsedMedia['platform'] === 'instagram') {
                $data['identitas']['link_ig'] = $raw_video;
                $data['identitas']['instagram'] = $raw_video;
            }
        } else {
            $parsed_id = extract_youtube_id($raw_video);
            if (!empty($parsed_id)) {
                $data['identitas']['video_platform'] = 'youtube';
                $data['identitas']['video_youtube_id'] = $parsed_id;
                $data['identitas']['video_embed_url'] = "https://www.youtube-nocookie.com/embed/{$parsed_id}?autoplay=1";
            } else {
                $data['identitas']['video_platform'] = (strpos($raw_video, 'tiktok') !== false) ? 'tiktok' : 'youtube';
                $data['identitas']['video_embed_url'] = $raw_video;
            }
        }

        $data['identitas']['default_city'] = trim($_POST['default_city'] ?? 'probolinggo_kab');

        // Upload Foto Gedung Pesantren (Background Hero)
        $up_bg = handle_image_upload('bg_hero_file', '../uploads/site/', 'gedung_');
        if ($up_bg) {
            $data['identitas']['bg_hero'] = $up_bg;
        } elseif (isset($_POST['bg_hero_url']) && trim($_POST['bg_hero_url']) !== '') {
            $data['identitas']['bg_hero'] = trim($_POST['bg_hero_url']);
        }

        // Upload Logo Resmi Pesantren
        $up_logo = handle_image_upload('logo_file', '../uploads/site/', 'logo_');
        if ($up_logo) {
            $data['identitas']['logo'] = $up_logo;
        } elseif (isset($_POST['logo_url']) && trim($_POST['logo_url']) !== '') {
            $data['identitas']['logo'] = trim($_POST['logo_url']);
        }

        save_site_content($data);
        $success_msg = 'Pengaturan Identitas, Video Profil, Foto Gedung & Logo Pesantren berhasil diperbarui!';
        $active_tab = 'identitas';
    } elseif ($action === 'update_statistik') {
        $data['statistik']['total_santri'] = trim($_POST['total_santri'] ?? '');
        $data['statistik']['total_asatidz'] = trim($_POST['total_asatidz'] ?? '');
        $data['statistik']['sanad'] = trim($_POST['sanad'] ?? '');
        $data['statistik']['layanan'] = trim($_POST['layanan'] ?? '');

        save_site_content($data);
        $success_msg = 'Data Statistik Pesantren berhasil disimpan!';
        $active_tab = 'statistik';
    } elseif ($action === 'update_profil') {
        $data['profil']['visi'] = trim($_POST['visi'] ?? '');
        $pj_raw = trim($_POST['panca_jiwa'] ?? '');
        $data['profil']['panca_jiwa'] = array_filter(array_map('trim', explode("\n", $pj_raw)));
        $misi_raw = trim($_POST['misi'] ?? '');
        $data['profil']['misi'] = array_filter(array_map('trim', explode("\n", $misi_raw)));

        save_site_content($data);
        $success_msg = 'Profil, Visi & Misi berhasil diperbarui!';
        $active_tab = 'profil';
    } elseif ($action === 'update_pendidikan') {
        if (!isset($data['profil']['pendidikan'])) {
            $data['profil']['pendidikan'] = [];
        }

        // 1. Formal (SMP & SMA)
        $formal = [];
        
        // SMP
        $smpLogo = trim($_POST['smp_logo_url'] ?? 'images/logo-smp.svg');
        $upSmp = handle_image_upload('smp_logo_file', '../uploads/site/', 'logo_smp_');
        if ($upSmp) {
            $smpLogo = $upSmp;
        }
        $formal[] = [
            'id' => 'smp',
            'nama' => trim($_POST['smp_nama'] ?? 'SMP Miftahul Arifin'),
            'jenjang' => trim($_POST['smp_jenjang'] ?? 'Pendidikan Menengah Pertama (Formal)'),
            'logo' => $smpLogo,
            'deskripsi' => trim($_POST['smp_deskripsi'] ?? ''),
            'kurikulum' => trim($_POST['smp_kurikulum'] ?? ''),
            'akreditasi' => trim($_POST['smp_akreditasi'] ?? 'Terakreditasi A'),
            'fasilitas' => trim($_POST['smp_fasilitas'] ?? ''),
            'keunggulan' => trim($_POST['smp_keunggulan'] ?? '')
        ];

        // SMA
        $smaLogo = trim($_POST['sma_logo_url'] ?? 'images/logo-sma.svg');
        $upSma = handle_image_upload('sma_logo_file', '../uploads/site/', 'logo_sma_');
        if ($upSma) {
            $smaLogo = $upSma;
        }
        $formal[] = [
            'id' => 'sma',
            'nama' => trim($_POST['sma_nama'] ?? 'SMA Miftahul Arifin'),
            'jenjang' => trim($_POST['sma_jenjang'] ?? 'Pendidikan Menengah Atas (Formal)'),
            'logo' => $smaLogo,
            'deskripsi' => trim($_POST['sma_deskripsi'] ?? ''),
            'kurikulum' => trim($_POST['sma_kurikulum'] ?? ''),
            'akreditasi' => trim($_POST['sma_akreditasi'] ?? 'Terakreditasi A'),
            'fasilitas' => trim($_POST['sma_fasilitas'] ?? ''),
            'keunggulan' => trim($_POST['sma_keunggulan'] ?? '')
        ];
        $data['profil']['pendidikan']['formal'] = $formal;

        // 2. Non Formal (Madin)
        $madinLogo = trim($_POST['madin_logo_url'] ?? 'images/logo-madin.svg');
        $upMadin = handle_image_upload('madin_logo_file', '../uploads/site/', 'logo_madin_');
        if ($upMadin) {
            $madinLogo = $upMadin;
        }
        $data['profil']['pendidikan']['non_formal'] = [
            [
                'id' => 'madin',
                'nama' => trim($_POST['madin_nama'] ?? 'Madrasah Diniyah (MADIN) Takmiliyah'),
                'jenjang' => trim($_POST['madin_jenjang'] ?? 'Pendidikan Keagamaan Islam Non-Formal'),
                'logo' => $madinLogo,
                'deskripsi' => trim($_POST['madin_deskripsi'] ?? ''),
                'kurikulum' => trim($_POST['madin_kurikulum'] ?? ''),
                'jenjang_kelas' => trim($_POST['madin_jenjang_kelas'] ?? ''),
                'kitab_inti' => trim($_POST['madin_kitab_inti'] ?? ''),
                'keunggulan' => trim($_POST['madin_keunggulan'] ?? '')
            ]
        ];

        // 3. Ekstrakurikuler (Karate & Seni Hadroh)
        $ekskul = [];
        
        // Karate
        $karateLogo = trim($_POST['karate_logo_url'] ?? 'images/ekskul-karate.svg');
        $upKarate = handle_image_upload('karate_logo_file', '../uploads/site/', 'logo_karate_');
        if ($upKarate) {
            $karateLogo = $upKarate;
        }
        $ekskul[] = [
            'id' => 'karate',
            'nama' => trim($_POST['karate_nama'] ?? 'Karate-Do (Seni Bela Diri Santri)'),
            'kategori' => trim($_POST['karate_kategori'] ?? 'Olahraga & Seni Bela Diri'),
            'logo' => $karateLogo,
            'deskripsi' => trim($_POST['karate_deskripsi'] ?? ''),
            'jadwal' => trim($_POST['karate_jadwal'] ?? ''),
            'pembina' => trim($_POST['karate_pembina'] ?? '')
        ];

        // Seni Hadroh
        $hadrohLogo = trim($_POST['hadroh_logo_url'] ?? 'images/ekskul-hadroh.svg');
        $upHadroh = handle_image_upload('hadroh_logo_file', '../uploads/site/', 'logo_hadroh_');
        if ($upHadroh) {
            $hadrohLogo = $upHadroh;
        }
        $ekskul[] = [
            'id' => 'hadroh',
            'nama' => trim($_POST['hadroh_nama'] ?? 'Seni Hadroh & Sholawat Al-Banjari'),
            'kategori' => trim($_POST['hadroh_kategori'] ?? 'Seni Musik Tradisional Islam'),
            'logo' => $hadrohLogo,
            'deskripsi' => trim($_POST['hadroh_deskripsi'] ?? ''),
            'jadwal' => trim($_POST['hadroh_jadwal'] ?? ''),
            'pembina' => trim($_POST['hadroh_pembina'] ?? '')
        ];
        $data['profil']['pendidikan']['ekstrakurikuler'] = $ekskul;

        save_site_content($data);
        $success_msg = 'Pengaturan Program Pendidikan (SMP, SMA, Madin) & Ekstrakurikuler (Karate, Hadroh) berhasil disimpan!';
        $active_tab = 'pendidikan';
    } elseif ($action === 'update_struktur') {
        $st = &$data['profil']['struktur_lembaga'];
        $st['pengasuh']['nama'] = trim($_POST['pengasuh_nama'] ?? '');
        $st['pengasuh']['tugas'] = trim($_POST['pengasuh_tugas'] ?? '');
        $up = handle_image_upload('pengasuh_foto_file', '../uploads/struktur/', 'pengasuh_');
        if ($up) {
            $st['pengasuh']['foto'] = $up;
        } elseif (!empty($_POST['pengasuh_foto_url'])) {
            $st['pengasuh']['foto'] = trim($_POST['pengasuh_foto_url']);
        }
        
        $st['wakil_pengasuh']['nama'] = trim($_POST['wakil_nama'] ?? '');
        $st['wakil_pengasuh']['tugas'] = trim($_POST['wakil_tugas'] ?? '');
        $up = handle_image_upload('wakil_foto_file', '../uploads/struktur/', 'wakil_');
        if ($up) {
            $st['wakil_pengasuh']['foto'] = $up;
        } elseif (!empty($_POST['wakil_foto_url'])) {
            $st['wakil_pengasuh']['foto'] = trim($_POST['wakil_foto_url']);
        }

        $st['kepala_smp']['nama'] = trim($_POST['smp_nama'] ?? '');
        $st['kepala_smp']['tugas'] = trim($_POST['smp_tugas'] ?? '');
        $up = handle_image_upload('smp_foto_file', '../uploads/struktur/', 'ks_smp_');
        if ($up) {
            $st['kepala_smp']['foto'] = $up;
        } elseif (!empty($_POST['smp_foto_url'])) {
            $st['kepala_smp']['foto'] = trim($_POST['smp_foto_url']);
        }

        $st['kepala_sma']['nama'] = trim($_POST['sma_nama'] ?? '');
        $st['kepala_sma']['tugas'] = trim($_POST['sma_tugas'] ?? '');
        $up = handle_image_upload('sma_foto_file', '../uploads/struktur/', 'ks_sma_');
        if ($up) {
            $st['kepala_sma']['foto'] = $up;
        } elseif (!empty($_POST['sma_foto_url'])) {
            $st['kepala_sma']['foto'] = trim($_POST['sma_foto_url']);
        }

        if (!empty($_POST['guru_smp'])) {
            $st['dewan_guru'][0]['anggota'] = trim($_POST['guru_smp']);
        }
        if (!empty($_POST['guru_sma'])) {
            $st['dewan_guru'][1]['anggota'] = trim($_POST['guru_sma']);
        }
        if (!empty($_POST['guru_madin'])) {
            $st['dewan_guru'][2]['anggota'] = trim($_POST['guru_madin']);
        }

        save_site_content($data);
        $success_msg = 'Struktur Kepemimpinan & Foto berhasil disimpan!';
        $active_tab = 'struktur';
    } elseif ($action === 'add_guru') {
        $nama = trim($_POST['nama'] ?? '');
        $jabatan = trim($_POST['jabatan'] ?? '');
        $kategori = trim($_POST['kategori'] ?? 'SMP');
        $gender = trim($_POST['gender'] ?? 'Putra');
        
        $up = handle_image_upload('guru_foto_file', '../uploads/guru/', 'guru_');
        if ($up) {
            $foto = $up;
        } elseif (!empty($_POST['guru_foto_url'])) {
            $foto = trim($_POST['guru_foto_url']);
        } else {
            $foto = ($gender === 'Putri') ? 'images/avatar-guru-putri.svg' : 'images/avatar-guru-putra.svg';
        }

        if (!isset($data['profil']['struktur_lembaga']['guru_list'])) {
            $data['profil']['struktur_lembaga']['guru_list'] = [];
        }

        $new_guru = [
            'id' => 'guru-' . time(),
            'nama' => $nama,
            'jabatan' => $jabatan,
            'kategori' => $kategori,
            'foto' => $foto
        ];
        $data['profil']['struktur_lembaga']['guru_list'][] = $new_guru;
        save_site_content($data);
        $success_msg = 'Data Guru / Asatidz baru berhasil ditambahkan!';
        $active_tab = 'struktur';
    } elseif ($action === 'edit_guru') {
        $id = trim($_POST['id'] ?? '');
        $nama = trim($_POST['nama'] ?? '');
        $jabatan = trim($_POST['jabatan'] ?? '');
        $kategori = trim($_POST['kategori'] ?? 'SMP');

        $up = handle_image_upload('edit_guru_foto_file', '../uploads/guru/', 'guru_');

        if (isset($data['profil']['struktur_lembaga']['guru_list'])) {
            foreach ($data['profil']['struktur_lembaga']['guru_list'] as &$g) {
                if ($g['id'] === $id) {
                    $g['nama'] = $nama;
                    $g['jabatan'] = $jabatan;
                    $g['kategori'] = $kategori;
                    if ($up) {
                        $g['foto'] = $up;
                    } elseif (!empty($_POST['edit_guru_foto_url'])) {
                        $g['foto'] = trim($_POST['edit_guru_foto_url']);
                    }
                    break;
                }
            }
        }
        save_site_content($data);
        $success_msg = 'Data Guru / Asatidz berhasil diperbarui!';
        $active_tab = 'struktur';
    } elseif ($action === 'delete_guru') {
        $id = trim($_POST['id'] ?? '');
        if (isset($data['profil']['struktur_lembaga']['guru_list'])) {
            $data['profil']['struktur_lembaga']['guru_list'] = array_values(
                array_filter($data['profil']['struktur_lembaga']['guru_list'], fn($g) => $g['id'] !== $id)
            );
        }
        save_site_content($data);
        $success_msg = 'Data Guru / Asatidz berhasil dihapus!';
        $active_tab = 'struktur';
    } elseif ($action === 'add_berita') {
        $up = handle_image_upload('berita_foto_file', '../uploads/berita/', 'berita_');
        $newBerita = [
            'id' => time(),
            'badge' => trim($_POST['badge'] ?? 'Agenda'),
            'tanggal' => trim($_POST['tanggal'] ?? date('d M Y')),
            'judul' => trim($_POST['judul'] ?? ''),
            'ringkasan' => trim($_POST['ringkasan'] ?? ''),
            'arabic' => trim($_POST['arabic'] ?? ''),
            'foto' => $up ?: trim($_POST['berita_foto_url'] ?? '')
        ];
        array_unshift($data['berita'], $newBerita);
        save_site_content($data);
        $success_msg = 'Berita baru berhasil diterbitkan!';
        $active_tab = 'berita';
    } elseif ($action === 'edit_berita') {
        $id = (int)($_POST['id'] ?? 0);
        $up = handle_image_upload('edit_berita_foto_file', '../uploads/berita/', 'berita_');
        if (isset($data['berita'])) {
            foreach ($data['berita'] as &$b) {
                if ((int)$b['id'] === $id) {
                    $b['judul'] = trim($_POST['judul'] ?? $b['judul']);
                    $b['badge'] = trim($_POST['badge'] ?? $b['badge']);
                    $b['tanggal'] = trim($_POST['tanggal'] ?? $b['tanggal']);
                    $b['ringkasan'] = trim($_POST['ringkasan'] ?? $b['ringkasan']);
                    $b['arabic'] = trim($_POST['arabic'] ?? ($b['arabic'] ?? ''));
                    if ($up) {
                        $b['foto'] = $up;
                    } elseif (!empty($_POST['edit_berita_foto_url'])) {
                        $b['foto'] = trim($_POST['edit_berita_foto_url']);
                    }
                    break;
                }
            }
        }
        save_site_content($data);
        $success_msg = 'Berita berhasil diperbarui!';
        $active_tab = 'berita';
    } elseif ($action === 'delete_berita') {
        $id = (int)($_POST['id'] ?? 0);
        $data['berita'] = array_values(array_filter($data['berita'], fn($b) => (int)$b['id'] !== $id));
        save_site_content($data);
        $success_msg = 'Berita berhasil dihapus!';
        $active_tab = 'berita';
    } elseif ($action === 'add_galeri') {
        $tipe = trim($_POST['tipe'] ?? 'foto');
        $platform = trim($_POST['platform'] ?? 'auto');
        $video_url = trim($_POST['video_url'] ?? '');
        $up = handle_image_upload('galeri_foto_file', '../uploads/galeri/', 'galeri_');
        $parsed = null;
        if ($tipe === 'video' && !empty($video_url)) {
            $parsed = parse_gallery_media($video_url, $platform);
            if ($parsed && !empty($parsed['platform'])) {
                $platform = $parsed['platform'];
            }
        }

        $foto = $up ?: trim($_POST['galeri_foto_url'] ?? '');
        if (empty($foto) && $parsed && !empty($parsed['thumb'])) {
            $foto = $parsed['thumb'];
        }

        $newGaleri = [
            'id' => time(),
            'tipe' => $tipe,
            'platform' => $platform,
            'video_url' => $video_url,
            'video_id' => $parsed['video_id'] ?? '',
            'embed_url' => $parsed['embed_url'] ?? '',
            'judul' => trim($_POST['judul'] ?? ($tipe === 'video' ? 'Video Dokumentasi' : 'Dokumentasi Pesantren')),
            'kategori' => trim($_POST['kategori'] ?? 'Kegiatan'),
            'icon' => trim($_POST['icon'] ?? ($tipe === 'video' ? 'fas fa-video' : 'fas fa-image')),
            'foto' => $foto
        ];
        if (!isset($data['galeri'])) {
            $data['galeri'] = [];
        }
        $data['galeri'][] = $newGaleri;
        save_site_content($data);
        $success_msg = ($tipe === 'video' ? 'Video Galeri' : 'Foto Galeri') . ' baru berhasil ditambahkan!';
        $active_tab = 'galeri';
    } elseif ($action === 'edit_galeri') {
        $id = (int)($_POST['id'] ?? 0);
        $tipe = trim($_POST['tipe'] ?? 'foto');
        $platform = trim($_POST['platform'] ?? 'auto');
        $video_url = trim($_POST['video_url'] ?? '');
        $up = handle_image_upload('edit_galeri_foto_file', '../uploads/galeri/', 'galeri_');
        $parsed = null;
        if ($tipe === 'video' && !empty($video_url)) {
            $parsed = parse_gallery_media($video_url, $platform);
            if ($parsed && !empty($parsed['platform'])) {
                $platform = $parsed['platform'];
            }
        }

        if (isset($data['galeri'])) {
            foreach ($data['galeri'] as &$g) {
                if ((int)$g['id'] === $id) {
                    $g['tipe'] = $tipe;
                    $g['judul'] = trim($_POST['judul'] ?? $g['judul']);
                    $g['kategori'] = trim($_POST['kategori'] ?? $g['kategori']);
                    $g['icon'] = trim($_POST['icon'] ?? ($g['icon'] ?? 'fas fa-image'));
                    
                    if ($tipe === 'video') {
                        $g['platform'] = $platform;
                        $g['video_url'] = $video_url;
                        $g['video_id'] = $parsed['video_id'] ?? ($g['video_id'] ?? '');
                        $g['embed_url'] = $parsed['embed_url'] ?? ($g['embed_url'] ?? '');
                    }

                    if ($up) {
                        $g['foto'] = $up;
                    } elseif (!empty($_POST['edit_galeri_foto_url'])) {
                        $g['foto'] = trim($_POST['edit_galeri_foto_url']);
                    } elseif ($tipe === 'video' && empty($g['foto']) && $parsed && !empty($parsed['thumb'])) {
                        $g['foto'] = $parsed['thumb'];
                    }
                    break;
                }
            }
        }
        save_site_content($data);
        $success_msg = 'Item Galeri berhasil diperbarui!';
        $active_tab = 'galeri';
    } elseif ($action === 'delete_galeri') {
        $id = (int)($_POST['id'] ?? 0);
        if (isset($data['galeri'])) {
            $data['galeri'] = array_values(array_filter($data['galeri'], fn($g) => (int)$g['id'] !== $id));
        }
        save_site_content($data);
        $success_msg = 'Item Galeri berhasil dihapus!';
        $active_tab = 'galeri';
    } elseif ($action === 'tambah_prestasi') {
        $judul = trim($_POST['judul'] ?? '');
        $santri = trim($_POST['santri'] ?? '');
        $tingkat = trim($_POST['tingkat'] ?? 'Tingkat Kabupaten');
        $kategori = trim($_POST['kategori'] ?? 'Karate');
        $tahun = trim($_POST['tahun'] ?? date('Y'));
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        // Upload foto kejuaraan
        $foto_path = 'images/ekskul-karate.svg';
        $up = handle_image_upload('foto_prestasi_file', '../uploads/prestasi/', 'prestasi_');
        if ($up) {
            $foto_path = $up;
        } elseif (!empty($_POST['foto_prestasi_url'])) {
            $foto_path = trim($_POST['foto_prestasi_url']);
        }

        if (!isset($data['prestasi']) || !is_array($data['prestasi'])) {
            $data['prestasi'] = [];
        }

        $new_id = 1;
        if (!empty($data['prestasi'])) {
            $ids = array_map(fn($p) => (int)($p['id'] ?? 0), $data['prestasi']);
            $new_id = max($ids) + 1;
        }

        $data['prestasi'][] = [
            'id' => $new_id,
            'judul' => $judul,
            'santri' => $santri,
            'tingkat' => $tingkat,
            'kategori' => $kategori,
            'tahun' => $tahun,
            'foto' => $foto_path,
            'deskripsi' => $deskripsi
        ];

        save_site_content($data);
        $success_msg = 'Data Prestasi Santri & Siswa berhasil ditambahkan!';
        $active_tab = 'prestasi';
    } elseif ($action === 'edit_prestasi') {
        $id = (int)($_POST['id'] ?? 0);
        $judul = trim($_POST['judul'] ?? '');
        $santri = trim($_POST['santri'] ?? '');
        $tingkat = trim($_POST['tingkat'] ?? 'Tingkat Kabupaten');
        $kategori = trim($_POST['kategori'] ?? 'Karate');
        $tahun = trim($_POST['tahun'] ?? date('Y'));
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        if (isset($data['prestasi'])) {
            foreach ($data['prestasi'] as &$p) {
                if ((int)$p['id'] === $id) {
                    $p['judul'] = $judul;
                    $p['santri'] = $santri;
                    $p['tingkat'] = $tingkat;
                    $p['kategori'] = $kategori;
                    $p['tahun'] = $tahun;
                    $p['deskripsi'] = $deskripsi;

                    $up = handle_image_upload('edit_foto_prestasi_file', '../uploads/prestasi/', 'prestasi_');
                    if ($up) {
                        $p['foto'] = $up;
                    } elseif (!empty($_POST['edit_foto_prestasi_url'])) {
                        $p['foto'] = trim($_POST['edit_foto_prestasi_url']);
                    }
                    break;
                }
            }
        }

        save_site_content($data);
        $success_msg = 'Data Prestasi Santri & Siswa berhasil diperbarui!';
        $active_tab = 'prestasi';
    } elseif ($action === 'delete_prestasi') {
        $id = (int)($_POST['id'] ?? 0);
        if (isset($data['prestasi'])) {
            $data['prestasi'] = array_values(array_filter($data['prestasi'], fn($p) => (int)$p['id'] !== $id));
        }
        save_site_content($data);
        $success_msg = 'Data Prestasi berhasil dihapus!';
        $active_tab = 'prestasi';
    }
}

$identitas = $data['identitas'] ?? [];
$statistik = $data['statistik'] ?? [];
$profil = $data['profil'] ?? [];
$berita = $data['berita'] ?? [];
$galeri = $data['galeri'] ?? [];
$prestasi = $data['prestasi'] ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pengaturan Web Publik - Yayasan Miftahul Arifin</title>
  <link rel="icon" type="image/png" href="../uploads/site/logo_yayasan.png?v=<?php echo time(); ?>">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="../css/custom.css">
</head>
<body class="bg-[#f4f7f6] text-slate-800 antialiased min-h-screen flex flex-col md:flex-row font-sans">

  <aside class="w-full md:w-64 lg:w-72 bg-[#05241b] text-slate-200 flex flex-col justify-between flex-shrink-0 md:min-h-screen border-r border-[#08382b] p-5">
    <div>
      <div class="flex items-center space-x-3.5 pb-5 border-b border-[#08382b]">
        <img src="../uploads/site/logo_yayasan.png?v=<?php echo time(); ?>" alt="Logo Yayasan" class="w-12 h-12 object-contain filter drop-shadow">
        <div>
          <h1 class="text-lg font-black text-[#facc15]">WEB MIFA</h1>
          <p class="text-xs text-[#34d399] font-semibold">Pengaturan Web Publik</p>
        </div>
      </div>

      <nav class="py-5 space-y-2 text-sm">
        <a href="index.php" class="flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-slate-300 hover:text-white hover:bg-[#07382b]">
          <i class="fas fa-arrow-left text-[#10b981] w-5 text-center"></i>
          <span>Kembali ke SIAKAD</span>
        </a>
        <a href="?tab=identitas" class="flex items-center space-x-3 px-3.5 py-2.5 rounded-xl font-bold <?php echo $active_tab === 'identitas' ? 'bg-[#047857] text-white shadow' : 'text-slate-300 hover:bg-[#07382b]'; ?>">
          <i class="fas fa-cogs text-amber-400 w-5 text-center"></i>
          <span>Identitas & Hero</span>
        </a>
        <a href="?tab=struktur" class="flex items-center space-x-3 px-3.5 py-2.5 rounded-xl font-bold <?php echo $active_tab === 'struktur' ? 'bg-[#047857] text-white shadow' : 'text-slate-300 hover:bg-[#07382b]'; ?>">
          <i class="fas fa-camera text-emerald-400 w-5 text-center"></i>
          <span>Foto Pengasuh & Guru</span>
        </a>
        <a href="?tab=profil" class="flex items-center space-x-3 px-3.5 py-2.5 rounded-xl font-bold <?php echo $active_tab === 'profil' ? 'bg-[#047857] text-white shadow' : 'text-slate-300 hover:bg-[#07382b]'; ?>">
          <i class="fas fa-bullseye text-cyan-400 w-5 text-center"></i>
          <span>Visi, Misi & Panca Jiwa</span>
        </a>
        <a href="?tab=pendidikan" class="flex items-center space-x-3 px-3.5 py-2.5 rounded-xl font-bold <?php echo $active_tab === 'pendidikan' ? 'bg-[#047857] text-white shadow' : 'text-slate-300 hover:bg-[#07382b]'; ?>">
          <i class="fas fa-graduation-cap text-teal-400 w-5 text-center"></i>
          <span>Pendidikan & Ekskul</span>
        </a>
        <a href="?tab=statistik" class="flex items-center space-x-3 px-3.5 py-2.5 rounded-xl font-bold <?php echo $active_tab === 'statistik' ? 'bg-[#047857] text-white shadow' : 'text-slate-300 hover:bg-[#07382b]'; ?>">
          <i class="fas fa-chart-line text-yellow-400 w-5 text-center"></i>
          <span>Statistik Pesantren</span>
        </a>
        <a href="?tab=berita" class="flex items-center space-x-3 px-3.5 py-2.5 rounded-xl font-bold <?php echo $active_tab === 'berita' ? 'bg-[#047857] text-white shadow' : 'text-slate-300 hover:bg-[#07382b]'; ?>">
          <i class="far fa-newspaper text-rose-400 w-5 text-center"></i>
          <span>Berita & Agenda</span>
        </a>
        <a href="?tab=galeri" class="flex items-center space-x-3 px-3.5 py-2.5 rounded-xl font-bold <?php echo $active_tab === 'galeri' ? 'bg-[#047857] text-white shadow' : 'text-slate-300 hover:bg-[#07382b]'; ?>">
          <i class="far fa-images text-indigo-400 w-5 text-center"></i>
          <span>Galeri Dokumentasi</span>
        </a>
        <a href="?tab=prestasi" class="flex items-center space-x-3 px-3.5 py-2.5 rounded-xl font-bold <?php echo $active_tab === 'prestasi' ? 'bg-[#047857] text-white shadow' : 'text-slate-300 hover:bg-[#07382b]'; ?>">
          <i class="fas fa-trophy text-amber-400 w-5 text-center"></i>
          <span>Prestasi Siswa & Santri</span>
        </a>
      </nav>
    </div>

    <div class="pt-4 border-t border-[#08382b]">
      <a href="../index.php" target="_blank" class="flex items-center space-x-3 text-[#f59e0b] font-bold text-sm">
        <i class="fas fa-external-link-alt w-5 text-center"></i>
        <span>Lihat Web Publik</span>
      </a>
    </div>
  </aside>

  <main class="flex-1 p-6 sm:p-8 lg:p-10 overflow-y-auto">
    <div class="max-w-4xl">
      <h1 class="text-2xl font-black text-slate-900 mb-6">Pengaturan Konten Web Publik</h1>

      <?php if (!empty($success_msg)): ?>
        <div class="mb-6 p-4 rounded-xl bg-emerald-100 text-emerald-800 text-sm font-bold">
          <?php echo htmlspecialchars($success_msg); ?>
        </div>
      <?php endif; ?>

      <?php if ($active_tab === 'identitas'): ?>
        <?php
          if (!function_exists('render_site_img')) {
              function render_site_img($path, $fallback = 'images/logo.png') {
                  $p = !empty($path) ? $path : $fallback;
                  if (strpos($p, 'http://') === 0 || strpos($p, 'https://') === 0) return $p;
                  return '../' . ltrim($p, '/');
              }
          }
          $currBg = !empty($identitas['bg_hero']) ? $identitas['bg_hero'] : 'images/gedung-pesantren.jpg';
          $currLogo = !empty($identitas['logo']) ? $identitas['logo'] : 'images/logo.png';
          $currVideoId = !empty($identitas['video_youtube_id']) ? $identitas['video_youtube_id'] : 'N-I-hmOoo0s';
          $currVideoDisplay = !empty($identitas['video_url']) ? $identitas['video_url'] : (!empty($identitas['video_youtube_id']) ? 'https://www.youtube.com/watch?v=' . $identitas['video_youtube_id'] : '');
          $currLinkTiktok = !empty($identitas['link_tiktok']) ? $identitas['link_tiktok'] : (!empty($identitas['tiktok']) ? $identitas['tiktok'] : '');
          $currLinkIg = !empty($identitas['link_ig']) ? $identitas['link_ig'] : (!empty($identitas['instagram']) ? $identitas['instagram'] : '');
          $currLinkFb = !empty($identitas['link_fb']) ? $identitas['link_fb'] : (!empty($identitas['facebook']) ? $identitas['facebook'] : '');
        ?>
        <form method="POST" action="pengaturan-web.php?tab=identitas" enctype="multipart/form-data" class="bg-white p-6 sm:p-8 rounded-3xl shadow-sm border border-slate-200 space-y-6 text-xs">
          <input type="hidden" name="action" value="update_identitas">

          <!-- SECTION 1: FOTO GEDUNG (BACKGROUND HERO) & LOGO RESMI -->
          <div class="border-b pb-6">
            <h2 class="text-base font-black text-slate-900 flex items-center space-x-2">
              <i class="fas fa-image text-emerald-600"></i>
              <span>Foto Gedung (Background Hero) &amp; Logo Pesantren</span>
            </h2>
            <p class="text-slate-500 text-xs mt-0.5">Ubah foto gedung pesantren yang tampil sebagai background landing page utama dan logo resmi pondok.</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-4">
              <!-- 1. Foto Gedung (Hero Background) -->
              <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-3 flex flex-col justify-between">
                <div>
                  <div class="flex items-center justify-between mb-2">
                    <label class="font-black text-slate-800 flex items-center space-x-1.5">
                      <i class="fas fa-building text-emerald-600"></i>
                      <span>Foto Gedung (Background Hero)</span>
                    </label>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">Aktif</span>
                  </div>
                  
                  <!-- Preview Foto Gedung -->
                  <div class="relative w-full h-44 rounded-2xl overflow-hidden border-2 border-emerald-500/50 bg-black shadow-inner mb-3 group">
                    <img id="preview-bg-hero" src="<?php echo htmlspecialchars(render_site_img($currBg, 'images/gedung-pesantren.jpg')); ?>" alt="Preview Gedung" class="w-full h-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent flex items-end p-3">
                      <span class="text-white text-[11px] font-bold drop-shadow">Latar Belakang Hero Beranda</span>
                    </div>
                  </div>

                  <label class="block font-bold text-slate-700 mb-1">Ganti Foto Gedung (Upload Gambar Baru)</label>
                  <input type="file" name="bg_hero_file" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-100 file:text-emerald-800 hover:file:bg-emerald-200 cursor-pointer border border-slate-300 rounded-xl p-1 bg-white mb-2">

                  <label class="block font-bold text-slate-600 mb-1">Atau Path / URL Foto Gedung</label>
                  <input type="text" name="bg_hero_url" value="<?php echo htmlspecialchars($currBg); ?>" placeholder="Contoh: images/gedung-pesantren.jpg" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800 font-mono text-[11px]">
                </div>
                <div class="text-[10px] text-slate-500 italic">
                  Foto gedung ini otomatis dijadikan background hero landing page dengan efek dark emerald &amp; pola geometris islami.
                </div>
              </div>

              <!-- 2. Logo Pesantren -->
              <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-3 flex flex-col justify-between">
                <div>
                  <div class="flex items-center justify-between mb-2">
                    <label class="font-black text-slate-800 flex items-center space-x-1.5">
                      <i class="fas fa-shield-alt text-amber-500"></i>
                      <span>Logo Resmi Pesantren</span>
                    </label>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300">Aktif</span>
                  </div>

                  <!-- Preview Logo -->
                  <div class="w-full h-44 rounded-2xl overflow-hidden border-2 border-amber-500/50 bg-[#041a14] p-4 flex items-center justify-center shadow-inner mb-3">
                    <img id="preview-logo" src="<?php echo htmlspecialchars(render_site_img($currLogo, 'images/logo.png')); ?>" alt="Preview Logo" class="max-h-full max-w-full object-contain filter drop-shadow-xl">
                  </div>

                  <label class="block font-bold text-slate-700 mb-1">Ganti Logo Pesantren (Upload File PNG / SVG / WebP)</label>
                  <input type="file" name="logo_file" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-amber-100 file:text-amber-800 hover:file:bg-amber-200 cursor-pointer border border-slate-300 rounded-xl p-1 bg-white mb-2">

                  <label class="block font-bold text-slate-600 mb-1">Atau Path / URL Logo</label>
                  <input type="text" name="logo_url" value="<?php echo htmlspecialchars($currLogo); ?>" placeholder="Contoh: images/logo.png" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800 font-mono text-[11px]">
                </div>
                <div class="text-[10px] text-slate-500 italic">
                  Logo resmi digunakan pada Navbar, Hero Header, Favicon Tab Browser, Footer, dan Kartu QR Santri.
                </div>
              </div>
            </div>
          </div>

          <!-- SECTION 2: VIDEO PROFIL PESANTREN (HERO SECTION) -->
          <div class="border-b pb-6">
            <div class="flex items-center justify-between">
              <div>
                <h2 class="text-base font-black text-slate-900 flex items-center space-x-2">
                  <span class="w-7 h-7 rounded-full bg-emerald-500 text-slate-950 flex items-center justify-center text-xs shadow">
                    <i class="fas fa-play ml-0.5"></i>
                  </span>
                  <span>Video Profil Pesantren (Hero Section)</span>
                </h2>
                <p class="text-slate-500 text-xs mt-0.5">
                  Atur link video YouTube yang diputar saat pengunjung mengklik tombol <strong>Video Profil</strong> di halaman beranda utama.
                </p>
              </div>
              <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300 flex items-center space-x-1">
                <i class="fas fa-play-circle text-emerald-600"></i>
                <span>Tombol Hero Beranda</span>
              </span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mt-4">
              <!-- Kolom Form Input Video Terpadu (YouTube / TikTok / IG / FB) -->
              <div class="lg:col-span-7 p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-4">
                <div>
                  <div class="flex items-center justify-between mb-1.5">
                    <label class="block font-black text-slate-800 flex items-center space-x-1.5">
                      <span id="label-platform-icon" class="w-5 h-5 rounded-md bg-gradient-to-r from-red-600 via-pink-600 to-cyan-500 text-white flex items-center justify-center text-[10px]">
                        <i class="fas fa-play"></i>
                      </span>
                      <span>Link Video Profil (URL YouTube / Shorts / TikTok / IG / ID)</span>
                    </label>
                    <span id="detected-platform-pill" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-700">
                      Auto Detect
                    </span>
                  </div>
                  <input type="text" id="input-video-url" name="video_url" 
                         value="<?php echo htmlspecialchars($currVideoDisplay); ?>" 
                         placeholder="Contoh: https://vt.tiktok.com/ZSsBnXhy2/ atau https://www.youtube.com/watch?v=... atau https://instagram.com/reel/..." 
                         class="w-full bg-white border border-slate-300 rounded-xl px-3.5 py-2.5 text-slate-900 font-mono text-xs focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                  <div class="flex items-start space-x-1.5 text-[11px] text-slate-500 mt-1.5">
                    <i class="fas fa-info-circle text-emerald-600 mt-0.5"></i>
                    <span>Cukup masukkan satu link video apa saja. Sistem otomatis mendeteksi platform (<strong>TikTok</strong>, <strong>YouTube & Shorts</strong>, maupun <strong>Instagram</strong>) dan memutarnya pada popup Video Profil di beranda.</span>
                  </div>

                  <!-- Platform Support Pills -->
                  <div class="flex items-center gap-2 mt-2 pt-2 border-t border-slate-200">
                    <span class="text-[10px] font-bold text-slate-400">Didukung:</span>
                    <span class="px-2 py-0.5 rounded-md bg-slate-900 text-cyan-400 border border-slate-800 text-[10px] font-bold flex items-center space-x-1">
                      <i class="fab fa-tiktok"></i>
                      <span>TikTok</span>
                    </span>
                    <span class="px-2 py-0.5 rounded-md bg-red-50 text-red-700 border border-red-200 text-[10px] font-bold flex items-center space-x-1">
                      <i class="fab fa-youtube"></i>
                      <span>YouTube</span>
                    </span>
                    <span class="px-2 py-0.5 rounded-md bg-pink-50 text-pink-700 border border-pink-200 text-[10px] font-bold flex items-center space-x-1">
                      <i class="fab fa-instagram"></i>
                      <span>Instagram</span>
                    </span>
                  </div>
                </div>

                <!-- Judul Video Profil -->
                <div>
                  <label class="block font-black text-slate-800 mb-1.5">Judul Video Profil (Tampil di Popup)</label>
                  <input type="text" name="video_title" 
                         value="<?php echo htmlspecialchars($identitas['video_title'] ?? 'Video Profil Pondok Pesantren Miftahul Arifin'); ?>" 
                         placeholder="Contoh: Video Profil Pondok Pesantren Miftahul Arifin" 
                         class="w-full bg-white border border-slate-300 rounded-xl px-3.5 py-2.5 text-slate-900 text-xs focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                </div>

                <!-- Tampilan Tombol Persis Seperti di Beranda -->
                <div class="pt-3 border-t border-slate-200">
                  <span class="block text-[11px] font-bold text-slate-600 mb-2">Bentuk Tombol di Hero Beranda:</span>
                  <div class="inline-flex items-center space-x-3 px-6 py-3 rounded-2xl bg-[#09261f] border border-emerald-500/40 text-white font-bold text-xs shadow-md">
                    <span class="w-6 h-6 rounded-full bg-emerald-500 text-slate-950 flex items-center justify-center text-[10px]">
                      <i class="fas fa-play ml-0.5"></i>
                    </span>
                    <span>Video Profil</span>
                  </div>
                </div>
              </div>

              <!-- Kolom Live Preview Video Player -->
              <div class="lg:col-span-5 p-4 rounded-2xl bg-slate-900 border border-slate-800 flex flex-col justify-between">
                <div>
                  <div class="flex items-center justify-between mb-2">
                    <span class="text-white text-[11px] font-bold flex items-center space-x-1.5">
                      <i class="fas fa-eye text-amber-400"></i>
                      <span>Live Preview Player</span>
                    </span>
                    <span id="preview-video-id-badge" class="font-mono text-[10px] px-2 py-0.5 rounded border border-slate-700 bg-slate-800 text-slate-300">
                      Platform
                    </span>
                  </div>
                  
                  <div id="preview-video-container" class="w-full rounded-xl bg-black overflow-hidden relative border border-slate-700 shadow-inner flex items-center justify-center min-h-[220px]">
                    <iframe id="preview-video-frame" class="w-full h-full border-0" 
                            src="" 
                            title="Preview Video Profil" frameborder="0" 
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                            allowfullscreen></iframe>
                  </div>

                  <div id="preview-external-link-wrap" class="mt-2.5 pt-2 border-t border-slate-800">
                    <a id="preview-external-link" href="<?php echo htmlspecialchars($currVideoDisplay); ?>" target="_blank" class="w-full py-2 px-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold text-[11px] flex items-center justify-center space-x-2 transition">
                      <span id="preview-external-icon"><i class="fas fa-external-link-alt"></i></span>
                      <span id="preview-external-text">Buka Video Sumber</span>
                    </a>
                  </div>
                </div>

                <div class="text-[10px] text-slate-400 text-center mt-3">
                  Player otomatis menyesuaikan ukuran (16:9 untuk YouTube, vertikal untuk TikTok/IG).
                </div>
              </div>
            </div>
          </div>

          <!-- SECTION 3: IDENTITAS LENGKAP & TEKS HERO -->
          <div>
            <h2 class="text-base font-black text-slate-900 flex items-center space-x-2 mb-3">
              <i class="fas fa-university text-emerald-600"></i>
              <span>Identitas Resmi &amp; Teks Hero Slogan</span>
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block font-bold text-slate-700 mb-1">Nama Lengkap Pesantren</label>
                <input type="text" name="nama_pesantren" value="<?php echo htmlspecialchars($identitas['nama_pesantren'] ?? ''); ?>" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold">
              </div>
              <div>
                <label class="block font-bold text-slate-700 mb-1">Nama Bahasa Arab (Kaligrafi)</label>
                <input type="text" name="nama_arab" value="<?php echo htmlspecialchars($identitas['nama_arab'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold text-right font-arabic">
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-3">
              <div>
                <label class="block font-bold text-slate-700 mb-1">Singkatan / Brand Header</label>
                <input type="text" name="singkatan" value="<?php echo htmlspecialchars($identitas['singkatan'] ?? ''); ?>" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold">
              </div>
              <div>
                <label class="block font-bold text-slate-700 mb-1">Lokasi Singkat Header</label>
                <input type="text" name="lokasi_singkat" value="<?php echo htmlspecialchars($identitas['lokasi_singkat'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900">
              </div>
            </div>

            <div class="mt-3">
              <label class="block font-bold text-slate-700 mb-1">Tagline Utama (Teks Besar Hero)</label>
              <input type="text" name="tagline" value="<?php echo htmlspecialchars($identitas['tagline'] ?? ''); ?>" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold text-sm">
            </div>

            <div class="mt-3">
              <label class="block font-bold text-slate-700 mb-1">Sub-Tagline Lokasi Hero</label>
              <input type="text" name="sub_tagline" value="<?php echo htmlspecialchars($identitas['sub_tagline'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900">
            </div>

            <div class="mt-3">
              <label class="block font-bold text-slate-700 mb-1">Deskripsi Singkat Profil Pesantren</label>
              <textarea name="deskripsi" rows="3" class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-slate-900"><?php echo htmlspecialchars($identitas['deskripsi'] ?? ''); ?></textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-3">
              <div>
                <label class="block font-bold text-slate-700 mb-1">No. WhatsApp 1 (Utama)</label>
                <input type="text" name="whatsapp_1" value="<?php echo htmlspecialchars($identitas['whatsapp_1'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900">
              </div>
              <div>
                <label class="block font-bold text-slate-700 mb-1">No. WhatsApp 2 (Humas)</label>
                <input type="text" name="whatsapp_2" value="<?php echo htmlspecialchars($identitas['whatsapp_2'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900">
              </div>
              <div>
                <label class="block font-bold text-slate-700 mb-1">Email Resmi</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($identitas['email'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900">
              </div>
            </div>

            <div class="mt-3">
              <label class="block font-bold text-slate-700 mb-1">Alamat Lengkap</label>
              <input type="text" name="alamat" value="<?php echo htmlspecialchars($identitas['alamat'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900">
            </div>

            <div class="mt-3">
              <label class="block font-bold text-slate-700 mb-1">Kota Default Jadwal Sholat (Live API Kemenag)</label>
              <input type="text" name="default_city" value="<?php echo htmlspecialchars($identitas['default_city'] ?? 'probolinggo_kab'); ?>" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-mono" placeholder="probolinggo_kab">
            </div>
          </div>

          <div class="pt-4 border-t flex justify-end">
            <button type="submit" class="px-7 py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-sm shadow-lg shadow-emerald-900/30 flex items-center space-x-2 transition transform hover:-translate-y-0.5">
              <i class="fas fa-save"></i>
              <span>Simpan Pengaturan Web, Video Profil, Foto Gedung &amp; Logo</span>
            </button>
          </div>
        </form>
      <?php endif; ?>

      <?php if ($active_tab === 'struktur'): ?>
        <?php 
          $st = $profil['struktur_lembaga'] ?? [];
          $guru_list = $st['guru_list'] ?? [];
          
          function render_thumb($path) {
              if (!$path) return '../images/avatar-guru-putra.svg';
              if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) return $path;
              return '../' . ltrim($path, '/');
          }
        ?>

        <!-- FORM 1: PIMPINAN UTAMA (PENGASUH, WAKIL, KS SMP & SMA) -->
        <form method="POST" action="pengaturan-web.php?tab=struktur" enctype="multipart/form-data" class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 space-y-6 text-xs mb-8">
          <input type="hidden" name="action" value="update_struktur">

          <div>
            <h2 class="text-base font-black text-slate-900 flex items-center space-x-2">
              <i class="fas fa-users-cog text-emerald-600"></i>
              <span>Bagan Kepemimpinan & Kepala Sekolah</span>
            </h2>
            <p class="text-slate-500 text-xs mt-0.5">Ubah nama pimpinan, tugas amanah, dan upload foto profil resmi.</p>
          </div>

          <!-- 1. PENGASUH -->
          <div class="border-b pb-5">
            <h3 class="text-sm font-bold text-slate-900 flex items-center space-x-2 mb-3">
              <span class="w-6 h-6 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center text-xs font-bold">1</span>
              <span>Pengasuh Pondok Pesantren</span>
            </h3>
            <div class="flex flex-col sm:flex-row gap-4 items-start">
              <div class="flex-shrink-0 text-center">
                <div class="w-20 h-20 rounded-2xl bg-slate-100 border-2 border-amber-400 overflow-hidden shadow-sm mx-auto">
                  <img src="<?php echo htmlspecialchars(render_thumb($st['pengasuh']['foto'] ?? 'images/avatar-kyai.svg')); ?>" alt="Foto Pengasuh" class="w-full h-full object-cover">
                </div>
                <span class="text-[10px] text-slate-400 mt-1 block">Foto Saat Ini</span>
              </div>
              <div class="flex-1 grid grid-cols-1 md:grid-cols-2 gap-3 w-full">
                <div>
                  <label class="block font-bold text-slate-700 mb-1">Nama Pengasuh</label>
                  <input type="text" name="pengasuh_nama" value="<?php echo htmlspecialchars($st['pengasuh']['nama'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold" required>
                </div>
                <div>
                  <label class="block font-bold text-slate-700 mb-1">Peran / Tugas Amanah</label>
                  <input type="text" name="pengasuh_tugas" value="<?php echo htmlspecialchars($st['pengasuh']['tugas'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900">
                </div>
                <div class="md:col-span-2">
                  <label class="block font-bold text-slate-700 mb-1">Ganti Foto Pengasuh (Upload File / Gambar Baru)</label>
                  <div class="flex items-center gap-2">
                    <input type="file" name="pengasuh_foto_file" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-amber-100 file:text-amber-800 hover:file:bg-amber-200 cursor-pointer border border-slate-200 rounded-xl p-1 bg-slate-50">
                    <input type="text" name="pengasuh_foto_url" placeholder="Atau paste URL / path foto..." value="<?php echo htmlspecialchars($st['pengasuh']['foto'] ?? ''); ?>" class="w-1/2 bg-slate-50 border border-slate-300 rounded-xl px-3 py-1.5 text-slate-800 text-xs">
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- 2. WAKIL PENGASUH -->
          <div class="border-b pb-5">
            <h3 class="text-sm font-bold text-slate-900 flex items-center space-x-2 mb-3">
              <span class="w-6 h-6 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-xs font-bold">2</span>
              <span>Wakil Pengasuh Pondok Pesantren</span>
            </h3>
            <div class="flex flex-col sm:flex-row gap-4 items-start">
              <div class="flex-shrink-0 text-center">
                <div class="w-20 h-20 rounded-2xl bg-slate-100 border-2 border-emerald-500 overflow-hidden shadow-sm mx-auto">
                  <img src="<?php echo htmlspecialchars(render_thumb($st['wakil_pengasuh']['foto'] ?? 'images/avatar-wakil.svg')); ?>" alt="Foto Wakil Pengasuh" class="w-full h-full object-cover">
                </div>
                <span class="text-[10px] text-slate-400 mt-1 block">Foto Saat Ini</span>
              </div>
              <div class="flex-1 grid grid-cols-1 md:grid-cols-2 gap-3 w-full">
                <div>
                  <label class="block font-bold text-slate-700 mb-1">Nama Wakil Pengasuh</label>
                  <input type="text" name="wakil_nama" value="<?php echo htmlspecialchars($st['wakil_pengasuh']['nama'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold" required>
                </div>
                <div>
                  <label class="block font-bold text-slate-700 mb-1">Peran / Tugas Amanah</label>
                  <input type="text" name="wakil_tugas" value="<?php echo htmlspecialchars($st['wakil_pengasuh']['tugas'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900">
                </div>
                <div class="md:col-span-2">
                  <label class="block font-bold text-slate-700 mb-1">Ganti Foto Wakil Pengasuh (Upload File)</label>
                  <div class="flex items-center gap-2">
                    <input type="file" name="wakil_foto_file" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-100 file:text-emerald-800 hover:file:bg-emerald-200 cursor-pointer border border-slate-200 rounded-xl p-1 bg-slate-50">
                    <input type="text" name="wakil_foto_url" placeholder="Atau paste URL / path foto..." value="<?php echo htmlspecialchars($st['wakil_pengasuh']['foto'] ?? ''); ?>" class="w-1/2 bg-slate-50 border border-slate-300 rounded-xl px-3 py-1.5 text-slate-800 text-xs">
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- 3. KEPALA SEKOLAH SMP & SMA -->
          <div class="border-b pb-5">
            <h3 class="text-sm font-bold text-slate-900 flex items-center space-x-2 mb-3">
              <span class="w-6 h-6 rounded-full bg-cyan-100 text-cyan-700 flex items-center justify-center text-xs font-bold">3</span>
              <span>Kepala Sekolah SMP & SMA Terpadu</span>
            </h3>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <!-- SMP -->
              <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 space-y-3">
                <span class="font-bold text-cyan-800 text-sm block flex items-center space-x-1.5">
                  <i class="fas fa-school text-cyan-600"></i>
                  <span>Kepala Sekolah SMP Terpadu</span>
                </span>
                <div class="flex items-center gap-3">
                  <div class="w-16 h-16 rounded-xl bg-white border border-cyan-400 overflow-hidden shadow-sm flex-shrink-0">
                    <img src="<?php echo htmlspecialchars(render_thumb($st['kepala_smp']['foto'] ?? 'images/avatar-guru-putra.svg')); ?>" alt="Foto KS SMP" class="w-full h-full object-cover">
                  </div>
                  <div class="flex-1">
                    <label class="block text-slate-600 font-bold mb-1">Nama Kepala SMP</label>
                    <input type="text" name="smp_nama" value="<?php echo htmlspecialchars($st['kepala_smp']['nama'] ?? ''); ?>" class="w-full bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 text-slate-900 font-bold" required>
                  </div>
                </div>
                <div>
                  <label class="block text-slate-600 mb-1">Tugas / Peran</label>
                  <input type="text" name="smp_tugas" value="<?php echo htmlspecialchars($st['kepala_smp']['tugas'] ?? ''); ?>" class="w-full bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 text-slate-900">
                </div>
                <div>
                  <label class="block text-slate-600 font-bold mb-1">Upload Foto KS SMP</label>
                  <input type="file" name="smp_foto_file" accept="image/*" class="w-full text-xs text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-cyan-100 file:text-cyan-800 hover:file:bg-cyan-200 cursor-pointer border border-slate-200 rounded-lg p-1 bg-white">
                  <input type="text" name="smp_foto_url" placeholder="Path/URL foto..." value="<?php echo htmlspecialchars($st['kepala_smp']['foto'] ?? ''); ?>" class="w-full mt-1 bg-white border border-slate-200 rounded-lg px-2.5 py-1 text-[11px] text-slate-600">
                </div>
              </div>

              <!-- SMA -->
              <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 space-y-3">
                <span class="font-bold text-indigo-800 text-sm block flex items-center space-x-1.5">
                  <i class="fas fa-graduation-cap text-indigo-600"></i>
                  <span>Kepala Sekolah SMA Terpadu</span>
                </span>
                <div class="flex items-center gap-3">
                  <div class="w-16 h-16 rounded-xl bg-white border border-indigo-400 overflow-hidden shadow-sm flex-shrink-0">
                    <img src="<?php echo htmlspecialchars(render_thumb($st['kepala_sma']['foto'] ?? 'images/avatar-guru-putra.svg')); ?>" alt="Foto KS SMA" class="w-full h-full object-cover">
                  </div>
                  <div class="flex-1">
                    <label class="block text-slate-600 font-bold mb-1">Nama Kepala SMA</label>
                    <input type="text" name="sma_nama" value="<?php echo htmlspecialchars($st['kepala_sma']['nama'] ?? ''); ?>" class="w-full bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 text-slate-900 font-bold" required>
                  </div>
                </div>
                <div>
                  <label class="block text-slate-600 mb-1">Tugas / Peran</label>
                  <input type="text" name="sma_tugas" value="<?php echo htmlspecialchars($st['kepala_sma']['tugas'] ?? ''); ?>" class="w-full bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 text-slate-900">
                </div>
                <div>
                  <label class="block text-slate-600 font-bold mb-1">Upload Foto KS SMA</label>
                  <input type="file" name="sma_foto_file" accept="image/*" class="w-full text-xs text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-100 file:text-indigo-800 hover:file:bg-indigo-200 cursor-pointer border border-slate-200 rounded-lg p-1 bg-white">
                  <input type="text" name="sma_foto_url" placeholder="Path/URL foto..." value="<?php echo htmlspecialchars($st['kepala_sma']['foto'] ?? ''); ?>" class="w-full mt-1 bg-white border border-slate-200 rounded-lg px-2.5 py-1 text-[11px] text-slate-600">
                </div>
              </div>
            </div>
          </div>

          <!-- RUMPUN RINGKASAN -->
          <div class="border-b pb-5 space-y-3">
            <h3 class="text-sm font-bold text-slate-900 flex items-center space-x-2">
              <span class="w-6 h-6 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-xs font-bold">4</span>
              <span>Ringkasan Rumpun Pengajar</span>
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
              <div>
                <label class="block font-bold text-slate-700 mb-1">Rumpun Guru SMP</label>
                <input type="text" name="guru_smp" value="<?php echo htmlspecialchars($st['dewan_guru'][0]['anggota'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900">
              </div>
              <div>
                <label class="block font-bold text-slate-700 mb-1">Rumpun Guru SMA</label>
                <input type="text" name="guru_sma" value="<?php echo htmlspecialchars($st['dewan_guru'][1]['anggota'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900">
              </div>
              <div>
                <label class="block font-bold text-slate-700 mb-1">Rumpun Asatidz Madin</label>
                <input type="text" name="guru_madin" value="<?php echo htmlspecialchars($st['dewan_guru'][2]['anggota'] ?? ''); ?>" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900">
              </div>
            </div>
          </div>

          <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-md flex items-center space-x-2">
            <i class="fas fa-save"></i>
            <span>Simpan Perubahan & Foto Pimpinan</span>
          </button>
        </form>


        <!-- SECTION 2: KELOLA DEWAN GURU & ASATIDZ (FOTO & PROFIL) -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 space-y-5 text-xs">
          <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between pb-4 border-b border-slate-200 gap-3">
            <div>
              <h2 class="text-base font-black text-slate-900 flex items-center space-x-2">
                <i class="fas fa-chalkboard-teacher text-emerald-600"></i>
                <span>Kelola Foto & Profil Dewan Guru & Asatidz</span>
              </h2>
              <p class="text-slate-500 text-xs mt-0.5">Daftar Bapak/Ibu Guru SMP, SMA, dan Asatidz Madin lengkap dengan foto & mata pelajaran.</p>
            </div>
            <button onclick="document.getElementById('modal-tambah-guru').classList.remove('hidden')" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-sm flex items-center space-x-1.5 flex-shrink-0">
              <i class="fas fa-plus-circle"></i>
              <span>Tambah Guru / Asatidz</span>
            </button>
          </div>

          <!-- Filter Kategori Guru -->
          <div class="flex items-center space-x-2">
            <button onclick="filterKategoriGuru('all')" class="btn-filter-guru px-3 py-1.5 rounded-lg font-bold bg-emerald-700 text-white" data-cat="all">Semua (<?php echo count($guru_list); ?>)</button>
            <button onclick="filterKategoriGuru('SMP')" class="btn-filter-guru px-3 py-1.5 rounded-lg font-bold bg-slate-100 text-slate-700 hover:bg-slate-200" data-cat="SMP">Guru SMP</button>
            <button onclick="filterKategoriGuru('SMA')" class="btn-filter-guru px-3 py-1.5 rounded-lg font-bold bg-slate-100 text-slate-700 hover:bg-slate-200" data-cat="SMA">Guru SMA</button>
            <button onclick="filterKategoriGuru('Madin')" class="btn-filter-guru px-3 py-1.5 rounded-lg font-bold bg-slate-100 text-slate-700 hover:bg-slate-200" data-cat="Madin">Asatidz Madin</button>
          </div>

          <!-- Cards Guru List -->
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" id="daftar-guru-container">
            <?php foreach ($guru_list as $g): ?>
              <div class="guru-card p-4 rounded-xl border border-slate-200 bg-slate-50/50 hover:bg-white hover:border-emerald-300 transition shadow-sm flex flex-col justify-between" data-kategori="<?php echo htmlspecialchars($g['kategori'] ?? ''); ?>">
                <div class="flex items-start space-x-3.5">
                  <div class="w-14 h-14 rounded-xl bg-white border border-slate-300 overflow-hidden flex-shrink-0 shadow-inner">
                    <img src="<?php echo htmlspecialchars(render_thumb($g['foto'] ?? '')); ?>" alt="<?php echo htmlspecialchars($g['nama']); ?>" class="w-full h-full object-cover">
                  </div>
                  <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between mb-1">
                      <span class="px-2 py-0.5 rounded text-[10px] font-bold <?php 
                        echo ($g['kategori'] === 'SMP') ? 'bg-cyan-100 text-cyan-800' : (($g['kategori'] === 'SMA') ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800'); 
                      ?>">
                        <?php echo htmlspecialchars($g['kategori']); ?>
                      </span>
                    </div>
                    <h4 class="font-black text-slate-900 text-sm truncate"><?php echo htmlspecialchars($g['nama']); ?></h4>
                    <p class="text-slate-600 text-xs mt-0.5 leading-snug"><?php echo htmlspecialchars($g['jabatan']); ?></p>
                  </div>
                </div>

                <div class="mt-3 pt-2.5 border-t border-slate-200 flex items-center justify-end space-x-2">
                  <button type="button" onclick='openEditGuruModal(<?php echo json_encode($g); ?>)' class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-700 font-bold border border-amber-200 flex items-center space-x-1">
                    <i class="fas fa-edit text-[10px]"></i>
                    <span>Edit Foto & Data</span>
                  </button>
                  <form method="POST" action="pengaturan-web.php?tab=struktur" onsubmit="return confirm('Hapus guru/asatidz ini?')">
                    <input type="hidden" name="action" value="delete_guru">
                    <input type="hidden" name="id" value="<?php echo htmlspecialchars($g['id']); ?>">
                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold border border-rose-200 flex items-center space-x-1">
                      <i class="fas fa-trash-alt text-[10px]"></i>
                      <span>Hapus</span>
                    </button>
                  </form>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- MODAL TAMBAH GURU -->
        <div id="modal-tambah-guru" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
          <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 text-xs">
            <div class="flex items-center justify-between pb-3 border-b mb-4">
              <h3 class="text-sm font-bold text-slate-900 flex items-center space-x-2">
                <i class="fas fa-user-plus text-emerald-600"></i>
                <span>Tambah Guru / Asatidz Baru</span>
              </h3>
              <button onclick="document.getElementById('modal-tambah-guru').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 text-sm"><i class="fas fa-times"></i></button>
            </div>
            <form method="POST" action="pengaturan-web.php?tab=struktur" enctype="multipart/form-data" class="space-y-4">
              <input type="hidden" name="action" value="add_guru">
              
              <div>
                <label class="block font-bold text-slate-700 mb-1">Nama Lengkap & Gelar</label>
                <input type="text" name="nama" placeholder="Contoh: Ustadz Ahmad Fauzi, S.Pd." required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold">
              </div>

              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block font-bold text-slate-700 mb-1">Jenjang / Unit</label>
                  <select name="kategori" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold">
                    <option value="SMP">SMP Terpadu</option>
                    <option value="SMA">SMA Terpadu</option>
                    <option value="Madin">Madrasah Diniyah</option>
                  </select>
                </div>
                <div>
                  <label class="block font-bold text-slate-700 mb-1">Jenis Guru</label>
                  <select name="gender" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold">
                    <option value="Putra">Ustadz / Bapak Guru</option>
                    <option value="Putri">Ustadzah / Ibu Guru</option>
                  </select>
                </div>
              </div>

              <div>
                <label class="block font-bold text-slate-700 mb-1">Jabatan / Mata Pelajaran Pengampu</label>
                <input type="text" name="jabatan" placeholder="Contoh: Guru Matematika & Wali Kelas 7" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900">
              </div>

              <div>
                <label class="block font-bold text-slate-700 mb-1">Upload Foto Guru (File JPG, PNG, WebP)</label>
                <input type="file" name="guru_foto_file" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-100 file:text-emerald-800 hover:file:bg-emerald-200 cursor-pointer border border-slate-200 rounded-xl p-1 bg-slate-50">
                <input type="text" name="guru_foto_url" placeholder="Atau opsional: link URL / path foto..." class="w-full mt-1.5 bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-slate-700 text-xs">
              </div>

              <div class="pt-3 border-t flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('modal-tambah-guru').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 font-bold">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-md">Simpan Guru</button>
              </div>
            </form>
          </div>
        </div>

        <!-- MODAL EDIT GURU -->
        <div id="modal-edit-guru" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
          <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 text-xs">
            <div class="flex items-center justify-between pb-3 border-b mb-4">
              <h3 class="text-sm font-bold text-slate-900 flex items-center space-x-2">
                <i class="fas fa-user-edit text-amber-500"></i>
                <span>Edit Foto & Profil Guru / Asatidz</span>
              </h3>
              <button onclick="document.getElementById('modal-edit-guru').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 text-sm"><i class="fas fa-times"></i></button>
            </div>
            <form method="POST" action="pengaturan-web.php?tab=struktur" enctype="multipart/form-data" class="space-y-4">
              <input type="hidden" name="action" value="edit_guru">
              <input type="hidden" name="id" id="edit-guru-id">
              
              <div class="flex items-center space-x-3 p-3 bg-slate-50 rounded-xl border border-slate-200">
                <div class="w-14 h-14 rounded-xl bg-white border border-slate-300 overflow-hidden flex-shrink-0 shadow-sm">
                  <img id="edit-guru-thumb" src="../images/avatar-guru-putra.svg" alt="Preview" class="w-full h-full object-cover">
                </div>
                <div>
                  <span class="text-[11px] font-bold text-slate-500 block">Foto Saat Ini</span>
                  <span id="edit-guru-photoname" class="text-xs text-slate-700 truncate max-w-xs block font-mono"></span>
                </div>
              </div>

              <div>
                <label class="block font-bold text-slate-700 mb-1">Nama Lengkap & Gelar</label>
                <input type="text" name="nama" id="edit-guru-nama" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold">
              </div>

              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block font-bold text-slate-700 mb-1">Jenjang / Unit</label>
                  <select name="kategori" id="edit-guru-kategori" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold">
                    <option value="SMP">SMP Terpadu</option>
                    <option value="SMA">SMA Terpadu</option>
                    <option value="Madin">Madrasah Diniyah</option>
                  </select>
                </div>
                <div>
                  <label class="block font-bold text-slate-700 mb-1">Jabatan / Mapel</label>
                  <input type="text" name="jabatan" id="edit-guru-jabatan" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900">
                </div>
              </div>

              <div>
                <label class="block font-bold text-slate-700 mb-1">Ganti Foto Guru (Upload File Baru)</label>
                <input type="file" name="edit_guru_foto_file" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-100 file:text-emerald-800 hover:file:bg-emerald-200 cursor-pointer border border-slate-200 rounded-xl p-1 bg-slate-50">
                <input type="text" name="edit_guru_foto_url" id="edit-guru-url" placeholder="Atau paste URL / path foto..." class="w-full mt-1.5 bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-slate-700 text-xs">
              </div>

              <div class="pt-3 border-t flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('modal-edit-guru').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 font-bold">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold shadow-md">Simpan Perubahan</button>
              </div>
            </form>
          </div>
        </div>

        <script>
          function filterKategoriGuru(cat) {
            const buttons = document.querySelectorAll('.btn-filter-guru');
            buttons.forEach(b => {
              if (b.dataset.cat === cat) {
                b.className = 'btn-filter-guru px-3 py-1.5 rounded-lg font-bold bg-emerald-700 text-white';
              } else {
                b.className = 'btn-filter-guru px-3 py-1.5 rounded-lg font-bold bg-slate-100 text-slate-700 hover:bg-slate-200';
              }
            });

            const cards = document.querySelectorAll('.guru-card');
            cards.forEach(c => {
              if (cat === 'all' || c.dataset.kategori === cat) {
                c.classList.remove('hidden');
              } else {
                c.classList.add('hidden');
              }
            });
          }

          function openEditGuruModal(guru) {
            document.getElementById('edit-guru-id').value = guru.id || '';
            document.getElementById('edit-guru-nama').value = guru.nama || '';
            document.getElementById('edit-guru-kategori').value = guru.kategori || 'SMP';
            document.getElementById('edit-guru-jabatan').value = guru.jabatan || '';
            document.getElementById('edit-guru-url').value = guru.foto || '';
            document.getElementById('edit-guru-photoname').textContent = guru.foto || 'Default Avatar';

            let thumb = guru.foto || '';
            if (!thumb) thumb = '../images/avatar-guru-putra.svg';
            else if (!thumb.startsWith('http://') && !thumb.startsWith('https://')) {
              thumb = '../' + thumb.replace(/^\//, '');
            }
            document.getElementById('edit-guru-thumb').src = thumb;

            document.getElementById('modal-edit-guru').classList.remove('hidden');
          }
        </script>
      <?php endif; ?>

      <!-- TAB PROFIL & VISI MISI -->
      <?php if ($active_tab === 'profil'): ?>
        <form method="POST" action="pengaturan-web.php?tab=profil" class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 space-y-5 text-xs">
          <input type="hidden" name="action" value="update_profil">
          <h2 class="text-base font-black text-slate-900 flex items-center space-x-2">
            <i class="fas fa-bullseye text-cyan-600"></i>
            <span>Visi, Misi & Panca Jiwa Pesantren</span>
          </h2>

          <div>
            <label class="block font-bold text-slate-700 mb-1">Visi Utama Pesantren</label>
            <textarea name="visi" rows="3" class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-slate-900"><?php echo htmlspecialchars($profil['visi'] ?? ''); ?></textarea>
          </div>

          <div>
            <label class="block font-bold text-slate-700 mb-1">Misi Pesantren (Satu baris untuk setiap poin misi)</label>
            <textarea name="misi" rows="5" class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-slate-900 leading-relaxed"><?php 
              $misi_arr = $profil['misi'] ?? [];
              echo htmlspecialchars(implode("\n", $misi_arr)); 
            ?></textarea>
          </div>

          <div>
            <label class="block font-bold text-slate-700 mb-1">Panca Jiwa Pondok (Satu baris untuk setiap jiwa)</label>
            <textarea name="panca_jiwa" rows="4" class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-slate-900 leading-relaxed"><?php 
              $pj_arr = $profil['panca_jiwa'] ?? [];
              echo htmlspecialchars(implode("\n", $pj_arr)); 
            ?></textarea>
          </div>

          <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-md">Simpan Profil & Visi Misi</button>
        </form>
      <?php endif; ?>

      <!-- TAB PENDIDIKAN & EKSTRAKURIKULER -->
      <?php if ($active_tab === 'pendidikan'): 
        $pendidikanCfg = $data['profil']['pendidikan'] ?? [];
        $formalItems = $pendidikanCfg['formal'] ?? [];
        $smpData = null;
        $smaData = null;
        foreach ($formalItems as $fi) {
            if (($fi['id'] ?? '') === 'smp') $smpData = $fi;
            if (($fi['id'] ?? '') === 'sma') $smaData = $fi;
        }
        if (!$smpData) $smpData = $formalItems[0] ?? [];
        if (!$smaData) $smaData = $formalItems[1] ?? [];

        $nonFormalItems = $pendidikanCfg['non_formal'] ?? [];
        $madinData = $nonFormalItems[0] ?? [];

        $ekskulItems = $pendidikanCfg['ekstrakurikuler'] ?? [];
        $karateData = null;
        $hadrohData = null;
        foreach ($ekskulItems as $ei) {
            if (($ei['id'] ?? '') === 'karate') $karateData = $ei;
            if (($ei['id'] ?? '') === 'hadroh') $hadrohData = $ei;
        }
        if (!$karateData) $karateData = $ekskulItems[0] ?? [];
        if (!$hadrohData) $hadrohData = $ekskulItems[1] ?? [];
      ?>
        <form method="POST" action="pengaturan-web.php?tab=pendidikan" enctype="multipart/form-data" class="bg-white p-6 sm:p-8 rounded-3xl shadow-sm border border-slate-200 space-y-8 text-xs">
          <input type="hidden" name="action" value="update_pendidikan">

          <!-- Header Tab -->
          <div class="border-b pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
              <h2 class="text-lg font-black text-slate-900 flex items-center space-x-2">
                <span class="w-8 h-8 rounded-xl bg-teal-100 text-teal-800 flex items-center justify-center text-sm">
                  <i class="fas fa-graduation-cap"></i>
                </span>
                <span>Pengaturan Program Pendidikan &amp; Ekstrakurikuler</span>
              </h2>
              <p class="text-slate-500 text-xs mt-1">Kelola data kurikulum, deskripsi, dan logo resmi Pendidikan Formal (SMP, SMA), Non-Formal (Madin), serta Ekstrakurikuler (Karate, Hadroh).</p>
            </div>
            <a href="../index.php#profil-pendidikan" target="_blank" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs flex items-center space-x-2 transition self-start sm:self-auto shrink-0 border border-slate-300">
              <i class="fas fa-external-link-alt text-amber-500"></i>
              <span>Lihat di Web Publik</span>
            </a>
          </div>

          <!-- ================= SECTION 1: PENDIDIKAN FORMAL (SMP & SMA) ================= -->
          <div class="space-y-6">
            <div class="flex items-center space-x-2 text-slate-900 border-b pb-2">
              <i class="fas fa-school text-amber-500 text-base"></i>
              <h3 class="text-sm sm:text-base font-black">1. Pendidikan Formal (SMP &amp; SMA)</h3>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
              
              <!-- KARTU SMP -->
              <div class="p-5 rounded-2xl bg-slate-50 border-2 border-emerald-500/30 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                  <div class="flex items-center space-x-3">
                    <div class="w-14 h-14 rounded-xl p-1 bg-white border border-emerald-400/50 flex items-center justify-center shrink-0 shadow-sm">
                      <img src="<?php echo htmlspecialchars(render_site_img($smpData['logo'] ?? '', 'images/logo-smp.svg')); ?>" alt="Logo SMP" class="w-full h-full object-contain">
                    </div>
                    <div>
                      <h4 class="text-sm font-black text-slate-900">Jenjang SMP</h4>
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">Pendidikan Formal</span>
                    </div>
                  </div>
                </div>

                <div class="space-y-3">
                  <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Lembaga SMP</label>
                    <input type="text" name="smp_nama" value="<?php echo htmlspecialchars($smpData['nama'] ?? 'SMP Miftahul Arifin'); ?>" required class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold">
                  </div>

                  <div class="grid grid-cols-2 gap-3">
                    <div>
                      <label class="block font-bold text-slate-700 mb-1">Status Akreditasi</label>
                      <input type="text" name="smp_akreditasi" value="<?php echo htmlspecialchars($smpData['akreditasi'] ?? 'Terakreditasi A'); ?>" placeholder="Terakreditasi A" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800">
                    </div>
                    <div>
                      <label class="block font-bold text-slate-700 mb-1">Jenjang Keterangan</label>
                      <input type="text" name="smp_jenjang" value="<?php echo htmlspecialchars($smpData['jenjang'] ?? 'Pendidikan Menengah Pertama (Formal)'); ?>" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800">
                    </div>
                  </div>

                  <div>
                    <label class="block font-bold text-slate-700 mb-1">Logo Resmi SMP (Upload File Baru)</label>
                    <input type="file" name="smp_logo_file" accept="image/*,.svg" class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-100 file:text-emerald-800 hover:file:bg-emerald-200 cursor-pointer border border-slate-300 rounded-xl p-1 bg-white">
                  </div>

                  <div>
                    <label class="block font-bold text-slate-600 mb-1">Atau Path / URL Logo SMP</label>
                    <input type="text" name="smp_logo_url" value="<?php echo htmlspecialchars($smpData['logo'] ?? 'images/logo-smp.svg'); ?>" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-1.5 text-slate-800 font-mono text-[11px]">
                  </div>

                  <div>
                    <label class="block font-bold text-slate-700 mb-1">Kurikulum Pembelajaran</label>
                    <input type="text" name="smp_kurikulum" value="<?php echo htmlspecialchars($smpData['kurikulum'] ?? 'Kurikulum Merdeka Terintegrasi Pesantren'); ?>" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800">
                  </div>

                  <div>
                    <label class="block font-bold text-slate-700 mb-1">Fasilitas Penunjang</label>
                    <input type="text" name="smp_fasilitas" value="<?php echo htmlspecialchars($smpData['fasilitas'] ?? 'Laboratorium Komputer, Perpustakaan, Ruang Kelas Multimedia, Asrama Santri Terpadu'); ?>" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800">
                  </div>

                  <div>
                    <label class="block font-bold text-slate-700 mb-1">Keunggulan Lulusan</label>
                    <input type="text" name="smp_keunggulan" value="<?php echo htmlspecialchars($smpData['keunggulan'] ?? 'Lulusan menguasai kompetensi akademik sains umum sekaligus hafal Al-Qur\'an dan dasar tata bahasa Arab.'); ?>" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800">
                  </div>

                  <div>
                    <label class="block font-bold text-slate-700 mb-1">Deskripsi Profil SMP</label>
                    <textarea name="smp_deskripsi" rows="3" class="w-full bg-white border border-slate-300 rounded-xl p-3 text-slate-800 leading-relaxed"><?php echo htmlspecialchars($smpData['deskripsi'] ?? ''); ?></textarea>
                  </div>
                </div>
              </div>

              <!-- KARTU SMA -->
              <div class="p-5 rounded-2xl bg-slate-50 border-2 border-emerald-500/30 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                  <div class="flex items-center space-x-3">
                    <div class="w-14 h-14 rounded-xl p-1 bg-white border border-emerald-400/50 flex items-center justify-center shrink-0 shadow-sm">
                      <img src="<?php echo htmlspecialchars(render_site_img($smaData['logo'] ?? '', 'images/logo-sma.svg')); ?>" alt="Logo SMA" class="w-full h-full object-contain">
                    </div>
                    <div>
                      <h4 class="text-sm font-black text-slate-900">Jenjang SMA</h4>
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">Pendidikan Formal</span>
                    </div>
                  </div>
                </div>

                <div class="space-y-3">
                  <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Lembaga SMA</label>
                    <input type="text" name="sma_nama" value="<?php echo htmlspecialchars($smaData['nama'] ?? 'SMA Miftahul Arifin'); ?>" required class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold">
                  </div>

                  <div class="grid grid-cols-2 gap-3">
                    <div>
                      <label class="block font-bold text-slate-700 mb-1">Status Akreditasi</label>
                      <input type="text" name="sma_akreditasi" value="<?php echo htmlspecialchars($smaData['akreditasi'] ?? 'Terakreditasi A'); ?>" placeholder="Terakreditasi A" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800">
                    </div>
                    <div>
                      <label class="block font-bold text-slate-700 mb-1">Jenjang Keterangan</label>
                      <input type="text" name="sma_jenjang" value="<?php echo htmlspecialchars($smaData['jenjang'] ?? 'Pendidikan Menengah Atas (Formal)'); ?>" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800">
                    </div>
                  </div>

                  <div>
                    <label class="block font-bold text-slate-700 mb-1">Logo Resmi SMA (Upload File Baru)</label>
                    <input type="file" name="sma_logo_file" accept="image/*,.svg" class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-100 file:text-emerald-800 hover:file:bg-emerald-200 cursor-pointer border border-slate-300 rounded-xl p-1 bg-white">
                  </div>

                  <div>
                    <label class="block font-bold text-slate-600 mb-1">Atau Path / URL Logo SMA</label>
                    <input type="text" name="sma_logo_url" value="<?php echo htmlspecialchars($smaData['logo'] ?? 'images/logo-sma.svg'); ?>" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-1.5 text-slate-800 font-mono text-[11px]">
                  </div>

                  <div>
                    <label class="block font-bold text-slate-700 mb-1">Kurikulum Pembelajaran</label>
                    <input type="text" name="sma_kurikulum" value="<?php echo htmlspecialchars($smaData['kurikulum'] ?? 'Kurikulum Nasional (Kemendikbud) Berbasis Karakter & Riset'); ?>" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800">
                  </div>

                  <div>
                    <label class="block font-bold text-slate-700 mb-1">Fasilitas Penunjang</label>
                    <input type="text" name="sma_fasilitas" value="<?php echo htmlspecialchars($smaData['fasilitas'] ?? 'Lab IPA Terpadu, Laboratorium Komputer & Bahasa, Sarana Kewirausahaan Santri'); ?>" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800">
                  </div>

                  <div>
                    <label class="block font-bold text-slate-700 mb-1">Keunggulan Lulusan</label>
                    <input type="text" name="sma_keunggulan" value="<?php echo htmlspecialchars($smaData['keunggulan'] ?? 'Bimbingan intensif persiapan masuk PTN dan seleksi beasiswa kuliah ke Timur Tengah.'); ?>" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800">
                  </div>

                  <div>
                    <label class="block font-bold text-slate-700 mb-1">Deskripsi Profil SMA</label>
                    <textarea name="sma_deskripsi" rows="3" class="w-full bg-white border border-slate-300 rounded-xl p-3 text-slate-800 leading-relaxed"><?php echo htmlspecialchars($smaData['deskripsi'] ?? ''); ?></textarea>
                  </div>
                </div>
              </div>

            </div>
          </div>

          <!-- ================= SECTION 2: PENDIDIKAN NON-FORMAL (MADIN) ================= -->
          <div class="space-y-6 pt-4 border-t">
            <div class="flex items-center space-x-2 text-slate-900 border-b pb-2">
              <i class="fas fa-quran text-emerald-600 text-base"></i>
              <h3 class="text-sm sm:text-base font-black">2. Pendidikan Non-Formal (Madrasah Diniyah / MADIN)</h3>
            </div>

            <div class="p-6 rounded-2xl bg-slate-50 border-2 border-amber-400/40 space-y-4">
              <div class="flex items-center space-x-4 pb-4 border-b border-slate-200">
                <div class="w-16 h-16 rounded-2xl p-1.5 bg-white border-2 border-amber-400 flex items-center justify-center shrink-0 shadow-md">
                  <img src="<?php echo htmlspecialchars(render_site_img($madinData['logo'] ?? '', 'images/logo-madin.svg')); ?>" alt="Logo MADIN" class="w-full h-full object-contain">
                </div>
                <div>
                  <h4 class="text-base font-black text-slate-900">Madrasah Diniyah Takmiliyah (MADIN)</h4>
                  <p class="text-xs text-slate-500">Pendidikan salafiyah kitab kuning berjenjang (Ula, Wustho, Ulya) di bawah naungan Kemenag RI</p>
                </div>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <label class="block font-bold text-slate-700 mb-1">Nama Lembaga MADIN</label>
                  <input type="text" name="madin_nama" value="<?php echo htmlspecialchars($madinData['nama'] ?? 'Madrasah Diniyah (MADIN) Takmiliyah'); ?>" required class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold">
                </div>
                <div>
                  <label class="block font-bold text-slate-700 mb-1">Kategori / Jenjang</label>
                  <input type="text" name="madin_jenjang" value="<?php echo htmlspecialchars($madinData['jenjang'] ?? 'Pendidikan Keagamaan Islam Non-Formal'); ?>" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800">
                </div>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <label class="block font-bold text-slate-700 mb-1">Logo Resmi MADIN (Upload Gambar Baru)</label>
                  <input type="file" name="madin_logo_file" accept="image/*,.svg" class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-100 file:text-emerald-800 hover:file:bg-emerald-200 cursor-pointer border border-slate-300 rounded-xl p-1 bg-white">
                </div>
                <div>
                  <label class="block font-bold text-slate-600 mb-1">Atau Path / URL Logo MADIN</label>
                  <input type="text" name="madin_logo_url" value="<?php echo htmlspecialchars($madinData['logo'] ?? 'images/logo-madin.svg'); ?>" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800 font-mono text-[11px]">
                </div>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <label class="block font-bold text-slate-700 mb-1">Tingkatan Jenjang Kelas</label>
                  <input type="text" name="madin_jenjang_kelas" value="<?php echo htmlspecialchars($madinData['jenjang_kelas'] ?? 'Madin Ula (Kelas 1 - 3), Madin Wustho (Kelas 1 - 3), Madin Ulya (Kelas 1 - 2)'); ?>" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800">
                </div>
                <div>
                  <label class="block font-bold text-slate-700 mb-1">Kurikulum Salafiyah</label>
                  <input type="text" name="madin_kurikulum" value="<?php echo htmlspecialchars($madinData['kurikulum'] ?? 'Kurikulum Salafiyah Pesantren (Kemenag RI)'); ?>" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800">
                </div>
              </div>

              <div>
                <label class="block font-bold text-slate-700 mb-1">Daftar Kitab Kuning Inti (Rujukan Utama)</label>
                <input type="text" name="madin_kitab_inti" value="<?php echo htmlspecialchars($madinData['kitab_inti'] ?? 'Al-Ajurrumiyyah, Al-Amtsilah At-Tashrifiyyah, Al-Imrithi, Alfiyah Ibnu Malik, Fathul Qorib Al-Mujib, Fathul Mu\'in'); ?>" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800 font-mono text-xs">
              </div>

              <div>
                <label class="block font-bold text-slate-700 mb-1">Deskripsi Lengkap MADIN</label>
                <textarea name="madin_deskripsi" rows="3" class="w-full bg-white border border-slate-300 rounded-xl p-3 text-slate-800 leading-relaxed"><?php echo htmlspecialchars($madinData['deskripsi'] ?? ''); ?></textarea>
              </div>

              <div>
                <label class="block font-bold text-slate-700 mb-1">Metode &amp; Keunggulan Pembelajaran</label>
                <input type="text" name="madin_keunggulan" value="<?php echo htmlspecialchars($madinData['keunggulan'] ?? 'Pembelajaran intensif dengan metode Sorogan, Bandongan, dan Musyawarah Bahtsul Masa\'il Fiqhiyyah.'); ?>" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800">
              </div>
            </div>
          </div>

          <!-- ================= SECTION 3: EKSTRAKURIKULER (KARATE & HADROH) ================= -->
          <div class="space-y-6 pt-4 border-t">
            <div class="flex items-center space-x-2 text-slate-900 border-b pb-2">
              <i class="fas fa-star text-purple-600 text-base"></i>
              <h3 class="text-sm sm:text-base font-black">3. Ekstrakurikuler (Karate &amp; Seni Hadroh)</h3>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

              <!-- KARTU EKSKUL KARATE -->
              <div class="p-5 rounded-2xl bg-slate-50 border-2 border-red-500/30 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                  <div class="flex items-center space-x-3">
                    <div class="w-14 h-14 rounded-xl p-1 bg-white border border-red-400/50 flex items-center justify-center shrink-0 shadow-sm">
                      <img src="<?php echo htmlspecialchars(render_site_img($karateData['logo'] ?? '', 'images/ekskul-karate.svg')); ?>" alt="Logo Karate" class="w-full h-full object-contain">
                    </div>
                    <div>
                      <h4 class="text-sm font-black text-slate-900">Karate (Bela Diri)</h4>
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-800 border border-red-300">Bela Diri Santri</span>
                    </div>
                  </div>
                </div>

                <div class="space-y-3">
                  <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Kegiatan</label>
                    <input type="text" name="karate_nama" value="<?php echo htmlspecialchars($karateData['nama'] ?? 'Karate-Do (Seni Bela Diri Santri)'); ?>" required class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold">
                  </div>

                  <div>
                    <label class="block font-bold text-slate-700 mb-1">Kategori Kegiatan</label>
                    <input type="text" name="karate_kategori" value="<?php echo htmlspecialchars($karateData['kategori'] ?? 'Olahraga & Seni Bela Diri'); ?>" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800">
                  </div>

                  <div>
                    <label class="block font-bold text-slate-700 mb-1">Logo / Lambang Karate (Upload Baru)</label>
                    <input type="file" name="karate_logo_file" accept="image/*,.svg" class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-100 file:text-emerald-800 hover:file:bg-emerald-200 cursor-pointer border border-slate-300 rounded-xl p-1 bg-white">
                  </div>

                  <div>
                    <label class="block font-bold text-slate-600 mb-1">Atau Path / URL Logo Karate</label>
                    <input type="text" name="karate_logo_url" value="<?php echo htmlspecialchars($karateData['logo'] ?? 'images/ekskul-karate.svg'); ?>" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-1.5 text-slate-800 font-mono text-[11px]">
                  </div>

                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                      <label class="block font-bold text-slate-700 mb-1">Jadwal Latihan</label>
                      <input type="text" name="karate_jadwal" value="<?php echo htmlspecialchars($karateData['jadwal'] ?? 'Selasa & Jumat (Sore Pukul 15.30 - 17.00 WIB)'); ?>" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800">
                    </div>
                    <div>
                      <label class="block font-bold text-slate-700 mb-1">Pembina / Pelatih</label>
                      <input type="text" name="karate_pembina" value="<?php echo htmlspecialchars($karateData['pembina'] ?? 'Instruktur Sabuk Hitam Bersertifikat FORKI'); ?>" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800">
                    </div>
                  </div>

                  <div>
                    <label class="block font-bold text-slate-700 mb-1">Deskripsi Kegiatan Karate</label>
                    <textarea name="karate_deskripsi" rows="3" class="w-full bg-white border border-slate-300 rounded-xl p-3 text-slate-800 leading-relaxed"><?php echo htmlspecialchars($karateData['deskripsi'] ?? ''); ?></textarea>
                  </div>
                </div>
              </div>

              <!-- KARTU EKSKUL SENI HADROH -->
              <div class="p-5 rounded-2xl bg-slate-50 border-2 border-purple-500/30 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                  <div class="flex items-center space-x-3">
                    <div class="w-14 h-14 rounded-xl p-1 bg-white border border-purple-400/50 flex items-center justify-center shrink-0 shadow-sm">
                      <img src="<?php echo htmlspecialchars(render_site_img($hadrohData['logo'] ?? '', 'images/ekskul-hadroh.svg')); ?>" alt="Logo Hadroh" class="w-full h-full object-contain">
                    </div>
                    <div>
                      <h4 class="text-sm font-black text-slate-900">Seni Hadroh</h4>
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-800 border border-purple-300">Seni Musik Islami</span>
                    </div>
                  </div>
                </div>

                <div class="space-y-3">
                  <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Kegiatan</label>
                    <input type="text" name="hadroh_nama" value="<?php echo htmlspecialchars($hadrohData['nama'] ?? 'Seni Hadroh & Sholawat Al-Banjari'); ?>" required class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold">
                  </div>

                  <div>
                    <label class="block font-bold text-slate-700 mb-1">Kategori Kegiatan</label>
                    <input type="text" name="hadroh_kategori" value="<?php echo htmlspecialchars($hadrohData['kategori'] ?? 'Seni Musik Tradisional Islam'); ?>" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800">
                  </div>

                  <div>
                    <label class="block font-bold text-slate-700 mb-1">Logo / Lambang Hadroh (Upload Baru)</label>
                    <input type="file" name="hadroh_logo_file" accept="image/*,.svg" class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-100 file:text-emerald-800 hover:file:bg-emerald-200 cursor-pointer border border-slate-300 rounded-xl p-1 bg-white">
                  </div>

                  <div>
                    <label class="block font-bold text-slate-600 mb-1">Atau Path / URL Logo Hadroh</label>
                    <input type="text" name="hadroh_logo_url" value="<?php echo htmlspecialchars($hadrohData['logo'] ?? 'images/ekskul-hadroh.svg'); ?>" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-1.5 text-slate-800 font-mono text-[11px]">
                  </div>

                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                      <label class="block font-bold text-slate-700 mb-1">Jadwal Latihan</label>
                      <input type="text" name="hadroh_jadwal" value="<?php echo htmlspecialchars($hadrohData['jadwal'] ?? 'Kamis Malam & Ahad (Pukul 19.30 - 21.00 WIB)'); ?>" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800">
                    </div>
                    <div>
                      <label class="block font-bold text-slate-700 mb-1">Pembina / Pelatih</label>
                      <input type="text" name="hadroh_pembina" value="<?php echo htmlspecialchars($hadrohData['pembina'] ?? 'Ustadz Pembina Seni Hadroh Santri Miftahul Arifin'); ?>" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800">
                    </div>
                  </div>

                  <div>
                    <label class="block font-bold text-slate-700 mb-1">Deskripsi Kegiatan Hadroh</label>
                    <textarea name="hadroh_deskripsi" rows="3" class="w-full bg-white border border-slate-300 rounded-xl p-3 text-slate-800 leading-relaxed"><?php echo htmlspecialchars($hadrohData['deskripsi'] ?? ''); ?></textarea>
                  </div>
                </div>
              </div>

            </div>
          </div>

          <!-- Bottom Submit Action -->
          <div class="pt-6 border-t flex flex-col sm:flex-row items-center justify-between gap-4">
            <p class="text-xs text-slate-500 italic">Perubahan akan langsung tampil di halaman depan website pada bagian Profil &gt; Program Pendidikan.</p>
            <button type="submit" class="w-full sm:w-auto px-8 py-3 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-500 hover:from-emerald-500 hover:to-teal-400 text-white font-black text-sm shadow-lg shadow-emerald-600/30 transition flex items-center justify-center space-x-2">
              <i class="fas fa-save"></i>
              <span>Simpan Seluruh Pengaturan Pendidikan &amp; Ekskul</span>
            </button>
          </div>
        </form>
      <?php endif; ?>

      <!-- TAB STATISTIK -->
      <?php if ($active_tab === 'statistik'): ?>
        <form method="POST" action="pengaturan-web.php?tab=statistik" class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 space-y-4 text-xs">
          <input type="hidden" name="action" value="update_statistik">
          <h2 class="text-base font-black text-slate-900 flex items-center space-x-2">
            <i class="fas fa-chart-line text-yellow-500"></i>
            <span>Statistik Ringkasan Pesantren</span>
          </h2>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block font-bold text-slate-700 mb-1">Total Santri (Contoh: 850+)</label>
              <input type="text" name="total_santri" value="<?php echo htmlspecialchars($statistik['total_santri'] ?? '850+'); ?>" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900">
            </div>
            <div>
              <label class="block font-bold text-slate-700 mb-1">Total Dewan Asatidz / Guru (Contoh: 45+)</label>
              <input type="text" name="total_asatidz" value="<?php echo htmlspecialchars($statistik['total_asatidz'] ?? '45+'); ?>" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900">
            </div>
            <div>
              <label class="block font-bold text-slate-700 mb-1">Sanad Keilmuan (Contoh: Bersambung)</label>
              <input type="text" name="sanad" value="<?php echo htmlspecialchars($statistik['sanad'] ?? 'Bersambung'); ?>" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900">
            </div>
            <div>
              <label class="block font-bold text-slate-700 mb-1">Layanan Pondok (Contoh: 24 Jam)</label>
              <input type="text" name="layanan" value="<?php echo htmlspecialchars($statistik['layanan'] ?? '24 Jam'); ?>" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900">
            </div>
          </div>

          <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-md">Simpan Data Statistik</button>
        </form>
      <?php endif; ?>

      <!-- TAB BERITA & AGENDA -->
      <?php if ($active_tab === 'berita'): ?>
        <div class="space-y-6">
          <form method="POST" action="pengaturan-web.php?tab=berita" enctype="multipart/form-data" class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 space-y-4 text-xs">
            <input type="hidden" name="action" value="add_berita">
            <h2 class="text-base font-black text-slate-900 flex items-center space-x-2">
              <i class="far fa-newspaper text-rose-500"></i>
              <span>Tambah Berita / Agenda Baru</span>
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block font-bold text-slate-700 mb-1">Judul Berita</label>
                <input type="text" name="judul" required placeholder="Contoh: Pembukaan PSB Tahun Ajaran Baru" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold">
              </div>
              <div class="grid grid-cols-2 gap-2">
                <div>
                  <label class="block font-bold text-slate-700 mb-1">Kategori / Badge</label>
                  <select name="badge" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold">
                    <option value="Agenda">Agenda</option>
                    <option value="Agenda Utama">Agenda Utama</option>
                    <option value="Kajian">Kajian</option>
                    <option value="Pendaftaran">Pendaftaran</option>
                    <option value="Akademik">Akademik</option>
                    <option value="Prestasi">Prestasi</option>
                    <option value="Pondok">Pondok</option>
                  </select>
                </div>
                <div>
                  <label class="block font-bold text-slate-700 mb-1">Tanggal & Keterangan</label>
                  <input type="text" name="tanggal" value="<?php echo date('d M Y'); ?>" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900">
                </div>
              </div>
            </div>

            <!-- Upload Foto Berita / Banner -->
            <div class="p-4 bg-rose-50/70 rounded-2xl border-2 border-dashed border-rose-300">
              <label class="block font-bold text-rose-950 mb-1 flex items-center space-x-2 text-xs">
                <span class="w-6 h-6 rounded-full bg-rose-600 text-white flex items-center justify-center text-xs font-bold shadow-sm">
                  <i class="fas fa-camera text-[10px]"></i>
                </span>
                <span>Foto / Gambar Sampul Berita & Agenda (Wajib atau Opsional)</span>
              </label>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-2">
                <div>
                  <input type="file" name="berita_foto_file" accept="image/*" class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-rose-600 file:text-white hover:file:bg-rose-700 cursor-pointer border border-slate-300 rounded-xl p-1 bg-white">
                  <span class="text-[10px] text-slate-500 mt-1 block">Pilih file gambar (JPG, PNG, WebP) dari laptop/HP Anda.</span>
                </div>
                <div>
                  <input type="text" name="berita_foto_url" placeholder="Atau paste link URL / path foto..." class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800 text-xs">
                  <span class="text-[10px] text-slate-500 mt-1 block">Bisa juga menggunakan link gambar eksternal.</span>
                </div>
              </div>
            </div>

            <div>
              <label class="block font-bold text-slate-700 mb-1">Teks Kaligrafi / Arab (Opsional)</label>
              <input type="text" name="arabic" placeholder="Contoh: احتفال المولد النبوي" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-arabic text-right">
            </div>

            <div>
              <label class="block font-bold text-slate-700 mb-1">Ringkasan / Isi Berita</label>
              <textarea name="ringkasan" rows="3" required placeholder="Tuliskan isi ringkasan berita atau pengumuman..." class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-slate-900 leading-relaxed"></textarea>
            </div>

            <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-md flex items-center space-x-1.5">
              <i class="fas fa-paper-plane"></i>
              <span>Terbitkan Berita</span>
            </button>
          </form>

          <!-- Daftar Berita Yang Sudah Ada -->
          <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 text-xs">
            <h3 class="text-sm font-bold text-slate-900 mb-4 flex items-center justify-between">
              <span>Daftar Berita & Agenda Terbit (<?php echo count($berita); ?>)</span>
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <?php foreach ($berita as $b): ?>
                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 flex flex-col justify-between space-y-3">
                  <div class="flex items-start space-x-3">
                    <?php if (!empty($b['foto'])): ?>
                      <div class="w-16 h-16 rounded-xl overflow-hidden bg-slate-200 border border-slate-300 flex-shrink-0">
                        <img src="<?php echo htmlspecialchars(render_thumb($b['foto'])); ?>" alt="Foto Berita" class="w-full h-full object-cover">
                      </div>
                    <?php else: ?>
                      <div class="w-12 h-12 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-lg flex-shrink-0">
                        <i class="far fa-newspaper"></i>
                      </div>
                    <?php endif; ?>
                    <div class="flex-1 min-w-0">
                      <div class="flex items-center space-x-2 mb-1">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-700"><?php echo htmlspecialchars($b['badge']); ?></span>
                        <span class="text-slate-400 text-[10px] truncate"><?php echo htmlspecialchars($b['tanggal']); ?></span>
                      </div>
                      <h4 class="font-bold text-slate-900 text-sm truncate"><?php echo htmlspecialchars($b['judul']); ?></h4>
                      <p class="text-slate-500 line-clamp-2 mt-0.5 leading-snug"><?php echo htmlspecialchars($b['ringkasan']); ?></p>
                    </div>
                  </div>

                  <div class="pt-2 border-t border-slate-200 flex items-center justify-end space-x-2">
                    <button type="button" onclick='openEditBeritaModal(<?php echo json_encode($b); ?>)' class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-700 font-bold border border-amber-200 flex items-center space-x-1">
                      <i class="fas fa-edit text-[10px]"></i>
                      <span>Edit</span>
                    </button>
                    <form method="POST" action="pengaturan-web.php?tab=berita" onsubmit="return confirm('Hapus berita ini?')">
                      <input type="hidden" name="action" value="delete_berita">
                      <input type="hidden" name="id" value="<?php echo htmlspecialchars($b['id']); ?>">
                      <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold border border-rose-200 flex items-center space-x-1">
                        <i class="fas fa-trash-alt text-[10px]"></i>
                        <span>Hapus</span>
                      </button>
                    </form>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <!-- MODAL EDIT BERITA -->
        <div id="modal-edit-berita" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
          <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 text-xs">
            <div class="flex items-center justify-between pb-3 border-b mb-4">
              <h3 class="text-sm font-bold text-slate-900 flex items-center space-x-2">
                <i class="fas fa-edit text-amber-500"></i>
                <span>Edit Berita / Agenda</span>
              </h3>
              <button onclick="document.getElementById('modal-edit-berita').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 text-sm"><i class="fas fa-times"></i></button>
            </div>
            <form method="POST" action="pengaturan-web.php?tab=berita" enctype="multipart/form-data" class="space-y-4">
              <input type="hidden" name="action" value="edit_berita">
              <input type="hidden" name="id" id="edit-berita-id">
              
              <div>
                <label class="block font-bold text-slate-700 mb-1">Judul Berita</label>
                <input type="text" name="judul" id="edit-berita-judul" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold">
              </div>

              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block font-bold text-slate-700 mb-1">Kategori / Badge</label>
                  <select name="badge" id="edit-berita-badge" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold">
                    <option value="Agenda">Agenda</option>
                    <option value="Agenda Utama">Agenda Utama</option>
                    <option value="Kajian">Kajian</option>
                    <option value="Pendaftaran">Pendaftaran</option>
                    <option value="Akademik">Akademik</option>
                    <option value="Prestasi">Prestasi</option>
                    <option value="Pondok">Pondok</option>
                  </select>
                </div>
                <div>
                  <label class="block font-bold text-slate-700 mb-1">Tanggal</label>
                  <input type="text" name="tanggal" id="edit-berita-tanggal" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900">
                </div>
              </div>

              <div>
                <label class="block font-bold text-slate-700 mb-1">Ganti Foto Sampul (Upload File)</label>
                <input type="file" name="edit_berita_foto_file" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-rose-100 file:text-rose-800 hover:file:bg-rose-200 cursor-pointer border border-slate-200 rounded-xl p-1 bg-slate-50">
                <input type="text" name="edit_berita_foto_url" id="edit-berita-foto-url" placeholder="Atau paste link URL / path foto..." class="w-full mt-1.5 bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-slate-700 text-xs">
              </div>

              <div>
                <label class="block font-bold text-slate-700 mb-1">Teks Kaligrafi / Arab (Opsional)</label>
                <input type="text" name="arabic" id="edit-berita-arabic" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-arabic text-right">
              </div>

              <div>
                <label class="block font-bold text-slate-700 mb-1">Ringkasan / Isi Berita</label>
                <textarea name="ringkasan" id="edit-berita-ringkasan" rows="3" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-slate-900 leading-relaxed"></textarea>
              </div>

              <div class="pt-3 border-t flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('modal-edit-berita').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 font-bold">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold shadow-md">Simpan Perubahan</button>
              </div>
            </form>
          </div>
        </div>

        <script>
          function openEditBeritaModal(berita) {
            document.getElementById('edit-berita-id').value = berita.id || '';
            document.getElementById('edit-berita-judul').value = berita.judul || '';
            document.getElementById('edit-berita-badge').value = berita.badge || 'Agenda';
            document.getElementById('edit-berita-tanggal').value = berita.tanggal || '';
            document.getElementById('edit-berita-arabic').value = berita.arabic || '';
            document.getElementById('edit-berita-ringkasan').value = berita.ringkasan || '';
            document.getElementById('edit-berita-foto-url').value = berita.foto || '';
            document.getElementById('modal-edit-berita').classList.remove('hidden');
          }
        </script>
      <?php endif; ?>

      <!-- TAB GALERI DOKUMENTASI -->
      <?php if ($active_tab === 'galeri'): ?>
        <div class="space-y-6">
          <!-- FORM TAMBAH GALERI (FOTO & VIDEO) -->
          <form method="POST" action="pengaturan-web.php?tab=galeri" enctype="multipart/form-data" class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 space-y-4 text-xs">
            <input type="hidden" name="action" value="add_galeri">
            <div class="flex items-center justify-between pb-3 border-b">
              <h2 class="text-base font-black text-slate-900 flex items-center space-x-2">
                <i class="far fa-images text-indigo-500 text-lg"></i>
                <span>Tambah Dokumentasi Baru (Foto / Video)</span>
              </h2>
              <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 font-bold text-[10px]">YouTube • TikTok • Instagram • Foto</span>
            </div>

            <!-- Switcher Tipe: Foto vs Video -->
            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">
              <label class="block font-bold text-slate-700 mb-2">Pilih Tipe Dokumentasi:</label>
              <div class="flex flex-wrap items-center gap-3">
                <label class="flex items-center space-x-2 px-4 py-2 rounded-xl border border-slate-300 bg-white cursor-pointer font-bold text-slate-800 hover:border-emerald-500 shadow-sm transition">
                  <input type="radio" name="tipe" value="foto" checked onchange="toggleGaleriType('add', 'foto')" class="text-emerald-600 focus:ring-emerald-500">
                  <span class="flex items-center"><i class="far fa-image text-emerald-600 text-sm mr-1.5"></i> Foto Dokumentasi</span>
                </label>
                <label class="flex items-center space-x-2 px-4 py-2 rounded-xl border border-slate-300 bg-white cursor-pointer font-bold text-slate-800 hover:border-rose-500 shadow-sm transition">
                  <input type="radio" name="tipe" value="video" onchange="toggleGaleriType('add', 'video')" class="text-rose-600 focus:ring-rose-500">
                  <span class="flex items-center"><i class="fas fa-play-circle text-rose-600 text-sm mr-1.5"></i> Video (YouTube / TikTok / IG)</span>
                </label>
              </div>
            </div>

            <!-- Video Section (Only shown when Video is selected) -->
            <div id="add-video-fields" class="hidden space-y-3 p-4 bg-rose-50/40 border border-rose-200/60 rounded-xl">
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                  <label class="block font-bold text-slate-700 mb-1">Platform Video</label>
                  <select name="platform" id="add-video-platform" onchange="updateVideoPreview('add')" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold">
                    <option value="auto">🌐 Otomatis (Auto-Detect)</option>
                    <option value="youtube">🔴 YouTube (Video / Shorts)</option>
                    <option value="tiktok">⚫ TikTok</option>
                    <option value="instagram">🟣 Instagram (Reel / Post)</option>
                  </select>
                </div>
                <div class="sm:col-span-2">
                  <label class="block font-bold text-slate-700 mb-1">Link URL Video</label>
                  <input type="text" name="video_url" id="add-video-url" oninput="updateVideoPreview('add')" placeholder="Paste link YouTube (youtube.com / youtu.be), TikTok, atau Instagram disini..." class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-medium">
                  <p class="text-[10px] text-slate-500 mt-1">Contoh: https://youtu.be/xxx, https://www.tiktok.com/@.../video/xxx, https://www.instagram.com/reel/xxx/</p>
                </div>
              </div>

              <!-- Live Preview Box -->
              <div id="add-video-preview-box" class="hidden mt-3 p-3 bg-white border border-slate-200 rounded-xl">
                <div class="text-[11px] font-bold text-slate-700 mb-2 flex items-center justify-between">
                  <span><i class="fas fa-eye text-emerald-600 mr-1"></i> Preview Pemutar Video:</span>
                  <span id="add-video-badge" class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700">Platform</span>
                </div>
                <div class="relative aspect-video max-w-sm rounded-lg overflow-hidden bg-black flex items-center justify-center">
                  <iframe id="add-video-iframe" src="" class="w-full h-full border-0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                </div>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block font-bold text-slate-700 mb-1">Judul Dokumentasi</label>
                <input type="text" name="judul" required placeholder="Contoh: Kegiatan Pramuka Santri / Kajian Kitab" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold">
              </div>
              <div class="grid grid-cols-2 gap-2">
                <div>
                  <label class="block font-bold text-slate-700 mb-1">Kategori</label>
                  <select name="kategori" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold">
                    <option value="Kegiatan">Kegiatan Santri</option>
                    <option value="Fasilitas">Fasilitas Pesantren</option>
                    <option value="Pembelajaran">Pembelajaran / KBM</option>
                    <option value="Seni & Tradisi">Seni & Tradisi</option>
                    <option value="Asrama">Asrama & Kehidupan</option>
                  </select>
                </div>
                <div>
                  <label class="block font-bold text-slate-700 mb-1">Ikon FontAwesome</label>
                  <select name="icon" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900">
                    <option value="fas fa-play-circle">Video / Play</option>
                    <option value="fas fa-video">Kamera Video</option>
                    <option value="fas fa-image">Foto Umum</option>
                    <option value="fas fa-mosque">Masjid / Ibadah</option>
                    <option value="fas fa-book-reader">Kitab / Belajar</option>
                    <option value="fas fa-bed">Asrama</option>
                    <option value="fas fa-music">Hadrah / Sholawat</option>
                    <option value="fas fa-school">Sekolah Formal</option>
                    <option value="fas fa-graduation-cap">Wisuda / Alumni</option>
                  </select>
                </div>
              </div>
            </div>

            <div>
              <label id="add-foto-label" class="block font-bold text-slate-700 mb-1">Upload File Foto / Thumbnail (JPG, PNG, WebP)</label>
              <input type="file" name="galeri_foto_file" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-100 file:text-indigo-800 hover:file:bg-indigo-200 cursor-pointer border border-slate-200 rounded-xl p-1 bg-slate-50">
              <input type="text" name="galeri_foto_url" placeholder="Atau paste link URL / path gambar..." class="w-full mt-1.5 bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-slate-700 text-xs">
              <p class="text-[10px] text-slate-400 mt-1">*Untuk video YouTube, jika foto kosong maka thumbnail akan diambil otomatis dari YouTube.</p>
            </div>

            <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-md flex items-center space-x-1.5">
              <i class="fas fa-upload"></i>
              <span>Simpan ke Galeri</span>
            </button>
          </form>

          <!-- Grid Foto & Video Galeri Yang Ada -->
          <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 text-xs">
            <h3 class="text-sm font-bold text-slate-900 mb-4 flex items-center justify-between">
              <span>Daftar Galeri Web Publik (<?php echo count($galeri); ?> Item)</span>
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
              <?php foreach ($galeri as $g): ?>
                <?php 
                  $isVid = ($g['tipe'] ?? '') === 'video';
                  $plat = $g['platform'] ?? 'youtube';
                ?>
                <div class="rounded-2xl border border-slate-200 bg-slate-50 overflow-hidden shadow-sm flex flex-col justify-between group hover:shadow-md transition">
                  <div class="relative aspect-video bg-emerald-950 flex items-center justify-center overflow-hidden">
                    <?php if (!empty($g['foto'])): ?>
                      <img src="<?php echo htmlspecialchars(render_thumb($g['foto'])); ?>" alt="<?php echo htmlspecialchars($g['judul']); ?>" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                    <?php else: ?>
                      <div class="w-12 h-12 rounded-xl bg-white/10 text-amber-400 flex items-center justify-center text-xl">
                        <i class="<?php echo htmlspecialchars($g['icon'] ?? ($isVid ? 'fas fa-video' : 'fas fa-image')); ?>"></i>
                      </div>
                    <?php endif; ?>

                    <!-- Overlay Gradient -->
                    <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-black/30 pointer-events-none"></div>

                    <!-- Kategori Badge Top-Left -->
                    <span class="absolute top-2 left-2 px-2 py-0.5 rounded-md bg-black/60 backdrop-blur-sm text-white text-[10px] font-bold">
                      <?php echo htmlspecialchars($g['kategori']); ?>
                    </span>

                    <!-- Video Platform Badge Top-Right -->
                    <?php if ($isVid): ?>
                      <?php if ($plat === 'tiktok'): ?>
                        <span class="absolute top-2 right-2 px-2 py-0.5 rounded-md bg-black/90 text-white text-[10px] font-black flex items-center space-x-1 shadow">
                          <i class="fab fa-tiktok"></i>
                          <span>TikTok</span>
                        </span>
                      <?php elseif ($plat === 'instagram'): ?>
                        <span class="absolute top-2 right-2 px-2 py-0.5 rounded-md bg-gradient-to-r from-purple-600 to-pink-500 text-white text-[10px] font-black flex items-center space-x-1 shadow">
                          <i class="fab fa-instagram"></i>
                          <span>Instagram</span>
                        </span>
                      <?php else: ?>
                        <span class="absolute top-2 right-2 px-2 py-0.5 rounded-md bg-red-600 text-white text-[10px] font-black flex items-center space-x-1 shadow">
                          <i class="fab fa-youtube"></i>
                          <span>YouTube</span>
                        </span>
                      <?php endif; ?>

                      <!-- Center Play Icon -->
                      <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                        <span class="w-9 h-9 rounded-full bg-white/90 text-slate-900 flex items-center justify-center text-sm shadow-lg group-hover:scale-110 transition duration-300">
                          <i class="fas fa-play ml-0.5"></i>
                        </span>
                      </div>
                    <?php else: ?>
                      <span class="absolute top-2 right-2 px-2 py-0.5 rounded-md bg-emerald-600/90 text-white text-[10px] font-bold flex items-center space-x-1">
                        <i class="far fa-image"></i>
                        <span>Foto</span>
                      </span>
                    <?php endif; ?>
                  </div>

                  <div class="p-3">
                    <h4 class="font-bold text-slate-900 text-xs truncate" title="<?php echo htmlspecialchars($g['judul']); ?>">
                      <?php echo htmlspecialchars($g['judul']); ?>
                    </h4>
                    <?php if ($isVid && !empty($g['video_url'])): ?>
                      <p class="text-[10px] text-slate-400 truncate mt-0.5">
                        <i class="fas fa-link mr-1"></i><?php echo htmlspecialchars($g['video_url']); ?>
                      </p>
                    <?php endif; ?>

                    <div class="mt-2.5 pt-2 border-t border-slate-200 flex items-center justify-end space-x-2">
                      <button type="button" onclick='openEditGaleriModal(<?php echo json_encode($g); ?>)' class="px-2 py-1 rounded bg-amber-50 hover:bg-amber-100 text-amber-700 font-bold border border-amber-200 text-[10px] flex items-center space-x-1">
                        <i class="fas fa-edit"></i>
                        <span>Edit</span>
                      </button>
                      <form method="POST" action="pengaturan-web.php?tab=galeri" onsubmit="return confirm('Hapus item galeri ini?')">
                        <input type="hidden" name="action" value="delete_galeri">
                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($g['id']); ?>">
                        <button type="submit" class="px-2 py-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold border border-rose-200 text-[10px] flex items-center space-x-1">
                          <i class="fas fa-trash-alt"></i>
                          <span>Hapus</span>
                        </button>
                      </form>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <!-- MODAL EDIT GALERI -->
        <div id="modal-edit-galeri" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
          <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 text-xs max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b mb-4">
              <h3 class="text-sm font-bold text-slate-900 flex items-center space-x-2">
                <i class="fas fa-edit text-amber-500"></i>
                <span>Edit Galeri Dokumentasi</span>
              </h3>
              <button onclick="document.getElementById('modal-edit-galeri').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 text-sm"><i class="fas fa-times"></i></button>
            </div>
            <form method="POST" action="pengaturan-web.php?tab=galeri" enctype="multipart/form-data" class="space-y-4">
              <input type="hidden" name="action" value="edit_galeri">
              <input type="hidden" name="id" id="edit-galeri-id">

              <!-- Switcher Tipe Edit -->
              <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">
                <label class="block font-bold text-slate-700 mb-2">Tipe Dokumentasi:</label>
                <div class="flex items-center space-x-3">
                  <label class="flex items-center space-x-2 px-3 py-1.5 rounded-lg border border-slate-300 bg-white cursor-pointer font-bold text-slate-800">
                    <input type="radio" name="tipe" id="edit-tipe-foto" value="foto" onchange="toggleGaleriType('edit', 'foto')">
                    <span><i class="far fa-image text-emerald-600 mr-1"></i> Foto</span>
                  </label>
                  <label class="flex items-center space-x-2 px-3 py-1.5 rounded-lg border border-slate-300 bg-white cursor-pointer font-bold text-slate-800">
                    <input type="radio" name="tipe" id="edit-tipe-video" value="video" onchange="toggleGaleriType('edit', 'video')">
                    <span><i class="fas fa-video text-rose-600 mr-1"></i> Video</span>
                  </label>
                </div>
              </div>

              <!-- Video Section Edit -->
              <div id="edit-video-fields" class="hidden space-y-3 p-3 bg-rose-50/40 border border-rose-200/60 rounded-xl">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                  <div>
                    <label class="block font-bold text-slate-700 mb-1">Platform Video</label>
                    <select name="platform" id="edit-video-platform" onchange="updateVideoPreview('edit')" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold">
                      <option value="auto">🌐 Otomatis (Auto)</option>
                      <option value="youtube">🔴 YouTube</option>
                      <option value="tiktok">⚫ TikTok</option>
                      <option value="instagram">🟣 Instagram</option>
                    </select>
                  </div>
                  <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Link URL Video</label>
                    <input type="text" name="video_url" id="edit-video-url" oninput="updateVideoPreview('edit')" placeholder="Paste link YouTube, TikTok, atau Instagram..." class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-900">
                  </div>
                </div>

                <!-- Preview Box Edit -->
                <div id="edit-video-preview-box" class="hidden mt-2 p-2 bg-white border border-slate-200 rounded-lg">
                  <div class="text-[10px] font-bold text-slate-700 mb-1 flex items-center justify-between">
                    <span>Preview Video:</span>
                    <span id="edit-video-badge" class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700">Platform</span>
                  </div>
                  <div class="relative aspect-video max-w-xs rounded overflow-hidden bg-black flex items-center justify-center">
                    <iframe id="edit-video-iframe" src="" class="w-full h-full border-0" allowfullscreen></iframe>
                  </div>
                </div>
              </div>
              
              <div>
                <label class="block font-bold text-slate-700 mb-1">Judul Dokumentasi</label>
                <input type="text" name="judul" id="edit-galeri-judul" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold">
              </div>

              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block font-bold text-slate-700 mb-1">Kategori</label>
                  <select name="kategori" id="edit-galeri-kategori" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold">
                    <option value="Kegiatan">Kegiatan Santri</option>
                    <option value="Fasilitas">Fasilitas Pesantren</option>
                    <option value="Pembelajaran">Pembelajaran / KBM</option>
                    <option value="Seni & Tradisi">Seni & Tradisi</option>
                    <option value="Asrama">Asrama & Kehidupan</option>
                  </select>
                </div>
                <div>
                  <label class="block font-bold text-slate-700 mb-1">Ikon FontAwesome</label>
                  <select name="icon" id="edit-galeri-icon" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-slate-900">
                    <option value="fas fa-play-circle">Video / Play</option>
                    <option value="fas fa-video">Kamera Video</option>
                    <option value="fas fa-image">Foto Umum</option>
                    <option value="fas fa-mosque">Masjid</option>
                    <option value="fas fa-book-reader">Kitab / Belajar</option>
                    <option value="fas fa-bed">Asrama</option>
                    <option value="fas fa-music">Hadrah / Seni</option>
                    <option value="fas fa-school">Sekolah Formal</option>
                    <option value="fas fa-graduation-cap">Wisuda / Alumni</option>
                  </select>
                </div>
              </div>

              <div>
                <label id="edit-foto-label" class="block font-bold text-slate-700 mb-1">Ganti File Foto / Thumbnail</label>
                <input type="file" name="edit_galeri_foto_file" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-100 file:text-indigo-800 hover:file:bg-indigo-200 cursor-pointer border border-slate-200 rounded-xl p-1 bg-slate-50">
                <input type="text" name="edit_galeri_foto_url" id="edit-galeri-foto-url" placeholder="Atau paste URL / path gambar..." class="w-full mt-1.5 bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-slate-700 text-xs">
              </div>

              <div class="pt-3 border-t flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('modal-edit-galeri').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 font-bold">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold shadow-md">Simpan Perubahan</button>
              </div>
            </form>
          </div>
        </div>

        <script>
          function toggleGaleriType(formPrefix, type) {
            const videoFields = document.getElementById(formPrefix + '-video-fields');
            const fotoLabel = document.getElementById(formPrefix + '-foto-label');
            if (type === 'video') {
              if (videoFields) videoFields.classList.remove('hidden');
              if (fotoLabel) fotoLabel.textContent = 'Upload Thumbnail / Cover Video (Opsional, auto dari YouTube)';
              updateVideoPreview(formPrefix);
            } else {
              if (videoFields) videoFields.classList.add('hidden');
              if (fotoLabel) fotoLabel.textContent = 'Upload File Foto Dokumentasi (JPG, PNG, WebP)';
            }
          }

          function updateVideoPreview(formPrefix) {
            const urlInput = document.getElementById(formPrefix + '-video-url');
            const platformSelect = document.getElementById(formPrefix + '-video-platform');
            const previewBox = document.getElementById(formPrefix + '-video-preview-box');
            const iframe = document.getElementById(formPrefix + '-video-iframe');
            const badge = document.getElementById(formPrefix + '-video-badge');

            if (!urlInput || !previewBox || !iframe) return;

            const url = urlInput.value.trim();
            let platform = platformSelect ? platformSelect.value : 'auto';

            if (!url) {
              previewBox.classList.add('hidden');
              iframe.src = '';
              return;
            }

            if (platform === 'auto' || !platform) {
              if (url.includes('youtube.com') || url.includes('youtu.be')) platform = 'youtube';
              else if (url.includes('tiktok.com')) platform = 'tiktok';
              else if (url.includes('instagram.com') || url.includes('instagr.am')) platform = 'instagram';
              else platform = 'youtube';
            }

            let embedSrc = '';
            if (platform === 'youtube') {
              let vidId = '';
              if (/^[a-zA-Z0-9_-]{11}$/.test(url)) {
                vidId = url;
              } else {
                let m = url.match(/(?:v=|\/embed\/|\/shorts\/|youtu\.be\/)([a-zA-Z0-9_-]{11})/);
                if (m) vidId = m[1];
              }
              if (vidId) {
                embedSrc = 'https://www.youtube-nocookie.com/embed/' + vidId;
                if (badge) {
                  badge.className = 'px-2 py-0.5 rounded text-[10px] font-bold bg-red-100 text-red-700';
                  badge.innerHTML = '<i class="fab fa-youtube mr-1"></i> YouTube';
                }
              }
            } else if (platform === 'tiktok') {
              let m = url.match(/video\/(\d+)/);
              let vidId = m ? m[1] : (url.match(/^\d+$/) ? url : '');
              if (vidId) {
                embedSrc = 'https://www.tiktok.com/embed/v2/' + vidId;
              } else {
                embedSrc = url;
              }
              if (badge) {
                badge.className = 'px-2 py-0.5 rounded text-[10px] font-bold bg-slate-900 text-white';
                badge.innerHTML = '<i class="fab fa-tiktok mr-1"></i> TikTok';
              }
            } else if (platform === 'instagram') {
              let m = url.match(/(?:p|reel|tv)\/([a-zA-Z0-9_-]+)/);
              if (m) {
                embedSrc = 'https://www.instagram.com/reel/' + m[1] + '/embed/';
              } else {
                embedSrc = url.replace(/\/+$/, '') + '/embed/';
              }
              if (badge) {
                badge.className = 'px-2 py-0.5 rounded text-[10px] font-bold bg-pink-100 text-pink-700';
                badge.innerHTML = '<i class="fab fa-instagram mr-1"></i> Instagram';
              }
            }

            if (embedSrc) {
              iframe.src = embedSrc;
              previewBox.classList.remove('hidden');
            } else {
              previewBox.classList.add('hidden');
            }
          }

          function openEditGaleriModal(galeri) {
            document.getElementById('edit-galeri-id').value = galeri.id || '';
            document.getElementById('edit-galeri-judul').value = galeri.judul || '';
            document.getElementById('edit-galeri-kategori').value = galeri.kategori || 'Kegiatan';
            document.getElementById('edit-galeri-icon').value = galeri.icon || 'fas fa-image';
            document.getElementById('edit-galeri-foto-url').value = galeri.foto || '';

            const tipe = galeri.tipe || 'foto';
            const platform = galeri.platform || 'auto';
            const videoUrl = galeri.video_url || '';

            const radioFoto = document.getElementById('edit-tipe-foto');
            const radioVideo = document.getElementById('edit-tipe-video');
            if (tipe === 'video') {
              if (radioVideo) radioVideo.checked = true;
              toggleGaleriType('edit', 'video');
            } else {
              if (radioFoto) radioFoto.checked = true;
              toggleGaleriType('edit', 'foto');
            }

            if (document.getElementById('edit-video-platform')) {
              document.getElementById('edit-video-platform').value = platform;
            }
            if (document.getElementById('edit-video-url')) {
              document.getElementById('edit-video-url').value = videoUrl;
            }
            updateVideoPreview('edit');

            document.getElementById('modal-edit-galeri').classList.remove('hidden');
          }
        </script>

      <?php endif; ?>

      <!-- ================= TAB: PRESTASI SISWA & SANTRI ================= -->
      <?php if ($active_tab === 'prestasi'): ?>
        <div class="space-y-6">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-slate-200 gap-3">
            <div>
              <h2 class="text-xl font-black text-slate-800 flex items-center space-x-2">
                <i class="fas fa-trophy text-amber-500"></i>
                <span>Kelola Prestasi Santri & Siswa</span>
              </h2>
              <p class="text-xs text-slate-500 mt-1">Unggah dokumentasi foto juara, piala, dan piagam santri/siswa formal (SMP/SMA) maupun madrasah diniyah.</p>
            </div>
            <div class="flex items-center space-x-2">
              <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-bold border border-amber-200">
                Total: <?php echo count($prestasi); ?> Prestasi
              </span>
            </div>
          </div>

          <!-- Form Tambah Prestasi Baru -->
          <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <h3 class="text-base font-bold text-slate-800 mb-4 flex items-center space-x-2">
              <span class="w-7 h-7 rounded-lg bg-amber-500/10 text-amber-600 flex items-center justify-center text-sm">
                <i class="fas fa-plus"></i>
              </span>
              <span>Tambah Prestasi Kejuaraan Baru</span>
            </h3>

            <form method="POST" enctype="multipart/form-data" class="space-y-4">
              <input type="hidden" name="action" value="tambah_prestasi">

              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Judul Prestasi -->
                <div class="md:col-span-2">
                  <label class="block text-xs font-bold text-slate-700 mb-1">Judul Kejuaraan / Prestasi <span class="text-rose-500">*</span></label>
                  <input type="text" name="judul" required placeholder="Contoh: Juara 1 Kejuaraan Karate Antar Pelajar Se-Kabupaten" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-800 focus:bg-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                </div>

                <!-- Nama Santri / Siswa / Tim -->
                <div>
                  <label class="block text-xs font-bold text-slate-700 mb-1">Nama Santri / Siswa / Tim Peraih <span class="text-rose-500">*</span></label>
                  <input type="text" name="santri" required placeholder="Contoh: Ahmad Fauzan Syarif (Kelas IX SMP)" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-800 focus:bg-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                </div>

                <!-- Tingkat Kejuaraan -->
                <div>
                  <label class="block text-xs font-bold text-slate-700 mb-1">Tingkat Kejuaraan</label>
                  <select name="tingkat" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-800 focus:bg-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                    <option value="Tingkat Kecamatan">Tingkat Kecamatan</option>
                    <option value="Tingkat Kabupaten Probolinggo" selected>Tingkat Kabupaten Probolinggo</option>
                    <option value="Tingkat Wilayah / Karesidenan">Tingkat Wilayah / Karesidenan</option>
                    <option value="Tingkat Provinsi Jawa Timur">Tingkat Provinsi Jawa Timur</option>
                    <option value="Tingkat Nasional">Tingkat Nasional</option>
                    <option value="Tingkat Internasional">Tingkat Internasional</option>
                  </select>
                </div>

                <!-- Kategori / Bidang -->
                <div>
                  <label class="block text-xs font-bold text-slate-700 mb-1">Kategori / Cabang Lomba</label>
                  <select name="kategori" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-800 focus:bg-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                    <option value="Karate">Karate (Bela Diri)</option>
                    <option value="Seni Hadroh">Seni Hadroh & Sholawat</option>
                    <option value="Kitab Kuning / MQK">Kitab Kuning / MQK</option>
                    <option value="Tahfidz Al-Qur'an">Tahfidz Al-Qur'an</option>
                    <option value="Akademik SMP">Akademik SMP</option>
                    <option value="Akademik SMA">Akademik SMA</option>
                    <option value="Pramuka">Pramuka / Kepanduan</option>
                    <option value="Pidato & Bahasa">Pidato / Bahasa (Arab/Inggris)</option>
                    <option value="Lainnya">Lainnya / Umum</option>
                  </select>
                </div>

                <!-- Tahun Perolehan -->
                <div>
                  <label class="block text-xs font-bold text-slate-700 mb-1">Tahun / Periode</label>
                  <input type="text" name="tahun" value="<?php echo date('Y'); ?>" placeholder="Contoh: 2024" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-800 focus:bg-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                </div>

                <!-- Upload Foto Kejuaraan -->
                <div class="md:col-span-2">
                  <label class="block text-xs font-bold text-slate-700 mb-1">Upload Foto Kejuaraan (Piala / Piagam / Podium)</label>
                  <div class="flex items-center space-x-4">
                    <input type="file" name="foto_prestasi_file" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-amber-100 file:text-amber-800 hover:file:bg-amber-200 cursor-pointer border border-slate-200 rounded-xl p-1 bg-slate-50">
                  </div>
                  <div class="mt-2">
                    <input type="text" name="foto_prestasi_url" placeholder="Atau masukkan path / URL foto (misal: images/ekskul-karate.svg)" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-xs text-slate-600 font-mono">
                  </div>
                </div>

                <!-- Deskripsi Prestasi -->
                <div class="md:col-span-2">
                  <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan / Rincian Prestasi</label>
                  <textarea name="deskripsi" rows="2" placeholder="Tuliskan sekilas pencapaian atau keterangan lomba..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-800 focus:bg-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none"></textarea>
                </div>
              </div>

              <div class="pt-2">
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-black text-sm shadow flex items-center space-x-2 transition cursor-pointer">
                  <i class="fas fa-save"></i>
                  <span>Simpan Prestasi Baru</span>
                </button>
              </div>
            </form>
          </div>

          <!-- Daftar Prestasi yang Sudah Terdaftar -->
          <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <h3 class="text-base font-bold text-slate-800 mb-4 flex items-center justify-between">
              <span class="flex items-center space-x-2">
                <i class="fas fa-award text-amber-500"></i>
                <span>Daftar Prestasi & Kejuaraan Aktif (<?php echo count($prestasi); ?>)</span>
              </span>
            </h3>

            <?php if (empty($prestasi)): ?>
              <div class="text-center py-12 text-slate-400">
                <i class="fas fa-trophy text-4xl text-slate-300 mb-2"></i>
                <p class="text-sm font-semibold">Belum ada data prestasi yang ditambahkan.</p>
              </div>
            <?php else: ?>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php foreach ($prestasi as $p): ?>
                  <div class="border border-slate-200 rounded-2xl p-4 flex flex-col justify-between hover:shadow-md transition bg-slate-50/50">
                    <div class="flex space-x-3.5">
                      <div class="w-20 h-20 rounded-xl overflow-hidden bg-slate-200 shrink-0 border border-slate-200 relative">
                        <img src="<?php echo htmlspecialchars(render_site_img($p['foto'] ?? '', 'images/ekskul-karate.svg')); ?>" alt="Foto" class="w-full h-full object-cover">
                      </div>
                      <div class="flex-1 min-w-0">
                        <div class="flex items-center space-x-1.5 flex-wrap gap-1 mb-1">
                          <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 border border-amber-200">
                            <?php echo htmlspecialchars($p['tingkat'] ?? 'Kabupaten'); ?>
                          </span>
                          <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200">
                            <?php echo htmlspecialchars($p['kategori'] ?? 'Karate'); ?>
                          </span>
                          <span class="text-[10px] font-bold px-1.5 py-0.5 rounded text-slate-500 bg-white border border-slate-200">
                            <?php echo htmlspecialchars($p['tahun'] ?? date('Y')); ?>
                          </span>
                        </div>
                        <h4 class="text-sm font-bold text-slate-800 line-clamp-1 leading-snug"><?php echo htmlspecialchars($p['judul'] ?? ''); ?></h4>
                        <div class="text-xs text-emerald-700 font-semibold flex items-center space-x-1 mt-0.5">
                          <i class="fas fa-user-graduate text-[10px]"></i>
                          <span class="truncate"><?php echo htmlspecialchars($p['santri'] ?? ''); ?></span>
                        </div>
                        <p class="text-[11px] text-slate-500 line-clamp-2 mt-1 leading-tight"><?php echo htmlspecialchars($p['deskripsi'] ?? ''); ?></p>
                      </div>
                    </div>

                    <div class="mt-3 pt-2.5 border-t border-slate-200/80 flex items-center justify-end space-x-2">
                      <button type="button" onclick="openEditPrestasiModal(<?php echo htmlspecialchars(json_encode($p)); ?>)" class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold flex items-center space-x-1 transition cursor-pointer">
                        <i class="fas fa-edit text-[11px]"></i>
                        <span>Edit</span>
                      </button>
                      <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data prestasi ini?');" class="inline">
                        <input type="hidden" name="action" value="delete_prestasi">
                        <input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>">
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold flex items-center space-x-1 transition cursor-pointer">
                          <i class="fas fa-trash text-[11px]"></i>
                          <span>Hapus</span>
                        </button>
                      </form>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Modal Edit Prestasi -->
        <div id="modal-edit-prestasi" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
          <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl relative max-h-[92vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
              <h3 class="text-base font-bold text-slate-800 flex items-center space-x-2">
                <i class="fas fa-edit text-blue-600"></i>
                <span>Edit Data Prestasi Kejuaraan</span>
              </h3>
              <button type="button" onclick="document.getElementById('modal-edit-prestasi').classList.add('hidden')" class="w-8 h-8 rounded-full bg-slate-100 text-slate-500 hover:text-slate-800 flex items-center justify-center">
                <i class="fas fa-times"></i>
              </button>
            </div>

            <form method="POST" enctype="multipart/form-data" class="space-y-4">
              <input type="hidden" name="action" value="edit_prestasi">
              <input type="hidden" name="id" id="edit-prestasi-id">

              <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Judul Kejuaraan</label>
                <input type="text" name="judul" id="edit-prestasi-judul" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-sm text-slate-800">
              </div>

              <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Santri / Tim Peraih</label>
                <input type="text" name="santri" id="edit-prestasi-santri" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-sm text-slate-800">
              </div>

              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block text-xs font-bold text-slate-700 mb-1">Tingkat</label>
                  <select name="tingkat" id="edit-prestasi-tingkat" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
                    <option value="Tingkat Kecamatan">Tingkat Kecamatan</option>
                    <option value="Tingkat Kabupaten Probolinggo">Tingkat Kabupaten</option>
                    <option value="Tingkat Wilayah / Karesidenan">Tingkat Karesidenan</option>
                    <option value="Tingkat Provinsi Jawa Timur">Tingkat Provinsi</option>
                    <option value="Tingkat Nasional">Tingkat Nasional</option>
                    <option value="Tingkat Internasional">Tingkat Internasional</option>
                  </select>
                </div>
                <div>
                  <label class="block text-xs font-bold text-slate-700 mb-1">Tahun</label>
                  <input type="text" name="tahun" id="edit-prestasi-tahun" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
                </div>
              </div>

              <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kategori / Cabang</label>
                <input type="text" name="kategori" id="edit-prestasi-kategori" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800">
              </div>

              <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Ganti Foto Kejuaraan (Opsional)</label>
                <input type="file" name="edit_foto_prestasi_file" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-100 file:text-blue-800 border border-slate-200 rounded-xl p-1 bg-slate-50 mb-1.5">
                <input type="text" name="edit_foto_prestasi_url" id="edit-prestasi-foto" placeholder="Atau URL / Path foto" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs text-slate-600 font-mono">
              </div>

              <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan / Rincian</label>
                <textarea name="deskripsi" id="edit-prestasi-deskripsi" rows="2" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-xs text-slate-800"></textarea>
              </div>

              <div class="pt-3 flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('modal-edit-prestasi').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow">Simpan Perubahan</button>
              </div>
            </form>
          </div>
        </div>

        <script>
          function openEditPrestasiModal(item) {
            document.getElementById('edit-prestasi-id').value = item.id || '';
            document.getElementById('edit-prestasi-judul').value = item.judul || '';
            document.getElementById('edit-prestasi-santri').value = item.santri || '';
            document.getElementById('edit-prestasi-tingkat').value = item.tingkat || 'Tingkat Kabupaten Probolinggo';
            document.getElementById('edit-prestasi-kategori').value = item.kategori || 'Karate';
            document.getElementById('edit-prestasi-tahun').value = item.tahun || '2024';
            document.getElementById('edit-prestasi-foto').value = item.foto || '';
            document.getElementById('edit-prestasi-deskripsi').value = item.deskripsi || '';
            document.getElementById('modal-edit-prestasi').classList.remove('hidden');
          }
        </script>
      <?php endif; ?>
    </div>
  </main>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      // Real-time Video Profil Preview (Unified Auto-Detect: YouTube / TikTok / Instagram)
      const videoInput = document.getElementById('input-video-url');
      const videoBadge = document.getElementById('preview-video-id-badge');
      const videoContainer = document.getElementById('preview-video-container');
      const platformPill = document.getElementById('detected-platform-pill');
      const platformIcon = document.getElementById('label-platform-icon');
      const externalLink = document.getElementById('preview-external-link');
      const externalText = document.getElementById('preview-external-text');
      const externalIcon = document.getElementById('preview-external-icon');

      function extractYoutubeId(url) {
        if (!url) return '';
        url = url.trim();
        if (/^[a-zA-Z0-9_-]{11}$/.test(url)) return url;
        let match = url.match(/[?&]v=([a-zA-Z0-9_-]{11})/);
        if (match) return match[1];
        match = url.match(/youtu\.be\/([a-zA-Z0-9_-]{11})/);
        if (match) return match[1];
        match = url.match(/youtube\.com\/embed\/([a-zA-Z0-9_-]{11})/);
        if (match) return match[1];
        match = url.match(/youtube\.com\/shorts\/([a-zA-Z0-9_-]{11})/);
        if (match) return match[1];
        match = url.match(/[a-zA-Z0-9_-]{11}/);
        if (match) return match[0];
        return url;
      }

      function updateVideoProfilePreview() {
        if (!videoInput || !videoContainer) return;
        const url = videoInput.value.trim();
        if (!url) {
          videoContainer.innerHTML = '<div class="text-xs text-slate-500">Masukkan link video untuk melihat preview</div>';
          if (videoBadge) videoBadge.textContent = 'Kosong';
          if (platformPill) {
            platformPill.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-700';
            platformPill.textContent = 'Belum Ada Link';
          }
          return;
        }

        if (url.includes('tiktok.com')) {
          // TikTok
          if (platformIcon) platformIcon.className = 'w-5 h-5 rounded-md bg-black text-cyan-400 flex items-center justify-center text-[10px] shadow';
          if (platformPill) {
            platformPill.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-900 text-cyan-400 border border-slate-700';
            platformPill.innerHTML = '<i class="fab fa-tiktok mr-1"></i> TikTok';
          }
          if (videoBadge) {
            videoBadge.className = 'font-mono text-[10px] px-2 py-0.5 rounded border border-cyan-700/50 bg-black text-cyan-400';
            videoBadge.innerHTML = '<i class="fab fa-tiktok mr-1"></i> TikTok Video';
          }
          videoContainer.className = 'w-full h-[360px] max-w-[260px] mx-auto rounded-xl bg-black overflow-hidden relative border border-cyan-800/60 shadow-inner flex items-center justify-center';

          let m = url.match(/video\/(\d+)/);
          let vidId = m ? m[1] : (url.match(/^\d+$/) ? url : '');
          if (vidId) {
            videoContainer.innerHTML = `<iframe class="w-full h-full border-0" src="https://www.tiktok.com/embed/v2/${vidId}" allowfullscreen></iframe>`;
          } else {
            videoContainer.innerHTML = `
              <div class="w-full h-full p-4 flex flex-col items-center justify-between text-center bg-gradient-to-b from-black via-slate-950 to-[#041510] text-white">
                <div class="flex items-center justify-between w-full text-[10px] text-cyan-400 font-bold border-b border-slate-800 pb-2">
                  <span class="flex items-center space-x-1"><i class="fab fa-tiktok"></i> <span>TikTok</span></span>
                  <span class="text-emerald-400">Siap Diputar</span>
                </div>
                <div class="my-auto flex flex-col items-center">
                  <div class="w-16 h-16 rounded-full bg-black border border-cyan-500/50 flex items-center justify-center shadow-lg shadow-cyan-500/30 mb-3">
                    <i class="fab fa-tiktok text-3xl text-cyan-400"></i>
                  </div>
                  <div class="font-bold text-xs text-white">Video TikTok Terhubung</div>
                  <div class="text-[10px] text-slate-400 mt-1 max-w-[190px]">Link share berhasil. Pengunjung dapat memutar video langsung dari popup beranda.</div>
                </div>
                <a href="${url}" target="_blank" class="w-full py-2 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 font-black text-[10px] flex items-center justify-center space-x-1.5 shadow transition">
                  <i class="fas fa-play text-[9px]"></i>
                  <span>Tes Buka Video di TikTok</span>
                </a>
              </div>
            `;
          }
          if (externalLink) {
            externalLink.href = url;
            externalIcon.innerHTML = '<i class="fab fa-tiktok text-cyan-400"></i>';
            externalText.textContent = 'Buka Video di TikTok';
          }
        } else if (url.includes('instagram.com') || url.includes('instagr.am')) {
          // Instagram
          if (platformIcon) platformIcon.className = 'w-5 h-5 rounded-md bg-gradient-to-tr from-yellow-500 via-pink-500 to-purple-600 text-white flex items-center justify-center text-[10px] shadow';
          if (platformPill) {
            platformPill.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-pink-100 text-pink-700 border border-pink-200';
            platformPill.innerHTML = '<i class="fab fa-instagram mr-1"></i> Instagram';
          }
          if (videoBadge) {
            videoBadge.className = 'font-mono text-[10px] px-2 py-0.5 rounded border border-pink-700/50 bg-pink-950 text-pink-300';
            videoBadge.innerHTML = '<i class="fab fa-instagram mr-1"></i> Reels Player';
          }
          videoContainer.className = 'w-full h-[360px] max-w-[260px] mx-auto rounded-xl bg-black overflow-hidden relative border border-pink-800/60 shadow-inner flex items-center justify-center';
          let m = url.match(/(?:p|reel|tv)\/([a-zA-Z0-9_-]+)/);
          let embedSrc = m ? ('https://www.instagram.com/reel/' + m[1] + '/embed/') : (url.replace(/\/+$/, '') + '/embed/');
          videoContainer.innerHTML = `<iframe class="w-full h-full border-0" src="${embedSrc}" allowfullscreen></iframe>`;
          if (externalLink) {
            externalLink.href = url;
            externalIcon.innerHTML = '<i class="fab fa-instagram text-pink-400"></i>';
            externalText.textContent = 'Buka Video di Instagram';
          }
        } else {
          // YouTube Default
          if (platformIcon) platformIcon.className = 'w-5 h-5 rounded-md bg-red-600 text-white flex items-center justify-center text-[10px] shadow';
          if (platformPill) {
            platformPill.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-700 border border-red-200';
            platformPill.innerHTML = '<i class="fab fa-youtube mr-1"></i> YouTube';
          }
          videoContainer.className = 'w-full aspect-video rounded-xl bg-black overflow-hidden relative border border-slate-700 shadow-inner flex items-center justify-center';
          let id = extractYoutubeId(url);
          if (!id) id = 'N-I-hmOoo0s';
          if (videoBadge) {
            videoBadge.className = 'font-mono text-[10px] px-2 py-0.5 rounded border border-red-700/50 bg-red-950 text-red-300';
            videoBadge.innerHTML = '<i class="fab fa-youtube mr-1"></i> ID: ' + id;
          }
          videoContainer.innerHTML = `<iframe class="w-full h-full border-0" src="https://www.youtube.com/embed/${id}?autoplay=0" allowfullscreen></iframe>`;
          if (externalLink) {
            externalLink.href = 'https://www.youtube.com/watch?v=' + id;
            externalIcon.innerHTML = '<i class="fab fa-youtube text-red-500"></i>';
            externalText.textContent = 'Buka Video di YouTube';
          }
        }
      }

      if (videoInput) {
        videoInput.addEventListener('input', updateVideoProfilePreview);
        updateVideoProfilePreview();
      }
    });
  </script>
</body>
</html>
