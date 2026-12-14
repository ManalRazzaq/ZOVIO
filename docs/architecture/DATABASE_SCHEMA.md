# ZOVIO Actual MySQL Database Schema (`restaurant_db`)

All tables are defined and auto-created via `CREATE TABLE IF NOT EXISTS` in `config/db.php` (`InnoDB`, `utf8mb4`).

## 1. Tables Overview (11 Tables)

### `admins`
- `id` `INT AUTO_INCREMENT PRIMARY KEY`
- `username` `VARCHAR(50) NOT NULL UNIQUE`
- `email` `VARCHAR(100) NOT NULL UNIQUE`
- `password` `VARCHAR(255) NOT NULL` (bcrypt)
- `created_at` `TIMESTAMP DEFAULT CURRENT_TIMESTAMP`
- **Auto-seed:** `ZovioAdmin` / `admin@zovio.com` / `Admin@123` if table count is 0.

### `users`
- `id` `INT AUTO_INCREMENT PRIMARY KEY`
- `name` `VARCHAR(100) NOT NULL`
- `email` `VARCHAR(100) NOT NULL UNIQUE`
- `phone` `VARCHAR(30) NOT NULL`
- `password` `VARCHAR(255) NOT NULL` (bcrypt)
- `created_at` `TIMESTAMP DEFAULT CURRENT_TIMESTAMP`

### `categories`
- `id` `INT AUTO_INCREMENT PRIMARY KEY`
- `name` `VARCHAR(100) NOT NULL`
- `slug` `VARCHAR(100) NOT NULL UNIQUE`
- `image_url` `VARCHAR(255) NOT NULL`
- `subtitle` `VARCHAR(255) DEFAULT NULL`
- `display_order` `INT DEFAULT 0`
- `is_active` `TINYINT(1) DEFAULT 1`
- `created_at` `TIMESTAMP DEFAULT CURRENT_TIMESTAMP`

### `dishes`
- `id` `INT AUTO_INCREMENT PRIMARY KEY`
- `category_id` `INT NOT NULL` -> `FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE`
- `name` `VARCHAR(150) NOT NULL`
- `description` `TEXT DEFAULT NULL`
- `price` `DECIMAL(10,2) NOT NULL`
- `old_price` `DECIMAL(10,2) DEFAULT NULL`
- `image_url` `VARCHAR(255) DEFAULT NULL`
- `tag` `VARCHAR(50) DEFAULT NULL`
- `is_popular` `TINYINT(1) DEFAULT 0`
- `is_available` `TINYINT(1) DEFAULT 1`
- `created_at` `TIMESTAMP DEFAULT CURRENT_TIMESTAMP`

### `orders`
- `id` `INT AUTO_INCREMENT PRIMARY KEY`
- `user_id` `INT DEFAULT NULL`
- `order_number` `VARCHAR(30) NOT NULL UNIQUE`
- `customer_name` `VARCHAR(100) NOT NULL`
- `customer_phone` `VARCHAR(30) NOT NULL`
- `customer_email` `VARCHAR(100) DEFAULT NULL`
- `delivery_address` `TEXT NOT NULL`
- `delivery_area` `VARCHAR(100) DEFAULT 'SMCHS'`
- `order_notes` `TEXT DEFAULT NULL`
- `subtotal` `DECIMAL(10,2) NOT NULL`
- `delivery_fee` `DECIMAL(10,2) DEFAULT 150.00`
- `total_amount` `DECIMAL(10,2) NOT NULL`
- `payment_method` `VARCHAR(30) DEFAULT 'Cash on Delivery (COD)'`
- `status` `ENUM('pending', 'confirmed', 'preparing', 'out_for_delivery', 'delivered', 'cancelled') DEFAULT 'pending'`
- `created_at` `TIMESTAMP DEFAULT CURRENT_TIMESTAMP`

### `order_items`
- `id` `INT AUTO_INCREMENT PRIMARY KEY`
- `order_id` `INT NOT NULL` -> `FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE`
- `dish_id` `INT DEFAULT NULL`
- `dish_name` `VARCHAR(150) NOT NULL`
- `image_url` `VARCHAR(255) DEFAULT NULL` (added via `ALTER TABLE` block in `config/db.php`)
- `price` `DECIMAL(10,2) NOT NULL`
- `quantity` `INT NOT NULL`
- `total_price` `DECIMAL(10,2) NOT NULL`

### `restaurant_tables`
- `id` `INT AUTO_INCREMENT PRIMARY KEY`
- `table_number` `VARCHAR(50) NOT NULL UNIQUE`
- `capacity` `INT NOT NULL`
- `seating_area` `VARCHAR(50) DEFAULT 'Indoor Dining'`
- `is_active` `TINYINT(1) DEFAULT 1`
- `created_at` `TIMESTAMP DEFAULT CURRENT_TIMESTAMP`
- **Auto-seed:** 8 default tables (`Table 01` through `Table 08`, capacities 2–12).

### `reservations`
- `id` `INT AUTO_INCREMENT PRIMARY KEY`
- `user_id` `INT DEFAULT NULL`
- `booking_reference` `VARCHAR(30) NOT NULL UNIQUE`
- `table_id` `INT DEFAULT NULL` -> `FOREIGN KEY (table_id) REFERENCES restaurant_tables(id) ON DELETE SET NULL`
- `customer_name` `VARCHAR(100) NOT NULL`
- `customer_phone` `VARCHAR(30) NOT NULL`
- `customer_email` `VARCHAR(100) DEFAULT NULL`
- `reservation_date` `DATE NOT NULL`
- `reservation_time` `VARCHAR(20) NOT NULL`
- `guest_count` `INT NOT NULL`
- `seating_preference` `VARCHAR(50) DEFAULT 'Any'`
- `special_request` `TEXT DEFAULT NULL`
- `status` `ENUM('pending', 'confirmed', 'completed', 'cancelled', 'rejected', 'no_show') DEFAULT 'pending'`
- `created_at` `TIMESTAMP DEFAULT CURRENT_TIMESTAMP`

### `order_reviews`
- `id` `INT AUTO_INCREMENT PRIMARY KEY`
- `order_id` `INT NOT NULL` -> `FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE`
- `user_id` `INT DEFAULT NULL`
- `customer_name` `VARCHAR(100) NOT NULL`
- `rating` `INT NOT NULL DEFAULT 5`
- `food_rating` `INT DEFAULT 5`
- `delivery_rating` `INT DEFAULT 5`
- `feedback_tags` `VARCHAR(255) DEFAULT NULL`
- `comment` `TEXT DEFAULT NULL`
- `created_at` `TIMESTAMP DEFAULT CURRENT_TIMESTAMP`
- **Auto-seed:** 3 sample reviews if count `< 3` and at least one order exists in `orders`.

### `beverage_studio_items`
- `id` `INT AUTO_INCREMENT PRIMARY KEY`
- `category` `ENUM('coffee', 'smoothie', 'juice', 'tea') NOT NULL DEFAULT 'coffee'`
- `name` `VARCHAR(150) NOT NULL`
- `price` `DECIMAL(10,2) NOT NULL DEFAULT 0.00`
- `image_url` `VARCHAR(255) NOT NULL`
- `description` `TEXT DEFAULT NULL`
- `is_active` `TINYINT(1) DEFAULT 1`
- `display_order` `INT DEFAULT 0`
- `created_at` `TIMESTAMP DEFAULT CURRENT_TIMESTAMP`
- **Auto-seed:** 21 items across `coffee` (6), `smoothie` (5), `juice` (5), and `tea` (5).

### `ai_chat_logs`
- `id` `INT AUTO_INCREMENT PRIMARY KEY`
- `session_id` `VARCHAR(100) NOT NULL`
- `user_id` `INT DEFAULT NULL`
- `query_type` `VARCHAR(40) NOT NULL DEFAULT 'chat'`
- `user_message` `TEXT DEFAULT NULL`
- `detected_mood` `VARCHAR(80) DEFAULT NULL`
- `budget_max` `DECIMAL(10,2) DEFAULT NULL`
- `meal_timing` `VARCHAR(50) DEFAULT NULL`
- `preferred_category` `VARCHAR(80) DEFAULT NULL`
- `preferences_json` `TEXT DEFAULT NULL`
- `recommended_dish_ids` `VARCHAR(255) DEFAULT NULL`
- `created_at` `TIMESTAMP DEFAULT CURRENT_TIMESTAMP`
