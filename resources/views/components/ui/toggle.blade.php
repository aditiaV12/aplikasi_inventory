@props([
    'name',
    'label',
    'checked' => false,
])

<label class="relative inline-flex cursor-pointer items-center">
    <input type="checkbox" name="{{ $name }}" value="1" aria-label="{{ $label }}" class="peer sr-only" @checked($checked)>
    <span class="h-6 w-11 rounded-full bg-[#dce1d8] transition peer-checked:bg-[#164b3b] peer-focus-visible:ring-2 peer-focus-visible:ring-[#164b3b]/40 peer-focus-visible:ring-offset-2"></span>
    <span class="absolute left-0.5 size-5 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-5"></span>
</label>
