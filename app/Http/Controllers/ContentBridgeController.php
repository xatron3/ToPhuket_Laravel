<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Services\ContentBridge;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Read-only JSON endpoints for the Spacestation content bridge.
 */
class ContentBridgeController extends Controller
{
    /**
     * The whole content inventory: site identity, taxonomies, totals and one
     * entry per content item.
     */
    public function inventory(Request $request, ContentBridge $bridge): JsonResponse
    {
        $status = (string) $request->string('status', 'publish');

        if (! in_array($status, ['publish', 'draft', 'all'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Status must be publish, draft or all.',
            ]);
        }

        $types = [];
        $typeInput = trim((string) $request->string('type', ''));

        if ($typeInput !== '') {
            $requested = array_values(array_filter(array_map('trim', explode(',', $typeInput))));
            $types = array_values(array_intersect($requested, array_keys(Content::TYPE_MODELS)));

            if ($types === []) {
                throw ValidationException::withMessages([
                    'type' => 'Unknown content type. Use one or more of: '.implode(', ', array_keys(Content::TYPE_MODELS)).'.',
                ]);
            }
        }

        return response()->json($bridge->inventory($status, $types));
    }

    /**
     * One content item with its full HTML body, FAQs and custom fields.
     */
    public function show(Content $content, ContentBridge $bridge): JsonResponse
    {
        return response()->json($bridge->detail($content));
    }
}
