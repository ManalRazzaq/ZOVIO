<?php
// api/zovio-ai.php - ZOVIO AI Smart Food Recommendation Engine
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';

$raw_input = file_get_contents('php://input');
$input = json_decode($raw_input, true);
if (!is_array($input)) {
    $input = $_POST;
}

$action = trim($input['action'] ?? 'chat');

// Determine current meal timing based on client local hour or server time
$local_hour = isset($input['local_hour']) ? (int)$input['local_hour'] : (int)date('G');
function detectMealTimingByHour($hour) {
    if ($hour >= 5 && $hour < 11) return 'Breakfast';
    if ($hour >= 11 && $hour < 16) return 'Lunch';
    if ($hour >= 16 && $hour < 19) return 'Evening Snack';
    if ($hour >= 19 && $hour < 23) return 'Dinner';
    return 'Late Night';
}
$auto_timing = detectMealTimingByHour($local_hour);

/**
 * Fetch strictly available menu items from MySQL (`dishes` + active `categories`, plus active `beverage_studio_items`)
 */
function fetchMenuCatalog(PDO $pdo) {
    $catalog = [];

    // 1. Main food menu from `dishes`
    $stmt = $pdo->query("
        SELECT d.id, d.name, d.description, d.price, d.old_price, d.image_url, d.tag, d.is_popular, d.is_available,
               c.id AS category_id, c.name AS category_name, c.slug AS category_slug
        FROM dishes d
        INNER JOIN categories c ON d.category_id = c.id
        WHERE d.is_available = 1 AND c.is_active = 1
        ORDER BY d.is_popular DESC, d.price ASC
    ");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $text_blob = strtolower($row['name'] . ' ' . ($row['description'] ?? '') . ' ' . $row['category_name'] . ' ' . ($row['tag'] ?? ''));
        $role = inferDishRole($row['name'], $row['category_name']);
        $catalog[] = [
            'id'            => (int)$row['id'],
            'cart_id'       => (int)$row['id'],
            'source'        => 'dish',
            'name'          => $row['name'],
            'description'   => $row['description'] ?: 'Freshly prepared at ZOVIO with authentic ingredients.',
            'price'         => (float)$row['price'],
            'old_price'     => $row['old_price'] ? (float)$row['old_price'] : null,
            'image_url'     => $row['image_url'] ?: 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=400&q=80',
            'tag'           => $row['tag'],
            'is_popular'    => (int)$row['is_popular'],
            'is_available'  => 1,
            'category_name' => $row['category_name'],
            'role'          => $role,
            'text_blob'     => $text_blob,
        ];
    }

    // 2. Active Beverage Studio drinks (for Drinks / Coffee / Tea / Dessert Shakes / Combos)
    try {
        $bev_stmt = $pdo->query("
            SELECT id, category, name, price, image_url, description
            FROM beverage_studio_items
            WHERE is_active = 1
            ORDER BY price ASC
        ");
        $cat_labels = [
            'coffee'   => 'Coffee & Drinks',
            'smoothie' => 'Smoothies & Shakes',
            'juice'    => 'Fresh Drinks',
            'tea'      => 'Chai & Tea',
        ];
        foreach ($bev_stmt->fetchAll(PDO::FETCH_ASSOC) as $bev) {
            $cat_label = $cat_labels[$bev['category']] ?? 'Drinks';
            $text_blob = strtolower($bev['name'] . ' ' . ($bev['description'] ?? '') . ' ' . $bev['category'] . ' drinks beverage');
            $role = ($bev['category'] === 'smoothie') ? 'dessert_or_drink' : 'drink';
            $catalog[] = [
                'id'            => 'bev_' . (int)$bev['id'],
                'cart_id'       => 'custom_bev_' . (int)$bev['id'],
                'source'        => 'beverage',
                'name'          => $bev['name'],
                'description'   => $bev['description'] ?: 'Freshly crafted in ZOVIO Live Beverage Studio.',
                'price'         => (float)$bev['price'],
                'old_price'     => null,
                'image_url'     => $bev['image_url'],
                'tag'           => 'Live Studio',
                'is_popular'    => 0,
                'is_available'  => 1,
                'category_name' => $cat_label,
                'role'          => $role,
                'text_blob'     => $text_blob,
            ];
        }
    } catch (Exception $e) {
        // Beverage table optional
    }

    return $catalog;
}

/**
 * Determine course role (main, side, drink, dessert) based on dish name & category
 */
function inferDishRole($name, $category) {
    $name_l = strtolower($name);
    $cat_l  = strtolower($category);
    $combined = $name_l . ' ' . $cat_l;

    if (preg_match('/(juice|lemonade|coffee|latte|cappuccino|chai|tea|coke|pepsi|sprite|drink|sparkler|colada|mojito|beverage)/i', $name_l) ||
        preg_match('/^(drinks|beverages|coffee|tea)$/i', trim($cat_l))) {
        return 'drink';
    }
    if (preg_match('/(cake|lava|ice cream|brownie|dessert|gulab|kheer|chocolate shake|smoothie|shake)/i', $name_l) ||
        strpos($cat_l, 'dessert') !== false) {
        return 'dessert';
    }
    if (preg_match('/(fries|nachos|wings|prawns|nuggets|dip|garlic bread|soup|salad|starter)/i', $name_l)) {
        return 'side';
    }
    return 'main';
}

/**
 * Parse natural language query & update conversation context
 */
function parseNaturalLanguage($message, $prev_context, $auto_timing) {
    $msg = strtolower(trim($message));
    $ctx = $prev_context ?: [
        'mood'            => '',
        'budget_min'      => 0,
        'budget_max'      => 0,
        'meal_timing'     => $auto_timing,
        'category'        => '',
        'diet'            => 'any',
        'spice'           => 'any',
        'avoid'           => [],
        'meal_size'       => 'any',
        'order_style'     => 'single',
        'sweet_craving'   => false,
        'is_followup'     => false,
        'exclude_ids'     => [],
    ];

    $ctx['is_followup'] = false;

    // Follow-up: Cheaper options
    if (preg_match('/(cheaper|budget friendly|less expensive|affordable|low budget|sasta|kam price|under budget|lower price)/i', $msg)) {
        $ctx['is_followup'] = true;
        if (!empty($ctx['last_min_price']) && $ctx['last_min_price'] > 250) {
            $ctx['budget_max'] = max(250, round($ctx['last_min_price'] * 0.9));
        } elseif (!empty($ctx['budget_max']) && $ctx['budget_max'] > 350) {
            $ctx['budget_max'] = max(300, round($ctx['budget_max'] * 0.65));
        } else {
            $ctx['budget_max'] = 500;
        }
    }

    // Follow-up: Increase budget
    if (preg_match('/(increase.*budget|higher budget|more budget|bigger budget|more expensive|premium|upgrade)/i', $msg)) {
        $ctx['is_followup'] = true;
        $ctx['budget_max'] = !empty($ctx['budget_max']) ? ($ctx['budget_max'] + 600) : 2500;
    }

    // Follow-up: Anything similar / more options / else
    if (preg_match('/(similar|anything else|more options|other options|another|different|next)/i', $msg)) {
        $ctx['is_followup'] = true;
        if (!empty($ctx['last_ids'])) {
            $ctx['exclude_ids'] = array_unique(array_merge($ctx['exclude_ids'] ?? [], $ctx['last_ids']));
        }
    }

    // Extract explicit numeric budget from text (e.g. "Rs. 1000", "under 600", "budget 1500", "have 800")
    if (preg_match('/(?:rs\.?|pkr|under|below|within|budget|have|for|max)\s*[:\-]?\s*(\d{3,5})/i', $msg, $m)) {
        $ctx['budget_max'] = (float)$m[1];
    } elseif (preg_match('/\b(\d{3,5})\s*(?:rs|pkr|rupees|only)?\b/i', $msg, $m)) {
        $val = (float)$m[1];
        if ($val >= 150 && $val <= 25000) {
            $ctx['budget_max'] = $val;
        }
    }

    // Mood detection
    $mood_map = [
        'tired'       => '/\b(tired|exhausted|sleepy|drained|fatigue|thaka)\b/i',
        'stressed'    => '/\b(stressed|stress|anxious|tense|overwhelmed|tension)\b/i',
        'sad'         => '/\b(sad|down|upset|low|mood off|depressed|lonely)\b/i',
        'happy'       => '/\b(happy|good mood|great|cheerful|khush)\b/i',
        'excited'     => '/\b(excited|hyped|energetic|pumped)\b/i',
        'celebrating' => '/\b(celebrat|party|birthday|treat|anniversary|friends|family feast)\b/i',
        'hungry'      => '/\b(hungry|starving|famished|bhook|craving|crave)\b/i',
    ];
    foreach ($mood_map as $mood_name => $regex) {
        if (preg_match($regex, $msg)) {
            $ctx['mood'] = $mood_name;
            break;
        }
    }

    // Timing detection
    if (preg_match('/\b(breakfast|morning|nashta)\b/i', $msg)) $ctx['meal_timing'] = 'Breakfast';
    elseif (preg_match('/\b(lunch|afternoon|dopehar)\b/i', $msg)) $ctx['meal_timing'] = 'Lunch';
    elseif (preg_match('/\b(snack|evening|tea time|sham)\b/i', $msg)) $ctx['meal_timing'] = 'Evening Snack';
    elseif (preg_match('/\b(dinner|tonight|raat|night meal)\b/i', $msg)) $ctx['meal_timing'] = 'Dinner';
    elseif (preg_match('/\b(late night|midnight)\b/i', $msg)) $ctx['meal_timing'] = 'Late Night';

    // Category / Craving detection
    $cat_keywords = [
        'Burgers'    => '/\b(burger|zinger|patty|smash)\b/i',
        'Sandwiches' => '/\b(sandwich|club|sub|panini)\b/i',
        'Pizza'      => '/\b(pizza|slice|pepperoni|fajita)\b/i',
        'BBQ'        => '/\b(bbq|tikka|kebab|grill|malai boti|charcoal)\b/i',
        'Desi'       => '/\b(desi|biryani|karahi|nihari|pulao|handi)\b/i',
        'Chinese'    => '/\b(chinese|chowmein|fried rice|manchurian|korean|honey garlic)\b/i',
        'Fast Food'  => '/\b(fast food|crispy|fried chicken|wings|nuggets|deal)\b/i',
        'Appetizers' => '/\b(appetizer|starter|nachos|prawns|fries|snack)\b/i',
        'Drinks'     => '/\b(drink|coffee|latte|cappuccino|tea|chai|juice|lemonade|smoothie|shake|beverage)\b/i',
        'Desserts'   => '/\b(dessert|sweet|cake|lava|chocolate|ice cream|meetha|shake)\b/i',
    ];
    foreach ($cat_keywords as $cat_label => $regex) {
        if (preg_match($regex, $msg)) {
            $ctx['category'] = $cat_label;
            break;
        }
    }

    // Sweet craving
    if (preg_match('/\b(sweet|dessert|meetha|chocolate|cake|shake)\b/i', $msg)) {
        $ctx['sweet_craving'] = true;
    }

    // Spice preference
    if (preg_match('/\b(spicy|hot|fiery|teekha|peri|dynamite|masala|chili)\b/i', $msg)) {
        $ctx['spice'] = 'spicy';
    } elseif (preg_match('/\b(mild|non[- ]?spicy|plain|no spice|less spicy)\b/i', $msg)) {
        $ctx['spice'] = 'mild';
    }

    // Vegetarian
    if (preg_match('/\b(veg|vegetarian|meatless|no meat)\b/i', $msg)) {
        $ctx['diet'] = 'veg';
    }

    // Meal size
    if (preg_match('/\b(light|small|snack|quick bite)\b/i', $msg)) {
        $ctx['meal_size'] = 'light';
    } elseif (preg_match('/\b(full|heavy|feast|filling|big meal)\b/i', $msg)) {
        $ctx['meal_size'] = 'full';
    }

    // Combo / Complete meal detection
    if (preg_match('/\b(complete meal|combo|full meal|complete dinner|complete lunch|meal plan|meal under|course)\b/i', $msg)) {
        $ctx['order_style'] = 'combo';
    }

    // Surprise me
    if (preg_match('/\b(surprise|random|anything|whatever|you pick|you choose)\b/i', $msg)) {
        $ctx['surprise'] = true;
    }

    // Avoid ingredients ("no prawns", "without cheese", "avoid seafood")
    if (preg_match('/(?:avoid|no|without)\s+([a-zA-Z\s,]+?)(?:\.|,|and|$)/i', $msg, $am)) {
        $words = preg_split('/[\s,]+/', trim($am[1]));
        $ctx['avoid'] = array_values(array_filter($words, function($w) { return strlen($w) >= 3; }));
    }

    return $ctx;
}

/**
 * Filter & Score dishes against context
 */
function scoreAndRankDishes($catalog, $ctx) {
    $budget_max = (float)($ctx['budget_max'] ?? 0);
    $budget_min = (float)($ctx['budget_min'] ?? 0);
    $avoid = array_map('strtolower', $ctx['avoid'] ?? []);
    $exclude_ids = $ctx['exclude_ids'] ?? [];
    $category_pref = strtolower($ctx['category'] ?? '');
    $mood = strtolower($ctx['mood'] ?? '');
    $timing = strtolower($ctx['meal_timing'] ?? '');
    $spice = strtolower($ctx['spice'] ?? 'any');
    $diet = strtolower($ctx['diet'] ?? 'any');
    $meal_size = strtolower($ctx['meal_size'] ?? 'any');
    $sweet_craving = !empty($ctx['sweet_craving']);

    // Check if user specifically asked for drinks/coffee/tea
    $wants_drinks_explicitly = in_array($category_pref, ['drinks', 'coffee', 'tea', 'juices', 'smoothies']);

    $candidates = [];
    foreach ($catalog as $item) {
        // Avoid ingredients check
        $skip = false;
        foreach ($avoid as $av) {
            if ($av !== '' && strpos($item['text_blob'], $av) !== false) {
                $skip = true;
                break;
            }
        }
        if ($skip) continue;

        // Avoid repeating exact same IDs on "anything similar" unless catalog is small
        if (!empty($exclude_ids) && in_array($item['id'], $exclude_ids)) {
            continue;
        }

        // Only include beverage studio items heavily if drinks/sweet/snack/breakfast/combo requested, otherwise keep food first
        if ($item['source'] === 'beverage' && !$wants_drinks_explicitly && !$sweet_craving && $meal_size !== 'light' && $timing !== 'breakfast' && $timing !== 'evening snack') {
            // Keep available but give lower base rank than solid food meals unless budget is very low
            if ($budget_max <= 0 || $budget_max > 400) {
                // small negative bias for standalone drinks when user asks for general food
            }
        }

        $score = 10;
        $reasons = [];

        // Budget scoring
        if ($budget_max > 0) {
            if ($item['price'] <= $budget_max && ($budget_min <= 0 || $item['price'] >= $budget_min * 0.7)) {
                $score += 35;
                $reasons[] = "Fits comfortably within your Rs. " . number_format($budget_max, 0) . " budget";
            } elseif ($item['price'] <= $budget_max) {
                $score += 25;
                $reasons[] = "Affordable pick under Rs. " . number_format($budget_max, 0);
            } else {
                // Over budget - penalize strongly
                $score -= 60;
            }
        }

        // Category matching
        if (!empty($category_pref) && $category_pref !== 'surprise me') {
            $cat_match_map = [
                'burgers'    => ['burger', 'zinger', 'smash'],
                'sandwiches' => ['sandwich', 'club', 'sub'],
                'pizza'      => ['pizza', 'crust'],
                'bbq'        => ['bbq', 'tikka', 'kebab', 'grill'],
                'desi'       => ['desi', 'biryani', 'karahi', 'handi', 'chai'],
                'chinese'    => ['chinese', 'korean', 'honey garlic', 'noodles', 'rice', 'prawns'],
                'fast food'  => ['burger', 'fried chicken', 'deal', 'nachos', 'fries', 'korean'],
                'appetizers' => ['appetizer', 'nachos', 'prawns', 'fried chicken', 'wings', 'fries'],
                'drinks'     => ['juice', 'coffee', 'latte', 'cappuccino', 'tea', 'chai', 'smoothie', 'shake', 'lemonade', 'sparkler'],
                'desserts'   => ['cake', 'lava', 'chocolate', 'shake', 'smoothie', 'mango', 'strawberry', 'caramel', 'ice cream', 'brownie', 'dessert'],
            ];

            $cat_lower = strtolower($item['category_name']);
            if (strpos($cat_lower, $category_pref) !== false) {
                $score += 40;
                $reasons[] = "Matches your {$ctx['category']} craving";
            } elseif (isset($cat_match_map[$category_pref])) {
                foreach ($cat_match_map[$category_pref] as $kw) {
                    if (strpos($item['text_blob'], $kw) !== false) {
                        $score += 32;
                        $reasons[] = "Great match for {$ctx['category']} lovers";
                        break;
                    }
                }
            }
        }

        // Sweet craving boost (strictly prioritize sweet desserts/shakes/drinks, penalize savory meats)
        if ($sweet_craving || $category_pref === 'desserts') {
            if (preg_match('/(chicken|prawn|beef|fish|burger|nachos|seafood)/i', $item['text_blob'])) {
                $score -= 55;
            } elseif (preg_match('/(chocolate|caramel|mango|strawberry|vanilla|cake|lava|shake|smoothie|kashmiri|orange)/i', $item['text_blob'])) {
                $score += 50;
                $reasons[] = "Rich, sweet treat to satisfy your dessert craving";
            }
        }

        // Mood boosts (non-medical culinary comfort/occasion matching)
        if ($mood === 'tired' || $mood === 'stressed' || $mood === 'sad') {
            if (preg_match('/(burger|deal|nachos|korean|chocolate|caramel|latte|chai|honey)/i', $item['text_blob'])) {
                $score += 18;
                $reasons[] = "Rich, comforting flavor to lift your mood";
            }
        } elseif ($mood === 'celebrating' || $mood === 'excited' || $mood === 'happy') {
            if (preg_match('/(feast|special|deal|seafood|bbq|platter|prawns)/i', $item['text_blob'])) {
                $score += 20;
                $reasons[] = "Celebration-worthy favorite for sharing or treating yourself";
            }
        } elseif ($mood === 'hungry') {
            if ($item['role'] === 'main' || preg_match('/(deal|burger|feast|chicken|bbq)/i', $item['text_blob'])) {
                $score += 20;
                $reasons[] = "Hearty & filling to satisfy real hunger";
            }
        }

        // Timing boosts
        if ($timing === 'breakfast' && ($item['source'] === 'beverage' || preg_match('/(tea|chai|coffee|juice|sandwich)/i', $item['text_blob']))) {
            $score += 15;
            $reasons[] = "Ideal morning pick";
        } elseif ($timing === 'evening snack' && ($item['role'] === 'side' || $item['source'] === 'beverage')) {
            $score += 16;
            $reasons[] = "Perfect for evening cravings";
        } elseif (($timing === 'dinner' || $timing === 'lunch') && $item['source'] === 'dish') {
            $score += 14;
            if ($item['role'] === 'main') $reasons[] = "Great {$ctx['meal_timing']} entrée";
        }

        // Spice level
        if ($spice === 'spicy') {
            if (preg_match('/(korean|dynamite|bbq|spicy|hot|masala|peri|garlic|nachos)/i', $item['text_blob'])) {
                $score += 24;
                $reasons[] = "Packs bold, savory spice flavor";
            }
        } elseif ($spice === 'mild') {
            if (!preg_match('/(hot|spicy|fiery|chili|dynamite|masala)/i', $item['text_blob'])) {
                $score += 15;
                $reasons[] = "Mild & gentle on spice";
            }
        }

        // Vegetarian filter/preference
        if ($diet === 'veg') {
            if (preg_match('/(chicken|beef|prawn|fish|seafood|bbq|tikka|kebab|burger)/i', $item['text_blob'])) {
                $score -= 45;
            } else {
                $score += 28;
                $reasons[] = "Vegetarian-friendly choice";
            }
        }

        // Meal size
        if ($meal_size === 'light') {
            if ($item['role'] === 'side' || $item['role'] === 'drink' || $item['price'] <= 600) {
                $score += 18;
                $reasons[] = "Light & easy portion";
            }
        } elseif ($meal_size === 'full') {
            if ($item['role'] === 'main' || preg_match('/(deal|feast)/i', $item['text_blob'])) {
                $score += 18;
                $reasons[] = "Complete satisfying portion";
            }
        }

        // Popularity boost
        if ($item['is_popular']) {
            $score += 10;
            if (empty($reasons)) $reasons[] = "Customer favorite at ZOVIO";
        }

        if (empty($reasons)) {
            $reasons[] = "Freshly prepared & available right now";
        }

        $item['ai_score'] = $score;
        $item['ai_reason'] = $reasons[0];
        $candidates[] = $item;
    }

    // If all items were excluded by exclude_ids, retry without exclude_ids
    if (empty($candidates) && !empty($exclude_ids)) {
        $ctx['exclude_ids'] = [];
        return scoreAndRankDishes($catalog, $ctx);
    }

    usort($candidates, function($a, $b) {
        if ($a['ai_score'] === $b['ai_score']) {
            return $a['price'] <=> $b['price'];
        }
        return $b['ai_score'] <=> $a['ai_score'];
    });

    return $candidates;
}

/**
 * Smart Budget Combo Optimizer: builds a multi-item meal strictly <= budget_max
 */
function buildSmartBudgetCombo($catalog, $budget_max, $ctx) {
    if ($budget_max <= 0) $budget_max = 1000;

    $avoid = array_map('strtolower', $ctx['avoid'] ?? []);
    $usable = array_filter($catalog, function($item) use ($budget_max, $avoid) {
        if ($item['price'] > $budget_max) return false;
        foreach ($avoid as $av) {
            if ($av !== '' && strpos($item['text_blob'], $av) !== false) return false;
        }
        return true;
    });

    $mains = array_values(array_filter($usable, function($i) { return $i['role'] === 'main'; }));
    $sides = array_values(array_filter($usable, function($i) { return $i['role'] === 'side'; }));
    $drinks = array_values(array_filter($usable, function($i) { return $i['role'] === 'drink' || $i['role'] === 'dessert_or_drink' || $i['role'] === 'dessert'; }));

    // Shuffle slightly among affordable candidates or sort by price/popularity so combos feel smart
    usort($mains, function($a, $b) { return $a['price'] <=> $b['price']; });
    usort($sides, function($a, $b) { return $a['price'] <=> $b['price']; });
    usort($drinks, function($a, $b) { return $a['price'] <=> $b['price']; });

    $best_combo = [];
    $best_total = 0;

    // Try picking the best main + side + drink combo without exceeding budget
    foreach (array_reverse($mains) as $main) {
        $combo = [];
        $running = $main['price'];
        $main['combo_slot'] = 'Main Dish';
        $combo[] = $main;

        // Add best fitting side
        foreach ($sides as $side) {
            if ($side['id'] !== $main['id'] && ($running + $side['price']) <= $budget_max) {
                $side['combo_slot'] = 'Side / Appetizer';
                $combo[] = $side;
                $running += $side['price'];
                break;
            }
        }

        // Add best fitting drink / dessert
        foreach ($drinks as $drink) {
            if ($drink['id'] !== $main['id'] && ($running + $drink['price']) <= $budget_max) {
                $drink['combo_slot'] = ($drink['role'] === 'dessert') ? 'Dessert / Shake' : 'Refreshing Drink';
                $combo[] = $drink;
                $running += $drink['price'];
                break;
            }
        }

        // Try adding a second drink or dessert if budget still allows and combo has < 3 items
        if (count($combo) < 3) {
            foreach ($sides as $extra_side) {
                $already = false;
                foreach ($combo as $c) { if ($c['id'] === $extra_side['id']) $already = true; }
                if (!$already && ($running + $extra_side['price']) <= $budget_max) {
                    $extra_side['combo_slot'] = 'Extra Side';
                    $combo[] = $extra_side;
                    $running += $extra_side['price'];
                    break;
                }
            }
        }

        if (count($combo) >= 2 && $running <= $budget_max) {
            if (count($combo) > count($best_combo) || (count($combo) === count($best_combo) && $running > $best_total)) {
                $best_combo = $combo;
                $best_total = $running;
            }
        }
    }

    // Fallback: if budget is tight (e.g. Rs. 500-700) try Side + Drink combo
    if (empty($best_combo)) {
        foreach ($sides as $side) {
            $combo = [];
            $side['combo_slot'] = 'Savory Pick';
            $combo[] = $side;
            $running = $side['price'];
            foreach ($drinks as $drink) {
                if (($running + $drink['price']) <= $budget_max) {
                    $drink['combo_slot'] = 'Beverage Pairing';
                    $combo[] = $drink;
                    $running += $drink['price'];
                    break;
                }
            }
            if (count($combo) >= 2 && $running <= $budget_max && $running > $best_total) {
                $best_combo = $combo;
                $best_total = $running;
            }
        }
    }

    if (empty($best_combo)) return null;

    return [
        'items'            => $best_combo,
        'total_price'      => $best_total,
        'budget'           => $budget_max,
        'remaining_budget' => max(0, $budget_max - $best_total),
    ];
}

/**
 * Log recommendation event to `ai_chat_logs` for Admin Analytics
 */
function logAiInteraction(PDO $pdo, $query_type, $user_msg, $ctx, $recs) {
    try {
        $ids = array_map(function($r) { return $r['id']; }, $recs);
        $stmt = $pdo->prepare("
            INSERT INTO ai_chat_logs 
            (session_id, user_id, query_type, user_message, detected_mood, budget_max, meal_timing, preferred_category, preferences_json, recommended_dish_ids)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            session_id(),
            $_SESSION['user_id'] ?? null,
            $query_type,
            mb_substr((string)$user_msg, 0, 500),
            $ctx['mood'] ?? null,
            !empty($ctx['budget_max']) ? (float)$ctx['budget_max'] : null,
            $ctx['meal_timing'] ?? null,
            $ctx['category'] ?? null,
            json_encode([
                'diet'      => $ctx['diet'] ?? 'any',
                'spice'     => $ctx['spice'] ?? 'any',
                'meal_size' => $ctx['meal_size'] ?? 'any',
                'avoid'     => $ctx['avoid'] ?? [],
            ]),
            implode(',', array_slice($ids, 0, 6))
        ]);
    } catch (Exception $e) {
        // Don't fail chat response if logging fails
    }
}

// =========================
// HANDLE ACTIONS
// =========================

if ($action === 'welcome') {
    $cats = $pdo->query("SELECT name FROM categories WHERE is_active = 1 ORDER BY display_order ASC")->fetchAll(PDO::FETCH_COLUMN);
    echo json_encode([
        'success'         => true,
        'auto_timing'     => $auto_timing,
        'categories'      => $cats,
        'welcome_message' => "Hi! Welcome to ZOVIO AI. 🍔\n\nI'm your personal food assistant. Tell me about your mood, budget, and cravings, and I'll help you discover the perfect meal from our menu!",
    ]);
    exit;
}

$catalog = fetchMenuCatalog($pdo);
if (empty($catalog)) {
    echo json_encode([
        'success' => false,
        'reply'   => "Our menu is currently being updated by our chefs. Please check back in a moment!",
        'dishes'  => []
    ]);
    exit;
}

$prev_context = $_SESSION['zovio_ai_context'] ?? [];

if ($action === 'wizard_recommend') {
    $ctx = [
        'mood'          => trim($input['mood'] ?? ''),
        'budget_min'    => (float)($input['budget_min'] ?? 0),
        'budget_max'    => (float)($input['budget_max'] ?? 0),
        'meal_timing'   => trim($input['meal_timing'] ?? $auto_timing),
        'category'      => trim($input['category'] ?? ''),
        'diet'          => trim($input['diet'] ?? 'any'),
        'spice'         => trim($input['spice'] ?? 'any'),
        'avoid'         => array_values(array_filter(preg_split('/[\s,]+/', strtolower(trim($input['avoid'] ?? ''))))),
        'meal_size'     => trim($input['meal_size'] ?? 'any'),
        'order_style'   => trim($input['order_style'] ?? 'single'),
        'sweet_craving' => (strtolower($input['category'] ?? '') === 'desserts'),
        'exclude_ids'   => [],
    ];
    $query_type = 'wizard';
    $user_msg = "Mood: {$ctx['mood']}, Budget: {$ctx['budget_max']}, Timing: {$ctx['meal_timing']}, Category: {$ctx['category']}";
} elseif ($action === 'surprise') {
    $budget_max = !empty($input['budget_max']) ? (float)$input['budget_max'] : (!empty($prev_context['budget_max']) ? (float)$prev_context['budget_max'] : 1500);
    $ctx = array_merge($prev_context, [
        'budget_max'  => $budget_max,
        'surprise'    => true,
        'order_style' => 'single',
        'meal_timing' => $prev_context['meal_timing'] ?? $auto_timing,
    ]);
    $query_type = 'surprise';
    $user_msg = "Surprise Me within Rs. {$budget_max}";
} else {
    // Natural language chat
    $user_msg = trim($input['message'] ?? '');
    if ($user_msg === '') {
        echo json_encode([
            'success' => false,
            'reply'   => "Please type what you're craving, your mood, or your budget (e.g., \"I have Rs. 1000, suggest a complete dinner\").",
            'dishes'  => []
        ]);
        exit;
    }
    $ctx = parseNaturalLanguage($user_msg, $prev_context, $auto_timing);
    $query_type = !empty($ctx['is_followup']) ? 'followup' : 'chat';
}

// Handle Surprise Me selection
if (!empty($ctx['surprise']) || strtolower($ctx['category'] ?? '') === 'surprise me') {
    $budget_limit = (float)($ctx['budget_max'] ?? 0);
    $pool = array_values(array_filter($catalog, function($item) use ($budget_limit) {
        if ($budget_limit > 0 && $item['price'] > $budget_limit) return false;
        return $item['source'] === 'dish' || $budget_limit <= 400;
    }));
    if (empty($pool)) {
        $pool = $catalog;
        usort($pool, function($a, $b) { return $a['price'] <=> $b['price']; });
        $pool = array_slice($pool, 0, 4);
    } else {
        shuffle($pool);
    }
    $picked = array_slice($pool, 0, 3);
    foreach ($picked as &$p) {
        $p['ai_reason'] = "Chef's Surprise Pick! Freshly prepared & matches your mood" . ($budget_limit > 0 ? " under Rs. " . number_format($budget_limit, 0) : "") . ".";
    }
    unset($p);

    $ctx['last_ids'] = array_map(function($i) { return $i['id']; }, $picked);
    $_SESSION['zovio_ai_context'] = $ctx;
    logAiInteraction($pdo, 'surprise', $user_msg, $ctx, $picked);

    echo json_encode([
        'success' => true,
        'reply'   => "🎲 **Surprise Pick for You!** Here are delicious available dishes from ZOVIO's live menu" . ($budget_limit > 0 ? " within **Rs. " . number_format($budget_limit, 0) . "**" : "") . ":",
        'dishes'  => $picked,
        'combo'   => null,
        'context' => $ctx
    ]);
    exit;
}

// Handle Smart Budget Combo Optimization
$combo_result = null;
if (($ctx['order_style'] ?? 'single') === 'combo') {
    $combo_budget = !empty($ctx['budget_max']) ? (float)$ctx['budget_max'] : 1200;
    $combo_result = buildSmartBudgetCombo($catalog, $combo_budget, $ctx);
}

// Rank dishes for individual recommendations
$ranked = scoreAndRankDishes($catalog, $ctx);

// Separate exact budget matches vs over-budget alternatives
$budget_max = (float)($ctx['budget_max'] ?? 0);
$within_budget = [];
$alternatives = [];

foreach ($ranked as $r) {
    if ($budget_max > 0 && $r['price'] > $budget_max) {
        $alternatives[] = $r;
    } else {
        $within_budget[] = $r;
    }
}

$used_alternative = false;
if (!empty($within_budget)) {
    $final_dishes = array_slice($within_budget, 0, 4);
} else {
    // Budget was tighter than all available dishes: show closest affordable dishes sorted by price ascending
    usort($alternatives, function($a, $b) { return $a['price'] <=> $b['price']; });
    $final_dishes = array_slice($alternatives, 0, 4);
    foreach ($final_dishes as &$alt) {
        $diff = $alt['price'] - $budget_max;
        $alt['ai_reason'] = "Closest affordable option (only Rs. " . number_format($diff, 0) . " above your Rs. " . number_format($budget_max, 0) . " target).";
    }
    unset($alt);
    $used_alternative = true;
}

// Build helpful natural-language response explaining recommendation
$reply_parts = [];
if ($combo_result) {
    $reply_parts[] = "🍽️ **Smart Budget Combo Built for You!** Within your **Rs. " . number_format($combo_result['budget'], 0) . "** budget, here is a complete meal combination totaling **Rs. " . number_format($combo_result['total_price'], 0) . "** (saving **Rs. " . number_format($combo_result['remaining_budget'], 0) . "**):";
} elseif ($used_alternative && $budget_max > 0) {
    $reply_parts[] = "💡 We couldn't find an exact food dish under **Rs. " . number_format($budget_max, 0) . "**, so here are the **closest affordable available dishes** from our menu:";
} else {
    $intro = "✨ Based on ";
    $tags = [];
    if (!empty($ctx['mood'])) $tags[] = "your **{$ctx['mood']}** mood";
    if (!empty($ctx['budget_max'])) $tags[] = "a budget up to **Rs. " . number_format($ctx['budget_max'], 0) . "**";
    if (!empty($ctx['category'])) $tags[] = "craving for **{$ctx['category']}**";
    if (!empty($ctx['spice']) && $ctx['spice'] !== 'any') $tags[] = "**{$ctx['spice']}** flavor preference";
    if (!empty($ctx['meal_timing'])) $tags[] = "**{$ctx['meal_timing']}** timing";

    if (!empty($tags)) {
        $intro .= implode(', ', $tags) . ", here are the best live picks from ZOVIO's menu:";
    } else {
        $intro = "🍽️ Here are my top available picks for **{$auto_timing}** from ZOVIO's live menu:";
    }
    $reply_parts[] = $intro;
}

if (!empty($ctx['diet']) && $ctx['diet'] === 'veg') {
    $has_pure_veg_main = false;
    foreach ($final_dishes as $fd) {
        if (!preg_match('/(chicken|beef|prawn|fish|seafood|burger)/i', $fd['text_blob'])) {
            $has_pure_veg_main = true;
            break;
        }
    }
    if (!$has_pure_veg_main) {
        $reply_parts[] = "(Note: Pure vegetarian mains are limited right now, so I've highlighted our lightest snacks and fresh beverages.)";
    }
}

// Save conversation context for follow-ups
$prices_shown = array_map(function($d) { return $d['price']; }, $final_dishes);
$ctx['last_ids'] = array_map(function($d) { return $d['id']; }, $final_dishes);
$ctx['last_min_price'] = !empty($prices_shown) ? min($prices_shown) : 0;
$_SESSION['zovio_ai_context'] = $ctx;

logAiInteraction($pdo, $query_type, $user_msg, $ctx, $final_dishes);

echo json_encode([
    'success'     => true,
    'reply'       => implode("\n", $reply_parts),
    'dishes'      => $final_dishes,
    'combo'       => $combo_result,
    'auto_timing' => $auto_timing,
    'context'     => $ctx
]);
