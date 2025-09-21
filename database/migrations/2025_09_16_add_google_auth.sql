-- Add Google auth support to users table
ALTER TABLE users
  MODIFY password VARCHAR(255) NULL,
  ADD COLUMN google_id VARCHAR(255) NULL AFTER email,
  ADD COLUMN auth_provider ENUM('local','google') NOT NULL DEFAULT 'local' AFTER google_id,
  ADD COLUMN avatar VARCHAR(255) NULL AFTER last_name;

-- Ensure google_id is unique if provided
CREATE UNIQUE INDEX IF NOT EXISTS idx_users_google_id ON users (google_id);


