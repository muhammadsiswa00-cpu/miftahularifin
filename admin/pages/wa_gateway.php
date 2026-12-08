<?php
// ==============================================================================
// MODUL PENGATURAN WHATSAPP GATEWAY OTOMATIS
// ==============================================================================
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($userRole === 'yayasan') {
        $error_msg = 'Akses Ditolak: Akun Pimpinan & Yayasan bersifat Read-Only.';
    } else {
        if ($action === 'save_wa_config') {
            save_wa_config($_POST);
            $success_msg = "Pengaturan WhatsApp Gateway berhasil diperbarui!";
            $waConfig = get_wa_config();
        } elseif ($action === 'test_wa') {
            $target = trim($_POST['test_number'] ?? '');
            $pesan = trim($_POST['test_pesan'] ?? '');
            $res = send_wa_message($target, $pesan);
            if (!empty($res['success'])) {
                $success_msg = "Berhasil: Pesan uji coba WhatsApp berhasil dikirim ke " . htmlspecialchars($target);
            } else {
                $errDetail = $res['error'] ?? (is_string($res['response'] ?? null) ? $res['response'] : ($res['response']['message'] ?? 'Periksa koneksi gateway atau konfigurasi API.'));
                $error_msg = "Gagal kirim pesan: " . htmlspecialchars($errDetail);
            }
        }
    }
}
$currentProvider = strtolower($waConfig['provider'] ?? 'gowa');
$autoWaRfid = (($waConfig['auto_wa_rfid'] ?? '1') === '1');
?>
        <div class="mb-6">
          <h2 class="text-xl sm:text-2xl font-black text-white flex items-center space-x-2">
            <span class="w-10 h-10 rounded-xl bg-emerald-600/30 text-emerald-400 flex items-center justify-center">
              <i class="fab fa-whatsapp"></i>
            </span>
            <span>Pengaturan WhatsApp Gateway Otomatis</span>
          </h2>
          <p class="text-xs text-slate-400 mt-1">Konfigurasi WA Gateway (GOWA / Fonnte / Wablas), batas jam masuk &amp; pulang, serta notifikasi otomatis saat siswa menempelkan kartu absen.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8 text-xs">
          <!-- Form Config WA -->
          <div class="glass-panel p-6 rounded-3xl border border-emerald-800/40 bg-[#041a14] shadow-2xl">
            <h3 class="text-sm font-black text-white mb-4 flex items-center space-x-2">
              <i class="fas fa-sliders-h text-amber-400"></i>
              <span>Konfigurasi Provider &amp; Koneksi API</span>
            </h3>
            <form method="POST" action="index.php?menu=wa_gateway" class="space-y-4">
              <input type="hidden" name="action" value="save_wa_config">
              <div>
                <label class="block font-bold text-slate-300 mb-1">Penyedia WA Gateway (Provider)</label>
                <select name="provider" id="waProviderSelect" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white">
                  <option value="gowa" <?php echo $currentProvider === 'gowa' ? 'selected' : ''; ?>>GOWA - Go WhatsApp Web Multidevice (Rekomendasi)</option>
                  <option value="fonnte" <?php echo $currentProvider === 'fonnte' ? 'selected' : ''; ?>>Fonnte</option>
                  <option value="wablas" <?php echo $currentProvider === 'wablas' ? 'selected' : ''; ?>>Wablas</option>
                </select>
              </div>

              <!-- Field Khusus GOWA -->
              <div id="gowaFields" class="space-y-3 <?php echo $currentProvider === 'gowa' ? '' : 'hidden'; ?>">
                <div>
                  <label class="block font-bold text-slate-300 mb-1">URL Server GOWA</label>
                  <input type="url" name="gowa_url" value="<?php echo htmlspecialchars($waConfig['gowa_url'] ?? 'http://localhost:3000'); ?>" placeholder="http://localhost:3000" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono">
                  <p class="text-[11px] text-slate-400 mt-1">Alamat REST API GOWA yang aktif (tanpa garis miring di akhir).</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Username Basic Auth <span class="text-slate-500 font-normal">(Opsional)</span></label>
                    <input type="text" name="gowa_user" value="<?php echo htmlspecialchars($waConfig['gowa_user'] ?? ''); ?>" placeholder="admin" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono">
                  </div>
                  <div>
                    <label class="block font-bold text-slate-300 mb-1">Password Basic Auth <span class="text-slate-500 font-normal">(Opsional)</span></label>
                    <input type="password" name="gowa_pass" value="<?php echo htmlspecialchars($waConfig['gowa_pass'] ?? ''); ?>" placeholder="••••••••" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono">
                  </div>
                </div>
                <div>
                  <label class="block font-bold text-slate-300 mb-1">Device ID <span class="text-slate-500 font-normal">(Opsional, Multi-Account v8+)</span></label>
                  <input type="text" name="gowa_device_id" value="<?php echo htmlspecialchars($waConfig['gowa_device_id'] ?? ''); ?>" placeholder="Kosongkan jika hanya 1 perangkat" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono">
                </div>
              </div>

              <!-- Field Khusus Fonnte / Wablas -->
              <div id="tokenFields" class="<?php echo $currentProvider === 'gowa' ? 'hidden' : ''; ?>">
                <label class="block font-bold text-slate-300 mb-1">API Key / Token WhatsApp</label>
                <input type="text" name="token" value="<?php echo htmlspecialchars($waConfig['token'] ?? ''); ?>" placeholder="Contoh: yVz194xxxx..." class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono">
              </div>

              <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                <div>
                  <label class="block font-bold text-slate-300 mb-1">Batas Jam Masuk (WIB)</label>
                  <input type="time" name="jam_masuk" value="<?php echo htmlspecialchars($waConfig['jam_masuk'] ?? '07:15'); ?>" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono">
                </div>
                <div>
                  <label class="block font-bold text-slate-300 mb-1">Batas Jam Pulang (WIB)</label>
                  <input type="time" name="jam_pulang" value="<?php echo htmlspecialchars($waConfig['jam_pulang'] ?? '16:30'); ?>" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono">
                </div>
                <div class="col-span-2 sm:col-span-1">
                  <label class="block font-bold text-slate-300 mb-1">Jeda Pulang (Menit)</label>
                  <input type="number" min="1" max="720" name="jeda_pulang_menit" value="<?php echo htmlspecialchars((string)($waConfig['jeda_pulang_menit'] ?? 45)); ?>" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono">
                </div>
              </div>

              <!-- Toggle Auto WA saat tap kartu -->
              <label class="flex items-start space-x-3 p-3 rounded-2xl bg-[#031510] border border-emerald-800/50 cursor-pointer">
                <input type="checkbox" name="auto_wa_rfid" value="1" <?php echo $autoWaRfid ? 'checked' : ''; ?> class="mt-0.5 w-4 h-4 rounded accent-emerald-500">
                <div>
                  <span class="block font-bold text-emerald-300">Kirim WA Otomatis Saat Tap Kartu RFID</span>
                  <span class="block text-[11px] text-slate-400">Saat siswa menempelkan kartu absen datang atau pulang, notifikasi langsung dikirim otomatis ke nomor WhatsApp orang tua masing-masing tanpa kirim manual.</span>
                </div>
              </label>

              <!-- Kustomisasi Template Pesan -->
              <details class="rounded-2xl bg-[#031510] border border-emerald-900/60 p-3">
                <summary class="cursor-pointer font-bold text-slate-300 select-none">Kustomisasi Template Pesan Datang &amp; Pulang (Opsional)</summary>
                <div class="space-y-3 mt-3">
                  <div>
                    <label class="block font-bold text-slate-400 mb-1">Template Absen Datang</label>
                    <textarea name="template_masuk" rows="2" class="w-full bg-[#041a14] border border-emerald-800/60 rounded-xl p-2 text-white"><?php echo htmlspecialchars($waConfig['template_masuk'] ?? ''); ?></textarea>
                  </div>
                  <div>
                    <label class="block font-bold text-slate-400 mb-1">Template Absen Pulang</label>
                    <textarea name="template_pulang" rows="2" class="w-full bg-[#041a14] border border-emerald-800/60 rounded-xl p-2 text-white"><?php echo htmlspecialchars($waConfig['template_pulang'] ?? ''); ?></textarea>
                  </div>
                  <div>
                    <label class="block font-bold text-slate-400 mb-1">Template Absen Pulang Telat</label>
                    <textarea name="template_pulang_telat" rows="2" class="w-full bg-[#041a14] border border-emerald-800/60 rounded-xl p-2 text-white"><?php echo htmlspecialchars($waConfig['template_pulang_telat'] ?? ''); ?></textarea>
                  </div>
                  <p class="text-[11px] text-slate-500">Placeholder tersedia: <code>{NAMA}</code>, <code>{KELAS}</code>, <code>{WAKTU}</code>, <code>{STATUS}</code>, <code>{NIS}</code>, <code>{PETUGAS}</code>.</p>
                </div>
              </details>

              <div class="pt-2">
                <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold transition shadow-lg">
                  Simpan Konfigurasi WA
                </button>
              </div>
            </form>
          </div>

          <!-- Uji Coba Pengiriman Pesan WA -->
          <div class="glass-panel p-6 rounded-3xl border border-emerald-800/40 bg-[#041a14] shadow-2xl flex flex-col justify-between">
            <div>
              <h3 class="text-sm font-black text-white mb-4 flex items-center space-x-2">
                <i class="fas fa-paper-plane text-cyan-400"></i>
                <span>Uji Coba Pengiriman Pesan Langsung</span>
              </h3>
              <form method="POST" action="index.php?menu=wa_gateway" class="space-y-4">
                <input type="hidden" name="action" value="test_wa">
                <div>
                  <label class="block font-bold text-slate-300 mb-1">Nomor WhatsApp Tujuan (Format: 08xxxx)</label>
                  <input type="text" name="test_number" required placeholder="08xxxxxxxxxx" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl px-3 py-2 text-white font-mono">
                </div>
                <div>
                  <label class="block font-bold text-slate-300 mb-1">Isi Pesan Uji Coba</label>
                  <textarea name="test_pesan" rows="3" class="w-full bg-[#031510] border border-emerald-800/60 rounded-xl p-3 text-white">Assalamu'alaikum Warahmatullah, ini adalah pesan uji coba WhatsApp Gateway WEB MIFA PP Miftahul Arifin.</textarea>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-500 hover:from-emerald-500 hover:to-teal-400 text-white font-bold transition shadow-lg">
                  <i class="fab fa-whatsapp"></i> Kirim Pesan Tes Sekarang
                </button>
              </form>
            </div>

            <div class="p-3 rounded-2xl bg-[#031510] border border-emerald-900/60 text-[11px] text-slate-400 mt-4 space-y-1">
              <div><strong class="text-amber-400">Tips GOWA:</strong> Pastikan aplikasi <strong>GOWA</strong> sudah berjalan (misal <code>http://localhost:3000</code>) dan perangkat WhatsApp sudah login / scan QR.</div>
              <div><strong class="text-emerald-400">Auto-WA Absen:</strong> Pastikan setiap data santri memiliki nomor <strong>WA Wali / Orang Tua</strong> yang aktif agar notifikasi datang &amp; pulang terkirim otomatis saat kartu ditempel.</div>
            </div>
          </div>
        </div>

        <script>
          (function () {
            const selectEl = document.getElementById('waProviderSelect');
            const gowaFields = document.getElementById('gowaFields');
            const tokenFields = document.getElementById('tokenFields');
            if (!selectEl || !gowaFields || !tokenFields) return;

            function syncProviderFields() {
              const isGowa = selectEl.value === 'gowa';
              gowaFields.classList.toggle('hidden', !isGowa);
              tokenFields.classList.toggle('hidden', isGowa);
            }

            selectEl.addEventListener('change', syncProviderFields);
            syncProviderFields();
          })();
        </script>
