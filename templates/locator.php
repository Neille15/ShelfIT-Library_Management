    <?php if (!$copy || $copy['shelf_id'] === null): ?>
        <p class="muted"><?= $copy ? 'Copy location has not been confirmed. Ask library staff for help.'
            : 'No physical copies are listed. Ask library staff for help.' ?></p>
    <?php else: ?>
        <p class="directions"><strong>Confirmed copy location</strong><br><?= h(locationText($copy)) ?></p>
        <?php if ($compartment = academicCompartment($copy)): ?>
            <p><a href="<?= h(url('shelf-finder.php', ['compartment' => compartmentCode($compartment)])) ?>#finder-results">Show compartment on the shelf map</a></p>
        <?php else: ?>
        <h3><?= h($copy['section_label']) ?></h3>
        <div class="shelf-map" aria-label="<?= h($copy['section_label']) ?> shelf diagram">
            <?php foreach ($locations['cabinets'] as $cabinet):
                if ($cabinet['section_id'] !== $copy['section_id']) {
                    continue;
                }
                ?>
                <section class="cabinet <?= $cabinet['id'] === $copy['cabinet_id'] ? 'cabinet-selected' : '' ?>">
                    <h4><?= h($cabinet['label']) ?></h4>
                    <ul>
                        <?php foreach ($locations['shelves'] as $shelf):
                            if ($shelf['cabinet_id'] !== $cabinet['id']) {
                                continue;
                            }
                            $selected = $shelf['id'] === $copy['shelf_id'];
                            ?>
                            <li <?= $selected ? 'class="shelf-selected" aria-current="location"' : '' ?>>
                                <?= h($shelf['label']) ?><?= $selected ? ' · Selected' : '' ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    <?php endif;
