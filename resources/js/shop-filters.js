/**
 * Client-side filtering + sorting for the shop grid.
 *
 * Every product is rendered server-side; this only toggles visibility and
 * reorders via the CSS `order` property, so narrowing the list costs no
 * round trip and never loses scroll position.
 */
export default (initial = {}) => ({
    q: initial.q || '',
    brands: initial.brands || [],
    categories: initial.categories || [],
    origins: initial.origins || [],
    sort: 'best',
    brandQuery: '',
    showAllBrands: false,
    showAllOrigins: false,
    count: 0,
    shown: 0,
    // How many matching products are revealed at once. Everything is in the
    // DOM already; this only caps what is displayed so the first paint isn't
    // 120 cards deep.
    PAGE: 60, // divides evenly into 2–6 columns, so the last row is never ragged
    limit: 40,
    items: [],

    init() {
        // Query $el, not $refs — Alpine hasn't walked the descendants yet when
        // a component's init() runs, so $refs.grid would still be undefined.
        this.items = Array.from(this.$el.querySelectorAll('[data-product]')).map((el, index) => ({
            el,
            index,
            name: (el.dataset.name || '').toLowerCase(),
            short: (el.dataset.short || '').toLowerCase(),
            brand: el.dataset.brand || '',
            brandName: (el.dataset.brandName || '').toLowerCase(),
            category: el.dataset.category || '',
            origin: el.dataset.origin || '',
            id: parseInt(el.dataset.id, 10) || 0,
            price: el.dataset.price ? parseFloat(el.dataset.price) : null,
        }));
        this.count = this.items.length;

        // A new result set starts from the top again, otherwise narrowing to
        // six products would still show a spent "Load more".
        ['q', 'brands', 'categories', 'origins', 'sort'].forEach((prop) => {
            this.$watch(prop, () => { this.limit = this.PAGE; });
        });
    },

    get hasFilters() {
        return this.q.trim() !== '' || this.brands.length > 0
            || this.categories.length > 0 || this.origins.length > 0;
    },

    matches(item) {
        const q = this.q.trim().toLowerCase();
        if (q && !item.name.includes(q) && !item.short.includes(q) && !item.brandName.includes(q)) {
            return false;
        }
        if (this.brands.length && !this.brands.includes(item.brand)) return false;
        if (this.categories.length && !this.categories.includes(item.category)) return false;
        if (this.origins.length && !this.origins.includes(item.origin)) return false;
        return true;
    },

    // Products without a price sort to the end whichever direction you pick,
    // rather than pretending they're free.
    comparator() {
        switch (this.sort) {
            case 'name':
                return (a, b) => a.name.localeCompare(b.name);
            case 'price-asc':
                return (a, b) =>
                    (a.price ?? Infinity) - (b.price ?? Infinity) || a.index - b.index;
            case 'price-desc':
                return (a, b) =>
                    (b.price ?? -Infinity) - (a.price ?? -Infinity) || a.index - b.index;
            // Rows are inserted in catalogue order, so a higher id is a later arrival.
            case 'newest':
                return (a, b) => b.id - a.id || a.index - b.index;
            default:
                return (a, b) => a.index - b.index;
        }
    },

    apply() {
        const visible = [];
        this.items.forEach((item) => {
            const ok = this.matches(item);
            if (ok) visible.push(item);
            else item.el.classList.add('hidden');
        });

        visible.sort(this.comparator());

        // Sort first, then cap: the cap has to fall on the sorted order, or
        // switching to "price: low to high" would page through the wrong 40.
        visible.forEach((item, i) => {
            item.el.style.order = i;
            item.el.classList.toggle('hidden', i >= this.limit);
        });

        this.count = visible.length;
        this.shown = Math.min(visible.length, this.limit);
    },

    clearAll() {
        this.q = '';
        this.brands = [];
        this.categories = [];
        this.origins = [];
    },

    // Used by the category shortcuts, which share state with the sidebar
    // checkboxes rather than keeping a second copy of it.
    toggle(type, value) {
        this[type] = this[type].includes(value)
            ? this[type].filter((v) => v !== value)
            : [...this[type], value];
    },

    loadMore() {
        this.limit += this.PAGE;
    },

    remove(type, value) {
        if (type === 'q') { this.q = ''; return; }
        this[type] = this[type].filter((v) => v !== value);
    },
});
