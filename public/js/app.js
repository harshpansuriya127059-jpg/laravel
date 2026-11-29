document.addEventListener('DOMContentLoaded', () => {
    // Dismiss flash alerts
    document.querySelectorAll('[data-dismiss-flash]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const alert = btn.closest('[data-flash]');
            if (alert) {
                alert.remove();
            }
        });
    });

    // Quick-fill preset chips on Create/Edit forms
    const syncChipStates = (targetId) => {
        const input = document.getElementById(targetId);
        if (!input) {
            return;
        }
        const currentVal = input.value.trim().toLowerCase();
        document.querySelectorAll(`[data-fill-target="${targetId}"]`).forEach((chip) => {
            const chipVal = (chip.getAttribute('data-fill-value') || '').trim().toLowerCase();
            chip.classList.toggle('is-active', currentVal !== '' && currentVal === chipVal);
        });
    };

    document.querySelectorAll('[data-fill-target]').forEach((chip) => {
        const targetId = chip.getAttribute('data-fill-target');
        const fillValue = chip.getAttribute('data-fill-value') || '';
        const input = targetId ? document.getElementById(targetId) : null;

        if (!input) {
            return;
        }

        chip.addEventListener('click', () => {
            input.value = fillValue;
            syncChipStates(targetId);
            input.focus();
        });
    });

    ['seating_capacity', 'section'].forEach((targetId) => {
        const input = document.getElementById(targetId);
        if (input) {
            syncChipStates(targetId);
            input.addEventListener('input', () => syncChipStates(targetId));
        }
    });

    // Auto-submit inline status selectors
    document.querySelectorAll('[data-auto-submit]').forEach((select) => {
        select.addEventListener('change', () => {
            const form = select.closest('form');
            if (form) {
                form.submit();
            }
        });
    });

    // List / Floor Cards view switcher
    const viewButtons = document.querySelectorAll('[data-view-mode]');
    const viewPanels = document.querySelectorAll('[data-view-panel]');
    const storageKey = 'tableops_view_mode';

    if (viewButtons.length > 0 && viewPanels.length > 0) {
        const applyViewMode = (mode) => {
            const validMode = mode === 'grid' ? 'grid' : 'table';
            viewButtons.forEach((btn) => {
                const active = btn.getAttribute('data-view-mode') === validMode;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            viewPanels.forEach((panel) => {
                const show = panel.getAttribute('data-view-panel') === validMode;
                panel.classList.toggle('is-hidden', !show);
            });
        };

        try {
            const savedMode = window.localStorage.getItem(storageKey);
            if (savedMode === 'grid' || savedMode === 'table') {
                applyViewMode(savedMode);
            }
        } catch {
            // Ignore localStorage failures in restricted browsers
        }

        viewButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const mode = btn.getAttribute('data-view-mode') || 'table';
                applyViewMode(mode);
                try {
                    window.localStorage.setItem(storageKey, mode);
                } catch {
                    // Ignore localStorage failures
                }
            });
        });
    }

    // Print Bill button
    document.querySelectorAll('[data-print-bill]').forEach((btn) => {
        btn.addEventListener('click', () => window.print());
    });

    // Dynamic Bill Builder (Reserve & Bill form)
    const billForm = document.querySelector('[data-bill-form]');
    if (billForm) {
        const itemsContainer = billForm.querySelector('[data-bill-items]');
        const addBtn = billForm.querySelector('[data-add-item]');
        const discountInput = billForm.querySelector('[data-bill-discount]');
        const taxInput = billForm.querySelector('[data-bill-tax]');
        const subtotalEl = billForm.querySelector('[data-summary-subtotal]');
        const discountEl = billForm.querySelector('[data-summary-discount]');
        const taxRateEl = billForm.querySelector('[data-summary-tax-rate]');
        const taxEl = billForm.querySelector('[data-summary-tax]');
        const grandEl = billForm.querySelector('[data-summary-grand]');
        const currency = subtotalEl ? (subtotalEl.getAttribute('data-currency') || '₹') : '₹';
        const tableSelect = billForm.querySelector('[data-table-select]');
        const partySizeInput = billForm.querySelector('#party_size');
        const capacityHint = billForm.querySelector('[data-capacity-hint]');
        const selectedTableLabel = billForm.querySelector('[data-selected-table-label]');

        const formatMoney = (val) => `${currency}${Number(val || 0).toFixed(2)}`;

        const syncTableMetadata = () => {
            if (!tableSelect) {
                return;
            }
            const opt = tableSelect.options[tableSelect.selectedIndex];
            const cap = opt ? parseInt(opt.getAttribute('data-capacity') || '0', 10) : 0;
            const num = opt ? (opt.getAttribute('data-number') || '') : '';
            const sec = opt ? (opt.getAttribute('data-section') || '') : '';

            if (cap > 0 && partySizeInput) {
                partySizeInput.max = String(cap);
                if (capacityHint) {
                    capacityHint.textContent = `Table ${num} accommodates up to ${cap} ${cap === 1 ? 'guest' : 'guests'}.`;
                }
                if (selectedTableLabel) {
                    selectedTableLabel.textContent = `Table ${num} · ${sec} (Max ${cap} seats)`;
                }
            } else {
                if (partySizeInput) {
                    partySizeInput.removeAttribute('max');
                }
                if (capacityHint) {
                    capacityHint.textContent = "Must fit within the selected table's seating capacity.";
                }
                if (selectedTableLabel) {
                    selectedTableLabel.textContent = 'Select a table and add items to preview the customer bill.';
                }
            }
        };

        const reindexRows = () => {
            if (!itemsContainer) {
                return;
            }
            const rows = itemsContainer.querySelectorAll('[data-bill-row]');
            rows.forEach((row, index) => {
                const nameInput = row.querySelector('[data-item-name]');
                const qtyInput = row.querySelector('[data-item-qty]');
                const priceInput = row.querySelector('[data-item-price]');
                if (nameInput) nameInput.name = `items[${index}][name]`;
                if (qtyInput) qtyInput.name = `items[${index}][quantity]`;
                if (priceInput) priceInput.name = `items[${index}][unit_price]`;

                const removeBtn = row.querySelector('[data-remove-item]');
                if (removeBtn) {
                    removeBtn.disabled = rows.length <= 1;
                }
            });
        };

        const recalculateBill = () => {
            if (!itemsContainer) {
                return;
            }
            let subtotal = 0;
            itemsContainer.querySelectorAll('[data-bill-row]').forEach((row) => {
                const qty = Math.max(0, parseInt((row.querySelector('[data-item-qty]')?.value || '0'), 10) || 0);
                const price = Math.max(0, parseFloat(row.querySelector('[data-item-price]')?.value || '0') || 0);
                const lineTotal = qty * price;
                subtotal += lineTotal;
                const lineEl = row.querySelector('[data-item-line-total]');
                if (lineEl) {
                    lineEl.textContent = formatMoney(lineTotal);
                }
            });

            const rawDiscount = Math.max(0, parseFloat(discountInput?.value || '0') || 0);
            const discount = Math.min(subtotal, rawDiscount);
            const taxRate = Math.min(100, Math.max(0, parseFloat(taxInput?.value || '0') || 0));
            const taxable = Math.max(0, subtotal - discount);
            const taxAmount = taxable * (taxRate / 100);
            const grand = taxable + taxAmount;

            if (subtotalEl) subtotalEl.textContent = formatMoney(subtotal);
            if (discountEl) discountEl.textContent = `-${formatMoney(discount)}`;
            if (taxRateEl) taxRateEl.textContent = Number.isInteger(taxRate) ? String(taxRate) : taxRate.toFixed(1);
            if (taxEl) taxEl.textContent = formatMoney(taxAmount);
            if (grandEl) grandEl.textContent = formatMoney(grand);
        };

        const createRowElement = (name = '', qty = '1', price = '0.00') => {
            const row = document.createElement('div');
            row.className = 'bill-item-row';
            row.setAttribute('data-bill-row', '');
            row.innerHTML = `
                <div class="bill-item-cell">
                    <input type="text" class="form-control" placeholder="Item or charge description" maxlength="100" required data-item-name aria-label="Item description">
                </div>
                <div class="bill-item-cell">
                    <input type="number" class="form-control" min="1" max="500" step="1" required data-item-qty aria-label="Quantity">
                </div>
                <div class="bill-item-cell">
                    <input type="number" class="form-control" min="0" max="100000" step="0.01" required data-item-price aria-label="Unit price">
                </div>
                <div class="bill-item-total">
                    <span data-item-line-total>${formatMoney(0)}</span>
                </div>
                <div class="bill-item-remove">
                    <button type="button" class="btn btn-ghost btn-xs" data-remove-item aria-label="Remove item">Remove</button>
                </div>
            `;
            row.querySelector('[data-item-name]').value = name;
            row.querySelector('[data-item-qty]').value = String(qty);
            row.querySelector('[data-item-price]').value = String(price);
            return row;
        };

        if (addBtn && itemsContainer) {
            addBtn.addEventListener('click', () => {
                const newRow = createRowElement('', '1', '0.00');
                itemsContainer.appendChild(newRow);
                reindexRows();
                recalculateBill();
                newRow.querySelector('[data-item-name]')?.focus();
            });
        }

        if (itemsContainer) {
            itemsContainer.addEventListener('click', (event) => {
                const target = event.target;
                if (!(target instanceof Element)) return;
                const removeBtn = target.closest('[data-remove-item]');
                if (!removeBtn) return;

                const rows = itemsContainer.querySelectorAll('[data-bill-row]');
                if (rows.length <= 1) return;

                removeBtn.closest('[data-bill-row]')?.remove();
                reindexRows();
                recalculateBill();
            });

            itemsContainer.addEventListener('input', () => recalculateBill());
        }

        billForm.querySelectorAll('[data-preset-item]').forEach((presetBtn) => {
            presetBtn.addEventListener('click', () => {
                if (!itemsContainer) return;
                const name = presetBtn.getAttribute('data-preset-name') || '';
                const qty = presetBtn.getAttribute('data-preset-qty') || '1';
                const price = presetBtn.getAttribute('data-preset-price') || '0.00';

                const rows = itemsContainer.querySelectorAll('[data-bill-row]');
                const firstEmpty = Array.from(rows).find((row) => {
                    const n = row.querySelector('[data-item-name]')?.value.trim() || '';
                    return n === '';
                });

                if (firstEmpty) {
                    firstEmpty.querySelector('[data-item-name]').value = name;
                    firstEmpty.querySelector('[data-item-qty]').value = qty;
                    firstEmpty.querySelector('[data-item-price]').value = price;
                } else {
                    itemsContainer.appendChild(createRowElement(name, qty, price));
                }

                reindexRows();
                recalculateBill();
            });
        });

        discountInput?.addEventListener('input', recalculateBill);
        taxInput?.addEventListener('input', recalculateBill);
        tableSelect?.addEventListener('change', syncTableMetadata);

        syncTableMetadata();
        reindexRows();
        recalculateBill();
    }
});
