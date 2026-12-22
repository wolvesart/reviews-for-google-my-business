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
                window.location.href = wgmbrAdmin.settingsUrl + '&status=locations_refreshed#wgmbr-card-location';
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
    // Copy a widget shortcode (Widgets tab)
    const copyTextBtn = e.target.closest('[data-gmb-copy-text]');
    if (copyTextBtn) {
        const text = copyTextBtn.dataset.gmbCopyText;
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(
                () => wgmbrCopyFeedback(copyTextBtn, true),
                () => wgmbrCopyFeedback(copyTextBtn, false)
            );
        } else {
            wgmbrCopyFeedback(copyTextBtn, false);
        }
        return;
    }

    // Delete a widget: confirm first
    // Notice closed for good ("Your current shortcodes keep working")
    const dismissBtn = e.target.closest('[data-gmb-dismiss-notice]');
    if (dismissBtn) {
        const data = new FormData();
        data.append('action', 'wgmbr_dismiss_shortcodes_notice');
        data.append('nonce', dismissBtn.dataset.gmbDismissNotice);
        fetch(wgmbrAdmin.ajaxUrl, { method: 'POST', body: data, credentials: 'same-origin' });
        dismissBtn.closest('.gmb-notice').remove();
        return;
    }

    const confirmLink = e.target.closest('[data-gmb-confirm]');
    if (confirmLink && !window.confirm(confirmLink.dataset.gmbConfirm)) {
        e.preventDefault();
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

/**
 * Manual end of the Google connection: only the code and the state are taken
 * from the pasted address. The "scope" parameter holds a URL, which is what
 * makes some server firewalls (ModSecurity) block the regular return.
 */
document.addEventListener('submit', function(event) {
    const form = event.target.closest('[data-gmb-manual-oauth]');
    if (!form) return;

    const field = form.querySelector('#wgmbr-callback-url');
    const error = form.querySelector('#wgmbr-callback-url-error');
    const query = field.value.trim().replace(/^[^?]*\?/, '').replace(/#.*$/, '');
    const params = new URLSearchParams(query);
    const code = params.get('code');
    const state = params.get('state');

    if (!code || !state) {
        event.preventDefault();
        error.textContent = wgmbrAdmin.i18n.invalidCallbackUrl;
        field.setAttribute('aria-invalid', 'true');
        field.focus();
        return;
    }

    error.textContent = '';
    field.removeAttribute('aria-invalid');
    form.elements.wgmbr_oauth_code.value = code;
    form.elements.wgmbr_oauth_state.value = state;
});

// Temporary notices ("Widget deleted"): fade out after a few seconds, and
// drop the status from the URL so a reload does not show them again
document.addEventListener('DOMContentLoaded', function() {
    const notices = document.querySelectorAll('[data-gmb-autohide]');
    if (!notices.length) return;

    const url = new URL(window.location.href);
    if (url.searchParams.has('status')) {
        url.searchParams.delete('status');
        window.history.replaceState(null, '', url.toString());
    }

    notices.forEach(notice => {
        setTimeout(() => {
            notice.classList.add('is-hiding');
            setTimeout(() => notice.remove(), 300);
        }, 4000);
    });
});
