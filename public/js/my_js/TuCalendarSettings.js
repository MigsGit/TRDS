$(document).ready(function () {
    const $table = $('#tblTuCalendar');
    if ($table.length === 0) return;

    const $form = $('#formTuCalendar');
    const $modal = $('#modalAddTuCalendar');
    const $btnSave = $('#btnSaveTuCalendar');
    const $selects = $('#tuSection, #tuType, #tuMonth');
    const csrf = { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') };

    $selects.select2({ theme: 'bootstrap-5', dropdownParent: $modal });

    const dtTuCalendar = $table.DataTable({
        processing: true,
        serverSide: true,
        ajax: { url: 'view_tu_calendar' },
        fixedHeader: true,
        columns: [
            { data: 'action', orderable: false, searchable: false, className: 'text-center align-middle text-nowrap' },
            { data: 'section' },
            { data: 'recertification_type' },
            { data: 'month_name', name: 'month' },
            { data: 'year' },
            { data: 'status_label', orderable: false, searchable: false, className: 'align-middle' }
        ]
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
        $('#txtTuCalendarId').val('');
        $selects.val('').trigger('change');
    }

    $('#btnShowAddTuCalendarModal').on('click', function () {
        resetForm();
        $modal.modal('show');
    });

    $form.on('submit', function (e) {
        e.preventDefault();

        if (!$('#tuSection').val() || !$('#tuType').val() || !$('#tuMonth').val() || !$('#tuYear').val()) {
            notify('error', 'Please fill in all required fields.');
            return;
        }

        $btnSave.prop('disabled', true);

        $.ajax({
            type: 'POST',
            url: 'save_tu_calendar',
            headers: csrf,
            data: $form.serialize(),
            dataType: 'json'
        }).done(function (response) {
            dtTuCalendar.draw(false);
            $modal.modal('hide');
            resetForm();
            notify('success', response.message || 'Successfully saved!');
        }).fail(function (xhr) {
            notify('error', errorMessage(xhr, 'Failed to save data.'));
        }).always(function () {
            $btnSave.prop('disabled', false);
        });
    });

    $table.on('click', '.btnEditTuCalendar', function () {
        $.ajax({
            type: 'GET',
            url: 'get_tu_calendar_by_id',
            data: { id: $(this).data('id') },
            dataType: 'json'
        }).done(function (response) {
            $('#txtTuCalendarId').val(response.id);
            $('#tuSection').val(response.section).trigger('change');
            $('#tuType').val(response.recertification_type).trigger('change');
            $('#tuMonth').val(String(response.month)).trigger('change');
            $('#tuYear').val(response.year);
            $modal.modal('show');
        }).fail(function (xhr) {
            notify('error', errorMessage(xhr, 'Failed to fetch data.'));
        });
    });

    function toggleStatus(id) {
        $.ajax({
            type: 'POST',
            url: 'update_tu_calendar_status',
            headers: csrf,
            data: { id: id },
            dataType: 'json'
        }).done(function () {
            notify('success', 'Status updated successfully.');
            dtTuCalendar.draw(false);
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

    $table.on('click', '.btnDisableTuCalendar', function () {
        confirmToggle('Are you sure you want to disable this TU calendar entry?', $(this).data('id'));
    });

    $table.on('click', '.btnEnableTuCalendar', function () {
        confirmToggle('Are you sure you want to enable this TU calendar entry?', $(this).data('id'));
    });
});
