-- 产品溯源系统数据库初始化脚本
-- MySQL 5.7+

-- 创建数据库
CREATE DATABASE IF NOT EXISTS `traceability` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `traceability`;

-- 产品表
CREATE TABLE `products` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL COMMENT '产品名称',
    `specification` VARCHAR(100) DEFAULT '' COMMENT '规格型号',
    `category` VARCHAR(50) DEFAULT '' COMMENT '产品分类',
    `description` TEXT COMMENT '产品描述',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='产品表';

-- 二维码批次表
CREATE TABLE `qrcode_batch` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `product_id` BIGINT UNSIGNED NOT NULL COMMENT '产品ID',
    `batch_number` VARCHAR(50) NOT NULL COMMENT '批次号',
    `quantity` INT UNSIGNED NOT NULL COMMENT '生成数量',
    `status` TINYINT DEFAULT 1 COMMENT '状态：1生成中 2已完成 3已取消',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_product_id` (`product_id`),
    INDEX `idx_batch_number` (`batch_number`),
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='二维码批次表';

-- 二维码编码表
CREATE TABLE `qrcode_codes` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `batch_id` BIGINT UNSIGNED NOT NULL COMMENT '批次ID',
    `code` VARCHAR(64) NOT NULL UNIQUE COMMENT '溯源码（唯一）',
    `scan_count` INT UNSIGNED DEFAULT 0 COMMENT '扫码次数',
    `first_scan_at` DATETIME DEFAULT NULL COMMENT '首次扫码时间',
    `last_scan_at` DATETIME DEFAULT NULL COMMENT '最后扫码时间',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE INDEX `uk_code` (`code`),
    INDEX `idx_batch_id` (`batch_id`),
    FOREIGN KEY (`batch_id`) REFERENCES `qrcode_batch`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='二维码编码表';

-- 扫码记录表
CREATE TABLE `scan_records` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `code_id` BIGINT UNSIGNED NOT NULL COMMENT '溯源码ID',
    `product_id` BIGINT UNSIGNED NOT NULL COMMENT '产品ID',
    `scanned_at` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '扫码时间',
    INDEX `idx_code_id` (`code_id`),
    INDEX `idx_product_id` (`product_id`),
    INDEX `idx_scanned_at` (`scanned_at`),
    FOREIGN KEY (`code_id`) REFERENCES `qrcode_codes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='扫码记录表';

-- 用户表
CREATE TABLE `users` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE COMMENT '用户名',
    `password_hash` VARCHAR(255) NOT NULL COMMENT '密码哈希',
    `role` VARCHAR(20) DEFAULT 'admin' COMMENT '角色：admin超级管理员 operator操作员 viewer查看者',
    `real_name` VARCHAR(50) DEFAULT '' COMMENT '真实姓名',
    `status` TINYINT DEFAULT 1 COMMENT '状态：1启用 0禁用',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `last_login_at` DATETIME DEFAULT NULL COMMENT '最后登录时间',
    INDEX `idx_role` (`role`),
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户表';

-- 角色权限表
CREATE TABLE `role_permissions` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `role` VARCHAR(20) NOT NULL COMMENT '角色标识',
    `permission` VARCHAR(50) NOT NULL COMMENT '权限标识',
    UNIQUE INDEX `uk_role_permission` (`role`, `permission`),
    INDEX `idx_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='角色权限表';

-- 系统设置表
CREATE TABLE `settings` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `key` VARCHAR(50) NOT NULL UNIQUE COMMENT '配置键',
    `value` TEXT COMMENT '配置值',
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统设置表';

-- 操作日志表
CREATE TABLE `operation_logs` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED COMMENT '操作用户ID',
    `action` VARCHAR(100) NOT NULL COMMENT '操作类型',
    `details` TEXT COMMENT '操作详情',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='操作日志表';

-- 插入默认管理员账号（密码：admin123）
INSERT INTO `users` (`username`, `password_hash`, `role`, `real_name`, `status`) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '系统管理员', 1);

-- 插入角色权限配置
-- admin: 全部权限
INSERT INTO `role_permissions` (`role`, `permission`) VALUES
('admin', 'dashboard:view'),
('admin', 'products:view'),
('admin', 'products:create'),
('admin', 'products:edit'),
('admin', 'products:delete'),
('admin', 'qrcodes:view'),
('admin', 'qrcodes:generate'),
('admin', 'qrcodes:download'),
('admin', 'qrcodes:export'),
('admin', 'settings:view'),
('admin', 'settings:edit'),
('admin', 'users:manage');

-- operator: 产品管理、二维码生成、查看扫码记录
INSERT INTO `role_permissions` (`role`, `permission`) VALUES
('operator', 'dashboard:view'),
('operator', 'products:view'),
('operator', 'products:create'),
('operator', 'products:edit'),
('operator', 'qrcodes:view'),
('operator', 'qrcodes:generate'),
('operator', 'qrcodes:download'),
('operator', 'qrcodes:export');

-- viewer: 仅查看权限
INSERT INTO `role_permissions` (`role`, `permission`) VALUES
('viewer', 'dashboard:view'),
('viewer', 'products:view'),
('viewer', 'qrcodes:view');

-- 插入默认企业设置
INSERT INTO `settings` (`key`, `value`) VALUES
('company_name', '溯源企业名称'),
('company_address', '企业地址'),
('company_phone', '400-000-0000'),
('company_logo', '/admin/assets/logo.png');
