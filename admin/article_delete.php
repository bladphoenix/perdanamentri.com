<?php
// admin/article_delete.php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: articles.php");
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($id) {
    try {
        $stmt = $pdo->prepare("SELECT image_path FROM articles WHERE id = ?");
        $stmt->execute([$id]);
        $art = $stmt->fetch();
        if ($art && $art['image_path']) {
            $imgPath = __DIR__ . '/../' . $art['image_path'];
            if (file_exists($imgPath)) {
                unlink($imgPath);
            }
        }

        $stmt = $pdo->prepare("DELETE FROM articles WHERE id = ?");
        $stmt->execute([$id]);
    } catch (PDOException $e) {
        $_SESSION['error'] = "Gagal menghapus berita: " . $e->getMessage();
    }
}

header("Location: articles.php");
exit;
?>
