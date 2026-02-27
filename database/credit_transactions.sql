-- OMU Credit Transactions Table
-- 크레딧 결제 내역 테이블

CREATE TABLE IF NOT EXISTS credit_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    amount INT NOT NULL COMMENT '결제 금액 (원)',
    credits INT NOT NULL COMMENT '충전된 크레딧 수',
    payment_key VARCHAR(255) COMMENT '토스페이먼츠 결제키',
    order_id VARCHAR(255) COMMENT '주문번호',
    plan VARCHAR(50) COMMENT '요금제 (starter, popular, pro)',
    status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    refunded_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_user_id (user_id),
    INDEX idx_payment_key (payment_key),
    INDEX idx_order_id (order_id),
    INDEX idx_status (status),
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add credits column to users if not exists
ALTER TABLE users ADD COLUMN IF NOT EXISTS credits INT DEFAULT 1 COMMENT '사용 가능한 크레딧';
ALTER TABLE users ADD COLUMN IF NOT EXISTS total_songs_created INT DEFAULT 0 COMMENT '총 생성한 노래 수';
