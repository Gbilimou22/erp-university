// Configure le client HTTP partagé utilisé pour les échanges avec Laravel.
import axios from 'axios';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
