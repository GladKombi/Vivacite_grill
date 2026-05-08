<?php
/**
 * ============================================
 * TRAITEMENT DU FORMULAIRE DE CONNEXION
 * Vivacité Grill - models/login.php
 * ============================================
 * Appelé par le formulaire POST de login.php
 */

// Démarrer la session AVANT tout (si pas déjà fait)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

// ============================================
// 1. VÉRIFICATION DE LA MÉTHDE HTTP
// ============================================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /vivacite_grill/login.php');
    exit;
}

// ============================================
// 2. PROTECTION CSRF (optionnelle mais recommandée)
// ============================================
// Décommenter si tu ajoutes un champ caché CSRF dans le formulaire
// if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
//     toastError("Session expirée. Veuillez réessayer.");
//     header('Location: /vivacite_grill/login.php');
//     exit;
// }

// ============================================
// 3. RÉCUPÉRATION ET NETTOYAGE DES DONNÉES
// ============================================
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$role     = trim($_POST['userRole'] ?? '');

// ============================================
// 4. VALIDATION DES CHAMPS
// ============================================
$errors = [];

if (empty($username)) {
    $errors[] = "L'identifiant est requis.";
} elseif (strlen($username) < 3) {
    $errors[] = "L'identifiant doit contenir au moins 3 caractères.";
} elseif (strlen($username) > 50) {
    $errors[] = "L'identifiant ne doit pas dépasser 50 caractères.";
}

if (empty($password)) {
    $errors[] = "Le mot de passe est requis.";
} elseif (strlen($password) < 4) {
    $errors[] = "Le mot de passe doit contenir au moins 4 caractères.";
}

if (empty($role)) {
    $errors[] = "Le rôle est requis.";
}

// Redirection avec toasts si erreurs
if (!empty($errors)) {
    foreach ($errors as $error) {
        toastWarning($error);
    }
    header('Location: /vivacite_grill/login.php');
    exit;
}

// ============================================
// 5. VÉRIFICATION DE LA CONNEXION BDD
// ============================================
if (!isset($pdo) || $pdo === null) {
    error_log("Erreur BDD login : PDO non disponible - " . date('Y-m-d H:i:s'));
    toastError("Service temporairement indisponible. Veuillez réessayer dans quelques minutes.");
    header('Location: /vivacite_grill/login.php');
    exit;
}

// ============================================
// 6. TRAITEMENT DE LA CONNEXION
// ============================================
try {
    // Mapper le rôle du formulaire vers le rôle en base de données
    $roleMapping = [
        'administrateur' => 'admin',
        'employer'       => 'manager',
        'pdg'            => 'pdg'
    ];
    
    $dbRole = $roleMapping[$role] ?? null;
    
    if ($dbRole === null) {
        error_log("Tentative connexion avec rôle invalide : $role - " . date('Y-m-d H:i:s'));
        toastWarning("Rôle invalide. Veuillez sélectionner un rôle valide.");
        header('Location: /vivacite_grill/login.php');
        exit;
    }
    
    // Rechercher l'utilisateur ACTIF dans la base
    // Note : le champ s'appelle `delete` (mot réservé) → utiliser backticks
    $stmt = $pdo->prepare("
        SELECT 
            id, 
            nom_utilisateur, 
            mot_de_passe, 
            role, 
            image_url, 
            employe_id,
            `delete`
        FROM utilisateurs 
        WHERE nom_utilisateur = :username 
          AND role = :role 
          AND `delete` = 0
        LIMIT 1
    ");
    
    $stmt->execute([
        'username' => $username,
        'role'     => $dbRole
    ]);
    
    $user = $stmt->fetch();
    
    // ============================================
    // 7. VÉRIFICATION DE L'EXISTENCE DE L'UTILISATEUR
    // ============================================
    if (!$user) {
        // Journaliser la tentative échouée (pour sécurité)
        error_log(
            "ÉCHEC CONNEXION | " .
            "Identifiant: $username | " .
            "Rôle: $role | " .
            "IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'inconnue') . " | " .
            "Date: " . date('Y-m-d H:i:s')
        );
        
        // Message générique (ne pas indiquer si l'identifiant existe ou non)
        toastError("Identifiants incorrects. Veuillez réessayer.");
        header('Location: ../login.php');
        exit;
    }
    
    // Vérifier que le compte n'est pas supprimé (double vérification)
    if ($user['delete'] == 1) {
        toastError("Ce compte a été désactivé. Contactez l'administrateur.");
        header('Location: /../login.php');
        exit;
    }
    
    // ============================================
    // 8. VÉRIFICATION DU MOT DE PASSE
    // ============================================
    $loginSuccess = false;
    $needsRehash = false;
    
    // Méthode 1 : Vérification avec password_verify (hash moderne)
    if (function_exists('password_verify') && password_verify($password, $user['mot_de_passe'])) {
        $loginSuccess = true;
        
        // Vérifier si le hash a besoin d'être mis à jour (algorithme plus récent)
        if (password_needs_rehash($user['mot_de_passe'], PASSWORD_DEFAULT)) {
            $needsRehash = true;
        }
    }
    // Méthode 2 : Comparaison directe (migration depuis anciens mots de passe)
    elseif ($password === $user['mot_de_passe']) {
        $loginSuccess = true;
        $needsRehash = true; // Forcer le hashage
    }
    
    // Mettre à jour le mot de passe avec un hash sécurisé si nécessaire
    if ($loginSuccess && $needsRehash) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $updateStmt = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = :hash WHERE id = :id");
        $updateStmt->execute([
            'hash' => $hashedPassword, 
            'id'   => $user['id']
        ]);
    }
    
    // ============================================
    // 9. CONNEXION RÉUSSIE - INITIALISER LA SESSION
    // ============================================
    if ($loginSuccess) {
        // Sécurité : régénérer l'ID de session
        session_regenerate_id(true);
        
        // Stocker les informations utilisateur en session
        $_SESSION['user_id']      = $user['id'];
        $_SESSION['username']     = $user['nom_utilisateur'];
        $_SESSION['user_role']    = $user['role'];
        $_SESSION['user_image']   = $user['image_url'] ?? null;
        $_SESSION['employe_id']   = $user['employe_id'] ?? null;
        $_SESSION['logged_in_at'] = time();
        $_SESSION['last_activity'] = time();
        
        // Journaliser la connexion réussie
        error_log(
            "CONNEXION RÉUSSIE | " .
            "User: {$user['nom_utilisateur']} | " .
            "Rôle: {$user['role']} | " .
            "IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'inconnue') . " | " .
            "Date: " . date('Y-m-d H:i:s')
        );
        
        // Toast de bienvenue avec le rôle lisible
        $rolesLabels = [
            'admin'   => 'Administrateur',
            'manager' => 'Manager',
            'pdg'     => 'PDG'
        ];
        $roleLabel = $rolesLabels[$user['role']] ?? $user['role'];
        
        toastSuccess(
            "Bienvenue {$user['nom_utilisateur']} ! Vous êtes connecté en tant que {$roleLabel}.",
            "Connexion réussie"
        );
        
        // Définir la page de redirection selon le rôle
        $redirectPages = [
            'admin'   => '../views/dashboard.php',
            'manager' => '../views/commandes.php',
            'pdg'     => '../views/dashboard.php'
        ];
        
        $redirectUrl = $redirectPages[$user['role']] ?? '../views/dashboard.php';
        
        header('Location: ' . $redirectUrl);
        exit;
        
    } else {
        // Mot de passe incorrect
        error_log(
            "MOT DE PASSE INCORRECT | " .
            "User: $username | " .
            "IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'inconnue') . " | " .
            "Date: " . date('Y-m-d H:i:s')
        );
        
        toastError("Mot de passe incorrect. Veuillez réessayer.");
        header('Location: ../login.php');
        exit;
    }
    
} catch (PDOException $e) {
    // Erreur base de données
    error_log("ERREUR PDO LOGIN : " . $e->getMessage() . " | Date: " . date('Y-m-d H:i:s'));
    toastError("Une erreur technique est survenue. Veuillez réessayer ultérieurement.");
    header('Location: ../login.php');
    exit;
}
?>