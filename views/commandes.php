<?php

/**
 * ============================================
 * GESTION DES COMMANDES - VIVACITÉ GRILL
 * ============================================
 * Statuts simplifiés : en_attente, confirmee, assignee, livree, annulee
 * Accessible par : Admin, Manager, Serveur
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

initAdminPage(['admin', 'manager', 'serveur']);

$currentUser = getCurrentUser();

// ============================================
// API ENDPOINT POUR LES REQUÊTES AJAX
// ============================================
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    header('Content-Type: application/json; charset=utf-8');
    session_write_close();

    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    $id = $_POST['id'] ?? $_GET['id'] ?? null;
    $search = $_POST['search'] ?? $_GET['search'] ?? '';
    $page = max(1, (int)($_POST['page'] ?? $_GET['page'] ?? 1));
    $perPage = (int)($_POST['perPage'] ?? $_GET['perPage'] ?? 15);
    $statutFilter = $_POST['statut'] ?? $_GET['statut'] ?? '';
    $dateFrom = $_POST['date_from'] ?? $_GET['date_from'] ?? '';
    $dateTo = $_POST['date_to'] ?? $_GET['date_to'] ?? '';

    try {
        switch ($action) {
            case 'getSectionData':
                require_once __DIR__ . '/../models/select/select-commandes.php';
                $result = getCommandesData($search, $page, $perPage, $statutFilter, '', $dateFrom, $dateTo);
                echo json_encode($result, JSON_UNESCAPED_UNICODE);
                break;

            case 'getCommande':
                require_once __DIR__ . '/../models/select/select-commandes.php';
                $result = getCommandeById($id);
                echo json_encode($result, JSON_UNESCAPED_UNICODE);
                break;

            case 'getStats':
                require_once __DIR__ . '/../models/select/select-commandes.php';
                $result = getStatsCommandes();
                echo json_encode($result, JSON_UNESCAPED_UNICODE);
                break;

            case 'changeStatut':
                $statut = $_POST['statut'] ?? '';
                $result = changeStatutCommande($id, $statut);
                echo json_encode($result, JSON_UNESCAPED_UNICODE);
                break;

            case 'addPaiement':
                $montant = (float)($_POST['montant'] ?? 0);
                $mode = $_POST['mode_paiement'] ?? 'especes';
                $result = addPaiementCommande($id, $montant, $mode);
                echo json_encode($result, JSON_UNESCAPED_UNICODE);
                break;

            case 'delete':
                $result = deleteCommandeById($id);
                echo json_encode($result, JSON_UNESCAPED_UNICODE);
                break;

            default:
                throw new Exception('Action non reconnue : ' . $action);
        }
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

// ============================================
// TRAITEMENT POST
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'change_statut':
            $result = changeStatutCommande($_POST['id'] ?? null, $_POST['statut'] ?? '');
            break;
        case 'add_paiement':
            $result = addPaiementCommande($_POST['id'] ?? null, (float)($_POST['montant'] ?? 0), $_POST['mode_paiement'] ?? 'especes');
            break;
        case 'delete_commande':
            $result = deleteCommandeById($_POST['id'] ?? null);
            break;
        default:
            $result = ['success' => false, 'message' => 'Action non reconnue'];
    }

    if ($result['success']) {
        $_SESSION['toast_success'] = $result['message'];
    } else {
        $_SESSION['toast_error'] = $result['message'];
    }

    header('Location: commandes.php');
    exit;
}

// ============================================
// FONCTIONS DE TRAITEMENT - ADAPTÉES AUX 5 STATUTS
// ============================================

function changeStatutCommande($id, $statut)
{
    global $pdo;

    $allowed = ['en_attente', 'confirmee', 'assignee', 'livree', 'annulee'];

    if (!$id || !in_array($statut, $allowed)) {
        return ['success' => false, 'message' => 'Paramètres invalides'];
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT * FROM commandes WHERE id = :id AND `delete` = 0");
        $stmt->execute([':id' => $id]);
        $commande = $stmt->fetch();

        if (!$commande) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Commande non trouvée'];
        }

        $stmt = $pdo->prepare("UPDATE commandes SET statut = :statut, date_modification = NOW() WHERE id = :id");
        $stmt->execute([':statut' => $statut, ':id' => $id]);

        if ($statut === 'livree') {
            if ($commande['table_id']) {
                $stmt = $pdo->prepare("UPDATE tables SET statut = 'libre' WHERE id = :id");
                $stmt->execute([':id' => $commande['table_id']]);
            }
            if ($commande['client_id']) {
                $stmt = $pdo->prepare("UPDATE clients SET date_derniere_visite = NOW() WHERE id = :id");
                $stmt->execute([':id' => $commande['client_id']]);
            }
            $stmt = $pdo->prepare("UPDATE livraisons SET statut = 'livree', date_fin_livraison = NOW(), updated_at = NOW() WHERE commande_id = :id AND statut = 'assignee'");
            $stmt->execute([':id' => $id]);
        }

        if ($statut === 'annulee') {
            if ($commande['table_id']) {
                $stmt = $pdo->prepare("UPDATE tables SET statut = 'libre' WHERE id = :id");
                $stmt->execute([':id' => $commande['table_id']]);
            }
            $stmt = $pdo->prepare("UPDATE livraisons SET statut = 'annulee', updated_at = NOW() WHERE commande_id = :id AND statut NOT IN ('livree', 'annulee')");
            $stmt->execute([':id' => $id]);
        }

        if ($statut === 'assignee') {
            $stmt = $pdo->prepare("UPDATE livraisons SET statut = 'assignee', updated_at = NOW() WHERE commande_id = :id AND statut IN ('en_attente', 'confirmee')");
            $stmt->execute([':id' => $id]);
        }

        $pdo->commit();

        $labels = ['en_attente' => 'En attente', 'confirmee' => 'Confirmée', 'assignee' => 'Assignée', 'livree' => 'Livrée', 'annulee' => 'Annulée'];
        return ['success' => true, 'message' => 'Statut changé en : ' . ($labels[$statut] ?? $statut)];
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => 'Erreur : ' . $e->getMessage()];
    }
}

function addPaiementCommande($commandeId, $montant, $mode = 'especes')
{
    global $pdo;
    if (!$commandeId || $montant <= 0) return ['success' => false, 'message' => 'Montant invalide'];
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT c.montant_total, COALESCE(SUM(p.montant), 0) as total_paye FROM commandes c LEFT JOIN paiements_commandes p ON c.id = p.commande_id AND p.`delete` = 0 WHERE c.id = :id GROUP BY c.id");
        $stmt->execute([':id' => $commandeId]);
        $result = $stmt->fetch();
        if (!$result) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Commande non trouvée'];
        }
        $reste = $result['montant_total'] - (float)$result['total_paye'];
        if ($montant > $reste) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Le montant dépasse le reste à payer'];
        }
        $stmt = $pdo->prepare("INSERT INTO paiements_commandes (commande_id, montant) VALUES (:cid, :m)");
        $stmt->execute([':cid' => $commandeId, ':m' => $montant]);
        $stmt = $pdo->prepare("INSERT INTO caisses_transactions (type, libelle, montant, employe_id) VALUES ('recette', :l, :m, :eid)");
        $stmt->execute([':l' => 'Paiement commande #' . $commandeId, ':m' => $montant, ':eid' => $_SESSION['employe_id'] ?? null]);
        $nouveauTotal = (float)$result['total_paye'] + $montant;
        if ($nouveauTotal >= $result['montant_total']) {
            $stmt = $pdo->prepare("UPDATE commandes SET statut = 'livree' WHERE id = :id");
            $stmt->execute([':id' => $commandeId]);
        }
        $pdo->commit();
        return ['success' => true, 'message' => 'Paiement de ' . number_format($montant, 0, ',', ' ') . ' Fc enregistré'];
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => 'Erreur : ' . $e->getMessage()];
    }
}

function deleteCommandeById($id)
{
    global $pdo;
    if (!$id) return ['success' => false, 'message' => 'ID requis'];
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT statut, table_id FROM commandes WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $commande = $stmt->fetch();
        if (!$commande) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Commande non trouvée'];
        }
        if ($commande['statut'] === 'livree') {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Impossible de supprimer une commande livrée'];
        }
        $stmt = $pdo->prepare("UPDATE commandes SET `delete` = 1 WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $stmt = $pdo->prepare("UPDATE details_commandes SET `delete` = 1 WHERE commande_id = :id");
        $stmt->execute([':id' => $id]);
        if ($commande['table_id']) {
            $stmt = $pdo->prepare("UPDATE tables SET statut = 'libre' WHERE id = :id");
            $stmt->execute([':id' => $commande['table_id']]);
        }
        $pdo->commit();
        return ['success' => true, 'message' => 'Commande supprimée'];
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => 'Erreur : ' . $e->getMessage()];
    }
}

require_once __DIR__ . '/../models/select/select-commandes.php';
$stats = getStatsCommandes();
$toasts = getToasts();
if (isset($_SESSION['toast_error'])) {
    toastError($_SESSION['toast_error']);
    unset($_SESSION['toast_error']);
}
if (isset($_SESSION['toast_success'])) {
    toastSuccess($_SESSION['toast_success']);
    unset($_SESSION['toast_success']);
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vivacité Grill - Commandes</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box
        }

        :root {
            --sidebar-bg: #0a0a0a;
            --sidebar-hover: #1a1a1a;
            --gold: #d4af37;
            --gold-light: #e5c158;
            --main-bg: #f5f5f5;
            --card-bg: #fff;
            --text: #111;
            --text-secondary: #666;
            --text-muted: #999;
            --border: #e5e5e5;
            --success: #22c55e;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1)
        }

        body.dark {
            --sidebar-bg: #1a1a1a;
            --sidebar-hover: #2a2a2a;
            --main-bg: #121212;
            --card-bg: #1e1e1e;
            --text: #fff;
            --text-secondary: #ccc;
            --text-muted: #888;
            --border: #333
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--main-bg);
            color: var(--text);
            height: 100vh;
            overflow: hidden;
            display: flex
        }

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
            transition: transform .3s
        }

        .sidebar.open {
            transform: translateX(0)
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
            cursor: pointer
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05)
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px
        }

        .logo img {
            width: 40px;
            height: 40px;
            border-radius: 8px
        }

        .logo-text {
            color: var(--gold);
            font-size: 1.1rem;
            font-weight: 600
        }

        .sidebar-nav {
            flex: 1;
            overflow-y: auto;
            padding: 8px 12px
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 16px;
            margin: 2px 8px;
            border-radius: 6px;
            color: rgba(255, 255, 255, 0.7);
            font-size: .9rem;
            cursor: pointer;
            transition: all .2s;
            text-decoration: none
        }

        .nav-item:hover {
            background: var(--sidebar-hover);
            color: white
        }

        .nav-item.active {
            background: rgba(212, 175, 55, 0.15);
            color: var(--gold)
        }

        .nav-item i {
            width: 18px;
            text-align: center
        }

        .sidebar-footer {
            padding: 16px;
            border-top: 1px solid rgba(255, 255, 255, 0.05)
        }

        .user-card {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px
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
            font-weight: 700
        }

        .user-name {
            color: white;
            font-size: .9rem
        }

        .user-role {
            color: rgba(255, 255, 255, 0.5);
            font-size: .75rem
        }

        .main {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            margin-left: 260px
        }

        .main-header {
            height: 60px;
            background: var(--card-bg);
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 24px;
            flex-shrink: 0
        }

        .header-title {
            font-size: 1.1rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px
        }

        .header-actions {
            display: flex;
            gap: 10px;
            align-items: center
        }

        .menu-toggle {
            display: none;
            width: 36px;
            height: 36px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--card-bg);
            color: var(--text-secondary);
            cursor: pointer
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
            justify-content: center
        }

        .logout-btn {
            padding: 8px 14px;
            border-radius: 8px;
            border: 1px solid var(--danger);
            background: transparent;
            color: var(--danger);
            font-size: .85rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            text-decoration: none
        }

        .logout-btn:hover {
            background: var(--danger);
            color: white
        }

        .main-body {
            flex: 1;
            overflow-y: auto;
            padding: 24px
        }

        .stats-bar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
            gap: 10px;
            margin-bottom: 20px
        }

        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            transition: all .2s
        }

        .stat-card:hover {
            border-color: var(--gold)
        }

        .stat-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem
        }

        .stat-icon.orange {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning)
        }

        .stat-icon.blue {
            background: rgba(59, 130, 246, 0.1);
            color: var(--info)
        }

        .stat-icon.green {
            background: rgba(34, 197, 94, 0.1);
            color: var(--success)
        }

        .stat-icon.gold {
            background: rgba(212, 175, 55, 0.1);
            color: var(--gold)
        }

        .stat-info h4 {
            font-size: .65rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: .5px
        }

        .stat-info p {
            font-size: 1.1rem;
            font-weight: 700
        }

        .filters-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 16px;
            flex-wrap: wrap;
            align-items: center
        }

        .filter-select,
        .filter-date {
            padding: 8px 12px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: .85rem;
            background: var(--card-bg);
            color: var(--text);
            font-family: inherit;
            cursor: pointer
        }

        .search-box {
            position: relative;
            margin-left: auto
        }

        .search-box input {
            padding: 8px 12px 8px 36px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: .9rem;
            width: 240px;
            background: var(--card-bg);
            color: var(--text)
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--gold)
        }

        .search-box i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted)
        }

        .btn {
            padding: 8px 14px;
            border-radius: 8px;
            font-size: .82rem;
            font-weight: 500;
            cursor: pointer;
            transition: all .2s;
            border: 1px solid transparent;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap
        }

        .btn-primary {
            background: var(--gold);
            color: #000;
            border-color: var(--gold)
        }

        .btn-primary:hover {
            background: var(--gold-light)
        }

        .btn-success {
            background: var(--success);
            color: white;
            border-color: var(--success)
        }

        .btn-danger {
            background: var(--danger);
            color: white;
            border-color: var(--danger)
        }

        .btn-secondary {
            background: var(--card-bg);
            color: var(--text-secondary);
            border-color: var(--border)
        }

        .btn-secondary:hover {
            border-color: var(--gold);
            color: var(--gold)
        }

        .table-card {
            background: var(--card-bg);
            border-radius: 12px;
            border: 1px solid var(--border);
            overflow: hidden
        }

        .table-toolbar {
            padding: 14px 20px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center
        }

        .table-title {
            font-size: 1rem;
            font-weight: 600
        }

        .table-wrapper {
            overflow-x: auto
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px
        }

        .data-table thead th {
            padding: 10px 12px;
            text-align: left;
            font-size: .7rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            border-bottom: 1px solid var(--border);
            background: var(--main-bg);
            white-space: nowrap
        }

        .data-table tbody td {
            padding: 10px 12px;
            font-size: .82rem;
            border-bottom: 1px solid var(--border)
        }

        .data-table tbody tr {
            cursor: pointer
        }

        .data-table tbody tr:hover {
            background: rgba(212, 175, 55, 0.03)
        }

        .status-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: .7rem;
            font-weight: 600;
            display: inline-block;
            white-space: nowrap
        }

        .status-en_attente {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning)
        }

        .status-confirmee {
            background: rgba(34, 197, 94, 0.1);
            color: #15803d
        }

        .status-assignee {
            background: rgba(59, 130, 246, 0.1);
            color: var(--info)
        }

        .status-livree {
            background: rgba(34, 197, 94, 0.15);
            color: #15803d
        }

        .status-annulee {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger)
        }

        .cell-actions {
            display: flex;
            gap: 4px
        }

        .action-btn {
            width: 30px;
            height: 30px;
            border-radius: 6px;
            border: 1px solid var(--border);
            background: var(--card-bg);
            color: var(--text-secondary);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: .78rem;
            transition: all .2s
        }

        .action-btn:hover {
            border-color: var(--gold);
            color: var(--gold)
        }

        .action-btn.danger:hover {
            border-color: var(--danger);
            color: var(--danger)
        }

        .action-btn.success:hover {
            border-color: var(--success);
            color: var(--success)
        }

        .pagination-container {
            padding: 14px 20px;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px
        }

        .pagination {
            display: flex;
            gap: 4px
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
            font-family: inherit
        }

        .pagination-btn.active {
            background: var(--gold);
            color: #000;
            border-color: var(--gold);
            font-weight: 600
        }

        .pagination-btn:disabled {
            opacity: .5;
            cursor: not-allowed
        }

        .empty-state {
            padding: 40px;
            text-align: center;
            color: var(--text-muted)
        }

        .empty-state i {
            font-size: 2rem;
            margin-bottom: 12px
        }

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
            backdrop-filter: blur(4px)
        }

        .modal-overlay.active {
            display: flex
        }

        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0
            }

            to {
                transform: translateY(0);
                opacity: 1
            }
        }

        .modal {
            background: var(--card-bg);
            border-radius: 12px;
            width: 90%;
            max-width: 650px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            animation: slideIn .25s ease
        }

        .modal-sm {
            max-width: 400px
        }

        .modal-header {
            padding: 16px 20px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            background: var(--card-bg);
            z-index: 10
        }

        .modal-title {
            font-size: 1rem;
            font-weight: 600
        }

        .modal-close {
            width: 32px;
            height: 32px;
            border-radius: 6px;
            border: 1px solid var(--border);
            background: var(--card-bg);
            color: var(--text-secondary);
            cursor: pointer
        }

        .modal-close:hover {
            border-color: var(--danger);
            color: var(--danger)
        }

        .modal-body {
            padding: 20px
        }

        .modal-footer {
            padding: 14px 20px;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            position: sticky;
            bottom: 0;
            background: var(--card-bg)
        }

        .form-group {
            margin-bottom: 14px
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-size: .8rem;
            font-weight: 500;
            color: var(--text-secondary)
        }

        .form-control {
            width: 100%;
            padding: 9px 12px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: .9rem;
            background: var(--card-bg);
            color: var(--text)
        }

        .form-control:focus {
            outline: none;
            border-color: var(--gold)
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px
        }

        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 3000;
            display: flex;
            flex-direction: column;
            gap: 8px
        }

        .toast {
            padding: 12px 18px;
            border-radius: 8px;
            color: white;
            font-size: .85rem;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
            animation: slideInR .3s ease;
            max-width: 380px
        }

        @keyframes slideInR {
            from {
                transform: translateX(100%);
                opacity: 0
            }

            to {
                transform: translateX(0);
                opacity: 1
            }
        }

        .toast-success {
            background: var(--success)
        }

        .toast-error {
            background: var(--danger)
        }

        .toast-warning {
            background: var(--warning);
            color: #000
        }

        @media(max-width:1024px) {
            .sidebar {
                transform: translateX(-100%)
            }

            .sidebar.open {
                transform: translateX(0)
            }

            .main {
                margin-left: 0
            }

            .menu-toggle {
                display: flex
            }

            .sidebar-close {
                display: flex
            }

            .main-body {
                padding: 16px
            }

            .search-box {
                width: 100%;
                margin-left: 0
            }

            .search-box input {
                width: 100%
            }

            .form-row {
                grid-template-columns: 1fr
            }
        }
    </style>
</head>

<body>
    <div class="toast-container" id="toastContainer"></div>
    <?php include __DIR__ . '/aside.php'; ?>
    <main class="main">
        <header class="main-header">
            <div class="header-title"><i class="fas fa-receipt" style="color:var(--gold);"></i> Gestion des Commandes</div>
            <div class="header-actions">
                <!-- ✅ BOUTON NOUVELLE COMMANDE -->
                <a href="nouvelle-commande.php" class="btn btn-primary"><i class="fas fa-plus"></i> Nouvelle commande</a>
                <button class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></button>
                <button class="theme-toggle" id="themeToggle"><i class="fas fa-moon"></i></button>
                <a href="../models/logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </header>
        <div class="main-body">
            <div class="stats-bar" id="statsBar">
                <div class="stat-card" onclick="filterByStatut('')">
                    <div class="stat-icon gold"><i class="fas fa-calendar-day"></i></div>
                    <div class="stat-info">
                        <h4>Aujourd'hui</h4>
                        <p id="statJour">0</p>
                    </div>
                </div>
                <div class="stat-card" onclick="filterByStatut('en_attente')">
                    <div class="stat-icon orange"><i class="fas fa-clock"></i></div>
                    <div class="stat-info">
                        <h4>En attente</h4>
                        <p id="statAttente">0</p>
                    </div>
                </div>
                <div class="stat-card" onclick="filterByStatut('confirmee')">
                    <div class="stat-icon green"><i class="fas fa-check"></i></div>
                    <div class="stat-info">
                        <h4>Confirmées</h4>
                        <p id="statConfirmees">0</p>
                    </div>
                </div>
                <div class="stat-card" onclick="filterByStatut('assignee')">
                    <div class="stat-icon blue"><i class="fas fa-user-check"></i></div>
                    <div class="stat-info">
                        <h4>Assignées</h4>
                        <p id="statAssignees">0</p>
                    </div>
                </div>
                <div class="stat-card" onclick="filterByStatut('livree')">
                    <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-info">
                        <h4>Livrées (j)</h4>
                        <p id="statLivrees">0</p>
                    </div>
                </div>
            </div>
            <div class="filters-bar">
                <select class="filter-select" id="statutFilter" onchange="applyFilters()">
                    <option value="">Tous les statuts</option>
                    <option value="en_attente">⏳ En attente</option>
                    <option value="confirmee">✅ Confirmée</option>
                    <option value="assignee">👤 Assignée</option>
                    <option value="livree">🏁 Livrée</option>
                    <option value="annulee">❌ Annulée</option>
                </select>
                <input type="date" class="filter-date" id="dateFrom" onchange="applyFilters()"><input type="date" class="filter-date" id="dateTo" onchange="applyFilters()">
                <div class="search-box"><i class="fas fa-search"></i><input type="text" id="searchInput" placeholder="Rechercher..." oninput="performSearch()"></div>
            </div>
            <div class="table-card">
                <div class="table-toolbar">
                    <div class="table-title">Commandes <span id="tableCount" style="color:var(--text-muted);font-weight:400;">(0)</span></div>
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

    <!-- MODALS -->
    <div class="modal-overlay" id="detailModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title" id="detailModalTitle"></h3><button class="modal-close" onclick="closeDetailModal()">&times;</button>
            </div>
            <div class="modal-body" id="detailModalBody"></div>
            <div class="modal-footer" id="detailModalFooter"></div>
        </div>
    </div>
    <div class="modal-overlay" id="statutModal">
        <div class="modal modal-sm">
            <div class="modal-header">
                <h3 class="modal-title">Changer statut</h3><button class="modal-close" onclick="closeStatutModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group"><label>Commande : <strong id="statutCommandeNum"></strong></label></div>
                <div class="form-group"><label>Nouveau statut</label><select class="form-control" id="statutSelect">
                        <option value="en_attente">En attente</option>
                        <option value="confirmee">Confirmée</option>
                        <option value="assignee">Assignée</option>
                        <option value="livree">Livrée</option>
                        <option value="annulee">Annulée</option>
                    </select></div>
            </div>
            <div class="modal-footer"><button class="btn btn-secondary" onclick="closeStatutModal()">Annuler</button><button class="btn btn-primary" onclick="submitStatutChange()">Changer</button></div>
        </div>
    </div>
    <div class="modal-overlay" id="paiementModal">
        <div class="modal modal-sm">
            <div class="modal-header">
                <h3 class="modal-title">Paiement</h3><button class="modal-close" onclick="closePaiementModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group"><label>Commande : <strong id="paiementCommandeNum"></strong></label></div>
                <div class="form-group"><label>Reste à payer</label>
                    <p style="font-size:1.2rem;font-weight:700;color:var(--danger);" id="paiementReste">0 Fc</p>
                </div>
                <div class="form-group"><label>Montant</label><input type="number" class="form-control" id="paiementMontant" step="1" min="0" style="font-size:1.1rem;font-weight:600;"></div>
            </div>
            <div class="modal-footer"><button class="btn btn-secondary" onclick="closePaiementModal()">Annuler</button><button class="btn btn-success" onclick="submitPaiement()">Valider</button></div>
        </div>
    </div>

    <script>
        var APP = {
            currentPage: 1,
            currentSearch: '',
            perPage: 15,
            currentCommandeId: null,
            isLoading: false,
            searchTimeout: null
        };

        function escapeHtml(t) {
            if (!t) return '';
            var d = document.createElement('div');
            d.textContent = t;
            return d.innerHTML
        }

        function formatMoney(a) {
            return new Intl.NumberFormat('fr-FR', {
                minimumFractionDigits: 0
            }).format(a || 0) + ' Fc'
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
                })
            } catch (e) {
                return d
            }
        }

        function statutLabel(s) {
            var l = {
                en_attente: 'En attente',
                confirmee: 'Confirmée',
                assignee: 'Assignée',
                livree: 'Livrée',
                annulee: 'Annulée'
            };
            return l[s] || s
        }

        function apiCall(p) {
            return new Promise(function(resolve) {
                var fd = new URLSearchParams();
                for (var k in p) {
                    if (p.hasOwnProperty(k)) fd.append(k, p[k])
                }
                fetch('commandes.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: fd.toString()
                }).then(function(r) {
                    return r.json()
                }).then(function(d) {
                    resolve(d)
                }).catch(function(e) {
                    console.error(e);
                    resolve({
                        success: false,
                        message: 'Erreur de connexion'
                    })
                })
            })
        }

        function loadCommandes() {
            if (APP.isLoading) return;
            APP.isLoading = true;
            apiCall({
                action: 'getSectionData',
                search: APP.currentSearch,
                page: APP.currentPage,
                perPage: APP.perPage,
                statut: document.getElementById('statutFilter') ? document.getElementById('statutFilter').value : '',
                date_from: document.getElementById('dateFrom') ? document.getElementById('dateFrom').value : '',
                date_to: document.getElementById('dateTo') ? document.getElementById('dateTo').value : ''
            }).then(function(r) {
                if (r && r.items) {
                    renderTable(r);
                    var tc = document.getElementById('tableCount');
                    if (tc) tc.textContent = '(' + (r.total || 0) + ')'
                }
            }).finally(function() {
                APP.isLoading = false
            })
        }

        function loadStats() {
            apiCall({
                action: 'getStats'
            }).then(function(r) {
                if (r && r.stats) {
                    document.getElementById('statJour').textContent = r.stats.total_jour || 0;
                    document.getElementById('statAttente').textContent = r.stats.en_attente || 0;
                    document.getElementById('statConfirmees').textContent = r.stats.confirmees || 0;
                    document.getElementById('statAssignees').textContent = r.stats.assignees || 0;
                    document.getElementById('statLivrees').textContent = r.stats.livrees_jour || 0
                }
            })
        }

        function renderTable(data) {
            var c = document.getElementById('tableContent');
            if (!data || !data.items || !data.items.length) {
                c.innerHTML = '<div class="empty-state"><i class="fas fa-receipt"></i><p>Aucune commande</p></div>';
                renderPagination(data || {
                    total: 0,
                    page: 1,
                    totalPages: 1
                });
                return
            }
            var h = '<table class="data-table"><thead><tr><th>N°</th><th>Client</th><th>Art.</th><th>Montant</th><th>Statut</th><th>Date</th><th>Actions</th></tr></thead><tbody>';
            for (var i = 0; i < data.items.length; i++) {
                var x = data.items[i];
                h += '<tr ondblclick="openDetailModal(' + x.id + ')"><td><strong>' + escapeHtml(x.numero_commande) + '</strong></td><td>' + escapeHtml(x.client_nom || 'Comptoir') + (x.client_tel ? '<br><small>' + escapeHtml(x.client_tel) + '</small>' : '') + '</td><td>' + (x.nb_articles || 0) + '</td><td><strong>' + formatMoney(x.montant_total) + '</strong></td><td><span class="status-badge status-' + x.statut + '">' + statutLabel(x.statut) + '</span></td><td>' + formatDate(x.date_commande) + '</td><td><div class="cell-actions" onclick="event.stopPropagation()"><button class="action-btn" onclick="openDetailModal(' + x.id + ')"><i class="fas fa-eye"></i></button><button class="action-btn" onclick="openStatutModal(' + x.id + ',\'' + x.statut + '\',\'' + escapeHtml(x.numero_commande) + '\')"><i class="fas fa-arrow-right"></i></button>' + (x.statut !== 'livree' && x.statut !== 'annulee' ? '<button class="action-btn success" onclick="openPaiementModal(' + x.id + ',\'' + escapeHtml(x.numero_commande) + '\')"><i class="fas fa-money-bill"></i></button>' : '') + '<button class="action-btn danger" onclick="deleteCommande(' + x.id + ')"><i class="fas fa-trash"></i></button></div></td></tr>'
            }
            h += '</tbody></table>';
            c.innerHTML = h;
            renderPagination(data)
        }

        function renderPagination(d) {
            var c = document.getElementById('paginationContainer');
            if (!d || !d.totalPages || d.totalPages <= 1) {
                c.innerHTML = '';
                return
            }
            var h = '<span style="color:var(--text-muted);font-size:0.85rem;">' + d.total + ' résultat(s)</span><div class="pagination">';
            h += '<button class="pagination-btn" onclick="APP.currentPage=' + (d.page - 1) + ';loadCommandes();" ' + (d.page <= 1 ? 'disabled' : '') + '><i class="fas fa-chevron-left"></i></button>';
            for (var i = 1; i <= d.totalPages; i++) {
                if (i === 1 || i === d.totalPages || (i >= d.page - 1 && i <= d.page + 1)) h += '<button class="pagination-btn ' + (i === d.page ? 'active' : '') + '" onclick="APP.currentPage=' + i + ';loadCommandes();">' + i + '</button>';
                else if (i === d.page - 2 || i === d.page + 2) h += '<span>...</span>'
            }
            h += '<button class="pagination-btn" onclick="APP.currentPage=' + (d.page + 1) + ';loadCommandes();" ' + (d.page >= d.totalPages ? 'disabled' : '') + '><i class="fas fa-chevron-right"></i></button></div>';
            c.innerHTML = h
        }

        function performSearch() {
            clearTimeout(APP.searchTimeout);
            APP.searchTimeout = setTimeout(function() {
                APP.currentSearch = document.getElementById('searchInput') ? document.getElementById('searchInput').value.trim() : '';
                APP.currentPage = 1;
                loadCommandes()
            }, 300)
        }

        function applyFilters() {
            APP.currentPage = 1;
            loadCommandes()
        }

        function filterByStatut(s) {
            document.getElementById('statutFilter').value = s;
            applyFilters()
        }

        function openDetailModal(id) {
            APP.currentCommandeId = id;
            apiCall({
                action: 'getCommande',
                id: id
            }).then(function(r) {
                if (!r || !r.commande) {
                    showToast('error', 'Introuvable');
                    return
                }
                var c = r.commande;
                document.getElementById('detailModalTitle').textContent = 'Commande ' + escapeHtml(c.numero_commande);
                var details = (c.details || []).map(function(d) {
                    return '<tr><td>' + escapeHtml(d.plat_nom) + '</td><td style="text-align:center;">' + d.quantite + '</td><td style="text-align:right;">' + formatMoney(d.prix_unitaire) + '</td><td style="text-align:right;"><strong>' + formatMoney(d.prix_unitaire * d.quantite) + '</strong></td></tr>'
                }).join('') || '<tr><td colspan="4">Aucun article</td></tr>';
                document.getElementById('detailModalBody').innerHTML = '<div class="form-row"><div class="form-group"><label>Client</label><p><strong>' + escapeHtml(c.client_nom || 'Comptoir') + '</strong></p></div><div class="form-group"><label>Tél</label><p>' + escapeHtml(c.client_tel || '—') + '</p></div></div><div class="form-group"><label>Statut</label><p><span class="status-badge status-' + c.statut + '">' + statutLabel(c.statut) + '</span></p></div><div class="form-group"><label>Articles</label><table class="data-table" style="margin-top:8px;"><thead><tr><th>Plat</th><th style="text-align:center;">Qté</th><th style="text-align:right;">Prix</th><th style="text-align:right;">Total</th></tr></thead><tbody>' + details + '</tbody></table></div><div class="form-row" style="margin-top:12px;"><div class="form-group"><label>Total</label><p style="font-size:1.2rem;font-weight:700;color:var(--gold);">' + formatMoney(c.montant_total) + '</p></div><div class="form-group"><label>Reste</label><p style="color:' + ((c.reste_a_payer || 0) > 0 ? 'var(--danger)' : 'var(--success)') + ';font-weight:700;">' + formatMoney(c.reste_a_payer || 0) + '</p></div></div>';
                var f = '<button class="btn btn-secondary" onclick="closeDetailModal()">Fermer</button>';
                if (c.statut !== 'livree' && c.statut !== 'annulee') {
                    f += '<button class="btn btn-primary" onclick="closeDetailModal();openStatutModal(' + c.id + ',\'' + c.statut + '\',\'' + escapeHtml(c.numero_commande) + '\')">Changer statut</button>';
                    f += '<button class="btn btn-success" onclick="closeDetailModal();openPaiementModal(' + c.id + ',\'' + escapeHtml(c.numero_commande) + '\')">Paiement</button>'
                }
                document.getElementById('detailModalFooter').innerHTML = f;
                document.getElementById('detailModal').classList.add('active')
            })
        }

        function closeDetailModal() {
            document.getElementById('detailModal').classList.remove('active')
        }

        function openStatutModal(id, cur, num) {
            APP.currentCommandeId = id;
            document.getElementById('statutCommandeNum').textContent = num + ' (' + statutLabel(cur) + ')';
            document.getElementById('statutSelect').value = cur;
            document.getElementById('statutModal').classList.add('active')
        }

        function closeStatutModal() {
            document.getElementById('statutModal').classList.remove('active')
        }

        function submitStatutChange() {
            var s = document.getElementById('statutSelect').value;
            apiCall({
                action: 'changeStatut',
                id: APP.currentCommandeId,
                statut: s
            }).then(function(r) {
                if (r && r.success) {
                    closeStatutModal();
                    closeDetailModal();
                    loadCommandes();
                    loadStats();
                    showToast('success', r.message)
                } else showToast('error', (r && r.message) || 'Erreur')
            })
        }

        function openPaiementModal(id, num) {
            APP.currentCommandeId = id;
            document.getElementById('paiementCommandeNum').textContent = num;
            apiCall({
                action: 'getCommande',
                id: id
            }).then(function(r) {
                if (r && r.commande) {
                    var reste = r.commande.reste_a_payer || r.commande.montant_total || 0;
                    document.getElementById('paiementReste').textContent = formatMoney(reste);
                    document.getElementById('paiementMontant').value = reste
                }
                document.getElementById('paiementModal').classList.add('active')
            })
        }

        function closePaiementModal() {
            document.getElementById('paiementModal').classList.remove('active')
        }

        function submitPaiement() {
            var m = parseFloat(document.getElementById('paiementMontant').value) || 0;
            if (!m || m <= 0) {
                showToast('error', 'Montant invalide');
                return
            }
            apiCall({
                action: 'addPaiement',
                id: APP.currentCommandeId,
                montant: m
            }).then(function(r) {
                if (r && r.success) {
                    closePaiementModal();
                    closeDetailModal();
                    loadCommandes();
                    loadStats();
                    showToast('success', r.message)
                } else showToast('error', (r && r.message) || 'Erreur')
            })
        }

        function deleteCommande(id) {
            if (!confirm('Supprimer cette commande ?')) return;
            apiCall({
                action: 'delete',
                id: id
            }).then(function(r) {
                if (r && r.success) {
                    loadCommandes();
                    loadStats();
                    showToast('success', r.message)
                } else showToast('error', (r && r.message) || 'Erreur')
            })
        }

        function showToast(type, msg) {
            var icons = {
                success: 'fa-check-circle',
                error: 'fa-times-circle',
                warning: 'fa-exclamation-triangle'
            };
            var t = document.createElement('div');
            t.className = 'toast toast-' + type;
            t.innerHTML = '<i class="fas ' + (icons[type] || 'fa-info-circle') + '"></i> ' + escapeHtml(msg);
            document.getElementById('toastContainer').appendChild(t);
            setTimeout(function() {
                t.style.opacity = '0';
                t.style.transition = 'opacity .3s';
                setTimeout(function() {
                    t.remove()
                }, 300)
            }, 3000)
        }

        function initTheme() {
            var btn = document.getElementById('themeToggle');
            if (!btn) return;
            var saved = localStorage.getItem('vivaciteTheme');

            function apply(th) {
                document.body.classList.toggle('dark', th === 'dark');
                btn.querySelector('i').className = th === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
                localStorage.setItem('vivaciteTheme', th)
            }
            apply(saved === 'dark' ? 'dark' : 'light');
            btn.addEventListener('click', function() {
                apply(document.body.classList.contains('dark') ? 'light' : 'dark')
            })
        }
        document.addEventListener('DOMContentLoaded', function() {
            initTheme();
            document.getElementById('menuToggle')?.addEventListener('click', function() {
                document.querySelector('.sidebar').classList.toggle('open')
            });
            document.getElementById('sidebarClose')?.addEventListener('click', function() {
                document.querySelector('.sidebar').classList.remove('open')
            });
            ['detailModal', 'statutModal', 'paiementModal'].forEach(function(id) {
                var el = document.getElementById(id);
                if (el) el.addEventListener('click', function(e) {
                    if (e.target === e.currentTarget) {
                        if (id === 'detailModal') closeDetailModal();
                        else if (id === 'statutModal') closeStatutModal();
                        else closePaiementModal()
                    }
                })
            });
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeDetailModal();
                    closeStatutModal();
                    closePaiementModal()
                }
            });
            loadStats();
            loadCommandes()
        });
    </script>
</body>

</html>