<?php

namespace App\Http\Controllers\PersonnelDisqualification;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;

use Yajra\DataTables\Facades\DataTables;
use App\Model\Disqualification\P1PersonnelDisqualification;
use App\Model\Disqualification\P1EmailRecipients;
use App\Model\Disqualification\P2CounselingReorientation;
use App\Model\Disqualification\P2Reorientation;
use App\Model\Disqualification\P4TheoreticalExam;
use App\Model\Disqualification\P5QcSampleCheck;
use App\Model\Disqualification\P6Monitoring;
use App\Model\Disqualification\P6MonitoringRow;
use App\Model\Disqualification\P6InspectionRow;
use App\Model\Disqualification\P7OverallDisposition;
use App\Model\Disqualification\P7Approver;
use App\Model\Disqualification\P7RejectionLog;

use Carbon\Carbon;

use App\Model\SystemOneHrisSubcon;
use App\Model\DropdownMaster;
use App\Model\DropdownMasterDetails;

use App\Model\Qc\QcSlipEmployee;
use App\Model\QcSlip;

use App\Model\ExamResult;
use App\Model\DisqualificationExamResult;
use App\Model\DisqualificationExamResultDetails;
use App\Model\Questionnaires;

use App\RapidXUser;


class DisqualificationController extends Controller
{
    private function actionButton($class, $icon, $id, $extraClass = '', $approval = false, $remarks = ''){
        $remarksSafe = htmlspecialchars($remarks, ENT_QUOTES, 'UTF-8');
        return "<button type='button' class='btn {$class} btn-sm {$extraClass}' data-id='{$id}' data-approval='{$approval}' data-remarks=\"{$remarksSafe}\">
                    <i class='fa-solid {$icon}'></i>
                </button>";
    }

    public function viewDisqualificationInfo(Request $request){
        $globalUser = session('global_user');
        $user_access = explode(',', $globalUser->user_modules_id);
        // $canAccessDisqualification = in_array(22, $user_access); // with the actual module ID for disqualification

        $disquali_info = P1PersonnelDisqualification::with(['email_recipients',
                                                    'disqualified_personnel_info.qcSlip',
                                                    'disqualified_personnel_info.system_one_hris_emp_info',
                                                    'disqualified_personnel_info.system_one_hris_emp_info',
                                                    'classifications',
                                                    'subclassifications',
                                                    'part2_info',
                                                    'station_name',
                                                    'created_by_info'])
                                                    ->whereNull('deleted_at')->orderBy('id', 'DESC')->get();

        // Part 7 approval state of every Overall Disposition record, loaded once for the whole list (no query per row)
        $approval_by_id = $this->getListApprovalInfo($disquali_info);

                                                    // return $disquali_info[0]->operator_station_name;
        return DataTables::of($disquali_info)
        ->addColumn('action', function($disquali_info) use ($user_access, $globalUser, $approval_by_id){
            $result = "";
            $result .= "<center>";

            // $canManage  = $globalUser && in_array($globalUser->position, [0,1,2,3]);
            // $canReviewCSR  = $globalUser->position == 0 || $globalUser->position == 2; //SuperAdmin & Reviewing Authority only is allowed
            // $canApproveCSR  = $globalUser->position == 0 || $globalUser->position == 3; //SuperAdmin & Approving Authority only is allowed

            $isPending   = $disquali_info->status == self::STATUS_PENDING;
            $isForCounselling = $disquali_info->status == self::STATUS_FOR_COUNSELLING;
            // Training, Examination, QC Sample and Monitoring/Inspection: the record is in Part 3 to 6
            $isInProgress = in_array($disquali_info->status, [self::STATUS_TRAINING, self::STATUS_EXAMINATION, self::STATUS_QC_SAMPLE, self::STATUS_MONITORING]);
            $isOverallDisposition = $disquali_info->status == self::STATUS_DISPOSITION;
            $isCancelled = $disquali_info->status == self::STATUS_CANCELLED;
            // $isDone = $disquali_info->status == self::STATUS_DONE;

            $id = $disquali_info->id;

            if($isPending){
                // if ($canManage) {
                    $result .= $this->actionButton('btn-secondary btnEdit', 'fas fa-edit', $id, 'mr-1');
                    $result .= $this->actionButton('btn-success btnFinalSubmit', 'fas fa-check-square', $id, 'mr-1');
                    // only the user who created the record or an administrator can cancel
                    if($this->canCancel($disquali_info)){
                        $result .= $this->actionButton('btn-danger btnDisable', 'fas fa-ban', $id);
                    }
                // }else{
                //     $result .= $this->actionButton('btn-info btnView', 'fa-eye', $id, 'mr-1');
                // }
            }else if($isForCounselling){
                // if($canReviewCSR){
                    $result .= $this->actionButton('btn-info btnView', 'fas fa-eye', $id, 'mr-1');
                    $result .= $this->actionButton('btn-primary btnEdit', 'fas fa-file-alt', $id, 'mr-1');
                    // $result .= $this->actionButton('btn-secondary btnEdit', 'fas fa-edit', $id, 'mr-1');

                    if($disquali_info->review_info != null){
                        $result .= $this->actionButton('btn-success btnFinalSubmitReview', 'fas fa-check-square', $id, 'mr-1');
                    }
                // }else{
                //     $result .= $this->actionButton('btn-info btnView', 'fas fa-eye', $id, 'mr-1');
                // }
            }else if($isInProgress){
                // if($canReviewCSR){
                    $result .= $this->actionButton('btn-info btnView', 'fas fa-eye', $id, 'mr-1');
                    $result .= $this->actionButton('btn-primary btnEdit', 'fas fa-file-alt', $id, 'mr-1');

                    // Part 6 final submission: shown only after the Day 6 Inspection Result is saved (MH/Technician: after the file is saved)
                    if($disquali_info->status == self::STATUS_MONITORING && $this->getPart6SubmitState($disquali_info)['ready']){
                        $result .= "<div class='mt-1'><button type='button' class='btn btn-success btn-sm btnFinalSubmitPart6' data-id='{$id}' title='Final submission of Part 6'><i class='fas fa-solid fa-lock'></i> Submit Part 6</button></div>";
                    }

                    // if($disquali_info->review_info != null){
                    //     $result .= $this->actionButton('btn-success btnFinalSubmitReview', 'fas fa-check-square', $id, 'mr-1');
                    // }
                // }else{
                //     $result .= $this->actionButton('btn-info btnView', 'fas fa-eye', $id, 'mr-1');
                // }
            }else if($isOverallDisposition){
                // if($canReviewCSR){
                    $result .= $this->actionButton('btn-info btnView', 'fas fa-eye', $id, 'mr-1');
                    $result .= $this->actionButton('btn-primary btnEdit', 'fas fa-file-alt', $id, 'mr-1');

                    if($disquali_info->review_info != null){
                        $result .= $this->actionButton('btn-success btnFinalSubmitReview', 'fas fa-check-square', $id, 'mr-1');
                    }

                    // Part 7 approval label: the selected approver gets an Approve button (opens the record at Part 7), everyone else the badge only
                    if(isset($approval_by_id[$id])){
                        $result .= $this->approvalLabel($approval_by_id[$id], $id);
                    }
                // }else{
                //     $result .= $this->actionButton('btn-info btnView', 'fas fa-eye', $id, 'mr-1');
                // }
            }else if($isCancelled){
                // a cancelled record cannot be reopened: View only
                $result .= $this->actionButton('btn-info btnView', 'fas fa-eye', $id, 'mr-1');
            }else{
                $result .= $this->actionButton('btn-info btnView', 'fas fa-eye', $id, 'mr-1');
            }

            $result .= "</center>";
            return $result;
        })
        ->addColumn('status_label', function($disquali_info){
            $result = "";
            $result .= "<center>";

            $badge_colors = [self::STATUS_PENDING => 'bg-info', self::STATUS_CANCELLED => 'bg-danger', self::STATUS_DONE => 'bg-success'];
            $badge_color = $badge_colors[$disquali_info->status] ?? 'bg-primary'; // statuses 2 to 7: in progress
            $status_name = self::STATUS_NAMES[$disquali_info->status] ?? 'N/A';

            $result .= "<span class='badge rounded-pill " . $badge_color . "'>" . e($status_name) . "</span>";
            $result .= "</center>";

            return $result;
        })
        ->addColumn('disqualified_personnel_name', function($disquali_info) {
            $employee = $disquali_info->disqualified_personnel_info;

            if (!$employee || !$employee->employee_info) {
                return '<center>N/A</center>';
            }

            return '<center>' . $employee->employee_info->EmpName . '</center>';
        })
        ->addColumn('station_label', function($disquali_info){
            return $disquali_info->station_name
                ? '<center>' . $disquali_info->station_name->dropdown_masters_details . '</center>'
                : '<center>N/A</center>';
        })
        ->addColumn('disqualified_date_label', function($disquali_info){
            return $disquali_info->disqualification_date
                ? '<center>' . date('M j, Y', strtotime($disquali_info->disqualification_date)) . '</center>'
                : '<center>N/A</center>';
        })
        ->addColumn('recertification_date_label', function($disquali_info){
            return $disquali_info->recertification_date
                ? '<center>' . date('M j, Y', strtotime($disquali_info->recertification_date)) . '</center>'
                : '<center>N/A</center>';
        })
        ->addColumn('approval_info', function($disquali_info) use ($approval_by_id){
            // null unless the record is in Part 7: state (ongoing / waiting_lqc / rejected), role, name, is_my_turn
            return $approval_by_id[$disquali_info->id] ?? null;
        })
        ->addColumn('part6_ready', function($disquali_info){
            // flag for the list: the final submission button is shown
            return $disquali_info->status == self::STATUS_MONITORING && $this->getPart6SubmitState($disquali_info)['ready'];
        })
        ->rawColumns(['action', 'status_label', 'station_label', 'disqualified_personnel_name', 'disqualified_date_label', 'recertification_date_label'])
        ->make(true);
    }

    // seq of p7_approvers => role name
    private const APPROVER_ROLES = [1 => 'Immediate Superior', 2 => 'Section Head', 3 => 'LQC Head'];

    // Approval state of the list records that are in Overall Disposition (status 7), keyed by record id.
    // ongoing = saved and waiting for the approver whose turn it is; waiting_lqc = not saved yet, or rejected and returned.
    // Done (9) and Cancelled (8) are not in the result.
    private function getListApprovalInfo($records){
        $ids = $records->where('status', self::STATUS_DISPOSITION)->pluck('id')->all();
        if(count($ids) == 0){
            return [];
        }

        $p7_by_id = P7OverallDisposition::whereIn('p1_id', $ids)->get()->keyBy('p1_id');
        $turn_by_id = P7Approver::whereIn('p1_id', $ids)->where('status', 1)->get()->keyBy('p1_id'); // 1 = their turn
        $names = SystemOneHrisSubcon::whereIn('EmpNo', $turn_by_id->pluck('approver_emp_no')->all())->pluck('empname', 'EmpNo');
        $current_emp_no = $this->getCurrentEmpNo();

        $result = [];
        foreach($ids as $id){
            $p7 = $p7_by_id->get($id);
            $turn = $turn_by_id->get($id);
            $info = ['state' => 'waiting_lqc', 'rejected' => $p7 != null && $p7->approval_status == 4, 'role' => null, 'name' => null, 'is_my_turn' => false];

            if($p7 != null && $p7->approval_status == 2 && $turn != null){
                $info['state'] = 'ongoing';
                $info['role'] = self::APPROVER_ROLES[$turn->seq] ?? null;
                $info['name'] = $names->get($turn->approver_emp_no);
                $info['is_my_turn'] = strcasecmp(trim($turn->approver_emp_no), $current_emp_no) == 0;
            }

            $result[$id] = $info;
        }

        return $result;
    }

    // Badge (and for the selected approver, the Approve button) shown in the Action column
    private function approvalLabel($approval, $id){
        if($approval['state'] != 'ongoing'){
            $text = $approval['rejected'] ? 'Rejected: back to LQC Supervisor' : 'Waiting for LQC Supervisor';
            return "<div class='mt-1'><span class='badge bg-secondary'>" . e($text) . "</span></div>";
        }

        $text = 'For Approval: ' . $approval['role'];
        $title = $approval['name'] ? 'Waiting for ' . $approval['name'] : '';
        $result = "<div class='mt-1'><span class='badge bg-warning text-dark' title=\"" . e($title) . "\"><i class='fas fa-hourglass-half'></i> " . e($text) . "</span></div>";

        if($approval['is_my_turn']){
            // btnEdit opens the record, which is at Part 7
            $result .= "<div class='mt-1'><button type='button' class='btn btn-warning btn-sm font-weight-bold btnEdit' data-id='{$id}' title='Open Part 7 to approve or reject'><i class='fas fa-user-check'></i> Approve</button></div>";
        }

        return $result;
    }

    // Category of each sequential training (training_type 1, 2, 3) = the trainer role
    private const TRAINING_CATEGORIES = [
        1 => 'Supervisor',
        2 => 'Engineer',
        3 => 'LQC Supervisor',
    ];

    public function viewTrainings(Request $request){
        $globalUser = session('global_user');
        $user_access = explode(',', $globalUser->user_modules_id);
        // $canAccessDisqualification = in_array(22, $user_access); // with the actual module ID for disqualification

        $reorientation_info = P2Reorientation::with([
                                            // 'scope_info',
                                            'trained_by_info',
                                            'created_by_info'])
                                        ->whereNull('deleted_at')
                                        ->where('p2_id', $request->part2_id)
                                        ->orderBy('id', 'ASC')
                                        ->get();

        $training_scopes = DropdownMaster::with('dropdown_master_details')->where('id', 15)->first()->dropdown_master_details->keyBy('id'); //15 = id of Training & Orientation Scopes

        return DataTables::of($reorientation_info)
        ->addColumn('action', function($reorientation_info) use ($user_access, $globalUser){
            $id = $reorientation_info->id;

            $result = "";
            $result .= "<center>";

            // $canManage  = $globalUser && in_array($globalUser->position, [0,1,2,3]);
            // $isPending   = $reorientation_info->status == 1;

            // if($isPending){
                // if ($canManage) {
                    $result .= $this->actionButton('btn-secondary btnEditTraining', 'fas fa-edit', $id, 'mr-1');
                // }
            // }

            $result .= "</center>";
            return $result;
        })
        ->addColumn('category_label', function($reorientation_info) {
            $category = $reorientation_info->training_type;
            $badge_colors = [1 => 'bg-info', 2 => 'bg-warning', 3 => 'bg-primary'];

            $result = "";
            $result .= "<center>";

            if(isset(self::TRAINING_CATEGORIES[$category])){
                $result .= "<span class='badge rounded-pill " . $badge_colors[$category] . "'>" . e(self::TRAINING_CATEGORIES[$category]) . "</span>";
            }
            $result .= "</center>";
            
            return $result;
        })
        ->addColumn('scope_label', function($reorientation_info) use ($training_scopes){
            $scopes = explode(',', $reorientation_info->training_scope);
            $result = "";
            $result .= "<center>";
                foreach ($scopes as $scope) {
                    if (isset($training_scopes[$scope])) {
                        $result .= "<span class='badge rounded-pill bg-primary'>" . e($training_scopes[$scope]->dropdown_masters_details) . "</span> ";
                    }
                }
            $result .= "</center>";
            return $result;
        })
        ->addColumn('trained_by_name', function($reorientation_info) {
            $employee = $reorientation_info->trained_by_info;

            if ($employee == '') {
                return '<center>N/A</center>';
            }

            return '<center>' . $employee->empname . '</center>';
        })
        ->rawColumns(['action', 'category_label', 'scope_label', 'trained_by_name'])
        ->make(true);
    }

    public function addDisqualiPart1(Request $request){
        date_default_timezone_set('Asia/Manila');
        $globalUser = session('global_user');

        $validation = array(
            'employee_name' => 'required',
            'attention_to' => 'required',
            'disqualification_date' => 'required',
            'recertification_date' => 'required',
            'reason_for_disqualification' => 'required',
            'mode_of_defect' => 'required',
            'series_model_name' => 'required',
            'classification' => 'required',
        );

        $data = $request->all();

        $validator = Validator::make($data, $validation);

        if ($validator->fails()) {
            return response()->json(['result' => '0', 'error' => $validator->messages()]);
        }else{
            // Part 1 can only be edited while the record is Pending
            if(isset($request->part1_id)){
                $existing_p1 = P1PersonnelDisqualification::find($request->part1_id);
                if($existing_p1 == null || $existing_p1->status != 1){
                    return response()->json(['result' => '0', 'error' => 'Part 1 is read-only.'], 422);
                }
            }

            DB::beginTransaction();

            try{
                // section of the selected employee's QC slip (e.g. TSF1), used for the control number
                $slip = $this->findSlip($request->employee_name);
                $section = $slip ? $slip->section_category : null;

                $part1_data_array = array(
                    'disqualification_date' => $request->disqualification_date,
                    'disqualified_personnel' => $request->employee_name,
                    'mode_of_defect' => $request->mode_of_defect,
                    'disqualification_reason' => $request->reason_for_disqualification,
                    'recertification_date' => $request->recertification_date,
                    'series_name' => $request->series_model_name,
                    'device_name' => $request->device_name,
                    'station' => $request->station,
                    'section' => $section,
                    // 'designation' => $this->findDesignation($request->employee_name),
                    'classification' => $request->classification,
                    'c1_subclass' => $request->sub_classification,
                    'last_updated_by' => $globalUser->rapidx_emp_id,
                    'updated_at' => date('Y-m-d H:i:s'),
                );

                if(isset($request->part1_id)){ // EDIT
                    $part1_id = $request->part1_id;
                    P1PersonnelDisqualification::where('id', $request->part1_id)->update($part1_data_array);
                }else{ // ADD
                    // generated once, here. Editing the record later never changes the control number.
                    $part1_data_array['status'] = self::STATUS_PENDING;
                    // the creator is set only here: editing the record later must not change who created it
                    $part1_data_array['created_by'] = $globalUser->rapidx_emp_id;
                    $part1_data_array['created_at'] = date('Y-m-d H:i:s');

                    // If the database rejects the number as a duplicate (two users saving at the same time),
                    // calculate it again. Up to 3 tries, then the error is returned.
                    for($try = 1; $try <= 3; $try++){
                        $part1_data_array['control_no'] = $this->generateControlNo($section);

                        try{
                            $part1_id = P1PersonnelDisqualification::insertGetId($part1_data_array);
                            break;
                        }catch(\Illuminate\Database\QueryException $duplicate_error){
                            if($duplicate_error->errorInfo[1] != 1062 || $try == 3){
                                throw $duplicate_error;
                            }
                        }
                    }
                }

                // DELETE OLD HrMemo Email Recipients ON UPDATE
                P1EmailRecipients::where('p1_id', $part1_id)->delete();

                // SAVE NEW HrMemo Email Recipients
                $attention_to = [];

                foreach ($request->attention_to as $attentionToId){
                    $attention_to[] = [
                        'p1_id' => $part1_id,
                        'rapidx_id' => $attentionToId,
                        'type' => 'to'
                    ];
                }

                P1EmailRecipients::insert($attention_to);

                DB::commit();
                return $this->savedResponse($part1_id, 'Personnel Disqualification saved successfully.', ['id' => $part1_id]);
            }catch(\Exception $e){
                DB::rollback();
                return $e;
            }
        }
    }

    public function addDisqualiPart2(Request $request){
        date_default_timezone_set('Asia/Manila');
        $globalUser = session('global_user');

        $validation = array(
            'part1_id' => 'required',
            'counselling_date' => 'required',
            'conducted_by' => 'required',
        );

        $data = $request->all();
        $validator = Validator::make($data, $validation);

        if ($validator->fails()) {
            return response()->json(['result' => '0', 'error' => $validator->messages()]);
        }else{
            // Counselling is entered once, and only while the record is in Part 2
            $p1 = P1PersonnelDisqualification::find($request->part1_id);
            $error = $this->checkPart($p1, 2);
            if($error){
                return $error;
            }

            DB::beginTransaction();

            try{
                $part2_data_array = array(
                    'p1_id' => $request->part1_id,
                    'conducted_by' => $request->conducted_by,
                    'counselling_date' => $request->counselling_date,
                    'last_updated_by' => $globalUser->rapidx_emp_id,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                );

                $part2_id = P2CounselingReorientation::insertGetId($part2_data_array);
                $this->changeStatus($p1->id, self::STATUS_TRAINING);

                DB::commit();
                return $this->savedResponse($p1->id, 'Saved successfully.');
            }catch(\Exception $e){
                DB::rollback();
                return $e;
            }
        }
    }

    public function addPart2Training(Request $request){
        date_default_timezone_set('Asia/Manila');
        $globalUser = session('global_user');

        $validation = array(
            'part2_id'        => 'required',
            'training_scope.*' => 'required',
            'trained_by'     => 'required',
            'training_date'   => 'required'
        );

        $data = $request->all();
        $validator = Validator::make($data, $validation);

        if ($validator->fails()) {
            return response()->json(['result' => '0', 'error' => $validator->messages()]);
        }else{
            // The category (1-Supervisor, 2-Engineer, 3-LQC Supervisor) depends on how many trainings are
            // already recorded. Any category sent by the browser is ignored.
            $p2 = P2CounselingReorientation::find($request->part2_id);
            $p1 = $p2 == null ? null : P1PersonnelDisqualification::find($p2->p1_id);
            $error = $this->checkPart($p1, 3);
            if($error){
                return $error;
            }

            DB::beginTransaction();

            $scopes = implode(',', $request->training_scope);
            try{
                // lock the counselling row so two saves at the same time cannot record the same training twice
                P2CounselingReorientation::where('id', $p2->id)->lockForUpdate()->first();

                $trainings_recorded = P2Reorientation::where('p2_id', $p2->id)->whereNull('deleted_at')->count();
                $training_type = $trainings_recorded + 1;

                $training_already_saved = P2Reorientation::where('p2_id', $p2->id)
                    ->where('training_type', $training_type)
                    ->whereNull('deleted_at')
                    ->exists();
                if($training_type > 3 || $training_already_saved){
                    DB::rollback();
                    return response()->json(['result' => '0', 'error' => 'This training is already recorded.'], 422);
                }

                $part2_training_data_array = array(
                    'p2_id' => $request->part2_id,
                    'training_type' => $training_type,
                    'training_scope' => $scopes,
                    'training_date' => $request->training_date,
                    'trained_by'    => $request->trained_by,
                    'last_updated_by' => $globalUser->rapidx_emp_id,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                );

                // if(isset($request->part2_training_id)){ // EDIT
                //     $part2_training_id = $request->part2_training_id;
                //     P2Reorientation::where('id', $request->part2_training_id)->update($part2_training_data_array);
                // }else{
                    // ADD
                    P2Reorientation::insert($part2_training_data_array);

                    $new_status = $training_type + 1; // p2.status: 1 = counselling saved, +1 for every training
                    P2CounselingReorientation::where('id', $request->part2_id)->update(['status' => $new_status]);

                    if($training_type == 3){ // third training recorded: the record moves to Part 4
                        $this->changeStatus($p1->id, self::STATUS_EXAMINATION);
                    }
                // }

                DB::commit();
                return $this->savedResponse($p1->id, 'Saved successfully.', ['new_status' => $new_status]);
            }catch(\Exception $e){
                DB::rollback();
                return $e;
            }
        }
    }

    public function getDisqualificationById(Request $request){
        $disqualification = P1PersonnelDisqualification::with(['email_recipients',
                                                    'disqualified_personnel_info.qcSlip',
                                                    'disqualified_personnel_info.system_one_hris_emp_info',
                                                    'disqualified_personnel_info.system_one_hris_emp_info',
                                                    'classifications',
                                                    'subclassifications',
                                                    'part2_info',
                                                    'station_name',
                                                    'created_by_info'])
                                                    ->where('id', $request->id)
                                                    ->first();

        $data = $disqualification->toArray();
        $data['part_state'] = $this->getPartState($disqualification);
        $data['training_categories'] = self::TRAINING_CATEGORIES;

        // who cancelled the record and when (the remarks are in cancel_remarks). Only set for status 8.
        $data['cancelled_by_name'] = $disqualification->cancelled_by ? RapidXUser::where('id', $disqualification->cancelled_by)->value('name') : null;
        $data['cancelled_at_label'] = $disqualification->cancelled_at ? date('M j, Y g:i A', strtotime($disqualification->cancelled_at)) : null;

        // the next training is the one after those already recorded (null when all three are recorded)
        $trainings_recorded = $disqualification->part2_info == null
            ? 0
            : P2Reorientation::where('p2_id', $disqualification->part2_info->id)->whereNull('deleted_at')->count();
        $data['training_count'] = $trainings_recorded;
        $data['next_training_category'] = self::TRAINING_CATEGORIES[$trainings_recorded + 1] ?? null;

        return response()->json($data);
    }

    public function updateDisqualificationStatus(Request $request){
        DB::beginTransaction();
        $globalUser = session('global_user');
        date_default_timezone_set('Asia/Manila');

        try {
            $disqualification = P1PersonnelDisqualification::findOrFail($request->id);

            // Changes made from the list: Final Submit (1 -> 2) and Cancel (1 -> 8). Nothing leaves Cancelled.
            // Every other status change happens when a part is saved.
            $allowed_changes = [
                self::STATUS_PENDING => [self::STATUS_FOR_COUNSELLING, self::STATUS_CANCELLED],
            ];
            if(!in_array($request->new_status, $allowed_changes[$disqualification->status] ?? [])){
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'This status change is not allowed.'], 422);
            }

            if($request->new_status == self::STATUS_CANCELLED){
                if(trim((string) $request->remarks) == ''){
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => 'Remarks are required to cancel.'], 422);
                }
                if(!$this->canCancel($disqualification)){
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => 'Only the user who created the record or an administrator can cancel it.'], 403);
                }

                P1PersonnelDisqualification::where('id', $disqualification->id)->update([
                    'cancel_remarks' => $request->remarks,
                    'cancelled_by' => $globalUser->rapidx_emp_id,
                    'cancelled_at' => date('Y-m-d H:i:s'),
                ]);
            }

            $this->changeStatus($disqualification->id, (int) $request->new_status);
            $disqualification->status = (int) $request->new_status;

            DB::commit(); // ✅ commit here

            return response()->json([
                'success' => true,
                'new_status' => $disqualification->status,
                // 'remarks' => $disqualification->remarks,
                'message' => 'Disqualification status updated successfully.'
            ]);
        } catch (\Throwable $e) { // ✅ catch everything including DB errors
            DB::rollBack(); // ✅ rollback only if it fails

            return response()->json([
                'success' => false,
                'message' => 'Failed to update Disqualification status.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getEmailRecipientsDropdownDetails(Request $request){
        $emails = RapidXUser::select('id', 'name', 'email')
                ->whereNotNull('email')
                ->where('user_stat', 1)
                // ->when($request->hr_only == 'true', function ($query) use ($request) {
                //     // return $query->where('department_id', 29); //ALL HRD
                //     return $query->whereIn('employee_number', ['1810', 'T078']); //ESM & GAC only
                // })
                ->get();
        return response()->json($emails);
    }

    public function getEmpDetailsFromCertification(Request $request){
        $cert_emp_details = DB::table('qc_slip_employees')
                ->join('qc_slips', 'qc_slip_employees.qc_slips_id', '=', 'qc_slips.id')
                ->leftJoin('dropdown_master_details as dm_details', 'qc_slip_employees.station_to', '=', 'dm_details.id')
                // ->where('qc_slip_employees.employee_no', 'R131') //for specific employee number
                ->where('qc_slip_employees.deleted_at', null)
                ->where('qc_slips.deleted_at', null)
                // ->where('qc_slips.status', 'OK') //no status filtering for now
                ->select('qc_slips.position_category as position',
                        'qc_slips.section_category as section',
                        'qc_slip_employees.employee_no',
                        'qc_slip_employees.station_to',
                        'qc_slips.series_name',
                        'dm_details.dropdown_masters_details as station_to_name')
                ->get();

        // Get employee numbers from certification result
        $employeeNos = $cert_emp_details
            ->pluck('employee_no')
            ->unique()
            ->values()
            ->toArray();

        // Separate query to System One employee database
        $employeeDetails = QcSlipEmployee::with([
                'system_one_subcon_emp_info',
                'system_one_hris_emp_info'
            ])
            ->whereIn('employee_no', $employeeNos)
            ->get()
            ->keyBy('employee_no');

        //FOR TESTING ONLY
        // $missingEmployeeInfo = $employeeDetails
        //     ->filter(function ($employee) {
        //         return !$employee->employee_info;
        //     })
        //     ->keys()
        //     ->values();

        // dd($missingEmployeeInfo);

        // Group certification records
        $grouped = $cert_emp_details
            ->groupBy('employee_no')
            ->map(function ($records, $employeeNo) use ($employeeDetails) {

                $first = $records->first();

                $employeeRecord = $employeeDetails->get($employeeNo);

                return [
                    'employee_no' => $employeeNo,
                    // 'employee_name' => $employeeRecord ? $employeeRecord->employee_info->EmpName : null,
                    'employee_name' => ($employeeRecord && $employeeRecord->employee_info)
                                        ? $employeeRecord->employee_info->EmpName
                                        : null,
                    'position' => $first->position,
                    'section' => $first->section,
                    'stations' => $records
                        ->map(function ($record) {
                            return [
                                'station_to' => $record->station_to,
                                'station_to_name' => $record->station_to_name,
                            ];
                        })
                        ->unique('station_to')
                        ->values(),
                    'series_name' => $records
                        ->map(function ($record) {
                            return [
                                'series_name' => $record->series_name,
                            ];
                        })
                        ->unique('series_name')
                        ->values()
                ];
            })
            ->values();

        return response()->json($grouped);
    }

    public function getModeOfDefect(Request $request){
        $modesOfDefect = DropdownMaster::with(['dropdown_master_details'])
                ->where('id', 14) // actual ID for Mode of Defect
                ->get();

        return response()->json($modesOfDefect->first()->dropdown_master_details);
    }

    public function getClassification(Request $request){
        $classifications = DropdownMaster::with(['dropdown_master_details'])
                ->where('id', 12) // actual ID for Classification
                ->get();

        return response()->json($classifications->first()->dropdown_master_details);
    }

    //clark
    public function getExamination(Request $request){
        $examinations = ExamResult::with(['exam_result_details_info' => function ($query) {
                                        $query->where('status', 0)
                                            ->where('logdel', 0)
                                            ->with(['questionnaires_info' => function ($q) {          // relation on exam result details model
                                                $q->where('category', 0)->where('status', 0)->where('logdel', 0)->orderBy('created_at', 'desc');
                                            }]);
                                    }])
                                    ->where('employee_no', $request->employee_no)
                                    ->where('status', 0)
                                    ->where('logdel', 0)
                                    ->get();

        return response()->json($examinations);
    }

    // type => DropdownMaster id
    // for dependent dropdowns, map the parent value => id instead
    private const DROPDOWN_MAP = [
        'classification'     => 12,
        'sub_classification' => [       // depends on the ?sub_class= value
            'subclass1' => 13,
        ],
        'mode_of_defect'     => 14,
        'training_scope'   => 15,
    ];

    private function resolveId(string $type, ?string $subClass = null): ?int {
        $entry = self::DROPDOWN_MAP[$type] ?? null;

        // dependent dropdown: look up by the parent value
        if (is_array($entry)) {
            return $entry[$subClass] ?? null;
        }

        return $entry;
    }

    public function getDropdownFromMaster(Request $request){
        $request->validate(['type' => 'required|string']);

        $masterId = $this->resolveId($request->type, $request->sub_class);

        if (!$masterId) {
            return response()->json([]);
        }

        $master = DropdownMaster::with('dropdown_master_details')->find($masterId);

        return response()->json($master ? $master->dropdown_master_details : []);
    }

    public function getDropdownFromSystemone(Request $request){
        $request->validate(['type' => 'required|string']);

        // $systemoneId = $this->resolveId($request->type, $request->sub_class);

        // if (!$systemoneId) {
        //     return response()->json([]);
        // }

        // $systemone_info = SystemOneHrisSubcon::find($systemoneId);
        $systemone_info = SystemOneHrisSubcon::get();
        // where('Department', 'like', $request->depertment . '%')
        // where('Position', 'like', $request->depertment . '%')

        return response()->json($systemone_info ? $systemone_info : []);
    }

    // =====================================================================
    // STATUS <-> PART MAPPING. The status is stored as a number (1 to 9) in p1_personnel_disqualifications.status.
    //   1 Pending                              -> Part 1
    //   2 For Counselling                      -> Part 2
    //   3 Training & Orientation               -> Part 3
    //   4 Examination Result                   -> Part 4
    //   5 QC Sample Check Result               -> Part 5 (skipped for MH and Technician: 4 goes straight to 6)
    //   6 Monitoring Result, Inspection Result -> Part 6
    //   7 Overall Disposition                  -> Part 7
    //   8 Cancelled, 9 Done                    -> final states with no part of their own, every part is shown read-only
    // The same mapping is in PersonnelDisqualification.js (STATUS_TO_PART).
    // =====================================================================
    private const STATUS_PENDING = 1;
    private const STATUS_FOR_COUNSELLING = 2;
    private const STATUS_TRAINING = 3;
    private const STATUS_EXAMINATION = 4;
    private const STATUS_QC_SAMPLE = 5;
    private const STATUS_MONITORING = 6;
    private const STATUS_DISPOSITION = 7;
    private const STATUS_CANCELLED = 8;
    private const STATUS_DONE = 9;

    // id => name, used for the list page badges
    private const STATUS_NAMES = [
        1 => 'Pending',
        2 => 'For Counselling',
        3 => 'Training & Orientation',
        4 => 'Examination Result',
        5 => 'QC Sample Check Result',
        6 => 'Monitoring Result, Inspection Result',
        7 => 'Overall Disposition',
        8 => 'Cancelled',
        9 => 'Done',
    ];

    // Cancelled and Done show every part (1 to 7), read-only.
    private const STATUS_TO_PART = [1 => 1, 2 => 2, 3 => 3, 4 => 4, 5 => 5, 6 => 6, 7 => 7, 8 => 7, 9 => 7];

    // user_level_id of the users who may cancel any record (1 = Super User, the same level HrMemoController treats as admin)
    private const ADMIN_USER_LEVELS = [1];

    // Only the user who created the record, or an administrator, can cancel it
    private function canCancel($p1){
        $globalUser = session('global_user');

        return $p1->created_by == $globalUser->rapidx_emp_id || in_array($globalUser->user_level_id, self::ADMIN_USER_LEVELS);
    }

    private function isAdmin(){
        return in_array(session('global_user')->user_level_id, self::ADMIN_USER_LEVELS);
    }

    private function getPartState($p1){
        $designation = $this->getDesignationGroup($p1);
        $part5_applies = in_array($designation, ['operator', 'inspector']);

        return [
            'current_part' => self::STATUS_TO_PART[$p1->status] ?? 1,
            'locked' => in_array($p1->status, [self::STATUS_CANCELLED, self::STATUS_DONE]),
            'skipped_parts' => $part5_applies ? [] : [5],
            'designation' => $designation,
        ];
    }

    // Every status change goes through here.
    private function changeStatus($p1_id, $new_status){
        P1PersonnelDisqualification::where('id', $p1_id)->update(['status' => $new_status]);
    }

    // Returns an error response when the part cannot be saved right now, otherwise null.
    private function checkPart($p1, $part){
        if($p1 == null){
            return response()->json(['result' => '0', 'error' => 'Record not found.'], 404);
        }

        $state = $this->getPartState($p1);

        if(in_array($part, $state['skipped_parts'])){
            $message = 'Part '.$part.' does not apply to this designation.';
        }else if($state['locked'] || $part < $state['current_part']){
            $message = 'Part '.$part.' is read-only.';
        }else if($part > $state['current_part']){
            $message = 'Part '.$part.' is not available yet.';
        }else{
            return null;
        }

        return response()->json(['result' => '0', 'error' => $message], 422);
    }

    private function savedResponse($p1_id, $msg, $extra = []){
        $p1 = P1PersonnelDisqualification::find($p1_id);

        return response()->json(array_merge([
            'result' => 1,
            'msg' => $msg,
            'status' => $p1->status,
            'part_state' => $this->getPartState($p1),
        ], $extra));
    }

    private function errorResponse($message, $code = 422){
        return response()->json(['result' => '0', 'error' => $message], $code);
    }

    // First QC slip row of the employee (same first record the employee dropdown uses)
    private function findSlip($employee_no){
        return DB::table('qc_slip_employees')
            ->join('qc_slips', 'qc_slip_employees.qc_slips_id', '=', 'qc_slips.id')
            ->where('qc_slip_employees.employee_no', $employee_no)
            ->whereNull('qc_slip_employees.deleted_at')
            ->whereNull('qc_slips.deleted_at')
            ->orderBy('qc_slip_employees.id')
            ->select('qc_slips.position_category', 'qc_slips.section_category')
            ->first();
    }

    // qc_slips.position_category of the employee
    private function findDesignation($employee_no){
        $slip = $this->findSlip($employee_no);

        return $slip ? $slip->position_category : null;
    }

    // Control No: PD-<section>-<mmyy>-<count>
    // count = the highest count used by the same section in the same fiscal year (April to March) + 1.
    // The control numbers of the records are read, including cancelled and soft-deleted ones, so a number is never reused.
    // Call it inside a transaction. The read locks the matching rows, so a second save waits for this one
    // and then sees its number (a normal read would keep the transaction's old snapshot).
    private function generateControlNo($section){
        $section_code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $section));
        if($section_code == ''){
            $section_code = 'NA';
        }

        $fiscal_year = (int) date('n') >= 4 ? (int) date('Y') : (int) date('Y') - 1; // 2026 = April 2026 to March 2027

        // the 12 mmyy values of this fiscal year: 0426 ... 1226, 0127 ... 0327
        $months = [];
        for($month = 4; $month <= 12; $month++){
            $months[] = sprintf('%02d%02d', $month, $fiscal_year % 100);
        }
        for($month = 1; $month <= 3; $month++){
            $months[] = sprintf('%02d%02d', $month, ($fiscal_year + 1) % 100);
        }

        // exact match: PD-TSF1-... never matches TSF10, and numbers that do not fit this format are ignored
        $pattern = '^PD-'.$section_code.'-('.implode('|', $months).')-[0-9]+$';

        $max_count = DB::table('p1_personnel_disqualifications') // not the model: soft-deleted records must count too
            ->where('control_no', 'REGEXP', $pattern)
            ->lockForUpdate()
            ->max(DB::raw("CAST(SUBSTRING_INDEX(control_no, '-', -1) AS UNSIGNED)"));

        return 'PD-'.$section_code.'-'.date('my').'-'.str_pad($max_count + 1, 3, '0', STR_PAD_LEFT);
    }

    private function getDesignationGroup($p1){
        $position = $p1->designation;
        if($position == null){ // records saved before the designation column existed
            $position = $this->findDesignation($p1->disqualified_personnel);
        }

        $position = strtolower((string) $position);
        if(strpos($position, 'operator') !== false){
            return 'operator';
        }else if(strpos($position, 'inspector') !== false){
            return 'inspector';
        }else if($position == 'mh' || strpos($position, 'material handler') !== false){
            return 'mh';
        }else if(strpos($position, 'technician') !== false){
            return 'technician';
        }
        return '';
    }

    // Employee number of the logged-in RapidX user (used for the approver check)
    private function getCurrentEmpNo(){
        $globalUser = session('global_user');
        $rapidx_user = RapidXUser::find($globalUser->rapidx_emp_id);
        $emp_no = $rapidx_user ? $rapidx_user->employee_number : $globalUser->rapidx_emp_no;

        return trim((string) $emp_no);
    }

    private function toDateTime($value){
        return $value ? Carbon::parse($value)->format('Y-m-d H:i:s') : null;
    }

    private function toLocalDateTime($value){
        return $value ? Carbon::parse($value)->format('Y-m-d\TH:i') : null;
    }

    private function rowIsBlank($row){
        foreach((array) $row as $value){
            if(trim((string) $value) !== ''){
                return false;
            }
        }
        return true;
    }

    // Validation failure in the same shape the other endpoints use
    private function validationError($validator){
        return response()->json(['result' => '0', 'error' => $validator->messages()]);
    }

    // ---------------------------------------------------------------------
    // Read all saved data of Parts 4 to 7 + the current part state
    // ---------------------------------------------------------------------
    public function getDisqualiParts(Request $request){
        $p1 = P1PersonnelDisqualification::find($request->id);
        if($p1 == null){
            return $this->errorResponse('Record not found.', 404);
        }

        $p4 = P4TheoreticalExam::where('p1_id', $p1->id)->first();
        $p5 = P5QcSampleCheck::where('p1_id', $p1->id)->first();
        $p6 = P6Monitoring::where('p1_id', $p1->id)->first();
        $p7 = P7OverallDisposition::where('p1_id', $p1->id)->first();

        $part4 = null;
        if($p4 != null){
            $part4 = [
                'exam_result_id' => $p4->exam_result_id,
                'exam_no' => $p4->exam_no,
                'first_take' => [
                    'result' => $p4->first_result,
                    'incharged' => $p4->first_incharged,
                    'date_time' => $this->toLocalDateTime($p4->first_date),
                ],
                'second_take' => $p4->second_details_id == null ? null : [
                    'result' => $p4->second_result,
                    'incharged' => $p4->second_incharged,
                    'date_time' => $this->toLocalDateTime($p4->second_date),
                ],
            ];
        }

        $part5 = null;
        if($p5 != null){
            $part5 = [
                'qc_first_ok' => $p5->first_ok,
                'qc_first_ng' => $p5->first_ng,
                'qc_first_certified_by' => $p5->first_certified_by,
                'qc_first_date' => $this->toLocalDateTime($p5->first_date),
                'qc_second_ok' => $p5->second_ok,
                'qc_second_ng' => $p5->second_ng,
                'qc_second_certified_by' => $p5->second_certified_by,
                'qc_second_date' => $this->toLocalDateTime($p5->second_date),
                'qc_overall_result' => $p5->overall_result,
            ];
        }

        return response()->json([
            'employee_no' => $p1->disqualified_personnel,
            'part_state' => $this->getPartState($p1),
            'current_emp_no' => $this->getCurrentEmpNo(),
            'part4' => $part4,
            'part5' => $part5,
            'part6' => $this->getPart6Data($p1, $p6),
            'part7' => $this->getPart7Data($p1, $p7),
        ]);
    }

    private function getPart6Data($p1, $p6){
        $days = [];
        $monitoring_rows = P6MonitoringRow::where('p1_id', $p1->id)->orderBy('day_no')->orderBy('row_no')->get();
        foreach($monitoring_rows as $row){
            $days[$row->day_no][] = [
                'date' => $row->monitor_date,
                'time' => $row->monitor_time ? substr($row->monitor_time, 0, 5) : null,
                'po_series' => $row->po_series,
                'sample' => $row->sample,
                'accept' => $row->accept,
                'reject' => $row->reject,
                'mode_of_defect' => $row->mode_of_defect,
                'qc_inspector' => $row->qc_inspector,
            ];
        }

        $inspection_days = [];
        $inspection_rows = P6InspectionRow::where('p1_id', $p1->id)->orderBy('day_no')->orderBy('row_no')->get();
        foreach($inspection_rows as $row){
            $inspection_days[$row->day_no][] = [
                'part_name' => $row->part_name,
                'lot_no' => $row->lot_no,
                'lot_qty_ipqc' => $row->lot_qty_ipqc,
                'sample_iqc_oqc' => $row->sample_iqc_oqc,
                'accept' => $row->accept,
                'reject' => $row->reject,
                'mode_of_defect' => $row->mode_of_defect,
                'qc_inspector' => $row->qc_inspector,
                'qc_date' => $row->qc_date,
            ];
        }

        return [
            'employee_quality_card' => $p6 ? $p6->employee_quality_card : null,
            'spot_audit_report' => $p6 ? $p6->spot_audit_report : null,
            'file_saved' => $p6 != null && !empty($p6->employee_quality_card), // MH and Technician: saved once
            'submitted' => $p6 != null && $p6->submitted_at != null,
            'bypass_day_limit' => $p1->bypass_day_limit == 1,
            'is_admin' => $this->isAdmin(),
            'days' => (object) $days,
            'inspection_days' => (object) $inspection_days,
            'progress' => $this->getPart6Progress($p1->id),
        ];
    }

    private function getPart7Data($p1, $p7){
        if($p7 == null){
            return null;
        }

        $approvers = P7Approver::where('p1_id', $p1->id)->orderBy('seq')->get();
        $latest_rejection = P7RejectionLog::where('p1_id', $p1->id)->orderBy('id', 'desc')->first();

        $emp_nos = $approvers->pluck('approver_emp_no')->all();
        if($latest_rejection != null){
            $emp_nos[] = $latest_rejection->approver_emp_no;
        }
        $emp_names = SystemOneHrisSubcon::whereIn('EmpNo', $emp_nos)->pluck('empname', 'EmpNo');

        $user_ids = $approvers->pluck('acted_by')->all();
        $user_ids[] = $p7->lqc_supervisor_by;
        if($latest_rejection != null){
            $user_ids[] = $latest_rejection->rejected_by;
        }
        $user_names = RapidXUser::whereIn('id', array_filter($user_ids))->pluck('name', 'id');

        $current_emp_no = $this->getCurrentEmpNo();

        $approver_list = $approvers->map(function ($approver) use ($p7, $emp_names, $user_names, $current_emp_no) {
            return [
                'seq' => $approver->seq,
                'approver_emp_no' => $approver->approver_emp_no,
                'approver_name' => $emp_names->get($approver->approver_emp_no),
                'status' => $approver->status,
                'acted_at' => $approver->acted_at ? Carbon::parse($approver->acted_at)->format('M j, Y g:i A') : null,
                'acted_by_name' => $user_names->get($approver->acted_by),
                'remarks' => $approver->remarks,
                // only the selected approver, and only on their turn
                'can_act' => $p7->approval_status == 2
                    && $approver->status == 1
                    && strcasecmp(trim($approver->approver_emp_no), $current_emp_no) == 0,
            ];
        })->values();

        $rejection = null;
        if($latest_rejection != null){
            $rejection = [
                'approver_name' => $emp_names->get($latest_rejection->approver_emp_no),
                'rejected_by_name' => $user_names->get($latest_rejection->rejected_by),
                'rejected_at' => Carbon::parse($latest_rejection->rejected_at)->format('M j, Y g:i A'),
                'remarks' => $latest_rejection->remarks,
            ];
        }

        return [
            'disposition' => $p7->disposition,
            'recertified_date' => $p7->recertified_date,
            'transfer_date' => $p7->transfer_date,
            'approval_status' => $p7->approval_status,
            'can_edit' => $p1->status == self::STATUS_DISPOSITION && $this->approvalIsOpen($p7),
            'lqc_supervisor_name' => $user_names->get($p7->lqc_supervisor_by),
            'lqc_supervisor_at' => $p7->lqc_supervisor_at ? Carbon::parse($p7->lqc_supervisor_at)->format('M j, Y g:i A') : null,
            'approvers' => $approver_list,
            'latest_rejection' => $rejection,
        ];
    }

    // The LQC Supervisor can change Part 7 only before it is sent for approval (none saved yet or 1-Draft) and after a rejection
    private function approvalIsOpen($p7){
        return in_array($p7->approval_status, [1, 4]);
    }

    // ---------------------------------------------------------------------
    // PART 4: Examination Result (recording only, data comes from the exam module)
    // ---------------------------------------------------------------------
    public function getDisqualiExams(Request $request){
        $exams = DisqualificationExamResult::where('employee_no', $request->employee_no)
            ->where('status', 0)
            ->where('logdel', 0)
            ->whereHas('exam_result_details_info', function ($query) {
                // $query->where('status', 0)->where('logdel', 0)->where('exam_result_status', 1); //comment for now
                $query->where('status', 0)->where('logdel', 0)->whereIn('exam_result_status', [0, 1]);
            })
            ->get();

        return response()->json($exams->map(function ($exam) {
            return ['id' => $exam->id, 'text' => $exam->disqualification_control_no];
        })->values());
    }

    // First take = attempt 1, second take = attempt 2 (reviewed attempts only)
    private function getExamTakes($exam_result_id){
        $details = DisqualificationExamResultDetails::where('exam_result_id', $exam_result_id)
            ->where('status', 0)
            ->where('logdel', 0)
            ->where('exam_result_status', 1)
            ->orderBy('attempt')
            ->get();

        $takes = [];
        foreach([1 => 'first_take', 2 => 'second_take'] as $attempt => $key){
            $row = $details->firstWhere('attempt', $attempt);

            if($row == null){
                $takes[$key] = null;
                continue;
            }

            // the exam module keeps the date and the submit time separately
            $exam_date = $row->date_examination ? Carbon::parse($row->date_examination) : Carbon::parse($row->created_at);
            $takes[$key] = [
                'details_id' => $row->id,
                'result' => stripos((string) $row->remark, 'passed') !== false ? 1 : 0,
                'date_time' => $exam_date->format('Y-m-d').'T'.Carbon::parse($row->created_at)->format('H:i'),
            ];
        }

        return $takes;
    }

    public function getDisqualiExamData(Request $request){
        $exam = DisqualificationExamResult::where('id', $request->exam_result_id)->where('status', 0)->where('logdel', 0)->first();
        if($exam == null){
            return $this->errorResponse('Exam not found.', 404);
        }

        return response()->json(array_merge([
            'exam_result_id' => $exam->id,
            'exam_no' => $exam->disqualification_control_no,
        ], $this->getExamTakes($exam->id)));
    }

    public function saveDisqualiPart4(Request $request){
        date_default_timezone_set('Asia/Manila');
        $globalUser = session('global_user');

        $validator = Validator::make($request->all(), [
            'part1_id' => 'required',
            'exam_result_id' => 'required',
            'first_incharged' => 'required',
        ]);
        if($validator->fails()){
            return $this->validationError($validator);
        }

        $p1 = P1PersonnelDisqualification::find($request->part1_id);
        $error = $this->checkPart($p1, 4);
        if($error){
            return $error;
        }

        // the exam must belong to the disqualified employee
        $exam = DisqualificationExamResult::where('id', $request->exam_result_id)
            ->where('employee_no', $p1->disqualified_personnel)
            ->where('status', 0)
            ->where('logdel', 0)
            ->first();
        if($exam == null){
            return $this->errorResponse('Examination not found for this employee.');
        }

        // the exam values are read from the exam module, not from the browser.
        // Single-take exam (no reviewed attempt 2): $second is null, so any Second Take value sent is ignored and stored empty below.
        $takes = $this->getExamTakes($exam->id);
        $first = $takes['first_take'];
        $second = $takes['second_take'];

        if($first == null){
            return $this->errorResponse('This examination has no reviewed first take.');
        }
        if($second != null && empty($request->second_incharged)){
            return $this->errorResponse('Second take In-Charge is required.');
        }

        DB::beginTransaction();

        try{
            P4TheoreticalExam::create([
                'p1_id' => $p1->id,
                'exam_result_id' => $exam->id,
                'exam_no' => $exam->disqualification_control_no,
                'first_details_id' => $first['details_id'],
                'first_result' => $first['result'],
                'first_incharged' => $request->first_incharged,
                'first_date' => $this->toDateTime($first['date_time']),
                'second_details_id' => $second ? $second['details_id'] : null,
                'second_result' => $second ? $second['result'] : null,
                'second_incharged' => $second ? $request->second_incharged : null,
                'second_date' => $second ? $this->toDateTime($second['date_time']) : null,
                'last_updated_by' => $globalUser->rapidx_emp_id,
            ]);

            // Part 5 only applies to Operator and QC Inspector: MH and Technician go straight to Part 6
            $part5_applies = in_array($this->getDesignationGroup($p1), ['operator', 'inspector']);
            $this->changeStatus($p1->id, $part5_applies ? self::STATUS_QC_SAMPLE : self::STATUS_MONITORING);

            DB::commit();
            return $this->savedResponse($p1->id, 'Examination Result saved.');
        }catch(\Exception $e){
            DB::rollback();
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    // ---------------------------------------------------------------------
    // PART 5: QC Sample Check Result (Operator and QC Inspector only, recording only)
    // ---------------------------------------------------------------------
    public function saveDisqualiPart5(Request $request){
        date_default_timezone_set('Asia/Manila');
        $globalUser = session('global_user');

        $validator = Validator::make($request->all(), [
            'part1_id' => 'required',
            'qc_first_ok' => 'required|integer|min:0|max:10',
            'qc_first_ng' => 'required|integer|min:0|max:10',
            'qc_first_certified_by' => 'required',
            'qc_first_date' => 'required|date',
            'qc_second_ok' => 'nullable|integer|min:0|max:10',
            'qc_second_ng' => 'nullable|integer|min:0|max:10',
            'qc_second_certified_by' => 'required_with:qc_second_ok,qc_second_ng',
            'qc_second_date' => 'required_with:qc_second_ok,qc_second_ng|nullable|date',
            'qc_overall_result' => 'required|in:0,1',
        ]);
        if($validator->fails()){
            return $this->validationError($validator);
        }

        if($request->qc_first_ok + $request->qc_first_ng > 10 || $request->qc_second_ok + $request->qc_second_ng > 10){
            return $this->errorResponse('OK + NG cannot be more than 10 pcs.');
        }

        $p1 = P1PersonnelDisqualification::find($request->part1_id);
        $error = $this->checkPart($p1, 5);
        if($error){
            return $error;
        }

        DB::beginTransaction();

        try{
            P5QcSampleCheck::create([
                'p1_id' => $p1->id,
                'first_ok' => $request->qc_first_ok,
                'first_ng' => $request->qc_first_ng,
                'first_certified_by' => $request->qc_first_certified_by,
                'first_date' => $this->toDateTime($request->qc_first_date),
                'second_ok' => $request->qc_second_ok,
                'second_ng' => $request->qc_second_ng,
                'second_certified_by' => $request->qc_second_certified_by,
                'second_date' => $this->toDateTime($request->qc_second_date),
                'overall_result' => $request->qc_overall_result, // recording only, no routing
                'last_updated_by' => $globalUser->rapidx_emp_id,
            ]);
            $this->changeStatus($p1->id, self::STATUS_MONITORING);

            DB::commit();
            return $this->savedResponse($p1->id, 'QC Sample Check Result saved.');
        }catch(\Exception $e){
            DB::rollback();
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    // ---------------------------------------------------------------------
    // PART 6: Monitoring Result & Inspection Result
    // One Save per day saves both blocks of the day together. Days are saved in order, once each,
    // and only one day per calendar day. A save never changes the status.
    // The final submission (button in the list) moves the record to Part 7 and locks the part.
    // ---------------------------------------------------------------------
    // One row per record. insertOrIgnore + lock: two blocks saved at the same time cannot create two rows,
    // and each block only writes its own columns, so one save never erases the other.
    private function getP6($p1_id){
        DB::table('p6_monitorings')->insertOrIgnore([
            'p1_id' => $p1_id,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return P6Monitoring::where('p1_id', $p1_id)->lockForUpdate()->first();
    }

    // The server date. TEST ONLY: set PART6_TEST_DAY_OFFSET to 1, 2, 3 ... to pretend that days have passed
    // (Day 2 test = 1, Day 3 test = 2 ...). Put it back to 0 after testing, or delete it and its use in part6Today().
    private const PART6_TEST_DAY_OFFSET = 0;

    private function part6Today(){
        date_default_timezone_set('Asia/Manila');

        return date('Y-m-d', strtotime('+'.self::PART6_TEST_DAY_OFFSET.' days'));
    }

    // Which days are saved. next_day is the day that can be saved next (7 = all six days are saved).
    private function getPart6Progress($p1_id){
        $monitoring_days = DB::table('p6_monitoring_rows')->where('p1_id', $p1_id)->distinct()->pluck('day_no')->all();
        $inspection_days = DB::table('p6_inspection_rows')->where('p1_id', $p1_id)->distinct()->pluck('day_no')->all();
        $last_day = max(array_merge([0], $monitoring_days, $inspection_days));

        $saved_on = null;
        if($last_day > 0){
            $saved_on = max(
                (string) DB::table('p6_monitoring_rows')->where('p1_id', $p1_id)->where('day_no', $last_day)->max('saved_on'),
                (string) DB::table('p6_inspection_rows')->where('p1_id', $p1_id)->where('day_no', $last_day)->max('saved_on')
            );
        }

        return [
            'monitoring_days' => $monitoring_days,
            'inspection_days' => $inspection_days,
            'last_day' => $last_day,
            'next_day' => $last_day + 1,
            'saved_today' => $saved_on != null && $saved_on == $this->part6Today(),
        ];
    }

    // Final submission needs the Day 6 Inspection Result (Monitoring and Inspection save together).
    // MH and Technician only need the Employee Quality Card. Used by the list button and by the submit endpoint.
    private $part6_submit_cache = [];

    private function getPart6SubmitState($p1){
        if(isset($this->part6_submit_cache[$p1->id])){
            return $this->part6_submit_cache[$p1->id];
        }

        $group = $this->getDesignationGroup($p1);
        $p6 = P6Monitoring::where('p1_id', $p1->id)->first();
        $progress = $this->getPart6Progress($p1->id);
        $reason = 'Day 6 not yet updated';

        if($group == 'operator'){
            $ready = in_array(6, $progress['inspection_days']);
        }else if($group == 'inspector'){
            $ready = $p6 != null && !empty($p6->spot_audit_report) && in_array(6, $progress['inspection_days']);
        }else if($group == 'mh' || $group == 'technician'){
            $ready = $p6 != null && !empty($p6->employee_quality_card);
            $reason = 'Employee Quality Card not yet saved';
        }else{
            $ready = false;
            $reason = 'Designation not recognized';
        }

        return $this->part6_submit_cache[$p1->id] = ['ready' => $ready, 'reason' => $reason];
    }

    // Saves an uploaded Part 6 file and removes the file it replaces
    private function storePart6File($request, $p6, $p1_id, $field){
        $file = $request->file($field);
        $folder = 'public/disqualification/'.$p1_id.'/'.$field;
        $filename = time().'_'.preg_replace('/[^A-Za-z0-9\.\-_]/', '_', $file->getClientOriginalName());

        Storage::putFileAs($folder, $file, $filename);
        if(!empty($p6->$field)){
            Storage::delete($folder.'/'.$p6->$field);
        }
        $p6->$field = $filename;
    }

    // One Save per day: the Monitoring Result and the Inspection Result of the day are saved together in one transaction.
    public function saveDisqualiPart6(Request $request){
        date_default_timezone_set('Asia/Manila');
        $globalUser = session('global_user');

        $validator = Validator::make($request->all(), [
            'part1_id' => 'required',
            'day' => 'nullable|integer|min:1|max:6',
            'monitoring.*.*.date' => 'nullable|date',
            'monitoring.*.*.time' => 'nullable|date_format:H:i',
            'monitoring.*.*.po_series' => 'nullable|string|max:255',
            'monitoring.*.*.sample' => 'nullable|string|max:255',
            'monitoring.*.*.accept' => 'nullable|integer|min:0',
            'monitoring.*.*.reject' => 'nullable|integer|min:0',
            'monitoring.*.*.mode_of_defect' => 'nullable|string|max:255',
            'monitoring.*.*.qc_inspector' => 'nullable|string|max:255',
            'inspection.*.*.part_name' => 'nullable|string|max:255',
            'inspection.*.*.lot_no' => 'nullable|string|max:255',
            'inspection.*.*.lot_qty_ipqc' => 'nullable|integer|min:0',
            'inspection.*.*.sample_iqc_oqc' => 'nullable|integer|min:0',
            'inspection.*.*.accept' => 'nullable|integer|min:0',
            'inspection.*.*.reject' => 'nullable|integer|min:0',
            'inspection.*.*.mode_of_defect' => 'nullable|string|max:255',
            'inspection.*.*.qc_inspector' => 'nullable|string|max:255',
            'inspection.*.*.qc_date' => 'nullable|date',
        ]);
        if($validator->fails()){
            return $this->validationError($validator);
        }

        $p1 = P1PersonnelDisqualification::find($request->part1_id);
        $error = $this->checkPart($p1, 6);
        if($error){
            return $error;
        }

        $group = $this->getDesignationGroup($p1);
        if(!in_array($group, ['operator', 'inspector', 'mh', 'technician'])){
            return $this->errorResponse('The designation of this record is not recognized.');
        }

        $field = $group == 'inspector' ? 'spot_audit_report' : 'employee_quality_card';
        if($group != 'operator' && $request->hasFile($field)){
            $file_validator = Validator::make($request->all(), [
                $field => 'file|mimes:pdf,png,jpg,jpeg,xls,xlsx,doc,docx|max:5120',
            ]);
            if($file_validator->fails()){
                return $this->validationError($file_validator);
            }
        }

        $now = date('Y-m-d H:i:s');
        $today = $this->part6Today();

        DB::beginTransaction();

        try{
            // The lock makes two saves of the same record wait for each other, so the checks below stay true
            $p6 = $this->getP6($p1->id);

            // MH and Technician: no days, only the Employee Quality Card, saved once
            if($group == 'mh' || $group == 'technician'){
                if(!empty($p6->employee_quality_card)){
                    DB::rollback();
                    return $this->errorResponse('The Employee Quality Card is already saved and cannot be changed.');
                }
                if(!$request->hasFile($field)){
                    DB::rollback();
                    return $this->errorResponse('Please upload the Employee Quality Card.');
                }

                $this->storePart6File($request, $p6, $p1->id, $field);
                $p6->monitoring_saved_at = $now;
                $p6->last_updated_by = $globalUser->rapidx_emp_id;
                $p6->save();

                DB::commit();
                return $this->savedResponse($p1->id, 'Employee Quality Card saved.');
            }

            // Operator and QC Inspector: one day per save, in order, once each, one day per calendar day
            // (the admin switch of this record skips only the calendar day rule; read from the database on every save)
            $progress = $this->getPart6Progress($p1->id);
            $bypass = P1PersonnelDisqualification::where('id', $p1->id)->value('bypass_day_limit') == 1;
            $day = (int) $request->day;

            if($progress['next_day'] > 6){
                DB::rollback();
                return $this->errorResponse('All 6 days are already saved.');
            }
            if($day >= 1 && $day <= $progress['last_day']){
                DB::rollback();
                return $this->errorResponse('Day '.$day.' is already saved and cannot be changed.');
            }
            if($day != $progress['next_day']){
                DB::rollback();
                return $this->errorResponse('Day '.($day > 0 ? $day : '?').' cannot be saved. Save Day '.$progress['next_day'].' first.');
            }
            if($progress['saved_today'] && !$bypass){
                DB::rollback();
                return $this->errorResponse('Day '.$progress['last_day'].' was saved today. Day '.$day.' opens tomorrow.');
            }

            // Monitoring Result (Operator): at least 1 sample, at most 10 rows
            $monitoring_rows = [];
            if($group == 'operator'){
                $day_rows = (array) $request->input('monitoring.'.$day, []);
                if(count($day_rows) > 10){
                    DB::rollback();
                    return $this->errorResponse('Day '.$day.' can have at most 10 monitoring rows.');
                }

                $has_sample = false;
                foreach($day_rows as $row){
                    if($this->rowIsBlank($row)){
                        continue;
                    }
                    if(trim((string) ($row['sample'] ?? '')) !== ''){
                        $has_sample = true;
                    }

                    $monitoring_rows[] = [
                        'p1_id' => $p1->id,
                        'day_no' => $day,
                        'row_no' => count($monitoring_rows) + 1,
                        'monitor_date' => $row['date'] ?? null,
                        'monitor_time' => $row['time'] ?? null,
                        'po_series' => $row['po_series'] ?? null,
                        'sample' => $row['sample'] ?? null,
                        'accept' => $row['accept'] ?? null,
                        'reject' => $row['reject'] ?? null,
                        'mode_of_defect' => $row['mode_of_defect'] ?? null,
                        'qc_inspector' => $row['qc_inspector'] ?? null,
                        'saved_on' => $today,
                        'saved_by' => $globalUser->rapidx_emp_id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if(!$has_sample){
                    DB::rollback();
                    return $this->errorResponse('Enter at least 1 sample in the Monitoring Result of Day '.$day.'.');
                }
            }

            // Inspection Result (Operator and QC Inspector): at least 1 lot, at most 5 lots per day
            $inspection_rows = [];
            $has_part_name = false;
            foreach((array) $request->input('inspection.'.$day, []) as $row){
                if($this->rowIsBlank($row)){
                    continue;
                }
                if(count($inspection_rows) >= 5){
                    DB::rollback();
                    return $this->errorResponse('Day '.$day.' can have at most 5 lots in the Inspection Result.');
                }
                if(trim((string) ($row['part_name'] ?? '')) !== ''){
                    $has_part_name = true;
                }

                $inspection_rows[] = [
                    'p1_id' => $p1->id,
                    'day_no' => $day,
                    'row_no' => count($inspection_rows) + 1,
                    'part_name' => $row['part_name'] ?? null,
                    'lot_no' => $row['lot_no'] ?? null,
                    'lot_qty_ipqc' => $row['lot_qty_ipqc'] ?? null,
                    'sample_iqc_oqc' => $row['sample_iqc_oqc'] ?? null,
                    'accept' => $row['accept'] ?? null,
                    'reject' => $row['reject'] ?? null,
                    'mode_of_defect' => $row['mode_of_defect'] ?? null,
                    'qc_inspector' => $row['qc_inspector'] ?? null,
                    'qc_date' => $row['qc_date'] ?? null,
                    'saved_on' => $today,
                    'saved_by' => $globalUser->rapidx_emp_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if(!$has_part_name){
                DB::rollback();
                return $this->errorResponse('Enter at least 1 lot with a Part/Product name in the Inspection Result of Day '.$day.'.');
            }

            // QC Inspector: the Spot Audit Report is required on Day 1. On later days a new file replaces it.
            if($group == 'inspector'){
                if(empty($p6->spot_audit_report) && !$request->hasFile($field)){
                    DB::rollback();
                    return $this->errorResponse('Please upload the Line QC Supervisor Spot Audit Report (required on Day 1).');
                }
                if($request->hasFile($field)){
                    $this->storePart6File($request, $p6, $p1->id, $field);
                }
            }

            if(count($monitoring_rows) > 0){
                P6MonitoringRow::insert($monitoring_rows);
            }
            P6InspectionRow::insert($inspection_rows);

            $p6->monitoring_saved_at = $now;
            $p6->inspection_saved_at = $now;
            $p6->last_updated_by = $globalUser->rapidx_emp_id;
            $p6->save();

            DB::commit();
            return $this->savedResponse($p1->id, 'Day '.$day.' saved.');
        }catch(\Exception $e){
            DB::rollback();
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    // Admin only: turns the "one day per calendar day" rule off/on for this record. Only while Part 6 is open (status 6).
    public function setDisqualiPart6Bypass(Request $request){
        date_default_timezone_set('Asia/Manila');
        $globalUser = session('global_user');

        $validator = Validator::make($request->all(), [
            'part1_id' => 'required',
            'bypass' => 'required|in:0,1',
        ]);
        if($validator->fails()){
            return $this->validationError($validator);
        }

        if(!$this->isAdmin()){
            return $this->errorResponse('Only an administrator can change the day limit bypass.', 403);
        }

        $p1 = P1PersonnelDisqualification::find($request->part1_id);
        $error = $this->checkPart($p1, 6);
        if($error){
            return $error;
        }

        // the status condition keeps this from changing a record that was submitted a moment ago
        $updated = P1PersonnelDisqualification::where('id', $p1->id)->where('status', self::STATUS_MONITORING)->update([
            'bypass_day_limit' => (int) $request->bypass,
            'bypass_changed_by' => $globalUser->rapidx_emp_id,
            'bypass_changed_at' => date('Y-m-d H:i:s'),
        ]);
        if(!$updated){
            return $this->errorResponse('Part 6 is read-only.');
        }

        return $this->savedResponse($p1->id, $request->bypass == 1 ? 'Day limit bypass is ON.' : 'Day limit bypass is OFF.');
    }

    // Final submission (button in the list): needs the Day 6 Inspection Result saved. Moves the record to Part 7 (status 6 -> 7).
    public function submitDisqualiPart6(Request $request){
        date_default_timezone_set('Asia/Manila');
        $globalUser = session('global_user');

        $validator = Validator::make($request->all(), ['part1_id' => 'required']);
        if($validator->fails()){
            return $this->validationError($validator);
        }

        $p1 = P1PersonnelDisqualification::find($request->part1_id);
        $error = $this->checkPart($p1, 6);
        if($error){
            return $error;
        }

        $submit_state = $this->getPart6SubmitState($p1);
        if(!$submit_state['ready']){
            return $this->errorResponse('Part 6 cannot be submitted yet: '.$submit_state['reason'].'.');
        }

        $p6 = P6Monitoring::where('p1_id', $p1->id)->first();

        DB::beginTransaction();

        try{
            $p6->update([
                'submitted_at' => date('Y-m-d H:i:s'),
                'submitted_by' => $globalUser->rapidx_emp_id,
                'last_updated_by' => $globalUser->rapidx_emp_id,
            ]);
            $this->changeStatus($p1->id, self::STATUS_DISPOSITION);

            DB::commit();
            return $this->savedResponse($p1->id, 'Part 6 submitted.');
        }catch(\Exception $e){
            DB::rollback();
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    // ---------------------------------------------------------------------
    // PART 7: Overall Disposition + sequential approval
    // ---------------------------------------------------------------------

    // One save: Overall Disposition + the three approvers. It sends the record for approval (the chain starts at the Immediate Superior).
    // The user who saves is recorded as the LQC Supervisor.
    public function saveDisqualiPart7(Request $request){
        date_default_timezone_set('Asia/Manila');
        $globalUser = session('global_user');

        $validator = Validator::make($request->all(), [
            'part1_id' => 'required',
            'disposition' => 'required|in:1,2,3',
            'recertified_date' => 'required_if:disposition,1|nullable|date',
            'transfer_date' => 'required_if:disposition,2|nullable|date',
            'immediate_superior' => 'required',
            'section_head' => 'required',
            'lqc_head' => 'required',
        ], [
            'immediate_superior.required' => 'Select the Immediate Superior.',
            'section_head.required' => 'Select the Section Head.',
            'lqc_head.required' => 'Select the LQC Head.',
        ]);
        if($validator->fails()){
            return $this->validationError($validator);
        }

        $p1 = P1PersonnelDisqualification::find($request->part1_id);
        $error = $this->checkPart($p1, 7);
        if($error){
            return $error;
        }

        $selected = [1 => $request->immediate_superior, 2 => $request->section_head, 3 => $request->lqc_head];
        foreach($selected as $emp_no){
            if(!SystemOneHrisSubcon::where('EmpNo', $emp_no)->exists()){
                return $this->errorResponse('An approver was not found in the employee list.');
            }
        }

        DB::beginTransaction();

        try{
            // the lock and the check inside the transaction: a record that is already in approval cannot be saved again
            $p7 = P7OverallDisposition::where('p1_id', $p1->id)->lockForUpdate()->first();
            if($p7 != null && !$this->approvalIsOpen($p7)){
                DB::rollback();
                return $this->errorResponse('Part 7 can no longer be changed.');
            }

            $now = date('Y-m-d H:i:s');

            P7OverallDisposition::updateOrCreate(['p1_id' => $p1->id], [
                'disposition' => $request->disposition,
                'recertified_date' => $request->disposition == 1 ? $request->recertified_date : null,
                'transfer_date' => $request->disposition == 2 ? $request->transfer_date : null,
                'approval_status' => 2,
                'submitted_at' => $now,
                'lqc_supervisor_by' => $globalUser->rapidx_emp_id,
                'lqc_supervisor_at' => $now,
                'last_updated_by' => $globalUser->rapidx_emp_id,
            ]);

            // after a rejection the chain restarts with the newly selected approvers
            P7Approver::where('p1_id', $p1->id)->delete();
            foreach($selected as $seq => $emp_no){
                P7Approver::create([
                    'p1_id' => $p1->id,
                    'seq' => $seq,
                    'approver_emp_no' => $emp_no,
                    'status' => $seq == 1 ? 1 : 0, // 1-Pending (their turn), 0-Waiting
                ]);
            }

            DB::commit();
            return $this->savedResponse($p1->id, 'Part 7 saved and sent for approval.');
        }catch(\Exception $e){
            DB::rollback();
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    // Call inside a transaction. Locks the rows, then checks the status, the order and who is acting.
    private function checkApproverTurn($p1, $seq){
        $p7 = P7OverallDisposition::where('p1_id', $p1->id)->lockForUpdate()->first();
        $approvers = P7Approver::where('p1_id', $p1->id)->orderBy('seq')->lockForUpdate()->get();
        $approver = $approvers->firstWhere('seq', $seq);

        if($p7 == null || $p7->approval_status != 2 || $approver == null){
            return ['error' => 'This record is not waiting for approval.'];
        }

        // sequential order: every earlier approver must have approved
        $earlier_not_approved = $approvers->where('seq', '<', $seq)->where('status', '!=', 2)->count();
        if($approver->status != 1 || $earlier_not_approved > 0){
            return ['error' => 'It is not this approver\'s turn yet.'];
        }

        // only the selected approver can act
        if(strcasecmp(trim($approver->approver_emp_no), $this->getCurrentEmpNo()) != 0){
            return ['error' => 'Only the selected approver can approve or reject.'];
        }

        return ['error' => null, 'p7' => $p7, 'approver' => $approver];
    }

    public function approveDisquali(Request $request){
        date_default_timezone_set('Asia/Manila');
        $globalUser = session('global_user');

        $validator = Validator::make($request->all(), [
            'part1_id' => 'required',
            'seq' => 'required|in:1,2,3',
        ]);
        if($validator->fails()){
            return $this->validationError($validator);
        }

        $p1 = P1PersonnelDisqualification::find($request->part1_id);
        $error = $this->checkPart($p1, 7);
        if($error){
            return $error;
        }

        DB::beginTransaction();

        try{
            $turn = $this->checkApproverTurn($p1, (int) $request->seq);
            if($turn['error'] != null){
                DB::rollback();
                return $this->errorResponse($turn['error']);
            }

            $turn['approver']->update([
                'status' => 2,
                'acted_by' => $globalUser->rapidx_emp_id,
                'acted_at' => date('Y-m-d H:i:s'),
            ]);

            if($request->seq < 3){
                // the next approver's turn
                P7Approver::where('p1_id', $p1->id)->where('seq', $request->seq + 1)->update(['status' => 1]);
            }else{
                // LQC Head approved: the record is Done (status 9)
                $turn['p7']->update(['approval_status' => 3]);
                $this->changeStatus($p1->id, self::STATUS_DONE);
            }

            DB::commit();
            return $this->savedResponse($p1->id, 'Approved.');
        }catch(\Exception $e){
            DB::rollback();
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    // A rejection sends the record back to the LQC Supervisor and restarts the chain on resubmit
    public function rejectDisquali(Request $request){
        date_default_timezone_set('Asia/Manila');
        $globalUser = session('global_user');

        $validator = Validator::make($request->all(), [
            'part1_id' => 'required',
            'seq' => 'required|in:1,2,3',
            'remarks' => 'required|string|max:1000',
        ]);
        if($validator->fails()){
            return $this->validationError($validator);
        }

        $p1 = P1PersonnelDisqualification::find($request->part1_id);
        $error = $this->checkPart($p1, 7);
        if($error){
            return $error;
        }

        DB::beginTransaction();

        try{
            $turn = $this->checkApproverTurn($p1, (int) $request->seq);
            if($turn['error'] != null){
                DB::rollback();
                return $this->errorResponse($turn['error']);
            }

            $now = date('Y-m-d H:i:s');

            $turn['approver']->update([
                'status' => 3,
                'acted_by' => $globalUser->rapidx_emp_id,
                'acted_at' => $now,
                'remarks' => $request->remarks,
            ]);

            // history: never overwritten
            P7RejectionLog::create([
                'p1_id' => $p1->id,
                'seq' => $request->seq,
                'approver_emp_no' => $turn['approver']->approver_emp_no,
                'rejected_by' => $globalUser->rapidx_emp_id,
                'rejected_at' => $now,
                'remarks' => $request->remarks,
            ]);

            $turn['p7']->update(['approval_status' => 4]);

            DB::commit();
            return $this->savedResponse($p1->id, 'Rejected. The record is back to the LQC Supervisor.');
        }catch(\Exception $e){
            DB::rollback();
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    // public function getDropdownFromMaster(Request $request){
    //     $type = $request->type;

    //     $dropdown = DropdownMaster::with(['dropdown_master_details'])
    //             ->where('type', $type)
    //             ->get();

    //     return response()->json($dropdown->first()->dropdown_master_details);
    // }
    // public function getEmpNoDropdownDetails(Request $request){
    //     $hrisQuery = "
    //         SELECT
    //             pkid,
    //             EmpNo,
    //             1 AS emp_type
    //         FROM tbl_EmployeeInfo
    //         WHERE EmpStatus = 1
    //     ";

    //     $subconQuery = "
    //         SELECT
    //             pkid,
    //             EmpNo,
    //             2 AS emp_type
    //         FROM tbl_EmployeeInfo
    //         WHERE EmpStatus = 1
    //     ";

    //     $hris = DB::connection('mysql_systemone')->select($hrisQuery);
    //     $subcon = DB::connection('mysql_subcon')->select($subconQuery);

    //     $merged = array_merge($hris, $subcon);

    //     return response()->json($merged);
    // }

    // public function getEmployeeDetails(Request $request){
    //     $empNo = $request->employee_number;

    //     $hrisQuery = "
    //         SELECT
    //             'db_hris' AS source,
    //             CONCAT(tbl_EmployeeInfo.FirstName, ' ', tbl_EmployeeInfo.LastName) AS EmpName,
    //             tbl_EmployeeInfo.DateHired,
    //             CONCAT_WS(' - ', tbl_Training.PeriodFrom, tbl_Training.PeriodTo) AS fromto,
    //             tbl_Training.Venue,
    //             vw_Trainee.Remarks,
    //             tbl_Training.Title,
    //             tbl_Position.Position AS Position,
    //             tbl_Department.Department AS Department,
    //             tbl_Section.Section AS Section,
    //             tbl_Division.Division AS Division
    //         FROM vw_Trainee
    //         INNER JOIN tbl_EmployeeInfo ON vw_Trainee.fkEmployee = tbl_EmployeeInfo.pkid AND tbl_EmployeeInfo.EmpStatus = 1
    //         INNER JOIN tbl_Position ON tbl_EmployeeInfo.fkPosition = tbl_Position.pkid
    //         INNER JOIN tbl_Section ON tbl_EmployeeInfo.fkSection = tbl_Section.pkid
    //         INNER JOIN tbl_Department ON tbl_EmployeeInfo.fkDepartment = tbl_Department.pkid
    //         INNER JOIN tbl_Division ON tbl_EmployeeInfo.fkDivision = tbl_Division.pkid
    //         INNER JOIN tbl_Training ON vw_Trainee.fkTraining = tbl_Training.pkid
    //     ";

    //     $subconQuery = "
    //         SELECT
    //             'db_subcon' AS source,
    //             CONCAT(tbl_EmployeeInfo.FirstName, ' ', tbl_EmployeeInfo.LastName) AS EmpName,
    //             tbl_EmployeeInfo.DateHired,
    //             CONCAT_WS(' - ', tbl_Training.PeriodFrom, tbl_Training.PeriodTo) AS fromto,
    //             tbl_Training.Venue,
    //             COALESCE(vw_Trainee.Remarks, 'No Record') AS Remarks,
    //             tbl_Training.Title,
    //             tbl_Position.Position AS Position,
    //             tbl_Department.Department AS Department,
    //             tbl_Section.Section AS Section,
    //             tbl_Division.Division AS Division
    //         FROM tbl_EmployeeInfo
    //         LEFT JOIN db_hris.vw_Trainee ON vw_Trainee.fkEmployee = tbl_EmployeeInfo.pkid AND tbl_EmployeeInfo.EmpStatus = 1
    //         LEFT JOIN db_hris.tbl_Training ON vw_Trainee.fkTraining = tbl_Training.pkid
    //         INNER JOIN db_hris.tbl_Position ON tbl_EmployeeInfo.fkPosition = tbl_Position.pkid
    //         INNER JOIN db_hris.tbl_Section ON tbl_EmployeeInfo.fkSection = tbl_Section.pkid
    //         INNER JOIN db_hris.tbl_Department ON tbl_EmployeeInfo.fkDepartment = tbl_Department.pkid
    //         INNER JOIN db_hris.tbl_Division ON tbl_EmployeeInfo.fkDivision = tbl_Division.pkid
    //     ";

    //     $trainingVenueQuery = "
    //         SELECT
    //             Venue
    //         FROM tbl_training_venue
    //         WHERE Venue != '' AND logdel = 0
    //         ORDER BY Venue ASC
    //     ";

    //     // CASE 1: Employee number exists
    //     // if (!empty($empNo)) {

    //         $training_venue = DB::connection('mysql_systemone')->select($trainingVenueQuery);

    //         $hris = DB::connection('mysql_systemone')
    //             ->select($hrisQuery . " WHERE tbl_EmployeeInfo.EmpNo = ? AND tbl_EmployeeInfo.EmpStatus = 1 LIMIT 1", [$empNo]);
                

    //         if (!empty($hris)) {
    //             return response()->json([
    //                 'emp_details' => $hris,
    //                 'training_venue' => $training_venue
    //             ]);
    //         }

    //         // fallback to subcon
    //         $subcon = DB::connection('mysql_subcon')
    //             ->select($subconQuery . " WHERE tbl_EmployeeInfo.EmpNo = ? AND tbl_EmployeeInfo.EmpStatus = 1 LIMIT 1", [$empNo]);

    //         return response()->json([
    //             'emp_details' => $subcon,
    //             'training_venue' => $training_venue
    //         ]);
    //     // }
    // }
}
