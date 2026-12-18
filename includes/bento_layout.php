<?php
declare(strict_types=1);

/**
 * Distribución Bento 6x6 (36 celdas exactas, sin huecos) compartida entre
 * calendar.php, demo.php y view.php.
 */
function bento_calendar_tiles(): array
{
    return [
        ['day' => 7,  'size' => '1x1', 'style' => 'cream'],
        ['day' => 15, 'size' => '1x1', 'style' => 'dark'],
        ['day' => 1,  'size' => '2x1', 'style' => 'red'],
        ['day' => 22, 'size' => '1x1', 'style' => 'cream'],
        ['day' => 6,  'size' => '1x1', 'style' => 'red'],

        ['day' => 24, 'size' => '2x2', 'style' => 'gold'],
        ['day' => 4,  'size' => '1x1', 'style' => 'cream'],
        ['day' => 19, 'size' => '1x2', 'style' => 'cream'],
        ['day' => 9,  'size' => '2x1', 'style' => 'red'],

        ['day' => 20, 'size' => '1x1', 'style' => 'dark'],
        ['day' => 18, 'size' => '1x1', 'style' => 'cream'],
        ['day' => 2,  'size' => '1x1', 'style' => 'cream'],

        ['day' => 5,  'size' => '1x1', 'style' => 'red'],
        ['day' => 16, 'size' => '1x1', 'style' => 'cream'],
        ['day' => 11, 'size' => '2x1', 'style' => 'red'],
        ['day' => 3,  'size' => '1x2', 'style' => 'dark'],
        ['day' => 23, 'size' => '1x1', 'style' => 'cream'],

        ['day' => 8,  'size' => '1x1', 'style' => 'cream'],
        ['day' => 14, 'size' => '1x1', 'style' => 'red'],
        ['day' => 12, 'size' => '1x2', 'style' => 'dark'],
        ['day' => 17, 'size' => '1x1', 'style' => 'cream'],
        ['day' => 21, 'size' => '1x2', 'style' => 'red'],

        ['day' => 10, 'size' => '2x1', 'style' => 'dark'],
        ['day' => 13, 'size' => '2x1', 'style' => 'cream'],
    ];
}

/**
 * Renderiza el HTML de la cuadrícula Bento de 24 regalos.
 */
function render_bento_grid(): void
{
    foreach (bento_calendar_tiles() as $tile):
        $i = $tile['day'];
        $size = $tile['size'];
        $style = $tile['style'];
        ?>
        <div
          class="gift size-<?= e($size) ?> is-locked"
          data-day="<?= $i ?>"
          data-style="<?= e($style) ?>"
          role="button"
          tabindex="0"
          aria-label="Regalo del día <?= $i ?>"
        >
          <div class="gift-inside">
            <img class="gift-thumb" src="" alt="" hidden>
            <div class="gift-inside-fallback" aria-hidden="true">
              <span class="gift-inside-icon">✨</span>
              <span class="gift-inside-type"></span>
            </div>
            <span class="gift-day-chip">Día <?= $i ?></span>
          </div>

          <div class="gift-wrap" aria-hidden="true">
            <div class="gift-paper"></div>
            <div class="gift-ribbon-v"></div>
            <div class="gift-ribbon-h"></div>
            <div class="gift-bow">
              <span class="bow-loop bow-left"></span>
              <span class="bow-loop bow-right"></span>
              <span class="bow-knot"></span>
            </div>
            <?php if ($i === 24): ?>
              <span class="gift-grand-badge">EL GRAN DÍA</span>
              <span class="gift-gold-stars">✦</span>
            <?php endif; ?>
            <div class="gift-number"><?= $i ?></div>
            <div class="gift-status-label"></div>
          </div>
        </div>
        <?php
    endforeach;
}
