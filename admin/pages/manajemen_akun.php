<?php
// ==============================================================================
// MODUL MANAJEMEN AKUN & ROLE PENGGUNA
// ==============================================================================
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($userRole === 'yayasan') {
        $error_msg = 'Akses Ditolak: Akun Pimpinan & Yayasan bersifat Read-Only.';
    } else {
        if ($action === 'add_user') {
            add_user_account($_POST);
            $success_msg = "Akun pengguna baru (" . htmlspecialchars($_POST['username'] ?? '') . ") berhasil ditambahkan.";
            $usersList = get_all_users();
        } elseif ($action === 'delete_user') {
            $id = $_POST['id'] ?? '';
            delete_user_account($id);
            $success_msg = "Akun pengguna berhasil dihapus.";
            $usersList = get_all_users();
        }
    }
}
?>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
          <div>
            <h2 class="text-xl sm:text-2xl font-black text-white flex items-center space-x-2">
              <span class="w-10 h-10 rounded-xl bg-blue-600/30 text-blue-400 flex items-center justify-center">
                <i class="fas fa-users-cog"></i>
              </span>
              <span>Manajemen Akun & Role Login Terpadu</span>
            </h2>
            <p class="text-xs text-slate-400 mt-1">Kelola akun akses sistem untuk Admin, Guru, Guru Piket, Yayasan, dan Wali Santri.</p>
          </div>
          <button onclick="document.getElementById('modal-add-user').classList.remove('hidden');" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow flex items-center space-x-1.5 transition">
            <i class="fas fa-user-plus"></i>
            <span>Tambah Akun Baru</span>
          </button>
        </div>

        <div class="glass-panel rounded-3xl border border-emerald-900/60 overflow-hidden bg-[#041a14] shadow-2xl">
          <div class="overflow-x-auto text-xs">
            <table class="w-full text-left border-collapse">
              <thead>
                <tr class="bg-[#031510] border-b border-emerald-900/70 text-slate-400 uppercase text-[10px] font-bold">
                  <th class="py-3 px-4">Nama Lengkap & User</th>
                  <th class="py-3 px-4">Peran (Role)</th>
                  <th class="py-3 px-4">Email / No. WA</th>
                  <th class="py-3 px-4">Password</th>
                  <th class="py-3 px-4 text-center">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-emerald-950/60">
                <?php foreach ($usersList as $u): ?>
                  <tr class="hover:bg-emerald-900/20 transition">
                    <td class="py-3 px-4">
                      <div class="font-bold text-white"><?php echo htmlspecialchars($u['nama_lengkap'] ?? ''); ?></div>
                      <span class="text-[10px] font-mono text-amber-400 font-bold">@<?php echo htmlspecialchars($u['username'] ?? ''); ?></span>
                    </td>
                    <td class="py-3 px-4">
                      <?php
                        $r = $u['role'] ?? 'guru';
                        $rl = $r === 'admin' ? 'bg-amber-950 text-amber-300' : ($r === 'guru_piket' ? 'bg-cyan-950 text-cyan-300' : ($r === 'yayasan' ? 'bg-indigo-950 text-indigo-300' : 'bg-emerald-950 text-emerald-300'));
                      ?>
                      <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold <?php echo $rl; ?>"><?php echo htmlspecialchars(strtoupper($r)); ?></span>
                    </td>
                    <td class="py-3 px-4 font-mono text-slate-300"><?php echo htmlspecialchars($u['email_wa'] ?? '-'); ?></td>
                    <td class="py-3 px-4 font-mono text-slate-400"><?php echo htmlspecialchars($u['password'] ?? '******'); ?></td>
                    <td class="py-3 px-4 text-center">
                      <?php if (($u['username'] ?? '') !== 'admin'): ?>
                        <form method="POST" action="index.php?menu=manajemen_akun" onsubmit="return confirm('Hapus akun pengguna ini?');">
                          <input type="hidden" name="action" value="delete_user">
                          <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                          <button type="submit" class="text-rose-400 hover:text-rose-300 text-xs"><i class="fas fa-trash"></i></button>
                        </form>
                      <?php else: ?>
                        <span class="text-[10px] text-slate-500 font-bold">Master</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Modal Tambah Akun -->
        <div id="modal-add-user" class="hidden fixed inset-0 z-50 bg-black/70 flex items-center justify-center p-4">
          <div class="glass-panel w-full max-w-md rounded-3xl p-6 border border-emerald-600/40 bg-[#041d16] text-xs">
            <div class="flex items-center justify-between pb-3 border-b border-emerald-900/60 mb-4">
              <h3 class="text-sm font-black text-white flex items-center space-x-2">
                <i class="fas fa-user-plus text-blue-400"></i>
                <span>Tambah Akun Pengguna Baru</span>
              </h3>
              <button onclick="document.getElementById('modal-add-user').classList.add('hidden');" class="text-slate-400 hover:text-white"><i class="fas fa-times"></i></button>
            </div>
            <form method="POST" action="index.php?menu=manajemen_akun" class="space-y-3">
              <input type="hidden" name="action" value="add_user">
              <div>
                <label class="block font-bold text-slate-300 mb-1">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" required class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
              </div>
              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block font-bold text-slate-300 mb-1">Username Login</label>
                  <input type="text" name="username" required class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono">
                </div>
                <div>
                  <label class="block font-bold text-slate-300 mb-1">Password</label>
                  <input type="text" name="password" required class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono">
                </div>
              </div>
              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block font-bold text-slate-300 mb-1">Peran (Role)</label>
                  <select name="role" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                    <option value="admin">Administrator Utama</option>
                    <option value="guru">Dewan Guru / Asatidz</option>
                    <option value="guru_piket">Petugas Guru Piket</option>
                    <option value="yayasan">Pimpinan & Yayasan</option>
                    <option value="wali">Wali Santri</option>
                  </select>
                </div>
                <div>
                  <label class="block font-bold text-slate-300 mb-1">Nomor WhatsApp / Email</label>
                  <input type="text" name="email_wa" placeholder="08xxxxxxxxxx" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono">
                </div>
              </div>
              <div class="pt-3 flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('modal-add-user').classList.add('hidden');" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold">Simpan Akun</button>
              </div>
            </form>
          </div>
        </div>

      <!-- ========================================================================= -->
      <!-- VIEW: PENGATURAN WA GATEWAY (ADMIN)                                       -->
      <!-- ========================================================================= -->
