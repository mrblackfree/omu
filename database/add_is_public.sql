-- Add is_public column to user_songs table
ALTER TABLE user_songs ADD COLUMN IF NOT EXISTS is_public TINYINT(1) DEFAULT 0 COMMENT '공개 여부 (0: 비공개, 1: 공개)';

-- Add index for faster public song queries
CREATE INDEX IF NOT EXISTS idx_is_public ON user_songs(is_public);
CREATE INDEX IF NOT EXISTS idx_public_created ON user_songs(is_public, created_at DESC);
