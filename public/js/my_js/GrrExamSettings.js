$(document).ready(function () {

    const $GrrExamTable = $('#tblGRRExamGroupings');
    const $form = $('#formGRRExamGroupings');
    const $modal = $('#modalAddGRRExamGroupings');
    //  const $modalViewQuestionnaire = $('#grrExamViewQuestionnaireModal');

     // Other Select2 initialization may happen here
    $('.select2bs5').select2({
        theme: 'bootstrap-5'
    });

    initEmployeeSelect();
    initSuperiorSelect();
    loadExamPersonnel();


    // --------------------------------------
    // Initialize global AJAX setup (once per project)
    // --------------------------------------
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });


    const dtExamTable = initGrrExamGroupings($GrrExamTable);

    // --------------------------------------
    // Excel export (choose control number first)
    // --------------------------------------
    const $exportCtrl = $('#exportCtrlNumber');

    function loadExportCtrlNumbers() {
        if (!$exportCtrl.length) return;

        $.get('fetch_grr_exam_ctrl_numbers').done(function (response) {
            const selected = $exportCtrl.val();
            $exportCtrl.empty().append('<option value="">-- Select Control Number --</option>');
            (response.data || []).forEach(function (exam) {
                $exportCtrl.append($('<option>').val(exam.id).text(exam.text));
            });
            $exportCtrl.val(selected).trigger('change.select2');
        });
    }

    loadExportCtrlNumbers();
    $('#grrQuestionnaire-tab').on('shown.bs.tab', loadExportCtrlNumbers);

    $('#btnExportGrrExamResult').on('click', function () {
        const examId = $exportCtrl.val();
        if (!examId) {
            showError('Please select a control number first.');
            return;
        }
        window.location.href = 'export_grr_exam_result?exam_grouping_id=' + encodeURIComponent(examId);
    });

    /**
     * Initialize DataTable
     */
    function initGrrExamGroupings($GrrExamTable, url = 'view_grr_exam_groupings') {

        // Check if already initialized
        if ($.fn.DataTable.isDataTable($GrrExamTable[0])) {
            return $GrrExamTable.DataTable();
        }

        return $GrrExamTable.DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: url
            },
            fixedHeader: true,
            columns: [
                { data: 'action', orderable: false, searchable: false },
                { data: 'ctrl_number' },
                { data: 'grr_no_grr_sample'},
                { data: 'exam_employees' },
                { data: 'exam_employee_status' },
                { data: 'description' },
                { data: 'conducted_by_name', orderable: false, searchable: false },
                { data: 'checked_by_name', orderable: false, searchable: false },
                { data: 'status_label' }
            ]
        });
    }

    bindGrrExamGroupingsEvents($GrrExamTable, $form, $modal, dtExamTable);

})


/**
 * Bind events for buttons, forms, etc.
 */
function bindGrrExamGroupingsEvents($GrrExamTable, $form, $modal, dtExamTable){

    $('#btnShowAddGRRExamGroupingsModal').on('click', function () {
        resetGRRExamGroupingsForm($form);
        fillExamTextFromRecertType($form.find('#examRecertType').val());
        $modal.modal('show');
    });

    // Recertification type -> Description, Purpose and Instruction from the Attributes / Variable Settings
    $form.find('#examRecertType').on('change', function () {
        fillExamTextFromRecertType($(this).val());
    });

    $form.find('#section').on('change', function() {
        const section = $(this).val();

        fetchGrrNoList(section);
        fetchEmployeesByGrrNo('');
    });

    $form.find('#examGrrNo').on('change', function() {
        const grrNo = $(this).val();
        fetchEmployeesByGrrNo(grrNo, $form.find('#txtGRRExamGroupingsId').val());
    });
    // Submit form (Add / Edit)
    $form.on('submit', function (e) {
        e.preventDefault();

        if($form.find('#examGrrNo').val() && $form.find('#section').val() && $form.find('#examVenue').val() && $form.find('#conductedBy').val() && ($form.find('#checkedBy').val() || []).length && ($form.find('#superior').val() || []).length){
            if (examEmployeeRows.length === 0) {
                showError('Please add at least 1 employee.');
                return;
            }

            saveExamGroupings($form, $modal, dtExamTable);
        }else{
            showError('Please fill in all required fields.');
        }
    });

    // Edit button
    $GrrExamTable.on('click', '.btnEdit', function () {
        const id = $(this).data('id');
        fetchGrrExamGroupingsById(id, $modal);
    });

    // Disable button
    $GrrExamTable.on('click', '.btnDisable', function () {
        const id = $(this).data('id');
        confirmAction('Are you sure you want to disable this examination?', function () {
            updateGrrExamGroupingStatus(id, dtExamTable);
        });
    });

    // Enable button
    $GrrExamTable.on('click', '.btnEnable', function () {
        const id = $(this).data('id');
        confirmAction('Are you sure you want to enable this examination?', function () {
            updateGrrExamGroupingStatus(id, dtExamTable);
        });
    });

    // Add Questionnaire button
    $GrrExamTable.on('click', '.btnViewQuestionnaire', function () {
        const id = $(this).data('id');
        const grrNo = $(this).data('grrno');
        const grrSample = $(this).data('grrsample');

        const GrrNoAndSample = grrNo + ' - ' + grrSample;

        $('#grrQuestionnaireSampleId').val(id);
        $('#viewGrrSample').val(GrrNoAndSample);
        $('#viewGrrSampleId').val(id);

        $modalViewQuestionnaire.modal('show');
        dtGrrQuestionnaire.ajax.reload();

    });

}

/**
 * Fill Description, Purpose and Instruction from the latest active Attributes / Variable Setting of the type
 */
function fillExamTextFromRecertType(type) {
    if (!type) return;

    $.ajax({
        url: 'get_recertification_type_defaults',
        type: 'GET',
        data: { recertification_type: type },
        dataType: 'json'
    }).done(function (response) {
        // Ignore a late answer if the type was changed in the meantime
        if ($('#examRecertType').val() !== type) return;

        if (!response.found) {
            Swal.fire({
                icon: 'info',
                text: 'No active ' + type + ' setting found. Add one in Recertification Settings.',
                timer: 2500,
                showConfirmButton: false
            });
            return;
        }

        $('#examDescription').val(response.data.description);
        $('#examPurpose').val(response.data.purpose);
        $('#examInstruction').val(response.data.instruction);
    }).fail(function () {
        showError('Failed to fetch the ' + type + ' settings.');
    });
}

let examPersonnelLoaded = null;

/**
 * Fill the Conducted By / Checked By dropdowns (loaded once, resolves when ready)
 */
function loadExamPersonnel() {
    if (examPersonnelLoaded) return examPersonnelLoaded;

    examPersonnelLoaded = $.get('fetch_grr_exam_personnel').done(function (response) {
        ['#conductedBy', '#checkedBy'].forEach(function (selector) {
            const $select = $(selector);
            response.forEach(function (item) {
                $select.append($('<option>', { value: item.emp_no, text: item.name }));
            });
            $select.val(selector === '#checkedBy' ? [] : '').trigger('change.select2');
        });
    }).fail(function () {
        examPersonnelLoaded = null;
        showError('Failed to fetch personnel list.');
    });

    return examPersonnelLoaded;
}

/**
 * Concerned personnel/s: type a name, pick one or more RapidX users (the emails are looked up on the server)
 */
function initSuperiorSelect() {
    const $superior = $('#superior');

    // Keep the dropdown inside its own form group (same as the other selects) so clicks on the
    // options never reach the fields underneath, such as Select Employee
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
            data: function (params) {
                return { q: params.term };
            }
        }
    });
}

// people = [{ id, text }, ...] or empty
function setExamSuperior(people) {
    const $superior = $('#superior');
    $superior.empty();

    (people || []).forEach(function (person) {
        $superior.append(new Option(person.text, person.id, true, true));
    });

    $superior.trigger('change');
}

let examVenuesLoaded = null;

/**
 * Fill the Venue dropdown from Dropdown Maintenance (loaded once)
 */
function loadExamVenues() {
    if (examVenuesLoaded) return examVenuesLoaded;

    examVenuesLoaded = $.get('fetch_grr_exam_venues').done(function (response) {
        const $venue = $('#examVenue');
        response.forEach(function (venue) {
            $venue.append($('<option>', { value: venue, text: venue }));
        });
        $venue.val('').trigger('change.select2');
    }).fail(function () {
        examVenuesLoaded = null;
        showError('Failed to fetch venues.');
    });

    return examVenuesLoaded;
}

function setExamVenue(venue) {
    $.when(loadExamVenues()).always(function () {
        const $venue = $('#examVenue');

        // Keep a saved venue that is no longer in the active maintenance list
        if (venue && !$venue.find('option').filter(function () { return this.value === venue; }).length) {
            $venue.append($('<option>', { value: venue, text: venue }));
        }

        $venue.val(venue || '').trigger('change.select2');
    });
}

let examStationsLoaded = null;
let examStationRows = [];

/**
 * Load the active Station Settings once (Recertification Settings)
 */
function loadExamStations() {
    // Always fetch fresh data (stations may have been added/disabled meanwhile)
    examStationsLoaded = $.ajax({
        url: 'fetch_grr_exam_stations',
        type: 'GET',
        dataType: 'json',
        cache: false
    }).done(function (response) {
        examStationRows = Array.isArray(response) ? response : [];
    }).fail(function () {
        examStationRows = [];
        showError('Failed to fetch stations.');
    });

    return examStationsLoaded;
}

// Single selects of the exam modal: attach the dropdown to the modal so it always opens right under
// its field (a body-attached dropdown drifts when the modal scrolls or is resized)
function initExamLocationSelects() {
    const $modal = $('#modalAddGRRExamGroupings');

    $modal.find('select.select2bs5').not('#employee, #checkedBy').each(function () {
        const $select = $(this);
        if ($select.hasClass('select2-hidden-accessible')) $select.select2('destroy');
        $select.select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: $modal
        });
    });

    // The modal must be the positioning context for the dropdown
    $modal.find('.modal-content').css('position', 'relative');
}
$(initExamLocationSelects);

// Fill the Station select with the distinct stations; keeps "keep" (a saved value no longer active)
function fillStationOptions(keepStation) {
    const $station = $('#examStation');
    const stations = Array.from(new Set(examStationRows.map(function (row) { return row.station; })));

    if (keepStation && stations.indexOf(keepStation) === -1) stations.push(keepStation);

    $station.empty().append($('<option>', { value: '', text: 'Select One', disabled: true, selected: true }));
    stations.forEach(function (name) {
        $station.append($('<option>', { value: name, text: name }));
    });
}

// Fill the Detailed Station select with the detailed stations of the chosen station
function fillDetailedStationOptions(station, keepDetailed) {
    const $detailed = $('#examDetailedStation');
    const list = examStationRows
        .filter(function (row) { return row.station === station; })
        .map(function (row) { return row.detailed_station; });

    if (keepDetailed && list.indexOf(keepDetailed) === -1) list.push(keepDetailed);

    $detailed.empty().append($('<option>', { value: '', text: 'Select One', disabled: true, selected: true }));
    list.forEach(function (name) {
        $detailed.append($('<option>', { value: name, text: name }));
    });
}

function setExamStation(station, detailedStation) {
    $.when(loadExamStations()).always(function () {
        fillStationOptions(station);
        $('#examStation').val(station || '').trigger('change.select2');
        fillDetailedStationOptions(station, detailedStation);
        $('#examDetailedStation').val(detailedStation || '').trigger('change.select2');
    });
}

$(document).on('change', '#examStation', function () {
    fillDetailedStationOptions($(this).val(), '');
    $('#examDetailedStation').val('').trigger('change.select2');
});

function setExamPersonnel(conductedBy, checkedBy) {
    $.when(loadExamPersonnel()).always(function () {
        $('#conductedBy').val(conductedBy || '').trigger('change.select2');
        $('#checkedBy').val(checkedBy || []).trigger('change.select2');
    });
}

function fetchGrrNoList(section, selectedId) {
    const $grrNo = $('#examGrrNo');

    $grrNo.empty().append($('<option>', { value: '', text: 'Select One', disabled: true, selected: true }));
    $grrNo.val('').trigger('change.select2');

    if (!section) {
        return $.Deferred().resolve().promise();
    }

    return $.ajax({
        url: 'fetch_grr_no_list',
        type: 'GET',
        data: { section: section }
    }).done(function (response) {
        response.forEach(function (item) {
            $grrNo.append($('<option>', { value: item.id, text: item.grr_no + ' - ' + item.grr_sample }));
        });

        // Select without firing the user "change" handler (it would reload/reset the employees)
        $grrNo.val(selectedId ? String(selectedId) : '').trigger('change.select2');
    }).fail(function () {
        showError('Failed to fetch GRR numbers.');
    });
}

// Employees added to the exam, each with its own station: [{ emp_id, name, station, detailed_station, started }]
let examEmployeeRows = [];

function escapeHtml(text) {
    return $('<div>').text(text == null ? '' : text).html();
}

function renderExamEmployeeRows() {
    const $body = $('#tblExamEmployees tbody').empty();

    if (!examEmployeeRows.length) {
        $body.append('<tr class="text-center text-muted"><td colspan="4">No employees added</td></tr>');
        return;
    }

    examEmployeeRows.forEach(function (row, index) {
        const edit = '<button type="button" class="btn btn-secondary btn-sm btnEditExamEmployee mr-1" data-index="' + index + '" title="Change station"><i class="fas fa-edit"></i></button>';
        const remove = row.started
            ? '<span class="text-muted" title="Already started the examination, cannot be removed"><i class="fas fa-lock"></i></span>'
            : '<button type="button" class="btn btn-danger btn-sm btnRemoveExamEmployee" data-index="' + index + '"><i class="fas fa-trash"></i></button>';

        $body.append(
            '<tr>' +
                '<td class="text-center align-middle text-nowrap">' + edit + remove + '</td>' +
                '<td class="align-middle">' + escapeHtml(row.name) + '</td>' +
                '<td class="align-middle">' + escapeHtml(row.station) + '</td>' +
                '<td class="align-middle">' + escapeHtml(row.detailed_station) + '</td>' +
            '</tr>'
        );
    });
}

function setExamEmployeeRows(rows) {
    examEmployeeRows = (rows || []).map(function (row) {
        return {
            emp_id: String(row.emp_id),
            name: row.name || String(row.emp_id),
            station: row.station || '',
            detailed_station: row.detailed_station || '',
            started: !!row.started
        };
    });
    renderExamEmployeeRows();
}

// Index of the row being edited in the table (null = adding a new employee)
let examEditIndex = null;

function endExamEmployeeEdit() {
    examEditIndex = null;
    $('#employee').prop('disabled', false).val('').trigger('change.select2');
    $('#examStation').val('').trigger('change');
    $('#btnAddExamEmployee').html('<i class="fa fa-plus"></i> Add');
}

$(document).on('click', '.btnEditExamEmployee', function () {
    const index = $(this).data('index');
    const row = examEmployeeRows[index];
    if (!row) return;

    const $employee = $('#employee');
    if (!$employee.find('option').filter(function () { return this.value === row.emp_id; }).length) {
        $employee.append($('<option>', { value: row.emp_id, text: row.name }));
    }

    examEditIndex = index;
    $employee.val(row.emp_id).trigger('change.select2').prop('disabled', true);
    setExamStation(row.station, row.detailed_station);
    $('#btnAddExamEmployee').html('<i class="fa fa-check"></i> Update');
});

$(document).on('click', '#btnAddExamEmployee', function () {
    const $employee = $('#employee');
    const empId = $employee.val();
    const station = $('#examStation').val();
    const detailed = $('#examDetailedStation').val();

    if (!empId || !station || !detailed) {
        showError('Please select an employee, a station and a detailed station.');
        return;
    }

    // Editing: only the station of the chosen row changes
    if (examEditIndex !== null) {
        examEmployeeRows[examEditIndex].station = station;
        examEmployeeRows[examEditIndex].detailed_station = detailed;
        renderExamEmployeeRows();
        endExamEmployeeEdit();
        return;
    }

    if (examEmployeeRows.some(function (row) { return row.emp_id === String(empId); })) {
        showError('This employee is already added.');
        return;
    }

    if (examEmployeeRows.length >= 3) {
        Swal.fire({ icon: 'warning', text: 'You can only add a maximum of 3 employees.', timer: 2000, showConfirmButton: false });
        return;
    }

    examEmployeeRows.push({
        emp_id: String(empId),
        name: $employee.find('option:selected').text(),
        station: station,
        detailed_station: detailed,
        started: false
    });
    renderExamEmployeeRows();

    $employee.val('').trigger('change.select2');
    $('#examStation').val('').trigger('change');
});

$(document).on('click', '.btnRemoveExamEmployee', function () {
    examEmployeeRows.splice($(this).data('index'), 1);
    renderExamEmployeeRows();
    endExamEmployeeEdit();
});

function fetchEmployeesByGrrNo(grrNo, examId, selectedEmployees) {
    const $employee = $('#employee');

    $employee.empty().append($('<option>', { value: '', text: 'Select Employee', disabled: true, selected: true }));
    setExamEmployeeRows(selectedEmployees);
    examEditIndex = null;
    $employee.prop('disabled', false);
    $('#btnAddExamEmployee').html('<i class="fa fa-plus"></i> Add');

    if (!grrNo) {
        $employee.val('').trigger('change.select2');
        return $.Deferred().resolve().promise();
    }

    return $.ajax({
        url: 'fetch_employees_by_grr_no',
        type: 'GET',
        data: { grr_no: grrNo, exam_id: examId || '' }
    }).done(function (response) {
        response.forEach(function (item) {
            const lastName = (item.LastName || '').replace(/Ã±/g, 'ñ');
            const firstName = (item.FirstName || '').replace(/Ã±/g, 'ñ');

            $employee.append($('<option>', { value: item.EmpNo, text: firstName + ' ' + lastName }));
        });

        $employee.val('').trigger('change.select2');
    }).fail(function () {
        showError('Failed to fetch employees.');
    });
}

/**
 * Fetch grr exam grouping by ID and fill the form
 */
function fetchGrrExamGroupingsById(id, $modal) {
    $.ajax({
        type: 'GET',
        url: 'get_grr_exam_groupings_by_id',
        data: { id },
        dataType: 'json',
        success: function (response) {
            const $form = $('#formGRRExamGroupings');

            // "#section" also exists in the GRR sample modal, so always scope to this form
            $form.find('#txtGRRExamGroupingsId').val(response.id);
            $form.find('#controlNumber').val(response.ctrl_number);
            $form.find('#examDescription').val(response.description);
            $form.find('#examPurpose').val(response.purpose);
            $form.find('#examInstruction').val(response.instructions);
            $form.find('#section').val(response.section).trigger('change.select2');
            setExamVenue(response.venue);
            setExamStation('', '');
            setExamPersonnel(response.conducted_by, response.checked_by);
            setExamSuperior(response.superior);
            // Editing keeps the saved Description / Purpose / Instruction (the lookup only runs when the type is changed)
            $form.find('#examRecertType').val('Attributes').trigger('change.select2');

            fetchGrrNoList(response.section, response.grr_setting_id).always(function () {
                fetchEmployeesByGrrNo(response.grr_setting_id, response.id, response.employees).always(function () {
                    $modal.modal('show');
                });
            });
        },
        error: function (xhr) {
            console.error('Fetch failed:', xhr.responseText);
            showError('Failed to fetch data.');
        }
    });
}

function updateGrrExamGroupingStatus(id, dtExamTable) {
    $.ajax({
        type: 'POST',
        url: 'update_grr_exam_groupings_status',
        data: { id },
        dataType: 'json',
        success: function (response) {
            if (response.success) {
                showSuccess('Status updated successfully.');
                dtExamTable.draw(false);
            } else {
                Swal.fire({ title: 'Error', text: response.message, icon: 'error' });
            }
        },
        error: function (xhr) {
            console.error('Status update failed:', xhr.responseText);
            showError('Failed to update status.');
        }
    });
}

// Maximum of 2 checkers
$(document).on('select2:selecting', '#checkedBy', function (e) {
    if (($(this).val() || []).length >= 2) {
        e.preventDefault();
        Swal.fire({ icon: 'warning', text: 'You can only select a maximum of 2 checkers.', timer: 2000, showConfirmButton: false });
    }
});

function initEmployeeSelect() {

    const $employee = $('#employee');

    if ($employee.hasClass('select2-hidden-accessible')) {
        $employee.select2('destroy');
    }

    // Single select: the employee is added to the table with the Add button (max 3)
    $employee.select2({
        theme: 'bootstrap-5',
        width: '100%',
        dropdownParent: $('#modalAddGRRExamGroupings')
    });
}


// employee[], employee_station[<emp>], employee_detailed_station[<emp>] of the table rows
function examEmployeesParams() {
    const params = [];

    examEmployeeRows.forEach(function (row) {
        params.push({ name: 'employee[]', value: row.emp_id });
        params.push({ name: 'employee_station[' + row.emp_id + ']', value: row.station });
        params.push({ name: 'employee_detailed_station[' + row.emp_id + ']', value: row.detailed_station });
    });

    return $.param(params);
}

/**
 * Save (add/update) data
 */
function saveExamGroupings($form, $modal, dtGrrSettings) {
    $.ajax({
        type: 'POST',
        url: 'add_exam_groupings',
        data: $form.serialize() + '&' + examEmployeesParams(),
        dataType: 'json',
        success: function (response) {
            if (response.result === 1) {
                dtGrrSettings.draw(false);
                $modal.modal('hide');
                $form[0].reset();
                showSuccess('Successfully saved!');
            }
        },
        error: function (xhr) {
            console.error('Save failed:', xhr.responseText);
            showError((xhr.responseJSON && xhr.responseJSON.message) || 'Failed to save data.');
        }
    });
}

/**
 * Reset a form and clear hidden fields
 * @param {string|jQuery} formSelector - the form element or selector
 */
function resetGRRExamGroupingsForm(formSelector) {
    const $form = $(formSelector);
    $form[0].reset();
    $form.find('input[type="hidden"]').val('');

    // select2 does not follow form.reset(), so clear the selects explicitly
    $form.find('#section').val('').trigger('change.select2');
    setExamVenue('');
    setExamStation('', '');
    setExamPersonnel('', []);
    setExamSuperior([]);
    $form.find('#examRecertType').val('Attributes').trigger('change.select2');
    fetchGrrNoList('');
    fetchEmployeesByGrrNo('');
}

/**
 * SweetAlert confirmation
 */
function confirmAction(message, callback) {
    Swal.fire({
        text: message,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes'
    }).then((result) => {
        if (result.isConfirmed) callback();
    });
}

/**
 * SweetAlert success helper
 */
function showSuccess(message) {
    Swal.fire({
        icon: 'success',
        text: message,
        timer: 1500,
        showConfirmButton: false
    });
}

/**
 * SweetAlert error helper
 */
function showError(message) {
    Swal.fire({
        icon: 'error',
        text: message,
        timer: 2000,
        showConfirmButton: false
    });
}
