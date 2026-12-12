<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;

final class CatalogService
{
    public static function categories(bool $activeOnly = true): array
    {
        static $cache = [];
        $key = $activeOnly ? 'active' : 'all';
        if (isset($cache[$key])) {
            return $cache[$key];
        }
        $sql = 'SELECT * FROM categories';
        if ($activeOnly) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY sort_order, name';
        $cache[$key] = Database::fetchAll($sql);
        return $cache[$key];
    }

    public static function forgetCategoryCache(): void
    {
        // Cache is request-local; a fresh request sees new rows.
    }

    public static function findCategory(int $id): ?array
    {
        return Database::fetch('SELECT * FROM categories WHERE id = :id', ['id' => $id]);
    }

    public static function findCategoryBySlug(string $slug): ?array
    {
        return Database::fetch('SELECT * FROM categories WHERE slug = :slug', ['slug' => $slug]);
    }

    public static function home(): array
    {
        return [
            'special' => self::one('is_featured = 1'),
            'popular' => self::many('is_popular = 1', 8),
            'bestsellers' => self::many('is_best_seller = 1', 8),
            'arrivals' => self::many('is_new = 1', 8),
            'offers' => self::many('compare_price IS NOT NULL AND compare_price > price', 8),
            'reviews' => self::latestReviews(6),
        ];
    }

    public static function menu(array $filters): array
    {
        $where = ['p.deleted_at IS NULL'];
        $params = [];
        if (!empty($filters['category'])) {
            $where[] = 'c.slug = :category';
            $params['category'] = $filters['category'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(p.name LIKE :q1 ESCAPE \'\\\\\' OR p.short_description LIKE :q2 ESCAPE \'\\\\\')';
            $like = '%' . self::like((string) $filters['q']) . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
        }
        if ($filters['min'] !== null && $filters['min'] !== '') {
            $where[] = 'p.price >= :min_price';
            $params['min_price'] = number_format((float) $filters['min'], 2, '.', '');
        }
        if ($filters['max'] !== null && $filters['max'] !== '') {
            $where[] = 'p.price <= :max_price';
            $params['max_price'] = number_format((float) $filters['max'], 2, '.', '');
        }
        if (!empty($filters['rating'])) {
            $where[] = 'p.rating_avg >= :rating';
            $params['rating'] = number_format((float) $filters['rating'], 1, '.', '');
        }
        if (!empty($filters['available'])) {
            $where[] = 'p.is_available = 1';
        }
        if (!empty($filters['offers'])) {
            $where[] = 'p.compare_price IS NOT NULL AND p.compare_price > p.price';
        }
        $sort = match ($filters['sort'] ?? 'popular') {
            'price_asc' => 'p.price ASC, p.name ASC',
            'price_desc' => 'p.price DESC, p.name ASC',
            'newest' => 'p.created_at DESC',
            'rating' => 'p.rating_avg DESC, p.rating_count DESC',
            default => 'p.is_popular DESC, p.rating_count DESC, p.rating_avg DESC, p.name ASC',
        };
        $whereSql = implode(' AND ', $where);
        $count = Database::fetch(
            "SELECT COUNT(*) AS total FROM products p INNER JOIN categories c ON c.id = p.category_id WHERE {$whereSql}",
            $params
        );
        $total = (int) ($count['total'] ?? 0);
        $perPage = 12;
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) ($filters['page'] ?? 1)), $pages);
        $offset = ($page - 1) * $perPage;
        $rows = Database::fetchAll(
            self::selectSql() . " WHERE {$whereSql} ORDER BY {$sort} LIMIT {$perPage} OFFSET {$offset}",
            self::withUser($params)
        );
        return [
            'products' => array_map([self::class, 'hydrate'], $rows),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'perPage' => $perPage,
        ];
    }

    public static function findBySlug(string $slug): ?array
    {
        $row = Database::fetch(
            self::selectSql() . ' WHERE p.slug = :slug AND p.deleted_at IS NULL LIMIT 1',
            self::withUser(['slug' => $slug])
        );
        if (!$row) {
            return null;
        }
        $product = self::hydrate($row);
        $product['description'] = $row['description'];
        $product['options'] = self::options((int) $row['id']);
        $product['gallery'] = Database::fetchAll(
            'SELECT * FROM product_images WHERE product_id = :id ORDER BY is_primary DESC, sort_order, id',
            ['id' => (int) $row['id']]
        );
        $product['reviews'] = Database::fetchAll(
            'SELECT r.*, u.first_name, u.last_name
             FROM reviews r INNER JOIN users u ON u.id = r.user_id
             WHERE r.product_id = :id AND r.is_approved = 1
             ORDER BY r.created_at DESC LIMIT 12',
            ['id' => (int) $row['id']]
        );
        return $product;
    }

    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM products WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
    }

    public static function options(int $productId): array
    {
        $options = Database::fetchAll(
            'SELECT * FROM product_options WHERE product_id = :id ORDER BY sort_order, id',
            ['id' => $productId]
        );
        if (!$options) {
            return [];
        }
        $params = [];
        $holders = [];
        foreach ($options as $index => $option) {
            $holders[] = ':opt' . $index;
            $params['opt' . $index] = (int) $option['id'];
        }
        $values = Database::fetchAll(
            'SELECT * FROM product_option_values WHERE option_id IN (' . implode(',', $holders) . ') ORDER BY sort_order, id',
            $params
        );
        $grouped = [];
        foreach ($values as $value) {
            $grouped[(int) $value['option_id']][] = $value;
        }
        foreach ($options as &$option) {
            $option['values'] = $grouped[(int) $option['id']] ?? [];
        }
        return $options;
    }

    public static function related(array $product, int $limit = 4): array
    {
        $limit = max(1, min(8, $limit));
        $rows = Database::fetchAll(
            self::selectSql() . ' WHERE p.deleted_at IS NULL AND p.category_id = :category AND p.id <> :id ORDER BY p.is_popular DESC LIMIT ' . $limit,
            self::withUser(['category' => (int) $product['category_id'], 'id' => (int) $product['id']])
        );
        return array_map([self::class, 'hydrate'], $rows);
    }

    public static function latestReviews(int $limit = 6): array
    {
        $limit = max(1, min(12, $limit));
        return Database::fetchAll(
            "SELECT r.*, u.first_name, u.last_name, p.name AS product_name, p.slug AS product_slug
             FROM reviews r
             INNER JOIN users u ON u.id = r.user_id
             INNER JOIN products p ON p.id = r.product_id
             WHERE r.is_approved = 1
             ORDER BY r.created_at DESC
             LIMIT {$limit}"
        );
    }

    public static function refreshRating(int $productId): void
    {
        Database::execute(
            'UPDATE products SET
                rating_avg = (SELECT ROUND(AVG(rating), 1) FROM reviews WHERE product_id = :id AND is_approved = 1),
                rating_count = (SELECT COUNT(*) FROM reviews WHERE product_id = :id2 AND is_approved = 1)
             WHERE id = :id3',
            ['id' => $productId, 'id2' => $productId, 'id3' => $productId]
        );
    }

    public static function adminList(string $q = ''): array
    {
        $params = [];
        $sql = 'SELECT p.*, c.name AS category_name,
                (SELECT path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.id LIMIT 1) AS image
                FROM products p INNER JOIN categories c ON c.id = p.category_id WHERE p.deleted_at IS NULL';
        if ($q !== '') {
            $sql .= ' AND (p.name LIKE :q1 ESCAPE \'\\\\\' OR c.name LIKE :q2 ESCAPE \'\\\\\')';
            $like = '%' . self::like($q) . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
        }
        $sql .= ' ORDER BY p.created_at DESC';
        return Database::fetchAll($sql, $params);
    }

    private static function one(string $condition): ?array
    {
        $row = Database::fetch(
            self::selectSql() . " WHERE p.deleted_at IS NULL AND {$condition} ORDER BY p.sort_order, p.id LIMIT 1",
            self::withUser()
        );
        return $row ? self::hydrate($row) : null;
    }

    private static function many(string $condition, int $limit): array
    {
        $rows = Database::fetchAll(
            self::selectSql() . " WHERE p.deleted_at IS NULL AND {$condition} ORDER BY p.sort_order, p.rating_count DESC LIMIT {$limit}",
            self::withUser()
        );
        return array_map([self::class, 'hydrate'], $rows);
    }

    private static function selectSql(): string
    {
        return 'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
            (SELECT path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order, pi.id LIMIT 1) AS image,
            (SELECT COUNT(*) FROM product_favourites f WHERE f.product_id = p.id AND f.user_id = :fav_user) AS is_favourite
            FROM products p INNER JOIN categories c ON c.id = p.category_id';
    }

    private static function withUser(array $params = []): array
    {
        $params['fav_user'] = Auth::id() ?? 0;
        return $params;
    }

    public static function hydrate(array $row): array
    {
        $row['is_favourite'] = (int) ($row['is_favourite'] ?? 0) === 1;
        $row['discount_percent'] = discount_percent($row['price'], $row['compare_price']);
        $row['image_url'] = !empty($row['image']) ? asset((string) $row['image']) : asset('images/food/burger-classic.jpg');
        return $row;
    }

    private static function like(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
