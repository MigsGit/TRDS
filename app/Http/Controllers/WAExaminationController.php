<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

use App\Model\RapidXUser;
use App\Model\TrainingRequest;
use App\Model\SystemOneHrisEmpInfo;
use App\Model\SystemOneSubconEmpInfo;

use App\Model\WAQuestionnaires;
use App\Model\WAQuestionnaireDetails;

use App\Model\WAExamResult;
use App\Model\WAExamResultDetails;

class WAExaminationController extends Controller
{
     public function wa_examDashboard(Request $request){
        $allCategories = WAQuestionnaires::where('status', 0)
            ->where('logdel', 0)
            ->get();

        $examCategories = WAQuestionnaires::where('status', 0)
            ->where('logdel', 0);

        if($request->wa_department){
            $examCategories->where('department', $request->wa_department);
        }else{
            $examCategories->whereRaw('1 = 0');
        }

        $examCategories = $examCategories->get();

        return view('wa_theoretical_exam.examination_dashboard', compact('examCategories', 'allCategories'));
    }

    public function wa_startExam($id, $revision){
        $exam = WAQuestionnaires::where('id', $id)
            ->where('revision', $revision)
            ->firstOrFail();

        $questions = WAQuestionnaireDetails::where('questionnaire_id', $id)
            ->where('revision', $revision)
            ->where('status', 0)
            ->where('logdel', 0)
            ->orderBy('exam_no', 'ASC')
            ->get();

        return view('wa_theoretical_exam.examination', compact('exam', 'questions'));
    }

    public function wa_getExamTrainingRequestControlNo(Request $request){
        date_default_timezone_set('Asia/Manila');
        $get_tr_control_no = TrainingRequest::where('status', '3')
            ->select('ctrl_number','status')
            ->distinct()
            ->orderBy('ctrl_number', 'ASC')
            ->get();

        return response()->json($get_tr_control_no);
    }

    public function wa_getExamTrainingRequestEmployeeNo(Request $request){
        date_default_timezone_set('Asia/Manila');

        // Employees are selected directly (no training request ctrl no. needed)
        $fix = function ($name) {
            return str_replace('Ã±', 'ñ', trim((string) $name));
        };

        $hris = SystemOneHrisEmpInfo::where('EmpStatus', '!=', 'Resigned')
            ->get(['EmpNo', 'EmpName', 'DateHired'])
            ->map(function ($e) use ($fix) {
                return ['emp_no' => $e->EmpNo, 'name' => $fix($e->EmpName), 'date_hired' => $e->DateHired];
            });

        $subcon = SystemOneSubconEmpInfo::get(['EmpNo', 'EmpName', 'DateHired'])
            ->map(function ($e) use ($fix) {
                return ['emp_no' => $e->EmpNo, 'name' => $fix($e->EmpName), 'date_hired' => $e->DateHired];
            });

        $employees = $hris->concat($subcon)
            ->filter(function ($e) { return !empty($e['emp_no']); })
            ->unique('emp_no')
            ->sortBy('emp_no')
            ->values();

        return response()->json($employees);
    }

    public function wa_countExamTrainingRequestExaminationTake(Request $request){
        $detailFilter = function ($q) use ($request) {
            $q->where('questionnaire_id', $request->examTitleId)
            ->where('status', 0)
            ->where('logdel', 0);
        };

        $examResults = WAExamResult::with([
                'exam_result_details_info' => $detailFilter
            ])
            ->where('employee_no', $request->employeeNo)
            ->where('status', 0)
            ->where('logdel', 0)
            ->withCount([
                'exam_result_details_info' => $detailFilter
            ])
            ->get();

        $count = $examResults->sum('exam_result_details_info_count');

        $attemptNumber = $count + 1;

        if ($attemptNumber > 2) {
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

    public function wa_getExamTrainingRequestDetailsByRevisionId(Request $request){
        date_default_timezone_set('Asia/Manila');

        $getQuestionnaireDetails = WAQuestionnaires::with(['questionnaire_details'])->where('id', $request->idRevision[0])
            ->where('revision', $request->idRevision[1])
            ->where('status', 0)
            ->where('logdel', 0)
            ->firstOrFail();

            return response()->json(['getQuestionnaireDetails' => $getQuestionnaireDetails]);
    }


    public function wa_examSubmission(Request $request){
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

        $examResult = WAExamResult::where('employee_no', $request_examination_user_info->employee_no)
            ->where('status', '0')
            ->where('logdel', 0)
            ->first();

            $examination_user_info = [
                        'employee_no'               => $request_examination_user_info->employee_no,
            'employee_name'             => $request_examination_user_info->employee_name,
            'date_hired'                => $request_examination_user_info->date_hired,
            'immediate_superior'        => json_encode($request_examination_user_info->immediate_superior ?? []),
            'created_at'                => date('Y-m-d H:i:s')
        ];

        if($examResult){
            $ExamResultId = $examResult->id;
            $examResult->immediate_superior = $examination_user_info['immediate_superior'];
            $examResult->save();
        }else{
            $examination_user_info['created_at'] = date('Y-m-d H:i:s');
            $ExamResultId = WAExamResult::insertGetId($examination_user_info);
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
        WAExamResultDetails::insert([
            $examination_user_details
        ]);

        return response()->json($request);
    }

    public function wa_searchSuperior(Request $request)
    {
        $term = trim((string) $request->input('q'));

        $users = RapidXUser::where('user_stat', 1)
            ->where(function ($query) use ($term) {
                $query->where('name', 'like', '%' . $term . '%')
                    ->orWhere('employee_number', 'like', '%' . $term . '%')
                    ->orWhere('email', 'like', '%' . $term . '%');
            })
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'employee_number', 'name', 'email'])
            ->map(function ($user) {
                return [
                    'id'   => $user->employee_number ?: $user->id,
                    'text' => str_replace('Ã±', 'ñ', $user->name) . ($user->email ? ' (' . $user->email . ')' : ''),
                ];
            })
            ->values();

        return response()->json(['results' => $users]);
    }

    // Immediate superior(s) already saved for an employee in w_a_exam_results (for auto-fill)
    public function wa_getSavedSuperior(Request $request)
    {
        $examResult = WAExamResult::where('employee_no', $request->input('employee_no'))
            ->where('status', 0)
            ->where('logdel', 0)
            ->first();

        $ids = $examResult ? json_decode((string) $examResult->immediate_superior, true) : [];
        if (!is_array($ids) || count($ids) === 0) {
            return response()->json([]);
        }

        $users = RapidXUser::whereIn('employee_number', $ids)
            ->get(['id', 'employee_number', 'name', 'email'])
            ->map(function ($user) {
                return [
                    'id'   => $user->employee_number ?: $user->id,
                    'text' => str_replace('Ã±', 'ñ', $user->name) . ($user->email ? ' (' . $user->email . ')' : ''),
                ];
            })
            ->values();

        return response()->json($users);
    }
}
