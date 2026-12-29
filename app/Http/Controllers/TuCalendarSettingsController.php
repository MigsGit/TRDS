<?php

namespace App\Http\Controllers;

use App\Model\GrrSettings;
use App\Model\TuCalendarSettings;
use DataTables;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class TuCalendarSettingsController extends Controller
{
    public function viewTuCalendar()
    {
        return DataTables::of(TuCalendarSettings::query())
            ->addColumn('action', function ($row) {
                $id = (int) $row->id;
                $html = "<center>";
                $html .= "<button class='btn btn-secondary btn-sm btnEditTuCalendar mr-1' data-id='$id'><i class='fas fa-edit'></i></button>";
                if ((int) $row->status === 0) {
                    $html .= "<button class='btn btn-danger btn-sm btnDisableTuCalendar' data-id='$id'><i class='fas fa-ban'></i></button>";
                } else {
                    $html .= "<button class='btn btn-success btn-sm btnEnableTuCalendar' data-id='$id'><i class='fas fa-undo'></i></button>";
                }
                $html .= "</center>";

                return $html;
            })
            ->addColumn('month_name', function ($row) {
                return TuCalendarSettings::MONTHS[(int) $row->month] ?? '';
            })
            ->addColumn('status_label', function ($row) {
                return (int) $row->status === 0
                    ? "<center><span class='badge rounded-pill bg-success'>Active</span></center>"
                    : "<center><span class='badge rounded-pill bg-danger'>Inactive</span></center>";
            })
            ->rawColumns(['action', 'status_label'])
            ->make(true);
    }

    public function saveTuCalendar(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id'                   => ['nullable', 'integer', 'exists:tu_calendar_settings,id'],
            'section'              => ['required', 'string', Rule::in(GrrSettings::SECTIONS)],
            'recertification_type' => ['required', 'string', Rule::in(TuCalendarSettings::TYPES)],
            'month'                => ['required', 'integer', 'between:1,12'],
            'year'                 => [
                'required',
                'integer',
                'between:2000,2100',
                Rule::unique('tu_calendar_settings', 'year')
                    ->where('section', $request->section)
                    ->where('recertification_type', $request->recertification_type)
                    ->where('month', $request->month)
                    ->ignore($request->id),
            ],
        ], [
            'section.required'              => 'Please select a section.',
            'recertification_type.required' => 'Please select a recertification type.',
            'month.required'                => 'Please select a month.',
            'year.required'                 => 'Please enter a year.',
            'year.unique'                   => 'This section, type, month and year already exists.',
        ]);

        if ($validator->fails()) {
            return response()->json(['result' => 0, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $data = [
                'section'              => $request->section,
                'recertification_type' => $request->recertification_type,
                'month'                => (int) $request->month,
                'year'                 => (int) $request->year,
            ];

            if ($request->filled('id')) {
                TuCalendarSettings::findOrFail($request->id)->update($data);

                return response()->json(['result' => 1, 'message' => 'Successfully updated!']);
            }

            TuCalendarSettings::create($data + ['status' => 0]);

            return response()->json(['result' => 1, 'message' => 'Successfully added!']);
        } catch (\Throwable $e) {
            Log::error('saveTuCalendar failed: ' . $e->getMessage());

            return response()->json(['result' => 0, 'message' => 'Failed to save data.'], 500);
        }
    }

    public function getTuCalendarById(Request $request)
    {
        $row = TuCalendarSettings::find($request->input('id'));

        if (!$row) {
            return response()->json(['result' => 0, 'message' => 'Record not found.'], 404);
        }

        return response()->json($row);
    }

    public function updateTuCalendarStatus(Request $request)
    {
        $row = TuCalendarSettings::find($request->input('id'));

        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Record not found.'], 404);
        }

        $row->status = (int) $row->status === 0 ? 1 : 0;
        $row->save();

        return response()->json(['success' => true, 'message' => 'Status updated successfully.']);
    }
}
