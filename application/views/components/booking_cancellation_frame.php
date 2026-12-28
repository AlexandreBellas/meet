<?php
/**
 * Local variables.
 *
 * @var bool $manage_mode
 * @var array $appointment_data
 * @var bool $display_delete_personal_information
 */
?>

<?php if ($manage_mode): ?>
    <div id="cancel-appointment-frame" class="booking-header-bar ea-manage-bar">
        <div class="flex-fill">
            <small><?= lang('cancel_appointment_hint') ?></small>
        </div>
        <div class="text-end">
            <form id="cancel-appointment-form" method="post"
                  action="<?= site_url('booking_cancellation/of/' . $appointment_data['hash']) ?>">

                <input id="hidden-cancellation-reason" name="cancellation_reason" type="hidden">

                <button type="button" id="cancel-appointment" class="btn btn-warning btn-sm text-nowrap">
                    <i class="fas fa-trash me-2" aria-hidden="true"></i>
                    <?= lang('cancel_appointment_title') ?>
                </button>
            </form>
        </div>
    </div>
    <?php if ($display_delete_personal_information): ?>
        <div class="booking-header-bar ea-manage-bar ea-manage-bar-danger">
            <div class="flex-fill">
                <small><?= lang('delete_personal_information_hint') ?></small>
            </div>
            <div class="text-end">
                <button type="button" id="delete-personal-information" class="btn btn-danger btn-sm text-nowrap">
                    <i class="fas fa-trash me-2" aria-hidden="true"></i>
                    <?= lang('delete') ?>
                </button>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>
