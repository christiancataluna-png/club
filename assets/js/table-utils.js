/* Lightweight table utilities: search, filter, sort
   Usage: TableUtils.init({
       container: '#container', // optional
       table: '#tableId',
       search: '#searchInput',
       filter: '#statusFilter',
       sort: '#sortSelect',
       columns: { titleAttr: 'data-title', dateAttr: 'data-submitted', statusAttr: 'data-status' }
   });
*/
var TableUtils = (function(){
    function qs(sel, ctx){ return (ctx||document).querySelector(sel); }
    function qsa(sel, ctx){ return Array.from((ctx||document).querySelectorAll(sel)); }

    function init(cfg){
        if (!cfg || !cfg.table) return;
        var table = qs(cfg.table);
        if (!table) return;
        var tbody = table.querySelector('tbody');
        if (!tbody) return;

        var searchEl = cfg.search ? qs(cfg.search) : null;
        var filterEl = cfg.filter ? qs(cfg.filter) : null;
        var sortEl = cfg.sort ? qs(cfg.sort) : null;

        var titleAttr = (cfg.columns && cfg.columns.titleAttr) || 'data-title';
        var dateAttr = (cfg.columns && cfg.columns.dateAttr) || 'data-submitted';
        var statusAttr = (cfg.columns && cfg.columns.statusAttr) || 'data-status';

        function applyFilters(){
            var q = searchEl && searchEl.value ? searchEl.value.trim().toLowerCase() : '';
            var st = filterEl && filterEl.value ? filterEl.value : '';
            qsa('tr', tbody).forEach(function(tr){
                var title = (tr.getAttribute(titleAttr) || '').toLowerCase();
                var status = tr.getAttribute(statusAttr) || '';
                var matchQ = !q || title.indexOf(q) !== -1;
                var matchS = !st || status === st;
                tr.style.display = (matchQ && matchS) ? '' : 'none';
            });
        }

        function sortRows(mode){
            var rows = qsa('tr', tbody).filter(r => r.style.display !== 'none');
            var comp;
            if (mode === 'submitted_desc') comp = (a,b) => new Date(b.getAttribute(dateAttr)) - new Date(a.getAttribute(dateAttr));
            else if (mode === 'submitted_asc') comp = (a,b) => new Date(a.getAttribute(dateAttr)) - new Date(b.getAttribute(dateAttr));
            else if (mode === 'title_asc') comp = (a,b) => a.getAttribute(titleAttr).localeCompare(b.getAttribute(titleAttr));
            else if (mode === 'title_desc') comp = (a,b) => b.getAttribute(titleAttr).localeCompare(a.getAttribute(titleAttr));
            else return;
            rows.sort(comp);
            rows.forEach(r => tbody.appendChild(r));
        }

        if (searchEl) searchEl.addEventListener('input', applyFilters);
        if (filterEl) filterEl.addEventListener('change', applyFilters);
        if (sortEl) sortEl.addEventListener('change', function(){ sortRows(this.value); });

        // initial state
        applyFilters();
        if (sortEl && sortEl.value) sortRows(sortEl.value);
    }

    return { init: init };
})();
