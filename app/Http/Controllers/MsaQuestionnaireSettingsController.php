<?php

namespace App\Http\Controllers;

use App\Model\MsaQuestionnaireSettings;
use App\Model\MsaSampleSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class MsaQuestionnaireSettingsController extends Controller
{
    private const IMAGE_DIR = 'public/msa_questionnaire_attachment';

    public function viewMsaQuestionnaire(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'msa_sample_id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json(['data' => []]);
        }

        // Active items first in sequence order; inactive items (not sequenced) after them
        $items = MsaQuestionnaireSettings::with('parameter:id,parameter')
            ->where('msa_sample_id', $request->msa_sample_id)
            ->orderBy('status')
            ->ordered()
            ->get(['id', 'parameter_id', 'reference', 'status'])
            ->map(function ($item) {
                $item->parameter_name = optional($item->parameter)->parameter;
                unset($item->parameter);

                return $item;
            });

        return response()->json([
            'data'  => $items,
            'image' => MsaSampleSettings::where('id', $request->msa_sample_id)->value('image'),
        ]);
    }

    // The picture is uploaded once per MSA sample
    public function uploadMsaSampleImage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'msa_sample_id' => ['required', 'integer', 'exists:msa_sample_settings,id'],
            'image'         => ['required', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
        ], [
            'image.required' => 'Please upload an image.',
            'image.image'    => 'The file must be an image.',
            'image.mimes'    => 'The image must be a jpg, jpeg, png, gif or webp file.',
            'image.max'      => 'The image may not be larger than 5 MB.',
        ]);

        if ($validator->fails()) {
            return response()->json(['result' => 0, 'message' => $validator->errors()->first()], 422);
        }

        $newImage = null;

        try {
            $file = $request->file('image');
            $base = preg_replace('/[^A-Za-z0-9\-]/', '_', pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
            $newImage = uniqid('msa_', true) . '_' . substr($base, 0, 60) . '.' . $file->getClientOriginalExtension();
            Storage::putFileAs(self::IMAGE_DIR, $file, $newImage);

            $sample = MsaSampleSettings::findOrFail($request->msa_sample_id);
            $oldImage = $sample->image;
            $sample->image = $newImage;
            $sample->save();

            if ($oldImage) {
                Storage::delete(self::IMAGE_DIR . '/' . $oldImage);
            }

            return response()->json(['result' => 1, 'message' => 'Image uploaded!', 'image' => $newImage]);
        } catch (\Throwable $e) {
            if ($newImage) {
                Storage::delete(self::IMAGE_DIR . '/' . $newImage);
            }
            Log::error('uploadMsaSampleImage failed: ' . $e->getMessage());

            return response()->json(['result' => 0, 'message' => 'Failed to upload image.'], 500);
        }
    }

    public function saveMsaQuestionnaire(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'questionnaire_id' => ['nullable', 'integer', 'exists:msa_questionnaire_settings,id'],
            'msa_sample_id'    => ['required', 'integer', 'exists:msa_sample_settings,id'],
            'reference'        => ['required', 'string', 'max:255'],
            'parameter_id'     => ['nullable', 'integer', 'exists:msa_parameter_settings,id'],
        ], [
            'reference.required' => 'Please enter a reference.',
        ]);

        // Sockets items are tied to a parameter (CT Height, CT Gap Free, ...); other types have none
        $isSockets = MsaSampleSettings::where('id', $request->msa_sample_id)->value('type') === 'Sockets';
        $validator->after(function ($validator) use ($request, $isSockets) {
            if ($isSockets && !$request->filled('parameter_id')) {
                $validator->errors()->add('parameter_id', 'Please select a parameter.');
            }
        });

        if ($validator->fails()) {
            return response()->json(['result' => 0, 'message' => $validator->errors()->first()], 422);
        }

        try {
            DB::transaction(function () use ($request, $isSockets) {
                if ($request->filled('questionnaire_id')) {
                    $row = MsaQuestionnaireSettings::lockForUpdate()->findOrFail($request->questionnaire_id);
                    $row->msa_sample_id = $request->msa_sample_id;
                    $row->reference = trim($request->reference);
                    $row->parameter_id = $isSockets ? $request->parameter_id : null;
                    $row->save();

                    return;
                }

                $lastOrder = MsaQuestionnaireSettings::where('msa_sample_id', $request->msa_sample_id)
                    ->lockForUpdate()
                    ->max('sort_order');

                MsaQuestionnaireSettings::create([
                    'msa_sample_id' => $request->msa_sample_id,
                    'reference'     => trim($request->reference),
                    'parameter_id'  => $isSockets ? $request->parameter_id : null,
                    'status'        => 0,
                    'sort_order'    => ((int) $lastOrder) + 1,
                ]);
            });

            return response()->json([
                'result'  => 1,
                'message' => $request->filled('questionnaire_id') ? 'Successfully updated!' : 'Successfully added!',
            ]);
        } catch (\Throwable $e) {
            Log::error('saveMsaQuestionnaire failed: ' . $e->getMessage());

            return response()->json(['result' => 0, 'message' => 'Failed to save data.'], 500);
        }
    }

    public function getMsaQuestionnaireById(Request $request)
    {
        $row = MsaQuestionnaireSettings::find($request->input('id'));

        if (!$row) {
            return response()->json(['result' => 0, 'message' => 'Record not found.'], 404);
        }

        return response()->json($row);
    }

    public function updateMsaQuestionnaireStatus(Request $request)
    {
        $item = MsaQuestionnaireSettings::find($request->input('id'));

        if (!$item) {
            return response()->json(['success' => false, 'message' => 'Record not found.'], 404);
        }

        DB::transaction(function () use ($item) {
            $sampleId = $item->msa_sample_id;

            // Lock the whole sample so concurrent toggles/reorders can't interleave
            MsaQuestionnaireSettings::where('msa_sample_id', $sampleId)->lockForUpdate()->get(['id']);

            if ((int) $item->status === 0) {
                // Disabling: leave the sequence and close the gap
                $item->status = 1;
                $item->sort_order = 0;
                $item->save();

                $this->resequenceActive($sampleId);
            } else {
                // Enabling: rejoin the sequence at the end
                $lastOrder = MsaQuestionnaireSettings::where('msa_sample_id', $sampleId)
                    ->where('status', 0)
                    ->max('sort_order');

                $item->status = 0;
                $item->sort_order = ((int) $lastOrder) + 1;
                $item->save();
            }
        });

        return response()->json(['success' => true, 'message' => 'Status updated successfully.']);
    }

    public function updateMsaQuestionnaireOrder(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'msa_sample_id' => 'required|integer|exists:msa_sample_settings,id',
            'ordered_ids'   => 'required|array|min:1',
            'ordered_ids.*' => 'required|integer|distinct',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid questionnaire order.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $sampleId = (int) $request->msa_sample_id;
        $orderedIds = array_map('intval', $request->ordered_ids);

        $saved = DB::transaction(function () use ($sampleId, $orderedIds) {
            // Only active items are part of the sequence
            $currentIds = MsaQuestionnaireSettings::where('msa_sample_id', $sampleId)
                ->where('status', 0)
                ->ordered()
                ->lockForUpdate()
                ->pluck('id')
                ->map(function ($id) { return (int) $id; })
                ->all();

            if (!empty(array_diff($orderedIds, $currentIds))) {
                return false;
            }

            // Items added by someone else after the page loaded keep their relative order at the end
            $finalIds = array_merge($orderedIds, array_values(array_diff($currentIds, $orderedIds)));

            foreach ($finalIds as $index => $id) {
                MsaQuestionnaireSettings::where('id', $id)
                    ->where('msa_sample_id', $sampleId)
                    ->update(['sort_order' => $index + 1]);
            }

            return true;
        });

        if (!$saved) {
            return response()->json([
                'success' => false,
                'message' => 'One or more items are inactive or do not belong to this MSA sample. Please refresh the list.',
            ], 422);
        }

        return response()->json(['success' => true, 'message' => 'Questionnaire order updated.']);
    }

    private function resequenceActive($sampleId)
    {
        $activeIds = MsaQuestionnaireSettings::where('msa_sample_id', $sampleId)
            ->where('status', 0)
            ->ordered()
            ->pluck('id');

        foreach ($activeIds as $index => $activeId) {
            MsaQuestionnaireSettings::where('id', $activeId)->update(['sort_order' => $index + 1]);
        }
    }
}
