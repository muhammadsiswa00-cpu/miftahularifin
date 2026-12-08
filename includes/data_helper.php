<?php
/**
 * Data Helper & Storage Engine for PP Miftahul Arifin
 */

// Pastikan zona waktu selalu WIB (Asia/Jakarta)
date_default_timezone_set('Asia/Jakarta');

define('DATA_FILE', __DIR__ . '/../data/content.json');
define('MESSAGES_FILE', __DIR__ . '/../data/messages.json');
define('SANTRI_FILE', __DIR__ . '/../data/santri.json');
define('ASRAMA_FILE', __DIR__ . '/../data/asrama.json');
define('PSB_FILE', __DIR__ . '/../data/psb.json');
define('PERIZINAN_FILE', __DIR__ . '/../data/perizinan.json');
define('ALUMNI_FILE', __DIR__ . '/../data/alumni.json');
define('USERS_FILE', __DIR__ . '/../data/users.json');
define('JADWAL_FILE', __DIR__ . '/../data/jadwal.json');
define('JURNAL_FILE', __DIR__ . '/../data/jurnal.json');
define('ABSEN_KELAS_FILE', __DIR__ . '/../data/absen_kelas.json');
define('ABSEN_GERBANG_FILE', __DIR__ . '/../data/absen_gerbang.json');
define('SPP_FILE', __DIR__ . '/../data/spp.json');
define('SPP_CONFIG_FILE', __DIR__ . '/../data/spp_config.json');
define('WA_CONFIG_FILE', __DIR__ . '/../data/wa_config.json');
define('JADWAL_PIKET_FILE', __DIR__ . '/../data/jadwal_piket.json');
define('ABSEN_GURU_FILE', __DIR__ . '/../data/absen_guru.json');
define('CONFIG_ABSEN_GURU_FILE', __DIR__ . '/../data/config_absen_guru.json');
define('RFID_UNREGISTERED_FILE', __DIR__ . '/../data/rfid_unregistered.txt');
define('RFID_LAST_TAP_FILE', __DIR__ . '/../data/rfid_last_tap.json');
define('UPLOAD_DIR_PRESENSI_GURU', __DIR__ . '/../uploads/presensi_guru/');
define('UPLOAD_DIR_FOTO_SANTRI', __DIR__ . '/../uploads/foto_santri/');

if (!is_dir(UPLOAD_DIR_FOTO_SANTRI)) {
    @mkdir(UPLOAD_DIR_FOTO_SANTRI, 0777, true);
}

function get_site_content() {
    if (!file_exists(DATA_FILE)) return [];
    $raw = file_get_contents(DATA_FILE);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function save_site_content($data) {
    $dir = dirname(DATA_FILE);
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    $encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return file_put_contents(DATA_FILE, $encoded) !== false;
}

function get_all_messages() {
    if (!file_exists(MESSAGES_FILE)) return [];
    $raw = file_get_contents(MESSAGES_FILE);
    $msgs = json_decode($raw, true);
    return is_array($msgs) ? $msgs : [];
}

function save_contact_message($nama, $wa, $kategori, $pesan) {
    $msgs = get_all_messages();
    $newMsg = [
        'id' => time() . rand(100, 999),
        'waktu' => date('Y-m-d H:i:s'),
        'nama' => strip_tags(trim($nama)),
        'wa' => strip_tags(trim($wa)),
        'kategori' => strip_tags(trim($kategori)),
        'pesan' => strip_tags(trim($pesan))
    ];
    array_unshift($msgs, $newMsg);
    file_put_contents(MESSAGES_FILE, json_encode($msgs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    return true;
}

function delete_message_by_id($id) {
    $msgs = get_all_messages();
    $filtered = array_values(array_filter($msgs, fn($m) => (string)$m['id'] !== (string)$id));
    file_put_contents(MESSAGES_FILE, json_encode($filtered, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    return true;
}

// ==================== SANTRI MANAGEMENT FUNCTIONS ====================

function get_all_santri() {
    if (!file_exists(SANTRI_FILE)) return [];
    $raw = file_get_contents(SANTRI_FILE);
    $santri = json_decode($raw, true);
    return is_array($santri) ? $santri : [];
}

function save_all_santri($santriList) {
    $dir = dirname(SANTRI_FILE);
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    return file_put_contents(SANTRI_FILE, json_encode($santriList, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) !== false;
}

function find_santri_by_nis($nis) {
    $santri = get_all_santri();
    $nisClean = strtolower(trim($nis));
    foreach ($santri as $s) {
        if (strtolower(trim($s['nis'])) === $nisClean) {
            return $s;
        }
    }
    return null;
}

function add_santri($data) {
    $santri = get_all_santri();
    $newId = time() . rand(10, 99);
    $status_mondok = strip_tags(trim($data['status_mondok'] ?? ''));
    $asrama = strip_tags(trim($data['asrama'] ?? ''));
    if ($status_mondok === 'Tidak Mondok' || empty($status_mondok)) {
        if ($status_mondok === 'Tidak Mondok' || strpos(strtolower($asrama), 'tidak') !== false || empty($asrama)) {
            $status_mondok = 'Tidak Mondok';
            if (empty($asrama) || $asrama === '-') {
                $asrama = 'Tidak Mondok (Santri Laju)';
            }
        } else {
            $status_mondok = 'Mondok';
        }
    }
    $waOrtu = strip_tags(trim($data['no_wa_ortu'] ?? ($data['wa_wali'] ?? '')));
    $item = [
        'id' => $newId,
        'nis' => strip_tags(trim($data['nis'] ?? '')),
        'nama' => strip_tags(trim($data['nama'] ?? '')),
        'tempat_lahir' => strip_tags(trim($data['tempat_lahir'] ?? '')),
        'tanggal_lahir' => strip_tags(trim($data['tanggal_lahir'] ?? '')),
        'gender' => strip_tags(trim($data['gender'] ?? 'Putra')),
        'sekolah_formal' => strip_tags(trim($data['sekolah_formal'] ?? 'SMP')),
        'kelas_madin' => strip_tags(trim($data['kelas_madin'] ?? 'Ula A')),
        'status_mondok' => $status_mondok,
        'asrama' => $asrama,
        'wali' => strip_tags(trim($data['wali'] ?? '')),
        'wa_wali' => $waOrtu,
        'no_wa_ortu' => $waOrtu,
        'alamat' => strip_tags(trim($data['alamat'] ?? '')),
        'uid_rfid' => !empty($data['uid_rfid']) ? strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $data['uid_rfid'])) : null,
        'status' => strip_tags(trim($data['status'] ?? 'Aktif'))
    ];
    array_unshift($santri, $item);
    save_all_santri($santri);
    return $newId;
}

function update_santri($id, $data) {
    $santri = get_all_santri();
    $targetSantri = null;
    foreach ($santri as &$s) {
        if ((string)$s['id'] === (string)$id) {
            $s['nis'] = strip_tags(trim($data['nis'] ?? $s['nis']));
            $s['nama'] = strip_tags(trim($data['nama'] ?? $s['nama']));
            if (isset($data['tempat_lahir'])) {
                $s['tempat_lahir'] = strip_tags(trim($data['tempat_lahir']));
            }
            if (isset($data['tanggal_lahir'])) {
                $s['tanggal_lahir'] = strip_tags(trim($data['tanggal_lahir']));
            }
            $s['gender'] = strip_tags(trim($data['gender'] ?? $s['gender']));
            $s['sekolah_formal'] = strip_tags(trim($data['sekolah_formal'] ?? $s['sekolah_formal']));
            $s['kelas_madin'] = strip_tags(trim($data['kelas_madin'] ?? $s['kelas_madin']));
            
            $asrama = strip_tags(trim($data['asrama'] ?? $s['asrama']));
            $asramaLower = strtolower($asrama);
            $hasExplicitStatus = isset($data['status_mondok']) && trim((string)$data['status_mondok']) !== '';
            if ($hasExplicitStatus) {
                $status_mondok = strip_tags(trim($data['status_mondok']));
            } else {
                if ($asrama !== '' && $asrama !== '-' && strpos($asramaLower, 'tidak mondok') === false && strpos($asramaLower, 'laju') === false) {
                    $status_mondok = 'Mondok';
                } else {
                    $status_mondok = 'Tidak Mondok';
                }
            }
            if ($status_mondok === 'Tidak Mondok') {
                if (empty($asrama) || $asrama === '-' || strpos($asrama, 'Asrama') !== false || strpos($asrama, 'Gedung') !== false || strpos($asrama, 'Kamar') !== false) {
                    $asrama = 'Tidak Mondok (Santri Laju)';
                }
            }
            $s['status_mondok'] = $status_mondok;
            $s['asrama'] = $asrama;

            $s['wali'] = strip_tags(trim($data['wali'] ?? $s['wali']));
            $wa = strip_tags(trim($data['no_wa_ortu'] ?? ($data['wa_wali'] ?? ($s['no_wa_ortu'] ?? ($s['wa_wali'] ?? '')))));
            $s['wa_wali'] = $wa;
            $s['no_wa_ortu'] = $wa;
            $s['alamat'] = strip_tags(trim($data['alamat'] ?? $s['alamat']));
            if (isset($data['uid_rfid'])) {
                $s['uid_rfid'] = !empty($data['uid_rfid']) ? strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $data['uid_rfid'])) : null;
            }
            $s['status'] = strip_tags(trim($data['status'] ?? $s['status']));
            $targetSantri = $s;
            break;
        }
    }
    save_all_santri($santri);
    if ($targetSantri && ($targetSantri['status'] === 'Lulus' || $targetSantri['status'] === 'Alumni')) {
        $alumni = get_all_alumni();
        $already = false;
        foreach ($alumni as $a) {
            if (($a['nama'] ?? '') === $targetSantri['nama']) {
                $already = true;
                break;
            }
        }
        if (!$already) {
            add_alumni([
                'nama' => $targetSantri['nama'],
                'tahun_lulus' => (string)date('Y'),
                'jenjang_terakhir' => ($targetSantri['sekolah_formal'] ?? '') . ' & ' . ($targetSantri['kelas_madin'] ?? ''),
                'aktivitas_sekarang' => 'Melanjutkan Pendidikan / Pengabdian',
                'alamat' => $targetSantri['alamat'] ?? 'Probolinggo'
            ]);
        }
    }
    return true;
}

function delete_santri($id) {
    $santri = get_all_santri();
    $filtered = array_values(array_filter($santri, fn($s) => (string)$s['id'] !== (string)$id));
    save_all_santri($filtered);
    return true;
}

// ==================== ASRAMA, PSB, PERIZINAN, ALUMNI ====================

function get_all_asrama() {
    if (!file_exists(ASRAMA_FILE)) return [];
    $raw = file_get_contents(ASRAMA_FILE);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function save_all_asrama($data) {
    return file_put_contents(ASRAMA_FILE, json_encode(array_values($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function add_asrama($data) {
    $asrama = get_all_asrama();
    $maxId = 0;
    foreach ($asrama as $a) {
        if (($a['id'] ?? 0) > $maxId) $maxId = $a['id'];
    }
    $newAsrama = [
        'id' => $maxId + 1,
        'nama_gedung' => strip_tags(trim($data['nama_gedung'] ?? 'Gedung Baru')),
        'tipe' => strip_tags(trim($data['tipe'] ?? 'Putra')),
        'jumlah_kamar' => (int)($data['jumlah_kamar'] ?? 0),
        'kapasitas' => (int)($data['kapasitas'] ?? 0),
        'terisi' => (int)($data['terisi'] ?? 0),
        'pembina' => strip_tags(trim($data['pembina'] ?? ''))
    ];
    $asrama[] = $newAsrama;
    save_all_asrama($asrama);
    return $newAsrama;
}

function update_asrama($id, $data) {
    $asrama = get_all_asrama();
    foreach ($asrama as &$a) {
        if ((string)$a['id'] === (string)$id) {
            $a['nama_gedung'] = strip_tags(trim($data['nama_gedung'] ?? $a['nama_gedung']));
            $a['tipe'] = strip_tags(trim($data['tipe'] ?? $a['tipe']));
            $a['jumlah_kamar'] = (int)($data['jumlah_kamar'] ?? $a['jumlah_kamar']);
            $a['kapasitas'] = (int)($data['kapasitas'] ?? $a['kapasitas']);
            $a['terisi'] = (int)($data['terisi'] ?? $a['terisi']);
            $a['pembina'] = strip_tags(trim($data['pembina'] ?? $a['pembina']));
            break;
        }
    }
    save_all_asrama($asrama);
    return true;
}

function delete_asrama($id) {
    $asrama = get_all_asrama();
    $filtered = array_values(array_filter($asrama, fn($a) => (string)$a['id'] !== (string)$id));
    save_all_asrama($filtered);
    return true;
}

function get_all_psb() {
    if (!file_exists(PSB_FILE)) return [];
    $raw = file_get_contents(PSB_FILE);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function get_all_perizinan() {
    if (!file_exists(PERIZINAN_FILE)) return [];
    $raw = file_get_contents(PERIZINAN_FILE);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function get_all_alumni() {
    if (!file_exists(ALUMNI_FILE)) return [];
    $raw = file_get_contents(ALUMNI_FILE);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function save_all_alumni($data) {
    return file_put_contents(ALUMNI_FILE, json_encode(array_values($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function add_alumni($entry) {
    $alumni = get_all_alumni();
    $maxId = 0;
    foreach ($alumni as $a) {
        if (($a['id'] ?? 0) > $maxId) $maxId = $a['id'];
    }
    $entry['id'] = $maxId + 1;
    $alumni[] = $entry;
    save_all_alumni($alumni);
    return $entry;
}

function get_next_kelas_formal($current) {
    $map = [
        'SMP Kelas 7' => 'SMP Kelas 8',
        'SMP Kelas 8' => 'SMP Kelas 9',
        'SMP Kelas 9' => 'SMA Kelas 10',
        'SMA Kelas 10' => 'SMA Kelas 11',
        'SMA Kelas 11' => 'SMA Kelas 12',
        'SMA Kelas 12' => 'Lulus'
    ];
    return $map[$current] ?? $current;
}

function get_next_kelas_madin($current) {
    $map = [
        'Ula A' => 'Ula B',
        'Ula B' => 'Wustho A',
        'Wustho A' => 'Wustho B',
        'Wustho B' => 'Wustho',
        'Wustho' => 'Ulya',
        'Ulya' => 'Khatam'
    ];
    return $map[$current] ?? $current;
}

function proses_naik_kelas_santri($id, $targetFormal = null, $targetMadin = null) {
    $santri = get_all_santri();
    $updatedSantri = null;
    foreach ($santri as &$s) {
        if ((string)$s['id'] === (string)$id) {
            if ($targetFormal === 'Lulus' || $targetMadin === 'Khatam') {
                return proses_luluskan_santri($id);
            }

            if ($targetFormal !== null || $targetMadin !== null) {
                $next_formal = ($targetFormal !== null && $targetFormal !== '' && $targetFormal !== '__KEEP__')
                    ? $targetFormal
                    : ($s['sekolah_formal'] ?? '');
                $next_madin = ($targetMadin !== null && $targetMadin !== '' && $targetMadin !== '__KEEP__')
                    ? $targetMadin
                    : ($s['kelas_madin'] ?? '');
            } else {
                $next_formal = get_next_kelas_formal($s['sekolah_formal'] ?? '');
                $next_madin = get_next_kelas_madin($s['kelas_madin'] ?? '');
                if ($next_formal === 'Lulus' || $next_madin === 'Khatam') {
                    return proses_luluskan_santri($id);
                }
            }

            $s['sekolah_formal'] = $next_formal;
            $s['kelas_madin'] = $next_madin;
            $s['status'] = 'Aktif';
            $updatedSantri = $s;
            break;
        }
    }
    unset($s);
    if ($updatedSantri !== null) {
        save_all_santri($santri);
        return $updatedSantri;
    }
    return false;
}

function proses_luluskan_santri($id) {
    $santri = get_all_santri();
    $targetSantri = null;
    foreach ($santri as &$s) {
        if ((string)$s['id'] === (string)$id) {
            $s['status'] = 'Lulus';
            $targetSantri = $s;
            break;
        }
    }
    if ($targetSantri) {
        save_all_santri($santri);
        // Catat ke alumni jika belum tercatat
        $alumni = get_all_alumni();
        $already = false;
        foreach ($alumni as $a) {
            if (($a['nama'] ?? '') === $targetSantri['nama']) {
                $already = true;
                break;
            }
        }
        if (!$already) {
            add_alumni([
                'nama' => $targetSantri['nama'],
                'tahun_lulus' => (string)date('Y'),
                'jenjang_terakhir' => ($targetSantri['sekolah_formal'] ?? '') . ' & ' . ($targetSantri['kelas_madin'] ?? ''),
                'aktivitas_sekarang' => 'Melanjutkan Pendidikan / Pengabdian',
                'alamat' => $targetSantri['alamat'] ?? 'Probolinggo'
            ]);
        }
        return true;
    }
    return false;
}

function get_all_guru() {
    $content = get_site_content();
    $list = $content['profil']['struktur_lembaga']['guru_list'] ?? [];
    $changed = false;
    foreach ($list as &$g) {
        if (!isset($g['password']) || $g['password'] === '') {
            $g['password'] = 'guru123';
            $changed = true;
        }
        if (!isset($g['pendidikan']) || $g['pendidikan'] === '') {
            $g['pendidikan'] = 'S1 Pendidikan';
            $changed = true;
        }
    }
    if ($changed) {
        $content['profil']['struktur_lembaga']['guru_list'] = $list;
        save_site_content($content);
    }
    return $list;
}

function save_all_guru($guruList) {
    $content = get_site_content();
    $content['profil']['struktur_lembaga']['guru_list'] = $guruList;
    return save_site_content($content);
}

function find_guru_by_id($id) {
    $guruList = get_all_guru();
    foreach ($guruList as $g) {
        if ((string)$g['id'] === (string)$id) {
            return $g;
        }
    }
    return null;
}

function find_guru_by_nama($nama) {
    $guruList = get_all_guru();
    $target = strtolower(trim($nama));
    foreach ($guruList as $g) {
        if (strtolower(trim($g['nama'])) === $target) {
            return $g;
        }
    }
    return null;
}

function add_guru_item($data, $fotoPath = '') {
    $guruList = get_all_guru();
    $id = 'guru-' . time() . '-' . rand(100, 999);
    $kategori = trim($data['kategori'] ?? 'SMP');
    $gender = trim($data['gender'] ?? 'Putra');
    $defaultFoto = ($gender === 'Putri') ? 'images/avatar-guru-putri.svg' : 'images/avatar-guru-putra.svg';
    $password = trim($data['password'] ?? 'guru123');
    if (empty($password)) {
        $password = 'guru123';
    }
    $pendidikan = trim($data['pendidikan'] ?? 'S1 Pendidikan');
    $jabatan = trim($data['jabatan'] ?? ($data['mapel'] ?? 'Pengajar'));

    $newGuru = [
        'id' => $id,
        'nama' => trim($data['nama'] ?? ''),
        'jabatan' => $jabatan,
        'pendidikan' => $pendidikan,
        'password' => $password,
        'kategori' => $kategori,
        'foto' => !empty($fotoPath) ? $fotoPath : (!empty($data['foto_url']) ? trim($data['foto_url']) : $defaultFoto)
    ];
    $guruList[] = $newGuru;
    save_all_guru($guruList);
    return $newGuru;
}

function update_guru_item($id, $data, $fotoPath = '') {
    $guruList = get_all_guru();
    foreach ($guruList as &$g) {
        if ((string)$g['id'] === (string)$id) {
            $g['nama'] = trim($data['nama'] ?? $g['nama']);
            $g['jabatan'] = trim($data['jabatan'] ?? ($data['mapel'] ?? ($g['jabatan'] ?? 'Pengajar')));
            $g['kategori'] = trim($data['kategori'] ?? ($g['kategori'] ?? 'SMP'));
            if (isset($data['pendidikan'])) {
                $g['pendidikan'] = trim($data['pendidikan']);
            }
            if (isset($data['password']) && trim($data['password']) !== '') {
                $g['password'] = trim($data['password']);
            }
            if (!empty($fotoPath)) {
                $g['foto'] = $fotoPath;
            } elseif (!empty($data['foto_url'])) {
                $g['foto'] = trim($data['foto_url']);
            }
            break;
        }
    }
    return save_all_guru($guruList);
}

function delete_guru_item($id) {
    $guruList = get_all_guru();
    $guruList = array_values(array_filter($guruList, fn($g) => (string)$g['id'] !== (string)$id));
    return save_all_guru($guruList);
}

function check_admin_session() {
    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    if (empty($_SESSION['mifa_admin_logged'])) {
        header('Location: login.php');
        exit;
    }
}

// ==================== WA GATEWAY CONFIG & ENGINE ====================

function get_wa_config() {
    $default = [
        'provider' => 'gowa',
        'token' => 'CM1q4dQpXD3A5D1RjVcR',
        'api_token' => 'CM1q4dQpXD3A5D1RjVcR',
        'gowa_url' => 'http://localhost:3000',
        'gowa_user' => '',
        'gowa_pass' => '',
        'gowa_device_id' => '',
        'auto_wa_rfid' => '1',
        'jeda_pulang_menit' => 45,
        'jam_masuk' => '07:15',
        'jam_pulang' => '16:30',
        'jam_masuk_batas' => '07:15',
        'jam_pulang_mulai' => '13:30',
        'jam_pulang_batas' => '16:30',
        'template_masuk' => "Assalamu'alaikum Wr. Wb. Pemberitahuan Presensi PP Miftahul Arifin Patokan. Ananda *{NAMA}* (Kelas {KELAS}) telah MASUK/TIBA di pondok pada pukul {WAKTU} WIB ({STATUS}). Terima kasih.",
        'template_tidak_masuk' => "Assalamu'alaikum Wr. Wb. Pemberitahuan PP Miftahul Arifin Patokan. Hingga saat ini Ananda *{NAMA}* (Kelas {KELAS}) tercatat TIDAK MASUK ({STATUS}). Mohon konfirmasinya. Terima kasih.",
        'template_pulang' => "Assalamu'alaikum Wr. Wb. Pemberitahuan Presensi PP Miftahul Arifin Patokan. Ananda *{NAMA}* (Kelas {KELAS}) telah PULANG meninggalkan pondok pada pukul {WAKTU} WIB. Mohon dipantau kepulangannya. Terima kasih.",
        'template_pulang_telat' => "Assalamu'alaikum Wr. Wb. Pemberitahuan Presensi PP Miftahul Arifin Patokan. Ananda *{NAMA}* (Kelas {KELAS}) tercatat PULANG TERLAMBAT pada pukul {WAKTU} WIB. Mohon dipantau kepulangannya. Terima kasih."
    ];
    if (!file_exists(WA_CONFIG_FILE)) {
        file_put_contents(WA_CONFIG_FILE, json_encode($default, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        return $default;
    }
    $raw = file_get_contents(WA_CONFIG_FILE);
    $data = json_decode($raw, true);
    if (!is_array($data)) return $default;
    
    // Sinkronkan key token & api_token
    $tokenVal = $data['token'] ?? ($data['api_token'] ?? $default['token']);
    $data['token'] = $tokenVal;
    $data['api_token'] = $tokenVal;

    return array_merge($default, $data);
}

function save_wa_config($cfg) {
    $current = get_wa_config();
    $merged = array_merge($current, $cfg);
    unset($merged['action']);

    // Sinkronisasi token dan jam batas
    if (!empty($merged['token'])) {
        $merged['api_token'] = $merged['token'];
    } elseif (!empty($merged['api_token'])) {
        $merged['token'] = $merged['api_token'];
    }
    if (!empty($merged['jam_masuk'])) {
        $merged['jam_masuk_batas'] = $merged['jam_masuk'];
    }
    if (!empty($merged['jam_pulang'])) {
        $merged['jam_pulang_batas'] = $merged['jam_pulang'];
    }
    if (isset($merged['gowa_url'])) {
        $merged['gowa_url'] = rtrim(trim((string)$merged['gowa_url']), '/');
    }
    if (isset($merged['gowa_user'])) {
        $merged['gowa_user'] = trim((string)$merged['gowa_user']);
    }
    if (isset($merged['gowa_device_id'])) {
        $merged['gowa_device_id'] = trim((string)$merged['gowa_device_id']);
    }
    if (isset($cfg['action']) && $cfg['action'] === 'save_wa_config') {
        $merged['auto_wa_rfid'] = !empty($cfg['auto_wa_rfid']) ? '1' : '0';
    }
    if (isset($merged['jeda_pulang_menit'])) {
        $merged['jeda_pulang_menit'] = max(1, (int)$merged['jeda_pulang_menit']);
    }

    return file_put_contents(WA_CONFIG_FILE, json_encode($merged, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
}

function send_wa_message($targetPhone, $messageText) {
    $cfg = get_wa_config();
    $provider = strtolower(trim($cfg['provider'] ?? 'gowa'));
    $token = trim($cfg['token'] ?? ($cfg['api_token'] ?? ''));

    if ($provider !== 'gowa' && empty($token)) {
        return [
            'success' => false,
            'status' => false,
            'error' => 'API Token WhatsApp belum diatur di Pengaturan WA Gateway. Silakan input token Anda terlebih dahulu.'
        ];
    }

    // Normalisasi nomor tujuan ke format 628...
    $phone = preg_replace('/[^0-9]/', '', (string)$targetPhone);
    if (str_starts_with($phone, '0')) {
        $phone = '62' . substr($phone, 1);
    } elseif (str_starts_with($phone, '8')) {
        $phone = '62' . $phone;
    }

    if (empty($phone) || strlen($phone) < 8) {
        return [
            'success' => false,
            'status' => false,
            'error' => 'Nomor WhatsApp tujuan tidak valid (' . htmlspecialchars($targetPhone) . ').'
        ];
    }

    try {
        if ($provider === 'gowa') {
            $gowaUrl = rtrim(trim($cfg['gowa_url'] ?? ''), '/');
            if (empty($gowaUrl)) {
                return [
                    'success' => false,
                    'status' => false,
                    'error' => 'URL Server GOWA belum diatur di Pengaturan WA Gateway.'
                ];
            }

            $endpoint = $gowaUrl . '/send/message';
            $payload = json_encode([
                'phone' => $phone . '@s.whatsapp.net',
                'message' => $messageText
            ], JSON_UNESCAPED_UNICODE);

            $headers = [
                'Content-Type: application/json',
                'Accept: application/json'
            ];
            $deviceId = trim($cfg['gowa_device_id'] ?? '');
            if ($deviceId !== '') {
                $headers[] = 'X-Device-Id: ' . $deviceId;
            }

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $endpoint);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            if (!empty($cfg['gowa_user']) || !empty($cfg['gowa_pass'])) {
                curl_setopt($ch, CURLOPT_USERPWD, ($cfg['gowa_user'] ?? '') . ':' . ($cfg['gowa_pass'] ?? ''));
            }
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 8);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

            $response = curl_exec($ch);
            $curlError = curl_error($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($curlError) {
                return [
                    'success' => false,
                    'status' => false,
                    'error' => 'Koneksi ke GOWA gagal (' . $endpoint . '): ' . $curlError
                ];
            }

            $resData = json_decode($response, true);
            $isSuccess = ($httpCode >= 200 && $httpCode < 300) && is_array($resData) && (
                (($resData['code'] ?? '') === 'SUCCESS') ||
                isset($resData['results']['message_id']) ||
                (($resData['status'] ?? null) === true)
            );

            if ($isSuccess) {
                return [
                    'success' => true,
                    'status' => true,
                    'response' => $resData,
                    'message' => 'Pesan WhatsApp berhasil dikirim via GOWA.'
                ];
            }

            $errMsg = is_array($resData)
                ? ($resData['message'] ?? ($resData['code'] ?? 'Gagal mengirim pesan via GOWA'))
                : substr((string)$response, 0, 200);

            return [
                'success' => false,
                'status' => false,
                'error' => 'GOWA Error (HTTP ' . $httpCode . '): ' . $errMsg,
                'response' => $resData ?? $response
            ];
        } elseif ($provider === 'fonnte') {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://api.fonnte.com/send');
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, [
                'target' => $phone,
                'message' => $messageText
            ]);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: ' . $token
            ]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

            $response = curl_exec($ch);
            $curlError = curl_error($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($curlError) {
                return [
                    'success' => false,
                    'status' => false,
                    'error' => 'Koneksi cURL gagal: ' . $curlError
                ];
            }

            $resData = json_decode($response, true);
            if (!is_array($resData)) {
                return [
                    'success' => false,
                    'status' => false,
                    'error' => 'Respons tidak valid dari Fonnte (HTTP ' . $httpCode . '): ' . substr((string)$response, 0, 200)
                ];
            }

            // Periksa status respons Fonnte ($resData['status'] === true)
            if (isset($resData['status']) && ($resData['status'] === true || $resData['status'] === 1 || $resData['status'] === 'true')) {
                return [
                    'success' => true,
                    'status' => true,
                    'response' => $resData,
                    'message' => 'Pesan WhatsApp berhasil dikirim via Fonnte.'
                ];
            } else {
                $reason = $resData['reason'] ?? ($resData['message'] ?? 'Pesan ditolak oleh Fonnte (Pastikan perangkat WhatsApp Anda terhubung).');
                return [
                    'success' => false,
                    'status' => false,
                    'error' => 'Fonnte Error: ' . $reason,
                    'response' => $resData
                ];
            }
        } elseif ($provider === 'wablas') {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://phone.wablas.com/api/send-message');
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
                'phone' => $phone,
                'message' => $messageText
            ]));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: ' . $token
            ]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

            $response = curl_exec($ch);
            $curlError = curl_error($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($curlError) {
                return [
                    'success' => false,
                    'status' => false,
                    'error' => 'Koneksi cURL ke Wablas gagal: ' . $curlError
                ];
            }

            $resData = json_decode($response, true);
            if (isset($resData['status']) && ($resData['status'] === true || $resData['status'] === 'success')) {
                return [
                    'success' => true,
                    'status' => true,
                    'response' => $resData,
                    'message' => 'Pesan WhatsApp berhasil dikirim via Wablas.'
                ];
            } else {
                return [
                    'success' => false,
                    'status' => false,
                    'error' => 'Wablas Error: ' . ($resData['message'] ?? 'Gagal mengirim pesan via Wablas'),
                    'response' => $resData
                ];
            }
        }
    } catch (\Throwable $e) {
        return [
            'success' => false,
            'status' => false,
            'error' => 'Exception: ' . $e->getMessage()
        ];
    }

    return [
        'success' => false,
        'status' => false,
        'error' => 'Provider WhatsApp Gateway tidak didukung.'
    ];
}

function send_wa_notification($targetPhone, $messageText) {
    return send_wa_message($targetPhone, $messageText);
}

// ==================== PSB ONLINE ENGINE ====================

function save_all_psb($list) {
    return file_put_contents(PSB_FILE, json_encode($list, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
}

function add_psb_entry($data, $files = []) {
    $list = get_all_psb();
    $id = time() . rand(10, 99);
    $year = date('Y');
    $count = count($list) + 1;
    $noDaftar = 'PSB-' . $year . '-' . str_pad($count, 3, '0', STR_PAD_LEFT);

    $programs = $data['program'] ?? [];
    if (!is_array($programs)) {
        $programs = [$programs];
    }

    $newEntry = [
        'id' => $id,
        'no_daftar' => $noDaftar,
        'nama' => trim($data['nama'] ?? ''),
        'nik' => trim($data['nik'] ?? ''),
        'gender' => trim($data['gender'] ?? 'Putra'),
        'tempat_lahir' => trim($data['tempat_lahir'] ?? ''),
        'tanggal_lahir' => trim($data['tanggal_lahir'] ?? ''),
        'asal_sekolah' => trim($data['asal_sekolah'] ?? ''),
        'programs' => $programs,
        'pilihan_formal' => trim($data['pilihan_formal'] ?? ''),
        'pilihan_madin' => trim($data['pilihan_madin'] ?? ''),
        'nama_wali' => trim($data['nama_wali'] ?? ''),
        'wa_wali' => trim($data['wa_wali'] ?? ''),
        'alamat' => trim($data['alamat'] ?? ''),
        'berkas_kk' => $files['berkas_kk'] ?? '',
        'berkas_akta' => $files['berkas_akta'] ?? '',
        'berkas_ijazah' => $files['berkas_ijazah'] ?? '',
        'status' => 'Menunggu Validasi',
        'catatan' => '',
        'tanggal' => date('Y-m-d')
    ];

    array_unshift($list, $newEntry);
    save_all_psb($list);
    return $newEntry;
}

function update_psb_status($id, $newStatus, $catatan = '') {
    $list = get_all_psb();
    $updated = null;
    foreach ($list as &$p) {
        if ((string)$p['id'] === (string)$id || ($p['no_daftar'] ?? '') === (string)$id) {
            $p['status'] = $newStatus;
            $p['catatan'] = $catatan;
            $updated = $p;

            // Jika diterima, otomatis masukkan ke Data Santri Umum
            if ($newStatus === 'Diterima') {
                $santriList = get_all_santri();
                $autoNis = 'MIFA-' . date('Y') . '-' . str_pad(count($santriList) + 1, 3, '0', STR_PAD_LEFT);
                $isMondok = in_array('Pondok/Asrama', (array)($p['programs'] ?? []));
                $asramaName = $isMondok 
                    ? ($p['gender'] === 'Putri' ? 'Khadijah Putri 01' : 'Asrama Al-Ghazali 01') 
                    : 'Tidak Mondok (Santri Laju)';
                
                add_santri([
                    'nis' => $autoNis,
                    'nama' => $p['nama'],
                    'gender' => $p['gender'],
                    'sekolah_formal' => !empty($p['pilihan_formal']) ? $p['pilihan_formal'] . ' Kelas 7' : 'SMP Kelas 7',
                    'kelas_madin' => !empty($p['pilihan_madin']) ? $p['pilihan_madin'] : 'Ula A',
                    'status_mondok' => $isMondok ? 'Mondok' : 'Tidak Mondok',
                    'asrama' => $asramaName,
                    'wali' => $p['nama_wali'],
                    'wa_wali' => $p['wa_wali'],
                    'alamat' => $p['alamat'] ?? $p['asal_sekolah'] ?? '',
                    'status' => 'Aktif'
                ]);
            }
            break;
        }
    }
    save_all_psb($list);
    return $updated;
}


// ==================== JADWAL GURU PIKET ENGINE ====================

function get_all_jadwal_piket() {
    if (!file_exists(JADWAL_PIKET_FILE)) {
        $default = [
            ['hari' => 'Senin', 'petugas1' => 'Ustadz H. Sholehuddin, S.Pd.I', 'petugas2' => 'Ustadzah Siti Fatimah, S.Pd.', 'keterangan' => 'Piket Pagi - Siang'],
            ['hari' => 'Selasa', 'petugas1' => 'Ustadz Dr. Zainal Fanani, M.Pd.', 'petugas2' => 'Ustadz Hasan Basri, S.Ud.', 'keterangan' => 'Piket Pagi - Siang'],
            ['hari' => 'Rabu', 'petugas1' => 'Ustadz H. Sholehuddin, S.Pd.I', 'petugas2' => 'Ustadz Ahmad Fauzi, S.Kom.', 'keterangan' => 'Piket Pagi - Siang'],
            ['hari' => 'Kamis', 'petugas1' => 'Ustadz Ahmad Fauzi, S.Kom.', 'petugas2' => 'Ustadzah Dra. Hj. Maryam', 'keterangan' => 'Piket Pagi - Siang'],
            ['hari' => "Jum'at", 'petugas1' => 'Ustadz Moch. Ridwan, M.Si.', 'petugas2' => 'Ustadz Mahmud Al-Hafidz', 'keterangan' => 'Piket Pagi - Sholat Jumat'],
            ['hari' => 'Sabtu', 'petugas1' => 'Ustadzah Siti Fatimah, S.Pd.', 'petugas2' => 'Ustadzah Nurul Hidayah, Lc.', 'keterangan' => 'Piket Pagi - Siang'],
            ['hari' => 'Ahad', 'petugas1' => 'Ustadz Ahmad Fauzi, S.Kom.', 'petugas2' => '', 'keterangan' => 'Piket Asrama & Kunjungan']
        ];
        file_put_contents(JADWAL_PIKET_FILE, json_encode($default, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        return $default;
    }
    $raw = file_get_contents(JADWAL_PIKET_FILE);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function save_all_jadwal_piket($list) {
    return file_put_contents(JADWAL_PIKET_FILE, json_encode($list, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
}

function update_jadwal_piket_day($hari, $petugas1, $petugas2 = '', $keterangan = '') {
    $petugas1 = trim($petugas1);
    $petugas2 = trim($petugas2);
    $keterangan = trim($keterangan);

    if (empty($petugas1)) {
        return ['success' => false, 'error' => 'Petugas Piket 1 wajib dipilih!'];
    }
    if (!empty($petugas2) && $petugas1 === $petugas2) {
        return ['success' => false, 'error' => 'Petugas 1 dan Petugas 2 tidak boleh orang yang sama!'];
    }

    $list = get_all_jadwal_piket();
    $updated = false;
    foreach ($list as &$item) {
        if (strcasecmp($item['hari'], $hari) === 0) {
            $item['petugas1'] = $petugas1;
            $item['petugas2'] = $petugas2;
            $item['keterangan'] = $keterangan;
            $item['updated_at'] = date('Y-m-d H:i:s');
            $updated = true;
            break;
        }
    }
    if (!$updated) {
        $list[] = [
            'hari' => $hari,
            'petugas1' => $petugas1,
            'petugas2' => $petugas2,
            'keterangan' => $keterangan,
            'updated_at' => date('Y-m-d H:i:s')
        ];
    }
    save_all_jadwal_piket($list);
    return ['success' => true, 'message' => "Jadwal piket hari $hari berhasil diperbarui."];
}

function add_jadwal_piket($hari, $petugas1, $petugas2 = '', $keterangan = '') {
    $hari = trim($hari);
    $petugas1 = trim($petugas1);
    $petugas2 = trim($petugas2);
    $keterangan = trim($keterangan);

    if (empty($hari)) {
        return ['success' => false, 'error' => 'Hari piket wajib dipilih/diisi!'];
    }
    if (empty($petugas1)) {
        return ['success' => false, 'error' => 'Petugas Piket 1 wajib dipilih!'];
    }
    if (!empty($petugas2) && $petugas1 === $petugas2) {
        return ['success' => false, 'error' => 'Petugas 1 dan Petugas 2 tidak boleh orang yang sama!'];
    }

    $list = get_all_jadwal_piket();
    foreach ($list as $item) {
        if (strcasecmp($item['hari'], $hari) === 0) {
            return ['success' => false, 'error' => "Jadwal piket untuk hari $hari sudah ada! Silakan gunakan tombol Edit untuk mengubah petugas hari tersebut."];
        }
    }

    $list[] = [
        'hari' => $hari,
        'petugas1' => $petugas1,
        'petugas2' => $petugas2,
        'keterangan' => $keterangan ?: 'Piket Pagi - Siang (Gerbang Utama)',
        'updated_at' => date('Y-m-d H:i:s')
    ];
    save_all_jadwal_piket($list);
    return ['success' => true, 'message' => "Jadwal piket hari $hari berhasil ditambahkan."];
}

function delete_jadwal_piket($hari) {
    $hari = trim($hari);
    if (empty($hari)) {
        return ['success' => false, 'error' => 'Hari tidak valid.'];
    }
    $list = get_all_jadwal_piket();
    $newList = [];
    $found = false;
    foreach ($list as $item) {
        if (strcasecmp($item['hari'], $hari) === 0) {
            $found = true;
            continue;
        }
        $newList[] = $item;
    }
    if (!$found) {
        return ['success' => false, 'error' => "Jadwal piket hari $hari tidak ditemukan."];
    }
    save_all_jadwal_piket(array_values($newList));
    return ['success' => true, 'message' => "Jadwal piket hari $hari berhasil dihapus."];
}

function get_jadwal_piket_hari_ini() {
    $dayMap = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => "Jum'at",
        6 => 'Sabtu',
        7 => 'Ahad'
    ];
    $dayNum = (int)date('N');
    $hariIni = $dayMap[$dayNum] ?? 'Senin';

    $all = get_all_jadwal_piket();
    foreach ($all as $j) {
        if (strcasecmp($j['hari'], $hariIni) === 0) {
            return $j;
        }
    }
    return [
        'hari' => $hariIni,
        'petugas1' => '',
        'petugas2' => '',
        'keterangan' => ''
    ];
}

function is_guru_piket_hari_ini($userNama, $username = '') {
    $jadwal = get_jadwal_piket_hari_ini();
    $p1 = strtolower(trim($jadwal['petugas1'] ?? ''));
    $p2 = strtolower(trim($jadwal['petugas2'] ?? ''));

    if (empty($p1) && empty($p2)) {
        return false;
    }

    // Resolve teacher ID if passed (e.g. guru-1)
    if (strpos((string)$userNama, 'guru-') === 0) {
        $g = find_guru_by_id($userNama);
        if ($g) $userNama = $g['nama'];
    }
    if (strpos((string)$username, 'guru-') === 0) {
        $g = find_guru_by_id($username);
        if ($g) $username = $g['nama'];
    }

    $nama = strtolower(trim($userNama));
    $user = strtolower(trim($username));

    // Normalisasi string tanpa spasi dan tanda baca untuk perbandingan akurat
    $cleanP1 = preg_replace('/[^a-z0-9]/', '', $p1);
    $cleanP2 = preg_replace('/[^a-z0-9]/', '', $p2);
    $cleanNama = preg_replace('/[^a-z0-9]/', '', $nama);
    $cleanUser = preg_replace('/[^a-z0-9]/', '', $user);

    if (!empty($cleanNama)) {
        if (!empty($cleanP1) && (strpos($cleanP1, $cleanNama) !== false || strpos($cleanNama, $cleanP1) !== false)) return true;
        if (!empty($cleanP2) && (strpos($cleanP2, $cleanNama) !== false || strpos($cleanNama, $cleanP2) !== false)) return true;

        // Check token kata penting (minimal 4 huruf dan bukan gelar)
        $words = explode(' ', $nama);
        foreach ($words as $w) {
            $w = trim(preg_replace('/[^a-z]/', '', $w));
            if (strlen($w) >= 4 && !in_array($w, ['ustadz', 'ustadzah', 'kepala', 'sekolah', 'guru', 'asatidz', 'spdi', 'mpd', 'skom', 'msi', 'sud'])) {
                if (!empty($cleanP1) && strpos($cleanP1, $w) !== false) return true;
                if (!empty($cleanP2) && strpos($cleanP2, $w) !== false) return true;
            }
        }
    }

    if (!empty($cleanUser)) {
        if (!empty($cleanP1) && (strpos($cleanP1, $cleanUser) !== false || strpos($cleanUser, $cleanP1) !== false)) return true;
        if (!empty($cleanP2) && (strpos($cleanP2, $cleanUser) !== false || strpos($cleanUser, $cleanP2) !== false)) return true;
    }

    return false;
}

function normalize_wa_phone($rawPhone) {
    $clean = preg_replace('/[^0-9]/', '', (string)$rawPhone);
    if (str_starts_with($clean, '0')) {
        $clean = '62' . substr($clean, 1);
    } elseif (str_starts_with($clean, '8')) {
        $clean = '62' . $clean;
    }
    return $clean;
}

// ==================== ABSENSI GERBANG QR & GURU PIKET ====================

function get_all_absen_gerbang() {
    if (!file_exists(ABSEN_GERBANG_FILE)) return [];
    $raw = file_get_contents(ABSEN_GERBANG_FILE);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function save_all_absen_gerbang($list) {
    return file_put_contents(ABSEN_GERBANG_FILE, json_encode($list, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
}

/**
 * Hapus data riwayat absen gerbang berdasarkan ID (Khusus Hak Akses Admin)
 */
function delete_absen_gerbang_by_id($id) {
    if (empty($id)) return false;
    $list = get_all_absen_gerbang();
    $newList = [];
    $found = false;
    foreach ($list as $item) {
        if ((string)($item['id'] ?? '') === (string)$id) {
            $found = true;
            continue;
        }
        $newList[] = $item;
    }
    if ($found) {
        save_all_absen_gerbang($newList);
        return true;
    }
    return false;
}

/**
 * Update data riwayat absen gerbang berdasarkan ID (Khusus Hak Akses Admin)
 */
function update_absen_gerbang_by_id($id, $updateData) {
    if (empty($id)) return false;
    $list = get_all_absen_gerbang();
    $found = false;
    foreach ($list as &$item) {
        if ((string)($item['id'] ?? '') === (string)$id) {
            $item = array_merge($item, $updateData);
            // Sinkronkan status umum dengan status masuk jika perlu
            if (isset($updateData['status_masuk'])) {
                $item['status'] = $updateData['status_masuk'];
            }
            $found = true;
            break;
        }
    }
    unset($item);
    if ($found) {
        save_all_absen_gerbang($list);
        return true;
    }
    return false;
}

function process_gate_qr_scan($nis, $pembina = 'Guru Piket', $sendWa = true) {
    $santri = find_santri_by_nis($nis);
    if (!$santri) {
        return [
            'success' => false,
            'message' => "Santri dengan NIS/ID '$nis' tidak ditemukan dalam database!"
        ];
    }

    $cfg = get_wa_config();
    $today = date('Y-m-d');
    $nowTime = date('H:i');
    $list = get_all_absen_gerbang();

    $foundIndex = -1;
    foreach ($list as $idx => $r) {
        if ($r['santri_nis'] === $santri['nis'] && $r['tanggal'] === $today) {
            $foundIndex = $idx;
            break;
        }
    }

    $kelasSantri = $santri['sekolah_formal'] ?: ($santri['kelas_madin'] ?: 'Santri');
    $rawWa = !empty($santri['no_wa_ortu']) ? $santri['no_wa_ortu'] : ($santri['wa_wali'] ?? '');
    $targetWa = normalize_wa_phone($rawWa);

    // ================= SCAN 1: CATAT DATANG =================
    if ($foundIndex === -1) {
        $batasMasuk = $cfg['jam_masuk_batas'] ?? '07:15';
        $statusMasuk = ($nowTime <= $batasMasuk) ? 'Tepat Waktu' : 'Terlambat';

        $newRecord = [
            'id' => time() . rand(10, 99),
            'santri_nis' => $santri['nis'],
            'nama_santri' => $santri['nama'],
            'gender' => $santri['gender'] ?? 'Putra',
            'kelas' => $kelasSantri,
            'tanggal' => $today,
            'jam_datang' => $nowTime,
            'jam_pulang' => null,
            'status' => $statusMasuk,
            'status_masuk' => $statusMasuk,
            'status_pulang' => null,
            'wa_datang_status' => 'Belum Terkirim',
            'wa_pulang_status' => 'Belum Terkirim',
            'wa_alpa_status' => 'Belum Terkirim',
            'waktu_scan_datang' => date('Y-m-d H:i:s'),
            'waktu_scan_pulang' => null,
            'pembina_scan' => $pembina,
            'pembina_pulang' => null
        ];

        $waSent = false;
        $waError = '';
        $waMsg = '';
        if ($sendWa && !empty($targetWa)) {
            $msgTemplate = $cfg['template_masuk'] ?? "Assalamu'alaikum Wr. Wb. Pemberitahuan Presensi PP Miftahul Arifin Patokan. Ananda *{NAMA}* (Kelas {KELAS}) telah MASUK/TIBA di pondok pada pukul {WAKTU} WIB ({STATUS}). Terima kasih.";
            $waMsg = str_replace(
                ['{NAMA}', '{KELAS}', '{WAKTU}', '{STATUS}', '{NIS}', '{PETUGAS}'],
                [$santri['nama'], $kelasSantri, $nowTime, $statusMasuk, $santri['nis'], $pembina],
                $msgTemplate
            );
            $waRes = send_wa_message($targetWa, $waMsg);
            if (!empty($waRes['success'])) {
                $newRecord['wa_datang_status'] = 'Terkirim';
                $waSent = true;
            } else {
                $newRecord['wa_datang_status'] = 'Gagal';
                $waError = $waRes['error'] ?? 'Gagal mengirim WA.';
            }
        } elseif ($sendWa && empty($targetWa)) {
            $waError = 'Nomor WhatsApp orang tua/wali belum diisi pada data santri.';
        }

        array_unshift($list, $newRecord);
        save_all_absen_gerbang($list);

        return [
            'success' => true,
            'tipe' => 'DATANG',
            'santri' => $santri,
            'jam' => $nowTime,
            'status' => $statusMasuk,
            'wa_sent' => $waSent,
            'wa_error' => $waError,
            'target_wa' => $targetWa,
            'message' => "Presensi DATANG berhasil dicatat untuk {$santri['nama']} ({$statusMasuk}) pada pukul $nowTime WIB." . ($waSent ? " WhatsApp terkirim ke wali." : "")
        ];
    }

    // ================= SCAN 2: CATAT PULANG DENGAN PENGAMAN =================
    $existing = &$list[$foundIndex];

    // JIKA SUDAH SCAN DATANG TAPI BELUM SCAN PULANG
    if (empty($existing['jam_pulang'])) {
        // PENGAMAN 1: Jeda minimal agar tidak salah scan di pagi hari
        $jamDatangTs = strtotime($today . ' ' . $existing['jam_datang']);
        $nowTs = strtotime($today . ' ' . $nowTime);
        $diffMinutes = round(($nowTs - $jamDatangTs) / 60);

        // Jika jeda kurang dari konfigurasi jeda minimal (default 45 menit), tolak scan pulang
        $jedaMinimal = max(1, (int)($cfg['jeda_pulang_menit'] ?? 45));
        if ($diffMinutes < $jedaMinimal) {
            return [
                'success' => false,
                'santri' => $santri,
                'message' => "Santri {$santri['nama']} sudah absen DATANG hari ini pada pukul {$existing['jam_datang']} WIB. Belum memenuhi jeda waktu presensi pulang."
            ];
        }

        // Tentukan status pulang (Tepat Waktu vs Pulang Telat)
        $jamPulangBatas = $cfg['jam_pulang_batas'] ?? '16:30';
        $statusPulang = ($nowTime > $jamPulangBatas) ? 'Pulang Telat' : 'Tepat Waktu';

        $existing['jam_pulang'] = $nowTime;
        $existing['status_pulang'] = $statusPulang;
        $existing['waktu_scan_pulang'] = date('Y-m-d H:i:s');
        $existing['pembina_pulang'] = $pembina;

        $waSent = false;
        $waError = '';
        if ($sendWa && !empty($targetWa)) {
            if ($statusPulang === 'Pulang Telat') {
                $msgTemplate = $cfg['template_pulang_telat'] ?? "Assalamu'alaikum Wr. Wb. Pemberitahuan Presensi PP Miftahul Arifin Patokan. Ananda *{NAMA}* (Kelas {KELAS}) tercatat PULANG TERLAMBAT pada pukul {WAKTU} WIB. Mohon dipantau kepulangannya. Terima kasih.";
            } else {
                $msgTemplate = $cfg['template_pulang'] ?? "Assalamu'alaikum Wr. Wb. Pemberitahuan Presensi PP Miftahul Arifin Patokan. Ananda *{NAMA}* (Kelas {KELAS}) telah PULANG meninggalkan pondok pada pukul {WAKTU} WIB. Mohon dipantau kepulangannya. Terima kasih.";
            }
            $waMsg = str_replace(
                ['{NAMA}', '{KELAS}', '{WAKTU}', '{STATUS}', '{NIS}', '{PETUGAS}'],
                [$santri['nama'], $kelasSantri, $nowTime, $statusPulang, $santri['nis'], $pembina],
                $msgTemplate
            );
            $waRes = send_wa_message($targetWa, $waMsg);
            if (!empty($waRes['success'])) {
                $existing['wa_pulang_status'] = 'Terkirim';
                $waSent = true;
            } else {
                $existing['wa_pulang_status'] = 'Gagal';
                $waError = $waRes['error'] ?? 'Gagal mengirim WA.';
            }
        } elseif ($sendWa && empty($targetWa)) {
            $waError = 'Nomor WhatsApp orang tua/wali belum diisi pada data santri.';
        }

        save_all_absen_gerbang($list);

        return [
            'success' => true,
            'tipe' => 'PULANG',
            'santri' => $santri,
            'jam' => $nowTime,
            'status' => $statusPulang,
            'wa_sent' => $waSent,
            'wa_error' => $waError,
            'target_wa' => $targetWa,
            'message' => "Presensi PULANG berhasil dicatat untuk {$santri['nama']} ({$statusPulang}) pada pukul $nowTime WIB." . ($waSent ? " WhatsApp terkirim ke wali." : "")
        ];
    }

    // ================= SCAN 3: TOLAK KARENA SUDAH LENGKAP =================
    return [
        'success' => false,
        'santri' => $santri,
        'message' => "Presensi datang ({$existing['jam_datang']} WIB) & pulang ({$existing['jam_pulang']} WIB) hari ini untuk {$santri['nama']} sudah lengkap."
    ];
}

// ==============================================================================
// MODUL INTEGRASI KARTU RFID-RC522 (ESP32) & AUTO-SYNC
// ==============================================================================

/**
 * Normalisasi format kode UID RFID (uppercase hex tanpa spasi atau tanda hubung)
 */
function normalize_rfid_uid($uid) {
    if (empty($uid)) return '';
    $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$uid));
    return trim($clean);
}

/**
 * Mencari data santri berdasarkan UID Kartu RFID
 */
function find_santri_by_rfid($uid) {
    $uidClean = normalize_rfid_uid($uid);
    if (empty($uidClean)) return null;

    $santri = get_all_santri();
    foreach ($santri as $s) {
        if (!empty($s['uid_rfid']) && normalize_rfid_uid($s['uid_rfid']) === $uidClean) {
            return $s;
        }
    }
    return null;
}

/**
 * Menyimpan / mendaftarkan UID Kartu RFID ke Santri
 */
function update_santri_rfid($nis, $uid) {
    $nisClean = strtolower(trim($nis));
    $uidClean = normalize_rfid_uid($uid);

    $santriList = get_all_santri();

    // Validasi keunikan: pastikan UID belum dipakai santri lain jika tidak kosong
    if (!empty($uidClean)) {
        foreach ($santriList as $s) {
            if (strtolower(trim($s['nis'] ?? '')) !== $nisClean) {
                if (!empty($s['uid_rfid']) && normalize_rfid_uid($s['uid_rfid']) === $uidClean) {
                    return [
                        'success' => false,
                        'message' => "Gagal: UID Kartu RFID ({$uidClean}) sudah digunakan oleh santri {$s['nama']} (NIS: {$s['nis']})!"
                    ];
                }
            }
        }
    }

    $found = false;
    $targetSantri = null;
    foreach ($santriList as &$s) {
        if (strtolower(trim($s['nis'] ?? '')) === $nisClean) {
            $s['uid_rfid'] = !empty($uidClean) ? $uidClean : null;
            $found = true;
            $targetSantri = $s;
            break;
        }
    }

    if (!$found) {
        return [
            'success' => false,
            'message' => "Santri dengan NIS '{$nis}' tidak ditemukan dalam database."
        ];
    }

    save_all_santri($santriList);

    // Jika UID yang didaftarkan ada di rfid_unregistered.txt, kita bersihkan
    clear_registered_rfid_from_unregistered($uidClean);

    return [
        'success' => true,
        'santri' => $targetSantri,
        'uid' => $uidClean,
        'message' => !empty($uidClean) 
            ? "Kartu RFID ({$uidClean}) berhasil didaftarkan untuk {$targetSantri['nama']}."
            : "Kartu RFID santri {$targetSantri['nama']} berhasil direset/dihapus."
    ];
}

/**
 * Menghapus / reset UID RFID santri
 */
function remove_santri_rfid($nis) {
    return update_santri_rfid($nis, '');
}

/**
 * Format tanggal Indonesia ringkas (Contoh: "12 Mei 2012")
 */
function format_indo_date($dateStr) {
    if (empty($dateStr) || $dateStr === '0000-00-00') return '-';
    $timestamp = strtotime($dateStr);
    if (!$timestamp) return $dateStr;
    
    $bulanIndo = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    
    $d = date('j', $timestamp);
    $m = (int)date('n', $timestamp);
    $y = date('Y', $timestamp);
    
    return $d . ' ' . ($bulanIndo[$m] ?? date('M', $timestamp)) . ' ' . $y;
}

/**
 * Ambil 2 huruf inisial dari nama santri untuk avatar default
 */
function get_santri_initials($nama) {
    $namaClean = trim(preg_replace('/[^a-zA-Z0-9\s]/', '', $nama));
    if (empty($namaClean)) return 'SN';
    $words = explode(' ', $namaClean);
    if (count($words) === 1) {
        return strtoupper(mb_substr($words[0], 0, 2));
    }
    return strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1));
}

/**
 * Upload foto profil santri dengan validasi format dan ukuran maksimal 2MB
 */
function upload_foto_santri($fileArray, $nis, $oldFoto = '') {
    if (empty($fileArray) || empty($fileArray['tmp_name']) || ($fileArray['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Tidak ada file foto yang dipilih atau terjadi kesalahan upload.'];
    }

    $maxBytes = 2 * 1024 * 1024; // 2MB
    if ($fileArray['size'] > $maxBytes) {
        return ['success' => false, 'message' => 'Ukuran foto melebihi batas maksimal 2MB!'];
    }

    $ext = strtolower(pathinfo($fileArray['name'], PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $allowedExts)) {
        return ['success' => false, 'message' => 'Format file tidak didukung! Gunakan format JPG, JPEG, PNG, atau WEBP.'];
    }

    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $fileArray['tmp_name']);
        finfo_close($finfo);
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($mime, $allowedMimes)) {
            return ['success' => false, 'message' => 'File yang diunggah bukan gambar valid!'];
        }
    }

    $cleanExt = ($ext === 'jpeg') ? 'jpg' : $ext;
    $cleanNis = preg_replace('/[^A-Za-z0-9_-]/', '', $nis);
    $filename = 'santri_' . $cleanNis . '_' . time() . '.' . $cleanExt;
    
    if (!is_dir(UPLOAD_DIR_FOTO_SANTRI)) {
        @mkdir(UPLOAD_DIR_FOTO_SANTRI, 0777, true);
    }

    $dest = UPLOAD_DIR_FOTO_SANTRI . $filename;
    $moved = is_uploaded_file($fileArray['tmp_name']) ? move_uploaded_file($fileArray['tmp_name'], $dest) : @copy($fileArray['tmp_name'], $dest);
    if ($moved) {
        // Hapus file foto lama jika ada dan bukan gambar default SVG
        if (!empty($oldFoto) && strpos($oldFoto, 'uploads/foto_santri/') !== false) {
            $oldPath = __DIR__ . '/../' . ltrim($oldFoto, '/');
            if (file_exists($oldPath) && is_file($oldPath)) {
                @unlink($oldPath);
            }
        }
        return [
            'success' => true,
            'file_path' => 'uploads/foto_santri/' . $filename,
            'file_name' => $filename
        ];
    }

    return ['success' => false, 'message' => 'Gagal memindahkan file ke folder uploads/foto_santri/.'];
}

/**
 * Update Data Permanen Santri (Nama, TTL, Alamat, Foto, dan UID RFID)
 */
function update_santri_full_detail($nis, $dataUpdate, $fotoFile = null) {
    $nisClean = strtolower(trim($nis));
    $santriList = get_all_santri();
    $found = false;
    $targetSantri = null;

    // Cek keunikan UID jika diubah dan tidak kosong
    if (isset($dataUpdate['uid_rfid'])) {
        $newUid = normalize_rfid_uid($dataUpdate['uid_rfid']);
        if (!empty($newUid)) {
            foreach ($santriList as $s) {
                if (strtolower(trim($s['nis'] ?? '')) !== $nisClean) {
                    if (!empty($s['uid_rfid']) && normalize_rfid_uid($s['uid_rfid']) === $newUid) {
                        return [
                            'success' => false,
                            'message' => "Gagal: UID Kartu RFID ({$newUid}) sudah digunakan oleh santri {$s['nama']} (NIS: {$s['nis']})!"
                        ];
                    }
                }
            }
        }
    }

    foreach ($santriList as &$s) {
        if (strtolower(trim($s['nis'] ?? '')) === $nisClean) {
            $found = true;
            $oldFoto = $s['foto'] ?? '';

            if (isset($dataUpdate['nama']) && trim($dataUpdate['nama']) !== '') {
                $s['nama'] = trim($dataUpdate['nama']);
            }
            if (isset($dataUpdate['tempat_lahir'])) {
                $s['tempat_lahir'] = trim($dataUpdate['tempat_lahir']);
            }
            if (isset($dataUpdate['tanggal_lahir'])) {
                $s['tanggal_lahir'] = trim($dataUpdate['tanggal_lahir']);
            }
            if (isset($dataUpdate['alamat'])) {
                $s['alamat'] = trim($dataUpdate['alamat']);
            }
            if (isset($dataUpdate['uid_rfid'])) {
                $uidClean = normalize_rfid_uid($dataUpdate['uid_rfid']);
                $s['uid_rfid'] = !empty($uidClean) ? $uidClean : null;
            }

            // Upload foto jika ada
            if (!empty($fotoFile) && isset($fotoFile['tmp_name']) && !empty($fotoFile['tmp_name']) && $fotoFile['error'] === UPLOAD_ERR_OK) {
                $upRes = upload_foto_santri($fotoFile, $s['nis'], $oldFoto);
                if ($upRes['success']) {
                    $s['foto'] = $upRes['file_path'];
                } else {
                    return [
                        'success' => false,
                        'message' => $upRes['message']
                    ];
                }
            }

            $targetSantri = $s;
            break;
        }
    }

    if (!$found) {
        return ['success' => false, 'message' => "Santri dengan NIS '{$nis}' tidak ditemukan."];
    }

    save_all_santri($santriList);

    if (!empty($targetSantri['uid_rfid'])) {
        clear_registered_rfid_from_unregistered($targetSantri['uid_rfid']);
    }

    return [
        'success' => true,
        'santri' => $targetSantri,
        'message' => "Data identitas & kartu santri {$targetSantri['nama']} berhasil disimpan!"
    ];
}

/**
 * Menyimpan kartu yang belum terdaftar saat di-tap di ESP32
 */
function save_unregistered_rfid($uid) {
    $uidClean = normalize_rfid_uid($uid);
    if (empty($uidClean)) return false;

    $nowStr = date('Y-m-d H:i:s');
    $dataDir = dirname(RFID_UNREGISTERED_FILE);
    if (!is_dir($dataDir)) mkdir($dataDir, 0777, true);

    $payload = $uidClean . "\n" . json_encode([
        'uid' => $uidClean,
        'time' => $nowStr,
        'timestamp' => time()
    ]);

    file_put_contents(RFID_UNREGISTERED_FILE, $payload);
    @file_put_contents(__DIR__ . '/../rfid_unregistered.txt', $payload);

    return true;
}

/**
 * Membaca UID kartu terakhir yang belum terdaftar
 */
function get_last_unregistered_rfid() {
    $file = file_exists(RFID_UNREGISTERED_FILE) ? RFID_UNREGISTERED_FILE : (__DIR__ . '/../rfid_unregistered.txt');
    if (!file_exists($file)) return null;

    $content = trim((string)@file_get_contents($file));
    if (empty($content)) return null;

    $lines = explode("\n", $content);
    $rawUid = normalize_rfid_uid($lines[0] ?? '');
    if (empty($rawUid)) return null;

    $meta = [];
    if (!empty($lines[1])) {
        $meta = json_decode($lines[1], true) ?: [];
    }

    return [
        'uid' => $rawUid,
        'time' => $meta['time'] ?? date('Y-m-d H:i:s', filemtime($file)),
        'timestamp' => $meta['timestamp'] ?? filemtime($file)
    ];
}

/**
 * Hapus UID dari file unregistered jika sudah didaftarkan
 */
function clear_registered_rfid_from_unregistered($registeredUid = '') {
    $last = get_last_unregistered_rfid();
    if ($last && (empty($registeredUid) || normalize_rfid_uid($last['uid']) === normalize_rfid_uid($registeredUid))) {
        @file_put_contents(RFID_UNREGISTERED_FILE, '');
        @file_put_contents(__DIR__ . '/../rfid_unregistered.txt', '');
    }
}

/**
 * Log scan terakhir untuk polling real-time gerbang live
 */
function save_last_rfid_tap_event($eventData) {
    $dataDir = dirname(RFID_LAST_TAP_FILE);
    if (!is_dir($dataDir)) mkdir($dataDir, 0777, true);
    return file_put_contents(RFID_LAST_TAP_FILE, json_encode($eventData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
}

function get_last_rfid_tap_event() {
    if (!file_exists(RFID_LAST_TAP_FILE)) return null;
    $raw = @file_get_contents(RFID_LAST_TAP_FILE);
    return json_decode($raw, true) ?: null;
}

/**
 * Integrasi Lengkap: Proses Tap Kartu RFID dari ESP32
 */
function process_gate_rfid_scan($uid, $pembina = 'ESP32 RFID Reader', $sendWa = true) {
    $uidClean = normalize_rfid_uid($uid);

    if (empty($uidClean)) {
        $tapEvent = [
            'success' => false,
            'uid' => '',
            'status' => 'DITOLAK',
            'lcd_status' => 'DITOLAK',
            'lcd_nama' => 'UID Kosong',
            'lcd_response' => 'DITOLAK|UID Kosong',
            'message' => 'Kode UID kartu RFID kosong!',
            'time' => date('H:i:s'),
            'timestamp' => time()
        ];
        save_last_rfid_tap_event($tapEvent);
        return $tapEvent;
    }

    $santri = find_santri_by_rfid($uidClean);

    // KASUS 1: KARTU BELUM TERDAFTAR
    if (!$santri) {
        save_unregistered_rfid($uidClean);

        $lcdResponse = 'DITOLAK|Kartu Tdk Kenal';
        $tapEvent = [
            'success' => false,
            'is_registered' => false,
            'uid' => $uidClean,
            'status' => 'DITOLAK',
            'lcd_status' => 'DITOLAK',
            'lcd_nama' => 'Kartu Tdk Kenal',
            'lcd_response' => $lcdResponse,
            'message' => "Kartu RFID ($uidClean) belum terdaftar! Silakan daftarkan di menu Registrasi Kartu RFID.",
            'time' => date('H:i:s'),
            'timestamp' => time()
        ];
        save_last_rfid_tap_event($tapEvent);
        return $tapEvent;
    }

    // KASUS 2: KARTU TERDAFTAR -> JALANKAN LOGIKA GERBANG
    $scanRes = process_gate_qr_scan($santri['nis'], $pembina, $sendWa);

    // Format nama untuk display LCD 16x2 (maksimal 16 karakter)
    $namaSingkat = mb_substr(trim($santri['nama']), 0, 16);

    $lcdStatus = 'DITOLAK';
    if (!empty($scanRes['success'])) {
        $tipe = strtoupper($scanRes['tipe'] ?? '');
        $status = strtoupper($scanRes['status'] ?? '');

        if ($tipe === 'DATANG') {
            $lcdStatus = (strpos($status, 'TERLAMBAT') !== false) ? 'TERLAMBAT' : 'MASUK';
        } elseif ($tipe === 'PULANG') {
            $lcdStatus = 'PULANG';
        }
    } else {
        $msg = $scanRes['message'] ?? '';
        if (strpos(strtolower($msg), 'jeda') !== false) {
            $lcdStatus = 'JEDA SCAN';
        } elseif (strpos(strtolower($msg), 'lengkap') !== false) {
            $lcdStatus = 'SUDAH PULANG';
        } else {
            $lcdStatus = 'DITOLAK';
        }
    }

    $lcdResponse = $lcdStatus . '|' . $namaSingkat;

    $tapEvent = [
        'success' => !empty($scanRes['success']),
        'is_registered' => true,
        'uid' => $uidClean,
        'santri' => $santri,
        'tipe' => $scanRes['tipe'] ?? '',
        'status' => $scanRes['status'] ?? $lcdStatus,
        'jam' => $scanRes['jam'] ?? date('H:i'),
        'lcd_status' => $lcdStatus,
        'lcd_nama' => $namaSingkat,
        'lcd_response' => $lcdResponse,
        'wa_sent' => $scanRes['wa_sent'] ?? false,
        'wa_error' => $scanRes['wa_error'] ?? '',
        'message' => $scanRes['message'] ?? '',
        'time' => date('H:i:s'),
        'timestamp' => time()
    ];

    save_last_rfid_tap_event($tapEvent);

    return $tapEvent;
}

function update_tidak_masuk_status($nis, $newStatus, $pembina = 'Guru Piket') {
    $santri = find_santri_by_nis($nis);
    if (!$santri) return false;

    $today = date('Y-m-d');
    $list = get_all_absen_gerbang();
    $found = false;

    foreach ($list as &$r) {
        if ($r['santri_nis'] === $nis && $r['tanggal'] === $today) {
            $r['status'] = $newStatus;
            $r['status_masuk'] = $newStatus;
            $r['pembina_scan'] = $pembina;
            $found = true;
            break;
        }
    }

    if (!$found) {
        $kelasSantri = $santri['sekolah_formal'] ?: ($santri['kelas_madin'] ?: 'Santri');
        $newRecord = [
            'id' => time() . rand(10, 99),
            'santri_nis' => $santri['nis'],
            'nama_santri' => $santri['nama'],
            'gender' => $santri['gender'] ?? 'Putra',
            'kelas' => $kelasSantri,
            'tanggal' => $today,
            'jam_datang' => null,
            'jam_pulang' => null,
            'status' => $newStatus,
            'status_masuk' => $newStatus,
            'status_pulang' => null,
            'wa_datang_status' => 'Belum Terkirim',
            'wa_pulang_status' => 'Belum Terkirim',
            'wa_alpa_status' => 'Belum Terkirim',
            'waktu_scan_datang' => null,
            'waktu_scan_pulang' => null,
            'pembina_scan' => $pembina,
            'pembina_pulang' => null
        ];
        array_unshift($list, $newRecord);
    }

    save_all_absen_gerbang($list);
    return true;
}

function send_single_wa_kategori($nis, $kategori, $pembina = 'Guru Piket') {
    $santri = find_santri_by_nis($nis);
    if (!$santri) return ['success' => false, 'error' => 'Santri tidak ditemukan'];

    $cfg = get_wa_config();
    $today = date('Y-m-d');
    $nowTime = date('H:i');
    $list = get_all_absen_gerbang();
    $targetWa = normalize_wa_phone(!empty($santri['no_wa_ortu']) ? $santri['no_wa_ortu'] : ($santri['wa_wali'] ?? ''));
    if (empty($targetWa)) {
        return ['success' => false, 'error' => 'Nomor WhatsApp orang tua belum terdaftar'];
    }

    $kelasSantri = $santri['sekolah_formal'] ?: ($santri['kelas_madin'] ?: 'Santri');
    $foundIndex = -1;
    foreach ($list as $idx => $r) {
        if ($r['santri_nis'] === $nis && $r['tanggal'] === $today) {
            $foundIndex = $idx;
            break;
        }
    }

    $existing = ($foundIndex !== -1) ? $list[$foundIndex] : null;

    if ($kategori === 'masuk') {
        $msgTemplate = $cfg['template_masuk'] ?? "Assalamu'alaikum Wr. Wb. Pemberitahuan Presensi PP Miftahul Arifin Patokan. Ananda *{NAMA}* (Kelas {KELAS}) telah MASUK/TIBA di pondok pada pukul {WAKTU} WIB ({STATUS}). Terima kasih.";
        $jam = $existing['jam_datang'] ?? $nowTime;
        $status = $existing['status_masuk'] ?? 'Hadir';
        $msg = str_replace(['{NAMA}', '{KELAS}', '{WAKTU}', '{STATUS}'], [$santri['nama'], $kelasSantri, $jam, $status], $msgTemplate);
        $res = send_wa_message($targetWa, $msg);
        if ($foundIndex !== -1) {
            $list[$foundIndex]['wa_datang_status'] = !empty($res['success']) ? 'Terkirim' : 'Gagal';
            save_all_absen_gerbang($list);
        }
        return $res;
    } elseif ($kategori === 'tidak_masuk') {
        $msgTemplate = $cfg['template_tidak_masuk'] ?? "Assalamu'alaikum Wr. Wb. Pemberitahuan PP Miftahul Arifin Patokan. Hingga saat ini Ananda *{NAMA}* (Kelas {KELAS}) tercatat TIDAK MASUK ({STATUS}). Mohon konfirmasinya. Terima kasih.";
        $status = $existing['status_masuk'] ?? 'Alpa';
        $msg = str_replace(['{NAMA}', '{KELAS}', '{STATUS}'], [$santri['nama'], $kelasSantri, $status], $msgTemplate);
        $res = send_wa_message($targetWa, $msg);
        if ($foundIndex !== -1) {
            $list[$foundIndex]['wa_alpa_status'] = !empty($res['success']) ? 'Terkirim' : 'Gagal';
            save_all_absen_gerbang($list);
        } else {
            // create record
            $newRec = [
                'id' => time() . rand(10, 99),
                'santri_nis' => $santri['nis'],
                'nama_santri' => $santri['nama'],
                'gender' => $santri['gender'] ?? 'Putra',
                'kelas' => $kelasSantri,
                'tanggal' => $today,
                'jam_datang' => null,
                'jam_pulang' => null,
                'status' => $status,
                'status_masuk' => $status,
                'status_pulang' => null,
                'wa_datang_status' => 'Belum Terkirim',
                'wa_pulang_status' => 'Belum Terkirim',
                'wa_alpa_status' => !empty($res['success']) ? 'Terkirim' : 'Gagal',
                'waktu_scan_datang' => null,
                'waktu_scan_pulang' => null,
                'pembina_scan' => $pembina,
                'pembina_pulang' => null
            ];
            array_unshift($list, $newRec);
            save_all_absen_gerbang($list);
        }
        return $res;
    } elseif ($kategori === 'pulang') {
        $msgTemplate = $cfg['template_pulang'] ?? "Assalamu'alaikum Wr. Wb. Pemberitahuan Presensi PP Miftahul Arifin Patokan. Ananda *{NAMA}* (Kelas {KELAS}) telah PULANG meninggalkan pondok pada pukul {WAKTU} WIB. Mohon dipantau kepulangannya. Terima kasih.";
        $jam = $existing['jam_pulang'] ?? $nowTime;
        $msg = str_replace(['{NAMA}', '{KELAS}', '{WAKTU}'], [$santri['nama'], $kelasSantri, $jam], $msgTemplate);
        $res = send_wa_message($targetWa, $msg);
        if ($foundIndex !== -1) {
            $list[$foundIndex]['wa_pulang_status'] = !empty($res['success']) ? 'Terkirim' : 'Gagal';
            save_all_absen_gerbang($list);
        }
        return $res;
    } elseif ($kategori === 'pulang_telat') {
        $msgTemplate = $cfg['template_pulang_telat'] ?? "Assalamu'alaikum Wr. Wb. Pemberitahuan Presensi PP Miftahul Arifin Patokan. Ananda *{NAMA}* (Kelas {KELAS}) tercatat PULANG TERLAMBAT pada pukul {WAKTU} WIB. Mohon dipantau kepulangannya. Terima kasih.";
        $jam = $existing['jam_pulang'] ?? $nowTime;
        $msg = str_replace(['{NAMA}', '{KELAS}', '{WAKTU}'], [$santri['nama'], $kelasSantri, $jam], $msgTemplate);
        $res = send_wa_message($targetWa, $msg);
        if ($foundIndex !== -1) {
            $list[$foundIndex]['wa_pulang_status'] = !empty($res['success']) ? 'Terkirim' : 'Gagal';
            save_all_absen_gerbang($list);
        }
        return $res;
    }

    return ['success' => false, 'error' => 'Kategori tidak valid'];
}

function broadcast_wa_kategori($kategori, $selectedNis = [], $pembina = 'Guru Piket') {
    $allSantri = get_all_santri();
    $list = get_all_absen_gerbang();
    $today = date('Y-m-d');

    // Build index of today's gate records
    $todayMap = [];
    foreach ($list as $r) {
        if ($r['tanggal'] === $today) {
            $todayMap[$r['santri_nis']] = $r;
        }
    }

    $targets = [];
    foreach ($allSantri as $s) {
        if (($s['status'] ?? 'Aktif') !== 'Aktif') continue;
        $nis = $s['nis'];
        if (!empty($selectedNis) && !in_array($nis, $selectedNis)) continue;

        $rec = $todayMap[$nis] ?? null;

        if ($kategori === 'masuk') {
            if ($rec && !empty($rec['jam_datang']) && in_array($rec['status_masuk'] ?? '', ['Tepat Waktu', 'Terlambat', 'Hadir'])) {
                // Anti kirim ganda: hanya yang Belum Terkirim atau Gagal
                if (($rec['wa_datang_status'] ?? '') !== 'Terkirim') {
                    $targets[] = $nis;
                }
            }
        } elseif ($kategori === 'tidak_masuk') {
            // Belum ada record atau statusnya Alpa/Izin/Sakit
            $st = $rec['status_masuk'] ?? 'Alpa';
            if (!$rec || empty($rec['jam_datang']) || in_array($st, ['Alpa', 'Izin', 'Sakit'])) {
                if (!$rec || ($rec['wa_alpa_status'] ?? '') !== 'Terkirim') {
                    $targets[] = $nis;
                }
            }
        } elseif ($kategori === 'pulang') {
            if ($rec && !empty($rec['jam_pulang']) && ($rec['status_pulang'] ?? '') !== 'Pulang Telat') {
                if (($rec['wa_pulang_status'] ?? '') !== 'Terkirim') {
                    $targets[] = $nis;
                }
            }
        } elseif ($kategori === 'pulang_telat') {
            if ($rec && !empty($rec['jam_pulang']) && ($rec['status_pulang'] ?? '') === 'Pulang Telat') {
                if (($rec['wa_pulang_status'] ?? '') !== 'Terkirim') {
                    $targets[] = $nis;
                }
            }
        }
    }

    $sent = 0;
    $failed = 0;

    foreach ($targets as $idx => $nis) {
        $res = send_single_wa_kategori($nis, $kategori, $pembina);
        if (!empty($res['success'])) {
            $sent++;
        } else {
            $failed++;
        }
        // Delay 1 detik antar pesan untuk keamanan dari blokir Fonnte
        if ($idx < count($targets) - 1) {
            usleep(1000000); // 1.0 detik
        }
    }

    return [
        'success' => true,
        'total' => count($targets),
        'sent' => $sent,
        'failed' => $failed,
        'message' => "Broadcast selesai: $sent pesan WhatsApp berhasil dikirim, $failed gagal."
    ];
}


// ==================== JADWAL PELAJARAN ====================

function get_all_jadwal() {
    if (!file_exists(JADWAL_FILE)) {
        // Init default sample schedule
        $samples = [
            ['id' => 1, 'jenjang' => 'SMP', 'kelas' => 'SMP Kelas 7', 'hari' => 'Senin', 'jam_mulai' => '07:30', 'jam_selesai' => '09:00', 'mapel' => 'Pendidikan Agama Islam (PAI)', 'guru' => 'Ustadz H. Sholehuddin, S.Pd.I', 'ruang' => 'R. SMP 1'],
            ['id' => 2, 'jenjang' => 'SMP', 'kelas' => 'SMP Kelas 8', 'hari' => 'Senin', 'jam_mulai' => '09:15', 'jam_selesai' => '10:45', 'mapel' => 'Matematika & IPA', 'guru' => 'Ustadzah Siti Fatimah, S.Pd.', 'ruang' => 'R. SMP 2'],
            ['id' => 3, 'jenjang' => 'SMA', 'kelas' => 'SMA Kelas 10', 'hari' => 'Selasa', 'jam_mulai' => '07:30', 'jam_selesai' => '09:00', 'mapel' => 'Biologi & Sains Terpadu', 'guru' => 'Ustadz Dr. Zainal Fanani, M.Pd.', 'ruang' => 'Lab IPA'],
            ['id' => 4, 'jenjang' => 'Madin', 'kelas' => 'Ula A', 'hari' => 'Sabtu', 'jam_mulai' => '14:00', 'jam_selesai' => '15:30', 'mapel' => 'Mabadi Fiqih & Tajwid Pegon', 'guru' => 'Ustadz Hasan Basri, S.Ud.', 'ruang' => 'Aula Madin'],
            ['id' => 5, 'jenjang' => 'Madin', 'kelas' => 'Wustho A', 'hari' => 'Ahad', 'jam_mulai' => '14:00', 'jam_selesai' => '15:30', 'mapel' => 'Jurumiyyah & Fathul Qorib', 'guru' => 'Ustadz Mahmud Al-Hafidz', 'ruang' => 'Halaqah 2']
        ];
        file_put_contents(JADWAL_FILE, json_encode($samples, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        return $samples;
    }
    $raw = file_get_contents(JADWAL_FILE);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function save_all_jadwal($list) {
    return file_put_contents(JADWAL_FILE, json_encode($list, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
}

function add_jadwal_item($data) {
    $list = get_all_jadwal();
    $id = time() . rand(10, 99);
    $item = [
        'id' => $id,
        'jenjang' => trim($data['jenjang'] ?? 'SMP'),
        'kelas' => trim($data['kelas'] ?? ''),
        'hari' => trim($data['hari'] ?? 'Senin'),
        'jam_mulai' => trim($data['jam_mulai'] ?? '07:30'),
        'jam_selesai' => trim($data['jam_selesai'] ?? '09:00'),
        'mapel' => trim($data['mapel'] ?? ''),
        'guru' => trim($data['guru'] ?? ''),
        'ruang' => trim($data['ruang'] ?? 'Kelas')
    ];
    array_unshift($list, $item);
    save_all_jadwal($list);
    return $item;
}

function delete_jadwal_item($id) {
    $list = get_all_jadwal();
    $filtered = array_values(array_filter($list, fn($j) => (string)$j['id'] !== (string)$id));
    return save_all_jadwal($filtered);
}

// ==================== JURNAL MENGAJAR GURU ====================

function get_all_jurnal() {
    if (!file_exists(JURNAL_FILE)) {
        $samples = [
            [
                'id' => 1,
                'guru_username' => 'guru',
                'guru_nama' => 'Ustadz H. Sholehuddin, S.Pd.I',
                'tanggal' => date('Y-m-d'),
                'jenjang' => 'SMP',
                'kelas' => 'SMP Kelas 7',
                'mapel' => 'Pendidikan Agama Islam (PAI)',
                'jam_ke' => '1 - 2',
                'materi' => 'Thaharah dan Praktik Wudhu Sesuai Kaidah Fiqih',
                'catatan_kelas' => 'Santri sangat antusias, seluruh materi tersampaikan tuntas.',
                'hadir' => 28,
                'sakit' => 1,
                'izin' => 1,
                'alpa' => 0,
                'status_pertemuan' => 'Selesai'
            ]
        ];
        file_put_contents(JURNAL_FILE, json_encode($samples, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        return $samples;
    }
    $raw = file_get_contents(JURNAL_FILE);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function save_all_jurnal($list) {
    return file_put_contents(JURNAL_FILE, json_encode($list, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
}

function add_jurnal_item($data) {
    $list = get_all_jurnal();
    $id = time() . rand(10, 99);
    $item = [
        'id' => $id,
        'guru_username' => trim($data['guru_username'] ?? 'guru'),
        'guru_nama' => trim($data['guru_nama'] ?? 'Dewan Guru'),
        'tanggal' => trim($data['tanggal'] ?? date('Y-m-d')),
        'jenjang' => trim($data['jenjang'] ?? 'SMP'),
        'kelas' => trim($data['kelas'] ?? ''),
        'mapel' => trim($data['mapel'] ?? ''),
        'jam_ke' => trim($data['jam_ke'] ?? '1'),
        'materi' => trim($data['materi'] ?? ''),
        'catatan_kelas' => trim($data['catatan_kelas'] ?? ''),
        'hadir' => (int)($data['hadir'] ?? 0),
        'sakit' => (int)($data['sakit'] ?? 0),
        'izin' => (int)($data['izin'] ?? 0),
        'alpa' => (int)($data['alpa'] ?? 0),
        'status_pertemuan' => trim($data['status_pertemuan'] ?? 'Selesai')
    ];
    array_unshift($list, $item);
    save_all_jurnal($list);
    return $item;
}

// ==================== ABSENSI KELAS PER MAPEL (AKADEMIK NILAI) ====================

function get_all_absensi_kelas() {
    if (!file_exists(ABSEN_KELAS_FILE)) return [];
    $raw = file_get_contents(ABSEN_KELAS_FILE);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function save_absensi_kelas_records($records) {
    $existing = get_all_absensi_kelas();
    foreach ($records as $r) {
        if (empty($r['id'])) {
            $r['id'] = time() . rand(100, 999);
        }
        array_unshift($existing, $r);
    }
    return file_put_contents(ABSEN_KELAS_FILE, json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
}

function update_absensi_kelas_record($id, $status, $catatan = null) {
    $list = get_all_absensi_kelas();
    foreach ($list as &$r) {
        if ((string)($r['id'] ?? '') === (string)$id) {
            $r['status'] = $status;
            if ($catatan !== null) {
                $r['catatan'] = $catatan;
            }
            $r['updated_at'] = date('Y-m-d H:i:s');
            file_put_contents(ABSEN_KELAS_FILE, json_encode($list, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            return $r;
        }
    }
    return false;
}

function delete_absensi_kelas_record($id) {
    $list = get_all_absensi_kelas();
    $filtered = array_values(array_filter($list, fn($r) => (string)($r['id'] ?? '') !== (string)$id));
    return file_put_contents(ABSEN_KELAS_FILE, json_encode($filtered, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
}

function update_jurnal_item($id, $data) {
    $list = get_all_jurnal();
    foreach ($list as &$item) {
        if ((string)($item['id'] ?? '') === (string)$id) {
            if (isset($data['tanggal'])) $item['tanggal'] = trim($data['tanggal']);
            if (isset($data['kelas'])) $item['kelas'] = trim($data['kelas']);
            if (isset($data['mapel'])) $item['mapel'] = trim($data['mapel']);
            if (isset($data['materi'])) $item['materi'] = trim($data['materi']);
            if (isset($data['catatan_kelas'])) $item['catatan_kelas'] = trim($data['catatan_kelas']);
            elseif (isset($data['catatan'])) $item['catatan_kelas'] = trim($data['catatan']);
            if (isset($data['jam_ke'])) $item['jam_ke'] = trim($data['jam_ke']);
            $item['updated_at'] = date('Y-m-d H:i:s');
            save_all_jurnal($list);
            return $item;
        }
    }
    return false;
}

function delete_jurnal_item($id) {
    $list = get_all_jurnal();
    $filtered = array_values(array_filter($list, fn($j) => (string)($j['id'] ?? '') !== (string)$id));
    return save_all_jurnal($filtered);
}

if (!function_exists('update_absensi_kelas_item')) {
    function update_absensi_kelas_item($id, $status, $catatan = null) {
        return update_absensi_kelas_record($id, $status, $catatan);
    }
}

if (!function_exists('delete_absensi_kelas_item')) {
    function delete_absensi_kelas_item($id) {
        return delete_absensi_kelas_record($id);
    }
}

if (!function_exists('update_jurnal_guru_item')) {
    function update_jurnal_guru_item($id, $data) {
        return update_jurnal_item($id, $data);
    }
}

if (!function_exists('delete_jurnal_guru_item')) {
    function delete_jurnal_guru_item($id) {
        return delete_jurnal_item($id);
    }
}

// ==================== KEUANGAN & SPP MULTI-UNIT ====================

function get_all_spp() {
    if (!file_exists(SPP_FILE)) {
        // Init default sample bills
        $samples = [
            [
                'id' => 1,
                'santri_nis' => 'MIFA-2024-001',
                'nama_santri' => 'Muhammad Rizky Fauzan',
                'jenis_unit' => 'Pondok/Asrama',
                'periode_bulan' => (int)date('n'),
                'periode_tahun' => (int)date('Y'),
                'nominal' => 350000,
                'status' => 'Lunas',
                'tanggal_bayar' => date('Y-m-d H:i:s'),
                'metode' => 'Tunai (Kasir)',
                'no_kwitansi' => 'KW-SPP-' . date('Ym') . '-001',
                'petugas' => 'Bendahara Pesantren'
            ],
            [
                'id' => 2,
                'santri_nis' => 'MIFA-2024-001',
                'nama_santri' => 'Muhammad Rizky Fauzan',
                'jenis_unit' => 'SMP',
                'periode_bulan' => (int)date('n'),
                'periode_tahun' => (int)date('Y'),
                'nominal' => 150000,
                'status' => 'Lunas',
                'tanggal_bayar' => date('Y-m-d H:i:s'),
                'metode' => 'Transfer Bank BSI',
                'no_kwitansi' => 'KW-SPP-' . date('Ym') . '-002',
                'petugas' => 'Bendahara Pesantren'
            ],
            [
                'id' => 3,
                'santri_nis' => 'MIFA-2024-002',
                'nama_santri' => 'Ahmad Dani Ramadhan',
                'jenis_unit' => 'Madin',
                'periode_bulan' => (int)date('n'),
                'periode_tahun' => (int)date('Y'),
                'nominal' => 75000,
                'status' => 'Belum Lunas',
                'tanggal_bayar' => null,
                'metode' => null,
                'no_kwitansi' => null,
                'petugas' => null
            ]
        ];
        file_put_contents(SPP_FILE, json_encode($samples, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        return $samples;
    }
    $raw = file_get_contents(SPP_FILE);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function get_spp_config() {
    $default = [
        'nama_tagihan_pondok' => 'Syahriah / Bulanan Pondok',
        'nominal_pondok' => 350000,
        'rincian_pondok' => [
            ['nama' => 'Syahriah / SPP Pondok', 'nominal' => 150000],
            ['nama' => 'Uang Makan / Dapur', 'nominal' => 150000],
            ['nama' => 'Listrik, Air & Asrama', 'nominal' => 50000]
        ],
        'nama_tagihan_ekstra' => 'Ekstra Sekolah Formal',
        'nominal_ekstra' => 50000,
        'rincian_ekstra' => [
            ['nama' => 'Ekstra Kurikuler & Pramuka', 'nominal' => 25000],
            ['nama' => 'Kegiatan OSIS & Praktikum', 'nominal' => 25000]
        ],
        'mondok_plus_formal_kena_ekstra' => 1,
        'nama_bank' => 'BSI (Bank Syariah Indonesia)',
        'no_rekening' => '7123456789',
        'atas_nama_rekening' => 'PP Miftahul Arifin',
        'lokasi_bayar_manual' => 'Bendahara Sekolah atau Yayasan PP Miftahul Arifin',
        'info_pembayaran' => 'Pembayaran dapat dilakukan secara Manual (datang langsung ke Bendahara Sekolah / Yayasan) atau Transfer Bank dengan melampirkan bukti pembayaran.',
        'wa_bendahara' => '085258954754'
    ];
    if (!file_exists(SPP_CONFIG_FILE)) {
        return $default;
    }
    $data = json_decode(file_get_contents(SPP_CONFIG_FILE), true);
    return is_array($data) ? array_merge($default, $data) : $default;
}

function is_santri_formal($santri) {
    $sf = strtolower(trim((string)($santri['sekolah_formal'] ?? '')));
    if ($sf === '' || $sf === '-') return false;
    if (strpos($sf, 'salaf') !== false || strpos($sf, 'non-formal') !== false) return false;
    return true;
}

function save_spp_config($cfg) {
    return file_put_contents(SPP_CONFIG_FILE, json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
}

function is_santri_mondok($santri) {
    $asrama = strtolower(trim((string)($santri['asrama'] ?? '')));
    $status = strtolower(trim((string)($santri['status_mondok'] ?? '')));
    if ($asrama !== '' && $asrama !== '-') {
        if (strpos($asrama, 'tidak mondok') !== false || strpos($asrama, 'laju') !== false) {
            return false;
        }
        return true;
    }
    if ($status === '' || $status === '-' || strpos($status, 'tidak mondok') !== false) {
        return false;
    }
    return true;
}

function spp_month_to_int($bulan) {
    if (is_numeric($bulan)) {
        $n = (int)$bulan;
        return ($n >= 1 && $n <= 12) ? $n : (int)date('n');
    }
    $map = [
        'januari' => 1, 'january' => 1, 'februari' => 2, 'february' => 2,
        'maret' => 3, 'march' => 3, 'april' => 4, 'mei' => 5, 'may' => 5,
        'juni' => 6, 'june' => 6, 'juli' => 7, 'july' => 7,
        'agustus' => 8, 'august' => 8, 'september' => 9, 'oktober' => 10, 'october' => 10,
        'november' => 11, 'desember' => 12, 'december' => 12
    ];
    $key = strtolower(trim((string)$bulan));
    return $map[$key] ?? (int)date('n');
}

function spp_int_to_month($num) {
    $months = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
    return $months[(int)$num] ?? (string)$num;
}

function save_all_spp($list) {
    return file_put_contents(SPP_FILE, json_encode($list, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
}

function add_spp_bill($nis, $unit, $bulan, $tahun, $nominal) {
    $santri = find_santri_by_nis($nis);
    if (!$santri) return false;

    $list = get_all_spp();
    $id = time() . rand(10, 99);
    $newBill = [
        'id' => $id,
        'santri_nis' => $santri['nis'],
        'nama_santri' => $santri['nama'],
        'jenis_unit' => $unit,
        'periode_bulan' => spp_month_to_int($bulan),
        'periode_tahun' => (int)$tahun,
        'nominal' => (float)$nominal,
        'status' => 'Belum Lunas',
        'tanggal_bayar' => null,
        'metode' => null,
        'no_kwitansi' => null,
        'petugas' => null
    ];
    array_unshift($list, $newBill);
    save_all_spp($list);
    return $newBill;
}

function generate_spp_batch($bulan, $tahun, $includeMondok = true, $includeTidakMondok = true) {
    $cfg = get_spp_config();
    $blnInt = spp_month_to_int($bulan);
    $thnInt = (int)$tahun;
    $allSantri = get_all_santri();
    $list = get_all_spp();

    $existingKeys = [];
    foreach ($list as $b) {
        $key = trim((string)($b['santri_nis'] ?? '')) . '|' . ((int)($b['periode_bulan'] ?? 0)) . '|' . ((int)($b['periode_tahun'] ?? 0)) . '|' . strtolower(trim((string)($b['jenis_unit'] ?? ($b['unit'] ?? ''))));
        $existingKeys[$key] = true;
    }

    $created = 0;
    $skipped = 0;
    $baseId = time();

    foreach ($allSantri as $s) {
        $nis = trim((string)($s['nis'] ?? ''));
        if ($nis === '') continue;
        $isMondok = is_santri_mondok($s);
        $isFormal = is_santri_formal($s);

        if ($isMondok && !$includeMondok) continue;
        if (!$isMondok && !$includeTidakMondok) continue;

        $itemsToCreate = [];
        if ($isMondok) {
            $itemsToCreate[] = [
                'unit' => $cfg['nama_tagihan_pondok'] ?: 'Syahriah / Bulanan Pondok',
                'kat' => 'pondok',
                'nom' => (float)($cfg['nominal_pondok'] ?? 350000),
                'rincian' => $cfg['rincian_pondok'] ?? []
            ];
            if ($isFormal && !empty($cfg['mondok_plus_formal_kena_ekstra'])) {
                $itemsToCreate[] = [
                    'unit' => $cfg['nama_tagihan_ekstra'] ?: 'Ekstra Sekolah Formal',
                    'kat' => 'ekstra',
                    'nom' => (float)($cfg['nominal_ekstra'] ?? 50000),
                    'rincian' => $cfg['rincian_ekstra'] ?? []
                ];
            }
        } else {
            $itemsToCreate[] = [
                'unit' => $cfg['nama_tagihan_ekstra'] ?: 'Ekstra Sekolah Formal',
                'kat' => 'ekstra',
                'nom' => (float)($cfg['nominal_ekstra'] ?? 50000),
                'rincian' => $cfg['rincian_ekstra'] ?? []
            ];
        }

        foreach ($itemsToCreate as $it) {
            if ($it['nom'] <= 0) continue;
            $key = $nis . '|' . $blnInt . '|' . $thnInt . '|' . strtolower(trim($it['unit']));
            if (isset($existingKeys[$key])) {
                $skipped++;
                continue;
            }
            $baseId++;
            $newBill = [
                'id' => (string)$baseId . str_pad((string)$created, 2, '0', STR_PAD_LEFT),
                'santri_nis' => $nis,
                'nama_santri' => $s['nama'] ?? '',
                'jenis_unit' => $it['unit'],
                'kategori_sistem' => $it['kat'],
                'rincian' => $it['rincian'],
                'periode_bulan' => $blnInt,
                'periode_tahun' => $thnInt,
                'nominal' => $it['nom'],
                'status' => 'Belum Lunas',
                'tanggal_bayar' => null,
                'metode' => null,
                'no_kwitansi' => null,
                'petugas' => null
            ];
            array_unshift($list, $newBill);
            $existingKeys[$key] = true;
            $created++;
        }
    }

    if ($created > 0) {
        save_all_spp($list);
    }
    return ['created' => $created, 'skipped' => $skipped];
}

function delete_spp_bill($id) {
    $list = get_all_spp();
    $filtered = array_values(array_filter($list, fn($b) => (string)($b['id'] ?? '') !== (string)$id));
    return save_all_spp($filtered);
}

function submit_spp_bukti_transfer($id, $buktiPath, $catatan = '') {
    $list = get_all_spp();
    $updated = null;
    foreach ($list as &$bill) {
        if ((string)($bill['id'] ?? '') === (string)$id) {
            $bill['status'] = 'Menunggu Verifikasi';
            $bill['metode'] = 'Transfer Bank';
            $bill['bukti_bayar'] = $buktiPath;
            $bill['tanggal_upload_bukti'] = date('Y-m-d H:i:s');
            if ($catatan !== '') {
                $bill['catatan_wali'] = $catatan;
            }
            $updated = $bill;
            break;
        }
    }
    if ($updated) {
        save_all_spp($list);
    }
    return $updated;
}

function reject_spp_bukti_transfer($id) {
    $list = get_all_spp();
    $updated = null;
    foreach ($list as &$bill) {
        if ((string)($bill['id'] ?? '') === (string)$id) {
            $bill['status'] = 'Belum Lunas';
            $bill['bukti_bayar'] = null;
            $bill['tanggal_upload_bukti'] = null;
            $updated = $bill;
            break;
        }
    }
    if ($updated) {
        save_all_spp($list);
    }
    return $updated;
}

function pay_spp_bill($id, $metode = 'Tunai', $petugas = 'Kasir') {
    $list = get_all_spp();
    $paidBill = null;
    foreach ($list as &$bill) {
        if ((string)$bill['id'] === (string)$id) {
            $bill['status'] = 'Lunas';
            $bill['tanggal_bayar'] = date('Y-m-d H:i:s');
            $bill['metode'] = $metode;
            $bill['no_kwitansi'] = 'KW-SPP-' . date('Ym') . '-' . rand(100, 999);
            $bill['petugas'] = $petugas;
            $paidBill = $bill;
            break;
        }
    }
    save_all_spp($list);
    return $paidBill;
}

function get_spp_by_santri($nis) {
    $all = get_all_spp();
    return array_values(array_filter($all, fn($b) => trim((string)($b['santri_nis'] ?? '')) === trim((string)$nis)));
}

function filter_spp_for_santri($bills, $santri) {
    $isMondok = is_santri_mondok($santri);
    $isFormal = is_santri_formal($santri);
    return array_values(array_filter($bills, function($b) use ($isMondok, $isFormal) {
        $unit = strtolower(trim((string)($b['jenis_unit'] ?? ($b['unit'] ?? ''))));
        $kat = strtolower(trim((string)($b['kategori_sistem'] ?? '')));
        if (!$isMondok) {
            // Anak tidak mondok: HANYA tampilkan ekstra (sembunyikan tagihan bulanan pondok/asrama/syahriah)
            if ($kat === 'ekstra') return true;
            if (strpos($unit, 'ekstra') !== false || strpos($unit, 'extra') !== false) return true;
            return false;
        } else {
            // Anak mondok: tampilkan tagihan bulanan pondok; jika juga sekolah formal, tampilkan ekstra juga
            if ($kat === 'pondok') return true;
            if (strpos($unit, 'pondok') !== false || strpos($unit, 'asrama') !== false || strpos($unit, 'syahriah') !== false || strpos($unit, 'madin') !== false) return true;
            if ($isFormal && ($kat === 'ekstra' || strpos($unit, 'ekstra') !== false || strpos($unit, 'smp') !== false || strpos($unit, 'sma') !== false)) {
                return true;
            }
            return $kat !== 'ekstra';
        }
    }));
}

// ==================== MANAJEMEN AKUN & MULTI-ROLE ====================

function get_all_users() {
    if (!file_exists(USERS_FILE)) {
        $defaultUsers = [
            [
                'id' => 1,
                'username' => 'admin',
                'password' => 'admin123',
                'nama_lengkap' => 'Administrator Utama',
                'role' => 'admin',
                'email_wa' => '082141234567',
                'status' => 'Aktif',
                'created_at' => date('Y-m-d H:i:s')
            ],
            [
                'id' => 2,
                'username' => 'guru',
                'password' => 'guru123',
                'nama_lengkap' => 'Ustadz H. Sholehuddin, S.Pd.I',
                'role' => 'guru',
                'email_wa' => '081234567891',
                'status' => 'Aktif',
                'created_at' => date('Y-m-d H:i:s')
            ],
            [
                'id' => 3,
                'username' => 'piket',
                'password' => 'piket123',
                'nama_lengkap' => 'Ustadz Ahmad Fauzi (Guru Piket)',
                'role' => 'guru_piket',
                'email_wa' => '081234567892',
                'status' => 'Aktif',
                'created_at' => date('Y-m-d H:i:s')
            ],
            [
                'id' => 4,
                'username' => 'yayasan',
                'password' => 'yayasan123',
                'nama_lengkap' => 'Pengurus Yayasan Miftahul Arifin',
                'role' => 'yayasan',
                'email_wa' => '081234567893',
                'status' => 'Aktif',
                'created_at' => date('Y-m-d H:i:s')
            ],
            [
                'id' => 5,
                'username' => 'wali_santri',
                'password' => 'wali123',
                'nama_lengkap' => 'H. Abdullah (Wali Santri)',
                'role' => 'wali',
                'email_wa' => '081234567890',
                'status' => 'Aktif',
                'santri_nis_list' => ['MIFA-2024-001', 'MIFA-2024-002'], // Dukungan Multi-Anak!
                'created_at' => date('Y-m-d H:i:s')
            ]
        ];
        file_put_contents(USERS_FILE, json_encode($defaultUsers, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        return $defaultUsers;
    }
    $raw = file_get_contents(USERS_FILE);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function save_all_users($list) {
    return file_put_contents(USERS_FILE, json_encode($list, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
}

function find_user_by_username($username) {
    $users = get_all_users();
    $target = strtolower(trim($username));
    foreach ($users as $u) {
        if (strtolower($u['username']) === $target || (!empty($u['email_wa']) && trim($u['email_wa']) === trim($username))) {
            return $u;
        }
    }
    return null;
}

function add_user_account($data) {
    $users = get_all_users();
    $id = time() . rand(10, 99);
    $newUser = [
        'id' => $id,
        'username' => trim($data['username'] ?? ''),
        'password' => trim($data['password'] ?? '123456'),
        'nama_lengkap' => trim($data['nama_lengkap'] ?? ''),
        'role' => trim($data['role'] ?? 'guru'),
        'email_wa' => trim($data['email_wa'] ?? ''),
        'status' => trim($data['status'] ?? 'Aktif'),
        'santri_nis_list' => is_array($data['santri_nis_list'] ?? null) ? $data['santri_nis_list'] : [],
        'created_at' => date('Y-m-d H:i:s')
    ];
    array_unshift($users, $newUser);
    save_all_users($users);
    return $newUser;
}

function update_user_account($id, $data) {
    $users = get_all_users();
    foreach ($users as &$u) {
        if ((string)$u['id'] === (string)$id) {
            $u['nama_lengkap'] = trim($data['nama_lengkap'] ?? $u['nama_lengkap']);
            $u['role'] = trim($data['role'] ?? $u['role']);
            $u['email_wa'] = trim($data['email_wa'] ?? $u['email_wa']);
            $u['status'] = trim($data['status'] ?? $u['status']);
            if (!empty($data['password'])) {
                $u['password'] = trim($data['password']);
            }
            if (isset($data['santri_nis_list'])) {
                $u['santri_nis_list'] = is_array($data['santri_nis_list']) ? $data['santri_nis_list'] : [];
            }
            break;
        }
    }
    return save_all_users($users);
}

function delete_user_account($id) {
    $users = get_all_users();
    $filtered = array_values(array_filter($users, fn($u) => (string)$u['id'] !== (string)$id));
    return save_all_users($filtered);
}

function get_wali_children($username, $waliNis = '') {
    $allSantri = get_all_santri();
    if ($waliNis !== '') {
        $target = find_santri_by_nis($waliNis);
        if (!$target) return [];
        $matched = [$target];
        $targetWa = trim((string)($target['no_wa_ortu'] ?? ($target['wa_wali'] ?? '')));
        if ($targetWa !== '' && preg_match('/\d{6,}/', $targetWa)) {
            foreach ($allSantri as $s) {
                if ($s['nis'] === $target['nis']) continue;
                $sWa = trim((string)($s['no_wa_ortu'] ?? ($s['wa_wali'] ?? '')));
                if ($sWa === $targetWa) {
                    $matched[] = $s;
                }
            }
        }
        return $matched;
    }

    $user = find_user_by_username($username);
    if (!$user || ($user['role'] ?? '') !== 'wali') {
        return [];
    }
    $nisList = $user['santri_nis_list'] ?? [];
    $matched = [];
    foreach ($allSantri as $s) {
        if (in_array($s['nis'], $nisList) || (!empty($user['email_wa']) && ($s['wa_wali'] ?? '') === $user['email_wa'])) {
            $matched[] = $s;
        }
    }
    return $matched;
}

// ==================== PRESENSI & ABSENSI DEWAN GURU (FOTO & GPS) ====================

function get_absen_guru_config() {
    $default = [
        'lat_sekolah' => -7.816400,
        'lng_sekolah' => 113.208100,
        'radius_meter' => 100,
        'jam_masuk_guru' => '07:00',
        'jam_pulang_guru' => '14:00',
        'hari_libur' => ['Jumat', 'Ahad']
    ];

    if (!file_exists(CONFIG_ABSEN_GURU_FILE)) {
        save_absen_guru_config($default);
        return $default;
    }

    $raw = @file_get_contents(CONFIG_ABSEN_GURU_FILE);
    $data = json_decode($raw, true);
    if (!is_array($data)) return $default;

    return array_merge($default, $data);
}

function save_absen_guru_config($cfg) {
    $dir = dirname(CONFIG_ABSEN_GURU_FILE);
    if (!is_dir($dir)) @mkdir($dir, 0777, true);
    return file_put_contents(CONFIG_ABSEN_GURU_FILE, json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
}

function haversine_distance($lat1, $lon1, $lat2, $lon2) {
    if (empty($lat1) || empty($lon1) || empty($lat2) || empty($lon2)) {
        return 999999;
    }
    $earthRadius = 6371000; // in meters
    $dLat = deg2rad((float)$lat2 - (float)$lat1);
    $dLon = deg2rad((float)$lon2 - (float)$lon1);
    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad((float)$lat1)) * cos(deg2rad((float)$lat2)) *
         sin($dLon / 2) * sin($dLon / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return (int)round($earthRadius * $c);
}

function get_all_absen_guru() {
    if (!file_exists(ABSEN_GURU_FILE)) {
        $today = date('Y-m-d');
        $hariList = ['Sunday' => 'Ahad', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => "Jum'at", 'Saturday' => 'Sabtu'];
        $bulanList = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
        $dtObj = strtotime($today);
        $hariStr = $hariList[date('l', $dtObj)] ?? date('l', $dtObj);
        $bulanStr = $bulanList[(int)date('m', $dtObj)] ?? date('m', $dtObj);
        $tglFormat = $hariStr . ', ' . date('d', $dtObj) . ' ' . $bulanStr . ' ' . date('Y', $dtObj);

        $defaultSamples = [
            [
                'id' => 'absguru-1',
                'guru_id' => 'guru-3',
                'guru_nama' => 'Ustadz Ahmad Fauzi, S.Kom.',
                'jabatan' => 'Guru Komputer & IT',
                'tanggal' => $today,
                'jam_masuk' => '06:45:12',
                'jam_pulang' => '14:05:20',
                'status' => 'Tepat Waktu',
                'menit_telat' => 0,
                'foto_bukti' => 'images/avatar-guru-putra.svg',
                'foto' => 'images/avatar-guru-putra.svg',
                'latitude' => -7.816405,
                'longitude' => 113.208105,
                'jarak_meter' => 8,
                'catatan' => 'Presensi hadir KBM Lab Komputer',
                'tanggal_format' => $tglFormat,
                'waktu_lengkap' => $tglFormat . ' 06:45 WIB',
                'created_at' => date('Y-m-d 06:45:12')
            ],
            [
                'id' => 'absguru-2',
                'guru_id' => 'guru-1',
                'guru_nama' => 'Ustadz H. Sholehuddin, S.Pd.I',
                'jabatan' => 'Kepala Madin & Pengajar Fiqih',
                'tanggal' => $today,
                'jam_masuk' => '06:50:35',
                'jam_pulang' => '',
                'status' => 'Tepat Waktu',
                'menit_telat' => 0,
                'foto_bukti' => 'images/avatar-guru-putra.svg',
                'foto' => 'images/avatar-guru-putra.svg',
                'latitude' => -7.816398,
                'longitude' => 113.208112,
                'jarak_meter' => 12,
                'catatan' => 'Presensi hadir KBM Kitab Fathul Qorib',
                'tanggal_format' => $tglFormat,
                'waktu_lengkap' => $tglFormat . ' 06:50 WIB',
                'created_at' => date('Y-m-d 06:50:35')
            ]
        ];
        save_all_absen_guru($defaultSamples);
        return $defaultSamples;
    }

    $raw = @file_get_contents(ABSEN_GURU_FILE);
    $data = json_decode($raw, true);
    if (!is_array($data)) return [];

    // Normalisasi struktur data
    foreach ($data as &$row) {
        if (!isset($row['jam_masuk'])) {
            $row['jam_masuk'] = $row['jam'] ?? '';
        }
        if (!isset($row['jam_pulang'])) {
            $row['jam_pulang'] = '';
        }
        if (!isset($row['status']) || $row['status'] === 'Hadir') {
            $row['status'] = 'Tepat Waktu';
        }
        if (!isset($row['menit_telat'])) {
            $row['menit_telat'] = 0;
        }
        if (!isset($row['foto_bukti'])) {
            $row['foto_bukti'] = $row['foto'] ?? '';
        }
        if (!isset($row['foto'])) {
            $row['foto'] = $row['foto_bukti'];
        }
        if (!isset($row['catatan'])) {
            $row['catatan'] = $row['keterangan'] ?? '';
        }
        if (!isset($row['jarak_meter'])) {
            $row['jarak_meter'] = 15;
        }
        if (!isset($row['latitude'])) {
            $row['latitude'] = -7.816400;
        }
        if (!isset($row['longitude'])) {
            $row['longitude'] = 113.208100;
        }
    }

    usort($data, function($a, $b) {
        $tA = ($a['tanggal'] ?? '') . ' ' . ($a['jam_masuk'] ?? ($a['jam'] ?? ''));
        $tB = ($b['tanggal'] ?? '') . ' ' . ($b['jam_masuk'] ?? ($b['jam'] ?? ''));
        return strcmp($tB, $tA);
    });

    return $data;
}

function save_all_absen_guru($list) {
    $dir = dirname(ABSEN_GURU_FILE);
    if (!is_dir($dir)) @mkdir($dir, 0777, true);
    return file_put_contents(ABSEN_GURU_FILE, json_encode($list, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
}

function add_absen_guru($data, $fotoBase64 = '') {
    return record_presensi_guru_mandiri($data, $fotoBase64);
}

function record_presensi_guru_mandiri($data, $fotoBase64 = '') {
    $list = get_all_absen_guru();
    $config = get_absen_guru_config();

    $guruId = trim($data['guru_id'] ?? '');
    $guruNama = trim($data['guru_nama'] ?? '');
    $jabatan = trim($data['jabatan'] ?? 'Dewan Guru');
    $tipe = strtolower(trim($data['tipe'] ?? 'masuk')); // 'masuk', 'pulang', 'izin', 'sakit'
    $tgl = !empty($data['tanggal']) ? trim($data['tanggal']) : date('Y-m-d');
    $jamNow = date('H:i:s');

    $latUser = (float)($data['latitude'] ?? 0);
    $lngUser = (float)($data['longitude'] ?? 0);
    $catatan = trim($data['catatan'] ?? '');

    // Hitung jarak Haversine ke titik koordinat pesantren
    $jarakMeter = 0;
    if ($latUser != 0 && $lngUser != 0) {
        $jarakMeter = haversine_distance($config['lat_sekolah'], $config['lng_sekolah'], $latUser, $lngUser);
    } elseif (isset($data['jarak_meter'])) {
        $jarakMeter = (int)$data['jarak_meter'];
    }

    // Validasi radius jika bukan Izin / Sakit
    $isIzinOrSakit = in_array($tipe, ['izin', 'sakit']);
    if (!$isIzinOrSakit && $latUser != 0 && $lngUser != 0 && $jarakMeter > (int)$config['radius_meter']) {
        return [
            'success' => false,
            'message' => "Presensi ditolak: Anda berada di luar area pesantren (Jarak: {$jarakMeter} meter, Maksimal radius: {$config['radius_meter']} meter)."
        ];
    }

    // Simpan foto selfie jika ada
    $fotoPath = '';
    $isManualKamera = !empty($data['is_manual_kamera']);
    if (!empty($fotoBase64)) {
        if (!is_dir(UPLOAD_DIR_PRESENSI_GURU)) {
            @mkdir(UPLOAD_DIR_PRESENSI_GURU, 0777, true);
        }

        if (preg_match('/^data:image\/(\w+);base64,/', $fotoBase64, $type)) {
            $dataImg = substr($fotoBase64, strpos($fotoBase64, ',') + 1);
            $ext = strtolower($type[1]);
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                $ext = 'jpg';
            }
        } else {
            $dataImg = $fotoBase64;
            $ext = 'jpg';
        }

        $decoded = base64_decode($dataImg);
        if ($decoded !== false) {
            $fileName = 'presensi_' . $guruId . '_' . date('Ymd_His') . '.' . $ext;
            $targetFile = UPLOAD_DIR_PRESENSI_GURU . $fileName;
            if (file_put_contents($targetFile, $decoded) !== false) {
                $fotoPath = 'uploads/presensi_guru/' . $fileName;
            }
        }
    } else {
        // Jika tidak ada foto (misal mode absen manual kamera HP rusak), gunakan avatar resmi guru
        $guru = find_guru_by_id($guruId);
        $fotoPath = !empty($guru['foto']) ? $guru['foto'] : 'images/avatar-guru-putra.svg';
    }

    if ($isManualKamera && stripos($catatan, 'kamera') === false) {
        $catatan = (!empty($catatan) ? ($catatan . ' • ') : '') . 'Absen Manual (Kamera HP Rusak / Tidak Berfungsi)';
    }

    // Format tanggal Indonesia
    $hariList = ['Sunday' => 'Ahad', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => "Jum'at", 'Saturday' => 'Sabtu'];
    $bulanList = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
    $dtObj = strtotime($tgl);
    $hariStr = $hariList[date('l', $dtObj)] ?? date('l', $dtObj);
    $bulanStr = $bulanList[(int)date('m', $dtObj)] ?? date('m', $dtObj);
    $tglFormat = $hariStr . ', ' . date('d', $dtObj) . ' ' . $bulanStr . ' ' . date('Y', $dtObj);

    // Cari apakah guru sudah memiliki entri presensi hari ini
    $todayIndex = -1;
    foreach ($list as $idx => $item) {
        if (($item['guru_id'] ?? '') === $guruId && ($item['tanggal'] ?? '') === $tgl) {
            $todayIndex = $idx;
            break;
        }
    }

    if ($tipe === 'pulang') {
        if ($todayIndex >= 0) {
            $list[$todayIndex]['jam_pulang'] = $jamNow;
            if (!empty($fotoPath)) {
                $list[$todayIndex]['foto_pulang'] = $fotoPath;
            }
            if (!empty($catatan)) {
                $list[$todayIndex]['catatan'] = (!empty($list[$todayIndex]['catatan']) ? $list[$todayIndex]['catatan'] . ' | ' : '') . 'Pulang: ' . $catatan;
            }
            save_all_absen_guru($list);
            return [
                'success' => true,
                'message' => "Presensi Pulang berhasil dicatat pukul {$jamNow} WIB.",
                'data' => $list[$todayIndex]
            ];
        } else {
            $newEntry = [
                'id' => 'absguru-' . time() . '-' . rand(100, 999),
                'guru_id' => $guruId,
                'guru_nama' => $guruNama,
                'jabatan' => $jabatan,
                'tanggal' => $tgl,
                'jam_masuk' => '',
                'jam_pulang' => $jamNow,
                'status' => 'Tepat Waktu',
                'menit_telat' => 0,
                'foto_bukti' => $fotoPath,
                'foto' => $fotoPath,
                'latitude' => $latUser,
                'longitude' => $lngUser,
                'jarak_meter' => $jarakMeter,
                'catatan' => !empty($catatan) ? $catatan : 'Presensi Pulang Langsung',
                'tanggal_format' => $tglFormat,
                'waktu_lengkap' => $tglFormat . ' ' . substr($jamNow, 0, 5) . ' WIB',
                'created_at' => date('Y-m-d H:i:s')
            ];
            array_unshift($list, $newEntry);
            save_all_absen_guru($list);
            return [
                'success' => true,
                'message' => "Presensi Pulang berhasil dicatat pukul {$jamNow} WIB.",
                'data' => $newEntry
            ];
        }
    }

    // Tipe Masuk / Izin / Sakit
    $status = 'Tepat Waktu';
    $menitTelat = 0;

    if ($tipe === 'izin') {
        $status = 'Izin';
    } elseif ($tipe === 'sakit') {
        $status = 'Sakit';
    } else {
        $jamMasukBatas = !empty($config['jam_masuk_guru']) ? trim($config['jam_masuk_guru']) : '07:00';
        $batasWaktu = (strlen($jamMasukBatas) === 5) ? ($jamMasukBatas . ':00') : $jamMasukBatas;
        $diffSeconds = strtotime($tgl . ' ' . $jamNow) - strtotime($tgl . ' ' . $batasWaktu);
        if ($diffSeconds > 0) {
            $status = 'Terlambat';
            $menitTelat = (int)ceil($diffSeconds / 60);
        } else {
            $status = 'Tepat Waktu';
            $menitTelat = 0;
        }
    }

    if ($todayIndex >= 0) {
        $list[$todayIndex]['status'] = $status;
        $list[$todayIndex]['menit_telat'] = $menitTelat;
        $list[$todayIndex]['jam_masuk'] = $jamNow;
        if (!empty($fotoPath)) {
            $list[$todayIndex]['foto_bukti'] = $fotoPath;
            $list[$todayIndex]['foto'] = $fotoPath;
        }
        $list[$todayIndex]['latitude'] = $latUser;
        $list[$todayIndex]['longitude'] = $lngUser;
        $list[$todayIndex]['jarak_meter'] = $jarakMeter;
        if ($isManualKamera) {
            $list[$todayIndex]['is_manual'] = true;
        }
        if (!empty($catatan)) {
            $list[$todayIndex]['catatan'] = $catatan;
        }
        $list[$todayIndex]['updated_at'] = date('Y-m-d H:i:s');
        save_all_absen_guru($list);
        return [
            'success' => true,
            'message' => "Presensi hari ini diperbarui ({$status}).",
            'data' => $list[$todayIndex]
        ];
    }

    $newEntry = [
        'id' => 'absguru-' . time() . '-' . rand(100, 999),
        'guru_id' => $guruId,
        'guru_nama' => $guruNama,
        'jabatan' => $jabatan,
        'tanggal' => $tgl,
        'jam_masuk' => $jamNow,
        'jam_pulang' => '',
        'status' => $status,
        'menit_telat' => $menitTelat,
        'is_manual' => $isManualKamera,
        'foto_bukti' => $fotoPath,
        'foto' => $fotoPath,
        'latitude' => $latUser,
        'longitude' => $lngUser,
        'jarak_meter' => $jarakMeter,
        'catatan' => $catatan,
        'tanggal_format' => $tglFormat,
        'waktu_lengkap' => $tglFormat . ' ' . substr($jamNow, 0, 5) . ' WIB',
        'created_at' => date('Y-m-d H:i:s')
    ];

    array_unshift($list, $newEntry);
    save_all_absen_guru($list);

    $msg = ($status === 'Tepat Waktu') 
        ? "Presensi Masuk Berhasil! Status: Tepat Waktu ({$jamNow} WIB)." 
        : ((in_array($status, ['Telat', 'Terlambat'])) 
            ? "Presensi Masuk Berhasil! Status: Terlambat {$menitTelat} menit ({$jamNow} WIB)." 
            : "Presensi {$status} berhasil disimpan.");

    return [
        'success' => true,
        'message' => $msg,
        'data' => $newEntry
    ];
}

function admin_save_or_edit_absen_guru($data) {
    $list = get_all_absen_guru();
    $id = trim($data['id'] ?? '');

    $hariList = ['Sunday' => 'Ahad', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => "Jum'at", 'Saturday' => 'Sabtu'];
    $bulanList = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];

    if (!empty($id)) {
        foreach ($list as &$item) {
            if ($item['id'] === $id) {
                if (isset($data['status'])) {
                    $stInput = trim($data['status']);
                    if ($stInput === 'Telat') $stInput = 'Terlambat';
                    $item['status'] = $stInput;
                }
                if (isset($data['jam_masuk'])) $item['jam_masuk'] = trim($data['jam_masuk']);
                if (isset($data['jam_pulang'])) $item['jam_pulang'] = trim($data['jam_pulang']);
                if (isset($data['menit_telat'])) $item['menit_telat'] = (int)$data['menit_telat'];
                if (isset($data['catatan'])) $item['catatan'] = trim($data['catatan']);
                if (isset($data['tanggal'])) {
                    $item['tanggal'] = trim($data['tanggal']);
                    $dtObj = strtotime($item['tanggal']);
                    $hariStr = $hariList[date('l', $dtObj)] ?? date('l', $dtObj);
                    $bulanStr = $bulanList[(int)date('m', $dtObj)] ?? date('m', $dtObj);
                    $item['tanggal_format'] = $hariStr . ', ' . date('d', $dtObj) . ' ' . $bulanStr . ' ' . date('Y', $dtObj);
                }
                $item['updated_at'] = date('Y-m-d H:i:s');
                save_all_absen_guru($list);
                return true;
            }
        }
        return false;
    } else {
        $guruId = trim($data['guru_id'] ?? '');
        $guru = find_guru_by_id($guruId);
        $guruNama = $guru ? $guru['nama'] : trim($data['guru_nama'] ?? 'Dewan Guru');
        $jabatan = $guru ? ($guru['jabatan'] ?? 'Pengajar') : trim($data['jabatan'] ?? 'Pengajar');
        $tgl = !empty($data['tanggal']) ? trim($data['tanggal']) : date('Y-m-d');
        $dtObj = strtotime($tgl);
        $hariStr = $hariList[date('l', $dtObj)] ?? date('l', $dtObj);
        $bulanStr = $bulanList[(int)date('m', $dtObj)] ?? date('m', $dtObj);
        $tglFormat = $hariStr . ', ' . date('d', $dtObj) . ' ' . $bulanStr . ' ' . date('Y', $dtObj);

        $status = trim($data['status'] ?? 'Hadir');
        if ($status === 'Hadir') $status = 'Tepat Waktu';
        if ($status === 'Telat') $status = 'Terlambat';

        $newItem = [
            'id' => 'absguru-' . time() . '-' . rand(100, 999),
            'guru_id' => $guruId,
            'guru_nama' => $guruNama,
            'jabatan' => $jabatan,
            'tanggal' => $tgl,
            'jam_masuk' => trim($data['jam_masuk'] ?? '07:00:00'),
            'jam_pulang' => trim($data['jam_pulang'] ?? '14:00:00'),
            'status' => $status,
            'menit_telat' => (int)($data['menit_telat'] ?? 0),
            'foto_bukti' => !empty($guru['foto']) ? $guru['foto'] : 'images/avatar-guru-putra.svg',
            'foto' => !empty($guru['foto']) ? $guru['foto'] : 'images/avatar-guru-putra.svg',
            'latitude' => -7.816400,
            'longitude' => 113.208100,
            'jarak_meter' => 0,
            'catatan' => trim($data['catatan'] ?? 'Input Manual oleh Administrator'),
            'tanggal_format' => $tglFormat,
            'waktu_lengkap' => $tglFormat . ' ' . substr($data['jam_masuk'] ?? '07:00', 0, 5) . ' WIB',
            'created_at' => date('Y-m-d H:i:s')
        ];
        array_unshift($list, $newItem);
        save_all_absen_guru($list);
        return true;
    }
}

function delete_absen_guru($id) {
    $list = get_all_absen_guru();
    $newList = [];
    $found = false;
    foreach ($list as $item) {
        if ($item['id'] === $id) {
            $found = true;
            if (!empty($item['foto']) && file_exists(__DIR__ . '/../' . $item['foto']) && strpos($item['foto'], 'uploads/presensi_guru/') !== false) {
                @unlink(__DIR__ . '/../' . $item['foto']);
            }
            continue;
        }
        $newList[] = $item;
    }
    if ($found) {
        save_all_absen_guru($newList);
        return true;
    }
    return false;
}

function hitung_rekap_evaluasi_guru($bulan, $tahun) {
    $guruList = get_all_guru();
    $absenList = get_all_absen_guru();
    $config = get_absen_guru_config();

    $bulan = (int)$bulan;
    $tahun = (int)$tahun;
    if ($bulan < 1 || $bulan > 12) $bulan = (int)date('n');
    if ($tahun < 2000) $tahun = (int)date('Y');

    $totalDaysInMonth = (int)date('t', strtotime("{$tahun}-" . str_pad($bulan, 2, '0', STR_PAD_LEFT) . "-01"));
    $hariLiburConfig = is_array($config['hari_libur']) ? $config['hari_libur'] : ['Jumat', 'Ahad'];
    
    $mapDayToNum = [
        'ahad' => 0, 'minggu' => 0,
        'senin' => 1,
        'selasa' => 2,
        'rabu' => 3,
        'kamis' => 4,
        'jumat' => 5, "jum'at" => 5,
        'sabtu' => 6
    ];

    $liburNums = [];
    foreach ($hariLiburConfig as $h) {
        $k = strtolower(trim($h));
        if (isset($mapDayToNum[$k])) {
            $liburNums[] = $mapDayToNum[$k];
        }
    }

    // Sesuaikan jumlah hari KBM dengan bulan yang dipilih (jangan dibatasi 19 hari)
    $opsiHariKbm = $config['opsi_hari_kbm'] ?? 'kalender_bulan';

    if ($opsiHariKbm === 'custom' && !empty($config['hari_efektif_custom'])) {
        $hariEfektif = (int)$config['hari_efektif_custom'];
    } elseif ($opsiHariKbm === 'hari_kerja') {
        $hariEfektif = 0;
        for ($d = 1; $d <= $totalDaysInMonth; $d++) {
            $w = (int)date('w', strtotime("{$tahun}-{$bulan}-{$d}"));
            if (!in_array($w, $liburNums)) {
                $hariEfektif++;
            }
        }
    } else {
        // Default: Disesuaikan otomatis dengan jumlah hari kalender bulan tersebut (November = 30, Desember = 31, Februari = 28/29, dst.)
        $hariEfektif = $totalDaysInMonth;
    }
    if ($hariEfektif < 1) $hariEfektif = $totalDaysInMonth;

    $blnPrefix = sprintf('%04d-%02d', $tahun, $bulan);
    $monthlyAbsen = array_filter($absenList, function($a) use ($blnPrefix) {
        return strpos($a['tanggal'] ?? '', $blnPrefix) === 0;
    });

    $rekap = [];
    foreach ($guruList as $g) {
        $gid = $g['id'];
        $records = array_filter($monthlyAbsen, fn($a) => ($a['guru_id'] ?? '') === $gid);

        $cntTepatWaktu = 0;
        $cntTelat = 0;
        $cntIzin = 0;
        $cntSakit = 0;
        $totalMenitTelat = 0;

        foreach ($records as $r) {
            $st = strtolower(trim($r['status'] ?? ''));
            if ($st === 'tepat waktu' || $st === 'hadir') {
                $cntTepatWaktu++;
            } elseif ($st === 'telat' || $st === 'terlambat') {
                $cntTelat++;
                $totalMenitTelat += (int)($r['menit_telat'] ?? 0);
            } elseif ($st === 'izin') {
                $cntIzin++;
            } elseif ($st === 'sakit') {
                $cntSakit++;
            }
        }

        $cntHadir = $cntTepatWaktu + $cntTelat;
        $cntAlpa = max(0, $hariEfektif - ($cntHadir + $cntIzin + $cntSakit));
        $totalPoin = ($cntTepatWaktu * 100) + ($cntTelat * 70) + (($cntIzin + $cntSakit) * 50) + ($cntAlpa * 0);

        $persenHadir = round(($cntHadir / $hariEfektif) * 100, 1);
        $persenTelat = ($cntHadir > 0) ? round(($cntTelat / $cntHadir) * 100, 1) : 0;

        $rekap[] = [
            'guru' => $g,
            'guru_id' => $gid,
            'nama' => $g['nama'],
            'kategori' => strtoupper(trim($g['kategori'] ?? 'SMP')),
            'jabatan' => $g['jabatan'] ?? ($g['mapel'] ?? 'Pengajar'),
            'foto' => $g['foto'] ?? 'images/avatar-guru-putra.svg',
            'tepat_waktu' => $cntTepatWaktu,
            'telat' => $cntTelat,
            'terlambat' => $cntTelat,
            'total_menit_telat' => $totalMenitTelat,
            'izin' => $cntIzin,
            'sakit' => $cntSakit,
            'izin_sakit' => $cntIzin + $cntSakit,
            'alpa' => $cntAlpa,
            'total_hadir' => $cntHadir,
            'total_poin' => $totalPoin,
            'persen_hadir' => $persenHadir,
            'persen_telat' => $persenTelat
        ];
    }

    usort($rekap, function($a, $b) {
        if ($b['total_poin'] !== $a['total_poin']) {
            return $b['total_poin'] - $a['total_poin'];
        }
        return $b['persen_hadir'] <=> $a['persen_hadir'];
    });

    foreach ($rekap as $idx => &$row) {
        $row['peringkat'] = $idx + 1;
    }

    $bulanNames = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];

    return [
        'bulan' => $bulan,
        'bulan_nama' => $bulanNames[$bulan] ?? 'Bulan',
        'tahun' => $tahun,
        'hari_efektif' => $hariEfektif,
        'total_hari_bulan' => $totalDaysInMonth,
        'top_3' => array_slice($rekap, 0, 3),
        'rekap_list' => $rekap
    ];
}
