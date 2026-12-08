/**
 * Jadwal Sholat & Live Time Tracker (Standar Kemenag RI / MABIMS)
 * Pondok Pesantren Miftahul Arifin Patokan Bantaran Kab. Probolinggo
 * 
 * Perhitungan astronomis presisi tinggi (Hisab Rukyat Kemenag RI):
 * - Subuh: -20°
 * - Ashar: Shafi'i (Bayangan = 1 x tinggi objek + bayangan istiwa')
 * - Maghrib: -0.833° (Terbenam piringan atas matahari + refraksi atmosfer)
 * - Isya: -18°
 * - Ihtiyat / Pengaman: +2 menit (standar Kementerian Agama RI)
 */

const CityLocations = {
  'probolinggo_kab': {
    name: 'KAB. PROBOLINGGO (Bantaran & Sekitarnya)',
    shortName: 'KAB. PROBOLINGGO',
    lat: -7.8188,
    lng: 113.1950,
    tz: 7
  },
  'probolinggo_kota': {
    name: 'KOTA PROBOLINGGO',
    shortName: 'KOTA PROBOLINGGO',
    lat: -7.7543,
    lng: 113.2166,
    tz: 7
  },
  'pasuruan_kab': {
    name: 'KAB. PASURUAN',
    shortName: 'KAB. PASURUAN',
    lat: -7.6453,
    lng: 112.9075,
    tz: 7
  },
  'lumajang_kab': {
    name: 'KAB. LUMAJANG',
    shortName: 'KAB. LUMAJANG',
    lat: -8.1331,
    lng: 113.2246,
    tz: 7
  },
  'jember_kab': {
    name: 'KAB. JEMBER',
    shortName: 'KAB. JEMBER',
    lat: -8.1724,
    lng: 113.6995,
    tz: 7
  },
  'surabaya_kota': {
    name: 'KOTA SURABAYA',
    shortName: 'KOTA SURABAYA',
    lat: -7.2575,
    lng: 112.7521,
    tz: 7
  },
  'malang_kota': {
    name: 'KOTA MALANG',
    shortName: 'KOTA MALANG',
    lat: -7.9666,
    lng: 112.6326,
    tz: 7
  },
  'kediri_kab': {
    name: 'KAB. KEDIRI',
    shortName: 'KAB. KEDIRI',
    lat: -7.8480,
    lng: 112.0178,
    tz: 7
  }
};

const AccuratePrayTimes = {
  fixAngle: (a) => {
    a = a - 360.0 * Math.floor(a / 360.0);
    return a < 0 ? a + 360.0 : a;
  },
  fixHour: (a) => {
    a = a - 24.0 * Math.floor(a / 24.0);
    return a < 0 ? a + 24.0 : a;
  },
  degToRad: (d) => (d * Math.PI) / 180.0,
  radToDeg: (r) => (r * 180.0) / Math.PI,
  dsin: function(d) { return Math.sin(this.degToRad(d)); },
  dcos: function(d) { return Math.cos(this.degToRad(d)); },
  dtan: function(d) { return Math.tan(this.degToRad(d)); },
  darcsin: function(x) { return this.radToDeg(Math.asin(x)); },
  darccos: function(x) { return this.radToDeg(Math.acos(x)); },
  darctan: function(x) { return this.radToDeg(Math.atan(x)); },
  darctan2: function(y, x) { return this.radToDeg(Math.atan2(y, x)); },
  darccot: function(x) { return this.radToDeg(Math.atan(1.0 / x)); },

  // Posisi deklinasi & perata waktu matahari
  sunPosition: function(jd) {
    const D = jd - 2451545.0;
    const g = this.fixAngle(357.529 + 0.98560028 * D);
    const q = this.fixAngle(280.459 + 0.98564736 * D);
    const L = this.fixAngle(q + 1.915 * this.dsin(g) + 0.020 * this.dsin(2 * g));
    const e = 23.439 - 0.00000036 * D;
    const d = this.darcsin(this.dsin(e) * this.dsin(L));
    let ra = this.darctan2(this.dcos(e) * this.dsin(L), this.dcos(L)) / 15.0;
    ra = this.fixHour(ra);
    const EqT = q / 15.0 - ra;
    return { declination: d, equation: EqT };
  },

  // Hitung jadwal sholat lengkap
  getTimes: function(date, lat, lng, tz = 7) {
    const year = date.getFullYear();
    const month = date.getMonth() + 1;
    const day = date.getDate();
    let y = year, m = month;
    if (m <= 2) { y -= 1; m += 12; }
    const a = Math.floor(y / 100);
    const b = 2 - a + Math.floor(a / 4);
    const jd = Math.floor(365.25 * (y + 4716)) + Math.floor(30.6001 * (m + 1)) + day + b - 1524.5;

    const sp = this.sunPosition(jd);
    // Waktu Dzuhur (Istiwa' / Meridium Transit)
    const noon = this.fixHour(12.0 + tz - lng / 15.0 - sp.equation);

    // Sudut waktu sudut matahari
    const hourAngle = (alpha) => {
      const dec = sp.declination;
      const cosH = (this.dsin(alpha) - this.dsin(lat) * this.dsin(dec)) / (this.dcos(lat) * this.dcos(dec));
      if (cosH > 1 || cosH < -1) return 0;
      return this.darccos(cosH) / 15.0;
    };

    // Subuh (-20°)
    const hSubuh = hourAngle(-20.0);
    const subuh = noon - hSubuh;

    // Terbit (-0.833°)
    const hTerbit = hourAngle(-0.833);
    const terbit = noon - hTerbit;

    // Ashar (Shafi'i: cot(alpha) = 1 + tan|lat - dec|)
    const alphaAshar = this.darccot(1.0 + this.dtan(Math.abs(lat - sp.declination)));
    const hAshar = hourAngle(alphaAshar);
    const ashar = noon + hAshar;

    // Maghrib (-0.833°)
    const hMaghrib = hourAngle(-0.833);
    const maghrib = noon + hMaghrib;

    // Isya (-18°)
    const hIsya = hourAngle(-18.0);
    const isya = noon + hIsya;

    // Format HH:mm dengan penambahan 2 menit ihtiyat Kemenag
    const fmt = (hFraction) => {
      if (hFraction == null || isNaN(hFraction)) return "00:00";
      let totMin = Math.round(hFraction * 60) + 2; // +2 menit pengaman/ihtiyat
      totMin = (totMin + 24 * 60) % (24 * 60);
      const hh = String(Math.floor(totMin / 60)).padStart(2, '0');
      const mm = String(totMin % 60).padStart(2, '0');
      return `${hh}:${mm}`;
    };

    return {
      subuh: fmt(subuh),
      terbit: fmt(terbit),
      dzuhur: fmt(noon),
      ashar: fmt(ashar),
      maghrib: fmt(maghrib),
      isya: fmt(isya)
    };
  }
};

// Ambil waktu WIB (Asia/Jakarta, UTC+7) presisi
function getWIBDate() {
  const now = new Date();
  try {
    return new Date(now.toLocaleString('en-US', { timeZone: 'Asia/Jakarta' }));
  } catch (e) {
    return now;
  }
}

// Konversi format Hijriah
function getHijriDate(date = new Date()) {
  try {
    const formatter = new Intl.DateTimeFormat('id-ID-u-ca-islamic-umalqura', {
      day: 'numeric',
      month: 'long',
      year: 'numeric'
    });
    let formatted = formatter.format(date);
    // Hapus akhiran H / Hijriah jika sudah ada, lalu pastikan berakhiran tepat satu "H"
    formatted = formatted.replace(/\s*H$/i, '').trim();
    return formatted + " H";
  } catch (e) {
    return "14 Jumadilakhir 1448 H";
  }
}

// Inisialisasi Realtime Clock & Jadwal Sholat
function initPrayerClock() {
  const clockEl = document.getElementById('live-clock');
  const hijriEl = document.getElementById('hijri-badge');
  const countdownEl = document.getElementById('prayer-countdown');
  const dateEl = document.getElementById('current-date');
  const locationSelect = document.getElementById('location-selector');

  let currentKey = locationSelect ? locationSelect.value : 'probolinggo_kab';

  function update() {
    const wibNow = getWIBDate();
    
    // 1. Live Clock WIB (HH.MM.SS WIB)
    const hours = String(wibNow.getHours()).padStart(2, '0');
    const mins = String(wibNow.getMinutes()).padStart(2, '0');
    const secs = String(wibNow.getSeconds()).padStart(2, '0');
    if (clockEl) {
      clockEl.innerHTML = `<i class="far fa-clock text-amber-400 mr-1.5"></i> ${hours}.${mins}.${secs} WIB`;
    }

    // 2. Hijri Date
    if (hijriEl) {
      hijriEl.innerHTML = `<i class="fas fa-moon text-emerald-400 mr-1.5"></i> ${getHijriDate(wibNow)}`;
    }

    // 3. Tanggal Masehi Hari Ini
    if (dateEl) {
      const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
      const dayName = days[wibNow.getDay()];
      const d = String(wibNow.getDate()).padStart(2, '0');
      const m = String(wibNow.getMonth() + 1).padStart(2, '0');
      const y = wibNow.getFullYear();
      dateEl.textContent = `${dayName}, ${d}/${m}/${y}`;
    }

    // 4. Hitung Jadwal Sholat Sesuai Kota/Kabupaten Terpilih
    const city = CityLocations[currentKey] || CityLocations['probolinggo_kab'];
    const times = AccuratePrayTimes.getTimes(wibNow, city.lat, city.lng, city.tz);

    // Tampilkan jam sholat ke UI
    ['subuh', 'dzuhur', 'ashar', 'maghrib', 'isya'].forEach(p => {
      const el = document.getElementById(`time-${p}`);
      if (el) el.textContent = times[p];
    });

    // 5. Tentukan Sholat yang Sedang Berjalan & Hitung Mundur Sholat Berikutnya
    const toMinutes = (timeStr) => {
      const [h, m] = timeStr.split(':').map(Number);
      return h * 60 + m;
    };

    const prayerMinutes = {
      subuh: toMinutes(times.subuh),
      dzuhur: toMinutes(times.dzuhur),
      ashar: toMinutes(times.ashar),
      maghrib: toMinutes(times.maghrib),
      isya: toMinutes(times.isya)
    };

    const nowMinutes = wibNow.getHours() * 60 + wibNow.getMinutes();
    const nowSeconds = wibNow.getSeconds();

    let nextPrayerName = 'Subuh';
    let nextTargetMinutes = prayerMinutes.subuh;
    let activePrayerName = 'isya';

    const order = ['subuh', 'dzuhur', 'ashar', 'maghrib', 'isya'];

    if (nowMinutes < prayerMinutes.subuh) {
      nextPrayerName = 'Subuh';
      nextTargetMinutes = prayerMinutes.subuh;
      activePrayerName = 'isya';
    } else if (nowMinutes < prayerMinutes.dzuhur) {
      nextPrayerName = 'Dzuhur';
      nextTargetMinutes = prayerMinutes.dzuhur;
      activePrayerName = 'subuh';
    } else if (nowMinutes < prayerMinutes.ashar) {
      nextPrayerName = 'Ashar';
      nextTargetMinutes = prayerMinutes.ashar;
      activePrayerName = 'dzuhur';
    } else if (nowMinutes < prayerMinutes.maghrib) {
      nextPrayerName = 'Maghrib';
      nextTargetMinutes = prayerMinutes.maghrib;
      activePrayerName = 'ashar';
    } else if (nowMinutes < prayerMinutes.isya) {
      nextPrayerName = 'Isya';
      nextTargetMinutes = prayerMinutes.isya;
      activePrayerName = 'maghrib';
    } else {
      nextPrayerName = 'Subuh';
      nextTargetMinutes = prayerMinutes.subuh + 24 * 60; // Subuh besok
      activePrayerName = 'isya';
    }

    // Selisih hitung mundur
    let diffMinutes = nextTargetMinutes - nowMinutes - 1;
    let diffSeconds = 60 - nowSeconds;
    if (diffSeconds === 60) {
      diffSeconds = 0;
      diffMinutes += 1;
    }
    if (diffMinutes < 0) diffMinutes = 0;

    const diffHours = Math.floor(diffMinutes / 60);
    const remMins = diffMinutes % 60;

    if (countdownEl) {
      let countdownHTML = `Menuju ${nextPrayerName}: `;
      if (diffHours > 0) {
        countdownHTML += `<strong class="text-amber-300 font-bold">${diffHours} jam ${remMins} mnt</strong>`;
      } else {
        countdownHTML += `<strong class="text-amber-300 font-bold">${remMins} mnt ${diffSeconds} dtk</strong>`;
      }
      countdownHTML += ` lagi`;
      countdownEl.innerHTML = countdownHTML;
    }

    // Highlight baris sholat yang aktif
    order.forEach(p => {
      const row = document.getElementById(`row-${p}`);
      const badge = document.getElementById(`badge-${p}`);
      if (row) {
        if (p === activePrayerName) {
          row.classList.add('prayer-active');
          if (badge) badge.classList.remove('hidden');
        } else {
          row.classList.remove('prayer-active');
          if (badge) badge.classList.add('hidden');
        }
      }
    });
  }

  // Event ganti lokasi
  if (locationSelect) {
    locationSelect.addEventListener('change', (e) => {
      currentKey = e.target.value;
      update();
    });
  }

  update();
  setInterval(update, 1000);
}

document.addEventListener('DOMContentLoaded', initPrayerClock);
