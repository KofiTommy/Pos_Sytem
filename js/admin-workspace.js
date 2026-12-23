(function () {
    const sidebar = document.getElementById('workspaceSidebar');
    const button = document.getElementById('workspaceMenuButton');
    const closeButton = document.getElementById('workspaceCloseButton');
    const backdrop = document.getElementById('workspaceBackdrop');
    if (!sidebar || !button) return;
    const desktop = window.matchMedia('(min-width: 1200px)');
    function setOpen(open, returnFocus = false) {
        sidebar.classList.toggle('is-open', open);
        document.body.classList.toggle('workspace-menu-open', open);
        button.setAttribute('aria-expanded', String(open));
        backdrop.hidden = !open;
        sidebar.inert = !desktop.matches && !open;
        sidebar.setAttribute('role', open && !desktop.matches ? 'dialog' : 'complementary');
        if (open && !desktop.matches) sidebar.setAttribute('aria-modal', 'true');
        else sidebar.removeAttribute('aria-modal');
        if (open) window.setTimeout(() => { if (sidebar.classList.contains('is-open')) closeButton.focus(); }, 220);
        else if (returnFocus) button.focus();
    }
    button.addEventListener('click', () => setOpen(!sidebar.classList.contains('is-open')));
    closeButton.addEventListener('click', () => setOpen(false, true));
    backdrop.addEventListener('click', () => setOpen(false, true));
    sidebar.addEventListener('click', event => { if (event.target.closest('a') && !desktop.matches) setOpen(false); });
    document.addEventListener('keydown', event => {
        if (!sidebar.classList.contains('is-open') || desktop.matches) return;
        if (event.key === 'Escape') { setOpen(false, true); return; }
        if (event.key !== 'Tab') return;
        const links = Array.from(sidebar.querySelectorAll('a, button')).filter(el => el.getClientRects().length);
        const first = links[0], last = links[links.length - 1];
        if (!sidebar.contains(document.activeElement)) { event.preventDefault(); (event.shiftKey ? last : first).focus(); return; }
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    });
    desktop.addEventListener('change', () => setOpen(false));
    setOpen(false);
    function revealSection() {
        const target = document.getElementById(window.location.hash.slice(1));
        if (!target) return;
        if (target.tagName === 'DETAILS') target.open = true;
        let ancestor = target.parentElement;
        while (ancestor) { if (ancestor.tagName === 'DETAILS') ancestor.open = true; ancestor = ancestor.parentElement; }
        window.requestAnimationFrame(() => target.scrollIntoView({ block: 'start' }));
    }
    window.addEventListener('hashchange', revealSection);
    document.addEventListener('click', event => {
        const link = event.target.closest('a[href]');
        if (!link) return;
        const destination = new URL(link.href, window.location.href);
        if (destination.pathname === window.location.pathname && destination.hash) window.requestAnimationFrame(revealSection);
    });
    revealSection();
    const main = document.getElementById('workspaceContent');
    function labelTables() {
        main.querySelectorAll('table.table').forEach(table => {
            if (table.classList.contains('dashboard-mobile-table') || table.classList.contains('audit-mobile-table')) return;
            table.classList.add('workspace-list-table');
            const labels=Array.from(table.querySelectorAll('thead th')).map(th=>th.textContent.trim());
            table.querySelectorAll('tbody tr').forEach(row=>Array.from(row.cells).forEach((cell,index)=>{if(cell.colSpan===1)cell.dataset.label=labels[index]||'';}));
        });
    }
    if(main){
        labelTables();
        let queued=false;
        new MutationObserver(()=>{if(!queued){queued=true;requestAnimationFrame(()=>{queued=false;labelTables();});}}).observe(main,{childList:true,subtree:true});
    }
})();
