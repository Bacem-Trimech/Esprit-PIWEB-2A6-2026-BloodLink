# Esprit-PIWEB-2A6-2026-BloodLink

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-PDO-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Architecture](https://img.shields.io/badge/Architecture-MVC%20Intégré-D92735?style=flat-square)
![Esprit](https://img.shields.io/badge/Esprit%20School%20of%20Engineering-2A6%20PIWEB-B91C1C?style=flat-square)

Plateforme web médicale **PHP / MySQL (MVC)** développée à **Esprit School of Engineering** (PIWEB – 2A6, année universitaire 2026–2027), intégrant dans une seule application et une seule base de données (`bloodlink_piweb_2a6`) les **5 modules** du projet : **BloodLink (Dons & SOS)**, **Annuaire Médical**, **Rendez-vous**, **Pharmacies de garde** et **Laboratoires d’analyses**.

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

| Module (Branche) | Entités MVC | Fonctionnalités principales |
| :--- | :--- | :--- |
| **`BloodLink`** | `Utilisateur`, `CollecteSang`, `CreneauCollecte`, `ParticipationCollecte`, `ExamenPreDon`, `DonSang`, `ResultatLaboratoire`, `AlerteSos`, `ParametreResponsable` | Collectes de sang avec filtres dates/horaires et galeries photos, réservations, carte QR donneur, examen pré-don, prélèvement par poches (`450 ml`), qualification laboratoire, délai de 12 semaines et alertes SOS 2h reliées à l’annuaire. |
| **`AnnuaireMedicale`** | `EtablissementSante`, `ServiceMedical` | Répertoire unifié des hôpitaux, cliniques, pharmacies et laboratoires relié aux services médicaux, praticiens, stocks de pharmacies, analyses, collectes et alertes SOS. |
| **`RendezVous`** | `Praticien`, `RendezVous` | Praticiens rattachés aux établissements de l’annuaire, prise de rendez-vous en ligne avec contrôle anti-doublon liée au compte utilisateur, suivi et validation Back-Office. |
| **`Pharmacies`** | `Medicament`, `GardePharmacie`, `Disponibilite` | Pharmacies de garde par période datée, catalogue de médicaments et gestion des stocks en temps réel par établissement. |
| **`Laboratoires`** | `DemandeAnalyse`, `CompteRenduAnalyse`, `AnalyseMedicale` | Catalogue des analyses biologiques, demandes de prélèvement au laboratoire ou à domicile et publication de comptes rendus confidentiels liés au compte patient. |

---

## Features

- **Gestion complète des utilisateurs & 7 rôles** — Un compte unique et une session sécurisée (`use_strict_mode`, `HttpOnly`, `SameSite=Lax`, expiration 30 min, `session_regenerate_id(true)`, `password_hash`/`password_verify`, CSRF `hash_equals`, échappement XSS, en-têtes HTTP) partagés par les 5 modules, avec contrôle d’accès par rôle :
  - `DONNEUR` (Front-Office unifié, avatar Identicon SVG 5×5 généré automatiquement ou photo personnalisée)
  - `RESPONSABLE`, `RESPONSABLE_ANNUAIRE`, `RESPONSABLE_RDV`, `RESPONSABLE_PHARMACIE`, `RESPONSABLE_LABO` (espaces métier dédiés)
  - `ADMIN` (administration globale, gestion des comptes/rôles, invitations personnel 48h et statistiques consolidées)
- **Contrôle et validation des saisies (PHP + JavaScript)** — Validation double côté client (`View/assets/js/validation.js`, `forms.js`) et côté serveur (`Controller/*.php`), préfixe téléphonique permanent `+216` (8 chiffres), gestion propre des erreurs sans fuite SQL et réinitialisation automatique des modales non enregistrées.
- **Liaisons inter-modules réelles** — Une fiche établissement de l’**Annuaire** regroupe ses services, ses praticiens (*Prendre RDV*), ses gardes/stocks s’il s’agit d’une pharmacie, ses analyses s’il s’agit d’un laboratoire, ainsi que les collectes **BloodLink** et alertes **SOS** associées.
- **Interface unifiée** — Thème **Light Luminous Aurora & Frosted Glass** (`theme.css`, `design.js`, polices locales `Plus Jakarta Sans` et `Inter`), mise en page responsive et barre latérale Back-Office rétractable.

---

## Tech Stack

### Frontend
- **HTML5 / CSS3** — `View/assets/css/bloodlink.css`, `View/assets/css/app.css`, `View/assets/css/theme.css` (polices locales `Plus Jakarta Sans` & `Inter`)
- **JavaScript ES6** — `View/assets/js/validation.js`, `forms.js`, `experience.js`, `design.js`, `vendor/qrcode.js`

### Backend
- **PHP 8.2+** — Architecture MVC stricte, Singleton PDO (`Database::getConnexion()` / `Config::getConnexion()`), sessions sécurisées
- **MySQL / MariaDB** — Base relationnelle unifiée `bloodlink_piweb_2a6` (`database/database.sql`)

---

## Architecture

```text
Esprit-PIWEB-2A6-2026-BloodLink/
├── config/config.php          # Connexion PDO Singleton & initialisation unifiée
├── Model/                     # 19 entités MVC couvrant les 5 modules
├── Controller/                # 13 contrôleurs métier (Auth, Users, BloodLink, Annuaire, RDV, Pharmacies, Labo)
├── Service/                   # Securite.php (sessions, CSRF, XSS, RBAC) & PharmacieService.php
├── View/
│   ├── front-office/          # includes/ (head, navbar, footer, scripts) + pages publiques & espace donneur
│   ├── back-office/           # partials/ (head, sidebar, header, footer, scripts) + administration des 5 modules
│   ├── assets/                # CSS (bloodlink.css, app.css, theme.css), JS, polices & illustrations
│   └── uploads/               # Photos de collectes et avatars utilisateurs
├── database/database.sql      # Script SQL complet de la base unifiée
└── index.php                  # Routeur frontal unique
```

---

## Getting Started

### Installation

1. **Cloner le dépôt** dans `C:\xampp\htdocs` (XAMPP) ou `www` (WAMP) :
   ```bash
   git clone https://github.com/Bacem-Trimech/Esprit-PIWEB-2A6-2026-BloodLink.git
   cd Esprit-PIWEB-2A6-2026-BloodLink
   ```
2. **Démarrer Apache et MySQL** depuis le panneau de contrôle XAMPP.
3. **Importer la base de données** `database/database.sql` dans `http://localhost/phpmyadmin` (crée la base `bloodlink_piweb_2a6` et ses données de démonstration).
4. **Ouvrir l’application** dans votre navigateur :
   ```text
   http://localhost/Esprit-PIWEB-2A6-2026-BloodLink/
   ```

### Utilisation

- Vérifier votre version de PHP (8.2+ recommandée) :
  ```bash
  php -v
  ```
- **Visiteur** : accès à l’accueil, aux collectes, aux alertes SOS, à l’annuaire médical, aux praticiens, aux pharmacies de garde et au catalogue d’analyses.
- **Donneur / Patient (`DONNEUR`)** : réservation de créneaux de don, carte QR, suivi médical, prise de rendez-vous, demandes d’analyses et consultation des comptes rendus.
- **Responsables (`RESPONSABLE*`) & Administrateur (`ADMIN`)** : gestion métier Back-Office de chaque module, invitations personnel et gestion des comptes/rôles.

---

## Academic Context

Developed at **Esprit School of Engineering – Tunisia**  
**PIWEB – 2A6 | Academic Year 2026–2027**

---

## Contributors

| Membre | Branche / Module | Contribution Utilisateurs & Sécurité |
| :--- | :--- | :--- |
| **Bacem Trimech** | `BloodLink` | Modèle `Utilisateur`, socle `Service/Securite.php`, inscription (`Inscription`) & intégration globale |
| **Hedia Ben Nacer** | `RendezVous` | Administration des utilisateurs & rôles (`UtilisateurController` — CRUD complet) |
| **Khalil Talbi** | `AnnuaireMedicale` | Authentification, connexion/déconnexion & redirections par rôle (`AuthController`) |
| **Aala Werchfani** | `Pharmacies` | Gestion du profil utilisateur, mot de passe & auto-désactivation (`CompteController`) |
| **Iyed Khlif** | `Laboratoires` | Invitations personnel 48h (`InvitationController`) & tableaux de bord par rôle |

---

## Acknowledgments

- Équipe pédagogique et tuteurs du module **PIWEB** à **Esprit School of Engineering**.

---

## Licence

Projet académique réalisé à **Esprit School of Engineering** dans un cadre pédagogique (année universitaire 2026–2027).

---

## Base de Données & Schéma

### Tables de la base `bloodlink_piweb_2a6`

| Table SQL | Entité MVC | Clés (PK / FK) | Rôle |
| :--- | :--- | :--- | :--- |
| `utilisateurs` | `Utilisateur` | `PK id` | Comptes utilisateurs, 7 rôles, QR donneur, avatar et invitations |
| `collectes` | `CollecteSang` | `PK id`, `FK organisateur_id → utilisateurs` | Campagnes de don du sang, horaires et galerie photos |
| `creneaux` | `CreneauCollecte` | `PK id`, `FK collecte_id → collectes` | Créneaux horaires d’une collecte avec capacité maximale |
| `participations` | `ParticipationCollecte` | `PK id`, `FK collecte_id`, `FK creneau_id`, `FK donneur_id` | Réservations en ligne et inscriptions sur place |
| `examens_pre_don` | `ExamenPreDon` | `PK id`, `FK participation_id`, `FK saisi_par` | Constantes médicales et aptitude pré-don (`APTE` / `AJOURNE`) |
| `dons_sang` | `DonSang` | `PK id`, `FK participation_id`, `FK confirme_par` | Dons confirmés par poches (`450 ml` par poche) |
| `resultats_laboratoire` | `ResultatLaboratoire` | `PK id`, `FK participation_id`, `FK saisi_par` | Dépistages sérologiques, groupe confirmé et délai de 12 semaines |
| `alertes_sos` | `AlerteSos` | `PK id`, `FK etablissement_id → etablissements_sante` *(opt.)* | Appels urgents SOS Sang (durée 2h) reliés à l’annuaire |
| `parametres_responsable` | `ParametreResponsable` | `PK id`, `FK responsable_id → utilisateurs` | Paramètres du centre de collecte du responsable |
| `etablissements_sante` | `EtablissementSante` | `PK id` | Répertoire unifié (hôpitaux, cliniques, pharmacies, laboratoires) |
| `services_medicaux` | `ServiceMedical` | `PK id`, `FK etablissement_id → etablissements_sante` | Services internes rattachés à un établissement |
| `praticiens` | `Praticien` | `PK id_praticien`, `FK etablissement_id → etablissements_sante` | Médecins et spécialistes rattachés à l’annuaire |
| `rendez_vous` | `RendezVous` | `PK id_rdv`, `FK id_praticien`, `FK utilisateur_id` | Rendez-vous médicaux patients avec contrôle anti-doublon |
| `medicaments` | `Medicament` | `PK id` | Catalogue des médicaments (DCI, forme, dosage, ordonnance) |
| `gardes_pharmacie` | `GardePharmacie` | `PK id`, `FK etablissement_id → etablissements_sante` | Périodes datées de pharmacie de garde |
| `disponibilites` | `Disponibilite` | `PK id`, `FK etablissement_id`, `FK medicament_id` | Table d’association N..N des stocks en pharmacie |
| `analyse_medicale` | `AnalyseMedicale` | `PK id`, `FK etablissement_id → etablissements_sante` | Catalogue des analyses biologiques (tarif, délai, à jeun) |
| `demandes_analyse` | `DemandeAnalyse` | `PK id`, `FK id_analyse`, `FK etablissement_id`, `FK utilisateur_id` | Demandes de prélèvement au laboratoire ou à domicile |
| `compte_rendu_analyse` | `CompteRenduAnalyse` | `PK id`, `FK id_analyse`, `FK demande_id`, `FK utilisateur_id` | Comptes rendus biologiques publiés pour les patients |

### Schéma relationnel global

```mermaid
classDiagram
    Utilisateur "1" --> "0..*" CollecteSang : organise
    Utilisateur "1" --> "0..1" ParametreResponsable : configure
    CollecteSang "1" --> "1..*" CreneauCollecte : contient
    CollecteSang "1" --> "0..*" ParticipationCollecte : accueille
    CreneauCollecte "0..1" --> "0..*" ParticipationCollecte : reserve
    Utilisateur "1" --> "0..*" ParticipationCollecte : participe
    ParticipationCollecte "1" --> "0..1" ExamenPreDon : evalue
    ParticipationCollecte "1" --> "0..1" DonSang : confirme
    ParticipationCollecte "1" --> "0..1" ResultatLaboratoire : qualifie
    EtablissementSante "0..1" <-- "0..*" AlerteSos : concerne
    EtablissementSante "1" --> "0..*" ServiceMedical : propose
    EtablissementSante "0..1" --> "0..*" Praticien : rattache
    Praticien "1" --> "0..*" RendezVous : planifie
    Utilisateur "0..1" --> "0..*" RendezVous : prend
    EtablissementSante "1" --> "0..*" GardePharmacie : assure
    EtablissementSante "1" --> "0..*" Disponibilite : stocke
    Medicament "1" --> "0..*" Disponibilite : disponible_en
    EtablissementSante "0..1" --> "0..*" AnalyseMedicale : offre
    AnalyseMedicale "1" --> "0..*" DemandeAnalyse : demandee_par
    Utilisateur "1" --> "0..*" DemandeAnalyse : soumet
    DemandeAnalyse "0..1" --> "0..1" CompteRenduAnalyse : genere
    AnalyseMedicale "1" --> "0..*" CompteRenduAnalyse : documente
    Utilisateur "0..1" --> "0..*" CompteRenduAnalyse : consulte
```
