$(document).ready(function () {
    const $table = $('#tblStation');
    if ($table.length === 0) return;

    const $form = $('#formStation');
    const $modal = $('#modalAddStation');
    const $btnSave = $('#btnSaveStation');
    const csrf = { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') };

    const dtStation = $table.DataTable({
        processing: true,
        serverSide: true,
        ajax: { url: 'view_recertification_station_settings' },
        fixedHeader: true,
        columns: [
            { data: 'action', orderable: false, searchable: false, className: 'text-center align-middle text-nowrap' },
            { data: 'station' },
            { data: 'detailed_station' },
            { data: 'status_label', orderable: false, searchable: false, className: 'align-middle' }
        ]
    });

    // The table is built while its tab is hidden, so fix the column widths when the tab opens
    $('#station-tab').on('shown.bs.tab', function () {
        dtStation.columns.adjust();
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
        $('#txtStationId').val('');
    }

    $('#btnShowAddStationModal').on('click', function () {
        resetForm();
        $modal.modal('show');
    });

    $form.on('submit', function (e) {
        e.preventDefault();

        if (!$('#stationName').val().trim() || !$('#detailedStationName').val().trim()) {
            notify('error', 'Please fill in all required fields.');
            return;
        }

        $btnSave.prop('disabled', true);

        $.ajax({
            type: 'POST',
            url: 'save_recertification_station_settings',
            headers: csrf,
            data: $form.serialize(),
            dataType: 'json'
        }).done(function (response) {
            dtStation.draw(false);
            $modal.modal('hide');
            resetForm();
            notify('success', response.message || 'Successfully saved!');
        }).fail(function (xhr) {
            notify('error', errorMessage(xhr, 'Failed to save data.'));
        }).always(function () {
            $btnSave.prop('disabled', false);
        });
    });

    $table.on('click', '.btnEditStation', function () {
        $.ajax({
            type: 'GET',
            url: 'get_recertification_station_settings_by_id',
            data: { id: $(this).data('id') },
            dataType: 'json'
        }).done(function (response) {
            $('#txtStationId').val(response.id);
            $('#stationName').val(response.station);
            $('#detailedStationName').val(response.detailed_station);
            $modal.modal('show');
        }).fail(function (xhr) {
            notify('error', errorMessage(xhr, 'Failed to fetch data.'));
        });
    });

    function toggleStatus(id) {
        $.ajax({
            type: 'POST',
            url: 'update_recertification_station_settings_status',
            headers: csrf,
            data: { id: id },
            dataType: 'json'
        }).done(function () {
            notify('success', 'Status updated successfully.');
            dtStation.draw(false);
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

    $table.on('click', '.btnDisableStation', function () {
        confirmToggle('Are you sure you want to disable this station?', $(this).data('id'));
    });

    $table.on('click', '.btnEnableStation', function () {
        confirmToggle('Are you sure you want to enable this station?', $(this).data('id'));
    });
});
