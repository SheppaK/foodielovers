<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Core\Database;
use App\Services\CatalogService;
use App\Services\PricingService;
use App\Services\SettingService;
use App\Services\UserService;

final class DatabaseSeeder
{
    public const DEMO_PASSWORD = 'Demo@12345';

    public static function run(bool $withDemo = true): void
    {
        self::access();
        self::settings();
        $categories = self::categories();
        self::products($categories);
        self::coupons();
        if ($withDemo) {
            self::demo();
        }
    }

    private static function access(): void
    {
        $catalogue = require base_path('config/permissions.php');
        $permissionIds = [];
        foreach ($catalogue['groups'] as $group => $permissions) {
            foreach ($permissions as $slug => $label) {
                $permissionIds[$slug] = Database::insert('permissions', [
                    'name' => $label,
                    'slug' => $slug,
                    'group_name' => $group,
                    'description' => $label,
                ]);
            }
        }
        foreach ($catalogue['roles'] as $slug => $role) {
            $roleId = Database::insert('roles', [
                'name' => $role['name'],
                'slug' => $slug,
                'description' => $role['description'],
                'is_system' => 1,
            ]);
            $granted = $role['permissions'] === '*' ? array_keys($permissionIds) : $role['permissions'];
            foreach ($granted as $permission) {
                Database::insert('role_permissions', [
                    'role_id' => $roleId,
                    'permission_id' => $permissionIds[$permission],
                ]);
            }
        }
    }

    private static function settings(): void
    {
        foreach (SettingService::defaults() as $key => $value) {
            Database::insert('system_settings', [
                'setting_key' => $key,
                'setting_value' => $value,
            ]);
        }
    }

    private static function categories(): array
    {
        $rows = [
            ['Burgers', 'burgers', 'Stacked, sauced, and grilled to order.', 'fa-solid fa-burger', 'images/food/burger-classic.jpg'],
            ['Pizza', 'pizza', 'Fired until the crust blisters.', 'fa-solid fa-pizza-slice', 'images/food/pizza-margherita.jpg'],
            ['Chicken', 'chicken', 'Crispy, juicy, and built for sharing.', 'fa-solid fa-drumstick-bite', 'images/food/chicken-fried.jpg'],
            ['Fries', 'fries', 'Salted, crisp, and never an afterthought.', 'fa-solid fa-french-fries', 'images/food/fries.jpg'],
            ['Drinks', 'drinks', 'Cold sips for spicy nights.', 'fa-solid fa-glass-water', 'images/food/drink-cola.jpg'],
            ['Desserts', 'desserts', 'The sweet ending.', 'fa-solid fa-ice-cream', 'images/food/dessert-lava.jpg'],
            ['Other foods', 'other', 'Lighter plates and kitchen extras.', 'fa-solid fa-bowl-food', 'images/food/salad.jpg'],
        ];
        $ids = [];
        foreach ($rows as $index => $row) {
            $ids[$row[1]] = Database::insert('categories', [
                'name' => $row[0],
                'slug' => $row[1],
                'description' => $row[2],
                'icon' => $row[3],
                'image' => $row[4],
                'sort_order' => $index + 1,
                'is_active' => 1,
            ]);
        }
        return $ids;
    }

    private static function products(array $categories): void
    {
        $items = [
            ['Spicy Chicken Burger', 'spicy-chicken-burger', 'burgers', 'Crispy spicy chicken patty with fresh lettuce, tomato, onion and our special sauce.', 'A hot chicken burger with a crackling crust, cool lettuce, and a sauce that lingers. Built for the mood on the menu.', 6.49, null, 15, 2, null, 1, 1, 0, 1, 0, 'images/food/burger-spicy.jpg', 'burger', '-12 days'],
            ['Cheese Burger', 'cheese-burger', 'burgers', 'Beef patty, melted cheddar, pickles, and toasted potato bun.', 'The classic done properly: a juicy patty, real cheddar, and a bun that stays together until the last bite.', 5.49, null, 12, 0, null, 1, 1, 0, 1, 0, 'images/food/burger-cheese.jpg', 'burger', '-20 days'],
            ['Double Beef Burger', 'double-beef-burger', 'burgers', 'Two beef patties, cheese, and house sauce.', 'Twice the patty, the same bun, and enough sauce to make it worth both hands.', 7.49, null, 18, 0, null, 1, 1, 0, 0, 0, 'images/food/burger-double.jpg', 'burger', '-18 days'],
            ['BBQ Bacon Burger', 'bbq-bacon-burger', 'burgers', 'Smoky BBQ glaze, bacon, cheddar, and crisp onion.', 'Sweet smoke, salty bacon, and a patty that stands up to both.', 7.99, null, 18, 1, null, 1, 0, 0, 0, 0, 'images/food/burger-bbq.jpg', 'burger', '-16 days'],
            ['Classic Beef Burger', 'classic-beef-burger', 'burgers', 'Lettuce, tomato, onion, and a grilled beef patty.', 'No costume. Just a well-seasoned patty and the toppings that belong there.', 5.99, null, 12, 0, null, 1, 0, 0, 1, 0, 'images/food/burger-classic.jpg', 'burger', '-25 days'],
            ['Spicy Burger Combo', 'spicy-burger-combo', 'burgers', 'Spicy burger, fries, and a drink. Limited time.', 'The limited combo: our spicy burger, a sleeve of fries, and a cold drink, bundled while the offer lasts.', 7.99, 9.99, 16, 2, null, 1, 1, 1, 0, 0, 'images/food/combo.jpg', 'burger', '-3 days'],
            ['Margherita Pizza', 'margherita-pizza', 'pizza', 'Tomato, fresh mozzarella, and basil.', 'A bright tomato base, mozzarella that pools, and basil added after the oven.', 9.99, null, 20, 0, null, 1, 0, 0, 0, 0, 'images/food/pizza-margherita.jpg', 'pizza', '-14 days'],
            ['Pepperoni Pizza', 'pepperoni-pizza', 'pizza', 'Cupped pepperoni over mozzarella and tomato.', 'The pepperoni curls at the edges and the cheese goes all the way across.', 11.49, null, 20, 1, null, 1, 1, 0, 1, 0, 'images/food/pizza-pepperoni.jpg', 'pizza', '-11 days'],
            ['BBQ Chicken Pizza', 'bbq-chicken-pizza', 'pizza', 'Smoky chicken, red onion, and BBQ drizzle.', 'Sweet heat, charred chicken, and onion for crunch.', 12.49, 14.49, 22, 1, null, 1, 0, 0, 0, 0, 'images/food/pizza-bbq.jpg', 'pizza', '-9 days'],
            ['Crispy Fried Chicken', 'crispy-fried-chicken', 'chicken', 'Buttermilk chicken with a pepper crust.', 'Brined, battered, and fried until the crust shatters.', 8.99, null, 20, 1, null, 1, 1, 0, 1, 0, 'images/food/chicken-fried.jpg', 'chicken', '-15 days'],
            ['Hot Wings', 'hot-wings', 'chicken', 'Crisp wings tossed in hot sauce.', 'Sticky, sharp, and served with enough sauce to need extra napkins.', 7.49, null, 18, 3, null, 1, 1, 0, 0, 0, 'images/food/chicken-wings.jpg', 'chicken', '-8 days'],
            ['Golden Fries', 'golden-fries', 'fries', 'Twice-fried potatoes, salted while hot.', 'Crisp outside, soft inside, and salted the second they leave the fryer.', 2.99, null, 8, 0, null, 1, 1, 0, 0, 0, 'images/food/fries.jpg', 'fries', '-30 days'],
            ['Loaded Cheese Fries', 'loaded-cheese-fries', 'fries', 'Fries under cheese sauce, bacon, and onion.', 'A tray of fries that became a meal.', 4.49, 5.49, 12, 0, null, 1, 0, 0, 0, 0, 'images/food/fries-loaded.jpg', 'fries', '-6 days'],
            ['Cola Classic', 'cola-classic', 'drinks', 'Cold cola over plenty of ice.', 'The cold one you want next to anything spicy.', 1.99, null, 2, 0, 80, 1, 0, 0, 0, 0, 'images/food/drink-cola.jpg', 'drinks', '-30 days'],
            ['Mango Smoothie', 'mango-smoothie', 'drinks', 'Blended mango, yogurt, and a little lime.', 'Thick, cold, and sharp enough to reset your palate.', 3.49, null, 6, 0, 40, 1, 0, 0, 0, 1, 'images/food/drink-mango.jpg', 'drinks', '-1 days'],
            ['Midnight Milkshake', 'midnight-milkshake', 'drinks', 'Chocolate shake. Sold out tonight.', 'A thick chocolate shake. Back when the dairy delivery lands.', 4.29, null, 6, 0, 0, 0, 0, 0, 0, 0, 'images/food/drink-shake.jpg', 'drinks', '-4 days'],
            ['Chocolate Lava Cake', 'chocolate-lava-cake', 'desserts', 'Warm chocolate cake with a molten centre.', 'Bake to order so the middle still runs when it reaches you.', 4.99, null, 14, 0, null, 1, 1, 0, 0, 1, 'images/food/dessert-lava.jpg', 'dessert', '-1 days'],
            ['Vanilla Cheesecake', 'vanilla-cheesecake', 'desserts', 'Baked cheesecake with a biscuit base.', 'Dense, cool, and finished with a little vanilla.', 5.49, null, 5, 0, null, 1, 0, 0, 0, 1, 'images/food/dessert-cake.jpg', 'dessert', '-2 days'],
            ['Garden Salad', 'garden-salad', 'other', 'Crisp leaves, tomato, cucumber, and herb dressing.', 'A cold plate for when the rest of the order is enough heat.', 4.99, null, 8, 0, null, 1, 0, 0, 0, 1, 'images/food/salad.jpg', 'other', '-1 days'],
        ];
        foreach ($items as $index => $item) {
            $available = (int) $item[10];
            $id = Database::insert('products', [
                'category_id' => $categories[$item[2]],
                'name' => $item[0],
                'slug' => $item[1],
                'short_description' => $item[3],
                'description' => $item[4],
                'price' => number_format((float) $item[5], 2, '.', ''),
                'compare_price' => $item[6] === null ? null : number_format((float) $item[6], 2, '.', ''),
                'prep_time_minutes' => $item[7],
                'spice_level' => $item[8],
                'stock_qty' => $item[9],
                'is_available' => $available,
                'is_popular' => $item[11],
                'is_featured' => $item[12],
                'is_best_seller' => $item[13],
                'is_new' => $item[14],
                'sort_order' => $index + 1,
                'created_at' => date('Y-m-d H:i:s', strtotime($item[17])),
            ]);
            Database::insert('product_images', [
                'product_id' => $id,
                'path' => $item[15],
                'alt_text' => $item[0],
                'is_primary' => 1,
                'sort_order' => 1,
            ]);
            self::options($id, $item[16]);
        }
    }

    private static function options(int $productId, string $set): void
    {
        $library = [
            'burger' => [
                ['Size', 'select', 1, [['Regular', 0, 1], ['Large', 1.5, 0], ['X-Large', 2.5, 0]]],
                ['Add Cheese', 'toggle', 0, [['Add Cheese', 0.8, 0]]],
                ['Extra Patty', 'toggle', 0, [['Extra Patty', 2, 0]]],
                ['Add Bacon', 'toggle', 0, [['Add Bacon', 1.2, 0]]],
            ],
            'pizza' => [
                ['Size', 'select', 1, [['Personal', 0, 1], ['Medium', 3, 0], ['Large', 5, 0]]],
                ['Extra Cheese', 'toggle', 0, [['Extra Cheese', 1.5, 0]]],
            ],
            'chicken' => [
                ['Sauce', 'select', 1, [['Mild', 0, 1], ['Hot', 0, 0], ['BBQ', 0, 0]]],
                ['Extra Dip', 'toggle', 0, [['Extra Dip', 0.6, 0]]],
            ],
            'fries' => [
                ['Size', 'select', 1, [['Regular', 0, 1], ['Large', 1, 0]]],
                ['Cheese Sauce', 'toggle', 0, [['Cheese Sauce', 0.8, 0]]],
            ],
            'drinks' => [
                ['Size', 'select', 1, [['Regular', 0, 1], ['Large', 0.7, 0]]],
            ],
            'dessert' => [
                ['Vanilla Ice Cream', 'toggle', 0, [['Vanilla Ice Cream', 1.2, 0]]],
            ],
            'other' => [
                ['House Dressing', 'toggle', 0, [['House Dressing', 0.5, 0]]],
            ],
        ];
        foreach ($library[$set] as $index => $option) {
            $optionId = Database::insert('product_options', [
                'product_id' => $productId,
                'name' => $option[0],
                'type' => $option[1],
                'is_required' => $option[2],
                'sort_order' => $index + 1,
            ]);
            foreach ($option[3] as $valueIndex => $value) {
                Database::insert('product_option_values', [
                    'option_id' => $optionId,
                    'name' => $value[0],
                    'price_delta' => number_format((float) $value[1], 2, '.', ''),
                    'is_default' => $value[2],
                    'is_available' => 1,
                    'sort_order' => $valueIndex + 1,
                ]);
            }
        }
    }

    private static function coupons(): void
    {
        $rows = [
            ['SPICY20', '20% off orders from $10', 'percent', 'order', 20, 10, 200],
            ['WELCOME5', '$5 off your first larger order', 'fixed', 'order', 5, 15, 500],
            ['FREESHIP', 'Free delivery on any order', 'percent', 'delivery', 100, 0, null],
        ];
        foreach ($rows as $row) {
            Database::insert('coupons', [
                'code' => $row[0],
                'description' => $row[1],
                'type' => $row[2],
                'applies_to' => $row[3],
                'value' => number_format((float) $row[4], 2, '.', ''),
                'min_order' => number_format((float) $row[5], 2, '.', ''),
                'usage_limit' => $row[6],
                'per_user_limit' => 3,
                'starts_at' => date('Y-m-d H:i:s', strtotime('-1 day')),
                'expires_at' => date('Y-m-d H:i:s', strtotime('+120 days')),
                'is_active' => 1,
            ]);
        }
    }

    private static function demo(): void
    {
        $password = password_hash(self::DEMO_PASSWORD, PASSWORD_DEFAULT);
        $people = [
            ['Alex', 'Rivera', 'alex.rivera@foodielovers.test', '+15550101001', 'customer', 'images/avatars/alex.jpg'],
            ['Taylor', 'Brooks', 'taylor.brooks@foodielovers.test', '+15550101002', 'customer', null],
            ['Mina', 'Owens', 'mina.owens@foodielovers.test', '+15550101003', 'administrator', null],
            ['Jordan', 'Blake', 'jordan.blake@foodielovers.test', '+15550101004', 'kitchen_manager', null],
            ['Sam', 'Patel', 'sam.patel@foodielovers.test', '+15550101005', 'cashier', null],
            ['Riley', 'Chen', 'riley.chen@foodielovers.test', '+15550101006', 'delivery', null],
        ];
        $ids = [];
        foreach ($people as $person) {
            $id = Database::insert('users', [
                'first_name' => $person[0],
                'last_name' => $person[1],
                'email' => $person[2],
                'phone' => $person[3],
                'password' => $password,
                'avatar' => $person[5],
                'status' => 'active',
                'email_verified_at' => date('Y-m-d H:i:s'),
                'notify_email' => 1,
            ]);
            UserService::attachRole($id, $person[4], null);
            $ids[$person[2]] = $id;
        }
        Database::insert('user_addresses', [
            'user_id' => $ids['alex.rivera@foodielovers.test'],
            'label' => 'Home',
            'recipient_name' => 'Alex Rivera',
            'phone' => '+15550101001',
            'address_line' => '42 Lantern Street, Apartment 4',
            'city' => 'Flavour District',
            'area' => 'Old Market',
            'is_default' => 1,
        ]);
        $spicy = self::productId('spicy-chicken-burger');
        $cheese = self::productId('cheese-burger');
        $fries = self::productId('golden-fries');
        $pizza = self::productId('pepperoni-pizza');
        $smoothie = self::productId('mango-smoothie');
        $classic = self::productId('classic-beef-burger');
        Database::insert('product_favourites', ['user_id' => $ids['alex.rivera@foodielovers.test'], 'product_id' => $spicy]);
        Database::insert('product_favourites', ['user_id' => $ids['alex.rivera@foodielovers.test'], 'product_id' => $cheese]);

        $deliveredAt = date('Y-m-d H:i:s', strtotime('-4 days'));
        $order1 = self::historicalOrder($ids['alex.rivera@foodielovers.test'], [
            ['id' => $spicy, 'qty' => 1, 'options' => ['Large', 'Add Cheese']],
        ], 'delivery', 'delivered', $deliveredAt, 'cod', true);
        $order2 = self::historicalOrder($ids['alex.rivera@foodielovers.test'], [
            ['id' => $cheese, 'qty' => 1, 'options' => ['Regular']],
            ['id' => $fries, 'qty' => 1, 'options' => ['Regular']],
        ], 'delivery', 'preparing', date('Y-m-d H:i:s', strtotime('-40 minutes')), 'cod', false);
        $order3 = self::historicalOrder($ids['alex.rivera@foodielovers.test'], [
            ['id' => $pizza, 'qty' => 1, 'options' => ['Medium']],
        ], 'delivery', 'out_for_delivery', date('Y-m-d H:i:s', strtotime('-70 minutes')), 'cod', false);
        $taylorOrder = self::historicalOrder($ids['taylor.brooks@foodielovers.test'], [
            ['id' => $smoothie, 'qty' => 2, 'options' => ['Large']],
            ['id' => $classic, 'qty' => 1, 'options' => ['Regular', 'Add Bacon']],
        ], 'collection', 'delivered', date('Y-m-d H:i:s', strtotime('-2 days')), 'coc', true);

        Database::insert('delivery_assignments', [
            'order_id' => $order3,
            'driver_id' => $ids['riley.chen@foodielovers.test'],
            'status' => 'picked_up',
            'assigned_at' => date('Y-m-d H:i:s', strtotime('-50 minutes')),
            'picked_up_at' => date('Y-m-d H:i:s', strtotime('-20 minutes')),
            'assigned_by' => $ids['mina.owens@foodielovers.test'],
        ]);
        Database::insert('reviews', [
            'user_id' => $ids['alex.rivera@foodielovers.test'],
            'product_id' => $spicy,
            'order_id' => $order1,
            'rating' => 5,
            'comment' => 'Crispy, hot, and messy in the best way. The special sauce should be bottled.',
            'is_approved' => 1,
            'created_at' => date('Y-m-d H:i:s', strtotime('-3 days')),
        ]);
        Database::insert('reviews', [
            'user_id' => $ids['taylor.brooks@foodielovers.test'],
            'product_id' => $smoothie,
            'order_id' => $taylorOrder,
            'rating' => 4,
            'comment' => 'Cold, bright, and not too sweet. It survived the walk home.',
            'is_approved' => 1,
        ]);
        Database::insert('reviews', [
            'user_id' => $ids['taylor.brooks@foodielovers.test'],
            'product_id' => $classic,
            'order_id' => $taylorOrder,
            'rating' => 5,
            'comment' => 'Bacon on the classic is the right kind of extra. The bun stayed together.',
            'is_approved' => 1,
            'created_at' => date('Y-m-d H:i:s', strtotime('-1 day')),
        ]);
        foreach ([$spicy, $cheese, $smoothie, $classic] as $productId) {
            CatalogService::refreshRating($productId);
        }
        Database::insert('notifications', [
            'user_id' => $ids['alex.rivera@foodielovers.test'],
            'type' => 'order.preparing',
            'title' => 'Order update',
            'body' => 'The kitchen is on your cheese burger and fries.',
            'created_at' => date('Y-m-d H:i:s', strtotime('-15 minutes')),
        ]);
        Database::insert('newsletter_subscribers', [
            'email' => 'fan@foodielovers.test',
            'name' => 'Jamie',
            'is_active' => 1,
        ]);
        unset($order2);
    }

    private static function productId(string $slug): int
    {
        $row = Database::fetch('SELECT id FROM products WHERE slug = :slug', ['slug' => $slug]);
        return (int) $row['id'];
    }

    private static function historicalOrder(int $userId, array $lines, string $type, string $status, string $when, string $method, bool $paid): int
    {
        $user = Database::fetch('SELECT * FROM users WHERE id = :id', ['id' => $userId]);
        $address = Database::fetch('SELECT * FROM user_addresses WHERE user_id = :id AND is_default = 1', ['id' => $userId]);
        $subtotal = 0;
        $quoted = [];
        foreach ($lines as $line) {
            $names = $line['options'];
            $ids = self::valueIds((int) $line['id'], $names);
            $quote = PricingService::quote((int) $line['id'], $ids, (int) $line['qty']);
            if (!$quote['ok']) {
                throw new \RuntimeException($quote['error']);
            }
            $quoted[] = $quote;
            $subtotal += PricingService::cents($quote['line_total']);
            if ($quote['product']['stock_qty'] !== null) {
                Database::execute(
                    'UPDATE products SET stock_qty = GREATEST(stock_qty - :qty, 0) WHERE id = :id AND stock_qty IS NOT NULL',
                    ['qty' => (int) $line['qty'], 'id' => (int) $line['id']]
                );
            }
        }
        $delivery = $type === 'delivery' ? 250 : 0;
        if ($type === 'delivery' && $subtotal >= 2500) {
            $delivery = 0;
        }
        $total = $subtotal + $delivery;
        $orderId = Database::insert('orders', [
            'user_id' => $userId,
            'order_number' => 'FL' . date('ymd', strtotime($when)) . strtoupper(bin2hex(random_bytes(3))),
            'tracking_token' => bin2hex(random_bytes(32)),
            'status' => $status,
            'order_type' => $type,
            'first_name' => $user['first_name'],
            'last_name' => $user['last_name'],
            'email' => $user['email'],
            'phone' => $user['phone'],
            'address_line' => $type === 'delivery' ? ($address['address_line'] ?? '42 Lantern Street') : null,
            'city' => $type === 'delivery' ? ($address['city'] ?? 'Flavour District') : null,
            'area' => $address['area'] ?? null,
            'preferred_time' => 'ASAP',
            'subtotal' => PricingService::format($subtotal),
            'delivery_fee' => PricingService::format($delivery),
            'discount' => '0.00',
            'total' => PricingService::format($total),
            'payment_method' => $method,
            'created_at' => $when,
        ]);
        foreach ($quoted as $quote) {
            $itemId = Database::insert('order_items', [
                'order_id' => $orderId,
                'product_id' => (int) $quote['product']['id'],
                'product_name' => $quote['product']['name'],
                'quantity' => (int) $quote['quantity'],
                'unit_price' => $quote['base_price'],
                'options_total' => $quote['options_total'],
                'line_total' => $quote['line_total'],
            ]);
            foreach ($quote['options'] as $option) {
                Database::insert('order_item_options', [
                    'order_item_id' => $itemId,
                    'option_name' => $option['option_name'],
                    'value_name' => $option['value_name'],
                    'price_delta' => $option['price_delta'],
                ]);
            }
        }
        Database::insert('payments', [
            'order_id' => $orderId,
            'method' => $method,
            'status' => $paid ? 'paid' : 'pending',
            'amount' => PricingService::format($total),
            'currency' => 'USD',
            'paid_at' => $paid ? $when : null,
            'created_at' => $when,
        ]);
        $flow = $type === 'collection'
            ? ['pending', 'confirmed', 'preparing', 'ready_for_collection', 'delivered']
            : ['pending', 'confirmed', 'preparing', 'out_for_delivery', 'delivered'];
        $stop = array_search($status, $flow, true);
        $steps = $stop === false ? ['pending'] : array_slice($flow, 0, $stop + 1);
        foreach ($steps as $index => $step) {
            Database::insert('order_status_history', [
                'order_id' => $orderId,
                'status' => $step,
                'note' => $step === 'pending' ? 'Order placed' : null,
                'created_at' => date('Y-m-d H:i:s', strtotime($when) + ($index * 600)),
            ]);
        }
        return $orderId;
    }

    private static function valueIds(int $productId, array $names): array
    {
        $rows = Database::fetchAll(
            'SELECT v.id, v.name FROM product_option_values v
             INNER JOIN product_options o ON o.id = v.option_id
             WHERE o.product_id = :id',
            ['id' => $productId]
        );
        $ids = [];
        foreach ($names as $name) {
            foreach ($rows as $row) {
                if (strcasecmp((string) $row['name'], $name) === 0) {
                    $ids[] = (int) $row['id'];
                    break;
                }
            }
        }
        return $ids;
    }
}
