import './bootstrap';
import Alpine from 'alpinejs';
import shopFilters from './shop-filters';
import quoteStore from './quote-store';

window.Alpine = Alpine;
Alpine.data('shopFilters', shopFilters);
Alpine.store('quote', quoteStore);
Alpine.start();
