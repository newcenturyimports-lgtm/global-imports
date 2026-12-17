import './bootstrap';
import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import shopFilters from './shop-filters';
import quoteStore from './quote-store';
import { reportProblem } from './report-problem';

window.Alpine = Alpine;
window.reportProblem = reportProblem;
Alpine.plugin(collapse);
Alpine.data('shopFilters', shopFilters);
Alpine.store('quote', quoteStore);
Alpine.start();
