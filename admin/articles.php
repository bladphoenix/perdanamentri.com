<?php
// admin/articles.php
$page_title = 'Manajemen Berita';
require_once __DIR__ . '/includes/header.php';

// Search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? (int)$_GET['category'] : 0;

$query = "SELECT a.id, a.title, a.slug, a.image_path, a.category_id, a.is_breaking, a.is_hero, a.is_trending, a.is_editor_pick, a.views, a.published_at, c.name as category_name
          FROM articles a
          LEFT JOIN categories c ON a.category_id = c.id";
$conditions = [];
$params = [];

if ($search) {
    $conditions[] = "a.title LIKE ?";
    $params[] = "%{$search}%";
}
if ($category_filter) {
    $conditions[] = "a.category_id = ?";
    $params[] = $category_filter;
}

if ($conditions) {
    $query .= " WHERE " . implode(" AND ", $conditions);
}
$query .= " ORDER BY a.published_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$articles = $stmt->fetchAll();

// Get categories for filter
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
?>

<?php if (!empty($_SESSION['error'])): ?>
<div class="alert-admin-danger mb-4 animate-in">
    <i class="fas fa-exclamation-triangle me-2"></i>
    <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
</div>
<?php endif; ?>

<!-- Page Header -->
<div class="page-header animate-in">
    <h2><i class="fas fa-newspaper me-2" style="color: var(--primary);"></i> Manajemen Berita</h2>
    <a href="article_form.php" class="btn-admin-primary">
        <i class="fas fa-plus"></i> Tulis Berita Baru
    </a>
</div>

<!-- Search & Filter Bar -->
<div class="admin-card mb-4 animate-in">
    <div class="card-body" style="padding: 16px 20px;">
        <form method="GET" action="" class="d-flex gap-3 align-items-end flex-wrap">
            <div style="flex: 1; min-width: 200px;">
                <label class="form-label" style="font-size: 12px;">Cari Berita</label>
                <div style="position: relative;">
                    <i class="fas fa-search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 13px;"></i>
                    <input type="text" name="search" class="form-control" placeholder="Ketik judul berita..." 
                           value="<?php echo htmlspecialchars($search); ?>" style="padding-left: 36px;">
                </div>
            </div>
            <div style="min-width: 180px;">
                <label class="form-label" style="font-size: 12px;">Kategori</label>
                <select name="category" class="form-select">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $category_filter == $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn-admin-primary" style="padding: 10px 16px;">
                    <i class="fas fa-filter"></i> Filter
                </button>
                <?php if ($search || $category_filter): ?>
                    <a href="articles.php" class="btn-admin-secondary" style="padding: 10px 16px;">
                        <i class="fas fa-times"></i> Reset
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Articles Table -->
<div class="admin-card animate-in">
    <div class="card-header">
        <span>
            <i class="fas fa-list me-2" style="color: var(--primary);"></i>
            Daftar Berita
            <span style="color: var(--text-muted); font-weight: 400; font-size: 13px; margin-left: 8px;">
                (<?php echo count($articles); ?> artikel)
            </span>
        </span>
    </div>
    <div class="card-body" style="padding: 0;">
        <?php if (empty($articles)): ?>
            <div class="empty-state">
                <i class="fas fa-search"></i>
                <p>Tidak ada berita yang ditemukan</p>
                <a href="article_form.php" class="btn-admin-primary">
                    <i class="fas fa-plus"></i> Tulis Berita Baru
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th style="width: 50px;">ID</th>
                            <th style="width: 80px;">Gambar</th>
                            <th>Judul</th>
                            <th>Kategori</th>
                            <th>Status</th>
                            <th>Views</th>
                            <th>Tanggal</th>
                            <th style="width: 100px; text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($articles as $art): ?>
                        <tr>
                            <td style="color: var(--text-muted); font-size: 13px;">#<?php echo $art['id']; ?></td>
                            <td>
                                <?php if ($art['image_path']): ?>
                                    <img src="../<?php echo htmlspecialchars($art['image_path']); ?>" alt="" class="img-thumb-admin">
                                <?php else: ?>
                                    <div style="width:72px;height:48px;background:var(--background);border-radius:6px;display:flex;align-items:center;justify-content:center;">
                                        <i class="fas fa-image" style="color:var(--text-muted);font-size:16px;"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span style="font-weight: 500; color: var(--text);">
                                    <?php echo htmlspecialchars(mb_strimwidth($art['title'], 0, 55, '...')); ?>
                                </span>
                            </td>
                            <td><span class="badge-category"><?php echo htmlspecialchars($art['category_name']); ?></span></td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php if ($art['is_breaking']): ?>
                                        <span class="badge-modern badge-danger">Breaking</span>
                                    <?php endif; ?>
                                    <?php if ($art['is_hero']): ?>
                                        <span class="badge-modern badge-warning">Hero</span>
                                    <?php endif; ?>
                                    <?php if ($art['is_trending']): ?>
                                        <span class="badge-modern badge-info">Trending</span>
                                    <?php endif; ?>
                                    <?php if ($art['is_editor_pick']): ?>
                                        <span class="badge-modern badge-success">Editor</span>
                                    <?php endif; ?>
                                    <?php if (!$art['is_breaking'] && !$art['is_hero'] && !$art['is_trending'] && !$art['is_editor_pick']): ?>
                                        <span style="color: var(--text-muted); font-size: 12px;">—</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td style="color: var(--text-secondary); font-size: 13px;">
                                <?php echo number_format($art['views']); ?>
                            </td>
                            <td style="color: var(--text-secondary); font-size: 13px; white-space: nowrap;">
                                <?php echo date('d/m/Y H:i', strtotime($art['published_at'])); ?>
                            </td>
                            <td>
                                <div class="d-flex gap-2 justify-content-center">
                                    <a href="article_form.php?id=<?php echo $art['id']; ?>" class="btn-action btn-action-edit" title="Edit">
                                        <i class="fas fa-pen"></i>
                                    </a>
                                    <form method="POST" action="article_delete.php" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus berita ini?');">
                                        <input type="hidden" name="id" value="<?php echo $art['id']; ?>">
                                        <button type="submit" class="btn-action btn-action-delete" title="Hapus">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                </div>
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
