# csat-eminence — questionnaire CSAT client (FR/EN)

React 19 + Vite. Reprend la maquette `Eminence_CSAT_White.html` :

- styles dans `src/csat.css` (repris de la maquette) ;
- police Montserrat hébergée localement ;
- aucune ressource tierce.

## Lien

```
https://eminence-group.ch/csat-eminence/?id={{ contact.hs_object_id }}&ref=…&project=…
```

| Paramètre | Rôle |
|---|---|
| `id` | ID du contact HubSpot (obligatoire) |
| `ref` | Référence du projet : une réponse par contact et par référence |
| `project` | Pré-remplit le champ « Nom du projet » (modifiable, obligatoire pour envoyer) |
| `lang` | `fr` ou `en`. Sans ce paramètre : langue du navigateur, sinon la langue par défaut |
| `c`, `sig` | Code de campagne ; signature du lien si l'API l'exige |
| `preview=1` | Aperçu sans ID, rien n'est enregistré (si autorisé dans `config.php`) |

## Comportement

- **Note globale** : de 1 à 5 étoiles ; le nom du projet apparaît dans la question.
- **Question 1 / 2** : tableau des 4 critères (1 à 5 ou « Non applicable »). Sur mobile, chaque critère devient une carte. « Valider » signale les critères sans réponse.
- **Question 2 / 2** : commentaire obligatoire et case témoignage (autorisation de publication). Bouton « Précédent » : les réponses sont conservées.
- **Pas d'étape « Vos coordonnées ».**
- **Écrans de fin** : merci, déjà répondu, lien invalide, enquête terminée.
- **Contenu de secours** : si l'API est injoignable au chargement, `src/defaultContent.js` est utilisé. C'est le même contenu que le défaut de l'API.

## Commandes

```
npm install
npm run dev     # proxy /api → VITE_DEV_API_PROXY (.env)
npm run build   # dist/ → à déposer dans csat-eminence/ sur le serveur
```
