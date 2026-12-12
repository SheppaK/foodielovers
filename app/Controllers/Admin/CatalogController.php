<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Services\AuditService;
use App\Services\CatalogService;
use App\Services\UploadService;
use RuntimeException;

final class CatalogController extends Controller
{
    public function products(Request $request, array $params = []): void
    {
        authorize('products.view');
        View::render('admin/products', [
            'title' => 'Products',
            'products' => CatalogService::adminList($request->string('q')),
            'q' => $request->string('q'),
        ], 'layouts/admin');
    }

    public function createProduct(Request $request, array $params = []): void
    {
        authorize('products.create');
        View::render('admin/product-form', [
            'title' => 'New product',
            'product' => null,
            'categories' => CatalogService::categories(false),
            'optionsText' => "Size|select|1\nRegular|0|1\nLarge|1.50|0\n---\nAdd Cheese|toggle|0\nAdd Cheese|0.80|0",
        ], 'layouts/admin');
    }

    public function storeProduct(Request $request, array $params = []): void
    {
        authorize('products.create');
        $this->saveProduct($request, null);
    }

    public function editProduct(Request $request, array $params): void
    {
        authorize('products.update');
        $product = $this->product((int) $params['id']);
        View::render('admin/product-form', [
            'title' => 'Edit product',
            'product' => $product,
            'categories' => CatalogService::categories(false),
            'optionsText' => $this->optionsText((int) $product['id']),
        ], 'layouts/admin');
    }

    public function updateProduct(Request $request, array $params): void
    {
        authorize('products.update');
        $this->saveProduct($request, (int) $params['id']);
    }

    public function deleteProduct(Request $request, array $params): void
    {
        authorize('products.delete');
        Database::update('products', ['deleted_at' => date('Y-m-d H:i:s'), 'is_available' => 0], 'id = :id', ['id' => (int) $params['id']]);
        AuditService::log('product.delete', 'product', (int) $params['id']);
        Session::flash('success', 'Product archived.');
        redirect('/admin/products');
    }

    public function toggleProduct(Request $request, array $params): void
    {
        if (!hasPermission('availability.manage') && !hasPermission('products.update')) {
            abort(403, 'You cannot change availability.');
        }
        $product = $this->product((int) $params['id']);
        $next = (int) $product['is_available'] === 1 ? 0 : 1;
        Database::update('products', ['is_available' => $next], 'id = :id', ['id' => (int) $product['id']]);
        AuditService::log('product.availability', 'product', (int) $product['id'], ['available' => $next]);
        Session::flash('success', $next ? 'Marked available.' : 'Marked unavailable.');
        redirect('/admin/products');
    }

    public function categories(Request $request, array $params = []): void
    {
        authorize('categories.manage');
        $edit = null;
        if ($request->query('edit')) {
            $edit = CatalogService::findCategory((int) $request->query('edit'));
        }
        View::render('admin/categories', [
            'title' => 'Categories',
            'categories' => CatalogService::categories(false),
            'edit' => $edit,
        ], 'layouts/admin');
    }

    public function saveCategory(Request $request, array $params = []): void
    {
        authorize('categories.manage');
        $data = $this->validate($request, [
            'name' => 'required|max:80',
            'description' => 'max:255',
        ]);
        $id = $request->int('id');
        $slug = unique_slug('categories', slugify($data['name']), $id ?: null);
        $payload = [
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?: null,
            'icon' => $request->string('icon') ?: 'fa-solid fa-utensils',
            'sort_order' => $request->int('sort_order'),
            'is_active' => $request->input('is_active') ? 1 : 0,
        ];
        try {
            $image = UploadService::store($request->file('image'), 'categories');
            if ($image) {
                $payload['image'] = $image;
            }
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            back();
        }
        if ($id) {
            Database::update('categories', $payload, 'id = :id', ['id' => $id]);
            AuditService::log('category.update', 'category', $id);
        } else {
            $id = Database::insert('categories', $payload);
            AuditService::log('category.create', 'category', $id);
        }
        Session::flash('success', 'Category saved.');
        redirect('/admin/categories');
    }

    public function deleteCategory(Request $request, array $params): void
    {
        authorize('categories.manage');
        $count = Database::fetch('SELECT COUNT(*) AS total FROM products WHERE category_id = :id AND deleted_at IS NULL', ['id' => (int) $params['id']]);
        if ((int) ($count['total'] ?? 0) > 0) {
            Session::flash('error', 'Move or archive the dishes in this category before deleting it.');
            redirect('/admin/categories');
        }
        Database::delete('categories', 'id = :id', ['id' => (int) $params['id']]);
        AuditService::log('category.delete', 'category', (int) $params['id']);
        Session::flash('success', 'Category deleted.');
        redirect('/admin/categories');
    }

    public function reviews(Request $request, array $params = []): void
    {
        authorize('products.update');
        $reviews = Database::fetchAll(
            'SELECT r.*, u.first_name, u.last_name, p.name AS product_name
             FROM reviews r INNER JOIN users u ON u.id = r.user_id INNER JOIN products p ON p.id = r.product_id
             ORDER BY r.created_at DESC LIMIT 100'
        );
        View::render('admin/reviews', ['title' => 'Reviews', 'reviews' => $reviews], 'layouts/admin');
    }

    public function deleteReview(Request $request, array $params): void
    {
        authorize('products.update');
        $review = Database::fetch('SELECT * FROM reviews WHERE id = :id', ['id' => (int) $params['id']]);
        if ($review) {
            Database::delete('reviews', 'id = :id', ['id' => (int) $review['id']]);
            CatalogService::refreshRating((int) $review['product_id']);
            AuditService::log('review.delete', 'review', (int) $review['id']);
        }
        Session::flash('success', 'Review removed.');
        redirect('/admin/reviews');
    }

    private function saveProduct(Request $request, ?int $id): void
    {
        $data = $this->validate($request, [
            'name' => 'required|max:160',
            'short_description' => 'required|max:280',
            'description' => 'required|max:5000',
            'price' => 'required|numeric',
            'category_id' => 'required|integer',
        ]);
        $price = round((float) $data['price'], 2);
        if ($price < 0) {
            Session::flash('error', 'Price cannot be negative.');
            back();
        }
        $compare = $request->string('compare_price');
        $payload = [
            'category_id' => (int) $data['category_id'],
            'name' => $data['name'],
            'slug' => unique_slug('products', slugify($request->string('slug') ?: $data['name']), $id),
            'short_description' => $data['short_description'],
            'description' => $data['description'],
            'price' => number_format($price, 2, '.', ''),
            'compare_price' => $compare === '' ? null : number_format((float) $compare, 2, '.', ''),
            'prep_time_minutes' => max(1, $request->int('prep_time_minutes', 15)),
            'spice_level' => max(0, min(3, $request->int('spice_level'))),
            'stock_qty' => $request->string('stock_qty') === '' ? null : max(0, $request->int('stock_qty')),
            'is_available' => $request->input('is_available') ? 1 : 0,
            'is_featured' => $request->input('is_featured') ? 1 : 0,
            'is_popular' => $request->input('is_popular') ? 1 : 0,
            'is_best_seller' => $request->input('is_best_seller') ? 1 : 0,
            'is_new' => $request->input('is_new') ? 1 : 0,
        ];
        try {
            $image = UploadService::store($request->file('image'), 'products');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            back();
        }
        Database::transaction(function () use ($payload, $id, $image, $request) {
            if ($id) {
                Database::update('products', $payload, 'id = :id', ['id' => $id]);
            } else {
                $id = Database::insert('products', $payload);
            }
            if ($image) {
                Database::execute('UPDATE product_images SET is_primary = 0 WHERE product_id = :id', ['id' => $id]);
                Database::insert('product_images', [
                    'product_id' => $id,
                    'path' => $image,
                    'alt_text' => $payload['name'],
                    'is_primary' => 1,
                    'sort_order' => 1,
                ]);
            }
            $this->replaceOptions($id, (string) $request->input('options_text', ''));
            AuditService::log($id ? 'product.save' : 'product.save', 'product', $id);
        });
        Session::flash('success', 'Product saved.');
        redirect('/admin/products');
    }

    private function replaceOptions(int $productId, string $text): void
    {
        Database::delete('product_options', 'product_id = :id', ['id' => $productId]);
        $blocks = preg_split('/\R---\R/', trim($text)) ?: [];
        $sort = 1;
        foreach ($blocks as $block) {
            $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', trim($block)) ?: [])));
            if (!$lines) {
                continue;
            }
            $head = array_map('trim', explode('|', array_shift($lines)));
            $optionId = Database::insert('product_options', [
                'product_id' => $productId,
                'name' => $head[0] ?? 'Option',
                'type' => in_array($head[1] ?? 'select', ['select', 'multi', 'toggle'], true) ? $head[1] : 'select',
                'is_required' => (int) ($head[2] ?? 0) === 1 ? 1 : 0,
                'sort_order' => $sort++,
            ]);
            $valueSort = 1;
            foreach ($lines as $line) {
                $parts = array_map('trim', explode('|', $line));
                Database::insert('product_option_values', [
                    'option_id' => $optionId,
                    'name' => $parts[0] ?? 'Choice',
                    'price_delta' => number_format((float) ($parts[1] ?? 0), 2, '.', ''),
                    'is_default' => (int) ($parts[2] ?? 0) === 1 ? 1 : 0,
                    'is_available' => 1,
                    'sort_order' => $valueSort++,
                ]);
            }
        }
    }

    private function optionsText(int $productId): string
    {
        $blocks = [];
        foreach (CatalogService::options($productId) as $option) {
            $lines = [$option['name'] . '|' . $option['type'] . '|' . $option['is_required']];
            foreach ($option['values'] as $value) {
                $lines[] = $value['name'] . '|' . $value['price_delta'] . '|' . $value['is_default'];
            }
            $blocks[] = implode("\n", $lines);
        }
        return implode("\n---\n", $blocks);
    }

    private function product(int $id): array
    {
        $product = CatalogService::find($id);
        if (!$product) {
            abort(404, 'Product not found.');
        }
        return $product;
    }
}
