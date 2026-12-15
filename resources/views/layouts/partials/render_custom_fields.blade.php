@if(isset($customFields) && count($customFields) > 0)
    <div class="col-12 mt-3">
        <h6 class="fw-bold text-primary mb-2 border-bottom pb-2">
            <i class="bx bx-list-plus me-1"></i> Additional Fields
        </h6>
    </div>
    @foreach($customFields as $cf)
        @php
            $isReq = ($cf->is_required === 'Yes');
            $opts = array_values(array_filter(array_map('trim', explode(',', (string) $cf->field_options))));
            $fid = ($prefix ?? 'cf') . '_' . $cf->field_name;
            $fType = strtolower((string) $cf->field_type);
        @endphp
        <div class="{{ $fType === 'textarea' ? 'col-12' : 'col-md-6' }}">
            <label class="form-label fw-semibold" for="{{ $fid }}">
                {{ $cf->field_label }}
                @if($isReq) <span class="text-danger">*</span> @endif
            </label>
            @if($fType === 'textarea')
                <textarea name="custom_fields[{{ $cf->field_name }}]" id="{{ $fid }}" class="form-control cf-input" data-cf-name="{{ $cf->field_name }}" rows="2" {{ $isReq ? 'required' : '' }}></textarea>
            @elseif(in_array($fType, ['select', 'dropdown']))
                <select name="custom_fields[{{ $cf->field_name }}]" id="{{ $fid }}" class="form-select cf-input" data-cf-name="{{ $cf->field_name }}" {{ $isReq ? 'required' : '' }}>
                    <option value="">-- Select {{ $cf->field_label }} --</option>
                    @foreach($opts as $opt)
                        <option value="{{ $opt }}">{{ $opt }}</option>
                    @endforeach
                </select>
            @elseif($fType === 'radio')
                <div class="d-flex flex-wrap gap-3 pt-1">
                    @foreach($opts as $opt)
                        <div class="form-check">
                            <input class="form-check-input cf-input" type="radio" name="custom_fields[{{ $cf->field_name }}]" id="{{ $fid }}_{{ $loop->index }}" value="{{ $opt }}" data-cf-name="{{ $cf->field_name }}" {{ $isReq ? 'required' : '' }}>
                            <label class="form-check-label" for="{{ $fid }}_{{ $loop->index }}">{{ $opt }}</label>
                        </div>
                    @endforeach
                </div>
            @elseif($fType === 'checkbox')
                <div class="d-flex flex-wrap gap-3 pt-1">
                    @foreach($opts as $opt)
                        <div class="form-check">
                            <input class="form-check-input cf-input" type="checkbox" name="custom_fields[{{ $cf->field_name }}][]" id="{{ $fid }}_{{ $loop->index }}" value="{{ $opt }}" data-cf-name="{{ $cf->field_name }}">
                            <label class="form-check-label" for="{{ $fid }}_{{ $loop->index }}">{{ $opt }}</label>
                        </div>
                    @endforeach
                </div>
            @else
                <input type="{{ in_array($fType, ['number', 'date']) ? $fType : 'text' }}"
                       name="custom_fields[{{ $cf->field_name }}]"
                       id="{{ $fid }}"
                       class="form-control cf-input"
                       data-cf-name="{{ $cf->field_name }}"
                       {{ $isReq ? 'required' : '' }}>
            @endif
        </div>
    @endforeach
@endif
