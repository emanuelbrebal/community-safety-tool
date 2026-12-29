@props([
    'titulo',
    'autor' => null,        // null = anônimo (máscara)
    'quando' => '',
    'tipo' => '',
    'local' => '',
    'urgencia' => 2,        // 1 baixa, 2 média, 3 alta, 4 crítica
    'resolvido' => false,
    'texto' => null,
    'nota' => null,         // selo extra ao lado do autor (ex.: visão do síndico)
    'tag' => 'article',
])
{{-- O mesmo card de aviso do app (PublicationCard.vue), em HTML estático. --}}
@php
    $niveis = [
        1 => ['Baixa', 'shield-check', 'bg-urg-low border-urg-low-edge'],
        2 => ['Média', 'circle-alert', 'bg-urg-mid border-urg-mid-edge'],
        3 => ['Alta', 'triangle-alert', 'bg-urg-high border-urg-high-edge'],
        4 => ['Crítica', 'octagon-alert', 'bg-urg-crit border-urg-crit-edge'],
    ];
    [$rotulo, $icone, $cores] = $niveis[$urgencia];
@endphp
<{{ $tag }} {{ $attributes->class([
    'flex flex-col gap-3 rounded-card border-2 bg-surface p-5 text-left text-ink',
    'border-dashed border-field/60' => $resolvido,
    'border-line' => ! $resolvido,
]) }}>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-2.5">
            @if ($autor)
                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-brand font-bold text-brand-ink" aria-hidden="true">{{ mb_substr($autor, 0, 1) }}</span>
            @else
                <span class="grid size-9 shrink-0 place-items-center rounded-full border-2 border-ink bg-line" aria-hidden="true">
                    <svg viewBox="0 0 24 24" class="size-[62%]" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M3 9c3-2 6-2 9 0 3-2 6-2 9 0v2c0 3-2 5-5 5-2 0-3-1-4-2-1 1-2 2-4 2-3 0-5-2-5-5z"/><circle cx="8" cy="11" r="1.4" fill="currentColor" stroke="none"/><circle cx="16" cy="11" r="1.4" fill="currentColor" stroke="none"/></svg>
                </span>
            @endif
            <span class="flex min-w-0 flex-col leading-tight">
                <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                    <span class="min-w-0 font-semibold wrap-break-word">{{ $autor ?? 'Morador anônimo' }}</span>
                    @if ($nota)
                        <span class="rounded-full border border-brand px-2 py-px text-xs font-semibold text-brand">{{ $nota }}</span>
                    @endif
                </span>
                @if ($quando)<span class="text-sm text-muted">{{ $quando }}</span>@endif
            </span>
        </div>
        @if ($resolvido)
            <span class="inline-flex items-center gap-1.5 rounded-full border-2 border-urg-low-edge px-3 py-1 text-sm font-bold">
                <x-landing.icone nome="check" /> Resolvido
            </span>
        @else
            <span class="inline-flex items-center gap-1.5 rounded-full border-2 px-3 py-1 text-sm font-bold {{ $cores }}">
                <x-landing.icone :nome="$icone" /> <span><span class="sr-only">Urgência </span>{{ $rotulo }}</span>
            </span>
        @endif
    </div>
    <p @class(['display text-[1.45rem]', 'text-muted' => $resolvido])>{{ $titulo }}</p>
    @if ($tipo || $local)
        <p class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-muted">
            @if ($tipo)<span class="rounded-full border border-field px-2.5 py-0.5 text-ink">{{ $tipo }}</span>@endif
            @if ($local)<span class="inline-flex items-center gap-1.5"><x-landing.icone nome="map-pin" /><span class="sr-only">Local:</span>{{ $local }}</span>@endif
        </p>
    @endif
    @if ($texto)<p class="text-[0.95rem]">{{ $texto }}</p>@endif
    {{ $slot }}
</{{ $tag }}>
