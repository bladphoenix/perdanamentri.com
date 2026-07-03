/* ============================================
   PERDANA MENTRI — Main Script
   Portal Berita Terkini & Terpercaya
   ============================================ */

(function () {
  'use strict';

  // ---- DOM Elements ----
  const $ = (sel) => document.querySelector(sel);
  const $$ = (sel) => document.querySelectorAll(sel);

  const navbar = $('#navbar');
  const themeToggle = $('#themeToggle');
  const themeIcon = $('#themeIcon');
  const searchToggle = $('#searchToggle');
  const searchOverlay = $('#searchOverlay');
  const searchInput = $('#searchInput');
  const menuToggle = $('#menuToggle');
  const mobileMenu = $('#mobileMenu');
  const mobileOverlay = $('#mobileOverlay');
  const mobileClose = $('#mobileClose');
  const backToTop = $('#backToTop');
  const navDate = $('#navDate');
  const navTime = $('#navTime');
  const categoryNav = $('#categoryNav');

  // ============================================
  // Theme Toggle (Dark / Light Mode)
  // ============================================
  const THEME_KEY = 'pm-theme';

  function getPreferredTheme() {
    const saved = localStorage.getItem(THEME_KEY);
    if (saved) return saved;
    return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  }

  function setTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem(THEME_KEY, theme);
    updateThemeIcon(theme);
  }

  function updateThemeIcon(theme) {
    if (!themeIcon) return;
    if (theme === 'dark') {
      themeIcon.innerHTML = `
        <path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
      `;
    } else {
      themeIcon.innerHTML = `
        <circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>
      `;
    }
  }

  // Initialize theme
  setTheme(getPreferredTheme());

  if (themeToggle) {
    themeToggle.addEventListener('click', () => {
      const current = document.documentElement.getAttribute('data-theme');
      setTheme(current === 'dark' ? 'light' : 'dark');
    });
  }

  // ============================================
  // Live Date & Time
  // ============================================
  const DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
  const MONTHS = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
  ];

  function updateDateTime() {
    const now = new Date();
    if (navDate) {
      navDate.textContent = `${DAYS[now.getDay()]}, ${now.getDate()} ${MONTHS[now.getMonth()]} ${now.getFullYear()}`;
    }
    if (navTime) {
      const h = String(now.getHours()).padStart(2, '0');
      const m = String(now.getMinutes()).padStart(2, '0');
      const s = String(now.getSeconds()).padStart(2, '0');
      navTime.textContent = `${h}:${m}:${s} WIB`;
    }
  }

  updateDateTime();
  setInterval(updateDateTime, 1000);

  // ============================================
  // Navbar Scroll Effect
  // ============================================
  let lastScroll = 0;

  function handleScroll() {
    const scrollY = window.scrollY;

    // Add scrolled class for shadow
    if (navbar) {
      navbar.classList.toggle('scrolled', scrollY > 10);
    }

    // Back to top visibility
    if (backToTop) {
      backToTop.classList.toggle('visible', scrollY > 500);
    }

    lastScroll = scrollY;
  }

  window.addEventListener('scroll', handleScroll, { passive: true });

  // Back to top click
  if (backToTop) {
    backToTop.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  // ============================================
  // Search Overlay
  // ============================================
  function openSearch() {
    if (searchOverlay) {
      searchOverlay.classList.add('active');
      document.body.style.overflow = 'hidden';
      setTimeout(() => searchInput && searchInput.focus(), 300);
    }
  }

  function closeSearch() {
    if (searchOverlay) {
      searchOverlay.classList.remove('active');
      document.body.style.overflow = '';
      if (searchInput) searchInput.value = '';
    }
  }

  if (searchToggle) {
    searchToggle.addEventListener('click', openSearch);
  }

  if (searchOverlay) {
    searchOverlay.addEventListener('click', (e) => {
      if (e.target === searchOverlay) closeSearch();
    });
  }

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeSearch();
      closeMobileMenu();
    }
    // Ctrl+K to open search
    if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
      e.preventDefault();
      openSearch();
    }
  });

  // ============================================
  // Mobile Menu
  // ============================================
  function openMobileMenu() {
    if (mobileMenu) mobileMenu.classList.add('active');
    if (mobileOverlay) mobileOverlay.classList.add('active');
    document.body.style.overflow = 'hidden';
  }

  function closeMobileMenu() {
    if (mobileMenu) mobileMenu.classList.remove('active');
    if (mobileOverlay) mobileOverlay.classList.remove('active');
    document.body.style.overflow = '';
  }

  if (menuToggle) menuToggle.addEventListener('click', openMobileMenu);
  if (mobileClose) mobileClose.addEventListener('click', closeMobileMenu);
  if (mobileOverlay) mobileOverlay.addEventListener('click', closeMobileMenu);

  // Show hamburger on small screens
  function handleResize() {
    if (menuToggle) {
      menuToggle.style.display = window.innerWidth <= 768 ? 'flex' : 'none';
    }
  }

  window.addEventListener('resize', handleResize);
  handleResize();

  // ============================================
  // Category Navigation
  // ============================================
  if (categoryNav) {
    categoryNav.addEventListener('click', (e) => {
      const item = e.target.closest('.nav__cat-item');
      if (!item) return;

      // Update active state
      $$('.nav__cat-item').forEach((el) => el.classList.remove('active'));
      item.classList.add('active');

      // Could implement category filtering here
    });
  }

  // ============================================
  // Scroll Reveal Animation
  // ============================================
  function initScrollReveal() {
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.style.opacity = '';
            entry.target.classList.add('animate-fade-in-up');
            observer.unobserve(entry.target);
          }
        });
      },
      {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px',
      }
    );

    // Observe news cards and sections for scroll animation
    $$('.news-card, .sidebar__widget, .video-card, .video-list-item').forEach((el) => {
      el.classList.remove('animate-fade-in-up'); // Remove so it can trigger later
      el.style.opacity = '0';
      observer.observe(el);
    });
  }

  // Run after initial animations complete
  setTimeout(initScrollReveal, 600);

  // ============================================
  // Ticker Pause on Hover
  // ============================================
  const tickerContent = $('#tickerContent');
  if (tickerContent) {
    const ticker = $('#ticker');
    if (ticker) {
      ticker.addEventListener('mouseenter', () => {
        tickerContent.style.animationPlayState = 'paused';
      });
      ticker.addEventListener('mouseleave', () => {
        tickerContent.style.animationPlayState = 'running';
      });
    }
  }

  // ============================================
  // News Card Click Ripple Effect
  // ============================================
  $$('.news-card, .hero__main, .hero__side-card').forEach((card) => {
    card.addEventListener('click', function (e) {
      const ripple = document.createElement('div');
      const rect = this.getBoundingClientRect();
      const size = Math.max(rect.width, rect.height);
      const x = e.clientX - rect.left - size / 2;
      const y = e.clientY - rect.top - size / 2;

      ripple.style.cssText = `
        position: absolute;
        width: ${size}px;
        height: ${size}px;
        left: ${x}px;
        top: ${y}px;
        background: rgba(220, 38, 38, 0.15);
        border-radius: 50%;
        transform: scale(0);
        animation: ripple-effect 0.6s ease-out;
        pointer-events: none;
        z-index: 10;
      `;

      this.style.position = this.style.position || 'relative';
      this.style.overflow = 'hidden';
      this.appendChild(ripple);

      setTimeout(() => ripple.remove(), 600);
    });
  });

  // Add ripple animation CSS dynamically
  const rippleStyle = document.createElement('style');
  rippleStyle.textContent = `
    @keyframes ripple-effect {
      to {
        transform: scale(4);
        opacity: 0;
      }
    }
  `;
  document.head.appendChild(rippleStyle);

  // ============================================
  // Image Lazy Loading with Fade-in
  // ============================================
  function initLazyImages() {
    const images = $$('img[loading="lazy"]');
    images.forEach((img) => {
      img.style.opacity = '0';
      img.style.transition = 'opacity 0.4s ease';

      if (img.complete) {
        img.style.opacity = '1';
      } else {
        img.addEventListener('load', () => {
          img.style.opacity = '1';
        });
      }
    });
  }

  initLazyImages();

  // ============================================
  // Console Branding
  // ============================================
  console.log(
    '%c PERDANA MENTRI %c Portal Berita Terkini & Terpercaya ',
    'background: #DC2626; color: white; font-weight: bold; font-size: 14px; padding: 4px 8px; border-radius: 4px 0 0 4px;',
    'background: #0A1628; color: white; font-size: 14px; padding: 4px 8px; border-radius: 0 4px 4px 0;'
  );

})();
