# 🏫 Habiba School — Système de gestion scolaire (100 % hors ligne)

Application web locale développée avec **Laravel** et **MySQL** pour digitaliser entièrement la gestion quotidienne d'une école de cours de soutien (élèves, groupes, présences, paiements FIFO, rémunération des enseignants, comptabilité et impression thermique de reçus **80 mm**).

Pensée pour un usage quotidien sur **écran tactile Windows 11 / Laragon**, **sans connexion Internet**, avec une interface bilingue **Français / Arabe (RTL)**.

---

## 🎯 Pourquoi ce logiciel ? (Feuilles papier vs Habiba School)

| Besoin quotidien | Feuilles papier traditionnelles | Habiba School |
|---|---|---|
| **Suivi des présences** | Feuilles volantes, ratures, oublis d'inscription/arrêt | Pointage rapide en 3 états (vide, présent, absent) + tableau mensuel clair |
| **Paiements & impayés** | Recomptage manuel à chaque visite, erreurs d'addition | Calcul automatique **FIFO** : séances payées (vert) / non payées (ambre) |
| **Avances & crédits** | Notes dans la marge faciles à perdre | Crédit restant (`sessions_left`) recalculé et visible en permanence |
| **Élèves multi-groupes** | Risque de doublons ou de confusion de tarifs | Fiche élève unique liée à plusieurs groupes (`250 / 500 / 1000 DA`…) |
| **Paie des professeurs** | Calcul long et sujet aux erreurs en fin de mois | Commission configurable par prof (y compris **`0 %`**) et synthèse instantanée |
| **Reçus & impression** | Carnets à remplir à la main | Impression thermique silencieuse **80 mm (Xprinter XP-80C)** en 1 clic, sans onglet parasite |
| **Emplois du temps** | Conflits et rigidité en cas de changement | **0, 1 ou plusieurs créneaux** par groupe, aucun blocage pour les débutants |
| **Sécurité & sauvegardes** | Risque de perte définitive des registres | Exports Excel & SQL + sauvegarde mensuelle automatique sans cron |

---

## ✨ Fonctionnalités principales

- **Gestion des élèves & groupes**
  - Fiches élèves uniques avec détection/prévention des doublons intra-groupe et numérotation **FIFO** stricte selon l'ordre d'inscription.
  - Conservation complète de l'historique des élèves arrêtés (`active` / `stopped`) sans suppression de données.
  - Gestion de groupes **multi-créneaux** (2 séances/semaine ou plus) ou **sans horaire fixe** (génération automatique de colonnes hebdomadaires `Sem 1/MM` à `Sem 4/MM` + ajout de séances à la demande).
  - Aucun blocage strict de salle/horaire lors de la saisie afin d'éviter de freiner les utilisateurs non techniques.

- **Pointage & appel tactile optimisé**
  - Panneau *« Tous les groupes »* repliable (fermé par défaut) pour maximiser l'espace à l'écran.
  - Auto-réduction de la liste *« Groupes ayant cours ce jour »* dès l'ouverture d'un groupe (clic sur la carte ou bouton **Fermer** pour rouvrir).
  - Pointage à 3 états : **Vide** (aucune ligne en base), **Présent (`+`)**, **Absent (`-`)**.
  - Bouton tactile **`PAYER` (`دفع`)** intégré directement dans l'appel du jour avec modale rapide et rafraîchissement instantané des badges FIFO sans perdre les pointages en cours.

- **Paiements élèves & moteur FIFO**
  - Saisie directe en **dinars (DA)** : calcul automatique côté serveur du nombre de séances couvertes selon le `price_per_session` du groupe sélectionné (`250`, `500`, `1000 DA`…).
  - Gestion automatique des **avances** (badge `Avance` / `تسبيق` empilé au-dessus du montant) et mise à jour de `sessions_left`.
  - **Séparation claire des actions** (boutons empilés sans défilement horizontal) :
    - **Enregistrer (`حفظ`)** : sauvegarde AJAX instantanée + mise à jour KPI/historique **sans imprimer** (idéal si l'imprimante est éteinte).
    - **Imprimer reçu (`طباعة الوصل`)** : impression directe du dernier paiement validé avec garde anti-doublon si le montant a été modifié sans enregistrer.

- **Paiements professeurs & commissions**
  - Rémunération calculée automatiquement sur les séances réellement présentées (`present`).
  - Taux de commission configurable par enseignant (ex. `40 %`, `50 %`, ou **`0 %`** pour la direction) — affiché en **lecture seule** sur la page de paie pour éviter toute modification accidentelle.
  - Bouton de navigation tactile **Précédent / Retour** sur les vues détaillées et actions `Enregistrer` / `Imprimer reçu` séparées.

- **Impression thermique silencieuse (Xprinter XP-80C)**
  - Chargement du reçu 80 mm dans un **`<iframe>` caché** (`?autoprint=0`) avec verrou anti-double impression et timeout de sécurité si l'imprimante est débranchée.
  - Zéro nouvel onglet Chrome laissé ouvert ; compatible nativement avec le mode `--kiosk-printing`.

- **Administration, hors-ligne & sauvegardes**
  - **Déconnexion** (avec confirmation) et **Export Excel** déplacés dans la page **Paramètres** pour éviter les clics accidentels sur écran tactile.
  - **Sauvegarde mensuelle automatique sans cron Linux** : adaptée à Windows 11 / Laragon via un middleware exécuté en phase `terminate()` avec un fichier marqueur léger (aucun ralentissement quotidien).
  - **100 % hors ligne** : aucune dépendance CDN ou police externe (Google Fonts retirées).

---

## 🛠️ Architecture & Stack technique

### Technologies
| Couche | Technologies |
|---|---|
| **Backend** | PHP, Laravel (Eloquent ORM, Migrations, Middleware, Blade) |
| **Base de données** | MySQL (contraintes d'unicité + index de performance) |
| **Frontend** | Blade, Tailwind CSS, Vite, JavaScript / AJAX (`fetch`) |
| **Internationalisation** | Bilingue **FR / AR** (`lang/fr.json`, `lang/ar.json`) avec support **RTL** |
| **Impression** | HTML/CSS `@media print` 80 mm + `<iframe>` caché + Xprinter XP-80C (`--kiosk-printing`) |
| **Exports & Backup** | Export Excel mensuel automatique + script batch SQL Windows (`backup_db.bat`) |
| **Tests** | Pest (tests fonctionnels et d'intégration) |

### Structure principale
```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── AccountingController.php
│   │   ├── AdminAttendanceController.php
│   │   ├── AdminEmployeePaymentController.php
│   │   ├── AdminScheduleController.php
│   │   ├── AdminSettingsController.php
│   │   ├── AdminTimetableHubController.php
│   │   ├── AdminEmployeePaymentController.php
│   │   └── SecretaryOperationsController.php
│   └── Middleware/
│       └── TriggerMonthlyAutoBackup.php
├── Models/
│   ├── AttendanceRecord.php
│   ├── Course.php
│   ├── CourseClass.php        # Table `classes` (groupes)
│   ├── EmployeePayment.php
│   ├── Room.php
│   ├── Schedule.php
│   ├── ScheduleException.php
│   ├── Student.php
│   ├── Teacher.php
│   └── TuitionPayment.php
└── Support/
    ├── AttendanceScheduleService.php
    ├── EmployeePaymentService.php
    ├── ExcelBackupExporter.php
    ├── MonthlyAutoBackupService.php
    └── TuitionFinancialService.php
```

### Schéma relationnel clé
- **Pas de table `levels` ni `sessions` dédiées** : les niveaux sont portés par `courses.name`, et les séances sont générées dynamiquement depuis `schedules` (créneaux hebdomadaires nullables / 1-N) et `schedule_exceptions` (`extra`, `cancelled`, `moved_out`, `moved_in`).
- **Pivot `class_student`** : la colonne auto-incrémentée `id` garantit l'ordre **FIFO** d'affichage du groupe ; `status` (`active` / `stopped`) et `stopped_at` conservent l'historique sans perte.
- **Moteur FIFO sans clé étrangère fragile** : les `N` premières présences `present` d'un élève dans un groupe (`date ASC, id ASC`) sont automatiquement considérées comme payées à partir de `SUM(sessions_purchased)`.
- **Tarifs & commissions** : `courses.price` et `courses.price_per_session` stockent le tarif par séance ; `teachers.commission_percentage` utilise l'opérateur `?? 50` (et jamais `?: 50`) afin de supporter un taux exact de **`0 %`**.

### Optimisations de performance
Conçue et validée sur une charge réelle de **~47 groupes, 500+ élèves uniques, 745 inscriptions, 5 100+ pointages et 1 200+ paiements** :
- Élimination des requêtes **N+1** sur les paiements élèves, la comptabilité, la paie professeurs et la liste des élèves via agrégations SQL groupées.
- Pagination côté serveur sur `/payments` avec préservation des KPI globaux.
- Chargement paresseux (*lazy loading* AJAX) des données et dates déplaçables sur `/attendance`.
- Index SQL dédiés ajoutés via migration additive (`schedules`, `attendance_records`, `tuition_payments`, `class_student`, `employee_payments`).
- Zéro requête HTTP externe au chargement du layout.

---

## ⚙️ Installation locale (Windows / Laragon ou standard)

```bash
git clone [https://github.com/lakhdar-djiad/Habiba-School.git](https://github.com/lakhdar-djiad/Habiba-School.git)
cd Habiba-School

composer install
cp .env.example .env
php artisan key:generate

# Configurer DB_DATABASE, DB_USERNAME, DB_PASSWORD dans .env, puis :
php artisan migrate

# Compiler les assets front-end
npm install
npm run build

# Lancer le serveur (hors Laragon)
php artisan serve
```

En production sous **Laragon (Windows 11)** :
```powershell
php artisan optimize:clear
php artisan optimize
```
*(Utiliser **uniquement** sur une nouvelle installation ou avec `--force` pour des migrations additives. Ne jamais exécuter `migrate:fresh` sur une base contenant des données réelles.)*

---

## 🧪 Tests

Pour exécuter la suite de tests automatisés :
```bash
php artisan test
```
Consultez le fichier **[`TESTING.md`](./TESTING.md)** pour la checklist complète de tests manuels (paiements FIFO, groupes sans horaire, commissions à `0 %`, impression thermique Xprinter XP-80C, bascule FR/AR RTL).

---

## 🔒 Sécurité & confidentialité

Ce dépôt contient **exclusivement le code source de l'application**. Pour des raisons de confidentialité :
- Aucune donnée réelle d'élèves, de parents, de numéros de téléphone ou de comptabilité n'est incluse.
- `.env`, les sauvegardes SQL/Excel (`backups/`), `storage/` et les scripts d'import de données réelles sont strictement exclus via `.gitignore`.

---

## 👤 Auteur

**Lakhdar Djiad Kaouache** — Développeur Full-Stack (PHP / Laravel / MySQL) & étudiant en Master Intelligence Artificielle  
GitHub : [@lakhdar-djiad](https://github.com/lakhdar-djiad)
