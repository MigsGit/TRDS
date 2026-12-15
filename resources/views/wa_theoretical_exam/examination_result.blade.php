@php $layout = 'layouts.super_user_layout'; @endphp
@extends($layout)
@section('title', 'Start Exam')

@section('content_page')

    <style>
        table.table thead th{
            text-align: center;
            vertical-align: middle;
        }
        table.table tbody td{
            vertical-align: middle;
        }
        .wa_exam-scroll-container {
            max-height: 80vh;
            overflow-y: auto;
            padding-right: 10px;
        }

        .wa_exam-scroll-container::-webkit-scrollbar {
            width: 8px;
        }

        .wa_exam-scroll-container::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 5px;
        }

        .wa_exam-scroll-container::-webkit-scrollbar-thumb:hover {
            background: #555;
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
                                <h3 class="card-title" style="margin-top: 8px;"><strong>Exam Result</strong></h3>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive" style="max-height: 80vh; overflow-y: auto;">
                                    <table id="wa_tableExamResult" class="table table-bordered table-hover w-100">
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
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <!-- Exam Result Modal Start -->
    <div class="modal fade" id="wa_modalExamResult" tabindex="-1" role="dialog" data-keyboard="false" data-backdrop="static">
        <div class="modal-dialog modal-xl-custom modal-dialog-centered" role="document">
            <div class="modal-content shadow">

                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title">
                        <i class="fa fa-question-circle"></i> Exam Result
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>

                <div class="modal-body">
                    <ul class="nav nav-tabs" id="wa_examTabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active wa_tab-filter" data-status="0" data-questionnaire_id="" data-questionnaire_revision="" href="#">
                                For Review
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link wa_tab-filter" data-status="1" data-questionnaire_id="" data-questionnaire_revision="" href="#">
                                Completed
                            </a>
                        </li>
                    </ul>

                    <div class="mt-3">
                        <div class="table-responsive" style="max-height: 80vh; overflow-y: auto;">
                            <table class="table table-bordered table-striped w-100" id="wa_tableExamResultDetails">
                                <thead>
                                    <tr>
                                        <th>Action</th>
                                        <th>Exam Take #wa_</th>
                                        <th>Date of Exam Take</th>
                                        <th>Employee Number</th>
                                        <th>Name</th>
                                        <th>Score</th>
                                        <th>Total Points</th>
                                        <th>Percentage</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div><!-- Exam Result Modal End -->

    <!-- Exam Result Modal Start -->
    <div class="modal fade" id="wa_modalEmployeeExamResult" tabindex="-1" role="dialog" data-keyboard="false" data-backdrop="static">
        <div class="modal-dialog modal-xl-custom modal-dialog-centered" role="document">
            <div class="modal-content shadow">

                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title">
                        <i class="fa fa-question-circle"></i> Exam Result
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>

                <div class="modal-body">
                    <div class="container-fluid">
                        <div id="wa_stepOne">
                            <div class="container-fluid">
                                <div class="card">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                {{-- <div class="form-group">
                                                    <label class="font-weight-bold">Training Request Ctrl No.: </label>
                                                    <input type="text" class="form-control" name="wa_exam_training_request_ctrl_no" id="wa_txtExamTrainingRequestCtrlNo" required>
                                                </div> --}}

                                                <div class="form-group">
                                                    <label class="font-weight-bold">Employee No.: </label>
                                                    <input type="text" class="form-control" name="wa_exam_training_request_employee_no" id="wa_txtExamTrainingRequestEmployeeNo" required disabled>
                                                </div>

                                                <div class="form-group">
                                                    <label class="font-weight-bold">Name: </label>
                                                    <div class="input-group">
                                                        <input type="text" class="form-control" name="wa_exam_training_request_name" id="wa_txtExamTrainingRequestName" required readonly>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Right Column -->
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label class="font-weight-bold">Date Hired: </label>
                                                    <input type="text" class="form-control" name="wa_exam_training_request_date_hired" id="wa_txtExamTrainingRequestDateHired" required readonly>
                                                </div>

                                                <div class="form-group">
                                                    <label class="font-weight-bold">Date Examination: </label>
                                                    <div class="input-group">
                                                        <input type="text" class="form-control" name="wa_exam_training_request_date_examination" id="wa_txtExamTrainingRequestDateExamination" required readonly>
                                                    </div>
                                                </div>

                                                <div class="form-group">
                                                    <label class="font-weight-bold">Examination Take: </label>
                                                    <input type="text" class="form-control" name="wa_exam_training_request_examination_take" id="wa_txtExamTrainingRequestExaminationTake" required readonly>
                                                </div>
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-dark w-100" id="wa_btnNext">
                                            <i class="fas fa-arrow-right"></i> Next
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-none" id="wa_stepTwo">
                            <div class="wa_exam-scroll-container">
                                <input type="text" class="w-100" name="wa_exam_result_details_id" id="wa_examResultDetailsId" readonly>
                            </div>

                            <div class="mt-3 d-flex justify-content-between">
                                <button type="button" id="wa_btnPrev" class="btn btn-secondary">Previous</button>
                                {{-- <button type="submit" class="btn btn-success">Submit Exam</button> --}}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div><!-- Exam Result Modal End -->


    <!-- Modal -->
    <div class="modal fade" id="wa_imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-body text-center">
                    <img src="" id="wa_modalImage" style="width: 100%; max-height: 80vh; object-fit: contain;">
                </div>
            </div>
        </div>
    </div>

    <!-- Change Examination Date Modal -->
    <div class="modal fade"id="wa_modalChangeExaminationDate" tabindex="-1" role="dialog" aria-labelledby="wa_changeExaminationDateLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog modal-dialog-centered modal-md" role="document">
            <div class="modal-content shadow">

                <!-- Modal Header -->
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title" id="wa_changeExaminationDateLabel">
                        <i class="fa fa-calendar-alt mr-2"></i>
                        Change Examination Date
                    </h5>

                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form method="post" id="wa_formChangeExaminationDate" enctype="multipart/form-data">
                    @csrf
                    <!-- Modal Body -->
                    <div class="modal-body">
                        <input type="hidden" name="wa_examination_result_detail_id" id="wa_txtExaminationResultDetailId">

                        <div class="form-group">
                            <label for="lblExaminationDate" class="font-weight-bold">
                                Examination Date
                            </label>

                            <input type="date"
                                class="form-control"
                                id="wa_examinationDate"
                                name="wa_examination_date"
                                placeholder="Enter Examination Date"
                                autocomplete="off"
                                required>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="modal-footer bg-light justify-content-between">
                        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">
                            Close
                        </button>
                        <button type="submit" id="wa_btnExaminationDate" class="btn btn-dark px-4">
                            <i id="wa_iBtnExaminationDateIcon" class="fa fa-check mr-1"></i>
                            Save Date
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Change Exam Result Status Modal End -->
    <div class="modal fade" id="wa_modalChangeExamResultStatus">
        <div class="modal-dialog">
            <div class="modal-content modal-md">
                <div class="modal-header">
                    <h4 class="modal-title" id="wa_h4ChangeExamResultStatusTitle"></h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="post" id="wa_formChangeExamResultStatus">
                    @csrf
                    <div class="modal-body">
                    <label id="wa_lblChangeExamResultStatusLabel"></label>
                    <input type="hidden" name="wa_exam_result_details_id" id="wa_txtChangeExamResultStatusId" placeholder="Exam Result Details Id">
                    <input type="hidden" name="wa_status" id="wa_txtChangeExamResultStatus" placeholder="Status">
                    </div>
                    <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-default" data-dismiss="modal">No</button>
                    <button type="submit" id="wa_btnChangeExamResultStatus" class="btn btn-dark"><i id="wa_iBtnChangeExamResultStatusIcon" class="fa fa-check"></i> Yes</button>
                    </div>
                </form>
            </div>
        </div>
    </div><!-- Change Exam Result Status Modal End -->
@endsection


@section('js_content')
    <script type="text/javascript">
        let examResultTable;
        let examResultTableDetails;
        let examResultId;
        let examResultDetailsId;
        let filters = {examStatus: 0, questionnaireId: '', questionnaireRevision: ''};

        $(document).ready(function () {
            $('.select2bs5').select2({ theme: 'bootstrap-5' });

            examResultTable = $("#wa_tableExamResult").DataTable({
                "processing" : false,
                "serverSide" : true,
                "responsive": true,
                "order": [[4, "asc"]],
                "language": {
                    "info": "Showing _START_ to _END_ of _TOTAL_ Exam Result",
                    "lengthMenu": "Show _MENU_ Exam Result",
                },
                "ajax" : {
                    url: "wa_view_exam_result",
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
                columnDefs: [
                    {
                        targets: 0, // Action column
                        className: 'text-nowrap'
                    }
                ]
            });

            $(document).on('click', '.wa_actionQuestionnaireDetailsForExamResult', function() {
                filters.questionnaireId = $(this).attr('questionnaire-id');
                filters.questionnaireRevision = $(this).attr('questionnaire-revision');
                filters.examStatus = 0;

                $('.wa_tab-filter').removeClass('active');
                $('.wa_tab-filter[data-status="0"]').addClass('active');

                $('#wa_modalExamResult').modal('show');

                examResultTableDetails.ajax.reload();
            });

            examResultTableDetails = $('#wa_tableExamResultDetails').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: 'wa_view_exam_result_details',
                    data: function (param) {
                        param.examStatus = filters.examStatus;
                        param.questionnaireId = filters.questionnaireId;
                        param.questionnaireRevision = filters.questionnaireRevision;
                    }
                },
                columns: [
                    { data: 'action' },
                    { data: 'exam_taken' },
                    { data: 'date_examination' },
                    { data: 'employee_no'   },
                    { data: 'employee_name' },
                    {
                        data: null,
                        render: function(data, type, row) {
                            const score = Number(row.score) || 0;
                            const essayScore = Number(row.identification_essay_score) || 0;

                            return score + essayScore;
                        }
                    },
                    { data: 'remark' },
                    { data: 'rating' }
                ]
            });

            $('.wa_tab-filter').on('click', function (e) {
                e.preventDefault();

                $('.wa_tab-filter').removeClass('active');
                $(this).addClass('active');

                filters.examStatus = $(this).data('status');

                examResultTableDetails.ajax.reload(null, false);
            });

            $(document).on('click', '.wa_actionEmployeeExamResult', function() {
                examResultDetailsId = $(this).attr('exam_result_details-id');
                $('#wa_examResultDetailsId').val(examResultDetailsId);

                WAGetEmployeeExamResultById(examResultDetailsId);
            });

            $('#wa_btnNext').click(function (e) {
                e.preventDefault();
                $('#wa_stepOne').addClass('d-none');
                $('#wa_stepTwo').removeClass('d-none');

            });

            $('#wa_btnPrev').click(function (e) {
                e.preventDefault();
                $('#wa_stepTwo').addClass('d-none');
                $('#wa_stepOne').removeClass('d-none');
            });

            $(document).on('click', '.wa_previewImage', function() {
                $('#wa_modalImage').attr('src', $(this).attr('src'));
            });

            $(document).on('submit', '#wa_formUpdateScoreForIdentificationEssay', function(event){
                event.preventDefault();
                WAUpdateExamScoreForEmployee();
            });

            $(document).on('click', '.wa_actionChangeExaminationDate',function(e){
                e.preventDefault();

                examResultDetailsId = $(this).attr('examinationResultDetails-id');
                let examinationDate = $(this).attr('examinationResultDetails-examination_date');
                $("#wa_txtExaminationResultDetailId").val(examResultDetailsId);
                $("#wa_examinationDate").val(examinationDate);
            });

            $("#wa_formChangeExaminationDate").submit(function(event){
                event.preventDefault();
                WAUpdateExaminationDate();
            });

            $(document).on('click', '.wa_actionChangeExamResultStatus',function(e){
                e.preventDefault();

                let examResultDetailsStatus = $(this).attr('status');
                examResultDetailsId     = $(this).attr('examinationResultDetails-id');

                $("#wa_txtChangeExamResultStatusId").val(examResultDetailsId);
                $("#wa_txtChangeExamResultStatus").val(examResultDetailsStatus);

                if(examResultDetailsStatus == 0){
                    $("#wa_lblChangeExamResultStatusLabel").text('Are you sure to activate?');
                    $("#wa_h4ChangeExamResultStatusTitle").html('<i class="fa fa-question-circle"></i> Activate Exam Result Details');
                }else{
                    $("#wa_lblChangeExamResultStatusLabel").text('Are you sure to delete?');
                    $("#wa_h4ChangeExamResultStatusTitle").html('<i class="fa fa-question-circle"></i> Delete Exam Result Details');
                }
            });


            $("#wa_formChangeExamResultStatus").submit(function(event){
                event.preventDefault();
                WAChangeExaminationResultStatus();
            });
        });
    </script>
@endsection
