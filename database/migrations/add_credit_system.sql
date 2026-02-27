-- OMU Credit System Database Migration
-- Run this SQL to add credit system support

-- Add credits column to users table if not exists
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS credits INT DEFAULT 1,
ADD COLUMN IF NOT EXISTS total_songs_created INT DEFAULT 0,
ADD COLUMN IF NOT EXISTS subscription_type ENUM('free', 'basic', 'premium', 'unlimited') DEFAULT 'free',
ADD COLUMN IF NOT EXISTS subscription_expires_at DATETIME NULL;

-- Create user_songs table for storing generated songs
CREATE TABLE IF NOT EXISTS user_songs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    prompt TEXT,
    style VARCHAR(500),
    audio_url VARCHAR(1000),
    image_url VARCHAR(1000),
    duration INT DEFAULT 0,
    download_count INT DEFAULT 0,
    is_public TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create credit_transactions table for tracking credit usage
CREATE TABLE IF NOT EXISTS credit_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    amount INT NOT NULL, -- positive for purchase, negative for usage
    transaction_type ENUM('purchase', 'usage', 'bonus', 'refund') NOT NULL,
    description VARCHAR(255),
    song_id INT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create subscription_plans table
CREATE TABLE IF NOT EXISTS subscription_plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(50) UNIQUE NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    credits INT NOT NULL,
    description TEXT,
    features JSON,
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default subscription plans
INSERT INTO subscription_plans (name, slug, price, credits, description, features) VALUES
('무료', 'free', 0, 1, '첫 번째 노래 무료 체험', '["1회 무료 생성", "표준 음질"]'),
('베이직', 'basic', 9900, 10, '가볍게 시작하기', '["10개 크레딧", "고음질 다운로드", "노래 저장"]'),
('프리미엄', 'premium', 29900, 50, '더 많은 창작', '["50개 크레딧", "최고 음질", "우선 생성", "전용 고객지원"]'),
('무제한', 'unlimited', 99900, 999, '무제한 창작', '["무제한 생성", "모든 기능", "API 액세스", "전담 지원"]')
ON DUPLICATE KEY UPDATE name=VALUES(name);
