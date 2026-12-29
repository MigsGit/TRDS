$(document).ready(function () {
    const $table = $('#tblMsaAccuracy');
    if ($table.length === 0) return;

    const $form = $('#formMsaAccuracy');
    const $modal = $('#modalAddMsaAccuracy');
    const $btnSave = $('#btnSaveMsaAccuracy');
    const $from = $('#msaAccFrom');
    const $to = $('#msaAccTo');
    const $remark = $('#msaAccRemark');

    const dtAccuracy = $table.DataTable({
        processing: true,
        serverSide: true,
        ajax: { url: 'view_msa_accuracy_levels' },
        fixedHeader: true,
        columns: [
            { data: 'action', orderable: false, searchable: false },
            { data: 'level' },
            { data: 'range_label', orderable: false, searchable: false },
            { data: 'remark_label', name: 'remark', defaultContent: '' },
            { data: 'status_label', orderable: false, searchable: false }
        ]
    });

    $('#msaAccuracy-tab').on('shown.bs.tab', function () {
        dtAccuracy.columns.adjust();
    });

    function errorMessage(xhr, fallback) {
        if (xhr.status === 401) return 'Your session has expired. Please log in again.';
        return (xhr.responseJSON && xhr.responseJSON.message) || fallback;
    }

    function fmt(value) {
        const n = parseFloat(value);
        return isNaN(n) ? '' : n.toFixed(3);
    }

    function updatePreview() {
        const from = fmt($from.val());
        const to = fmt($to.val());
        $('#msaAccPreview').text(from !== '' && to !== '' ? '+/- ' + from + ' ~ +/- ' + to : '');
    }

    $from.add($to).on('input change', updatePreview);

    function resetForm() {
        $form[0].reset();
        $('#txtMsaAccuracyId').val('');
        $remark.val('');
        updatePreview();
    }

    $('#btnShowAddMsaAccuracyModal').on('click', function () {
        resetForm();
        $modal.modal('show');
    });

    $form.on('submit', function (e) {
        e.preventDefault();

        const from = parseFloat($from.val());
        const to = parseFloat($to.val());
        if ($.trim($('#msaAccLevel').val()) === '' || isNaN(from) || isNaN(to) || !$remark.val()) {
            showError('Please enter the level, both tolerance values and select a remark.');
            return;
        }
        if (to < from) {
            showError('The ending tolerance must not be less than the starting tolerance.');
            return;
        }

        $btnSave.prop('disabled', true);

        $.ajax({
            type: 'POST',
            url: 'save_msa_accuracy_level',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            data: $form.serialize(),
            dataType: 'json'
        }).done(function (response) {
            dtAccuracy.draw(false);
            $modal.modal('hide');
            resetForm();
            showSuccess(response.message || 'Successfully saved!');
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to save data.'));
        }).always(function () {
            $btnSave.prop('disabled', false);
        });
    });

    $table.on('click', '.btnEditMsaAccuracy', function () {
        $.ajax({
            type: 'GET',
            url: 'get_msa_accuracy_level_by_id',
            data: { id: $(this).data('id') },
            dataType: 'json'
        }).done(function (response) {
            $('#txtMsaAccuracyId').val(response.id);
            $('#msaAccLevel').val(response.level);
            $from.val(fmt(response.tolerance_from));
            $to.val(fmt(response.tolerance_to));
            $remark.val(response.remark || '');
            updatePreview();
            $modal.modal('show');
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to fetch data.'));
        });
    });

    function toggleStatus(id) {
        $.ajax({
            type: 'POST',
            url: 'update_msa_accuracy_level_status',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            data: { id: id },
            dataType: 'json'
        }).done(function () {
            showSuccess('Status updated successfully.');
            dtAccuracy.draw(false);
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to update status.'));
        });
    }

    $table.on('click', '.btnDisableMsaAccuracy', function () {
        const id = $(this).data('id');
        confirmAction('Are you sure you want to disable this accuracy level?', function () { toggleStatus(id); });
    });

    $table.on('click', '.btnEnableMsaAccuracy', function () {
        const id = $(this).data('id');
        confirmAction('Are you sure you want to enable this accuracy level?', function () { toggleStatus(id); });
    });
});
