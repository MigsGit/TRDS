@php $layout = 'layouts.super_user_layout'; @endphp
@extends($layout)
@section('title', 'Start Exam')

@section('content_page')

<style>
    .wa_exam-scroll-container {
        max-height: 70vh;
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

    .wa_class-disabled{
        pointer-events: none;
    }
</style>

<div class="content-wrapper">

    <!-- Header -->
    <section class="content-header">
        <div class="container-fluid">
            <h1 id="wa_examTitleId" value="{{ $exam->id }}">{{ $exam->exam_title }}</h1>
            <p id="wa_examInstructionId">{{ $exam->description }}</p>
            <p id="wa_examInstructionId">{{ $exam->exam_instruction }}</p>
        </div>
    </section>

    <!-- Content -->
    <section class="content">
        <div class="container-fluid">
            <div id="wa_stepOne">
                <input type="hidden" name="wa_get_questionnaire_id" id="wa_getQuestionnaireId">
                <div class="container-fluid">
                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    {{-- <div class="form-group">
                                        <label class="font-weight-bold">Training Request Ctrl No.: </label>
                                        <select class="form-control select2bs5 wa_get-training_request-ctrl_no" name="wa_exam_training_request_ctrl_no" id="wa_slctExamTrainingRequestCtrlNo" required></select>
                                    </div> --}}

                                    <div class="form-group">
                                        <label class="font-weight-bold">Employee No.: </label>
                                        <select class="form-control select2bs5 wa_get-training_request-employee_no" name="wa_exam_training_request_employee_no" id="wa_slctExamTrainingRequestEmployeeNo" required></select>
                                    </div>

                                    <div class="form-group">
                                        <label class="font-weight-bold">Name: </label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" name="wa_exam_training_request_name" id="wa_txtExamTrainingRequestName" required readonly>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="font-weight-bold">Immediate Superior: </label>
                                        <select class="form-control select2bs5 wa_concerned_personnel" name="wa_concerned_personnel[]" id="wa_slctConcernedPersonnel" multiple="multiple" required></select>
                                    </div>
                                </div>

                                <!-- Right Column -->
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Date Hired: </label>
                                            <input type="date" class="form-control" name="wa_exam_training_request_date_hired" id="wa_txtExamTrainingRequestDateHired" required readonly>
                                    </div>

                                    <div class="form-group">
                                        <label class="font-weight-bold">Date Examination: </label>
                                        <div class="input-group">
                                            <input type="date" class="form-control" name="wa_exam_training_request_date_examination" id="wa_examTrainingRequestDateExamination" value="{{ date('Y-m-d') }}"  required readonly>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="font-weight-bold">Examination Take: </label>
                                            <input type="number" class="form-control" name="wa_exam_training_request_examination_take" id="wa_txtExamTrainingRequestExaminationTake" required readonly>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-dark" id="wa_btnNext">
                            <i class="fas fa-arrow-right"></i> Next
                        </button>
                    </div>
                </div>
            </div>

            <div class="d-none" id="wa_stepTwo">
                <form method="POST" id="wa_formExamSubmission">
                    @csrf
                    <div class="wa_exam-scroll-container">
                        <input type="hidden" class="w-100" name="wa_examination_user_info" id="wa_txtExaminationUserInfo" readonly>
                        <input type="hidden" class="w-100" name="wa_employee_examination_result" id="wa_txtEmployeeExaminationResult" placeholder="EXAM RESULT PER EMPLOYEE" readonly>
                        <input type="hidden" class="w-100" name="wa_examination_questionnaire" id="wa_txtExaminationQuestionnaire">
                        <input type="hidden" class="w-100" name="wa_examination_questionnaire_details" id="wa_txtExaminationQuestionnaireDetails">

                        @forelse($questions as $question)
                            @php
                                $items = json_decode($question->answer_choices_question, true);
                            @endphp

                            <div class="card wa_examCheckingCard mb-3">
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
                                                src="{{ asset('storage/app/public/wa_questionnaire_attachment/' . $question->image) }}"
                                                style="max-width:200px; cursor:pointer;"
                                                data-toggle="modal"
                                                data-target="#wa_imageModal"
                                                class="wa_previewImage"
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
                                                                name="wa_answers[{{ $question->id }}][]"
                                                                value="{{ $choice }}">
                                                        @else
                                                            <input class="form-check-input"
                                                                type="radio"
                                                                name="wa_answers[{{ $question->id }}]"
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
                                                        name="wa_answers[{{ $question->id }}]"
                                                        class="form-control"
                                                        placeholder="Enter your answer">
                                                @endif

                                                @if($question->type == 'Essay')
                                                    <textarea name="wa_answers[{{ $question->id }}]"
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
                                                                            name="wa_answers[{{ $question->id }}][{{ $rowIndex }}]"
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
                        <button type="button" id="wa_btnPrev" class="btn btn-secondary">Previous</button>
                        {{-- <button type="submit" id="wa_btnSubmitExam" class="btn btn-success">Submit Exam</button> --}}
                        @if($questions->count() > 0)
                            <button type="submit" id="wa_btnSubmitExam" class="btn btn-success">
                                Submit Exam
                            </button>
                        @endif
                    </div>
                </form>
            </div>
        </div>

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
            $('#wa_getQuestionnaireId').val(linkIdRevision[0]);
            $('.select2bs5').not('.wa_concerned_personnel').select2({ theme: 'bootstrap-5' });

            $('#wa_slctConcernedPersonnel').select2({
                theme: 'bootstrap-5',
                placeholder: 'Type the name of the immediate superior',
                multiple: true,
                closeOnSelect: false,
                width: '100%',
                minimumInputLength: 2,
                ajax: {
                    url: "{{ route('search_wa_superior') }}",
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return { q: params.term };
                    }
                }
            });

            WAGetExamTrainingRequestEmployeeNo($('.wa_get-training_request-employee_no'));

            $('#wa_slctExamTrainingRequestEmployeeNo').change(function (e) {
                e.preventDefault();
                const getexamTitleId = $('#wa_examTitleId').attr('value');
                const getData = $(this).val();
                const selected = $(this).find('option:selected');

                $('#wa_txtExamTrainingRequestName').val(selected.attr('data-name'));
                // input type="date" only accepts YYYY-MM-DD
                $('#wa_txtExamTrainingRequestDateHired').val(String(selected.attr('data-date-hired') || '').substring(0, 10));
                WACountExamTrainingRequestExaminationTake(getData, getexamTitleId);

                // Auto-fill Immediate Superior if the employee already has a w_a_exam_results record
                const $superior = $('#wa_slctConcernedPersonnel');
                $superior.empty().trigger('change');
                $.getJSON("{{ route('get_wa_saved_superior') }}", { employee_no: getData }, function (saved) {
                    saved.forEach(function (s) {
                        $superior.append(new Option(s.text, s.id, true, true));
                    });
                    $superior.trigger('change');
                });
            });

            $('#wa_btnNext').click(function (e) {
                e.preventDefault();
                // console.log('Ctrl. No.: ', $('#wa_slctExamTrainingRequestCtrlNo').val());
                console.log('Employee No.: ', $('#wa_slctExamTrainingRequestEmployeeNo').val());
                console.log('Name: ', $('#wa_txtExamTrainingRequestName').val());
                console.log('Date Hired: ', $('#wa_txtExamTrainingRequestDateHired').val());
                console.log('Date Examination: ', $('#wa_examTrainingRequestDateExamination').val());
                console.log('Examination Taken: ', $('#wa_txtExamTrainingRequestExaminationTake').val());

                // if($('#wa_slctExamTrainingRequestCtrlNo').val() == null){
                //     alert('Please select a Control No.');
                // }else 
                
                if($('#wa_slctExamTrainingRequestEmployeeNo').val() == null){
                    alert('Please select an Employee No.');
                }else if($('#wa_txtExamTrainingRequestName').val() == ''){
                    alert('Please enter a Name.');
                }else if($('#wa_txtExamTrainingRequestDateHired').val() == ''){
                    alert('Please enter a Date Hired.');
                }else if($('#wa_examTrainingRequestDateExamination').val() == ''){
                    alert('Please enter a Date Examination.');
                }else if(!($('#wa_slctConcernedPersonnel').val() || []).length){
                    alert('Please select at least one Immediate Superior.');
                }else{
                    let $examinationEmployeeInfo = {
                        // training_request_ctrl_no: $('#wa_slctExamTrainingRequestCtrlNo').val(),
                        employee_no: $('#wa_slctExamTrainingRequestEmployeeNo').val(),
                        employee_name: $('#wa_txtExamTrainingRequestName').val(),
                        date_hired: $('#wa_txtExamTrainingRequestDateHired').val(),
                        date_examination: $('#wa_examTrainingRequestDateExamination').val(),
                        immediate_superior: $('#wa_slctConcernedPersonnel').val() || [],
                    };

                    console.log($examinationEmployeeInfo);
                    $('#wa_txtExaminationUserInfo').val(JSON.stringify($examinationEmployeeInfo));
                    $('#wa_stepOne').addClass('d-none');
                    $('#wa_stepTwo').removeClass('d-none');

                    console.log('linkIdRevision: ', linkIdRevision);

                    WALinkForIdAndRevision(linkIdRevision);
                }
            });

            $('#wa_btnPrev').click(function (e) {
                e.preventDefault();
                $('#wa_stepTwo').addClass('d-none');
                $('#wa_stepOne').removeClass('d-none');
            });

            $(document).on('click', '.wa_previewImage', function() {
                $('#wa_modalImage').attr('src', $(this).attr('src'));
            });

            $('#wa_formExamSubmission').submit(function (e) {
                e.preventDefault();

                let valid = true;

                $('.wa_examCheckingCard').removeClass('border border-danger');
                $('.wa_examCheckingCard').each(function () {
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

                WAExamSubmission();
            });
        });
    </script>
@endsection
