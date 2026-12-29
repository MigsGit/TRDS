$(document).ready(function () {
    const $table = $('#tblMsaExam');
    if ($table.length === 0) return;

    const $modal = $('#modalAddMsaExam');
    const $form = $('#formMsaExam');
    const $examSection = $('#msaExamSection');
    const $series = $('#msaExamSeries');
    const $position = $('#msaExamPosition');
    const $employee = $('#msaExamEmployee');
    const $station = $('#msaExamStation');
    const $venue = $('#msaExamVenue');
    const $conductedBy = $('#msaExamConductedBy');
    const $checkedBy = $('#msaExamCheckedBy');
    const $superior = $('#msaExamSuperior');
    const $btnSave = $('#btnSaveMsaExam');
    const csrf = $('meta[name="csrf-token"]').attr('content');

    // Each dropdown opens inside its own form group (positioned right under its field), so it never drifts when the
    // modal scrolls and clicking an option never counts as a click outside the modal
    function initModalSelect($selects) {
        $selects.each(function () {
            const $select = $(this);
            $select.parent().css('position', 'relative');
            $select.select2({ theme: 'bootstrap-5', width: '100%', dropdownParent: $select.parent() });
        });
    }

    initModalSelect($examSection.add($series).add($position).add($employee).add($station).add($venue).add($conductedBy).add($checkedBy));

    // Concerned personnel/s: type a name, pick one or more RapidX users (same search as the GRR exam)
    $superior.parent().css('position', 'relative');
    $superior.select2({
        theme: 'bootstrap-5',
        dropdownParent: $superior.parent(),
        placeholder: 'Type the name of the concerned personnel/s',
        allowClear: true,
        minimumInputLength: 2,
        ajax: {
            url: 'search_grr_superior',
            dataType: 'json',
            delay: 250,
            data: function (params) { return { q: params.term }; }
        }
    });

    function setSuperior(people) {
        $superior.empty();
        (people || []).forEach(function (person) {
            $superior.append(new Option(person.text, person.id, true, true));
        });
        $superior.trigger('change');
    }

    const dtExam = $table.DataTable({
        processing: true,
        serverSide: true,
        ajax: { url: 'view_msa_exams' },
        fixedHeader: true,
        columns: [
            { data: 'action', orderable: false, searchable: false },
            { data: 'section', orderable: false, searchable: false, defaultContent: '' },
            { data: 'msa_no', orderable: false, searchable: false, defaultContent: '' },
            { data: 'series_name', orderable: false, searchable: false, defaultContent: '' },
            { data: 'position_name', orderable: false, searchable: false, defaultContent: '' },
            { data: 'employee_name', orderable: false, searchable: false, defaultContent: '' },
            { data: 'station', orderable: false, searchable: false, defaultContent: '' },
            { data: 'venue', orderable: false, searchable: false, defaultContent: '' },
            { data: 'exam_label', orderable: false, searchable: false },
            { data: 'status_label', orderable: false, searchable: false }
        ]
    });

    $('#msaExam-tab').on('shown.bs.tab', function () {
        dtExam.columns.adjust();
    });

    function errorMessage(xhr, fallback) {
        if (xhr.status === 401) return 'Your session has expired. Please log in again.';
        return (xhr.responseJSON && xhr.responseJSON.message) || fallback;
    }

    // ------------------------------------------------------- add / edit modal
    let options = []; // [{series_id, series_name, positions: [{position_id, position, magplate_msa_no, sockets_msa_no, complete}]}]

    const emptyOption = '<option value="" disabled selected>Select One</option>';

    function seriesOption(id) {
        return options.find(function (item) { return String(item.series_id) === String(id); }) || null;
    }

    function positionOption(seriesId, positionId) {
        const series = seriesOption(seriesId);
        return series ? (series.positions.find(function (p) { return String(p.position_id) === String(positionId); }) || null) : null;
    }

    function showMsaNos(seriesId, positionId) {
        const pos = positionOption(seriesId, positionId);
        const hint = pos && pos.untyped_msa_no ? ' (MSA No. ' + pos.untyped_msa_no + ' has no Type - set it in MSA Sample Settings)' : '';
        $('#msaExamMagplateNo').val(pos ? (pos.magplate_msa_no || '-' + hint) : '');
        $('#msaExamSocketsNo').val(pos ? (pos.sockets_msa_no || '-' + hint) : '');
    }

    function fillPositions(seriesId, selectedId) {
        $position.empty().append(emptyOption);
        const series = seriesOption(seriesId);
        if (series) {
            series.positions.forEach(function (p) {
                $position.append($('<option>', {
                    value: p.position_id,
                    text: p.position
                }));
            });
        }
        $position.val(selectedId || '').trigger('change.select2');
        showMsaNos(seriesId, selectedId);
    }

    // Series (with their positions) of the chosen section
    function loadModalOptions(section, selectedSeries, selectedPosition) {
        $series.empty().append(emptyOption).trigger('change.select2');
        fillPositions(null);
        if (!section) return $.Deferred().resolve().promise();

        return $.ajax({
            type: 'GET',
            url: 'fetch_msa_exam_options',
            data: { section: section },
            dataType: 'json'
        }).done(function (response) {
            options = response.data || [];
            options.forEach(function (item) {
                $series.append($('<option>', { value: item.series_id, text: item.series_name }));
            });
            $series.val(selectedSeries || '').trigger('change.select2');
            fillPositions(selectedSeries, selectedPosition);
            if (options.length === 0) {
                showError('No series found for this section. Add them in MSA Variable Settings > MSA Sample Settings first.');
            }
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to load series names.'));
        });
    }

    // Employees depend on the series and position (those already assigned are hidden)
    function loadModalEmployees(seriesId, positionId, examId, selected) {
        $employee.empty().trigger('change.select2');
        if (!seriesId || !positionId) return $.Deferred().resolve().promise();

        return $.ajax({
            type: 'GET',
            url: 'fetch_msa_exam_employees',
            data: { series_id: seriesId, position_id: positionId, exam_id: examId || '' },
            dataType: 'json'
        }).done(function (items) {
            const listed = {};
            items.forEach(function (item) {
                listed[item.emp_no] = true;
                $employee.append($('<option>', { value: item.emp_no, text: item.name }));
            });
            // Keep the employees already saved on this exam even if no longer in the list
            (selected || []).forEach(function (person) {
                if (!listed[person.emp_no]) $employee.append($('<option>', { value: person.emp_no, text: person.name }));
            });
            $employee.val((selected || []).map(function (person) { return person.emp_no; })).trigger('change.select2');
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to load employees.'));
        });
    }

    let venuesLoaded = null;
    function loadVenues() {
        if (venuesLoaded) return venuesLoaded;

        venuesLoaded = $.get('fetch_grr_exam_venues').done(function (response) {
            response.forEach(function (venue) {
                $venue.append($('<option>', { value: venue, text: venue }));
            });
            $venue.val('').trigger('change.select2');
        }).fail(function () {
            venuesLoaded = null;
            showError('Failed to fetch venues.');
        });

        return venuesLoaded;
    }

    // Adds a saved value that is no longer in the active list so editing never drops it
    function setSelectValue($select, value) {
        if (value && !$select.find('option').filter(function () { return this.value === value; }).length) {
            $select.append($('<option>', { value: value, text: value }));
        }
        $select.val(value || '').trigger('change.select2');
    }

    function setVenue(venue) {
        $.when(loadVenues()).always(function () { setSelectValue($venue, venue); });
    }

    let stationsLoaded = null;
    function loadStations() {
        if (stationsLoaded) return stationsLoaded;

        stationsLoaded = $.ajax({ url: 'fetch_grr_exam_stations', type: 'GET', dataType: 'json', cache: false }).done(function (rows) {
            const names = Array.from(new Set((Array.isArray(rows) ? rows : []).map(function (row) { return row.station; })));
            names.forEach(function (name) {
                $station.append($('<option>', { value: name, text: name }));
            });
            $station.val('').trigger('change.select2');
        }).fail(function () {
            stationsLoaded = null;
            showError('Failed to fetch stations.');
        });

        return stationsLoaded;
    }

    function setStation(station) {
        $.when(loadStations()).always(function () { setSelectValue($station, station); });
    }

    let personnelLoaded = null;
    function loadPersonnel() {
        if (personnelLoaded) return personnelLoaded;

        personnelLoaded = $.get('fetch_msa_exam_personnel').done(function (response) {
            response.forEach(function (item) {
                $conductedBy.add($checkedBy).append($('<option>', { value: item.emp_no, text: item.name }));
            });
            $conductedBy.val('').trigger('change.select2');
            $checkedBy.val([]).trigger('change.select2');
        }).fail(function () {
            personnelLoaded = null;
            showError('Failed to fetch personnel list.');
        });

        return personnelLoaded;
    }

    function setPersonnel(conductedBy, checkedBy) {
        $.when(loadPersonnel()).always(function () {
            $conductedBy.val(conductedBy || '').trigger('change.select2');
            $checkedBy.val(checkedBy || []).trigger('change.select2');
        });
    }

    // Description, Purpose and Instruction come from the Variable setting of Recertification Settings
    function fillTextFromVariableSettings() {
        $.ajax({
            url: 'get_recertification_type_defaults',
            type: 'GET',
            data: { recertification_type: $('#msaExamRecertType').val() },
            dataType: 'json'
        }).done(function (response) {
            if (!response.found) {
                Swal.fire({ icon: 'info', text: 'No active Variable setting found. Add one in Recertification Settings.', timer: 2500, showConfirmButton: false });
                return;
            }
            $('#msaExamDescription').val(response.data.description);
            $('#msaExamPurpose').val(response.data.purpose);
            $('#msaExamInstruction').val(response.data.instruction);
        }).fail(function () {
            showError('Failed to fetch the Variable settings.');
        });
    }

    function resetForm() {
        $form[0].reset();
        $('#txtMsaExamId').val('');
            $examSection.val('').trigger('change.select2');
        loadModalOptions(null);
        $employee.empty().trigger('change.select2');
        $station.val('').trigger('change.select2');
        $venue.val('').trigger('change.select2');
        $conductedBy.val('').trigger('change.select2');
        $checkedBy.val([]).trigger('change.select2');
        setSuperior([]);
    }

    $examSection.on('change', function () {
        loadModalOptions($examSection.val());
        loadModalEmployees(null);
    });

    $series.on('change', function () {
        fillPositions($series.val());
        loadModalEmployees(null);
    });

    $position.on('change', function () {
        showMsaNos($series.val(), $position.val());
        loadModalEmployees($series.val(), $position.val(), $('#txtMsaExamId').val());
    });

    // Checked by allows at most 2 persons
    $checkedBy.on('change', function () {
        const values = $checkedBy.val() || [];
        if (values.length > 2) {
            $checkedBy.val(values.slice(0, 2)).trigger('change.select2');
            showError('Checked By allows at most 2 persons.');
        }
    });

    $('#btnShowAddMsaExamModal').on('click', function () {
        resetForm();
        loadVenues();
        loadStations();
        loadPersonnel();
        fillTextFromVariableSettings();
        $modal.modal('show');
    });

    $form.on('submit', function (e) {
        e.preventDefault();

        if (!$examSection.val() || !$series.val() || !$position.val() || !($employee.val() || []).length || !$station.val() || !$venue.val() || !$conductedBy.val() || !($checkedBy.val() || []).length || !($superior.val() || []).length) {
            showError('Please complete all required fields.');
            return;
        }

        $btnSave.prop('disabled', true);

        $.ajax({
            type: 'POST',
            url: 'save_msa_exam',
            headers: { 'X-CSRF-TOKEN': csrf },
            data: $form.serialize(),
            dataType: 'json'
        }).done(function (response) {
            $modal.modal('hide');
            resetForm();
            showSuccess(response.message || 'Successfully saved!');
            dtExam.draw(false);
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to save data.'));
        }).always(function () {
            $btnSave.prop('disabled', false);
        });
    });

    $table.on('click', '.btnEditMsaExam', function () {
        $.ajax({
            type: 'GET',
            url: 'get_msa_exam_by_id',
            data: { id: $(this).data('id') },
            dataType: 'json'
        }).done(function (response) {
            resetForm();
            $('#txtMsaExamId').val(response.id);
            $('#msaExamDescription').val(response.description || '');
            $('#msaExamPurpose').val(response.purpose || '');
            $('#msaExamInstruction').val(response.instruction || '');
            setSuperior(response.superior);
            setVenue(response.venue);
            setStation(response.station);
            setPersonnel(response.conducted_by, response.checked_by);

            // Section, series and position first (without their change handlers), then the saved employees
            $examSection.val(response.section || '').trigger('change.select2');
            loadModalOptions(response.section, response.series_id, response.position_id).always(function () {
                loadModalEmployees(response.series_id, response.position_id, response.id, response.employees).always(function () {
                    $modal.modal('show');
                });
            });
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to fetch data.'));
        });
    });

    function toggleStatus(id) {
        $.ajax({
            type: 'POST',
            url: 'update_msa_exam_status',
            headers: { 'X-CSRF-TOKEN': csrf },
            data: { id: id },
            dataType: 'json'
        }).done(function () {
            showSuccess('Status updated successfully.');
            dtExam.draw(false);
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to update status.'));
        });
    }

    $table.on('click', '.btnDisableMsaExam', function () {
        const id = $(this).data('id');
        confirmAction('Are you sure you want to disable this record?', function () { toggleStatus(id); });
    });

    $table.on('click', '.btnEnableMsaExam', function () {
        const id = $(this).data('id');
        confirmAction('Are you sure you want to enable this record?', function () { toggleStatus(id); });
    });
});
