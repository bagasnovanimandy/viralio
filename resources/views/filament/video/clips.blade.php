@php
    use App\Enums\ClipStatus;
    use App\Repositories\Contracts\YoutubeAccountRepositoryInterface;
    use App\Support\Time;

    /** @var \App\Models\Video $video */
    $video = $getRecord();
    $clips = $video->clips()->with('highlight')->orderByDesc('score')->get();

    $completed = $clips->where('status', ClipStatus::Completed);
    $avgScore = $clips->isNotEmpty() ? (int) round($clips->avg('score')) : 0;
    $totalDuration = (int) $completed->sum('duration');

    // Only offer the YouTube upload button when at least one channel is connected.
    $hasYoutubeChannel = app(YoutubeAccountRepositoryInterface::class)->connected()->isNotEmpty();

    $scoreHex = static fn (int $s): string => $s >= 90 ? '#10b981' : ($s >= 80 ? '#22c55e' : ($s >= 70 ? '#f59e0b' : '#64748b'));
@endphp

{{-- Self-contained styles: the Filament panel's precompiled CSS does not include
     every Tailwind utility, so this view ships its own scoped styling. --}}
<style>
    .vc-wrap { display: flex; flex-direction: column; gap: 20px; }
    .vc-summary { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; padding: 16px 20px; border-radius: 12px; background: #f9fafb; border: 1px solid rgba(0,0,0,.06); }
    .dark .vc-summary { background: rgba(255,255,255,.05); border-color: rgba(255,255,255,.1); }
    .vc-summary-title { font-size: 24px; font-weight: 700; color: #030712; line-height: 1.1; }
    .dark .vc-summary-title { color: #fff; }
    .vc-summary-title span { font-size: 15px; font-weight: 500; color: #6b7280; }
    .vc-summary-sub { font-size: 12px; color: #9ca3af; margin-top: 2px; }
    .vc-stats { display: flex; align-items: center; gap: 24px; }
    .vc-stat { text-align: center; }
    .vc-stat-num { font-size: 18px; font-weight: 700; color: #030712; line-height: 1.2; }
    .dark .vc-stat-num { color: #fff; }
    .vc-stat-label { font-size: 10px; text-transform: uppercase; letter-spacing: .04em; color: #9ca3af; margin-top: 2px; }

    .vc-grid { display: grid; grid-template-columns: repeat(1, minmax(0,1fr)); gap: 20px; }
    @media (min-width: 640px)  { .vc-grid { grid-template-columns: repeat(2, minmax(0,1fr)); } }
    @media (min-width: 1024px) { .vc-grid { grid-template-columns: repeat(3, minmax(0,1fr)); } }
    @media (min-width: 1536px) { .vc-grid { grid-template-columns: repeat(4, minmax(0,1fr)); } }

    .vc-card { display: flex; flex-direction: column; overflow: hidden; border-radius: 16px; background: #fff; border: 1px solid rgba(0,0,0,.06); box-shadow: 0 1px 2px rgba(0,0,0,.05); transition: transform .2s ease, box-shadow .2s ease; }
    .dark .vc-card { background: #111827; border-color: rgba(255,255,255,.1); }
    .vc-card:hover { transform: translateY(-2px); box-shadow: 0 12px 24px rgba(0,0,0,.12); }

    .vc-media { position: relative; aspect-ratio: 9 / 16; width: 100%; background: #000; overflow: hidden; }
    .vc-media video { height: 100%; width: 100%; object-fit: contain; display: block; }

    .vc-badge-rank { position: absolute; left: 8px; top: 8px; display: inline-flex; align-items: center; justify-content: center; height: 26px; min-width: 26px; padding: 0 8px; border-radius: 999px; background: rgba(0,0,0,.6); color: #fff; font-size: 12px; font-weight: 700; }
    .vc-badge-score { position: absolute; right: 8px; top: 8px; display: inline-flex; align-items: center; gap: 4px; padding: 4px 9px; border-radius: 999px; color: #fff; font-size: 12px; font-weight: 700; box-shadow: 0 1px 3px rgba(0,0,0,.3); }
    .vc-badge-dur { position: absolute; right: 8px; bottom: 8px; padding: 2px 6px; border-radius: 6px; background: rgba(0,0,0,.6); color: #fff; font-size: 11px; font-weight: 500; }

    .vc-state { display: flex; height: 100%; flex-direction: column; align-items: center; justify-content: center; gap: 8px; text-align: center; color: #9ca3af; }
    .vc-state-failed { color: #f87171; }

    .vc-body { display: flex; flex: 1; flex-direction: column; gap: 12px; padding: 16px; }
    .vc-title { font-size: 14px; font-weight: 600; line-height: 1.35; color: #030712; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .dark .vc-title { color: #fff; }

    .vc-profile { display: flex; align-items: flex-end; justify-content: space-between; gap: 6px; padding-top: 2px; }
    .vc-profile-item { display: flex; flex: 1; flex-direction: column; align-items: center; gap: 4px; }
    .vc-profile-track { display: flex; align-items: flex-end; height: 38px; width: 100%; overflow: hidden; border-radius: 4px; background: #f3f4f6; }
    .dark .vc-profile-track { background: rgba(255,255,255,.1); }
    .vc-profile-fill { width: 100%; border-radius: 4px; }
    .vc-profile-label { font-size: 10px; font-weight: 500; color: #9ca3af; }

    .vc-meta { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .vc-cat { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; background: #eef2ff; color: #4338ca; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; }
    .dark .vc-cat { background: rgba(99,102,241,.2); color: #a5b4fc; }
    .vc-conf { font-size: 11px; font-weight: 500; color: #9ca3af; }

    .vc-reason { font-size: 12px; line-height: 1.5; color: #6b7280; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .dark .vc-reason { color: #9ca3af; }

    .vc-footer { margin-top: auto; display: flex; align-items: center; justify-content: space-between; padding-top: 12px; border-top: 1px solid #f3f4f6; }
    .dark .vc-footer { border-color: rgba(255,255,255,.1); }
    .vc-res { font-size: 11px; font-weight: 500; color: #9ca3af; }
    .vc-status-text { font-size: 11px; color: #9ca3af; }

    .vc-actions { display: flex; align-items: center; gap: 8px; }
    .vc-download { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 8px; background: rgb(var(--primary-600, 217 119 6)); color: #fff; font-size: 12px; font-weight: 600; text-decoration: none; box-shadow: 0 1px 2px rgba(0,0,0,.1); }
    .vc-download:hover { background: rgb(var(--primary-500, 245 158 11)); }

    .vc-upload { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border: 0; cursor: pointer; border-radius: 8px; background: #dc2626; color: #fff; font-size: 12px; font-weight: 600; box-shadow: 0 1px 2px rgba(0,0,0,.1); }
    .vc-upload:hover { background: #ef4444; }
    .vc-upload:disabled { opacity: .6; cursor: default; }

    .vc-empty { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 12px; padding: 64px 24px; text-align: center; border: 1px dashed #d1d5db; border-radius: 16px; }
    .dark .vc-empty { border-color: rgba(255,255,255,.15); }
    .vc-empty-icon { display: inline-flex; padding: 12px; border-radius: 999px; background: #f3f4f6; color: #9ca3af; }
    .dark .vc-empty-icon { background: rgba(255,255,255,.1); }
    .vc-empty-title { font-size: 14px; font-weight: 500; color: #374151; }
    .dark .vc-empty-title { color: #e5e7eb; }
    .vc-empty-sub { font-size: 12px; color: #9ca3af; }

    @keyframes vc-spin { to { transform: rotate(360deg); } }
    .vc-spin { animation: vc-spin 1s linear infinite; }
</style>

<div class="vc-wrap">
    @if ($clips->isNotEmpty())
        {{-- Summary header --}}
        <div class="vc-summary">
            <div>
                <p class="vc-summary-title">{{ $clips->count() }} <span>clips</span></p>
                <p class="vc-summary-sub">Ranked by AI viral score</p>
            </div>
            <div class="vc-stats">
                <div class="vc-stat">
                    <p class="vc-stat-num" style="color: {{ $scoreHex($avgScore) }}">{{ $avgScore }}</p>
                    <p class="vc-stat-label">Avg score</p>
                </div>
                <div class="vc-stat">
                    <p class="vc-stat-num">{{ Time::humanize($totalDuration) }}</p>
                    <p class="vc-stat-label">Total length</p>
                </div>
                <div class="vc-stat">
                    <p class="vc-stat-num">{{ $completed->count() }}/{{ $clips->count() }}</p>
                    <p class="vc-stat-label">Ready</p>
                </div>
            </div>
        </div>

        {{-- Clip grid --}}
        <div class="vc-grid">
            @foreach ($clips as $index => $clip)
                @php
                    $rank = $index + 1;
                    $isReady = $clip->status === ClipStatus::Completed && $clip->previewUrl();
                    $isFailed = $clip->status === ClipStatus::Failed;
                    $highlight = $clip->highlight;
                    $dimensions = $highlight ? [
                        ['Hook', 'H', $highlight->hook],
                        ['Curiosity', 'C', $highlight->curiosity],
                        ['Emotion', 'E', $highlight->emotion],
                        ['Education', 'Ed', $highlight->education],
                        ['Entertainment', 'F', $highlight->entertainment],
                        ['Shareability', 'S', $highlight->shareability],
                    ] : [];
                @endphp

                <div class="vc-card">
                    {{-- Media --}}
                    <div class="vc-media">
                        @if ($isReady)
                            <video controls preload="metadata" @if ($clip->thumbnailUrl()) poster="{{ $clip->thumbnailUrl() }}" @endif>
                                <source src="{{ $clip->previewUrl() }}" type="video/mp4" />
                            </video>
                        @elseif ($isFailed)
                            <div class="vc-state vc-state-failed">
                                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                                </svg>
                                <span style="font-size:12px">Generation failed</span>
                            </div>
                        @else
                            <div class="vc-state">
                                <svg class="vc-spin" width="30" height="30" viewBox="0 0 24 24" fill="none">
                                    <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" style="opacity:.25" />
                                    <path fill="currentColor" style="opacity:.75" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4z" />
                                </svg>
                                <span style="font-size:12px">{{ $clip->status->label() }}…</span>
                            </div>
                        @endif

                        <span class="vc-badge-rank">#{{ $rank }}</span>

                        <span class="vc-badge-score" style="background-color: {{ $scoreHex($clip->score) }}">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                                <path fill-rule="evenodd" d="M12.963 2.286a.75.75 0 0 0-1.071-.136 9.742 9.742 0 0 0-3.539 6.177A7.547 7.547 0 0 1 6.648 6.61a.75.75 0 0 0-1.152-.082A9 9 0 1 0 15.68 4.534a7.46 7.46 0 0 1-2.717-2.248ZM15.75 14.25a3.75 3.75 0 1 1-7.313-1.172c.628.465 1.35.81 2.133 1a5.99 5.99 0 0 1 1.925-3.547 3.75 3.75 0 0 1 3.255 3.719Z" clip-rule="evenodd" />
                            </svg>
                            {{ $clip->score }}
                        </span>

                        @if ($clip->duration)
                            <span class="vc-badge-dur">{{ Time::humanize($clip->duration) }}</span>
                        @endif
                    </div>

                    {{-- Body --}}
                    <div class="vc-body">
                        <h3 class="vc-title" title="{{ $clip->title }}">{{ $clip->title }}</h3>

                        @if ($highlight && ($highlight->category || $highlight->confidence))
                            <div class="vc-meta">
                                @if ($highlight->category)
                                    <span class="vc-cat">{{ $highlight->category }}</span>
                                @endif
                                @if ($highlight->confidence)
                                    <span class="vc-conf">Confidence {{ $highlight->confidence }}%</span>
                                @endif
                            </div>
                        @endif

                        @if ($dimensions !== [])
                            <div class="vc-profile">
                                @foreach ($dimensions as [$name, $short, $value])
                                    <div class="vc-profile-item" title="{{ $name }}: {{ $value }}/100">
                                        <div class="vc-profile-track">
                                            <div class="vc-profile-fill" style="height: {{ max(4, (int) $value) }}%; background-color: {{ $scoreHex((int) $value) }}"></div>
                                        </div>
                                        <span class="vc-profile-label">{{ $short }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if ($clip->reason)
                            <p class="vc-reason">{{ $clip->reason }}</p>
                        @endif

                        <div class="vc-footer">
                            <span class="vc-res">{{ $clip->resolution ?? '—' }}</span>
                            @if ($isReady && $clip->downloadUrl())
                                <div class="vc-actions">
                                    @if ($hasYoutubeChannel)
                                        <button type="button" class="vc-upload"
                                            wire:click="mountAction('uploadToYoutube', { clip: {{ $clip->id }} })"
                                            wire:loading.attr="disabled">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                                                <path d="M21.58 7.19c-.23-.86-.91-1.54-1.77-1.77C18.25 5 12 5 12 5s-6.25 0-7.81.42c-.86.23-1.54.91-1.77 1.77C2 8.75 2 12 2 12s0 3.25.42 4.81c.23.86.91 1.54 1.77 1.77C5.75 19 12 19 12 19s6.25 0 7.81-.42c.86-.23 1.54-.91 1.77-1.77C22 15.25 22 12 22 12s0-3.25-.42-4.81ZM10 15V9l5.2 3-5.2 3Z" />
                                            </svg>
                                            Upload
                                        </button>
                                    @endif
                                    <a href="{{ $clip->downloadUrl() }}" class="vc-download">
                                        <svg width="16" height="16" viewBox="0 0 20 20" fill="currentColor">
                                            <path d="M10.75 2.75a.75.75 0 0 0-1.5 0v8.614L6.295 8.235a.75.75 0 1 0-1.09 1.03l4.25 4.5a.75.75 0 0 0 1.09 0l4.25-4.5a.75.75 0 1 0-1.09-1.03l-2.955 3.129V2.75Z" />
                                            <path d="M3.5 12.75a.75.75 0 0 0-1.5 0v2.5A2.75 2.75 0 0 0 4.75 18h10.5A2.75 2.75 0 0 0 18 15.25v-2.5a.75.75 0 0 0-1.5 0v2.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-2.5Z" />
                                        </svg>
                                        Download
                                    </a>
                                </div>
                            @else
                                <span class="vc-status-text">{{ $clip->status->label() }}</span>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        {{-- Empty state --}}
        <div class="vc-empty">
            <span class="vc-empty-icon">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m15.75 10.5 4.72-4.72a.75.75 0 0 1 1.28.53v11.38a.75.75 0 0 1-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 0 0 2.25-2.25v-9a2.25 2.25 0 0 0-2.25-2.25h-9A2.25 2.25 0 0 0 2.25 7.5v9a2.25 2.25 0 0 0 2.25 2.25Z" />
                </svg>
            </span>
            <div>
                <p class="vc-empty-title">No clips yet</p>
                <p class="vc-empty-sub">Clips will appear here automatically once processing finishes.</p>
            </div>
        </div>
    @endif
</div>
