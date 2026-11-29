# Esprit-PIWEB-2A6-2026-BloodLink — Module Laboratoires

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-PDO-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Architecture](https://img.shields.io/badge/Architecture-MVC-D92735?style=flat-square)
![Esprit](https://img.shields.io/badge/Esprit%20School%20of%20Engineering-2A6%20PIWEB-B91C1C?style=flat-square)

Module **Laboratoires d’analyses médicales (Demandes d’analyses, Comptes rendus & Catalogue)**, **Invitations Personnel 48h** et **Tableaux de Bord par Rôle** développé à **Esprit School of Engineering** (PIWEB – 2A6, année universitaire 2026–2027) dans le cadre de la plateforme **BloodLink**.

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
| **Visiteur / Patient (`DONNEUR`)** | Consultation et filtrage du catalogue d’analyses (mot-clé, type d’échantillon, ville), réservation d’une demande de prélèvement au laboratoire ou à domicile, annulation d’une demande en attente et consultation confidentielle de ses comptes rendus. |
| **Responsable Laboratoire (`RESPONSABLE_LABO`)** | Back-Office en 3 onglets : suivi et changement de statut des demandes d’analyses, CRUD du catalogue d’analyses et publication/édition/suppression des comptes rendus biologiques. |
| **Administrateur (`ADMIN`)** | Tableau de bord consolidé (indicateurs laboratoire, demandes par statut et comptes par rôle), gestion des invitations personnel valables 48h (création, lien à usage unique, révocation) et accès complet au module Laboratoires. |

---

## Features

- **Demandes d’analyses (`DemandeAnalyse`)** — Prise de rendez-vous biologique au laboratoire ou à domicile avec date, horaire, adresse, statut (`EN_ATTENTE`, `CONFIRMEE`, `TERMINEE`, `ANNULEE`) et annulation patient tant que la demande est en attente.
- **Comptes rendus biologiques (`CompteRenduAnalyse`)** — Publication, modification par modale et suppression des résultats (valeurs, interprétation `Normal` / `Anormal`, commentaire), liés à la demande d’analyse et visibles uniquement par le patient concerné.
- **Catalogue d’analyses (`AnalyseMedicale`)** — Référentiel des examens rattachés aux laboratoires de `etablissements_sante` (tarif, délai en heures, type d’échantillon, consigne de jeûne).
- **Invitations Personnel 48h (`InvitationController`) & Tableaux de Bord (`TableauBordController`)** — Génération de jetons SHA-256 à usage unique valables 48 heures (`Referrer-Policy: no-referrer`), révocation par l’administrateur et statistiques filtrées par rôle.
- **Sécurité, Validation & Interface** — Sessions sécurisées (`Service/Securite.php`), transactions InnoDB, CSRF/XSS, validation double PHP + JavaScript, préfixe téléphonique `+216` (8 chiffres), avatar Identicon SVG 5×5, réinitialisation automatique des modales non enregistrées et thème **Light Luminous Aurora & Frosted Glass**.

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
Esprit-PIWEB-2A6-2026-BloodLink/ (branche Laboratoires)
├── config/config.php              # Connexion PDO Singleton
├── Model/
│   ├── DemandeAnalyse.php         # Entité demande de prélèvement (labo / domicile)
│   ├── CompteRenduAnalyse.php     # Entité compte rendu biologique patient
│   ├── AnalyseMedicale.php        # Entité catalogue d’analyses médicales
│   └── Utilisateur.php            # Entité utilisateur partagée (7 rôles & invitations)
├── Controller/
│   ├── LaboratoireController.php  # CRUD Analyses, Demandes & Comptes rendus
│   ├── InvitationController.php   # Invitations personnel 48h, activation & révocation
│   ├── TableauBordController.php  # Tableaux de bord & statistiques par rôle
│   └── AuthController.php         # Connexion, déconnexion & inscription
├── Service/
│   ├── Securite.php               # Sessions, CSRF, XSS, en-têtes HTTP & RBAC
│   └── Validation.php             # Règles de validation serveur partagées
├── View/
│   ├── front-office/              # includes/ + catalogue, demandes & comptes rendus patient
│   ├── back-office/               # partials/ + 3 onglets labo, invitations & tableau de bord
│   ├── assets/                    # CSS (bloodlink.css, app.css, theme.css), JS, polices & images
│   └── uploads/
├── database/database.sql          # Script SQL complet de la base unifiée
└── index.php                      # Routeur frontal
```

---

## Getting Started

### Installation

1. **Cloner la branche `Laboratoires`** dans `C:\xampp\htdocs` :
   ```bash
   git clone -b Laboratoires https://github.com/Bacem-Trimech/Esprit-PIWEB-2A6-2026-BloodLink.git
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
- Se connecter en tant que **`DONNEUR`** pour demander une analyse et consulter ses comptes rendus, **`RESPONSABLE_LABO`** pour gérer les 3 onglets laboratoire, ou **`ADMIN`** pour le tableau de bord et les invitations personnel 48h.

---

## Academic Context

Developed at **Esprit School of Engineering – Tunisia**  
**PIWEB – 2A6 | Academic Year 2026–2027**

---

## Contributors

- **Iyed Khlif** — Module `Laboratoires` (`DemandeAnalyse`, `CompteRenduAnalyse`, `AnalyseMedicale`), Invitations Personnel 48h (`InvitationController`) & Tableaux de Bord (`TableauBordController`)

---

## Acknowledgments

- Équipe pédagogique et tuteurs du module **PIWEB** à **Esprit School of Engineering**.

---

## Licence

Projet académique réalisé à **Esprit School of Engineering** (année universitaire 2026–2027).

---

## Base de Données & Schéma

### Tables utilisées par le module `Laboratoires`

| Table SQL | Entité MVC | Clés (PK / FK) | Rôle |
| :--- | :--- | :--- | :--- |
| `analyse_medicale` | `AnalyseMedicale` | `PK id`, `FK etablissement_id → etablissements_sante` | Catalogue des analyses (tarif, délai, échantillon, à jeun) |
| `demandes_analyse` | `DemandeAnalyse` | `PK id`, `FK id_analyse`, `FK etablissement_id`, `FK utilisateur_id` | Demandes de prélèvement au laboratoire ou à domicile |
| `compte_rendu_analyse` | `CompteRenduAnalyse` | `PK id`, `FK id_analyse`, `FK demande_id`, `FK utilisateur_id` | Comptes rendus biologiques confidentiels par patient |
| `utilisateurs` | `Utilisateur` | `PK id` | Comptes patients, responsables, administrateurs et invitations 48h |
| `etablissements_sante` | *(Référence partagée)* | `PK id` | Laboratoires rattachés aux analyses et demandes (`type = 'laboratoire'`) |

### Schéma relationnel

```mermaid
classDiagram
    EtablissementSante "0..1" --> "0..*" AnalyseMedicale : offre
    AnalyseMedicale "1" --> "0..*" DemandeAnalyse : demandee_par
    Utilisateur "1" --> "0..*" DemandeAnalyse : soumet
    DemandeAnalyse "0..1" --> "0..1" CompteRenduAnalyse : genere
    AnalyseMedicale "1" --> "0..*" CompteRenduAnalyse : documente
    Utilisateur "0..1" --> "0..*" CompteRenduAnalyse : consulte
```
