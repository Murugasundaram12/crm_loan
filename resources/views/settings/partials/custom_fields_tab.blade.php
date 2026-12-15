<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
        <div>
            <h5 class="card-title mb-0 fw-bold">Custom {{ $moduleTitle }} Fields</h5>
            <small class="text-muted">Additional {{ $moduleTitle }} Fields</small>
        </div>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createFieldModal">
            <i class="bx bx-plus me-1"></i> Create Field
        </button>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive text-nowrap">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">LABEL</th>
                        <th>TYPE</th>
                        <th>OPTIONS</th>
                        <th>REQUIRED</th>
                        <th class="text-end pe-4">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customFields as $field)
                        <tr>
                            <td class="ps-4 fw-semibold text-dark">{{ $field->field_label }}</td>
                            <td><span class="badge bg-label-info">{{ $field->field_type }}</span></td>
                            <td>{{ $field->field_options ? $field->field_options : '-' }}</td>
                            <td>
                                @if ($field->is_required === 'Yes')
                                    <span class="badge bg-label-danger">Yes</span>
                                @else
                                    <span class="badge bg-label-secondary">No</span>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                <div class="dropdown">
                                    <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                        <i class="bx bx-dots-vertical-rounded"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-end">
                                        <a class="dropdown-item edit-field-btn" href="javascript:void(0);" data-id="{{ $field->id }}">
                                            <i class="bx bx-edit-alt me-1"></i> Edit
                                        </a>
                                        <a class="dropdown-item text-danger delete-field-btn" href="javascript:void(0);" data-id="{{ $field->id }}" data-label="{{ $field->field_label }}">
                                            <i class="bx bx-trash me-1"></i> Delete
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                <i class="bx bx-info-circle me-1"></i> No custom fields created yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Create Custom Field Modal -->
<div class="modal fade" id="createFieldModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="createFieldForm" class="modal-content">
            @csrf
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold"><i class="bx bx-plus-circle me-1 text-primary"></i> Create {{ $moduleTitle }} Field</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Field Label <span class="text-danger">*</span></label>
                    <input type="text" name="field_label" class="form-control" required placeholder="e.g., Reference Code">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Field Type <span class="text-danger">*</span></label>
                    <select name="field_type" id="create_field_type" class="form-select" required>
                        <option value="Text">Text</option>
                        <option value="Number">Number</option>
                        <option value="Dropdown">Dropdown</option>
                        <option value="Textarea">Textarea</option>
                        <option value="Date">Date</option>
                        <option value="Checkbox">Checkbox</option>
                    </select>
                </div>
                <div class="mb-3 d-none" id="create_options_group">
                    <label class="form-label fw-semibold">Options (comma separated)</label>
                    <textarea name="field_options" class="form-control" rows="2" placeholder="Option 1, Option 2, Option 3"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Is Required?</label>
                    <select name="is_required" class="form-select" required>
                        <option value="No">No</option>
                        <option value="Yes">Yes</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="saveCreateFieldBtn">Save Field</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Custom Field Modal -->
<div class="modal fade" id="editFieldModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="editFieldForm" class="modal-content">
            @csrf
            <input type="hidden" id="edit_field_id">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold"><i class="bx bx-edit me-1 text-primary"></i> Edit {{ $moduleTitle }} Field</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Field Label <span class="text-danger">*</span></label>
                    <input type="text" name="field_label" id="edit_field_label" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Field Type <span class="text-danger">*</span></label>
                    <select name="field_type" id="edit_field_type" class="form-select" required>
                        <option value="Text">Text</option>
                        <option value="Number">Number</option>
                        <option value="Dropdown">Dropdown</option>
                        <option value="Textarea">Textarea</option>
                        <option value="Date">Date</option>
                        <option value="Checkbox">Checkbox</option>
                    </select>
                </div>
                <div class="mb-3 d-none" id="edit_options_group">
                    <label class="form-label fw-semibold">Options (comma separated)</label>
                    <textarea name="field_options" id="edit_field_options" class="form-control" rows="2"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Is Required?</label>
                    <select name="is_required" id="edit_is_required" class="form-select" required>
                        <option value="No">No</option>
                        <option value="Yes">Yes</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="saveEditFieldBtn">Update Field</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Custom Field Modal -->
<div class="modal fade" id="deleteFieldModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold text-danger">Delete Field</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to delete <strong id="deleteFieldLabel"></strong>?
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger btn-sm" id="confirmDeleteFieldBtn">Delete</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(function () {
    const optionTypes = ['Dropdown', 'Checkbox'];

    $('#create_field_type').on('change', function () {
        $('#create_options_group').toggleClass('d-none', !optionTypes.includes($(this).val()));
    });
    $('#edit_field_type').on('change', function () {
        $('#edit_options_group').toggleClass('d-none', !optionTypes.includes($(this).val()));
    });

    $('#createFieldForm').on('submit', function (e) {
        e.preventDefault();
        const btn = $('#saveCreateFieldBtn').prop('disabled', true);
        $.post("{{ parse_url(route($routePrefix . '.store'), PHP_URL_PATH) }}", $(this).serialize())
            .done(function (res) {
                if (res && res.status) location.reload();
                else alert(res?.message || 'Failed to create field.');
            })
            .fail(function (xhr) {
                alert(xhr.responseJSON?.message || 'Failed to create field.');
            })
            .always(() => btn.prop('disabled', false));
    });

    $(document).on('click', '.edit-field-btn', function () {
        const id = $(this).data('id');
        const url = "{{ parse_url(route($routePrefix . '.edit', ':id'), PHP_URL_PATH) }}".replace(':id', id);
        $.get(url, function (res) {
            if (res && res.status && res.data) {
                $('#edit_field_id').val(res.data.id);
                $('#edit_field_label').val(res.data.field_label);
                $('#edit_field_type').val(res.data.field_type).trigger('change');
                $('#edit_field_options').val(res.data.field_options || '');
                $('#edit_is_required').val(res.data.is_required || 'No');
                $('#editFieldModal').modal('show');
            }
        });
    });

    $('#editFieldForm').on('submit', function (e) {
        e.preventDefault();
        const id = $('#edit_field_id').val();
        const btn = $('#saveEditFieldBtn').prop('disabled', true);
        const url = "{{ parse_url(route($routePrefix . '.update', ':id'), PHP_URL_PATH) }}".replace(':id', id);
        $.post(url, $(this).serialize())
            .done(function (res) {
                if (res && res.status) location.reload();
                else alert(res?.message || 'Failed to update field.');
            })
            .fail(function (xhr) {
                alert(xhr.responseJSON?.message || 'Failed to update field.');
            })
            .always(() => btn.prop('disabled', false));
    });

    let deleteId = null;
    $(document).on('click', '.delete-field-btn', function () {
        deleteId = $(this).data('id');
        $('#deleteFieldLabel').text($(this).data('label'));
        $('#deleteFieldModal').modal('show');
    });

    $('#confirmDeleteFieldBtn').on('click', function () {
        if (!deleteId) return;
        const btn = $(this).prop('disabled', true);
        const url = "{{ parse_url(route($routePrefix . '.destroy', ':id'), PHP_URL_PATH) }}".replace(':id', deleteId);
        $.ajax({
            url: url,
            type: 'DELETE',
            data: { _token: "{{ csrf_token() }}" },
            success: function (res) {
                if (res && res.status) location.reload();
                else alert(res?.message || 'Failed to delete field.');
            },
            error: function (xhr) {
                alert(xhr.responseJSON?.message || 'Failed to delete field.');
            },
            complete: function () {
                btn.prop('disabled', false);
            }
        });
    });
});
</script>
@endpush
