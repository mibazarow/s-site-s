<?php
declare(strict_types=1);

namespace Kernel\Modules\Catalog\Controllers\Admin;

use Kernel\Modules\Catalog\Models\Property;

/**
 * Админка Catalog: создание свойства справочника прямо из карточки товара
 * (AJAX-формат, как /korzina/add: POST + csrf_json, ответ — JSON).
 */
class Properties
{
    public function create(array $params = []): void
    {
        $name = trim((string)($_POST['name'] ?? ''));
        $type = (string)($_POST['type'] ?? 'string');
        $options = array_map('trim', explode(',', (string)($_POST['options'] ?? '')));

        if ($name === '' || mb_strlen($name) > 100) {
            $this->respond(['error' => 'Введите название свойства (до 100 символов)'], 400);
            return;
        }
        if (!in_array($type, Property::TYPES, true)) {
            $type = 'string';
        }
        if ($type === 'checkbox' && count(array_filter($options)) === 0) {
            $this->respond(['error' => 'Для списка множественного укажите значения через запятую'], 400);
            return;
        }

        $prop = Property::ensure($name, $type, $options);
        $this->respond(['prop_key' => $name, 'prop_type' => $prop['type'], 'options' => $prop['options']]);
    }

    private function respond(array $data, int $code = 200): void
    {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($code);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
