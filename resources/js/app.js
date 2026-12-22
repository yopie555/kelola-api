document.addEventListener('DOMContentLoaded', () => {
    // Password visibility toggle
    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
        button.addEventListener('click', () => {
            const targetId = button.getAttribute('data-toggle-password');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) return;

            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            button.setAttribute('aria-pressed', String(!showing));
            button.setAttribute('aria-label', showing ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
        });
    });

    // Desktop sidebar collapse toggle
    const sidebar = document.getElementById('admin-sidebar');
    const collapseBtn = document.getElementById('sidebar-collapse-btn');
    if (sidebar && collapseBtn) {
        collapseBtn.addEventListener('click', () => {
            const collapsed = sidebar.classList.toggle('sidebar-collapsed');
            collapseBtn.setAttribute('aria-expanded', String(!collapsed));
        });
    }

    // Mobile drawer toggle
    const mobileMenuBtn = document.getElementById('mobile-menu-btn');
    const mobileBackdrop = document.getElementById('mobile-sidebar-backdrop');
    if (sidebar && mobileMenuBtn && mobileBackdrop) {
        const setDrawerOpen = (open) => {
            sidebar.classList.toggle('-translate-x-full', !open);
            mobileBackdrop.classList.toggle('hidden', !open);
            mobileMenuBtn.setAttribute('aria-expanded', String(open));
        };

        mobileMenuBtn.addEventListener('click', () => {
            const isClosed = sidebar.classList.contains('-translate-x-full');
            setDrawerOpen(isClosed);
        });

        mobileBackdrop.addEventListener('click', () => setDrawerOpen(false));
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !sidebar.classList.contains('-translate-x-full')) {
                setDrawerOpen(false);
            }
        });
    }

    // Open native <dialog> triggers
    document.querySelectorAll('[data-open-dialog]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const id = btn.getAttribute('data-open-dialog');
            const dialog = id ? document.getElementById(id) : null;
            if (dialog && typeof dialog.showModal === 'function') {
                dialog.showModal();
            }
        });
    });

    // Close native <dialog> triggers
    document.querySelectorAll('[data-close-dialog]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const dialog = btn.closest('dialog');
            if (dialog) dialog.close();
        });
    });

    // Light dismiss fallback for Safari/browsers without closedby="any"
    if (!('closedBy' in HTMLDialogElement.prototype)) {
        const outside = (e, dialog) => {
            const r = dialog.getBoundingClientRect();
            return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        };

        document.querySelectorAll('dialog[closedby="any"]').forEach((dialog) => {
            let pressedOutside = false;
            dialog.addEventListener('pointerdown', (e) => {
                pressedOutside = outside(e, dialog);
            });
            dialog.addEventListener('pointerup', (e) => {
                if (pressedOutside && outside(e, dialog)) dialog.close();
            });
        });
    }

    // Populate generic Edit/Delete modals via data-fill-* attributes
    document.querySelectorAll('[data-edit-target]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const dialogId = btn.getAttribute('data-edit-target');
            const dialog = dialogId ? document.getElementById(dialogId) : null;
            if (!dialog) return;

            const action = btn.getAttribute('data-action');
            const form = dialog.querySelector('form');
            if (form && action) {
                form.setAttribute('action', action);
            }

            const payloadRaw = btn.getAttribute('data-payload');
            if (payloadRaw && form) {
                try {
                    const payload = JSON.parse(payloadRaw);
                    Object.entries(payload).forEach(([key, value]) => {
                        const field = form.querySelector(`[name="${key}"]`);
                        if (!field) return;
                        if (field.type === 'checkbox') {
                            field.checked = Boolean(value);
                        } else {
                            field.value = value ?? '';
                        }
                    });
                } catch {
                    // ignore malformed payload
                }
            }

            const labelEl = dialog.querySelector('[data-delete-label]');
            const labelText = btn.getAttribute('data-label');
            if (labelEl && labelText) {
                labelEl.textContent = labelText;
            }

            dialog.showModal();
        });
    });

    // Notification target recipient selector toggle
    const targetModeSelect = document.getElementById('notification-target-mode');
    const singleUserWrap = document.getElementById('notification-single-user-wrap');
    if (targetModeSelect && singleUserWrap) {
        const syncVisibility = () => {
            const isSingle = targetModeSelect.value === 'single_user';
            singleUserWrap.classList.toggle('hidden', !isSingle);
            const userSelect = singleUserWrap.querySelector('select');
            if (userSelect) userSelect.required = isSingle;
        };
        targetModeSelect.addEventListener('change', syncVisibility);
        syncVisibility();
    }
});
