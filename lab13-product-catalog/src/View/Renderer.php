<?php

declare(strict_types=1);

namespace App\View;

use App\Support\Flash;

final readonly class Renderer
{
    public function __construct(private string $basePath)
    {
        require_once dirname(__DIR__) . '/Support/helpers.php';
    }

    /**
     * Рендерит шаблон в строку и вставляет результат в layout.
     * Имя шаблона задаёт только код контроллера и проверяется по белому списку символов.
     */
    public function render(string $template, array $data = []): string
    {
        if (preg_match('~^[a-z0-9_]+(/[a-z0-9_]+)*$~D', $template) !== 1) {
            throw new \InvalidArgumentException('Недопустимое имя шаблона');
        }

        $content = $this->capture($this->basePath . '/' . $template . '.php', $data);

        return $this->capture($this->basePath . '/layout.php', [
            'content' => $content,
            'title' => (string) ($data['title'] ?? 'Магазин'),
            'flash' => Flash::consume(),
        ]);
    }

    /** Output buffering: превращает вывод PHP-шаблона в строку. */
    private function capture(string $file, array $data): string
    {
        if (!is_file($file)) {
            throw new \RuntimeException('Шаблон не найден');
        }

        $level = ob_get_level();
        ob_start();
        try {
            (static function (string $__file, array $__data): void {
                extract($__data, EXTR_SKIP);
                require $__file;
            })($file, $data);

            return (string) ob_get_clean();
        } catch (\Throwable $error) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            throw $error;
        }
    }
}
