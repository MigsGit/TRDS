<?php

namespace App\Http\Controllers;

use App\Model\GrrSeriesSettings;
use App\Model\MsaPositionSettings;
use App\Model\MsaSampleSettings;
use DataTables;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MsaSampleSettingsController extends Controller
{
    public function viewMsaSamples()
    {
        return DataTables::of(MsaSampleSettings::with(['series:id,section,series_name', 'position:id,position']))
            ->addColumn('position_name', function ($row) {
                return optional($row->position)->position;
            })
            ->addColumn('section', function ($row) {
                return optional($row->series)->section;
            })
            ->addColumn('series_name', function ($row) {
                return optional($row->series)->series_name;
            })
            ->addColumn('action', function ($row) {
                $id = (int) $row->id;
                $html = "<center>";
                $html .= "<button class='btn btn-secondary btn-sm btnEditMsaSample mr-1' data-id='$id'><i class='fas fa-edit'></i></button>";
                if ((int) $row->status === 0) {
                    $html .= "<button class='btn btn-danger btn-sm btnDisableMsaSample mr-1' data-id='$id'><i class='fas fa-ban'></i></button>";
                    $position = e(optional($row->position)->position);
                    $seriesName = e(optional($row->series)->series_name);
                    $html .= "<button class='btn btn-primary btn-sm btnViewMsaQuestionnaire' data-id='$id' data-position='$position' data-series='$seriesName' data-type='" . e($row->type) . "' title='Questionnaire'><i class='fas fa-cog'></i></button>";
                } else {
                    $html .= "<button class='btn btn-success btn-sm btnEnableMsaSample' data-id='$id'><i class='fas fa-undo'></i></button>";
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

    // Variable series only; keep the currently saved one so editing never drops it
    public function fetchVariableSeries(Request $request)
    {
        $series = GrrSeriesSettings::where(function ($query) use ($request) {
                $query->where(function ($q) {
                    $q->where('type', 'Variable')->where('status', 0);
                });
                if ($request->filled('selected_id')) {
                    $query->orWhere('id', $request->selected_id);
                }
            })
            ->orderBy('section')
            ->orderBy('series_name')
            ->get(['id', 'section', 'series_name']);

        return response()->json(['result' => 1, 'data' => $series]);
    }

    public function saveMsaSample(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id'        => ['nullable', 'integer', 'exists:msa_sample_settings,id'],
            'position_id' => [
                'required',
                'integer',
                function ($attribute, $value, $fail) use ($request) {
                    $valid = MsaPositionSettings::where('id', $value)->where('status', 0)->exists();

                    // An item may keep the position it already has
                    if (!$valid && $request->filled('id')) {
                        $valid = MsaSampleSettings::where('id', $request->id)
                            ->where('position_id', $value)
                            ->exists();
                    }

                    if (!$valid) {
                        $fail('The selected position is not active.');
                    }
                },
            ],
            'msa_no'    => ['required', 'string', 'max:255'],
            'type'      => ['required', Rule::in(MsaSampleSettings::TYPES)],
            'series_id' => [
                'required',
                'integer',
                function ($attribute, $value, $fail) use ($request) {
                    $valid = GrrSeriesSettings::where('id', $value)
                        ->where('type', 'Variable')
                        ->where('status', 0)
                        ->exists();

                    // An item may keep the series it already has
                    if (!$valid && $request->filled('id')) {
                        $valid = MsaSampleSettings::where('id', $request->id)
                            ->where('series_id', $value)
                            ->exists();
                    }

                    if (!$valid) {
                        $fail('The selected series is not an active Variable series.');
                    }
                },
                Rule::unique('msa_sample_settings', 'series_id')
                    ->where('position_id', $request->position_id)
                    ->where('type', $request->type)
                    ->ignore($request->id),
            ],
        ], [
            'position_id.required' => 'Please select a position.',
            'msa_no.required'    => 'Please enter an MSA No.',
            'type.required'      => 'Please select a type.',
            'type.in'            => 'Type must be Magplate or Sockets.',
            'series_id.required' => 'Please select a series name.',
            'series_id.unique'   => 'This position, type and series name already exists.',
        ]);

        if ($validator->fails()) {
            return response()->json(['result' => 0, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $data = [
                'msa_no'      => trim($request->msa_no),
                'position_id' => $request->position_id,
                'series_id'   => $request->series_id,
                'type'        => $request->type,
            ];

            if ($request->filled('id')) {
                MsaSampleSettings::findOrFail($request->id)->update($data);

                return response()->json(['result' => 1, 'message' => 'Successfully updated!']);
            }

            MsaSampleSettings::create($data + ['status' => 0]);

            return response()->json(['result' => 1, 'message' => 'Successfully added!']);
        } catch (\Throwable $e) {
            Log::error('saveMsaSample failed: ' . $e->getMessage());

            return response()->json(['result' => 0, 'message' => 'Failed to save data.'], 500);
        }
    }

    public function getMsaSampleById(Request $request)
    {
        $row = MsaSampleSettings::find($request->input('id'));

        if (!$row) {
            return response()->json(['result' => 0, 'message' => 'Record not found.'], 404);
        }

        return response()->json($row);
    }

    public function updateMsaSampleStatus(Request $request)
    {
        $row = MsaSampleSettings::find($request->input('id'));

        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Record not found.'], 404);
        }

        $row->status = (int) $row->status === 0 ? 1 : 0;
        $row->save();

        return response()->json(['success' => true, 'message' => 'Status updated successfully.']);
    }
}
