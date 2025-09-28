<?php
/** @var string $title */
/** @var array $theme */
/** @var array $groups */
/** @var int $currentYear */
?>
<!DOCTYPE html>
<html lang="en" class="theme-<?= htmlspecialchars($theme['name'], ENT_QUOTES) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES) ?></title>
    <link id="css_stylesheet" rel="stylesheet" href="<?= htmlspecialchars($theme['href'], ENT_QUOTES) ?>">
    <link rel="stylesheet" href="dist/assets/main.css">
</head>
<body class="app-shell">
    <header class="app-header">
        <div class="app-branding">
            <img class="app-logo" src="html.png" alt="DMARC Viewer logo">
            <div>
                <h1 class="app-title"><?= htmlspecialchars($title, ENT_QUOTES) ?></h1>
                <p class="app-subtitle">Tailor default filters, theming, and accessibility preferences.</p>
            </div>
        </div>
        <nav class="app-actions" aria-label="Page actions">
            <a class="btn btn-secondary" href="dmarcts-report-viewer.php">Return to reports</a>
        </nav>
    </header>
    <main class="app-main">
        <form method="post" class="options-form" data-component="options-form">
            <?php foreach ($groups as $group): ?>
                <section class="options-group">
                    <?php if (!empty($group['title'])): ?>
                        <header class="options-group__header">
                            <h2><?= htmlspecialchars($group['title'], ENT_QUOTES) ?></h2>
                            <?php if (!empty($group['description'])): ?>
                                <p><?= $group['description']; ?></p>
                            <?php endif; ?>
                        </header>
                    <?php endif; ?>
                    <div class="options-group__fields">
                        <?php foreach ($group['fields'] as $field): ?>
                            <div class="field">
                                <label for="field-<?= htmlspecialchars($field['name'], ENT_QUOTES) ?>">
                                    <span class="field__label"><?= htmlspecialchars($field['label'], ENT_QUOTES) ?></span>
                                    <?php if (!empty($field['description'])): ?>
                                        <span class="field__description"><?= $field['description']; ?></span>
                                    <?php endif; ?>
                                </label>
                                <?php if ($field['type'] === 'select'): ?>
                                    <select id="field-<?= htmlspecialchars($field['name'], ENT_QUOTES) ?>" name="<?= htmlspecialchars($field['name'], ENT_QUOTES) ?>">
                                        <?php foreach ($field['choices'] as $value => $label): ?>
                                            <option value="<?= htmlspecialchars((string) $value, ENT_QUOTES) ?>" <?= (string) $field['value'] === (string) $value ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($label, ENT_QUOTES) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php elseif ($field['type'] === 'radio' || $field['type'] === 'checkbox'): ?>
                                    <div class="choice-list">
                                        <?php foreach ($field['choices'] as $choice): ?>
                                            <label class="choice">
                                                <input type="<?= $field['type'] === 'checkbox' ? 'checkbox' : 'radio' ?>" name="<?= htmlspecialchars($field['name'], ENT_QUOTES) ?>" value="<?= htmlspecialchars((string) $choice['value'], ENT_QUOTES) ?>" <?= (string) $field['value'] === (string) $choice['value'] ? 'checked' : '' ?>>
                                                <span><?= htmlspecialchars($choice['label'], ENT_QUOTES) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <input type="<?= $field['type'] === 'number' ? 'number' : 'text' ?>" id="field-<?= htmlspecialchars($field['name'], ENT_QUOTES) ?>" name="<?= htmlspecialchars($field['name'], ENT_QUOTES) ?>" value="<?= htmlspecialchars((string) $field['value'], ENT_QUOTES) ?>">
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
            <div class="options-actions">
                <button type="reset" class="btn btn-tertiary">Reset</button>
                <input type="submit" class="btn btn-primary" value="Save changes">
            </div>
        </form>
    </main>
    <?php render_partial('partials/footer', array('currentYear' => $currentYear)); ?>
    <script type="module" src="dist/assets/main.js"></script>
</body>
</html>
