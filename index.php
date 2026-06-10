<?php

/**
 * Page d'accueil - Vivacité Grill
 * Vitrine publique + point d'entrée vers l'administration
 * Avec système de commande en ligne intégré
 * Localisation : Butembo, RD Congo
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';

// Si l'utilisateur est déjà connecté, le rediriger vers son espace
if (isLoggedIn()) {
    $redirectPages = [
        'admin'   => '/views/dashboard.php',
        'manager' => '/views/commandes.php',
        'pdg'     => '/views/dashboard.php'
    ];
    $redirectUrl = $redirectPages[$_SESSION['user_role']] ?? '/views/dashboard.php';
    header('Location: ' . $redirectUrl);
    exit;
}

// ============================================
// CHARGEMENT DES PLATS DEPUIS LA BDD
// ============================================
$categories = [];
$platsByCategorie = [];

try {
    $stmt = $pdo->query("SELECT id, nom, description FROM categories_plats WHERE `delete` = 0 ORDER BY nom");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($categories as $cat) {
        $stmt = $pdo->prepare("
            SELECT id, nom, description, prix, image_url, populaire 
            FROM plats 
            WHERE categorie_id = :cat_id AND `delete` = 0 
            ORDER BY populaire DESC, nom
        ");
        $stmt->execute([':cat_id' => $cat['id']]);
        $plats = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($plats)) {
            $platsByCategorie[$cat['id']] = ['categorie' => $cat, 'plats' => $plats];
        }
    }
} catch (PDOException $e) {
    // Silencieux
}

$toasts = getToasts();
$hasToasts = !empty($toasts);
$error = isset($_GET['error']) ? $_GET['error'] : '';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Vivacite Grill a Butembo : restaurant fast food premium, burgers, grillades, frites, menus savoureux et livraison rapide en ville. Commandez en ligne facilement.">
    <meta name="keywords" content="Vivacite Grill, Vivacite Grill Butembo, restaurant Butembo, fast food Butembo, livraison nourriture Butembo, commande en ligne Butembo, burger Butembo, grillades Butembo, frites Butembo, restaurant RD Congo, restaurant Nord-Kivu, repas livraison Butembo, cuisine rapide Butembo, menu Vivacite Grill">
    <meta name="author" content="Vivacite Grill">
    <meta name="robots" content="index, follow">
    <meta property="og:title" content="Vivacite Grill | Fast Food Premium - Butembo">
    <meta property="og:description" content="Commandez vos burgers, grillades, frites et plats preferes chez Vivacite Grill a Butembo. Livraison disponible.">
    <meta property="og:type" content="restaurant">
    <meta property="og:locale" content="fr_CD">
    <title>Vivacité Grill | Fast Food Premium - Butembo</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,400&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php include __DIR__ . '/config/toast.css.php'; ?>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #0a0a0a;
            --primary-light: #1a1a1a;
            --secondary: #d4af37;
            --secondary-light: #e5c158;
            --secondary-dark: #b8941f;
            --bg-warm: #f8f7f4;
            --bg-cream: #f0efe9;
            --bg-white: #ffffff;
            --text-dark: #111111;
            --text-muted: #666;
            --text-light: #999;
            --glass: rgba(10, 10, 10, 0.75);
            --glass-border: rgba(212, 175, 55, 0.3);
            --shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
            --shadow-lg: 0 20px 60px rgba(0, 0, 0, 0.2);
            --gold-glow: 0 0 20px rgba(212, 175, 55, 0.3);
            --success: #22c55e;
            --danger: #ef4444;
            --warning: #f59e0b;
            --info: #3b82f6;
            --radius-sm: 8px;
            --radius: 12px;
            --radius-lg: 20px;
            --radius-xl: 50px;
            --transition: all 0.3s ease;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-warm);
            color: var(--text-dark);
            overflow-x: hidden;
            line-height: 1.6;
        }

        h1,
        h2,
        h3,
        h4,
        h5,
        h6 {
            font-family: 'Cormorant Garamond', serif;
            font-weight: 300;
            letter-spacing: -0.02em;
        }

        nav {
            position: fixed;
            top: 0;
            width: 100%;
            padding: 1rem 4%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 1000;
            transition: var(--transition);
        }

        nav.scrolled {
            background: rgba(10, 10, 10, 0.95);
            backdrop-filter: blur(20px);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.3);
            padding: 0.7rem 4%;
        }

        .logo-container {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .logo-img {
            height: 50px;
            width: auto;
            filter: brightness(0) invert(1);
            transition: var(--transition);
        }

        nav.scrolled .logo-img {
            filter: none;
            height: 42px;
        }

        .logo-text {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--secondary);
            letter-spacing: 0.05em;
        }

        .nav-links {
            display: flex;
            gap: 2rem;
            list-style: none;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: rgba(255, 255, 255, 0.9);
            font-size: 0.85rem;
            font-weight: 400;
            letter-spacing: 0.03em;
            position: relative;
            transition: color 0.3s;
            padding: 0.5rem 0;
        }

        .nav-links a::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--secondary);
            transition: width 0.3s;
        }

        .nav-links a:hover {
            color: var(--secondary);
        }

        .nav-links a:hover::after {
            width: 100%;
        }

        .nav-cta {
            padding: 0.6rem 1.5rem !important;
            background: var(--secondary) !important;
            color: var(--primary) !important;
            border-radius: var(--radius-xl) !important;
            font-weight: 600 !important;
            display: flex !important;
            align-items: center;
            gap: 6px;
        }

        .nav-cta:hover {
            background: var(--secondary-light) !important;
            box-shadow: var(--gold-glow) !important;
        }

        .nav-cta::after {
            display: none !important;
        }

        .nav-login {
            padding: 0.6rem 1.2rem !important;
            background: transparent !important;
            color: rgba(255, 255, 255, 0.9) !important;
            border-radius: var(--radius-xl) !important;
            font-weight: 500 !important;
            border: 1px solid rgba(212, 175, 55, 0.5) !important;
            display: flex !important;
            align-items: center;
            gap: 6px;
        }

        .nav-login:hover {
            background: var(--secondary) !important;
            color: var(--primary) !important;
        }

        .nav-login::after {
            display: none !important;
        }

        .mobile-menu {
            display: none;
            flex-direction: column;
            gap: 5px;
            cursor: pointer;
            z-index: 1101;
        }

        .mobile-menu span {
            width: 25px;
            height: 2px;
            background: var(--secondary);
            transition: 0.3s;
        }

        .hero {
            position: relative;
            height: 100vh;
            width: 100%;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .hero-slider {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
        }

        .hero-slide {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            transition: opacity 1.5s ease-in-out, transform 6s ease;
            transform: scale(1.1);
        }

        .hero-slide.active {
            opacity: 1;
            transform: scale(1);
        }

        .hero-slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            filter: brightness(0.55);
        }

        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(to bottom, rgba(10, 10, 10, 0.2) 0%, rgba(10, 10, 10, 0.6) 50%, rgba(10, 10, 10, 0.9) 100%);
            z-index: 0;
        }

        .hero-content {
            position: relative;
            z-index: 1;
            text-align: center;
            color: white;
            padding: 2rem;
            max-width: 900px;
        }

        .hero-logo {
            width: 120px;
            height: auto;
            margin-bottom: 2rem;
            filter: drop-shadow(0 0 20px rgba(212, 175, 55, 0.5));
            animation: fadeInDown 1s ease;
        }

        .hero-badge {
            display: inline-block;
            padding: 0.5rem 1.5rem;
            background: var(--glass);
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-xl);
            font-size: 0.85rem;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            margin-bottom: 2rem;
            color: var(--secondary);
            animation: fadeInDown 1s ease;
        }

        .hero h1 {
            font-size: clamp(3rem, 8vw, 6rem);
            font-weight: 300;
            line-height: 1.1;
            margin-bottom: 1.5rem;
            animation: fadeInUp 1s ease 0.2s both;
        }

        .hero h1 span {
            color: var(--secondary);
            font-style: italic;
        }

        .hero-subtitle {
            font-size: 1.25rem;
            font-weight: 300;
            opacity: 0.9;
            margin-bottom: 3rem;
            animation: fadeInUp 1s ease 0.4s both;
        }

        .hero-cta {
            display: inline-flex;
            gap: 1rem;
            flex-wrap: wrap;
            justify-content: center;
            animation: fadeInUp 1s ease 0.6s both;
        }

        .btn-primary {
            padding: 1rem 2.5rem;
            background: var(--secondary);
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            letter-spacing: 0.05em;
            border-radius: var(--radius-xl);
            transition: var(--transition);
            border: 2px solid var(--secondary);
            text-transform: uppercase;
            font-size: 0.9rem;
            cursor: pointer;
            font-family: 'Inter', sans-serif;
        }

        .btn-primary:hover {
            background: transparent;
            color: var(--secondary);
            transform: translateY(-2px);
            box-shadow: var(--gold-glow);
        }

        .btn-secondary {
            padding: 1rem 2.5rem;
            background: transparent;
            color: white;
            text-decoration: none;
            font-weight: 400;
            letter-spacing: 0.05em;
            border-radius: var(--radius-xl);
            border: 1px solid rgba(212, 175, 55, 0.5);
            transition: var(--transition);
            text-transform: uppercase;
            font-size: 0.9rem;
            cursor: pointer;
            font-family: 'Inter', sans-serif;
        }

        .btn-secondary:hover {
            background: var(--secondary);
            color: var(--primary);
            border-color: var(--secondary);
        }

        .slider-dots {
            position: absolute;
            bottom: 3rem;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 1rem;
            z-index: 2;
        }

        .dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            border: 2px solid transparent;
            cursor: pointer;
            transition: var(--transition);
        }

        .dot.active {
            background: var(--secondary);
            border-color: var(--secondary);
            transform: scale(1.2);
        }

        .slider-progress {
            position: absolute;
            bottom: 0;
            left: 0;
            height: 3px;
            background: var(--secondary);
            z-index: 2;
            transition: width linear;
        }

        .scroll-indicator {
            position: absolute;
            bottom: 6rem;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
            color: var(--secondary);
            font-size: 0.8rem;
            letter-spacing: 0.1em;
            opacity: 0.7;
            animation: bounce 2s infinite;
            z-index: 2;
        }

        .features-section {
            padding: 6rem 4%;
            background: var(--bg-white);
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 3rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .feature-item {
            text-align: center;
            padding: 2.5rem 2rem;
            background: var(--bg-warm);
            border-radius: var(--radius-lg);
            border: 1px solid rgba(212, 175, 55, 0.1);
            transition: var(--transition);
        }

        .feature-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow);
            border-color: rgba(212, 175, 55, 0.3);
        }

        .feature-icon {
            width: 70px;
            height: 70px;
            margin: 0 auto 1.5rem;
            background: var(--primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--secondary);
            font-size: 1.8rem;
            border: 2px solid var(--secondary);
        }

        .feature-title {
            font-size: 1.6rem;
            color: var(--primary);
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .feature-text {
            color: var(--text-muted);
            font-size: 0.95rem;
            line-height: 1.6;
        }

        .menu-section {
            padding: 8rem 4%;
            background: var(--bg-warm);
        }

        .section-header {
            text-align: center;
            margin-bottom: 4rem;
        }

        .section-tag {
            display: inline-block;
            color: var(--secondary-dark);
            font-size: 0.85rem;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            margin-bottom: 1rem;
            font-weight: 600;
        }

        .section-title {
            font-size: clamp(2.5rem, 5vw, 4rem);
            color: var(--primary);
            margin-bottom: 1rem;
        }

        .section-subtitle {
            color: var(--text-muted);
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto;
            font-weight: 300;
        }

        .gold-line {
            width: 60px;
            height: 3px;
            background: linear-gradient(90deg, var(--secondary), var(--secondary-light));
            margin: 1.5rem auto;
            border-radius: 2px;
        }

        .menu-category-title {
            font-size: 2rem;
            margin-bottom: 1.5rem;
            color: var(--primary);
            text-align: center;
            font-weight: 400;
        }

        .menu-category-title::after {
            content: '';
            display: block;
            width: 40px;
            height: 2px;
            background: var(--secondary);
            margin: 0.8rem auto 0;
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 2rem;
            max-width: 1400px;
            margin: 0 auto 2rem;
        }

        .menu-card {
            background: var(--bg-white);
            border: 1px solid rgba(212, 175, 55, 0.15);
            border-radius: var(--radius-lg);
            overflow: hidden;
            transition: var(--transition);
            box-shadow: var(--shadow);
            position: relative;
            display: flex;
            flex-direction: column;
        }

        .menu-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--secondary), var(--secondary-light));
            opacity: 0;
            transition: opacity 0.3s;
            z-index: 2;
        }

        .menu-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg), var(--gold-glow);
        }

        .menu-card:hover::before {
            opacity: 1;
        }

        .menu-image {
            width: 100%;
            height: 220px;
            object-fit: cover;
            transition: transform 0.6s ease;
        }

        .menu-card:hover .menu-image {
            transform: scale(1.05);
        }

        .menu-content {
            padding: 1.8rem;
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .menu-category {
            color: var(--secondary-dark);
            font-size: 0.75rem;
            letter-spacing: 0.15em;
            text-transform: uppercase;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .menu-title {
            font-size: 1.5rem;
            color: var(--primary);
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .menu-description {
            color: var(--text-muted);
            font-size: 0.9rem;
            line-height: 1.6;
            margin-bottom: 1rem;
            flex: 1;
        }

        .menu-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid rgba(212, 175, 55, 0.15);
            margin-top: auto;
        }

        .menu-price {
            font-size: 1.6rem;
            color: var(--primary);
            font-weight: 600;
        }

        .menu-price span {
            color: var(--secondary-dark);
            font-size: 0.9rem;
        }

        .add-to-cart-btn {
            padding: 0.6rem 1.5rem;
            background: var(--primary);
            color: var(--secondary);
            font-size: 0.82rem;
            border-radius: var(--radius-xl);
            transition: var(--transition);
            font-weight: 500;
            border: 1px solid var(--secondary);
            cursor: pointer;
            font-family: 'Inter', sans-serif;
            display: flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }

        .add-to-cart-btn:hover {
            background: var(--secondary);
            color: var(--primary);
            box-shadow: var(--gold-glow);
        }

        .add-to-cart-btn.in-cart {
            background: var(--success);
            color: white;
            border-color: var(--success);
        }

        .qty-indicator {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.3);
            color: white;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            font-size: 0.7rem;
            font-weight: 700;
        }

        .story-section {
            position: relative;
            padding: 10rem 4%;
            background: var(--primary);
            overflow: hidden;
        }

        .parallax-bg {
            position: absolute;
            top: -20%;
            left: 0;
            width: 100%;
            height: 140%;
            background-image: url('https://images.unsplash.com/photo-1555396273-367ea4eb4db5?ixlib=rb-4.0.3&auto=format&fit=crop&w=2000&q=80');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            opacity: 0.12;
        }

        .story-content {
            position: relative;
            z-index: 1;
            max-width: 800px;
            margin: 0 auto;
            text-align: center;
            color: white;
        }

        .story-badge {
            display: inline-block;
            padding: 0.5rem 1.5rem;
            background: rgba(212, 175, 55, 0.15);
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-xl);
            font-size: 0.85rem;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            margin-bottom: 2rem;
            color: var(--secondary);
        }

        .story-title {
            font-size: clamp(2.5rem, 5vw, 4rem);
            margin-bottom: 2rem;
            line-height: 1.2;
        }

        .story-title span {
            color: var(--secondary);
            font-style: italic;
        }

        .story-text {
            font-size: 1.1rem;
            line-height: 1.8;
            opacity: 0.9;
            margin-bottom: 3rem;
            font-weight: 300;
        }

        .story-stats {
            display: flex;
            justify-content: center;
            gap: 3rem;
            flex-wrap: wrap;
        }

        .stat-item {
            text-align: center;
            padding: 2rem 2.5rem;
            background: rgba(255, 255, 255, 0.04);
            border-radius: var(--radius);
            border: 1px solid rgba(212, 175, 55, 0.2);
            min-width: 160px;
            transition: var(--transition);
        }

        .stat-item:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: var(--secondary);
        }

        .stat-number {
            font-size: 3rem;
            color: var(--secondary);
            display: block;
            font-weight: 600;
        }

        .stat-label {
            font-size: 0.85rem;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            opacity: 0.8;
            margin-top: 0.5rem;
        }

        footer {
            background: var(--primary);
            padding: 6rem 4% 2rem;
            color: white;
        }

        .map-container {
            width: 100%;
            height: 400px;
            border-radius: var(--radius-lg);
            overflow: hidden;
            margin-bottom: 4rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            border: 2px solid rgba(212, 175, 55, 0.3);
            position: relative;
        }

        .map-container iframe {
            width: 100%;
            height: 100%;
            border: none;
            filter: grayscale(0.2) contrast(1.1);
        }

        .map-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            pointer-events: none;
            border-radius: var(--radius-lg);
            box-shadow: inset 0 0 30px rgba(0, 0, 0, 0.3);
        }

        .map-info {
            position: absolute;
            bottom: 20px;
            left: 20px;
            background: rgba(10, 10, 10, 0.9);
            padding: 1.2rem 1.8rem;
            border-radius: var(--radius);
            border: 1px solid var(--secondary);
            z-index: 2;
            backdrop-filter: blur(10px);
        }

        .map-info h4 {
            color: var(--secondary);
            font-size: 1.1rem;
            margin-bottom: 0.3rem;
            font-weight: 600;
        }

        .map-info p {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.85rem;
            margin: 0;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 3rem;
            max-width: 1400px;
            margin: 0 auto 4rem;
        }

        .footer-brand .logo-img {
            height: 60px;
            filter: none;
            margin-bottom: 1rem;
        }

        .footer-brand h3 {
            font-size: 2rem;
            color: var(--secondary);
            margin-bottom: 1rem;
            font-weight: 600;
        }

        .footer-brand p {
            color: rgba(255, 255, 255, 0.7);
            line-height: 1.6;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }

        .footer-links h4,
        .footer-contact h4 {
            font-size: 1.2rem;
            color: var(--secondary);
            margin-bottom: 1.5rem;
            font-weight: 600;
        }

        .footer-links ul {
            list-style: none;
        }

        .footer-links li {
            margin-bottom: 0.8rem;
        }

        .footer-links a {
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            transition: var(--transition);
            font-size: 0.9rem;
        }

        .footer-links a:hover {
            color: var(--secondary);
            transform: translateX(5px);
        }

        .footer-contact p {
            color: rgba(255, 255, 255, 0.7);
            margin-bottom: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            font-size: 0.9rem;
        }

        .footer-contact i {
            color: var(--secondary);
            width: 16px;
            text-align: center;
        }

        .social-links {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .social-links a {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            border: 1px solid var(--secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--secondary);
            text-decoration: none;
            transition: var(--transition);
        }

        .social-links a:hover {
            background: var(--secondary);
            color: var(--primary);
            transform: translateY(-3px);
            box-shadow: var(--gold-glow);
        }

        .footer-bottom {
            text-align: center;
            padding-top: 2rem;
            border-top: 1px solid rgba(212, 175, 55, 0.15);
            color: rgba(255, 255, 255, 0.5);
            font-size: 0.85rem;
        }

        .footer-bottom a {
            color: var(--secondary);
            text-decoration: none;
        }

        .fab {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            z-index: 999;
        }

        .fab-button {
            width: 65px;
            height: 65px;
            border-radius: 50%;
            background: var(--secondary);
            color: var(--primary);
            border: none;
            font-size: 1.6rem;
            cursor: pointer;
            box-shadow: 0 4px 20px rgba(212, 175, 55, 0.4);
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            animation: pulse 2s infinite;
        }

        .fab-button:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 30px rgba(212, 175, 55, 0.6);
            animation: none;
        }

        .fab-label {
            position: absolute;
            right: 75px;
            top: 50%;
            transform: translateY(-50%);
            background: var(--primary);
            color: var(--secondary);
            padding: 0.6rem 1.2rem;
            border-radius: var(--radius);
            font-size: 0.85rem;
            white-space: nowrap;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s;
            border: 1px solid var(--secondary);
        }

        .fab:hover .fab-label {
            opacity: 1;
        }

        .cart-overlay {
            display: none;
            position: fixed;
            inset: 0;
            width: 100%;
            min-height: 100vh;
            min-height: 100dvh;
            background: rgba(0, 0, 0, 0.7);
            z-index: 2000;
            backdrop-filter: blur(4px);
        }

        .cart-overlay.active {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .cart-modal {
            background: var(--bg-white);
            border-radius: var(--radius-lg);
            width: 100%;
            max-width: 600px;
            max-height: min(85vh, 760px);
            max-height: min(85dvh, 760px);
            overflow: hidden;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.3);
            animation: cartSlideIn 0.3s ease;
            display: flex;
            flex-direction: column;
        }

        @keyframes cartSlideIn {
            from {
                transform: translateY(30px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .cart-header {
            padding: 20px 24px;
            border-bottom: 1px solid rgba(212, 175, 55, 0.15);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            background: var(--bg-white);
            z-index: 10;
            border-radius: var(--radius-lg) var(--radius-lg) 0 0;
            flex-shrink: 0;
        }

        .cart-header h3 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .cart-close {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: 1px solid #ddd;
            background: var(--bg-white);
            cursor: pointer;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
            color: var(--text-muted);
        }

        .cart-close:hover {
            background: var(--danger);
            color: white;
            border-color: var(--danger);
        }

        .cart-body {
            padding: 20px 24px;
            overflow-y: auto;
            min-height: 0;
            flex: 1 1 auto;
        }

        .cart-empty {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-muted);
        }

        .cart-empty i {
            font-size: 3rem;
            display: block;
            margin-bottom: 12px;
            opacity: 0.3;
        }

        .cart-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
        }

        .cart-item-info {
            flex: 1;
            min-width: 0;
        }

        .cart-item-name {
            font-weight: 600;
            font-size: 0.95rem;
            overflow-wrap: anywhere;
        }

        .cart-item-price {
            color: var(--text-muted);
            font-size: 0.85rem;
        }

        .cart-item-qty {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .qty-btn {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            border: 1px solid #ddd;
            background: var(--bg-white);
            cursor: pointer;
            font-size: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }

        .qty-btn:hover {
            background: var(--secondary);
            color: var(--primary);
            border-color: var(--secondary);
        }

        .qty-value {
            font-weight: 600;
            min-width: 20px;
            text-align: center;
        }

        .cart-item-total {
            font-weight: 700;
            color: var(--secondary-dark);
            min-width: 60px;
            text-align: right;
        }

        .cart-item-remove {
            color: var(--danger);
            cursor: pointer;
            font-size: 0.9rem;
        }

        .cart-footer {
            padding: 16px 24px;
            border-top: 1px solid rgba(212, 175, 55, 0.15);
            position: sticky;
            bottom: 0;
            background: var(--bg-white);
            border-radius: 0 0 var(--radius-lg) var(--radius-lg);
            flex-shrink: 0;
        }

        .cart-type-selector {
            display: flex;
            gap: 6px;
            margin-bottom: 14px;
        }

        .cart-type-btn {
            flex: 1;
            padding: 10px 8px;
            border-radius: var(--radius-sm);
            font-size: 0.78rem;
            font-weight: 500;
            cursor: pointer;
            text-align: center;
            border: 1px solid #ddd;
            background: var(--bg-white);
            color: var(--text-muted);
            transition: var(--transition);
            font-family: 'Inter', sans-serif;
        }

        .cart-type-btn i {
            display: block;
            margin-bottom: 3px;
            font-size: 1rem;
        }

        .cart-type-btn.active {
            background: var(--secondary);
            color: var(--primary);
            border-color: var(--secondary);
        }

        .cart-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 14px;
            font-size: 1.1rem;
        }

        .cart-total strong {
            font-size: 1.6rem;
            color: var(--secondary-dark);
        }

        .form-group {
            margin-bottom: 12px;
        }

        .form-group label {
            display: block;
            margin-bottom: 4px;
            font-size: 0.8rem;
            font-weight: 500;
            color: var(--text-muted);
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: var(--radius-sm);
            font-size: 0.9rem;
            font-family: 'Inter', sans-serif;
            transition: var(--transition);
            background: var(--bg-white);
            color: var(--text-dark);
            min-width: 0;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 72px;
            max-height: 140px;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
        }

        .btn-full {
            width: 100%;
            padding: 14px;
            border-radius: var(--radius-sm);
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            border: none;
            font-family: 'Inter', sans-serif;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-order {
            background: var(--secondary);
            color: var(--primary);
        }

        .btn-order:hover {
            background: var(--secondary-light);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(212, 175, 55, 0.4);
        }

        .btn-order:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }

        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 3000;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .toast {
            padding: 12px 20px;
            border-radius: var(--radius-sm);
            color: white;
            font-size: 0.9rem;
            font-weight: 500;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            animation: toastIn 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            max-width: 380px;
        }

        @keyframes toastIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }

            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .toast-success {
            background: var(--success);
        }

        .toast-error {
            background: var(--danger);
        }

        .toast-warning {
            background: var(--warning);
            color: #000;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes bounce {

            0%,
            20%,
            50%,
            80%,
            100% {
                transform: translateX(-50%) translateY(0);
            }

            40% {
                transform: translateX(-50%) translateY(-10px);
            }

            60% {
                transform: translateX(-50%) translateY(-5px);
            }
        }

        @keyframes pulse {

            0%,
            100% {
                box-shadow: 0 0 0 0 rgba(212, 175, 55, 0.4);
            }

            50% {
                box-shadow: 0 0 0 15px rgba(212, 175, 55, 0);
            }
        }

        @media (max-width: 1024px) {
            .menu-grid {
                grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            }

            .footer-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .cart-overlay.active {
                align-items: stretch;
                justify-content: stretch;
                padding: 0;
            }

            .nav-links {
                display: none;
                position: absolute;
                top: 100%;
                right: 4%;
                background: rgba(10, 10, 10, 0.98);
                padding: 1.5rem;
                border-radius: var(--radius-lg);
                flex-direction: column;
                gap: 1rem;
                width: calc(100% - 8%);
                max-width: 300px;
                box-shadow: 0 30px 60px rgba(0, 0, 0, 0.4);
                z-index: 1100;
            }

            .nav-links.open {
                display: flex;
            }

            .mobile-menu {
                display: flex;
            }

            .mobile-menu.active span:nth-child(1) {
                transform: translateY(7px) rotate(45deg);
            }

            .mobile-menu.active span:nth-child(2) {
                opacity: 0;
            }

            .mobile-menu.active span:nth-child(3) {
                transform: translateY(-7px) rotate(-45deg);
            }

            .hero h1 {
                font-size: 2.5rem;
            }

            .hero-logo {
                width: 80px;
            }

            .slider-dots {
                bottom: 5rem;
            }

            .scroll-indicator {
                bottom: 8rem;
            }

            .menu-grid {
                grid-template-columns: 1fr;
            }

            .menu-image {
                height: 180px;
            }

            .story-stats {
                gap: 1.5rem;
            }

            .stat-item {
                min-width: 120px;
                padding: 1.5rem;
            }

            .map-container {
                height: 300px;
            }

            .map-info {
                left: 10px;
                bottom: 10px;
                padding: 0.8rem 1rem;
            }

            .footer-grid {
                grid-template-columns: 1fr;
                gap: 2rem;
            }

            .fab {
                bottom: 1.5rem;
                right: 1.5rem;
            }

            .fab-button {
                width: 55px;
                height: 55px;
                font-size: 1.4rem;
            }

            .cart-modal {
                max-width: 100%;
                width: 100%;
                height: 100vh;
                height: 100dvh;
                max-height: none;
                border-radius: 0;
            }

            .cart-header,
            .cart-footer {
                border-radius: 0;
            }

            .cart-header {
                padding: 14px 16px;
            }

            .cart-header h3 {
                font-size: 1.15rem;
            }

            .cart-body {
                padding: 12px 16px;
            }

            .cart-footer {
                max-height: 60vh;
                max-height: 60dvh;
                overflow-y: auto;
                padding: 12px 16px calc(12px + env(safe-area-inset-bottom));
            }

            .cart-type-btn {
                font-size: 0.78rem;
                padding: 9px 8px;
            }
        }

        @media (max-width: 480px) {
            .hero-content {
                padding: 1rem;
            }

            .hero h1 {
                font-size: 2rem;
            }

            .hero-subtitle {
                font-size: 1rem;
            }

            .btn-primary,
            .btn-secondary {
                padding: 0.8rem 1.5rem;
                font-size: 0.8rem;
            }

            .menu-section,
            .features-section {
                padding: 4rem 4%;
            }

            .story-section {
                padding: 6rem 4%;
            }

            .story-stats {
                flex-direction: column;
                align-items: center;
            }

            footer {
                padding: 4rem 4% 1.5rem;
            }

            .menu-footer {
                flex-direction: column;
                gap: 0.8rem;
                align-items: flex-start;
            }

            .cart-item {
                display: grid;
                grid-template-columns: minmax(0, 1fr) auto;
                gap: 8px 10px;
                align-items: center;
                padding: 12px 0;
            }

            .cart-item-info {
                grid-column: 1 / 2;
            }

            .cart-item-qty {
                grid-column: 1 / 2;
                justify-content: flex-start;
            }

            .cart-item-total {
                grid-column: 2 / 3;
                grid-row: 1 / 2;
                min-width: 72px;
                font-size: 0.92rem;
            }

            .cart-item-remove {
                grid-column: 2 / 3;
                grid-row: 2 / 3;
                justify-self: end;
                width: 32px;
                height: 32px;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .cart-total {
                font-size: 1rem;
                margin-bottom: 10px;
            }

            .cart-total strong {
                font-size: 1.25rem;
            }

            .form-group {
                margin-bottom: 10px;
            }

            .form-group input,
            .form-group textarea {
                font-size: 16px;
                padding: 9px 10px;
            }
        }
    </style>
</head>

<body>
    <div class="toast-container" id="toastContainer"></div>
    <?php if ($hasToasts || !empty($error)): ?>
        <script id="toastData" type="application/json">
            <?php
            $allToasts = $toasts;
            if (!empty($error)) $allToasts[] = ['type' => 'error', 'message' => $error, 'title' => 'Erreur'];
            echo json_encode($allToasts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
            ?>
        </script>
    <?php endif; ?>

    <!-- NAVIGATION -->
    <nav id="navbar">
        <div class="logo-container">
            <img src="assets/img/LogoViva.png" alt="Vivacité Grill" class="logo-img">
            <span class="logo-text">VIVACITÉ GRILL</span>
        </div>
        <ul class="nav-links">
            <li><a href="#menu">Menu</a></li>
            <li><a href="#histoire">Notre Histoire</a></li>
            <li><a href="#contact">Contact</a></li>
            <li><a href="login.php" class="nav-login"><i class="fas fa-lock"></i> Espace Pro</a></li>
            <li><a href="#" class="nav-cta" onclick="openCart();return false;"><i class="fas fa-shopping-basket"></i> <span id="cartCount"></span></a></li>
        </ul>
        <div class="mobile-menu"><span></span><span></span><span></span></div>
    </nav>

    <!-- HERO -->
    <section class="hero">
        <div class="hero-slider">
            <div class="hero-slide active"><img src="https://images.unsplash.com/photo-1568901346375-23c9450c58cd?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80" alt="Burger"></div>
            <div class="hero-slide"><img src="https://images.unsplash.com/photo-1544025162-d76690b60944?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80" alt="Grillades"></div>
            <div class="hero-slide"><img src="https://images.unsplash.com/photo-1561758033-d89a9ad46330?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80" alt="Frites"></div>
            <div class="hero-slide"><img src="https://images.unsplash.com/photo-1551024601-bec78aea704b?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80" alt="Dessert"></div>
        </div>
        <div class="hero-overlay"></div>
        <div class="hero-content">
            <img src="assets/img/LogoViva.png" alt="Vivacité Grill" class="hero-logo">
            <div class="hero-badge">Fast Food Premium</div>
            <h1>Le Goût de l'<span>Excellence</span></h1>
            <p class="hero-subtitle">Des saveurs authentiques, une qualité premium, le plaisir immédiat</p>
            <div class="hero-cta">
                <a href="#" class="btn-primary" onclick="openCart();return false;">Commander Maintenant</a>
                <a href="#menu" class="btn-secondary">Voir le Menu</a>
            </div>
        </div>
        <div class="slider-dots">
            <div class="dot active" data-slide="0"></div>
            <div class="dot" data-slide="1"></div>
            <div class="dot" data-slide="2"></div>
            <div class="dot" data-slide="3"></div>
        </div>
        <div class="slider-progress" id="progressBar"></div>
        <div class="scroll-indicator"><span>DÉCOUVRIR</span><i class="fas fa-chevron-down"></i></div>
    </section>

    <!-- FEATURES -->
    <section class="features-section">
        <div class="features-grid">
            <div class="feature-item">
                <div class="feature-icon">⚡</div>
                <h3 class="feature-title">Rapidité</h3>
                <p class="feature-text">Commandez et dégustez en quelques minutes sans compromis sur la qualité</p>
            </div>
            <div class="feature-item">
                <div class="feature-icon">🔥</div>
                <h3 class="feature-title">Grill Authentique</h3>
                <p class="feature-text">Cuisson au feu de bois pour des saveurs incomparables</p>
            </div>
            <div class="feature-item">
                <div class="feature-icon">✨</div>
                <h3 class="feature-title">Premium</h3>
                <p class="feature-text">Ingrédients soigneusement sélectionnés pour une expérience unique</p>
            </div>
        </div>
    </section>

    <!-- MENU -->
    <section class="menu-section" id="menu">
        <div class="section-header"><span class="section-tag">Notre Carte</span>
            <h2 class="section-title">Nos Spécialités</h2>
            <div class="gold-line"></div>
            <p class="section-subtitle">Des créations signatures qui marient tradition culinaire et modernité</p>
        </div>
        <?php if (!empty($platsByCategorie)): ?>
            <?php foreach ($platsByCategorie as $catData): ?>
                <div style="margin-bottom:3rem;">
                    <h3 class="menu-category-title"><?php echo h($catData['categorie']['nom']); ?></h3>
                    <div class="menu-grid">
                        <?php foreach ($catData['plats'] as $plat): ?>
                            <article class="menu-card" data-plat-id="<?php echo $plat['id']; ?>">
                                <img src="<?php echo $plat['image_url'] ? h($plat['image_url']) : 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80'; ?>" alt="<?php echo h($plat['nom']); ?>" class="menu-image">
                                <div class="menu-content">
                                    <span class="menu-category"><?php echo h($catData['categorie']['nom']); ?></span>
                                    <h3 class="menu-title"><?php echo h($plat['nom']); ?></h3>
                                    <p class="menu-description"><?php echo h($plat['description'] ?: 'Un délice à découvrir...'); ?></p>
                                    <div class="menu-footer">
                                        <span class="menu-price"><?php echo number_format($plat['prix'], 0, ',', ' '); ?> <span>Fc</span></span>
                                        <button class="add-to-cart-btn" onclick="addToCart(<?php echo $plat['id']; ?>,'<?php echo h(addslashes($plat['nom'])); ?>',<?php echo $plat['prix']; ?>,event)" data-plat-id="<?php echo $plat['id']; ?>"><i class="fas fa-plus"></i> Ajouter</button>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="menu-grid">
                <article class="menu-card">
                    <img src="https://images.unsplash.com/photo-1568901346375-23c9450c58cd?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Burger" class="menu-image">
                    <div class="menu-content"><span class="menu-category">Signature</span>
                        <h3 class="menu-title">Le Vivacité Burger</h3>
                        <p class="menu-description">Steak haché Angus, cheddar affiné, oignons caramélisés, sauce secrète</p>
                        <div class="menu-footer"><span class="menu-price">12 900 <span>Fc</span></span><span class="menu-btn">Bientôt disponible</span></div>
                    </div>
                </article>
            </div>
        <?php endif; ?>
    </section>

    <!-- STORY -->
    <section class="story-section" id="histoire">
        <div class="parallax-bg"></div>
        <div class="story-content">
            <span class="story-badge">Notre Histoire</span>
            <h2 class="story-title">La <span>Vivacité</span> dans l'Âme</h2>
            <p class="story-text">Né d'une passion pour la cuisine authentique et le service rapide, Vivacité Grill révolutionne le fast-food en proposant une expérience premium accessible à tous.</p>
            <div class="story-stats">
                <div class="stat-item"><span class="stat-number">15min</span><span class="stat-label">Temps moyen</span></div>
                <div class="stat-item"><span class="stat-number">100%</span><span class="stat-label">Fait maison</span></div>
                <div class="stat-item"><span class="stat-number">50+</span><span class="stat-label">Partenaires</span></div>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer id="contact">
        <div class="map-container">
            <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3989.0!2d29.2949263!3d0.1166!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x17602ffcfee91d05%3A0xd6df948104f514e!2svivacit%C3%A9%20grill!5e0!3m2!1sfr!2scd!4v1704067200000!5m2!1sfr!2scd" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
            <div class="map-overlay"></div>
            <div class="map-info">
                <h4>Vivacité Grill</h4>
                <p>📍 Rue Président de la République, Q. Matanda, Vutetse, Butembo</p>
            </div>
        </div>
        <div class="footer-grid">
            <div class="footer-brand">
                <img src="assets/img/LogoViva.png" alt="Vivacité Grill" class="logo-img">
                <h3>VIVACITÉ GRILL</h3>
                <p>Fast food premium où qualité et rapidité se rencontrent. Une expérience culinaire unique à Butembo.</p>
                <div class="social-links"><a href="#"><i class="fab fa-facebook-f"></i></a><a href="#"><i class="fab fa-instagram"></i></a><a href="#"><i class="fab fa-tiktok"></i></a></div>
            </div>
            <div class="footer-links">
                <h4>Liens Rapides</h4>
                <ul>
                    <li><a href="#menu">Notre Carte</a></li>
                    <li><a href="#histoire">Notre Histoire</a></li>
                    <li><a href="#">Livraison</a></li>
                    <li><a href="login.php"><i class="fas fa-lock"></i> Administration</a></li>
                </ul>
            </div>
            <div class="footer-links">
                <h4>Horaires</h4>
                <ul>
                    <li>Lundi - Samedi : 8h - 20h30</li>
                    <li>Dimanche : 8h - 20h30</li>
                    <li style="margin-top:0.5rem;color:var(--secondary);">Service continu</li>
                </ul>
            </div>
            <div class="footer-contact">
                <h4>Contact</h4>
                <p><i class="fas fa-phone"></i> +243 971 643 570</p>
                <p><i class="fas fa-envelope"></i> contact@vivacite-grill.com</p>
                <p><i class="fas fa-map-marker-alt"></i> Rue Président de la République, Q. Matanda, Butembo</p>
                <p><i class="fas fa-globe"></i> vivacite-grill.com</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> Vivacité Grill. Tous droits réservés. | <a href="login.php">Administration</a></p>
        </div>
    </footer>

    <!-- FAB -->
    <div class="fab"><a href="#" class="fab-button" onclick="openCart();return false;"><i class="fas fa-shopping-basket"></i></a><span class="fab-label">Commander</span></div>

    <!-- CART MODAL -->
    <div class="cart-overlay" id="cartOverlay" onclick="closeCartOutside(event)">
        <div class="cart-modal">
            <div class="cart-header">
                <h3><i class="fas fa-shopping-basket" style="color:#d4af37;"></i> Votre Commande</h3><button class="cart-close" onclick="closeCart()">&times;</button>
            </div>
            <div class="cart-body" id="cartBody">
                <div class="cart-empty"><i class="fas fa-shopping-cart"></i>
                    <p>Votre panier est vide</p><small>Ajoutez des plats depuis notre carte</small>
                </div>
            </div>
            <div class="cart-footer" id="cartFooter" style="display:none;">
                <div class="cart-type-selector">
                    <!-- <button class="cart-type-btn" data-type="sur_place" onclick="setTypeCommande('sur_place')"><i class="fas fa-utensils"></i> Sur place</button>
                    <button class="cart-type-btn" data-type="a_emporter" onclick="setTypeCommande('a_emporter')"><i class="fas fa-shopping-bag"></i> À emporter</button> -->
                    <button class="cart-type-btn active" data-type="livraison" onclick="setTypeCommande('livraison')"><i class="fas fa-motorcycle"></i> Livraison</button>
                </div>
                <div id="livraisonFields" style="display:block;">
                    <div class="form-group"><label>Adresse de livraison *</label><textarea id="adresseLivraison" rows="2" placeholder="Votre adresse complète..."></textarea></div>
                </div>
                <div class="form-group"><label>Votre nom *</label><input type="text" id="clientNom" placeholder="Votre nom complet" required></div>
                <div class="form-group"><label>Téléphone WhatsApp *</label><input type="tel" id="clientTel" placeholder="Pour vous contacter" required></div>
                <div class="cart-total"><span>Total</span><strong id="cartTotal">0 Fc</strong></div>
                <button class="btn-full btn-order" id="btnValider" onclick="validerCommande()" disabled><i class="fas fa-check-circle"></i> Commander maintenant</button>
            </div>
        </div>
    </div>

    <script src="assets/js/toast.js"></script>
    <script>
        const CART = {
            items: [],
            typeCommande: 'livraison'
        };

        function formatMoney(a) {
            return new Intl.NumberFormat('fr-FR', {
                minimumFractionDigits: 0
            }).format(a || 0) + ' Fc';
        }

        function escapeHtml(t) {
            if (!t) return '';
            const d = document.createElement('div');
            d.textContent = t;
            return d.innerHTML;
        }

        function showToast(type, msg) {
            const icons = {
                success: 'fa-check-circle',
                error: 'fa-times-circle',
                warning: 'fa-exclamation-triangle'
            };
            const t = document.createElement('div');
            t.className = `toast toast-${type}`;
            t.innerHTML = `<i class="fas ${icons[type]||icons.info}"></i> ${msg}`;
            document.getElementById('toastContainer').appendChild(t);
            setTimeout(() => {
                t.style.opacity = '0';
                t.style.transition = 'opacity 0.3s';
                setTimeout(() => t.remove(), 300);
            }, 3000);
        }

        function addToCart(id, nom, prix, event) {
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }
            const e = CART.items.find(i => i.plat_id === id);
            if (e) e.quantite++;
            else CART.items.push({
                plat_id: id,
                nom,
                prix,
                quantite: 1
            });
            updateCartUI();
            updateMenuButtons();
            showToast('success', 'Ajouté au panier');
        }

        function removeFromCart(i) {
            CART.items.splice(i, 1);
            updateCartUI();
            updateMenuButtons();
        }

        function updateQty(i, d) {
            CART.items[i].quantite += d;
            if (CART.items[i].quantite <= 0) CART.items.splice(i, 1);
            updateCartUI();
            updateMenuButtons();
        }

        function updateCartUI() {
            const total = CART.items.reduce((s, i) => s + i.quantite, 0);
            const price = CART.items.reduce((s, i) => s + (i.prix * i.quantite), 0);
            document.getElementById('cartCount').textContent = total > 0 ? `(${total})` : '';
            const body = document.getElementById('cartBody');
            const footer = document.getElementById('cartFooter');
            if (CART.items.length === 0) {
                body.innerHTML = '<div class="cart-empty"><i class="fas fa-shopping-cart"></i><p>Votre panier est vide</p></div>';
                footer.style.display = 'none';
                document.getElementById('btnValider').disabled = true;
            } else {
                body.innerHTML = CART.items.map((item, i) => `<div class="cart-item"><div class="cart-item-info"><div class="cart-item-name">${escapeHtml(item.nom)}</div><div class="cart-item-price">${formatMoney(item.prix)}/u</div></div><div class="cart-item-qty"><button class="qty-btn" onclick="updateQty(${i},-1)">−</button><span class="qty-value">${item.quantite}</span><button class="qty-btn" onclick="updateQty(${i},1)">+</button></div><div class="cart-item-total">${formatMoney(item.prix*item.quantite)}</div><i class="fas fa-times cart-item-remove" onclick="removeFromCart(${i})"></i></div>`).join('');
                footer.style.display = 'block';
                document.getElementById('cartTotal').textContent = formatMoney(price);
                document.getElementById('btnValider').disabled = false;
            }
        }

        function updateMenuButtons() {
            document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
                const id = parseInt(btn.dataset.platId);
                const item = CART.items.find(i => i.plat_id === id);
                if (item && item.quantite > 0) {
                    btn.classList.add('in-cart');
                    btn.innerHTML = `<i class="fas fa-check"></i> Ajouté <span class="qty-indicator">${item.quantite}</span>`;
                } else {
                    btn.classList.remove('in-cart');
                    btn.innerHTML = '<i class="fas fa-plus"></i> Ajouter';
                }
            });
        }

        function setTypeCommande(t) {
            CART.typeCommande = t;
            document.querySelectorAll('.cart-type-btn').forEach(b => b.classList.toggle('active', b.dataset.type === t));
            document.getElementById('livraisonFields').style.display = t === 'livraison' ? 'block' : 'none';
        }

        function openCart() {
            document.getElementById('cartOverlay').classList.add('active');
            document.body.style.overflow = 'hidden';
            updateCartUI();
        }

        function closeCart() {
            document.getElementById('cartOverlay').classList.remove('active');
            document.body.style.overflow = '';
        }

        function closeCartOutside(e) {
            if (e.target === e.currentTarget) closeCart();
        }
        async function validerCommande() {
            if (CART.items.length === 0) {
                showToast('error', 'Panier vide');
                return;
            }
            const nom = document.getElementById('clientNom').value.trim();
            const tel = document.getElementById('clientTel').value.trim();
            if (!nom || !tel) {
                showToast('error', 'Nom et téléphone requis');
                return;
            }
            if (CART.typeCommande === 'livraison' && !document.getElementById('adresseLivraison').value.trim()) {
                showToast('error', 'Adresse requise pour la livraison');
                return;
            }
            const btn = document.getElementById('btnValider');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Création en cours...';
            try {
                const clientFormData = new URLSearchParams();
                clientFormData.append('action', 'findOrCreateClient');
                clientFormData.append('nom_complet', nom);
                clientFormData.append('telephone', tel);
                const clientResponse = await fetch('api/commande-public.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: clientFormData
                });
                const clientText = await clientResponse.text();
                let clientData;
                try {
                    clientData = JSON.parse(clientText);
                } catch (e) {
                    throw new Error('Réponse invalide du serveur (client)');
                }
                if (!clientData.success || !clientData.client) {
                    throw new Error(clientData.message || 'Erreur lors de la création du client');
                }
                const commandeParams = new URLSearchParams();
                commandeParams.append('action', 'createCommande');
                commandeParams.append('client_id', clientData.client.id);
                commandeParams.append('type_commande', CART.typeCommande);
                commandeParams.append('articles', JSON.stringify(CART.items));
                if (CART.typeCommande === 'livraison') {
                    commandeParams.append('adresse_livraison', document.getElementById('adresseLivraison').value.trim());
                    commandeParams.append('frais_livraison', '0');
                }
                const commandeResponse = await fetch('api/commande-public.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: commandeParams
                });
                const commandeText = await commandeResponse.text();
                let commandeData;
                try {
                    commandeData = JSON.parse(commandeText);
                } catch (e) {
                    throw new Error('Réponse invalide du serveur (commande)');
                }
                if (commandeData.success) {
                    showToast('success', 'Commande créée avec succès ! ' + commandeData.numero);
                    CART.items = [];
                    updateCartUI();
                    updateMenuButtons();
                    setTimeout(() => {
                        closeCart();
                    }, 1500);
                } else {
                    throw new Error(commandeData.message || 'Erreur lors de la création de la commande');
                }
            } catch (e) {
                showToast('error', e.message || 'Erreur de connexion au serveur');
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-check-circle"></i> Commander maintenant';
            }
        }

        // Slider
        const slides = document.querySelectorAll('.hero-slide'),
            dots = document.querySelectorAll('.dot'),
            progressBar = document.getElementById('progressBar');
        let cs = 0,
            st;
        const si = 5000;

        function gts(i) {
            slides[cs].classList.remove('active');
            dots[cs].classList.remove('active');
            cs = i >= slides.length ? 0 : i < 0 ? slides.length - 1 : i;
            slides[cs].classList.add('active');
            dots[cs].classList.add('active');
            rpb();
        }

        function ns() {
            gts(cs + 1);
        }

        function rpb() {
            progressBar.style.transition = 'none';
            progressBar.style.width = '0%';
            setTimeout(() => {
                progressBar.style.transition = `width ${si}ms linear`;
                progressBar.style.width = '100%';
            }, 50);
        }

        function ssl() {
            rpb();
            st = setInterval(ns, si);
        }
        dots.forEach((d, i) => d.addEventListener('click', () => {
            clearInterval(st);
            gts(i);
            ssl();
        }));
        ssl();
        window.addEventListener('scroll', () => {
            document.getElementById('navbar').classList.toggle('scrolled', window.scrollY > 50);
            const p = document.querySelector('.parallax-bg');
            if (p) p.style.transform = `translateY(${window.pageYOffset*0.5}px)`;
        });
        document.querySelectorAll('a[href^="#"]').forEach(a => a.addEventListener('click', function(e) {
            if (this.getAttribute('href') === '#') return;
            e.preventDefault();
            const t = document.querySelector(this.getAttribute('href'));
            if (t) t.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
            const nl = document.querySelector('.nav-links'),
                mm = document.querySelector('.mobile-menu');
            if (nl && mm && nl.classList.contains('open')) {
                nl.classList.remove('open');
                mm.classList.remove('active');
            }
        }));
        const mm = document.querySelector('.mobile-menu'),
            nl = document.querySelector('.nav-links');
        mm?.addEventListener('click', () => {
            nl?.classList.toggle('open');
            mm.classList.toggle('active');
        });
        const io = new IntersectionObserver((e) => {
            e.forEach(en => {
                if (en.isIntersecting) {
                    en.target.style.opacity = '1';
                    en.target.style.transform = 'translateY(0)';
                }
            });
        }, {
            threshold: 0.1
        });
        document.querySelectorAll('.menu-card').forEach((c, i) => {
            c.style.opacity = '0';
            c.style.transform = 'translateY(30px)';
            c.style.transition = `opacity 0.6s ease ${i*0.1}s, transform 0.6s ease ${i*0.1}s`;
            io.observe(c);
        });
        document.querySelectorAll('.feature-item').forEach((c, i) => {
            c.style.opacity = '0';
            c.style.transform = 'translateY(20px)';
            c.style.transition = `opacity 0.6s ease ${i*0.15}s, transform 0.6s ease ${i*0.15}s`;
            io.observe(c);
        });
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') closeCart();
        });
    </script>
</body>

</html>
