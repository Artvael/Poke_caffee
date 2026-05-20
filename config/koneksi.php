<?php
// Database configuration
$host = "localhost";
$username = "root";
$password = "";
$database = "poke_coffee";

// 1. Establish connection to MySQL server
$conn = @mysqli_connect($host, $username, $password);

// Verify server connection
if (!$conn) {
    die("Koneksi MySQL server gagal: " . mysqli_connect_error());
}

// 2. Automatically create database if it doesn't exist
$db_check = @mysqli_select_db($conn, $database);
if (!$db_check) {
    $create_db_query = "CREATE DATABASE IF NOT EXISTS `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    if (@mysqli_query($conn, $create_db_query)) {
        mysqli_select_db($conn, $database);
    } else {
        die("Gagal membuat database '$database': " . mysqli_error($conn));
    }
}


mysqli_set_charset($conn, "utf8mb4");

// Check if old users table exists and has outdated schema (e.g. contains field 'nama' instead of 'username')
$table_users_exists = @mysqli_query($conn, "SHOW TABLES LIKE 'users'");
if ($table_users_exists && mysqli_num_rows($table_users_exists) > 0) {
    $check_old_users = @mysqli_query($conn, "SHOW COLUMNS FROM `users` LIKE 'nama'");
    if ($check_old_users && mysqli_num_rows($check_old_users) > 0) {
        @mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 0");
        @mysqli_query($conn, "DROP TABLE IF EXISTS `orders`");
        @mysqli_query($conn, "DROP TABLE IF EXISTS `users`");
        @mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 1");
    }
}

// Check if old products table exists and has outdated schema (e.g. contains field 'nama_produk' instead of 'name')
$table_products_exists = @mysqli_query($conn, "SHOW TABLES LIKE 'products'");
if ($table_products_exists && mysqli_num_rows($table_products_exists) > 0) {
    $check_old_products = @mysqli_query($conn, "SHOW COLUMNS FROM `products` LIKE 'nama_produk'");
    if ($check_old_products && mysqli_num_rows($check_old_products) > 0) {
        @mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 0");
        @mysqli_query($conn, "DROP TABLE IF EXISTS `order_items`");
        @mysqli_query($conn, "DROP TABLE IF EXISTS `orders`");
        @mysqli_query($conn, "DROP TABLE IF EXISTS `products`");
        @mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 1");
    }
}

// 3. Automatically create users table if it doesn't exist
$create_users_table = "CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'pelanggan') NOT NULL DEFAULT 'pelanggan',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

if (!@mysqli_query($conn, $create_users_table)) {
    die("Gagal membuat tabel 'users': " . mysqli_error($conn));
}
$user_check_res = @mysqli_query($conn, "SELECT COUNT(*) as total FROM `users`");
$user_count = $user_check_res ? mysqli_fetch_assoc($user_check_res) : ['total' => 0];

if ($user_count['total'] == 0) {
    $admin_pw = password_hash('admin123', PASSWORD_DEFAULT);
    $trainer_pw = password_hash('trainer123', PASSWORD_DEFAULT);
    
    $seed_users_query = "INSERT INTO `users` (`username`, `password`, `role`) VALUES 
        ('admin', '$admin_pw', 'admin'),
        ('trainer', '$trainer_pw', 'pelanggan')";
    @mysqli_query($conn, $seed_users_query);
}

// 4. Automatically create products table if it doesn't exist
$create_products_table = "CREATE TABLE IF NOT EXISTS `products` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `price` DECIMAL(10,2) NOT NULL,
    `description` TEXT NOT NULL,
    `image` VARCHAR(255) NOT NULL,
    `category` VARCHAR(50) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

if (!@mysqli_query($conn, $create_products_table)) {
    die("Gagal membuat tabel 'products': " . mysqli_error($conn));
}

// Seed default products if empty
$product_check_res = @mysqli_query($conn, "SELECT COUNT(*) as total FROM `products`");
$product_count = $product_check_res ? mysqli_fetch_assoc($product_check_res) : ['total' => 0];

if ($product_count['total'] == 0) {
    $seeds = [
        ['Pikachu Latte', 45000, 'Creamy cafe latte topped with a dusting of cocoa powder in the shape of a happy Pikachu!', 'pikachu_latte.png', 'Drinks'],
        ['Jigglypuff Strawberry Crepe', 55000, 'A sweet, pink strawberry crepe filled with fresh whipped cream and strawberry slices, topped with a Jigglypuff face.', 'jigglypuff_crepe.png', 'Desserts'],
        ['Bulbasaur Matcha Cake', 48000, 'Rich and earthy green tea matcha roll cake shaped like Bulbasaur\'s bulb, served with white chocolate drizzle.', 'bulbasaur_cake.png', 'Desserts'],
        ['Eevee Caramel Macchiato', 47000, 'Sweet caramel drizzle combined with espresso and fluffy steamed milk, featuring Eevee\'s signature caramel foam.', 'eevee_macchiato.png', 'Drinks'],
        ['Snorlax Honey Toast', 60000, 'Thick-cut honey-drizzled brioche toast topped with a giant scoop of Snorlax vanilla ice cream. Perfect for a cozy nap!', 'snorlax_toast.png', 'Desserts'],
        ['Charmander Spicy Chai', 46000, 'A fiery spiced chai latte dusted with cinnamon and a splash of orange zest to warm up any tired trainer.', 'charmander_chai.png', 'Drinks']
    ];
    
    // Create the images directory if it doesn't exist
    $img_dir = dirname(__DIR__) . '/assets/images/';
    if (!file_exists($img_dir)) {
        mkdir($img_dir, 0777, true);
    }
    
    // Insert seeds
    foreach ($seeds as $item) {
        $stmt = @mysqli_prepare($conn, "INSERT INTO `products` (`name`, `price`, `description`, `image`, `category`) VALUES (?, ?, ?, ?, ?)");
        if ($stmt) {
            @mysqli_stmt_bind_param($stmt, "sdsss", $item[0], $item[1], $item[2], $item[3], $item[4]);
            @mysqli_stmt_execute($stmt);
            @mysqli_stmt_close($stmt);
        }
    }
} else {
    // Self-healing migration query: update old .jpg seed references to new local .png references
    @mysqli_query($conn, "UPDATE `products` SET `image` = REPLACE(`image`, '.jpg', '.png') WHERE `image` LIKE '%.jpg'");
}

// 5. Automatically create orders table if it doesn't exist
$create_orders_table = "CREATE TABLE IF NOT EXISTS `orders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NULL,
    `customer_name` VARCHAR(100) NOT NULL,
    `total_price` DECIMAL(10,2) NOT NULL,
    `status` ENUM('Pending', 'Preparing', 'Out for Delivery', 'Completed') NOT NULL DEFAULT 'Pending',
    `payment_status` ENUM('Unpaid', 'Paid') NOT NULL DEFAULT 'Unpaid',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

if (!@mysqli_query($conn, $create_orders_table)) {
    die("Gagal membuat tabel 'orders': " . mysqli_error($conn));
}

// 6. Automatically create order_items table if it doesn't exist
$create_order_items_table = "CREATE TABLE IF NOT EXISTS `order_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT NOT NULL,
    `product_id` INT NULL,
    `product_name` VARCHAR(100) NOT NULL,
    `price` DECIMAL(10,2) NOT NULL,
    `quantity` INT NOT NULL,
    FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

if (!@mysqli_query($conn, $create_order_items_table)) {
    die("Gagal membuat tabel 'order_items': " . mysqli_error($conn));
}

/**
 * Helper function to retrieve the correct path for product images.
 * Resolves local uploads or provides high-fidelity remote fallbacks for seeded assets.
 */
function getProductImage($image_name, $dir_level = 0) {
    if (empty($image_name)) {
        return 'https://images.unsplash.com/photo-1498804103079-a6351b050096?q=80&w=600&auto=format&fit=crop';
    }
    
    if (filter_var($image_name, FILTER_VALIDATE_URL)) {
        return $image_name;
    }
    
    // Determine path based on directory level relative to project root
    $prefix = str_repeat('../', $dir_level);
    $local_path = $prefix . 'assets/images/' . $image_name;
    
    if (file_exists($local_path)) {
        return $local_path;
    }
    
    $fallbacks = [
        'pikachu_latte.png' => 'https://images.unsplash.com/photo-1541167760496-1628856ab772?q=80&w=600&auto=format&fit=crop',
        'jigglypuff_crepe.png' => 'https://images.unsplash.com/photo-1519676867240-f03562e64548?q=80&w=600&auto=format&fit=crop',
        'bulbasaur_cake.png' => 'https://images.unsplash.com/photo-1536680465769-2365207b035e?q=80&w=600&auto=format&fit=crop',
        'eevee_macchiato.png' => 'https://images.unsplash.com/photo-1485808191679-5f86510681a2?q=80&w=600&auto=format&fit=crop',
        'snorlax_toast.png' => 'https://images.unsplash.com/photo-1525351484163-7529414344d8?q=80&w=600&auto=format&fit=crop',
        'charmander_chai.png' => 'https://images.unsplash.com/photo-1576092768241-dec231879fc3?q=80&w=600&auto=format&fit=crop'
    ];
    
    if (array_key_exists($image_name, $fallbacks)) {
        return $fallbacks[$image_name];
    }
    
    return 'https://images.unsplash.com/photo-1498804103079-a6351b050096?q=80&w=600&auto=format&fit=crop';
}
?>
