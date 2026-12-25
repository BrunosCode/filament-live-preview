@php
    $config = [
        'key' => $getKey(),
        'draft' => $getDraftId(),
        'statePath' => $getFormStatePath(),
        'url' => $getWindowUrl(),
        'hasButton' => $hasButton(),
        'debounce' => (int) config('filament-live-preview.debounce', 500),
    ];
@endphp

<div
    wire:ignore
    x-data="{
        ...@js($config),
        channel: null,
        connected: false,
        opening: false,
        blocked: false,
        timer: null,
        unwatch: null,
        refresh: null,
        pushing: false,
        changed: false,
        init() {
            // The form behind a modal shows itself again when the modal is
            // closed, or when something else on the page was saved.
            this.refresh = () => this.hasButton && this.connected && this.push()
            window.addEventListener('refresh-live-preview', this.refresh)

            this.channel = new BroadcastChannel('filament-live-preview')
            this.channel.onmessage = ({ data }) => {
                if (data.type === 'bye') {
                    this.connected = false
                }

                if (data.type === 'ready') {
                    this.connected = true

                    if (data.to === this.draft) {
                        this.push()
                    }
                }
            }

            this.unwatch = Alpine.watch(
                () => JSON.stringify(this.statePath ? $wire.$get(this.statePath) : null),
                () => this.schedule(),
            )

            this.channel.postMessage({ type: 'ping', from: this.draft })
        },
        destroy() {
            clearTimeout(this.timer)
            this.unwatch?.()
            this.channel?.postMessage({ type: 'closed', draft: this.draft })
            this.channel?.close()
            this.channel = null
            window.removeEventListener('refresh-live-preview', this.refresh)
            window.dispatchEvent(new CustomEvent('refresh-live-preview'))
        },
        open() {
            this.blocked = window.open(this.url, 'filament-live-preview', 'popup,width=1280,height=900') === null
        },
        schedule() {
            clearTimeout(this.timer)
            this.timer = setTimeout(() => this.connected && this.push(), this.debounce)
        },
        async push() {
            if (this.pushing) {
                this.changed = true

                return
            }

            this.pushing = true

            try {
                await $wire.callSchemaComponentMethod(this.key, 'pushPreviewDraft')
                this.channel?.postMessage({ type: 'show', draft: this.draft })
            } finally {
                this.pushing = false
            }

            if (this.changed) {
                this.changed = false
                this.push()
            }
        },
    }"
>
    @if ($hasButton())
        <x-filament::button color="gray" icon="heroicon-m-arrow-top-right-on-square" x-on:click="open()">
            {{ __('filament-live-preview::preview.open') }}
        </x-filament::button>

        <p x-cloak x-show="blocked" role="alert" class="fi-fo-field-wrp-error-message">
            {{ __('filament-live-preview::preview.blocked') }}
        </p>
    @endif
</div>
