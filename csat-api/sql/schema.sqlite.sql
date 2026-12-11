-- Eminence Group — CSAT : schéma SQLite (tests locaux uniquement).

CREATE TABLE IF NOT EXISTS csat_campaigns (
  id            INTEGER PRIMARY KEY AUTOINCREMENT,
  code          TEXT NOT NULL UNIQUE,
  name          TEXT NOT NULL,
  is_active     INTEGER NOT NULL DEFAULT 0,
  invited_count INTEGER NULL,
  starts_at     TEXT NULL,
  ends_at       TEXT NULL,
  created_at    TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS csat_settings (
  setting_key   TEXT PRIMARY KEY,
  setting_value TEXT NOT NULL,
  updated_at    TEXT NOT NULL,
  updated_by    INTEGER NULL
);

CREATE TABLE IF NOT EXISTS csat_responses (
  id                  INTEGER PRIMARY KEY AUTOINCREMENT,
  public_id           TEXT NOT NULL UNIQUE,
  campaign_id         INTEGER NOT NULL REFERENCES csat_campaigns(id),
  hubspot_deal_id     TEXT NOT NULL DEFAULT '',
  hubspot_contact_id  TEXT NOT NULL DEFAULT '',
  delivery_ref        TEXT NOT NULL DEFAULT '',
  language            TEXT NOT NULL,
  score               INTEGER NOT NULL,
  segment             TEXT NOT NULL,
  project             TEXT NOT NULL,
  crit_understanding  INTEGER NULL,
  crit_deliverables   INTEGER NULL,
  crit_communication  INTEGER NULL,
  crit_deadlines      INTEGER NULL,
  comment_question    TEXT NOT NULL,
  comment             TEXT NOT NULL,
  testimonial_choice  TEXT NULL,
  survey_version      TEXT NOT NULL,
  deal_name           TEXT NULL,
  contact_email       TEXT NULL,
  contact_firstname   TEXT NULL,
  contact_lastname    TEXT NULL,
  company_name        TEXT NULL,
  owner_id            TEXT NULL,
  hubspot_sync_status TEXT NOT NULL DEFAULT 'pending',
  hubspot_sync_error  TEXT NULL,
  hubspot_synced_at   TEXT NULL,
  hubspot_note_id     TEXT NULL,
  ip_hash             TEXT NULL,
  user_agent          TEXT NULL,
  created_at          TEXT NOT NULL,
  UNIQUE (campaign_id, hubspot_deal_id, hubspot_contact_id, delivery_ref)
);
CREATE INDEX IF NOT EXISTS ix_csat_response_created ON csat_responses(created_at);
CREATE INDEX IF NOT EXISTS ix_csat_response_deal_id ON csat_responses(hubspot_deal_id);

CREATE TABLE IF NOT EXISTS csat_admins (
  id            INTEGER PRIMARY KEY AUTOINCREMENT,
  username      TEXT NOT NULL UNIQUE,
  display_name  TEXT NULL,
  email         TEXT NULL,
  password_hash TEXT NOT NULL,
  role          TEXT NOT NULL DEFAULT 'viewer',
  is_active     INTEGER NOT NULL DEFAULT 1,
  last_login_at TEXT NULL,
  created_at    TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS csat_admin_tokens (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  admin_id   INTEGER NOT NULL REFERENCES csat_admins(id) ON DELETE CASCADE,
  token_hash TEXT NOT NULL UNIQUE,
  expires_at TEXT NOT NULL,
  created_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS csat_rate_limits (
  bucket   TEXT PRIMARY KEY,
  hits     INTEGER NOT NULL,
  reset_at INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS csat_audit_log (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  admin_id   INTEGER NULL,
  action     TEXT NOT NULL,
  target     TEXT NULL,
  created_at TEXT NOT NULL
);
