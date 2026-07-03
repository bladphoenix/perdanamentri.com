<?php
// admin/index.php
$page_title = 'Dashboard';
require_once __DIR__ . '/includes/header.php';

// Ambil statistik
$stats = [
    'articles' => $pdo->query("SELECT COUNT(*) FROM articles")->fetchColumn(),
    'categories' => $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn(),
    'views' => $pdo->query("SELECT SUM(views) FROM articles")->fetchColumn() ?? 0
];

// Berita terbaru
$recent_stmt = $pdo->query("SELECT a.id, a.title, a.published_at, a.views, a.image_path, c.name as category_name 
                             FROM articles a 
                             LEFT JOIN categories c ON a.category_id = c.id 
                             ORDER BY a.published_at DESC LIMIT 7");
$recent_articles = $recent_stmt->fetchAll();

// Tanggal Indonesia
$days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$months = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$today = $days[date('w')] . ', ' . date('d') . ' ' . $months[(int)date('m')] . ' ' . date('Y');
?>

<!-- Welcome Banner -->
<div class="welcome-banner animate-in">
    <h2>Selamat datang, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>! 👋</h2>
    <p><?php echo $today; ?> — Semoga harimu produktif!</p>
</div>

<!-- Stats Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-4 animate-in">
        <div class="stat-card stat-gradient-blue">
            <div class="stat-icon">
                <i class="fas fa-newspaper"></i>
            </div>
            <div class="stat-value" data-count="<?php echo $stats['articles']; ?>">0</div>
            <div class="stat-label">Total Berita</div>
        </div>
    </div>
    <div class="col-md-4 animate-in">
        <div class="stat-card stat-gradient-green">
            <div class="stat-icon">
                <i class="fas fa-folder-open"></i>
            </div>
            <div class="stat-value" data-count="<?php echo $stats['categories']; ?>">0</div>
            <div class="stat-label">Total Kategori</div>
        </div>
    </div>
    <div class="col-md-4 animate-in">
        <div class="stat-card stat-gradient-cyan">
            <div class="stat-icon">
                <i class="fas fa-eye"></i>
            </div>
            <div class="stat-value" data-count="<?php echo $stats['views']; ?>">0</div>
            <div class="stat-label">Total Views</div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row g-4 mb-4">
    <div class="col-12 animate-in">
        <div class="d-flex gap-3 flex-wrap">
            <a href="article_form.php" class="btn-admin-primary">
                <i class="fas fa-pen-to-square"></i> Tulis Berita Baru
            </a>
            <a href="categories.php" class="btn-admin-secondary">
                <i class="fas fa-folder-plus"></i> Kelola Kategori
            </a>
            <a href="../index.php" target="_blank" class="btn-admin-secondary">
                <i class="fas fa-external-link-alt"></i> Lihat Website
            </a>
        </div>
    </div>
</div>

<!-- Recent Articles -->
<div class="admin-card animate-in">
    <div class="card-header">
        <span><i class="fas fa-clock me-2" style="color: var(--primary);"></i> Berita Terbaru</span>
        <a href="articles.php" style="font-size: 13px; color: var(--primary); font-weight: 600;">
            Lihat Semua <i class="fas fa-arrow-right ms-1"></i>
        </a>
    </div>
    <div class="card-body" style="padding: 0;">
        <?php if (empty($recent_articles)): ?>
            <div class="empty-state">
                <i class="fas fa-newspaper"></i>
                <p>Belum ada berita yang dipublikasikan</p>
                <a href="article_form.php" class="btn-admin-primary">
                    <i class="fas fa-plus"></i> Tulis Berita Pertama
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th style="width: 72px;">Gambar</th>
                            <th>Judul</th>
                            <th>Kategori</th>
                            <th>Views</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_articles as $row): ?>
                        <tr>
                            <td>
                                <?php if ($row['image_path']): ?>
                                    <img src="../<?php echo htmlspecialchars($row['image_path']); ?>" alt="" class="img-thumb-admin">
                                <?php else: ?>
                                    <div style="width:72px;height:48px;background:var(--background);border-radius:6px;display:flex;align-items:center;justify-content:center;">
                                        <i class="fas fa-image" style="color:var(--text-muted);"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="article_form.php?id=<?php echo $row['id']; ?>" style="color: var(--text); font-weight: 500;">
                                    <?php echo htmlspecialchars(mb_strimwidth($row['title'], 0, 65, '...')); ?>
                                </a>
                            </td>
                            <td><span class="badge-category"><?php echo htmlspecialchars($row['category_name']); ?></span></td>
                            <td style="color: var(--text-secondary);">
                                <i class="fas fa-eye me-1" style="font-size: 11px;"></i>
                                <?php echo number_format($row['views']); ?>
                            </td>
                            <td style="color: var(--text-secondary); font-size: 13px; white-space: nowrap;">
                                <?php echo date('d M Y, H:i', strtotime($row['published_at'])); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
