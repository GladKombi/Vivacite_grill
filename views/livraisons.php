<?php

/**
 * ============================================
 * GESTION DES LIVRAISONS - VIVACITÉ GRILL
 * ============================================
 * Par défaut : affiche les livraisons actives (hors livrées/annulées)
 * Tri : de la plus récente à la plus ancienne
 * Statuts : en_attente, confirmee, assignee, livree, annulee
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

initAdminPage(['admin', 'manager']);

$currentUser = getCurrentUser();

// ============================================
// API ENDPOINT
// ============================================
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    header('Content-Type: application/json; charset=utf-8');
    session_write_close();

    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    $id = $_POST['id'] ?? $_GET['id'] ?? null;

    try {
        require_once __DIR__ . '/../models/select/select-livraisons.php';

        switch ($action) {
            case 'getSectionData':
                $search = $_POST['search'] ?? '';
                $page = max(1, (int)($_POST['page'] ?? 1));
                $perPage = (int)($_POST['perPage'] ?? 15);
                $statutFilter = $_POST['statut'] ?? '';
                $dateFrom = $_POST['date_from'] ?? '';
                $dateTo = $_POST['date_to'] ?? '';
                echo json_encode(getLivraisonsData($search, $page, $perPage, $statutFilter, $dateFrom, $dateTo), JSON_UNESCAPED_UNICODE);
                break;
            case 'getLivraison':
                echo json_encode(getLivraisonById($id), JSON_UNESCAPED_UNICODE);
                break;
            case 'getStats':
                echo json_encode(getStatsLivraisons(), JSON_UNESCAPED_UNICODE);
                break;
            case 'getLivreurs':
                echo json_encode(getLivreursDisponibles(), JSON_UNESCAPED_UNICODE);
                break;
            case 'changeStatut':
                echo json_encode(changeStatutLivraisonDirect($id, $_POST['statut'] ?? ''), JSON_UNESCAPED_UNICODE);
                break;
            case 'assignerLivreur':
                echo json_encode(assignerLivreurDirect($id, (int)($_POST['livreur_id'] ?? 0)), JSON_UNESCAPED_UNICODE);
                break;
            case 'updateDistance':
                echo json_encode(updateDistanceTemps($id, $_POST['distance'] ?? null, $_POST['temps'] ?? null), JSON_UNESCAPED_UNICODE);
                break;
            case 'updateFrais':
                echo json_encode(updateFraisLivraison($id, $_POST['frais'] ?? null), JSON_UNESCAPED_UNICODE);
                break;
            case 'logCommunication':
                echo json_encode(logCommunication($id, $_POST['type'] ?? 'whatsapp'), JSON_UNESCAPED_UNICODE);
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
// FONCTIONS DE TRAITEMENT - ADAPTÉES AUX 5 STATUTS
// ============================================
function changeStatutLivraisonDirect($id, $statut)
{
    global $pdo;
    $allowed = ['en_attente', 'confirmee', 'assignee', 'livree', 'annulee'];
    if (!$id || !in_array($statut, $allowed)) return ['success' => false, 'message' => 'Paramètres invalides'];
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT id, commande_id, poste_id, statut FROM livraisons WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $liv = $stmt->fetch();
        if (!$liv) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Livraison non trouvée'];
        }

        // Vérifications de transition
        if ($statut === 'livree' && !$liv['poste_id']) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Assignez d\'abord un livreur'];
        }
        if ($liv['statut'] === 'livree') {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Livraison déjà terminée'];
        }
        if ($liv['statut'] === 'annulee' && $statut !== 'en_attente') {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Peut seulement être réactivée en attente'];
        }

        // Mise à jour du statut de la livraison
        $stmt = $pdo->prepare("UPDATE livraisons SET statut = :s, updated_at = NOW() WHERE id = :id");
        $stmt->execute([':s' => $statut, ':id' => $id]);

        // Actions selon le nouveau statut
        if ($statut === 'livree') {
            $pdo->prepare("UPDATE livraisons SET date_fin_livraison = NOW() WHERE id = :id")->execute([':id' => $id]);
            // Mise à jour commande -> livree
            $pdo->prepare("UPDATE commandes SET statut = 'livree' WHERE id = :id")->execute([':id' => $liv['commande_id']]);
            $pdo->prepare("UPDATE clients SET date_derniere_visite = NOW() WHERE id = (SELECT client_id FROM commandes WHERE id = :cid)")->execute([':cid' => $liv['commande_id']]);
        }
        if ($statut === 'annulee') {
            $pdo->prepare("UPDATE commandes SET statut = 'annulee' WHERE id = :id")->execute([':id' => $liv['commande_id']]);
        }
        if ($statut === 'en_attente' && $liv['statut'] === 'annulee') {
            $pdo->prepare("UPDATE commandes SET statut = 'en_attente' WHERE id = :id")->execute([':id' => $liv['commande_id']]);
        }

        $pdo->commit();
        $labels = ['en_attente' => 'En attente', 'confirmee' => 'Confirmée', 'assignee' => 'Assignée', 'livree' => 'Livrée', 'annulee' => 'Annulée'];
        return ['success' => true, 'message' => 'Statut : ' . ($labels[$statut] ?? $statut)];
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function assignerLivreurDirect($lid, $eid)
{
    global $pdo;
    if (!$lid || !$eid) return ['success' => false, 'message' => 'Livraison et livreur requis'];
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT id, statut, commande_id FROM livraisons WHERE id = :id");
        $stmt->execute([':id' => $lid]);
        $liv = $stmt->fetch();
        if (!$liv) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Livraison non trouvée'];
        }
        if (!in_array($liv['statut'], ['en_attente', 'confirmee'])) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Seules les livraisons en attente/confirmées peuvent être assignées'];
        }

        $stmt = $pdo->prepare("SELECT id, nom, prenom FROM employes WHERE id = :id AND `delete` = 0");
        $stmt->execute([':id' => $eid]);
        $emp = $stmt->fetch();
        if (!$emp) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Employé non trouvé'];
        }

        $pid = $pdo->query("SELECT id FROM postes WHERE nom_poste LIKE '%livreur%' AND `delete` = 0 LIMIT 1")->fetchColumn();
        if (!$pid) {
            $pdo->prepare("INSERT INTO postes (nom_poste, description) VALUES ('Livreur/Livreuse', 'Livraison')")->execute();
            $pid = $pdo->lastInsertId();
        }

        $stmt = $pdo->prepare("SELECT id FROM contrats WHERE employe_id = :eid AND statut = 'actif' LIMIT 1");
        $stmt->execute([':eid' => $eid]);
        if (!$stmt->fetch()) {
            $pdo->prepare("INSERT INTO contrats (employe_id, type_contrat, salaire_mensuel, date_debut, poste_id, statut, password_hash) VALUES (:eid, 'cdi', 150000, CURDATE(), :pid, 'actif', :pwd)")->execute([':eid' => $eid, ':pid' => $pid, ':pwd' => password_hash('123456', PASSWORD_DEFAULT)]);
        }

        // Mise à jour livraison -> assignee
        $stmt = $pdo->prepare("UPDATE livraisons SET poste_id = :pid, statut = 'assignee', updated_at = NOW() WHERE id = :id");
        $stmt->execute([':pid' => $pid, ':id' => $lid]);

        // Mise à jour commande -> assignee
        $pdo->prepare("UPDATE commandes SET statut = 'assignee' WHERE id = :id")->execute([':id' => $liv['commande_id']]);
        $pdo->commit();
        return ['success' => true, 'message' => 'Livreur ' . $emp['prenom'] . ' ' . $emp['nom'] . ' assigné !'];
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function updateDistanceTemps($id, $distance, $temps)
{
    global $pdo;
    if (!$id) return ['success' => false, 'message' => 'ID requis'];
    try {
        $updates = [];
        $params = [':id' => $id];
        if ($distance !== null && $distance !== '') {
            $updates[] = "distance_estimee = :d";
            $params[':d'] = (float)$distance;
        }
        if ($temps !== null && $temps !== '') {
            $updates[] = "temps_estime = :t";
            $params[':t'] = (int)$temps;
        }
        if (empty($updates)) return ['success' => false, 'message' => 'Aucune donnée'];
        $updates[] = "updated_at = NOW()";
        $pdo->prepare("UPDATE livraisons SET " . implode(', ', $updates) . " WHERE id = :id")->execute($params);
        return ['success' => true, 'message' => 'Mis à jour'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function updateFraisLivraison($id, $frais)
{
    global $pdo;
    if (!$id || $frais === null) return ['success' => false, 'message' => 'ID et frais requis'];
    try {
        $pdo->prepare("UPDATE livraisons SET frais_livraison = :f, updated_at = NOW() WHERE id = :id")->execute([':f' => (float)$frais, ':id' => $id]);
        return ['success' => true, 'message' => 'Frais mis à jour : ' . number_format((float)$frais, 0, ',', ' ') . ' Fc'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function logCommunication($lid, $type)
{
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT l.commande_id, c.numero_commande, cl.telephone FROM livraisons l JOIN commandes c ON l.commande_id = c.id JOIN clients cl ON c.client_id = cl.id WHERE l.id = :id");
        $stmt->execute([':id' => $lid]);
        $infos = $stmt->fetch();
        if ($infos) {
            try {
                $pdo->prepare("INSERT INTO logs_communications (livraison_id, commande_id, type, destinataire, message, statut) VALUES (:lid, :cid, :t, :d, :m, 'envoye')")->execute([':lid' => $lid, ':cid' => $infos['commande_id'], ':t' => $type, ':d' => $infos['telephone'], ':m' => 'Comm ' . $type . ' ' . $infos['numero_commande']]);
            } catch (PDOException $e) {
            }
        }
        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false];
    }
}

// ============================================
// CHARGEMENT INITIAL
// ============================================
require_once __DIR__ . '/../models/select/select-livraisons.php';
$toasts = getToasts();
if (isset($_SESSION['toast_success'])) {
    toastSuccess($_SESSION['toast_success']);
    unset($_SESSION['toast_success']);
}
if (isset($_SESSION['toast_error'])) {
    toastError($_SESSION['toast_error']);
    unset($_SESSION['toast_error']);
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vivacité Grill - Livraisons</title>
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
            --whatsapp: #25D366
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
            gap: 12px;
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
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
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
            padding: 8px 16px;
            border-radius: 8px;
            font-size: .85rem;
            font-weight: 500;
            cursor: pointer;
            transition: all .2s;
            border: 1px solid transparent;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 6px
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

        .btn-whatsapp {
            background: var(--whatsapp);
            color: white;
            border-color: var(--whatsapp)
        }

        .btn-whatsapp:hover {
            background: #1da851
        }

        .btn-call {
            background: var(--success);
            color: white;
            border-color: var(--success)
        }

        .btn-call:hover {
            background: #16a34a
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
            padding: 16px 20px;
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
            min-width: 1000px
        }

        .data-table thead th {
            padding: 10px 12px;
            text-align: left;
            font-size: .7rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: .3px;
            border-bottom: 1px solid var(--border);
            background: var(--main-bg);
            white-space: nowrap
        }

        .data-table tbody td {
            padding: 10px 12px;
            font-size: .82rem;
            border-bottom: 1px solid var(--border)
        }

        .data-table tbody tr:hover {
            background: rgba(212, 175, 55, 0.02);
            cursor: pointer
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

        .action-btn.success:hover {
            border-color: var(--success);
            color: var(--success)
        }

        .action-btn.whatsapp {
            background: rgba(37, 211, 102, 0.1);
            border-color: #25D366;
            color: #25D366
        }

        .action-btn.whatsapp:hover {
            background: #25D366;
            color: white
        }

        .action-btn.call {
            background: rgba(34, 197, 94, 0.1);
            border-color: #22c55e;
            color: #22c55e
        }

        .action-btn.call:hover {
            background: #22c55e;
            color: white
        }

        .pagination-container {
            padding: 16px 20px;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            font-size: .85rem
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
            font-family: inherit;
            font-size: .85rem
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
            max-width: 420px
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
            background: var(--card-bg);
            flex-wrap: wrap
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

        .form-row-3 {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 10px
        }

        .info-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 12px;
            background: var(--main-bg);
            border-radius: 8px;
            font-size: .85rem
        }

        .info-badge i {
            color: var(--gold)
        }

        .whatsapp-preview {
            background: #dcf8c6;
            padding: 12px;
            border-radius: 8px;
            font-size: .82rem;
            white-space: pre-wrap;
            max-height: 200px;
            overflow-y: auto;
            border: 1px solid #a5d6a7;
            line-height: 1.5
        }

        .frais-section {
            background: rgba(212, 175, 55, 0.05);
            padding: 12px;
            border-radius: 8px;
            border: 1px solid var(--gold)
        }

        .total-display {
            background: #0a0a0a;
            padding: 16px;
            border-radius: 8px;
            color: white;
            text-align: center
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
            font-weight: 500;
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

            .form-row,
            .form-row-3 {
                grid-template-columns: 1fr
            }

            .modal {
                width: 95%
            }

            .stats-bar {
                grid-template-columns: repeat(2, 1fr)
            }
        }
    </style>
</head>

<body>
    <div class="toast-container" id="toastContainer"></div>
    <?php include __DIR__ . '/aside.php'; ?>
    <main class="main">
        <header class="main-header">
            <div class="header-title"><i class="fas fa-motorcycle" style="color:var(--gold);"></i> Gestion des Livraisons <span style="font-size:0.7rem;color:var(--success);font-weight:400;">(actives)</span></div>
            <div class="header-actions">
                <button class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></button>
                <button class="theme-toggle" id="themeToggle"><i class="fas fa-moon"></i></button>
                <a href="../models/logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </header>
        <div class="main-body">
            <div class="stats-bar" id="statsBar">
                <div class="stat-card" onclick="filterByStatut('en_attente')">
                    <div class="stat-icon orange"><i class="fas fa-clock"></i></div>
                    <div class="stat-info">
                        <h4>En attente</h4>
                        <p id="statAttente">-</p>
                    </div>
                </div>
                <div class="stat-card" onclick="filterByStatut('confirmee')">
                    <div class="stat-icon green"><i class="fas fa-check"></i></div>
                    <div class="stat-info">
                        <h4>Confirmées</h4>
                        <p id="statConfirmees">-</p>
                    </div>
                </div>
                <div class="stat-card" onclick="filterByStatut('assignee')">
                    <div class="stat-icon blue"><i class="fas fa-user-check"></i></div>
                    <div class="stat-info">
                        <h4>Assignées</h4>
                        <p id="statAssignees">-</p>
                    </div>
                </div>
                <div class="stat-card" onclick="filterByStatut('livree')">
                    <div class="stat-icon gold"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-info">
                        <h4>Livrées (j)</h4>
                        <p id="statLivrees">-</p>
                    </div>
                </div>
            </div>
            <div class="filters-bar">
                <select class="filter-select" id="statutFilter" onchange="applyFilters()">
                    <option value="actives"> Actives (en cours)</option>
                    <option value="en_attente"> En attente</option>
                    <option value="confirmee"> Confirmée</option>
                    <option value="assignee"> Assignée</option>
                    <option value="livree"> Livrée</option>
                    <option value="annulee"> Annulée</option>
                    <option value="__ALL__"> Toutes</option>
                </select>
                <input type="date" class="filter-date" id="dateFrom" onchange="applyFilters()" title="Date début">
                <input type="date" class="filter-date" id="dateTo" onchange="applyFilters()" title="Date fin">
                <div class="search-box"><i class="fas fa-search"></i><input type="text" id="searchInput" placeholder="Rechercher..." oninput="performSearch()"></div>
            </div>
            <div class="table-card">
                <div class="table-toolbar">
                    <div class="table-title">Livraisons <span id="tableCount" style="color:var(--text-muted);font-weight:400;">(0)</span></div>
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

    <!-- MODALES -->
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
                <div class="form-group"><label>Livraison N° <strong id="statutLivraisonInfo"></strong></label></div>
                <div class="form-group"><label>Statut actuel : <strong id="statutActuel"></strong></label></div>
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
    <div class="modal-overlay" id="livreurModal">
        <div class="modal modal-sm">
            <div class="modal-header">
                <h3 class="modal-title">Assigner livreur</h3><button class="modal-close" onclick="closeLivreurModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group"><label>Livraison N° <strong id="livreurLivraisonInfo"></strong></label></div>
                <div class="form-group"><label>Livreur</label><select class="form-control" id="livreurSelect">
                        <option value="">-- Sélectionner --</option>
                    </select></div>
            </div>
            <div class="modal-footer"><button class="btn btn-secondary" onclick="closeLivreurModal()">Annuler</button><button class="btn btn-success" onclick="submitAssignerLivreur()">Assigner</button></div>
        </div>
    </div>
    <div class="modal-overlay" id="whatsappModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title"><i class="fab fa-whatsapp" style="color:#25D366;"></i> WhatsApp</h3><button class="modal-close" onclick="closeWhatsappModal()">&times;</button>
            </div>
            <div class="modal-body" id="whatsappModalBody"></div>
            <div class="modal-footer"><button class="btn btn-secondary" onclick="closeWhatsappModal()">Fermer</button><button class="btn btn-whatsapp" id="btnSendWhatsapp" onclick="sendWhatsappMessage()">Ouvrir WhatsApp</button></div>
        </div>
    </div>
    <div class="modal-overlay" id="callModal">
        <div class="modal modal-sm">
            <div class="modal-header">
                <h3 class="modal-title"><i class="fas fa-phone-alt" style="color:#22c55e;"></i> Appeler</h3><button class="modal-close" onclick="closeCallModal()">&times;</button>
            </div>
            <div class="modal-body" id="callModalBody"></div>
            <div class="modal-footer"><button class="btn btn-secondary" onclick="closeCallModal()">Annuler</button><button class="btn btn-call" id="btnCallClient" onclick="initiateCall()">Appeler</button></div>
        </div>
    </div>

    <script>
        var APP = {
            currentPage: 1,
            currentSearch: '',
            perPage: 15,
            currentId: null,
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

        function formatPhoneWhatsapp(t) {
            if (!t) return '';
            var n = t.replace(/[^0-9]/g, '');
            if (n.charAt(0) === '0') n = '243' + n.substring(1);
            if (n.substring(0, 3) !== '243') n = '243' + n;
            return n
        }

        function formatPhoneCall(t) {
            if (!t) return '';
            var n = t.replace(/[^0-9+]/g, '');
            if (n.charAt(0) === '0') n = '+243' + n.substring(1);
            if (n.charAt(0) !== '+') n = '+' + n;
            return n
        }

        function formatPhoneDisplay(t) {
            if (!t) return 'N/A';
            var n = t.replace(/[^0-9+]/g, '');
            if (n.substring(0, 4) === '+243' && n.length === 13) return '+243 ' + n.substring(4, 6) + ' ' + n.substring(6, 9) + ' ' + n.substring(9, 11) + ' ' + n.substring(11);
            if (n.substring(0, 3) === '243' && n.length === 12) return '+243 ' + n.substring(3, 5) + ' ' + n.substring(5, 8) + ' ' + n.substring(8, 10) + ' ' + n.substring(10);
            if (n.charAt(0) === '0' && n.length === 10) return n.charAt(0) + ' ' + n.substring(1, 4) + ' ' + n.substring(4, 7) + ' ' + n.substring(7);
            return t
        }

        function apiCall(p) {
            return new Promise(function(resolve) {
                var fd = new URLSearchParams();
                for (var k in p) {
                    if (p.hasOwnProperty(k)) fd.append(k, p[k])
                }
                fetch('livraisons.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: fd.toString()
                    })
                    .then(function(r) {
                        var ct = r.headers.get('content-type');
                        if (!ct || ct.indexOf('application/json') === -1) {
                            return r.text().then(function(t) {
                                console.error('Non-JSON:', t.substring(0, 300));
                                throw new Error('Réponse invalide')
                            })
                        }
                        return r.json()
                    })
                    .then(function(d) {
                        resolve(d)
                    }).catch(function(e) {
                        console.error('API Error:', e);
                        resolve({
                            success: false,
                            message: e.message,
                            items: [],
                            total: 0,
                            page: 1,
                            totalPages: 1
                        })
                    })
            })
        }

        function loadData() {
            if (APP.isLoading) return;
            APP.isLoading = true;
            var tc = document.getElementById('tableContent');
            if (tc) tc.innerHTML = '<div class="empty-state"><i class="fas fa-spinner fa-spin"></i><p>Chargement...</p></div>';
            var sv = document.getElementById('statutFilter') ? document.getElementById('statutFilter').value : 'actives';
            var sp = '';
            if (sv === 'actives') sp = '';
            else if (sv === '__ALL__') sp = '__ALL__';
            else sp = sv;
            apiCall({
                    action: 'getSectionData',
                    search: APP.currentSearch,
                    page: APP.currentPage,
                    perPage: APP.perPage,
                    statut: sp,
                    date_from: document.getElementById('dateFrom') ? document.getElementById('dateFrom').value : '',
                    date_to: document.getElementById('dateTo') ? document.getElementById('dateTo').value : ''
                })
                .then(function(r) {
                    if (r && r.items) {
                        renderTable(r);
                        var c = document.getElementById('tableCount');
                        if (c) c.textContent = '(' + (r.total || 0) + ')'
                    } else if (r && r.message) {
                        if (tc) tc.innerHTML = '<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>' + escapeHtml(r.message) + '</p></div>'
                    } else {
                        if (tc) tc.innerHTML = '<div class="empty-state"><i class="fas fa-motorcycle"></i><p>Aucune livraison</p></div>'
                    }
                })
                .catch(function(e) {
                    console.error(e);
                    if (tc) tc.innerHTML = '<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><p>Erreur</p></div>'
                }).finally(function() {
                    APP.isLoading = false
                })
        }

        function loadStats() {
            apiCall({
                action: 'getStats'
            }).then(function(r) {
                if (r && r.stats) {
                    var s = r.stats;
                    document.getElementById('statAttente').textContent = s.en_attente || 0;
                    document.getElementById('statConfirmees').textContent = s.confirmees || 0;
                    document.getElementById('statAssignees').textContent = s.assignees || 0;
                    document.getElementById('statLivrees').textContent = s.livrees_jour || 0
                }
            })
        }

        function renderTable(d) {
            var c = document.getElementById('tableContent');
            if (!c) return;
            if (!d || !d.items || !d.items.length) {
                c.innerHTML = '<div class="empty-state"><i class="fas fa-motorcycle"></i><p>Aucune livraison</p></div>';
                renderPagination(d || {
                    total: 0,
                    page: 1,
                    totalPages: 1
                });
                return
            }
            var h = '<table class="data-table"><thead><tr><th>N°</th><th>Client</th><th>Tél</th><th>Adresse</th><th>Livreur</th><th>Dist.</th><th>Statut</th><th>Créée</th><th style="width:160px">Actions</th></tr></thead><tbody>';
            for (var i = 0; i < d.items.length; i++) {
                var x = d.items[i];
                var la = x.livreur_nom && x.livreur_nom.trim() !== '';
                var sa = !la && (x.statut === 'en_attente' || x.statut === 'confirmee');
                var hp = x.client_tel && x.client_tel.trim() !== '';
                h += '<tr ondblclick="openDetailModal(' + x.id + ')"><td><strong>' + escapeHtml(x.numero_commande) + '</strong></td><td>' + escapeHtml(x.client_nom || '—') + '</td><td><small>' + escapeHtml(formatPhoneDisplay(x.client_tel || '')) + '</small>' + (hp ? '<div style="margin-top:4px;display:flex;gap:6px;"><a href="https://wa.me/' + formatPhoneWhatsapp(x.client_tel) + '" target="_blank" style="color:#25D366;text-decoration:none;"><i class="fab fa-whatsapp"></i></a><a href="tel:' + formatPhoneCall(x.client_tel) + '" style="color:#22c55e;text-decoration:none;"><i class="fas fa-phone-alt"></i></a></div>' : '') + '</td><td style="max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="' + escapeHtml(x.adresse_livraison || '') + '">' + escapeHtml(x.adresse_livraison || '—') + '</td><td>' + (la ? '<span style="color:var(--success);"><i class="fas fa-user-check"></i> ' + escapeHtml(x.livreur_nom) + '</span>' : '<span style="color:var(--text-muted);"><i class="fas fa-user-times"></i> Non assigné</span>') + '</td><td>' + (x.distance_estimee ? x.distance_estimee + ' km' : '—') + '</td><td><span class="status-badge status-' + x.statut + '">' + statutLabel(x.statut) + '</span></td><td>' + formatDate(x.created_at) + '</td><td><div class="cell-actions" onclick="event.stopPropagation()"><button class="action-btn" onclick="openDetailModal(' + x.id + ')"><i class="fas fa-eye"></i></button><button class="action-btn" onclick="openStatutModal(' + x.id + ',\'' + x.statut + '\')"><i class="fas fa-arrow-right"></i></button>' + (sa ? '<button class="action-btn success" onclick="openLivreurModal(' + x.id + ')" style="background:rgba(34,197,94,0.2);border-color:var(--success);"><i class="fas fa-user-plus"></i></button>' : '') + (hp ? '<button class="action-btn whatsapp" onclick="openWhatsappModal(' + x.id + ')"><i class="fab fa-whatsapp"></i></button><button class="action-btn call" onclick="openCallModal(' + x.id + ')"><i class="fas fa-phone-alt"></i></button>' : '') + '<button class="action-btn" onclick="openDistanceModal(' + x.id + ',' + (x.distance_estimee || 0) + ',' + (x.temps_estime || 0) + ')"><i class="fas fa-edit"></i></button></div></td></tr>'
            }
            h += '</tbody></table>';
            c.innerHTML = h;
            renderPagination(d)
        }

        function renderPagination(d) {
            var c = document.getElementById('paginationContainer');
            if (!c) return;
            if (!d || !d.totalPages || d.totalPages <= 1) {
                c.innerHTML = '<span style="color:var(--text-muted);">' + ((d && d.total) || 0) + ' résultat(s)</span>';
                return
            }
            var h = '<span style="color:var(--text-muted);">' + d.total + ' résultat(s)</span><div class="pagination">';
            h += '<button class="pagination-btn" onclick="APP.currentPage=' + (d.page - 1) + ';loadData();" ' + (d.page <= 1 ? 'disabled' : '') + '><i class="fas fa-chevron-left"></i></button>';
            for (var i = 1; i <= d.totalPages; i++) {
                if (i === 1 || i === d.totalPages || (i >= d.page - 1 && i <= d.page + 1)) h += '<button class="pagination-btn ' + (i === d.page ? 'active' : '') + '" onclick="APP.currentPage=' + i + ';loadData();">' + i + '</button>';
                else if (i === d.page - 2 || i === d.page + 2) h += '<span>...</span>'
            }
            h += '<button class="pagination-btn" onclick="APP.currentPage=' + (d.page + 1) + ';loadData();" ' + (d.page >= d.totalPages ? 'disabled' : '') + '><i class="fas fa-chevron-right"></i></button></div>';
            c.innerHTML = h
        }

        function performSearch() {
            clearTimeout(APP.searchTimeout);
            APP.searchTimeout = setTimeout(function() {
                APP.currentSearch = document.getElementById('searchInput') ? document.getElementById('searchInput').value.trim() : '';
                APP.currentPage = 1;
                loadData()
            }, 300)
        }

        function applyFilters() {
            APP.currentPage = 1;
            loadData()
        }

        function filterByStatut(s) {
            var sf = document.getElementById('statutFilter');
            if (sf) sf.value = s;
            applyFilters()
        }

        // MODALES
        function openDetailModal(id) {
            APP.currentId = id;
            apiCall({
                action: 'getLivraison',
                id: id
            }).then(function(r) {
                if (!r || !r.livraison) {
                    showToast('error', 'Introuvable');
                    return
                }
                var l = r.livraison;
                document.getElementById('detailModalTitle').textContent = 'Livraison - ' + escapeHtml(l.numero_commande);
                var b = '<div style="display:flex;gap:12px;margin-bottom:16px;flex-wrap:wrap;"><span class="info-badge"><i class="fas fa-user"></i> ' + escapeHtml(l.client_nom || 'Inconnu') + '</span><span class="info-badge"><i class="fas fa-phone"></i> ' + escapeHtml(l.client_tel || '—') + '</span><span class="info-badge"><i class="fas fa-map-marker-alt"></i> ' + escapeHtml(l.adresse_livraison || '—') + '</span></div>';
                b += '<div class="form-row-3"><div class="form-group"><label>Statut</label><p><span class="status-badge status-' + l.statut + '">' + statutLabel(l.statut) + '</span></p></div><div class="form-group"><label>Livreur</label><p>' + (l.livreur_nom ? '<span style="color:var(--success);">' + escapeHtml(l.livreur_nom) + '</span>' : '<span style="color:var(--text-muted);">Non assigné</span>') + '</p></div><div class="form-group"><label>Contact</label><p>' + escapeHtml(l.livreur_tel || '—') + '</p></div></div>';
                b += '<div class="form-row-3"><div class="form-group"><label>Distance</label><p><strong>' + (l.distance_estimee ? l.distance_estimee + ' km' : '—') + '</strong></p></div><div class="form-group"><label>Temps</label><p><strong>' + (l.temps_estime ? l.temps_estime + ' min' : '—') + '</strong></p></div><div class="form-group"><label>Frais</label><p><strong>' + formatMoney(l.frais_livraison) + '</strong></p></div></div>';
                b += '<div class="form-row"><div class="form-group"><label>Montant</label><p style="font-size:1.2rem;font-weight:700;color:var(--gold);">' + formatMoney(l.montant_total) + '</p></div><div class="form-group"><label>N°</label><p><strong>' + escapeHtml(l.numero_commande) + '</strong></p></div></div>';
                document.getElementById('detailModalBody').innerHTML = b;
                var f = '<button class="btn btn-secondary" onclick="closeDetailModal()">Fermer</button><button class="btn btn-primary" onclick="closeDetailModal();openStatutModal(' + l.id + ',\'' + l.statut + '\')">Changer statut</button>';
                if (!l.livreur_nom && (l.statut === 'en_attente' || l.statut === 'confirmee')) f += '<button class="btn btn-success" onclick="closeDetailModal();openLivreurModal(' + l.id + ')">Assigner livreur</button>';
                if (l.client_tel) {
                    f += '<button class="btn btn-whatsapp" onclick="closeDetailModal();openWhatsappModal(' + l.id + ')">WhatsApp</button>';
                    f += '<button class="btn btn-call" onclick="closeDetailModal();openCallModal(' + l.id + ')">Appeler</button>'
                }
                document.getElementById('detailModalFooter').innerHTML = f;
                document.getElementById('detailModal').classList.add('active')
            })
        }

        function closeDetailModal() {
            document.getElementById('detailModal').classList.remove('active')
        }

        function openStatutModal(id, cur) {
            APP.currentId = id;
            document.getElementById('statutLivraisonInfo').textContent = '#' + id;
            document.getElementById('statutActuel').textContent = statutLabel(cur);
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
                id: APP.currentId,
                statut: s
            }).then(function(r) {
                if (r && r.success) {
                    closeStatutModal();
                    loadData();
                    loadStats();
                    showToast('success', r.message)
                } else showToast('error', (r && r.message) || 'Erreur')
            })
        }

        function openLivreurModal(id) {
            APP.currentId = id;
            document.getElementById('livreurLivraisonInfo').textContent = '#' + id;
            apiCall({
                action: 'getLivreurs'
            }).then(function(r) {
                if (r && r.livreurs && r.livreurs.length) {
                    var o = '<option value="">-- Sélectionner --</option>';
                    for (var i = 0; i < r.livreurs.length; i++) {
                        var lv = r.livreurs[i];
                        o += '<option value="' + lv.id + '">' + escapeHtml(lv.prenom + ' ' + lv.nom) + (lv.telephone ? ' (' + lv.telephone + ')' : '') + '</option>'
                    }
                    document.getElementById('livreurSelect').innerHTML = o
                }
                document.getElementById('livreurModal').classList.add('active')
            })
        }

        function closeLivreurModal() {
            document.getElementById('livreurModal').classList.remove('active')
        }

        function submitAssignerLivreur() {
            var eid = document.getElementById('livreurSelect').value;
            if (!eid) {
                showToast('error', 'Sélectionnez un livreur');
                return
            }
            apiCall({
                action: 'assignerLivreur',
                id: APP.currentId,
                livreur_id: eid
            }).then(function(r) {
                if (r && r.success) {
                    closeLivreurModal();
                    loadData();
                    loadStats();
                    showToast('success', r.message)
                } else showToast('error', (r && r.message) || 'Erreur')
            })
        }

        function openDistanceModal(id, d, t) {
            APP.currentId = id;
            var old = document.getElementById('distanceModalOverlay');
            if (old) old.remove();
            document.body.insertAdjacentHTML('beforeend', '<div class="modal-overlay active" id="distanceModalOverlay" onclick="closeDistanceModal(event)"><div class="modal modal-sm" onclick="event.stopPropagation()"><div class="modal-header"><h3>Modifier distance/temps</h3><button class="modal-close" onclick="closeDistanceModal()">&times;</button></div><div class="modal-body"><div class="form-row"><div class="form-group"><label>Distance (km)</label><input type="number" class="form-control" id="distanceInput" value="' + (d || '') + '" step="0.1"></div><div class="form-group"><label>Temps (min)</label><input type="number" class="form-control" id="tempsInput" value="' + (t || '') + '" step="1"></div></div></div><div class="modal-footer"><button class="btn btn-secondary" onclick="closeDistanceModal()">Annuler</button><button class="btn btn-primary" onclick="submitDistance()">Enregistrer</button></div></div></div>')
        }

        function closeDistanceModal(e) {
            if (e && e.target !== e.currentTarget) return;
            var m = document.getElementById('distanceModalOverlay');
            if (m) m.remove()
        }

        function submitDistance() {
            var d = document.getElementById('distanceInput') ? document.getElementById('distanceInput').value : '';
            var t = document.getElementById('tempsInput') ? document.getElementById('tempsInput').value : '';
            if (!d && !t) {
                showToast('warning', 'Remplir un champ');
                return
            }
            apiCall({
                action: 'updateDistance',
                id: APP.currentId,
                distance: d || null,
                temps: t || null
            }).then(function(r) {
                if (r && r.success) {
                    closeDistanceModal();
                    loadData();
                    showToast('success', 'Mis à jour')
                } else showToast('error', (r && r.message) || 'Erreur')
            })
        }

        function openWhatsappModal(lid) {
            APP.currentId = lid;
            var body = document.getElementById('whatsappModalBody');
            body.innerHTML = '<div class="empty-state"><i class="fas fa-spinner fa-spin"></i><p>Chargement...</p></div>';
            document.getElementById('whatsappModal').classList.add('active');
            apiCall({
                action: 'getLivraison',
                id: lid
            }).then(function(r) {
                if (!r || !r.livraison) {
                    body.innerHTML = '<div class="empty-state"><p>Erreur</p></div>';
                    return
                }
                buildWhatsappModal(r.livraison)
            })
        }

        function buildWhatsappModal(l) {
            var body = document.getElementById('whatsappModalBody');
            var wa = formatPhoneWhatsapp(l.client_tel);
            var base = window.location.origin;
            var jeton = l.jeton_confirmation || '';
            var lien = jeton ? base + '/confirmer-commande.php?jeton=' + jeton : '(Jeton non disponible)';
            var frais = parseFloat(l.frais_livraison) || 0;
            var st = parseFloat(l.montant_total) || 0;
            var total = st + frais;
            var dl = 'Non définie';
            if (l.temps_estime) {
                var now = new Date();
                var liv = new Date(now.getTime() + l.temps_estime * 60000);
                dl = liv.toLocaleDateString('fr-FR', {
                    weekday: 'long',
                    day: 'numeric',
                    month: 'long'
                }) + ' à ' + liv.toLocaleTimeString('fr-FR', {
                    hour: '2-digit',
                    minute: '2-digit'
                })
            }
            var msg = '🍔 *VIVACITÉ GRILL - Confirmation*\n\nBonjour *' + (l.client_nom || 'Client(e)') + '*,\n\nCommande *' + l.numero_commande + '* est prête !\n\n📋 *Détails :*\n📍 Adresse : ' + (l.adresse_livraison || 'Non spécifiée') + '\n💰 Sous-total : ' + formatMoney(st) + '\n🛵 Frais de livraison : ' + formatMoney(frais) + '\n💵 *TOTAL À PAYER : ' + formatMoney(total) + '*\n\n📏 Distance : ' + (l.distance_estimee ? l.distance_estimee + ' km' : 'N/A') + '\n⏱ Temps estimé : ' + (l.temps_estime ? l.temps_estime + ' min' : 'N/A') + '\n📅 Livraison prévue : ' + dl + '\n\n👉 *Confirmez ici :*\n' + lien + '\n\nMerci ! 🙏\n_L\'équipe Vivacité Grill_';
            var waurl = 'https://wa.me/' + wa + '?text=' + encodeURIComponent(msg);
            var h = '<div class="form-row"><div class="form-group"><label>Client</label><p><strong>' + escapeHtml(l.client_nom || 'N/A') + '</strong></p></div><div class="form-group"><label>WhatsApp</label><p><strong style="color:#25D366;">' + escapeHtml(formatPhoneDisplay(l.client_tel)) + '</strong></p></div></div>';
            h += '<div class="form-group"><label>Commande</label><p><strong>' + escapeHtml(l.numero_commande) + '</strong> | Sous-total: <strong style="color:var(--gold);">' + formatMoney(st) + '</strong></p></div>';
            h += '<div class="form-group"><label>Lien</label><div style="display:flex;gap:8px;"><input type="text" class="form-control" value="' + lien + '" readonly style="font-size:0.8rem;flex:1;" id="whatsappLinkInput"><button class="btn btn-secondary" onclick="copyConfirmLink()"><i class="fas fa-copy"></i></button></div></div>';
            h += '<div class="frais-section"><label style="color:var(--gold);font-weight:600;">FRAIS DE LIVRAISON</label><div style="display:flex;gap:8px;align-items:center;margin-top:8px;"><input type="number" class="form-control" id="whatsappFraisInput" value="' + frais + '" step="500" min="0" style="flex:1;font-size:1.1rem;font-weight:600;"><span>Fc</span></div><div style="margin-top:8px;display:flex;gap:8px;">';
            [1000, 2000, 3000, 5000].forEach(function(m) {
                h += '<button class="btn btn-secondary" onclick="setFraisRapide(' + m + ')" style="flex:1;font-size:0.75rem;">' + m + ' Fc</button>'
            });
            h += '</div><button class="btn btn-primary" onclick="updateFraisAndRefresh()" style="width:100%;margin-top:8px;"><i class="fas fa-sync-alt"></i> Mettre à jour</button></div>';
            h += '<div class="total-display" style="margin-top:12px;"><div style="font-size:0.8rem;opacity:0.7;">TOTAL CLIENT</div><div style="font-size:1.6rem;font-weight:700;color:var(--gold);">' + formatMoney(total) + '</div></div>';
            h += '<div class="form-group" style="margin-top:12px;"><label>Aperçu</label><div class="whatsapp-preview">' + escapeHtml(msg).replace(/\n/g, '<br>') + '</div></div>';
            body.innerHTML = h;
            document.getElementById('btnSendWhatsapp').setAttribute('data-whatsapp-url', waurl)
        }

        function setFraisRapide(m) {
            var i = document.getElementById('whatsappFraisInput');
            if (i) {
                i.value = m;
                i.focus()
            }
        }

        function updateFraisAndRefresh() {
            var fraisInput = document.getElementById('whatsappFraisInput');
            var f = parseFloat(fraisInput ? fraisInput.value : 0) || 0;
            if (isNaN(f) || f < 0) {
                showToast('error', 'Montant invalide');
                return
            }
            var btn = document.querySelector('.frais-section .btn-primary');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mise à jour...'
            }
            apiCall({
                action: 'updateFrais',
                id: APP.currentId,
                frais: f
            }).then(function(r) {
                if (r && r.success) {
                    showToast('success', 'Frais mis à jour : ' + formatMoney(f));
                    return apiCall({
                        action: 'getLivraison',
                        id: APP.currentId
                    })
                } else {
                    showToast('error', (r && r.message) || 'Erreur');
                    if (btn) {
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fas fa-sync-alt"></i> Mettre à jour'
                    }
                    return null
                }
            }).then(function(ref) {
                if (ref && ref.success && ref.livraison) {
                    buildWhatsappModal(ref.livraison);
                    loadData()
                }
            }).catch(function(err) {
                console.error(err);
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-sync-alt"></i> Mettre à jour'
                }
            })
        }

        function closeWhatsappModal() {
            document.getElementById('whatsappModal').classList.remove('active')
        }

        function copyConfirmLink() {
            var i = document.getElementById('whatsappLinkInput');
            if (i) {
                i.select();
                document.execCommand('copy');
                showToast('success', 'Lien copié !')
            }
        }

        function sendWhatsappMessage() {
            var u = document.getElementById('btnSendWhatsapp') ? document.getElementById('btnSendWhatsapp').getAttribute('data-whatsapp-url') : '';
            if (u) {
                window.open(u, '_blank');
                showToast('success', 'WhatsApp ouvert !');
                logCommunication(APP.currentId, 'whatsapp');
                setTimeout(closeWhatsappModal, 500)
            } else showToast('error', 'Lien non disponible')
        }

        function openCallModal(id) {
            APP.currentId = id;
            var body = document.getElementById('callModalBody');
            body.innerHTML = '<div class="empty-state"><i class="fas fa-spinner fa-spin"></i><p>Chargement...</p></div>';
            document.getElementById('callModal').classList.add('active');
            apiCall({
                action: 'getLivraison',
                id: id
            }).then(function(r) {
                if (!r || !r.livraison) {
                    body.innerHTML = '<div class="empty-state"><p>Erreur</p></div>';
                    return
                }
                var l = r.livraison;
                body.innerHTML = '<div style="text-align:center;margin-bottom:20px;"><div style="width:70px;height:70px;border-radius:50%;background:rgba(34,197,94,0.1);margin:0 auto;display:flex;align-items:center;justify-content:center;"><i class="fas fa-phone-alt fa-pulse" style="font-size:1.8rem;color:#22c55e;"></i></div></div><div class="form-group" style="text-align:center;"><label>Client</label><p style="font-size:1.2rem;"><strong>' + escapeHtml(l.client_nom || 'Client') + '</strong></p></div><div class="form-group" style="text-align:center;"><label>Numéro</label><p style="font-size:1.5rem;font-weight:700;color:#22c55e;">' + escapeHtml(formatPhoneDisplay(l.client_tel)) + '</p></div><div class="form-group" style="text-align:center;"><label>Commande</label><p><strong>' + escapeHtml(l.numero_commande) + '</strong></p><p style="color:var(--gold);">Total: <strong>' + formatMoney(parseFloat(l.montant_total) + parseFloat(l.frais_livraison || 0)) + '</strong></p></div>';
                document.getElementById('btnCallClient').setAttribute('data-phone-number', formatPhoneCall(l.client_tel))
            })
        }

        function closeCallModal() {
            document.getElementById('callModal').classList.remove('active')
        }

        function initiateCall() {
            var n = document.getElementById('btnCallClient') ? document.getElementById('btnCallClient').getAttribute('data-phone-number') : '';
            if (n) {
                window.location.href = 'tel:' + n;
                logCommunication(APP.currentId, 'appel');
                showToast('success', 'Appel...');
                setTimeout(closeCallModal, 800)
            }
        }

        function logCommunication(id, type) {
            try {
                apiCall({
                    action: 'logCommunication',
                    id: id,
                    type: type
                })
            } catch (e) {}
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
            var c = document.getElementById('toastContainer');
            if (c) {
                c.appendChild(t);
                setTimeout(function() {
                    t.style.opacity = '0';
                    t.style.transition = 'opacity .3s';
                    setTimeout(function() {
                        if (t.parentNode) t.parentNode.removeChild(t)
                    }, 300)
                }, 3000)
            }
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
            var mt = document.getElementById('menuToggle');
            var sb = document.querySelector('.sidebar');
            var sc = document.getElementById('sidebarClose');
            if (mt && sb) mt.addEventListener('click', function() {
                sb.classList.toggle('open')
            });
            if (sc && sb) sc.addEventListener('click', function() {
                sb.classList.remove('open')
            });
            ['detailModal', 'statutModal', 'livreurModal', 'whatsappModal', 'callModal'].forEach(function(id) {
                var el = document.getElementById(id);
                if (el) el.addEventListener('click', function(e) {
                    if (e.target === e.currentTarget) el.classList.remove('active')
                })
            });
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeDetailModal();
                    closeStatutModal();
                    closeLivreurModal();
                    closeWhatsappModal();
                    closeCallModal();
                    var dm = document.getElementById('distanceModalOverlay');
                    if (dm) dm.remove()
                }
            });
            loadStats();
            loadData()
        });
    </script>
</body>

</html>