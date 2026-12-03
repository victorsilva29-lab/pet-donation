document.querySelectorAll('.table-responsive table').forEach((table) => {
    const labels = [...table.querySelectorAll('thead th')].map((cell) => cell.textContent.trim());
    table.classList.add('mobile-table');
    table.querySelectorAll('tbody tr').forEach((row) => {
        [...row.children].forEach((cell, index) => {
            if (!cell.hasAttribute('colspan')) cell.dataset.label = labels[index] || '';
        });
    });
});
