-- CSAT : passage des réponses rattachées au contact aux réponses rattachées au DEAL HubSpot.
-- À exécuter une fois dans phpMyAdmin si `php tools/migrate.php` ne peut pas être lancé (pas de SSH).
-- Les réponses déjà reçues gardent leur ID contact ; leur ID deal reste vide.

ALTER TABLE csat_responses
  ADD COLUMN hubspot_deal_id VARCHAR(32) NOT NULL DEFAULT '' AFTER campaign_id,
  ADD COLUMN deal_name VARCHAR(190) NULL AFTER survey_version,
  MODIFY COLUMN hubspot_contact_id VARCHAR(32) NOT NULL DEFAULT '';

-- Nouvel index d'abord : la clé étrangère sur campaign_id a besoin d'un index qui commence par campaign_id.
ALTER TABLE csat_responses ADD UNIQUE KEY uq_csat_response_deal (campaign_id, hubspot_deal_id, hubspot_contact_id, delivery_ref);
ALTER TABLE csat_responses DROP INDEX uq_csat_response_contact;
ALTER TABLE csat_responses ADD KEY ix_csat_response_deal_id (hubspot_deal_id);
