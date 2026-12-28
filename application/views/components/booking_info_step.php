<?php
/**
 * Local variables.
 *
 * @var bool $manage_mode
 * @var string $display_notes
 * @var string $require_notes
 * @var string $display_terms_and_conditions
 * @var string $display_privacy_policy
 */
?>

<div id="wizard-frame-2" class="wizard-frame ea-wizard-frame" hidden>
    <div class="frame-container">
        <h2 class="frame-title"><?= lang('customer_information') ?></h2>

        <div class="ea-details-layout">
            <div class="ea-details-form">
                <div class="mb-3">
                    <label for="customer-name" class="form-label">
                        <?= lang('name') ?>
                        <span class="text-danger">*</span>
                    </label>
                    <input type="text" id="customer-name" autocomplete="name" class="required form-control" maxlength="220"/>
                    <input type="hidden" id="first-name"/>
                    <input type="hidden" id="last-name"/>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">
                        <?= lang('email') ?>
                        <span class="text-danger">*</span>
                    </label>
                    <input type="email" id="email" autocomplete="email" class="required form-control" maxlength="120"/>
                </div>

                <?php if ($display_notes): ?>
                    <div class="mb-3">
                        <label for="notes" class="form-label">
                            <?= lang('notes') ?>
                            <?php if ($require_notes): ?>
                                <span class="text-danger">*</span>
                            <?php endif; ?>
                        </label>
                        <textarea id="notes" maxlength="500"
                                  class="<?= $require_notes ? 'required' : '' ?> form-control" rows="4"></textarea>
                    </div>
                <?php endif; ?>

                <p id="form-message" class="text-danger small mb-0" hidden></p>
            </div>

            <aside class="ea-details-summary" aria-live="polite">
                <h3 class="ea-summary-heading"><?= lang('appointment_confirmation') ?></h3>
                <div id="appointment-details"></div>
                <div id="customer-details" class="mt-3"></div>
            </aside>
        </div>

        <?php if (setting('require_captcha')): ?>
            <?php if (setting('altcha_enabled') === '1'): ?>
                <div class="ea-captcha mt-3">
                    <div id="altcha-widget" class="altcha-widget mb-2"></div>
                    <input type="hidden" id="altcha-payload" value="">
                    <span id="altcha-hint" class="help-block text-danger small" style="opacity:0">&nbsp;</span>
                </div>
            <?php else: ?>
                <div class="ea-captcha mt-3">
                    <label class="captcha-title form-label" for="captcha-text">
                        CAPTCHA
                        <button type="button" class="btn btn-link text-dark text-decoration-none py-0" aria-label="Refresh CAPTCHA">
                            <i class="fas fa-sync-alt" aria-hidden="true"></i>
                        </button>
                    </label>
                    <img class="captcha-image mb-3 rounded" src="<?= site_url('captcha') ?>" alt="CAPTCHA">
                    <input id="captcha-text" class="captcha-text form-control" type="text" value="" autocomplete="off"/>
                    <span id="captcha-hint" class="help-block text-danger small" style="opacity:0">&nbsp;</span>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <div class="ea-consent mt-3">
            <?php if ($display_terms_and_conditions): ?>
                <div class="form-check mb-2">
                    <input type="checkbox" class="required form-check-input" id="accept-to-terms-and-conditions">
                    <label class="form-check-label" for="accept-to-terms-and-conditions">
                        <?= strtr(lang('read_and_agree_to_terms_and_conditions'), [
                            '{$link}' => '<a href="#" data-bs-toggle="modal" data-bs-target="#terms-and-conditions-modal">',
                            '{/$link}' => '</a>',
                        ]) ?>
                    </label>
                </div>
            <?php endif; ?>

            <?php if ($display_privacy_policy): ?>
                <div class="form-check mb-2">
                    <input type="checkbox" class="required form-check-input" id="accept-to-privacy-policy">
                    <label class="form-check-label" for="accept-to-privacy-policy">
                        <?= strtr(lang('read_and_agree_to_privacy_policy'), [
                            '{$link}' => '<a href="#" data-bs-toggle="modal" data-bs-target="#privacy-policy-modal">',
                            '{/$link}' => '</a>',
                        ]) ?>
                    </label>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="command-buttons ea-command-buttons">
        <button type="button" id="button-back-2" class="btn button-back btn-outline-secondary" data-step_index="2">
            <i class="fas fa-chevron-left me-2" aria-hidden="true"></i>
            <?= lang('back') ?>
        </button>
        <form id="book-appointment-form" method="post">
            <button id="book-appointment-submit" type="button" class="btn btn-primary">
                <i class="fas fa-check me-2" aria-hidden="true"></i>
                <?= !empty($manage_mode) ? lang('update') : lang('confirm') ?>
            </button>
            <input type="hidden" name="csrfToken"/>
            <input type="hidden" name="post_data"/>
        </form>
    </div>
</div>
