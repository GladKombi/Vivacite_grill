<?php

/**
 * ============================================
 * TRAITEMENT DE LA CONNEXION
 * ============================================
 * Gère les connexions Admin et Livreur
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit;
}

$login_type = $_POST['login_type'] ?? 'admin';

// ============================================
// CONNEXION ADMINISTRATION
// ============================================
if ($login_type === 'admin') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        header('Location: ../login.php?error=credentials');
        exit;
    }

    try {
        // Rechercher l'utilisateur
        $stmt = $pdo->prepare("
            SELECT u.*, e.id as employe_id
            FROM utilisateurs u
            LEFT JOIN employes e ON u.employe_id = e.id
            WHERE u.nom_utilisateur = :username AND u.`delete` = 0
            LIMIT 1
        ");
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Vérifier le mot de passe
        if ($user && password_verify($password, $user['mot_de_passe'])) {
            // Connexion réussie
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_name'] = $user['nom_utilisateur'];
            $_SESSION['employe_id'] = $user['employe_id'];

            // Rediriger selon le rôle
            $redirectPages = [
                'admin'   => '../views/dashboard.php',
                'manager' => '../views/commandes.php',
                'pdg'     => '../views/dashboard.php',
                'serveur' => '../views/livreur.php'
            ];

            $redirectUrl = $redirectPages[$user['role']] ?? '../views/dashboard.php';
            header('Location: ' . $redirectUrl);
            exit;
        }

        // Vérifier avec le mot de passe en clair (pour les comptes par défaut)
        if ($user && $user['mot_de_passe'] === $password) {
            // Mettre à jour avec le hash
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = :hash WHERE id = :id");
            $stmt->execute([':hash' => $hash, ':id' => $user['id']]);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_name'] = $user['nom_utilisateur'];
            $_SESSION['employe_id'] = $user['employe_id'];

            $redirectPages = [
                'admin'   => '../views/dashboard.php',
                'manager' => '../views/commandes.php',
                'pdg'     => '../views/dashboard.php',
                'serveur' => '../views/livreur.php'
            ];

            $redirectUrl = $redirectPages[$user['role']] ?? '../views/dashboard.php';
            header('Location: ' . $redirectUrl);
            exit;
        }

        // Échec
        header('Location: ../login.php?error=credentials');
        exit;
    } catch (PDOException $e) {
        header('Location: ../login.php?error=credentials');
        exit;
    }
}

// ============================================
// CONNEXION LIVREUR
// ============================================
if ($login_type === 'livreur') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        header('Location: ../login.php?error=livreur_credentials');
        exit;
    }

    try {
        // Rechercher l'employé par email avec un contrat livreur actif
        $stmt = $pdo->prepare("
            SELECT e.id, e.nom, e.prenom, e.email, e.telephone, e.statut,
                   ct.id as contrat_id, ct.poste_id, ct.password_hash,
                   p.nom_poste
            FROM employes e
            JOIN contrats ct ON e.id = ct.employe_id AND ct.statut = 'actif'
            JOIN postes p ON ct.poste_id = p.id
            WHERE e.email = :email 
            AND e.`delete` = 0 
            AND e.statut = 'actif'
            AND p.nom_poste LIKE '%livreur%'
            LIMIT 1
        ");
        $stmt->execute([':email' => $email]);
        $livreur = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($livreur) {
            // Vérifier le mot de passe du contrat
            if (!empty($livreur['password_hash']) && password_verify($password, $livreur['password_hash'])) {
                // Connexion réussie
                $_SESSION['user_id'] = $livreur['id'];
                $_SESSION['user_role'] = 'livreur';
                $_SESSION['user_name'] = $livreur['prenom'] . ' ' . $livreur['nom'];
                $_SESSION['employe_id'] = $livreur['id'];

                header('Location: ../views/livreur.php');
                exit;
            }

            // Vérifier avec le mot de passe en clair (première connexion ou reset)
            if ($password === $livreur['password_hash'] || $password === $livreur['telephone']) {
                // Hasher et mettre à jour
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE contrats SET password_hash = :hash WHERE id = :id");
                $stmt->execute([':hash' => $hash, ':id' => $livreur['contrat_id']]);

                $_SESSION['user_id'] = $livreur['id'];
                $_SESSION['user_role'] = 'livreur';
                $_SESSION['user_name'] = $livreur['prenom'] . ' ' . $livreur['nom'];
                $_SESSION['employe_id'] = $livreur['id'];
                $_SESSION['livreur_poste_id'] = $livreur['poste_id'];

                header('Location: ../views/livreur.php');
                exit;
            }
        }

        // Échec
        header('Location: ../login.php?error=livreur_credentials');
        exit;
    } catch (PDOException $e) {
        header('Location: ../login.php?error=livreur_credentials');
        exit;
    }
}

// Fallback
header('Location: ../login.php');
exit;
