<?php
// admin/article_form.php
ob_start(); // Enable output buffering for proper header() redirect

function compressImage($sourcePath, $destPath, $mimeType, $maxWidth = 1200, $quality = 80) {
    switch ($mimeType) {
        case 'image/jpeg': $src = @imagecreatefromjpeg($sourcePath); break;
        case 'image/png':  $src = @imagecreatefrompng($sourcePath);  break;
        case 'image/webp': $src = @imagecreatefromwebp($sourcePath); break;
        default: return copy($sourcePath, $destPath);
    }
    if (!$src) return copy($sourcePath, $destPath);

    $origW = imagesx($src);
    $origH = imagesy($src);
    $newW  = $origW > $maxWidth ? $maxWidth : $origW;
    $newH  = (int) round($origH * ($newW / $origW));

    $dst = imagecreatetruecolor($newW, $newH);
    if ($mimeType === 'image/png') {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefilledrectangle($dst, 0, 0, $newW, $newH,
            imagecolorallocatealpha($dst, 255, 255, 255, 127));
    }
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
    imagedestroy($src);

    switch ($mimeType) {
        case 'image/jpeg': $ok = imagejpeg($dst, $destPath, $quality); break;
        case 'image/png':  $ok = imagepng($dst, $destPath, 8);         break;
        case 'image/webp': $ok = imagewebp($dst, $destPath, $quality); break;
        default: $ok = false;
    }
    imagedestroy($dst);
    return $ok;
}

$page_title = 'Tulis Berita';
require_once __DIR__ . '/includes/header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$title = '';
$slug = '';
$content = '';
$image_path = '';
$category_id = '';
$is_breaking = 0;
$is_hero = 0;
$is_trending = 0;
$is_editor_pick = 0;
$is_video = 0;
$published_at = date('Y-m-d\TH:i');

$error = '';
$old_image_path = '';

if ($id) {
    $page_title = 'Edit Berita';
    $stmt = $pdo->prepare("SELECT * FROM articles WHERE id = ?");
    $stmt->execute([$id]);
    $art = $stmt->fetch();
    if ($art) {
        $title = $art['title'];
        $slug = $art['slug'];
        $content = $art['content'];
        $image_path = $art['image_path'];
        $old_image_path = $art['image_path']; // Store original for preservation
        $category_id = $art['category_id'];
        $is_breaking = $art['is_breaking'];
        $is_hero = $art['is_hero'];
        $is_trending = $art['is_trending'];
        $is_editor_pick = $art['is_editor_pick'];
        $is_video = $art['is_video'];
        $published_at = date('Y-m-d\TH:i', strtotime($art['published_at']));
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $slug = trim($_POST['slug']);
    if (empty($slug)) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
    }
    
    $content = $_POST['content'];
    $category_id = $_POST['category_id'];
    $is_breaking = isset($_POST['is_breaking']) ? 1 : 0;
    $is_hero = isset($_POST['is_hero']) ? 1 : 0;
    $is_trending = isset($_POST['is_trending']) ? 1 : 0;
    $is_editor_pick = isset($_POST['is_editor_pick']) ? 1 : 0;
    $is_video = isset($_POST['is_video']) ? 1 : 0;
    $published_at = $_POST['published_at'];

    // Preserve old image if no new upload
    $image_path = $old_image_path;

    // Handle File Upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $detectedMime = mime_content_type($_FILES['image']['tmp_name']);

        if (!in_array($detectedMime, $allowedMimes)) {
            $error = "Format file tidak didukung. Gunakan JPG, PNG, WebP, atau GIF.";
        } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
            $error = "Ukuran gambar maksimal 5MB.";
        } else {
            $uploadDir = '../assets/uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $ext = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'][$detectedMime];
            $fileName = time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $targetPath = $uploadDir . $fileName;

            $tmpPath = $_FILES['image']['tmp_name'];
            $uploaded = ($detectedMime === 'image/gif')
                ? move_uploaded_file($tmpPath, $targetPath)
                : compressImage($tmpPath, $targetPath, $detectedMime);

            if ($uploaded) {
                $image_path = 'assets/uploads/' . $fileName;
            } else {
                $error = "Gagal mengupload gambar.";
            }
        }
    }

    if (empty($title) || empty($content) || empty($category_id)) {
        $error = "Judul, kategori, dan konten harus diisi.";
    } elseif (empty($error)) {
        try {
            if ($id) {
                $stmt = $pdo->prepare("UPDATE articles SET title=?, slug=?, content=?, image_path=?, category_id=?, is_breaking=?, is_hero=?, is_trending=?, is_editor_pick=?, is_video=?, published_at=? WHERE id=?");
                $stmt->execute([$title, $slug, $content, $image_path, $category_id, $is_breaking, $is_hero, $is_trending, $is_editor_pick, $is_video, $published_at, $id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO articles (title, slug, content, image_path, category_id, is_breaking, is_hero, is_trending, is_editor_pick, is_video, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$title, $slug, $content, $image_path, $category_id, $is_breaking, $is_hero, $is_trending, $is_editor_pick, $is_video, $published_at]);
            }
            header('Location: articles.php');
            exit;
        } catch (PDOException $e) {
            $error = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}

// Ambil kategori untuk dropdown
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
?>

<!-- Page Header -->
<div class="page-header animate-in">
    <h2>
        <i class="fas fa-<?php echo $id ? 'pen-to-square' : 'file-circle-plus'; ?> me-2" style="color: var(--primary);"></i>
        <?php echo $id ? 'Edit' : 'Tulis'; ?> Berita
    </h2>
    <a href="articles.php" class="btn-admin-secondary">
        <i class="fas fa-arrow-left"></i> Kembali
    </a>
</div>

<?php if ($error): ?>
    <div class="alert-admin-danger mb-4 animate-in">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<form method="POST" action="" enctype="multipart/form-data">
    <div class="row g-4">
        <!-- Left Column: Main Content -->
        <div class="col-lg-8 animate-in">
            <!-- Title & Slug -->
            <div class="admin-card mb-4">
                <div class="card-header">
                    <span><i class="fas fa-heading me-2" style="color: var(--primary);"></i> Informasi Utama</span>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="title" class="form-label">Judul Berita</label>
                        <input type="text" class="form-control" id="title" name="title" 
                               value="<?php echo htmlspecialchars($title); ?>" 
                               placeholder="Masukkan judul berita yang menarik..." required
                               style="font-size: 16px; padding: 12px 14px; font-weight: 500;">
                    </div>
                    <div class="mb-0">
                        <label for="slug" class="form-label">Slug URL</label>
                        <input type="text" class="form-control" id="slug" name="slug" 
                               value="<?php echo htmlspecialchars($slug); ?>" 
                               placeholder="Kosongkan untuk generate otomatis"
                               style="font-family: monospace; font-size: 13px; color: var(--text-secondary);">
                    </div>
                </div>
            </div>

            <!-- Content Editor -->
            <div class="admin-card">
                <div class="card-header">
                    <span><i class="fas fa-align-left me-2" style="color: var(--primary);"></i> Konten Berita</span>
                </div>
                <div class="card-body">
                    <textarea class="form-control summernote" id="content" name="content" required><?php echo $content; ?></textarea>
                </div>
            </div>
        </div>

        <!-- Right Column: Settings -->
        <div class="col-lg-4 animate-in">
            <!-- Publish Button -->
            <div class="admin-card mb-4">
                <div class="card-body" style="padding: 20px;">
                    <button type="submit" class="btn-admin-primary w-100 justify-content-center" style="padding: 14px; font-size: 15px;">
                        <i class="fas fa-paper-plane"></i> 
                        <?php echo $id ? 'Perbarui Berita' : 'Publikasikan'; ?>
                    </button>
                </div>
            </div>

            <!-- Category & Date -->
            <div class="admin-card mb-4">
                <div class="card-header">
                    <span><i class="fas fa-cog me-2" style="color: var(--primary);"></i> Pengaturan</span>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="category_id" class="form-label">Kategori</label>
                        <select class="form-select" id="category_id" name="category_id" required>
                            <option value="">Pilih Kategori...</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $category_id == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label for="published_at" class="form-label">Tanggal Publikasi</label>
                        <input type="datetime-local" class="form-control" id="published_at" name="published_at" 
                               value="<?php echo $published_at; ?>">
                    </div>
                </div>
            </div>

            <!-- Image Upload -->
            <div class="admin-card mb-4">
                <div class="card-header">
                    <span><i class="fas fa-image me-2" style="color: var(--primary);"></i> Gambar Utama</span>
                </div>
                <div class="card-body">
                    <?php if ($image_path): ?>
                        <div class="mb-3" style="position: relative;">
                            <img src="../<?php echo htmlspecialchars($image_path); ?>" alt="Current Image" 
                                 style="width: 100%; max-height: 180px; object-fit: cover; border-radius: var(--radius-sm); border: 2px solid var(--border);">
                            <span style="position: absolute; top: 8px; left: 8px; background: var(--success); color: #fff; padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: 600;">
                                <i class="fas fa-check me-1"></i> Gambar saat ini
                            </span>
                        </div>
                    <?php endif; ?>
                    <input type="file" class="form-control" id="image" name="image" accept="image/*">
                    <small style="color: var(--text-muted); font-size: 12px; margin-top: 6px; display: block;">
                        <?php echo $image_path ? 'Upload gambar baru untuk mengganti' : 'Upload gambar (JPG, PNG, WebP)'; ?>
                    </small>
                </div>
            </div>

            <!-- Display Settings -->
            <div class="admin-card mb-4">
                <div class="card-header">
                    <span><i class="fas fa-sliders me-2" style="color: var(--primary);"></i> Pengaturan Tampilan</span>
                </div>
                <div class="card-body">
                    <div class="form-check mb-3" style="padding: 10px 10px 10px 36px; background: var(--background); border-radius: var(--radius-sm);">
                        <input class="form-check-input" type="checkbox" id="is_hero" name="is_hero" value="1" <?php echo $is_hero ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="is_hero" style="font-weight: 500; font-size: 13px;">
                            <i class="fas fa-star me-1" style="color: var(--warning);"></i> Jadikan Hero Banner
                        </label>
                    </div>
                    <div class="form-check mb-3" style="padding: 10px 10px 10px 36px; background: var(--background); border-radius: var(--radius-sm);">
                        <input class="form-check-input" type="checkbox" id="is_breaking" name="is_breaking" value="1" <?php echo $is_breaking ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="is_breaking" style="font-weight: 500; font-size: 13px;">
                            <i class="fas fa-bolt me-1" style="color: var(--danger);"></i> Breaking News Ticker
                        </label>
                    </div>
                    <div class="form-check mb-3" style="padding: 10px 10px 10px 36px; background: var(--background); border-radius: var(--radius-sm);">
                        <input class="form-check-input" type="checkbox" id="is_trending" name="is_trending" value="1" <?php echo $is_trending ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="is_trending" style="font-weight: 500; font-size: 13px;">
                            <i class="fas fa-fire me-1" style="color: #f97316;"></i> Sidebar Trending
                        </label>
                    </div>
                    <div class="form-check mb-3" style="padding: 10px 10px 10px 36px; background: var(--background); border-radius: var(--radius-sm);">
                        <input class="form-check-input" type="checkbox" id="is_editor_pick" name="is_editor_pick" value="1" <?php echo $is_editor_pick ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="is_editor_pick" style="font-weight: 500; font-size: 13px;">
                            <i class="fas fa-award me-1" style="color: var(--success);"></i> Pilihan Editor
                        </label>
                    </div>
                    <div class="form-check" style="padding: 10px 10px 10px 36px; background: var(--background); border-radius: var(--radius-sm);">
                        <input class="form-check-input" type="checkbox" id="is_video" name="is_video" value="1" <?php echo $is_video ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="is_video" style="font-weight: 500; font-size: 13px;">
                            <i class="fas fa-video me-1" style="color: var(--info);"></i> Artikel Video
                        </label>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php ob_end_flush(); ?>
