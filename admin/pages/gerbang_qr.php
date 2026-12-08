<?php
// ==============================================================================
// MODUL KEDISIPLINAN, JADWAL PIKET, SCANNER QR GERBANG & LOG ALPA
// ==============================================================================
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($userRole === 'yayasan') {
        $error_msg = 'Akses Ditolak: Akun Pimpinan & Yayasan bersifat Read-Only.';
    } elseif ($userRole === 'guru' && !in_array($action, ['scan_qr_gerbang', 'kirim_wa_alpa', 'broadcast_wa_kategori', 'update_status_tidak_masuk'])) {
        $error_msg = 'Akses Ditolak: Dewan Guru hanya diizinkan mengoperasikan scanner gerbang saat bertugas piket.';
    } else {
        if ($action === 'scan_qr_gerbang') {
            $nis = trim($_POST['nis'] ?? '');
            $sendWa = isset($_POST['send_wa']) ? (bool)$_POST['send_wa'] : true;
            $res = process_gate_qr_scan($nis, $userName, $sendWa);
            if ($res['success']) {
                $success_msg = $res['message'];
            } else {
                $error_msg = $res['message'];
            }
            $absenGerbangList = get_all_absen_gerbang();
        } elseif ($action === 'kirim_wa_alpa') {
            $res = blast_wa_alpa_otomatis($userName);
            if ($res['success']) {
                $success_msg = "Pengecekan Alpa selesai: " . $res['alpa_count'] . " santri alpa, " . $res['sent_count'] . " pesan WhatsApp terkirim ke wali santri.";
            } else {
                $error_msg = $res['message'];
            }
            $absenGerbangList = get_all_absen_gerbang();
        } elseif ($action === 'save_jadwal_piket') {
            $res = save_all_jadwal_piket($_POST['jadwal'] ?? []);
            if ($res) {
                $success_msg = "Jadwal Guru Piket harian berhasil diperbarui dan disinkronkan ke seluruh sistem!";
            } else {
                $error_msg = "Gagal menyimpan jadwal guru piket.";
            }
            $jadwalPiketList = get_all_jadwal_piket();
            $piketHariIni = get_jadwal_piket_hari_ini();
            $isPiketToday = is_guru_piket_hari_ini($userName, $userUsername);
        } elseif ($action === 'add_jadwal_piket') {
            $res = add_jadwal_piket_item($_POST);
            if (!empty($res['success'])) {
                $success_msg = $res['message'];
            } else {
                $error_msg = $res['message'] ?? 'Gagal menambahkan jadwal piket.';
            }
            $jadwalPiketList = get_all_jadwal_piket();
            $piketHariIni = get_jadwal_piket_hari_ini();
            $isPiketToday = is_guru_piket_hari_ini($userName, $userUsername);
        } elseif ($action === 'delete_jadwal_piket') {
            $hari = $_POST['hari'] ?? '';
            $res = delete_jadwal_piket_by_hari($hari);
            if (!empty($res['success'])) {
                $success_msg = $res['message'];
            } else {
                $error_msg = $res['message'] ?? 'Gagal menghapus jadwal piket.';
            }
            $jadwalPiketList = get_all_jadwal_piket();
            $piketHariIni = get_jadwal_piket_hari_ini();
            $isPiketToday = is_guru_piket_hari_ini($userName, $userUsername);
        } elseif ($action === 'delete_absen_gerbang') {
            if ($userRole !== 'admin') {
                $error_msg = 'Akses Ditolak: Fitur hapus riwayat scan hanya dapat dilakukan oleh Administrator Utama.';
            } else {
                $delId = trim($_POST['id'] ?? '');
                $delRes = delete_absen_gerbang_by_id($delId);
                if ($delRes) {
                    $success_msg = 'Data riwayat presensi santri berhasil dihapus dari sistem.';
                } else {
                    $error_msg = 'Gagal menghapus data presensi santri (ID tidak ditemukan).';
                }
            }
            $absenGerbangList = get_all_absen_gerbang();
        } elseif ($action === 'edit_absen_gerbang') {
            if ($userRole !== 'admin') {
                $error_msg = 'Akses Ditolak: Fitur edit presensi hanya dapat dilakukan oleh Administrator Utama.';
            } else {
                $editId = trim($_POST['id'] ?? '');
                $upData = [
                    'jam_datang' => trim($_POST['jam_datang'] ?? ''),
                    'status_masuk' => trim($_POST['status_masuk'] ?? 'Tepat Waktu'),
                    'jam_pulang' => !empty($_POST['jam_pulang']) ? trim($_POST['jam_pulang']) : null,
                    'status_pulang' => !empty($_POST['status_pulang']) ? trim($_POST['status_pulang']) : null
                ];
                $editRes = update_absen_gerbang_by_id($editId, $upData);
                if ($editRes) {
                    $success_msg = 'Data presensi santri berhasil diperbarui!';
                } else {
                    $error_msg = 'Gagal memperbarui data presensi santri.';
                }
            }
            $absenGerbangList = get_all_absen_gerbang();
        } elseif ($action === 'update_aturan_jam') {
            if ($userRole !== 'admin') {
                $error_msg = 'Akses Ditolak: Hanya Administrator yang berhak mengatur batas jam presensi.';
            } else {
                $cfgUpdate = [
                    'jam_masuk_batas' => trim($_POST['jam_masuk_batas'] ?? '07:15'),
                    'jam_pulang_batas' => trim($_POST['jam_pulang_batas'] ?? '16:30'),
                    'jeda_pulang_menit' => max(1, (int)($_POST['jeda_pulang_menit'] ?? 45)),
                    'jam_masuk' => trim($_POST['jam_masuk_batas'] ?? '07:15'),
                    'jam_pulang' => trim($_POST['jam_pulang_batas'] ?? '16:30'),
                ];
                save_wa_config($cfgUpdate);
                $success_msg = 'Aturan batas jam presensi gerbang berhasil diperbarui!';
                $waConfig = get_wa_config();
            }
        }
    }
}
?>
<?php if ($menu === 'jadwal_piket'): ?>
        <?php
          if (!isset($jadwalPiketList) || !is_array($jadwalPiketList)) {
              $jadwalPiketList = get_all_jadwal_piket();
          }
          if (!isset($piketHariIni) || !is_array($piketHariIni)) {
              $piketHariIni = get_jadwal_piket_hari_ini();
          }
        ?>
        <!-- ========================================================================= -->
        <!-- VIEW: MANAJEMEN JADWAL GURU PIKET HARIAN (ADMIN)                           -->
        <!-- ========================================================================= -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
          <div>
            <h2 class="text-xl sm:text-2xl font-black text-white flex items-center space-x-2">
              <span class="w-10 h-10 rounded-xl bg-teal-600/30 text-teal-400 flex items-center justify-center shrink-0">
                <i class="fas fa-calendar-check"></i>
              </span>
              <span>Jadwal Guru Piket Harian</span>
            </h2>
            <p class="text-xs text-slate-400 mt-1">Atur penugasan petugas piket gerbang harian (Senin s/d Ahad). Maksimal tepat 2 guru per hari.</p>
          </div>
          <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button type="button" onclick="document.getElementById('modal-add-jadwal-piket').classList.remove('hidden');" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-lg inline-flex items-center space-x-2 transition whitespace-nowrap">
              <i class="fas fa-plus-circle text-sm"></i>
              <span>Tambah Jadwal Piket</span>
            </button>
            <a href="?menu=scanner_piket" class="px-4 py-2.5 rounded-xl bg-[#041d16] hover:bg-emerald-900/50 border border-emerald-800 text-emerald-300 font-bold text-xs inline-flex items-center space-x-2 transition whitespace-nowrap">
              <i class="fas fa-qrcode text-amber-400 text-sm"></i>
              <span>Buka Scanner Gerbang</span>
            </a>
          </div>
        </div>

        <!-- Banner Ringkasan Hari Ini -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
          <div class="glass-panel p-5 rounded-2xl border border-teal-500/40 bg-gradient-to-br from-[#062920] to-[#041a14] shadow-xl relative overflow-hidden flex flex-col justify-between">
            <div>
              <div class="flex items-center justify-between gap-2 mb-3">
                <span class="text-[10px] font-black uppercase tracking-wider text-teal-400">Petugas Hari Ini (<?php echo htmlspecialchars($piketHariIni['hari']); ?>)</span>
                <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 animate-pulse whitespace-nowrap">AKTIF</span>
              </div>
              <div class="space-y-2.5">
                <div class="flex items-start space-x-2.5">
                  <span class="w-7 h-7 rounded-lg bg-amber-400/20 text-amber-400 flex items-center justify-center shrink-0 text-xs mt-0.5">
                    <i class="fas fa-user-check"></i>
                  </span>
                  <div class="min-w-0">
                    <div class="font-black text-white text-sm leading-snug"><?php echo htmlspecialchars($piketHariIni['petugas1'] ?: 'Belum ditentukan'); ?></div>
                    <span class="text-[10px] text-emerald-400 font-semibold block">Petugas Utama</span>
                  </div>
                </div>
                <?php if (!empty($piketHariIni['petugas2'])): ?>
                  <div class="flex items-start space-x-2.5 pt-2 border-t border-emerald-900/40">
                    <span class="w-7 h-7 rounded-lg bg-cyan-400/20 text-cyan-400 flex items-center justify-center shrink-0 text-xs mt-0.5">
                      <i class="fas fa-user-friends"></i>
                    </span>
                    <div class="min-w-0">
                      <div class="font-bold text-slate-200 text-xs leading-snug"><?php echo htmlspecialchars($piketHariIni['petugas2']); ?></div>
                      <span class="text-[10px] text-cyan-400 font-semibold block">Petugas Pendamping</span>
                    </div>
                  </div>
                <?php endif; ?>
              </div>
            </div>
            <div class="text-[11px] text-teal-300/80 mt-3 pt-2.5 border-t border-emerald-900/50 italic font-mono flex items-center space-x-1.5">
              <i class="fas fa-clock text-[10px] text-teal-400"></i>
              <span><?php echo htmlspecialchars($piketHariIni['keterangan'] ?: 'Piket Pagi - Siang'); ?></span>
            </div>
          </div>

          <div class="glass-panel p-5 rounded-2xl border border-emerald-800/40 bg-[#041a14] shadow-xl flex flex-col justify-between">
            <div>
              <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 block mb-2.5">Ketentuan Slot Piket</span>
              <div class="text-xs text-slate-300 space-y-2 leading-relaxed">
                <div class="flex items-start space-x-2">
                  <i class="fas fa-check-circle text-emerald-400 text-xs mt-0.5 shrink-0"></i>
                  <span><strong>Tepat 2 slot:</strong> Petugas 1 (Wajib) & Petugas 2 (Opsional).</span>
                </div>
                <div class="flex items-start space-x-2">
                  <i class="fas fa-check-circle text-emerald-400 text-xs mt-0.5 shrink-0"></i>
                  <span>Petugas 1 dan Petugas 2 tidak boleh orang yang sama.</span>
                </div>
                <div class="flex items-start space-x-2">
                  <i class="fas fa-check-circle text-emerald-400 text-xs mt-0.5 shrink-0"></i>
                  <span>Guru terjadwal otomatis berhak memindai QR gerbang.</span>
                </div>
              </div>
            </div>
          </div>

          <div class="glass-panel p-5 rounded-2xl border border-emerald-800/40 bg-[#041a14] shadow-xl flex flex-col justify-between">
            <div>
              <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 block mb-1.5">Status Penugasan Guru</span>
              <div class="text-2xl font-black text-amber-400"><?php echo count($jadwalPiketList); ?> Hari Terjadwal</div>
              <div class="text-xs text-slate-300 mt-2 flex items-center space-x-2">
                <i class="fas fa-chalkboard-teacher text-teal-400 text-xs"></i>
                <span>Master guru tersedia: <strong class="text-white"><?php echo count($guruList); ?></strong> Asatidz</span>
              </div>
            </div>
            <div class="mt-3 pt-2.5 border-t border-emerald-900/50 flex items-center space-x-1.5 text-[11px] text-emerald-400 font-bold">
              <i class="fas fa-sync-alt text-[10px]"></i>
              <span>Sinkronisasi otomatis ke portal dewan guru</span>
            </div>
          </div>
        </div>

        <!-- Tabel Jadwal Mingguan -->
        <div class="glass-panel rounded-3xl border border-emerald-800/40 overflow-hidden bg-[#041a14] shadow-2xl">
          <div class="p-4 bg-[#031510] border-b border-emerald-900/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h3 class="font-bold text-white text-xs uppercase tracking-wider flex items-center space-x-2">
              <i class="fas fa-calendar-week text-teal-400"></i>
              <span>Daftar Jadwal Harian (Senin - Ahad)</span>
            </h3>
            <div class="flex items-center space-x-2">
              <span class="text-[11px] text-slate-400 hidden sm:inline">Kelola tugas piket:</span>
              <button onclick="document.getElementById('modal-add-jadwal-piket').classList.remove('hidden');" class="px-3 py-1.5 rounded-xl bg-emerald-600/30 hover:bg-emerald-600 text-emerald-300 hover:text-white border border-emerald-500/40 text-xs font-bold transition flex items-center space-x-1.5">
                <i class="fas fa-plus"></i>
                <span>Tambah Hari / Slot</span>
              </button>
            </div>
          </div>

          <div class="overflow-x-auto text-xs">
            <table class="w-full text-left border-collapse">
              <thead>
                <tr class="bg-[#02100c] border-b border-emerald-900/60 text-slate-400 uppercase text-[10px] font-bold">
                  <th class="py-3 px-4">Hari</th>
                  <th class="py-3 px-4">Petugas Piket 1 (Utama)</th>
                  <th class="py-3 px-4">Petugas Piket 2 (Pendamping)</th>
                  <th class="py-3 px-4">Keterangan / Jam Tugas</th>
                  <th class="py-3 px-4 text-center">Status Hari Ini</th>
                  <th class="py-3 px-4 text-center">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-emerald-950/60">
                <?php if (empty($jadwalPiketList)): ?>
                  <tr>
                    <td colspan="6" class="py-8 text-center text-slate-400 italic">
                      Belum ada jadwal piket tersimpan. Silakan klik tombol <strong>"+ Tambah Jadwal Piket"</strong> di atas.
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($jadwalPiketList as $jp): ?>
                    <?php $isTodayRow = (strcasecmp($jp['hari'], $piketHariIni['hari']) === 0); ?>
                    <tr class="hover:bg-emerald-900/20 transition <?php echo $isTodayRow ? 'bg-teal-950/30' : ''; ?>">
                      <td class="py-3.5 px-4 font-black text-white text-sm">
                        <div class="flex items-center space-x-2">
                          <span class="w-2.5 h-2.5 rounded-full <?php echo $isTodayRow ? 'bg-amber-400 animate-ping' : 'bg-slate-600'; ?>"></span>
                          <span><?php echo htmlspecialchars($jp['hari']); ?></span>
                        </div>
                      </td>
                      <td class="py-3.5 px-4">
                        <div class="font-bold text-emerald-300 flex items-center space-x-2">
                          <i class="fas fa-user-tie text-teal-400"></i>
                          <span><?php echo htmlspecialchars($jp['petugas1'] ?: '-'); ?></span>
                        </div>
                        <span class="text-[10px] text-slate-400 block mt-0.5">Petugas Utama</span>
                      </td>
                      <td class="py-3.5 px-4">
                        <?php if (!empty($jp['petugas2'])): ?>
                          <div class="font-bold text-cyan-300 flex items-center space-x-2">
                            <i class="fas fa-user-friends text-cyan-400"></i>
                            <span><?php echo htmlspecialchars($jp['petugas2']); ?></span>
                          </div>
                          <span class="text-[10px] text-slate-400 block mt-0.5">Petugas Pendamping</span>
                        <?php else: ?>
                          <span class="px-2.5 py-0.5 rounded-full bg-slate-800 text-[10px] font-bold text-slate-400 border border-slate-700/50 italic">Hanya 1 Petugas</span>
                        <?php endif; ?>
                      </td>
                      <td class="py-3.5 px-4 text-slate-300 font-mono text-[11px]">
                        <?php echo htmlspecialchars($jp['keterangan'] ?: 'Piket Pagi - Siang'); ?>
                      </td>
                      <td class="py-3.5 px-4 text-center">
                        <?php if ($isTodayRow): ?>
                          <span class="px-3 py-1 rounded-full bg-amber-500/20 text-amber-300 border border-amber-500/40 text-[10px] font-black uppercase tracking-wider animate-pulse">
                            Hari Ini (Aktif)
                          </span>
                        <?php else: ?>
                          <span class="text-slate-500 text-[11px]">-</span>
                        <?php endif; ?>
                      </td>
                      <td class="py-3.5 px-4 text-center">
                        <div class="flex items-center justify-center space-x-1.5 whitespace-nowrap">
                          <button type="button" 
                                  onclick="openEditJadwalPiketModal('<?php echo htmlspecialchars($jp['hari'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($jp['petugas1'] ?? '', ENT_QUOTES); ?>', '<?php echo htmlspecialchars($jp['petugas2'] ?? '', ENT_QUOTES); ?>', '<?php echo htmlspecialchars($jp['keterangan'] ?? '', ENT_QUOTES); ?>')" 
                                  class="px-3 py-1.5 rounded-xl bg-teal-600/30 hover:bg-teal-500 text-teal-300 hover:text-white border border-teal-500/40 text-xs font-bold transition inline-flex items-center space-x-1" title="Edit Petugas Piket Hari <?php echo htmlspecialchars($jp['hari']); ?>">
                            <i class="fas fa-edit"></i>
                            <span>Edit</span>
                          </button>
                          <form method="POST" action="index.php?menu=jadwal_piket" onsubmit="return confirm('Yakin ingin menghapus jadwal piket hari <?php echo htmlspecialchars(addslashes($jp['hari'])); ?>?');" class="inline">
                            <input type="hidden" name="action" value="delete_jadwal_piket">
                            <input type="hidden" name="hari" value="<?php echo htmlspecialchars($jp['hari']); ?>">
                            <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-rose-500/20 hover:bg-rose-600 text-rose-300 hover:text-white border border-rose-500/40 text-xs font-bold transition inline-flex items-center space-x-1" title="Hapus Jadwal Hari <?php echo htmlspecialchars($jp['hari']); ?>">
                              <i class="fas fa-trash"></i>
                              <span>Hapus</span>
                            </button>
                          </form>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Modal Tambah Jadwal Piket -->
        <div id="modal-add-jadwal-piket" class="hidden fixed inset-0 z-50 bg-black/80 flex items-center justify-center p-4">
          <div class="glass-panel w-full max-w-lg rounded-3xl p-6 border border-emerald-500/40 bg-[#041d16] text-xs shadow-2xl">
            <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60 mb-4">
              <h3 class="text-sm font-black text-white flex items-center space-x-2">
                <i class="fas fa-calendar-plus text-emerald-400"></i>
                <span>Tambah Jadwal Piket Harian</span>
              </h3>
              <button onclick="document.getElementById('modal-add-jadwal-piket').classList.add('hidden');" class="text-slate-400 hover:text-white"><i class="fas fa-times"></i></button>
            </div>

            <form method="POST" action="index.php?menu=jadwal_piket" id="form-add-jadwal-piket" onsubmit="return validateAddPiketOfficers(event);" class="space-y-4">
              <input type="hidden" name="action" value="add_jadwal_piket">

              <div>
                <label class="block font-bold text-slate-300 mb-1">Hari Piket <span class="text-rose-400">*</span></label>
                <select name="hari" id="add-hari-select" required class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2.5 text-white font-bold focus:outline-none focus:border-emerald-400">
                  <option value="">-- Pilih Hari --</option>
                  <option value="Senin">Senin</option>
                  <option value="Selasa">Selasa</option>
                  <option value="Rabu">Rabu</option>
                  <option value="Kamis">Kamis</option>
                  <option value="Jum'at">Jum'at</option>
                  <option value="Sabtu">Sabtu</option>
                  <option value="Ahad">Ahad</option>
                </select>
                <span class="text-[10px] text-slate-400 block mt-1">Pilih hari penugasan piket gerbang pesantren.</span>
              </div>

              <div>
                <label class="block font-bold text-slate-300 mb-1">Petugas Piket 1 (Wajib) <span class="text-rose-400">*</span></label>
                <select name="petugas1" id="add-petugas1" required class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2.5 text-white font-bold focus:outline-none focus:border-emerald-400">
                  <option value="">-- Pilih Guru Petugas 1 --</option>
                  <?php foreach ($guruList as $g): ?>
                    <option value="<?php echo htmlspecialchars($g['nama']); ?>"><?php echo htmlspecialchars($g['nama']); ?> (<?php echo htmlspecialchars($g['jabatan'] ?? 'Guru'); ?>)</option>
                  <?php endforeach; ?>
                </select>
                <span class="text-[10px] text-slate-400 block mt-1">Petugas utama yang bertanggung jawab pada hari tersebut.</span>
              </div>

              <div>
                <label class="block font-bold text-slate-300 mb-1">Petugas Piket 2 (Opsional / Maksimal 2 Guru)</label>
                <select name="petugas2" id="add-petugas2" class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2.5 text-white font-bold focus:outline-none focus:border-emerald-400">
                  <option value="">-- Kosongkan (Hanya 1 Petugas) --</option>
                  <?php foreach ($guruList as $g): ?>
                    <option value="<?php echo htmlspecialchars($g['nama']); ?>"><?php echo htmlspecialchars($g['nama']); ?> (<?php echo htmlspecialchars($g['jabatan'] ?? 'Guru'); ?>)</option>
                  <?php endforeach; ?>
                </select>
                <span class="text-[10px] text-slate-400 block mt-1">Petugas pendamping opsional. Tidak boleh sama dengan Petugas 1.</span>
              </div>

              <div>
                <label class="block font-bold text-slate-300 mb-1">Keterangan / Jadwal Shift</label>
                <input type="text" name="keterangan" id="add-keterangan" value="Piket Pagi - Siang (Gerbang Utama)" placeholder="Contoh: Piket Pagi - Siang (06:30 - 16:30 WIB)" class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-mono focus:outline-none focus:border-emerald-400">
              </div>

              <div id="add-piket-modal-error" class="hidden p-3 rounded-xl bg-rose-950/80 border border-rose-800 text-rose-300 font-bold text-[11px]"></div>

              <div class="flex items-center justify-end space-x-2 pt-3 border-t border-emerald-900/60">
                <button type="button" onclick="document.getElementById('modal-add-jadwal-piket').classList.add('hidden');" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 hover:text-white font-bold">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-black shadow-lg shadow-emerald-900/50 flex items-center space-x-1.5">
                  <i class="fas fa-plus-circle"></i>
                  <span>Simpan Jadwal Baru</span>
                </button>
              </div>
            </form>
          </div>
        </div>

        <!-- Modal Edit Jadwal Piket -->
        <div id="modal-edit-jadwal-piket" class="hidden fixed inset-0 z-50 bg-black/80 flex items-center justify-center p-4">
          <div class="glass-panel w-full max-w-lg rounded-3xl p-6 border border-teal-500/40 bg-[#041d16] text-xs shadow-2xl">
            <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60 mb-4">
              <h3 class="text-sm font-black text-white flex items-center space-x-2">
                <i class="fas fa-calendar-edit text-teal-400"></i>
                <span>Edit Petugas Piket Hari <span id="modal-hari-title" class="text-amber-400"></span></span>
              </h3>
              <button onclick="document.getElementById('modal-edit-jadwal-piket').classList.add('hidden');" class="text-slate-400 hover:text-white"><i class="fas fa-times"></i></button>
            </div>

            <form method="POST" action="index.php?menu=jadwal_piket" id="form-edit-jadwal-piket" onsubmit="return validatePiketOfficers(event);" class="space-y-4">
              <input type="hidden" name="action" value="save_jadwal_piket">
              <input type="hidden" name="hari" id="modal-hari-input">

              <div>
                <label class="block font-bold text-slate-300 mb-1">Petugas Piket 1 (Wajib)</label>
                <select name="petugas1" id="modal-petugas1" required class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2.5 text-white font-bold focus:outline-none focus:border-teal-400">
                  <option value="">-- Pilih Guru Petugas 1 --</option>
                  <?php foreach ($guruList as $g): ?>
                    <option value="<?php echo htmlspecialchars($g['nama']); ?>"><?php echo htmlspecialchars($g['nama']); ?> (<?php echo htmlspecialchars($g['jabatan'] ?? 'Guru'); ?>)</option>
                  <?php endforeach; ?>
                </select>
                <span class="text-[10px] text-slate-400 block mt-1">Petugas utama yang bertanggung jawab pada hari tersebut.</span>
              </div>

              <div>
                <label class="block font-bold text-slate-300 mb-1">Petugas Piket 2 (Opsional / Maksimal 2 Guru)</label>
                <select name="petugas2" id="modal-petugas2" class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2.5 text-white font-bold focus:outline-none focus:border-teal-400">
                  <option value="">-- Kosongkan (Hanya 1 Petugas) --</option>
                  <?php foreach ($guruList as $g): ?>
                    <option value="<?php echo htmlspecialchars($g['nama']); ?>"><?php echo htmlspecialchars($g['nama']); ?> (<?php echo htmlspecialchars($g['jabatan'] ?? 'Guru'); ?>)</option>
                  <?php endforeach; ?>
                </select>
                <span class="text-[10px] text-slate-400 block mt-1">Petugas kedua opsional. Tidak boleh sama dengan Petugas 1.</span>
              </div>

              <div>
                <label class="block font-bold text-slate-300 mb-1">Keterangan / Jadwal Shift</label>
                <input type="text" name="keterangan" id="modal-keterangan" placeholder="Contoh: Piket Pagi - Siang (06:30 - 16:30 WIB)" class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-mono focus:outline-none focus:border-teal-400">
              </div>

              <div id="piket-modal-error" class="hidden p-3 rounded-xl bg-rose-950/80 border border-rose-800 text-rose-300 font-bold text-[11px]"></div>

              <div class="flex items-center justify-end space-x-2 pt-3 border-t border-emerald-900/60">
                <button type="button" onclick="document.getElementById('modal-edit-jadwal-piket').classList.add('hidden');" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 hover:text-white font-bold">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-500 text-white font-black shadow-lg shadow-teal-900/50 flex items-center space-x-1.5">
                  <i class="fas fa-save"></i>
                  <span>Simpan Perubahan</span>
                </button>
              </div>
            </form>
          </div>
        </div>

<?php elseif ($menu === 'scanner_piket'): ?>
        <!-- ========================================================================= -->
        <!-- VIEW: SCANNER QR GERBANG OTOMATIS & LIVE AUTO-START CAMERA                -->
        <!-- ========================================================================= -->

        <?php if (($userRole === 'guru' || $userRole === 'guru_piket') && $guruNotScheduled): ?>
          <!-- BANNER EDUKATIF JIKA GURU TIDAK TERJADWAL PIKET HARI INI -->
          <div class="glass-panel p-8 sm:p-12 rounded-3xl border border-rose-800/50 bg-gradient-to-br from-[#1a0505] via-[#0f0303] to-[#041a14] shadow-2xl text-center max-w-2xl mx-auto my-8">
            <div class="w-20 h-20 rounded-3xl bg-rose-500/20 text-rose-400 border border-rose-500/30 flex items-center justify-center text-3xl mx-auto mb-5 shadow-xl shadow-rose-950">
              <i class="fas fa-user-lock"></i>
            </div>
            <h2 class="text-xl sm:text-2xl font-black text-white mb-2">Akses Presensi Gerbang Ditutup</h2>
            <p class="text-sm text-slate-300 leading-relaxed max-w-md mx-auto mb-6">
              Anda tidak terjadwal piket pada hari ini (<strong class="text-amber-400"><?php echo htmlspecialchars($piketHariIni['hari']); ?></strong>). Fitur Scanner QR hanya aktif untuk petugas piket yang bertugas.
            </p>
            
            <div class="p-4 rounded-2xl bg-black/50 border border-emerald-800/60 inline-flex flex-col sm:flex-row items-center gap-3 text-xs text-left">
              <div class="flex items-center space-x-2 text-amber-400 font-bold">
                <i class="fas fa-id-badge text-sm"></i>
                <span>Petugas Piket Hari Ini:</span>
              </div>
              <div class="text-white font-extrabold flex items-center space-x-2">
                <span class="px-2.5 py-1 rounded-lg bg-emerald-950 text-emerald-300 border border-emerald-700/50"><?php echo htmlspecialchars($piketHariIni['petugas1'] ?: 'Belum Ada'); ?></span>
                <?php if (!empty($piketHariIni['petugas2'])): ?>
                  <span class="text-slate-500">&amp;</span>
                  <span class="px-2.5 py-1 rounded-lg bg-cyan-950 text-cyan-300 border border-cyan-700/50"><?php echo htmlspecialchars($piketHariIni['petugas2']); ?></span>
                <?php endif; ?>
              </div>
            </div>

            <div class="mt-8 flex flex-wrap justify-center gap-3">
              <?php if ($userRole === 'guru_piket'): ?>
                <a href="login.php?role=guru_piket" class="inline-flex items-center space-x-2 px-5 py-2.5 rounded-xl bg-cyan-700 hover:bg-cyan-600 text-white font-bold text-xs transition shadow-lg">
                  <i class="fas fa-sign-in-alt"></i>
                  <span>Ganti Akun Petugas Piket</span>
                </a>
                <a href="login.php?role=guru" class="inline-flex items-center space-x-2 px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-xs transition shadow-lg">
                  <i class="fas fa-chalkboard-teacher"></i>
                  <span>Masuk Portal Dewan Guru</span>
                </a>
              <?php else: ?>
                <a href="?menu=dashboard" class="inline-flex items-center space-x-2 px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-xs transition shadow-lg">
                  <i class="fas fa-arrow-left"></i>
                  <span>Kembali ke Dashboard Guru</span>
                </a>
              <?php endif; ?>
            </div>
          </div>

        <?php else: ?>

          <!-- KONTROL & HEADER SCANNER UNTUK PETUGAS YANG TERJADWAL -->
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
              <h2 class="text-xl sm:text-2xl font-black text-white flex items-center space-x-2">
                <span class="w-10 h-10 rounded-xl bg-cyan-600/30 text-cyan-400 flex items-center justify-center">
                  <i class="fas fa-qrcode"></i>
                </span>
                <span>Scanner QR Gerbang (Datang & Pulang)</span>
              </h2>
              <p class="text-xs text-slate-400 mt-1">Live Scanner aktif. Arahkan kartu QR santri langsung ke kamera tanpa klik tombol proses.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
              <div class="px-3 py-2 rounded-xl bg-[#041d16] border border-cyan-800/80 text-cyan-300 font-bold text-xs flex items-center space-x-2 shadow">
                <span class="w-2 h-2 rounded-full bg-cyan-400 animate-pulse"></span>
                <span>ESP32 RFID: <strong class="text-white">Sinkron 1s</strong></span>
              </div>
              <div class="px-3 py-2 rounded-xl bg-[#041d16] border border-emerald-800 text-emerald-300 font-bold text-xs flex items-center space-x-2">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                <span>Petugas: <strong class="text-white"><?php echo htmlspecialchars($userName); ?></strong></span>
              </div>
              <a href="?menu=rfid_santri" class="px-3.5 py-2 rounded-xl bg-emerald-700/30 hover:bg-emerald-600 text-emerald-300 hover:text-white border border-emerald-500/40 font-bold text-xs flex items-center space-x-1.5 transition">
                <i class="fas fa-id-card"></i>
                <span>Kelola Kartu RFID</span>
              </a>
              <a href="?menu=log_piket" class="px-4 py-2 rounded-xl bg-rose-600/30 hover:bg-rose-600 text-rose-300 hover:text-white border border-rose-500/40 font-bold text-xs flex items-center space-x-1.5 transition">
                <i class="fas fa-clipboard-list"></i>
                <span>Buka Log &amp; Blast WA</span>
              </a>
            </div>
          </div>

          <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-8">
            <!-- KOLOM KIRI: SCANNER KAMERA LIVE (7 Cols) -->
            <div class="lg:col-span-7 space-y-4">
              <div class="glass-panel p-5 rounded-3xl border border-emerald-700/50 bg-[#041a14] shadow-2xl relative">
                <!-- Baris Opsi Scanner -->
                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-emerald-900/60 mb-4">
                  <!-- Toggle WA Otomatis -->
                  <div class="flex items-center space-x-2.5">
                    <label class="relative inline-flex items-center cursor-pointer">
                      <input type="checkbox" id="toggle-wa-scan" checked class="sr-only peer" onchange="toggleWaSetting(this.checked)">
                      <div class="w-11 h-6 bg-slate-800 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600"></div>
                    </label>
                    <span class="text-xs font-bold text-slate-300 flex items-center space-x-1">
                      <i class="fab fa-whatsapp text-emerald-400"></i>
                      <span>Kirim WA Otomatis</span>
                    </span>
                  </div>

                  <!-- Tombol Ganti Kamera & Manual Darurat -->
                  <div class="flex items-center space-x-2">
                    <button type="button" onclick="switchCamera()" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white font-bold text-xs border border-slate-700 transition flex items-center space-x-1.5">
                      <i class="fas fa-camera-rotate"></i>
                      <span>Ganti Kamera</span>
                    </button>
                    <button type="button" onclick="toggleManualInput()" class="px-3 py-1.5 rounded-xl bg-amber-600/30 hover:bg-amber-600 text-amber-300 hover:text-white font-bold text-xs border border-amber-500/40 transition flex items-center space-x-1.5">
                      <i class="fas fa-keyboard"></i>
                      <span>Input Manual</span>
                    </button>
                  </div>
                </div>

                <!-- Viewport Kamera Live dengan Efek Frame -->
                <div class="relative w-full rounded-2xl overflow-hidden bg-black/90 border-2 border-emerald-500/40 min-h-[340px] flex items-center justify-center">
                  <div id="qr-reader" class="w-full h-full min-h-[340px]"></div>

                  <!-- Overlay Laser Animation -->
                  <div id="scanner-laser" class="pointer-events-none absolute inset-x-8 top-12 h-1 bg-gradient-to-r from-transparent via-emerald-400 to-transparent opacity-75 shadow-lg shadow-emerald-400 animate-pulse"></div>

                  <!-- Banner Cooldown Indikator -->
                  <div id="cooldown-badge" class="hidden absolute top-4 left-4 right-4 py-2 px-3 rounded-xl bg-amber-950/90 border border-amber-500/60 text-amber-300 font-bold text-xs text-center shadow-lg">
                    <i class="fas fa-hourglass-half mr-1.5 animate-spin"></i>
                    <span>Jeda Pengaman 3 Detik... Menghindari Scan Ganda</span>
                  </div>
                </div>

                <!-- Input Manual Darurat (Collapsible) -->
                <div id="emergency-manual-box" class="hidden mt-4 p-4 rounded-2xl bg-[#031510] border border-amber-500/40">
                  <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-bold text-amber-300 flex items-center space-x-1.5">
                      <i class="fas fa-exclamation-triangle"></i>
                      <span>Input NIS Manual Darurat (Kartu Rusak / Kamera Bermasalah)</span>
                    </span>
                    <button type="button" onclick="toggleManualInput()" class="text-slate-400 hover:text-white"><i class="fas fa-times"></i></button>
                  </div>
                  <div class="flex items-center space-x-2">
                    <input type="text" id="manual-nis-input" placeholder="Masukkan NIS santri (contoh: MIFA-2024-001)..." class="flex-1 bg-black/60 border border-emerald-800 rounded-xl px-4 py-2.5 text-xs text-white font-mono focus:outline-none focus:border-amber-400">
                    <button type="button" onclick="processManualNis()" class="px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-500 text-white font-bold text-xs shadow transition flex items-center space-x-1.5">
                      <i class="fas fa-paper-plane"></i>
                      <span>Proses Presensi</span>
                    </button>
                  </div>
                </div>

                <!-- Floating Toast Notifikasi Hasil Scan -->
                <div id="scan-toast-box" class="hidden mt-4 p-4 rounded-2xl text-xs shadow-2xl transition-all duration-300">
                  <div class="flex items-start space-x-3">
                    <div id="toast-icon-wrapper" class="w-9 h-9 rounded-xl flex items-center justify-center text-lg shrink-0"></div>
                    <div class="flex-1">
                      <div class="flex items-center justify-between">
                        <span id="toast-title" class="font-black text-sm"></span>
                        <span id="toast-time" class="font-mono text-[11px] opacity-80"></span>
                      </div>
                      <p id="toast-desc" class="mt-1 leading-relaxed"></p>
                      <div id="toast-wa-pill" class="mt-2 inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold"></div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- KOLOM KANAN: ATURAN PRESENSI & RIWAYAT SCAN HARI INI (5 Cols) -->
            <div class="lg:col-span-5 space-y-4">
              <!-- Info Konfigurasi Jam Masuk & Pulang -->
              <div class="glass-panel p-5 rounded-3xl border border-emerald-800/40 bg-[#041d16] text-xs shadow-xl">
                <div class="flex items-center justify-between mb-3">
                  <h3 class="font-black text-white text-xs uppercase tracking-wider flex items-center space-x-2">
                    <i class="fas fa-clock text-amber-400"></i>
                    <span>Aturan Jam Presensi Hari Ini</span>
                  </h3>
                  <?php if ($userRole === 'admin'): ?>
                    <button type="button" 
                            onclick="document.getElementById('modal-edit-aturan-jam').classList.remove('hidden')" 
                            class="px-2.5 py-1 rounded-lg bg-emerald-950 hover:bg-emerald-900 border border-emerald-700/60 text-emerald-300 text-[10px] font-bold transition flex items-center space-x-1 shadow"
                            title="Edit Aturan Jam Presensi (Khusus Admin)">
                      <i class="fas fa-pencil-alt text-[9px]"></i>
                      <span>Edit Aturan</span>
                    </button>
                  <?php endif; ?>
                </div>
                <div class="space-y-2.5 text-slate-300">
                  <div class="p-2.5 rounded-xl bg-[#031510] border border-emerald-900/60 flex items-center justify-between">
                    <span>Batas Jam Masuk (Tepat Waktu):</span>
                    <strong class="text-emerald-400 font-mono"><?php echo htmlspecialchars($waConfig['jam_masuk_batas'] ?? '07:15'); ?> WIB</strong>
                  </div>
                  <div class="p-2.5 rounded-xl bg-[#031510] border border-emerald-900/60 flex items-center justify-between">
                    <span>Jeda Pengaman Scan Pulang:</span>
                    <strong class="text-cyan-400 font-mono">Min. <?php echo (int)($waConfig['jeda_pulang_menit'] ?? 45); ?> Menit</strong>
                  </div>
                  <div class="p-2.5 rounded-xl bg-[#031510] border border-emerald-900/60 flex items-center justify-between">
                    <span>Batas Pulang Reguler:</span>
                    <strong class="text-amber-400 font-mono"><?php echo htmlspecialchars($waConfig['jam_pulang_batas'] ?? '16:30'); ?> WIB</strong>
                  </div>
                </div>
              </div>

              <!-- Feed Riwayat Scan Terkini -->
              <div class="glass-panel p-5 rounded-3xl border border-emerald-800/40 bg-[#041a14] shadow-2xl flex flex-col min-h-[300px]">
                <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60 mb-3">
                  <h3 class="font-bold text-white text-xs uppercase tracking-wider flex items-center space-x-2">
                    <i class="fas fa-history text-cyan-400"></i>
                    <span>Riwayat Scan Terkini (Hari Ini)</span>
                  </h3>
                  <span id="live-scan-count" class="px-2 py-0.5 rounded-full bg-emerald-950 text-emerald-400 text-[10px] font-bold border border-emerald-700/40">Real-time</span>
                </div>

                <div id="recent-scans-container" class="space-y-2 overflow-y-auto max-h-[360px] pr-1 text-xs">
                  <?php 
                    $todayScans = [];
                    $todayStr = date('Y-m-d');
                    foreach ($absenGerbangList as $ab) {
                        if ($ab['tanggal'] === $todayStr) {
                            $todayScans[] = $ab;
                        }
                    }
                  ?>
                  <?php if (empty($todayScans)): ?>
                    <div id="no-scan-placeholder" class="py-12 text-center text-slate-500 italic">
                      <i class="fas fa-qrcode text-3xl mb-2 text-slate-600 block"></i>
                      <span>Belum ada santri yang memindai kartu QR hari ini.</span>
                    </div>
                  <?php else: ?>
                    <?php foreach (array_slice($todayScans, 0, 15) as $sc): ?>
                      <div class="p-3 rounded-2xl bg-[#031510] border border-emerald-900/60 flex items-center justify-between group">
                        <div class="min-w-0 pr-2">
                          <div class="font-bold text-white text-xs truncate"><?php echo htmlspecialchars($sc['nama_santri']); ?></div>
                          <div class="text-[10px] text-slate-400 font-mono mt-0.5">
                            NIS: <?php echo htmlspecialchars($sc['santri_nis']); ?> &bull; Kelas: <?php echo htmlspecialchars($sc['kelas']); ?>
                          </div>
                        </div>
                        <div class="text-right flex items-center space-x-2 shrink-0">
                          <div>
                            <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider <?php echo (!empty($sc['jam_pulang'])) ? 'bg-cyan-500/20 text-cyan-300 border border-cyan-500/40' : 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40'; ?>">
                              <?php echo !empty($sc['jam_pulang']) ? 'PULANG (' . $sc['jam_pulang'] . ')' : 'DATANG (' . $sc['jam_datang'] . ')'; ?>
                            </span>
                            <span class="text-[9px] block text-slate-400 mt-1 font-mono">
                              WA: <?php echo htmlspecialchars(!empty($sc['jam_pulang']) ? ($sc['wa_pulang_status'] ?? '-') : ($sc['wa_datang_status'] ?? '-')); ?>
                            </span>
                          </div>
                          <?php if ($userRole === 'admin'): ?>
                            <div class="flex items-center space-x-1 pl-2 border-l border-emerald-900/60">
                              <button type="button" 
                                      onclick="openModalEditScan(<?php echo htmlspecialchars(json_encode($sc), ENT_QUOTES, 'UTF-8'); ?>)" 
                                      class="w-7 h-7 rounded-lg bg-cyan-950/80 hover:bg-cyan-900 border border-cyan-700/60 text-cyan-300 flex items-center justify-center transition shadow text-xs" 
                                      title="Edit Presensi (Khusus Admin)">
                                <i class="fas fa-pencil-alt text-[10px]"></i>
                              </button>
                              <form method="POST" onsubmit="return confirm('Hapus riwayat presensi hari ini untuk santri: <?php echo htmlspecialchars(addslashes($sc['nama_santri'])); ?>?')" class="inline m-0 p-0">
                                <input type="hidden" name="action" value="delete_absen_gerbang">
                                <input type="hidden" name="id" value="<?php echo htmlspecialchars($sc['id']); ?>">
                                <button type="submit" 
                                        class="w-7 h-7 rounded-lg bg-rose-950/80 hover:bg-rose-900 border border-rose-700/60 text-rose-300 flex items-center justify-center transition shadow text-xs" 
                                        title="Hapus Presensi (Khusus Admin)">
                                  <i class="fas fa-trash-alt text-[10px]"></i>
                                </button>
                              </form>
                            </div>
                          <?php endif; ?>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>

        <?php endif; ?>

<?php elseif ($menu === 'log_piket'): ?>
        <!-- ========================================================================= -->
        <!-- VIEW: LOG SCAN 4 KATEGORI & BROADCAST MASSAL ANTI-SPAM                     -->
        <!-- ========================================================================= -->

        <?php if (($userRole === 'guru' || $userRole === 'guru_piket') && $guruNotScheduled): ?>
          <!-- BANNER EDUKATIF JIKA GURU TIDAK TERJADWAL PIKET HARI INI -->
          <div class="glass-panel p-8 sm:p-12 rounded-3xl border border-rose-800/50 bg-gradient-to-br from-[#1a0505] via-[#0f0303] to-[#041a14] shadow-2xl text-center max-w-2xl mx-auto my-8">
            <div class="w-20 h-20 rounded-3xl bg-rose-500/20 text-rose-400 border border-rose-500/30 flex items-center justify-center text-3xl mx-auto mb-5 shadow-xl shadow-rose-950">
              <i class="fas fa-user-lock"></i>
            </div>
            <h2 class="text-xl sm:text-2xl font-black text-white mb-2">Akses Log Presensi Gerbang Ditutup</h2>
            <p class="text-sm text-slate-300 leading-relaxed max-w-md mx-auto mb-6">
              Anda tidak terjadwal piket pada hari ini (<strong class="text-amber-400"><?php echo htmlspecialchars($piketHariIni['hari']); ?></strong>). Fitur Log Presensi &amp; Broadcast WhatsApp hanya aktif untuk petugas piket yang bertugas.
            </p>
            
            <div class="p-4 rounded-2xl bg-black/50 border border-emerald-800/60 inline-flex flex-col sm:flex-row items-center gap-3 text-xs text-left">
              <div class="flex items-center space-x-2 text-amber-400 font-bold">
                <i class="fas fa-id-badge text-sm"></i>
                <span>Petugas Piket Hari Ini:</span>
              </div>
              <div class="text-white font-extrabold flex items-center space-x-2">
                <span class="px-2.5 py-1 rounded-lg bg-emerald-950 text-emerald-300 border border-emerald-700/50"><?php echo htmlspecialchars($piketHariIni['petugas1'] ?: 'Belum Ada'); ?></span>
                <?php if (!empty($piketHariIni['petugas2'])): ?>
                  <span class="text-slate-500">&amp;</span>
                  <span class="px-2.5 py-1 rounded-lg bg-cyan-950 text-cyan-300 border border-cyan-700/50"><?php echo htmlspecialchars($piketHariIni['petugas2']); ?></span>
                <?php endif; ?>
              </div>
            </div>

            <div class="mt-8 flex flex-wrap justify-center gap-3">
              <?php if ($userRole === 'guru_piket'): ?>
                <a href="login.php?role=guru_piket" class="inline-flex items-center space-x-2 px-5 py-2.5 rounded-xl bg-cyan-700 hover:bg-cyan-600 text-white font-bold text-xs transition shadow-lg">
                  <i class="fas fa-sign-in-alt"></i>
                  <span>Ganti Akun Petugas Piket</span>
                </a>
                <a href="login.php?role=guru" class="inline-flex items-center space-x-2 px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-xs transition shadow-lg">
                  <i class="fas fa-chalkboard-teacher"></i>
                  <span>Masuk Portal Dewan Guru</span>
                </a>
              <?php else: ?>
                <a href="?menu=dashboard" class="inline-flex items-center space-x-2 px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-xs transition shadow-lg">
                  <i class="fas fa-arrow-left"></i>
                  <span>Kembali ke Dashboard Guru</span>
                </a>
              <?php endif; ?>
            </div>
          </div>
        <?php else: ?>

        <?php
          $today = date('Y-m-d');
          $todayGateLogs = [];
          foreach ($absenGerbangList as $g) {
              if ($g['tanggal'] === $today) {
                  $todayGateLogs[$g['santri_nis']] = $g;
              }
          }

          // 1. Data Masuk (sudah scan datang hari ini)
          $tabMasuk = [];
          foreach ($absenGerbangList as $g) {
              if ($g['tanggal'] === $today && !empty($g['jam_datang']) && in_array($g['status_masuk'] ?? '', ['Tepat Waktu', 'Terlambat', 'Hadir'])) {
                  $tabMasuk[] = $g;
              }
          }

          // 2. Data Tidak Masuk (Semua santri aktif yang belum scan datang atau berstatus Alpa/Izin/Sakit)
          $tabTidakMasuk = [];
          foreach ($santriList as $s) {
              if (($s['status'] ?? 'Aktif') !== 'Aktif') continue;
              $nis = $s['nis'];
              $rec = $todayGateLogs[$nis] ?? null;
              $st = $rec['status_masuk'] ?? 'Alpa';
              if (!$rec || empty($rec['jam_datang']) || in_array($st, ['Alpa', 'Izin', 'Sakit'])) {
                  $tabTidakMasuk[] = [
                      'nis' => $nis,
                      'nama' => $s['nama'],
                      'gender' => $s['gender'] ?? 'Putra',
                      'kelas' => $s['sekolah_formal'] ?: ($s['kelas_madin'] ?: 'Santri'),
                      'wa_wali' => $s['no_wa_ortu'] ?? ($s['wa_wali'] ?? ''),
                      'status' => $rec['status_masuk'] ?? 'Alpa',
                      'wa_status' => $rec['wa_alpa_status'] ?? 'Belum Terkirim',
                      'pembina' => $rec['pembina_scan'] ?? '-'
                  ];
              }
          }

          // 3. Data Pulang Tepat Waktu
          $tabPulang = [];
          foreach ($absenGerbangList as $g) {
              if ($g['tanggal'] === $today && !empty($g['jam_pulang']) && ($g['status_pulang'] ?? '') !== 'Pulang Telat') {
                  $tabPulang[] = $g;
              }
          }

          // 4. Data Pulang Telat
          $tabPulangTelat = [];
          foreach ($absenGerbangList as $g) {
              if ($g['tanggal'] === $today && !empty($g['jam_pulang']) && ($g['status_pulang'] ?? '') === 'Pulang Telat') {
                  $tabPulangTelat[] = $g;
              }
          }

          // 5. Laporan / Rekap Kehadiran Siswa (Masuk, Telat, Izin, Sakit, Alpa, Pulang)
          $activeLogTab = $_GET['tab'] ?? 'tab-masuk';
          if (!in_array($activeLogTab, ['tab-masuk', 'tab-tidak-masuk', 'tab-pulang', 'tab-pulang-telat', 'tab-rekap'])) {
              $activeLogTab = 'tab-masuk';
          }
          $r_bln = $_GET['r_bln'] ?? date('m'); // '01'..'12' atau 'all'
          $r_thn = $_GET['r_thn'] ?? date('Y');
          $r_kelas = trim($_GET['r_kelas'] ?? '');
          $r_q = trim($_GET['r_q'] ?? '');

          $rekapMap = [];
          foreach ($santriList as $s) {
              if (($s['status'] ?? 'Aktif') !== 'Aktif') continue;
              $nis = $s['nis'] ?? '';
              $kelasStr = $s['sekolah_formal'] ?: ($s['kelas_madin'] ?: 'Santri');
              if ($r_kelas !== '' && stripos($kelasStr, $r_kelas) === false) continue;
              if ($r_q !== '' && stripos($s['nama'] ?? '', $r_q) === false && stripos($nis, $r_q) === false) continue;

              $rekapMap[$nis] = [
                  'nis' => $nis,
                  'nama' => $s['nama'] ?? '-',
                  'kelas' => $kelasStr,
                  'total_masuk' => 0,
                  'tepat_waktu' => 0,
                  'terlambat' => 0,
                  'izin' => 0,
                  'sakit' => 0,
                  'alpa' => 0,
                  'total_pulang' => 0,
                  'pulang_telat' => 0
              ];
          }

          $rekapPrefix = ($r_bln === 'all') ? ($r_thn . '-') : ($r_thn . '-' . str_pad($r_bln, 2, '0', STR_PAD_LEFT));
          foreach ($absenGerbangList as $g) {
              $tgl = $g['tanggal'] ?? '';
              if ($r_bln !== 'all') {
                  if (strpos($tgl, $rekapPrefix) !== 0) continue;
              } elseif ($r_thn !== 'all') {
                  if (strpos($tgl, $r_thn . '-') !== 0) continue;
              }
              $nis = $g['santri_nis'] ?? '';
              if (!isset($rekapMap[$nis])) continue;

              $stMasuk = strtolower(trim($g['status_masuk'] ?? ''));
              if (!empty($g['jam_datang']) && in_array($stMasuk, ['tepat waktu', 'terlambat', 'telat', 'hadir'])) {
                  $rekapMap[$nis]['total_masuk']++;
                  if ($stMasuk === 'terlambat' || $stMasuk === 'telat') {
                      $rekapMap[$nis]['terlambat']++;
                  } else {
                      $rekapMap[$nis]['tepat_waktu']++;
                  }
              } elseif ($stMasuk === 'izin') {
                  $rekapMap[$nis]['izin']++;
              } elseif ($stMasuk === 'sakit') {
                  $rekapMap[$nis]['sakit']++;
              } elseif ($stMasuk === 'alpa') {
                  $rekapMap[$nis]['alpa']++;
              }

              if (!empty($g['jam_pulang'])) {
                  $rekapMap[$nis]['total_pulang']++;
                  if (strtolower(trim($g['status_pulang'] ?? '')) === 'pulang telat') {
                      $rekapMap[$nis]['pulang_telat']++;
                  }
              }
          }
          $rekapSantriList = array_values($rekapMap);
          usort($rekapSantriList, fn($a, $b) => ($b['total_masuk'] <=> $a['total_masuk']) ?: strcmp($a['nama'], $b['nama']));

          // Hitung berapa yang belum terkirim WA di tiap kategori
          $masukBelumWa = count(array_filter($tabMasuk, fn($x) => ($x['wa_datang_status'] ?? '') !== 'Terkirim'));
          $tidakMasukBelumWa = count(array_filter($tabTidakMasuk, fn($x) => ($x['wa_status'] ?? '') !== 'Terkirim'));
          $pulangBelumWa = count(array_filter($tabPulang, fn($x) => ($x['wa_pulang_status'] ?? '') !== 'Terkirim'));
          $pulangTelatBelumWa = count(array_filter($tabPulangTelat, fn($x) => ($x['wa_pulang_status'] ?? '') !== 'Terkirim'));
        ?>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
          <div>
            <h2 class="text-xl sm:text-2xl font-black text-white flex items-center space-x-2">
              <span class="w-10 h-10 rounded-xl bg-rose-600/30 text-rose-400 flex items-center justify-center">
                <i class="fas fa-clipboard-list"></i>
              </span>
              <span>Log Scan &amp; Broadcast WhatsApp Gerbang</span>
            </h2>
            <p class="text-xs text-slate-400 mt-1">Hari ini: <strong><?php echo date('d F Y'); ?></strong> &bull; Pemantauan 4 kategori presensi &amp; pengiriman pesan WA anti-spam.</p>
          </div>
          <div class="flex items-center space-x-2">
            <a href="?menu=scanner_piket" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs flex items-center space-x-1.5 transition shadow">
              <i class="fas fa-qrcode"></i>
              <span>Kembali ke Scanner</span>
            </a>
          </div>
        </div>

        <!-- 5 TAB KATEGORI FILTER & REKAP -->
        <div class="flex flex-wrap gap-2 mb-6 border-b border-emerald-900/60 pb-3 no-print">
          <button type="button" onclick="switchLogTab('tab-masuk')" id="btn-tab-masuk" class="tab-btn px-4 py-2.5 rounded-2xl font-bold text-xs flex items-center space-x-2 transition <?php echo $activeLogTab === 'tab-masuk' ? 'active bg-emerald-600 text-white shadow-lg shadow-emerald-950' : 'bg-[#041a14] border border-emerald-900 text-slate-300 hover:text-white hover:bg-emerald-900/40'; ?>">
            <i class="fas fa-sign-in-alt"></i>
            <span>1. Masuk</span>
            <span class="px-2 py-0.5 rounded-full bg-white/20 text-white text-[10px] font-extrabold"><?php echo count($tabMasuk); ?></span>
          </button>

          <button type="button" onclick="switchLogTab('tab-tidak-masuk')" id="btn-tab-tidak-masuk" class="tab-btn px-4 py-2.5 rounded-2xl font-bold text-xs flex items-center space-x-2 transition <?php echo $activeLogTab === 'tab-tidak-masuk' ? 'active bg-emerald-600 text-white shadow-lg shadow-emerald-950' : 'bg-[#041a14] border border-emerald-900 text-slate-300 hover:text-white hover:bg-emerald-900/40'; ?>">
            <i class="fas fa-user-times text-rose-400"></i>
            <span>2. Tidak Masuk</span>
            <span class="px-2 py-0.5 rounded-full bg-rose-500/20 text-rose-300 border border-rose-500/30 text-[10px] font-extrabold"><?php echo count($tabTidakMasuk); ?></span>
          </button>

          <button type="button" onclick="switchLogTab('tab-pulang')" id="btn-tab-pulang" class="tab-btn px-4 py-2.5 rounded-2xl font-bold text-xs flex items-center space-x-2 transition <?php echo $activeLogTab === 'tab-pulang' ? 'active bg-emerald-600 text-white shadow-lg shadow-emerald-950' : 'bg-[#041a14] border border-emerald-900 text-slate-300 hover:text-white hover:bg-emerald-900/40'; ?>">
            <i class="fas fa-sign-out-alt text-cyan-400"></i>
            <span>3. Pulang</span>
            <span class="px-2 py-0.5 rounded-full bg-cyan-500/20 text-cyan-300 border border-cyan-500/30 text-[10px] font-extrabold"><?php echo count($tabPulang); ?></span>
          </button>

          <button type="button" onclick="switchLogTab('tab-pulang-telat')" id="btn-tab-pulang-telat" class="tab-btn px-4 py-2.5 rounded-2xl font-bold text-xs flex items-center space-x-2 transition <?php echo $activeLogTab === 'tab-pulang-telat' ? 'active bg-emerald-600 text-white shadow-lg shadow-emerald-950' : 'bg-[#041a14] border border-emerald-900 text-slate-300 hover:text-white hover:bg-emerald-900/40'; ?>">
            <i class="fas fa-user-clock text-amber-400"></i>
            <span>4. Pulang Telat</span>
            <span class="px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300 border border-amber-500/30 text-[10px] font-extrabold"><?php echo count($tabPulangTelat); ?></span>
          </button>

          <button type="button" onclick="switchLogTab('tab-rekap')" id="btn-tab-rekap" class="tab-btn px-4 py-2.5 rounded-2xl font-bold text-xs flex items-center space-x-2 transition <?php echo $activeLogTab === 'tab-rekap' ? 'active bg-emerald-600 text-white shadow-lg shadow-emerald-950' : 'bg-[#041a14] border border-emerald-900 text-slate-300 hover:text-white hover:bg-emerald-900/40'; ?>">
            <i class="fas fa-chart-bar text-purple-400"></i>
            <span>5. Laporan / Rekap</span>
            <span class="px-2 py-0.5 rounded-full bg-purple-500/20 text-purple-300 border border-purple-500/30 text-[10px] font-extrabold"><?php echo count($rekapSantriList); ?></span>
          </button>
        </div>

        <!-- ==================== CONTENT TAB 1: MASUK ==================== -->
        <div id="pane-tab-masuk" class="tab-pane <?php echo $activeLogTab === 'tab-masuk' ? '' : 'hidden'; ?>">
          <div class="glass-panel p-4 rounded-2xl border border-emerald-800/40 bg-[#041a14] mb-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center space-x-3 text-xs">
              <span class="text-slate-300">Total Hadir: <strong class="text-emerald-400"><?php echo count($tabMasuk); ?> Santri</strong></span>
              <span class="text-slate-500">&bull;</span>
              <span class="text-slate-300">Belum Terkirim WA: <strong class="text-amber-400"><?php echo $masukBelumWa; ?> Santri</strong></span>
            </div>
            <div class="flex items-center space-x-2">
              <button type="button" onclick="broadcastTab('masuk', <?php echo $masukBelumWa; ?>)" class="px-4 py-2 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-black text-xs shadow-lg shadow-emerald-900/40 flex items-center space-x-2 transition">
                <i class="fab fa-whatsapp text-sm"></i>
                <span>Kirim WA ke Semua (<?php echo $masukBelumWa; ?>)</span>
              </button>
              <button type="button" onclick="broadcastSelected('masuk')" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs border border-slate-700 transition flex items-center space-x-1.5">
                <i class="fas fa-check-square"></i>
                <span>Kirim Terpilih</span>
              </button>
            </div>
          </div>

          <div class="glass-panel rounded-3xl border border-emerald-800/40 overflow-hidden bg-[#041a14] shadow-2xl">
            <div class="overflow-x-auto text-xs">
              <table class="w-full text-left border-collapse">
                <thead>
                  <tr class="bg-[#031510] border-b border-emerald-900/60 text-slate-400 uppercase text-[10px] font-bold">
                    <th class="py-3 px-3 text-center"><input type="checkbox" onchange="toggleSelectAll('tab-masuk', this.checked)"></th>
                    <th class="py-3 px-4">Santri &amp; NIS</th>
                    <th class="py-3 px-4">Kelas</th>
                    <th class="py-3 px-4">Jam Datang</th>
                    <th class="py-3 px-4">Status Datang</th>
                    <th class="py-3 px-4">Status WA</th>
                    <th class="py-3 px-4">Petugas Piket</th>
                    <th class="py-3 px-4 text-center">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-emerald-950/60">
                  <?php if (empty($tabMasuk)): ?>
                    <tr><td colspan="8" class="py-10 text-center text-slate-500 italic">Belum ada santri yang memindai presensi datang hari ini.</td></tr>
                  <?php else: ?>
                    <?php foreach ($tabMasuk as $m): ?>
                      <tr class="hover:bg-emerald-900/20 transition">
                        <td class="py-3 px-3 text-center">
                          <input type="checkbox" class="cb-tab-masuk" value="<?php echo htmlspecialchars($m['santri_nis']); ?>">
                        </td>
                        <td class="py-3 px-4 font-bold text-white">
                          <div><?php echo htmlspecialchars($m['nama_santri']); ?></div>
                          <span class="text-[10px] font-mono text-amber-400"><?php echo htmlspecialchars($m['santri_nis']); ?></span>
                        </td>
                        <td class="py-3 px-4 text-slate-300"><?php echo htmlspecialchars($m['kelas']); ?></td>
                        <td class="py-3 px-4 font-mono font-bold text-emerald-400"><?php echo htmlspecialchars($m['jam_datang']); ?> WIB</td>
                        <td class="py-3 px-4">
                          <?php $isTelat = ($m['status_masuk'] ?? '') === 'Terlambat'; ?>
                          <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black border <?php echo $isTelat ? 'bg-amber-950 text-amber-300 border-amber-700/50' : 'bg-emerald-950 text-emerald-300 border-emerald-700/50'; ?>">
                            <?php echo htmlspecialchars($m['status_masuk']); ?>
                          </span>
                        </td>
                        <td class="py-3 px-4">
                          <?php $waSent = ($m['wa_datang_status'] ?? '') === 'Terkirim'; ?>
                          <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border <?php echo $waSent ? 'bg-emerald-950 text-emerald-300 border-emerald-700/50' : 'bg-amber-950 text-amber-300 border-amber-700/50'; ?>">
                            <?php echo htmlspecialchars($m['wa_datang_status'] ?? 'Belum Terkirim'); ?>
                          </span>
                        </td>
                        <td class="py-3 px-4 text-slate-400 text-[11px]"><?php echo htmlspecialchars($m['pembina_scan'] ?? '-'); ?></td>
                        <td class="py-3 px-4 text-center">
                          <button type="button" onclick="sendSingleWa('<?php echo htmlspecialchars($m['santri_nis']); ?>', 'masuk', this)" class="px-3 py-1.5 rounded-xl bg-emerald-600/30 hover:bg-emerald-600 text-emerald-300 hover:text-white border border-emerald-500/40 text-xs font-bold transition flex items-center space-x-1 mx-auto">
                            <i class="fab fa-whatsapp"></i>
                            <span>Kirim WA</span>
                          </button>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- ==================== CONTENT TAB 2: TIDAK MASUK ==================== -->
        <div id="pane-tab-tidak-masuk" class="tab-pane <?php echo $activeLogTab === 'tab-tidak-masuk' ? '' : 'hidden'; ?>">
          <div class="glass-panel p-4 rounded-2xl border border-rose-800/40 bg-[#041a14] mb-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center space-x-3 text-xs">
              <span class="text-slate-300">Total Tidak Masuk: <strong class="text-rose-400"><?php echo count($tabTidakMasuk); ?> Santri</strong></span>
              <span class="text-slate-500">&bull;</span>
              <span class="text-slate-300">Belum Terkirim WA: <strong class="text-amber-400"><?php echo $tidakMasukBelumWa; ?> Santri</strong></span>
            </div>
            <div class="flex items-center space-x-2">
              <button type="button" onclick="broadcastTab('tidak_masuk', <?php echo $tidakMasukBelumWa; ?>)" class="px-4 py-2 rounded-xl bg-gradient-to-r from-rose-600 to-amber-600 hover:from-rose-500 hover:to-amber-500 text-white font-black text-xs shadow-lg shadow-rose-900/40 flex items-center space-x-2 transition">
                <i class="fab fa-whatsapp text-sm"></i>
                <span>Kirim WA ke Semua (<?php echo $tidakMasukBelumWa; ?>)</span>
              </button>
              <button type="button" onclick="broadcastSelected('tidak_masuk')" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs border border-slate-700 transition flex items-center space-x-1.5">
                <i class="fas fa-check-square"></i>
                <span>Kirim Terpilih</span>
              </button>
            </div>
          </div>

          <div class="glass-panel rounded-3xl border border-rose-900/40 overflow-hidden bg-[#041a14] shadow-2xl">
            <div class="overflow-x-auto text-xs">
              <table class="w-full text-left border-collapse">
                <thead>
                  <tr class="bg-[#031510] border-b border-rose-900/60 text-slate-400 uppercase text-[10px] font-bold">
                    <th class="py-3 px-3 text-center"><input type="checkbox" onchange="toggleSelectAll('tab-tidak-masuk', this.checked)"></th>
                    <th class="py-3 px-4">Santri &amp; NIS</th>
                    <th class="py-3 px-4">Kelas</th>
                    <th class="py-3 px-4">No. WA Orang Tua</th>
                    <th class="py-3 px-4">Ubah Cepat Status</th>
                    <th class="py-3 px-4">Status WA</th>
                    <th class="py-3 px-4 text-center">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-emerald-950/60">
                  <?php if (empty($tabTidakMasuk)): ?>
                    <tr><td colspan="7" class="py-10 text-center text-emerald-400 italic font-bold">Luar biasa! Seluruh santri telah hadir dan memindai presensi hari ini.</td></tr>
                  <?php else: ?>
                    <?php foreach ($tabTidakMasuk as $tm): ?>
                      <tr class="hover:bg-emerald-900/20 transition" id="row-tm-<?php echo htmlspecialchars($tm['nis']); ?>">
                        <td class="py-3 px-3 text-center">
                          <input type="checkbox" class="cb-tab-tidak-masuk" value="<?php echo htmlspecialchars($tm['nis']); ?>">
                        </td>
                        <td class="py-3 px-4 font-bold text-white">
                          <div><?php echo htmlspecialchars($tm['nama']); ?></div>
                          <span class="text-[10px] font-mono text-amber-400"><?php echo htmlspecialchars($tm['nis']); ?></span>
                        </td>
                        <td class="py-3 px-4 text-slate-300"><?php echo htmlspecialchars($tm['kelas']); ?></td>
                        <td class="py-3 px-4 font-mono text-slate-300 text-[11px]"><?php echo htmlspecialchars($tm['wa_wali'] ?: '-'); ?></td>
                        <td class="py-3 px-4">
                          <!-- 1-Click Status Changer (Alpa / Izin / Sakit) -->
                          <div class="flex items-center space-x-1" id="status-group-<?php echo htmlspecialchars($tm['nis']); ?>">
                            <button type="button" onclick="updateTidakMasukStatus('<?php echo htmlspecialchars($tm['nis']); ?>', 'Alpa', this)" class="btn-tm-alpa px-2.5 py-1 rounded-lg text-[10px] font-extrabold border transition <?php echo ($tm['status'] === 'Alpa' || $tm['status'] === 'Belum Scan (Alpa)') ? 'bg-rose-600 text-white border-rose-500' : 'bg-slate-800 text-slate-400 border-slate-700 hover:text-white'; ?>">
                              Alpa
                            </button>
                            <button type="button" onclick="updateTidakMasukStatus('<?php echo htmlspecialchars($tm['nis']); ?>', 'Izin', this)" class="btn-tm-izin px-2.5 py-1 rounded-lg text-[10px] font-extrabold border transition <?php echo ($tm['status'] === 'Izin') ? 'bg-amber-600 text-white border-amber-500' : 'bg-slate-800 text-slate-400 border-slate-700 hover:text-white'; ?>">
                              Izin
                            </button>
                            <button type="button" onclick="updateTidakMasukStatus('<?php echo htmlspecialchars($tm['nis']); ?>', 'Sakit', this)" class="btn-tm-sakit px-2.5 py-1 rounded-lg text-[10px] font-extrabold border transition <?php echo ($tm['status'] === 'Sakit') ? 'bg-blue-600 text-white border-blue-500' : 'bg-slate-800 text-slate-400 border-slate-700 hover:text-white'; ?>">
                              Sakit
                            </button>
                          </div>
                        </td>
                        <td class="py-3 px-4">
                          <?php $waSent = ($tm['wa_status'] ?? '') === 'Terkirim'; ?>
                          <span class="tm-wa-pill px-2.5 py-0.5 rounded-full text-[10px] font-bold border <?php echo $waSent ? 'bg-emerald-950 text-emerald-300 border-emerald-700/50' : 'bg-amber-950 text-amber-300 border-amber-700/50'; ?>">
                            <?php echo htmlspecialchars($tm['wa_status'] ?? 'Belum Terkirim'); ?>
                          </span>
                        </td>
                        <td class="py-3 px-4 text-center">
                          <button type="button" onclick="sendSingleWa('<?php echo htmlspecialchars($tm['nis']); ?>', 'tidak_masuk', this)" class="px-3 py-1.5 rounded-xl bg-rose-600/30 hover:bg-rose-600 text-rose-300 hover:text-white border border-rose-500/40 text-xs font-bold transition flex items-center space-x-1 mx-auto">
                            <i class="fab fa-whatsapp"></i>
                            <span>Kirim WA</span>
                          </button>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- ==================== CONTENT TAB 3: PULANG TEPAT WAKTU ==================== -->
        <div id="pane-tab-pulang" class="tab-pane <?php echo $activeLogTab === 'tab-pulang' ? '' : 'hidden'; ?>">
          <div class="glass-panel p-4 rounded-2xl border border-cyan-800/40 bg-[#041a14] mb-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center space-x-3 text-xs">
              <span class="text-slate-300">Total Pulang Tepat Waktu: <strong class="text-cyan-400"><?php echo count($tabPulang); ?> Santri</strong></span>
              <span class="text-slate-500">&bull;</span>
              <span class="text-slate-300">Belum Terkirim WA: <strong class="text-amber-400"><?php echo $pulangBelumWa; ?> Santri</strong></span>
            </div>
            <div class="flex items-center space-x-2">
              <button type="button" onclick="broadcastTab('pulang', <?php echo $pulangBelumWa; ?>)" class="px-4 py-2 rounded-xl bg-gradient-to-r from-cyan-600 to-teal-600 hover:from-cyan-500 hover:to-teal-500 text-white font-black text-xs shadow-lg shadow-cyan-900/40 flex items-center space-x-2 transition">
                <i class="fab fa-whatsapp text-sm"></i>
                <span>Kirim WA ke Semua (<?php echo $pulangBelumWa; ?>)</span>
              </button>
              <button type="button" onclick="broadcastSelected('pulang')" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs border border-slate-700 transition flex items-center space-x-1.5">
                <i class="fas fa-check-square"></i>
                <span>Kirim Terpilih</span>
              </button>
            </div>
          </div>

          <div class="glass-panel rounded-3xl border border-cyan-900/40 overflow-hidden bg-[#041a14] shadow-2xl">
            <div class="overflow-x-auto text-xs">
              <table class="w-full text-left border-collapse">
                <thead>
                  <tr class="bg-[#031510] border-b border-cyan-900/60 text-slate-400 uppercase text-[10px] font-bold">
                    <th class="py-3 px-3 text-center"><input type="checkbox" onchange="toggleSelectAll('tab-pulang', this.checked)"></th>
                    <th class="py-3 px-4">Santri &amp; NIS</th>
                    <th class="py-3 px-4">Kelas</th>
                    <th class="py-3 px-4">Jam Datang</th>
                    <th class="py-3 px-4">Jam Pulang</th>
                    <th class="py-3 px-4">Status Pulang</th>
                    <th class="py-3 px-4">Status WA</th>
                    <th class="py-3 px-4 text-center">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-emerald-950/60">
                  <?php if (empty($tabPulang)): ?>
                    <tr><td colspan="8" class="py-10 text-center text-slate-500 italic">Belum ada santri yang memindai kepulangan tepat waktu hari ini.</td></tr>
                  <?php else: ?>
                    <?php foreach ($tabPulang as $p): ?>
                      <tr class="hover:bg-emerald-900/20 transition">
                        <td class="py-3 px-3 text-center">
                          <input type="checkbox" class="cb-tab-pulang" value="<?php echo htmlspecialchars($p['santri_nis']); ?>">
                        </td>
                        <td class="py-3 px-4 font-bold text-white">
                          <div><?php echo htmlspecialchars($p['nama_santri']); ?></div>
                          <span class="text-[10px] font-mono text-amber-400"><?php echo htmlspecialchars($p['santri_nis']); ?></span>
                        </td>
                        <td class="py-3 px-4 text-slate-300"><?php echo htmlspecialchars($p['kelas']); ?></td>
                        <td class="py-3 px-4 font-mono text-slate-400"><?php echo htmlspecialchars($p['jam_datang']); ?> WIB</td>
                        <td class="py-3 px-4 font-mono font-bold text-cyan-400"><?php echo htmlspecialchars($p['jam_pulang']); ?> WIB</td>
                        <td class="py-3 px-4">
                          <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-cyan-950 text-cyan-300 border border-cyan-700/50">Tepat Waktu</span>
                        </td>
                        <td class="py-3 px-4">
                          <?php $waSent = ($p['wa_pulang_status'] ?? '') === 'Terkirim'; ?>
                          <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border <?php echo $waSent ? 'bg-emerald-950 text-emerald-300 border-emerald-700/50' : 'bg-amber-950 text-amber-300 border-amber-700/50'; ?>">
                            <?php echo htmlspecialchars($p['wa_pulang_status'] ?? 'Belum Terkirim'); ?>
                          </span>
                        </td>
                        <td class="py-3 px-4 text-center">
                          <button type="button" onclick="sendSingleWa('<?php echo htmlspecialchars($p['santri_nis']); ?>', 'pulang', this)" class="px-3 py-1.5 rounded-xl bg-cyan-600/30 hover:bg-cyan-600 text-cyan-300 hover:text-white border border-cyan-500/40 text-xs font-bold transition flex items-center space-x-1 mx-auto">
                            <i class="fab fa-whatsapp"></i>
                            <span>Kirim WA</span>
                          </button>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- ==================== CONTENT TAB 4: PULANG TELAT ==================== -->
        <div id="pane-tab-pulang-telat" class="tab-pane <?php echo $activeLogTab === 'tab-pulang-telat' ? '' : 'hidden'; ?>">
          <div class="glass-panel p-4 rounded-2xl border border-amber-800/40 bg-[#041a14] mb-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center space-x-3 text-xs">
              <span class="text-slate-300">Total Pulang Telat: <strong class="text-amber-400"><?php echo count($tabPulangTelat); ?> Santri</strong></span>
              <span class="text-slate-500">&bull;</span>
              <span class="text-slate-300">Belum Terkirim WA: <strong class="text-amber-400"><?php echo $pulangTelatBelumWa; ?> Santri</strong></span>
            </div>
            <div class="flex items-center space-x-2">
              <button type="button" onclick="broadcastTab('pulang_telat', <?php echo $pulangTelatBelumWa; ?>)" class="px-4 py-2 rounded-xl bg-gradient-to-r from-amber-600 to-rose-600 hover:from-amber-500 hover:to-rose-500 text-white font-black text-xs shadow-lg shadow-amber-900/40 flex items-center space-x-2 transition">
                <i class="fab fa-whatsapp text-sm"></i>
                <span>Kirim WA ke Semua (<?php echo $pulangTelatBelumWa; ?>)</span>
              </button>
              <button type="button" onclick="broadcastSelected('pulang_telat')" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs border border-slate-700 transition flex items-center space-x-1.5">
                <i class="fas fa-check-square"></i>
                <span>Kirim Terpilih</span>
              </button>
            </div>
          </div>

          <div class="glass-panel rounded-3xl border border-amber-900/40 overflow-hidden bg-[#041a14] shadow-2xl">
            <div class="overflow-x-auto text-xs">
              <table class="w-full text-left border-collapse">
                <thead>
                  <tr class="bg-[#031510] border-b border-amber-900/60 text-slate-400 uppercase text-[10px] font-bold">
                    <th class="py-3 px-3 text-center"><input type="checkbox" onchange="toggleSelectAll('tab-pulang-telat', this.checked)"></th>
                    <th class="py-3 px-4">Santri &amp; NIS</th>
                    <th class="py-3 px-4">Kelas</th>
                    <th class="py-3 px-4">Jam Datang</th>
                    <th class="py-3 px-4">Jam Pulang</th>
                    <th class="py-3 px-4">Status Pulang</th>
                    <th class="py-3 px-4">Status WA</th>
                    <th class="py-3 px-4 text-center">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-emerald-950/60">
                  <?php if (empty($tabPulangTelat)): ?>
                    <tr><td colspan="8" class="py-10 text-center text-slate-500 italic">Tidak ada santri yang tercatat pulang telat hari ini.</td></tr>
                  <?php else: ?>
                    <?php foreach ($tabPulangTelat as $pt): ?>
                      <tr class="hover:bg-emerald-900/20 transition">
                        <td class="py-3 px-3 text-center">
                          <input type="checkbox" class="cb-tab-pulang-telat" value="<?php echo htmlspecialchars($pt['santri_nis']); ?>">
                        </td>
                        <td class="py-3 px-4 font-bold text-white">
                          <div><?php echo htmlspecialchars($pt['nama_santri']); ?></div>
                          <span class="text-[10px] font-mono text-amber-400"><?php echo htmlspecialchars($pt['santri_nis']); ?></span>
                        </td>
                        <td class="py-3 px-4 text-slate-300"><?php echo htmlspecialchars($pt['kelas']); ?></td>
                        <td class="py-3 px-4 font-mono text-slate-400"><?php echo htmlspecialchars($pt['jam_datang']); ?> WIB</td>
                        <td class="py-3 px-4 font-mono font-bold text-amber-400"><?php echo htmlspecialchars($pt['jam_pulang']); ?> WIB</td>
                        <td class="py-3 px-4">
                          <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-950 text-amber-300 border border-amber-700/50">Pulang Telat</span>
                        </td>
                        <td class="py-3 px-4">
                          <?php $waSent = ($pt['wa_pulang_status'] ?? '') === 'Terkirim'; ?>
                          <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border <?php echo $waSent ? 'bg-emerald-950 text-emerald-300 border-emerald-700/50' : 'bg-amber-950 text-amber-300 border-amber-700/50'; ?>">
                            <?php echo htmlspecialchars($pt['wa_pulang_status'] ?? 'Belum Terkirim'); ?>
                          </span>
                        </td>
                        <td class="py-3 px-4 text-center">
                          <button type="button" onclick="sendSingleWa('<?php echo htmlspecialchars($pt['santri_nis']); ?>', 'pulang_telat', this)" class="px-3 py-1.5 rounded-xl bg-amber-600/30 hover:bg-amber-600 text-amber-300 hover:text-white border border-amber-500/40 text-xs font-bold transition flex items-center space-x-1 mx-auto">
                            <i class="fab fa-whatsapp"></i>
                            <span>Kirim WA</span>
                          </button>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- ==================== CONTENT TAB 5: LAPORAN / REKAP KEHADIRAN SISWA ==================== -->
        <div id="pane-tab-rekap" class="tab-pane <?php echo $activeLogTab === 'tab-rekap' ? '' : 'hidden'; ?>">
          <?php
            $namaBulanRekap = [
                '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
                '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
                '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
            ];
            $labelPeriodeRekap = ($r_bln === 'all') ? ('Semua Bulan ' . ($r_thn === 'all' ? '' : $r_thn)) : (($namaBulanRekap[$r_bln] ?? $r_bln) . ' ' . $r_thn);
            $sumMasuk = array_sum(array_column($rekapSantriList, 'total_masuk'));
            $sumTepat = array_sum(array_column($rekapSantriList, 'tepat_waktu'));
            $sumTelat = array_sum(array_column($rekapSantriList, 'terlambat'));
            $sumIzinSakit = array_sum(array_column($rekapSantriList, 'izin')) + array_sum(array_column($rekapSantriList, 'sakit'));
            $sumAlpa = array_sum(array_column($rekapSantriList, 'alpa'));
          ?>

          <!-- Print Header Khusus Laporan Rekap -->
          <div class="print-only hidden mb-4 text-black">
            <div style="border-bottom: 3px double #000; padding-bottom: 8px; margin-bottom: 12px; text-align: center;">
              <div style="font-size: 11pt; font-weight: bold;">YAYASAN MIFTAHUL ARIFIN - PATOKAN BANTARAN PROBOLINGGO</div>
              <div style="font-size: 14pt; font-weight: 900; margin: 2px 0;">LAPORAN REKAPITULASI PRESENSI GERBANG SISWA</div>
              <div style="font-size: 9pt;">Periode: <?php echo htmlspecialchars($labelPeriodeRekap); ?><?php echo $r_kelas ? ' &bull; Filter: ' . htmlspecialchars($r_kelas) : ''; ?></div>
            </div>
          </div>

          <!-- Filter Periode & Pencarian -->
          <form method="GET" action="index.php" class="no-print glass-panel p-4 rounded-2xl border border-purple-800/40 bg-[#041a14] mb-4 flex flex-wrap items-center gap-3 text-xs">
            <input type="hidden" name="menu" value="log_piket">
            <input type="hidden" name="tab" value="tab-rekap">
            <div>
              <select name="r_bln" class="bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-bold">
                <option value="all" <?php echo $r_bln === 'all' ? 'selected' : ''; ?>>Semua Bulan</option>
                <?php foreach ($namaBulanRekap as $kBln => $vBln): ?>
                  <option value="<?php echo $kBln; ?>" <?php echo $r_bln === $kBln ? 'selected' : ''; ?>><?php echo $vBln; ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <select name="r_thn" class="bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono font-bold">
                <option value="all" <?php echo $r_thn === 'all' ? 'selected' : ''; ?>>Semua Tahun</option>
                <?php for ($y = (int)date('Y') - 1; $y <= (int)date('Y') + 1; $y++): ?>
                  <option value="<?php echo $y; ?>" <?php echo (string)$r_thn === (string)$y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                <?php endfor; ?>
              </select>
            </div>
            <div>
              <select name="r_kelas" class="bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                <option value="">Semua Jenjang / Kelas</option>
                <option value="SMP" <?php echo $r_kelas === 'SMP' ? 'selected' : ''; ?>>Semua SMP</option>
                <option value="SMA" <?php echo $r_kelas === 'SMA' ? 'selected' : ''; ?>>Semua SMA</option>
                <?php foreach (['SMP Kelas 7', 'SMP Kelas 8', 'SMP Kelas 9', 'SMA Kelas 10', 'SMA Kelas 11', 'SMA Kelas 12'] as $rk): ?>
                  <option value="<?php echo $rk; ?>" <?php echo $r_kelas === $rk ? 'selected' : ''; ?>><?php echo $rk; ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="flex-1 min-w-[160px]">
              <input type="text" name="r_q" value="<?php echo htmlspecialchars($r_q); ?>" placeholder="Cari nama atau NIS siswa..." class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-purple-400">
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold transition">
              <i class="fas fa-filter mr-1"></i> Tampilkan
            </button>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-black transition flex items-center space-x-1.5">
              <i class="fas fa-print"></i>
              <span>Cetak Rekap</span>
            </button>
          </form>

          <!-- Kartu Ringkasan Periode -->
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4 text-xs">
            <div class="p-3.5 rounded-2xl bg-[#041a14] border border-emerald-800/50">
              <div class="text-[10px] text-slate-400 font-bold uppercase">Total Masuk (<?php echo htmlspecialchars($labelPeriodeRekap); ?>)</div>
              <div class="text-lg font-black text-emerald-400 mt-0.5"><?php echo $sumMasuk; ?>x <span class="text-[10px] font-normal text-slate-400">(<?php echo $sumTepat; ?> tepat waktu)</span></div>
            </div>
            <div class="p-3.5 rounded-2xl bg-[#041a14] border border-amber-800/50">
              <div class="text-[10px] text-slate-400 font-bold uppercase">Total Terlambat</div>
              <div class="text-lg font-black text-amber-400 mt-0.5"><?php echo $sumTelat; ?>x</div>
            </div>
            <div class="p-3.5 rounded-2xl bg-[#041a14] border border-cyan-800/50">
              <div class="text-[10px] text-slate-400 font-bold uppercase">Total Izin / Sakit</div>
              <div class="text-lg font-black text-cyan-400 mt-0.5"><?php echo $sumIzinSakit; ?>x</div>
            </div>
            <div class="p-3.5 rounded-2xl bg-[#041a14] border border-rose-800/50">
              <div class="text-[10px] text-slate-400 font-bold uppercase">Total Alpa</div>
              <div class="text-lg font-black text-rose-400 mt-0.5"><?php echo $sumAlpa; ?>x</div>
            </div>
          </div>

          <!-- Tabel Rekap Per Siswa -->
          <div class="glass-panel rounded-3xl border border-emerald-900/60 overflow-hidden bg-[#041a14] shadow-2xl">
            <div class="overflow-x-auto text-xs">
              <table class="w-full text-left border-collapse">
                <thead>
                  <tr class="bg-[#031510] border-b border-emerald-900/70 text-slate-400 uppercase text-[10px] font-bold">
                    <th class="py-3 px-4">No</th>
                    <th class="py-3 px-4">Nama Siswa &amp; NIS</th>
                    <th class="py-3 px-4">Kelas</th>
                    <th class="py-3 px-4 text-center">Total Masuk</th>
                    <th class="py-3 px-4 text-center">Tepat Waktu</th>
                    <th class="py-3 px-4 text-center">Terlambat</th>
                    <th class="py-3 px-4 text-center">Izin / Sakit</th>
                    <th class="py-3 px-4 text-center">Alpa</th>
                    <th class="py-3 px-4 text-center">Total Pulang</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-emerald-950/60">
                  <?php if (empty($rekapSantriList)): ?>
                    <tr><td colspan="9" class="py-8 text-center text-slate-400 italic">Tidak ada data siswa sesuai filter.</td></tr>
                  <?php else: ?>
                    <?php foreach ($rekapSantriList as $idxRek => $rk): ?>
                      <tr class="hover:bg-emerald-900/20 transition">
                        <td class="py-3 px-4 font-mono text-slate-400"><?php echo $idxRek + 1; ?></td>
                        <td class="py-3 px-4 font-bold text-white">
                          <div><?php echo htmlspecialchars($rk['nama']); ?></div>
                          <span class="text-[10px] font-mono text-amber-400"><?php echo htmlspecialchars($rk['nis']); ?></span>
                        </td>
                        <td class="py-3 px-4 text-slate-300"><?php echo htmlspecialchars($rk['kelas']); ?></td>
                        <td class="py-3 px-4 text-center">
                          <span class="px-2.5 py-1 rounded-full text-[11px] font-black bg-emerald-500/20 text-emerald-300 border border-emerald-500/40">
                            <?php echo $rk['total_masuk']; ?>x
                          </span>
                        </td>
                        <td class="py-3 px-4 text-center font-mono font-bold text-emerald-400"><?php echo $rk['tepat_waktu']; ?>x</td>
                        <td class="py-3 px-4 text-center">
                          <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?php echo $rk['terlambat'] > 0 ? 'bg-amber-500/20 text-amber-300 border border-amber-500/40' : 'text-slate-500'; ?>">
                            <?php echo $rk['terlambat']; ?>x
                          </span>
                        </td>
                        <td class="py-3 px-4 text-center font-mono text-cyan-300"><?php echo $rk['izin'] + $rk['sakit']; ?>x</td>
                        <td class="py-3 px-4 text-center">
                          <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?php echo $rk['alpa'] > 0 ? 'bg-rose-500/20 text-rose-300 border border-rose-500/40' : 'text-slate-500'; ?>">
                            <?php echo $rk['alpa']; ?>x
                          </span>
                        </td>
                        <td class="py-3 px-4 text-center font-mono text-slate-300">
                          <?php echo $rk['total_pulang']; ?>x
                          <?php if ($rk['pulang_telat'] > 0): ?>
                            <span class="block text-[9px] text-amber-400">(<?php echo $rk['pulang_telat']; ?> telat)</span>
                          <?php endif; ?>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- ==================== MODAL BROADCAST PROGRESS & LOG ==================== -->
        <div id="modal-broadcast-progress" class="hidden fixed inset-0 z-50 bg-black/80 flex items-center justify-center p-4">
          <div class="glass-panel w-full max-w-lg rounded-3xl p-6 border border-emerald-500/40 bg-[#041d16] text-xs shadow-2xl">
            <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60 mb-4">
              <h3 class="text-sm font-black text-white flex items-center space-x-2">
                <i class="fab fa-whatsapp text-emerald-400"></i>
                <span id="broadcast-modal-title">Mengirim Pesan WhatsApp Massal...</span>
              </h3>
              <button id="broadcast-close-btn" onclick="closeBroadcastModal()" disabled class="text-slate-500 cursor-not-allowed"><i class="fas fa-times"></i></button>
            </div>

            <div class="space-y-4">
              <!-- Baris Counter & Status -->
              <div class="flex items-center justify-between text-xs">
                <span id="broadcast-status-text" class="text-slate-300 font-bold">Memulai antrean pengiriman...</span>
                <span id="broadcast-counter" class="font-mono font-black text-emerald-400">0 / 0</span>
              </div>

              <!-- Animated Progress Bar -->
              <div class="w-full bg-[#031510] rounded-full h-3.5 overflow-hidden border border-emerald-900/70 p-0.5">
                <div id="broadcast-progress-bar" class="bg-gradient-to-r from-emerald-500 to-teal-400 h-full rounded-full transition-all duration-300" style="width: 0%"></div>
              </div>

              <!-- Jeda Anti-Banned Notice -->
              <div class="p-2.5 rounded-xl bg-[#031510] border border-emerald-900/60 flex items-center space-x-2 text-[11px] text-slate-400">
                <i class="fas fa-shield-alt text-amber-400"></i>
                <span>Jeda aman 1 detik diterapkan antar pesan untuk melindungi nomor WA dari pemblokiran.</span>
              </div>

              <!-- Live Log Output Box -->
              <div class="p-3 rounded-2xl bg-black/60 border border-emerald-950 font-mono text-[11px] space-y-1.5 max-h-48 overflow-y-auto" id="broadcast-log-box">
                <div class="text-slate-500 italic">Log pengiriman WhatsApp akan tampil di sini...</div>
              </div>

              <div class="flex items-center justify-end pt-2">
                <button type="button" id="broadcast-finish-btn" onclick="closeBroadcastModal()" disabled class="px-5 py-2.5 rounded-xl bg-slate-800 text-slate-500 font-bold text-xs cursor-not-allowed">
                  Tutup
                </button>
              </div>
            </div>
          </div>
        </div>
        <?php endif; ?>

<?php elseif ($menu === 'monitoring_presensi'): ?>
        <div class="mb-6">
          <h2 class="text-xl sm:text-2xl font-black text-white flex items-center space-x-2">
            <span class="w-10 h-10 rounded-xl bg-emerald-600/30 text-emerald-400 flex items-center justify-center">
              <i class="fas fa-door-open"></i>
            </span>
            <span>Monitoring Presensi Gerbang Eksekutif (Real-Time)</span>
          </h2>
          <p class="text-xs text-slate-400 mt-1">Pantauan kedisiplinan dan data kehadiran santri langsung dari gerbang pondok.</p>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6 text-center">
          <div class="glass-panel p-4 rounded-2xl border border-emerald-800/40 bg-[#06241c]">
            <span class="text-[10px] text-slate-400 uppercase font-bold block">Santri Scan Datang</span>
            <div class="text-3xl font-black text-emerald-400 mt-1"><?php echo $totalScanDatang; ?></div>
          </div>
          <div class="glass-panel p-4 rounded-2xl border border-emerald-800/40 bg-[#06241c]">
            <span class="text-[10px] text-slate-400 uppercase font-bold block">Santri Scan Pulang</span>
            <div class="text-3xl font-black text-cyan-400 mt-1"><?php echo $totalScanPulang; ?></div>
          </div>
          <div class="glass-panel p-4 rounded-2xl border border-emerald-800/40 bg-[#06241c]">
            <span class="text-[10px] text-slate-400 uppercase font-bold block">Santri Alpa</span>
            <div class="text-3xl font-black text-rose-400 mt-1"><?php echo $totalScanAlpa; ?></div>
          </div>
          <div class="glass-panel p-4 rounded-2xl border border-emerald-800/40 bg-[#06241c]">
            <span class="text-[10px] text-slate-400 uppercase font-bold block">Tingkat Kehadiran</span>
            <div class="text-3xl font-black text-amber-400 mt-1">
              <?php echo $totalSantri > 0 ? round(($totalScanDatang / $totalSantri) * 100) : 0; ?>%
            </div>
          </div>
        </div>

        <div class="glass-panel rounded-3xl border border-emerald-900/60 overflow-hidden bg-[#041a14] shadow-2xl">
          <div class="overflow-x-auto text-xs">
            <table class="w-full text-left border-collapse">
              <thead>
                <tr class="bg-[#031510] border-b border-emerald-900/70 text-slate-400 uppercase text-[10px] font-bold">
                  <th class="py-3 px-4">Santri</th>
                  <th class="py-3 px-4">Waktu Datang</th>
                  <th class="py-3 px-4">Waktu Pulang</th>
                  <th class="py-3 px-4">Status</th>
                  <th class="py-3 px-4">Pemberitahuan Orang Tua</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-emerald-950/60">
                <?php if (empty($scanToday)): ?>
                  <tr><td colspan="5" class="py-6 text-center text-slate-400 italic">Belum ada scan hari ini.</td></tr>
                <?php else: ?>
                  <?php foreach ($scanToday as $sc): ?>
                    <tr class="hover:bg-emerald-900/20 transition">
                      <td class="py-3 px-4 font-bold text-white"><?php echo htmlspecialchars($sc['nama_santri'] ?? ''); ?></td>
                      <td class="py-3 px-4 text-emerald-400 font-mono"><?php echo htmlspecialchars($sc['jam_masuk'] ?? '-'); ?></td>
                      <td class="py-3 px-4 text-cyan-400 font-mono"><?php echo htmlspecialchars($sc['jam_pulang'] ?? '-'); ?></td>
                      <td class="py-3 px-4"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-950 text-emerald-300"><?php echo htmlspecialchars($sc['status_masuk'] ?? 'Hadir'); ?></span></td>
                      <td class="py-3 px-4 text-slate-300 font-mono text-[11px]"><?php echo htmlspecialchars($sc['wa_masuk_status'] ?? '-'); ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      <!-- ========================================================================= -->
      <!-- VIEW: KEUANGAN & SPP MULTI-UNIT                                           -->
      <!-- ========================================================================= -->

<?php endif; ?>
<script>
    function openEditJadwalPiketModal(hari, p1, p2, ket) {
      document.getElementById('modal-hari-title').innerText = hari;
      document.getElementById('modal-hari-input').value = hari;
      document.getElementById('modal-petugas1').value = p1;
      document.getElementById('modal-petugas2').value = p2;
      document.getElementById('modal-keterangan').value = ket;
      document.getElementById('piket-modal-error').classList.add('hidden');
      document.getElementById('modal-edit-jadwal-piket').classList.remove('hidden');
    }

    function validatePiketOfficers(e) {
      const p1 = document.getElementById('modal-petugas1').value.trim();
      const p2 = document.getElementById('modal-petugas2').value.trim();
      const errBox = document.getElementById('piket-modal-error');

      if (!p1) {
        e.preventDefault();
        errBox.innerText = 'Petugas Piket 1 wajib dipilih!';
        errBox.classList.remove('hidden');
        return false;
      }
      if (p2 && p1 === p2) {
        e.preventDefault();
        errBox.innerText = 'Validasi Gagal: Petugas 1 dan Petugas 2 tidak boleh orang yang sama!';
        errBox.classList.remove('hidden');
        return false;
      }
      return true;
    }

    function validateAddPiketOfficers(e) {
      const p1 = document.getElementById('add-petugas1').value.trim();
      const p2 = document.getElementById('add-petugas2').value.trim();
      const errBox = document.getElementById('add-piket-modal-error');

      if (!p1) {
        e.preventDefault();
        errBox.innerText = 'Petugas Piket 1 wajib dipilih!';
        errBox.classList.remove('hidden');
        return false;
      }
      if (p2 && p1 === p2) {
        e.preventDefault();
        errBox.innerText = 'Validasi Gagal: Petugas 1 dan Petugas 2 tidak boleh orang yang sama!';
        errBox.classList.remove('hidden');
        return false;
      }
      return true;
    }

    // ==================== 2. WEB AUDIO API SYNTHESIZER (BEEP SOUND) ====================
    let audioCtx = null;
    function getAudioContext() {
      if (!audioCtx) {
        const AudioContext = window.AudioContext || window.webkitAudioContext;
        if (AudioContext) {
          audioCtx = new AudioContext();
        }
      }
      if (audioCtx && audioCtx.state === 'suspended') {
        audioCtx.resume();
      }
      return audioCtx;
    }

    function playSuccessBeep() {
      try {
        const ctx = getAudioContext();
        if (!ctx) return;
        const now = ctx.currentTime;
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);
        
        // Two rising chimes (587Hz to 880Hz)
        osc.type = 'sine';
        osc.frequency.setValueAtTime(587.33, now);
        osc.frequency.setValueAtTime(880, now + 0.1);
        gain.gain.setValueAtTime(0.25, now);
        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.35);
        osc.start(now);
        osc.stop(now + 0.35);
      } catch (e) {
        console.warn('Audio synth error:', e);
      }
    }

    // ==================== 2.5 SUARA TEKS UCAPAN MANUSIA (TEXT-TO-SPEECH) ====================
    function speakVoice(text) {
      try {
        if ('speechSynthesis' in window) {
          window.speechSynthesis.cancel(); // Hentikan suara sebelumnya jika ada
          const utterance = new SpeechSynthesisUtterance(text);
          utterance.lang = 'id-ID'; // Bahasa Indonesia
          utterance.rate = 1.0;
          utterance.pitch = 1.1;
          window.speechSynthesis.speak(utterance);
        }
      } catch (err) {
        console.warn('Speech synthesis error:', err);
      }
    }

    function playErrorBeep() {
      try {
        const ctx = getAudioContext();
        if (!ctx) return;
        const now = ctx.currentTime;
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);
        
        // Low warning buzz (300Hz to 200Hz)
        osc.type = 'sawtooth';
        osc.frequency.setValueAtTime(320, now);
        osc.frequency.exponentialRampToValueAtTime(180, now + 0.3);
        gain.gain.setValueAtTime(0.3, now);
        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.35);
        osc.start(now);
        osc.stop(now + 0.35);
      } catch (e) {
        console.warn('Audio synth error:', e);
      }
    }

    // ==================== 2.5 SUARA TEKS UCAPAN MANUSIA (TEXT-TO-SPEECH) ====================
    function speakVoice(text) {
      try {
        if ('speechSynthesis' in window) {
          window.speechSynthesis.cancel(); // Hentikan suara sebelumnya jika ada
          const utterance = new SpeechSynthesisUtterance(text);
          utterance.lang = 'id-ID'; // Bahasa Indonesia
          utterance.rate = 1.0;
          utterance.pitch = 1.1;
          window.speechSynthesis.speak(utterance);
        }
      } catch (err) {
        console.warn('Speech synthesis error:', err);
      }
    }

    // ==================== 3. LIVE SCANNER ENGINE (Html5Qrcode Instance) ====================
    <?php if ($menu === 'scanner_piket' && (!$guruNotScheduled)): ?>
      let html5Qr = null;
      let availableCameras = [];
      let currentCameraIdx = 0;
      let isCoolingDown = false;
      let isAutoWa = true;

      // Load saved WA Toggle
      const savedWaPref = localStorage.getItem('mifa_scan_auto_wa');
      if (savedWaPref !== null) {
        isAutoWa = (savedWaPref === '1');
      }

      function toggleWaSetting(checked) {
        isAutoWa = checked;
        localStorage.setItem('mifa_scan_auto_wa', checked ? '1' : '0');
      }

      function toggleManualInput() {
        const box = document.getElementById('emergency-manual-box');
        if (box) {
          box.classList.toggle('hidden');
          if (!box.classList.contains('hidden')) {
            document.getElementById('manual-nis-input').focus();
          }
        }
      }

      function showToast(status, title, desc, waStatus, time) {
        const box = document.getElementById('scan-toast-box');
        const iconWrapper = document.getElementById('toast-icon-wrapper');
        const titleEl = document.getElementById('toast-title');
        const timeEl = document.getElementById('toast-time');
        const descEl = document.getElementById('toast-desc');
        const waPill = document.getElementById('toast-wa-pill');

        if (!box) return;

        timeEl.innerText = time || new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB';
        titleEl.innerText = title;
        descEl.innerText = desc;

        if (status === 'success') {
          box.className = 'mt-4 p-4 rounded-2xl text-xs shadow-2xl transition-all duration-300 bg-[#06291e] border-2 border-emerald-500 text-white block';
          iconWrapper.className = 'w-9 h-9 rounded-xl flex items-center justify-center text-lg shrink-0 bg-emerald-500/20 text-emerald-400 border border-emerald-500/40';
          iconWrapper.innerHTML = '<i class="fas fa-check-circle"></i>';
        } else if (status === 'warning') {
          box.className = 'mt-4 p-4 rounded-2xl text-xs shadow-2xl transition-all duration-300 bg-[#291e06] border-2 border-amber-500 text-white block';
          iconWrapper.className = 'w-9 h-9 rounded-xl flex items-center justify-center text-lg shrink-0 bg-amber-500/20 text-amber-400 border border-amber-500/40';
          iconWrapper.innerHTML = '<i class="fas fa-exclamation-circle"></i>';
        } else {
          box.className = 'mt-4 p-4 rounded-2xl text-xs shadow-2xl transition-all duration-300 bg-[#2b0808] border-2 border-rose-500 text-white block';
          iconWrapper.className = 'w-9 h-9 rounded-xl flex items-center justify-center text-lg shrink-0 bg-rose-500/20 text-rose-400 border border-rose-500/40';
          iconWrapper.innerHTML = '<i class="fas fa-times-circle"></i>';
        }

        if (waStatus) {
          waPill.className = 'mt-2 inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold ' + 
            (waStatus.includes('Terkirim') ? 'bg-emerald-950 text-emerald-300 border border-emerald-600/50' : 'bg-amber-950 text-amber-300 border border-amber-600/50');
          waPill.innerHTML = '<i class="fab fa-whatsapp"></i><span>' + waStatus + '</span>';
          waPill.classList.remove('hidden');
        } else {
          waPill.classList.add('hidden');
        }
      }

      function addRecentScanItem(santriNama, nis, kelas, jam, tipe, status, waStatus, id) {
        const container = document.getElementById('recent-scans-container');
        const placeholder = document.getElementById('no-scan-placeholder');
        if (placeholder) placeholder.remove();

        const item = document.createElement('div');
        item.className = 'p-3 rounded-2xl bg-[#031510] border border-emerald-900/60 flex items-center justify-between animate-fade-in group';

        const isAdmin = <?php echo json_encode($userRole === 'admin'); ?>;
        let adminActionHtml = '';
        if (isAdmin && id) {
          const scanObj = {
            id: id,
            nama_santri: santriNama,
            santri_nis: nis,
            kelas: kelas,
            jam_datang: tipe === 'DATANG' ? jam : '',
            status_masuk: status || 'Tepat Waktu',
            jam_pulang: tipe === 'PULANG' ? jam : '',
            status_pulang: tipe === 'PULANG' ? 'Pulang' : ''
          };
          const jsonStr = JSON.stringify(scanObj).replace(/"/g, '&quot;');
          adminActionHtml = `
            <div class="flex items-center space-x-1 pl-2 border-l border-emerald-900/60">
              <button type="button" onclick="openModalEditScan(${jsonStr})" class="w-7 h-7 rounded-lg bg-cyan-950/80 hover:bg-cyan-900 border border-cyan-700/60 text-cyan-300 flex items-center justify-center transition shadow text-xs" title="Edit Presensi (Khusus Admin)">
                <i class="fas fa-pencil-alt text-[10px]"></i>
              </button>
              <form method="POST" onsubmit="return confirm('Hapus riwayat presensi santri ini?')" class="inline m-0 p-0">
                <input type="hidden" name="action" value="delete_absen_gerbang">
                <input type="hidden" name="id" value="${id}">
                <button type="submit" class="w-7 h-7 rounded-lg bg-rose-950/80 hover:bg-rose-900 border border-rose-700/60 text-rose-300 flex items-center justify-center transition shadow text-xs" title="Hapus Presensi (Khusus Admin)">
                  <i class="fas fa-trash-alt text-[10px]"></i>
                </button>
              </form>
            </div>
          `;
        }

        item.innerHTML = `
          <div class="min-w-0 pr-2">
            <div class="font-bold text-white text-xs truncate">${santriNama}</div>
            <div class="text-[10px] text-slate-400 font-mono mt-0.5">NIS: ${nis} &bull; Kelas: ${kelas}</div>
          </div>
          <div class="text-right flex items-center space-x-2 shrink-0">
            <div>
              <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider ${tipe === 'PULANG' ? 'bg-cyan-500/20 text-cyan-300 border border-cyan-500/40' : 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40'}">
                ${tipe} (${jam})
              </span>
              <span class="text-[9px] block text-slate-400 mt-1 font-mono">WA: ${waStatus}</span>
            </div>
            ${adminActionHtml}
          </div>
        `;
        if (container.firstChild) {
          container.insertBefore(item, container.firstChild);
        } else {
          container.appendChild(item);
        }
      }

      function handleDecodedQr(qrText) {
        if (isCoolingDown) return;
        isCoolingDown = true;

        // Tampilkan cooldown indicator
        const badge = document.getElementById('cooldown-badge');
        if (badge) badge.classList.remove('hidden');

        playSuccessBeep();

        // Kirim request presensi otomatis via AJAX
        fetch('index.php?menu=scanner_piket&ajax=scan_qr', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: new URLSearchParams({
            nis: qrText.trim(),
            send_wa: isAutoWa ? '1' : '0'
          })
        })
        .then(res => res.json())
        .then(data => {
          if (data.success) {
            const santri = data.santri || {};
            const kelas = santri.sekolah_formal || santri.kelas_madin || 'Santri';
            const waStat = data.wa_sent ? 'WhatsApp Terkirim' : (isAutoWa ? 'WhatsApp Gagal / Nomor Kosong' : 'WhatsApp Nonaktif');
            
            speakVoice(`Terima kasih, ${santri.nama || 'Santri'}.`);
            showToast('success', `${data.tipe}: ${santri.nama || qrText}`, data.message, waStat, data.jam + ' WIB');
            addRecentScanItem(santri.nama || qrText, santri.nis || qrText, kelas, data.jam, data.tipe, data.status, waStat, data.id || (data.record && data.record.id));
          } else {
            playErrorBeep();
            speakVoice('Presensi tidak valid.');
            const sName = (data.santri && data.santri.nama) ? data.santri.nama : qrText;
            showToast('warning', `Presensi Ditolak (${sName})`, data.message, null);
          }
        })
        .catch(err => {
          playErrorBeep();
          showToast('error', 'Kesalahan Sistem', 'Gagal memproses data QR dari server: ' + err.message, null);
        })
        .finally(() => {
          // Jeda pengaman 3 detik sebelum dapat membaca QR berikutnya
          setTimeout(() => {
            isCoolingDown = false;
            if (badge) badge.classList.add('hidden');
          }, 3000);
        });
      }

      function processManualNis() {
        const input = document.getElementById('manual-nis-input');
        const val = input.value.trim();
        if (!val) {
          alert('Silakan masukkan NIS santri terlebih dahulu.');
          return;
        }
        handleDecodedQr(val);
        input.value = '';
      }

      function startCamera(cameraIdOrConfig) {
        if (!html5Qr) {
          html5Qr = new Html5Qrcode("qr-reader");
        }

        const config = {
          fps: 15,
          qrbox: { width: 250, height: 250 },
          aspectRatio: 1.0
        };

        const target = cameraIdOrConfig || { facingMode: "environment" };

        html5Qr.start(
          target,
          config,
          (decodedText, decodedResult) => {
            console.log("QR Matched:", decodedText);
            handleDecodedQr(decodedText);
          },
          (error) => {
            // Stream scanning silent frame
          }
        ).catch(err => {
          console.warn("Camera start failed on target:", target, err);
          // Fallback to any available camera ID if environment fails
          if (availableCameras.length > 0) {
            html5Qr.start(availableCameras[0].id, config, handleDecodedQr, () => {})
              .catch(e => console.error("Fallback camera failed:", e));
          }
        });
      }

      function switchCamera() {
        if (!html5Qr || availableCameras.length <= 1) {
          alert('Hanya 1 kamera yang terdeteksi pada perangkat ini.');
          return;
        }
        currentCameraIdx = (currentCameraIdx + 1) % availableCameras.length;
        const nextCam = availableCameras[currentCameraIdx];

        html5Qr.stop().then(() => {
          startCamera(nextCam.id);
        }).catch(err => console.error("Error stopping camera:", err));
      }

      // ==================== 3.1. AUTO-POLLING ESP32 RFID RC522 (1 DETIK) ====================
      let lastRfidTapTimestamp = Math.floor(Date.now() / 1000) - 2;
      let isRfidPollingActive = true;

      function pollRfidEvents() {
        if (!isRfidPollingActive) return;
        fetch('../api_rfid.php?action=check_latest_scan&since=' + encodeURIComponent(lastRfidTapTimestamp))
          .then(res => res.json())
          .then(res => {
            if (res && res.success && res.has_new && res.data) {
              const ev = res.data;
              if (ev.timestamp && ev.timestamp > lastRfidTapTimestamp) {
                lastRfidTapTimestamp = ev.timestamp;
                const santri = ev.santri || {};
                const sNama = santri.nama || ('Santri (UID ' + (ev.uid || '') + ')');
                const sNis = santri.nis || '-';
                const sKelas = santri.sekolah_formal || santri.kelas_madin || 'Santri';
                const tipe = ev.tipe || ev.code || 'RFID';
                const jam = ev.jam || new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
                const waStat = ev.wa_sent ? 'WhatsApp Terkirim' : (ev.pesan_wa ? 'WhatsApp Gagal/Nonaktif' : 'WhatsApp -');

                if (ev.success) {
                  playSuccessBeep();
                  speakVoice(`Terima kasih, ${sNama}.`);
                  showToast('success', `[RFID ESP32] ${tipe}: ${sNama}`, ev.message, waStat, jam + ' WIB');
                  addRecentScanItem(sNama, sNis, sKelas, jam, tipe, 'HADIR', waStat, ev.id || (ev.data && ev.data.id));
                } else {
                  playErrorBeep();
                  speakVoice('Kartu tidak terdaftar.');
                  showToast('warning', `[RFID ESP32] Presensi Ditolak (${sNama})`, ev.message || 'Kartu RFID belum terdaftar atau scan ditolak sistem.', null, jam + ' WIB');
                }
              }
            }
          })
          .catch(err => {
            // silent network retry
          });
      }

      // Mulai polling RFID setiap 1000 ms (1 detik)
      setInterval(pollRfidEvents, 1000);

      document.addEventListener('DOMContentLoaded', function () {
        // Init WA Toggle state
        const toggleEl = document.getElementById('toggle-wa-scan');
        if (toggleEl) {
          toggleEl.checked = isAutoWa;
        }

        // Auto-start camera live scan directly without library clutter
        Html5Qrcode.getCameras().then(cameras => {
          availableCameras = cameras || [];
          // Prioritas kamera belakang (environment)
          startCamera({ facingMode: "environment" });
        }).catch(err => {
          console.warn("getCameras error, trying direct environment facingMode:", err);
          startCamera({ facingMode: "environment" });
        });
      });
    <?php endif; ?>

    // ==================== 4. LOG SCAN TABS & BROADCAST MASSAL ====================
    function switchLogTab(tabId) {
      document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active', 'bg-emerald-600', 'text-white', 'shadow-lg');
        btn.classList.add('bg-[#041a14]', 'text-slate-300');
      });
      document.querySelectorAll('.tab-pane').forEach(pane => {
        pane.classList.add('hidden');
      });

      const activeBtn = document.getElementById('btn-' + tabId);
      const activePane = document.getElementById('pane-' + tabId);
      if (activeBtn) {
        activeBtn.classList.remove('bg-[#041a14]', 'text-slate-300');
        activeBtn.classList.add('active', 'bg-emerald-600', 'text-white', 'shadow-lg');
      }
      if (activePane) {
        activePane.classList.remove('hidden');
      }
    }

    function toggleSelectAll(tabKey, isChecked) {
      document.querySelectorAll('.cb-' + tabKey).forEach(cb => {
        cb.checked = isChecked;
      });
    }

    function updateTidakMasukStatus(nis, newStatus, btn) {
      const parent = document.getElementById('status-group-<?php echo "' + nis + '"; ?>') || btn.parentElement;
      btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

      fetch('index.php?menu=log_piket&ajax=update_status_tidak_masuk', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ nis: nis, status: newStatus })
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          // Update button styling
          const row = document.getElementById('row-tm-' + nis);
          if (row) {
            const bAlpa = row.querySelector('.btn-tm-alpa');
            const bIzin = row.querySelector('.btn-tm-izin');
            const bSakit = row.querySelector('.btn-tm-sakit');
            
            [bAlpa, bIzin, bSakit].forEach(b => {
              if (b) b.className = b.className.replace(/bg-(rose|amber|blue)-600 text-white border-(rose|amber|blue)-500/g, 'bg-slate-800 text-slate-400 border-slate-700 hover:text-white');
            });

            if (newStatus === 'Alpa' && bAlpa) {
              bAlpa.className = bAlpa.className.replace('bg-slate-800 text-slate-400 border-slate-700 hover:text-white', 'bg-rose-600 text-white border-rose-500');
              bAlpa.innerText = 'Alpa';
            } else if (newStatus === 'Izin' && bIzin) {
              bIzin.className = bIzin.className.replace('bg-slate-800 text-slate-400 border-slate-700 hover:text-white', 'bg-amber-600 text-white border-amber-500');
              bIzin.innerText = 'Izin';
            } else if (newStatus === 'Sakit' && bSakit) {
              bSakit.className = bSakit.className.replace('bg-slate-800 text-slate-400 border-slate-700 hover:text-white', 'bg-blue-600 text-white border-blue-500');
              bSakit.innerText = 'Sakit';
            }
          }
        } else {
          alert('Gagal mengubah status: ' + data.message);
        }
      })
      .catch(err => alert('Error koneksi: ' + err.message));
    }

    function sendSingleWa(nis, kategori, btn) {
      const origHtml = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Mengirim...</span>';

      fetch('index.php?menu=log_piket&ajax=send_single_wa', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ nis: nis, kategori: kategori })
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          btn.innerHTML = '<i class="fas fa-check"></i><span>Terkirim</span>';
          btn.className = btn.className.replace('bg-emerald-600/30', 'bg-emerald-600').replace('text-emerald-300', 'text-white');
          // Update WA status badge in this row if possible
          const row = btn.closest('tr');
          if (row) {
            const pill = row.querySelector('.tm-wa-pill') || row.querySelectorAll('td')[5].querySelector('span');
            if (pill) {
              pill.innerText = 'Terkirim';
              pill.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold border bg-emerald-950 text-emerald-300 border-emerald-700/50';
            }
          }
        } else {
          btn.innerHTML = '<i class="fas fa-exclamation-triangle"></i><span>Gagal</span>';
          alert('Gagal kirim WA: ' + (data.error || 'Periksa API token WA Gateway Anda.'));
        }
      })
      .catch(err => {
        btn.innerHTML = origHtml;
        btn.disabled = false;
        alert('Error: ' + err.message);
      });
    }

    // ==================== BROADCAST ENGINE DENGAN ANIMASI PROGRESS & JEDA 1 DETIK ====================
    let isBroadcasting = false;

    function openBroadcastModal(title) {
      document.getElementById('broadcast-modal-title').innerText = title;
      document.getElementById('broadcast-status-text').innerText = 'Menyiapkan daftar penerima...';
      document.getElementById('broadcast-counter').innerText = '0 / 0';
      document.getElementById('broadcast-progress-bar').style.width = '0%';
      document.getElementById('broadcast-log-box').innerHTML = '';
      document.getElementById('broadcast-close-btn').disabled = true;
      document.getElementById('broadcast-close-btn').classList.add('cursor-not-allowed', 'text-slate-500');
      document.getElementById('broadcast-finish-btn').disabled = true;
      document.getElementById('broadcast-finish-btn').classList.add('cursor-not-allowed', 'text-slate-500');
      document.getElementById('broadcast-finish-btn').classList.remove('bg-emerald-600', 'text-white', 'hover:bg-emerald-500');
      document.getElementById('modal-broadcast-progress').classList.remove('hidden');
    }

    function closeBroadcastModal() {
      document.getElementById('modal-broadcast-progress').classList.add('hidden');
      location.reload();
    }

    function appendBroadcastLog(text, isError = false) {
      const box = document.getElementById('broadcast-log-box');
      const item = document.createElement('div');
      item.className = isError ? 'text-rose-400 font-mono text-[11px]' : 'text-emerald-300 font-mono text-[11px]';
      item.innerText = text;
      box.appendChild(item);
      box.scrollTop = box.scrollHeight;
    }

    async function executeBroadcast(kategori, targets) {
      if (targets.length === 0) {
        alert('Tidak ada santri yang perlu dikirimi pesan WhatsApp pada kategori ini (semua sudah terkirim).');
        return;
      }

      openBroadcastModal(`Broadcast WhatsApp Kategori: ${kategori.toUpperCase()}`);
      isBroadcasting = true;

      const total = targets.length;
      let sent = 0;
      let failed = 0;

      for (let i = 0; i < total; i++) {
        const nis = targets[i];
        document.getElementById('broadcast-status-text').innerText = `Mengirim ke NIS ${nis} (${i + 1} dari ${total})...`;
        document.getElementById('broadcast-counter').innerText = `${i + 1} / ${total}`;
        const pct = Math.round(((i + 1) / total) * 100);
        document.getElementById('broadcast-progress-bar').style.width = pct + '%';

        try {
          const res = await fetch('index.php?menu=log_piket&ajax=send_single_wa', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ nis: nis, kategori: kategori })
          });
          const data = await res.json();
          if (data.success) {
            sent++;
            appendBroadcastLog(`[OK] NIS ${nis}: Berhasil terkirim via WhatsApp`);
          } else {
            failed++;
            appendBroadcastLog(`[GAGAL] NIS ${nis}: ${data.error || 'Gagal mengirim pesan'}`, true);
          }
        } catch (e) {
          failed++;
          appendBroadcastLog(`[ERROR] NIS ${nis}: Kesalahan koneksi (${e.message})`, true);
        }

        // Jeda aman anti-banned 1 detik antar pesan
        if (i < total - 1) {
          await new Promise(resolve => setTimeout(resolve, 1000));
        }
      }

      isBroadcasting = false;
      document.getElementById('broadcast-status-text').innerText = `Selesai! ${sent} pesan terkirim, ${failed} gagal.`;
      appendBroadcastLog(`--- PENGIRIMAN SELESAI: ${sent} TERKIRIM, ${failed} GAGAL ---`);

      // Aktifkan tombol tutup
      const closeBtn = document.getElementById('broadcast-close-btn');
      const finishBtn = document.getElementById('broadcast-finish-btn');
      closeBtn.disabled = false;
      closeBtn.classList.remove('cursor-not-allowed', 'text-slate-500');
      closeBtn.classList.add('text-white', 'hover:text-amber-400');

      finishBtn.disabled = false;
      finishBtn.classList.remove('cursor-not-allowed', 'text-slate-500', 'bg-slate-800');
      finishBtn.classList.add('bg-emerald-600', 'text-white', 'hover:bg-emerald-500', 'shadow-lg');
      finishBtn.innerText = 'Selesai & Segarkan Halaman';
    }

    function broadcastTab(kategori, count) {
      if (count <= 0) {
        alert('Seluruh santri dalam kategori ini sudah memiliki status WhatsApp Terkirim.');
        return;
      }
      if (!confirm(`Konfirmasi: Kirim pesan WhatsApp massal ke ${count} santri yang belum terkirim pada kategori ini? (Pesan akan dikirim dengan jeda aman 1 detik).`)) {
        return;
      }

      // Kumpulkan NIS santri di tabel tab ini yang belum terkirim
      let tabKey = 'tab-masuk';
      if (kategori === 'tidak_masuk') tabKey = 'tab-tidak-masuk';
      else if (kategori === 'pulang') tabKey = 'tab-pulang';
      else if (kategori === 'pulang_telat') tabKey = 'tab-pulang-telat';

      const targets = [];
      document.querySelectorAll('#pane-' + tabKey + ' tbody tr').forEach(row => {
        const cb = row.querySelector('.cb-' + tabKey);
        if (cb) {
          const rowText = row.innerText;
          // Cari baris yang belum terkirim
          if (rowText.includes('Belum Terkirim') || rowText.includes('Gagal')) {
            targets.push(cb.value);
          }
        }
      });

      executeBroadcast(kategori, targets);
    }

    function broadcastSelected(kategori) {
      let tabKey = 'tab-masuk';
      if (kategori === 'tidak_masuk') tabKey = 'tab-tidak-masuk';
      else if (kategori === 'pulang') tabKey = 'tab-pulang';
      else if (kategori === 'pulang_telat') tabKey = 'tab-pulang-telat';

      const checked = [];
      document.querySelectorAll('.cb-' + tabKey + ':checked').forEach(cb => {
        checked.push(cb.value);
      });

      if (checked.length === 0) {
        alert('Silakan centang minimal 1 santri pada tabel terlebih dahulu.');
        return;
      }

      if (!confirm(`Kirim pesan WhatsApp ke ${checked.length} santri yang dipilih?`)) {
        return;
      }

      executeBroadcast(kategori, checked);
    }

    // ==================== MODAL HANDLER: EDIT SCAN PRESENSI (KHUSUS ADMIN) ====================
    function openModalEditScan(data) {
      if (!data) return;
      const modal = document.getElementById('modal-edit-scan');
      if (!modal) return;
      document.getElementById('edit-scan-id').value = data.id || '';
      document.getElementById('edit-scan-nama').innerText = data.nama_santri || 'Santri';
      document.getElementById('edit-scan-nis').innerText = 'NIS: ' + (data.santri_nis || '-') + ' • Kelas: ' + (data.kelas || '-');
      document.getElementById('edit-scan-jam-datang').value = data.jam_datang || '';
      document.getElementById('edit-scan-status-masuk').value = data.status_masuk || data.status || 'Tepat Waktu';
      document.getElementById('edit-scan-jam-pulang').value = data.jam_pulang || '';
      document.getElementById('edit-scan-status-pulang').value = data.status_pulang || '';
      modal.classList.remove('hidden');
    }
  </script>

  <!-- ==================== MODAL: EDIT PRESENSI GERBANG (KHUSUS ADMIN) ==================== -->
  <div id="modal-edit-scan" class="hidden fixed inset-0 z-50 bg-black/80 flex items-center justify-center p-4">
    <div class="glass-panel w-full max-w-md rounded-3xl p-6 border border-cyan-500/40 bg-[#041d16] text-xs shadow-2xl">
      <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60 mb-4">
        <h3 class="font-black text-white text-sm uppercase tracking-wider flex items-center space-x-2">
          <i class="fas fa-pencil-alt text-cyan-400"></i>
          <span>Edit Presensi Santri</span>
        </h3>
        <button type="button" onclick="document.getElementById('modal-edit-scan').classList.add('hidden')" class="text-slate-400 hover:text-white transition">
          <i class="fas fa-times text-base"></i>
        </button>
      </div>

      <form method="POST" class="space-y-4">
        <input type="hidden" name="action" value="edit_absen_gerbang">
        <input type="hidden" name="id" id="edit-scan-id">

        <div class="p-3 rounded-2xl bg-[#02100c] border border-emerald-900/80 space-y-1">
          <div class="text-[10px] text-slate-400 uppercase tracking-wider font-bold">Santri Terpilih</div>
          <div class="font-extrabold text-white text-sm" id="edit-scan-nama">-</div>
          <div class="text-[11px] text-emerald-400 font-mono" id="edit-scan-nis">-</div>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-bold text-slate-300 mb-1">Jam Datang (Masuk)</label>
            <input type="time" name="jam_datang" id="edit-scan-jam-datang" required class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-mono font-bold focus:outline-none focus:border-cyan-400">
          </div>
          <div>
            <label class="block font-bold text-slate-300 mb-1">Status Masuk</label>
            <select name="status_masuk" id="edit-scan-status-masuk" class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-bold focus:outline-none focus:border-cyan-400">
              <option value="Tepat Waktu">Tepat Waktu</option>
              <option value="Terlambat">Terlambat</option>
              <option value="Izin">Izin</option>
              <option value="Sakit">Sakit</option>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-bold text-slate-300 mb-1">Jam Pulang (Opsional)</label>
            <input type="time" name="jam_pulang" id="edit-scan-jam-pulang" class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-mono font-bold focus:outline-none focus:border-cyan-400">
          </div>
          <div>
            <label class="block font-bold text-slate-300 mb-1">Status Pulang</label>
            <select name="status_pulang" id="edit-scan-status-pulang" class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-white font-bold focus:outline-none focus:border-cyan-400">
              <option value="">-- Belum Pulang --</option>
              <option value="Pulang">Pulang Tepat Waktu</option>
              <option value="Pulang Cepat">Pulang Cepat / Izin</option>
              <option value="Pulang Telat">Pulang Telat</option>
            </select>
          </div>
        </div>

        <div class="flex items-center justify-end space-x-2 pt-3 border-t border-emerald-900/60">
          <button type="button" onclick="document.getElementById('modal-edit-scan').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold transition">
            Batal
          </button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold shadow-lg shadow-emerald-950 transition flex items-center space-x-1">
            <i class="fas fa-save"></i>
            <span>Simpan Perubahan</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- ==================== MODAL: EDIT ATURAN JAM (KHUSUS ADMIN) ==================== -->
  <div id="modal-edit-aturan-jam" class="hidden fixed inset-0 z-50 bg-black/80 flex items-center justify-center p-4">
    <div class="glass-panel w-full max-w-md rounded-3xl p-6 border border-emerald-500/40 bg-[#041d16] text-xs shadow-2xl">
      <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60 mb-4">
        <h3 class="font-black text-white text-sm uppercase tracking-wider flex items-center space-x-2">
          <i class="fas fa-clock text-amber-400"></i>
          <span>Atur Batas Jam Presensi Gerbang</span>
        </h3>
        <button type="button" onclick="document.getElementById('modal-edit-aturan-jam').classList.add('hidden')" class="text-slate-400 hover:text-white transition">
          <i class="fas fa-times text-base"></i>
        </button>
      </div>

      <form method="POST" class="space-y-4">
        <input type="hidden" name="action" value="update_aturan_jam">

        <div>
          <label class="block font-bold text-slate-300 mb-1">Batas Jam Masuk (Tepat Waktu)</label>
          <input type="time" name="jam_masuk_batas" value="<?php echo htmlspecialchars($waConfig['jam_masuk_batas'] ?? '07:15'); ?>" required class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-emerald-400 font-mono font-bold focus:outline-none focus:border-emerald-400 text-sm">
          <span class="text-[10px] text-slate-400 mt-1 block">Santri yang scan setelah jam ini akan otomatis berstatus Terlambat.</span>
        </div>

        <div>
          <label class="block font-bold text-slate-300 mb-1">Batas Jam Pulang Reguler</label>
          <input type="time" name="jam_pulang_batas" value="<?php echo htmlspecialchars($waConfig['jam_pulang_batas'] ?? '16:30'); ?>" required class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-amber-400 font-mono font-bold focus:outline-none focus:border-amber-400 text-sm">
          <span class="text-[10px] text-slate-400 mt-1 block">Waktu standar jam kepulangan santri harian.</span>
        </div>

        <div>
          <label class="block font-bold text-slate-300 mb-1">Jeda Pengaman Scan Pulang (Menit)</label>
          <input type="number" min="1" max="720" name="jeda_pulang_menit" value="<?php echo (int)($waConfig['jeda_pulang_menit'] ?? 45); ?>" required class="w-full bg-[#031510] border border-emerald-800 rounded-xl px-3 py-2 text-cyan-400 font-mono font-bold focus:outline-none focus:border-cyan-400 text-sm">
          <span class="text-[10px] text-slate-400 mt-1 block">Jeda minimal setelah scan masuk agar tap kedua tidak langsung tercatat pulang.</span>
        </div>

        <div class="flex items-center justify-end space-x-2 pt-3 border-t border-emerald-900/60">
          <button type="button" onclick="document.getElementById('modal-edit-aturan-jam').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold transition">
            Batal
          </button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold shadow-lg shadow-emerald-950 transition flex items-center space-x-1">
            <i class="fas fa-save"></i>
            <span>Simpan Aturan Jam</span>
          </button>
        </div>
      </form>
    </div>
  </div>
