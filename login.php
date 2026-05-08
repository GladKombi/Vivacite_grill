<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vivacité Grill - Connexion</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,400&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f3efe8;
            --surface: rgba(255,255,255,0.92);
            --border: rgba(17,17,17,0.12);
            --accent: #c5922f;
            --shadow: 0 20px 45px rgba(0,0,0,0.12);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            font-family: 'Inter', sans-serif;
            scroll-behavior: smooth;
        }

        body {
            min-height: 100vh;
            background: linear-gradient(180deg, #0a0a0a 0%, #1a1a2e 80%);
            color: #ffffff;
        }

        body.light {
            background: var(--bg);
            color: #111111;
        }

        .login-screen {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }

        .login-box {
            width: min(100%, 440px);
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(18px);
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 24px;
            box-shadow: var(--shadow);
            padding: 2.5rem;
            position: relative;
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
            width: 110px;
            margin: 0 auto 1.5rem;
            display: block;
            position: relative;
            z-index: 1;
        }

        .login-box h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.4rem;
            text-align: center;
            color: #f6d29f;
            margin-bottom: 0.3rem;
            position: relative;
            z-index: 1;
        }

        body.light .login-box h1 {
            color: #8b6a2e;
        }

        .login-box p {
            font-size: 0.95rem;
            text-align: center;
            color: rgba(255,255,255,0.75);
            margin-bottom: 2rem;
            position: relative;
            z-index: 1;
        }

        body.light .login-box p {
            color: #4d4d4d;
        }

        .form-group {
            margin-bottom: 1.25rem;
            position: relative;
            z-index: 1;
        }

        label {
            display: block;
            font-size: 0.9rem;
            font-weight: 600;
            color: rgba(255,255,255,0.86);
            margin-bottom: 0.55rem;
        }

        body.light label {
            color: #333333;
        }

        input,
        select {
            width: 100%;
            padding: 1rem;
            border-radius: 14px;
            border: 1px solid var(--border);
            background: rgba(255,255,255,0.12);
            color: #ffffff;
            font-size: 1rem;
            transition: all 0.25s ease;
        }

        select option {
            background: #111111;
            color: #ffffff;
        }

        body.light input,
        body.light select {
            background: #f7f2ec;
            color: #111111;
        }

        body.light select option {
            background: #ffffff;
            color: #111111;
        }

        input:focus,
        select:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 4px rgba(197,146,47,0.12);
        }

        .btn-login {
            width: 100%;
            padding: 1rem 1.1rem;
            border: none;
            border-radius: 14px;
            background: var(--accent);
            color: #111111;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            letter-spacing: 0.05em;
            transition: transform 0.2s ease, filter 0.2s ease;
            position: relative;
            z-index: 1;
        }

        .btn-login:hover {
            transform: translateY(-1px);
            filter: brightness(1.05);
        }

        .theme-toggle {
            position: absolute;
            top: 1.2rem;
            right: 1.2rem;
            background: rgba(255,255,255,0.12);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 999px;
            color: #ffffff;
            padding: 0.75rem 1rem;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.2s ease;
            z-index: 2;
        }

        body.light .theme-toggle {
            background: rgba(17,17,17,0.08);
            border-color: rgba(17,17,17,0.15);
            color: #111111;
        }

        .theme-toggle:hover {
            background: rgba(255,255,255,0.22);
        }

        @media (max-width: 520px) {
            .login-box {
                padding: 1.8rem;
                border-radius: 20px;
            }

            .login-box h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-screen">
        <div class="login-box">
            <button type="button" class="theme-toggle" id="themeToggle">Mode clair</button>
            <img src="assets/img/LogoViva.png" alt="Vivacité Grill" class="login-logo">
            <h1>Vivacité Grill</h1>
            <p>Système de gestion simple et moderne</p>
            <form id="loginForm" action="models/login.php" method="post">
                <div class="form-group">
                    <label for="username">Identifiant</label>
                    <input id="username" name="username" type="text" placeholder="Votre identifiant" required>
                </div>
                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input id="password" name="password" type="password" placeholder="••••••••" required>
                </div>
                <div class="form-group">
                    <label for="userRole">Rôle</label>
                    <select id="userRole" name="userRole">
                        <option value="administrateur">Administrateur</option>
                        <option value="employer">Employé</option>
                    </select>
                </div>
                <button type="submit" class="btn-login">Se connecter</button>
            </form>
        </div>
    </div>
    <script>
        const themeToggle = document.getElementById('themeToggle');
        const savedTheme = localStorage.getItem('vivaciteTheme');
        function applyTheme(theme) {
            document.body.classList.toggle('light', theme === 'light');
            themeToggle.textContent = theme === 'light' ? 'Mode sombre' : 'Mode clair';
            localStorage.setItem('vivaciteTheme', theme);
        }
        applyTheme(savedTheme === 'light' ? 'light' : 'dark');
        themeToggle.addEventListener('click', () => {
            applyTheme(document.body.classList.contains('light') ? 'dark' : 'light');
        });
    </script>
</body>
</html>
