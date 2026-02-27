-- Song engagement tables: likes and reviews

CREATE TABLE IF NOT EXISTS song_likes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    song_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_song_like_user (song_id, user_id),
    KEY idx_song_likes_song (song_id),
    KEY idx_song_likes_user (user_id),
    KEY idx_song_likes_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS song_reviews (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    song_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NULL,
    content TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_song_review_user (song_id, user_id),
    KEY idx_song_reviews_song (song_id),
    KEY idx_song_reviews_user (user_id),
    KEY idx_song_reviews_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
