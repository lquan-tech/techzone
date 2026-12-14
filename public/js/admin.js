const rows = document.querySelector('[data-options]');
if (rows) {
    const form = rows.closest('form');
    const updateStock = () => {
        const stocks = [...rows.querySelectorAll('input[name$="[stock]"]')];
        const total = stocks.reduce((sum, input) => sum + Number(input.value), 0);
        const shared = Number(form.elements.stock.value);
        const limit = Math.min(shared, total);
        form.querySelector('[data-stock-summary]').textContent = stocks.length
            ? `Tổng các phiên bản: ${total} · Có thể bán tối đa ${limit} máy.${shared > total ? ' Còn ' + (shared - total) + ' máy chưa phân bổ.' : ''}`
            : '';
    };
    form.addEventListener('input', updateStock);
    updateStock();
    let index = rows.children.length;
    document.querySelector('[data-add-option]').addEventListener('click', () => {
        const row = document.querySelector('#variant-row').content.cloneNode(true);
        row.querySelectorAll('input').forEach(input => input.name = input.name.replace('INDEX', index));
        index++;
        rows.appendChild(row);
        updateStock();
        rows.lastElementChild.querySelector('input').focus();
    });
    rows.addEventListener('click', e => {
        if (e.target.closest('[data-remove-option]')) {
            e.target.closest('.option-row').remove();
            updateStock();
        }
    });
}

document.querySelectorAll('[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
});
