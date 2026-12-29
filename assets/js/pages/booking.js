/* ----------------------------------------------------------------------------
 * Easy!Appointments - Online Appointment Scheduler
 *
 * @package     EasyAppointments
 * @author      A.Tselegidis <alextselegidis@gmail.com>
 * @copyright   Copyright (c) Alex Tselegidis
 * @license     https://opensource.org/licenses/GPL-3.0 - GPLv3
 * @link        https://easyappointments.org
 * @since       v1.5.0
 * ---------------------------------------------------------------------------- */

/**
 * Booking page.
 *
 * Public booking uses two steps: pick a date and time, then enter details and confirm.
 */
App.Pages.Booking = (function () {
    const $selectDate = $('#select-date');
    const $selectService = $('#select-service');
    const $selectProvider = $('#select-provider');
    const $selectTimezone = $('#select-timezone');
    const $customerName = $('#customer-name');
    const $firstName = $('#first-name');
    const $lastName = $('#last-name');
    const $email = $('#email');
    const $notes = $('#notes');
    const $captchaTitle = $('.captcha-title');
    const $availableHours = $('#available-hours');
    const $bookAppointmentSubmit = $('#book-appointment-submit');
    const $deletePersonalInformation = $('#delete-personal-information');
    const $customField1 = $('#custom-field-1');
    const $customField2 = $('#custom-field-2');
    const $customField3 = $('#custom-field-3');
    const $customField4 = $('#custom-field-4');
    const $customField5 = $('#custom-field-5');
    const $displayBookingSelection = $('.display-booking-selection');
    const $bookingChoices = $('#booking-choices');
    const $providerChoice = $('#provider-choice');
    const tippy = window.tippy;
    const moment = window.moment;

    const STORAGE_KEY = 'EasyAppointments.CustomerInfo';

    /**
     * Determines the functionality of the page.
     *
     * @type {Boolean}
     */
    let manageMode = vars('manage_mode') || false;

    /**
     * Detect the month step.
     *
     * @param previousDateTimeMoment
     * @param nextDateTimeMoment
     *
     * @returns {Number}
     */
    function detectDatepickerMonthChangeStep(previousDateTimeMoment, nextDateTimeMoment) {
        return previousDateTimeMoment.isAfter(nextDateTimeMoment) ? -1 : 1;
    }

    function showStep(stepIndex) {
        $('.wizard-frame').attr('hidden', true).hide();
        $('#wizard-frame-' + stepIndex)
            .removeAttr('hidden')
            .show();

        $('.ea-step').removeClass('active-step').removeAttr('aria-current');
        $('#step-' + stepIndex)
            .addClass('active-step')
            .attr('aria-current', 'step');

        const scrollingElement = document.scrollingElement || document.body;
        if (window.innerHeight < scrollingElement.scrollHeight) {
            scrollingElement.scrollTop = 0;
        }
    }

    function refreshSchedule() {
        if (!$selectProvider.val() || !$selectService.val()) {
            return;
        }

        const appointmentDate = App.Utils.UI.getDateTimePickerValue($selectDate);
        const selectedMoment = appointmentDate ? moment(appointmentDate) : moment();

        App.Http.Booking.getUnavailableDates(
            $selectProvider.val(),
            $selectService.val(),
            selectedMoment.format('YYYY-MM-DD'),
        );

        if (appointmentDate) {
            App.Http.Booking.getAvailableHours(selectedMoment.format('YYYY-MM-DD'));
        } else {
            $('#schedule-slots').prop('hidden', true);
            $availableHours.empty();
        }
    }

    function initialsFromName(name) {
        const parts = String(name || '')
            .trim()
            .split(/\s+/)
            .filter(Boolean);

        if (!parts.length) {
            return '•';
        }

        return parts
            .slice(0, 2)
            .map((part) => part.charAt(0).toUpperCase())
            .join('');
    }

    function updateHostIdentity(providerId, serviceId) {
        const provider = vars('available_providers').find(
            (availableProvider) => Number(availableProvider.id) === Number(providerId),
        );
        const service = vars('available_services').find(
            (availableService) => Number(availableService.id) === Number(serviceId),
        );
        const hostName = provider
            ? `${provider.first_name || ''} ${provider.last_name || ''}`.trim()
            : vars('company_name');

        $('#booking-host-name').text(hostName);
        $('#booking-host-avatar').text(initialsFromName(hostName));

        if (service?.name) {
            $('#booking-event-title').text(service.name);
        }
    }

    function timezoneDisplayName(timezone) {
        const optionText = $selectTimezone.find('option').filter((index, option) => option.value === timezone).text();
        const label = optionText || timezone || lang('timezone');

        return label.replace(/\s*\([+-]\d{2}:\d{2}\)\s*$/, '') || label;
    }

    function formatTimezoneClock(timezone) {
        const timeFormat = vars('time_format') === 'regular' ? 'h:mm A' : 'HH:mm';

        return moment.tz ? moment.tz(timezone).format(timeFormat) : moment().format(timeFormat);
    }

    function updateTimezoneClock() {
        const timezone = $selectTimezone.val() || vars('default_timezone') || 'UTC';

        $('#timezone-picker-label').text(timezoneDisplayName(timezone));
        $('#timezone-local-time').text(`(${formatTimezoneClock(timezone)})`);
    }

    function closeTimezonePicker() {
        $('#timezone-picker').prop('hidden', true);
        $('#timezone-picker-button').attr('aria-expanded', 'false');
    }

    function renderTimezonePicker(query) {
        const $list = $('#timezone-picker-list');
        const selected = $selectTimezone.val();
        const needle = String(query || '')
            .trim()
            .toLowerCase();

        $list.empty();

        $selectTimezone.find('optgroup').each((index, group) => {
            const $group = $(group);
            const region = $group.attr('label') || '';
            const $matches = $group.find('option').filter((optionIndex, option) => {
                if (!needle) {
                    return true;
                }

                const haystack = `${region} ${option.value} ${option.text}`.toLowerCase();
                return haystack.includes(needle);
            });

            if (!$matches.length) {
                return;
            }

            $list.append(
                $('<div/>', {
                    'class': 'ea-timezone-picker-group',
                    'text': region,
                }),
            );

            $matches.each((optionIndex, option) => {
                const value = option.value;
                const $option = $('<button/>', {
                    'type': 'button',
                    'class': 'ea-timezone-picker-option' + (value === selected ? ' is-selected' : ''),
                    'role': 'option',
                    'aria-selected': value === selected ? 'true' : 'false',
                    'data-value': value,
                });

                $option.append($('<span/>', {'class': 'ea-timezone-picker-name', 'text': option.text}));
                $option.append(
                    $('<span/>', {
                        'class': 'ea-timezone-picker-time',
                        'text': formatTimezoneClock(value),
                    }),
                );
                $list.append($option);
            });
        });

        if (!$list.children().length) {
            $list.append($('<p/>', {'class': 'ea-timezone-picker-empty', 'text': lang('no_records_found')}));
        }
    }

    function openTimezonePicker() {
        renderTimezonePicker('');
        $('#timezone-picker-search').val('');
        $('#timezone-picker').prop('hidden', false);
        $('#timezone-picker-button').attr('aria-expanded', 'true');
        $('#timezone-picker-search').trigger('focus');

        const selected = document.querySelector('.ea-timezone-picker-option.is-selected');
        if (selected) {
            selected.scrollIntoView({block: 'nearest'});
        }
    }

    function chooseTimezone(timezone) {
        if (!timezone || !$selectTimezone.find('option').filter((index, option) => option.value === timezone).length) {
            return;
        }

        $selectTimezone.val(timezone).trigger('change');
        closeTimezonePicker();
        $('#timezone-picker-button').trigger('focus');
    }

    function initializeTimezonePicker() {
        if (!$('#timezone-picker-button').length) {
            return;
        }

        $('#select-timezone').addClass('ea-timezone-select-enhanced');
        $('#timezone-picker-button').prop('hidden', false);
        updateTimezoneClock();

        $('#timezone-picker-button').on('click', () => {
            if ($('#timezone-picker').prop('hidden')) {
                openTimezonePicker();
            } else {
                closeTimezonePicker();
            }
        });

        $('#timezone-picker-close').on('click', () => {
            closeTimezonePicker();
            $('#timezone-picker-button').trigger('focus');
        });

        $('#timezone-picker').on('click', (event) => {
            if (event.target.id === 'timezone-picker') {
                closeTimezonePicker();
                $('#timezone-picker-button').trigger('focus');
            }
        });

        $('#timezone-picker-search').on('input', (event) => {
            renderTimezonePicker(event.currentTarget.value);
        });

        $('#timezone-picker-list').on('click', '.ea-timezone-picker-option', (event) => {
            chooseTimezone($(event.currentTarget).data('value'));
        });

        $('#timezone-picker').on('keydown', (event) => {
            const $options = $('#timezone-picker-list .ea-timezone-picker-option');
            const currentIndex = $options.index(document.activeElement);

            if (event.key === 'Escape') {
                event.preventDefault();
                closeTimezonePicker();
                $('#timezone-picker-button').trigger('focus');
                return;
            }

            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                if (!$options.length) {
                    return;
                }

                const nextIndex =
                    event.key === 'ArrowDown'
                        ? Math.min($options.length - 1, currentIndex + 1)
                        : Math.max(0, currentIndex <= 0 ? 0 : currentIndex - 1);
                $options.eq(nextIndex).trigger('focus');
            }
        });

        $(document).on('keydown', (event) => {
            if (event.key === 'Escape' && !$('#timezone-picker').prop('hidden')) {
                closeTimezonePicker();
                $('#timezone-picker-button').trigger('focus');
            }
        });
    }

    function syncChoiceVisibility() {
        const serviceCount = vars('available_services')?.length || 0;
        const providerCount = $selectProvider.find('option').filter((index, option) => option.value).length;
        const needsServiceChoice = serviceCount > 1;
        const needsProviderChoice = providerCount > 1;

        $bookingChoices.prop('hidden', !(needsServiceChoice || needsProviderChoice));
        $selectService.closest('.ea-choice-field').prop('hidden', !needsServiceChoice);
        $providerChoice.prop('hidden', !needsProviderChoice);
    }

    /**
     * Initialize the module.
     */
    function initialize() {
        if (!$selectService.length) {
            return;
        }

        if (Boolean(Number(vars('display_cookie_notice'))) && window?.cookieconsent) {
            cookieconsent.initialise({
                palette: {
                    popup: {
                        background: '#ffffffbd',
                        text: '#666666',
                    },
                    button: {
                        background: '#429a82',
                        text: '#ffffff',
                    },
                },
                content: {
                    message: lang('website_using_cookies_to_ensure_best_experience'),
                    dismiss: 'OK',
                },
            });

            const $cookieNoticeLink = $('.cc-link');

            $cookieNoticeLink.replaceWith(
                $('<a/>', {
                    'data-bs-toggle': 'modal',
                    'data-bs-target': '#cookie-notice-modal',
                    'href': '#',
                    'class': 'cc-link',
                    'text': $cookieNoticeLink.text(),
                }),
            );
        }

        manageMode = vars('manage_mode');

        tippy('[data-tippy-content]');

        let monthTimeout;

        App.Utils.UI.initializeDatePicker($selectDate, {
            inline: true,
            minDate: moment().subtract(1, 'day').set({hours: 23, minutes: 59, seconds: 59}).toDate(),
            maxDate: moment().add(vars('future_booking_limit'), 'days').toDate(),
            onChange: (selectedDates) => {
                App.Http.Booking.getAvailableHours(moment(selectedDates[0]).format('YYYY-MM-DD'));
                App.Pages.Booking.updateConfirmFrame();
            },

            onMonthChange: (selectedDates, dateStr, instance) => {
                $selectDate.parent().fadeTo(400, 0.3);

                if (monthTimeout) {
                    clearTimeout(monthTimeout);
                }

                monthTimeout = setTimeout(() => {
                    const previousMoment = moment(instance.selectedDates[0]);

                    const displayedMonthMoment = moment(
                        instance.currentYearElement.value +
                            '-' +
                            String(Number(instance.monthsDropdownContainer.value) + 1).padStart(2, '0') +
                            '-01',
                    );

                    const monthChangeStep = detectDatepickerMonthChangeStep(previousMoment, displayedMonthMoment);

                    App.Http.Booking.getUnavailableDates(
                        $selectProvider.val(),
                        $selectService.val(),
                        displayedMonthMoment.format('YYYY-MM-DD'),
                        monthChangeStep,
                    );
                }, 500);
            },

            onYearChange: (selectedDates, dateStr, instance) => {
                setTimeout(() => {
                    const previousMoment = moment(instance.selectedDates[0]);

                    const displayedMonthMoment = moment(
                        instance.currentYearElement.value +
                            '-' +
                            String(Number(instance.monthsDropdownContainer.value) + 1).padStart(2, '0') +
                            '-01',
                    );

                    const monthChangeStep = detectDatepickerMonthChangeStep(previousMoment, displayedMonthMoment);

                    App.Http.Booking.getUnavailableDates(
                        $selectProvider.val(),
                        $selectService.val(),
                        displayedMonthMoment.format('YYYY-MM-DD'),
                        monthChangeStep,
                    );
                }, 500);
            },
        });

        const browserTimezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
        const isTimezoneSupported = $selectTimezone.find(`option[value="${browserTimezone}"]`).length > 0;
        $selectTimezone.val(isTimezoneSupported ? browserTimezone : vars('default_timezone') || 'UTC');
        initializeTimezonePicker();
        updateTimezoneClock();
        window.setInterval(updateTimezoneClock, 30000);

        addEventListeners();

        optimizeContactInfoDisplay();

        const serviceOptionCount = $selectService.find('option').length;

        if (serviceOptionCount === 2) {
            $selectService.find('option[value=""]').remove();
            const firstServiceId = $selectService.find('option:first').attr('value');
            $selectService.val(firstServiceId).trigger('change');
        }

        if (manageMode) {
            applyAppointmentData(vars('appointment_data'), vars('provider_data'), vars('customer_data'));
            syncChoiceVisibility();
            showStep(1);
        } else {
            const selectedServiceId = App.Utils.Url.queryParam('service');

            if (selectedServiceId && $selectService.find('option[value="' + selectedServiceId + '"]').length > 0) {
                $selectService.val(selectedServiceId);
            }

            $selectService.trigger('change');

            const selectedProviderId = App.Utils.Url.queryParam('provider');

            if (selectedProviderId && $selectProvider.find('option[value="' + selectedProviderId + '"]').length === 0) {
                for (const index in vars('available_providers')) {
                    const provider = vars('available_providers')[index];

                    if (Number(provider.id) === Number(selectedProviderId) && provider.services.length > 0) {
                        $selectService.val(provider.services[0]).trigger('change');
                    }
                }
            }

            if (selectedProviderId && $selectProvider.find('option[value="' + selectedProviderId + '"]').length > 0) {
                $selectProvider.val(selectedProviderId).trigger('change');
            }

            if (
                (selectedServiceId && selectedProviderId) ||
                (vars('available_services').length === 1 && vars('available_providers').length === 1)
            ) {
                if (!selectedServiceId) {
                    $selectService.val(vars('available_services')[0].id).trigger('change');
                }

                if (!selectedProviderId) {
                    $selectProvider.val(vars('available_providers')[0].id).trigger('change');
                }
            }

            syncChoiceVisibility();
            refreshSchedule();
            showStep(1);

            const queryFirstName = App.Utils.Url.queryParam('first_name') || '';
            const queryLastName = App.Utils.Url.queryParam('last_name') || '';
            const queryName = App.Utils.Url.queryParam('name') || `${queryFirstName} ${queryLastName}`.trim();

            if (queryName) {
                $customerName.val(queryName);
            }

            prefillFromQueryParam('#email', 'email');
        }

        App.Pages.Booking.updateConfirmFrame();
    }

    function prefillFromQueryParam(field, param) {
        const $target = $(field);

        if (!$target.length) {
            return;
        }

        $target.val(App.Utils.Url.queryParam(param));
    }

    /**
     * Remove empty columns and center elements if needed.
     */
    function optimizeContactInfoDisplay() {
        const $firstCol = $('#wizard-frame-2 .field-col:first');
        const $firstColControls = $firstCol.find('.form-control');
        const $secondCol = $('#wizard-frame-2 .field-col:last');
        const $secondColControls = $secondCol.find('.form-control');

        if ($firstColControls.length === 1 && $secondColControls.length > 1) {
            $firstColControls.each((index, controlEl) => {
                $(controlEl).parent().insertBefore($secondColControls.first().parent());
            });
        }

        if ($secondColControls.length === 1 && $firstColControls.length > 1) {
            $secondColControls.each((index, controlEl) => {
                $(controlEl).parent().insertAfter($firstColControls.last().parent());
            });
        }

        const $fieldCols = $(document).find('#wizard-frame-2 .field-col');

        $fieldCols.each((index, fieldColEl) => {
            const $fieldCol = $(fieldColEl);

            if (!$fieldCol.find('.form-control').length) {
                $fieldCol.hide();
            }
        });
    }

    /**
     * Remove the missing service / provider selection prompt of the first step.
     */
    function clearServiceAndProviderPrompt() {
        $('#select-service-prompt').remove();

        $selectService.removeClass('is-invalid');

        $selectProvider.removeClass('is-invalid');
    }

    /**
     * Add the page event listeners.
     */
    function addEventListeners() {
        $selectTimezone.on('change', () => {
            updateTimezoneClock();

            const date = App.Utils.UI.getDateTimePickerValue($selectDate);

            if (!date) {
                return;
            }

            App.Http.Booking.getAvailableHours(moment(date).format('YYYY-MM-DD'));

            App.Pages.Booking.updateConfirmFrame();
        });

        $selectProvider.on('change', () => {
            clearServiceAndProviderPrompt();

            refreshSchedule();

            App.Pages.Booking.updateConfirmFrame();
        });

        $selectService.on('change', (event) => {
            clearServiceAndProviderPrompt();

            const serviceId = $selectService.val();
            const previousProviderId = $selectProvider.val();

            $providerChoice.prop('hidden', !Boolean(serviceId));

            $selectProvider.empty();

            $selectProvider.append(new Option(lang('please_select'), ''));

            let previousProviderCanServe = false;

            vars('available_providers').forEach((provider) => {
                const canServeService =
                    provider.services.filter((providerServiceId) => Number(providerServiceId) === Number(serviceId))
                        .length > 0;

                if (canServeService) {
                    $selectProvider.append(new Option(provider.first_name + ' ' + provider.last_name, provider.id));

                    if (String(provider.id) === String(previousProviderId)) {
                        previousProviderCanServe = true;
                    }
                }
            });

            const providerOptionCount = $selectProvider.find('option').length;

            if (providerOptionCount === 2) {
                $selectProvider.find('option[value=""]').remove();
            }

            if (providerOptionCount > 2 && Boolean(Number(vars('display_any_provider')))) {
                $(new Option(lang('any_provider'), 'any-provider')).insertAfter($selectProvider.find('option:first'));
            }

            if (previousProviderId && previousProviderCanServe) {
                $selectProvider.val(previousProviderId);
            } else if (
                previousProviderId === 'any-provider' &&
                providerOptionCount > 2 &&
                Boolean(Number(vars('display_any_provider')))
            ) {
                $selectProvider.val('any-provider');
            } else if ($selectProvider.find('option').filter((index, option) => option.value).length === 1) {
                $selectProvider.val($selectProvider.find('option').filter((index, option) => option.value).first().val());
            }

            syncChoiceVisibility();

            App.Pages.Booking.updateConfirmFrame();

            App.Pages.Booking.updateServiceDescription(serviceId);

            if ($selectProvider.val()) {
                refreshSchedule();
            }
        });

        $(document).on('click', '.button-next', (event) => {
            const $target = $(event.currentTarget);

            if ($target.attr('data-step_index') === '1') {
                if (!$selectService.val() || !$selectProvider.val()) {
                    if (!$selectService.val()) {
                        $selectService.addClass('is-invalid');
                    } else {
                        $selectProvider.addClass('is-invalid');
                    }

                    if (!$('#select-service-prompt').length) {
                        $('<div/>', {
                            'id': 'select-service-prompt',
                            'class': 'text-danger mb-3',
                            'text': lang('service_and_provider_missing'),
                        }).prependTo('#wizard-frame-1 .frame-container');
                    }

                    $bookingChoices.prop('hidden', false);
                    return;
                }

                if (!$('.selected-hour').length) {
                    if (!$('#select-hour-prompt').length) {
                        $('<div/>', {
                            'id': 'select-hour-prompt',
                            'class': 'text-danger mb-3',
                            'text': lang('appointment_hour_missing'),
                        }).prependTo('#available-hours');
                    }
                    return;
                }

                App.Pages.Booking.updateConfirmFrame();

                if ($('#altcha-widget').length && App.Utils.Altcha) {
                    App.Utils.Altcha.initialize('altcha-widget');
                }

                showStep(2);
            }
        });

        $('.button-back').on('click', () => {
            showStep(1);
        });

        $availableHours.on('click', '.available-hour', (event) => {
            $availableHours.find('.selected-hour').removeClass('selected-hour').attr('aria-pressed', 'false');
            $availableHours.find('.ea-slot-next').prop('hidden', true);
            $(event.currentTarget).addClass('selected-hour').attr('aria-pressed', 'true');
            $(event.currentTarget).closest('.ea-slot-row').find('.ea-slot-next').prop('hidden', false);
            $('#select-hour-prompt').remove();
            App.Pages.Booking.updateConfirmFrame();
        });

        if (manageMode) {
            $('#cancel-appointment').on('click', () => {
                const $cancelAppointmentForm = $('#cancel-appointment-form');

                let $cancellationReason;

                const buttons = [
                    {
                        text: lang('close'),
                        click: (event, messageModal) => {
                            messageModal.hide();
                        },
                    },
                    {
                        text: lang('confirm'),
                        click: () => {
                            if ($cancellationReason.val() === '') {
                                $cancellationReason.css('border', '2px solid #DC3545');
                                return;
                            }
                            $cancelAppointmentForm.find('#hidden-cancellation-reason').val($cancellationReason.val());
                            $cancelAppointmentForm.submit();
                        },
                    },
                ];

                App.Utils.Message.show(
                    lang('cancel_appointment_title'),
                    lang('write_appointment_removal_reason'),
                    buttons,
                );

                $cancellationReason = $('<textarea/>', {
                    'class': 'form-control mt-2',
                    'id': 'cancellation-reason',
                    'rows': '3',
                    'css': {
                        'width': '100%',
                    },
                }).appendTo('#message-modal .modal-body');

                return false;
            });

            $deletePersonalInformation.on('click', () => {
                const buttons = [
                    {
                        text: lang('cancel'),
                        click: (event, messageModal) => {
                            messageModal.hide();
                        },
                    },
                    {
                        text: lang('delete'),
                        click: () => {
                            App.Http.Booking.deletePersonalInformation(vars('customer_token'));
                        },
                    },
                ];

                App.Utils.Message.show(
                    lang('delete_personal_information'),
                    lang('delete_personal_information_prompt'),
                    buttons,
                );
            });
        }

        $('#wizard-frame-2').on('input change', 'input, textarea, select', () => {
            App.Pages.Booking.updateConfirmFrame();
        });

        $bookAppointmentSubmit.on('click', () => {
            if (!App.Pages.Booking.validateCustomerForm()) {
                return;
            }

            App.Pages.Booking.updateConfirmFrame();

            const $acceptToTermsAndConditions = $('#accept-to-terms-and-conditions');

            $acceptToTermsAndConditions.removeClass('is-invalid');

            if ($acceptToTermsAndConditions.length && !$acceptToTermsAndConditions.prop('checked')) {
                $acceptToTermsAndConditions.addClass('is-invalid');
                return;
            }

            const $acceptToPrivacyPolicy = $('#accept-to-privacy-policy');

            $acceptToPrivacyPolicy.removeClass('is-invalid');

            if ($acceptToPrivacyPolicy.length && !$acceptToPrivacyPolicy.prop('checked')) {
                $acceptToPrivacyPolicy.addClass('is-invalid');
                return;
            }

            App.Http.Booking.registerAppointment();
        });

        $captchaTitle.on('click', 'button', () => {
            $('.captcha-image').attr('src', App.Utils.Url.siteUrl('captcha?' + Date.now()));
        });

        $selectDate.on('mousedown', '.ui-datepicker-calendar td', () => {
            setTimeout(() => {
                App.Http.Booking.applyPreviousUnavailableDates();
            }, 300);
        });
    }

    /**
     * This function validates the customer's data input. The user cannot continue without passing all the validation
     * checks.
     *
     * @return {Boolean} Returns the validation result.
     */
    function validateCustomerForm() {
        $('#wizard-frame-2 .is-invalid').removeClass('is-invalid');
        $('#wizard-frame-2 label.text-danger').removeClass('text-danger');
        $('#form-message').attr('hidden', true).text('');

        let missingRequiredField = false;

        $('#wizard-frame-2 .required').each((index, requiredField) => {
            const $field = $(requiredField);

            if ($field.is(':checkbox')) {
                return;
            }

            if (!$field.val()) {
                $field.addClass('is-invalid');
                missingRequiredField = true;
            }
        });

        if (missingRequiredField) {
            $('#form-message').removeAttr('hidden').text(lang('fields_are_required'));
            return false;
        }

        if ($email.val() && !App.Utils.Validation.email($email.val())) {
            $email.addClass('is-invalid');
            $('#form-message').removeAttr('hidden').text(lang('invalid_email'));
            return false;
        }

        return true;
    }

    function splitCustomerName(fullName) {
        const parts = String(fullName || '')
            .trim()
            .split(/\s+/)
            .filter(Boolean);

        if (!parts.length) {
            return {firstName: '', lastName: ''};
        }

        if (parts.length === 1) {
            return {firstName: parts[0], lastName: '-'};
        }

        return {
            firstName: parts[0],
            lastName: parts.slice(1).join(' '),
        };
    }

    /**
     * Every time this function is executed, it updates the confirmation page with the latest
     * customer settings and input for the appointment booking.
     */
    function updateConfirmFrame() {
        const serviceId = $selectService.val();
        const providerId = $selectProvider.val();

        $displayBookingSelection.text(`${lang('service')} │ ${lang('provider')}`);

        const serviceOptionText = serviceId ? $selectService.find('option:selected').text() : lang('service');
        const providerOptionText = providerId ? $selectProvider.find('option:selected').text() : lang('provider');

        if (serviceId || providerId) {
            $displayBookingSelection.text(`${serviceOptionText} │ ${providerOptionText}`);
        }

        const timezoneOptionText = $selectTimezone.find('option:selected').text() || lang('timezone');
        $('#booking-summary-timezone').text(timezoneOptionText);

        updateHostIdentity(providerId, serviceId);

        const service = vars('available_services').find(
            (availableService) => Number(availableService.id) === Number(serviceId),
        );

        if (service?.duration) {
            $('#booking-summary-duration').text(`${service.duration} ${lang('minutes')}`);
        }

        if (service?.location) {
            $('#booking-summary-location').text(service.location);
            $('#booking-location-row').prop('hidden', false);
        } else {
            $('#booking-location-row').prop('hidden', true);
        }

        $('#booking-timezone-row').prop('hidden', false);

        if (!$availableHours.find('.selected-hour').text()) {
            $('#booking-datetime-row').prop('hidden', true);
            return;
        }

        if (!service) {
            return;
        }

        const selectedDateObject = App.Utils.UI.getDateTimePickerValue($selectDate);
        const selectedDateMoment = moment(selectedDateObject);
        const selectedDate = selectedDateMoment.format('YYYY-MM-DD');
        const selectedTime = $availableHours.find('.selected-hour').text();

        let formattedSelectedDate = '';

        if (selectedDateObject) {
            formattedSelectedDate =
                App.Utils.Date.format(selectedDate, vars('date_format'), vars('time_format'), false) +
                ' ' +
                selectedTime;
        }

        $('#booking-summary-datetime').text(formattedSelectedDate);
        $('#booking-datetime-row').prop('hidden', false);

        const nameParts = splitCustomerName($customerName.val());

        $firstName.val(nameParts.firstName);
        $lastName.val(nameParts.lastName);

        const data = {};

        data.customer = {
            last_name: nameParts.lastName,
            first_name: nameParts.firstName,
            email: $email.val(),
            phone_number: '',
            address: '',
            city: '',
            zip_code: '',
            timezone: $selectTimezone.val(),
        };

        data.appointment = {
            start_datetime:
                moment(App.Utils.UI.getDateTimePickerValue($selectDate)).format('YYYY-MM-DD') +
                ' ' +
                moment($('.selected-hour').data('value'), 'HH:mm').format('HH:mm') +
                ':00',
            end_datetime: calculateEndDatetime(),
            notes: $notes.val(),
            is_unavailability: false,
            id_users_provider: $selectProvider.val(),
            id_services: $selectService.val(),
        };

        data.manage_mode = Number(manageMode);

        if (manageMode) {
            data.appointment.id = vars('appointment_data').id;
            data.appointment_hash = vars('appointment_data').hash;
            data.customer.id = vars('customer_data').id;
        }

        $('input[name="post_data"]').val(JSON.stringify(data));
    }

    /**
     * This method calculates the end datetime of the current appointment.
     *
     * @return {String} Returns the end datetime in string format.
     */
    function calculateEndDatetime() {
        const serviceId = $selectService.val();

        const service = vars('available_services').find(
            (availableService) => Number(availableService.id) === Number(serviceId),
        );

        const selectedDate = moment(App.Utils.UI.getDateTimePickerValue($selectDate)).format('YYYY-MM-DD');

        const selectedHour = $('.selected-hour').data('value');

        const startMoment = moment(selectedDate + ' ' + selectedHour);

        let endMoment;

        if (service.duration && startMoment) {
            endMoment = startMoment.clone().add({'minutes': parseInt(service.duration)});
        } else {
            endMoment = moment();
        }

        return endMoment.format('YYYY-MM-DD HH:mm:ss');
    }

    /**
     * This method applies the appointment's data to the wizard so
     * that the user can start making changes on an existing record.
     *
     * @param {Object} appointment Selected appointment's data.
     * @param {Object} provider Selected provider's data.
     * @param {Object} customer Selected customer's data.
     *
     * @return {Boolean} Returns the operation result.
     */
    function applyAppointmentData(appointment, provider, customer) {
        try {
            $selectService.val(appointment.id_services).trigger('change');
            $selectProvider.val(appointment.id_users_provider);

            const startMoment = moment(appointment.start_datetime);
            App.Utils.UI.setDateTimePickerValue($selectDate, startMoment.toDate());
            App.Http.Booking.getAvailableHours(startMoment.format('YYYY-MM-DD'));

            App.Http.Booking.getUnavailableDates(
                appointment.id_users_provider,
                appointment.id_services,
                startMoment.format('YYYY-MM-DD'),
            );

            const restoredLastName = customer.last_name && customer.last_name !== '-' ? customer.last_name : '';
            $customerName.val(`${customer.first_name || ''} ${restoredLastName}`.trim());
            $firstName.val(customer.first_name);
            $lastName.val(customer.last_name);
            $email.val(customer.email);
            if (customer.timezone) {
                $selectTimezone.val(customer.timezone);
                updateTimezoneClock();
            }
            const appointmentNotes = appointment.notes !== null ? appointment.notes : '';
            $notes.val(appointmentNotes);

            App.Pages.Booking.updateConfirmFrame();

            return true;
        } catch (exc) {
            return false;
        }
    }

    /**
     * Update the service description and information.
     *
     * @param {Number} serviceId The selected service record id.
     */
    function updateServiceDescription(serviceId) {
        const $serviceDescription = $('#service-description');

        $serviceDescription.empty();

        const service = vars('available_services').find(
            (availableService) => Number(availableService.id) === Number(serviceId),
        );

        if (!service) {
            return;
        }

        const additionalInfoParts = [];

        if (Number(service.price) > 0) {
            additionalInfoParts.push(
                `${lang('price')}: ${Number(service.price).toFixed(2)} ${App.Utils.String.escapeHtml(service.currency)}`,
            );
        }

        if (service.location) {
            additionalInfoParts.push(`${lang('location')}: ${App.Utils.String.escapeHtml(service.location)}`);
        }

        if (additionalInfoParts.length) {
            $(`
                <div class="mb-2">
                    ${additionalInfoParts.join(', ')}
                </div>
            `).appendTo($serviceDescription);
        }

        if (service.description?.length) {
            const escapedDescription = App.Utils.String.escapeHtml(service.description);

            const multiLineDescription = escapedDescription.replaceAll('\n', '<br/>');

            $(`
                <div>
                    ${multiLineDescription}
                </div>
            `).appendTo($serviceDescription);
        }
    }

    function saveCustomerInfo() {
        const customerInfo = {
            firstName: $firstName.val(),
            lastName: $lastName.val(),
            email: $email.val(),
            phoneNumber: $phoneNumber.val(),
            address: $address.val(),
            city: $city.val(),
            zipCode: $zipCode.val(),
            customField1: $customField1.val(),
            customField2: $customField2.val(),
            customField3: $customField3.val(),
            customField4: $customField4.val(),
            customField5: $customField5.val(),
            rememberMe: true,
        };

        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(customerInfo));
        } catch (e) {
            console.warn('Could not save customer info to localStorage:', e);
        }
    }

    function loadCustomerInfo() {
        try {
            const stored = localStorage.getItem(STORAGE_KEY);

            if (!stored) {
                return;
            }

            const customerInfo = JSON.parse(stored);

            if (customerInfo.rememberMe) {
                $rememberMe.prop('checked', true);
            }

            const urlParams = new URLSearchParams(window.location.search);

            if (!urlParams.has('first_name') && !$firstName.val()) {
                $firstName.val(customerInfo.firstName || '');
            }
            if (!urlParams.has('last_name') && !$lastName.val()) {
                $lastName.val(customerInfo.lastName || '');
            }
            if (!urlParams.has('email') && !$email.val()) {
                $email.val(customerInfo.email || '');
            }
            if (!urlParams.has('phone_number') && !$phoneNumber.val()) {
                $phoneNumber.val(customerInfo.phoneNumber || '');
            }
            if (!urlParams.has('address') && !$address.val()) {
                $address.val(customerInfo.address || '');
            }
            if (!urlParams.has('city') && !$city.val()) {
                $city.val(customerInfo.city || '');
            }
            if (!urlParams.has('zip_code') && !$zipCode.val()) {
                $zipCode.val(customerInfo.zipCode || '');
            }
            if (!urlParams.has('custom_field_1') && !$customField1.val()) {
                $customField1.val(customerInfo.customField1 || '');
            }
            if (!urlParams.has('custom_field_2') && !$customField2.val()) {
                $customField2.val(customerInfo.customField2 || '');
            }
            if (!urlParams.has('custom_field_3') && !$customField3.val()) {
                $customField3.val(customerInfo.customField3 || '');
            }
            if (!urlParams.has('custom_field_4') && !$customField4.val()) {
                $customField4.val(customerInfo.customField4 || '');
            }
            if (!urlParams.has('custom_field_5') && !$customField5.val()) {
                $customField5.val(customerInfo.customField5 || '');
            }
        } catch (e) {
            console.warn('Could not load customer info from localStorage:', e);
        }
    }

    function clearCustomerInfo() {
        try {
            localStorage.removeItem(STORAGE_KEY);
        } catch (e) {
            console.warn('Could not clear customer info from localStorage:', e);
        }
    }

    function initializeRememberMe() {
        if (manageMode || !$rememberMe.length) {
            return;
        }

        loadCustomerInfo();

        $rememberMe.on('change', function () {
            if ($(this).prop('checked')) {
                saveCustomerInfo();
            } else {
                clearCustomerInfo();
            }
        });

        $bookAppointmentSubmit.on('click', function () {
            if ($rememberMe.prop('checked')) {
                saveCustomerInfo();
            }
        });
    }

    document.addEventListener('DOMContentLoaded', initialize);

    return {
        manageMode,
        updateConfirmFrame,
        updateServiceDescription,
        validateCustomerForm,
    };
})();
