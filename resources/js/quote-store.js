/**
 * The quote list: products a customer has collected but not yet submitted.
 *
 * Kept in localStorage rather than the session so the list survives a closed
 * tab — a wholesale buyer typically builds a list over more than one sitting.
 */
const KEY = 'gm.quote.v1';

// Set by the layout from the server's Stripe config, so the "Pay now" button
// never appears on a site that can't take payments yet.
const paymentsOn = document.querySelector('meta[name="gm-payments"]')?.content === 'on';

const load = () => {
    try {
        const parsed = JSON.parse(localStorage.getItem(KEY) || '[]');
        if (!Array.isArray(parsed)) return [];
        return parsed
            .filter((i) => i && typeof i.slug === 'string' && i.slug)
            .map((i) => ({ ...i, qty: Math.max(1, Math.min(9999, parseInt(i.qty, 10) || 1)) }));
    } catch {
        // Private browsing, cleared site data, or hand-edited JSON.
        return [];
    }
};

export default {
    items: load(),
    open: false,
    justAdded: null,

    // Distinct products, which is what the header badge should show — a buyer
    // asking for 50 cases of one item hasn't got 50 things in their list.
    get lines() {
        return this.items.length;
    },

    get units() {
        return this.items.reduce((n, i) => n + i.qty, 0);
    },

    // Only a list where every product has a price can be paid for online;
    // anything else has to go through a quote. The server checks again.
    get payable() {
        return paymentsOn && this.allPriced;
    },

    get paymentsOn() {
        return paymentsOn;
    },

    get allPriced() {
        return this.items.length > 0 && this.items.every((i) => Number.isInteger(i.cents) && i.cents > 0);
    },

    // Items with no online price (added before pricing, or since unpriced).
    // They can't be paid for, so the cart offers to take them out.
    get unpricedCount() {
        return this.items.filter((i) => !(Number.isInteger(i.cents) && i.cents > 0)).length;
    },

    removeUnpriced() {
        this.items = this.items.filter((i) => Number.isInteger(i.cents) && i.cents > 0);
        this.persist();
    },

    get totalCents() {
        return this.items.reduce((n, i) => n + (i.cents || 0) * i.qty, 0);
    },

    money(cents) {
        return '$' + (cents / 100).toFixed(2);
    },

    has(slug) {
        return this.items.some((i) => i.slug === slug);
    },

    qtyOf(slug) {
        return this.items.find((i) => i.slug === slug)?.qty ?? 0;
    },

    add(line) {
        const existing = this.items.find((i) => i.slug === line.slug);

        if (existing) {
            // Refresh name/price too, in case they changed since it was first added.
            Object.assign(existing, line, { qty: existing.qty + 1 });
        } else {
            this.items.push({ ...line, qty: 1 });
        }

        this.persist();
        this.flash(line.slug);
    },

    setQty(slug, value) {
        const item = this.items.find((i) => i.slug === slug);
        if (!item) return;

        const n = parseInt(value, 10);
        item.qty = Number.isFinite(n) ? Math.max(1, Math.min(9999, n)) : 1;
        this.persist();
    },

    bump(slug, delta) {
        const item = this.items.find((i) => i.slug === slug);
        if (item) this.setQty(slug, item.qty + delta);
    },

    remove(slug) {
        this.items = this.items.filter((i) => i.slug !== slug);
        this.persist();
    },

    clear() {
        this.items = [];
        this.persist();
    },

    // A brief confirmation on the header badge instead of yanking the drawer
    // open on every click, which would interrupt someone adding several items.
    flash(slug) {
        this.justAdded = slug;
        clearTimeout(this._flashTimer);
        this._flashTimer = setTimeout(() => { this.justAdded = null; }, 1600);
    },

    persist() {
        try {
            localStorage.setItem(KEY, JSON.stringify(this.items));
        } catch {
            // Storage unavailable or full — the list still works for this page.
        }
    },

    // What the quote form posts: slug and quantity only. Names and images are
    // re-read from the database on submit so a tampered payload can't inject
    // its own product text into the email we send ourselves.
    payload() {
        return JSON.stringify(this.items.map(({ slug, qty }) => ({ slug, qty })));
    },
};
