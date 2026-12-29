<?php extend('layouts/booking_layout'); ?>

<?php section('content'); ?>

<?php
$company_name = (string) vars('company_name');
$company_logo = (string) vars('company_logo');
$meetings = vars('meetings') ?: [];
$initials = '';

foreach (preg_split('/\s+/', $company_name) as $part) {
    if ($part !== '') {
        $initials .= strtoupper(substr($part, 0, 1));
    }
}

$initials = substr($initials, 0, 2) ?: '•';
?>

<div class="ea-meeting-types">
    <div class="ea-meeting-types-host">
        <?php if ($company_logo !== ''): ?>
            <img src="<?= e($company_logo) ?>" alt="" class="ea-host-avatar ea-host-avatar-image">
        <?php else: ?>
            <div class="ea-host-avatar" aria-hidden="true"><?= e($initials) ?></div>
        <?php endif; ?>
        <p class="ea-host-name"><?= e($company_name) ?></p>
        <h1 class="ea-booking-title"><?= lang('choose_a_meeting') ?></h1>
    </div>

    <?php if (empty($meetings)): ?>
        <p class="ea-meeting-types-empty"><?= lang('no_available_service_providers_message') ?></p>
    <?php else: ?>
        <ul class="ea-meeting-type-list">
            <?php foreach ($meetings as $meeting): ?>
                <li>
                    <a class="ea-meeting-type" href="<?= e($meeting['url']) ?>">
                        <span class="ea-meeting-type-name"><?= e($meeting['name']) ?></span>
                        <span class="ea-meeting-type-duration">
                            <i class="fas fa-clock" aria-hidden="true"></i>
                            <?= e((string) $meeting['duration']) ?> <?= lang('minutes') ?>
                        </span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<?php end_section('content'); ?>
