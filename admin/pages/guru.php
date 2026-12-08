<?php
// ==============================================================================
// MODUL DATA DEWAN GURU & ASATIDZ (TERPADU: GURU SMP, GURU SMA, & ASATIDZ MADIN)
// ==============================================================================
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($userRole === 'yayasan') {
        $error_msg = 'Akses Ditolak: Akun Pimpinan & Yayasan bersifat Read-Only.';
    } else {
        if ($action === 'add_guru') {
            add_guru_item($_POST);
            $success_msg = "Data Dewan Guru / Asatidz berhasil ditambahkan.";
            $guruList = get_all_guru();
        } elseif ($action === 'edit_guru') {
            $id = $_POST['id'] ?? '';
            update_guru_item($id, $_POST);
            $success_msg = "Data Guru / Asatidz berhasil diperbarui.";
            $guruList = get_all_guru();
        } elseif ($action === 'delete_guru') {
            $id = $_POST['id'] ?? '';
            delete_guru_item($id);
            $success_msg = "Data Guru / Asatidz berhasil dihapus.";
            $guruList = get_all_guru();
        }
    }
}

$activeUnit = strtolower(trim($_GET['unit'] ?? 'all'));
if (!in_array($activeUnit, ['all', 'smp', 'sma', 'madin', 'tahfidz'])) {
    $activeUnit = 'all';
}

$countAll = count($guruList);
$countSMP = count(array_filter($guruList, fn($g) => strtoupper($g['kategori'] ?? '') === 'SMP'));
$countSMA = count(array_filter($guruList, fn($g) => strtoupper($g['kategori'] ?? '') === 'SMA'));
$countMadin = count(array_filter($guruList, fn($g) => strtoupper($g['kategori'] ?? '') === 'MADIN'));
$countTahfidz = count(array_filter($guruList, fn($g) => strtoupper($g['kategori'] ?? '') === 'TAHFIDZ'));
?>

<!-- Header Section -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h2 class="text-xl sm:text-2xl font-black text-white flex items-center space-x-2">
      <span class="w-10 h-10 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center">
        <i class="fas fa-chalkboard-teacher"></i>
      </span>
      <span>Dewan Guru & Asatidz Pesantren</span>
    </h2>
    <p class="text-xs text-slate-400 mt-1">Tenaga pendidik kurikulum SMP, SMA, dan Madrasah Diniyah Miftahul Arifin.</p>
  </div>
  <?php if ($userRole !== 'yayasan'): ?>
    <button onclick="document.getElementById('modal-add-guru').classList.remove('hidden');" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-lg shadow-emerald-900/30 flex items-center space-x-1.5 transition cursor-pointer">
      <i class="fas fa-plus"></i>
      <span>Tambah Guru / Asatidz</span>
    </button>
  <?php endif; ?>
</div>

<!-- ================= SUMMARY STAT WIDGETS (KLIK UNTUK FILTER CEPAT) ================= -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 mb-6">
  <!-- Card 1: Semua Guru -->
  <div onclick="filterGuru('all')" id="stat-card-all" class="guru-stat-card glass-panel p-4 rounded-2xl border border-emerald-800/40 bg-[#041a14] hover:bg-[#06241c] hover:border-emerald-500/60 transition cursor-pointer flex flex-col justify-between shadow-lg group">
    <div class="flex items-center justify-between mb-2">
      <span class="text-[11px] font-bold text-slate-300 group-hover:text-white transition">Semua Pendidik</span>
      <span class="w-8 h-8 rounded-xl bg-emerald-500/15 text-emerald-400 flex items-center justify-center text-xs group-hover:scale-110 transition">
        <i class="fas fa-users"></i>
      </span>
    </div>
    <div class="text-2xl font-black text-white"><?php echo $countAll; ?> <span class="text-xs font-normal text-slate-400">Guru</span></div>
    <div class="text-[10px] text-emerald-400 font-semibold mt-1 flex items-center space-x-1">
      <span>Seluruh jenjang pendidikan</span>
      <i class="fas fa-chevron-right text-[8px] opacity-70"></i>
    </div>
  </div>

  <!-- Card 2: Guru SMP -->
  <div onclick="filterGuru('smp')" id="stat-card-smp" class="guru-stat-card glass-panel p-4 rounded-2xl border border-cyan-800/40 bg-[#041a14] hover:bg-[#062228] hover:border-cyan-500/60 transition cursor-pointer flex flex-col justify-between shadow-lg group">
    <div class="flex items-center justify-between mb-2">
      <span class="text-[11px] font-bold text-cyan-300 group-hover:text-white transition">Guru SMP MIFA</span>
      <span class="w-8 h-8 rounded-xl bg-cyan-500/15 text-cyan-400 flex items-center justify-center text-xs group-hover:scale-110 transition">
        <i class="fas fa-school"></i>
      </span>
    </div>
    <div class="text-2xl font-black text-cyan-300"><?php echo $countSMP; ?> <span class="text-xs font-normal text-slate-400">Guru</span></div>
    <div class="text-[10px] text-cyan-400 font-semibold mt-1 flex items-center space-x-1">
      <span>Formal SMP Miftahul Arifin</span>
      <i class="fas fa-chevron-right text-[8px] opacity-70"></i>
    </div>
  </div>

  <!-- Card 3: Guru SMA -->
  <div onclick="filterGuru('sma')" id="stat-card-sma" class="guru-stat-card glass-panel p-4 rounded-2xl border border-amber-800/40 bg-[#041a14] hover:bg-[#251e06] hover:border-amber-500/60 transition cursor-pointer flex flex-col justify-between shadow-lg group">
    <div class="flex items-center justify-between mb-2">
      <span class="text-[11px] font-bold text-amber-300 group-hover:text-white transition">Guru SMA MIFA</span>
      <span class="w-8 h-8 rounded-xl bg-amber-500/15 text-amber-400 flex items-center justify-center text-xs group-hover:scale-110 transition">
        <i class="fas fa-graduation-cap"></i>
      </span>
    </div>
    <div class="text-2xl font-black text-amber-300"><?php echo $countSMA; ?> <span class="text-xs font-normal text-slate-400">Guru</span></div>
    <div class="text-[10px] text-amber-400 font-semibold mt-1 flex items-center space-x-1">
      <span>Formal SMA Miftahul Arifin</span>
      <i class="fas fa-chevron-right text-[8px] opacity-70"></i>
    </div>
  </div>

  <!-- Card 4: Asatidz Madin -->
  <div onclick="filterGuru('madin')" id="stat-card-madin" class="guru-stat-card glass-panel p-4 rounded-2xl border border-teal-800/40 bg-[#041a14] hover:bg-[#06241e] hover:border-teal-500/60 transition cursor-pointer flex flex-col justify-between shadow-lg group">
    <div class="flex items-center justify-between mb-2">
      <span class="text-[11px] font-bold text-teal-300 group-hover:text-white transition">Asatidz Madin</span>
      <span class="w-8 h-8 rounded-xl bg-teal-500/15 text-teal-400 flex items-center justify-center text-xs group-hover:scale-110 transition">
        <i class="fas fa-book-reader"></i>
      </span>
    </div>
    <div class="text-2xl font-black text-teal-300"><?php echo $countMadin; ?> <span class="text-xs font-normal text-slate-400">Asatidz</span></div>
    <div class="text-[10px] text-teal-400 font-semibold mt-1 flex items-center space-x-1">
      <span>Madrasah Diniyah Salaf</span>
      <i class="fas fa-chevron-right text-[8px] opacity-70"></i>
    </div>
  </div>
</div>

<!-- ================= TOOLBAR FILTER & REAL-TIME SEARCH ================= -->
<div class="glass-panel p-3.5 rounded-2xl border border-emerald-800/40 bg-[#041a14] mb-6 flex flex-col md:flex-row md:items-center justify-between gap-3 shadow-md">
  
  <!-- Tab Filter Buttons -->
  <div class="flex flex-wrap items-center gap-1.5" id="guru-filter-tabs">
    <button type="button" onclick="filterGuru('all')" data-unit-tab="all" class="guru-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 <?php echo $activeUnit === 'all' ? 'bg-emerald-600 text-white shadow-md' : 'bg-emerald-950/60 text-slate-300 hover:text-white hover:bg-emerald-900/60 border border-emerald-800/50'; ?>">
      <i class="fas fa-users text-xs"></i>
      <span>Semua Guru</span>
      <span class="text-[10px] px-1.5 py-0.2 rounded-full bg-black/40 text-emerald-200"><?php echo $countAll; ?></span>
    </button>
    <button type="button" onclick="filterGuru('smp')" data-unit-tab="smp" class="guru-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 <?php echo $activeUnit === 'smp' ? 'bg-cyan-600 text-white shadow-md' : 'bg-emerald-950/60 text-slate-300 hover:text-white hover:bg-emerald-900/60 border border-emerald-800/50'; ?>">
      <i class="fas fa-school text-xs text-cyan-400"></i>
      <span>Guru SMP</span>
      <span class="text-[10px] px-1.5 py-0.2 rounded-full bg-black/40 text-cyan-200"><?php echo $countSMP; ?></span>
    </button>
    <button type="button" onclick="filterGuru('sma')" data-unit-tab="sma" class="guru-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 <?php echo $activeUnit === 'sma' ? 'bg-amber-600 text-white shadow-md' : 'bg-emerald-950/60 text-slate-300 hover:text-white hover:bg-emerald-900/60 border border-emerald-800/50'; ?>">
      <i class="fas fa-graduation-cap text-xs text-amber-400"></i>
      <span>Guru SMA</span>
      <span class="text-[10px] px-1.5 py-0.2 rounded-full bg-black/40 text-amber-200"><?php echo $countSMA; ?></span>
    </button>
    <button type="button" onclick="filterGuru('madin')" data-unit-tab="madin" class="guru-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 <?php echo $activeUnit === 'madin' ? 'bg-teal-600 text-white shadow-md' : 'bg-emerald-950/60 text-slate-300 hover:text-white hover:bg-emerald-900/60 border border-emerald-800/50'; ?>">
      <i class="fas fa-book-reader text-xs text-teal-400"></i>
      <span>Asatidz Madin</span>
      <span class="text-[10px] px-1.5 py-0.2 rounded-full bg-black/40 text-teal-200"><?php echo $countMadin; ?></span>
    </button>
  </div>

  <!-- Live Search Box -->
  <div class="relative w-full md:w-72">
    <input type="text" id="guru-search-input" oninput="applyGuruFilter()" placeholder="Cari nama, mapel, atau gelar..." class="w-full bg-[#02100c] border border-emerald-800/60 rounded-xl pl-9 pr-8 py-2 text-xs text-white placeholder-slate-400 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
    <i class="fas fa-search absolute left-3 top-2.5 text-xs text-emerald-400"></i>
    <button type="button" id="guru-search-clear" onclick="clearGuruSearch()" class="hidden absolute right-2.5 top-2 text-slate-400 hover:text-white text-xs">
      <i class="fas fa-times"></i>
    </button>
  </div>
</div>

<!-- ================= DAFTAR KARTU GURU / ASATIDZ ================= -->
<div id="guru-grid-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
  <?php if (empty($guruList)): ?>
    <div class="col-span-full py-12 text-center text-slate-400 italic glass-panel rounded-2xl border border-emerald-800/40 bg-[#041a14]">
      <i class="fas fa-user-slash text-4xl text-slate-500 mb-2"></i>
      <p class="text-sm font-semibold">Belum ada data guru terdaftar.</p>
    </div>
  <?php else: ?>
    <?php foreach ($guruList as $g): 
      $rawKat = strtoupper(trim($g['kategori'] ?? 'SMP'));
      $unitClass = 'smp';
      if ($rawKat === 'SMA') {
          $unitClass = 'sma';
      } elseif ($rawKat === 'MADIN') {
          $unitClass = 'madin';
      } elseif ($rawKat === 'TAHFIDZ') {
          $unitClass = 'tahfidz';
      }

      $searchData = strtolower(trim(($g['nama'] ?? '') . ' ' . ($g['jabatan'] ?? ($g['mapel'] ?? '')) . ' ' . ($g['pendidikan'] ?? '') . ' ' . $rawKat));
    ?>
      <div class="guru-card glass-panel p-5 rounded-2xl border border-emerald-800/40 bg-[#041a14] hover:border-emerald-500/40 flex flex-col justify-between shadow-lg transition-all duration-200" 
           data-unit="<?php echo $unitClass; ?>" 
           data-search="<?php echo htmlspecialchars($searchData); ?>">
        
        <!-- Header Card: Avatar, Nama, & Unit Badge -->
        <div>
          <div class="flex items-start justify-between gap-2">
            <div class="flex items-start space-x-3 min-w-0">
              <div class="w-12 h-12 rounded-xl <?php echo $unitClass === 'sma' ? 'bg-amber-950/80 text-amber-400 border border-amber-700/50' : ($unitClass === 'madin' ? 'bg-teal-950/80 text-teal-400 border border-teal-700/50' : 'bg-cyan-950/80 text-cyan-400 border border-cyan-700/50'); ?> flex items-center justify-center text-xl shrink-0">
                <?php if ($unitClass === 'sma'): ?>
                  <i class="fas fa-graduation-cap"></i>
                <?php elseif ($unitClass === 'madin'): ?>
                  <i class="fas fa-book-reader"></i>
                <?php else: ?>
                  <i class="fas fa-user-tie"></i>
                <?php endif; ?>
              </div>
              <div class="min-w-0">
                <div class="font-black text-white text-sm truncate" title="<?php echo htmlspecialchars($g['nama'] ?? ''); ?>">
                  <?php echo htmlspecialchars($g['nama'] ?? ''); ?>
                </div>
                <div class="text-[11px] text-emerald-400 font-semibold mt-0.5 truncate">
                  <?php echo htmlspecialchars($g['jabatan'] ?? ($g['mapel'] ?? 'Pengajar')); ?>
                </div>
                <div class="text-[10px] text-slate-400 mt-1 flex items-center space-x-1 truncate">
                  <i class="fas fa-graduation-cap text-amber-400/80 text-[10px]"></i>
                  <span class="truncate"><?php echo htmlspecialchars($g['pendidikan'] ?? 'S1 Pendidikan'); ?></span>
                </div>
              </div>
            </div>

            <!-- UNIT BADGE (SMP / SMA / MADIN) -->
            <?php if ($unitClass === 'smp'): ?>
              <span class="px-2.5 py-1 rounded-full bg-cyan-500/15 border border-cyan-500/30 text-cyan-300 text-[10px] font-black uppercase tracking-wider flex items-center space-x-1 shrink-0 shadow">
                <i class="fas fa-school text-[9px]"></i>
                <span>SMP</span>
              </span>
            <?php elseif ($unitClass === 'sma'): ?>
              <span class="px-2.5 py-1 rounded-full bg-amber-500/15 border border-amber-500/30 text-amber-300 text-[10px] font-black uppercase tracking-wider flex items-center space-x-1 shrink-0 shadow">
                <i class="fas fa-graduation-cap text-[9px]"></i>
                <span>SMA</span>
              </span>
            <?php elseif ($unitClass === 'madin'): ?>
              <span class="px-2.5 py-1 rounded-full bg-teal-500/15 border border-teal-500/30 text-teal-300 text-[10px] font-black uppercase tracking-wider flex items-center space-x-1 shrink-0 shadow">
                <i class="fas fa-book-open text-[9px]"></i>
                <span>MADIN</span>
              </span>
            <?php else: ?>
              <span class="px-2.5 py-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-[10px] font-black uppercase tracking-wider flex items-center space-x-1 shrink-0 shadow">
                <span>GURU</span>
              </span>
            <?php endif; ?>
          </div>
        </div>

        <!-- Sandi Login & Fitur Show/Hide/Copy -->
        <div class="mt-4 px-3 py-2 rounded-xl bg-black/40 border border-emerald-900/60 flex items-center justify-between text-xs">
          <div class="flex items-center space-x-1.5 overflow-hidden">
            <i class="fas fa-key text-amber-400 text-[10px]"></i>
            <span class="text-slate-400 text-[10px] uppercase font-bold tracking-wider">Sandi:</span>
            <span id="pass-display-<?php echo htmlspecialchars($g['id']); ?>" class="font-mono text-emerald-300 font-bold tracking-wider">••••••••</span>
            <span id="pass-raw-<?php echo htmlspecialchars($g['id']); ?>" class="hidden"><?php echo htmlspecialchars($g['password'] ?? 'guru123'); ?></span>
          </div>
          <div class="flex items-center space-x-1.5 shrink-0">
            <button type="button" onclick="toggleGuruPass('<?php echo htmlspecialchars($g['id']); ?>')" class="w-7 h-7 rounded-lg bg-emerald-950/80 hover:bg-emerald-800 text-slate-300 hover:text-white flex items-center justify-center text-xs transition border border-emerald-800/40" title="Lihat / Sembunyikan Sandi">
              <i id="pass-icon-<?php echo htmlspecialchars($g['id']); ?>" class="fas fa-eye"></i>
            </button>
            <button type="button" onclick="copyGuruPass('<?php echo htmlspecialchars($g['id']); ?>')" class="px-2.5 py-1 rounded-lg bg-amber-500/15 hover:bg-amber-500/30 text-amber-300 text-[10px] font-bold flex items-center space-x-1 transition border border-amber-500/30" title="Salin Sandi ke Clipboard">
              <i class="fas fa-copy"></i>
              <span>Salin</span>
            </button>
          </div>
        </div>

        <!-- Footer Card Action: Edit & Hapus -->
        <?php if ($userRole !== 'yayasan'): ?>
          <div class="mt-3.5 pt-2.5 border-t border-emerald-900/60 flex items-center justify-end space-x-2">
            <button type="button" onclick='openEditGuruModal(<?php echo json_encode($g, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)' class="px-3 py-1.5 rounded-xl bg-amber-500/15 hover:bg-amber-500/25 border border-amber-500/40 text-amber-300 hover:text-amber-200 text-[11px] font-bold flex items-center space-x-1.5 transition cursor-pointer">
              <i class="fas fa-edit"></i>
              <span>Edit</span>
            </button>
            <form method="POST" action="index.php?menu=guru" onsubmit="return confirm('Hapus data guru <?php echo htmlspecialchars(addslashes($g['nama'])); ?>?');" class="inline">
              <input type="hidden" name="action" value="delete_guru">
              <input type="hidden" name="id" value="<?php echo htmlspecialchars($g['id']); ?>">
              <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-500/15 hover:bg-rose-500/25 border border-rose-500/40 text-rose-400 hover:text-rose-300 text-[11px] font-bold flex items-center space-x-1.5 transition cursor-pointer">
                <i class="fas fa-trash"></i>
                <span>Hapus</span>
              </button>
            </form>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<!-- Empty State Filter Not Found -->
<div id="guru-empty-search" class="hidden py-12 text-center text-slate-400 glass-panel rounded-2xl border border-emerald-800/40 bg-[#041a14] mb-8">
  <i class="fas fa-search text-3xl text-emerald-500/50 mb-2"></i>
  <p class="text-sm font-bold text-white">Tidak Ada Guru Ditemukan</p>
  <p class="text-xs text-slate-400 mt-1">Tidak ada tenaga pendidik yang cocok dengan kata kunci atau filter terpilih.</p>
  <button type="button" onclick="resetAllGuruFilters()" class="mt-3 px-4 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs transition">
    Reset Semua Filter
  </button>
</div>

<!-- Modal Tambah Guru -->
<?php if ($userRole !== 'yayasan'): ?>
  <div id="modal-add-guru" class="hidden fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4">
    <div class="glass-panel w-full max-w-md rounded-3xl p-6 border border-emerald-600/40 bg-[#041d16] text-xs">
      <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60 mb-4">
        <h3 class="text-sm font-black text-white flex items-center space-x-2">
          <i class="fas fa-user-plus text-amber-400"></i>
          <span>Tambah Guru / Asatidz Baru</span>
        </h3>
        <button onclick="document.getElementById('modal-add-guru').classList.add('hidden');" class="text-slate-400 hover:text-white cursor-pointer"><i class="fas fa-times"></i></button>
      </div>
      <form method="POST" action="index.php?menu=guru" class="space-y-3">
        <input type="hidden" name="action" value="add_guru">
        <div>
          <label class="block font-bold text-slate-300 mb-1">Nama Lengkap & Gelar <span class="text-rose-400">*</span></label>
          <input type="text" name="nama" required placeholder="Contoh: Ustadz Ahmad Fauzi, S.Pd.I" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
        </div>
        <div>
          <label class="block font-bold text-slate-300 mb-1">Jabatan / Mata Pelajaran <span class="text-rose-400">*</span></label>
          <input type="text" name="jabatan" required placeholder="Contoh: Guru Matematika / Guru IPA / Wali Kelas" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
        </div>
        <div>
          <label class="block font-bold text-slate-300 mb-1">Unit Sekolah / Tingkat <span class="text-rose-400">*</span></label>
          <select name="kategori" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-semibold">
            <option value="SMP" selected>SMP Miftahul Arifin (Formal)</option>
            <option value="SMA">SMA Miftahul Arifin (Formal)</option>
            <option value="Madin">Madrasah Diniyah (Non-Formal / Salaf)</option>
            <option value="Tahfidz">Tahfidzul Qur'an</option>
            <option value="Semua">Semua Jenjang</option>
          </select>
        </div>
        <div>
          <label class="block font-bold text-slate-300 mb-1">Pendidikan Terakhir</label>
          <input type="text" name="pendidikan" placeholder="Contoh: S1 Pendidikan Matematika / S2 / Ma'had Aly" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
        </div>
        <div>
          <label class="block font-bold text-slate-300 mb-1">Kata Sandi Login <span class="text-rose-400">*</span></label>
          <input type="text" name="password" required value="guru123" placeholder="Masukkan kata sandi login guru..." class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono">
          <p class="text-[10px] text-slate-400 mt-1">Sandi ini digunakan saat login di portal Dewan Guru. Standar awal: <code class="text-amber-400 font-mono">guru123</code></p>
        </div>
        <div class="pt-3 flex justify-end space-x-2">
          <button type="button" onclick="document.getElementById('modal-add-guru').classList.add('hidden');" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 cursor-pointer">Batal</button>
          <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold cursor-pointer">Simpan Guru</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Edit Guru -->
  <div id="modal-edit-guru" class="hidden fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4">
    <div class="glass-panel w-full max-w-md rounded-3xl p-6 border border-amber-500/40 bg-[#041d16] text-xs shadow-2xl">
      <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60 mb-4">
        <h3 class="text-sm font-black text-white flex items-center space-x-2">
          <i class="fas fa-user-edit text-amber-400"></i>
          <span>Edit Data Guru & Asatidz</span>
        </h3>
        <button onclick="document.getElementById('modal-edit-guru').classList.add('hidden');" class="text-slate-400 hover:text-white cursor-pointer"><i class="fas fa-times"></i></button>
      </div>
      <form method="POST" action="index.php?menu=guru" class="space-y-3">
        <input type="hidden" name="action" value="edit_guru">
        <input type="hidden" name="id" id="edit-guru-id">
        <div>
          <label class="block font-bold text-slate-300 mb-1">Nama Lengkap & Gelar <span class="text-rose-400">*</span></label>
          <input type="text" name="nama" id="edit-guru-nama" required class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
        </div>
        <div>
          <label class="block font-bold text-slate-300 mb-1">Jabatan / Mata Pelajaran <span class="text-rose-400">*</span></label>
          <input type="text" name="jabatan" id="edit-guru-jabatan" required class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
        </div>
        <div>
          <label class="block font-bold text-slate-300 mb-1">Unit Sekolah / Tingkat <span class="text-rose-400">*</span></label>
          <select name="kategori" id="edit-guru-kategori" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-semibold">
            <option value="SMP">SMP Miftahul Arifin (Formal)</option>
            <option value="SMA">SMA Miftahul Arifin (Formal)</option>
            <option value="Madin">Madrasah Diniyah (Non-Formal / Salaf)</option>
            <option value="Tahfidz">Tahfidzul Qur'an</option>
            <option value="Semua">Semua Jenjang</option>
          </select>
        </div>
        <div>
          <label class="block font-bold text-slate-300 mb-1">Pendidikan Terakhir</label>
          <input type="text" name="pendidikan" id="edit-guru-pendidikan" placeholder="Contoh: S1 Tarbiyah / Ma'had Aly..." class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
        </div>
        <div>
          <label class="block font-bold text-slate-300 mb-1">Kata Sandi Login <span class="text-rose-400">*</span></label>
          <input type="text" name="password" id="edit-guru-password" required class="w-full bg-[#031510] border border-amber-500/50 rounded-xl px-3 py-2 text-white font-mono">
          <p class="text-[10px] text-slate-400 mt-1">Ubah kata sandi ini jika guru meminta reset sandi akun.</p>
        </div>
        <div class="pt-3 flex justify-end space-x-2">
          <button type="button" onclick="document.getElementById('modal-edit-guru').classList.add('hidden');" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 cursor-pointer">Batal</button>
          <button type="submit" class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold transition cursor-pointer">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<script>
  let currentGuruFilter = '<?php echo $activeUnit; ?>';

  function filterGuru(unit) {
    currentGuruFilter = unit;
    
    // Update Tab Styles
    const tabs = document.querySelectorAll('.guru-tab-btn');
    tabs.forEach(tab => {
      const u = tab.getAttribute('data-unit-tab');
      if (u === unit) {
        if (unit === 'smp') {
          tab.className = 'guru-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 bg-cyan-600 text-white shadow-md';
        } else if (unit === 'sma') {
          tab.className = 'guru-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 bg-amber-600 text-white shadow-md';
        } else if (unit === 'madin') {
          tab.className = 'guru-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 bg-teal-600 text-white shadow-md';
        } else {
          tab.className = 'guru-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 bg-emerald-600 text-white shadow-md';
        }
      } else {
        tab.className = 'guru-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 bg-emerald-950/60 text-slate-300 hover:text-white hover:bg-emerald-900/60 border border-emerald-800/50';
      }
    });

    // Update Stat Cards Highlight
    const statCards = document.querySelectorAll('.guru-stat-card');
    statCards.forEach(c => {
      c.classList.remove('ring-2', 'ring-emerald-400', 'ring-cyan-400', 'ring-amber-400', 'ring-teal-400');
    });
    const activeStat = document.getElementById('stat-card-' + unit);
    if (activeStat) {
      if (unit === 'smp') activeStat.classList.add('ring-2', 'ring-cyan-400');
      else if (unit === 'sma') activeStat.classList.add('ring-2', 'ring-amber-400');
      else if (unit === 'madin') activeStat.classList.add('ring-2', 'ring-teal-400');
      else activeStat.classList.add('ring-2', 'ring-emerald-400');
    }

    applyGuruFilter();

    // Update URL parameter without reload
    const url = new URL(window.location.href);
    if (unit === 'all') {
      url.searchParams.delete('unit');
    } else {
      url.searchParams.set('unit', unit);
    }
    window.history.replaceState({}, '', url.toString());
  }

  function applyGuruFilter() {
    const searchInput = document.getElementById('guru-search-input');
    const clearBtn = document.getElementById('guru-search-clear');
    const query = searchInput ? searchInput.value.toLowerCase().trim() : '';

    if (clearBtn) {
      if (query.length > 0) clearBtn.classList.remove('hidden');
      else clearBtn.classList.add('hidden');
    }

    const cards = document.querySelectorAll('.guru-card');
    let visibleCount = 0;

    cards.forEach(card => {
      const cardUnit = card.getAttribute('data-unit') || 'smp';
      const searchData = card.getAttribute('data-search') || '';

      const matchUnit = (currentGuruFilter === 'all' || cardUnit === currentGuruFilter);
      const matchSearch = (query === '' || searchData.indexOf(query) !== -1);

      if (matchUnit && matchSearch) {
        card.classList.remove('hidden');
        visibleCount++;
      } else {
        card.classList.add('hidden');
      }
    });

    const emptyBox = document.getElementById('guru-empty-search');
    if (emptyBox) {
      if (visibleCount === 0 && cards.length > 0) {
        emptyBox.classList.remove('hidden');
      } else {
        emptyBox.classList.add('hidden');
      }
    }
  }

  function clearGuruSearch() {
    const input = document.getElementById('guru-search-input');
    if (input) {
      input.value = '';
      applyGuruFilter();
      input.focus();
    }
  }

  function resetAllGuruFilters() {
    clearGuruSearch();
    filterGuru('all');
  }

  function toggleGuruPass(id) {
    const disp = document.getElementById('pass-display-' + id);
    const raw = document.getElementById('pass-raw-' + id);
    const icon = document.getElementById('pass-icon-' + id);
    if (!disp || !raw || !icon) return;

    if (raw.classList.contains('hidden')) {
      raw.classList.remove('hidden');
      disp.classList.add('hidden');
      icon.className = 'fas fa-eye-slash text-amber-400';
    } else {
      raw.classList.add('hidden');
      disp.classList.remove('hidden');
      icon.className = 'fas fa-eye';
    }
  }

  function copyGuruPass(id) {
    const raw = document.getElementById('pass-raw-' + id);
    if (!raw) return;
    const pass = raw.textContent.trim();
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(pass).then(() => {
        alert('Kata sandi berhasil disalin ke clipboard: ' + pass);
      }).catch(() => {
        prompt('Salin kata sandi berikut:', pass);
      });
    } else {
      prompt('Salin kata sandi berikut:', pass);
    }
  }

  function openEditGuruModal(guru) {
    if (!guru) return;
    document.getElementById('edit-guru-id').value = guru.id || '';
    document.getElementById('edit-guru-nama').value = guru.nama || '';
    document.getElementById('edit-guru-jabatan').value = guru.jabatan || guru.mapel || '';
    document.getElementById('edit-guru-kategori').value = guru.kategori || 'SMP';
    document.getElementById('edit-guru-pendidikan').value = guru.pendidikan || '';
    document.getElementById('edit-guru-password').value = guru.password || 'guru123';

    document.getElementById('modal-edit-guru').classList.remove('hidden');
  }

  // Apply initial filter if unit parameter exists
  document.addEventListener('DOMContentLoaded', function() {
    if (currentGuruFilter !== 'all') {
      filterGuru(currentGuruFilter);
    }
  });
</script>
