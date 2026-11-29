import './bootstrap';
import Alpine from 'alpinejs';
import shopFilters from './shop-filters';

window.Alpine = Alpine;
Alpine.data('shopFilters', shopFilters);
Alpine.start();
