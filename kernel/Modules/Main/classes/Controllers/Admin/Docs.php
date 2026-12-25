<?php
declare(strict_types=1);

namespace Kernel\Modules\Main\Controllers\Admin;

use Kernel\Modules\Main\Services\Docs as DocsService;
use Kernel\Modules\Main\View\View;

/**
 * Админка Main: встроенная документация из Markdown-файлов /docs.
 * Два раздела: пользовательский и для разработчиков.
 */
class Docs
{
    public function showUser(array $params = []): void
    {
        $this->show('user', $params);
    }

    public function showDeveloper(array $params = []): void
    {
        $this->show('developer', $params);
    }

    private function show(string $type, array $params): void
    {
        $slug = isset($params['section']) ? (string)$params['section'] : '';
        $chapter = DocsService::chapter($type, $slug);
        if ($chapter === null) {
            http_response_code(404);
            View::renderWithLayout('errors/404', [], 'kernel/Modules/Main/views', 'kernel/Modules/Main/views');
            return;
        }
        View::renderWithLayout('docs/index', [
            'type' => $type,
            'typeTitle' => DocsService::TYPES[$type],
            'chapters' => DocsService::chapters($type),
            'chapter' => $chapter,
        ], 'kernel/Modules/Main/views', 'kernel/Modules/Main/views');
    }
}
