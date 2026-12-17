$(document).ready(function () {
    const $table = $('#tblMsaSample');
    if ($table.length === 0) return;

    const $form = $('#formMsaSample');
    const $modal = $('#modalAddMsaSample');
    const $series = $('#msaSeries');
    const $position = $('#msaPosition');
    const $type = $('#msaType');
    const $btnSave = $('#btnSaveMsaSample');

    // Each dropdown opens inside its own form group (positioned right under its field), so it never drifts when the
    // modal scrolls and clicking an option never counts as a click outside the modal
    function initModalSelect($selects) {
        $selects.each(function () {
            const $select = $(this);
            $select.parent().css('position', 'relative');
            $select.select2({ theme: 'bootstrap-5', width: '100%', dropdownParent: $select.parent() });
        });
    }

    initModalSelect($series.add($position).add($type));

    const dtMsa = $table.DataTable({
        processing: true,
        serverSide: true,
        ajax: { url: 'view_msa_samples' },
        fixedHeader: true,
        columns: [
            { data: 'action', orderable: false, searchable: false },
            { data: 'msa_no', orderable: false, searchable: false, defaultContent: '' },
            { data: 'position_name', orderable: false, searchable: false, defaultContent: '' },
            { data: 'type', orderable: false, searchable: false, defaultContent: '' },
            { data: 'section', orderable: false, searchable: false, defaultContent: '' },
            { data: 'series_name', orderable: false, searchable: false, defaultContent: '' },
            { data: 'status_label', orderable: false, searchable: false }
        ]
    });

    $('#msaSample-tab').on('shown.bs.tab', function () {
        dtMsa.columns.adjust();
    });

    function errorMessage(xhr, fallback) {
        if (xhr.status === 401) return 'Your session has expired. Please log in again.';
        return (xhr.responseJSON && xhr.responseJSON.message) || fallback;
    }

    function loadSeries(selectedId) {
        return $.ajax({
            type: 'GET',
            url: 'fetch_msa_variable_series',
            data: { selected_id: selectedId || '' },
            dataType: 'json'
        }).done(function (response) {
            const items = response.data || [];
            $series.empty().append('<option value="" disabled selected>Select One</option>');
            items.forEach(function (item) {
                $series.append($('<option>', { value: item.id, text: item.series_name + ' (' + item.section + ')' }));
            });
            if (selectedId) $series.val(selectedId).trigger('change');
            if (items.length === 0) {
                showError('No active Variable series name found. Add one in Recertification Settings > Series Name Settings first.');
            }
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to load series names.'));
        });
    }

    function loadPositions(selectedId) {
        return $.ajax({
            type: 'GET',
            url: 'fetch_msa_positions',
            data: { selected_id: selectedId || '' },
            dataType: 'json'
        }).done(function (response) {
            const items = response.data || [];
            $position.empty().append('<option value="" disabled selected>Select One</option>');
            items.forEach(function (item) {
                $position.append($('<option>', { value: item.id, text: item.position }));
            });
            if (selectedId) $position.val(selectedId).trigger('change');
            if (items.length === 0) {
                showError('No active position found. Add one in the Position Settings tab first.');
            }
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to load positions.'));
        });
    }

    function loadOptions(positionId, seriesId) {
        return $.when(loadPositions(positionId), loadSeries(seriesId));
    }

    function resetForm() {
        $form[0].reset();
        $('#txtMsaSampleId').val('');
        $position.val('').trigger('change');
        $type.val('').trigger('change');
        $series.val('').trigger('change');
    }

    $('#btnShowAddMsaSampleModal').on('click', function () {
        resetForm();
        loadOptions().done(function () { $modal.modal('show'); });
    });

    $form.on('submit', function (e) {
        e.preventDefault();

        if (!$.trim($('#msaNo').val()) || !$position.val() || !$type.val() || !$series.val()) {
            showError('Please enter an MSA No. and select a position, a type and a series name.');
            return;
        }

        $btnSave.prop('disabled', true);

        $.ajax({
            type: 'POST',
            url: 'save_msa_sample',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            data: $form.serialize(),
            dataType: 'json'
        }).done(function (response) {
            dtMsa.draw(false);
            $modal.modal('hide');
            resetForm();
            showSuccess(response.message || 'Successfully saved!');
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to save data.'));
        }).always(function () {
            $btnSave.prop('disabled', false);
        });
    });

    $table.on('click', '.btnEditMsaSample', function () {
        $.ajax({
            type: 'GET',
            url: 'get_msa_sample_by_id',
            data: { id: $(this).data('id') },
            dataType: 'json'
        }).done(function (response) {
            $('#txtMsaSampleId').val(response.id);
            $('#msaNo').val(response.msa_no || '');
            $type.val(response.type || '').trigger('change');
            loadOptions(response.position_id, response.series_id).done(function () { $modal.modal('show'); });
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to fetch data.'));
        });
    });

    function toggleStatus(id) {
        $.ajax({
            type: 'POST',
            url: 'update_msa_sample_status',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            data: { id: id },
            dataType: 'json'
        }).done(function () {
            showSuccess('Status updated successfully.');
            dtMsa.draw(false);
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to update status.'));
        });
    }

    $table.on('click', '.btnDisableMsaSample', function () {
        const id = $(this).data('id');
        confirmAction('Are you sure you want to disable this MSA sample?', function () { toggleStatus(id); });
    });

    $table.on('click', '.btnEnableMsaSample', function () {
        const id = $(this).data('id');
        confirmAction('Are you sure you want to enable this MSA sample?', function () { toggleStatus(id); });
    });
});
