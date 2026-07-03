<?php
// admin/category_delete.php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: categories.php");
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($id) {
    try {
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$id]);
    } catch (PDOException $e) {
        $_SESSION['error'] = "Gagal menghapus kategori: " . $e->getMessage();
    }
}

header("Location: categories.php");
exit;
?>
