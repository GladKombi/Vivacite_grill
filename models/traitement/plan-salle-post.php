<?php

/**
 * ============================================
 * TRAITEMENTS POUR LE PLAN DE SALLE
 * ============================================
 * Ce fichier contient toutes les opérations de modification
 * pour la gestion du plan de salle.
 */

require_once __DIR__ . '/../../config/database.php';

/**
 * Crée une nouvelle salle
 */
function createSalle($data) {
    global $pdo;

    if (empty($data['nom']) || empty($data['capacite'])) {
        return ['success' => false, 'message' => 'Le nom et la capacité sont requis'];
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO salles (nom, capacite, type)
            VALUES (:nom, :capacite, :type)
        ");
        $stmt->execute([
            ':nom' => $data['nom'],
            ':capacite' => (int)$data['capacite'],
            ':type' => $data['type'] ?? 'interieur'
        ]);

        return ['success' => true, 'message' => 'Salle créée avec succès', 'id' => $pdo->lastInsertId()];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Met à jour une salle
 */
function updateSalle($id, $data) {
    global $pdo;

    if (!$id || empty($data['nom'])) {
        return ['success' => false, 'message' => 'Données invalides'];
    }

    try {
        $stmt = $pdo->prepare("
            UPDATE salles
            SET nom = :nom, capacite = :capacite, type = :type
            WHERE id = :id
        ");
        $stmt->execute([
            ':nom' => $data['nom'],
            ':capacite' => (int)$data['capacite'],
            ':type' => $data['type'] ?? 'interieur',
            ':id' => $id
        ]);

        return ['success' => true, 'message' => 'Salle mise à jour avec succès'];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Supprime une salle
 */
function deleteSalle($id) {
    global $pdo;

    if (!$id) {
        return ['success' => false, 'message' => 'ID requis'];
    }

    try {
        $pdo->beginTransaction();

        // Soft delete des tables de la salle
        $stmt = $pdo->prepare("UPDATE tables SET `delete` = 1 WHERE salle_id = :salle_id");
        $stmt->execute([':salle_id' => $id]);

        // Soft delete de la salle
        $stmt = $pdo->prepare("UPDATE salles SET `delete` = 1 WHERE id = :id");
        $stmt->execute([':id' => $id]);

        $pdo->commit();

        return ['success' => true, 'message' => 'Salle supprimée avec succès'];
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Crée une nouvelle table
 */
function createTable($data) {
    global $pdo;

    if (empty($data['salle_id']) || empty($data['numero']) || empty($data['capacite'])) {
        return ['success' => false, 'message' => 'Tous les champs sont requis'];
    }

    try {
        // Vérifier l'unicité du numéro dans la salle
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tables WHERE salle_id = :salle_id AND numero = :numero AND `delete` = 0");
        $stmt->execute([':salle_id' => $data['salle_id'], ':numero' => $data['numero']]);

        if ($stmt->fetchColumn() > 0) {
            return ['success' => false, 'message' => 'Ce numéro de table existe déjà dans cette salle'];
        }

        $stmt = $pdo->prepare("
            INSERT INTO tables (salle_id, numero, capacite, statut, position_x, position_y)
            VALUES (:salle_id, :numero, :capacite, :statut, :position_x, :position_y)
        ");
        $stmt->execute([
            ':salle_id' => $data['salle_id'],
            ':numero' => $data['numero'],
            ':capacite' => (int)$data['capacite'],
            ':statut' => $data['statut'] ?? 'libre',
            ':position_x' => $data['position_x'] ?? 0,
            ':position_y' => $data['position_y'] ?? 0
        ]);

        return ['success' => true, 'message' => 'Table créée avec succès', 'id' => $pdo->lastInsertId()];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Met à jour une table
 */
function updateTable($id, $data) {
    global $pdo;

    if (!$id) {
        return ['success' => false, 'message' => 'ID requis'];
    }

    try {
        $stmt = $pdo->prepare("
            UPDATE tables
            SET salle_id = :salle_id, numero = :numero, capacite = :capacite, statut = :statut
            WHERE id = :id
        ");
        $stmt->execute([
            ':salle_id' => $data['salle_id'],
            ':numero' => $data['numero'],
            ':capacite' => (int)$data['capacite'],
            ':statut' => $data['statut'] ?? 'libre',
            ':id' => $id
        ]);

        return ['success' => true, 'message' => 'Table mise à jour avec succès'];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Supprime une table
 */
function deleteTable($id) {
    global $pdo;

    if (!$id) {
        return ['success' => false, 'message' => 'ID requis'];
    }

    try {
        $stmt = $pdo->prepare("UPDATE tables SET `delete` = 1 WHERE id = :id");
        $stmt->execute([':id' => $id]);

        return ['success' => true, 'message' => 'Table supprimée avec succès'];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Met à jour la position d'une table
 */
function updateTablePosition($id, $x, $y) {
    global $pdo;

    if (!$id) {
        return ['success' => false, 'message' => 'ID requis'];
    }

    try {
        $stmt = $pdo->prepare("UPDATE tables SET position_x = :x, position_y = :y WHERE id = :id");
        $stmt->execute([':x' => $x, ':y' => $y, ':id' => $id]);

        return ['success' => true, 'message' => 'Position mise à jour'];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Change le statut d'une table
 */
function changeTableStatus($id, $statut) {
    global $pdo;

    $allowedStatus = ['libre', 'occupee', 'reservee', 'maintenance'];

    if (!$id || !in_array($statut, $allowedStatus)) {
        return ['success' => false, 'message' => 'Paramètres invalides'];
    }

    try {
        $stmt = $pdo->prepare("UPDATE tables SET statut = :statut WHERE id = :id");
        $stmt->execute([':statut' => $statut, ':id' => $id]);

        return ['success' => true, 'message' => 'Statut mis à jour'];
    } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
    }
}
