<?php
/**
 * ============================================
 * GESTION DES CLIENTS - VIVACITÉ GRILL
 * ============================================
 * Version refactorisée - Navigation dynamique sans URL
 * Accessible par : Admin, Manager
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

// Vérifier l'authentification et le rôle
initAdminPage(['admin', 'manager']);

// Récupérer l'utilisateur connecté
$currentUser = getCurrentUser();

// Section courante (par défaut : clients)
$currentSection = 'clients';

// ============================================
// API ENDPOINT POUR LES REQUÊTES AJAX
// ============================================
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    header('Content-Type: application/json');
    session_write_close();
    
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    $section = $_POST['section'] ?? $_GET['section'] ?? 'clients';
    $id = $_POST['id'] ?? $_GET['id'] ?? null;
    $search = $_POST['search'] ?? $_GET['search'] ?? '';
    $page = max(1, (int)($_POST['page'] ?? $_GET['page'] ?? 1));
    $perPage = (int)($_POST['perPage'] ?? $_GET['perPage'] ?? 10);
    $statutFilter = $_POST['statut'] ?? $_GET['statut'] ?? '';
    $noteFilter = $_POST['note'] ?? $_GET['note'] ?? '';
    
    try {
        switch ($action) {
            case 'getSectionData':
                $result = getSectionData($section, $search, $page, $perPage, $statutFilter);
                echo json_encode($result);
                break;
                
            case 'getItem':
                $result = getItemData($section, $id);
                echo json_encode($result);
                break;
                
            case 'create':
                $data = json_decode($_POST['data'] ?? '[]', true);
                $result = saveItem($section, 'create', null, $data);
                echo json_encode($result);
                break;
                
            case 'update':
                $data = json_decode($_POST['data'] ?? '[]', true);
                $result = saveItem($section, 'update', $id, $data);
                echo json_encode($result);
                break;
                
            case 'delete':
                $result = deleteItem($section, $id);
                echo json_encode($result);
                break;
                
            case 'getStats':
                $result = getStats();
                echo json_encode($result);
                break;
                
            case 'getAvis':
                $result = getAvis($search, $page, $perPage, $noteFilter);
                echo json_encode($result);
                break;
                
            case 'updateAvisStatus':
                $avisId = $_POST['avis_id'] ?? null;
                $newStatus = $_POST['statut_avis'] ?? '';
                $result = updateAvisStatus($avisId, $newStatus);
                echo json_encode($result);
                break;
                
            case 'deleteAvis':
                $avisId = $_POST['avis_id'] ?? null;
                $result = deleteAvis($avisId);
                echo json_encode($result);
                break;
                
            case 'getClientDetails':
                $result = getClientDetails($id);
                echo json_encode($result);
                break;
                
            case 'changeStatut':
                $newStatut = $_POST['statut'] ?? '';
                $result = changeClientStatut($id, $newStatut);
                echo json_encode($result);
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
// FONCTIONS DE MANIPULATION DES DONNÉES
// ============================================

function getSectionData($section, $search, $page, $perPage, $statutFilter = '') {
    global $pdo;
    
    switch ($section) {
        case 'clients':
            return getClients($search, $page, $perPage, $statutFilter);
        case 'avis':
            return getAvis($search, $page, $perPage);
        default:
            return ['success' => false, 'message' => 'Section invalide'];
    }
}

function getClients($search, $page, $perPage, $statutFilter = '') {
    global $pdo;
    
    $where = "WHERE c.`delete` = 0";
    $params = [];
    
    if ($search) {
        $where .= " AND (c.nom_complet LIKE :search OR c.email LIKE :search OR c.telephone LIKE :search OR p.ville LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    if ($statutFilter && in_array($statutFilter, ['actif', 'inactif', 'vip'])) {
        $where .= " AND c.statut = :statut";
        $params[':statut'] = $statutFilter;
    }
    
    $offset = ($page - 1) * $perPage;
    
    $countQuery = "SELECT COUNT(*) FROM clients c LEFT JOIN profils_clients p ON c.id = p.client_id AND p.`delete` = 0 $where";
    $countStmt = $pdo->prepare($countQuery);
    foreach ($params as $key => $value) {
        $countStmt->bindValue($key, $value);
    }
    $countStmt->execute();
    $total = (int)$countStmt->fetchColumn();
    
    $dataQuery = "
        SELECT c.*, 
               p.date_naissance, p.sexe, p.allergies, p.preferences_alimentaires,
               p.adresse, p.ville,
               (SELECT COUNT(*) FROM commandes cmd WHERE cmd.client_id = c.id AND cmd.`delete` = 0) as nb_commandes,
               (SELECT COALESCE(SUM(cmd.montant_total), 0) FROM commandes cmd WHERE cmd.client_id = c.id AND cmd.`delete` = 0 AND cmd.statut = 'payee') as total_depense,
               (SELECT MAX(cmd.date_commande) FROM commandes cmd WHERE cmd.client_id = c.id AND cmd.`delete` = 0) as derniere_commande,
               (SELECT ROUND(AVG(ac.note), 1) FROM avis_clients ac WHERE ac.client_id = c.id AND ac.`delete` = 0 AND ac.statut = 'approuve') as note_moyenne
        FROM clients c
        LEFT JOIN profils_clients p ON c.id = p.client_id AND p.`delete` = 0
        $where
        ORDER BY c.created_at DESC
        LIMIT $offset, $perPage
    ";
    
    $dataStmt = $pdo->prepare($dataQuery);
    foreach ($params as $key => $value) {
        $dataStmt->bindValue($key, $value);
    }
    $dataStmt->execute();
    $items = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
    
    return [
        'success' => true,
        'items' => $items,
        'total' => $total,
        'page' => $page,
        'perPage' => $perPage,
        'totalPages' => ceil($total / $perPage)
    ];
}

function getItemData($section, $id) {
    global $pdo;
    
    if (!$id) {
        return ['success' => false, 'message' => 'ID requis'];
    }
    
    if ($section === 'clients') {
        return getClientDetails($id);
    }
    
    return ['success' => false, 'message' => 'Section invalide'];
}

function getClientDetails($id) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT c.*, p.*
        FROM clients c
        LEFT JOIN profils_clients p ON c.id = p.client_id AND p.`delete` = 0
        WHERE c.id = :id AND c.`delete` = 0
    ");
    $stmt->execute([':id' => $id]);
    $client = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$client) {
        return ['success' => false, 'message' => 'Client non trouvé'];
    }
    
    // Commandes du client
    $stmt = $pdo->prepare("
        SELECT id, numero_commande, statut, montant_total, date_commande
        FROM commandes
        WHERE client_id = :client_id AND `delete` = 0
        ORDER BY date_commande DESC
        LIMIT 10
    ");
    $stmt->execute([':client_id' => $id]);
    $client['commandes'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Avis du client
    $stmt = $pdo->prepare("
        SELECT ac.*, cmd.numero_commande
        FROM avis_clients ac
        LEFT JOIN commandes cmd ON ac.commande_id = cmd.id
        WHERE ac.client_id = :client_id AND ac.`delete` = 0
        ORDER BY ac.date_avis DESC
    ");
    $stmt->execute([':client_id' => $id]);
    $client['avis'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    return ['success' => true, 'item' => $client];
}

function saveItem($section, $action, $id, $data) {
    global $pdo;
    
    if (empty($data)) {
        return ['success' => false, 'message' => 'Données requises'];
    }
    
    if ($section === 'clients') {
        return saveClient($action, $id, $data);
    }
    
    return ['success' => false, 'message' => 'Section non supportée'];
}

function saveClient($action, $id, $data) {
    global $pdo;
    
    // Validation champs requis
    $required = ['nom_complet', 'telephone'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            return ['success' => false, 'message' => "Le champ $field est requis"];
        }
    }
    
    $pdo->beginTransaction();
    
    try {
        // Vérifier unicité téléphone
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM clients WHERE telephone = :tel AND id != :id AND `delete` = 0");
        $checkStmt->execute([':tel' => $data['telephone'], ':id' => $id ?? 0]);
        if ($checkStmt->fetchColumn() > 0) {
            return ['success' => false, 'message' => 'Ce numéro de téléphone est déjà utilisé'];
        }
        
        // Vérifier unicité email
        if (!empty($data['email'])) {
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM clients WHERE email = :email AND id != :id AND `delete` = 0");
            $checkStmt->execute([':email' => $data['email'], ':id' => $id ?? 0]);
            if ($checkStmt->fetchColumn() > 0) {
                return ['success' => false, 'message' => 'Cet email est déjà utilisé'];
            }
        }
        
        if ($action === 'create') {
            $mot_de_passe = !empty($data['mot_de_passe']) ? password_hash($data['mot_de_passe'], PASSWORD_DEFAULT) : password_hash('123456', PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("
                INSERT INTO clients (nom_complet, email, telephone, mot_de_passe, statut) 
                VALUES (:nom, :email, :tel, :mdp, :statut)
            ");
            $stmt->execute([
                ':nom' => $data['nom_complet'],
                ':email' => $data['email'] ?: null,
                ':tel' => $data['telephone'],
                ':mdp' => $mot_de_passe,
                ':statut' => $data['statut'] ?? 'actif'
            ]);
            $client_id = $pdo->lastInsertId();
        } else {
            $client_id = $id;
            
            if (!empty($data['mot_de_passe'])) {
                $stmt = $pdo->prepare("
                    UPDATE clients SET nom_complet = :nom, email = :email, telephone = :tel, 
                        mot_de_passe = :mdp, statut = :statut
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':nom' => $data['nom_complet'],
                    ':email' => $data['email'] ?: null,
                    ':tel' => $data['telephone'],
                    ':mdp' => password_hash($data['mot_de_passe'], PASSWORD_DEFAULT),
                    ':statut' => $data['statut'] ?? 'actif',
                    ':id' => $id
                ]);
            } else {
                $stmt = $pdo->prepare("
                    UPDATE clients SET nom_complet = :nom, email = :email, telephone = :tel, statut = :statut
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':nom' => $data['nom_complet'],
                    ':email' => $data['email'] ?: null,
                    ':tel' => $data['telephone'],
                    ':statut' => $data['statut'] ?? 'actif',
                    ':id' => $id
                ]);
            }
        }
        
        // Gestion du profil
        $profileData = [
            ':client_id' => $client_id,
            ':date_naissance' => $data['date_naissance'] ?: null,
            ':sexe' => $data['sexe'] ?: null,
            ':allergies' => $data['allergies'] ?: null,
            ':preferences' => $data['preferences_alimentaires'] ?: null,
            ':adresse' => $data['adresse'] ?: null,
            ':ville' => $data['ville'] ?: null
        ];
        
        // Vérifier si le profil existe
        $checkStmt = $pdo->prepare("SELECT id FROM profils_clients WHERE client_id = :client_id AND `delete` = 0");
        $checkStmt->execute([':client_id' => $client_id]);
        
        if ($checkStmt->fetch()) {
            $stmt = $pdo->prepare("
                UPDATE profils_clients SET 
                    date_naissance = :date_naissance, sexe = :sexe, allergies = :allergies,
                    preferences_alimentaires = :preferences, adresse = :adresse, ville = :ville
                WHERE client_id = :client_id AND `delete` = 0
            ");
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO profils_clients (client_id, date_naissance, sexe, allergies, preferences_alimentaires, adresse, ville) 
                VALUES (:client_id, :date_naissance, :sexe, :allergies, :preferences, :adresse, :ville)
            ");
        }
        $stmt->execute($profileData);
        
        $pdo->commit();
        
        return ['success' => true, 'message' => $action === 'create' ? 'Client créé avec succès' : 'Client mis à jour avec succès'];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function deleteItem($section, $id) {
    global $pdo;
    
    if (!$id) {
        return ['success' => false, 'message' => 'ID requis'];
    }
    
    try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("UPDATE clients SET `delete` = 1 WHERE id = :id");
        $stmt->execute([':id' => $id]);
        
        $stmt = $pdo->prepare("UPDATE profils_clients SET `delete` = 1 WHERE client_id = :client_id");
        $stmt->execute([':client_id' => $id]);
        
        $pdo->commit();
        
        return ['success' => true, 'message' => 'Client supprimé avec succès'];
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function changeClientStatut($id, $newStatut) {
    global $pdo;
    
    $allowed = ['actif', 'inactif', 'vip'];
    
    if (!$id || !in_array($newStatut, $allowed)) {
        return ['success' => false, 'message' => 'Paramètres invalides'];
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE clients SET statut = :statut WHERE id = :id");
        $stmt->execute([':statut' => $newStatut, ':id' => $id]);
        
        $labels = ['actif' => 'Actif', 'inactif' => 'Inactif', 'vip' => 'VIP'];
        return ['success' => true, 'message' => 'Statut changé en ' . ($labels[$newStatut] ?? $newStatut)];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// ============================================
// FONCTIONS STATISTIQUES
// ============================================
function getStats() {
    global $pdo;
    
    try {
        $stats = [
            'total_clients' => 0,
            'clients_actifs' => 0,
            'clients_vip' => 0,
            'nouveaux_mois' => 0,
            'total_avis' => 0,
            'note_moyenne_globale' => 0,
            'avis_en_attente' => 0,
            'total_depenses' => 0,
            'commande_moyenne' => 0
        ];
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM clients WHERE `delete` = 0");
        $stats['total_clients'] = (int)$stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM clients WHERE `delete` = 0 AND statut = 'actif'");
        $stats['clients_actifs'] = (int)$stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM clients WHERE `delete` = 0 AND statut = 'vip'");
        $stats['clients_vip'] = (int)$stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM clients WHERE `delete` = 0 AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
        $stats['nouveaux_mois'] = (int)$stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM avis_clients WHERE `delete` = 0");
        $stats['total_avis'] = (int)$stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT ROUND(AVG(note), 1) FROM avis_clients WHERE `delete` = 0 AND statut = 'approuve'");
        $stats['note_moyenne_globale'] = (float)($stmt->fetchColumn() ?: 0);
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM avis_clients WHERE `delete` = 0 AND statut = 'en_attente'");
        $stats['avis_en_attente'] = (int)$stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COALESCE(SUM(montant_total), 0) FROM commandes WHERE `delete` = 0 AND statut = 'payee'");
        $stats['total_depenses'] = (float)$stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT ROUND(AVG(montant_total), 0) FROM commandes WHERE `delete` = 0 AND statut = 'payee'");
        $stats['commande_moyenne'] = (float)($stmt->fetchColumn() ?: 0);
        
        return ['success' => true, 'stats' => $stats];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// ============================================
// FONCTIONS AVIS
// ============================================
function getAvis($search, $page, $perPage, $noteFilter = '') {
    global $pdo;
    
    $where = "WHERE ac.`delete` = 0";
    $params = [];
    
    if ($search) {
        $where .= " AND (c.nom_complet LIKE :search OR ac.commentaire LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    if ($noteFilter && in_array($noteFilter, ['1', '2', '3', '4', '5'])) {
        $where .= " AND ac.note = :note";
        $params[':note'] = (int)$noteFilter;
    }
    
    $offset = ($page - 1) * $perPage;
    
    $countQuery = "SELECT COUNT(*) FROM avis_clients ac JOIN clients c ON ac.client_id = c.id $where";
    $countStmt = $pdo->prepare($countQuery);
    foreach ($params as $key => $value) {
        $countStmt->bindValue($key, $value);
    }
    $countStmt->execute();
    $total = (int)$countStmt->fetchColumn();
    
    $dataQuery = "
        SELECT ac.*, c.nom_complet, c.telephone, cmd.numero_commande
        FROM avis_clients ac
        JOIN clients c ON ac.client_id = c.id
        LEFT JOIN commandes cmd ON ac.commande_id = cmd.id
        $where
        ORDER BY ac.date_avis DESC
        LIMIT $offset, $perPage
    ";
    
    $dataStmt = $pdo->prepare($dataQuery);
    foreach ($params as $key => $value) {
        $dataStmt->bindValue($key, $value);
    }
    $dataStmt->execute();
    $items = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
    
    return [
        'success' => true,
        'items' => $items,
        'total' => $total,
        'page' => $page,
        'perPage' => $perPage,
        'totalPages' => ceil($total / $perPage)
    ];
}

function updateAvisStatus($avisId, $newStatus) {
    global $pdo;
    
    $allowed = ['en_attente', 'approuve', 'rejete', 'rependu'];
    
    if (!$avisId || !in_array($newStatus, $allowed)) {
        return ['success' => false, 'message' => 'Paramètres invalides'];
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE avis_clients SET statut = :statut WHERE id = :id");
        $stmt->execute([':statut' => $newStatus, ':id' => $avisId]);
        
        $labels = [
            'en_attente' => 'En attente',
            'approuve' => 'Approuvé',
            'rejete' => 'Rejeté',
            'rependu' => 'Répondu'
        ];
        
        return ['success' => true, 'message' => 'Statut changé en ' . ($labels[$newStatus] ?? $newStatus)];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function deleteAvis($avisId) {
    global $pdo;
    
    if (!$avisId) {
        return ['success' => false, 'message' => 'ID requis'];
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE avis_clients SET `delete` = 1 WHERE id = :id");
        $stmt->execute([':id' => $avisId]);
        
        return ['success' => true, 'message' => 'Avis supprimé avec succès'];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vivacité Grill - Clients</title>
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
            --vip: #8b5cf6;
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

        /* ===== SIDEBAR (styles standards) ===== */
        .sidebar {
            width: 260px; background: var(--sidebar-bg); height: 100vh;
            display: flex; flex-direction: column; flex-shrink: 0;
            border-right: 1px solid rgba(212, 175, 55, 0.1);
            position: fixed; left: 0; top: 0; z-index: 1000;
            transition: transform 0.3s ease;
        }
        .sidebar.open { transform: translateX(0); }
        .sidebar-close { display: none; position: absolute; top: 18px; right: 18px; width: 36px; height: 36px; border: none; border-radius: 8px; background: rgba(255,255,255,0.08); color: #ffffff; cursor: pointer; }
        .sidebar-header { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .logo { display: flex; align-items: center; gap: 12px; }
        .logo img { width: 40px; height: 40px; border-radius: 8px; object-fit: cover; }
        .logo-text { color: var(--gold); font-size: 1.1rem; font-weight: 600; letter-spacing: 0.5px; }
        .sidebar-nav { flex: 1; overflow-y: auto; padding: 8px 12px; }
        .nav-section { margin-bottom: 8px; }
        .nav-section-title { padding: 8px 16px; color: rgba(255,255,255,0.4); font-size: 0.75rem; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; }
        .nav-item { display: flex; align-items: center; gap: 12px; padding: 10px 16px; margin: 2px 8px; border-radius: 6px; color: rgba(255,255,255,0.7); font-size: 0.9rem; cursor: pointer; transition: all 0.2s; text-decoration: none; }
        .nav-item:hover { background: var(--sidebar-hover); color: white; }
        .nav-item.active { background: rgba(212, 175, 55, 0.15); color: var(--gold); }
        .nav-item i { width: 18px; font-size: 0.95rem; text-align: center; }
        .sidebar-footer { padding: 16px; border-top: 1px solid rgba(255,255,255,0.05); }
        .user-card { display: flex; align-items: center; gap: 12px; padding: 8px; border-radius: 8px; cursor: pointer; transition: background 0.2s; }
        .user-card:hover { background: var(--sidebar-hover); }
        .user-avatar { width: 36px; height: 36px; border-radius: 50%; background: var(--gold); display: flex; align-items: center; justify-content: center; color: var(--sidebar-bg); font-weight: 700; font-size: 0.9rem; }
        .user-info { flex: 1; }
        .user-name { color: white; font-size: 0.9rem; font-weight: 500; }
        .user-role { color: rgba(255,255,255,0.5); font-size: 0.75rem; }

        /* ===== MAIN ===== */
        .main { flex: 1; display: flex; flex-direction: column; overflow: hidden; margin-left: 260px; }
        .main-header { height: 60px; background: var(--card-bg); border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; padding: 0 24px; flex-shrink: 0; }
        .header-title { font-size: 1.1rem; font-weight: 600; color: var(--text-primary); }
        .header-actions { display: flex; gap: 12px; align-items: center; }
        .menu-toggle { display: none; width: 36px; height: 36px; border-radius: 8px; border: 1px solid var(--border); background: var(--card-bg); color: var(--text-secondary); cursor: pointer; align-items: center; justify-content: center; }
        .theme-toggle { width: 36px; height: 36px; border-radius: 8px; border: 1px solid var(--border); background: var(--card-bg); color: var(--text-secondary); cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s; }
        .theme-toggle:hover { background: var(--main-bg); color: var(--gold); border-color: var(--gold); }
        .logout-btn { padding: 8px 14px; border-radius: 8px; border: 1px solid var(--danger); background: transparent; color: var(--danger); font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; gap: 6px; text-decoration: none; transition: all 0.2s; }
        .logout-btn:hover { background: var(--danger); color: white; }
        .main-body { flex: 1; overflow-y: auto; padding: 24px; }

        /* ===== BREADCRUMB ===== */
        .breadcrumb-container { background: var(--card-bg); border-radius: 12px; padding: 16px 20px; margin-bottom: 20px; border: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; }
        .breadcrumb { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .breadcrumb-item { display: flex; align-items: center; gap: 8px; color: var(--text-muted); font-size: 0.85rem; text-decoration: none; transition: color 0.2s; }
        .breadcrumb-item:hover { color: var(--gold); }
        .breadcrumb-item.active { color: var(--text-primary); font-weight: 600; }
        .breadcrumb-item i { font-size: 0.7rem; color: var(--text-muted); }

        .btn { padding: 10px 20px; border-radius: 8px; font-size: 0.9rem; font-weight: 500; cursor: pointer; transition: all 0.2s; border: 1px solid transparent; font-family: inherit; display: inline-flex; align-items: center; gap: 6px; }
        .btn-primary { background: var(--gold); color: var(--sidebar-bg); border-color: var(--gold); }
        .btn-primary:hover { background: var(--gold-light); transform: translateY(-1px); }
        .btn-secondary { background: var(--card-bg); color: var(--text-secondary); border-color: var(--border); }
        .btn-secondary:hover { background: var(--main-bg); border-color: var(--gold); color: var(--gold); }
        .btn-danger { background: var(--danger); color: white; border-color: var(--danger); }
        .btn-danger:hover { opacity: 0.9; }
        .btn-sm { padding: 6px 12px; font-size: 0.8rem; }

        /* ===== STATS BAR ===== */
        .stats-bar { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px; margin-bottom: 24px; }
        .stat-card { background: var(--card-bg); border: 1px solid var(--border); border-radius: 12px; padding: 16px; display: flex; align-items: center; gap: 12px; }
        .stat-icon { width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; }
        .stat-icon.blue { background: rgba(59, 130, 246, 0.1); color: var(--info); }
        .stat-icon.green { background: rgba(34, 197, 94, 0.1); color: var(--success); }
        .stat-icon.purple { background: rgba(139, 92, 246, 0.1); color: var(--vip); }
        .stat-icon.gold { background: rgba(212, 175, 55, 0.1); color: var(--gold); }
        .stat-icon.red { background: rgba(239, 68, 68, 0.1); color: var(--danger); }
        .stat-info h4 { font-size: 0.75rem; color: var(--text-muted); margin-bottom: 2px; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-info p { font-size: 1.4rem; font-weight: 700; color: var(--text-primary); }

        /* ===== SUB MENU ===== */
        .submenu-container { display: flex; gap: 4px; margin-bottom: 20px; flex-wrap: wrap; align-items: center; }
        .submenu-item { padding: 10px 20px; border-radius: 8px; font-size: 0.9rem; color: var(--text-secondary); cursor: pointer; transition: all 0.2s; border: none; background: transparent; font-family: inherit; font-weight: 500; text-decoration: none; }
        .submenu-item:hover { background: rgba(212, 175, 55, 0.1); color: var(--gold-dark); }
        .submenu-item.active { background: var(--gold); color: var(--sidebar-bg); font-weight: 600; }
        .filter-select { padding: 8px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 0.85rem; background: var(--card-bg); color: var(--text-primary); font-family: inherit; cursor: pointer; margin-left: auto; }
        .filter-select:focus { outline: none; border-color: var(--gold); }

        /* ===== TABLE CARD ===== */
        .table-card { background: var(--card-bg); border-radius: 12px; border: 1px solid var(--border); overflow: hidden; }
        .table-toolbar { padding: 16px 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
        .table-title { font-size: 1rem; font-weight: 600; color: var(--text-primary); }
        .table-title span { color: var(--text-muted); font-weight: 400; font-size: 0.9rem; }
        .toolbar-right { display: flex; gap: 12px; align-items: center; }
        .search-box { position: relative; }
        .search-box input { padding: 8px 12px 8px 36px; border: 1px solid var(--border); border-radius: 8px; font-size: 0.9rem; width: 240px; transition: all 0.2s; font-family: inherit; background: var(--card-bg); color: var(--text-primary); }
        .search-box input:focus { outline: none; border-color: var(--gold); box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1); }
        .search-box i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 0.85rem; }
        .table-wrapper { overflow-x: auto; }

        .data-table { width: 100%; border-collapse: collapse; min-width: 700px; }
        .data-table thead th { padding: 14px 20px; text-align: left; font-size: 0.8rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid var(--border); background: var(--main-bg); white-space: nowrap; }
        .data-table tbody td { padding: 14px 20px; font-size: 0.9rem; border-bottom: 1px solid var(--border); color: var(--text-primary); }
        .data-table tbody tr:hover { background: rgba(212, 175, 55, 0.02); }
        .data-table tbody tr:last-child td { border-bottom: none; }

        .cell-name { display: flex; align-items: center; gap: 12px; }
        .cell-avatar { width: 36px; height: 36px; border-radius: 50%; background: linear-gradient(135deg, var(--info), #818cf8); display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 0.85rem; flex-shrink: 0; }
        .cell-avatar.vip { background: linear-gradient(135deg, var(--vip), var(--gold)); }
        .cell-name-info { display: flex; flex-direction: column; }
        .cell-name-main { font-weight: 600; color: var(--text-primary); }
        .cell-name-sub { font-size: 0.8rem; color: var(--text-muted); }

        .status-badge { padding: 4px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 600; display: inline-block; white-space: nowrap; }
        .status-actif { background: rgba(34, 197, 94, 0.1); color: var(--success); }
        .status-inactif { background: rgba(239, 68, 68, 0.1); color: var(--danger); }
        .status-vip { background: rgba(139, 92, 246, 0.1); color: var(--vip); }
        .status-en_attente { background: rgba(245, 158, 11, 0.1); color: var(--warning); }
        .status-approuve { background: rgba(34, 197, 94, 0.1); color: var(--success); }
        .status-rejete { background: rgba(239, 68, 68, 0.1); color: var(--danger); }
        .status-rependu { background: rgba(59, 130, 246, 0.1); color: var(--info); }

        .note-stars { color: var(--warning); font-size: 0.85rem; }
        .note-stars span { color: var(--text-muted); margin-left: 4px; }

        .avis-commentaire { max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

        .cell-actions { display: flex; gap: 6px; }
        .action-btn { width: 32px; height: 32px; border-radius: 6px; border: 1px solid var(--border); background: var(--card-bg); color: var(--text-secondary); cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s; font-size: 0.85rem; text-decoration: none; }
        .action-btn:hover { border-color: var(--gold); color: var(--gold); background: rgba(212, 175, 55, 0.05); }
        .action-btn.danger:hover { border-color: var(--danger); color: var(--danger); background: rgba(239, 68, 68, 0.05); }
        .action-btn.vip:hover { border-color: var(--vip); color: var(--vip); background: rgba(139, 92, 246, 0.05); }
        .action-btn.success:hover { border-color: var(--success); color: var(--success); background: rgba(34, 197, 94, 0.05); }

        /* ===== PAGINATION ===== */
        .pagination-container { padding: 16px 20px; border-top: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
        .pagination-info { font-size: 0.85rem; color: var(--text-muted); }
        .pagination-info strong { color: var(--text-primary); }
        .pagination { display: flex; gap: 4px; align-items: center; }
        .pagination-btn { min-width: 32px; height: 32px; padding: 0 8px; border-radius: 6px; border: 1px solid var(--border); background: var(--card-bg); font-size: 0.85rem; color: var(--text-secondary); cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s; text-decoration: none; font-family: inherit; }
        .pagination-btn:hover:not(.active):not(:disabled) { border-color: var(--gold); color: var(--gold); }
        .pagination-btn.active { background: var(--gold); color: var(--sidebar-bg); border-color: var(--gold); font-weight: 600; pointer-events: none; }
        .pagination-btn:disabled { opacity: 0.5; cursor: not-allowed; }
        .pagination-ellipsis { padding: 0 4px; color: var(--text-muted); font-size: 0.85rem; }

        /* ===== EMPTY STATE ===== */
        .empty-state { padding: 40px; text-align: center; color: var(--text-muted); }
        .empty-state i { font-size: 2rem; margin-bottom: 12px; color: var(--border); }

        /* ===== MODALES ===== */
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5); z-index: 2000; align-items: center; justify-content: center; backdrop-filter: blur(4px); }
        .modal-overlay.active { display: flex; animation: fadeIn 0.2s ease; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        @keyframes slideIn { from { transform: translateY(-20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .modal { background: var(--card-bg); border-radius: 12px; width: 90%; max-width: 650px; max-height: 90vh; overflow-y: auto; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); animation: slideIn 0.3s ease; }
        .modal-header { padding: 20px 24px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; background: var(--card-bg); z-index: 10; border-radius: 12px 12px 0 0; }
        .modal-title { font-size: 1.1rem; font-weight: 600; color: var(--text-primary); }
        .modal-close { width: 32px; height: 32px; border-radius: 6px; border: 1px solid var(--border); background: var(--card-bg); color: var(--text-secondary); cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s; }
        .modal-close:hover { border-color: var(--danger); color: var(--danger); }
        .modal-body { padding: 24px; }
        .modal-footer { padding: 16px 24px; border-top: 1px solid var(--border); display: flex; justify-content: flex-end; gap: 12px; position: sticky; bottom: 0; background: var(--card-bg); border-radius: 0 0 12px 12px; }

        /* ===== FORMULAIRES ===== */
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; margin-bottom: 6px; font-size: 0.85rem; font-weight: 500; color: var(--text-secondary); }
        .form-group label .required { color: var(--danger); margin-left: 2px; }
        .form-control { width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 0.9rem; background: var(--card-bg); color: var(--text-primary); font-family: inherit; transition: all 0.2s; }
        .form-control:focus { outline: none; border-color: var(--gold); box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1); }
        select.form-control { cursor: pointer; }
        textarea.form-control { resize: vertical; min-height: 80px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .form-section { margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--border); }
        .form-section-title { font-size: 0.9rem; font-weight: 600; color: var(--text-primary); margin-bottom: 12px; display: flex; align-items: center; gap: 8px; }
        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-size: 0.85rem; display: flex; align-items: center; gap: 8px; }
        .alert-error { background: rgba(239, 68, 68, 0.1); color: var(--danger); border: 1px solid rgba(239, 68, 68, 0.2); }

        /* ===== TOASTS ===== */
        .toast-container { position: fixed; top: 20px; right: 20px; z-index: 3000; display: flex; flex-direction: column; gap: 8px; }
        .toast { padding: 12px 20px; border-radius: 8px; color: white; font-size: 0.9rem; font-weight: 500; display: flex; align-items: center; gap: 8px; box-shadow: var(--shadow-lg); animation: slideInRight 0.3s ease, fadeOut 0.3s ease 2.7s forwards; max-width: 400px; }
        @keyframes slideInRight { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        @keyframes fadeOut { from { opacity: 1; } to { opacity: 0; } }
        .toast-success { background: var(--success); }
        .toast-error { background: var(--danger); }
        .toast-warning { background: var(--warning); }
        .toast-info { background: var(--info); }

        @media (max-width: 1024px) {
            .sidebar { transform: translateX(-100%); box-shadow: 2px 0 18px rgba(0,0,0,0.18); }
            .sidebar.open { transform: translateX(0); }
            .main { margin-left: 0; }
            .menu-toggle { display: inline-flex; }
            .sidebar-close { display: flex; }
            .main-body { padding: 20px 16px 24px; }
            .form-row { grid-template-columns: 1fr; }
            .toolbar-right { width: 100%; }
            .search-box { width: 100%; }
            .search-box input { width: 100%; }
            .filter-select { margin-left: 0; width: 100%; }
            .modal { width: 95%; max-height: 95vh; }
        }

        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(0,0,0,0.2); border-radius: 3px; }
        .sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); }
    </style>
</head>
<body>
    <div class="toast-container" id="toastContainer"></div>

    <!-- SIDEBAR -->
    <?php include __DIR__ . '/aside.php'; ?>

    <main class="main">
        <header class="main-header">
            <div class="header-title">Gestion des Clients</div>
            <div class="header-actions">
                <button class="menu-toggle" id="menuToggle" title="Menu"><i class="fas fa-bars"></i></button>
                <button class="theme-toggle" id="themeToggle" title="Thème"><i class="fas fa-moon"></i></button>
                <a href="../models/logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </header>

        <div class="main-body">
            <!-- BREADCRUMB -->
            <div class="breadcrumb-container">
                <nav class="breadcrumb">
                    <a class="breadcrumb-item" href="dashboard.php">Vivacité Grill</a>
                    <i class="fas fa-chevron-right"></i>
                    <span class="breadcrumb-item active" id="breadcrumbActive">Liste des clients</span>
                </nav>
                <div class="breadcrumb-actions">
                    <button class="btn btn-secondary" onclick="window.print()"><i class="fas fa-download"></i> Exporter</button>
                    <button class="btn btn-primary" id="btnAdd" onclick="openFormModal()"><i class="fas fa-plus"></i> Nouveau client</button>
                </div>
            </div>

            <!-- STATS BAR -->
            <div class="stats-bar" id="statsBar">
                <div class="stat-card"><div class="stat-icon blue"><i class="fas fa-users"></i></div><div class="stat-info"><h4>Total clients</h4><p id="statTotal">0</p></div></div>
                <div class="stat-card"><div class="stat-icon green"><i class="fas fa-user-check"></i></div><div class="stat-info"><h4>Actifs</h4><p id="statActifs">0</p></div></div>
                <div class="stat-card"><div class="stat-icon purple"><i class="fas fa-crown"></i></div><div class="stat-info"><h4>VIP</h4><p id="statVip">0</p></div></div>
                <div class="stat-card"><div class="stat-icon gold"><i class="fas fa-star"></i></div><div class="stat-info"><h4>Note moyenne</h4><p id="statNote">0</p></div></div>
                <div class="stat-card"><div class="stat-icon red"><i class="fas fa-clock"></i></div><div class="stat-info"><h4>Avis en attente</h4><p id="statAvisAttente">0</p></div></div>
                <div class="stat-card"><div class="stat-icon blue"><i class="fas fa-money-bill"></i></div><div class="stat-info"><h4>Panier moyen</h4><p id="statPanierMoyen">0</p></div></div>
            </div>

            <!-- SUB MENU -->
            <div class="submenu-container">
                <button class="submenu-item active" data-section="clients" onclick="switchSection('clients')"><i class="fas fa-users"></i> Clients</button>
                <button class="submenu-item" data-section="avis" onclick="switchSection('avis')"><i class="fas fa-star"></i> Avis clients</button>
                
                <select class="filter-select" id="statutFilter" onchange="applyFilters()" style="display:<?php echo $currentSection === 'clients' ? 'block' : 'none'; ?>">
                    <option value="">Tous les statuts</option>
                    <option value="actif">Actif</option>
                    <option value="inactif">Inactif</option>
                    <option value="vip">VIP</option>
                </select>
                
                <select class="filter-select" id="noteFilter" onchange="applyFilters()" style="display:none;">
                    <option value="">Toutes les notes</option>
                    <option value="5">★★★★★ (5)</option>
                    <option value="4">★★★★☆ (4)</option>
                    <option value="3">★★★☆☆ (3)</option>
                    <option value="2">★★☆☆☆ (2)</option>
                    <option value="1">★☆☆☆☆ (1)</option>
                </select>
            </div>

            <!-- TABLE CARD -->
            <div class="table-card">
                <div class="table-toolbar">
                    <div class="table-title" id="tableTitle">Clients <span id="tableCount">(0)</span></div>
                    <div class="toolbar-right">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="searchInput" placeholder="Rechercher..." oninput="performSearch()">
                        </div>
                    </div>
                </div>
                <div class="table-wrapper" id="tableContent">
                    <div class="empty-state"><i class="fas fa-spinner fa-spin"></i><p>Chargement...</p></div>
                </div>
                <div class="pagination-container" id="paginationContainer"></div>
            </div>
        </div>
    </main>

    <!-- MODAL CLIENT -->
    <div class="modal-overlay" id="formModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title" id="formModalTitle">Ajouter un client</h3>
                <button class="modal-close" onclick="closeFormModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body" id="formModalBody"></div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeFormModal()">Annuler</button>
                <button class="btn btn-primary" id="submitBtn" onclick="submitForm()"><i class="fas fa-save"></i> Enregistrer</button>
            </div>
        </div>
    </div>

    <!-- MODAL SUPPRESSION -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal" style="max-width: 440px;">
            <div class="modal-header">
                <h3 class="modal-title">Confirmer la suppression</h3>
                <button class="modal-close" onclick="closeDeleteModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-error"><i class="fas fa-exclamation-triangle"></i> Cette action est irréversible.</div>
                <p>Êtes-vous sûr de vouloir supprimer cet élément ?</p>
                <p style="margin-top: 8px; font-weight: 600;" id="deleteItemName"></p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeDeleteModal()">Annuler</button>
                <button class="btn btn-danger" id="confirmDeleteBtn" onclick="confirmDelete()"><i class="fas fa-trash"></i> Supprimer définitivement</button>
            </div>
        </div>
    </div>

    <script>
        const APP = {
            currentSection: 'clients',
            currentPage: 1,
            currentSearch: '',
            perPage: 10,
            itemToDelete: null,
            itemToDeleteType: null,
            editingItem: null,
            isLoading: false
        };

        const SECTION_CONFIG = {
            clients: { title: 'Clients', name: 'client', breadcrumb: 'Liste des clients' },
            avis: { title: 'Avis clients', name: 'avis', breadcrumb: 'Avis des clients' }
        };

        // ===== UTILITAIRES =====
        function escapeHtml(text) { if (!text) return ''; const div = document.createElement('div'); div.textContent = text; return div.innerHTML; }
        function getInitials(nom) { return (nom || '').substring(0, 2).toUpperCase() || '?'; }
        
        function formatDate(date) {
            if (!date) return '—';
            try { return new Date(date).toLocaleDateString('fr-FR', { year: 'numeric', month: 'short', day: 'numeric' }); }
            catch { return date; }
        }

        function formatMoney(amount) {
            return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'XOF', minimumFractionDigits: 0 }).format(amount || 0);
        }

        function capitalize(str) { if (!str) return ''; return str.charAt(0).toUpperCase() + str.slice(1); }

        function renderStars(note) {
            const full = Math.floor(note);
            const half = note - full >= 0.5 ? 1 : 0;
            const empty = 5 - full - half;
            return '★'.repeat(full) + (half ? '½' : '') + '☆'.repeat(empty);
        }

        // ===== API =====
        async function apiCall(params) {
            try {
                const formData = new URLSearchParams();
                Object.entries(params).forEach(([key, value]) => { formData.append(key, value); });
                const response = await fetch('clients.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
                    body: formData
                });
                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                return await response.json();
            } catch (error) {
                console.error('API Error:', error);
                return { success: false, message: 'Erreur de connexion au serveur' };
            }
        }

        async function loadSectionData() {
            if (APP.isLoading) return;
            APP.isLoading = true;
            const statutFilter = document.getElementById('statutFilter')?.value || '';
            const noteFilter = document.getElementById('noteFilter')?.value || '';
            
            let params = {
                action: 'getSectionData',
                section: APP.currentSection,
                search: APP.currentSearch,
                page: APP.currentPage,
                perPage: APP.perPage
            };
            
            if (APP.currentSection === 'clients') params.statut = statutFilter;
            if (APP.currentSection === 'avis') params.note = noteFilter;
            
            const result = await apiCall(params);
            APP.isLoading = false;

            if (result.success) {
                renderTable(result);
                renderPagination(result);
                document.getElementById('tableCount').textContent = `(${result.total})`;
            } else {
                showToast('error', result.message || 'Erreur lors du chargement');
                document.getElementById('tableContent').innerHTML = '<div class="empty-state"><i class="fas fa-exclamation-circle"></i><p>Erreur de chargement</p></div>';
            }
        }

        async function loadStats() {
            const result = await apiCall({ action: 'getStats' });
            if (result.success) {
                document.getElementById('statTotal').textContent = result.stats.total_clients;
                document.getElementById('statActifs').textContent = result.stats.clients_actifs;
                document.getElementById('statVip').textContent = result.stats.clients_vip;
                document.getElementById('statNote').textContent = result.stats.note_moyenne_globale + '/5';
                document.getElementById('statAvisAttente').textContent = result.stats.avis_en_attente;
                document.getElementById('statPanierMoyen').textContent = formatMoney(result.stats.commande_moyenne);
            }
        }

        // ===== NAVIGATION =====
        function switchSection(section) {
            if (APP.currentSection === section) return;
            APP.currentSection = section;
            APP.currentPage = 1;
            APP.currentSearch = '';
            document.getElementById('searchInput').value = '';
            document.getElementById('statutFilter').style.display = section === 'clients' ? 'block' : 'none';
            document.getElementById('noteFilter').style.display = section === 'avis' ? 'block' : 'none';
            document.querySelectorAll('.submenu-item').forEach(btn => btn.classList.toggle('active', btn.dataset.section === section));
            document.getElementById('breadcrumbActive').textContent = SECTION_CONFIG[section].breadcrumb;
            document.getElementById('tableTitle').innerHTML = `${SECTION_CONFIG[section].title} <span id="tableCount">(0)</span>`;
            document.getElementById('btnAdd').innerHTML = section === 'avis' ? '<i class="fas fa-star"></i> Nouvel avis' : '<i class="fas fa-plus"></i> Nouveau client';
            loadSectionData();
        }

        function performSearch() {
            clearTimeout(APP.searchTimeout);
            APP.searchTimeout = setTimeout(() => {
                APP.currentSearch = document.getElementById('searchInput').value.trim();
                APP.currentPage = 1;
                loadSectionData();
            }, 300);
        }

        function applyFilters() { APP.currentPage = 1; loadSectionData(); }
        function loadPage(page) { if (page === APP.currentPage) return; APP.currentPage = page; loadSectionData(); }

        // ===== RENDU TABLEAU =====
        function renderTable(data) {
            const container = document.getElementById('tableContent');
            if (!data.items || data.items.length === 0) {
                container.innerHTML = `<div class="empty-state"><i class="fas fa-inbox"></i><p>Aucun ${SECTION_CONFIG[APP.currentSection].name} trouvé</p></div>`;
                return;
            }
            let html = '<table class="data-table">';
            html += APP.currentSection === 'clients' ? renderClientsHeader() : renderAvisHeader();
            html += '<tbody>';
            data.items.forEach(item => { html += APP.currentSection === 'clients' ? renderClientRow(item) : renderAvisRow(item); });
            html += '</tbody></table>';
            container.innerHTML = html;
        }

        function renderClientsHeader() {
            return `<thead><tr><th>Client</th><th>Contact</th><th>Statut</th><th>Commandes</th><th>Total dépensé</th><th>Note</th><th>Dernière visite</th><th>Actions</th></tr></thead>`;
        }

        function renderAvisHeader() {
            return `<thead><tr><th>Client</th><th>Note</th><th>Commentaire</th><th>Commande</th><th>Statut</th><th>Date</th><th>Actions</th></tr></thead>`;
        }

        function renderClientRow(item) {
            return `
                <tr>
                    <td>
                        <div class="cell-name">
                            <div class="cell-avatar ${item.statut === 'vip' ? 'vip' : ''}">${getInitials(item.nom_complet)}</div>
                            <div class="cell-name-info">
                                <span class="cell-name-main">${escapeHtml(item.nom_complet)}</span>
                                <span class="cell-name-sub">${item.ville ? '<i class="fas fa-map-marker-alt"></i> ' + escapeHtml(item.ville) : ''}</span>
                            </div>
                        </div>
                    </td>
                    <td><div class="cell-name-info"><span class="cell-name-main">${escapeHtml(item.telephone)}</span><span class="cell-name-sub">${escapeHtml(item.email || '—')}</span></div></td>
                    <td><span class="status-badge status-${item.statut}">${item.statut === 'vip' ? 'VIP' : capitalize(item.statut)}</span></td>
                    <td><strong>${item.nb_commandes}</strong></td>
                    <td><strong>${formatMoney(item.total_depense)}</strong></td>
                    <td>${item.note_moyenne ? `<span class="note-stars">${renderStars(item.note_moyenne)}<span>${item.note_moyenne}</span></span>` : '<span style="color: var(--text-muted);">—</span>'}</td>
                    <td>${item.derniere_commande ? formatDate(item.derniere_commande) : '—'}</td>
                    <td>
                        <div class="cell-actions">
                            <button class="action-btn" onclick="openFormModal(${item.id})" title="Voir / Modifier"><i class="fas fa-pen"></i></button>
                            <button class="action-btn vip" onclick="toggleVip(${item.id})" title="${item.statut === 'vip' ? 'Retirer VIP' : 'Définir VIP'}"><i class="fas fa-crown"></i></button>
                            <button class="action-btn danger" onclick="openDeleteModal(${item.id}, '${escapeHtml(item.nom_complet)}', 'client')" title="Supprimer"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>`;
        }

        function renderAvisRow(item) {
            return `
                <tr>
                    <td><strong>${escapeHtml(item.nom_complet)}</strong></td>
                    <td><span class="note-stars">${renderStars(item.note)} ${item.note}/5</span></td>
                    <td><span class="avis-commentaire" title="${escapeHtml(item.commentaire || '')}">${escapeHtml(item.commentaire || 'Pas de commentaire')}</span></td>
                    <td>${escapeHtml(item.numero_commande || '—')}</td>
                    <td><span class="status-badge status-${item.statut}">${capitalize(item.statut.replace('_', ' '))}</span></td>
                    <td>${formatDate(item.date_avis)}</td>
                    <td>
                        <div class="cell-actions">
                            <button class="action-btn success" onclick="approveAvis(${item.id})" title="Approuver"><i class="fas fa-check"></i></button>
                            <button class="action-btn danger" onclick="rejectAvis(${item.id})" title="Rejeter"><i class="fas fa-times"></i></button>
                            <button class="action-btn danger" onclick="openDeleteModal(${item.id}, 'Avis de ${escapeHtml(item.nom_complet)}', 'avis')" title="Supprimer"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>`;
        }

        // ===== PAGINATION =====
        function renderPagination(data) {
            const container = document.getElementById('paginationContainer');
            if (data.totalPages <= 1) { container.innerHTML = ''; return; }
            let html = `<div class="pagination-info">Affichage de <strong>${(data.page - 1) * data.perPage + 1}</strong> à <strong>${Math.min(data.page * data.perPage, data.total)}</strong> sur <strong>${data.total}</strong></div><div class="pagination">`;
            html += `<button class="pagination-btn" onclick="loadPage(${data.page - 1})" ${data.page <= 1 ? 'disabled' : ''}><i class="fas fa-chevron-left"></i></button>`;
            for (let i = 1; i <= data.totalPages; i++) {
                if (i === 1 || i === data.totalPages || (i >= data.page - 1 && i <= data.page + 1)) {
                    html += `<button class="pagination-btn ${i === data.page ? 'active' : ''}" onclick="loadPage(${i})">${i}</button>`;
                } else if (i === data.page - 2 || i === data.page + 2) {
                    html += '<span class="pagination-ellipsis">...</span>';
                }
            }
            html += `<button class="pagination-btn" onclick="loadPage(${data.page + 1})" ${data.page >= data.totalPages ? 'disabled' : ''}><i class="fas fa-chevron-right"></i></button>`;
            html += '</div>';
            container.innerHTML = html;
        }

        // ===== MODALE CLIENT =====
        async function openFormModal(id = null) {
            const modal = document.getElementById('formModal');
            const title = document.getElementById('formModalTitle');
            const submitBtn = document.getElementById('submitBtn');
            const body = document.getElementById('formModalBody');
            
            if (id) {
                title.textContent = 'Modifier le client';
                submitBtn.innerHTML = '<i class="fas fa-save"></i> Mettre à jour';
                const result = await apiCall({ action: 'getItem', section: 'clients', id: id });
                if (result.success) { APP.editingItem = result.item; renderClientForm(result.item); modal.classList.add('active'); }
                else { showToast('error', result.message); }
            } else {
                title.textContent = 'Ajouter un client';
                submitBtn.innerHTML = '<i class="fas fa-save"></i> Enregistrer';
                APP.editingItem = null;
                renderClientForm(null);
                modal.classList.add('active');
            }
        }

        function closeFormModal() { document.getElementById('formModal').classList.remove('active'); APP.editingItem = null; }

        function renderClientForm(item) {
            document.getElementById('formModalBody').innerHTML = `
                <div class="form-section-title"><i class="fas fa-user"></i> Informations générales</div>
                <div class="form-group"><label>Nom complet <span class="required">*</span></label><input type="text" class="form-control" id="clientNom" value="${escapeHtml(item?.nom_complet || '')}" required></div>
                <div class="form-row">
                    <div class="form-group"><label>Téléphone <span class="required">*</span></label><input type="tel" class="form-control" id="clientTelephone" value="${escapeHtml(item?.telephone || '')}" required></div>
                    <div class="form-group"><label>Email</label><input type="email" class="form-control" id="clientEmail" value="${escapeHtml(item?.email || '')}"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Mot de passe ${!item ? '<span class="required">*</span>' : ''}</label><input type="password" class="form-control" id="clientPassword"><small style="color: var(--text-muted);">${item ? 'Laisser vide pour ne pas modifier' : ''}</small></div>
                    <div class="form-group"><label>Statut</label><select class="form-control" id="clientStatut"><option value="actif" ${item?.statut === 'actif' ? 'selected' : ''}>Actif</option><option value="inactif" ${item?.statut === 'inactif' ? 'selected' : ''}>Inactif</option><option value="vip" ${item?.statut === 'vip' ? 'selected' : ''}>VIP</option></select></div>
                </div>
                <div class="form-section"><div class="form-section-title"><i class="fas fa-id-card"></i> Profil (optionnel)</div>
                    <div class="form-row">
                        <div class="form-group"><label>Date de naissance</label><input type="date" class="form-control" id="clientNaissance" value="${item?.date_naissance || ''}"></div>
                        <div class="form-group"><label>Sexe</label><select class="form-control" id="clientSexe"><option value="">Non spécifié</option><option value="masculin" ${item?.sexe === 'masculin' ? 'selected' : ''}>Masculin</option><option value="feminin" ${item?.sexe === 'feminin' ? 'selected' : ''}>Féminin</option><option value="autre" ${item?.sexe === 'autre' ? 'selected' : ''}>Autre</option></select></div>
                    </div>
                    <div class="form-group"><label>Allergies</label><textarea class="form-control" id="clientAllergies" rows="2">${escapeHtml(item?.allergies || '')}</textarea></div>
                    <div class="form-group"><label>Préférences alimentaires</label><textarea class="form-control" id="clientPreferences" rows="2">${escapeHtml(item?.preferences_alimentaires || '')}</textarea></div>
                    <div class="form-row">
                        <div class="form-group"><label>Adresse</label><input type="text" class="form-control" id="clientAdresse" value="${escapeHtml(item?.adresse || '')}"></div>
                        <div class="form-group"><label>Ville</label><input type="text" class="form-control" id="clientVille" value="${escapeHtml(item?.ville || '')}"></div>
                    </div>
                </div>
                ${item ? `<div class="form-section"><div class="form-section-title"><i class="fas fa-history"></i> Historique</div>
                    ${item.commandes && item.commandes.length > 0 ? item.commandes.map(cmd => `<div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border);"><div><strong>${escapeHtml(cmd.numero_commande)}</strong><span class="status-badge status-${cmd.statut}" style="margin-left:8px;">${capitalize(cmd.statut)}</span></div><div><strong>${formatMoney(cmd.montant_total)}</strong><small style="color:var(--text-muted);margin-left:8px;">${formatDate(cmd.date_commande)}</small></div></div>`).join('') : '<p style="color: var(--text-muted);">Aucune commande</p>'}
                    ${item.avis && item.avis.length > 0 ? '<div style="margin-top:12px;">' + item.avis.map(avis => `<div style="padding:8px 0;border-bottom:1px solid var(--border);"><span class="note-stars">${renderStars(avis.note)} ${avis.note}/5</span><p>${escapeHtml(avis.commentaire || 'Pas de commentaire')}</p></div>`).join('') + '</div>' : '<p style="color: var(--text-muted);margin-top:8px;">Aucun avis</p>'}
                </div>` : ''}`;
        }

        async function submitForm() {
            const data = {
                nom_complet: document.getElementById('clientNom')?.value,
                telephone: document.getElementById('clientTelephone')?.value,
                email: document.getElementById('clientEmail')?.value,
                mot_de_passe: document.getElementById('clientPassword')?.value,
                statut: document.getElementById('clientStatut')?.value,
                date_naissance: document.getElementById('clientNaissance')?.value,
                sexe: document.getElementById('clientSexe')?.value,
                allergies: document.getElementById('clientAllergies')?.value,
                preferences_alimentaires: document.getElementById('clientPreferences')?.value,
                adresse: document.getElementById('clientAdresse')?.value,
                ville: document.getElementById('clientVille')?.value
            };
            
            if (!data.nom_complet || !data.telephone) { showToast('error', 'Le nom et le téléphone sont requis'); return; }
            
            const action = APP.editingItem ? 'update' : 'create';
            const id = APP.editingItem?.id || null;
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enregistrement...';
            
            const result = await apiCall({ action, section: 'clients', id, data: JSON.stringify(data) });
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-save"></i> ' + (APP.editingItem ? 'Mettre à jour' : 'Enregistrer');
            
            if (result.success) { closeFormModal(); loadSectionData(); loadStats(); showToast('success', result.message); }
            else { showToast('error', result.message); }
        }

        async function toggleVip(id) {
            const row = event.target.closest('tr');
            const currentStatut = row?.querySelector('.status-badge')?.textContent.trim().toLowerCase() || '';
            const newStatut = currentStatut === 'vip' ? 'actif' : 'vip';
            const result = await apiCall({ action: 'changeStatut', id, statut: newStatut });
            if (result.success) { loadSectionData(); loadStats(); showToast('success', result.message); }
            else { showToast('error', result.message); }
        }

        // ===== MODALE SUPPRESSION =====
        function openDeleteModal(id, name, type) {
            APP.itemToDelete = id;
            APP.itemToDeleteType = type;
            document.getElementById('deleteItemName').textContent = `${capitalize(type)} : ${name}`;
            document.getElementById('deleteModal').classList.add('active');
        }

        function closeDeleteModal() { document.getElementById('deleteModal').classList.remove('active'); APP.itemToDelete = null; }

        async function confirmDelete() {
            if (!APP.itemToDelete) return;
            const confirmBtn = document.getElementById('confirmDeleteBtn');
            confirmBtn.disabled = true;
            confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Suppression...';
            
            const action = APP.itemToDeleteType === 'avis' ? 'deleteAvis' : 'delete';
            const params = { action, section: 'clients', id: APP.itemToDelete };
            if (APP.itemToDeleteType === 'avis') {
                params.avis_id = APP.itemToDelete;
                delete params.section;
            }
            
            const result = await apiCall(params);
            confirmBtn.disabled = false;
            confirmBtn.innerHTML = '<i class="fas fa-trash"></i> Supprimer définitivement';
            
            if (result.success) { closeDeleteModal(); loadSectionData(); loadStats(); showToast('success', result.message); }
            else { showToast('error', result.message); }
        }

        // ===== GESTION AVIS =====
        async function approveAvis(id) {
            const result = await apiCall({ action: 'updateAvisStatus', avis_id: id, statut_avis: 'approuve' });
            if (result.success) { loadSectionData(); loadStats(); showToast('success', result.message); }
            else { showToast('error', result.message); }
        }

        async function rejectAvis(id) {
            const result = await apiCall({ action: 'updateAvisStatus', avis_id: id, statut_avis: 'rejete' });
            if (result.success) { loadSectionData(); loadStats(); showToast('success', result.message); }
            else { showToast('error', result.message); }
        }

        // ===== TOASTS =====
        function showToast(type, message) {
            const container = document.getElementById('toastContainer');
            const icons = { success: 'fa-check-circle', error: 'fa-times-circle', warning: 'fa-exclamation-triangle', info: 'fa-info-circle' };
            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;
            toast.innerHTML = `<i class="fas ${icons[type] || icons.info}"></i> ${escapeHtml(message)}`;
            container.appendChild(toast);
            setTimeout(() => toast.remove(), 3000);
        }

        // ===== THÈME =====
        function initTheme() {
            const themeToggle = document.getElementById('themeToggle');
            const savedTheme = localStorage.getItem('vivaciteTheme');
            function applyTheme(theme) {
                document.body.classList.toggle('dark', theme === 'dark');
                themeToggle.querySelector('i').className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
                localStorage.setItem('vivaciteTheme', theme);
            }
            applyTheme(savedTheme === 'dark' ? 'dark' : 'light');
            themeToggle.addEventListener('click', () => applyTheme(document.body.classList.contains('dark') ? 'light' : 'dark'));
        }

        // ===== MENU MOBILE =====
        function initMobileMenu() {
            const sidebar = document.querySelector('.sidebar');
            document.getElementById('menuToggle')?.addEventListener('click', () => sidebar.classList.toggle('open'));
            document.getElementById('sidebarClose')?.addEventListener('click', () => sidebar.classList.remove('open'));
            window.addEventListener('resize', () => { if (window.innerWidth > 1024) sidebar.classList.remove('open'); });
        }

        // ===== INIT =====
        document.addEventListener('DOMContentLoaded', async () => {
            initTheme();
            initMobileMenu();
            await loadStats();
            await loadSectionData();
            
            document.getElementById('formModal').addEventListener('click', (e) => { if (e.target === e.currentTarget) closeFormModal(); });
            document.getElementById('deleteModal').addEventListener('click', (e) => { if (e.target === e.currentTarget) closeDeleteModal(); });
            
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') { closeFormModal(); closeDeleteModal(); }
                if (e.ctrlKey && e.key === 'n') { e.preventDefault(); openFormModal(); }
            });
        });
    </script>
</body>
</html>