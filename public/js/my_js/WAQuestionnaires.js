// =================================================================================================================================
// ======================================================== QUESTIONNAIRES =========================================================
// =================================================================================================================================
const WAGetSystemOneHrisDepartment = (element) => {
    const ajaxGetSystemOneHrisDepartment = {
        url: 'wa_get_systemone_hris_department',
        method: 'GET',

        successCallback: (response) => {
            const systemOneHrisDepartment = response || [];
            let result = '';

            if (systemOneHrisDepartment.length > 0) {
                result += '<option value="" disabled selected>Select Department</option>';

                systemOneHrisDepartment.forEach(item => {
                    const department = item?.Department ?? 'No Department';
                    result += `<option value="${department}">${department}</option>`;
                });
            } else {
                result = '<option value="" disabled selected>Not found</option>';
            }

            element.html(result);
        },

        errorCallback: () => {
            element.html('<option value="" disabled selected>Reload Again</option>');
        }
    };

    ajaxRequest(ajaxGetSystemOneHrisDepartment);
};

const WAGetSystemOneHrisPosition = (element) => {
    const ajaxGetSystemOneHrisPosition = {
        url: 'wa_get_systemone_hris_position',
        method: 'GET',

        successCallback: (response) => {
            const systemOneHrisPosition = response || [];
            let result = '';

            if (systemOneHrisPosition.length > 0) {
                result += '<option value="" disabled selected>Select Position</option>';

                systemOneHrisPosition.forEach(item => {
                    const position = item?.Position ?? 'No Position';
                    result += `<option value="${position}">${position}</option>`;
                });
            } else {
                result = '<option value="" disabled selected>Not found</option>';
            }

            element.html(result);
        },

        errorCallback: () => {
            element.html('<option value="" disabled selected>Reload Again</option>');
        }
    };

    ajaxRequest(ajaxGetSystemOneHrisPosition);
};

const WAGetSystemOneHrisSection = (element) => {
    const ajaxGetSystemOneHrisSection = {
        url: 'wa_get_systemone_hris_section',
        method: 'GET',

        successCallback: (response) => {
            const systemOneHrisSection = response || [];
            let result = '';

            if (systemOneHrisSection.length > 0) {
                result += '<option value="" disabled selected>Select Section</option>';

                systemOneHrisSection.forEach(item => {
                    const section = item?.Section ?? 'No Section';
                    result += `<option value="${section}">${section}</option>`;
                });
            } else {
                result = '<option value="" disabled selected>Not found</option>';
            }

            element.html(result);
        },

        errorCallback: () => {
            element.html('<option value="" disabled selected>Reload Again</option>');
        }
    };

    ajaxRequest(ajaxGetSystemOneHrisSection);
};

const WAGetExamTitle = (element) => {
    const ajaxGetExamTitle = {
        url: 'wa_get_exam_title',
        method: 'GET',

        successCallback: (response) => {
            const examTitle = response || [];
            let result = '';

            if (examTitle.length > 0) {
                result += '<option value="" disabled selected>Select Exam Title</option>';

                examTitle.forEach(item => {
                    const title = item?.exam_title ?? 'No Exam Title';
                    result += `<option value="${title}">${title}</option>`;
                });
            } else {
                result = '<option value="" disabled selected>Not found</option>';
            }

            element.html(result);
        },

        errorCallback: () => {
            element.html('<option value="" disabled selected>Reload Again</option>');
        }
    };

    ajaxRequest(ajaxGetExamTitle);
};

const WACreateUpdateQuestionnaire = () => {
    let formData = $('#wa_formCreateUpdateQuestionnaire').serialize();

    const ajaxGetCreateUpdateQuestionnaire = {
        url: "wa_create_update_questionnaire",
        method: "POST",
        data: formData,
        dataType: "json",

        beforeSendCallback: function(){
            console.log('Request sending...');
        },

        successCallback: function(response){
            if(response['result'] == 1){
                alert('Questionnaire already exists!');
            }else if(response['hasError'] == 1){
                alert('Saving failed!');
            }else{
                $('#wa_modalCreateUpdateQuestionnaire').modal('hide');
                $('.wa_reset').val('');
                toastr.success('Saved!');
                dataQuestionnaire.draw();
            }
        },

        errorCallback: function(xhr, status, error){
            console.log('Ajax Error:', xhr.responseText);
        }
    };

    ajaxRequest(ajaxGetCreateUpdateQuestionnaire);
};

const WAGetQuestionnaireById = (questionnaireId) => {
    const ajaxGetQuestionnaireById = {
        url: "wa_get_questionnaire_by_id",
        method: "GET",
        data: {
            questionnaireId: questionnaireId,
        },
        dataType: "json",

        beforeSendCallback: function(){
        },

        successCallback: function(response){
            let getQuestionnaireData = response;
            console.log('getQuestionnaireData:', getQuestionnaireData);

            $('#wa_slctQuestionnaireCategory').val(getQuestionnaireData[0].category);
            $('#wa_nmbrQuestionnairePassingScore').val(getQuestionnaireData[0].passing_score);
            $('#wa_slctQuestionnaireExamTitle').val(getQuestionnaireData[0].exam_title).trigger('change');
            $('#wa_txtQuestionnaireDescription').val(getQuestionnaireData[0].description);
            $('#wa_txtQuestionnaireInstruction').val(getQuestionnaireData[0].exam_instruction);
            $('#wa_txtQuestionnairePurpose').val(getQuestionnaireData[0].purpose);
            $('#wa_slctQuestionnaireDepartment').val(getQuestionnaireData[0].department).trigger('change');
            $('#wa_slctQuestionnairePosition').val(getQuestionnaireData[0].position).trigger('change');
            $('#wa_slctQuestionnaireProductLine').val(getQuestionnaireData[0].product_line).trigger('change');
        },

        errorCallback: function(xhr, status, error){
            console.log('Ajax Error:', xhr.responseText);
        }
    };

    ajaxRequest(ajaxGetQuestionnaireById);
};

const WAChangeQuestionnaireStatus = (questionnaireId) => {
    let formData = $('#wa_formChangeQuestionnaireStatus').serialize() + '&questionnaireId' + questionnaireId;

    const ajaxGetQuestionnaireStatus = {
        url: "wa_change_questionnaire_status",
        method: "POST",
        data: formData,
        dataType: "json",

        beforeSendCallback: function(){
            $("#wa_iBtnChangeQuestionnaireStatusIcon").addClass('fa fa-spinner fa-pulse');
            $("#wa_btnChangeQuestionnaireStatus").prop('disabled', 'disabled');
        },

        successCallback: function(response){
            let getQuestionnaireData = response;
            console.log('getQuestionnaireData:', getQuestionnaireData);

            if(response['hasError'] == '1'){
                toastr.error('Questionnaire activation failed!');
            }else{
                if($("#wa_txtChangeQuestionnaireStatus").val() == 0){
                    toastr.success('Questionnaire activation success!');
                    $("#wa_txtChangeQuestionnaireStatus").val() == 1;
                }
                else{
                    toastr.success('Questionnaire deactivation success!');
                    $("#wa_txtChangeQuestionnaireStatus").val() == 0;
                }
                $("#wa_modalChangeQuestionnaireStatus").modal('hide');
                $("#wa_formChangeQuestionnaireStatus")[0].reset();
                dataQuestionnaire.draw();
            }

            $("#wa_iBtnChangeQuestionnaireStatusIcon").removeClass('fa fa-spinner fa-pulse');
            $("#wa_btnChangeQuestionnaireStatus").removeAttr('disabled');
            $("#wa_iBtnChangeQuestionnaireStatusIcon").addClass('fa fa-check');
        },

        errorCallback: function(xhr, status, error){
            console.log('Ajax Error:', xhr.responseText);
            toastr.error('An error occured!\n' + 'Data: ' + data + "\n" + "XHR: " + xhr + "\n" + "Status: " + status);
            $("#wa_iBtnChangeQuestionnaireStatusIcon").removeClass('fa fa-spinner fa-pulse');
            $("#wa_btnChangeQuestionnaireStatus").removeAttr('disabled');
            $("#wa_iBtnChangeQuestionnaireStatusIcon").addClass('fa fa-check');
        }
    };

    ajaxRequest(ajaxGetQuestionnaireStatus);
};

function WACopyQuestionnaire(id, description){
    $.ajax({
        url: 'wa_copy_questionnaire',
        type: 'POST',
        data: {
            wa_questionnaire_id: id,
            wa_description: description,
            _token: csrfToken
        },

        beforeSend:function(){
            Swal.fire({
                title: 'Copying...',
                text: 'Please wait while copying questionnaire.',
                allowOutsideClick: false,
                didOpen:()=>{
                    Swal.showLoading();
                }
            });
        },

        success:function(response){
            if(response.success){
                Swal.fire(
                    'Success',
                    response.message,
                    'success'
                ).then(()=>{
                    location.reload();
                });
            }else{
                Swal.fire(
                    'Error',
                    response.message,
                    'error'
                );
            }
        },

        error:function(xhr){
            let message = 'Copy failed.';

            if(xhr.responseJSON && xhr.responseJSON.message){
                message = xhr.responseJSON.message;
            }

            Swal.fire(
                'Error',
                message,
                'error'
            );
        }
    });
}
// =================================================================================================================================
// ===================================================== QUESTIONNAIRE DETAILS =====================================================
// =================================================================================================================================
const WACreateUpdateQuestionnaireDetails = () => {
    let form = $('#wa_formCreateUpdateQuestionnaireDetails')
    let formData = new FormData(form[0]);
    const ajaxGetCreateUpdateQuestionnaireDetails = {
        url: "wa_create_update_questionnaire_details",
        method: "POST",
        data: formData,
        dataType: "json",

        beforeSendCallback: function(){
            console.log('Request sending...');
        },

        successCallback: function(response){

            if(response['result'] == 1){
                alert('File name is already exists!');
            }else if(response['result'] == 0){
                alert('Points exceed the passing score!');
            }else if(response['hasError'] == 1){
                alert('Saving failed!');
            }else{
                console.log('Done!')

                $('#wa_modalCreateUpdateQuestionnaireDetails').modal('hide');
                $('#wa_singleMultipleAnswer').empty();
                $('#wa_identificationEssay').empty();
                $('#wa_multipleGrid').empty();
                $('#wa_formCreateUpdateQuestionnaireDetails')[0].reset();
                $('.wa_reset').val('');
                toastr.success('Saved!');
                dataQuestionnaireDetails.draw();
            }
        },

        errorCallback: function(xhr, status, error){
            console.log('Ajax Error:', xhr.responseText);
        }
    };

    ajaxRequest(ajaxGetCreateUpdateQuestionnaireDetails);
};

function WARenderTable() {
    // Table header
    $('#wa_questionTable thead tr').html('<th>Question</th>');

    getOptions.forEach((options, getIndex) => {
        $('#wa_questionTable thead tr').append(`
            <th class="position-relative">
                ${options}
                <button type="button" class="btn btn-sm btn-secondary wa_multipleRemove wa_removeOption" data-index="${getIndex}" style="position:absolute; top:2px; right:2px;">&times;</button>
            </th>
        `);
    });

    // Table body
    $('#wa_questionTable tbody').html('');
    getQuestions.forEach((question, questionIndex) => {
        let row = `<tr>
            <td class="position-relative" style="padding-left:1rem;">
                <button class="btn btn-sm btn-secondary wa_multipleRemove wa_removeQuestion" data-index="${questionIndex}" style="margin-right:5px;">&times;</button>&nbsp;
                ${question}
            </td>`;

        getOptions.forEach((options, optionIndex) => {
            let radioId = `question${questionIndex}_option${optionIndex}`;
            let checked = getSelectedAnswers[questionIndex] == (optionIndex + 1) ? 'checked' : '';

            // <input type="radio" id="${radioId}" data-row="${questionIndex}" data-column="${optionIndex + 1}" ${checked}>
            row += `<td class="text-center">
                        <input type="radio" id="${radioId}" data-row="${questionIndex}" data-column="${options}" ${checked}>
                        <label for="${radioId}" class="sr-only"></label>
                    </td>`;
        });

        row += '</tr>';
        $('#wa_questionTable tbody').append(row);
    });

    $('#wa_questionnaireQuestionHidden').val(JSON.stringify(getQuestions));
    $('#wa_gridChoicesHidden').val(JSON.stringify(getOptions));
}

const WAGetQuestionnaireDetailsById = (questionnaireDetailId,questionnaireDetailRevision) => {
    const ajaxGetQuestionnaireDetailsById = {
        url: "wa_get_questionnaire_details_by_id",
        method: "GET",
        data: {
            questionnaireDetailId: questionnaireDetailId,
            questionnaireDetailRevision: questionnaireDetailRevision
        },
        dataType: "json",

        beforeSendCallback: function(){
        },

        successCallback: function(response){
            let getQuestionnaireDetials = response[0];
            console.log('getQuestionnaireDetails:', getQuestionnaireDetials);

            if(getQuestionnaireDetials.length === 0){
                return;
            }

            $('#wa_slctQuestionnaireCategoryType').val(getQuestionnaireDetials.category_type).trigger('change')
            $('#wa_nmbrQuestionnairePoints').val(getQuestionnaireDetials.points)

            let getData     = JSON.parse(getQuestionnaireDetials.answer_choices_question)
            let question    = getData[0].question
            let choices     = getData[0].choices
            let answer      = getData[0].answer
            let image       = getQuestionnaireDetials.image

            if(!image){
                $('#wa_txtAttachment').addClass('d-none')
                $('#wa_fileAttachment').removeClass('d-none')
            }else{
                $('#wa_fileAttachment').addClass('d-none')
                $('#wa_txtAttachment').removeClass('d-none')
            }

            $('#wa_txteUploadImage').val(image)

            switch (getQuestionnaireDetials.category_type) {
                case 0:
                    $('#wa_txtQuestionnaireQuestion').val(question);
                    $('.wa_divChoices').empty();
                    $('#wa_btnAddChoice').click();

                    for(let i = 1; i < choices.length; i++){
                        $('#wa_btnAddChoice').click();
                    }
                    // question1_option3 answer_choices_question
                    $('.wa_divChoices .input-group').each(function(index){
                        let choiceValue = choices[index];

                        $(this).find("input[name='wa_choices[]']").val(choiceValue);

                        let answerArr = typeof answer === 'string' ? answer.split(' || ') : [];
                        if(answerArr.includes(choiceValue)){
                            $(this)
                                .find('.wa_chkAnswer')
                                .prop('checked', true)
                                .trigger('change');
                        }
                    });
                    $('.wa_chkAnswer').prop('disabled', false);
                    break;

                case 1:
                    $('#wa_txtQuestionnaireQuestion').val(question);
                    $('#wa_txtQuestionType').val(getQuestionnaireDetials.type).trigger('change');
                    $('#wa_txtIdentification').val(answer)
                    break;

                case 2:
                    $('#wa_txtQuestionnaireDescription').val(getQuestionnaireDetials.description)
                    let rawData = getQuestionnaireDetials.answer_choices_question;

                    if (!rawData) return;

                    let getData = JSON.parse(rawData);

                    getQuestions = [];
                    getOptions = [];
                    getSelectedAnswers = [];

                    if (getData.length > 0) {
                        getOptions = getData[0].choices;
                    }

                    getData.forEach((item, index) => {
                        getQuestions.push(item.question);
                        getSelectedAnswers[index] = item.answer;
                    });
                    console.log('getData',getData);

                    WARenderTable();

                    getSelectedAnswers.forEach((ans, rowIndex) => {
                    console.log('getData',ans);

                        if (ans !== null) {
                            let radio = $(`input[data-row="${rowIndex}"][data-column="${ans}"]`);
                            radio.prop('checked', true);
                        }
                    });

                    $('#wa_gridAnswerHidden').val(JSON.stringify(getSelectedAnswers));

                    break;
                default:
                    console.log('IRRORMAN');
                    break;
            }
        },

        errorCallback: function(xhr, status, error){
            console.log('Ajax Error:', xhr.responseText);
        }
    };

    ajaxRequest(ajaxGetQuestionnaireDetailsById);
};

const WAChangeQuestionnaireDetailsStatus = (questionnaireId) => {
    let formData = $('#wa_formChangeQuestionnaireDetailsStatus').serialize() + '&questionnaireId' + questionnaireId;

    const ajaxChangeQuestionnaireDetailsStatus = {
        url: "wa_change_questionnaire_details_status",
        method: "POST",
        data: formData,
        dataType: "json",

        beforeSendCallback: function(){
            $("#wa_iBtnChangeQuestionnaireDetailsStatusIcon").addClass('fa fa-spinner fa-pulse');
            $("#wa_btnChangeQuestionnaireDetailsStatus").prop('disabled', 'disabled');
        },

        successCallback: function(response){
            let getQuestionnaireData = response;
            console.log('getQuestionnaireData:', getQuestionnaireData);

            if(response['hasError'] == '1'){
                toastr.error('Questionnaire activation failed!');
            }else{
                if($("#wa_txtChangeQuestionnaireDetailsStatus").val() == 0){
                    toastr.success('Questionnaire activation success!');
                    $("#wa_txtChangeQuestionnaireDetailsStatus").val() == 1;
                }
                else{
                    toastr.success('Questionnaire deactivation success!');
                    $("#wa_txtChangeQuestionnaireDetailsStatus").val() == 0;
                }
                $("#wa_modalChangeQuestionnaireDetailsStatus").modal('hide');
                $("#wa_formChangeQuestionnaireDetailsStatus")[0].reset();
                dataQuestionnaireDetails.draw();
            }

            $("#wa_iBtnChangeQuestionnaireDetailsStatusIcon").removeClass('fa fa-spinner fa-pulse');
            $("#wa_btnChangeQuestionnaireDetailsStatus").removeAttr('disabled');
            $("#wa_iBtnChangeQuestionnaireDetailsStatusIcon").addClass('fa fa-check');
        },

        errorCallback: function(xhr, status, error){
            console.log('Ajax Error:', xhr.responseText);
            toastr.error('An error occured!\n' + 'Data: ' + data + "\n" + "XHR: " + xhr + "\n" + "Status: " + status);
            $("#wa_iBtnChangeQuestionnaireDetailsStatusIcon").removeClass('fa fa-spinner fa-pulse');
            $("#wa_btnChangeQuestionnaireDetailsStatus").removeAttr('disabled');
            $("#wa_iBtnChangeQuestionnaireDetailsStatusIcon").addClass('fa fa-check');
        }
    };

    ajaxRequest(ajaxChangeQuestionnaireDetailsStatus);
};
