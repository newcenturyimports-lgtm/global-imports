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
            item.el.classList.toggle('hidden', !ok);
            if (ok) visible.push(item);
        });

        visible.sort(this.comparator())
            .forEach((item, i) => { item.el.style.order = i; });

        this.count = visible.length;
    },

    clearAll() {
        this.q = '';
        this.brands = [];
        this.categories = [];
        this.origins = [];
    },

    remove(type, value) {
        if (type === 'q') { this.q = ''; return; }
        this[type] = this[type].filter((v) => v !== value);
    },
});
