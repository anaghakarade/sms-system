-- migrations/002_rbac_tables.sql
-- RBAC Role & Permission schema definitions.

CREATE TABLE IF NOT EXISTS roles (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    label VARCHAR(100) NOT NULL
);

CREATE TABLE IF NOT EXISTS permissions (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    label VARCHAR(150) NOT NULL
);

CREATE TABLE IF NOT EXISTS role_permissions (
    role_id SMALLINT UNSIGNED,
    permission_id SMALLINT UNSIGNED,
    PRIMARY KEY (role_id, permission_id)
);

-- Backward compatibility columns
ALTER TABLE users ADD COLUMN IF NOT EXISTS role_id SMALLINT UNSIGNED DEFAULT NULL;

-- Initial Seed Data
INSERT INTO roles (name, label) VALUES
  ('admin',    'System Administrator'),
  ('manager',  'Account Manager'),
  ('operator', 'SMS Operator'),
  ('user',     'Standard User')
ON DUPLICATE KEY UPDATE label=VALUES(label);

INSERT INTO permissions (name, label) VALUES
  ('users.view',        'View Users'),
  ('users.delete',      'Delete Users'),
  ('wallet.recharge',   'Recharge Wallet'),
  ('wallet.adjust',     'Admin Wallet Adjust'),
  ('pricing.manage',    'Manage Pricing Slabs'),
  ('campaigns.manage',  'Manage Campaigns'),
  ('sms.send',          'Send SMS'),
  ('reports.view',      'View Reports'),
  ('settings.manage',   'Manage System Settings'),
  ('api_keys.manage',   'Manage API Keys')
ON DUPLICATE KEY UPDATE label=VALUES(label);
