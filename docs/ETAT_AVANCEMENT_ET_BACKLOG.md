<!-- Rôle de la documentation : docs/ETAT_AVANCEMENT_ET_BACKLOG.md — expliquer clairement une partie du ERP University aux développeurs et exploitants. -->
<!-- Maintenance : mettre à jour ce document lors de tout changement d’architecture, de procédure ou de règle métier. -->

# État d’avancement et backlog — University ERP

**Date de l’audit :** 5 décembre 2026

**Notifications internes généralisées — 5 décembre 2026 :** le centre partagé couvre maintenant les événements métier qui appellent réellement une action ou informent un utilisateur d’un résultat : demandes et pièces d’admission, revues départementales, approbations Finance, paiement/solde/activation d’inscription, réinscription et changements de parcours/groupe/statut, publication des notes, lancement d’évaluation, ressources et annonces ciblées, changements de planning, corrections de présence, campagnes d’évaluation pédagogique et demandes d’actes. Les alertes d’équipe sont ciblées par permission et, pour les admissions, par périmètre départemental; les résultats vont au demandeur, à l’étudiant ou à l’enseignant concerné. Les enseignants conservent leur panneau existant pour les notes publiées; le centre reçoit les autres alertes sans doublon. Les notifications restent internes, minimales et liées à des routes protégées : aucun mot de passe, motif confidentiel ou montant de paiement n’est ajouté aux messages. Les opérations CRUD ordinaires ne produisent pas d’alerte, et aucun e-mail/SMS/push n’est ajouté. Les candidats d’admission sans compte étudiant ne peuvent pas recevoir de notification interne de décision; la candidature publique et son canal d’information restent à concevoir.

**Limite d’accès :** les alertes d’un étudiant dont le compte est désactivé (par exemple après abandon/exclusion) sont conservées en base, mais ne sont pas consultables dans le portail tant que le compte n’est pas réactivé.

**Validation des notifications ERP — 5 décembre 2026 :** 48 tests ciblés / 897 assertions réussis, couvrant les notifications multi-rôle, le respect du périmètre, le parcours étudiant, les décisions Finance, la publication des notes, les admissions, les évaluations en ligne et les demandes d’actes. `npm run build` (TypeScript, client Vite et SSR), Pint ciblé et `git diff --check` réussis. La suite complète n’a pas été relancée.

**Mise à jour du portail étudiant :** ajout de trois vues en lecture seule : historique personnel des inscriptions et changements de parcours, présences uniquement pour les appels clôturés, et pièces/actes déjà enregistrés dans le dossier. Le portail permet désormais de demander un certificat de scolarité, un relevé de notes ou une attestation de réussite; l’admin ou la scolarité téléverse le PDF final et saisit la référence officielle existante, ou refuse avec un motif visible dans le dossier étudiant. Les demandes identiques en attente sont bloquées et les traitements sont audités. Le statut public des candidatures associées est affiché sans raison de décision ni note interne. Les téléchargements contrôlent côté serveur que le document appartient au compte étudiant. Un agent registrar peut être désigné pour une demande; tant qu’elle reste dans la file, les agents habilités reçoivent l’alerte, puis seul l’agent assigné (ou un admin) peut la traiter. Le centre de notifications interne permet d’ouvrir et de marquer les alertes comme lues; l’étudiant est averti de la délivrance ou du refus. La permission `student_documents.manage` est accordée à l’admin et à la scolarité; rejouer `RolePermissionSeeder` dans un environnement existant pour actualiser les rôles déjà créés. Aucun e-mail ni SMS automatique, frais d’acte ou paiement en ligne n’est ajouté; la messagerie reste absente.


**Anti-triche des évaluations en ligne — 5 décembre 2026 :** les règles anti-triche sont annoncées et acceptées avant le démarrage. L’application consigne les signaux navigateur activés (onglet masqué, perte de focus, navigation, sortie d’un plein écran facultatif, copier/coller); les doublons rapprochés sont filtrés et la remise avec signalement intervient au troisième signal, sans zéro automatique. La page des résultats expose les types et heures des signaux et permet de marquer le signalement examiné. Les administrateurs, responsables de département dans leur périmètre et enseignants propriétaires peuvent accorder un aménagement à une tentative en cours, avec motif audité. Les coupures réseau ne sont pas des signaux de triche; les réponses se sauvegardent régulièrement, la tentative peut être reprise et l’horloge serveur continue. Aucun média n’est capturé. Les signaux et compteurs sont purgés 30 jours après la publication de la note par la commande planifiée `assessments:purge-anticheat-signals`. Les événements navigateur ne prouvent pas une fraude et restent contournables; toute sanction autre que la remise prévue nécessite une décision humaine selon les règles de l’établissement.

**Documentation du code source — 3 décembre 2026 :** ajout et amélioration de commentaires explicatifs en français dans environ 318 fichiers sources maintenus : application Laravel, interface React/TypeScript, routes, configuration PHP/JavaScript, migrations, seeders, tests et gabarits CSS/Blade. Les commentaires décrivent les responsabilités des composants et fonctions ainsi que les règles métier et blocs non évidents. Aucun comportement applicatif n’a été modifié. Les dépendances tierces, fichiers générés, binaires et formats sans prise en charge des commentaires (notamment JSON et fichiers lock) sont exclus.

**Finalisation Finance & Scolarité — 4 décembre 2026 :** l’espace « Frais et règlements » propose les indicateurs de synthèse (net attendu, encaissé, solde restant, retards), les filtres par statut, année universitaire, type de frais et filière, l’export CSV sécurisé, les reçus numérotés imprimables (`REC-AAAA-NNNNNN`) et le paiement intégral du solde d’une inscription. Les remises manuelles, bourses et exonérations sont saisies dans cette même opération, avec justificatif et audit ; elles restent en attente jusqu’à l’approbation d’un autre compte autorisé, puis doivent être soumises à nouveau avec le règlement intégral. La modification séparée d’un frais est refusée côté serveur. L’ajustement manuel et la remise configurée au barème (`Pourcentage` ou `Montant fixe`) sont exclusifs : un seul mode peut être choisi par règlement intégral. Aucun des deux ne s’applique si un paiement de scolarité par tranche a déjà été enregistré. Les demandes d’annulation et de remboursement ne modifient pas le paiement avant approbation par une autre personne ; les opérations et décisions sont auditées sans supprimer l’historique.

Le suivi des impayés liste les échéances en retard dont le solde est positif, avec ancienneté et historique des relances manuelles et automatiques. Les rappels par e-mail sont prévus à J+1, J+7 et J+14 jours ouvrés (du lundi au vendredi), à 09:00 selon le fuseau de l’application; ils sont adressés uniquement à l’adresse vérifiée d’un compte étudiant actif et s’arrêtent dès que le solde est réglé, que l’inscription est annulée, ou qu’une contestation suspend les relances. Seul un compte Finance habilité peut reprendre les relances après résolution de la contestation. Le journal des envois empêche les doublons et rend les échecs visibles. L’automatisation est désactivée par défaut : il faut configurer un transport e-mail privé et l’activer avec `FINANCE_OVERDUE_REMINDERS_ENABLED=true`, puis faire exécuter le planificateur Laravel (`php artisan schedule:work` ou cron). Aucun SMS n’est envoyé.

Les rapports filtrables regroupent encaissements, remboursements, annulations et remises par période, mode de paiement, filière et année universitaire, avec export CSV. Les clôtures espèces enregistrent par agent et par jour les montants attendus/comptés et l’écart ; elles sont définitives et bloquent les nouveaux mouvements espèces de l’agent pour la journée clôturée. L’approbation des opérations sensibles est réservée aux comptes finance habilités et aux admins, exclut l’auto-approbation et conserve la décision dans l’audit. La sidebar regroupe sous « Finance » les frais, rapports, export CSV, rapprochement de relevé, clôtures et relances. Le rapprochement et les relances disposent de leur écran dédié; l’écran des frais reste centré sur les soldes et règlements. Les liens Finance sont protégés côté serveur : `finance.view` permet la consultation et les rapports, `finance.manage` la saisie et les clôtures, et `finance.approve` l’approbation. Le rôle registrar conserve uniquement `finance.view`. La situation financière et les actions associées restent disponibles dans le dossier étudiant selon les permissions effectives.

**Rapprochement et idempotence Finance :** un utilisateur autorisé à consulter Finance peut importer un CSV (colonnes obligatoires `reference_number`, `amount`, `paid_at`; séparateur virgule, point-virgule ou tabulation; dates `AAAA-MM-JJ` ou `JJ/MM/AAAA`; montants décimaux avec point ou virgule, sans séparateur de milliers sauf espaces de groupement; avec une virgule décimale, utiliser le séparateur CSV point-virgule ou tabulation) sur une période définie. Le rapport compare références, montants et dates, détecte les doublons, références inconnues, paiements annulés/remboursés, écarts de montant/date et paiements ERP absents du relevé. Les importations et leurs lignes sont historisées et auditées; le rapport peut être consulté et exporté. Le fichier source n’est pas conservé et aucun rapprochement ne modifie, ne confirme ni n’annule un paiement. Taille maximale : 5 Mo et 10 000 lignes. Les paiements simples et règlements intégraux utilisent une clé UUID unique persistée en base : une répétition identique retourne le reçu initial, tandis qu’une réutilisation de la clé avec des paramètres différents est refusée.

**Finalisation ciblée de l’espace scolarité — 3 décembre 2026 :** la navigation du registrar mène désormais aux admissions, aux étudiants, à la consultation financière (dans son propre groupe) et à la publication des notes. Le rôle garde `finance.view` sans `finance.manage`; la consultation et les exports restent disponibles, mais les paiements, remises, annulations et remboursements sont réservés aux rôles habilités à gérer Finance. Les routes contrôlent les permissions côté serveur. Avant chaque décision départementale ou finale, le responsable connecté doit ouvrir le dossier et chaque pièce de candidature ; les ouvertures sont journalisées et contrôlées côté serveur. La décision et la vérification d’une pièce restent bloquées tant que la consultation requise n’est pas enregistrée. Les comptes non étudiants affichent un badge bleu devant le nom lorsque l’adresse e-mail est vérifiée ; pour les étudiants, le badge apparaît uniquement lorsque tous les frais de scolarité sont soldés. Le parcours existant admission → étudiant → inscription vérifie l’examen départemental, les pièces requises vérifiées, le verrouillage contre une double conversion, la génération du matricule/frais et l’historique ; les tests couvrent aussi la réinscription par la scolarité. Le code autorise la décision finale de la scolarité après approbation départementale et la publication des notes : ces responsabilités sont celles déjà encodées par `admissions.manage` et `grades.publish`, à confirmer par l’établissement avant toute évolution. L’initialisation du compte passe par un lien e-mail de définition du mot de passe ; aucun mot de passe en clair n’est remis à l’admin, inclus dans l’audit ou renvoyé dans la liste des comptes.

**Dernière évolution — 2 décembre 2026 :** les admins peuvent créer les comptes des responsables du service scolarité depuis « Responsables scolarité ». Le responsable reçoit un lien sécurisé pour vérifier son adresse et définir lui-même son mot de passe avant d’accéder à son espace dans le portail administratif partagé. La navigation est filtrée par permissions et le rôle n’a pas accès aux paramètres ni à la gestion des comptes.

**Dernière évolution — 2 décembre 2026 :** les admins peuvent créer un responsable de département directement dans « Périmètres académiques » en saisissant son nom, son e-mail et son département. Le compte actif reçoit le rôle et les permissions de revue des admissions, son scope est affecté immédiatement, et l’admin reçoit un mot de passe temporaire à transmettre par un canal sécurisé. Le compte exige la vérification de l’adresse e-mail et le changement du mot de passe à la première connexion ; la livraison du lien nécessite un transport e-mail configuré.

**Dernière évolution — 2 décembre 2026 :** la sidebar filtre ses liens selon les permissions effectives du compte. Les responsables ne voient plus les entrées administratives menant à des pages auxquelles leur rôle n’a pas accès.

**Dernière évolution — 2 décembre 2026 :** les périmètres des responsables de faculté/département sont désormais appliqués aux dossiers étudiants, aux groupes, maquettes, enseignements, enseignants, notes et au tableau de bord. Une page réservée aux admins permet d’attribuer ces périmètres ; les modifications sont journalisées et, sans affectation, les responsables concernés n’obtiennent aucune donnée dans ces modules. Admin et scolarité conservent l’accès global.

**Contrôle complémentaire — 2 décembre 2026 :** les 84 routes admin possèdent un contrôle de rôle, puis une permission ou une restriction explicite de rôle. L’audit a aussi corrigé l’absence du trait Sanctum sur le modèle utilisateur : les jetons personnels fonctionnent maintenant, tandis que les routes API étudiantes restent réservées à l’admin. L’endpoint de profil API ne renvoie que l’utilisateur authentifié ; des tests couvrent les jetons admin et le refus d’un étudiant.

**Intégrité admission/inscription — 2 décembre 2026 :** un étudiant ne peut plus supprimer lui-même son compte et effacer en cascade son dossier et ses inscriptions. Le contrôle applicatif explique le refus ; la clé étrangère PostgreSQL interdit aussi la suppression du compte lié. L’archivage administratif conserve l’historique.

**Évolution précédente — 2 décembre 2026 :** l’emblème de la marque universitaire est agrandi à 64 px dans la sidebar ; sa taille sur le portail reste inchangée.

**Évolution précédente — 1er décembre 2026 :** les dates de début et de fin des années universitaires s’affichent désormais au format lisible `JJ/MM/AAAA`, tout en conservant la sérialisation ISO dans les données.

**Évolution précédente — 1er décembre 2026 :** le Dashboard administratif adopte une présentation SaaS claire et responsive, avec un shell partagé plus sobre, un en-tête limité à la date et à l’accès au profil, et des indicateurs alimentés par les données académiques existantes. La tendance mensuelle est explicitement intitulée « nouveaux dossiers étudiants » ; aucune dépense ni réussite n’est affichée sans source/règle métier fiable. Le mode clair/sombre reste pris en charge. Les URL du disque public local sont relatives afin que le logo et les fichiers utilisent l’hôte et le port réellement ouverts.

**Évolution précédente — 1er décembre 2026 :** navigation latérale réorganisée par parcours métier, avec une navigation défilante et les actions du compte maintenues en bas. Le thème clair/sombre reste persistant ; le bouton de connexion est positionné en haut à droite avec une transition sobre qui respecte la préférence de réduction des animations. Le mode sombre utilise une palette légèrement moins saturée sur l’écran de connexion. Le lien public `storage` sert à afficher les images de marque. Les comptes étudiants et enseignants reçoivent un lien individuel pour définir leur mot de passe ; la récupération par e-mail confirme l’adresse lors de la réinitialisation. La livraison réelle des e-mails nécessite un transport SMTP configuré hors du dépôt. Le portail parent reste une maquette sans création de compte.

**Évolution précédente — 1er décembre 2026 :** remplacement du socle Bootstrap résiduel par Tailwind CSS/DaisyUI ; aucune dépendance Bootstrap ni feuille de style Bootstrap n’est chargée, et l’initialisation JavaScript historique `bootstrap.ts` est remplacée par la configuration Axios dédiée.

**Statut général :** démonstrateur fonctionnel avancé, pas encore un ERP prêt pour une exploitation institutionnelle en production.

**Estimation générale :** 45 à 50 % du cahier des charges fonctionnel global.

**Dernières validations — 2 décembre 2026 :** 57 migrations appliquées sur PostgreSQL ; suite complète : 108 tests et 1 164 assertions. `npm run build` réussi (TypeScript, client Vite et SSR).

**Socle des permissions :** migrations rôles/permissions/scopes appliquées, seeder et middleware actifs. Les responsables académiques sont limités à leurs facultés/départements ; les responsables de département voient et examinent seulement les admissions de leur périmètre. La scolarité et les comptes admin conservent l’accès global. Les autres rôles restent contrôlés par leurs permissions métier. Les fichiers privés Laravel exigent une signature.

**Base locale vérifiée :** PostgreSQL, 72 migrations appliquées jusqu’à `2026_12_20_000002_add_assignee_to_student_document_requests_table`. Les migrations du portail enseignant, l’anti-triche et les tables/champs additifs des demandes d’actes ont été appliquées sans remise à zéro de la base.

### Jeu de données synthétique local

Le seeder `SyntheticErpDatasetSeeder` a ajouté exactement 1 000 enregistrements métiers fictifs à la base locale, répartis ainsi :

| Table | Enregistrements |
|---|---:|
| Comptes étudiants et enseignants | 250 |
| Étudiants | 200 |
| Inscriptions | 200 |
| Candidatures d’admission | 100 |
| Matières | 50 |
| Affectations enseignant-matière | 100 |
| Frais étudiants | 100 |

Le seeder `SyntheticAcademicStructureSeeder` a ajouté 20 nouvelles facultés, 20 départements et 20 filières/programmes ; avec la structure initiale, la base compte maintenant 21 de chaque. Les étudiants et inscriptions sont répartis à raison de 9 à 10 par filière, les admissions de 4 à 5 par filière et les matières de 2 à 3 par faculté. Les 1 000 enregistrements métiers restent inchangés ; 20 unités d’enseignement ont été ajoutées pour rattacher les matières aux nouvelles facultés.

Les deux seeders sont additifs, répétables sans doublons, et limités aux environnements `local` et `testing`. Pour créer puis répartir le jeu de données sur une base de développement :

```powershell
php artisan db:seed --class=SyntheticErpDatasetSeeder
php artisan db:seed --class=SyntheticAcademicStructureSeeder
```

Pour ne faire que la répartition sur une base où les 1 000 enregistrements existent déjà, lancer uniquement `php artisan db:seed --class=SyntheticAcademicStructureSeeder`. Ne pas lancer `php artisan db:seed` pour cette opération : le seeder global appelle aussi `CoherentDemoDataSeeder`, qui supprime certains enregistrements de démonstration existants.

## 1. Synthèse technique

### Stack observée

- PHP `^8.2`
- Laravel 12
- Sanctum
- Inertia.js
- React 18
- TypeScript
- Tailwind CSS
- PostgreSQL
- Vite
- Docker / Apache
- Ziggy
- PHPUnit

### Inventaire du dépôt

- 52 modèles Eloquent
- 55 contrôleurs
- 75 pages React
- 72 migrations
- 40 fichiers de tests
- 194 routes (dont 115 routes admin, protégées par permission ou rôle explicite)

### Validation actuelle

- PostgreSQL 18.6 de test : 58 migrations exécutées lors de la suite complète du 2 décembre 2026
- Suite complète sur PostgreSQL de test : 108 tests réussis, 1 164 assertions (2 décembre 2026)
- Tests ciblés les plus récents : admissions et permissions, 15 tests / 181 assertions ; Finance, 21 tests / 508 assertions (4 décembre 2026)
- Build TypeScript, Vite client et SSR réussis après la passe de commentaires
- Syntaxe PHP vérifiée sur 228 fichiers et `git diff --check` réussi après les commentaires
- Pint ciblé passe sur les fichiers PHP concernés ; la base locale compte 70 migrations appliquées après la migration anti-triche

**Validation Finance — 4 décembre 2026 :** 66 migrations appliquées à la base locale ; tests Finance, 21 tests / 508 assertions ; contrôle des routes, 6 tests / 36 assertions ; `npm run build`, Pint ciblé et `git diff --check` réussis. Les relances e-mail automatiques sont désactivées par défaut et ne démarrent qu’après configuration d’un transport privé, activation explicite de la variable d’environnement et exécution du planificateur Laravel.

**Validation du portail enseignant — 4 décembre 2026 :** tests ciblés, 18 tests / 434 assertions ; `npm run build`, Pint ciblé et `git diff --check` réussis. Les tests incluent l’accès aux cinq pages récentes avec le seul rôle enseignant, ainsi que l’affichage des groupes et effectifs admissibles.

**Validation du portail étudiant — notifications et attribution :** 10 tests / 232 assertions ciblés réussis pour le portail et les comptes registrar. `npm run build` (TypeScript, client Vite et SSR), Pint ciblé et `git diff --check` réussis. Les tests couvrent les alertes équipe/demandeur, l’attribution nominative, l’interdiction pour un autre agent de traiter la demande, le marquage propriétaire des notifications, les demandes en attente, l’isolation, les décisions auditées et les téléchargements privés. Les migrations additives sont couvertes par `RefreshDatabase` et appliquées à la base locale sans remise à zéro.


**Validation anti-triche et accès — 5 décembre 2026 :** 12 tests ciblés / 128 assertions réussis sur les tentatives, les évaluations enseignant et les permissions; `npm run build` (TypeScript, client Vite et SSR), Pint ciblé, vérification de la route de signalement et `git diff --check` réussis. La suite complète n’a pas été relancée.

## 2. État d’avancement estimé

| Domaine                        | Avancement | Statut           |
|--------------------------------|------------|------------------|
| Socle technique                | 65 %       | Partiel à solide |
| Authentification               | 70 %       | Avancé           |
| Structure universitaire        | 65 %       | Avancé           |
| Admissions                     | 65 %       | Avancé           |
| Étudiants                      | 65 %       | Avancé           |
| Enseignants                    | 60 %       | Avancé           |
| Emplois du temps               | 65 %       | Avancé           |
| Évaluations et notes           | 55 %       | Amorcé/avancé    |
| Portail étudiant               | 70 %       | Partiel ; paiement en ligne et messagerie absents |
| Portail enseignant             | 45 %       | Socle livré ; couverture du cahier des charges partielle (voir 4.5) |
| Finance                        | 100 %      | Périmètre opérationnel convenu livré (hors exigences institutionnelles futures) |
| Sécurité et permissions        | 25 %       | Insuffisant      |
| Portail parent                 | 10 %       | Maquette         |
| Présences                      | 25 %       | Partiel : appel enseignant et consultation étudiante des séances clôturées |
| Comptabilité                   | 5 %        | Absent           |
| RH                             | 5 %        | Absent           |
| Bibliothèque                   | 0 %        | Absent           |
| Stages                         | 0 %        | Absent           |
| Mémoires                       | 0 %        | Absent           |
| Production et exploitation     | 20 %       | Insuffisant      |
| Cahier des charges global      | 45 %       | Prototype avancé |

## 3. Ce qui est réellement achevé ou solide

### 3.1 Authentification et comptes

- Connexion, déconnexion et profil
- Confirmation de mot de passe
- Vérification d’e-mail
- Mot de passe temporaire imposé à la première connexion
- Création admin des responsables de département avec affectation du scope, permissions d’admission et vérification d’e-mail
- Récupération administrative du compte
- Définition initiale du mot de passe et réinitialisation autonome par lien e-mail à usage unique pour étudiants et enseignants
- Vérification de l’adresse e-mail lors de la définition/réinitialisation du mot de passe
- Compte actif/inactif
- Middleware de rôle
- Inscription publique désactivée ; les comptes sont provisionnés par l’administration

Fichiers principaux :

- `routes/web.php`
- `app/Http/Middleware/EnsureRole.php`
- `app/Http/Middleware/EnsureActive.php`
- `app/Http/Middleware/RequirePasswordChange.php`
- `app/Models/User.php`

### 3.2 Structure universitaire

- Campuses
- Facultés
- Départements
- Filères
- Années universitaires
- Groupes/classes
- Salles
- Maquettes
- Semestres
- UE/ECUE
- Matières
- Affectations enseignant-matière

Contrôleurs principaux :

- `app/Http/Controllers/Admin/AcademicStructureController.php`
- `app/Http/Controllers/Admin/AcademicYearController.php`
- `app/Http/Controllers/Admin/CurriculumController.php`
- `app/Http/Controllers/Admin/ClassGroupController.php`
- `app/Http/Controllers/Admin/TeachingController.php`

### 3.3 Étudiants et inscriptions

- Liste paginée
- Recherche et filtres
- Création avec matricule
- Matricule automatique au format `initiales des prénoms et du nom + mois de naissance (MM) + année de naissance (AA) + année d’inscription (AA) + code du département sur 4 caractères` ; suffixe de sécurité en cas d’homonymie
- Modification
- Consultation
- Archivage
- Création du compte étudiant
- Création des frais lors de l’inscription
- Affectation à un groupe
- Historique des inscriptions
- Statuts administratif et pédagogique
- Relation candidature-admission-inscription
- Réinscription annuelle avec génération des frais de réinscription et des trois tranches
- Changement de filière et transfert interne avec contrôle du groupe
- Suspension, abandon, exclusion et réactivation du dossier
- Historique immuable des décisions de parcours : auteur, motif, date, ancienne et nouvelle valeur

Fichiers principaux :

- `app/Http/Controllers/Admin/StudentController.php`
- `app/Models/Student.php`
- `app/Models/Enrollment.php`
- `resources/js/Pages/Admin/Students/`

### 3.4 Admissions

- Enregistrement d’une candidature
- Information générale du candidat
- Filière et niveau souhaités
- Filière exigée pour orienter une nouvelle candidature vers le département concerné
- Téléversement des pièces
- Statut de vérification des pièces
- Exigences globales configurables par l’administration (par défaut : diplôme/relevé et acte de naissance)
- Candidature enregistrable incomplète ; acceptation et conversion bloquées jusqu’au dépôt et à la vérification des pièces requises
- Changements d’exigences appliqués aux admissions existantes non converties
- Fichiers conservés en stockage privé, avec liens temporaires signés
- Examen du responsable de département, limité à ses affectations, avant la décision finale de la scolarité
- Refus définitif à chaque niveau, avec motif obligatoire et journal d’audit
- Admissions déjà finales conservées sans réexamen lors du déploiement du circuit
- Décision acceptée/refusée/en étude/pièces complémentaires
- Motif et auteur de décision
- Conversion unique candidature admise vers étudiant
- Lien permanent admission-inscription

Fichiers principaux :

- `app/Http/Controllers/Admin/AdmissionController.php`
- `app/Models/Admission.php`
- `app/Models/AdmissionDocument.php`
- `resources/js/Pages/Admin/Admissions/Index.tsx`

### 3.5 Enseignants

- Création de compte
- Liste paginée
- Dossier enseignant
- Matières affectées
- Planning personnel
- Volumes horaires prévus
- Saisie de présence pédagogique basique
- Accès aux notes et évaluations

Fichiers principaux :

- `app/Http/Controllers/Admin/TeacherController.php`
- `app/Http/Controllers/Teacher/WorkspaceController.php`
- `app/Http/Controllers/Teacher/TimetableController.php`
- `app/Http/Controllers/Teacher/TeachingProgressController.php`
- `resources/js/Pages/Admin/Teachers/`
- `resources/js/Pages/Teacher/`

### 3.6 Emplois du temps

- Création des salles
- Création des créneaux
- Affectation enseignant/groupe/salle
- Vérification de certains chevauchements
- Planning enseignant
- Planning étudiant
- Planning administratif

Contrôleur principal :

- `app/Http/Controllers/Admin/TimetableController.php`

### 3.7 Notes et évaluations

- Saisie enseignant sur 10
- Brouillons
- Publication administrative
- Blocage des notes publiées
- Résultats visibles par l’étudiant
- Évaluations en ligne
- Questions QCM
- Réponses écrites
- Tentatives
- Sauvegarde automatique
- Correction automatique/manuelle
- Anti-triche facultative : signaux de focus/visibilité/navigation, plein écran et presse-papiers; remise après trois signaux sans zéro automatique, examen humain et exemptions motivées et auditées
- Suivi de la progression des cours

Contrôleurs principaux :

- `app/Http/Controllers/GradeController.php`
- `app/Http/Controllers/Admin/GradePublicationController.php`
- `app/Http/Controllers/Teacher/AssessmentController.php`
- `app/Http/Controllers/Student/AssessmentController.php`

### 3.8 Finance initiale

- Frais d’inscription
- Trois échéances de scolarité
- Montants décimaux
- Paiement manuel
- Calcul du solde
- Statuts soldé/partiel/en retard/à payer
- Activation d’une inscription en attente après paiement complet de l’inscription
- Paramètres des barèmes par département

Fichiers principaux :

- `app/Http/Controllers/Admin/FinanceController.php`
- `app/Http/Controllers/Student/FinanceController.php`
- `app/Models/StudentFee.php`
- `app/Models/Payment.php`
- `app/Models/DepartmentFeeSchedule.php`

### 3.9 Qualité d’interface

- Modales professionnelles pour les décisions sensibles
- Modales de confirmation réutilisables
- Validation professionnelle des formulaires
- Résumé d’erreur français
- Erreurs sous les champs
- Boutons désactivés tant que les données obligatoires sont absentes
- Boutons Voir dans les listes étudiants et enseignants
- Fiches étudiants et enseignants

## 4. Ce qui est partiellement réalisé

### 4.1 Sécurité

Présent :

- Rôle simple
- Compte actif
- Changement obligatoire du mot de passe
- Permissions fines et policies
- Périmètres faculté/département appliqués aux modules académiques et étudiants
- Attribution des périmètres réservée aux admins
- Tableau de bord filtré pour les responsables académiques
- Routes API étudiantes réservées au rôle admin
- Middleware de rôle

Absent ou incomplet :

- Rôles multiples
- Scopes de jetons API Sanctum (les routes API étudiantes actuelles restent réservées à l’admin)
- Règles spécifiques aux futurs modules RH, bibliothèque et audit
- Vérification complète des parcours d’administration et des opérations sensibles restantes
- MFA
- Limitation avancée des tentatives
- Rotation de secrets
- Gestion des sessions privilégiées

### 4.2 Données institutionnelles

À stabiliser :

- Convention des clés UUID ou entiers
- Unicités réalistes
- Règles de suppression
- Historique des changements
- États normalisés
- Relations faculté/département/programme
- Niveau, promotion, option et cohorte
- Tracabilité des décisions

### 4.3 Résultats académiques

À finaliser :

- Moyennes
- Crédits acquis
- Compensations
- Rattrapages
- Mentions
- Classements
- Délibération
- Rectification motivée
- Historique des versions
- Bulletins PDF
- Relevés PDF
- Attestations
- Procès-verbaux

### 4.4 Portail étudiant

#### Fonctionnalités présentes dans le dépôt

- Tableau de bord, dossier de base, groupe pédagogique et emploi du temps de l’inscription active
- Résultats publiés uniquement; les notes brouillon ne sont pas exposées
- Évaluations en ligne avec sauvegarde des réponses, règles anti-triche annoncées et signaux visibles après remise; les signaux ne constituent pas une preuve de fraude
- Annonces et supports de cours accessibles uniquement si l’inscription est admissible à la matière ou au groupe; téléchargements PDF protégés par une vérification serveur
- Consultation des frais, soldes et historique des règlements; le portail étudiant ne saisit ni ne confirme un paiement
- Présences personnelles des seuls appels clôturés, avec résumé et pagination; le motif d’une absence justifiée n’est pas renvoyé au navigateur
- Historique des inscriptions et changements de parcours enregistrés; les motifs internes et l’identité des agents ne sont pas exposés
- Consultation des pièces liées à son propre dossier et téléchargement des documents/attestations déjà enregistrés, avec vérification serveur de la propriété
- Demande de certificat de scolarité, relevé de notes ou attestation de réussite; blocage des demandes identiques en attente
- Suivi de la demande et affichage du motif si refusée; délivrance par l’admin ou la scolarité avec PDF privé et référence officielle saisie, historique et audit
- File d’équipe et attribution nominative à un responsable scolarité; alertes en base pour l’équipe, l’agent assigné et l’étudiant, avec ouverture et marquage comme lu
- Centre interne partagé pour les transitions importantes : admission, décisions Finance, parcours étudiant, notes, évaluations, contenus de cours, planning et corrections de présence; ciblage par permission/périmètre et accès aux pages toujours contrôlé côté serveur
- Suivi du statut public des candidatures liées au dossier, sans exposer les motifs de décision ni les notes internes
- Réponse anonyme aux campagnes d’évaluation des enseignements ouvertes, au plus une fois par matière et par étudiant

#### Confrontation au cahier des charges

La section 4.9 du [cahier des charges](./CAHIER_DES_CHARGES_ERP.md) demande l’accès étudiant aux notes publiées, à l’emploi du temps, aux paiements, aux documents et aux demandes/attestations. Les fonctionnalités existantes et celles ajoutées ci-dessus couvrent une partie de ces besoins; elles ne constituent pas une validation métier ou réglementaire.

| Exigence | État vérifiable |
|---|---|
| Résultats publiés et emploi du temps propre | Présents; notes non publiées exclues et planning limité à l’inscription admissible |
| Consultation de la situation financière | Présente en lecture seule; aucune opération de paiement en ligne n’est effectuée |
| Documents personnels et actes déjà délivrés | Consultation et téléchargement des seules pièces liées à l’étudiant connecté; génération de relevés PDF non disponible |
| Présences et historique d’inscription | Historique personnel disponible pour les présences clôturées, inscriptions et changements déjà tracés |
| Demande d’attestation ou d’autre acte | Demande en ligne limitée aux trois types convenus; traitement scolarité/admin, PDF final et référence officielle saisis par l’agent, refus motivé visible, attribution, notifications internes et audit. Aucun frais n’est ajouté; délais réglementaires, signature et génération automatique du PDF restent à cadrer |
| Suivi de candidature | Présent pour les candidatures liées au dossier étudiant; seuls filière, niveau, statut public et date de dépôt sont communiqués |
| Messagerie et paiement en ligne | Non développés; aucun échange privé ou connecteur de paiement n’est configuré |

#### Limites et prochaines étapes

- Confirmer les délais de traitement et les modalités de signature/conservation des actes; concevoir l’information des candidats avant la création de leur compte étudiant
- Cadrer la candidature publique et les autres informations décisionnelles accessibles au candidat; l’écran ne montre actuellement que le statut de la candidature déjà associée à un étudiant
- Définir la génération, la signature, la vérification et la conservation des relevés/attestations PDF
- Ne brancher aucun paiement en ligne sans fournisseur, idempotence, rapprochement, remboursement et validation Finance
- La messagerie reste un module séparé à cadrer (consentement, destinataires, conservation et audit)

### 4.5 Portail enseignant

#### Fonctionnalités présentes dans le dépôt

- Consultation des matières et groupes affectés, emploi du temps hebdomadaire et saisie des notes brouillon pour les inscriptions admissibles
- Évaluations en ligne QCM/écrites, lancées dans une plage horaire, avec résultats et correction par l’enseignant
- Consentement affiché avant le démarrage; détails des signaux visibles dans les copies, avec marqueur d’examen par l’enseignant. Admin, responsable de département dans son périmètre et enseignant propriétaire peuvent enregistrer une exemption motivée pour une tentative en cours.
- Les coupures réseau ne sont pas interprétées comme une triche; la tentative reste récupérable jusqu’à son échéance serveur et les réponses se sauvegardent régulièrement. Les signaux navigateur ne sont pas une preuve de fraude; aucun média audio/vidéo/écran n’est capturé. Les signaux sont purgés 30 jours après publication de la note.
- Publication distincte des notes par un rôle autorisé à `grades.publish`; le rôle enseignant ne possède pas cette permission
- Appel des étudiants actifs inscrits à la séance planifiée : présent, absent, en retard ou absence justifiée
- Modification par l’enseignant jusqu’à la clôture explicite de l’appel; après clôture, correction réservée à l’admin ou au responsable du département de l’étudiant, avec motif obligatoire et audit
- Supports PDF stockés sur le disque privé et liens HTTP(S), ciblés sur les étudiants admissibles à la matière ou au groupe
- Annonces unidirectionnelles aux groupes/matières affectés; aucun message privé
- Statistiques agrégées par matière : progression horaire, effectif actif, moyenne des notes publiées et taux de présence sur les appels clôturés
- Proposition de nouveaux créneaux récurrents hebdomadaires par l’enseignant, avec approbation administrative et vérification des conflits avant insertion au planning
- Campagnes d’évaluation configurées par l’administration (année, matières, dates); un étudiant actif répond une seule fois par matière sur une échelle de 1 à 5
- Réponses d’évaluation dépourvues d’identifiant d’étudiant et d’horodatage; suivi de participation conservé séparément; seuls les résultats agrégés sont consultables après clôture

#### Confrontation au cahier des charges

Le [cahier des charges](./CAHIER_DES_CHARGES_ERP.md) est une version de cadrage 0.1 indiquée comme document de travail. Le tableau compare les exigences explicites des sections 4.3 à 4.9 qui concernent les enseignants; les options annoncées comme facultatives ne sont pas traitées comme des obligations. Le taux d’environ 45 % est une estimation qualitative de couverture fonctionnelle, pas une recette contractuelle. Il remplace l’affirmation précédente de « 100 % » : celle-ci ne concernait que le périmètre additionnel convenu pendant les échanges, pas l’ensemble des exigences du cahier.

| Exigence du cahier | Ce qui est vérifiable dans le dépôt | État |
|---|---|---|
| Profil enseignant : recrutement, diplômes, CV, spécialités, disponibilité, contrats et documents (4.3) | La création de compte admin enregistre principalement nom et e-mail; le dossier professionnel complet et sa gestion ne sont pas présents. Voir [TeacherController](../app/Http/Controllers/Admin/TeacherController.php). | Non développé |
| Affectations avec période, volume horaire et validation (4.3) | Les affectations sont liées à une année universitaire; le champ `planned_hours` existe, mais le formulaire courant ne permet pas de le renseigner. Période d’effet et workflow de validation de l’affectation non établis. Voir [TeachingController](../app/Http/Controllers/Admin/TeachingController.php) et [SubjectTeacherAssignment](../app/Models/SubjectTeacherAssignment.php). | Partiel |
| Planning, groupes, examens et soutenances (4.5, 4.9) | Le portail expose les groupes, les créneaux hebdomadaires et des propositions de créneaux. Pas de périodes d’effet, calendrier d’examens/soutenances ni exceptions de calendrier. Les chevauchements salle/enseignant/groupe sont contrôlés, mais la protection contre toute création concurrente au niveau du groupe n’est pas démontrée par une contrainte transactionnelle dédiée. Voir [TimetableConflictChecker](../app/Services/TimetableConflictChecker.php). | Partiel |
| Supports et ressources numériques pour les groupes autorisés (4.4, 4.9) | PDF privé et liens HTTP(S) sont ciblés et l’accès étudiant est vérifié. Les vidéos, exercices et travaux pratiques ne disposent pas de types ou de workflows dédiés. Voir [CourseContentController](../app/Http/Controllers/Teacher/CourseContentController.php) et [CourseController](../app/Http/Controllers/Student/CourseController.php). | Partiel |
| Présence avec auteur, source, date et correction tracée; étudiants, enseignants et personnel (4.5, 4.9) | L’appel porte sur les étudiants des séances planifiées; auteur, clôture, corrections motivées et audit sont conservés. Les présences des enseignants/personnels, les rapports institutionnels et une source générique ne sont pas couverts. QR et badge restent des options à valider; aucune biométrie n’est activée. Voir [AttendanceController](../app/Http/Controllers/Teacher/AttendanceController.php) et [AttendanceCorrectionController](../app/Http/Controllers/Admin/AttendanceCorrectionController.php). | Partiel |
| Notes : catégories, pondérations, limites, échéances et autorisations (4.6, 4.9) | Le compte enseignant saisit des notes sur 10 pour ses matières et inscriptions admissibles; la publication est séparée et permissionnée. Les catégories/pondérations configurables et une échéance générale de saisie des notes ne sont pas établies. Les évaluations en ligne ont, elles, un créneau de début/fin. Voir [GradeController](../app/Http/Controllers/GradeController.php), [GradePublicationController](../app/Http/Controllers/Admin/GradePublicationController.php) et [RolePermissionSeeder](../database/seeders/RolePermissionSeeder.php). | Partiel |
| Délibération, crédits, mentions, rectification versionnée et documents officiels (4.6) | La publication de notes et la correction de tentatives d’évaluation existent; calcul complet de validation des crédits/mentions, délibération, rectification versionnée après publication et génération des bulletins/relevés/PV PDF ne sont pas établis dans le portail. | Partiel à absent |
| Communication : annonces, e-mail, SMS, notifications et messagerie avec traçabilité (4.8) | Annonces ciblées visibles dans le portail; pas d’envoi e-mail/SMS/push depuis ces annonces, de messagerie privée, de préférences ni de suivi de livraison. | Partiel |
| Tableau de bord et indicateurs fiables selon le rôle (4.9) | Le tableau enseignant et les statistiques par matière affichent progression, effectif, moyenne publiée et présence clôturée; couverture et fréquence de rafraîchissement restent limitées à ces indicateurs. Voir [StatisticsController](../app/Http/Controllers/Teacher/StatisticsController.php). | Partiel |

#### Fonctionnalités additionnelles au cahier

Les propositions de nouveaux créneaux hebdomadaires et les campagnes d’évaluation pédagogique anonymes ont été livrées dans le périmètre convenu, mais ne figurent pas comme exigences explicites du cahier 0.1. Elles ne compensent donc pas les lacunes listées ci-dessus.

#### Limites et prochaines étapes

- Le planning existant et les propositions couvrent la récurrence hebdomadaire; les périodes d’effet, vacances et exceptions de calendrier ne sont pas modélisées
- Compléter le dossier professionnel enseignant et les périodes/validations d’affectation
- Étendre la présence au périmètre institutionnel et ajouter les rapports d’absence
- Formaliser le workflow pédagogique : pondérations, délibération, rectifications historiques et documents officiels
- Définir les règles de communication et les livraisons e-mail/SMS avant leur activation
- Les évaluations anonymes actuelles collectent une note de 1 à 5 sans commentaire libre

### 4.6 Finance

Présent :

- Barèmes départementaux, frais d’inscription/réinscription et échéanciers de scolarité
- Paiements manuels immédiatement confirmés par un agent disposant de la permission de gestion
- Soldes calculés en centimes, paiement intégral, remises configurées ou ajustements manuels exclusifs
- Reçus numérotés, historique, annulation et remboursement intégral audités
- Consultation, filtres, export du registre et rapprochement CSV en lecture seule des paiements
- Rapport de rapprochement historisé, lignes d’écart de référence/montant/date, audit, pagination et export CSV
- Idempotence des paiements simples et règlements intégraux, avec reprise sûre après une réponse perdue et refus de clé réutilisée avec un contenu différent

À compléter ou confirmer :

- Pénalités de retard : règle métier à valider avant implémentation
- Prestataires Mobile Money/carte/virement : aucun prestataire n’est connecté; les méthodes restent des libellés de saisie manuelle
- États dédiés par caisse ou par méthode si le besoin est confirmé
- Remboursements partiels et comptabilité en partie double hors périmètre actuel; la comptabilité générale reste distincte

## 5. Modules partiellement couverts ou absents

### Présences

Partiellement couvertes par l’appel étudiant aux séances du portail enseignant décrit en 4.5.

À construire pour un module institutionnel complet :

- présence enseignant
- présence personnel
- rapports d’absence
- QR code
- badge
- biométrie uniquement après analyse juridique

### Comptabilité

À construire :

- plan comptable
- écritures journalisées
- débits/crédits
- périodes comptables
- grand livre
- balance
- budgets
- rapprochement bancaire
- états comptables

### RH et personnel

À construire :

- profils employés
- CV/diplômes
- contrats
- fonctions
- rémunération
- congés
- présence RH
- documents confidentiels
- séparation des droits RH

### Bibliothèque

À construire :

- catalogue
- exemplaires
- prêts
- retours
- réservations
- pénalités
- ressources numériques

### Stages

À construire :

- entreprises
- conventions
- encadreurs
- suivi
- évaluations
- rapports

### Mémoires

À construire :

- sujets proposés
- encadrement
- jalons
- documents
- soutenance
- archivage

### Communication

À construire :

- annonces ciblées
- e-mails institutionnels
- SMS
- notifications push
- messagerie
- préférences
- consentements
- suivi d’envoi

### Portail parent

État actuel : maquette

À construire :

- rattachement étudiant/tuteur
- consentement
- paiement
- résultats
- absences
- documents
- messages autorisés

### Production

À construire :

- CI/CD
- sauvegardes chiffrées
- restauration testée
- supervision
- métriques
- alertes
- plan de reprise
- RPO/RTO
- tests de charge
- revue sécurité OWASP
- MFA
- gestion des secrets
- runbooks
- gestion des incidents
- guide utilisateur
- guide administrateur
- documentation API

## 6. Risques techniques critiques

### R1 — Convention des identifiants

Certaines entités utilisent des identifiants entiers, d’autres des UUID.

Risque : incohérence des clés étrangères, erreurs de migration, difficulté d’intégration mobile/API.

Action : choisir une convention unique avant les nouveaux modules majeurs.

Recommandation provisoire : ne pas convertir les clés existantes en bloc. Conserver leurs types actuels, utiliser `$table->id()` pour les nouvelles tables par défaut et ajouter un UUID public distinct seulement si une API doit exposer un identifiant opaque. La stratégie reste à valider avant une migration générale.

### R2 — Permissions insuffisantes

Les permissions et les périmètres faculté/département sont maintenant appliqués aux principaux écrans académiques et étudiants. Les autres domaines restent contrôlés par leurs permissions ; ils devront recevoir des périmètres propres si les règles métier l’exigent.

Action : poursuivre l’audit des domaines non couverts, des API et des opérations d’administration restantes.

### R3 — Fichiers sensibles

Les pièces de dossier ne sont pas encore sécurisées de bout en bout.

Action : les pièces d’admission bénéficient maintenant du stockage privé, d’un checksum, de contrôles de taille/type, de liens signés temporaires et d’audit ; antivirus et politique de rétention restent à définir.

### R4 — Audit incomplet

L’audit existe pour quelques actions seulement.

Action : journal immuable, acteur, action, cible, date UTC, résultat et corrélation.

### R5 — Historique financier et académique fragile

Les notes, frais et paiements sont liés, mais les règles de correction, annulation et remboursement restent incomplètes.

Action : états, événements, allocations, refunds, rectifications motivées.

### R6 — Couverture des tests à consolider

La suite complète sur PostgreSQL a réussi le 2 décembre 2026 : 108 tests et 1 164 assertions. Ces résultats valident les scénarios présents dans la suite, mais ne garantissent pas une couverture exhaustive des parcours métier.

Action : conserver les tests de régression et compléter la couverture des règles métier et des cas d’accès limites.

### R7 — Production non prête

Absence de CI/CD, restauration, supervision, objectifs de disponibilité, charge, sécurité, sauvegarde vérifiée et procédures d’exploitation.

## 7. Suite priorisée

### Priorité 1 — Terminée

- pagination matières corrigée à 20 éléments
- pagination administrative validée
- relation groupe étudiant chargée dans le dashboard
- test étudiant/groupe validé
- suite complète validée : 108 tests, 1 164 assertions (2 décembre 2026)
- migration RBAC appliquée
- permissions, périmètres étudiants/académiques et affectations de scope testés


## Priorité 2 — Vérifier la fiabilité des migrations et des accès (en cours)

- [x] Exécuter les migrations sur PostgreSQL : 57 migrations appliquées (2 décembre 2026).
- [x] Exécuter la suite complète : 108 tests et 1 164 assertions, dont les tests d’accès, de périmètre, d’intégrité d’inscription, du circuit d’admission et de création des responsables départementaux (2 décembre 2026).
- [x] Vérifier la suppression d’un compte étudiant : refus applicatif et contrainte FK testée ; l’archivage administratif conserve l’historique.
- [ ] Vérifier plus largement les contraintes, suppressions et historiques métier sur PostgreSQL.
- [ ] Auditer les écarts éventuels entre migrations, modèles et écrans.
- [x] Auditer les routes et appliquer les périmètres faculté/département aux principales données académiques et étudiantes ; 144 routes recensées, 84 routes admin protégées par permission ou rôle.
- [x] Vérifier les gardes des routes admin et API : aucun accès admin sans contrôle explicite ; API étudiants admin uniquement, profil limité à l’utilisateur connecté.
- [ ] Décider d’une convention UUID/entiers avant toute extension majeure.

Critères de sortie :

- suite complète verte (108 tests, 1 164 assertions sur PostgreSQL le 2 décembre 2026)
- aucune migration manquante sur la base de développement (57/57 validées le 2 décembre 2026)
- aucune erreur de relation Eloquent
- aucun accès interdit qui contredit les rôles

### Socle rôles et permissions — déjà livré

- Rôles et permissions Laravel avec seeder.
- Middleware de permission actif.
- Scopes campus/faculté/département et policy étudiant.
- Tests d’accès verticaux et horizontaux.

La vérification exhaustive de la couverture des routes et des périmètres reste incluse dans la priorité 2 ci-dessus.

## Priorité 3 — Admission jusqu’à l’inscription

Terminer :

- préinscription
- pièces obligatoires configurables — liste globale administrable, avec contrôle d’acceptation/conversion et application aux admissions existantes non converties (livré le 2 décembre 2026)
- vérification des dossiers
- décisions multi-niveaux — responsable de département puis décision finale de la scolarité ; les refus sont définitifs et motivés (livré le 2 décembre 2026)
- création effective d’étudiant depuis l’admission
- matricule stable
- réinscription annuelle
- changement de parcours : interface et historique disponibles ; règles de validation académique à préciser
- transfert : transfert interne disponible ; transfert vers un autre établissement à définir avec la direction
- suspension, abandon et exclusion : disponibles avec motif et journal immuable
- historique scolaire
- parents/tuteurs
- pièces privées

Critères de sortie :

- parcours admissible totalement testable
- une admission ne crée qu’une seule inscription liée
- aucune donnée de candidature perdue lors de la conversion
- chaque changement conserve l’auteur, la date et le motif

## Priorité 4 — Académique complet

Terminer :

- règles de poids des évaluations
- plages de notes
- règles de calcul
- crédits
- compensation
- rattrapage
- mention
- classement
- délibération
- publication
- rectification
- versions de résultat
- bulletins
- relevés
- attestations
- procès-verbaux
- présence

Critères de sortie :

- jeux de données pédagogiques approuvés
- moyenne et crédits vérifiés automatiquement
- aucune modification d’une note publiée sans historique
- génération PDF testée

## Priorité 5 — Finance

Le périmètre de finance opérationnelle défini pour cette étape est livré : barèmes, échéances, paiements et règlements intégraux, remises, reçus, annulations/remboursements intégraux, exports, rapprochement CSV non destructif et idempotence. Les tests vérifient les permissions, les anomalies de rapprochement, l’absence de mutation des paiements et le rejeu sans doublon des deux flux de paiement.

Hors périmètre ou à confirmer : intégration de prestataires de paiement, pénalités de retard, remboursements partiels et règles dédiées de caisse. La comptabilité générale reste suivie séparément.

## Priorité 6 — Comptabilité

Après stabilisation de la finance :

- plan comptable
- écritures en partie double
- journaux
- comptes
- grand livre
- balance
- périodes comptables
- clôture
- rapprochement bancaire
- budgets
- rapports

Critères de sortie :

- chaque écriture est équilibrée
- chaque paiement peut être relié à une écriture
- aucune clôture ne masque ou efface une transaction

## Priorité 7 — Modules secondaires

Ordre proposé :

1. RH/personnel
2. bibliothèque
3. stages
4. mémoires
5. communication
6. parent/tuteur
7. rapports/export

Pour chaque module :

- migrations validées
- contrôleurs
- policies
- écrans
- notifications
- audit
- tests
- documentation

## Priorité 8 — Production

Mettre en place :

- CI et commandes de test/build
- Docker reproductible
- PostgreSQL séparé des bases locales
- variables d’environnement sécurisées
- HTTPS
- sauvegarde chiffrée
- exercice de restauration
- logs centralisés
- métriques
- alertes
- limite des tentatives de connexion
- MFA pour les comptes privilégiés
- scan de dépendances
- revue OWASP
- test de charge
- test de reprise
- procédures d’incident
- documentation d’exploitation
- guide utilisateur par profil
- guide administrateur
- documentation API

## 8. Matrice de décision produit

Décisions urgentes à valider avec l’université :

- Entité juridique unique ou plusieurs établissements
- Niveaux et durées exacts
- Règles de crédits et compensation
- Candidat autonome ou candidature administrée
- Pièces obligatoires
- Inscriptions actives multiples autorisées ou non
- Règles de changement de filière
- Circuits de suspension/exclusion
- Devises et arrondis
- Mobile Money et prestataires réels
- Portée des données parentales
- Obligations locales de données personnelles
- Rétention des documents
- Volume maximal simultané
- RPO/RTO
- Mode hors ligne exact
- API propriétaire ou OAuth2 tiers

## 9. Jalon recommandé

### Jalons courts

- Semaine 1 : stabiliser les tests et les relations
- Semaine 2 : finaliser permissions et audit
- Semaines 3 à 4 : finaliser le parcours admission/inscription
- Semaines 5 à 6 : résultats et délibération
- Semaines 7 à 8 : finance
- Semaines 9 à 10 : comptabilité
- Semaines 11 à 12 : présence/RH/bibliothèque selon choix métier
- Ensuite : durcissement production

### Critère de fin du MVP institutionnel

Le MVP sera suffisamment mature lorsque :

- un candidat peut être enregistré, vérifié, décidé et inscrit
- l’étudiant possède un dossier et un compte cohérents
- les enseignants peuvent saisir et publier les évaluations
- les étudiants consultent uniquement les données publiées
- les paiements, soldes et reçus sont cohérents
- les permissions empêchent tout accès hors périmètre
- les actions sensibles sont auditées
- les migrations fonctionnent sur une base neuve
- les tests critiques passent
- les sauvegardes peuvent être restaurées
- le déploiement est reproductible

## 10. Conclusion

L’application possède déjà un socle utile : structure académique, admissions, étudiants, enseignants, groupes, maquettes, emploi du temps, évaluations et première finance.

Le travail restant doit être organisé en priorité autour de la **fiabilité, des permissions, de l’audit, des règles académiques, de la finance et de l’exploitation**.

Il ne faut pas élargir immédiatement vers RH, bibliothèque, stages ou IA tant que les modules existants ne sont pas stables, testés et validés par les métiers concernés.
