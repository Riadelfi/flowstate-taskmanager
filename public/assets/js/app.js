/**
 * Minimal progressive-enhancement JavaScript (no front-end frameworks).
 * Note: All task filtering, sorting, counts, and status updates execute
 * exclusively via PHP & MySQL on the server.
 */
document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile sidebar drawer toggle + backdrop dismiss
    const sidebar = document.getElementById('appSidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarClose = document.getElementById('sidebarClose');
    const backdrop = document.getElementById('sidebarBackdrop');

    const setSidebarOpen = (open) => {
        if (!sidebar) return;
        sidebar.classList.toggle('is-open', open);
        if (backdrop) backdrop.classList.toggle('is-visible', open);
        if (sidebarToggle) sidebarToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        document.body.classList.toggle('drawer-open', open);
    };

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', () => {
            const isOpen = sidebar ? sidebar.classList.contains('is-open') : false;
            setSidebarOpen(!isOpen);
        });
    }
    if (sidebarClose) {
        sidebarClose.addEventListener('click', () => setSidebarOpen(false));
    }
    if (backdrop) {
        backdrop.addEventListener('click', () => setSidebarOpen(false));
    }
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') setSidebarOpen(false);
    });

    // 2. Zero-reload Light / Dark Theme Switcher backed by PHP $_SESSION
    const themeForm = document.getElementById('themeSwitchForm');
    if (themeForm) {
        const themeButtons = themeForm.querySelectorAll('button[data-theme-choice]');

        const applyThemeUI = (nextTheme) => {
            document.documentElement.setAttribute('data-theme', nextTheme);
            themeButtons.forEach((btn) => {
                const isActive = btn.getAttribute('data-theme-choice') === nextTheme;
                btn.classList.toggle('is-active', isActive);
                btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            });
            window.dispatchEvent(new CustomEvent('flowstate:themechange', {
                detail: { theme: nextTheme }
            }));
        };

        themeButtons.forEach((btn) => {
            btn.addEventListener('click', async (event) => {
                event.preventDefault();
                const choice = btn.getAttribute('data-theme-choice');
                if (!choice || document.documentElement.getAttribute('data-theme') === choice) {
                    return;
                }

                // Instant visual flip (0ms, zero page reload)
                applyThemeUI(choice);

                // Persist to PHP $_SESSION asynchronously
                const formData = new FormData(themeForm);
                formData.set('theme', choice);

                try {
                    const res = await fetch(themeForm.getAttribute('action') || 'toggle_theme.php', {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        body: formData
                    });
                    if (res.ok) {
                        const data = await res.json();
                        if (data && data.latest_activity) {
                            const feed = document.getElementById('sessionActivityFeed');
                            const emptyHint = document.getElementById('sessionActivityEmpty');
                            if (emptyHint) emptyHint.remove();
                            if (feed) {
                                const li = document.createElement('li');
                                li.className = 'timeline-item';

                                const left = document.createElement('div');
                                const badge = document.createElement('span');
                                badge.className = 'timeline-action';
                                badge.textContent = data.latest_activity.action;

                                const detail = document.createElement('span');
                                detail.className = 'timeline-detail';
                                detail.textContent = data.latest_activity.detail;

                                left.appendChild(badge);
                                left.appendChild(detail);

                                const time = document.createElement('span');
                                time.className = 'mono-stamp';
                                time.textContent = data.latest_activity.time;

                                li.appendChild(left);
                                li.appendChild(time);
                                feed.prepend(li);
                            }
                        }
                    }
                } catch (err) {
                    console.error('Failed to persist theme to PHP session:', err);
                }
            });
        });
    }

    // 3. Dismissible flash messages
    document.querySelectorAll('.flash-close').forEach((btn) => {
        btn.addEventListener('click', () => {
            const flash = btn.closest('.flash');
            if (flash) flash.remove();
        });
    });

    // 4. Live completion percentage output next to range input
    const rangeInput = document.getElementById('completion_pct');
    const rangeOutput = document.getElementById('completion_pct_output');
    if (rangeInput && rangeOutput) {
        const syncRange = () => {
            rangeOutput.textContent = `${rangeInput.value}%`;
        };
        rangeInput.addEventListener('input', syncRange);
        syncRange();
    }

    // 5. Sync status selector -> completion slider hint on task form
    const statusSelect = document.getElementById('status_id');
    if (statusSelect && rangeInput && rangeOutput) {
        statusSelect.addEventListener('change', () => {
            const selected = statusSelect.options[statusSelect.selectedIndex];
            if (!selected) return;
            const slug = selected.getAttribute('data-slug');
            if (slug === 'completed') {
                rangeInput.value = '100';
                rangeOutput.textContent = '100%';
            } else if (slug === 'pending' && rangeInput.value === '100') {
                rangeInput.value = '0';
                rangeOutput.textContent = '0%';
            } else if (slug === 'in_progress' && (rangeInput.value === '0' || rangeInput.value === '100')) {
                rangeInput.value = '50';
                rangeOutput.textContent = '50%';
            }
        });
    }

    // 6. Confirmation prompt for destructive delete actions
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // 7. Auto-submit inline status select on the dashboard (still pure PHP POST)
    document.querySelectorAll('.js-auto-submit').forEach((selectEl) => {
        selectEl.addEventListener('change', () => {
            const form = selectEl.closest('form');
            if (form) form.submit();
        });
    });

    // 8. Keep hex text input synced with native color input
    document.querySelectorAll('.js-color-sync').forEach((colorPicker) => {
        const targetId = colorPicker.getAttribute('data-target');
        const hexInput = targetId ? document.getElementById(targetId) : null;
        if (!hexInput) return;

        colorPicker.addEventListener('input', () => {
            hexInput.value = colorPicker.value.toUpperCase();
        });
        hexInput.addEventListener('input', () => {
            if (/^#[0-9A-Fa-f]{6}$/.test(hexInput.value)) {
                colorPicker.value = hexInput.value;
            }
        });
    });
});
