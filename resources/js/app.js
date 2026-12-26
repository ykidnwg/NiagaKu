import './bootstrap';

const transactionForm = document.getElementById('transaction-form');

if (transactionForm) {
    const rows = Array.from(transactionForm.querySelectorAll('[data-item-row]'));
    const totalOutput = document.getElementById('transaction-total');
    const rupiah = new Intl.NumberFormat('id-ID');

    const updateTotal = () => {
        const total = rows.reduce((sum, row) => {
            const quantity = Number(row.querySelector('[data-item-quantity]')?.value || 0);
            const price = Number(row.querySelector('[data-item-price]')?.value || 0);
            return sum + Math.max(0, quantity) * Math.max(0, price);
        }, 0);

        if (totalOutput) {
            totalOutput.textContent = `Rp${rupiah.format(Math.round(total))}`;
        }
    };

    rows.forEach((row) => {
        const product = row.querySelector('[data-item-product]');
        const price = row.querySelector('[data-item-price]');

        product?.addEventListener('change', () => {
            const option = product.selectedOptions[0];
            if (price) {
                price.value = option?.value ? (option.dataset.price ?? '') : '';
            }
            updateTotal();
        });

        row.querySelector('[data-item-quantity]')?.addEventListener('input', updateTotal);
        price?.addEventListener('input', updateTotal);
    });

    updateTotal();
}

const catalogForm = document.getElementById('catalog-form');

if (catalogForm) {
    const checkboxes = Array.from(catalogForm.querySelectorAll('input[name="products[]"]'));
    const countOutput = document.getElementById('catalog-count');
    const totalOutput = document.getElementById('catalog-total');
    const submitButton = document.getElementById('catalog-submit');
    const rupiah = new Intl.NumberFormat('id-ID');

    const updateCatalogSummary = () => {
        const selected = checkboxes.filter((checkbox) => checkbox.checked);
        const total = selected.reduce((sum, checkbox) => sum + Number(checkbox.dataset.price || 0), 0);

        if (countOutput) {
            countOutput.textContent = `${selected.length} produk dipilih`;
        }

        if (totalOutput) {
            totalOutput.textContent = `Total perkiraan Rp${rupiah.format(total)}`;
        }

        if (submitButton) {
            submitButton.disabled = selected.length === 0;
        }
    };

    checkboxes.forEach((checkbox) => checkbox.addEventListener('change', updateCatalogSummary));
    updateCatalogSummary();
}
