// "Show more" button of the grid, masonry and list layouts, and of the badge
// window (AJAX loading).
// The layouts themselves are pure CSS; this script only appends new cards on
// demand (the review modal copies the card itself, see app.js). Each widget
// of the page has its own instance.
//
// The next batch is prefetched in the background: an admin-ajax request pays
// the full WordPress bootstrap cost, so we pay it while the visitor reads the
// first cards instead of when they click — the click then feels instant.
// Only on intent, though (button close to the screen, hovered or focused):
// the request bypasses page caching, it must not run for every page view.

// options.inModal: the badge window, created by app.js each time it opens.
// The visitor opened it to read: prefetch right away, no observer or timer
// (they would keep running after the window closes).
function initShowMore(grid, options = {}) {
    const showMoreWrapper = grid.parentNode.querySelector('.gmb-show-more-wrapper');
    const showMoreBtn = showMoreWrapper ? showMoreWrapper.querySelector('.gmb-show-more-btn') : null;

    if (!showMoreBtn) return;
    const originalLabel = showMoreBtn.textContent;

    let nextBatch = null; // prefetched data, ready to append
    let pending = null;   // in-flight prefetch promise

    function requestBatch() {
        // IDs of the reviews already displayed, so the server excludes them
        // (works for both "recent" and "random" orders, no duplicates)
        const shownIds = Array.from(grid.querySelectorAll('.gmb-review-item[data-post-id]'))
            .map(item => item.getAttribute('data-post-id'));

        // The server reads the filters from the saved widget; the shortcode
        // attributes (limit, category…) are sent back as they were written
        const formData = new FormData();
        formData.append('action', 'wgmbr_load_more_reviews');
        formData.append('widget', grid.dataset.widget || '0');
        let atts = {};
        try {
            atts = JSON.parse(grid.dataset.atts || '{}');
        } catch (e) { /* no attributes */ }
        Object.keys(atts).forEach(key => formData.append('atts[' + key + ']', atts[key]));
        // Signature of these attributes, checked by the server
        formData.append('sig', grid.dataset.sig || '');
        shownIds.forEach(id => formData.append('exclude[]', id));

        return fetch(wgmbrFront.ajaxUrl, {
            method: 'POST',
            body: formData
        })
            .then(response => {
                if (!response.ok) {
                    throw new Error('HTTP error ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                if (!data.success) {
                    throw new Error((data.data && data.data.message) || 'Unknown error');
                }
                return data.data;
            });
    }

    function prefetch() {
        if (nextBatch || pending) return;

        pending = requestBatch()
            .then(data => { nextBatch = data; })
            .catch(() => { /* silent: the click falls back to a live request */ })
            .finally(() => { pending = null; });
    }

    function append(data) {
        let firstNewItem = null;

        if (data.html) {
            const previousCount = grid.children.length;
            grid.insertAdjacentHTML('beforeend', data.html);

            // Staggered entrance animation on the appended cards only
            const newItems = Array.from(grid.children).slice(previousCount);
            newItems.forEach((item, i) => {
                item.style.animationDelay = (i * 60) + 'ms';
                item.classList.add('is-appearing');
            });
            firstNewItem = newItems[0] || null;
        }

        // Show "Read more" buttons on newly added truncated cards
        if (typeof window.wgmbrCheckTruncatedReviews === 'function') {
            window.wgmbrCheckTruncatedReviews();
        }

        if (data.has_more) {
            showMoreBtn.removeAttribute('aria-busy');
            showMoreBtn.textContent = originalLabel;
            // Warm up the following batch right away
            prefetch();
        } else if (showMoreWrapper) {
            showMoreWrapper.remove();
        }

        // Keyboard and screen reader users continue reading from the first new
        // review (the button may just have been removed, which would drop focus)
        if (firstNewItem) {
            firstNewItem.setAttribute('tabindex', '-1');
            firstNewItem.focus({ preventScroll: true });
        }
    }

    function fail() {
        showMoreBtn.removeAttribute('aria-busy');
        showMoreBtn.textContent = (window.wgmbrFront && wgmbrFront.i18n.error) || originalLabel;

        setTimeout(() => {
            showMoreBtn.textContent = originalLabel;
        }, 3000);
    }

    showMoreBtn.addEventListener('click', function() {
        // Ignore clicks while a batch is loading
        if (showMoreBtn.getAttribute('aria-busy') === 'true') return;

        // Instant path: the batch is already prefetched
        if (nextBatch) {
            const data = nextBatch;
            nextBatch = null;
            append(data);
            return;
        }

        // aria-busy instead of disabled: a disabled button loses keyboard focus
        showMoreBtn.setAttribute('aria-busy', 'true');
        showMoreBtn.textContent = (window.wgmbrFront && wgmbrFront.i18n.loading) || 'Loading...';

        // If a prefetch is in flight, wait for it instead of doubling the request
        const source = pending
            ? pending.then(() => {
                if (nextBatch) {
                    const data = nextBatch;
                    nextBatch = null;
                    return data;
                }
                return requestBatch();
            })
            : requestBatch();

        source.then(append).catch(fail);
    });

    if (options.inModal) {
        prefetch();
        return;
    }

    // Prefetch on intent — whichever comes first: the button about to enter
    // the screen, the pointer over it, or keyboard focus on it. prefetch() is
    // idempotent, so several triggers can't double the request.
    showMoreBtn.addEventListener('pointerenter', prefetch, { once: true });
    showMoreBtn.addEventListener('focus', prefetch, { once: true });

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(function(entries) {
            if (entries.some(entry => entry.isIntersecting)) {
                observer.disconnect();
                prefetch();
            }
        }, { rootMargin: '300px 0px' });

        observer.observe(showMoreBtn);
    }
}

// Used by app.js for the badge window
window.wgmbrInitShowMore = initShowMore;

document.addEventListener('DOMContentLoaded', function() {
    // Not in the admin preview: its settings are not saved yet
    document.querySelectorAll('.gmb-reviews-items').forEach(function(grid) {
        if (!grid.closest('[data-gmb-preview]')) {
            initShowMore(grid);
        }
    });
});
