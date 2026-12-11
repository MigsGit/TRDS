const WACreateUpdateExamTitle = () => {
    let form = $('#wa_formCreateUpdateExamTitle')
    let formData = new FormData(form[0]);
    const ajaxGetCreateUpdateExamTitle = {
        url: "wa_create_update_exam_title",
        method: "POST",
        data: formData,
        dataType: "json",

        beforeSendCallback: function(){
            console.log('Request sending...');
        },

        successCallback: function(response){

            if(response['result'] == 1){
                alert('Exam title already exists!');
            }else{
                console.log('Done!')
                $('#wa_modalCreateUpdateExamTitle').modal('hide');
                $('#wa_formCreateUpdateExamTitle')[0].reset();
                toastr.success('Saved!');
                dataTableExamTitle.draw();
            }
        },

        errorCallback: function(xhr, status, error){
            console.log('Ajax Error:', xhr.responseText);
        }
    };

    ajaxRequest(ajaxGetCreateUpdateExamTitle);
};

const WAGetExamTitleById = (examTitleId) => {
    const ajaxGetExamTitleById = {
        url: "wa_get_exam_title_by_id",
        method: "GET",
        data: {
            examTitleId: examTitleId,
        },
        dataType: "json",

        beforeSendCallback: function(){
        },

        successCallback: function(response){
            let getExamTitleData = response;
            console.log('getExamTitleData:', getExamTitleData);

            $('#wa_examTitle').val(getExamTitleData[0].exam_title);
        },

        errorCallback: function(xhr, status, error){
            console.log('Ajax Error:', xhr.responseText);
        }
    };

    ajaxRequest(ajaxGetExamTitleById);
};

const WAChangeExamTitleStatus = (examTitleId) => {
    let formData = $('#wa_formChangeExamTitleStatus').serialize() + '&examTitleId=' + examTitleId;

    const ajaxChangeExamTitleStatus = {
        url: "wa_change_exam_title_status",
        method: "POST",
        data: formData,
        dataType: "json",

        beforeSendCallback: function(){
            $("#wa_iBtnChangeExamTitleStatusIcon").addClass('fa fa-spinner fa-pulse');
            $("#wa_btnChangeExamTitleStatus").prop('disabled', 'disabled');
        },

        successCallback: function(response){
            let getExamTitleData = response;
            console.log('getExamTitleData:', getExamTitleData);

            if(response['hasError'] == '1'){
                toastr.error('Exam title activation failed!');
            }else{
                if($("#wa_txtChangeExamTitleStatus").val() == 0){
                    toastr.success('Exam title activation success!');
                    $("#wa_txtChangeExamTitleStatus").val(1);
                }
                else{
                    toastr.success('Exam title deactivation success!');
                    $("#wa_txtChangeExamTitleStatus").val(0);
                }
                $("#wa_modalChangeExamTitleStatus").modal('hide');
                $("#wa_formChangeExamTitleStatus")[0].reset();
                dataTableExamTitle.draw();
            }

            $("#wa_iBtnChangeExamTitleStatusIcon").removeClass('fa fa-spinner fa-pulse');
            $("#wa_btnChangeExamTitleStatus").removeAttr('disabled');
            $("#wa_iBtnChangeExamTitleStatusIcon").addClass('fa fa-check');
        },

        errorCallback: function(xhr, status, error){
            console.log('Ajax Error:', xhr.responseText);
            toastr.error('An error occured!\n' + 'Data: ' + data + "\n" + "XHR: " + xhr + "\n" + "Status: " + status);
            $("#wa_iBtnChangeExamTitleStatusIcon").removeClass('fa fa-spinner fa-pulse');
            $("#wa_btnChangeExamTitleStatus").removeAttr('disabled');
            $("#wa_iBtnChangeExamTitleStatusIcon").addClass('fa fa-check');
        }
    };

    ajaxRequest(ajaxChangeExamTitleStatus);
};