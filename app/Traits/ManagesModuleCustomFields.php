<?php

namespace App\Traits;

use App\Models\LeadSetting;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Shared CRUD and error-handling helpers for module custom field and list column settings controllers.
 */
trait ManagesModuleCustomFields
{
    abstract protected function customFieldModel(): string;

    protected function handleStoreCustomField(Request $request)
    {
        $validated = $request->validate([
            'field_label'   => ['required', 'string', 'max:255'],
            'field_type'    => ['required', 'string', 'in:Text,Number,Dropdown,Textarea,Date,Checkbox'],
            'field_options' => ['nullable', 'string', 'max:1000'],
            'is_required'   => ['required', 'in:Yes,No'],
        ]);

        $modelClass = $this->customFieldModel();
        $label = trim($validated['field_label']);
        $options = isset($validated['field_options']) ? trim($validated['field_options']) : null;
        if ($options === '') {
            $options = null;
        }

        $baseSlug = Str::slug($label, '_');
        if ($baseSlug === '') {
            $baseSlug = 'custom_field';
        }

        try {
            // Include soft-deleted rows when generating unique field_name so UNIQUE DB indexes never collide.
            $usesSoftDeletes = in_array(SoftDeletes::class, class_uses_recursive($modelClass), true);
            $fieldName = $baseSlug;
            $counter = 1;
            $existsQuery = function (string $name) use ($modelClass, $usesSoftDeletes): bool {
                $query = $usesSoftDeletes
                    ? $modelClass::withTrashed()
                    : $modelClass::query();

                return $query->where('field_name', $name)->exists();
            };

            while ($existsQuery($fieldName)) {
                $fieldName = $baseSlug . '_' . $counter;
                $counter++;
            }

            $customField = $modelClass::create([
                'field_label'   => $label,
                'field_name'    => $fieldName,
                'field_type'    => $validated['field_type'],
                'field_options' => $options,
                'is_required'   => $validated['is_required'],
                'status'        => 1,
            ]);
        } catch (\Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Database error while saving custom field: ' . $e->getMessage(),
                ], 500);
            }

            return redirect()->back()->withInput()->with('danger', 'Failed to save custom field: ' . $e->getMessage());
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status'  => true,
                'message' => 'Custom field created successfully.',
                'data'    => $customField,
            ]);
        }

        session()->flash('success', 'Custom field created successfully.');
        return redirect()->back();
    }

    protected function handleEditCustomField($id)
    {
        $modelClass = $this->customFieldModel();

        try {
            $field = $modelClass::find($id);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Database error while fetching custom field: ' . $e->getMessage(),
            ], 500);
        }

        if (!$field) {
            return response()->json([
                'status'  => false,
                'message' => 'Custom field not found.',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data'   => $field,
        ]);
    }

    protected function handleUpdateCustomField(Request $request, $id)
    {
        $modelClass = $this->customFieldModel();

        try {
            $field = $modelClass::find($id);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Database error while locating custom field: ' . $e->getMessage(),
            ], 500);
        }

        if (!$field) {
            return response()->json([
                'status'  => false,
                'message' => 'Custom field not found.',
            ], 404);
        }

        $validated = $request->validate([
            'field_label'   => ['required', 'string', 'max:255'],
            'field_type'    => ['required', 'string', 'in:Text,Number,Dropdown,Textarea,Date,Checkbox'],
            'field_options' => ['nullable', 'string', 'max:1000'],
            'is_required'   => ['required', 'in:Yes,No'],
        ]);

        $options = isset($validated['field_options']) ? trim($validated['field_options']) : null;
        if ($options === '') {
            $options = null;
        }

        try {
            $field->update([
                'field_label'   => trim($validated['field_label']),
                'field_type'    => $validated['field_type'],
                'field_options' => $options,
                'is_required'   => $validated['is_required'],
            ]);
        } catch (\Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Database error while updating custom field: ' . $e->getMessage(),
                ], 500);
            }

            return redirect()->back()->withInput()->with('danger', 'Failed to update custom field: ' . $e->getMessage());
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status'  => true,
                'message' => 'Custom field updated successfully.',
                'data'    => $field,
            ]);
        }

        session()->flash('success', 'Custom field updated successfully.');
        return redirect()->back();
    }

    protected function handleDestroyCustomField($id)
    {
        $modelClass = $this->customFieldModel();

        try {
            $field = $modelClass::find($id);
            if (!$field) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Custom field not found.',
                ], 404);
            }

            $field->delete();
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Database error while deleting custom field: ' . $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Custom field deleted successfully.',
        ]);
    }

    protected function handleSaveListColumns(Request $request, string $columnAttribute, string $successMessage)
    {
        $validated = $request->validate([
            'columns'   => ['nullable', 'array'],
            'columns.*' => ['string'],
        ]);

        try {
            $setting = LeadSetting::getSettings();
            $setting->{$columnAttribute} = $validated['columns'] ?? [];
            $setting->save();
        } catch (\Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Database error while saving list customization: ' . $e->getMessage(),
                ], 500);
            }

            return redirect()->back()->with('danger', 'Failed to save list customization: ' . $e->getMessage());
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status'  => true,
                'message' => $successMessage,
                'data'    => $setting->{$columnAttribute},
            ]);
        }

        session()->flash('success', $successMessage);
        return redirect()->back();
    }
}
