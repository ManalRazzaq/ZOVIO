<?php
// config/db.php - Database Connection with Auto-Setup & Admin Seeding

$local_cfg = file_exists(__DIR__ . '/local.php') ? (require __DIR__ . '/local.php') : [];
$host      = getenv('ZOVIO_DB_HOST') ?: ($local_cfg['db_host'] ?? '127.0.0.1');
$dbname    = getenv('ZOVIO_DB_NAME') ?: ($local_cfg['db_name'] ?? 'restaurant_db');
$username  = getenv('ZOVIO_DB_USER') ?: ($local_cfg['db_user'] ?? 'root');
$password  = getenv('ZOVIO_DB_PASS') !== false ? getenv('ZOVIO_DB_PASS') : ($local_cfg['db_pass'] ?? '');

try {
    // 1. Connect to MySQL server
    $pdo = new PDO("mysql:host={$host};charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    // 2. Ensure database exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$dbname}`");

    // 3. Ensure 'admins' table exists
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `admins` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `username` VARCHAR(50) NOT NULL UNIQUE,
          `email` VARCHAR(100) NOT NULL UNIQUE,
          `password` VARCHAR(255) NOT NULL,
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // Seed default Admin if table is empty (uses env var or random one-time secret; rotate via config/rotate-admin-password.php)
    $admin_count = $pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
    if ($admin_count == 0) {
        $initial_admin_pass = getenv('ZOVIO_ADMIN_INITIAL_PASSWORD') ?: bin2hex(random_bytes(16));
        $default_admin_pass = password_hash($initial_admin_pass, PASSWORD_BCRYPT);
        $seed_admin = $pdo->prepare("INSERT INTO admins (username, email, password) VALUES (?, ?, ?)");
        $seed_admin->execute(['ZovioAdmin', 'admin@zovio.com', $default_admin_pass]);
    }

    // 4. Ensure 'users' table exists
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `users` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `name` VARCHAR(100) NOT NULL,
          `email` VARCHAR(100) NOT NULL UNIQUE,
          `phone` VARCHAR(30) NOT NULL,
          `password` VARCHAR(255) NOT NULL,
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // 5. Ensure 'categories' table exists
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `categories` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `name` VARCHAR(100) NOT NULL,
          `slug` VARCHAR(100) NOT NULL UNIQUE,
          `image_url` VARCHAR(255) NOT NULL,
          `subtitle` VARCHAR(255) DEFAULT NULL,
          `display_order` INT DEFAULT 0,
          `is_active` TINYINT(1) DEFAULT 1,
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // 6. Ensure 'dishes' table exists
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `dishes` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `category_id` INT NOT NULL,
          `name` VARCHAR(150) NOT NULL,
          `description` TEXT DEFAULT NULL,
          `price` DECIMAL(10,2) NOT NULL,
          `old_price` DECIMAL(10,2) DEFAULT NULL,
          `image_url` VARCHAR(255) DEFAULT NULL,
          `tag` VARCHAR(50) DEFAULT NULL,
          `is_popular` TINYINT(1) DEFAULT 0,
          `is_available` TINYINT(1) DEFAULT 1,
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // 7. Ensure 'orders' table exists
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `orders` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `user_id` INT DEFAULT NULL,
          `order_number` VARCHAR(30) NOT NULL UNIQUE,
          `customer_name` VARCHAR(100) NOT NULL,
          `customer_phone` VARCHAR(30) NOT NULL,
          `customer_email` VARCHAR(100) DEFAULT NULL,
          `delivery_address` TEXT NOT NULL,
          `delivery_area` VARCHAR(100) DEFAULT 'SMCHS',
          `order_notes` TEXT DEFAULT NULL,
          `subtotal` DECIMAL(10,2) NOT NULL,
          `delivery_fee` DECIMAL(10,2) DEFAULT 150.00,
          `total_amount` DECIMAL(10,2) NOT NULL,
          `payment_method` VARCHAR(30) DEFAULT 'Cash on Delivery (COD)',
          `status` ENUM('pending', 'confirmed', 'preparing', 'out_for_delivery', 'delivered', 'cancelled') DEFAULT 'pending',
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // 8. Ensure 'order_items' table exists
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `order_items` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `order_id` INT NOT NULL,
          `dish_id` INT DEFAULT NULL,
          `dish_name` VARCHAR(150) NOT NULL,
          `price` DECIMAL(10,2) NOT NULL,
          `quantity` INT NOT NULL,
          `total_price` DECIMAL(10,2) NOT NULL,
          FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // 9. Ensure 'restaurant_tables' table exists
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `restaurant_tables` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `table_number` VARCHAR(50) NOT NULL UNIQUE,
          `capacity` INT NOT NULL,
          `seating_area` VARCHAR(50) DEFAULT 'Indoor Dining',
          `is_active` TINYINT(1) DEFAULT 1,
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // 10. Ensure 'reservations' table exists
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `reservations` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `user_id` INT DEFAULT NULL,
          `booking_reference` VARCHAR(30) NOT NULL UNIQUE,
          `table_id` INT DEFAULT NULL,
          `customer_name` VARCHAR(100) NOT NULL,
          `customer_phone` VARCHAR(30) NOT NULL,
          `customer_email` VARCHAR(100) DEFAULT NULL,
          `reservation_date` DATE NOT NULL,
          `reservation_time` VARCHAR(20) NOT NULL,
          `guest_count` INT NOT NULL,
          `seating_preference` VARCHAR(50) DEFAULT 'Any',
          `special_request` TEXT DEFAULT NULL,
          `status` ENUM('pending', 'confirmed', 'completed', 'cancelled', 'rejected', 'no_show') DEFAULT 'pending',
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          FOREIGN KEY (`table_id`) REFERENCES `restaurant_tables`(`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // 11. Ensure 'order_reviews' table exists for customer feedback
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `order_reviews` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `order_id` INT NOT NULL,
          `user_id` INT DEFAULT NULL,
          `customer_name` VARCHAR(100) NOT NULL,
          `rating` INT NOT NULL DEFAULT 5,
          `food_rating` INT DEFAULT 5,
          `delivery_rating` INT DEFAULT 5,
          `feedback_tags` VARCHAR(255) DEFAULT NULL,
          `comment` TEXT DEFAULT NULL,
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // 12. Ensure 'beverage_studio_items' table exists for live drink studio management
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `beverage_studio_items` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `category` ENUM('coffee', 'smoothie', 'juice', 'tea') NOT NULL DEFAULT 'coffee',
          `name` VARCHAR(150) NOT NULL,
          `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
          `image_url` VARCHAR(255) NOT NULL,
          `description` TEXT DEFAULT NULL,
          `is_active` TINYINT(1) DEFAULT 1,
          `display_order` INT DEFAULT 0,
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // Safe alterations for existing tables
    try { $pdo->exec("ALTER TABLE `orders` ADD COLUMN `user_id` INT DEFAULT NULL AFTER `id`"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE `orders` ADD COLUMN `payment_status` ENUM('unpaid','pending_verification','paid','refund_pending','refunded') DEFAULT 'unpaid' AFTER `payment_method`"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE `orders` ADD COLUMN `payment_reference` VARCHAR(120) DEFAULT NULL AFTER `payment_status`"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE `reservations` ADD COLUMN `user_id` INT DEFAULT NULL AFTER `id`"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE `order_items` ADD COLUMN `image_url` VARCHAR(255) DEFAULT NULL AFTER `dish_name`"); } catch (Exception $e) {}

    // Auto-seed default beverage studio items if none exist
    $bev_count = $pdo->query("SELECT COUNT(*) FROM beverage_studio_items")->fetchColumn();
    if ($bev_count == 0) {
        $pdo->exec("
            INSERT INTO `beverage_studio_items` (`category`, `name`, `price`, `image_url`, `description`, `is_active`) VALUES
            ('coffee', 'Caramel Macchiato', 380, 'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?auto=format&fit=crop&w=400&q=80', 'Rich espresso with vanilla & thick caramel', 1),
            ('coffee', 'Spanish Iced Latte', 390, 'https://images.unsplash.com/photo-1517701550927-30cf4ba1dba5?auto=format&fit=crop&w=400&q=80', 'Velvety espresso with sweetened condensed milk', 1),
            ('coffee', 'Classic Cappuccino', 340, 'https://images.unsplash.com/photo-1572442388796-11668a67e53d?auto=format&fit=crop&w=400&q=80', 'Bold espresso topped with dense micro-foam', 1),
            ('coffee', 'Cafe Mocha Supreme', 390, 'https://images.unsplash.com/photo-1534778101976-62847782c213?auto=format&fit=crop&w=400&q=80', 'Dark Belgian cocoa blended with double espresso', 1),
            ('coffee', 'Vanilla Bean Latte', 360, 'https://images.unsplash.com/photo-1541167760496-1628856ab772?auto=format&fit=crop&w=400&q=80', 'Smooth espresso with pure vanilla infusion', 1),
            ('coffee', 'Americano on Ice', 290, 'https://images.unsplash.com/photo-1551030173-122aabc4489c?auto=format&fit=crop&w=400&q=80', 'Crisp iced double espresso with pure spring water', 1),

            ('smoothie', 'Mango Tango Sunshine', 360, 'https://images.unsplash.com/photo-1546173159-315724a31696?auto=format&fit=crop&w=400&q=80', 'Sindhri mangoes blended with chilled Greek yogurt', 1),
            ('smoothie', 'Wild Berry Fusion', 390, 'https://images.unsplash.com/photo-1553530666-ba11a7da3888?auto=format&fit=crop&w=400&q=80', 'Blueberries, strawberries & raspberries with honey', 1),
            ('smoothie', 'Belgian Choco Shake', 380, 'https://images.unsplash.com/photo-1572490122747-3968b75cc699?auto=format&fit=crop&w=400&q=80', 'Rich Belgian fudge blended with premium ice cream', 1),
            ('smoothie', 'PB Banana Protein', 420, 'https://images.unsplash.com/photo-1553530666-ba11a7da3888?auto=format&fit=crop&w=400&q=80', 'Organic peanut butter, banana & whey protein boost', 1),
            ('smoothie', 'Strawberry Bliss', 350, 'https://images.unsplash.com/photo-1546173159-315724a31696?auto=format&fit=crop&w=400&q=80', 'Fresh strawberries blended with sweet vanilla cream', 1),

            ('juice', 'Fresh Mint Lemonade', 260, 'https://images.unsplash.com/photo-1513558161293-cdaf765ed2fd?auto=format&fit=crop&w=400&q=80', 'Crushed farm mint, fresh lemon & sparkling soda', 1),
            ('juice', 'Valencia Orange Juice', 320, 'https://images.unsplash.com/photo-1613478223719-2ab802602423?auto=format&fit=crop&w=400&q=80', '100% freshly cold-pressed sweet Valencia oranges', 1),
            ('juice', 'Blue Ocean Sparkler', 340, 'https://images.unsplash.com/photo-1536935338788-846bb9981813?auto=format&fit=crop&w=400&q=80', 'Curacao citrus essence with Sprite & fresh lime', 1),
            ('juice', 'Watermelon Ginger Zest', 280, 'https://images.unsplash.com/photo-1589733955941-5eeaf752f6dd?auto=format&fit=crop&w=400&q=80', 'Fresh red watermelon with hint of fiery ginger', 1),
            ('juice', 'Passion Fruit Refresher', 350, 'https://images.unsplash.com/photo-1513558161293-cdaf765ed2fd?auto=format&fit=crop&w=400&q=80', 'Tropical passion fruit pulp with bubbly lemonade', 1),

            ('tea', 'Royal Kashmiri Pink Chai', 280, 'https://images.unsplash.com/photo-1576092768241-dec231879fc3?auto=format&fit=crop&w=400&q=80', 'Slow brewed green tea with milk, pistachios & almonds', 1),
            ('tea', 'Karak Doodh Patti', 160, 'https://images.unsplash.com/photo-1561336313-0bd5e0b27ec8?auto=format&fit=crop&w=400&q=80', 'Thick evaporated milk simmered with bold black tea', 1),
            ('tea', 'Cardamom Elaichi Chai', 180, 'https://images.unsplash.com/photo-1561336313-0bd5e0b27ec8?auto=format&fit=crop&w=400&q=80', 'Fragrant green cardamom crushed into creamy milk tea', 1),
            ('tea', 'Moroccan Mint Green Tea', 240, 'https://images.unsplash.com/photo-1576092768241-dec231879fc3?auto=format&fit=crop&w=400&q=80', 'Pure gunpowder green tea steeped with fresh spearmint', 1),
            ('tea', 'Spiced Masala Chai', 190, 'https://images.unsplash.com/photo-1561336313-0bd5e0b27ec8?auto=format&fit=crop&w=400&q=80', 'Cinnamon, clove, ginger & black pepper spiced tea', 1);
        ");
    }

    // Safe alterations for existing tables
    try { $pdo->exec("ALTER TABLE `orders` ADD COLUMN `user_id` INT DEFAULT NULL AFTER `id`"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE `orders` ADD COLUMN `payment_status` ENUM('unpaid','pending_verification','paid','refund_pending','refunded') DEFAULT 'unpaid' AFTER `payment_method`"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE `orders` ADD COLUMN `payment_reference` VARCHAR(120) DEFAULT NULL AFTER `payment_status`"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE `reservations` ADD COLUMN `user_id` INT DEFAULT NULL AFTER `id`"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE `order_items` ADD COLUMN `image_url` VARCHAR(255) DEFAULT NULL AFTER `dish_name`"); } catch (Exception $e) {}
    // Loyalty points columns
    try { $pdo->exec("ALTER TABLE `users` ADD COLUMN `loyalty_points` INT DEFAULT 0 AFTER `password`"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE `orders` ADD COLUMN `points_earned` INT DEFAULT 0 AFTER `payment_reference`"); } catch (Exception $e) {}

    // 15. Ensure 'deals' table exists for Deal of the Day
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `deals` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `title` VARCHAR(150) NOT NULL,
          `subtitle` VARCHAR(255) DEFAULT NULL,
          `description` TEXT DEFAULT NULL,
          `original_price` DECIMAL(10,2) NOT NULL DEFAULT 0,
          `deal_price` DECIMAL(10,2) NOT NULL DEFAULT 0,
          `badge_text` VARCHAR(60) DEFAULT 'Deal of the Day',
          `image_url` VARCHAR(255) NOT NULL,
          `bg_color` VARCHAR(30) DEFAULT '#941a1a',
          `accent_color` VARCHAR(30) DEFAULT '#fbbf24',
          `is_active` TINYINT(1) DEFAULT 1,
          `display_order` INT DEFAULT 0,
          `valid_until` DATETIME DEFAULT NULL,
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    // Fix if old DATE type column exists
    try { $pdo->exec("ALTER TABLE `deals` MODIFY COLUMN `valid_until` DATETIME DEFAULT NULL"); } catch (Exception $e) {}

    // Seed 2 sample deals if none exist
    $deal_count = $pdo->query("SELECT COUNT(*) FROM deals")->fetchColumn();
    if ($deal_count == 0) {
        $pdo->exec("
            INSERT INTO `deals` (`title`, `subtitle`, `description`, `original_price`, `deal_price`, `badge_text`, `image_url`, `bg_color`, `accent_color`, `is_active`, `display_order`) VALUES
            ('Zinger Burger + Fries Combo', 'Crispy, Juicy & Loaded!', 'Our signature Zinger Burger with crispy seasoned fries and a chilled Coca-Cola. The ultimate hunger buster!', 950, 650, '🔥 32% OFF', 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=800&q=80', '#7f1d1d', '#fbbf24', 1, 1),
            ('BBQ Platter for Two', 'Smoky Grilled Perfection', 'Seekh kebabs, malai boti, reshmi platter with naan and raita. Perfect for sharing with someone special.', 2200, 1499, '⭐ Best Value', 'https://images.unsplash.com/photo-1555939594-58d7cb561ad1?auto=format&fit=crop&w=800&q=80', '#1c1917', '#f97316', 1, 2)
        ");
    }

    // Auto-seed default restaurant tables if none exist
    $table_count = $pdo->query("SELECT COUNT(*) FROM restaurant_tables")->fetchColumn();
    if ($table_count == 0) {
        $pdo->exec("
            INSERT INTO `restaurant_tables` (`table_number`, `capacity`, `seating_area`) VALUES
            ('Table 01 - Cozy Couple Corner', 2, 'Indoor Dining'),
            ('Table 02 - Window View', 2, 'Indoor Dining'),
            ('Table 03 - Family Standard', 4, 'Indoor Dining'),
            ('Table 04 - Family Standard', 4, 'Indoor Dining'),
            ('Table 05 - Outdoor Garden', 4, 'Outdoor Terrace'),
            ('Table 06 - Large Family Feast', 6, 'Family Lounge'),
            ('Table 07 - Executive Round Table', 8, 'VIP Lounge'),
            ('Table 08 - Grand Celebration Table', 12, 'VIP Lounge');
        ");
    }

    // 13. Ensure 'ai_chat_logs' table exists for ZOVIO AI Analytics & History
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `ai_chat_logs` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `session_id` VARCHAR(100) NOT NULL,
          `user_id` INT DEFAULT NULL,
          `query_type` VARCHAR(40) NOT NULL DEFAULT 'chat',
          `user_message` TEXT DEFAULT NULL,
          `detected_mood` VARCHAR(80) DEFAULT NULL,
          `budget_max` DECIMAL(10,2) DEFAULT NULL,
          `meal_timing` VARCHAR(50) DEFAULT NULL,
          `preferred_category` VARCHAR(80) DEFAULT NULL,
          `preferences_json` TEXT DEFAULT NULL,
          `recommended_dish_ids` VARCHAR(255) DEFAULT NULL,
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // 14. Ensure 'password_resets' table exists for customer password recovery
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `password_resets` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `email` VARCHAR(100) NOT NULL,
          `token_hash` VARCHAR(64) NOT NULL,
          `expires_at` DATETIME NOT NULL,
          `used` TINYINT(1) DEFAULT 0,
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // Auto-seed sample verified reviews if fewer than 3 exist
    $rev_count = $pdo->query("SELECT COUNT(*) FROM order_reviews")->fetchColumn();
    if ($rev_count < 3) {
        $first_order_id = $pdo->query("SELECT id FROM orders LIMIT 1")->fetchColumn();
        if ($first_order_id) {
            $pdo->exec("
                INSERT INTO `order_reviews` (`order_id`, `customer_name`, `rating`, `food_rating`, `delivery_rating`, `feedback_tags`, `comment`) VALUES
                ($first_order_id, 'Hamza Tariq', 5, 5, 5, 'Hot & Fresh, Delicious Taste, Fast Delivery', 'The Artisan Macchiato and Gourmet Burger are out of this world! Super fast delivery to SMCHS.'),
                ($first_order_id, 'Ayesha Khan', 5, 5, 5, 'Delicious Taste, Generous Portion, Value for Money', 'Loved making my own drink in the Live Beverage Studio. Zero waiting time and tastes incredible!'),
                ($first_order_id, 'Bilal Ahmed', 5, 5, 4, 'Hot & Fresh, Delicious Taste', 'Best food in Karachi! Crispy fries and signature garlic dip were superb.')
            ");
        }
    }

} catch (PDOException $e) {
    die('<div style="font-family: sans-serif; padding: 20px; background: #fee; border: 1px solid #f99; border-radius: 8px; margin: 20px auto; max-width: 600px;">
        <h3 style="color: #c00; margin-top: 0;">MySQL Connection Error</h3>
        <p>Could not connect to MySQL server.</p>
        <p><strong>Reason:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>
        <hr style="border: none; border-top: 1px solid #fbb;">
        <p style="margin-bottom: 0; font-size: 14px; color: #555;">Please verify your username and password in <code>config/db.php</code>.</p>
    </div>');
}
