<?php

/**
 * ============================================
 * NOUVELLE COMMANDE - VIVACITÉ GRILL
 * ============================================
 * Version responsive complète avec panier mobile
 * Accessible par : Admin, Manager, Serveur
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

// Vérifier l'authentification et le rôle
initAdminPage(['admin', 'manager', 'serveur']);

$currentUser = getCurrentUser();

// ============================================
// API ENDPOINT
// ============================================
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    header('Content-Type: application/json');
    session_write_close();

    $action = $_POST['action'] ?? $_GET['action'] ?? '';

    try {
        switch ($action) {
            case 'getMenu':
                echo json_encode(getMenuForCommande());
                break;

            case 'getTables':
                echo json_encode(getTablesForCommande());
                break;

            case 'searchClient':
                $term = $_POST['term'] ?? $_GET['term'] ?? '';
                echo json_encode(searchClientForCommande($term));
                break;

            case 'createClient':
                $data = json_decode($_POST['data'] ?? '[]', true);
                echo json_encode(createQuickClient($data));
                break;

            case 'create_commande':
                echo json_encode(createCommande());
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
// TRAITEMENT POST (fallback sans AJAX)
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = createCommande();

    if ($result['success']) {
        $_SESSION['toast_success'] = $result['message'];
        header('Location: commandes.php');
        exit;
    } else {
        $_SESSION['toast_error'] = $result['message'];
        header('Location: nouvelle-commande.php');
        exit;
    }
}

// ============================================
// FONCTIONS
// ============================================

function getMenuForCommande()
{
    global $pdo;

    try {
        $stmt = $pdo->query("SELECT id, nom, description FROM categories_plats WHERE `delete` = 0 ORDER BY nom");
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $menu = [];
        foreach ($categories as $cat) {
            $stmt = $pdo->prepare("
                SELECT id, nom, description, prix, image_url, populaire 
                FROM plats 
                WHERE categorie_id = :cat_id AND `delete` = 0 
                ORDER BY populaire DESC, nom
            ");
            $stmt->execute([':cat_id' => $cat['id']]);
            $plats = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($plats)) {
                $menu[] = ['categorie' => $cat, 'plats' => $plats];
            }
        }

        return ['success' => true, 'menu' => $menu];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function getTablesForCommande()
{
    global $pdo;

    try {
        $stmt = $pdo->query("
            SELECT t.id, t.numero, t.capacite, t.statut, 
                   s.nom as salle_nom, s.type as salle_type, s.id as salle_id
            FROM tables t
            JOIN salles s ON t.salle_id = s.id
            WHERE t.`delete` = 0 AND s.`delete` = 0
            ORDER BY s.nom, t.numero
        ");
        $tables = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $salles = [];
        foreach ($tables as $table) {
            $salleKey = $table['salle_id'];
            if (!isset($salles[$salleKey])) {
                $salles[$salleKey] = [
                    'id' => $table['salle_id'],
                    'nom' => $table['salle_nom'],
                    'type' => $table['salle_type'],
                    'tables' => []
                ];
            }
            $salles[$salleKey]['tables'][] = $table;
        }

        return ['success' => true, 'salles' => array_values($salles)];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function searchClientForCommande($term)
{
    global $pdo;

    if (empty($term) || strlen($term) < 2) {
        return ['success' => true, 'clients' => [], 'show_add_button' => false, 'is_phone' => false];
    }

    try {
        $stmt = $pdo->prepare("
            SELECT id, nom_complet, telephone, email, statut
            FROM clients
            WHERE `delete` = 0 
            AND (nom_complet LIKE :term OR telephone LIKE :term)
            ORDER BY nom_complet
            LIMIT 6
        ");
        $stmt->execute([':term' => "%$term%"]);
        $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $phoneExact = preg_match('/^[0-9]{8,}$/', $term);

        return [
            'success' => true,
            'clients' => $clients,
            'show_add_button' => count($clients) === 0 && strlen($term) >= 2,
            'is_phone' => $phoneExact,
            'term' => $term
        ];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function createQuickClient($data)
{
    global $pdo;

    $nom_complet = trim($data['nom_complet'] ?? '');
    $telephone = trim($data['telephone'] ?? '');

    if (empty($nom_complet)) {
        return ['success' => false, 'message' => 'Le nom est requis'];
    }

    if (empty($telephone)) {
        return ['success' => false, 'message' => 'Le téléphone est requis'];
    }

    try {
        $stmt = $pdo->prepare("SELECT id, nom_complet FROM clients WHERE telephone = :tel AND `delete` = 0 LIMIT 1");
        $stmt->execute([':tel' => $telephone]);
        $existing = $stmt->fetch();

        if ($existing) {
            return [
                'success' => true,
                'message' => 'Client existant trouvé',
                'client' => $existing,
                'existed' => true
            ];
        }

        $stmt = $pdo->prepare("
            INSERT INTO clients (nom_complet, telephone, mot_de_passe, statut) 
            VALUES (:nom, :tel, :mdp, 'actif')
        ");
        $stmt->execute([
            ':nom' => $nom_complet,
            ':tel' => $telephone,
            ':mdp' => password_hash($telephone, PASSWORD_DEFAULT)
        ]);

        $client_id = $pdo->lastInsertId();

        return [
            'success' => true,
            'message' => 'Nouveau client créé',
            'client' => ['id' => $client_id, 'nom_complet' => $nom_complet, 'telephone' => $telephone],
            'existed' => false
        ];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Erreur : ' . $e->getMessage()];
    }
}

function createCommande()
{
    global $pdo;

    $client_id = !empty($_POST['client_id']) ? (int)$_POST['client_id'] : null;
    $table_id = !empty($_POST['table_id']) ? (int)$_POST['table_id'] : null;
    $type_commande = $_POST['type_commande'] ?? 'sur_place';
    $articles = json_decode($_POST['articles'] ?? '[]', true);

    if (empty($articles) || !is_array($articles)) {
        return ['success' => false, 'message' => 'Au moins un article est requis'];
    }

    if ($type_commande === 'sur_place' && !$table_id) {
        return ['success' => false, 'message' => 'Une table est requise pour une commande sur place'];
    }

    if ($type_commande === 'livraison' && empty(trim($_POST['adresse_livraison'] ?? ''))) {
        return ['success' => false, 'message' => 'Une adresse est requise pour la livraison'];
    }

    try {
        $pdo->beginTransaction();

        if ($table_id) {
            $stmt = $pdo->prepare("SELECT id, statut, numero FROM tables WHERE id = :id AND `delete` = 0");
            $stmt->execute([':id' => $table_id]);
            $table = $stmt->fetch();

            if (!$table) {
                $pdo->rollBack();
                return ['success' => false, 'message' => 'Table non trouvée'];
            }

            if ($table['statut'] === 'occupee') {
                $pdo->rollBack();
                return ['success' => false, 'message' => 'La table ' . $table['numero'] . ' est déjà occupée'];
            }
        }

        $stmt = $pdo->query("SELECT COUNT(*) FROM commandes WHERE DATE(date_commande) = CURDATE()");
        $count = (int)$stmt->fetchColumn() + 1;
        $numero = 'VIVA-' . date('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM commandes WHERE numero_commande = :num");
        $stmt->execute([':num' => $numero]);
        while ($stmt->fetchColumn() > 0) {
            $count++;
            $numero = 'VIVA-' . date('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
            $stmt->execute([':num' => $numero]);
        }

        $montant_total = 0;
        $details = [];

        foreach ($articles as $article) {
            $plat_id = (int)($article['plat_id'] ?? 0);
            $quantite = max(1, (int)($article['quantite'] ?? 1));

            $stmt = $pdo->prepare("SELECT id, nom, prix FROM plats WHERE id = :id AND `delete` = 0");
            $stmt->execute([':id' => $plat_id]);
            $plat = $stmt->fetch();

            if (!$plat) {
                $pdo->rollBack();
                return ['success' => false, 'message' => 'Plat #' . $plat_id . ' non trouvé'];
            }

            $details[] = ['plat_id' => $plat['id'], 'nom' => $plat['nom'], 'prix' => $plat['prix'], 'quantite' => $quantite];
            $montant_total += $plat['prix'] * $quantite;
        }

        $cree_par = ($type_commande === 'sur_place') ? 'serveur' : 'client';

        $stmt = $pdo->prepare("
            INSERT INTO commandes (numero_commande, client_id, table_id, statut, montant_total, cree_par, date_commande) 
            VALUES (:numero, :client_id, :table_id, 'en_attente', :montant, :cree_par, NOW())
        ");
        $stmt->execute([
            ':numero' => $numero,
            ':client_id' => $client_id,
            ':table_id' => $table_id,
            ':montant' => $montant_total,
            ':cree_par' => $cree_par
        ]);

        $commande_id = $pdo->lastInsertId();

        foreach ($details as $detail) {
            $stmt = $pdo->prepare("
                INSERT INTO details_commandes (commande_id, plat_id, quantite, prix_unitaire, type_commande) 
                VALUES (:commande_id, :plat_id, :quantite, :prix, :type_commande)
            ");
            $stmt->execute([
                ':commande_id' => $commande_id,
                ':plat_id' => $detail['plat_id'],
                ':quantite' => $detail['quantite'],
                ':prix' => $detail['prix'],
                ':type_commande' => $type_commande
            ]);
        }

        if ($table_id) {
            $stmt = $pdo->prepare("UPDATE tables SET statut = 'occupee' WHERE id = :id");
            $stmt->execute([':id' => $table_id]);
        }

        if ($type_commande === 'livraison') {
            $adresse = trim($_POST['adresse_livraison'] ?? '');
            $frais = (float)($_POST['frais_livraison'] ?? 0);

            $stmt = $pdo->prepare("
                INSERT INTO livraisons (commande_id, adresse_livraison, frais_livraison, statut) 
                VALUES (:commande_id, :adresse, :frais, 'en_attente')
            ");
            $stmt->execute([':commande_id' => $commande_id, ':adresse' => $adresse, ':frais' => $frais]);

            if ($frais > 0) {
                $stmt = $pdo->prepare("UPDATE commandes SET montant_total = montant_total + :frais WHERE id = :id");
                $stmt->execute([':frais' => $frais, ':id' => $commande_id]);
            }
        }

        if ($client_id) {
            $stmt = $pdo->prepare("UPDATE clients SET date_derniere_visite = NOW() WHERE id = :id");
            $stmt->execute([':id' => $client_id]);
        }

        $pdo->commit();

        return [
            'success' => true,
            'message' => 'Commande ' . $numero . ' créée avec succès',
            'commande_id' => $commande_id,
            'numero' => $numero
        ];
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => 'Erreur : ' . $e->getMessage()];
    }
}

// Récupération des toasts
$toasts = getToasts();
if (isset($_SESSION['toast_error'])) {
    toastError($_SESSION['toast_error']);
    unset($_SESSION['toast_error']);
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Vivacité Grill - Nouvelle Commande</title>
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
            --gold-dark: #b8941f;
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
            --vip: #8b5cf6;
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            --radius: 10px;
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
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg);
            color: var(--text);
            height: 100vh;
            height: 100dvh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            -webkit-tap-highlight-color: transparent;
            -webkit-user-select: none;
            user-select: none;
        }

        /* TOP BAR */
        .top-bar {
            background: var(--card);
            border-bottom: 1px solid var(--border);
            padding: 10px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
            gap: 10px;
            z-index: 50;
            min-height: 52px;
        }

        .top-bar-left {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .back-btn {
            padding: 7px 12px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--card);
            color: var(--text-secondary);
            cursor: pointer;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.82rem;
            transition: all 0.2s;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .back-btn:hover {
            border-color: var(--gold);
            color: var(--gold);
        }

        .back-btn span {
            display: inline;
        }

        .top-bar-title {
            font-size: 0.95rem;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .top-bar-actions {
            display: flex;
            gap: 6px;
            align-items: center;
            flex-shrink: 0;
        }

        .btn {
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 0.82rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            border: 1px solid transparent;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
            justify-content: center;
        }

        .btn-primary {
            background: var(--gold);
            color: #000;
            border-color: var(--gold);
        }

        .btn-primary:hover {
            background: var(--gold-light);
        }

        .btn-primary:disabled {
            opacity: 0.5;
            cursor: not-allowed;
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
            width: 34px;
            height: 34px;
            padding: 0;
            justify-content: center;
        }

        .btn-success {
            background: var(--success);
            color: white;
            border-color: var(--success);
        }

        /* BOUTON PANIER MOBILE */
        .mobile-cart-toggle {
            display: none;
            position: relative;
            width: 40px;
            height: 40px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--card);
            color: var(--text-secondary);
            cursor: pointer;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            transition: all 0.2s;
        }

        .mobile-cart-toggle:hover {
            border-color: var(--gold);
            color: var(--gold);
        }

        .mobile-cart-badge {
            position: absolute;
            top: -6px;
            right: -6px;
            background: var(--danger);
            color: white;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            font-size: 0.65rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* MAIN LAYOUT */
        .main-layout {
            display: flex;
            flex: 1;
            overflow: hidden;
            position: relative;
        }

        /* PANNEAU MENU */
        .menu-panel {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            border-right: 1px solid var(--border);
            background: var(--bg);
            min-width: 0;
        }

        .menu-toolbar {
            padding: 12px 16px;
            display: flex;
            gap: 8px;
            flex-shrink: 0;
        }

        .menu-search {
            position: relative;
            flex: 1;
        }

        .menu-search input {
            width: 100%;
            padding: 9px 10px 9px 34px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 0.85rem;
            background: var(--card);
            color: var(--text);
            font-family: inherit;
        }

        .menu-search input:focus {
            outline: none;
            border-color: var(--gold);
        }

        .menu-search i {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 0.85rem;
        }

        .categories-tabs {
            display: flex;
            gap: 6px;
            padding: 0 16px 10px;
            overflow-x: auto;
            flex-shrink: 0;
            -webkit-overflow-scrolling: touch;
            scroll-behavior: smooth;
            scrollbar-width: none;
        }

        .categories-tabs::-webkit-scrollbar {
            display: none;
        }

        .cat-tab {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.78rem;
            font-weight: 500;
            cursor: pointer;
            white-space: nowrap;
            flex-shrink: 0;
            border: 1px solid var(--border);
            background: var(--card);
            color: var(--text-secondary);
            transition: all 0.2s;
        }

        .cat-tab:hover {
            border-color: var(--gold);
            color: var(--gold);
        }

        .cat-tab.active {
            background: var(--gold);
            color: #000;
            border-color: var(--gold);
        }

        .plats-scroll {
            flex: 1;
            overflow-y: auto;
            padding: 0 16px 16px;
            -webkit-overflow-scrolling: touch;
        }

        .plats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
            gap: 8px;
        }

        .plat-card {
            background: var(--card);
            border: 2px solid var(--border);
            border-radius: var(--radius);
            padding: 12px;
            cursor: pointer;
            transition: all 0.15s;
            position: relative;
            display: flex;
            flex-direction: column;
            min-height: 100px;
        }

        .plat-card:active {
            transform: scale(0.97);
        }

        .plat-card:hover {
            border-color: var(--gold);
            transform: translateY(-1px);
            box-shadow: var(--shadow);
        }

        .plat-card.selected {
            border-color: var(--success);
            background: rgba(34, 197, 94, 0.04);
        }

        .plat-card .plat-nom {
            font-weight: 600;
            font-size: 0.85rem;
            margin-bottom: 3px;
            line-height: 1.3;
        }

        .plat-card .plat-desc {
            font-size: 0.72rem;
            color: var(--text-muted);
            margin-bottom: 6px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            line-height: 1.4;
        }

        .plat-card .plat-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: auto;
        }

        .plat-card .plat-prix {
            font-weight: 700;
            color: var(--gold);
            font-size: 0.95rem;
        }

        .plat-badge {
            position: absolute;
            top: 6px;
            right: 6px;
            background: var(--warning);
            color: #000;
            padding: 2px 6px;
            border-radius: 10px;
            font-size: 0.6rem;
            font-weight: 700;
        }

        .plat-qty-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--success);
            color: white;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.65rem;
            font-weight: 700;
        }

        /* PANNEAU RÉCAP */
        .recap-panel {
            width: 400px;
            display: flex;
            flex-direction: column;
            background: var(--card);
            flex-shrink: 0;
            transition: transform 0.3s ease, opacity 0.3s ease;
        }

        .recap-header {
            padding: 14px 16px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .recap-header h3 {
            font-size: 0.9rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .recap-close-mobile {
            display: none;
            width: 32px;
            height: 32px;
            border-radius: 6px;
            border: 1px solid var(--border);
            background: var(--card);
            color: var(--text-secondary);
            cursor: pointer;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
        }

        .recap-type {
            display: flex;
            padding: 10px 16px;
            gap: 5px;
            border-bottom: 1px solid var(--border);
        }

        .type-btn {
            flex: 1;
            padding: 7px 4px;
            border-radius: 8px;
            font-size: 0.72rem;
            font-weight: 500;
            cursor: pointer;
            text-align: center;
            border: 1px solid var(--border);
            background: var(--card);
            color: var(--text-secondary);
            transition: all 0.2s;
        }

        .type-btn i {
            display: block;
            margin-bottom: 2px;
            font-size: 0.9rem;
        }

        .type-btn:hover {
            border-color: var(--gold);
        }

        .type-btn.active {
            background: var(--gold);
            color: #000;
            border-color: var(--gold);
        }

        .recap-details {
            padding: 10px 16px;
            border-bottom: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .client-section {
            position: relative;
        }

        .client-search-wrapper {
            position: relative;
        }

        .client-search-wrapper input {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-size: 0.78rem;
            background: var(--bg);
            color: var(--text);
            font-family: inherit;
        }

        .client-search-wrapper input:focus {
            outline: none;
            border-color: var(--gold);
        }

        .client-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 0 0 8px 8px;
            max-height: 200px;
            overflow-y: auto;
            z-index: 20;
            display: none;
            box-shadow: var(--shadow-lg);
        }

        .client-results.active {
            display: block;
        }

        .client-result-item {
            padding: 8px 10px;
            cursor: pointer;
            font-size: 0.76rem;
            border-bottom: 1px solid var(--border);
            transition: background 0.2s;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .client-result-item:hover {
            background: rgba(212, 175, 55, 0.1);
        }

        .client-result-item strong {
            display: block;
        }

        .client-result-item small {
            color: var(--text-muted);
            font-size: 0.7rem;
        }

        .client-add-btn {
            padding: 8px 10px;
            cursor: pointer;
            font-size: 0.76rem;
            text-align: center;
            transition: background 0.2s;
            background: rgba(34, 197, 94, 0.08);
            color: var(--success);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .client-add-btn:hover {
            background: rgba(34, 197, 94, 0.15);
        }

        .client-selected {
            display: none;
            padding: 7px 10px;
            background: rgba(212, 175, 55, 0.1);
            border-radius: 6px;
            font-size: 0.8rem;
        }

        .client-selected i {
            float: right;
            cursor: pointer;
            color: var(--danger);
            font-size: 0.9rem;
        }

        .table-section {
            display: block;
        }

        .table-section-title {
            font-size: 0.7rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }

        .table-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 4px;
        }

        .table-btn {
            padding: 7px 3px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 500;
            cursor: pointer;
            text-align: center;
            border: 1px solid var(--border);
            background: var(--bg);
            color: var(--text-secondary);
            transition: all 0.2s;
        }

        .table-btn:active {
            transform: scale(0.95);
        }

        .table-btn:hover:not(.occupee):not(.maintenance) {
            border-color: var(--gold);
            color: var(--gold);
        }

        .table-btn.active {
            background: var(--gold);
            color: #000;
            border-color: var(--gold);
        }

        .table-btn.occupee {
            opacity: 0.4;
            cursor: not-allowed;
            text-decoration: line-through;
        }

        .table-btn.maintenance {
            opacity: 0.4;
            cursor: not-allowed;
        }

        .salle-name {
            font-size: 0.68rem;
            color: var(--text-muted);
            margin-bottom: 5px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .livraison-section {
            display: none;
        }

        .livraison-section .form-group {
            margin-bottom: 8px;
        }

        .livraison-section label {
            font-size: 0.7rem;
            color: var(--text-muted);
            display: block;
            margin-bottom: 3px;
        }

        .livraison-section input,
        .livraison-section textarea {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-size: 0.82rem;
            background: var(--bg);
            color: var(--text);
            font-family: inherit;
        }

        .livraison-section textarea {
            resize: vertical;
            min-height: 50px;
        }

        .recap-articles {
            flex: 1;
            overflow-y: auto;
            padding: 10px 16px;
            -webkit-overflow-scrolling: touch;
        }

        .recap-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 9px 0;
            border-bottom: 1px solid var(--border);
        }

        .recap-item:last-child {
            border-bottom: none;
        }

        .recap-item-info {
            flex: 1;
            min-width: 0;
        }

        .recap-item-nom {
            font-weight: 500;
            font-size: 0.8rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .recap-item-prix {
            color: var(--text-muted);
            font-size: 0.72rem;
        }

        .recap-item-qty {
            display: flex;
            align-items: center;
            gap: 4px;
            flex-shrink: 0;
        }

        .qty-btn {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            border: 1px solid var(--border);
            background: var(--bg);
            color: var(--text-secondary);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            transition: all 0.2s;
        }

        .qty-btn:active {
            background: var(--gold);
            color: #000;
        }

        .qty-btn:hover {
            background: var(--gold);
            color: #000;
            border-color: var(--gold);
        }

        .qty-value {
            font-weight: 600;
            min-width: 16px;
            text-align: center;
            font-size: 0.8rem;
        }

        .recap-item-total {
            font-weight: 600;
            color: var(--gold);
            min-width: 50px;
            text-align: right;
            font-size: 0.8rem;
        }

        .recap-item-remove {
            color: var(--danger);
            cursor: pointer;
            font-size: 0.75rem;
            flex-shrink: 0;
        }

        .empty-cart {
            text-align: center;
            padding: 30px 16px;
            color: var(--text-muted);
        }

        .empty-cart i {
            font-size: 2rem;
            margin-bottom: 8px;
            display: block;
            opacity: 0.5;
        }

        .recap-footer {
            padding: 14px 16px;
            border-top: 1px solid var(--border);
        }

        .recap-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .recap-total span {
            font-size: 0.85rem;
            color: var(--text-secondary);
        }

        .recap-total strong {
            font-size: 1.3rem;
        }

        /* MODALES */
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
            padding: 16px;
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
            width: 100%;
            max-width: 420px;
            max-height: 85vh;
            overflow-y: auto;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            animation: slideIn 0.25s ease;
        }

        .modal-header {
            padding: 16px;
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
            font-size: 0.95rem;
            font-weight: 600;
        }

        .modal-close {
            width: 30px;
            height: 30px;
            border-radius: 6px;
            border: 1px solid var(--border);
            background: var(--card);
            color: var(--text-secondary);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
        }

        .modal-close:hover {
            border-color: var(--danger);
            color: var(--danger);
        }

        .modal-body {
            padding: 16px;
        }

        .modal-footer {
            padding: 12px 16px;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            position: sticky;
            bottom: 0;
            background: var(--card);
            flex-wrap: wrap;
        }

        .modal-footer .btn {
            flex: 1;
            min-width: 100px;
        }

        .form-group {
            margin-bottom: 12px;
        }

        .form-group label {
            display: block;
            margin-bottom: 4px;
            font-size: 0.8rem;
            font-weight: 500;
            color: var(--text-secondary);
        }

        .form-group label .required {
            color: var(--danger);
        }

        .form-control {
            width: 100%;
            padding: 9px 10px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 0.85rem;
            background: var(--card);
            color: var(--text);
            font-family: inherit;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--gold);
        }

        /* TOASTS */
        .toast-container {
            position: fixed;
            top: 16px;
            right: 16px;
            left: 16px;
            z-index: 3000;
            display: flex;
            flex-direction: column;
            gap: 8px;
            pointer-events: none;
            align-items: flex-end;
        }

        .toast {
            padding: 10px 14px;
            border-radius: 8px;
            color: white;
            font-size: 0.82rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
            animation: slideInR 0.3s ease;
            max-width: 100%;
            width: fit-content;
            pointer-events: auto;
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

        .toast-info {
            background: var(--info);
        }

        /* OVERLAY MOBILE */
        .mobile-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.4);
            z-index: 90;
        }

        /* RESPONSIVE */
        @media (max-width: 1024px) {
            .recap-panel {
                width: 380px;
            }
        }

        @media (max-width: 768px) {
            .top-bar {
                padding: 8px 12px;
                gap: 8px;
            }

            .top-bar-title {
                font-size: 0.85rem;
            }

            .back-btn span {
                display: none;
            }

            .back-btn {
                padding: 7px 10px;
                font-size: 1rem;
            }

            .main-layout {
                position: relative;
            }

            .recap-panel {
                position: fixed;
                top: 0;
                right: 0;
                width: 100%;
                max-width: 400px;
                height: 100%;
                height: 100dvh;
                z-index: 100;
                transform: translateX(100%);
                opacity: 0;
                box-shadow: -4px 0 20px rgba(0, 0, 0, 0.2);
            }

            .recap-panel.open {
                transform: translateX(0);
                opacity: 1;
            }

            .recap-close-mobile {
                display: flex;
            }

            .mobile-cart-toggle {
                display: flex;
            }

            .mobile-overlay.active {
                display: block;
            }

            .menu-panel {
                border-right: none;
            }

            .menu-toolbar {
                padding: 10px 12px;
            }

            .categories-tabs {
                padding: 0 12px 8px;
            }

            .plats-scroll {
                padding: 0 12px 12px;
            }

            .plats-grid {
                grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
                gap: 6px;
            }

            .plat-card {
                padding: 10px;
                min-height: 85px;
            }

            .plat-card .plat-nom {
                font-size: 0.8rem;
            }

            .plat-card .plat-prix {
                font-size: 0.85rem;
            }
        }

        @media (max-width: 480px) {
            .top-bar {
                padding: 8px 10px;
                gap: 6px;
                min-height: 48px;
            }

            .top-bar-title {
                font-size: 0.8rem;
            }

            .btn-icon {
                width: 30px;
                height: 30px;
            }

            .mobile-cart-toggle {
                width: 36px;
                height: 36px;
            }

            .plats-grid {
                grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
                gap: 5px;
            }

            .plat-card {
                padding: 8px;
                min-height: 75px;
                border-radius: 8px;
            }

            .plat-card .plat-nom {
                font-size: 0.75rem;
            }

            .plat-card .plat-desc {
                font-size: 0.68rem;
                -webkit-line-clamp: 1;
            }

            .plat-card .plat-prix {
                font-size: 0.8rem;
            }

            .recap-panel {
                max-width: 100%;
            }

            .recap-header {
                padding: 12px;
            }

            .table-grid {
                grid-template-columns: repeat(4, 1fr);
                gap: 3px;
            }

            .table-btn {
                padding: 6px 2px;
                font-size: 0.7rem;
            }
        }

        @media (max-width: 360px) {
            .plats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .type-btn {
                font-size: 0.68rem;
                padding: 6px 2px;
            }

            .type-btn i {
                font-size: 0.8rem;
            }
        }

        ::-webkit-scrollbar {
            width: 4px;
            height: 4px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(0, 0, 0, 0.15);
            border-radius: 2px;
        }

        @media (max-width: 768px) {
            ::-webkit-scrollbar {
                width: 2px;
            }
        }
    </style>
</head>

<body>
    <div class="toast-container" id="toastContainer"></div>
    <div class="mobile-overlay" id="mobileOverlay" onclick="closeRecapMobile()"></div>

    <!-- MODAL NOUVEAU CLIENT -->
    <div class="modal-overlay" id="newClientModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title"><i class="fas fa-user-plus" style="color: var(--success);"></i> Nouveau client</h3>
                <button class="modal-close" onclick="closeNewClientModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <form id="newClientForm" onsubmit="createNewClient(event)">
                    <div class="form-group">
                        <label>Nom complet <span class="required">*</span></label>
                        <input type="text" class="form-control" id="newClientNom" required placeholder="Ex: Jean Dupont" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label>Téléphone <span class="required">*</span></label>
                        <input type="tel" class="form-control" id="newClientTel" required placeholder="Ex: 771234567" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label>Email (optionnel)</label>
                        <input type="email" class="form-control" id="newClientEmail" placeholder="Ex: jean@email.com" autocomplete="off">
                    </div>
                    <div class="modal-footer" style="padding:0;border:none;margin-top:12px;">
                        <button type="button" class="btn btn-outline" onclick="closeNewClientModal()">Annuler</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-user-plus"></i> Créer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- TOP BAR -->
    <div class="top-bar">
        <div class="top-bar-left">
            <a href="commandes.php" class="back-btn"><i class="fas fa-arrow-left"></i> <span>Retour</span></a>
            <span class="top-bar-title"><i class="fas fa-plus-circle" style="color: var(--gold);"></i> Nouvelle Commande</span>
        </div>
        <div class="top-bar-actions">
            <button class="btn btn-outline btn-icon" onclick="viderPanier()" title="Vider le panier"><i class="fas fa-trash-alt"></i></button>
            <button class="mobile-cart-toggle" id="mobileCartToggle" onclick="toggleRecapMobile()" title="Panier">
                <i class="fas fa-shopping-basket"></i>
                <span class="mobile-cart-badge" id="mobileCartBadge" style="display:none;">0</span>
            </button>
            <button class="btn btn-outline btn-icon" id="themeToggle" title="Thème"><i class="fas fa-moon"></i></button>
        </div>
    </div>

    <!-- MAIN LAYOUT -->
    <div class="main-layout">
        <!-- MENU -->
        <div class="menu-panel">
            <div class="menu-toolbar">
                <div class="menu-search">
                    <i class="fas fa-search"></i>
                    <input type="text" id="menuSearch" placeholder="Rechercher un plat..." oninput="filterPlats()" autocomplete="off">
                </div>
            </div>
            <div class="categories-tabs" id="categoriesTabs">
                <div class="cat-tab active" data-cat="all" onclick="filterByCategorie('all')"><i class="fas fa-th-large"></i> Tout</div>
            </div>
            <div class="plats-scroll">
                <div class="plats-grid" id="platsGrid">
                    <div style="text-align:center;padding:40px;color:var(--text-muted);grid-column:1/-1;">
                        <i class="fas fa-spinner fa-spin"></i>
                        <p style="margin-top:8px;">Chargement du menu...</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- RÉCAP -->
        <div class="recap-panel" id="recapPanel">
            <div class="recap-header">
                <h3><i class="fas fa-shopping-basket" style="color: var(--gold);"></i> Récapitulatif</h3>
                <div style="display:flex;align-items:center;gap:8px;">
                    <span id="nbArticles" style="font-size:0.75rem;color:var(--text-muted);">0 article</span>
                    <button class="recap-close-mobile" onclick="closeRecapMobile()"><i class="fas fa-times"></i></button>
                </div>
            </div>

            <div class="recap-type">
                <button class="type-btn active" data-type="sur_place" onclick="setTypeCommande('sur_place')"><i class="fas fa-utensils"></i> Sur place</button>
                <button class="type-btn" data-type="a_emporter" onclick="setTypeCommande('a_emporter')"><i class="fas fa-shopping-bag"></i> Emporter</button>
                <button class="type-btn" data-type="livraison" onclick="setTypeCommande('livraison')"><i class="fas fa-motorcycle"></i> Livraison</button>
            </div>

            <div class="recap-details">
                <div class="client-section">
                    <div class="client-search-wrapper">
                        <input type="text" id="clientSearch" placeholder="🔍 Rechercher un client..." oninput="searchClient()" autocomplete="off">
                        <div class="client-results" id="clientResults"></div>
                    </div>
                </div>
                <div class="client-selected" id="clientSelected">
                    <span id="clientName"></span>
                    <i class="fas fa-times" onclick="removeClient()"></i>
                </div>

                <div class="table-section" id="tableSection">
                    <div class="table-section-title"><i class="fas fa-chair"></i> Sélectionner une table</div>
                    <div id="tablesContainer"><span style="color:var(--text-muted);font-size:0.8rem;">Chargement...</span></div>
                </div>

                <div class="livraison-section" id="livraisonSection">
                    <div class="form-group"><label>Adresse de livraison *</label><textarea id="adresseLivraison" rows="2" placeholder="Adresse complète..."></textarea></div>
                    <div class="form-group"><label>Frais de livraison (Fc)</label><input type="number" id="fraisLivraison" value="1000" min="0" step="500" oninput="updateTotal()"></div>
                </div>
            </div>

            <div class="recap-articles" id="recapArticles">
                <div class="empty-cart"><i class="fas fa-shopping-cart"></i>
                    <p>Panier vide</p><small>Cliquez sur un plat pour l'ajouter</small>
                </div>
            </div>

            <div class="recap-footer">
                <div class="recap-total"><span>Total</span><strong id="totalCommande">0 Fc</strong></div>
                <button class="btn btn-primary" style="width:100%;" id="btnValider" onclick="validerCommande()" disabled>
                    <i class="fas fa-check-circle"></i> Valider la commande
                </button>
                <small style="display:block;text-align:center;margin-top:6px;color:var(--text-muted);">
                    <kbd style="background:var(--border);padding:1px 4px;border-radius:3px;font-size:0.7rem;">Ctrl+Entrée</kbd>
                </small>
            </div>
        </div>
    </div>

    <script>
        const APP = {
            panier: [],
            typeCommande: 'sur_place',
            tableId: null,
            clientId: null,
            menu: [],
            salles: [],
            currentCategorie: 'all',
            isMobile: window.innerWidth <= 768
        };

        window.addEventListener('resize', () => {
            APP.isMobile = window.innerWidth <= 768;
            if (!APP.isMobile) {
                document.getElementById('recapPanel').classList.remove('open');
                document.getElementById('mobileOverlay').classList.remove('active');
                document.body.style.overflow = '';
            }
        });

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
            }).format(a || 0);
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

        function toggleRecapMobile() {
            if (!APP.isMobile) return;
            const panel = document.getElementById('recapPanel');
            const overlay = document.getElementById('mobileOverlay');
            panel.classList.toggle('open');
            overlay.classList.toggle('active');
            document.body.style.overflow = panel.classList.contains('open') ? 'hidden' : '';
        }

        function closeRecapMobile() {
            document.getElementById('recapPanel').classList.remove('open');
            document.getElementById('mobileOverlay').classList.remove('active');
            document.body.style.overflow = '';
        }

        function openRecapMobile() {
            if (!APP.isMobile) return;
            document.getElementById('recapPanel').classList.add('open');
            document.getElementById('mobileOverlay').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function updateMobileBadge() {
            const total = APP.panier.reduce((s, a) => s + a.quantite, 0);
            const badge = document.getElementById('mobileCartBadge');
            badge.textContent = total;
            badge.style.display = total > 0 ? 'flex' : 'none';
        }

        async function apiCall(params) {
            try {
                const fd = new URLSearchParams();
                Object.entries(params).forEach(([k, v]) => fd.append(k, v));
                const r = await fetch('nouvelle-commande.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: fd
                });
                return await r.json();
            } catch (e) {
                console.error(e);
                return {
                    success: false,
                    message: 'Erreur de connexion'
                };
            }
        }

        async function loadMenu() {
            const r = await apiCall({
                action: 'getMenu'
            });
            if (r.success) {
                APP.menu = r.menu;
                renderCategories();
                renderPlats();
            }
        }

        async function loadTables() {
            const r = await apiCall({
                action: 'getTables'
            });
            if (r.success) {
                APP.salles = r.salles;
                renderTables();
            }
        }

        function renderCategories() {
            let h = '<div class="cat-tab active" data-cat="all" onclick="filterByCategorie(\'all\')"><i class="fas fa-th-large"></i> Tout</div>';
            APP.menu.forEach(m => h += `<div class="cat-tab" data-cat="${m.categorie.id}" onclick="filterByCategorie('${m.categorie.id}')">${escapeHtml(m.categorie.nom)}</div>`);
            document.getElementById('categoriesTabs').innerHTML = h;
        }

        function renderPlats() {
            let plats = [];
            if (APP.currentCategorie === 'all') APP.menu.forEach(m => plats = plats.concat(m.plats.map(p => ({
                ...p,
                cat_nom: m.categorie.nom
            }))));
            else {
                const cat = APP.menu.find(m => m.categorie.id == APP.currentCategorie);
                if (cat) plats = cat.plats.map(p => ({
                    ...p,
                    cat_nom: cat.categorie.nom
                }));
            }
            const s = document.getElementById('menuSearch').value.toLowerCase();
            if (s) plats = plats.filter(p => p.nom.toLowerCase().includes(s) || (p.description || '').toLowerCase().includes(s));
            const c = document.getElementById('platsGrid');
            if (plats.length === 0) {
                c.innerHTML = '<div style="text-align:center;padding:30px;color:var(--text-muted);grid-column:1/-1;"><i class="fas fa-search"></i><p style="margin-top:6px;">Aucun plat trouvé</p></div>';
                return;
            }
            c.innerHTML = plats.map(p => {
                const q = (APP.panier.find(a => a.plat_id == p.id) || {}).quantite || 0;
                return `<div class="plat-card ${q>0?'selected':''}" onclick="togglePlat(${p.id},'${escapeHtml(p.nom)}',${p.prix})">
                    ${p.populaire?'<div class="plat-badge"><i class="fas fa-star"></i> Pop</div>':''}
                    ${q>0?`<div class="plat-qty-badge">${q}</div>`:''}
                    <div class="plat-nom">${escapeHtml(p.nom)}</div>
                    <div class="plat-desc">${escapeHtml(p.description||'')}</div>
                    <div class="plat-footer"><span class="plat-prix">${formatMoney(p.prix)}</span><small style="color:var(--text-muted);font-size:0.65rem;">${escapeHtml(p.cat_nom)}</small></div>
                </div>`;
            }).join('');
        }

        function renderTables() {
            const c = document.getElementById('tablesContainer');
            if (APP.salles.length === 0) {
                c.innerHTML = '<span style="color:var(--text-muted);">Aucune table</span>';
                return;
            }
            c.innerHTML = APP.salles.map(s => `
                <div style="margin-bottom:10px;">
                    <div class="salle-name"><i class="fas fa-${s.type==='terrasse'?'sun':s.type==='privatif'?'lock':'door-open'}"></i> ${escapeHtml(s.nom)}</div>
                    <div class="table-grid">${s.tables.map(t=>`
                        <div class="table-btn ${t.statut==='occupee'?'occupee':''}${t.statut==='maintenance'?'maintenance':''}${APP.tableId==t.id?' active':''}"
                             onclick="${t.statut==='libre'||t.statut==='reservee'?`selectTable(${t.id})`:''}"
                             title="${escapeHtml(t.numero)} - ${t.capacite} pers.">${escapeHtml(t.numero)}</div>
                    `).join('')}</div>
                </div>`).join('');
        }

        function renderPanier() {
            const c = document.getElementById('recapArticles');
            const total = APP.panier.reduce((s, a) => s + a.quantite, 0);
            document.getElementById('nbArticles').textContent = total + ' article' + (total > 1 ? 's' : '');
            updateMobileBadge();
            if (APP.panier.length === 0) {
                c.innerHTML = '<div class="empty-cart"><i class="fas fa-shopping-cart"></i><p>Panier vide</p><small>Cliquez sur un plat pour l\'ajouter</small></div>';
            } else c.innerHTML = APP.panier.map((a, i) => `
                <div class="recap-item">
                    <div class="recap-item-info"><div class="recap-item-nom">${escapeHtml(a.nom)}</div><div class="recap-item-prix">${formatMoney(a.prix)}/u</div></div>
                    <div class="recap-item-qty"><button class="qty-btn" onclick="updateQty(${i},-1)">−</button><span class="qty-value">${a.quantite}</span><button class="qty-btn" onclick="updateQty(${i},1)">+</button></div>
                    <div class="recap-item-total">${formatMoney(a.prix*a.quantite)}</div>
                    <i class="fas fa-times-circle recap-item-remove" onclick="removeFromPanier(${i})"></i>
                </div>`).join('');
            updateTotal();
        }

        function updateTotal() {
            const st = APP.panier.reduce((s, a) => s + (a.prix * a.quantite), 0);
            const frais = APP.typeCommande === 'livraison' ? (parseInt(document.getElementById('fraisLivraison')?.value) || 0) : 0;
            document.getElementById('totalCommande').textContent = formatMoney(st + frais);
            document.getElementById('btnValider').disabled = APP.panier.length === 0;
        }

        function filterByCategorie(id) {
            APP.currentCategorie = id;
            document.querySelectorAll('.cat-tab').forEach(t => t.classList.toggle('active', t.dataset.cat == id));
            renderPlats();
        }

        function filterPlats() {
            renderPlats();
        }

        function togglePlat(id, nom, prix) {
            const e = APP.panier.find(a => a.plat_id == id);
            if (e) e.quantite++;
            else APP.panier.push({
                plat_id: id,
                nom,
                prix,
                quantite: 1
            });
            renderPanier();
            renderPlats();
            if (APP.isMobile && APP.panier.length === 1) openRecapMobile();
        }

        function updateQty(i, d) {
            APP.panier[i].quantite += d;
            if (APP.panier[i].quantite <= 0) APP.panier.splice(i, 1);
            renderPanier();
            renderPlats();
        }

        function removeFromPanier(i) {
            APP.panier.splice(i, 1);
            renderPanier();
            renderPlats();
        }

        function viderPanier() {
            if (APP.panier.length === 0) return;
            if (!confirm('Vider le panier ?')) return;
            APP.panier = [];
            renderPanier();
            renderPlats();
            showToast('info', 'Panier vidé');
        }

        function setTypeCommande(t) {
            APP.typeCommande = t;
            document.querySelectorAll('.type-btn').forEach(b => b.classList.toggle('active', b.dataset.type === t));
            document.getElementById('tableSection').style.display = t === 'sur_place' ? 'block' : 'none';
            document.getElementById('livraisonSection').style.display = t === 'livraison' ? 'block' : 'none';
            updateTotal();
        }

        function selectTable(id) {
            APP.tableId = (APP.tableId === id) ? null : id;
            renderTables();
        }

        let searchTimeout;
        async function searchClient() {
            clearTimeout(searchTimeout);
            const input = document.getElementById('clientSearch');
            const term = input.value.trim();
            const results = document.getElementById('clientResults');
            if (term.length < 2) {
                results.classList.remove('active');
                return;
            }
            searchTimeout = setTimeout(async () => {
                const r = await apiCall({
                    action: 'searchClient',
                    term
                });
                if (!r.success) return;
                let html = '';
                if (r.clients.length > 0) {
                    html += r.clients.map(c => `
                        <div class="client-result-item" onclick="selectClient(${c.id},'${escapeHtml(c.nom_complet)}','${escapeHtml(c.telephone)}')">
                            <div><strong>${escapeHtml(c.nom_complet)}</strong><small>${escapeHtml(c.telephone)}</small></div>
                            ${c.statut==='vip'?'<span style="color:var(--vip);">👑</span>':''}
                        </div>`).join('');
                }
                if (r.show_add_button || r.clients.length === 0) {
                    const phoneHint = r.is_phone ? term : '';
                    html += `<div class="client-add-btn" onclick="openNewClientModal('${escapeHtml(phoneHint||term)}','${escapeHtml(!r.is_phone?term:'')}')"><i class="fas fa-user-plus"></i><span>Ajouter comme nouveau client</span></div>`;
                }
                results.innerHTML = html;
                results.classList.add('active');
            }, 300);
        }

        function selectClient(id, nom, tel) {
            APP.clientId = id;
            document.getElementById('clientSearch').value = '';
            document.getElementById('clientResults').classList.remove('active');
            document.getElementById('clientSelected').style.display = 'block';
            document.getElementById('clientName').innerHTML = `<strong>${escapeHtml(nom)}</strong> · ${escapeHtml(tel)}`;
        }

        function removeClient() {
            APP.clientId = null;
            document.getElementById('clientSelected').style.display = 'none';
        }

        function openNewClientModal(phoneHint, nameHint) {
            document.getElementById('newClientTel').value = phoneHint || '';
            document.getElementById('newClientNom').value = nameHint || '';
            document.getElementById('newClientEmail').value = '';
            document.getElementById('newClientModal').classList.add('active');
            document.getElementById('clientResults').classList.remove('active');
            setTimeout(() => document.getElementById('newClientNom').focus(), 300);
        }

        function closeNewClientModal() {
            document.getElementById('newClientModal').classList.remove('active');
        }

        async function createNewClient(event) {
            event.preventDefault();
            const nom = document.getElementById('newClientNom').value.trim();
            const tel = document.getElementById('newClientTel').value.trim();
            const email = document.getElementById('newClientEmail').value.trim();
            if (!nom || !tel) {
                showToast('error', 'Nom et téléphone requis');
                return;
            }
            const btn = event.target.querySelector('button[type="submit"]');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            const r = await apiCall({
                action: 'createClient',
                data: JSON.stringify({
                    nom_complet: nom,
                    telephone: tel,
                    email
                })
            });
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-user-plus"></i> Créer';
            if (r.success && r.client) {
                closeNewClientModal();
                selectClient(r.client.id, r.client.nom_complet, r.client.telephone);
                showToast('success', r.message);
            } else showToast('error', r.message || 'Erreur');
        }

        async function validerCommande() {
            if (APP.panier.length === 0) {
                showToast('error', 'Panier vide');
                return;
            }
            if (APP.typeCommande === 'sur_place' && !APP.tableId) {
                showToast('error', 'Sélectionnez une table');
                return;
            }
            if (APP.typeCommande === 'livraison' && !document.getElementById('adresseLivraison').value.trim()) {
                showToast('error', 'Adresse requise');
                return;
            }
            const btn = document.getElementById('btnValider');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Création...';
            const params = {
                action: 'create_commande',
                client_id: APP.clientId || '',
                table_id: APP.tableId || '',
                type_commande: APP.typeCommande,
                articles: JSON.stringify(APP.panier)
            };
            if (APP.typeCommande === 'livraison') {
                params.adresse_livraison = document.getElementById('adresseLivraison').value.trim();
                params.frais_livraison = document.getElementById('fraisLivraison').value || '0';
            }
            const r = await apiCall(params);
            if (r.success) {
                showToast('success', r.message);
                setTimeout(() => window.location.href = 'commandes.php', 1000);
            } else {
                showToast('error', r.message || 'Erreur');
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-check-circle"></i> Valider la commande';
            }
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
            await Promise.all([loadMenu(), loadTables()]);
            document.addEventListener('click', e => {
                if (!e.target.closest('#clientSearch') && !e.target.closest('#clientResults')) document.getElementById('clientResults').classList.remove('active');
            });
            document.getElementById('newClientModal').addEventListener('click', e => {
                if (e.target === e.currentTarget) closeNewClientModal();
            });
            document.addEventListener('keydown', e => {
                if (e.key === 'Escape') {
                    closeNewClientModal();
                    document.getElementById('clientResults').classList.remove('active');
                    if (APP.isMobile) closeRecapMobile();
                }
                if (e.ctrlKey && e.key === 'Enter') {
                    e.preventDefault();
                    validerCommande();
                }
            });
            document.getElementById('fraisLivraison')?.addEventListener('input', updateTotal);
            let touchStartX = 0;
            document.getElementById('recapPanel').addEventListener('touchstart', e => {
                touchStartX = e.touches[0].clientX;
            });
            document.getElementById('recapPanel').addEventListener('touchend', e => {
                if (e.changedTouches[0].clientX - touchStartX > 80) closeRecapMobile();
            });
        });
    </script>
</body>

</html>