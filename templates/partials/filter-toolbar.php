<?php
/** @var array $filters */
/** @var array $legend */
?>
<section class="filter-toolbar" aria-label="Report filters">
    <form id="filter-form" class="filter-form" data-component="filter-form">
        <div class="filter-group">
            <label for="filter-domain">Domain</label>
            <select id="filter-domain" name="domain">
                <option value="all">[all]</option>
                <?php foreach ($filters['domains'] as $value): ?>
                    <option value="<?= htmlspecialchars($value, ENT_QUOTES) ?>"><?= htmlspecialchars($value, ENT_QUOTES) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <label for="filter-organisation">Reporter</label>
            <select id="filter-organisation" name="organisation">
                <option value="all">[all]</option>
                <?php foreach ($filters['organisations'] as $value): ?>
                    <option value="<?= htmlspecialchars($value, ENT_QUOTES) ?>"><?= htmlspecialchars($value, ENT_QUOTES) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <label for="filter-period">Month</label>
            <select id="filter-period" name="period">
                <option value="all">[all]</option>
                <?php foreach ($filters['periods'] as $value): ?>
                    <option value="<?= htmlspecialchars($value, ENT_QUOTES) ?>"><?= htmlspecialchars($value, ENT_QUOTES) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <label for="filter-dmarc">DMARC result</label>
            <select id="filter-dmarc" name="dmarc">
                <?php foreach ($filters['dmarc'] as $option): ?>
                    <option value="<?= htmlspecialchars($option['value'], ENT_QUOTES) ?>" data-color="<?= htmlspecialchars($option['color'] ?? '', ENT_QUOTES) ?>">
                        <?= htmlspecialchars($option['label'], ENT_QUOTES) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <label for="filter-status">Report status</label>
            <select id="filter-status" name="status">
                <?php foreach ($filters['statuses'] as $option): ?>
                    <option value="<?= htmlspecialchars($option['value'], ENT_QUOTES) ?>" data-color="<?= htmlspecialchars($option['color'] ?? '', ENT_QUOTES) ?>">
                        <?= htmlspecialchars($option['label'], ENT_QUOTES) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group filter-group--actions">
            <button type="submit" class="btn btn-primary">
                <span class="btn-icon" aria-hidden="true">📄</span>
                <span>Load reports</span>
            </button>
        </div>
    </form>
    <aside class="status-legend" aria-label="Status legend">
        <h2>Status legend</h2>
        <ul>
            <?php foreach ($legend as $item): ?>
                <li>
                    <span class="status-badge status-badge--<?= htmlspecialchars($item['color'], ENT_QUOTES) ?>" aria-hidden="true"></span>
                    <span class="status-label">
                        <span class="status-label__name"><?= htmlspecialchars($item['label'], ENT_QUOTES) ?></span>
                        <span class="status-label__description"><?= htmlspecialchars($item['status'], ENT_QUOTES) ?></span>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    </aside>
</section>
