<?php
/**
 * Local variables.
 *
 * @var string $company_name
 */
?>

<div id="header" class="ea-booking-header">
    <div id="company-name" class="ea-booking-brand">
        <img src="<?= e(vars('company_logo') ?: base_url('assets/img/logo.png')) ?>" alt="" id="company-logo">
        <span><?= e($company_name) ?></span>
    </div>

    <ol id="steps" class="ea-booking-steps" aria-label="<?= lang('appointment_confirmation') ?>">
        <li id="step-1" class="book-step ea-step active-step" aria-current="step">
            <span class="ea-step-index">1</span>
            <span class="ea-step-label"><?= lang('appointment_date_and_time') ?></span>
        </li>
        <li id="step-2" class="book-step ea-step">
            <span class="ea-step-index">2</span>
            <span class="ea-step-label"><?= lang('customer_information') ?></span>
        </li>
    </ol>
</div>
