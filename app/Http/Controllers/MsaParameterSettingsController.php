<?php

namespace App\Http\Controllers;

use App\Model\MsaParameterSettings;
use DataTables;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MsaParameterSettingsController extends Controller
{
    public function viewMsaParameters()
    {
        return DataTables::of(MsaParameterSettings::query())
            ->addColumn('action', function ($row) {
                $id = (int) $row->id;
                $html = "<center>";
                $html .= "<button class='btn btn-secondary btn-sm btnEditMsaParameter mr-1' data-id='$id'><i class='fas fa-edit'></i></button>";
                if ((int) $row->status === 0) {
                    $html .= "<button class='btn btn-danger btn-sm btnDisableMsaParameter' data-id='$id'><i class='fas fa-ban'></i></button>";
                } else {
                    $html .= "<button class='btn btn-success btn-sm btnEnableMsaParameter' data-id='$id'><i class='fas fa-undo'></i></button>";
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

    // Active parameters; keep the currently saved one so editing never drops it
    public function fetchMsaParameters(Request $request)
    {
        $parameters = MsaParameterSettings::where(function ($query) use ($request) {
                $query->where('status', 0);
                if ($request->filled('selected_id')) {
                    $query->orWhere('id', $request->selected_id);
                }
            })
            ->orderBy('parameter')
            ->get(['id', 'parameter']);

        return response()->json(['result' => 1, 'data' => $parameters]);
    }

    public function saveMsaParameter(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id'       => ['nullable', 'integer', 'exists:msa_parameter_settings,id'],
            'parameter' => [
                'required',
                'string',
                'max:255',
                Rule::unique('msa_parameter_settings', 'parameter')->ignore($request->id),
            ],
        ], [
            'parameter.required' => 'Please enter a parameter.',
            'parameter.unique'   => 'This parameter already exists.',
        ]);

        if ($validator->fails()) {
            return response()->json(['result' => 0, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $data = ['parameter' => trim($request->parameter)];

            if ($request->filled('id')) {
                MsaParameterSettings::findOrFail($request->id)->update($data);

                return response()->json(['result' => 1, 'message' => 'Successfully updated!']);
            }

            MsaParameterSettings::create($data + ['status' => 0]);

            return response()->json(['result' => 1, 'message' => 'Successfully added!']);
        } catch (\Throwable $e) {
            Log::error('saveMsaParameter failed: ' . $e->getMessage());

            return response()->json(['result' => 0, 'message' => 'Failed to save data.'], 500);
        }
    }

    public function getMsaParameterById(Request $request)
    {
        $row = MsaParameterSettings::find($request->input('id'));

        if (!$row) {
            return response()->json(['result' => 0, 'message' => 'Record not found.'], 404);
        }

        return response()->json($row);
    }

    public function updateMsaParameterStatus(Request $request)
    {
        $row = MsaParameterSettings::find($request->input('id'));

        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Record not found.'], 404);
        }

        $row->status = (int) $row->status === 0 ? 1 : 0;
        $row->save();

        return response()->json(['success' => true, 'message' => 'Status updated successfully.']);
    }
}
