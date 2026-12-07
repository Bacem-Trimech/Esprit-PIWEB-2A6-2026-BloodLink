# Esprit-PIWEB-2A6-2026-BloodLink — Module Pharmacies

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-PDO-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Architecture](https://img.shields.io/badge/Architecture-MVC-D92735?style=flat-square)
![Esprit](https://img.shields.io/badge/Esprit%20School%20of%20Engineering-2A6%20PIWEB-B91C1C?style=flat-square)

Module **Pharmacies de garde, Catalogue des Médicaments & Stocks** et **Gestion du Profil Utilisateur (`Mon Profil`)** développé à **Esprit School of Engineering** (PIWEB – 2A6, année universitaire 2026–2027) dans le cadre de la plateforme **BloodLink**.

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
| **Visiteur / Patient (`DONNEUR`)** | Consultation des pharmacies de garde par ville/date, recherche de médicaments (nom, DCI, forme, dosage, ordonnance) et consultation des quantités disponibles par pharmacie ; gestion complète de *Mon Profil*. |
| **Responsable Pharmacie (`RESPONSABLE_PHARMACIE`)** | Gestion Back-Office (CRUD complet avec modales d’édition) des médicaments, des périodes de garde (avec contrôle anti-chevauchement) et des stocks par pharmacie. |
| **Administrateur (`ADMIN`)** | Tableau de bord synthétique du module et accès complet à la gestion des médicaments, gardes et disponibilités. |

---

## Features

- **Médicaments (`Medicament`)** — Catalogue structuré (nom, DCI, forme, dosage, ordonnance obligatoire), contrôle d’unicité anti-doublon (`uq_medicament`) et protection de suppression lorsqu’un stock actif existe.
- **Gardes de pharmacie (`GardePharmacie`)** — Planification des périodes datées (`start_date` → `end_date`) rattachées aux pharmacies de `etablissements_sante`, avec détection de chevauchement de garde.
- **Stocks / Disponibilités (`Disponibilite`)** — Association N..N `(etablissement_id, medicament_id)` permettant la mise à jour en temps réel des quantités en stock.
- **Mon Profil Utilisateur (`CompteController`)** — Édition du profil donneur (âge 18–100 ans, téléphone `+216`, ville, groupe sanguin, avatar Identicon SVG 5×5 ou photo téléversée avec réinitialisation), profil personnel épuré pour les responsables/admins, changement de mot de passe sécurisé et auto-désactivation du compte.
- **Sécurité & Interface** — Sessions sécurisées (`Service/Securite.php`), CSRF/XSS, validation double PHP + JavaScript, réinitialisation automatique des modales non enregistrées et thème **Light Luminous Aurora & Frosted Glass**.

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
Esprit-PIWEB-2A6-2026-BloodLink/ (branche Pharmacies)
├── config/config.php            # Connexion PDO Singleton
├── Model/
│   ├── EtablissementSante.php   # Référence des pharmacies (type = pharmacie)
│   ├── Medicament.php           # Entité médicament
│   ├── GardePharmacie.php       # Entité période de garde datée
│   ├── Disponibilite.php        # Entité stock en pharmacie (N..N)
│   └── Utilisateur.php          # Entité utilisateur partagée (7 rôles)
├── Controller/
│   ├── PharmacieController.php  # CRUD Médicaments, Gardes & Disponibilités
│   ├── CompteController.php     # Mon Profil, avatar, mot de passe & auto-désactivation
│   └── AuthController.php       # Connexion, déconnexion & inscription
├── Service/Securite.php         # Sessions, CSRF, XSS, en-têtes HTTP & RBAC
├── View/
│   ├── front-office/            # includes/ + pharmacies de garde, médicaments & mon profil
│   ├── back-office/             # partials/ + administration médicaments, gardes & stocks
│   ├── assets/                  # CSS (bloodlink.css, app.css, theme.css), JS, polices & images
│   └── uploads/                 # Avatars personnalisés
├── database/database.sql        # Script SQL complet de la base unifiée
└── index.php                    # Routeur frontal
```

---

## Getting Started

### Installation

1. **Cloner la branche `Pharmacies`** dans `C:\xampp\htdocs` :
   ```bash
   git clone -b Pharmacies https://github.com/Bacem-Trimech/Esprit-PIWEB-2A6-2026-BloodLink.git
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
- Consulter les pharmacies de garde et stocks librement, ou se connecter en tant que **`DONNEUR`** (`Mon Profil`), **`RESPONSABLE_PHARMACIE`** ou **`ADMIN`**.

---

## Academic Context

Developed at **Esprit School of Engineering – Tunisia**  
**PIWEB – 2A6 | Academic Year 2026–2027**

---

## Contributors

- **Aala Werchfani** — Module `Pharmacies` (`Medicament`, `GardePharmacie`, `Disponibilite`) & Gestion du Profil Utilisateur (`CompteController`)

---

## Acknowledgments

- Équipe pédagogique et tuteurs du module **PIWEB** à **Esprit School of Engineering**.

---

## Licence

Projet académique réalisé à **Esprit School of Engineering** (année universitaire 2026–2027).

---

## Base de Données & Schéma

### Tables utilisées par le module `Pharmacies`

| Table SQL | Entité MVC | Clés (PK / FK) | Rôle |
| :--- | :--- | :--- | :--- |
| `etablissements_sante` | `EtablissementSante` | `PK id` | Pharmacies enregistrées (`type = 'pharmacie'`) |
| `medicaments` | `Medicament` | `PK id` | Catalogue des médicaments (DCI, forme, dosage, ordonnance) |
| `gardes_pharmacie` | `GardePharmacie` | `PK id`, `FK etablissement_id → etablissements_sante` | Périodes datées de garde des pharmacies |
| `disponibilites` | `Disponibilite` | `PK id`, `FK etablissement_id`, `FK medicament_id` | Table d’association N..N gérant le stock par pharmacie |
| `utilisateurs` | `Utilisateur` | `PK id` | Comptes utilisateurs, avatars et gestion du profil |

### Schéma relationnel

```mermaid
classDiagram
    EtablissementSante "1" --> "0..*" GardePharmacie : assure
    EtablissementSante "1" --> "0..*" Disponibilite : stocke
    Medicament "1" --> "0..*" Disponibilite : disponible_en
    Utilisateur "0..1" ..> "0..*" GardePharmacie : gere
```
