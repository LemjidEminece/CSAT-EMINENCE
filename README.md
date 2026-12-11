# CSAT Eminence Group — satisfaction client sur les projets

Même architecture que le NPS : questionnaire React, back-office React et API PHP/MySQL, avec synchronisation HubSpot. Le contenu et le design reprennent la maquette `Eminence_CSAT_White.html` (fond violet, questionnaire sur panneau blanc).

| Dossier | Rôle |
| --- | --- |
| `csat-eminence/` | Questionnaire client : note globale, 4 critères, commentaire |
| `csat-backoffice/` | Back-office : tableau de bord, réponses, export CSV, campagnes, paramètres, comptes |
| `csat-api/` | API PHP 8.1+ sans Composer : tables `csat_…`, HubSpot, accès Sales |
| `A-METTRE-EN-LIGNE/` | Les trois parties prêtes à déposer sur le serveur, sans `config.php` |

## 1. Parcours client

1. Le lien HubSpot ouvre la page dans la langue du navigateur (FR ou EN), sinon en **anglais** (langue par défaut, réglable).
2. À gauche, **Nom du projet** : pré-rempli par le lien, modifiable, obligatoire.
3. À droite, la **note globale de 1 à 5 étoiles** (« Dans l'ensemble, quel est votre niveau de satisfaction concernant le projet « … » réalisé avec Eminence ? »).
4. **Question 1 / 2** : tableau de 4 critères, chacun noté de 1 à 5 ou « Non applicable » (tous obligatoires) :
   - la compréhension de vos enjeux par notre équipe ;
   - la qualité des livrables ;
   - la clarté de nos échanges tout au long du projet ;
   - le respect des délais convenus.
5. **Question 2 / 2** : commentaire libre (obligatoire) et case « J'autorise Eminence Group à publier tout ou partie de mon commentaire comme témoignage client… ».
6. **Aucune étape « Vos coordonnées »** (ni nom, ni prénom, ni email, ni entreprise). La réponse est rattachée au **deal HubSpot** du lien (et au contact, s'il est précisé).

Textes, libellés des critères, seuils et case témoignage se modifient dans le back-office, page **Paramètres**.

## 2. Lien à mettre dans l'email HubSpot

Les réponses sont regroupées sur le **deal** du projet. L'email part d'un **workflow basé sur les deals** (il est envoyé aux contacts associés au deal) :

```
https://eminence-group.ch/csat-eminence-2026/?id={{ deal.hs_object_id }}&contact={{ contact.hs_object_id }}&project={{ deal.dealname }}
```

| Paramètre | Obligatoire | Rôle |
| --- | --- | --- |
| `id` | oui | ID du **deal** HubSpot : toutes les réponses du projet y sont regroupées |
| `contact` | conseillé | ID du contact destinataire. Chaque contact du deal répond **une fois** ; il doit être associé au deal. Sans `contact` : **une seule réponse par deal** |
| `project` | conseillé | Pré-remplit le nom du projet, ici le nom du deal (modifiable par le client ; sinon il doit le saisir) |
| `ref` | non | Référence de livraison, pour interroger plusieurs fois le même deal pendant une campagne (une réponse par référence) |
| `lang` | non | `fr` ou `en` pour imposer la langue |
| `c` | non | Code de campagne. Par défaut, c'est la campagne active |

## 3. HubSpot

Propriétés du **deal** écrites à chaque réponse : elles portent la **dernière** réponse reçue pour le deal, plus le nombre de réponses et la note moyenne du deal. Chaque réponse ajoute aussi une **note** sur la timeline du deal (et sur celle du contact, s'il est dans le lien).

| Propriété | Contenu |
| --- | --- |
| `csat_score` | Note globale 1 à 5 |
| `csat_segment` | dissatisfied / neutral / satisfied |
| `csat_language` | fr / en |
| `csat_project` | Nom du projet |
| `csat_understanding` | Critère « compréhension des enjeux » (1 à 5, vide = Non applicable) |
| `csat_deliverables_quality` | Critère « qualité des livrables » |
| `csat_communication` | Critère « clarté des échanges » |
| `csat_deadlines` | Critère « respect des délais » |
| `csat_comment` | Commentaire libre |
| `csat_testimonial_consent` | Autorisation de publier le commentaire (accepted / not_accepted) |
| `csat_submitted_at`, `csat_campaign`, `csat_response_id` | Date, campagne, ID de la dernière réponse |
| `csat_responses_count` | Nombre de réponses reçues pour le deal |
| `csat_score_average` | Moyenne des notes globales du deal |

Aucune propriété de type « Nom / Prénom / Email saisi ».

Mise en route :

1. Dans `config.php`, mettre `hubspot.enabled = true` et le jeton de la Private App. Scopes nécessaires : `crm.objects.deals.read`, `crm.objects.deals.write`, `crm.schemas.deals.read`, `crm.schemas.deals.write`, `crm.objects.contacts.read`, `crm.objects.companies.read`.
2. Lancer `php tools/hubspot_setup.php`. Le script crée, **sur l'objet Deal**, le groupe « CSAT Eminence » et les propriétés ci-dessus.
3. Sans SSH, créer les propriétés de deal à la main dans HubSpot avec ces noms internes (critères, nombre de réponses et moyenne : type nombre).

Passage d'une installation « par contact » à « par deal » : lancer `php tools/migrate.php` (ou `sql/migration-v3.mysql.sql` dans phpMyAdmin). Les réponses déjà reçues restent visibles dans le back-office, mais sans deal elles ne peuvent plus être synchronisées.

Si une propriété manque dans HubSpot, le reste de la réponse est quand même écrit, et l'erreur est notée dans le back-office. `php tools/hubspot_resend.php` renvoie les réponses en erreur.

### Protection anti-robot (Google reCAPTCHA v3)

Invisible pour le client : aucune case à cocher. Google attribue un score à chaque envoi (0 = robot, 1 = humain) et l'API refuse les réponses sous le score minimum. Désactivée par défaut, elle se règle dans le back-office : **Paramètres → Protection anti-robot**.

1. Créer les clés sur <https://www.google.com/recaptcha/admin/create> : type **« Basé sur les scores (v3) »**, domaine `eminence-group.ch` (ajouter `localhost` pour tester en local). Les clés du NPS peuvent servir aussi, si le domaine est le même.
2. Dans le back-office, coller la **clé de site** et la **clé secrète**, puis **Enregistrer la protection**.
3. Cliquer sur **Tester les clés enregistrées** (score et domaine affichés).
4. Cocher **Activer la protection** et enregistrer.

Fonctionnement :

- La clé secrète est **chiffrée en base** avec `app_secret` et n'est jamais renvoyée au navigateur. Si `app_secret` change, il faut la ressaisir.
- Le questionnaire joint un jeton (action `csat_submit`) à la réponse. Refus : HTTP 403 `captcha_failed`, le client voit le texte « Erreur de la protection anti-robot » et garde ses réponses.
- Si Google est injoignable, la réponse est acceptée et l'incident est noté dans le journal PHP. Le plafond d'envois par IP reste actif.
- Le badge reCAPTCHA est masqué ; la mention exigée par Google est affichée en bas du questionnaire.
- reCAPTCHA transmet des données de navigation à Google : à mentionner dans la politique de confidentialité.

## 4. Mise en ligne (Infomaniak)

Structure sur le serveur, comme pour le NPS :

```
csat-eminence/          ← contenu de A-METTRE-EN-LIGNE/questionnaire/
csat-eminence/api/      ← contenu de A-METTRE-EN-LIGNE/api/  + config.php
csat-eminence/admin/    ← contenu de A-METTRE-EN-LIGNE/admin/
```

1. **Base de données** : toutes les tables CSAT commencent par `csat_` ; rien n'est partagé avec le NPS, pas même les comptes.
2. **config.php** :
   - remplir les « À REMPLIR » de `PRODUCTION-config.php` ;
   - le déposer sous le nom `config.php` dans `csat-eminence/api/` ;
   - supprimer ensuite `PRODUCTION-config.php` de votre ordinateur.
3. **Tables, campagne et premier compte** : suivre `PREMIER-DEMARRAGE-CSAT.txt` (import phpMyAdmin et deux lignes SQL), puis le supprimer. Avec SSH, cette commande fait tout : `php tools/install.php --admin=… --password=…`.
4. Ouvrir `https://eminence-group.ch/csat-eminence/admin/`, changer le mot de passe dans « Mon compte » et vérifier la page **Paramètres**.
5. Test : `https://eminence-group.ch/csat-eminence/?preview=1` affiche le questionnaire sans rien enregistrer.

**Tables déjà créées avec la première version** (livrable, case de rappel, questions par segment) : lancer une fois `php tools/migrate.php`, ou importer `api/sql/migration-v2.mysql.sql` dans phpMyAdmin. Les anciennes réponses de test perdent leurs colonnes retirées. Une base créée avec le `schema.mysql.sql` actuel n'a besoin de rien.

Ne jamais déposer `config.php` ailleurs que dans `api/`, ni de fichier `.sqlite`.

## 5. Développement local

```
cd csat-api && php tools/install.php --admin=admin.local --password='UnMotDePasseLong'   # avec un config.php en SQLite
php -S localhost:8091 main.php
cd csat-eminence && npm install && npm run dev      # http://localhost:5173/?id=123&ref=TEST&project=Refonte
cd csat-backoffice && npm install && npm run dev    # back-office
```

Dans les deux `.env`, `VITE_DEV_API_PROXY` doit pointer vers le serveur PHP local.
