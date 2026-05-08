/**
 * Système de Toasts pour Vivacité Grill
 * Gère l'affichage des notifications toast
 */

class ToastManager {
    constructor() {
        this.container = null;
        this.defaultDuration = 5000; // 5 secondes
        this.init();
    }

    init() {
        // Créer le conteneur de toasts
        this.container = document.createElement('div');
        this.container.className = 'toast-container';
        this.container.id = 'toastContainer';
        document.body.appendChild(this.container);

        // Afficher les toasts existants (PHP)
        this.showExistingToasts();
    }

    /**
     * Affiche les toasts stockés dans les data attributes
     */
    showExistingToasts() {
        const toastData = document.getElementById('toastData');
        if (!toastData) return;

        const toasts = JSON.parse(toastData.textContent || '[]');
        toasts.forEach(toast => {
            this.show(toast.type, toast.message, toast.title);
        });

        // Nettoyer
        toastData.remove();
    }

    /**
     * Affiche un toast
     */
    show(type = 'info', message = '', title = '') {
        const icons = {
            success: 'fas fa-check-circle',
            error: 'fas fa-times-circle',
            warning: 'fas fa-exclamation-triangle',
            info: 'fas fa-info-circle'
        };

        const defaultTitles = {
            success: 'Succès !',
            error: 'Erreur !',
            warning: 'Attention !',
            info: 'Information'
        };

        const icon = icons[type] || icons.info;
        const toastTitle = title || defaultTitles[type] || 'Notification';

        // Créer l'élément toast
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <div class="toast-icon">
                <i class="${icon}"></i>
            </div>
            <div class="toast-content">
                <div class="toast-title">${this.escapeHtml(toastTitle)}</div>
                <div class="toast-message">${this.escapeHtml(message)}</div>
            </div>
            <button class="toast-close" onclick="this.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
            <div class="toast-progress">
                <div class="toast-progress-bar"></div>
            </div>
        `;

        // Ajouter au conteneur
        this.container.appendChild(toast);

        // Animation de sortie automatique
        setTimeout(() => {
            if (toast.parentElement) {
                toast.style.animation = 'toastSlideOut 0.3s ease forwards';
                setTimeout(() => {
                    if (toast.parentElement) {
                        toast.remove();
                    }
                }, 300);
            }
        }, this.defaultDuration);
    }

    /**
     * Méthodes rapides pour chaque type
     */
    success(message, title = '') {
        this.show('success', message, title);
    }

    error(message, title = '') {
        this.show('error', message, title);
    }

    warning(message, title = '') {
        this.show('warning', message, title);
    }

    info(message, title = '') {
        this.show('info', message, title);
    }

    /**
     * Échappe les caractères HTML
     */
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
}

// Initialiser le gestionnaire de toasts au chargement
const toastManager = new ToastManager();

// Rendre disponible globalement
window.showToast = (type, message, title) => toastManager.show(type, message, title);
window.toast = {
    success: (msg, title) => toastManager.success(msg, title),
    error: (msg, title) => toastManager.error(msg, title),
    warning: (msg, title) => toastManager.warning(msg, title),
    info: (msg, title) => toastManager.info(msg, title)
};