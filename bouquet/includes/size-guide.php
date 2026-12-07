<?php
/**
 * Panduan ukuran ringkas & interaktif. Butuh: $pdo.
 * Nama ukuran dan kisaran cm diatur di Admin > Panduan Ukuran. Gambar buket tetap.
 */
$sg = size_guide_data($pdo);
$sgTiers = $sg['tiers'];
$sgCount = count($sgTiers);
$sgNoteLines = array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $sg['note']))));
$sgDefault = $sgCount > 2 ? 1 : 0;
$sgPills = ['#ffd6df', '#fff0b8', '#d5efdc', '#e6dcf7', '#ffe0cc'];
?>
<!-- panduan-ukuran v10 -->
<section class="bw-section sg-section" id="panduan-ukuran" aria-labelledby="sgTitle" data-size-guide>
    <div class="container sg-wrap">
        <div class="sg-text">
            <span class="bw-kicker">Panduan ukuran <span class="sg-spark" aria-hidden="true">✦</span></span>
            <h2 id="sgTitle">Seberapa besar buketnya?</h2>
            <?php if ($sgNoteLines): ?>
            <aside class="sg-note" aria-label="Catatan ukuran">
                <strong>Note</strong>
                <ul><?php foreach ($sgNoteLines as $line): ?><li><?= e($line) ?></li><?php endforeach; ?></ul>
            </aside>
            <?php endif; ?>
            <p class="sg-info" aria-live="polite"><span data-sg-info>Ketuk salah satu kakak di samping ya 💗</span></p>
        </div>

        <div class="sg-stage-col">
        <div class="sg-stage" role="group" aria-label="Pilih ukuran untuk melihat keterangannya">
            <?php foreach ($sgTiers as $i => $tier):
                $range = size_guide_range_label($tier);
            ?>
            <button type="button" class="sg-figure<?= $i === $sgDefault ? ' is-active' : '' ?>" data-tier="<?= (int) $i ?>" data-name="<?= e($tier['name']) ?>" data-range="<?= e($range) ?>" data-desc="<?= e($tier['desc']) ?>" data-min="<?= e((string) ($tier['min'] ?? '')) ?>" data-max="<?= e((string) ($tier['max'] ?? '')) ?>" aria-pressed="<?= $i === $sgDefault ? 'true' : 'false' ?>" style="--i: <?= (int) $i ?>; --pill: <?= e($sgPills[$i % count($sgPills)]) ?>">
                <span class="sg-pill"><?= e($tier['name']) ?></span>
                <?= size_guide_figure_svg($i, $sgCount) ?>
                <?php if ($range !== ''): ?><span class="sg-range"><?= e($range) ?></span><?php endif; ?>
            </button>
            <?php endforeach; ?>
        </div>
        <p class="sg-model-note"><span aria-hidden="true">📏</span> Perkiraan pada model setinggi <strong><?= e(format_cm((float) $sg['model_cm'])) ?> cm</strong></p>
        </div>
    </div>
</section>
