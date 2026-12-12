{{-- Text-like input with Bootstrap invalid feedback. --}}
<div class="row">
    <div class="col-12 col-lg-{{ $cols ?? 4 }} mb-3">
        <label for="{{ $id }}">{{ $label }}</label>
        <input type="{{ $type ?? 'text' }}"
               class="form-control @error($name) is-invalid @enderror"
               id="{{ $id }}" name="{{ $name }}"
               placeholder="{{ $placeholder ?? '' }}"
               @isset($step) step="{{ $step }}" @endisset
               value="{{ old($name, $value ?? '') }}">
        @error($name)
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>
