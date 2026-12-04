const DisqualificationCreateUpdateExamTitle = () => {
    let form = $('#disqualificationFormCreateUpdateExamTitle')
    let formData = new FormData(form[0]);
    const ajaxGetCreateUpdateExamTitle = {
        url: "create_update_disqualification_exam_title",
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
                $('#disqualificationModalCreateUpdateExamTitle').modal('hide');
                $('#disqualificationFormCreateUpdateExamTitle')[0].reset();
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

const DisqualificationGetExamTitleById = (examTitleId) => {
    const ajaxGetExamTitleById = {
        url: "get_disqualification_exam_title_by_id",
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

            $('#disqualificationExamTitle').val(getExamTitleData[0].exam_title);
        },

        errorCallback: function(xhr, status, error){
            console.log('Ajax Error:', xhr.responseText);
        }
    };

    ajaxRequest(ajaxGetExamTitleById);
};

const DisqualificationChangeExamTitleStatus = (examTitleId) => {
    let formData = $('#disqualificationFormChangeExamTitleStatus').serialize() + '&examTitleId=' + examTitleId;

    const ajaxChangeExamTitleStatus = {
        url: "change_disqualification_exam_title_status",
        method: "POST",
        data: formData,
        dataType: "json",

        beforeSendCallback: function(){
            $("#disqualificationIBtnChangeExamTitleStatusIcon").addClass('fa fa-spinner fa-pulse');
            $("#disqualificationBtnChangeExamTitleStatus").prop('disabled', 'disabled');
        },

        successCallback: function(response){
            let getExamTitleData = response;
            console.log('getExamTitleData:', getExamTitleData);

            if(response['hasError'] == '1'){
                toastr.error('Exam title activation failed!');
            }else{
                if($("#disqualificationTxtChangeExamTitleStatus").val() == 0){
                    toastr.success('Exam title activation success!');
                    $("#disqualificationTxtChangeExamTitleStatus").val(1);
                }
                else{
                    toastr.success('Exam title deactivation success!');
                    $("#disqualificationTxtChangeExamTitleStatus").val(0);
                }
                $("#disqualificationModalChangeExamTitleStatus").modal('hide');
                $("#disqualificationFormChangeExamTitleStatus")[0].reset();
                dataTableExamTitle.draw();
            }

            $("#disqualificationIBtnChangeExamTitleStatusIcon").removeClass('fa fa-spinner fa-pulse');
            $("#disqualificationBtnChangeExamTitleStatus").removeAttr('disabled');
            $("#disqualificationIBtnChangeExamTitleStatusIcon").addClass('fa fa-check');
        },

        errorCallback: function(xhr, status, error){
            console.log('Ajax Error:', xhr.responseText);
            toastr.error('An error occured!\n' + 'Data: ' + data + "\n" + "XHR: " + xhr + "\n" + "Status: " + status);
            $("#disqualificationIBtnChangeExamTitleStatusIcon").removeClass('fa fa-spinner fa-pulse');
            $("#disqualificationBtnChangeExamTitleStatus").removeAttr('disabled');
            $("#disqualificationIBtnChangeExamTitleStatusIcon").addClass('fa fa-check');
        }
    };

    ajaxRequest(ajaxChangeExamTitleStatus);
};