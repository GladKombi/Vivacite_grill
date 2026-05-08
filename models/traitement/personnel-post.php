<?php
/**
 * ============================================
 * TRAITEMENT POST - PERSONNEL
 * Vivacité Grill - models/traitement/personnel-post.php
 * ============================================
 */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    return;
}

$action = $_POST['action'] ?? '';

try {
    // ============================================
    // EMPLOYÉS
    // ============================================
    if ($action === 'create_employe') {
        $stmt = $pdo->prepare("
            INSERT INTO employes (nom, prenom, email, telephone, date_embauche, statut) 
            VALUES (:nom, :prenom, :email, :telephone, :date_embauche, :statut)
        ");
        $stmt->execute([
            'nom'           => $_POST['nom'],
            'prenom'        => $_POST['prenom'],
            'email'         => $_POST['email'],
            'telephone'     => $_POST['telephone'],
            'date_embauche' => $_POST['date_embauche'],
            'statut'        => $_POST['statut'] ?? 'actif'
        ]);
        toastSuccess("Employé créé avec succès.");
    }
    elseif ($action === 'update_employe') {
        $stmt = $pdo->prepare("
            UPDATE employes 
            SET nom = :nom, prenom = :prenom, email = :email, telephone = :telephone, 
                date_embauche = :date_embauche, statut = :statut 
            WHERE id = :id
        ");
        $stmt->execute([
            'nom'           => $_POST['nom'],
            'prenom'        => $_POST['prenom'],
            'email'         => $_POST['email'],
            'telephone'     => $_POST['telephone'],
            'date_embauche' => $_POST['date_embauche'],
            'statut'        => $_POST['statut'],
            'id'            => $_POST['id']
        ]);
        toastSuccess("Employé mis à jour avec succès.");
    }
    elseif ($action === 'delete_employe') {
        $stmt = $pdo->prepare("UPDATE employes SET `delete` = 1 WHERE id = :id");
        $stmt->execute(['id' => $_POST['id']]);
        toastWarning("Employé supprimé.");
    }

    // ============================================
    // CONTRATS
    // ============================================
    elseif ($action === 'create_contrat') {
        $stmt = $pdo->prepare("
            INSERT INTO contrats (employe_id, type_contrat, salaire_mensuel, date_debut, date_fin, poste_id, statut) 
            VALUES (:employe_id, :type, :salaire, :debut, :fin, :poste_id, :statut)
        ");
        $stmt->execute([
            'employe_id' => $_POST['employe_id'],
            'type'       => $_POST['type_contrat'],
            'salaire'    => $_POST['salaire_mensuel'],
            'debut'      => $_POST['date_debut'],
            'fin'        => $_POST['date_fin'] ?: null,
            'poste_id'   => $_POST['poste_id'] ?: null,
            'statut'     => 'actif'
        ]);
        toastSuccess("Contrat créé avec succès.");
    }
    elseif ($action === 'delete_contrat') {
        $stmt = $pdo->prepare("UPDATE contrats SET `delete` = 1 WHERE id = :id");
        $stmt->execute(['id' => $_POST['id']]);
        toastWarning("Contrat supprimé.");
    }

    // ============================================
    // POSTES
    // ============================================
    elseif ($action === 'create_poste') {
        $stmt = $pdo->prepare("INSERT INTO postes (nom_poste, description) VALUES (:nom, :desc)");
        $stmt->execute(['nom' => $_POST['nom_poste'], 'desc' => $_POST['description']]);
        toastSuccess("Poste créé avec succès.");
    }
    elseif ($action === 'delete_poste') {
        $stmt = $pdo->prepare("UPDATE postes SET `delete` = 1 WHERE id = :id");
        $stmt->execute(['id' => $_POST['id']]);
        toastWarning("Poste supprimé.");
    }

    // ============================================
    // PAIES
    // ============================================
    elseif ($action === 'create_paie') {
        $stmt = $pdo->prepare("
            INSERT INTO paies (employe_id, contrat_id, mois, annee, salaire_base, date_paiement, statut) 
            VALUES (:emp, :ctr, :mois, :annee, :salaire, :date_paie, :statut)
        ");
        $stmt->execute([
            'emp'       => $_POST['employe_id'],
            'ctr'       => $_POST['contrat_id'] ?: null,
            'mois'      => $_POST['mois'],
            'annee'     => $_POST['annee'],
            'salaire'   => $_POST['salaire_base'],
            'date_paie' => $_POST['date_paiement'] ?: null,
            'statut'    => $_POST['statut'] ?? 'en_attente'
        ]);
        toastSuccess("Paie créée avec succès.");
    }

} catch (Exception $e) {
    error_log("Erreur personnel-post.php : " . $e->getMessage());
    toastError("Erreur lors du traitement. Veuillez réessayer.");
}
?>