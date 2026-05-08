<?php
/**
 * ============================================
 * TRAITEMENT DES FORMULAIRES COMMANDES
 * ============================================
 * Actions POST pour la gestion des commandes
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../models/select/select-commandes.php';

// Démarrer la session si nécessaire
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    return;
}

$action = $_POST['action'] ?? '';

switch ($action) {
    
    // ============================================
    // CRÉATION D'UNE COMMANDE
    // ============================================
    case 'create_commande':
        // Debug: Log des données reçues
        error_log('=== DEBUG CREATE_COMMANDE ===');
        error_log('REQUEST_METHOD: ' . $_SERVER['REQUEST_METHOD']);
        error_log('CONTENT_TYPE: ' . ($_SERVER['CONTENT_TYPE'] ?? 'not set'));
        error_log('HTTP_X_REQUESTED_WITH: ' . ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? 'not set'));
        error_log('POST data: ' . print_r($_POST, true));
        error_log('RAW INPUT: ' . file_get_contents('php://input'));
        
        // Si $_POST est vide, essayer de parser manuellement
        if (empty($_POST) && !empty(file_get_contents('php://input'))) {
            parse_str(file_get_contents('php://input'), $_POST);
            error_log('PARSED POST data: ' . print_r($_POST, true));
        }
        
        $client_id = !empty($_POST['client_id']) ? (int)$_POST['client_id'] : null;
        $table_id = !empty($_POST['table_id']) ? (int)$_POST['table_id'] : null;
        $type_commande = $_POST['type_commande'] ?? 'sur_place';
        $articles_raw = $_POST['articles'] ?? '';
        error_log('ARTICLES RAW: ' . $articles_raw);
        $articles = json_decode($articles_raw, true);
        $serveur_id = $_SESSION['user_id'] ?? null;
        
        error_log('Parsed data: client_id=' . $client_id . ', table_id=' . $table_id . ', type=' . $type_commande . ', articles=' . count($articles) . ', serveur_id=' . $serveur_id);
        error_log('Session data: ' . print_r($_SESSION, true));
        
        // Vérifier si c'est une requête AJAX
        $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';
        
        // Vérifier si le JSON est valide
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log('JSON decode error: ' . json_last_error_msg());
            $message = 'Erreur dans les données des articles';
            if ($isAjax) {
                echo json_encode(['success' => false, 'message' => $message]);
            } else {
                toastError($message);
            }
            break;
        }
        
        // Vérifier si l'utilisateur est connecté
        if (!$serveur_id) {
            $message = 'Vous devez être connecté pour créer une commande';
            if ($isAjax) {
                echo json_encode(['success' => false, 'message' => $message]);
            } else {
                toastError($message);
            }
            break;
        }
        
        // Validation
        if (empty($articles)) {
            $message = 'Au moins un article est requis';
            if ($isAjax) {
                echo json_encode(['success' => false, 'message' => $message]);
            } else {
                toastError($message);
            }
            break;
        }
        
        if ($type_commande === 'sur_place' && !$table_id) {
            $message = 'Une table est requise pour une commande sur place';
            if ($isAjax) {
                echo json_encode(['success' => false, 'message' => $message]);
            } else {
                toastError($message);
            }
            break;
        }
        
        try {
            $pdo->beginTransaction();
            
            // Générer le numéro de commande
            $numero = generateNumeroCommande();
            
            // Calculer le montant total et récupérer les prix
            $montant_total = 0;
            $prix_cache = [];
            foreach ($articles as $article) {
                $plat_id = $article['plat_id'];
                
                // Récupérer le prix si pas encore en cache
                if (!isset($prix_cache[$plat_id])) {
                    $stmt = $pdo->prepare("SELECT prix FROM plats WHERE id = :id AND `delete` = 0");
                    $stmt->execute([':id' => $plat_id]);
                    $plat = $stmt->fetch();
                    
                    if (!$plat) {
                        throw new Exception("Plat ID {$plat_id} non trouvé");
                    }
                    
                    $prix_cache[$plat_id] = $plat['prix'];
                }
                
                $montant_total += $prix_cache[$plat_id] * ($article['quantite'] ?? 1);
            }
            
            // Créer la commande
            $stmt = $pdo->prepare("
                INSERT INTO commandes (numero_commande, client_id, table_id, statut, montant_total, cree_par, date_commande) 
                VALUES (:numero, :client_id, :table_id, 'en_attente', :montant, :cree_par, NOW())
            ");
            $stmt->execute([
                ':numero' => $numero,
                ':client_id' => $client_id,
                ':table_id' => $table_id,
                ':montant' => $montant_total,
                ':cree_par' => $serveur_id
            ]);
            
            $commande_id = $pdo->lastInsertId();
            
            // Ajouter les détails
            foreach ($articles as $article) {
                $plat_id = $article['plat_id'];
                
                $stmt = $pdo->prepare("
                    INSERT INTO details_commandes (commande_id, plat_id, quantite, prix_unitaire, type_commande) 
                    VALUES (:commande_id, :plat_id, :quantite, :prix, :type_commande)
                ");
                $stmt->execute([
                    ':commande_id' => $commande_id,
                    ':plat_id' => $plat_id,
                    ':quantite' => $article['quantite'] ?? 1,
                    ':prix' => $prix_cache[$plat_id],
                    ':type_commande' => $type_commande
                ]);
            }
            
            // Mettre à jour le statut de la table
            if ($table_id) {
                $stmt = $pdo->prepare("UPDATE tables SET statut = 'occupee' WHERE id = :id");
                $stmt->execute([':id' => $table_id]);
            }
            
            // Si livraison, créer l'entrée livraison
            if ($type_commande === 'livraison' && !empty($_POST['adresse_livraison'])) {
                $stmt = $pdo->prepare("
                    INSERT INTO livraisons (commande_id, adresse_livraison, frais_livraison, statut) 
                    VALUES (:commande_id, :adresse, :frais, 'en_attente')
                ");
                $stmt->execute([
                    ':commande_id' => $commande_id,
                    ':adresse' => $_POST['adresse_livraison'],
                    ':frais' => (float)($_POST['frais_livraison'] ?? 0)
                ]);
                
                // Ajouter les frais au montant total
                if (!empty($_POST['frais_livraison'])) {
                    $stmt = $pdo->prepare("UPDATE commandes SET montant_total = montant_total + :frais WHERE id = :id");
                    $stmt->execute([':frais' => (float)$_POST['frais_livraison'], ':id' => $commande_id]);
                }
            }
            
            $pdo->commit();
            
            // Vérifier si c'est une requête AJAX
            $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';
            
            if ($isAjax) {
                echo json_encode([
                    'success' => true, 
                    'message' => 'Commande ' . $numero . ' créée avec succès',
                    'commande_id' => $commande_id,
                    'numero' => $numero
                ]);
            } else {
                $_SESSION['last_commande_id'] = $commande_id;
                toastSuccess('Commande ' . $numero . ' créée avec succès');
            }
            
        } catch (Exception $e) {
            $pdo->rollBack();
            
            // Vérifier si c'est une requête AJAX
            $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';
            
            if ($isAjax) {
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            } else {
                toastError('Erreur lors de la création : ' . $e->getMessage());
            }
        }
        break;
        
    // ============================================
    // MISE À JOUR DU STATUT
    // ============================================
    case 'change_statut':
        $id = (int)($_POST['id'] ?? 0);
        $statut = $_POST['statut'] ?? '';
        
        $allowed_statuts = ['en_attente', 'confirmee', 'prete', 'servie', 'en_livraison', 'livree', 'annulee', 'payee'];
        
        if (!$id || !in_array($statut, $allowed_statuts)) {
            toastError('Paramètres invalides');
            break;
        }
        
        try {
            $pdo->beginTransaction();
            
            // Récupérer la commande actuelle
            $stmt = $pdo->prepare("SELECT * FROM commandes WHERE id = :id AND `delete` = 0");
            $stmt->execute([':id' => $id]);
            $commande = $stmt->fetch();
            
            if (!$commande) {
                toastError('Commande non trouvée');
                $pdo->rollBack();
                break;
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
                    
                    // Mettre à jour la date de dernière visite du client
                    if ($commande['client_id']) {
                        $stmt = $pdo->prepare("UPDATE clients SET date_derniere_visite = NOW() WHERE id = :id");
                        $stmt->execute([':id' => $commande['client_id']]);
                    }
                    break;
                    
                case 'en_livraison':
                    // Mettre à jour la livraison
                    $stmt = $pdo->prepare("UPDATE livraisons SET statut = 'en_cours', date_debut_livraison = NOW() WHERE commande_id = :id");
                    $stmt->execute([':id' => $id]);
                    break;
                    
                case 'livree':
                    // Finaliser la livraison
                    $stmt = $pdo->prepare("UPDATE livraisons SET statut = 'livree', date_fin_livraison = NOW() WHERE commande_id = :id");
                    $stmt->execute([':id' => $id]);
                    break;
                    
                case 'annulee':
                    // Libérer la table
                    if ($commande['table_id']) {
                        $stmt = $pdo->prepare("UPDATE tables SET statut = 'libre' WHERE id = :id");
                        $stmt->execute([':id' => $commande['table_id']]);
                    }
                    
                    // Annuler la livraison si existante
                    $stmt = $pdo->prepare("UPDATE livraisons SET statut = 'annulee' WHERE commande_id = :id");
                    $stmt->execute([':id' => $id]);
                    break;
            }
            
            $pdo->commit();
            
            $statuts_labels = [
                'en_attente' => 'En attente',
                'confirmee' => 'Confirmée', 
                'prete' => 'Prête',
                'servie' => 'Servie',
                'en_livraison' => 'En livraison',
                'livree' => 'Livrée',
                'annulee' => 'Annulée',
                'payee' => 'Payée'
            ];
            
            toastSuccess('Statut changé en : ' . ($statuts_labels[$statut] ?? $statut));
            
        } catch (Exception $e) {
            $pdo->rollBack();
            toastError('Erreur : ' . $e->getMessage());
        }
        break;
        
    // ============================================
    // AJOUT D'ARTICLES À UNE COMMANDE
    // ============================================
    case 'add_articles':
        $commande_id = (int)($_POST['commande_id'] ?? 0);
        $articles = json_decode($_POST['articles'] ?? '[]', true);
        
        if (!$commande_id || empty($articles)) {
            toastError('Commande et articles requis');
            break;
        }
        
        try {
            $pdo->beginTransaction();
            
            $montant_ajoute = 0;
            
            foreach ($articles as $article) {
                $stmt = $pdo->prepare("SELECT prix FROM plats WHERE id = :id AND `delete` = 0");
                $stmt->execute([':id' => $article['plat_id']]);
                $plat = $stmt->fetch();
                
                if (!$plat) continue;
                
                $stmt = $pdo->prepare("
                    INSERT INTO details_commandes (commande_id, plat_id, quantite, prix_unitaire, type_commande) 
                    VALUES (:commande_id, :plat_id, :quantite, :prix, :type)
                ");
                $stmt->execute([
                    ':commande_id' => $commande_id,
                    ':plat_id' => $article['plat_id'],
                    ':quantite' => $article['quantite'] ?? 1,
                    ':prix' => $plat['prix'],
                    ':type' => $_POST['type_commande'] ?? 'sur_place'
                ]);
                
                $montant_ajoute += $plat['prix'] * ($article['quantite'] ?? 1);
            }
            
            // Mettre à jour le montant total
            $stmt = $pdo->prepare("UPDATE commandes SET montant_total = montant_total + :montant WHERE id = :id");
            $stmt->execute([':montant' => $montant_ajoute, ':id' => $commande_id]);
            
            $pdo->commit();
            toastSuccess('Articles ajoutés avec succès');
            
        } catch (Exception $e) {
            $pdo->rollBack();
            toastError('Erreur : ' . $e->getMessage());
        }
        break;
        
    // ============================================
    // RETIRER UN ARTICLE
    // ============================================
    case 'remove_article':
        $detail_id = (int)($_POST['detail_id'] ?? 0);
        
        if (!$detail_id) {
            toastError('ID article requis');
            break;
        }
        
        try {
            $pdo->beginTransaction();
            
            // Récupérer le détail
            $stmt = $pdo->prepare("SELECT * FROM details_commandes WHERE id = :id AND `delete` = 0");
            $stmt->execute([':id' => $detail_id]);
            $detail = $stmt->fetch();
            
            if (!$detail) {
                toastError('Article non trouvé');
                $pdo->rollBack();
                break;
            }
            
            // Soft delete
            $stmt = $pdo->prepare("UPDATE details_commandes SET `delete` = 1 WHERE id = :id");
            $stmt->execute([':id' => $detail_id]);
            
            // Mettre à jour le montant
            $montant = $detail['prix_unitaire'] * $detail['quantite'];
            $stmt = $pdo->prepare("UPDATE commandes SET montant_total = montant_total - :montant WHERE id = :id");
            $stmt->execute([':montant' => $montant, ':id' => $detail['commande_id']]);
            
            $pdo->commit();
            toastSuccess('Article retiré');
            
        } catch (Exception $e) {
            $pdo->rollBack();
            toastError('Erreur : ' . $e->getMessage());
        }
        break;
        
    // ============================================
    // ENREGISTRER UN PAIEMENT
    // ============================================
    case 'add_paiement':
        $commande_id = (int)($_POST['commande_id'] ?? 0);
        $montant = (float)($_POST['montant'] ?? 0);
        $mode_paiement = $_POST['mode_paiement'] ?? 'especes';
        
        if (!$commande_id || $montant <= 0) {
            toastError('Commande et montant valide requis');
            break;
        }
        
        try {
            $pdo->beginTransaction();
            
            // Vérifier le reste à payer
            $stmt = $pdo->prepare("
                SELECT c.montant_total, 
                       COALESCE(SUM(p.montant), 0) as total_paye
                FROM commandes c
                LEFT JOIN paiements_commandes p ON c.id = p.commande_id AND p.`delete` = 0
                WHERE c.id = :id
                GROUP BY c.id
            ");
            $stmt->execute([':id' => $commande_id]);
            $result = $stmt->fetch();
            
            if (!$result) {
                toastError('Commande non trouvée');
                $pdo->rollBack();
                break;
            }
            
            $reste = $result['montant_total'] - $result['total_paye'];
            
            if ($montant > $reste) {
                toastError('Le montant dépasse le reste à payer (' . formatMoney($reste) . ')');
                $pdo->rollBack();
                break;
            }
            
            // Enregistrer le paiement
            $stmt = $pdo->prepare("
                INSERT INTO paiements_commandes (commande_id, montant, mode_paiement) 
                VALUES (:commande_id, :montant, :mode)
            ");
            $stmt->execute([
                ':commande_id' => $commande_id,
                ':montant' => $montant,
                ':mode' => $mode_paiement
            ]);
            
            // Ajouter à la caisse (recette)
            $stmt = $pdo->prepare("
                INSERT INTO caisses_transactions (type, libelle, montant, employe_id) 
                VALUES ('recette', :libelle, :montant, :employe_id)
            ");
            $stmt->execute([
                ':libelle' => 'Paiement commande #' . $commande_id,
                ':montant' => $montant,
                ':employe_id' => $_SESSION['employe_id'] ?? null
            ]);
            
            // Si payé totalement, changer le statut
            $nouveau_total_paye = (float)$result['total_paye'] + $montant;
            if ($nouveau_total_paye >= $result['montant_total']) {
                $stmt = $pdo->prepare("UPDATE commandes SET statut = 'payee' WHERE id = :id");
                $stmt->execute([':id' => $commande_id]);
                
                // Libérer la table
                $stmt = $pdo->prepare("
                    UPDATE tables t 
                    JOIN commandes c ON t.id = c.table_id 
                    SET t.statut = 'libre' 
                    WHERE c.id = :id
                ");
                $stmt->execute([':id' => $commande_id]);
            }
            
            $pdo->commit();
            toastSuccess('Paiement de ' . formatMoney($montant) . ' enregistré');
            
        } catch (Exception $e) {
            $pdo->rollBack();
            toastError('Erreur : ' . $e->getMessage());
        }
        break;
        
    // ============================================
    // ANNULER UNE COMMANDE
    // ============================================
    case 'annuler_commande':
        $id = (int)($_POST['id'] ?? 0);
        $motif = trim($_POST['motif'] ?? '');
        
        if (!$id) {
            toastError('ID commande requis');
            break;
        }
        
        try {
            $pdo->beginTransaction();
            
            // Mettre à jour le statut
            $stmt = $pdo->prepare("UPDATE commandes SET statut = 'annulee' WHERE id = :id");
            $stmt->execute([':id' => $id]);
            
            // Libérer la table
            $stmt = $pdo->prepare("
                UPDATE tables t 
                JOIN commandes c ON t.id = c.table_id 
                SET t.statut = 'libre' 
                WHERE c.id = :id
            ");
            $stmt->execute([':id' => $id]);
            
            // Annuler la livraison
            $stmt = $pdo->prepare("UPDATE livraisons SET statut = 'annulee' WHERE commande_id = :id");
            $stmt->execute([':id' => $id]);
            
            $pdo->commit();
            toastSuccess('Commande annulée' . ($motif ? ' : ' . $motif : ''));
            
        } catch (Exception $e) {
            $pdo->rollBack();
            toastError('Erreur : ' . $e->getMessage());
        }
        break;
        
    // ============================================
    // SUPPRIMER UNE COMMANDE (Soft Delete)
    // ============================================
    case 'delete_commande':
        $id = (int)($_POST['id'] ?? 0);
        
        if (!$id) {
            toastError('ID commande requis');
            break;
        }
        
        try {
            $pdo->beginTransaction();
            
            // Vérifier le statut
            $stmt = $pdo->prepare("SELECT statut FROM commandes WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $statut = $stmt->fetchColumn();
            
            if (in_array($statut, ['payee', 'en_livraison'])) {
                toastError('Impossible de supprimer une commande payée ou en livraison');
                $pdo->rollBack();
                break;
            }
            
            // Soft delete
            $stmt = $pdo->prepare("UPDATE commandes SET `delete` = 1 WHERE id = :id");
            $stmt->execute([':id' => $id]);
            
            // Soft delete des détails
            $stmt = $pdo->prepare("UPDATE details_commandes SET `delete` = 1 WHERE commande_id = :id");
            $stmt->execute([':id' => $id]);
            
            // Libérer la table
            $stmt = $pdo->prepare("
                UPDATE tables t 
                JOIN commandes c ON t.id = c.table_id 
                SET t.statut = 'libre' 
                WHERE c.id = :id
            ");
            $stmt->execute([':id' => $id]);
            
            $pdo->commit();
            toastSuccess('Commande supprimée');
            
        } catch (Exception $e) {
            $pdo->rollBack();
            toastError('Erreur : ' . $e->getMessage());
        }
        break;
        
    default:
        break;
}