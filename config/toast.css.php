<?php
/**
 * Styles CSS pour les toasts
 * À inclure dans le <head> des pages
 */
?>
<style>
    /* ===== CONTAINER DES TOASTS ===== */
    .toast-container {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 99999;
        display: flex;
        flex-direction: column;
        gap: 10px;
        pointer-events: none;
        max-width: 400px;
        width: 100%;
    }

    /* ===== TOAST INDIVIDUEL ===== */
    .toast {
        pointer-events: all;
        padding: 16px 20px;
        border-radius: 12px;
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 1px solid;
        box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        display: flex;
        align-items: flex-start;
        gap: 12px;
        min-width: 300px;
        animation: toastSlideIn 0.4s ease, toastSlideOut 0.3s ease 1s forwards;
        position: relative;
        overflow: hidden;
    }

    .toast::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 4px;
        border-radius: 4px 0 0 4px;
    }

    /* Animation d'entrée */
    @keyframes toastSlideIn {
        from {
            transform: translateX(120%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    /* Animation de sortie avec délai */
    @keyframes toastSlideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(120%);
            opacity: 0;
        }
    }

    /* ===== VARIANTES DE TOASTS ===== */
    .toast-success {
        background: rgba(40, 167, 69, 0.15);
        border-color: rgba(40, 167, 69, 0.3);
        color: #d4edda;
    }

    .toast-success::before {
        background: #28a745;
    }

    .toast-error {
        background: rgba(220, 53, 69, 0.15);
        border-color: rgba(220, 53, 69, 0.3);
        color: #f8d7da;
    }

    .toast-error::before {
        background: #dc3545;
    }

    .toast-warning {
        background: rgba(255, 193, 7, 0.15);
        border-color: rgba(255, 193, 7, 0.3);
        color: #fff3cd;
    }

    .toast-warning::before {
        background: #ffc107;
    }

    .toast-info {
        background: rgba(23, 162, 184, 0.15);
        border-color: rgba(23, 162, 184, 0.3);
        color: #d1ecf1;
    }

    .toast-info::before {
        background: #17a2b8;
    }

    /* Thème clair */
    body.light .toast-success {
        background: rgba(40, 167, 69, 0.1);
        color: #155724;
    }

    body.light .toast-error {
        background: rgba(220, 53, 69, 0.1);
        color: #721c24;
    }

    body.light .toast-warning {
        background: rgba(255, 193, 7, 0.1);
        color: #856404;
    }

    body.light .toast-info {
        background: rgba(23, 162, 184, 0.1);
        color: #0c5460;
    }

    /* ===== CONTENU DU TOAST ===== */
    .toast-icon {
        font-size: 1.3rem;
        flex-shrink: 0;
        margin-top: 2px;
    }

    .toast-content {
        flex: 1;
        min-width: 0;
    }

    .toast-title {
        font-weight: 700;
        font-size: 0.95rem;
        margin-bottom: 4px;
    }

    .toast-message {
        font-size: 0.88rem;
        opacity: 0.9;
        line-height: 1.4;
        word-wrap: break-word;
    }

    .toast-close {
        flex-shrink: 0;
        background: none;
        border: none;
        color: inherit;
        opacity: 0.6;
        cursor: pointer;
        padding: 0;
        font-size: 1.2rem;
        line-height: 1;
        transition: opacity 0.2s;
        margin-top: 2px;
    }

    .toast-close:hover {
        opacity: 1;
    }

    /* ===== BARRE DE PROGRESSION ===== */
    .toast-progress {
        position: absolute;
        bottom: 0;
        left: 4px;
        right: 0;
        height: 3px;
        background: rgba(255,255,255,0.1);
        border-radius: 0 0 3px 0;
    }

    .toast-progress-bar {
        height: 100%;
        border-radius: 0 0 3px 0;
        animation: progressShrink 4s linear forwards;
    }

    .toast-success .toast-progress-bar { background: rgba(40, 167, 69, 0.4); }
    .toast-error .toast-progress-bar { background: rgba(220, 53, 69, 0.4); }
    .toast-warning .toast-progress-bar { background: rgba(255, 193, 7, 0.4); }
    .toast-info .toast-progress-bar { background: rgba(23, 162, 184, 0.4); }

    @keyframes progressShrink {
        from { width: 100%; }
        to { width: 0%; }
    }

    /* ===== RESPONSIVE ===== */
    @media (max-width: 520px) {
        .toast-container {
            top: 10px;
            right: 10px;
            left: 10px;
            max-width: none;
        }

        .toast {
            min-width: auto;
            padding: 14px 16px;
        }

        .toast-icon {
            font-size: 1.1rem;
        }

        .toast-title {
            font-size: 0.9rem;
        }

        .toast-message {
            font-size: 0.82rem;
        }
    }
</style>