<div
    x-data="{
        dateText: '',
        timeText: '',
        timer: null,
        update() {
            const now = new Date();
            this.dateText = new Intl.DateTimeFormat('id-ID', {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric',
                timeZone: 'Asia/Jakarta',
            }).format(now);
            this.timeText = new Intl.DateTimeFormat('id-ID', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false,
                timeZone: 'Asia/Jakarta',
            }).format(now).replaceAll('.', ':') + ' WIB';
        },
        init() {
            this.update();
            this.timer = window.setInterval(() => this.update(), 1000);
        },
        destroy() {
            if (this.timer !== null) {
                window.clearInterval(this.timer);
            }
        },
    }"
    {{ $attributes->merge(['class' => 'inline-flex flex-wrap items-center gap-x-2.5 gap-y-1 rounded-lg border border-zinc-200 bg-zinc-50 px-4 py-2 text-sm text-zinc-700 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200']) }}
    aria-live="off"
>
    <span class="font-medium text-zinc-900 dark:text-zinc-50" x-text="dateText"></span>
    <span class="text-zinc-300 dark:text-zinc-600" aria-hidden="true">|</span>
    <span class="font-semibold tabular-nums text-orange-700 dark:text-orange-400" x-text="timeText"></span>
</div>
