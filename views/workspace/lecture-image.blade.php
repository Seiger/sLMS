@php($preview = $controller->modalImageUrl((string) $value))
<div class="slms-workspace__lecture-image" x-data="{
    previewOpen: false,
    previewTimer: null,
    previewSource: '',
    previewStyle: '',
    queuePreview(event) {
        this.hidePreview();
        if (event.sourceCapabilities?.firesTouchEvents || !this.$refs.imageButton.querySelector('img')) return;
        this.previewTimer = window.setTimeout(() => this.showPreview(), 500);
    },
    showPreview() {
        const image = this.$refs.imageButton.querySelector('img');
        if (!image || !image.complete || !image.naturalWidth) return;
        const bounds = this.$refs.imageButton.getBoundingClientRect();
        const unit = bounds.width / 154.88;
        const ratio = image.naturalWidth / image.naturalHeight;
        const width = Math.min(480 * unit, window.innerWidth - 32, Math.min(360 * unit, window.innerHeight - 32) * ratio);
        const height = width / ratio;
        const left = Math.max(16, Math.min(bounds.right - width, window.innerWidth - width - 16));
        const top = Math.max(16, Math.min(bounds.top, window.innerHeight - height - 16));
        this.previewSource = image.currentSrc || image.src;
        this.previewStyle = 'left:' + left + 'px;top:' + top + 'px;width:' + width + 'px;height:' + height + 'px';
        this.previewOpen = true;
    },
    hidePreview() {
        window.clearTimeout(this.previewTimer);
        this.previewTimer = null;
        this.previewOpen = false;
    },
    destroy() { this.hidePreview(); }
}" x-on:keydown.escape.window="hidePreview()" x-on:resize.window="hidePreview()"
     x-on:scroll.window.capture="hidePreview()" x-on:pointerdown="hidePreview()">
    <input id="{{ $fieldId }}" type="hidden" value="{{ $value }}" wire:model.live="{{ $model }}">
    <button type="button" class="evo-ui-image-field__preview" x-ref="imageButton"
            aria-label="@lang('evo::global.action_browse'): {{ $label }}"
            x-on:mouseenter="queuePreview($event)" x-on:mouseleave="hidePreview()"
            x-on:focus="if ($event.target.matches(':focus-visible')) showPreview()" x-on:blur="hidePreview()"
            x-on:click.prevent="EvoUI.browseImageField(@js($fieldId))">
        @if($preview !== '')
            <img src="{{ $preview }}" alt="{{ $label }}" loading="lazy" decoding="async">
        @else
            <x-evo::icon name="photo-plus" />
        @endif
    </button>
    @if((string) $value !== '')
        <button type="button" class="slms-workspace__lecture-image-clear" title="@lang('sLMS::workspace.remove_image')"
                aria-label="@lang('sLMS::workspace.remove_image')" wire:click="$set('{{ $model }}', '')">
            <x-evo::icon name="x" />
        </button>
    @endif
    <div class="slms-workspace__image-zoom" data-slms-image-zoom x-bind:class="{ 'is-open': previewOpen }" x-cloak
         x-bind:style="previewStyle" aria-hidden="true">
        <img x-bind:src="previewSource || undefined" alt="">
    </div>
</div>
