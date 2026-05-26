<?php

/**
 * ============================================
 * MENU LATÉRAL DYNAMIQUE - VIVACITÉ GRILL
 * ============================================
 * 
 * Variables attendues (définies dans la page parente) :
 * - $menus           : tableau des sections et items du menu
 * - $accessibleMenus : tableau des IDs de menus accessibles
 * - $currentUser     : infos de l'utilisateur connecté
 * - $currentPage     : (optionnel) page active pour le highlight
 */

// Sécurité : s'assurer que les variables existent
if (!isset($currentUser) || empty($currentUser)) {
    $currentUser = getCurrentUser();
}

if (!isset($_SESSION)) {
    @session_start();
}

if (!isset($accessibleMenus) || !is_array($accessibleMenus)) {
    $role = $currentUser['role'] ?? $_SESSION['user_role'] ?? 'guest';
    $accessibleMenus = getRolePermissions($role);
}

if (!isset($menus) || !is_array($menus) || empty($menus)) {
    $menus = [
        'Gestion' => [
            ['id' => 'dashboard',  'icon' => 'fas fa-chart-line', 'label' => 'Tableau de bord', 'link' => 'dashboard.php'],
            ['id' => 'commandes',  'icon' => 'fas fa-utensils',   'label' => 'Commandes',       'link' => 'commandes.php'],
            ['id' => 'plan_salle', 'icon' => 'fas fa-chair',      'label' => 'Plan de salle',   'link' => 'plan-salle.php'],
            ['id' => 'carte_menu', 'icon' => 'fas fa-book-open',  'label' => 'Carte & Menu',    'link' => 'carte-menu.php'],
        ],
        'Opérations' => [
            ['id' => 'clients',    'icon' => 'fas fa-users',       'label' => 'Clients',        'link' => 'clients.php'],
            ['id' => 'livraisons', 'icon' => 'fas fa-motorcycle',  'label' => 'Livraisons',     'link' => 'livraisons.php'],
            ['id' => 'personnel',  'icon' => 'fas fa-user-tie',    'label' => 'Personnel',      'link' => 'personnel.php'],
        ],
        'Finances' => [
            ['id' => 'comptabilite', 'icon' => 'fas fa-coins', 'label' => 'Comptabilité',   'link' => 'comptabilite.php'],
            ['id' => 'analytics',    'icon' => 'fas fa-chart-pie', 'label' => 'Analytics',      'link' => 'analytics.php'],
        ]
    ];
}

// Déterminer la page courante
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<aside class="sidebar">
    <div class="sidebar-header">
        <div class="logo">
            <img src="../assets/img/LogoViva.png" alt="Vivacité Grill">
            <span class="logo-text">Vivacité Grill</span>
        </div>
        <button class="sidebar-close" id="sidebarClose" aria-label="Fermer le menu">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <?php if (in_array('commandes', $accessibleMenus)): ?>
        <button class="new-chat-btn" onclick="window.location.href='../commandes.php?action=new'">
            <i class="fas fa-plus"></i>
            Nouvelle commande
        </button>
    <?php endif; ?>

    <nav class="sidebar-nav">
        <?php foreach ($menus as $section => $items): ?>
            <?php
            $sectionHtml = '';
            foreach ($items as $item) {
                // Vérifier si l'utilisateur a accès à ce menu
                if (in_array($item['id'], $accessibleMenus)) {
                    $isActive = ($currentPage === basename($item['link'])) ? ' active' : '';
                    $sectionHtml .= '<a class="nav-item' . $isActive . '" href="' . h($item['link']) . '">';
                    $sectionHtml .= '<i class="' . h($item['icon']) . '"></i>';
                    $sectionHtml .= '<span>' . h($item['label']) . '</span>';
                    $sectionHtml .= '</a>';
                }
            }
            // N'afficher la section que si elle contient au moins un élément
            if (!empty($sectionHtml)):
            ?>
                <div class="nav-section">
                    <div class="nav-section-title"><?php echo h($section); ?></div>
                    <?php echo $sectionHtml; ?>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar">
                <?php echo h($currentUser['initials'] ?? getUserInitials()); ?>
            </div>
            <div class="user-info">
                <div class="user-name">
                    <?php echo h($currentUser['nom_utilisateur'] ?? 'Utilisateur'); ?>
                </div>
                <div class="user-role">
                    <?php echo h($currentUser['role_label'] ?? getRoleLabel($currentUser['role'] ?? null)); ?>
                </div>
            </div>
            <a href="../models/logout.php"
                style="color: rgba(255,255,255,0.3); font-size: 0.8rem;"
                title="Déconnexion">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>
</aside>
