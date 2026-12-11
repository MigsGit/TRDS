@php $layout = 'layouts.super_user_layout'; @endphp

@extends($layout)
@section('title', 'Theoretical Exam')

@section('content_page')
    <style type="text/css">
        table.table thead th{
            text-align: center;
            vertical-align: middle;
        }
        table.table tbody td{
            vertical-align: middle;
        }
        #wa_tableQuestionnaire thead th {
            position: sticky;
            top: 0;
            background: #f8f9fa; /* Light header color */
            z-index: 5;
        }
        .wa_removeQuestion {
            position: absolute;
            top: 2px;
            left: 2px;
            padding: 0 4px;
            font-size: 0.75rem;
        }
        th.position-relative {
            position: relative;
        }
        .wa_removeOption {
            position: absolute;
            top: 2px;
            right: 2px;
            padding: 0 4px;
            font-size: 0.75rem;
        }
        #wa_tableQuestionnaireDetails tbody tr.dt-rowReorder-moving {
            background-color: #d8a8a8 !important;
            box-shadow:
                0 12px 55px rgba(185, 179, 179, 0.18),
                0 4px 40px rgba(15, 15, 15, 0.08);
            transform: scale(1.03);
            /* border-radius: 24px; */
            opacity: .95;
        }

    </style>
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1>Work Assignment Theoretical Exam</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('blank') }}">Dashboard</a></li>
                            <li class="breadcrumb-item active">Theoretical Exam</li>
                        </ol>
                    </div>
                </div>
            </div>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">

                            <div class="card-header">
                                <h3 class="card-title" style="margin-top:8px;">
                                    <strong>Questionnaire</strong>
                                </h3>
                            </div>

                            <div class="card-body">

                                <!-- Tabs -->
                                <ul class="nav nav-tabs" id="wa_questionnaireTabs" role="tablist">
                                    <li class="nav-item">
                                        <a class="nav-link active"
                                        id="wa_questionnaire-tab"
                                        data-toggle="tab"
                                        href="#wa_questionnaire"
                                        role="tab">
                                            Questionnaire
                                        </a>
                                    </li>

                                    <li class="nav-item">
                                        <a class="nav-link"
                                        id="wa_title-tab"
                                        data-toggle="tab"
                                        href="#wa_title"
                                        role="tab">
                                            Exam Title
                                        </a>
                                    </li>
                                </ul>

                                <div class="tab-content pt-3">
                                    <!-- Questionnaire Tab -->
                                    <div class="tab-pane fade show active"
                                        id="wa_questionnaire"
                                        role="tabpanel">

                                        <div class="d-flex justify-content-end mb-3">
                                            <button type="button"
                                                    class="btn btn-dark"
                                                    id="wa_buttonCreateQuestionnaire"
                                                    data-toggle="modal"
                                                    data-target="#wa_modalCreateUpdateQuestionnaire">
                                                <i class="fa fa-plus fa-md"></i>
                                                Create New Record
                                            </button>
                                        </div>

                                        <div class="table-responsive" style="max-height:80vh; overflow-y:auto;">
                                            <table id="wa_tableQuestionnaire" class="table table-bordered table-hover w-100">
                                                <thead>
                                                    <tr>
                                                        <th>Action</th>
                                                        <th>Status</th>
                                                        <th>Category</th>
                                                        <th>Exam Title</th>
                                                        <th>Description</th>
                                                        <th>Exam Instruction</th>
                                                        <th>Purpose</th>
                                                        <th>Department</th>
                                                        <th>Position</th>
                                                        <th>Product Line</th>
                                                        <th>Passing Score</th>
                                                    </tr>
                                                </thead>
                                            </table>
                                        </div>
                                    </div>

                                    <!-- Title Tab -->
                                    <div class="tab-pane fade" id="wa_title" role="tabpanel">
                                        <div class="d-flex justify-content-end mb-3">
                                            <button type="button"
                                                    class="btn btn-dark"
                                                    id="wa_buttonCreateDescription"
                                                    data-toggle="modal"
                                                    data-target="#wa_modalCreateUpdateExamTitle">
                                                <i class="fa fa-plus fa-md"></i>
                                                Create New Record
                                            </button>
                                        </div>

                                        <div class="table-responsive" style="max-height:80vh; overflow-y:auto;">
                                            <table id="wa_tableExamTitle" class="table table-bordered table-hover w-100">
                                                <thead>
                                                    <tr>
                                                        <th>Action</th>
                                                        <th>Status</th>
                                                        <th>Exam Title</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <!-- DataTables or dynamic rows -->
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <!-- Create / Update Questionnaire Modal Start -->
    <div class="modal fade" id="wa_modalCreateUpdateQuestionnaire" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
            <div class="modal-content shadow">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title">
                        <i class="fa fa-question-circle"></i> Questionnaire
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>

                <form method="post" id="wa_formCreateUpdateQuestionnaire">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" class="wa_reset" name="wa_questionnaire_id" id="wa_txtCreateUpdateQuestionnaireId">
                        <div class="container-fluid">
                            <!-- Questionnaire Details -->
                            <div class="card card-outline card-primary">
                                <div class="card-header">
                                    <h3 class="card-title">
                                        <i class="fas fa-clipboard-list mr-1"></i>
                                        Questionnaire Details
                                    </h3>
                                </div>

                                <div class="card-body">
                                    <!-- Category | Passing Score -->
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">Category</label>
                                                <select class="form-control"
                                                        name="wa_questionnaire_category"
                                                        id="wa_slctQuestionnaireCategory">
                                                    <option value="2" selected>Re-Certification</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">Passing Score</label>
                                                <input type="number"
                                                    class="form-control"
                                                    id="wa_nmbrQuestionnairePassingScore" name="wa_questionnaire_passing_score">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group mb-0">
                                                <label class="font-weight-bold">Position</label>
                                                <select class="form-control select2bs5 wa_get-systemone-hris-position"
                                                        id="wa_slctQuestionnairePosition" name="wa_questionnaire_position"></select>
                                            </div>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="form-group mb-0">
                                                <label class="font-weight-bold">Department</label>
                                                <select class="form-control select2bs5 wa_get-systemone-hris-department"
                                                        id="wa_slctQuestionnaireDepartment" name="wa_questionnaire_department"></select>
                                            </div>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="form-group mb-0">
                                                <label class="font-weight-bold">Product Line</label>
                                                <select class="form-control select2bs5 wa_get-systemone-hris-section"
                                                        id="wa_slctQuestionnaireProductLine" name="wa_questionnaire_product_line"></select>
                                            </div>
                                        </div>
                                    </div>

                                </div>
                            </div>


                            <!-- Questionnaire Content -->
                            <div class="card card-outline card-success">
                                <div class="card-header">
                                    <h3 class="card-title">
                                        <i class="fas fa-file-alt mr-1"></i>
                                        Questionnaire Content
                                    </h3>
                                </div>

                                <div class="card-body">

                                    <!-- Exam Title -->
                                    <div class="form-group">
                                        <label class="font-weight-bold">Exam Title</label>
                                        <select class="form-control wa_get-exam-title select2bs5"
                                                id="wa_slctQuestionnaireExamTitle"
                                                name="wa_questionnaire_title">
                                        </select>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">Description</label>
                                                <textarea class="form-control" rows="2" id="wa_txtQuestionnaireDescription" name="wa_questionnaire_description"></textarea>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">Purpose</label>
                                                <textarea class="form-control" rows="2" id="wa_txtQuestionnairePurpose" name="wa_questionnaire_purpose"></textarea>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Instruction -->
                                    <div class="form-group mb-0">
                                        <label class="font-weight-bold">Instruction</label>
                                        <textarea class="form-control" rows="2" id="wa_txtQuestionnaireInstruction" name="wa_questionnaire_instruction"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="modal-footer bg-light justify-content-between">
                        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">
                            Close
                        </button>
                        <button type="submit" id="wa_btnQuestionnaire" class="btn btn-dark px-4">
                            <i id="wa_iBtnQuestionnaireIcon" class="fa fa-check mr-1"></i>
                            Save Questionnaire
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div><!-- Create / Update Questionnaire Modal End -->

    <!-- Change Questionnaire Status Modal End -->
    <div class="modal fade" id="wa_modalChangeQuestionnaireStatus">
        <div class="modal-dialog">
            <div class="modal-content modal-sm">
                <div class="modal-header">
                    <h4 class="modal-title" id="wa_h4ChangeQuestionnaireStatusTitle"></h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="post" id="wa_formChangeQuestionnaireStatus">
                    @csrf
                    <div class="modal-body">
                    <label id="wa_lblChangeQuestionnaireStatusLabel"></label>
                    <input type="hidden" name="wa_questionnaire_id" id="wa_txtChangeQuestionnaireStatusId" placeholder="Questionnaire Id" value="">
                    <input type="hidden" name="wa_status" id="wa_txtChangeQuestionnaireStatus" placeholder="Status" value="">
                    </div>
                    <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-default" data-dismiss="modal">No</button>
                    <button type="submit" id="wa_btnChangeQuestionnaireStatus" class="btn btn-dark"><i id="wa_iBtnChangeQuestionnaireStatusIcon" class="fa fa-check"></i> Yes</button>
                    </div>
                </form>
            </div>
        </div>
    </div><!-- Change Questionnaire Status Modal End -->

    <!-- Questionnaire Details Modal Start -->
    <div class="modal fade" id="wa_modalQuestionnaireDetails" tabindex="-1" role="dialog" data-keyboard="false" data-backdrop="static">
        <div class="modal-dialog modal-xl-custom modal-dialog-centered" role="document">
            <div class="modal-content shadow">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title">
                        <i class="fa fa-question-circle"></i> Questionnaire Details
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="card-body">
                    <input type="hidden" name="wa_questionnaire_details_fkid" id="wa_txtCreateUpdateQuestionnaireDetailsFkid" value="">
                    <input type="hidden" name="wa_questionnaire_details_revision" id="wa_txtCreateUpdateQuestionnaireDetailsRevision" value="">

                    <h3><strong><center class="wa_questionnaireTitle"></center></strong></h3>
                    <h3><strong><center class="wa_questionnaireDescription"></center></strong></h3>
                    <h3><strong><center class="wa_questionnaireScoreDisplay"></center></strong></h3>
                    <div class="d-flex justify-content-end mb-3">
                        <button type="button" class="btn btn-dark" id="wa_buttonCreateQuestionnaireDetails" data-toggle="modal" data-target="#wa_modalCreateUpdateQuestionnaireDetails">
                            <i class="fa fa-plus fa-md"></i> Create New Record
                        </button>
                    </div>
                    <div class="table-responsive">
                        <meta name="csrf-token" content="{{ csrf_token() }}">
                        <table id="wa_tableQuestionnaireDetails" class="table table-bordered table-hover w-100">
                            <thead>
                                <tr>
                                    <th>Action</th>
                                    <th>Status</th>
                                    <th>Type</th>
                                    <th>No.</th>
                                    <th>Image</th>
                                    <th>Description</th>
                                    <th>Question</th>
                                    <th>Choices</th>
                                    <th>Answer(s)</th>
                                    <th>Point(s)</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div><!-- Questionnaire Details Modal End -->

    <!-- Create / Update Questionnaire Details Modal Start -->
    <div class="modal fade" id="wa_modalCreateUpdateQuestionnaireDetails" tabindex="-1" role="dialog" data-keyboard="false" data-backdrop="static">
        <div class="modal-dialog modal-xl-custom modal-dialog-centered" role="document">
            <div class="modal-content shadow">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title">
                        <strong><center class="wa_questionnaireTitle"></center></strong>
                    </h5>

                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form method="post" id="wa_formCreateUpdateQuestionnaireDetails" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" class="wa_reset" name="wa_questionnaire_details_pkid" id="wa_txtCreateUpdateQuestionnaireDetailsPkid" value="">
                        <input type="hidden" class="wa_reset" name="wa_questionnaire_details_fkid" id="wa_txtCreateUpdateQuestionnaireDetailsGetFkid" value="">
                        <input type="hidden" class="wa_reset" name="wa_questionnaire_details_revision" id="wa_txtCreateUpdateQuestionnaireDetailsGetRevision" value="">
                        <div class="container-fluid">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <div class="input-group mb-1">
                                        <div class="input-group-prepend w-50">
                                            <span class="input-group-text w-100"><strong>Category: &nbsp; </strong></span>
                                        </div>
                                        <select class="form-control wa_reset-value" name="wa_questionnaire_category_type" id="wa_slctQuestionnaireCategoryType" required>
                                            <option value="" selected disabled>-- Select Category --</option>
                                            <option value="0">Single / Multiple Answer</option>
                                            <option value="1">Identification / Essay</option>
                                            <option value="2">Multiple Grid</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <div class="input-group mb-1">
                                        <div class="input-group-prepend w-50">
                                            <span class="input-group-text w-100"><strong>Point(s): &nbsp; </strong></span>
                                        </div>
                                        <input type="number" class="form-control wa_reset-value" name="wa_questionnaire_points" id="wa_nmbrQuestionnairePoints" required>
                                    </div>
                                </div>

                                <div class="col-md-12 mb-3">
                                    <div class="input-group" id="wa_fileAttachment" name="wa_div_file_attachment">
                                        <div class="input-group-prepend w-25">
                                            <span class="input-group-text w-100"><strong>Upload Image: &nbsp; </strong></span>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-dark wa_btnViewAttachment">
                                            <i class="fa fa-eye"></i> View
                                        </button>
                                        <input type="file" class="form-control wa_reset-value" id="wa_fileUploadImage" name="wa_upload_image" accept="image/jpeg, image/png">
                                    </div>

                                    <div class="input-group d-none" id="wa_txtAttachment" name="wa_div_txt_attachment">
                                        <button type="button" class="btn btn-dark" id="wa_btnReUploadFile">
                                            <i class="fa fa-file"></i> Click here to re-upload the file
                                        </button>
                                        <button type="button" class="btn btn-secondary wa_btnViewAttachment" id="wa_getAttachment" value="0">
                                            <i class="fa fa-eye"></i> View
                                        </button>
                                        <input type="text" class="form-control" id="wa_txteUploadImage" name="wa_upload_image" readonly disabled>
                                    </div>
                                </div>

                                <!-- Single / Multiple Answer -->
                                <div class="col-md-12">
                                    <div class="input-group mb-1" id="wa_singleMultipleAnswer">
                                    </div>
                                </div>

                                <!-- Identification / Essay -->
                                <div class="col-md-12">
                                    <div class="input-group mb-1" id="wa_identificationEssay">
                                    </div>
                                </div>

                                <!-- Multiple Grid -->
                                <div class="col-md-12">
                                    <div class="input-group mb-1" id="wa_multipleGrid">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="modal-footer bg-light justify-content-between">
                        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">
                            Close
                        </button>
                        <button type="submit" id="wa_btnQuestionnaireDetails" class="btn btn-dark px-4">
                            <i id="wa_iBtnQuestionnaireDetailsIcon" class="fa fa-check mr-1"></i>
                            Save Questionnaire
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div><!-- Create / Update Questionnaire Details Modal End -->

    <!-- Change Questionnaire Details Status Modal End -->
    <div class="modal fade" id="wa_modalChangeQuestionnaireDetailsStatus">
        <div class="modal-dialog">
            <div class="modal-content modal-md">
                <div class="modal-header">
                    <h4 class="modal-title" id="wa_h4ChangeQuestionnaireDetailsStatusTitle"></h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="post" id="wa_formChangeQuestionnaireDetailsStatus">
                    @csrf
                    <div class="modal-body">
                    <label id="wa_lblChangeQuestionnaireDetailsStatusLabel"></label>
                    <input type="hidden" name="wa_questionnaire_id" id="wa_txtChangeQuestionnaireDetailsStatusId" placeholder="Questionnaire Id" value="">
                    <input type="hidden" name="wa_status" id="wa_txtChangeQuestionnaireDetailsStatus" placeholder="Status" value="">
                    </div>
                    <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-default" data-dismiss="modal">No</button>
                    <button type="submit" id="wa_btnChangeQuestionnaireDetailsStatus" class="btn btn-dark"><i id="wa_iBtnChangeQuestionnaireDetailsStatusIcon" class="fa fa-check"></i> Yes</button>
                    </div>
                </form>
            </div>
        </div>
    </div><!-- Change Questionnaire Details Status Modal End -->

    <!-- --------------------------------------------------------------------------------------------------------------------- -->
    <!-- --------------------------------------------------------------------------------------------------------------------- -->
    <!-- --------------------------------------------------------------------------------------------------------------------- -->
    <!-- Create/Update Exam Title Modal -->
    <div class="modal fade"id="wa_modalCreateUpdateExamTitle" tabindex="-1" role="dialog" aria-labelledby="wa_createUpdateExamTitleLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog modal-dialog-centered modal-md" role="document">
            <div class="modal-content shadow">

                <!-- Modal Header -->
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title" id="wa_createUpdateExamTitleLabel">
                        <i class="fa fa-edit mr-2"></i>
                        Create/Update Exam Title
                    </h5>

                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form method="post" id="wa_formCreateUpdateExamTitle" enctype="multipart/form-data">
                    @csrf
                    <!-- Modal Body -->
                    <div class="modal-body">
                        <input type="hidden" name="wa_exam_title_id" id="wa_txtExamTitleId" value="">

                        <div class="form-group">
                            <label for="wa_examTitle" class="font-weight-bold">
                                Exam Title
                            </label>

                            <input type="text"
                                class="form-control"
                                id="wa_examTitle"
                                name="wa_exam_title"
                                placeholder="Enter Exam Title"
                                autocomplete="off"
                                required>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="modal-footer bg-light justify-content-between">
                        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">
                            Close
                        </button>
                        <button type="submit" id="wa_btnExamTitle" class="btn btn-dark px-4">
                            <i id="wa_iBtnExamTitleIcon" class="fa fa-check mr-1"></i>
                            Save Exam Title
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Change Exam Title Status Modal End -->
    <div class="modal fade" id="wa_modalChangeExamTitleStatus">
        <div class="modal-dialog">
            <div class="modal-content modal-md">
                <div class="modal-header">
                    <h4 class="modal-title" id="wa_h4ChangeExamTitleStatusTitle"></h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="post" id="wa_formChangeExamTitleStatus">
                    @csrf
                    <div class="modal-body">
                    <label id="wa_lblChangeExamTitleStatusLabel"></label>
                    <input type="hidden" name="wa_exam_title_id" id="wa_txtChangeExamTitleStatusId" placeholder="Exam Title Id" value="">
                    <input type="hidden" name="wa_status" id="wa_txtChangeExamTitleStatus" placeholder="Status" value="">
                    </div>
                    <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-default" data-dismiss="modal">No</button>
                    <button type="submit" id="wa_btnChangeExamTitleStatus" class="btn btn-dark"><i id="wa_iBtnChangeExamTitleStatusIcon" class="fa fa-check"></i> Yes</button>
                    </div>
                </form>
            </div>
        </div>
    </div><!-- Change Exam Title Status Modal End -->
@endsection

@section('js_content')
    <script type="text/javascript">
        let dataQuestionnaire
        let dataQuestionnaireDetails
        let questionnaireDetailId
        let questionnaireDetailRevision
        let questionnaireId
        let questionnaireStatus
        let questionnaireRevision
        let getQuestions = [];
        let getOptions = [];
        let getSelectedAnswers = [];
        let html = ''
        let questionnaireDetailsStatus
        let questionnaireDetailsId
        let dataTableExamTitle
        let isReordering = false;
        let $table = $('#wa_tableQuestionnaireDetails');
        let csrfToken = $('meta[name="csrf-token"]').attr('content');

        $(document).ready(function () {
            $('.select2bs5').select2({
                theme: 'bootstrap-5'

            });

            $(document).on('hidden.bs.modal', function () {
                if ($('.modal.show').length) {
                    $('body').addClass('modal-open');
                }

                $(this).find('form').each(function () {
                    this.reset();
                    console.log('Form reset');
                });

                $('.wa_chkAnswer').prop('disabled', true);

                $('#wa_txtAttachment').addClass('d-none')
                $('#wa_fileAttachment').removeClass('d-none')

                $('#wa_singleMultipleAnswer').empty();
                $('#wa_identificationEssay').empty();
                $('#wa_multipleGrid').empty();


                getQuestions = [];
                getOptions = [];
                getSelectedAnswers = [];
            });

            // auto resize the textareas
            document.querySelectorAll("textarea").forEach(function (size) {
                size.addEventListener("input", function () {
                    var resize = window.getComputedStyle(this);
                    // reset height to allow textarea to shrink again
                    this.style.height = "auto";
                    // when "box-sizing: border-box" we need to add vertical border size to scrollHeight
                    this.style.height = (this.scrollHeight + parseInt(resize.getPropertyValue("border-top-width")) + parseInt(resize.getPropertyValue("border-bottom-width"))) + "px";
                });
            });

            // ===============================================================================================================================================
            // ================================================================ QUESTIONNAIRE ================================================================
            // ===============================================================================================================================================
            WAGetSystemOneHrisDepartment($('.wa_get-systemone-hris-department'))
            WAGetSystemOneHrisPosition($('.wa_get-systemone-hris-position'))
            WAGetSystemOneHrisSection($('.wa_get-systemone-hris-section'))
            WAGetExamTitle($('.wa_get-exam-title'))

            $('#wa_questionnaire-tab').click(function (e) {
                e.preventDefault();
                WAGetExamTitle($('.wa_get-exam-title'))
            });

            dataQuestionnaire = $("#wa_tableQuestionnaire").DataTable({
                "processing" : false,
                "serverSide" : true,
                "responsive": true,
                "order": [[1, "desc"],[4, "asc"]],
                "language": {
                    "info": "Showing _START_ to _END_ of _TOTAL_ Questionnaire Record",
                    "lengthMenu": "Show _MENU_ Questionnaire Record",
                },
                "ajax" : {
                    url: "wa_view_questionnaire",
                },
                "columns":[
                    { "data" : "action", orderable:false, searchable:false},
                    { "data" : "status"},
                    { "data" : "category",
                        "defaultContent": 'N/A',
                        "name": 'Category',
                        "orderable": true,
                        "searchable": true,
                        "render": function (data, type, row) {
                            switch (row.category) {
                                case 0:
                                    return "Newly Hired";
                                case 1:
                                    return "Certification";
                                case 2:
                                    return "Re-Certification";
                                default:
                                    return "Unknown";
                            }
                        },
                    },
                    { "data" : "exam_title"},
                    { "data" : "description"},
                    { "data" : "exam_instruction"},
                    { "data" : "purpose"},
                    { "data" : "department"},
                    { "data" : "position"},
                    { "data" : "product_line"},
                    { "data" : "passing_score"}
                ],
            });

            $("#wa_formCreateUpdateQuestionnaire").submit(function(event){
                event.preventDefault();
                WACreateUpdateQuestionnaire();
            });

            $(document).on('click', '.wa_actionUpdateQuestionnaire',function(e){
                e.preventDefault();

                questionnaireId = $(this).attr('questionnaire-id');

                $('#wa_txtCreateUpdateQuestionnaireId').val(questionnaireId);
                WAGetQuestionnaireById(questionnaireId);
            });

            $(document).on('click', '.wa_actionChangeQuestionnaireStatus',function(e){
                e.preventDefault();

                questionnaireStatus = $(this).attr('status');
                questionnaireId     = $(this).attr('questionnaire-id');

                $("#wa_txtChangeQuestionnaireStatusId").val(questionnaireId);
                $("#wa_txtChangeQuestionnaireStatus").val(questionnaireStatus);

                if(questionnaireStatus == 0){
                    $("#wa_lblChangeQuestionnaireStatusLabel").text('Are you sure to activate?');
                    $("#wa_h4ChangeQuestionnaireStatusTitle").html('<i class="fa fa-question-circle"></i> Activate Questionnaire');
                }else{
                    $("#wa_lblChangeQuestionnaireStatusLabel").text('Are you sure to deactivate?');
                    $("#wa_h4ChangeQuestionnaireStatusTitle").html('<i class="fa fa-question-circle"></i> Deactivate Questionnaire');
                }
            });

            $("#wa_formChangeQuestionnaireStatus").submit(function(event){
                event.preventDefault();
                WAChangeQuestionnaireStatus();
            });

            // ===============================================================================================================================================
            // ============================================================ QUESTIONNAIRE DETAILS ============================================================
            // ===============================================================================================================================================
            $(document).on('click', '.wa_actionQuestionnaireDetails',function(e){
                e.preventDefault();

                questionnaireId = $(this).attr('questionnaire-id');
                questionnaireRevision = $(this).attr('questionnaire-revision');
                questionnaireExamTitle = $(this).attr('questionnaire-exam_title');
                questionnaireDescription = $(this).attr('questionnaire-description');

                $('.wa_questionnaireTitle').text(questionnaireExamTitle);
                $('.wa_questionnaireDescription').text(questionnaireDescription);
                $('.wa_questionnaireScoreDisplay').text('0' +'/'+ '0');

                // CHAN
                $('#wa_txtCreateUpdateQuestionnaireDetailsFkid').val(questionnaireId);
                $('#wa_txtCreateUpdateQuestionnaireDetailsRevision').val(questionnaireRevision);
                dataQuestionnaireDetails.draw();
            });

            dataQuestionnaireDetails = $table.DataTable({
                processing: false,
                serverSide: true,
                responsive: true,
                rowId: 'id',
                rowReorder: {
                    dataSrc: 'exam_no',
                    selector: 'td.reorder',
                    update: false
                },
                order: [[3, "asc"]],
                language: {
                    info: "Showing _START_ to _END_ of _TOTAL_ Questionnaire Record",
                    lengthMenu: "Show _MENU_ Questionnaire Record"
                },
                ajax: {
                    url: "wa_view_questionnaire_details",
                    type: "GET",
                    data: function (data) {
                        data.questionnaireId = questionnaireId;
                        data.questionnaireRevision = questionnaireRevision;
                    },
                    dataSrc: function (json) {
                        const totalPoints = json.totalPoints;
                        const passingScore = json.passingScore;

                        $(".wa_questionnaireScoreDisplay")
                            .text(totalPoints + " / " + passingScore);

                        $("#wa_buttonCreateQuestionnaireDetails")
                            .toggleClass("d-none", totalPoints >= passingScore);

                        return json.data;
                    }
                },
                columns: [
                    {   data: "action", orderable: false, searchable: false },
                    {   data: "status" },
                    {   data: "category_type",
                        defaultContent: "N/A",
                        render: function (data, type, row) {

                            switch (Number(row.category_type)) {
                                case 0:
                                    return "CHOICES";
                                case 1:
                                    return "TEXT";
                                case 2:
                                    return "GRID";
                                default:
                                    return "Unknown";
                            }
                        }
                    },
                    {   data: "exam_no",
                        className: "reorder",
                        render: function (data) {
                            return '<span style="cursor:move;">' + data + '</span>';
                        }
                    },
                    {   data: "image"   },
                    {   data: "description",
                        createdCell: function (td) {
                            $(td).css({
                                whiteSpace: "normal",
                                wordBreak: "break-word"
                            });
                        }
                    },
                    {   data: "question" },
                    {   data: "choices" },
                    {   data: "answer" },
                    {   data: "points" }
                ]
            });

            function buildRows(diff){
                return diff
                    .filter(item => item.oldData !== item.newData)
                    .map(item => {

                        const row = dataQuestionnaireDetails.row(item.node);
                        if(!row.any()){
                            return null;
                        }

                        const rowData = row.data();
                        if(!rowData){
                            return null;
                        }

                        return{
                            id: rowData.id,
                            questionnaire_id: rowData.questionnaire_id,
                            exam_no: item.newData
                        };
                    })
                    .filter(Boolean);
            }

            function saveRowOrder(rows){
                isReordering = true;
                dataQuestionnaireDetails.rowReorder.disable();
                $table.addClass("opacity-50");
                $.ajax({
                    url: "wa_reorder",
                    type: "POST",
                    data: {
                        _token: csrfToken,
                        rows: rows
                    }
                })
                .done(function (response){
                    console.log('done: ',response);
                })
                .fail(function (xhr){
                    console.error('fail: ',xhr.responseText);
                })
                .always(function (){
                    dataQuestionnaireDetails.ajax.reload(null, false);
                    dataQuestionnaireDetails.rowReorder.enable();
                    $table.removeClass("opacity-50");
                    isReordering = false;
                });
            }

            $table.on("row-reorder.dt", function (e, diff){
                if(isReordering){
                    return;
                }

                const rows = buildRows(diff);
                if(!rows.length){
                    return;
                }

                saveRowOrder(rows);
            });

            $(document).on('click', '.wa_actionCopyQuestionnaire', function(e){
                e.preventDefault();

                let questionnaireId = $(this).attr('questionnaire-id');
                let getQuestionnaireDescription = $(this).attr('questionnaire-description');
                $.ajax({
                    url: 'wa_copy_preview',
                    type: 'GET',

                    data: {
                        wa_questionnaire_id: questionnaireId,
                        _token: csrfToken
                    },

                    success:function(response){
                        let questionnaire = response.data;
                        Swal.fire({
                            title: '📝 Copy Questionnaire',
                            width: '600px',
                            customClass: {
                                popup: 'copy-questionnaire-popup',
                                title: 'copy-questionnaire-title',
                                confirmButton: 'copy-confirm-btn',
                                cancelButton: 'copy-cancel-btn'
                            },

                            html: `
                                <div class="text-start">

                                    <div class="wa_current-description-box">
                                        <label>
                                            <strong>Current Description</strong>
                                        </label>

                                        <div class="wa_description-preview">
                                            ${getQuestionnaireDescription}
                                        </div>
                                    </div>

                                    <div class="mt-3">
                                        <label for="wa_description" class="form-label">
                                            <strong>New Description</strong>
                                        </label>

                                        <textarea
                                            id="wa_description"
                                            class="form-control wa_copy-textarea"
                                            rows="3"
                                            placeholder="Enter new questionnaire description..."
                                        ></textarea>
                                    </div>

                                </div>
                            `,

                            showCancelButton: true,
                            confirmButtonText: '📋 Copy',
                            cancelButtonText: 'Cancel',
                            focusConfirm: false,

                            preConfirm:()=>{
                                let value = $('#wa_description').val().trim();
                                if(!value){
                                    Swal.showValidationMessage(
                                        'Description is required'
                                    );
                                    return false;
                                }

                                return value;
                            }
                        }).then(result=>{
                            if(result.isConfirmed){
                                WACopyQuestionnaire(
                                    questionnaire.id,
                                    result.value
                                );
                            }
                        });
                    }
                });
            });

            // //===============================================================================================
            // //===============================================================================================
            // //===============================================================================================
            // dataQuestionnaireDetails = $("#wa_tableQuestionnaireDetails").DataTable({
            //     processing: false,
            //     serverSide: true,
            //     responsive: true,
            //     rowId: 'id',
            //     rowReorder: {
            //         dataSrc: 'exam_no',
            //         selector: 'td.reorder',
            //         update: false
            //     },
            //     order: [[3, "asc"]],
            //     language: {
            //         info: "Showing _START_ to _END_ of _TOTAL_ Questionnaire Record",
            //         lengthMenu: "Show _MENU_ Questionnaire Record",
            //     },
            //     ajax: {
            //         url: "view_questionnaire_details",
            //         type: "GET",
            //         data: function(data){
            //             data.questionnaireId = questionnaireId;
            //             data.questionnaireRevision = questionnaireRevision;
            //         },
            //         dataSrc: function(json){
            //             let totalPoints = json.totalPoints;
            //             let passingScore = json.passingScore;

            //             $(".wa_questionnaireScoreDisplay")
            //                 .text(totalPoints + " / " + passingScore);

            //             if(totalPoints >= passingScore){
            //                 $("#wa_buttonCreateQuestionnaireDetails")
            //                     .addClass("d-none");
            //             }else{
            //                 $("#wa_buttonCreateQuestionnaireDetails")
            //                     .removeClass("d-none");
            //             }
            //             return json.data;
            //         }
            //     },
            //     columns: [
            //         { data: "action", orderable:false, searchable:false },
            //         { data:"status" },
            //         {data:"category_type",
            //             defaultContent:"N/A",
            //             render:function(data,type,row){

            //                 switch(Number(row.category_type)){
            //                     case 0:
            //                         return "CHOICES";
            //                     case 1:
            //                         return "TEXT";
            //                     case 2:
            //                         return "GRID";
            //                     default:
            //                         return "Unknown";
            //                 }
            //             }
            //         },
            //         { data:"exam_no", className:"reorder",
            //             render:function(data){
            //                 return '<span style="cursor:move;">' + data + '</span>';
            //             }
            //         },
            //         { data:"image"},
            //         { data:"description",
            //             createdCell:function(td){
            //                 $(td).css({
            //                     whiteSpace:"normal",
            //                     wordBreak:"break-word"
            //                 });
            //             }
            //         },
            //         { data:"question" },
            //         { data:"choices" },
            //         { data:"answer" },
            //         { data:"points" }
            //     ]
            // });

            // $('#wa_tableQuestionnaireDetails').on('row-reorder-changed', function(e, nodes){
            //     $(nodes).each(function(){
            //         $(this)
            //             .addClass('dt-rowReorder-moving')
            //             .delay(444)
            //             .queue(function(next){
            //                 $(this).removeClass('dt-rowReorder-moving');
            //                 next();
            //             });
            //     });
            // });

            // $('#wa_tableQuestionnaireDetails').on('row-reorder.dt', function (e, diff) {
            //     // Prevent multiple requests
            //     if (isReordering) {
            //         return;
            //     }

            //     // Ignore if nothing really changed
            //     diff = diff.filter(function (item) {
            //         return item.oldData != item.newData;
            //     });

            //     if (!diff.length) {
            //         return;
            //     }

            //     let rows = [];
            //     diff.forEach(function (item) {
            //         let row = dataQuestionnaireDetails.row(item.node);

            //         // Skip invalid rows
            //         if (!row.any()) {
            //             return;
            //         }

            //         let rowData = row.data();
            //         if (!rowData || typeof rowData.id === "undefined") {
            //             return;
            //         }

            //         rows.push({
            //             id: rowData.id,
            //             exam_no: item.newData,
            //             questionnaire_id: rowData.questionnaire_id
            //         });
            //     });

            //     if (!rows.length) {
            //         return;
            //     }

            //     isReordering = true;
            //     $.ajax({
            //         url: "reorder",
            //         type: "POST",
            //         data: {
            //             _token: $('meta[name="csrf-token"]').attr('content'),
            //             rows: rows
            //         },
            //         beforeSend: function () {
            //             // Prevent another reorder while request is running
            //             isReordering = true;

            //             // Disable drag
            //             dataQuestionnaireDetails.rowReorder.disable();

            //             // Optional: show processing
            //             $('#wa_tableQuestionnaireDetails').addClass('opacity-50');
            //         },
            //         success: function (response) {
            //             console.log(response);
            //         },
            //         error: function (xhr) {
            //             console.log(xhr.responseText);
            //         },
            //         complete: function () {
            //             // Reload latest data without resetting page
            //             dataQuestionnaireDetails.ajax.reload(null, false);

            //             // Enable dragging again
            //             dataQuestionnaireDetails.rowReorder.enable();

            //             isReordering = false;
            //         }
            //     });
            // });
            // //===============================================================================================
            // //===============================================================================================
            // //===============================================================================================

            $('#wa_buttonCreateQuestionnaireDetails').click(function (e) {
                e.preventDefault();
                questionnaireDetailsId = $('#wa_txtCreateUpdateQuestionnaireDetailsFkid').val();
                questionnaireDetailRevision = $('#wa_txtCreateUpdateQuestionnaireDetailsRevision').val();

                if(questionnaireDetailsId != '' && questionnaireDetailRevision != ''){
                    $('#wa_txtCreateUpdateQuestionnaireDetailsGetFkid').val(questionnaireDetailsId);
                    $('#wa_txtCreateUpdateQuestionnaireDetailsGetRevision').val(questionnaireDetailRevision);
                }else{
                    window.location.reload();
                }
            });

            $('.wa_btnViewAttachment').click(function (e) {
                e.preventDefault();

                let checkFile = $(this).closest('.input-group').find('input[type="file"]')[0];
                if(!checkFile || !checkFile.files){
                    let fileName = $('#wa_txteUploadImage').val()
                    console.log('fileName: ', fileName);
                    let url = `storage/app/public/questionnaire_attachment/${fileName}`;
                    window.open(url, '_blank');
                }else{
                    if(checkFile.files.length === 0){
                        alert('Please upload the attachment first.');
                    }else{
                        let attachment = checkFile.files[0];
                        let view = new FileReader();

                        view.onload = function (e) {
                            let newTab = window.open();
                            newTab.document.write(
                                '<iframe width="100%" height="100%" src="' + e.target.result + '"></iframe>'
                            );
                        };

                        view.readAsDataURL(attachment);
                    }
                }
            });

            $('#wa_slctQuestionnaireCategoryType').change(function (e) {
                e.preventDefault();
                let typeOfQuestion = $(this).val()

                $('#wa_singleMultipleAnswer').empty();
                $('#wa_identificationEssay').empty();
                $('#wa_multipleGrid').empty();

                html = ''
                switch (typeOfQuestion) {
                    case '0':
                        console.log('CHOICES');
                        html += '<input type="hidden" name="wa_answer[]" id="wa_choiceAnswerHidden" value="">';
                        html += '<div class="input-group-prepend w-25">'
                        html += '   <span class="input-group-text w-100"><strong>Question: &nbsp; </strong></span>'
                        html += '</div>'
                        html += '<textarea class="form-control" name="wa_questionnaire_question[]" id="wa_txtQuestionnaireQuestion" required></textarea>'
                        html += '<div class="col-md-12 mt-3" style="border-top: 1px solid">'
                        html += '   <div class="form-group row mt-2">'
                        html += '       <label class="col-md-8 col-form-label">'
                        html += '           Note: If a QUESTION is<br>'
                        html += '               &emsp;* 1 point, users may select only one answer.<br>'
                        html += '               &emsp;* more than 1 point, users may select multiple answers.'
                        html += '       </label>'
                        html += '       <div class="col-md-4 text-right mt-5">'
                        html += '           <button type="button" class="btn btn-dark btn-sm" id="wa_btnAddChoice">'
                        html += '               <i class="fa fa-plus"></i> Add Choice'
                        html += '           </button>'
                        html += '       </div>'
                        html += '       <div class="col-12 wa_divChoices mt-2">'
                        html += '           <div class="input-group input-group-md mb-3">'
                        html += '               <div class="input-group-prepend">'
                        html += '                   <span class="input-group-text">'
                        html += '                       <input type="checkbox" class="wa_chkAnswer" value="0" disabled>'
                        html += '                   </span>'
                        html += '               </div>'
                        html += '               <input type="text" class="form-control wa_changeChoices" name="wa_choices[]" placeholder="Option" required>'
                        html += '               <input type="text" class="form-control wa_txtAnswer" style="display:none;">'
                        html += '               <div class="input-group-append">'
                        html += '                   <button type="button" class="btn btn-danger wa_btnRemoveChoice">'
                        html += '                   <i class="fa fa-trash"></i>'
                        html += '                   </button>'
                        html += '               </div>'
                        html += '           </div>'
                        html += '       </div>'
                        html += '   </div>'
                        html += '</div>'

                        $('#wa_singleMultipleAnswer').append(html);
                    break;

                    case '1':
                        console.log('TEXT');
                        html += '<div class="input-group-prepend w-25">'
                        html += '   <span class="input-group-text w-100"><strong>Question: &nbsp; </strong></span>'
                        html += '</div>'
                        html += '<textarea class="form-control" name="wa_questionnaire_question[]" id="wa_txtQuestionnaireQuestion" required></textarea>'
                        html += '<div class="input-group mt-3 mb-3">'
                        html += '    <div class="input-group-prepend w-25">'
                        html += '        <span class="input-group-text w-100"><strong>Type of Question: &nbsp;</strong></span>'
                        html += '    </div>'
                        html += '    <select class="form-control" name="wa_question_type" id="wa_txtQuestionType" required>'
                        html += '        <option value="" selected disabled>-- Select Question Type --</option>'
                        html += '        <option value="Identification">Identification</option>'
                        html += '        <option value="Essay">Essay</option>'
                        html += '    </select>'
                        html += '</div>'
                        html += '<div class="col-md-12 mb-3">'
                        html += '   <input type="text" class="form-control d-none" name="wa_identification[]" id="wa_txtIdentification" placeholder="Answer for identification" style="text-transform: uppercase;" disabled>'
                        html += '</div>'

                        $('#wa_identificationEssay').append(html);
                    break;

                    case '2':
                        console.log('GRID');
                        html += '<input type="hidden" name="wa_questionnaire_question" id="wa_questionnaireQuestionHidden" value="">';
                        html += '<input type="hidden" name="wa_choices" id="wa_gridChoicesHidden" value="">';
                        html += '<input type="hidden" name="wa_answer" id="wa_gridAnswerHidden" value="">';
                        html += '<div class="input-group-prepend w-25">';
                        html += '   <span class="input-group-text w-100"><strong>Description: &nbsp;</strong></span>';
                        html += '</div>';
                        html += '<textarea class="form-control" name="wa_questionnaire_description" id="wa_txtQuestionnaireDescription" required></textarea>';
                        html += '<div class="col-12 mt-3" style="border-top: 1px solid">';
                        html += '    <div class="input-group input-group-md mt-3 mb-2">';
                        html += '        <div class="input-group-prepend w-25">';
                        html += '            <span class="input-group-text w-100">';
                        html += '                <strong>Question:</strong>';
                        html += '            </span>';
                        html += '        </div>';
                        html += '        <input type="text" class="form-control" id="wa_txtQuestion" placeholder="Question">';
                        html += '        <div class="input-group-append">';
                        html += '            <button type="button" class="btn btn-sm btn-dark" id="wa_btnAddQuestion" style="width:150px;">';
                        html += '               <i class="fa fa-plus"></i> Add Question';
                        html += '            </button>';
                        html += '        </div>';
                        html += '    </div>';
                        html += '    <div class="input-group input-group-md">';
                        html += '        <div class="input-group-prepend w-25">';
                        html += '            <span class="input-group-text w-100">';
                        html += '                <strong>Option:</strong>';
                        html += '            </span>';
                        html += '        </div>';
                        html += '        <input type="text" class="form-control" id="wa_txtOption" placeholder="Option">';
                        html += '        <div class="input-group-append">';
                        html += '            <button type="button" class="btn btn-sm btn-dark" id="wa_btnAddOption" style="width:150px;">';
                        html += '               <i class="fa fa-plus"></i> Add Option';
                        html += '            </button>';
                        html += '        </div>';
                        html += '    </div>';
                        html += '</div>';
                        html += '<div class="table-responsive mt-3">';
                        html += '  <table class="table table-bordered table-striped" id="wa_questionTable">';
                        html += '    <thead><tr><th>Question</th></tr></thead>';
                        html += '    <tbody></tbody>';
                        html += '  </table>';
                        html += '</div>';

                        $('#wa_multipleGrid').append(html);
                    break;

                    default:

                    break;
                }
            });

            // ===================================================================================================
            // ========================================== FOR CHOICES ============================================
            // ===================================================================================================
            $(document).on("click", "#wa_btnAddChoice", function (e) {
                e.preventDefault();

                if($("#wa_nmbrQuestionnairePoints").val() == ""){
                    alert("Please enter the points first!");
                    return
                }else{
                    html = '';
                    html += '<div class="input-group input-group-md mb-3">';
                    html += '   <div class="input-group-prepend">';
                    html += '       <span class="input-group-text">';
                    html += '           <input type="checkbox" class="wa_chkAnswer" value="0" disabled>';
                    html += '       </span>';
                    html += '   </div>';
                    html += '   <input type="text" class="form-control" name="wa_choices[]" placeholder="Option" required>';
                    html += '   <input type="hidden" class="wa_txtAnswer" value="">';
                    html += '   <div class="input-group-append">';
                    html += '       <button type="button" class="btn btn-danger wa_btnRemoveChoice">';
                    html += '           <i class="fa fa-trash"></i>';
                    html += '       </button>';
                    html += '   </div>';
                    html += '</div>';

                    $(".wa_divChoices").append(html);
                }
            });

            $(document).on("click", ".wa_btnRemoveChoice", function (e) {
                e.preventDefault();
                $(this).closest(".input-group").remove();
            });

            // function updateAnswers() {
            //     let answers = [];

            //     $(".wa_chkAnswer:checked").each(function (){
            //         answers.push($(this).closest(".input-group").find("input[name='wa_choices[]']").val());
            //     });

            //     $('#wa_choiceAnswerHidden').val(answers.join(" || "));
            // }

            function updateAnswers() {
                let answers = [];

                $(".wa_chkAnswer:checked").each(function () {
                    let answer = $(this)
                        .closest(".input-group")
                        .find("input[name='wa_choices[]']")
                        .val();

                    // Remove leading/trailing spaces
                    // and convert multiple spaces into one
                    answer = answer.trim().replace(/\s+/g, " ");

                    answers.push(answer);
                });

                $('#wa_choiceAnswerHidden').val(answers.join(" || "));
            }

            $(document).on("change", ".wa_chkAnswer", function () {
                if ($("#wa_nmbrQuestionnairePoints").val() == "1") {
                    $(".wa_chkAnswer").not(this).prop("checked", false);
                }

                updateAnswers();
            });

            $(document).on("input", "input[name='wa_choices[]']", function () {
                let $checkbox = $(this).closest(".input-group").find(".wa_chkAnswer");

                if($.trim($(this).val()) === ""){
                    $checkbox.prop("checked", false).prop("disabled", true);
                }else{
                    $checkbox.prop("disabled", false).prop("checked", false);
                }

                updateAnswers();
            });

            // $(document).on("change", ".wa_chkAnswer", function (e) {
            //     e.preventDefault();

            //     let groupContainer = $(this).closest(".wa_divChoices");
            //     let answers = [];

            //     groupContainer.find(".input-group").each(function () {
            //         let checkbox = $(this).find(".wa_chkAnswer");

            //         if (checkbox.is(":checked")) {
            //             let choiceText = $(this).find("input[name='wa_choices[]']").val();
            //             answers.push(choiceText);
            //         }
            //     });

            //     $('#wa_choiceAnswerHidden').val(answers.join(" || "));
            // });

            // ====================================================================================================
            // ============================================ FOR TEXT ==============================================
            // ====================================================================================================
            $(document).on('change', '#wa_txtQuestionType', function (e) {
                e.preventDefault();
                let questionTypeValue = $(this).val()

                if(questionTypeValue == 'Identification'){
                    $('#wa_txtIdentification').removeClass('d-none').prop({'disabled': false, 'required': true})
                }else{
                    $('#wa_txtIdentification').addClass('d-none').prop({'disabled': true, 'required': false})
                }
            });

            // ====================================================================================================
            // ============================================== GRID ================================================
            // ====================================================================================================
            // Add question
            $(document).on('click', '#wa_btnAddQuestion', function() {
                let question = $('#wa_txtQuestion').val().trim();
                if (!question) return alert("Please enter a question!");
                getQuestions.push(question);
                WARenderTable();
                $('#wa_txtQuestion').val('');
            });

            // Remove question
            $(document).on('click', '.wa_removeQuestion', function() {
                let index = $(this).data('index');
                getQuestions.splice(index, 1);
                getSelectedAnswers.splice(index, 1);
                WARenderTable();
            });

            // Add option
            $(document).on('click', '#wa_btnAddOption', function() {
                let optionBtn = $('#wa_txtOption').val().trim();
                if (!optionBtn) return alert("Please enter an option!");
                getOptions.push(optionBtn);
                WARenderTable();
                $('#wa_txtOption').val('');
            });

            // Remove option
            $(document).on('click', '.wa_removeOption', function() {
                let index = $(this).data('index');
                getOptions.splice(index, 1);
                WARenderTable();
            });

            // Handle radio click per row
            $(document).on('click', 'input[type=radio]', function() {
                let row = $(this).data('row');
                let column = $(this).data('column');

                $(`input[data-row=${row}]`).prop('checked', false);
                $(this).prop('checked', true);
                getSelectedAnswers[row] = column;

                $('#wa_gridAnswerHidden').val(JSON.stringify(getSelectedAnswers));
            });

            $("#wa_formCreateUpdateQuestionnaireDetails").submit(function(event){
                event.preventDefault();
                WACreateUpdateQuestionnaireDetails();
            });

            $(document).on('click', '.wa_actionUpdateQuestionnaireDetails',function(e){
                e.preventDefault();

                questionnaireDetailsId = $(this).attr('questionnaire_detail-id');
                questionnaireDetailRevision = $(this).attr('questionnaire_detail-revision');

                $('#wa_txtCreateUpdateQuestionnaireDetailsPkid').val(questionnaireDetailsId);
                $('#wa_txtCreateUpdateQuestionnaireDetailsRevision').val(questionnaireDetailRevision);

               WAGetQuestionnaireDetailsById(questionnaireDetailsId,questionnaireDetailRevision)
            });

            $('#wa_btnReUploadFile').click(function (e) {
                e.preventDefault();
                $('#wa_fileAttachment').removeClass('d-none')
                $('#wa_txtAttachment').addClass('d-none')
            });

            $(document).on('click', '.wa_actionChangeQuestionnaireDetailsStatus',function(e){
                e.preventDefault();

                questionnaireDetailsStatus = $(this).attr('status');
                questionnaireDetailsId     = $(this).attr('questionnaire_detail-id');

                $("#wa_txtChangeQuestionnaireDetailsStatusId").val(questionnaireDetailsId);
                $("#wa_txtChangeQuestionnaireDetailsStatus").val(questionnaireDetailsStatus);

                if(questionnaireDetailsStatus == 0){
                    $("#wa_lblChangeQuestionnaireDetailsStatusLabel").text('Are you sure to activate?');
                    $("#wa_h4ChangeQuestionnaireDetailsStatusTitle").html('<i class="fa fa-question-circle"></i> Activate Questionnaire Details');
                }else{
                    $("#wa_lblChangeQuestionnaireDetailsStatusLabel").text('Are you sure to deactivate?');
                    $("#wa_h4ChangeQuestionnaireDetailsStatusTitle").html('<i class="fa fa-question-circle"></i> Deactivate Questionnaire Details');
                }
            });

            $("#wa_formChangeQuestionnaireDetailsStatus").submit(function(event){
                event.preventDefault();
                WAChangeQuestionnaireDetailsStatus();
            });

            // ====================================================================================================
            // ====================================================================================================
            // ====================================================================================================
            dataTableExamTitle = $("#wa_tableExamTitle").DataTable({
                processing: false,
                serverSide: true,
                responsive: true,
                order: [[1, 'asc'], [2, "asc"]],
                language: {
                    info: "Showing _START_ to _END_ of _TOTAL_ User Record",
                    lengthMenu: "Show _MENU_ User Record",
                },
                ajax: {
                    url: "wa_view_exam_title",
                },
                columns: [
                    { data: "action", orderable: false, searchable: false },
                    {
                        data: "status",
                        defaultContent: "N/A",
                        name: "status",
                        orderable: true,
                        searchable: true,
                        createdCell: function (td) {
                            $(td).addClass('text-center');
                        },
                        render: function (data, type, row) {
                            if (data == 0) {
                                return '<span class="badge badge-success">Active</span>';
                            } else {
                                return '<span class="badge badge-danger">Inactive</span>';
                            }
                        }
                    },
                    { data: "exam_title" },
                ]
            });

            $("#wa_formCreateUpdateExamTitle").submit(function(event){
                event.preventDefault();
                WACreateUpdateExamTitle();
            });

            $(document).on('click', '.wa_actionCreateUpdateExamTitle',function(e){
                e.preventDefault();

                examTitleId = $(this).attr('exam-title-id');
                $('#wa_txtExamTitleId').val(examTitleId);

                WAGetExamTitleById(examTitleId);
            });

            $(document).on('click', '.wa_actionChangeExamTitleStatus',function(e){
                e.preventDefault();

                let examTitleStatus = $(this).attr('status');
                let examTitleId     = $(this).attr('exam-title-id');

                $("#wa_txtChangeExamTitleStatusId").val(examTitleId);
                $("#wa_txtChangeExamTitleStatus").val(examTitleStatus);

                if(examTitleStatus == 0){
                    $("#wa_lblChangeExamTitleStatusLabel").text('Are you sure to activate?');
                    $("#wa_h4ChangeExamTitleStatusTitle").html('<i class="fa fa-question-circle"></i> Activate Exam Title');
                }else{
                    $("#wa_lblChangeExamTitleStatusLabel").text('Are you sure to deactivate?');
                    $("#wa_h4ChangeExamTitleStatusTitle").html('<i class="fa fa-question-circle"></i> Deactivate Exam Title');
                }
            });

            $("#wa_formChangeExamTitleStatus").submit(function(event){
                event.preventDefault();
                WAChangeExamTitleStatus();
            });

        });
    </script>
@endsection
