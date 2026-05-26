<?php

/**
 * ============================================
 * API PUBLIQUE - AVIS CLIENTS
 * ============================================
 */
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'createAvis') {
    $client_id = (int)($_POST['client_id'] ?? 0);
    $note = (int)($_POST['note'] ?? 0);
    $commentaire = trim($_POST['commentaire'] ?? '');

    if (!$client_id || $note < 1 || $note > 5 || empty($commentaire)) {
        echo json_encode(['success' => false, 'message' => 'Données invalides']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO avis_clients (client_id, note, commentaire, statut, date_avis) 
            VALUES (:cid, :note, :commentaire, 'en_attente', NOW())
        ");
        $stmt->execute([':cid' => $client_id, ':note' => $note, ':commentaire' => $commentaire]);

        echo json_encode(['success' => true, 'message' => 'Avis envoyé avec succès !']);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erreur serveur']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Action non reconnue']);
}
