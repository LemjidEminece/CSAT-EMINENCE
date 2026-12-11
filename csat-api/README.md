# csat-api — API et base de données CSAT Eminence Group

PHP 8.1+, sans Composer. MySQL en production (la base du NPS convient : tables préfixées `csat_`), SQLite pour un test local. Installation et HubSpot : voir le [README principal](../README.md).

## Fichiers

| Chemin | Contenu |
|---|---|
| `main.php` | Point d'entrée unique de toutes les routes `/api/*` |
| `.htaccess` | Réécriture vers `main.php` ; bloque `src/`, `sql/`, `tools/`, `storage/` et `config.php` |
| `config.example.php` | Modèle de configuration, à copier en `config.php` (jamais versionné) |
| `src/Settings.php` | Contenu par défaut (maquette CSAT) et validation des paramètres |
| `src/Survey.php` | Questionnaire public : config, état du lien, enregistrement |
| `src/Admin.php` | Statistiques, liste, export CSV, campagnes |
| `src/HubSpot.php` | Propriétés `csat_*` du deal et note sur la timeline du deal (et du contact du lien) |
| `sql/` | Schémas MySQL et SQLite ; migrations v2 (questionnaire) et v3 (réponses par deal) pour une base existante |
| `tools/install.php` | Tables, contenu par défaut, campagne `CSAT-2026` et premier administrateur |
| `tools/hubspot_setup.php` | Crée le groupe « CSAT Eminence » et les propriétés du deal |
| `tools/hubspot_resend.php` | Renvoie vers HubSpot les réponses en échec (`--dry-run`, `--include-disabled`) |
| `tools/reset_password.php`, `tools/sign_link.php`, `tools/hubspot_sign_deals.php`, `tools/migrate.php` | Comme pour le NPS, la signature portant sur l'ID du deal |

## Routes publiques

- `GET  /api/survey/config` : textes, libellés des critères et case témoignage. Aucune donnée client.
- `GET  /api/survey/status?id=DEAL[&contact=…][&ref=…][&c=…][&sig=…]` : `open`, `answered`, `closed` ou `invalid`.
- `POST /api/survey/responses` :
  - corps : `dealId`, `contactId` (facultatif), `ref`, `campaign`, `language`, `score` (1 à 5), `project` (obligatoire), `criteria` (`{understanding, deliverables, communication, deadlines}` : 1 à 5 ou `"na"`), `comment` (obligatoire), `testimonialChecked` ;
  - une réponse par deal (et par contact s'il est fourni), campagne et `ref` : un doublon renvoie 409 ;
  - si HubSpot est activé, le deal doit exister et le contact doit lui être associé, sinon 403 `invalid_link`.

## Back-office et Sales

Les mêmes routes que le NPS (`/api/admin/*`, `/api/sales/*`). Les filtres sont :

- `campaign`, `segment` (`dissatisfied`, `neutral` ou `satisfied`) ;
- `scoreMin`, `scoreMax` (1 à 5), `language` ;
- `testimonial` (`accepted` ou `not_accepted`), `sync` ;
- `from`, `to`, et `q` (recherche dans le projet, le commentaire, l'ID…).

Statistiques :

- `csat` : part des notes globales 4 et 5 ;
- `averageScore` ;
- `byScore` : `[{score, count}]` ;
- `segments` ;
- `criteria` : `[{key, label, average, rated, notApplicable}]` (moyenne hors « Non applicable ») ;
- `testimonial`, `daily`.

## Données enregistrées

Les données enregistrées sont :

- la note globale, le segment, la langue ;
- le projet et sa référence ;
- les 4 critères (NULL = Non applicable) ;
- le commentaire et le texte de la question affichée ;
- la case témoignage ;
- l'empreinte HMAC de l'IP.

**Aucun nom, prénom ou email saisi.** Le nom et l'email affichés dans le back-office viennent de la fiche HubSpot, lus à la synchronisation.

Base créée avec la première version du questionnaire : `php tools/migrate.php` ou `sql/migration-v2.mysql.sql` (phpMyAdmin).
