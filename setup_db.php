<?php
require_once 'db_config.php';
$pdo = getDB();

$sql = "CREATE TABLE IF NOT EXISTS `user` (
    `id`          VARCHAR(32) PRIMARY KEY,
    `username`    VARCHAR(50)  NOT NULL UNIQUE,
    `email`       VARCHAR(100) NOT NULL UNIQUE,
    `password`    VARCHAR(255) NOT NULL,
    `role`        ENUM('user','admin','super_admin') NOT NULL DEFAULT 'user',
    `created`     DATETIME DEFAULT CURRENT_TIMESTAMP,
    `active`      TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

$pdo->exec($sql);
echo "✅ Table `user` created successfully!";
