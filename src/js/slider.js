// Slider layout script — bundles Swiper.
// Loaded only when the "Slider" layout is active (see wgmbr_enqueue_frontend_scripts).

// Import Swiper and modules (using require for compatibility)
const Swiper = require('swiper').default;
const { Navigation, Pagination, A11y } = require('swiper/modules');

// Translated screen reader messages (wp_localize_script → wgmbrSlider)
const sliderI18n = (window.wgmbrSlider && window.wgmbrSlider.i18n) || {};

// Visitors who asked their system to reduce motion get instant slide changes
const prefersReducedMotion = window.matchMedia
    && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// Ask app.js to re-evaluate which reviews need a "Read more" button.
// Deferred to the next frame so the browser has applied Swiper's new slide
// widths before we measure the clamped paragraphs.
function recheckTruncation() {
    if (typeof window.wgmbrCheckTruncatedReviews !== 'function') return;

    requestAnimationFrame(function() {
        window.wgmbrCheckTruncatedReviews();
    });
}

// Initialize one slider (a page can hold several slider widgets; the admin
// preview calls window.wgmbrInitSliders() after each render)
function initSlider(reviewsSwiper) {
    if (reviewsSwiper.swiper || reviewsSwiper.dataset.gmbSlider) return;
    reviewsSwiper.dataset.gmbSlider = '1';

    const wrapper = reviewsSwiper.closest('.gmb-reviews-swiper-wrapper');
    const slideCount = reviewsSwiper.querySelectorAll('.swiper-slide').length;
    const prevEl = wrapper ? wrapper.querySelector('.gmb-swiper-button-prev') : null;
    const nextEl = wrapper ? wrapper.querySelector('.gmb-swiper-button-next') : null;
    const paginationEl = wrapper ? wrapper.querySelector('.gmb-swiper-pagination') : null;

    if (wrapper) {
        wrapper.setAttribute('data-slide-count', slideCount);
    }

    // 0 or 1 review: no slider
    if (slideCount < 2) {
        if (wrapper) {
            wrapper.classList.add('gmb-static-layout');
        }
        [prevEl, nextEl, paginationEl].forEach(el => { if (el) el.style.display = 'none'; });
        return;
    }

    // Columns of the widget, never more than the reviews. Breakpoints follow
    // the width of the widget itself, not of the window: a slider in a narrow
    // column (or in the mobile preview of the admin) gets fewer columns.
    const columns = Math.min(parseInt(reviewsSwiper.dataset.columns, 10) || 3, slideCount);
    const columnsMobile = Math.min(parseInt(reviewsSwiper.dataset.columnsMobile, 10) || 1, columns);
    const columnsTablet = Math.max(columnsMobile, Math.min(2, columns));

    new Swiper(reviewsSwiper, {
        modules: [Navigation, Pagination, A11y],

        // Screen readers: live announcement of the visible review, labelled
        // slides ("Review 2 of 8") and pagination dots ("Go to review 2")
        a11y: {
            enabled: true,
            containerRoleDescriptionMessage: sliderI18n.carousel || 'carousel',
            itemRoleDescriptionMessage: sliderI18n.slide || 'review',
            slideLabelMessage: sliderI18n.slideLabel || 'Review {{index}} of {{slidesLength}}',
            paginationBulletMessage: sliderI18n.bullet || 'Go to review {{index}}',
            prevSlideMessage: sliderI18n.prev || 'Previous review',
            nextSlideMessage: sliderI18n.next || 'Next review',
            firstSlideMessage: sliderI18n.first || 'This is the first review',
            lastSlideMessage: sliderI18n.last || 'This is the last review',
        },

        slidesPerView: columnsMobile,
        spaceBetween: 24,
        slidesPerGroup: 1,

        breakpointsBase: 'container',
        breakpoints: {
            600: { slidesPerView: columnsTablet, spaceBetween: 24 },
            900: { slidesPerView: columns, spaceBetween: 32 },
        },

        navigation: { nextEl: nextEl, prevEl: prevEl },

        pagination: {
            el: paginationEl,
            clickable: true,
            dynamicBullets: true,
            type: 'bullets',
        },
        on: {
            // Swiper only gives the slides their real width once it has run:
            // app.js measured the cards full-width, so a review clamped at
            // 1/3 width was seen as untruncated and kept its button hidden.
            // Re-measure whenever the slide width can have changed.
            init: recheckTruncation,
            resize: recheckTruncation,
            breakpoint: recheckTruncation,

            // Swiper sizes the dynamic-bullets container for
            // dynamicMainBullets + 4 (= 5) bullets and slides the strip to
            // center the active one: with fewer bullets this leaves the
            // strip off-center and clips edge bullets in half. In that case
            // show all bullets, centered, keeping the dynamic size classes.
            paginationUpdate(swiper) {
                const bullets = swiper.pagination ? swiper.pagination.bullets : null;
                if (!bullets || bullets.length === 0 || bullets.length >= 5) {
                    return; // native dynamic layout is correct from 5 bullets up
                }

                const style = window.getComputedStyle(bullets[0]);
                const bulletSize = bullets[0].offsetWidth
                    + parseFloat(style.marginLeft)
                    + parseFloat(style.marginRight);

                const paginationEls = Array.isArray(swiper.pagination.el)
                    ? swiper.pagination.el
                    : [swiper.pagination.el];
                paginationEls.forEach(el => {
                    el.style.width = (bulletSize * bullets.length) + 'px';
                });
                bullets.forEach(bullet => {
                    bullet.style.left = '0px';
                });
            },
        },

        // Loop for seamless cycling
        loop: false,

        // Lock navigation/pagination (swiper-button-lock / swiper-pagination-lock)
        // when all slides fit in the view, e.g. 3 reviews at 3 slidesPerView
        watchOverflow: true,

        // Autoplay disabled
        autoplay: false,

        // Improve touch performance on mobile
        touchRatio: 1,
        touchAngle: 45,
        simulateTouch: true,
        shortSwipes: true,
        longSwipesRatio: 0.5,
        longSwipesMs: 300,

        // Hardware acceleration
        speed: prefersReducedMotion ? 0 : 300,
        observer: true,
        observeParents: true,
    });
}

window.wgmbrInitSliders = function(root) {
    (root || document).querySelectorAll('.gmb-reviews-swiper').forEach(initSlider);
};

document.addEventListener('DOMContentLoaded', function() {
    window.wgmbrInitSliders(document);
});
