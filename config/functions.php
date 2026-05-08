<?php
/**
 * ============================================
 * FONCTIONS HELPER - VIVACITÉ GRILL
 * ============================================
 * Fichier central des fonctions du système
 * À inclure après database.php dans les pages d'administration
 * 
 * Structure :
 * 1. Authentification & Sessions
 * 2. Rôles & Permissions
 * 3. Messages Toast (Notifications)
 * 4. Sécurité & Validation
 * 5. Utilitaires HTML
 * 6. Dates & Formatage
 * 7. Gestion des fichiers
 */

// ============================================
// 0. CHARGEMENT DES DÉPENDANCES
// ============================================
require_once __DIR__ . '/toast.php';

// ============================================
// 1. AUTHENTIFICATION & SESSIONS
// ============================================

/**
 * Vérifie si l'utilisateur est connecté
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Vérifie si la session est expirée (timeout de 2 heures)
 */
function isSessionExpired() {
    if (!isLoggedIn()) return true;
    
    $timeout = 7200; // 2 heures en secondes
    if (isset($_SESSION['logged_in_at']) && (time() - $_SESSION['logged_in_at'] > $timeout)) {
        // Session expirée, déconnecter l'utilisateur
        logoutUser();
        return true;
    }
    
    // Rafraîchir le timestamp
    $_SESSION['logged_in_at'] = time();
    return false;
}

/**
 * Déconnecte l'utilisateur proprement
 */
function logoutUser() {
    $_SESSION = [];
    
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }
    
    session_destroy();
}

/**
 * Redirige vers la page de connexion si non connecté
 * À utiliser dans toutes les pages d'administration
 */
function requireLogin() {
    if (!isLoggedIn() || isSessionExpired()) {
        // Déterminer l'URL de connexion selon l'environnement
        $loginUrl = getBaseUrl() . '/index.php';
        
        // Stocker l'URL demandée pour redirection après connexion
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        
        header('Location: ' . $loginUrl . '?error=' . urlencode('Veuillez vous connecter pour accéder à cette page.'));
        exit;
    }
}

/**
 * Récupère l'URL de base du projet
 */
function getBaseUrl() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
    
    // Ajuster selon l'installation (supprimer les sous-dossiers si nécessaire)
    return $protocol . $host . $scriptDir;
}

// ============================================
// 2. RÔLES & PERMISSIONS
// ============================================

/**
 * Vérifie si l'utilisateur a un rôle spécifique
 */
function hasRole($role) {
    return isLoggedIn() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

/**
 * Vérifie si l'utilisateur a un des rôles spécifiés
 */
function hasAnyRole(array $roles) {
    return isLoggedIn() && isset($_SESSION['user_role']) && in_array($_SESSION['user_role'], $roles);
}

/**
 * Redirige si l'utilisateur n'a pas le rôle requis
 */
function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        toastError("Accès non autorisé. Vous n'avez pas les permissions nécessaires.");
        header('Location: ' . getBaseUrl() . '/dashboard.php');
        exit;
    }
}

/**
 * Redirige si l'utilisateur n'a pas un des rôles requis
 */
function requireAnyRole(array $roles) {
    requireLogin();
    if (!hasAnyRole($roles)) {
        toastError("Accès non autorisé. Vous n'avez pas les permissions nécessaires.");
        header('Location: ' . getBaseUrl() . '/dashboard.php');
        exit;
    }
}

/**
 * Vérifie si l'utilisateur actuel est admin
 */
function isAdmin() {
    return hasRole('admin');
}

/**
 * Vérifie si l'utilisateur actuel est manager
 */
function isManager() {
    return hasRole('manager');
}

/**
 * Vérifie si l'utilisateur actuel est PDG
 */
function isPDG() {
    return hasRole('pdg');
}

/**
 * Récupère le rôle lisible de l'utilisateur
 */
function getRoleLabel($role = null) {
    if ($role === null) {
        $role = $_SESSION['user_role'] ?? 'guest';
    }
    
    $labels = [
        'admin'   => 'Administrateur',
        'manager' => 'Manager',
        'pdg'     => 'PDG',
        'serveur' => 'Serveur',
        'guest'   => 'Invité'
    ];
    
    return $labels[$role] ?? ucfirst($role);
}

/**
 * Récupère les informations complètes de l'utilisateur connecté
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    try {
        global $pdo;
        
        if (!isset($pdo) || $pdo === null) {
            return null;
        }
        
        $stmt = $pdo->prepare("
            SELECT u.*, e.nom, e.prenom, e.email, e.telephone, e.statut
            FROM utilisateurs u
            LEFT JOIN employes e ON u.employe_id = e.id
            WHERE u.id = :id AND u.delete = 0
            LIMIT 1
        ");
        $stmt->execute(['id' => $_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Ajouter des champs calculés
            $user['role_label'] = getRoleLabel($user['role']);
            $user['initials'] = strtoupper(substr($user['nom_utilisateur'], 0, 2));
            $user['full_name'] = trim(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? ''));
            
            if (empty($user['full_name'])) {
                $user['full_name'] = $user['nom_utilisateur'];
            }
        }
        
        return $user;
    } catch (PDOException $e) {
        error_log("Erreur getCurrentUser: " . $e->getMessage());
        return null;
    }
}

/**
 * Récupère les initiales de l'utilisateur pour l'avatar
 */
function getUserInitials() {
    $user = getCurrentUser();
    if ($user && !empty($user['nom_utilisateur'])) {
        return strtoupper(substr($user['nom_utilisateur'], 0, 2));
    }
    return '??';
}

/**
 * Récupère les permissions d'un rôle donné
 */
function getRolePermissions($role) {
    $permissions = [
        'admin' => [
            'dashboard', 'commandes', 'plan_salle', 'carte_menu',
            'clients', 'livraisons', 'personnel',
            'comptabilite', 'analytics', 'administration'
        ],
        'manager' => [
            'commandes', 'plan_salle', 'carte_menu',
            'clients', 'livraisons', 'personnel', 'comptabilite'
        ],
        'pdg' => [
            'dashboard', 'analytics'
        ],
        'serveur' => [
            'commandes', 'plan_salle'
        ]
    ];
    
    return $permissions[$role] ?? [];
}

/**
 * Vérifie si l'utilisateur a accès à une fonctionnalité spécifique
 */
function canAccess($feature) {
    if (!isLoggedIn()) return false;
    
    $role = $_SESSION['user_role'] ?? 'guest';
    $permissions = getRolePermissions($role);
    
    return in_array($feature, $permissions);
}

// ============================================
// 3. MESSAGES TOAST (NOTIFICATIONS)
// ============================================

/**
 * Ajoute un message toast de succès
 */
function toastSuccess($message, $title = '') {
    addToast('success', $message, $title);
}

/**
 * Ajoute un message toast d'erreur
 */
function toastError($message, $title = '') {
    addToast('error', $message, $title);
}

/**
 * Ajoute un message toast d'avertissement
 */
function toastWarning($message, $title = '') {
    addToast('warning', $message, $title);
}

/**
 * Ajoute un message toast d'information
 */
function toastInfo($message, $title = '') {
    addToast('info', $message, $title);
}

/**
 * Récupère et affiche les toasts en JSON pour JavaScript
 * À placer dans le <head> ou en début de <body>
 */
function renderToasts() {
    $toasts = getToasts();
    
    if (empty($toasts)) {
        return '';
    }
    
    $json = json_encode($toasts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    
    return <<<HTML
    <script id="toastData" type="application/json">
        {$json}
    </script>
HTML;
}

// ============================================
// 4. SÉCURITÉ & VALIDATION
// ============================================

/**
 * Échappe les caractères HTML pour prévenir les failles XSS
 */
function h($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Nettoie une chaîne de caractères
 */
function clean($string) {
    $string = trim($string ?? '');
    $string = stripslashes($string);
    $string = htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
    return $string;
}

/**
 * Valide un email
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Valide un numéro de téléphone français
 */
function isValidPhone($phone) {
    $phone = preg_replace('/[^0-9+]/', '', $phone);
    return preg_match('/^(\+33|0)[1-9](\d{2}){4}$/', $phone);
}

/**
 * Génère un token CSRF
 */
function generateCsrfToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Vérifie le token CSRF
 */
function verifyCsrfToken($token) {
    if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        return false;
    }
    // Régénérer le token après utilisation
    unset($_SESSION['csrf_token']);
    return true;
}

/**
 * Champ caché CSRF pour les formulaires
 */
function csrfField() {
    $token = generateCsrfToken();
    return '<input type="hidden" name="csrf_token" value="' . h($token) . '">';
}

/**
 * Valide et nettoie les entrées utilisateur
 */
function validateInput($data, $type = 'string') {
    $data = trim($data ?? '');
    
    switch ($type) {
        case 'email':
            return isValidEmail($data) ? filter_var($data, FILTER_SANITIZE_EMAIL) : false;
        
        case 'phone':
            $cleaned = preg_replace('/[^0-9+]/', '', $data);
            return isValidPhone($cleaned) ? $cleaned : false;
        
        case 'int':
            return filter_var($data, FILTER_VALIDATE_INT) !== false ? (int)$data : false;
        
        case 'float':
            return filter_var($data, FILTER_VALIDATE_FLOAT) !== false ? (float)$data : false;
        
        case 'decimal':
            // Pour les prix (2 décimales)
            $cleaned = str_replace(',', '.', $data);
            if (preg_match('/^\d+(\.\d{1,2})?$/', $cleaned)) {
                return number_format((float)$cleaned, 2, '.', '');
            }
            return false;
        
        case 'date':
            $date = \DateTime::createFromFormat('Y-m-d', $data);
            return $date && $date->format('Y-m-d') === $data ? $data : false;
        
        case 'datetime':
            $date = \DateTime::createFromFormat('Y-m-d H:i:s', $data);
            return $date ? $data : false;
        
        case 'string':
        default:
            return htmlspecialchars(strip_tags($data), ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Vérifie si une requête est AJAX
 */
function isAjaxRequest() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

// ============================================
// 5. UTILITAIRES HTML
// ============================================

/**
 * Génère un badge de statut HTML
 */
function statusBadge($status, $type = 'employe') {
    $badges = [
        'employe' => [
            'actif'    => ['class' => 'status-actif', 'label' => 'Actif'],
            'conges'   => ['class' => 'status-conges', 'label' => 'En congés'],
            'inactif'  => ['class' => 'status-inactif', 'label' => 'Inactif'],
        ],
        'commande' => [
            'en_attente'   => ['class' => 'status-warning', 'label' => 'En attente'],
            'confirmee'    => ['class' => 'status-info', 'label' => 'Confirmée'],
            'prete'        => ['class' => 'status-info', 'label' => 'Prête'],
            'servie'       => ['class' => 'status-actif', 'label' => 'Servie'],
            'en_livraison' => ['class' => 'status-info', 'label' => 'En livraison'],
            'livree'       => ['class' => 'status-actif', 'label' => 'Livrée'],
            'annulee'      => ['class' => 'status-inactif', 'label' => 'Annulée'],
            'payee'        => ['class' => 'status-actif', 'label' => 'Payée'],
        ],
        'paiement' => [
            'en_attente' => ['class' => 'status-warning', 'label' => 'En attente'],
            'paye'       => ['class' => 'status-actif', 'label' => 'Payé'],
            'annule'     => ['class' => 'status-inactif', 'label' => 'Annulé'],
        ]
    ];
    
    $config = $badges[$type][$status] ?? ['class' => 'status-default', 'label' => ucfirst($status)];
    
    return sprintf(
        '<span class="status-badge %s">%s</span>',
        $config['class'],
        $config['label']
    );
}

/**
 * Génère une icône SVG inline (pour éviter les dépendances externes)
 */
function svgIcon($name, $size = 24) {
    $icons = [
        'user'     => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'bell'     => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'home'     => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'menu'     => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'x'        => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'check'    => '<polyline points="20 6 9 17 4 12"/>',
        'plus'     => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'trash'    => '<polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
        'edit'     => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'eye'      => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
    ];
    
    $path = $icons[$name] ?? $icons['x'];
    
    return <<<SVG
    <svg xmlns="http://www.w3.org/2000/svg" width="{$size}" height="{$size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        {$path}
    </svg>
SVG;
}

// ============================================
// 6. DATES & FORMATAGE
// ============================================

/**
 * Formate une date en français
 */
function formatDate($date, $format = 'long') {
    if (empty($date)) return '—';
    
    $dt = new DateTime($date);
    $formatter = new IntlDateFormatter(
        'fr_FR',
        IntlDateFormatter::NONE,
        IntlDateFormatter::NONE,
        date_default_timezone_get(),
        IntlDateFormatter::GREGORIAN
    );
    
    switch ($format) {
        case 'short':
            $formatter->setPattern('dd/MM/yyyy');
            break;
        case 'long':
            $formatter->setPattern('d MMMM yyyy');
            break;
        case 'datetime':
            $formatter->setPattern('dd/MM/yyyy à HH:mm');
            break;
        case 'full':
            $formatter->setPattern('EEEE d MMMM yyyy');
            break;
        case 'time':
            $formatter->setPattern('HH:mm');
            break;
        case 'month':
            $formatter->setPattern('MMMM yyyy');
            break;
        default:
            $formatter->setPattern($format);
    }
    
    return $formatter->format($dt);
}

/**
 * Formate une date relative (il y a X minutes, etc.)
 */
function timeAgo($datetime) {
    $now = new DateTime();
    $date = new DateTime($datetime);
    $interval = $now->diff($date);
    
    if ($interval->y > 0) {
        return 'Il y a ' . $interval->y . ' an' . ($interval->y > 1 ? 's' : '');
    }
    if ($interval->m > 0) {
        return 'Il y a ' . $interval->m . ' mois';
    }
    if ($interval->d > 0) {
        if ($interval->d == 1) return 'Hier';
        if ($interval->d == 2) return 'Avant-hier';
        return 'Il y a ' . $interval->d . ' jours';
    }
    if ($interval->h > 0) {
        return 'Il y a ' . $interval->h . ' heure' . ($interval->h > 1 ? 's' : '');
    }
    if ($interval->i > 0) {
        return 'Il y a ' . $interval->i . ' minute' . ($interval->i > 1 ? 's' : '');
    }
    
    return "À l'instant";
}

/**
 * Formate un montant en euros
 */
function formatMoney($amount, $currency = '€') {
    if ($amount === null || $amount === '') return '—';
    
    return number_format((float)$amount, 2, ',', ' ') . ' ' . $currency;
}

/**
 * Formate un numéro de téléphone français
 */
function formatPhone($phone) {
    $phone = preg_replace('/[^0-9+]/', '', $phone);
    
    if (strlen($phone) === 10) {
        return substr($phone, 0, 2) . ' ' . substr($phone, 2, 2) . ' ' . 
               substr($phone, 4, 2) . ' ' . substr($phone, 6, 2) . ' ' . 
               substr($phone, 8, 2);
    }
    
    return $phone;
}

/**
 * Retourne le mois en français
 */
function getMonthName($monthNumber) {
    $months = [
        1 => 'Janvier', 2 => 'Février', 3 => 'Mars',
        4 => 'Avril', 5 => 'Mai', 6 => 'Juin',
        7 => 'Juillet', 8 => 'Août', 9 => 'Septembre',
        10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
    ];
    
    return $months[(int)$monthNumber] ?? 'Inconnu';
}

// ============================================
// 7. GESTION DES FICHIERS
// ============================================

/**
 * Upload d'une image
 * @param array $file Le fichier $_FILES['xxx']
 * @param string $subfolder Sous-dossier dans uploads/
 * @return string|null Chemin de l'image ou null
 */
function uploadImage($file, $subfolder = '') {
    // Vérifier les erreurs
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    // Vérifier la taille (5 Mo par défaut)
    $maxSize = 5242880; // 5 Mo
    if ($file['size'] > $maxSize) {
        return null;
    }

    // Vérifier le type MIME
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);

    if (!in_array($mimeType, $allowedTypes)) {
        return null;
    }

    // Créer le répertoire si nécessaire
    $uploadDir = __DIR__ . '/../assets/uploads/';
    if ($subfolder) {
        $uploadDir .= $subfolder . '/';
    }

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Générer un nom unique
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $destination = $uploadDir . $filename;

    // Déplacer le fichier
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return 'assets/uploads/' . ($subfolder ? $subfolder . '/' : '') . $filename;
    }

    return null;
}

/**
 * Supprime un fichier uploadé
 */
function deleteUploadedFile($path) {
    $fullPath = __DIR__ . '/../' . $path;
    
    if (file_exists($fullPath) && is_file($fullPath)) {
        return unlink($fullPath);
    }
    
    return false;
}

// ============================================
// 8. PAGINATION
// ============================================

/**
 * Calcule les informations de pagination
 */
function getPagination($totalItems, $currentPage = 1, $perPage = 10) {
    $totalPages = max(1, ceil($totalItems / $perPage));
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $perPage;
    
    return [
        'total_items'   => $totalItems,
        'total_pages'   => $totalPages,
        'current_page'  => $currentPage,
        'per_page'      => $perPage,
        'offset'        => $offset,
        'has_previous'  => $currentPage > 1,
        'has_next'      => $currentPage < $totalPages,
        'previous_page' => $currentPage - 1,
        'next_page'     => $currentPage + 1,
        'from'          => $totalItems > 0 ? $offset + 1 : 0,
        'to'            => min($offset + $perPage, $totalItems)
    ];
}

// ============================================
// 9. FONCTIONS BDD UTILITAIRES
// ============================================

/**
 * Vérifie si une table existe
 */
function tableExists($tableName) {
    try {
        global $pdo;
        $stmt = $pdo->prepare("SHOW TABLES LIKE :table");
        $stmt->execute(['table' => $tableName]);
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Vérifie si un enregistrement existe
 */
function recordExists($table, $column, $value, $excludeId = null) {
    try {
        global $pdo;
        
        $sql = "SELECT COUNT(*) FROM {$table} WHERE {$column} = :value AND delete = 0";
        $params = ['value' => $value];
        
        if ($excludeId !== null) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = $excludeId;
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchColumn() > 0;
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Soft delete (mettre delete = 1)
 */
function softDelete($table, $id) {
    try {
        global $pdo;
        $stmt = $pdo->prepare("UPDATE {$table} SET delete = 1, updated_at = NOW() WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    } catch (PDOException $e) {
        error_log("Erreur softDelete: " . $e->getMessage());
        return false;
    }
}

/**
 * Récupère une valeur unique
 */
function getSingleValue($sql, $params = []) {
    try {
        global $pdo;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Erreur getSingleValue: " . $e->getMessage());
        return null;
    }
}

// ============================================
// 10. LOGS ET DÉBOGAGE
// ============================================

/**
 * Journalise une action utilisateur
 */
function logActivity($action, $details = '') {
    $userId = $_SESSION['user_id'] ?? 0;
    $username = $_SESSION['username'] ?? 'anonymous';
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    
    $logMessage = sprintf(
        "[%s] User: %s (ID:%d) | IP: %s | Action: %s | Details: %s",
        date('Y-m-d H:i:s'),
        $username,
        $userId,
        $ip,
        $action,
        $details
    );
    
    error_log($logMessage);
}

/**
 * Affiche les données en format lisible (debug)
 */
function debug($data) {
    echo '<pre style="background:#1a1a1a;color:#d4af37;padding:1rem;border-radius:8px;font-size:0.85rem;overflow:auto;max-height:500px;">';
    print_r($data);
    echo '</pre>';
}

// ============================================
// 11. INITIALISATION (À APPELER DANS CHAQUE PAGE ADMIN)
// ============================================

/**
 * Initialise l'environnement pour les pages d'administration
 * Vérifie la connexion, la session, etc.
 */
function initAdminPage($requiredRole = null) {
    // Vérifier la connexion à la base de données
    global $pdo, $error_message;
    
    if (!empty($error_message)) {
        // Problème de connexion BDD
        if (isAjaxRequest()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $error_message]);
            exit;
        }
        die("<div style='padding:2rem;text-align:center;font-family:sans-serif;'><h2>Erreur système</h2><p>{$error_message}</p></div>");
    }
    
    // Vérifier l'authentification
    requireLogin();
    
    // Vérifier le rôle si spécifié
    if ($requiredRole !== null) {
        if (is_array($requiredRole)) {
            requireAnyRole($requiredRole);
        } else {
            requireRole($requiredRole);
        }
    }
}
?>