<?php

/**
 * Page d'accueil - Vivacité Grill
 * Vitrine publique + point d'entrée vers l'administration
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

// Récupérer les éventuels messages toast (déconnexion, etc.)
$toasts = getToasts();
$hasToasts = !empty($toasts);

// Messages d'erreur éventuels
$error = isset($_GET['error']) ? $_GET['error'] : '';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vivacité Grill | Fast Food Premium</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,400&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Styles des toasts -->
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
            --text-dark: #111111;
            --text-muted: #666;
            --glass: rgba(10, 10, 10, 0.75);
            --glass-border: rgba(212, 175, 55, 0.3);
            --shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
            --gold-glow: 0 0 20px rgba(212, 175, 55, 0.3);
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-warm);
            color: var(--text-dark);
            overflow-x: hidden;
        }

        h1,
        h2,
        h3,
        h4 {
            font-family: 'Cormorant Garamond', serif;
            font-weight: 300;
            letter-spacing: -0.02em;
        }

        /* Navigation */
        nav {
            position: fixed;
            top: 0;
            width: 100%;
            padding: 1rem 4%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 1000;
            transition: all 0.4s ease;
        }

        nav.scrolled {
            background: rgba(10, 10, 10, 0.9);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.2);
            padding: 0.8rem 4%;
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
            transition: all 0.3s;
        }

        nav.scrolled .logo-img {
            filter: none;
        }

        .logo-text {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--secondary);
            text-decoration: none;
            letter-spacing: 0.05em;
        }

        .nav-links {
            display: flex;
            gap: 2.5rem;
            list-style: none;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: white;
            font-size: 0.9rem;
            font-weight: 400;
            letter-spacing: 0.05em;
            position: relative;
            transition: color 0.3s;
        }

        .nav-links a::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--secondary);
            transition: width 0.3s;
        }

        .nav-links a:hover::after {
            width: 100%;
        }

        .nav-cta {
            padding: 0.6rem 1.5rem;
            background: var(--secondary);
            color: var(--primary) !important;
            border-radius: 50px;
            font-weight: 600 !important;
            transition: all 0.3s;
        }

        .nav-cta:hover {
            background: var(--secondary-light);
            box-shadow: var(--gold-glow);
        }

        .nav-cta::after {
            display: none !important;
        }

        /* Bouton de connexion admin */
        .nav-login {
            padding: 0.6rem 1.2rem;
            background: transparent;
            color: white !important;
            border-radius: 50px;
            font-weight: 500 !important;
            border: 1px solid rgba(212, 175, 55, 0.5);
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .nav-login:hover {
            background: var(--secondary);
            color: var(--primary) !important;
            border-color: var(--secondary);
        }

        .nav-login::after {
            display: none !important;
        }

        .mobile-menu {
            display: none;
            flex-direction: column;
            gap: 5px;
            cursor: pointer;
        }

        .mobile-menu span {
            width: 25px;
            height: 2px;
            background: var(--secondary);
            transition: 0.3s;
        }

        /* Hero Section with Image Slider */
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
            filter: brightness(0.6);
        }

        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(to bottom, rgba(10, 10, 10, 0.3), rgba(10, 10, 10, 0.85));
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
            border-radius: 50px;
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
            border-radius: 50px;
            transition: all 0.3s ease;
            border: 2px solid var(--secondary);
            text-transform: uppercase;
            font-size: 0.9rem;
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
            border-radius: 50px;
            border: 1px solid rgba(212, 175, 55, 0.5);
            transition: all 0.3s ease;
            text-transform: uppercase;
            font-size: 0.9rem;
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
            transition: all 0.3s;
        }

        .dot.active {
            background: var(--secondary);
            border-color: var(--secondary);
            transform: scale(1.2);
        }

        .dot:hover {
            background: var(--secondary-light);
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

        /* Menu Section */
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

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 2rem;
            max-width: 1400px;
            margin: 0 auto;
        }

        .menu-card {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(212, 175, 55, 0.2);
            border-radius: 20px;
            overflow: hidden;
            transition: all 0.4s ease;
            box-shadow: var(--shadow);
            position: relative;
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
        }

        .menu-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2), var(--gold-glow);
        }

        .menu-card:hover::before {
            opacity: 1;
        }

        .menu-image {
            width: 100%;
            height: 240px;
            object-fit: cover;
            transition: transform 0.6s ease;
        }

        .menu-card:hover .menu-image {
            transform: scale(1.05);
        }

        .menu-content {
            padding: 2rem;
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
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.5rem;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }

        .menu-description {
            color: var(--text-muted);
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 1rem;
        }

        .menu-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid rgba(212, 175, 55, 0.2);
        }

        .menu-price {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.6rem;
            color: var(--primary);
            font-weight: 600;
        }

        .menu-price span {
            color: var(--secondary-dark);
            font-size: 1rem;
        }

        .menu-btn {
            padding: 0.5rem 1.5rem;
            background: var(--primary);
            color: var(--secondary);
            text-decoration: none;
            font-size: 0.85rem;
            border-radius: 25px;
            transition: all 0.3s;
            font-weight: 500;
            border: 1px solid var(--secondary);
        }

        .menu-btn:hover {
            background: var(--secondary);
            color: var(--primary);
            box-shadow: var(--gold-glow);
        }

        /* Story Section */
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
            opacity: 0.15;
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
            background: rgba(212, 175, 55, 0.2);
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            border-radius: 50px;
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
            gap: 4rem;
            flex-wrap: wrap;
        }

        .stat-item {
            text-align: center;
            padding: 1.5rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 15px;
            border: 1px solid rgba(212, 175, 55, 0.2);
            min-width: 150px;
        }

        .stat-number {
            font-family: 'Cormorant Garamond', serif;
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

        /* Features Section */
        .features-section {
            padding: 6rem 4%;
            background: var(--bg-cream);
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
            padding: 2rem;
        }

        .feature-icon {
            width: 60px;
            height: 60px;
            margin: 0 auto 1.5rem;
            background: var(--primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--secondary);
            font-size: 1.5rem;
            border: 2px solid var(--secondary);
        }

        .feature-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.5rem;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }

        .feature-text {
            color: var(--text-muted);
            font-size: 0.95rem;
            line-height: 1.6;
        }

        /* Footer */
        footer {
            background: var(--primary);
            padding: 6rem 4% 2rem;
            position: relative;
            color: white;
        }

        .map-container {
            width: 100%;
            height: 400px;
            border-radius: 20px;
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
            filter: grayscale(0.3) contrast(1.1);
        }

        .map-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            pointer-events: none;
            border-radius: 20px;
            box-shadow: inset 0 0 30px rgba(0, 0, 0, 0.3);
        }

        .map-info {
            position: absolute;
            bottom: 20px;
            left: 20px;
            background: rgba(10, 10, 10, 0.9);
            padding: 1rem 1.5rem;
            border-radius: 12px;
            border: 1px solid var(--secondary);
            z-index: 2;
        }

        .map-info h4 {
            color: var(--secondary);
            font-size: 1.1rem;
            margin-bottom: 0.3rem;
        }

        .map-info p {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.85rem;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 4rem;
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
        }

        .footer-brand p {
            color: rgba(255, 255, 255, 0.7);
            line-height: 1.6;
            margin-bottom: 1.5rem;
        }

        .footer-links h4 {
            font-size: 1.2rem;
            color: var(--secondary);
            margin-bottom: 1.5rem;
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
            transition: all 0.3s;
            display: inline-block;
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
        }

        .social-links {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .social-links a {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 1px solid var(--secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--secondary);
            text-decoration: none;
            transition: all 0.3s;
        }

        .social-links a:hover {
            background: var(--secondary);
            color: var(--primary);
            transform: translateY(-3px);
        }

        .footer-bottom {
            text-align: center;
            padding-top: 2rem;
            border-top: 1px solid rgba(212, 175, 55, 0.2);
            color: rgba(255, 255, 255, 0.5);
            font-size: 0.9rem;
        }

        /* Floating Action Button */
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
            font-size: 1.8rem;
            cursor: pointer;
            box-shadow: 0 4px 20px rgba(212, 175, 55, 0.4);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-weight: bold;
        }

        .fab-button:hover {
            transform: scale(1.1) rotate(90deg);
            box-shadow: 0 6px 30px rgba(212, 175, 55, 0.6);
        }

        .fab-label {
            position: absolute;
            right: 75px;
            top: 50%;
            transform: translateY(-50%);
            background: var(--primary);
            color: var(--secondary);
            padding: 0.6rem 1.2rem;
            border-radius: 8px;
            font-size: 0.85rem;
            white-space: nowrap;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s;
            border: 1px solid var(--secondary);
            font-weight: 500;
        }

        .fab:hover .fab-label {
            opacity: 1;
        }

        /* Animations */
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

        .fab-button {
            animation: pulse 2s infinite;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .nav-links {
                display: none;
                position: absolute;
                top: 100%;
                right: 4%;
                background: rgba(10, 10, 10, 0.96);
                padding: 1rem 1.25rem;
                border-radius: 18px;
                flex-direction: column;
                gap: 1rem;
                width: calc(100% - 8%);
                max-width: 280px;
                box-shadow: 0 30px 60px rgba(0, 0, 0, 0.2);
                z-index: 1100;
            }

            .nav-links.open {
                display: flex;
            }

            .nav-links a {
                color: white;
            }

            .mobile-menu {
                display: flex;
            }

            .mobile-menu.active span:nth-child(1) {
                transform: translateY(8px) rotate(45deg);
            }
            .mobile-menu.active span:nth-child(2) {
                opacity: 0;
            }
            .mobile-menu.active span:nth-child(3) {
                transform: translateY(-8px) rotate(-45deg);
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

            .story-stats {
                gap: 1.5rem;
            }

            .stat-item {
                min-width: 120px;
                padding: 1rem;
            }

            .map-container {
                height: 300px;
            }

            .map-info {
                left: 10px;
                bottom: 10px;
                padding: 0.8rem 1rem;
            }

            .fab {
                bottom: 1.5rem;
                right: 1.5rem;
            }

            .fab-button {
                width: 55px;
                height: 55px;
                font-size: 1.5rem;
            }
        }
    </style>
</head>

<body>

    <!-- Stocker les toasts PHP pour JavaScript -->
    <?php if ($hasToasts || !empty($error)): ?>
        <script id="toastData" type="application/json">
            <?php
            $allToasts = $toasts;
            if (!empty($error)) {
                $allToasts[] = ['type' => 'error', 'message' => $error, 'title' => 'Erreur'];
            }
            echo json_encode($allToasts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
            ?>
        </script>
    <?php endif; ?>

    <!-- Navigation -->
    <nav id="navbar">
        <div class="logo-container">
            <img src="assets/img/LogoViva.png" alt="Vivacité Grill" class="logo-img">
            <span class="logo-text">VIVACITÉ GRILL</span>
        </div>
        <ul class="nav-links">
            <li><a href="#menu">Menu</a></li>
            <li><a href="#histoire">Notre Histoire</a></li>
            <li><a href="#contact">Contact</a></li>
            <li><a href="login.php" class="nav-login">
                    <i class="fas fa-lock"></i> Espace Pro
                </a></li>
            <li><a href="#reservation" class="nav-cta">Commander</a></li>
        </ul>
        <div class="mobile-menu">
            <span></span>
            <span></span>
            <span></span>
        </div>
    </nav>

    <!-- Hero Section with Image Slider -->
    <section class="hero">
        <div class="hero-slider">
            <div class="hero-slide active">
                <img src="https://images.unsplash.com/photo-1568901346375-23c9450c58cd?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80" alt="Burger Premium">
            </div>
            <div class="hero-slide">
                <img src="https://images.unsplash.com/photo-1544025162-d76690b60944?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80" alt="Grillades">
            </div>
            <div class="hero-slide">
                <img src="https://images.unsplash.com/photo-1561758033-d89a9ad46330?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80" alt="Frites Maison">
            </div>
            <div class="hero-slide">
                <img src="https://images.unsplash.com/photo-1551024601-bec78aea704b?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80" alt="Dessert">
            </div>
        </div>

        <div class="hero-overlay"></div>

        <div class="hero-content">
            <img src="assets/img/LogoViva.png" alt="Vivacité Grill" class="hero-logo">
            <div class="hero-badge">Fast Food Premium</div>
            <h1>Le Goût de l'<span>Excellence</span></h1>
            <p class="hero-subtitle">Des saveurs authentiques, une qualité premium, le plaisir immédiat</p>
            <div class="hero-cta">
                <a href="#reservation" class="btn-primary">Commander Maintenant</a>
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

        <div class="scroll-indicator">
            <span>DÉCOUVRIR</span>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 5v14M19 12l-7 7-7-7" />
            </svg>
        </div>
    </section>

    <!-- Features Section -->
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

    <!-- Menu Section -->
    <section class="menu-section" id="menu">
        <div class="section-header">
            <span class="section-tag">Notre Carte</span>
            <h2 class="section-title">Nos Spécialités</h2>
            <div class="gold-line"></div>
            <p class="section-subtitle">Des créations signatures qui marient tradition culinaire et modernité</p>
        </div>

        <div class="menu-grid">
            <article class="menu-card">
                <img src="https://images.unsplash.com/photo-1568901346375-23c9450c58cd?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Burger Premium" class="menu-image">
                <div class="menu-content">
                    <span class="menu-category">Signature</span>
                    <h3 class="menu-title">Le Vivacité Burger</h3>
                    <p class="menu-description">Steak haché Angus, cheddar affiné, oignons caramélisés, sauce secrète maison, pain brioché artisanal</p>
                    <div class="menu-footer">
                        <span class="menu-price">12,90 <span>€</span></span>
                        <a href="#" class="menu-btn">Ajouter</a>
                    </div>
                </div>
            </article>

            <article class="menu-card">
                <img src="https://images.unsplash.com/photo-1529006557810-274b9b2fc783?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Poulet Grillé" class="menu-image">
                <div class="menu-content">
                    <span class="menu-category">Grillades</span>
                    <h3 class="menu-title">Poulet Rôti aux Herbes</h3>
                    <p class="menu-description">Suprême de poulet fermier mariné, herbes de Provence, frites maison au sel de Guérande</p>
                    <div class="menu-footer">
                        <span class="menu-price">11,50 <span>€</span></span>
                        <a href="#" class="menu-btn">Ajouter</a>
                    </div>
                </div>
            </article>

            <article class="menu-card">
                <img src="https://images.unsplash.com/photo-1561758033-d89a9ad46330?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Wrap" class="menu-image">
                <div class="menu-content">
                    <span class="menu-category">Wraps</span>
                    <h3 class="menu-title">Wrap Saumon Avocat</h3>
                    <p class="menu-description">Saumon fumé d'Écosse, avocat frais, cream cheese, épinards baby, tortilla maison</p>
                    <div class="menu-footer">
                        <span class="menu-price">10,90 <span>€</span></span>
                        <a href="#" class="menu-btn">Ajouter</a>
                    </div>
                </div>
            </article>

            <article class="menu-card">
                <img src="https://images.unsplash.com/photo-1541592106381-b31e9677c0e5?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Frites" class="menu-image">
                <div class="menu-content">
                    <span class="menu-category">Accompagnements</span>
                    <h3 class="menu-title">Frites Premium</h3>
                    <p class="menu-description">Pommes de terre locales, double cuisson, sel de Guérande, herbes fraîches, sauce au choix</p>
                    <div class="menu-footer">
                        <span class="menu-price">4,50 <span>€</span></span>
                        <a href="#" class="menu-btn">Ajouter</a>
                    </div>
                </div>
            </article>

            <article class="menu-card">
                <img src="https://images.unsplash.com/photo-1551024601-bec78aea704b?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Dessert" class="menu-image">
                <div class="menu-content">
                    <span class="menu-category">Desserts</span>
                    <h3 class="menu-title">Brownie Chocolat</h3>
                    <p class="menu-description">Chocolat noir 70%, noix de pécan caramélisées, boule de glace vanille, sauce chocolat chaud</p>
                    <div class="menu-footer">
                        <span class="menu-price">6,90 <span>€</span></span>
                        <a href="#" class="menu-btn">Ajouter</a>
                    </div>
                </div>
            </article>

            <article class="menu-card">
                <img src="https://images.unsplash.com/photo-1625772299848-391b6a87d7b3?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Boisson" class="menu-image">
                <div class="menu-content">
                    <span class="menu-category">Boissons</span>
                    <h3 class="menu-title">Smoothie Maison</h3>
                    <p class="menu-description">Fruits frais du moment, base au choix (lait d'amande, coco ou yaourt), sirop d'agave bio</p>
                    <div class="menu-footer">
                        <span class="menu-price">5,50 <span>€</span></span>
                        <a href="#" class="menu-btn">Ajouter</a>
                    </div>
                </div>
            </article>
        </div>
    </section>

    <!-- Story Section -->
    <section class="story-section" id="histoire">
        <div class="parallax-bg"></div>
        <div class="story-content">
            <span class="story-badge">Notre Histoire</span>
            <h2 class="story-title">La <span>Vivacité</span> dans l'Âme</h2>
            <p class="story-text">
                Né d'une passion pour la cuisine authentique et le service rapide, Vivacité Grill révolutionne
                le fast-food en proposant une expérience premium accessible à tous. Chaque plat est préparé
                à la commande avec des ingrédients frais et locaux, dans un respect total des saveurs traditionnelles.
                Notre mission : vous offrir l'excellence culinaire sans l'attente.
            </p>
            <div class="story-stats">
                <div class="stat-item">
                    <span class="stat-number">15min</span>
                    <span class="stat-label">Temps moyen</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">100%</span>
                    <span class="stat-label">Fait maison</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">50+</span>
                    <span class="stat-label">Partenaires locaux</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer id="contact">
        <div class="map-container">
            <iframe
                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d2625.337894978083!2d2.2922926!3d48.8583701!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x47e66e2964e34e2d%3A0x8ddca9ee380ef7e0!2sTour%20Eiffel!5e0!3m2!1sfr!2sfr!4v1704067200000!5m2!1sfr!2sfr"
                allowfullscreen=""
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade">
            </iframe>
            <div class="map-overlay"></div>
            <div class="map-info">
                <h4>Vivacité Grill</h4>
                <p>📍 123 Avenue de la République, 75011 Paris</p>
            </div>
        </div>

        <div class="footer-grid">
            <div class="footer-brand">
                <img src="/mnt/agents/upload/LOGO LA VIVA copie fin.jpg.jpeg" alt="Vivacité Grill" class="logo-img">
                <h3>VIVACITÉ GRILL</h3>
                <p>Fast food premium où qualité et rapidité se rencontrent. Une expérience culinaire unique, accessible à tous les gourmets pressés.</p>
                <div class="social-links">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-tiktok"></i></a>
                </div>
            </div>

            <div class="footer-links">
                <h4>Liens Rapides</h4>
                <ul>
                    <li><a href="#menu">Notre Carte</a></li>
                    <li><a href="#histoire">Notre Histoire</a></li>
                    <li><a href="#">Livraison</a></li>
                    <li><a href="#">Programme Fidélité</a></li>
                    <li><a href="/vivacite_grill/login.php"><i class="fas fa-lock"></i> Espace Administration</a></li>
                </ul>
            </div>

            <div class="footer-links">
                <h4>Horaires</h4>
                <ul>
                    <li>Lundi - Vendredi : 11h - 23h</li>
                    <li>Samedi : 11h - 00h</li>
                    <li>Dimanche : 12h - 22h</li>
                    <li style="margin-top: 1rem; color: var(--secondary);">Service continu</li>
                </ul>
            </div>

            <div class="footer-contact">
                <h4>Contact</h4>
                <p><i class="fas fa-phone"></i> +33 1 42 60 00 00</p>
                <p><i class="fas fa-envelope"></i> commande@vivacitegrill.fr</p>
                <p><i class="fas fa-map-marker-alt"></i> 123 Avenue de la République, 75011 Paris</p>
                <p><i class="fas fa-motorcycle"></i> Livraison disponible</p>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> Vivacité Grill. Tous droits réservés. | <a href="/vivacite_grill/login.php" style="color: var(--secondary); text-decoration: none;">Administration</a></p>
        </div>
    </footer>

    <!-- Floating Action Button -->
    <div class="fab">
        <a href="#reservation" class="fab-button">+</a>
        <span class="fab-label">Commander</span>
    </div>

    <!-- Script des toasts -->
    <script src="assets/js/toast.js"></script>

    <script>
        // Hero Slider
        const slides = document.querySelectorAll('.hero-slide');
        const dots = document.querySelectorAll('.dot');
        const progressBar = document.getElementById('progressBar');
        let currentSlide = 0;
        const slideInterval = 5000;
        let slideTimer;

        function goToSlide(index) {
            slides[currentSlide].classList.remove('active');
            dots[currentSlide].classList.remove('active');

            currentSlide = index;
            if (currentSlide >= slides.length) currentSlide = 0;
            if (currentSlide < 0) currentSlide = slides.length - 1;

            slides[currentSlide].classList.add('active');
            dots[currentSlide].classList.add('active');

            resetProgressBar();
        }

        function nextSlide() {
            goToSlide(currentSlide + 1);
        }

        function resetProgressBar() {
            progressBar.style.transition = 'none';
            progressBar.style.width = '0%';
            setTimeout(() => {
                progressBar.style.transition = `width ${slideInterval}ms linear`;
                progressBar.style.width = '100%';
            }, 50);
        }

        function startSlider() {
            resetProgressBar();
            slideTimer = setInterval(nextSlide, slideInterval);
        }

        function stopSlider() {
            clearInterval(slideTimer);
            progressBar.style.transition = 'none';
            progressBar.style.width = '0%';
        }

        dots.forEach((dot, index) => {
            dot.addEventListener('click', () => {
                stopSlider();
                goToSlide(index);
                startSlider();
            });
        });

        startSlider();

        // Navbar scroll effect
        window.addEventListener('scroll', () => {
            const navbar = document.getElementById('navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        // Parallax effect
        window.addEventListener('scroll', () => {
            const parallax = document.querySelector('.parallax-bg');
            const scrolled = window.pageYOffset;
            parallax.style.transform = `translateY(${scrolled * 0.5}px)`;
        });

        // Smooth scroll
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
                const navLinks = document.querySelector('.nav-links');
                const mobileMenu = document.querySelector('.mobile-menu');
                if (navLinks && mobileMenu && navLinks.classList.contains('open')) {
                    navLinks.classList.remove('open');
                    mobileMenu.classList.remove('active');
                }
            });
        });

        const mobileMenu = document.querySelector('.mobile-menu');
        const navLinks = document.querySelector('.nav-links');
        mobileMenu?.addEventListener('click', () => {
            navLinks?.classList.toggle('open');
            mobileMenu.classList.toggle('active');
        });

        // Intersection Observer
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        document.querySelectorAll('.menu-card').forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(30px)';
            card.style.transition = `opacity 0.6s ease ${index * 0.1}s, transform 0.6s ease ${index * 0.1}s`;
            observer.observe(card);
        });

        document.querySelectorAll('.feature-item').forEach((item, index) => {
            item.style.opacity = '0';
            item.style.transform = 'translateY(20px)';
            item.style.transition = `opacity 0.6s ease ${index * 0.15}s, transform 0.6s ease ${index * 0.15}s`;
            observer.observe(item);
        });
    </script>
</body>

</html>