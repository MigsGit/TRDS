<?php

namespace App\Http\Controllers;

use App\Model\GrrSettings;
use App\Model\MsaExamAnswers;
use App\Model\MsaExamEmployees;
use App\Model\MsaExamSettings;
use App\Model\MsaPositionSettings;
use App\Model\MsaSampleSettings;
use App\Model\RapidXUser;
use App\Model\SystemOneHrisEmpInfo;
use App\Model\SystemOneHrisSubcon;
use DataTables;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MsaExamSettingsController extends Controller
{
    private function employeeName($employee, $fallback = '')
    {
        if (!$employee) {
            return $fallback;
        }

        return str_replace('Ã±', 'ñ', trim($employee->FirstName . ' ' . $employee->LastName));
    }

    // [EmpNo => name] for the given employee numbers (one query)
    private function employeeNames($empNos)
    {
        $empNos = collect($empNos)->filter()->unique()->values();
        if ($empNos->isEmpty()) {
            return [];
        }

        return SystemOneHrisSubcon::whereIn('EmpNo', $empNos)
            ->get(['EmpNo', 'FirstName', 'LastName'])
            ->mapWithKeys(function ($employee) {
                return [$employee->EmpNo => $this->employeeName($employee)];
            })
            ->all();
    }

    public function viewMsaExams()
    {
        $query = MsaExamSettings::with(['position:id,position', 'series:id,section,series_name', 'employees']);

        $names = $this->employeeNames(MsaExamEmployees::pluck('emp_id'));

        return DataTables::of($query)
            ->addColumn('msa_no', function ($row) {
                return MsaSampleSettings::where('series_id', $row->series_id)
                    ->where('position_id', $row->position_id)
                    ->where('status', 0)
                    ->orderBy('type')
                    ->pluck('msa_no')
                    ->map(function ($no) { return e($no); })
                    ->implode('<br>');
            })
            ->addColumn('series_name', function ($row) {
                return optional($row->series)->series_name;
            })
            ->addColumn('position_name', function ($row) {
                return optional($row->position)->position;
            })
            ->addColumn('employee_name', function ($row) use ($names) {
                return $row->employees->map(function ($e) use ($names) { return e($names[$e->emp_id] ?? $e->emp_id); })->implode('<br>');
            })
            ->editColumn('section', function ($row) {
                return $row->section ?: optional($row->series)->section;
            })
            ->addColumn('action', function ($row) {
                $id = (int) $row->id;
                $html = "<center>";
                $html .= "<button class='btn btn-secondary btn-sm btnEditMsaExam mr-1' data-id='$id'><i class='fas fa-edit'></i></button>";
                $html .= (int) $row->status === 0
                    ? "<button class='btn btn-danger btn-sm btnDisableMsaExam' data-id='$id'><i class='fas fa-ban'></i></button>"
                    : "<button class='btn btn-success btn-sm btnEnableMsaExam' data-id='$id'><i class='fas fa-undo'></i></button>";
                $html .= "</center>";

                return $html;
            })
            ->addColumn('exam_label', function ($row) {
                // one line per employee, in the same order as the Employee column
                $dashboard = app(MsaExaminationDashboardController::class);

                return '<center>' . $row->employees->map(function ($e) use ($row, $dashboard) {
                    $e->setRelation('exam', $row);
                    [$text, $class] = $dashboard->statusLabelOf($e);

                    return "<span class='font-weight-bold $class'>" . e($text) . '</span>';
                })->implode('<br>') . '</center>';
            })
            ->addColumn('status_label', function ($row) {
                return (int) $row->status === 0
                    ? "<center><span class='badge rounded-pill bg-success'>Active</span></center>"
                    : "<center><span class='badge rounded-pill bg-danger'>Inactive</span></center>";
            })
            ->rawColumns(['msa_no', 'employee_name', 'action', 'exam_label', 'status_label'])
            ->make(true);
    }

    // Per section: the Variable series that have MSA samples, each with its positions and the Magplate / Sockets MSA Nos.
    public function fetchExamOptions(Request $request)
    {
        $samples = MsaSampleSettings::with(['series:id,section,series_name,type,status', 'position:id,position'])
            ->where('status', 0)
            ->whereHas('series', function ($q) use ($request) {
                $q->where('type', 'Variable')->where('status', 0)->where('section', $request->section);
            })
            ->get();

        // Every active position of Position Settings is offered; the MSA Nos. shown are those of the series' samples
        $allPositions = MsaPositionSettings::where('status', 0)->orderBy('position')->get(['id', 'position']);

        $data = $samples->groupBy('series_id')->map(function ($bySeries) use ($allPositions) {
            $positions = $allPositions->map(function ($position) use ($bySeries) {
                $byPosition = $bySeries->where('position_id', $position->id);
                $magplate = $byPosition->firstWhere('type', 'Magplate');
                $sockets = $byPosition->firstWhere('type', 'Sockets');

                return [
                    'position_id'     => $position->id,
                    'position'        => $position->position,
                    'magplate_msa_no' => $magplate ? $magplate->msa_no : null,
                    'sockets_msa_no'  => $sockets ? $sockets->msa_no : null,
                    'untyped_msa_no'  => $byPosition->filter(function ($s) { return !in_array($s->type, MsaSampleSettings::TYPES, true); })->pluck('msa_no')->implode(', '),
                    'complete'        => (bool) ($magplate && $sockets),
                    'missing'         => array_values(array_filter([$magplate ? null : 'Magplate', $sockets ? null : 'Sockets'])),
                ];
            })->values();

            return [
                'series_id'   => $bySeries->first()->series_id,
                'series_name' => optional($bySeries->first()->series)->series_name,
                'positions'   => $positions,
            ];
        })->sortBy('series_name')->values();

        return response()->json(['result' => 1, 'data' => $data]);
    }

    // Employees not already in an unfinished examination of the same series + position (the exam being edited is ignored)
    public function fetchExamEmployees(Request $request)
    {
        $existing = collect();

        if ($request->filled('series_id') && $request->filled('position_id')) {
            $existing = MsaExamEmployees::where('exam_status', '!=', 3)
                ->whereHas('exam', function ($q) use ($request) {
                    $q->where('series_id', $request->series_id)
                        ->where('position_id', $request->position_id)
                        ->when($request->filled('exam_id'), function ($query) use ($request) {
                            $query->where('id', '!=', $request->exam_id);
                        });
                })
                ->pluck('emp_id')
                ->unique();
        }

        $employees = SystemOneHrisSubcon::where('EmpStatus', 1)
            ->whereNotIn('Section', ['BOD', 'HRS', 'Facility', 'Accounting', 'Treasury', 'QAS', 'Information Systems Section'])
            ->whereNotNull('Section')
            ->where('Position', 'NOT LIKE', '%Manager%')
            ->whereNotIn('EmpNo', $existing)
            ->get(['EmpNo', 'FirstName', 'LastName'])
            ->map(function ($employee) {
                return ['emp_no' => $employee->EmpNo, 'name' => $this->employeeName($employee)];
            })
            ->values();

        return response()->json($employees);
    }

    // Conducted by / Checked by dropdown (same list as the GRR examination)
    public function fetchExamPersonnel()
    {
        $personnel = SystemOneHrisEmpInfo::where('EmpStatus', 'Active')
            ->where('Section', '!=', 'BOD')
            ->orderBy('FirstName')
            ->get(['EmpNo', 'FirstName', 'LastName'])
            ->map(function ($employee) {
                return ['emp_no' => $employee->EmpNo, 'name' => $this->employeeName($employee)];
            })
            ->values();

        return response()->json($personnel);
    }

    public function saveMsaExam(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id'           => ['nullable', 'integer', 'exists:msa_exam_settings,id'],
            'section'      => ['required', 'string', Rule::in(GrrSettings::SECTIONS)],
            'series_id'    => ['required', 'integer'],
            'position_id'  => ['required', 'integer'],
            'employee'     => ['required', 'array', 'min:1'],
            'employee.*'   => ['required', 'string', 'distinct', 'max:255'],
            'station'      => ['required', 'string', 'max:255'],
            'venue'        => ['required', 'string', 'max:255'],
            'conducted_by' => ['required', 'string', 'max:255'],
            'checked_by'   => ['required', 'array', 'min:1', 'max:2'],
            'checked_by.*' => ['required', 'string', 'distinct', 'max:255'],
            'superior'     => ['required', 'array', 'min:1'],
            'superior.*'   => ['required', 'string', 'distinct', Rule::exists('rapidx.users', 'employee_number')],
            'exam_description' => ['nullable', 'string'],
            'exam_purpose'     => ['nullable', 'string'],
            'exam_instruction' => ['nullable', 'string'],
        ], [
            'section.required'      => 'Please select a section.',
            'series_id.required'    => 'Please select a series name.',
            'position_id.required'  => 'Please select a position.',
            'employee.required'     => 'Please select at least one employee.',
            'station.required'      => 'Please select a station.',
            'venue.required'        => 'Please select a venue.',
            'conducted_by.required' => 'Please select who conducted the examination.',
            'checked_by.required'   => 'Please select who checked the examination.',
            'checked_by.max'        => 'Checked by allows at most 2 persons.',
            'superior.required'     => 'Please select the concerned personnel/s to notify before the 3rd take.',
            'superior.*.exists'     => 'A selected concerned personnel was not found.',
        ]);

        if ($validator->fails()) {
            return response()->json(['result' => 0, 'message' => $validator->errors()->first()], 422);
        }

        // The examination covers the Magplate AND the Sockets sample of the position
        $samples = MsaSampleSettings::where('series_id', $request->series_id)
            ->where('position_id', $request->position_id)
            ->where('status', 0)
            ->whereHas('series', function ($q) use ($request) {
                $q->where('type', 'Variable')->where('status', 0)->where('section', $request->section);
            })
            ->get(['type']);

        foreach (MsaSampleSettings::TYPES as $type) {
            if (!$samples->contains('type', $type)) {
                return response()->json(['result' => 0, 'message' => 'This position has no active ' . $type . ' sample for the selected series. Add it in MSA Sample Settings first.'], 422);
            }
        }

        try {
            $error = DB::transaction(function () use ($request) {
                $employees = array_values($request->employee);

                // An employee cannot be in two unfinished examinations of the same series and position
                $duplicates = MsaExamEmployees::whereIn('emp_id', $employees)
                    ->where('exam_status', '!=', 3)
                    ->whereHas('exam', function ($q) use ($request) {
                        $q->where('series_id', $request->series_id)
                            ->where('position_id', $request->position_id)
                            ->when($request->filled('id'), function ($query) use ($request) {
                                $query->where('id', '!=', $request->id);
                            });
                    })
                    ->lockForUpdate()
                    ->pluck('emp_id');

                if ($duplicates->isNotEmpty()) {
                    return 'Already assigned to an unfinished examination of this series and position: ' . implode(', ', array_values($this->employeeNames($duplicates)) ?: $duplicates->all());
                }

                $data = [
                    'section'         => $request->section,
                    'series_id'       => $request->series_id,
                    'position_id'     => $request->position_id,
                    'msa_sample_id'   => null,
                    'station'         => $request->station,
                    'venue'           => $request->venue,
                    'conducted_by'    => $request->conducted_by,
                    'checked_by'      => array_values($request->checked_by),
                    'superior_emp_no' => implode(',', $request->superior),
                    'description'     => $request->exam_description,
                    'purpose'         => $request->exam_purpose,
                    'instruction'     => $request->exam_instruction,
                ];

                if ($request->filled('id')) {
                    $exam = MsaExamSettings::lockForUpdate()->findOrFail($request->id);
                    $current = MsaExamEmployees::where('exam_id', $exam->id)->get();

                    $started = $current->filter(function ($e) {
                        return (int) $e->exam_status !== 0 || (int) $e->take > 1 || MsaExamAnswers::where('exam_employee_id', $e->id)->exists();
                    });

                    if ($started->isNotEmpty()
                        && ((int) $exam->series_id !== (int) $request->series_id || (int) $exam->position_id !== (int) $request->position_id)) {
                        return 'The series and position cannot be changed because an employee already started the examination.';
                    }

                    $removed = $started->whereNotIn('emp_id', $employees);
                    if ($removed->isNotEmpty()) {
                        return 'An employee who already started the examination cannot be removed.';
                    }

                    $exam->fill($data)->save();

                    // Drop the employees that were unselected, add the new ones
                    MsaExamEmployees::where('exam_id', $exam->id)->whereNotIn('emp_id', $employees)->delete();
                    $kept = MsaExamEmployees::where('exam_id', $exam->id)->pluck('emp_id')->all();
                    foreach (array_diff($employees, $kept) as $empNo) {
                        MsaExamEmployees::create(['exam_id' => $exam->id, 'emp_id' => $empNo, 'exam_status' => 0, 'take' => 1]);
                    }

                    return null;
                }

                $exam = MsaExamSettings::create($data + ['exam_status' => 0, 'status' => 0]);
                foreach ($employees as $empNo) {
                    MsaExamEmployees::create(['exam_id' => $exam->id, 'emp_id' => $empNo, 'exam_status' => 0, 'take' => 1]);
                }

                return null;
            });

            if ($error) {
                return response()->json(['result' => 0, 'message' => $error], 422);
            }

            return response()->json([
                'result'  => 1,
                'message' => $request->filled('id') ? 'Successfully updated!' : 'Successfully added!',
            ]);
        } catch (\Throwable $e) {
            Log::error('saveMsaExam failed: ' . $e->getMessage());

            return response()->json(['result' => 0, 'message' => 'Failed to save data.'], 500);
        }
    }

    public function getMsaExamById(Request $request)
    {
        $exam = MsaExamSettings::with(['employees', 'series:id,section'])->find($request->input('id'));

        if (!$exam) {
            return response()->json(['result' => 0, 'message' => 'Record not found.'], 404);
        }

        $names = $this->employeeNames($exam->employees->pluck('emp_id'));

        return response()->json([
            'id'           => $exam->id,
            'section'      => $exam->section ?: optional($exam->series)->section,
            'series_id'    => $exam->series_id,
            'position_id'  => $exam->position_id,
            'station'      => $exam->station,
            'venue'        => $exam->venue,
            'conducted_by' => $exam->conducted_by,
            'checked_by'   => $exam->checked_by ?: [],
            'superior'     => RapidXUser::whereIn('employee_number', $exam->concernedPersonnelList())
                ->get(['employee_number', 'name', 'email'])
                ->map(function ($user) {
                    return ['id' => $user->employee_number, 'text' => str_replace('Ã±', 'ñ', $user->name) . ' (' . $user->email . ')'];
                })
                ->values(),
            'description'  => $exam->description,
            'purpose'      => $exam->purpose,
            'instruction'  => $exam->instruction,
            'employees'    => $exam->employees->map(function ($e) use ($names) {
                return ['emp_no' => $e->emp_id, 'name' => $names[$e->emp_id] ?? $e->emp_id];
            })->values(),
            'started'      => $exam->employees->contains(function ($e) {
                return (int) $e->exam_status !== 0 || (int) $e->take > 1;
            }),
        ]);
    }

    public function updateMsaExamStatus(Request $request)
    {
        $exam = MsaExamSettings::find($request->input('id'));

        if (!$exam) {
            return response()->json(['success' => false, 'message' => 'Record not found.'], 404);
        }

        $exam->status = (int) $exam->status === 0 ? 1 : 0;
        $exam->save();

        return response()->json(['success' => true, 'message' => 'Status updated successfully.']);
    }
}
