# BloodLink — Collectes et Dons de Sang

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-PDO-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Architecture](https://img.shields.io/badge/Architecture-MVC-D92735?style=flat-square)
![Esprit](https://img.shields.io/badge/Esprit%20School%20of%20Engineering-2A6%20PIWEB-B91C1C?style=flat-square)

Application web **PHP / MySQL (MVC)** développée à **Esprit School of Engineering** (PIWEB – 2A6, année universitaire 2026–2027), dédiée à la planification des collectes de sang, au suivi médical pré-don, à la qualification biologique des poches en laboratoire, aux alertes urgentes **SOS Sang** et au socle utilisateurs/sécurité.

---

## Table des Matières

- [Overview](#overview)
- [Features](#features)
- [Tech Stack](#tech-stack)
- [Architecture](#architecture)
- [Getting Started](#getting-started)
- [Academic Context](#academic-context)
- [Contributors](#contributors)
- [Acknowledgments](#acknowledgments)
- [Licence](#licence)
- [Base de Données & Schéma](#base-de-données--schéma)

---

## Overview

| Espace | Actions principales |
| :--- | :--- |
| **Visiteur** | Consultation des collectes publiées, filtrage par ville/dates/horaires et publication d’alertes urgentes SOS Sang (validité 2h) reliées à l’annuaire des établissements ou en saisie libre. |
| **Donneur (`DONNEUR`)** | Inscription, profil avec avatar Identicon SVG 5×5 généré automatiquement ou photo personnalisée, réservation de créneau, carte QR donneur, suivi du délai légal de 12 semaines et historique des examens/dons. |
| **Responsable (`RESPONSABLE`)** | Gestion des collectes et galeries photos (affiche + jusqu’à 4 photos), accueil des donneurs (en ligne, sur place, scan QR), examen pré-don, prélèvement par poches (`450 ml`), validation laboratoire et paramètres du centre. |
| **Administrateur (`ADMIN`)** | Tableaux de bord du sang sain par groupe sanguin, bilans détaillés par collecte, gestion des comptes et rôles, invitations personnel et modération SOS. |

---

## Features

- **Collectes & Créneaux** — Filtrage par ville, plage de dates (`Du / Au`) et plage horaire (`De / À`), gestion de capacité par créneau et double aperçu d’images (affiche + galerie).
- **Parcours Médical & Laboratoire** — Examen pré-don (`APTE` / `AJOURNE` avec contrôle tension systolique > diastolique), prélèvement par poches (`1 poche = 450 ml` par défaut, jusqu’à 4 poches), dépistages (`VIH`, `VHB`, `VHC`, `Syphilis`) et calcul automatique du délai de 12 semaines.
- **Alertes SOS Sang (2h)** — Publication d’appels urgents avec matrice de compatibilité sanguine, sélection d’un hôpital de l’annuaire ou option *Autre établissement (saisir manuellement)* et expiration automatique après 2 heures.
- **Socle Utilisateurs & Sécurité (`Utilisateur` + `Service/Securite.php`)** — Sessions sécurisées (`use_strict_mode`, `HttpOnly`, `SameSite=Lax`, expiration 30 min, `session_regenerate_id(true)`), hachage `password_hash`, protection CSRF `hash_equals`, échappement XSS, contrôle d’accès par rôle, validation double PHP + JavaScript et préfixe téléphonique permanent `+216` (8 chiffres).

---

## Tech Stack

### Frontend
- **HTML5 / CSS3** — `View/assets/css/bloodlink.css`, `View/assets/css/app.css`, `View/assets/css/theme.css` (thème **Light Luminous Aurora & Frosted Glass** avec polices locales `Plus Jakarta Sans` & `Inter`)
- **JavaScript ES6** — `View/assets/js/validation.js`, `forms.js`, `experience.js`, `design.js`, `vendor/qrcode.js`

### Backend
- **PHP 8.2+** — Architecture MVC stricte, Singleton PDO (`Database::getConnexion()`), sessions sécurisées
- **MySQL / MariaDB** — Base relationnelle `bloodlink_piweb_2a6` (`database/database.sql`)

---

## Architecture

```text
Esprit-PIWEB-2A6-2026-BloodLink/ (branche BloodLink)
├── config/config.php          # Connexion PDO Singleton
├── Model/                     # 9 entités métier (Utilisateur, CollecteSang, CreneauCollecte, ParticipationCollecte, ExamenPreDon, DonSang, ResultatLaboratoire, AlerteSos, ParametreResponsable)
├── Controller/                # 9 contrôleurs (Auth, Utilisateur, Collecte, Invitation, Compte, Sos, TableauBord, Parametre, Medical)
├── Service/Securite.php       # Sessions, rôles, CSRF, XSS & en-têtes HTTP
├── View/
│   ├── front-office/          # includes/ (head, navbar, footer, scripts) + vues publiques & donneur
│   ├── back-office/           # partials/ (head, sidebar, header, footer, scripts) + vues responsable & admin
│   ├── assets/                # CSS (bloodlink.css, app.css, theme.css), JS, polices & illustrations
│   └── uploads/               # Affiches de collectes et avatars donneurs
├── database/database.sql      # Schéma SQL complet
└── index.php                  # Routeur frontal
```

---

## Getting Started

### Installation

1. **Cloner la branche `BloodLink`** dans `C:\xampp\htdocs` :
   ```bash
   git clone -b BloodLink https://github.com/Bacem-Trimech/Esprit-PIWEB-2A6-2026-BloodLink.git
   cd Esprit-PIWEB-2A6-2026-BloodLink
   ```
2. **Démarrer Apache et MySQL** dans XAMPP.
3. **Importer `database/database.sql`** dans `http://localhost/phpmyadmin`.
4. **Ouvrir l’application** :
   ```text
   http://localhost/Esprit-PIWEB-2A6-2026-BloodLink/
   ```

### Utilisation

- Vérifier PHP : `php -v` (PHP 8.2+ recommandé).
- Créer un compte donneur depuis **Inscription** ou se connecter en tant que **Responsable** / **Administrateur** pour accéder au Back-Office.

---

## Academic Context

Developed at **Esprit School of Engineering – Tunisia**  
**PIWEB – 2A6 | Academic Year 2026–2027**

---

## Contributors

- **Bacem Trimech** — Module `BloodLink` (Collectes, Dons, Suivi Médical, SOS Sang) & Socle Utilisateurs / Sécurité (`Utilisateur`, `Service/Securite.php`, Inscription)

---

## Acknowledgments

- Équipe pédagogique et tuteurs du module **PIWEB** à **Esprit School of Engineering**.

---

## Licence

Projet académique réalisé à **Esprit School of Engineering** (année universitaire 2026–2027).

---

## Base de Données & Schéma

### Tables utilisées par le module `BloodLink`

| Table SQL | Entité MVC | Clés (PK / FK) | Rôle |
| :--- | :--- | :--- | :--- |
| `utilisateurs` | `Utilisateur` | `PK id` | Comptes utilisateurs, rôles, QR donneur, avatar et invitations |
| `collectes` | `CollecteSang` | `PK id`, `FK organisateur_id → utilisateurs` | Campagnes de don du sang, horaires, affiche et galerie photos |
| `creneaux` | `CreneauCollecte` | `PK id`, `FK collecte_id → collectes` | Créneaux horaires d’une collecte avec capacité |
| `participations` | `ParticipationCollecte` | `PK id`, `FK collecte_id`, `FK creneau_id`, `FK donneur_id` | Réservations en ligne et accueils sur place |
| `examens_pre_don` | `ExamenPreDon` | `PK id`, `FK participation_id`, `FK saisi_par` | Examen médical pré-don (`APTE` / `AJOURNE`) |
| `dons_sang` | `DonSang` | `PK id`, `FK participation_id`, `FK confirme_par` | Prélèvements confirmés par nombre de poches (`450 ml`) |
| `resultats_laboratoire` | `ResultatLaboratoire` | `PK id`, `FK participation_id`, `FK saisi_par` | Dépistages sérologiques, groupe confirmé et date du prochain don |
| `alertes_sos` | `AlerteSos` | `PK id`, `FK etablissement_id → etablissements_sante` *(opt.)* | Alertes urgentes SOS Sang valables 2 heures |
| `parametres_responsable` | `ParametreResponsable` | `PK id`, `FK responsable_id → utilisateurs` | Configuration du centre du responsable |

### Schéma relationnel (9 entités)

```mermaid
classDiagram
    Utilisateur "1" --> "0..*" CollecteSang : organise
    Utilisateur "1" --> "0..1" ParametreResponsable : configure
    Utilisateur "1" --> "0..*" ParticipationCollecte : participe
    Utilisateur "0..1" ..> "0..*" AlerteSos : publie_ou_modere
    CollecteSang "1" --> "1..*" CreneauCollecte : contient
    CollecteSang "1" --> "0..*" ParticipationCollecte : accueille
    CreneauCollecte "0..1" --> "0..*" ParticipationCollecte : reserve
    ParticipationCollecte "1" --> "0..1" ExamenPreDon : evalue
    ParticipationCollecte "1" --> "0..1" DonSang : confirme
    ParticipationCollecte "1" --> "0..1" ResultatLaboratoire : qualifie
```
