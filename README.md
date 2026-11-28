# Esprit-PIWEB-2A6-2026-BloodLink — Module Pharmacies de garde & Mon Profil

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-PDO-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Architecture](https://img.shields.io/badge/Architecture-MVC-D92735?style=flat-square)
![Esprit](https://img.shields.io/badge/Esprit%20School%20of%20Engineering-2A6%20PIWEB-B91C1C?style=flat-square)

## Overview

Module **Pharmacies de garde, Médicaments & Disponibilités** + **Mon Profil, Mot de passe & Auto-désactivation** développé à **Esprit School of Engineering – Tunisia** dans le cadre du module **PIWEB – 2A6 (2026–2027)** pour la plateforme **BloodLink**.

## Features

- **Pharmacies de garde (`GardePharmacie`)** — Affichage temps réel des pharmacies de garde du jour (table partagée `etablissements_sante`), filtres par ville/recherche, planification CRUD Back-Office avec contrôle anti-chevauchement des périodes de garde.
- **Catalogue des médicaments (`Medicament`)** — Recherche par nom commercial, DCI, dosage ou ordonnance, CRUD complet avec détection de doublon (`uq_medicament`) et blocage de suppression si du stock existe.
- **Stocks / Disponibilités (`Disponibilite`)** — Mise à jour par pharmacie × médicament (upsert `uq_dispo`), badges en stock / rupture et recherche en temps réel.
- **Mon Profil & Sécurité du Compte (Membre 4 — User)** — Édition du profil personnel (profil donneur complet 18+ ans vs profil staff épuré), changement de mot de passe (`password_verify` + `password_hash` + `session_regenerate_id(true)`) et auto-désactivation sécurisée du compte avec garde du dernier administrateur actif.
- **Sécurité & Sessions (Workshop Sécurité)** — Session `BLOODLINKSESSID` (`HttpOnly`, `SameSite=Lax`, timeout 30 min), CSRF (`hash_equals`), XSS (`e()`), CSP, PDO préparé et masquage des erreurs SQL.

## Tech Stack

### Frontend
- **HTML5 / CSS3** — `View/assets/css/bloodlink.css`, `View/assets/css/app.css`
- **JavaScript ES6** — `validation.js`, `experience.js`, `forms.js`

### Backend
- **PHP 8.2+** — MVC strict (zéro SQL hors `Controller/`), Singleton PDO
- **MySQL / MariaDB** — Base unifiée `bloodlink_piweb_2a6` (`database/database.sql`)

## Architecture

```text
Esprit-PIWEB-2A6-2026-BloodLink/ (branche Pharmacies)
├── config/config.php
├── database/database.sql
├── Model/
│   ├── EtablissementSante.php
│   ├── Medicament.php
│   ├── GardePharmacie.php
│   ├── Disponibilite.php
│   └── Utilisateur.php
├── Controller/
│   ├── PharmacieController.php  # CRUD Médicaments, Gardes & Disponibilités
│   ├── CompteController.php     # Mon Profil, Mot de passe & Auto-désactivation
│   └── AuthController.php       # Connexion, Déconnexion, Inscription
├── Service/Securite.php         # Sessions, CSRF, XSS, en-têtes HTTP, RBAC
├── View/
│   ├── assets/                  # CSS, JS, images
│   ├── uploads/
│   ├── front-office/            # layout.php, page.php, includes/
│   └── back-office/             # layout.php, page.php, partials/
└── index.php                    # Routeur frontal sécurisé
```

## Contributors

- **Aala Werchfani** — Module `Pharmacies` (`Medicament`, `GardePharmacie`, `Disponibilite`) & Gestion du Profil Utilisateur (`CompteController`)

## Academic Context

Developed at **Esprit School of Engineering – Tunisia** — **PIWEB · 2A6 · 2026–2027**.

## Getting Started

1. Cloner le dépôt dans `C:\xampp\htdocs` et basculer sur la branche :
   ```bash
   git clone https://github.com/Bacem-Trimech/Esprit-PIWEB-2A6-2026-BloodLink.git
   cd Esprit-PIWEB-2A6-2026-BloodLink
   git checkout Pharmacies
   ```
2. Démarrer **Apache** et **MySQL** dans XAMPP.
3. Importer `database/database.sql` dans `http://localhost/phpmyadmin`.
4. Ouvrir `http://localhost/Esprit-PIWEB-2A6-2026-BloodLink/index.php`.

## Acknowledgments

- Équipe pédagogique et tuteurs du module **PIWEB** à **Esprit School of Engineering**.

---

## Entités & Diagramme de Classes

| Entité | Table SQL | Rôle principal |
| :--- | :--- | :--- |
| **`Medicament`** | `medicaments` | Référence du catalogue (nom, DCI, forme, dosage, ordonnance). |
| **`GardePharmacie`** | `gardes_pharmacie` | Période de garde planifiée pour une pharmacie de l’annuaire. |
| **`Disponibilite`** | `disponibilites` | Quantité en stock d’un médicament dans une pharmacie donnée. |
| **`Utilisateur`** | `utilisateurs` | Compte unifié gérant son profil, son mot de passe et son activation. |

```mermaid
classDiagram
    class EtablissementSante {
        +int id
        +string nom
        +string type
        +string ville
    }
    class Medicament {
        +int id
        +string name
        +string dci
        +string form
        +string dosage
        +bool requires_prescription
    }
    class GardePharmacie {
        +int id
        +int etablissement_id
        +date start_date
        +date end_date
        +string notes
    }
    class Disponibilite {
        +int id
        +int etablissement_id
        +int medicament_id
        +int quantity
    }
    class Utilisateur {
        +int id
        +string nom
        +string email
        +string role
        +bool actif
    }
    EtablissementSante "1" --> "*" GardePharmacie : assure
    EtablissementSante "1" --> "*" Disponibilite : détient
    Medicament "1" --> "*" Disponibilite : stocké_en
    Utilisateur ..> EtablissementSante : consulte / gère
```
