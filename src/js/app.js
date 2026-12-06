// Common frontend script: review modal (cards and badge) + "Read more"
// detection. Layout-specific behavior lives in slider.js (Swiper) and
// show-more.js (AJAX "Show more" of grid, masonry and list), loaded only for
// the layouts of the page.

document.addEventListener('DOMContentLoaded', function() {
    // Modal functionality for GMB Reviews
    initGMBReviewModal();

    // Check which reviews need "Read more" button
    checkTruncatedReviews();

    // The first pass runs before the cards have their final width (Swiper sizes
    // its slides after init) and before webfonts swap in: both change how many
    // lines the text wraps onto, so re-measure once the layout has settled.
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(checkTruncatedReviews);
    }
    window.addEventListener('load', checkTruncatedReviews);

    // Card width changes with the viewport (Swiper breakpoints, masonry columns)
    let resizeTimer = null;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(checkTruncatedReviews, 150);
    });
});

// Function to initialize review modal
function initGMBReviewModal() {
    const modal = document.getElementById('gmb-review-modal');
    const modalBody = modal ? modal.querySelector('.gmb-modal-body') : null;
    const closeBtn = modal ? modal.querySelector('.gmb-modal-close') : null;
    const overlay = modal ? modal.querySelector('.gmb-modal-overlay') : null;

    if (!modal || !modalBody) return;

    const dialog = modal.querySelector('[role="dialog"]') || modal;
    const focusableSelector = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

    // Element that opened the modal, focused again on close
    let opener = null;

    // Function to open modal, from a card's "Read more" or from a badge
    function openModal(trigger) {
        let content;

        if (trigger.hasAttribute('data-gmb-badge')) {
            // Badge: the reviews of the widget, rendered in an inert <template>
            const template = trigger.parentNode.querySelector('.gmb-badge-template');
            if (!template) return;
            content = template.content.cloneNode(true);
        } else {
            // The review is not rendered twice in the page: the modal shows a
            // copy of the card, with the full text and without the card-only controls
            const card = trigger.closest('.gmb-review-card');
            if (!card) return;
            content = card.cloneNode(true);
            content.classList.add('is-modal');
            content.querySelectorAll('.gmb-review-source, .gmb-read-more-btn').forEach(el => el.remove());
        }

        modal.classList.toggle('is-list', trigger.hasAttribute('data-gmb-badge'));
        modalBody.replaceChildren(content);
        modalBody.scrollTop = 0;

        // Badge window: "Show more" (show-more.js), not in the admin preview
        // whose settings are not saved yet
        const list = modalBody.querySelector('.gmb-badge-modal-list');
        if (list && typeof window.wgmbrInitShowMore === 'function' && !trigger.closest('[data-gmb-preview]')) {
            window.wgmbrInitShowMore(list, { inModal: true });
        }

        // Each widget has its own colors (CSS custom properties on its
        // container): the modal, outside of it, takes the same ones
        const container = trigger.closest('.gmb-reviews-container');
        modal.setAttribute('style', container ? (container.getAttribute('style') || '') : '');

        // Name the dialog after the review ("Review by …") for screen readers
        if (trigger.dataset.modalLabel) {
            dialog.setAttribute('aria-label', trigger.dataset.modalLabel);
        }

        opener = trigger;

        // Show modal
        modal.classList.add('is-active');
        document.body.style.overflow = 'hidden';

        // Move keyboard focus into the dialog
        if (closeBtn) {
            closeBtn.focus();
        } else {
            dialog.focus();
        }
    }

    // Function to close modal
    function closeModal() {
        if (!modal.classList.contains('is-active')) return;

        modal.classList.remove('is-active');
        document.body.style.overflow = '';

        // Give focus back to the "Read more" button that opened the modal
        if (opener && document.contains(opener)) {
            opener.focus();
        }
        opener = null;
    }

    // Keep Tab / Shift+Tab inside the open dialog (focus trap)
    function trapFocus(e) {
        const focusables = Array.from(dialog.querySelectorAll(focusableSelector))
            .filter(el => el.offsetParent !== null);

        if (focusables.length === 0) {
            e.preventDefault();
            dialog.focus();
            return;
        }

        const first = focusables[0];
        const last = focusables[focusables.length - 1];

        if (e.shiftKey && (document.activeElement === first || document.activeElement === dialog)) {
            e.preventDefault();
            last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
            e.preventDefault();
            first.focus();
        }
    }

    // Event delegation for "Read more" buttons and badges, so cards appended
    // later ("Show more", admin preview) work without rebinding
    document.addEventListener('click', function(e) {
        const button = e.target.closest('.gmb-read-more-btn, [data-gmb-badge]');
        if (!button) return;

        e.preventDefault();
        openModal(button);
    });

    // Event listener for close button
    if (closeBtn) {
        closeBtn.addEventListener('click', closeModal);
    }

    // Close modal by clicking overlay
    if (overlay) {
        overlay.addEventListener('click', closeModal);
    }

    // Keyboard: Escape closes, Tab stays inside the dialog
    document.addEventListener('keydown', function(e) {
        if (!modal.classList.contains('is-active')) return;

        if (e.key === 'Escape') {
            closeModal();
        } else if (e.key === 'Tab') {
            trapFocus(e);
        }
    });
}

// Function to check if text is truncated and show button if needed
function checkTruncatedReviews() {
    const reviewContents = document.querySelectorAll('.gmb-review-content');

    reviewContents.forEach(content => {
        const paragraph = content.querySelector('p');
        const button = content.querySelector('.gmb-read-more-btn');

        if (!paragraph || !button) return;

        // Check if text is truncated
        // By comparing scroll height with visible height (1px tolerance:
        // sub-pixel line heights can make both differ without any clamping)
        const isTruncated = paragraph.scrollHeight - paragraph.clientHeight > 1;

        // Toggle, not just add: a card truncated at one breakpoint may fit at
        // another, and this function runs again on every resize
        button.classList.toggle('is-visible', isTruncated);
    });
}

// Re-run truncation detection after new cards are appended (used by masonry.js)
window.wgmbrCheckTruncatedReviews = checkTruncatedReviews;
