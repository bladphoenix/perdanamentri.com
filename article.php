<?php
require_once __DIR__ . '/admin/config/db.php';

// Get article by slug
$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';

if (empty($slug)) {
    header('Location: index.php');
    exit;
}

// Fetch article
$stmt = $pdo->prepare("SELECT a.*, c.name as category_name, c.slug as category_slug 
                        FROM articles a 
                        LEFT JOIN categories c ON a.category_id = c.id 
                        WHERE a.slug = ?");
$stmt->execute([$slug]);
$article = $stmt->fetch();

if (!$article) {
    // Article not found
    http_response_code(404);
    $page_not_found = true;
} else {
    $page_not_found = false;
    // Increment view count
    $pdo->prepare("UPDATE articles SET views = views + 1 WHERE id = ?")->execute([$article['id']]);
    $article['views'] = $article['views'] + 1;
}

// Fetch categories for nav
$categories = $pdo->query("SELECT * FROM categories ORDER BY id ASC")->fetchAll();

// Fetch related articles (same category, excluding current)
$related_articles = [];
if (!$page_not_found) {
    $stmt = $pdo->prepare("SELECT a.id, a.title, a.slug, a.image_path, a.views, a.published_at,
                                  SUBSTRING(a.content, 1, 500) as content,
                                  c.name as category_name, c.slug as category_slug
                           FROM articles a
                           LEFT JOIN categories c ON a.category_id = c.id
                           WHERE a.category_id = ? AND a.id != ?
                           ORDER BY a.published_at DESC LIMIT 4");
    $stmt->execute([$article['category_id'], $article['id']]);
    $related_articles = $stmt->fetchAll();
}

// Fetch trending for sidebar
$trending_news = $pdo->query("SELECT a.id, a.title, a.slug, a.views, c.name as category_name, c.slug as category_slug
                              FROM articles a
                              LEFT JOIN categories c ON a.category_id = c.id
                              WHERE is_trending = 1 ORDER BY views DESC LIMIT 5")->fetchAll();

// Fetch latest for sidebar
$latest_sidebar = $pdo->query("SELECT a.id, a.title, a.slug, a.image_path, a.published_at, c.name as category_name, c.slug as category_slug
                               FROM articles a
                               LEFT JOIN categories c ON a.category_id = c.id
                               ORDER BY published_at DESC LIMIT 5")->fetchAll();

// Breaking news for ticker
$breaking_news = $pdo->query("SELECT title, slug FROM articles WHERE is_breaking = 1 ORDER BY published_at DESC LIMIT 5")->fetchAll();

// Helper for time ago
function timeAgo($datetime) {
    $now = new DateTime();
    $past = new DateTime($datetime);
    $diff = $now->diff($past);
    
    if ($diff->y > 0) return $diff->y . ' tahun lalu';
    if ($diff->m > 0) return $diff->m . ' bulan lalu';
    if ($diff->d > 0) {
        if ($diff->d == 1) return 'Kemarin';
        return $diff->d . ' hari lalu';
    }
    if ($diff->h > 0) return $diff->h . ' jam lalu';
    if ($diff->i > 0) return $diff->i . ' menit lalu';
    return 'Baru saja';
}

// Indonesian month names
$months_id = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$days_id = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];

function formatDateID($datetime) {
    global $days_id, $months_id;
    $ts = strtotime($datetime);
    return $days_id[date('w', $ts)] . ', ' . date('d', $ts) . ' ' . $months_id[(int)date('m', $ts)] . ' ' . date('Y', $ts) . ' ' . date('H:i', $ts) . ' WIB';
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php if (!$page_not_found): ?>
  <title><?php echo htmlspecialchars($article['title']); ?> — Perdana Mentri</title>
  <meta name="description" content="<?php echo htmlspecialchars(mb_substr(strip_tags($article['content']), 0, 160)); ?>">
  <meta property="og:title" content="<?php echo htmlspecialchars($article['title']); ?>">
  <meta property="og:description" content="<?php echo htmlspecialchars(mb_substr(strip_tags($article['content']), 0, 160)); ?>">
  <meta property="og:type" content="article">
  <meta property="og:url" content="https://perdanamentri.com/article.php?slug=<?php echo urlencode($article['slug']); ?>">
  <?php if ($article['image_path']): ?>
  <meta property="og:image" content="https://perdanamentri.com/<?php echo htmlspecialchars($article['image_path']); ?>">
  <?php endif; ?>
  <meta property="article:published_time" content="<?php echo date('c', strtotime($article['published_at'])); ?>">
  <meta property="article:section" content="<?php echo htmlspecialchars($article['category_name']); ?>">
  <?php else: ?>
  <title>Halaman Tidak Ditemukan — Perdana Mentri</title>
  <meta name="description" content="Maaf, halaman yang Anda cari tidak ditemukan.">
  <?php endif; ?>
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='20' fill='%23DC2626'/><text x='50' y='68' font-family='Arial' font-weight='900' font-size='55' fill='white' text-anchor='middle'>PM</text></svg>">
  <link rel="stylesheet" href="style.css">
  <style>
    /* ===== ARTICLE PAGE STYLES ===== */
    .article-hero {
      position: relative;
      width: 100%;
      max-height: 520px;
      overflow: hidden;
      border-radius: var(--radius-lg);
      margin-bottom: var(--space-xl);
    }
    .article-hero img {
      width: 100%;
      height: 520px;
      object-fit: cover;
      display: block;
    }
    .article-hero::after {
      content: '';
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      height: 50%;
      background: linear-gradient(to top, rgba(0,0,0,0.5), transparent);
      pointer-events: none;
    }

    .article-header {
      margin-bottom: var(--space-xl);
    }
    .article-breadcrumb {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 0.82rem;
      color: var(--text-tertiary);
      margin-bottom: var(--space-md);
      flex-wrap: wrap;
    }
    .article-breadcrumb a {
      color: var(--text-secondary);
      text-decoration: none;
      transition: color var(--transition-fast);
    }
    .article-breadcrumb a:hover {
      color: var(--color-accent);
    }
    .article-breadcrumb .separator {
      color: var(--text-tertiary);
      font-size: 0.7rem;
    }

    .article-category-badge {
      display: inline-flex;
      align-items: center;
      background: var(--color-accent-light);
      color: var(--color-accent);
      font-size: 0.78rem;
      font-weight: 700;
      padding: 5px 14px;
      border-radius: var(--radius-full);
      margin-bottom: var(--space-md);
      text-decoration: none;
      transition: all var(--transition-fast);
      letter-spacing: 0.3px;
    }
    .article-category-badge:hover {
      background: var(--color-accent);
      color: var(--text-inverse);
    }

    .article-title {
      font-family: var(--font-heading);
      font-size: clamp(1.6rem, 4vw, 2.4rem);
      font-weight: 800;
      color: var(--text-primary);
      line-height: 1.25;
      margin-bottom: var(--space-lg);
      letter-spacing: -0.02em;
    }

    .article-meta {
      display: flex;
      align-items: center;
      gap: var(--space-lg);
      flex-wrap: wrap;
      padding-bottom: var(--space-lg);
      border-bottom: 1px solid var(--border-color);
      font-size: 0.85rem;
      color: var(--text-secondary);
    }
    .article-meta-item {
      display: flex;
      align-items: center;
      gap: 6px;
    }
    .article-meta-item svg {
      width: 16px;
      height: 16px;
      opacity: 0.6;
    }

    .article-author-avatar {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: linear-gradient(135deg, var(--color-accent), #f59e0b);
      display: flex;
      align-items: center;
      justify-content: center;
      color: #fff;
      font-weight: 700;
      font-size: 16px;
      flex-shrink: 0;
    }

    /* Article Body Content */
    .article-body {
      font-family: var(--font-body);
      font-size: 1.06rem;
      line-height: 1.85;
      color: var(--text-primary);
      margin: var(--space-xl) 0;
    }
    .article-body p {
      margin-bottom: var(--space-lg);
    }
    .article-body h2 {
      font-family: var(--font-heading);
      font-size: 1.5rem;
      font-weight: 700;
      margin: var(--space-2xl) 0 var(--space-md);
      color: var(--text-primary);
    }
    .article-body h3 {
      font-family: var(--font-heading);
      font-size: 1.25rem;
      font-weight: 600;
      margin: var(--space-xl) 0 var(--space-md);
      color: var(--text-primary);
    }
    .article-body img {
      max-width: 100%;
      height: auto;
      border-radius: var(--radius-md);
      margin: var(--space-lg) 0;
    }
    .article-body blockquote {
      border-left: 4px solid var(--color-accent);
      padding: var(--space-md) var(--space-lg);
      margin: var(--space-lg) 0;
      background: var(--bg-secondary);
      border-radius: 0 var(--radius-md) var(--radius-md) 0;
      font-style: italic;
      color: var(--text-secondary);
    }
    .article-body ul, .article-body ol {
      padding-left: var(--space-xl);
      margin-bottom: var(--space-lg);
    }
    .article-body li {
      margin-bottom: var(--space-sm);
    }
    .article-body a {
      color: var(--text-link);
      text-decoration: underline;
      text-decoration-thickness: 1px;
      text-underline-offset: 2px;
    }
    .article-body a:hover {
      color: var(--color-accent);
    }

    /* Tags */
    .article-tags {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      padding: var(--space-lg) 0;
      border-top: 1px solid var(--border-color);
      border-bottom: 1px solid var(--border-color);
      margin-bottom: var(--space-xl);
    }
    .article-tag {
      display: inline-block;
      padding: 6px 14px;
      background: var(--bg-secondary);
      color: var(--text-secondary);
      font-size: 0.8rem;
      font-weight: 500;
      border-radius: var(--radius-full);
      text-decoration: none;
      transition: all var(--transition-fast);
    }
    .article-tag:hover {
      background: var(--color-accent-light);
      color: var(--color-accent);
    }

    /* Share bar */
    .article-share {
      display: flex;
      align-items: center;
      gap: var(--space-md);
      padding: var(--space-lg) 0;
      margin-bottom: var(--space-xl);
    }
    .article-share-label {
      font-size: 0.85rem;
      font-weight: 600;
      color: var(--text-secondary);
      white-space: nowrap;
    }
    .share-btn {
      width: 40px;
      height: 40px;
      border-radius: var(--radius-md);
      display: flex;
      align-items: center;
      justify-content: center;
      color: #fff;
      font-size: 16px;
      text-decoration: none;
      transition: all var(--transition-fast);
      border: none;
      cursor: pointer;
    }
    .share-btn:hover {
      transform: translateY(-2px);
      box-shadow: var(--shadow-md);
    }
    .share-btn--fb { background: #1877F2; }
    .share-btn--tw { background: #000; }
    .share-btn--wa { background: #25D366; }
    .share-btn--tg { background: #0088cc; }
    .share-btn--copy { background: var(--bg-tertiary); color: var(--text-secondary); }
    .share-btn--copy:hover { background: var(--color-accent); color: #fff; }

    /* Related Articles */
    .related-section {
      margin-top: var(--space-2xl);
    }
    .related-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
      gap: var(--space-lg);
    }

    /* 404 Page */
    .not-found {
      text-align: center;
      padding: var(--space-3xl) var(--space-xl);
    }
    .not-found-icon {
      font-size: 5rem;
      margin-bottom: var(--space-lg);
    }
    .not-found h1 {
      font-family: var(--font-heading);
      font-size: 2rem;
      font-weight: 800;
      margin-bottom: var(--space-md);
      color: var(--text-primary);
    }
    .not-found p {
      color: var(--text-secondary);
      font-size: 1.05rem;
      margin-bottom: var(--space-xl);
    }
    .not-found-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 12px 28px;
      background: var(--color-accent);
      color: #fff;
      font-weight: 600;
      font-size: 0.95rem;
      border-radius: var(--radius-md);
      text-decoration: none;
      transition: all var(--transition-base);
    }
    .not-found-btn:hover {
      background: var(--color-accent-hover);
      transform: translateY(-2px);
      box-shadow: var(--shadow-md);
    }

    /* Hero image lightbox trigger */
    .article-hero__img-clickable {
      cursor: zoom-in;
      transition: opacity 0.2s ease;
    }
    .article-hero__img-clickable:hover {
      opacity: 0.93;
    }
    .article-hero__zoom-hint {
      position: absolute;
      bottom: 14px;
      right: 14px;
      background: rgba(0,0,0,0.55);
      color: #fff;
      font-size: 0.75rem;
      font-weight: 500;
      padding: 5px 10px;
      border-radius: 20px;
      display: flex;
      align-items: center;
      gap: 5px;
      pointer-events: none;
      backdrop-filter: blur(4px);
      z-index: 2;
    }

    /* Lightbox */
    .lightbox-overlay {
      display: none;
      position: fixed;
      inset: 0;
      z-index: 9999;
      background: rgba(0,0,0,0.92);
      align-items: center;
      justify-content: center;
      cursor: zoom-out;
      animation: lb-fade-in 0.2s ease;
    }
    .lightbox-overlay.active {
      display: flex;
    }
    @keyframes lb-fade-in {
      from { opacity: 0; }
      to   { opacity: 1; }
    }
    .lightbox-img {
      max-width: 92vw;
      max-height: 90vh;
      object-fit: contain;
      border-radius: 6px;
      box-shadow: 0 8px 48px rgba(0,0,0,0.7);
      animation: lb-scale-in 0.22s ease;
      cursor: default;
    }
    @keyframes lb-scale-in {
      from { transform: scale(0.93); opacity: 0; }
      to   { transform: scale(1);    opacity: 1; }
    }
    .lightbox-close {
      position: fixed;
      top: 18px;
      right: 22px;
      width: 42px;
      height: 42px;
      background: rgba(255,255,255,0.12);
      border: none;
      border-radius: 50%;
      color: #fff;
      font-size: 22px;
      line-height: 1;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: background 0.15s;
    }
    .lightbox-close:hover {
      background: rgba(255,255,255,0.25);
    }
    .lightbox-caption {
      position: fixed;
      bottom: 20px;
      left: 50%;
      transform: translateX(-50%);
      color: rgba(255,255,255,0.7);
      font-size: 0.82rem;
      text-align: center;
      max-width: 80vw;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    /* Sticky sidebar */
    .article-sidebar-sticky {
      position: sticky;
      top: calc(var(--nav-height) + var(--ticker-height) + 20px);
      display: flex;
      flex-direction: column;
      gap: var(--space-xl);
    }

    @media (max-width: 768px) {
      .article-hero img {
        height: 280px;
      }
      .article-meta {
        gap: var(--space-md);
      }
      .article-share {
        flex-wrap: wrap;
      }
      .related-grid {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body>

  <!-- ========== BREAKING NEWS TICKER ========== -->
  <div class="ticker" id="ticker">
    <div class="ticker__label">
      <span class="ticker__dot"></span>
      BREAKING NEWS
    </div>
    <div class="ticker__track">
      <div class="ticker__content" id="tickerContent">
        <?php foreach($breaking_news as $bn): ?>
        <a href="article.php?slug=<?php echo urlencode($bn['slug']); ?>" class="ticker__item" style="color: inherit; text-decoration: none;"><?php echo htmlspecialchars($bn['title']); ?></a>
        <?php endforeach; ?>
        <?php foreach($breaking_news as $bn): ?>
        <a href="article.php?slug=<?php echo urlencode($bn['slug']); ?>" class="ticker__item" style="color: inherit; text-decoration: none;"><?php echo htmlspecialchars($bn['title']); ?></a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- ========== NAVIGATION ========== -->
  <nav class="nav" id="navbar">
    <div class="container">
      <div class="nav__top">
        <a href="index.php" class="nav__brand">
          <div class="nav__logo">
            <div class="nav__logo-icon">PM</div>
            <div class="nav__logo-text">
              <span class="name">PERDANA MENTRI</span>
              <span class="tagline">Portal Berita Terpercaya</span>
            </div>
          </div>
        </a>
        <div class="nav__actions">
          <div class="nav__datetime" id="navDatetime">
            <span class="nav__date" id="navDate"></span>
            <span class="nav__time" id="navTime"></span>
          </div>
          <button class="nav__btn" id="searchToggle" aria-label="Cari berita">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          </button>
          <button class="nav__btn" id="themeToggle" aria-label="Ganti tema">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" id="themeIcon">
              <circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>
            </svg>
          </button>
          <button class="nav__btn" id="menuToggle" aria-label="Menu" style="display:none;">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
          </button>
        </div>
      </div>
    </div>

    <!-- Category Navigation -->
    <div class="nav__categories">
      <div class="container">
        <ul class="nav__cat-list" id="categoryNav">
          <li class="nav__cat-item" data-category="terbaru"><a href="index.php" style="color:inherit;text-decoration:none;">🏠 Terbaru</a></li>
          <?php foreach ($categories as $cat): ?>
          <li class="nav__cat-item <?php echo (!$page_not_found && $article['category_slug'] === $cat['slug']) ? 'active' : ''; ?>" data-category="<?php echo $cat['slug']; ?>">
            <a href="category.php?slug=<?php echo urlencode($cat['slug']); ?>" style="color:inherit;text-decoration:none;"><?php echo htmlspecialchars($cat['name']); ?></a>
          </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  </nav>

  <!-- ========== SEARCH OVERLAY ========== -->
  <div class="search-overlay" id="searchOverlay">
    <div class="search-box">
      <input type="text" class="search-box__input" placeholder="Cari berita, topik, atau kata kunci..." id="searchInput" autocomplete="off">
      <p style="font-size:0.78rem; color:var(--text-tertiary); margin-top:var(--space-sm); padding:0 var(--space-sm);">Tekan <kbd style="background:var(--bg-tertiary); padding:2px 6px; border-radius:4px; font-family:var(--font-mono); font-size:0.72rem;">ESC</kbd> untuk menutup</p>
    </div>
  </div>

  <!-- ========== MOBILE MENU ========== -->
  <div class="mobile-menu__overlay" id="mobileOverlay"></div>
  <div class="mobile-menu" id="mobileMenu">
    <button class="mobile-menu__close" id="mobileClose" aria-label="Tutup menu">✕</button>
    <div class="nav__logo" style="margin-bottom:var(--space-lg);">
      <div class="nav__logo-icon">PM</div>
      <div class="nav__logo-text">
        <span class="name">PERDANA MENTRI</span>
        <span class="tagline">Portal Berita Terpercaya</span>
      </div>
    </div>
    <ul class="mobile-menu__list">
      <li><a class="mobile-menu__item" href="index.php">🏠 Beranda</a></li>
      <?php foreach ($categories as $cat): ?>
      <li><a class="mobile-menu__item" href="category.php?slug=<?php echo urlencode($cat['slug']); ?>"><?php echo htmlspecialchars($cat['name']); ?></a></li>
      <?php endforeach; ?>
    </ul>
  </div>

  <?php if ($page_not_found): ?>
  <!-- ========== 404 NOT FOUND ========== -->
  <section class="content">
    <div class="container">
      <div class="not-found">
        <div class="not-found-icon">📰</div>
        <h1>Berita Tidak Ditemukan</h1>
        <p>Maaf, berita yang Anda cari tidak ditemukan atau mungkin sudah dihapus.</p>
        <a href="index.php" class="not-found-btn">
          ← Kembali ke Beranda
        </a>
      </div>
    </div>
  </section>

  <?php else: ?>
  <!-- ========== ARTICLE CONTENT ========== -->
  <section class="content">
    <div class="container">
      <div class="content__grid">

        <!-- Main Article -->
        <main>
          <!-- Breadcrumb -->
          <nav class="article-breadcrumb">
            <a href="index.php">Beranda</a>
            <span class="separator">›</span>
            <a href="category.php?slug=<?php echo urlencode($article['category_slug']); ?>"><?php echo htmlspecialchars($article['category_name']); ?></a>
            <span class="separator">›</span>
            <span style="color: var(--text-tertiary);"><?php echo htmlspecialchars(mb_strimwidth($article['title'], 0, 50, '...')); ?></span>
          </nav>

          <!-- Article Header -->
          <div class="article-header">
            <a href="category.php?slug=<?php echo urlencode($article['category_slug']); ?>" class="article-category-badge">
              <?php echo htmlspecialchars($article['category_name']); ?>
            </a>

            <h1 class="article-title"><?php echo htmlspecialchars($article['title']); ?></h1>

            <div class="article-meta">
              <div class="article-meta-item" style="gap: 10px;">
                <div class="article-author-avatar">PM</div>
                <div>
                  <div style="font-weight: 600; color: var(--text-primary); font-size: 0.9rem;">Redaksi PM</div>
                  <div style="font-size: 0.78rem; color: var(--text-tertiary);">Editor</div>
                </div>
              </div>
              <div class="article-meta-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                <?php echo formatDateID($article['published_at']); ?>
              </div>
              <div class="article-meta-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                <?php echo number_format($article['views']); ?> dibaca
              </div>
              <div class="article-meta-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                <?php echo timeAgo($article['published_at']); ?>
              </div>
            </div>
          </div>

          <!-- Hero Image -->
          <?php if ($article['image_path']): ?>
          <div class="article-hero animate-fade-in-up">
            <img src="<?php echo htmlspecialchars($article['image_path']); ?>"
                 alt="<?php echo htmlspecialchars($article['title']); ?>" loading="eager"
                 class="article-hero__img-clickable"
                 onclick="openLightbox(this.src, this.alt)">
            <div class="article-hero__zoom-hint">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="11" y1="8" x2="11" y2="14"/><line x1="8" y1="11" x2="14" y2="11"/></svg>
              Klik untuk perbesar
            </div>
          </div>
          <?php endif; ?>

          <!-- Article Body -->
          <div class="article-body">
            <?php echo $article['content']; ?>
          </div>

          <!-- Tags -->
          <div class="article-tags">
            <a href="category.php?slug=<?php echo urlencode($article['category_slug']); ?>" class="article-tag">
              #<?php echo htmlspecialchars($article['category_name']); ?>
            </a>
            <?php if ($article['is_breaking']): ?>
              <span class="article-tag">#BreakingNews</span>
            <?php endif; ?>
            <?php if ($article['is_trending']): ?>
              <span class="article-tag">#Trending</span>
            <?php endif; ?>
            <span class="article-tag">#PerdanaMentri</span>
          </div>

          <!-- Share Buttons -->
          <div class="article-share">
            <span class="article-share-label">Bagikan:</span>
            <?php
              $share_url = urlencode("https://perdanamentri.com/article.php?slug=" . $article['slug']);
              $share_title = urlencode($article['title']);
            ?>
            <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo $share_url; ?>" target="_blank" rel="noopener" class="share-btn share-btn--fb" title="Facebook">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg>
            </a>
            <a href="https://twitter.com/intent/tweet?url=<?php echo $share_url; ?>&text=<?php echo $share_title; ?>" target="_blank" rel="noopener" class="share-btn share-btn--tw" title="Twitter/X">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
            </a>
            <a href="https://api.whatsapp.com/send?text=<?php echo $share_title; ?>%20<?php echo $share_url; ?>" target="_blank" rel="noopener" class="share-btn share-btn--wa" title="WhatsApp">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
            </a>
            <a href="https://t.me/share/url?url=<?php echo $share_url; ?>&text=<?php echo $share_title; ?>" target="_blank" rel="noopener" class="share-btn share-btn--tg" title="Telegram">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M11.944 0A12 12 0 000 12a12 12 0 0012 12 12 12 0 0012-12A12 12 0 0012 0a12 12 0 00-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 01.171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.479.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg>
            </a>
            <button class="share-btn share-btn--copy" title="Salin Link" onclick="copyArticleLink()">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
            </button>
          </div>

          <!-- Related Articles -->
          <?php if (!empty($related_articles)): ?>
          <div class="related-section">
            <h2 class="headline headline--section">Berita Terkait</h2>
            <div class="related-grid">
              <?php foreach ($related_articles as $rel): ?>
              <article class="news-card">
                <div class="news-card__img-wrapper">
                  <img src="<?php echo htmlspecialchars($rel['image_path'] ?: 'assets/hero-teknologi.png'); ?>" 
                       alt="<?php echo htmlspecialchars($rel['title']); ?>" class="news-card__img" loading="lazy">
                  <span class="news-card__badge badge badge--info"><?php echo htmlspecialchars($rel['category_name']); ?></span>
                </div>
                <div class="news-card__body">
                  <h3 class="headline headline--card">
                    <a href="article.php?slug=<?php echo urlencode($rel['slug']); ?>" style="color: inherit; text-decoration: none;">
                      <?php echo htmlspecialchars($rel['title']); ?>
                    </a>
                  </h3>
                  <p class="news-card__excerpt"><?php echo htmlspecialchars(mb_substr(strip_tags($rel['content']), 0, 80)) . '...'; ?></p>
                  <div class="meta">
                    <span><?php echo htmlspecialchars($rel['category_name']); ?></span>
                    <span class="meta__dot"></span>
                    <span><?php echo date('d M Y', strtotime($rel['published_at'])); ?></span>
                  </div>
                </div>
              </article>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endif; ?>

        </main>

        <!-- Sidebar -->
        <aside class="sidebar">
          <div class="article-sidebar-sticky">

            <!-- Trending Widget -->
            <div class="sidebar__widget">
              <h3 class="sidebar__title"><span class="icon">🔥</span> Trending Sekarang</h3>
              <?php foreach ($trending_news as $idx => $trend): ?>
              <a href="article.php?slug=<?php echo urlencode($trend['slug']); ?>" style="text-decoration: none; color: inherit;">
                <div class="trending-item">
                  <span class="trending-item__rank"><?php echo str_pad($idx + 1, 2, '0', STR_PAD_LEFT); ?></span>
                  <div class="trending-item__content">
                    <div class="trending-item__title"><?php echo htmlspecialchars($trend['title']); ?></div>
                    <div class="trending-item__meta"><?php echo htmlspecialchars($trend['category_name']); ?> • <?php echo number_format($trend['views']); ?> dibaca</div>
                  </div>
                </div>
              </a>
              <?php endforeach; ?>
              <?php if(empty($trending_news)): ?>
              <p style="font-size: 0.9rem; color: var(--text-tertiary);">Belum ada berita trending.</p>
              <?php endif; ?>
            </div>

            <!-- Berita Terbaru -->
            <div class="sidebar__widget">
              <h3 class="sidebar__title"><span class="icon">📰</span> Berita Terbaru</h3>
              <?php foreach ($latest_sidebar as $lat): ?>
              <div class="news-card--mini">
                <div class="news-card__thumb">
                  <a href="article.php?slug=<?php echo urlencode($lat['slug']); ?>">
                    <img src="<?php echo htmlspecialchars($lat['image_path'] ?: 'assets/hero-teknologi.png'); ?>" alt="<?php echo htmlspecialchars($lat['title']); ?>" loading="lazy">
                  </a>
                </div>
                <div>
                  <h4 class="headline headline--card">
                    <a href="article.php?slug=<?php echo urlencode($lat['slug']); ?>" style="color: inherit; text-decoration: none;">
                      <?php echo htmlspecialchars(mb_strimwidth($lat['title'], 0, 60, '...')); ?>
                    </a>
                  </h4>
                  <div class="meta">
                    <span><?php echo htmlspecialchars($lat['category_name']); ?></span>
                    <span class="meta__dot"></span>
                    <span><?php echo timeAgo($lat['published_at']); ?></span>
                  </div>
                </div>
              </div>
              <?php endforeach; ?>
            </div>

            <!-- Newsletter -->
            <div class="sidebar__widget newsletter">
              <h3 class="sidebar__title"><span class="icon">📬</span> Newsletter Harian</h3>
              <p class="newsletter__text">Dapatkan rangkuman berita terpenting langsung di inbox Anda.</p>
              <form class="newsletter__form" onsubmit="event.preventDefault(); alert('Terima kasih telah berlangganan!');">
                <input type="email" class="newsletter__input" placeholder="Masukkan email Anda" required>
                <button type="submit" class="newsletter__btn">Berlangganan Gratis →</button>
              </form>
            </div>

          </div>
        </aside>

      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- ========== FOOTER ========== -->
  <footer class="footer">
    <div class="container">
      <div class="footer__grid">
        <div class="footer__brand">
          <div class="footer__logo">
            <div class="footer__logo-icon">PM</div>
            <span class="footer__logo-name">PERDANA MENTRI</span>
          </div>
          <p class="footer__desc">Portal berita terkini, terlengkap, dan terpercaya Indonesia.</p>
          <div class="footer__social">
            <a href="#" class="footer__social-link" aria-label="Facebook"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg></a>
            <a href="#" class="footer__social-link" aria-label="Twitter"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg></a>
            <a href="#" class="footer__social-link" aria-label="Instagram"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></a>
            <a href="#" class="footer__social-link" aria-label="YouTube"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M23.498 6.186a3.016 3.016 0 00-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 00.502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 002.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 002.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg></a>
          </div>
        </div>
        <div>
          <h4 class="footer__col-title">Kategori</h4>
          <ul class="footer__links">
            <?php foreach ($categories as $cat): ?>
            <li><a href="category.php?slug=<?php echo urlencode($cat['slug']); ?>" class="footer__link"><?php echo htmlspecialchars($cat['name']); ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div>
          <h4 class="footer__col-title">Layanan</h4>
          <ul class="footer__links">
            <li><a href="#" class="footer__link">Redaksi</a></li>
            <li><a href="#" class="footer__link">Pedoman Media Siber</a></li>
            <li><a href="#" class="footer__link">Iklan</a></li>
            <li><a href="#" class="footer__link">Newsletter</a></li>
          </ul>
        </div>
        <div>
          <h4 class="footer__col-title">Tentang</h4>
          <ul class="footer__links">
            <li><a href="#" class="footer__link">Tentang Kami</a></li>
            <li><a href="#" class="footer__link">Kontak</a></li>
            <li><a href="#" class="footer__link">Kebijakan Privasi</a></li>
            <li><a href="#" class="footer__link">Syarat & Ketentuan</a></li>
          </ul>
        </div>
      </div>
      <div class="footer__bottom">
        <span>© 2026 PerdanaMentri.com — Seluruh hak cipta dilindungi.</span>
        <div class="footer__bottom-links">
          <a href="#">Kebijakan Privasi</a>
          <a href="#">Syarat Layanan</a>
        </div>
      </div>
    </div>
  </footer>

  <!-- Lightbox Overlay -->
  <div class="lightbox-overlay" id="lightboxOverlay" onclick="closeLightbox()">
    <button class="lightbox-close" onclick="closeLightbox()" aria-label="Tutup">✕</button>
    <img class="lightbox-img" id="lightboxImg" src="" alt="" onclick="event.stopPropagation()">
    <div class="lightbox-caption" id="lightboxCaption"></div>
  </div>

  <button class="back-to-top" id="backToTop" aria-label="Kembali ke atas">
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"/></svg>
  </button>

  <script src="script.js"></script>
  <script>
    function openLightbox(src, alt) {
      const overlay = document.getElementById('lightboxOverlay');
      document.getElementById('lightboxImg').src = src;
      document.getElementById('lightboxCaption').textContent = alt;
      overlay.classList.add('active');
      document.body.style.overflow = 'hidden';
    }
    function closeLightbox() {
      document.getElementById('lightboxOverlay').classList.remove('active');
      document.body.style.overflow = '';
    }
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') closeLightbox();
    });

    function copyArticleLink() {
      const url = window.location.href;
      navigator.clipboard.writeText(url).then(() => {
        const btn = document.querySelector('.share-btn--copy');
        btn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>';
        btn.style.background = '#10B981';
        btn.style.color = '#fff';
        setTimeout(() => {
          btn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>';
          btn.style.background = '';
          btn.style.color = '';
        }, 2000);
      });
    }
  </script>
</body>
</html>
