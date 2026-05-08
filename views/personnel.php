<?php
/**
 * ============================================
 * GESTION DU PERSONNEL - VIVACITÉ GRILL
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

// ============================================
// API ENDPOINT POUR LES REQUÊTES AJAX
// ============================================
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    header('Content-Type: application/json');
    session_write_close(); // Permet les requêtes concurrentes
    
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    $section = $_POST['section'] ?? $_GET['section'] ?? 'employes';
    $id = $_POST['id'] ?? $_GET['id'] ?? null;
    $search = $_POST['search'] ?? $_GET['search'] ?? '';
    $page = max(1, (int)($_POST['page'] ?? $_GET['page'] ?? 1));
    $perPage = (int)($_POST['perPage'] ?? $_GET['perPage'] ?? 10);
    
    try {
        switch ($action) {
            case 'getSectionData':
                $result = getSectionData($section, $search, $page, $perPage);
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
                
            case 'getFormOptions':
                $result = getFormOptions($section);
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

function getSectionData($section, $search, $page, $perPage) {
    global $pdo;
    
    $where = "WHERE 1=1";
    $params = [];
    
    // Ajouter le filtre delete où applicable
    switch ($section) {
        case 'employes':
            $where .= " AND e.`delete` = 0";
            break;
        case 'contrats':
            $where .= " AND c.`delete` = 0";
            break;
        case 'postes':
            $where .= " AND p.`delete` = 0";
            break;
    }
    
    if ($search) {
        switch ($section) {
            case 'employes':
                $where .= " AND (e.nom LIKE :search OR e.prenom LIKE :search OR e.email LIKE :search OR e.telephone LIKE :search)";
                $params[':search'] = "%$search%";
                break;
            case 'contrats':
                $where .= " AND (emp.nom LIKE :search OR emp.prenom LIKE :search OR c.type_contrat LIKE :search)";
                $params[':search'] = "%$search%";
                break;
            case 'postes':
                $where .= " AND (p.nom_poste LIKE :search OR p.description LIKE :search)";
                $params[':search'] = "%$search%";
                break;
            case 'paies':
                $where .= " AND (emp.nom LIKE :search OR emp.prenom LIKE :search)";
                $params[':search'] = "%$search%";
                break;
        }
    }
    
    $offset = ($page - 1) * $perPage;
    
    switch ($section) {
        case 'employes':
            $countQuery = "SELECT COUNT(*) FROM employes e $where";
            $dataQuery = "SELECT e.* FROM employes e $where ORDER BY e.created_at DESC LIMIT $offset, $perPage";
            break;
            
        case 'contrats':
            $countQuery = "SELECT COUNT(*) FROM contrats c 
                          JOIN employes emp ON c.employe_id = emp.id 
                          $where";
            $dataQuery = "SELECT c.*, emp.nom, emp.prenom, emp.email, emp.telephone,
                         p.nom_poste as poste_nom
                         FROM contrats c 
                         JOIN employes emp ON c.employe_id = emp.id 
                         LEFT JOIN postes p ON c.poste_id = p.id
                         $where 
                         ORDER BY c.created_at DESC 
                         LIMIT $offset, $perPage";
            break;
            
        case 'postes':
            $countQuery = "SELECT COUNT(*) FROM postes p $where";
            $dataQuery = "SELECT p.* FROM postes p $where ORDER BY p.created_at DESC LIMIT $offset, $perPage";
            break;
            
        case 'paies':
            $countQuery = "SELECT COUNT(*) FROM paies pa 
                          JOIN employes emp ON pa.employe_id = emp.id 
                          $where";
            $dataQuery = "SELECT pa.*, emp.nom, emp.prenom, emp.email 
                         FROM paies pa 
                         JOIN employes emp ON pa.employe_id = emp.id 
                         $where 
                         ORDER BY pa.annee DESC, pa.mois DESC 
                         LIMIT $offset, $perPage";
            break;
            
        default:
            return ['success' => false, 'message' => 'Section invalide'];
    }
    
    $countStmt = $pdo->prepare($countQuery);
    foreach ($params as $key => $value) {
        $countStmt->bindValue($key, $value);
    }
    $countStmt->execute();
    $total = $countStmt->fetchColumn();
    
    $dataStmt = $pdo->prepare($dataQuery);
    foreach ($params as $key => $value) {
        $dataStmt->bindValue($key, $value);
    }
    $dataStmt->execute();
    $items = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
    
    return [
        'success' => true,
        'items' => $items,
        'total' => (int)$total,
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
    
    switch ($section) {
        case 'employes':
            $query = "SELECT * FROM employes WHERE id = :id AND `delete` = 0";
            break;
        case 'contrats':
            $query = "SELECT c.*, emp.nom, emp.prenom 
                     FROM contrats c 
                     JOIN employes emp ON c.employe_id = emp.id 
                     WHERE c.id = :id AND c.`delete` = 0";
            break;
        case 'postes':
            $query = "SELECT * FROM postes WHERE id = :id AND `delete` = 0";
            break;
        case 'paies':
            $query = "SELECT pa.*, emp.nom, emp.prenom 
                     FROM paies pa 
                     JOIN employes emp ON pa.employe_id = emp.id 
                     WHERE pa.id = :id";
            break;
        default:
            return ['success' => false, 'message' => 'Section invalide'];
    }
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([':id' => $id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($item) {
        return ['success' => true, 'item' => $item];
    }
    return ['success' => false, 'message' => 'Élément non trouvé'];
}

function saveItem($section, $action, $id, $data) {
    global $pdo;
    
    // Validation de base
    if (empty($data)) {
        return ['success' => false, 'message' => 'Données requises'];
    }
    
    $pdo->beginTransaction();
    
    try {
        switch ($section) {
            case 'employes':
                // Validation des champs requis
                $required = ['nom', 'prenom', 'email', 'telephone', 'date_embauche', 'statut'];
                foreach ($required as $field) {
                    if (empty($data[$field])) {
                        throw new Exception("Le champ $field est requis");
                    }
                }
                
                if ($action === 'create') {
                    $query = "INSERT INTO employes (nom, prenom, email, telephone, date_embauche, statut) 
                             VALUES (:nom, :prenom, :email, :telephone, :date_embauche, :statut)";
                } else {
                    $query = "UPDATE employes SET 
                             nom = :nom, prenom = :prenom, email = :email, 
                             telephone = :telephone, date_embauche = :date_embauche, statut = :statut 
                             WHERE id = :id";
                }
                $params = [
                    ':nom' => $data['nom'],
                    ':prenom' => $data['prenom'],
                    ':email' => $data['email'],
                    ':telephone' => $data['telephone'],
                    ':date_embauche' => $data['date_embauche'],
                    ':statut' => $data['statut']
                ];
                break;
                
            case 'contrats':
                $required = ['employe_id', 'type_contrat', 'salaire_mensuel', 'date_debut', 'statut'];
                foreach ($required as $field) {
                    if (empty($data[$field])) {
                        throw new Exception("Le champ $field est requis");
                    }
                }
                
                if ($action === 'create') {
                    $query = "INSERT INTO contrats (employe_id, type_contrat, salaire_mensuel, date_debut, date_fin, poste_id, statut) 
                             VALUES (:employe_id, :type_contrat, :salaire_mensuel, :date_debut, :date_fin, :poste_id, :statut)";
                } else {
                    $query = "UPDATE contrats SET 
                             employe_id = :employe_id, type_contrat = :type_contrat, 
                             salaire_mensuel = :salaire_mensuel, date_debut = :date_debut, 
                             date_fin = :date_fin, poste_id = :poste_id, statut = :statut 
                             WHERE id = :id";
                }
                $params = [
                    ':employe_id' => $data['employe_id'],
                    ':type_contrat' => $data['type_contrat'],
                    ':salaire_mensuel' => $data['salaire_mensuel'],
                    ':date_debut' => $data['date_debut'],
                    ':date_fin' => $data['date_fin'] ?? null,
                    ':poste_id' => $data['poste_id'] ?? null,
                    ':statut' => $data['statut']
                ];
                break;
                
            case 'postes':
                if (empty($data['nom_poste'])) {
                    throw new Exception("Le nom du poste est requis");
                }
                
                if ($action === 'create') {
                    $query = "INSERT INTO postes (nom_poste, description) VALUES (:nom_poste, :description)";
                } else {
                    $query = "UPDATE postes SET nom_poste = :nom_poste, description = :description WHERE id = :id";
                }
                $params = [
                    ':nom_poste' => $data['nom_poste'],
                    ':description' => $data['description'] ?? ''
                ];
                break;
                
            case 'paies':
                $required = ['employe_id', 'mois', 'annee', 'salaire_base', 'statut'];
                foreach ($required as $field) {
                    if (empty($data[$field])) {
                        throw new Exception("Le champ $field est requis");
                    }
                }
                
                if ($action === 'create') {
                    $query = "INSERT INTO paies (employe_id, contrat_id, mois, annee, salaire_base, date_paiement, statut) 
                             VALUES (:employe_id, :contrat_id, :mois, :annee, :salaire_base, :date_paiement, :statut)";
                } else {
                    $query = "UPDATE paies SET 
                             employe_id = :employe_id, contrat_id = :contrat_id, 
                             mois = :mois, annee = :annee, salaire_base = :salaire_base, 
                             date_paiement = :date_paiement, statut = :statut 
                             WHERE id = :id";
                }
                $params = [
                    ':employe_id' => $data['employe_id'],
                    ':contrat_id' => $data['contrat_id'] ?? null,
                    ':mois' => $data['mois'],
                    ':annee' => $data['annee'],
                    ':salaire_base' => $data['salaire_base'],
                    ':date_paiement' => $data['date_paiement'] ?? null,
                    ':statut' => $data['statut']
                ];
                break;
                
            default:
                throw new Exception('Section non supportée');
        }
        
        if ($action === 'update') {
            $params[':id'] = $id;
        }
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        
        $pdo->commit();
        
        $message = $action === 'create' ? 'Créé avec succès' : 'Mis à jour avec succès';
        return ['success' => true, 'message' => $message];
        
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
        switch ($section) {
            case 'employes':
                $query = "UPDATE employes SET `delete` = 1 WHERE id = :id";
                break;
            case 'contrats':
                $query = "UPDATE contrats SET `delete` = 1 WHERE id = :id";
                break;
            case 'postes':
                $query = "UPDATE postes SET `delete` = 1 WHERE id = :id";
                break;
            case 'paies':
                $query = "DELETE FROM paies WHERE id = :id";
                break;
            default:
                throw new Exception('Section non supportée');
        }
        
        $stmt = $pdo->prepare($query);
        $stmt->execute([':id' => $id]);
        
        return ['success' => true, 'message' => 'Supprimé avec succès'];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function getFormOptions($section) {
    global $pdo;
    
    $options = [];
    
    switch ($section) {
        case 'contrats':
            // Employés pour le select
            $stmt = $pdo->query("SELECT id, nom, prenom FROM employes WHERE `delete` = 0 ORDER BY nom, prenom");
            $options['employes'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Postes pour le select
            $stmt = $pdo->query("SELECT id, nom_poste FROM postes WHERE `delete` = 0 ORDER BY nom_poste");
            $options['postes'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            break;
            
        case 'paies':
            // Employés pour le select
            $stmt = $pdo->query("SELECT id, nom, prenom FROM employes WHERE `delete` = 0 ORDER BY nom, prenom");
            $options['employes'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            break;
    }
    
    return ['success' => true, 'options' => $options];
}

// Récupération des toasts pour l'affichage initial
$toasts = getToasts();
$hasToasts = !empty($toasts);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vivacité Grill - Personnel</title>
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

        .sidebar.open { transform: translateX(0); }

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

        .nav-section { margin-bottom: 8px; }

        .nav-section-title {
            padding: 8px 16px;
            color: rgba(255,255,255,0.4);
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
            font-size: 0.95rem;
            text-align: center;
        }

        .sidebar-footer {
            padding: 16px;
            border-top: 1px solid rgba(255,255,255,0.05);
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

        .user-card:hover { background: var(--sidebar-hover); }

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

        .user-info { flex: 1; }

        .user-name {
            color: white;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .user-role {
            color: rgba(255,255,255,0.5);
            font-size: 0.75rem;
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
        }

        .header-btn, .theme-toggle {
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

        .header-btn:hover, .theme-toggle:hover {
            background: var(--main-bg);
            color: var(--gold);
            border-color: var(--gold);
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
            transition: all 0.2s;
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

        /* ===== BREADCRUMB ===== */
        .breadcrumb-container {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 16px 20px;
            margin-bottom: 20px;
            border: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }

        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .breadcrumb-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--text-muted);
            font-size: 0.85rem;
            text-decoration: none;
            transition: color 0.2s;
        }

        .breadcrumb-item:hover { color: var(--gold); }

        .breadcrumb-item.active {
            color: var(--text-primary);
            font-weight: 600;
        }

        .breadcrumb-item i {
            font-size: 0.7rem;
            color: var(--text-muted);
        }

        .breadcrumb-actions {
            display: flex;
            gap: 8px;
        }

        .btn {
            padding: 10px 20px;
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
            background: var(--main-bg);
            border-color: var(--gold);
            color: var(--gold);
        }

        .btn-danger {
            background: var(--danger);
            color: white;
            border-color: var(--danger);
        }

        .btn-danger:hover {
            opacity: 0.9;
        }

        /* ===== SUB MENU ===== */
        .submenu-container {
            display: flex;
            gap: 4px;
            margin-bottom: 20px;
            flex-wrap: wrap;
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
            text-decoration: none;
        }

        .submenu-item:hover {
            background: rgba(212, 175, 55, 0.1);
            color: var(--gold-dark);
        }

        .submenu-item.active {
            background: var(--gold);
            color: var(--sidebar-bg);
            font-weight: 600;
        }

        /* ===== TABLE CARD ===== */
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
            gap: 12px;
            flex-wrap: wrap;
        }

        .table-title {
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-primary);
        }

        .table-title span {
            color: var(--text-muted);
            font-weight: 400;
            font-size: 0.9rem;
        }

        .toolbar-right {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .search-box { position: relative; }

        .search-box input {
            padding: 8px 12px 8px 36px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 0.9rem;
            width: 240px;
            transition: all 0.2s;
            font-family: inherit;
            background: var(--card-bg);
            color: var(--text-primary);
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
        }

        .search-box i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 0.85rem;
        }

        .table-wrapper { overflow-x: auto; }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 700px;
        }

        .data-table thead th {
            padding: 14px 20px;
            text-align: left;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid var(--border);
            background: var(--main-bg);
            white-space: nowrap;
        }

        .data-table tbody td {
            padding: 14px 20px;
            font-size: 0.9rem;
            border-bottom: 1px solid var(--border);
            color: var(--text-primary);
        }

        .data-table tbody tr:hover {
            background: rgba(212, 175, 55, 0.02);
        }

        .data-table tbody tr:last-child td { border-bottom: none; }

        .cell-name {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .cell-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--gold), var(--gold-light));
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--sidebar-bg);
            font-weight: 700;
            font-size: 0.85rem;
            flex-shrink: 0;
        }

        .cell-name-info {
            display: flex;
            flex-direction: column;
        }

        .cell-name-main {
            font-weight: 600;
            color: var(--text-primary);
        }

        .cell-name-sub {
            font-size: 0.8rem;
            color: var(--text-muted);
        }

        .status-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
            white-space: nowrap;
        }

        .status-actif { background: rgba(34, 197, 94, 0.1); color: var(--success); }
        .status-conges { background: rgba(245, 158, 11, 0.1); color: var(--warning); }
        .status-inactif { background: rgba(239, 68, 68, 0.1); color: var(--danger); }
        .status-termine { background: rgba(153, 153, 153, 0.1); color: var(--text-muted); }
        .status-rompu { background: rgba(239, 68, 68, 0.1); color: var(--danger); }
        .status-en_attente { background: rgba(245, 158, 11, 0.1); color: var(--warning); }
        .status-paye { background: rgba(34, 197, 94, 0.1); color: var(--success); }
        .status-annule { background: rgba(239, 68, 68, 0.1); color: var(--danger); }

        .contract-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
            white-space: nowrap;
        }

        .contract-cdi { background: rgba(59, 130, 246, 0.1); color: var(--info); }
        .contract-cdd { background: rgba(212, 175, 55, 0.1); color: var(--gold-dark); }
        .contract-interim { background: rgba(245, 158, 11, 0.1); color: var(--warning); }
        .contract-stage { background: rgba(168, 85, 247, 0.1); color: #a855f7; }
        .contract-temps_partiel { background: rgba(34, 197, 94, 0.1); color: var(--success); }

        .cell-actions {
            display: flex;
            gap: 6px;
        }

        .action-btn {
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
            font-size: 0.85rem;
            text-decoration: none;
        }

        .action-btn:hover {
            border-color: var(--gold);
            color: var(--gold);
            background: rgba(212, 175, 55, 0.05);
        }

        .action-btn.danger:hover {
            border-color: var(--danger);
            color: var(--danger);
            background: rgba(239, 68, 68, 0.05);
        }

        /* ===== PAGINATION ===== */
        .pagination-container {
            padding: 16px 20px;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        .pagination-info {
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        .pagination-info strong { color: var(--text-primary); }

        .pagination {
            display: flex;
            gap: 4px;
            align-items: center;
        }

        .pagination-btn {
            min-width: 32px;
            height: 32px;
            padding: 0 8px;
            border-radius: 6px;
            border: 1px solid var(--border);
            background: var(--card-bg);
            font-size: 0.85rem;
            color: var(--text-secondary);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
            text-decoration: none;
            font-family: inherit;
        }

        .pagination-btn:hover:not(.active):not(:disabled) {
            border-color: var(--gold);
            color: var(--gold);
        }

        .pagination-btn.active {
            background: var(--gold);
            color: var(--sidebar-bg);
            border-color: var(--gold);
            font-weight: 600;
            pointer-events: none;
        }

        .pagination-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .pagination-ellipsis {
            padding: 0 4px;
            color: var(--text-muted);
            font-size: 0.85rem;
        }

        /* Empty state */
        .empty-state {
            padding: 40px;
            text-align: center;
            color: var(--text-muted);
        }

        .empty-state i {
            font-size: 2rem;
            margin-bottom: 12px;
            color: var(--border);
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
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            animation: slideIn 0.3s ease;
        }

        .modal-header {
            padding: 20px 24px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            background: var(--card-bg);
            z-index: 10;
            border-radius: 12px 12px 0 0;
        }

        .modal-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-primary);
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
            padding: 24px;
        }

        .modal-footer {
            padding: 16px 24px;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            position: sticky;
            bottom: 0;
            background: var(--card-bg);
            border-radius: 0 0 12px 12px;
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

        .form-group label .required {
            color: var(--danger);
            margin-left: 2px;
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

        .form-control.error {
            border-color: var(--danger);
        }

        select.form-control {
            cursor: pointer;
        }

        textarea.form-control {
            resize: vertical;
            min-height: 80px;
        }

        .form-error {
            color: var(--danger);
            font-size: 0.8rem;
            margin-top: 4px;
        }

        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            border: 1px solid rgba(239, 68, 68, 0.2);
        }

        .alert-success {
            background: rgba(34, 197, 94, 0.1);
            color: var(--success);
            border: 1px solid rgba(34, 197, 94, 0.2);
        }

        .loading {
            opacity: 0.6;
            pointer-events: none;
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
            .sidebar { transform: translateX(-100%); box-shadow: 2px 0 18px rgba(0,0,0,0.18); }
            .sidebar.open { transform: translateX(0); }
            .main { margin-left: 0; }
            .menu-toggle { display: inline-flex; }
            .sidebar-close { display: flex; }
            .main-body { padding: 20px 16px 24px; }
            .breadcrumb-container { flex-direction: column; align-items: flex-start; }
            .toolbar-right { width: 100%; }
            .search-box { width: 100%; }
            .search-box input { width: 100%; }
            .submenu-container { overflow-x: auto; flex-wrap: nowrap; }
            .modal { width: 95%; max-height: 95vh; }
        }

        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(0,0,0,0.2); border-radius: 3px; }
        .sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); }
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
            <div class="header-title">Gestion du Personnel</div>
            <div class="header-actions">
                <button class="menu-toggle" id="menuToggle" title="Menu"><i class="fas fa-bars"></i></button>
                <button class="theme-toggle" id="themeToggle" title="Thème"><i class="fas fa-moon"></i></button>
                <a href="../models/logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>
        </header>

        <div class="main-body">
            <!-- BREADCRUMB -->
            <div class="breadcrumb-container">
                <nav class="breadcrumb">
                    <a class="breadcrumb-item" href="dashboard.php">Vivacité Grill</a>
                    <i class="fas fa-chevron-right"></i>
                    <span class="breadcrumb-item">Ressources Humaines</span>
                    <i class="fas fa-chevron-right"></i>
                    <span class="breadcrumb-item active" id="breadcrumbActive">Liste des employés</span>
                </nav>
                <div class="breadcrumb-actions">
                    <button class="btn btn-secondary" onclick="window.print()">
                        <i class="fas fa-download"></i> Exporter
                    </button>
                    <button class="btn btn-primary" id="btnAdd" onclick="openFormModal()">
                        <i class="fas fa-plus"></i> Nouveau
                    </button>
                </div>
            </div>

            <!-- SUB MENU -->
            <div class="submenu-container">
                <button class="submenu-item active" data-section="employes" onclick="switchSection('employes')">
                    Employés
                </button>
                <button class="submenu-item" data-section="contrats" onclick="switchSection('contrats')">
                    Contrats
                </button>
                <button class="submenu-item" data-section="postes" onclick="switchSection('postes')">
                    Postes
                </button>
                <button class="submenu-item" data-section="paies" onclick="switchSection('paies')">
                    Paies
                </button>
            </div>

            <!-- TABLE CARD -->
            <div class="table-card">
                <div class="table-toolbar">
                    <div class="table-title" id="tableTitle">
                        Employés <span id="tableCount">(0)</span>
                    </div>
                    <div class="toolbar-right">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="searchInput" placeholder="Rechercher..." oninput="performSearch()">
                        </div>
                    </div>
                </div>

                <div class="table-wrapper" id="tableContent">
                    <!-- Contenu dynamique chargé par JavaScript -->
                    <div class="empty-state">
                        <i class="fas fa-spinner fa-spin"></i>
                        <p>Chargement...</p>
                    </div>
                </div>

                <!-- PAGINATION -->
                <div class="pagination-container" id="paginationContainer">
                    <!-- Pagination dynamique -->
                </div>
            </div>
        </div>
    </main>

    <!-- MODAL FORMULAIRE -->
    <div class="modal-overlay" id="formModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title" id="formModalTitle">Ajouter un employé</h3>
                <button class="modal-close" onclick="closeFormModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body" id="formModalBody">
                <!-- Formulaire dynamique -->
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeFormModal()">Annuler</button>
                <button class="btn btn-primary" id="submitBtn" onclick="submitForm()">
                    <i class="fas fa-save"></i> Enregistrer
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL CONFIRMATION SUPPRESSION -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal" style="max-width: 440px;">
            <div class="modal-header">
                <h3 class="modal-title">Confirmer la suppression</h3>
                <button class="modal-close" onclick="closeDeleteModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    Cette action est irréversible.
                </div>
                <p>Êtes-vous sûr de vouloir supprimer cet élément ?</p>
                <p style="margin-top: 8px; font-weight: 600;" id="deleteItemName"></p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeDeleteModal()">Annuler</button>
                <button class="btn btn-danger" id="confirmDeleteBtn" onclick="confirmDelete()">
                    <i class="fas fa-trash"></i> Supprimer définitivement
                </button>
            </div>
        </div>
    </div>

    <script>
        // ============================================
        // ÉTAT GLOBAL
        // ============================================
        const APP = {
            currentSection: 'employes',
            currentPage: 1,
            currentSearch: '',
            perPage: 10,
            itemToDelete: null,
            editingItem: null,
            formOptions: {},
            isLoading: false
        };

        // Configuration des sections
        const SECTION_CONFIG = {
            employes: {
                title: 'Employés',
                name: 'employé',
                icon: 'fa-user-tie',
                breadcrumb: 'Liste des employés'
            },
            contrats: {
                title: 'Contrats',
                name: 'contrat',
                icon: 'fa-file-contract',
                breadcrumb: 'Gestion des contrats'
            },
            postes: {
                title: 'Postes',
                name: 'poste',
                icon: 'fa-briefcase',
                breadcrumb: 'Postes & Rôles'
            },
            paies: {
                title: 'Paies',
                name: 'paie',
                icon: 'fa-money-bill',
                breadcrumb: 'Bulletins de paie'
            }
        };

        // ============================================
        // FONCTIONS UTILITAIRES
        // ============================================
        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function getInitials(prenom, nom) {
            return ((prenom?.[0] || '') + (nom?.[0] || '')).toUpperCase() || '?';
        }

        function formatDate(date) {
            if (!date) return '—';
            try {
                return new Date(date).toLocaleDateString('fr-FR', {
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric'
                });
            } catch {
                return date;
            }
        }

        function formatMoney(amount) {
            return new Intl.NumberFormat('fr-FR', {
                style: 'currency',
                currency: 'XOF',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            }).format(amount);
        }

        function capitalize(str) {
            if (!str) return '';
            return str.charAt(0).toUpperCase() + str.slice(1);
        }

        function getMonthName(month) {
            const months = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 
                           'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
            return months[parseInt(month) - 1] || month;
        }

        // ============================================
        // API CLIENT
        // ============================================
        async function apiCall(params) {
            try {
                const formData = new URLSearchParams();
                Object.entries(params).forEach(([key, value]) => {
                    formData.append(key, value);
                });

                const response = await fetch('personnel.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }

                const data = await response.json();
                return data;
            } catch (error) {
                console.error('API Error:', error);
                return { success: false, message: 'Erreur de connexion au serveur' };
            }
        }

        async function loadSectionData() {
            if (APP.isLoading) return;
            APP.isLoading = true;

            const result = await apiCall({
                action: 'getSectionData',
                section: APP.currentSection,
                search: APP.currentSearch,
                page: APP.currentPage,
                perPage: APP.perPage
            });

            APP.isLoading = false;

            if (result.success) {
                renderTable(result);
                renderPagination(result);
                document.getElementById('tableCount').textContent = `(${result.total})`;
            } else {
                showToast('error', result.message || 'Erreur lors du chargement');
            }
        }

        async function loadFormOptions() {
            if (['contrats', 'paies'].includes(APP.currentSection)) {
                const result = await apiCall({
                    action: 'getFormOptions',
                    section: APP.currentSection
                });
                if (result.success) {
                    APP.formOptions = result.options;
                }
            }
        }

        // ============================================
        // NAVIGATION
        // ============================================
        function switchSection(section) {
            if (APP.currentSection === section) return;

            APP.currentSection = section;
            APP.currentPage = 1;
            APP.currentSearch = '';
            document.getElementById('searchInput').value = '';

            // Mise à jour des boutons du submenu
            document.querySelectorAll('.submenu-item').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.section === section);
            });

            // Mise à jour du fil d'Ariane
            const config = SECTION_CONFIG[section];
            document.getElementById('breadcrumbActive').textContent = config.breadcrumb;

            // Mise à jour du titre
            document.getElementById('tableTitle').innerHTML = 
                `${config.title} <span id="tableCount">(0)</span>`;

            // Mise à jour du bouton Ajouter
            document.getElementById('btnAdd').innerHTML = 
                `<i class="fas fa-plus"></i> Nouveau ${config.name}`;

            // Charger les options et les données
            loadFormOptions();
            loadSectionData();
        }

        function performSearch() {
            const searchValue = document.getElementById('searchInput').value.trim();
            
            // Debounce
            clearTimeout(APP.searchTimeout);
            APP.searchTimeout = setTimeout(() => {
                APP.currentSearch = searchValue;
                APP.currentPage = 1;
                loadSectionData();
            }, 300);
        }

        function loadPage(page) {
            if (page === APP.currentPage) return;
            APP.currentPage = page;
            loadSectionData();
            
            // Scroll en haut du tableau
            document.querySelector('.main-body').scrollTo({ top: 0, behavior: 'smooth' });
        }

        // ============================================
        // RENDU DU TABLEAU
        // ============================================
        function renderTable(data) {
            const container = document.getElementById('tableContent');
            
            if (!data.items || data.items.length === 0) {
                container.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>Aucun ${SECTION_CONFIG[APP.currentSection].name} trouvé</p>
                    </div>`;
                return;
            }
            
            let html = '<table class="data-table">';
            html += renderTableHeader();
            html += '<tbody>';
            data.items.forEach(item => {
                html += renderTableRow(item);
            });
            html += '</tbody></table>';
            container.innerHTML = html;
        }

        function renderTableHeader() {
            const headers = {
                employes: ['Employé', 'Contact', 'Date d\'embauche', 'Statut', 'Actions'],
                contrats: ['Employé', 'Type contrat', 'Salaire', 'Période', 'Statut', 'Actions'],
                postes: ['Poste', 'Description', 'Date création', 'Actions'],
                paies: ['Employé', 'Période', 'Salaire base', 'Date paiement', 'Statut', 'Actions']
            };

            const currentHeaders = headers[APP.currentSection] || [];
            return `<thead><tr>${currentHeaders.map(h => `<th>${h}</th>`).join('')}</tr></thead>`;
        }

        function renderTableRow(item) {
            switch (APP.currentSection) {
                case 'employes':
                    return `
                        <tr>
                            <td>
                                <div class="cell-name">
                                    <div class="cell-avatar">${getInitials(item.prenom, item.nom)}</div>
                                    <div class="cell-name-info">
                                        <span class="cell-name-main">${escapeHtml(item.prenom + ' ' + item.nom)}</span>
                                        <span class="cell-name-sub">Depuis ${formatDate(item.date_embauche)}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="cell-name-info">
                                    <span class="cell-name-main">${escapeHtml(item.email)}</span>
                                    <span class="cell-name-sub">${escapeHtml(item.telephone)}</span>
                                </div>
                            </td>
                            <td>${formatDate(item.date_embauche)}</td>
                            <td><span class="status-badge status-${item.statut}">${capitalize(item.statut)}</span></td>
                            <td>
                                <div class="cell-actions">
                                    <button class="action-btn" onclick="openFormModal(${item.id})" title="Modifier">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <button class="action-btn danger" onclick="openDeleteModal(${item.id}, '${escapeHtml(item.prenom + ' ' + item.nom)}', 'employé')" title="Supprimer">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>`;
                
                case 'contrats':
                    const contratType = (item.type_contrat || '').replace(/_/g, '-');
                    return `
                        <tr>
                            <td>
                                <div class="cell-name">
                                    <div class="cell-avatar">${getInitials(item.prenom, item.nom)}</div>
                                    <span class="cell-name-main">${escapeHtml((item.prenom || '') + ' ' + (item.nom || ''))}</span>
                                </div>
                            </td>
                            <td><span class="contract-badge contract-${contratType}">${(item.type_contrat || '').toUpperCase().replace(/_/g, ' ')}</span></td>
                            <td><strong>${formatMoney(item.salaire_mensuel)}</strong></td>
                            <td>${formatDate(item.date_debut)} → ${item.date_fin ? formatDate(item.date_fin) : '—'}</td>
                            <td><span class="status-badge status-${item.statut}">${capitalize(item.statut)}</span></td>
                            <td>
                                <div class="cell-actions">
                                    <button class="action-btn" onclick="openFormModal(${item.id})" title="Modifier">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <button class="action-btn danger" onclick="openDeleteModal(${item.id}, 'Contrat de ${escapeHtml((item.prenom || '') + ' ' + (item.nom || ''))}', 'contrat')" title="Supprimer">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>`;
                
                case 'postes':
                    return `
                        <tr>
                            <td><strong>${escapeHtml(item.nom_poste)}</strong></td>
                            <td>${escapeHtml(item.description || '—')}</td>
                            <td>${formatDate(item.created_at)}</td>
                            <td>
                                <div class="cell-actions">
                                    <button class="action-btn" onclick="openFormModal(${item.id})" title="Modifier">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <button class="action-btn danger" onclick="openDeleteModal(${item.id}, '${escapeHtml(item.nom_poste)}', 'poste')" title="Supprimer">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>`;
                
                case 'paies':
                    return `
                        <tr>
                            <td>
                                <div class="cell-name">
                                    <div class="cell-avatar">${getInitials(item.prenom, item.nom)}</div>
                                    <span class="cell-name-main">${escapeHtml((item.prenom || '') + ' ' + (item.nom || ''))}</span>
                                </div>
                            </td>
                            <td>${getMonthName(item.mois)} ${item.annee}</td>
                            <td><strong>${formatMoney(item.salaire_base)}</strong></td>
                            <td>${item.date_paiement ? formatDate(item.date_paiement) : '—'}</td>
                            <td><span class="status-badge status-${item.statut}">${capitalize(item.statut.replace('_', ' '))}</span></td>
                            <td>
                                <div class="cell-actions">
                                    <button class="action-btn" onclick="openFormModal(${item.id})" title="Modifier">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <button class="action-btn danger" onclick="openDeleteModal(${item.id}, 'Paie de ${escapeHtml((item.prenom || '') + ' ' + (item.nom || ''))} - ${getMonthName(item.mois)} ${item.annee}', 'paie')" title="Supprimer">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>`;
                
                default:
                    return '<tr><td colspan="5">Section non supportée</td></tr>';
            }
        }

        // ============================================
        // PAGINATION
        // ============================================
        function renderPagination(data) {
            const container = document.getElementById('paginationContainer');
            
            if (data.totalPages <= 1) {
                container.innerHTML = '';
                return;
            }
            
            let html = `
                <div class="pagination-info">
                    Affichage de <strong>${(data.page - 1) * data.perPage + 1}</strong> à 
                    <strong>${Math.min(data.page * data.perPage, data.total)}</strong> sur 
                    <strong>${data.total}</strong> résultat(s)
                </div>
                <div class="pagination">`;
            
            // Bouton précédent
            html += `<button class="pagination-btn" onclick="loadPage(${data.page - 1})" 
                           ${data.page <= 1 ? 'disabled' : ''}>
                        <i class="fas fa-chevron-left"></i>
                    </button>`;
            
            // Pages
            for (let i = 1; i <= data.totalPages; i++) {
                if (i === 1 || i === data.totalPages || (i >= data.page - 1 && i <= data.page + 1)) {
                    html += `<button class="pagination-btn ${i === data.page ? 'active' : ''}" 
                                   onclick="loadPage(${i})">${i}</button>`;
                } else if (i === data.page - 2 || i === data.page + 2) {
                    html += '<span class="pagination-ellipsis">...</span>';
                }
            }
            
            // Bouton suivant
            html += `<button class="pagination-btn" onclick="loadPage(${data.page + 1})" 
                           ${data.page >= data.totalPages ? 'disabled' : ''}>
                        <i class="fas fa-chevron-right"></i>
                    </button>`;
            
            html += '</div>';
            container.innerHTML = html;
        }

        // ============================================
        // MODALE DE FORMULAIRE
        // ============================================
        async function openFormModal(id = null) {
            const modal = document.getElementById('formModal');
            const title = document.getElementById('formModalTitle');
            const submitBtn = document.getElementById('submitBtn');
            const config = SECTION_CONFIG[APP.currentSection];
            
            if (id) {
                // Mode édition
                title.textContent = `Modifier un ${config.name}`;
                submitBtn.innerHTML = '<i class="fas fa-save"></i> Mettre à jour';
                
                const result = await apiCall({
                    action: 'getItem',
                    section: APP.currentSection,
                    id: id
                });
                
                if (result.success) {
                    APP.editingItem = result.item;
                    renderForm(result.item);
                    modal.classList.add('active');
                } else {
                    showToast('error', result.message || 'Erreur lors du chargement');
                }
            } else {
                // Mode création
                title.textContent = `Ajouter un ${config.name}`;
                submitBtn.innerHTML = '<i class="fas fa-save"></i> Enregistrer';
                APP.editingItem = null;
                
                // Charger les options si nécessaire
                await loadFormOptions();
                renderForm(null);
                modal.classList.add('active');
            }
        }

        function closeFormModal() {
            document.getElementById('formModal').classList.remove('active');
            APP.editingItem = null;
        }

        function renderForm(item = null) {
            const container = document.getElementById('formModalBody');
            let html = '';
            
            switch (APP.currentSection) {
                case 'employes':
                    html = generateEmployeForm(item);
                    break;
                case 'contrats':
                    html = generateContratForm(item);
                    break;
                case 'postes':
                    html = generatePosteForm(item);
                    break;
                case 'paies':
                    html = generatePaieForm(item);
                    break;
                default:
                    html = '<div class="alert alert-error">Formulaire non disponible</div>';
            }
            
            container.innerHTML = html;
        }

        function generateEmployeForm(item) {
            return `
                <form id="entityForm" onsubmit="return false;">
                    <div class="form-group">
                        <label>Nom <span class="required">*</span></label>
                        <input type="text" class="form-control" name="nom" value="${escapeHtml(item?.nom || '')}" required>
                    </div>
                    <div class="form-group">
                        <label>Prénom <span class="required">*</span></label>
                        <input type="text" class="form-control" name="prenom" value="${escapeHtml(item?.prenom || '')}" required>
                    </div>
                    <div class="form-group">
                        <label>Email <span class="required">*</span></label>
                        <input type="email" class="form-control" name="email" value="${escapeHtml(item?.email || '')}" required>
                    </div>
                    <div class="form-group">
                        <label>Téléphone <span class="required">*</span></label>
                        <input type="tel" class="form-control" name="telephone" value="${escapeHtml(item?.telephone || '')}" required>
                    </div>
                    <div class="form-group">
                        <label>Date d'embauche <span class="required">*</span></label>
                        <input type="date" class="form-control" name="date_embauche" value="${item?.date_embauche || ''}" required>
                    </div>
                    <div class="form-group">
                        <label>Statut <span class="required">*</span></label>
                        <select class="form-control" name="statut" required>
                            <option value="actif" ${item?.statut === 'actif' ? 'selected' : ''}>Actif</option>
                            <option value="conges" ${item?.statut === 'conges' ? 'selected' : ''}>Congés</option>
                            <option value="inactif" ${item?.statut === 'inactif' ? 'selected' : ''}>Inactif</option>
                        </select>
                    </div>
                </form>`;
        }

        function generateContratForm(item) {
            const employes = APP.formOptions.employes || [];
            const postes = APP.formOptions.postes || [];
            
            return `
                <form id="entityForm" onsubmit="return false;">
                    <div class="form-group">
                        <label>Employé <span class="required">*</span></label>
                        <select class="form-control" name="employe_id" required>
                            <option value="">Sélectionner un employé</option>
                            ${employes.map(emp => `
                                <option value="${emp.id}" ${item?.employe_id == emp.id ? 'selected' : ''}>
                                    ${escapeHtml(emp.prenom + ' ' + emp.nom)}
                                </option>
                            `).join('')}
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Type de contrat <span class="required">*</span></label>
                        <select class="form-control" name="type_contrat" required>
                            <option value="">Sélectionner un type</option>
                            ${['cdi', 'cdd', 'interim', 'stage', 'temps_partiel'].map(type => `
                                <option value="${type}" ${item?.type_contrat === type ? 'selected' : ''}>
                                    ${type.replace(/_/g, ' ').toUpperCase()}
                                </option>
                            `).join('')}
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Salaire mensuel <span class="required">*</span></label>
                        <input type="number" class="form-control" name="salaire_mensuel" value="${item?.salaire_mensuel || ''}" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                        <label>Date de début <span class="required">*</span></label>
                        <input type="date" class="form-control" name="date_debut" value="${item?.date_debut || ''}" required>
                    </div>
                    <div class="form-group">
                        <label>Date de fin</label>
                        <input type="date" class="form-control" name="date_fin" value="${item?.date_fin || ''}">
                    </div>
                    <div class="form-group">
                        <label>Poste</label>
                        <select class="form-control" name="poste_id">
                            <option value="">Sélectionner un poste</option>
                            ${postes.map(poste => `
                                <option value="${poste.id}" ${item?.poste_id == poste.id ? 'selected' : ''}>
                                    ${escapeHtml(poste.nom_poste)}
                                </option>
                            `).join('')}
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Statut <span class="required">*</span></label>
                        <select class="form-control" name="statut" required>
                            <option value="actif" ${item?.statut === 'actif' ? 'selected' : ''}>Actif</option>
                            <option value="termine" ${item?.statut === 'termine' ? 'selected' : ''}>Terminé</option>
                            <option value="rompu" ${item?.statut === 'rompu' ? 'selected' : ''}>Rrompu</option>
                        </select>
                    </div>
                </form>`;
        }

        function generatePosteForm(item) {
            return `
                <form id="entityForm" onsubmit="return false;">
                    <div class="form-group">
                        <label>Nom du poste <span class="required">*</span></label>
                        <input type="text" class="form-control" name="nom_poste" value="${escapeHtml(item?.nom_poste || '')}" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea class="form-control" name="description" rows="3">${escapeHtml(item?.description || '')}</textarea>
                    </div>
                </form>`;
        }

        function generatePaieForm(item) {
            const employes = APP.formOptions.employes || [];
            const currentYear = new Date().getFullYear();
            const years = Array.from({length: 5}, (_, i) => currentYear - 2 + i);
            
            return `
                <form id="entityForm" onsubmit="return false;">
                    <div class="form-group">
                        <label>Employé <span class="required">*</span></label>
                        <select class="form-control" name="employe_id" required>
                            <option value="">Sélectionner un employé</option>
                            ${employes.map(emp => `
                                <option value="${emp.id}" ${item?.employe_id == emp.id ? 'selected' : ''}>
                                    ${escapeHtml(emp.prenom + ' ' + emp.nom)}
                                </option>
                            `).join('')}
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Mois <span class="required">*</span></label>
                        <select class="form-control" name="mois" required>
                            <option value="">Sélectionner un mois</option>
                            ${Array.from({length: 12}, (_, i) => i + 1).map(m => `
                                <option value="${m}" ${item?.mois == m ? 'selected' : ''}>${getMonthName(m)}</option>
                            `).join('')}
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Année <span class="required">*</span></label>
                        <select class="form-control" name="annee" required>
                            <option value="">Sélectionner une année</option>
                            ${years.map(y => `
                                <option value="${y}" ${item?.annee == y ? 'selected' : ''}>${y}</option>
                            `).join('')}
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Salaire base <span class="required">*</span></label>
                        <input type="number" class="form-control" name="salaire_base" value="${item?.salaire_base || ''}" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                        <label>Date de paiement</label>
                        <input type="date" class="form-control" name="date_paiement" value="${item?.date_paiement || ''}">
                    </div>
                    <div class="form-group">
                        <label>Statut <span class="required">*</span></label>
                        <select class="form-control" name="statut" required>
                            <option value="en_attente" ${item?.statut === 'en_attente' ? 'selected' : ''}>En attente</option>
                            <option value="paye" ${item?.statut === 'paye' ? 'selected' : ''}>Payé</option>
                            <option value="annule" ${item?.statut === 'annule' ? 'selected' : ''}>Annulé</option>
                        </select>
                    </div>
                </form>`;
        }

        // ============================================
        // SOUMISSION DU FORMULAIRE
        // ============================================
        async function submitForm() {
            const form = document.getElementById('entityForm');
            if (!form) return;
            
            // Validation HTML5
            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }
            
            // Récupération des données
            const formData = new FormData(form);
            const data = {};
            formData.forEach((value, key) => {
                data[key] = value;
            });
            
            // Déterminer l'action
            const action = APP.editingItem ? 'update' : 'create';
            const id = APP.editingItem?.id || null;
            
            // Désactiver le bouton pendant la soumission
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enregistrement...';
            
            const result = await apiCall({
                action: action,
                section: APP.currentSection,
                id: id,
                data: JSON.stringify(data)
            });
            
            // Réactiver le bouton
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-save"></i> ' + (APP.editingItem ? 'Mettre à jour' : 'Enregistrer');
            
            if (result.success) {
                closeFormModal();
                loadSectionData();
                showToast('success', result.message);
            } else {
                showToast('error', result.message || 'Erreur lors de l\'enregistrement');
            }
        }

        // ============================================
        // MODALE DE SUPPRESSION
        // ============================================
        function openDeleteModal(id, name, type) {
            APP.itemToDelete = { id, name, type };
            document.getElementById('deleteItemName').textContent = 
                `${capitalize(type)} : ${name}`;
            document.getElementById('deleteModal').classList.add('active');
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.remove('active');
            APP.itemToDelete = null;
        }

        async function confirmDelete() {
            if (!APP.itemToDelete) return;
            
            const confirmBtn = document.getElementById('confirmDeleteBtn');
            confirmBtn.disabled = true;
            confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Suppression...';
            
            const result = await apiCall({
                action: 'delete',
                section: APP.currentSection,
                id: APP.itemToDelete.id
            });
            
            confirmBtn.disabled = false;
            confirmBtn.innerHTML = '<i class="fas fa-trash"></i> Supprimer définitivement';
            
            if (result.success) {
                closeDeleteModal();
                loadSectionData();
                showToast('success', result.message);
            } else {
                showToast('error', result.message || 'Erreur lors de la suppression');
            }
        }

        // ============================================
        // TOASTS
        // ============================================
        function showToast(type, message) {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            const icons = {
                success: 'fa-check-circle',
                error: 'fa-times-circle',
                warning: 'fa-exclamation-triangle',
                info: 'fa-info-circle'
            };
            
            toast.className = `toast toast-${type}`;
            toast.innerHTML = `<i class="fas ${icons[type] || icons.info}"></i> ${escapeHtml(message)}`;
            
            container.appendChild(toast);
            
            // Supprimer après l'animation
            setTimeout(() => {
                toast.remove();
            }, 3000);
        }

        // ============================================
        // THÈME SOMBRE/CLAIR
        // ============================================
        function initTheme() {
            const themeToggle = document.getElementById('themeToggle');
            const savedTheme = localStorage.getItem('vivaciteTheme');
            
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
                localStorage.setItem('vivaciteTheme', theme);
            }
            
            applyTheme(savedTheme === 'dark' ? 'dark' : 'light');
            
            themeToggle.addEventListener('click', () => {
                applyTheme(document.body.classList.contains('dark') ? 'light' : 'dark');
            });
        }

        // ============================================
        // MENU MOBILE
        // ============================================
        function initMobileMenu() {
            const sidebar = document.querySelector('.sidebar');
            const menuToggle = document.getElementById('menuToggle');
            const sidebarClose = document.getElementById('sidebarClose');

            menuToggle?.addEventListener('click', () => sidebar.classList.toggle('open'));
            sidebarClose?.addEventListener('click', () => sidebar.classList.remove('open'));

            window.addEventListener('resize', () => {
                if (window.innerWidth > 1024) sidebar.classList.remove('open');
            });
        }

        // ============================================
        // RACCOURCIS CLAVIER
        // ============================================
        function initKeyboardShortcuts() {
            document.addEventListener('keydown', (e) => {
                // Échap pour fermer les modales
                if (e.key === 'Escape') {
                    closeFormModal();
                    closeDeleteModal();
                }
                
                // Ctrl+N pour nouveau
                if (e.ctrlKey && e.key === 'n') {
                    e.preventDefault();
                    openFormModal();
                }
                
                // Ctrl+F pour recherche
                if (e.ctrlKey && e.key === 'f') {
                    e.preventDefault();
                    document.getElementById('searchInput').focus();
                }
            });
        }

        // ============================================
        // INITIALISATION
        // ============================================
        document.addEventListener('DOMContentLoaded', async () => {
            // Initialiser le thème
            initTheme();
            
            // Initialiser le menu mobile
            initMobileMenu();
            
            // Initialiser les raccourcis clavier
            initKeyboardShortcuts();
            
            // Charger les options initiales
            await loadFormOptions();
            
            // Charger les données initiales
            await loadSectionData();
            
            // Fermeture des modales au clic sur l'overlay
            document.getElementById('formModal').addEventListener('click', (e) => {
                if (e.target === e.currentTarget) closeFormModal();
            });
            
            document.getElementById('deleteModal').addEventListener('click', (e) => {
                if (e.target === e.currentTarget) closeDeleteModal();
            });
            
            // Focus auto sur le premier champ lors de l'ouverture du formulaire
            const observer = new MutationObserver((mutations) => {
                mutations.forEach((mutation) => {
                    if (mutation.target.id === 'formModal' && 
                        mutation.target.classList.contains('active')) {
                        setTimeout(() => {
                            const firstInput = document.querySelector('#formModalBody input, #formModalBody select');
                            if (firstInput) firstInput.focus();
                        }, 300);
                    }
                });
            });
            
            const formModal = document.getElementById('formModal');
            observer.observe(formModal, { attributes: true, attributeFilter: ['class'] });
        });
    </script>
</body>
</html>