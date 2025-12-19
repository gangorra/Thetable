DROP TABLE IF EXISTS `T_PRODUCTS` ;
DROP TABLE IF EXISTS `T_CATEGORIES` ;

-- Criar utilizador admin com password: abcd1234
INSERT INTO `users` VALUES(1, 'admin', 'admin@exemplo.pt','$2y$10$EVn5TpQ0FJ3xc0uVvqYfTOXZhhmEiloNCLsiigZoQAs/uEVXRyXpq','admin','');


-- -----------------------------------------------------
-- Table `T_CATEGORIES`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `T_CATEGORIES` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(256) NOT NULL,
  `description` TEXT NOT NULL,
  `created` DATETIME NOT NULL,
  `modified` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`))
ENGINE = InnoDB;

SET @CREATE_DATE = '2024-09-01 09:01:01';
INSERT INTO `T_CATEGORIES` (`id`, `name`, `description`, `created`) VALUES
(1, 'Eventos', 'Eventos culturais, Espetáculos, Festivais entre outros', @CREATE_DATE),
(2, 'Música', 'Música',  @CREATE_DATE),
(3, 'Filmes', 'Filmes, Séries e Audiovisual',  @CREATE_DATE),
(4, 'Livros', 'Livros, Revistas, Papelaria',  @CREATE_DATE),
(5, 'Desporto', 'Items desportivos',  @CREATE_DATE);


-- -----------------------------------------------------
-- Table `T_PRODUCTS`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `T_PRODUCTS` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(45) NOT NULL,
  `description` TEXT NOT NULL,
  `price` FLOAT NOT NULL,
  `created` DATETIME NOT NULL,
  `modified` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `category_id` INT NOT NULL,
  PRIMARY KEY (`id`),
  INDEX `fk_T_PRODUCTS_T_CATEGORIES_idx` (`category_id` ASC),
  CONSTRAINT `fk_T_PRODUCTS_T_CATEGORIES`
    FOREIGN KEY (`category_id`)
    REFERENCES `T_CATEGORIES` (`id`)
    ON DELETE NO ACTION
    ON UPDATE NO ACTION)
ENGINE = InnoDB;


INSERT INTO `T_PRODUCTS` (`id`, `name`, `description`, `price`, `category_id`, `created`) VALUES
(1, 'Semana Académica - 2024', 'Fantástica experiência', '25', 1,  @CREATE_DATE),
(2, 'Dead Combo', 'Dead Combo Vol.I - 2004', '18', 2,  @CREATE_DATE),
(3, 'Paris, Texas', 'Wim Wenders, 1984', '5', 3,  @CREATE_DATE),
(4, 'O Homem Duplicado', 'José Saramago, 2002', '15', 4,  @CREATE_DATE),
(5, 'Kit Ping Pong', '2x raquetes, 6x bolas, rede amovível', '25', 5,  @CREATE_DATE),
(6, 'Snooker World Championship 2025 - Final', 'Crucible Theater - ESGOTADO', '0', 1, @CREATE_DATE);