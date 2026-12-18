<?php

namespace App\Http\Controllers;

use App\Models\FileType;
use App\Models\UsOrderMaterial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class MaterialBrowseController extends Controller
{
    public function browse()
    {
        $fileTypes = FileType::query()->orderBy('name')->get(['id', 'name']);
        $tags = materialStaticTags();

        return view('vendor.voyager.materials.browse', compact('fileTypes', 'tags'));
    }

    public function data(Request $request)
    {
        $fileTypes = FileType::query()->pluck('name', 'id');
        $query = UsOrderMaterial::query();

        if ($request->filled('type')) {
            $query->where('type', (int) $request->type);
        }

        if ($request->filled('active') && in_array((string) $request->active, ['0', '1'], true)) {
            $query->where('active', (int) $request->active);
        }

        if ($request->filled('tag')) {
            $selectedTags = $request->input('tag');
            if (!is_array($selectedTags)) {
                $selectedTags = [$selectedTags];
            }
            $allowed = materialStaticTags();
            $selectedTags = collect($selectedTags)
                ->map(function ($tag) {
                    return trim((string) $tag);
                })
                ->filter(function ($tag) use ($allowed) {
                    return in_array($tag, $allowed, true);
                })
                ->unique()
                ->values();

            if ($selectedTags->isNotEmpty()) {
                $query->where(function ($q) use ($selectedTags) {
                    foreach ($selectedTags as $tag) {
                        $q->orWhere('tags', 'like', '%"' . str_replace(['\\', '%', '_'], '', $tag) . '"%');
                    }
                });
            }
        }

        $data = $query->orderBy('product_name')->get()->map(function ($material) use ($fileTypes) {
            $active = (int) $material->active === 1;
            $tagNames = json_decode($material->tags, true);
            $tagNames = is_array($tagNames) ? array_values($tagNames) : [];
            $tagBadges = collect($tagNames)->map(function ($name) {
                return '<span class="label label-info" style="margin-right:3px;">' . e($name) . '</span>';
            })->implode(' ');

            return [
                'id' => $material->id,
                'name' => $material->product_name,
                'type' => $fileTypes[$material->type] ?? $material->type,
                'gram' => $material->gram,
                'tags' => $tagBadges ?: '<span class="text-muted">—</span>',
                'tag_names' => $tagNames,
                'status' => $active
                    ? '<span class="label label-success">Active</span>'
                    : '<span class="label label-default">Inactive</span>',
                'edit' => '<a href="' . url('admin/us-order-materials/' . $material->id . '/edit') . '" class="btn btn-sm btn-primary"><i class="voyager-edit"></i> Edit</a>'
                    . ' <button type="button" class="btn btn-sm btn-warning material-tags-btn" data-id="' . $material->id . '" data-name="' . e($material->product_name) . '"><i class="voyager-tag"></i> Tags</button>',
            ];
        })->values();

        return response()->json(['data' => $data]);
    }

    public function saveTags(Request $request, $id)
    {
        $material = UsOrderMaterial::findOrFail($id);
        $allowed = materialStaticTags();
        $names = collect($request->input('tags', []))
            ->map(function ($name) {
                return trim((string) $name);
            })
            ->filter(function ($name) use ($allowed) {
                return in_array($name, $allowed, true);
            })
            ->unique()
            ->values()
            ->all();

        $material->tags = json_encode(array_values($names));
        $material->save();

        return response()->json([
            'success' => true,
            'tags' => $names,
        ]);
    }

}
