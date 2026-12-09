-- База данных REST API «Садовое некоммерческое товарищество (СНТ)»
-- СУБД MariaDB, кодировка utf8mb4

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `appeal`;
DROP TABLE IF EXISTS `meter_reading`;
DROP TABLE IF EXISTS `payment`;
DROP TABLE IF EXISTS `post`;
DROP TABLE IF EXISTS `category`;
DROP TABLE IF EXISTS `plot`;
DROP TABLE IF EXISTS `user`;

SET FOREIGN_KEY_CHECKS = 1;

-- Пользователи: садоводы и члены правления (администраторы)
CREATE TABLE `user` (
  `id`              INT(11)      NOT NULL AUTO_INCREMENT,
  `first_name`      VARCHAR(150) NOT NULL,
  `last_name`       VARCHAR(150) NOT NULL,
  `phone`           VARCHAR(20)  NOT NULL,
  `document_number` VARCHAR(10)  NOT NULL,
  `password`        VARCHAR(255) NOT NULL,
  `token`           VARCHAR(255) DEFAULT NULL,
  `role`            ENUM('user','admin') NOT NULL DEFAULT 'user',
  `photo`           VARCHAR(100) DEFAULT NULL,
  `created_at`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_phone` (`phone`),
  KEY `ix_user_token` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Земельные участки товарищества
CREATE TABLE `plot` (
  `id`                INT(11)       NOT NULL AUTO_INCREMENT,
  `number`            VARCHAR(10)   NOT NULL,
  `area`              DECIMAL(8,2)  NOT NULL,
  `cadastral_number`  VARCHAR(30)   DEFAULT NULL,
  `user_id`           INT(11)       DEFAULT NULL,
  `created_at`        TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_plot_number` (`number`),
  KEY `ix_plot_user` (`user_id`),
  CONSTRAINT `fk_plot_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Категории новостей и объявлений
CREATE TABLE `category` (
  `id`   INT(11)     NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_category_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Новости и объявления правления
CREATE TABLE `post` (
  `id`          INT(11)      NOT NULL AUTO_INCREMENT,
  `category_id` INT(11)      NOT NULL,
  `author_id`   INT(11)      NOT NULL,
  `title`       VARCHAR(200) NOT NULL,
  `text`        TEXT         NOT NULL,
  `image`       VARCHAR(100) DEFAULT NULL,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_post_category` (`category_id`),
  KEY `ix_post_author` (`author_id`),
  CONSTRAINT `fk_post_category` FOREIGN KEY (`category_id`) REFERENCES `category` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_post_author` FOREIGN KEY (`author_id`) REFERENCES `user` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Начисления и оплаты взносов
CREATE TABLE `payment` (
  `id`         INT(11)       NOT NULL AUTO_INCREMENT,
  `plot_id`    INT(11)       NOT NULL,
  `type`       ENUM('membership','target','electricity') NOT NULL,
  `amount`     DECIMAL(10,2) NOT NULL,
  `period`     VARCHAR(7)    NOT NULL,
  `status`     ENUM('new','paid','confirmed') NOT NULL DEFAULT 'new',
  `paid_at`    DATETIME      DEFAULT NULL,
  `created_at` TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_payment_plot` (`plot_id`),
  CONSTRAINT `fk_payment_plot` FOREIGN KEY (`plot_id`) REFERENCES `plot` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Показания электросчётчиков
CREATE TABLE `meter_reading` (
  `id`           INT(11)       NOT NULL AUTO_INCREMENT,
  `plot_id`      INT(11)       NOT NULL,
  `value`        DECIMAL(10,1) NOT NULL,
  `reading_date` DATE          NOT NULL,
  `created_at`   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_reading_plot` (`plot_id`),
  CONSTRAINT `fk_reading_plot` FOREIGN KEY (`plot_id`) REFERENCES `plot` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Обращения садоводов в правление
CREATE TABLE `appeal` (
  `id`         INT(11)      NOT NULL AUTO_INCREMENT,
  `user_id`    INT(11)      NOT NULL,
  `title`      VARCHAR(200) NOT NULL,
  `text`       TEXT         NOT NULL,
  `file`       VARCHAR(100) DEFAULT NULL,
  `status`     ENUM('new','in_work','closed') NOT NULL DEFAULT 'new',
  `answer`     TEXT         DEFAULT NULL,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_appeal_user` (`user_id`),
  CONSTRAINT `fk_appeal_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Начальные данные
-- Администратор (председатель правления): телефон 89990000000 (пароль передаётся администратору лично)
INSERT INTO `user` (`first_name`,`last_name`,`phone`,`document_number`,`password`,`role`) VALUES
('Анна','Председателева','89990000000','4000000000','$2y$13$k5X.e44RdEbHeCLTnbzePugRnzxvEHTeueKMKTx12p5RZ0GYnwUqm','admin');

INSERT INTO `category` (`name`) VALUES ('Новости'),('Собрания'),('Ремонтные работы'),('Объявления');
