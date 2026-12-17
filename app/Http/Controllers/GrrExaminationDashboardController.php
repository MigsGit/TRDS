<?php

namespace App\Http\Controllers;

use App\Model\GrrExamEmployees;
use App\Model\GrrExamAnswers;
use App\Model\GrrExamSettings;
use App\Model\GrrExamTakeResults;
use App\Model\GrrQuestionnaireSettings;
use App\Model\GrrSettings;
use App\Model\RapidXUser;
use App\Model\SystemOneHrisEmpInfo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class GrrExaminationDashboardController extends Controller
{
    private const MAX_TRIAL = 3;

    private const TRIAL_LABELS = [
        1 => 'Chronological',
        2 => 'Even & Odd',
        3 => 'High & Low',
    ];

    // An employee can take the exam up to 3 times; a failed take is archived and the exam is retaken
    private const MAX_TAKE = 3;

    private function currentTake(GrrExamEmployees $employee): int
    {
        return max(1, (int) $employee->take);
    }

    // Next trial of the employee's current take
    private function nextTrial(GrrExamEmployees $employee): int
    {
        $last = (int) GrrExamAnswers::where('exam_employee_id', $employee->id)
            ->where('take', $this->currentTake($employee))
            ->max('trial');

        return $last + 1;
    }

    /**
     * When the 3rd take is about to start (take 3, trial 1), inform the exam's superior.
     * Sent once per employee.
     *
     * @return string|null error message, or null when nothing needs to be sent / it was sent
     */
    private function notifySuperiorBeforeThirdTake(GrrExamEmployees $employee, GrrExamSettings $exam, int $trial): ?string
    {
        if ($this->currentTake($employee) !== self::MAX_TAKE || $trial !== 1 || $employee->superior_notified_at) {
            return null;
        }

        // All concerned personnel of the exam that have an email
        $recipients = RapidXUser::whereIn('employee_number', $exam->concernedPersonnelList())
            ->get(['employee_number', 'name', 'email'])
            ->filter(function ($user) { return !empty($user->email); })
            ->values();

        if ($recipients->isEmpty()) {
            return 'The concerned personnel/s to notify before the 3rd take is not set or has no email. Please set it in the examination settings.';
        }

        try {
            $grr = $exam->grrSetting;

            Mail::send('mail.grr_exam_third_take_notification', [
                'superiorName' => $recipients->pluck('name')->implode(', '),
                'employeeName' => str_replace('Ã±', 'ñ', $employee->getEmployeeAttribute->empname ?? $employee->emp_id),
                'previousTakes' => $employee->takeResults->map(function ($row) {
                    return 'Take ' . $row->take . ': ' . ((int) $row->exam_result === 1 ? 'Passed' : 'Failed');
                })->implode(', '),
                'empNo'        => $employee->emp_id,
                'ctrlNumber'   => $exam->ctrl_number,
                'grrLabel'     => $grr ? $grr->grr_no . ' - ' . $grr->grr_sample : '-',
                'dateSent'     => now()->timezone('Asia/Manila')->format('F d, Y'),
            ], function ($message) use ($recipients, $exam) {
                $message->to($recipients->pluck('email')->all())->subject('TRDSv2 GRR Exam: 3rd take notice - ' . $exam->ctrl_number);
            });
        } catch (\Throwable $e) {
            Log::error('notifySuperiorBeforeThirdTake failed: ' . $e->getMessage());

            return 'Unable to email the superior before the 3rd take. Please try again.';
        }

        $employee->superior_notified_at = now();
        $employee->save();

        return null;
    }

    private function orderQuestionsForTrial($questions, int $trial)
    {
        $items = $questions->values()->all();
        $count = count($items);

        if ($trial === 2) {
            // 2,1,4,3,... (an odd leftover stays in place)
            for ($i = 0; $i + 1 < $count; $i += 2) {
                $tmp = $items[$i];
                $items[$i] = $items[$i + 1];
                $items[$i + 1] = $tmp;
            }
        } elseif ($trial === 3) {
            // n,1,n-1,2,... (high, low alternating)
            $ordered = [];
            $low = 0;
            $high = $count - 1;
            while ($low <= $high) {
                $ordered[] = $items[$high--];
                if ($low <= $high) {
                    $ordered[] = $items[$low++];
                }
            }
            $items = $ordered;
        }

        return collect($items)
            ->values()
            ->map(function ($question, $index) {
                $question['number'] = $index + 1;

                return $question;
            });
    }

    public function index()
    {
        return view('recertification.grr_examination_dashboard', [
            'sections' => GrrSettings::SECTIONS,
        ]);
    }

    public function fetchExaminationsBySection(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'section' => ['required', 'string', Rule::in(GrrSettings::SECTIONS)],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'result'  => 0,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        try {
            $examinations = GrrSettings::where('section', $request->section)
                ->where('status', 0)
                ->orderBy('grr_no')
                ->orderBy('grr_sample')
                ->get(['id', 'section', 'grr_no', 'grr_sample'])
                ->map(function ($grr) {
                    return [
                        'id'         => $grr->id,
                        'grr_no'     => $grr->grr_no,
                        'grr_sample' => $grr->grr_sample,
                        'section'    => $grr->section,
                        'label'      => $grr->grr_no . ' - ' . $grr->grr_sample,
                    ];
                })
                ->values();

            return response()->json([
                'result' => 1,
                'data'   => $examinations,
            ]);
        } catch (\Throwable $e) {
            Log::error('fetchExaminationsBySection failed: ' . $e->getMessage());

            return response()->json([
                'result'  => 0,
                'message' => 'Unable to load examinations. Please try again.',
            ], 500);
        }
    }


    // The examination date: the edited date when there is one, otherwise the date the examination was created
    private function examDateOf($employee)
    {
        $date = $employee->exam_date ?: $employee->created_at;

        return $date ? \Carbon\Carbon::parse($date) : null;
    }

    public function updateExamDate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_employee_id' => ['required', 'integer', Rule::exists('grr_exam_employees', 'id')],
            'exam_date'        => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ], [
            'exam_date.required'        => 'Please select the examination date.',
            'exam_date.date_format'     => 'Invalid examination date.',
            'exam_date.before_or_equal' => 'The examination date cannot be in the future.',
        ]);

        if ($validator->fails()) {
            return response()->json(['result' => 0, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $employee = GrrExamEmployees::findOrFail($request->exam_employee_id);
            $employee->exam_date = $request->exam_date;
            $employee->save();

            $date = $this->examDateOf($employee);

            return response()->json([
                'result'          => 1,
                'message'         => 'Examination date updated.',
                'exam_date'       => $date->format('Y-m-d'),
                'exam_date_label' => $date->format('F d, Y'),
            ]);
        } catch (\Throwable $e) {
            Log::error('updateExamDate failed: ' . $e->getMessage());

            return response()->json(['result' => 0, 'message' => 'Unable to update the examination date.'], 500);
        }
    }

    public function fetchExamSettingsByGrr(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'grr_setting_id' => [
                'required',
                'integer',
                Rule::exists('grr_settings', 'id')->where('status', 0),
            ],
        ]);

        if ($validator->fails()) {
            return response()->json(['result' => 0, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $examSettings = GrrExamSettings::where('grr_setting_id', $request->grr_setting_id)
                ->where('status', 0)
                ->withCount('examEmployees')
                ->with(['allExamEmployees' => function ($query) { $query->where('status', 0)->with('getEmployeeAttribute'); }])
                ->orderBy('ctrl_number')
                ->get();

            // One lookup for all conducted/checked by names (first name, then surname)
            $personnelNames = SystemOneHrisEmpInfo::whereIn('EmpNo', $examSettings->pluck('conducted_by')->merge($examSettings->flatMap(function ($exam) { return $exam->checkedByList(); }))->filter()->unique())
                ->get(['EmpNo', 'FirstName', 'LastName'])
                ->mapWithKeys(function ($employee) {
                    return [$employee->EmpNo => str_replace('Ã±', 'ñ', trim($employee->FirstName . ' ' . $employee->LastName))];
                });

            $examSettings = $examSettings
                ->map(function ($exam) use ($personnelNames) {
                    return [
                        'id'              => $exam->id,
                        'ctrl_number'     => $exam->ctrl_number,
                        'section'         => $exam->section,
                        'description'     => $exam->description,
                        'purpose'         => $exam->purpose,
                        'instructions'    => $exam->instructions,
                        'employees_count' => $exam->exam_employees_count,
                        // names and numbers of every examinee, used by the dashboard search
                        'employee_search' => $exam->allExamEmployees->map(function ($employee) {
                            return str_replace('Ã±', 'ñ', trim(($employee->getEmployeeAttribute->empname ?? '') . ' ' . $employee->emp_id));
                        })->implode(' | '),
                        'conducted_by'    => $personnelNames[$exam->conducted_by] ?? '',
                        'checked_by'      => collect($exam->checkedByList())->map(function ($empNo) use ($personnelNames) { return $personnelNames[$empNo] ?? ''; })->filter()->implode(', '),
                    ];
                })
                ->values();

            return response()->json(['result' => 1, 'data' => $examSettings]);
        } catch (\Throwable $e) {
            Log::error('fetchExamSettingsByGrr failed: ' . $e->getMessage());

            return response()->json([
                'result'  => 0,
                'message' => 'Unable to load examination settings. Please try again.',
            ], 500);
        }
    }

    public function fetchExamEmployeesByExamSetting(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_grouping_id' => [
                'required',
                'integer',
                Rule::exists('grr_exam_settings', 'id')->where('status', 0),
            ],
        ]);

        if ($validator->fails()) {
            return response()->json(['result' => 0, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $employees = GrrExamEmployees::with('getEmployeeAttribute')
                ->where('exam_grouping_id', $request->exam_grouping_id)
                ->where('status', 0)
                ->orderBy('id')
                ->get();

            // Archived results of the finished takes (kept as history)
            $history = GrrExamTakeResults::whereIn('exam_employee_id', $employees->pluck('id'))
                ->orderBy('take')
                ->get(['exam_employee_id', 'take', 'exam_result'])
                ->groupBy('exam_employee_id');

            $employees = $employees
                ->map(function ($employee) use ($history) {
                    $name = $employee->getEmployeeAttribute->empname ?? '';

                    return [
                        'id'          => $employee->id,
                        'emp_id'      => $employee->emp_id,
                        'name'        => str_replace('Ã±', 'ñ', $name),
                        'exam_status' => (int) $employee->exam_status,
                        'exam_date'       => optional($this->examDateOf($employee))->format('Y-m-d'),
                        'exam_date_label' => optional($this->examDateOf($employee))->format('F d, Y'),
                        'exam_result' => $employee->exam_result !== null ? (int) $employee->exam_result : null, // 1 - Passed, 2 - Failed
                        'take'        => $this->currentTake($employee),
                        'trial'       => min(self::MAX_TRIAL, (int) $employee->exam_status + 1),
                        'history'     => $history->get($employee->id, collect())->map(function ($row) {
                            return ['take' => (int) $row->take, 'exam_result' => (int) $row->exam_result];
                        })->values(),
                    ];
                })
                ->values();

            return response()->json(['result' => 1, 'data' => $employees]);
        } catch (\Throwable $e) {
            Log::error('fetchExamEmployeesByExamSetting failed: ' . $e->getMessage());

            return response()->json([
                'result'  => 0,
                'message' => 'Unable to load examinees. Please try again.',
            ], 500);
        }
    }

    public function fetchExaminationForEmployee(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_grouping_id' => [
                'required',
                'integer',
                Rule::exists('grr_exam_settings', 'id')->where('status', 0),
            ],
            'exam_employee_id' => ['required', 'integer'],
        ]);

        if ($validator->fails()) {
            return response()->json(['result' => 0, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $employee = GrrExamEmployees::with('getEmployeeAttribute')
                ->where('id', $request->exam_employee_id)
                ->where('exam_grouping_id', $request->exam_grouping_id)
                ->where('status', 0)
                ->where('exam_status', '!=', 3)
                ->first();

            if (!$employee) {
                return response()->json([
                    'result'  => 0,
                    'message' => 'This employee is not assigned to the selected examination.',
                ], 422);
            }

            $exam = GrrExamSettings::findOrFail($request->exam_grouping_id);

            $trial = $this->nextTrial($employee);

            if ($trial > self::MAX_TRIAL) {
                return response()->json([
                    'result'  => 0,
                    'message' => 'All trials of this examination have already been completed.',
                ], 422);
            }

            $notifyError = $this->notifySuperiorBeforeThirdTake($employee, $exam, $trial);

            if ($notifyError) {
                return response()->json(['result' => 0, 'message' => $notifyError], 422);
            }

            $questions = $this->orderQuestionsForTrial(
                GrrQuestionnaireSettings::with('series:id,series_name')
                    ->where('grr_setting_id', $exam->grr_setting_id)
                    ->where('status', 0)
                    ->ordered()
                    ->get(['id', 'series_id', 'defect', 'location'])
                    ->values()
                    ->map(function ($question, $index) {
                        return [
                            'id'          => $question->id,
                            'number'      => $index + 1,
                            'series_name' => $question->series ? $question->series->series_name : '',
                            'location'    => $question->location,
                        ];
                    }),
                $trial
            );

            return response()->json([
                'result' => 1,
                'data'   => [
                    'exam' => [
                        'ctrl_number'  => $exam->ctrl_number,
                        'description'  => $exam->description,
                        'purpose'      => $exam->purpose,
                        'instructions' => $exam->instructions,
                    ],
                    'employee' => [
                        'emp_id' => $employee->emp_id,
                        'name'   => str_replace('Ã±', 'ñ', $employee->getEmployeeAttribute->empname ?? ''),
                    ],
                    'take'        => $this->currentTake($employee),
                    'trial'       => $trial,
                    'trial_label' => self::TRIAL_LABELS[$trial],
                    'questions'   => $questions,
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('fetchExaminationForEmployee failed: ' . $e->getMessage());

            return response()->json([
                'result'  => 0,
                'message' => 'Unable to load the examination. Please try again.',
            ], 500);
        }
    }

    public function fetchExamResultForEmployee(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_grouping_id' => [
                'required',
                'integer',
                Rule::exists('grr_exam_settings', 'id')->where('status', 0),
            ],
            'exam_employee_id' => ['required', 'integer'],
            'take'             => ['nullable', 'integer', 'between:1,' . self::MAX_TAKE],
        ]);

        if ($validator->fails()) {
            return response()->json(['result' => 0, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $employee = GrrExamEmployees::with('getEmployeeAttribute')
                ->where('id', $request->exam_employee_id)
                ->where('exam_grouping_id', $request->exam_grouping_id)
                ->where('status', 0)
                ->first();

            if (!$employee) {
                return response()->json([
                    'result'  => 0,
                    'message' => 'This employee is not assigned to the selected examination.',
                ], 422);
            }

            $currentTake = $this->currentTake($employee);
            $take = $request->filled('take') ? (int) $request->take : $currentTake;
            $isCurrent = $take === $currentTake;

            if ($isCurrent) {
                if ((int) $employee->exam_status !== 3) {
                    return response()->json([
                        'result'  => 0,
                        'message' => 'The results are available once all 3 trials are completed.',
                    ], 422);
                }

                $takeResult = $employee->exam_result !== null ? (int) $employee->exam_result : null;
            } else {
                // A previous (archived) take
                $archived = GrrExamTakeResults::where('exam_employee_id', $employee->id)->where('take', $take)->first();

                if (!$archived) {
                    return response()->json(['result' => 0, 'message' => 'No result found for that take.'], 422);
                }

                $takeResult = (int) $archived->exam_result;
            }

            $exam = GrrExamSettings::findOrFail($request->exam_grouping_id);

            $answers = GrrExamAnswers::where('exam_employee_id', $employee->id)
                ->where('take', $take)
                ->get(['trial', 'questionnaire_id', 'answer'])
                ->groupBy('trial')
                ->map(function ($rows) {
                    return $rows->pluck('answer', 'questionnaire_id');
                });

            $completedAt = GrrExamAnswers::where('exam_employee_id', $employee->id)
                ->where('take', $take)
                ->where('trial', self::MAX_TRIAL)
                ->max('updated_at');

            $rows = GrrQuestionnaireSettings::with('series:id,series_name')
                ->where('grr_setting_id', $exam->grr_setting_id)
                ->where('status', 0)
                ->ordered()
                ->get(['id', 'series_id', 'reference', 'defect', 'location'])
                ->values()
                ->map(function ($question, $index) use ($answers) {
                    $reference = trim((string) $question->reference);
                    $trials = [];
                    $allMatch = true;

                    foreach ([1, 2, 3] as $trial) {
                        $answer = isset($answers[$trial][$question->id])
                            ? trim((string) $answers[$trial][$question->id])
                            : null;
                        $trials[$trial] = $answer;

                        if ($answer === null || $answer !== $reference) {
                            $allMatch = false;
                        }
                    }

                    return [
                        'number'      => $index + 1,
                        'reference'   => $reference,
                        'series_name' => $question->series ? $question->series->series_name : '',
                        'defect'      => $question->defect,
                        'location'    => $question->location,
                        'trial_1'     => $trials[1],
                        'trial_2'     => $trials[2],
                        'trial_3'     => $trials[3],
                        'score'       => $allMatch ? 'Yes' : 'No',
                    ];
                })
                ->values();

            return response()->json([
                'result' => 1,
                'data'   => [
                    'exam' => [
                        'ctrl_number' => $exam->ctrl_number,
                        'description' => $exam->description,
                    ],
                    'employee' => [
                        'emp_id' => $employee->emp_id,
                        'name'   => str_replace('Ã±', 'ñ', $employee->getEmployeeAttribute->empname ?? ''),
                    ],
                    'date_taken' => $employee->exam_date ? \Carbon\Carbon::parse($employee->exam_date)->format('F d, Y') : ($completedAt ? \Carbon\Carbon::parse($completedAt)->format('F d, Y') : null),
                    'take'        => $take,
                    'is_current'  => $isCurrent,
                    'exam_result' => $takeResult, // 1 - Passed, 2 - Failed
                    'rows' => $rows,
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('fetchExamResultForEmployee failed: ' . $e->getMessage());

            return response()->json([
                'result'  => 0,
                'message' => 'Unable to load the examination result. Please try again.',
            ], 500);
        }
    }

    // Mark an employee who finished all 3 trials as passed (1) or failed (2)
    public function saveExamPassFail(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_grouping_id' => ['required', 'integer', Rule::exists('grr_exam_settings', 'id')->where('status', 0)],
            'exam_employee_id' => ['required', 'integer'],
            'exam_result'      => ['required', 'integer', 'in:1,2'],
        ]);

        if ($validator->fails()) {
            return response()->json(['result' => 0, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $outcome = DB::transaction(function () use ($request) {
                $employee = GrrExamEmployees::where('id', $request->exam_employee_id)
                    ->where('exam_grouping_id', $request->exam_grouping_id)
                    ->where('status', 0)
                    ->lockForUpdate()
                    ->first();

                if (!$employee) {
                    return 'This employee is not assigned to the selected examination.';
                }

                if ((int) $employee->exam_status !== 3) {
                    return 'The result can only be set once all 3 trials are completed.';
                }

                // Passed is final
                if ((int) $employee->exam_result === 1) {
                    return 'This employee is already marked as Passed.';
                }

                $take = $this->currentTake($employee);
                $result = (int) $request->exam_result;

                // Archive the result of this take (it is never removed, even when the exam is retaken)
                $completedAt = GrrExamAnswers::where('exam_employee_id', $employee->id)
                    ->where('take', $take)
                    ->where('trial', self::MAX_TRIAL)
                    ->max('updated_at');

                GrrExamTakeResults::updateOrCreate(
                    ['exam_employee_id' => $employee->id, 'take' => $take],
                    ['exam_result' => $result, 'completed_at' => $completedAt]
                );

                $retake = false;

                if ($result === 2 && $take < self::MAX_TAKE) {
                    // Failed: start the next take from trial 1 (previous answers and results stay)
                    $employee->take = $take + 1;
                    $employee->exam_status = 0;
                    $employee->exam_result = null;
                    $retake = true;
                } else {
                    $employee->exam_result = $result;
                }

                $employee->save();

                return [
                    'exam_result' => $employee->exam_result !== null ? (int) $employee->exam_result : null,
                    'take'        => (int) $employee->take,
                    'retake'      => $retake,
                    'message'     => $retake
                        ? 'Marked as Failed. Take ' . $employee->take . ' of the examination is now available.'
                        : 'Marked as ' . ($result === 1 ? 'Passed' : 'Failed') . '.',
                ];
            });

            if (!is_array($outcome)) {
                return response()->json(['result' => 0, 'message' => $outcome], 422);
            }

            return response()->json(['result' => 1] + $outcome);
        } catch (\Throwable $e) {
            Log::error('saveExamPassFail failed: ' . $e->getMessage());

            return response()->json(['result' => 0, 'message' => 'Unable to save the result. Please try again.'], 500);
        }
    }

    public function saveExamAnswers(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_grouping_id' => [
                'required',
                'integer',
                Rule::exists('grr_exam_settings', 'id')->where('status', 0),
            ],
            'exam_employee_id' => ['required', 'integer'],
            'trial'            => ['required', 'integer', 'between:1,3'],
            'answers'          => ['required', 'array', 'min:1'],
            'answers.*'        => ['required', 'string', 'in:0,1'],
        ], [
            'answers.*.required' => 'Please answer all items before saving.',
            'answers.*.in'       => 'Each answer must be either 0 or 1.',
        ]);

        if ($validator->fails()) {
            return response()->json(['result' => 0, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $result = DB::transaction(function () use ($request) {
                $employee = GrrExamEmployees::where('id', $request->exam_employee_id)
                    ->where('exam_grouping_id', $request->exam_grouping_id)
                    ->where('status', 0)
                    ->lockForUpdate()
                    ->first();

                if (!$employee) {
                    return 'This employee is not assigned to the selected examination.';
                }

                if ((int) $employee->exam_status === 3) {
                    return 'This examination has already been submitted.';
                }

                $trial = (int) $request->trial;
                $expectedTrial = $this->nextTrial($employee);

                if ($expectedTrial > self::MAX_TRIAL) {
                    return 'All trials of this examination have already been completed.';
                }

                if ($trial !== $expectedTrial) {
                    return 'Trial ' . $trial . ' is not the current trial. Please reload and try again.';
                }

                $exam = GrrExamSettings::findOrFail($request->exam_grouping_id);

                $questionIds = GrrQuestionnaireSettings::where('grr_setting_id', $exam->grr_setting_id)
                    ->where('status', 0)
                    ->pluck('id')
                    ->map(function ($id) { return (string) $id; })
                    ->all();

                $submittedIds = array_map('strval', array_keys($request->answers));

                if (count(array_diff($submittedIds, $questionIds)) > 0) {
                    return 'The submitted answers do not match the examination. Please reload and try again.';
                }

                if (count(array_diff($questionIds, $submittedIds)) > 0) {
                    return 'Please answer all items before saving.';
                }

                foreach ($request->answers as $questionId => $answer) {
                    GrrExamAnswers::updateOrCreate(
                        [
                            'exam_employee_id' => $employee->id,
                            'take'             => $this->currentTake($employee),
                            'trial'            => $trial,
                            'questionnaire_id' => (int) $questionId,
                        ],
                        ['answer' => $answer]
                    );
                }

                $employee->exam_status = $trial >= self::MAX_TRIAL ? 3 : $trial;
                $employee->save();

                return true;
            });

            if ($result !== true) {
                return response()->json(['result' => 0, 'message' => $result], 422);
            }

            $trial = (int) $request->trial;

            return response()->json([
                'result'    => 1,
                'completed' => $trial >= self::MAX_TRIAL,
                'message'   => $trial >= self::MAX_TRIAL
                    ? 'Trial 3 saved. The examination is now complete!'
                    : 'Trial ' . $trial . ' saved successfully! Next: Trial ' . ($trial + 1) . ' (' . self::TRIAL_LABELS[$trial + 1] . ').',
            ]);
        } catch (\Throwable $e) {
            Log::error('saveExamAnswers failed: ' . $e->getMessage());

            return response()->json([
                'result'  => 0,
                'message' => 'Unable to save your answers. Please try again.',
            ], 500);
        }
    }
}
