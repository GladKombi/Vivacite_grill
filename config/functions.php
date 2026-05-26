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
 * 8. Pagination
 * 9. Fonctions BDD utilitaires
 * 10. Logs et débogage
 * 11. Initialisation
 */

// ============================================
// 0. CHARGEMENT DES DÉPENDANCES
// ============================================
require_once __DIR__ . '/toast.php';

// ============================================
// 1. AUTHENTIFICATION & SESSIONS
// ============================================

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isSessionExpired() {
    if (!isLoggedIn()) return true;
    
    $timeout = 7200;
    if (isset($_SESSION['logged_in_at']) && (time() - $_SESSION['logged_in_at'] > $timeout)) {
        logoutUser();
        return true;
    }
    
    $_SESSION['logged_in_at'] = time();
    return false;
}

function logoutUser() {
    $_SESSION = [];
    
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
    }
    
    session_destroy();
}

function requireLogin() {
    if (!isLoggedIn() || isSessionExpired()) {
        $loginUrl = getBaseUrl() . '/login.php';
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: ' . $loginUrl . '?error=session');
        exit;
    }
}

function getBaseUrl() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
    return $protocol . $host . $scriptDir;
}

// ============================================
// 2. RÔLES & PERMISSIONS (AJOUT LIVREUR)
// ============================================

function hasRole($role) {
    return isLoggedIn() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

function hasAnyRole(array $roles) {
    return isLoggedIn() && isset($_SESSION['user_role']) && in_array($_SESSION['user_role'], $roles);
}

function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        toastError("Accès non autorisé.");
        header('Location: ' . getBaseUrl() . '/views/dashboard.php');
        exit;
    }
}

function requireAnyRole(array $roles) {
    requireLogin();
    if (!hasAnyRole($roles)) {
        toastError("Accès non autorisé.");
        header('Location: ' . getBaseUrl() . '/views/dashboard.php');
        exit;
    }
}

function isAdmin() { return hasRole('admin'); }
function isManager() { return hasRole('manager'); }
function isPDG() { return hasRole('pdg'); }
function isLivreur() { return hasRole('livreur'); }

function getRoleLabel($role = null) {
    if ($role === null) {
        $role = $_SESSION['user_role'] ?? 'guest';
    }
    
    $labels = [
        'admin'   => 'Administrateur',
        'manager' => 'Manager',
        'pdg'     => 'PDG',
        'serveur' => 'Serveur',
        'livreur' => 'Livreur',
        'guest'   => 'Invité'
    ];
    
    return $labels[$role] ?? ucfirst($role);
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    
    try {
        global $pdo;
        if (!isset($pdo) || $pdo === null) return null;
        
        // Vérifier si c'est un livreur (stocké dans employes, pas dans utilisateurs)
        if ($_SESSION['user_role'] === 'livreur') {
            $stmt = $pdo->prepare("
                SELECT e.*, p.nom_poste
                FROM employes e
                JOIN contrats ct ON e.id = ct.employe_id AND ct.statut = 'actif'
                JOIN postes p ON ct.poste_id = p.id
                WHERE e.id = :id AND e.`delete` = 0
                LIMIT 1
            ");
            $stmt->execute(['id' => $_SESSION['user_id']]);
            $user = $stmt->fetch();
            
            if ($user) {
                $user['role'] = 'livreur';
                $user['role_label'] = 'Livreur';
                $user['nom_utilisateur'] = $user['email'];
                $user['full_name'] = trim(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? ''));
                $user['initials'] = strtoupper(substr($user['prenom'] ?? '', 0, 1) . substr($user['nom'] ?? '', 0, 1));
            }
            
            return $user;
        }
        
        // Utilisateur standard (admin, manager, pdg, serveur)
        $stmt = $pdo->prepare("
            SELECT u.*, e.nom, e.prenom, e.email, e.telephone, e.statut
            FROM utilisateurs u
            LEFT JOIN employes e ON u.employe_id = e.id
            WHERE u.id = :id AND u.`delete` = 0
            LIMIT 1
        ");
        $stmt->execute(['id' => $_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if ($user) {
            $user['role_label'] = getRoleLabel($user['role']);
            $user['initials'] = strtoupper(substr($user['nom_utilisateur'], 0, 2));
            $user['full_name'] = trim(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? ''));
            if (empty($user['full_name'])) $user['full_name'] = $user['nom_utilisateur'];
        }
        
        return $user;
    } catch (PDOException $e) {
        error_log("Erreur getCurrentUser: " . $e->getMessage());
        return null;
    }
}

function getUserInitials() {
    $user = getCurrentUser();
    if ($user) {
        if (!empty($user['initials'])) return $user['initials'];
        if (!empty($user['nom_utilisateur'])) return strtoupper(substr($user['nom_utilisateur'], 0, 2));
    }
    return '??';
}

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
            'commandes', 'plan_salle', 'nouvelle_commande'
        ],
        'livreur' => [
            'livreur'
        ]
    ];
    
    return $permissions[$role] ?? [];
}

function canAccess($feature) {
    if (!isLoggedIn()) return false;
    $role = $_SESSION['user_role'] ?? 'guest';
    $permissions = getRolePermissions($role);
    return in_array($feature, $permissions);
}

// ============================================
// 3. MESSAGES TOAST
// ============================================

function toastSuccess($message, $title = '') { addToast('success', $message, $title); }
function toastError($message, $title = '') { addToast('error', $message, $title); }
function toastWarning($message, $title = '') { addToast('warning', $message, $title); }
function toastInfo($message, $title = '') { addToast('info', $message, $title); }

function renderToasts() {
    $toasts = getToasts();
    if (empty($toasts)) return '';
    $json = json_encode($toasts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    return "<script id=\"toastData\" type=\"application/json\">{$json}</script>";
}

// ============================================
// 4. SÉCURITÉ & VALIDATION
// ============================================

function h($string) { return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8'); }
function clean($string) { return htmlspecialchars(trim(stripslashes($string ?? '')), ENT_QUOTES, 'UTF-8'); }
function isValidEmail($email) { return filter_var($email, FILTER_VALIDATE_EMAIL) !== false; }

function isValidPhone($phone) {
    $phone = preg_replace('/[^0-9+]/', '', $phone);
    return preg_match('/^(\+33|0)[1-9](\d{2}){4}$/', $phone);
}

function generateCsrfToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken($token) {
    if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) return false;
    unset($_SESSION['csrf_token']);
    return true;
}

function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . h(generateCsrfToken()) . '">';
}

function isAjaxRequest() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

// ============================================
// 5. UTILITAIRES HTML
// ============================================

function statusBadge($status, $type = 'employe') {
    $badges = [
        'employe' => [
            'actif' => ['class' => 'status-actif', 'label' => 'Actif'],
            'conges' => ['class' => 'status-conges', 'label' => 'En congés'],
            'inactif' => ['class' => 'status-inactif', 'label' => 'Inactif'],
        ],
        'commande' => [
            'en_attente' => ['class' => 'status-warning', 'label' => 'En attente'],
            'confirmee' => ['class' => 'status-info', 'label' => 'Confirmée'],
            'prete' => ['class' => 'status-info', 'label' => 'Prête'],
            'servie' => ['class' => 'status-actif', 'label' => 'Servie'],
            'en_livraison' => ['class' => 'status-info', 'label' => 'En livraison'],
            'livree' => ['class' => 'status-actif', 'label' => 'Livrée'],
            'annulee' => ['class' => 'status-inactif', 'label' => 'Annulée'],
            'payee' => ['class' => 'status-actif', 'label' => 'Payée'],
        ],
        'paiement' => [
            'en_attente' => ['class' => 'status-warning', 'label' => 'En attente'],
            'paye' => ['class' => 'status-actif', 'label' => 'Payé'],
            'annule' => ['class' => 'status-inactif', 'label' => 'Annulé'],
        ]
    ];
    
    $config = $badges[$type][$status] ?? ['class' => 'status-default', 'label' => ucfirst($status)];
    return sprintf('<span class="status-badge %s">%s</span>', $config['class'], $config['label']);
}

// ============================================
// 6. DATES & FORMATAGE
// ============================================

function formatDate($date, $format = 'long') {
    if (empty($date)) return '—';
    $dt = new DateTime($date);
    $formatter = new IntlDateFormatter('fr_FR', IntlDateFormatter::NONE, IntlDateFormatter::NONE, date_default_timezone_get(), IntlDateFormatter::GREGORIAN);
    
    switch ($format) {
        case 'short': $formatter->setPattern('dd/MM/yyyy'); break;
        case 'long': $formatter->setPattern('d MMMM yyyy'); break;
        case 'datetime': $formatter->setPattern('dd/MM/yyyy à HH:mm'); break;
        case 'full': $formatter->setPattern('EEEE d MMMM yyyy'); break;
        case 'time': $formatter->setPattern('HH:mm'); break;
        case 'month': $formatter->setPattern('MMMM yyyy'); break;
        default: $formatter->setPattern($format);
    }
    
    return $formatter->format($dt);
}

function timeAgo($datetime) {
    $now = new DateTime();
    $date = new DateTime($datetime);
    $interval = $now->diff($date);
    
    if ($interval->y > 0) return 'Il y a ' . $interval->y . ' an' . ($interval->y > 1 ? 's' : '');
    if ($interval->m > 0) return 'Il y a ' . $interval->m . ' mois';
    if ($interval->d > 0) {
        if ($interval->d == 1) return 'Hier';
        if ($interval->d == 2) return 'Avant-hier';
        return 'Il y a ' . $interval->d . ' jours';
    }
    if ($interval->h > 0) return 'Il y a ' . $interval->h . ' heure' . ($interval->h > 1 ? 's' : '');
    if ($interval->i > 0) return 'Il y a ' . $interval->i . ' minute' . ($interval->i > 1 ? 's' : '');
    return "À l'instant";
}

function formatMoney($amount) {
    if ($amount === null || $amount === '') return '—';
    return number_format((float)$amount, 0, ',', ' ') . ' Fc';
}

function formatPhone($phone) {
    $phone = preg_replace('/[^0-9+]/', '', $phone);
    if (strlen($phone) === 10) {
        return substr($phone, 0, 2) . ' ' . substr($phone, 2, 2) . ' ' . substr($phone, 4, 2) . ' ' . substr($phone, 6, 2) . ' ' . substr($phone, 8, 2);
    }
    return $phone;
}

function getMonthName($monthNumber) {
    $months = [1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril', 5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août', 9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'];
    return $months[(int)$monthNumber] ?? 'Inconnu';
}

// ============================================
// 7. GESTION DES FICHIERS
// ============================================

function uploadImage($file, $subfolder = '') {
    if ($file['error'] !== UPLOAD_ERR_OK) return null;
    
    $maxSize = 5242880;
    if ($file['size'] > $maxSize) return null;
    
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    if (!in_array($mimeType, $allowedTypes)) return null;
    
    $uploadDir = __DIR__ . '/../assets/uploads/';
    if ($subfolder) $uploadDir .= $subfolder . '/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $destination = $uploadDir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return 'assets/uploads/' . ($subfolder ? $subfolder . '/' : '') . $filename;
    }
    return null;
}

function deleteUploadedFile($path) {
    $fullPath = __DIR__ . '/../' . $path;
    if (file_exists($fullPath) && is_file($fullPath)) return unlink($fullPath);
    return false;
}

// ============================================
// 8. PAGINATION
// ============================================

function getPagination($totalItems, $currentPage = 1, $perPage = 10) {
    $totalPages = max(1, ceil($totalItems / $perPage));
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $perPage;
    
    return [
        'total_items' => $totalItems, 'total_pages' => $totalPages,
        'current_page' => $currentPage, 'per_page' => $perPage,
        'offset' => $offset, 'has_previous' => $currentPage > 1,
        'has_next' => $currentPage < $totalPages,
        'previous_page' => $currentPage - 1, 'next_page' => $currentPage + 1,
        'from' => $totalItems > 0 ? $offset + 1 : 0,
        'to' => min($offset + $perPage, $totalItems)
    ];
}

// ============================================
// 9. FONCTIONS BDD UTILITAIRES
// ============================================

function tableExists($tableName) {
    try {
        global $pdo;
        $stmt = $pdo->prepare("SHOW TABLES LIKE :table");
        $stmt->execute(['table' => $tableName]);
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) { return false; }
}

function recordExists($table, $column, $value, $excludeId = null) {
    try {
        global $pdo;
        $sql = "SELECT COUNT(*) FROM {$table} WHERE {$column} = :value AND `delete` = 0";
        $params = ['value' => $value];
        if ($excludeId !== null) { $sql .= " AND id != :exclude_id"; $params['exclude_id'] = $excludeId; }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    } catch (PDOException $e) { return false; }
}

function softDelete($table, $id) {
    try {
        global $pdo;
        $stmt = $pdo->prepare("UPDATE {$table} SET `delete` = 1 WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    } catch (PDOException $e) { return false; }
}

function getSingleValue($sql, $params = []) {
    try {
        global $pdo;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    } catch (PDOException $e) { return null; }
}

// ============================================
// 10. LOGS ET DÉBOGAGE
// ============================================

function logActivity($action, $details = '') {
    $userId = $_SESSION['user_id'] ?? 0;
    $username = $_SESSION['user_name'] ?? ($_SESSION['username'] ?? 'anonymous');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $logMessage = sprintf("[%s] User: %s (ID:%d) | IP: %s | Action: %s | Details: %s", date('Y-m-d H:i:s'), $username, $userId, $ip, $action, $details);
    error_log($logMessage);
}

function debug($data) {
    echo '<pre style="background:#1a1a1a;color:#d4af37;padding:1rem;border-radius:8px;font-size:0.85rem;overflow:auto;max-height:500px;">';
    print_r($data);
    echo '</pre>';
}

// ============================================
// 11. INITIALISATION (CORRIGÉE POUR LIVREUR)
// ============================================

/**
 * Initialise l'environnement pour les pages d'administration
 * Accepte les rôles : admin, manager, pdg, serveur, livreur
 */
function initAdminPage($requiredRole = null) {
    global $pdo, $error_message;
    
    // Vérifier la connexion BDD
    if (!empty($error_message)) {
        if (isAjaxRequest()) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $error_message]);
            exit;
        }
        die("<div style='padding:2rem;text-align:center;font-family:sans-serif;'><h2>Erreur système</h2><p>{$error_message}</p></div>");
    }
    
    // Vérifier l'authentification
    requireLogin();
    
    // Récupérer le rôle actuel
    $currentRole = $_SESSION['user_role'] ?? 'guest';
    
    // Si le rôle est 'livreur', il ne peut accéder qu'à livreur.php
    if ($currentRole === 'livreur') {
        $currentPage = basename($_SERVER['PHP_SELF']);
        if ($currentPage !== 'livreur.php') {
            header('Location: livreur.php');
            exit;
        }
        return true;
    }
    
    // Pour les autres rôles, vérifier les permissions
    if ($requiredRole !== null) {
        if (is_array($requiredRole)) {
            // Ajouter 'admin' et 'manager' par défaut
            $allowedRoles = array_merge($requiredRole, ['admin', 'manager']);
            if (!hasAnyRole(array_unique($allowedRoles))) {
                toastError("Accès non autorisé.");
                header('Location: dashboard.php');
                exit;
            }
        } else {
            if (!hasAnyRole([$requiredRole, 'admin', 'manager'])) {
                toastError("Accès non autorisé.");
                header('Location: dashboard.php');
                exit;
            }
        }
    }
}