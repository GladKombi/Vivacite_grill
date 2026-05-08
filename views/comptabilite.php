<?php

/**
 * ============================================
 * COMPTABILITÉ - VIVACITÉ GRILL
 * ============================================
 * Accessible par : Admin, Manager
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

initAdminPage(['admin', 'manager']);

$currentUser = getCurrentUser();

// ============================================
// API ENDPOINT
// ============================================
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    header('Content-Type: application/json');
    session_write_close();

    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    $section = $_POST['section'] ?? $_GET['section'] ?? 'transactions';
    $id = $_POST['id'] ?? $_GET['id'] ?? null;
    $search = $_POST['search'] ?? $_GET['search'] ?? '';
    $page = max(1, (int)($_POST['page'] ?? $_GET['page'] ?? 1));
    $perPage = (int)($_POST['perPage'] ?? $_GET['perPage'] ?? 20);
    $typeFilter = $_POST['type'] ?? $_GET['type'] ?? '';
    $dateFrom = $_POST['date_from'] ?? $_GET['date_from'] ?? '';
    $dateTo = $_POST['date_to'] ?? $_GET['date_to'] ?? '';
    $period = $_POST['period'] ?? $_GET['period'] ?? 'week';

    try {
        require_once __DIR__ . '/../models/select/select-comptabilite.php';

        switch ($action) {
            case 'getSectionData':
                if ($section === 'paiements') {
                    $result = getPaiements($search, $page, $perPage, $dateFrom, $dateTo);
                } else {
                    $result = getTransactionsCaisse($search, $page, $perPage, $typeFilter, $dateFrom, $dateTo);
                }
                echo json_encode($result);
                break;

            case 'getStats':
                $result = getStatsFinancieres();
                echo json_encode($result);
                break;

            case 'getChart':
                $result = getRecettesChart($period);
                echo json_encode($result);
                break;

            case 'create':
            case 'update':
            case 'delete':
                require_once __DIR__ . '/../models/traitement/comptabilite-post.php';
                echo json_encode(['success' => true, 'message' => 'Opération réussie']);
                break;

            default:
                throw new Exception('Action non reconnue');
        }
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// ============================================
// TRAITEMENT POST
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../models/traitement/comptabilite-post.php';
    header('Location: comptabilite.php?success=1');
    exit;
}

require_once __DIR__ . '/../models/select/select-comptabilite.php';
$stats = getStatsFinancieres();
$toasts = getToasts();
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vivacité Grill - Comptabilité</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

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
            --main-bg: #f5f5f5;
            --card-bg: #ffffff;
            --text: #111;
            --text-secondary: #666;
            --text-muted: #999;
            --border: #e5e5e5;
            --success: #22c55e;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        body.dark {
            --sidebar-bg: #1a1a1a;
            --sidebar-hover: #2a2a2a;
            --main-bg: #121212;
            --card-bg: #1e1e1e;
            --text: #ffffff;
            --text-secondary: #cccccc;
            --text-muted: #888888;
            --border: #333333;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--main-bg);
            color: var(--text);
            height: 100vh;
            overflow: hidden;
            display: flex;
        }

        /* SIDEBAR */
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
            z-index: 1000;
            transition: transform 0.3s;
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
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.08);
            color: #fff;
            cursor: pointer;
            align-items: center;
            justify-content: center;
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
        }

        .logo-text {
            color: var(--gold);
            font-size: 1.1rem;
            font-weight: 600;
        }

        .sidebar-nav {
            flex: 1;
            overflow-y: auto;
            padding: 8px 12px;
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
        }

        .user-name {
            color: white;
            font-size: 0.9rem;
        }

        .user-role {
            color: rgba(255, 255, 255, 0.5);
            font-size: 0.75rem;
        }

        /* MAIN */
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
            display: flex;
            align-items: center;
            gap: 10px;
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
        }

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

        /* STATS */
        .stats-bar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
            margin-bottom: 20px;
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
            width: 44px;
            height: 44px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
        }

        .stat-icon.gold {
            background: rgba(212, 175, 55, 0.1);
            color: var(--gold);
        }

        .stat-icon.green {
            background: rgba(34, 197, 94, 0.1);
            color: var(--success);
        }

        .stat-icon.red {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .stat-icon.blue {
            background: rgba(59, 130, 246, 0.1);
            color: var(--info);
        }

        .stat-info h4 {
            font-size: 0.75rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-info p {
            font-size: 1.3rem;
            font-weight: 700;
        }

        /* SUBMENU */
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
        }

        .submenu-item:hover {
            background: rgba(212, 175, 55, 0.1);
            color: var(--gold);
        }

        .submenu-item.active {
            background: var(--gold);
            color: #000;
            font-weight: 600;
        }

        /* FILTRES */
        .filters-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 16px;
            flex-wrap: wrap;
            align-items: center;
        }

        .filter-select,
        .filter-date {
            padding: 8px 12px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 0.85rem;
            background: var(--card-bg);
            color: var(--text);
            font-family: inherit;
            cursor: pointer;
        }

        .search-box {
            position: relative;
            margin-left: auto;
        }

        .search-box input {
            padding: 8px 12px 8px 36px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 0.9rem;
            width: 240px;
            background: var(--card-bg);
            color: var(--text);
            font-family: inherit;
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--gold);
        }

        .search-box i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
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
        }

        .btn-primary {
            background: var(--gold);
            color: #000;
            border-color: var(--gold);
        }

        .btn-primary:hover {
            background: var(--gold-light);
        }

        .btn-success {
            background: var(--success);
            color: white;
            border-color: var(--success);
        }

        .btn-danger {
            background: var(--danger);
            color: white;
            border-color: var(--danger);
        }

        .btn-secondary {
            background: var(--card-bg);
            color: var(--text-secondary);
            border-color: var(--border);
        }

        .btn-secondary:hover {
            border-color: var(--gold);
            color: var(--gold);
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 0.8rem;
        }

        /* TABLEAU */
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
            flex-wrap: wrap;
            gap: 10px;
        }

        .table-title {
            font-size: 1rem;
            font-weight: 600;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }

        .data-table thead th {
            padding: 12px 14px;
            text-align: left;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            border-bottom: 1px solid var(--border);
            background: var(--main-bg);
            white-space: nowrap;
        }

        .data-table tbody td {
            padding: 12px 14px;
            font-size: 0.88rem;
            border-bottom: 1px solid var(--border);
        }

        .data-table tbody tr:hover {
            background: rgba(212, 175, 55, 0.02);
        }

        .data-table tbody tr:last-child td {
            border-bottom: none;
        }

        .type-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.73rem;
            font-weight: 600;
            display: inline-block;
        }

        .type-recette {
            background: rgba(34, 197, 94, 0.1);
            color: var(--success);
        }

        .type-depense {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .montant-recette {
            color: var(--success);
            font-weight: 600;
        }

        .montant-depense {
            color: var(--danger);
            font-weight: 600;
        }

        .pagination-container {
            padding: 16px 20px;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .pagination {
            display: flex;
            gap: 4px;
        }

        .pagination-btn {
            min-width: 32px;
            height: 32px;
            padding: 0 8px;
            border-radius: 6px;
            border: 1px solid var(--border);
            background: var(--card-bg);
            color: var(--text-secondary);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: inherit;
        }

        .pagination-btn.active {
            background: var(--gold);
            color: #000;
            border-color: var(--gold);
            font-weight: 600;
        }

        .pagination-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .empty-state {
            padding: 40px;
            text-align: center;
            color: var(--text-muted);
        }

        .empty-state i {
            font-size: 2rem;
            margin-bottom: 12px;
        }

        /* MODALES */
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
            max-width: 550px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            animation: slideIn 0.25s ease;
        }

        .modal-header {
            padding: 18px 20px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            background: var(--card-bg);
            z-index: 10;
        }

        .modal-title {
            font-size: 1rem;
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
        }

        .modal-close:hover {
            border-color: var(--danger);
            color: var(--danger);
        }

        .modal-body {
            padding: 20px;
        }

        .modal-footer {
            padding: 14px 20px;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            position: sticky;
            bottom: 0;
            background: var(--card-bg);
        }

        .form-group {
            margin-bottom: 14px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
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
            color: var(--text);
            font-family: inherit;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--gold);
        }

        select.form-control {
            cursor: pointer;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        /* TOASTS */
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 3000;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .toast {
            padding: 12px 18px;
            border-radius: 8px;
            color: white;
            font-size: 0.85rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
            animation: slideInR 0.3s ease;
            max-width: 380px;
        }

        @keyframes slideInR {
            from {
                transform: translateX(100%);
                opacity: 0;
            }

            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .toast-success {
            background: var(--success);
        }

        .toast-error {
            background: var(--danger);
        }

        .toast-warning {
            background: var(--warning);
            color: #000;
        }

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
                display: flex;
            }

            .sidebar-close {
                display: flex;
            }

            .main-body {
                padding: 16px;
            }

            .search-box {
                width: 100%;
                margin-left: 0;
            }

            .search-box input {
                width: 100%;
            }

            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <div class="toast-container" id="toastContainer"></div>

    <!-- SIDEBAR -->
    <?php include __DIR__ . '/aside.php'; ?>

    <main class="main">
        <header class="main-header">
            <div class="header-title">
                <i class="fas fa-calculator" style="color: var(--gold);"></i> Comptabilité
            </div>
            <div class="header-actions">
                <button class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></button>
                <button class="theme-toggle" id="themeToggle"><i class="fas fa-moon"></i></button>
                <a href="../models/logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </header>

        <div class="main-body">
            <!-- STATS -->
            <div class="stats-bar" id="statsBar">
                <div class="stat-card">
                    <div class="stat-icon gold"><i class="fas fa-wallet"></i></div>
                    <div class="stat-info">
                        <h4>Solde Caisse</h4>
                        <p id="statSolde">0</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-arrow-up"></i></div>
                    <div class="stat-info">
                        <h4>Recettes Jour</h4>
                        <p id="statRecettesJour">0</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon red"><i class="fas fa-arrow-down"></i></div>
                    <div class="stat-info">
                        <h4>Dépenses Jour</h4>
                        <p id="statDepensesJour">0</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fas fa-chart-line"></i></div>
                    <div class="stat-info">
                        <h4>CA Mois</h4>
                        <p id="statCAMois">0</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon gold"><i class="fas fa-shopping-cart"></i></div>
                    <div class="stat-info">
                        <h4>Panier Moyen</h4>
                        <p id="statPanier">0</p>
                    </div>
                </div>
            </div>

            <!-- SUBMENU -->
            <div class="submenu-container">
                <button class="submenu-item active" data-section="transactions" onclick="switchSection('transactions')"><i class="fas fa-exchange-alt"></i> Transactions</button>
                <button class="submenu-item" data-section="paiements" onclick="switchSection('paiements')"><i class="fas fa-money-bill"></i> Paiements</button>
            </div>

            <!-- FILTRES -->
            <div class="filters-bar" id="filtersBar">
                <select class="filter-select" id="typeFilter" onchange="applyFilters()">
                    <option value="">Tous types</option>
                    <option value="recette">Recettes</option>
                    <option value="depense">Dépenses</option>
                </select>
                <input type="date" class="filter-date" id="dateFrom" onchange="applyFilters()">
                <input type="date" class="filter-date" id="dateTo" onchange="applyFilters()">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Rechercher..." oninput="performSearch()">
                </div>
                <button class="btn btn-success btn-sm" onclick="openRecetteModal()"><i class="fas fa-plus"></i> Recette</button>
                <button class="btn btn-danger btn-sm" onclick="openDepenseModal()"><i class="fas fa-plus"></i> Dépense</button>
            </div>

            <!-- TABLEAU -->
            <div class="table-card">
                <div class="table-toolbar">
                    <div class="table-title" id="tableTitle">Transactions <span id="tableCount">(0)</span></div>
                </div>
                <div class="table-wrapper" id="tableContent">
                    <div class="empty-state"><i class="fas fa-spinner fa-spin"></i>
                        <p>Chargement...</p>
                    </div>
                </div>
                <div class="pagination-container" id="paginationContainer"></div>
            </div>
        </div>
    </main>

    <!-- MODALE RECETTE -->
    <div class="modal-overlay" id="recetteModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title"><i class="fas fa-plus-circle" style="color:var(--success);"></i> Nouvelle recette</h3>
                <button class="modal-close" onclick="closeRecetteModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <form id="recetteForm" onsubmit="submitRecette(event)">
                    <div class="form-group">
                        <label>Libellé *</label>
                        <input type="text" class="form-control" id="recetteLibelle" required placeholder="Ex: Vente comptoir">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Montant *</label>
                            <input type="number" class="form-control" id="recetteMontant" required min="1" step="1" placeholder="0">
                        </div>
                        <div class="form-group">
                            <label>Catégorie</label>
                            <select class="form-control" id="recetteCategorie">
                                <option value="vente">Vente</option>
                                <option value="service">Service</option>
                                <option value="autre">Autre</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer" style="padding:0;border:none;margin-top:12px;">
                        <button type="button" class="btn btn-secondary" onclick="closeRecetteModal()">Annuler</button>
                        <button type="submit" class="btn btn-success"><i class="fas fa-check"></i> Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODALE DÉPENSE -->
    <div class="modal-overlay" id="depenseModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title"><i class="fas fa-minus-circle" style="color:var(--danger);"></i> Nouvelle dépense</h3>
                <button class="modal-close" onclick="closeDepenseModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <form id="depenseForm" onsubmit="submitDepense(event)">
                    <div class="form-group">
                        <label>Libellé *</label>
                        <input type="text" class="form-control" id="depenseLibelle" required placeholder="Ex: Achat ingrédients">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Montant *</label>
                            <input type="number" class="form-control" id="depenseMontant" required min="1" step="1" placeholder="0">
                        </div>
                        <div class="form-group">
                            <label>Catégorie</label>
                            <select class="form-control" id="depenseCategorie">
                                <option value="achat">Achat marchandises</option>
                                <option value="fournitures">Fournitures</option>
                                <option value="entretien">Entretien</option>
                                <option value="salaire">Salaire</option>
                                <option value="facture">Facture</option>
                                <option value="autre">Autre</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Fournisseur</label>
                        <input type="text" class="form-control" id="depenseFournisseur" placeholder="Nom du fournisseur">
                    </div>
                    <div class="modal-footer" style="padding:0;border:none;margin-top:12px;">
                        <button type="button" class="btn btn-secondary" onclick="closeDepenseModal()">Annuler</button>
                        <button type="submit" class="btn btn-danger"><i class="fas fa-check"></i> Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        const APP = {
            currentSection: 'transactions',
            currentPage: 1,
            currentSearch: '',
            perPage: 20,
            isLoading: false
        };

        function escapeHtml(t) {
            if (!t) return '';
            const d = document.createElement('div');
            d.textContent = t;
            return d.innerHTML;
        }

        function formatMoney(a) {
            return new Intl.NumberFormat('fr-FR', {
                style: 'currency',
                currency: 'XOF',
                minimumFractionDigits: 0
            }).format(a || 0);
        }

        function formatDate(d) {
            if (!d) return '—';
            try {
                return new Date(d).toLocaleDateString('fr-FR', {
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                });
            } catch {
                return d;
            }
        }

        async function apiCall(params) {
            try {
                const fd = new URLSearchParams();
                Object.entries(params).forEach(([k, v]) => fd.append(k, v));
                const r = await fetch('comptabilite.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: fd
                });
                return await r.json();
            } catch (e) {
                console.error(e);
                return {
                    success: false,
                    message: 'Erreur de connexion'
                };
            }
        }

        async function loadData() {
            if (APP.isLoading) return;
            APP.isLoading = true;

            const params = {
                action: 'getSectionData',
                section: APP.currentSection,
                search: APP.currentSearch,
                page: APP.currentPage,
                perPage: APP.perPage
            };

            const typeValue = document.getElementById('typeFilter')?.value || '';
            if (typeValue) {
                params.type = typeValue;
            }

            const dateFrom = document.getElementById('dateFrom')?.value || '';
            const dateTo = document.getElementById('dateTo')?.value || '';
            if (dateFrom) params.date_from = dateFrom;
            if (dateTo) params.date_to = dateTo;

            console.log('Chargement avec params:', params);

            const r = await apiCall(params);
            APP.isLoading = false;

            console.log('Réponse:', r);

            if (r.success) {
                renderTable(r);
                document.getElementById('tableCount').textContent = `(${r.total})`;
            } else {
                document.getElementById('tableContent').innerHTML = '<div class="empty-state"><i class="fas fa-exclamation-circle"></i><p>Erreur: ' + (r.message || 'Inconnue') + '</p></div>';
            }
        }

        async function loadStats() {
            const r = await apiCall({
                action: 'getStats'
            });
            if (r.success && r.stats) {
                document.getElementById('statSolde').textContent = formatMoney(r.stats.solde_caisse);
                document.getElementById('statRecettesJour').textContent = formatMoney(r.stats.recettes_jour);
                document.getElementById('statDepensesJour').textContent = formatMoney(r.stats.depenses_jour);
                document.getElementById('statCAMois').textContent = formatMoney(r.stats.chiffre_affaires_mois);
                document.getElementById('statPanier').textContent = formatMoney(r.stats.panier_moyen_jour);
            }
        }

        function switchSection(section) {
            APP.currentSection = section;
            APP.currentPage = 1;
            document.querySelectorAll('.submenu-item').forEach(b => b.classList.toggle('active', b.dataset.section === section));
            document.getElementById('tableTitle').innerHTML = (section === 'paiements' ? 'Paiements' : 'Transactions') + ' <span id="tableCount">(0)</span>';
            document.getElementById('typeFilter').style.display = section === 'paiements' ? 'none' : 'inline';
            loadData();
        }

        function renderTable(data) {
            const c = document.getElementById('tableContent');
            if (!data.items?.length) {
                c.innerHTML = '<div class="empty-state"><i class="fas fa-inbox"></i><p>Aucune donnée</p></div>';
                renderPagination(data);
                return;
            }

            let h = '<table class="data-table"><thead><tr>';
            if (APP.currentSection === 'paiements') {
                h += '<th>N° Commande</th><th>Client</th><th>Montant</th><th>Total Commande</th><th>Date</th><th>Actions</th>';
            } else {
                h += '<th>Type</th><th>Libellé</th><th>Montant</th><th>Employé</th><th>Date</th><th>Actions</th>';
            }
            h += '</tr></thead><tbody>';

            data.items.forEach(i => {
                if (APP.currentSection === 'paiements') {
                    h += `<tr>
                        <td><strong>${escapeHtml(i.numero_commande)}</strong></td>
                        <td>${escapeHtml(i.client_nom || '—')}</td>
                        <td class="montant-recette">${formatMoney(i.montant)}</td>
                        <td>${formatMoney(i.commande_total)}</td>
                        <td>${formatDate(i.date_paiement)}</td>
                        <td>
                            <button class="btn btn-danger btn-sm" onclick="deleteItem(${i.id})" title="Supprimer"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>`;
                } else {
                    h += `<tr>
                        <td><span class="type-badge type-${i.type}">${i.type === 'recette' ? 'Recette' : 'Dépense'}</span></td>
                        <td>${escapeHtml(i.libelle)}</td>
                        <td class="${i.type === 'recette' ? 'montant-recette' : 'montant-depense'}">${i.type === 'depense' ? '- ' : ''}${formatMoney(i.montant)}</td>
                        <td>${escapeHtml((i.employe_prenom||'') + ' ' + (i.employe_nom||'')) || '—'}</td>
                        <td>${formatDate(i.date_transaction)}</td>
                        <td>
                            <button class="btn btn-danger btn-sm" onclick="deleteItem(${i.id})" title="Supprimer"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>`;
                }
            });
            h += '</tbody></table>';
            c.innerHTML = h;
            renderPagination(data);
        }

        function renderPagination(d) {
            const c = document.getElementById('paginationContainer');
            if (d.totalPages <= 1) {
                c.innerHTML = '';
                return;
            }
            let h = `<span style="color:var(--text-muted);">${d.total} résultat(s)</span><div class="pagination">`;
            h += `<button class="pagination-btn" onclick="APP.currentPage=${d.page-1};loadData()" ${d.page<=1?'disabled':''}><i class="fas fa-chevron-left"></i></button>`;
            for (let i = 1; i <= d.totalPages; i++) {
                if (i === 1 || i === d.totalPages || (i >= d.page - 1 && i <= d.page + 1)) h += `<button class="pagination-btn ${i===d.page?'active':''}" onclick="APP.currentPage=${i};loadData()">${i}</button>`;
            }
            h += `<button class="pagination-btn" onclick="APP.currentPage=${d.page+1};loadData()" ${d.page>=d.totalPages?'disabled':''}><i class="fas fa-chevron-right"></i></button>`;
            h += '</div>';
            c.innerHTML = h;
        }

        function performSearch() {
            clearTimeout(APP.st);
            APP.st = setTimeout(() => {
                APP.currentSearch = document.getElementById('searchInput').value.trim();
                APP.currentPage = 1;
                loadData();
            }, 300);
        }

        function applyFilters() {
            APP.currentPage = 1;
            loadData();
        }

        // ===== MODALES =====
        function openRecetteModal() {
            document.getElementById('recetteModal').classList.add('active');
            document.getElementById('recetteForm').reset();
            setTimeout(() => document.getElementById('recetteLibelle').focus(), 300);
        }

        function closeRecetteModal() {
            document.getElementById('recetteModal').classList.remove('active');
        }

        async function submitRecette(e) {
            e.preventDefault();
            const btn = e.target.querySelector('button[type="submit"]');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

            const formData = new URLSearchParams();
            formData.append('action', 'add_recette');
            formData.append('libelle', document.getElementById('recetteLibelle').value);
            formData.append('montant', document.getElementById('recetteMontant').value);
            formData.append('categorie', document.getElementById('recetteCategorie').value);

            const r = await fetch('comptabilite.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: formData
            });

            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-check"></i> Enregistrer';

            if (r.ok) {
                closeRecetteModal();
                loadData();
                loadStats();
                showToast('success', 'Recette enregistrée');
            } else showToast('error', 'Erreur');
        }

        function openDepenseModal() {
            document.getElementById('depenseModal').classList.add('active');
            document.getElementById('depenseForm').reset();
            setTimeout(() => document.getElementById('depenseLibelle').focus(), 300);
        }

        function closeDepenseModal() {
            document.getElementById('depenseModal').classList.remove('active');
        }

        async function submitDepense(e) {
            e.preventDefault();
            const btn = e.target.querySelector('button[type="submit"]');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

            const formData = new URLSearchParams();
            formData.append('action', 'add_depense');
            formData.append('libelle', document.getElementById('depenseLibelle').value);
            formData.append('montant', document.getElementById('depenseMontant').value);
            formData.append('categorie', document.getElementById('depenseCategorie').value);
            formData.append('fournisseur', document.getElementById('depenseFournisseur').value);

            const r = await fetch('comptabilite.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: formData
            });

            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-check"></i> Enregistrer';

            if (r.ok) {
                closeDepenseModal();
                loadData();
                loadStats();
                showToast('success', 'Dépense enregistrée');
            } else showToast('error', 'Erreur');
        }

        async function deleteItem(id) {
            if (!confirm('Supprimer cette transaction ?')) return;
            const formData = new URLSearchParams();
            formData.append('action', 'delete_transaction');
            formData.append('id', id);
            await fetch('comptabilite.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: formData
            });
            loadData();
            loadStats();
            showToast('warning', 'Transaction supprimée');
        }

        function showToast(type, msg) {
            const icons = {
                success: 'fa-check-circle',
                error: 'fa-times-circle',
                warning: 'fa-exclamation-triangle'
            };
            const t = document.createElement('div');
            t.className = `toast toast-${type}`;
            t.innerHTML = `<i class="fas ${icons[type]||icons.info}"></i> ${escapeHtml(msg)}`;
            document.getElementById('toastContainer').appendChild(t);
            setTimeout(() => {
                t.style.opacity = '0';
                t.style.transition = 'opacity 0.3s';
                setTimeout(() => t.remove(), 300);
            }, 3000);
        }

        function initTheme() {
            const btn = document.getElementById('themeToggle');
            const saved = localStorage.getItem('vivaciteTheme');

            function apply(t) {
                document.body.classList.toggle('dark', t === 'dark');
                btn.querySelector('i').className = t === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
                localStorage.setItem('vivaciteTheme', t);
            }
            apply(saved === 'dark' ? 'dark' : 'light');
            btn.addEventListener('click', () => apply(document.body.classList.contains('dark') ? 'light' : 'dark'));
        }

        document.addEventListener('DOMContentLoaded', async () => {
            initTheme();
            document.getElementById('menuToggle')?.addEventListener('click', () => document.querySelector('.sidebar').classList.toggle('open'));
            document.getElementById('sidebarClose')?.addEventListener('click', () => document.querySelector('.sidebar').classList.remove('open'));

            ['recetteModal', 'depenseModal'].forEach(id => {
                document.getElementById(id).addEventListener('click', e => {
                    if (e.target === e.currentTarget) document.getElementById(id).classList.remove('active');
                });
            });

            document.addEventListener('keydown', e => {
                if (e.key === 'Escape') {
                    closeRecetteModal();
                    closeDepenseModal();
                }
            });

            await loadStats();
            await loadData();
        });
    </script>
</body>

</html>