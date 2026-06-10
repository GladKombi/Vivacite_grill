<?php

/**
 * ============================================
 * ESPACE LIVREUR - VIVACITÉ GRILL
 * ============================================
 * Statuts simplifiés : en_attente, confirmee, assignee, livree, annulee
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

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
    header('Content-Type: application/json; charset=utf-8');
    session_write_close();

    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    $id = $_POST['id'] ?? $_GET['id'] ?? null;

    try {
        switch ($action) {
            case 'getMesLivraisons':
                echo json_encode(getLivraisonsLivreur($currentEmployeId), JSON_UNESCAPED_UNICODE);
                break;
            case 'getLivraisonDetail':
                echo json_encode(getLivraisonDetailLivreur($id, $currentEmployeId), JSON_UNESCAPED_UNICODE);
                break;
            case 'changeStatut':
                $statut = $_POST['statut'] ?? '';
                echo json_encode(changerStatutLivraison($id, $statut, $currentEmployeId), JSON_UNESCAPED_UNICODE);
                break;
            case 'getStats':
                echo json_encode(getStatsLivreur($currentEmployeId), JSON_UNESCAPED_UNICODE);
                break;
            default:
                throw new Exception('Action non reconnue');
        }
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

// ============================================
// FONCTIONS - ADAPTÉES AUX 5 STATUTS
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

        // Récupérer les livraisons assignées au livreur (statut assignee uniquement)
        $stmt = $pdo->prepare("
            SELECT l.*, 
                   c.numero_commande, c.montant_total, c.statut as commande_statut,
                   cl.nom_complet as client_nom, cl.telephone as client_tel,
                   COALESCE((SELECT SUM(pc.montant) FROM paiements_commandes pc WHERE pc.commande_id = c.id AND pc.`delete` = 0), 0) as total_paye
            FROM livraisons l
            JOIN commandes c ON l.commande_id = c.id AND c.`delete` = 0
            LEFT JOIN clients cl ON c.client_id = cl.id
            WHERE l.poste_id = :poste_id
            AND l.statut = 'assignee'
            ORDER BY l.created_at DESC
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
                   COALESCE((SELECT SUM(pc.montant) FROM paiements_commandes pc WHERE pc.commande_id = c.id AND pc.`delete` = 0), 0) as total_paye
            FROM livraisons l
            JOIN commandes c ON l.commande_id = c.id
            LEFT JOIN clients cl ON c.client_id = cl.id
            WHERE l.id = :id AND l.poste_id = :poste_id
        ");
        $stmt->execute([':id' => $id, ':poste_id' => $poste_id]);
        $livraison = $stmt->fetch();

        if (!$livraison) return ['success' => false, 'message' => 'Livraison non trouvée'];

        // Articles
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

    // Le livreur ne peut que passer à "livree"
    $allowed = ['livree'];

    if (!$id || !in_array($statut, $allowed)) {
        return ['success' => false, 'message' => 'Statut invalide'];
    }

    try {
        $pdo->beginTransaction();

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

        // Récupérer la livraison
        $stmt = $pdo->prepare("
            SELECT l.*, c.montant_total, c.id as commande_id, c.client_id,
                   COALESCE((SELECT SUM(pc.montant) FROM paiements_commandes pc WHERE pc.commande_id = c.id AND pc.`delete` = 0), 0) as total_paye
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

        // Le livreur ne peut livrer qu'une livraison assignée
        if ($livraison['statut'] !== 'assignee') {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Cette livraison est déjà ' . $livraison['statut']];
        }

        // ✅ Mettre à jour la livraison -> livree
        $stmt = $pdo->prepare("UPDATE livraisons SET statut = 'livree', date_fin_livraison = NOW(), updated_at = NOW() WHERE id = :id");
        $stmt->execute([':id' => $id]);

        // ✅ Mettre à jour la commande -> livree
        $stmt = $pdo->prepare("UPDATE commandes SET statut = 'livree', date_modification = NOW() WHERE id = :id");
        $stmt->execute([':id' => $livraison['commande_id']]);

        // Mettre à jour le client
        if ($livraison['client_id']) {
            $stmt = $pdo->prepare("UPDATE clients SET date_derniere_visite = NOW() WHERE id = :id");
            $stmt->execute([':id' => $livraison['client_id']]);
        }

        $pdo->commit();

        return ['success' => true, 'message' => 'Livraison marquée comme livrée ✅'];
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
            'total_mois' => 0
        ];

        if ($poste_id) {
            // Livraisons en cours (assignées)
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM livraisons WHERE poste_id = :pid AND statut = 'assignee'");
            $stmt->execute([':pid' => $poste_id]);
            $stats['en_cours'] = (int)$stmt->fetchColumn();

            // Livrées aujourd'hui
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM livraisons WHERE poste_id = :pid AND statut = 'livree' AND DATE(date_fin_livraison) = CURDATE()");
            $stmt->execute([':pid' => $poste_id]);
            $stats['livrees_jour'] = (int)$stmt->fetchColumn();

            // Total aujourd'hui
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM livraisons WHERE poste_id = :pid AND DATE(created_at) = CURDATE()");
            $stmt->execute([':pid' => $poste_id]);
            $stats['total_jour'] = (int)$stmt->fetchColumn();

            // Total ce mois
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM livraisons WHERE poste_id = :pid AND MONTH(created_at) = MONTH(CURDATE())");
            $stmt->execute([':pid' => $poste_id]);
            $stats['total_mois'] = (int)$stmt->fetchColumn();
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
            border-left: 4px solid var(--info);
        }

        .livraison-card:hover {
            border-color: var(--gold);
            box-shadow: var(--shadow);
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
    </style>
</head>

<body>
    <div class="toast-container" id="toastContainer"></div>

    <div class="top-bar">
        <div class="top-bar-left">
            <a href="dashboard.php" class="btn btn-outline btn-icon" title="Retour"><i class="fas fa-arrow-left"></i></a>
            <span class="top-bar-title">
                <i class="fas fa-motorcycle" style="color: var(--gold);"></i> Espace Livreur
                <?php if ($livreurInfo): ?>
                    <small style="font-weight:400;color:var(--text-muted);font-size:0.85rem;">- <?php echo h($livreurInfo['prenom'] . ' ' . $livreurInfo['nom']); ?></small>
                <?php endif; ?>
            </span>
        </div>
        <div class="top-bar-actions">
            <button class="btn btn-outline btn-icon" id="themeToggle" title="Thème"><i class="fas fa-moon"></i></button>
            <a href="../models/logout.php" class="btn btn-outline" style="color:var(--danger);border-color:var(--danger);"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
        </div>
    </div>

    <div class="container">
        <?php if (!$isLivreur): ?>
            <div class="empty-state">
                <i class="fas fa-user-slash"></i>
                <h3>Accès non autorisé</h3>
                <p>Votre compte n'est pas configuré comme livreur. Contactez votre administrateur.</p>
                <a href="dashboard.php" class="btn btn-primary" style="margin-top:16px;"><i class="fas fa-arrow-left"></i> Retour</a>
            </div>
        <?php else: ?>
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
                    <div class="stat-icon">📊</div>
                    <div class="stat-value" id="statTotalMois">0</div>
                    <div class="stat-label">Ce mois</div>
                </div>
            </div>

            <div class="section-title"><i class="fas fa-list" style="color:var(--gold);"></i> Mes livraisons <span id="nbLivraisons" style="font-size:0.85rem;color:var(--text-muted);font-weight:400;"></span></div>
            <div id="livraisonsList">
                <div class="empty-state"><i class="fas fa-spinner fa-spin"></i>
                    <p>Chargement...</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- MODALE DÉTAIL -->
    <div class="modal-overlay" id="detailModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title" id="detailModalTitle">Détail</h3><button class="modal-close" onclick="closeDetailModal()">&times;</button>
            </div>
            <div class="modal-body" id="detailModalBody"></div>
            <div class="modal-footer" id="detailModalFooter"></div>
        </div>
    </div>

    <!-- MODALE CONFIRMATION -->
    <div class="modal-overlay" id="confirmModal">
        <div class="modal" style="max-width:400px;">
            <div class="modal-header">
                <h3 class="modal-title" id="confirmModalTitle">Confirmer</h3><button class="modal-close" onclick="closeConfirmModal()">&times;</button>
            </div>
            <div class="modal-body" style="text-align:center;padding:24px 20px;">
                <p id="confirmModalMessage" style="font-size:0.95rem;line-height:1.5;">Êtes-vous sûr ?</p>
            </div>
            <div class="modal-footer" style="justify-content:center;">
                <button class="btn btn-outline" onclick="closeConfirmModal()">Annuler</button>
                <button class="btn btn-success" id="confirmModalBtn" onclick="executeConfirmedAction()"><i class="fas fa-check-circle"></i> Confirmer la livraison</button>
            </div>
        </div>
    </div>

    <script>
        var APP = {
            currentId: null,
            pendingStatut: null
        };

        function escapeHtml(t) {
            if (!t) return '';
            var d = document.createElement('div');
            d.textContent = t;
            return d.innerHTML;
        }

        function formatMoney(a) {
            return new Intl.NumberFormat('fr-FR', {
                minimumFractionDigits: 0
            }).format(a || 0) + ' Fc';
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
            } catch (e) {
                return d;
            }
        }

        function statutLabel(s) {
            var l = {
                assignee: 'Assignée',
                livree: 'Livrée'
            };
            return l[s] || s;
        }

        function apiCall(p) {
            return new Promise(function(resolve) {
                var fd = new URLSearchParams();
                for (var k in p) {
                    if (p.hasOwnProperty(k)) fd.append(k, p[k]);
                }
                fetch('livreur.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: fd.toString()
                    })
                    .then(function(r) {
                        return r.json();
                    })
                    .then(function(d) {
                        resolve(d);
                    })
                    .catch(function(e) {
                        console.error(e);
                        resolve({
                            success: false,
                            message: 'Erreur de connexion'
                        });
                    });
            });
        }

        function loadLivraisons() {
            apiCall({
                action: 'getMesLivraisons'
            }).then(function(r) {
                var container = document.getElementById('livraisonsList');
                if (r.success && r.livraisons && r.livraisons.length > 0) {
                    document.getElementById('nbLivraisons').textContent = '(' + r.total + ')';
                    container.innerHTML = r.livraisons.map(function(l) {
                        return '<div class="livraison-card" onclick="openDetailModal(' + l.id + ')">' +
                            '<div class="card-header"><span class="card-num">#' + escapeHtml(l.numero_commande) + '</span><span class="status-badge status-assignee">Assignée</span></div>' +
                            '<div class="card-info"><span><i class="fas fa-user"></i> ' + escapeHtml(l.client_nom || 'Inconnu') + '</span><span><i class="fas fa-phone"></i> <a href="tel:' + escapeHtml(l.client_tel || '') + '" style="color:var(--info);text-decoration:none;" onclick="event.stopPropagation();">' + escapeHtml(l.client_tel || '—') + '</a></span></div>' +
                            '<div class="card-info"><span><i class="fas fa-map-marker-alt"></i> ' + escapeHtml(l.adresse_livraison || '—') + '</span></div>' +
                            '<div class="card-info"><span><i class="fas fa-money-bill"></i> ' + formatMoney(l.montant_total) + '</span>' + (l.distance_estimee ? '<span><i class="fas fa-road"></i> ' + l.distance_estimee + ' km</span>' : '') + (l.temps_estime ? '<span><i class="fas fa-clock"></i> ~' + l.temps_estime + ' min</span>' : '') + '</div>' +
                            '<div class="card-actions" onclick="event.stopPropagation()"><button class="btn btn-success" onclick="confirmerAction(' + l.id + ')"><i class="fas fa-check-circle"></i> Livré !</button><button class="btn btn-outline" onclick="openDetailModal(' + l.id + ')"><i class="fas fa-eye"></i> Détails</button></div></div>';
                    }).join('');
                } else {
                    container.innerHTML = '<div class="empty-state"><i class="fas fa-check-circle" style="color:var(--success);"></i><h3>Aucune livraison en cours</h3><p>Toutes vos livraisons sont terminées ! 🎉</p></div>';
                }
            });
        }

        function loadStats() {
            apiCall({
                action: 'getStats'
            }).then(function(r) {
                if (r.success) {
                    document.getElementById('statEnCours').textContent = r.stats.en_cours || 0;
                    document.getElementById('statLivreesJour').textContent = r.stats.livrees_jour || 0;
                    document.getElementById('statTotalMois').textContent = r.stats.total_mois || 0;
                }
            });
        }

        function confirmerAction(id) {
            APP.currentId = id;
            document.getElementById('confirmModalTitle').textContent = 'Confirmer la livraison';
            document.getElementById('confirmModalMessage').textContent = 'Vous confirmez avoir livré cette commande au client ?';
            document.getElementById('confirmModal').classList.add('active');
        }

        function closeConfirmModal() {
            document.getElementById('confirmModal').classList.remove('active');
        }

        function executeConfirmedAction() {
            if (!APP.currentId) return;
            var btn = document.getElementById('confirmModalBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Exécution...';

            apiCall({
                action: 'changeStatut',
                id: APP.currentId,
                statut: 'livree'
            }).then(function(r) {
                if (r.success) {
                    closeConfirmModal();
                    showToast('success', r.message);
                    loadLivraisons();
                    loadStats();
                    closeDetailModal();
                } else {
                    showToast('error', r.message);
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-check-circle"></i> Confirmer la livraison';
                }
            });
        }

        function openDetailModal(id) {
            APP.currentId = id;
            apiCall({
                action: 'getLivraisonDetail',
                id: id
            }).then(function(r) {
                if (!r.success || !r.livraison) {
                    showToast('error', r.message || 'Erreur');
                    return;
                }
                var l = r.livraison;
                document.getElementById('detailModalTitle').textContent = 'Livraison - ' + escapeHtml(l.numero_commande);
                document.getElementById('detailModalBody').innerHTML =
                    '<div class="info-row"><span class="info-label">Client</span><span class="info-value">' + escapeHtml(l.client_nom || '—') + '</span></div>' +
                    '<div class="info-row"><span class="info-label">Téléphone</span><span class="info-value"><a href="tel:' + escapeHtml(l.client_tel || '') + '">' + escapeHtml(l.client_tel || '—') + '</a></span></div>' +
                    '<div class="info-row"><span class="info-label">Adresse</span><span class="info-value">' + escapeHtml(l.adresse_livraison || '—') + '</span></div>' +
                    '<div class="info-row"><span class="info-label">Distance</span><span class="info-value">' + (l.distance_estimee ? l.distance_estimee + ' km' : '—') + '</span></div>' +
                    '<div class="info-row"><span class="info-label">Temps estimé</span><span class="info-value">' + (l.temps_estime ? l.temps_estime + ' min' : '—') + '</span></div>' +
                    '<div class="info-row"><span class="info-label">Frais livraison</span><span class="info-value">' + formatMoney(l.frais_livraison) + '</span></div>' +
                    '<div class="info-row"><span class="info-label">Montant total</span><span class="info-value" style="font-weight:700;color:var(--gold);font-size:1.1rem;">' + formatMoney(l.montant_total) + '</span></div>' +
                    '<div class="info-row"><span class="info-label">Déjà payé</span><span class="info-value" style="color:var(--success);">' + formatMoney(l.total_paye || 0) + '</span></div>' +
                    (l.articles && l.articles.length ? '<div style="margin-top:12px;padding-top:8px;border-top:2px solid var(--gold);"><strong style="display:block;margin-bottom:8px;">📋 Articles (' + l.articles.length + ')</strong>' + l.articles.map(function(a) {
                        return '<div class="info-row"><span class="info-label">' + escapeHtml(a.plat_nom) + ' x' + a.quantite + '</span><span class="info-value">' + formatMoney(a.prix_unitaire * a.quantite) + '</span></div>';
                    }).join('') + '</div>' : '');
                document.getElementById('detailModalFooter').innerHTML = '<button class="btn btn-outline" onclick="closeDetailModal()">Fermer</button><button class="btn btn-success" onclick="closeDetailModal();confirmerAction(' + l.id + ')"><i class="fas fa-check-circle"></i> Livré !</button>';
                document.getElementById('detailModal').classList.add('active');
            });
        }

        function closeDetailModal() {
            document.getElementById('detailModal').classList.remove('active');
        }

        function showToast(type, msg) {
            var icons = {
                success: 'fa-check-circle',
                error: 'fa-times-circle',
                info: 'fa-info-circle',
                warning: 'fa-exclamation-triangle'
            };
            var t = document.createElement('div');
            t.className = 'toast toast-' + type;
            t.innerHTML = '<i class="fas ' + (icons[type] || icons.info) + '"></i> ' + escapeHtml(msg);
            document.getElementById('toastContainer').appendChild(t);
            setTimeout(function() {
                t.style.opacity = '0';
                t.style.transition = 'opacity 0.3s';
                setTimeout(function() {
                    t.remove();
                }, 300);
            }, 4000);
        }

        function initTheme() {
            var btn = document.getElementById('themeToggle');
            var saved = localStorage.getItem('vivaciteTheme');

            function apply(th) {
                document.body.classList.toggle('dark', th === 'dark');
                btn.querySelector('i').className = th === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
                localStorage.setItem('vivaciteTheme', th);
            }
            apply(saved === 'dark' ? 'dark' : 'light');
            btn.addEventListener('click', function() {
                apply(document.body.classList.contains('dark') ? 'light' : 'dark');
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            initTheme();
            document.getElementById('detailModal').addEventListener('click', function(e) {
                if (e.target === e.currentTarget) closeDetailModal();
            });
            document.getElementById('confirmModal').addEventListener('click', function(e) {
                if (e.target === e.currentTarget) closeConfirmModal();
            });
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeDetailModal();
                    closeConfirmModal();
                }
            });
            loadStats();
            loadLivraisons();
            setInterval(function() {
                loadLivraisons();
                loadStats();
            }, 60000);
        });
    </script>
</body>

</html>