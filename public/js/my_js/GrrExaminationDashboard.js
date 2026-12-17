$(document).ready(function () {

    const $section = $('#grrDashboardSection');
    const $cards = $('#grrDashboardCards');
    if (!$section.length || !$cards.length) return; // not the examination dashboard page

    const $loading = $('#grrDashboardLoading');
    const $trail = $('#grrDashboardTrail');
    const $trailText = $('#grrDashboardTrailText');
    const TRIAL_BADGE = { 1: 'badge-secondary', 2: 'badge-warning', 3: 'badge-primary' };
    const TRIAL_HEADER = { 1: 'bg-secondary text-white', 2: 'bg-warning', 3: 'bg-primary text-white' };

    let currentRequest = null;
    let grrItems = [];
    let examItems = [];
    let selectedGrr = null;
    let selectedExam = null;
    let employeeItems = [];
    let selectedEmployee = null;
    let currentTrial = 0;

    $section.select2({ theme: 'bootstrap-5' });

    // Selected values for later dashboard filtering.
    window.GrrExaminationDashboard = {
        getFilters: function () {
            return {
                section: $section.val() || '',
                grr_setting_id: selectedGrr ? selectedGrr.id : '',
                exam_grouping_id: selectedExam ? selectedExam.id : '',
                exam_employee_id: selectedEmployee ? selectedEmployee.id : '',
                emp_id: selectedEmployee ? selectedEmployee.emp_id : ''
            };
        }
    };

    function notifyFilterChanged() {
        $(document).trigger('grrDashboardFilterChanged', [window.GrrExaminationDashboard.getFilters()]);
    }

    function renderAlert(text, type) {
        $('#grrDashboardSearchWrap').hide();
        $searchWrap.hide();
        $cards.empty().append(
            $('<div>', { class: 'col-12 text-center' }).append(
                $('<div>', { class: 'alert alert-' + type, text: text })
            )
        );
    }

    function updateTrail() {
        if (!selectedGrr) {
            $trail.hide();
            return;
        }
        let text = 'Section: ' + $section.val() + '  ›  GRR: ' + selectedGrr.label;
        if (selectedExam) text += '  ›  Exam: ' + selectedExam.ctrl_number;
        if (selectedEmployee) text += '  ›  Employee: ' + (selectedEmployee.name || selectedEmployee.emp_id);
        $trailText.text(text);
        $trail.show();
    }

    function cancelRequest() {
        if (currentRequest) {
            currentRequest.abort();
            currentRequest = null;
        }
        $loading.hide();
    }

    // Runs a GET request; stale/aborted responses are ignored.
    function load(url, data, onDone) {
        cancelRequest();
        $loading.show();

        const request = $.ajax({ type: 'GET', url: url, data: data, dataType: 'json' });
        currentRequest = request;

        request.done(function (response) {
            if (currentRequest !== request) return;
            onDone((response && response.data) || []);
        });

        request.fail(function (xhr, textStatus) {
            if (textStatus === 'abort' || currentRequest !== request) return;

            let text = 'Failed to load data. Please try again.';
            if (xhr.status === 401) {
                text = 'Your session has expired. Please log in again.';
            } else if (xhr.responseJSON && xhr.responseJSON.message) {
                text = xhr.responseJSON.message;
            }
            renderAlert(text, 'danger');
        });

        request.always(function () {
            if (currentRequest === request) {
                currentRequest = null;
                $loading.hide();
            }
        });
    }

    const $searchWrap = $('#grrDashboardSearchWrap');
    const $search = $('#grrDashboardSearch');
    let searchSubtitle = false; // employee cards also match the employee number

    function applySearch() {
        const term = $.trim($search.val()).toLowerCase();
        let shown = 0;
        $cards.children('.col-lg-3').each(function () {
            const $c = $(this);
            const text = ($c.find('.exam-title').text() + (searchSubtitle ? ' ' + $c.find('.exam-subtitle').text() : '') + ' ' + ($c.find('.exam-card').attr('data-search') || '')).toLowerCase();
            const match = term === '' || text.indexOf(term) !== -1;
            $c.toggle(match);
            if (match) shown++;
        });
        $cards.children('.grr-no-match').remove();
        if (term !== '' && shown === 0) {
            $cards.append($('<div>', { class: 'col-12 text-center mt-4 grr-no-match' }).append($('<div>', { class: 'alert alert-info', text: 'No results found.' })));
        }
    }

    function showSearch(visible, placeholder, withSubtitle) {
        searchSubtitle = !!withSubtitle;
        $search.val('').attr('placeholder', placeholder || 'Search');
        $searchWrap.toggle(visible);
    }

    $search.on('input', applySearch);

    function cardColumn($card) {
        return $('<div>', { class: 'col-lg-3 col-md-4 col-sm-6 mt-4' }).append($card);
    }


    // ------------------------------------------------------- edit examination date
    // registered before the card click handler so the button does not also open the card
    $cards.on('click', '.btnEditExamDate', function (e) {
        e.stopImmediatePropagation();
        const item = employeeItems.find(function (x) { return x.id === Number($(this).data('id')); }.bind(this));
        if (!item) return;

        $('#editExamDateId').val(item.id);
        $('#editExamDateName').text(item.name || item.emp_id);
        $('#editExamDateValue').val(item.exam_date || '').attr('max', new Date().toISOString().slice(0, 10));
        $('#modalEditExamDate').modal('show');
    });

    $('#formEditExamDate').on('submit', function () {
        const id = Number($('#editExamDateId').val());
        const date = $('#editExamDateValue').val();
        if (!date) {
            showError('Please select the examination date.');
            return;
        }

        const $btn = $('#btnSaveExamDate').prop('disabled', true);
        $.ajax({
            url: 'update_grr_exam_date',
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            data: { exam_employee_id: id, exam_date: date },
            success: function (res) {
                const item = employeeItems.find(function (x) { return x.id === id; });
                if (item) {
                    item.exam_date = res.exam_date;
                    item.exam_date_label = res.exam_date_label;
                }
                $('#modalEditExamDate').modal('hide');
                showSuccess(res.message || 'Examination date updated.');
                renderEmployeeCards();
            },
            error: function (xhr) {
                showError((xhr.responseJSON && xhr.responseJSON.message) || 'Unable to update the examination date.');
            },
            complete: function () {
                $btn.prop('disabled', false);
            }
        });
    });

    function examDateRow(item) {
        return $('<div>', { class: 'text-center mt-2' })
            .append($('<span>', { text: 'Exam Date: ' + (item.exam_date_label || '-') + ' ' }))
            .append($('<button>', { type: 'button', class: 'btn btn-xs btn-outline-secondary btnEditExamDate', 'data-id': item.id, title: 'Edit examination date', html: '<i class="fas fa-edit"></i>' }));
    }

    function renderGrrCards() {
        if (grrItems.length === 0) {
            renderAlert('No examinations are available for section ' + $section.val() + '.', 'warning');
            return;
        }

        $cards.empty();
        showSearch(false);
        grrItems.forEach(function (item) {
            const $card = $('<div>', { class: 'exam-card is-clickable', 'data-id': item.id })
                .append($('<div>', { class: 'exam-title', text: item.grr_sample }))
                .append($('<div>', { class: 'exam-subtitle', text: item.grr_no }))
                .append(
                    $('<div>', { class: 'exam-meta' }).append(
                        $('<div>').append($('<strong>', { text: 'Section: ' })).append(document.createTextNode(item.section))
                    )
                );
            $cards.append(cardColumn($card));
        });
    }

    function renderExamCards() {
        if (examItems.length === 0) {
            renderAlert('No examination settings are available for this GRR.', 'warning');
            return;
        }

        $cards.empty();
        showSearch(true, 'Search control number or employee...', false);
        examItems.forEach(function (item) {
            const $card = $('<div>', { class: 'exam-card is-clickable', 'data-id': item.id, 'data-search': item.employee_search || '' })
                .append($('<div>', { class: 'exam-title', text: item.ctrl_number || '-' }))
                .append($('<div>', { class: 'exam-subtitle', text: item.description || '' }))
                .append($('<div>', { class: 'exam-purpose', text: item.purpose || '' }))
                .append(
                    $('<div>', { class: 'exam-meta' })
                        // No examinees left means everyone is done
                        .append(
                            $('<div>').append($('<strong>', { text: 'Examinees: ' })).append(
                                Number(item.employees_count) === 0
                                    ? $('<span>', { class: 'badge badge-info', text: 'For Checking' })
                                    : document.createTextNode(item.employees_count)
                            )
                        )
                        .append($('<div>').append($('<strong>', { text: 'Conducted By: ' })).append(document.createTextNode(item.conducted_by || '-')))
                        .append($('<div>').append($('<strong>', { text: 'Checked By: ' })).append(document.createTextNode(item.checked_by || '-')))
                );
            $cards.append(cardColumn($card));
        });
    }

    function renderEmployeeCards() {
        if (employeeItems.length === 0) {
            renderAlert('No employees are available to take this examination.', 'warning');
            return;
        }

        $cards.empty();
        showSearch(true, 'Search employee name or number...', true);
        employeeItems.forEach(function (employee) {
            const isDone = employee.exam_status === 3;
            const trial = employee.trial || 1;
            let badgeCss = isDone ? 'badge-info' : (TRIAL_BADGE[trial] || 'badge-secondary');
            let statusText = isDone ? 'For Checking' : 'Trial ' + trial + (employee.exam_status > 0 ? ' - In Progress' : ' - Not Started');

            // Once checked, show the outcome instead of "For Checking"
            if (isDone && employee.exam_result === 1) {
                badgeCss = 'badge-success';
                statusText = 'Passed - Take ' + employee.take;
            } else if (isDone && employee.exam_result === 2) {
                badgeCss = 'badge-danger';
                statusText = 'Failed';
            }
            const isSelected = selectedEmployee && selectedEmployee.id === employee.id;

            const $card = $('<div>', { class: 'exam-card is-clickable' + (isSelected ? ' is-selected' : ''), 'data-id': employee.id })
                .append($('<div>', { class: 'exam-title', text: employee.name || employee.emp_id }))
                .append($('<div>', { class: 'exam-subtitle', text: 'Employee No.: ' + employee.emp_id }))
                .append(
                    $('<div>', { class: 'text-center' }).append($('<span>', { class: 'badge p-2 ' + badgeCss, text: statusText }))
                );

            $card.append(examDateRow(employee));

            // A retake: show the current take and keep the result of each previous take (click to view it)
            if (employee.take > 1) {
                $card.append($('<div>', { class: 'text-center text-muted mt-2', text: 'Take ' + employee.take + ' of 3' }));
            }

            if ((employee.history || []).length > 0) {
                const $history = $('<div>', { class: 'text-center mt-2' });
                employee.history.forEach(function (entry) {
                    $history.append(
                        $('<span>', {
                            class: 'btnViewPastTake badge mr-1 ' + (entry.exam_result === 1 ? 'badge-success' : 'badge-danger'),
                            style: 'cursor: pointer;',
                            title: 'View the result of this take',
                            'data-take': entry.take,
                            text: 'Take ' + entry.take + ': ' + (entry.exam_result === 1 ? 'Passed' : 'Failed')
                        })
                    );
                });
                $card.append($history);
            }

            $cards.append(cardColumn($card));
        });
    }

    // Passed / Failed buttons (1 - Passed, 2 - Failed, null - not set yet)
    // isCurrent = false for the result of a previous take: only the badge is shown
    function buildPassFailControls(currentResult, isCurrent, take) {
        const $wrap = $('<div>', { class: 'd-flex align-items-center flex-wrap' });
        const $label = $('<span>', { class: 'badge p-2 mr-3' });
        const $btnPass = $('<button>', { type: 'button', class: 'btn btn-sm mr-2' }).html('<i class="fas fa-check"></i> Passed');
        const $btnFail = $('<button>', { type: 'button', class: 'btn btn-sm' }).html('<i class="fas fa-times"></i> Failed');

        function refresh(result) {
            $label
                .removeClass('badge-success badge-danger badge-secondary')
                .addClass(result === 1 ? 'badge-success' : (result === 2 ? 'badge-danger' : 'badge-secondary'))
                .text(result === 1 ? 'Passed - Take ' + take : (result === 2 ? 'Failed - Take ' + take : 'Result: Pending'));

            // The chosen button is solid, the other is outlined
            $btnPass.toggleClass('btn-success', result === 1).toggleClass('btn-outline-success', result !== 1);
            $btnFail.toggleClass('btn-danger', result === 2).toggleClass('btn-outline-danger', result !== 2);

            // Passed is final: no more buttons
            if (result === 1) {
                $btnPass.remove();
                $btnFail.remove();
            }
        }

        function save(result) {
            const verb = result === 1 ? 'Passed' : 'Failed';
            let message = 'Mark ' + (selectedEmployee ? selectedEmployee.name : 'this employee') + ' as ' + verb + '?';

            if (result === 2) {
                message += take < 3
                    ? ' The examination will be reset for a retake (Take ' + (take + 1) + '). The result of this take is kept.'
                    : ' This was the last take.';
            }

            Swal.fire({
                text: message,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes'
            }).then(function (answer) {
                if (!answer.isConfirmed) return;

                $btnPass.add($btnFail).prop('disabled', true);

                $.ajax({
                    type: 'POST',
                    url: 'save_grr_exam_pass_fail',
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    data: {
                        exam_grouping_id: selectedExam.id,
                        exam_employee_id: selectedEmployee.id,
                        exam_result: result
                    },
                    dataType: 'json'
                }).done(function (response) {
                    // Keep the employee list in sync so the card shows the result when you go back
                    employeeItems.forEach(function (item) {
                        if (!selectedEmployee || item.id !== selectedEmployee.id) return;

                        if (response.retake) {
                            // Failed: the previous result goes to the history and the exam starts again at trial 1
                            item.history = (item.history || []).concat([{ take: take, exam_result: 2 }]);
                            item.take = response.take;
                            item.exam_status = 0;
                            item.exam_result = null;
                            item.trial = 1;
                        } else {
                            item.exam_result = response.exam_result;
                        }
                    });

                    Swal.fire({ icon: 'success', text: response.message, timer: 2000, showConfirmButton: false });

                    if (response.retake) {
                        // Back to the employee list, where the employee is ready for the retake
                        $('#btnGrrDashboardBack').trigger('click');
                        return;
                    }

                    refresh(response.exam_result);
                }).fail(function (xhr) {
                    Swal.fire({
                        icon: 'error',
                        text: (xhr.responseJSON && xhr.responseJSON.message) || 'Unable to save the result.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                }).always(function () {
                    $btnPass.add($btnFail).prop('disabled', false);
                });
            });
        }

        $btnPass.on('click', function () { save(1); });
        $btnFail.on('click', function () { save(2); });

        refresh(currentResult === 1 || currentResult === 2 ? currentResult : null);

        $wrap.append($label);

        // Buttons only while the result can still be set: never once Passed, never for a previous take
        if (currentResult !== 1 && isCurrent !== false) {
            $wrap.append($btnPass).append($btnFail);
        }

        // Already Failed but not retaken yet (e.g. marked before retakes existed): start the next take
        if (isCurrent !== false && currentResult === 2 && take < 3) {
            const $btnRetake = $('<button>', { type: 'button', class: 'btn btn-sm btn-primary ml-3' })
                .html('<i class="fas fa-redo"></i> Start Retake (Take ' + (take + 1) + ')')
                .on('click', function () { save(2); });

            $wrap.append($btnRetake);
        }

        return $wrap;
    }

    function renderResult(data) {
        const exam = data.exam || {};
        const employee = data.employee || {};
        const rows = data.rows || [];
        const passed = rows.filter(function (row) { return row.score === 'Yes'; }).length;

        const $header = $('<div>', { class: 'card' }).append(
            $('<div>', { class: 'card-body' })
                .append($('<h4>', { class: 'mb-3', text: 'Examination ' + (exam.ctrl_number || '') + ' - Result' + (data.take > 1 || data.is_current === false ? ' (Take ' + data.take + ')' : '') }))
                .append($('<span>', { class: 'badge badge-info p-2 mb-3', text: 'For Checking - ' + (data.date_taken || '-') }))
                .append($('<div>', { class: 'mb-1' }).append($('<strong>', { text: 'Examinee: ' })).append(document.createTextNode((employee.name || '') + ' (' + (employee.emp_id || '') + ')')))
                .append($('<div>', { class: 'mb-1' }).append($('<strong>', { text: 'Description: ' })).append(document.createTextNode(exam.description || '-')))
                .append($('<div>', { class: 'mb-3' }).append($('<strong>', { text: 'Score: ' })).append(document.createTextNode(passed + ' / ' + rows.length)))
                .append(buildPassFailControls(data.exam_result, data.is_current !== false, data.take || 1))
        );

        function answerCell(answer, reference) {
            const $td = $('<td>', { class: 'text-center' });
            if (answer === null || answer === undefined) return $td.text('-');
            return $td.text(answer).addClass(answer === reference ? '' : 'text-danger font-weight-bold');
        }

        const $head = $('<tr>')
            .append($('<th>', { text: 'Sample No' }))
            .append($('<th>', { text: 'Reference' }))
            .append($('<th>', { text: 'Series Name' }))
            .append($('<th>', { text: 'Defect' }))
            .append($('<th>', { text: 'Location' }))
            .append($('<th>', { class: 'text-center ' + TRIAL_HEADER[1], text: 'Trial 1 Answer' }))
            .append($('<th>', { class: 'text-center ' + TRIAL_HEADER[2], text: 'Trial 2 Answer' }))
            .append($('<th>', { class: 'text-center ' + TRIAL_HEADER[3], text: 'Trial 3 Answer' }))
            .append($('<th>', { class: 'text-center', text: 'Score' }));

        const $body = $('<tbody>');
        if (rows.length === 0) {
            $body.append($('<tr>').append($('<td>', { colspan: 9, class: 'text-center text-muted', text: 'No questionnaire items found.' })));
        }
        rows.forEach(function (row) {
            $body.append(
                $('<tr>')
                    .append($('<td>', { text: row.number }))
                    .append($('<td>', { class: 'text-center', text: row.reference || '-' }))
                    .append($('<td>', { text: row.series_name || '-' }))
                    .append($('<td>', { text: row.defect || '-' }))
                    .append($('<td>', { text: row.location || '-' }))
                    .append(answerCell(row.trial_1, row.reference))
                    .append(answerCell(row.trial_2, row.reference))
                    .append(answerCell(row.trial_3, row.reference))
                    .append(
                        $('<td>', { class: 'text-center' }).append(
                            $('<span>', { class: 'badge ' + (row.score === 'Yes' ? 'badge-success' : 'badge-danger'), text: row.score })
                        )
                    )
            );
        });

        const $table = $('<table>', { class: 'table table-bordered table-sm table-hover bg-white mb-0' })
            .append($('<thead>', { class: 'thead-light' }).append($head))
            .append($body);

        $searchWrap.hide();
        $cards.empty().append(
            $('<div>', { class: 'col-12 mt-3' })
                .append($header)
                .append($('<div>', { class: 'card mt-3' }).append($('<div>', { class: 'table-responsive' }).append($table)))
        );
    }

    function renderExamination(data) {
        const exam = data.exam || {};
        const employee = data.employee || {};
        const questions = data.questions || [];
        currentTrial = parseInt(data.trial, 10) || 1;

        function infoRow(label, value) {
            return $('<div>', { class: 'mb-1' })
                .append($('<strong>', { text: label + ': ' }))
                .append(document.createTextNode(value || '-'));
        }

        const $header = $('<div>', { class: 'card' }).append(
            $('<div>', { class: 'card-body' })
                .append($('<h4>', { class: 'mb-3', text: 'Examination ' + (exam.ctrl_number || '') }))
                .append(
                    $('<div>', { class: 'mb-3' }).append(
                        $('<span>', { class: 'badge p-2 ' + (TRIAL_BADGE[currentTrial] || 'badge-secondary'), text: (data.take > 1 ? 'Take ' + data.take + ' - ' : '') + 'Trial ' + currentTrial + ' of 3 - ' + (data.trial_label || '') })
                    )
                )
                .append(infoRow('Examinee', (employee.name || '') + ' (' + (employee.emp_id || '') + ')'))
                .append(infoRow('Description', exam.description))
                .append(infoRow('Purpose', exam.purpose))
                .append(infoRow('Instructions', exam.instructions))
        );

        const $form = $('<form>', { id: 'formGrrExamAnswers', autocomplete: 'off' });

        if (questions.length === 0) {
            $form.append($('<div>', { class: 'alert alert-warning text-center', text: 'No questionnaire items have been set up for this GRR.' }));
        } else {
            questions.forEach(function (question) {
                const inputId = 'grrAnswer' + question.id;

                $form.append(
                    $('<div>', { class: 'card mb-3' }).append(
                        $('<div>', { class: 'card-body' }).append(
                            $('<div>', { class: 'd-flex align-items-start' })
                                .append($('<span>', { class: 'badge badge-dark mr-3 mt-1', text: question.number }))
                                .append(
                                    $('<div>', { class: 'flex-grow-1' })
                                        .append(infoRow('Series Name', question.series_name))
                                        .append(infoRow('Location', question.location))
                                        .append(
                                            $('<div>', { class: 'form-group mt-2 mb-0' })
                                                .append($('<label>', { for: inputId, class: 'font-weight-bold', text: 'Answer' }))
                                                .append(
                                                    $('<select>', {
                                                        id: inputId,
                                                        class: 'form-control grr-answer-input',
                                                        style: 'max-width: 120px;',
                                                        'data-question-id': question.id,
                                                        required: true
                                                    })
                                                        .append($('<option>', { value: '', text: '-- Select --' }))
                                                        .append($('<option>', { value: '0', text: '0' }))
                                                        .append($('<option>', { value: '1', text: '1' }))
                                                )
                                        )
                                )
                        )
                    )
                );
            });

            $form.append(
                $('<button>', { type: 'submit', class: 'btn btn-dark', id: 'btnGrrSaveAnswers' })
                    .append($('<i>', { class: 'fas fa-save' }))
                    .append(document.createTextNode(' Save'))
            );
        }

        $searchWrap.hide();
        $cards.empty().append($('<div>', { class: 'col-12 mt-3' }).append($header).append($form));
    }

    function saveAnswers() {
        const answers = {};
        let missing = false;

        $('#formGrrExamAnswers .grr-answer-input').each(function () {
            const value = $.trim($(this).val());
            if (value === '') missing = true;
            answers[$(this).data('question-id')] = value;
        });

        if (missing) {
            Swal.fire({ icon: 'warning', text: 'Please answer all items before saving.' });
            return;
        }

        const trial = currentTrial;

        Swal.fire({
            text: trial < 3
                ? 'Save your Trial ' + trial + ' answers? You will not be able to change them after saving.'
                : 'Save your Trial 3 answers and complete the examination? You will not be able to change them after saving.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Save'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            const $btn = $('#btnGrrSaveAnswers').prop('disabled', true);

            $.ajax({
                type: 'POST',
                url: 'save_grr_exam_answers',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                data: {
                    exam_grouping_id: selectedExam.id,
                    exam_employee_id: selectedEmployee.id,
                    trial: trial,
                    answers: answers
                },
                dataType: 'json'
            }).done(function (response) {
                Swal.fire({ icon: 'success', text: response.message || 'Answers saved successfully!', timer: 2000, showConfirmButton: false });

                // Return to the examinee list; remaining trials are taken from there.
                selectedEmployee = null;
                currentTrial = 0;
                updateTrail();
                notifyFilterChanged();
                load('fetch_grr_exam_employees_by_exam', { exam_grouping_id: selectedExam.id }, function (items) {
                    employeeItems = items;
                    renderEmployeeCards();
                });
            }).fail(function (xhr) {
                let text = 'Failed to save your answers. Please try again.';
                if (xhr.status === 401) {
                    text = 'Your session has expired. Please log in again.';
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    text = xhr.responseJSON.message;
                }
                Swal.fire({ icon: 'error', text: text });
                $btn.prop('disabled', false);
            });
        });
    }

    $cards.on('submit', '#formGrrExamAnswers', function (e) {
        e.preventDefault();
        saveAnswers();
    });


    function resetAll() {
        cancelRequest();
        grrItems = [];
        examItems = [];
        employeeItems = [];
        selectedGrr = null;
        selectedExam = null;
        selectedEmployee = null;
        updateTrail();
        renderAlert('Please select a section to display.', 'warning');
    }

    $section.on('change', function () {
        const section = $(this).val();

        resetAll();
        notifyFilterChanged();

        if (!section) return;

        load('fetch_grr_examinations_by_section', { section: section }, function (items) {
            grrItems = items;
            renderGrrCards();
        });
    });

    // Result of a previous take (kept after a failed take was retaken)
    $cards.on('click', '.btnViewPastTake', function () {
        const id = $(this).closest('.exam-card').data('id');
        const employee = employeeItems.find(function (item) { return item.id === id; });
        if (!employee || selectedEmployee) return;

        selectedEmployee = { id: employee.id, emp_id: employee.emp_id, name: employee.name };
        updateTrail();
        notifyFilterChanged();

        load(
            'fetch_grr_exam_result',
            { exam_grouping_id: selectedExam.id, exam_employee_id: employee.id, take: $(this).data('take') },
            function (data) { renderResult(Array.isArray(data) ? {} : data); }
        );
    });

    $cards.on('click', '.exam-card.is-clickable', function (e) {
        // A click on a past-take badge is handled above
        if ($(e.target).closest('.btnViewPastTake').length) return;

        const id = $(this).data('id');

        // Step 1: GRR card -> grr_exam_settings
        if (!selectedGrr) {
            const grr = grrItems.find(function (item) { return item.id === id; });
            if (!grr) return;

            selectedGrr = { id: grr.id, label: grr.label };
            updateTrail();
            notifyFilterChanged();

            load('fetch_grr_exam_settings_by_grr', { grr_setting_id: grr.id }, function (items) {
                examItems = items;
                renderExamCards();
            });
            return;
        }

        // Step 2: exam setting card -> grr_exam_employees (to pick the examinee)
        if (!selectedExam) {
            const exam = examItems.find(function (item) { return item.id === id; });
            if (!exam) return;

            selectedExam = { id: exam.id, ctrl_number: exam.ctrl_number };
            updateTrail();
            notifyFilterChanged();

            load('fetch_grr_exam_employees_by_exam', { exam_grouping_id: exam.id }, function (items) {
                employeeItems = items;
                renderEmployeeCards();
            });
            return;
        }

        // Step 3: employee card -> the employee taking the examination -> show the questionnaire
        if (!selectedEmployee) {
            const employee = employeeItems.find(function (item) { return item.id === id; });
            if (!employee) return;

            selectedEmployee = { id: employee.id, emp_id: employee.emp_id, name: employee.name };
            updateTrail();
            notifyFilterChanged();

            const params = { exam_grouping_id: selectedExam.id, exam_employee_id: employee.id };

            if (employee.exam_status === 3) {
                load('fetch_grr_exam_result', params, function (data) { renderResult(Array.isArray(data) ? {} : data); });
            } else {
                load('fetch_grr_examination_for_employee', params, renderExamination);
            }
        }
    });

    $('#btnGrrDashboardBack').on('click', function () {
        cancelRequest();

        if (selectedEmployee) {
            selectedEmployee = null;
            updateTrail();
            notifyFilterChanged();
            renderEmployeeCards();
        } else if (selectedExam) {
            selectedExam = null;
            selectedEmployee = null;
            employeeItems = [];
            updateTrail();
            notifyFilterChanged();
            renderExamCards();
        } else if (selectedGrr) {
            selectedGrr = null;
            examItems = [];
            updateTrail();
            notifyFilterChanged();
            renderGrrCards();
        }
    });
});
