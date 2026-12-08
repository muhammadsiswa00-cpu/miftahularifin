<?php
// ==============================================================================
// MODUL DATA SANTRI, ASRAMA & ALUMNI
// ==============================================================================
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($userRole === 'yayasan') {
        $error_msg = 'Akses Ditolak: Akun Pimpinan & Yayasan bersifat Read-Only.';
    } else {
        if ($action === 'add_santri') {
            $res = add_santri($_POST);
            $success_msg = "Data santri berhasil ditambahkan (NIS: " . htmlspecialchars($_POST['nis'] ?? '') . ").";
            $santriList = get_all_santri();
        } elseif ($action === 'import_santri_batch') {
            $rowsJson = $_POST['rows_json'] ?? '[]';
            $rows = json_decode($rowsJson, true);
            $modeDuplicate = $_POST['duplicate_mode'] ?? 'skip'; // 'skip' atau 'update'
            if (!is_array($rows) || empty($rows)) {
                $error_msg = "Tidak ada data valid untuk diimpor dari file Excel.";
            } else {
                // Safety net: jika ada baris dengan multi-line (\n) akibat cache JS lama, pecah di sisi server
                $expandedRows = [];
                foreach ($rows as $r) {
                    $rawNama = (string)($r['nama'] ?? '');
                    if (strpos($rawNama, "\n") !== false) {
                        $splitFn = fn($v) => array_map('trim', preg_split('/\r?\n/', (string)($v ?? '')));
                        $pickFn = fn($arr, $i) => count($arr) > 1 ? ($arr[$i] ?? '') : ($arr[0] ?? '');
                        $namaLines = $splitFn($rawNama);
                        $nisLines = $splitFn($r['nis'] ?? '');
                        $tempatLines = $splitFn($r['tempat_lahir'] ?? '');
                        $tglLines = $splitFn($r['tanggal_lahir'] ?? '');
                        $genderLines = $splitFn($r['gender'] ?? 'Putra');
                        $madinLines = $splitFn($r['kelas_madin'] ?? '-');
                        $formalLines = $splitFn($r['sekolah_formal'] ?? 'SMP Kelas 7');
                        $asramaLines = $splitFn($r['asrama'] ?? 'Tidak Mondok');
                        $waliLines = $splitFn($r['wali'] ?? '');
                        $waLines = $splitFn($r['no_wa_ortu'] ?? '');
                        $alamatLines = $splitFn($r['alamat'] ?? '');
                        foreach ($namaLines as $idx => $nVal) {
                            if ($nVal === '') continue;
                            $waliVal = $pickFn($waliLines, $idx);
                            $waVal = $pickFn($waLines, $idx);
                            if ($waVal === $waliVal && !preg_match('/\d{5,}/', $waVal)) {
                                $waVal = '';
                            }
                            $expandedRows[] = [
                                'nis' => $pickFn($nisLines, $idx),
                                'nama' => $nVal,
                                'tempat_lahir' => $pickFn($tempatLines, $idx),
                                'tanggal_lahir' => $pickFn($tglLines, $idx),
                                'gender' => $pickFn($genderLines, $idx) ?: 'Putra',
                                'kelas_madin' => $pickFn($madinLines, $idx) ?: '-',
                                'sekolah_formal' => $pickFn($formalLines, $idx) ?: 'SMP Kelas 7',
                                'asrama' => $pickFn($asramaLines, $idx) ?: 'Tidak Mondok',
                                'wali' => $waliVal,
                                'no_wa_ortu' => $waVal,
                                'alamat' => $pickFn($alamatLines, $idx),
                            ];
                        }
                    } else {
                        $waliVal = trim((string)($r['wali'] ?? ''));
                        $waVal = trim((string)($r['no_wa_ortu'] ?? ''));
                        if ($waVal !== '' && $waVal === $waliVal && !preg_match('/\d{5,}/', $waVal)) {
                            $r['no_wa_ortu'] = '';
                        }
                        $expandedRows[] = $r;
                    }
                }
                $rows = $expandedRows;

                $existingByNis = [];
                foreach (get_all_santri() as $ex) {
                    if (!empty($ex['nis'])) {
                        $existingByNis[trim((string)$ex['nis'])] = $ex;
                    }
                }
                $imported = 0;
                $updated = 0;
                $skipped = 0;
                foreach ($rows as $r) {
                    $nis = trim((string)($r['nis'] ?? ''));
                    $nama = trim((string)($r['nama'] ?? ''));
                    if ($nama === '') continue;
                    if ($nis === '') {
                        $nis = 'MIFA-' . date('Y') . '-' . rand(100, 999);
                    }
                    $r['nis'] = $nis;
                    if (isset($existingByNis[$nis])) {
                        if ($modeDuplicate === 'update') {
                            update_santri($existingByNis[$nis]['id'], $r);
                            $updated++;
                        } else {
                            $skipped++;
                        }
                    } else {
                        add_santri($r);
                        $existingByNis[$nis] = ['id' => $nis];
                        $imported++;
                    }
                }
                $success_msg = "Impor Excel selesai: {$imported} siswa ditambahkan" . ($updated > 0 ? ", {$updated} diperbarui" : "") . ($skipped > 0 ? ", {$skipped} dilewati (NIS sudah ada)" : "") . ".";
                $santriList = get_all_santri();
            }
        } elseif ($action === 'edit_santri') {
            $id = $_POST['id'] ?? '';
            update_santri($id, $_POST);
            $success_msg = "Data santri berhasil diperbarui.";
            $santriList = get_all_santri();
        } elseif ($action === 'delete_santri') {
            $id = $_POST['id'] ?? '';
            delete_santri($id);
            $success_msg = "Data santri berhasil dihapus.";
            $santriList = get_all_santri();
        } elseif ($action === 'naik_kelas_single') {
            $id = $_POST['id'] ?? '';
            $targetFormal = $_POST['target_formal'] ?? null;
            $targetMadin = $_POST['target_madin'] ?? null;
            $res = proses_naik_kelas_santri($id, $targetFormal, $targetMadin);
            if ($res) {
                $namaRes = is_array($res) ? ($res['nama'] ?? 'Santri') : 'Santri';
                if ($targetFormal === 'Lulus' || $targetMadin === 'Khatam') {
                    $success_msg = "Santri " . htmlspecialchars($namaRes) . " resmi dinyatakan lulus & dipindahkan ke Alumni.";
                } else {
                    $kelasBaru = is_array($res) ? ($res['sekolah_formal'] ?? '') : ($targetFormal ?? '');
                    $success_msg = "Santri " . htmlspecialchars($namaRes) . " berhasil dinaikkan ke kelas " . htmlspecialchars($kelasBaru ?: 'berikutnya') . ".";
                }
            }
            $santriList = get_all_santri();
            $alumniList = get_all_alumni();
        } elseif ($action === 'luluskan_santri') {
            $id = $_POST['id'] ?? '';
            $res = proses_luluskan_santri($id);
            if ($res) {
                $success_msg = "Santri " . htmlspecialchars($res['nama']) . " resmi dinyatakan lulus & dipindahkan ke Alumni.";
            }
            $santriList = get_all_santri();
            $alumniList = get_all_alumni();
        } elseif ($action === 'add_asrama') {
            add_asrama($_POST);
            $success_msg = "Gedung/Kamar asrama berhasil ditambahkan.";
            $asramaList = get_all_asrama();
        } elseif ($action === 'edit_asrama') {
            $id = $_POST['id'] ?? '';
            update_asrama($id, $_POST);
            $success_msg = "Data asrama berhasil diperbarui.";
            $asramaList = get_all_asrama();
        } elseif ($action === 'delete_asrama') {
            $id = $_POST['id'] ?? '';
            delete_asrama($id);
            $success_msg = "Data asrama berhasil dihapus.";
            $asramaList = get_all_asrama();
        }
    }
}
?>
      <?php if ($menu === 'santri'): ?>
        <?php
          $q = strtolower(trim($_GET['q'] ?? ''));
          $f_gender = $_GET['filter_gender'] ?? '';
          $f_madin = $_GET['filter_madin'] ?? '';
          $f_formal = $_GET['filter_formal'] ?? '';
          $viewMode = $_GET['view'] ?? '';

          // Otomatis deteksi mode jika user memilih filter khusus
          if (empty($viewMode)) {
              if (!empty($f_madin) && empty($f_formal)) {
                  $viewMode = 'madin';
              } elseif (!empty($f_formal) && empty($f_madin)) {
                  $viewMode = 'formal';
              } else {
                  $viewMode = 'all';
              }
          }

          // Hitung total santri Madin dan Formal untuk badge counter
          $countMadinOnly = 0;
          $countFormalOnly = 0;
          foreach ($santriList as $stt) {
              $km = trim($stt['kelas_madin'] ?? '');
              $sf = trim($stt['sekolah_formal'] ?? '');
              if (!empty($km) && $km !== '-' && strtolower($km) !== 'non-madin') $countMadinOnly++;
              if (!empty($sf) && $sf !== '-' && strpos($sf, 'Salaf') === false && strpos($sf, 'Non-Formal') === false) $countFormalOnly++;
          }

          $filteredSantri = array_filter($santriList, function($s) use ($q, $f_gender, $f_madin, $f_formal, $viewMode) {
              if ($f_gender && ($s['gender'] ?? '') !== $f_gender) return false;

              // Filter Madin
              if ($f_madin === 'ALL_MADIN') {
                  $km = trim($s['kelas_madin'] ?? '');
                  if (empty($km) || $km === '-' || strtolower($km) === 'non-madin') return false;
              } elseif ($f_madin && ($s['kelas_madin'] ?? '') !== $f_madin) {
                  return false;
              }

              // Filter Formal
              if ($f_formal === 'ALL_FORMAL') {
                  $sf = trim($s['sekolah_formal'] ?? '');
                  if (empty($sf) || $sf === '-' || strpos($sf, 'Salaf') !== false || strpos($sf, 'Non-Formal') !== false) return false;
              } elseif ($f_formal && strpos(($s['sekolah_formal'] ?? ''), $f_formal) === false) {
                  return false;
              }

              // Filter berdasarkan Mode Tampilan (View Mode Tab)
              if ($viewMode === 'madin') {
                  $km = trim($s['kelas_madin'] ?? '');
                  if (empty($km) || $km === '-' || strtolower($km) === 'non-madin') return false;
              } elseif ($viewMode === 'formal') {
                  $sf = trim($s['sekolah_formal'] ?? '');
                  if (empty($sf) || $sf === '-' || strpos($sf, 'Salaf') !== false || strpos($sf, 'Non-Formal') !== false) return false;
              }

              if ($q) {
                  $haystack = strtolower(($s['nis'] ?? '') . ' ' . ($s['nama'] ?? '') . ' ' . ($s['wali'] ?? '') . ' ' . ($s['asrama'] ?? '') . ' ' . ($s['kelas_madin'] ?? '') . ' ' . ($s['sekolah_formal'] ?? ''));
                  if (strpos($haystack, $q) === false) return false;
              }
              return true;
          });
        ?>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
          <div>
            <h2 class="text-xl sm:text-2xl font-black text-white flex items-center space-x-2">
              <span class="w-10 h-10 rounded-xl bg-emerald-600/30 text-emerald-400 flex items-center justify-center">
                <i class="fas fa-user-graduate"></i>
              </span>
              <span>Data Santri & Siswa (Umum)</span>
            </h2>
            <p class="text-xs text-slate-400 mt-1">Total <?php echo count($santriList); ?> santri terdaftar di database.</p>
          </div>
          <?php if ($userRole !== 'yayasan'): ?>
            <div class="flex flex-wrap items-center gap-2">
              <button type="button" onclick="document.getElementById('modal-import-excel').classList.remove('hidden');" class="px-4 py-2.5 rounded-xl bg-amber-500/20 hover:bg-amber-500/30 border border-amber-400/50 text-amber-300 font-bold text-xs shadow flex items-center space-x-1.5 transition">
                <i class="fas fa-file-excel"></i>
                <span>Import Excel</span>
              </button>
              <button onclick="document.getElementById('modal-add-santri').classList.remove('hidden');" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow flex items-center space-x-1.5 transition">
                <i class="fas fa-user-plus"></i>
                <span>Tambah Santri</span>
              </button>
            </div>
          <?php endif; ?>
        </div>

        <!-- FITUR PILIHAN JENJANG: SEMUA / KHUSUS MADIN / KHUSUS FORMAL -->
        <div class="flex flex-wrap items-center gap-2 mb-4">
          <a href="?menu=santri&view=all" class="px-4 py-2.5 rounded-2xl font-black text-xs flex items-center space-x-2 transition <?php echo $viewMode === 'all' ? 'bg-emerald-600 text-white shadow-lg shadow-emerald-950' : 'bg-[#041a14] text-slate-300 hover:text-white border border-emerald-900/60'; ?>">
            <i class="fas fa-users"></i>
            <span>Semua Data (Madin & Formal)</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] <?php echo $viewMode === 'all' ? 'bg-white/20 text-white font-extrabold' : 'bg-emerald-950 text-emerald-400 font-bold'; ?>"><?php echo count($santriList); ?></span>
          </a>

          <a href="?menu=santri&view=madin" class="px-4 py-2.5 rounded-2xl font-black text-xs flex items-center space-x-2 transition <?php echo $viewMode === 'madin' ? 'bg-emerald-600 text-white shadow-lg shadow-emerald-950 ring-2 ring-emerald-400/40' : 'bg-[#041a14] text-slate-300 hover:text-white border border-emerald-900/60'; ?>">
            <i class="fas fa-book-quran text-amber-400"></i>
            <span>Khusus Jenjang Madin</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] <?php echo $viewMode === 'madin' ? 'bg-white/20 text-white font-extrabold' : 'bg-emerald-950 text-emerald-400 font-bold'; ?>"><?php echo $countMadinOnly; ?></span>
          </a>

          <a href="?menu=santri&view=formal" class="px-4 py-2.5 rounded-2xl font-black text-xs flex items-center space-x-2 transition <?php echo $viewMode === 'formal' ? 'bg-cyan-600 text-white shadow-lg shadow-cyan-950 ring-2 ring-cyan-400/40' : 'bg-[#041a14] text-slate-300 hover:text-white border border-emerald-900/60'; ?>">
            <i class="fas fa-school text-cyan-400"></i>
            <span>Khusus Sekolah Formal (SMP / SMA)</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] <?php echo $viewMode === 'formal' ? 'bg-white/20 text-white font-extrabold' : 'bg-cyan-950 text-cyan-400 font-bold'; ?>"><?php echo $countFormalOnly; ?></span>
          </a>
        </div>

        <!-- Filter & Search Toolbar (Sesuai Foto Kedua) -->
        <form method="GET" action="index.php" class="p-4 rounded-2xl bg-[#041a14] border border-emerald-900/60 mb-6 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3 text-xs">
          <input type="hidden" name="menu" value="santri">
          <input type="hidden" name="view" value="<?php echo htmlspecialchars($viewMode); ?>">
          <div>
            <label class="block text-[10px] font-bold text-slate-400 mb-1">Cari Nama / NIS / Wali</label>
            <input type="text" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Ketik kata kunci..." class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-amber-400">
          </div>
          <div>
            <label class="block text-[10px] font-bold text-slate-400 mb-1">Jenjang Madin</label>
            <select name="filter_madin" onchange="if(this.value){ document.querySelector('input[name=view]').value='madin'; } this.form.submit();" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-amber-400">
              <option value="">Semua Kelas Madin</option>
              <option value="ALL_MADIN" <?php echo $f_madin === 'ALL_MADIN' ? 'selected' : ''; ?>>-- Tampilkan Semua Santri Madin --</option>
              <option value="Ula A" <?php echo $f_madin === 'Ula A' ? 'selected' : ''; ?>>Ula A</option>
              <option value="Ula B" <?php echo $f_madin === 'Ula B' ? 'selected' : ''; ?>>Ula B</option>
              <option value="Wustho A" <?php echo $f_madin === 'Wustho A' ? 'selected' : ''; ?>>Wustho A</option>
              <option value="Wustho B" <?php echo $f_madin === 'Wustho B' ? 'selected' : ''; ?>>Wustho B</option>
              <option value="Ulya" <?php echo $f_madin === 'Ulya' ? 'selected' : ''; ?>>Ulya</option>
            </select>
          </div>
          <div>
            <label class="block text-[10px] font-bold text-slate-400 mb-1">Formal</label>
            <select name="filter_formal" onchange="if(this.value){ document.querySelector('input[name=view]').value='formal'; } this.form.submit();" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-amber-400">
              <option value="">Semua Formal</option>
              <option value="ALL_FORMAL" <?php echo $f_formal === 'ALL_FORMAL' ? 'selected' : ''; ?>>-- Tampilkan Semua Formal (SMP &amp; SMA) --</option>
              <option value="SMP" <?php echo $f_formal === 'SMP' ? 'selected' : ''; ?>>Semua SMP (Kelas 7, 8, 9)</option>
              <option value="SMP Kelas 7" <?php echo $f_formal === 'SMP Kelas 7' ? 'selected' : ''; ?>>SMP Kelas 7</option>
              <option value="SMP Kelas 8" <?php echo $f_formal === 'SMP Kelas 8' ? 'selected' : ''; ?>>SMP Kelas 8</option>
              <option value="SMP Kelas 9" <?php echo $f_formal === 'SMP Kelas 9' ? 'selected' : ''; ?>>SMP Kelas 9</option>
              <option value="SMA" <?php echo $f_formal === 'SMA' ? 'selected' : ''; ?>>Semua SMA (Kelas 10, 11, 12)</option>
              <option value="SMA Kelas 10" <?php echo $f_formal === 'SMA Kelas 10' ? 'selected' : ''; ?>>SMA Kelas 10</option>
              <option value="SMA Kelas 11" <?php echo $f_formal === 'SMA Kelas 11' ? 'selected' : ''; ?>>SMA Kelas 11</option>
              <option value="SMA Kelas 12" <?php echo $f_formal === 'SMA Kelas 12' ? 'selected' : ''; ?>>SMA Kelas 12</option>
              <option value="Non-Formal" <?php echo $f_formal === 'Non-Formal' ? 'selected' : ''; ?>>Salaf (Non-Formal)</option>
            </select>
          </div>
          <div>
            <label class="block text-[10px] font-bold text-slate-400 mb-1">Jenis Kelamin</label>
            <select name="filter_gender" onchange="this.form.submit();" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-amber-400">
              <option value="">Semua Gender</option>
              <option value="Putra" <?php echo $f_gender === 'Putra' ? 'selected' : ''; ?>>Putra</option>
              <option value="Putri" <?php echo $f_gender === 'Putri' ? 'selected' : ''; ?>>Putri</option>
            </select>
          </div>
          <div class="flex items-end space-x-2">
            <button type="submit" class="flex-1 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold transition">
              <i class="fas fa-filter"></i> Filter
            </button>
            <a href="?menu=santri&view=<?php echo htmlspecialchars($viewMode); ?>" class="px-3 py-2 rounded-xl bg-emerald-950 text-slate-300 hover:text-white transition">Reset</a>
          </div>
        </form>

        <!-- Informasi Mode Tampilan Aktif -->
        <?php if ($viewMode === 'madin'): ?>
          <div class="p-3 mb-4 rounded-2xl bg-emerald-950/40 border border-emerald-800/60 flex items-center justify-between text-xs text-emerald-300">
            <div class="flex items-center space-x-2">
              <i class="fas fa-book-open text-amber-400"></i>
              <span>Fokus Tampilan: <strong>Hanya Data Jenjang Madin</strong> (Kolom Sekolah Formal disembunyikan).</span>
            </div>
            <a href="?menu=santri&view=all" class="text-amber-400 hover:underline font-bold text-[11px]">Tampilkan Semua Kolom &rarr;</a>
          </div>
        <?php elseif ($viewMode === 'formal'): ?>
          <div class="p-3 mb-4 rounded-2xl bg-cyan-950/40 border border-cyan-800/60 flex items-center justify-between text-xs text-cyan-300">
            <div class="flex items-center space-x-2">
              <i class="fas fa-school text-cyan-400"></i>
              <span>Fokus Tampilan: <strong>Hanya Data Sekolah Formal SMP &amp; SMA</strong> (Kolom Jenjang Madin disembunyikan).</span>
            </div>
            <a href="?menu=santri&view=all" class="text-cyan-300 hover:underline font-bold text-[11px]">Tampilkan Semua Kolom &rarr;</a>
          </div>
        <?php endif; ?>

        <!-- Santri Table -->
        <div class="glass-panel rounded-3xl border border-emerald-900/60 overflow-hidden bg-[#041a14] shadow-2xl">
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
              <thead>
                <tr class="bg-[#031510] border-b border-emerald-900/70 text-slate-400 uppercase text-[10px] font-bold">
                  <th class="py-3 px-4">NIS & Santri</th>
                  <th class="py-3 px-4">Gender</th>
                  
                  <?php if ($viewMode === 'all' || $viewMode === 'madin'): ?>
                    <th class="py-3 px-4">Jenjang Madin</th>
                  <?php endif; ?>

                  <?php if ($viewMode === 'all' || $viewMode === 'formal'): ?>
                    <th class="py-3 px-4">Sekolah Formal</th>
                  <?php endif; ?>

                  <th class="py-3 px-4">Asrama / Kamar</th>
                  <th class="py-3 px-4">Wali & No WA</th>
                  <th class="py-3 px-4 text-center">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-emerald-950/60">
                <?php if (empty($filteredSantri)): ?>
                  <tr>
                    <td colspan="<?php echo $viewMode === 'all' ? 7 : 6; ?>" class="py-8 text-center text-slate-400 italic">
                      Data santri tidak ditemukan pada filter ini.
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($filteredSantri as $s): ?>
                    <tr class="hover:bg-emerald-900/20 transition">
                      <td class="py-3 px-4">
                        <div class="font-bold text-white"><?php echo htmlspecialchars($s['nama'] ?? ''); ?></div>
                        <span class="text-[10px] font-mono text-amber-400"><?php echo htmlspecialchars($s['nis'] ?? ''); ?></span>
                      </td>
                      <td class="py-3 px-4">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo ($s['gender'] ?? '') === 'Putri' ? 'bg-pink-950 text-pink-300 border border-pink-700/50' : 'bg-cyan-950 text-cyan-300 border border-cyan-700/50'; ?>">
                          <?php echo htmlspecialchars($s['gender'] ?? 'Putra'); ?>
                        </span>
                      </td>

                      <?php if ($viewMode === 'all' || $viewMode === 'madin'): ?>
                        <td class="py-3 px-4 whitespace-nowrap">
                          <span class="inline-flex items-center whitespace-nowrap px-2.5 py-1 rounded-xl bg-emerald-950/80 text-emerald-300 border border-emerald-700/50 font-bold text-xs">
                            <i class="fas fa-book-open text-amber-400 mr-1.5 text-[10px]"></i><?php echo htmlspecialchars($s['kelas_madin'] ?? '-'); ?>
                          </span>
                        </td>
                      <?php endif; ?>

                      <?php if ($viewMode === 'all' || $viewMode === 'formal'): ?>
                        <td class="py-3 px-4 whitespace-nowrap">
                          <span class="inline-flex items-center whitespace-nowrap px-2.5 py-1 rounded-xl bg-cyan-950/80 text-cyan-300 border border-cyan-700/50 font-bold text-xs">
                            <i class="fas fa-graduation-cap text-cyan-400 mr-1.5 text-[10px]"></i><?php echo htmlspecialchars($s['sekolah_formal'] ?? '-'); ?>
                          </span>
                        </td>
                      <?php endif; ?>

                      <td class="py-3 px-4 text-slate-300"><?php echo htmlspecialchars($s['asrama'] ?? 'Tidak Mondok'); ?></td>
                      <td class="py-3 px-4">
                        <div class="text-white"><?php echo htmlspecialchars($s['wali'] ?? '-'); ?></div>
                        <div class="text-[10px] text-emerald-400 font-mono"><?php echo htmlspecialchars($s['no_wa_ortu'] ?? ($s['wa_wali'] ?? '-')); ?></div>
                      </td>
                      <td class="py-3 px-4 text-center">
                        <?php if ($userRole === 'yayasan'): ?>
                          <span class="text-[11px] text-slate-500 italic">Read-Only</span>
                        <?php else: ?>
                          <div class="flex items-center justify-center space-x-1.5">
                            <!-- TOMBOL EDIT DATA SANTRI -->
                            <button type="button" 
                                    onclick='openEditSantriModal(<?php echo json_encode($s, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>)' 
                                    class="p-1.5 rounded-lg bg-blue-950 hover:bg-blue-700 text-blue-300 hover:text-white border border-blue-700/50 transition" 
                                    title="Edit Data Santri">
                              <i class="fas fa-edit"></i>
                            </button>

                            <button type="button" 
                                    onclick='openNaikKelasModal(<?php echo json_encode($s, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>)' 
                                    class="p-1.5 rounded-lg bg-teal-950 hover:bg-teal-800 text-teal-300 border border-teal-700/50 transition" 
                                    title="Naik Kelas">
                              <i class="fas fa-level-up-alt"></i>
                            </button>
                            <form method="POST" action="index.php?menu=santri<?php echo $viewMode !== 'all' ? '&view=' . $viewMode : ''; ?>" onsubmit="return confirm('Luluskan santri ini ke data alumni?');" class="inline">
                              <input type="hidden" name="action" value="luluskan_santri">
                              <input type="hidden" name="id" value="<?php echo $s['id']; ?>">
                              <button type="submit" class="p-1.5 rounded-lg bg-amber-950 hover:bg-amber-800 text-amber-300 border border-amber-700/50" title="Luluskan Santri">
                                <i class="fas fa-graduation-cap"></i>
                              </button>
                            </form>
                            <form method="POST" action="index.php?menu=santri<?php echo $viewMode !== 'all' ? '&view=' . $viewMode : ''; ?>" onsubmit="return confirm('Hapus data santri ini?');" class="inline">
                              <input type="hidden" name="action" value="delete_santri">
                              <input type="hidden" name="id" value="<?php echo $s['id']; ?>">
                              <button type="submit" class="p-1.5 rounded-lg bg-rose-950 hover:bg-rose-800 text-rose-300 border border-rose-700/50" title="Hapus">
                                <i class="fas fa-trash"></i>
                              </button>
                            </form>
                          </div>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>



      <?php elseif ($menu === 'asrama'): ?>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
          <div>
            <h2 class="text-xl sm:text-2xl font-black text-white flex items-center space-x-2">
              <span class="w-10 h-10 rounded-xl bg-teal-600/30 text-teal-400 flex items-center justify-center">
                <i class="fas fa-bed"></i>
              </span>
              <span>Santri Mukim & Kelola Asrama</span>
            </h2>
            <p class="text-xs text-slate-400 mt-1">Pengaturan kapasitas gedung asrama, santri mondok, dan santri laju.</p>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
          <div class="glass-panel p-5 rounded-2xl border border-emerald-800/40 bg-[#041c15] text-center">
            <span class="text-[10px] text-slate-400 uppercase font-bold block">Santri Mukim (Mondok)</span>
            <div class="text-3xl font-black text-emerald-400 mt-1"><?php echo $santriMukim; ?></div>
            <span class="text-[11px] text-slate-400 mt-1 inline-block">Tinggal di lingkungan pondok</span>
          </div>
          <div class="glass-panel p-5 rounded-2xl border border-emerald-800/40 bg-[#041c15] text-center">
            <span class="text-[10px] text-slate-400 uppercase font-bold block">Santri Laju (Tidak Mondok)</span>
            <div class="text-3xl font-black text-amber-400 mt-1"><?php echo $santriLaju; ?></div>
            <span class="text-[11px] text-slate-400 mt-1 inline-block">Pulang-pergi setiap hari</span>
          </div>
          <div class="glass-panel p-5 rounded-2xl border border-emerald-800/40 bg-[#041c15] text-center">
            <span class="text-[10px] text-slate-400 uppercase font-bold block">Total Gedung / Kamar Asrama</span>
            <div class="text-3xl font-black text-teal-400 mt-1"><?php echo count($asramaList); ?></div>
            <span class="text-[11px] text-slate-400 mt-1 inline-block">Kapasitas asrama terdata</span>
          </div>
        </div>

        <div class="glass-panel rounded-3xl border border-emerald-900/60 overflow-hidden bg-[#041a14] shadow-2xl">
          <div class="p-4 border-b border-emerald-900/60 bg-[#031510] flex items-center justify-between">
            <h3 class="text-xs font-bold text-white flex items-center space-x-2">
              <i class="fas fa-hotel text-amber-400"></i>
              <span>Daftar Gedung & Kamar Asrama</span>
            </h3>
          </div>
          <div class="overflow-x-auto text-xs">
            <table class="w-full text-left border-collapse">
              <thead>
                <tr class="bg-[#031510] border-b border-emerald-900/70 text-slate-400 uppercase text-[10px] font-bold">
                  <th class="py-3 px-4">Nama Gedung / Kamar</th>
                  <th class="py-3 px-4">Kategori</th>
                  <th class="py-3 px-4">Pembina / Asatidz Kamar</th>
                  <th class="py-3 px-4 text-center">Kapasitas</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-emerald-950/60">
                <?php if (empty($asramaList)): ?>
                  <tr><td colspan="4" class="py-6 text-center text-slate-400 italic">Belum ada data asrama.</td></tr>
                <?php else: ?>
                  <?php foreach ($asramaList as $a): ?>
                    <tr class="hover:bg-emerald-900/20 transition">
                      <td class="py-3 px-4 font-bold text-white"><?php echo htmlspecialchars($a['nama_gedung'] ?? ($a['nama'] ?? '')); ?></td>
                      <td class="py-3 px-4 text-emerald-300"><?php echo htmlspecialchars($a['kategori'] ?? 'Putra'); ?></td>
                      <td class="py-3 px-4 text-slate-300"><?php echo htmlspecialchars($a['pembina'] ?? '-'); ?></td>
                      <td class="py-3 px-4 text-center font-bold text-amber-400"><?php echo htmlspecialchars($a['kapasitas'] ?? '20'); ?> Santri</td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      <!-- ========================================================================= -->
      <!-- VIEW: DATA ALUMNI                                                         -->
      <!-- ========================================================================= -->
      <?php elseif ($menu === 'alumni'): ?>
        <div class="mb-6">
          <h2 class="text-xl sm:text-2xl font-black text-white flex items-center space-x-2">
            <span class="w-10 h-10 rounded-xl bg-cyan-600/30 text-cyan-400 flex items-center justify-center">
              <i class="fas fa-user-graduate"></i>
            </span>
            <span>Data Alumni Pondok Pesantren</span>
          </h2>
          <p class="text-xs text-slate-400 mt-1">Daftar santri yang telah lulus & menyelesaikan pendidikan di PP Miftahul Arifin.</p>
        </div>

        <div class="glass-panel rounded-3xl border border-emerald-900/60 overflow-hidden bg-[#041a14] shadow-2xl">
          <div class="overflow-x-auto text-xs">
            <table class="w-full text-left border-collapse">
              <thead>
                <tr class="bg-[#031510] border-b border-emerald-900/70 text-slate-400 uppercase text-[10px] font-bold">
                  <th class="py-3 px-4">Nama Alumni</th>
                  <th class="py-3 px-4">NIS</th>
                  <th class="py-3 px-4">Tahun Kelulusan</th>
                  <th class="py-3 px-4">Aktivitas / Kiprah Sekarang</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-emerald-950/60">
                <?php if (empty($alumniList)): ?>
                  <tr><td colspan="4" class="py-6 text-center text-slate-400 italic">Belum ada data alumni tercatat.</td></tr>
                <?php else: ?>
                  <?php foreach ($alumniList as $al): ?>
                    <tr class="hover:bg-emerald-900/20 transition">
                      <td class="py-3 px-4 font-bold text-white"><?php echo htmlspecialchars($al['nama'] ?? ''); ?></td>
                      <td class="py-3 px-4 font-mono text-amber-400"><?php echo htmlspecialchars($al['nis'] ?? '-'); ?></td>
                      <td class="py-3 px-4 text-emerald-300 font-bold"><?php echo htmlspecialchars($al['tahun_lulus'] ?? date('Y')); ?></td>
                      <td class="py-3 px-4 text-slate-300"><?php echo htmlspecialchars($al['kegiatan'] ?? ($al['kampus_kerja'] ?? 'Kuliah / Mengabdi')); ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      <!-- ========================================================================= -->
      <!-- VIEW: DATA GURU & ASATIDZ                                                 -->
      <!-- ========================================================================= -->

<?php endif; ?>
    <!-- Modal Tambah Santri -->
        <?php if ($userRole !== 'yayasan'): ?>
          <div id="modal-add-santri" class="hidden fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4">
            <div class="glass-panel w-full max-w-xl rounded-3xl p-6 border border-emerald-600/40 bg-[#041d16] text-xs">
              <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60 mb-4">
                <h3 class="text-sm font-black text-white flex items-center space-x-2">
                  <i class="fas fa-user-plus text-amber-400"></i>
                  <span>Tambah Data Santri Baru</span>
                </h3>
                <button onclick="document.getElementById('modal-add-santri').classList.add('hidden');" class="text-slate-400 hover:text-white"><i class="fas fa-times"></i></button>
              </div>
              <form method="POST" action="index.php?menu=<?php echo htmlspecialchars($menu); ?><?php echo !empty($viewMode) && $viewMode !== 'all' ? '&view=' . $viewMode : ''; ?>" class="space-y-3">
                <input type="hidden" name="action" value="add_santri">
                <div class="grid grid-cols-2 gap-3">
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Nomor Induk Santri (NIS)</label>
                    <div class="flex space-x-1.5">
                      <input type="text" name="nis" id="add-santri-nis" required placeholder="MIFA-2024-..." class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono focus:outline-none focus:border-amber-400">
                      <button type="button" onclick="generateAutoNis()" class="px-2.5 py-2 rounded-xl bg-amber-500/20 hover:bg-amber-500/30 text-amber-300 font-bold border border-amber-400/40 shrink-0 text-[10px]" title="Buat NIS Otomatis">Auto</button>
                    </div>
                  </div>
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Nama Lengkap</label>
                    <input type="text" name="nama" required class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                  </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Tempat Lahir</label>
                    <input type="text" name="tempat_lahir" placeholder="Contoh: Probolinggo" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                  </div>
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Tanggal Lahir</label>
                    <input type="date" name="tanggal_lahir" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono">
                  </div>
                </div>
                <div class="grid grid-cols-3 gap-3">
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Jenis Kelamin</label>
                    <select name="gender" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                      <option value="Putra">Putra</option>
                      <option value="Putri">Putri</option>
                    </select>
                  </div>
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Jenjang Madin</label>
                    <select name="kelas_madin" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                      <option value="Ula A">Ula A</option>
                      <option value="Ula B">Ula B</option>
                      <option value="Wustho A">Wustho A</option>
                      <option value="Wustho B">Wustho B</option>
                      <option value="Ulya">Ulya</option>
                      <option value="-">Non-Madin</option>
                    </select>
                  </div>
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Sekolah Formal</label>
                    <select name="sekolah_formal" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                      <option value="SMP Kelas 7">SMP Kelas 7</option>
                      <option value="SMP Kelas 8">SMP Kelas 8</option>
                      <option value="SMP Kelas 9">SMP Kelas 9</option>
                      <option value="SMA Kelas 10">SMA Kelas 10</option>
                      <option value="SMA Kelas 11">SMA Kelas 11</option>
                      <option value="SMA Kelas 12">SMA Kelas 12</option>
                      <option value="Salaf (Non-Formal)">Salaf (Non-Formal)</option>
                    </select>
                  </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Status Mondok & Asrama</label>
                    <input type="text" name="asrama" placeholder="Gedung Abu Bakar / Tidak Mondok" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                  </div>
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Nama Orang Tua / Wali</label>
                    <input type="text" name="wali" required class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                  </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">No. WhatsApp Orang Tua (Wajib)</label>
                    <input type="text" name="no_wa_ortu" required placeholder="08xxxxxxxxxx" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono">
                  </div>
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Alamat Asal</label>
                    <input type="text" name="alamat" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                  </div>
                </div>
                <div class="pt-3 flex justify-end space-x-2">
                  <button type="button" onclick="document.getElementById('modal-add-santri').classList.add('hidden');" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 hover:text-white">Batal</button>
                  <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold shadow">Simpan Data Santri</button>
                </div>
              </form>
            </div>
          </div>

          <!-- MODAL EDIT DATA SANTRI -->
          <div id="modal-edit-santri" class="hidden fixed inset-0 z-50 bg-black/80 flex items-center justify-center p-4">
            <div class="glass-panel w-full max-w-xl rounded-3xl p-6 border border-emerald-500/50 bg-[#041d16] text-xs shadow-2xl">
              <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60 mb-4">
                <h3 class="text-sm font-black text-white flex items-center space-x-2">
                  <i class="fas fa-user-edit text-amber-400"></i>
                  <span>Edit Data Santri</span>
                </h3>
                <button type="button" onclick="document.getElementById('modal-edit-santri').classList.add('hidden');" class="text-slate-400 hover:text-white"><i class="fas fa-times"></i></button>
              </div>
              <form method="POST" action="index.php?menu=<?php echo htmlspecialchars($menu); ?><?php echo !empty($viewMode) && $viewMode !== 'all' ? '&view=' . $viewMode : ''; ?>" class="space-y-3">
                <input type="hidden" name="action" value="edit_santri">
                <input type="hidden" name="id" id="edit-santri-id">
                
                <div class="grid grid-cols-2 gap-3">
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Nomor Induk Santri (NIS)</label>
                    <input type="text" name="nis" id="edit-santri-nis" required class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono focus:outline-none focus:border-amber-400">
                  </div>
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Nama Lengkap</label>
                    <input type="text" name="nama" id="edit-santri-nama" required class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-bold focus:outline-none focus:border-amber-400">
                  </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Tempat Lahir</label>
                    <input type="text" name="tempat_lahir" id="edit-santri-tempat-lahir" placeholder="Contoh: Probolinggo" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-amber-400">
                  </div>
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Tanggal Lahir</label>
                    <input type="date" name="tanggal_lahir" id="edit-santri-tanggal-lahir" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono focus:outline-none focus:border-amber-400">
                  </div>
                </div>
                <div class="grid grid-cols-3 gap-3">
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Jenis Kelamin</label>
                    <select name="gender" id="edit-santri-gender" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-amber-400">
                      <option value="Putra">Putra</option>
                      <option value="Putri">Putri</option>
                    </select>
                  </div>
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Jenjang Madin</label>
                    <select name="kelas_madin" id="edit-santri-madin" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-amber-400">
                      <option value="Ula A">Ula A</option>
                      <option value="Ula B">Ula B</option>
                      <option value="Wustho A">Wustho A</option>
                      <option value="Wustho B">Wustho B</option>
                      <option value="Ulya">Ulya</option>
                      <option value="-">Non-Madin</option>
                    </select>
                  </div>
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Sekolah Formal</label>
                    <select name="sekolah_formal" id="edit-santri-formal" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-amber-400">
                      <option value="SMP Kelas 7">SMP Kelas 7</option>
                      <option value="SMP Kelas 8">SMP Kelas 8</option>
                      <option value="SMP Kelas 9">SMP Kelas 9</option>
                      <option value="SMA Kelas 10">SMA Kelas 10</option>
                      <option value="SMA Kelas 11">SMA Kelas 11</option>
                      <option value="SMA Kelas 12">SMA Kelas 12</option>
                      <option value="Salaf (Non-Formal)">Salaf (Non-Formal)</option>
                    </select>
                  </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Status Mondok & Asrama / Kamar</label>
                    <input type="text" name="asrama" id="edit-santri-asrama" placeholder="Gedung Abu Bakar / Tidak Mondok" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-amber-400">
                  </div>
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Status Santri</label>
                    <select name="status" id="edit-santri-status" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-amber-400">
                      <option value="Aktif">Aktif</option>
                      <option value="Alumni">Lulus / Alumni</option>
                      <option value="Mutasi">Mutasi / Pindah</option>
                      <option value="Berhenti">Berhenti</option>
                    </select>
                  </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Nama Orang Tua / Wali</label>
                    <input type="text" name="wali" id="edit-santri-wali" required class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-amber-400">
                  </div>
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">No. WhatsApp Orang Tua (Wajib Notif)</label>
                    <input type="text" name="no_wa_ortu" id="edit-santri-wa" required placeholder="08xxxxxxxxxx" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono focus:outline-none focus:border-amber-400">
                  </div>
                </div>

                <div>
                  <label class="block font-bold text-slate-300 mb-1">Alamat Asal</label>
                  <input type="text" name="alamat" id="edit-santri-alamat" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-amber-400">
                </div>

                <div class="pt-3 flex justify-end space-x-2 border-t border-emerald-900/60">
                  <button type="button" onclick="document.getElementById('modal-edit-santri').classList.add('hidden');" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 hover:text-white font-bold">Batal</button>
                  <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold shadow flex items-center space-x-1.5">
                    <i class="fas fa-save"></i>
                    <span>Simpan Perubahan</span>
                  </button>
                </div>
              </form>
            </div>
          </div>

          <!-- Modal Naik Kelas Santri (Pilih Kelas Tujuan SMP/SMA & Madin) -->
          <div id="modal-naik-kelas" class="hidden fixed inset-0 z-50 bg-black/75 flex items-center justify-center p-4">
            <div class="glass-panel w-full max-w-md rounded-3xl p-6 border border-teal-500/40 bg-[#041d16] text-xs shadow-2xl">
              <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60 mb-4">
                <h3 class="text-sm font-black text-white flex items-center space-x-2">
                  <i class="fas fa-level-up-alt text-teal-400"></i>
                  <span>Naikkan Kelas Santri / Siswa</span>
                </h3>
                <button type="button" onclick="document.getElementById('modal-naik-kelas').classList.add('hidden');" class="text-slate-400 hover:text-white">
                  <i class="fas fa-times"></i>
                </button>
              </div>
              <form method="POST" action="index.php?menu=<?php echo htmlspecialchars($menu); ?><?php echo !empty($viewMode) && $viewMode !== 'all' ? '&view=' . $viewMode : ''; ?>" class="space-y-4">
                <input type="hidden" name="action" value="naik_kelas_single">
                <input type="hidden" name="id" id="naik-kelas-id">

                <div class="p-3.5 rounded-2xl bg-[#02100c] border border-emerald-900/70 space-y-1">
                  <div class="text-[10px] text-slate-400 uppercase font-bold tracking-wider">Santri / Siswa Terpilih</div>
                  <div class="text-sm font-black text-white" id="naik-kelas-nama">-</div>
                  <div class="text-[11px] text-amber-400 font-mono" id="naik-kelas-info">-</div>
                </div>

                <div>
                  <label class="block font-bold text-slate-300 mb-1.5">Naik ke Kelas Formal (SMP / SMA)</label>
                  <select name="target_formal" id="naik-kelas-formal" class="w-full bg-[#031510] border border-emerald-800/80 rounded-xl px-3 py-2.5 text-white font-bold focus:outline-none focus:border-teal-400">
                    <option value="__KEEP__">-- Tetap (Tidak Diubah) --</option>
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
                    <optgroup label="Kelulusan">
                      <option value="Lulus">Lulus (Pindah ke Data Alumni)</option>
                    </optgroup>
                  </select>
                </div>

                <div>
                  <label class="block font-bold text-slate-300 mb-1.5">Naik ke Kelas Madin (Opsional)</label>
                  <select name="target_madin" id="naik-kelas-madin" class="w-full bg-[#031510] border border-emerald-800/80 rounded-xl px-3 py-2.5 text-white font-bold focus:outline-none focus:border-teal-400">
                    <option value="__KEEP__">-- Tetap (Tidak Diubah) --</option>
                    <option value="Ula A">Ula A</option>
                    <option value="Ula B">Ula B</option>
                    <option value="Wustho A">Wustho A</option>
                    <option value="Wustho B">Wustho B</option>
                    <option value="Ulya">Ulya</option>
                    <option value="-">- (Tidak Mengikuti Madin)</option>
                    <option value="Khatam">Khatam (Pindah ke Data Alumni)</option>
                  </select>
                </div>

                <div class="flex items-center justify-end space-x-2 pt-3 border-t border-emerald-900/60">
                  <button type="button" onclick="document.getElementById('modal-naik-kelas').classList.add('hidden');" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold transition">
                    Batal
                  </button>
                  <button type="submit" class="px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-500 text-white font-black shadow-lg flex items-center space-x-1.5 transition">
                    <i class="fas fa-check"></i>
                    <span>Simpan Kenaikan Kelas</span>
                  </button>
                </div>
              </form>
            </div>
          </div>

          <!-- Modal Import Data Santri dari Excel (.xlsx / .xls / .csv) -->
          <div id="modal-import-excel" class="hidden fixed inset-0 z-50 bg-black/80 flex items-center justify-center p-4">
            <div class="glass-panel w-full max-w-lg rounded-3xl p-6 border border-amber-400/40 bg-[#041d16] text-xs shadow-2xl">
              <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60 mb-4">
                <h3 class="text-sm font-black text-white flex items-center space-x-2">
                  <i class="fas fa-file-excel text-amber-400"></i>
                  <span>Import Data Siswa / Santri dari Excel</span>
                </h3>
                <button type="button" onclick="document.getElementById('modal-import-excel').classList.add('hidden');" class="text-slate-400 hover:text-white">
                  <i class="fas fa-times"></i>
                </button>
              </div>

              <div class="space-y-4">
                <!-- Langkah 1: Download Template -->
                <div class="p-3.5 rounded-2xl bg-[#031510] border border-emerald-800/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                  <div>
                    <div class="font-bold text-white">1. Unduh Format Excel Resmi</div>
                    <p class="text-[11px] text-slate-400 mt-0.5">Isi data siswa di Excel sesuai kolom template agar otomatis terbaca rapi.</p>
                  </div>
                  <button type="button" onclick="downloadTemplateExcelSantri()" class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-xs inline-flex items-center space-x-1.5 shrink-0 transition shadow">
                    <i class="fas fa-download"></i>
                    <span>Download Template</span>
                  </button>
                </div>

                <!-- Langkah 2: Pilih File Excel -->
                <form method="POST" action="index.php?menu=<?php echo htmlspecialchars($menu); ?><?php echo !empty($viewMode) && $viewMode !== 'all' ? '&view=' . $viewMode : ''; ?>" id="form-import-santri" class="space-y-4">
                  <input type="hidden" name="action" value="import_santri_batch">
                  <input type="hidden" name="rows_json" id="import-rows-json">

                  <div>
                    <label class="block font-bold text-slate-300 mb-1.5">2. Pilih File Excel (`.xlsx`, `.xls`, atau `.csv`)</label>
                    <input type="file" id="import-excel-file" accept=".xlsx,.xls,.csv" onchange="handleExcelFileSelect(this)" class="w-full bg-[#031510] border border-emerald-800/80 rounded-xl px-3 py-2.5 text-slate-200 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:bg-amber-400 file:text-slate-950 file:font-bold cursor-pointer">
                  </div>

                  <div>
                    <label class="block font-bold text-slate-300 mb-1.5">Jika Ada NIS yang Sama di Database:</label>
                    <select name="duplicate_mode" class="w-full bg-[#031510] border border-emerald-800/80 rounded-xl px-3 py-2 text-white font-bold">
                      <option value="skip">Lewati (Jangan Timpa Data Lama)</option>
                      <option value="update">Perbarui Data Lama dengan Data Excel</option>
                    </select>
                  </div>

                  <div id="import-preview-status" class="hidden p-3 rounded-xl bg-emerald-950/70 border border-emerald-600/50 text-emerald-200 text-[11px] font-bold"></div>

                  <div class="flex items-center justify-end space-x-2 pt-3 border-t border-emerald-900/60">
                    <button type="button" onclick="document.getElementById('modal-import-excel').classList.add('hidden');" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold transition">
                      Batal
                    </button>
                    <button type="submit" id="btn-submit-import" disabled class="px-5 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 disabled:opacity-40 disabled:cursor-not-allowed text-slate-950 font-black shadow-lg flex items-center space-x-1.5 transition">
                      <i class="fas fa-upload"></i>
                      <span>Proses Import Data</span>
                    </button>
                  </div>
                </form>
              </div>
            </div>
          </div>
        <?php endif; ?>


<script src="https://cdn.sheetjs.com/xlsx-0.20.1/package/dist/xlsx.full.min.js"></script>
<script>
  function downloadTemplateExcelSantri() {
    if (typeof XLSX === 'undefined') {
      alert('Library Excel sedang dimuat, pastikan koneksi internet aktif atau gunakan format CSV.');
      return;
    }
    const sampleData = [
      {
        'NIS': '2026101',
        'Nama Lengkap': 'Ahmad Zaki',
        'Tempat Lahir': 'Probolinggo',
        'Tanggal Lahir (YYYY-MM-DD)': '2011-05-14',
        'Jenis Kelamin (Putra/Putri)': 'Putra',
        'Jenjang Madin': '-',
        'Sekolah Formal': 'SMP Kelas 7',
        'Status Mondok & Asrama': 'Tidak Mondok',
        'Nama Wali': 'Bapak Slamet',
        'No WA Ortu': '081234567890',
        'Alamat': 'Desa Patokan Kec. Bantaran'
      },
      {
        'NIS': '2026102',
        'Nama Lengkap': 'Siti Aisyah',
        'Tempat Lahir': 'Probolinggo',
        'Tanggal Lahir (YYYY-MM-DD)': '2009-08-22',
        'Jenis Kelamin (Putra/Putri)': 'Putri',
        'Jenjang Madin': '-',
        'Sekolah Formal': 'SMA Kelas 10',
        'Status Mondok & Asrama': 'Tidak Mondok',
        'Nama Wali': 'Ibu Aminah',
        'No WA Ortu': '085212345678',
        'Alamat': 'Desa Besuk Kec. Bantaran'
      }
    ];
    const ws = XLSX.utils.json_to_sheet(sampleData);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Template_Siswa');
    XLSX.writeFile(wb, 'Template_Import_Siswa_MIFA.xlsx');
  }

  function formatExcelDateToYmd(val) {
    if (!val) return '';
    if (typeof val === 'number') {
      const utcDays = Math.floor(val - 25569);
      const d = new Date(utcDays * 86400 * 1000);
      if (!isNaN(d.getTime())) {
        return d.toISOString().slice(0, 10);
      }
    }
    const str = String(val).trim();
    if (/^\d{4}-\d{2}-\d{2}$/.test(str)) return str;
    const m = str.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/);
    if (m) {
      return m[3] + '-' + m[2].padStart(2, '0') + '-' + m[1].padStart(2, '0');
    }
    return str;
  }

  function handleExcelFileSelect(input) {
    const file = input.files && input.files[0];
    const statusBox = document.getElementById('import-preview-status');
    const submitBtn = document.getElementById('btn-submit-import');
    const hiddenInput = document.getElementById('import-rows-json');
    if (!file) return;

    if (typeof XLSX === 'undefined') {
      alert('Library pembaca Excel belum termuat. Periksa koneksi internet Anda.');
      return;
    }

    const reader = new FileReader();
    reader.onload = function(e) {
      try {
        const data = new Uint8Array(e.target.result);
        const workbook = XLSX.read(data, { type: 'array' });
        const firstSheet = workbook.Sheets[workbook.SheetNames[0]];
        const jsonRows = XLSX.utils.sheet_to_json(firstSheet, { defval: '' });

        const mapped = [];
        jsonRows.forEach(row => {
          const getVal = (keys, excludeKeys = []) => {
            for (const k of keys) {
              for (const rk of Object.keys(row)) {
                const rkLower = rk.trim().toLowerCase();
                if (excludeKeys.some(ex => rkLower.includes(ex.toLowerCase()))) continue;
                if (rkLower.includes(k.toLowerCase())) {
                  if (String(row[rk]).trim() !== '') return String(row[rk]).trim();
                }
              }
            }
            return '';
          };
          const nama = getVal(['nama lengkap', 'nama siswa', 'nama santri', 'nama']);
          if (!nama) return;
          const nis = getVal(['nis/nisn', 'nisn', 'nis']);
          const tempatLahir = getVal(['tempat lahir', 'tempat']);
          const tglRaw = (() => {
            for (const rk of Object.keys(row)) {
              if (rk.toLowerCase().includes('tanggal lahir') || rk.toLowerCase().includes('tgl lahir')) {
                return row[rk];
              }
            }
            return '';
          })();
          const genderRaw = getVal(['jenis kelamin', 'gender', 'kelamin', 'l/p']);
          const madin = getVal(['jenjang madin', 'kelas madin', 'madin']) || '-';
          const formal = getVal(['sekolah formal', 'kelas formal', 'kelas', 'formal']) || 'SMP Kelas 7';
          const asrama = getVal(['asrama', 'status mondok', 'mondok']) || 'Tidak Mondok';
          const wali = getVal(['nama wali', 'orang tua', 'wali']);
          const wa = getVal(['no wa', 'no. wa', 'whatsapp', 'no hp', 'telepon', 'telp', 'wa', 'hp'], ['wali', 'nama']);
          const alamat = getVal(['alamat']);

          const parseGender = (g) => (g.toLowerCase().includes('p') && !g.toLowerCase().includes('putra') && g.toLowerCase() !== 'l') || g.toLowerCase().includes('putri') ? 'Putri' : 'Putra';
          const splitLines = (v) => String(v === undefined || v === null ? '' : v).split(/\r?\n/).map(s => s.trim());

          const namaLines = splitLines(nama);
          if (namaLines.length > 1) {
            const nisLines = splitLines(nis);
            const tempatLines = splitLines(tempatLahir);
            const tglLines = (typeof tglRaw === 'string' && tglRaw.includes('\n')) ? splitLines(tglRaw) : null;
            const genderLines = splitLines(genderRaw);
            const madinLines = splitLines(madin);
            const formalLines = splitLines(formal);
            const asramaLines = splitLines(asrama);
            const waliLines = splitLines(wali);
            const waLines = splitLines(wa);
            const alamatLines = splitLines(alamat);

            const pick = (arr, idx) => (arr.length > 1 ? (arr[idx] !== undefined ? arr[idx] : '') : (arr[0] || ''));

            namaLines.forEach((nItem, idx) => {
              if (!nItem) return;
              mapped.push({
                nis: pick(nisLines, idx),
                nama: nItem,
                tempat_lahir: pick(tempatLines, idx),
                tanggal_lahir: tglLines ? formatExcelDateToYmd(tglLines[idx] || '') : formatExcelDateToYmd(tglRaw),
                gender: parseGender(pick(genderLines, idx)),
                kelas_madin: pick(madinLines, idx) || '-',
                sekolah_formal: pick(formalLines, idx) || 'SMP Kelas 7',
                asrama: pick(asramaLines, idx) || 'Tidak Mondok',
                wali: pick(waliLines, idx),
                no_wa_ortu: pick(waLines, idx),
                alamat: pick(alamatLines, idx)
              });
            });
          } else {
            mapped.push({
              nis: nis,
              nama: nama,
              tempat_lahir: tempatLahir,
              tanggal_lahir: formatExcelDateToYmd(tglRaw),
              gender: parseGender(genderRaw),
              kelas_madin: madin,
              sekolah_formal: formal,
              asrama: asrama,
              wali: wali,
              no_wa_ortu: wa,
              alamat: alamat
            });
          }
        });

        if (mapped.length === 0) {
          statusBox.className = 'p-3 rounded-xl bg-rose-950/70 border border-rose-600/50 text-rose-200 text-[11px] font-bold';
          statusBox.innerText = 'Tidak ada baris data siswa yang terbaca. Pastikan kolom "Nama Lengkap" terisi.';
          statusBox.classList.remove('hidden');
          submitBtn.disabled = true;
          return;
        }

        hiddenInput.value = JSON.stringify(mapped);
        statusBox.className = 'p-3 rounded-xl bg-emerald-950/70 border border-emerald-600/50 text-emerald-200 text-[11px] font-bold';
        statusBox.innerText = 'Siap diimpor: Ditemukan ' + mapped.length + ' data siswa dari file "' + file.name + '".';
        statusBox.classList.remove('hidden');
        submitBtn.disabled = false;
      } catch (err) {
        alert('Gagal membaca file Excel: ' + err.message);
      }
    };
    reader.readAsArrayBuffer(file);
  }

  function openNaikKelasModal(s) {
    if (!s) return;
    document.getElementById('naik-kelas-id').value = s.id || '';
    document.getElementById('naik-kelas-nama').innerText = s.nama || 'Santri';
    const currFormal = s.sekolah_formal || '-';
    const currMadin = s.kelas_madin || '-';
    document.getElementById('naik-kelas-info').innerText = 'Kelas Saat Ini: ' + currFormal + (currMadin && currMadin !== '-' ? ' • Madin: ' + currMadin : '');

    // Otomatis sarankan kelas berikutnya sebagai pilihan awal
    const nextFormalMap = {
      'SMP Kelas 7': 'SMP Kelas 8',
      'SMP Kelas 8': 'SMP Kelas 9',
      'SMP Kelas 9': 'SMA Kelas 10',
      'SMA Kelas 10': 'SMA Kelas 11',
      'SMA Kelas 11': 'SMA Kelas 12',
      'SMA Kelas 12': 'Lulus'
    };
    const nextMadinMap = {
      'Ula A': 'Ula B',
      'Ula B': 'Wustho A',
      'Wustho A': 'Wustho B',
      'Wustho B': 'Ulya',
      'Ulya': 'Khatam'
    };

    const formalSel = document.getElementById('naik-kelas-formal');
    const madinSel = document.getElementById('naik-kelas-madin');
    if (formalSel) formalSel.value = nextFormalMap[currFormal] || '__KEEP__';
    if (madinSel) madinSel.value = nextMadinMap[currMadin] || '__KEEP__';

    document.getElementById('modal-naik-kelas').classList.remove('hidden');
  }

  function openAddSantriModal() {
    const nisInput = document.getElementById('add-santri-nis');
    if (nisInput && !nisInput.value) {
      generateAutoNis();
    }
    document.getElementById('modal-add-santri').classList.remove('hidden');
  }

  function generateAutoNis() {
    const nisInput = document.getElementById('add-santri-nis');
    if (!nisInput) return;
    const currentYear = new Date().getFullYear();
    const randNum = Math.floor(100 + Math.random() * 900);
    nisInput.value = `MIFA-${currentYear}-${randNum}`;
  }

  function openEditSantriModal(s) {
    if (!s) return;
    document.getElementById('edit-santri-id').value = s.id || '';
    document.getElementById('edit-santri-nis').value = s.nis || '';
    document.getElementById('edit-santri-nama').value = s.nama || '';
    document.getElementById('edit-santri-tempat-lahir').value = s.tempat_lahir || '';
    document.getElementById('edit-santri-tanggal-lahir').value = s.tanggal_lahir || '';
    document.getElementById('edit-santri-gender').value = s.gender || 'Putra';
    document.getElementById('edit-santri-madin').value = s.kelas_madin || 'Ula A';
    document.getElementById('edit-santri-formal').value = s.sekolah_formal || 'SMP Kelas 7';
    document.getElementById('edit-santri-asrama').value = s.asrama || '';
    document.getElementById('edit-santri-wali').value = s.wali || '';
    document.getElementById('edit-santri-wa').value = s.no_wa_ortu || '';
    document.getElementById('edit-santri-alamat').value = s.alamat || '';
    document.getElementById('edit-santri-status').value = s.status || 'Aktif';

    document.getElementById('modal-edit-santri').classList.remove('hidden');
  }

  function openEditAsramaModal(a) {
    if (!a) return;
    const mId = document.getElementById('edit-asrama-id');
    const mNama = document.getElementById('edit-asrama-nama');
    const mKap = document.getElementById('edit-asrama-kapasitas');
    const mKet = document.getElementById('edit-asrama-keterangan');
    const modal = document.getElementById('modal-edit-asrama');
    if (mId && mNama && modal) {
      mId.value = a.id || '';
      mNama.value = a.nama_gedung || '';
      if (mKap) mKap.value = a.kapasitas || 0;
      if (mKet) mKet.value = a.keterangan || '';
      modal.classList.remove('hidden');
    }
  }
</script>
