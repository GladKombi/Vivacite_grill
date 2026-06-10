<?php

/**
 * ============================================
 * MODÈLE DE SÉLECTION - LIVRAISONS
 * ============================================
 * Fonctions de requêtes pour la gestion des livraisons
 */

/**
 * Récupère les données paginées et filtrées des livraisons
 * Par défaut : exclut les livraisons livrées et annulées
 * Tri : par ID décroissant (dernière ligne en premier)
 */
function getLivraisonsData($search = '', $page = 1, $perPage = 15, $statutFilter = '', $dateFrom = '', $dateTo = '')
{
    global $pdo;

    $offset = ($page - 1) * $perPage;
    $where = ["1=1"];
    $params = [];

    // Gestion du filtre statut
    if (empty($statutFilter) || $statutFilter === 'actives') {
        // Par défaut : exclure les livrées et annulées (afficher uniquement les actives)
        $where[] = "l.statut NOT IN ('livree', 'annulee')";
    } elseif ($statutFilter === '__ALL__') {
        // Afficher absolument tout (sans filtre de statut)
        // Ne rien ajouter
    } else {
        // Filtre spécifique sur un statut
        $where[] = "l.statut = :statut";
        $params[':statut'] = $statutFilter;
    }

    // Filtre par date
    if (!empty($dateFrom)) {
        $where[] = "DATE(l.created_at) >= :date_from";
        $params[':date_from'] = $dateFrom;
    }
    if (!empty($dateTo)) {
        $where[] = "DATE(l.created_at) <= :date_to";
        $params[':date_to'] = $dateTo;
    }

    // Recherche textuelle
    if (!empty($search)) {
        $where[] = "(c.numero_commande LIKE :search1 OR cl.nom_complet LIKE :search2 OR cl.telephone LIKE :search3 OR l.adresse_livraison LIKE :search4)";
        $searchParam = "%{$search}%";
        $params[':search1'] = $searchParam;
        $params[':search2'] = $searchParam;
        $params[':search3'] = $searchParam;
        $params[':search4'] = $searchParam;
    }

    $whereClause = implode(' AND ', $where);

    try {
        // Compter le total
        $countSql = "SELECT COUNT(*) 
                     FROM livraisons l
                     JOIN commandes c ON l.commande_id = c.id
                     JOIN clients cl ON c.client_id = cl.id
                     WHERE {$whereClause}";
        $stmt = $pdo->prepare($countSql);
        $stmt->execute($params);
        $total = $stmt->fetchColumn();

        // Récupérer les données - Tri par ID décroissant (dernière ligne en premier)
        $dataSql = "SELECT 
                        l.id,
                        l.commande_id,
                        l.poste_id,
                        l.adresse_livraison,
                        l.frais_livraison,
                        l.distance_estimee,
                        l.temps_estime,
                        l.statut,
                        l.date_debut_livraison,
                        l.date_fin_livraison,
                        l.created_at,
                        l.updated_at,
                        c.numero_commande,
                        c.montant_total,
                        c.statut as statut_commande,
                        c.jeton_confirmation,
                        cl.nom_complet as client_nom,
                        cl.telephone as client_tel,
                        cl.email as client_email,
                        CONCAT(e.prenom, ' ', e.nom) as livreur_nom,
                        e.telephone as livreur_tel
                    FROM livraisons l
                    JOIN commandes c ON l.commande_id = c.id
                    JOIN clients cl ON c.client_id = cl.id
                    LEFT JOIN contrats ct ON l.poste_id = ct.poste_id AND ct.statut = 'actif'
                    LEFT JOIN employes e ON ct.employe_id = e.id AND e.statut = 'actif'
                    WHERE {$whereClause}
                    ORDER BY l.id DESC
                    LIMIT :limit OFFSET :offset";

        $stmt = $pdo->prepare($dataSql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $stmt->execute();
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'success' => true,
            'items' => $items,
            'total' => (int)$total,
            'page' => (int)$page,
            'perPage' => (int)$perPage,
            'totalPages' => $perPage > 0 ? (int)ceil($total / $perPage) : 1
        ];
    } catch (PDOException $e) {
        error_log("Erreur getLivraisonsData: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Erreur : ' . $e->getMessage(),
            'items' => [],
            'total' => 0,
            'page' => (int)$page,
            'perPage' => (int)$perPage,
            'totalPages' => 1
        ];
    }
}

/**
 * Récupère les détails complets d'une livraison
 */
function getLivraisonById($id)
{
    global $pdo;

    if (!$id) {
        return ['success' => false, 'message' => 'ID requis'];
    }

    try {
        $stmt = $pdo->prepare("
            SELECT 
                l.id,
                l.commande_id,
                l.poste_id,
                l.adresse_livraison,
                l.frais_livraison,
                l.distance_estimee,
                l.temps_estime,
                l.statut,
                l.date_debut_livraison,
                l.date_fin_livraison,
                l.created_at,
                l.updated_at,
                c.numero_commande,
                c.montant_total,
                c.statut as statut_commande,
                c.date_commande,
                c.jeton_confirmation,
                cl.id as client_id,
                cl.nom_complet as client_nom,
                cl.telephone as client_tel,
                cl.email as client_email,
                CONCAT(e.prenom, ' ', e.nom) as livreur_nom,
                e.telephone as livreur_tel,
                e.id as livreur_id
            FROM livraisons l
            JOIN commandes c ON l.commande_id = c.id
            JOIN clients cl ON c.client_id = cl.id
            LEFT JOIN contrats ct ON l.poste_id = ct.poste_id AND ct.statut = 'actif'
            LEFT JOIN employes e ON ct.employe_id = e.id AND e.statut = 'actif'
            WHERE l.id = :id
        ");
        $stmt->execute([':id' => $id]);
        $livraison = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$livraison) {
            return ['success' => false, 'message' => 'Livraison non trouvée'];
        }

        // Récupérer les articles
        $stmt = $pdo->prepare("
            SELECT 
                dc.id, dc.plat_id, dc.quantite, dc.prix_unitaire, dc.type_commande,
                p.nom as plat_nom, p.image_url as plat_image
            FROM details_commandes dc
            JOIN plats p ON dc.plat_id = p.id
            WHERE dc.commande_id = :cid AND dc.`delete` = 0
            ORDER BY p.nom
        ");
        $stmt->execute([':cid' => $livraison['commande_id']]);
        $livraison['articles'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Récupérer les paiements
        $stmt = $pdo->prepare("
            SELECT id, montant, date_paiement, created_at
            FROM paiements_commandes
            WHERE commande_id = :cid AND `delete` = 0
            ORDER BY date_paiement DESC
        ");
        $stmt->execute([':cid' => $livraison['commande_id']]);
        $livraison['paiements'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $total_paye = array_sum(array_column($livraison['paiements'], 'montant'));
        $livraison['total_paye'] = $total_paye;
        $livraison['reste_a_payer'] = max(0, (float)$livraison['montant_total'] - $total_paye);

        return ['success' => true, 'livraison' => $livraison];
    } catch (PDOException $e) {
        error_log("Erreur getLivraisonById: " . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur : ' . $e->getMessage()];
    }
}

/**
 * Récupère les statistiques des livraisons
 */
function getStatsLivraisons()
{
    global $pdo;

    try {
        $stats = [];

        // En attente (exclut livree et annulee)
        $stmt = $pdo->query("SELECT COUNT(*) FROM livraisons WHERE statut = 'en_attente'");
        $stats['en_attente'] = (int)$stmt->fetchColumn();

        // Confirmées
        $stmt = $pdo->query("SELECT COUNT(*) FROM livraisons WHERE statut = 'confirmee'");
        $stats['confirmees'] = (int)$stmt->fetchColumn();

        // Assignées
        $stmt = $pdo->query("SELECT COUNT(*) FROM livraisons WHERE statut = 'assignee'");
        $stats['assignees'] = (int)$stmt->fetchColumn();

        // En cours (récupérée + en_cours)
        $stmt = $pdo->query("SELECT COUNT(*) FROM livraisons WHERE statut IN ('recuperee', 'en_cours')");
        $stats['en_cours'] = (int)$stmt->fetchColumn();

        // Livrées aujourd'hui
        $stmt = $pdo->query("SELECT COUNT(*) FROM livraisons WHERE statut = 'livree' AND DATE(date_fin_livraison) = CURDATE()");
        $stats['livrees_jour'] = (int)$stmt->fetchColumn();

        // Total actives (hors livrées et annulées)
        $stmt = $pdo->query("SELECT COUNT(*) FROM livraisons WHERE statut NOT IN ('livree', 'annulee')");
        $stats['actives'] = (int)$stmt->fetchColumn();

        // Total du jour
        $stmt = $pdo->query("SELECT COUNT(*) FROM livraisons WHERE DATE(created_at) = CURDATE()");
        $stats['total_jour'] = (int)$stmt->fetchColumn();

        // CA frais du jour
        $stmt = $pdo->query("SELECT COALESCE(SUM(frais_livraison), 0) FROM livraisons WHERE DATE(created_at) = CURDATE()");
        $stats['ca_frais_jour'] = (float)$stmt->fetchColumn();

        // Temps moyen de livraison
        $stmt = $pdo->query("
            SELECT COALESCE(AVG(TIMESTAMPDIFF(MINUTE, date_debut_livraison, date_fin_livraison)), 0)
            FROM livraisons
            WHERE statut = 'livree' AND DATE(date_fin_livraison) = CURDATE()
              AND date_debut_livraison IS NOT NULL AND date_fin_livraison IS NOT NULL
        ");
        $stats['temps_moyen'] = round($stmt->fetchColumn());

        return ['success' => true, 'stats' => $stats];
    } catch (PDOException $e) {
        error_log("Erreur getStatsLivraisons: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Erreur : ' . $e->getMessage(),
            'stats' => [
                'en_attente' => 0,
                'confirmees' => 0,
                'assignees' => 0,
                'en_cours' => 0,
                'livrees_jour' => 0,
                'actives' => 0,
                'total_jour' => 0,
                'ca_frais_jour' => 0,
                'temps_moyen' => 0
            ]
        ];
    }
}

/**
 * Récupère la liste des livreurs disponibles
 */
function getLivreursDisponibles()
{
    global $pdo;

    try {
        $stmt = $pdo->query("SELECT id FROM postes WHERE nom_poste LIKE '%livreur%' AND `delete` = 0 LIMIT 1");
        $poste_id = $stmt->fetchColumn();

        $stmt = $pdo->prepare("
            SELECT 
                e.id, e.nom, e.prenom, e.telephone, e.email, e.statut,
                COUNT(l.id) as livraisons_en_cours
            FROM employes e
            LEFT JOIN contrats ct ON e.id = ct.employe_id AND ct.statut = 'actif'
            LEFT JOIN livraisons l ON ct.poste_id = l.poste_id AND l.statut IN ('assignee', 'recuperee', 'en_cours')
            WHERE e.`delete` = 0 AND e.statut = 'actif'
            GROUP BY e.id, e.nom, e.prenom, e.telephone, e.email, e.statut
            ORDER BY livraisons_en_cours ASC, e.nom ASC
        ");
        $stmt->execute();
        $employes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($employes as &$emp) {
            $emp['est_livreur'] = false;
            if ($poste_id) {
                $stmt2 = $pdo->prepare("SELECT id FROM contrats WHERE employe_id = :eid AND poste_id = :pid AND statut = 'actif' LIMIT 1");
                $stmt2->execute([':eid' => $emp['id'], ':pid' => $poste_id]);
                $emp['est_livreur'] = (bool)$stmt2->fetchColumn();
            }
        }
        unset($emp);

        return ['success' => true, 'livreurs' => $employes, 'poste_livreur_id' => $poste_id];
    } catch (PDOException $e) {
        error_log("Erreur getLivreursDisponibles: " . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur : ' . $e->getMessage(), 'livreurs' => [], 'poste_livreur_id' => null];
    }
}
