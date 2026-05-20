-- SQL Schema Dump for Poké Café Web Application
-- Recreates the users and products tables and inserts default Kanto trainer seeds.

CREATE DATABASE IF NOT EXISTS `poke_coffee` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `poke_coffee`;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'pelanggan') NOT NULL DEFAULT 'pelanggan',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Seeding default credentials for table `users`
--
-- admin: admin123
-- trainer: trainer123
--

INSERT INTO `users` (`id`, `username`, `password`, `role`) VALUES
(1, 'admin', '$2y$10$p0bHwP1N2B71a2.aRkK2Ge.zN4e74C9vD6lCp.P6f/A8lG2Fv/mKW', 'admin'),
(2, 'trainer', '$2y$10$wS2WbU8B71a2.aRkK2Ge.eVp4F9t8C9vD6lCp.T8f/H8lI3Fv/qYW', 'pelanggan')
ON DUPLICATE KEY UPDATE `username` = VALUES(`username`);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE IF NOT EXISTS `products` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `description` TEXT NOT NULL,
  `image` VARCHAR(255) NOT NULL,
  `category` VARCHAR(50) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Seeding default Kanto cafe items for table `products`
--

INSERT INTO `products` (`id`, `name`, `price`, `description`, `image`, `category`) VALUES
(1, 'Pikachu Latte', 45000.00, 'Creamy cafe latte topped with a dusting of cocoa powder in the shape of a happy Pikachu!', 'pikachu_latte.jpg', 'Drinks'),
(2, 'Jigglypuff Strawberry Crepe', 55000.00, 'A sweet, pink strawberry crepe filled with fresh whipped cream and strawberry slices, topped with a Jigglypuff face.', 'jigglypuff_crepe.jpg', 'Desserts'),
(3, 'Bulbasaur Matcha Cake', 48000.00, 'Rich and earthy green tea matcha roll cake shaped like Bulbasaur\'s bulb, served with white chocolate drizzle.', 'bulbasaur_cake.jpg', 'Desserts'),
(4, 'Eevee Caramel Macchiato', 47000.00, 'Sweet caramel drizzle combined with espresso and fluffy steamed milk, featuring Eevee\'s signature caramel foam.', 'eevee_macchiato.jpg', 'Drinks'),
(5, 'Snorlax Honey Toast', 60000.00, 'Thick-cut honey-drizzled brioche toast topped with a giant scoop of Snorlax vanilla ice cream. Perfect for a cozy nap!', 'snorlax_toast.jpg', 'Desserts'),
(6, 'Charmander Spicy Chai', 46000.00, 'A fiery spiced chai latte dusted with cinnamon and a splash of orange zest to warm up any tired trainer.', 'charmander_chai.jpg', 'Drinks')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);
