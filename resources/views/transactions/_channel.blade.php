@php
    $channelStyles = match ($channel->code) {
        'shopee' => 'bg-orange-50 text-orange-700',
        'tiktok_shop' => 'bg-slate-100 text-slate-800',
        'tokopedia' => 'bg-emerald-50 text-emerald-700',
        'whatsapp' => 'bg-green-50 text-green-700',
        default => 'bg-slate-100 text-slate-700',
    };
@endphp

<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $channelStyles }}">
    {{ $channel->name }}
</span>
