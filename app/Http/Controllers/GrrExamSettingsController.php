<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Model\GrrExamSettings;
use App\Model\GrrSettings;
use App\Model\GrrExamEmployees;
use App\Model\SystemOneHrisEmpInfo;
use App\Model\SystemOneHrisSubcon;
use App\Model\RapidXUser;
use App\Exports\GrrAttributeExport;
use DataTables;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class GrrExamSettingsController extends Controller
{
    //
    public function viewGrrExamGroupings()
    {
        // Logic to view GRR exam groupings
        $grrExamSettings = GrrExamSettings::with(['grrSetting', 'allExamEmployees', 'allExamEmployees.getEmployeeAttribute'])->get();

        // return $grrExamSettings;

        // One lookup for all conducted/checked by names
        $personnelNames = SystemOneHrisEmpInfo::whereIn('EmpNo', $grrExamSettings->pluck('conducted_by')->merge($grrExamSettings->flatMap(function ($exam) { return $exam->checkedByList(); }))->filter()->unique())
            ->get(['EmpNo', 'FirstName', 'LastName'])
            ->mapWithKeys(function ($employee) {
                return [$employee->EmpNo => trim($employee->FirstName . ' ' . $employee->LastName)];
            });

         return DataTables::of($grrExamSettings)
        ->addColumn('conducted_by_name', function ($grrExamSettings) use ($personnelNames) {
            return str_replace('Ã±', 'ñ', $personnelNames[$grrExamSettings->conducted_by] ?? '');
        })
        ->addColumn('checked_by_name', function ($grrExamSettings) use ($personnelNames) {
            return collect($grrExamSettings->checkedByList())->map(function ($empNo) use ($personnelNames) {
                return str_replace('Ã±', 'ñ', $personnelNames[$empNo] ?? '');
            })->filter()->implode(', ');
        })
        ->addColumn('action', function($grrExamSettings){
            $result = "";
            $result .= "<center>";
            $result .= "<button class='btn btn-secondary btn-sm btnEdit mr-1' data-id='$grrExamSettings->id'><i class='fas fa-edit'></i></button>";
            if($grrExamSettings->status == 0){
                $result .= "<button class='btn btn-danger btn-sm btnDisable mr-1' data-id='$grrExamSettings->id'><i class='fas fa-ban'></i></button>";
                // $result .= "<button class='btn btn-primary btn-sm btnViewQuestionnaire' data-grrno='$grrExamSettings->grr_no' data-grrsample='$grrExamSettings->grr_sample' data-id='$grrExamSettings->id'><i class='fas fa-cog'></i></button>";
            }
            else{
                $result .= "<button class='btn btn-success btn-sm btnEnable' data-id='$grrExamSettings->id'><i class='fas fa-undo'></i></button>";
            }
            $result .= "</center>";
            return $result;
        })
        ->addColumn('grr_no_grr_sample', function($grrExamSettings){
            // return $grrExamSettings->grr_no . ' - ' . $grrExamSettings->grr_sample;
            return $grrExamSettings->grrSetting->grr_no . ' - ' . $grrExamSettings->grrSetting->grr_sample;
        })
        ->addColumn('exam_employees', function ($grrExamSettings) {

            $names = $grrExamSettings->allExamEmployees->map(function ($employee) {
                $empName = $employee->getEmployeeAttribute->empname ?? '';
                return str_replace('Ã±', 'ñ', $empName);
            })->implode('<br>');

            return "<center>{$names}</center>";
        })
        ->addColumn('exam_employee_status', function ($grrExamSettings) {

            $employees = $grrExamSettings->allExamEmployees;

            if ($employees->isEmpty()) {
                return '';
            }

            // Everyone finished and not checked yet -> a single "For Checking" badge
            $allFinished = $employees->every(function ($employee) { return (int) $employee->exam_status === 3; });

            if ($allFinished && $employees->every(function ($employee) { return $employee->exam_result === null; })) {
                return "<center><span class='badge rounded-pill bg-info'>For Checking</span></center>";
            }

            // Everyone passed -> a single "Passed" badge
            if ($allFinished && $employees->every(function ($employee) { return (int) $employee->exam_result === 1; })) {
                return "<center><span class='badge rounded-pill bg-success'>Passed</span></center>";
            }

            // Otherwise one status per employee, same order as the Employees column
            $labels = [
                0 => "<span class='badge rounded-pill bg-secondary'>Trial 1</span>",
                1 => "<span class='badge rounded-pill bg-info text-dark'>Trial 2</span>",
                2 => "<span class='badge rounded-pill bg-warning text-dark'>Trial 3</span>",
                3 => "<span class='badge rounded-pill bg-info'>For Checking</span>",
            ];

            $statuses = $employees->map(function ($employee) use ($labels) {
                $status = (int) $employee->exam_status;

                if ($status === 3 && (int) $employee->exam_result === 1) {
                    $label = "<span class='badge rounded-pill bg-success'>Passed - Take " . (int) $employee->take . "</span>";
                } elseif ($status === 3 && (int) $employee->exam_result === 2) {
                    $label = "<span class='badge rounded-pill bg-danger'>Failed</span>";
                } else {
                    $label = $labels[$status] ?? '';
                }

                // A retake after a failed take (the Passed badge already names its take)
                $passed = $status === 3 && (int) $employee->exam_result === 1;

                return (int) $employee->take > 1 && !$passed ? $label . ' <small>(Take ' . (int) $employee->take . ')</small>' : $label;
            })->implode('<br>');

            return "<center>{$statuses}</center>";
        })
        ->addColumn('status_label', function($grrExamSettings){
            $result = "";
            $result .= "<center>";

            if($grrExamSettings->status == 0){
                $result .= "<span class='badge rounded-pill bg-success'>Active</span>";
            }else{
                $result .= "<span class='badge rounded-pill bg-danger'>Inactive</span>";
            }
            $result .= "</center>";

            return $result;
        })
        ->rawColumns(['action', 'grr_no_grr_sample', 'exam_employees', 'exam_employee_status', 'status_label'])
        ->make(true);
    }

    public function fetchGrrNoList(Request $request)
    {
        $data = $request->all();
        // return $data;
        $section = $request->section;

        $grrNo = GrrSettings::where('section', $section)
        ->select('id', 'grr_sample', 'grr_no')
        ->where('status', 0)
        ->get();

        return response()->json($grrNo);
    }

    public function fetchEmployeesByGrrNo(Request $request){
        $grrNo = $request->grr_no;
        $examId = $request->exam_id;

        // Employees already assigned to this GRR (the exam being edited is ignored so its own employees stay available)
        $examIds = GrrExamSettings::where('grr_setting_id', $grrNo)
            ->when($examId, function ($query) use ($examId) {
                $query->where('id', '!=', $examId);
            })
            ->pluck('id');

        $existingEmployeeIds = GrrExamEmployees::whereIn('exam_grouping_id', $examIds)
            ->where('exam_status', '!=', 3)
            ->pluck('emp_id')
            ->filter()
            ->unique();

        $subconUsers = SystemOneHrisSubcon::where('EmpStatus', 1)
            ->where('Section', '!=', 'BOD')
            ->where('Section', '!=', 'HRS')
            ->where('Section', '!=', 'Facility')
            ->where('Section', '!=', 'Accounting')
            ->where('Section', '!=', 'Treasury')
            ->where('Section', '!=', 'QAS')
            ->where('Section', '!=', 'Information Systems Section')
            ->where('Section', '!=', NULL)
            ->where('Position', 'NOT LIKE', '%Manager%')
            ->whereNotIn('EmpNo', $existingEmployeeIds)
            ->get();

        return response()->json($subconUsers);
    }

    // Active HRIS employees for the Conducted By / Checked By dropdowns
    public function fetchExamPersonnel()
    {
        $personnel = SystemOneHrisEmpInfo::where('EmpStatus', 'Active')
            ->where('Section', '!=', 'BOD')
            ->orderBy('FirstName')
            ->get(['EmpNo', 'FirstName', 'LastName'])
            ->map(function ($employee) {
                return [
                    'emp_no' => $employee->EmpNo,
                    'name'   => str_replace('Ã±', 'ñ', trim($employee->FirstName . ' ' . $employee->LastName)),
                ];
            })
            ->values();

        return response()->json($personnel);
    }

    // Active venues from Dropdown Maintenance (master named "Venue")
    public function fetchExamVenues()
    {
        $venues = \App\Model\DropdownMasterDetail::whereHas('dropdown_master', function ($q) {
                $q->where('dropdown_masters', 'Venue');
            })
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', 1);
            })
            ->orderBy('dropdown_masters_details')
            ->pluck('dropdown_masters_details')
            ->values();

        return response()->json($venues);
    }

    // Active stations / detailed stations from Recertification Settings
    public function fetchExamStations()
    {
        $stations = \App\Model\RecertificationStationSettings::where('status', 0)
            ->orderBy('station')
            ->orderBy('detailed_station')
            ->get(['station', 'detailed_station']);

        return response()->json($stations);
    }

    // Select2 search of RapidX users by name; only users with an email can be picked as the superior
    public function searchSuperior(Request $request)
    {
        $term = trim((string) $request->input('q'));

        $users = RapidXUser::where('name', 'like', '%' . $term . '%')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->orderBy('name')
            ->limit(20)
            ->get(['employee_number', 'name', 'email'])
            ->map(function ($user) {
                return [
                    'id'   => $user->employee_number,
                    'text' => str_replace('Ã±', 'ñ', $user->name) . ' (' . $user->email . ')',
                ];
            })
            ->values();

        return response()->json(['results' => $users]);
    }

    private function nextControlNumber($section)
    {
        $lastRecord = GrrExamSettings::where('section', $section)
            ->orderByDesc('id')
            ->first();

        if (!$lastRecord) {
            return $section . '-001';
        }

        $lastNumber = (int) substr($lastRecord->ctrl_number, strrpos($lastRecord->ctrl_number, '-') + 1);

        return $section . '-' . str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);
    }

    public function saveExamGroupings(Request $request){
        date_default_timezone_set('Asia/Manila');

        $validator = Validator::make($request->all(), [
            'id'               => ['nullable', 'integer', 'exists:grr_exam_settings,id'],
            'section'          => ['required', 'string', Rule::in(GrrSettings::SECTIONS)],
            'exam_grr_no'      => ['required', 'integer', 'exists:grr_settings,id'],
            'employee'         => ['required', 'array', 'min:1', 'max:3'],
            'employee.*'       => ['required', 'string', 'distinct'],
            'exam_description' => ['nullable', 'string'],
            'exam_purpose'     => ['nullable', 'string'],
            'exam_instruction' => ['nullable', 'string'],
            'venue'            => ['required', 'string', 'max:255'],
            'employee_station'   => ['required', 'array'],
            'employee_station.*' => ['required', 'string', 'max:255'],
            'employee_detailed_station'   => ['required', 'array'],
            'employee_detailed_station.*' => ['required', 'string', 'max:255'],
            'conducted_by'     => ['required', 'string'],
            'checked_by'       => ['required', 'array', 'min:1', 'max:2'],
            'checked_by.*'     => ['required', 'string', 'distinct'],
            'superior'         => ['required', 'array', 'min:1'],
            'superior.*'       => ['required', 'string', 'distinct', Rule::exists('rapidx.users', 'employee_number')],
        ], [
            'superior.required'   => 'Please select the concerned personnel/s to notify before the 3rd take.',
            'superior.*.exists'   => 'A selected concerned personnel was not found.',
            'employee.required' => 'Please select at least 1 employee.',
            'employee.max'      => 'You can only select a maximum of 3 employees.',
            'checked_by.max'    => 'You can only select a maximum of 2 checkers.',
        ]);

        if ($validator->fails()) {
            return response()->json(['result' => 0, 'message' => $validator->errors()->first()], 422);
        }

        $data = $request->except('_token');
        $employee = array_values($data['employee']);

        // Every employee needs its own station and detailed station (sent as maps keyed by employee number)
        foreach ($employee as $empId) {
            if (empty($data['employee_station'][$empId]) || empty($data['employee_detailed_station'][$empId])) {
                return response()->json(['result' => 0, 'message' => 'Employee ' . $empId . ' needs a station and a detailed station.'], 422);
            }
        }

        if (!empty($data['id'])) {
            $error = DB::transaction(function () use ($data, $employee) {
                $exam = GrrExamSettings::lockForUpdate()->find($data['id']);
                $current = GrrExamEmployees::where('exam_grouping_id', $exam->id)->lockForUpdate()->get();

                // Employees who already started cannot be removed, and the GRR/section they answered cannot change
                $started = $current->filter(function ($row) { return (int) $row->exam_status !== 0 || (int) $row->take > 1; });

                if ($started->isNotEmpty()) {
                    if ((int) $exam->grr_setting_id !== (int) $data['exam_grr_no'] || $exam->section !== $data['section']) {
                        return 'The section and GRR cannot be changed because an examinee has already started this examination.';
                    }

                    $missing = $started->pluck('emp_id')->diff($employee);
                    if ($missing->isNotEmpty()) {
                        return 'Employee ' . $missing->first() . ' has already started the examination and cannot be removed.';
                    }
                }

                if ($exam->section !== $data['section']) {
                    $exam->ctrl_number = $this->nextControlNumber($data['section']);
                }

                $exam->section = $data['section'];
                $exam->grr_setting_id = $data['exam_grr_no'];
                $exam->description = $data['exam_description'] ?? null;
                $exam->purpose = $data['exam_purpose'] ?? null;
                $exam->instructions = $data['exam_instruction'] ?? null;
                $exam->venue = $data['venue'];
                $exam->conducted_by = $data['conducted_by'];
                $exam->checked_by = implode(',', $data['checked_by']);
                $exam->superior_emp_no = implode(',', $data['superior']);
                $exam->save();

                // Remove examinees who were unselected (only not-started ones can reach here)
                GrrExamEmployees::where('exam_grouping_id', $exam->id)
                    ->whereNotIn('emp_id', $employee)
                    ->delete();

                $existing = $current->keyBy('emp_id');
                foreach ($employee as $empId) {
                    if ($existing->has($empId)) {
                        $row = $existing->get($empId);
                        $row->station = $data['employee_station'][$empId];
                        $row->detailed_station = $data['employee_detailed_station'][$empId];
                        $row->save();
                        continue;
                    }
                    $grrExamEmployee = new GrrExamEmployees();
                    $grrExamEmployee->exam_grouping_id = $exam->id;
                    $grrExamEmployee->emp_id = $empId;
                    $grrExamEmployee->station = $data['employee_station'][$empId];
                    $grrExamEmployee->detailed_station = $data['employee_detailed_station'][$empId];
                    $grrExamEmployee->status = 0;
                    $grrExamEmployee->exam_status = 0;
                    $grrExamEmployee->save();
                }

                return null;
            });

            if ($error) {
                return response()->json(['result' => 0, 'message' => $error], 422);
            }

            return response()->json(['result' => 1, 'message' => 'Successfully updated!']);
        }

        DB::transaction(function () use ($data, $employee) {
            $grrExamSettings = new GrrExamSettings();
            $grrExamSettings->section = $data['section'];
            $grrExamSettings->grr_setting_id = $data['exam_grr_no'];
            $grrExamSettings->ctrl_number = $this->nextControlNumber($data['section']);
            $grrExamSettings->description = $data['exam_description'] ?? null;
            $grrExamSettings->purpose = $data['exam_purpose'] ?? null;
            $grrExamSettings->instructions = $data['exam_instruction'] ?? null;
            $grrExamSettings->venue = $data['venue'];
            $grrExamSettings->conducted_by = $data['conducted_by'];
            $grrExamSettings->checked_by = implode(',', $data['checked_by']);
            $grrExamSettings->superior_emp_no = implode(',', $data['superior']);
            $grrExamSettings->status = 0;
            $grrExamSettings->save();

            foreach ($employee as $empId) {
                $grrExamEmployee = new GrrExamEmployees();
                $grrExamEmployee->exam_grouping_id = $grrExamSettings->id;
                $grrExamEmployee->emp_id = $empId;
                $grrExamEmployee->station = $data['employee_station'][$empId];
                $grrExamEmployee->detailed_station = $data['employee_detailed_station'][$empId];
                $grrExamEmployee->status = 0;
                $grrExamEmployee->exam_status = 0;
                $grrExamEmployee->save();
            }
        });

        return response()->json(['result' => 1, 'message' => 'Successfully added!']);
    }

    public function updateGrrExamGroupingsStatus(Request $request){
        $validator = Validator::make($request->all(), [
            'id' => ['required', 'integer'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'ID is required.']);
        }

        $exam = GrrExamSettings::find($request->id);

        if (!$exam) {
            return response()->json(['success' => false, 'message' => 'Record not found.']);
        }

        $exam->status = (int) $exam->status === 0 ? 1 : 0;
        $exam->save();

        return response()->json(['success' => true, 'message' => 'Status updated successfully.']);
    }

    public function fetchExamCtrlNumbers()
    {
        // Only exams where at least one employee finished a trial (status >= 1) can be exported
        $completedExamIds = GrrExamEmployees::where(function ($query) {
                // A retake resets the status to 0, but the earlier take still has answers
                $query->where('exam_status', '>=', 1)->orWhere('take', '>', 1);
            })
            ->where('status', 0)
            ->pluck('exam_grouping_id')
            ->unique();

        $exams = GrrExamSettings::with('grrSetting:id,grr_no,grr_sample')
            ->whereIn('id', $completedExamIds)
            ->orderBy('ctrl_number')
            ->where('status', 0)
            ->get()
            ->map(function ($exam) {
                $grr = $exam->grrSetting
                    ? ' (' . $exam->grrSetting->grr_no . ' - ' . $exam->grrSetting->grr_sample . ')'
                    : '';

                return ['id' => $exam->id, 'text' => $exam->ctrl_number . $grr];
            })
            ->values();

        return response()->json(['data' => $exams]);
    }

    public function exportGrrExamResult(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_grouping_id' => ['required', 'integer', Rule::exists('grr_exam_settings', 'id')],
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        $exam = GrrExamSettings::with('grrSetting')->findOrFail($request->exam_grouping_id);

        $hasCompleted = GrrExamEmployees::where('exam_grouping_id', $exam->id)
            ->where(function ($query) {
                $query->where('exam_status', '>=', 1)->orWhere('take', '>', 1);
            })
            ->exists();

        if (!$hasCompleted) {
            return response()->json(['message' => 'No employee has completed a trial of this examination yet.'], 422);
        }

        $export = new GrrAttributeExport($exam);
        $spreadsheet = $export->build();

        return response()->streamDownload(function () use ($spreadsheet) {
            IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        }, $export->filename(), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function getGrrExamGroupingsById(Request $request){
        $examGrouping = GrrExamSettings::find($request->id);

        if (!$examGrouping) {
            return response()->json(['message' => 'Record not found.'], 404);
        }

        $employees = GrrExamEmployees::with('getEmployeeAttribute')
            ->where('exam_grouping_id', $examGrouping->id)
            ->orderBy('id')
            ->get()
            ->map(function ($row) {
                $name = $row->getEmployeeAttribute
                    ? trim($row->getEmployeeAttribute->FirstName . ' ' . $row->getEmployeeAttribute->LastName)
                    : $row->emp_id;

                return [
                    'emp_id'  => $row->emp_id,
                    'name'    => str_replace('Ã±', 'ñ', $name),
                    'station' => $row->station,
                    'detailed_station' => $row->detailed_station,
                    'started' => (int) $row->exam_status !== 0 || (int) $row->take > 1,
                ];
            })
            ->values();

        $concerned = RapidXUser::whereIn('employee_number', $examGrouping->concernedPersonnelList())
            ->get(['employee_number', 'name', 'email'])
            ->map(function ($user) {
                return [
                    'id'   => $user->employee_number,
                    'text' => str_replace('Ã±', 'ñ', $user->name) . ' (' . $user->email . ')',
                ];
            })
            ->values();

        return response()->json([
            'superior'       => $concerned,
            'id'             => $examGrouping->id,
            'ctrl_number'    => $examGrouping->ctrl_number,
            'section'        => $examGrouping->section,
            'grr_setting_id' => $examGrouping->grr_setting_id,
            'description'    => $examGrouping->description,
            'purpose'        => $examGrouping->purpose,
            'instructions'   => $examGrouping->instructions,
            'venue'          => $examGrouping->venue,
            'conducted_by'   => $examGrouping->conducted_by,
            'checked_by'     => $examGrouping->checkedByList(),
            'employees'      => $employees,
        ]);
    }
}
