<?php
/**
 * Système de notifications Toast pour Vivacité Grill
 * Fonctions pour gérer les messages toast via session
 */

/**
 * Types de toasts disponibles :
 * - success (vert)
 * - error (rouge)
 * - warning (orange)
 * - info (bleu)
 */

/**
 * Ajoute un message toast à la session
 */
function addToast($type, $message, $title = '') {
    if (!isset($_SESSION['toasts'])) {
        $_SESSION['toasts'] = [];
    }
    
    $_SESSION['toasts'][] = [
        'type'    => $type,
        'message' => $message,
        'title'   => $title ?: getDefaultToastTitle($type)
    ];
}

/**
 * Ajoute plusieurs toasts d'un coup
 */
function addToasts(array $toasts) {
    foreach ($toasts as $toast) {
        addToast($toast['type'], $toast['message'], $toast['title'] ?? '');
    }
}

/**
 * Récupère les toasts de la session et les efface
 */
function getToasts() {
    $toasts = $_SESSION['toasts'] ?? [];
    unset($_SESSION['toasts']);
    return $toasts;
}

/**
 * Vérifie s'il y a des toasts en attente
 */
function hasToasts() {
    return !empty($_SESSION['toasts']);
}

/**
 * Titre par défaut selon le type
 */
function getDefaultToastTitle($type) {
    $titles = [
        'success' => 'Succès !',
        'error'   => 'Erreur !',
        'warning' => 'Attention !',
        'info'    => 'Information'
    ];
    return $titles[$type] ?? 'Notification';
}