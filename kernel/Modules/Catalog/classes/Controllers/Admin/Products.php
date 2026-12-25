<?php
declare(strict_types=1);

namespace Kernel\Modules\Catalog\Controllers\Admin;

use Kernel\Modules\Main\Storage\Upload;
use Kernel\Modules\Catalog\Models\Product;
use Kernel\Modules\Catalog\Models\Property;

/**
 * Админка Catalog: CRUD товаров (данные для модалки, сохранение, удаление, фото, свойства).
 */
class Products
{
    private const MAX_UPLOAD_BYTES = 5 * 1024 * 1024;

    /**
     * Данные товара для модалки каталога (JSON).
     */
    public function getProductData(array $params = []): void
    {
        $id = (int)($_GET['id'] ?? 0);

        $product = null;
        $images = [];
        $properties = [];
        if ($id) {
            $product = Product::getForModal($id);
            if ($product) {
                $images = Product::getImages($id);
                $properties = Product::getProperties($id);
            }
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['product' => $product, 'images' => $images, 'properties' => $properties], JSON_UNESCAPED_UNICODE);
    }

    public function saveProduct(array $params = []): void
    {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $data = [
            'category_id' => (int)($_POST['category_id'] ?? 0),
            'name' => $name,
            'slug' => trim($_POST['slug'] ?? '') !== '' ? $this->buildSlug((string)($_POST['slug'] ?? '')) : $this->buildSlug(\Kernel\Modules\Main\Text\Slug::make($name)),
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

        try {
            if ($id) {
                Product::updateRow($id, $data);
            } else {
                $id = Product::insertRow($data);
            }

            // Загрузка фото (лимит 5 МБ, проверка MIME, своё имя)
            if (!empty($_FILES['images']['name'][0])) {
                $this->uploadImages($id, $_FILES['images']);
            }

            // Характеристики: записи из карточки (ключ справочника + значения по типу)
            $dict = Property::listAll();
            $entries = [];
            foreach ((array)json_decode((string)($_POST['props_json'] ?? '[]'), true) as $entry) {
                $key = trim((string)($entry['key'] ?? ''));
                if ($key === '') {
                    continue;
                }
                if (!isset($dict[$key])) {
                    $dict[$key] = Property::ensure($key); // свободный ключ из старой формы — регистрируем в справочнике
                }
                $values = [];
                foreach ((array)($entry['values'] ?? []) as $value) {
                    if (Property::validateValue($dict[$key]['type'], (string)$value, $dict[$key]['options'])) {
                        $values[] = trim((string)$value);
                    }
                }
                $entries[] = ['key' => $key, 'values' => $values];
            }
            Product::setProperties($id, $entries);

            // кеш: товар, его категория и все списки устарели
            \Kernel\Modules\Main\Caching\Cache::invalidateTags('product:' . $id, 'category:' . $data['category_id'], 'catalog');

            header('Location: /admin/catalog?cat=' . $data['category_id']);
            exit;
        } catch (\Throwable $ex) {
            $this->rerenderWithError('Ошибка сохранения: ' . $ex->getMessage());
        }
    }

    public function deleteProduct(array $params = []): void
    {
        $id = (int)($_POST['id'] ?? 0);
        Product::deleteRow($id);
        // кеш: страница товара удалена, списки устарели
        \Kernel\Modules\Main\Caching\Cache::invalidateTags('product:' . $id, 'catalog');
        header('Location: /admin/catalog');
        exit;
    }

    private function uploadImages(int $productId, array $files): void
    {
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

        $count = count($files['name']);
        for ($i = 0; $i < $count; $i++) {
            $saved = Upload::accept(
                ['error' => $files['error'][$i], 'size' => $files['size'][$i], 'tmp_name' => $files['tmp_name'][$i]],
                $allowed,
                self::MAX_UPLOAD_BYTES,
                'products',
                'product-' . $productId . '-'
            );
            if ($saved !== null) {
                Product::addImage($productId, $saved['path'], $i);
            }
        }
    }

    private function buildSlug(string $text): string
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