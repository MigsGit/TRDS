<?php
use App\Http\Controllers\DropdownController;
use App\Http\Controllers\ETRController;
use App\Http\Controllers\ExaminationController;
use App\Http\Controllers\ExaminationResultController;
use App\Http\Controllers\ExamTitleController;
use App\Http\Controllers\DisqualificationExaminationController;
use App\Http\Controllers\DisqualificationExaminationResultController;
use App\Http\Controllers\DisqualificationExamTitleController;
use App\Http\Controllers\DisqualificationQuestionnairesController;
use App\Http\Controllers\HrMemo\HrMemoController;
use App\Http\Controllers\HrMemo\HrMemoExaminationController;
use App\Http\Controllers\InspCertMatrixController;
use App\Http\Controllers\InspSkillChartSettingController;
use App\Http\Controllers\ListOfCertPersonnelController;
use App\Http\Controllers\PersonnelSkillMatrixController;
use App\Http\Controllers\QualificationCertificationController;
use App\Http\Controllers\QuestionnairesController;
use App\Http\Controllers\TrainingAttendanceController;
use App\Http\Controllers\TrainingEndorsementController;
use App\Http\Controllers\TrainingRecordUpdateController;
use App\Http\Controllers\TrainingRequestController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\GrrSeriesSettingsController;
use App\Http\Controllers\MsaVariableSettingsController;
use App\Http\Controllers\MsaSampleSettingsController;
use App\Http\Controllers\MsaExamSettingsController;
use App\Http\Controllers\MsaExaminationDashboardController;
use App\Http\Controllers\MsaAccuracyLevelSettingsController;
use App\Http\Controllers\MsaQuestionnaireSettingsController;
use App\Http\Controllers\MsaPositionSettingsController;
use App\Http\Controllers\MsaParameterSettingsController;
use App\Http\Controllers\TuCalendarSettingsController;
use App\Http\Controllers\RecertificationSettingsController;
use App\Http\Controllers\GrrQuestionnaireSettingsController;
use App\Http\Controllers\GrrExamSettingsController;
use App\Http\Controllers\GrrExaminationDashboardController;
use App\Http\Controllers\GrrSettingsController;
use App\Http\Controllers\TargetRatingSettingController;
use App\Http\Controllers\RatingDescriptionSettingController;
use App\Http\Controllers\PersonnelDisqualification\DisqualificationController;

use App\Http\Controllers\WAExaminationController;
use App\Http\Controllers\WAExaminationResultController;
use App\Http\Controllers\WAExamTitleController;
use App\Http\Controllers\WAQuestionnairesController;


use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Route;

Route::middleware('checkSession')->group(function(){


    Route::get('/', function () {
        return view('blank');
    })->name('blank');
    Route::get('/training_attendance', function () {
        return view('training_attendance');
    })->name('training_attendance');

    Route::get('/hr_memo_exam', function () {
        return view('hr_memo_examination');
    })->name('hr_memo_exam');

    Route::get('/user_master', function () {
        return view('user');
    })->name('user_master');

    Route::get('/insp_skill_chart_setting', function () {
        return view('inspector_skill_chart_settings');
    })->name('insp_skill_chart_setting');

    Route::get('/target_ratings', function () {
        return view('target_ratings_settings');
    })->name('target_ratings');

    Route::get('/ratings_descriptions', function () {
        return view('rating_description_settings');
    })->name('ratings_descriptions');

    Route::get('/hr_memo_exam', function () {
        return view('hr_memo_examination');
    })->name('hr_memo_exam');

    Route::get('/hr_memo', function () {
        return view('hr_memo_approval');
    })->name('hr_memo');
    Route::get('/qualification_certification', function () {
        return view('qualification_certification');
    })->name('qualification_certification2');

    Route::get('/training_request_conformance', function () {
        return view('training_request_conformance');
    })->name('training_request_conformance');


    Route::get('/training_request_approval', function () {
        return view('training_request_approval');
    })->name('training_request_approval');

    Route::get('/dashboard', function () {
        return view('blank');
    })->name('dashboard');

    Route::get('/questionnaire', function () {
        return view('theoretical_exam/questionnaire');
    })->name('questionnaire');

    Route::get('/test', function () {
        return view('qualification_certification_test');
    })->name('test');

    Route::get('/examination_result', function () {
        return view('theoretical_exam/examination_result');
    })->name('examination_result');

    Route::get('/disqualification_questionnaire', function () {
        return view('disqualification_exam/questionnaire');
    })->name('disqualification_questionnaire');

    Route::get('/disqualification_examination_result', function () {
        return view('disqualification_exam/examination_result');
    })->name('disqualification_examination_result');

    Route::get('/training_endorsement', function () {
        return view('training_endorsement');
    })->name('training_endorsement');

    Route::get('/ETR', function () {
        return view('ETR');
    })->name('ETR');

    Route::get('/personnel_disqualification', function () {
        return view('personnel_disqualification');
    })->name('personnel_disqualification');
    Route::get('/TRU', function () {
        return view('training_record_update');
    })->name('TRU');

    Route::get('/grr_attributes_settings', function () {
        return view('recertification/grr_attributes_settings');
    })->name('grr_attributes_settings');

    Route::controller(GrrExaminationDashboardController::class)->group(function () {
        Route::get('/grr_examination_dashboard', 'index')->name('grr_examination_dashboard');
        Route::get('/fetch_grr_examinations_by_section', 'fetchExaminationsBySection')->name('fetch_grr_examinations_by_section');
        Route::get('/fetch_grr_exam_settings_by_grr', 'fetchExamSettingsByGrr')->name('fetch_grr_exam_settings_by_grr');
        Route::get('/fetch_grr_exam_employees_by_exam', 'fetchExamEmployeesByExamSetting')->name('fetch_grr_exam_employees_by_exam');
        Route::get('/fetch_grr_examination_for_employee', 'fetchExaminationForEmployee')->name('fetch_grr_examination_for_employee');
        Route::get('/fetch_grr_exam_result', 'fetchExamResultForEmployee')->name('fetch_grr_exam_result');
        Route::post('/save_grr_exam_answers', 'saveExamAnswers')->name('save_grr_exam_answers');
        Route::post('/save_grr_exam_pass_fail', 'saveExamPassFail')->name('save_grr_exam_pass_fail');
        Route::post('/update_grr_exam_date', 'updateExamDate')->name('update_grr_exam_date');
    });
    Route::get('/dropdown_maintenance', function () {
        return view('dropdown_maintenance');
    })->name('dropdown_maintenance');

    Route::get('/wa_questionnaire', function () {
        return view('wa_theoretical_exam/questionnaire');
    })->name('wa_questionnaire');

    Route::get('/wa_examination_result', function () {
        return view('wa_theoretical_exam/examination_result');
    })->name('wa_examination_result');

    // TRAINING ENDORSEMENT CONTROLLER
    Route::controller(TrainingEndorsementController::class)->group(function () {
        Route::get('/get_training_endorsements', 'getTrainingEndorsements')->name('get_training_endorsements');
        Route::get('/get_training_endorsement_by_id', 'getTrainingEndorsementById')->name('get_training_endorsement_by_id');
        Route::post('/save_training_endorsement', 'saveTrainingEndorsement')->name('save_training_endorsement');
        Route::post('/delete_training_endorsement', 'deleteTrainingEndorsement')->name('delete_training_endorsement');
        Route::get('/get_endorsement_users', 'getEndorsementUsers')->name('get_endorsement_users');
        Route::get('/get_current_user', 'getCurrentUser')->name('get_current_user');
        Route::get('/get_all_email', 'getAllEmail')->name('get_all_email');
        Route::get('/get_training_request_controls', 'getTrainingRequestControls')->name('get_training_request_controls');
        Route::get('/get_training_request_ctrl_details', 'getTrainingRequestDetails')->name('get_training_request_ctrl_details');
        Route::get('/get_employees_for_not_endorsed', 'getEmployeesForNotEndorsed')->name('get_employees_for_not_endorsed');
        Route::get('/export_endorsement_pdf', 'exportEndorsementPdf')->name('export_endorsement_pdf');

        Route::post('/add_not_endorsed_emp', 'addNotEndorsedEmp')->name('add_not_endorsed_emp');
        Route::post('/proceed_endorsement_approval', 'proceedEndorsementApproval')->name('proceed_endorsement_approval');
        Route::post('/approve_endorsement', 'approveEndorsement')->name('approve_endorsement');
        Route::post('/disapprove_endorsement', 'disapproveEndorsement')->name('disapprove_endorsement');
    });
    Route::get('/personnel_skill_matrix', function () {
        return view('personnel_skill_matrix');
    })->name('personnel_skill_matrix');


    // QUESTIONNAIRES CONTROLLER

    Route::controller(QualificationCertificationController::class)->group(function () {
        // Questionnaires main routes
        Route::post('save_qualification_certification_oper', 'saveQualificationCertificationOper');
        Route::post('save_form_send_email', 'saveFormSendEmail');
        Route::post('save_first_take_ins_sequence', 'saveFirstTakeInsSequence');
        Route::post('update_approval', 'updateApproval');
        Route::post('save_qualification_certification_inspector', 'saveQualificationCertificationInspector');
        Route::post('save_qc_lqc_training_items_by_qc_slip_id', 'saveQcLqcTrainingItemsByQcSlipId')->name('save_qc_lqc_training_items_by_qc_slip_id');
        Route::post('save_qc_lqc_training_items_by_position', 'saveQcLqcTrainingItemsByPosition')->name('save_qc_lqc_training_items_by_position');

        Route::get('load_qc_slip', 'loadQcSlip');
        Route::get('get_div_dept_sec', 'getDivDeptSec');
        Route::get('get_dropdown_master_details_by_fkid', 'getDropdownMasterDetailsByFkid');
        Route::get('get_qc_slips_by_id', 'getQcSlipsById');
        Route::get('load1st_qc_validation', 'load1stQcValidation');
        Route::get('load2nd_qc_validation', 'load2ndQcValidation');
        Route::get('/load_qc_lqc_training_items_by_qc_slip_id', 'loadQcLqcTrainingItemsByQcSlipId');
        Route::get('/load_qc_lqc_training_items_by_position', 'loadQcLqcTrainingItemsByPosition');
        Route::get('/get_employee_details_by_no', 'getEmployeeDetailsByNo');
        Route::get('load_op_approver', 'loadOpApprover')->name('load_op_approver');
        Route::post('update_op_approver', 'updateOpApprover')->name('update_op_approver');
    });

    Route::controller(QuestionnairesController::class)->group(function () {
        // Questionnaires main routes
        Route::get('view_questionnaire', 'viewQuestionnaire');
        Route::get('get_systemone_hris_department', 'getSystemoneHrisDepartment');
        Route::get('get_systemone_hris_position', 'getSystemoneHrisPosition');
        Route::get('get_systemone_hris_section', 'getSystemoneHrisSection');
        Route::get('get_exam_title', 'getExamTitle');
        Route::post('create_update_questionnaire', 'createUpdateQuestionnaire');
        Route::get('get_questionnaire_by_id', 'getQuestionnaireById');
        Route::post('change_questionnaire_status', 'changeQuestionnaireStatus');
        Route::get('/view_pdf_questionnaire/{id}', 'viewPdfQuestionnaire');
        Route::get('copy_preview', 'copyPreview');
        Route::post('copy_questionnaire', 'copyQuestionnaire');

        // Questionnaires details routes
        Route::get('view_questionnaire_details', 'viewQuestionnaireDetails');
        Route::post('create_update_questionnaire_details', 'createUpdateQuestionnaireDetails');
        Route::get('get_questionnaire_details_by_id', 'getQuestionnaireDetailsById');
        Route::post('change_questionnaire_details_status', 'changeQuestionnaireDetailsStatus');
        Route::post('reorder','reorder')->name('reorder');
    });

    Route::controller(ExaminationController::class)->group(function () {
        Route::get('exam', 'examDashboard')->name('examDashboard');
        Route::get('exam/startExam/{id}/{revision}', 'startExam')->name('startExam');

        Route::get('get_exam_training_request_control_no', 'getExamTrainingRequestControlNo')->name('get_exam_training_request_control_no');
        Route::get('get_exam_training_request_employee_no', 'getExamTrainingRequestEmployeeNo')->name('get_exam_training_request_employee_no');
        Route::get('count_exam_training_request_examination_take', 'countExamTrainingRequestExaminationTake')->name('count_exam_training_request_examination_take');

        Route::post('exam_submission', 'examSubmission');
        Route::get('get_exam_training_request_details_by_revision_id', 'getExamTrainingRequestDetailsByRevisionId');
    });

    Route::controller(ExaminationResultController::class)->group(function () {
        Route::get('view_exam_result', 'viewExamResult');
        Route::get('view_exam_result_details', 'viewExamResultDetails');
        Route::get('get_employee_exam_result_by_id', 'getEmployeeExamResultById');
        Route::post('update_exam_score_for_employee', 'updateExamScoreForEmployee');

        Route::get('/view_pdf_examination_result/{id}', 'viewPdfExaminationResult');
        Route::post('update_examination_date', 'updateExaminationDate');
        Route::post('update_examination_date', 'updateExaminationDate');
        Route::post('change_exam_result_status', 'changeExamResultStatus');
    });

    Route::controller(ExamTitleController::class)->group(function () {
        Route::get('view_exam_title', 'viewExamTitle');
        Route::post('create_update_exam_title', 'createUpdateExamTitle');
        Route::get('get_exam_title_by_id', 'getExamTitleById');
        Route::post('change_exam_title_status', 'changeExamTitleStatus');
    });

    // DISQUALIFICATION EXAM (copy of the Theoretical Exam module, own tables and endpoints)
    Route::controller(DisqualificationQuestionnairesController::class)->group(function () {
        // Questionnaires main routes
        Route::get('view_disqualification_questionnaire', 'viewQuestionnaire');
        Route::get('get_disqualification_systemone_hris_department', 'getSystemoneHrisDepartment');
        Route::get('get_disqualification_systemone_hris_position', 'getSystemoneHrisPosition');
        Route::get('get_disqualification_systemone_hris_section', 'getSystemoneHrisSection');
        Route::get('get_disqualification_exam_title', 'getExamTitle');
        Route::post('create_update_disqualification_questionnaire', 'createUpdateQuestionnaire');
        Route::get('get_disqualification_questionnaire_by_id', 'getQuestionnaireById');
        Route::post('change_disqualification_questionnaire_status', 'changeQuestionnaireStatus');
        Route::get('/view_pdf_disqualification_questionnaire/{id}', 'viewPdfQuestionnaire');
        Route::get('copy_disqualification_preview', 'copyPreview');
        Route::post('copy_disqualification_questionnaire', 'copyQuestionnaire');

        // Questionnaires details routes
        Route::get('view_disqualification_questionnaire_details', 'viewQuestionnaireDetails');
        Route::post('create_update_disqualification_questionnaire_details', 'createUpdateQuestionnaireDetails');
        Route::get('get_disqualification_questionnaire_details_by_id', 'getQuestionnaireDetailsById');
        Route::post('change_disqualification_questionnaire_details_status', 'changeQuestionnaireDetailsStatus');
        Route::post('disqualification_reorder','reorder')->name('disqualification_reorder');
    });

    Route::controller(DisqualificationExaminationController::class)->group(function () {
        Route::get('disqualification_exam', 'examDashboard')->name('disqualificationExamDashboard');
        Route::get('disqualification_exam/startExam/{id}/{revision}', 'startExam')->name('disqualificationStartExam');

        Route::get('get_disqualification_exam_training_request_control_no', 'getExamTrainingRequestControlNo')->name('get_disqualification_exam_training_request_control_no');
        Route::get('get_disqualification_exam_training_venues', 'getExamTrainingVenues')->name('get_disqualification_exam_training_venues');
        Route::get('get_disqualification_exam_training_request_employee_no', 'getExamTrainingRequestEmployeeNo')->name('get_disqualification_exam_training_request_employee_no');
        Route::get('count_disqualification_exam_training_request_examination_take', 'countExamTrainingRequestExaminationTake')->name('count_disqualification_exam_training_request_examination_take');

        Route::post('disqualification_exam_submission', 'examSubmission');
        Route::get('get_disqualification_exam_training_request_details_by_revision_id', 'getExamTrainingRequestDetailsByRevisionId');
    });

    Route::controller(DisqualificationExaminationResultController::class)->group(function () {
        Route::get('view_disqualification_exam_result', 'viewExamResult');
        Route::get('view_disqualification_exam_result_details', 'viewExamResultDetails');
        Route::get('get_employee_disqualification_exam_result_by_id', 'getEmployeeExamResultById');
        Route::post('update_disqualification_exam_score_for_employee', 'updateExamScoreForEmployee');

        Route::get('/view_pdf_disqualification_examination_result/{id}', 'viewPdfExaminationResult');
        Route::post('update_disqualification_examination_date', 'updateExaminationDate');
        Route::post('change_disqualification_exam_result_status', 'changeExamResultStatus');
    });

    Route::controller(DisqualificationExamTitleController::class)->group(function () {
        Route::get('view_disqualification_exam_title', 'viewExamTitle');
        Route::post('create_update_disqualification_exam_title', 'createUpdateExamTitle');
        Route::get('get_disqualification_exam_title_by_id', 'getExamTitleById');
        Route::post('change_disqualification_exam_title_status', 'changeExamTitleStatus');
    });

    // =======================================================================================================
    Route::controller(HrMemoExaminationController::class)->group(function () {
        // HrMemoExaminationController
        Route::get('/view_examinations', 'viewExaminationsInfo')->name('view_examinations');
        Route::post('/add_examinations', 'addExaminationsInfo')->name('add_examinations');
        Route::get('/get_examinations_by_id', 'getExaminationsById')->name('get_examinations_by_id');
        Route::post('/update_examinations_status', 'updateExaminationsStatus')->name('update_examinations_status');
        Route::get('/get_examinations', 'getExaminations')->name('get_examinations');
    });

    Route::controller(HrMemoController::class)->group(function () {
        Route::get('/view_hr_memo', 'viewHrMemoInfo')->name('view_hr_memo');
        Route::get('/view_trainee_details', 'viewTraineeDetails')->name('view_trainee_details');
        Route::post('/add_hr_memo', 'addHrMemoInfo')->name('add_hr_memo');
        Route::get('/get_hr_memo_by_id', 'getHrMemoById')->name('get_hr_memo_by_id');
        Route::post('/update_hr_memo_status', 'updateHrMemoStatus')->name('update_hr_memo_status');
        Route::get('/get_users', 'getUsers')->name('get_users');
        Route::get('/get_employee_details', 'getEmployeeDetails')->name('get_employee_details');
        Route::get('/get_emp_no_dropdown_details', 'getEmpNoDropdownDetails')->name('get_emp_no_dropdown_details');
        Route::get('/get_training_venue_dropdown_details', 'getTrainingVenueDropdownDetails')->name('get_training_venue_dropdown_details');
        Route::get('/get_email_recipients_dropdown_details', 'getEmailRecipientsDropdownDetails')->name('get_email_recipients_dropdown_details');
        Route::get('/send_hr_memo_mail', 'sendHrMemoMail')->name('send_hr_memo_mail');
        Route::get('/get_trainor_dropdown_details', 'getTrainorDropdownDetails')->name('get_trainor_dropdown_details');
        Route::get('/export_inspector_skill_chart', 'exportInspectorSkillChart')->name('export_inspector_skill_chart');
        Route::get('/view_emp_skill_card_pdf', 'viewEmpSkillCardPdf')->name('viewEmpSkillCardPdf');
        Route::get('/export_employee_skill_card', 'exportEmployeeSkillCard')->name('export_employee_skill_card');
    });

    // =======================================================================================================
    Route::controller(InspSkillChartSettingController::class)->group(function () {
        Route::get('/view_process_stations', 'viewProcessStationsInfo')->name('view_process_stations');
        Route::post('/add_process_station', 'addProcessStationInfo')->name('add_process_station');
        Route::get('/get_process_station_by_id', 'getProcessStationById')->name('get_process_station_by_id');
        Route::post('/update_process_station_status', 'updateProcessStationStatus')->name('update_process_station_status');
        Route::get('/get_process_stations', 'getProcessStations')->name('get_process_stations');
        Route::get('/get_process_count_per_category', 'getProcessCountPerCategory')->name('get_process_count_per_category');
    });

    // USER CONTROLLER
    Route::controller(UserController::class)->group(function () {
        Route::post('/add_user', 'add_user');
        Route::post('/save_user_module_access', 'save_user_module_access');
        Route::get('/view_users', 'view_users')->name('user.view_users');
        Route::get('/view_user_module_access', 'view_user_module_access')->name('user.get_emp_details_by_id');
        Route::get('/get_user_levels', 'get_user_levels')->name('user.get_user_levels');
        Route::get('/get_emp_details_by_id', 'get_emp_details_by_id')->name('user.get_emp_details_by_id');
        Route::get('/get_user_list', 'get_user_list');
        Route::get('/get_user_by_id', 'get_user_by_id');
        Route::get('/get_user_module_access', 'get_user_module_access');
        Route::get('/get_system_one_employee_details', 'getSystemOneEmployeeDetails');
    });

    Route::controller(TrainingRequestController::class)->group(function () {

        //TRAINING REQUEST
        Route::get('/get_training_requests', 'getTrainingRequests')->name('get_training_requests');
        Route::post('/add_training_request', 'addTrainingRequest')->name('add_training_request');
        Route::get('/get_training_request_details', 'getTrainingRequestDetails')->name('get_training_request_details');
        Route::post('/confirm_training_request', 'confirmTrainingRequest')->name('confirm_training_request');
        Route::post('/receive_training_request', 'receiveTrainingRequest')->name('receive_training_request');
        Route::post('/approve_training_request', 'approveTrainingRequest')->name('approve_training_request');
        Route::get('/get_requested_employee_details', 'getRequestedEmployeeDetails')->name('get_requested_employee_details');
        Route::get('/training_request', 'index')->name('training_request');


        // FOR DROPDOWNS
        Route::get('/get_hris_department', 'getHRISSectionByDepartment')->name('get_hris_department');
        Route::get('/get_hris_divisions', 'getHRISDivisions')->name('get_hris_divisions');
        Route::get('/get_hris_sections', 'getHRISSections')->name('get_hris_sections');
        Route::get('/get_user_conformance', 'getUserConformance')->name('get_user_conformance');
        Route::get('/get_requestor', 'getRequestor')->name('get_requestor');
        Route::get('/get_training_request_filter', 'getTrainingRequestsViewFilter')->name('get_training_request_filter');

        // MEMO DOCS
        Route::get('/get_memo_docs', 'getMemoDocs')->name('get_memo_docs');
        Route::get('/get_memo_doc_details', 'getMemoDocsDetails')->name('get_memo_doc_details');
        Route::get('/get_employee_list_by_memo_doc', 'getEmployeeListByMemoDoc')->name('get_employee_list_by_memo_doc');
        Route::post('/save_memo_doc_employees', 'saveMemoDocEmployees')->name('save_memo_doc_employees');

        Route::get('/get_memo_doc_employee_details', 'getMemoDocEmployeeDetails')->name('get_memo_doc_employee_details');

    });



    Route::controller(TrainingAttendanceController::class)->group(function () {
        Route::get('/view_training_attendance', 'view_training_attendance');
    });

    Route::controller(TrainingAttendanceController::class)->group(function () {
        Route::post('/save_attendance', 'save_attendance');
        Route::post('/save_training_attendance', 'save_training_attendance');
        Route::get('/view_training_attendance_summary', 'view_training_attendance_summary');
        Route::get('/view_training_attendance', 'view_training_attendance');
        Route::get('/view_training_attendance_request_details', 'view_training_attendance_request_details');
        Route::get('/get_training_attendance_by_id', 'getget_employee_trainings_training_attendance_by_id');
    });

    Route::controller(PersonnelSkillMatrixController::class)->group(function () {
        //TRAINING REQUEST
        Route::get('/get_direct_employees', 'getDirectEmployees')->name('get_direct_employees');
        Route::get('/get_subcon_employees', 'getSubconEmployees')->name('get_subcon_employees');
        Route::get('/get_direct_employee_info', 'getDirectEmployeeInfo')->name('get_direct_employee_info');
        Route::get('/get_subcon_employee_info', 'getSubconEmployeeInfo')->name('get_subcon_employee_info');
        Route::get('/view_subcon_employee_info', 'viewSubconEmployeeInfo')->name('view_subcon_employee_info');
        Route::get('/view_direct_employee_info', 'viewDirectEmployeeInfo')->name('view_direct_employee_info');
        Route::get('/get_employee_trainings', 'getEmployeeTrainings')->name('get_employee_trainings');
        Route::get('/export_skill_map_pdf', 'exportSkillMapPdf')->name('export_skill_map_pdf');
        Route::post('/export_skill_map_excel', 'exportSkillMapExcel')->name('export_skill_map_excel');
        Route::post('/export_skill_map_excel_per_product_line', 'exportSkillMapExcelPerProductLine')->name('export_skill_map_excel_per_product_line');
        // Route::post('/export_skill_map_excel_per_product_line_test', 'exportSkillMapExcelPerProductLineTest')->name('export_skill_map_excel_per_product_line_test');
        // Route::get('/test-pdf', function () {
        //     dd(class_exists(\Barryvdh\DomPDF\Facade\Pdf::class));
        // });
        Route::get('/get_product_line', 'getProductLine')->name('get_product_line');
        Route::get('/get_employee_position', 'getEmployeePosition')->name('get_employee_position');
        Route::get('/get_employees_for_skill_map', 'getEmployeesForSkillMap')->name('get_employees_for_skill_map');
        Route::get('/get_employees_for_skill_matrix', 'getEmployeesForSkillMatrix')->name('get_employees_for_skill_matrix');

    Route::controller(DisqualificationController::class)->group(function () {
        Route::get('/view_disqualification', 'viewDisqualificationInfo')->name('view_disqualification');
        Route::get('/view_trainings', 'viewTrainings')->name('view_trainings');
        Route::post('/add_disquali_part1', 'addDisqualiPart1')->name('add_disquali_part1');
        Route::post('/add_disquali_part2', 'addDisqualiPart2')->name('add_disquali_part2');
        Route::post('/add_part2_training', 'addPart2Training')->name('add_part2_training');
        Route::get('/get_disqualification_by_id', 'getDisqualificationById')->name('get_disqualification_by_id');
        Route::get('/get_emp_details_from_certification', 'getEmpDetailsFromCertification')->name('get_emp_details_from_certification');
        // Route::get('/get_emp_no_dropdown_details', 'getEmpNoDropdownDetails')->name('get_emp_no_dropdown_details');
        Route::get('/get_email_recipients_dropdown_details', 'getEmailRecipientsDropdownDetails')->name('get_email_recipients_dropdown_details');
        Route::get('/get_mode_of_defect', 'getModeOfDefect')->name('get_mode_of_defect');
        Route::get('/get_classification', 'getClassification')->name('get_classification');
        Route::get('/get_sub_classification', 'getSubClassification')->name('get_sub_classification');
        Route::get('/get_dropdown_from_master', 'getDropdownFromMaster')->name('get_dropdown_from_master');
        Route::get('/get_dropdown_from_systemone', 'getDropdownFromSystemone')->name('get_dropdown_from_systemone');
        Route::post('/update_disqualification_status', 'updateDisqualificationStatus')->name('update_disqualification_status');
        Route::post('/get_examination', 'getExamination')->name('get_examination');

        // Parts 4 to 7
        Route::get('/get_disquali_parts', 'getDisqualiParts')->name('get_disquali_parts');
        Route::get('/get_disquali_exams', 'getDisqualiExams')->name('get_disquali_exams');
        Route::get('/get_disquali_exam_data', 'getDisqualiExamData')->name('get_disquali_exam_data');
        Route::post('/save_disquali_part4', 'saveDisqualiPart4')->name('save_disquali_part4');
        Route::post('/save_disquali_part5', 'saveDisqualiPart5')->name('save_disquali_part5');
        Route::post('/save_disquali_part6', 'saveDisqualiPart6')->name('save_disquali_part6');
        Route::post('/set_disquali_part6_bypass', 'setDisqualiPart6Bypass')->name('set_disquali_part6_bypass');
        Route::post('/submit_disquali_part6', 'submitDisqualiPart6')->name('submit_disquali_part6');
        Route::post('/save_disquali_part7', 'saveDisqualiPart7')->name('save_disquali_part7');
        Route::post('/approve_disquali', 'approveDisquali')->name('approve_disquali');
        Route::post('/reject_disquali', 'rejectDisquali')->name('reject_disquali');
    });

    // =======================================================================================================
    Route::controller(TargetRatingSettingController::class)->group(function () {
        Route::get('/view_target_ratings', 'viewTargetRatingInfo')->name('view_target_ratings');
        Route::post('/add_target_ratings', 'addTargetRatingInfo')->name('add_target_ratings');
        Route::get('/get_target_rating_by_id', 'getTargetRatingById')->name('get_target_rating_by_id');
        Route::post('/update_status', 'updateTargetRatingStatus')->name('update_status');
        Route::get('/get_process_stations', 'getProcessStations')->name('get_process_stations');
        Route::get('/get_process_count_per_category', 'getProcessCountPerCategory')->name('get_process_count_per_category');
        Route::get('/get_product_line_fr_master', 'getProductLineFrMaster')->name('get_product_line_fr_master');
        Route::get('/get_product_area_fr_master', 'getProductAreaFrMaster')->name('get_product_area_fr_master');
    });

    // =======================================================================================================
    Route::controller(RatingDescriptionSettingController::class)->group(function () {
        Route::get('/view_rating_descriptions', 'viewRatingDescriptionInfo')->name('view_rating_descriptions');
        Route::post('/add_rating_descriptions', 'addRatingDescriptionInfo')->name('add_rating_descriptions');
        Route::get('/get_rating_description_by_id', 'getRatingDescriptionById')->name('get_rating_description_by_id');
        Route::post('/update_rating_description_status', 'updateRatingDescriptionStatus')->name('update_rating_description_status');
        Route::get('/get_designation_fr_master', 'getDesignationFrMaster')->name('get_designation_fr_master');
    });
});

    Route::controller(ETRController::class)->group(function () {
        Route::get('view_employee_training_record', 'viewEmployeeTrainingRecord');
        Route::get('get_systemone_employee_training_details', 'getSystemoneEmployeeTrainingDetails');

        Route::get('view_trds_summary', 'viewTRDSSummary');

        Route::get('get_employee_training_record/{employeeId}/{employeeNo}', 'getEmployeeTrainingRecord');
        Route::get('get_trds_summary/{employeeId}/{employeeNo}', 'getTRDSSummary');
    });
    Route::controller(ListOfCertPersonnelController::class)->group(function(){
        Route::get('/get_dropdown_select_certpersonnel', 'getDropdownSelectCertPersonnel')->name('get_dropdown_select_certpersonnel');
        Route::get('/export_list_cert_personnel', 'exportListCertPersonnel')->name('export_list_cert_personnel');
        });

    Route::controller(InspCertMatrixController::class)->group(function(){
        Route::get('/export-inspector-cert-matrix', 'exportInspectorCertMatrix')->name('export-inspector-cert-matrix');
    });

    Route::controller(TrainingRecordUpdateController::class)->group(function () {
        Route::get('/get_type_of_trainings', 'getTypeOfTrainings')->name('get_type_of_trainings');
        Route::get('/get_venues', 'getVenue')->name('get_venues');
        Route::get('/get_employees', 'getEmployees')->name('get_employees');
        Route::post('/save_training_record', 'saveTrainingRecord')->name('save_training_record');
        Route::get('/dt_get_training_records', 'dtGetTrainingRecords');
        Route::get('/get_training_record_by_id', 'getTrainingRecordById');
        Route::get('/get_trainee_details', 'getTraineeDetails')->name('get_trainee_details');
        Route::post('/delete_training_record', 'deleteTrainingRecord')->name('delete_training_record');
        Route::post('/import_trainees', 'importTrainees')->name('import_trainees');
        Route::get('/get_result_list', 'getResultList')->name('get_result_list');
    });

    Route::controller(GrrSettingsController::class)->group(function () {
        Route::get('/view_grr_attributes', 'viewGrrAttributes')->name('view_grr_attributes');
        Route::post('/add_grr_sample', 'addGrrSample')->name('add_grr_sample');
        Route::get('/get_grr_attributes_by_id', 'getGrrAttributesById')->name('get_grr_attributes_by_id');
        Route::post('/update_grr_status', 'updateGrrStatus')->name('update_grr_status');
    });

    Route::controller(RecertificationSettingsController::class)->group(function () {
        Route::get('/recertification_settings', 'index')->name('recertification_settings');
        Route::get('/get_recertification_type_defaults', 'getTypeDefaults')->name('get_recertification_type_defaults');
        Route::get('/view_recertification_type_settings', 'viewTypeSettings')->name('view_recertification_type_settings');
        Route::post('/save_recertification_type_settings', 'saveTypeSettings')->name('save_recertification_type_settings');
        Route::get('/get_recertification_type_settings_by_id', 'getTypeSettingsById')->name('get_recertification_type_settings_by_id');
        Route::post('/update_recertification_type_settings_status', 'updateTypeSettingsStatus')->name('update_recertification_type_settings_status');
        Route::get('/view_recertification_station_settings', 'viewStationSettings')->name('view_recertification_station_settings');
        Route::post('/save_recertification_station_settings', 'saveStationSettings')->name('save_recertification_station_settings');
        Route::get('/get_recertification_station_settings_by_id', 'getStationSettingsById')->name('get_recertification_station_settings_by_id');
        Route::post('/update_recertification_station_settings_status', 'updateStationSettingsStatus')->name('update_recertification_station_settings_status');
    });

    Route::controller(TuCalendarSettingsController::class)->group(function () {
        Route::get('/view_tu_calendar', 'viewTuCalendar')->name('view_tu_calendar');
        Route::post('/save_tu_calendar', 'saveTuCalendar')->name('save_tu_calendar');
        Route::get('/get_tu_calendar_by_id', 'getTuCalendarById')->name('get_tu_calendar_by_id');
        Route::post('/update_tu_calendar_status', 'updateTuCalendarStatus')->name('update_tu_calendar_status');
    });

    Route::get('/msa_variable_settings', [MsaVariableSettingsController::class, 'index'])->name('msa_variable_settings');

    Route::controller(MsaPositionSettingsController::class)->group(function () {
        Route::get('/view_msa_positions', 'viewMsaPositions')->name('view_msa_positions');
        Route::get('/fetch_msa_positions', 'fetchMsaPositions')->name('fetch_msa_positions');
        Route::post('/save_msa_position', 'saveMsaPosition')->name('save_msa_position');
        Route::get('/get_msa_position_by_id', 'getMsaPositionById')->name('get_msa_position_by_id');
        Route::post('/update_msa_position_status', 'updateMsaPositionStatus')->name('update_msa_position_status');
    });

    Route::controller(MsaParameterSettingsController::class)->group(function () {
        Route::get('/view_msa_parameters', 'viewMsaParameters')->name('view_msa_parameters');
        Route::get('/fetch_msa_parameters', 'fetchMsaParameters')->name('fetch_msa_parameters');
        Route::post('/save_msa_parameter', 'saveMsaParameter')->name('save_msa_parameter');
        Route::get('/get_msa_parameter_by_id', 'getMsaParameterById')->name('get_msa_parameter_by_id');
        Route::post('/update_msa_parameter_status', 'updateMsaParameterStatus')->name('update_msa_parameter_status');
    });

    Route::controller(MsaQuestionnaireSettingsController::class)->group(function () {
        Route::get('/view_msa_questionnaire', 'viewMsaQuestionnaire')->name('view_msa_questionnaire');
        Route::post('/upload_msa_sample_image', 'uploadMsaSampleImage')->name('upload_msa_sample_image');
        Route::post('/save_msa_questionnaire', 'saveMsaQuestionnaire')->name('save_msa_questionnaire');
        Route::get('/get_msa_questionnaire_by_id', 'getMsaQuestionnaireById')->name('get_msa_questionnaire_by_id');
        Route::post('/update_msa_questionnaire_status', 'updateMsaQuestionnaireStatus')->name('update_msa_questionnaire_status');
        Route::post('/update_msa_questionnaire_order', 'updateMsaQuestionnaireOrder')->name('update_msa_questionnaire_order');
    });

    Route::controller(MsaAccuracyLevelSettingsController::class)->group(function () {
        Route::get('/view_msa_accuracy_levels', 'viewMsaAccuracyLevels')->name('view_msa_accuracy_levels');
        Route::post('/save_msa_accuracy_level', 'saveMsaAccuracyLevel')->name('save_msa_accuracy_level');
        Route::get('/get_msa_accuracy_level_by_id', 'getMsaAccuracyLevelById')->name('get_msa_accuracy_level_by_id');
        Route::post('/update_msa_accuracy_level_status', 'updateMsaAccuracyLevelStatus')->name('update_msa_accuracy_level_status');
    });

    Route::controller(MsaExaminationDashboardController::class)->group(function () {
        Route::get('/msa_examination_dashboard', 'index')->name('msa_examination_dashboard');
        Route::get('/fetch_msa_positions_by_section', 'fetchPositionsBySection')->name('fetch_msa_positions_by_section');
        Route::get('/fetch_msa_exams_by_position', 'fetchExamsByPosition')->name('fetch_msa_exams_by_position');
        Route::get('/fetch_msa_examination_for_employee', 'fetchExaminationForEmployee')->name('fetch_msa_examination_for_employee');
        Route::post('/save_msa_exam_answers', 'saveMsaExamAnswers')->name('save_msa_exam_answers');
        Route::post('/update_msa_exam_date', 'updateExamDate')->name('update_msa_exam_date');
        Route::post('/save_msa_exam_pass_fail', 'saveMsaExamPassFail')->name('save_msa_exam_pass_fail');
    });

    Route::controller(MsaExamSettingsController::class)->group(function () {
        Route::get('/view_msa_exams', 'viewMsaExams')->name('view_msa_exams');
        Route::get('/fetch_msa_exam_options', 'fetchExamOptions')->name('fetch_msa_exam_options');
        Route::get('/fetch_msa_exam_personnel', 'fetchExamPersonnel')->name('fetch_msa_exam_personnel');
        Route::get('/fetch_msa_exam_employees', 'fetchExamEmployees')->name('fetch_msa_exam_employees');
        Route::post('/save_msa_exam', 'saveMsaExam')->name('save_msa_exam');
        Route::get('/get_msa_exam_by_id', 'getMsaExamById')->name('get_msa_exam_by_id');
        Route::post('/update_msa_exam_status', 'updateMsaExamStatus')->name('update_msa_exam_status');
    });

    Route::controller(MsaSampleSettingsController::class)->group(function () {
        Route::get('/view_msa_samples', 'viewMsaSamples')->name('view_msa_samples');
        Route::get('/fetch_msa_variable_series', 'fetchVariableSeries')->name('fetch_msa_variable_series');
        Route::post('/save_msa_sample', 'saveMsaSample')->name('save_msa_sample');
        Route::get('/get_msa_sample_by_id', 'getMsaSampleById')->name('get_msa_sample_by_id');
        Route::post('/update_msa_sample_status', 'updateMsaSampleStatus')->name('update_msa_sample_status');
    });

    Route::controller(GrrSeriesSettingsController::class)->group(function () {
        Route::get('/view_grr_series', 'viewGrrSeries')->name('view_grr_series');
        Route::post('/save_grr_series', 'saveGrrSeries')->name('save_grr_series');
        Route::get('/get_grr_series_by_id', 'getGrrSeriesById')->name('get_grr_series_by_id');
        Route::post('/update_grr_series_status', 'updateGrrSeriesStatus')->name('update_grr_series_status');
    });

    Route::controller(GrrQuestionnaireSettingsController::class)->group(function () {
        Route::get('/view_grr_questionnaire', 'viewGrrQuestionnaire')->name('view_grr_questionnaire');
        Route::get('/fetch_grr_series_by_sample', 'fetchSeriesBySample')->name('fetch_grr_series_by_sample');
        Route::get('/get_grr_sample_by_id', 'getGrrSampleById')->name('get_grr_sample_by_id');
        Route::post('/add_grr_questionnaire', 'addGrrQuestionnaire')->name('add_grr_questionnaire');
        Route::get('/get_grr_questionnaire_by_id', 'getGrrQuestionnaireById')->name('get_grr_questionnaire_by_id');
        Route::post('/update_grr_questionnaire_status', 'updateGrrQuestionnaireStatus')->name('update_grr_questionnaire_status');
        Route::post('/update_grr_questionnaire_order', 'updateGrrQuestionnaireOrder')->name('update_grr_questionnaire_order');
    });

    Route::controller(GrrExamSettingsController::class)->group(function () {
        Route::get('/view_grr_exam_groupings', 'viewGrrExamGroupings')->name('view_grr_exam_groupings');
        Route::get('/fetch_grr_no_list', 'fetchGrrNoList')->name('fetch_grr_no_list');
        Route::get('/fetch_employees_by_grr_no', 'fetchEmployeesByGrrNo')->name('fetch_employees_by_grr_no');
        Route::post('/add_exam_groupings', 'saveExamGroupings')->name('add_exam_groupings');
        Route::get('/get_grr_exam_groupings_by_id', 'getGrrExamGroupingsById')->name('get_grr_exam_groupings_by_id');
        Route::post('/update_grr_exam_groupings_status', 'updateGrrExamGroupingsStatus')->name('update_grr_exam_groupings_status');
        Route::get('/fetch_grr_exam_personnel', 'fetchExamPersonnel')->name('fetch_grr_exam_personnel');
        Route::get('/fetch_grr_exam_venues', 'fetchExamVenues')->name('fetch_grr_exam_venues');
        Route::get('/fetch_grr_exam_stations', 'fetchExamStations')->name('fetch_grr_exam_stations');
        Route::get('/search_grr_superior', 'searchSuperior')->name('search_grr_superior');
        Route::get('/fetch_grr_exam_ctrl_numbers', 'fetchExamCtrlNumbers')->name('fetch_grr_exam_ctrl_numbers');
        Route::get('/export_grr_exam_result', 'exportGrrExamResult')->name('export_grr_exam_result');

    });

    Route::controller(DropdownController::class)->group(function(){
        Route::get('/get_dropdown_types', 'get_dropdown_types')->name('get_dropdown_types');
        Route::post('/save_dropdown_type', 'save_dropdown_type')->name('save_dropdown_type');
        Route::get('/dt_get_dropdown_items', 'dt_get_dropdown_items')->name('dt_get_dropdown_items');
        Route::post('/save_dropdown_items', 'save_dropdown_items')->name('save_dropdown_items');
        Route::get('/get_dropdown_item_by_id', 'get_dropdown_item_by_id')->name('get_dropdown_item_by_id');
        Route::post('/change_status_dropdown_item', 'change_status_dropdown_item')->name('change_status_dropdown_item');
    });

    Route::controller(WAExaminationController::class)->group(function () {
        Route::get('wa_exam', 'wa_examDashboard')->name('wa_examDashboard');
        Route::get('wa_exam/startExam/{id}/{revision}', 'wa_startExam')->name('wa_startExam');

        Route::get('wa_get_exam_training_request_control_no', 'wa_getExamTrainingRequestControlNo')->name('wa_get_exam_training_request_control_no');
        Route::get('wa_get_exam_training_request_employee_no', 'wa_getExamTrainingRequestEmployeeNo')->name('wa_get_exam_training_request_employee_no');
        Route::get('wa_count_exam_training_request_examination_take', 'wa_countExamTrainingRequestExaminationTake')->name('wa_count_exam_training_request_examination_take');

        Route::post('wa_exam_submission', 'wa_examSubmission');
        Route::get('wa_get_exam_training_request_details_by_revision_id', 'wa_getExamTrainingRequestDetailsByRevisionId');
        Route::get('/search_wa_superior', 'wa_searchSuperior')->name('search_wa_superior');
        Route::get('/get_wa_saved_superior', 'wa_getSavedSuperior')->name('get_wa_saved_superior');
        
    });

    Route::controller(WAExaminationResultController::class)->group(function () {
        Route::get('wa_view_exam_result', 'wa_viewExamResult');
        Route::get('wa_view_exam_result_details', 'wa_viewExamResultDetails');
        Route::get('wa_get_employee_exam_result_by_id', 'wa_getEmployeeExamResultById');
        Route::post('wa_update_wa_exam_score_for_employee', 'wa_updateExamScoreForEmployee');

        Route::get('/wa_view_pdf_examination_result/{id}', 'wa_viewPdfExaminationResult');
        Route::post('wa_update_wa_examination_date', 'wa_updateExaminationDate');
        Route::post('wa_change_exam_result_status', 'wa_changeExamResultStatus');
    });

    Route::controller(WAExamTitleController::class)->group(function () {
        Route::get('wa_view_exam_title', 'wa_viewExamTitle');
        Route::post('wa_create_update_exam_title', 'wa_createUpdateExamTitle');
        Route::get('wa_get_exam_title_by_id', 'wa_getExamTitleById');
        Route::post('wa_change_exam_title_status', 'wa_changeExamTitleStatus');
    });

    Route::controller(WAQuestionnairesController::class)->group(function () {
        // Questionnaires main routes
        Route::get('wa_view_questionnaire', 'wa_viewQuestionnaire');
        Route::get('wa_get_systemone_hris_department', 'wa_getSystemoneHrisDepartment');
        Route::get('wa_get_systemone_hris_position', 'wa_getSystemoneHrisPosition');
        Route::get('wa_get_systemone_hris_section', 'wa_getSystemoneHrisSection');
        Route::get('wa_get_exam_title', 'wa_getExamTitle');
        Route::post('wa_create_update_questionnaire', 'wa_createUpdateQuestionnaire');
        Route::get('wa_get_questionnaire_by_id', 'wa_getQuestionnaireById');
        Route::post('wa_change_questionnaire_status', 'wa_changeQuestionnaireStatus');
        Route::get('/wa_view_pdf_questionnaire/{id}', 'wa_viewPdfQuestionnaire');
        Route::get('wa_copy_preview', 'wa_copyPreview');
        Route::post('wa_copy_questionnaire', 'wa_copyQuestionnaire');
    
        // // Questionnaires details routes
        Route::get('wa_view_questionnaire_details', 'wa_viewQuestionnaireDetails');
        Route::post('wa_create_update_questionnaire_details', 'wa_createUpdateQuestionnaireDetails');
        Route::get('wa_get_questionnaire_details_by_id', 'wa_getQuestionnaireDetailsById');
        Route::post('wa_change_questionnaire_details_status', 'wa_changeQuestionnaireDetailsStatus');
        Route::post('wa_reorder', 'wa_reorder')->name('wa_reorder');
    });

});