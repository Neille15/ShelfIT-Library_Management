<?php
declare(strict_types=1);

$locErrorOpen = $error !== '' && $action === 'location-save';
$drawerLoc = [
    'kind' => $locErrorOpen ? input($_POST, 'kind') : 'sections',
    'record_id' => $locErrorOpen ? (id($_POST['record_id'] ?? null) ?: '') : '',
    'parent_id' => $locErrorOpen ? (id($_POST['parent_id'] ?? null) ?: '') : '',
    'label' => $locErrorOpen ? input($_POST, 'label') : '',
    'sort_order' => $locErrorOpen ? input($_POST, 'sort_order') : '0',
];

$cabinetCounts = [];
foreach ($layout['cabinets'] as $cab) {
    $cabinetCounts[(int) $cab['section_id']] = ($cabinetCounts[(int) $cab['section_id']] ?? 0) + 1;
}
$shelfCounts = [];
foreach ($layout['shelves'] as $sh) {
    $shelfCounts[(int) $sh['cabinet_id']] = ($shelfCounts[(int) $sh['cabinet_id']] ?? 0) + 1;
}
?>
<div class="section-header-bar">
    <p class="muted">Configure sections first, then cabinets and shelves. Click a section or cabinet to drill into its child locations.</p>
    <div class="actions">
        <button
            type="button"
            class="btn btn-primary btn-sm"
            data-drawer-open="locationDrawer"
            data-drawer-title="Add section"
            data-drawer-submit="Add section"
            data-kind="sections"
            data-record-id=""
            data-parent-id=""
            data-label=""
            data-sort-order="0">+ Add Section</button>
        <?php if ($layout['sections']): ?>
            <button
                type="button"
                class="btn btn-subtle btn-sm"
                data-drawer-open="locationDrawer"
                data-drawer-title="Add cabinet"
                data-drawer-submit="Add cabinet"
                data-kind="cabinets"
                data-record-id=""
                data-parent-id=""
                data-label=""
                data-sort-order="0">+ Add Cabinet</button>
        <?php endif; ?>
        <?php if ($layout['cabinets']): ?>
            <button
                type="button"
                class="btn btn-subtle btn-sm"
                data-drawer-open="locationDrawer"
                data-drawer-title="Add shelf"
                data-drawer-submit="Add shelf"
                data-kind="shelves"
                data-record-id=""
                data-parent-id=""
                data-label=""
                data-sort-order="0">+ Add Shelf</button>
        <?php endif; ?>
    </div>
</div>

<div class="finder-browser" data-finder-browser>
    <section class="panel finder-column" aria-labelledby="finder-sections-heading">
        <div class="finder-col-header">
            <h2 id="finder-sections-heading">Sections</h2>
            <span class="badge"><?= count($layout['sections']) ?></span>
        </div>
        <?php if (!$layout['sections']): ?>
            <p class="muted">No sections yet.</p>
        <?php else: ?>
            <ul class="finder-list">
                <li>
                    <button type="button" class="finder-filter-btn is-selected" data-finder-section="">
                        <span>All sections</span>
                        <span class="badge"><?= count($layout['cabinets']) ?> cabinets</span>
                    </button>
                </li>
                <?php foreach ($layout['sections'] as $section): ?>
                    <?php $cabCount = $cabinetCounts[(int) $section['id']] ?? 0; ?>
                    <li class="finder-item" data-finder-item="section" data-id="<?= h($section['id']) ?>">
                        <button type="button" class="finder-select-btn" data-finder-section="<?= h($section['id']) ?>">
                            <span class="finder-item-main">
                                <strong><?= h($section['label']) ?></strong>
                                <small class="muted">Order <?= h($section['sort_order']) ?> · <?= h($cabCount) ?> <?= $cabCount === 1 ? 'cabinet' : 'cabinets' ?></small>
                            </span>
                            <span aria-hidden="true">›</span>
                        </button>
                        <div class="finder-item-actions">
                            <button
                                type="button"
                                class="btn btn-subtle btn-sm"
                                data-drawer-open="locationDrawer"
                                data-drawer-title="Edit section"
                                data-drawer-submit="Save section"
                                data-kind="sections"
                                data-record-id="<?= h($section['id']) ?>"
                                data-parent-id=""
                                data-label="<?= h($section['label']) ?>"
                                data-sort-order="<?= h($section['sort_order']) ?>">Edit</button>
                            <form method="post" action="<?= h(staffProcessUrl('locations')) ?>" data-confirm="Remove section &ldquo;<?= h($section['label']) ?>&rdquo;?">
                                <?php staffForm('location-delete'); ?>
                                <input type="hidden" name="kind" value="sections">
                                <input type="hidden" name="record_id" value="<?= h($section['id']) ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="panel finder-column" aria-labelledby="finder-cabinets-heading">
        <div class="finder-col-header">
            <h2 id="finder-cabinets-heading">Cabinets</h2>
            <span class="badge" data-finder-cabinet-count><?= count($layout['cabinets']) ?></span>
        </div>
        <?php if (!$layout['cabinets']): ?>
            <p class="muted"><?= $layout['sections'] ? 'Add a cabinet inside a section.' : 'Add a section first.' ?></p>
        <?php else: ?>
            <ul class="finder-list">
                <li>
                    <button type="button" class="finder-filter-btn is-selected" data-finder-cabinet="">
                        <span>All cabinets</span>
                        <span class="badge"><?= count($layout['shelves']) ?> shelves</span>
                    </button>
                </li>
                <?php foreach ($layout['cabinets'] as $cabinet): ?>
                    <?php $shCount = $shelfCounts[(int) $cabinet['id']] ?? 0; ?>
                    <li class="finder-item" data-finder-item="cabinet" data-id="<?= h($cabinet['id']) ?>" data-section-id="<?= h($cabinet['section_id']) ?>">
                        <button type="button" class="finder-select-btn" data-finder-cabinet="<?= h($cabinet['id']) ?>">
                            <span class="finder-item-main">
                                <strong><?= h($cabinet['label']) ?></strong>
                                <small class="muted"><?= h($cabinet['section_label']) ?> · Order <?= h($cabinet['sort_order']) ?> · <?= h($shCount) ?> <?= $shCount === 1 ? 'shelf' : 'shelves' ?></small>
                            </span>
                            <span aria-hidden="true">›</span>
                        </button>
                        <div class="finder-item-actions">
                            <button
                                type="button"
                                class="btn btn-subtle btn-sm"
                                data-drawer-open="locationDrawer"
                                data-drawer-title="Edit cabinet"
                                data-drawer-submit="Save cabinet"
                                data-kind="cabinets"
                                data-record-id="<?= h($cabinet['id']) ?>"
                                data-parent-id="<?= h($cabinet['section_id']) ?>"
                                data-label="<?= h($cabinet['label']) ?>"
                                data-sort-order="<?= h($cabinet['sort_order']) ?>">Edit</button>
                            <form method="post" action="<?= h(staffProcessUrl('locations')) ?>" data-confirm="Remove cabinet &ldquo;<?= h($cabinet['label']) ?>&rdquo;?">
                                <?php staffForm('location-delete'); ?>
                                <input type="hidden" name="kind" value="cabinets">
                                <input type="hidden" name="record_id" value="<?= h($cabinet['id']) ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="panel finder-column" aria-labelledby="finder-shelves-heading">
        <div class="finder-col-header">
            <h2 id="finder-shelves-heading">Shelves</h2>
            <span class="badge" data-finder-shelf-count><?= count($layout['shelves']) ?></span>
        </div>
        <?php if (!$layout['shelves']): ?>
            <p class="muted"><?= $layout['cabinets'] ? 'Add a shelf inside a cabinet.' : 'Add a cabinet first.' ?></p>
        <?php else: ?>
            <ul class="finder-list">
                <?php foreach ($layout['shelves'] as $shelf): ?>
                    <li class="finder-item" data-finder-item="shelf" data-section-id="<?= h($shelf['section_id']) ?>" data-cabinet-id="<?= h($shelf['cabinet_id']) ?>">
                        <div class="finder-item-static">
                            <strong><?= h($shelf['label']) ?></strong>
                            <small class="muted"><?= h($shelf['section_label']) ?> → <?= h($shelf['cabinet_label']) ?> · Order <?= h($shelf['sort_order']) ?></small>
                        </div>
                        <div class="finder-item-actions">
                            <button
                                type="button"
                                class="btn btn-subtle btn-sm"
                                data-drawer-open="locationDrawer"
                                data-drawer-title="Edit shelf"
                                data-drawer-submit="Save shelf"
                                data-kind="shelves"
                                data-record-id="<?= h($shelf['id']) ?>"
                                data-parent-id="<?= h($shelf['cabinet_id']) ?>"
                                data-label="<?= h($shelf['label']) ?>"
                                data-sort-order="<?= h($shelf['sort_order']) ?>">Edit</button>
                            <form method="post" action="<?= h(staffProcessUrl('locations')) ?>" data-confirm="Remove shelf &ldquo;<?= h($shelf['label']) ?>&rdquo;?">
                                <?php staffForm('location-delete'); ?>
                                <input type="hidden" name="kind" value="shelves">
                                <input type="hidden" name="record_id" value="<?= h($shelf['id']) ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<dialog class="drawer" id="locationDrawer" aria-labelledby="locationDrawerTitle" <?= $locErrorOpen ? 'data-auto-open="true"' : '' ?>>
    <div class="drawer-header">
        <h2 id="locationDrawerTitle">Manage location</h2>
        <button type="button" class="drawer-close" data-drawer-close aria-label="Close panel">&times;</button>
    </div>
    <form method="post" action="<?= h(staffProcessUrl('locations')) ?>" class="drawer-body stack" data-validate data-location-drawer-form>
        <?php staffForm('location-save'); ?>
        <input type="hidden" name="kind" value="<?= h($drawerLoc['kind']) ?>">
        <input type="hidden" name="record_id" value="<?= h($drawerLoc['record_id']) ?>">

        <label data-location-parent-wrap <?= $drawerLoc['kind'] === 'sections' ? 'hidden' : '' ?>>
            <span data-location-parent-label><?= $drawerLoc['kind'] === 'shelves' ? 'Cabinet' : 'Section' ?></span>
            <select name="parent_id" <?= $drawerLoc['kind'] === 'sections' ? 'disabled' : 'required' ?>>
                <option value="">Select a location</option>
                <?php foreach ($layout['sections'] as $section): ?>
                    <option data-parent-kind="cabinets" value="<?= h($section['id']) ?>"
                        <?= $drawerLoc['kind'] === 'cabinets' && (string) $section['id'] === (string) $drawerLoc['parent_id'] ? 'selected' : '' ?>>
                        <?= h($section['label']) ?>
                    </option>
                <?php endforeach; ?>
                <?php foreach ($layout['cabinets'] as $cabinet): ?>
                    <option data-parent-kind="shelves" value="<?= h($cabinet['id']) ?>"
                        <?= $drawerLoc['kind'] === 'shelves' && (string) $cabinet['id'] === (string) $drawerLoc['parent_id'] ? 'selected' : '' ?>>
                        <?= h($cabinet['section_label']) ?> → <?= h($cabinet['label']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <div class="fields two-fields">
            <label>Name
                <input name="label" required maxlength="100" value="<?= h($drawerLoc['label']) ?>">
            </label>
            <label>Sort order
                <input name="sort_order" type="number" min="0" max="65535" value="<?= h($drawerLoc['sort_order']) ?>" required>
            </label>
        </div>

        <div class="drawer-footer">
            <button type="button" class="btn btn-subtle" data-drawer-close>Cancel</button>
            <button class="btn btn-primary" type="submit" data-drawer-submit-btn>Save location</button>
        </div>
    </form>
</dialog>
