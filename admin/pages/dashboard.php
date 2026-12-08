<?php
// ==============================================================================
// MODUL DASHBOARD UTAMA (ADMIN, GURU, YAYASAN)
// ==============================================================================
?>

        <?php if ($userRole === 'guru'): ?>
          <!-- DASHBOARD GURU -->
          <div class="mb-6">
            <h2 class="text-xl sm:text-2xl font-black text-white flex items-center space-x-2">
              <span class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center">
                <i class="fas fa-chalkboard-teacher"></i>
              </span>
              <span>Ahlan wa Sahlan, <?php echo htmlspecialchars($userName); ?></span>
            </h2>
            <p class="text-xs text-slate-400 mt-1">Portal Akademik & KBM Dewan Guru Pondok Pesantren Miftahul Arifin.</p>
          </div>

          <!-- KARTU STATUS PRESENSI HARI INI (DEWAN GURU) -->
          <?php
            $todayDate = date('Y-m-d');
            $myAbsenToday = null;
            foreach ($absenGuruList as $ag) {
                if (($ag['tanggal'] ?? '') === $todayDate && (($ag['guru_id'] ?? '') === $guruId || ($ag['guru_nama'] ?? '') === $userName)) {
                    $myAbsenToday = $ag;
                    break;
                }
            }
          ?>
          <?php if (!$myAbsenToday): ?>
            <div class="mb-6 p-4 sm:p-5 rounded-2xl bg-gradient-to-r from-amber-500/20 via-[#072419] to-emerald-950 border border-amber-500/40 shadow-xl flex flex-col sm:flex-row sm:items-center justify-between gap-4">
              <div class="flex items-center space-x-3.5">
                <div class="w-12 h-12 rounded-xl bg-amber-500/20 text-amber-400 border border-amber-500/40 flex items-center justify-center text-xl shrink-0">
                  <i class="fas fa-camera-retro animate-pulse"></i>
                </div>
                <div>
                  <div class="text-sm font-black text-white flex items-center space-x-2">
                    <span>Presensi Foto Mandiri Hari Ini Belum Diisi</span>
                    <span class="px-2 py-0.5 rounded-full text-[9px] font-black bg-rose-500/30 text-rose-300 border border-rose-500/40">BELUM HADIR</span>
                  </div>
                  <p class="text-xs text-slate-300 mt-0.5">Silakan lakukan presensi kehadiran selfie dan verifikasi GPS sebelum jam kerja/KBM dimulai (Batas: <?php echo htmlspecialchars($absenCfg['jam_masuk_guru'] ?? '07:00'); ?> WIB).</p>
                </div>
              </div>
              <a href="?menu=absen_guru" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-400 hover:to-amber-500 text-slate-950 font-black text-xs flex items-center justify-center space-x-2 shadow-lg shadow-amber-950 transition whitespace-nowrap">
                <i class="fas fa-camera"></i>
                <span>Ambil Presensi Foto Sekarang</span>
              </a>
            </div>
          <?php elseif (empty($myAbsenToday['jam_pulang'])): ?>
            <div class="mb-6 p-4 sm:p-5 rounded-2xl bg-gradient-to-r from-emerald-600/20 via-[#072419] to-teal-950 border border-emerald-500/40 shadow-xl flex flex-col sm:flex-row sm:items-center justify-between gap-4">
              <div class="flex items-center space-x-3.5">
                <div class="w-12 h-12 rounded-xl bg-emerald-500/20 text-emerald-400 border border-emerald-500/40 flex items-center justify-center text-xl shrink-0">
                  <i class="fas fa-user-check"></i>
                </div>
                <div>
                  <div class="text-sm font-black text-white flex items-center space-x-2">
                    <span>Anda Sudah Absen Masuk Hari Ini</span>
                    <span class="px-2 py-0.5 rounded-full text-[9px] font-black bg-emerald-500/30 text-emerald-300 border border-emerald-500/40">MASUK: <?php echo htmlspecialchars($myAbsenToday['jam_masuk'] ?? ($myAbsenToday['jam'] ?? '')); ?> WIB</span>
                  </div>
                  <?php
                    $dashSt = $myAbsenToday['status'] ?? 'Tepat Waktu';
                    $isDashTelat = in_array(strtolower($dashSt), ['telat', 'terlambat']);
                    $dashDisplaySt = $isDashTelat ? 'Terlambat' : htmlspecialchars($dashSt);
                    $dashColor = $isDashTelat ? 'text-amber-400' : 'text-emerald-400';
                  ?>
                  <p class="text-xs text-slate-300 mt-0.5">Status: <strong class="<?php echo $dashColor; ?>"><?php echo $dashDisplaySt; ?></strong><?php echo (!empty($myAbsenToday['menit_telat']) ? " (Terlambat {$myAbsenToday['menit_telat']} mnt)" : ""); ?>. Silakan ambil presensi pulang saat jam kerja Anda selesai.</p>
                </div>
              </div>
              <a href="?menu=absen_guru" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-teal-500 to-emerald-600 hover:from-teal-400 hover:to-emerald-500 text-white font-black text-xs flex items-center justify-center space-x-2 shadow-lg shadow-emerald-950 transition whitespace-nowrap">
                <i class="fas fa-sign-out-alt"></i>
                <span>Absen Pulang Sekarang</span>
              </a>
            </div>
          <?php else: ?>
            <div class="mb-6 p-4 sm:p-5 rounded-2xl bg-gradient-to-r from-teal-600/20 via-[#072419] to-emerald-950 border border-teal-500/40 shadow-xl flex flex-col sm:flex-row sm:items-center justify-between gap-4">
              <div class="flex items-center space-x-3.5">
                <div class="w-12 h-12 rounded-xl bg-teal-500/20 text-teal-300 border border-teal-500/40 flex items-center justify-center text-xl shrink-0">
                  <i class="fas fa-clipboard-check"></i>
                </div>
                <div>
                  <div class="text-sm font-black text-white flex items-center space-x-2">
                    <span>Presensi Hari Ini Lengkap & Tuntas</span>
                    <span class="px-2 py-0.5 rounded-full text-[9px] font-black bg-teal-500/30 text-teal-300 border border-teal-500/40">SELESAI</span>
                  </div>
                  <?php
                    $dashSt = $myAbsenToday['status'] ?? 'Tepat Waktu';
                    $isDashTelat = in_array(strtolower($dashSt), ['telat', 'terlambat']);
                    $dashDisplaySt = $isDashTelat ? 'Terlambat' : htmlspecialchars($dashSt);
                    $dashColor = $isDashTelat ? 'text-amber-400' : 'text-emerald-400';
                  ?>
                  <p class="text-xs text-slate-300 mt-0.5">Masuk: <strong class="text-emerald-300"><?php echo htmlspecialchars($myAbsenToday['jam_masuk'] ?? ''); ?> WIB</strong> &bull; Pulang: <strong class="text-cyan-300"><?php echo htmlspecialchars($myAbsenToday['jam_pulang'] ?? ''); ?> WIB</strong> &bull; Status: <strong class="<?php echo $dashColor; ?>"><?php echo $dashDisplaySt; ?><?php echo (!empty($myAbsenToday['menit_telat']) ? " (+{$myAbsenToday['menit_telat']} mnt)" : ""); ?></strong></p>
                </div>
              </div>
              <a href="?menu=absen_guru" class="px-4 py-2 rounded-xl bg-[#031c15] hover:bg-emerald-900/40 border border-emerald-800 text-slate-300 text-xs font-bold transition">
                <span>Lihat Riwayat Saya</span>
              </a>
            </div>
          <?php endif; ?>

          <!-- Quick Stat Cards for Guru -->
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="glass-panel p-5 rounded-2xl border border-emerald-800/40 bg-[#06241c]">
              <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Siswa Terdaftar</span>
              <div class="text-3xl font-black text-amber-400 mt-1"><?php echo $totalSantri; ?></div>
              <span class="text-[11px] text-emerald-400 mt-1 inline-block">Madin, SMP & SMA</span>
            </div>
            <div class="glass-panel p-5 rounded-2xl border border-emerald-800/40 bg-[#06241c]">
              <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Jadwal Pelajaran</span>
              <div class="text-3xl font-black text-cyan-400 mt-1"><?php echo count($jadwalList); ?></div>
              <span class="text-[11px] text-slate-400 mt-1 inline-block">Total sesi KBM terjadwal</span>
            </div>
            <div class="glass-panel p-5 rounded-2xl border border-emerald-800/40 bg-[#06241c]">
              <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Jurnal Terisi</span>
              <div class="text-3xl font-black text-purple-400 mt-1"><?php echo count($jurnalList); ?></div>
              <span class="text-[11px] text-purple-300 mt-1 inline-block">Catatan pertemuan KBM</span>
            </div>
            <div class="glass-panel p-5 rounded-2xl border border-emerald-800/40 bg-[#06241c]">
              <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Presensi Kelas Tercatat</span>
              <div class="text-3xl font-black text-emerald-400 mt-1"><?php echo count($absenKelasList); ?></div>
              <span class="text-[11px] text-slate-400 mt-1 inline-block">Rekap nilai akademik</span>
            </div>
          </div>

          <!-- Quick Action Buttons for Guru -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-8">
            <a href="?menu=absen_kelas" class="p-5 rounded-2xl bg-gradient-to-br from-emerald-900/60 to-emerald-950 border border-emerald-700/50 hover:border-emerald-500 transition group flex items-center space-x-4">
              <div class="w-12 h-12 rounded-xl bg-emerald-600 text-white flex items-center justify-center text-xl group-hover:scale-110 transition">
                <i class="fas fa-user-check"></i>
              </div>
              <div>
                <h3 class="text-sm font-black text-white">Input Presensi Kelas</h3>
                <p class="text-[11px] text-slate-400 mt-0.5">Pilih kelas & mapel KBM akademik</p>
              </div>
            </a>
            <a href="?menu=jurnal_guru" class="p-5 rounded-2xl bg-gradient-to-br from-purple-900/40 to-emerald-950 border border-purple-700/50 hover:border-purple-500 transition group flex items-center space-x-4">
              <div class="w-12 h-12 rounded-xl bg-purple-600 text-white flex items-center justify-center text-xl group-hover:scale-110 transition">
                <i class="fas fa-book-reader"></i>
              </div>
              <div>
                <h3 class="text-sm font-black text-white">Tulis Jurnal Mengajar</h3>
                <p class="text-[11px] text-slate-400 mt-0.5">Catat materi & progres kelas hari ini</p>
              </div>
            </a>
          </div>

        <?php elseif ($userRole === 'yayasan'): ?>
          <!-- DASHBOARD YAYASAN (MONITORING EKSEKUTIF) -->
          <div class="mb-6">
            <h2 class="text-xl sm:text-2xl font-black text-white flex items-center space-x-2">
              <span class="w-10 h-10 rounded-xl bg-indigo-500/20 text-indigo-300 flex items-center justify-center">
                <i class="fas fa-chart-line"></i>
              </span>
              <span>Panel Pemantauan Eksekutif Yayasan</span>
            </h2>
            <p class="text-xs text-slate-400 mt-1">Ringkasan statistik operasional, kehadiran santri, keaktifan KBM, dan laporan keuangan.</p>
          </div>

          <!-- KPI Cards Yayasan -->
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
            <div class="glass-panel p-4 rounded-2xl border border-emerald-800/40 bg-[#06241c]">
              <span class="text-[10px] font-bold text-slate-400 uppercase">Total Santri Aktif</span>
              <div class="text-2xl sm:text-3xl font-black text-amber-400 mt-1"><?php echo $totalSantri; ?></div>
              <div class="text-[10px] text-slate-400 mt-1">Mukim: <strong class="text-white"><?php echo $santriMukim; ?></strong> | Laju: <strong class="text-white"><?php echo $santriLaju; ?></strong></div>
            </div>
            <div class="glass-panel p-4 rounded-2xl border border-emerald-800/40 bg-[#06241c]">
              <span class="text-[10px] font-bold text-slate-400 uppercase">Dewan Guru / Asatidz</span>
              <div class="text-2xl sm:text-3xl font-black text-teal-400 mt-1"><?php echo $totalGuru; ?></div>
              <div class="text-[10px] text-slate-400 mt-1">Madin, SMP & SMA</div>
            </div>
            <div class="glass-panel p-4 rounded-2xl border border-emerald-800/40 bg-[#06241c]">
              <span class="text-[10px] font-bold text-slate-400 uppercase">Presensi Gerbang Hari Ini</span>
              <div class="text-2xl sm:text-3xl font-black text-emerald-400 mt-1"><?php echo $totalScanDatang; ?> <span class="text-xs font-normal text-slate-400">hadir</span></div>
              <div class="text-[10px] text-rose-300 mt-1">Alpa/Belum Masuk: <strong class="text-rose-400"><?php echo $totalScanAlpa; ?></strong></div>
            </div>
            <div class="glass-panel p-4 rounded-2xl border border-emerald-800/40 bg-[#06241c]">
              <span class="text-[10px] font-bold text-slate-400 uppercase">Status SPP Santri</span>
              <div class="text-2xl sm:text-3xl font-black text-cyan-400 mt-1"><?php echo $totalSppLunas; ?> <span class="text-xs font-normal text-emerald-300">Lunas</span></div>
              <div class="text-[10px] text-amber-300 mt-1">Tertunggak: <strong class="text-amber-400"><?php echo $totalSppBelum; ?></strong> tagihan</div>
            </div>
          </div>

          <!-- Monitoring Summary Grid -->
          <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <!-- Kedisiplinan Santri Hari Ini -->
            <div class="glass-panel p-6 rounded-3xl border border-emerald-800/40 bg-[#041d16]">
              <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-black text-white flex items-center space-x-2">
                  <i class="fas fa-door-open text-emerald-400"></i>
                  <span>Pantauan Presensi Gerbang (Hari Ini)</span>
                </h3>
                <a href="?menu=monitoring_presensi" class="text-xs text-amber-400 hover:underline">Buka Detail &rarr;</a>
              </div>
              <div class="space-y-3">
                <div>
                  <div class="flex justify-between text-xs mb-1">
                    <span class="text-slate-300">Tingkat Kehadiran Santri Datang</span>
                    <span class="font-bold text-emerald-400">
                      <?php echo $totalSantri > 0 ? round(($totalScanDatang / $totalSantri) * 100) : 0; ?>%
                    </span>
                  </div>
                  <div class="w-full bg-[#031510] h-2.5 rounded-full overflow-hidden border border-emerald-900">
                    <div class="bg-gradient-to-r from-emerald-500 to-teal-400 h-full rounded-full" style="width: <?php echo $totalSantri > 0 ? min(100, round(($totalScanDatang / $totalSantri) * 100)) : 0; ?>%"></div>
                  </div>
                </div>
                <div class="grid grid-cols-3 gap-2 pt-2 text-center text-xs">
                  <div class="p-2.5 rounded-xl bg-[#031510] border border-emerald-900/60">
                    <span class="text-[10px] text-slate-400 block">Scan Datang</span>
                    <strong class="text-emerald-400 text-sm"><?php echo $totalScanDatang; ?></strong>
                  </div>
                  <div class="p-2.5 rounded-xl bg-[#031510] border border-emerald-900/60">
                    <span class="text-[10px] text-slate-400 block">Scan Pulang</span>
                    <strong class="text-cyan-400 text-sm"><?php echo $totalScanPulang; ?></strong>
                  </div>
                  <div class="p-2.5 rounded-xl bg-[#031510] border border-emerald-900/60">
                    <span class="text-[10px] text-slate-400 block">Terdeteksi Alpa</span>
                    <strong class="text-rose-400 text-sm"><?php echo $totalScanAlpa; ?></strong>
                  </div>
                </div>
              </div>
            </div>

            <!-- Rekap Keaktifan Guru & Jurnal -->
            <div class="glass-panel p-6 rounded-3xl border border-emerald-800/40 bg-[#041d16]">
              <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-black text-white flex items-center space-x-2">
                  <i class="fas fa-book-reader text-purple-400"></i>
                  <span>Aktivitas KBM & Jurnal Guru</span>
                </h3>
                <a href="?menu=jurnal_guru" class="text-xs text-amber-400 hover:underline">Buka Detail &rarr;</a>
              </div>
              <div class="space-y-2.5 text-xs">
                <?php if (empty($jurnalList)): ?>
                  <p class="text-slate-400 italic py-4 text-center">Belum ada jurnal mengajar yang diinput.</p>
                <?php else: ?>
                  <?php foreach (array_slice(array_reverse($jurnalList), 0, 3) as $j): ?>
                    <div class="p-3 rounded-xl bg-[#031510] border border-emerald-900/60 flex items-center justify-between">
                      <div>
                        <div class="font-bold text-white"><?php echo htmlspecialchars($j['guru_nama'] ?? 'Guru'); ?></div>
                        <div class="text-[11px] text-emerald-400"><?php echo htmlspecialchars($j['kelas'] ?? ''); ?> &bull; <?php echo htmlspecialchars($j['mapel'] ?? ''); ?></div>
                      </div>
                      <span class="text-[10px] text-slate-400 font-mono"><?php echo htmlspecialchars($j['tanggal'] ?? ''); ?></span>
                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
            </div>
          </div>

        <?php else: ?>
          <!-- DASHBOARD ADMIN UTAMA -->
          <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
              <h2 class="text-xl sm:text-2xl font-black text-white flex items-center space-x-2">
                <span class="w-10 h-10 rounded-xl bg-amber-400 text-slate-950 flex items-center justify-center font-bold">
                  <i class="fas fa-tachometer-alt"></i>
                </span>
                <span>Dashboard Administrator Utama</span>
              </h2>
              <p class="text-xs text-slate-400 mt-1">Pondok Pesantren Miftahul Arifin Patokan Bantaran Probolinggo.</p>
            </div>
            <div class="flex items-center space-x-2">
              <a href="?menu=scanner_piket" class="px-3.5 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white font-bold text-xs shadow flex items-center space-x-1.5 transition">
                <i class="fas fa-camera"></i>
                <span>Scanner Gerbang</span>
              </a>
              <a href="?menu=santri" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow flex items-center space-x-1.5 transition">
                <i class="fas fa-plus"></i>
                <span>Kelola Santri</span>
              </a>
            </div>
          </div>

          <!-- Main Stat Cards -->
          <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 mb-6">
            <div class="p-4 rounded-2xl bg-[#06241c] border border-emerald-800/40 text-center">
              <span class="text-[10px] text-slate-400 uppercase font-bold block">Total Santri</span>
              <span class="text-2xl font-black text-amber-400"><?php echo $totalSantri; ?></span>
            </div>
            <div class="p-4 rounded-2xl bg-[#06241c] border border-emerald-800/40 text-center">
              <span class="text-[10px] text-slate-400 uppercase font-bold block">Santri Mukim</span>
              <span class="text-2xl font-black text-emerald-400"><?php echo $santriMukim; ?></span>
            </div>
            <div class="p-4 rounded-2xl bg-[#06241c] border border-emerald-800/40 text-center">
              <span class="text-[10px] text-slate-400 uppercase font-bold block">Santri Laju</span>
              <span class="text-2xl font-black text-teal-400"><?php echo $santriLaju; ?></span>
            </div>
            <div class="p-4 rounded-2xl bg-[#06241c] border border-emerald-800/40 text-center">
              <span class="text-[10px] text-slate-400 uppercase font-bold block">Dewan Guru</span>
              <span class="text-2xl font-black text-cyan-400"><?php echo $totalGuru; ?></span>
            </div>
            <div class="p-4 rounded-2xl bg-[#06241c] border border-emerald-800/40 text-center">
              <span class="text-[10px] text-slate-400 uppercase font-bold block">PSB Baru</span>
              <span class="text-2xl font-black text-amber-300"><?php echo count($psbList); ?></span>
            </div>
            <div class="p-4 rounded-2xl bg-[#06241c] border border-emerald-800/40 text-center">
              <span class="text-[10px] text-slate-400 uppercase font-bold block">Scan Hari Ini</span>
              <span class="text-2xl font-black text-rose-400"><?php echo $totalScanDatang; ?></span>
            </div>
          </div>

          <!-- Shortcuts & Management Overview -->
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            <a href="?menu=santri" class="p-4 rounded-2xl bg-[#041c15] border border-emerald-800/50 hover:border-emerald-500 transition group flex items-center space-x-3">
              <div class="w-10 h-10 rounded-xl bg-emerald-600/30 text-emerald-400 flex items-center justify-center text-lg group-hover:scale-110 transition">
                <i class="fas fa-user-graduate"></i>
              </div>
              <div>
                <h3 class="text-xs font-bold text-white">Data Santri Umum</h3>
                <p class="text-[10px] text-slate-400">Pencarian, filter, kenaikan kelas</p>
              </div>
            </a>
            <a href="?menu=psb_online" class="p-4 rounded-2xl bg-[#041c15] border border-emerald-800/50 hover:border-amber-500 transition group flex items-center space-x-3">
              <div class="w-10 h-10 rounded-xl bg-amber-600/30 text-amber-400 flex items-center justify-center text-lg group-hover:scale-110 transition">
                <i class="fas fa-user-plus"></i>
              </div>
              <div>
                <h3 class="text-xs font-bold text-white">Pendaftar PSB Online</h3>
                <p class="text-[10px] text-slate-400">Verifikasi berkas & terima calon santri</p>
              </div>
            </a>
            <a href="?menu=spp" class="p-4 rounded-2xl bg-[#041c15] border border-emerald-800/50 hover:border-cyan-500 transition group flex items-center space-x-3">
              <div class="w-10 h-10 rounded-xl bg-cyan-600/30 text-cyan-400 flex items-center justify-center text-lg group-hover:scale-110 transition">
                <i class="fas fa-money-bill-wave"></i>
              </div>
              <div>
                <h3 class="text-xs font-bold text-white">Keuangan & SPP</h3>
                <p class="text-[10px] text-slate-400">Tagihan multi-unit & kwitansi</p>
              </div>
            </a>
            <a href="?menu=wa_gateway" class="p-4 rounded-2xl bg-[#041c15] border border-emerald-800/50 hover:border-emerald-400 transition group flex items-center space-x-3">
              <div class="w-10 h-10 rounded-xl bg-emerald-500/30 text-emerald-300 flex items-center justify-center text-lg group-hover:scale-110 transition">
                <i class="fab fa-whatsapp"></i>
              </div>
              <div>
                <h3 class="text-xs font-bold text-white">WhatsApp Gateway</h3>
                <p class="text-[10px] text-slate-400">GOWA / Fonnte / Wablas & Notif Gerbang</p>
              </div>
            </a>
          </div>
        <?php endif; ?>

      <!-- ========================================================================= -->
      <!-- VIEW: DATA SANTRI (UMUM)                                                  -->
      <!-- ========================================================================= -->
