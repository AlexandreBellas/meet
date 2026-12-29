<?php extend('layouts/booking_layout'); ?>

<?php section('content'); ?>

<?php if (empty(vars('available_services')) || empty(vars('available_providers'))): ?>

<?php component('booking_no_services_message'); ?>

<?php else: ?>

<?php
$providers = vars('available_providers');
$services = vars('available_services');
$host_name = vars('company_name');
$event_title = $services[0]['name'] ?? vars('company_name');
$host_initials = '';

if (count($providers) === 1) {
    $host_name = trim(($providers[0]['first_name'] ?? '') . ' ' . ($providers[0]['last_name'] ?? ''));
}

foreach (preg_split('/\s+/', $host_name) as $host_part) {
    if ($host_part !== '') {
        $host_initials .= strtoupper(substr($host_part, 0, 1));
    }
}

$host_initials = substr($host_initials, 0, 2) ?: '•';
$has_custom_logo = !empty(vars('company_logo'));
?>

<!-- Booking Cancellation Frame -->

<?php component('booking_cancellation_frame', [
    'manage_mode' => vars('manage_mode'),
    'appointment_data' => vars('appointment_data'),
    'display_delete_personal_information' => vars('display_delete_personal_information'),
]); ?>

<div class="ea-booking-body">
    <aside class="ea-booking-aside" aria-label="<?= e($host_name) ?>">
        <button type="button" id="button-back-2" class="ea-back-button button-back" data-step_index="2" hidden>
            <i class="fas fa-arrow-left" aria-hidden="true"></i>
            <span class="visually-hidden"><?= lang('back') ?></span>
        </button>

        <?php if ($has_custom_logo): ?>
            <img src="<?= e(vars('company_logo')) ?>" alt="" id="company-logo" class="ea-host-avatar ea-host-avatar-image">
        <?php else: ?>
            <div id="booking-host-avatar" class="ea-host-avatar" aria-hidden="true"><?= e($host_initials) ?></div>
        <?php endif; ?>

        <p class="ea-host-name" id="booking-host-name"><?= e($host_name) ?></p>
        <h1 class="ea-booking-title" id="booking-event-title"><?= e($event_title) ?></h1>

        <ul class="ea-booking-meta">
            <li>
                <i class="far fa-clock" aria-hidden="true"></i>
                <span id="booking-summary-duration">—</span>
            </li>
            <li id="booking-location-row">
                <i class="fas fa-video" aria-hidden="true"></i>
                <span id="booking-summary-location"><?= lang('meeting_details_after_confirmation') ?></span>
            </li>
            <li id="booking-datetime-row" hidden>
                <i class="far fa-calendar" aria-hidden="true"></i>
                <span id="booking-summary-datetime"></span>
            </li>
            <li id="booking-timezone-row" hidden>
                <i class="fas fa-globe" aria-hidden="true"></i>
                <span id="booking-summary-timezone"></span>
            </li>
        </ul>
        <div id="service-description" class="ea-service-description"></div>
        <span class="display-booking-selection visually-hidden"></span>
    </aside>

    <div class="ea-booking-main">
        <?php component('booking_time_step', [
            'available_services' => vars('available_services'),
            'grouped_timezones' => vars('grouped_timezones'),
        ]); ?>

        <?php component('booking_info_step', [
            'manage_mode' => vars('manage_mode'),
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
