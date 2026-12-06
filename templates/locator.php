
    <div class="locator-directions <?= ($copy && $copy['shelf_id'] !== null) ? 'is-located' : 'is-unlocated' ?>">
        <svg class="locator-pin-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M10 2a6 6 0 0 0-6 6c0 4.35 4.86 9.13 5.41 9.65a.85.85 0 0 0 1.18 0C11.14 17.13 16 12.35 16 8a6 6 0 0 0-6-6Zm0 8.25A2.25 2.25 0 1 1 10 5.75a2.25 2.25 0 0 1 0 4.5Z" clip-rule="evenodd"/>
        </svg>
        <div class="locator-directions-copy">
            <span class="locator-directions-label"><?= ($copy && $copy['shelf_id'] !== null) ? 'Shelf location' : 'Location status' ?></span>
            <p><?= h($copy ? locationText($copy) : 'No physical copies are listed. Ask library staff for help.') ?></p>
        </div>
    </div>
    <?php if ($copy && $copy['shelf_id'] !== null): ?>
        <div class="locator-section-header">
            <h3><?= h($copy['section_label']) ?></h3>
            <span class="locator-legend"><span class="locator-legend-dot" aria-hidden="true"></span> Selected shelf</span>
        </div>
        <div class="shelf-map" aria-label="<?= h($copy['section_label']) ?> shelf diagram">
            <?php foreach ($locations['cabinets'] as $cabinet):
                if ($cabinet['section_id'] !== $copy['section_id']) {
                    continue;
                }
                $isSelectedCabinet = $cabinet['id'] === $copy['cabinet_id'];
                ?>
                <section class="cabinet <?= $isSelectedCabinet ? 'cabinet-selected' : '' ?>">
                    <div class="cabinet-header">
                        <h4><?= h($cabinet['label']) ?></h4>
                        <?php if ($isSelectedCabinet): ?>
                            <span class="badge badge-success">Target</span>
                        <?php endif; ?>
                    </div>
                    <ul>
                        <?php
                        $slotNumber = 0;
                        foreach ($locations['shelves'] as $shelf):
                            if ($shelf['cabinet_id'] !== $cabinet['id']) {
                                continue;
                            }
                            $slotNumber++;
                            $isSelectedShelf = $shelf['id'] === $copy['shelf_id'];
                            ?>
                            <li <?= $isSelectedShelf ? 'class="shelf-selected" aria-current="location"' : '' ?>>
                                <span class="shelf-slot-main">
                                    <span class="shelf-slot-num"><?= h($slotNumber) ?></span>
                                    <span><?= h($shelf['label']) ?></span>
                                </span>
                                <?php if ($isSelectedShelf): ?>
                                    <span class="shelf-pulse-pill">
                                        <span class="shelf-pulse-dot" aria-hidden="true"></span>
                                        Here
                                    </span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endforeach; ?>
        </div>
        <p class="muted">Ask library staff to confirm access to this copy.</p>
    <?php endif;
