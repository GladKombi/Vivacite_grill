<?php

/**
 * ============================================
 * ANALYTICS & REPORTING - VIVACITÉ GRILL
 * ============================================
 * Accessible par : Admin, Manager, PDG
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

initAdminPage(['admin', 'manager', 'pdg']);

$currentUser = getCurrentUser();

// ============================================
// API ENDPOINT
// ============================================
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    header('Content-Type: application/json');
    session_write_close();

    $action = $_POST['action'] ?? $_GET['action'] ?? '';

    try {
        require_once __DIR__ . '/../models/select/select-analytics.php';

        switch ($action) {
            case 'getDashboard':
                echo json_encode(getDashboardStats());
                break;
            case 'getCAChart':
                echo json_encode(getCAParJour($_POST['period'] ?? 'week'));
                break;
            case 'getTopVentes':
                echo json_encode(getTopVentes(10, $_POST['period'] ?? 'month'));
                break;
            case 'getVentesByCategorie':
                echo json_encode(getVentesByCategorie());
                break;
            case 'getCommandesByHeure':
                echo json_encode(getCommandesByHeure());
                break;
            case 'getCommandesByType':
                echo json_encode(getCommandesByType());
                break;
            case 'getTopClients':
                echo json_encode(getTopClients(10));
                break;
            case 'getEvolutionMensuelle':
                echo json_encode(getEvolutionMensuelle());
                break;
            default:
                throw new Exception('Action non reconnue');
        }
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

require_once __DIR__ . '/../models/select/select-analytics.php';
$dashboard = getDashboardStats();
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vivacité Grill - Analytics</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --sidebar-bg: #0a0a0a;
            --sidebar-hover: #1a1a1a;
            --gold: #d4af37;
            --gold-light: #e5c158;
            --main-bg: #f5f5f5;
            --card-bg: #ffffff;
            --text: #111;
            --text-secondary: #666;
            --text-muted: #999;
            --border: #e5e5e5;
            --success: #22c55e;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        body.dark {
            --sidebar-bg: #1a1a1a;
            --sidebar-hover: #2a2a2a;
            --main-bg: #121212;
            --card-bg: #1e1e1e;
            --text: #ffffff;
            --text-secondary: #cccccc;
            --text-muted: #888888;
            --border: #333333;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--main-bg);
            color: var(--text);
            height: 100vh;
            overflow: hidden;
            display: flex;
        }

        /* SIDEBAR */
        .sidebar {
            width: 260px;
            background: var(--sidebar-bg);
            height: 100vh;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            border-right: 1px solid rgba(212, 175, 55, 0.1);
            position: fixed;
            left: 0;
            top: 0;
            z-index: 1000;
            transition: transform 0.3s;
        }

        .sidebar.open {
            transform: translateX(0);
        }

        .sidebar-close {
            display: none;
            position: absolute;
            top: 18px;
            right: 18px;
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.08);
            color: #fff;
            cursor: pointer;
            align-items: center;
            justify-content: center;
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo img {
            width: 40px;
            height: 40px;
            border-radius: 8px;
        }

        .logo-text {
            color: var(--gold);
            font-size: 1.1rem;
            font-weight: 600;
        }

        .sidebar-nav {
            flex: 1;
            overflow-y: auto;
            padding: 8px 12px;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 16px;
            margin: 2px 8px;
            border-radius: 6px;
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
        }

        .nav-item:hover {
            background: var(--sidebar-hover);
            color: white;
        }

        .nav-item.active {
            background: rgba(212, 175, 55, 0.15);
            color: var(--gold);
        }

        .nav-item i {
            width: 18px;
            text-align: center;
        }

        .sidebar-footer {
            padding: 16px;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
        }

        .user-card {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px;
            border-radius: 8px;
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--gold);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--sidebar-bg);
            font-weight: 700;
        }

        .user-name {
            color: white;
            font-size: 0.9rem;
        }

        .user-role {
            color: rgba(255, 255, 255, 0.5);
            font-size: 0.75rem;
        }

        /* MAIN */
        .main {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            margin-left: 260px;
        }

        .main-header {
            height: 60px;
            background: var(--card-bg);
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 24px;
            flex-shrink: 0;
        }

        .header-title {
            font-size: 1.1rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .header-actions {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .menu-toggle {
            display: none;
            width: 36px;
            height: 36px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--card-bg);
            color: var(--text-secondary);
            cursor: pointer;
        }

        .theme-toggle {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--card-bg);
            color: var(--text-secondary);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .logout-btn {
            padding: 8px 14px;
            border-radius: 8px;
            border: 1px solid var(--danger);
            background: transparent;
            color: var(--danger);
            font-size: 0.85rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
        }

        .logout-btn:hover {
            background: var(--danger);
            color: white;
        }

        .main-body {
            flex: 1;
            overflow-y: auto;
            padding: 24px;
        }

        /* STATS */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
            margin-bottom: 24px;
        }

        .kpi-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 18px;
        }

        .kpi-card .kpi-icon {
            font-size: 1.5rem;
            margin-bottom: 8px;
        }

        .kpi-card .kpi-value {
            font-size: 1.8rem;
            font-weight: 700;
        }

        .kpi-card .kpi-label {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-top: 4px;
        }

        .kpi-card .kpi-trend {
            font-size: 0.75rem;
            margin-top: 6px;
        }

        .trend-up {
            color: var(--success);
        }

        .trend-down {
            color: var(--danger);
        }

        /* CHARTS */
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }

        .chart-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 12px;
            overflow: hidden;
        }

        .chart-header {
            padding: 16px 20px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }

        .chart-title {
            font-size: 0.95rem;
            font-weight: 600;
        }

        .chart-period {
            display: flex;
            gap: 4px;
        }

        .period-btn {
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 0.75rem;
            cursor: pointer;
            border: 1px solid var(--border);
            background: var(--card-bg);
            color: var(--text-secondary);
            font-family: inherit;
        }

        .period-btn.active {
            background: var(--gold);
            color: #000;
            border-color: var(--gold);
        }

        .chart-body {
            padding: 20px;
            position: relative;
            height: 300px;
        }

        .chart-body canvas {
            width: 100% !important;
            height: 100% !important;
        }

        /* TABLEAUX */
        .table-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 12px;
            overflow: hidden;
            margin-bottom: 24px;
        }

        .table-header {
            padding: 16px 20px;
            border-bottom: 1px solid var(--border);
        }

        .table-title {
            font-size: 0.95rem;
            font-weight: 600;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }

        .data-table thead th {
            padding: 10px 14px;
            text-align: left;
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            border-bottom: 1px solid var(--border);
            background: var(--main-bg);
        }

        .data-table tbody td {
            padding: 10px 14px;
            font-size: 0.85rem;
            border-bottom: 1px solid var(--border);
        }

        .data-table tbody tr:hover {
            background: rgba(212, 175, 55, 0.02);
        }

        .progress-bar {
            height: 8px;
            background: var(--border);
            border-radius: 4px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            border-radius: 4px;
            background: var(--gold);
        }

        @media (max-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .main {
                margin-left: 0;
            }

            .menu-toggle {
                display: flex;
            }

            .sidebar-close {
                display: flex;
            }

            .main-body {
                padding: 16px;
            }

            .charts-grid {
                grid-template-columns: 1fr;
            }

            .chart-body {
                height: 250px;
            }
        }
    </style>
</head>

<body>
    <!-- SIDEBAR -->
    <?php include __DIR__ . '/aside.php'; ?>

    <main class="main">
        <header class="main-header">
            <div class="header-title">
                <i class="fas fa-chart-pie" style="color: var(--gold);"></i> Analytics & Reporting
            </div>
            <div class="header-actions">
                <button class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></button>
                <button class="theme-toggle" id="themeToggle"><i class="fas fa-moon"></i></button>
                <a href="../models/logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </header>

        <div class="main-body">
            <!-- KPI -->
            <div class="kpi-grid" id="kpiGrid">
                <div class="kpi-card">
                    <div class="kpi-icon" style="color:var(--gold);"><i class="fas fa-money-bill-wave"></i></div>
                    <div class="kpi-value" id="kpiCA">0</div>
                    <div class="kpi-label">CA du jour</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon" style="color:var(--success);"><i class="fas fa-calendar-check"></i></div>
                    <div class="kpi-value" id="kpiCAMois">0</div>
                    <div class="kpi-label">CA du mois</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon" style="color:var(--info);"><i class="fas fa-receipt"></i></div>
                    <div class="kpi-value" id="kpiCmdJour">0</div>
                    <div class="kpi-label">Commandes aujourd'hui</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon" style="color:var(--warning);"><i class="fas fa-shopping-cart"></i></div>
                    <div class="kpi-value" id="kpiPanier">0</div>
                    <div class="kpi-label">Panier moyen</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon" style="color:var(--danger);"><i class="fas fa-ban"></i></div>
                    <div class="kpi-value" id="kpiAnnulation">0%</div>
                    <div class="kpi-label">Taux d'annulation</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon" style="color:#8b5cf6;"><i class="fas fa-star"></i></div>
                    <div class="kpi-value" id="kpiNote">0</div>
                    <div class="kpi-label">Note moyenne</div>
                </div>
            </div>

            <!-- GRAPHIQUE CA -->
            <div class="charts-grid">
                <div class="chart-card" style="grid-column: 1 / -1;">
                    <div class="chart-header">
                        <span class="chart-title"><i class="fas fa-chart-line" style="color:var(--gold);"></i> Chiffre d'Affaires</span>
                        <div class="chart-period" id="caPeriodBtns">
                            <button class="period-btn active" data-period="week" onclick="loadCAChart('week', this)">7 jours</button>
                            <button class="period-btn" data-period="month" onclick="loadCAChart('month', this)">30 jours</button>
                            <button class="period-btn" data-period="year" onclick="loadCAChart('year', this)">12 mois</button>
                        </div>
                    </div>
                    <div class="chart-body"><canvas id="caChart"></canvas></div>
                </div>
            </div>

            <!-- TOP VENTES + CATÉGORIES -->
            <div class="charts-grid">
                <div class="chart-card">
                    <div class="chart-header"><span class="chart-title">🏆 Top 10 des ventes</span></div>
                    <div class="table-wrapper" id="topVentesTable" style="max-height:350px;overflow-y:auto;"></div>
                </div>
                <div class="chart-card">
                    <div class="chart-header"><span class="chart-title">📊 Ventes par catégorie</span></div>
                    <div class="chart-body" style="height:350px;"><canvas id="catChart"></canvas></div>
                </div>
            </div>

            <!-- COMMANDES PAR HEURE + TYPE -->
            <div class="charts-grid">
                <div class="chart-card">
                    <div class="chart-header"><span class="chart-title">⏰ Commandes par heure</span></div>
                    <div class="chart-body"><canvas id="heureChart"></canvas></div>
                </div>
                <div class="chart-card">
                    <div class="chart-header"><span class="chart-title">📦 Répartition par type</span></div>
                    <div class="chart-body"><canvas id="typeChart"></canvas></div>
                </div>
            </div>

            <!-- TOP CLIENTS -->
            <div class="table-card">
                <div class="table-header"><span class="table-title">👥 Top Clients</span></div>
                <div class="table-wrapper" id="topClientsTable"></div>
            </div>
        </div>
    </main>

    <script>
        function escapeHtml(t) {
            if (!t) return '';
            const d = document.createElement('div');
            d.textContent = t;
            return d.innerHTML;
        }

        function formatMoney(a) {
            return new Intl.NumberFormat('fr-FR', {
                minimumFractionDigits: 0
            }).format(a || 0) + ' Fc';
        }

        function formatDate(d) {
            if (!d) return '';
            return new Date(d).toLocaleDateString('fr-FR', {
                month: 'short',
                day: 'numeric'
            });
        }

        let caChartInstance, catChartInstance, heureChartInstance, typeChartInstance;

        async function apiCall(p) {
            try {
                const fd = new URLSearchParams();
                Object.entries(p).forEach(([k, v]) => fd.append(k, v));
                const r = await fetch('analytics.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: fd
                });
                return await r.json();
            } catch (e) {
                console.error(e);
                return {
                    success: false
                };
            }
        }

        async function loadDashboard() {
            const r = await apiCall({
                action: 'getDashboard'
            });
            if (r.success) {
                document.getElementById('kpiCA').textContent = formatMoney(r.stats.ca_jour);
                document.getElementById('kpiCAMois').textContent = formatMoney(r.stats.ca_mois);
                document.getElementById('kpiCmdJour').textContent = r.stats.nb_commandes_jour;
                document.getElementById('kpiPanier').textContent = formatMoney(r.stats.panier_moyen);
                document.getElementById('kpiAnnulation').textContent = r.stats.taux_annulation + '%';
                document.getElementById('kpiNote').textContent = r.stats.note_moyenne + '/5';
            }
        }

        async function loadCAChart(period, btn) {
            if (btn) {
                document.querySelectorAll('#caPeriodBtns .period-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
            }
            const r = await apiCall({
                action: 'getCAChart',
                period
            });
            if (!r.success) return;

            const labels = r.data.map(d => period === 'year' ? 'Mois ' + d.mois : formatDate(d.jour));
            const caData = r.data.map(d => parseFloat(d.ca));
            const nbData = r.data.map(d => parseInt(d.nb));

            if (caChartInstance) caChartInstance.destroy();
            const ctx = document.getElementById('caChart').getContext('2d');
            caChartInstance = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                            label: 'CA (Fc)',
                            data: caData,
                            backgroundColor: 'rgba(212,175,55,0.6)',
                            borderColor: '#d4af37',
                            borderWidth: 1,
                            yAxisID: 'y'
                        },
                        {
                            label: 'Nb commandes',
                            data: nbData,
                            type: 'line',
                            borderColor: '#22c55e',
                            backgroundColor: 'transparent',
                            tension: 0.3,
                            yAxisID: 'y1'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            type: 'linear',
                            position: 'left',
                            title: {
                                display: true,
                                text: 'CA (Fc)'
                            }
                        },
                        y1: {
                            type: 'linear',
                            position: 'right',
                            title: {
                                display: true,
                                text: 'Nb commandes'
                            },
                            grid: {
                                drawOnChartArea: false
                            }
                        }
                    }
                }
            });
        }

        async function loadTopVentes() {
            const r = await apiCall({
                action: 'getTopVentes',
                period: 'month'
            });
            if (!r.success) return;
            const max = Math.max(...r.data.map(d => parseInt(d.qte_vendue)), 1);
            document.getElementById('topVentesTable').innerHTML = `<table class="data-table"><thead><tr><th>#</th><th>Plat</th><th>Catégorie</th><th>Ventes</th><th>CA</th><th>%</th></tr></thead><tbody>
                ${r.data.map((d,i)=>`<tr>
                    <td>${i+1}</td><td><strong>${escapeHtml(d.nom)}</strong></td><td>${escapeHtml(d.categorie||'—')}</td>
                    <td>${d.qte_vendue}</td><td>${formatMoney(d.ca_genere)}</td>
                    <td><div class="progress-bar"><div class="progress-fill" style="width:${(d.qte_vendue/max)*100}%"></div></div></td>
                </tr>`).join('')}
            </tbody></table>`;
        }

        async function loadVentesByCategorie() {
            const r = await apiCall({
                action: 'getVentesByCategorie'
            });
            if (!r.success) return;
            if (catChartInstance) catChartInstance.destroy();
            const ctx = document.getElementById('catChart').getContext('2d');
            catChartInstance = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: r.data.map(d => d.nom),
                    datasets: [{
                        data: r.data.map(d => parseFloat(d.ca_genere)),
                        backgroundColor: ['#d4af37', '#22c55e', '#3b82f6', '#ef4444', '#f59e0b', '#8b5cf6', '#ec4899', '#14b8a6']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false
                }
            });
        }

        async function loadCommandesByHeure() {
            const r = await apiCall({
                action: 'getCommandesByHeure'
            });
            if (!r.success) return;
            const labels = Array.from({
                length: 24
            }, (_, i) => i + 'h');
            const data = labels.map(h => {
                const found = r.data.find(d => d.heure == parseInt(h));
                return found ? parseInt(found.nb_commandes) : 0;
            });
            if (heureChartInstance) heureChartInstance.destroy();
            const ctx = document.getElementById('heureChart').getContext('2d');
            heureChartInstance = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                        label: 'Commandes',
                        data,
                        backgroundColor: 'rgba(212,175,55,0.6)',
                        borderColor: '#d4af37'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false
                }
            });
        }

        async function loadCommandesByType() {
            const r = await apiCall({
                action: 'getCommandesByType'
            });
            if (!r.success) return;
            if (typeChartInstance) typeChartInstance.destroy();
            const ctx = document.getElementById('typeChart').getContext('2d');
            typeChartInstance = new Chart(ctx, {
                type: 'pie',
                data: {
                    labels: ['Sur place', 'À emporter', 'Livraison'],
                    datasets: [{
                        data: [parseInt(r.data.sur_place) || 0, parseInt(r.data.a_emporter) || 0, parseInt(r.data.livraison) || 0],
                        backgroundColor: ['#d4af37', '#3b82f6', '#22c55e']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false
                }
            });
        }

        async function loadTopClients() {
            const r = await apiCall({
                action: 'getTopClients'
            });
            if (!r.success) return;
            document.getElementById('topClientsTable').innerHTML = `<table class="data-table"><thead><tr><th>Client</th><th>Tél</th><th>Statut</th><th>Commandes</th><th>Total dépensé</th><th>Dernière</th></tr></thead><tbody>
                ${r.data.filter(d=>d.nb_commandes>0).map(d=>`<tr>
                    <td><strong>${escapeHtml(d.nom_complet)}</strong></td><td>${escapeHtml(d.telephone)}</td>
                    <td>${d.statut==='vip'?'👑 VIP':d.statut}</td><td>${d.nb_commandes}</td>
                    <td>${formatMoney(d.total_depense)}</td><td>${formatDate(d.derniere_commande)}</td>
                </tr>`).join('')}
            </tbody></table>`;
        }

        function initTheme() {
            const btn = document.getElementById('themeToggle');
            const saved = localStorage.getItem('vivaciteTheme');

            function apply(t) {
                document.body.classList.toggle('dark', t === 'dark');
                btn.querySelector('i').className = t === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
                localStorage.setItem('vivaciteTheme', t);
            }
            apply(saved === 'dark' ? 'dark' : 'light');
            btn.addEventListener('click', () => apply(document.body.classList.contains('dark') ? 'light' : 'dark'));
        }

        document.addEventListener('DOMContentLoaded', async () => {
            initTheme();
            document.getElementById('menuToggle')?.addEventListener('click', () => document.querySelector('.sidebar').classList.toggle('open'));

            await loadDashboard();
            await loadCAChart('week');
            await loadTopVentes();
            await loadVentesByCategorie();
            await loadCommandesByHeure();
            await loadCommandesByType();
            await loadTopClients();
        });
    </script>
</body>

</html>
