import './bootstrap';
import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import shopFilters from './shop-filters';
import quoteStore from './quote-store';

window.Alpine = Alpine;
Alpine.plugin(collapse);
Alpine.data('shopFilters', shopFilters);
Alpine.store('quote', quoteStore);
Alpine.start();
