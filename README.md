# Esprit-PIWEB-2A6-2026-BloodLink — Module Rendez-vous & Gestion des Utilisateurs

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-PDO-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Architecture](https://img.shields.io/badge/Architecture-MVC-D92735?style=flat-square)
![Esprit](https://img.shields.io/badge/Esprit%20School%20of%20Engineering-2A6%20PIWEB-B91C1C?style=flat-square)

## Overview

Module **Praticiens & Rendez-vous médicaux** + **Gestion des Utilisateurs & Rôles (Back-Office CRUD)** développé à **Esprit School of Engineering – Tunisia** dans le cadre du module **PIWEB – 2A6 (Année universitaire 2026–2027)** pour la plateforme **BloodLink**.

## Features

- **Praticiens (`Praticien`)** — Catalogue filtrable par spécialité et recherche libre, liaison optionnelle aux établissements de l’annuaire (`etablissement_id`), ajout, modification par modale et suppression sécurisée (bloquée si des rendez-vous actifs existent).
- **Rendez-vous médicaux (`RendezVous`)** — Réservation en ligne en format **24h (07:00 – 21:00)**, contrôle anti-doublon par praticien et par patient, refus des dates/horaires passés, suivi patient (`Mes rendez-vous` + annulation) et validation Back-Office (`En attente`, `Confirmé`, `Annulé`, `Terminé`).
- **Gestion complète des utilisateurs (`Utilisateur` — Membre 2)** — CRUD Back-Office réservé à l’`ADMIN` : ajout de compte (`password_hash`), recherche instantanée, filtre par rôle, attribution en ligne des 7 rôles (`DONNEUR`, `RESPONSABLE_*`, `ADMIN`), activation/désactivation et suppression sécurisée (auto-protection et maintien d’au moins un `ADMIN` actif).
- **Sécurité & Sessions (Workshop Sécurité)** — Session stricte (`BLOODLINKSESSID`, `HttpOnly`, `SameSite=Lax`, expiration 30 min, `session_regenerate_id(true)`), tokens CSRF (`hash_equals`), échappement XSS (`e()`), en-têtes CSP/sécurité, requêtes PDO préparées et masquage des erreurs SQL.
- **Validation Client + Serveur** — Double contrôle PHP (`Controller/*.php`) et JavaScript (`View/assets/js/validation.js`), modales auto-réinitialisées à la fermeture sans sauvegarde et confirmation par toast.

## Tech Stack

### Frontend
- **HTML5 / CSS3** — `View/assets/css/bloodlink.css`, `View/assets/css/app.css`
- **JavaScript ES6** — `View/assets/js/validation.js`, `View/assets/js/experience.js`, `View/assets/js/forms.js`

### Backend
- **PHP 8.2+** — Architecture MVC stricte (zéro SQL hors `Controller/`), Singleton PDO (`Database::getConnexion()`)
- **MySQL / MariaDB** — Base unifiée `bloodlink_piweb_2a6` (`database/database.sql`)

## Architecture

```text
Esprit-PIWEB-2A6-2026-BloodLink/ (branche RendezVous)
├── config/config.php            # Connexion PDO Singleton (bloodlink_piweb_2a6)
├── database/database.sql        # Schéma SQL unifié
├── Model/
│   ├── Praticien.php            # Entité Praticien (liaison etablissements_sante)
│   ├── RendezVous.php           # Entité RendezVous (liaison praticiens & utilisateurs)
│   └── Utilisateur.php          # Entité Utilisateur partagée (7 rôles)
├── Controller/
│   ├── PraticienController.php  # CRUD Praticiens + filtres & liaisons
│   ├── RendezVousController.php # Réservation 24h, anti-doublon, stats & CRUD Back-Office
│   ├── UtilisateurController.php# CRUD Admin Utilisateurs & Rôles
│   └── AuthController.php       # Connexion, Inscription, Déconnexion sécurisées
├── Service/
│   └── Securite.php             # Sessions, CSRF, XSS, en-têtes HTTP & RBAC
├── View/
│   ├── assets/                  # CSS, JS, images
│   ├── uploads/                 # Fichiers téléversés
│   ├── front-office/            # layout.php, page.php & includes/ (head, navbar, footer, scripts)
│   └── back-office/             # layout.php, page.php & partials/ (head, sidebar, header, footer, scripts)
└── index.php                    # Routeur frontal sécurisé
```

## Contributors

- **Hedia Ben Nacer** — Module `RendezVous` (`Praticien`, `RendezVous`) & Gestion Back-Office des Utilisateurs (`UtilisateurController`)

## Academic Context

Developed at **Esprit School of Engineering – Tunisia** — **PIWEB · 2A6 · 2026–2027**.

## Getting Started

1. Cloner le dépôt dans `C:\xampp\htdocs` et basculer sur la branche `RendezVous` :
   ```bash
   git clone https://github.com/Bacem-Trimech/Esprit-PIWEB-2A6-2026-BloodLink.git
   cd Esprit-PIWEB-2A6-2026-BloodLink
   git checkout RendezVous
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
| **`Praticien`** | `praticiens` | Médecin ou spécialiste rattaché à un établissement de l’annuaire (`etablissement_id`). |
| **`RendezVous`** | `rendez_vous` | Consultation médicale planifiée (24h, motif, statut, anti-doublon) entre un patient et un praticien. |
| **`Utilisateur`** | `utilisateurs` | Compte unifié (7 rôles : `DONNEUR`, `RESPONSABLE_*`, `ADMIN`), géré en CRUD Back-Office. |

```mermaid
classDiagram
    class Utilisateur {
        +int id
        +string nom
        +string email
        +string role
        +bool actif
    }
    class Praticien {
        +int id_praticien
        +string nom
        +string prenom
        +string specialite
        +string telephone
        +string email
        +int etablissement_id
    }
    class RendezVous {
        +int id_rendezvous
        +date date_rendezvous
        +time heure_rendezvous
        +string motif
        +string statut
        +int id_praticien
        +int utilisateur_id
    }
    Utilisateur "0..1" --> "*" RendezVous : réserve
    Praticien "1" --> "*" RendezVous : consulte
```
