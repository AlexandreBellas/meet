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
            Powered By
            <a href="https://easyappointments.org" target="_blank" rel="noopener noreferrer">Easy!Appointments</a>

            <?php if (!empty($legal_notice_url)): ?>
                <span>|</span>
                <a href="<?= e($legal_notice_url) ?>" target="_blank" rel="noopener noreferrer"><?= lang('legal_notice') ?></a>
            <?php endif; ?>

            <?php if (!empty($imprint_url)): ?>
                <span>|</span>
                <a href="<?= e($imprint_url) ?>" target="_blank" rel="noopener noreferrer"><?= lang('imprint') ?></a>
            <?php endif; ?>
        </span>

        <span class="footer-options">
            <button type="button" id="select-language" class="badge bg-secondary border-0">
                <i class="fas fa-language me-2" aria-hidden="true"></i>
                <?= ucfirst(config('language')) ?>
            </button>

            <?php if ($display_login_button): ?>
                <a class="backend-link badge bg-primary text-decoration-none"
                   href="<?= session('user_id') ? site_url('calendar') : site_url('login') ?>">
                    <i class="fas fa-sign-in-alt me-2" aria-hidden="true"></i>
                    <?= session('user_id') ? lang('backend_section') : lang('login') ?>
                </a>
            <?php endif; ?>
        </span>
    </small>
</div>
