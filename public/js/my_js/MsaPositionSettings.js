$(document).ready(function () {
    const $table = $('#tblMsaPosition');
    if ($table.length === 0) return;

    const $form = $('#formMsaPosition');
    const $modal = $('#modalAddMsaPosition');
    const $btnSave = $('#btnSaveMsaPosition');

    const dtPosition = $table.DataTable({
        processing: true,
        serverSide: true,
        ajax: { url: 'view_msa_positions' },
        fixedHeader: true,
        columns: [
            { data: 'action', orderable: false, searchable: false },
            { data: 'position' },
            { data: 'status_label', orderable: false, searchable: false }
        ]
    });

    $('#msaPosition-tab').on('shown.bs.tab', function () {
        dtPosition.columns.adjust();
    });

    function errorMessage(xhr, fallback) {
        if (xhr.status === 401) return 'Your session has expired. Please log in again.';
        return (xhr.responseJSON && xhr.responseJSON.message) || fallback;
    }

    function resetForm() {
        $form[0].reset();
        $('#txtMsaPositionId').val('');
    }

    $('#btnShowAddMsaPositionModal').on('click', function () {
        resetForm();
        $modal.modal('show');
    });

    $form.on('submit', function (e) {
        e.preventDefault();

        if ($.trim($('#msaPositionName').val()) === '') {
            showError('Please enter a position.');
            return;
        }

        $btnSave.prop('disabled', true);

        $.ajax({
            type: 'POST',
            url: 'save_msa_position',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            data: $form.serialize(),
            dataType: 'json'
        }).done(function (response) {
            dtPosition.draw(false);
            $modal.modal('hide');
            resetForm();
            showSuccess(response.message || 'Successfully saved!');
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to save data.'));
        }).always(function () {
            $btnSave.prop('disabled', false);
        });
    });

    $table.on('click', '.btnEditMsaPosition', function () {
        $.ajax({
            type: 'GET',
            url: 'get_msa_position_by_id',
            data: { id: $(this).data('id') },
            dataType: 'json'
        }).done(function (response) {
            $('#txtMsaPositionId').val(response.id);
            $('#msaPositionName').val(response.position);
            $modal.modal('show');
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to fetch data.'));
        });
    });

    function toggleStatus(id) {
        $.ajax({
            type: 'POST',
            url: 'update_msa_position_status',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            data: { id: id },
            dataType: 'json'
        }).done(function () {
            showSuccess('Status updated successfully.');
            dtPosition.draw(false);
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to update status.'));
        });
    }

    $table.on('click', '.btnDisableMsaPosition', function () {
        const id = $(this).data('id');
        confirmAction('Are you sure you want to disable this position?', function () { toggleStatus(id); });
    });

    $table.on('click', '.btnEnableMsaPosition', function () {
        const id = $(this).data('id');
        confirmAction('Are you sure you want to enable this position?', function () { toggleStatus(id); });
    });
});
