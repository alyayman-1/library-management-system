// Apply the saved palette before the first paint, even on form redirects.
(() => {
    const key = 'folio.theme';
    const root = document.documentElement;
    function apply(mode) {
        root.dataset.theme = mode === 'dark' ? 'dark' : 'light';
        document.querySelectorAll('.theme-switch button').forEach(button => {
            button.setAttribute('aria-pressed', String(button.value === root.dataset.theme));
        });
    }
    apply('light');
    try { apply(localStorage.getItem(key)); } catch { /* Private browsing */ }
    // Reuse the actual column labels, including role-dependent columns.
    document.addEventListener('DOMContentLoaded', () => {
        for (const table of document.querySelectorAll('.app .table-wrap table')) {
            const headings = [...table.querySelectorAll('th')];
            if (headings.length < 4) continue;
            for (const cell of table.querySelectorAll('td:not([colspan])')) {
                cell.dataset.label = headings[cell.cellIndex]?.textContent.trim() || 'Action';
            }
            table.classList.add('stacked');
        }
    });
    window.addEventListener('storage', event => {
        if (event.key === key) apply(event.newValue);
    });

    document.addEventListener('DOMContentLoaded', () => {
        const slot = document.querySelector('.theme-switch');
        if (!slot) return;
        slot.innerHTML = `
            <button type="button" value="light" aria-label="Light mode" title="Light mode">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/>
                <path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/></svg>
                <span>Light</span>
            </button>
            <button type="button" value="dark" aria-label="Dark mode" title="Dark mode">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 14A9.2 9.2 0 0 1 10 3a9.2 9.2 0 1 0 11 11Z"/></svg>
                <span>Dark</span>
            </button>`;
        apply(root.dataset.theme);
        slot.addEventListener('click', event => {
            const button = event.target.closest('button');
            if (!button) return;
            apply(button.value);
            try { localStorage.setItem(key, button.value); } catch { /* Use this page only */ }
        });
    });
})();
