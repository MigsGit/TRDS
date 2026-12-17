<?php

namespace App\Http\Controllers;

use App\Model\MsaPositionSettings;
use DataTables;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MsaPositionSettingsController extends Controller
{
    public function viewMsaPositions()
    {
        return DataTables::of(MsaPositionSettings::query())
            ->addColumn('action', function ($row) {
                $id = (int) $row->id;
                $html = "<center>";
                $html .= "<button class='btn btn-secondary btn-sm btnEditMsaPosition mr-1' data-id='$id'><i class='fas fa-edit'></i></button>";
                if ((int) $row->status === 0) {
                    $html .= "<button class='btn btn-danger btn-sm btnDisableMsaPosition' data-id='$id'><i class='fas fa-ban'></i></button>";
                } else {
                    $html .= "<button class='btn btn-success btn-sm btnEnableMsaPosition' data-id='$id'><i class='fas fa-undo'></i></button>";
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

    // Active positions; keep the currently saved one so editing never drops it
    public function fetchMsaPositions(Request $request)
    {
        $positions = MsaPositionSettings::where(function ($query) use ($request) {
                $query->where('status', 0);
                if ($request->filled('selected_id')) {
                    $query->orWhere('id', $request->selected_id);
                }
            })
            ->orderBy('position')
            ->get(['id', 'position']);

        return response()->json(['result' => 1, 'data' => $positions]);
    }

    public function saveMsaPosition(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id'       => ['nullable', 'integer', 'exists:msa_position_settings,id'],
            'position' => [
                'required',
                'string',
                'max:255',
                Rule::unique('msa_position_settings', 'position')->ignore($request->id),
            ],
        ], [
            'position.required' => 'Please enter a position.',
            'position.unique'   => 'This position already exists.',
        ]);

        if ($validator->fails()) {
            return response()->json(['result' => 0, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $data = ['position' => trim($request->position)];

            if ($request->filled('id')) {
                MsaPositionSettings::findOrFail($request->id)->update($data);

                return response()->json(['result' => 1, 'message' => 'Successfully updated!']);
            }

            MsaPositionSettings::create($data + ['status' => 0]);

            return response()->json(['result' => 1, 'message' => 'Successfully added!']);
        } catch (\Throwable $e) {
            Log::error('saveMsaPosition failed: ' . $e->getMessage());

            return response()->json(['result' => 0, 'message' => 'Failed to save data.'], 500);
        }
    }

    public function getMsaPositionById(Request $request)
    {
        $row = MsaPositionSettings::find($request->input('id'));

        if (!$row) {
            return response()->json(['result' => 0, 'message' => 'Record not found.'], 404);
        }

        return response()->json($row);
    }

    public function updateMsaPositionStatus(Request $request)
    {
        $row = MsaPositionSettings::find($request->input('id'));

        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Record not found.'], 404);
        }

        $row->status = (int) $row->status === 0 ? 1 : 0;
        $row->save();

        return response()->json(['success' => true, 'message' => 'Status updated successfully.']);
    }
}
