/* FICHIER MAINTENABLE : resources/js/bootstrap.ts */
/* Rôle : fournir une interface ou une logique frontend liée au ERP University. */
/* Maintenance : conserver les types, les états Inertia et les interactions accessibles. */

import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
