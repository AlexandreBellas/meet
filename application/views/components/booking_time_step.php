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
        <h2 class="frame-title"><?= lang('select_date_and_time') ?></h2>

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
                                $key !== 'uncategorized' ? $group[0]['service_category_name'] : lang('uncategorized');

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

                <div class="ea-timezone-inline">
                    <label class="visually-hidden" for="select-timezone"><?= lang('timezone') ?></label>
                    <?php component('timezone_dropdown', [
                        'attributes' => 'id="select-timezone" class="ea-timezone-select" value="UTC"',
                        'grouped_timezones' => $grouped_timezones,
                    ]); ?>

                    <button type="button" id="timezone-picker-button" class="ea-timezone-trigger" aria-haspopup="listbox" aria-expanded="false" aria-controls="timezone-picker" hidden>
                        <i class="fas fa-globe" aria-hidden="true"></i>
                        <span id="timezone-picker-label">UTC</span>
                        <i class="fas fa-caret-down ea-timezone-caret" aria-hidden="true"></i>
                        <span id="timezone-local-time" class="ea-timezone-time"></span>
                    </button>

                    <div id="timezone-picker" class="ea-timezone-picker" hidden>
                        <div class="ea-timezone-picker-sheet" role="dialog" aria-modal="true" aria-labelledby="timezone-picker-title">
                            <div class="ea-timezone-picker-header">
                                <strong id="timezone-picker-title"><?= lang('timezone') ?></strong>
                                <button type="button" class="ea-timezone-picker-close" id="timezone-picker-close">
                                    <span class="visually-hidden"><?= lang('close') ?></span>
                                    <i class="fas fa-times" aria-hidden="true"></i>
                                </button>
                            </div>
                            <label class="visually-hidden" for="timezone-picker-search"><?= lang('search_timezones') ?></label>
                            <input type="search" id="timezone-picker-search" class="ea-timezone-picker-search" placeholder="<?= e(lang('search_timezones')) ?>" autocomplete="off">
                            <div id="timezone-picker-list" class="ea-timezone-picker-list" role="listbox" aria-label="<?= e(lang('timezone')) ?>"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="ea-schedule-slots" id="schedule-slots" hidden>
                <p class="ea-slots-heading" id="available-hours-label"><?= lang('select_time') ?></p>
                <div id="available-hours" class="ea-available-hours" role="listbox" aria-labelledby="available-hours-label"></div>
            </div>
        </div>
    </div>
</div>
