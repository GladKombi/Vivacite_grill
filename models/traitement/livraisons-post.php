<?php
/**
 * ============================================
 * TRAITEMENT DES FORMULAIRES LIVRAISONS
 * ============================================
 * Actions POST pour la gestion des livraisons
 * Utilisé par : livraisons.php (fallback non-AJAX)
 */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

$action = $_POST['action'] ?? '';

switch ($action) {
    
    // ============================================
    // CHANGER LE STATUT D'UNE LIVRAISON
    // ============================================
    case 'change_statut':
        $id = (int)($_POST['id'] ?? 0);
        $statut = $_POST['statut'] ?? '';
        $allowed = ['en_attente', 'assignee', 'recuperee', 'en_cours', 'livree', 'annulee'];
        
        if (!$id || !in_array($statut, $allowed)) {
            $_SESSION['toast_error'] = 'Paramètres invalides';
            break;
        }
        
        try {
            $pdo->beginTransaction();
            
            // Récupérer la livraison
            $stmt = $pdo->prepare("SELECT id, commande_id, poste_id FROM livraisons WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $livraison = $stmt->fetch();
            
            if (!$livraison) {
                $pdo->rollBack();
                $_SESSION['toast_error'] = 'Livraison non trouvée';
                break;
            }
            
            // Vérifier qu'un livreur est assigné pour certains statuts
            if (in_array($statut, ['recuperee', 'en_cours', 'livree']) && !$livraison['poste_id']) {
                $pdo->rollBack();
                $_SESSION['toast_error'] = 'Veuillez d\'abord assigner un livreur';
                break;
            }
            
            // Mettre à jour le statut de la livraison
            $stmt = $pdo->prepare("UPDATE livraisons SET statut = :statut WHERE id = :id");
            $stmt->execute([':statut' => $statut, ':id' => $id]);
            
            // Actions selon le nouveau statut
            switch ($statut) {
                case 'recuperee':
                    // Mettre la date de début
                    $stmt = $pdo->prepare("UPDATE livraisons SET date_debut_livraison = NOW() WHERE id = :id AND date_debut_livraison IS NULL");
                    $stmt->execute([':id' => $id]);
                    // Commande en livraison
                    $stmt = $pdo->prepare("UPDATE commandes SET statut = 'en_livraison' WHERE id = :id");
                    $stmt->execute([':id' => $livraison['commande_id']]);
                    break;
                    
                case 'en_cours':
                    // Mettre la date de début si pas déjà fait
                    $stmt = $pdo->prepare("UPDATE livraisons SET date_debut_livraison = NOW() WHERE id = :id AND date_debut_livraison IS NULL");
                    $stmt->execute([':id' => $id]);
                    // Commande en livraison
                    $stmt = $pdo->prepare("UPDATE commandes SET statut = 'en_livraison' WHERE id = :id");
                    $stmt->execute([':id' => $livraison['commande_id']]);
                    break;
                    
                case 'livree':
                    // Mettre la date de fin
                    $stmt = $pdo->prepare("UPDATE livraisons SET date_fin_livraison = NOW() WHERE id = :id");
                    $stmt->execute([':id' => $id]);
                    // Commande livrée
                    $stmt = $pdo->prepare("UPDATE commandes SET statut = 'livree' WHERE id = :id");
                    $stmt->execute([':id' => $livraison['commande_id']]);
                    break;
                    
                case 'annulee':
                    // Remettre la commande en attente
                    $stmt = $pdo->prepare("UPDATE commandes SET statut = 'en_attente' WHERE id = :id");
                    $stmt->execute([':id' => $livraison['commande_id']]);
                    break;
            }
            
            $pdo->commit();
            
            $labels = [
                'en_attente' => 'En attente',
                'assignee' => 'Assignée',
                'recuperee' => 'Récupérée',
                'en_cours' => 'En cours',
                'livree' => 'Livrée',
                'annulee' => 'Annulée'
            ];
            $_SESSION['toast_success'] = 'Statut changé en : ' . ($labels[$statut] ?? $statut);
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['toast_error'] = 'Erreur : ' . $e->getMessage();
        }
        break;
        
    // ============================================
    // ASSIGNER UN LIVREUR À UNE LIVRAISON
    // ============================================
    case 'assigner_livreur':
        $livraison_id = (int)($_POST['id'] ?? 0);
        $livreur_id = (int)($_POST['livreur_id'] ?? 0);
        
        if (!$livraison_id || !$livreur_id) {
            $_SESSION['toast_error'] = 'Livraison et livreur requis';
            break;
        }
        
        try {
            $pdo->beginTransaction();
            
            // Étape 1 : Vérifier que la livraison existe et est en attente
            $stmt = $pdo->prepare("SELECT id, statut, commande_id, poste_id FROM livraisons WHERE id = :id");
            $stmt->execute([':id' => $livraison_id]);
            $livraison = $stmt->fetch();
            
            if (!$livraison) {
                $pdo->rollBack();
                $_SESSION['toast_error'] = 'Livraison #' . $livraison_id . ' non trouvée';
                break;
            }
            
            if ($livraison['statut'] !== 'en_attente') {
                $pdo->rollBack();
                $_SESSION['toast_error'] = 'Seules les livraisons en attente peuvent être assignées (actuel : ' . $livraison['statut'] . ')';
                break;
            }
            
            // Étape 2 : Trouver ou créer le poste "Livreur"
            $stmt = $pdo->query("SELECT id FROM postes WHERE nom_poste LIKE '%livreur%' AND `delete` = 0 LIMIT 1");
            $poste_id = $stmt->fetchColumn();
            
            if (!$poste_id) {
                // Créer le poste livreur s'il n'existe pas
                $stmt = $pdo->prepare("INSERT INTO postes (nom_poste, description) VALUES ('Livreur/Livreuse', 'Livraison des commandes aux clients')");
                $stmt->execute();
                $poste_id = $pdo->lastInsertId();
            }
            
            // Étape 3 : Vérifier que l'employé existe
            $stmt = $pdo->prepare("SELECT id, nom, prenom, statut FROM employes WHERE id = :id AND `delete` = 0");
            $stmt->execute([':id' => $livreur_id]);
            $employe = $stmt->fetch();
            
            if (!$employe) {
                $pdo->rollBack();
                $_SESSION['toast_error'] = 'Employé #' . $livreur_id . ' non trouvé';
                break;
            }
            
            if ($employe['statut'] !== 'actif') {
                $pdo->rollBack();
                $_SESSION['toast_error'] = 'L\'employé ' . $employe['prenom'] . ' ' . $employe['nom'] . ' n\'est pas actif';
                break;
            }
            
            // Étape 4 : Vérifier ou créer le contrat de l'employé
            $stmt = $pdo->prepare("SELECT id, poste_id FROM contrats WHERE employe_id = :eid AND statut = 'actif' LIMIT 1");
            $stmt->execute([':eid' => $livreur_id]);
            $contrat = $stmt->fetch();
            
            if ($contrat) {
                // Mettre à jour le poste si nécessaire
                if ($contrat['poste_id'] != $poste_id) {
                    $stmt = $pdo->prepare("UPDATE contrats SET poste_id = :poste_id WHERE id = :id");
                    $stmt->execute([':poste_id' => $poste_id, ':id' => $contrat['id']]);
                }
            } else {
                // Créer un nouveau contrat
                $stmt = $pdo->prepare("
                    INSERT INTO contrats (employe_id, type_contrat, salaire_mensuel, date_debut, poste_id, statut) 
                    VALUES (:eid, 'cdi', 150000, CURDATE(), :poste_id, 'actif')
                ");
                $stmt->execute([':eid' => $livreur_id, ':poste_id' => $poste_id]);
            }
            
            // Étape 5 : MISE À JOUR DE LA LIVRAISON - L'ÉTAPE CRITIQUE
            $stmt = $pdo->prepare("
                UPDATE livraisons 
                SET poste_id = :poste_id, statut = 'assignee' 
                WHERE id = :id AND statut = 'en_attente'
            ");
            $stmt->execute([
                ':poste_id' => $poste_id,
                ':id' => $livraison_id
            ]);
            
            // Vérifier que la mise à jour a bien eu lieu
            if ($stmt->rowCount() === 0) {
                $pdo->rollBack();
                $_SESSION['toast_error'] = 'Échec de l\'assignation. La livraison a peut-être changé de statut.';
                break;
            }
            
            // Étape 6 : Mettre à jour le statut de la commande
            $stmt = $pdo->prepare("UPDATE commandes SET statut = 'confirmee' WHERE id = :id");
            $stmt->execute([':id' => $livraison['commande_id']]);
            
            $pdo->commit();
            
            $_SESSION['toast_success'] = 'Livreur ' . $employe['prenom'] . ' ' . $employe['nom'] . ' assigné avec succès ! Statut : Assignée';
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['toast_error'] = 'Erreur base de données : ' . $e->getMessage();
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['toast_error'] = 'Erreur : ' . $e->getMessage();
        }
        break;
        
    // ============================================
    // MODIFIER DISTANCE ET TEMPS ESTIMÉ
    // ============================================
    case 'update_distance':
        $id = (int)($_POST['id'] ?? 0);
        $distance = $_POST['distance'] ?? null;
        $temps = $_POST['temps'] ?? null;
        
        if (!$id) {
            $_SESSION['toast_error'] = 'ID livraison requis';
            break;
        }
        
        try {
            $updates = [];
            $params = [':id' => $id];
            
            if ($distance !== null && $distance !== '') {
                $updates[] = "distance_estimee = :distance";
                $params[':distance'] = (float)$distance;
            }
            if ($temps !== null && $temps !== '') {
                $updates[] = "temps_estime = :temps";
                $params[':temps'] = (int)$temps;
            }
            
            if (empty($updates)) {
                $_SESSION['toast_error'] = 'Aucune donnée à mettre à jour';
                break;
            }
            
            $sql = "UPDATE livraisons SET " . implode(', ', $updates) . " WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            $_SESSION['toast_success'] = 'Distance/Temps mis à jour avec succès';
            
        } catch (PDOException $e) {
            $_SESSION['toast_error'] = 'Erreur : ' . $e->getMessage();
        }
        break;
        
    // ============================================
    // ACTION NON RECONNUE
    // ============================================
    default:
        $_SESSION['toast_error'] = 'Action non reconnue : ' . $action;
        break;
}