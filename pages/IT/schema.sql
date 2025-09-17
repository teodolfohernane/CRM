-- IT Dashboard Example Schema
-- Adjust engine/charset to your preference

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `department` VARCHAR(100) DEFAULT NULL,
  `role` VARCHAR(100) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `tickets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `issue` TEXT,
  `status` VARCHAR(50) DEFAULT 'pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tickets_user_id` (`user_id`),
  CONSTRAINT `fk_tickets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `servers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `cpu_usage` DECIMAL(5,2) NOT NULL DEFAULT 0.00, -- percentage 0-100
  `memory_usage` DECIMAL(5,2) NOT NULL DEFAULT 0.00, -- percentage 0-100
  `status` VARCHAR(50) DEFAULT 'online',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Optional: sessions table for active sessions metric (15-min window)
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `session_token` VARCHAR(255) NOT NULL,
  `last_activity` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sessions_last_activity` (`last_activity`),
  KEY `idx_sessions_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample seed data
INSERT INTO `users` (`name`, `department`, `role`) VALUES
('Alice Johnson', 'IT', 'Admin'),
('Bob Smith', 'Finance', 'Analyst'),
('Carol Lee', 'HR', 'Manager')
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO `tickets` (`user_id`, `issue`, `status`) VALUES
(1, 'Cannot access VPN', 'resolved'),
(2, 'Email not syncing on phone', 'pending'),
(3, 'Laptop running slow', 'pending')
ON DUPLICATE KEY UPDATE status = VALUES(status);

INSERT INTO `servers` (`name`, `cpu_usage`, `memory_usage`, `status`) VALUES
('App-01', 35.5, 62.3, 'online'),
('DB-01', 52.1, 70.0, 'online'),
('Cache-01', 28.0, 40.5, 'online')
ON DUPLICATE KEY UPDATE cpu_usage = VALUES(cpu_usage), memory_usage = VALUES(memory_usage);


