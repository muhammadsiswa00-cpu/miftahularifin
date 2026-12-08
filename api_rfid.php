<?php
// ==============================================================================
// ENDPOINT API RFID-RC522 (ESP32) - SIAKAD TERPADU MIFA
// Mendukung HTTP POST dari ESP32, respons teks LCD 16x2, auto-WA, & live sync
// ==============================================================================

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/includes/data_helper.php';

// Ambil input dari POST, GET, atau JSON payload
$rawBody = file_get_contents('php://input');
$jsonBody = json_decode($rawBody, true) ?: [];

$action = $_GET['action'] ?? ($_POST['action'] ?? ($jsonBody['action'] ?? 'scan'));
$format = strtolower($_GET['format'] ?? ($_POST['format'] ?? ($jsonBody['format'] ?? '')));

// ==============================================================================
// 1. ACTION: GET LAST UNREGISTERED RFID (UNTUK FITUR AUTO-DETECT / AMBIL UID)
// ==============================================================================
if ($action === 'get_last_unregistered') {
    header('Content-Type: application/json; charset=utf-8');
    $last = get_last_unregistered_rfid();
    echo json_encode([
        'success' => !empty($last && !empty($last['uid'])),
        'data' => $last,
        'uid' => $last['uid'] ?? '',
        'time' => $last['time'] ?? '',
        'timestamp' => $last['timestamp'] ?? 0
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ==============================================================================
// 2. ACTION: CLEAR UNREGISTERED RFID
// ==============================================================================
if ($action === 'clear_unregistered') {
    header('Content-Type: application/json; charset=utf-8');
    clear_registered_rfid_from_unregistered();
    echo json_encode(['success' => true, 'message' => 'Cache RFID belum terdaftar berhasil dibersihkan.']);
    exit;
}

// ==============================================================================
// 3. ACTION: POLL LAST TAP EVENT (UNTUK REAL-TIME LIVE UPDATE GERBANG)
// ==============================================================================
if ($action === 'poll_last_tap' || $action === 'check_latest_scan') {
    header('Content-Type: application/json; charset=utf-8');
    $lastTap = get_last_rfid_tap_event();
    $since = (int)($_GET['since'] ?? ($_POST['since'] ?? ($jsonBody['since'] ?? ($_REQUEST['since'] ?? 0))));
    $now = time();
    $isRecent = false;
    if ($lastTap && !empty($lastTap['timestamp'])) {
        $tapTime = (int)$lastTap['timestamp'];
        if ($since > 0) {
            $isRecent = ($tapTime > $since);
        } else {
            $diff = $now - $tapTime;
            $isRecent = ($diff <= 6);
        }
    }
    echo json_encode([
        'success' => true,
        'has_recent' => $isRecent,
        'has_new' => $isRecent,
        'server_time' => $now,
        'data' => $lastTap
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ==============================================================================
// 4. ACTION UTAMA: SCAN RFID DARI ALAT ESP32
// Parameter: uid (bisa dari POST, JSON, atau GET)
// ==============================================================================
$uidRaw = $_POST['uid'] ?? ($jsonBody['uid'] ?? ($_GET['uid'] ?? ''));
$uid = normalize_rfid_uid($uidRaw);

if (empty($uid)) {
    if ($format === 'json') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'status' => 'DITOLAK',
            'lcd' => 'DITOLAK|UID Kosong',
            'message' => 'Parameter UID kartu RFID tidak ditemukan atau kosong.'
        ]);
    } else {
        header('Content-Type: text/plain; charset=utf-8');
        echo "DITOLAK|UID Kosong";
    }
    exit;
}

// Ambil parameter pengirim / opsional
$pembina = trim($_POST['pembina'] ?? ($jsonBody['pembina'] ?? ($_GET['pembina'] ?? 'ESP32 RFID Reader')));
$waCfg = get_wa_config();
$sendWa = (($waCfg['auto_wa_rfid'] ?? '1') === '1');
if (isset($_POST['send_wa'])) {
    $sendWa = ($_POST['send_wa'] === '1' || $_POST['send_wa'] === 'true' || $_POST['send_wa'] === true);
} elseif (isset($jsonBody['send_wa'])) {
    $sendWa = (bool)$jsonBody['send_wa'];
} elseif (isset($_GET['send_wa'])) {
    $sendWa = ($_GET['send_wa'] === '1' || $_GET['send_wa'] === 'true');
}

// Jalankan proses absensi gerbang via RFID
$result = process_gate_rfid_scan($uid, $pembina, $sendWa);

// Respons format JSON jika diminta
if ($format === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

// Default format text ringkas STATUS|NAMA_SANTRI untuk LCD 16x2 ESP32
header('Content-Type: text/plain; charset=utf-8');
echo trim($result['lcd_response'] ?? 'DITOLAK|Gagal Proses');
exit;
