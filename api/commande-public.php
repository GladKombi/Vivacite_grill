<?php

/**
 * ============================================
 * API PUBLIQUE DE COMMANDES - VIVACITÉ GRILL
 * ============================================
 * Endpoints :
 * - findOrCreateClient : Trouve ou crée un client
 * - createCommande : Crée une commande avec jeton de confirmation
 * - getCommandeByJeton : Récupère une commande par son jeton
 * - confirmerCommande : Confirme une commande (maj commande + livraison)
 * - annulerCommande : Annule une commande (maj commande + livraison)
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/database.php';

ini_set('display_errors', 0);
error_reporting(E_ALL);

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'findOrCreateClient':
            echo json_encode(findOrCreateClient($_POST), JSON_UNESCAPED_UNICODE);
            break;

        case 'createCommande':
            echo json_encode(createCommande($_POST), JSON_UNESCAPED_UNICODE);
            break;

        case 'getCommandeByJeton':
            $jeton = $_GET['jeton'] ?? $_POST['jeton'] ?? '';
            echo json_encode(getCommandeByJeton($jeton), JSON_UNESCAPED_UNICODE);
            break;

        case 'confirmerCommande':
            $jeton = $_POST['jeton'] ?? '';
            echo json_encode(confirmerCommande($jeton), JSON_UNESCAPED_UNICODE);
            break;

        case 'annulerCommande':
            $jeton = $_POST['jeton'] ?? '';
            echo json_encode(annulerCommande($jeton), JSON_UNESCAPED_UNICODE);
            break;

        case 'getCommandeStatus':
            $jeton = $_GET['jeton'] ?? $_POST['jeton'] ?? '';
            echo json_encode(getCommandeStatus($jeton), JSON_UNESCAPED_UNICODE);
            break;

        default:
            throw new Exception('Action non reconnue : ' . $action);
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

// ============================================
// FONCTIONS
// ============================================

/**
 * Trouve un client existant ou en crée un nouveau
 */
function findOrCreateClient($data)
{
    global $pdo;

    $nom_complet = trim($data['nom_complet'] ?? '');
    $telephone = trim($data['telephone'] ?? '');

    if (empty($nom_complet) || empty($telephone)) {
        return ['success' => false, 'message' => 'Nom complet et téléphone requis'];
    }

    $telephone = preg_replace('/[^0-9+]/', '', $telephone);

    try {
        // Générer les variantes du numéro
        $tel_variants = [$telephone];
        if (strpos($telephone, '0') === 0) {
            $tel_variants[] = '+243' . substr($telephone, 1);
            $tel_variants[] = '243' . substr($telephone, 1);
        } elseif (strpos($telephone, '+243') === 0) {
            $tel_variants[] = '0' . substr($telephone, 4);
            $tel_variants[] = '243' . substr($telephone, 1);
        } elseif (strpos($telephone, '243') === 0) {
            $tel_variants[] = '0' . substr($telephone, 3);
            $tel_variants[] = '+243' . substr($telephone, 3);
        }

        $placeholders = implode(',', array_fill(0, count($tel_variants), '?'));
        $stmt = $pdo->prepare("SELECT id, nom_complet, email, telephone, statut FROM clients WHERE telephone IN ($placeholders) AND `delete` = 0 LIMIT 1");
        $stmt->execute($tel_variants);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($client) {
            // Mettre à jour le nom si différent
            if ($client['nom_complet'] !== $nom_complet) {
                $stmt = $pdo->prepare("UPDATE clients SET nom_complet = :nom, updated_at = NOW() WHERE id = :id");
                $stmt->execute([':nom' => $nom_complet, ':id' => $client['id']]);
                $client['nom_complet'] = $nom_complet;
            }

            return [
                'success' => true,
                'client' => $client,
                'is_new' => false
            ];
        }

        // Créer un nouveau client
        $mot_de_passe = password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO clients (nom_complet, telephone, mot_de_passe, statut, date_derniere_visite) VALUES (:nom, :tel, :mdp, 'actif', NOW())");
        $stmt->execute([':nom' => $nom_complet, ':tel' => $telephone, ':mdp' => $mot_de_passe]);

        return [
            'success' => true,
            'client' => [
                'id' => (int)$pdo->lastInsertId(),
                'nom_complet' => $nom_complet,
                'telephone' => $telephone,
                'statut' => 'actif'
            ],
            'is_new' => true
        ];
    } catch (PDOException $e) {
        error_log("Erreur findOrCreateClient: " . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur base de données'];
    }
}

/**
 * Crée une nouvelle commande avec jeton de confirmation
 */
function createCommande($data)
{
    global $pdo;

    $client_id = (int)($data['client_id'] ?? 0);
    $type_commande = $data['type_commande'] ?? 'sur_place';
    $articles_json = $data['articles'] ?? '[]';
    $adresse_livraison = trim($data['adresse_livraison'] ?? '');

    // Validations
    if (!$client_id) {
        return ['success' => false, 'message' => 'Client requis'];
    }

    $articles = json_decode($articles_json, true);
    if (empty($articles) || !is_array($articles)) {
        return ['success' => false, 'message' => 'Articles invalides'];
    }

    $types_valides = ['sur_place', 'a_emporter', 'livraison'];
    if (!in_array($type_commande, $types_valides)) {
        return ['success' => false, 'message' => 'Type de commande invalide'];
    }

    if ($type_commande === 'livraison' && empty($adresse_livraison)) {
        return ['success' => false, 'message' => 'Adresse de livraison requise'];
    }

    try {
        $pdo->beginTransaction();

        // Vérifier le client
        $stmt = $pdo->prepare("SELECT id FROM clients WHERE id = :id AND `delete` = 0");
        $stmt->execute([':id' => $client_id]);
        if (!$stmt->fetch()) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Client introuvable'];
        }

        // Générer le numéro de commande unique
        $date = date('Ymd');
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM commandes WHERE DATE(date_commande) = CURDATE()");
        $stmt->execute();
        $count = $stmt->fetchColumn() + 1;
        $numero_commande = 'VIVA-' . $date . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

        // Vérifier l'unicité
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM commandes WHERE numero_commande = :num");
        $stmt->execute([':num' => $numero_commande]);
        if ($stmt->fetchColumn() > 0) {
            $numero_commande = 'VIVA-' . $date . '-' . str_pad($count, 4, '0', STR_PAD_LEFT) . '-' . rand(10, 99);
        }

        // Calculer le montant total
        $montant_total = 0;
        $plats_ids = array_column($articles, 'plat_id');

        if (empty($plats_ids)) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Aucun plat sélectionné'];
        }

        $placeholders = implode(',', array_fill(0, count($plats_ids), '?'));
        $stmt = $pdo->prepare("SELECT id, prix, nom FROM plats WHERE id IN ($placeholders) AND `delete` = 0");
        $stmt->execute($plats_ids);
        $plats_bdd = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $plats_map = [];
        foreach ($plats_bdd as $plat) {
            $plats_map[$plat['id']] = $plat;
        }

        foreach ($articles as $article) {
            $plat_id = (int)$article['plat_id'];
            $quantite = max(1, (int)($article['quantite'] ?? 1));

            if (!isset($plats_map[$plat_id])) {
                $pdo->rollBack();
                return ['success' => false, 'message' => 'Plat introuvable : ID ' . $plat_id];
            }

            $montant_total += $plats_map[$plat_id]['prix'] * $quantite;
        }

        if ($montant_total <= 0) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Montant total invalide'];
        }

        // 🔑 GÉNÉRER LE JETON DE CONFIRMATION
        $jeton_confirmation = bin2hex(random_bytes(32));
        error_log("JETON GÉNÉRÉ: " . $jeton_confirmation . " pour commande " . $numero_commande);

        // Insérer la commande AVEC le jeton
        $stmt = $pdo->prepare("
            INSERT INTO commandes (
                numero_commande, client_id, statut, montant_total, 
                cree_par, date_commande, jeton_confirmation
            ) VALUES (
                :num, :client_id, 'en_attente', :montant, 
                'client', NOW(), :jeton
            )
        ");
        $stmt->execute([
            ':num' => $numero_commande,
            ':client_id' => $client_id,
            ':montant' => $montant_total,
            ':jeton' => $jeton_confirmation
        ]);
        $commande_id = (int)$pdo->lastInsertId();

        error_log("Commande créée: ID={$commande_id}, N°={$numero_commande}, Jeton={$jeton_confirmation}");

        // Insérer les détails de la commande
        $stmt_detail = $pdo->prepare("
            INSERT INTO details_commandes (commande_id, plat_id, quantite, prix_unitaire, type_commande) 
            VALUES (:cid, :pid, :qte, :prix, :type)
        ");

        foreach ($articles as $article) {
            $plat_id = (int)$article['plat_id'];
            $quantite = max(1, (int)($article['quantite'] ?? 1));
            $prix = $plats_map[$plat_id]['prix'];

            $stmt_detail->execute([
                ':cid' => $commande_id,
                ':pid' => $plat_id,
                ':qte' => $quantite,
                ':prix' => $prix,
                ':type' => $type_commande
            ]);
        }

        // Créer la livraison si nécessaire (frais = 0 par défaut, le staff les définira plus tard)
        $livraison_id = null;
        if ($type_commande === 'livraison') {
            $stmt = $pdo->prepare("
                INSERT INTO livraisons (commande_id, adresse_livraison, frais_livraison, statut) 
                VALUES (:cid, :adr, 0, 'en_attente')
            ");
            $stmt->execute([
                ':cid' => $commande_id,
                ':adr' => $adresse_livraison
            ]);
            $livraison_id = (int)$pdo->lastInsertId();
            error_log("Livraison créée: ID={$livraison_id} pour commande {$commande_id}");
        }

        // Mettre à jour la date de visite du client
        $stmt = $pdo->prepare("UPDATE clients SET date_derniere_visite = NOW() WHERE id = :id");
        $stmt->execute([':id' => $client_id]);

        $pdo->commit();

        return [
            'success' => true,
            'message' => 'Commande créée avec succès',
            'commande' => [
                'id' => $commande_id,
                'numero_commande' => $numero_commande,
                'montant_total' => $montant_total,
                'statut' => 'en_attente',
                'jeton_confirmation' => $jeton_confirmation,
                'type_commande' => $type_commande,
                'livraison_id' => $livraison_id
            ]
        ];
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Erreur createCommande: " . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur lors de la création : ' . $e->getMessage()];
    }
}

/**
 * Confirme une commande (mise à jour commande + livraison)
 */
function confirmerCommande($jeton)
{
    global $pdo;

    if (empty($jeton)) {
        return ['success' => false, 'message' => 'Jeton requis'];
    }

    try {
        $pdo->beginTransaction();

        // Vérifier la commande
        $stmt = $pdo->prepare("SELECT id, statut, numero_commande, montant_total FROM commandes WHERE jeton_confirmation = :jeton AND `delete` = 0");
        $stmt->execute([':jeton' => $jeton]);
        $cmd = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$cmd) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Commande introuvable'];
        }

        if ($cmd['statut'] !== 'en_attente') {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Cette commande est déjà ' . $cmd['statut']];
        }

        // ✅ Mettre à jour la COMMANDE
        $stmt = $pdo->prepare("UPDATE commandes SET statut = 'confirmee', date_modification = NOW() WHERE id = :id");
        $stmt->execute([':id' => $cmd['id']]);

        // ✅ Mettre à jour la LIVRAISON (si elle existe et est en attente)
        $stmt = $pdo->prepare("UPDATE livraisons SET statut = 'confirmee', updated_at = NOW() WHERE commande_id = :cid AND statut = 'en_attente'");
        $stmt->execute([':cid' => $cmd['id']]);

        $livraisons_updatees = $stmt->rowCount();
        error_log("Confirmation commande {$cmd['id']}: {$livraisons_updatees} livraison(s) mise(s) à jour");

        $pdo->commit();

        return [
            'success' => true,
            'action' => 'confirmee',
            'message' => 'Votre commande ' . $cmd['numero_commande'] . ' a été confirmée avec succès ! Elle est en cours de préparation.',
            'commande' => $cmd['numero_commande'],
            'montant' => number_format($cmd['montant_total'], 0, ',', ' ') . ' Fc'
        ];
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Erreur confirmerCommande: " . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur : ' . $e->getMessage()];
    }
}

/**
 * Annule une commande (mise à jour commande + livraison)
 */
function annulerCommande($jeton)
{
    global $pdo;

    if (empty($jeton)) {
        return ['success' => false, 'message' => 'Jeton requis'];
    }

    try {
        $pdo->beginTransaction();

        // Vérifier la commande
        $stmt = $pdo->prepare("SELECT id, statut, numero_commande FROM commandes WHERE jeton_confirmation = :jeton AND `delete` = 0");
        $stmt->execute([':jeton' => $jeton]);
        $cmd = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$cmd) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Commande introuvable'];
        }

        if (!in_array($cmd['statut'], ['en_attente', 'confirmee'])) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Cette commande est déjà ' . $cmd['statut'] . '. Elle ne peut plus être annulée.'];
        }

        // ✅ Mettre à jour la COMMANDE
        $stmt = $pdo->prepare("UPDATE commandes SET statut = 'annulee', date_modification = NOW() WHERE id = :id");
        $stmt->execute([':id' => $cmd['id']]);

        // ✅ Mettre à jour la LIVRAISON (annuler si pas déjà livrée)
        $stmt = $pdo->prepare("UPDATE livraisons SET statut = 'annulee', updated_at = NOW() WHERE commande_id = :cid AND statut NOT IN ('livree', 'annulee')");
        $stmt->execute([':cid' => $cmd['id']]);

        $pdo->commit();

        return [
            'success' => true,
            'action' => 'annulee',
            'message' => 'Votre commande ' . $cmd['numero_commande'] . ' a été annulée. Nous espérons vous revoir bientôt !',
            'commande' => $cmd['numero_commande']
        ];
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Erreur annulerCommande: " . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur : ' . $e->getMessage()];
    }
}

/**
 * Récupère une commande complète par son jeton
 */
function getCommandeByJeton($jeton)
{
    global $pdo;

    if (empty($jeton)) {
        return ['success' => false, 'message' => 'Jeton requis'];
    }

    try {
        $stmt = $pdo->prepare("
            SELECT 
                c.id as commande_id,
                c.numero_commande,
                c.statut,
                c.montant_total,
                c.date_commande,
                c.jeton_confirmation,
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

        if (!$commande) {
            return ['success' => false, 'message' => 'Commande introuvable'];
        }

        // Récupérer les articles
        $stmt = $pdo->prepare("
            SELECT dc.quantite, dc.prix_unitaire, p.nom as plat_nom
            FROM details_commandes dc
            JOIN plats p ON dc.plat_id = p.id
            WHERE dc.commande_id = :cid AND dc.`delete` = 0
            ORDER BY p.nom
        ");
        $stmt->execute([':cid' => $commande['commande_id']]);
        $commande['articles'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Convertir les valeurs
        $commande['montant_total'] = (float)$commande['montant_total'];
        $commande['frais_livraison'] = (float)$commande['frais_livraison'];
        $commande['total_avec_frais'] = $commande['montant_total'] + $commande['frais_livraison'];

        return [
            'success' => true,
            'commande' => $commande
        ];
    } catch (PDOException $e) {
        error_log("Erreur getCommandeByJeton: " . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur lors du chargement'];
    }
}

/**
 * Vérifie le statut d'une commande via son jeton (version simplifiée)
 */
function getCommandeStatus($jeton)
{
    global $pdo;

    if (empty($jeton)) {
        return ['success' => false, 'message' => 'Jeton requis'];
    }

    try {
        $stmt = $pdo->prepare("
            SELECT c.numero_commande, c.statut, c.montant_total,
                   COALESCE(l.frais_livraison, 0) as frais_livraison,
                   l.statut as statut_livraison
            FROM commandes c
            LEFT JOIN livraisons l ON c.id = l.commande_id
            WHERE c.jeton_confirmation = :jeton AND c.`delete` = 0
        ");
        $stmt->execute([':jeton' => $jeton]);
        $commande = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$commande) {
            return ['success' => false, 'message' => 'Commande introuvable'];
        }

        $commande['montant_total'] = (float)$commande['montant_total'];
        $commande['frais_livraison'] = (float)$commande['frais_livraison'];
        $commande['total_avec_frais'] = $commande['montant_total'] + $commande['frais_livraison'];

        return [
            'success' => true,
            'commande' => $commande
        ];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Erreur : ' . $e->getMessage()];
    }
}