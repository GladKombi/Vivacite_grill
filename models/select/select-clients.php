<?php
/**
 * ============================================
 * REQUÊTES SELECT POUR LES CLIENTS
 * ============================================
 * Utilisé par : clients.php
 */

// ============================================
// RÉCUPÉRATION DES CLIENTS
// ============================================
function getClientsData($search = '', $page = 1, $perPage = 10, $statutFilter = '') {
    global $pdo;
    
    $where = "WHERE c.`delete` = 0";
    $params = [];
    
    // Filtre par recherche
    if (!empty($search)) {
        $where .= " AND (c.nom_complet LIKE :search OR c.email LIKE :search OR c.telephone LIKE :search OR p.ville LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    // Filtre par statut
    if (!empty($statutFilter) && in_array($statutFilter, ['actif', 'inactif', 'vip'])) {
        $where .= " AND c.statut = :statut";
        $params[':statut'] = $statutFilter;
    }
    
    // Comptage total
    $countStmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM clients c 
        LEFT JOIN profils_clients p ON c.id = p.client_id AND p.`delete` = 0 
        $where
    ");
    foreach ($params as $key => $value) {
        $countStmt->bindValue($key, $value);
    }
    $countStmt->execute();
    $totalClients = (int)$countStmt->fetchColumn();
    
    // Pagination
    $offset = ($page - 1) * $perPage;
    $totalPages = $totalClients > 0 ? ceil($totalClients / $perPage) : 0;
    
    // Récupération des données avec statistiques
    $dataStmt = $pdo->prepare("
        SELECT 
            c.*,
            p.date_naissance, p.sexe, p.allergies, p.preferences_alimentaires,
            p.adresse, p.ville,
            (SELECT COUNT(*) FROM commandes cmd WHERE cmd.client_id = c.id AND cmd.`delete` = 0) as nb_commandes,
            (SELECT COALESCE(SUM(cmd.montant_total), 0) FROM commandes cmd WHERE cmd.client_id = c.id AND cmd.`delete` = 0 AND cmd.statut = 'payee') as total_depense,
            (SELECT MAX(cmd.date_commande) FROM commandes cmd WHERE cmd.client_id = c.id AND cmd.`delete` = 0) as derniere_commande,
            (SELECT ROUND(AVG(ac.note), 1) FROM avis_clients ac WHERE ac.client_id = c.id AND ac.`delete` = 0 AND ac.statut = 'approuve') as note_moyenne,
            (SELECT COUNT(*) FROM avis_clients ac WHERE ac.client_id = c.id AND ac.`delete` = 0) as nb_avis
        FROM clients c
        LEFT JOIN profils_clients p ON c.id = p.client_id AND p.`delete` = 0
        $where
        ORDER BY c.created_at DESC
        LIMIT $offset, $perPage
    ");
    
    foreach ($params as $key => $value) {
        $dataStmt->bindValue($key, $value);
    }
    $dataStmt->execute();
    $clients = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
    
    return [
        'success' => true,
        'clients' => $clients,
        'total' => $totalClients,
        'page' => $page,
        'perPage' => $perPage,
        'totalPages' => $totalPages
    ];
}

// ============================================
// RÉCUPÉRATION D'UN CLIENT SPÉCIFIQUE
// ============================================
function getClientById($id) {
    global $pdo;
    
    if (!$id) {
        return ['success' => false, 'message' => 'ID requis'];
    }
    
    try {
        // Informations du client avec profil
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
            SELECT 
                id, numero_commande, statut, montant_total, 
                date_commande, cree_par
            FROM commandes
            WHERE client_id = :client_id AND `delete` = 0
            ORDER BY date_commande DESC
            LIMIT 20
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
            LIMIT 10
        ");
        $stmt->execute([':client_id' => $id]);
        $client['avis'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Statistiques du client
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as nb_commandes_total,
                COALESCE(SUM(CASE WHEN statut = 'payee' THEN montant_total ELSE 0 END), 0) as total_depense,
                COALESCE(AVG(CASE WHEN statut = 'payee' THEN montant_total END), 0) as panier_moyen,
                COUNT(DISTINCT DATE(date_commande)) as nb_visites,
                MAX(date_commande) as derniere_visite,
                MIN(date_commande) as premiere_visite
            FROM commandes
            WHERE client_id = :client_id AND `delete` = 0
        ");
        $stmt->execute([':client_id' => $id]);
        $client['stats'] = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return ['success' => true, 'client' => $client];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// ============================================
// RÉCUPÉRATION DES STATISTIQUES GLOBALES
// ============================================
function getStatsClients() {
    global $pdo;
    
    try {
        $stats = [
            'total_clients' => 0,
            'clients_actifs' => 0,
            'clients_inactifs' => 0,
            'clients_vip' => 0,
            'nouveaux_mois' => 0,
            'nouveaux_semaine' => 0,
            'total_avis' => 0,
            'note_moyenne_globale' => 0,
            'avis_en_attente' => 0,
            'avis_approuves' => 0,
            'total_depenses' => 0,
            'commande_moyenne' => 0,
            'total_commandes' => 0,
            'repartition_notes' => []
        ];
        
        // Clients
        $stmt = $pdo->query("SELECT COUNT(*) FROM clients WHERE `delete` = 0");
        $stats['total_clients'] = (int)$stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM clients WHERE `delete` = 0 AND statut = 'actif'");
        $stats['clients_actifs'] = (int)$stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM clients WHERE `delete` = 0 AND statut = 'inactif'");
        $stats['clients_inactifs'] = (int)$stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM clients WHERE `delete` = 0 AND statut = 'vip'");
        $stats['clients_vip'] = (int)$stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM clients WHERE `delete` = 0 AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
        $stats['nouveaux_mois'] = (int)$stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM clients WHERE `delete` = 0 AND created_at >= DATE_SUB(CURRENT_DATE(), INTERVAL 7 DAY)");
        $stats['nouveaux_semaine'] = (int)$stmt->fetchColumn();
        
        // Avis
        $stmt = $pdo->query("SELECT COUNT(*) FROM avis_clients WHERE `delete` = 0");
        $stats['total_avis'] = (int)$stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT ROUND(AVG(note), 1) FROM avis_clients WHERE `delete` = 0 AND statut = 'approuve'");
        $stats['note_moyenne_globale'] = (float)($stmt->fetchColumn() ?: 0);
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM avis_clients WHERE `delete` = 0 AND statut = 'en_attente'");
        $stats['avis_en_attente'] = (int)$stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM avis_clients WHERE `delete` = 0 AND statut = 'approuve'");
        $stats['avis_approuves'] = (int)$stmt->fetchColumn();
        
        // Répartition des notes
        $stmt = $pdo->query("
            SELECT note, COUNT(*) as nb 
            FROM avis_clients 
            WHERE `delete` = 0 AND statut = 'approuve' 
            GROUP BY note 
            ORDER BY note DESC
        ");
        $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $repartition = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
        foreach ($notes as $n) {
            $repartition[(int)$n['note']] = (int)$n['nb'];
        }
        $stats['repartition_notes'] = $repartition;
        
        // Commandes
        $stmt = $pdo->query("SELECT COALESCE(SUM(montant_total), 0) FROM commandes WHERE `delete` = 0 AND statut = 'payee'");
        $stats['total_depenses'] = (float)$stmt->fetchColumn();
        
        $stmt = $pdo->query("SELECT ROUND(AVG(montant_total), 0) FROM commandes WHERE `delete` = 0 AND statut = 'payee'");
        $stats['commande_moyenne'] = (float)($stmt->fetchColumn() ?: 0);
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM commandes WHERE `delete` = 0");
        $stats['total_commandes'] = (int)$stmt->fetchColumn();
        
        return ['success' => true, 'stats' => $stats];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// ============================================
// RÉCUPÉRATION DES AVIS
// ============================================
function getAvisData($search = '', $page = 1, $perPage = 10, $noteFilter = '', $statutFilter = '') {
    global $pdo;
    
    $where = "WHERE ac.`delete` = 0";
    $params = [];
    
    // Filtre par recherche
    if (!empty($search)) {
        $where .= " AND (c.nom_complet LIKE :search OR ac.commentaire LIKE :search OR cmd.numero_commande LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    // Filtre par note
    if (!empty($noteFilter) && in_array($noteFilter, ['1', '2', '3', '4', '5'])) {
        $where .= " AND ac.note = :note";
        $params[':note'] = (int)$noteFilter;
    }
    
    // Filtre par statut
    if (!empty($statutFilter) && in_array($statutFilter, ['en_attente', 'approuve', 'rejete', 'rependu'])) {
        $where .= " AND ac.statut = :statut";
        $params[':statut'] = $statutFilter;
    }
    
    // Comptage total
    $countStmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM avis_clients ac 
        JOIN clients c ON ac.client_id = c.id 
        LEFT JOIN commandes cmd ON ac.commande_id = cmd.id 
        $where
    ");
    foreach ($params as $key => $value) {
        $countStmt->bindValue($key, $value);
    }
    $countStmt->execute();
    $total = (int)$countStmt->fetchColumn();
    
    // Pagination
    $offset = ($page - 1) * $perPage;
    $totalPages = $total > 0 ? ceil($total / $perPage) : 0;
    
    // Récupération des données
    $dataStmt = $pdo->prepare("
        SELECT 
            ac.*,
            c.nom_complet, c.telephone, c.email,
            cmd.numero_commande, cmd.date_commande
        FROM avis_clients ac
        JOIN clients c ON ac.client_id = c.id
        LEFT JOIN commandes cmd ON ac.commande_id = cmd.id
        $where
        ORDER BY ac.date_avis DESC
        LIMIT $offset, $perPage
    ");
    
    foreach ($params as $key => $value) {
        $dataStmt->bindValue($key, $value);
    }
    $dataStmt->execute();
    $avis = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
    
    return [
        'success' => true,
        'avis' => $avis,
        'total' => $total,
        'page' => $page,
        'perPage' => $perPage,
        'totalPages' => $totalPages
    ];
}

// ============================================
// RÉCUPÉRATION D'UN AVIS SPÉCIFIQUE
// ============================================
function getAvisById($id) {
    global $pdo;
    
    if (!$id) {
        return ['success' => false, 'message' => 'ID requis'];
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT ac.*, c.nom_complet, c.telephone, c.email,
                   cmd.numero_commande, cmd.date_commande,
                   (SELECT nom FROM plats WHERE id = ac.plat_id) as plat_nom
            FROM avis_clients ac
            JOIN clients c ON ac.client_id = c.id
            LEFT JOIN commandes cmd ON ac.commande_id = cmd.id
            WHERE ac.id = :id AND ac.`delete` = 0
        ");
        $stmt->execute([':id' => $id]);
        $avis = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($avis) {
            return ['success' => true, 'avis' => $avis];
        }
        
        return ['success' => false, 'message' => 'Avis non trouvé'];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// ============================================
// RECHERCHE DE CLIENTS PAR TÉLÉPHONE
// ============================================
function searchClientByPhone($telephone) {
    global $pdo;
    
    if (empty($telephone)) {
        return ['success' => false, 'message' => 'Téléphone requis'];
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT c.*, p.ville, p.adresse
            FROM clients c
            LEFT JOIN profils_clients p ON c.id = p.client_id AND p.`delete` = 0
            WHERE c.telephone LIKE :tel AND c.`delete` = 0
            LIMIT 1
        ");
        $stmt->execute([':tel' => "%$telephone%"]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($client) {
            return ['success' => true, 'client' => $client];
        }
        
        return ['success' => false, 'message' => 'Aucun client trouvé'];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// ============================================
// TOP CLIENTS (pour dashboard)
// ============================================
function getTopClients($limit = 10) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                c.id, c.nom_complet, c.telephone, c.statut,
                COUNT(cmd.id) as nb_commandes,
                COALESCE(SUM(cmd.montant_total), 0) as total_depense,
                MAX(cmd.date_commande) as derniere_commande
            FROM clients c
            LEFT JOIN commandes cmd ON c.id = cmd.client_id AND cmd.`delete` = 0 AND cmd.statut = 'payee'
            WHERE c.`delete` = 0
            GROUP BY c.id
            ORDER BY total_depense DESC
            LIMIT $limit
        ");
        $stmt->execute();
        $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return ['success' => true, 'clients' => $clients];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// ============================================
// VÉRIFICATION UNICITÉ
// ============================================
function checkClientUnique($field, $value, $excludeId = null) {
    global $pdo;
    
    $allowedFields = ['email', 'telephone'];
    if (!in_array($field, $allowedFields)) {
        return ['success' => false, 'message' => 'Champ non autorisé'];
    }
    
    try {
        $query = "SELECT COUNT(*) FROM clients WHERE $field = :value AND `delete` = 0";
        $params = [':value' => $value];
        
        if ($excludeId) {
            $query .= " AND id != :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        
        return [
            'success' => true,
            'exists' => $stmt->fetchColumn() > 0
        ];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// ============================================
// API ENDPOINT (si appelé directement)
// ============================================
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    $action = $_GET['action'] ?? '';
    $id = $_GET['id'] ?? null;
    $search = $_GET['search'] ?? '';
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = (int)($_GET['perPage'] ?? 10);
    
    switch ($action) {
        case 'get_client':
            echo json_encode(getClientById($id));
            break;
        case 'get_avis':
            echo json_encode(getAvisById($id));
            break;
        case 'search_phone':
            echo json_encode(searchClientByPhone($_GET['phone'] ?? ''));
            break;
        case 'check_unique':
            echo json_encode(checkClientUnique($_GET['field'] ?? '', $_GET['value'] ?? '', $_GET['exclude_id'] ?? null));
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Action non reconnue']);
    }
    exit;
}