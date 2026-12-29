<?php

namespace App\Http\Controllers;

use App\Model\MsaAccuracyLevelSettings;
use DataTables;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MsaAccuracyLevelSettingsController extends Controller
{
    public function viewMsaAccuracyLevels()
    {
        return DataTables::of(MsaAccuracyLevelSettings::query())
            ->addColumn('range_label', function ($row) {
                return e($row->range_label);
            })
            ->addColumn('remark_label', function ($row) {
                $colors = ['Very Good' => 'success', 'Good' => 'primary', 'Disqualified' => 'danger'];
                if (!$row->remark) {
                    return '';
                }
                $color = $colors[$row->remark] ?? 'secondary';

                return "<center><span class='badge badge-$color'>" . e($row->remark) . "</span></center>";
            })
            ->addColumn('action', function ($row) {
                $id = (int) $row->id;
                $html = "<center>";
                $html .= "<button class='btn btn-secondary btn-sm btnEditMsaAccuracy mr-1' data-id='$id'><i class='fas fa-edit'></i></button>";
                if ((int) $row->status === 0) {
                    $html .= "<button class='btn btn-danger btn-sm btnDisableMsaAccuracy' data-id='$id'><i class='fas fa-ban'></i></button>";
                } else {
                    $html .= "<button class='btn btn-success btn-sm btnEnableMsaAccuracy' data-id='$id'><i class='fas fa-undo'></i></button>";
                }
                $html .= "</center>";

                return $html;
            })
            ->addColumn('status_label', function ($row) {
                return (int) $row->status === 0
                    ? "<center><span class='badge rounded-pill bg-success'>Active</span></center>"
                    : "<center><span class='badge rounded-pill bg-danger'>Inactive</span></center>";
            })
            ->rawColumns(['action', 'remark_label', 'status_label'])
            ->make(true);
    }

    public function saveMsaAccuracyLevel(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id'             => ['nullable', 'integer', 'exists:msa_accuracy_level_settings,id'],
            'level'          => [
                'required',
                'string',
                'max:255',
                Rule::unique('msa_accuracy_level_settings', 'level')->ignore($request->id),
            ],
            'tolerance_from' => ['required', 'numeric', 'min:0', 'max:9999999.999'],
            'tolerance_to'   => ['required', 'numeric', 'min:0', 'max:9999999.999', 'gte:tolerance_from'],
            'remark'         => ['required', 'string', Rule::in(MsaAccuracyLevelSettings::REMARKS)],
        ], [
            'level.required'          => 'Please enter a level.',
            'level.unique'            => 'This level already exists.',
            'tolerance_from.required' => 'Please enter the starting tolerance.',
            'tolerance_to.required'   => 'Please enter the ending tolerance.',
            'remark.required'         => 'Please select Very Good, Good or Disqualified.',
            'remark.in'               => 'The selected remark is invalid.',
            'tolerance_to.gte'        => 'The ending tolerance must not be less than the starting tolerance.',
        ]);

        if ($validator->fails()) {
            return response()->json(['result' => 0, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $data = [
                'level'          => trim($request->level),
                'tolerance_from' => $request->tolerance_from,
                'tolerance_to'   => $request->tolerance_to,
                'remark'         => $request->remark,
            ];

            if ($request->filled('id')) {
                MsaAccuracyLevelSettings::findOrFail($request->id)->update($data);

                return response()->json(['result' => 1, 'message' => 'Successfully updated!']);
            }

            MsaAccuracyLevelSettings::create($data + ['status' => 0]);

            return response()->json(['result' => 1, 'message' => 'Successfully added!']);
        } catch (\Throwable $e) {
            Log::error('saveMsaAccuracyLevel failed: ' . $e->getMessage());

            return response()->json(['result' => 0, 'message' => 'Failed to save data.'], 500);
        }
    }

    public function getMsaAccuracyLevelById(Request $request)
    {
        $row = MsaAccuracyLevelSettings::find($request->input('id'));

        if (!$row) {
            return response()->json(['result' => 0, 'message' => 'Record not found.'], 404);
        }

        return response()->json($row);
    }

    public function updateMsaAccuracyLevelStatus(Request $request)
    {
        $row = MsaAccuracyLevelSettings::find($request->input('id'));

        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Record not found.'], 404);
        }

        $row->status = (int) $row->status === 0 ? 1 : 0;
        $row->save();

        return response()->json(['success' => true, 'message' => 'Status updated successfully.']);
    }
}
