<?php
/**
 * ============================================
 * API PUBLIQUE - COMMANDES CLIENTS
 * ============================================
 * Accessible sans authentification
 * Le prix exact du plat en BDD est le prix facturé
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        
        // ============================================
        // RECHERCHER OU CRÉER UN CLIENT
        // ============================================
        case 'findOrCreateClient':
            $nom_complet = trim($_POST['nom_complet'] ?? '');
            $telephone = trim($_POST['telephone'] ?? '');
            
            if (empty($nom_complet) || empty($telephone)) {
                echo json_encode(['success' => false, 'message' => 'Nom et téléphone requis']);
                exit;
            }
            
            $stmt = $pdo->prepare("SELECT id, nom_complet, telephone, email, statut FROM clients WHERE telephone = :tel AND `delete` = 0 LIMIT 1");
            $stmt->execute([':tel' => $telephone]);
            $client = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($client) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Client existant',
                    'client' => $client,
                    'is_new' => false
                ]);
                exit;
            }
            
            $stmt = $pdo->prepare("INSERT INTO clients (nom_complet, telephone, mot_de_passe, statut) VALUES (:nom, :tel, :mdp, 'actif')");
            $stmt->execute([
                ':nom' => $nom_complet,
                ':tel' => $telephone,
                ':mdp' => password_hash($telephone, PASSWORD_DEFAULT)
            ]);
            
            $client_id = $pdo->lastInsertId();
            
            echo json_encode([
                'success' => true,
                'message' => 'Nouveau client créé',
                'client' => ['id' => $client_id, 'nom_complet' => $nom_complet, 'telephone' => $telephone, 'statut' => 'actif'],
                'is_new' => true
            ]);
            break;
            
        // ============================================
        // CRÉER UNE COMMANDE
        // ============================================
        case 'createCommande':
            $client_id = !empty($_POST['client_id']) ? (int)$_POST['client_id'] : null;
            $type_commande = $_POST['type_commande'] ?? 'sur_place';
            $articles = json_decode($_POST['articles'] ?? '[]', true);
            $adresse_livraison = trim($_POST['adresse_livraison'] ?? '');
            
            // Validation
            if (empty($articles) || !is_array($articles)) {
                echo json_encode(['success' => false, 'message' => 'Au moins un article est requis']);
                exit;
            }
            
            if (!$client_id) {
                echo json_encode(['success' => false, 'message' => 'Client requis']);
                exit;
            }
            
            if ($type_commande === 'livraison' && empty($adresse_livraison)) {
                echo json_encode(['success' => false, 'message' => 'Adresse de livraison requise']);
                exit;
            }
            
            try {
                $pdo->beginTransaction();
                
                // Générer le numéro de commande
                $stmt = $pdo->query("SELECT COUNT(*) FROM commandes WHERE DATE(date_commande) = CURDATE()");
                $count = (int)$stmt->fetchColumn() + 1;
                $numero = 'VIVA-' . date('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
                
                // Vérifier l'unicité
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM commandes WHERE numero_commande = :num");
                $stmt->execute([':num' => $numero]);
                while ($stmt->fetchColumn() > 0) {
                    $count++;
                    $numero = 'VIVA-' . date('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
                    $stmt->execute([':num' => $numero]);
                }
                
                // ============================================
                // CALCUL DU MONTANT EXACT DEPUIS LA BDD
                // ============================================
                $montant_total = 0;
                $details = [];
                
                foreach ($articles as $article) {
                    $plat_id = (int)($article['plat_id'] ?? 0);
                    $quantite = max(1, (int)($article['quantite'] ?? 1));
                    
                    // Récupérer le prix EXACT depuis la BDD
                    $stmt = $pdo->prepare("SELECT id, nom, prix FROM plats WHERE id = :id AND `delete` = 0");
                    $stmt->execute([':id' => $plat_id]);
                    $plat = $stmt->fetch();
                    
                    if (!$plat) {
                        $pdo->rollBack();
                        echo json_encode(['success' => false, 'message' => 'Plat #' . $plat_id . ' non trouvé']);
                        exit;
                    }
                    
                    $prix_unitaire = (float)$plat['prix'];
                    $total_ligne = $prix_unitaire * $quantite;
                    
                    $details[] = [
                        'plat_id' => $plat['id'],
                        'prix_unitaire' => $prix_unitaire,
                        'quantite' => $quantite
                    ];
                    
                    $montant_total += $total_ligne;
                }
                
                // PAS DE FRAIS DE LIVRAISON AJOUTÉS
                
                // Créer la commande avec le montant exact
                $cree_par = ($type_commande === 'sur_place') ? 'serveur' : 'client';
                
                $stmt = $pdo->prepare("
                    INSERT INTO commandes (numero_commande, client_id, statut, montant_total, cree_par, date_commande) 
                    VALUES (:numero, :client_id, 'en_attente', :montant, :cree_par, NOW())
                ");
                $stmt->execute([
                    ':numero' => $numero,
                    ':client_id' => $client_id,
                    ':montant' => $montant_total,
                    ':cree_par' => $cree_par
                ]);
                
                $commande_id = $pdo->lastInsertId();
                
                // Insérer les détails
                foreach ($details as $detail) {
                    $stmt = $pdo->prepare("
                        INSERT INTO details_commandes (commande_id, plat_id, quantite, prix_unitaire, type_commande) 
                        VALUES (:commande_id, :plat_id, :quantite, :prix, :type_commande)
                    ");
                    $stmt->execute([
                        ':commande_id' => $commande_id,
                        ':plat_id' => $detail['plat_id'],
                        ':quantite' => $detail['quantite'],
                        ':prix' => $detail['prix_unitaire'],
                        ':type_commande' => $type_commande
                    ]);
                }
                
                // Créer la livraison si nécessaire
                if ($type_commande === 'livraison') {
                    $stmt = $pdo->prepare("
                        INSERT INTO livraisons (commande_id, adresse_livraison, frais_livraison, statut) 
                        VALUES (:commande_id, :adresse, 0, 'en_attente')
                    ");
                    $stmt->execute([
                        ':commande_id' => $commande_id,
                        ':adresse' => $adresse_livraison
                    ]);
                }
                
                // Mettre à jour le client
                if ($client_id) {
                    $stmt = $pdo->prepare("UPDATE clients SET date_derniere_visite = NOW() WHERE id = :id");
                    $stmt->execute([':id' => $client_id]);
                }
                
                $pdo->commit();
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Commande ' . $numero . ' créée avec succès !',
                    'commande_id' => $commande_id,
                    'numero' => $numero,
                    'montant' => $montant_total
                ]);
                
            } catch (Exception $e) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => 'Erreur : ' . $e->getMessage()]);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Action non reconnue']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur serveur : ' . $e->getMessage()]);
}