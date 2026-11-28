# BloodLink — Laboratoires et analyses médicales

## Overview

La branche `Laboratoires` centralise le catalogue des analyses médicales, les demandes de prélèvement et les comptes rendus. Le module gère aussi les invitations du personnel et le tableau de bord administrateur.

## Features

- Catalogue public filtrable par mot-clé, type d’échantillon et ville. Chaque analyse indique son tarif, son délai et la consigne de jeûne.
- Demandes de prélèvement au laboratoire ou à domicile avec date, heure sur 24 heures et adresse à domicile. Le patient peut annuler sa demande tant qu’elle est en attente.
- Espace patient qui affiche ses demandes et les comptes rendus associés à son compte.
- Back-office laboratoire à trois onglets pour gérer les demandes, le catalogue et la publication des comptes rendus. Publier un rapport associé à une demande la marque comme terminée.
- Tableau de bord administrateur avec indicateurs du laboratoire, demandes par statut et comptes par rôle.
- Invitations du personnel valables 48 heures et révocables par l’administrateur. Une invitation permet une seule activation.

## Tech Stack

### Frontend

- HTML5, CSS BloodLink et JavaScript natif
- Gabarits PHP séparés pour le site public et le back-office
- Validation des formulaires, recherche instantanée, onglets et fenêtres modales

### Backend

- PHP 8.1 ou ultérieur avec les extensions PDO MySQL et mbstring
- MariaDB ou MySQL avec tables InnoDB et encodage UTF-8
- Apache sur XAMPP
- Requêtes préparées, sessions, contrôle des rôles, jetons CSRF et hachage des mots de passe

## Architecture

`index.php` distribue les requêtes. Les contrôleurs valident les entrées, appliquent les règles métier et accèdent à la base. Les modèles représentent les entités. Les vues rendent les données échappées avec les gabarits BloodLink. Les services centralisent la sécurité et la validation commune.

| Entité | Table | Rôle |
| --- | --- | --- |
| `AnalyseMedicale` | `analyse_medicale` | Référence du catalogue, éventuellement rattachée à un laboratoire |
| `DemandeAnalyse` | `demandes_analyse` | Demande de prélèvement avec créneau, lieu et statut |
| `CompteRenduAnalyse` | `compte_rendu_analyse` | Résultat d’analyse, associé facultativement à une demande et à un compte patient |
| `Utilisateur` | `utilisateurs` | Compte, rôle, état d’activation et invitation éventuelle |
| Établissement de santé | `etablissements_sante` | Laboratoire associé à une analyse ou à une demande |

```mermaid
classDiagram
    class AnalyseMedicale {
        +int id
        +string nom
        +string typeEchantillon
        +int delaiHeures
    }
    class DemandeAnalyse {
        +int id
        +string dateSouhaitee
        +string heureSouhaitee
        +string statut
    }
    class CompteRenduAnalyse {
        +int id
        +string datePrelevement
        +string resultat
        +string interpretation
    }
    class Utilisateur {
        +int id
        +string role
        +bool actif
    }
    class EtablissementSante {
        +int id
        +string nom
        +string ville
    }
    AnalyseMedicale "1" <-- "0..*" DemandeAnalyse : analyse
    AnalyseMedicale "1" <-- "0..*" CompteRenduAnalyse : analyse
    DemandeAnalyse "0..1" <-- "0..*" CompteRenduAnalyse : demande associée
    Utilisateur "0..1" <-- "0..*" DemandeAnalyse : patient
    Utilisateur "0..1" <-- "0..*" CompteRenduAnalyse : patient
    EtablissementSante "0..1" <-- "0..*" AnalyseMedicale : laboratoire
    EtablissementSante "0..1" <-- "0..*" DemandeAnalyse : laboratoire
```

## Contributors

- **Iyed Khlif** — branche `Laboratoires`, module des analyses médicales et `InvitationController`.

## Academic Context

**Esprit School of Engineering – Tunisia** · PIWEB 2A6 · 2026–2027.

## Getting Started

1. Ouvrez la branche `Laboratoires` dans le répertoire `htdocs` de XAMPP.
2. Démarrez Apache et MySQL. Utilisez la base intégrée `bloodlink_piweb_2a6` si elle existe déjà. Pour une installation neuve, exécutez `database/database.sql` une seule fois sur une instance vide.
3. Configurez Apache avec `BLOODLINK_DB_HOST`, `BLOODLINK_DB_NAME`, `BLOODLINK_DB_USER` et `BLOODLINK_DB_PASS` si les paramètres locaux diffèrent. Avec une base neuve, configurez un premier compte actif `ADMIN` muni d’un mot de passe haché avec `password_hash(..., PASSWORD_DEFAULT)` et ajoutez les établissements et comptes patients de votre installation.
4. Ouvrez [BloodLink sur Apache local](http://localhost/Esprit-PIWEB-2A6-2026-BloodLink/index.php). L’administrateur gère les invitations du personnel. Le rôle `RESPONSABLE_LABO` accède au poste laboratoire et le rôle `DONNEUR` à l’espace patient.

## Acknowledgments

Équipe BloodLink et encadrement du PIWEB pour le gabarit commun et les ateliers d’intégration et de sécurité.
