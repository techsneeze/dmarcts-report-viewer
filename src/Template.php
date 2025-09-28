<?php
declare(strict_types=1);

/**
 * Lightweight template renderer using scoped includes.
 */
function render_template(string $template, array $data = []): string
{
    $templatePath = __DIR__ . '/../templates/' . $template . '.php';
    if (!is_file($templatePath)) {
        throw new InvalidArgumentException(sprintf('Template "%s" not found.', $template));
    }

    extract($data, EXTR_SKIP);

    ob_start();
    include $templatePath;

    return (string) ob_get_clean();
}

function render_partial(string $template, array $data = []): void
{
    echo render_template($template, $data);
}
