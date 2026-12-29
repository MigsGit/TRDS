$(document).ready(function () {
    const $table = $('#tblMsaParameter');
    if ($table.length === 0) return;

    const $form = $('#formMsaParameter');
    const $modal = $('#modalAddMsaParameter');
    const $btnSave = $('#btnSaveMsaParameter');

    const dtParameter = $table.DataTable({
        processing: true,
        serverSide: true,
        ajax: { url: 'view_msa_parameters' },
        fixedHeader: true,
        columns: [
            { data: 'action', orderable: false, searchable: false },
            { data: 'parameter' },
            { data: 'status_label', orderable: false, searchable: false }
        ]
    });

    $('#msaParameter-tab').on('shown.bs.tab', function () {
        dtParameter.columns.adjust();
    });

    function errorMessage(xhr, fallback) {
        if (xhr.status === 401) return 'Your session has expired. Please log in again.';
        return (xhr.responseJSON && xhr.responseJSON.message) || fallback;
    }

    function resetForm() {
        $form[0].reset();
        $('#txtMsaParameterId').val('');
    }

    $('#btnShowAddMsaParameterModal').on('click', function () {
        resetForm();
        $modal.modal('show');
    });

    $form.on('submit', function (e) {
        e.preventDefault();

        if ($.trim($('#msaParameterName').val()) === '') {
            showError('Please enter a parameter.');
            return;
        }

        $btnSave.prop('disabled', true);

        $.ajax({
            type: 'POST',
            url: 'save_msa_parameter',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            data: $form.serialize(),
            dataType: 'json'
        }).done(function (response) {
            dtParameter.draw(false);
            $modal.modal('hide');
            resetForm();
            showSuccess(response.message || 'Successfully saved!');
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to save data.'));
        }).always(function () {
            $btnSave.prop('disabled', false);
        });
    });

    $table.on('click', '.btnEditMsaParameter', function () {
        $.ajax({
            type: 'GET',
            url: 'get_msa_parameter_by_id',
            data: { id: $(this).data('id') },
            dataType: 'json'
        }).done(function (response) {
            $('#txtMsaParameterId').val(response.id);
            $('#msaParameterName').val(response.parameter);
            $modal.modal('show');
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to fetch data.'));
        });
    });

    function toggleStatus(id) {
        $.ajax({
            type: 'POST',
            url: 'update_msa_parameter_status',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            data: { id: id },
            dataType: 'json'
        }).done(function () {
            showSuccess('Status updated successfully.');
            dtParameter.draw(false);
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to update status.'));
        });
    }

    $table.on('click', '.btnDisableMsaParameter', function () {
        const id = $(this).data('id');
        confirmAction('Are you sure you want to disable this parameter?', function () { toggleStatus(id); });
    });

    $table.on('click', '.btnEnableMsaParameter', function () {
        const id = $(this).data('id');
        confirmAction('Are you sure you want to enable this parameter?', function () { toggleStatus(id); });
    });
});
