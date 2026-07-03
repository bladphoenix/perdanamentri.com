<?php
require_once __DIR__ . '/admin/config/db.php';

// Kolom standar tanpa content (hemat memori untuk listing)
$cols = "a.id, a.title, a.slug, a.image_path, a.is_breaking, a.is_hero, a.is_trending, a.is_editor_pick, a.is_video, a.video_duration, a.views, a.published_at, c.name as category_name";

// Fetch Categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY id ASC")->fetchAll();

// Fetch Breaking News
$breaking_news = $pdo->query("SELECT title, slug FROM articles WHERE is_breaking = 1 ORDER BY published_at DESC LIMIT 5")->fetchAll();

// Fetch Hero Article (satu-satunya yang butuh content untuk excerpt)
$hero_main = $pdo->query("SELECT $cols, a.content FROM articles a LEFT JOIN categories c ON a.category_id = c.id WHERE is_hero = 1 ORDER BY published_at DESC LIMIT 1")->fetch();

// Fetch Side Hero Articles
$hero_sides = $pdo->query("SELECT $cols FROM articles a LEFT JOIN categories c ON a.category_id = c.id WHERE is_hero = 0 ORDER BY published_at DESC LIMIT 2")->fetchAll();

// Fetch Latest News
$latest_news = $pdo->query("SELECT $cols FROM articles a LEFT JOIN categories c ON a.category_id = c.id ORDER BY published_at DESC LIMIT 6")->fetchAll();

// Fetch Trending
$trending_news = $pdo->query("SELECT $cols FROM articles a LEFT JOIN categories c ON a.category_id = c.id WHERE is_trending = 1 ORDER BY views DESC LIMIT 7")->fetchAll();

// Fetch Editor Picks
$editor_picks = $pdo->query("SELECT $cols FROM articles a LEFT JOIN categories c ON a.category_id = c.id WHERE is_editor_pick = 1 ORDER BY published_at DESC LIMIT 3")->fetchAll();

// Fetch Videos
$videos = $pdo->query("SELECT $cols FROM articles a LEFT JOIN categories c ON a.category_id = c.id WHERE is_video = 1 ORDER BY published_at DESC LIMIT 4")->fetchAll();

// Fetch Specific Category Sections
$politik_news = $pdo->query("SELECT $cols FROM articles a LEFT JOIN categories c ON a.category_id = c.id WHERE c.slug = 'politik' ORDER BY published_at DESC LIMIT 3")->fetchAll();
$ekonomi_news = $pdo->query("SELECT $cols FROM articles a LEFT JOIN categories c ON a.category_id = c.id WHERE c.slug = 'ekonomi' ORDER BY published_at DESC LIMIT 3")->fetchAll();
$hiburan_news = $pdo->query("SELECT $cols FROM articles a LEFT JOIN categories c ON a.category_id = c.id WHERE c.slug = 'hiburan' ORDER BY published_at DESC LIMIT 3")->fetchAll();

?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Perdana Mentri — Portal Berita Terkini & Terpercaya Indonesia</title>
  <meta name="description" content="PerdanaMentri.com adalah portal berita terkini, terlengkap, dan terpercaya. Dapatkan informasi terbaru seputar politik, ekonomi, teknologi, olahraga, hiburan, dan internasional.">
  <meta name="keywords" content="berita terkini, berita hari ini, politik indonesia, ekonomi, teknologi, olahraga, perdana mentri">
  <meta name="author" content="Perdana Mentri">
  <meta property="og:title" content="Perdana Mentri — Portal Berita Terkini & Terpercaya">
  <meta property="og:description" content="Portal berita terkini, terlengkap, dan terpercaya Indonesia.">
  <meta property="og:type" content="website">
  <meta property="og:url" content="https://perdanamentri.com">
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='20' fill='%23DC2626'/><text x='50' y='68' font-family='Arial' font-weight='900' font-size='55' fill='white' text-anchor='middle'>PM</text></svg>">
  <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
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
        <a href="article.php?slug=<?php echo urlencode($bn['slug']); ?>" class="ticker__item" style="color:inherit;text-decoration:none;"><?php echo htmlspecialchars($bn['title']); ?></a>
        <?php endforeach; ?>
        <!-- Duplicated for seamless scroll -->
        <?php foreach($breaking_news as $bn): ?>
        <a href="article.php?slug=<?php echo urlencode($bn['slug']); ?>" class="ticker__item" style="color:inherit;text-decoration:none;"><?php echo htmlspecialchars($bn['title']); ?></a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- ========== NAVIGATION ========== -->
  <nav class="nav" id="navbar">
    <div class="container">
      <div class="nav__top">
        <!-- Logo -->
        <a href="/" class="nav__brand">
          <div class="nav__logo">
            <div class="nav__logo-icon">PM</div>
            <div class="nav__logo-text">
              <span class="name">PERDANA MENTRI</span>
              <span class="tagline">Portal Berita Terpercaya</span>
            </div>
          </div>
        </a>

        <!-- DateTime & Actions -->
        <div class="nav__actions">
          <div class="nav__datetime" id="navDatetime">
            <span class="nav__date" id="navDate">Rabu, 18 Juni 2026</span>
            <span class="nav__time" id="navTime">20:00 WIB</span>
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
          <li class="nav__cat-item active" data-category="terbaru"><a href="index.php" style="color:inherit;text-decoration:none;">🏠 Terbaru</a></li>
          <?php foreach ($categories as $cat): ?>
          <li class="nav__cat-item" data-category="<?php echo $cat['slug']; ?>"><a href="category.php?slug=<?php echo urlencode($cat['slug']); ?>" style="color:inherit;text-decoration:none;"><?php echo htmlspecialchars($cat['name']); ?></a></li>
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

  <!-- ========== HERO SECTION ========== -->
  <section class="hero">
    <div class="container">
      <div class="hero__grid">
        <!-- Main Hero Article -->
        <?php if ($hero_main): ?>
        <article class="hero__main animate-fade-in-up" onclick="window.location.href='article.php?slug=<?php echo urlencode($hero_main['slug']); ?>'">
          <img src="<?php echo htmlspecialchars($hero_main['image_path'] ?: 'assets/hero-politik.png'); ?>" alt="<?php echo htmlspecialchars($hero_main['title']); ?>" class="hero__main-img" loading="eager">
          <div class="hero__main-overlay">
            <div class="hero__main-content">
              <span class="badge badge--accent">🔥 Berita Utama</span>
              <h1 class="headline headline--hero"><?php echo htmlspecialchars($hero_main['title']); ?></h1>
              <p class="hero__excerpt"><?php echo htmlspecialchars(mb_substr(strip_tags($hero_main['content']), 0, 150)) . '...'; ?></p>
              <div class="meta meta--light">
                <span><?php echo htmlspecialchars($hero_main['category_name']); ?></span>
                <span class="meta__dot"></span>
                <span><?php echo date('d M Y', strtotime($hero_main['published_at'])); ?></span>
              </div>
            </div>
          </div>
        </article>
        <?php else: ?>
        <article class="hero__main animate-fade-in-up">
            <img src="assets/hero-politik.png" alt="Berita Utama" class="hero__main-img" loading="eager">
            <div class="hero__main-overlay">
              <div class="hero__main-content">
                <span class="badge badge--accent">🔥 Berita Utama</span>
                <h1 class="headline headline--hero">Belum Ada Berita Utama</h1>
                <p class="hero__excerpt">Tandai artikel sebagai "Hero" di panel admin untuk menampilkannya di sini.</p>
              </div>
            </div>
        </article>
        <?php endif; ?>

        <!-- Side Hero Articles -->
        <div class="hero__side">
          <?php if (!empty($hero_sides)): ?>
            <?php foreach ($hero_sides as $idx => $side): ?>
            <article class="hero__side-card animate-fade-in-up delay-<?php echo $idx + 1; ?>" onclick="window.location.href='article.php?slug=<?php echo urlencode($side['slug']); ?>'">
              <img src="<?php echo htmlspecialchars($side['image_path'] ?: 'assets/hero-ekonomi.png'); ?>" alt="<?php echo htmlspecialchars($side['title']); ?>" class="hero__side-img" loading="eager">
              <div class="hero__side-overlay">
                <span class="badge badge--secondary"><?php echo htmlspecialchars($side['category_name']); ?></span>
                <h2 class="headline headline--side"><?php echo htmlspecialchars($side['title']); ?></h2>
                <div class="meta meta--light">
                  <span><?php echo date('d M Y', strtotime($side['published_at'])); ?></span>
                </div>
              </div>
            </article>
            <?php endforeach; ?>
            <?php // If only 1 side article, add another slot ?>
            <?php if (count($hero_sides) < 2): ?>
            <article class="hero__side-card animate-fade-in-up delay-2">
              <img src="assets/hero-teknologi.png" alt="Berita" class="hero__side-img" loading="eager">
              <div class="hero__side-overlay">
                <span class="badge badge--secondary">Terbaru</span>
                <h2 class="headline headline--side">Berita lainnya segera hadir</h2>
              </div>
            </article>
            <?php endif; ?>
          <?php else: ?>
            <article class="hero__side-card animate-fade-in-up delay-1">
              <img src="assets/hero-ekonomi.png" alt="Berita" class="hero__side-img" loading="eager">
              <div class="hero__side-overlay">
                <span class="badge badge--secondary">Terbaru</span>
                <h2 class="headline headline--side">Berita segera hadir</h2>
              </div>
            </article>
            <article class="hero__side-card animate-fade-in-up delay-2">
              <img src="assets/hero-teknologi.png" alt="Berita" class="hero__side-img" loading="eager">
              <div class="hero__side-overlay">
                <span class="badge badge--secondary">Terbaru</span>
                <h2 class="headline headline--side">Berita segera hadir</h2>
              </div>
            </article>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>

  <!-- ========== MAIN CONTENT ========== -->
  <section class="content">
    <div class="container">
      <div class="content__grid">

        <!-- Left: News Sections -->
        <main>

          <!-- Berita Terbaru Section -->
          <div class="news-section">
            <h2 class="headline headline--section">Berita Terbaru</h2>
            <div class="news-grid">
              <?php foreach ($latest_news as $idx => $news): ?>
              <article class="news-card <?php echo $idx > 0 ? 'animate-fade-in-up delay-'.$idx : 'animate-fade-in-up'; ?>" onclick="window.location.href='article.php?slug=<?php echo urlencode($news['slug']); ?>'">
                <div class="news-card__img-wrapper">
                  <img src="<?php echo htmlspecialchars($news['image_path'] ?: 'assets/hero-teknologi.png'); ?>" alt="<?php echo htmlspecialchars($news['title']); ?>" class="news-card__img" loading="lazy">
                  <span class="news-card__badge badge badge--info"><?php echo htmlspecialchars($news['category_name']); ?></span>
                </div>
                <div class="news-card__body">
                  <h3 class="headline headline--card"><?php echo htmlspecialchars($news['title']); ?></h3>
                  <p class="news-card__excerpt"><?php echo htmlspecialchars(mb_substr(strip_tags($news['content']), 0, 100)) . '...'; ?></p>
                  <div class="meta">
                    <span><?php echo htmlspecialchars($news['category_name']); ?></span>
                    <span class="meta__dot"></span>
                    <span><?php echo date('d M Y H:i', strtotime($news['published_at'])); ?></span>
                  </div>
                </div>
              </article>
              <?php endforeach; ?>
              
              <?php if(empty($latest_news)): ?>
              <p>Belum ada berita yang dipublikasikan.</p>
              <?php endif; ?>
            </div>
          </div>

          <?php if (!empty($politik_news)): ?>
          <!-- Politik Section -->
          <div class="news-section">
            <h2 class="headline headline--section">Politik & Pemerintahan</h2>
            <div class="news-grid">
              <?php foreach ($politik_news as $idx => $news): ?>
              <article class="news-card <?php echo $idx > 0 ? 'animate-fade-in-up delay-'.$idx : 'animate-fade-in-up'; ?>" onclick="window.location.href='article.php?slug=<?php echo urlencode($news['slug']); ?>'">
                <div class="news-card__img-wrapper">
                  <img src="<?php echo htmlspecialchars($news['image_path'] ?: 'assets/hero-politik.png'); ?>" alt="<?php echo htmlspecialchars($news['title']); ?>" class="news-card__img" loading="lazy">
                  <span class="news-card__badge badge badge--accent"><?php echo htmlspecialchars($news['category_name']); ?></span>
                </div>
                <div class="news-card__body">
                  <h3 class="headline headline--card"><?php echo htmlspecialchars($news['title']); ?></h3>
                  <p class="news-card__excerpt"><?php echo htmlspecialchars(mb_substr(strip_tags($news['content']), 0, 100)) . '...'; ?></p>
                  <div class="meta">
                    <span><?php echo htmlspecialchars($news['category_name']); ?></span>
                    <span class="meta__dot"></span>
                    <span><?php echo date('d M Y', strtotime($news['published_at'])); ?></span>
                  </div>
                </div>
              </article>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endif; ?>

          <?php if (!empty($ekonomi_news)): ?>
          <!-- Ekonomi & Bisnis Section -->
          <div class="news-section">
            <h2 class="headline headline--section">Ekonomi & Bisnis</h2>
            <div class="news-grid">
              <?php foreach ($ekonomi_news as $idx => $news): ?>
              <article class="news-card <?php echo $idx > 0 ? 'animate-fade-in-up delay-'.$idx : 'animate-fade-in-up'; ?>" onclick="window.location.href='article.php?slug=<?php echo urlencode($news['slug']); ?>'">
                <div class="news-card__img-wrapper">
                  <img src="<?php echo htmlspecialchars($news['image_path'] ?: 'assets/hero-ekonomi.png'); ?>" alt="<?php echo htmlspecialchars($news['title']); ?>" class="news-card__img" loading="lazy">
                  <span class="news-card__badge badge badge--secondary"><?php echo htmlspecialchars($news['category_name']); ?></span>
                </div>
                <div class="news-card__body">
                  <h3 class="headline headline--card"><?php echo htmlspecialchars($news['title']); ?></h3>
                  <p class="news-card__excerpt"><?php echo htmlspecialchars(mb_substr(strip_tags($news['content']), 0, 100)) . '...'; ?></p>
                  <div class="meta">
                    <span><?php echo htmlspecialchars($news['category_name']); ?></span>
                    <span class="meta__dot"></span>
                    <span><?php echo date('d M Y', strtotime($news['published_at'])); ?></span>
                  </div>
                </div>
              </article>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endif; ?>

          <?php if (!empty($hiburan_news)): ?>
          <!-- Hiburan Section -->
          <div class="news-section">
            <h2 class="headline headline--section">Hiburan & Budaya</h2>
            <div class="news-grid">
              <?php foreach ($hiburan_news as $idx => $news): ?>
              <article class="news-card <?php echo $idx > 0 ? 'animate-fade-in-up delay-'.$idx : 'animate-fade-in-up'; ?>" onclick="window.location.href='article.php?slug=<?php echo urlencode($news['slug']); ?>'">
                <div class="news-card__img-wrapper">
                  <img src="<?php echo htmlspecialchars($news['image_path'] ?: 'assets/hero-hiburan.png'); ?>" alt="<?php echo htmlspecialchars($news['title']); ?>" class="news-card__img" loading="lazy">
                  <span class="news-card__badge badge badge--glass"><?php echo htmlspecialchars($news['category_name']); ?></span>
                </div>
                <div class="news-card__body">
                  <h3 class="headline headline--card"><?php echo htmlspecialchars($news['title']); ?></h3>
                  <p class="news-card__excerpt"><?php echo htmlspecialchars(mb_substr(strip_tags($news['content']), 0, 100)) . '...'; ?></p>
                  <div class="meta">
                    <span><?php echo htmlspecialchars($news['category_name']); ?></span>
                    <span class="meta__dot"></span>
                    <span><?php echo date('d M Y', strtotime($news['published_at'])); ?></span>
                  </div>
                </div>
              </article>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endif; ?>

        </main>

        <!-- Right: Sidebar -->
        <aside class="sidebar">

          <!-- Weather Widget -->
          <div class="sidebar__widget">
            <h3 class="sidebar__title"><span class="icon">🌤️</span> Cuaca Hari Ini</h3>
            <div class="weather">
              <div class="weather__icon">⛅</div>
              <div class="weather__info">
                <div class="weather__temp">31°C</div>
                <div class="weather__desc">Berawan Sebagian</div>
                <div class="weather__location">Jakarta, Indonesia</div>
              </div>
            </div>
          </div>

          <!-- Trending Widget -->
          <div class="sidebar__widget">
            <h3 class="sidebar__title"><span class="icon">🔥</span> Trending Sekarang</h3>

            <?php foreach ($trending_news as $idx => $trend): ?>
            <div class="trending-item" onclick="window.location.href='article.php?slug=<?php echo urlencode($trend['slug']); ?>'" style="cursor: pointer;">
              <span class="trending-item__rank"><?php echo str_pad($idx + 1, 2, '0', STR_PAD_LEFT); ?></span>
              <div class="trending-item__content">
                <div class="trending-item__title"><?php echo htmlspecialchars($trend['title']); ?></div>
                <div class="trending-item__meta"><?php echo htmlspecialchars($trend['category_name']); ?> • <?php echo number_format($trend['views']); ?> dibaca</div>
              </div>
            </div>
            <?php endforeach; ?>
            
            <?php if(empty($trending_news)): ?>
            <p style="font-size: 0.9rem; color: #666;">Belum ada berita trending.</p>
            <?php endif; ?>
          </div>

          <!-- Berita Pilihan Editor -->
          <div class="sidebar__widget">
            <h3 class="sidebar__title"><span class="icon">⭐</span> Pilihan Editor</h3>

            <?php foreach ($editor_picks as $pick): ?>
            <div class="news-card--mini" onclick="window.location.href='article.php?slug=<?php echo urlencode($pick['slug']); ?>'" style="cursor: pointer;">
              <div class="news-card__thumb">
                <img src="<?php echo htmlspecialchars($pick['image_path'] ?: 'assets/hero-teknologi.png'); ?>" alt="<?php echo htmlspecialchars($pick['title']); ?>" loading="lazy">
              </div>
              <div>
                <h4 class="headline headline--card"><?php echo htmlspecialchars($pick['title']); ?></h4>
                <div class="meta">
                  <span><?php echo htmlspecialchars($pick['category_name']); ?></span>
                  <span class="meta__dot"></span>
                  <span><?php echo date('d M', strtotime($pick['published_at'])); ?></span>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
            
            <?php if(empty($editor_picks)): ?>
            <p style="font-size: 0.9rem; color: #666;">Belum ada pilihan editor.</p>
            <?php endif; ?>

          </div>

          <!-- Newsletter -->
          <div class="sidebar__widget newsletter">
            <h3 class="sidebar__title"><span class="icon">📬</span> Newsletter Harian</h3>
            <p class="newsletter__text">Dapatkan rangkuman berita terpenting langsung di inbox Anda setiap pagi. Gratis, tanpa spam.</p>
            <form class="newsletter__form" onsubmit="event.preventDefault(); alert('Terima kasih telah berlangganan!');">
              <input type="email" class="newsletter__input" placeholder="Masukkan email Anda" required>
              <button type="submit" class="newsletter__btn">Berlangganan Gratis →</button>
            </form>
          </div>

        </aside>

      </div>
    </div>
  </section>

  <!-- ========== VIDEO SECTION ========== -->
  <section class="video-section">
    <div class="container">
      <h2 class="headline headline--section">📹 Video Berita</h2>
      <div class="video-grid">

        <!-- Main Video -->
        <div class="video-card">
          <div class="video-card__img-wrapper">
            <img src="assets/hero-politik.png" alt="Video berita utama" class="video-card__img" loading="lazy">
            <div class="video-card__play">
              <div class="video-card__play-btn">▶</div>
            </div>
            <span class="video-card__duration">12:45</span>
          </div>
          <div class="video-card__info">
            <span class="badge badge--accent" style="margin-bottom:var(--space-sm)">EKSKLUSIF</span>
            <h3 class="headline headline--card">Wawancara Eksklusif: Presiden Bicara Soal Visi Indonesia 2045 dan Tantangan Global</h3>
            <div class="meta">
              <span>Video</span>
              <span class="meta__dot"></span>
              <span>125K views</span>
              <span class="meta__dot"></span>
              <span>Hari ini</span>
            </div>
          </div>
        </div>

        <!-- Video List -->
        <div class="video-list">

          <div class="video-list-item">
            <div class="video-list-item__thumb">
              <img src="assets/hero-olahraga.png" alt="Video olahraga" loading="lazy">
              <div class="video-list-item__play">
                <div class="video-list-item__play-icon">▶</div>
              </div>
            </div>
            <div>
              <h4 class="video-list-item__title">Highlight: Gol-Gol Terbaik Timnas Indonesia di Piala Asia 2026</h4>
              <div class="meta">
                <span>8:32</span>
                <span class="meta__dot"></span>
                <span>89K views</span>
              </div>
            </div>
          </div>

          <div class="video-list-item">
            <div class="video-list-item__thumb">
              <img src="assets/hero-teknologi.png" alt="Video teknologi" loading="lazy">
              <div class="video-list-item__play">
                <div class="video-list-item__play-icon">▶</div>
              </div>
            </div>
            <div>
              <h4 class="video-list-item__title">Tur Virtual: Begini Canggihnya Pusat AI Nasional di IKN Nusantara</h4>
              <div class="meta">
                <span>15:20</span>
                <span class="meta__dot"></span>
                <span>67K views</span>
              </div>
            </div>
          </div>

          <div class="video-list-item">
            <div class="video-list-item__thumb">
              <img src="assets/hero-ekonomi.png" alt="Video ekonomi" loading="lazy">
              <div class="video-list-item__play">
                <div class="video-list-item__play-icon">▶</div>
              </div>
            </div>
            <div>
              <h4 class="video-list-item__title">Analisis: Mengapa IHSG Terus Cetak Rekor dan Apa Artinya bagi Investor</h4>
              <div class="meta">
                <span>10:15</span>
                <span class="meta__dot"></span>
                <span>45K views</span>
              </div>
            </div>
          </div>

          <div class="video-list-item">
            <div class="video-list-item__thumb">
              <img src="assets/hero-hiburan.png" alt="Video hiburan" loading="lazy">
              <div class="video-list-item__play">
                <div class="video-list-item__play-icon">▶</div>
              </div>
            </div>
            <div>
              <h4 class="video-list-item__title">Behind the Scene: Perjalanan Film Indonesia ke Panggung Cannes</h4>
              <div class="meta">
                <span>18:40</span>
                <span class="meta__dot"></span>
                <span>38K views</span>
              </div>
            </div>
          </div>

        </div>

      </div>
    </div>
  </section>

  <!-- ========== FOOTER ========== -->
  <footer class="footer">
    <div class="container">
      <div class="footer__grid">

        <!-- Brand Column -->
        <div class="footer__brand">
          <div class="footer__logo">
            <div class="footer__logo-icon">PM</div>
            <span class="footer__logo-name">PERDANA MENTRI</span>
          </div>
          <p class="footer__desc">Portal berita terkini, terlengkap, dan terpercaya Indonesia. Menyajikan informasi akurat dan berimbang untuk masyarakat Indonesia.</p>
          <div class="footer__social">
            <a href="#" class="footer__social-link" aria-label="Facebook">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg>
            </a>
            <a href="#" class="footer__social-link" aria-label="Twitter">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
            </a>
            <a href="#" class="footer__social-link" aria-label="Instagram">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>
            </a>
            <a href="#" class="footer__social-link" aria-label="YouTube">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M23.498 6.186a3.016 3.016 0 00-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 00.502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 002.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 002.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
            </a>
            <a href="#" class="footer__social-link" aria-label="TikTok">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M19.59 6.69a4.83 4.83 0 01-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 01-2.88 2.5 2.89 2.89 0 01-2.89-2.89 2.89 2.89 0 012.89-2.89c.28 0 .54.04.79.1v-3.5a6.37 6.37 0 00-.79-.05A6.34 6.34 0 003.15 15.2a6.34 6.34 0 0010.86 4.48V13a8.28 8.28 0 005.58 2.15V11.7a4.83 4.83 0 01-3.77-1.63V6.69h3.77z"/></svg>
            </a>
          </div>
        </div>

        <!-- Kategori -->
        <div>
          <h4 class="footer__col-title">Kategori</h4>
          <ul class="footer__links">
            <?php foreach ($categories as $cat): ?>
            <li><a href="category.php?slug=<?php echo urlencode($cat['slug']); ?>" class="footer__link"><?php echo htmlspecialchars($cat['name']); ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>

        <!-- Layanan -->
        <div>
          <h4 class="footer__col-title">Layanan</h4>
          <ul class="footer__links">
            <li><a href="#" class="footer__link">Redaksi</a></li>
            <li><a href="#" class="footer__link">Pedoman Media Siber</a></li>
            <li><a href="#" class="footer__link">Iklan</a></li>
            <li><a href="#" class="footer__link">Newsletter</a></li>
            <li><a href="#" class="footer__link">RSS Feed</a></li>
            <li><a href="#" class="footer__link">Karir</a></li>
          </ul>
        </div>

        <!-- Tentang -->
        <div>
          <h4 class="footer__col-title">Tentang</h4>
          <ul class="footer__links">
            <li><a href="#" class="footer__link">Tentang Kami</a></li>
            <li><a href="#" class="footer__link">Kontak</a></li>
            <li><a href="#" class="footer__link">Kebijakan Privasi</a></li>
            <li><a href="#" class="footer__link">Syarat & Ketentuan</a></li>
            <li><a href="#" class="footer__link">Peta Situs</a></li>
          </ul>
        </div>

      </div>

      <!-- Footer Bottom -->
      <div class="footer__bottom">
        <span>© 2026 PerdanaMentri.com — Seluruh hak cipta dilindungi.</span>
        <div class="footer__bottom-links">
          <a href="#">Kebijakan Privasi</a>
          <a href="#">Syarat Layanan</a>
          <a href="#">Peta Situs</a>
        </div>
      </div>
    </div>
  </footer>

  <!-- ========== BACK TO TOP ========== -->
  <button class="back-to-top" id="backToTop" aria-label="Kembali ke atas">
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"/></svg>
  </button>

  <script src="script.js?v=<?php echo time(); ?>"></script>
</body>
</html>
