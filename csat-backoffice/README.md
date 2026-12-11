# csat-backoffice — back-office CSAT (remis au client)

React 19 + Vite, servi dans `admin/` à côté du questionnaire.

| Page | Rôle requis | Contenu |
|---|---|---|
| Tableau de bord | viewer | Réponses, score CSAT (% de 4–5), note moyenne sur 5, demandes de rappel, histogramme 1–5, segments, derniers insatisfaits, suivi HubSpot |
| Réponses | viewer | Livrable, projet, filtres (dont « demande de rappel »), détail, lien vers la fiche HubSpot, **export CSV** ; suppression réservée à l'admin |
| Campagnes | viewer / admin | Campagnes et campagne active |
| Paramètres | admin | Lien HubSpot type, seuils, langue par défaut, case de rappel, case témoignage, questions par segment, tous les textes FR/EN |
| Utilisateurs, Mon compte | admin / tous | Comptes du back-office CSAT (distincts de ceux du NPS) |

```
npm install
npm run dev     # proxy /api → VITE_DEV_API_PROXY (.env)
npm run build   # dist/ → à déposer dans csat-eminence/admin/ sur le serveur
```
