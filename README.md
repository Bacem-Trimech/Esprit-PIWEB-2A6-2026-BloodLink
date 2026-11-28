# Esprit-PIWEB-2A6-2026-BloodLink — Module Annuaire Médical & Authentification

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-PDO-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Architecture](https://img.shields.io/badge/Architecture-MVC-D92735?style=flat-square)
![Esprit](https://img.shields.io/badge/Esprit%20School%20of%20Engineering-2A6%20PIWEB-B91C1C?style=flat-square)

## Overview

Module **Annuaire Médical & Services de Santé** + **Authentification (Connexion / Déconnexion / Redirection par rôle)** développé à **Esprit School of Engineering – Tunisia** dans le cadre du module **PIWEB – 2A6 (2026–2027)** pour la plateforme **BloodLink**.

## Features

- **Établissements de santé (`EtablissementSante`)** — Répertoire des hôpitaux, cliniques, polycliniques, pharmacies et laboratoires avec filtres (type, ville, urgences 24/7, mot-clé), fiche détaillée, ajout, modification par modale et suppression sécurisée (refusée tant que des services y sont rattachés).
- **Services médicaux (`ServiceMedical`)** — Services internes par établissement (spécialité, horaires, téléphone direct, urgences 24/7) avec détection des doublons par établissement.
- **Authentification (Membre 3 — User)** — Connexion avec `password_verify`, blocage des comptes désactivés, `session_regenerate_id(true)`, message neutre anti-énumération, déconnexion complète (session + cookie), inscription `DONNEUR` et redirection automatique selon le rôle (`ADMIN`, `RESPONSABLE_ANNUAIRE`, `DONNEUR`).
- **Sécurité & Sessions (Workshop Sécurité)** — Session `BLOODLINKSESSID` (`HttpOnly`, `SameSite=Lax`, expiration 30 min), CSRF (`hash_equals`), XSS (`e()`), en-têtes CSP, PDO préparé et erreurs SQL masquées.
- **Validation Client + Serveur** — Contrôles PHP (`Controller/*.php`) et JavaScript (`View/assets/js/validation.js`), modales réinitialisées à la fermeture sans sauvegarde.

## Tech Stack

### Frontend
- **HTML5 / CSS3** — `View/assets/css/bloodlink.css`, `View/assets/css/app.css`
- **JavaScript ES6** — `validation.js`, `experience.js`, `forms.js`

### Backend
- **PHP 8.2+** — MVC strict (zéro SQL hors `Controller/`), Singleton PDO
- **MySQL / MariaDB** — Base unifiée `bloodlink_piweb_2a6` (`database/database.sql`)

## Architecture

```text
Esprit-PIWEB-2A6-2026-BloodLink/ (branche AnnuaireMedicale)
├── config/config.php
├── database/database.sql
├── Model/
│   ├── EtablissementSante.php
│   ├── ServiceMedical.php
│   └── Utilisateur.php
├── Controller/
│   ├── AnnuaireController.php   # CRUD établissements & services, filtres, stats
│   └── AuthController.php       # Connexion, déconnexion, inscription, redirection par rôle
├── Service/Securite.php         # Sessions, CSRF, XSS, en-têtes HTTP, RBAC
├── View/
│   ├── assets/                  # CSS, JS, images
│   ├── uploads/
│   ├── front-office/            # layout.php, page.php, includes/
│   └── back-office/             # layout.php, page.php, partials/
└── index.php                    # Routeur frontal sécurisé
```

## Contributors

- **Khalil Talbi** — Module `AnnuaireMedicale` (`EtablissementSante`, `ServiceMedical`) & Authentification (`AuthController`)

## Academic Context

Developed at **Esprit School of Engineering – Tunisia** — **PIWEB · 2A6 · 2026–2027**.

## Getting Started

1. Cloner le dépôt dans `C:\xampp\htdocs` et basculer sur la branche :
   ```bash
   git clone https://github.com/Bacem-Trimech/Esprit-PIWEB-2A6-2026-BloodLink.git
   cd Esprit-PIWEB-2A6-2026-BloodLink
   git checkout AnnuaireMedicale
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
| **`EtablissementSante`** | `etablissements_sante` | Hôpital, clinique, polyclinique, pharmacie ou laboratoire du répertoire. |
| **`ServiceMedical`** | `services_medicaux` | Service interne d’un établissement (spécialité, horaires, urgences 24/7). |
| **`Utilisateur`** | `utilisateurs` | Compte unifié (7 rôles) authentifié via `AuthController`. |

```mermaid
classDiagram
    class EtablissementSante {
        +int id
        +string nom
        +string type
        +string ville
        +string adresse
        +string telephone
        +string email
    }
    class ServiceMedical {
        +int id
        +int etablissement_id
        +string nom
        +string specialite
        +string horaires
        +bool est_urgence
    }
    class Utilisateur {
        +int id
        +string nom
        +string email
        +string role
        +bool actif
    }
    EtablissementSante "1" --> "*" ServiceMedical : contient
    Utilisateur ..> EtablissementSante : consulte / gère
```
