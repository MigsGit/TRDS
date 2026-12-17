@php $layout = 'layouts.super_user_layout'; @endphp
@extends($layout)
@section('title', 'Start Exam')

@section('content_page')

<style>
    .disqualification-exam-scroll-container {
        max-height: 70vh;
        overflow-y: auto;
        padding-right: 10px;
    }

    .disqualification-exam-scroll-container::-webkit-scrollbar {
        width: 8px;
    }

    .disqualification-exam-scroll-container::-webkit-scrollbar-thumb {
        background: #888;
        border-radius: 5px;
    }

    .disqualification-exam-scroll-container::-webkit-scrollbar-thumb:hover {
        background: #555;
    }

    .class-disabled{
        pointer-events: none;
    }
</style>

<div class="content-wrapper">

    <!-- Header -->
    <section class="content-header">
        <div class="container-fluid">
            <h1 id="disqualificationExamTitleId" value="{{ $exam->id }}">{{ $exam->exam_title }}</h1>
            <p id="disqualificationExamInstructionId">{{ $exam->description }}</p>
            <p id="disqualificationExamInstructionId">{{ $exam->exam_instruction }}</p>
        </div>
    </section>

    <!-- Content -->
    <section class="content">
        <div class="container-fluid">
            <div id="disqualificationStepOne">
                <input type="hidden" name="get_questionnaire_id" id="disqualificationGetQuestionnaireId">
                <div class="container-fluid">
                    <div class="card">
                        <div class="card-body">
                            <!-- Row 1: Control No. | Date Hired + Training Venue -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Disqualification Control No.: </label>
                                        <select class="form-control select2bs5 disqualification-get-training_request-ctrl_no" name="exam_disqualification_control_no" id="disqualificationSlctExamTrainingRequestCtrlNo" required></select>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">Date Hired: </label>
                                                    <input type="date" class="form-control" name="exam_training_request_date_hired" id="disqualificationTxtExamTrainingRequestDateHired" required readonly>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="font-weight-bold">Training Venue: </label>
                                                <select class="form-control select2bs5" name="exam_training_venue" id="disqualificationSlctExamTrainingVenue" required></select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Row 2: Employee No. | Date Examination -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Employee No.: </label>
                                        <select class="form-control select2bs5 disqualification-get-training_request-employee_no" name="exam_training_request_employee_no" id="disqualificationSlctExamTrainingRequestEmployeeNo" required></select>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Date Examination: </label>
                                        <div class="input-group">
                                            <input type="date" class="form-control" name="exam_training_request_date_examination" id="disqualificationExamTrainingRequestDateExamination" value="{{ date('Y-m-d') }}"  required readonly>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Row 3: Name | Examination Take -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Name: </label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" name="exam_training_request_name" id="disqualificationTxtExamTrainingRequestName" required readonly>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Examination Take: </label>
                                            <input type="number" class="form-control" name="exam_training_request_examination_take" id="disqualificationTxtExamTrainingRequestExaminationTake" required readonly>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-dark" id="disqualificationBtnNext">
                            <i class="fas fa-arrow-right"></i> Next
                        </button>
                    </div>
                </div>
            </div>

            <div class="d-none" id="disqualificationStepTwo">
                <form method="POST" id="disqualificationFormExamSubmission">
                    @csrf
                    <div class="disqualification-exam-scroll-container">
                        <input type="hidden" class="w-100" name="examination_user_info" id="disqualificationTxtExaminationUserInfo" readonly>
                        <input type="hidden" class="w-100" name="employee_examination_result" id="disqualificationTxtEmployeeExaminationResult" placeholder="EXAM RESULT PER EMPLOYEE" readonly>
                        <input type="hidden" class="w-100" name="examination_questionnaire" id="disqualificationTxtExaminationQuestionnaire">
                        <input type="hidden" class="w-100" name="examination_questionnaire_details" id="disqualificationTxtExaminationQuestionnaireDetails">

                        @forelse($questions as $question)
                            @php
                                $items = json_decode($question->answer_choices_question, true);
                            @endphp

                            <div class="card disqualificationExamCheckingCard mb-3">
                                <div class="card-body">
                                    <!-- QUESTION HEADER -->
                                    <div class="d-flex justify-content-between align-items-start">
                                        <strong>
                                            {{ $question->exam_no }}.
                                            @if($question->category_type == 2)
                                                {{ $question['description'] ?? '' }}
                                            @else
                                                {{ $items[0]['question'] ?? '' }}
                                            @endif
                                        </strong>

                                        <span class="text-muted">
                                            {{ $question->points }} {{ $question->points == 1 ? 'pt' : 'pts' }}
                                        </span>
                                    </div>

                                    <!-- IMAGE -->
                                    @if($question->image)
                                        <div class="text-center mb-2">
                                            <img
                                                src="{{ asset('storage/app/public/disqualification_questionnaire_attachment/' . $question->image) }}"
                                                style="max-width:200px; cursor:pointer;"
                                                data-toggle="modal"
                                                data-target="#disqualificationImageModal"
                                                class="disqualificationPreviewImage"
                                            >
                                        </div>
                                    @endif

                                    <!-- QUESTION TYPES -->
                                    @switch($question->category_type)
                                        @case(0)
                                            <!-- MULTIPLE CHOICE -->
                                            @foreach($items as $item)
                                                @foreach($item['choices'] as $choice)
                                                    <div class="form-check">
                                                        @if($question->points > 1)
                                                            <input class="form-check-input"
                                                                type="checkbox"
                                                                name="answers[{{ $question->id }}][]"
                                                                value="{{ $choice }}">
                                                        @else
                                                            <input class="form-check-input"
                                                                type="radio"
                                                                name="answers[{{ $question->id }}]"
                                                                value="{{ $choice }}">
                                                        @endif
                                                        <label class="form-check-label">{{ $choice }}</label>
                                                    </div>
                                                @endforeach
                                            @endforeach
                                        @break

                                        @case(1)
                                            <!-- IDENTIFICATION / ESSAY -->
                                            @foreach($items as $item)
                                                @if(empty($item['choices']) && $question->type == 'Identification')
                                                    <input type="text"
                                                        name="answers[{{ $question->id }}]"
                                                        class="form-control"
                                                        placeholder="Enter your answer">
                                                @endif

                                                @if($question->type == 'Essay')
                                                    <textarea name="answers[{{ $question->id }}]"
                                                        class="form-control"
                                                        rows="4"
                                                        placeholder="Write your answer here..."></textarea>
                                                @endif
                                            @endforeach
                                        @break

                                        @case(2)
                                            <!-- GRID / TABLE TYPE -->
                                            <div class="table-responsive">
                                                <table class="table table-bordered text-center">
                                                    <thead>
                                                        <tr>
                                                            <th>Process</th>
                                                            @foreach($items[0]['choices'] as $col)
                                                                <th>{{ $col }}</th>
                                                            @endforeach
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($items as $rowIndex => $row)
                                                            <tr>
                                                                <td class="text-start">{{ $row['question'] }}</td>
                                                                @foreach($row['choices'] as $choice)
                                                                    <td>
                                                                        <input type="radio"
                                                                            name="answers[{{ $question->id }}][{{ $rowIndex }}]"
                                                                            value="{{ $choice }}">
                                                                    </td>
                                                                @endforeach
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @break
                                    @endswitch
                                </div>
                            </div>
                        @empty
                            <div class="alert alert-warning">No questions available.</div>
                        @endforelse
                    </div>

                    <div class="mt-3 d-flex justify-content-between">
                        <button type="button" id="disqualificationBtnPrev" class="btn btn-secondary">Previous</button>
                        {{-- <button type="submit" id="disqualificationBtnSubmitExam" class="btn btn-success">Submit Exam</button> --}}
                        @if($questions->count() > 0)
                            <button type="submit" id="disqualificationBtnSubmitExam" class="btn btn-success">
                                Submit Exam
                            </button>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal -->
        <div class="modal fade" id="disqualificationImageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <div class="modal-body text-center">
                        <img src="" id="disqualificationModalImage" style="width: 100%; max-height: 80vh; object-fit: contain;">
                    </div>
                </div>
            </div>
        </div>

    </section>
</div>
@endsection


@section('js_content')
    <script type="text/javascript">
        const path = window.location.pathname;
        const parts = path.split('/').filter(Boolean);
        const linkIdRevision = parts.slice(-2);

        $(document).ready(function () {
            console.log('linkIdRevision', linkIdRevision);
            $('#disqualificationGetQuestionnaireId').val(linkIdRevision[0]);
            $('.select2bs5').select2({ theme: 'bootstrap-5' });

            DisqualificationGetExamTrainingRequestControlNo($('.disqualification-get-training_request-ctrl_no'));
            DisqualificationGetExamTrainingVenues($('#disqualificationSlctExamTrainingVenue'));

            $('#disqualificationSlctExamTrainingRequestCtrlNo').change(function (e) {
                e.preventDefault();
                const selectedControlNo = $(this).val();

                $('#disqualificationSlctExamTrainingRequestEmployeeNo').prop('disabled', false);
                DisqualificationGetExamTrainingRequestEmployeeNo($('.disqualification-get-training_request-employee_no'), selectedControlNo);
            });

            $('#disqualificationSlctExamTrainingRequestEmployeeNo').change(function (e) {
                e.preventDefault();
                let getexamTitleId = $('#disqualificationExamTitleId').attr('value');
                let getData = $(this).val()
                let getControlNo = $('#disqualificationSlctExamTrainingRequestCtrlNo').val()

                DisqualificationResetExamTrainingVenue();
                DisqualificationGetExamTrainingRequestEmployeeInfo(getData, getControlNo);
                DisqualificationCountExamTrainingRequestExaminationTake(getData, getControlNo, getexamTitleId);
            });

            $('#disqualificationBtnNext').click(function (e) {
                e.preventDefault();
                console.log('Ctrl. No.: ', $('#disqualificationSlctExamTrainingRequestCtrlNo').val());
                console.log('Employee No.: ', $('#disqualificationSlctExamTrainingRequestEmployeeNo').val());
                console.log('Name: ', $('#disqualificationTxtExamTrainingRequestName').val());
                console.log('Date Hired: ', $('#disqualificationTxtExamTrainingRequestDateHired').val());
                console.log('Date Examination: ', $('#disqualificationExamTrainingRequestDateExamination').val());
                console.log('Examination Taken: ', $('#disqualificationTxtExamTrainingRequestExaminationTake').val());

                if($('#disqualificationSlctExamTrainingRequestCtrlNo').val() == null){
                    alert('Please select a Control No.');
                }else if($('#disqualificationSlctExamTrainingRequestEmployeeNo').val() == null){
                    alert('Please select an Employee No.');
                }else if($('#disqualificationTxtExamTrainingRequestName').val() == ''){
                    alert('Please enter a Name.');
                }else if($('#disqualificationTxtExamTrainingRequestDateHired').val() == ''){
                    alert('Please enter a Date Hired.');
                }else if(!$('#disqualificationSlctExamTrainingVenue').val()){
                    alert('Please select a Training Venue.');
                }else if($('#disqualificationExamTrainingRequestDateExamination').val() == ''){
                    alert('Please enter a Date Examination.');
                }else{
                    let $examinationEmployeeInfo = {
                        disqualification_control_no: $('#disqualificationSlctExamTrainingRequestCtrlNo').val(),
                        employee_no: $('#disqualificationSlctExamTrainingRequestEmployeeNo').val(),
                        employee_name: $('#disqualificationTxtExamTrainingRequestName').val(),
                        date_hired: $('#disqualificationTxtExamTrainingRequestDateHired').val(),
                        training_venue: $('#disqualificationSlctExamTrainingVenue').val(),
                        date_examination: $('#disqualificationExamTrainingRequestDateExamination').val(),
                    };

                    console.log($examinationEmployeeInfo);
                    $('#disqualificationTxtExaminationUserInfo').val(JSON.stringify($examinationEmployeeInfo));
                    $('#disqualificationStepOne').addClass('d-none');
                    $('#disqualificationStepTwo').removeClass('d-none');

                    console.log('linkIdRevision: ', linkIdRevision);

                    DisqualificationLinkForIdAndRevision(linkIdRevision);
                }
            });

            $('#disqualificationBtnPrev').click(function (e) {
                e.preventDefault();
                $('#disqualificationStepTwo').addClass('d-none');
                $('#disqualificationStepOne').removeClass('d-none');
            });

            $(document).on('click', '.disqualificationPreviewImage', function() {
                $('#disqualificationModalImage').attr('src', $(this).attr('src'));
            });

            $('#disqualificationFormExamSubmission').submit(function (e) {
                e.preventDefault();

                let valid = true;

                $('.disqualificationExamCheckingCard').removeClass('border border-danger');
                $('.disqualificationExamCheckingCard').each(function () {
                    let card = $(this);
                    let answered = true;

                    // Check radio groups
                    let radioNames = [];

                    card.find('input[type="radio"]').each(function () {
                        let name = $(this).attr('name');
                        if (!radioNames.includes(name)) {
                            radioNames.push(name);
                        }
                    });

                    for (let i = 0; i < radioNames.length; i++) {
                        if (card.find('input[name="' + radioNames[i] + '"]:checked').length === 0) {
                            answered = false;
                            break;
                        }
                    }

                    // Check checkbox
                    if (answered &&
                        card.find('input[type="checkbox"]').length > 0 &&
                        card.find('input[type="checkbox"]:checked').length === 0) {
                        answered = false;
                    }

                    // Check text
                    if (answered) {
                        card.find('input[type="text"]').each(function () {
                            if ($(this).val().trim() === '') {
                                answered = false;
                                return false;
                            }
                        });
                    }

                    // Check textarea
                    if (answered) {
                        card.find('textarea').each(function () {
                            if ($(this).val().trim() === '') {
                                answered = false;
                                return false;
                            }
                        });
                    }

                    if (!answered) {
                        valid = false;
                        card.addClass('border border-danger');
                    }

                });

                if (!valid) {
                    $('html, body').animate({
                        scrollTop: $('.border-danger').first().offset().top - 100
                    }, 500);

                    Swal.fire({
                        icon: 'warning',
                        title: 'Incomplete Exam',
                        text: 'Please answer all questions before submitting.'
                    });

                    return;
                }

                DisqualificationExamSubmission();
            });
        });
    </script>
@endsection
