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
