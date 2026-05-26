<?php

/**
 * ============================================
 * ESPACE LIVREUR - VIVACITÉ GRILL
 * ============================================
 * Accessible par : Employé ayant le poste de Livreur
 * Fonctionnalités :
 * - Voir les livraisons assignées
 * - Changer le statut (récupérer, en route, livré)
 * - Paiement automatique à la livraison
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

// Vérifier l'authentification
// Par celle-ci :
if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

// Vérifier que l'utilisateur a le droit d'accéder
$allowedRoles = ['admin', 'manager', 'serveur', 'livreur'];
if (!in_array($_SESSION['user_role'] ?? '', $allowedRoles)) {
    header('Location: dashboard.php');
    exit;
}

$currentUser = getCurrentUser();
$currentEmployeId = $_SESSION['employe_id'] ?? null;

// Vérifier que l'utilisateur est bien un livreur
$isLivreur = false;
$livreurInfo = null;

if ($currentEmployeId) {
    $stmt = $pdo->prepare("
        SELECT e.id, e.nom, e.prenom, p.nom_poste, p.id as poste_id
        FROM employes e
        JOIN contrats ct ON e.id = ct.employe_id AND ct.statut = 'actif'
        JOIN postes p ON ct.poste_id = p.id
        WHERE e.id = :eid AND p.nom_poste LIKE '%livreur%' AND e.statut = 'actif'
        LIMIT 1
    ");
    $stmt->execute([':eid' => $currentEmployeId]);
    $livreurInfo = $stmt->fetch();
    $isLivreur = ($livreurInfo !== false);
}

// ============================================
// API ENDPOINT
// ============================================
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    header('Content-Type: application/json');
    session_write_close();

    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    $id = $_POST['id'] ?? $_GET['id'] ?? null;

    try {
        switch ($action) {
            case 'getMesLivraisons':
                echo json_encode(getLivraisonsLivreur($currentEmployeId));
                break;

            case 'getLivraisonDetail':
                echo json_encode(getLivraisonDetailLivreur($id, $currentEmployeId));
                break;

            case 'changeStatut':
                $statut = $_POST['statut'] ?? '';
                echo json_encode(changerStatutLivraison($id, $statut, $currentEmployeId));
                break;

            case 'getStats':
                echo json_encode(getStatsLivreur($currentEmployeId));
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
    $action = $_POST['action'] ?? '';

    if ($action === 'changeStatut') {
        $result = changerStatutLivraison($_POST['id'] ?? null, $_POST['statut'] ?? '', $currentEmployeId);
        if ($result['success']) {
            $_SESSION['toast_success'] = $result['message'];
        } else {
            $_SESSION['toast_error'] = $result['message'];
        }
    }

    header('Location: livreur.php');
    exit;
}

// ============================================
// FONCTIONS
// ============================================

function getLivraisonsLivreur($livreurId)
{
    global $pdo;

    try {
        $stmt = $pdo->prepare("
            SELECT ct.poste_id FROM contrats ct
            JOIN postes p ON ct.poste_id = p.id
            WHERE ct.employe_id = :eid AND ct.statut = 'actif' AND p.nom_poste LIKE '%livreur%'
            LIMIT 1
        ");
        $stmt->execute([':eid' => $livreurId]);
        $poste_id = $stmt->fetchColumn();

        if (!$poste_id) {
            return ['success' => true, 'livraisons' => [], 'total' => 0];
        }

        $stmt = $pdo->prepare("
            SELECT l.*, 
                   c.numero_commande, c.montant_total, c.statut as commande_statut,
                   cl.nom_complet as client_nom, cl.telephone as client_tel,
                   (SELECT COALESCE(SUM(pc.montant), 0) FROM paiements_commandes pc WHERE pc.commande_id = c.id AND pc.`delete` = 0) as total_paye
            FROM livraisons l
            JOIN commandes c ON l.commande_id = c.id AND c.`delete` = 0
            LEFT JOIN clients cl ON c.client_id = cl.id
            WHERE l.poste_id = :poste_id
            AND l.statut IN ('assignee', 'recuperee', 'en_cours')
            ORDER BY 
                CASE l.statut 
                    WHEN 'en_cours' THEN 1 
                    WHEN 'recuperee' THEN 2 
                    WHEN 'assignee' THEN 3 
                END,
                l.created_at DESC
        ");
        $stmt->execute([':poste_id' => $poste_id]);
        $livraisons = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return ['success' => true, 'livraisons' => $livraisons, 'total' => count($livraisons)];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function getLivraisonDetailLivreur($id, $livreurId)
{
    global $pdo;

    if (!$id) return ['success' => false, 'message' => 'ID requis'];

    try {
        $stmt = $pdo->prepare("
            SELECT ct.poste_id FROM contrats ct
            JOIN postes p ON ct.poste_id = p.id
            WHERE ct.employe_id = :eid AND ct.statut = 'actif' AND p.nom_poste LIKE '%livreur%'
            LIMIT 1
        ");
        $stmt->execute([':eid' => $livreurId]);
        $poste_id = $stmt->fetchColumn();

        $stmt = $pdo->prepare("
            SELECT l.*, 
                   c.numero_commande, c.montant_total, c.statut as commande_statut,
                   cl.nom_complet as client_nom, cl.telephone as client_tel, cl.email as client_email,
                   (SELECT COALESCE(SUM(pc.montant), 0) FROM paiements_commandes pc WHERE pc.commande_id = c.id AND pc.`delete` = 0) as total_paye
            FROM livraisons l
            JOIN commandes c ON l.commande_id = c.id
            LEFT JOIN clients cl ON c.client_id = cl.id
            WHERE l.id = :id AND l.poste_id = :poste_id
        ");
        $stmt->execute([':id' => $id, ':poste_id' => $poste_id]);
        $livraison = $stmt->fetch();

        if (!$livraison) return ['success' => false, 'message' => 'Livraison non trouvée'];

        // Articles de la commande
        $stmt = $pdo->prepare("
            SELECT dc.*, p.nom as plat_nom
            FROM details_commandes dc
            JOIN plats p ON dc.plat_id = p.id
            WHERE dc.commande_id = :cid AND dc.`delete` = 0
        ");
        $stmt->execute([':cid' => $livraison['commande_id']]);
        $livraison['articles'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return ['success' => true, 'livraison' => $livraison];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function changerStatutLivraison($id, $statut, $livreurId)
{
    global $pdo;

    $allowed = ['recuperee', 'en_cours', 'livree'];

    if (!$id || !in_array($statut, $allowed)) {
        return ['success' => false, 'message' => 'Statut invalide'];
    }

    try {
        $pdo->beginTransaction();

        // Vérifier que c'est bien la livraison du livreur
        $stmt = $pdo->prepare("
            SELECT ct.poste_id FROM contrats ct
            JOIN postes p ON ct.poste_id = p.id
            WHERE ct.employe_id = :eid AND ct.statut = 'actif' AND p.nom_poste LIKE '%livreur%'
            LIMIT 1
        ");
        $stmt->execute([':eid' => $livreurId]);
        $poste_id = $stmt->fetchColumn();

        if (!$poste_id) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Vous n\'avez pas de poste de livreur actif'];
        }

        // Récupérer la livraison avec les infos de la commande
        $stmt = $pdo->prepare("
            SELECT l.*, c.montant_total, c.id as commande_id, c.client_id,
                   (SELECT COALESCE(SUM(pc.montant), 0) FROM paiements_commandes pc WHERE pc.commande_id = c.id AND pc.`delete` = 0) as total_paye
            FROM livraisons l
            JOIN commandes c ON l.commande_id = c.id
            WHERE l.id = :id AND l.poste_id = :poste_id
        ");
        $stmt->execute([':id' => $id, ':poste_id' => $poste_id]);
        $livraison = $stmt->fetch();

        if (!$livraison) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Cette livraison ne vous est pas assignée'];
        }

        // Vérifier la progression logique des statuts
        $progression = [
            'assignee' => ['recuperee'],
            'recuperee' => ['en_cours'],
            'en_cours' => ['livree']
        ];

        if (isset($progression[$livraison['statut']]) && !in_array($statut, $progression[$livraison['statut']])) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Progression de statut invalide'];
        }

        // Mettre à jour le statut de la livraison
        $stmt = $pdo->prepare("UPDATE livraisons SET statut = :statut WHERE id = :id");
        $stmt->execute([':statut' => $statut, ':id' => $id]);

        $reste_a_payer = 0;

        switch ($statut) {
            case 'recuperee':
                $stmt = $pdo->prepare("UPDATE livraisons SET date_debut_livraison = NOW() WHERE id = :id AND date_debut_livraison IS NULL");
                $stmt->execute([':id' => $id]);
                $stmt = $pdo->prepare("UPDATE commandes SET statut = 'en_livraison' WHERE id = :id");
                $stmt->execute([':id' => $livraison['commande_id']]);
                break;

            case 'en_cours':
                $stmt = $pdo->prepare("UPDATE livraisons SET date_debut_livraison = NOW() WHERE id = :id AND date_debut_livraison IS NULL");
                $stmt->execute([':id' => $id]);
                $stmt = $pdo->prepare("UPDATE commandes SET statut = 'en_livraison' WHERE id = :id");
                $stmt->execute([':id' => $livraison['commande_id']]);
                break;

            case 'livree':
                // Mettre la date de fin
                $stmt = $pdo->prepare("UPDATE livraisons SET date_fin_livraison = NOW() WHERE id = :id");
                $stmt->execute([':id' => $id]);

                $commande_id = $livraison['commande_id'];
                $montant_total = $livraison['montant_total'];
                $total_deja_paye = $livraison['total_paye'];
                $reste_a_payer = $montant_total - $total_deja_paye;

                // Enregistrer le paiement automatique si reste à payer
                if ($reste_a_payer > 0) {
                    // 1. Paiement
                    $stmt = $pdo->prepare("INSERT INTO paiements_commandes (commande_id, montant, date_paiement) VALUES (:cid, :montant, NOW())");
                    $stmt->execute([':cid' => $commande_id, ':montant' => $reste_a_payer]);

                    // 2. Caisse
                    $stmt = $pdo->prepare("INSERT INTO caisses_transactions (type, libelle, montant, employe_id, date_transaction) VALUES ('recette', :libelle, :montant, :eid, NOW())");
                    $stmt->execute([
                        ':libelle' => 'Paiement livraison - Cde #' . $commande_id,
                        ':montant' => $reste_a_payer,
                        ':eid' => $livreurId
                    ]);

                    // 3. Commande payée
                    $stmt = $pdo->prepare("UPDATE commandes SET statut = 'payee' WHERE id = :id");
                    $stmt->execute([':id' => $commande_id]);
                } else {
                    // Déjà payée
                    $stmt = $pdo->prepare("UPDATE commandes SET statut = 'livree' WHERE id = :id");
                    $stmt->execute([':id' => $commande_id]);
                }

                // Mettre à jour le client
                if ($livraison['client_id']) {
                    $stmt = $pdo->prepare("UPDATE clients SET date_derniere_visite = NOW() WHERE id = :id");
                    $stmt->execute([':id' => $livraison['client_id']]);
                }
                break;
        }

        $pdo->commit();

        $labels = ['recuperee' => 'Récupérée', 'en_cours' => 'En cours', 'livree' => 'Livrée'];
        $message = 'Statut : ' . $labels[$statut];

        if ($statut === 'livree' && $reste_a_payer > 0) {
            $message .= ' - Paiement de ' . number_format($reste_a_payer, 0, ',', ' ') . ' Fc enregistré ✅';
        }

        return ['success' => true, 'message' => $message];
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => 'Erreur : ' . $e->getMessage()];
    }
}

function getStatsLivreur($livreurId)
{
    global $pdo;

    try {
        $stmt = $pdo->prepare("
            SELECT ct.poste_id FROM contrats ct
            JOIN postes p ON ct.poste_id = p.id
            WHERE ct.employe_id = :eid AND ct.statut = 'actif' AND p.nom_poste LIKE '%livreur%'
            LIMIT 1
        ");
        $stmt->execute([':eid' => $livreurId]);
        $poste_id = $stmt->fetchColumn();

        $stats = [
            'en_cours' => 0,
            'livrees_jour' => 0,
            'total_jour' => 0,
            'total_mois' => 0,
            'montant_encaisse_jour' => 0
        ];

        if ($poste_id) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM livraisons WHERE poste_id = :pid AND statut IN ('recuperee', 'en_cours')");
            $stmt->execute([':pid' => $poste_id]);
            $stats['en_cours'] = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM livraisons WHERE poste_id = :pid AND statut = 'livree' AND DATE(date_fin_livraison) = CURDATE()");
            $stmt->execute([':pid' => $poste_id]);
            $stats['livrees_jour'] = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM livraisons WHERE poste_id = :pid AND DATE(created_at) = CURDATE()");
            $stmt->execute([':pid' => $poste_id]);
            $stats['total_jour'] = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM livraisons WHERE poste_id = :pid AND MONTH(created_at) = MONTH(CURDATE())");
            $stmt->execute([':pid' => $poste_id]);
            $stats['total_mois'] = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("
                SELECT COALESCE(SUM(pc.montant), 0)
                FROM paiements_commandes pc
                JOIN commandes c ON pc.commande_id = c.id
                JOIN livraisons l ON c.id = l.commande_id
                WHERE l.poste_id = :pid AND DATE(pc.date_paiement) = CURDATE() AND pc.`delete` = 0
            ");
            $stmt->execute([':pid' => $poste_id]);
            $stats['montant_encaisse_jour'] = (float)$stmt->fetchColumn();
        }

        return ['success' => true, 'stats' => $stats];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// Toasts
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
    <title>Vivacité Grill - Espace Livreur</title>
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
            --gold: #d4af37;
            --gold-light: #e5c158;
            --bg: #f5f5f5;
            --card: #ffffff;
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
            --bg: #121212;
            --card: #1e1e1e;
            --text: #ffffff;
            --text-secondary: #cccccc;
            --text-muted: #888888;
            --border: #333333;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
        }

        .top-bar {
            background: var(--card);
            border-bottom: 1px solid var(--border);
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }

        .top-bar-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .top-bar-title {
            font-size: 1.1rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .top-bar-actions {
            display: flex;
            gap: 8px;
            align-items: center;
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
            text-decoration: none;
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

        .btn-outline {
            background: transparent;
            color: var(--text-secondary);
            border-color: var(--border);
        }

        .btn-outline:hover {
            border-color: var(--gold);
            color: var(--gold);
        }

        .btn-icon {
            width: 36px;
            height: 36px;
            padding: 0;
            justify-content: center;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 24px 16px;
        }

        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 12px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 18px;
            text-align: center;
        }

        .stat-card .stat-icon {
            font-size: 1.6rem;
            margin-bottom: 8px;
        }

        .stat-card .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
        }

        .stat-card .stat-label {
            font-size: 0.72rem;
            color: var(--text-muted);
            margin-top: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .section-title {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .livraison-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 16px 20px;
            margin-bottom: 12px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .livraison-card:hover {
            border-color: var(--gold);
            box-shadow: var(--shadow);
        }

        .livraison-card.urgent {
            border-left: 4px solid var(--warning);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }

        .card-num {
            font-weight: 700;
            font-size: 1rem;
            color: var(--gold);
        }

        .status-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-block;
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

        .card-info {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
            font-size: 0.85rem;
            color: var(--text-secondary);
            margin-bottom: 10px;
        }

        .card-info span {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .card-info i {
            color: var(--gold);
            width: 14px;
            text-align: center;
        }

        .card-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-muted);
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 16px;
            display: block;
            opacity: 0.4;
        }

        .empty-state h3 {
            margin-bottom: 8px;
            color: var(--text);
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
            background: var(--card);
            border-radius: 12px;
            width: 90%;
            max-width: 550px;
            max-height: 85vh;
            overflow-y: auto;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            animation: slideIn 0.25s ease;
        }

        .modal-header {
            padding: 16px 20px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            background: var(--card);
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
            background: var(--card);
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
            background: var(--card);
            flex-wrap: wrap;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 9px 0;
            border-bottom: 1px solid var(--border);
            font-size: 0.88rem;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            color: var(--text-muted);
        }

        .info-value {
            font-weight: 500;
            text-align: right;
        }

        .info-value a {
            color: var(--info);
            text-decoration: none;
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
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
            animation: slideInR 0.3s ease;
            max-width: 400px;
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

        .toast-info {
            background: var(--info);
        }

        .toast-warning {
            background: var(--warning);
            color: #000;
        }

        @media (max-width: 600px) {
            .top-bar {
                padding: 10px 16px;
            }

            .container {
                padding: 16px 12px;
            }

            .card-actions .btn {
                flex: 1;
                justify-content: center;
            }

            .modal {
                width: 95%;
            }
        }

        /* Styles supplémentaires pour la modale de confirmation */
        #confirmModal .modal-sm {
            max-width: 400px;
        }

        #confirmModal .modal-body {
            text-align: center;
            padding: 24px 20px;
        }

        #confirmModal .modal-body p {
            font-size: 0.95rem;
            line-height: 1.5;
            color: var(--text);
        }

        #confirmModal .modal-footer {
            justify-content: center;
        }

        #confirmModal .modal-footer .btn {
            min-width: 120px;
        }
    </style>
</head>

<body>
    <div class="toast-container" id="toastContainer"></div>

    <!-- TOP BAR -->
    <div class="top-bar">
        <div class="top-bar-left">
            <a href="dashboard.php" class="btn btn-outline btn-icon" title="Retour">
                <i class="fas fa-arrow-left"></i>
            </a>
            <span class="top-bar-title">
                <i class="fas fa-motorcycle" style="color: var(--gold);"></i>
                Espace Livreur
                <?php if ($livreurInfo): ?>
                    <small style="font-weight:400;color:var(--text-muted);font-size:0.85rem;">
                        - <?php echo h($livreurInfo['prenom'] . ' ' . $livreurInfo['nom']); ?>
                    </small>
                <?php endif; ?>
            </span>
        </div>
        <div class="top-bar-actions">
            <button class="btn btn-outline btn-icon" id="themeToggle" title="Thème">
                <i class="fas fa-moon"></i>
            </button>
            <a href="../models/logout.php" class="btn btn-outline" style="color:var(--danger);border-color:var(--danger);">
                <i class="fas fa-sign-out-alt"></i> Déconnexion
            </a>
        </div>
    </div>

    <div class="container">
        <?php if (!$isLivreur): ?>
            <div class="empty-state">
                <i class="fas fa-user-slash"></i>
                <h3>Accès non autorisé</h3>
                <p>Votre compte n'est pas configuré comme livreur.</p>
                <p style="margin-top:8px;font-size:0.9rem;">Contactez votre administrateur pour activer votre poste de livreur.</p>
                <a href="dashboard.php" class="btn btn-primary" style="margin-top:16px;">
                    <i class="fas fa-arrow-left"></i> Retour au tableau de bord
                </a>
            </div>
        <?php else: ?>
            <!-- STATS -->
            <div class="stats-row" id="statsRow">
                <div class="stat-card">
                    <div class="stat-icon">🛵</div>
                    <div class="stat-value" id="statEnCours">0</div>
                    <div class="stat-label">En cours</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">✅</div>
                    <div class="stat-value" id="statLivreesJour">0</div>
                    <div class="stat-label">Livrées aujourd'hui</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">💰</div>
                    <div class="stat-value" id="statEncaisseJour">0 Fc</div>
                    <div class="stat-label">Encaissé aujourd'hui</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">📊</div>
                    <div class="stat-value" id="statTotalMois">0</div>
                    <div class="stat-label">Ce mois</div>
                </div>
            </div>

            <!-- LISTE DES LIVRAISONS -->
            <div class="section-title">
                <i class="fas fa-list" style="color:var(--gold);"></i>
                Mes livraisons en cours
                <span id="nbLivraisons" style="font-size:0.85rem;color:var(--text-muted);font-weight:400;"></span>
            </div>
            <div id="livraisonsList">
                <div class="empty-state">
                    <i class="fas fa-spinner fa-spin"></i>
                    <p>Chargement...</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- MODALE DÉTAIL -->
    <div class="modal-overlay" id="detailModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title" id="detailModalTitle">Détail livraison</h3>
                <button class="modal-close" onclick="closeDetailModal()">&times;</button>
            </div>
            <div class="modal-body" id="detailModalBody"></div>
            <div class="modal-footer" id="detailModalFooter"></div>
        </div>
    </div>

    <!-- MODALE CONFIRMATION -->
    <div class="modal-overlay" id="confirmModal">
        <div class="modal modal-sm">
            <div class="modal-header">
                <h3 class="modal-title" id="confirmModalTitle">Confirmer l'action</h3>
                <button class="modal-close" onclick="closeConfirmModal()">&times;</button>
            </div>
            <div class="modal-body">
                <p id="confirmModalMessage">Êtes-vous sûr de vouloir effectuer cette action ?</p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="closeConfirmModal()">Annuler</button>
                <button class="btn btn-primary" id="confirmModalBtn" onclick="executeConfirmedAction()">
                    <i class="fas fa-check"></i> Confirmer
                </button>
            </div>
        </div>
    </div>

    <script>
        const APP = {
            currentId: null,
            pendingAction: null,
            pendingStatut: null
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
                assignee: 'Assignée',
                recuperee: 'Récupérée',
                en_cours: 'En cours',
                livree: 'Livrée'
            };
            return l[s] || s;
        }

        async function apiCall(p) {
            try {
                const fd = new URLSearchParams();
                Object.entries(p).forEach(([k, v]) => fd.append(k, v));
                const r = await fetch('livreur.php', {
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

        async function loadLivraisons() {
            const r = await apiCall({
                action: 'getMesLivraisons'
            });
            const container = document.getElementById('livraisonsList');

            if (r.success && r.livraisons && r.livraisons.length > 0) {
                document.getElementById('nbLivraisons').textContent = '(' + r.total + ')';
                container.innerHTML = r.livraisons.map(l => {
                    const reste = l.montant_total - (l.total_paye || 0);
                    return `
                <div class="livraison-card ${l.statut === 'en_cours' ? 'urgent' : ''}" onclick="openDetailModal(${l.id})">
                    <div class="card-header">
                        <span class="card-num">#${escapeHtml(l.numero_commande)}</span>
                        <span class="status-badge status-${l.statut}">${statutLabel(l.statut)}</span>
                    </div>
                    <div class="card-info">
                        <span><i class="fas fa-user"></i> ${escapeHtml(l.client_nom||'Inconnu')}</span>
                        <span><i class="fas fa-phone"></i> <a href="tel:${escapeHtml(l.client_tel||'')}" style="color:var(--info);text-decoration:none;" onclick="event.stopPropagation();">${escapeHtml(l.client_tel||'—')}</a></span>
                    </div>
                    <div class="card-info">
                        <span><i class="fas fa-map-marker-alt"></i> ${escapeHtml(l.adresse_livraison||'—')}</span>
                    </div>
                    <div class="card-info">
                        <span><i class="fas fa-money-bill"></i> ${formatMoney(l.montant_total)}</span>
                        ${l.distance_estimee ? `<span><i class="fas fa-road"></i> ${l.distance_estimee} km</span>` : ''}
                        ${l.temps_estime ? `<span><i class="fas fa-clock"></i> ~${l.temps_estime} min</span>` : ''}
                        ${reste > 0 ? `<span style="color:var(--danger);"><i class="fas fa-exclamation-circle"></i> À encaisser: ${formatMoney(reste)}</span>` : ''}
                    </div>
                    <div class="card-actions" onclick="event.stopPropagation()">
                        ${l.statut === 'assignee' ? `
                            <button class="btn btn-primary" onclick="confirmerAction(${l.id},'recuperee','Récupérer la commande','Vous confirmez avoir récupéré la commande chez le restaurateur ?')">
                                <i class="fas fa-box"></i> Récupérer
                            </button>` : ''}
                        ${l.statut === 'recuperee' ? `
                            <button class="btn btn-primary" onclick="confirmerAction(${l.id},'en_cours','En route !','Vous confirmez être en route pour la livraison ?')">
                                <i class="fas fa-motorcycle"></i> En route !
                            </button>` : ''}
                        ${l.statut === 'en_cours' ? `
                            <button class="btn btn-success" onclick="confirmerAction(${l.id},'livree','Livrer la commande','Confirmer la livraison ? Le paiement sera enregistré automatiquement.')">
                                <i class="fas fa-check-circle"></i> Livré !
                            </button>` : ''}
                        <button class="btn btn-outline" onclick="openDetailModal(${l.id})">
                            <i class="fas fa-eye"></i> Détails
                        </button>
                    </div>
                </div>`;
                }).join('');
            } else {
                container.innerHTML = `
                <div class="empty-state">
                    <i class="fas fa-check-circle" style="color:var(--success);"></i>
                    <h3>Aucune livraison en cours</h3>
                    <p>Toutes vos livraisons sont terminées ! 🎉</p>
                </div>`;
            }
        }

        async function loadStats() {
            const r = await apiCall({
                action: 'getStats'
            });
            if (r.success) {
                document.getElementById('statEnCours').textContent = r.stats.en_cours || 0;
                document.getElementById('statLivreesJour').textContent = r.stats.livrees_jour || 0;
                document.getElementById('statEncaisseJour').textContent = formatMoney(r.stats.montant_encaisse_jour || 0);
                document.getElementById('statTotalMois').textContent = r.stats.total_mois || 0;
            }
        }

        // ===== MODALE DE CONFIRMATION =====
        function confirmerAction(id, statut, titre, message) {
            APP.currentId = id;
            APP.pendingStatut = statut;

            document.getElementById('confirmModalTitle').textContent = titre || 'Confirmer l\'action';
            document.getElementById('confirmModalMessage').textContent = message || 'Êtes-vous sûr ?';

            // Personnaliser le bouton selon l'action
            const btn = document.getElementById('confirmModalBtn');
            btn.className = 'btn';

            if (statut === 'livree') {
                btn.classList.add('btn-success');
                btn.innerHTML = '<i class="fas fa-check-circle"></i> Confirmer la livraison';
            } else if (statut === 'recuperee') {
                btn.classList.add('btn-primary');
                btn.innerHTML = '<i class="fas fa-box"></i> Confirmer';
            } else if (statut === 'en_cours') {
                btn.classList.add('btn-primary');
                btn.innerHTML = '<i class="fas fa-motorcycle"></i> En route !';
            } else {
                btn.classList.add('btn-primary');
                btn.innerHTML = '<i class="fas fa-check"></i> Confirmer';
            }

            document.getElementById('confirmModal').classList.add('active');
        }

        function closeConfirmModal() {
            document.getElementById('confirmModal').classList.remove('active');
            APP.pendingStatut = null;
        }

        async function executeConfirmedAction() {
            if (!APP.currentId || !APP.pendingStatut) return;

            const statut = APP.pendingStatut;
            const btn = document.getElementById('confirmModalBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Exécution...';

            const r = await apiCall({
                action: 'changeStatut',
                id: APP.currentId,
                statut
            });

            if (r.success) {
                closeConfirmModal();
                showToast('success', r.message);
                loadLivraisons();
                loadStats();
                closeDetailModal();
            } else {
                showToast('error', r.message);
                btn.disabled = false;
                // Restaurer le bouton
                if (statut === 'livree') {
                    btn.innerHTML = '<i class="fas fa-check-circle"></i> Confirmer la livraison';
                } else {
                    btn.innerHTML = '<i class="fas fa-check"></i> Confirmer';
                }
            }

            APP.pendingStatut = null;
        }

        // ===== MODALE DÉTAIL =====
        async function openDetailModal(id) {
            APP.currentId = id;
            const r = await apiCall({
                action: 'getLivraisonDetail',
                id
            });
            if (!r.success || !r.livraison) {
                showToast('error', r.message || 'Erreur');
                return;
            }
            const l = r.livraison;
            const reste = l.montant_total - (l.total_paye || 0);

            document.getElementById('detailModalTitle').textContent = 'Livraison - ' + escapeHtml(l.numero_commande);
            document.getElementById('detailModalBody').innerHTML = `
            <div class="info-row"><span class="info-label">Client</span><span class="info-value">${escapeHtml(l.client_nom||'—')}</span></div>
            <div class="info-row"><span class="info-label">Téléphone</span><span class="info-value"><a href="tel:${escapeHtml(l.client_tel||'')}">${escapeHtml(l.client_tel||'—')}</a></span></div>
            <div class="info-row"><span class="info-label">Adresse</span><span class="info-value">${escapeHtml(l.adresse_livraison||'—')}</span></div>
            <div class="info-row"><span class="info-label">Statut</span><span class="info-value"><span class="status-badge status-${l.statut}">${statutLabel(l.statut)}</span></span></div>
            <div class="info-row"><span class="info-label">Distance</span><span class="info-value">${l.distance_estimee ? l.distance_estimee + ' km' : '—'}</span></div>
            <div class="info-row"><span class="info-label">Temps estimé</span><span class="info-value">${l.temps_estime ? l.temps_estime + ' min' : '—'}</span></div>
            <div class="info-row"><span class="info-label">Frais livraison</span><span class="info-value">${formatMoney(l.frais_livraison)}</span></div>
            <div class="info-row"><span class="info-label">Montant total</span><span class="info-value" style="font-weight:700;color:var(--gold);font-size:1.1rem;">${formatMoney(l.montant_total)}</span></div>
            <div class="info-row"><span class="info-label">Déjà payé</span><span class="info-value" style="color:var(--success);">${formatMoney(l.total_paye || 0)}</span></div>
            ${reste > 0 ? `<div class="info-row"><span class="info-label">Reste à encaisser</span><span class="info-value" style="color:var(--danger);font-weight:700;">${formatMoney(reste)}</span></div>` : ''}
            <div class="info-row"><span class="info-label">Début</span><span class="info-value">${formatDate(l.date_debut_livraison)}</span></div>
            <div class="info-row"><span class="info-label">Fin</span><span class="info-value">${formatDate(l.date_fin_livraison)}</span></div>
            ${l.articles?.length ? `
            <div style="margin-top:12px;padding-top:8px;border-top:2px solid var(--gold);">
                <strong style="display:block;margin-bottom:8px;">📋 Articles (${l.articles.length})</strong>
                ${l.articles.map(a => `<div class="info-row"><span class="info-label">${escapeHtml(a.plat_nom)} x${a.quantite}</span><span class="info-value">${formatMoney(a.prix_unitaire * a.quantite)}</span></div>`).join('')}
            </div>` : ''}
        `;

            document.getElementById('detailModalFooter').innerHTML = `
            <button class="btn btn-outline" onclick="closeDetailModal()">Fermer</button>
            ${l.statut === 'assignee' ? `<button class="btn btn-primary" onclick="closeDetailModal();confirmerAction(${l.id},'recuperee','Récupérer la commande','Vous confirmez avoir récupéré la commande ?')"><i class="fas fa-box"></i> Récupérer</button>` : ''}
            ${l.statut === 'recuperee' ? `<button class="btn btn-primary" onclick="closeDetailModal();confirmerAction(${l.id},'en_cours','En route !','Vous confirmez être en route ?')"><i class="fas fa-motorcycle"></i> En route</button>` : ''}
            ${l.statut === 'en_cours' ? `<button class="btn btn-success" onclick="closeDetailModal();confirmerAction(${l.id},'livree','Livrer la commande','Confirmer la livraison ? Paiement de ${formatMoney(reste)} automatique.')"><i class="fas fa-check-circle"></i> Livré !</button>` : ''}
        `;

            document.getElementById('detailModal').classList.add('active');
        }

        function closeDetailModal() {
            document.getElementById('detailModal').classList.remove('active');
        }

        function showToast(type, msg) {
            const icons = {
                success: 'fa-check-circle',
                error: 'fa-times-circle',
                info: 'fa-info-circle',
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
            }, 4000);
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

            // Fermeture des modales au clic sur l'overlay
            document.getElementById('detailModal').addEventListener('click', e => {
                if (e.target === e.currentTarget) closeDetailModal();
            });
            document.getElementById('confirmModal').addEventListener('click', e => {
                if (e.target === e.currentTarget) closeConfirmModal();
            });

            // Raccourcis clavier
            document.addEventListener('keydown', e => {
                if (e.key === 'Escape') {
                    closeDetailModal();
                    closeConfirmModal();
                }
            });

            await loadStats();
            await loadLivraisons();

            // Actualisation automatique toutes les 60 secondes
            setInterval(() => {
                loadLivraisons();
                loadStats();
            }, 60000);
        });
    </script>
</body>

</html>