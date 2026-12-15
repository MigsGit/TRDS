// =================================================================================================================================
// ======================================================== QUESTIONNAIRES =========================================================
// =================================================================================================================================
const DisqualificationGetSystemOneHrisDepartment = (element) => {
    const ajaxGetSystemOneHrisDepartment = {
        url: 'get_disqualification_systemone_hris_department',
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

const DisqualificationGetSystemOneHrisPosition = (element) => {
    const ajaxGetSystemOneHrisPosition = {
        url: 'get_disqualification_systemone_hris_position',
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

const DisqualificationGetSystemOneHrisSection = (element) => {
    const ajaxGetSystemOneHrisSection = {
        url: 'get_disqualification_systemone_hris_section',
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

const DisqualificationGetExamTitle = (element) => {
    const ajaxGetExamTitle = {
        url: 'get_disqualification_exam_title',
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

const DisqualificationCreateUpdateQuestionnaire = () => {
    let formData = $('#disqualificationFormCreateUpdateQuestionnaire').serialize();

    const ajaxGetCreateUpdateQuestionnaire = {
        url: "create_update_disqualification_questionnaire",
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
                $('#disqualificationModalCreateUpdateQuestionnaire').modal('hide');
                $('.reset').val('');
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

const DisqualificationGetQuestionnaireById = (questionnaireId) => {
    const ajaxGetQuestionnaireById = {
        url: "get_disqualification_questionnaire_by_id",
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

            $('#disqualificationSlctQuestionnaireCategory').val(getQuestionnaireData[0].category);
            $('#disqualificationNmbrQuestionnairePassingScore').val(getQuestionnaireData[0].passing_score);
            $('#disqualificationSlctQuestionnaireExamTitle').val(getQuestionnaireData[0].exam_title).trigger('change');
            $('#disqualificationTxtQuestionnaireDescription').val(getQuestionnaireData[0].description);
            $('#disqualificationTxtQuestionnaireInstruction').val(getQuestionnaireData[0].exam_instruction);
            $('#disqualificationTxtQuestionnairePurpose').val(getQuestionnaireData[0].purpose);
            $('#disqualificationSlctQuestionnaireDepartment').val(getQuestionnaireData[0].department).trigger('change');
            $('#disqualificationSlctQuestionnairePosition').val(getQuestionnaireData[0].position).trigger('change');
            $('#disqualificationSlctQuestionnaireProductLine').val(getQuestionnaireData[0].product_line).trigger('change');
        },

        errorCallback: function(xhr, status, error){
            console.log('Ajax Error:', xhr.responseText);
        }
    };

    ajaxRequest(ajaxGetQuestionnaireById);
};

const DisqualificationChangeQuestionnaireStatus = (questionnaireId) => {
    let formData = $('#disqualificationFormChangeQuestionnaireStatus').serialize() + '&questionnaireId' + questionnaireId;

    const ajaxGetQuestionnaireStatus = {
        url: "change_disqualification_questionnaire_status",
        method: "POST",
        data: formData,
        dataType: "json",

        beforeSendCallback: function(){
            $("#disqualificationIBtnChangeQuestionnaireStatusIcon").addClass('fa fa-spinner fa-pulse');
            $("#disqualificationBtnChangeQuestionnaireStatus").prop('disabled', 'disabled');
        },

        successCallback: function(response){
            let getQuestionnaireData = response;
            console.log('getQuestionnaireData:', getQuestionnaireData);

            if(response['hasError'] == '1'){
                toastr.error('Questionnaire activation failed!');
            }else{
                if($("#disqualificationTxtChangeQuestionnaireStatus").val() == 0){
                    toastr.success('Questionnaire activation success!');
                    $("#disqualificationTxtChangeQuestionnaireStatus").val() == 1;
                }
                else{
                    toastr.success('Questionnaire deactivation success!');
                    $("#disqualificationTxtChangeQuestionnaireStatus").val() == 0;
                }
                $("#disqualificationModalChangeQuestionnaireStatus").modal('hide');
                $("#disqualificationFormChangeQuestionnaireStatus")[0].reset();
                dataQuestionnaire.draw();
            }

            $("#disqualificationIBtnChangeQuestionnaireStatusIcon").removeClass('fa fa-spinner fa-pulse');
            $("#disqualificationBtnChangeQuestionnaireStatus").removeAttr('disabled');
            $("#disqualificationIBtnChangeQuestionnaireStatusIcon").addClass('fa fa-check');
        },

        errorCallback: function(xhr, status, error){
            console.log('Ajax Error:', xhr.responseText);
            toastr.error('An error occured!\n' + 'Data: ' + data + "\n" + "XHR: " + xhr + "\n" + "Status: " + status);
            $("#disqualificationIBtnChangeQuestionnaireStatusIcon").removeClass('fa fa-spinner fa-pulse');
            $("#disqualificationBtnChangeQuestionnaireStatus").removeAttr('disabled');
            $("#disqualificationIBtnChangeQuestionnaireStatusIcon").addClass('fa fa-check');
        }
    };

    ajaxRequest(ajaxGetQuestionnaireStatus);
};

function DisqualificationCopyQuestionnaire(id, description){
    $.ajax({
        url: 'copy_disqualification_questionnaire',
        type: 'POST',
        data: {
            questionnaire_id: id,
            description: description,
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
const DisqualificationCreateUpdateQuestionnaireDetails = () => {
    let form = $('#disqualificationFormCreateUpdateQuestionnaireDetails')
    let formData = new FormData(form[0]);
    const ajaxGetCreateUpdateQuestionnaireDetails = {
        url: "create_update_disqualification_questionnaire_details",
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

                $('#disqualificationModalCreateUpdateQuestionnaireDetails').modal('hide');
                $('#disqualificationSingleMultipleAnswer').empty();
                $('#disqualificationIdentificationEssay').empty();
                $('#disqualificationMultipleGrid').empty();
                $('#disqualificationFormCreateUpdateQuestionnaireDetails')[0].reset();
                $('.reset').val('');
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

function DisqualificationRenderTable() {
    // Table header
    $('#disqualificationQuestionTable thead tr').html('<th>Question</th>');

    getOptions.forEach((options, getIndex) => {
        $('#disqualificationQuestionTable thead tr').append(`
            <th class="position-relative">
                ${options}
                <button type="button" class="btn btn-sm btn-secondary disqualificationMultipleRemove disqualificationRemoveOption" data-index="${getIndex}" style="position:absolute; top:2px; right:2px;">&times;</button>
            </th>
        `);
    });

    // Table body
    $('#disqualificationQuestionTable tbody').html('');
    getQuestions.forEach((question, questionIndex) => {
        let row = `<tr>
            <td class="position-relative" style="padding-left:1rem;">
                <button class="btn btn-sm btn-secondary disqualificationMultipleRemove disqualificationRemoveQuestion" data-index="${questionIndex}" style="margin-right:5px;">&times;</button>&nbsp;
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
        $('#disqualificationQuestionTable tbody').append(row);
    });

    $('#disqualificationQuestionnaireQuestionHidden').val(JSON.stringify(getQuestions));
    $('#disqualificationGridChoicesHidden').val(JSON.stringify(getOptions));
}

const DisqualificationGetQuestionnaireDetailsById = (questionnaireDetailId,questionnaireDetailRevision) => {
    const ajaxGetQuestionnaireDetailsById = {
        url: "get_disqualification_questionnaire_details_by_id",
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

            $('#disqualificationSlctQuestionnaireCategoryType').val(getQuestionnaireDetials.category_type).trigger('change')
            $('#disqualificationNmbrQuestionnairePoints').val(getQuestionnaireDetials.points)

            let getData     = JSON.parse(getQuestionnaireDetials.answer_choices_question)
            let question    = getData[0].question
            let choices     = getData[0].choices
            let answer      = getData[0].answer
            let image       = getQuestionnaireDetials.image

            if(!image){
                $('#disqualificationTxtAttachment').addClass('d-none')
                $('#disqualificationFileAttachment').removeClass('d-none')
            }else{
                $('#disqualificationFileAttachment').addClass('d-none')
                $('#disqualificationTxtAttachment').removeClass('d-none')
            }

            $('#disqualificationTxteUploadImage').val(image)

            switch (getQuestionnaireDetials.category_type) {
                case 0:
                    $('#disqualificationTxtQuestionnaireQuestion').val(question);
                    $('.disqualificationDivChoices').empty();
                    $('#disqualificationBtnAddChoice').click();

                    for(let i = 1; i < choices.length; i++){
                        $('#disqualificationBtnAddChoice').click();
                    }
                    // question1_option3 answer_choices_question
                    $('.disqualificationDivChoices .input-group').each(function(index){
                        let choiceValue = choices[index];

                        $(this).find("input[name='choices[]']").val(choiceValue);

                        let answerArr = typeof answer === 'string' ? answer.split(' || ') : [];
                        if(answerArr.includes(choiceValue)){
                            $(this)
                                .find('.disqualificationChkAnswer')
                                .prop('checked', true)
                                .trigger('change');
                        }
                    });
                    $('.disqualificationChkAnswer').prop('disabled', false);
                    break;

                case 1:
                    $('#disqualificationTxtQuestionnaireQuestion').val(question);
                    $('#disqualificationTxtQuestionType').val(getQuestionnaireDetials.type).trigger('change');
                    $('#disqualificationTxtIdentification').val(answer)
                    break;

                case 2:
                    $('#disqualificationTxtQuestionnaireDescription').val(getQuestionnaireDetials.description)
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

                    DisqualificationRenderTable();

                    getSelectedAnswers.forEach((ans, rowIndex) => {
                    console.log('getData',ans);

                        if (ans !== null) {
                            let radio = $(`input[data-row="${rowIndex}"][data-column="${ans}"]`);
                            radio.prop('checked', true);
                        }
                    });

                    $('#disqualificationGridAnswerHidden').val(JSON.stringify(getSelectedAnswers));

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

const DisqualificationChangeQuestionnaireDetailsStatus = (questionnaireId) => {
    let formData = $('#disqualificationFormChangeQuestionnaireDetailsStatus').serialize() + '&questionnaireId' + questionnaireId;

    const ajaxChangeQuestionnaireDetailsStatus = {
        url: "change_disqualification_questionnaire_details_status",
        method: "POST",
        data: formData,
        dataType: "json",

        beforeSendCallback: function(){
            $("#disqualificationIBtnChangeQuestionnaireDetailsStatusIcon").addClass('fa fa-spinner fa-pulse');
            $("#disqualificationBtnChangeQuestionnaireDetailsStatus").prop('disabled', 'disabled');
        },

        successCallback: function(response){
            let getQuestionnaireData = response;
            console.log('getQuestionnaireData:', getQuestionnaireData);

            if(response['hasError'] == '1'){
                toastr.error('Questionnaire activation failed!');
            }else{
                if($("#disqualificationTxtChangeQuestionnaireDetailsStatus").val() == 0){
                    toastr.success('Questionnaire activation success!');
                    $("#disqualificationTxtChangeQuestionnaireDetailsStatus").val() == 1;
                }
                else{
                    toastr.success('Questionnaire deactivation success!');
                    $("#disqualificationTxtChangeQuestionnaireDetailsStatus").val() == 0;
                }
                $("#disqualificationModalChangeQuestionnaireDetailsStatus").modal('hide');
                $("#disqualificationFormChangeQuestionnaireDetailsStatus")[0].reset();
                dataQuestionnaireDetails.draw();
            }

            $("#disqualificationIBtnChangeQuestionnaireDetailsStatusIcon").removeClass('fa fa-spinner fa-pulse');
            $("#disqualificationBtnChangeQuestionnaireDetailsStatus").removeAttr('disabled');
            $("#disqualificationIBtnChangeQuestionnaireDetailsStatusIcon").addClass('fa fa-check');
        },

        errorCallback: function(xhr, status, error){
            console.log('Ajax Error:', xhr.responseText);
            toastr.error('An error occured!\n' + 'Data: ' + data + "\n" + "XHR: " + xhr + "\n" + "Status: " + status);
            $("#disqualificationIBtnChangeQuestionnaireDetailsStatusIcon").removeClass('fa fa-spinner fa-pulse');
            $("#disqualificationBtnChangeQuestionnaireDetailsStatus").removeAttr('disabled');
            $("#disqualificationIBtnChangeQuestionnaireDetailsStatusIcon").addClass('fa fa-check');
        }
    };

    ajaxRequest(ajaxChangeQuestionnaireDetailsStatus);
};
