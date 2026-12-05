# Esprit-PIWEB-2A6-2026-BloodLink — Module Rendez-vous

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-PDO-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Architecture](https://img.shields.io/badge/Architecture-MVC-D92735?style=flat-square)
![Esprit](https://img.shields.io/badge/Esprit%20School%20of%20Engineering-2A6%20PIWEB-B91C1C?style=flat-square)

Module **Praticiens & Rendez-vous médicaux** et **Administration des Utilisateurs & Rôles (Back-Office CRUD)** développé à **Esprit School of Engineering** (PIWEB – 2A6, année universitaire 2026–2027) dans le cadre de la plateforme **BloodLink**.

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
| **Visiteur / Patient (`DONNEUR`)** | Consultation des praticiens par spécialité, recherche de disponibilités, réservation de rendez-vous en ligne avec vérification des créneaux et suivi des demandes depuis *Mes rendez-vous*. |
| **Responsable Rendez-vous (`RESPONSABLE_RDV`)** | Gestion complète (CRUD avec modale d’édition) des praticiens et validation/annulation/suppression des rendez-vous patients. |
| **Administrateur (`ADMIN`)** | Tableau de bord, gestion complète des utilisateurs (`UtilisateurController` : création, recherche, attribution des 7 rôles, activation/suspension, suppression) et accès complet au module Rendez-vous. |

---

## Features

- **Praticiens (`Praticien`)** — Catalogue filtrable par spécialité et mot-clé, liaison optionnelle à un établissement de l’annuaire (`etablissement_id`), ajout, modification par modale et suppression protégée si des rendez-vous actifs existent.
- **Rendez-vous médicaux (`RendezVous`)** — Réservation sur créneaux horaires (`07:00 – 21:00`), rejet des dates passées, contrôle anti-doublon praticien et patient, gestion des statuts (`En attente`, `Confirmé`, `Annulé`) et annulation patient.
- **Gestion des Utilisateurs & Rôles (`UtilisateurController`)** — CRUD complet Back-Office réservé à `ADMIN`, recherche instantanée, changement rapide de rôle en ligne parmi les 7 rôles de la plateforme, activation/désactivation et protection contre l’auto-suppression.
- **Sécurité, Validation & Interface** — Sessions sécurisées (`Service/Securite.php`), CSRF/XSS, validation double PHP + JavaScript, préfixe téléphonique `+216` (8 chiffres), avatar Identicon SVG 5×5 pour les patients, réinitialisation automatique des modales non enregistrées et thème **Light Luminous Aurora & Frosted Glass**.

---

## Tech Stack

### Frontend
- **HTML5 / CSS3** — `View/assets/css/bloodlink.css`, `View/assets/css/app.css`, `View/assets/css/theme.css` (polices locales `Plus Jakarta Sans` & `Inter`)
- **JavaScript ES6** — `View/assets/js/validation.js`, `forms.js`, `experience.js`, `design.js`

### Backend
- **PHP 8.2+** — Architecture MVC stricte (zéro SQL hors `Controller/`), Singleton PDO (`Database::getConnexion()`)
- **MySQL / MariaDB** — Base unifiée `bloodlink_piweb_2a6` (`database/database.sql`)

---

## Architecture

```text
Esprit-PIWEB-2A6-2026-BloodLink/ (branche RendezVous)
├── config/config.php            # Connexion PDO Singleton
├── Model/
│   ├── Praticien.php            # Entité praticien (spécialité, tarif, jours de travail)
│   ├── RendezVous.php           # Entité rendez-vous médical
│   └── Utilisateur.php          # Entité utilisateur partagée (7 rôles)
├── Controller/
│   ├── PraticienController.php  # CRUD Praticiens
│   ├── RendezVousController.php # Prise de RDV, anti-doublon & validation
│   ├── UtilisateurController.php# CRUD Administrateur Utilisateurs & Rôles
│   └── AuthController.php       # Connexion, déconnexion & inscription
├── Service/Securite.php         # Sessions, CSRF, XSS, en-têtes HTTP & RBAC
├── View/
│   ├── front-office/            # includes/ + pages publiques & espace patient
│   ├── back-office/             # partials/ + gestion praticiens, RDV & utilisateurs
│   ├── assets/                  # CSS (bloodlink.css, app.css, theme.css), JS, polices & images
│   └── uploads/
├── database/database.sql        # Script SQL complet de la base unifiée
└── index.php                    # Routeur frontal
```

---

## Getting Started

### Installation

1. **Cloner la branche `RendezVous`** dans `C:\xampp\htdocs` :
   ```bash
   git clone -b RendezVous https://github.com/Bacem-Trimech/Esprit-PIWEB-2A6-2026-BloodLink.git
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
- Se connecter en tant que **`DONNEUR`** pour réserver/suivre un rendez-vous, **`RESPONSABLE_RDV`** pour gérer les praticiens et rendez-vous, ou **`ADMIN`** pour administrer les utilisateurs et rôles.

---

## Academic Context

Developed at **Esprit School of Engineering – Tunisia**  
**PIWEB – 2A6 | Academic Year 2026–2027**

---

## Contributors

- **Hedia Ben Nacer** — Module `RendezVous` (`Praticien`, `RendezVous`) & Gestion Back-Office des Utilisateurs et Rôles (`UtilisateurController`)

---

## Acknowledgments

- Équipe pédagogique et tuteurs du module **PIWEB** à **Esprit School of Engineering**.

---

## Licence

Projet académique réalisé à **Esprit School of Engineering** (année universitaire 2026–2027).

---

## Base de Données & Schéma

### Tables utilisées par le module `RendezVous`

| Table SQL | Entité MVC | Clés (PK / FK) | Rôle |
| :--- | :--- | :--- | :--- |
| `utilisateurs` | `Utilisateur` | `PK id` | Comptes patients, responsables et administrateurs (7 rôles) |
| `praticiens` | `Praticien` | `PK id_praticien`, `FK etablissement_id → etablissements_sante` *(opt.)* | Médecins et spécialistes disponibles à la réservation |
| `rendez_vous` | `RendezVous` | `PK id_rdv`, `FK id_praticien → praticiens`, `FK utilisateur_id → utilisateurs` | Rendez-vous médicaux datés avec statut et contrôle anti-doublon |
| `etablissements_sante` | *(Référence partagée)* | `PK id` | Établissements de santé auxquels les praticiens peuvent être rattachés |

### Schéma relationnel

```mermaid
classDiagram
    EtablissementSante "0..1" --> "0..*" Praticien : rattache
    Praticien "1" --> "0..*" RendezVous : planifie
    Utilisateur "0..1" --> "0..*" RendezVous : prend
```

## Correctifs de validation des rendez-vous

- Les horaires acceptés côté serveur sont strictement les créneaux de 30 minutes proposés dans le formulaire, entre 07:00 et 21:00.
- La date de réservation côté navigateur est limitée à aujourd'hui et à 12 mois à l'avance ; le serveur reste la validation de référence.
- La gestion administrative empêche désormais de réserver le même créneau pour un patient déjà lié à un autre rendez-vous actif.
- Lorsqu'un rendez-vous historique est uniquement modifié (sans changer sa date ni son heure), il reste possible de mettre à jour ses informations ou son statut. Si son créneau est déplacé, la nouvelle date doit être future.
- La validation JavaScript calcule la date locale du navigateur, sans décalage UTC.

Les fichiers PHP ont été vérifiés avec `php -l` et les fichiers JavaScript avec `node --check`.
