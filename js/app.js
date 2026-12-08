/**
 * App Interactivity & UI Logic
 * Pondok Pesantren Miftahul Arifin Patokan Bantaran
 */

document.addEventListener('DOMContentLoaded', () => {
  initTheme();
  initMobileMenu();
  initDropdowns();
  initSearch();
  initVideoModal();
  initPortalModal();
  initTabs();
  initSmoothScroll();
  initPublicGuruFilter();
  initHeroBokehAndParallax();
});

// 1. Dark / Light Theme
function initTheme() {
  const toggleBtn = document.getElementById('theme-toggle');
  const icon = document.getElementById('theme-icon');
  const savedTheme = localStorage.getItem('theme') || 'dark';

  function applyTheme(theme) {
    if (theme === 'dark') {
      document.documentElement.classList.add('dark');
      if (icon) {
        icon.className = 'fas fa-sun text-amber-400';
      }
    } else {
      document.documentElement.classList.remove('dark');
      if (icon) {
        icon.className = 'fas fa-moon text-slate-700';
      }
    }
    localStorage.setItem('theme', theme);
  }

  applyTheme(savedTheme);

  if (toggleBtn) {
    toggleBtn.addEventListener('click', () => {
      const isDark = document.documentElement.classList.contains('dark');
      applyTheme(isDark ? 'light' : 'dark');
    });
  }
}

// 2. Mobile Menu Drawer
function initMobileMenu() {
  const openBtn = document.getElementById('mobile-menu-btn');
  const closeBtn = document.getElementById('close-mobile-menu');
  const drawer = document.getElementById('mobile-drawer');
  const backdrop = document.getElementById('mobile-backdrop');

  function openMenu() {
    if (drawer && backdrop) {
      drawer.classList.remove('translate-x-full');
      backdrop.classList.remove('hidden');
      document.body.classList.add('overflow-hidden');
    }
  }

  function closeMenu() {
    if (drawer && backdrop) {
      drawer.classList.add('translate-x-full');
      backdrop.classList.add('hidden');
      document.body.classList.remove('overflow-hidden');
    }
  }

  window.closeMobileDrawer = closeMenu;

  if (openBtn) openBtn.addEventListener('click', openMenu);
  if (closeBtn) closeBtn.addEventListener('click', closeMenu);
  if (backdrop) backdrop.addEventListener('click', closeMenu);

  // Close on mobile nav click
  const links = document.querySelectorAll('.mobile-nav-link');
  links.forEach(l => l.addEventListener('click', closeMenu));
}

// 3. Dropdowns (Accessible & Click/Hover Support)
function initDropdowns() {
  const dropdownTriggers = document.querySelectorAll('.dropdown-trigger');
  dropdownTriggers.forEach(trigger => {
    const parent = trigger.closest('.dropdown-group');
    if (!parent) return;

    trigger.addEventListener('click', (e) => {
      e.stopPropagation();
      const menu = parent.querySelector('.dropdown-menu');
      if (menu) {
        const isHidden = menu.classList.contains('opacity-0');
        // close others
        document.querySelectorAll('.dropdown-menu').forEach(m => {
          m.classList.add('opacity-0', 'invisible', 'translate-y-2');
          m.classList.remove('opacity-100', 'visible', 'translate-y-0');
        });

        if (isHidden) {
          menu.classList.remove('opacity-0', 'invisible', 'translate-y-2');
          menu.classList.add('opacity-100', 'visible', 'translate-y-0');
        }
      }
    });
  });

  // Global click to close dropdowns
  document.addEventListener('click', () => {
    document.querySelectorAll('.dropdown-menu').forEach(m => {
      m.classList.add('opacity-0', 'invisible', 'translate-y-2');
      m.classList.remove('opacity-100', 'visible', 'translate-y-0');
    });
  });
}

// 4. Interactive Search
function initSearch() {
  const searchBtn = document.getElementById('search-btn');
  const searchModal = document.getElementById('search-modal');
  const closeSearch = document.getElementById('close-search');
  const searchInput = document.getElementById('search-input');
  const searchResults = document.getElementById('search-results');

  const searchableIndex = [
    { title: "Visi & Misi Pondok", desc: "Membentuk generasi Rabbani, Tafaqquh Fiddin & Berakhlak Mulia", section: "#profil-visimisi", cat: "Profil" },
    { title: "Struktur Organisasi Yayasan & Pesantren", desc: "Susunan Majelis Masyayikh, Pengasuh, dan Pimpinan Lembaga", section: "#profil-struktur", cat: "Profil" },
    { title: "Sejarah PP Miftahul Arifin Patokan", desc: "Jejak langkah perjuangan dakwah di Bantaran Probolinggo", section: "#informasi-sejarah", cat: "Informasi" },
    { title: "Informasi Data & Pembinaan Santri", desc: "Aktivitas 24 jam santri, kurikulum akhlak, dan data santri putra-putri", section: "#informasi-santri", cat: "Informasi" },
    { title: "Struktur Pengurus Pondok Pesantren", desc: "Biro Keamanan, Biro Ubudiyah, Pendidikan & Kepengurusan Santri", section: "#informasi-pengurus", cat: "Informasi" },
    { title: "Sistem Pendidikan & Kurikulum Kitab Kuning", desc: "Madrasah Diniyah Takmiliyah, Tahfidz Al-Qur'an, dan kajian Salaf", section: "#informasi-pendidikan", cat: "Informasi" },
    { title: "Keorganisasian Santri (ISMA / OSMA)", desc: "Wadah kepemimpinan, seni hadrah, jamiyyah sholawat & khithobah", section: "#informasi-keorganisasian", cat: "Informasi" },
    { title: "Prestasi Santri & Siswa", desc: "Torehan piala kejuaraan karate, festival hadroh, MQK kitab kuning, dan olimpiade", section: "#informasi-prestasi", cat: "Prestasi" },
    { title: "Panduan Orang Tua & Wali Santri", desc: "Jadwal kunjungan/sambangan, tata tertib, dan informasi syahriah", section: "#informasi-wali", cat: "Informasi" },
    { title: "Portal Santri & Wali Terpadu", desc: "Cek absensi, syahriah, dan catatan perkembangan santri online", section: "#portal-section", cat: "Portal" },
    { title: "Jadwal Sholat Live Kab. Probolinggo", desc: "Waktu sholat akurat wilayah Probolinggo dan sekitarnya", section: "#jadwal-sholat", cat: "Layanan" }
  ];

  function openSearch() {
    if (searchModal) {
      searchModal.classList.remove('hidden');
      if (searchInput) {
        setTimeout(() => searchInput.focus(), 100);
      }
    }
  }

  function hideSearch() {
    if (searchModal) searchModal.classList.add('hidden');
  }

  if (searchBtn) searchBtn.addEventListener('click', openSearch);
  if (closeSearch) closeSearch.addEventListener('click', hideSearch);

  // Close search with ESC
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') hideSearch();
  });

  if (searchInput && searchResults) {
    searchInput.addEventListener('input', (e) => {
      const q = e.target.value.toLowerCase().trim();
      if (!q) {
        searchResults.innerHTML = `
          <div class="p-6 text-center text-slate-400 text-sm">
            Ketik kata kunci untuk mencari (contoh: <em>visi, santri, wali, jadwal, kurikulum</em>)
          </div>
        `;
        return;
      }

      const matches = searchableIndex.filter(item => 
        item.title.toLowerCase().includes(q) || 
        item.desc.toLowerCase().includes(q) || 
        item.cat.toLowerCase().includes(q)
      );

      if (matches.length === 0) {
        searchResults.innerHTML = `
          <div class="p-6 text-center text-slate-400 text-sm">
            Tidak ditemukan hasil untuk "<span class="text-amber-400 font-semibold">${q}</span>"
          </div>
        `;
        return;
      }

      searchResults.innerHTML = matches.map(m => `
        <a href="${m.section}" class="search-result-item block p-3.5 hover:bg-emerald-500/10 rounded-xl transition border border-transparent hover:border-emerald-500/20 mb-2">
          <div class="flex items-center justify-between">
            <span class="font-bold text-slate-800 dark:text-emerald-300 text-base">${m.title}</span>
            <span class="text-xs px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 font-medium">${m.cat}</span>
          </div>
          <p class="text-xs text-slate-600 dark:text-slate-300 mt-1">${m.desc}</p>
        </a>
      `).join('');

      // Add click listener to close modal on jump
      document.querySelectorAll('.search-result-item').forEach(el => {
        el.addEventListener('click', hideSearch);
      });
    });
  }
}

// 5. Video Profile Modal
function initVideoModal() {
  const openBtn = document.getElementById('open-video-btn');
  const modal = document.getElementById('video-modal');
  const closeBtn = document.getElementById('close-video-modal');

  if (openBtn) {
    openBtn.addEventListener('click', (e) => {
      e.preventDefault();
      if (typeof openVideoProfileModal === 'function') {
        openVideoProfileModal();
      }
    });
  }

  if (closeBtn) {
    closeBtn.addEventListener('click', (e) => {
      e.preventDefault();
      if (typeof closeVideoProfileModal === 'function') {
        closeVideoProfileModal();
      }
    });
  }

  if (modal) {
    modal.addEventListener('click', (e) => {
      if (e.target === modal) {
        if (typeof closeVideoProfileModal === 'function') {
          closeVideoProfileModal();
        }
      }
    });
  }
}

// 6. Portal Santri & Wali Modal
function initPortalModal() {
  const openButtons = document.querySelectorAll('.open-portal-btn');
  const modal = document.getElementById('portal-modal');
  const closeBtn = document.getElementById('close-portal-modal');
  const portalForm = document.getElementById('portal-form');
  const nisInput = document.getElementById('portal-nis');
  const resultBox = document.getElementById('portal-result');
  const errorBox = document.getElementById('portal-error');

  openButtons.forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      if (modal) modal.classList.remove('hidden');
      if (resultBox) resultBox.classList.add('hidden');
      if (errorBox) errorBox.classList.add('hidden');
      if (nisInput) nisInput.value = '';
    });
  });

  if (closeBtn && modal) {
    closeBtn.addEventListener('click', () => {
      modal.classList.add('hidden');
    });
  }

  if (portalForm && nisInput) {
    portalForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const query = nisInput.value.trim().toUpperCase();
      const list = window.ALL_SANTRI || [];
      const match = list.find(s => s.nis.toUpperCase() === query);

      if (match) {
        if (errorBox) errorBox.classList.add('hidden');
        if (resultBox) {
          resultBox.classList.remove('hidden');
          const elNis = document.getElementById('res-nis');
          const elStatus = document.getElementById('res-status');
          const elNama = document.getElementById('res-nama');
          const elFormal = document.getElementById('res-formal');
          const elMadin = document.getElementById('res-madin');
          const elAsrama = document.getElementById('res-asrama');
          const elWali = document.getElementById('res-wali');

          if (elNis) elNis.textContent = match.nis;
          if (elStatus) elStatus.textContent = match.status;
          if (elNama) elNama.textContent = match.nama;
          if (elFormal) elFormal.textContent = match.formal;
          if (elMadin) elMadin.textContent = match.madin;
          if (elAsrama) elAsrama.textContent = match.asrama || '-';
          if (elWali) elWali.textContent = match.wali || '-';
        }
      } else {
        if (resultBox) resultBox.classList.add('hidden');
        if (errorBox) errorBox.classList.remove('hidden');
      }
    });
  }
}

// 7. Tab Switchers for Detailed Sections
function switchProfilTab(tabId) {
  const profilTabs = document.querySelectorAll('.profil-tab-btn');
  const profilPanels = document.querySelectorAll('.profil-tab-panel');

  profilTabs.forEach(b => {
    if (b.dataset.tab === tabId) {
      b.classList.add('tab-active');
      b.classList.remove('tab-inactive');
    } else {
      b.classList.remove('tab-active');
      b.classList.add('tab-inactive');
    }
  });

  profilPanels.forEach(p => {
    if (p.id === tabId) {
      p.classList.remove('hidden');
    } else {
      p.classList.add('hidden');
    }
  });
}

function switchInfoTab(tabId) {
  const infoTabs = document.querySelectorAll('.info-tab-btn');
  const infoPanels = document.querySelectorAll('.info-tab-panel');

  infoTabs.forEach(b => {
    if (b.dataset.tab === tabId) {
      b.classList.add('tab-active');
      b.classList.remove('tab-inactive');
    } else {
      b.classList.remove('tab-active');
      b.classList.add('tab-inactive');
    }
  });

  infoPanels.forEach(p => {
    if (p.id === tabId) {
      p.classList.remove('hidden');
    } else {
      p.classList.add('hidden');
    }
  });
}

function handleTargetHash(hash) {
  if (!hash) return false;

  // Handle Profil: Visi-Misi vs Struktur Lembaga vs Pendidikan
  if (hash === '#profil-pendidikan' || hash === '#tab-pendidikan' || hash === '#pendidikan') {
    switchProfilTab('tab-pendidikan');
    const el = document.getElementById('profil-pendidikan') || document.getElementById('tab-pendidikan');
    if (el) {
      setTimeout(() => {
        el.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }, 50);
    }
    return true;
  }
  if (hash === '#profil-struktur' || hash === '#tab-struktur') {
    switchProfilTab('tab-struktur');
    const el = document.getElementById('profil-struktur') || document.getElementById('tab-struktur');
    if (el) {
      setTimeout(() => {
        el.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }, 50);
    }
    return true;
  }
  if (hash === '#profil-visimisi' || hash === '#tab-visimisi' || hash === '#profil') {
    switchProfilTab('tab-visimisi');
    const el = document.getElementById('profil-visimisi') || document.getElementById('tab-visimisi');
    if (el) {
      setTimeout(() => {
        el.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }, 50);
    }
    return true;
  }

  // Handle Informasi tabs:
  const infoMap = {
    '#informasi-sejarah': 'info-sejarah',
    '#info-sejarah': 'info-sejarah',
    '#informasi-santri': 'info-santri',
    '#info-santri': 'info-santri',
    '#informasi-pengurus': 'info-pengurus',
    '#info-pengurus': 'info-pengurus',
    '#informasi-pendidikan': 'info-pendidikan',
    '#info-pendidikan': 'info-pendidikan',
    '#informasi-keorganisasian': 'info-keorganisasian',
    '#info-keorganisasian': 'info-keorganisasian',
    '#informasi-prestasi': 'info-prestasi',
    '#info-prestasi': 'info-prestasi',
    '#prestasi': 'info-prestasi',
    '#informasi-wali': 'info-wali',
    '#info-wali': 'info-wali'
  };

  if (infoMap[hash]) {
    const tabId = infoMap[hash];
    switchInfoTab(tabId);
    const el = document.getElementById(tabId) || document.getElementById(hash.substring(1));
    if (el) {
      setTimeout(() => {
        el.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }, 50);
    }
    return true;
  }

  return false;
}

function initTabs() {
  // Profil Sub-tabs (Visi-Misi vs Struktur)
  const profilTabs = document.querySelectorAll('.profil-tab-btn');
  profilTabs.forEach(btn => {
    btn.addEventListener('click', () => {
      switchProfilTab(btn.dataset.tab);
    });
  });

  // Informasi Sub-tabs
  const infoTabs = document.querySelectorAll('.info-tab-btn');
  infoTabs.forEach(btn => {
    btn.addEventListener('click', () => {
      switchInfoTab(btn.dataset.tab);
    });
  });
}

// 8. Smooth Scrolling & Hash Handling
function initSmoothScroll() {
  document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
      const href = this.getAttribute('href');
      if (href === '#' || !href) return;

      if (handleTargetHash(href)) {
        e.preventDefault();
        try {
          history.replaceState(null, '', href);
        } catch (err) {}
        return;
      }

      const targetEl = document.querySelector(href);
      if (targetEl) {
        e.preventDefault();
        targetEl.scrollIntoView({
          behavior: 'smooth',
          block: 'start'
        });
        try {
          history.replaceState(null, '', href);
        } catch (err) {}
      }
    });
  });

  // Respond when hash changes
  window.addEventListener('hashchange', () => {
    handleTargetHash(window.location.hash);
  });

  // Check initial hash on page load
  if (window.location.hash) {
    setTimeout(() => {
      handleTargetHash(window.location.hash);
    }, 200);
  }
}

// 9. Public Dewan Guru Category Filter
function initPublicGuruFilter() {
  const btns = document.querySelectorAll('.public-guru-filter-btn');
  const cards = document.querySelectorAll('.public-guru-card');

  btns.forEach(btn => {
    btn.addEventListener('click', () => {
      btns.forEach(b => {
        b.classList.remove('bg-emerald-600', 'text-white', 'shadow-md');
        b.classList.add('bg-emerald-950/80', 'text-slate-300');
      });
      btn.classList.remove('bg-emerald-950/80', 'text-slate-300');
      btn.classList.add('bg-emerald-600', 'text-white', 'shadow-md');

      const cat = btn.dataset.cat;
      cards.forEach(card => {
        if (cat === 'all' || card.dataset.cat === cat) {
          card.classList.remove('hidden');
        } else {
          card.classList.add('hidden');
        }
      });
    });
  });
}

// 10. Hero Bokeh Canvas & Interactive Parallax
function initHeroBokehAndParallax() {
  const hero = document.getElementById('beranda');
  const canvas = document.getElementById('hero-bokeh-canvas');
  const mandala = document.getElementById('hero-mandala-container');
  if (!hero || !canvas) return;

  const ctx = canvas.getContext('2d');
  if (!ctx) return;

  let width = 0;
  let height = 0;
  let dpr = 1;

  function resize() {
    const rect = hero.getBoundingClientRect();
    width = rect.width;
    height = rect.height;
    dpr = Math.min(window.devicePixelRatio || 1, 2);
    canvas.width = Math.floor(width * dpr);
    canvas.height = Math.floor(height * dpr);
    canvas.style.width = width + 'px';
    canvas.style.height = height + 'px';
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
  }

  window.addEventListener('resize', resize);
  resize();

  // Color palette: Warm golden, amber, warm champagne gold, luminous yellow
  const colors = [
    { r: 251, g: 191, b: 36 },  // warm gold
    { r: 245, g: 158, b: 11 },  // amber gold
    { r: 254, g: 240, b: 138 }, // champagne soft gold
    { r: 255, g: 250, b: 230 }, // luminous warm ivory
    { r: 253, g: 224, b: 71 }   // honey sun gold
  ];

  const particleCount = 58;
  const particles = [];

  for (let i = 0; i < particleCount; i++) {
    const color = colors[Math.floor(Math.random() * colors.length)];
    let radius = 6;
    let baseAlpha = 0.55;

    // Distribute sizes: large bokeh orbs, medium orbs, small bright sparkles
    if (i < 18) {
      radius = 15 + Math.random() * 16; // 15px to 31px (large luminous bokeh orbs)
      baseAlpha = 0.45 + Math.random() * 0.45;
    } else if (i < 42) {
      radius = 8 + Math.random() * 7; // 8px to 15px (medium orbs)
      baseAlpha = 0.55 + Math.random() * 0.40;
    } else {
      radius = 4 + Math.random() * 4; // 4px to 8px (bright sparkles)
      baseAlpha = 0.70 + Math.random() * 0.30;
    }

    // Concentrate mostly in the upper sky & middle hero area (top 75%)
    const posY = Math.random() * (height * 0.75);

    particles.push({
      x: Math.random() * width,
      y: posY,
      r: radius,
      color: color,
      baseAlpha: baseAlpha,
      alpha: 0.25 + Math.random() * (baseAlpha - 0.25),
      fadingIn: Math.random() > 0.5,
      fadeSpeed: 0.003 + Math.random() * 0.006,
      vy: -(0.14 + Math.random() * 0.32), // perlahan melayang ke atas
      angle: Math.random() * Math.PI * 2,
      angleSpeed: 0.008 + Math.random() * 0.015,
      oscillation: 0.25 + Math.random() * 0.45
    });
  }

  // Mouse Parallax coordinates (smooth lerp)
  let targetParallaxX = 0;
  let targetParallaxY = 0;
  let currentParallaxX = 0;
  let currentParallaxY = 0;

  hero.addEventListener('mousemove', (e) => {
    const rect = hero.getBoundingClientRect();
    const centerX = rect.width / 2;
    const centerY = rect.height / 2;
    const mouseX = e.clientX - rect.left;
    const mouseY = e.clientY - rect.top;

    targetParallaxX = ((mouseX - centerX) / centerX) * 18;
    targetParallaxY = ((mouseY - centerY) / centerY) * 14;
  });

  hero.addEventListener('mouseleave', () => {
    targetParallaxX = 0;
    targetParallaxY = 0;
  });

  // Animation Loop (requestAnimationFrame, 60fps optimized)
  let animationFrameId = null;

  function render() {
    animationFrameId = requestAnimationFrame(render);

    // Pause rendering when tab is hidden to save CPU/battery
    if (document.hidden) return;

    // Smooth lerp parallax
    currentParallaxX += (targetParallaxX - currentParallaxX) * 0.05;
    currentParallaxY += (targetParallaxY - currentParallaxY) * 0.05;

    // Shift mandala subtly
    if (mandala) {
      mandala.style.transform = `translate(${-currentParallaxX * 0.7}px, ${-currentParallaxY * 0.7}px)`;
    }

    ctx.clearRect(0, 0, width, height);

    // Use screen blend mode for glowing bokeh bloom
    ctx.globalCompositeOperation = 'screen';

    for (let i = 0; i < particles.length; i++) {
      const p = particles[i];

      // Update position
      p.y += p.vy;
      p.angle += p.angleSpeed;
      p.x += Math.sin(p.angle) * p.oscillation;

      // Wrap around top boundary back to the sky/roof level
      if (p.y < -35) {
        p.y = height * 0.75 + Math.random() * 40;
        p.x = Math.random() * width;
        p.alpha = 0.05;
        p.fadingIn = true;
      }

      // Fade-in / fade-out
      if (p.fadingIn) {
        p.alpha += p.fadeSpeed;
        if (p.alpha >= p.baseAlpha) {
          p.fadingIn = false;
        }
      } else {
        p.alpha -= p.fadeSpeed;
        if (p.alpha <= 0.05) {
          p.fadingIn = true;
          p.baseAlpha = 0.35 + Math.random() * 0.55;
        }
      }

      // Parallax offset proportional to particle size for 3D depth perception
      const depthFactor = (p.r / 6);
      const renderX = p.x + currentParallaxX * depthFactor;
      const renderY = p.y + currentParallaxY * depthFactor;

      // Render Soft Bokeh Glow Gradient with realistic light bloom
      const c = p.color;
      const grad = ctx.createRadialGradient(renderX, renderY, 0, renderX, renderY, p.r);
      grad.addColorStop(0, `rgba(${c.r}, ${c.g}, ${c.b}, ${p.alpha.toFixed(3)})`);
      grad.addColorStop(0.35, `rgba(${c.r}, ${c.g}, ${c.b}, ${(p.alpha * 0.75).toFixed(3)})`);
      grad.addColorStop(0.70, `rgba(${c.r}, ${c.g}, ${c.b}, ${(p.alpha * 0.28).toFixed(3)})`);
      grad.addColorStop(1, `rgba(${c.r}, ${c.g}, ${c.b}, 0)`);

      ctx.fillStyle = grad;
      ctx.beginPath();
      ctx.arc(renderX, renderY, p.r, 0, Math.PI * 2);
      ctx.fill();
    }

    ctx.globalCompositeOperation = 'source-over';
  }

  render();
}

