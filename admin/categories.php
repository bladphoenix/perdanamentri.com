<?php
// admin/categories.php
$page_title = 'Manajemen Kategori';
require_once __DIR__ . '/includes/header.php';

// Ambil semua kategori dengan jumlah artikel
$stmt = $pdo->query("SELECT c.*, COUNT(a.id) as article_count 
                      FROM categories c 
                      LEFT JOIN articles a ON c.id = a.category_id 
                      GROUP BY c.id 
                      ORDER BY c.name ASC");
$categories = $stmt->fetchAll();
?>

<?php if (!empty($_SESSION['error'])): ?>
<div class="alert-admin-danger mb-4 animate-in">
    <i class="fas fa-exclamation-triangle me-2"></i>
    <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
</div>
<?php endif; ?>

<!-- Page Header -->
<div class="page-header animate-in">
    <h2><i class="fas fa-folder-open me-2" style="color: var(--primary);"></i> Manajemen Kategori</h2>
    <a href="category_form.php" class="btn-admin-primary">
        <i class="fas fa-plus"></i> Tambah Kategori
    </a>
</div>

<!-- Categories Table -->
<div class="admin-card animate-in">
    <div class="card-header">
        <span>
            <i class="fas fa-list me-2" style="color: var(--primary);"></i>
            Daftar Kategori
            <span style="color: var(--text-muted); font-weight: 400; font-size: 13px; margin-left: 8px;">
                (<?php echo count($categories); ?> kategori)
            </span>
        </span>
    </div>
    <div class="card-body" style="padding: 0;">
        <?php if (empty($categories)): ?>
            <div class="empty-state">
                <i class="fas fa-folder-open"></i>
                <p>Belum ada kategori</p>
                <a href="category_form.php" class="btn-admin-primary">
                    <i class="fas fa-plus"></i> Tambah Kategori Pertama
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th style="width: 50px;">ID</th>
                            <th>Nama Kategori</th>
                            <th>Slug</th>
                            <th style="text-align: center;">Jumlah Berita</th>
                            <th style="width: 100px; text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td style="color: var(--text-muted); font-size: 13px;">#<?php echo $cat['id']; ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div style="width: 36px; height: 36px; background: var(--primary-light); border-radius: 8px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <i class="fas fa-folder" style="color: var(--primary); font-size: 14px;"></i>
                                    </div>
                                    <span style="font-weight: 600; color: var(--text);"><?php echo htmlspecialchars($cat['name']); ?></span>
                                </div>
                            </td>
                            <td>
                                <code style="background: var(--background); padding: 4px 10px; border-radius: 4px; font-size: 12px; color: var(--text-secondary);">
                                    /<?php echo htmlspecialchars($cat['slug']); ?>
                                </code>
                            </td>
                            <td style="text-align: center;">
                                <span class="badge-modern badge-primary">
                                    <?php echo $cat['article_count']; ?> artikel
                                </span>
                            </td>
                            <td>
                                <div class="d-flex gap-2 justify-content-center">
                                    <a href="category_form.php?id=<?php echo $cat['id']; ?>" class="btn-action btn-action-edit" title="Edit">
                                        <i class="fas fa-pen"></i>
                                    </a>
                                    <form method="POST" action="category_delete.php" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus kategori ini? Semua berita di kategori ini juga akan terhapus.');">
                                        <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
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
