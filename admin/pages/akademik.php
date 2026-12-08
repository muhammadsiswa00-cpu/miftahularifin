<?php
// ==============================================================================
// MODUL AKADEMIK (JADWAL PELAJARAN, ABSENSI KELAS MAPEL & JURNAL MENGAJAR GURU)
// ==============================================================================
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($userRole === 'yayasan') {
        $error_msg = 'Akses Ditolak: Akun Pimpinan & Yayasan bersifat Read-Only.';
    } elseif ($userRole === 'guru_piket') {
        $error_msg = 'Akses Ditolak: Petugas Piket tidak memiliki akses perubahan modul akademik.';
    } else {
        if ($action === 'add_jadwal') {
            add_jadwal($_POST);
            $success_msg = "Jadwal Pelajaran berhasil ditambahkan.";
            $jadwalList = get_all_jadwal();
        } elseif ($action === 'delete_jadwal') {
            $id = $_POST['id'] ?? '';
            delete_jadwal($id);
            $success_msg = "Jadwal Pelajaran berhasil dihapus.";
            $jadwalList = get_all_jadwal();
        } elseif ($action === 'save_absen_kelas') {
            $kelas = $_POST['kelas'] ?? '';
            $mapel = $_POST['mapel'] ?? '';
            $tgl = $_POST['tanggal'] ?? date('Y-m-d');
            $presensiData = $_POST['presensi'] ?? [];
            $catatanData = $_POST['catatan'] ?? [];

            $savedCount = 0;
            foreach ($presensiData as $nis => $st) {
                $itemData = [
                    'santri_nis' => $nis,
                    'kelas' => $kelas,
                    'mapel' => $mapel,
                    'guru_nama' => $userName,
                    'tanggal' => $tgl,
                    'status' => $st,
                    'catatan' => $catatanData[$nis] ?? ''
                ];
                record_absensi_kelas($itemData);
                $savedCount++;
            }
            $success_msg = "Presensi Kelas " . htmlspecialchars($kelas) . " mapel " . htmlspecialchars($mapel) . " berhasil disimpan untuk " . $savedCount . " santri.";
            $absenKelasList = get_all_absensi_kelas();
        } elseif ($action === 'update_absen_kelas') {
            $id = $_POST['id'] ?? '';
            $st = $_POST['status'] ?? 'Hadir';
            $cat = $_POST['catatan'] ?? '';
            $res = update_absensi_kelas_item($id, $st, $cat);
            if ($res) {
                $success_msg = "Presensi santri " . htmlspecialchars($res['nama_santri'] ?? '') . " berhasil diperbarui.";
            } else {
                $error_msg = "Gagal memperbarui presensi kelas.";
            }
            $absenKelasList = get_all_absensi_kelas();
        } elseif ($action === 'delete_absen_kelas') {
            $id = $_POST['id'] ?? '';
            if (delete_absensi_kelas_item($id)) {
                $success_msg = "Data presensi santri berhasil dihapus dari rekapitulasi kelas.";
            } else {
                $error_msg = "Gagal menghapus rekaman presensi kelas.";
            }
            $absenKelasList = get_all_absensi_kelas();
        } elseif ($action === 'save_jurnal_guru') {
            $res = record_jurnal_guru($_POST, $userName);
            $success_msg = "Jurnal Mengajar harian berhasil disimpan dan dipublikasikan!";
            $jurnalList = get_all_jurnal();
        } elseif ($action === 'update_jurnal_guru') {
            $id = $_POST['id'] ?? '';
            $res = update_jurnal_guru_item($id, $_POST);
            if ($res) {
                $success_msg = "Jurnal Mengajar berhasil diperbarui.";
            } else {
                $error_msg = "Gagal memperbarui jurnal mengajar.";
            }
            $jurnalList = get_all_jurnal();
        } elseif ($action === 'delete_jurnal_guru') {
            $id = $_POST['id'] ?? '';
            if (delete_jurnal_guru_item($id)) {
                $success_msg = "Jurnal Mengajar berhasil dihapus.";
            } else {
                $error_msg = "Gagal menghapus jurnal mengajar.";
            }
            $jurnalList = get_all_jurnal();
        }
    }
}
?>
      <?php if ($menu === 'jadwal'): ?>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
          <div>
            <h2 class="text-xl sm:text-2xl font-black text-white flex items-center space-x-2">
              <span class="w-10 h-10 rounded-xl bg-cyan-600/30 text-cyan-400 flex items-center justify-center">
                <i class="fas fa-calendar-alt"></i>
              </span>
              <span>Jadwal Pelajaran & KBM Multi-Jenjang</span>
            </h2>
            <p class="text-xs text-slate-400 mt-1">Jadwal tatap muka kurikulum Madin, SMP dan SMA Miftahul Arifin.</p>
          </div>
          <?php if ($userRole === 'admin'): ?>
            <button onclick="document.getElementById('modal-add-jadwal').classList.remove('hidden');" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow flex items-center space-x-1.5 transition">
              <i class="fas fa-plus"></i>
              <span>Tambah Jadwal</span>
            </button>
          <?php endif; ?>
        </div>

        <div class="glass-panel rounded-3xl border border-emerald-900/60 overflow-hidden bg-[#041a14] shadow-2xl">
          <div class="overflow-x-auto text-xs">
            <table class="w-full text-left border-collapse">
              <thead>
                <tr class="bg-[#031510] border-b border-emerald-900/70 text-slate-400 uppercase text-[10px] font-bold">
                  <th class="py-3 px-4">Hari & Jam</th>
                  <th class="py-3 px-4">Jenjang & Kelas</th>
                  <th class="py-3 px-4">Mata Pelajaran</th>
                  <th class="py-3 px-4">Guru / Asatidz Pengampu</th>
                  <?php if ($userRole === 'admin'): ?><th class="py-3 px-4 text-center">Aksi</th><?php endif; ?>
                </tr>
              </thead>
              <tbody class="divide-y divide-emerald-950/60">
                <?php if (empty($jadwalList)): ?>
                  <tr><td colspan="5" class="py-6 text-center text-slate-400 italic">Belum ada jadwal pelajaran tercatat.</td></tr>
                <?php else: ?>
                  <?php foreach ($jadwalList as $jd): ?>
                    <tr class="hover:bg-emerald-900/20 transition">
                      <td class="py-3 px-4">
                        <span class="px-2.5 py-1 rounded-lg bg-emerald-950 text-emerald-300 font-bold border border-emerald-700/50"><?php echo htmlspecialchars($jd['hari'] ?? 'Senin'); ?></span>
                        <div class="text-[10px] text-slate-400 font-mono mt-1"><?php echo htmlspecialchars($jd['jam'] ?? '13:30 - 15:00'); ?></div>
                      </td>
                      <td class="py-3 px-4 font-bold text-white"><?php echo htmlspecialchars(($jd['jenjang'] ?? 'Madin') . ' - ' . ($jd['kelas'] ?? '')); ?></td>
                      <td class="py-3 px-4 text-amber-300 font-bold"><?php echo htmlspecialchars($jd['mapel'] ?? ''); ?></td>
                      <td class="py-3 px-4 text-slate-300"><?php echo htmlspecialchars($jd['guru_nama'] ?? ''); ?></td>
                      <?php if ($userRole === 'admin'): ?>
                        <td class="py-3 px-4 text-center">
                          <form method="POST" action="index.php?menu=jadwal" onsubmit="return confirm('Hapus jadwal ini?');">
                            <input type="hidden" name="action" value="delete_jadwal">
                            <input type="hidden" name="id" value="<?php echo $jd['id']; ?>">
                            <button type="submit" class="text-rose-400 hover:text-rose-300 text-xs"><i class="fas fa-trash"></i></button>
                          </form>
                        </td>
                      <?php endif; ?>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Modal Tambah Jadwal (Admin) -->
        <?php if ($userRole === 'admin'): ?>
          <div id="modal-add-jadwal" class="hidden fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4">
            <div class="glass-panel w-full max-w-md rounded-3xl p-6 border border-emerald-600/40 bg-[#041d16] text-xs">
              <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60 mb-4">
                <h3 class="text-sm font-black text-white flex items-center space-x-2">
                  <i class="fas fa-calendar-plus text-cyan-400"></i>
                  <span>Tambah Jadwal Pelajaran</span>
                </h3>
                <button onclick="document.getElementById('modal-add-jadwal').classList.add('hidden');" class="text-slate-400 hover:text-white"><i class="fas fa-times"></i></button>
              </div>
              <form method="POST" action="index.php?menu=jadwal" class="space-y-3">
                <input type="hidden" name="action" value="add_jadwal">
                <div class="grid grid-cols-2 gap-3">
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Hari</label>
                    <select name="hari" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                      <option value="Sabtu">Sabtu</option>
                      <option value="Ahad">Ahad</option>
                      <option value="Senin">Senin</option>
                      <option value="Selasa">Selasa</option>
                      <option value="Rabu">Rabu</option>
                      <option value="Kamis">Kamis</option>
                      <option value="Jum'at">Jum'at</option>
                    </select>
                  </div>
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Jam KBM</label>
                    <input type="text" name="jam" value="13:30 - 15:00 WIB" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono">
                  </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Jenjang</label>
                    <select name="jenjang" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                      <option value="Madin">Madin</option>
                      <option value="SMP">SMP</option>
                      <option value="SMA">SMA</option>
                    </select>
                  </div>
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Kelas</label>
                    <input type="text" name="kelas" required placeholder="Ula A / Kelas 7 ..." class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                  </div>
                </div>
                <div>
                  <label class="block font-bold text-slate-300 mb-1">Mata Pelajaran</label>
                  <input type="text" name="mapel" required placeholder="Fiqih / Nahwu / IPA ..." class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                </div>
                <div>
                  <label class="block font-bold text-slate-300 mb-1">Guru / Asatidz Pengampu</label>
                  <input type="text" name="guru_nama" required placeholder="Ustadz ..." class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                </div>
                <div class="pt-3 flex justify-end space-x-2">
                  <button type="button" onclick="document.getElementById('modal-add-jadwal').classList.add('hidden');" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300">Batal</button>
                  <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold">Simpan Jadwal</button>
                </div>
              </form>
            </div>
          </div>
        <?php endif; ?>

      <!-- ========================================================================= -->
      <!-- VIEW: ABSENSI KELAS (MAPEL) - KHUSUS AKADEMIK, TANPA WA                   -->
      <!-- ========================================================================= -->
      <?php elseif ($menu === 'absen_kelas'): ?>
        <?php
          // Data Santri & Classes for filtering
          $daftar_kelas = [
              'SMP' => ['SMP Kelas 7', 'SMP Kelas 8', 'SMP Kelas 9'],
              'SMA' => ['SMA Kelas 10', 'SMA Kelas 11', 'SMA Kelas 12'],
              'Madin' => ['Ula A', 'Ula B', 'Wustho A', 'Wustho B', 'Ulya']
          ];

          $f_kelas = trim($_GET['filter_kelas'] ?? '');
          $f_tanggal = trim($_GET['filter_tanggal'] ?? '');
          $f_status = trim($_GET['filter_status'] ?? '');
          $f_search = strtolower(trim($_GET['q_absen'] ?? ''));

          // Filtering Rekap Absensi
          $rekapFiltered = array_filter($absenKelasList, function($r) use ($f_kelas, $f_tanggal, $f_status, $f_search, $santriList) {
              if ($f_kelas) {
                  $k = $r['kelas'] ?? '';
                  $matched = (strcasecmp($k, $f_kelas) === 0 || stripos($k, $f_kelas) !== false);
                  if (!$matched) {
                      // Check if santri with NIS belongs to this class
                      $sObj = find_santri_by_nis($r['santri_nis'] ?? '');
                      if ($sObj) {
                          if (stripos($sObj['sekolah_formal'] ?? '', $f_kelas) !== false || stripos($sObj['kelas_madin'] ?? '', $f_kelas) !== false) {
                              $matched = true;
                          }
                      }
                  }
                  if (!$matched) return false;
              }
              if ($f_tanggal && ($r['tanggal'] ?? '') !== $f_tanggal) return false;
              if ($f_status && ($r['status'] ?? '') !== $f_status) return false;
              if ($f_search) {
                  $haystack = strtolower(($r['nama_santri'] ?? '') . ' ' . ($r['santri_nis'] ?? '') . ' ' . ($r['mapel'] ?? '') . ' ' . ($r['guru_nama'] ?? ''));
                  if (strpos($haystack, $f_search) === false) return false;
              }
              return true;
          });

          // Metrics for Rekap
          $totalRekap = count($rekapFiltered);
          $hadirCount = count(array_filter($rekapFiltered, fn($r) => ($r['status'] ?? '') === 'Hadir'));
          $sakitCount = count(array_filter($rekapFiltered, fn($r) => ($r['status'] ?? '') === 'Sakit'));
          $izinCount = count(array_filter($rekapFiltered, fn($r) => ($r['status'] ?? '') === 'Izin'));
          $alpaCount = count(array_filter($rekapFiltered, fn($r) => ($r['status'] ?? '') === 'Alpa'));
          $pctHadir = $totalRekap > 0 ? round(($hadirCount / $totalRekap) * 100) : 0;
        ?>

        <!-- PRINT HEADER (Hanya muncul saat cetak laporan) -->
        <div class="print-only hidden mb-6 text-black">
          <div style="border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 16px; text-align: center;">
            <div style="font-size: 11pt; font-weight: bold; letter-spacing: 1px;">YAYASAN PONDOK PESANTREN MIFTAHUL ARIFIN</div>
            <div style="font-size: 16pt; font-weight: 900; margin: 2px 0;">WEB MIFA - REKAPITULASI PRESENSI KBM SISWA</div>
            <div style="font-size: 9pt; color: #444;">Patokan, Bantaran, Kabupaten Probolinggo, Jawa Timur 67261 &bull; Telp/WA: 0821-4123-4567</div>
          </div>
          <div style="display: flex; justify-content: space-between; font-size: 10pt; margin-bottom: 12px;">
            <div>
              <strong>Filter Kelas:</strong> <?php echo !empty($f_kelas) ? htmlspecialchars($f_kelas) : 'Semua Kelas'; ?><br>
              <strong>Tanggal Presensi:</strong> <?php echo !empty($f_tanggal) ? htmlspecialchars($f_tanggal) : 'Semua Tanggal'; ?>
            </div>
            <div style="text-align: right;">
              <strong>Total Data:</strong> <?php echo $totalRekap; ?> Rekap<br>
              <strong>Hadir:</strong> <?php echo $hadirCount; ?> | <strong>Sakit:</strong> <?php echo $sakitCount; ?> | <strong>Izin:</strong> <?php echo $izinCount; ?> | <strong>Alpa:</strong> <?php echo $alpaCount; ?> (<?php echo $pctHadir; ?>%)
            </div>
          </div>
        </div>

        <!-- ================= A. TAMPILAN ADMIN & YAYASAN: HANYA REKAP ABSENSI SISWA ================= -->
        <?php if ($userRole === 'admin' || $userRole === 'yayasan'): ?>
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 no-print">
            <div>
              <h2 class="text-xl sm:text-2xl font-black text-white flex items-center space-x-2">
                <span class="w-10 h-10 rounded-xl bg-emerald-600/30 text-emerald-400 flex items-center justify-center">
                  <i class="fas fa-clipboard-check"></i>
                </span>
                <span>Rekapitulasi Absensi Siswa & Santri (KBM)</span>
              </h2>
              <p class="text-xs text-slate-400 mt-1">
                Data presensi seluruh dewan guru. Saring berdasarkan kelas & tanggal, edit status presensi, atau cetak laporan resmi.
              </p>
            </div>
            <div class="flex items-center space-x-2">
              <button onclick="window.print()" class="px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-black text-xs shadow-lg flex items-center space-x-2 transition">
                <i class="fas fa-print"></i>
                <span>Cetak Rekap Presensi</span>
              </button>
            </div>
          </div>

          <!-- Quick Class Switcher Pills -->
          <div class="no-print mb-4 overflow-x-auto pb-2 scrollbar-thin">
            <div class="flex items-center space-x-1.5 text-xs whitespace-nowrap">
              <span class="text-[11px] font-bold text-slate-400 mr-1 flex items-center space-x-1">
                <i class="fas fa-layer-group text-amber-400"></i>
                <span>Pilih Cepat:</span>
              </span>
              <a href="?menu=absen_kelas" class="px-3 py-1.5 rounded-xl font-bold transition <?php echo empty($f_kelas) ? 'bg-amber-400 text-slate-950 font-black shadow' : 'bg-[#041a14] text-slate-300 hover:text-white border border-emerald-900/60'; ?>">
                Semua Kelas
              </a>
              <?php foreach (['SMP Kelas 7', 'SMP Kelas 8', 'SMP Kelas 9', 'SMA Kelas 10', 'SMA Kelas 11', 'SMA Kelas 12', 'Ula A', 'Ula B', 'Wustho A', 'Wustho B', 'Ulya'] as $kc): ?>
                <a href="?menu=absen_kelas&filter_kelas=<?php echo urlencode($kc); ?><?php echo !empty($f_tanggal) ? '&filter_tanggal=' . urlencode($f_tanggal) : ''; ?>" class="px-3 py-1.5 rounded-xl font-bold transition <?php echo $f_kelas === $kc ? 'bg-emerald-600 text-white font-black shadow-lg shadow-emerald-600/30 border border-emerald-400' : 'bg-[#041a14] text-slate-300 hover:text-white border border-emerald-900/60'; ?>">
                  <?php echo htmlspecialchars($kc); ?>
                </a>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- Filter Toolbar Terpadu -->
          <form method="GET" action="index.php" class="no-print p-4 rounded-3xl bg-[#041a14] border border-emerald-900/60 mb-6 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3 text-xs shadow-xl">
            <input type="hidden" name="menu" value="absen_kelas">
            <div>
              <label class="block text-[10px] font-bold text-slate-400 mb-1">Pilih Kelas</label>
              <select name="filter_kelas" onchange="this.form.submit()" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-amber-400">
                <option value="">-- Semua Kelas --</option>
                <?php foreach ($daftar_kelas as $group => $items): ?>
                  <optgroup label="<?php echo $group; ?>">
                    <?php foreach ($items as $it): ?>
                      <option value="<?php echo $it; ?>" <?php echo $f_kelas === $it ? 'selected' : ''; ?>><?php echo $it; ?></option>
                    <?php endforeach; ?>
                  </optgroup>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label class="block text-[10px] font-bold text-slate-400 mb-1">Pilih Tanggal</label>
              <input type="date" name="filter_tanggal" value="<?php echo htmlspecialchars($f_tanggal); ?>" onchange="this.form.submit()" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono focus:outline-none focus:border-amber-400">
            </div>
            <div>
              <label class="block text-[10px] font-bold text-slate-400 mb-1">Status Kehadiran</label>
              <select name="filter_status" onchange="this.form.submit()" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-amber-400">
                <option value="">Semua Status</option>
                <option value="Hadir" <?php echo $f_status === 'Hadir' ? 'selected' : ''; ?>>Hadir</option>
                <option value="Sakit" <?php echo $f_status === 'Sakit' ? 'selected' : ''; ?>>Sakit</option>
                <option value="Izin" <?php echo $f_status === 'Izin' ? 'selected' : ''; ?>>Izin</option>
                <option value="Alpa" <?php echo $f_status === 'Alpa' ? 'selected' : ''; ?>>Alpa</option>
              </select>
            </div>
            <div>
              <label class="block text-[10px] font-bold text-slate-400 mb-1">Cari Nama / Mapel</label>
              <input type="text" name="q_absen" value="<?php echo htmlspecialchars($f_search); ?>" placeholder="Nama santri / mapel..." class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-amber-400">
            </div>
            <div class="flex items-end space-x-2">
              <button type="submit" class="flex-1 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold transition">
                <i class="fas fa-filter"></i> Saring
              </button>
              <a href="?menu=absen_kelas" class="px-3 py-2 rounded-xl bg-emerald-950 text-slate-300 hover:text-white transition">Reset</a>
            </div>
          </form>

          <!-- Status Indicator Banner -->
          <?php if (!empty($f_kelas)): ?>
            <div class="no-print mb-4 p-3.5 rounded-2xl bg-gradient-to-r from-emerald-950 to-[#041a14] border border-emerald-700/60 text-xs flex items-center justify-between">
              <div class="flex items-center space-x-2">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                <span class="text-slate-300">Menampilkan Rekap Presensi Khusus Kelas:</span>
                <strong class="text-amber-400 text-sm"><?php echo htmlspecialchars($f_kelas); ?></strong>
                <?php if (!empty($f_tanggal)): ?>
                  <span class="text-slate-400">Tanggal: <strong class="text-white"><?php echo htmlspecialchars($f_tanggal); ?></strong></span>
                <?php endif; ?>
              </div>
              <span class="px-2.5 py-0.5 rounded-full bg-emerald-900/80 text-emerald-300 text-[11px] font-bold">
                <?php echo $totalRekap; ?> Data Ditemukan
              </span>
            </div>
          <?php endif; ?>

          <!-- Summary Metric Cards -->
          <div class="grid grid-cols-2 sm:grid-cols-6 gap-3 mb-6 text-center text-xs no-print">
            <div class="p-3.5 rounded-2xl bg-[#041c15] border border-emerald-800/40">
              <span class="text-[10px] text-slate-400 font-bold uppercase block">Total Rekap</span>
              <span class="text-2xl font-black text-white mt-1 block"><?php echo $totalRekap; ?></span>
            </div>
            <div class="p-3.5 rounded-2xl bg-[#041c15] border border-emerald-800/40">
              <span class="text-[10px] text-emerald-400 font-bold uppercase block">Hadir</span>
              <span class="text-2xl font-black text-emerald-400 mt-1 block"><?php echo $hadirCount; ?></span>
            </div>
            <div class="p-3.5 rounded-2xl bg-[#041c15] border border-emerald-800/40">
              <span class="text-[10px] text-cyan-400 font-bold uppercase block">Sakit</span>
              <span class="text-2xl font-black text-cyan-400 mt-1 block"><?php echo $sakitCount; ?></span>
            </div>
            <div class="p-3.5 rounded-2xl bg-[#041c15] border border-emerald-800/40">
              <span class="text-[10px] text-amber-400 font-bold uppercase block">Izin</span>
              <span class="text-2xl font-black text-amber-400 mt-1 block"><?php echo $izinCount; ?></span>
            </div>
            <div class="p-3.5 rounded-2xl bg-[#041c15] border border-emerald-800/40">
              <span class="text-[10px] text-rose-400 font-bold uppercase block">Alpa</span>
              <span class="text-2xl font-black text-rose-400 mt-1 block"><?php echo $alpaCount; ?></span>
            </div>
            <div class="p-3.5 rounded-2xl bg-[#041c15] border border-emerald-800/40">
              <span class="text-[10px] text-amber-300 font-bold uppercase block">% Hadir</span>
              <span class="text-2xl font-black text-amber-300 mt-1 block"><?php echo $pctHadir; ?>%</span>
            </div>
          </div>

          <!-- Tabel Rekap Absensi Terpadu -->
          <div class="glass-panel rounded-3xl border border-emerald-900/60 overflow-hidden bg-[#041a14] shadow-2xl mb-8">
            <div class="overflow-x-auto text-xs">
              <table class="w-full text-left border-collapse">
                <thead>
                  <tr class="bg-[#031510] border-b border-emerald-900/70 text-slate-400 uppercase text-[10px] font-bold">
                    <th class="py-3 px-3.5 text-center w-12">No</th>
                    <th class="py-3 px-3.5">Tanggal</th>
                    <th class="py-3 px-3.5">NIS & Santri</th>
                    <th class="py-3 px-3.5">Kelas</th>
                    <th class="py-3 px-3.5">Mata Pelajaran</th>
                    <th class="py-3 px-3.5">Guru Pengampu</th>
                    <th class="py-3 px-3.5 text-center">Status</th>
                    <th class="py-3 px-3.5">Catatan KBM</th>
                    <?php if ($userRole === 'admin'): ?>
                      <th class="py-3 px-3.5 text-center no-print">Aksi</th>
                    <?php endif; ?>
                  </tr>
                </thead>
                <tbody class="divide-y divide-emerald-950/60">
                  <?php if (empty($rekapFiltered)): ?>
                    <tr>
                      <td colspan="<?php echo $userRole === 'admin' ? '9' : '8'; ?>" class="py-10 text-center text-slate-400 italic">
                        <i class="fas fa-clipboard-list text-2xl text-slate-600 block mb-2"></i>
                        Tidak ada data rekap presensi untuk kriteria yang dipilih.
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php $no = 1; foreach ($rekapFiltered as $rk): ?>
                      <tr class="hover:bg-emerald-900/20 transition">
                        <td class="py-3 px-3.5 text-center text-slate-400 font-mono"><?php echo $no++; ?></td>
                        <td class="py-3 px-3.5 font-mono text-slate-300 whitespace-nowrap"><?php echo htmlspecialchars($rk['tanggal'] ?? '-'); ?></td>
                        <td class="py-3 px-3.5">
                          <div class="font-bold text-white"><?php echo htmlspecialchars($rk['nama_santri'] ?? '-'); ?></div>
                          <span class="text-[10px] font-mono text-amber-400"><?php echo htmlspecialchars($rk['santri_nis'] ?? '-'); ?></span>
                        </td>
                        <td class="py-3 px-3.5 font-bold text-emerald-400 whitespace-nowrap"><?php echo htmlspecialchars($rk['kelas'] ?? '-'); ?></td>
                        <td class="py-3 px-3.5 text-amber-300 font-semibold"><?php echo htmlspecialchars($rk['mapel'] ?? '-'); ?></td>
                        <td class="py-3 px-3.5 text-slate-300"><?php echo htmlspecialchars($rk['guru_nama'] ?? '-'); ?></td>
                        <td class="py-3 px-3.5 text-center">
                          <?php
                            $st = $rk['status'] ?? 'Hadir';
                            $badge = 'bg-emerald-950 text-emerald-300 border-emerald-700/50';
                            if ($st === 'Sakit') $badge = 'bg-cyan-950 text-cyan-300 border-cyan-700/50';
                            if ($st === 'Izin') $badge = 'bg-amber-950 text-amber-300 border-amber-700/50';
                            if ($st === 'Alpa') $badge = 'bg-rose-950 text-rose-300 border-rose-700/50';
                          ?>
                          <span class="badge-status px-2.5 py-0.5 rounded-full text-[10px] font-bold border <?php echo $badge; ?>">
                            <?php echo htmlspecialchars($st); ?>
                          </span>
                        </td>
                        <td class="py-3 px-3.5 text-slate-300"><?php echo htmlspecialchars($rk['catatan'] ?? '-'); ?></td>
                        <?php if ($userRole === 'admin'): ?>
                          <td class="py-3 px-3.5 text-center no-print whitespace-nowrap">
                            <div class="inline-flex items-center space-x-1.5">
                              <button type="button" onclick='openEditAbsenModal(<?php echo json_encode($rk); ?>)' class="px-2.5 py-1 rounded-lg bg-amber-500/20 text-amber-300 hover:bg-amber-500 hover:text-slate-950 border border-amber-500/40 text-[11px] font-bold transition flex items-center space-x-1" title="Edit Status Presensi">
                                <i class="fas fa-edit"></i>
                                <span>Edit</span>
                              </button>
                              <form method="POST" action="index.php?menu=absen_kelas" onsubmit="return confirm('Hapus baris data presensi ini?');" class="inline">
                                <input type="hidden" name="action" value="delete_absen_kelas">
                                <input type="hidden" name="id" value="<?php echo htmlspecialchars($rk['id'] ?? ''); ?>">
                                <button type="submit" class="p-1.5 rounded-lg bg-rose-500/20 text-rose-300 hover:bg-rose-600 hover:text-white border border-rose-500/40 text-[11px] transition" title="Hapus Data">
                                  <i class="fas fa-trash"></i>
                                </button>
                              </form>
                            </div>
                          </td>
                        <?php endif; ?>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>

          <!-- PRINT FOOTER (Tanda Tangan Pengesahan) -->
          <div class="print-only hidden mt-8 text-black" style="page-break-inside: avoid;">
            <div style="display: flex; justify-content: space-between; font-size: 10pt; margin-top: 30px;">
              <div style="text-align: center; width: 220px;">
                Mengetahui,<br><strong>Kepala Bagian Akademik</strong><br><br><br><br>
                <u>Ustadz Dr. Zainal Fanani, M.Pd.</u><br>NIY: 19820512-004
              </div>
              <div style="text-align: center; width: 220px;">
                Bantaran, <?php echo date('d F Y'); ?><br><strong>Pengasuh Pondok Pesantren</strong><br><br><br><br>
                <u>KH. Sholehuddin Arifin</u><br>Pengasuh PP Miftahul Arifin
              </div>
            </div>
          </div>

        <!-- ================= B. TAMPILAN DEWAN GURU: INPUT PRESENSI KELAS & EDIT RIWAYAT ================= -->
        <?php else: ?>
          <div class="mb-4 no-print">
            <h2 class="text-xl sm:text-2xl font-black text-white flex items-center space-x-2">
              <span class="w-10 h-10 rounded-xl bg-emerald-600/30 text-emerald-400 flex items-center justify-center">
                <i class="fas fa-user-check"></i>
              </span>
              <span>Input Presensi Siswa Per Mata Pelajaran</span>
            </h2>
            <p class="text-xs text-slate-400 mt-1">Pilih kelas yang Anda ajar untuk mengisi kehadiran siswa. Rekap otomatis terhubung langsung ke panel Admin.</p>
          </div>

          <!-- Penegasan: Tanpa Notif WA -->
          <div class="mb-6 p-4 rounded-2xl bg-amber-500/10 border border-amber-400/40 text-amber-200 text-xs flex items-center space-x-3 no-print">
            <i class="fas fa-info-circle text-amber-400 text-lg shrink-0"></i>
            <div>
              <span class="font-black text-amber-300">Catatan KBM:</span>
              <span>Presensi kelas ini khusus penilaian harian & rekap nilai akademik internal (TIDAK mengirim notifikasi WhatsApp). WhatsApp gerbang hanya lewat Petugas Guru Piket.</span>
            </div>
          </div>

          <?php
            $sel_kelas = trim($_GET['input_kelas'] ?? 'SMP Kelas 7');
            // Filter santri for this class
            $santriKelas = array_filter($santriList, function($s) use ($sel_kelas) {
                return (stripos($s['sekolah_formal'] ?? '', $sel_kelas) !== false) || (stripos($s['kelas_madin'] ?? '', $sel_kelas) !== false);
            });
          ?>

          <!-- Tab / Pilihan Kelas Praktis untuk Guru -->
          <div class="no-print mb-6">
            <label class="block text-xs font-bold text-slate-300 mb-2">Pilih Kelas yang Diampu Sekarang:</label>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
              <?php foreach (['SMP Kelas 7', 'SMP Kelas 8', 'SMP Kelas 9', 'SMA Kelas 10', 'SMA Kelas 11', 'SMA Kelas 12', 'Ula A', 'Ula B', 'Wustho A', 'Wustho B', 'Ulya'] as $ck): ?>
                <?php $isAct = ($sel_kelas === $ck); ?>
                <a href="?menu=absen_kelas&input_kelas=<?php echo urlencode($ck); ?>" class="p-2.5 rounded-2xl border text-center transition flex flex-col items-center justify-center <?php echo $isAct ? 'bg-emerald-600 text-white font-black border-amber-400 shadow-lg shadow-emerald-600/30 ring-2 ring-amber-400/50' : 'bg-[#041a14] text-slate-300 hover:text-white border-emerald-900/60 hover:border-emerald-600/50'; ?>">
                  <span class="text-xs"><?php echo htmlspecialchars($ck); ?></span>
                </a>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- Form Input Absensi Kelas Siswa -->
          <div class="glass-panel p-6 rounded-3xl border border-emerald-900/60 bg-[#041a14] mb-8 shadow-xl no-print">
            <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60 mb-4">
              <h3 class="text-sm font-black text-white flex items-center space-x-2">
                <i class="fas fa-edit text-emerald-400"></i>
                <span>Form Presensi: <span class="text-amber-400 font-mono"><?php echo htmlspecialchars($sel_kelas); ?></span></span>
              </h3>
              <span class="text-xs text-slate-400">Total Santri di Kelas: <strong class="text-white"><?php echo count($santriKelas); ?></strong></span>
            </div>

            <form method="POST" action="index.php?menu=absen_kelas" class="space-y-4 text-xs">
              <input type="hidden" name="action" value="save_absen_kelas">
              <input type="hidden" name="kelas" value="<?php echo htmlspecialchars($sel_kelas); ?>">

              <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                  <label class="block font-bold text-slate-300 mb-1">Tanggal KBM</label>
                  <input type="date" name="tanggal" value="<?php echo date('Y-m-d'); ?>" required class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono focus:outline-none focus:border-amber-400">
                </div>
                <div>
                  <label class="block font-bold text-slate-300 mb-1">Mata Pelajaran</label>
                  <input type="text" name="mapel" list="list-mapel" required placeholder="Pilih atau ketik mapel..." class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-amber-400">
                  <datalist id="list-mapel">
                    <option value="Fiqih (Fathul Qorib)">
                    <option value="Nahwu (Jurumiyyah / Imrithi)">
                    <option value="Shorof (Al-Amtsilah At-Tashrifiyyah)">
                    <option value="Aqidah Akhlak (Taisirul Kholaq)">
                    <option value="Al-Qur'an Hadits">
                    <option value="Bahasa Arab">
                    <option value="Pendidikan Agama Islam (PAI)">
                    <option value="Matematika">
                    <option value="Ilmu Pengetahuan Alam (IPA)">
                    <option value="Ilmu Pengetahuan Sosial (IPS)">
                    <option value="Bahasa Indonesia">
                    <option value="Bahasa Inggris">
                  </datalist>
                </div>
                <div>
                  <label class="block font-bold text-slate-300 mb-1">Guru Pengampu</label>
                  <input type="text" name="guru_nama" value="<?php echo htmlspecialchars($userName); ?>" required class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-amber-400">
                </div>
              </div>

              <!-- Action Bar: Set Semua Hadir -->
              <div class="flex items-center justify-between pt-2">
                <span class="text-[11px] text-slate-400">Pilih status kehadiran santri:</span>
                <button type="button" onclick="setAllHadir()" class="px-3 py-1.5 rounded-xl bg-emerald-950 hover:bg-emerald-800 text-emerald-300 border border-emerald-700/50 font-bold text-xs flex items-center space-x-1 transition">
                  <i class="fas fa-check-double"></i>
                  <span>Tandai Semua Hadir</span>
                </button>
              </div>

              <!-- List of students with radio status -->
              <div class="border border-emerald-900/60 rounded-2xl overflow-hidden">
                <table class="w-full text-left text-xs">
                  <thead class="bg-[#031510] text-slate-400 uppercase text-[10px] font-bold">
                    <tr>
                      <th class="py-2.5 px-4 w-12 text-center">No</th>
                      <th class="py-2.5 px-4">Santri & NIS</th>
                      <th class="py-2.5 px-4 text-center">Status Kehadiran</th>
                      <th class="py-2.5 px-4">Catatan KBM</th>
                    </tr>
                  </thead>
                  <tbody class="divide-y divide-emerald-950/60 bg-[#041a14]">
                    <?php if (empty($santriKelas)): ?>
                      <tr>
                        <td colspan="4" class="py-6 text-center text-slate-400 italic">
                          Belum ada santri terdaftar di kelas <?php echo htmlspecialchars($sel_kelas); ?>.
                        </td>
                      </tr>
                    <?php else: ?>
                      <?php $sn = 1; foreach ($santriKelas as $sk): ?>
                        <tr>
                          <td class="py-2.5 px-4 text-center text-slate-400 font-mono"><?php echo $sn++; ?></td>
                          <td class="py-2.5 px-4">
                            <div class="font-bold text-white"><?php echo htmlspecialchars($sk['nama'] ?? ''); ?></div>
                            <span class="text-[10px] font-mono text-amber-400"><?php echo htmlspecialchars($sk['nis'] ?? ''); ?></span>
                          </td>
                          <td class="py-2.5 px-4 text-center">
                            <div class="inline-flex space-x-3 text-xs">
                              <label class="flex items-center space-x-1 cursor-pointer text-emerald-400 font-bold">
                                <input type="radio" name="kehadiran[<?php echo $sk['nis']; ?>]" value="Hadir" class="radio-status-hadir" checked>
                                <span>Hadir</span>
                              </label>
                              <label class="flex items-center space-x-1 cursor-pointer text-cyan-400 font-bold">
                                <input type="radio" name="kehadiran[<?php echo $sk['nis']; ?>]" value="Sakit">
                                <span>Sakit</span>
                              </label>
                              <label class="flex items-center space-x-1 cursor-pointer text-amber-400 font-bold">
                                <input type="radio" name="kehadiran[<?php echo $sk['nis']; ?>]" value="Izin">
                                <span>Izin</span>
                              </label>
                              <label class="flex items-center space-x-1 cursor-pointer text-rose-400 font-bold">
                                <input type="radio" name="kehadiran[<?php echo $sk['nis']; ?>]" value="Alpa">
                                <span>Alpa</span>
                              </label>
                            </div>
                          </td>
                          <td class="py-2.5 px-4">
                            <input type="text" name="catatan_<?php echo $sk['nis']; ?>" placeholder="Catatan keaktifan siswa..." class="w-full bg-[#031510] border border-emerald-900 rounded-lg px-2.5 py-1 text-white text-xs">
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>

              <?php if (!empty($santriKelas)): ?>
                <div class="pt-2 flex justify-end">
                  <button type="submit" class="px-6 py-3 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-500 hover:from-emerald-500 hover:to-teal-400 text-white font-black text-xs shadow-xl flex items-center space-x-2 transition">
                    <i class="fas fa-save"></i>
                    <span>Simpan Presensi Kelas <?php echo htmlspecialchars($sel_kelas); ?></span>
                  </button>
                </div>
              <?php endif; ?>
            </form>
          </div>

          <!-- Section: Riwayat Presensi yang Telah Diinput oleh Guru Ini -->
          <div class="glass-panel rounded-3xl border border-emerald-900/60 overflow-hidden bg-[#041a14] shadow-2xl mb-8 no-print">
            <div class="p-4 border-b border-emerald-900/60 bg-[#031510] flex items-center justify-between">
              <h3 class="text-xs font-bold text-white flex items-center space-x-2">
                <i class="fas fa-history text-amber-400"></i>
                <span>Riwayat & Rekap Presensi KBM Anda (Bisa Diedit)</span>
              </h3>
              <span class="text-[11px] text-emerald-400">Tersinkronisasi ke Admin</span>
            </div>
            <div class="overflow-x-auto text-xs">
              <table class="w-full text-left border-collapse">
                <thead>
                  <tr class="bg-[#031510] border-b border-emerald-900/70 text-slate-400 uppercase text-[10px] font-bold">
                    <th class="py-3 px-4">Tanggal</th>
                    <th class="py-3 px-4">Santri</th>
                    <th class="py-3 px-4">Kelas & Mapel</th>
                    <th class="py-3 px-4 text-center">Status</th>
                    <th class="py-3 px-4">Catatan</th>
                    <th class="py-3 px-4 text-center">Aksi Edit</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-emerald-950/60">
                  <?php if (empty($absenKelasList)): ?>
                    <tr><td colspan="6" class="py-6 text-center text-slate-400 italic">Belum ada riwayat presensi yang diinput.</td></tr>
                  <?php else: ?>
                    <?php foreach (array_slice($absenKelasList, 0, 15) as $ak): ?>
                      <tr class="hover:bg-emerald-900/20 transition">
                        <td class="py-3 px-4 font-mono text-slate-300"><?php echo htmlspecialchars($ak['tanggal'] ?? ''); ?></td>
                        <td class="py-3 px-4">
                          <div class="font-bold text-white"><?php echo htmlspecialchars($ak['nama_santri'] ?? ''); ?></div>
                          <span class="text-[10px] font-mono text-amber-400"><?php echo htmlspecialchars($ak['santri_nis'] ?? ''); ?></span>
                        </td>
                        <td class="py-3 px-4">
                          <div class="font-bold text-emerald-400"><?php echo htmlspecialchars($ak['kelas'] ?? ''); ?></div>
                          <span class="text-slate-300"><?php echo htmlspecialchars($ak['mapel'] ?? ''); ?></span>
                        </td>
                        <td class="py-3 px-4 text-center">
                          <?php
                            $st = $ak['status'] ?? 'Hadir';
                            $cls = 'text-emerald-400 bg-emerald-950 border-emerald-700/50';
                            if ($st === 'Sakit') $cls = 'text-cyan-400 bg-cyan-950 border-cyan-700/50';
                            if ($st === 'Izin') $cls = 'text-amber-400 bg-amber-950 border-amber-700/50';
                            if ($st === 'Alpa') $cls = 'text-rose-400 bg-rose-950 border-rose-700/50';
                          ?>
                          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border <?php echo $cls; ?>"><?php echo htmlspecialchars($st); ?></span>
                        </td>
                        <td class="py-3 px-4 text-slate-300"><?php echo htmlspecialchars($ak['catatan'] ?? '-'); ?></td>
                        <td class="py-3 px-4 text-center">
                          <button type="button" onclick='openEditAbsenModal(<?php echo json_encode($ak); ?>)' class="px-2.5 py-1 rounded-lg bg-amber-500/20 text-amber-300 hover:bg-amber-500 hover:text-slate-950 border border-amber-500/40 text-[11px] font-bold transition flex items-center space-x-1 mx-auto">
                            <i class="fas fa-edit"></i>
                            <span>Edit Status</span>
                          </button>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        <?php endif; ?>

      <!-- ========================================================================= -->
      <!-- VIEW: JURNAL MENGAJAR GURU                                                -->
      <!-- ========================================================================= -->
      <?php elseif ($menu === 'jurnal_guru'): ?>
        <?php
          $f_jurnal_kelas = trim($_GET['f_jurnal_kelas'] ?? '');
          $f_jurnal_tgl = trim($_GET['f_jurnal_tgl'] ?? '');

          $filteredJurnal = array_filter($jurnalList, function($j) use ($f_jurnal_kelas, $f_jurnal_tgl) {
              if ($f_jurnal_kelas && stripos($j['kelas'] ?? '', $f_jurnal_kelas) === false) return false;
              if ($f_jurnal_tgl && ($j['tanggal'] ?? '') !== $f_jurnal_tgl) return false;
              return true;
          });
        ?>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 no-print">
          <div>
            <h2 class="text-xl sm:text-2xl font-black text-white flex items-center space-x-2">
              <span class="w-10 h-10 rounded-xl bg-purple-600/30 text-purple-400 flex items-center justify-center">
                <i class="fas fa-book-reader"></i>
              </span>
              <span><?php echo ($userRole === 'admin' || $userRole === 'yayasan') ? 'Rekap &amp; Laporan Jurnal Mengajar Guru' : 'Jurnal Mengajar Harian Asatidz (KBM)'; ?></span>
            </h2>
            <p class="text-xs text-slate-400 mt-1"><?php echo ($userRole === 'admin' || $userRole === 'yayasan') ? 'Laporan rekapitulasi jurnal mengajar harian yang telah diisi oleh dewan guru.' : 'Dokumentasi materi KBM harian, catatan capaian belajar, dan evaluasi kelas yang otomatis masuk ke rekap Admin.'; ?></p>
          </div>
          <?php if ($userRole === 'admin' || $userRole === 'yayasan'): ?>
            <button onclick="window.print()" class="px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-black text-xs shadow-lg flex items-center space-x-2 transition">
              <i class="fas fa-print"></i>
              <span>Cetak Rekap Jurnal KBM</span>
            </button>
          <?php endif; ?>
        </div>

        <?php if ($userRole === 'guru'): ?>
          <!-- Form Input Jurnal Guru (Dengan Pilihan Kelas Terstruktur) -->
          <div class="glass-panel p-6 rounded-3xl border border-emerald-900/60 bg-[#041a14] mb-8 shadow-xl no-print text-xs">
            <h3 class="text-sm font-black text-white mb-4 flex items-center space-x-2">
              <i class="fas fa-pen-nib text-purple-400"></i>
              <span>Tulis Jurnal Mengajar Hari Ini</span>
            </h3>
            <form method="POST" action="index.php?menu=jurnal_guru" class="space-y-4">
              <input type="hidden" name="action" value="save_jurnal_guru">

              <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div>
                  <label class="block font-bold text-slate-300 mb-1">Tanggal KBM</label>
                  <input type="date" name="tanggal" value="<?php echo date('Y-m-d'); ?>" required class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono focus:outline-none focus:border-amber-400">
                </div>
                <div>
                  <label class="block font-bold text-slate-300 mb-1">Pilih Kelas</label>
                  <select name="kelas" required class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-amber-400">
                    <option value="">-- Pilih Kelas --</option>
                    <optgroup label="Sekolah Menengah Pertama (SMP)">
                      <option value="SMP Kelas 7">SMP Kelas 7</option>
                      <option value="SMP Kelas 8">SMP Kelas 8</option>
                      <option value="SMP Kelas 9">SMP Kelas 9</option>
                    </optgroup>
                    <optgroup label="Sekolah Menengah Atas (SMA)">
                      <option value="SMA Kelas 10">SMA Kelas 10</option>
                      <option value="SMA Kelas 11">SMA Kelas 11</option>
                      <option value="SMA Kelas 12">SMA Kelas 12</option>
                    </optgroup>
                    <optgroup label="Madrasah Diniyah (Madin)">
                      <option value="Ula A">Madin: Ula A</option>
                      <option value="Ula B">Madin: Ula B</option>
                      <option value="Wustho A">Madin: Wustho A</option>
                      <option value="Wustho B">Madin: Wustho B</option>
                      <option value="Ulya">Madin: Ulya</option>
                    </optgroup>
                  </select>
                </div>
                <div>
                  <label class="block font-bold text-slate-300 mb-1">Mata Pelajaran</label>
                  <input type="text" name="mapel" list="list-mapel-jurnal" required placeholder="Ketik / pilih mapel..." class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-amber-400">
                  <datalist id="list-mapel-jurnal">
                    <option value="Fiqih (Fathul Qorib)">
                    <option value="Nahwu (Jurumiyyah / Imrithi)">
                    <option value="Shorof (Al-Amtsilah At-Tashrifiyyah)">
                    <option value="Aqidah Akhlak (Taisirul Kholaq)">
                    <option value="Al-Qur'an Hadits">
                    <option value="Bahasa Arab">
                    <option value="Pendidikan Agama Islam (PAI)">
                    <option value="Matematika">
                    <option value="Ilmu Pengetahuan Alam (IPA)">
                    <option value="Ilmu Pengetahuan Sosial (IPS)">
                    <option value="Bahasa Indonesia">
                    <option value="Bahasa Inggris">
                  </datalist>
                </div>
                <div>
                  <label class="block font-bold text-slate-300 mb-1">Jam Ke</label>
                  <input type="text" name="jam_ke" value="1 - 2" placeholder="Contoh: 1 - 2" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono focus:outline-none focus:border-amber-400">
                </div>
              </div>

              <div>
                <label class="block font-bold text-slate-300 mb-1">Pokok Bahasan / Materi yang Diajarkan</label>
                <input type="text" name="materi" required placeholder="Contoh: Bab Thaharah: Wudhu dan Syarat Sahnya..." class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-amber-400">
              </div>

              <div>
                <label class="block font-bold text-slate-300 mb-1">Catatan Perkembangan Siswa / Evaluasi Kelas</label>
                <textarea name="catatan_kelas" rows="3" placeholder="Catatan keaktifan siswa, kendala kelas, atau materi tuntas..." class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl p-3 text-white focus:outline-none focus:border-amber-400"></textarea>
              </div>

              <div class="flex items-center justify-between pt-2">
                <span class="text-slate-400 text-[11px]">Guru Pengampu: <strong class="text-white"><?php echo htmlspecialchars($userName); ?></strong></span>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-purple-600 hover:bg-purple-500 text-white font-bold text-xs shadow-lg flex items-center space-x-2 transition">
                  <i class="fas fa-check"></i>
                  <span>Simpan Jurnal Mengajar</span>
                </button>
              </div>
            </form>
          </div>
        <?php endif; ?>

        <!-- Filter Bar untuk Jurnal -->
        <form method="GET" action="index.php" class="no-print p-4 rounded-3xl bg-[#041a14] border border-emerald-900/60 mb-6 flex flex-wrap items-center gap-3 text-xs shadow-xl">
          <input type="hidden" name="menu" value="jurnal_guru">
          <div class="flex-1 min-w-[160px]">
            <select name="f_jurnal_kelas" onchange="this.form.submit()" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
              <option value="">Semua Kelas</option>
              <?php foreach (['SMP Kelas 7', 'SMP Kelas 8', 'SMP Kelas 9', 'SMA Kelas 10', 'SMA Kelas 11', 'SMA Kelas 12', 'Ula A', 'Ula B', 'Wustho A', 'Wustho B', 'Ulya'] as $jk): ?>
                <option value="<?php echo $jk; ?>" <?php echo $f_jurnal_kelas === $jk ? 'selected' : ''; ?>><?php echo $jk; ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="flex-1 min-w-[150px]">
            <input type="date" name="f_jurnal_tgl" value="<?php echo htmlspecialchars($f_jurnal_tgl); ?>" onchange="this.form.submit()" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono">
          </div>
          <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold">Filter</button>
          <a href="?menu=jurnal_guru" class="px-3 py-2 rounded-xl bg-emerald-950 text-slate-300">Reset</a>
        </form>

        <!-- Historical Jurnal Records (Rekap Terpadu) -->
        <div class="glass-panel rounded-3xl border border-emerald-900/60 overflow-hidden bg-[#041a14] shadow-2xl mb-8">
          <div class="p-4 border-b border-emerald-900/60 bg-[#031510] flex items-center justify-between">
            <h3 class="text-xs font-bold text-white flex items-center space-x-2">
              <i class="fas fa-history text-amber-400"></i>
              <span>Rekapitulasi Jurnal KBM Seluruh Dewan Guru</span>
            </h3>
            <span class="text-[11px] text-slate-400">Total: <strong class="text-amber-400"><?php echo count($filteredJurnal); ?></strong> Jurnal Tercatat</span>
          </div>
          <div class="overflow-x-auto text-xs">
            <table class="w-full text-left border-collapse">
              <thead>
                <tr class="bg-[#031510] border-b border-emerald-900/70 text-slate-400 uppercase text-[10px] font-bold">
                  <th class="py-3 px-4">Tanggal & Jam</th>
                  <th class="py-3 px-4">Guru Pengampu</th>
                  <th class="py-3 px-4">Kelas & Mapel</th>
                  <th class="py-3 px-4">Materi Bahasan</th>
                  <th class="py-3 px-4">Catatan Perkembangan</th>
                  <?php if ($userRole !== 'yayasan'): ?>
                    <th class="py-3 px-4 text-center no-print">Aksi</th>
                  <?php endif; ?>
                </tr>
              </thead>
              <tbody class="divide-y divide-emerald-950/60">
                <?php if (empty($filteredJurnal)): ?>
                  <tr><td colspan="6" class="py-8 text-center text-slate-400 italic">Belum ada jurnal mengajar tercatat untuk filter ini.</td></tr>
                <?php else: ?>
                  <?php foreach (array_reverse($filteredJurnal) as $jn): ?>
                    <tr class="hover:bg-emerald-900/20 transition">
                      <td class="py-3 px-4 font-mono text-slate-300 whitespace-nowrap">
                        <div class="font-bold text-white"><?php echo htmlspecialchars($jn['tanggal'] ?? ''); ?></div>
                        <span class="text-[10px] text-cyan-400">Jam: <?php echo htmlspecialchars($jn['jam_ke'] ?? '-'); ?></span>
                      </td>
                      <td class="py-3 px-4 font-bold text-white"><?php echo htmlspecialchars($jn['guru_nama'] ?? ''); ?></td>
                      <td class="py-3 px-4">
                        <div class="font-bold text-emerald-400"><?php echo htmlspecialchars($jn['kelas'] ?? ''); ?></div>
                        <span class="text-amber-300"><?php echo htmlspecialchars($jn['mapel'] ?? ''); ?></span>
                      </td>
                      <td class="py-3 px-4 font-semibold text-white"><?php echo htmlspecialchars($jn['materi'] ?? ''); ?></td>
                      <td class="py-3 px-4 text-slate-300"><?php echo htmlspecialchars($jn['catatan_kelas'] ?? ($jn['catatan'] ?? '-')); ?></td>
                      <?php if ($userRole !== 'yayasan'): ?>
                        <td class="py-3 px-4 text-center no-print whitespace-nowrap">
                          <div class="inline-flex items-center space-x-1.5">
                            <button type="button" onclick='openEditJurnalModal(<?php echo json_encode($jn); ?>)' class="px-2.5 py-1 rounded-lg bg-amber-500/20 text-amber-300 hover:bg-amber-500 hover:text-slate-950 border border-amber-500/40 text-[11px] font-bold transition flex items-center space-x-1" title="Edit Jurnal">
                              <i class="fas fa-edit"></i>
                              <span>Edit</span>
                            </button>
                            <form method="POST" action="index.php?menu=jurnal_guru" onsubmit="return confirm('Hapus jurnal mengajar ini?');" class="inline">
                              <input type="hidden" name="action" value="delete_jurnal_guru">
                              <input type="hidden" name="id" value="<?php echo htmlspecialchars($jn['id'] ?? ''); ?>">
                              <button type="submit" class="p-1.5 rounded-lg bg-rose-500/20 text-rose-300 hover:bg-rose-600 hover:text-white border border-rose-500/40 text-[11px] transition" title="Hapus Jurnal">
                                <i class="fas fa-trash"></i>
                              </button>
                            </form>
                          </div>
                        </td>
                      <?php endif; ?>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      <!-- ========================================================================= -->
      <!-- VIEW: PRESENSI & ABSENSI DEWAN GURU (FOTO SELFIE & WATERMARK WAKTU)       -->
      <!-- ========================================================================= -->

<?php endif; ?>
  <div id="modal-edit-absen" class="hidden fixed inset-0 z-50 bg-black/75 flex items-center justify-center p-4 no-print">
    <div class="glass-panel w-full max-w-md rounded-3xl p-6 border border-emerald-600/40 bg-[#041d16] text-xs shadow-2xl">
      <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60 mb-4">
        <h3 class="text-sm font-black text-white flex items-center space-x-2">
          <i class="fas fa-user-edit text-amber-400"></i>
          <span>Edit Status Presensi Santri</span>
        </h3>
        <button onclick="document.getElementById('modal-edit-absen').classList.add('hidden');" class="text-slate-400 hover:text-white"><i class="fas fa-times"></i></button>
      </div>
      <form method="POST" action="index.php?menu=absen_kelas" class="space-y-4">
        <input type="hidden" name="action" value="update_absen_kelas">
        <input type="hidden" name="id" id="edit-absen-id">

        <div>
          <label class="block font-bold text-slate-400 mb-1">Nama Santri & NIS</label>
          <input type="text" id="edit-absen-nama" readonly class="w-full bg-[#031510] border border-emerald-900 rounded-xl px-3 py-2 text-white font-bold opacity-80 cursor-not-allowed">
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-bold text-slate-400 mb-1">Kelas</label>
            <input type="text" id="edit-absen-kelas" readonly class="w-full bg-[#031510] border border-emerald-900 rounded-xl px-3 py-2 text-emerald-400 font-bold opacity-80 cursor-not-allowed">
          </div>
          <div>
            <label class="block font-bold text-slate-400 mb-1">Mata Pelajaran</label>
            <input type="text" id="edit-absen-mapel" readonly class="w-full bg-[#031510] border border-emerald-900 rounded-xl px-3 py-2 text-amber-300 font-bold opacity-80 cursor-not-allowed">
          </div>
        </div>

        <div>
          <label class="block font-bold text-slate-300 mb-2">Status Kehadiran Santri</label>
          <div class="grid grid-cols-4 gap-2">
            <label class="p-2.5 rounded-xl border border-emerald-800 bg-[#031510] text-center cursor-pointer hover:border-emerald-500">
              <input type="radio" name="status" id="edit-status-hadir" value="Hadir" class="mr-1">
              <span class="text-emerald-400 font-bold">Hadir</span>
            </label>
            <label class="p-2.5 rounded-xl border border-emerald-800 bg-[#031510] text-center cursor-pointer hover:border-cyan-500">
              <input type="radio" name="status" id="edit-status-sakit" value="Sakit" class="mr-1">
              <span class="text-cyan-400 font-bold">Sakit</span>
            </label>
            <label class="p-2.5 rounded-xl border border-emerald-800 bg-[#031510] text-center cursor-pointer hover:border-amber-500">
              <input type="radio" name="status" id="edit-status-izin" value="Izin" class="mr-1">
              <span class="text-amber-400 font-bold">Izin</span>
            </label>
            <label class="p-2.5 rounded-xl border border-emerald-800 bg-[#031510] text-center cursor-pointer hover:border-rose-500">
              <input type="radio" name="status" id="edit-status-alpa" value="Alpa" class="mr-1">
              <span class="text-rose-400 font-bold">Alpa</span>
            </label>
          </div>
        </div>

        <div>
          <label class="block font-bold text-slate-300 mb-1">Catatan KBM / Alasan</label>
          <input type="text" name="catatan" id="edit-absen-catatan" placeholder="Keterangan..." class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
        </div>

        <div class="pt-3 flex justify-end space-x-2">
          <button type="button" onclick="document.getElementById('modal-edit-absen').classList.add('hidden');" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300">Batal</button>
          <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold shadow-lg">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ================= MODAL EDIT JURNAL MENGAJAR ================= -->
  <div id="modal-edit-jurnal" class="hidden fixed inset-0 z-50 bg-black/75 flex items-center justify-center p-4 no-print">
    <div class="glass-panel w-full max-w-lg rounded-3xl p-6 border border-emerald-600/40 bg-[#041d16] text-xs shadow-2xl">
      <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60 mb-4">
        <h3 class="text-sm font-black text-white flex items-center space-x-2">
          <i class="fas fa-edit text-purple-400"></i>
          <span>Edit Jurnal Mengajar</span>
        </h3>
        <button onclick="document.getElementById('modal-edit-jurnal').classList.add('hidden');" class="text-slate-400 hover:text-white"><i class="fas fa-times"></i></button>
      </div>
      <form method="POST" action="index.php?menu=jurnal_guru" class="space-y-4">
        <input type="hidden" name="action" value="update_jurnal_guru">
        <input type="hidden" name="id" id="edit-jurnal-id">

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-bold text-slate-300 mb-1">Tanggal</label>
            <input type="date" name="tanggal" id="edit-jurnal-tanggal" required class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono">
          </div>
          <div>
            <label class="block font-bold text-slate-300 mb-1">Jam Ke</label>
            <input type="text" name="jam_ke" id="edit-jurnal-jam" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono">
          </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-bold text-slate-300 mb-1">Kelas</label>
            <input type="text" name="kelas" id="edit-jurnal-kelas" required class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
          </div>
          <div>
            <label class="block font-bold text-slate-300 mb-1">Mata Pelajaran</label>
            <input type="text" name="mapel" id="edit-jurnal-mapel" required class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
          </div>
        </div>

        <div>
          <label class="block font-bold text-slate-300 mb-1">Materi Pokok Bahasan</label>
          <input type="text" name="materi" id="edit-jurnal-materi" required class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
        </div>

        <div>
          <label class="block font-bold text-slate-300 mb-1">Catatan Evaluasi KBM</label>
          <textarea name="catatan_kelas" id="edit-jurnal-catatan" rows="3" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl p-3 text-white"></textarea>
        </div>

        <div class="pt-3 flex justify-end space-x-2">
          <button type="button" onclick="document.getElementById('modal-edit-jurnal').classList.add('hidden');" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300">Batal</button>
          <button type="submit" class="px-5 py-2 rounded-xl bg-purple-600 hover:bg-purple-500 text-white font-bold shadow-lg">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>


<script>
  function openEditAbsenModal(item) {
    if (!item) return;
    document.getElementById('edit-absen-id').value = item.id || '';
    document.getElementById('edit-absen-nama').value = (item.nama_santri || '') + ' (' + (item.santri_nis || '') + ')';
    document.getElementById('edit-absen-kelas').value = item.kelas || '';
    document.getElementById('edit-absen-mapel').value = item.mapel || '';
    document.getElementById('edit-absen-catatan').value = item.catatan || '';

    const st = (item.status || 'Hadir').toLowerCase();
    document.getElementById('edit-status-hadir').checked = (st === 'hadir');
    document.getElementById('edit-status-sakit').checked = (st === 'sakit');
    document.getElementById('edit-status-izin').checked = (st === 'izin');
    document.getElementById('edit-status-alpa').checked = (st === 'alpa');

    document.getElementById('modal-edit-absen').classList.remove('hidden');
  }

  function openEditJurnalModal(item) {
    if (!item) return;
    document.getElementById('edit-jurnal-id').value = item.id || '';
    document.getElementById('edit-jurnal-tanggal').value = item.tanggal || '';
    document.getElementById('edit-jurnal-kelas').value = item.kelas || '';
    document.getElementById('edit-jurnal-mapel').value = item.mapel || '';
    document.getElementById('edit-jurnal-materi').value = item.materi || '';
    document.getElementById('edit-jurnal-catatan').value = item.catatan || '';

    document.getElementById('modal-edit-jurnal').classList.remove('hidden');
  }

  function setAllHadir() {
    document.querySelectorAll('.radio-hadir').forEach(r => r.checked = true);
  }
</script>
