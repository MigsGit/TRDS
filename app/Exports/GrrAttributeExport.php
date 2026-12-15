<?php

namespace App\Exports;

use App\Model\GrrExamAnswers;
use App\Model\GrrExamEmployees;
use App\Model\GrrExamSettings;
use App\Model\GrrQuestionnaireSettings;
use App\Model\SystemOneHrisEmpInfo;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class GrrAttributeExport
{
    private const FIRST_ROW = 6;
    private const MAX_APPRAISERS = 3;
    private const TRIALS = 3;
    private const APPRAISER_LABELS = ['A', 'B', 'C'];

    // Per appraiser: trial columns, then Score, Score vs Attribute, False Reject, False Accept
    private const APPRAISER_COLS = [
        ['trials' => ['E', 'F', 'G'], 'score' => 'H', 'attr' => 'I', 'fr' => 'J', 'fa' => 'K'],
        ['trials' => ['L', 'M', 'N'], 'score' => 'O', 'attr' => 'P', 'fr' => 'Q', 'fa' => 'R'],
        ['trials' => ['S', 'T', 'U'], 'score' => 'V', 'attr' => 'W', 'fr' => 'X', 'fa' => 'Y'],
    ];

    private $exam;
    private $appraisers = [];
    private $samples = [];
    private $dateTaken = '';
    private $lastRow;

    public function __construct(GrrExamSettings $exam)
    {
        $this->exam = $exam;
        $this->loadData();
    }

    public function filename(): string
    {
        return 'GRR Attribute - ' . preg_replace('/[^A-Za-z0-9._-]+/', '_', $this->exam->ctrl_number) . '.xlsx';
    }

    // "First Last" of an HRIS employee number, blank when not set
    private function personnelName($empNo): string
    {
        if (!$empNo) {
            return '';
        }

        $employee = SystemOneHrisEmpInfo::where('EmpNo', $empNo)->first(['FirstName', 'LastName']);

        return $employee
            ? str_replace('Ã±', 'ñ', trim($employee->FirstName . ' ' . $employee->LastName))
            : '';
    }

    private function loadData(): void
    {
        $employees = GrrExamEmployees::with('getEmployeeAttribute')
            ->where('exam_grouping_id', $this->exam->id)
            ->where('status', 0)
            ->where(function ($query) {
                // finished at least trial 1 (a retake resets the status, but the earlier take still has answers)
                $query->where('exam_status', '>=', 1)->orWhere('take', '>', 1);
            })
            ->orderBy('id')
            ->limit(self::MAX_APPRAISERS)
            ->get();

        $answers = GrrExamAnswers::whereIn('exam_employee_id', $employees->pluck('id'))
            ->get(['exam_employee_id', 'take', 'questionnaire_id', 'trial', 'answer'])
            ->groupBy('exam_employee_id');

        $completedAt = null;

        foreach ($employees as $employee) {
            $byTrial = [];
            $employeeAnswers = $answers->get($employee->id, collect());
            // A failed employee is exported with the latest take that has answers; earlier takes are ignored
            // and unanswered trials stay blank
            $latestTake = $employeeAnswers->max('take');
            $latestAnswers = $employeeAnswers->where('take', $latestTake);

            foreach ($latestAnswers as $row) {
                $byTrial[(int) $row->trial][$row->questionnaire_id] = trim((string) $row->answer);
            }

            $finished = $latestAnswers->where('trial', self::TRIALS)->max('updated_at');
            if ($finished && (!$completedAt || $finished > $completedAt)) {
                $completedAt = $finished;
            }

            $this->appraisers[] = [
                'name'             => str_replace('Ã±', 'ñ', $employee->getEmployeeAttribute->empname ?? $employee->emp_id),
                'station'          => trim((string) $employee->station),
                'detailed_station' => trim((string) $employee->detailed_station),
                'take'             => (int) ($latestTake ?: 1),
                'answers'          => $byTrial,
            ];
        }

        $this->dateTaken = $completedAt ? Carbon::parse($completedAt)->format('F d, Y') : '';

        $this->samples = GrrQuestionnaireSettings::where('grr_setting_id', $this->exam->grr_setting_id)
            ->where('status', 0)
            ->ordered()
            ->get(['id', 'reference', 'defect', 'location'])
            ->values();

        $this->lastRow = self::FIRST_ROW + max(1, $this->samples->count()) - 1;
    }

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        $summary = $spreadsheet->getActiveSheet();
        $summary->setTitle('Summary of ARR');
        $data = $spreadsheet->createSheet();
        $data->setTitle('ARR');

        $this->buildDataSheet($data);
        $this->buildSummarySheet($summary);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    // ---------------------------------------------------------------- ARR

    private function buildDataSheet(Worksheet $ws): void
    {
        $first = self::FIRST_ROW;
        $last = $this->lastRow;

        $ws->mergeCells('A2:AA2');
        $ws->setCellValue('A2', 'MEASUREMENT DATA');

        $ws->mergeCells('A3:B3')->setCellValue('A3', 'Name of Appraisers');
        $ws->mergeCells('A4:A5')->setCellValue('A4', 'Sample No.');
        $ws->mergeCells('B4:B5')->setCellValue('B4', 'Reference');
        $ws->mergeCells('C3:C5')->setCellValue('C3', 'Defect');
        $ws->mergeCells('D3:D5')->setCellValue('D3', 'Location');

        foreach (self::APPRAISER_COLS as $i => $c) {
            $ws->mergeCells("{$c['trials'][0]}3:{$c['trials'][2]}3")->setCellValue("{$c['trials'][0]}3", 'Appraiser ' . ($i + 1));
            $ws->mergeCells("{$c['trials'][0]}4:{$c['trials'][2]}4");
            if (isset($this->appraisers[$i])) {
                $appraiser = $this->appraisers[$i];
                $station = implode(' - ', array_filter([$appraiser['station'], $appraiser['detailed_station']]));
                $lines = array_filter([
                    $appraiser['name'],
                    $station,
                    $appraiser['take'] > 1 ? 'Take ' . $appraiser['take'] : '',
                ]);
                $ws->setCellValue("{$c['trials'][0]}4", implode("\n", $lines));
            }
            foreach ($c['trials'] as $t => $col) {
                $ws->setCellValue($col . '5', 'T' . ($t + 1));
            }
            foreach (['score' => 'Score', 'attr' => 'Score vs. Attribute', 'fr' => 'False Reject', 'fa' => 'False Accept'] as $key => $label) {
                $ws->mergeCells("{$c[$key]}3:{$c[$key]}5")->setCellValue("{$c[$key]}3", $label);
            }
        }

        $ws->mergeCells('Z3:AA4')->setCellValue('Z3', 'OVERALL');
        $ws->setCellValue('Z5', 'Score');
        $ws->setCellValue('AA5', 'Score vs. Attribute');

        foreach ($this->samples as $index => $sample) {
            $r = $first + $index;

            $ws->setCellValue("A{$r}", $index + 1);
            $ws->setCellValue("B{$r}", $this->toNumber($sample->reference));
            $ws->setCellValue("C{$r}", $sample->defect !== null && trim($sample->defect) !== '' ? $sample->defect : '-');
            $ws->setCellValue("D{$r}", $sample->location);

            foreach (self::APPRAISER_COLS as $i => $c) {
                foreach ($c['trials'] as $t => $col) {
                    $answer = $this->appraisers[$i]['answers'][$t + 1][$sample->id] ?? null;
                    if ($answer !== null && $answer !== '') {
                        $ws->setCellValue($col . $r, $this->toNumber($answer));
                    }
                }

                [$t1, , $t3] = $c['trials'];
                $t2 = $c['trials'][1];
                $range = "\${$t1}{$r}:\${$t3}{$r}";

                $ws->setCellValue("{$c['score']}{$r}", "=IF(COUNTBLANK({$range})=3,\"\",IF(AND({$t1}{$r}={$t2}{$r},{$t1}{$r}={$t3}{$r},{$t2}{$r}={$t3}{$r}),\"Yes\",\"No\"))");
                $ws->setCellValue("{$c['attr']}{$r}", "=IF(COUNTBLANK({$range})=3,\"\",IF(AND({$t1}{$r}=\$B{$r},{$t2}{$r}=\$B{$r},{$t3}{$r}=\$B{$r}),\"Yes\",\"No\"))");
                $ws->setCellValue("{$c['fr']}{$r}", "=IF(AND({$c['score']}{$r}=\"yes\",{$c['attr']}{$r}=\"no\",B{$r}=1),1,0)");
                $ws->setCellValue("{$c['fa']}{$r}", "=IF(AND({$c['score']}{$r}=\"yes\",{$c['attr']}{$r}=\"no\",{$c['fr']}{$r}=0),1,0)");
            }

            $agree = [];
            $agreeRef = [];
            foreach (range(0, self::TRIALS - 1) as $t) {
                $cells = [];
                foreach (self::APPRAISER_COLS as $c) {
                    $cells[] = '$' . $c['trials'][$t] . $r;
                }
                [$a, $b, $cc] = $cells;
                $agree[] = "AND({$a}={$b},{$b}={$cc},{$a}={$cc})";
                $agreeRef[] = "AND({$a}={$b},{$b}={$cc},{$a}={$cc},{$a}=\$B{$r},{$b}=\$B{$r},{$cc}=\$B{$r})";
            }
            $ws->setCellValue("Z{$r}", "=IF(COUNTBLANK(\$E{$r}:\$G{$r})=3,\"\",IF(AND(" . implode(',', $agree) . "),\"All Agreed\",\"With Disagreement\"))");
            $ws->setCellValue("AA{$r}", "=IF(COUNTBLANK(\$E{$r}:\$G{$r})=3,\"\",IF(AND(" . implode(',', $agreeRef) . "),\"All Agreed\",\"With Disagreement\"))");
        }

        $this->styleRange($ws, 'A2:AA2', true);
        $this->styleRange($ws, "A3:AA{$last}", true);
        $ws->getStyle('A2:AA2')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 12],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $this->fill($ws, 'A3:AA5', 'D9D9D9');
        $ws->getStyle('A3:AA5')->getFont()->setBold(true);
        $ws->getStyle('A3:AA5')->getAlignment()->setWrapText(true);
        $ws->getStyle("C{$first}:D{$last}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

        $ws->getColumnDimension('A')->setWidth(11);
        $ws->getColumnDimension('B')->setWidth(11);
        $ws->getColumnDimension('C')->setWidth(34);
        $ws->getColumnDimension('D')->setWidth(18);
        foreach (['H', 'I', 'O', 'P', 'V', 'W'] as $col) {
            $ws->getColumnDimension($col)->setWidth(11);
        }
        foreach (['J', 'K', 'Q', 'R', 'X', 'Y'] as $col) {
            $ws->getColumnDimension($col)->setWidth(8);
        }
        $ws->getColumnDimension('Z')->setWidth(18);
        $ws->getColumnDimension('AA')->setWidth(18);
        $ws->getRowDimension(4)->setRowHeight(58);
        $ws->getStyle('E4:U4')->getAlignment()->setWrapText(true);
        $ws->freezePane('E6');
    }

    // ------------------------------------------------------------ Summary

    private function buildSummarySheet(Worksheet $ws): void
    {
        $first = self::FIRST_ROW;
        $last = $this->lastRow;
        $arr = function (string $col) use ($first, $last): string {
            return "'ARR'!{$col}{$first}:{$col}{$last}";
        };
        $arrFirst = function (string $col) use ($first): string {
            return "'ARR'!{$col}{$first}";
        };

        $ws->mergeCells('A1:Z2')->setCellValue('A1', 'Gage Repeatability & Reproducibility (Attribute)');

        $names = [];
        foreach ($this->appraisers as $i => $a) {
            $names[] = self::APPRAISER_LABELS[$i] . ': ' . $a['name'];
        }

        $ws->mergeCells('A4:E5')->setCellValue('A4', 'Tester/Gauge Name:');
        $ws->mergeCells('F4:L5')->setCellValue('F4', implode("\n", $names));
        $ws->getStyle('F4')->getAlignment()->setWrapText(true);
        $ws->mergeCells('A6:E6')->setCellValue('A6', 'Model no:');
        $ws->mergeCells('F6:L6')->setCellValue('F6', $this->exam->grrSetting->grr_sample ?? '');
        $ws->mergeCells('A7:E7')->setCellValue('A7', 'Serial no:');
        $ws->mergeCells('F7:L7')->setCellValue('F7', $this->exam->grrSetting->grr_no ?? '');
        $ws->mergeCells('A8:E8')->setCellValue('A8', 'Identification No.:');
        $ws->mergeCells('F8:L8')->setCellValue('F8', $this->exam->ctrl_number);
        $ws->mergeCells('A9:E9')->setCellValue('A9', 'Calibration Date:');
        $ws->mergeCells('F9:L9');
        $ws->mergeCells('A10:E10')->setCellValue('A10', 'Venue:');
        $ws->mergeCells('F10:L10')->setCellValue('F10', (string) $this->exam->venue);
        $this->styleRange($ws, 'A10:L10', false);
        $ws->getStyle('A10:E10')->getFont()->setBold(true);

        $ws->mergeCells('S4:V4')->setCellValue('S4', 'Date of MSA Study:');
        $ws->mergeCells('W4:Z4')->setCellValue('W4', $this->dateTaken)->getStyle('W4')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $ws->mergeCells('S5:V5')->setCellValue('S5', 'Humidity (%RH):');
        $ws->mergeCells('W5:Z5')->setCellValue('W5', 'n/a')->getStyle('W5')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $ws->mergeCells('S6:V6')->setCellValue('S6', 'Temperature (ºC):');
        $ws->mergeCells('W6:Z6')->setCellValue('W6', 'n/a')->getStyle('W6')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $ws->mergeCells('S7:V7')->setCellValue('S7', 'No. of Appraisers:');
        $ws->mergeCells('W7:Z7')->setCellValue('W7', count($this->appraisers))->getStyle('W7')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $ws->mergeCells('S8:V8')->setCellValue('S8', 'No. of Samples:');
        $ws->mergeCells('W8:Z8')->setCellValue('W8', $this->samples->count())->getStyle('W8')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $ws->mergeCells('S9:V9')->setCellValue('S9', 'No. of Trials:');
        $ws->mergeCells('S15:V15')->setCellValue('S15', $this->personnelName($this->exam->conducted_by))->getStyle('S15')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $ws->mergeCells('W9:Z9')->setCellValue('W9', self::TRIALS)->getStyle('W9')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $ws->mergeCells('S11:V11')->setCellValue('S11', 'Conducted By:');
        $ws->mergeCells('W11:Z11')->setCellValue('W11', 'Checked By:');
        $ws->mergeCells('S12:V14');

        // Checked By: one checker uses the full W:Z block, two checkers split it in half (W:X and Y:Z)
        $checkers = array_slice($this->exam->checkedByList(), 0, 2);
        $checkerBlocks = count($checkers) > 1 ? [['W', 'X'], ['Y', 'Z']] : [['W', 'Z']];
        foreach ($checkerBlocks as $i => [$from, $to]) {
            $ws->mergeCells("{$from}12:{$to}14");
            $ws->mergeCells("{$from}15:{$to}15")
                ->setCellValue("{$from}15", $this->personnelName($checkers[$i] ?? null))
                ->getStyle("{$from}15")->getAlignment()
                ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
                ->setWrapText(true);
        }



        $ws->setCellValue('B11', 'Reason for the Study:');
        $ws->mergeCells('C12:J12')->setCellValue('C12', 'AFTER CALIBRATION');
        $ws->mergeCells('L12:R12')->setCellValue('L12', 'NEW MEASURING EQUIPMENT');
        $ws->mergeCells('C14:J14')->setCellValue('C14', 'AS NEEDED');
        $ws->mergeCells('A17:Z17')->setCellValue('A17', 'Total Number of Matched Decision');
        $ws->mergeCells('C18:N18')->setCellValue('C18', '% Appraiser');
        $ws->mergeCells('O18:Z18')->setCellValue('O18', '% Score vs. Attribute');
        $ws->mergeCells('A18:B19')->setCellValue('A18', 'Source');

        // Block start columns: C,G,K = % Appraiser (Score), O,S,W = vs Attribute
        $blocks = [
            ['C', 'D', 'E', 'F', 'score', 0, false], ['G', 'H', 'I', 'J', 'score', 1, false], ['K', 'L', 'M', 'N', 'score', 2, false],
            ['O', 'P', 'Q', 'R', 'attr', 0, true], ['S', 'T', 'U', 'V', 'attr', 1, true], ['W', 'X', 'Y', 'Z', 'attr', 2, true],
        ];

        $labels = [
            20 => 'Total Inspected', 21 => '# Matched', 22 => 'False Negative', 23 => 'False Positive',
            24 => 'Mixed', 25 => '95 % UCI', 26 => 'Calculated Score', 27 => '95 % LCI',
        ];
        foreach ($labels as $row => $label) {
            $ws->mergeCells("A{$row}:B{$row}")->setCellValue("A{$row}", $label);
        }
        $ws->mergeCells('C22:N22');
        $ws->mergeCells('C23:N23');
        $ws->mergeCells('C24:N24');
        $ws->setCellValue('C22', '(Appraiser biased toward rejection)');
        $ws->setCellValue('C23', '(Appraiser biased toward acceptance)');

        foreach ($blocks as [$c1, $c2, $c3, $c4, $kind, $idx, $isAttr]) {
            $cols = self::APPRAISER_COLS[$idx];
            $dataCol = $cols[$kind];
            $range = "{$c1}%d:{$c4}%d";
            $ws->mergeCells("{$c1}19:{$c4}19")->setCellValue("{$c1}19", 'Appraiser ' . self::APPRAISER_LABELS[$idx]);

            foreach ([20, 21, 25, 26, 27] as $row) {
                $ws->mergeCells(sprintf($range, $row, $row));
            }
            $ws->setCellValue("{$c1}20", '=$W$8');
            $ws->setCellValue("{$c1}21", "=IF({$arrFirst($dataCol)}=\"\",\"\",COUNTIF({$arr($dataCol)},\"Yes\"))");
            $ws->setCellValue("{$c1}25", "=IFERROR(IF({$c1}21=0,1-10^(LOG10((1-0.95)/2)/{$c1}20),IF({$c1}20={$c1}21,1,BETAINV((1+0.95)/2,{$c1}21+1,{$c1}20-{$c1}21))),\"\")");
            $ws->setCellValue("{$c1}26", "=IFERROR({$c1}21/{$c1}20,\"\")");
            $ws->setCellValue("{$c1}27", "=IFERROR(IF({$c1}20={$c1}21,10^(LOG10((1-0.95)/2)/{$c1}20),IF({$c1}20=0,0,1-BETAINV((1+0.95)/2,{$c1}20+1-{$c1}21,{$c1}21))),\"\")");

            if ($isAttr) {
                foreach ([22, 23] as $row) {
                    $ws->mergeCells(sprintf($range, $row, $row));
                }
                $ws->setCellValue("{$c1}22", "=SUM({$arr($cols['fr'])})");
                $ws->setCellValue("{$c1}23", "=SUM({$arr($cols['fa'])})");
                $ws->setCellValue("{$c1}24", "=IFERROR({$c1}20-{$c1}21-{$c1}22-{$c1}23,\"\")");
                $ws->mergeCells("{$c1}24:{$c4}24");
            }
        }
        $ws->mergeCells('A29:N29')->setCellValue('A29', 'System % Effective Score');
        $ws->mergeCells('O29:Z29')->setCellValue('O29', 'System % Effective Score vs. Reference');

        $system = [
            ['G', 'J', 'Z'],
            ['S', 'V', 'AA'],
        ];
        foreach ([30 => 'Total Inspected', 31 => '# in Agreement', 32 => '95 % UCI', 33 => 'Calculated Score', 34 => '95 % LCI'] as $row => $label) {
            $ws->mergeCells("A{$row}:B{$row}")->setCellValue("A{$row}", $label);
        }
        $ws->mergeCells('C30:F34');
        $ws->mergeCells('K30:R34');
        $ws->mergeCells('W30:Z34');
        foreach ($system as [$c1, $c4, $dataCol]) {
            foreach ([30, 31, 32, 33, 34] as $row) {
                $ws->mergeCells("{$c1}{$row}:{$c4}{$row}");
            }
            $ws->setCellValue("{$c1}30", '=$W$8');
            $ws->setCellValue("{$c1}31", "=IF({$arrFirst($dataCol)}=\"\",\"\",COUNTIF({$arr($dataCol)},\"All Agreed\"))");
            $ws->setCellValue("{$c1}32", "=IFERROR(IF({$c1}31=0,1-10^(LOG10((1-0.95)/2)/{$c1}30),IF({$c1}30={$c1}31,1,BETAINV((1+0.95)/2,{$c1}31+1,{$c1}30-{$c1}31))),\"\")");
            $ws->setCellValue("{$c1}33", "=IFERROR({$c1}31/{$c1}30,\"\")");
            $ws->setCellValue("{$c1}34", "=IFERROR(IF({$c1}30={$c1}31,10^(LOG10((1-0.95)/2)/{$c1}30),IF({$c1}31=0,0,1-BETAINV((1+0.95)/2,{$c1}30+1-{$c1}31,{$c1}31))),\"\")");
        }

        $ws->mergeCells('A36:I36')->setCellValue('A36', 'Decision Criteria');
        $ws->mergeCells('J36:L36')->setCellValue('J36', 'Effectiveness');
        $ws->mergeCells('M36:O36')->setCellValue('M36', 'Miss Rate');
        $ws->mergeCells('P36:R36')->setCellValue('P36', 'False Alarm Rate');
        $ws->mergeCells('S36:Z36')->setCellValue('S36', 'Remarks:');
        $criteria = [
            37 => ['Acceptable for the Appraiser', '≥ 90%', '≤ 2%', '≤ 5%'],
            38 => ['Marginally Acceptable for the Appraiser - May Need', '≥ 80%', '≤ 5%', '≤ 10%'],
            39 => ['Unacceptable for the Appraiser - Needs Improvement', '< 80%', '> 5%', '> 10%'],
        ];
        foreach ($criteria as $row => [$label, $eff, $miss, $alarm]) {
            $ws->mergeCells("A{$row}:I{$row}")->setCellValue("A{$row}", $label);
            $ws->mergeCells("J{$row}:L{$row}")->setCellValue("J{$row}", $eff);
            $ws->mergeCells("M{$row}:O{$row}")->setCellValue("M{$row}", $miss);
            $ws->mergeCells("P{$row}:R{$row}")->setCellValue("P{$row}", $alarm);
        }
        $ws->mergeCells('S37:Z39');

        $ws->mergeCells('A41:F41')->setCellValue('A41', 'Appraiser');
        $ws->mergeCells('G41:L41')->setCellValue('G41', 'Effectiveness');
        $ws->mergeCells('M41:R41')->setCellValue('M41', 'Miss Rate');
        $ws->mergeCells('S41:Z41')->setCellValue('S41', 'False Alarm Rate');

        foreach (self::APPRAISER_COLS as $i => $cols) {
            $row = 42 + $i;
            $scoreBlock = ['C', 'G', 'K'][$i];
            $ws->mergeCells("A{$row}:F{$row}")->setCellValue("A{$row}", self::APPRAISER_LABELS[$i]);
            $ws->mergeCells("G{$row}:I{$row}")->setCellValue("G{$row}", "=IFERROR({$scoreBlock}21/{$scoreBlock}20,\"\")");
            $ws->mergeCells("J{$row}:L{$row}")->setCellValue("J{$row}", "=IF(G{$row}=\"\",\"\",IF(G{$row}>=90%,\"Acceptable\",IF(AND(G{$row}>=80%,G{$row}<90%),\"Marginal\",\"Unacceptable\")))");

            // Miss = accepting a bad sample (Type II); False alarm = rejecting a good sample (Type I)
            $ref = $arr('B');
            $bad = $good = [];
            foreach ($cols['trials'] as $trialCol) {
                $bad[] = "COUNTIFS({$ref},0,{$arr($trialCol)},1)";
                $good[] = "COUNTIFS({$ref},1,{$arr($trialCol)},0)";
            }
            $misses = '(' . implode('+', $bad) . ")/(COUNTIF({$ref},0)*" . self::TRIALS . ')';
            $alarms = '(' . implode('+', $good) . ")/(COUNTIF({$ref},1)*" . self::TRIALS . ')';
            $ws->mergeCells("M{$row}:O{$row}")->setCellValue("M{$row}", "=IF(G{$row}=\"\",\"\",IFERROR({$misses},\"\"))");
            $ws->mergeCells("P{$row}:R{$row}")->setCellValue("P{$row}", "=IF(M{$row}=\"\",\"\",IF(M{$row}<=2%,\"Acceptable\",IF(M{$row}<=5%,\"Marginal\",\"Unacceptable\")))");
            $ws->mergeCells("S{$row}:U{$row}")->setCellValue("S{$row}", "=IF(G{$row}=\"\",\"\",IFERROR({$alarms},\"\"))");
            $ws->mergeCells("V{$row}:Z{$row}")->setCellValue("V{$row}", "=IF(S{$row}=\"\",\"\",IF(S{$row}<=5%,\"Acceptable\",IF(S{$row}<=10%,\"Marginal\",\"Unacceptable\")))");
        }

        // Styling
        $this->styleRange($ws, 'A1:Z2', true);
        $this->styleRange($ws, 'A4:L9', false);
        $ws->mergeCells('M4:R10');
        $this->styleRange($ws, 'M4:R10', true);
        $this->styleRange($ws, 'S4:Z9', false);
        $ws->getStyle('A11:R15')->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);
        $ws->getStyle('S15:V15')->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);
        $ws->getStyle('W15:Z15')->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);
        foreach (['B12', 'K12', 'B14'] as $box) {
            $ws->getStyle($box)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        }
        $this->fill($ws, 'B14', 'BFBFBF');
        $ws->getStyle('B11')->getFont()->setBold(true);
        $ws->getStyle('C12:R15')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $this->styleRange($ws, 'S11:Z14', true);
        $this->styleRange($ws, 'A17:Z27', true);
        $this->styleRange($ws, 'A29:Z34', true);
        $this->styleRange($ws, 'A36:Z39', true);
        $this->styleRange($ws, 'A41:Z44', true);

        $ws->getStyle('A1:Z2')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 14],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        foreach (['A17:Z17', 'A18:Z19', 'A29:Z29', 'A36:Z36', 'A41:Z41'] as $header) {
            $this->fill($ws, $header, 'D9D9D9');
            $ws->getStyle($header)->getFont()->setBold(true);
        }
        $ws->getStyle('A20:B27')->getFont()->setBold(true);
        $ws->getStyle('A30:B34')->getFont()->setBold(true);
        $ws->getStyle('A4:E9')->getFont()->setBold(true);
        $ws->getStyle('S4:V9')->getFont()->setBold(true);
        $ws->getStyle('S11:Z11')->getFont()->setBold(true);

        $percent = ['C25:Z27', 'G33:Z34', 'G32:Z32', 'C26:Z26', 'G42:I44', 'M42:O44', 'S42:U44'];
        foreach ($percent as $range) {
            $ws->getStyle($range)->getNumberFormat()->setFormatCode('0.00%');
        }
        $ws->getStyle('C22:Z23')->getAlignment()->setWrapText(false);
        $ws->getStyle('C22:C23')->getFont()->setItalic(true)->setSize(8);
        $ws->getStyle('C22:C23')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $ws->getStyle('A37:A39')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

        foreach (range(1, 26) as $col) {
            $ws->getColumnDimension(Coordinate::stringFromColumnIndex($col))->setWidth(8.5);
        }
        $ws->getRowDimension(4)->setRowHeight(24);
        $ws->getRowDimension(5)->setRowHeight(24);
    }

    // ------------------------------------------------------------ Helpers

    private function toNumber($value)
    {
        $value = trim((string) $value);

        return is_numeric($value) ? (int) $value : $value;
    }

    private function styleRange(Worksheet $ws, string $range, bool $center): void
    {
        $style = $ws->getStyle($range);
        $style->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        if ($center) {
            $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
    }

    private function fill(Worksheet $ws, string $range, string $rgb): void
    {
        $ws->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($rgb);
    }
}
