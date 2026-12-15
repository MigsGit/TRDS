$(document).ready(function () {
    const $table = $('#tblRecertType');
    if ($table.length === 0) return;

    const $form = $('#formRecertType');
    const $modal = $('#modalAddRecertType');
    const $btnSave = $('#btnSaveRecertType');
    const $type = $('#recertTypeSelect');
    const csrf = { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') };

    $type.select2({ theme: 'bootstrap-5', dropdownParent: $modal });

    const dtRecertType = $table.DataTable({
        processing: true,
        serverSide: true,
        ajax: { url: 'view_recertification_type_settings' },
        fixedHeader: true,
        columns: [
            { data: 'action', orderable: false, searchable: false, className: 'text-center align-middle text-nowrap' },
            { data: 'recertification_type' },
            { data: 'description' },
            { data: 'purpose' },
            { data: 'instruction' },
            { data: 'status_label', orderable: false, searchable: false, className: 'align-middle' }
        ]
    });

    // The table is built while its tab is hidden, so fix the column widths when the tab opens
    $('#recertType-tab').on('shown.bs.tab', function () {
        dtRecertType.columns.adjust();
    });

    function notify(icon, text) {
        Swal.fire({ icon: icon, text: text, timer: icon === 'success' ? 1500 : 2000, showConfirmButton: false });
    }

    function errorMessage(xhr, fallback) {
        if (xhr.status === 401) return 'Your session has expired. Please log in again.';
        return (xhr.responseJSON && xhr.responseJSON.message) || fallback;
    }

    function resetForm() {
        $form[0].reset();
        $('#txtRecertTypeId').val('');
        $type.val('').trigger('change');
    }

    $('#btnShowAddRecertTypeModal').on('click', function () {
        resetForm();
        $modal.modal('show');
    });

    $form.on('submit', function (e) {
        e.preventDefault();

        if (!$type.val()) {
            notify('error', 'Please select a recertification type.');
            return;
        }

        $btnSave.prop('disabled', true);

        $.ajax({
            type: 'POST',
            url: 'save_recertification_type_settings',
            headers: csrf,
            data: $form.serialize(),
            dataType: 'json'
        }).done(function (response) {
            dtRecertType.draw(false);
            $modal.modal('hide');
            resetForm();
            notify('success', response.message || 'Successfully saved!');
        }).fail(function (xhr) {
            notify('error', errorMessage(xhr, 'Failed to save data.'));
        }).always(function () {
            $btnSave.prop('disabled', false);
        });
    });

    $table.on('click', '.btnEditRecertType', function () {
        $.ajax({
            type: 'GET',
            url: 'get_recertification_type_settings_by_id',
            data: { id: $(this).data('id') },
            dataType: 'json'
        }).done(function (response) {
            $('#txtRecertTypeId').val(response.id);
            $type.val(response.recertification_type).trigger('change');
            $('#recertDescription').val(response.description);
            $('#recertPurpose').val(response.purpose);
            $('#recertInstruction').val(response.instruction);
            $modal.modal('show');
        }).fail(function (xhr) {
            notify('error', errorMessage(xhr, 'Failed to fetch data.'));
        });
    });

    function toggleStatus(id) {
        $.ajax({
            type: 'POST',
            url: 'update_recertification_type_settings_status',
            headers: csrf,
            data: { id: id },
            dataType: 'json'
        }).done(function () {
            notify('success', 'Status updated successfully.');
            dtRecertType.draw(false);
        }).fail(function (xhr) {
            notify('error', errorMessage(xhr, 'Failed to update status.'));
        });
    }

    function confirmToggle(message, id) {
        Swal.fire({
            text: message,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes'
        }).then(function (result) {
            if (result.isConfirmed) toggleStatus(id);
        });
    }

    $table.on('click', '.btnDisableRecertType', function () {
        confirmToggle('Are you sure you want to disable this setting?', $(this).data('id'));
    });

    $table.on('click', '.btnEnableRecertType', function () {
        confirmToggle('Are you sure you want to enable this setting?', $(this).data('id'));
    });
});
