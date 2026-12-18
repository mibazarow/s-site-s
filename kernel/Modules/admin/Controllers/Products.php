<?php
declare(strict_types=1);

namespace Kernel\Modules\admin\Controllers;

use Kernel\Core\Auth;
use Kernel\Core\Csrf;
use Kernel\Core\Database;
use Kernel\Core\View;

class Products
{
    public function index(array $params = []): void
    {
        Auth::requireAdmin();

        $products = Database::conn()->query(
            'SELECT p.*, c.name AS category_name,
                    (SELECT path FROM product_images WHERE product_id = p.id ORDER BY sort LIMIT 1) AS image
             FROM products p LEFT JOIN categories c ON c.id = p.category_id
             ORDER BY p.id DESC LIMIT 200'
        )->fetchAll();

        View::render('products/index', ['products' => $products], 'kernel/Modules/admin/views');
    }

    /**
     * Данные товара для модалки каталога (JSON).
     */
    public function data(array $params = []): void
    {
        Auth::requireAdmin();

        $id = (int)($_GET['id'] ?? 0);
        $pdo = Database::conn();

        $product = null;
        $images = [];
        $properties = [];
        if ($id) {
            $stmt = $pdo->prepare('SELECT id, category_id, name, slug, price, quantity, description_short, description_full, meta_title, meta_description, show_on_tree, is_active FROM products WHERE id = ?');
            $stmt->execute([$id]);
            $product = $stmt->fetch() ?: null;
            if ($product) {
                $stmt = $pdo->prepare('SELECT path FROM product_images WHERE product_id = ? ORDER BY sort');
                $stmt->execute([$id]);
                $images = array_column($stmt->fetchAll(), 'path');
                $stmt = $pdo->prepare('SELECT prop_key, prop_value FROM product_properties WHERE product_id = ? ORDER BY prop_key');
                $stmt->execute([$id]);
                $properties = $stmt->fetchAll();
            }
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['product' => $product, 'images' => $images, 'properties' => $properties], JSON_UNESCAPED_UNICODE);
    }

    public function save(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $data = [
            'category_id' => (int)($_POST['category_id'] ?? 0),
            'name' => $name,
            'slug' => trim($_POST['slug'] ?? '') !== '' ? $this->slug((string)($_POST['slug'] ?? '')) : $this->slug(translit($name)),
            'price' => (float)str_replace(',', '.', (string)($_POST['price'] ?? '0')),
            'quantity' => (int)($_POST['quantity'] ?? 0),
            'description_short' => trim($_POST['description_short'] ?? ''),
            'description_full' => trim($_POST['description_full'] ?? ''),
            'meta_title' => trim($_POST['meta_title'] ?? ''),
            'meta_description' => trim($_POST['meta_description'] ?? ''),
            'show_on_tree' => isset($_POST['show_on_tree']) ? 1 : 0,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];

        if ($data['name'] === '' || $data['category_id'] === 0) {
            $this->rerenderWithError('Заполните название и категорию');
            return;
        }

        $pdo = Database::conn();
        try {
            if ($id) {
                $stmt = $pdo->prepare(
                    'UPDATE products SET category_id=?, name=?, slug=?, price=?, quantity=?, description_short=?, description_full=?, meta_title=?, meta_description=?, show_on_tree=?, is_active=? WHERE id=?'
                );
                $stmt->execute([...array_values($data), $id]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO products (category_id, name, slug, price, quantity, description_short, description_full, meta_title, meta_description, show_on_tree, is_active)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute(array_values($data));
                $id = (int)$pdo->lastInsertId();
            }

            // Загрузка фото (лимит 5 МБ, проверка MIME, своё имя)
            if (!empty($_FILES['images']['name'][0])) {
                $this->uploadImages($id, $_FILES['images']);
            }

            // Характеристики: ключ=значение построчно
            $pdo->prepare('DELETE FROM product_properties WHERE product_id = ?')->execute([$id]);
            $keys = $_POST['prop_key'] ?? [];
            $values = $_POST['prop_value'] ?? [];
            $stmtProp = $pdo->prepare('INSERT INTO product_properties (product_id, prop_key, prop_value) VALUES (?, ?, ?)');
            foreach ((array)$keys as $i => $key) {
                $key = trim((string)$key);
                $value = trim((string)($values[$i] ?? ''));
                if ($key !== '' && $value !== '') {
                    $stmtProp->execute([$id, $key, $value]);
                }
            }

            header('Location: /admin/catalog?cat=' . $data['category_id']);
            exit;
        } catch (\Throwable $ex) {
            $this->rerenderWithError('Ошибка сохранения: ' . $ex->getMessage());
        }
    }

    public function delete(array $params = []): void
    {
        Auth::requireAdmin();
        if (!Csrf::check($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Неверный CSRF-токен');
        }

        $id = (int)($_POST['id'] ?? 0);
        Database::conn()->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
        header('Location: /admin/catalog');
        exit;
    }

    private function uploadImages(int $productId, array $files): void
    {
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        $dir = APP_ROOT . '/storage/uploads/products';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $count = count($files['name']);
        for ($i = 0; $i < $count; $i++) {
            if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                continue;
            }
            if ($files['size'][$i] > 5 * 1024 * 1024) {
                continue;
            }
            $mime = mime_content_type($files['tmp_name'][$i]);
            if (!isset($allowed[$mime])) {
                continue;
            }
            $name = 'product-' . $productId . '-' . bin2hex(random_bytes(6)) . '.' . $allowed[$mime];
            if (move_uploaded_file($files['tmp_name'][$i], $dir . '/' . $name)) {
                $path = '/uploads/products/' . $name;
                Database::conn()->prepare('INSERT INTO product_images (product_id, path, sort) VALUES (?, ?, ?)')
                    ->execute([$productId, $path, $i]);
            }
        }
    }

    private function slug(string $text): string
    {
        $text = mb_strtolower(trim($text));
        $text = strtr($text, ['ё' => 'e', 'ъ' => '', 'ь' => '', ' ' => '-', '—' => '-']);
        $text = (string)preg_replace('/[^a-z0-9-]+/', '-', $text);
        return trim($text, '-') ?: 'tovar';
    }

    private function rerenderWithError(string $error): void
    {
        $cat = (int)($_POST['category_id'] ?? 0);
        header('Location: /admin/catalog?cat=' . $cat . '&cerr=' . rawurlencode($error));
        exit;
    }
}