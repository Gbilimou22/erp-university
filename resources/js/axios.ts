/* Rôle du fichier : configuration Axios partagée pour les échanges HTTP avec Laravel.
   MAINTENANCE : conserver l’en-tête XMLHttpRequest et utiliser les composants Tailwind/DaisyUI pour les retours visuels. */
import axios from 'axios';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
