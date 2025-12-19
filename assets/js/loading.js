/**
 * Loading Utilities for INES AMS
 * Provides functions to show/hide loading indicators
 */

const LoadingUtil = {
    /**
     * Show full-page loading overlay
     * @param {string} text - Optional custom loading text
     */
    show: function(text = 'Loading, please wait...') {
        const overlay = document.getElementById('loadingOverlay');
        if (overlay) {
            const loadingText = overlay.querySelector('.loading-text');
            if (loadingText) {
                loadingText.textContent = text;
            }
            overlay.classList.add('active');
        }
    },

    /**
     * Hide full-page loading overlay
     */
    hide: function() {
        const overlay = document.getElementById('loadingOverlay');
        if (overlay) {
            overlay.classList.remove('active');
        }
    },

    /**
     * Show button loading state
     * @param {HTMLElement} button - Button element
     */
    showButton: function(button) {
        if (button) {
            button.classList.add('loading');
            button.disabled = true;
            button.setAttribute('data-original-text', button.textContent);
        }
    },

    /**
     * Hide button loading state
     * @param {HTMLElement} button - Button element
     */
    hideButton: function(button) {
        if (button) {
            button.classList.remove('loading');
            button.disabled = false;
            const originalText = button.getAttribute('data-original-text');
            if (originalText) {
                button.textContent = originalText;
                button.removeAttribute('data-original-text');
            }
        }
    },

    /**
     * Show card loading state
     * @param {HTMLElement} card - Card element
     */
    showCard: function(card) {
        if (card) {
            card.classList.add('loading');
        }
    },

    /**
     * Hide card loading state
     * @param {HTMLElement} card - Card element
     */
    hideCard: function(card) {
        if (card) {
            card.classList.remove('loading');
        }
    },

    /**
     * Create inline loading spinner
     * @param {string} size - Spinner size (sm, md, lg)
     * @param {string} color - Spinner color class
     * @returns {HTMLElement} Spinner element
     */
    createSpinner: function(size = '', color = 'spinner-primary') {
        const spinner = document.createElement('div');
        spinner.className = `spinner ${size ? 'spinner-' + size : ''} ${color}`;
        return spinner;
    },

    /**
     * Create dots spinner
     * @returns {HTMLElement} Dots spinner element
     */
    createDots: function() {
        const container = document.createElement('div');
        container.className = 'spinner-dots';
        for (let i = 0; i < 3; i++) {
            const dot = document.createElement('div');
            dot.className = 'dot';
            container.appendChild(dot);
        }
        return container;
    },

    /**
     * Show inline loading
     * @param {HTMLElement} element - Container element
     * @param {string} text - Loading text
     */
    showInline: function(element, text = 'Loading...') {
        if (element) {
            const loading = document.createElement('div');
            loading.className = 'loading-inline';
            loading.innerHTML = `
                <div class="spinner spinner-sm"></div>
                <span>${text}</span>
            `;
            element.innerHTML = '';
            element.appendChild(loading);
        }
    },

    /**
     * Create skeleton placeholder
     * @param {string} type - Type of skeleton (text, title, avatar, card)
     * @returns {HTMLElement} Skeleton element
     */
    createSkeleton: function(type = 'text') {
        const skeleton = document.createElement('div');
        skeleton.className = `skeleton skeleton-${type}`;
        return skeleton;
    },

    /**
     * Show skeleton loader in container
     * @param {HTMLElement} container - Container element
     * @param {number} count - Number of skeleton items
     */
    showSkeleton: function(container, count = 3) {
        if (container) {
            container.innerHTML = '';
            for (let i = 0; i < count; i++) {
                const skeleton = this.createSkeleton('text');
                container.appendChild(skeleton);
            }
        }
    },

    /**
     * Wrap async function with loading overlay
     * @param {Function} asyncFn - Async function to execute
     * @param {string} loadingText - Loading text
     * @returns {Promise} Promise from async function
     */
    wrapAsync: async function(asyncFn, loadingText = 'Processing...') {
        this.show(loadingText);
        try {
            const result = await asyncFn();
            return result;
        } finally {
            this.hide();
        }
    },

    /**
     * Wrap button click with loading state
     * @param {HTMLElement} button - Button element
     * @param {Function} asyncFn - Async function to execute
     * @returns {Promise} Promise from async function
     */
    wrapButton: async function(button, asyncFn) {
        this.showButton(button);
        try {
            const result = await asyncFn();
            return result;
        } finally {
            this.hideButton(button);
        }
    }
};

/**
 * Auto-attach loading to forms
 */
document.addEventListener('DOMContentLoaded', function() {
    // Auto-show loading on form submit
    document.querySelectorAll('form[data-loading="true"]').forEach(form => {
        form.addEventListener('submit', function(e) {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                LoadingUtil.showButton(submitBtn);
            }
        });
    });

    // Auto-show loading on ajax buttons
    document.querySelectorAll('[data-loading-btn]').forEach(button => {
        button.addEventListener('click', function() {
            LoadingUtil.showButton(this);
        });
    });
});

/**
 * AJAX interceptor to show loading
 */
if (typeof fetch !== 'undefined') {
    const originalFetch = window.fetch;
    window.fetch = function(...args) {
        // Check if loading should be shown
        const showLoading = args[1] && args[1].showLoading !== false;
        
        if (showLoading) {
            LoadingUtil.show();
        }
        
        return originalFetch.apply(this, args)
            .finally(() => {
                if (showLoading) {
                    setTimeout(() => LoadingUtil.hide(), 300);
                }
            });
    };
}

// Export for use in modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = LoadingUtil;
}

// Make available globally
window.LoadingUtil = LoadingUtil;
