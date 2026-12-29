<?php
/**
 * Local variables.
 *
 * @var bool $display_login_button
 * @var string $legal_notice_url
 * @var string $imprint_url
 */
?>

<div id="frame-footer" class="ea-booking-footer">
    <small class="ea-booking-footer-inner">
        <span class="footer-powered-by">
            <?php if (!empty($legal_notice_url)): ?>
                <a href="<?= e($legal_notice_url) ?>" target="_blank" rel="noopener noreferrer"><?= lang('legal_notice') ?></a>
            <?php endif; ?>

            <?php if (!empty($imprint_url)): ?>
                <?php if (!empty($legal_notice_url)): ?>
                    <span>|</span>
                <?php endif; ?>
                <a href="<?= e($imprint_url) ?>" target="_blank" rel="noopener noreferrer"><?= lang('imprint') ?></a>
            <?php endif; ?>
        </span>

        <span class="footer-options">
            <button type="button" id="select-language" class="ea-language-button">
                <i class="fas fa-language" aria-hidden="true"></i>
                <span><?= ucfirst(config('language')) ?></span>
            </button>
        </span>
    </small>
</div>
