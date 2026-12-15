import './bootstrap';

document.addEventListener('alpine:init', () => {
    Alpine.data('ganttChart', () => ({
        tooltip: { open: false, x: 0, y: 0, data: {} },

        /**
         * Geser area timeline horizontal sehingga kolom tanggal target terlihat.
         * Dipakai saat baris tahap/pelaporan di panel kiri diklik.
         */
        scrollToDate(left) {
            const scroller = this.$root?.querySelector('[data-gantt-scroller]')
                ?? document.querySelector('[data-gantt-scroller]');
            if (!scroller) return;

            const panelWidth = scroller.querySelector('[data-gantt-left-panel]')?.offsetWidth ?? 0;
            const visibleWidth = Math.max(0, scroller.clientWidth - panelWidth);
            const target = Math.max(0, left - panelWidth - Math.max(0, visibleWidth / 2));

            const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches ?? false;
            scroller.scrollTo({ left: target, behavior: reduceMotion ? 'auto' : 'smooth' });
        },

        showTooltip(event, data) {
            const width = 288;
            const height = 220;
            const rect = event.currentTarget?.getBoundingClientRect?.();
            const clientX = typeof event.clientX === 'number' && event.clientX > 0
                ? event.clientX
                : (rect ? rect.left + rect.width / 2 : window.innerWidth / 2);
            const clientY = typeof event.clientY === 'number' && event.clientY > 0
                ? event.clientY
                : (rect ? rect.top + rect.height / 2 : window.innerHeight / 2);

            let x = clientX + 14;
            let y = clientY + 14;

            if (x + width > window.innerWidth - 12) {
                x = Math.max(12, clientX - width - 14);
            }
            if (y + height > window.innerHeight - 12) {
                y = Math.max(12, clientY - height - 14);
            }

            this.tooltip = { open: true, x, y, data: data || {} };
        },

        hideTooltip() {
            this.tooltip.open = false;
        },
    }));

    Alpine.data('chartComponent', (config) => ({
        chart: null,

        init() {
            if (typeof Chart === 'undefined') return;

            const defaults = {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { intersect: false },
                plugins: {
                    legend: {
                        labels: {
                            font: { family: 'Plus Jakarta Sans', size: 12 },
                            boxWidth: 12,
                            boxHeight: 8,
                            padding: 12,
                        },
                    },
                    tooltip: {
                        bodyFont: { family: 'Plus Jakarta Sans', size: 12 },
                        titleFont: { family: 'Plus Jakarta Sans', size: 13, weight: 'bold' },
                        padding: 10,
                        boxPadding: 4,
                    },
                },
            };

            this.chart = new Chart(this.$el, {
                type: config.type,
                data: { labels: config.labels, datasets: config.datasets },
                options: Object.assign(defaults, config.options || {}),
            });
        },
    }));

    Alpine.data('searchableTable', (config) => ({
        columns: config.columns || [],
        rows: config.rows || [],
        perPage: config.perPage || 10,
        perPageOptions: config.perPageOptions || [5, 10, 25, 50, 100],
        empty: config.empty || 'Tidak ada data.',
        searchPlaceholder: config.searchPlaceholder || 'Cari...',
        page: 1,
        filters: {},

        init() {
            this.columns.forEach(col => {
                this.filters[col.key] = '';
            });
        },

        get filteredRows() {
            return this.rows.filter(row => {
                return this.columns.every(col => {
                    const q = (this.filters[col.key] || '').toLowerCase().trim();
                    if (!q) return true;
                    return String(row[col.key] ?? '').toLowerCase().includes(q);
                });
            });
        },

        get totalPages() {
            return Math.max(1, Math.ceil(this.filteredRows.length / this.perPage));
        },

        get pagedRows() {
            const start = (this.page - 1) * this.perPage;
            return this.filteredRows.slice(start, start + this.perPage);
        },

        get start() {
            return this.filteredRows.length === 0 ? 0 : (this.page - 1) * this.perPage + 1;
        },

        get end() {
            return Math.min(this.page * this.perPage, this.filteredRows.length);
        },

        get pageNumbers() {
            const total = this.totalPages;
            const current = this.page;
            const pages = [];
            const start = Math.max(1, current - 2);
            const end = Math.min(total, current + 2);
            for (let p = start; p <= end; p++) pages.push(p);
            return pages;
        },

        go(page) {
            this.page = Math.min(Math.max(1, page), this.totalPages);
        },

        prev() {
            this.go(this.page - 1);
        },

        next() {
            this.go(this.page + 1);
        },
    }));
});
