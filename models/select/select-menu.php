<?php
/**
 * ============================================
 * REQUÊTES SELECT POUR LE MENU
 * ============================================
 */

// Variables de pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 12;

// Récupérer toutes les catégories actives
$categories = [];
$totalCategories = 0;
try {
    $stmt = $pdo->prepare("
        SELECT c.*, 
               (SELECT COUNT(*) FROM plats p WHERE p.categorie_id = c.id AND p.`delete` = 0) as nb_plats
        FROM categories_plats c 
        WHERE c.`delete` = 0 
        ORDER BY c.nom
    ");
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $totalCategories = count($categories);
} catch (PDOException $e) {
    $categories = [];
    $totalCategories = 0;
}

// Récupérer tous les plats actifs avec leur catégorie
$plats = [];
$totalPlats = 0;
$totalPages = 0;
try {
    $where = "WHERE p.`delete` = 0";
    $params = [];
    
    // Filtre par catégorie
    if (!empty($_GET['categorie'])) {
        $where .= " AND p.categorie_id = :categorie_id";
        $params[':categorie_id'] = (int)$_GET['categorie'];
    }
    
    // Filtre par recherche
    if (!empty($search)) {
        $where .= " AND (p.nom LIKE :search OR p.description LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    // Filtre par popularité
    if (!empty($_GET['populaire'])) {
        $where .= " AND p.populaire = 1";
    }
    
    // Pagination
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM plats p $where");
    foreach ($params as $key => $value) {
        $countStmt->bindValue($key, $value);
    }
    $countStmt->execute();
    $totalPlats = (int)$countStmt->fetchColumn();
    
    $offset = ($page - 1) * $perPage;
    
    $stmt = $pdo->prepare("
        SELECT p.*, c.nom as categorie_nom 
        FROM plats p 
        LEFT JOIN categories_plats c ON p.categorie_id = c.id 
        $where 
        ORDER BY p.categorie_id, p.nom 
        LIMIT $offset, $perPage
    ");
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $plats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $totalPages = $totalPlats > 0 ? ceil($totalPlats / $perPage) : 0;
    
} catch (PDOException $e) {
    $plats = [];
    $totalPlats = 0;
    $totalPages = 0;
}

// Récupérer les plats populaires pour le carrousel
$platsPopulaires = [];
try {
    $stmt = $pdo->prepare("
        SELECT p.*, c.nom as categorie_nom 
        FROM plats p 
        LEFT JOIN categories_plats c ON p.categorie_id = c.id 
        WHERE p.`delete` = 0 AND p.populaire = 1 
        ORDER BY RAND() 
        LIMIT 6
    ");
    $stmt->execute();
    $platsPopulaires = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $platsPopulaires = [];
}

// Récupérer les statistiques du menu
$statsMenu = [
    'total_plats' => 0,
    'plats_populaires' => 0,
    'total_categories' => 0
];

try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM plats WHERE `delete` = 0");
    $statsMenu['total_plats'] = (int)$stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM plats WHERE `delete` = 0 AND populaire = 1");
    $statsMenu['plats_populaires'] = (int)$stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM categories_plats WHERE `delete` = 0");
    $statsMenu['total_categories'] = (int)$stmt->fetchColumn();
} catch (PDOException $e) {
    // Garder les valeurs par défaut
}

// ============================================
// API POUR LES MODALES (CHARGEMENT AJAX)
// ============================================
if (isset($_GET['get_plat']) || isset($_GET['get_categorie'])) {
    header('Content-Type: application/json');
    
    try {
        if (isset($_GET['get_plat'])) {
            $id = (int)$_GET['get_plat'];
            $stmt = $pdo->prepare("SELECT * FROM plats WHERE id = :id AND `delete` = 0");
            $stmt->execute([':id' => $id]);
            $plat = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($plat) {
                echo json_encode(['success' => true, 'plat' => $plat]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Plat non trouvé']);
            }
        }
        
        if (isset($_GET['get_categorie'])) {
            $id = (int)$_GET['get_categorie'];
            $stmt = $pdo->prepare("SELECT * FROM categories_plats WHERE id = :id AND `delete` = 0");
            $stmt->execute([':id' => $id]);
            $categorie = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($categorie) {
                echo json_encode(['success' => true, 'categorie' => $categorie]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Catégorie non trouvée']);
            }
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}