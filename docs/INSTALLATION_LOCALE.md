<!-- Rôle de la documentation : docs/INSTALLATION_LOCALE.md — expliquer clairement une partie du ERP University aux développeurs et exploitants. -->
<!-- Maintenance : mettre à jour ce document lors de tout changement d’architecture, de procédure ou de règle métier. -->

# Installation locale sous Windows

Ce guide prépare un environnement de développement. Il ne configure pas un serveur de production.

## Prérequis

- PHP 8.2 ou plus récent, avec les extensions `pdo_pgsql`, `mbstring`, `openssl`, `fileinfo`, `zip` et `xml` activées.
- Composer 2.
- Node.js et npm.
- PostgreSQL 17 ou plus récent, démarré en local.

Vérifie les outils dans PowerShell :

```powershell
php -v
php -m | Select-String pdo_pgsql
composer --version
node --version
npm --version
psql --version
```

## Créer la base et son utilisateur

Dans pgAdmin (Query Tool connecté à la base `postgres` en tant qu’administrateur), exécute :

```sql
CREATE ROLE university_erp LOGIN PASSWORD 'local-dev-password';
CREATE DATABASE university_erp OWNER university_erp;
```

Si le rôle ou la base existent déjà, ne recrée pas l’objet : vérifie son propriétaire et utilise le mot de passe configuré dans `.env`.

Le mot de passe ci-dessus est un exemple réservé au développement local. Remplace-le par un mot de passe robuste et mets la même valeur dans `.env` avant toute utilisation durable. Ne réutilise jamais ces identifiants en production.

## Installer l’application

```powershell
Copy-Item .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
```

### Peupler la base pour un test rapide

`php artisan migrate --seed` crée le compte administrateur, les permissions, la structure académique de départ et 120 étudiants de démonstration. La structure et l’année universitaire manquantes sont initialisées automatiquement sur une base vide.

Pour ajouter le jeu de test étendu (1 000 enregistrements métiers répartis entre 20 facultés, départements et filières), exécute depuis le dossier du projet :

```powershell
php artisan db:seed --class=SyntheticErpDatasetSeeder
php artisan db:seed --class=SyntheticAcademicStructureSeeder
```

Ces commandes sont réservées aux environnements `local` et `testing` et sont répétables sans créer de doublons. N’utilise pas le jeu de test étendu sur une base de production.

Pour supprimer ces données de test tout en conservant la structure initiale et les autres données de la base :

```powershell
php artisan db:seed --class=ClearSyntheticErpDatasetSeeder
```

Le nettoyage est limité aux enregistrements du jeu de test étendu; il s’exécute dans une transaction et s’arrête si des données académiques dépendantes nécessitent une vérification. Il conserve les données de démonstration initiales et les autres données de la base. N’utilise pas `php artisan migrate:fresh` pour ce nettoyage : cette commande supprime toutes les tables et leurs données.

À la création d’un compte étudiant ou enseignant, l’application envoie un lien de définition du mot de passe à l’adresse fournie. L’utilisateur choisit son mot de passe depuis ce lien ; cette action confirme qu’il a accès à la boîte mail. Le lien expire après 60 minutes (valeur `expire` de `config/auth.php`) et ne peut être utilisé qu’une seule fois. La même procédure est disponible depuis « Mot de passe oublié ? » et la réponse ne révèle pas si l’adresse correspond à un compte.

En local, `.env` utilise `MAIL_MAILER=log` : aucun e-mail ne part réellement et le lien est écrit dans `storage/logs/laravel.log`. Pour envoyer des messages réels, configurez le transport du fournisseur choisi dans `.env` (`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` et `APP_URL`), puis exécutez `php artisan config:clear` ou reconstruisez le cache de configuration. Ne placez jamais les identifiants SMTP dans Git. Le portail parent est encore une maquette et ne possède pas de parcours de création de compte.

Le fichier `.env` est ignoré par Git. Il contient les paramètres locaux et la clé de chiffrement de l’application ; ne le partage pas.

Pour lancer le serveur web et Vite dans deux terminaux PowerShell :

```powershell
php artisan serve
```

```powershell
npm run dev
```

Sur une nouvelle base, le seeder administrateur crée `admin@university.edu` avec le mot de passe initial documenté par l’équipe d’installation. Change-le dès la première connexion. N’utilise pas ce compte ni ces données de démonstration en production.

## Sauvegarder la base locale

Depuis le dossier du projet, cette commande crée un fichier SQL dans le dossier courant :

```powershell
pg_dump -h 127.0.0.1 -p 5433 -U university_erp -d university_erp -F c -f university_erp-backup.dump
```

Garde la sauvegarde dans un emplacement sûr, séparé du dépôt. La base PostgreSQL locale ne remplace pas une sauvegarde.

## Reprendre les données de l’ancien PC

Les migrations permettent de recréer le schéma, mais elles ne recréent pas les données qui se trouvaient sur l’ancienne machine. Si tu as un export `.sql` ou `.dump`, conserve-le et restaure-le dans une base vide avant de reprendre le travail. N’exécute pas `migrate:fresh` sur une base contenant des données à garder : cette commande supprime les tables.

Si aucune sauvegarde n’a été faite et que l’ancien ordinateur est encore accessible, exporte sa base avant de poursuivre les changements de données.
