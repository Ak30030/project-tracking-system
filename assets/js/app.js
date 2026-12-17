(() => {
    const sidebar = document.querySelector('#appSidebar');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');
    const toggle = document.querySelector('[data-sidebar-toggle]');

    const closeSidebar = () => {
        sidebar?.classList.remove('is-open');
        backdrop?.classList.remove('is-visible');
        toggle?.setAttribute('aria-expanded', 'false');
    };

    toggle?.addEventListener('click', () => {
        const open = sidebar?.classList.toggle('is-open') ?? false;
        backdrop?.classList.toggle('is-visible', open);
        toggle.setAttribute('aria-expanded', String(open));
    });
    backdrop?.addEventListener('click', closeSidebar);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeSidebar();
    });

    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            const value = button.getAttribute('data-copy') ?? '';
            try {
                await navigator.clipboard.writeText(value);
                button.innerHTML = '<i class="fa-solid fa-check me-1"></i>Copied';
                window.setTimeout(() => {
                    button.innerHTML = '<i class="fa-regular fa-copy me-1"></i>Copy link';
                }, 1800);
            } catch {
                const fallback = document.createElement('input');
                fallback.className = 'form-control form-control-sm mt-2';
                fallback.type = 'text';
                fallback.readOnly = true;
                fallback.value = value;
                fallback.setAttribute('aria-label', 'Referral link to copy');
                button.insertAdjacentElement('afterend', fallback);
                fallback.focus();
                fallback.select();
                try {
                    if (document.execCommand('copy')) {
                        fallback.remove();
                        button.innerHTML = '<i class="fa-solid fa-check me-1"></i>Copied';
                    } else {
                        fallback.insertAdjacentHTML('afterend', '<span class="form-hint d-block">Clipboard access is unavailable. Copy the selected link.</span>');
                    }
                } catch {
                    fallback.insertAdjacentHTML('afterend', '<span class="form-hint d-block">Clipboard access is unavailable. Copy the selected link.</span>');
                }
            }
        });
    });

    const packageSelect = document.querySelector('[data-package-select]');
    if (packageSelect) {
        const packagePrice = document.querySelector('[data-package-price]');
        const addonsTotal = document.querySelector('[data-addons-total]');
        const totalPrice = document.querySelector('[data-total-price]');
        const currency = new Intl.NumberFormat('en-GH', { style: 'currency', currency: 'GHS' });
        const selectedPrice = () => Number(packageSelect.selectedOptions[0]?.dataset.price ?? 0);
        const selectedAddons = () => [...document.querySelectorAll('[data-addon-price]:checked')]
            .reduce((sum, input) => sum + Number(input.dataset.addonPrice ?? 0), 0);
        const updatePrice = () => {
            const base = selectedPrice();
            const addons = selectedAddons();
            packagePrice.textContent = base ? currency.format(base / 100) : 'Choose a package';
            addonsTotal.textContent = currency.format(addons / 100);
            totalPrice.textContent = base ? currency.format((base + addons) / 100) : '—';
        };
        packageSelect.addEventListener('change', updatePrice);
        document.querySelectorAll('[data-addon-price]').forEach((input) => input.addEventListener('change', updatePrice));
        updatePrice();
    }

    document.querySelectorAll('input[type="file"]').forEach((input) => {
        input.addEventListener('change', () => {
            const file = input.files?.[0];
            if (file && file.size > 20 * 1024 * 1024) {
                input.value = '';
                let message = input.parentElement.querySelector('[data-file-size-error]');
                if (!message) {
                    message = document.createElement('span');
                    message.dataset.fileSizeError = 'true';
                    message.className = 'form-hint text-danger';
                    message.setAttribute('role', 'alert');
                    input.insertAdjacentElement('afterend', message);
                }
                message.textContent = 'Please choose a file smaller than 20 MB.';
            } else {
                input.parentElement.querySelector('[data-file-size-error]')?.remove();
            }
        });
    });
})();
