<?php

namespace App\Http\Controllers;

use App\Model\GrrSettings;
use App\Model\RecertificationStationSettings;
use App\Model\RecertificationTypeSettings;
use App\Model\TuCalendarSettings;
use DataTables;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

// Main settings page of the Recertification module (TU calendar, Attributes/Variable settings, ...)
class RecertificationSettingsController extends Controller
{
    public function index()
    {
        return view('recertification.recertification_settings', [
            'sections' => GrrSettings::SECTIONS,
            'types'    => TuCalendarSettings::TYPES,
            'months'   => TuCalendarSettings::MONTHS,
        ]);
    }

    // Description / Purpose / Instruction of a recertification type (latest active setting), used to fill the exam modal
    public function getTypeDefaults(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'recertification_type' => ['required', 'string', Rule::in(TuCalendarSettings::TYPES)],
        ]);

        if ($validator->fails()) {
            return response()->json(['result' => 0, 'message' => $validator->errors()->first()], 422);
        }

        $setting = RecertificationTypeSettings::where('recertification_type', $request->recertification_type)
            ->where('status', 0)
            ->orderByDesc('id')
            ->first();

        return response()->json([
            'result' => 1,
            'found'  => (bool) $setting,
            'data'   => [
                'description' => $setting->description ?? '',
                'purpose'     => $setting->purpose ?? '',
                'instruction' => $setting->instruction ?? '',
            ],
        ]);
    }

    public function viewTypeSettings()
    {
        return DataTables::of(RecertificationTypeSettings::query())
            ->addColumn('action', function ($row) {
                $id = (int) $row->id;
                $html = "<center>";
                $html .= "<button class='btn btn-secondary btn-sm btnEditRecertType mr-1' data-id='$id'><i class='fas fa-edit'></i></button>";
                if ((int) $row->status === 0) {
                    $html .= "<button class='btn btn-danger btn-sm btnDisableRecertType' data-id='$id'><i class='fas fa-ban'></i></button>";
                } else {
                    $html .= "<button class='btn btn-success btn-sm btnEnableRecertType' data-id='$id'><i class='fas fa-undo'></i></button>";
                }
                $html .= "</center>";

                return $html;
            })
            ->addColumn('status_label', function ($row) {
                return (int) $row->status === 0
                    ? "<center><span class='badge rounded-pill bg-success'>Active</span></center>"
                    : "<center><span class='badge rounded-pill bg-danger'>Inactive</span></center>";
            })
            ->rawColumns(['action', 'status_label'])
            ->make(true);
    }

    public function saveTypeSettings(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id'                   => ['nullable', 'integer', 'exists:recertification_type_settings,id'],
            'recertification_type' => ['required', 'string', Rule::in(TuCalendarSettings::TYPES)],
            'description'          => ['nullable', 'string'],
            'purpose'              => ['nullable', 'string'],
            'instruction'          => ['nullable', 'string'],
        ], [
            'recertification_type.required' => 'Please select a recertification type.',
        ]);

        if ($validator->fails()) {
            return response()->json(['result' => 0, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $data = [
                'recertification_type' => $request->recertification_type,
                'description'          => $request->description,
                'purpose'              => $request->purpose,
                'instruction'          => $request->instruction,
            ];

            if ($request->filled('id')) {
                RecertificationTypeSettings::findOrFail($request->id)->update($data);

                return response()->json(['result' => 1, 'message' => 'Successfully updated!']);
            }

            RecertificationTypeSettings::create($data + ['status' => 0]);

            return response()->json(['result' => 1, 'message' => 'Successfully added!']);
        } catch (\Throwable $e) {
            Log::error('saveTypeSettings failed: ' . $e->getMessage());

            return response()->json(['result' => 0, 'message' => 'Failed to save data.'], 500);
        }
    }

    public function getTypeSettingsById(Request $request)
    {
        $row = RecertificationTypeSettings::find($request->input('id'));

        if (!$row) {
            return response()->json(['result' => 0, 'message' => 'Record not found.'], 404);
        }

        return response()->json($row);
    }

    public function viewStationSettings()
    {
        return DataTables::of(RecertificationStationSettings::query())
            ->addColumn('action', function ($row) {
                $id = (int) $row->id;
                $html = "<center>";
                $html .= "<button class='btn btn-secondary btn-sm btnEditStation mr-1' data-id='$id'><i class='fas fa-edit'></i></button>";
                if ((int) $row->status === 0) {
                    $html .= "<button class='btn btn-danger btn-sm btnDisableStation' data-id='$id'><i class='fas fa-ban'></i></button>";
                } else {
                    $html .= "<button class='btn btn-success btn-sm btnEnableStation' data-id='$id'><i class='fas fa-undo'></i></button>";
                }
                $html .= "</center>";

                return $html;
            })
            ->addColumn('status_label', function ($row) {
                return (int) $row->status === 0
                    ? "<center><span class='badge rounded-pill bg-success'>Active</span></center>"
                    : "<center><span class='badge rounded-pill bg-danger'>Inactive</span></center>";
            })
            ->rawColumns(['action', 'status_label'])
            ->make(true);
    }

    public function saveStationSettings(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id'               => ['nullable', 'integer', 'exists:recertification_station_settings,id'],
            'station'          => ['required', 'string', 'max:255'],
            'detailed_station' => ['required', 'string', 'max:255'],
        ], [
            'station.required'          => 'Please enter the station.',
            'detailed_station.required' => 'Please enter the detailed station.',
        ]);

        if ($validator->fails()) {
            return response()->json(['result' => 0, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $data = [
                'station'          => trim($request->station),
                'detailed_station' => trim($request->detailed_station),
            ];

            $duplicate = RecertificationStationSettings::where($data)
                ->when($request->filled('id'), function ($q) use ($request) {
                    $q->where('id', '!=', $request->id);
                })
                ->exists();

            if ($duplicate) {
                return response()->json(['result' => 0, 'message' => 'This station and detailed station already exist.'], 422);
            }

            if ($request->filled('id')) {
                RecertificationStationSettings::findOrFail($request->id)->update($data);

                return response()->json(['result' => 1, 'message' => 'Successfully updated!']);
            }

            RecertificationStationSettings::create($data + ['status' => 0]);

            return response()->json(['result' => 1, 'message' => 'Successfully added!']);
        } catch (\Throwable $e) {
            Log::error('saveStationSettings failed: ' . $e->getMessage());

            return response()->json(['result' => 0, 'message' => 'Failed to save data.'], 500);
        }
    }

    public function getStationSettingsById(Request $request)
    {
        $row = RecertificationStationSettings::find($request->input('id'));

        if (!$row) {
            return response()->json(['result' => 0, 'message' => 'Record not found.'], 404);
        }

        return response()->json($row);
    }

    public function updateStationSettingsStatus(Request $request)
    {
        $row = RecertificationStationSettings::find($request->input('id'));

        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Record not found.'], 404);
        }

        $row->status = (int) $row->status === 0 ? 1 : 0;
        $row->save();

        return response()->json(['success' => true, 'message' => 'Status updated successfully.']);
    }

    public function updateTypeSettingsStatus(Request $request)
    {
        $row = RecertificationTypeSettings::find($request->input('id'));

        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Record not found.'], 404);
        }

        $row->status = (int) $row->status === 0 ? 1 : 0;
        $row->save();

        return response()->json(['success' => true, 'message' => 'Status updated successfully.']);
    }
}
