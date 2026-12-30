CREATE TABLE IF NOT EXISTS web_account_social_profiles (
 account_id INT UNSIGNED NOT NULL,
 rank_key ENUM('player','vip','ultravip') NOT NULL DEFAULT 'player',
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY(account_id), KEY idx_web_account_social_rank(rank_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS web_account_friendships (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 requester_account_id INT UNSIGNED NOT NULL,
 recipient_account_id INT UNSIGNED NOT NULL,
 status ENUM('pending','accepted') NOT NULL DEFAULT 'pending',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY(id), UNIQUE KEY uq_web_friendship_pair(requester_account_id,recipient_account_id),
 KEY idx_web_friendship_recipient(recipient_account_id,status,created_at),
 KEY idx_web_friendship_requester(requester_account_id,status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;