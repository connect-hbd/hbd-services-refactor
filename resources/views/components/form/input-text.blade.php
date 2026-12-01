<div>

    @if ($label)
        <label for="{{ $name }}" class="block mb-1 text-sm font-medium text-neutral-700 dark:text-neutral-400">
            {{ $label }}

            @if ($attributes->has('required'))
                <span class="text-red-500">*</span>
            @endif
        </label>
    @endif

    <input type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $value) }}"
        placeholder="{{ $placeholder }}"
        {{ $attributes->merge([
            'class' =>
                'shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 w-full h-11 rounded-lg border border-neutral-300 bg-white px-4 py-2.5 text-sm text-neutral-800 placeholder:text-neutral-400 focus:ring-3 focus:outline-hidden disabled:cursor-not-allowed disabled:bg-neutral-100 disabled:text-neutral-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-white/90 dark:placeholder:text-white/30 dark:disabled:bg-neutral-800/50',
        ]) }}>

    {{-- Validation Error --}}
    @error($name)
        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
    @enderror

    {{-- Custom Error (optional manual pass) --}}
    @if ($error)
        <p class="text-red-500 text-xs mt-1">{{ $error }}</p>
    @endif

</div>
