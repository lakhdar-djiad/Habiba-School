# Habiba School — Gestion Scolaire & Financière (100 % Hors-Ligne)

Application web **Laravel 12 + MySQL** conçue pour la gestion quotidienne d'un établissement de cours de soutien et de langues sous **Windows 11 / Laragon**, optimisée pour **écran tactile 11,6 pouces**, **bilingue Français / Arabe**, **100 % hors-ligne** (aucun CDN externe) avec impression thermique **80 mm (Xprinter XP-80C)**.

---

## Fonctionnalités principales

- **Présences « Date d'abord » :** pointage tactile 3 états (`Vide` / `+ Présent` / `- Absent`) sans absences automatiques, tableau mensuel façon registre papier, séances exceptionnelles (`extra`, déplacement, annulation), bouton rapide **`PAYER`** intégré à l'appel du jour et statut réversible **`Arrêté` (`متوقف`)** par groupe.
- **Groupes & Emplois du temps flexibles :** nommage uniforme *Professeur en premier* (FR/AR), 0, 1 ou plusieurs créneaux hebdomadaires éditables librement sans blocage de conflit, et support automatique de 4 séances hebdomadaires par mois pour les groupes sans horaire fixe.
- **Paiements Élèves & Moteur FIFO :** saisie simplifiée en **DA** avec calcul automatique des séances achetées selon le tarif du groupe (`price_per_session`), coloration FIFO (payé / impayé), suivi exact des dettes et des **avances** (`Avance` / `تسبيق`), boutons empilés **`Enregistrer`** et **`Imprimer reçu`** avec protection anti-doublon.
- **Paiements Enseignants & Commissions :** calcul automatique des honoraires sur présences réelles (avec support exact de `0 %` pour les cours assurés par la direction), commission en lecture seule côté paiement et modifiable côté fiche Enseignant.
- **Impression thermique silencieuse 80 mm :** helper centralisé par `<iframe>` caché (`?autoprint=0`) compatible `--kiosk-printing` sur Xprinter XP-80C, sans ouvrir d'onglet Chrome orphelin.
- **Comptabilité, Excursions & Sauvegardes :** tableau comptable agrégé, gestion complète des excursions, sauvegarde SQL via `backup_db.bat` (PHP PDO, rotation 15 copies) et sauvegarde Excel mensuelle (`.csv` UTF-8 avec BOM) manuelle et **automatique sans cron** (phase `terminate()`).

---

## Stack technique

- **Backend :** PHP 8.4 (`^8.2`), Laravel 12.57, Laravel Fortify, MySQL 8 / SQLite (`:memory:` pour les tests)
- **Frontend :** Blade, Tailwind CSS 4.2, Vite 7.3, Vanilla JS / Fetch AJAX (zéro CDN externe)
- **Tests :** Pest 4.4

---

## Installation & Tests

Consultez le guide complet **[TESTING.md](TESTING.md)** pour :
- l'installation locale et le lancement sur une base fictive,
- l'exécution de la suite automatisée **Pest** (`php artisan test`),
- la checklist complète de tests manuels pas à pas,
- les règles de sécurité en production.
