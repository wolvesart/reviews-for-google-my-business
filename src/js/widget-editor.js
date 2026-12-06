// Widget editor (Widgets tab, ?widget=N): tabs, fields, live preview, save.
// The preview is the real widget, rendered by the server with the unsaved
// settings (wgmbr_preview_widget); colors and radius update instantly
// through the CSS variables of the widget.

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('gmb-widget-form');
    if (!form || !window.wgmbrEditor) return;

    const i18n = wgmbrEditor.i18n;
    const frame = form.querySelector('[data-gmb-preview]');
    const status = form.querySelector('.gmb-save-status');
    const saveBtn = form.querySelector('.gmb-save-btn');
    const saveLabel = saveBtn.querySelector('.gmb-btn-label');
    const saveText = saveLabel.textContent;
    let saveTimer = null;
    let saving = false;
    let dirty = false;
    let changes = 0; // a change made while saving keeps the widget unsaved

    // Style settings applied without a new render
    const cssVars = {
        color_star: '--gmb-color-star',
        color_card_bg: '--gmb-color-card-bg',
        color_text_primary: '--gmb-color-text-primary',
        color_text_resume: '--gmb-color-text-resume',
        color_accent: '--gmb-color-accent',
        color_show_more: '--gmb-color-show-more',
        radius: '--gmb-radius-card'
    };

    const isHex = value => /^#[0-9A-F]{6}$/i.test(value);

    // ------------------------------------------------------------------
    // Tabs (Content / Layout / Style), WAI-ARIA tabs pattern
    // ------------------------------------------------------------------

    const tabs = Array.from(form.querySelectorAll('[role="tab"]'));

    function selectTab(tab, focus) {
        tabs.forEach(t => {
            const selected = t === tab;
            t.setAttribute('aria-selected', selected ? 'true' : 'false');
            t.tabIndex = selected ? 0 : -1;
            document.getElementById(t.getAttribute('aria-controls')).hidden = !selected;
        });
        if (focus) tab.focus();
    }

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => selectTab(tab, false));
        tab.addEventListener('keydown', e => {
            let next = null;
            if (e.key === 'ArrowRight') next = tabs[(index + 1) % tabs.length];
            if (e.key === 'ArrowLeft') next = tabs[(index - 1 + tabs.length) % tabs.length];
            if (e.key === 'Home') next = tabs[0];
            if (e.key === 'End') next = tabs[tabs.length - 1];
            if (next) {
                e.preventDefault();
                selectTab(next, true);
            }
        });
    });

    // ------------------------------------------------------------------
    // Fields
    // ------------------------------------------------------------------

    // Fields that depend on other settings (data-gmb-rule), beyond the layout
    const fieldRules = {
        // The "Show more" button: grid, masonry, list, and the badge window
        'show-more': s => ['grid', 'masonry', 'list'].includes(s.layout)
            || (s.layout === 'badge' && s.badgeClick === 'modal'),
        // The overall rating: always in the badge, elsewhere with the summary
        'summary-text': s => s.layout === 'badge' || s.showSummary,
        // The logo in front of the summary (the badge has its own logo option)
        'summary-logo': s => s.layout !== 'badge' && s.showSummary
    };

    // Layout-specific options
    function updateLayoutFields() {
        const checked = form.querySelector('input[name="settings[layout]"]:checked');
        const badgeClick = form.querySelector('[name="settings[badge_click]"]');
        const showSummary = form.querySelector('input[type="checkbox"][name="settings[show_summary]"]');
        const state = {
            layout: checked ? checked.value : 'grid',
            badgeClick: badgeClick ? badgeClick.value : 'modal',
            showSummary: showSummary ? showSummary.checked : true
        };

        form.querySelectorAll('[data-gmb-layouts]').forEach(el => {
            el.hidden = !el.dataset.gmbLayouts.split(' ').includes(state.layout);
        });
        form.querySelectorAll('[data-gmb-rule]').forEach(el => {
            const rule = fieldRules[el.dataset.gmbRule];
            el.hidden = rule ? !rule(state) : false;
        });
    }
    updateLayoutFields();

    // "All categories" = no category ticked
    const allCategories = form.querySelector('[data-gmb-all-categories]');
    const categoryBoxes = Array.from(form.querySelectorAll('input[name="settings[categories][]"]'));

    function syncAllCategories(changed) {
        if (!allCategories) return;
        if (changed === allCategories) {
            if (allCategories.checked) {
                categoryBoxes.forEach(box => { box.checked = false; });
            } else if (!categoryBoxes.length) {
                allCategories.checked = true;
            }
        } else {
            allCategories.checked = !categoryBoxes.some(box => box.checked);
        }
    }

    // Color fields: [swatch] #HEX. The swatch opens the native picker, the
    // hex stays editable; the text field is the one that is posted
    form.querySelectorAll('[data-gmb-color]').forEach(pill => {
        const picker = pill.querySelector('input[type="color"]');
        const hex = pill.querySelector('input[type="text"]');

        pill.addEventListener('click', e => {
            if (e.target === pill) picker.click();
        });

        picker.addEventListener('input', () => {
            hex.value = picker.value.toUpperCase();
            hex.dispatchEvent(new Event('input', { bubbles: true }));
        });

        hex.addEventListener('input', () => {
            let value = hex.value.trim().toUpperCase();
            if (value && value[0] !== '#') value = '#' + value;
            const valid = isHex(value);
            if (valid) picker.value = value.toLowerCase();
            pill.classList.toggle('is-invalid', !valid && value.length >= 7);
            hex.setAttribute('aria-invalid', !valid && value.length >= 7 ? 'true' : 'false');
        });

        hex.addEventListener('blur', () => {
            hex.value = hex.value.trim().toUpperCase();
            if (hex.value && hex.value[0] !== '#') hex.value = '#' + hex.value;
            if (!isHex(hex.value)) {
                hex.value = picker.value.toUpperCase();
                pill.classList.remove('is-invalid');
                hex.setAttribute('aria-invalid', 'false');
            }
        });
    });

    // "Reset the style": default colors and radius
    const resetBtn = form.querySelector('[data-gmb-reset-style]');
    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            form.querySelectorAll('[data-gmb-color]').forEach(pill => {
                const hex = pill.querySelector('input[type="text"]');
                hex.value = pill.dataset.default;
                pill.querySelector('input[type="color"]').value = pill.dataset.default.toLowerCase();
                pill.classList.remove('is-invalid');
                applyStyle(hex);
            });
            const radius = form.querySelector('[name="settings[radius]"]');
            radius.value = radius.dataset.default;
            applyStyle(radius);
            markDirty();
        });
    }

    // ------------------------------------------------------------------
    // Live preview
    // ------------------------------------------------------------------

    function settingKey(field) {
        const match = field.name && field.name.match(/^settings\[([a-z_]+)\]/);
        return match ? match[1] : null;
    }

    // Colors and radius: CSS variables of the previewed widget (the modal
    // takes them over when it opens)
    function applyStyle(field) {
        const key = settingKey(field);
        const container = frame && frame.querySelector('.gmb-reviews-container');
        if (!container || !cssVars[key]) return;

        if (key === 'radius') {
            const radius = parseInt(field.value, 10);
            if (!isNaN(radius) && radius >= 0 && radius <= 100) {
                container.style.setProperty(cssVars[key], radius + 'px');
            }
        } else if (isHex(field.value)) {
            container.style.setProperty(cssVars[key], field.value);
        }
    }

    let renderTimer = null;
    let renderRequest = 0;

    function renderPreview() {
        if (!frame) return;
        const request = ++renderRequest;
        const data = new FormData(form);
        data.append('action', 'wgmbr_preview_widget');
        data.append('nonce', wgmbrEditor.nonce);
        data.append('widget_id', form.dataset.widgetId);

        frame.setAttribute('aria-busy', 'true');
        frame.classList.add('is-loading');

        fetch(wgmbrEditor.ajaxUrl, { method: 'POST', body: data, credentials: 'same-origin' })
            .then(response => response.json())
            .then(result => {
                // An older request finishing late must not replace a newer one
                if (request !== renderRequest) return;
                if (!result.success) throw new Error();

                frame.innerHTML = result.data.html;
                if (typeof window.wgmbrInitSliders === 'function') {
                    window.wgmbrInitSliders(frame);
                }
                if (typeof window.wgmbrCheckTruncatedReviews === 'function') {
                    requestAnimationFrame(window.wgmbrCheckTruncatedReviews);
                }
            })
            .catch(() => {
                if (request === renderRequest) status.textContent = i18n.previewError;
            })
            .finally(() => {
                if (request !== renderRequest) return;
                frame.setAttribute('aria-busy', 'false');
                frame.classList.remove('is-loading');
            });
    }

    function scheduleRender(delay) {
        clearTimeout(renderTimer);
        renderTimer = setTimeout(renderPreview, delay);
    }

    // Save button greyed out as long as nothing changed
    function markDirty() {
        dirty = true;
        changes++;
        if (!saving && !saveBtn.classList.contains('is-saved')) {
            saveBtn.disabled = false;
        }
    }

    // The state of the save is shown in the button (like the Copy button),
    // and announced to screen readers by the hidden status next to it
    function setSaveState(state, message) {
        clearTimeout(saveTimer);
        // Keep the width: a different label must not move the bar
        if (!saveBtn.style.minWidth) {
            saveBtn.style.minWidth = saveBtn.offsetWidth + 'px';
        }
        saveBtn.classList.toggle('is-saved', state === 'saved');
        saveBtn.classList.toggle('is-save-error', state === 'error');
        // While saving, the button keeps its color (no disabled attribute):
        // the submit handler ignores a second click
        saving = state === 'saving';
        saveBtn.disabled = state === 'idle' && !dirty;
        saveLabel.textContent = state === 'saving' ? i18n.saving
            : state === 'saved' ? i18n.saved
            : state === 'error' ? i18n.notSaved
            : saveText;
        status.textContent = message || (state === 'idle' ? '' : saveLabel.textContent);

        if (state === 'saved' || state === 'error') {
            saveTimer = setTimeout(() => setSaveState('idle'), state === 'saved' ? 2000 : 4000);
        }
    }

    function onFieldChange(e) {
        const field = e.target;
        if (!field.name || field.name === 'gmb_preview_device') return;

        if (field.name === 'settings[categories][]' || field.hasAttribute('data-gmb-all-categories')) {
            syncAllCategories(field);
        }
        if (['settings[layout]', 'settings[badge_click]', 'settings[show_summary]'].includes(field.name)) {
            updateLayoutFields();
        }

        markDirty();

        const key = settingKey(field);
        if (key && cssVars[key]) {
            applyStyle(field);
            return;
        }
        if (field.name === 'name') return;

        // Number fields: wait for the typing to stop
        scheduleRender(field.type === 'number' ? 400 : 0);
    }

    form.addEventListener('input', onFieldChange);
    form.addEventListener('change', e => {
        // Checkboxes and radios: "input" already handled them in every
        // browser, selects too
        if (e.target.type === 'number') onFieldChange(e);
    });

    // The "All categories" box has no name: handle it here
    if (allCategories) {
        allCategories.addEventListener('input', () => {
            syncAllCategories(allCategories);
            markDirty();
            scheduleRender(0);
        });
    }

    // Desktop / mobile preview
    form.querySelectorAll('input[name="gmb_preview_device"]').forEach(radio => {
        radio.addEventListener('change', () => {
            const canvas = form.querySelector('.gmb-editor-canvas');
            if (!canvas) return;
            // The white canvas takes the width of a phone, not only the widget
            canvas.classList.toggle('is-mobile', radio.value === 'mobile' && radio.checked);
            // Swiper measures again on resize; the clamped texts too
            window.dispatchEvent(new Event('resize'));
        });
    });

    // ------------------------------------------------------------------
    // Save
    // ------------------------------------------------------------------

    form.addEventListener('submit', e => {
        e.preventDefault();
        if (saving || !dirty) return;
        const sentChanges = changes;

        const data = new FormData(form);
        data.append('action', 'wgmbr_save_widget');
        data.append('nonce', wgmbrEditor.nonce);
        data.append('widget_id', form.dataset.widgetId);

        setSaveState('saving');

        fetch(wgmbrEditor.ajaxUrl, { method: 'POST', body: data, credentials: 'same-origin' })
            .then(response => response.json())
            .then(result => {
                if (!result.success) throw new Error(result.data && result.data.message);
                dirty = changes !== sentChanges;
                setSaveState('saved');
            })
            .catch(error => {
                setSaveState('error', (error && error.message) || i18n.error);
            });
    });

    // Leaving with unsaved changes: the browser asks for confirmation
    window.addEventListener('beforeunload', e => {
        if (!dirty) return;
        e.preventDefault();
        e.returnValue = '';
    });
});
