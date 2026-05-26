<?php

/**
 * ============================================
 * GESTION DU MENU - VIVACITÉ GRILL
 * ============================================
 * Accessible par : Admin, Manager
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

// Vérifier l'authentification et le rôle
initAdminPage(['admin', 'manager']);

// Récupérer l'utilisateur connecté
$currentUser = getCurrentUser();

// ============================================
// INITIALISATION DES VARIABLES PAR DÉFAUT
// ============================================
$categories = [];
$plats = [];
$platsPopulaires = [];
$statsMenu = [];
$totalCategories = 0;
$totalPlats = 0;
$totalPages = 0;

$currentSection = $_GET['section'] ?? 'menu';
$search = $_GET['search'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;

// ============================================
// CHARGEMENT DES DONNÉES DEPUIS LA BDD
// ============================================
require_once __DIR__ . '/../models/select/select-menu.php';

// ============================================
// TRAITEMENT DES ACTIONS POST (CREATE/UPDATE/DELETE)
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../models/traitement/menu-post.php';
    // Redirection pour éviter la re-soumission
    $redirectParams = ['section' => $currentSection];
    if (!empty($search)) $redirectParams['search'] = $search;
    if ($page > 1) $redirectParams['page'] = $page;
    if (!empty($_GET['categorie'])) $redirectParams['categorie'] = $_GET['categorie'];

    $queryString = http_build_query($redirectParams);
    header('Location: carte-menu.php' . ($queryString ? '?' . $queryString : ''));
    exit;
}

// ============================================
// DÉFINITION DU MENU
// ============================================
$accessibleMenus = getRolePermissions($_SESSION['user_role'] ?? 'guest');

// Récupération des toasts
$toasts = getToasts();
$hasToasts = !empty($toasts) || isset($_GET['success']);

function resolveAssetUrl($path)
{
    if (empty($path)) {
        return '';
    }

    if (strpos($path, '://') !== false || substr($path, 0, 1) === '/' || substr($path, 0, 2) === '\\') {
        return $path;
    }

    return '../' . ltrim($path, '/');
}

// Ajouter un toast de succès si l'action a réussi
if (isset($_GET['success'])) {
    $successMessages = [
        '1' => ['success', 'Opération réussie !'],
        'created' => ['success', 'Plat créé avec succès.'],
        'updated' => ['success', 'Plat mis à jour avec succès.'],
        'deleted' => ['warning', 'Plat supprimé.']
    ];
    $msg = $successMessages[$_GET['success']] ?? ['success', 'Opération effectuée.'];
    toastSuccess($msg[1]);
    $toasts = getToasts();
    $hasToasts = true;
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vivacité Grill - Carte & Menu</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Styles des toasts -->
    <?php include __DIR__ . '/../config/toast.css.php'; ?>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --sidebar-bg: #0a0a0a;
            --sidebar-hover: #1a1a1a;
            --gold: #d4af37;
            --gold-light: #e5c158;
            --gold-dark: #b8941f;
            --main-bg: #f5f5f5;
            --card-bg: #ffffff;
            --text-primary: #111;
            --text-secondary: #666;
            --text-muted: #999;
            --border: #e5e5e5;
            --success: #22c55e;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }

        body.dark {
            --sidebar-bg: #1a1a1a;
            --sidebar-hover: #2a2a2a;
            --main-bg: #121212;
            --card-bg: #1e1e1e;
            --text-primary: #ffffff;
            --text-secondary: #cccccc;
            --text-muted: #888888;
            --border: #333333;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--main-bg);
            color: var(--text-primary);
            height: 100vh;
            overflow: hidden;
            display: flex;
        }

        /* ===== SIDEBAR ===== */
        .sidebar {
            width: 260px;
            background: var(--sidebar-bg);
            height: 100vh;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            border-right: 1px solid rgba(212, 175, 55, 0.1);
            position: fixed;
            left: 0;
            top: 0;
            transform: translateX(0);
            transition: transform 0.3s ease;
            z-index: 1000;
        }

        .sidebar.open {
            transform: translateX(0);
        }

        .sidebar-close {
            display: none;
            position: absolute;
            top: 18px;
            right: 18px;
            width: 36px;
            height: 36px;
            border: none;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.08);
            color: #ffffff;
            cursor: pointer;
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo img {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            object-fit: cover;
        }

        .logo-text {
            color: var(--gold);
            font-size: 1.1rem;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .sidebar-nav {
            flex: 1;
            overflow-y: auto;
            padding: 8px 12px;
        }

        .nav-section {
            margin-bottom: 8px;
        }

        .nav-section-title {
            padding: 8px 16px;
            color: rgba(255, 255, 255, 0.4);
            font-size: 0.75rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 16px;
            margin: 2px 8px;
            border-radius: 6px;
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
        }

        .nav-item:hover {
            background: var(--sidebar-hover);
            color: white;
        }

        .nav-item.active {
            background: rgba(212, 175, 55, 0.15);
            color: var(--gold);
        }

        .nav-item i {
            width: 18px;
            font-size: 0.95rem;
            text-align: center;
        }

        .sidebar-footer {
            padding: 16px;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
        }

        .user-card {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .user-card:hover {
            background: var(--sidebar-hover);
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--gold);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--sidebar-bg);
            font-weight: 700;
            font-size: 0.9rem;
        }

        .user-info {
            flex: 1;
        }

        .user-name {
            color: white;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .user-role {
            color: rgba(255, 255, 255, 0.5);
            font-size: 0.75rem;
        }

        /* ===== MAIN ===== */
        .main {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            margin-left: 260px;
        }

        .main-header {
            height: 60px;
            background: var(--card-bg);
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 24px;
            flex-shrink: 0;
        }

        .header-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-primary);
        }

        .header-actions {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .menu-toggle {
            display: none;
            width: 36px;
            height: 36px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--card-bg);
            color: var(--text-secondary);
            cursor: pointer;
            align-items: center;
            justify-content: center;
        }

        .header-btn,
        .theme-toggle {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--card-bg);
            color: var(--text-secondary);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }

        .header-btn:hover,
        .theme-toggle:hover {
            background: var(--main-bg);
            color: var(--gold);
            border-color: var(--gold);
        }

        .logout-btn {
            padding: 8px 14px;
            border-radius: 8px;
            border: 1px solid var(--danger);
            background: transparent;
            color: var(--danger);
            font-size: 0.85rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            transition: all 0.2s;
        }

        .logout-btn:hover {
            background: var(--danger);
            color: white;
        }

        .main-body {
            flex: 1;
            overflow-y: auto;
            padding: 24px;
        }

        /* ===== BREADCRUMB ===== */
        .breadcrumb-container {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 16px 20px;
            margin-bottom: 20px;
            border: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }

        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .breadcrumb-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--text-muted);
            font-size: 0.85rem;
            text-decoration: none;
            transition: color 0.2s;
        }

        .breadcrumb-item:hover {
            color: var(--gold);
        }

        .breadcrumb-item.active {
            color: var(--text-primary);
            font-weight: 600;
        }

        .breadcrumb-item i {
            font-size: 0.7rem;
            color: var(--text-muted);
        }

        .breadcrumb-actions {
            display: flex;
            gap: 8px;
        }

        .btn {
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            border: 1px solid transparent;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
        }

        .btn-primary {
            background: var(--gold);
            color: var(--sidebar-bg);
            border-color: var(--gold);
        }

        .btn-primary:hover {
            background: var(--gold-light);
            transform: translateY(-1px);
        }

        .btn-secondary {
            background: var(--card-bg);
            color: var(--text-secondary);
            border-color: var(--border);
        }

        .btn-secondary:hover {
            background: var(--main-bg);
            border-color: var(--gold);
            color: var(--gold);
        }

        .btn-danger {
            background: var(--danger);
            color: white;
            border-color: var(--danger);
        }

        .btn-danger:hover {
            opacity: 0.9;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 0.8rem;
        }

        /* ===== STATS BAR ===== */
        .stats-bar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 12px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 16px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .stat-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
        }

        .stat-icon.gold {
            background: rgba(212, 175, 55, 0.1);
            color: var(--gold);
        }

        .stat-icon.green {
            background: rgba(34, 197, 94, 0.1);
            color: var(--success);
        }

        .stat-icon.blue {
            background: rgba(59, 130, 246, 0.1);
            color: var(--info);
        }

        .stat-info h4 {
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-bottom: 2px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-info p {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--text-primary);
        }

        /* ===== SUB MENU ===== */
        .submenu-container {
            display: flex;
            gap: 4px;
            margin-bottom: 20px;
            flex-wrap: wrap;
            align-items: center;
        }

        .submenu-item {
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 0.9rem;
            color: var(--text-secondary);
            cursor: pointer;
            transition: all 0.2s;
            border: none;
            background: transparent;
            font-family: inherit;
            font-weight: 500;
            text-decoration: none;
        }

        .submenu-item:hover {
            background: rgba(212, 175, 55, 0.1);
            color: var(--gold-dark);
        }

        .submenu-item.active {
            background: var(--gold);
            color: var(--sidebar-bg);
            font-weight: 600;
        }

        .filter-select {
            padding: 8px 12px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 0.85rem;
            background: var(--card-bg);
            color: var(--text-primary);
            font-family: inherit;
            cursor: pointer;
            margin-left: auto;
        }

        .filter-select:focus {
            outline: none;
            border-color: var(--gold);
        }

        /* ===== GRILLE DES PLATS ===== */
        .plats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }

        .plat-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.2s;
            position: relative;
        }

        .plat-card:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
        }

        .plat-image {
            width: 100%;
            height: 180px;
            background: var(--main-bg);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .plat-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .plat-image-placeholder {
            font-size: 3rem;
            color: var(--border);
        }

        .plat-badge {
            position: absolute;
            top: 12px;
            right: 12px;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge-populaire {
            background: var(--gold);
            color: var(--sidebar-bg);
        }

        .plat-body {
            padding: 16px;
        }

        .plat-categorie {
            font-size: 0.75rem;
            color: var(--gold);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .plat-nom {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 8px;
        }

        .plat-description {
            font-size: 0.85rem;
            color: var(--text-secondary);
            margin-bottom: 12px;
            line-height: 1.5;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .plat-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 12px;
            border-top: 1px solid var(--border);
        }

        .plat-prix {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--gold);
        }

        .plat-actions {
            display: flex;
            gap: 6px;
        }

        .action-btn {
            width: 32px;
            height: 32px;
            border-radius: 6px;
            border: 1px solid var(--border);
            background: var(--card-bg);
            color: var(--text-secondary);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
            font-size: 0.85rem;
        }

        .action-btn:hover {
            border-color: var(--gold);
            color: var(--gold);
            background: rgba(212, 175, 55, 0.05);
        }

        .action-btn.danger:hover {
            border-color: var(--danger);
            color: var(--danger);
            background: rgba(239, 68, 68, 0.05);
        }

        .action-btn.star {
            color: var(--warning);
            border-color: var(--warning);
        }

        .action-btn.star.active {
            background: var(--warning);
            color: white;
        }

        /* ===== SECTION CATÉGORIES ===== */
        .table-card {
            background: var(--card-bg);
            border-radius: 12px;
            border: 1px solid var(--border);
            overflow: hidden;
        }

        .table-toolbar {
            padding: 16px 20px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .table-title {
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-primary);
        }

        .table-title span {
            color: var(--text-muted);
            font-weight: 400;
            font-size: 0.9rem;
        }

        .toolbar-right {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .search-box {
            position: relative;
        }

        .search-box input {
            padding: 8px 12px 8px 36px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 0.9rem;
            width: 240px;
            transition: all 0.2s;
            font-family: inherit;
            background: var(--card-bg);
            color: var(--text-primary);
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
        }

        .search-box i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 0.85rem;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }

        .data-table thead th {
            padding: 14px 20px;
            text-align: left;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid var(--border);
            background: var(--main-bg);
            white-space: nowrap;
        }

        .data-table tbody td {
            padding: 14px 20px;
            font-size: 0.9rem;
            border-bottom: 1px solid var(--border);
            color: var(--text-primary);
        }

        .data-table tbody tr:hover {
            background: rgba(212, 175, 55, 0.02);
        }

        .data-table tbody tr:last-child td {
            border-bottom: none;
        }

        /* ===== MODALES ===== */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(4px);
        }

        .modal-overlay.active {
            display: flex;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal {
            background: var(--card-bg);
            border-radius: 12px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: var(--shadow-lg);
            animation: slideIn 0.3s ease;
        }

        .modal-header {
            padding: 20px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            background: var(--card-bg);
            z-index: 10;
            border-radius: 12px 12px 0 0;
        }

        .modal-title {
            font-size: 1.1rem;
            font-weight: 600;
        }

        .modal-close {
            width: 32px;
            height: 32px;
            border-radius: 6px;
            border: 1px solid var(--border);
            background: var(--card-bg);
            color: var(--text-secondary);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }

        .modal-close:hover {
            border-color: var(--danger);
            color: var(--danger);
        }

        .modal-body {
            padding: 20px;
        }

        .modal-footer {
            padding: 16px 20px;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            position: sticky;
            bottom: 0;
            background: var(--card-bg);
            border-radius: 0 0 12px 12px;
        }

        /* ===== FORMULAIRES ===== */
        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-size: 0.85rem;
            font-weight: 500;
            color: var(--text-secondary);
        }

        .form-control {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 0.9rem;
            background: var(--card-bg);
            color: var(--text-primary);
            font-family: inherit;
            transition: all 0.2s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
        }

        select.form-control {
            cursor: pointer;
        }

        textarea.form-control {
            resize: vertical;
            min-height: 80px;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--gold);
        }

        .image-preview {
            width: 100%;
            height: 150px;
            border: 2px dashed var(--border);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: 8px;
            cursor: pointer;
            transition: all 0.2s;
            overflow: hidden;
        }

        .image-preview:hover {
            border-color: var(--gold);
        }

        .image-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .image-preview .placeholder {
            text-align: center;
            color: var(--text-muted);
        }

        .image-preview .placeholder i {
            font-size: 2rem;
            margin-bottom: 4px;
            display: block;
        }

        /* ===== PAGINATION ===== */
        .pagination-container {
            padding: 16px 20px;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        .pagination-info {
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        .pagination {
            display: flex;
            gap: 4px;
            align-items: center;
        }

        .pagination-btn {
            min-width: 32px;
            height: 32px;
            padding: 0 8px;
            border-radius: 6px;
            border: 1px solid var(--border);
            background: var(--card-bg);
            font-size: 0.85rem;
            color: var(--text-secondary);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
            text-decoration: none;
        }

        .pagination-btn:hover:not(.active) {
            border-color: var(--gold);
            color: var(--gold);
        }

        .pagination-btn.active {
            background: var(--gold);
            color: var(--sidebar-bg);
            border-color: var(--gold);
            font-weight: 600;
        }

        .pagination-ellipsis {
            padding: 0 4px;
            color: var(--text-muted);
        }

        /* Empty state */
        .empty-state {
            padding: 40px;
            text-align: center;
            color: var(--text-muted);
        }

        .empty-state i {
            font-size: 2rem;
            margin-bottom: 12px;
            color: var(--border);
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .main {
                margin-left: 0;
            }

            .menu-toggle {
                display: inline-flex;
            }

            .sidebar-close {
                display: flex;
            }

            .main-body {
                padding: 16px;
            }

            .plats-grid {
                grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            }

            .toolbar-right {
                width: 100%;
            }

            .search-box {
                width: 100%;
            }

            .search-box input {
                width: 100%;
            }

            .filter-select {
                margin-left: 0;
                width: 100%;
            }
        }

        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(0, 0, 0, 0.2);
            border-radius: 3px;
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.1);
        }
    </style>
</head>

<body>

    <!-- Stocker les toasts PHP pour JavaScript -->
    <?php if ($hasToasts): ?>
        <script id="toastData" type="application/json">
            <?php echo json_encode($toasts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
        </script>
    <?php endif; ?>

    <!-- SIDEBAR -->
    <?php include __DIR__ . '/aside.php'; ?>

    <!-- MAIN CONTENT -->
    <main class="main">
        <header class="main-header">
            <div class="header-title">Carte & Menu</div>
            <div class="header-actions">
                <button class="menu-toggle" id="menuToggle" title="Menu"><i class="fas fa-bars"></i></button>
                <button class="theme-toggle" id="themeToggle" title="Thème"><i class="fas fa-moon"></i></button>
                <a href="../models/logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>
        </header>

        <div class="main-body">
            <!-- BREADCRUMB -->
            <div class="breadcrumb-container">
                <nav class="breadcrumb">
                    <a class="breadcrumb-item" href="dashboard.php">Vivacité Grill</a>
                    <i class="fas fa-chevron-right"></i>
                    <a class="breadcrumb-item" href="carte-menu.php">Menu</a>
                    <i class="fas fa-chevron-right"></i>
                    <span class="breadcrumb-item active">
                        <?php echo $currentSection === 'categories' ? 'Catégories' : 'Carte des plats'; ?>
                    </span>
                </nav>
                <div class="breadcrumb-actions">
                    <button class="btn btn-secondary" onclick="window.print()">
                        <i class="fas fa-print"></i> Imprimer le menu
                    </button>
                    <button class="btn btn-primary" id="btnAdd" onclick="openAddModal()">
                        <i class="fas fa-plus"></i>
                        <?php echo $currentSection === 'categories' ? 'Nouvelle catégorie' : 'Nouveau plat'; ?>
                    </button>
                </div>
            </div>

            <!-- STATS BAR -->
            <div class="stats-bar">
                <div class="stat-card">
                    <div class="stat-icon gold"><i class="fas fa-utensils"></i></div>
                    <div class="stat-info">
                        <h4>Plats</h4>
                        <p><?php echo isset($statsMenu['total_plats']) ? $statsMenu['total_plats'] : 0; ?></p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-star"></i></div>
                    <div class="stat-info">
                        <h4>Populaires</h4>
                        <p><?php echo isset($statsMenu['plats_populaires']) ? $statsMenu['plats_populaires'] : 0; ?></p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fas fa-layer-group"></i></div>
                    <div class="stat-info">
                        <h4>Catégories</h4>
                        <p><?php echo isset($statsMenu['total_categories']) ? $statsMenu['total_categories'] : 0; ?></p>
                    </div>
                </div>
            </div>

            <!-- SUB MENU -->
            <div class="submenu-container">
                <a class="submenu-item <?php echo $currentSection === 'menu' ? 'active' : ''; ?>" href="?section=menu">
                    <i class="fas fa-utensils"></i> Carte des plats
                </a>
                <a class="submenu-item <?php echo $currentSection === 'categories' ? 'active' : ''; ?>" href="?section=categories">
                    <i class="fas fa-layer-group"></i> Catégories
                </a>

                <?php if ($currentSection === 'menu'): ?>
                    <select class="filter-select" onchange="window.location.href='?section=menu&categorie=' + this.value">
                        <option value="">Toutes les catégories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo isset($_GET['categorie']) && $_GET['categorie'] == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo h($cat['nom']); ?> (<?php echo $cat['nb_plats']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>

            <?php if ($currentSection === 'menu'): ?>
                <!-- ============================================ -->
                <!-- SECTION CARTE DES PLATS -->
                <!-- ============================================ -->

                <!-- Plats populaires -->
                <?php if (!empty($platsPopulaires) && empty($_GET['categorie']) && empty($search)): ?>
                    <div style="margin-bottom: 24px;">
                        <h3 style="margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-star" style="color: var(--warning);"></i>
                            Plats populaires
                        </h3>
                        <div class="plats-grid">
                            <?php foreach ($platsPopulaires as $plat): ?>
                                <div class="plat-card" style="border-color: var(--gold);">
                                    <div class="plat-image">
                                        <?php if ($plat['image_url']): ?>
                                            <img src="<?php echo h(resolveAssetUrl($plat['image_url'])); ?>" alt="<?php echo h($plat['nom']); ?>">
                                        <?php else: ?>
                                            <div class="plat-image-placeholder"><i class="fas fa-utensils"></i></div>
                                        <?php endif; ?>
                                        <div class="plat-badge badge-populaire">
                                            <i class="fas fa-star"></i> Populaire
                                        </div>
                                    </div>
                                    <div class="plat-body">
                                        <div class="plat-categorie"><?php echo h($plat['categorie_nom']); ?></div>
                                        <div class="plat-nom"><?php echo h($plat['nom']); ?></div>
                                        <div class="plat-description"><?php echo h($plat['description'] ?: 'Aucune description'); ?></div>
                                        <div class="plat-footer">
                                            <div class="plat-prix"><?php echo formatMoney($plat['prix'], 'Fc'); ?></div>
                                            <div class="plat-actions">
                                                <form method="POST" style="display:inline;">
                                                    <input type="hidden" name="action" value="toggle_populaire">
                                                    <input type="hidden" name="id" value="<?php echo $plat['id']; ?>">
                                                    <button type="submit" class="action-btn star active" title="Retirer des populaires">
                                                        <i class="fas fa-star"></i>
                                                    </button>
                                                </form>
                                                <button class="action-btn" onclick="openEditModal(<?php echo $plat['id']; ?>)" title="Modifier">
                                                    <i class="fas fa-pen"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Barre de recherche -->
                <div class="table-card" style="margin-top: 16px;">
                    <div class="table-toolbar">
                        <div class="table-title">
                            Tous les plats <span>(<?php echo $totalPlats; ?>)</span>
                        </div>
                        <div class="toolbar-right">
                            <form method="GET" class="search-box">
                                <input type="hidden" name="section" value="menu">
                                <?php if (!empty($_GET['categorie'])): ?>
                                    <input type="hidden" name="categorie" value="<?php echo h($_GET['categorie']); ?>">
                                <?php endif; ?>
                                <i class="fas fa-search"></i>
                                <input type="text" name="search" placeholder="Rechercher un plat..." value="<?php echo h($search); ?>">
                            </form>
                        </div>
                    </div>

                    <!-- Grille des plats -->
                    <div style="padding: 20px;">
                        <?php if (empty($plats)): ?>
                            <div class="empty-state">
                                <i class="fas fa-utensils"></i>
                                <p><?php echo !empty($search) ? 'Aucun plat trouvé pour cette recherche' : 'Aucun plat dans le menu'; ?></p>
                            </div>
                        <?php else: ?>
                            <div class="plats-grid">
                                <?php foreach ($plats as $plat): ?>
                                    <div class="plat-card">
                                        <div class="plat-image">
                                            <?php if ($plat['image_url']): ?>
                                                <img src="<?php echo h(resolveAssetUrl($plat['image_url'])); ?>" alt="<?php echo h($plat['nom']); ?>">
                                            <?php else: ?>
                                                <div class="plat-image-placeholder"><i class="fas fa-utensils"></i></div>
                                            <?php endif; ?>
                                            <?php if ($plat['populaire']): ?>
                                                <div class="plat-badge badge-populaire">
                                                    <i class="fas fa-star"></i> Populaire
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="plat-body">
                                            <div class="plat-categorie"><?php echo h($plat['categorie_nom']); ?></div>
                                            <div class="plat-nom"><?php echo h($plat['nom']); ?></div>
                                            <div class="plat-description"><?php echo h($plat['description'] ?: 'Aucune description'); ?></div>
                                            <div class="plat-footer">
                                                <div class="plat-prix"><?php echo formatMoney($plat['prix'], 'Fc'); ?></div>
                                                <div class="plat-actions">
                                                    <form method="POST" style="display:inline;">
                                                        <input type="hidden" name="action" value="toggle_populaire">
                                                        <input type="hidden" name="id" value="<?php echo $plat['id']; ?>">
                                                        <button type="submit" class="action-btn star <?php echo $plat['populaire'] ? 'active' : ''; ?>" title="<?php echo $plat['populaire'] ? 'Retirer des populaires' : 'Ajouter aux populaires'; ?>">
                                                            <i class="fas fa-star"></i>
                                                        </button>
                                                    </form>
                                                    <button class="action-btn" onclick="openEditModal(<?php echo $plat['id']; ?>)" title="Modifier">
                                                        <i class="fas fa-pen"></i>
                                                    </button>
                                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Supprimer ce plat ?');">
                                                        <input type="hidden" name="action" value="delete_plat">
                                                        <input type="hidden" name="id" value="<?php echo $plat['id']; ?>">
                                                        <button type="submit" class="action-btn danger" title="Supprimer">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <div class="pagination-container">
                            <div class="pagination-info">
                                Affichage de <strong><?php echo ($page - 1) * $perPage + 1; ?></strong> à
                                <strong><?php echo min($page * $perPage, $totalPlats); ?></strong> sur
                                <strong><?php echo $totalPlats; ?></strong>
                            </div>
                            <div class="pagination">
                                <?php
                                $queryParams = $_GET;
                                unset($queryParams['page']);
                                $baseUrl = '?' . http_build_query($queryParams) . '&page=';
                                ?>
                                <?php if ($page > 1): ?>
                                    <a href="<?php echo $baseUrl . ($page - 1); ?>" class="pagination-btn"><i class="fas fa-chevron-left"></i></a>
                                <?php endif; ?>
                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                    <?php if ($i === 1 || $i === $totalPages || ($i >= $page - 1 && $i <= $page + 1)): ?>
                                        <a href="<?php echo $baseUrl . $i; ?>" class="pagination-btn <?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                                    <?php elseif ($i === $page - 2 || $i === $page + 2): ?>
                                        <span class="pagination-ellipsis">...</span>
                                    <?php endif; ?>
                                <?php endfor; ?>
                                <?php if ($page < $totalPages): ?>
                                    <a href="<?php echo $baseUrl . ($page + 1); ?>" class="pagination-btn"><i class="fas fa-chevron-right"></i></a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

            <?php else: ?>
                <!-- ============================================ -->
                <!-- SECTION CATÉGORIES -->
                <!-- ============================================ -->
                <div class="table-card">
                    <div class="table-toolbar">
                        <div class="table-title">
                            Catégories de plats <span>(<?php echo $totalCategories; ?>)</span>
                        </div>
                        <div class="toolbar-right">
                            <form method="GET" class="search-box">
                                <input type="hidden" name="section" value="categories">
                                <i class="fas fa-search"></i>
                                <input type="text" name="search" placeholder="Rechercher..." value="<?php echo h($search); ?>">
                            </form>
                        </div>
                    </div>
                    <div class="table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Catégorie</th>
                                    <th>Description</th>
                                    <th>Nombre de plats</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($categories)): ?>
                                    <tr>
                                        <td colspan="4">
                                            <div class="empty-state"><i class="fas fa-layer-group"></i>
                                                <p>Aucune catégorie trouvée</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($categories as $cat): ?>
                                        <tr>
                                            <td><strong><?php echo h($cat['nom']); ?></strong></td>
                                            <td><?php echo h($cat['description'] ?: '—'); ?></td>
                                            <td><span class="status-badge status-actif"><?php echo $cat['nb_plats']; ?> plats</span></td>
                                            <td>
                                                <div class="cell-actions">
                                                    <button class="action-btn" onclick="openCategoryModal(<?php echo $cat['id']; ?>)" title="Modifier">
                                                        <i class="fas fa-pen"></i>
                                                    </button>
                                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Supprimer cette catégorie ?');">
                                                        <input type="hidden" name="action" value="delete_categorie">
                                                        <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
                                                        <button type="submit" class="action-btn danger" title="Supprimer">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- MODAL PLAT -->
    <div class="modal-overlay" id="platModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title" id="platModalTitle">Ajouter un plat</h3>
                <button class="modal-close" onclick="closePlatModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <form id="platForm" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" id="platAction" value="create_plat">
                    <input type="hidden" name="id" id="platId" value="">

                    <div class="form-group">
                        <label>Catégorie</label>
                        <select class="form-control" name="categorie_id" id="platCategorie" required>
                            <option value="">Sélectionner une catégorie</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo h($cat['nom']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Nom du plat *</label>
                        <input type="text" class="form-control" name="nom" id="platNom" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea class="form-control" name="description" id="platDescription" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Prix *</label>
                        <input type="number" class="form-control" name="prix" id="platPrix" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                        <label>Image</label>
                        <input type="file" class="form-control" name="image" id="platImage" accept="image/*" onchange="previewImage(event)">
                        <input type="hidden" name="current_image" id="platCurrentImage" value="">
                        <div class="image-preview" id="imagePreview" onclick="document.getElementById('platImage').click()">
                            <div class="placeholder">
                                <i class="fas fa-image"></i>
                                <span>Cliquer pour ajouter une image</span>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="checkbox-group">
                            <input type="checkbox" name="populaire" id="platPopulaire" value="1">
                            <span>Plat populaire</span>
                        </label>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closePlatModal()">Annuler</button>
                <button class="btn btn-primary" onclick="submitPlatForm()">
                    <i class="fas fa-save"></i> Enregistrer
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL CATÉGORIE -->
    <div class="modal-overlay" id="categorieModal">
        <div class="modal" style="max-width: 450px;">
            <div class="modal-header">
                <h3 class="modal-title" id="categorieModalTitle">Ajouter une catégorie</h3>
                <button class="modal-close" onclick="closeCategorieModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <form id="categorieForm" method="POST">
                    <input type="hidden" name="action" id="categorieAction" value="create_categorie">
                    <input type="hidden" name="id" id="categorieId" value="">

                    <div class="form-group">
                        <label>Nom de la catégorie *</label>
                        <input type="text" class="form-control" name="nom" id="categorieNom" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea class="form-control" name="description" id="categorieDescription" rows="3"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeCategorieModal()">Annuler</button>
                <button class="btn btn-primary" onclick="submitCategorieForm()">
                    <i class="fas fa-save"></i> Enregistrer
                </button>
            </div>
        </div>
    </div>

    <!-- Script des toasts -->
    <script src="../assets/js/toast.js"></script>

    <script>
        // ============================================
        // THÈME SOMBRE/CLAIR
        // ============================================
        const themeToggle = document.getElementById('themeToggle');
        const savedTheme = localStorage.getItem('vivaciteTheme');

        function applyTheme(theme) {
            document.body.classList.toggle('dark', theme === 'dark');
            const icon = themeToggle.querySelector('i');
            if (theme === 'dark') {
                icon.className = 'fas fa-sun';
                themeToggle.title = 'Mode clair';
            } else {
                icon.className = 'fas fa-moon';
                themeToggle.title = 'Mode sombre';
            }
            localStorage.setItem('vivaciteTheme', theme);
        }

        applyTheme(savedTheme === 'dark' ? 'dark' : 'light');
        themeToggle.addEventListener('click', () => {
            applyTheme(document.body.classList.contains('dark') ? 'light' : 'dark');
        });

        // ============================================
        // MENU MOBILE
        // ============================================
        const sidebar = document.querySelector('.sidebar');
        const menuToggle = document.getElementById('menuToggle');
        const sidebarClose = document.getElementById('sidebarClose');

        menuToggle?.addEventListener('click', () => sidebar.classList.toggle('open'));
        sidebarClose?.addEventListener('click', () => sidebar.classList.remove('open'));

        // ============================================
        // MODALE PLAT
        // ============================================
        function openAddModal() {
            const section = '<?php echo $currentSection; ?>';
            if (section === 'categories') {
                openCategoryModal();
            } else {
                openEditModal();
            }
        }

        function resolveAssetUrl(path) {
            if (!path) return '';
            if (/^(?:[a-z]+:)?\/\//i.test(path) || path.charAt(0) === '/') {
                return path;
            }
            return '../' + path.replace(/^\/+/, '');
        }

        function openEditModal(id = null) {
            const modal = document.getElementById('platModal');
            const title = document.getElementById('platModalTitle');
            const form = document.getElementById('platForm');

            if (id) {
                title.textContent = 'Modifier le plat';
                document.getElementById('platAction').value = 'update_plat';
                document.getElementById('platId').value = id;

                // Charger les données du plat via fetch
                fetch(`../models/select/select-menu.php?get_plat=${id}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            document.getElementById('platNom').value = data.plat.nom || '';
                            document.getElementById('platDescription').value = data.plat.description || '';
                            document.getElementById('platPrix').value = data.plat.prix || '';
                            document.getElementById('platCategorie').value = data.plat.categorie_id || '';
                            document.getElementById('platPopulaire').checked = data.plat.populaire == 1;
                            document.getElementById('platCurrentImage').value = data.plat.image_url || '';

                            // Prévisualisation de l'image
                            if (data.plat.image_url) {
                                document.getElementById('imagePreview').innerHTML = `<img src="${resolveAssetUrl(data.plat.image_url)}" alt="Aperçu">`;
                            } else {
                                resetImagePreview();
                            }
                        }
                    })
                    .catch(() => alert('Erreur lors du chargement du plat'));
            } else {
                title.textContent = 'Ajouter un plat';
                document.getElementById('platAction').value = 'create_plat';
                document.getElementById('platId').value = '';
                form.reset();
                resetImagePreview();
            }

            modal.classList.add('active');
        }

        function closePlatModal() {
            document.getElementById('platModal').classList.remove('active');
        }

        function submitPlatForm() {
            const form = document.getElementById('platForm');
            if (form.checkValidity()) {
                form.submit();
            } else {
                form.reportValidity();
            }
        }

        function previewImage(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    document.getElementById('imagePreview').innerHTML = `<img src="${e.target.result}" alt="Aperçu">`;
                };
                reader.readAsDataURL(file);
            }
        }

        function resetImagePreview() {
            document.getElementById('imagePreview').innerHTML = `
                <div class="placeholder">
                    <i class="fas fa-image"></i>
                    <span>Cliquer pour ajouter une image</span>
                </div>`;
        }

        // ============================================
        // MODALE CATÉGORIE
        // ============================================
        function openCategoryModal(id = null) {
            const modal = document.getElementById('categorieModal');
            const title = document.getElementById('categorieModalTitle');
            const form = document.getElementById('categorieForm');

            if (id) {
                title.textContent = 'Modifier la catégorie';
                document.getElementById('categorieAction').value = 'update_categorie';
                document.getElementById('categorieId').value = id;

                // Charger les données
                fetch(`../models/select/select-menu.php?get_categorie=${id}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            document.getElementById('categorieNom').value = data.categorie.nom || '';
                            document.getElementById('categorieDescription').value = data.categorie.description || '';
                        }
                    });
            } else {
                title.textContent = 'Ajouter une catégorie';
                document.getElementById('categorieAction').value = 'create_categorie';
                document.getElementById('categorieId').value = '';
                form.reset();
            }

            modal.classList.add('active');
        }

        function closeCategorieModal() {
            document.getElementById('categorieModal').classList.remove('active');
        }

        function submitCategorieForm() {
            const form = document.getElementById('categorieForm');
            if (form.checkValidity()) {
                form.submit();
            } else {
                form.reportValidity();
            }
        }

        // ============================================
        // INITIALISATION
        // ============================================
        document.addEventListener('DOMContentLoaded', () => {
            // Fermeture des modales au clic sur l'overlay
            document.getElementById('platModal').addEventListener('click', (e) => {
                if (e.target === e.currentTarget) closePlatModal();
            });
            document.getElementById('categorieModal').addEventListener('click', (e) => {
                if (e.target === e.currentTarget) closeCategorieModal();
            });

            // Fermeture avec Échap
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closePlatModal();
                    closeCategorieModal();
                }
            });
        });
    </script>
</body>

</html>
