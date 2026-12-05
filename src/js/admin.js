// ============================================================================
// TAB MANAGEMENT
// ============================================================================

document.addEventListener('DOMContentLoaded', function() {
    const tabButtons = document.querySelectorAll('.gmb-tab-button');
    const tabContents = document.querySelectorAll('.gmb-tab-content');

    // Function to activate a specific tab. The name can also be the id of an
    // element inside a tab (e.g. #wgmbr-auto-sync): its tab is opened and the
    // element scrolled into view
    function activateTab(tabName) {
        if (!tabName) return;

        if (!document.querySelector(`[data-tab-content="${tabName}"]`)) {
            const target = document.getElementById(tabName);
            const parentTab = target ? target.closest('[data-tab-content]') : null;
            if (!parentTab) return; // unknown hash: keep the current tab

            showTab(parentTab.dataset.tabContent);
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });

            // Keyboard and screen reader users land on the targeted card
            if (!target.hasAttribute('tabindex')) {
                target.setAttribute('tabindex', '-1');
            }
            target.focus({ preventScroll: true });
            return;
        }

        showTab(tabName);

        // Update URL hash
        window.location.hash = tabName;
    }

    function showTab(tabName) {
        // Remove active class from all buttons and contents
        tabButtons.forEach(btn => btn.classList.remove('active'));
        tabContents.forEach(content => content.classList.remove('active'));

        // Add active class to the target button
        const targetButton = document.querySelector(`[data-tab="${tabName}"]`);
        if (targetButton) {
            targetButton.classList.add('active');
        }

        // Show the corresponding content
        const targetContent = document.querySelector(`[data-tab-content="${tabName}"]`);
        if (targetContent) {
            targetContent.classList.add('active');
        }
    }

    // Check if there's a hash in the URL
    let activeTab = window.location.hash.substring(1); // Remove the #

    // Fallback to query parameter for backward compatibility
    if (!activeTab) {
        const urlParams = new URLSearchParams(window.location.search);
        activeTab = urlParams.get('tab');
    }

    // Activate the tab if found
    if (activeTab) {
        activateTab(activeTab);
    }

    // Handle tab button clicks
    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetTab = this.dataset.tab;
            activateTab(targetTab);
        });
    });

    // In-page links ("#configuration", "#wgmbr-card-credentials"…) are handled
    // on click: relying on hashchange alone fails when the URL already ends
    // with the same hash (no event fires, the tab never switches)
    document.addEventListener('click', function(e) {
        const link = e.target.closest('.gmb-wrap a[href^="#"]');
        if (!link) return;

        const name = link.getAttribute('href').substring(1);
        if (!name) return;

        const isTab = document.querySelector(`[data-tab-content="${name}"]`);
        const target = document.getElementById(name);
        if (!isTab && !(target && target.closest('[data-tab-content]'))) return;

        e.preventDefault();
        if (window.location.hash !== '#' + name) {
            history.pushState(null, '', '#' + name);
        }
        activateTab(name);
    });

    // Handle hash changes (browser back/forward)
    window.addEventListener('hashchange', function() {
        const hash = window.location.hash.substring(1);
        if (hash) {
            activateTab(hash);
        }
    });
});

// ============================================================================
// FONCTIONS AJAX
// ============================================================================

window.refreshLocations = function() {
    const button = event.target;
    const originalText = button.textContent;
    button.disabled = true;
    button.textContent = wgmbrAdmin.i18n.loading;

    const formData = new FormData();
    formData.append('action', 'wgmbr_refresh_locations');
    formData.append('nonce', wgmbrAdmin.nonce);

    fetch(wgmbrAdmin.ajaxUrl, {
        method: 'POST',
        body: formData
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.location.href = wgmbrAdmin.settingsUrl + '&status=success&auto_fetch=1';
            } else {
                alert(wgmbrAdmin.i18n.errorFetchingLocations + ' ' + (data.data?.message || wgmbrAdmin.i18n.unknownError));
                button.disabled = false;
                button.textContent = originalText;
            }
        })
        .catch(error => {
            alert(wgmbrAdmin.i18n.networkError + ' ' + error.message);
            button.disabled = false;
            button.textContent = originalText;
        });
}

window.clearGMBCache = function() {
    document.getElementById('gmb-test-result').innerHTML = '<p>' + wgmbrAdmin.i18n.resetting + '</p>';

    const formData = new FormData();
    formData.append('action', 'wgmbr_clear_cache');
    formData.append('nonce', wgmbrAdmin.nonce);

    fetch(wgmbrAdmin.ajaxUrl, {
        method: 'POST',
        body: formData
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const message = data.data && data.data.message
                    ? data.data.message
                    : wgmbrAdmin.i18n.resetSuccess;
                document.getElementById('gmb-test-result').innerHTML =
                    '<div class="gmb-notice success"><p>' + message + '</p></div>';
            } else {
                document.getElementById('gmb-test-result').innerHTML =
                    '<div class="gmb-notice error"><p>' + wgmbrAdmin.i18n.errorResettingReviews + '</p></div>';
            }
        });
}

window.testGMBConnection = function() {
    const result = document.getElementById('gmb-test-result');
    result.innerHTML = '<p>' + wgmbrAdmin.i18n.loading + '</p>';

    const formData = new FormData();
    formData.append('action', 'wgmbr_test_connection');
    formData.append('nonce', wgmbrAdmin.nonce);

    fetch(wgmbrAdmin.ajaxUrl, {
        method: 'POST',
        body: formData
    })
        .then(response => response.json())
        .then(data => {
            const payload = data.data || {};
            const notice = document.createElement('div');
            const text = document.createElement('p');
            notice.appendChild(text);

            if (data.success) {
                notice.className = 'gmb-notice success';
                text.textContent = wgmbrAdmin.i18n.connectionSuccessful + ' ' + payload.count + ' ' + wgmbrAdmin.i18n.reviewsFetched;
            } else {
                // Messages may quote Google's answer: always inserted as text
                notice.className = 'gmb-notice error';
                text.textContent = wgmbrAdmin.i18n.error + ' ' + (payload.message || wgmbrAdmin.i18n.unknownError);

                if (payload.response) {
                    const details = document.createElement('details');
                    const summary = document.createElement('summary');
                    const pre = document.createElement('pre');
                    summary.textContent = wgmbrAdmin.i18n.technicalDetails;
                    pre.className = 'gmb-debug-response';
                    pre.textContent = JSON.stringify(payload.response, null, 2);
                    details.append(summary, pre);
                    notice.appendChild(details);
                }
            }

            result.replaceChildren(notice);

            if (payload.checklist) {
                replaceSetupChecklists(payload.checklist);
            }
            if (payload.doc) {
                replaceDocStatuses(payload.doc);
            }
        })
        .catch(error => {
            result.textContent = wgmbrAdmin.i18n.networkError + ' ' + error.message;
        });
}

// ============================================================================
// SETUP CHECKLIST & AI PROMPT
// ============================================================================

// The checklist is shown in the Configuration tab
function replaceSetupChecklists(html) {
    document.querySelectorAll('.gmb-setup-checklist').forEach(list => {
        list.outerHTML = html;
    });
}

// Status of the Documentation steps (pill in the title + detail under it),
// keyed by step number
function replaceDocStatuses(statuses) {
    Object.keys(statuses).forEach(number => {
        const pill = document.querySelector(`[data-gmb-doc-pill="${number}"]`);
        const detail = document.querySelector(`[data-gmb-doc-detail="${number}"]`);
        if (pill) {
            pill.outerHTML = statuses[number].pill;
        }
        if (detail) {
            detail.outerHTML = statuses[number].detail;
        }
    });
}

document.addEventListener('click', function(e) {
    // "Check again with Google"
    const recheck = e.target.closest('.gmb-setup-recheck');
    if (recheck) {
        recheck.disabled = true;
        recheck.textContent = wgmbrAdmin.i18n.checking;

        const formData = new FormData();
        formData.append('action', 'wgmbr_check_setup');
        formData.append('nonce', wgmbrAdmin.nonce);
        formData.append('check', '1');

        fetch(wgmbrAdmin.ajaxUrl, { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.data.html) {
                    replaceSetupChecklists(data.data.html);
                    if (data.data.doc) {
                        replaceDocStatuses(data.data.doc);
                    }
                    const first = document.querySelector('.gmb-setup-recheck');
                    if (first) first.focus();
                } else {
                    throw new Error(data.data && data.data.message ? data.data.message : wgmbrAdmin.i18n.unknownError);
                }
            })
            .catch(error => {
                recheck.disabled = false;
                recheck.textContent = wgmbrAdmin.i18n.networkError + ' ' + error.message;
            });
        return;
    }

    // "Copy the prompt"
    const copyBtn = e.target.closest('[data-gmb-copy]');
    if (copyBtn) {
        const source = document.getElementById(copyBtn.dataset.gmbCopy);
        if (!source) return;

        const done = ok => {
            wgmbrCopyFeedback(copyBtn, ok);
            if (!ok) {
                // Let the user copy by hand
                const details = source.closest('details');
                if (details) {
                    details.open = true;
                }
                source.select();
            }
        };

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(source.value).then(() => done(true), () => done(false));
        } else {
            // HTTP admin (local sites): legacy fallback. The field must be
            // visible to be selected (the AI prompt sits in a closed <details>)
            const details = source.closest('details');
            if (details) {
                details.open = true;
            }
            source.select();
            try {
                done(document.execCommand('copy'));
            } catch (err) {
                done(false);
            }
        }
    }
});
window.resetGMBCustomization = function(btn) {
    if (!confirm(wgmbrAdmin.i18n.confirmReset)) {
        return;
    }

    const originalText = btn.textContent;

    btn.disabled = true;
    btn.textContent = wgmbrAdmin.i18n.loading;

    const formData = new FormData();
    formData.append('action', 'wgmbr_reset_customization');
    formData.append('nonce', wgmbrAdmin.nonce);

    fetch(wgmbrAdmin.ajaxUrl, {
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
            if (data.success) {
                // Force page reload to update the form with default values
                window.location.reload();
            } else {
                alert(wgmbrAdmin.i18n.errorResetting + ' ' + (data.data?.message || wgmbrAdmin.i18n.unknownError));
                btn.disabled = false;
                btn.textContent = originalText;
            }
        })
        .catch(error => {
            alert(wgmbrAdmin.i18n.networkError + ' ' + error.message);
            btn.disabled = false;
            btn.textContent = originalText;
        });
}

// ============================================================================
// AJAX CUSTOMIZATION FORM
// ============================================================================

document.addEventListener('DOMContentLoaded', function() {
    const customizationForm = document.getElementById('gmb-customization-form');

    if (customizationForm) {
        customizationForm.addEventListener('submit', function(e) {
            e.preventDefault();

            const submitBtn = customizationForm.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;

            // Disable submit button
            submitBtn.disabled = true;
            submitBtn.textContent = wgmbrAdmin.i18n.loading || 'Saving...';

            // Prepare form data
            const formData = new FormData(customizationForm);

            // Send AJAX request
            fetch(wgmbrAdmin.ajaxUrl, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    submitBtn.textContent = wgmbrAdmin.i18n?.saved || '✓ Saved';
                    submitBtn.classList.add('is-success');

                    // Reset button state after 2 seconds
                    setTimeout(() => {
                        submitBtn.textContent = originalText;
                        submitBtn.classList.remove('is-success');
                        submitBtn.disabled = false;
                    }, 2000);
                } else {
                    submitBtn.textContent = wgmbrAdmin.i18n?.errorSaving || 'Error';
                    submitBtn.classList.add('is-error');

                    setTimeout(() => {
                        submitBtn.textContent = originalText;
                        submitBtn.classList.remove('is-error');
                        submitBtn.disabled = false;
                    }, 3000);
                }
            })
            .catch(error => {
                submitBtn.textContent = wgmbrAdmin.i18n?.errorSaving || 'Error';
                submitBtn.classList.add('is-error');

                setTimeout(() => {
                    submitBtn.textContent = originalText;
                    submitBtn.classList.remove('is-error');
                    submitBtn.disabled = false;
                }, 3000);
            });
        });
    }
});

// ============================================================================
// COLOR PICKER WITH HEX INPUT SYNC (All fields)
// ============================================================================

document.addEventListener('DOMContentLoaded', function() {
    // List of all color fields
    const colorFields = [
        'wgmbr_color_card_bg',
        'wgmbr_color_star',
        'wgmbr_color_text_primary',
        'wgmbr_color_accent',
        'wgmbr_color_text_resume',
        'wgmbr_color_show_more'
    ];

    // Initialize sync for each color field
    colorFields.forEach(function(fieldName) {
        const colorPicker = document.getElementById(fieldName + '_picker');
        const hexInput = document.getElementById(fieldName + '_hex');
        const hiddenInput = document.getElementById(fieldName);

        if (!colorPicker || !hexInput || !hiddenInput) return;

        const pill = colorPicker.closest('.input-color');

        // Clicking the pill (outside the hex input) opens the native picker
        if (pill) {
            pill.addEventListener('click', function(e) {
                if (e.target === pill) {
                    colorPicker.click();
                }
            });
        }

        // Sync color picker → hex input
        colorPicker.addEventListener('input', function() {
            const color = this.value.toUpperCase();
            hexInput.value = color;
            hiddenInput.value = color;
        });

        // Sync hex input → color picker
        // Invalid state is shown on the pill border (the hex input is borderless)
        hexInput.addEventListener('input', function() {
            let value = this.value.trim().toUpperCase();

            // Auto-add # if missing
            if (value && !value.startsWith('#')) {
                value = '#' + value;
                this.value = value;
            }

            // Validate hex format
            if (/^#[0-9A-F]{6}$/i.test(value)) {
                colorPicker.value = value;
                hiddenInput.value = value;
                if (pill) pill.style.borderColor = '';
            } else if (value.length >= 7) {
                if (pill) pill.style.borderColor = '#dc3232';
            }
        });

        // Clean up on blur
        hexInput.addEventListener('blur', function() {
            if (!/^#[0-9A-F]{6}$/i.test(this.value)) {
                this.value = colorPicker.value;
                if (pill) pill.style.borderColor = '';
            }
        });
    });
});

// ============================================================================
// CUSTOMIZATION LIVE PREVIEW
// ============================================================================
// The preview stage is server-rendered with the real frontend markup; live
// updates only rewrite scoped CSS custom properties (no AJAX, no re-render)

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('gmb-customization-form');
    const stage = document.querySelector('.gmb-preview-stage');

    if (!form || !stage) return;

    // Map option field name -> CSS custom property
    const cssVarMap = {
        wgmbr_color_card_bg: '--gmb-color-card-bg',
        wgmbr_color_star: '--gmb-color-star',
        wgmbr_color_text_primary: '--gmb-color-text-primary',
        wgmbr_color_text_resume: '--gmb-color-text-resume',
        wgmbr_color_accent: '--gmb-color-accent',
        wgmbr_color_show_more: '--gmb-color-show-more'
    };

    form.addEventListener('input', function(e) {
        const target = e.target;

        // Layout switch (radio buttons): update the preview and the
        // layout-specific style fields visibility
        if (target.name === 'wgmbr_layout') {
            stage.dataset.layout = target.value;
            form.dataset.layout = target.value;
            return;
        }

        // Border radius
        if (target.id === 'wgmbr_radius_card') {
            const radius = parseInt(target.value, 10);
            if (!isNaN(radius) && radius >= 0) {
                stage.style.setProperty('--gmb-radius-card', radius + 'px');
            }
            return;
        }

        // Color fields: events come from the picker or the hex input,
        // both ids are "<field>_picker" / "<field>_hex"
        const fieldName = target.id.replace(/_(picker|hex)$/, '');
        const cssVar = cssVarMap[fieldName];

        if (cssVar && /^#[0-9A-F]{6}$/i.test(target.value)) {
            stage.style.setProperty(cssVar, target.value);
        }
    });
});

// ============================================================================
// OTHERS
// ============================================================================

window.wgmbrCopyShortcode = function(btn) {
    // Get shortcode text
    const shortcode = document.getElementById("gmb-shortcode");

    if (!shortcode) {
        console.error('Shortcode element not found');
        return;
    }

    // Copy to clipboard
    navigator.clipboard.writeText(shortcode.textContent)
        .then(() => {
            // Visual feedback in button
            const originalHTML = btn.innerHTML;
            btn.innerHTML = '<span class="dashicons dashicons-yes"></span> ' + (wgmbrAdmin.i18n?.copied || 'Copied!');

            // Restore button after 2 seconds
            setTimeout(() => {
                btn.innerHTML = originalHTML;
            }, 2000);
        })
        .catch(err => {
            console.error('Failed to copy shortcode:', err);
            alert('Failed to copy shortcode');
        });
}

// ============================================================================
// SHORTCODE GENERATOR
// ============================================================================

window.wgmbrGenerateShortcode = function() {
    const limit = document.getElementById('gmb-gen-limit').value;
    const categoriesContainer = document.getElementById('gmb-gen-categories');
    const showSummary = document.getElementById('gmb-gen-summary').checked;
    const orderSelect = document.getElementById('gmb-gen-order');
    const outputElement = document.getElementById('gmb-generated-shortcode');

    if (!outputElement) return;

    // Get selected categories from checkboxes
    const selectedCategories = Array.from(categoriesContainer.querySelectorAll('input[name="gen_category_slugs[]"]:checked'))
        .map(checkbox => checkbox.value);

    // Build shortcode
    let shortcode = '[wgmbr_reviews';

    // Add limit parameter only if different from default value
    if (limit && limit !== '100') {
        shortcode += ' limit="' + limit + '"';
    }

    // Add categories
    if (selectedCategories.length > 0) {
        shortcode += ' category="' + selectedCategories.join(',') + '"';
    }

    // Add show_summary only if false
    if (!showSummary) {
        shortcode += ' show_summary="false"';
    }

    // Add order only if different from default ("recent")
    if (orderSelect && orderSelect.value === 'random') {
        shortcode += ' order="random"';
    }

    shortcode += ']';

    // Update display
    outputElement.textContent = shortcode;
}

window.wgmbrCopyGeneratedShortcode = function(btn) {
    const shortcode = document.getElementById("gmb-generated-shortcode");

    if (!shortcode) {
        console.error('Generated shortcode element not found');
        return;
    }

    if (!navigator.clipboard) {
        wgmbrCopyFeedback(btn, false);
        return;
    }

    navigator.clipboard.writeText(shortcode.textContent)
        .then(() => wgmbrCopyFeedback(btn, true))
        .catch(() => wgmbrCopyFeedback(btn, false));
}

/**
 * Copy button feedback (Figma "btn-copy", state "copied"): the label becomes
 * "Copied!" with a check icon for 2 seconds, inside the button, so the layout
 * does not move. The hidden .gmb-copy-status next to the button announces the
 * result to screen readers (and the failure message, when copying is refused).
 */
function wgmbrCopyFeedback(btn, ok) {
    const status = btn.parentNode.querySelector('.gmb-copy-status');
    if (status) {
        status.textContent = ok ? wgmbrAdmin.i18n.copied : wgmbrAdmin.i18n.copyFailed;
    }

    const label = btn.querySelector('.gmb-btn-label');
    if (!ok || !label) {
        return;
    }

    if (!btn.dataset.gmbLabel) {
        btn.dataset.gmbLabel = label.textContent;
        // Keep the width: a shorter label must not reflow what is around
        btn.style.minWidth = btn.offsetWidth + 'px';
    }
    label.textContent = wgmbrAdmin.i18n.copied;
    btn.classList.add('is-copied');

    clearTimeout(btn.gmbCopyTimer);
    btn.gmbCopyTimer = setTimeout(() => {
        label.textContent = btn.dataset.gmbLabel;
        delete btn.dataset.gmbLabel;
        btn.style.minWidth = '';
        btn.classList.remove('is-copied');
        if (status) {
            status.textContent = '';
        }
    }, 2000);
}