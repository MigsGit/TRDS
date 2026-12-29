<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

use Yajra\DataTables\Facades\DataTables;
use Barryvdh\DomPDF\Facade\Pdf;
// use DataTables;
// use PDF;

use App\Model\RapidXUser;
use App\Model\TrainingRequest;
use App\Model\WAQuestionnaires;
use App\Model\WAQuestionnaireDetails;
use App\Model\TrainingRequestDetails;

use App\Model\WAExamResult;
use App\Model\WAExamResultDetails;

class WAExaminationResultController extends Controller
{
    public function wa_viewExamResult(){
        $exam_results = WAQuestionnaires::where('status', 0)->where('logdel', 0)->get();

        return DataTables::of($exam_results)
        ->addColumn('action', function($exam_result){
            $result =   '<center>';

            // if($exam_result->status == 0){
            //     $result .=  '<div class="btn-group">';
            //     $result .=  '   <button type="button" class="btn btn-dark dropdown-toggle btn-sm" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Action">';
            //     $result .=  '   <i class="fa fa-cog"></i>';
            //     $result .=  '</button>';
            //     $result .=  '<div class="dropdown-menu dropdown-menu-right">';
            //     $result .=  '   <button type="button" class="btn text-center dropdown-item wa_actionQuestionnaireDetailsForExamResult" questionnaire-id="' . $exam_result->id . '" questionnaire-revision="' . $exam_result->revision . '" questionnaire-exam_title="' . $exam_result->exam_title . '" data-toggle="modal" data-target="#wa_modalExamResult" title="Exam Results"><i class="fa fa-list-ul"></i> Details</button>';
            //     $result .=  '   <button type="button" class="btn text-center dropdown-item actionChangeQuestionnaireStatusForExamResult" questionnaire-id="' . $exam_result->id . '" status="1" data-toggle="modal" data-target="#modalChangeQuestionnaireStatus" title="Deactivate Questionnaire"><i class="fa fa-ban"></i> Inactive</button>';
            //     $result .=  '</button>';
            // }else{
            //     $result .= '<button type="button" class="btn btn-warning btn-sm text-center actionChangeQuestionnaireStatusForExamResult" questionnaire-id="' . $exam_result->id . '" status="0" data-toggle="modal" data-target="#modalChangeQuestionnaireStatus" title="Activate Questionnaire"><i class="fas fa-redo"></i></button>';
            // }

            $result .= '<button type="button" class="btn btn-dark btn-sm wa_actionQuestionnaireDetailsForExamResult" questionnaire-id="' . $exam_result->id . '" questionnaire-revision="' . $exam_result->revision . '" questionnaire-exam_title="' . $exam_result->exam_title . '" data-toggle="modal" data-target="#wa_modalExamResult" title="Exam Results"><i class="fa fa-list-ul"></i> Details</button>';
            $result .= '</center>';
            return $result;
        })

        ->addColumn('status', function($exam_result){
            $result = "";
            if($exam_result->status == 0){
                $result .= '<center><span class="badge badge-pill badge-success">Active</span></center>';
            }else{
                $result .= '<center><span class="badge badge-pill badge-danger">Inactive</span></center>';
            }
            return $result;
        })

        ->rawColumns(['action','status'])
        ->make(true);
    }

    public function wa_viewExamResultDetails(Request $request){
        $rapidx_user_id = $_SESSION['rapidx_user_id'];

        $exam_result_details = WAExamResultDetails::with(['exam_result_info'])
            ->whereHas('exam_result_info', function($q) use ($request) {
                $q->where('exam_result_status', $request->examStatus)
                ->where('questionnaire_id', $request->questionnaireId)
                ->where('questionnaire_revision_no', $request->questionnaireRevision)
                ->where('status', 0)
                ->where('logdel', 0);
            })
            ->where('status', 0)
            ->where('logdel', 0)
            ->orderBy('created_at', 'asc')
            ->get();

        return DataTables::of($exam_result_details)
        ->addColumn('action', function($exam_result_detail) use($rapidx_user_id){
            $result =   '<center>';
            if($exam_result_detail->exam_result_status == 0){
                $result .= '<button type="button" class="btn btn-warning btn-sm text-center wa_actionEmployeeExamResult" exam_result_details-id="' . $exam_result_detail->id . '" data-toggle="modal" data-target="#wa_modalEmployeeExamResult" title="Exam Results"><i class="fa fa-list-ul"></i> Details</button>';
            }else{
                $result .= '<a  href="wa_view_pdf_examination_result/' . $exam_result_detail->id . '"
                                class="btn btn-dark btn-sm"
                                target="_blank"
                                title="View Exam Results">
                                <i class="fa fa-eye"></i> View Exam
                            </a>';
            }

            if($rapidx_user_id == '211' || $rapidx_user_id == '965' || $rapidx_user_id == '973' || $rapidx_user_id == '976'|| $rapidx_user_id == '76'){
                $result .= '<br>
                    <button
                        type="button"
                        class="btn btn-info btn-sm text-center mt-2 wa_actionChangeExaminationDate"
                        examinationResultDetails-id="' . $exam_result_detail->id . '"
                        examinationResultDetails-examination_date="' . $exam_result_detail->date_examination . '"
                        data-toggle="modal"
                        data-target="#wa_modalChangeExaminationDate"
                        title="Change Examination Date">
                        <i class="fas fa-calendar"></i>
                    </button>';

                    $result .= '
                        <button
                            type="button"
                            class="btn btn-danger btn-sm text-center mt-2 wa_actionChangeExamResultStatus"
                            examinationResultDetails-id="' . $exam_result_detail->id . '"
                            status="1"
                            data-toggle="modal"
                            data-target="#wa_modalChangeExamResultStatus"
                            title="Delete record">
                            <i class="fas fa-trash"></i>
                        </button>';
            }

            $result .= '</center>';
            return $result;
        })

        ->addColumn('exam_taken', function ($exam_result_details) {
            static $attempts = [];

            $employeeNo = $exam_result_details->exam_result_info->employee_no;

            if (!isset($attempts[$employeeNo])) {
                $attempts[$employeeNo] = 1;
            } else {
                $attempts[$employeeNo]++;
            }

            $badge = $this->wa_computeRating($exam_result_details) == 100 ? 'success' : 'danger';

            $result = '
                <center>
                    <span class="badge badge-pill badge-' . $badge . '">
                        Attempt ' . $attempts[$employeeNo] . '
                    </span>
                </center>
            ';
            return $result;
        })

        // Same computation as the PDF so the table and PDF always match
        ->editColumn('rating', function($exam_result_detail){
            return $this->wa_computeRating($exam_result_detail);
        })
        ->editColumn('remark', function($exam_result_detail){
            return $this->wa_computeRating($exam_result_detail) == 100 ? 'Passed' : 'Failed';
        })

        ->addColumn('employee_no', function($exam_result_detail){
            $result = "";
            $result .= '<center>' . $exam_result_detail->exam_result_info->employee_no . '</center>';
            return $result;
        })

        ->addColumn('employee_name', function($exam_result_detail){
            $result = "";
            $result .= '<center>' . $exam_result_detail->exam_result_info->employee_name . '</center>';
            return $result;
        })

        ->rawColumns(['action', 'exam_taken', 'employee_no', 'employee_name'])
        ->make(true);
    }

    // Percentage computed from actual scores / total points (mirrors examination_result_pdf)
    private function wa_computeRating($detail){
        $questions = json_decode($detail->exam_result, true);
        $totalPoints = (float) ($questions['summary']['total_points'] ?? 0);
        $totalScore = (float) $detail->identification_essay_score + (float) $detail->score;
        return $totalPoints > 0 ? round(($totalScore / $totalPoints) * 100, 2) : 0;
    }

    public function wa_getEmployeeExamResultById(Request $request){
        date_default_timezone_set('Asia/Manila');
        $exam_result_details = WAExamResultDetails::with(['exam_result_info'])
            ->where('id', $request->examResultDetailsId)
            ->first();

        return response()->json($exam_result_details);
    }

    public function wa_updateExamScoreForEmployee(Request $request){
        date_default_timezone_set('Asia/Manila');
        // return $request;
        // $total_score = floatval($request->wa_score) + floatval($request->wa_manual_score);
        $exam_result_details = WAExamResultDetails::where('id', $request->wa_exam_result_details_id)
            ->update([
                'identification_essay_score' => $request->wa_manual_score,
                'rating' => $request->wa_rating,
                'remark' => $request->wa_remark,
                'exam_result_status' =>'1',
                'updated_at' => now(),
            ]);

        // Email the immediate superior(s) once the result is submitted, only for a failed 1st/2nd take
        if ($request->wa_remark === 'Failed') {
            try {
                $this->wa_sendTakeNotice($request->wa_exam_result_details_id);
            } catch (\Throwable $e) {
                \Log::error('WA take notice email failed: ' . $e->getMessage());
            }
        }

        return response()->json($exam_result_details);
    }

    private function wa_sendTakeNotice($detailsId)
    {
        $detail = WAExamResultDetails::with(['exam_result_info'])->where('id', $detailsId)->first();
        $attempt = (int) ($detail->attempt ?? 0);
        $ordinals = [1 => '1st', 2 => '2nd'];
        if (!$detail || !$detail->exam_result_info || !isset($ordinals[$attempt])) {
            return;
        }

        $examResult = $detail->exam_result_info;
        $superiorIds = json_decode((string) $examResult->immediate_superior, true);
        if (!is_array($superiorIds) || count($superiorIds) === 0) {
            return;
        }

        $recipients = RapidXUser::whereIn('employee_number', $superiorIds)
            ->whereNotNull('email')
            ->get(['name', 'email']);
        if ($recipients->isEmpty()) {
            return;
        }

        $questionnaire = WAQuestionnaires::find($detail->questionnaire_id);
        $examTitle = $questionnaire->exam_title ?? '';

        $takesSummary = WAExamResultDetails::where('exam_result_id', $detail->exam_result_id)
            ->where('questionnaire_id', $detail->questionnaire_id)
            ->where('logdel', 0)
            ->where('exam_result_status', 1)
            ->orderBy('attempt')
            ->get(['attempt', 'remark'])
            ->map(function ($t) {
                return 'Take ' . $t->attempt . ': ' . $t->remark;
            })->implode(', ');

        $data = [
            'takeLabel'      => $ordinals[$attempt],
            'recipientNames' => $recipients->pluck('name')->implode(', '),
            'employeeName'   => $examResult->employee_name,
            'employeeNo'     => $examResult->employee_no,
            'examTitle'      => $examTitle,
            'position'       => $questionnaire->position ?? '',
            'takesSummary'   => $takesSummary,
            'result'         => 'Failed',
            'date'           => date('F d, Y', strtotime($detail->date_examination)),
        ];

        $to = $recipients->pluck('email')->unique()->values()->all();
        $subject = 'TRDSv2 Work Assignment Exam: ' . $ordinals[$attempt] . ' take notice (' . $examTitle . ') - ' . $examResult->employee_name;

        Mail::send('mail.wa_exam_take_notice', $data, function ($message) use ($to, $subject) {
            $message->to($to);
            $message->cc(['kcalcantara@pricon.ph']);
            $message->subject($subject);
        });
    }

    public function wa_viewPdfExaminationResult($id){
        $exam_result_detail =
            WAExamResultDetails::with(['exam_result_info'])
                ->where('id', $id)
                ->where('exam_result_status', 1)
                ->where('status', 0)
                ->where('logdel', 0)
                ->get();
                // return $exam_result_detail;
        $take_exam =  $exam_result_detail->count();

        $questionnaire_info = json_decode($exam_result_detail[0]->questionnaire, true);
        $questions = json_decode($exam_result_detail[0]->exam_result, true);
        // return $questionnaire_info;

        $pdf = Pdf::loadView('wa_theoretical_exam.examination_result_pdf', [
            'examResultDetails' => $exam_result_detail,
            'questionnaireInfo' => $questionnaire_info,
            'questions' => $questions,
            'takeExam' => $take_exam
        ]);

        return $pdf->stream('exam_result_' . $exam_result_detail[0]->id . '.pdf');
    }

    public function wa_updateExaminationDate(Request $request){
        date_default_timezone_set('Asia/Manila');

        DB::beginTransaction();
        try{
            WAExamResultDetails::where('id', $request->wa_examination_result_detail_id)
                ->update([
                    'date_examination' => $request->wa_examination_date,
                    'updated_at' => now(),
                ]);
            DB::commit();
            return response()->json(['hasError' => 0]);
        }catch (\Exception $e){
            DB::rollback();
            return response()->json(['hasError' => 1, 'exceptionError' => $e]);
        }
    }

    public function wa_changeExamResultStatus(Request $request){
        date_default_timezone_set('Asia/Manila');

        DB::beginTransaction();
        try{
            WAExamResultDetails::where('id', $request->wa_exam_result_details_id)
                ->update([
                    'status' => $request->wa_status,
                    'updated_at' => now(),
                ]);
            DB::commit();
            return response()->json(['hasError' => 0]);
        }catch (\Exception $e){
            DB::rollback();
            return response()->json(['hasError' => 1, 'exceptionError' => $e]);
        }
    }
}