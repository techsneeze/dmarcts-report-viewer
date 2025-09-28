<?php
/** @var string $title */
?>
<header class="app-header">
    <div class="app-branding">
        <img class="app-logo" src="html.png" alt="DMARC Viewer logo">
        <div>
            <h1 class="app-title"><?= htmlspecialchars($title, ENT_QUOTES) ?></h1>
            <p class="app-subtitle">Monitor DMARC reports with accessible insights.</p>
        </div>
    </div>
    <nav class="app-actions" aria-label="Application actions">
        <button type="button" class="btn btn-secondary" data-action="open-options">
            <span class="btn-icon" aria-hidden="true">⚙️</span>
            <span>Preferences</span>
        </button>
        <button type="button" class="btn btn-secondary" data-action="reset-filters">
            <span class="btn-icon" aria-hidden="true">🔄</span>
            <span>Reset filters</span>
        </button>
    </nav>
</header>
