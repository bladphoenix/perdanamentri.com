<?php
// admin/includes/header.php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/db.php';

// Determine active page for sidebar highlighting
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = $page_title ?? 'Dashboard';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> — Admin Perdana Mentri</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Summernote CSS for rich text editor -->
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
    <style>
        /* ===== DESIGN SYSTEM / CSS VARIABLES ===== */
        :root {
            --primary: #6366f1;
            --primary-hover: #4f46e5;
            --primary-light: rgba(99, 102, 241, 0.1);
            --accent: #8b5cf6;
            --success: #10b981;
            --success-light: rgba(16, 185, 129, 0.1);
            --warning: #f59e0b;
            --warning-light: rgba(245, 158, 11, 0.1);
            --danger: #ef4444;
            --danger-light: rgba(239, 68, 68, 0.1);
            --info: #06b6d4;
            --info-light: rgba(6, 182, 212, 0.1);

            --sidebar-bg: linear-gradient(180deg, #0f172a 0%, #1e1b4b 100%);
            --sidebar-width: 260px;
            --sidebar-collapsed-width: 0px;
            --topbar-height: 64px;

            --surface: #ffffff;
            --surface-hover: #f8fafc;
            --background: #f1f5f9;
            --border: #e2e8f0;
            --text: #1e293b;
            --text-secondary: #64748b;
            --text-muted: #94a3b8;

            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --shadow-sm: 0 1px 2px rgba(0,0,0,0.05);
            --shadow-md: 0 4px 6px -1px rgba(0,0,0,0.07), 0 2px 4px -2px rgba(0,0,0,0.05);
            --shadow-lg: 0 10px 15px -3px rgba(0,0,0,0.08), 0 4px 6px -4px rgba(0,0,0,0.05);
            --transition: 0.2s ease;
        }

        /* ===== GLOBAL RESET ===== */
        *, *::before, *::after { box-sizing: border-box; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--background);
            color: var(--text);
            margin: 0;
            overflow-x: hidden;
        }
        a { text-decoration: none; }
        ::selection { background: var(--primary); color: #fff; }

        /* ===== CUSTOM SCROLLBAR ===== */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: var(--text-muted); border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--text-secondary); }

        /* ===== SIDEBAR ===== */
        .admin-sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: var(--sidebar-bg);
            z-index: 1040;
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            overflow-x: hidden;
        }
        .admin-sidebar.collapsed {
            transform: translateX(-100%);
        }

        /* Sidebar Brand */
        .sidebar-brand {
            padding: 24px 20px;
            display: flex;
            align-items: center;
            gap: 14px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        .sidebar-brand-icon {
            width: 42px;
            height: 42px;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 700;
            font-size: 16px;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.4);
        }
        .sidebar-brand-text {
            color: #fff;
            font-weight: 600;
            font-size: 16px;
            line-height: 1.3;
        }
        .sidebar-brand-text small {
            display: block;
            color: rgba(255,255,255,0.5);
            font-weight: 400;
            font-size: 11px;
            margin-top: 2px;
        }

        /* Sidebar Nav */
        .sidebar-nav {
            padding: 16px 12px;
            flex: 1;
        }
        .sidebar-nav-label {
            color: rgba(255,255,255,0.35);
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            padding: 12px 12px 8px;
        }
        .sidebar-nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 14px;
            border-radius: var(--radius-sm);
            color: rgba(255,255,255,0.6);
            font-size: 14px;
            font-weight: 500;
            transition: all var(--transition);
            margin-bottom: 2px;
            position: relative;
        }
        .sidebar-nav-item i {
            width: 20px;
            text-align: center;
            font-size: 15px;
            transition: all var(--transition);
        }
        .sidebar-nav-item:hover {
            color: #fff;
            background: rgba(255,255,255,0.08);
        }
        .sidebar-nav-item:hover i {
            color: var(--primary);
            text-shadow: 0 0 12px rgba(99, 102, 241, 0.5);
        }
        .sidebar-nav-item.active {
            color: #fff;
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(139, 92, 246, 0.15));
        }
        .sidebar-nav-item.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 6px;
            bottom: 6px;
            width: 3px;
            background: var(--primary);
            border-radius: 0 3px 3px 0;
        }
        .sidebar-nav-item.active i {
            color: var(--primary);
        }

        /* Sidebar Footer */
        .sidebar-footer {
            padding: 16px;
            border-top: 1px solid rgba(255,255,255,0.08);
        }
        .sidebar-user {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 12px;
            border-radius: var(--radius-sm);
            transition: all var(--transition);
        }
        .sidebar-user:hover { background: rgba(255,255,255,0.05); }
        .sidebar-user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 600;
            font-size: 14px;
            flex-shrink: 0;
        }
        .sidebar-user-info {
            flex: 1;
            min-width: 0;
        }
        .sidebar-user-name {
            color: #fff;
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sidebar-user-role {
            color: rgba(255,255,255,0.4);
            font-size: 11px;
        }

        /* ===== MAIN LAYOUT ===== */
        .admin-main {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .admin-main.expanded {
            margin-left: 0;
        }

        /* ===== TOP BAR ===== */
        .admin-topbar {
            height: var(--topbar-height);
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 28px;
            position: sticky;
            top: 0;
            z-index: 1030;
            box-shadow: var(--shadow-sm);
        }
        .topbar-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .sidebar-toggle {
            width: 38px;
            height: 38px;
            border: none;
            background: var(--background);
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: var(--text-secondary);
            font-size: 18px;
            transition: all var(--transition);
        }
        .sidebar-toggle:hover {
            background: var(--primary-light);
            color: var(--primary);
        }
        .topbar-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--text);
        }
        .topbar-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .topbar-btn {
            width: 38px;
            height: 38px;
            border: none;
            background: transparent;
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: var(--text-secondary);
            font-size: 16px;
            transition: all var(--transition);
            position: relative;
        }
        .topbar-btn:hover { background: var(--background); color: var(--text); }
        .topbar-user-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 6px 14px 6px 6px;
            border: 1px solid var(--border);
            border-radius: 50px;
            background: transparent;
            cursor: pointer;
            transition: all var(--transition);
        }
        .topbar-user-btn:hover { background: var(--background); border-color: var(--primary); }
        .topbar-user-btn .avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 12px;
            font-weight: 600;
        }
        .topbar-user-btn .username {
            font-size: 13px;
            font-weight: 500;
            color: var(--text);
        }

        /* ===== CONTENT AREA ===== */
        .admin-content {
            padding: 28px;
        }

        /* ===== CARDS ===== */
        .admin-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-sm);
            transition: all var(--transition);
        }
        .admin-card:hover {
            box-shadow: var(--shadow-md);
        }
        .admin-card .card-header {
            background: transparent;
            border-bottom: 1px solid var(--border);
            padding: 18px 24px;
            font-weight: 600;
            font-size: 15px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .admin-card .card-body {
            padding: 24px;
        }

        /* ===== STAT CARDS ===== */
        .stat-card {
            border-radius: var(--radius-md);
            padding: 24px;
            color: #fff;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0,0,0,0.15);
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: -30%;
            right: -20%;
            width: 120px;
            height: 120px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
        }
        .stat-card::after {
            content: '';
            position: absolute;
            bottom: -40%;
            right: -10%;
            width: 80px;
            height: 80px;
            background: rgba(255,255,255,0.06);
            border-radius: 50%;
        }
        .stat-card .stat-icon {
            width: 48px;
            height: 48px;
            background: rgba(255,255,255,0.2);
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            margin-bottom: 16px;
        }
        .stat-card .stat-value {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 4px;
            position: relative;
            z-index: 1;
        }
        .stat-card .stat-label {
            font-size: 13px;
            opacity: 0.85;
            font-weight: 500;
            position: relative;
            z-index: 1;
        }
        .stat-gradient-blue { background: linear-gradient(135deg, #6366f1, #818cf8); }
        .stat-gradient-green { background: linear-gradient(135deg, #10b981, #34d399); }
        .stat-gradient-orange { background: linear-gradient(135deg, #f59e0b, #fbbf24); }
        .stat-gradient-cyan { background: linear-gradient(135deg, #06b6d4, #22d3ee); }
        .stat-gradient-red { background: linear-gradient(135deg, #ef4444, #f87171); }
        .stat-gradient-purple { background: linear-gradient(135deg, #8b5cf6, #a78bfa); }

        /* ===== TABLES ===== */
        .admin-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        .admin-table thead th {
            background: var(--background);
            color: var(--text-secondary);
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 12px 16px;
            border: none;
            white-space: nowrap;
        }
        .admin-table thead th:first-child { border-radius: var(--radius-sm) 0 0 var(--radius-sm); }
        .admin-table thead th:last-child { border-radius: 0 var(--radius-sm) var(--radius-sm) 0; }
        .admin-table tbody tr {
            transition: all var(--transition);
        }
        .admin-table tbody tr:hover {
            background: var(--surface-hover);
        }
        .admin-table tbody td {
            padding: 14px 16px;
            border-bottom: 1px solid var(--border);
            font-size: 14px;
            vertical-align: middle;
        }

        /* ===== BADGES ===== */
        .badge-modern {
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.3px;
        }
        .badge-primary { background: var(--primary-light); color: var(--primary); }
        .badge-success { background: var(--success-light); color: var(--success); }
        .badge-warning { background: var(--warning-light); color: #b45309; }
        .badge-danger { background: var(--danger-light); color: var(--danger); }
        .badge-info { background: var(--info-light); color: #0891b2; }
        .badge-category {
            background: var(--primary-light);
            color: var(--primary);
            padding: 5px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }

        /* ===== BUTTONS ===== */
        .btn-admin-primary {
            background: linear-gradient(135deg, var(--primary), var(--accent));
            border: none;
            color: #fff;
            padding: 10px 20px;
            border-radius: var(--radius-sm);
            font-weight: 600;
            font-size: 14px;
            transition: all var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }
        .btn-admin-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.4);
            color: #fff;
        }
        .btn-admin-secondary {
            background: var(--background);
            border: 1px solid var(--border);
            color: var(--text-secondary);
            padding: 10px 20px;
            border-radius: var(--radius-sm);
            font-weight: 500;
            font-size: 14px;
            transition: all var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }
        .btn-admin-secondary:hover {
            background: var(--surface);
            border-color: var(--primary);
            color: var(--primary);
        }

        /* Action buttons */
        .btn-action {
            width: 34px;
            height: 34px;
            border: none;
            border-radius: var(--radius-sm);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all var(--transition);
            font-size: 13px;
        }
        .btn-action-edit {
            background: var(--warning-light);
            color: #b45309;
        }
        .btn-action-edit:hover {
            background: var(--warning);
            color: #fff;
            transform: translateY(-1px);
        }
        .btn-action-delete {
            background: var(--danger-light);
            color: var(--danger);
        }
        .btn-action-delete:hover {
            background: var(--danger);
            color: #fff;
            transform: translateY(-1px);
        }
        .btn-action-view {
            background: var(--info-light);
            color: #0891b2;
        }
        .btn-action-view:hover {
            background: var(--info);
            color: #fff;
            transform: translateY(-1px);
        }

        /* ===== FORMS ===== */
        .form-control, .form-select {
            border: 1.5px solid var(--border);
            border-radius: var(--radius-sm);
            padding: 10px 14px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            transition: all var(--transition);
            color: var(--text);
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-light);
        }
        .form-label {
            font-weight: 600;
            font-size: 13px;
            color: var(--text);
            margin-bottom: 6px;
        }
        .form-check-input:checked {
            background-color: var(--primary);
            border-color: var(--primary);
        }

        /* ===== ALERTS ===== */
        .alert-admin-danger {
            background: var(--danger-light);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: var(--danger);
            border-radius: var(--radius-sm);
            padding: 14px 18px;
            font-size: 14px;
            font-weight: 500;
        }
        .alert-admin-success {
            background: var(--success-light);
            border: 1px solid rgba(16, 185, 129, 0.2);
            color: #065f46;
            border-radius: var(--radius-sm);
            padding: 14px 18px;
            font-size: 14px;
            font-weight: 500;
        }

        /* ===== WELCOME BANNER ===== */
        .welcome-banner {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 50%, #a78bfa 100%);
            border-radius: var(--radius-lg);
            padding: 32px;
            color: #fff;
            position: relative;
            overflow: hidden;
            margin-bottom: 28px;
        }
        .welcome-banner::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: rgba(255,255,255,0.06);
            border-radius: 50%;
        }
        .welcome-banner::after {
            content: '';
            position: absolute;
            bottom: -60%;
            right: 15%;
            width: 200px;
            height: 200px;
            background: rgba(255,255,255,0.04);
            border-radius: 50%;
        }
        .welcome-banner h2 {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 6px;
            position: relative;
            z-index: 1;
        }
        .welcome-banner p {
            font-size: 14px;
            opacity: 0.85;
            margin: 0;
            position: relative;
            z-index: 1;
        }

        /* ===== IMAGE THUMBNAIL ===== */
        .img-thumb-admin {
            width: 72px;
            height: 48px;
            object-fit: cover;
            border-radius: 6px;
            border: 2px solid var(--border);
        }

        /* ===== EMPTY STATE ===== */
        .empty-state {
            text-align: center;
            padding: 48px 24px;
            color: var(--text-muted);
        }
        .empty-state i {
            font-size: 48px;
            margin-bottom: 16px;
            color: var(--border);
        }
        .empty-state p {
            font-size: 15px;
            margin-bottom: 20px;
        }

        /* ===== PAGE HEADER ===== */
        .page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
        }
        .page-header h2 {
            font-size: 22px;
            font-weight: 700;
            color: var(--text);
            margin: 0;
        }

        /* ===== TOAST NOTIFICATION ===== */
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
        }

        /* ===== SIDEBAR OVERLAY (Mobile) ===== */
        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1035;
            backdrop-filter: blur(2px);
        }
        .sidebar-overlay.show { display: block; }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 991.98px) {
            .admin-sidebar {
                transform: translateX(-100%);
            }
            .admin-sidebar.show {
                transform: translateX(0);
            }
            .admin-main {
                margin-left: 0;
            }
            .admin-content {
                padding: 20px 16px;
            }
            .admin-topbar {
                padding: 0 16px;
            }
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }
        }

        /* ===== ANIMATIONS ===== */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-in {
            animation: fadeInUp 0.4s ease forwards;
        }
        .animate-in:nth-child(1) { animation-delay: 0s; }
        .animate-in:nth-child(2) { animation-delay: 0.06s; }
        .animate-in:nth-child(3) { animation-delay: 0.12s; }
        .animate-in:nth-child(4) { animation-delay: 0.18s; }

        /* ===== SUMMERNOTE OVERRIDES ===== */
        .note-editor.note-frame {
            border: 1.5px solid var(--border) !important;
            border-radius: var(--radius-sm) !important;
            overflow: hidden;
        }
        .note-editor.note-frame .note-toolbar {
            background: var(--background) !important;
            border-bottom: 1px solid var(--border) !important;
        }
        .note-editor .note-editing-area .note-editable {
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            color: var(--text);
        }
        /* Fix: Summernote modal z-index konflik dengan Bootstrap topbar */
        .note-modal-backdrop { z-index: 9990 !important; }
        .note-modal {
            z-index: 9995 !important;
            pointer-events: auto !important;
        }
        .note-modal .note-modal-content {
            position: relative !important;
            z-index: 9996 !important;
            pointer-events: auto !important;
            border-radius: var(--radius-md) !important;
            border: none !important;
            box-shadow: 0 20px 60px rgba(0,0,0,0.25) !important;
        }
        .note-modal .note-modal-content .note-modal-header {
            padding: 16px 20px !important;
            border-bottom: 1px solid var(--border) !important;
            pointer-events: auto !important;
        }
        .note-modal .note-modal-content .note-modal-body {
            padding: 20px !important;
            pointer-events: auto !important;
        }
        .note-modal .note-modal-content .note-modal-footer {
            height: 60px !important;
            padding: 14px 20px !important;
            border-top: 1px solid var(--border) !important;
            pointer-events: auto !important;
        }
        .note-color-dropdown { z-index: 9994 !important; }
        .note-popover { z-index: 9993 !important; }
    </style>
</head>
<body>

    <!-- Sidebar Overlay for mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Sidebar -->
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-brand">
            <div class="sidebar-brand-icon">PM</div>
            <div class="sidebar-brand-text">
                Perdana Mentri
                <small>Admin Panel</small>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="sidebar-nav-label">Menu Utama</div>
            <a href="index.php" class="sidebar-nav-item <?php echo $current_page === 'index.php' ? 'active' : ''; ?>">
                <i class="fas fa-th-large"></i> Dashboard
            </a>
            <a href="articles.php" class="sidebar-nav-item <?php echo in_array($current_page, ['articles.php', 'article_form.php']) ? 'active' : ''; ?>">
                <i class="fas fa-newspaper"></i> Berita
            </a>
            <a href="categories.php" class="sidebar-nav-item <?php echo in_array($current_page, ['categories.php', 'category_form.php']) ? 'active' : ''; ?>">
                <i class="fas fa-folder-open"></i> Kategori
            </a>

            <div class="sidebar-nav-label" style="margin-top: 24px;">Lainnya</div>
            <a href="../index.php" target="_blank" class="sidebar-nav-item">
                <i class="fas fa-external-link-alt"></i> Lihat Website
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-user">
                <div class="sidebar-user-avatar">
                    <?php echo strtoupper(substr($_SESSION['admin_username'], 0, 1)); ?>
                </div>
                <div class="sidebar-user-info">
                    <div class="sidebar-user-name"><?php echo htmlspecialchars($_SESSION['admin_username']); ?></div>
                    <div class="sidebar-user-role">Administrator</div>
                </div>
                <a href="logout.php" style="color: rgba(255,255,255,0.4); font-size: 16px; margin-left: auto;" title="Logout">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </div>
    </aside>

    <!-- Main Content Wrapper -->
    <div class="admin-main" id="adminMain">

        <!-- Top Bar -->
        <div class="admin-topbar">
            <div class="topbar-left">
                <button class="sidebar-toggle" id="sidebarToggle" title="Toggle Sidebar">
                    <i class="fas fa-bars"></i>
                </button>
                <span class="topbar-title"><?php echo htmlspecialchars($page_title); ?></span>
            </div>
            <div class="topbar-right">
                <a href="../index.php" target="_blank" class="topbar-btn" title="Lihat Website">
                    <i class="fas fa-external-link-alt"></i>
                </a>
                <div class="dropdown">
                    <button class="topbar-user-btn dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" style="border:1px solid var(--border);">
                        <span class="avatar"><?php echo strtoupper(substr($_SESSION['admin_username'], 0, 1)); ?></span>
                        <span class="username"><?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" style="border-radius: var(--radius-sm); border: 1px solid var(--border); box-shadow: var(--shadow-lg);">
                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2 text-danger"></i> Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Page Content -->
        <div class="admin-content">
