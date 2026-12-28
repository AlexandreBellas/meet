<?php
/**
 * Local variables.
 *
 * @var array $available_services
 * @var array $grouped_timezones
 */
?>

<div id="wizard-frame-1" class="wizard-frame ea-wizard-frame">
    <div class="frame-container">
        <h2 class="frame-title"><?= lang('appointment_date_and_time') ?></h2>

        <div id="booking-choices" class="ea-booking-choices" hidden>
            <div class="ea-choice-field">
                <label for="select-service" class="form-label"><?= lang('service') ?></label>
                <select id="select-service" class="form-select">
                    <option value=""><?= lang('please_select') ?></option>
                    <?php
                    $has_category = false;
                    foreach ($available_services as $service) {
                        if (!empty($service['service_category_id'])) {
                            $has_category = true;
                            break;
                        }
                    }

                    if ($has_category) {
                        $grouped_services = [];

                        foreach ($available_services as $service) {
                            if (!empty($service['service_category_id'])) {
                                if (!isset($grouped_services[$service['service_category_name']])) {
                                    $grouped_services[$service['service_category_name']] = [];
                                }

                                $grouped_services[$service['service_category_name']][] = $service;
                            }
                        }

                        $grouped_services['uncategorized'] = [];
                        foreach ($available_services as $service) {
                            if ($service['service_category_id'] == null) {
                                $grouped_services['uncategorized'][] = $service;
                            }
                        }

                        foreach ($grouped_services as $key => $group) {
                            $group_label =
                                $key !== 'uncategorized' ? $group[0]['service_category_name'] : 'Uncategorized';

                            if (count($group) > 0) {
                                echo '<optgroup label="' . e($group_label) . '">';
                                foreach ($group as $service) {
                                    echo '<option value="' . $service['id'] . '">' . e($service['name']) . '</option>';
                                }
                                echo '</optgroup>';
                            }
                        }
                    } else {
                        foreach ($available_services as $service) {
                            echo '<option value="' . $service['id'] . '">' . e($service['name']) . '</option>';
                        }
                    }
                    ?>
                </select>
            </div>

            <div class="ea-choice-field" id="provider-choice" hidden>
                <label for="select-provider" class="form-label"><?= lang('provider') ?></label>
                <select id="select-provider" class="form-select">
                    <option value=""><?= lang('please_select') ?></option>
                </select>
            </div>
        </div>

        <div class="ea-schedule">
            <div class="ea-schedule-calendar">
                <div id="select-date" class="mx-auto"></div>
            </div>

            <div class="ea-schedule-slots">
                <div class="mb-3">
                    <label for="select-timezone" class="form-label"><?= lang('timezone') ?></label>
                    <?php component('timezone_dropdown', [
                        'attributes' => 'id="select-timezone" class="form-select" value="UTC"',
                        'grouped_timezones' => $grouped_timezones,
                    ]); ?>
                </div>

                <p class="ea-slots-heading" id="available-hours-label"><?= lang('select_time') ?></p>
                <div id="available-hours" class="ea-available-hours" role="listbox" aria-labelledby="available-hours-label"></div>
            </div>
        </div>
    </div>

    <div class="command-buttons ea-command-buttons">
        <span></span>
        <button type="button" id="button-next-1" class="btn button-next btn-primary" data-step_index="1">
            <?= lang('next') ?>
            <i class="fas fa-chevron-right ms-2" aria-hidden="true"></i>
        </button>
    </div>
</div>
