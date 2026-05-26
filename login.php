<?php
/**
 * ============================================
 * PAGE DE CONNEXION - VIVACITÉ GRILL
 * ============================================
 * Deux modes : Administration et Livreur
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';

// Si déjà connecté, rediriger
if (isLoggedIn()) {
    $redirectPages = [
        'admin'   => 'views/dashboard.php',
        'manager' => 'views/commandes.php',
        'pdg'     => 'views/dashboard.php',
        'serveur' => 'views/livreur.php'
    ];
    $redirectUrl = $redirectPages[$_SESSION['user_role']] ?? 'views/dashboard.php';
    header('Location: ' . $redirectUrl);
    exit;
}

// Récupérer les messages d'erreur
$error = $_GET['error'] ?? '';
$errorMessage = '';
if ($error === 'credentials') {
    $errorMessage = 'Identifiants incorrects. Veuillez réessayer.';
} elseif ($error === 'session') {
    $errorMessage = 'Session expirée. Veuillez vous reconnecter.';
} elseif ($error === 'livreur_credentials') {
    $errorMessage = 'Email ou mot de passe incorrect.';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vivacité Grill - Connexion</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,400&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg: #f3efe8;
            --surface: rgba(255,255,255,0.92);
            --border: rgba(17,17,17,0.12);
            --accent: #c5922f;
            --accent-light: #d4af37;
            --shadow: 0 20px 45px rgba(0,0,0,0.12);
            --danger: #ef4444;
            --success: #22c55e;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        html { font-family: 'Inter', sans-serif; scroll-behavior: smooth; }

        body {
            min-height: 100vh;
            background: linear-gradient(180deg, #0a0a0a 0%, #1a1a2e 80%);
            color: #ffffff;
        }

        body.light {
            background: var(--bg);
            color: #111111;
        }

        /* ===== HEADER ===== */
        .login-header {
            padding: 12px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(255,255,255,0.05);
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        body.light .login-header {
            background: rgba(255,255,255,0.8);
            border-bottom: 1px solid rgba(0,0,0,0.1);
        }

        .header-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }

        .header-logo img {
            height: 36px;
            width: auto;
        }

        .header-logo span {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--accent-light);
        }

        .header-actions {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .btn-header {
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 0.82rem;
            font-weight: 500;
            cursor: pointer;
            border: 1px solid rgba(255,255,255,0.2);
            background: transparent;
            color: #fff;
            transition: all 0.2s;
            font-family: inherit;
        }

        body.light .btn-header {
            border-color: rgba(0,0,0,0.2);
            color: #111;
        }

        .btn-header:hover {
            background: rgba(255,255,255,0.1);
        }

        body.light .btn-header:hover {
            background: rgba(0,0,0,0.05);
        }

        .theme-toggle {
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 0.82rem;
            cursor: pointer;
            border: 1px solid rgba(255,255,255,0.2);
            background: transparent;
            color: #fff;
            transition: all 0.2s;
            font-family: inherit;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        body.light .theme-toggle {
            border-color: rgba(0,0,0,0.2);
            color: #111;
        }

        /* ===== BREADCRUMB ===== */
        .breadcrumb-bar {
            padding: 12px 24px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.82rem;
            color: rgba(255,255,255,0.6);
            background: rgba(255,255,255,0.03);
        }

        body.light .breadcrumb-bar {
            color: rgba(0,0,0,0.6);
            background: rgba(0,0,0,0.03);
        }

        .breadcrumb-bar i {
            font-size: 0.65rem;
        }

        .breadcrumb-bar .active {
            color: var(--accent-light);
            font-weight: 500;
        }

        body.light .breadcrumb-bar .active {
            color: var(--accent);
        }

        /* ===== MAIN LAYOUT ===== */
        .login-screen {
            min-height: calc(100vh - 100px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            gap: 3rem;
            flex-wrap: wrap;
        }

        /* ===== TABS ===== */
        .tabs-container {
            text-align: center;
            margin-bottom: 1rem;
        }

        .tab-btn {
            padding: 10px 24px;
            border-radius: 8px 8px 0 0;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            border: 1px solid rgba(255,255,255,0.15);
            background: rgba(255,255,255,0.05);
            color: rgba(255,255,255,0.7);
            transition: all 0.2s;
            font-family: inherit;
            margin: 0 4px;
        }

        body.light .tab-btn {
            border-color: rgba(0,0,0,0.15);
            background: rgba(0,0,0,0.03);
            color: rgba(0,0,0,0.7);
        }

        .tab-btn.active {
            background: rgba(255,255,255,0.15);
            color: var(--accent-light);
            border-bottom: 2px solid var(--accent-light);
            font-weight: 600;
        }

        body.light .tab-btn.active {
            background: rgba(255,255,255,0.9);
            color: var(--accent);
            border-bottom: 2px solid var(--accent);
        }

        .tab-btn i {
            margin-right: 6px;
        }

        /* ===== LOGIN BOX ===== */
        .login-box {
            width: min(100%, 440px);
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(18px);
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 24px;
            box-shadow: var(--shadow);
            padding: 2.5rem;
            position: relative;
            transition: all 0.3s ease;
        }

        body.light .login-box {
            background: var(--surface);
            border-color: rgba(17,17,17,0.12);
        }

        .login-box::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(197,146,47,0.18), transparent 60%);
            border-radius: 24px;
            pointer-events: none;
        }

        .login-logo {
            width: 100px;
            margin: 0 auto 1.5rem;
            display: block;
            position: relative;
            z-index: 1;
        }

        .login-box h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.2rem;
            text-align: center;
            color: #f6d29f;
            margin-bottom: 0.3rem;
            position: relative;
            z-index: 1;
        }

        body.light .login-box h1 {
            color: #8b6a2e;
        }

        .login-box .subtitle {
            font-size: 0.9rem;
            text-align: center;
            color: rgba(255,255,255,0.65);
            margin-bottom: 1.5rem;
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        body.light .login-box .subtitle {
            color: #666;
        }

        /* ===== ALERT ===== */
        .alert {
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 1rem;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 8px;
            position: relative;
            z-index: 1;
        }

        .alert-error {
            background: rgba(239,68,68,0.15);
            border: 1px solid rgba(239,68,68,0.3);
            color: #fca5a5;
        }

        body.light .alert-error {
            background: rgba(239,68,68,0.1);
            color: #dc2626;
        }

        /* ===== FORM ===== */
        .form-group {
            margin-bottom: 1.25rem;
            position: relative;
            z-index: 1;
        }

        label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: rgba(255,255,255,0.86);
            margin-bottom: 0.5rem;
        }

        body.light label {
            color: #333;
        }

        .input-icon {
            position: relative;
        }

        .input-icon i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255,255,255,0.4);
            font-size: 0.9rem;
        }

        body.light .input-icon i {
            color: rgba(0,0,0,0.3);
        }

        input {
            width: 100%;
            padding: 12px 14px 12px 42px;
            border-radius: 12px;
            border: 1px solid var(--border);
            background: rgba(255,255,255,0.1);
            color: #ffffff;
            font-size: 0.95rem;
            transition: all 0.25s ease;
            font-family: 'Inter', sans-serif;
        }

        body.light input {
            background: #f7f2ec;
            color: #111;
            border-color: rgba(0,0,0,0.15);
        }

        input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 4px rgba(197,146,47,0.12);
        }

        input::placeholder {
            color: rgba(255,255,255,0.3);
        }

        body.light input::placeholder {
            color: rgba(0,0,0,0.3);
        }

        .btn-login {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 12px;
            background: var(--accent);
            color: #111;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            letter-spacing: 0.03em;
            transition: transform 0.2s ease, filter 0.2s ease;
            position: relative;
            z-index: 1;
            font-family: 'Inter', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-login:hover {
            transform: translateY(-1px);
            filter: brightness(1.08);
        }

        .btn-login:active {
            transform: scale(0.98);
        }

        .login-footer {
            text-align: center;
            margin-top: 1.5rem;
            position: relative;
            z-index: 1;
            font-size: 0.82rem;
            color: rgba(255,255,255,0.5);
        }

        body.light .login-footer {
            color: rgba(0,0,0,0.5);
        }

        .login-footer a {
            color: var(--accent-light);
            text-decoration: none;
            font-weight: 500;
        }

        body.light .login-footer a {
            color: var(--accent);
        }

        /* ===== INFO CARD ===== */
        .info-card {
            width: min(100%, 320px);
            text-align: center;
            padding: 2rem;
            background: rgba(255,255,255,0.05);
            border-radius: 20px;
            border: 1px solid rgba(255,255,255,0.1);
        }

        body.light .info-card {
            background: rgba(255,255,255,0.8);
            border-color: rgba(0,0,0,0.1);
        }

        .info-card i {
            font-size: 2.5rem;
            color: var(--accent-light);
            margin-bottom: 1rem;
        }

        .info-card h3 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.4rem;
            margin-bottom: 0.5rem;
            color: #f6d29f;
        }

        body.light .info-card h3 {
            color: #8b6a2e;
        }

        .info-card p {
            font-size: 0.85rem;
            color: rgba(255,255,255,0.6);
            line-height: 1.5;
        }

        body.light .info-card p {
            color: #666;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .login-screen {
                flex-direction: column;
                padding: 1.5rem;
            }

            .info-card {
                width: 100%;
                max-width: 440px;
            }

            .login-box {
                padding: 1.8rem;
                border-radius: 20px;
            }

            .login-box h1 {
                font-size: 1.8rem;
            }

            .breadcrumb-bar {
                padding: 10px 16px;
                font-size: 0.75rem;
            }
        }
    </style>
</head>
<body>
    <!-- HEADER -->
    <div class="login-header">
        <a href="index.php" class="header-logo">
            <img src="assets/img/LogoViva.png" alt="Vivacité Grill">
            <span>VIVACITÉ GRILL</span>
        </a>
        <div class="header-actions">
            <a href="index.php" class="btn-header">
                <i class="fas fa-home"></i> Accueil
            </a>
            <button class="theme-toggle" id="themeToggle">
                <i class="fas fa-moon"></i> Mode clair
            </button>
        </div>
    </div>

    <!-- BREADCRUMB -->
    <div class="breadcrumb-bar">
        <a href="index.php" style="color:inherit;text-decoration:none;">Accueil</a>
        <i class="fas fa-chevron-right"></i>
        <span id="breadcrumbActive" class="active">Administration</span>
    </div>

    <!-- MAIN -->
    <div class="login-screen">
        <!-- FORMULAIRE PRINCIPAL -->
        <div class="login-box" id="loginBox">
            <!-- TABS -->
            <div class="tabs-container">
                <button class="tab-btn active" data-tab="admin" onclick="switchTab('admin')">
                    <i class="fas fa-lock"></i> Administration
                </button>
                <button class="tab-btn" data-tab="livreur" onclick="switchTab('livreur')">
                    <i class="fas fa-motorcycle"></i> Livraison
                </button>
            </div>

            <img src="assets/img/LogoViva.png" alt="Vivacité Grill" class="login-logo">
            <h1 id="formTitle">Administration</h1>
            <p class="subtitle" id="formSubtitle">
                <i class="fas fa-shield-alt"></i> Espace réservé au personnel
            </p>

            <!-- Message d'erreur -->
            <?php if ($errorMessage): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $errorMessage; ?>
            </div>
            <?php endif; ?>

            <!-- FORMULAIRE ADMIN -->
            <form id="formAdmin" action="models/login.php" method="post">
                <input type="hidden" name="login_type" value="admin">
                <div class="form-group">
                    <label for="username">Identifiant</label>
                    <div class="input-icon">
                        <i class="fas fa-user"></i>
                        <input id="username" name="username" type="text" placeholder="Votre identifiant" required autocomplete="username">
                    </div>
                </div>
                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <div class="input-icon">
                        <i class="fas fa-key"></i>
                        <input id="password" name="password" type="password" placeholder="••••••••" required autocomplete="current-password">
                    </div>
                </div>
                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Se connecter
                </button>
            </form>

            <!-- FORMULAIRE LIVREUR (caché par défaut) -->
            <form id="formLivreur" action="models/login.php" method="post" style="display:none;">
                <input type="hidden" name="login_type" value="livreur">
                <div class="form-group">
                    <label for="livreurEmail">Email</label>
                    <div class="input-icon">
                        <i class="fas fa-envelope"></i>
                        <input id="livreurEmail" name="email" type="email" placeholder="Votre adresse email" autocomplete="email">
                    </div>
                </div>
                <div class="form-group">
                    <label for="livreurPassword">Mot de passe</label>
                    <div class="input-icon">
                        <i class="fas fa-key"></i>
                        <input id="livreurPassword" name="password" type="password" placeholder="••••••••" autocomplete="current-password">
                    </div>
                </div>
                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Accéder à mes livraisons
                </button>
            </form>

            <div class="login-footer">
                <a href="index.php"><i class="fas fa-arrow-left"></i> Retour au restaurant</a>
            </div>
        </div>

        <!-- CARTE INFO -->
        <div class="info-card" id="infoCard">
            <i class="fas fa-shield-alt"></i>
            <h3>Espace Administration</h3>
            <p>Accès réservé aux gérants et administrateurs du restaurant. Gérez vos commandes, votre personnel et vos finances.</p>
        </div>
    </div>

    <script>
        // ===== THÈME =====
        const themeToggle = document.getElementById('themeToggle');
        const savedTheme = localStorage.getItem('vivaciteTheme');
        
        function applyTheme(theme) {
            document.body.classList.toggle('light', theme === 'light');
            const icon = themeToggle.querySelector('i');
            if (theme === 'light') {
                icon.className = 'fas fa-sun';
                themeToggle.innerHTML = '<i class="fas fa-sun"></i> Mode sombre';
            } else {
                icon.className = 'fas fa-moon';
                themeToggle.innerHTML = '<i class="fas fa-moon"></i> Mode clair';
            }
            localStorage.setItem('vivaciteTheme', theme);
        }
        
        applyTheme(savedTheme === 'light' ? 'light' : 'dark');
        themeToggle.addEventListener('click', () => {
            applyTheme(document.body.classList.contains('light') ? 'dark' : 'light');
        });

        // ===== SWITCH TABS =====
        function switchTab(tab) {
            const formAdmin = document.getElementById('formAdmin');
            const formLivreur = document.getElementById('formLivreur');
            const formTitle = document.getElementById('formTitle');
            const formSubtitle = document.getElementById('formSubtitle');
            const breadcrumbActive = document.getElementById('breadcrumbActive');
            const infoCard = document.getElementById('infoCard');
            const tabs = document.querySelectorAll('.tab-btn');

            // Mettre à jour les boutons
            tabs.forEach(t => t.classList.toggle('active', t.dataset.tab === tab));

            if (tab === 'admin') {
                formAdmin.style.display = 'block';
                formLivreur.style.display = 'none';
                formTitle.textContent = 'Administration';
                formSubtitle.innerHTML = '<i class="fas fa-shield-alt"></i> Espace réservé au personnel';
                breadcrumbActive.textContent = 'Administration';
                infoCard.innerHTML = `
                    <i class="fas fa-shield-alt"></i>
                    <h3>Espace Administration</h3>
                    <p>Accès réservé aux gérants et administrateurs du restaurant. Gérez vos commandes, votre personnel et vos finances.</p>`;
                
                // Focus sur le champ identifiant
                setTimeout(() => document.getElementById('username').focus(), 100);
            } else {
                formAdmin.style.display = 'none';
                formLivreur.style.display = 'block';
                formTitle.textContent = 'Espace Livreur';
                formSubtitle.innerHTML = '<i class="fas fa-motorcycle"></i> Connectez-vous pour voir vos livraisons';
                breadcrumbActive.textContent = 'Livraison';
                infoCard.innerHTML = `
                    <i class="fas fa-motorcycle"></i>
                    <h3>Espace Livreur</h3>
                    <p>Connectez-vous avec votre email et votre mot de passe pour accéder à vos livraisons assignées et gérer vos courses.</p>`;
                
                // Focus sur le champ email
                setTimeout(() => document.getElementById('livreurEmail').focus(), 100);
            }

            // Effacer les messages d'erreur dans l'URL
            if (window.history.replaceState) {
                window.history.replaceState({}, '', 'login.php');
            }
            
            // Retirer l'alerte d'erreur
            const alert = document.querySelector('.alert');
            if (alert) alert.remove();
        }

        // Vérifier si on vient d'une erreur livreur pour afficher l'onglet livreur
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('error') === 'livreur_credentials') {
            switchTab('livreur');
        }

        // Raccourci : Entrée pour soumettre
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && e.target.tagName === 'INPUT') {
                const activeForm = document.getElementById('formAdmin').style.display !== 'none' ? 'formAdmin' : 'formLivreur';
                // Le formulaire se soumet naturellement avec le bouton submit
            }
        });
    </script>
</body>
</html>