<?php

/**
 * ============================================
 * PAGE DE CONFIRMATION CLIENT - VIVACITÉ GRILL
 * ============================================
 * Page accessible via lien WhatsApp/SMS
 * Permet au client de confirmer ou annuler sa commande
 * Met à jour les statuts commande ET livraison
 * 
 * Statuts : en_attente, confirmee, assignee, livree, annulee
 */

require_once __DIR__ . '/config/database.php';

// Activer les logs pour déboguer
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

$jeton = $_GET['jeton'] ?? null;
$commande = null;
$articles = [];
$message = '';
$type_message = '';
$action_result = null;

// ============================================
// TRAITEMENT DES ACTIONS POST
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jeton_post = $_POST['jeton'] ?? $_GET['jeton'] ?? $jeton;
    $action = $_POST['action'] ?? '';
    $is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';

    error_log("=== CONFIRMATION POST ===");
    error_log("Jeton: " . ($jeton_post ? substr($jeton_post, 0, 20) . '...' : 'VIDE'));
    error_log("Action: " . $action);

    if (!empty($jeton_post) && in_array($action, ['confirmer', 'annuler'])) {
        try {
            $pdo->beginTransaction();

            // Vérifier la commande avec verrouillage
            $stmt = $pdo->prepare("SELECT id, statut, numero_commande, montant_total FROM commandes WHERE jeton_confirmation = :jeton AND `delete` = 0 FOR UPDATE");
            $stmt->execute([':jeton' => $jeton_post]);
            $cmd = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$cmd) {
                $pdo->rollBack();
                throw new Exception('Commande introuvable. Le lien est peut-être expiré.');
            }

            error_log("Commande trouvée: ID={$cmd['id']}, Statut='{$cmd['statut']}', N°={$cmd['numero_commande']}");

            if ($action === 'confirmer') {
                if ($cmd['statut'] !== 'en_attente') {
                    $pdo->rollBack();
                    throw new Exception('Cette commande est déjà « ' . $cmd['statut'] . ' ». Elle ne peut plus être confirmée.');
                }

                // ✅ Mise à jour DIRECTE de la commande
                $updateSql = "UPDATE commandes SET statut = 'confirmee', date_modification = NOW() WHERE id = " . (int)$cmd['id'];
                $rowsAffected = $pdo->exec($updateSql);
                error_log("UPDATE commande: {$updateSql} - Lignes affectées: {$rowsAffected}");

                // Vérifier que la mise à jour a fonctionné
                $stmt = $pdo->prepare("SELECT statut FROM commandes WHERE id = :id");
                $stmt->execute([':id' => $cmd['id']]);
                $nouveauStatut = $stmt->fetchColumn();
                error_log("Vérification statut après UPDATE: {$nouveauStatut}");

                if ($nouveauStatut !== 'confirmee') {
                    $pdo->rollBack();
                    throw new Exception('Échec de la mise à jour. Statut actuel: ' . $nouveauStatut);
                }

                // ✅ Mise à jour de la livraison
                $stmt = $pdo->prepare("UPDATE livraisons SET statut = 'confirmee', updated_at = NOW() WHERE commande_id = :cid AND statut = 'en_attente'");
                $stmt->execute([':cid' => $cmd['id']]);
                error_log("Livraison mise à jour, rows: " . $stmt->rowCount());

                $action_result = 'confirmee';
                $message = '✅ Votre commande <strong>' . htmlspecialchars($cmd['numero_commande']) . '</strong> a été confirmée avec succès ! Elle est en cours de préparation.';
                $type_message = 'success';
                $pdo->commit();
                error_log("✅ COMMIT - Confirmation réussie pour commande {$cmd['id']}");
            } elseif ($action === 'annuler') {
                if (!in_array($cmd['statut'], ['en_attente', 'confirmee', 'assignee'])) {
                    $pdo->rollBack();
                    throw new Exception('Cette commande est déjà « ' . $cmd['statut'] . ' ». Elle ne peut plus être annulée.');
                }

                // ✅ Mise à jour DIRECTE de la commande
                $updateSql = "UPDATE commandes SET statut = 'annulee', date_modification = NOW() WHERE id = " . (int)$cmd['id'];
                $pdo->exec($updateSql);
                error_log("UPDATE commande annulation: {$updateSql}");

                // ✅ Mise à jour de la livraison
                $stmt = $pdo->prepare("UPDATE livraisons SET statut = 'annulee', updated_at = NOW() WHERE commande_id = :cid AND statut NOT IN ('livree', 'annulee')");
                $stmt->execute([':cid' => $cmd['id']]);
                error_log("Livraison annulée, rows: " . $stmt->rowCount());

                $action_result = 'annulee';
                $message = '❌ Votre commande <strong>' . htmlspecialchars($cmd['numero_commande']) . '</strong> a été annulée. Nous espérons vous revoir bientôt !';
                $type_message = 'info';
                $pdo->commit();
                error_log("✅ COMMIT - Annulation réussie pour commande {$cmd['id']}");
            }

            // Réponse AJAX
            if ($is_ajax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => true,
                    'action' => $action_result,
                    'message' => strip_tags($message),
                    'commande' => $cmd['numero_commande']
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = '⚠️ ' . $e->getMessage();
            $type_message = 'error';
            error_log("❌ ERREUR confirmation: " . $e->getMessage());

            if ($is_ajax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
    }
}

// ============================================
// CHARGEMENT DES INFORMATIONS DE LA COMMANDE
// ============================================
if (!empty($jeton)) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                c.id as commande_id,
                c.numero_commande,
                c.statut,
                c.montant_total,
                c.date_commande,
                cl.nom_complet,
                cl.telephone,
                l.id as livraison_id,
                COALESCE(l.frais_livraison, 0) as frais_livraison,
                l.adresse_livraison,
                l.statut as statut_livraison,
                l.distance_estimee,
                l.temps_estime
            FROM commandes c
            JOIN clients cl ON c.client_id = cl.id
            LEFT JOIN livraisons l ON c.id = l.commande_id
            WHERE c.jeton_confirmation = :jeton AND c.`delete` = 0
        ");
        $stmt->execute([':jeton' => $jeton]);
        $commande = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($commande) {
            $stmt = $pdo->prepare("
                SELECT dc.quantite, dc.prix_unitaire, p.nom as plat_nom
                FROM details_commandes dc
                JOIN plats p ON dc.plat_id = p.id
                WHERE dc.commande_id = :cid AND dc.`delete` = 0
                ORDER BY p.nom
            ");
            $stmt->execute([':cid' => $commande['commande_id']]);
            $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $commande['montant_total'] = (float)$commande['montant_total'];
            $commande['frais_livraison'] = (float)$commande['frais_livraison'];
        }
    } catch (PDOException $e) {
        if (empty($message)) {
            $message = "Erreur lors du chargement de la commande.";
            $type_message = 'error';
        }
        error_log("Erreur chargement commande: " . $e->getMessage());
    }
}

// Calculs pour l'affichage
$total_avec_frais = $commande ? $commande['montant_total'] + $commande['frais_livraison'] : 0;
$statut = $commande['statut'] ?? 'en_attente';
$isPending = ($statut === 'en_attente' && !$action_result);
$isConfirmed = ($statut === 'confirmee' || $action_result === 'confirmee');
$isCancelled = ($statut === 'annulee' || $action_result === 'annulee');
$isAssigned = ($statut === 'assignee');
$isDelivered = ($statut === 'livree');
$hasLivraison = !empty($commande['adresse_livraison']);

// Date estimée de livraison
$date_livraison_estimee = '';
if ($commande && $commande['temps_estime']) {
    $date_liv = new DateTime();
    $date_liv->add(new DateInterval('PT' . (int)$commande['temps_estime'] . 'M'));
    $date_livraison_estimee = $date_liv->format('d/m/Y à H:i');
}

// Labels des statuts
$labels_statuts = [
    'en_attente' => '⏳ En attente de confirmation',
    'confirmee' => '✅ Confirmée - En préparation',
    'assignee' => '👤 Livreur assigné',
    'livree' => '📦 Livrée',
    'annulee' => '❌ Annulée'
];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmation de commande - Vivacité Grill</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Cormorant+Garamond:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --gold: #d4af37;
            --gold-light: #e5c158;
            --gold-dark: #b8941f;
            --bg: #f8f7f4;
            --white: #ffffff;
            --text: #111111;
            --text-secondary: #666666;
            --text-muted: #999999;
            --success: #22c55e;
            --danger: #ef4444;
            --warning: #f59e0b;
            --info: #3b82f6;
            --border: #e5e5e5;
            --shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            --shadow-lg: 0 20px 60px rgba(0, 0, 0, 0.15);
            --radius: 12px;
            --radius-lg: 20px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f8f7f4 0%, #f0efe9 100%);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            line-height: 1.6;
        }

        .container {
            width: 100%;
            max-width: 600px;
        }

        .logo-section {
            text-align: center;
            margin-bottom: 24px;
        }

        .logo-section h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2rem;
            color: var(--gold-dark);
            font-weight: 700;
        }

        .logo-section p {
            color: var(--text-muted);
            font-size: 0.9rem;
            margin-top: 4px;
        }

        .card {
            background: var(--white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
            border: 1px solid var(--border);
        }

        .card-header {
            background: linear-gradient(135deg, #0a0a0a 0%, #1a1a1a 100%);
            padding: 28px 24px;
            text-align: center;
            color: white;
        }

        .card-header .icon-circle {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: rgba(212, 175, 55, 0.15);
            border: 2px solid var(--gold);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 14px;
            font-size: 1.8rem;
            color: var(--gold);
        }

        .card-header h2 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .card-header p {
            font-size: 0.85rem;
            opacity: 0.8;
        }

        .card-body {
            padding: 24px;
        }

        .alert {
            padding: 14px 18px;
            border-radius: var(--radius);
            margin-bottom: 20px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-weight: 500;
            font-size: 0.9rem;
            line-height: 1.5;
        }

        .alert i {
            font-size: 1.2rem;
            margin-top: 2px;
            flex-shrink: 0;
        }

        .alert-success {
            background: #f0fdf4;
            color: #15803d;
            border: 1px solid #bbf7d0;
        }

        .alert-error {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }

        .alert-info {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .status-en_attente {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
            border: 1px solid rgba(245, 158, 11, 0.3);
        }

        .status-confirmee {
            background: rgba(34, 197, 94, 0.1);
            color: #15803d;
            border: 1px solid rgba(34, 197, 94, 0.3);
        }

        .status-assignee {
            background: rgba(59, 130, 246, 0.1);
            color: var(--info);
            border: 1px solid rgba(59, 130, 246, 0.3);
        }

        .status-livree {
            background: rgba(34, 197, 94, 0.15);
            color: #15803d;
            border: 1px solid rgba(34, 197, 94, 0.3);
        }

        .status-annulee {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .section {
            margin-bottom: 20px;
        }

        .section-title {
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--text);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .section-title i {
            color: var(--gold);
        }

        .info-tags {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .info-tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--bg);
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid var(--border);
            font-size: 0.85rem;
        }

        .info-tag i {
            color: var(--gold);
        }

        .articles-list {
            background: var(--bg);
            border-radius: var(--radius);
            border: 1px solid var(--border);
            overflow: hidden;
        }

        .article-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 16px;
            border-bottom: 1px solid var(--border);
        }

        .article-item:last-child {
            border-bottom: none;
        }

        .article-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .article-qty {
            background: var(--gold);
            color: #000;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.8rem;
            flex-shrink: 0;
        }

        .article-name {
            font-weight: 500;
            font-size: 0.9rem;
        }

        .article-price {
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 0.85rem;
        }

        .total-section {
            background: linear-gradient(135deg, #0a0a0a 0%, #1a1a1a 100%);
            padding: 20px;
            border-radius: var(--radius);
            color: white;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            font-size: 0.9rem;
        }

        .total-row.sub {
            opacity: 0.7;
        }

        .total-row.grand {
            border-top: 2px solid rgba(255, 255, 255, 0.3);
            margin-top: 8px;
            padding-top: 12px;
            font-size: 1.15rem;
            font-weight: 700;
        }

        .total-row.grand .amount {
            color: var(--gold);
            font-size: 1.5rem;
        }

        .delivery-info {
            background: var(--bg);
            padding: 14px;
            border-radius: var(--radius);
            border: 1px solid var(--border);
            text-align: center;
            font-size: 0.9rem;
            color: var(--text-secondary);
        }

        .delivery-info i {
            color: var(--gold);
            margin-right: 4px;
        }

        .actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            flex: 1;
            min-width: 130px;
            padding: 13px 18px;
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            border: 2px solid transparent;
            font-family: 'Inter', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
            text-align: center;
        }

        .btn-confirm {
            background: var(--gold);
            color: #000;
            border-color: var(--gold);
        }

        .btn-confirm:hover {
            background: var(--gold-light);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(212, 175, 55, 0.3);
        }

        .btn-cancel {
            background: transparent;
            color: var(--danger);
            border-color: var(--danger);
        }

        .btn-cancel:hover {
            background: var(--danger);
            color: white;
        }

        .btn-outline {
            background: transparent;
            color: var(--text-secondary);
            border-color: var(--border);
        }

        .btn-outline:hover {
            border-color: var(--gold);
            color: var(--gold);
        }

        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none !important;
        }

        .card-footer {
            padding: 14px 24px;
            border-top: 1px solid var(--border);
            text-align: center;
            font-size: 0.82rem;
            color: var(--text-muted);
            background: var(--bg);
        }

        .card-footer a {
            color: var(--gold-dark);
            text-decoration: none;
            font-weight: 500;
        }

        .loader {
            display: inline-block;
            width: 18px;
            height: 18px;
            border: 2px solid rgba(0, 0, 0, 0.2);
            border-radius: 50%;
            border-top-color: #000;
            animation: spin 0.7s linear infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        @media (max-width: 480px) {
            .actions {
                flex-direction: column;
            }

            .btn {
                min-width: 100%;
            }

            .card-body {
                padding: 16px;
            }

            .card-header {
                padding: 22px 16px;
            }

            .total-row.grand .amount {
                font-size: 1.3rem;
            }

            .info-tags {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="logo-section">
            <h1>🍔 VIVACITÉ GRILL</h1>
            <p>Fast Food Premium - Butembo</p>
        </div>

        <div class="card">
            <?php if (!$commande && empty($message)): ?>
                <div class="card-header">
                    <div class="icon-circle"><i class="fas fa-search"></i></div>
                    <h2>Commande introuvable</h2>
                    <p>Le lien est invalide ou a expiré</p>
                </div>
                <div class="card-body">
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <span>Cette commande n'existe pas ou le lien n'est plus valide.</span>
                    </div>
                    <div class="actions">
                        <a href="index.php" class="btn btn-outline"><i class="fas fa-home"></i> Retour à l'accueil</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="card-header">
                    <div class="icon-circle" id="headerIcon">
                        <?php if ($isPending): ?><i class="fas fa-clock"></i>
                        <?php elseif ($isConfirmed): ?><i class="fas fa-check-circle"></i>
                        <?php elseif ($isAssigned): ?><i class="fas fa-user-check"></i>
                        <?php elseif ($isDelivered): ?><i class="fas fa-box-check"></i>
                        <?php elseif ($isCancelled): ?><i class="fas fa-times-circle"></i>
                        <?php else: ?><i class="fas fa-shopping-bag"></i><?php endif; ?>
                    </div>
                    <h2 id="headerTitle">
                        <?php if ($isPending): ?>Confirmation requise
                        <?php elseif ($isConfirmed): ?>✅ Commande confirmée !
                        <?php elseif ($isAssigned): ?>👤 Livreur assigné
                        <?php elseif ($isDelivered): ?>📦 Commande livrée
                        <?php elseif ($isCancelled): ?>❌ Commande annulée
                        <?php else: ?>Statut : <?php echo htmlspecialchars($statut); ?><?php endif; ?>
                    </h2>
                    <p>N° <?php echo htmlspecialchars($commande['numero_commande'] ?? ''); ?></p>
                </div>

                <div class="card-body">
                    <?php if (!empty($message)): ?>
                        <div class="alert alert-<?php echo $type_message; ?>" id="resultMessage">
                            <i class="fas fa-<?php echo $type_message === 'success' ? 'check-circle' : ($type_message === 'error' ? 'exclamation-circle' : 'info-circle'); ?>"></i>
                            <span><?php echo $message; ?></span>
                        </div>
                    <?php endif; ?>

                    <div class="section">
                        <span class="status-badge status-<?php echo $statut; ?>" id="statusBadge">
                            <?php echo $labels_statuts[$statut] ?? $statut; ?>
                        </span>
                    </div>

                    <div class="section">
                        <div class="section-title"><i class="fas fa-user"></i> Vos informations</div>
                        <div class="info-tags">
                            <span class="info-tag"><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($commande['nom_complet']); ?></span>
                            <span class="info-tag"><i class="fas fa-phone"></i> <?php echo htmlspecialchars($commande['telephone']); ?></span>
                        </div>
                    </div>

                    <?php if ($hasLivraison): ?>
                        <div class="section">
                            <div class="section-title"><i class="fas fa-map-marker-alt"></i> Livraison</div>
                            <div class="info-tags">
                                <span class="info-tag" style="flex:1;"><i class="fas fa-location-dot"></i> <?php echo htmlspecialchars($commande['adresse_livraison']); ?></span>
                            </div>
                            <?php if ($commande['distance_estimee'] || $commande['temps_estime']): ?>
                                <div class="info-tags" style="margin-top:8px;">
                                    <?php if ($commande['distance_estimee']): ?><span class="info-tag"><i class="fas fa-road"></i> <?php echo htmlspecialchars($commande['distance_estimee']); ?> km</span><?php endif; ?>
                                    <?php if ($commande['temps_estime']): ?><span class="info-tag"><i class="fas fa-clock"></i> <?php echo (int)$commande['temps_estime']; ?> min</span><?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($date_livraison_estimee): ?>
                                <div class="delivery-info" style="margin-top:8px;"><i class="fas fa-calendar-check"></i> Livraison estimée : <strong><?php echo $date_livraison_estimee; ?></strong></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($articles)): ?>
                        <div class="section">
                            <div class="section-title"><i class="fas fa-utensils"></i> Votre commande (<?php echo count($articles); ?> article(s))</div>
                            <div class="articles-list">
                                <?php foreach ($articles as $a): ?>
                                    <div class="article-item">
                                        <div class="article-info">
                                            <span class="article-qty"><?php echo (int)$a['quantite']; ?>x</span>
                                            <span class="article-name"><?php echo htmlspecialchars($a['plat_nom']); ?></span>
                                        </div>
                                        <span class="article-price"><?php echo number_format((float)$a['prix_unitaire'] * (int)$a['quantite'], 0, ',', ' '); ?> Fc</span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="total-section">
                        <div class="total-row sub"><span>Sous-total articles</span><span><?php echo number_format($commande['montant_total'], 0, ',', ' '); ?> Fc</span></div>
                        <?php if ($commande['frais_livraison'] > 0): ?>
                            <div class="total-row sub"><span>🛵 Frais de livraison</span><span><?php echo number_format($commande['frais_livraison'], 0, ',', ' '); ?> Fc</span></div>
                        <?php endif; ?>
                        <div class="total-row grand"><span>TOTAL À PAYER</span><span class="amount"><?php echo number_format($total_avec_frais, 0, ',', ' '); ?> Fc</span></div>
                        <?php if ($hasLivraison && $isPending): ?>
                            <div style="text-align:center;margin-top:10px;font-size:0.8rem;opacity:0.6;">💵 Paiement à la livraison</div>
                        <?php endif; ?>
                    </div>

                    <div style="text-align:center;margin-bottom:20px;font-size:0.85rem;color:var(--text-muted);">
                        📅 Commande passée le <?php echo date('d/m/Y à H:i', strtotime($commande['date_commande'])); ?>
                    </div>

                    <div class="actions" id="actionButtons">
                        <?php if ($isPending): ?>
                            <button class="btn btn-confirm" onclick="handleAction('confirmer')" id="btnConfirm">
                                <i class="fas fa-check"></i> Confirmer ma commande
                            </button>
                            <button class="btn btn-cancel" onclick="handleAction('annuler')" id="btnCancel">
                                <i class="fas fa-times"></i> Annuler
                            </button>
                        <?php else: ?>
                            <a href="index.php" class="btn btn-outline"><i class="fas fa-home"></i> Accueil</a>
                            <?php if ($isCancelled): ?>
                                <a href="index.php#menu" class="btn btn-confirm"><i class="fas fa-redo"></i> Nouvelle commande</a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card-footer">
                    <p>📞 <a href="tel:+243971643570">+243 971 643 570</a> | 📍 Butembo, RD Congo</p>
                    <p style="margin-top:4px;">© <?php echo date('Y'); ?> Vivacité Grill</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        var JETON = <?php echo json_encode($jeton); ?>;
        var isProcessing = false;

        function handleAction(action) {
            if (isProcessing) return;
            isProcessing = true;

            var btnConfirm = document.getElementById('btnConfirm');
            var btnCancel = document.getElementById('btnCancel');

            if (btnConfirm) {
                btnConfirm.disabled = true;
                btnConfirm.innerHTML = '<span class="loader"></span> Traitement...';
            }
            if (btnCancel) {
                btnCancel.disabled = true;
                btnCancel.innerHTML = '<span class="loader"></span> Traitement...';
            }

            var fd = new URLSearchParams();
            fd.append('action', action);
            fd.append('jeton', JETON);

            fetch(window.location.href.split('?')[0] + '?jeton=' + JETON, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: fd.toString()
                })
                .then(function(r) {
                    return r.json();
                })
                .then(function(result) {
                    if (result.success) {
                        updateUI(result);
                    } else {
                        if (btnConfirm) {
                            btnConfirm.disabled = false;
                            btnConfirm.innerHTML = '<i class="fas fa-check"></i> Confirmer ma commande';
                        }
                        if (btnCancel) {
                            btnCancel.disabled = false;
                            btnCancel.innerHTML = '<i class="fas fa-times"></i> Annuler';
                        }
                        alert(result.message || 'Une erreur est survenue');
                    }
                })
                .catch(function(err) {
                    console.error('Erreur:', err);
                    if (btnConfirm) {
                        btnConfirm.disabled = false;
                        btnConfirm.innerHTML = '<i class="fas fa-check"></i> Confirmer ma commande';
                    }
                    if (btnCancel) {
                        btnCancel.disabled = false;
                        btnCancel.innerHTML = '<i class="fas fa-times"></i> Annuler';
                    }
                    alert('Erreur de connexion.');
                })
                .finally(function() {
                    isProcessing = false;
                });
        }

        function updateUI(result) {
            var headerIcon = document.getElementById('headerIcon');
            var headerTitle = document.getElementById('headerTitle');
            var statusBadge = document.getElementById('statusBadge');
            var actionButtons = document.getElementById('actionButtons');

            if (result.action === 'confirmee') {
                if (headerIcon) headerIcon.innerHTML = '<i class="fas fa-check-circle"></i>';
                if (headerTitle) headerTitle.textContent = '✅ Commande confirmée !';
                if (statusBadge) {
                    statusBadge.className = 'status-badge status-confirmee';
                    statusBadge.textContent = '✅ Confirmée - En préparation';
                }
                if (actionButtons) {
                    actionButtons.innerHTML = '<a href="index.php" class="btn btn-outline"><i class="fas fa-home"></i> Accueil</a>';
                }
            } else if (result.action === 'annulee') {
                if (headerIcon) headerIcon.innerHTML = '<i class="fas fa-times-circle"></i>';
                if (headerTitle) headerTitle.textContent = '❌ Commande annulée';
                if (statusBadge) {
                    statusBadge.className = 'status-badge status-annulee';
                    statusBadge.textContent = '❌ Annulée';
                }
                if (actionButtons) {
                    actionButtons.innerHTML = '<a href="index.php" class="btn btn-outline"><i class="fas fa-home"></i> Accueil</a><a href="index.php#menu" class="btn btn-confirm"><i class="fas fa-redo"></i> Nouvelle commande</a>';
                }
            }
        }
    </script>
</body>

</html>