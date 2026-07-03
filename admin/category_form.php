<?php
// admin/category_form.php
ob_start(); // Enable output buffering for proper header() redirect

$page_title = 'Tambah Kategori';
require_once __DIR__ . '/includes/header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$name = '';
$slug = '';
$error = '';

if ($id) {
    $page_title = 'Edit Kategori';
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    $cat = $stmt->fetch();
    if ($cat) {
        $name = $cat['name'];
        $slug = $cat['slug'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $slug = trim($_POST['slug']);
    
    // Auto generate slug if empty
    if (empty($slug)) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
    }

    if (empty($name) || empty($slug)) {
        $error = "Nama dan slug harus diisi.";
    } else {
        try {
            if ($id) {
                $stmt = $pdo->prepare("UPDATE categories SET name = ?, slug = ? WHERE id = ?");
                $stmt->execute([$name, $slug, $id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
                $stmt->execute([$name, $slug]);
            }
            header('Location: categories.php');
            exit;
        } catch (PDOException $e) {
            $error = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}
?>

<!-- Page Header -->
<div class="page-header animate-in">
    <h2>
        <i class="fas fa-<?php echo $id ? 'pen-to-square' : 'folder-plus'; ?> me-2" style="color: var(--primary);"></i>
        <?php echo $id ? 'Edit' : 'Tambah'; ?> Kategori
    </h2>
    <a href="categories.php" class="btn-admin-secondary">
        <i class="fas fa-arrow-left"></i> Kembali
    </a>
</div>

<div class="row">
    <div class="col-lg-6 animate-in">
        <div class="admin-card">
            <div class="card-header">
                <span><i class="fas fa-info-circle me-2" style="color: var(--primary);"></i> Detail Kategori</span>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert-admin-danger mb-4">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-4">
                        <label for="name" class="form-label">Nama Kategori</label>
                        <input type="text" class="form-control" id="name" name="name" 
                               value="<?php echo htmlspecialchars($name); ?>" 
                               placeholder="Contoh: Teknologi, Politik, Olahraga..." required
                               style="font-size: 15px; padding: 12px 14px;">
                    </div>
                    <div class="mb-4">
                        <label for="slug" class="form-label">Slug (URL)</label>
                        <input type="text" class="form-control" id="slug" name="slug" 
                               value="<?php echo htmlspecialchars($slug); ?>" 
                               placeholder="Kosongkan untuk generate otomatis dari nama"
                               style="font-family: monospace; font-size: 13px; color: var(--text-secondary);">
                        <small style="color: var(--text-muted); font-size: 12px; margin-top: 6px; display: block;">
                            URL ramah mesin pencari. Contoh: <code style="background: var(--background); padding: 2px 6px; border-radius: 3px;">teknologi</code>
                        </small>
                    </div>
                    <div class="d-flex gap-3">
                        <button type="submit" class="btn-admin-primary">
                            <i class="fas fa-save"></i> Simpan Kategori
                        </button>
                        <a href="categories.php" class="btn-admin-secondary">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Tips Sidebar -->
    <div class="col-lg-6 animate-in">
        <div class="admin-card" style="background: linear-gradient(135deg, rgba(99,102,241,0.03), rgba(139,92,246,0.03)); border: 1px dashed var(--border);">
            <div class="card-body" style="padding: 28px;">
                <h6 style="font-weight: 600; color: var(--primary); margin-bottom: 16px;">
                    <i class="fas fa-lightbulb me-2"></i> Tips Kategori
                </h6>
                <ul style="margin: 0; padding-left: 18px; color: var(--text-secondary); font-size: 13px; line-height: 2;">
                    <li>Gunakan nama kategori yang singkat dan jelas</li>
                    <li>Slug akan otomatis digenerate dari nama jika dikosongkan</li>
                    <li>Menghapus kategori akan menghapus semua berita di dalamnya</li>
                    <li>Kategori baru akan langsung muncul di halaman website</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php ob_end_flush(); ?>
