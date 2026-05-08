<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vivacité Grill - Système de Gestion</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,400&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            --success: #22c55e;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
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

        h1, h2, h3, h4 {
            font-family: 'Cormorant Garamond', serif;
            font-weight: 300;
            letter-spacing: -0.02em;
        }

        /* Login Screen */
        .login-screen {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, var(--primary) 0%, #1a1a2e 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            transition: opacity 0.5s;
        }

        .login-screen.hidden {
            opacity: 0;
            pointer-events: none;
        }

        .login-box {
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 3rem;
            width: 90%;
            max-width: 450px;
            text-align: center;
            box-shadow: 0 25px 50px rgba(0,0,0,0.3);
        }

        .login-logo {
            width: 100px;
            margin-bottom: 1.5rem;
            filter: drop-shadow(0 0 15px rgba(212, 175, 55, 0.4));
        }

        .login-box h2 {
            color: var(--secondary);
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .login-box p {
            color: rgba(255,255,255,0.6);
            margin-bottom: 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
            text-align: left;
        }

        .form-group label {
            display: block;
            color: var(--secondary);
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 1rem;
            border: 1px solid rgba(212, 175, 55, 0.3);
            border-radius: 12px;
            background: rgba(255,255,255,0.05);
            color: white;
            font-size: 1rem;
            transition: all 0.3s;
        }

        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
        }

        .btn-login {
            width: 100%;
            padding: 1rem;
            background: var(--secondary);
            color: var(--primary);
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .btn-login:hover {
            background: var(--secondary-light);
            transform: translateY(-2px);
            box-shadow: var(--gold-glow);
        }

        /* App Layout */
        .app-container {
            display: none;
            min-height: 100vh;
        }

        .app-container.active {
            display: flex;
        }

        /* Sidebar */
        .sidebar {
            width: 280px;
            background: var(--primary);
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 100;
            transition: transform 0.3s;
        }

        .sidebar-header {
            padding: 2rem;
            border-bottom: 1px solid rgba(212, 175, 55, 0.2);
            text-align: center;
        }

        .sidebar-logo {
            width: 80px;
            margin-bottom: 1rem;
        }

        .sidebar-header h3 {
            color: var(--secondary);
            font-size: 1.5rem;
        }

        .sidebar-header p {
            color: rgba(255,255,255,0.5);
            font-size: 0.85rem;
            margin-top: 0.3rem;
        }

        .nav-menu {
            padding: 1.5rem 0;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 2rem;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            transition: all 0.3s;
            cursor: pointer;
            border-left: 3px solid transparent;
        }

        .nav-item:hover, .nav-item.active {
            background: rgba(212, 175, 55, 0.1);
            color: var(--secondary);
            border-left-color: var(--secondary);
        }

        .nav-item i {
            width: 24px;
            text-align: center;
            font-size: 1.1rem;
        }

        .nav-item span {
            font-size: 0.95rem;
            font-weight: 500;
        }

        .sidebar-footer {
            padding: 1.5rem 2rem;
            border-top: 1px solid rgba(212, 175, 55, 0.2);
            position: absolute;
            bottom: 0;
            width: 100%;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-weight: 600;
        }

        .user-details h4 {
            color: white;
            font-size: 0.95rem;
            font-family: 'Inter', sans-serif;
            font-weight: 600;
        }

        .user-details p {
            color: var(--secondary);
            font-size: 0.8rem;
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            flex: 1;
            min-height: 100vh;
            background: var(--bg-warm);
        }

        .top-bar {
            background: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            position: sticky;
            top: 0;
            z-index: 50;
        }

        .page-title h1 {
            color: var(--primary);
            font-size: 1.8rem;
        }

        .page-title p {
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        .top-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .notification-btn {
            position: relative;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 1px solid rgba(212, 175, 55, 0.3);
            background: white;
            color: var(--primary);
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .notification-btn:hover {
            background: var(--secondary);
            color: var(--primary);
        }

        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--danger);
            color: white;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        .content-area {
            padding: 2rem;
        }

        /* Dashboard Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: var(--shadow);
            border: 1px solid rgba(212, 175, 55, 0.1);
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
        }

        .stat-icon.gold {
            background: rgba(212, 175, 55, 0.1);
            color: var(--secondary);
        }

        .stat-icon.green {
            background: rgba(34, 197, 94, 0.1);
            color: var(--success);
        }

        .stat-icon.blue {
            background: rgba(59, 130, 246, 0.1);
            color: var(--info);
        }

        .stat-icon.red {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .stat-trend {
            font-size: 0.85rem;
            font-weight: 600;
            padding: 0.3rem 0.6rem;
            border-radius: 20px;
        }

        .stat-trend.up {
            background: rgba(34, 197, 94, 0.1);
            color: var(--success);
        }

        .stat-trend.down {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 0.3rem;
        }

        .stat-label {
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        /* Tables */
        .data-table {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: var(--shadow);
            border: 1px solid rgba(212, 175, 55, 0.1);
        }

        .table-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .table-header h3 {
            color: var(--primary);
            font-size: 1.3rem;
        }

        .table-actions {
            display: flex;
            gap: 0.5rem;
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            border: none;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-gold {
            background: var(--secondary);
            color: var(--primary);
            font-weight: 600;
        }

        .btn-gold:hover {
            background: var(--secondary-light);
            box-shadow: var(--gold-glow);
        }

        .btn-outline {
            background: transparent;
            border: 1px solid rgba(212, 175, 55, 0.3);
            color: var(--primary);
        }

        .btn-outline:hover {
            background: rgba(212, 175, 55, 0.1);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: var(--bg-cream);
            padding: 1rem;
            text-align: left;
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid rgba(0,0,0,0.03);
            font-size: 0.95rem;
        }

        tr:hover {
            background: rgba(212, 175, 55, 0.02);
        }

        .status-badge {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-pending {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .status-preparing {
            background: rgba(59, 130, 246, 0.1);
            color: var(--info);
        }

        .status-ready {
            background: rgba(34, 197, 94, 0.1);
            color: var(--success);
        }

        .status-delivered {
            background: rgba(212, 175, 55, 0.1);
            color: var(--secondary-dark);
        }

        .status-paid {
            background: rgba(34, 197, 94, 0.1);
            color: var(--success);
        }

        /* Floor Plan */
        .floor-plan {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: var(--shadow);
            border: 1px solid rgba(212, 175, 55, 0.1);
        }

        .floor-plan h3 {
            color: var(--primary);
            margin-bottom: 1.5rem;
            font-size: 1.3rem;
        }

        .tables-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 1rem;
        }

        .table-item {
            aspect-ratio: 1;
            border-radius: 16px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
            position: relative;
        }

        .table-item.free {
            background: rgba(34, 197, 94, 0.1);
            color: var(--success);
            border-color: rgba(34, 197, 94, 0.3);
        }

        .table-item.occupied {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            border-color: rgba(239, 68, 68, 0.3);
        }

        .table-item.reserved {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
            border-color: rgba(245, 158, 11, 0.3);
        }

        .table-item:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .table-number {
            font-size: 1.5rem;
            font-weight: 700;
        }

        .table-status {
            font-size: 0.75rem;
            margin-top: 0.3rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .table-time {
            position: absolute;
            top: 8px;
            right: 8px;
            font-size: 0.7rem;
            background: rgba(0,0,0,0.1);
            padding: 0.2rem 0.5rem;
            border-radius: 10px;
        }

        /* Modal */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(5px);
            z-index: 1000;
            display: none;
            align-items: center;
            justify-content: center;
        }

        .modal-overlay.active {
            display: flex;
        }

        .modal {
            background: white;
            border-radius: 24px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 25px 50px rgba(0,0,0,0.2);
            animation: modalSlide 0.3s ease;
        }

        @keyframes modalSlide {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-header {
            padding: 1.5rem 2rem;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            color: var(--primary);
            font-size: 1.5rem;
        }

        .modal-close {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: none;
            background: var(--bg-cream);
            color: var(--text-muted);
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-close:hover {
            background: var(--danger);
            color: white;
        }

        .modal-body {
            padding: 2rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--text-dark);
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 1px solid rgba(0,0,0,0.1);
            border-radius: 10px;
            font-size: 0.95rem;
            transition: all 0.3s;
            font-family: 'Inter', sans-serif;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .modal-footer {
            padding: 1.5rem 2rem;
            border-top: 1px solid rgba(0,0,0,0.05);
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
        }

        .btn {
            padding: 0.8rem 1.5rem;
            border-radius: 10px;
            border: none;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 500;
        }

        .btn-secondary {
            background: var(--bg-cream);
            color: var(--text-dark);
        }

        .btn-secondary:hover {
            background: #e5e5e5;
        }

        .btn-primary {
            background: var(--secondary);
            color: var(--primary);
            font-weight: 600;
        }

        .btn-primary:hover {
            background: var(--secondary-light);
            box-shadow: var(--gold-glow);
        }

        /* Menu Items */
        .menu-items-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
        }

        .menu-item-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: var(--shadow);
            border: 1px solid rgba(212, 175, 55, 0.1);
            transition: all 0.3s;
        }

        .menu-item-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }

        .menu-item-card.out-of-stock {
            opacity: 0.6;
            filter: grayscale(0.8);
        }

        .menu-item-card.out-of-stock::after {
            content: 'RUPTURE';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-15deg);
            background: var(--danger);
            color: white;
            padding: 0.5rem 1.5rem;
            font-weight: 700;
            font-size: 1.2rem;
            letter-spacing: 0.1em;
            border-radius: 8px;
            z-index: 10;
        }

        .menu-item-img {
            width: 100%;
            height: 180px;
            object-fit: cover;
        }

        .menu-item-info {
            padding: 1.5rem;
        }

        .menu-item-category {
            color: var(--secondary-dark);
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            margin-bottom: 0.5rem;
        }

        .menu-item-name {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.3rem;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }

        .menu-item-price {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--secondary-dark);
        }

        .menu-item-actions {
            padding: 0 1.5rem 1.5rem;
            display: flex;
            gap: 0.5rem;
        }

        /* Analytics Charts */
        .chart-container {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: var(--shadow);
            border: 1px solid rgba(212, 175, 55, 0.1);
            margin-bottom: 1.5rem;
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .chart-header h3 {
            color: var(--primary);
            font-size: 1.2rem;
        }

        .chart-period {
            display: flex;
            gap: 0.5rem;
        }

        .period-btn {
            padding: 0.4rem 1rem;
            border-radius: 20px;
            border: 1px solid rgba(212, 175, 55, 0.3);
            background: white;
            color: var(--text-muted);
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.3s;
        }

        .period-btn.active, .period-btn:hover {
            background: var(--secondary);
            color: var(--primary);
            border-color: var(--secondary);
        }

        .chart-bar {
            display: flex;
            align-items: flex-end;
            gap: 0.5rem;
            height: 200px;
            padding-bottom: 2rem;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            position: relative;
        }

        .bar-item {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
        }

        .bar {
            width: 100%;
            background: linear-gradient(to top, var(--secondary), var(--secondary-light));
            border-radius: 8px 8px 0 0;
            transition: all 0.3s;
            position: relative;
        }

        .bar:hover {
            opacity: 0.8;
        }

        .bar-label {
            font-size: 0.8rem;
            color: var(--text-muted);
            position: absolute;
            bottom: -25px;
        }

        .bar-value {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--primary);
        }

        /* Delivery Tracking */
        .delivery-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: var(--shadow);
            border: 1px solid rgba(212, 175, 55, 0.1);
            margin-bottom: 1rem;
            display: flex;
            gap: 1.5rem;
            align-items: center;
        }

        .delivery-status-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            flex-shrink: 0;
        }

        .delivery-status-icon.pending {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .delivery-status-icon.preparing {
            background: rgba(59, 130, 246, 0.1);
            color: var(--info);
        }

        .delivery-status-icon.ready {
            background: rgba(34, 197, 94, 0.1);
            color: var(--success);
        }

        .delivery-status-icon.delivering {
            background: rgba(212, 175, 55, 0.1);
            color: var(--secondary);
        }

        .delivery-info h4 {
            font-family: 'Inter', sans-serif;
            font-size: 1.1rem;
            color: var(--primary);
            margin-bottom: 0.3rem;
        }

        .delivery-info p {
            color: var(--text-muted);
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .delivery-progress {
            display: flex;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        .progress-step {
            flex: 1;
            height: 4px;
            background: rgba(0,0,0,0.05);
            border-radius: 2px;
            position: relative;
        }

        .progress-step.active {
            background: var(--secondary);
        }

        .progress-step.completed {
            background: var(--success);
        }

        /* HR Module */
        .employee-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: var(--shadow);
            border: 1px solid rgba(212, 175, 55, 0.1);
            text-align: center;
            transition: all 0.3s;
        }

        .employee-card:hover {
            transform: translateY(-5px);
        }

        .employee-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            margin: 0 auto 1rem;
            background: linear-gradient(135deg, var(--secondary), var(--secondary-light));
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-size: 2rem;
            font-weight: 700;
        }

        .employee-name {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.3rem;
            color: var(--primary);
            margin-bottom: 0.3rem;
        }

        .employee-role {
            color: var(--secondary-dark);
            font-size: 0.9rem;
            font-weight: 500;
            margin-bottom: 1rem;
        }

        .employee-salary {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--primary);
            padding-top: 1rem;
            border-top: 1px solid rgba(0,0,0,0.05);
        }

        /* Client Profile */
        .client-profile {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: var(--shadow);
            border: 1px solid rgba(212, 175, 55, 0.1);
        }

        .client-header {
            display: flex;
            gap: 1.5rem;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }

        .client-avatar-large {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--secondary), var(--secondary-light));
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-size: 2.5rem;
            font-weight: 700;
        }

        .client-header-info h3 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.8rem;
            color: var(--primary);
            margin-bottom: 0.3rem;
        }

        .client-header-info p {
            color: var(--text-muted);
            margin-bottom: 0.5rem;
        }

        .client-stats {
            display: flex;
            gap: 2rem;
        }

        .client-stat {
            text-align: center;
        }

        .client-stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--secondary-dark);
        }

        .client-stat-label {
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        /* Notification Panel */
        .notification-panel {
            position: absolute;
            top: 60px;
            right: 0;
            width: 350px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.15);
            border: 1px solid rgba(212, 175, 55, 0.1);
            z-index: 200;
            display: none;
            overflow: hidden;
        }

        .notification-panel.active {
            display: block;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .notification-header {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .notification-header h4 {
            font-family: 'Inter', sans-serif;
            font-size: 1rem;
            color: var(--primary);
        }

        .notification-list {
            max-height: 400px;
            overflow-y: auto;
        }

        .notification-item {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid rgba(0,0,0,0.03);
            display: flex;
            gap: 1rem;
            align-items: flex-start;
            cursor: pointer;
            transition: all 0.3s;
        }

        .notification-item:hover {
            background: rgba(212, 175, 55, 0.02);
        }

        .notification-item.unread {
            background: rgba(212, 175, 55, 0.05);
        }

        .notification-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 1rem;
        }

        .notification-icon.order {
            background: rgba(59, 130, 246, 0.1);
            color: var(--info);
        }

        .notification-icon.alert {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .notification-icon.success {
            background: rgba(34, 197, 94, 0.1);
            color: var(--success);
        }

        .notification-content p {
            font-size: 0.9rem;
            color: var(--text-dark);
            margin-bottom: 0.2rem;
        }

        .notification-content span {
            font-size: 0.8rem;
            color: var(--text-muted);
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .form-row {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .tables-grid {
                grid-template-columns: repeat(3, 1fr);
            }

            .notification-panel {
                width: 100%;
                right: -10px;
            }
        }

        /* Section visibility */
        .section-content {
            display: none;
        }

        .section-content.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Quick Actions */
        .quick-actions {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .quick-action-btn {
            padding: 1rem 1.5rem;
            background: white;
            border: 1px solid rgba(212, 175, 55, 0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            cursor: pointer;
            transition: all 0.3s;
            color: var(--primary);
            font-weight: 500;
        }

        .quick-action-btn:hover {
            background: var(--secondary);
            color: var(--primary);
            transform: translateY(-2px);
            box-shadow: var(--gold-glow);
        }

        .quick-action-btn i {
            font-size: 1.2rem;
        }

        /* Order Detail Modal */
        .order-items-list {
            margin: 1rem 0;
        }

        .order-item-row {
            display: flex;
            justify-content: space-between;
            padding: 0.8rem 0;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }

        .order-item-name {
            font-weight: 500;
        }

        .order-item-price {
            color: var(--secondary-dark);
            font-weight: 600;
        }

        .order-total {
            display: flex;
            justify-content: space-between;
            padding: 1rem 0;
            font-size: 1.2rem;
            font-weight: 700;
            border-top: 2px solid var(--secondary);
            margin-top: 1rem;
        }

        /* Livreur Card */
        .livreur-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: var(--shadow);
            border: 1px solid rgba(212, 175, 55, 0.1);
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .livreur-status {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .livreur-status.available {
            background: var(--success);
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.2);
        }

        .livreur-status.busy {
            background: var(--warning);
            box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.2);
        }

        .livreur-status.offline {
            background: var(--text-muted);
        }

        .livreur-info h4 {
            font-family: 'Inter', sans-serif;
            font-size: 1rem;
            color: var(--primary);
        }

        .livreur-info p {
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        .livreur-actions {
            margin-left: auto;
        }

        /* Search Bar */
        .search-bar {
            position: relative;
            margin-bottom: 1.5rem;
        }

        .search-bar input {
            width: 100%;
            padding: 1rem 1rem 1rem 3rem;
            border: 1px solid rgba(212, 175, 55, 0.2);
            border-radius: 12px;
            font-size: 0.95rem;
            transition: all 0.3s;
        }

        .search-bar input:focus {
            outline: none;
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
        }

        .search-bar i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
        }

        /* Tabs */
        .tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 2rem;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            padding-bottom: 1rem;
        }

        .tab {
            padding: 0.8rem 1.5rem;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 500;
            color: var(--text-muted);
        }

        .tab:hover {
            background: rgba(212, 175, 55, 0.1);
            color: var(--secondary-dark);
        }

        .tab.active {
            background: var(--secondary);
            color: var(--primary);
        }

        /* Print Styles */
        @media print {
            .sidebar, .top-bar, .btn, .notification-btn {
                display: none !important;
            }

            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>

    <!-- Login Screen -->
    <div class="login-screen" id="loginScreen">
        <div class="login-box">
            <img src="/mnt/agents/upload/LOGO LA VIVA copie fin.jpg.jpeg" alt="Vivacité Grill" class="login-logo">
            <h2>Vivacité Grill</h2>
            <p>Système de Gestion Intégré</p>
            
            <form id="loginForm">
                <div class="form-group">
                    <label>Identifiant</label>
                    <input type="text" id="username" placeholder="Votre identifiant" required>
                </div>
                <div class="form-group">
                    <label>Mot de passe</label>
                    <input type="password" id="password" placeholder="••••••••" required>
                </div>
                <div class="form-group">
                    <label>Rôle</label>
                    <select id="userRole">
                        <option value="manager">Manager</option>
                        <option value="serveur">Serveur</option>
                        <option value="cuisinier">Cuisinier</option>
                        <option value="livreur">Livreur</option>
                    </select>
                </div>
                <button type="submit" class="btn-login">Se Connecter</button>
            </form>
        </div>
    </div>

    <!-- Main Application -->
    <div class="app-container" id="appContainer">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <img src="/mnt/agents/upload/LOGO LA VIVA copie fin.jpg.jpeg" alt="Vivacité Grill" class="sidebar-logo">
                <h3>VIVACITÉ GRILL</h3>
                <p>Système de Gestion</p>
            </div>

            <nav class="nav-menu">
                <a class="nav-item active" data-section="dashboard" onclick="showSection('dashboard')">
                    <i class="fas fa-chart-line"></i>
                    <span>Tableau de Bord</span>
                </a>
                <a class="nav-item" data-section="commandes" onclick="showSection('commandes')">
                    <i class="fas fa-utensils"></i>
                    <span>Commandes</span>
                </a>
                <a class="nav-item" data-section="salle" onclick="showSection('salle')">
                    <i class="fas fa-chair"></i>
                    <span>Plan de Salle</span>
                </a>
                <a class="nav-item" data-section="menu" onclick="showSection('menu')">
                    <i class="fas fa-book-open"></i>
                    <span>Carte & Menu</span>
                </a>
                <a class="nav-item" data-section="clients" onclick="showSection('clients')">
                    <i class="fas fa-users"></i>
                    <span>Clients</span>
                </a>
                <a class="nav-item" data-section="livraisons" onclick="showSection('livraisons')">
                    <i class="fas fa-motorcycle"></i>
                    <span>Livraisons</span>
                </a>
                <a class="nav-item" data-section="personnel" onclick="showSection('personnel')">
                    <i class="fas fa-user-tie"></i>
                    <span>Personnel</span>
                </a>
                <a class="nav-item" data-section="finances" onclick="showSection('finances')">
                    <i class="fas fa-euro-sign"></i>
                    <span>Finances</span>
                </a>
                <a class="nav-item" data-section="analytics" onclick="showSection('analytics')">
                    <i class="fas fa-chart-pie"></i>
                    <span>Analytics</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <div class="user-info">
                    <div class="user-avatar" id="userAvatar">M</div>
                    <div class="user-details">
                        <h4 id="userName">Manager</h4>
                        <p id="userRole">Administrateur</p>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="top-bar">
                <div class="page-title">
                    <h1 id="pageTitle">Tableau de Bord</h1>
                    <p id="pageSubtitle">Vue d'ensemble de l'activité</p>
                </div>
                <div class="top-actions">
                    <button class="notification-btn" onclick="toggleNotifications()">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge" id="notifBadge">3</span>
                    </button>
                    <div class="notification-panel" id="notificationPanel">
                        <div class="notification-header">
                            <h4>Notifications</h4>
                            <button class="btn-sm btn-outline" onclick="markAllRead()">Tout lire</button>
                        </div>
                        <div class="notification-list" id="notificationList">
                            <!-- Dynamically populated -->
                        </div>
                    </div>
                    <button class="btn-sm btn-gold" onclick="openModal('newOrderModal')">
                        <i class="fas fa-plus"></i> Nouvelle Commande
                    </button>
                </div>
            </header>

            <div class="content-area">
                <!-- Dashboard Section -->
                <div class="section-content active" id="dashboard">
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-header">
                                <div class="stat-icon gold"><i class="fas fa-euro-sign"></i></div>
                                <span class="stat-trend up">+12%</span>
                            </div>
                            <div class="stat-value" id="caToday">1,245.00 €</div>
                            <div class="stat-label">Chiffre d'affaires aujourd'hui</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-header">
                                <div class="stat-icon green"><i class="fas fa-shopping-bag"></i></div>
                                <span class="stat-trend up">+5%</span>
                            </div>
                            <div class="stat-value" id="ordersToday">24</div>
                            <div class="stat-label">Commandes aujourd'hui</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-header">
                                <div class="stat-icon blue"><i class="fas fa-users"></i></div>
                                <span class="stat-trend up">+8%</span>
                            </div>
                            <div class="stat-value" id="clientsToday">18</div>
                            <div class="stat-label">Clients servis</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-header">
                                <div class="stat-icon red"><i class="fas fa-clock"></i></div>
                                <span class="stat-trend down">-2%</span>
                            </div>
                            <div class="stat-value">12 min</div>
                            <div class="stat-label">Temps moyen de service</div>
                        </div>
                    </div>

                    <div class="quick-actions">
                        <button class="quick-action-btn" onclick="openModal('newOrderModal')">
                            <i class="fas fa-plus-circle"></i> Nouvelle Commande
                        </button>
                        <button class="quick-action-btn" onclick="showSection('salle')">
                            <i class="fas fa-chair"></i> Voir le Plan de Salle
                        </button>
                        <button class="quick-action-btn" onclick="showSection('livraisons')">
                            <i class="fas fa-motorcycle"></i> Livraisons en cours
                        </button>
                        <button class="quick-action-btn" onclick="generateReport()">
                            <i class="fas fa-file-alt"></i> Rapport Journalier
                        </button>
                    </div>

                    <div class="data-table">
                        <div class="table-header">
                            <h3>Commandes en cours</h3>
                            <div class="table-actions">
                                <button class="btn-sm btn-outline" onclick="refreshOrders()">
                                    <i class="fas fa-sync"></i>
                                </button>
                            </div>
                        </div>
                        <table>
                            <thead>
                                <tr>
                                    <th>N°</th>
                                    <th>Table/Client</th>
                                    <th>Heure</th>
                                    <th>Articles</th>
                                    <th>Total</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="activeOrdersTable">
                                <!-- Dynamically populated -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Commandes Section -->
                <div class="section-content" id="commandes">
                    <div class="tabs">
                        <div class="tab active" onclick="filterOrders('all')">Toutes</div>
                        <div class="tab" onclick="filterOrders('pending')">En attente</div>
                        <div class="tab" onclick="filterOrders('preparing')">En préparation</div>
                        <div class="tab" onclick="filterOrders('ready')">Prêtes</div>
                        <div class="tab" onclick="filterOrders('served')">Servies</div>
                        <div class="tab" onclick="filterOrders('paid')">Payées</div>
                    </div>

                    <div class="search-bar">
                        <i class="fas fa-search"></i>
                        <input type="text" placeholder="Rechercher une commande..." id="orderSearch">
                    </div>

                    <div class="data-table">
                        <div class="table-header">
                            <h3>Historique des Commandes</h3>
                            <div class="table-actions">
                                <button class="btn-sm btn-gold" onclick="openModal('newOrderModal')">
                                    <i class="fas fa-plus"></i> Nouvelle
                                </button>
                            </div>
                        </div>
                        <table>
                            <thead>
                                <tr>
                                    <th>N° Commande</th>
                                    <th>Client/Table</th>
                                    <th>Type</th>
                                    <th>Date</th>
                                    <th>Articles</th>
                                    <th>Total</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="allOrdersTable">
                                <!-- Dynamically populated -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Plan de Salle Section -->
                <div class="section-content" id="salle">
                    <div class="floor-plan">
                        <h3>Plan de Salle - Niveau 1</h3>
                        <div class="tables-grid" id="tablesGrid">
                            <!-- Dynamically populated -->
                        </div>
                    </div>
                </div>

                <!-- Menu Section -->
                <div class="section-content" id="menu">
                    <div class="tabs">
                        <div class="tab active" onclick="filterMenu('all')">Tous</div>
                        <div class="tab" onclick="filterMenu('burger')">Burgers</div>
                        <div class="tab" onclick="filterMenu('grill')">Grillades</div>
                        <div class="tab" onclick="filterMenu('wrap')">Wraps</div>
                        <div class="tab" onclick="filterMenu('dessert')">Desserts</div>
                        <div class="tab" onclick="filterMenu('boisson')">Boissons</div>
                    </div>

                    <div class="search-bar">
                        <i class="fas fa-search"></i>
                        <input type="text" placeholder="Rechercher un plat..." id="menuSearch">
                    </div>

                    <div class="menu-items-grid" id="menuItemsGrid">
                        <!-- Dynamically populated -->
                    </div>
                </div>

                <!-- Clients Section -->
                <div class="section-content" id="clients">
                    <div class="search-bar">
                        <i class="fas fa-search"></i>
                        <input type="text" placeholder="Rechercher un client..." id="clientSearch">
                    </div>

                    <div class="data-table">
                        <div class="table-header">
                            <h3>Base de Données Clients</h3>
                            <div class="table-actions">
                                <button class="btn-sm btn-gold" onclick="openModal('newClientModal')">
                                    <i class="fas fa-plus"></i> Nouveau Client
                                </button>
                            </div>
                        </div>
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nom</th>
                                    <th>Téléphone</th>
                                    <th>Visites</th>
                                    <th>Dépenses totales</th>
                                    <th>Préférences</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="clientsTable">
                                <!-- Dynamically populated -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Livraisons Section -->
                <div class="section-content" id="livraisons">
                    <div class="tabs">
                        <div class="tab active" onclick="filterDeliveries('all')">Toutes</div>
                        <div class="tab" onclick="filterDeliveries('pending')">En attente</div>
                        <div class="tab" onclick="filterDeliveries('preparing')">En préparation</div>
                        <div class="tab" onclick="filterDeliveries('ready')">Prêtes</div>
                        <div class="tab" onclick="filterDeliveries('delivering')">En livraison</div>
                        <div class="tab" onclick="filterDeliveries('delivered')">Livrées</div>
                    </div>

                    <div class="stats-grid" style="margin-bottom: 2rem;">
                        <div class="stat-card">
                            <div class="stat-header">
                                <div class="stat-icon gold"><i class="fas fa-motorcycle"></i></div>
                            </div>
                            <div class="stat-value" id="activeDeliveries">5</div>
                            <div class="stat-label">Livraisons actives</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-header">
                                <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
                            </div>
                            <div class="stat-value" id="deliveredToday">12</div>
                            <div class="stat-label">Livrées aujourd'hui</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-header">
                                <div class="stat-icon blue"><i class="fas fa-clock"></i></div>
                            </div>
                            <div class="stat-value">28 min</div>
                            <div class="stat-label">Temps moyen</div>
                        </div>
                    </div>

                    <h3 style="margin-bottom: 1rem; color: var(--primary);">Livreurs disponibles</h3>
                    <div id="livreursList">
                        <!-- Dynamically populated -->
                    </div>

                    <h3 style="margin: 2rem 0 1rem; color: var(--primary);">Commandes en cours</h3>
                    <div id="deliveriesList">
                        <!-- Dynamically populated -->
                    </div>
                </div>

                <!-- Personnel Section -->
                <div class="section-content" id="personnel">
                    <div class="stats-grid" style="margin-bottom: 2rem;">
                        <div class="stat-card">
                            <div class="stat-header">
                                <div class="stat-icon gold"><i class="fas fa-users"></i></div>
                            </div>
                            <div class="stat-value">12</div>
                            <div class="stat-label">Employés actifs</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-header">
                                <div class="stat-icon blue"><i class="fas fa-euro-sign"></i></div>
                            </div>
                            <div class="stat-value">24,500 €</div>
                            <div class="stat-label">Masse salariale/mois</div>
                        </div>
                    </div>

                    <div class="data-table">
                        <div class="table-header">
                            <h3>Liste du Personnel</h3>
                            <div class="table-actions">
                                <button class="btn-sm btn-gold" onclick="openModal('newEmployeeModal')">
                                    <i class="fas fa-plus"></i> Nouvel Employé
                                </button>
                            </div>
                        </div>
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nom</th>
                                    <th>Rôle</th>
                                    <th>Date d'entrée</th>
                                    <th>Salaire brut</th>
                                    <th>Contrat</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="employeesTable">
                                <!-- Dynamically populated -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Finances Section -->
                <div class="section-content" id="finances">
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-header">
                                <div class="stat-icon green"><i class="fas fa-arrow-up"></i></div>
                            </div>
                            <div class="stat-value" id="totalRevenue">45,230 €</div>
                            <div class="stat-label">Recettes ce mois</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-header">
                                <div class="stat-icon red"><i class="fas fa-arrow-down"></i></div>
                            </div>
                            <div class="stat-value" id="totalExpenses">28,450 €</div>
                            <div class="stat-label">Dépenses ce mois</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-header">
                                <div class="stat-icon gold"><i class="fas fa-chart-line"></i></div>
                            </div>
                            <div class="stat-value" id="grossMargin">16,780 €</div>
                            <div class="stat-label">Marge brute</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-header">
                                <div class="stat-icon blue"><i class="fas fa-wallet"></i></div>
                            </div>
                            <div class="stat-value">32,150 €</div>
                            <div class="stat-label">Trésorerie</div>
                        </div>
                    </div>

                    <div class="chart-container">
                        <div class="chart-header">
                            <h3>Évolution Financière</h3>
                            <div class="chart-period">
                                <button class="period-btn">Jour</button>
                                <button class="period-btn active">Semaine</button>
                                <button class="period-btn">Mois</button>
                                <button class="period-btn">Année</button>
                            </div>
                        </div>
                        <div class="chart-bar" id="financeChart">
                            <!-- Dynamically populated -->
                        </div>
                    </div>

                    <div class="data-table">
                        <div class="table-header">
                            <h3>Dernières Transactions</h3>
                            <div class="table-actions">
                                <button class="btn-sm btn-gold" onclick="openModal('newExpenseModal')">
                                    <i class="fas fa-plus"></i> Nouvelle Dépense
                                </button>
                            </div>
                        </div>
                        <table>
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Description</th>
                                    <th>Catégorie</th>
                                    <th>Type</th>
                                    <th>Montant</th>
                                </tr>
                            </thead>
                            <tbody id="transactionsTable">
                                <!-- Dynamically populated -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Analytics Section -->
                <div class="section-content" id="analytics">
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-header">
                                <div class="stat-icon gold"><i class="fas fa-crown"></i></div>
                            </div>
                            <div class="stat-value">Vivacité Burger</div>
                            <div class="stat-label">Produit le plus vendu</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-header">
                                <div class="stat-icon green"><i class="fas fa-smile"></i></div>
                            </div>
                            <div class="stat-value">4.6/5</div>
                            <div class="stat-label">Satisfaction client</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-header">
                                <div class="stat-icon blue"><i class="fas fa-redo"></i></div>
                            </div>
                            <div class="stat-value">68%</div>
                            <div class="stat-label">Taux de retour</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-header">
                                <div class="stat-icon red"><i class="fas fa-fire"></i></div>
                            </div>
                            <div class="stat-value">19h-21h</div>
                            <div class="stat-label">Heures de pointe</div>
                        </div>
                    </div>

                    <div class="chart-container">
                        <div class="chart-header">
                            <h3>Ventes par Catégorie</h3>
                        </div>
                        <div class="chart-bar" id="categoryChart">
                            <!-- Dynamically populated -->
                        </div>
                    </div>

                    <div class="chart-container">
                        <div class="chart-header">
                            <h3>Évolution Hebdomadaire</h3>
                        </div>
                        <div class="chart-bar" id="weeklyChart">
                            <!-- Dynamically populated -->
                        </div>
                    </div>

                    <div class="data-table">
                        <div class="table-header">
                            <h3>Rapports Disponibles</h3>
                        </div>
                        <table>
                            <thead>
                                <tr>
                                    <th>Rapport</th>
                                    <th>Période</th>
                                    <th>Date de génération</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><i class="fas fa-file-alt" style="color: var(--secondary); margin-right: 0.5rem;"></i> Rapport Journalier</td>
                                    <td>07/05/2026</td>
                                    <td>Aujourd'hui, 18:00</td>
                                    <td>
                                        <button class="btn-sm btn-outline"><i class="fas fa-eye"></i></button>
                                        <button class="btn-sm btn-gold"><i class="fas fa-download"></i></button>
                                    </td>
                                </tr>
                                <tr>
                                    <td><i class="fas fa-file-alt" style="color: var(--secondary); margin-right: 0.5rem;"></i> Rapport Hebdomadaire</td>
                                    <td>Semaine 18</td>
                                    <td>Dimanche, 20:00</td>
                                    <td>
                                        <button class="btn-sm btn-outline"><i class="fas fa-eye"></i></button>
                                        <button class="btn-sm btn-gold"><i class="fas fa-download"></i></button>
                                    </td>
                                </tr>
                                <tr>
                                    <td><i class="fas fa-file-alt" style="color: var(--secondary); margin-right: 0.5rem;"></i> Rapport Mensuel</td>
                                    <td>Avril 2026</td>
                                    <td>01/05/2026</td>
                                    <td>
                                        <button class="btn-sm btn-outline"><i class="fas fa-eye"></i></button>
                                        <button class="btn-sm btn-gold"><i class="fas fa-download"></i></button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Modals -->
    <!-- New Order Modal -->
    <div class="modal-overlay" id="newOrderModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Nouvelle Commande</h3>
                <button class="modal-close" onclick="closeModal('newOrderModal')"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label>Type de commande</label>
                        <select id="orderType">
                            <option value="sur-place">Sur place</option>
                            <option value="a-emporter">À emporter</option>
                            <option value="livraison">Livraison</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Table/Client</label>
                        <input type="text" id="orderClient" placeholder="N° table ou nom client">
                    </div>
                </div>
                <div class="form-group">
                    <label>Articles</label>
                    <div id="orderItems" style="max-height: 200px; overflow-y: auto; border: 1px solid rgba(0,0,0,0.1); border-radius: 10px; padding: 1rem;">
                        <!-- Dynamically populated -->
                    </div>
                </div>
                <div class="form-group">
                    <label>Notes spéciales</label>
                    <textarea id="orderNotes" placeholder="Allergies, préférences..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal('newOrderModal')">Annuler</button>
                <button class="btn btn-primary" onclick="createOrder()">Créer la commande</button>
            </div>
        </div>
    </div>

    <!-- New Client Modal -->
    <div class="modal-overlay" id="newClientModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Nouveau Client</h3>
                <button class="modal-close" onclick="closeModal('newClientModal')"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label>Nom</label>
                        <input type="text" id="clientName" placeholder="Nom du client">
                    </div>
                    <div class="form-group">
                        <label>Prénom</label>
                        <input type="text" id="clientFirstName" placeholder="Prénom">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Téléphone</label>
                        <input type="tel" id="clientPhone" placeholder="06 12 34 56 78">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" id="clientEmail" placeholder="client@email.com">
                    </div>
                </div>
                <div class="form-group">
                    <label>Adresse</label>
                    <textarea id="clientAddress" placeholder="Adresse complète..."></textarea>
                </div>
                <div class="form-group">
                    <label>Préférences</label>
                    <input type="text" id="clientPreferences" placeholder="Plats préférés, allergies...">
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal('newClientModal')">Annuler</button>
                <button class="btn btn-primary" onclick="createClient()">Enregistrer</button>
            </div>
        </div>
    </div>

    <!-- New Employee Modal -->
    <div class="modal-overlay" id="newEmployeeModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Nouvel Employé</h3>
                <button class="modal-close" onclick="closeModal('newEmployeeModal')"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label>Nom</label>
                        <input type="text" id="empName" placeholder="Nom">
                    </div>
                    <div class="form-group">
                        <label>Prénom</label>
                        <input type="text" id="empFirstName" placeholder="Prénom">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Rôle</label>
                        <select id="empRole">
                            <option value="serveur">Serveur</option>
                            <option value="cuisinier">Cuisinier</option>
                            <option value="livreur">Livreur</option>
                            <option value="manager">Manager</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Salaire brut mensuel</label>
                        <input type="number" id="empSalary" placeholder="2500">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Date d'entrée</label>
                        <input type="date" id="empStartDate">
                    </div>
                    <div class="form-group">
                        <label>Type de contrat</label>
                        <select id="empContract">
                            <option value="cdi">CDI</option>
                            <option value="cdd">CDD</option>
                            <option value="stage">Stage</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeModal('newEmployeeModal')">Annuler</button>
                <button class="btn btn-primary" onclick="createEmployee()">Enregistrer</button>
            </div>
        </div>
    </div>

    <!-- New Expense Modal -->
    <div class="modal-overlay" id="newExpenseModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Nouvelle Dépense</h3>
                <button class="modal-close" onclick="closeModal('newExpenseModal')"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form Je vais compléter et finaliser l'application complète avec toutes les fonctionnalités demandées.

```html
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vivacité Grill - Système de Gestion</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,400&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --primary: #0a0a0a; --primary-light: #1a1a1a; --secondary: #d4af37;
            --secondary-light: #e5c158; --secondary-dark: #b8941f; --bg-warm: #f8f7f4;
            --bg-cream: #f0efe9; --text-dark: #111111; --text-muted: #666;
            --success: #22c55e; --warning: #f59e0b; --danger: #ef4444; --info: #3b82f6;
            --glass: rgba(10, 10, 10, 0.75); --glass-border: rgba(212, 175, 55, 0.3);
            --shadow: 0 8px 32px rgba(0, 0, 0, 0.15); --gold-glow: 0 0 20px rgba(212, 175, 55, 0.3);
        }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-warm); color: var(--text-dark); overflow-x: hidden; }
        h1, h2, h3, h4 { font-family: 'Cormorant Garamond', serif; font-weight: 300; letter-spacing: -0.02em; }

        /* Login */
        .login-screen { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(135deg, var(--primary) 0%, #1a1a2e 100%); display: flex; align-items: center; justify-content: center; z-index: 10000; transition: opacity 0.5s; }
        .login-screen.hidden { opacity: 0; pointer-events: none; }
        .login-box { background: rgba(255,255,255,0.05); backdrop-filter: blur(20px); border: 1px solid var(--glass-border); border-radius: 24px; padding: 3rem; width: 90%; max-width: 450px; text-align: center; box-shadow: 0 25px 50px rgba(0,0,0,0.3); }
        .login-logo { width: 100px; margin-bottom: 1.5rem; filter: drop-shadow(0 0 15px rgba(212, 175, 55, 0.4)); }
        .login-box h2 { color: var(--secondary); font-size: 2rem; margin-bottom: 0.5rem; }
        .login-box p { color: rgba(255,255,255,0.6); margin-bottom: 2rem; }
        .form-group { margin-bottom: 1.5rem; text-align: left; }
        .form-group label { display: block; color: var(--secondary); margin-bottom: 0.5rem; font-size: 0.9rem; font-weight: 500; }
        .form-group input, .form-group select { width: 100%; padding: 1rem; border: 1px solid rgba(212, 175, 55, 0.3); border-radius: 12px; background: rgba(255,255,255,0.05); color: white; font-size: 1rem; transition: all 0.3s; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: var(--secondary); box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1); }
        .btn-login { width: 100%; padding: 1rem; background: var(--secondary); color: var(--primary); border: none; border-radius: 12px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: all 0.3s; text-transform: uppercase; letter-spacing: 0.05em; }
        .btn-login:hover { background: var(--secondary-light); transform: translateY(-2px); box-shadow: var(--gold-glow); }

        /* App Layout */
        .app-container { display: none; min-height: 100vh; }
        .app-container.active { display: flex; }
        .sidebar { width: 280px; background: var(--primary); color: white; position: fixed; height: 100vh; overflow-y: auto; z-index: 100; transition: transform 0.3s; }
        .sidebar-header { padding: 2rem; border-bottom: 1px solid rgba(212, 175, 55, 0.2); text-align: center; }
        .sidebar-logo { width: 80px; margin-bottom: 1rem; }
        .sidebar-header h3 { color: var(--secondary); font-size: 1.5rem; }
        .sidebar-header p { color: rgba(255,255,255,0.5); font-size: 0.85rem; margin-top: 0.3rem; }
        .nav-menu { padding: 1.5rem 0; }
        .nav-item { display: flex; align-items: center; gap: 1rem; padding: 1rem 2rem; color: rgba(255,255,255,0.7); text-decoration: none; transition: all 0.3s; cursor: pointer; border-left: 3px solid transparent; }
        .nav-item:hover, .nav-item.active { background: rgba(212, 175, 55, 0.1); color: var(--secondary); border-left-color: var(--secondary); }
        .nav-item i { width: 24px; text-align: center; font-size: 1.1rem; }
        .nav-item span { font-size: 0.95rem; font-weight: 500; }
        .sidebar-footer { padding: 1.5rem 2rem; border-top: 1px solid rgba(212, 175, 55, 0.2); position: absolute; bottom: 0; width: 100%; }
        .user-info { display: flex; align-items: center; gap: 1rem; }
        .user-avatar { width: 40px; height: 40px; border-radius: 50%; background: var(--secondary); display: flex; align-items: center; justify-content: center; color: var(--primary); font-weight: 600; }
        .user-details h4 { color: white; font-size: 0.95rem; font-family: 'Inter', sans-serif; font-weight: 600; }
        .user-details p { color: var(--secondary); font-size: 0.8rem; }

        .main-content { margin-left: 280px; flex: 1; min-height: 100vh; background: var(--bg-warm); }
        .top-bar { background: white; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); position: sticky; top: 0; z-index: 50; }
        .page-title h1 { color: var(--primary); font-size: 1.8rem; }
        .page-title p { color: var(--text-muted); font-size: 0.9rem; }
        .top-actions { display: flex; gap: 1rem; align-items: center; }
        .notification-btn { position: relative; width: 40px; height: 40px; border-radius: 50%; border: 1px solid rgba(212, 175, 55, 0.3); background: white; color: var(--primary); cursor: pointer; transition: all 0.3s; display: flex; align-items: center; justify-content: center; }
        .notification-btn:hover { background: var(--secondary); color: var(--primary); }
        .notification-badge { position: absolute; top: -5px; right: -5px; background: var(--danger); color: white; width: 20px; height: 20px; border-radius: 50%; font-size: 0.7rem; display: flex; align-items: center; justify-content: center; font-weight: 600; }
        .content-area { padding: 2rem; }

        /* Dashboard */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 2rem; }
        .stat-card { background: white; border-radius: 16px; padding: 1.5rem; box-shadow: var(--shadow); border: 1px solid rgba(212, 175, 55, 0.1); transition: all 0.3s; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(0,0,0,0.1); }
        .stat-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem; }
        .stat-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; }
        .stat-icon.gold { background: rgba(212, 175, 55, 0.1); color: var(--secondary); }
        .stat-icon.green { background: rgba(34, 197, 94, 0.1); color: var(--success); }
        .stat-icon.blue { background: rgba(59, 130, 246, 0.1); color: var(--info); }
        .stat-icon.red { background: rgba(239, 68, 68, 0.1); color: var(--danger); }
        .stat-trend { font-size: 0.85rem; font-weight: 600; padding: 0.3rem 0.6rem; border-radius: 20px; }
        .stat-trend.up { background: rgba(34, 197, 94, 0.1); color: var(--success); }
        .stat-trend.down { background: rgba(239, 68, 68, 0.1); color: var(--danger); }
        .stat-value { font-size: 2rem; font-weight: 700; color: var(--primary); margin-bottom: 0.3rem; }
        .stat-label { color: var(--text-muted); font-size: 0.9rem; }

        .quick-actions { display: flex; gap: 1rem; margin-bottom: 2rem; flex-wrap: wrap; }
        .quick-action-btn { padding: 1rem 1.5rem; background: white; border: 1px solid rgba(212, 175, 55, 0.2); border-radius: 12px; display: flex; align-items: center; gap: 0.8rem; cursor: pointer; transition: all 0.3s; color: var(--primary); font-weight: 500; }
        .quick-action-btn:hover { background: var(--secondary); color: var(--primary); transform: translateY(-2px); box-shadow: var(--gold-glow); }

        /* Tables */
        .data-table { background: white; border-radius: 16px; overflow: hidden; box-shadow: var(--shadow); border: 1px solid rgba(212, 175, 55, 0.1); }
        .table-header { padding: 1.5rem; border-bottom: 1px solid rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; }
        .table-header h3 { color: var(--primary); font-size: 1.3rem; }
        .table-actions { display: flex; gap: 0.5rem; }
        .btn-sm { padding: 0.5rem 1rem; border-radius: 8px; border: none; font-size: 0.85rem; cursor: pointer; transition: all 0.3s; display: inline-flex; align-items: center; gap: 0.5rem; }
        .btn-gold { background: var(--secondary); color: var(--primary); font-weight: 600; }
        .btn-gold:hover { background: var(--secondary-light); box-shadow: var(--gold-glow); }
        .btn-outline { background: transparent; border: 1px solid rgba(212, 175, 55, 0.3); color: var(--primary); }
        .btn-outline:hover { background: rgba(212, 175, 55, 0.1); }
        table { width: 100%; border-collapse: collapse; }
        th { background: var(--bg-cream); padding: 1rem; text-align: left; font-size: 0.85rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em; }
        td { padding: 1rem; border-bottom: 1px solid rgba(0,0,0,0.03); font-size: 0.95rem; }
        tr:hover { background: rgba(212, 175, 55, 0.02); }
        .status-badge { padding: 0.4rem 0.8rem; border-radius: 20px; font-size: 0.8rem; font-weight: 600; display: inline-block; }
        .status-pending { background: rgba(245, 158, 11, 0.1); color: var(--warning); }
        .status-preparing { background: rgba(59, 130, 246, 0.1); color: var(--info); }
        .status-ready { background: rgba(34, 197, 94, 0.1); color: var(--success); }
        .status-delivered { background: rgba(212, 175, 55, 0.1); color: var(--secondary-dark); }
        .status-paid { background: rgba(34, 197, 94, 0.1); color: var(--success); }

        /* Floor Plan */
        .floor-plan { background: white; border-radius: 16px; padding: 2rem; box-shadow: var(--shadow); border: 1px solid rgba(212, 175, 55, 0.1); }
        .floor-plan h3 { color: var(--primary); margin-bottom: 1.5rem; font-size: 1.3rem; }
        .tables-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 1rem; }
        .table-item { aspect-ratio: 1; border-radius: 16px; display: flex; flex-direction: column; align-items: center; justify-content: center; cursor: pointer; transition: all 0.3s; border: 2px solid transparent; position: relative; }
        .table-item.free { background: rgba(34, 197, 94, 0.1); color: var(--success); border-color: rgba(34, 197, 94, 0.3); }
        .table-item.occupied { background: rgba(239, 68, 68, 0.1); color: var(--danger); border-color: rgba(239, 68, 68, 0.3); }
        .table-item.reserved { background: rgba(245, 158, 11, 0.1); color: var(--warning); border-color: rgba(245, 158, 11, 0.3); }
        .table-item:hover { transform: scale(1.05); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .table-number { font-size: 1.5rem; font-weight: 700; }
        .table-status { font-size: 0.75rem; margin-top: 0.3rem; text-transform: uppercase; letter-spacing: 0.05em; }
        .table-time { position: absolute; top: 8px; right: 8px; font-size: 0.7rem; background: rgba(0,0,0,0.1); padding: 0.2rem 0.5rem; border-radius: 10px; }

        /* Modal */
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); backdrop-filter: blur(5px); z-index: 1000; display: none; align-items: center; justify-content: center; }
        .modal-overlay.active { display: flex; }
        .modal { background: white; border-radius: 24px; width: 90%; max-width: 600px; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 50px rgba(0,0,0,0.2); animation: modalSlide 0.3s ease; }
        @keyframes modalSlide { from { opacity: 0; transform: translateY(-30px); } to { opacity: 1; transform: translateY(0); } }
        .modal-header { padding: 1.5rem 2rem; border-bottom: 1px solid rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; }
        .modal-header h3 { color: var(--primary); font-size: 1.5rem; }
        .modal-close { width: 36px; height: 36px; border-radius: 50%; border: none; background: var(--bg-cream); color: var(--text-muted); cursor: pointer; transition: all 0.3s; display: flex; align-items: center; justify-content: center; }
        .modal-close:hover { background: var(--danger); color: white; }
        .modal-body { padding: 2rem; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        .modal-footer { padding: 1.5rem 2rem; border-top: 1px solid rgba(0,0,0,0.05); display: flex; justify-content: flex-end; gap: 1rem; }
        .btn { padding: 0.8rem 1.5rem; border-radius: 10px; border: none; font-size: 0.95rem; cursor: pointer; transition: all 0.3s; font-weight: 500; }
        .btn-secondary { background: var(--bg-cream); color: var(--text-dark); }
        .btn-secondary:hover { background: #e5e5e5; }
        .btn-primary { background: var(--secondary); color: var(--primary); font-weight: 600; }
        .btn-primary:hover { background: var(--secondary-light); box-shadow: var(--gold-glow); }

        /* Menu Items */
        .menu-items-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1.5rem; }
        .menu-item-card { background: white; border-radius: 16px; overflow: hidden; box-shadow: var(--shadow); border: 1px solid rgba(212, 175, 55, 0.1); transition: all 0.3s; position: relative; }
        .menu-item-card:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(0,0,0,0.1); }
        .menu-item-card.out-of-stock { opacity: 0.6; filter: grayscale(0.8); pointer-events: none; }
        .menu-item-card.out-of-stock::after { content: 'RUPTURE'; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%) rotate(-15deg); background: var(--danger); color: white; padding: 0.5rem 1.5rem; font-weight: 700; font-size: 1.2rem; letter-spacing: 0.1em; border-radius: 8px; z-index: 10; }
        .menu-item-img { width: 100%; height: 180px; object-fit: cover; }
        .menu-item-info { padding: 1.5rem; }
        .menu-item-category { color: var(--secondary-dark); font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 0.5rem; }
        .menu-item-name { font-family: 'Cormorant Garamond', serif; font-size: 1.3rem; color: var(--primary); margin-bottom: 0.5rem; }
        .menu-item-price { font-size: 1.2rem; font-weight: 700; color: var(--secondary-dark); }
        .menu-item-actions { padding: 0 1.5rem 1.5rem; display: flex; gap: 0.5rem; }

        /* Delivery */
        .delivery-card { background: white; border-radius: 16px; padding: 1.5rem; box-shadow: var(--shadow); border: 1px solid rgba(212, 175, 55, 0.1); margin-bottom: 1rem; display: flex; gap: 1.5rem; align-items: center; }
        .delivery-status-icon { width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; flex-shrink: 0; }
        .delivery-status-icon.pending { background: rgba(245, 158, 11, 0.1); color: var(--warning); }
        .delivery-status-icon.preparing { background: rgba(59, 130, 246, 0.1); color: var(--info); }
        .delivery-status-icon.ready { background: rgba(34, 197, 94, 0.1); color: var(--success); }
        .delivery-status-icon.delivering { background: rgba(212, 175, 55, 0.1); color: var(--secondary); }
        .delivery-info h4 { font-family: 'Inter', sans-serif; font-size: 1.1rem; color: var(--primary); margin-bottom: 0.3rem; }
        .delivery-info p { color: var(--text-muted); font-size: 0.9rem; margin-bottom: 0.5rem; }
        .delivery-progress { display: flex; gap: 0.5rem; margin-top: 0.5rem; }
        .progress-step { flex: 1; height: 4px; background: rgba(0,0,0,0.05); border-radius: 2px; position: relative; }
        .progress-step.active { background: var(--secondary); }
        .progress-step.completed { background: var(--success); }

        /* HR */
        .employee-card { background: white; border-radius: 16px; padding: 1.5rem; box-shadow: var(--shadow); border: 1px solid rgba(212, 175, 55, 0.1); text-align: center; transition: all 0.3s; }
        .employee-card:hover { transform: translateY(-5px); }
        .employee-avatar { width: 80px; height: 80px; border-radius: 50%; margin: 0 auto 1rem; background: linear-gradient(135deg, var(--secondary), var(--secondary-light)); display: flex; align-items: center; justify-content: center; color: var(--primary); font-size: 2rem; font-weight: 700; }
        .employee-name { font-family: 'Cormorant Garamond', serif; font-size: 1.3rem; color: var(--primary); margin-bottom: 0.3rem; }
        .employee-role { color: var(--secondary-dark); font-size: 0.9rem; font-weight: 500; margin-bottom: 1rem; }
        .employee-salary { font-size: 1.2rem; font-weight: 700; color: var(--primary); padding-top: 1rem; border-top: 1px solid rgba(0,0,0,0.05); }

        /* Client Profile */
        .client-profile { background: white; border-radius: 16px; padding: 2rem; box-shadow: var(--shadow); border: 1px solid rgba(212, 175, 55, 0.1); }
        .client-header { display: flex; gap: 1.5rem; align-items: center; margin-bottom: 2rem; padding-bottom: 2rem; border-bottom: 1px solid rgba(0,0,0,0.05); }
        .client-avatar-large { width: 100px; height: 100px; border-radius: 50%; background: linear-gradient(135deg, var(--secondary), var(--secondary-light)); display: flex; align-items: center; justify-content: center; color: var(--primary); font-size: 2.5rem; font-weight: 700; }
        .client-header-info h3 { font-family: 'Cormorant Garamond', serif; font-size: 1.8rem; color: var(--primary); margin-bottom: 0.3rem; }
        .client-header-info p { color: var(--text-muted); margin-bottom: 0.5rem; }
        .client-stats { display: flex; gap: 2rem; }
        .client-stat { text-align: center; }
        .client-stat-value { font-size: 1.5rem; font-weight: 700; color: var(--secondary-dark); }
        .client-stat-label { font-size: 0.85rem; color: var(--text-muted); }

        /* Notification Panel */
        .notification-panel { position: absolute; top: 60px; right: 0; width: 350px; background: white; border-radius: 16px; box-shadow: 0 25px 50px rgba(0,0,0,0.15); border: 1px solid rgba(212, 175, 55, 0.1); z-index: 200; display: none; overflow: hidden; }
        .notification-panel.active { display: block; animation: slideDown 0.3s ease; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        .notification-header { padding: 1rem 1.5rem; border-bottom: 1px solid rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; }
        .notification-header h4 { font-family: 'Inter', sans-serif; font-size: 1rem; color: var(--primary); }
        .notification-list { max-height: 400px; overflow-y: auto; }
        .notification-item { padding: 1rem 1.5rem; border-bottom: 1px solid rgba(0,0,0,0.03); display: flex; gap: 1rem; align-items: flex-start; cursor: pointer; transition: all 0.3s; }
        .notification-item:hover { background: rgba(212, 175, 55, 0.02); }
        .notification-item.unread { background: rgba(212, 175, 55, 0.05); }
        .notification-icon { width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 1rem; }
        .notification-icon.order { background: rgba(59, 130, 246, 0.1); color: var(--info); }
        .notification-icon.alert { background: rgba(239, 68, 68, 0.1); color: var(--danger); }
        .notification-icon.success { background: rgba(34, 197, 94, 0.1); color: var(--success); }
        .notification-content p { font-size: 0.9rem; color: var(--text-dark); margin-bottom: 0.2rem; }
        .notification-content span { font-size: 0.8rem; color: var(--text-muted); }

        /* Charts */
        .chart-container { background: white; border-radius: 16px; padding: 1.5rem; box-shadow: var(--shadow); border: 1px solid rgba(212, 175, 55, 0.1); margin-bottom: 1.5rem; }
        .chart-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .chart-header h3 { color: var(--primary); font-size: 1.2rem; }
        .chart-period { display: flex; gap: 0.5rem; }
        .period-btn { padding: 0.4rem 1rem; border-radius: 20px; border: 1px solid rgba(212, 175, 55, 0.3); background: white; color: var(--text-muted); font-size: 0.85rem; cursor: pointer; transition: all 0.3s; }
        .period-btn.active, .period-btn:hover { background: var(--secondary); color: var(--primary); border-color: var(--secondary); }
        .chart-bar { display: flex; align-items: flex-end; gap: 0.5rem; height: 200px; padding-bottom: 2rem; border-bottom: 1px solid rgba(0,0,0,0.05); position: relative; }
        .bar-item { flex: 1; display: flex; flex-direction: column; align-items: center; gap: 0.5rem; position: relative; }
        .bar { width: 100%; background: linear-gradient(to top, var(--secondary), var(--secondary-light)); border-radius: 8px 8px 0 0; transition: all 0.3s; min-height: 20px; }
        .bar:hover { opacity: 0.8; }
        .bar-label { font-size: 0.8rem; color: var(--text-muted); position: absolute; bottom: -25px; white-space: nowrap; }
        .bar-value { font-size: 0.85rem; font-weight: 600; color: var(--primary); position: absolute; top: -25px; }

        /* Livreur */
        .livreur-card { background: white; border-radius: 16px; padding: 1.5rem; box-shadow: var(--shadow); border: 1px solid rgba(212, 175, 55, 0.1); display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem; }
        .livreur-status { width: 12px; height: 12px; border-radius: 50%; flex-shrink: 0; }
        .livreur-status.available { background: var(--success); box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.2); }
        .livreur-status.busy { background: var(--warning); box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.2); }
        .livreur-status.offline { background: var(--text-muted); }
        .livreur-info h4 { font-family: 'Inter', sans-serif; font-size: 1rem; color: var(--primary); }
        .livreur-info p { font-size: 0.85rem; color: var(--text-muted); }
        .livreur-actions { margin-left: auto; }

        /* Search & Tabs */
        .search-bar { position: relative; margin-bottom: 1.5rem; }
        .search-bar input { width: 100%; padding: 1rem 1rem 1rem 3rem; border: 1px solid rgba(212, 175, 55, 0.2); border-radius: 12px; font-size: 0.95rem; transition: all 0.3s; }
        .search-bar input:focus { outline: none; border-color: var(--secondary); box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1); }
        .search-bar i { position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--text-muted); }
        .tabs { display: flex; gap: 0.5rem; margin-bottom: 2rem; border-bottom: 1px solid rgba(0,0,0,0.05); padding-bottom: 1rem; flex-wrap: wrap; }
        .tab { padding: 0.8rem 1.5rem; border-radius: 10px; cursor: pointer; transition: all 0.3s; font-weight: 500; color: var(--text-muted); }
        .tab:hover { background: rgba(212, 175, 55, 0.1); color: var(--secondary-dark); }
        .tab.active { background: var(--secondary); color: var(--primary); }

        /* Section visibility */
        .section-content { display: none; }
        .section-content.active { display: block; animation: fadeIn 0.3s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        /* Order detail */
        .order-items-list { margin: 1rem 0; }
        .order-item-row { display: flex; justify-content: space-between; padding: 0.8rem 0; border-bottom: 1px solid rgba(0,0,0,0.05); }
        .order-item-name { font-weight: 500; }
        .order-item-price { color: var(--secondary-dark); font-weight: 600; }
        .order-total { display: flex; justify-content: space-between; padding: 1rem 0; font-size: 1.2rem; font-weight: 700; border-top: 2px solid var(--secondary); margin-top: 1rem; }

        /* Map */
        .map-container { width: 100%; height: 400px; border-radius: 20px; overflow: hidden; margin-bottom: 4rem; box-shadow: 0 10px 40px rgba(0,0,0,0.3); border: 2px solid rgba(212, 175, 55, 0.3); position: relative; }
        .map-container iframe { width: 100%; height: 100%; border: none; filter: grayscale(0.3) contrast(1.1); }
        .map-overlay { position: absolute; top: 0; left: 0; right: 0; bottom: 0; pointer-events: none; border-radius: 20px; box-shadow: inset 0 0 30px rgba(0,0,0,0.3); }
        .map-info { position: absolute; bottom: 20px; left: 20px; background: rgba(10, 10, 10, 0.9); padding: 1rem 1.5rem; border-radius: 12px; border: 1px solid var(--secondary); z-index: 2; }
        .map-info h4 { color: var(--secondary); font-size: 1.1rem; margin-bottom: 0.3rem; }
        .map-info p { color: rgba(255,255,255,0.8); font-size: 0.85rem; }

        /* Responsive */
        @media (max-width: 1024px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; }
            .form-row { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: 1fr; }
            .tables-grid { grid-template-columns: repeat(3, 1fr); }
            .notification-panel { width: 100%; right: -10px; }
            .map-container { height: 300px; }
        }
    </style>
</head>
<body>

    <!-- Login Screen -->
    <div class="login-screen" id="loginScreen">
        <div class="login-box">
            <img src="/mnt/agents/upload/LOGO LA VIVA copie fin.jpg.jpeg" alt="Vivacité Grill" class="login-logo">
            <h2>Vivacité Grill</h2>
            <p>Système de Gestion Intégré</p>
            <form id="loginForm">
                <div class="form-group">
                    <label>Identifiant</label>
                    <input type="text" id="username" placeholder="Votre identifiant" required>
                </div>
                <div class="form-group">
                    <label>Mot de passe</label>
                    <input type="password" id="password" placeholder="••••••••" required>
                </div>
                <div class="form-group">
                    <label>Rôle</label>
                    <select id="userRole">
                        <option value="manager">Manager</option>
                        <option value="serveur">Serveur</option>
                        <option value="cuisinier">Cuisinier</option>
                        <option value="livreur">Livreur</option>
                    </select>
                </div>
                <button type="submit" class="btn-login">Se Connecter</button>
            </form>
        </div>
    </div>

    <!-- Main Application -->
    <div class="app-container" id="appContainer">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <img src="/mnt/agents/upload/LOGO LA VIVA copie fin.jpg.jpeg" alt="Vivacité Grill" class="sidebar-logo">
                <h3>VIVACITÉ GRILL</h3>
                <p>Système de Gestion</p>
            </div>
            <nav class="nav-menu">
                <a class="nav-item active" data-section="dashboard" onclick="showSection('dashboard')"><i class="fas fa-chart-line"></i><span>Tableau de Bord</span></a>
                <a class="nav-item" data-section="commandes" onclick="showSection('commandes')"><i class="fas fa-utensils"></i><span>Commandes</span></a>
                <a class="nav-item" data-section="salle" onclick="showSection('salle')"><i class="fas fa-chair"></i><span>Plan de Salle</span></a>
                <a class="nav-item" data-section="menu" onclick="showSection('menu')"><i class="fas fa-book-open"></i><span>Carte & Menu</span></a>
                <a class="nav-item" data-section="clients" onclick="showSection('clients')"><i class="fas fa-users"></i><span>Clients</span></a>
                <a class="nav-item" data-section="livraisons" onclick="showSection('livraisons')"><i class="fas fa-motorcycle"></i><span>Livraisons</span></a>
                <a class="nav-item" data-section="personnel" onclick="showSection('personnel')"><i class="fas fa-user-tie"></i><span>Personnel</span></a>
                <a class="nav-item" data-section="finances" onclick="showSection('finances')"><i class="fas fa-euro-sign"></i><span>Finances</span></a>
                <a class="nav-item" data-section="analytics" onclick="showSection('analytics')"><i class="fas fa-chart-pie"></i><span>Analytics</span></a>
            </nav>
            <div class="sidebar-footer">
                <div class="user-info">
                    <div class="user-avatar" id="userAvatar">M</div>
                    <div class="user-details">
                        <h4 id="userName">Manager</h4>
                        <p id="userRole">Administrateur</p>
                    </div>
                </div>
            </div>
        </aside>

        <main class="main-content">
            <header class="top-bar">
                <div class="page-title">
                    <h1 id="pageTitle">Tableau de Bord</h1>
                    <p id="pageSubtitle">Vue d'ensemble de l'activité</p>
                </div>
                <div class="top-actions">
                    <button class="notification-btn" onclick="toggleNotifications()">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge" id="notifBadge">3</span>
                    </button>
                    <div class="notification-panel" id="notificationPanel">
                        <div class="notification-header">
                            <h4>Notifications</h4>
                            <button class="btn-sm btn-outline" onclick="markAllRead()">Tout lire</button>
                        </div>
                        <div class="notification-list" id="notificationList"></div>
                    </div>
                    <button class="btn-sm btn-gold" onclick="openModal('newOrderModal')"><i class="fas fa-plus"></i> Nouvelle Commande</button>
                </div>
            </header>

            <div class="content-area">
                <!-- Dashboard -->
                <div class="section-content active" id="dashboard">
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-header"><div class="stat-icon gold"><i class="fas fa-euro-sign"></i></div><span class="stat-trend up">+12%</span></div>
                            <div class="stat-value" id="caToday">1,245.00 €</div>
                            <div class="stat-label">Chiffre d'affaires aujourd'hui</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-header"><div class="stat-icon green"><i class="fas fa-shopping-bag"></i></div><span class="stat-trend up">+5%</span></div>
                            <div class="stat-value" id="ordersToday">24</div>
                            <div class="stat-label">Commandes aujourd'hui</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-header"><div class="stat-icon blue"><i class="fas fa-users"></i></div><span class="stat-trend up">+8%</span></div>
                            <div class="stat-value" id="clientsToday">18</div>
                            <div class="stat-label">Clients servis</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-header"><div class="stat-icon red"><i class="fas fa-clock"></i></div><span class="stat-trend down">-2%</span></div>
                            <div class="stat-value">12 min</div>
                            <div class="stat-label">Temps moyen de service</div>
                        </div>
                    </div>

                    <div class="quick-actions">
                        <button class="quick-action-btn" onclick="openModal('newOrderModal')"><i class="fas fa-plus-circle"></i> Nouvelle Commande</button>
                        <button class="quick-action-btn" onclick="showSection('salle')"><i class="fas fa-chair"></i> Plan de Salle</button>
                        <button class="quick-action-btn" onclick="showSection('livraisons')"><i class="fas fa-motorcycle"></i> Livraisons</button>
                        <button class="quick-action-btn" onclick="generateReport()"><i class="fas fa-file-alt"></i> Rapport Journalier</button>
                    </div>

                    <div class="data-table">
                        <div class="table-header">
                            <h3>Commandes en cours</h3>
                            <div class="table-actions"><button class="btn-sm btn-outline" onclick="refreshOrders()"><i class="fas fa-sync"></i></button></div>
                        </div>
                        <table>
                            <thead><tr><th>N°</th><th>Table/Client</th><th>Heure</th><th>Articles</th><th>Total</th><th>Statut</th><th>Actions</th></tr></thead>
                            <tbody id="activeOrdersTable"></tbody>
                        </table>
                    </div>
                </div>

                <!-- Commandes -->
                <div class="section-content" id="commandes">
                    <div class="tabs">
                        <div class="tab active" onclick="filterOrders('all')">Toutes</div>
                        <div class="tab" onclick="filterOrders('pending')">En attente</div>
                        <div class="tab" onclick="filterOrders('preparing')">En préparation</div>
                        <div class="tab" onclick="filterOrders('ready')">Prêtes</div>
                        <div class="tab" onclick="filterOrders('served')">Servies</div>
                        <div class="tab" onclick="filterOrders('paid')">Payées</div>
                    </div>
                    <div class="search-bar"><i class="fas fa-search"></i><input type="text" placeholder="Rechercher une commande..." id="orderSearch"></div>
                    <div class="data-table">
                        <div class="table-header">
                            <h3>Historique des Commandes</h3>
                            <div class="table-actions"><button class="btn-sm btn-gold" onclick="openModal('newOrderModal')"><i class="fas fa-plus"></i> Nouvelle</button></div>
                        </div>
                        <table>
                            <thead><tr><th>N°</th><th>Client/Table</th><th>Type</th><th>Date</th><th>Articles</th><th>Total</th><th>Statut</th><th>Actions</th></tr></thead>
                            <tbody id="allOrdersTable"></tbody>
                        </table>
                    </div>
                </div>

                <!-- Plan de Salle -->
                <div class="section-content" id="salle">
                    <div class="floor-plan">
                        <h3>Plan de Salle - Niveau 1</h3>
                        <div class="tables-grid" id="tablesGrid"></div>
                    </div>
                </div>

                <!-- Menu -->
                <div class="section-content" id="menu">
                    <div class="tabs">
                        <div class="tab active" onclick="filterMenu('all')">Tous</div>
                        <div class="tab" onclick="filterMenu('burger')">Burgers</div>
                        <div class="tab" onclick="filterMenu('grill')">Grillades</div>
                        <div class="tab" onclick="filterMenu('wrap')">Wraps</div>
                        <div class="tab" onclick="filterMenu('dessert')">Desserts</div>
                        <div class="tab" onclick="filterMenu('boisson')">Boissons</div>
                    </div>
                    <div class="search-bar"><i class="fas fa-search"></i><input type="text" placeholder="Rechercher un plat..." id="menuSearch"></div>
                    <div class="menu-items-grid" id="menuItemsGrid"></div>
                </div>

                <!-- Clients -->
                <div class="section-content" id="clients">
                    <div class="search-bar"><i class="fas fa-search"></i><input type="text" placeholder="Rechercher un client..." id="clientSearch"></div>
                    <div class="data-table">
                        <div class="table-header">
                            <h3>Base de Données Clients</h3>
                            <div class="table-actions"><button class="btn-sm btn-gold" onclick="openModal('newClientModal')"><i class="fas fa-plus"></i> Nouveau Client</button></div>
                        </div>
                        <table>
                            <thead><tr><th>ID</th><th>Nom</th><th>Téléphone</th><th>Visites</th><th>Dépenses</th><th>Préférences</th><th>Actions</th></tr></thead>
                            <tbody id="clientsTable"></tbody>
                        </table>
                    </div>
                </div>

                <!-- Livraisons -->
                <div class="section-content" id="livraisons">
                    <div class="tabs">
                        <div class="tab active" onclick="filterDeliveries('all')">Toutes</div>
                        <div class="tab" onclick="filterDeliveries('pending')">En attente</div>
                        <div class="tab" onclick="filterDeliveries('preparing')">En préparation</div>
                        <div class="tab" onclick="filterDeliveries('ready')">Prêtes</div>
                        <div class="tab" onclick="filterDeliveries('delivering')">En livraison</div>
                        <div class="tab" onclick="filterDeliveries('delivered')">Livrées</div>
                    </div>
                    <div class="stats-grid" style="margin-bottom: 2rem;">
                        <div class="stat-card"><div class="stat-header"><div class="stat-icon gold"><i class="fas fa-motorcycle"></i></div></div><div class="stat-value" id="activeDeliveries">5</div><div class="stat-label">Livraisons actives</div></div>
                        <div class="stat-card"><div class="stat-header"><div class="stat-icon green"><i class="fas fa-check-circle"></i></div></div><div class="stat-value" id="deliveredToday">12</div><div class="stat-label">Livrées aujourd'hui</div></div>
                        <div class="stat-card"><div class="stat-header"><div class="stat-icon blue"><i class="fas fa-clock"></i></div></div><div class="stat-value">28 min</div><div class="stat-label">Temps moyen</div></div>
                    </div>
                    <h3 style="margin-bottom: 1rem; color: var(--primary);">Livreurs disponibles</h3>
                    <div id="livreursList"></div>
                    <h3 style="margin: 2rem 0 1rem; color: var(--primary);">Commandes en cours</h3>
                    <div id="deliveriesList"></div>
                </div>

                <!-- Personnel -->
                <div class="section-content" id="personnel">
                    <div class="stats-grid" style="margin-bottom: 2rem;">
                        <div class="stat-card"><div class="stat-header"><div class="stat-icon gold"><i class="fas fa-users"></i></div></div><div class="stat-value">12</div><div class="stat-label">Employés actifs</div></div>
                        <div class="stat-card"><div class="stat-header"><div class="stat-icon blue"><i class="fas fa-euro-sign"></i></div></div><div class="stat-value">24,500 €</div><div class="stat-label">Masse salariale/mois</div></div>
                    </div>
                    <div class="data-table">
                        <div class="table-header">
                            <h3>Liste du Personnel</h3>
                            <div class="table-actions"><button class="btn-sm btn-gold" onclick="openModal('newEmployeeModal')"><i class="fas fa-plus"></i> Nouvel Employé</button></div>
                        </div>
                        <table>
                            <thead><tr><th>ID</th><th>Nom</th><th>Rôle</th><th>Date d'entrée</th><th>Salaire brut</th><th>Contrat</th><th>Actions</th></tr></thead>
                            <tbody id="employeesTable"></tbody>
                        </table>
                    </div>
                </div>

                <!-- Finances -->
                <div class="section-content" id="finances">
                    <div class="stats-grid">
                        <div class="stat-card"><div class="stat-header"><div class="stat-icon green"><i class="fas fa-arrow-up"></i></div></div><div class="stat-value" id="totalRevenue">45,230 €</div><div class="stat-label">Recettes ce mois</div></div>
                        <div class="stat-card"><div class="stat-header"><div class="stat-icon red"><i class="fas fa-arrow-down"></i></div></div><div class="stat-value" id="totalExpenses">28,450 €</div><div class="stat-label">Dépenses ce mois</div></div>
                        <div class="stat-card"><div class="stat-header"><div class="stat-icon gold"><i class="fas fa-chart-line"></i></div></div><div class="stat-value" id="grossMargin">16,780 €</div><div class="stat-label">Marge brute</div></div>
                        <div class="stat-card"><div class="stat-header"><div class="stat-icon blue"><i class="fas fa-wallet"></i></div></div><div class="stat-value">32,150 €</div><div class="stat-label">Trésorerie</div></div>
                    </div>
                    <div class="chart-container">
                        <div class="chart-header"><h3>Évolution Financière</h3><div class="chart-period"><button class="period-btn">Jour</button><button class="period-btn active">Semaine</button><button class="period-btn">Mois</button><button class="period-btn">Année</button></div></div>
                        <div class="chart-bar" id="financeChart"></div>
                    </div>
                    <div class="data-table">
                        <div class="table-header"><h3>Dernières Transactions</h3><div class="table-actions"><button class="btn-sm btn-gold" onclick="openModal('newExpenseModal')"><i class="fas fa-plus"></i> Nouvelle Dépense</button></div></div>
                        <table>
                            <thead><tr><th>Date</th><th>Description</th><th>Catégorie</th><th>Type</th><th>Montant</th></tr></thead>
                            <tbody id="transactionsTable"></tbody>
                        </table>
                    </div>
                </div>

                <!-- Analytics -->
                <div class="section-content" id="analytics">
                    <div class="stats-grid">
                        <div class="stat-card"><div class="stat-header"><div class="stat-icon gold"><i class="fas fa-crown"></i></div></div><div class="stat-value">Vivacité Burger</div><div class="stat-label">Produit le plus vendu</div></div>
                        <div class="stat-card"><div class="stat-header"><div class="stat-icon green"><i class="fas fa-smile"></i></div></div><div class="stat-value">4.6/5</div><div class="stat-label">Satisfaction client</div></div>
                        <div class="stat-card"><div class="stat-header"><div class="stat-icon blue"><i class="fas fa-redo"></i></div></div><div class="stat-value">68%</div><div class="stat-label">Taux de retour</div></div>
                        <div class="stat-card"><div class="stat-header"><div class="stat-icon red"><i class="fas fa-fire"></i></div></div><div class="stat-value">19h-21h</div><div class="stat-label">Heures de pointe</div></div>
                    </div>
                    <div class="chart-container"><div class="chart-header"><h3>Ventes par Catégorie</h3></div><div class="chart-bar" id="categoryChart"></div></div>
                    <div class="chart-container"><div class="chart-header"><h3>Évolution Hebdomadaire</h3></div><div class="chart-bar" id="weeklyChart"></div></div>
                    <div class="data-table">
                        <div class="table-header"><h3>Rapports Disponibles</h3></div>
                        <table>
                            <thead><tr><th>Rapport</th><th>Période</th><th>Date de génération</th><th>Actions</th></tr></thead>
                            <tbody>
                                <tr><td><i class="fas fa-file-alt" style="color: var(--secondary); margin-right: 0.5rem;"></i> Rapport Journalier</td><td>07/05/2026</td><td>Aujourd'hui, 18:00</td><td><button class="btn-sm btn-outline"><i class="fas fa-eye"></i></button><button class="btn-sm btn-gold"><i class="fas fa-download"></i></button></td></tr>
                                <tr><td><i class="fas fa-file-alt" style="color: var(--secondary); margin-right: 0.5rem;"></i> Rapport Hebdomadaire</td><td>Semaine 18</td><td>Dimanche, 20:00</td><td><button class="btn-sm btn-outline"><i class="fas fa-eye"></i></button><button class="btn-sm btn-gold"><i class="fas fa-download"></i></button></td></tr>
                                <tr><td><i class="fas fa-file-alt" style="color: var(--secondary); margin-right: 0.5rem;"></i> Rapport Mensuel</td><td>Avril 2026</td><td>01/05/2026</td><td><button class="btn-sm btn-outline"><i class="fas fa-eye"></i></button><button class="btn-sm btn-gold"><i class="fas fa-download"></i></button></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Modals -->
    <div class="modal-overlay" id="newOrderModal">
        <div class="modal">
            <div class="modal-header"><h3>Nouvelle Commande</h3><button class="modal-close" onclick="closeModal('newOrderModal')"><i class="fas fa-times"></i></button></div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group"><label>Type de commande</label><select id="orderType"><option value="sur-place">Sur place</option><option value="a-emporter">À emporter</option><option value="livraison">Livraison</option></select></div>
                    <div class="form-group"><label>Table/Client</label><input type="text" id="orderClient" placeholder="N° table ou nom client"></div>
                </div>
                <div class="form-group"><label>Articles</label><div id="orderItems" style="max-height: 200px; overflow-y: auto; border: 1px solid rgba(0,0,0,0.1); border-radius: 10px; padding: 1rem;"></div></div>
                <div class="form-group"><label>Notes spéciales</label><textarea id="orderNotes" placeholder="Allergies, préférences..."></textarea></div>
            </div>
            <div class="modal-footer"><button class="btn btn-secondary" onclick="closeModal('newOrderModal')">Annuler</button><button class="btn btn-primary" onclick="createOrder()">Créer la commande</button></div>
        </div>
    </div>

    <div class="modal-overlay" id="newClientModal">
        <div class="modal">
            <div class="modal-header"><h3>Nouveau Client</h3><button class="modal-close" onclick="closeModal('newClientModal')"><i class="fas fa-times"></i></button></div>
            <div class="modal-body">
                <div class="form-row"><div class="form-group"><label>Nom</label><input type="text" id="clientName" placeholder="Nom du client"></div><div class="form-group"><label>Prénom</label><input type="text" id="clientFirstName" placeholder="Prénom"></div></div>
                <div class="form-row"><div class="form-group"><label>Téléphone</label><input type="tel" id="clientPhone" placeholder="06 12 34 56 78"></div><div class="form-group"><label>Email</label><input type="email" id="clientEmail" placeholder="client@email.com"></div></div>
                <div class="form-group"><label>Adresse</label><textarea id="clientAddress" placeholder="Adresse complète..."></textarea></div>
                <div class="form-group"><label>Préférences</label><input type="text" id="clientPreferences" placeholder="Plats préférés, allergies..."></div>
            </div>
            <div class="modal-footer"><button class="btn btn-secondary" onclick="closeModal('newClientModal')">Annuler</button><button class="btn btn-primary" onclick="createClient()">Enregistrer</button></div>
        </div>
    </div>

    <div class="modal-overlay" id="newEmployeeModal">
        <div class="modal">
            <div class="modal-header"><h3>Nouvel Employé</h3><button class="modal-close" onclick="closeModal('newEmployeeModal')"><i class="fas fa-times"></i></button></div>
            <div class="modal-body">
                <div class="form-row"><div class="form-group"><label>Nom</label><input type="text" id="empName" placeholder="Nom"></div><div class="form-group"><label>Prénom</label><input type="text" id="empFirstName" placeholder="Prénom"></div></div>
                <div class="form-row"><div class="form-group"><label>Rôle</label><select id="empRole"><option value="serveur">Serveur</option><option value="cuisinier">Cuisinier</option><option value="livreur">Livreur</option><option value="manager">Manager</option></select></div><div class="form-group"><label>Salaire brut mensuel</label><input type="number" id="empSalary" placeholder="2500"></div></div>
                <div class="form-row"><div class="form-group"><label>Date d'entrée</label><input type="date" id="empStartDate"></div><div class="form-group"><label>Type de contrat</label><select id="empContract"><option value="cdi">CDI</option><option value="cdd">CDD</option><option value="stage">Stage</option></select></div></div>
            </div>
            <div class="modal-footer"><button class="btn btn-secondary" onclick="closeModal('newEmployeeModal')">Annuler</button><button class="btn btn-primary" onclick="createEmployee()">Enregistrer</button></div>
        </div>
    </div>

    <div class="modal-overlay" id="newExpenseModal">
        <div class="modal">
            <div class="modal-header"><h3>Nouvelle Dépense</h3><button class="modal-close" onclick="closeModal('newExpenseModal')"><i class="fas fa-times"></i></button></div>
            <div class="modal-body">
                <div class="form-row"><div class="form-group"><label>Description</label><input type="text" id="expenseDesc" placeholder="Ex: Fournitures de cuisine"></div><div class="form-group"><label>Montant (€)</label><input type="number" id="expenseAmount" placeholder="0.00"></div></div>
                <div class="form-row"><div class="form-group"><label>Catégorie</label><select id="expenseCategory"><option value