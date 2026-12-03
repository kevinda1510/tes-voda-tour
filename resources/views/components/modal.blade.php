@props([
    'name',
    'title',
    'subtitle' => 'Lengkapi informasi berikut.',
    'maxWidth' => 'max-w-2xl',
])

<div x-show="{{ $name }}" x-transition.opacity x-cloak
     class="fixed inset-0 z-50 bg-slate-900/45 backdrop-blur-[1px] flex items-center justify-center p-4 overflow-y-auto"
     @keydown.escape.window="{{ $name }} = false">
    <div @click.outside="{{ $name }} = false"
         class="w-full {{ $maxWidth }} bg-white rounded-2xl border border-[#E5E9ED] shadow-2xl p-6 sm:p-7 my-8">
        <div class="flex items-start justify-between gap-4 mb-5">
            <div>
                <h3 class="text-xl font-bold text-[#12334F]">{{ $title }}</h3>
                @if($subtitle)
                    <p class="text-xs text-[#64748B] mt-1">{{ $subtitle }}</p>
                @endif
            </div>
            <button type="button" @click="{{ $name }} = false"
                    class="w-8 h-8 rounded-lg bg-[#F4F6F7] hover:bg-[#E5E9ED] text-[#64748B] flex items-center justify-center font-semibold transition">
                ×
            </button>
        </div>

        {{ $slot }}
    </div>
</div>
