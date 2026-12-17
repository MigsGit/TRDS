$(document).ready(function () {

    const $section = $('#msaDashboardSection');
    const $cards = $('#msaDashboardCards');
    if (!$section.length || !$cards.length) return; // not the MSA examination page

    const $loading = $('#msaDashboardLoading');
    const $trail = $('#msaDashboardTrail');
    const $trailText = $('#msaDashboardTrailText');

    const csrf = $('meta[name="csrf-token"]').attr('content');

    let currentRequest = null;
    let positionItems = [];
    let examItems = [];
    let selectedPosition = null;
    let selectedExam = null;
    let selectedSampleId = null;
    let examData = null;
    const imageBase = 'storage/app/public/msa_questionnaire_attachment/';

    $section.select2({ theme: 'bootstrap-5' });

    // ---------------------------------------------------------------- helpers
    function errorMessage(xhr, fallback) {
        if (xhr.status === 401) return 'Your session has expired. Please log in again.';
        return (xhr.responseJSON && xhr.responseJSON.message) || fallback;
    }

    function renderAlert(text, type) {
        $('#msaDashboardSearchWrap').hide();
        $cards.empty().append(
            $('<div>', { class: 'col-12 text-center' }).append($('<div>', { class: 'alert alert-' + type, text: text }))
        );
    }

    function updateTrail() {
        if (!selectedPosition) {
            $trail.hide();
            return;
        }
        let text = 'Section: ' + $section.val() + '  ›  Position: ' + selectedPosition.position;
        if (selectedExam) text += '  ›  Employee: ' + (selectedExam.name || selectedExam.emp_id);
        if (selectedExam && selectedSampleId && examData) {
            const picked = (examData.samples || []).find(function (x) { return x.id === selectedSampleId; });
            if (picked) text += '  ›  ' + (picked.type || 'Sample');
        }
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
            renderAlert(errorMessage(xhr, 'Failed to load data. Please try again.'), 'danger');
        });

        request.always(function () {
            if (currentRequest === request) {
                currentRequest = null;
                $loading.hide();
            }
        });
    }

    const $searchWrap = $('#msaDashboardSearchWrap');
    const $search = $('#msaDashboardSearch');

    function applySearch() {
        const term = $.trim($search.val()).toLowerCase();
        let shown = 0;
        $cards.children('.col-lg-3').each(function () {
            const text = ($(this).find('.exam-title').text() + ' ' + $(this).find('.exam-subtitle').text()).toLowerCase();
            const match = term === '' || text.indexOf(term) !== -1;
            $(this).toggle(match);
            if (match) shown++;
        });
        $cards.children('.msa-no-match').remove();
        if (term !== '' && shown === 0) {
            $cards.append($('<div>', { class: 'col-12 text-center mt-4 msa-no-match' }).append($('<div>', { class: 'alert alert-info', text: 'No results found.' })));
        }
    }

    function showSearch(visible) {
        $search.val('');
        $searchWrap.toggle(visible);
    }

    $search.on('input', applySearch);

    function cardColumn($card) {
        return $('<div>', { class: 'col-lg-3 col-md-4 col-sm-6 mt-4' }).append($card);
    }

    function meta(label, value) {
        return $('<div>').append($('<strong>', { text: label + ': ' })).append(document.createTextNode(value));
    }


    // ------------------------------------------------------- edit examination date
    // registered before the card click handler so the button does not also open the card
    $cards.on('click', '.btnEditExamDate', function (e) {
        e.stopImmediatePropagation();
        const item = examItems.find(function (x) { return x.id === Number($(this).data('id')); }.bind(this));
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
            url: 'update_msa_exam_date',
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            data: { exam_employee_id: id, exam_date: date },
            success: function (res) {
                const item = examItems.find(function (x) { return x.id === id; });
                if (item) {
                    item.exam_date = res.exam_date;
                    item.exam_date_label = res.exam_date_label;
                }
                $('#modalEditExamDate').modal('hide');
                showSuccess(res.message || 'Examination date updated.');
                renderExamCards();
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

    // ----------------------------------------------------------- checker result
    // Card status: Not Started / Ongoing / Done (every sample is finished: passed, or failed on its last take)
    function cardStatus(item) {
        if (item.exam_result === 1 || item.exam_result === 2) return { text: 'Done', css: 'badge-success' };
        if (item.started || item.exam_status === 3) return { text: 'Ongoing', css: 'badge-warning' };
        return { text: 'Not Started', css: 'badge-secondary' };
    }

    // Results of the previous takes
    function historyRow(item) {
        const $row = $('<div>', { class: 'text-center mt-2' });
        (item.history || []).forEach(function (entry) {
            $row.append($('<span>', { class: 'badge mr-1 ' + (entry.exam_result === 1 ? 'badge-success' : 'badge-danger'), text: (entry.type ? entry.type + ' ' : '') + 'Take ' + entry.take + ': ' + (entry.exam_result === 1 ? 'Passed' : 'Failed') }));
        });
        return $row;
    }

    // Overall status of the examination (the checker marks each sample separately)
    function examStatusBadge(exam) {
        const result = exam.exam_result;
        const cls = result === 1 ? 'badge-success' : result === 2 ? 'badge-danger' : Number(exam.exam_status) === 3 ? 'badge-info' : 'badge-secondary';
        const text = result === 1 ? 'Passed' : result === 2 ? 'Failed' : Number(exam.exam_status) === 3 ? 'For Checking' : 'In Progress';

        return $('<div>', { class: 'mt-3' }).append($('<span>', { class: 'badge p-2 ' + cls, text: text }));
    }

    // Passed / Failed of one sample (Magplate or Sockets) for its current take, once all its trials are submitted
    function sampleResultControls(sample, exam) {
        const $wrap = $('<div>', { class: 'text-center mt-2' });
        const result = sample.result;
        const take = Number(sample.take) || 1;
        const maxTake = Number(sample.max_take) || 3;

        if (result === 1 || result === 2) {
            return $wrap.append($('<span>', { class: 'badge p-2 ' + (result === 1 ? 'badge-success' : 'badge-danger'), text: (result === 1 ? 'Passed' : 'Failed') + ' - Take ' + take }));
        }

        // Say why the buttons are not available instead of showing nothing
        if (!sample.submitted) {
            return $wrap.append($('<div>', { class: 'text-muted small', text: 'Passed / Failed can be set once all trials of this sample are submitted (' + (sample.trials_done || 0) + ' of ' + (sample.trials_required || 1) + ' submitted).' }));
        }

        function save(value) {
            let message = 'Mark the ' + (sample.type || 'sample') + ' exam (Take ' + take + ') of ' + (exam.name || exam.emp_id) + ' as ' + (value === 1 ? 'Passed' : 'Failed') + '?';
            if (value === 2) {
                message += take < maxTake
                    ? ' The ' + (sample.type || 'sample') + ' exam will be retaken (Take ' + (take + 1) + '); the result of this take is kept.'
                        + (take + 1 === maxTake ? ' The concerned personnel/s will be emailed before the 3rd take.' : '')
                    : ' This was the last take.';
            }

            confirmAction(message, function () {
                $wrap.find('button').prop('disabled', true);

                $.ajax({
                    url: 'save_msa_exam_pass_fail',
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf },
                    data: { exam_employee_id: selectedExam.id, msa_sample_id: sample.id, exam_result: value },
                    success: function (res) {
                        showSuccess(res.message || 'Result saved.');
                        selectedSampleId = null;
                        loadExamination(); // back to the Magplate / Sockets cards
                    },
                    error: function (xhr) {
                        $wrap.find('button').prop('disabled', false);
                        showError(errorMessage(xhr, 'Unable to save the result.'));
                    }
                });
            });
        }

        $wrap.append($('<button>', { type: 'button', class: 'btn btn-sm btn-outline-success mr-2', html: '<i class="fas fa-check"></i> Passed' }).on('click', function (e) { e.stopPropagation(); save(1); }));
        $wrap.append($('<button>', { type: 'button', class: 'btn btn-sm btn-outline-danger', html: '<i class="fas fa-times"></i> Failed' }).on('click', function (e) { e.stopPropagation(); save(2); }));

        return $wrap;
    }

    // ----------------------------------------------------------------- levels
    function renderSeriesCards() {
        if (positionItems.length === 0) {
            renderAlert('No MSA sample positions are available for section ' + $section.val() + '. Add them in MSA Sample Settings.', 'warning');
            return;
        }

        $cards.empty();
        showSearch(false);
        positionItems.forEach(function (item) {
            const $card = $('<div>', { class: 'exam-card is-clickable', 'data-id': item.id })
                .append($('<div>', { class: 'exam-title', text: item.position }))
                .append($('<div>', { class: 'exam-subtitle', text: item.section }))
                .append($('<div>', { class: 'exam-meta' }).append(meta('Examinations', item.exam_count)));
            $cards.append(cardColumn($card));
        });
    }

    // Each examination is one employee taking the selected series
    function renderExamCards() {
        if (examItems.length === 0) {
            renderAlert('No examinations yet for this position. Add them in MSA Variable Settings > MSA Questionnaire Settings.', 'warning');
            return;
        }

        $cards.empty();
        showSearch(true);
        examItems.forEach(function (item) {
            const $card = $('<div>', { class: 'exam-card is-clickable', 'data-id': item.id })
                .append($('<div>', { class: 'exam-title', text: item.name || item.emp_id }))
                .append($('<div>', { class: 'exam-subtitle', text: 'Employee No.: ' + item.emp_id }))
                .append($('<div>', { class: 'exam-meta' }).append(meta('Series', item.series_name || '-')).append(meta('Venue', item.venue || '-')).append(meta('Take', item.take + ' of 3')))
                .append($('<div>', { class: 'text-center mt-2' }).append(
                    $('<span>', { class: 'badge p-2 ' + cardStatus(item).css, text: cardStatus(item).text })
                ))
                .append(historyRow(item))
                .append(examDateRow(item));
            $cards.append(cardColumn($card));
        });
    }

    // The examination: every MSA sample of the series with its picture and questionnaire items
    function onExaminationLoaded(data) {
        examData = data;
        if (selectedSampleId) renderExamination(data);
        else renderSamplePicker(data);
        updateTrail();
    }

    // Step between the employee and the questionnaire: choose the Magplate or the Sockets examination
    function renderSamplePicker(data) {
        const exam = data.exam || {};
        const samples = data.samples || [];
        const finished = Number(exam.exam_status) === 3;
        $searchWrap.hide();

        if (samples.length === 0) {
            renderAlert('No MSA samples are set up for this series.', 'warning');
            return;
        }

        const $wrap = $('<div>', { class: 'col-12 mt-3' });
        $wrap.append($('<div>', { class: 'card' }).append(examHeader(exam, samples)));

        $wrap.append(examStatusBadge(exam));

        const $row = $('<div>', { class: 'row' });
        samples.forEach(function (sample) {
            const done = !!sample.submitted || !!sample.final;
            const trialsDone = sample.trials_done || 0;
            const trialsReq = sample.trials_required || 1;
            const statusText = done ? 'For Checking' : trialsDone > 0 ? 'Trial ' + trialsDone + ' of ' + trialsReq + ' submitted' : 'Not Started';
            const $card = $('<div>', { class: 'exam-card is-clickable', 'data-id': sample.id })
                .append($('<div>', { class: 'exam-title', text: sample.type || 'Sample' }))
                .append($('<div>', { class: 'exam-subtitle', text: 'Series: ' + (exam.series_name || '-') }))
                .append($('<div>', { class: 'exam-meta' }).append(meta('Position', sample.position || '-')).append(meta('Items', (sample.questions || []).length)).append(meta('Trials', trialsReq)).append(meta('Take', (sample.take || 1) + ' of ' + (sample.max_take || 3))))
                .append($('<div>', { class: 'text-center mt-2' }).append(
                    sample.result === 1 || sample.result === 2
                        ? $('<span>', { class: 'badge p-2 ' + (sample.result === 1 ? 'badge-success' : 'badge-danger'), text: sample.result === 1 ? 'Passed' : 'Failed' })
                        : $('<span>', { class: 'badge p-2 ' + (done ? 'badge-info' : trialsDone > 0 ? 'badge-warning' : 'badge-secondary'), text: statusText })
                ))
                .append(historyRow({ history: (sample.results || []) }));
            $row.append(cardColumn($card));
        });

        $cards.empty().append($wrap.append($row));
    }

    function examHeader(exam, samples) {
        const firstSample = samples[0] || {};
        const line = function (label, value) {
            return $('<div>', { class: 'col-md-6 mb-1', style: 'white-space:pre-line;' }).append($('<strong>', { text: label + ': ' })).append(document.createTextNode(value || '-'));
        };
        const text = function (label, value) {
            if (!value) return null;
            return $('<div>', { class: 'mt-2' }).append($('<strong>', { text: label + ': ' })).append($('<div>', { text: value, style: 'white-space:pre-line;' }));
        };

        const $info = $('<div>', { class: 'card-body' })
            .append($('<h5>', { class: 'mb-2', text: exam.name || exam.emp_id }))
            .append(
                $('<div>', { class: 'row' })
                    .append(line('Employee No.', exam.emp_id))
                    .append(line('Section', exam.section))
                    .append(line('Series', exam.series_name))
                    .append(line('Exam Date', exam.exam_date_label))
                    .append(line('Position', firstSample.position))
                    .append(line('Station', exam.station))
                    .append(line('Venue', exam.venue))
                    .append(line('Conducted by', exam.conducted_by))
                    .append(line('Checked by', (exam.checked_by || []).join('\n')))
            );
        [text('Description', exam.description), text('Purpose', exam.purpose), text('Instruction', exam.instruction)].forEach(function ($t) {
            if ($t) $info.append($t);
        });

        return $info;
    }

    // The questionnaire of the selected sample (Magplate or Sockets)
    function renderExamination(data) {
        const exam = data.exam || {};
        const samples = (data.samples || []).filter(function (x) { return x.id === selectedSampleId; });
        const finished = Number(exam.exam_status) === 3;
        $searchWrap.hide();

        if (samples.length === 0) {
            renderAlert('No MSA samples are set up for this series.', 'warning');
            return;
        }

        const $wrap = $('<div>', { class: 'col-12 mt-3' });

        $wrap.append($('<div>', { class: 'card' }).append(examHeader(exam, samples)));

        samples.forEach(function (sample) {
            // this sample's own take and the results of its previous takes
            $wrap.append($('<div>', { class: 'mt-3' }).append($('<span>', { class: 'badge badge-dark p-2', text: (sample.type || 'Sample') + ' - Take ' + (sample.take || 1) + ' of ' + (sample.max_take || 3) })));
            if (!sample.final && (sample.results || []).length) {
                $wrap.append($('<div>', { class: 'alert alert-warning mt-2 mb-0', text: 'Previous take(s): ' + sample.results.map(function (t) { return 'Take ' + t.take + ': ' + (t.exam_result === 1 ? 'Passed' : 'Failed'); }).join(', ') + '. Please retake this examination.' }));
            }

            // Passed / Failed of this sample, right under the examination info
            $wrap.append(sampleResultControls(sample, exam));

            const $card = $('<div>', { class: 'card mt-3' })
                .append($('<div>', { class: 'card-header bg-dark' }).append($('<h5>', { class: 'card-title mb-0', text: 'Position: ' + (sample.position || '-') + (sample.type ? ' (' + sample.type + ')' : '') })));

            const $body = $('<div>', { class: 'card-body' });

            if (sample.image) {
                const src = imageBase + encodeURIComponent(sample.image);
                $body.append(
                    $('<div>', { class: 'text-center mb-3' }).append(
                        $('<a>', { href: src, target: '_blank' }).append(
                            $('<img>', { src: src, alt: 'MSA sample picture', class: 'img-thumbnail', style: 'width:100%; max-height:70vh; object-fit:contain;' })
                        )
                    )
                );
            }

            // Nothing to answer: tell why instead of showing an empty table without a submit button
            if ((sample.questions || []).length === 0) {
                $body.append($('<div>', { class: 'alert alert-warning mb-0', text: 'No active questionnaire items for this ' + (sample.type || 'sample') + ' (' + (exam.series_name || '-') + '). Add them in MSA Variable Settings > MSA Sample Settings > Questionnaire (gear button) of this sample.' }));
                $wrap.append($card.append($body));
                return;
            }

            // Sockets (1 trial): once submitted, show how each measuring point compares with its reference
            if (/^sockets?$/i.test($.trim(sample.type || '')) && sample.submitted) {
                $body.append(socketsResultTable(sample));
                $wrap.append($card.append($body));
                return;
            }

            if (/^sockets?$/i.test($.trim(sample.type || ''))) {
                $body.append($('<div>', { class: 'alert alert-info py-2', text: 'The Meas. Points / Parameter / Deviation / Result table is shown here once the Sockets exam is submitted.' }));
            }

            // one column per submitted trial (read-only), then the input of the next trial
            const trialsDone = sample.trials_done || 0;
            const trialsReq = sample.trials_required || 1;
            const sampleDone = !!sample.submitted || !!sample.final;
            const canAnswer = !sampleDone;
            const columns = trialsDone + (canAnswer ? 1 : 0);

            const hasParameter = (sample.questions || []).some(function (q) { return q.parameter; });
            const $head = $('<tr>').append($('<th>', { class: 'text-center', style: 'width:70px;', text: 'No.' }));
            if (hasParameter) $head.append($('<th>', { text: 'Parameter' }));
            for (let t = 1; t <= trialsDone; t++) {
                $head.append($('<th>', { text: 'Trial ' + t }));
            }
            if (canAnswer) {
                $head.append($('<th>', { style: 'width:200px;', text: 'Trial ' + (trialsDone + 1) + ' of ' + trialsReq + ' - Your Answer' }));
            }

            const $rows = $('<tbody>');
            if ((sample.questions || []).length === 0) {
                $rows.append($('<tr>').append($('<td>', { colspan: columns + 1 + (hasParameter ? 1 : 0), class: 'text-center text-muted', text: 'No questionnaire items found.' })));
            }
            (sample.questions || []).forEach(function (q) {
                const $tr = $('<tr>').append($('<td>', { class: 'text-center', text: q.number }));
                if (hasParameter) $tr.append($('<td>', { text: q.parameter || '-' }));
                for (let t = 1; t <= trialsDone; t++) {
                    const entry = (q.answers || []).find(function (x) { return x.trial === t; });
                    $tr.append($('<td>').append(answerView(entry, sampleDone)));
                }
                if (canAnswer) {
                    $tr.append($('<td>').append($('<input>', { type: 'text', class: 'form-control form-control-sm msa-answer', 'data-id': q.id, inputmode: 'decimal', maxlength: 12, autocomplete: 'off', placeholder: '0.000' })));
                }
                $rows.append($tr);
            });

            $body.append(
                $('<div>', { class: 'table-responsive' }).append(
                    $('<table>', { class: 'table table-bordered table-sm table-hover bg-white mb-0' })
                        .append($('<thead>', { class: 'thead-light' }).append($head))
                        .append($rows)
                )
            );

            $wrap.append($card.append($body));
        });

        if (finished) {
            $wrap.prepend(examStatusBadge(exam));
        } else if (samples.some(function (s) { return !s.submitted && !s.final && (s.questions || []).length > 0; })) {
            $wrap.append(
                $('<div>', { class: 'text-right mt-3' }).append(
                    $('<button>', { type: 'button', id: 'btnSubmitMsaAnswers', class: 'btn btn-success', html: '<i class="fas fa-paper-plane"></i> Submit Answers' })
                )
            );
        }

        $cards.empty().append($wrap);
    }

    // One table per parameter: Meas. Points | Parameter (reference) | Answer | Deviation (Reference - Answer) | Result (OK / NG)
    function socketsResultTable(sample) {
        const questions = sample.questions || [];
        const $wrap = $('<div>', { class: 'table-responsive' });

        if (questions.length === 0) {
            return $wrap.append($('<div>', { class: 'text-center text-muted', text: 'No questionnaire items found.' }));
        }

        // group the measuring points by parameter, keeping the questionnaire order
        const groups = [];
        questions.forEach(function (q) {
            const name = q.parameter || '-';
            let group = groups.find(function (g) { return g.name === name; });
            if (!group) {
                group = { name: name, items: [] };
                groups.push(group);
            }
            group.items.push(q);
        });

        const th = function (text) {
            return $('<th>', { class: 'text-center align-middle', style: 'background:#fff; color:#000;', text: text });
        };

        groups.forEach(function (group, index) {
            const $table = $('<table>', { class: 'table table-bordered table-sm bg-white text-center ' + (index > 0 ? 'mt-3' : '') + ' mb-0', style: 'max-width: 720px; margin: 0 auto;' })
                .append($('<thead>').append(
                    $('<tr>')
                        .append(th('Meas. Points').css('width', '90px'))
                        .append(th(group.name))
                        .append(th('Answer'))
                        .append(th('Deviation'))
                        .append(th('Result'))
                ));

            const $body = $('<tbody>');
            group.items.forEach(function (q, i) {
                const entry = (q.answers || [])[0] || {};
                // OK: the deviation is inside an accuracy level that is not "Disqualified"; otherwise NG
                const ok = !!(entry.level && entry.level.level !== null && entry.level.level !== undefined && entry.level.remark !== 'Disqualified');

                $body.append(
                    $('<tr>')
                        .append($('<td>', { text: i + 1 }))
                        .append($('<td>', { style: 'color:#6c9bd2;', text: q.reference || '-' }))
                        .append($('<td>', { style: 'background:#f4b183;', text: entry.answer || '-' }))
                        .append($('<td>', { text: entry.diff !== null && entry.diff !== undefined ? entry.diff : '-' }))
                        .append($('<td>', { style: 'font-size:1.25rem; font-weight:500; color:' + (ok ? '#0d6efd' : '#dc3545') + ';', text: entry.answer ? (ok ? 'OK' : 'NG') : '-' }))
                );
            });

            $wrap.append($table.append($body));
        });

        return $wrap;
    }

    // A submitted answer; its accuracy level is shown once the examination is finished
    function answerView(entry, finished) {
        if (!entry) return document.createTextNode('-');

        const $cell = $('<span>').append(document.createTextNode((entry.answer || '-') + ' '));
        if (finished && entry.level) {
            // not in any accuracy level (out of range) or in a "Disqualified" level: Disqualified
            const inLevel = entry.level.level !== null && entry.level.level !== undefined;
            const remark = inLevel ? entry.level.remark : 'Disqualified';
            const color = remark === 'Very Good' ? 'success' : remark === 'Good' ? 'primary' : 'danger';
            $cell.append($('<span>', { class: 'badge badge-' + color, text: (inLevel && remark !== 'Disqualified' ? entry.level.level + ' - ' : '') + remark }));
        }
        return $cell;
    }

    // numbers only, at most 3 decimal places
    $cards.on('input', '.msa-answer', function () {
        let v = this.value.replace(/[^0-9.\-]/g, '').replace(/(?!^)-/g, '');
        const dot = v.indexOf('.');
        if (dot !== -1) v = v.slice(0, dot + 1) + v.slice(dot + 1).replace(/\./g, '').slice(0, 3);
        if (v !== this.value) this.value = v;
        $(this).removeClass('is-invalid');
    });

    $cards.on('click', '#btnSubmitMsaAnswers', function () {
        const answers = {};
        let missing = false;

        $cards.find('.msa-answer').each(function () {
            const value = $.trim($(this).val());
            $(this).toggleClass('is-invalid', value === '');
            if (value === '') missing = true;
            answers[$(this).data('id')] = value;
        });

        if (missing) {
            showError('Please answer all items.');
            return;
        }

        const badValue = $cards.find('.msa-answer').filter(function () { return !/^-?\d+(\.\d{1,3})?$/.test($.trim($(this).val())); });
        if (badValue.length) {
            badValue.addClass('is-invalid');
            showError('Answers must be numbers with up to 3 decimal places.');
            return;
        }

        confirmAction('Submit your answers? You cannot change them afterwards.', function () {
            const $btn = $('#btnSubmitMsaAnswers').prop('disabled', true);

            $.ajax({
                url: 'save_msa_exam_answers',
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf },
                data: { exam_employee_id: selectedExam.id, answers: answers },
                success: function (res) {
                    showSuccess(res.message || 'Answers submitted successfully.');
                    selectedSampleId = null; // back to the Magplate / Sockets choice
                    loadExamination();
                },
                error: function (xhr) {
                    $btn.prop('disabled', false);
                    showError(errorMessage(xhr, 'Unable to submit your answers.'));
                }
            });
        });
    });

    function loadExamination() {
        load('fetch_msa_examination_for_employee', { exam_employee_id: selectedExam.id }, onExaminationLoaded);
    }

    function loadSeries() {
        selectedPosition = null;
        selectedExam = null;
        selectedSampleId = null;
        updateTrail();

        if (!$section.val()) {
            cancelRequest();
            renderAlert('Please select a section to display.', 'warning');
            return;
        }

        load('fetch_msa_positions_by_section', { section: $section.val() }, function (items) {
            positionItems = items;
            renderSeriesCards();
        });
    }

    function loadExams() {
        load('fetch_msa_exams_by_position', { position_id: selectedPosition.id, section: $section.val() }, function (items) {
            examItems = items;
            renderExamCards();
        });
    }

    function reloadCurrentLevel() {
        if (selectedExam) loadExamination();
        else if (selectedPosition) loadExams();
        else loadSeries();
    }

    $section.on('change', loadSeries);

    $cards.on('click', '.exam-card.is-clickable', function (e) {
        if ($(e.target).closest('button').length) return; // the edit/disable buttons have their own handlers

        const id = Number($(this).data('id'));

        if (!selectedPosition) {
            selectedPosition = positionItems.find(function (item) { return item.id === id; }) || null;
            if (!selectedPosition) return;
            updateTrail();
            loadExams();
        } else if (!selectedExam) {
            selectedExam = examItems.find(function (item) { return item.id === id; }) || null;
            if (!selectedExam) return;
            selectedSampleId = null;
            updateTrail();
            loadExamination();
        } else if (!selectedSampleId) {
            selectedSampleId = id;
            updateTrail();
            renderExamination(examData);
        }
    });

    $('#btnMsaDashboardBack').on('click', function () {
        if (selectedSampleId) {
            selectedSampleId = null;
            updateTrail();
            loadExamination();
        } else if (selectedExam) {
            selectedExam = null;
            updateTrail();
            loadExams();
        } else if (selectedPosition) {
            selectedPosition = null;
            updateTrail();
            loadSeries();
        }
    });
});
