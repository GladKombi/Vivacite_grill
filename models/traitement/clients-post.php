<?php
/**
 * ============================================
 * TRAITEMENT DES FORMULAIRES CLIENTS
 * ============================================
 * Actions POST pour la gestion des clients et avis
 */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    return;
}

$action = $_POST['action'] ?? '';

switch ($action) {
    
    // ============================================
    // CRÉATION D'UN CLIENT
    // ============================================
    case 'create_client':
        $nom_complet = trim($_POST['nom_complet'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $mot_de_passe = $_POST['mot_de_passe'] ?? '';
        $statut = $_POST['statut'] ?? 'actif';
        
        // Validation
        if (empty($nom_complet) || empty($telephone) || empty($mot_de_passe)) {
            toastError('Le nom, le téléphone et le mot de passe sont requis');
            break;
        }
        
        // Vérifier l'unicité du téléphone
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM clients WHERE telephone = :telephone AND `delete` = 0");
            $stmt->execute([':telephone' => $telephone]);
            if ($stmt->fetchColumn() > 0) {
                toastError('Ce numéro de téléphone est déjà utilisé');
                break;
            }
        } catch (PDOException $e) {
            toastError('Erreur lors de la vérification');
            break;
        }
        
        // Vérifier l'unicité de l'email s'il est fourni
        if (!empty($email)) {
            try {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM clients WHERE email = :email AND `delete` = 0");
                $stmt->execute([':email' => $email]);
                if ($stmt->fetchColumn() > 0) {
                    toastError('Cet email est déjà utilisé');
                    break;
                }
            } catch (PDOException $e) {
                toastError('Erreur lors de la vérification');
                break;
            }
        }
        
        try {
            $pdo->beginTransaction();
            
            // Hasher le mot de passe
            $mot_de_passe_hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);
            
            // Insérer le client
            $stmt = $pdo->prepare("
                INSERT INTO clients (nom_complet, email, telephone, mot_de_passe, statut) 
                VALUES (:nom_complet, :email, :telephone, :mot_de_passe, :statut)
            ");
            $stmt->execute([
                ':nom_complet' => $nom_complet,
                ':email' => $email ?: null,
                ':telephone' => $telephone,
                ':mot_de_passe' => $mot_de_passe_hash,
                ':statut' => $statut
            ]);
            
            $client_id = $pdo->lastInsertId();
            
            // Créer le profil si des données sont fournies
            $date_naissance = $_POST['date_naissance'] ?? null;
            $sexe = $_POST['sexe'] ?? null;
            $allergies = trim($_POST['allergies'] ?? '');
            $preferences = trim($_POST['preferences_alimentaires'] ?? '');
            $adresse = trim($_POST['adresse'] ?? '');
            $ville = trim($_POST['ville'] ?? '');
            
            if ($date_naissance || $sexe || $allergies || $preferences || $adresse || $ville) {
                $stmt2 = $pdo->prepare("
                    INSERT INTO profils_clients (client_id, date_naissance, sexe, allergies, preferences_alimentaires, adresse, ville) 
                    VALUES (:client_id, :date_naissance, :sexe, :allergies, :preferences, :adresse, :ville)
                ");
                $stmt2->execute([
                    ':client_id' => $client_id,
                    ':date_naissance' => $date_naissance ?: null,
                    ':sexe' => $sexe ?: null,
                    ':allergies' => $allergies ?: null,
                    ':preferences' => $preferences ?: null,
                    ':adresse' => $adresse ?: null,
                    ':ville' => $ville ?: null
                ]);
            }
            
            $pdo->commit();
            toastSuccess('Client créé avec succès');
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            toastError('Erreur lors de la création du client : ' . $e->getMessage());
        }
        break;
        
    // ============================================
    // MISE À JOUR D'UN CLIENT
    // ============================================
    case 'update_client':
        $id = (int)($_POST['id'] ?? 0);
        $nom_complet = trim($_POST['nom_complet'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $statut = $_POST['statut'] ?? 'actif';
        $nouveau_mdp = $_POST['mot_de_passe'] ?? '';
        
        if (!$id || empty($nom_complet) || empty($telephone)) {
            toastError('Données invalides');
            break;
        }
        
        // Vérifier l'unicité du téléphone
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM clients WHERE telephone = :telephone AND id != :id AND `delete` = 0");
            $stmt->execute([':telephone' => $telephone, ':id' => $id]);
            if ($stmt->fetchColumn() > 0) {
                toastError('Ce numéro de téléphone est déjà utilisé par un autre client');
                break;
            }
        } catch (PDOException $e) {
            toastError('Erreur lors de la vérification');
            break;
        }
        
        // Vérifier l'unicité de l'email
        if (!empty($email)) {
            try {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM clients WHERE email = :email AND id != :id AND `delete` = 0");
                $stmt->execute([':email' => $email, ':id' => $id]);
                if ($stmt->fetchColumn() > 0) {
                    toastError('Cet email est déjà utilisé par un autre client');
                    break;
                }
            } catch (PDOException $e) {
                toastError('Erreur lors de la vérification');
                break;
            }
        }
        
        try {
            $pdo->beginTransaction();
            
            // Mise à jour du client
            if (!empty($nouveau_mdp)) {
                $mot_de_passe_hash = password_hash($nouveau_mdp, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    UPDATE clients 
                    SET nom_complet = :nom_complet, email = :email, telephone = :telephone, 
                        mot_de_passe = :mot_de_passe, statut = :statut
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':nom_complet' => $nom_complet,
                    ':email' => $email ?: null,
                    ':telephone' => $telephone,
                    ':mot_de_passe' => $mot_de_passe_hash,
                    ':statut' => $statut,
                    ':id' => $id
                ]);
            } else {
                $stmt = $pdo->prepare("
                    UPDATE clients 
                    SET nom_complet = :nom_complet, email = :email, telephone = :telephone, statut = :statut
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':nom_complet' => $nom_complet,
                    ':email' => $email ?: null,
                    ':telephone' => $telephone,
                    ':statut' => $statut,
                    ':id' => $id
                ]);
            }
            
            // Mise à jour ou création du profil
            $date_naissance = $_POST['date_naissance'] ?? null;
            $sexe = $_POST['sexe'] ?? null;
            $allergies = trim($_POST['allergies'] ?? '');
            $preferences = trim($_POST['preferences_alimentaires'] ?? '');
            $adresse = trim($_POST['adresse'] ?? '');
            $ville = trim($_POST['ville'] ?? '');
            
            // Vérifier si le profil existe déjà
            $checkStmt = $pdo->prepare("SELECT id FROM profils_clients WHERE client_id = :client_id AND `delete` = 0");
            $checkStmt->execute([':client_id' => $id]);
            
            $profileData = [
                ':client_id' => $id,
                ':date_naissance' => $date_naissance ?: null,
                ':sexe' => $sexe ?: null,
                ':allergies' => $allergies ?: null,
                ':preferences' => $preferences ?: null,
                ':adresse' => $adresse ?: null,
                ':ville' => $ville ?: null
            ];
            
            if ($checkStmt->fetch()) {
                // Mise à jour du profil existant
                $stmt = $pdo->prepare("
                    UPDATE profils_clients 
                    SET date_naissance = :date_naissance, sexe = :sexe, allergies = :allergies,
                        preferences_alimentaires = :preferences, adresse = :adresse, ville = :ville
                    WHERE client_id = :client_id AND `delete` = 0
                ");
            } else {
                // Création du profil
                $stmt = $pdo->prepare("
                    INSERT INTO profils_clients (client_id, date_naissance, sexe, allergies, preferences_alimentaires, adresse, ville) 
                    VALUES (:client_id, :date_naissance, :sexe, :allergies, :preferences, :adresse, :ville)
                ");
            }
            $stmt->execute($profileData);
            
            $pdo->commit();
            toastSuccess('Client mis à jour avec succès');
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            toastError('Erreur lors de la mise à jour : ' . $e->getMessage());
        }
        break;
        
    // ============================================
    // SUPPRESSION D'UN CLIENT (Soft Delete)
    // ============================================
    case 'delete_client':
        $id = (int)($_POST['id'] ?? 0);
        
        if (!$id) {
            toastError('ID invalide');
            break;
        }
        
        try {
            $pdo->beginTransaction();
            
            // Vérifier s'il a des commandes actives
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM commandes 
                WHERE client_id = :id AND `delete` = 0 AND statut NOT IN ('payee', 'annulee', 'livree')
            ");
            $stmt->execute([':id' => $id]);
            
            if ($stmt->fetchColumn() > 0) {
                toastError('Impossible de supprimer ce client car il a des commandes en cours');
                $pdo->rollBack();
                break;
            }
            
            // Soft delete du client
            $stmt = $pdo->prepare("UPDATE clients SET `delete` = 1 WHERE id = :id");
            $stmt->execute([':id' => $id]);
            
            // Soft delete du profil
            $stmt = $pdo->prepare("UPDATE profils_clients SET `delete` = 1 WHERE client_id = :client_id");
            $stmt->execute([':client_id' => $id]);
            
            $pdo->commit();
            toastSuccess('Client supprimé avec succès');
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            toastError('Erreur lors de la suppression : ' . $e->getMessage());
        }
        break;
        
    // ============================================
    // CHANGEMENT DE STATUT CLIENT
    // ============================================
    case 'change_statut':
        $id = (int)($_POST['id'] ?? 0);
        $statut = $_POST['statut'] ?? '';
        $allowed = ['actif', 'inactif', 'vip'];
        
        if (!$id || !in_array($statut, $allowed)) {
            toastError('Paramètres invalides');
            break;
        }
        
        try {
            $stmt = $pdo->prepare("UPDATE clients SET statut = :statut WHERE id = :id");
            $stmt->execute([':statut' => $statut, ':id' => $id]);
            
            $labels = ['actif' => 'Actif', 'inactif' => 'Inactif', 'vip' => 'VIP'];
            toastSuccess('Statut changé en ' . ($labels[$statut] ?? $statut));
            
        } catch (PDOException $e) {
            toastError('Erreur lors de la mise à jour du statut');
        }
        break;
        
    // ============================================
    // GESTION DES AVIS
    // ============================================
    
    // Création d'un avis
    case 'create_avis':
        $client_id = (int)($_POST['client_id'] ?? 0);
        $commande_id = !empty($_POST['commande_id']) ? (int)$_POST['commande_id'] : null;
        $note = (float)($_POST['note'] ?? 0);
        $commentaire = trim($_POST['commentaire'] ?? '');
        
        if (!$client_id || $note < 1 || $note > 5) {
            toastError('Client et note (1-5) sont requis');
            break;
        }
        
        try {
            $stmt = $pdo->prepare("
                INSERT INTO avis_clients (client_id, commande_id, note, commentaire, statut) 
                VALUES (:client_id, :commande_id, :note, :commentaire, 'en_attente')
            ");
            $stmt->execute([
                ':client_id' => $client_id,
                ':commande_id' => $commande_id,
                ':note' => $note,
                ':commentaire' => $commentaire
            ]);
            
            toastSuccess('Avis soumis avec succès, en attente de validation');
            
        } catch (PDOException $e) {
            toastError('Erreur lors de la création de l\'avis');
        }
        break;
        
    // Approbation d'un avis
    case 'approve_avis':
        $avis_id = (int)($_POST['avis_id'] ?? 0);
        
        if (!$avis_id) {
            toastError('ID avis requis');
            break;
        }
        
        try {
            $stmt = $pdo->prepare("UPDATE avis_clients SET statut = 'approuve' WHERE id = :id");
            $stmt->execute([':id' => $avis_id]);
            
            toastSuccess('Avis approuvé avec succès');
            
        } catch (PDOException $e) {
            toastError('Erreur lors de l\'approbation');
        }
        break;
        
    // Rejet d'un avis
    case 'reject_avis':
        $avis_id = (int)($_POST['avis_id'] ?? 0);
        
        if (!$avis_id) {
            toastError('ID avis requis');
            break;
        }
        
        try {
            $stmt = $pdo->prepare("UPDATE avis_clients SET statut = 'rejete' WHERE id = :id");
            $stmt->execute([':id' => $avis_id]);
            
            toastSuccess('Avis rejeté');
            
        } catch (PDOException $e) {
            toastError('Erreur lors du rejet');
        }
        break;
        
    // Répondre à un avis
    case 'respond_avis':
        $avis_id = (int)($_POST['avis_id'] ?? 0);
        $reponse = trim($_POST['reponse'] ?? '');
        
        if (!$avis_id || empty($reponse)) {
            toastError('ID avis et réponse requis');
            break;
        }
        
        try {
            // Ajouter une colonne `reponse` si elle n'existe pas déjà
            $stmt = $pdo->prepare("UPDATE avis_clients SET reponse = :reponse, statut = 'rependu' WHERE id = :id");
            $stmt->execute([':reponse' => $reponse, ':id' => $avis_id]);
            
            toastSuccess('Réponse envoyée avec succès');
            
        } catch (PDOException $e) {
            toastError('Erreur lors de l\'envoi de la réponse');
        }
        break;
        
    // Suppression d'un avis
    case 'delete_avis':
        $avis_id = (int)($_POST['avis_id'] ?? 0);
        
        if (!$avis_id) {
            toastError('ID avis requis');
            break;
        }
        
        try {
            $stmt = $pdo->prepare("UPDATE avis_clients SET `delete` = 1 WHERE id = :id");
            $stmt->execute([':id' => $avis_id]);
            
            toastSuccess('Avis supprimé avec succès');
            
        } catch (PDOException $e) {
            toastError('Erreur lors de la suppression');
        }
        break;
        
    // ============================================
    // IMPORT CLIENTS (CSV)
    // ============================================
    case 'import_clients':
        if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
            toastError('Fichier CSV requis');
            break;
        }
        
        $file = $_FILES['csv_file']['tmp_name'];
        $handle = fopen($file, 'r');
        
        if (!$handle) {
            toastError('Impossible de lire le fichier');
            break;
        }
        
        $imported = 0;
        $errors = 0;
        $pdo->beginTransaction();
        
        try {
            // Ignorer la première ligne (en-têtes)
            fgetcsv($handle);
            
            while (($data = fgetcsv($handle)) !== false) {
                if (count($data) < 3) continue;
                
                $nom = trim($data[0] ?? '');
                $telephone = trim($data[1] ?? '');
                $email = trim($data[2] ?? '');
                
                if (empty($nom) || empty($telephone)) {
                    $errors++;
                    continue;
                }
                
                // Vérifier si le client existe déjà
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM clients WHERE telephone = :tel AND `delete` = 0");
                $stmt->execute([':tel' => $telephone]);
                
                if ($stmt->fetchColumn() > 0) {
                    $errors++;
                    continue;
                }
                
                $stmt = $pdo->prepare("
                    INSERT INTO clients (nom_complet, email, telephone, mot_de_passe, statut) 
                    VALUES (:nom, :email, :tel, :mdp, 'actif')
                ");
                $stmt->execute([
                    ':nom' => $nom,
                    ':email' => $email ?: null,
                    ':tel' => $telephone,
                    ':mdp' => password_hash('123456', PASSWORD_DEFAULT)
                ]);
                
                $imported++;
            }
            
            fclose($handle);
            $pdo->commit();
            
            toastSuccess("$imported client(s) importé(s)" . ($errors > 0 ? ", $errors erreur(s)" : ''));
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            toastError('Erreur lors de l\'import : ' . $e->getMessage());
        }
        break;
        
    // ============================================
    // EXPORT CLIENTS (généré côté serveur)
    // ============================================
    case 'export_clients':
        try {
            $stmt = $pdo->query("
                SELECT c.nom_complet, c.email, c.telephone, c.statut, 
                       p.ville, c.created_at,
                       COUNT(cmd.id) as nb_commandes,
                       COALESCE(SUM(cmd.montant_total), 0) as total_depense
                FROM clients c
                LEFT JOIN profils_clients p ON c.id = p.client_id AND p.`delete` = 0
                LEFT JOIN commandes cmd ON c.id = cmd.client_id AND cmd.`delete` = 0
                WHERE c.`delete` = 0
                GROUP BY c.id
                ORDER BY c.created_at DESC
            ");
            $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Générer le CSV
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="clients_vivacite_' . date('Y-m-d') . '.csv"');
            
            $output = fopen('php://output', 'w');
            
            // BOM pour Excel
            fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
            
            // En-têtes
            fputcsv($output, ['Nom', 'Email', 'Téléphone', 'Statut', 'Ville', 'Date inscription', 'Nb commandes', 'Total dépensé']);
            
            // Données
            foreach ($clients as $client) {
                fputcsv($output, [
                    $client['nom_complet'],
                    $client['email'],
                    $client['telephone'],
                    $client['statut'],
                    $client['ville'],
                    $client['created_at'],
                    $client['nb_commandes'],
                    $client['total_depense']
                ]);
            }
            
            fclose($output);
            exit;
            
        } catch (PDOException $e) {
            toastError('Erreur lors de l\'export');
        }
        break;
        
    default:
        // Action non reconnue, on ignore silencieusement
        break;
}