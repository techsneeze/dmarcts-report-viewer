<?php
/** @var array{href:string,name:string} $theme */
/** @var array $filters */
/** @var array $initialState */
/** @var int $currentYear */
/** @var string $title */
?>
<!DOCTYPE html>
<html lang="en" class="theme-<?= htmlspecialchars($theme['name'], ENT_QUOTES) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title><?= htmlspecialchars($title, ENT_QUOTES) ?></title>
    <link id="css_stylesheet" rel="stylesheet" href="<?= htmlspecialchars($theme['href'], ENT_QUOTES) ?>">
    <link rel="stylesheet" href="dist/assets/main.css">
</head>
<body class="app-shell">
    <?php render_partial('partials/header', array('title' => $title)); ?>
    <main class="app-main" data-component="report-app">
        <?php render_partial('partials/filter-toolbar', array('filters' => $filters, 'legend' => $initialState['legend'])); ?>
        <?php render_partial('partials/report-panels'); ?>
    </main>
    <?php render_partial('partials/footer', array('currentYear' => $currentYear)); ?>
    <script type="application/json" id="app-initial-state"><?= htmlspecialchars(json_encode($initialState, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?></script>
    <script type="module" src="dist/assets/main.js"></script>
</body>
</html>
