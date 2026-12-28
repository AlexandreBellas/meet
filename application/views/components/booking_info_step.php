<?php
/**
 * Local variables.
 *
 * @var bool $manage_mode
 * @var string $display_first_name
 * @var string $require_first_name
 * @var string $display_last_name
 * @var string $require_last_name
 * @var string $display_email
 * @var string $require_email
 * @var string $display_phone_number
 * @var string $require_phone_number
 * @var string $display_address
 * @var string $require_address
 * @var string $display_city
 * @var string $require_city
 * @var string $display_zip_code
 * @var string $require_zip_code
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
                <div class="row">
                    <div class="col-12 col-md-6 field-col">
                        <?php if ($display_first_name): ?>
                            <div class="mb-3">
                                <label for="first-name" class="form-label">
                                    <?= lang('first_name') ?>
                                    <?php if ($require_first_name): ?>
                                        <span class="text-danger">*</span>
                                    <?php endif; ?>
                                </label>
                                <input type="text" id="first-name" autocomplete="given-name"
                                       class="<?= $require_first_name ? 'required' : '' ?> form-control" maxlength="100"/>
                            </div>
                        <?php endif; ?>

                        <?php if ($display_last_name): ?>
                            <div class="mb-3">
                                <label for="last-name" class="form-label">
                                    <?= lang('last_name') ?>
                                    <?php if ($require_last_name): ?>
                                        <span class="text-danger">*</span>
                                    <?php endif; ?>
                                </label>
                                <input type="text" id="last-name" autocomplete="family-name"
                                       class="<?= $require_last_name ? 'required' : '' ?> form-control" maxlength="120"/>
                            </div>
                        <?php endif; ?>

                        <?php if ($display_email): ?>
                            <div class="mb-3">
                                <label for="email" class="form-label">
                                    <?= lang('email') ?>
                                    <?php if ($require_email): ?>
                                        <span class="text-danger">*</span>
                                    <?php endif; ?>
                                </label>
                                <input type="email" id="email" autocomplete="email"
                                       class="<?= $require_email ? 'required' : '' ?> form-control" maxlength="120"/>
                            </div>
                        <?php endif; ?>

                        <?php if ($display_phone_number): ?>
                            <div class="mb-3">
                                <label for="phone-number" class="form-label">
                                    <?= lang('phone_number') ?>
                                    <?php if ($require_phone_number): ?>
                                        <span class="text-danger">*</span>
                                    <?php endif; ?>
                                </label>
                                <input type="tel" id="phone-number" autocomplete="tel" maxlength="60"
                                       class="<?= $require_phone_number ? 'required' : '' ?> form-control"/>
                            </div>
                        <?php endif; ?>

                        <?php component('custom_fields'); ?>
                    </div>

                    <div class="col-12 col-md-6 field-col">
                        <?php if ($display_address): ?>
                            <div class="mb-3">
                                <label for="address" class="form-label">
                                    <?= lang('address') ?>
                                    <?php if ($require_address): ?>
                                        <span class="text-danger">*</span>
                                    <?php endif; ?>
                                </label>
                                <input type="text" id="address" autocomplete="street-address"
                                       class="<?= $require_address ? 'required' : '' ?> form-control" maxlength="120"/>
                            </div>
                        <?php endif; ?>
                        <?php if ($display_city): ?>
                            <div class="mb-3">
                                <label for="city" class="form-label">
                                    <?= lang('city') ?>
                                    <?php if ($require_city): ?>
                                        <span class="text-danger">*</span>
                                    <?php endif; ?>
                                </label>
                                <input type="text" id="city" autocomplete="address-level2"
                                       class="<?= $require_city ? 'required' : '' ?> form-control" maxlength="120"/>
                            </div>
                        <?php endif; ?>
                        <?php if ($display_zip_code): ?>
                            <div class="mb-3">
                                <label for="zip-code" class="form-label">
                                    <?= lang('zip_code') ?>
                                    <?php if ($require_zip_code): ?>
                                        <span class="text-danger">*</span>
                                    <?php endif; ?>
                                </label>
                                <input type="text" id="zip-code" autocomplete="postal-code"
                                       class="<?= $require_zip_code ? 'required' : '' ?> form-control" maxlength="120"/>
                            </div>
                        <?php endif; ?>
                        <?php if ($display_notes): ?>
                            <div class="mb-3">
                                <label for="notes" class="form-label">
                                    <?= lang('notes') ?>
                                    <?php if ($require_notes): ?>
                                        <span class="text-danger">*</span>
                                    <?php endif; ?>
                                </label>
                                <textarea id="notes" maxlength="500"
                                          class="<?= $require_notes ? 'required' : '' ?> form-control" rows="3"></textarea>
                            </div>
                        <?php endif; ?>

                        <?php if (!$manage_mode): ?>
                        <div class="mb-3">
                            <div class="form-check">
                                <input type="checkbox" id="remember-me" class="form-check-input">
                                <label for="remember-me" class="form-check-label">
                                    <?= lang('remember_me') ?>
                                </label>
                            </div>
                            <div class="form-text"><?= lang('remember_me_hint') ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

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
