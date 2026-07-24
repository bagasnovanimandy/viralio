<div class="mx-auto aspect-[9/16] w-full max-w-xs overflow-hidden rounded-lg bg-black">
    <video
        controls
        autoplay
        preload="metadata"
        class="h-full w-full object-contain"
        @if ($clip->thumbnailUrl()) poster="{{ $clip->thumbnailUrl() }}" @endif
    >
        <source src="{{ $clip->previewUrl() }}" type="video/mp4" />
    </video>
</div>
