$(document).ready(function () {
    const $sampleTable = $('#tblMsaSample');
    const $viewModal = $('#modalViewMsaQuestionnaire');
    const $addModal = $('#modalAddMsaQuestionnaire');
    const $form = $('#formMsaQuestionnaire');
    const $list = $('#msaQuestionnaireList');
    const $inactiveList = $('#msaQuestionnaireInactiveList');
    const $btnSave = $('#btnSaveMsaQuestionnaire');
    const $imageInput = $('#msaSampleImageInput');
    const imageBase = 'storage/app/public/msa_questionnaire_attachment/';

    if ($viewModal.length === 0) return;

    const csrf = $('meta[name="csrf-token"]').attr('content');

    function escapeHtml(value) {
        return $('<div>').text(value == null ? '' : value).html();
    }

    function errorMessage(xhr, fallback) {
        if (xhr.status === 401) return 'Your session has expired. Please log in again.';
        return (xhr.responseJSON && xhr.responseJSON.message) || fallback;
    }

    let sampleType = '';

    function sampleId() {
        return $('#viewMsaSampleId').val();
    }

    // ------------------------------------------------------------------ list
    function renumber() {
        const $cards = $list.children('.msa-q-card');
        const inactiveCount = $inactiveList.children('.msa-q-card').length;

        $cards.each(function (index) {
            $(this).find('.msa-q-number').text(index + 1);
        });

        $('#msaQuestionnaireCount').text($cards.length);
        $('#msaQuestionnaireInactiveWrap').toggle(inactiveCount > 0);
        $('#msaQuestionnaireEmpty').toggle($cards.length + inactiveCount === 0);
    }

    function buildCard(item) {
        const isActive = Number(item.status) === 0;
        const badge = isActive
            ? '<span class="badge badge-success">Active</span>'
            : '<span class="badge badge-danger">Inactive</span>';
        const toggle = isActive
            ? `<button type="button" class="btn btn-danger btn-sm btnDisableMsaQ" data-id="${item.id}" title="Disable"><i class="fas fa-ban"></i></button>`
            : `<button type="button" class="btn btn-success btn-sm btnEnableMsaQ" data-id="${item.id}" title="Enable"><i class="fas fa-undo"></i></button>`;
        const handle = isActive
            ? '<div class="msa-q-handle" title="Drag to reorder"><i class="fas fa-grip-vertical"></i></div>'
            : '<div class="msa-q-handle-spacer"><i class="fas fa-ban"></i></div>';
        const number = isActive ? '<div class="msa-q-number"></div>' : '<div class="msa-q-number text-muted">&ndash;</div>';

        return `
            <div class="msa-q-card ${isActive ? '' : 'is-inactive'}" data-id="${item.id}">
                ${handle}
                ${number}
                <div class="msa-q-body">
                    ${item.parameter_name ? `<div class="msa-q-field">
                        <span class="msa-q-label">Parameter</span>
                        <div class="msa-q-value font-weight-bold">${escapeHtml(item.parameter_name)}</div>
                    </div>` : ''}
                    <div class="msa-q-field">
                        <span class="msa-q-label">Reference</span>
                        <div class="msa-q-value font-weight-bold">${escapeHtml(item.reference)}</div>
                    </div>
                    <div class="msa-q-field">
                        <span class="msa-q-label">Status</span>
                        <div class="msa-q-value">${badge}</div>
                    </div>
                </div>
                <div class="msa-q-actions">
                    <button type="button" class="btn btn-secondary btn-sm btnEditMsaQ mr-1" data-id="${item.id}" title="Edit"><i class="fas fa-edit"></i></button>
                    ${toggle}
                </div>
            </div>`;
    }

    function loadList() {
        const id = sampleId();
        if (!id) return;

        $('#msaQuestionnaireLoading').show();

        return $.ajax({
            type: 'GET',
            url: 'view_msa_questionnaire',
            data: { msa_sample_id: id },
            dataType: 'json'
        }).done(function (response) {
            // Ignore stale responses if another sample was opened meanwhile
            if (sampleId() !== id) return;

            const items = response.data || [];
            const active = function (item) { return Number(item.status) === 0; };

            setSampleImage(response.image);
            $list.html(items.filter(active).map(buildCard).join(''));
            $inactiveList.html(items.filter(function (item) { return !active(item); }).map(buildCard).join(''));
            renumber();
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to load questionnaire.'));
        }).always(function () {
            $('#msaQuestionnaireLoading').hide();
        });
    }

    // ------------------------------------------------------- sample picture
    function setSampleImage(image) {
        if (image) {
            const src = imageBase + encodeURIComponent(image);
            $('#msaSampleImage').attr('src', src);
            $('#msaSampleImageLink').attr('href', src);
            $('#msaSampleImageWrap').show();
            $('#msaSampleImageBtnText').text('Replace');
            $('#msaQPicture').attr('src', src);
            $('#msaQPictureWrap').show();
        } else {
            $('#msaSampleImage').attr('src', '');
            $('#msaSampleImageWrap').hide();
            $('#msaSampleImageBtnText').text('Upload');
            $('#msaQPicture').attr('src', '');
            $('#msaQPictureWrap').hide();
        }
    }

    $('#btnUploadMsaSampleImage').on('click', function () {
        const file = $imageInput[0].files && $imageInput[0].files[0];
        if (!file) {
            showError('Please choose an image first.');
            return;
        }
        if (!/^image\//.test(file.type)) {
            showError('Please choose an image file.');
            return;
        }

        const data = new FormData();
        data.append('msa_sample_id', sampleId());
        data.append('image', file);

        const $btn = $(this).prop('disabled', true);

        $.ajax({
            type: 'POST',
            url: 'upload_msa_sample_image',
            headers: { 'X-CSRF-TOKEN': csrf },
            data: data,
            processData: false,
            contentType: false,
            dataType: 'json'
        }).done(function (response) {
            $imageInput.val('');
            setSampleImage(response.image);
            showSuccess(response.message || 'Image uploaded!');
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to upload image.'));
        }).always(function () {
            $btn.prop('disabled', false);
        });
    });

    // -------------------------------------------------------------- sortable
    function saveOrder() {
        const orderedIds = $list.children('.msa-q-card').map(function () {
            return $(this).data('id');
        }).get();

        // Block further drags until the server confirms, so saves can't interleave
        $list.addClass('is-saving').sortable('disable');

        $.ajax({
            type: 'POST',
            url: 'update_msa_questionnaire_order',
            headers: { 'X-CSRF-TOKEN': csrf },
            data: { msa_sample_id: sampleId(), ordered_ids: orderedIds },
            dataType: 'json'
        }).done(function () {
            toastr.success('Questionnaire order saved.');
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to save the new order.'));
            loadList(); // restore the order stored in the database
        }).always(function () {
            $list.removeClass('is-saving').sortable('enable');
        });
    }

    $list.sortable({
        items: '> .msa-q-card',
        handle: '.msa-q-handle',
        cancel: 'input, textarea, select, option, button, a, .btn',
        axis: 'y',
        tolerance: 'pointer',
        placeholder: 'msa-q-placeholder',
        forcePlaceholderSize: true,
        scroll: true,
        update: function () {
            renumber();
            saveOrder();
        }
    });

    // ---------------------------------------------------------- open / add
    function resetForm() {
        $form[0].reset();
        $form.find('input[type="hidden"]').val('');
    }

    // The sample table is rendered by MsaSampleSettings.js; delegate from the table element
    $sampleTable.on('click', '.btnViewMsaQuestionnaire', function () {
        const $btn = $(this);

        $('#viewMsaSampleId').val($btn.data('id'));
        sampleType = String($btn.data('type') || '');
        $('#viewMsaSample').val($btn.data('position') + ' - ' + $btn.data('series'));

        // Clear the previous sample's items so they never flash while loading
        setSampleImage(null);
        $imageInput.val('');
        $list.empty();
        $inactiveList.empty();
        renumber();
        $('#msaQuestionnaireEmpty').hide();

        $viewModal.modal('show');
        loadList();
    });

    // Sockets items need a parameter; the dropdown lists the active ones (and keeps the saved one when editing)
    function prepareParameter(selectedId) {
        const isSockets = sampleType === 'Sockets';
        $('#msaQParameterGroup').toggle(isSockets);
        $('#msaQParameter').prop('required', isSockets).empty().append('<option value="">-- Select Parameter --</option>');
        if (!isSockets) return;

        $.ajax({
            type: 'GET',
            url: 'fetch_msa_parameters',
            data: selectedId ? { selected_id: selectedId } : {},
            dataType: 'json'
        }).done(function (response) {
            (response.data || []).forEach(function (row) {
                $('#msaQParameter').append($('<option>', { value: row.id, text: row.parameter }));
            });
            if (selectedId) $('#msaQParameter').val(String(selectedId));
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to load parameters.'));
        });
    }

    $('#btnShowAddMsaQuestionnaireModal').on('click', function () {
        resetForm();
        $('#msaQSampleId').val(sampleId());
        prepareParameter(null);
        $addModal.modal('show');
    });

    // Closing the stacked add/edit modal removes Bootstrap's body flag, which breaks scrolling of the modal underneath
    $addModal.on('hidden.bs.modal', function () {
        if ($viewModal.hasClass('show')) {
            $('body').addClass('modal-open');
        }
    });

    // ------------------------------------------------------------------ save
    $form.on('submit', function (e) {
        e.preventDefault();

        $btnSave.prop('disabled', true);

        $.ajax({
            type: 'POST',
            url: 'save_msa_questionnaire',
            headers: { 'X-CSRF-TOKEN': csrf },
            data: $form.serialize(),
            dataType: 'json'
        }).done(function (response) {
            loadList();
            $addModal.modal('hide');
            resetForm();
            showSuccess(response.message || 'Successfully saved!');
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to save data.'));
        }).always(function () {
            $btnSave.prop('disabled', false);
        });
    });

    // ------------------------------------------------------------------ edit
    $viewModal.on('click', '.msa-q-card .btnEditMsaQ', function () {
        $.ajax({
            type: 'GET',
            url: 'get_msa_questionnaire_by_id',
            data: { id: $(this).data('id') },
            dataType: 'json'
        }).done(function (response) {
            resetForm();
            $('#msaQuestionnaireId').val(response.id);
            $('#msaQSampleId').val(response.msa_sample_id);
            $('#msaQReference').val(response.reference);
            prepareParameter(response.parameter_id);
            $addModal.modal('show');
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to fetch data.'));
        });
    });

    // ---------------------------------------------------------- enable/disable
    function toggleStatus(id) {
        $.ajax({
            type: 'POST',
            url: 'update_msa_questionnaire_status',
            headers: { 'X-CSRF-TOKEN': csrf },
            data: { id: id },
            dataType: 'json'
        }).done(function () {
            showSuccess('Status updated successfully.');
            loadList();
        }).fail(function (xhr) {
            showError(errorMessage(xhr, 'Failed to update status.'));
        });
    }

    $viewModal.on('click', '.msa-q-card .btnDisableMsaQ', function () {
        const id = $(this).data('id');
        confirmAction('Are you sure you want to disable this questionnaire?', function () { toggleStatus(id); });
    });

    $viewModal.on('click', '.msa-q-card .btnEnableMsaQ', function () {
        const id = $(this).data('id');
        confirmAction('Are you sure you want to enable this questionnaire?', function () { toggleStatus(id); });
    });
});
