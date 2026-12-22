(function () {
    const mobileDrawer = document.getElementById('erp-mobile-drawer');
    const mobileOpen = document.querySelector('[data-mobile-nav-open]');
    function setMobileNav(open) {
        if (!mobileDrawer || !mobileOpen) return;
        mobileDrawer.hidden = !open;
        mobileOpen.setAttribute('aria-expanded', open ? 'true' : 'false');
        document.body.style.overflow = open ? 'hidden' : '';
    }
    mobileOpen?.addEventListener('click', function () { setMobileNav(true); });
    document.querySelectorAll('[data-mobile-nav-close]').forEach(function (button) {
        button.addEventListener('click', function () { setMobileNav(false); });
    });

    const confirmModal = document.getElementById('erp-confirm-modal');
    const confirmText = document.getElementById('erp-confirm-text');
    const confirmOk = document.getElementById('erp-confirm-ok');
    const confirmCancel = document.getElementById('erp-confirm-cancel');
    let pendingForm = null;

    function closeMenus(except) {
        document.querySelectorAll('[data-action-menu]').forEach(function (menu) {
            if (menu === except) return;
            const dropdown = menu.querySelector('.erp-action-menu');
            if (dropdown) dropdown.hidden = true;
            menu.classList.remove('is-open');
        });
    }

    function closeProfileMenu() {
        document.querySelectorAll('[data-profile-menu]').forEach(function (menu) {
            const dropdown = menu.querySelector('.erp-profile-dropdown');
            const toggle = menu.querySelector('[data-profile-toggle]');
            if (dropdown) dropdown.hidden = true;
            if (toggle) toggle.setAttribute('aria-expanded', 'false');
            menu.classList.remove('is-open');
        });
    }

    function placeMenu(menu) {
        const toggle = menu.querySelector('.erp-action-toggle');
        const dropdown = menu.querySelector('.erp-action-menu');
        if (!toggle || !dropdown) return;
        dropdown.hidden = false;
        dropdown.style.position = 'fixed';
        dropdown.style.visibility = 'hidden';
        const rect = toggle.getBoundingClientRect();
        const width = dropdown.offsetWidth || 220;
        const height = dropdown.offsetHeight || 180;
        let left = rect.right - width;
        let top = rect.bottom + 6;
        if (left < 8) left = 8;
        if (left + width > window.innerWidth - 8) left = window.innerWidth - width - 8;
        if (top + height > window.innerHeight - 8) top = Math.max(8, rect.top - height - 6);
        dropdown.style.left = left + 'px';
        dropdown.style.top = top + 'px';
        dropdown.style.visibility = 'visible';
    }

    document.addEventListener('click', function (event) {
        const toggle = event.target.closest('.erp-action-toggle');
        if (toggle) {
            event.preventDefault();
            const menu = toggle.closest('[data-action-menu]');
            const dropdown = menu.querySelector('.erp-action-menu');
            const open = !dropdown.hidden;
            closeMenus();
            closeProfileMenu();
            if (!open) {
                menu.classList.add('is-open');
                placeMenu(menu);
            }
            return;
        }
        const profileToggle = event.target.closest('[data-profile-toggle]');
        if (profileToggle) {
            event.preventDefault();
            const menu = profileToggle.closest('[data-profile-menu]');
            const dropdown = menu.querySelector('.erp-profile-dropdown');
            const open = dropdown && dropdown.hidden;
            closeMenus();
            closeProfileMenu();
            if (open && dropdown) {
                dropdown.hidden = false;
                profileToggle.setAttribute('aria-expanded', 'true');
                menu.classList.add('is-open');
            }
            return;
        }
        if (!event.target.closest('.erp-action-menu')) {
            closeMenus();
        }
        if (!event.target.closest('[data-profile-menu]')) {
            closeProfileMenu();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeProfileMenu();
    });

    window.addEventListener('resize', function () { closeMenus(); closeProfileMenu(); });
    window.addEventListener('scroll', function () { closeMenus(); }, true);

    function openConfirm(message, form) {
        pendingForm = form;
        confirmText.textContent = message;
        confirmModal.hidden = false;
    }

    function closeConfirm() {
        pendingForm = null;
        confirmModal.hidden = true;
    }

    if (confirmOk) {
        confirmOk.addEventListener('click', function () {
            const form = pendingForm;
            closeConfirm();
            if (form) {
                form.dataset.confirmed = '1';
                form.requestSubmit();
            }
        });
    }
    if (confirmCancel) {
        confirmCancel.addEventListener('click', closeConfirm);
    }

    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.dataset.confirmed === '1') {
            form.dataset.confirmed = '';
            return;
        }

        const submitter = event.submitter;
        const promptMessage = submitter && submitter.getAttribute('data-prompt');
        if (promptMessage) {
            const value = window.prompt(promptMessage);
            if (!value) {
                event.preventDefault();
                return;
            }
            const fieldName = submitter.getAttribute('data-prompt-name') || 'notes';
            let field = form.querySelector('[name="' + fieldName + '"]');
            if (!field) {
                field = document.createElement('input');
                field.type = 'hidden';
                field.name = fieldName;
                form.appendChild(field);
            }
            field.value = value;
        }

        const confirmMessage = (submitter && submitter.getAttribute('data-confirm')) || form.getAttribute('data-confirm');
        if (confirmMessage) {
            event.preventDefault();
            openConfirm(confirmMessage, form);
        }
    });

    const selectAll = document.querySelector('[data-select-all]');
    const boxes = function () { return Array.from(document.querySelectorAll('[data-row-select]')); };
    const bulkBar = document.querySelector('[data-bulk-bar]');
    const bulkIds = document.querySelector('[data-bulk-ids]');
    const bulkCount = document.querySelector('[data-bulk-count]');
    const bulkForm = document.querySelector('[data-bulk-form]');

    function refreshBulk() {
        const selected = boxes().filter(function (box) { return box.checked; });
        if (bulkCount) bulkCount.textContent = String(selected.length);
        if (bulkBar) bulkBar.classList.toggle('hidden', selected.length === 0);
        if (bulkIds) {
            bulkIds.innerHTML = selected.map(function (box) {
                return '<input type="hidden" name="ids[]" value="' + box.value + '">';
            }).join('');
        }
        if (selectAll) {
            selectAll.checked = selected.length > 0 && selected.length === boxes().length;
        }
    }

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            boxes().forEach(function (box) { box.checked = selectAll.checked; });
            refreshBulk();
        });
    }
    boxes().forEach(function (box) {
        box.addEventListener('change', refreshBulk);
    });
    if (bulkForm) {
        bulkForm.addEventListener('submit', function (event) {
            const action = bulkForm.querySelector('[name="action"]').value;
            if (action === 'print') bulkForm.target = '_blank';
            else bulkForm.target = '_self';
            if (!action) event.preventDefault();
        });
    }

    const dropzone = document.querySelector('[data-dropzone]');
    const fileInput = document.querySelector('[data-file-input]');
    const fileName = document.querySelector('[data-file-name]');
    if (dropzone && fileInput) {
        ['dragenter', 'dragover'].forEach(function (name) {
            dropzone.addEventListener(name, function (event) {
                event.preventDefault();
                dropzone.classList.add('is-active');
            });
        });
        ['dragleave', 'drop'].forEach(function (name) {
            dropzone.addEventListener(name, function (event) {
                event.preventDefault();
                dropzone.classList.remove('is-active');
            });
        });
        dropzone.addEventListener('drop', function (event) {
            if (event.dataTransfer.files.length) {
                fileInput.files = event.dataTransfer.files;
                if (fileName) fileName.textContent = event.dataTransfer.files[0].name;
            }
        });
        fileInput.addEventListener('change', function () {
            if (fileName && fileInput.files[0]) fileName.textContent = fileInput.files[0].name;
        });
    }

    const progress = document.querySelector('[data-import-progress]');
    if (progress) {
        const url = progress.getAttribute('data-status-url');
        const bar = progress.querySelector('[data-progress-bar]');
        const label = progress.querySelector('[data-progress-label]');
        const timer = setInterval(function () {
            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(function (response) { return response.json(); })
                .then(function (data) {
                    if (bar) bar.style.width = data.progress + '%';
                    if (label) label.textContent = data.status + ' · ' + data.processed_rows + ' processed';
                    if (['completed', 'failed'].indexOf(data.status) !== -1) {
                        clearInterval(timer);
                        window.location.reload();
                    }
                })
                .catch(function () {});
        }, 2000);
    }

    let formDirty = false;
    document.querySelectorAll('form').forEach(function (form) {
        const method = (form.getAttribute('method') || 'get').toLowerCase();
        if (method === 'get') return;
        form.addEventListener('input', function () { formDirty = true; });
        form.addEventListener('change', function () { formDirty = true; });
        form.addEventListener('submit', function () { formDirty = false; });
    });
    window.addEventListener('beforeunload', function (event) {
        if (!formDirty) return;
        event.preventDefault();
        event.returnValue = '';
    });
    document.addEventListener('click', function (event) {
        const back = event.target.closest('[data-erp-back]');
        if (!back || !formDirty) return;
        if (!window.confirm('You have unsaved changes. Leave this page?')) {
            event.preventDefault();
            return;
        }
        formDirty = false;
    });
})();
