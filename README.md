# Esprit-PIWEB-2A6-2026-BloodLink — Module Annuaire Médical

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-PDO-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Architecture](https://img.shields.io/badge/Architecture-MVC-D92735?style=flat-square)
![Esprit](https://img.shields.io/badge/Esprit%20School%20of%20Engineering-2A6%20PIWEB-B91C1C?style=flat-square)

Module **Annuaire Médical (Établissements de santé & Services médicaux)** et **Authentification / Connexion & Redirection par Rôle** développé à **Esprit School of Engineering** (PIWEB – 2A6, année universitaire 2026–2027) dans le cadre de la plateforme **BloodLink**.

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
| **Visiteur / Patient (`DONNEUR`)** | Recherche et filtrage des établissements (hôpital, clinique, polyclinique, pharmacie, laboratoire) par type, ville et mot-clé, et consultation de chaque fiche établissement détaillée avec ses services médicaux. |
| **Responsable Annuaire (`RESPONSABLE_ANNUAIRE`)** | Gestion complète Back-Office (CRUD avec modales d’édition et onglets dédiés) des établissements de santé et des services médicaux internes. |
| **Administrateur (`ADMIN`)** | Tableau de bord synthétique de l’annuaire et accès complet à la gestion des établissements et services. |

---

## Features

- **Établissements de santé (`EtablissementSante`)** — Répertoire unifié MySQL (hôpitaux, cliniques, polycliniques, pharmacies, laboratoires) avec détection des doublons, coordonnées téléphoniques `+216`, horaires, statut d’ouverture et fiche détaillée.
- **Services médicaux (`ServiceMedical`)** — Départements internes rattachés à chaque établissement (urgences, cardiologie, pédiatrie, imagerie, etc.) avec filtrage par établissement, ajout, modification par modale et suppression.
- **Authentification & Redirection par Rôle (`AuthController`)** — Connexion sécurisée (`password_verify`, régénération d’ID de session, message d’erreur neutre), inscription, déconnexion avec destruction complète de session et redirection automatique selon le rôle (`DONNEUR`, `RESPONSABLE_ANNUAIRE`, `ADMIN`).
- **Sécurité, Validation & Interface** — Sessions sécurisées (`Service/Securite.php`), CSRF/XSS, validation double PHP + JavaScript, préfixe téléphonique `+216` (8 chiffres), avatar Identicon SVG 5×5, réinitialisation automatique des modales non enregistrées et thème **Light Luminous Aurora & Frosted Glass**.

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
Esprit-PIWEB-2A6-2026-BloodLink/ (branche AnnuaireMedicale)
├── config/config.php            # Connexion PDO Singleton
├── Model/
│   ├── EtablissementSante.php   # Entité établissement de santé
│   ├── ServiceMedical.php       # Entité service médical interne
│   └── Utilisateur.php          # Entité utilisateur partagée (7 rôles)
├── Controller/
│   ├── AnnuaireController.php   # CRUD Établissements & Services + recherche
│   └── AuthController.php       # Connexion, déconnexion, inscription & redirection par rôle
├── Service/Securite.php         # Sessions, CSRF, XSS, en-têtes HTTP & RBAC
├── View/
│   ├── front-office/            # includes/ + annuaire public & fiche établissement
│   ├── back-office/             # partials/ + administration établissements & services
│   ├── assets/                  # CSS (bloodlink.css, app.css, theme.css), JS, polices & images
│   └── uploads/
├── database/database.sql        # Script SQL complet de la base unifiée
└── index.php                    # Routeur frontal
```

---

## Getting Started

### Installation

1. **Cloner la branche `AnnuaireMedicale`** dans `C:\xampp\htdocs` :
   ```bash
   git clone -b AnnuaireMedicale https://github.com/Bacem-Trimech/Esprit-PIWEB-2A6-2026-BloodLink.git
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
- Parcourir librement l’annuaire public ou se connecter en tant que **`RESPONSABLE_ANNUAIRE`** / **`ADMIN`** pour administrer les établissements et services.

---

## Academic Context

Developed at **Esprit School of Engineering – Tunisia**  
**PIWEB – 2A6 | Academic Year 2026–2027**

---

## Contributors

- **Khalil Talbi** — Module `AnnuaireMedicale` (`EtablissementSante`, `ServiceMedical`) & Authentification / Redirection par Rôle (`AuthController`)

---

## Acknowledgments

- Équipe pédagogique et tuteurs du module **PIWEB** à **Esprit School of Engineering**.

---

## Licence

Projet académique réalisé à **Esprit School of Engineering** (année universitaire 2026–2027).

---

## Base de Données & Schéma

### Tables utilisées par le module `AnnuaireMedicale`

| Table SQL | Entité MVC | Clés (PK / FK) | Rôle |
| :--- | :--- | :--- | :--- |
| `etablissements_sante` | `EtablissementSante` | `PK id` | Répertoire central des hôpitaux, cliniques, pharmacies et laboratoires |
| `services_medicaux` | `ServiceMedical` | `PK id`, `FK etablissement_id → etablissements_sante` | Services médicaux rattachés à chaque établissement |
| `utilisateurs` | `Utilisateur` | `PK id` | Comptes utilisateurs et rôles pour l’authentification |

### Schéma relationnel

```mermaid
classDiagram
    EtablissementSante "1" --> "0..*" ServiceMedical : propose
    Utilisateur "0..1" ..> "0..*" EtablissementSante : administre
```
