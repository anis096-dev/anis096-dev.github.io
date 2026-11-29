<span @class([
    'ml-auto grid h-5 min-w-5 place-items-center rounded-full px-1.5 text-[11px] font-bold text-white',
    'bg-teal-600' => $count > 0,
]) @if ($count > 0) aria-label="{{ $count }} unread messages" @endif>
    {{ $count > 0 ? $count : '' }}
</span>
