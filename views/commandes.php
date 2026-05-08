<?php
/**
 * ============================================
 * GESTION DES COMMANDES - VIVACITÉ GRILL
 * ============================================
 * Version refactorisée - Navigation dynamique sans URL
 * Accessible par : Admin, Manager, Serveur
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

// Vérifier l'authentification et le rôle
initAdminPage(['admin', 'manager', 'serveur']);

$currentUser = getCurrentUser();

// ============================================
// API ENDPOINT POUR LES REQUÊTES AJAX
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
        switch ($action) {
            case 'getSectionData':
                require_once __DIR__ . '/../models/select/select-commandes.php';
                $result = getCommandesData($search, $page, $perPage, $statutFilter, '', $dateFrom, $dateTo);
                echo json_encode($result);
                break;
                
            case 'getCommande':
                require_once __DIR__ . '/../models/select/select-commandes.php';
                $result = getCommandeById($id);
                echo json_encode($result);
                break;
                
            case 'getStats':
                require_once __DIR__ . '/../models/select/select-commandes.php';
                $result = getStatsCommandes();
                echo json_encode($result);
                break;
                
            case 'changeStatut':
                $statut = $_POST['statut'] ?? '';
                $result = changeStatutCommande($id, $statut);
                echo json_encode($result);
                break;
                
            case 'addPaiement':
                $montant = (float)($_POST['montant'] ?? 0);
                $mode = $_POST['mode_paiement'] ?? 'especes';
                $result = addPaiementCommande($id, $montant, $mode);
                echo json_encode($result);
                break;
                
            case 'delete':
                $result = deleteCommandeById($id);
                echo json_encode($result);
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
// FONCTIONS DE TRAITEMENT
// ============================================

function changeStatutCommande($id, $statut) {
    global $pdo;
    
    $allowed = ['en_attente', 'confirmee', 'prete', 'servie', 'en_livraison', 'livree', 'annulee', 'payee'];
    
    if (!$id || !in_array($statut, $allowed)) {
        return ['success' => false, 'message' => 'Paramètres invalides'];
    }
    
    try {
        $pdo->beginTransaction();
        
        // Récupérer la commande
        $stmt = $pdo->prepare("SELECT * FROM commandes WHERE id = :id AND `delete` = 0");
        $stmt->execute([':id' => $id]);
        $commande = $stmt->fetch();
        
        if (!$commande) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Commande non trouvée'];
        }
        
        // Mettre à jour le statut
        $stmt = $pdo->prepare("UPDATE commandes SET statut = :statut WHERE id = :id");
        $stmt->execute([':statut' => $statut, ':id' => $id]);
        
        // Actions selon le nouveau statut
        switch ($statut) {
            case 'payee':
            case 'livree':
                // Libérer la table
                if ($commande['table_id']) {
                    $stmt = $pdo->prepare("UPDATE tables SET statut = 'libre' WHERE id = :id");
                    $stmt->execute([':id' => $commande['table_id']]);
                }
                // Mettre à jour le client
                if ($commande['client_id']) {
                    $stmt = $pdo->prepare("UPDATE clients SET date_derniere_visite = NOW() WHERE id = :id");
                    $stmt->execute([':id' => $commande['client_id']]);
                }
                break;
                
            case 'annulee':
                // Libérer la table
                if ($commande['table_id']) {
                    $stmt = $pdo->prepare("UPDATE tables SET statut = 'libre' WHERE id = :id");
                    $stmt->execute([':id' => $commande['table_id']]);
                }
                // Annuler la livraison
                $stmt = $pdo->prepare("UPDATE livraisons SET statut = 'annulee' WHERE commande_id = :id AND statut != 'livree'");
                $stmt->execute([':id' => $id]);
                break;
                
            case 'en_livraison':
                // Mettre à jour la livraison
                $stmt = $pdo->prepare("UPDATE livraisons SET statut = 'en_cours', date_debut_livraison = NOW() WHERE commande_id = :id AND statut = 'en_attente'");
                $stmt->execute([':id' => $id]);
                break;
        }
        
        $pdo->commit();
        
        $labels = [
            'en_attente' => 'En attente', 'confirmee' => 'Confirmée', 'prete' => 'Prête',
            'servie' => 'Servie', 'en_livraison' => 'En livraison', 'livree' => 'Livrée',
            'annulee' => 'Annulée', 'payee' => 'Payée'
        ];
        
        return ['success' => true, 'message' => 'Statut changé en : ' . ($labels[$statut] ?? $statut)];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => 'Erreur : ' . $e->getMessage()];
    }
}

function addPaiementCommande($commandeId, $montant, $mode = 'especes') {
    global $pdo;
    
    if (!$commandeId || $montant <= 0) {
        return ['success' => false, 'message' => 'Montant invalide'];
    }
    
    try {
        $pdo->beginTransaction();
        
        // Vérifier le reste à payer
        $stmt = $pdo->prepare("
            SELECT c.montant_total, COALESCE(SUM(p.montant), 0) as total_paye
            FROM commandes c
            LEFT JOIN paiements_commandes p ON c.id = p.commande_id AND p.`delete` = 0
            WHERE c.id = :id
            GROUP BY c.id
        ");
        $stmt->execute([':id' => $commandeId]);
        $result = $stmt->fetch();
        
        if (!$result) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Commande non trouvée'];
        }
        
        $reste = $result['montant_total'] - (float)$result['total_paye'];
        
        if ($montant > $reste) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Le montant dépasse le reste à payer (' . formatMoney($reste) . ')'];
        }
        
        // Enregistrer le paiement
        $stmt = $pdo->prepare("
            INSERT INTO paiements_commandes (commande_id, montant) 
            VALUES (:commande_id, :montant)
        ");
        $stmt->execute([
            ':commande_id' => $commandeId,
            ':montant' => $montant
        ]);
        
        // Ajouter à la caisse
        $stmt = $pdo->prepare("
            INSERT INTO caisses_transactions (type, libelle, montant, employe_id) 
            VALUES ('recette', :libelle, :montant, :employe_id)
        ");
        $stmt->execute([
            ':libelle' => 'Paiement commande #' . $commandeId,
            ':montant' => $montant,
            ':employe_id' => $_SESSION['employe_id'] ?? null
        ]);
        
        // Si payé totalement, changer le statut
        $nouveauTotal = (float)$result['total_paye'] + $montant;
        if ($nouveauTotal >= $result['montant_total']) {
            $stmt = $pdo->prepare("UPDATE commandes SET statut = 'payee' WHERE id = :id");
            $stmt->execute([':id' => $commandeId]);
            
            // Libérer la table
            $stmt = $pdo->prepare("
                UPDATE tables t 
                INNER JOIN commandes c ON t.id = c.table_id 
                SET t.statut = 'libre' 
                WHERE c.id = :id
            ");
            $stmt->execute([':id' => $commandeId]);
        }
        
        $pdo->commit();
        
        return ['success' => true, 'message' => 'Paiement de ' . formatMoney($montant) . ' enregistré'];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => 'Erreur : ' . $e->getMessage()];
    }
}

function deleteCommandeById($id) {
    global $pdo;
    
    if (!$id) {
        return ['success' => false, 'message' => 'ID requis'];
    }
    
    try {
        $pdo->beginTransaction();
        
        // Vérifier le statut
        $stmt = $pdo->prepare("SELECT statut, table_id FROM commandes WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $commande = $stmt->fetch();
        
        if (!$commande) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Commande non trouvée'];
        }
        
        if (in_array($commande['statut'], ['payee', 'en_livraison'])) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Impossible de supprimer une commande payée ou en livraison'];
        }
        
        // Soft delete
        $stmt = $pdo->prepare("UPDATE commandes SET `delete` = 1 WHERE id = :id");
        $stmt->execute([':id' => $id]);
        
        // Soft delete des détails
        $stmt = $pdo->prepare("UPDATE details_commandes SET `delete` = 1 WHERE commande_id = :id");
        $stmt->execute([':id' => $id]);
        
        // Libérer la table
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

// Chargement initial
require_once __DIR__ . '/../models/select/select-commandes.php';
$stats = getStatsCommandes();

// Toasts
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
        * { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --sidebar-bg: #0a0a0a; --sidebar-hover: #1a1a1a;
            --gold: #d4af37; --gold-light: #e5c158;
            --main-bg: #f5f5f5; --card-bg: #ffffff;
            --text-primary: #111; --text-secondary: #666; --text-muted: #999;
            --border: #e5e5e5;
            --success: #22c55e; --warning: #f59e0b; --danger: #ef4444; --info: #3b82f6;
            --shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
        }

        body.dark {
            --sidebar-bg: #1a1a1a; --sidebar-hover: #2a2a2a;
            --main-bg: #121212; --card-bg: #1e1e1e;
            --text-primary: #ffffff; --text-secondary: #cccccc; --text-muted: #888888;
            --border: #333333;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--main-bg); color: var(--text-primary);
            height: 100vh; overflow: hidden; display: flex;
        }

        /* SIDEBAR */
        .sidebar { width: 260px; background: var(--sidebar-bg); height: 100vh; display: flex; flex-direction: column; flex-shrink: 0; border-right: 1px solid rgba(212,175,55,0.1); position: fixed; left: 0; top: 0; z-index: 1000; transition: transform 0.3s; }
        .sidebar.open { transform: translateX(0); }
        .sidebar-close { display: none; position: absolute; top: 18px; right: 18px; width: 36px; height: 36px; border-radius: 8px; background: rgba(255,255,255,0.08); color: #fff; cursor: pointer; align-items: center; justify-content: center; }
        .sidebar-header { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .logo { display: flex; align-items: center; gap: 12px; }
        .logo img { width: 40px; height: 40px; border-radius: 8px; }
        .logo-text { color: var(--gold); font-size: 1.1rem; font-weight: 600; }
        .sidebar-nav { flex: 1; overflow-y: auto; padding: 8px 12px; }
        .nav-item { display: flex; align-items: center; gap: 12px; padding: 10px 16px; margin: 2px 8px; border-radius: 6px; color: rgba(255,255,255,0.7); font-size: 0.9rem; cursor: pointer; transition: all 0.2s; text-decoration: none; }
        .nav-item:hover { background: var(--sidebar-hover); color: white; }
        .nav-item.active { background: rgba(212,175,55,0.15); color: var(--gold); }
        .nav-item i { width: 18px; text-align: center; }
        .sidebar-footer { padding: 16px; border-top: 1px solid rgba(255,255,255,0.05); }
        .user-card { display: flex; align-items: center; gap: 12px; padding: 8px; border-radius: 8px; cursor: pointer; }
        .user-avatar { width: 36px; height: 36px; border-radius: 50%; background: var(--gold); display: flex; align-items: center; justify-content: center; color: var(--sidebar-bg); font-weight: 700; }
        .user-name { color: white; font-size: 0.9rem; }
        .user-role { color: rgba(255,255,255,0.5); font-size: 0.75rem; }

        /* MAIN */
        .main { flex: 1; display: flex; flex-direction: column; overflow: hidden; margin-left: 260px; }
        .main-header { height: 60px; background: var(--card-bg); border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; padding: 0 24px; flex-shrink: 0; }
        .header-title { font-size: 1.1rem; font-weight: 600; display: flex; align-items: center; gap: 10px; }
        .header-actions { display: flex; gap: 12px; align-items: center; }
        .menu-toggle { display: none; width: 36px; height: 36px; border-radius: 8px; border: 1px solid var(--border); background: var(--card-bg); color: var(--text-secondary); cursor: pointer; }
        .theme-toggle { width: 36px; height: 36px; border-radius: 8px; border: 1px solid var(--border); background: var(--card-bg); color: var(--text-secondary); cursor: pointer; display: flex; align-items: center; justify-content: center; }
        .logout-btn { padding: 8px 14px; border-radius: 8px; border: 1px solid var(--danger); background: transparent; color: var(--danger); font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; gap: 6px; text-decoration: none; }
        .logout-btn:hover { background: var(--danger); color: white; }
        .main-body { flex: 1; overflow-y: auto; padding: 24px; }

        /* STATS */
        .stats-bar { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin-bottom: 20px; }
        .stat-card { background: var(--card-bg); border: 1px solid var(--border); border-radius: 12px; padding: 16px; display: flex; align-items: center; gap: 12px; cursor: pointer; transition: all 0.2s; }
        .stat-card:hover { border-color: var(--gold); }
        .stat-icon { width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; }
        .stat-icon.gold { background: rgba(212,175,55,0.1); color: var(--gold); }
        .stat-icon.orange { background: rgba(245,158,11,0.1); color: var(--warning); }
        .stat-icon.blue { background: rgba(59,130,246,0.1); color: var(--info); }
        .stat-icon.green { background: rgba(34,197,94,0.1); color: var(--success); }
        .stat-icon.red { background: rgba(239,68,68,0.1); color: var(--danger); }
        .stat-info h4 { font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-info p { font-size: 1.3rem; font-weight: 700; }

        /* FILTRES */
        .filters-bar { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; align-items: center; }
        .filter-select, .filter-date { padding: 8px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 0.85rem; background: var(--card-bg); color: var(--text-primary); font-family: inherit; cursor: pointer; }
        .search-box { position: relative; margin-left: auto; }
        .search-box input { padding: 8px 12px 8px 36px; border: 1px solid var(--border); border-radius: 8px; font-size: 0.9rem; width: 240px; background: var(--card-bg); color: var(--text-primary); font-family: inherit; }
        .search-box input:focus { outline: none; border-color: var(--gold); }
        .search-box i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--text-muted); }

        .btn { padding: 8px 16px; border-radius: 8px; font-size: 0.9rem; font-weight: 500; cursor: pointer; transition: all 0.2s; border: 1px solid transparent; font-family: inherit; display: inline-flex; align-items: center; gap: 6px; }
        .btn-primary { background: var(--gold); color: #000; border-color: var(--gold); }
        .btn-primary:hover { background: var(--gold-light); }
        .btn-secondary { background: var(--card-bg); color: var(--text-secondary); border-color: var(--border); }
        .btn-secondary:hover { border-color: var(--gold); color: var(--gold); }
        .btn-danger { background: var(--danger); color: white; border-color: var(--danger); }
        .btn-success { background: var(--success); color: white; border-color: var(--success); }

        /* TABLEAU */
        .table-card { background: var(--card-bg); border-radius: 12px; border: 1px solid var(--border); overflow: hidden; }
        .table-toolbar { padding: 16px 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
        .table-title { font-size: 1rem; font-weight: 600; }
        .table-wrapper { overflow-x: auto; }
        .data-table { width: 100%; border-collapse: collapse; min-width: 1000px; }
        .data-table thead th { padding: 12px 14px; text-align: left; font-size: 0.78rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; border-bottom: 1px solid var(--border); background: var(--main-bg); white-space: nowrap; }
        .data-table tbody td { padding: 12px 14px; font-size: 0.88rem; border-bottom: 1px solid var(--border); }
        .data-table tbody tr { cursor: pointer; transition: background 0.15s; }
        .data-table tbody tr:hover { background: rgba(212,175,55,0.03); }
        .data-table tbody tr:last-child td { border-bottom: none; }

        .status-badge { padding: 5px 10px; border-radius: 12px; font-size: 0.73rem; font-weight: 600; display: inline-block; white-space: nowrap; }
        .status-en_attente { background: rgba(245,158,11,0.1); color: var(--warning); }
        .status-confirmee { background: rgba(59,130,246,0.1); color: var(--info); }
        .status-prete { background: rgba(34,197,94,0.1); color: var(--success); }
        .status-servie, .status-livree, .status-payee { background: rgba(34,197,94,0.15); color: #15803d; }
        .status-en_livraison { background: rgba(245,158,11,0.2); color: #d97706; }
        .status-annulee { background: rgba(239,68,68,0.1); color: var(--danger); }

        .cell-actions { display: flex; gap: 4px; }
        .action-btn { width: 30px; height: 30px; border-radius: 6px; border: 1px solid var(--border); background: var(--card-bg); color: var(--text-secondary); cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 0.8rem; transition: all 0.2s; }
        .action-btn:hover { border-color: var(--gold); color: var(--gold); }
        .action-btn.danger:hover { border-color: var(--danger); color: var(--danger); }
        .action-btn.success:hover { border-color: var(--success); color: var(--success); }

        .pagination-container { padding: 16px 20px; border-top: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
        .pagination { display: flex; gap: 4px; }
        .pagination-btn { min-width: 32px; height: 32px; padding: 0 8px; border-radius: 6px; border: 1px solid var(--border); background: var(--card-bg); color: var(--text-secondary); cursor: pointer; display: flex; align-items: center; justify-content: center; font-family: inherit; }
        .pagination-btn:hover:not(.active):not(:disabled) { border-color: var(--gold); color: var(--gold); }
        .pagination-btn.active { background: var(--gold); color: #000; border-color: var(--gold); font-weight: 600; }
        .pagination-btn:disabled { opacity: 0.5; cursor: not-allowed; }

        .empty-state { padding: 40px; text-align: center; color: var(--text-muted); }
        .empty-state i { font-size: 2rem; margin-bottom: 12px; color: var(--border); }

        /* MODALES */
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center; backdrop-filter: blur(4px); }
        .modal-overlay.active { display: flex; }
        @keyframes slideIn { from { transform: translateY(-20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .modal { background: var(--card-bg); border-radius: 12px; width: 90%; max-width: 750px; max-height: 90vh; overflow-y: auto; box-shadow: 0 20px 40px rgba(0,0,0,0.2); animation: slideIn 0.25s ease; }
        .modal-sm { max-width: 450px; }
        .modal-header { padding: 18px 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; background: var(--card-bg); z-index: 10; }
        .modal-title { font-size: 1.05rem; font-weight: 600; }
        .modal-close { width: 32px; height: 32px; border-radius: 6px; border: 1px solid var(--border); background: var(--card-bg); color: var(--text-secondary); cursor: pointer; display: flex; align-items: center; justify-content: center; }
        .modal-close:hover { border-color: var(--danger); color: var(--danger); }
        .modal-body { padding: 20px; }
        .modal-footer { padding: 14px 20px; border-top: 1px solid var(--border); display: flex; justify-content: flex-end; gap: 10px; position: sticky; bottom: 0; background: var(--card-bg); }

        .form-group { margin-bottom: 14px; }
        .form-group label { display: block; margin-bottom: 5px; font-size: 0.85rem; font-weight: 500; color: var(--text-secondary); }
        .form-control { width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 0.9rem; background: var(--card-bg); color: var(--text-primary); font-family: inherit; }
        .form-control:focus { outline: none; border-color: var(--gold); }
        select.form-control { cursor: pointer; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }

        /* TOASTS */
        .toast-container { position: fixed; top: 20px; right: 20px; z-index: 3000; display: flex; flex-direction: column; gap: 8px; }
        .toast { padding: 12px 18px; border-radius: 8px; color: white; font-size: 0.85rem; font-weight: 500; display: flex; align-items: center; gap: 8px; box-shadow: 0 10px 20px rgba(0,0,0,0.2); animation: slideInRight 0.3s ease; max-width: 380px; }
        @keyframes slideInRight { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        .toast-success { background: var(--success); }
        .toast-error { background: var(--danger); }
        .toast-warning { background: var(--warning); color: #000; }
        .toast-info { background: var(--info); }

        @media (max-width: 1024px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .main { margin-left: 0; }
            .menu-toggle { display: flex; }
            .sidebar-close { display: flex; }
            .main-body { padding: 16px; }
            .search-box { width: 100%; margin-left: 0; }
            .search-box input { width: 100%; }
            .form-row { grid-template-columns: 1fr; }
        }

        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(0,0,0,0.2); border-radius: 3px; }
    </style>
</head>
<body>
    <div class="toast-container" id="toastContainer"></div>

    <!-- SIDEBAR -->
    <?php include __DIR__ . '/aside.php'; ?>

    <main class="main">
        <header class="main-header">
            <div class="header-title">
                <i class="fas fa-receipt" style="color: var(--gold);"></i> Gestion des Commandes
            </div>
            <div class="header-actions">
                <button class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></button>
                <button class="theme-toggle" id="themeToggle"><i class="fas fa-moon"></i></button>
                <a href="nouvelle-commande.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Nouvelle commande
                </a>
                <a href="../models/logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </header>

        <div class="main-body">
            <!-- STATS -->
            <div class="stats-bar" id="statsBar">
                <div class="stat-card" onclick="filterByStatut('')"><div class="stat-icon gold"><i class="fas fa-calendar-day"></i></div><div class="stat-info"><h4>Aujourd'hui</h4><p id="statJour">0</p></div></div>
                <div class="stat-card" onclick="filterByStatut('en_attente')"><div class="stat-icon orange"><i class="fas fa-clock"></i></div><div class="stat-info"><h4>En attente</h4><p id="statAttente">0</p></div></div>
                <div class="stat-card" onclick="filterByStatut('confirmee')"><div class="stat-icon blue"><i class="fas fa-fire"></i></div><div class="stat-info"><h4>En cours</h4><p id="statEnCours">0</p></div></div>
                <div class="stat-card" onclick="filterByStatut('prete')"><div class="stat-icon green"><i class="fas fa-check-circle"></i></div><div class="stat-info"><h4>Prêtes</h4><p id="statPretes">0</p></div></div>
                <div class="stat-card" onclick="filterByStatut('en_livraison')"><div class="stat-icon red"><i class="fas fa-motorcycle"></i></div><div class="stat-info"><h4>En livraison</h4><p id="statLivraison">0</p></div></div>
            </div>

            <!-- FILTRES -->
            <div class="filters-bar">
                <select class="filter-select" id="statutFilter" onchange="applyFilters()">
                    <option value="">Tous les statuts</option>
                    <option value="en_attente">En attente</option>
                    <option value="confirmee">Confirmée</option>
                    <option value="prete">Prête</option>
                    <option value="servie">Servie</option>
                    <option value="en_livraison">En livraison</option>
                    <option value="livree">Livrée</option>
                    <option value="payee">Payée</option>
                    <option value="annulee">Annulée</option>
                </select>
                <input type="date" class="filter-date" id="dateFrom" onchange="applyFilters()">
                <input type="date" class="filter-date" id="dateTo" onchange="applyFilters()">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="N° commande, client..." oninput="performSearch()">
                </div>
            </div>

            <!-- TABLEAU -->
            <div class="table-card">
                <div class="table-toolbar">
                    <div class="table-title">Liste des commandes <span id="tableCount" style="color:var(--text-muted);font-weight:400;">(0)</span></div>
                </div>
                <div class="table-wrapper" id="tableContent">
                    <div class="empty-state"><i class="fas fa-spinner fa-spin"></i><p>Chargement...</p></div>
                </div>
                <div class="pagination-container" id="paginationContainer"></div>
            </div>
        </div>
    </main>

    <!-- MODAL DÉTAIL COMMANDE -->
    <div class="modal-overlay" id="detailModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title" id="detailModalTitle">Détail commande</h3>
                <button class="modal-close" onclick="closeDetailModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body" id="detailModalBody"></div>
            <div class="modal-footer" id="detailModalFooter"></div>
        </div>
    </div>

    <!-- MODAL CHANGEMENT STATUT -->
    <div class="modal-overlay" id="statutModal">
        <div class="modal modal-sm">
            <div class="modal-header">
                <h3 class="modal-title">Changer le statut</h3>
                <button class="modal-close" onclick="closeStatutModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Commande : <strong id="statutCommandeNum"></strong></label>
                </div>
                <div class="form-group">
                    <label>Nouveau statut</label>
                    <select class="form-control" id="statutSelect">
                        <option value="en_attente">En attente</option>
                        <option value="confirmee">Confirmée</option>
                        <option value="prete">Prête</option>
                        <option value="servie">Servie</option>
                        <option value="en_livraison">En livraison</option>
                        <option value="livree">Livrée</option>
                        <option value="payee">Payée</option>
                        <option value="annulee">Annulée</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeStatutModal()">Annuler</button>
                <button class="btn btn-primary" id="btnStatutSubmit" onclick="submitStatutChange()">
                    <i class="fas fa-arrow-right"></i> Changer
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL PAIEMENT -->
    <div class="modal-overlay" id="paiementModal">
        <div class="modal modal-sm">
            <div class="modal-header">
                <h3 class="modal-title">Enregistrer un paiement</h3>
                <button class="modal-close" onclick="closePaiementModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Commande : <strong id="paiementCommandeNum"></strong></label>
                </div>
                <div class="form-group">
                    <label>Reste à payer</label>
                    <p style="font-size:1.2rem;font-weight:700;color:var(--danger);" id="paiementReste">0 FCFA</p>
                </div>
                <div class="form-group">
                    <label>Montant à payer</label>
                    <input type="number" class="form-control" id="paiementMontant" placeholder="Montant" step="1" min="0" required style="font-size:1.1rem;font-weight:600;">
                </div>
                <div class="form-group">
                    <label>Mode de paiement</label>
                    <select class="form-control" id="paiementMode">
                        <option value="especes">Espèces</option>
                        <option value="carte">Carte bancaire</option>
                        <option value="mobile">Paiement mobile</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closePaiementModal()">Annuler</button>
                <button class="btn btn-success" id="btnPaiementSubmit" onclick="submitPaiement()">
                    <i class="fas fa-check"></i> Valider le paiement
                </button>
            </div>
        </div>
    </div>

    <script>
        const APP = { currentPage: 1, currentSearch: '', perPage: 15, currentCommandeId: null, isLoading: false };

        function escapeHtml(t) { if(!t) return ''; const d = document.createElement('div'); d.textContent = t; return d.innerHTML; }
        function formatMoney(a) { return new Intl.NumberFormat('fr-FR', {style:'currency',currency:'XOF',minimumFractionDigits:0}).format(a||0); }
        function formatDate(d) { if(!d) return '—'; try { return new Date(d).toLocaleDateString('fr-FR',{year:'numeric',month:'short',day:'numeric',hour:'2-digit',minute:'2-digit'}); } catch { return d; } }
        function statutLabel(s) { const l={en_attente:'En attente',confirmee:'Confirmée',prete:'Prête',servie:'Servie',en_livraison:'En livraison',livree:'Livrée',annulee:'Annulée',payee:'Payée'}; return l[s]||s; }

        async function apiCall(p) {
            try {
                const fd = new URLSearchParams();
                Object.entries(p).forEach(([k,v]) => fd.append(k,v));
                const r = await fetch('commandes.php', {method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded','X-Requested-With':'XMLHttpRequest'},body:fd});
                const ct = r.headers.get('content-type');
                if(!ct || !ct.includes('application/json')) { const t = await r.text(); console.error('Non-JSON:', t.substring(0,200)); throw new Error('Réponse invalide'); }
                return await r.json();
            } catch(e) { console.error(e); return {success:false,message:'Erreur de connexion'}; }
        }

        async function loadCommandes() {
            if(APP.isLoading) return; APP.isLoading = true;
            const r = await apiCall({action:'getSectionData',search:APP.currentSearch,page:APP.currentPage,perPage:APP.perPage,statut:document.getElementById('statutFilter')?.value||'',date_from:document.getElementById('dateFrom')?.value||'',date_to:document.getElementById('dateTo')?.value||''});
            APP.isLoading = false;
            if(r.success) { renderTable(r); document.getElementById('tableCount').textContent = `(${r.total})`; }
        }

        async function loadStats() {
            const r = await apiCall({action:'getStats'});
            if(r.success) {
                document.getElementById('statJour').textContent = r.stats.total_jour || 0;
                document.getElementById('statAttente').textContent = r.stats.en_attente || 0;
                document.getElementById('statEnCours').textContent = r.stats.en_cours || 0;
                document.getElementById('statPretes').textContent = r.stats.pretes || 0;
                document.getElementById('statLivraison').textContent = r.stats.commandes_livraison || 0;
            }
        }

        function renderTable(data) {
            const c = document.getElementById('tableContent');
            if(!data.items?.length) { c.innerHTML = '<div class="empty-state"><i class="fas fa-receipt"></i><p>Aucune commande trouvée</p></div>'; renderPagination(data); return; }
            let h = '<table class="data-table"><thead><tr><th>N° Commande</th><th>Client</th><th>Table</th><th>Art.</th><th>Montant</th><th>Statut</th><th>Date</th><th>Actions</th></tr></thead><tbody>';
            data.items.forEach(i => {
                h += `<tr ondblclick="openDetailModal(${i.id})">
                    <td><strong>${escapeHtml(i.numero_commande)}</strong></td>
                    <td>${escapeHtml(i.client_nom || 'Comptoir')}${i.client_tel ? '<br><small>'+escapeHtml(i.client_tel)+'</small>' : ''}</td>
                    <td>${i.table_numero ? escapeHtml(i.table_numero)+' <small>('+escapeHtml(i.salle_nom||'')+')</small>' : '—'}</td>
                    <td>${i.nb_articles || 0}</td>
                    <td><strong>${formatMoney(i.montant_total)}</strong></td>
                    <td><span class="status-badge status-${i.statut}">${statutLabel(i.statut)}</span></td>
                    <td>${formatDate(i.date_commande)}</td>
                    <td>
                        <div class="cell-actions" onclick="event.stopPropagation()">
                            <button class="action-btn" onclick="openDetailModal(${i.id})" title="Détail"><i class="fas fa-eye"></i></button>
                            <button class="action-btn" onclick="openStatutModal(${i.id},'${i.statut}','${escapeHtml(i.numero_commande)}')" title="Changer statut"><i class="fas fa-arrow-right"></i></button>
                            ${i.statut !== 'payee' && i.statut !== 'annulee' && i.statut !== 'livree' ? `<button class="action-btn success" onclick="openPaiementModal(${i.id},'${escapeHtml(i.numero_commande)}')" title="Paiement"><i class="fas fa-money-bill"></i></button>` : ''}
                            <button class="action-btn danger" onclick="deleteCommande(${i.id})" title="Supprimer"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>`;
            });
            h += '</tbody></table>'; c.innerHTML = h; renderPagination(data);
        }

        function renderPagination(d) {
            const c = document.getElementById('paginationContainer');
            if(d.totalPages <= 1) { c.innerHTML = ''; return; }
            let h = `<span style="color:var(--text-muted);font-size:0.85rem;">${d.total} résultat(s)</span><div class="pagination">`;
            h += `<button class="pagination-btn" onclick="APP.currentPage=${d.page-1};loadCommandes()" ${d.page<=1?'disabled':''}><i class="fas fa-chevron-left"></i></button>`;
            for(let i=1;i<=d.totalPages;i++) {
                if(i===1||i===d.totalPages||(i>=d.page-1&&i<=d.page+1)) h += `<button class="pagination-btn ${i===d.page?'active':''}" onclick="APP.currentPage=${i};loadCommandes()">${i}</button>`;
                else if(i===d.page-2||i===d.page+2) h += '<span style="padding:0 4px;">...</span>';
            }
            h += `<button class="pagination-btn" onclick="APP.currentPage=${d.page+1};loadCommandes()" ${d.page>=d.totalPages?'disabled':''}><i class="fas fa-chevron-right"></i></button>`;
            h += '</div>'; c.innerHTML = h;
        }

        function performSearch() { clearTimeout(APP.st); APP.st = setTimeout(()=>{APP.currentSearch=document.getElementById('searchInput').value.trim();APP.currentPage=1;loadCommandes();},300); }
        function applyFilters() { APP.currentPage=1; loadCommandes(); }
        function filterByStatut(s) { document.getElementById('statutFilter').value=s; applyFilters(); }

        // ===== MODALE DÉTAIL =====
        async function openDetailModal(id) {
            APP.currentCommandeId = id;
            const r = await apiCall({action:'getCommande',id});
            if(!r.success || !r.commande) { showToast('error',r.message||'Commande non trouvée'); return; }
            const c = r.commande;
            document.getElementById('detailModalTitle').textContent = 'Commande ' + escapeHtml(c.numero_commande);
            
            let details = (c.details||[]).map(d => `
                <tr>
                    <td>${escapeHtml(d.plat_nom)}</td>
                    <td style="text-align:center;">${d.quantite}</td>
                    <td style="text-align:right;">${formatMoney(d.prix_unitaire)}</td>
                    <td style="text-align:right;"><strong>${formatMoney(d.prix_unitaire*d.quantite)}</strong></td>
                </tr>
            `).join('') || '<tr><td colspan="4">Aucun article</td></tr>';
            
            document.getElementById('detailModalBody').innerHTML = `
                <div class="form-row">
                    <div class="form-group"><label>Client</label><p><strong>${escapeHtml(c.client_nom || 'Client comptoir')}</strong></p></div>
                    <div class="form-group"><label>Téléphone</label><p>${escapeHtml(c.client_tel || '—')}</p></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Table</label><p>${c.table_numero ? '<strong>'+escapeHtml(c.table_numero)+'</strong> ('+escapeHtml(c.salle_nom||'')+')' : 'Livraison / À emporter'}</p></div>
                    <div class="form-group"><label>Statut</label><p><span class="status-badge status-${c.statut}">${statutLabel(c.statut)}</span></p></div>
                </div>
                <div class="form-group"><label>Articles commandés</label>
                    <table class="data-table" style="margin-top:8px;">
                        <thead><tr><th>Plat</th><th style="text-align:center;">Qté</th><th style="text-align:right;">Prix</th><th style="text-align:right;">Total</th></tr></thead>
                        <tbody>${details}</tbody>
                    </table>
                </div>
                <div class="form-row" style="margin-top:12px;">
                    <div class="form-group"><label>Sous-total</label><p><strong>${formatMoney(c.sous_total||0)}</strong></p></div>
                    <div class="form-group"><label>Total</label><p style="font-size:1.3rem;font-weight:700;color:var(--gold);">${formatMoney(c.montant_total)}</p></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Payé</label><p style="color:var(--success);"><strong>${formatMoney(c.total_paye||0)}</strong></p></div>
                    <div class="form-group"><label>Reste</label><p style="color:${(c.reste_a_payer||0)>0?'var(--danger)':'var(--success)'};"><strong>${formatMoney(c.reste_a_payer||0)}</strong></p></div>
                </div>
                ${c.livraison ? `<div class="form-group"><label>Livraison</label><p>${escapeHtml(c.livraison.adresse_livraison||'')} · Frais: ${formatMoney(c.livraison.frais_livraison||0)} · Statut: ${statutLabel(c.livraison.statut||'')}</p></div>` : ''}
                ${c.avis ? `<div class="form-group"><label>Avis client</label><p>⭐ ${c.avis.note}/5 - ${escapeHtml(c.avis.commentaire||'Pas de commentaire')}</p></div>` : ''}
            `;
            
            let footer = `<button class="btn btn-secondary" onclick="closeDetailModal()">Fermer</button>`;
            if(c.statut !== 'payee' && c.statut !== 'annulee' && c.statut !== 'livree') {
                footer += `<button class="btn btn-primary" onclick="closeDetailModal();openStatutModal(${c.id},'${c.statut}','${escapeHtml(c.numero_commande)}')"><i class="fas fa-arrow-right"></i> Changer statut</button>`;
                footer += `<button class="btn btn-success" onclick="closeDetailModal();openPaiementModal(${c.id},'${escapeHtml(c.numero_commande)}')"><i class="fas fa-money-bill"></i> Paiement</button>`;
            }
            document.getElementById('detailModalFooter').innerHTML = footer;
            document.getElementById('detailModal').classList.add('active');
        }

        function closeDetailModal() { document.getElementById('detailModal').classList.remove('active'); }

        // ===== MODALE STATUT =====
        function openStatutModal(id, currentStatut, numero) {
            APP.currentCommandeId = id;
            document.getElementById('statutCommandeNum').textContent = numero + ' (' + statutLabel(currentStatut) + ')';
            document.getElementById('statutSelect').value = currentStatut;
            document.getElementById('statutModal').classList.add('active');
        }

        function closeStatutModal() { document.getElementById('statutModal').classList.remove('active'); }

        async function submitStatutChange() {
            const id = APP.currentCommandeId;
            const statut = document.getElementById('statutSelect').value;
            const btn = document.getElementById('btnStatutSubmit');
            btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            const r = await apiCall({action:'changeStatut',id,statut});
            btn.disabled = false; btn.innerHTML = '<i class="fas fa-arrow-right"></i> Changer';
            
            if(r.success) { closeStatutModal(); closeDetailModal(); loadCommandes(); loadStats(); showToast('success',r.message); }
            else showToast('error',r.message);
        }

        // ===== MODALE PAIEMENT =====
        async function openPaiementModal(id, numero) {
            APP.currentCommandeId = id;
            document.getElementById('paiementCommandeNum').textContent = numero;
            
            // Charger le reste à payer
            const r = await apiCall({action:'getCommande',id});
            if(r.success && r.commande) {
                const reste = r.commande.reste_a_payer || r.commande.montant_total || 0;
                document.getElementById('paiementReste').textContent = formatMoney(reste);
                document.getElementById('paiementMontant').value = reste;
                document.getElementById('paiementMontant').max = reste;
            }
            
            document.getElementById('paiementModal').classList.add('active');
            setTimeout(() => document.getElementById('paiementMontant').focus(), 300);
        }

        function closePaiementModal() { document.getElementById('paiementModal').classList.remove('active'); }

        async function submitPaiement() {
            const id = APP.currentCommandeId;
            const montant = parseFloat(document.getElementById('paiementMontant').value);
            const mode = document.getElementById('paiementMode').value;
            
            if(!montant || montant <= 0) { showToast('error','Montant invalide'); return; }
            
            const btn = document.getElementById('btnPaiementSubmit');
            btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            const r = await apiCall({action:'addPaiement',id,montant,mode_paiement:mode});
            btn.disabled = false; btn.innerHTML = '<i class="fas fa-check"></i> Valider le paiement';
            
            if(r.success) { closePaiementModal(); closeDetailModal(); loadCommandes(); loadStats(); showToast('success',r.message); }
            else showToast('error',r.message);
        }

        // ===== SUPPRESSION =====
        async function deleteCommande(id) {
            if(!confirm('Supprimer définitivement cette commande ?')) return;
            const r = await apiCall({action:'delete',id});
            if(r.success) { loadCommandes(); loadStats(); showToast('success',r.message); }
            else showToast('error',r.message);
        }

        function showToast(type,msg) {
            const icons = {success:'fa-check-circle',error:'fa-times-circle',warning:'fa-exclamation-triangle',info:'fa-info-circle'};
            const t = document.createElement('div');
            t.className = `toast toast-${type}`;
            t.innerHTML = `<i class="fas ${icons[type]||icons.info}"></i> ${escapeHtml(msg)}`;
            document.getElementById('toastContainer').appendChild(t);
            setTimeout(()=>{t.style.opacity='0';t.style.transition='opacity 0.3s';setTimeout(()=>t.remove(),300);},3000);
        }

        function initTheme() {
            const btn = document.getElementById('themeToggle');
            const saved = localStorage.getItem('vivaciteTheme');
            function apply(t) { document.body.classList.toggle('dark',t==='dark'); btn.querySelector('i').className = t==='dark'?'fas fa-sun':'fas fa-moon'; localStorage.setItem('vivaciteTheme',t); }
            apply(saved==='dark'?'dark':'light');
            btn.addEventListener('click',()=>apply(document.body.classList.contains('dark')?'light':'dark'));
        }

        document.addEventListener('DOMContentLoaded', async () => {
            initTheme();
            document.getElementById('menuToggle')?.addEventListener('click',()=>document.querySelector('.sidebar').classList.toggle('open'));
            document.getElementById('sidebarClose')?.addEventListener('click',()=>document.querySelector('.sidebar').classList.remove('open'));
            document.getElementById('detailModal').addEventListener('click',e=>{if(e.target===e.currentTarget)closeDetailModal();});
            document.getElementById('statutModal').addEventListener('click',e=>{if(e.target===e.currentTarget)closeStatutModal();});
            document.getElementById('paiementModal').addEventListener('click',e=>{if(e.target===e.currentTarget)closePaiementModal();});
            document.addEventListener('keydown',e=>{if(e.key==='Escape'){closeDetailModal();closeStatutModal();closePaiementModal();}});
            await loadStats();
            await loadCommandes();
        });
    </script>
</body>
</html>