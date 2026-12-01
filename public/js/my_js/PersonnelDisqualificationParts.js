// Personnel Disqualification - status-based part display + Parts 4 to 7
// Part 4: Examination Result, Part 5: QC Sample Check, Part 6: Monitoring Result & Inspection Result,
// Part 7: Overall Disposition and approval.
// Uses STATUS / STATUS_TO_PART and showSuccess / showError / confirmAction from PersonnelDisqualification.js.

// All server endpoints in one place.
const URLS = {
    people: 'get_dropdown_from_systemone',     // existing endpoint (EmpNo, empname)
    loadParts: 'get_disquali_parts',           // GET  ?id=<part1_id>
    exams: 'get_disquali_exams',               // GET  ?employee_no=
    examData: 'get_disquali_exam_data',        // GET  ?exam_result_id=
    savePart4: 'save_disquali_part4',          // POST
    savePart5: 'save_disquali_part5',          // POST
    savePart6: 'save_disquali_part6',          // POST (one day: Monitoring Result + Inspection Result together)
    setBypass: 'set_disquali_part6_bypass',    // POST (admin only: day limit bypass of the record)
    submitPart6: 'submit_disquali_part6',      // POST (final submission from the list, locks Part 6)
    savePart7: 'save_disquali_part7',          // POST (Overall Disposition + approvers, sends for approval)
    approve: 'approve_disquali',               // POST
    reject: 'reject_disquali',                 // POST
};

const MAX_ROWS_PER_DAY = 10;            // Monitoring Result: samples per day
const MAX_INSPECTION_ROWS_PER_DAY = 5;  // Inspection Result: lots per day (5 lots / 5 frequency)

// Badge of each day group in the Part 6 tables
const DAY_STATE_BADGES = {
    saved: { text: 'Saved', css: 'bg-success' },
    current: { text: 'Current day', css: 'bg-primary' },
    waiting: { text: 'Opens tomorrow', css: 'bg-warning' },
    locked: { text: 'Locked', css: 'bg-secondary' },
};

$(document).ready(function () {
    const $modal = $('#modalDisqualification');
    const $part4 = $('#formDisqualiPart4');
    const $part5 = $('#formDisqualiPart5');
    const $part6 = $('#formDisqualiPart6');
    const $part7 = $('#formDisqualiPart7');
    const $allForms = $part4.add($part5).add($part6).add($part7);

    let peopleList = [];       // [{ id, text }] loaded once
    let recordId = '';         // p1 id of the record that is open ('' = new record)
    let employeeNo = '';       // disqualified employee of the open record
    let viewMode = false;      // true when opened with the View button
    let state = newState();    // part_state from the server
    let saved = {};            // last get_disquali_parts response
    let examTakes = { first: false, second: false };
    let examListLoadedFor = '';

    function newState() {
        return { current_part: 1, locked: false, skipped_parts: [], designation: '' };
    }

    resetDayRows();
    bindEvents();
    resetAll();

    // ======================================================
    // Events
    // ======================================================
    function bindEvents() {
        // New record
        $('#btnAddDisqualification').on('click', function () {
            recordId = '';
            employeeNo = '';
            viewMode = false;
            resetAll();
            loadPeople(function () {});
        });

        // Edit / View record from the list (same buttons the main script uses)
        $('#tblDisqualification').on('click', '.btnEdit, .btnView', function () {
            recordId = $(this).data('id');
            viewMode = $(this).hasClass('btnView');
            resetAll();

            loadPeople(function () {
                loadParts();
            });
        });

        // The main script loaded the record: show the parts for its status
        $(document).on('disquali:loaded', function (e, response) {
            employeeNo = response.disqualified_personnel;
            // part_state from the server wins. STATUS_TO_PART is only a fallback.
            state = response.part_state || {
                current_part: STATUS_TO_PART[response.status] || 1,
                locked: response.status == STATUS.CANCELLED || response.status == STATUS.DONE,
                skipped_parts: [],
                designation: '',
            };
            showStatusBadge(response.status);
            showCancelInfo(response);
            applyPartState();
            loadExamListOnce();
        });

        // Part 4
        $('#disqualiExam').on('change', function () {
            // the fields of the previous exam are cleared first, so they never stay filled
            showTakes(null, null);
            if ($(this).val()) {
                loadExamData($(this).val());
            }
        });
        $part4.on('submit', function (e) {
            e.preventDefault();
            savePart($part4, URLS.savePart4, function (response) {
                afterSave(response, 'Examination Result saved.');
            });
        });

        // Part 5
        $part5.on('submit', function (e) {
            e.preventDefault();
            if (!qcSampleIsValid()) return;
            savePart($part5, URLS.savePart5, function (response) {
                afterSave(response, 'QC Sample Check Result saved.');
            });
        });

        // Part 6: day rows (Monitoring and Inspection tables)
        $part6.on('click', '.btnAddRow', function () {
            const $tbody = $(this).closest('tbody');
            if ($tbody.hasClass('monitoring-day')) {
                addMonitoringRow($tbody);
            } else {
                addInspectionRow($tbody);
            }
        });
        $part6.on('click', '.btnRemoveRow', function () {
            const $tbody = $(this).closest('tbody');
            $(this).closest('tr').remove();
            renumberDayRows($tbody);
            updateDayGroup($tbody);
        });
        $part6.on('input', '[data-field="sample"], [data-field="part_name"]', function () {
            updateDayGroup($(this).closest('tbody'));
        });

        // Part 6: one Save for the Monitoring Result and the Inspection Result of the current day
        $part6.on('submit', function (e) {
            e.preventDefault();
            savePart6();
        });

        // Part 6 final submission: the button is in the Action column of the list
        $('#tblDisqualification').on('click', '.btnFinalSubmitPart6', function () {
            const id = $(this).data('id');

            confirmAction('Submit Part 6? The Monitoring Result and the Inspection Result cannot be changed after this.', function () {
                sendPost(URLS.submitPart6, { part1_id: id }, function () {
                    showSuccess('Part 6 submitted.');
                    $('#tblDisqualification').DataTable().draw(false);
                });
            });
        });

        // Part 7
        $('#dispositionResult').on('change', showDispositionDates);
        $part7.on('submit', function (e) {
            e.preventDefault();

            const message = part7ApproverError();
            if (message) {
                showError(message);
                return;
            }

            confirmAction('Save Part 7 and send it for approval? The disposition and approvers cannot be changed unless an approver rejects.', function () {
                savePart($part7, URLS.savePart7, function (response) {
                    afterSave(response, 'Part 7 saved and sent for approval.');
                    loadParts();
                });
            });
        });
        $part7.on('click', '.btnApprove', function () {
            approve($(this).data('seq'));
        });
        $part7.on('click', '.btnReject', function () {
            reject($(this).data('seq'));
        });

        // Reset buttons (Part 1 and the Add Training modal are in PersonnelDisqualification.js)
        $('#btnResetPart2').on('click', resetPart2);
        $('#btnResetPart4').on('click', resetPart4);
        $('#btnResetPart5').on('click', resetPart5);
        $('#btnResetPart6').on('click', resetPart6);
        $('#part6Bypass').on('change', changePart6Bypass);
        $('#btnResetPart7').on('click', resetPart7);
    }

    // ======================================================
    // Common helpers
    // ======================================================

    // Load the people list once, then fill every people dropdown
    function loadPeople(done) {
        if (peopleList.length > 0) {
            fillAllPeopleSelects();
            done();
            return;
        }

        $.ajax({
            method: 'get',
            url: URLS.people,
            data: { type: 'conducted_by' },
            dataType: 'json',
            success: function (response) {
                peopleList = response.map(function (row) {
                    return { id: String(row.EmpNo), text: row.empname };
                });
                fillAllPeopleSelects();
                done();
            },
            error: function (xhr) {
                console.error('Load people failed:', xhr.responseText);
                showError('Failed to load names.');
            },
        });
    }

    function fillPeopleSelect($select) {
        const current = $select.val() || '';
        $select.empty().append($('<option>', { value: '', text: '-- Select --' }));
        peopleList.forEach(function (p) {
            $select.append($('<option>', { value: p.id, text: p.text }));
        });
        $select.val(current).trigger('change.select2');
    }

    function fillAllPeopleSelects() {
        $modal.find('.js-people').each(function () {
            fillPeopleSelect($(this));
        });
    }

    // Set values on inputs inside $scope. attr is 'name' or 'data-field'.
    function setValues($scope, values, attr) {
        attr = attr || 'name';
        $.each(values || {}, function (key, value) {
            $scope.find('[' + attr + '="' + key + '"]').val(value === null ? '' : value).trigger('change');
        });
    }

    function showFormError(error) {
        let message = error;
        if (error && typeof error === 'object') {
            message = Object.keys(error).map(function (key) {
                return [].concat(error[key]).join(' ');
            }).join('\n');
        }
        Swal.fire({ icon: 'error', text: message || 'Failed to save data.' });
    }

    // One POST helper. data is FormData or a plain object.
    function sendPost(url, data, onSuccess) {
        const options = {
            url: url,
            method: 'POST',
            data: data,
            cache: false,
            dataType: 'json',
            success: function (response) {
                if (response.result === 1) {
                    onSuccess(response);
                } else {
                    showFormError(response.error);
                }
            },
            error: function (xhr) {
                if (xhr.status === 401) {
                    alert('Your session has expired.');
                    window.location.href = '../';
                    return;
                }
                console.error('Request failed:', xhr.responseText);
                showFormError(xhr.responseJSON && xhr.responseJSON.error ? xhr.responseJSON.error : 'Failed to save data.');
            },
        };

        if (data instanceof FormData) {
            options.contentType = false;
            options.processData = false;
        }

        $.ajax(options);
    }

    // Save one form with FormData
    function savePart($form, url, onSuccess) {
        if (!recordId) {
            showError('Please save Part 1 first, then open the record from the list.');
            return;
        }
        sendPost(url, new FormData($form[0]), onSuccess);
    }

    // The server returns the new part_state after every save
    function afterSave(response, message) {
        showSuccess(message);
        state = response.part_state;
        showStatusBadge(response.status);
        applyPartState();
        $('#tblDisqualification').DataTable().draw(false);
    }

    // Load the saved data of Parts 4 to 7 + the part state.
    // skipFill = only refresh the saved copy (used by Reset) without touching what the user is typing.
    function loadParts(skipFill) {
        $.ajax({
            method: 'get',
            url: URLS.loadParts,
            data: { id: recordId },
            dataType: 'json',
            success: function (data) {
                state = data.part_state;
                saved = data;
                employeeNo = data.employee_no;

                if (!skipFill) {
                    fillPart4(data.part4);
                    setValues($part5, data.part5);
                    fillPart6(data.part6);
                    fillPart7(data.part7);
                }

                applyPartState();
                loadExamListOnce();
            },
            error: function (xhr) {
                console.error('Load parts failed:', xhr.responseText);
                showError('Failed to fetch data.');
            },
        });
    }

    // Current status name in the modal header (lookup is in PersonnelDisqualification.js)
    function showStatusBadge(status) {
        const $badge = $('#modalStatusBadge');

        if (!status) {
            $badge.addClass('d-none');
            return;
        }

        $badge.removeClass('d-none bg-info bg-primary bg-danger bg-success')
            .addClass(STATUS_BADGE_CLASS[status] || 'bg-primary')
            .text(STATUS_NAMES[status]);
    }

    // Who cancelled the record, when and why (only for status 8)
    function showCancelInfo(response) {
        const $info = $('#cancelInfo');

        if (response && response.status == STATUS.CANCELLED) {
            $info.text('Cancelled by ' + (response.cancelled_by_name || 'N/A') + ' on ' + (response.cancelled_at_label || 'N/A') + '. Remarks: ' + (response.cancel_remarks || 'N/A')).removeClass('d-none');
        } else {
            $info.addClass('d-none').text('');
        }
    }

    function resetAll() {
        $allForms.each(function () {
            this.reset();
        });
        $allForms.find('select').trigger('change');
        $allForms.find('.js-part1-id').val(recordId);
        $('.js-current-file').empty();
        $('#lqcSupervisorName, #lqcSupervisorAt').val('');
        $('#rejectionNotice').addClass('d-none').text('');

        resetDayRows();
        showDispositionDates();

        state = newState();
        saved = {};
        examTakes = { first: false, second: false };
        examListLoadedFor = '';
        showStatusBadge(null);
        showCancelInfo(null);
        applyPartState();
    }

    // ======================================================
    // Reset buttons: back to the saved values, or blank when nothing is saved.
    // Only the part that is currently editable can be reset. Nothing is sent to the server,
    // so the status never changes.
    // ======================================================

    // Counselling is saved once, so while it is editable nothing is saved yet: blank
    function resetPart2() {
        if (!isEditable(2)) return;
        resetFormKeep($('#formDisqualiPart2'));
    }

    // The examination number and its loaded exam data stay. Only the In-Charge picks are cleared.
    function resetPart4() {
        if (!isEditable(4)) return;
        clearFormValidation($part4);
        $('#firstTakeIncharged, #secondTakeIncharged').val('').trigger('change');
        applyPart4(); // the Second Take stays enabled or disabled as the exam requires
    }

    function resetPart5() {
        if (!isEditable(5)) return;
        resetFormKeep($part5, '.js-part1-id');
    }

    // Only the unsaved current day goes back to empty (and the chosen file is cleared).
    // Saved days are never touched. A file that is already saved is kept.
    function resetPart6() {
        if (!part6CanSave()) return;

        $part6.find('input[type="file"]').val('');

        if (part6HasDays()) {
            const day = part6Progress().next_day;

            $('.monitoring-day[data-day="' + day + '"]').each(function () {
                $(this).find('tr.day-row').remove();
                addMonitoringRow($(this));
            });
            $('.inspection-day[data-day="' + day + '"]').each(function () {
                $(this).find('tr.day-row').remove();
                addInspectionRow($(this));
            });
        }

        clearFormValidation($part6);
    }

    // The LQC Supervisor name/date are re-applied by applyPart7 because they come from the saved record
    function resetPart7() {
        const p7 = saved.part7 || null;
        if (!isEditable(7) || (p7 && !p7.can_edit)) return;

        $part7[0].reset();
        $part7.find('select').trigger('change.select2');
        showDispositionDates();
        fillPart7(p7);
        applyPart7();
        clearFormValidation($part7);
    }

    // ======================================================
    // Which parts are visible / editable (status <-> part)
    //   part above the current one: hidden
    //   current part: editable (unless View, Cancelled or Done)
    //   part below the current one: visible but disabled
    // ======================================================
    function isVisible(part) {
        if (part === 1) return true;
        return recordId !== '' && part <= state.current_part && state.skipped_parts.indexOf(part) === -1;
    }

    function isEditable(part) {
        return !viewMode && !state.locked && state.current_part === part;
    }

    function setFormEditable($form, editable) {
        $form.find('input, select').prop('disabled', !editable);
        $form.find('button[type="submit"], .btnResetPart').toggleClass('d-none', !editable);
    }

    function applyPartState() {
        applyPart1();
        applyPart2();
        applyPart3();
        applyPart4();
        applyPart5();
        applyPart6();
        applyPart7();
    }

    function applyPart1() {
        const $form = $('#formDisqualiPart1');

        // read by the dependent-dropdown code in PersonnelDisqualification.js
        part1Editable = isEditable(1);

        if (isEditable(1)) {
            // the sub-classification dropdown is enabled by the classification change handler
            $form.find('input, select').not('#subClassification').prop('disabled', false);
        } else {
            $form.find('input, select').prop('disabled', true);
        }
        $('#btnSubmitDisqualificationPart1, #btnResetPart1').toggleClass('d-none', !isEditable(1));
    }

    function applyPart2() {
        $('#cardPart2').toggleClass('d-none', !isVisible(2));
        if (!isVisible(2)) return;

        // Part 2 (counselling) is editable only until it is saved
        const editable2 = isEditable(2);
        $('#conductedByName, #counsellingDate').prop('disabled', !editable2);
        $('#btnSubmitDisqualificationPart2').prop('hidden', !editable2).prop('disabled', !editable2);
        $('#btnResetPart2').prop('hidden', !editable2);
    }

    function applyPart3() {
        $('#cardPart3').toggleClass('d-none', !isVisible(3));
        if (!isVisible(3)) return;

        // The main script shows Add Training, here it is only hidden when Part 3 is not editable
        if (!isEditable(3)) {
            $('#btnAddTraining').prop('hidden', true).prop('disabled', true);
        }
    }

    function applyPart4() {
        $('#cardPart4').toggleClass('d-none', !isVisible(4));
        if (!isVisible(4)) return;

        const editable = isEditable(4);
        $('#disqualiExam').prop('disabled', !editable);
        $('#firstTakeIncharged').prop('disabled', !(editable && examTakes.first));
        $('#secondTakeIncharged').prop('disabled', !(editable && examTakes.second));

        // an exam with only one take: the Second Take block is muted and shows a note (its fields are empty and disabled)
        const oneTakeExam = examTakes.first && !examTakes.second;
        $('.js-second-take').css('opacity', oneTakeExam ? 0.5 : '');
        $('#secondTakeNote').toggleClass('d-none', !oneTakeExam);

        $part4.find('button[type="submit"], .btnResetPart').toggleClass('d-none', !editable);
    }

    function applyPart5() {
        $('#cardPart5').toggleClass('d-none', !isVisible(5));
        setFormEditable($part5, isEditable(5));
    }

    function applyPart6() {
        const group = state.designation;
        const visible = isVisible(6);
        const canSave = part6CanSave();
        const isOperator = group === 'operator';
        const isInspector = group === 'inspector';
        const isMhTech = group === 'mh' || group === 'technician';

        $('#cardPart6Monitoring').toggleClass('d-none', !visible);
        $('#cardPart6Inspection').toggleClass('d-none', !(visible && (isOperator || isInspector)));

        $('#monitoringOperator').toggleClass('d-none', !isOperator);
        $('#monitoringInspector').toggleClass('d-none', !isInspector);
        $('#monitoringMhTech').toggleClass('d-none', !isMhTech);

        // the file inputs can only be used while Save can be used, and only for the designation they belong to
        $('#monitoringInspector').find('input').prop('disabled', !(canSave && isInspector));
        $('#monitoringMhTech').find('input').prop('disabled', !(canSave && isMhTech));
        $('#part6Buttons').toggleClass('d-none', !(visible && canSave));

        // the switch is for admins while Part 6 is open; the warning badge is for everyone while it is ON
        $('#part6BypassWrap').toggleClass('d-none', !(visible && part6HasDays() && isEditable(6) && part6Data().is_admin));
        $('#part6BypassBadge').toggleClass('d-none', !(visible && part6HasDays() && part6Data().bypass_day_limit));
        $('#part6Bypass').prop('checked', part6Data().bypass_day_limit === true);

        $('.monitoring-day, .inspection-day').each(function () {
            updateDayGroup($(this));
        });
        renderFiles();
        renderPart6Info();
    }

    // ======================================================
    // Part 4: Examination Result (recording only)
    // ======================================================
    function loadExamListOnce() {
        if (!employeeNo || !isEditable(4) || examListLoadedFor === recordId) return;
        examListLoadedFor = recordId;

        $.ajax({
            method: 'get',
            url: URLS.exams,
            data: { employee_no: employeeNo },
            dataType: 'json',
            success: function (list) {
                fillExamSelect(list);
            },
            error: function (xhr) {
                console.error('Load exams failed:', xhr.responseText);
                showError('Failed to load examinations.');
            },
        });
    }

    function fillExamSelect(list) {
        const $select = $('#disqualiExam');
        $select.empty().append($('<option>', { value: '', text: list.length ? 'Select Examination No.' : '-- No record found --', disabled: true, selected: true }));
        list.forEach(function (exam) {
            $select.append($('<option>', { value: exam.id, text: exam.text }));
        });
        $select.trigger('change.select2');
    }

    // The exam data is filled in by the system and cannot be typed
    function loadExamData(examResultId) {
        $.ajax({
            method: 'get',
            url: URLS.examData,
            data: { exam_result_id: examResultId },
            dataType: 'json',
            success: function (data) {
                // a slower answer for a previous exam is ignored
                if (String($('#disqualiExam').val()) !== String(examResultId)) return;
                showTakes(data.first_take, data.second_take);
            },
            error: function (xhr) {
                console.error('Load exam data failed:', xhr.responseText);
                showError('Failed to load the examination data.');
            },
        });
    }

    function showTakes(firstTake, secondTake) {
        setTake('first', firstTake);
        setTake('second', secondTake);
        applyPart4();
    }

    // prefix is 'first' or 'second'. take.incharged is only present on a saved record.
    function setTake(prefix, take) {
        const hasTake = take !== null && take !== undefined;
        examTakes[prefix] = hasTake;

        $('#' + prefix + 'TakeResult').val(hasTake ? take.result : '').trigger('change');
        $('#' + prefix + 'TakeDate').val(hasTake ? take.date_time : '');
        $('#' + prefix + 'TakeIncharged').val(hasTake && take.incharged ? take.incharged : '').trigger('change');
    }

    function fillPart4(p4) {
        if (!p4) return;

        fillExamSelect([{ id: p4.exam_result_id, text: p4.exam_no }]);
        $('#disqualiExam').val(p4.exam_result_id).trigger('change.select2');
        setTake('first', p4.first_take);
        setTake('second', p4.second_take);
    }

    // ======================================================
    // Part 5: QC Sample Check Result
    // ======================================================
    function qcSampleIsValid() {
        const first = (Number($part5.find('[name="qc_first_ok"]').val()) || 0) + (Number($part5.find('[name="qc_first_ng"]').val()) || 0);
        const second = (Number($part5.find('[name="qc_second_ok"]').val()) || 0) + (Number($part5.find('[name="qc_second_ng"]').val()) || 0);

        if (first > 10 || second > 10) {
            showError('OK + NG cannot be more than 10 pcs.');
            return false;
        }
        return true;
    }

    // ======================================================
    // Part 6: Monitoring Result + Inspection Result
    // One Save per day saves the Monitoring rows and the Inspection rows of the current day together.
    // Days are saved in order, once each, one day per calendar day. The server decides which day is current.
    // ======================================================

    function part6Data() {
        return saved.part6 || {};
    }

    // last_day = last saved day, next_day = day that can be saved next (7 = all six days saved)
    function part6Progress() {
        return part6Data().progress || { last_day: 0, next_day: 1, saved_today: false };
    }

    // Operator and QC Inspector use the Day 1 to 6 tables. MH and Technician only upload one file.
    function part6HasDays() {
        return state.designation === 'operator' || state.designation === 'inspector';
    }

    // Saved today and the bypass of the record is OFF: the next day opens tomorrow
    function part6WaitsForTomorrow() {
        return part6Progress().saved_today && !part6Data().bypass_day_limit;
    }

    // Save can be used when Part 6 is editable, today has no save yet (unless bypassed) and a day is still open
    function part6CanSave() {
        if (!isEditable(6)) return false;
        if (!part6HasDays()) return !part6Data().file_saved;

        return part6Progress().next_day <= 6 && !part6WaitsForTomorrow();
    }

    // saved | current | waiting (saved today, opens tomorrow) | locked
    function part6DayState(day) {
        const progress = part6Progress();

        if (day <= progress.last_day) return 'saved';
        if (day === progress.next_day) return part6WaitsForTomorrow() ? 'waiting' : 'current';
        return 'locked';
    }

    // Admin switch. The server decides; the switch goes back to the saved value until the data is reloaded.
    function changePart6Bypass() {
        const turnOn = $(this).is(':checked');
        $(this).prop('checked', !turnOn);

        const send = function () {
            sendPost(URLS.setBypass, { part1_id: recordId, bypass: turnOn ? 1 : 0 }, function (response) {
                afterSave(response, response.msg);
                loadParts(true);
            });
        };

        if (turnOn) {
            confirmAction('Turn ON the day limit bypass for this record? More than one day can then be saved on the same calendar day.', send);
        } else {
            send();
        }
    }

    // Each day starts with one empty row in both tables
    function resetDayRows() {
        $('.monitoring-day').each(function () {
            $(this).find('tr.day-row').remove();
            addMonitoringRow($(this));
        });
        $('.inspection-day').each(function () {
            $(this).find('tr.day-row').remove();
            addInspectionRow($(this));
        });
    }

    function addInspectionRow($tbody, values) {
        if ($tbody.find('tr.day-row').length >= MAX_INSPECTION_ROWS_PER_DAY) return;

        const $row = $(
            '<tr class="day-row">' +
                '<td><input type="text" class="form-control form-control-sm" data-field="part_name"></td>' +
                '<td><input type="text" class="form-control form-control-sm" data-field="lot_no"></td>' +
                '<td><input type="number" min="0" class="form-control form-control-sm" data-field="lot_qty_ipqc"></td>' +
                '<td><input type="number" min="0" class="form-control form-control-sm" data-field="sample_iqc_oqc"></td>' +
                '<td><input type="number" min="0" class="form-control form-control-sm" data-field="accept"></td>' +
                '<td><input type="number" min="0" class="form-control form-control-sm" data-field="reject"></td>' +
                '<td><input type="text" class="form-control form-control-sm" data-field="mode_of_defect"></td>' +
                '<td>' +
                    '<select class="form-control form-control-sm js-people mb-1" data-field="qc_inspector"></select>' +
                    '<input type="date" class="form-control form-control-sm" data-field="qc_date">' +
                '</td>' +
                '<td class="text-center"><button type="button" class="btn btn-danger btn-sm btnRemoveRow"><i class="fa fa-trash"></i></button></td>' +
            '</tr>'
        );

        fillPeopleSelect($row.find('select'));
        setValues($row, values, 'data-field');

        $tbody.append($row);
        renumberDayRows($tbody);
        updateDayGroup($tbody);
    }

    function addMonitoringRow($tbody, values) {
        if ($tbody.find('tr.day-row').length >= MAX_ROWS_PER_DAY) return;

        const $row = $(
            '<tr class="day-row">' +
                '<td><input type="date" class="form-control form-control-sm" data-field="date"></td>' +
                '<td><input type="time" class="form-control form-control-sm" data-field="time"></td>' +
                '<td><input type="text" class="form-control form-control-sm" data-field="po_series"></td>' +
                '<td><input type="text" class="form-control form-control-sm" data-field="sample"></td>' +
                '<td><input type="number" min="0" class="form-control form-control-sm" data-field="accept"></td>' +
                '<td><input type="number" min="0" class="form-control form-control-sm" data-field="reject"></td>' +
                '<td><input type="text" class="form-control form-control-sm" data-field="mode_of_defect"></td>' +
                '<td><select class="form-control form-control-sm js-people" data-field="qc_inspector"></select></td>' +
                '<td class="text-center"><button type="button" class="btn btn-danger btn-sm btnRemoveRow"><i class="fa fa-trash"></i></button></td>' +
            '</tr>'
        );

        fillPeopleSelect($row.find('select'));
        setValues($row, values, 'data-field');

        $tbody.append($row);
        renumberDayRows($tbody);
        updateDayGroup($tbody);
    }

    // Field names: monitoring[day][row][field] and inspection[day][row][field]
    function renumberDayRows($tbody) {
        const day = $tbody.data('day');
        const prefix = $tbody.hasClass('monitoring-day') ? 'monitoring' : 'inspection';

        $tbody.find('tr.day-row').each(function (index) {
            $(this).find('[data-field]').each(function () {
                $(this).attr('name', prefix + '[' + day + '][' + index + '][' + $(this).data('field') + ']');
            });
        });
    }

    // Badge, row count and enabled/disabled state of one day group.
    // Only the current day can be typed in. Saved, waiting and locked days are read-only.
    function updateDayGroup($tbody) {
        const day = Number($tbody.data('day'));
        const isMonitoring = $tbody.hasClass('monitoring-day');
        const maxRows = isMonitoring ? MAX_ROWS_PER_DAY : MAX_INSPECTION_ROWS_PER_DAY;
        const dayState = part6DayState(day);
        const tableApplies = isMonitoring ? state.designation === 'operator' : part6HasDays();
        const editable = tableApplies && dayState === 'current' && part6CanSave();
        const rowCount = $tbody.find('tr.day-row').length;
        const filled = $tbody.find(isMonitoring ? '[data-field="sample"]' : '[data-field="part_name"]').filter(function () {
            return $.trim($(this).val()) !== '';
        }).length;

        $tbody.find('.day-state')
            .removeClass('bg-success bg-primary bg-warning bg-secondary')
            .addClass(DAY_STATE_BADGES[dayState].css)
            .text(DAY_STATE_BADGES[dayState].text);
        $tbody.find('.day-count')
            .text(filled + ' / ' + maxRows + (isMonitoring ? ' samples' : ' lots'))
            .removeClass('bg-danger bg-success')
            .addClass(filled > 0 ? 'bg-success' : 'bg-danger');

        $tbody.find('input, select').prop('disabled', !editable);
        $tbody.find('.btnAddRow').prop('disabled', !editable || rowCount >= maxRows);
        $tbody.find('.btnRemoveRow').prop('disabled', !editable || rowCount <= 1);
    }

    // Message above the tables: which day is open, which is done, what happens next
    function renderPart6Info() {
        const $info = $('#part6DayInfo');
        const progress = part6Progress();
        let message = '';

        if (isVisible(6) && part6HasDays()) {
            if (part6Data().submitted || !isEditable(6)) {
                message = progress.last_day >= 6 ? 'Day 6 is saved. Part 6 is read-only.' : '';
            } else if (progress.next_day > 6) {
                message = 'All 6 days are saved. Use Submit Part 6 in the Action column of the list.';
            } else if (part6WaitsForTomorrow()) {
                message = 'Day ' + progress.last_day + ' was saved today. Day ' + progress.next_day + ' opens tomorrow.';
            } else {
                message = 'Day ' + progress.next_day + ' is open. Saved days: ' + progress.last_day + ' of 6.';
            }
        } else if (isVisible(6) && state.designation && !part6HasDays()) {
            message = part6Data().file_saved
                ? 'The Employee Quality Card is saved. Use Submit Part 6 in the Action column of the list.'
                : 'Upload the Employee Quality Card. It is saved once.';
        }

        $('#part6Day').val(progress.next_day);
        $info.text(message).toggleClass('d-none', message === '');
    }

    // Saves the current day: Monitoring Result + Inspection Result in one request
    function savePart6() {
        const day = part6Progress().next_day;

        if (!part6CanSave()) {
            showError('Part 6 cannot be saved now.');
            return;
        }

        if (part6HasDays()) {
            const $monitoring = $('.monitoring-day[data-day="' + day + '"]');
            const $inspection = $('.inspection-day[data-day="' + day + '"]');

            if (state.designation === 'operator' && $monitoring.find('[data-field="sample"]').filter(function () { return $.trim($(this).val()) !== ''; }).length === 0) {
                showError('Enter at least 1 sample in the Monitoring Result of Day ' + day + '.');
                return;
            }
            if ($inspection.find('[data-field="part_name"]').filter(function () { return $.trim($(this).val()) !== ''; }).length === 0) {
                showError('Enter at least 1 lot with a Part/Product name in the Inspection Result of Day ' + day + '.');
                return;
            }
            if (state.designation === 'inspector' && !part6Data().spot_audit_report && !$part6.find('[name="spot_audit_report"]')[0].files.length) {
                showError('Please upload the Spot Audit Report (required on Day 1).');
                return;
            }
        }

        $('#part6Day').val(day);
        const lastStep = !part6HasDays() || day === 6; // Day 6, or the one-time file of MH/Technician

        confirmAction(part6HasDays() ? 'Save Day ' + day + '? A saved day cannot be changed.' : 'Save the Employee Quality Card? It cannot be changed after this.', function () {
            savePart($part6, URLS.savePart6, function (response) {
                afterSave(response, part6HasDays() ? 'Day ' + day + ' saved.' : 'Employee Quality Card saved.');
                $part6.find('input[type="file"]').val('');

                if (lastStep) {
                    $modal.modal('hide'); // the list was redrawn by afterSave, so Submit Part 6 shows right away
                } else {
                    loadParts(true); // refresh the saved copy and the day states
                }
            });
        });
    }

    function fileUrl(field, filename) {
        return $('meta[name="storage-url"]').attr('content') + '/disqualification/' + recordId + '/' + field + '/' + encodeURIComponent(filename);
    }

    // Show the saved file name (link)
    function renderFiles() {
        const part6 = saved.part6 || {};
        const files = { employee_quality_card: part6.employee_quality_card, spot_audit_report: part6.spot_audit_report };
        const targets = { employee_quality_card: '#employeeQualityCardCurrent', spot_audit_report: '#spotAuditReportCurrent' };

        $.each(targets, function (field, selector) {
            const $label = $(selector).empty();
            if (files[field]) {
                $label.append('Current file: ').append($('<a>', { href: fileUrl(field, files[field]), target: '_blank', text: files[field] }));
            }
        });
    }

    // Fill the saved days. A day without saved rows keeps its one empty row.
    function fillPart6(part6) {
        if (!part6) return;

        $('.monitoring-day').each(function () {
            fillDayRows($(this), part6.days[$(this).data('day')], addMonitoringRow);
        });
        $('.inspection-day').each(function () {
            fillDayRows($(this), part6.inspection_days[$(this).data('day')], addInspectionRow);
        });
    }

    function fillDayRows($tbody, rows, addRow) {
        if (!rows || rows.length === 0) return;

        $tbody.find('tr.day-row').remove();
        rows.forEach(function (rowValues) {
            addRow($tbody, rowValues);
        });
    }

    // ======================================================
    // Part 7: Overall Disposition + sequential approval
    // ======================================================

    // 1 = back to normal operation (Re-certified Date), 2 = transfer (Date of Transfer), 3 = failed
    function showDispositionDates() {
        const value = String($('#dispositionResult').val() || '');

        $('#recertifiedDateGroup').toggleClass('d-none', value !== '1');
        $('#transferDateGroup').toggleClass('d-none', value !== '2');
        $('#recertifiedDate').prop('required', value === '1');
        $('#transferDate').prop('required', value === '2');

        if (value !== '1') $('#recertifiedDate').val('');
        if (value !== '2') $('#transferDate').val('');
    }

    function fillPart7(p7) {
        if (!p7) return;

        $('#dispositionResult').val(p7.disposition).trigger('change');
        $('#recertifiedDate').val(p7.recertified_date || '');
        $('#transferDate').val(p7.transfer_date || '');
    }

    function applyPart7() {
        $('#cardPart7').toggleClass('d-none', !isVisible(7));
        if (!isVisible(7)) return;

        const p7 = saved.part7 || null; // null until the disposition is saved
        const canEdit = !viewMode && !state.locked && state.current_part === 7 && (!p7 || p7.can_edit);

        // one save: disposition and the three approvers are editable together, until the record is sent for approval
        $part7.find('input, select').prop('disabled', !canEdit);
        $('#btnSaveDisposition, #btnResetPart7').toggleClass('d-none', !canEdit);

        // LQC Supervisor and date are automatic (the user who saved the disposition)
        $('#lqcSupervisorName').val(p7 && p7.lqc_supervisor_name ? p7.lqc_supervisor_name : '');
        $('#lqcSupervisorAt').val(p7 && p7.lqc_supervisor_at ? p7.lqc_supervisor_at : '');

        renderApprovers(p7, canEdit);
        renderRejectionNotice(p7);
    }

    // One block per approver: dropdown while Part 7 is editable, read-only name afterwards
    function renderApprovers(p7, canEdit) {
        const approvers = p7 ? p7.approvers : [];
        const showStatus = p7 && (p7.approval_status === 2 || p7.approval_status === 3);

        $.each([1, 2, 3], function (index, seq) {
            const approver = approvers.filter(function (a) { return a.seq === seq; })[0];
            const previous = approvers.filter(function (a) { return a.seq === seq - 1; })[0];
            const status = approver ? approver.status : 0; // 0 waiting, 1 pending (their turn), 2 done, 3 rejected
            const $block = $('.approver-block[data-seq="' + seq + '"]');
            const $approve = $('.btnApprove[data-seq="' + seq + '"]');
            const $reject = $('.btnReject[data-seq="' + seq + '"]');

            if (approver) {
                $('.js-approver[data-seq="' + seq + '"]').val(approver.approver_emp_no).trigger('change.select2');
            }

            $block.find('.approver-select').toggleClass('d-none', !canEdit);
            $block.find('.approver-name').toggleClass('d-none', !!canEdit)
                .text(approver ? (approver.approver_name || approver.approver_emp_no) : '-');

            // Pending, Done or Rejected
            const badge = status === 2 ? { text: 'Done', css: 'bg-success' }
                : status === 3 ? { text: 'Rejected', css: 'bg-danger' }
                : { text: 'Pending', css: showStatus && status === 1 ? 'bg-warning' : 'bg-secondary' };
            $block.find('.approver-badge').removeClass('bg-success bg-danger bg-warning bg-secondary').addClass(badge.css).text(badge.text);
            $block.find('.approver-remarks').text(status === 3 && approver.remarks ? 'Remarks: ' + approver.remarks : '');
            $block.find('.approver-date').text(status === 2 && approver.acted_at ? approver.acted_at : '-');
            $block.find('.approver-note').text(showStatus && approver && status === 0
                ? 'Waiting for ' + (previous && previous.approver_name ? previous.approver_name : 'the previous approver')
                : '');

            // the block border follows the state; a waiting block stays plain
            $block.removeClass('border-success border-danger border-primary')
                .addClass(status === 2 ? 'border-success' : status === 3 ? 'border-danger' : (showStatus && status === 1 ? 'border-primary' : ''));

            // the arrow after this block turns green once this approver is Done, otherwise it stays muted
            $('.approver-arrow[data-seq="' + seq + '"]').toggleClass('text-success', status === 2).toggleClass('text-muted', status !== 2);

            // only the selected approver, on their turn, can approve or reject
            const isTurn = !!(showStatus && approver && approver.status === 1);
            const canAct = isTurn && approver.can_act;
            $approve.toggleClass('d-none', !isTurn).prop('disabled', !canAct);
            $reject.toggleClass('d-none', !isTurn).prop('disabled', !canAct);
            if (isTurn && !canAct) {
                const who = approver.approver_name || 'the selected approver';
                $approve.attr('title', 'Only ' + who + ' can approve');
                $reject.attr('title', 'Only ' + who + ' can reject');
            }
        });
    }

    // When the record returns to the LQC Supervisor, show the latest rejection
    function renderRejectionNotice(p7) {
        const rejection = p7 && p7.approval_status !== 2 && p7.approval_status !== 3 ? p7.latest_rejection : null;
        const $notice = $('#rejectionNotice');

        if (rejection) {
            $notice.text('Rejected by ' + (rejection.approver_name || 'an approver') + ' on ' + rejection.rejected_at + '. Remarks: ' + rejection.remarks).removeClass('d-none');
        } else {
            $notice.addClass('d-none').text('');
        }
    }

    // Message when an approver is missing, otherwise ''. The same person can hold more than one role.
    function part7ApproverError() {
        const missing = [];

        $part7.find('.js-approver').each(function () {
            if (!$.trim($(this).val() || '')) {
                missing.push($(this).data('label'));
            }
        });

        return missing.length > 0 ? 'Select the ' + missing.join(', ') + '.' : '';
    }

    function approve(seq) {
        confirmAction('Approve this record?', function () {
            sendPost(URLS.approve, { part1_id: recordId, seq: seq }, function (response) {
                afterSave(response, 'Approved.');
                loadParts();
            });
        });
    }

    // A rejection needs remarks
    function reject(seq) {
        Swal.fire({
            title: 'Reject this record?',
            input: 'textarea',
            inputLabel: 'Remarks',
            inputPlaceholder: 'Enter the reason for rejection...',
            showCancelButton: true,
            confirmButtonText: 'Reject',
            inputValidator: function (value) {
                return !value || !value.trim() ? 'Remarks is required!' : undefined;
            },
        }).then(function (result) {
            if (!result.isConfirmed) return;

            sendPost(URLS.reject, { part1_id: recordId, seq: seq, remarks: result.value.trim() }, function (response) {
                afterSave(response, 'Rejected. The record is back to the LQC Supervisor.');
                loadParts();
            });
        });
    }
});
