# Guide de Test — Habiba School

Ce document explique comment installer, exécuter les tests automatisés et valider manuellement l'ensemble des fonctionnalités de **Habiba School** à partir de **données strictement fictives**.

> **RÈGLE ABSOLUE EN PRODUCTION :**  
> Ne lancez **JAMAIS** `php artisan migrate:fresh`, `php artisan migrate:refresh`, `php artisan db:seed` ni aucun seeder sur une base de données réelle en production. Avant toute mise à jour en production, exécutez systématiquement `backup_db.bat`.

---

## 1. Prérequis & Lancement rapide (environnement de test local)

### Prérequis
- **PHP** `>= 8.2` (testé avec PHP `8.4.16`) avec extensions `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `intl`
- **Composer** `2.x`
- **Node.js** `>= 20` & **npm** (testé avec Node `24.13.1`)
- **MySQL 8 / MariaDB** (ex. via Laragon sous Windows 11) ou SQLite pour les tests rapides

### Installation & démarrage
```bash
# 1. Installer les dépendances PHP et JS
composer install
npm install

# 2. Préparer l'environnement local (copie vierge sans secrets)
cp .env.example .env
php artisan key:generate
```

Éditez `.env` pour pointer vers une base de données de **test dédiée** (ex. `DB_DATABASE=habiba_school_test`) :
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=habiba_school_test
DB_USERNAME=root
DB_PASSWORD=
```

```bash
# 3. Exécuter les migrations (schéma propre)
php artisan migrate

# 4. Créer un compte administrateur fictif de test
php artisan tinker --execute="App\Models\User::firstOrCreate(['email' => 'admin@test.local'], ['name' => 'Admin Test', 'password' => bcrypt('password123')]);"

# 5. Compiler les assets front-end (100 % hors-ligne, sans CDN)
npm run build

# 6. Lancer l'application en local (ou ouvrir l'hôte virtuel Laragon)
php artisan serve --host=127.0.0.1 --port=8000
```

Connectez-vous sur `http://127.0.0.1:8000/login` avec `admin@test.local` / `password123`.

---

## 2. Tests automatisés (Pest 4)

La suite Pest s'exécute automatiquement en mémoire sur **SQLite `:memory:`** (configurée dans `phpunit.xml`), **sans jamais toucher à votre base MySQL locale**.

### Lancer la suite complète
```bash
php artisan test
```

### Lancer les suites métier principales (51 tests / 564 assertions)
```bash
php artisan test \
  tests/Feature/ProductionTenPointUpgradesTest.php \
  tests/Feature/ThreeStateAndStoppedEnrollmentTest.php \
  tests/Feature/AttendanceRefactorTest.php \
  tests/Feature/PaymentsExcursionsCrudTest.php \
  tests/Feature/AdminAttendanceAndSessionsTest.php \
  tests/Feature/AdminGroupManagementTest.php \
  tests/Feature/AdminSettingsTest.php \
  tests/Feature/AdminClassroomManagementTest.php \
  tests/Feature/AdminCourseManagementTest.php \
  tests/Feature/AdminEmployeeManagementTest.php \
  tests/Feature/PrintAndFinancialHistoryTest.php \
  tests/Feature/DashboardTest.php
```

### Ce que vérifient les tests automatisés
- **Pointage 3 états (`Vide / + / -`)** : aucune absence automatique par défaut, recalcul atomique du solde, FIFO et paie enseignant.
- **Statut `Arrêté` (`متوقف`) par groupe** : isolé au groupe concerné, réversible, conservation intégrale des paiements et présences, respect de l'ordre d'inscription FIFO (`class_student.id ASC`).
- **Séances exceptionnelles (`schedule_exceptions`)** : ajout (`extra`), déplacement (`moved_out`/`moved_in`), annulation (`cancelled`) sans fausser les soldes ni la paie profs.
- **Paiements élèves & tarification par groupe (`250 / 500 / 1000 DA`)** : saisie DA seul, calcul automatique de `sessions_purchased` depuis `price_per_session` du groupe sélectionné (jamais le montant dû global), mode `'cash'` silencieux, montants partiels, avances (`Avance`), modification/suppression avec recalcul FIFO & comptabilité.
- **Paiements enseignants & commission `0 %`** : commission strictement en lecture seule sur `/employee-payments`, préservation exacte de `0 %` (`commission_percentage ?? 50`), boutons empilés avant `Détails`.
- **Impression thermique & iframe caché** : paramètres `?autoprint=0` anti-double impression, absence de `target="_blank"`, `window.open()` et `window.close()` sur les reçus.
- **Horaires flexibles & multi-créneaux** : créneaux optionnels/nullables, zéro blocage de conflit, 4 colonnes hebdomadaires par défaut (`Sem 1/MM..4/MM` / `أسبوع 1/MM..4/MM`) pour les groupes sans horaire fixe.
- **Performance (zéro N+1)** : comptage borné des requêtes SQL sur `/attendance`, `/payments`, `/employee-payments`, `/students` et `/accounting`.
- **Sauvegarde mensuelle auto hors-ligne** : création unique des 6 fichiers CSV UTF-8 BOM du mois précédent puis court-circuit immédiat (marqueur).

---

## 3. Checklist de tests manuels (données fictives uniquement)

Créez quelques données de test fictives (ex. 2 salles `Salle 1` et `Salle 2`, 2 enseignants `Prof. Direction (0 %)` et `Prof. Karim (40 %)`, 3 cours à `250 DA`, `500 DA` et `1000 DA`, 3 élèves fictifs `Élève Test 1..3`) puis vérifiez chaque scénario :

### A. Cours, Groupes & Horaires flexibles
- [ ] Créer 3 cours fictifs avec `price_per_session` = `250`, `500` et `1000` DA.
- [ ] Créer un groupe **sans horaire fixe** (aucun créneau ajouté) → vérifier qu'il s'affiche dans **Tous les groupes** sur Présences et propose **4 colonnes hebdomadaires** (`Sem 1/MM` à `Sem 4/MM`) dans le Tableau mensuel.
- [ ] Modifier un groupe via **Modifier** → ajouter **2 créneaux hebdomadaires** (ex. Samedi `09:00-10:30` + Mercredi sans heure ni salle) → enregistrer sans erreur.
- [ ] Créer un second groupe sur le **même jour, même horaire, même salle et même professeur** → vérifier qu'aucun blocage de conflit n'empêche la validation.

### B. Page Présences (Appel du jour, Tableau mensuel & Paiement rapide)
- [ ] Ouvrir `/attendance` : vérifier que le panneau gauche **Tous les groupes** est **fermé par défaut**, puis qu'il s'ouvre et se referme via le bouton dédié.
- [ ] Cliquer sur un groupe dans **Groupes ayant cours ce jour** : vérifier que la liste des groupes du jour se **réduit automatiquement** en barre de titre avec chevron.
- [ ] Re-cliquer sur la carte du groupe actif OU sur **`× Fermer`** : vérifier que le panneau du groupe se ferme et que **Groupes ayant cours ce jour** se ré-ouvre automatiquement.
- [ ] Tester le pointage **3 états** sur `Élève Test 1` : état initial `Vide` (blanc, aucune absence auto) → clic `+ Présent` → re-clic pour revenir à `Vide` → clic `- Absent` → re-clic pour revenir à `Vide`.
- [ ] Dans le **Tableau mensuel**, cliquer une case et vérifier le cycle `Vide → + → - → Vide` ainsi que la coloration FIFO **vert** (payé) / **ambre** (non payé).
- [ ] Cliquer sur **`PAYER`** sur une ligne de l'Appel du jour :
  - Tester le raccourci `1 séance` et vérifier que le montant = `1 × price_per_session` du groupe (jamais le total dû).
  - Cliquer **`Enregistrer`** → vérifier la mise à jour instantanée du crédit et des cases FIFO **sans imprimer ni ouvrir d'onglet**, et l'activation du bouton **`Imprimer reçu`**.
  - Modifier un montant sans sauvegarder puis cliquer **`Imprimer reçu`** → vérifier le message d'avertissement anti-doublon invitant à cliquer d'abord sur `Enregistrer`.
- [ ] Tester **`Arrêter`** (`توقيف`) sur un élève dans un groupe A : vérifier son déplacement dans le tiroir dépliable *Élèves arrêtés*, la conservation de son historique, et qu'il reste actif dans son groupe B.

### C. Paiements Élèves (`/payments`)
- [ ] Inscrire `Élève Test 1` dans les 3 groupes (`250`, `500` et `1000 DA`) et pointer 6 présences dans le groupe `500 DA` (dû total = `3 000 DA`).
- [ ] Vérifier qu'il n'y a **aucun sélecteur de mode de paiement**, **aucun compteur/spinner de séances** dans le tableau principal, et **aucun scroll horizontal**.
- [ ] Sélectionner le groupe à `500 DA`, saisir `500`, cliquer **`Enregistrer`** → vérifier dans l'historique et le reçu : `500 DA` et `+1 séance(s)` (et non `3 000 DA`).
- [ ] Sélectionner le groupe à `250 DA`, saisir `1000`, cliquer **`Enregistrer`** → vérifier : `1 000 DA` et `+4 séance(s)`.
- [ ] Sélectionner le groupe à `1000 DA`, saisir `2000`, cliquer **`Enregistrer`** → vérifier : `2 000 DA`, `+2 séance(s)`, et dans la colonne *Reste à payer* le badge mauve **`Avance`** empilé **au-dessus** du montant `+ 500 DA`.
- [ ] Vérifier que **`Imprimer reçu`** avertit si une saisie n'est pas encore enregistrée, et imprime le dernier reçu via iframe caché dès qu'un paiement est enregistré.

### D. Paiements Enseignants & Enseignants (`/employee-payments` & `/teachers`)
- [ ] Sur `/teachers`, créer/éditer `Prof. Direction` avec commission `0 %` → vérifier que `0 %` reste affiché et sauvegardé à `0 %` (jamais remplacé par `50 %`).
- [ ] Sur `/employee-payments` :
  - Vérifier que la colonne `%` est **strictement en lecture seule** (badge `0 %` / `40 %`, aucun champ `<input>`).
  - Vérifier que les boutons empilés **`Enregistrer`** + **`Imprimer reçu`** apparaissent **avant** **`Détails`** sans scroll horizontal.
  - Saisir un versement, cliquer **`Enregistrer`** → vérifier la mise à jour AJAX de la ligne et des KPI **sans ouvrir d'onglet Chrome**.
  - Ouvrir **`Détails`** → vérifier le bouton tactile **`Précédent / Retour`** et le bouton `Imprimer reçu` (iframe caché).

### E. Impression thermique 80mm (Xprinter XP-80C)
- [ ] Cliquer **`Imprimer reçu`** depuis `/payments`, `#quickPayModal` (`/attendance`), `/employee-payments` et `/employee-payments/{id}` :
  - Vérifier qu'**aucun nouvel onglet Chrome** ne s'ouvre.
  - Avec Chrome lancé en `--kiosk-printing`, vérifier que le ticket 80mm sort directement sur l'imprimante thermique en **un seul exemplaire** (zéro double impression).
  - Imprimante débranchée : vérifier que l'interface ne se fige pas.

### F. Paramètres, Sauvegardes & Bilingue FR / AR (RTL)
- [ ] Vérifier que la sidebar ne contient plus ni **Déconnexion** ni **Exporter Sauvegarde Excel**.
- [ ] Ouvrir **Paramètres** (`/settings`) :
  - Cliquer **`Exporter Sauvegarde Excel`** → vérifier la génération des 6 fichiers `.csv` UTF-8 avec BOM dans `backups/excel/AAAA-MM/` et leur téléchargement.
  - Vérifier l'indicateur *Sauvegarde mensuelle automatique activée (100 % hors-ligne)*.
  - Cliquer **`Déconnexion`** → vérifier l'ouverture de la modale de confirmation tactile avant déconnexion.
- [ ] Basculer la langue en **العربية** (AR) puis revenir en **Français** (FR) : vérifier l'orthographe administrative, l'affichage du badge `تسبيق` au-dessus du montant, les boutons `حفظ` / `طباعة الوصل` et la lisibilité tactile sur écran 11,6".

---

## 4. Rappels stricts pour la production

- Ne jamais lancer `migrate:fresh`, `migrate:refresh`, `db:wipe` ou un seeder sur le PC de production.
- Ne jamais copier `.env`, `storage/`, `vendor/`, `backups/`, `public/hot` ni aucun fichier SQL ou seeder contenant des données réelles sur Git ou par-dessus la production.
- Avant chaque déploiement : `backup_db.bat` → remplacement des fichiers applicatifs (+ `public/build` si recompilé) → `php artisan migrate --force` (uniquement s'il y a une nouvelle migration additive) → `php artisan optimize:clear && php artisan optimize` → redémarrage Laragon (`Stop All` → `Start All`) → `Ctrl + F5`.
