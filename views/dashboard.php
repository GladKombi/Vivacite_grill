<?php

/**
 * ============================================
 * TABLEAU DE BORD - VIVACITÉ GRILL
 * ============================================
 * Accessible par : Admin, PDG
 */

// Démarrage de la session si pas déjà fait
// if (session_status() === PHP_SESSION_NONE) {
//     session_start();
// }

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

// Vérifier l'authentification et le rôle
initAdminPage(['admin', 'pdg']);

// Récupérer l'utilisateur connecté
$currentUser = getCurrentUser();

// ============================================
// INITIALISATION DES VARIABLES PAR DÉFAUT
// ============================================
// Valeurs par défaut pour éviter les erreurs "Undefined variable"
$caJour             = 0;
$nbCommandesJour    = 0;
$clientsServis      = 0;
$tempsMoyen         = 0;
$livraisonsActives  = 0;
$noteGlobale        = 0;

$joursLabels        = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
$revenusData        = [0, 0, 0, 0, 0, 0, 0];
$categoriesLabels   = ['Aucune donnée'];
$categoriesData     = [1];
$heuresLabels       = ['10h', '11h', '12h', '13h', '14h', '15h', '16h', '17h', '18h', '19h', '20h', '21h', '22h', '23h'];
$heuresData         = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];

$commandesEnCours   = [];
$livraisonsEnCours  = [];
$topProduits        = [];
$tablesSalle        = [];
$tablesLibres       = 0;
$tablesOccupees     = 0;
$tablesReservees    = 0;

$semainesLabels     = ['Sem 1', 'Sem 2', 'Sem 3', 'Sem 4'];
$recettesData       = [0, 0, 0, 0];
$depensesData       = [0, 0, 0, 0];
$margesData         = [0, 0, 0, 0];

// ============================================
// CHARGEMENT DES DONNÉES DEPUIS LA BDD
// ============================================
require_once __DIR__ . '/../models/select/select-dashboard.php';

// ============================================
// DÉFINITION DU MENU (selon le rôle)
// ============================================
$menus = [
    'Gestion' => [
        ['id' => 'dashboard',  'icon' => 'fas fa-chart-line', 'label' => 'Tableau de bord', 'link' => 'dashboard.php'],
        ['id' => 'commandes',  'icon' => 'fas fa-utensils',   'label' => 'Commandes',       'link' => '../commandes.php'],
        ['id' => 'plan_salle', 'icon' => 'fas fa-chair',      'label' => 'Plan de salle',   'link' => 'plan-salle.php'],
        ['id' => 'carte_menu', 'icon' => 'fas fa-book-open',  'label' => 'Carte & Menu',    'link' => '../carte-menu.php'],
    ],
    'Opérations' => [
        ['id' => 'clients',    'icon' => 'fas fa-users',       'label' => 'Clients',        'link' => '../clients.php'],
        ['id' => 'livraisons', 'icon' => 'fas fa-motorcycle',  'label' => 'Livraisons',     'link' => '../livraisons.php'],
        ['id' => 'personnel',  'icon' => 'fas fa-user-tie',    'label' => 'Personnel',      'link' => 'personnel.php'],
    ],
    'Finances' => [
        ['id' => 'comptabilite', 'icon' => 'fas fa-euro-sign', 'label' => 'Comptabilité',   'link' => '../comptabilite.php'],
        ['id' => 'analytics',    'icon' => 'fas fa-chart-pie', 'label' => 'Analytics',      'link' => '../analytics.php'],
    ]
];

$accessibleMenus = getRolePermissions($_SESSION['user_role'] ?? 'guest');

// Récupération des toasts
$toasts = getToasts();
$hasToasts = !empty($toasts);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vivacité Grill - Dashboard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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

        .new-chat-btn {
            margin: 16px 20px;
            padding: 12px 16px;
            background: var(--gold);
            color: var(--sidebar-bg);
            border: none;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }

        .new-chat-btn:hover {
            background: var(--gold-light);
            transform: translateY(-1px);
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

        /* ===== MAIN CONTENT ===== */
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
            transition: all 0.2s;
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

        /* Bouton déconnexion */
        .logout-btn {
            padding: 8px 14px;
            border-radius: 8px;
            border: 1px solid var(--danger);
            background: transparent;
            color: var(--danger);
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.2s;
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

        /* ===== KPI CARDS ===== */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .kpi-card {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid var(--border);
            transition: all 0.2s;
        }

        .kpi-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            transform: translateY(-2px);
        }

        .kpi-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }

        .kpi-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
        }

        .kpi-icon.gold {
            background: rgba(212, 175, 55, 0.1);
            color: var(--gold);
        }

        .kpi-icon.green {
            background: rgba(34, 197, 94, 0.1);
            color: var(--success);
        }

        .kpi-icon.blue {
            background: rgba(59, 130, 246, 0.1);
            color: var(--info);
        }

        .kpi-icon.orange {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .kpi-icon.red {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .kpi-trend {
            font-size: 0.8rem;
            font-weight: 600;
            padding: 4px 8px;
            border-radius: 12px;
        }

        .kpi-trend.up {
            background: rgba(34, 197, 94, 0.1);
            color: var(--success);
        }

        .kpi-trend.down {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .kpi-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 4px;
        }

        .kpi-label {
            font-size: 0.85rem;
            color: var(--text-secondary);
        }

        /* ===== CHARTS GRID ===== */
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .chart-card {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid var(--border);
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }

        .chart-title {
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-primary);
        }

        .chart-container {
            position: relative;
            height: 250px;
        }

        /* ===== TABLES ===== */
        .table-card {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid var(--border);
            margin-bottom: 16px;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }

        .table-title {
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-primary);
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            text-align: left;
            padding: 12px;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid var(--border);
        }

        .data-table td {
            padding: 12px;
            font-size: 0.9rem;
            border-bottom: 1px solid var(--border);
        }

        .data-table tr:hover {
            background: rgba(212, 175, 55, 0.02);
        }

        .status-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-en_attente,
        .status-pending {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .status-confirmee,
        .status-preparing {
            background: rgba(59, 130, 246, 0.1);
            color: var(--info);
        }

        .status-prete,
        .status-ready {
            background: rgba(34, 197, 94, 0.1);
            color: var(--success);
        }

        .status-servie,
        .status-livree,
        .status-delivered {
            background: rgba(212, 175, 55, 0.1);
            color: var(--gold-dark);
        }

        .status-annulee {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        /* Progress bars */
        .progress-bar {
            width: 100%;
            height: 8px;
            background: var(--main-bg);
            border-radius: 4px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            border-radius: 4px;
            transition: width 0.5s ease;
        }

        .progress-fill.gold {
            background: var(--gold);
        }

        .progress-fill.green {
            background: var(--success);
        }

        .progress-fill.blue {
            background: var(--info);
        }

        /* Floor plan mini */
        .floor-mini {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 8px;
            max-width: 300px;
        }

        .table-mini {
            aspect-ratio: 1;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .table-mini.free {
            background: rgba(34, 197, 94, 0.1);
            color: var(--success);
        }

        .table-mini.occupied {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .table-mini.reserved {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .table-mini.maintenance {
            background: rgba(153, 153, 153, 0.1);
            color: var(--text-muted);
        }

        .two-col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        @media (max-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
                box-shadow: 2px 0 18px rgba(0, 0, 0, 0.18);
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .main {
                margin-left: 0;
            }

            .main-header {
                padding: 0 16px;
            }

            .menu-toggle {
                display: inline-flex;
            }

            .sidebar-close {
                display: flex;
            }

            .main-body {
                padding: 20px 16px 24px;
            }

            .two-col {
                grid-template-columns: 1fr;
            }

            .charts-grid {
                grid-template-columns: 1fr;
            }
        }

        ::-webkit-scrollbar {
            width: 6px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 3px;
        }

        .main-body::-webkit-scrollbar-thumb {
            background: rgba(0, 0, 0, 0.2);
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
            <div class="header-title">Tableau de bord</div>
            <div class="header-actions">
                <button class="menu-toggle" id="menuToggle" title="Menu"><i class="fas fa-bars"></i></button>
                <button class="theme-toggle" id="themeToggle" title="Thème"><i class="fas fa-moon"></i></button>
                <a href="../models/logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>
        </header>

        <div class="main-body">
            <!-- KPI CARDS -->
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-header">
                        <div class="kpi-icon gold"><i class="fas fa-euro-sign"></i></div>
                        <span class="kpi-trend up"><i class="fas fa-arrow-up"></i></span>
                    </div>
                    <div class="kpi-value"><?php echo formatMoney($caJour, ''); ?> €</div>
                    <div class="kpi-label">CA Aujourd'hui</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-header">
                        <div class="kpi-icon green"><i class="fas fa-shopping-bag"></i></div>
                        <span class="kpi-trend up"><i class="fas fa-arrow-up"></i></span>
                    </div>
                    <div class="kpi-value"><?php echo (int)$nbCommandesJour; ?></div>
                    <div class="kpi-label">Commandes</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-header">
                        <div class="kpi-icon blue"><i class="fas fa-users"></i></div>
                        <span class="kpi-trend up"><i class="fas fa-arrow-up"></i></span>
                    </div>
                    <div class="kpi-value"><?php echo (int)$clientsServis; ?></div>
                    <div class="kpi-label">Clients servis</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-header">
                        <div class="kpi-icon orange"><i class="fas fa-clock"></i></div>
                        <span class="kpi-trend down"><i class="fas fa-arrow-down"></i></span>
                    </div>
                    <div class="kpi-value"><?php echo (int)$tempsMoyen; ?> min</div>
                    <div class="kpi-label">Temps moyen</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-header">
                        <div class="kpi-icon red"><i class="fas fa-motorcycle"></i></div>
                        <span class="kpi-trend up"><i class="fas fa-arrow-up"></i></span>
                    </div>
                    <div class="kpi-value"><?php echo (int)$livraisonsActives; ?></div>
                    <div class="kpi-label">Livraisons actives</div>
                </div>
            </div>

            <!-- CHARTS ROW 1 -->
            <div class="charts-grid">
                <div class="chart-card">
                    <div class="chart-header">
                        <div class="chart-title">Évolution du CA (7 jours)</div>
                    </div>
                    <div class="chart-container">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
                <div class="chart-card">
                    <div class="chart-header">
                        <div class="chart-title">Ventes par catégorie</div>
                    </div>
                    <div class="chart-container">
                        <canvas id="categoryChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- CHARTS ROW 2 -->
            <div class="charts-grid">
                <div class="chart-card">
                    <div class="chart-header">
                        <div class="chart-title">Commandes par heure</div>
                    </div>
                    <div class="chart-container">
                        <canvas id="hourlyChart"></canvas>
                    </div>
                </div>
                <div class="chart-card">
                    <div class="chart-header">
                        <div class="chart-title">Note de satisfaction</div>
                    </div>
                    <div class="chart-container" style="display: flex; align-items: center; justify-content: center;">
                        <div style="text-align: center;">
                            <div style="font-size: 4rem; font-weight: 700; color: var(--gold);"><?php echo number_format($noteGlobale, 1); ?></div>
                            <div style="font-size: 1.2rem; color: var(--text-secondary);">/ 5</div>
                            <div style="margin-top: 8px; color: var(--text-muted); font-size: 0.9rem;">
                                <?php echo str_repeat('⭐', floor($noteGlobale)); ?>
                                <?php echo ($noteGlobale - floor($noteGlobale) >= 0.5) ? '⭐' : ''; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TWO COLUMNS: Orders + Floor Plan -->
            <div class="two-col">
                <div class="table-card">
                    <div class="table-header">
                        <div class="table-title">Commandes en cours</div>
                        <button class="header-btn" onclick="window.location.href='commandes.php?action=new'" title="Nouvelle commande"><i class="fas fa-plus"></i></button>
                    </div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>N°</th>
                                <th>Client</th>
                                <th>Total</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($commandesEnCours)): ?>
                                <tr>
                                    <td colspan="4" style="text-align:center;color:var(--text-muted);padding:20px;">Aucune commande en cours</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($commandesEnCours as $cmd): ?>
                                    <tr>
                                        <td><strong><?php echo h($cmd['numero_commande']); ?></strong></td>
                                        <td><?php echo h($cmd['client_nom']); ?></td>
                                        <td><?php echo formatMoney($cmd['montant_total']); ?></td>
                                        <td><span class="status-badge status-<?php echo $cmd['statut']; ?>"><?php echo h(ucfirst($cmd['statut'])); ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="table-card">
                    <div class="table-header">
                        <div class="table-title">Plan de salle</div>
                        <button class="header-btn" onclick="window.location.href='plan-salle.php'" title="Voir tout"><i class="fas fa-expand"></i></button>
                    </div>
                    <div style="display: flex; gap: 20px; align-items: center;">
                        <div class="floor-mini">
                            <?php foreach ($tablesSalle as $table): ?>
                                <?php $tableClass = str_replace(['libre', 'occupee', 'reservee', 'maintenance'], ['free', 'occupied', 'reserved', 'maintenance'], $table['statut']); ?>
                                <div class="table-mini <?php echo $tableClass; ?>" title="Table <?php echo h($table['numero']); ?> - <?php echo h($table['statut']); ?>">
                                    <?php echo h($table['numero']); ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 8px; font-size: 0.85rem;">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <div style="width: 12px; height: 12px; border-radius: 3px; background: rgba(34, 197, 94, 0.1); border: 1px solid var(--success);"></div>
                                <span>Libre (<?php echo $tablesLibres; ?>)</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <div style="width: 12px; height: 12px; border-radius: 3px; background: rgba(239, 68, 68, 0.1); border: 1px solid var(--danger);"></div>
                                <span>Occupée (<?php echo $tablesOccupees; ?>)</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <div style="width: 12px; height: 12px; border-radius: 3px; background: rgba(245, 158, 11, 0.1); border: 1px solid var(--warning);"></div>
                                <span>Réservée (<?php echo $tablesReservees; ?>)</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TWO COLUMNS: Deliveries + Top Products -->
            <div class="two-col">
                <div class="table-card">
                    <div class="table-header">
                        <div class="table-title">Livraisons en cours</div>
                        <button class="header-btn" onclick="window.location.href='livraisons.php'" title="Gérer"><i class="fas fa-cog"></i></button>
                    </div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>N° Livraison</th>
                                <th>Livreur</th>
                                <th>Statut</th>
                                <th>Progression</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($livraisonsEnCours)): ?>
                                <tr>
                                    <td colspan="4" style="text-align:center;color:var(--text-muted);padding:20px;">Aucune livraison en cours</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($livraisonsEnCours as $liv):
                                    $progression = 0;
                                    switch ($liv['statut']) {
                                        case 'en_attente':
                                            $progression = 0;
                                            break;
                                        case 'assignee':
                                            $progression = 25;
                                            break;
                                        case 'recuperee':
                                            $progression = 50;
                                            break;
                                        case 'en_cours':
                                            $progression = 75;
                                            break;
                                        case 'livree':
                                            $progression = 100;
                                            break;
                                    }
                                    $livreur = $liv['livreur_prenom'] ? $liv['livreur_prenom'] . ' ' . $liv['livreur_nom'][0] . '.' : 'En attente';
                                ?>
                                    <tr>
                                        <td><strong>#LIV-<?php echo $liv['id']; ?></strong></td>
                                        <td><?php echo h($livreur); ?></td>
                                        <td><span class="status-badge status-<?php echo $liv['statut']; ?>"><?php echo h(ucfirst($liv['statut'])); ?></span></td>
                                        <td>
                                            <div style="display: flex; align-items: center; gap: 8px;">
                                                <div class="progress-bar" style="flex: 1;">
                                                    <div class="progress-fill gold" style="width: <?php echo $progression; ?>%;"></div>
                                                </div>
                                                <span style="font-size: 0.8rem; color: var(--text-muted);"><?php echo $progression; ?>%</span>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="table-card">
                    <div class="table-header">
                        <div class="table-title">Top produits (<?php echo getMonthName(date('n')); ?>)</div>
                    </div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Produit</th>
                                <th>Ventes</th>
                                <th>CA</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($topProduits)): ?>
                                <tr>
                                    <td colspan="3" style="text-align:center;color:var(--text-muted);padding:20px;">Aucune donnée</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($topProduits as $produit): ?>
                                    <tr>
                                        <td><?php echo h($produit['produit_nom']); ?></td>
                                        <td><?php echo (int)$produit['nb_ventes']; ?></td>
                                        <td><strong><?php echo formatMoney($produit['ca_total']); ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Financial Overview -->
            <div class="chart-card" style="margin-bottom: 24px;">
                <div class="chart-header">
                    <div class="chart-title">Aperçu financier - <?php echo getMonthName(date('n')) . ' ' . date('Y'); ?></div>
                </div>
                <div class="chart-container">
                    <canvas id="financialChart"></canvas>
                </div>
            </div>
        </div>
    </main>

    <!-- Script des toasts -->
    <script src="../assets/js/toast.js"></script>

    <script>
        // ============================================
        // GRAPHIQUES CHART.JS AVEC DONNÉES PHP
        // ============================================

        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($joursLabels); ?>,
                datasets: [{
                    label: 'CA (€)',
                    data: <?php echo json_encode($revenusData); ?>,
                    borderColor: '#d4af37',
                    backgroundColor: 'rgba(212, 175, 55, 0.1)',
                    fill: true,
                    tension: 0.4,
                    pointRadius: 4,
                    pointBackgroundColor: '#d4af37',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        // Category Chart
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        const catLabels = <?php echo json_encode($categoriesLabels ?: ['Aucune donnée']); ?>;
        const catData = <?php echo json_encode($categoriesData ?: [1]); ?>;
        const catColors = ['#d4af37', '#b8941f', '#e5c158', '#f0d878', '#c9a020'];

        new Chart(categoryCtx, {
            type: 'doughnut',
            data: {
                labels: catLabels,
                datasets: [{
                    data: catData,
                    backgroundColor: catColors.slice(0, catData.length),
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            padding: 15,
                            font: {
                                size: 12
                            }
                        }
                    }
                },
                cutout: '65%'
            }
        });

        // Hourly Chart
        const hourlyCtx = document.getElementById('hourlyChart').getContext('2d');
        new Chart(hourlyCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($heuresLabels); ?>,
                datasets: [{
                    label: 'Commandes',
                    data: <?php echo json_encode($heuresData); ?>,
                    backgroundColor: '#d4af37',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        // Financial Chart
        const financialCtx = document.getElementById('financialChart').getContext('2d');
        new Chart(financialCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($semainesLabels); ?>,
                datasets: [{
                    label: 'Recettes',
                    data: <?php echo json_encode($recettesData); ?>,
                    backgroundColor: '#22c55e',
                    borderRadius: 6
                }, {
                    label: 'Dépenses',
                    data: <?php echo json_encode($depensesData); ?>,
                    backgroundColor: '#ef4444',
                    borderRadius: 6
                }, {
                    label: 'Marge',
                    data: <?php echo json_encode($margesData); ?>,
                    backgroundColor: '#d4af37',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        // ============================================
        // THÈME SOMBRE/CLAIR
        // ============================================
        const themeToggle = document.getElementById('themeToggle');
        const savedTheme = localStorage.getItem('vivaciteDashTheme');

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
            localStorage.setItem('vivaciteDashTheme', theme);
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

        window.addEventListener('resize', () => {
            if (window.innerWidth > 1024) sidebar.classList.remove('open');
        });
    </script>
</body>

</html>