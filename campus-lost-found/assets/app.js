(() => {
    const searchInput = document.querySelector('#item-search');
    const grid = document.querySelector('#items-grid');
    const countLabel = document.querySelector('#results-count');

    if (searchInput && grid && countLabel) {
        const cards = Array.from(grid.querySelectorAll('.item-card'));
        const emptyState = document.querySelector('#no-results');
        let activeCategory = 'All items';

        const filterItems = () => {
            const query = searchInput.value.trim().toLowerCase();
            let visible = 0;
            cards.forEach((card) => {
                const matchesCategory = activeCategory === 'All items' || card.dataset.category === activeCategory;
                const matchesQuery = (card.dataset.search || '').includes(query);
                card.hidden = !(matchesCategory && matchesQuery);
                if (!card.hidden) visible += 1;
            });
            countLabel.textContent = `${visible} ${visible === 1 ? 'item' : 'items'}`;
            if (emptyState) emptyState.hidden = visible !== 0;
        };

        document.querySelectorAll('.filter-chip').forEach((button) => {
            button.addEventListener('click', () => {
                activeCategory = button.dataset.category || 'All items';
                document.querySelectorAll('.filter-chip').forEach((chip) => {
                    const selected = chip === button;
                    chip.classList.toggle('is-active', selected);
                    chip.setAttribute('aria-pressed', String(selected));
                });
                filterItems();
            });
        });
        searchInput.addEventListener('input', filterItems);
        document.addEventListener('keydown', (event) => {
            if (event.key === '/' && !['INPUT', 'TEXTAREA'].includes(document.activeElement.tagName)) {
                event.preventDefault();
                searchInput.focus();
            }
        });
    }

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });
})();
