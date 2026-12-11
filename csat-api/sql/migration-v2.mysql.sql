-- Eminence Group — CSAT : passage au questionnaire v2 (maquette « Eminence_CSAT_White »).
-- À exécuter UNE SEULE FOIS dans phpMyAdmin, et UNIQUEMENT si la table csat_responses a été créée
-- avec l'ancien schema.mysql.sql (colonnes deliverable, callback_requested, questions_json…).
-- Une base installée avec le schema.mysql.sql actuel est déjà à jour : ne rien lancer.
-- (Équivalent en ligne de commande : php tools/migrate.php, sans risque à relancer.)
--
-- Les réponses déjà enregistrées avec l'ancien questionnaire perdent leurs colonnes retirées
-- (livrable, rappel, questions/réponses) : n'exécuter qu'avec des réponses de test.

ALTER TABLE csat_responses
  ADD COLUMN crit_understanding TINYINT UNSIGNED NULL,
  ADD COLUMN crit_deliverables  TINYINT UNSIGNED NULL,
  ADD COLUMN crit_communication TINYINT UNSIGNED NULL,
  ADD COLUMN crit_deadlines     TINYINT UNSIGNED NULL,
  ADD COLUMN comment_question   TEXT NULL,
  ADD COLUMN comment            TEXT NULL,
  DROP COLUMN deliverable,
  DROP COLUMN project_manager,
  DROP COLUMN callback_requested,
  DROP COLUMN questions_json,
  DROP COLUMN answers_json,
  DROP COLUMN consent_mode;

-- Les paramètres enregistrés avec l'ancienne version sont remplacés automatiquement par les textes
-- de la nouvelle maquette (langues et seuils conservés) : rien à faire dans csat_settings.
