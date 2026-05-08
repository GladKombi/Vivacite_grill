<?php

/**
 * ============================================
 * SÉLECTIONS POUR LE PLAN DE SALLE
 * ============================================
 * Ce fichier contient toutes les requêtes de sélection
 * pour la gestion du plan de salle.
 */

require_once __DIR__ . '/../../config/database.php';

/**
 * Récupère toutes les données du plan de salle
 */
function getPlanSalleData() {
    global $pdo;

    try {
        // Récupérer toutes les salles actives
        $stmt = $pdo->prepare("
            SELECT s.*,
                   (SELECT COUNT(*) FROM tables t WHERE t.salle_id = s.id AND t.`delete` = 0) as nb_tables,
                   (SELECT COUNT(*) FROM tables t WHERE t.salle_id = s.id AND t.`delete` = 0 AND t.statut = 'occupee') as nb_occupees,
                   (SELECT COUNT(*) FROM tables t WHERE t.salle_id = s.id AND t.`delete` = 0 AND t.statut = 'reservee') as nb_reservees
            FROM salles s
            WHERE s.`delete` = 0
            ORDER BY s.nom
        ");
        $stmt->execute();
        $salles = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Récupérer toutes les tables actives avec leurs commandes
        $stmt = $pdo->prepare("
            SELECT t.*, s.nom as salle_nom,
                   c.id as commande_id,
                   c.numero_commande,
                   c.statut as commande_statut,
                   c.montant_total,
                   c.date_commande
            FROM tables t
            JOIN salles s ON t.salle_id = s.id
            LEFT JOIN commandes c ON t.id = c.table_id
                AND c.statut NOT IN ('payee', 'annulee', 'livree')
                AND c.`delete` = 0
            WHERE t.`delete` = 0
            ORDER BY s.nom, t.numero
        ");
        $stmt->execute();
        $tables = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Organiser les tables par salle
        $tablesBySalle = [];
        foreach ($tables as $table) {
            $tablesBySalle[$table['salle_id']][] = $table;
        }

        return [
            'success' => true,
            'salles' => $salles,
            'tables' => $tablesBySalle
        ];

    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Récupère la liste des salles
 */
function getSalles() {
    global $pdo;

    try {
        $stmt = $pdo->prepare("SELECT * FROM salles WHERE `delete` = 0 ORDER BY nom");
        $stmt->execute();
        $salles = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return ['success' => true, 'salles' => $salles];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Récupère la liste des tables
 */
function getTables($salleId = null) {
    global $pdo;

    try {
        $query = "
            SELECT t.*, s.nom as salle_nom
            FROM tables t
            JOIN salles s ON t.salle_id = s.id
            WHERE t.`delete` = 0
        ";
        $params = [];

        if ($salleId) {
            $query .= " AND t.salle_id = :salle_id";
            $params[':salle_id'] = $salleId;
        }

        $query .= " ORDER BY s.nom, t.numero";

        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $tables = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return ['success' => true, 'tables' => $tables];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Récupère les commandes actives
 */
function getCommandesActives($tableId = null) {
    global $pdo;

    try {
        $query = "
            SELECT c.*, t.numero as table_numero, s.nom as salle_nom
            FROM commandes c
            JOIN tables t ON c.table_id = t.id
            JOIN salles s ON t.salle_id = s.id
            WHERE c.statut NOT IN ('payee', 'annulee', 'livree')
            AND c.`delete` = 0
        ";
        $params = [];

        if ($tableId) {
            $query .= " AND c.table_id = :table_id";
            $params[':table_id'] = $tableId;
        }

        $query .= " ORDER BY c.date_commande DESC";

        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return ['success' => true, 'commandes' => $commandes];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}
