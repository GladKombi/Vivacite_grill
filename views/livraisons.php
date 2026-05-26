<?php

/**
 * ============================================
 * GESTION DES LIVRAISONS - VIVACITÉ GRILL
 * ============================================
 * Accessible par : Admin, Manager
 * 
 * Fonctionnalités :
 * - Liste des livraisons avec filtres
 * - Assignation de livreur
 * - Changement de statut
 * - Modification distance/temps
 * - Paiement automatique à la livraison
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
    $id = $_POST['id'] ?? $_GET['id'] ?? null;
    $search = $_POST['search'] ?? $_GET['search'] ?? '';
    $page = max(1, (int)($_POST['page'] ?? $_GET['page'] ?? 1));
    $perPage = (int)($_POST['perPage'] ?? $_GET['perPage'] ?? 15);
    $statutFilter = $_POST['statut'] ?? $_GET['statut'] ?? '';
    $dateFrom = $_POST['date_from'] ?? $_GET['date_from'] ?? '';
    $dateTo = $_POST['date_to'] ?? $_GET['date_to'] ?? '';

    try {
        require_once __DIR__ . '/../models/select/select-livraisons.php';

        switch ($action) {
            case 'getSectionData':
                echo json_encode(getLivraisonsData($search, $page, $perPage, $statutFilter, $dateFrom, $dateTo));
                break;

            case 'getLivraison':
                echo json_encode(getLivraisonById($id));
                break;

            case 'getStats':
                echo json_encode(getStatsLivraisons());
                break;

            case 'getLivreurs':
                echo json_encode(getLivreursDisponibles());
                break;

            case 'changeStatut':
                $statut = $_POST['statut'] ?? '';
                echo json_encode(changeStatutLivraisonDirect($id, $statut));
                break;

            case 'assignerLivreur':
                $livreur_id = (int)($_POST['livreur_id'] ?? 0);
                echo json_encode(assignerLivreurDirect($id, $livreur_id));
                break;

            case 'updateDistance':
                $distance = $_POST['distance'] ?? null;
                $temps = $_POST['temps'] ?? null;
                echo json_encode(updateDistanceTemps($id, $distance, $temps));
                break;

            default:
                throw new Exception('Action non reconnue : ' . $action);
        }
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// ============================================
// TRAITEMENT POST (fallback non-AJAX)
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    $action = $_POST['action'] ?? '';

    if ($action === 'change_statut') {
        $result = changeStatutLivraisonDirect($_POST['id'] ?? null, $_POST['statut'] ?? '');
    } elseif ($action === 'assigner_livreur') {
        $result = assignerLivreurDirect($_POST['id'] ?? null, (int)($_POST['livreur_id'] ?? 0));
    } elseif ($action === 'update_distance') {
        $result = updateDistanceTemps($_POST['id'] ?? null, $_POST['distance'] ?? null, $_POST['temps'] ?? null);
    } else {
        $result = ['success' => false, 'message' => 'Action non reconnue'];
    }

    if ($result['success']) {
        $_SESSION['toast_success'] = $result['message'];
    } else {
        $_SESSION['toast_error'] = $result['message'];
    }

    header('Location: livraisons.php');
    exit;
}

// ============================================
// FONCTIONS DE TRAITEMENT DIRECT (API + POST)
// ============================================

function changeStatutLivraisonDirect($id, $statut)
{
    global $pdo;

    $allowed = ['en_attente', 'assignee', 'recuperee', 'en_cours', 'livree', 'annulee'];

    if (!$id || !in_array($statut, $allowed)) {
        return ['success' => false, 'message' => 'Paramètres invalides'];
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT id, commande_id, poste_id, statut as statut_actuel FROM livraisons WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $livraison = $stmt->fetch();

        if (!$livraison) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Livraison non trouvée'];
        }

        // Vérifier qu'un livreur est assigné avant certains statuts
        if (in_array($statut, ['recuperee', 'en_cours', 'livree']) && !$livraison['poste_id']) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Veuillez d\'abord assigner un livreur'];
        }

        // Bloquer les modifications d'une livraison terminée (sauf annulée qui peut être réactivée)
        if ($livraison['statut_actuel'] === 'livree') {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Impossible de modifier une livraison déjà terminée'];
        }

        // Une livraison annulée peut seulement repasser à en_attente
        if ($livraison['statut_actuel'] === 'annulee' && $statut !== 'en_attente') {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Une livraison annulée peut seulement être réactivée (En attente)'];
        }

        // Mettre à jour le statut
        $stmt = $pdo->prepare("UPDATE livraisons SET statut = :statut WHERE id = :id");
        $stmt->execute([':statut' => $statut, ':id' => $id]);

        switch ($statut) {
            case 'recuperee':
            case 'en_cours':
                $stmt = $pdo->prepare("UPDATE livraisons SET date_debut_livraison = NOW() WHERE id = :id AND date_debut_livraison IS NULL");
                $stmt->execute([':id' => $id]);
                $stmt = $pdo->prepare("UPDATE commandes SET statut = 'en_livraison' WHERE id = :id");
                $stmt->execute([':id' => $livraison['commande_id']]);
                break;

            case 'livree':
                $stmt = $pdo->prepare("UPDATE livraisons SET date_fin_livraison = NOW() WHERE id = :id");
                $stmt->execute([':id' => $id]);

                $stmt = $pdo->prepare("
                    SELECT c.montant_total, 
                           COALESCE((SELECT SUM(pc.montant) FROM paiements_commandes pc WHERE pc.commande_id = c.id AND pc.`delete` = 0), 0) as total_paye
                    FROM commandes c WHERE c.id = :cid
                ");
                $stmt->execute([':cid' => $livraison['commande_id']]);
                $cmd = $stmt->fetch();

                $reste = $cmd['montant_total'] - $cmd['total_paye'];

                if ($reste > 0) {
                    $stmt = $pdo->prepare("INSERT INTO paiements_commandes (commande_id, montant, date_paiement) VALUES (:cid, :montant, NOW())");
                    $stmt->execute([':cid' => $livraison['commande_id'], ':montant' => $reste]);

                    $stmt = $pdo->prepare("INSERT INTO caisses_transactions (type, libelle, montant, date_transaction) VALUES ('recette', :libelle, :montant, NOW())");
                    $stmt->execute([':libelle' => 'Paiement livraison #' . $livraison['commande_id'], ':montant' => $reste]);

                    $stmt = $pdo->prepare("UPDATE commandes SET statut = 'payee' WHERE id = :id");
                    $stmt->execute([':id' => $livraison['commande_id']]);
                } else {
                    $stmt = $pdo->prepare("UPDATE commandes SET statut = 'livree' WHERE id = :id");
                    $stmt->execute([':id' => $livraison['commande_id']]);
                }

                $stmt = $pdo->prepare("UPDATE clients SET date_derniere_visite = NOW() WHERE id = (SELECT client_id FROM commandes WHERE id = :cid)");
                $stmt->execute([':cid' => $livraison['commande_id']]);
                break;

            case 'annulee':
                $stmt = $pdo->prepare("UPDATE commandes SET statut = 'en_attente' WHERE id = :id");
                $stmt->execute([':id' => $livraison['commande_id']]);
                break;

            case 'en_attente':
                // Réactiver une livraison annulée
                if ($livraison['statut_actuel'] === 'annulee') {
                    $stmt = $pdo->prepare("UPDATE commandes SET statut = 'en_attente' WHERE id = :id");
                    $stmt->execute([':id' => $livraison['commande_id']]);
                }
                break;
        }

        $pdo->commit();

        $labels = [
            'en_attente' => 'En attente',
            'assignee' => 'Assignée',
            'recuperee' => 'Récupérée',
            'en_cours' => 'En cours',
            'livree' => 'Livrée',
            'annulee' => 'Annulée'
        ];

        return ['success' => true, 'message' => 'Statut : ' . ($labels[$statut] ?? $statut)];
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => 'Erreur : ' . $e->getMessage()];
    }
}

function assignerLivreurDirect($livraison_id, $livreur_id)
{
    global $pdo;

    if (!$livraison_id || !$livreur_id) {
        return ['success' => false, 'message' => 'Livraison et livreur requis'];
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT id, statut, commande_id FROM livraisons WHERE id = :id");
        $stmt->execute([':id' => $livraison_id]);
        $livraison = $stmt->fetch();

        if (!$livraison) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Livraison non trouvée'];
        }

        if ($livraison['statut'] !== 'en_attente') {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Seules les livraisons en attente peuvent être assignées'];
        }

        $stmt = $pdo->prepare("SELECT id, nom, prenom, statut FROM employes WHERE id = :id AND `delete` = 0");
        $stmt->execute([':id' => $livreur_id]);
        $employe = $stmt->fetch();

        if (!$employe) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Employé non trouvé'];
        }

        $stmt = $pdo->query("SELECT id FROM postes WHERE nom_poste LIKE '%livreur%' AND `delete` = 0 LIMIT 1");
        $poste_id = $stmt->fetchColumn();

        if (!$poste_id) {
            $stmt = $pdo->prepare("INSERT INTO postes (nom_poste, description) VALUES ('Livreur/Livreuse', 'Livraison des commandes')");
            $stmt->execute();
            $poste_id = $pdo->lastInsertId();
        }

        $stmt = $pdo->prepare("SELECT id, poste_id FROM contrats WHERE employe_id = :eid AND statut = 'actif' LIMIT 1");
        $stmt->execute([':eid' => $livreur_id]);
        $contrat = $stmt->fetch();

        if ($contrat) {
            if ($contrat['poste_id'] != $poste_id) {
                $stmt = $pdo->prepare("UPDATE contrats SET poste_id = :poste_id WHERE id = :id");
                $stmt->execute([':poste_id' => $poste_id, ':id' => $contrat['id']]);
            }
        } else {
            $stmt = $pdo->prepare("INSERT INTO contrats (employe_id, type_contrat, salaire_mensuel, date_debut, poste_id, statut, password_hash) VALUES (:eid, 'cdi', 150000, CURDATE(), :poste_id, 'actif', :pwd)");
            $stmt->execute([':eid' => $livreur_id, ':poste_id' => $poste_id, ':pwd' => password_hash('123456', PASSWORD_DEFAULT)]);
        }

        $stmt = $pdo->prepare("UPDATE livraisons SET poste_id = :poste_id, statut = 'assignee' WHERE id = :id AND statut = 'en_attente'");
        $stmt->execute([':poste_id' => $poste_id, ':id' => $livraison_id]);

        if ($stmt->rowCount() === 0) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Échec de l\'assignation'];
        }

        $stmt = $pdo->prepare("UPDATE commandes SET statut = 'confirmee' WHERE id = :id");
        $stmt->execute([':id' => $livraison['commande_id']]);

        $pdo->commit();

        return ['success' => true, 'message' => 'Livreur ' . $employe['prenom'] . ' ' . $employe['nom'] . ' assigné !'];
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => 'Erreur : ' . $e->getMessage()];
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
            $updates[] = "distance_estimee = :distance";
            $params[':distance'] = (float)$distance;
        }
        if ($temps !== null && $temps !== '') {
            $updates[] = "temps_estime = :temps";
            $params[':temps'] = (int)$temps;
        }

        if (empty($updates)) return ['success' => false, 'message' => 'Aucune donnée'];

        $sql = "UPDATE livraisons SET " . implode(', ', $updates) . " WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return ['success' => true, 'message' => 'Distance/Temps mis à jour'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Erreur : ' . $e->getMessage()];
    }
}

// ============================================
// CHARGEMENT INITIAL
// ============================================
require_once __DIR__ . '/../models/select/select-livraisons.php';
$stats = getStatsLivraisons();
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

        .stats-bar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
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
            cursor: pointer;
            transition: all 0.2s;
        }

        .stat-card:hover {
            border-color: var(--gold);
        }

        .stat-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
        }

        .stat-icon.orange {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .stat-icon.blue {
            background: rgba(59, 130, 246, 0.1);
            color: var(--info);
        }

        .stat-icon.green {
            background: rgba(34, 197, 94, 0.1);
            color: var(--success);
        }

        .stat-icon.gold {
            background: rgba(212, 175, 55, 0.1);
            color: var(--gold);
        }

        .stat-icon.purple {
            background: rgba(139, 92, 246, 0.1);
            color: #8b5cf6;
        }

        .stat-info h4 {
            font-size: 0.7rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-info p {
            font-size: 1.2rem;
            font-weight: 700;
        }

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
            font-size: 0.85rem;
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
            min-width: 1000px;
        }

        .data-table thead th {
            padding: 12px 14px;
            text-align: left;
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.3px;
            border-bottom: 1px solid var(--border);
            background: var(--main-bg);
            white-space: nowrap;
        }

        .data-table tbody td {
            padding: 12px 14px;
            font-size: 0.85rem;
            border-bottom: 1px solid var(--border);
        }

        .data-table tbody tr:hover {
            background: rgba(212, 175, 55, 0.02);
            cursor: pointer;
        }

        .data-table tbody tr:last-child td {
            border-bottom: none;
        }

        .status-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-block;
            white-space: nowrap;
        }

        .status-en_attente {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .status-assignee {
            background: rgba(59, 130, 246, 0.1);
            color: var(--info);
        }

        .status-recuperee {
            background: rgba(139, 92, 246, 0.1);
            color: #8b5cf6;
        }

        .status-en_cours {
            background: rgba(245, 158, 11, 0.2);
            color: #d97706;
        }

        .status-livree {
            background: rgba(34, 197, 94, 0.15);
            color: #15803d;
        }

        .status-annulee {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .cell-actions {
            display: flex;
            gap: 4px;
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
            font-size: 0.78rem;
            transition: all 0.2s;
        }

        .action-btn:hover {
            border-color: var(--gold);
            color: var(--gold);
        }

        .action-btn.success:hover {
            border-color: var(--success);
            color: var(--success);
        }

        .pagination-container {
            padding: 16px 20px;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            font-size: 0.85rem;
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
            font-size: 0.85rem;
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
            max-width: 650px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            animation: slideIn 0.25s ease;
        }

        .modal-sm {
            max-width: 420px;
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
            flex-wrap: wrap;
        }

        .form-group {
            margin-bottom: 14px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-size: 0.8rem;
            font-weight: 500;
            color: var(--text-secondary);
        }

        .form-control {
            width: 100%;
            padding: 9px 12px;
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

        .form-row-3 {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 10px;
        }

        .info-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 12px;
            background: var(--main-bg);
            border-radius: 8px;
            font-size: 0.85rem;
        }

        .info-badge i {
            color: var(--gold);
        }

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

            .form-row,
            .form-row-3 {
                grid-template-columns: 1fr;
            }

            .modal {
                width: 95%;
            }

            .stats-bar {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        ::-webkit-scrollbar {
            width: 5px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(0, 0, 0, 0.15);
            border-radius: 3px;
        }
    </style>
</head>

<body>
    <div class="toast-container" id="toastContainer"></div>
    <?php include __DIR__ . '/aside.php'; ?>
    <main class="main">
        <header class="main-header">
            <div class="header-title"><i class="fas fa-motorcycle" style="color: var(--gold);"></i> Gestion des Livraisons</div>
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
                        <p id="statAttente">0</p>
                    </div>
                </div>
                <div class="stat-card" onclick="filterByStatut('assignee')">
                    <div class="stat-icon blue"><i class="fas fa-user-check"></i></div>
                    <div class="stat-info">
                        <h4>Assignées</h4>
                        <p id="statAssignees">0</p>
                    </div>
                </div>
                <div class="stat-card" onclick="filterByStatut('en_cours')">
                    <div class="stat-icon purple"><i class="fas fa-truck"></i></div>
                    <div class="stat-info">
                        <h4>En cours</h4>
                        <p id="statEnCours">0</p>
                    </div>
                </div>
                <div class="stat-card" onclick="filterByStatut('livree')">
                    <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-info">
                        <h4>Livrées (j)</h4>
                        <p id="statLivrees">0</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon gold"><i class="fas fa-calendar-day"></i></div>
                    <div class="stat-info">
                        <h4>Aujourd'hui</h4>
                        <p id="statJour">0</p>
                    </div>
                </div>
            </div>
            <div class="filters-bar">
                <select class="filter-select" id="statutFilter" onchange="applyFilters()">
                    <option value="">Tous les statuts</option>
                    <option value="en_attente">En attente</option>
                    <option value="assignee">Assignée</option>
                    <option value="recuperee">Récupérée</option>
                    <option value="en_cours">En cours</option>
                    <option value="livree">Livrée</option>
                    <option value="annulee">Annulée</option>
                </select>
                <input type="date" class="filter-date" id="dateFrom" onchange="applyFilters()" title="Date début">
                <input type="date" class="filter-date" id="dateTo" onchange="applyFilters()" title="Date fin">
                <div class="search-box"><i class="fas fa-search"></i><input type="text" id="searchInput" placeholder="N° commande, client, adresse..." oninput="performSearch()"></div>
            </div>
            <div class="table-card">
                <div class="table-toolbar">
                    <div class="table-title">Liste des livraisons <span id="tableCount" style="color:var(--text-muted);font-weight:400;">(0)</span></div>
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

    <!-- MODALE DÉTAIL -->
    <div class="modal-overlay" id="detailModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title" id="detailModalTitle">Détail livraison</h3><button class="modal-close" onclick="closeDetailModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body" id="detailModalBody"></div>
            <div class="modal-footer" id="detailModalFooter"></div>
        </div>
    </div>
    <!-- MODALE STATUT -->
    <div class="modal-overlay" id="statutModal">
        <div class="modal modal-sm">
            <div class="modal-header">
                <h3 class="modal-title">Changer le statut</h3><button class="modal-close" onclick="closeStatutModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <div class="form-group"><label>Livraison N° <strong id="statutLivraisonInfo"></strong></label></div>
                <div class="form-group"><label>Statut actuel : <strong id="statutActuel" style="color:var(--gold);"></strong></label></div>
                <div class="form-group"><label>Nouveau statut</label><select class="form-control" id="statutSelect">
                        <option value="en_attente">⏳ En attente</option>
                        <option value="assignee">👤 Assignée</option>
                        <option value="recuperee">📦 Récupérée</option>
                        <option value="en_cours">🛵 En cours</option>
                        <option value="livree">✅ Livrée</option>
                        <option value="annulee">❌ Annulée</option>
                    </select></div>
            </div>
            <div class="modal-footer"><button class="btn btn-secondary" onclick="closeStatutModal()">Annuler</button><button class="btn btn-primary" onclick="submitStatutChange()"><i class="fas fa-arrow-right"></i> Changer</button></div>
        </div>
    </div>
    <!-- MODALE ASSIGNER LIVREUR -->
    <div class="modal-overlay" id="livreurModal">
        <div class="modal modal-sm">
            <div class="modal-header">
                <h3 class="modal-title">Assigner un livreur</h3><button class="modal-close" onclick="closeLivreurModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <div class="form-group"><label>Livraison N° <strong id="livreurLivraisonInfo"></strong></label></div>
                <div class="form-group"><label>Livreur disponible</label><select class="form-control" id="livreurSelect">
                        <option value="">-- Sélectionner un livreur --</option>
                    </select></div>
            </div>
            <div class="modal-footer"><button class="btn btn-secondary" onclick="closeLivreurModal()">Annuler</button><button class="btn btn-success" onclick="submitAssignerLivreur()"><i class="fas fa-user-check"></i> Assigner</button></div>
        </div>
    </div>

    <script>
        const APP = {
            currentPage: 1,
            currentSearch: '',
            perPage: 15,
            currentId: null,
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
            }).format(a || 0).replace('XOF', 'Fc').replace(' ', ' ');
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

        function statutLabel(s) {
            const l = {
                en_attente: 'En attente',
                assignee: 'Assignée',
                recuperee: 'Récupérée',
                en_cours: 'En cours',
                livree: 'Livrée',
                annulee: 'Annulée'
            };
            return l[s] || s;
        }

        async function apiCall(p) {
            try {
                const fd = new URLSearchParams();
                Object.entries(p).forEach(([k, v]) => fd.append(k, v));
                const r = await fetch('livraisons.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: fd
                });
                const ct = r.headers.get('content-type');
                if (!ct || !ct.includes('application/json')) {
                    const t = await r.text();
                    console.error('Non-JSON:', t.substring(0, 200));
                    throw new Error('Réponse invalide');
                }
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
            const r = await apiCall({
                action: 'getSectionData',
                search: APP.currentSearch,
                page: APP.currentPage,
                perPage: APP.perPage,
                statut: document.getElementById('statutFilter')?.value || '',
                date_from: document.getElementById('dateFrom')?.value || '',
                date_to: document.getElementById('dateTo')?.value || ''
            });
            APP.isLoading = false;
            if (r.success) {
                renderTable(r);
                document.getElementById('tableCount').textContent = `(${r.total})`;
            }
        }

        async function loadStats() {
            const r = await apiCall({
                action: 'getStats'
            });
            if (r.success && r.stats) {
                document.getElementById('statAttente').textContent = r.stats.en_attente || 0;
                document.getElementById('statAssignees').textContent = r.stats.assignees || 0;
                document.getElementById('statEnCours').textContent = r.stats.en_cours || 0;
                document.getElementById('statLivrees').textContent = r.stats.livrees_jour || 0;
                document.getElementById('statJour').textContent = r.stats.total_jour || 0;
            }
        }

        function renderTable(data) {
            const c = document.getElementById('tableContent');
            if (!data.items?.length) {
                c.innerHTML = '<div class="empty-state"><i class="fas fa-motorcycle"></i><p>Aucune livraison trouvée</p></div>';
                renderPagination(data);
                return;
            }
            let h = '<table class="data-table"><thead><tr><th>N° Commande</th><th>Client</th><th>Tél</th><th>Adresse</th><th>Livreur</th><th>Dist.</th><th>Statut</th><th>Créée le</th><th>Actions</th></tr></thead><tbody>';
            data.items.forEach(i => {
                const livreurAssigned = i.livreur_nom && i.livreur_nom.trim() !== '';
                const showAssignBtn = !livreurAssigned && i.statut === 'en_attente';
                h += `<tr ondblclick="openDetailModal(${i.id})">
                    <td><strong>${escapeHtml(i.numero_commande)}</strong></td><td>${escapeHtml(i.client_nom||'—')}</td><td><small>${escapeHtml(i.client_tel||'—')}</small></td>
                    <td style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="${escapeHtml(i.adresse_livraison||'')}">${escapeHtml(i.adresse_livraison||'—')}</td>
                    <td>${livreurAssigned?'<span style="color:var(--success);"><i class="fas fa-user-check"></i> '+escapeHtml(i.livreur_nom)+'</span>':'<span style="color:var(--text-muted);"><i class="fas fa-user-times"></i> Non assigné</span>'}</td>
                    <td>${i.distance_estimee?i.distance_estimee+' km':'—'}</td>
                    <td><span class="status-badge status-${i.statut}">${statutLabel(i.statut)}</span></td><td>${formatDate(i.created_at)}</td>
                    <td><div class="cell-actions" onclick="event.stopPropagation()">
                        <button class="action-btn" onclick="openDetailModal(${i.id})" title="Voir détails"><i class="fas fa-eye"></i></button>
                        <button class="action-btn" onclick="openStatutModal(${i.id},'${i.statut}')" title="Changer statut"><i class="fas fa-arrow-right"></i></button>
                        ${showAssignBtn?`<button class="action-btn success" onclick="openLivreurModal(${i.id})" title="Assigner un livreur" style="background:rgba(34,197,94,0.2);border-color:var(--success);"><i class="fas fa-user-plus"></i></button>`:''}
                        <button class="action-btn" onclick="openDistanceModal(${i.id},${i.distance_estimee||0},${i.temps_estime||0})" title="Modifier distance/temps"><i class="fas fa-edit"></i></button>
                    </div></td></tr>`;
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
                else if (i === d.page - 2 || i === d.page + 2) h += '<span style="padding:0 4px;">...</span>';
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

        function filterByStatut(s) {
            document.getElementById('statutFilter').value = s;
            applyFilters();
        }

        async function openDetailModal(id) {
            APP.currentId = id;
            const r = await apiCall({
                action: 'getLivraison',
                id
            });
            if (!r.success || !r.livraison) {
                showToast('error', r.message || 'Erreur');
                return;
            }
            const l = r.livraison;
            document.getElementById('detailModalTitle').textContent = 'Livraison - ' + escapeHtml(l.numero_commande);
            document.getElementById('detailModalBody').innerHTML = `
                <div style="display:flex;gap:12px;margin-bottom:16px;flex-wrap:wrap;">
                    <span class="info-badge"><i class="fas fa-user"></i> ${escapeHtml(l.client_nom||'Inconnu')}</span>
                    <span class="info-badge"><i class="fas fa-phone"></i> ${escapeHtml(l.client_tel||'—')}</span>
                    <span class="info-badge"><i class="fas fa-map-marker-alt"></i> ${escapeHtml(l.adresse_livraison||'—')}</span></div>
                <div class="form-row-3"><div class="form-group"><label>Statut</label><p><span class="status-badge status-${l.statut}">${statutLabel(l.statut)}</span></p></div>
                    <div class="form-group"><label>Livreur</label><p>${l.livreur_nom?'<span style="color:var(--success);">'+escapeHtml(l.livreur_nom)+'</span>':'<span style="color:var(--text-muted);">Non assigné</span>'}</p></div>
                    <div class="form-group"><label>Contact livreur</label><p>${escapeHtml(l.livreur_tel||'—')}</p></div></div>
                <div class="form-row-3"><div class="form-group"><label>Distance</label><p><strong>${l.distance_estimee?l.distance_estimee+' km':'—'}</strong></p></div>
                    <div class="form-group"><label>Temps estimé</label><p><strong>${l.temps_estime?l.temps_estime+' min':'—'}</strong></p></div>
                    <div class="form-group"><label>Frais livraison</label><p><strong>${formatMoney(l.frais_livraison)}</strong></p></div></div>
                <div class="form-row"><div class="form-group"><label>Montant</label><p style="font-size:1.2rem;font-weight:700;color:var(--gold);">${formatMoney(l.montant_total)}</p></div>
                    <div class="form-group"><label>N° Commande</label><p><strong>${escapeHtml(l.numero_commande)}</strong></p></div></div>
                <div class="form-row"><div class="form-group"><label>Début</label><p>${formatDate(l.date_debut_livraison)}</p></div>
                    <div class="form-group"><label>Fin</label><p>${formatDate(l.date_fin_livraison)}</p></div></div>
                ${l.articles?.length?`<div class="form-group"><label>Articles (${l.articles.length})</label><table class="data-table" style="margin-top:6px;"><thead><tr><th>Plat</th><th style="text-align:center;">Qté</th><th style="text-align:right;">Prix</th></tr></thead><tbody>${l.articles.map(a=>`<tr><td>${escapeHtml(a.plat_nom)}</td><td style="text-align:center;">${a.quantite}</td><td style="text-align:right;">${formatMoney(a.prix_unitaire)}</td></tr>`).join('')}</tbody></table></div>`:''}`;
            document.getElementById('detailModalFooter').innerHTML = `<button class="btn btn-secondary" onclick="closeDetailModal()">Fermer</button>
                <button class="btn btn-primary" onclick="closeDetailModal();openStatutModal(${l.id},'${l.statut}')"><i class="fas fa-arrow-right"></i> Changer statut</button>
                ${!l.livreur_nom&&l.statut==='en_attente'?`<button class="btn btn-success" onclick="closeDetailModal();openLivreurModal(${l.id})"><i class="fas fa-user-plus"></i> Assigner livreur</button>`:''}`;
            document.getElementById('detailModal').classList.add('active');
        }

        function closeDetailModal() {
            document.getElementById('detailModal').classList.remove('active');
        }

        function openStatutModal(id, current) {
            APP.currentId = id;
            document.getElementById('statutLivraisonInfo').textContent = '#' + id;
            document.getElementById('statutActuel').textContent = statutLabel(current);
            document.getElementById('statutSelect').value = current;
            document.getElementById('statutModal').classList.add('active');
        }

        function closeStatutModal() {
            document.getElementById('statutModal').classList.remove('active');
        }
        async function submitStatutChange() {
            const statut = document.getElementById('statutSelect').value;
            const r = await apiCall({
                action: 'changeStatut',
                id: APP.currentId,
                statut
            });
            if (r.success) {
                closeStatutModal();
                closeDetailModal();
                loadData();
                loadStats();
                showToast('success', 'Statut : ' + statutLabel(statut));
            } else showToast('error', r.message || 'Erreur');
        }

        async function openLivreurModal(id) {
            APP.currentId = id;
            document.getElementById('livreurLivraisonInfo').textContent = '#' + id;
            const r = await apiCall({
                action: 'getLivreurs'
            });
            if (r.success && r.livreurs) {
                document.getElementById('livreurSelect').innerHTML = '<option value="">-- Sélectionner un livreur --</option>' + r.livreurs.map(l => `<option value="${l.id}">${escapeHtml(l.prenom+' '+l.nom)}${l.telephone?' ('+l.telephone+')':''}</option>`).join('');
            }
            document.getElementById('livreurModal').classList.add('active');
        }

        function closeLivreurModal() {
            document.getElementById('livreurModal').classList.remove('active');
        }
        async function submitAssignerLivreur() {
            const livreur_id = document.getElementById('livreurSelect').value;
            if (!livreur_id) {
                showToast('error', 'Sélectionnez un livreur');
                return;
            }
            const r = await apiCall({
                action: 'assignerLivreur',
                id: APP.currentId,
                livreur_id
            });
            if (r.success) {
                closeLivreurModal();
                closeDetailModal();
                loadData();
                loadStats();
                showToast('success', 'Livreur assigné !');
            } else showToast('error', r.message || 'Erreur');
        }

        function openDistanceModal(id, distance, temps) {
            APP.currentId = id;
            const modalHtml = `<div class="modal-overlay active" id="distanceModalOverlay" onclick="closeDistanceModal(event)"><div class="modal modal-sm" onclick="event.stopPropagation()"><div class="modal-header"><h3 class="modal-title"><i class="fas fa-edit"></i> Modifier distance/temps</h3><button class="modal-close" onclick="closeDistanceModal()">&times;</button></div><div class="modal-body"><div class="form-group"><label>Livraison N° <strong>#${id}</strong></label></div><div class="form-row"><div class="form-group"><label>Distance estimée (km)</label><input type="number" class="form-control" id="distanceInput" value="${distance||''}" placeholder="Ex: 3.5" step="0.1" min="0"></div><div class="form-group"><label>Temps estimé (minutes)</label><input type="number" class="form-control" id="tempsInput" value="${temps||''}" placeholder="Ex: 25" step="1" min="0"></div></div></div><div class="modal-footer"><button class="btn btn-secondary" onclick="closeDistanceModal()">Annuler</button><button class="btn btn-primary" onclick="submitDistance()"><i class="fas fa-save"></i> Enregistrer</button></div></div></div>`;
            const oldModal = document.getElementById('distanceModalOverlay');
            if (oldModal) oldModal.remove();
            document.body.insertAdjacentHTML('beforeend', modalHtml);
            setTimeout(() => document.getElementById('distanceInput')?.focus(), 300);
        }

        function closeDistanceModal(event) {
            if (event && event.target !== event.currentTarget) return;
            const modal = document.getElementById('distanceModalOverlay');
            if (modal) modal.remove();
        }
        async function submitDistance() {
            const distance = document.getElementById('distanceInput')?.value || '';
            const temps = document.getElementById('tempsInput')?.value || '';
            if (!distance && !temps) {
                showToast('warning', 'Veuillez remplir au moins un champ');
                return;
            }
            const r = await apiCall({
                action: 'updateDistance',
                id: APP.currentId,
                distance: distance || null,
                temps: temps || null
            });
            if (r.success) {
                closeDistanceModal();
                loadData();
                showToast('success', 'Distance/Temps mis à jour');
            } else showToast('error', r.message || 'Erreur');
        }

        function showToast(type, msg) {
            const icons = {
                success: 'fa-check-circle',
                error: 'fa-times-circle',
                warning: 'fa-exclamation-triangle',
                info: 'fa-info-circle'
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
            ['detailModal', 'statutModal', 'livreurModal'].forEach(id => document.getElementById(id).addEventListener('click', e => {
                if (e.target === e.currentTarget) document.getElementById(id).classList.remove('active');
            }));
            document.addEventListener('keydown', e => {
                if (e.key === 'Escape') {
                    closeDetailModal();
                    closeStatutModal();
                    closeLivreurModal();
                    const dm = document.getElementById('distanceModalOverlay');
                    if (dm) dm.remove();
                }
            });
            await loadStats();
            await loadData();
        });
    </script>
</body>

</html>