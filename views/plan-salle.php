<?php
/**
 * ============================================
 * PLAN DE SALLE - VIVACITÉ GRILL
 * ============================================
 * Gestion visuelle du plan de salle
 * Accessible par : Admin, Manager, Serveur
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

// Vérifier l'authentification et le rôle
initAdminPage(['admin', 'manager', 'serveur']);

// Récupérer l'utilisateur connecté
$currentUser = getCurrentUser();

// Charger les fichiers de modèle avant de traiter les requêtes AJAX
require_once __DIR__ . '/../models/select/select-plan-salle.php';
require_once __DIR__ . '/../models/traitement/plan-salle-post.php';

// ============================================
// API ENDPOINT POUR LES REQUÊTES AJAX
// ============================================
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    header('Content-Type: application/json');
    session_write_close();
    
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    
    try {
        switch ($action) {
            case 'getPlanSalle':
                echo json_encode(getPlanSalleData());
                break;
                
            case 'getSalles':
                echo json_encode(getSalles());
                break;
                
            case 'getTables':
                $salleId = $_POST['salle_id'] ?? null;
                echo json_encode(getTables($salleId));
                break;
                
            case 'createSalle':
                $data = json_decode($_POST['data'] ?? '[]', true);
                echo json_encode(createSalle($data));
                break;
                
            case 'updateSalle':
                $id = $_POST['id'] ?? null;
                $data = json_decode($_POST['data'] ?? '[]', true);
                echo json_encode(updateSalle($id, $data));
                break;
                
            case 'deleteSalle':
                $id = $_POST['id'] ?? null;
                echo json_encode(deleteSalle($id));
                break;
                
            case 'createTable':
                $data = json_decode($_POST['data'] ?? '[]', true);
                echo json_encode(createTable($data));
                break;
                
            case 'updateTable':
                $id = $_POST['id'] ?? null;
                $data = json_decode($_POST['data'] ?? '[]', true);
                echo json_encode(updateTable($id, $data));
                break;
                
            case 'deleteTable':
                $id = $_POST['id'] ?? null;
                echo json_encode(deleteTable($id));
                break;
                
            case 'updateTablePosition':
                $id = $_POST['id'] ?? null;
                $x = $_POST['x'] ?? 0;
                $y = $_POST['y'] ?? 0;
                echo json_encode(updateTablePosition($id, $x, $y));
                break;
                
            case 'changeTableStatus':
                $id = $_POST['id'] ?? null;
                $statut = $_POST['statut'] ?? 'libre';
                echo json_encode(changeTableStatus($id, $statut));
                break;
                
            case 'getCommandesActives':
                $tableId = $_POST['table_id'] ?? null;
                echo json_encode(getCommandesActives($tableId));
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
// AFFICHAGE DE LA PAGE HTML
// ============================================
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vivacité Grill - Plan de Salle</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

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
            --table-libre: #22c55e;
            --table-occupee: #ef4444;
            --table-reservee: #f59e0b;
            --table-maintenance: #6b7280;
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

        /* ===== SIDEBAR (styles existants) ===== */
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
            transition: transform 0.3s ease;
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
            background: rgba(255,255,255,0.08);
            color: #ffffff;
            cursor: pointer;
            align-items: center;
            justify-content: center;
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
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
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: opacity 0.2s ease;
        }

        .new-chat-btn:hover {
            opacity: 0.92;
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

        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 16px;
            margin: 2px 8px;
            border-radius: 6px;
            color: rgba(255,255,255,0.7);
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
            border-top: 1px solid rgba(255,255,255,0.05);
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
            display: flex;
            align-items: center;
            gap: 12px;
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
            border-color: var(--gold);
            color: var(--gold);
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 0.8rem;
        }

        .main-body {
            flex: 1;
            overflow-y: auto;
            padding: 24px;
        }

        /* ===== STATS BAR ===== */
        .stats-bar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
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
            font-size: 1.1rem;
        }

        .stat-icon.green { background: rgba(34, 197, 94, 0.1); color: var(--success); }
        .stat-icon.red { background: rgba(239, 68, 68, 0.1); color: var(--danger); }
        .stat-icon.yellow { background: rgba(245, 158, 11, 0.1); color: var(--warning); }
        .stat-icon.blue { background: rgba(59, 130, 246, 0.1); color: var(--info); }

        .stat-info h4 {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-bottom: 2px;
        }

        .stat-info p {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-primary);
        }

        /* ===== SALLE SELECTOR ===== */
        .salle-selector {
            display: flex;
            gap: 8px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }

        .salle-btn {
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            border: 1px solid var(--border);
            background: var(--card-bg);
            color: var(--text-secondary);
            font-family: inherit;
        }

        .salle-btn:hover {
            border-color: var(--gold);
            color: var(--gold);
        }

        .salle-btn.active {
            background: var(--gold);
            color: var(--sidebar-bg);
            border-color: var(--gold);
        }

        /* ===== PLAN DE SALLE ===== */
        .plan-container {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 12px;
            min-height: 500px;
            position: relative;
            overflow: hidden;
        }

        .plan-header {
            padding: 16px 20px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .plan-title {
            font-size: 1.1rem;
            font-weight: 600;
        }

        .plan-subtitle {
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        .plan-actions {
            display: flex;
            gap: 8px;
        }

        .plan-grid {
            padding: 20px;
            min-height: 400px;
            position: relative;
            background-image: 
                radial-gradient(circle, var(--border) 1px, transparent 1px);
            background-size: 20px 20px;
        }

        /* ===== TABLE ITEM ===== */
        .table-item {
            width: 80px;
            height: 80px;
            border-radius: 12px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
            position: absolute;
            user-select: none;
            border: 2px solid transparent;
            font-weight: 600;
            gap: 4px;
        }

        .table-item:hover {
            transform: scale(1.05);
            box-shadow: var(--shadow-lg);
            z-index: 10;
        }

        .table-item.dragging {
            opacity: 0.7;
            cursor: move;
        }

        .table-libre {
            background: rgba(34, 197, 94, 0.1);
            border-color: var(--success);
            color: var(--success);
        }

        .table-occupee {
            background: rgba(239, 68, 68, 0.1);
            border-color: var(--danger);
            color: var(--danger);
        }

        .table-reservee {
            background: rgba(245, 158, 11, 0.1);
            border-color: var(--warning);
            color: var(--warning);
        }

        .table-maintenance {
            background: rgba(107, 114, 128, 0.1);
            border-color: var(--text-muted);
            color: var(--text-muted);
        }

        .table-number {
            font-size: 0.9rem;
            font-weight: 700;
        }

        .table-capacity {
            font-size: 0.7rem;
            opacity: 0.8;
        }

        .table-status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            position: absolute;
            top: 8px;
            right: 8px;
        }

        .dot-libre { background: var(--success); }
        .dot-occupee { background: var(--danger); animation: pulse 2s infinite; }
        .dot-reservee { background: var(--warning); }
        .dot-maintenance { background: var(--text-muted); }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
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
            animation: fadeIn 0.2s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideIn {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .modal {
            background: var(--card-bg);
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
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

        /* ===== TOOLTIP ===== */
        .table-tooltip {
            display: none;
            position: absolute;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 12px;
            box-shadow: var(--shadow-lg);
            z-index: 100;
            min-width: 200px;
            pointer-events: none;
        }

        .table-tooltip.active {
            display: block;
        }

        .tooltip-header {
            font-weight: 600;
            margin-bottom: 8px;
            padding-bottom: 8px;
            border-bottom: 1px solid var(--border);
        }

        .tooltip-info {
            font-size: 0.85rem;
            color: var(--text-secondary);
        }

        .tooltip-actions {
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px solid var(--border);
            display: flex;
            gap: 4px;
        }

        /* ===== TOASTS ===== */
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
            padding: 12px 20px;
            border-radius: 8px;
            color: white;
            font-size: 0.9rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: var(--shadow-lg);
            animation: slideInRight 0.3s ease, fadeOut 0.3s ease 2.7s forwards;
            max-width: 400px;
        }

        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @keyframes fadeOut {
            from { opacity: 1; }
            to { opacity: 0; }
        }

        .toast-success { background: var(--success); }
        .toast-error { background: var(--danger); }
        .toast-warning { background: var(--warning); }
        .toast-info { background: var(--info); }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1024px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .sidebar-close { display: flex; }
            .main { margin-left: 0; }
            .main-body { padding: 16px; }
            .menu-toggle { display: inline-flex; }
            .table-item { width: 60px; height: 60px; font-size: 0.8rem; }
        }

        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(0,0,0,0.2); border-radius: 3px; }
    </style>
</head>
<body>
    <!-- TOAST CONTAINER -->
    <div class="toast-container" id="toastContainer"></div>

    <!-- SIDEBAR -->
    <?php include __DIR__ . '/aside.php'; ?>

    <!-- MAIN CONTENT -->
    <main class="main">
        <header class="main-header">
            <div class="header-title">
                <i class="fas fa-map-marked-alt" style="color: var(--gold);"></i>
                Plan de Salle
            </div>
            <div class="header-actions">
                <button class="menu-toggle" id="menuToggle" title="Menu">
                    <i class="fas fa-bars"></i>
                </button>
                <button class="btn btn-secondary btn-sm" id="btnAddSalle" onclick="openSalleModal()">
                    <i class="fas fa-plus"></i> Nouvelle salle
                </button>
                <button class="btn btn-primary btn-sm" id="btnAddTable" onclick="openTableModal()">
                    <i class="fas fa-plus"></i> Nouvelle table
                </button>
                <button class="theme-toggle" id="themeToggle" title="Thème">
                    <i class="fas fa-moon"></i>
                </button>
                <a href="../models/logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>
        </header>

        <div class="main-body">
            <!-- STATS BAR -->
            <div class="stats-bar" id="statsBar">
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fas fa-door-open"></i></div>
                    <div class="stat-info">
                        <h4>Total Tables</h4>
                        <p id="statTotal">0</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-info">
                        <h4>Libres</h4>
                        <p id="statLibres">0</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon red"><i class="fas fa-users"></i></div>
                    <div class="stat-info">
                        <h4>Occupées</h4>
                        <p id="statOccupees">0</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon yellow"><i class="fas fa-clock"></i></div>
                    <div class="stat-info">
                        <h4>Réservées</h4>
                        <p id="statReservees">0</p>
                    </div>
                </div>
            </div>

            <!-- SALLE SELECTOR -->
            <div class="salle-selector" id="salleSelector">
                <!-- Dynamique -->
            </div>

            <!-- PLAN DE SALLE -->
            <div class="plan-container">
                <div class="plan-header">
                    <div>
                        <div class="plan-title" id="planTitle">Sélectionnez une salle</div>
                        <div class="plan-subtitle" id="planSubtitle"></div>
                    </div>
                    <div class="plan-actions">
                        <button class="btn btn-secondary btn-sm" onclick="toggleEditMode()">
                            <i class="fas fa-arrows-alt"></i> <span id="editModeText">Mode édition</span>
                        </button>
                        <button class="btn btn-secondary btn-sm" onclick="resetPositions()">
                            <i class="fas fa-undo"></i> Réinitialiser
                        </button>
                    </div>
                </div>
                <div class="plan-grid" id="planGrid">
                    <div style="text-align: center; padding: 60px; color: var(--text-muted);">
                        <i class="fas fa-hand-pointer" style="font-size: 2rem; margin-bottom: 12px; display: block;"></i>
                        <p>Sélectionnez une salle pour afficher son plan</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- MODAL SALLE -->
    <div class="modal-overlay" id="salleModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title" id="salleModalTitle">Ajouter une salle</h3>
                <button class="modal-close" onclick="closeSalleModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body" id="salleModalBody"></div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeSalleModal()">Annuler</button>
                <button class="btn btn-primary" onclick="submitSalleForm()">
                    <i class="fas fa-save"></i> Enregistrer
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL TABLE -->
    <div class="modal-overlay" id="tableModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title" id="tableModalTitle">Ajouter une table</h3>
                <button class="modal-close" onclick="closeTableModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body" id="tableModalBody"></div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeTableModal()">Annuler</button>
                <button class="btn btn-danger" id="btnDeleteTable" style="display:none;" onclick="deleteCurrentTable()">
                    <i class="fas fa-trash"></i> Supprimer
                </button>
                <button class="btn btn-primary" onclick="submitTableForm()">
                    <i class="fas fa-save"></i> Enregistrer
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL COMMANDE RAPIDE -->
    <div class="modal-overlay" id="commandeModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title" id="commandeModalTitle">Table <span id="commandeTableNum"></span></h3>
                <button class="modal-close" onclick="closeCommandeModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body" id="commandeModalBody"></div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="changeTableStatusDirect('libre')">
                    <i class="fas fa-check"></i> Libérer
                </button>
                <button class="btn btn-secondary" onclick="changeTableStatusDirect('reservee')">
                    <i class="fas fa-clock"></i> Réserver
                </button>
                <button class="btn btn-secondary" onclick="changeTableStatusDirect('maintenance')">
                    <i class="fas fa-tools"></i> Maintenance
                </button>
                <button class="btn btn-primary" onclick="viewCommande()">
                    <i class="fas fa-eye"></i> Voir commande
                </button>
            </div>
        </div>
    </div>

    <script>
        // ============================================
        // ÉTAT GLOBAL
        // ============================================
        const APP = {
            salles: [],
            tables: {},
            currentSalleId: null,
            editMode: false,
            editingSalleId: null,
            editingTableId: null,
            currentTableId: null,
            dragItem: null,
            dragOffset: { x: 0, y: 0 },
            isDragging: false
        };

        // ============================================
        // API CLIENT
        // ============================================
        async function apiCall(params) {
            try {
                const formData = new URLSearchParams();
                Object.entries(params).forEach(([key, value]) => {
                    formData.append(key, value);
                });

                const response = await fetch('plan-salle.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });

                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                return await response.json();
            } catch (error) {
                console.error('API Error:', error);
                return { success: false, message: 'Erreur de connexion' };
            }
        }

        async function loadPlanSalle() {
            const result = await apiCall({ action: 'getPlanSalle' });
            
            if (result.success) {
                APP.salles = result.salles;
                APP.tables = result.tables;
                
                renderSalleSelector();
                updateStats();
                
                // Resélectionner la salle courante si elle existe
                if (APP.currentSalleId && APP.salles.find(s => s.id == APP.currentSalleId)) {
                    selectSalle(APP.currentSalleId, false);
                } else if (APP.salles.length > 0) {
                    selectSalle(APP.salles[0].id, false);
                }
            } else {
                showToast('error', result.message || 'Erreur lors du chargement');
            }
        }

        // ============================================
        // STATISTIQUES
        // ============================================
        function updateStats() {
            let total = 0, libres = 0, occupees = 0, reservees = 0;
            
            Object.values(APP.tables).forEach(tables => {
                tables.forEach(table => {
                    total++;
                    if (table.statut === 'libre') libres++;
                    if (table.statut === 'occupee') occupees++;
                    if (table.statut === 'reservee') reservees++;
                });
            });
            
            document.getElementById('statTotal').textContent = total;
            document.getElementById('statLibres').textContent = libres;
            document.getElementById('statOccupees').textContent = occupees;
            document.getElementById('statReservees').textContent = reservees;
        }

        // ============================================
        // SÉLECTEUR DE SALLE
        // ============================================
        function renderSalleSelector() {
            const container = document.getElementById('salleSelector');
            
            if (APP.salles.length === 0) {
                container.innerHTML = '<p style="color: var(--text-muted);">Aucune salle</p>';
                return;
            }
            
            container.innerHTML = APP.salles.map(salle => `
                <button class="salle-btn ${salle.id == APP.currentSalleId ? 'active' : ''}" 
                        onclick="selectSalle(${salle.id})"
                        oncontextmenu="event.preventDefault(); openSalleModal(${salle.id})">
                    <i class="fas fa-${getSalleIcon(salle.type)}"></i>
                    ${escapeHtml(salle.nom)}
                    <span style="font-size: 0.75rem; opacity: 0.7;">
                        (${salle.nb_tables || 0} tables)
                    </span>
                </button>
            `).join('');
        }

        function getSalleIcon(type) {
            switch(type) {
                case 'terrasse': return 'sun';
                case 'privatif': return 'lock';
                default: return 'door-open';
            }
        }

        function selectSalle(salleId, scroll = true) {
            APP.currentSalleId = salleId;
            document.querySelectorAll('.salle-btn').forEach(btn => {
                btn.classList.toggle('active', btn.textContent.includes(
                    APP.salles.find(s => s.id == salleId)?.nom || ''
                ));
            });
            
            const salle = APP.salles.find(s => s.id == salleId);
            if (salle) {
                document.getElementById('planTitle').textContent = salle.nom;
                document.getElementById('planSubtitle').textContent = 
                    `${salle.type} · Capacité: ${salle.capacite} personnes · ${salle.nb_tables || 0} tables`;
            }
            
            renderPlan(salleId);
            
            if (scroll) {
                document.getElementById('planGrid').scrollIntoView({ behavior: 'smooth' });
            }
        }

        // ============================================
        // RENDU DU PLAN
        // ============================================
        function renderPlan(salleId) {
            const grid = document.getElementById('planGrid');
            const tables = APP.tables[salleId] || [];
            
            if (tables.length === 0) {
                grid.innerHTML = `
                    <div style="text-align: center; padding: 40px; color: var(--text-muted);">
                        <i class="fas fa-table" style="font-size: 2rem; margin-bottom: 12px; display: block;"></i>
                        <p>Aucune table dans cette salle</p>
                        <button class="btn btn-primary btn-sm" style="margin-top: 12px;" onclick="openTableModal()">
                            <i class="fas fa-plus"></i> Ajouter une table
                        </button>
                    </div>`;
                return;
            }
            
            // Calculer les positions si non définies
            let tablesWithPositions = tables.map((table, index) => {
                if (!table.position_x || !table.position_y) {
                    const col = index % 4;
                    const row = Math.floor(index / 4);
                    return {
                        ...table,
                        position_x: (col * 120) + 20,
                        position_y: (row * 120) + 20
                    };
                }
                return table;
            });
            
            grid.innerHTML = tablesWithPositions.map(table => `
                <div class="table-item table-${table.statut} ${APP.editMode ? 'draggable' : ''}"
                     id="table-${table.id}"
                     style="left: ${table.position_x}px; top: ${table.position_y}px;"
                     onclick="handleTableClick(event, ${table.id})"
                     onmousedown="startDrag(event, ${table.id})"
                     oncontextmenu="event.preventDefault(); showTableContextMenu(event, ${table.id})"
                     data-table-id="${table.id}"
                     ${APP.editMode ? 'draggable="true"' : ''}>
                    <span class="table-status-dot dot-${table.statut}"></span>
                    <span class="table-number">${escapeHtml(table.numero)}</span>
                    <span class="table-capacity">${table.capacite} pers.</span>
                </div>
            `).join('');
            
            // Ajouter les tooltips
            tablesWithPositions.forEach(table => {
                const tooltip = document.createElement('div');
                tooltip.className = 'table-tooltip';
                tooltip.id = `tooltip-${table.id}`;
                tooltip.innerHTML = `
                    <div class="tooltip-header">
                        Table ${escapeHtml(table.numero)} - ${table.capacite} pers.
                    </div>
                    <div class="tooltip-info">
                        Statut: <strong>${capitalize(table.statut)}</strong><br>
                        ${table.commande_id ? `
                            <div style="margin-top: 4px; color: var(--gold);">
                                Commande: ${escapeHtml(table.numero_commande)}<br>
                                ${formatMoney(table.montant_total)}
                            </div>
                        ` : ''}
                    </div>
                `;
                grid.appendChild(tooltip);
            });
        }

        // ============================================
        // INTERACTIONS AVEC LES TABLES
        // ============================================
        function handleTableClick(event, tableId) {
            if (APP.isDragging) {
                APP.isDragging = false;
                return;
            }
            
            const table = findTable(tableId);
            if (!table) return;
            
            if (APP.editMode) {
                openTableModal(tableId);
            } else if (table.commande_id) {
                openCommandeModal(tableId, table);
            } else {
                // Cycle des statuts
                const statusCycle = ['libre', 'occupee', 'reservee', 'maintenance'];
                const currentIndex = statusCycle.indexOf(table.statut);
                const nextStatus = statusCycle[(currentIndex + 1) % statusCycle.length];
                changeTableStatus(tableId, nextStatus);
            }
        }

        function showTableContextMenu(event, tableId) {
            const table = findTable(tableId);
            if (!table) return;
            
            APP.currentTableId = tableId;
            openCommandeModal(tableId, table);
        }

        function findTable(tableId) {
            for (const salleId in APP.tables) {
                const table = APP.tables[salleId].find(t => t.id == tableId);
                if (table) return table;
            }
            return null;
        }

        // ============================================
        // DRAG & DROP
        // ============================================
        function startDrag(event, tableId) {
            if (!APP.editMode) return;
            
            APP.dragItem = document.getElementById(`table-${tableId}`);
            if (!APP.dragItem) return;
            
            APP.dragItem.classList.add('dragging');
            
            const rect = APP.dragItem.getBoundingClientRect();
            APP.dragOffset = {
                x: event.clientX - rect.left,
                y: event.clientY - rect.top
            };
            
            document.addEventListener('mousemove', onDrag);
            document.addEventListener('mouseup', stopDrag);
        }

        function onDrag(event) {
            if (!APP.dragItem) return;
            
            APP.isDragging = true;
            
            const grid = document.getElementById('planGrid');
            const gridRect = grid.getBoundingClientRect();
            
            let x = event.clientX - gridRect.left - APP.dragOffset.x;
            let y = event.clientY - gridRect.top - APP.dragOffset.y;
            
            // Limites
            x = Math.max(0, Math.min(x, gridRect.width - 80));
            y = Math.max(0, Math.min(y, gridRect.height - 80));
            
            APP.dragItem.style.left = x + 'px';
            APP.dragItem.style.top = y + 'px';
        }

        function stopDrag() {
            if (!APP.dragItem) return;
            
            APP.dragItem.classList.remove('dragging');
            
            const tableId = APP.dragItem.dataset.tableId;
            const x = parseInt(APP.dragItem.style.left);
            const y = parseInt(APP.dragItem.style.top);
            
            if (tableId && !isNaN(x) && !isNaN(y)) {
                updateTablePosition(tableId, x, y);
            }
            
            APP.dragItem = null;
            document.removeEventListener('mousemove', onDrag);
            document.removeEventListener('mouseup', stopDrag);
            
            setTimeout(() => { APP.isDragging = false; }, 100);
        }

        async function updateTablePosition(tableId, x, y) {
            await apiCall({
                action: 'updateTablePosition',
                id: tableId,
                x: x,
                y: y
            });
            
            // Mettre à jour localement
            for (const salleId in APP.tables) {
                const table = APP.tables[salleId].find(t => t.id == tableId);
                if (table) {
                    table.position_x = x;
                    table.position_y = y;
                    break;
                }
            }
        }

        function resetPositions() {
            if (!APP.currentSalleId) return;
            if (!confirm('Réinitialiser les positions des tables ?')) return;
            
            const tables = APP.tables[APP.currentSalleId] || [];
            tables.forEach((table, index) => {
                const col = index % 4;
                const row = Math.floor(index / 4);
                const x = (col * 120) + 20;
                const y = (row * 120) + 20;
                updateTablePosition(table.id, x, y);
            });
            
            loadPlanSalle();
        }

        // ============================================
        // MODE ÉDITION
        // ============================================
        function toggleEditMode() {
            APP.editMode = !APP.editMode;
            document.getElementById('editModeText').textContent = 
                APP.editMode ? 'Mode normal' : 'Mode édition';
            
            document.querySelectorAll('.table-item').forEach(item => {
                if (APP.editMode) {
                    item.classList.add('draggable');
                    item.style.cursor = 'move';
                } else {
                    item.classList.remove('draggable');
                    item.style.cursor = 'pointer';
                }
            });
            
            showToast('info', APP.editMode ? 'Mode édition activé - Vous pouvez déplacer les tables' : 'Mode normal activé');
        }

        // ============================================
        // MODALE SALLE
        // ============================================
        function openSalleModal(id = null) {
            APP.editingSalleId = id;
            const modal = document.getElementById('salleModal');
            const title = document.getElementById('salleModalTitle');
            
            let salle = null;
            if (id) {
                salle = APP.salles.find(s => s.id == id);
                title.textContent = 'Modifier la salle';
            } else {
                title.textContent = 'Ajouter une salle';
            }
            
            document.getElementById('salleModalBody').innerHTML = `
                <div class="form-group">
                    <label>Nom de la salle *</label>
                    <input type="text" class="form-control" id="salleNom" value="${escapeHtml(salle?.nom || '')}" required>
                </div>
                <div class="form-group">
                    <label>Capacité *</label>
                    <input type="number" class="form-control" id="salleCapacite" value="${salle?.capacite || 30}" min="1" required>
                </div>
                <div class="form-group">
                    <label>Type</label>
                    <select class="form-control" id="salleType">
                        <option value="interieur" ${salle?.type === 'interieur' ? 'selected' : ''}>Intérieur</option>
                        <option value="terrasse" ${salle?.type === 'terrasse' ? 'selected' : ''}>Terrasse</option>
                        <option value="privatif" ${salle?.type === 'privatif' ? 'selected' : ''}>Privatif</option>
                    </select>
                </div>
            `;
            
            modal.classList.add('active');
        }

        function closeSalleModal() {
            document.getElementById('salleModal').classList.remove('active');
            APP.editingSalleId = null;
        }

        async function submitSalleForm() {
            const nom = document.getElementById('salleNom').value.trim();
            const capacite = document.getElementById('salleCapacite').value;
            const type = document.getElementById('salleType').value;
            
            if (!nom || !capacite) {
                showToast('error', 'Veuillez remplir tous les champs obligatoires');
                return;
            }
            
            const data = { nom, capacite, type };
            const action = APP.editingSalleId ? 'updateSalle' : 'createSalle';
            const id = APP.editingSalleId;
            
            const result = await apiCall({ action, id, data: JSON.stringify(data) });
            
            if (result.success) {
                closeSalleModal();
                loadPlanSalle();
                showToast('success', result.message);
            } else {
                showToast('error', result.message);
            }
        }

        // ============================================
        // MODALE TABLE
        // ============================================
        async function openTableModal(id = null) {
            APP.editingTableId = id;
            const modal = document.getElementById('tableModal');
            const title = document.getElementById('tableModalTitle');
            const btnDelete = document.getElementById('btnDeleteTable');
            
            let table = null;
            if (id) {
                table = findTable(id);
                title.textContent = 'Modifier la table';
                btnDelete.style.display = 'inline-flex';
            } else {
                title.textContent = 'Ajouter une table';
                btnDelete.style.display = 'none';
            }
            
            // Récupérer les salles si pas encore chargées
            if (APP.salles.length === 0) {
                const result = await apiCall({ action: 'getSalles' });
                if (result.success) {
                    APP.salles = result.salles;
                }
            }
            
            document.getElementById('tableModalBody').innerHTML = `
                <div class="form-group">
                    <label>Salle *</label>
                    <select class="form-control" id="tableSalleId" required>
                        ${APP.salles.map(s => `
                            <option value="${s.id}" ${table?.salle_id == s.id || (!table && s.id == APP.currentSalleId) ? 'selected' : ''}>
                                ${escapeHtml(s.nom)}
                            </option>
                        `).join('')}
                    </select>
                </div>
                <div class="form-group">
                    <label>Numéro *</label>
                    <input type="text" class="form-control" id="tableNumero" value="${escapeHtml(table?.numero || '')}" required>
                </div>
                <div class="form-group">
                    <label>Capacité (personnes) *</label>
                    <input type="number" class="form-control" id="tableCapacite" value="${table?.capacite || 4}" min="1" max="20" required>
                </div>
                <div class="form-group">
                    <label>Statut</label>
                    <select class="form-control" id="tableStatut">
                        <option value="libre" ${table?.statut === 'libre' ? 'selected' : ''}>Libre</option>
                        <option value="occupee" ${table?.statut === 'occupee' ? 'selected' : ''}>Occupée</option>
                        <option value="reservee" ${table?.statut === 'reservee' ? 'selected' : ''}>Réservée</option>
                        <option value="maintenance" ${table?.statut === 'maintenance' ? 'selected' : ''}>Maintenance</option>
                    </select>
                </div>
            `;
            
            modal.classList.add('active');
        }

        function closeTableModal() {
            document.getElementById('tableModal').classList.remove('active');
            APP.editingTableId = null;
        }

        async function submitTableForm() {
            const salle_id = document.getElementById('tableSalleId').value;
            const numero = document.getElementById('tableNumero').value.trim();
            const capacite = document.getElementById('tableCapacite').value;
            const statut = document.getElementById('tableStatut').value;
            
            if (!salle_id || !numero || !capacite) {
                showToast('error', 'Veuillez remplir tous les champs obligatoires');
                return;
            }
            
            const data = { salle_id, numero, capacite, statut };
            const action = APP.editingTableId ? 'updateTable' : 'createTable';
            const id = APP.editingTableId;
            
            const result = await apiCall({ action, id, data: JSON.stringify(data) });
            
            if (result.success) {
                closeTableModal();
                loadPlanSalle();
                showToast('success', result.message);
            } else {
                showToast('error', result.message);
            }
        }

        async function deleteCurrentTable() {
            if (!APP.editingTableId) return;
            if (!confirm('Supprimer cette table ?')) return;
            
            const result = await apiCall({ action: 'deleteTable', id: APP.editingTableId });
            
            if (result.success) {
                closeTableModal();
                loadPlanSalle();
                showToast('success', result.message);
            } else {
                showToast('error', result.message);
            }
        }

        async function changeTableStatus(tableId, statut) {
            const result = await apiCall({ action: 'changeTableStatus', id: tableId, statut });
            
            if (result.success) {
                loadPlanSalle();
                // Animation de feedback
                const element = document.getElementById(`table-${tableId}`);
                if (element) {
                    element.style.transform = 'scale(1.1)';
                    setTimeout(() => { element.style.transform = ''; }, 200);
                }
            } else {
                showToast('error', result.message);
            }
        }

        // ============================================
        // MODALE COMMANDE RAPIDE
        // ============================================
        function openCommandeModal(tableId, table) {
            APP.currentTableId = tableId;
            
            document.getElementById('commandeTableNum').textContent = 
                `${escapeHtml(table.numero)} (${table.capacite} pers.)`;
            
            const body = document.getElementById('commandeModalBody');
            
            if (table.commande_id) {
                body.innerHTML = `
                    <div class="alert" style="background: rgba(212, 175, 55, 0.1); border: 1px solid var(--gold); color: var(--gold);">
                        <i class="fas fa-receipt"></i>
                        <strong>Commande active</strong><br>
                        ${escapeHtml(table.numero_commande)}<br>
                        Montant: ${formatMoney(table.montant_total)}<br>
                        Statut: ${capitalize(table.commande_statut)}
                    </div>
                `;
            } else {
                body.innerHTML = `
                    <div style="text-align: center; padding: 20px; color: var(--text-muted);">
                        <i class="fas fa-utensils" style="font-size: 2rem; margin-bottom: 8px; display: block;"></i>
                        <p>Aucune commande active sur cette table</p>
                    </div>
                `;
            }
            
            document.getElementById('commandeModal').classList.add('active');
        }

        function closeCommandeModal() {
            document.getElementById('commandeModal').classList.remove('active');
        }

        async function changeTableStatusDirect(statut) {
            if (!APP.currentTableId) return;
            await changeTableStatus(APP.currentTableId, statut);
            closeCommandeModal();
        }

        function viewCommande() {
            const table = findTable(APP.currentTableId);
            if (table?.commande_id) {
                window.location.href = `commandes.php?id=${table.commande_id}`;
            }
        }

        // ============================================
        // TOASTS
        // ============================================
        function showToast(type, message) {
            const container = document.getElementById('toastContainer');
            const icons = {
                success: 'fa-check-circle',
                error: 'fa-times-circle',
                warning: 'fa-exclamation-triangle',
                info: 'fa-info-circle'
            };
            
            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;
            toast.innerHTML = `<i class="fas ${icons[type] || icons.info}"></i> ${escapeHtml(message)}`;
            
            container.appendChild(toast);
            setTimeout(() => toast.remove(), 3000);
        }

        // ============================================
        // UTILITAIRES
        // ============================================
        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function capitalize(str) {
            if (!str) return '';
            return str.charAt(0).toUpperCase() + str.slice(1);
        }

        function formatMoney(amount) {
            return new Intl.NumberFormat('fr-FR', {
                style: 'currency',
                currency: 'XOF',
                minimumFractionDigits: 0
            }).format(amount);
        }

        function initMobileMenu() {
            const menuToggle = document.getElementById('menuToggle');
            const sidebarClose = document.getElementById('sidebarClose');
            const sidebar = document.querySelector('.sidebar');

            if (menuToggle && sidebar) {
                menuToggle.addEventListener('click', () => {
                    sidebar.classList.add('open');
                });
            }

            if (sidebarClose && sidebar) {
                sidebarClose.addEventListener('click', () => {
                    sidebar.classList.remove('open');
                });
            }
        }

        // ============================================
        // THÈME
        // ============================================
        function initTheme() {
            const themeToggle = document.getElementById('themeToggle');
            const savedTheme = localStorage.getItem('vivaciteTheme');
            
            function applyTheme(theme) {
                document.body.classList.toggle('dark', theme === 'dark');
                const icon = themeToggle.querySelector('i');
                icon.className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
                localStorage.setItem('vivaciteTheme', theme);
            }
            
            applyTheme(savedTheme === 'dark' ? 'dark' : 'light');
            themeToggle.addEventListener('click', () => {
                applyTheme(document.body.classList.contains('dark') ? 'light' : 'dark');
            });
        }

        // ============================================
        // INITIALISATION
        // ============================================
        document.addEventListener('DOMContentLoaded', async () => {
            initTheme();
            initMobileMenu();
            
            // Charger les données
            await loadPlanSalle();
            
            // Fermeture des modales au clic sur l'overlay
            ['salleModal', 'tableModal', 'commandeModal'].forEach(id => {
                document.getElementById(id).addEventListener('click', (e) => {
                    if (e.target === e.currentTarget) {
                        if (id === 'salleModal') closeSalleModal();
                        if (id === 'tableModal') closeTableModal();
                        if (id === 'commandeModal') closeCommandeModal();
                    }
                });
            });
            
            // Raccourcis clavier
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeSalleModal();
                    closeTableModal();
                    closeCommandeModal();
                }
                if (e.ctrlKey && e.key === 'e') {
                    e.preventDefault();
                    toggleEditMode();
                }
            });
            
            // Actualisation automatique toutes les 30 secondes
            setInterval(loadPlanSalle, 30000);
        });
    </script>
</body>
</html>