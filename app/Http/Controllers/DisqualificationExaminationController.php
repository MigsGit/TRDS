<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

use App\Model\Disqualification\P1PersonnelDisqualification;
use App\Model\DisqualificationQuestionnaires;
use App\Model\DisqualificationQuestionnaireDetails;

use App\Model\DisqualificationExamResult;
use App\Model\DisqualificationExamResultDetails;
use App\Model\DropdownMasterDetail;


class DisqualificationExaminationController extends Controller
{
    public function examDashboard(Request $request){
        $allCategories = DisqualificationQuestionnaires::where('status', 0)
            ->where('logdel', 0)
            ->get();

        $examCategories = DisqualificationQuestionnaires::where('status', 0)
            ->where('logdel', 0);

        if($request->department){
            $examCategories->where('department', $request->department);
        }else{
            $examCategories->whereRaw('1 = 0');
        }

        $examCategories = $examCategories->get();

        return view('disqualification_exam.examination_dashboard', compact('examCategories', 'allCategories'));
    }

    public function startExam($id, $revision){
        $exam = DisqualificationQuestionnaires::where('id', $id)
            ->where('revision', $revision)
            ->firstOrFail();

        $questions = DisqualificationQuestionnaireDetails::where('questionnaire_id', $id)
            ->where('revision', $revision)
            ->where('status', 0)
            ->where('logdel', 0)
            ->orderBy('exam_no', 'ASC')
            ->get();

        return view('disqualification_exam.examination', compact('exam', 'questions'));
    }

    // Disqualification records that can be examined: status 4 (Examination Result)
    public function getExamTrainingRequestControlNo(Request $request){
        $control_nos = P1PersonnelDisqualification::where('status', 4)
            ->whereNotNull('control_no')
            ->orderBy('control_no', 'ASC')
            ->pluck('control_no');

        return response()->json($control_nos->map(function ($control_no) {
            return ['control_no' => $control_no];
        })->values());
    }

    // The employee of the chosen disqualification record (employee no., name, date hired)
    public function getExamTrainingRequestEmployeeNo(Request $request){
        $disqualification = P1PersonnelDisqualification::with(['disqualified_personnel_info'])
            ->where('control_no', $request->controlNo)
            ->where('status', 4)
            ->first();

        if($disqualification == null){
            return response()->json([]);
        }

        $employee_info = optional($disqualification->disqualified_personnel_info)->employee_info;

        return response()->json([[
            'employee_no' => $disqualification->disqualified_personnel,
            'name' => optional($employee_info)->EmpName,
            'date_hired' => optional($employee_info)->DateHired ? date('Y-m-d', strtotime($employee_info->DateHired)) : null,
        ]]);
    }

    // Active, not soft-deleted details of the master "Venue" (category "Training Record Update")
    private function venueQuery(){
        return DropdownMasterDetail::where('status', 1)
            ->whereNull('deleted_at')
            ->whereIn('dropdown_masters_id', function ($q) {
                $q->select('id')
                    ->from('dropdown_masters')
                    ->where('dropdown_masters', 'Venue')
                    ->where('category', 'Training Record Update')
                    ->where('status', 1)
                    ->whereNull('deleted_at');
            });
    }

    public function getExamTrainingVenues(Request $request){
        return response()->json(
            $this->venueQuery()->orderBy('dropdown_masters_details')->get(['id', 'dropdown_masters_details'])
        );
    }

    public function countExamTrainingRequestExaminationTake(Request $request){
        $detailFilter = function ($q) use ($request) {
            $q->where('questionnaire_id', $request->examTitleId)
            ->where('status', 0)
            ->where('logdel', 0);
        };

        $examResults = DisqualificationExamResult::with([
                'exam_result_details_info' => $detailFilter
            ])
            ->where('disqualification_control_no', $request->controlNo)
            ->where('employee_no', $request->employeeNo)
            ->where('status', 0)
            ->where('logdel', 0)
            ->withCount([
                'exam_result_details_info' => $detailFilter
            ])
            ->get();

        $count = $examResults->sum('exam_result_details_info_count');

        $attemptNumber = $count + 1;

        if ($attemptNumber > 3) {
            return response()->json([
                'status' => false,
                'message' => 'Maximum attempt reached.'
            ]);
        }

        return response()->json([
            'status' => true,
            'examResults' => $examResults,
            'attempt' => $attemptNumber
        ]);
    }

    public function getExamTrainingRequestDetailsByRevisionId(Request $request){
        date_default_timezone_set('Asia/Manila');

        $getQuestionnaireDetails = DisqualificationQuestionnaires::with(['questionnaire_details'])->where('id', $request->idRevision[0])
            ->where('revision', $request->idRevision[1])
            ->where('status', 0)
            ->where('logdel', 0)
            ->firstOrFail();

            return response()->json(['getQuestionnaireDetails' => $getQuestionnaireDetails]);
    }


    public function examSubmission(Request $request){
        date_default_timezone_set('Asia/Manila');

        $data = $request->all();
        // return $request;
        $validator = Validator::make($data, [
            'questionnaire_category'        => 'required',
            'questionnaire_title'           => 'required',
            'questionnaire_purpose'         => 'required',
            'questionnaire_position'        => 'required',
            'questionnaire_passing_score'   => 'required',
            'questionnaire_instruction'     => 'required',
            'questionnaire_department'      => 'required',
            'questionnaire_product_line'    => 'required'
        ]);

        $request_examination_user_info = json_decode($request->examination_user_info);
        $request_examination_questionnaire = json_decode($request->examination_questionnaire);
        $request_employee_examination_result = json_decode($request->employee_examination_result);
        $summary = $request_employee_examination_result->summary;

        $examResult = DisqualificationExamResult::where('disqualification_control_no', $request_examination_user_info->disqualification_control_no)
            ->where('employee_no', $request_examination_user_info->employee_no)
            ->where('status', '0')
            ->where('logdel', 0)
            ->first();

            $examination_user_info = [
            'disqualification_control_no'  => $request_examination_user_info->disqualification_control_no,
            'employee_no'               => $request_examination_user_info->employee_no,
            'employee_name'             => $request_examination_user_info->employee_name,
            'date_hired'                => $request_examination_user_info->date_hired,
            'created_at'                => date('Y-m-d H:i:s')
        ];

        if($examResult){
            $ExamResultId = $examResult->id;
        }else{
            // Required on a new exam result; a retake keeps the venue saved on the first attempt
            $venueId = $request_examination_user_info->training_venue ?? null;
            if(!$venueId || !$this->venueQuery()->where('id', $venueId)->exists()){
                return response()->json(['hasError' => 1, 'message' => 'Please select a valid Training Venue.'], 422);
            }
            $examination_user_info['training_venue'] = $venueId;
            $examination_user_info['created_at'] = date('Y-m-d H:i:s');
            $ExamResultId = DisqualificationExamResult::insertGetId($examination_user_info);
        }

        $examination_user_details = [
            'exam_result_id'            => $ExamResultId,
            'questionnaire_id'          => $request_examination_questionnaire->id,
            'questionnaire_revision_no' => $request_examination_questionnaire->revision,
            'questionnaire'             => $request->examination_questionnaire,
            'questionnaire_details'     => $request->examination_questionnaire_details,
            'exam_result'               => $request->employee_examination_result,
            'score'                     => $summary->total_score,
            'rating'                    => $summary->percentage,
            'remark'                    => $summary->result,
            'date_examination'          => $request_examination_user_info->date_examination,
            'attempt'                   => $request->attempts,
        ];

        $examination_user_details['created_at'] = date('Y-m-d H:i:s');
        DisqualificationExamResultDetails::insert([
            $examination_user_details
        ]);
        return response()->json($request);
    }
}
