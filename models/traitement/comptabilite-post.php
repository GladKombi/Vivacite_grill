<?php
/**
 * ============================================
 * TRAITEMENT DES FORMULAIRES COMPTABILITÉ
 * ============================================
 */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    return;
}

$action = $_POST['action'] ?? '';

switch ($action) {
    
    // ============================================
    // AJOUTER UNE RECETTE
    // ============================================
    case 'add_recette':
        $libelle = trim($_POST['libelle'] ?? '');
        $montant = (float)($_POST['montant'] ?? 0);
        $categorie = $_POST['categorie'] ?? 'vente';
        
        if (empty($libelle) || $montant <= 0) {
            toastError('Libellé et montant requis');
            break;
        }
        
        try {
            // Vérifier si la colonne categorie existe
            $columns = $pdo->query("SHOW COLUMNS FROM caisses_transactions LIKE 'categorie'")->fetch();
            
            if ($columns) {
                $stmt = $pdo->prepare("
                    INSERT INTO caisses_transactions (type, libelle, montant, employe_id, categorie) 
                    VALUES ('recette', :libelle, :montant, :employe_id, :categorie)
                ");
                $stmt->execute([
                    ':libelle' => $libelle,
                    ':montant' => $montant,
                    ':employe_id' => $_SESSION['employe_id'] ?? null,
                    ':categorie' => $categorie
                ]);
            } else {
                // Fallback sans catégorie
                $stmt = $pdo->prepare("
                    INSERT INTO caisses_transactions (type, libelle, montant, employe_id) 
                    VALUES ('recette', :libelle, :montant, :employe_id)
                ");
                $stmt->execute([
                    ':libelle' => $libelle,
                    ':montant' => $montant,
                    ':employe_id' => $_SESSION['employe_id'] ?? null
                ]);
            }
            
            toastSuccess('Recette de ' . formatMoney($montant) . ' enregistrée');
            
        } catch (PDOException $e) {
            toastError('Erreur : ' . $e->getMessage());
        }
        break;
        
    // ============================================
    // AJOUTER UNE DÉPENSE
    // ============================================
    case 'add_depense':
        $libelle = trim($_POST['libelle'] ?? '');
        $montant = (float)($_POST['montant'] ?? 0);
        $categorie = $_POST['categorie'] ?? 'achat';
        $fournisseur = trim($_POST['fournisseur'] ?? '');
        
        if (empty($libelle) || $montant <= 0) {
            toastError('Libellé et montant requis');
            break;
        }
        
        try {
            // Vérifier les colonnes existantes
            $columns = $pdo->query("SHOW COLUMNS FROM caisses_transactions")->fetchAll(PDO::FETCH_COLUMN);
            
            $fields = ['type', 'libelle', 'montant', 'employe_id'];
            $values = [
                ':type' => 'depense',
                ':libelle' => $libelle,
                ':montant' => $montant,
                ':employe_id' => $_SESSION['employe_id'] ?? null
            ];
            
            if (in_array('categorie', $columns)) {
                $fields[] = 'categorie';
                $values[':categorie'] = $categorie;
            }
            
            if (in_array('fournisseur', $columns)) {
                $fields[] = 'fournisseur';
                $values[':fournisseur'] = $fournisseur ?: null;
            }
            
            $sql = "INSERT INTO caisses_transactions (" . implode(', ', $fields) . ") VALUES (" . implode(', ', array_keys($values)) . ")";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($values);
            
            toastSuccess('Dépense de ' . formatMoney($montant) . ' enregistrée');
            
        } catch (PDOException $e) {
            toastError('Erreur : ' . $e->getMessage());
        }
        break;
        
    // ============================================
    // MODIFIER UNE TRANSACTION
    // ============================================
    case 'update_transaction':
        $id = (int)($_POST['id'] ?? 0);
        $libelle = trim($_POST['libelle'] ?? '');
        $montant = (float)($_POST['montant'] ?? 0);
        
        if (!$id || empty($libelle) || $montant <= 0) {
            toastError('Données invalides');
            break;
        }
        
        try {
            $stmt = $pdo->prepare("
                UPDATE caisses_transactions 
                SET libelle = :libelle, montant = :montant
                WHERE id = :id
            ");
            $stmt->execute([':libelle' => $libelle, ':montant' => $montant, ':id' => $id]);
            
            toastSuccess('Transaction mise à jour');
            
        } catch (PDOException $e) {
            toastError('Erreur : ' . $e->getMessage());
        }
        break;
        
    // ============================================
    // SUPPRIMER UNE TRANSACTION (Soft Delete)
    // ============================================
    case 'delete_transaction':
        $id = (int)($_POST['id'] ?? 0);
        
        if (!$id) {
            toastError('ID requis');
            break;
        }
        
        try {
            // Vérifier si la colonne `delete` existe
            $columns = $pdo->query("SHOW COLUMNS FROM caisses_transactions LIKE 'delete'")->fetch();
            
            if ($columns) {
                $stmt = $pdo->prepare("UPDATE caisses_transactions SET `delete` = 1 WHERE id = :id");
            } else {
                // Si pas de soft delete, supprimer vraiment (à éviter)
                $stmt = $pdo->prepare("DELETE FROM caisses_transactions WHERE id = :id");
            }
            $stmt->execute([':id' => $id]);
            
            toastSuccess('Transaction supprimée');
            
        } catch (PDOException $e) {
            toastError('Erreur : ' . $e->getMessage());
        }
        break;
        
    default:
        break;
}