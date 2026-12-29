<?php

namespace App\Http\Controllers;

use App\Model\GrrSeriesSettings;
use App\Model\GrrSettings;
use App\Model\MsaAccuracyLevelSettings;
use App\Model\MsaExamAnswers;
use App\Model\MsaExamEmployees;
use App\Model\MsaExamSampleResults;
use App\Model\MsaExamSettings;
use App\Model\MsaQuestionnaireSettings;
use App\Model\MsaSampleSettings;
use App\Model\SystemOneHrisEmpInfo;
use Illuminate\Http\Request;
use App\Model\RapidXUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MsaExaminationDashboardController extends Controller
{
    // Each sample (Magplate / Sockets) can be taken up to 3 times; a failed take is kept and that sample is retaken
    private const MAX_TAKE = 3;

    // Magplate is answered in 3 trials per take, Sockets in 1 trial per take
    private const TRIALS = ['Magplate' => 3, 'Sockets' => 1];

    // The active MSA samples an exam covers: every sample (Magplate and Sockets) of its series and position
    private function examSampleIds(MsaExamSettings $exam)
    {
        return MsaSampleSettings::where('status', 0)
            ->where('series_id', $exam->series_id)
            ->when($exam->position_id, function ($query) use ($exam) {
                $query->where('position_id', $exam->position_id);
            })
            ->pluck('id');
    }

    // The progress of every sample (that has items) of an employee: [sample id => state].
    // A sample has its own takes: a take is Failed by the checker -> the next take; 3 failed takes or a Passed is final.
    private function sampleStates(MsaExamEmployees $ee)
    {
        $exam = $ee->relationLoaded('exam') ? $ee->exam : $ee->exam()->first();
        if (!$exam) return [];

        $items = MsaQuestionnaireSettings::whereIn('msa_sample_id', $this->examSampleIds($exam))->where('status', 0)->get(['id', 'msa_sample_id']);
        if ($items->isEmpty()) return [];

        $types = MsaSampleSettings::whereIn('id', $items->pluck('msa_sample_id')->unique())->pluck('type', 'id');
        $results = MsaExamSampleResults::where('exam_employee_id', $ee->id)->orderBy('take')->get(['msa_sample_id', 'take', 'exam_result'])->groupBy('msa_sample_id');
        $rows = MsaExamAnswers::where('exam_employee_id', $ee->id)->get(['questionnaire_id', 'take', 'trial']);

        $states = [];
        foreach ($items->groupBy('msa_sample_id') as $sampleId => $sampleItems) {
            $required = self::TRIALS[$types[$sampleId] ?? ''] ?? 1;
            $res = $results->get($sampleId, collect());
            $passed = $res->contains(function ($r) { return (int) $r->exam_result === 1; });
            $failed = $res->filter(function ($r) { return (int) $r->exam_result === 2; })->count();
            $final = $passed || $failed >= self::MAX_TAKE;
            $take = $final ? max(1, (int) $res->max('take')) : min(self::MAX_TAKE, $failed + 1);

            $ids = $sampleItems->pluck('id')->all();
            $sampleRows = $rows->whereIn('questionnaire_id', $ids);
            $trialsDone = $sampleRows->where('take', $take)->pluck('trial')->unique()->count();
            $current = $res->firstWhere('take', $take);

            $states[(int) $sampleId] = [
                'sample_id'   => (int) $sampleId,
                'type'        => $types[$sampleId] ?? null,
                'required'    => $required,
                'item_ids'    => $ids,
                'take'        => $take,
                'trials_done' => min($required, $trialsDone),
                'submitted'   => $trialsDone >= $required,
                'final'       => $final,
                'passed'      => $passed,
                'result'      => $current ? (int) $current->exam_result : null, // current take: 1 - Passed, 2 - Failed
                'results'     => $res->map(function ($r) { return ['take' => (int) $r->take, 'exam_result' => (int) $r->exam_result]; })->values()->all(),
                'started'     => $sampleRows->isNotEmpty() || $res->isNotEmpty(),
            ];
        }

        return $states;
    }

    // ['status' => 3 for checking / finished else 0, 'result' => 1 Passed / 2 Failed once every sample is final, else null]
    private function overallOf(array $states)
    {
        $all = collect($states);
        if ($all->isEmpty()) return ['status' => 0, 'result' => null];

        if ($all->every(function ($s) { return $s['final']; })) {
            return ['status' => 3, 'result' => $all->every(function ($s) { return $s['passed']; }) ? 1 : 2];
        }

        return ['status' => $all->every(function ($s) { return $s['final'] || $s['submitted']; }) ? 3 : 0, 'result' => null];
    }

    // [text, css class] of an employee's exam status: Not Started / In Progress / For Checking / Passed / Failed
    public function statusLabelOf(MsaExamEmployees $ee)
    {
        $states = $this->sampleStates($ee);
        $overall = $this->overallOf($states);

        if ($overall['result'] === 1) return ['Passed', 'text-success'];
        if ($overall['result'] === 2) return ['Failed', 'text-danger'];
        if ($overall['status'] === 3) return ['For Checking', 'text-info'];

        $started = collect($states)->contains(function ($s) { return $s['started']; });

        return [$started ? 'In Progress' : 'Not Started', $started ? 'text-warning' : 'text-secondary'];
    }

    private function previousTakesText(array $results)
    {
        return collect($results)->map(function ($r) { return 'Take ' . $r['take'] . ': ' . ($r['exam_result'] === 1 ? 'Passed' : 'Failed'); })->implode(', ');
    }

    // Emails the exam's concerned personnel/s when the 3rd take of a sample is about to start. Returns an error message or null.
    private function notifyBeforeThirdTake(MsaExamEmployees $ee, MsaExamSettings $exam, $sampleId, array $results)
    {
        $recipients = RapidXUser::whereIn('employee_number', $exam->concernedPersonnelList())
            ->get(['employee_number', 'name', 'email'])
            ->filter(function ($user) { return !empty($user->email); })
            ->values();

        if ($recipients->isEmpty()) {
            return 'The concerned personnel/s to notify before the 3rd take is not set or has no email. Please set it in MSA Questionnaire Settings.';
        }

        try {
            $sample = MsaSampleSettings::with('position:id,position')->find($sampleId);

            Mail::send('mail.msa_exam_third_take_notification', [
                'superiorName'  => $recipients->pluck('name')->implode(', '),
                'employeeName'  => $this->personName($ee->emp_id) ?: $ee->emp_id,
                'empNo'         => $ee->emp_id,
                'previousTakes' => $this->previousTakesText($results),
                'msaLabel'      => ($sample ? $sample->msa_no . ($sample->type ? ' (' . $sample->type . ')' : '') : '-') . ' - ' . optional($exam->series)->series_name,
                'position'      => optional(optional($sample)->position)->position ?: '-',
                'dateSent'      => now()->timezone('Asia/Manila')->format('F d, Y'),
            ], function ($message) use ($recipients, $ee, $sample) {
                $message->to($recipients->pluck('email')->all())
                    ->subject('TRDSv2 MSA Exam: 3rd take notice' . ($sample && $sample->type ? ' (' . $sample->type . ')' : '') . ' - ' . ($this->personName($ee->emp_id) ?: $ee->emp_id));
            });
        } catch (\Throwable $e) {
            Log::error('notifyBeforeThirdTake (MSA) failed: ' . $e->getMessage());

            return 'Unable to email the concerned personnel/s before the 3rd take. Please try again.';
        }

        return null;
    }

    public function index()
    {
        return view('recertification.msa_examination_dashboard', [
            'sections' => GrrSettings::SECTIONS,
        ]);
    }

    // Positions of a section that have an active MSA sample (the examinations are grouped by position)
    public function fetchPositionsBySection(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'section' => ['required', 'string', Rule::in(GrrSettings::SECTIONS)],
        ]);

        if ($validator->fails()) {
            return response()->json(['result' => 0, 'message' => $validator->errors()->first()], 422);
        }

        $samples = MsaSampleSettings::with('position:id,position')
            ->where('status', 0)
            ->whereHas('series', function ($q) use ($request) {
                $q->where('type', 'Variable')->where('status', 0)->where('section', $request->section);
            })
            ->get(['id', 'position_id']);

        $positions = $samples->groupBy('position_id')
            ->map(function ($group, $positionId) use ($request) {
                return [
                    'id'         => (int) $positionId,
                    'position'   => optional($group->first()->position)->position,
                    'section'    => $request->section,
                    'exam_count' => MsaExamEmployees::whereHas('exam', function ($q) use ($positionId, $request) {
                        $q->where('position_id', $positionId)->where('section', $request->section)->where('status', 0);
                    })->count(),
                ];
            })
            ->sortBy('position')
            ->values();

        return response()->json(['result' => 1, 'data' => $positions]);
    }

    // The employees of the examinations of this position

    // The examination date: the edited date when there is one, otherwise the date the examination was created
    private function examDateOf($employee)
    {
        $date = $employee->exam_date ?: $employee->created_at;

        return $date ? \Carbon\Carbon::parse($date) : null;
    }

    public function updateExamDate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_employee_id' => ['required', 'integer', Rule::exists('msa_exam_employees', 'id')],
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
            $employee = MsaExamEmployees::findOrFail($request->exam_employee_id);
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

    public function fetchExamsByPosition(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'position_id' => ['required', 'integer'],
            'section'     => ['required', 'string', Rule::in(GrrSettings::SECTIONS)],
        ]);

        if ($validator->fails()) {
            return response()->json(['result' => 0, 'message' => $validator->errors()->first()], 422);
        }

        $employees = MsaExamEmployees::with(['getEmployeeAttribute', 'exam'])
            ->whereHas('exam', function ($q) use ($request) {
                $q->where('position_id', $request->position_id)->where('section', $request->section)->where('status', 0);
            })
            ->orderByDesc('id')
            ->get();

        $exams = $employees
            ->map(function ($ee) {
                $employee = $ee->getEmployeeAttribute;
                $name = $employee ? trim($employee->FirstName . ' ' . $employee->LastName) : $ee->emp_id;
                $states = $this->sampleStates($ee);
                $overall = $this->overallOf($states);

                return [
                    'id'          => $ee->id,
                    'emp_id'      => $ee->emp_id,
                    'name'        => str_replace('Ã±', 'ñ', $name),
                    'series_name' => optional(optional($ee->exam)->series)->series_name,
                    'venue'       => optional($ee->exam)->venue,
                    'exam_status' => $overall['status'],
                    'exam_result' => $overall['result'], // 1 - Passed, 2 - Failed
                    'started'     => collect($states)->contains(function ($st) { return $st['started']; }),
                    // checked result of every take of every sample
                    'history'     => collect($states)->flatMap(function ($st) {
                        return collect($st['results'])->map(function ($r) use ($st) { return $r + ['type' => $st['type']]; });
                    })->values(),
                    'take'        => max(1, (int) collect($states)->max('take')),
                    'exam_date'       => optional($this->examDateOf($ee))->format('Y-m-d'),
                    'exam_date_label' => optional($this->examDateOf($ee))->format('F d, Y'),
                ];
            })
            ->values();

        return response()->json(['result' => 1, 'data' => $exams]);
    }

    // The examination of an employee: every active MSA sample of the exam's series with its picture and questionnaire items
    public function fetchExaminationForEmployee(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_employee_id' => ['required', 'integer'],
        ]);

        if ($validator->fails()) {
            return response()->json(['result' => 0, 'message' => $validator->errors()->first()], 422);
        }

        $ee = MsaExamEmployees::with('getEmployeeAttribute')->find($request->exam_employee_id);
        $exam = $ee ? MsaExamSettings::with(['series:id,section,series_name'])->find($ee->exam_id) : null;

        if (!$ee || !$exam) {
            return response()->json(['result' => 0, 'message' => 'Examination not found.'], 404);
        }

        $samples = MsaSampleSettings::with('position:id,position')
            ->whereIn('id', $this->examSampleIds($exam))
            ->orderBy('type')
            ->orderBy('id')
            ->get();

        $items = MsaQuestionnaireSettings::whereIn('msa_sample_id', $samples->pluck('id'))
            ->where('status', 0)
            ->ordered()
            ->with('parameter:id,parameter')
            ->get(['id', 'msa_sample_id', 'parameter_id', 'reference'])
            ->groupBy('msa_sample_id');

        $allRows = MsaExamAnswers::where('exam_employee_id', $ee->id)->orderBy('trial')->get(['questionnaire_id', 'take', 'trial', 'answer']);
        $states = $this->sampleStates($ee);
        $overall = $this->overallOf($states);
        $levels = MsaAccuracyLevelSettings::where('status', 0)->orderBy('tolerance_from')->get();

        $employee = $ee->getEmployeeAttribute;
        $name = $employee ? trim($employee->FirstName . ' ' . $employee->LastName) : $ee->emp_id;

        return response()->json([
            'result' => 1,
            'data'   => [
                'exam' => [
                    'exam_status' => $overall['status'],
                    'exam_result' => $overall['result'], // 1 - Passed, 2 - Failed
                    'exam_date_label' => optional($this->examDateOf($ee))->format('F d, Y'),
                    'max_take'    => self::MAX_TAKE,
                    'station'     => $exam->station,
                    'conducted_by' => $this->personName($exam->conducted_by),
                    'checked_by'  => collect($exam->checked_by ?: [])->map(function ($no) { return $this->personName($no); })->all(),
                    'description' => $exam->description,
                    'purpose'     => $exam->purpose,
                    'instruction' => $exam->instruction,
                    'id'          => $ee->id,
                    'venue'       => $exam->venue,
                    'series_name' => optional($exam->series)->series_name,
                    'section'     => optional($exam->series)->section,
                    'emp_id'      => $ee->emp_id,
                    'name'        => str_replace('Ã±', 'ñ', $name),
                ],
                'samples' => $samples->map(function ($sample) use ($items, $allRows, $levels, $states) {
                    $sampleItems = $items->get($sample->id) ?? collect();
                    $state = $states[$sample->id] ?? ['take' => 1, 'required' => self::TRIALS[$sample->type] ?? 1, 'trials_done' => 0, 'submitted' => false, 'final' => false, 'result' => null, 'results' => []];
                    $submitted = !$sampleItems->isEmpty() && $state['submitted'];

                    // the answers of this sample's current take, per questionnaire item
                    $answerRows = $allRows->where('take', $state['take'])->groupBy('questionnaire_id');

                    return [
                        'id'              => $sample->id,
                        'msa_no'          => $sample->msa_no,
                        'position'        => optional($sample->position)->position,
                        'type'            => $sample->type,
                        'image'           => $sample->image,
                        'take'            => $state['take'],
                        'max_take'        => self::MAX_TAKE,
                        'results'         => $state['results'], // checked takes: [{take, exam_result}]
                        'final'           => $state['final'],
                        'trials_required' => $state['required'],
                        'trials_done'     => $state['trials_done'],
                        'submitted'       => $submitted,
                        'result'          => $state['result'], // current take: 1 - Passed, 2 - Failed
                        'questions'       => $sampleItems->values()->map(function ($item, $index) use ($answerRows, $levels, $submitted) {
                            return [
                                'id'      => $item->id,
                                'number'  => $index + 1,
                                'parameter' => optional($item->parameter)->parameter,
                                // the reference is only revealed once the sample is submitted
                                'reference' => $submitted ? $item->reference : null,
                                // one entry per submitted trial
                                'answers' => $answerRows->get($item->id, collect())->map(function ($row) use ($item, $levels, $submitted) {
                                    $ref = $this->toNumber($item->reference);
                                    $ans = $this->toNumber($row->answer);

                                    return [
                                        'trial'  => (int) $row->trial,
                                        'answer' => $row->answer,
                                        // Reference - Answer
                                        'diff'   => ($submitted && $ref !== null && $ans !== null) ? number_format($ref - $ans, 3, '.', '') : null,
                                        'level'  => $this->levelFor($levels, $this->deviation($row->answer, $item->reference)),
                                    ];
                                })->values()->all(),
                            ];
                        })->all(),
                    ];
                })->values(),
            ],
        ]);
    }

    // Extracts the number from values such as "12.500", "+/- 0.004" or "0.004 mm"
    private function toNumber($value)
    {
        return preg_match('/-?\d+(?:\.\d+)?/', str_replace(['+/-', "\xC2\xB1"], '', (string) $value), $m) ? (float) $m[0] : null;
    }

    private function personName($empNo)
    {
        if (!$empNo) return null;

        $person = SystemOneHrisEmpInfo::where('EmpNo', $empNo)->first(['FirstName', 'LastName']);

        return $person ? str_replace('Ã±', 'ñ', trim($person->FirstName . ' ' . $person->LastName)) : $empNo;
    }

    // |answer - reference|, or null when either is not a number
    private function deviation($answer, $reference)
    {
        $a = $this->toNumber($answer);
        $r = $this->toNumber($reference);

        return ($a === null || $r === null) ? null : abs($a - $r);
    }

    // The accuracy level whose +/- range contains the deviation
    private function levelFor($levels, $deviation)
    {
        if ($deviation === null) return null;

        $level = $levels->first(function ($l) use ($deviation) {
            return $deviation >= (float) $l->tolerance_from - 1e-9 && $deviation <= (float) $l->tolerance_to + 1e-9;
        });

        return $level ? ['level' => $level->level, 'remark' => $level->remark, 'tolerance' => number_format((float) $level->tolerance_to, 3, '.', '')] : ['level' => null, 'remark' => 'Out of range', 'tolerance' => null];
    }

    // Saves the employee's answers of one sample (every item of it; one trial at a time)
    public function saveMsaExamAnswers(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_employee_id' => ['required', 'integer'],
            'answers'   => ['required', 'array', 'min:1'],
            'answers.*' => ['required', 'regex:/^-?\d+(\.\d{1,3})?$/'],
        ], [
            'answers.*.required' => 'Please answer all items.',
            'answers.*.regex'    => 'Answers must be numbers with up to 3 decimal places.',
        ]);

        if ($validator->fails()) {
            return response()->json(['result' => 0, 'message' => $validator->errors()->first()], 422);
        }

        $ee = MsaExamEmployees::find($request->exam_employee_id);
        $exam = $ee ? MsaExamSettings::with('series:id,series_name')->find($ee->exam_id) : null;

        if (!$ee || !$exam) {
            return response()->json(['result' => 0, 'message' => 'Examination not found.'], 404);
        }

        $items = MsaQuestionnaireSettings::whereIn('msa_sample_id', $this->examSampleIds($exam))->where('status', 0)->get()->keyBy('id');

        $answers = $request->answers;
        $submittedIds = array_map('intval', array_keys($answers));

        if (count(array_diff($submittedIds, $items->keys()->all())) > 0) {
            return response()->json(['result' => 0, 'message' => 'Invalid answers submitted.'], 422);
        }

        // one sample (Magplate / Sockets) is submitted at a time, with every one of its items answered
        $sampleIds = $items->only($submittedIds)->pluck('msa_sample_id')->unique()->values();
        if ($sampleIds->count() !== 1) {
            return response()->json(['result' => 0, 'message' => 'Please answer one sample at a time.'], 422);
        }

        $sampleId = (int) $sampleIds->first();
        $sampleItemIds = $items->where('msa_sample_id', $sampleId)->keys()->all();
        if (count(array_diff($sampleItemIds, $submittedIds)) > 0) {
            return response()->json(['result' => 0, 'message' => 'Please answer all items.'], 422);
        }

        // the sample's own take; Magplate has 3 trials per take, Sockets 1
        $state = $this->sampleStates($ee)[$sampleId] ?? null;
        if (!$state) {
            return response()->json(['result' => 0, 'message' => 'Examination not found.'], 404);
        }

        if ($state['final']) {
            return response()->json(['result' => 0, 'message' => 'This sample is already finished.'], 422);
        }

        $take = $state['take'];
        $required = $state['required'];
        $trial = $state['trials_done'] + 1;

        if ($trial > $required) {
            return response()->json(['result' => 0, 'message' => 'All trials of this sample were already submitted for the current take. It is waiting to be checked.'], 422);
        }

        try {
            DB::beginTransaction();

            foreach ($submittedIds as $id) {
                MsaExamAnswers::updateOrCreate(
                    ['exam_id' => $exam->id, 'exam_employee_id' => $ee->id, 'questionnaire_id' => $id, 'take' => $take, 'trial' => $trial],
                    ['answer' => trim($answers[$id])]
                );
            }

            $overall = $this->overallOf($this->sampleStates($ee));
            $ee->exam_status = $overall['status'];
            $ee->save();

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('saveMsaExamAnswers failed: ' . $e->getMessage());

            return response()->json(['result' => 0, 'message' => 'Failed to submit your answers.'], 500);
        }

        $forChecking = $trial >= $required;

        return response()->json([
            'result'  => 1,
            'outcome' => $forChecking ? 'for_checking' : 'partial',
            'message' => $forChecking ? 'Answers submitted. This sample is now for checking.' : 'Trial ' . $trial . ' of ' . $required . ' submitted. Please continue with the remaining trial/s.',
        ]);
    }

    // The checker marks a sample's current take as Passed or Failed.
    // Passed is final. Failed -> that sample is retaken (up to 3 takes); the concerned personnel/s are emailed
    // before the 3rd take starts. The examination is Passed when every sample passed, Failed when a sample failed 3 times.
    public function saveMsaExamPassFail(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'exam_employee_id' => ['required', 'integer'],
            'msa_sample_id'    => ['required', 'integer'],
            'exam_result'      => ['required', 'integer', 'in:1,2'],
        ]);

        if ($validator->fails()) {
            return response()->json(['result' => 0, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $outcome = DB::transaction(function () use ($request) {
                $ee = MsaExamEmployees::where('id', $request->exam_employee_id)->lockForUpdate()->first();
                $exam = $ee ? MsaExamSettings::with('series:id,series_name')->find($ee->exam_id) : null;

                if (!$ee || !$exam) {
                    return 'Examination not found.';
                }

                $sampleId = (int) $request->msa_sample_id;
                $result = (int) $request->exam_result;
                $state = $this->sampleStates($ee)[$sampleId] ?? null;

                if (!$state) {
                    return 'This sample is not part of the examination.';
                }

                if ($state['final']) {
                    return 'This sample is already finished.';
                }

                // The sample must have all of its trials submitted for this take
                if (!$state['submitted']) {
                    return 'The result can only be set once all trials of this sample are submitted.';
                }

                $take = $state['take'];
                $label = $state['type'] ?: 'Sample';

                MsaExamSampleResults::create(['exam_employee_id' => $ee->id, 'msa_sample_id' => $sampleId, 'take' => $take, 'exam_result' => $result]);

                $retake = $result === 2 && $take < self::MAX_TAKE;

                // The failed take was the 2nd: the 3rd take is about to start, inform the concerned personnel/s
                if ($retake && $take === self::MAX_TAKE - 1) {
                    $results = array_merge($state['results'], [['take' => $take, 'exam_result' => 2]]);
                    $error = $this->notifyBeforeThirdTake($ee, $exam, $sampleId, $results);
                    if ($error) {
                        throw new \RuntimeException($error);
                    }
                    $ee->superior_notified_at = now();
                }

                $overall = $this->overallOf($this->sampleStates($ee));
                $ee->exam_status = $overall['status'];
                $ee->exam_result = $overall['result'];
                $ee->save();

                return [
                    'exam_result' => $overall['result'],
                    'retake'      => $retake,
                    'take'        => $retake ? $take + 1 : $take,
                    'message'     => $retake
                        ? $label . ' marked as Failed. Take ' . ($take + 1) . ' of ' . $label . ' is now available.'
                        : ($result === 1 ? $label . ' marked as Passed.' : $label . ' marked as Failed. This was the last take.'),
                ];
            });

            if (!is_array($outcome)) {
                return response()->json(['result' => 0, 'message' => $outcome], 422);
            }

            return response()->json(['result' => 1] + $outcome);
        } catch (\RuntimeException $e) {
            return response()->json(['result' => 0, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('saveMsaExamPassFail failed: ' . $e->getMessage());

            return response()->json(['result' => 0, 'message' => 'Unable to save the result. Please try again.'], 500);
        }
    }
}
