# Rôle : configurer le port Render et lancer les processus supervisés de l’application.
# Maintenance : conserver les écritures de configuration reproductibles et échouant explicitement.

#!/bin/sh
set -e

# Utiliser le port fourni par Render
PORT="${PORT:-10000}"

# Configurer Apache sur le port Render
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" \
    /etc/apache2/sites-available/000-default.conf

# Vérifier la configuration Apache
apache2ctl configtest

# Superviser Apache, le scheduler Laravel et le serveur SSR.
exec /usr/bin/supervisord -n -c /etc/supervisor/conf.d/erp.conf