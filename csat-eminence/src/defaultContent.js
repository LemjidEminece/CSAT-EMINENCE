// Contenu de secours, identique à la maquette « Eminence_CSAT_White.html » (et à Settings::defaults() côté API).
// Le contenu de référence est servi par l'API (modifiable dans le back-office, page « Paramètres ») ;
// celui-ci ne sert que si l'API ne répond pas au chargement de la page.
export const DEFAULT_CONFIG = {
    "version": "2026-csat-v2",
    "default_language": "en",
    "languages": [
        "fr",
        "en"
    ],
    "thresholds": {
        "dissatisfied_max": 2,
        "neutral_max": 3
    },
    "consent": {
        "enabled": true
    },
    "texts": {
        "fr": {
            "title": "Eminence Group — CSAT",
            "tagline": "The intelligence that transforms",
            "introTitle": "Votre avis sur votre projet avec Eminence",
            "projectLabel": "Nom du projet",
            "projectPlaceholder": "Saisissez le nom du projet",
            "projectFallback": "Nom du projet",
            "description": "Votre retour nous aidera à comprendre ce qui a bien fonctionné et à améliorer nos prochains projets.",
            "ratingBefore": "Dans l’ensemble, quel est votre niveau de satisfaction concernant le projet « ",
            "ratingAfter": " » réalisé avec Eminence ?",
            "label1": "Très insatisfait(e)",
            "label2": "Insatisfait(e)",
            "label3": "Ni satisfait(e) ni insatisfait(e)",
            "label4": "Satisfait(e)",
            "label5": "Très satisfait(e)",
            "na": "Non applicable",
            "criteriaTitle": "Pour ce projet, quel est votre niveau de satisfaction concernant chacun des aspects suivants ?",
            "criteriaColumn": "Critères",
            "commentTitle": "En repensant à ce projet, qu’avez-vous particulièrement apprécié ou que pourrions-nous améliorer ?",
            "placeholder": "Votre réponse…",
            "validate": "Valider",
            "submit": "Envoyer mon avis",
            "back": "Précédent",
            "question": "Question",
            "error": "Merci de renseigner ce champ.",
            "errorRating": "Merci de sélectionner une note ou Non applicable.",
            "consent": "J’autorise Eminence Group à publier tout ou partie de mon commentaire comme témoignage client sur son site internet et ses réseaux sociaux, avec mon nom et celui de mon entreprise. Tout extrait publié respectera le sens de mon commentaire.",
            "thanksTitle": "Merci pour votre retour.",
            "thanksText": "Votre avis nous aide à améliorer nos prochains projets.",
            "sending": "Envoi en cours…",
            "sendError": "Votre avis n'a pas pu être enregistré. Vérifiez votre connexion puis cliquez à nouveau sur Envoyer mon avis.",
            "captchaError": "La vérification anti-robot n'a pas abouti. Désactivez un éventuel bloqueur de publicité, rechargez la page puis cliquez à nouveau sur Envoyer mon avis.",
            "alreadyTitle": "Vous avez déjà répondu.",
            "alreadyText": "Votre avis sur ce projet a bien été enregistré. Merci pour le temps que vous nous avez accordé.",
            "invalidTitle": "Ce lien n’est pas valide.",
            "invalidText": "Utilisez le lien personnel reçu par email. Si le problème persiste, contactez votre interlocuteur Eminence Group.",
            "closedTitle": "Cette enquête est terminée.",
            "closedText": "Merci de votre intérêt. Les réponses ne sont plus acceptées pour cette campagne.",
            "previewNotice": "Mode aperçu : aucune réponse ne sera enregistrée.",
            "footerAddress1": "Rue du Grand-Pré 64/66",
            "footerAddress2": "1202 Genève",
            "footerPhone": "+41 22 731 10 76",
            "footerCopy": "2026 Eminence-group . All rights reserved",
            "criteria": {
                "understanding": "La compréhension de vos enjeux par notre équipe",
                "deliverables": "La qualité des livrables",
                "communication": "La clarté de nos échanges tout au long du projet",
                "deadlines": "Le respect des délais convenus"
            }
        },
        "en": {
            "title": "Eminence Group — CSAT",
            "tagline": "The intelligence that transforms",
            "introTitle": "Your feedback on your project with Eminence",
            "projectLabel": "Project name",
            "projectPlaceholder": "Enter the project name",
            "projectFallback": "Project Name",
            "description": "Your feedback will help us understand what worked well and improve our future projects.",
            "ratingBefore": "Overall, how satisfied are you with the “",
            "ratingAfter": "” project carried out with Eminence?",
            "label1": "Very dissatisfied",
            "label2": "Dissatisfied",
            "label3": "Neither satisfied nor dissatisfied",
            "label4": "Satisfied",
            "label5": "Very satisfied",
            "na": "Not applicable",
            "criteriaTitle": "For this project, how satisfied are you with each of the following aspects?",
            "criteriaColumn": "Criteria",
            "commentTitle": "Looking back on this project, what did you particularly appreciate, or what could we improve?",
            "placeholder": "Your answer…",
            "validate": "Confirm",
            "submit": "Submit my feedback",
            "back": "Previous",
            "question": "Question",
            "error": "Please complete this field.",
            "errorRating": "Please select a rating or Not applicable.",
            "consent": "I authorize Eminence Group to publish all or part of my comment as a customer testimonial on its website and social media, including my name and my company’s name. Any published excerpt will accurately reflect the meaning of my comment.",
            "thanksTitle": "Thank you for your feedback.",
            "thanksText": "Your feedback helps us improve our future projects.",
            "sending": "Sending…",
            "sendError": "Your feedback could not be saved. Check your connection, then click Submit my feedback again.",
            "captchaError": "The anti-robot check did not succeed. Disable any ad blocker, reload the page, then click Submit my feedback again.",
            "alreadyTitle": "You have already answered.",
            "alreadyText": "Your feedback on this project has been recorded. Thank you for your time.",
            "invalidTitle": "This link is not valid.",
            "invalidText": "Please use the personal link you received by email. If the problem persists, contact your Eminence Group representative.",
            "closedTitle": "This survey is closed.",
            "closedText": "Thank you for your interest. Answers are no longer accepted for this campaign.",
            "previewNotice": "Preview mode: no answer will be saved.",
            "footerAddress1": "Rue du Grand-Pré 64/66",
            "footerAddress2": "1202 Geneva",
            "footerPhone": "+41 22 731 10 76",
            "footerCopy": "2026 Eminence-group . All rights reserved",
            "criteria": {
                "understanding": "Our team’s understanding of your challenges",
                "deliverables": "The quality of the deliverables",
                "communication": "The clarity of our communication throughout the project",
                "deadlines": "Adherence to agreed-upon deadlines"
            }
        }
    },
    "criteria": [
        "understanding",
        "deliverables",
        "communication",
        "deadlines"
    ],
    "allow_preview": false
}

// Libellés d'accessibilité (non éditables).
export const A11Y = {
  fr: { overall: 'Note globale', language: 'Langue / Language', loading: 'Chargement' },
  en: { overall: 'Overall rating', language: 'Langue / Language', loading: 'Loading' },
}
