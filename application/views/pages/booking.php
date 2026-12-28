<?php extend('layouts/booking_layout'); ?>

<?php section('content'); ?>

<?php if (empty(vars('available_services')) || empty(vars('available_providers'))): ?>

<?php component('booking_no_services_message'); ?>

<?php else: ?>

<!-- Booking Cancellation Frame -->

<?php component('booking_cancellation_frame', [
    'manage_mode' => vars('manage_mode'),
    'appointment_data' => vars('appointment_data'),
    'display_delete_personal_information' => vars('display_delete_personal_information'),
]); ?>

<div class="ea-booking-body">
    <aside class="ea-booking-aside" aria-label="<?= e(vars('company_name')) ?>">
        <p class="ea-booking-kicker"><?= e(vars('company_name')) ?></p>
        <h1 class="ea-booking-title display-booking-selection">
            <?= lang('service') ?> │ <?= lang('provider') ?>
        </h1>
        <ul class="ea-booking-meta">
            <li>
                <i class="fas fa-clock" aria-hidden="true"></i>
                <span id="booking-summary-duration">—</span>
            </li>
            <li>
                <i class="fas fa-calendar-day" aria-hidden="true"></i>
                <span id="booking-summary-datetime"><?= lang('appointment_date_and_time') ?></span>
            </li>
            <li>
                <i class="fas fa-globe" aria-hidden="true"></i>
                <span id="booking-summary-timezone"><?= lang('timezone') ?></span>
            </li>
        </ul>
        <div id="service-description" class="ea-service-description"></div>
    </aside>

    <div class="ea-booking-main">
        <!-- Step 1: choices (when needed) + date and time -->

        <?php component('booking_time_step', [
            'available_services' => vars('available_services'),
            'grouped_timezones' => vars('grouped_timezones'),
        ]); ?>

        <!-- Step 2: details and confirmation -->

        <?php component('booking_info_step', [
            'manage_mode' => vars('manage_mode'),
            'display_first_name' => vars('display_first_name'),
            'require_first_name' => vars('require_first_name'),
            'display_last_name' => vars('display_last_name'),
            'require_last_name' => vars('require_last_name'),
            'display_email' => vars('display_email'),
            'require_email' => vars('require_email'),
            'display_phone_number' => vars('display_phone_number'),
            'require_phone_number' => vars('require_phone_number'),
            'display_address' => vars('display_address'),
            'require_address' => vars('require_address'),
            'display_city' => vars('display_city'),
            'require_city' => vars('require_city'),
            'display_zip_code' => vars('display_zip_code'),
            'require_zip_code' => vars('require_zip_code'),
            'display_notes' => vars('display_notes'),
            'require_notes' => vars('require_notes'),
            'display_terms_and_conditions' => vars('display_terms_and_conditions'),
            'display_privacy_policy' => vars('display_privacy_policy'),
        ]); ?>
    </div>
</div>

<?php endif; ?>

<?php end_section('content'); ?>

<?php section('scripts'); ?>

<script src="<?= asset_url('assets/js/utils/lang.js') ?>"></script>
<script src="<?= asset_url('assets/js/utils/ui.js') ?>"></script>
<script src="<?= asset_url('assets/js/http/booking_http_client.js') ?>"></script>
<script src="<?= asset_url('assets/js/pages/booking.js') ?>"></script>

<?php end_section('scripts'); ?>
