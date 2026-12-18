<?php

namespace GordeevPro\FilamentInlineEditor\Http\Controllers;

use GordeevPro\FilamentInlineEditor\Support\InlineEditor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InlineEditController
{
    public function __invoke(Request $request, string $type, string $id): JsonResponse
    {
        abort_unless($request->user(), 403);

        $definition = InlineEditor::definition($type);
        abort_if($definition === null, 404);

        $modelClass = $definition['model'];
        $record = $modelClass::query()->findOrFail($id);
        abort_unless(InlineEditor::allowed($request->user(), $record), 403);

        $maxRich = (int) config('filament-inline-editor.max_rich_length', 200000);

        $data = $request->validate([
            'locale' => ['required', 'string', 'max:20', 'regex:/^[a-zA-Z0-9_-]+$/'],
            'hash' => ['required', 'string', 'size:64'],
            'changes' => ['required', 'array', 'min:1', 'max:100'],
            'changes.*.path' => ['required', 'string', 'max:240', 'distinct', 'regex:/^[a-zA-Z0-9_-]+(\.[a-zA-Z0-9_-]+)*$/D'],
            'changes.*.value' => ['required', 'string', 'max:' . $maxRich],
        ]);

        $newHash = DB::transaction(function () use ($modelClass, $id, $request, $type, $data): string {
            $locked = $modelClass::query()->lockForUpdate()->findOrFail($id);
            abort_unless(InlineEditor::allowed($request->user(), $locked), 403);

            $locale = $data['locale'];
            abort_unless(
                hash_equals(InlineEditor::hash($locked, $type), $data['hash']),
                409,
                __('filament-inline-editor::inline-editor.conflict', [], $locale),
            );

            InlineEditor::applyChanges($locked, $type, $locale, $data['changes']);
            $locked->save();

            return InlineEditor::hash($locked->fresh(), $type);
        });

        return response()->json([
            'message' => __('filament-inline-editor::inline-editor.saved', [], $data['locale']),
            'hash' => $newHash,
        ]);
    }
}
