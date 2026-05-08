<?php
/**
 * ============================================
 * REQUÊTES SELECT POUR LES COMMANDES
 * ============================================
 * Utilisé par : commandes.php
 */

// ============================================
// RÉCUPÉRATION DES COMMANDES
// ============================================
function getCommandesData($search = '', $page = 1, $perPage = 10, $statutFilter = '', $typeFilter = '', $dateFrom = '', $dateTo = '') {
    global $pdo;
    
    $where = "WHERE c.`delete` = 0";
    $params = [];
    
    // Recherche
    if (!empty($search)) {
        $where .= " AND (c.numero_commande LIKE :search OR cl.nom_complet LIKE :search OR t.numero LIKE :search OR s.nom LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    // Filtre par statut
    if (!empty($statutFilter) && in_array($statutFilter, ['en_attente', 'confirmee', 'prete', 'servie', 'en_livraison', 'livree', 'annulee', 'payee'])) {
        $where .= " AND c.statut = :statut";
        $params[':statut'] = $statutFilter;
    }
    
    // Filtre par type
    if (!empty($typeFilter) && in_array($typeFilter, ['sur_place', 'a_emporter', 'livraison'])) {
        $where .= " AND c.cree_par = :type";
        $params[':type'] = $typeFilter === 'sur_place' ? 'serveur' : 'client';
    }
    
    // Filtre par date
    if (!empty($dateFrom)) {
        $where .= " AND DATE(c.date_commande) >= :date_from";
        $params[':date_from'] = $dateFrom;
    }
    if (!empty($dateTo)) {
        $where .= " AND DATE(c.date_commande) <= :date_to";
        $params[':date_to'] = $dateTo;
    }
    
    // Comptage
    $countQuery = "SELECT COUNT(*) FROM commandes c 
                   LEFT JOIN clients cl ON c.client_id = cl.id 
                   LEFT JOIN tables t ON c.table_id = t.id 
                   LEFT JOIN salles s ON t.salle_id = s.id 
                   $where";
    
    $countStmt = $pdo->prepare($countQuery);
    foreach ($params as $key => $value) {
        $countStmt->bindValue($key, $value);
    }
    $countStmt->execute();
    $total = (int)$countStmt->fetchColumn();
    
    $offset = ($page - 1) * $perPage;
    $totalPages = $total > 0 ? ceil($total / $perPage) : 0;
    
    // Données
    $dataQuery = "SELECT c.*, 
                  cl.nom_complet as client_nom, cl.telephone as client_tel,
                  t.numero as table_numero, s.nom as salle_nom,
                  (SELECT COUNT(*) FROM details_commandes dc WHERE dc.commande_id = c.id AND dc.`delete` = 0) as nb_articles,
                  (SELECT COUNT(*) FROM avis_clients ac WHERE ac.commande_id = c.id AND ac.`delete` = 0) as has_avis
                  FROM commandes c 
                  LEFT JOIN clients cl ON c.client_id = cl.id 
                  LEFT JOIN tables t ON c.table_id = t.id 
                  LEFT JOIN salles s ON t.salle_id = s.id 
                  $where 
                  ORDER BY c.date_commande DESC 
                  LIMIT $offset, $perPage";
    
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
        'totalPages' => $totalPages
    ];
}

// ============================================
// RÉCUPÉRATION D'UNE COMMANDE (DÉTAIL COMPLET)
// ============================================
function getCommandeById($id) {
    global $pdo;
    
    if (!$id) {
        return ['success' => false, 'message' => 'ID requis'];
    }
    
    try {
        // Informations de la commande
        $stmt = $pdo->prepare("
            SELECT c.*, 
                   cl.nom_complet as client_nom, cl.telephone as client_tel, cl.email as client_email,
                   t.numero as table_numero, t.capacite as table_capacite,
                   s.nom as salle_nom,
                   u.nom_utilisateur as serveur_nom
            FROM commandes c
            LEFT JOIN clients cl ON c.client_id = cl.id
            LEFT JOIN tables t ON c.table_id = t.id
            LEFT JOIN salles s ON t.salle_id = s.id
            LEFT JOIN utilisateurs u ON c.serveur_id = u.id
            WHERE c.id = :id AND c.`delete` = 0
        ");
        $stmt->execute([':id' => $id]);
        $commande = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$commande) {
            return ['success' => false, 'message' => 'Commande non trouvée'];
        }
        
        // Détails de la commande (articles)
        $stmt = $pdo->prepare("
            SELECT dc.*, p.nom as plat_nom, p.image_url, p.description as plat_description,
                   cat.nom as categorie_nom
            FROM details_commandes dc
            JOIN plats p ON dc.plat_id = p.id
            LEFT JOIN categories_plats cat ON p.categorie_id = cat.id
            WHERE dc.commande_id = :commande_id AND dc.`delete` = 0
            ORDER BY dc.id
        ");
        $stmt->execute([':commande_id' => $id]);
        $commande['details'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculer le sous-total
        $sous_total = 0;
        foreach ($commande['details'] as $detail) {
            $sous_total += $detail['prix_unitaire'] * $detail['quantite'];
        }
        $commande['sous_total'] = $sous_total;
        
        // Paiements
        $stmt = $pdo->prepare("
            SELECT * FROM paiements_commandes 
            WHERE commande_id = :commande_id AND `delete` = 0
            ORDER BY date_paiement DESC
        ");
        $stmt->execute([':commande_id' => $id]);
        $commande['paiements'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculer le total payé
        $total_paye = 0;
        foreach ($commande['paiements'] as $paiement) {
            $total_paye += $paiement['montant'];
        }
        $commande['total_paye'] = $total_paye;
        $commande['reste_a_payer'] = $commande['montant_total'] - $total_paye;
        
        // Livraison (si applicable)
        $stmt = $pdo->prepare("
            SELECT l.*, emp.prenom as livreur_prenom, emp.nom as livreur_nom
            FROM livraisons l
            LEFT JOIN postes po ON l.poste_id = po.id
            LEFT JOIN employes emp ON po.id = emp.id
            WHERE l.commande_id = :commande_id
            ORDER BY l.created_at DESC
            LIMIT 1
        ");
        $stmt->execute([':commande_id' => $id]);
        $commande['livraison'] = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Avis
        $stmt = $pdo->prepare("
            SELECT * FROM avis_clients 
            WHERE commande_id = :commande_id AND `delete` = 0
            LIMIT 1
        ");
        $stmt->execute([':commande_id' => $id]);
        $commande['avis'] = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Historique des statuts (si table de logs existe)
        // $stmt = $pdo->prepare("SELECT * FROM logs_commandes WHERE commande_id = :id ORDER BY created_at DESC");
        // $stmt->execute([':id' => $id]);
        // $commande['historique'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return ['success' => true, 'commande' => $commande];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// ============================================
// RÉCUPÉRATION DES STATISTIQUES COMMANDES
// ============================================
function getStatsCommandes() {
    global $pdo;
    
    try {
        $stats = [
            'total_jour' => 0,
            'montant_jour' => 0,
            'en_attente' => 0,
            'en_cours' => 0,
            'pretes' => 0,
            'total_mois' => 0,
            'montant_mois' => 0,
            'panier_moyen' => 0,
            'taux_annulation' => 0,
            'commandes_livraison' => 0
        ];
        
        // Aujourd'hui
        $stmt = $pdo->query("SELECT COUNT(*), COALESCE(SUM(montant_total), 0) FROM commandes WHERE DATE(date_commande) = CURDATE() AND `delete` = 0");
        $row = $stmt->fetch(PDO::FETCH_NUM);
        $stats['total_jour'] = (int)$row[0];
        $stats['montant_jour'] = (float)$row[1];
        
        // En attente
        $stmt = $pdo->query("SELECT COUNT(*) FROM commandes WHERE statut = 'en_attente' AND `delete` = 0");
        $stats['en_attente'] = (int)$stmt->fetchColumn();
        
        // En cours (confirmée + prête)
        $stmt = $pdo->query("SELECT COUNT(*) FROM commandes WHERE statut IN ('confirmee', 'prete') AND `delete` = 0");
        $stats['en_cours'] = (int)$stmt->fetchColumn();
        
        // Prêtes à servir/livrer
        $stmt = $pdo->query("SELECT COUNT(*) FROM commandes WHERE statut = 'prete' AND `delete` = 0");
        $stats['pretes'] = (int)$stmt->fetchColumn();
        
        // Ce mois
        $stmt = $pdo->query("SELECT COUNT(*), COALESCE(SUM(montant_total), 0) FROM commandes WHERE MONTH(date_commande) = MONTH(CURDATE()) AND YEAR(date_commande) = YEAR(CURDATE()) AND `delete` = 0");
        $row = $stmt->fetch(PDO::FETCH_NUM);
        $stats['total_mois'] = (int)$row[0];
        $stats['montant_mois'] = (float)$row[1];
        
        // Panier moyen
        $stmt = $pdo->query("SELECT ROUND(AVG(montant_total), 0) FROM commandes WHERE statut NOT IN ('annulee') AND `delete` = 0 AND MONTH(date_commande) = MONTH(CURDATE())");
        $stats['panier_moyen'] = (float)($stmt->fetchColumn() ?: 0);
        
        // Taux d'annulation
        $stmt = $pdo->query("SELECT COUNT(*) FROM commandes WHERE `delete` = 0 AND MONTH(date_commande) = MONTH(CURDATE())");
        $total_mois = (int)$stmt->fetchColumn();
        $stmt = $pdo->query("SELECT COUNT(*) FROM commandes WHERE statut = 'annulee' AND `delete` = 0 AND MONTH(date_commande) = MONTH(CURDATE())");
        $annulees = (int)$stmt->fetchColumn();
        $stats['taux_annulation'] = $total_mois > 0 ? round(($annulees / $total_mois) * 100, 1) : 0;
        
        // Commandes livraison en cours
        $stmt = $pdo->query("SELECT COUNT(*) FROM commandes WHERE statut IN ('en_livraison') AND `delete` = 0");
        $stats['commandes_livraison'] = (int)$stmt->fetchColumn();
        
        return ['success' => true, 'stats' => $stats];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// ============================================
// RÉCUPÉRATION DES COMMANDES PAR TABLE
// ============================================
function getCommandesByTable($tableId) {
    global $pdo;
    
    if (!$tableId) {
        return ['success' => false, 'message' => 'ID table requis'];
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT c.*, cl.nom_complet as client_nom
            FROM commandes c
            LEFT JOIN clients cl ON c.client_id = cl.id
            WHERE c.table_id = :table_id AND c.`delete` = 0 
            AND c.statut NOT IN ('payee', 'annulee', 'livree')
            ORDER BY c.date_commande DESC
        ");
        $stmt->execute([':table_id' => $tableId]);
        $commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return ['success' => true, 'commandes' => $commandes];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// ============================================
// RÉCUPÉRATION DES COMMANDES PAR CLIENT
// ============================================
function getCommandesByClient($clientId) {
    global $pdo;
    
    if (!$clientId) {
        return ['success' => false, 'message' => 'ID client requis'];
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT c.*, t.numero as table_numero, s.nom as salle_nom,
                   (SELECT COUNT(*) FROM details_commandes dc WHERE dc.commande_id = c.id AND dc.`delete` = 0) as nb_articles
            FROM commandes c
            LEFT JOIN tables t ON c.table_id = t.id
            LEFT JOIN salles s ON t.salle_id = s.id
            WHERE c.client_id = :client_id AND c.`delete` = 0
            ORDER BY c.date_commande DESC
            LIMIT 50
        ");
        $stmt->execute([':client_id' => $clientId]);
        $commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return ['success' => true, 'commandes' => $commandes];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// ============================================
// GÉNÉRATION NUMÉRO DE COMMANDE
// ============================================
function generateNumeroCommande() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM commandes WHERE DATE(date_commande) = CURDATE()");
        $count = (int)$stmt->fetchColumn() + 1;
        
        return 'VIVA-' . date('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
    } catch (PDOException $e) {
        return 'VIVA-' . date('Ymd') . '-' . rand(1000, 9999);
    }
}

// ============================================
// RECHERCHE RAPIDE (pour auto-complétion)
// ============================================
function searchCommandes($term) {
    global $pdo;
    
    if (empty($term)) {
        return ['success' => false, 'message' => 'Terme de recherche requis'];
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT c.id, c.numero_commande, c.statut, c.montant_total, c.date_commande,
                   cl.nom_complet as client_nom, t.numero as table_numero
            FROM commandes c
            LEFT JOIN clients cl ON c.client_id = cl.id
            LEFT JOIN tables t ON c.table_id = t.id
            WHERE c.`delete` = 0 
            AND (c.numero_commande LIKE :term OR cl.nom_complet LIKE :term OR cl.telephone LIKE :term)
            ORDER BY c.date_commande DESC
            LIMIT 10
        ");
        $stmt->execute([':term' => "%$term%"]);
        $commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return ['success' => true, 'commandes' => $commandes];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// ============================================
// API ENDPOINT
// ============================================
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    $action = $_GET['action'] ?? '';
    $id = $_GET['id'] ?? null;
    
    switch ($action) {
        case 'get_commande':
            echo json_encode(getCommandeById($id));
            break;
        case 'get_commandes_table':
            echo json_encode(getCommandesByTable($_GET['table_id'] ?? null));
            break;
        case 'get_commandes_client':
            echo json_encode(getCommandesByClient($_GET['client_id'] ?? null));
            break;
        case 'search':
            echo json_encode(searchCommandes($_GET['term'] ?? ''));
            break;
        case 'generate_numero':
            echo json_encode(['success' => true, 'numero' => generateNumeroCommande()]);
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Action non reconnue']);
    }
    exit;
}