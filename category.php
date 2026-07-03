<?php
require_once __DIR__ . '/admin/config/db.php';

// Get category by slug
$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';

if (empty($slug)) {
    header('Location: index.php');
    exit;
}

// Fetch category
$stmt = $pdo->prepare("SELECT * FROM categories WHERE slug = ?");
$stmt->execute([$slug]);
$category = $stmt->fetch();

if (!$category) {
    http_response_code(404);
    $page_not_found = true;
} else {
    $page_not_found = false;
}

// Fetch all categories for nav
$categories = $pdo->query("SELECT * FROM categories ORDER BY id ASC")->fetchAll();

// Fetch articles in this category
$articles = [];
$total_articles = 0;
if (!$page_not_found) {
    // Pagination
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $per_page = 9;
    $offset = ($page - 1) * $per_page;

    // Count total
    $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM articles WHERE category_id = ?");
    $count_stmt->execute([$category['id']]);
    $total_articles = $count_stmt->fetchColumn();
    $total_pages = ceil($total_articles / $per_page);

    // Fetch articles (content dibatasi 500 char untuk excerpt)
    $stmt = $pdo->prepare("SELECT a.id, a.title, a.slug, a.image_path, a.views, a.published_at,
                                  SUBSTRING(a.content, 1, 500) as content,
                                  c.name as category_name, c.slug as category_slug
                           FROM articles a
                           LEFT JOIN categories c ON a.category_id = c.id
                           WHERE a.category_id = ?
                           ORDER BY a.published_at DESC
                           LIMIT ? OFFSET ?");
    $stmt->execute([$category['id'], $per_page, $offset]);
    $articles = $stmt->fetchAll();
}

// Breaking news for ticker
$breaking_news = $pdo->query("SELECT title, slug FROM articles WHERE is_breaking = 1 ORDER BY published_at DESC LIMIT 5")->fetchAll();

// Trending for sidebar
$trending_news = $pdo->query("SELECT a.id, a.title, a.slug, a.views, c.name as category_name
                              FROM articles a
                              LEFT JOIN categories c ON a.category_id = c.id
                              WHERE is_trending = 1 ORDER BY views DESC LIMIT 5")->fetchAll();

// Helper function
function timeAgoCat($datetime) {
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

// Category emoji map
$category_emojis = [
    'politik' => '🏛️',
    'ekonomi' => '📊',
    'teknologi' => '💻',
    'olahraga' => '⚽',
    'hiburan' => '🎬',
    'internasional' => '🌍',
    'kesehatan' => '🏥',
    'pendidikan' => '📚',
    'gaya-hidup' => '✨',
];
$cat_emoji = $category_emojis[$slug] ?? '📰';
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php if (!$page_not_found): ?>
  <title>Berita <?php echo htmlspecialchars($category['name']); ?> Terbaru — Perdana Mentri</title>
  <meta name="description" content="Kumpulan berita <?php echo htmlspecialchars($category['name']); ?> terbaru dan terpercaya dari Perdana Mentri. Baca selengkapnya di sini.">
  <meta property="og:title" content="Berita <?php echo htmlspecialchars($category['name']); ?> — Perdana Mentri">
  <meta property="og:description" content="Kumpulan berita <?php echo htmlspecialchars($category['name']); ?> terbaru dan terpercaya.">
  <meta property="og:type" content="website">
  <?php else: ?>
  <title>Kategori Tidak Ditemukan — Perdana Mentri</title>
  <?php endif; ?>
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='20' fill='%23DC2626'/><text x='50' y='68' font-family='Arial' font-weight='900' font-size='55' fill='white' text-anchor='middle'>PM</text></svg>">
  <link rel="stylesheet" href="style.css">
  <style>
    /* ===== CATEGORY PAGE STYLES ===== */

    /* Compact category header — theme-adaptive */
    .cat-header {
      background: var(--bg-secondary);
      border-bottom: 1px solid var(--border-color);
      padding: var(--space-lg) 0;
      margin-bottom: var(--space-2xl);
    }
    .cat-header__inner {
      display: flex;
      align-items: center;
      gap: var(--space-lg);
    }
    .cat-header__icon {
      width: 58px;
      height: 58px;
      background: var(--color-accent-light);
      border-radius: var(--radius-lg);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.65rem;
      flex-shrink: 0;
      border: 1px solid rgba(220,38,38,0.15);
    }
    .cat-header__info {
      flex: 1;
      min-width: 0;
    }
    .cat-header__breadcrumb {
      display: flex;
      align-items: center;
      gap: 6px;
      font-size: 0.78rem;
      color: var(--text-tertiary);
      margin-bottom: 5px;
    }
    .cat-header__breadcrumb a {
      color: var(--text-secondary);
      text-decoration: none;
      transition: color var(--transition-fast);
    }
    .cat-header__breadcrumb a:hover { color: var(--color-accent); }
    .cat-header__title {
      font-family: var(--font-heading);
      font-size: 1.45rem;
      font-weight: 800;
      color: var(--text-primary);
      letter-spacing: -0.02em;
      line-height: 1.2;
    }
    .cat-header__desc {
      font-size: 0.82rem;
      color: var(--text-tertiary);
      margin-top: 3px;
    }
    .cat-header__badge {
      background: var(--color-accent);
      color: #fff;
      font-size: 0.78rem;
      font-weight: 700;
      padding: 6px 14px;
      border-radius: var(--radius-full);
      white-space: nowrap;
      flex-shrink: 0;
    }
    @media (max-width: 480px) {
      .cat-header__badge { display: none; }
      .cat-header__icon { width: 44px; height: 44px; font-size: 1.3rem; }
    }

    .category-articles-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
      gap: var(--space-lg);
    }

    /* Pagination */
    .pagination-wrapper {
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 8px;
      margin-top: var(--space-2xl);
      padding-top: var(--space-xl);
      border-top: 1px solid var(--border-color);
    }
    .page-link {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 40px;
      height: 40px;
      padding: 0 12px;
      border-radius: var(--radius-md);
      font-size: 0.88rem;
      font-weight: 600;
      text-decoration: none;
      color: var(--text-secondary);
      background: var(--bg-card);
      border: 1px solid var(--border-color);
      transition: all var(--transition-fast);
    }
    .page-link:hover {
      background: var(--bg-secondary);
      border-color: var(--color-accent);
      color: var(--color-accent);
    }
    .page-link.active {
      background: var(--color-accent);
      border-color: var(--color-accent);
      color: #fff;
    }
    .page-link.disabled {
      opacity: 0.4;
      pointer-events: none;
    }

    /* Not found for category */
    .cat-not-found {
      text-align: center;
      padding: var(--space-3xl) var(--space-xl);
    }
    .cat-not-found-icon {
      font-size: 5rem;
      margin-bottom: var(--space-lg);
    }
    .cat-not-found h1 {
      font-family: var(--font-heading);
      font-size: 2rem;
      font-weight: 800;
      margin-bottom: var(--space-md);
      color: var(--text-primary);
    }
    .cat-not-found p {
      color: var(--text-secondary);
      font-size: 1.05rem;
      margin-bottom: var(--space-xl);
    }
    .cat-not-found-btn {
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
    .cat-not-found-btn:hover {
      background: var(--color-accent-hover);
      transform: translateY(-2px);
      box-shadow: var(--shadow-md);
    }

    .empty-category {
      text-align: center;
      padding: var(--space-3xl) var(--space-xl);
      color: var(--text-tertiary);
    }
    .empty-category-icon {
      font-size: 4rem;
      margin-bottom: var(--space-md);
    }

    @media (max-width: 768px) {
      .category-articles-grid {
        grid-template-columns: 1fr;
      }
      .category-hero-stats {
        gap: var(--space-lg);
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

    <div class="nav__categories">
      <div class="container">
        <ul class="nav__cat-list" id="categoryNav">
          <li class="nav__cat-item" data-category="terbaru"><a href="index.php" style="color:inherit;text-decoration:none;">🏠 Terbaru</a></li>
          <?php foreach ($categories as $cat): ?>
          <li class="nav__cat-item <?php echo (!$page_not_found && $category['slug'] === $cat['slug']) ? 'active' : ''; ?>" data-category="<?php echo $cat['slug']; ?>">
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
  <!-- ========== 404 ========== -->
  <section class="content">
    <div class="container">
      <div class="cat-not-found">
        <div class="cat-not-found-icon">📂</div>
        <h1>Kategori Tidak Ditemukan</h1>
        <p>Maaf, kategori yang Anda cari tidak ditemukan.</p>
        <a href="index.php" class="cat-not-found-btn">← Kembali ke Beranda</a>
      </div>
    </div>
  </section>

  <?php else: ?>
  <!-- ========== CATEGORY HEADER ========== -->
  <div class="cat-header">
    <div class="container">
      <div class="cat-header__inner">
        <div class="cat-header__icon"><?php echo $cat_emoji; ?></div>
        <div class="cat-header__info">
          <nav class="cat-header__breadcrumb">
            <a href="index.php">Beranda</a>
            <span>›</span>
            <span><?php echo htmlspecialchars($category['name']); ?></span>
          </nav>
          <h1 class="cat-header__title">Berita <?php echo htmlspecialchars($category['name']); ?></h1>
          <p class="cat-header__desc">Kumpulan berita <?php echo htmlspecialchars(strtolower($category['name'])); ?> terbaru dan terpercaya</p>
        </div>
        <span class="cat-header__badge"><?php echo number_format($total_articles); ?> Artikel</span>
      </div>
    </div>
  </div>

  <!-- ========== ARTICLES GRID ========== -->
  <section class="content">
    <div class="container">
      <div class="content__grid">

        <main>
          <?php if (empty($articles)): ?>
            <div class="empty-category">
              <div class="empty-category-icon">📭</div>
              <p>Belum ada berita di kategori ini</p>
            </div>
          <?php else: ?>
            <div class="category-articles-grid">
              <?php foreach ($articles as $idx => $art): ?>
              <article class="news-card animate-fade-in-up <?php echo $idx > 0 ? 'delay-'.min($idx, 5) : ''; ?>">
                <div class="news-card__img-wrapper">
                  <a href="article.php?slug=<?php echo urlencode($art['slug']); ?>">
                    <img src="<?php echo htmlspecialchars($art['image_path'] ?: 'assets/hero-teknologi.png'); ?>" 
                         alt="<?php echo htmlspecialchars($art['title']); ?>" class="news-card__img" loading="lazy">
                  </a>
                  <span class="news-card__badge badge badge--info"><?php echo htmlspecialchars($art['category_name']); ?></span>
                </div>
                <div class="news-card__body">
                  <h3 class="headline headline--card">
                    <a href="article.php?slug=<?php echo urlencode($art['slug']); ?>" style="color: inherit; text-decoration: none;">
                      <?php echo htmlspecialchars($art['title']); ?>
                    </a>
                  </h3>
                  <p class="news-card__excerpt"><?php echo htmlspecialchars(mb_substr(strip_tags($art['content']), 0, 100)) . '...'; ?></p>
                  <div class="meta">
                    <span><?php echo number_format($art['views']); ?> dibaca</span>
                    <span class="meta__dot"></span>
                    <span><?php echo timeAgoCat($art['published_at']); ?></span>
                  </div>
                </div>
              </article>
              <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination-wrapper">
              <a href="category.php?slug=<?php echo urlencode($slug); ?>&page=<?php echo $page - 1; ?>" 
                 class="page-link <?php echo $page <= 1 ? 'disabled' : ''; ?>">← Prev</a>
              
              <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <?php if ($i == 1 || $i == $total_pages || abs($i - $page) <= 2): ?>
                  <a href="category.php?slug=<?php echo urlencode($slug); ?>&page=<?php echo $i; ?>" 
                     class="page-link <?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                <?php elseif (abs($i - $page) == 3): ?>
                  <span class="page-link" style="border:none;background:none;">...</span>
                <?php endif; ?>
              <?php endfor; ?>
              
              <a href="category.php?slug=<?php echo urlencode($slug); ?>&page=<?php echo $page + 1; ?>" 
                 class="page-link <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">Next →</a>
            </div>
            <?php endif; ?>
          <?php endif; ?>
        </main>

        <!-- Sidebar -->
        <aside class="sidebar">
          <!-- All Categories -->
          <div class="sidebar__widget">
            <h3 class="sidebar__title"><span class="icon">📁</span> Semua Kategori</h3>
            <div style="display: flex; flex-direction: column; gap: 4px;">
              <?php foreach ($categories as $cat): ?>
              <a href="category.php?slug=<?php echo urlencode($cat['slug']); ?>" 
                 style="display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: var(--radius-md); text-decoration: none; color: var(--text-primary); font-weight: 500; font-size: 0.9rem; transition: all var(--transition-fast); <?php echo $cat['slug'] === $slug ? 'background: var(--color-accent-light); color: var(--color-accent);' : ''; ?>"
                 onmouseover="this.style.background='var(--bg-secondary)'" 
                 onmouseout="this.style.background='<?php echo $cat['slug'] === $slug ? 'var(--color-accent-light)' : 'transparent'; ?>'">
                <span><?php echo $category_emojis[$cat['slug']] ?? '📰'; ?></span>
                <?php echo htmlspecialchars($cat['name']); ?>
              </a>
              <?php endforeach; ?>
            </div>
          </div>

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

          <!-- Newsletter -->
          <div class="sidebar__widget newsletter">
            <h3 class="sidebar__title"><span class="icon">📬</span> Newsletter Harian</h3>
            <p class="newsletter__text">Dapatkan rangkuman berita terpenting langsung di inbox Anda.</p>
            <form class="newsletter__form" onsubmit="event.preventDefault(); alert('Terima kasih telah berlangganan!');">
              <input type="email" class="newsletter__input" placeholder="Masukkan email Anda" required>
              <button type="submit" class="newsletter__btn">Berlangganan Gratis →</button>
            </form>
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

  <button class="back-to-top" id="backToTop" aria-label="Kembali ke atas">
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"/></svg>
  </button>

  <script src="script.js"></script>
</body>
</html>
