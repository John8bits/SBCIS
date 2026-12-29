(() => {
    const sidebar = document.getElementById('sidebar');
    const menu = document.getElementById('mobileMenu');
    const close = document.getElementById('closeAdminMenu');
    const shade = document.querySelector('.nav-shade');
    const main = document.querySelector('.main');
    const compact = matchMedia('(max-width: 800px)');
    const toggle = sidebar.querySelector('[data-settings-toggle]');
    const submenu = document.getElementById('settingsSubmenu');
    const finder = document.getElementById('pageFinder');
    const search = finder.querySelector('input');
    const results = finder.querySelector('nav');
    const trigger = sidebar.querySelector('.find-page');

    // Keep column labels beside values when mobile records stack vertically.
    document.querySelectorAll('[data-server-paginated] table, .dashboard-page .ov-table, .municipality-table').forEach(table => {
        const headings = [...table.querySelectorAll('thead th')].map(th => th.textContent.trim());
        if (!headings.length || !table.tBodies.length) return;
        for (const row of table.tBodies[0].rows) {
            if (row.cells.length !== headings.length) return;
            [...row.cells].forEach((cell, i) => { cell.dataset.field = headings[i]; });
        }
        table.classList.add('admin-records');
    });

    // Keep all dashboard sections in the document for printing and non-scripted navigation.
    const sections = document.querySelector('.dashboard-links');
    if (sections) {
        const links = [...sections.querySelectorAll('a')];
        function showSection() {
            const current = links.find(link => link.hash === location.hash) || links[0];
            for (const link of links) {
                const active = link === current;
                document.getElementById(link.hash.slice(1)).hidden = !active;
                if (active) link.setAttribute('aria-current', 'location');
                else link.removeAttribute('aria-current');
            }
        }
        sections.addEventListener('click', event => {
            const link = event.target.closest('a');
            if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            if (link.hash !== location.hash) history.pushState(null, '', link.hash);
            showSection();
        });
        window.addEventListener('hashchange', showSection);
        showSection();
    }

    function setMenu(open) {
        menu.setAttribute('aria-expanded', String(open));
        sidebar.classList.toggle('open', open);
        sidebar.inert = compact.matches && !open;
        main.inert = open;
        shade.hidden = !open;
        document.body.classList.toggle('nav-open', open);
        if (open) close.focus();
    }
    function dismiss() {
        setMenu(false);
        menu.focus();
    }
    menu.addEventListener('click', () => setMenu(true));
    close.addEventListener('click', dismiss);
    shade.addEventListener('click', dismiss);
    compact.addEventListener('change', () => setMenu(false));
    setMenu(false);
    toggle.addEventListener('click', () => {
        const open = submenu.classList.toggle('open');
        toggle.setAttribute('aria-expanded', String(open));
        submenu.inert = !open;
        if (open) {
            window.setTimeout(() => submenu.scrollIntoView({ block: 'nearest', behavior: 'smooth' }), 140);
        }
    });
    submenu.inert = !submenu.classList.contains('open');

    // Immediate, clean active feedback on click before page navigation completes.
    sidebar.querySelector('.sidebar-nav')?.addEventListener('click', event => {
        const link = event.target.closest('a.nav-item, a.nav-subitem');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
        sidebar.querySelectorAll('.sidebar-nav .active').forEach(el => {
            el.classList.remove('active');
            el.removeAttribute('aria-current');
        });
        link.classList.add('active');
        link.setAttribute('aria-current', 'page');
        if (link.classList.contains('nav-subitem')) {
            toggle.classList.add('active');
        }
    });

    sidebar.querySelector('[aria-current]')?.scrollIntoView({block: 'nearest'});

    // Only expose destinations rendered for the current administrator.
    sidebar.querySelectorAll('.sidebar-nav a').forEach(link => {
        const item = document.createElement('a');
        item.href = link.getAttribute('href') || '#';
        item.dataset.keywords = link.dataset.keywords || '';
        const sourceIcon = link.querySelector('i') || toggle.querySelector('i');
        if (sourceIcon) {
            const icon = document.createElement('i');
            icon.className = sourceIcon.className.replace(/\bnav-subicon\b/g, '').trim();
            icon.setAttribute('aria-hidden', 'true');
            item.append(icon);
        }
        const labelText = (link.querySelector('.nav-label') || link.querySelector('span:last-of-type') || link).textContent.trim();
        item.append(document.createTextNode(labelText));
        results.append(item);
    });
    function filter() {
        const words = search.value.toLowerCase().trim().split(/\s+/);
        for (const link of results.children) {
            const text = (link.textContent + ' ' + link.dataset.keywords).toLowerCase();
            link.hidden = !words.every(word => text.includes(word));
        }
        finder.querySelector('p').hidden = !!results.querySelector('a:not([hidden])');
        results.scrollTop = 0;
    }
    function openFinder() {
        search.value = '';
        filter();
        finder.showModal();
        search.focus();
    }
    trigger.addEventListener('click', openFinder);
    finder.querySelector('button').addEventListener('click', () => finder.close());
    finder.addEventListener('click', event => {
        if (event.target === finder) finder.close();
    });
    search.addEventListener('input', filter);
    finder.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            event.preventDefault();
            finder.close();
            return;
        }
        const links = [...results.querySelectorAll('a:not([hidden])')];
        if (!links.length) return;
        if (event.key === 'Enter' && event.target === search) {
            event.preventDefault();
            links[0].click();
        }
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const at = links.indexOf(document.activeElement);
            const next = at + (event.key === 'ArrowDown' ? 1 : -1);
            (at === -1 && next < 0 ? links.at(-1) : links[next] || search).focus();
        }
    });
    document.addEventListener('keydown', event => {
        if (document.querySelector('dialog[open], .swal2-container')) return;
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            openFinder();
        } else if (event.key === 'Escape' && !shade.hidden) {
            dismiss();
        }
    });
})();
