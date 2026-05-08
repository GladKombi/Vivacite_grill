<?php

/**
 * ============================================
 * TRAITEMENT DES FORMULAIRES DU MENU
 * ============================================
 */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    return;
}

$action = $_POST['action'] ?? '';

switch ($action) {
    // ============================================
    // GESTION DES CATÉGORIES
    // ============================================
    case 'create_categorie':
        $nom = trim($_POST['nom'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (empty($nom)) {
            toastError('Le nom de la catégorie est requis');
            break;
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO categories_plats (nom, description) VALUES (:nom, :description)");
            $stmt->execute([
                ':nom' => $nom,
                ':description' => $description
            ]);
            toastSuccess('Catégorie créée avec succès');
        } catch (PDOException $e) {
            toastError('Erreur lors de la création de la catégorie');
        }
        break;

    case 'update_categorie':
        $id = (int)($_POST['id'] ?? 0);
        $nom = trim($_POST['nom'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (!$id || empty($nom)) {
            toastError('Données invalides');
            break;
        }

        try {
            $stmt = $pdo->prepare("UPDATE categories_plats SET nom = :nom, description = :description WHERE id = :id");
            $stmt->execute([
                ':nom' => $nom,
                ':description' => $description,
                ':id' => $id
            ]);
            toastSuccess('Catégorie mise à jour avec succès');
        } catch (PDOException $e) {
            toastError('Erreur lors de la mise à jour de la catégorie');
        }
        break;

    case 'delete_categorie':
        $id = (int)($_POST['id'] ?? 0);

        if (!$id) {
            toastError('ID invalide');
            break;
        }

        try {
            // Vérifier si des plats utilisent cette catégorie
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM plats WHERE categorie_id = :id AND `delete` = 0");
            $stmt->execute([':id' => $id]);

            if ($stmt->fetchColumn() > 0) {
                toastError('Impossible de supprimer cette catégorie car elle contient des plats');
                break;
            }

            $stmt = $pdo->prepare("UPDATE categories_plats SET `delete` = 1 WHERE id = :id");
            $stmt->execute([':id' => $id]);
            toastSuccess('Catégorie supprimée avec succès');
        } catch (PDOException $e) {
            toastError('Erreur lors de la suppression de la catégorie');
        }
        break;

    // ============================================
    // GESTION DES PLATS
    // ============================================
    case 'create_plat':
        $categorie_id = !empty($_POST['categorie_id']) ? (int)$_POST['categorie_id'] : null;
        $nom = trim($_POST['nom'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $prix = (float)($_POST['prix'] ?? 0);
        $populaire = isset($_POST['populaire']) ? 1 : 0;

        // Validation
        if (empty($nom) || $prix <= 0) {
            toastError('Le nom et le prix sont requis');
            break;
        }

        // Gestion de l'image
        $image_url = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $image_url = uploadImage($_FILES['image'], 'plats');
        }

        try {
            $stmt = $pdo->prepare("
                INSERT INTO plats (categorie_id, nom, description, prix, image_url, populaire) 
                VALUES (:categorie_id, :nom, :description, :prix, :image_url, :populaire)
            ");
            $stmt->execute([
                ':categorie_id' => $categorie_id,
                ':nom' => $nom,
                ':description' => $description,
                ':prix' => $prix,
                ':image_url' => $image_url,
                ':populaire' => $populaire
            ]);
            toastSuccess('Plat créé avec succès');
        } catch (PDOException $e) {
            toastError('Erreur lors de la création du plat : ' . $e->getMessage());
        }
        break;

    case 'update_plat':
        $id = (int)($_POST['id'] ?? 0);
        $categorie_id = !empty($_POST['categorie_id']) ? (int)$_POST['categorie_id'] : null;
        $nom = trim($_POST['nom'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $prix = (float)($_POST['prix'] ?? 0);
        $populaire = isset($_POST['populaire']) ? 1 : 0;

        if (!$id || empty($nom) || $prix <= 0) {
            toastError('Données invalides');
            break;
        }

        // Gestion de l'image
        $image_url = $_POST['current_image'] ?? null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $image_url = uploadImage($_FILES['image'], 'plats');
        }

        try {
            $stmt = $pdo->prepare("
                UPDATE plats 
                SET categorie_id = :categorie_id, nom = :nom, description = :description, 
                    prix = :prix, image_url = :image_url, populaire = :populaire 
                WHERE id = :id
            ");
            $stmt->execute([
                ':categorie_id' => $categorie_id,
                ':nom' => $nom,
                ':description' => $description,
                ':prix' => $prix,
                ':image_url' => $image_url,
                ':populaire' => $populaire,
                ':id' => $id
            ]);
            toastSuccess('Plat mis à jour avec succès');
        } catch (PDOException $e) {
            toastError('Erreur lors de la mise à jour du plat : ' . $e->getMessage());
        }
        break;

    case 'delete_plat':
        $id = (int)($_POST['id'] ?? 0);

        if (!$id) {
            toastError('ID invalide');
            break;
        }

        try {
            $stmt = $pdo->prepare("UPDATE plats SET `delete` = 1 WHERE id = :id");
            $stmt->execute([':id' => $id]);
            toastSuccess('Plat supprimé avec succès');
        } catch (PDOException $e) {
            toastError('Erreur lors de la suppression du plat');
        }
        break;

    case 'toggle_populaire':
        $id = (int)($_POST['id'] ?? 0);

        if (!$id) {
            toastError('ID invalide');
            break;
        }

        try {
            $stmt = $pdo->prepare("UPDATE plats SET populaire = NOT populaire WHERE id = :id");
            $stmt->execute([':id' => $id]);
            toastSuccess('Statut mis à jour');
        } catch (PDOException $e) {
            toastError('Erreur lors de la mise à jour');
        }
        break;

    default:
        // Action non reconnue, on ignore
        break;
}
