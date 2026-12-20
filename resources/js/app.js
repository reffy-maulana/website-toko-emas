document.addEventListener('alpine:init', () => {
    window.Alpine.data('salesTrendChart', (labels, revenues) => ({
        chart: null,
        observer: null,

        themeColors() {
            const isDark = document.documentElement.classList.contains('dark');

            return {
                bar: isDark ? '#ea7832' : '#c95816',
                tick: isDark ? '#b5bac6' : '#575551',
                grid: isDark ? '#2e333d' : '#eceae6',
            };
        },

        applyTheme() {
            if (!this.chart) return;
            const colors = this.themeColors();
            this.chart.data.datasets[0].backgroundColor = colors.bar;
            this.chart.options.scales.x.ticks.color = colors.tick;
            this.chart.options.scales.y.ticks.color = colors.tick;
            this.chart.options.scales.y.grid.color = colors.grid;
            this.chart.update('none');
        },

        async init() {
            const { default: Chart } = await import('chart.js/auto');
            if (!this.$refs.canvas?.isConnected) return;

            const colors = this.themeColors();

            this.chart = new Chart(this.$refs.canvas, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                        data: revenues,
                        backgroundColor: colors.bar,
                        borderRadius: 6,
                        maxBarThickness: 34,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (context) => `Rp${new Intl.NumberFormat('id-ID').format(context.parsed.y)}`,
                            },
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { color: colors.tick },
                        },
                        y: {
                            beginAtZero: true,
                            grid: { color: colors.grid },
                            ticks: {
                                color: colors.tick,
                                callback: (value) => `Rp${new Intl.NumberFormat('id-ID', { notation: 'compact' }).format(value)}`,
                            },
                        },
                    },
                },
            });

            this.observer = new MutationObserver(() => this.applyTheme());
            this.observer.observe(document.documentElement, {
                attributes: true,
                attributeFilter: ['class'],
            });
        },

        destroy() {
            this.observer?.disconnect();
            this.chart?.destroy();
        },
    }));

    window.Alpine.data('rupiahInput', (initialRaw, onCommit) => ({
        display: '',

        init() {
            this.display = this.formatDigits(initialRaw);
        },

        formatDigits(value) {
            const digits = String(value ?? '').replace(/\D+/g, '');
            if (digits === '') return '';

            return new Intl.NumberFormat('id-ID').format(Number(digits));
        },

        rawDigits() {
            const digits = String(this.display ?? '').replace(/\D+/g, '');

            return digits === '' ? '0' : digits;
        },

        handleInput(event) {
            const digits = String(event.target.value ?? '').replace(/\D+/g, '');
            this.display = digits === '' ? '' : new Intl.NumberFormat('id-ID').format(Number(digits));
            event.target.value = this.display;
        },

        commit() {
            const raw = this.rawDigits();
            this.display = this.formatDigits(raw);
            if (typeof onCommit === 'function') {
                onCommit(raw);
            }
        },
    }));

    window.Alpine.data('goldPriceHistoryChart', (labels, datasets) => ({
        chart: null,
        observer: null,

        palette(isDark) {
            return isDark
                ? ['#ea7832', '#60a5fa', '#34d399', '#fbbf24', '#c084fc']
                : ['#c95816', '#2563eb', '#059669', '#b45309', '#7c3aed'];
        },

        themeColors() {
            const isDark = document.documentElement.classList.contains('dark');

            return {
                isDark,
                tick: isDark ? '#b5bac6' : '#575551',
                grid: isDark ? '#2e333d' : '#eceae6',
                legend: isDark ? '#d4d8e0' : '#3d3b38',
            };
        },

        applyTheme() {
            if (!this.chart) return;
            const colors = this.themeColors();
            const palette = this.palette(colors.isDark);
            this.chart.data.datasets.forEach((ds, index) => {
                const stroke = palette[index % palette.length];
                ds.borderColor = stroke;
                ds.backgroundColor = stroke;
            });
            this.chart.options.plugins.legend.labels.color = colors.legend;
            this.chart.options.scales.x.ticks.color = colors.tick;
            this.chart.options.scales.y.ticks.color = colors.tick;
            this.chart.options.scales.y.grid.color = colors.grid;
            this.chart.update('none');
        },

        async init() {
            if (!labels?.length || !datasets?.length) return;
            const { default: Chart } = await import('chart.js/auto');
            if (!this.$refs.canvas?.isConnected) return;

            const colors = this.themeColors();
            const palette = this.palette(colors.isDark);

            this.chart = new Chart(this.$refs.canvas, {
                type: 'line',
                data: {
                    labels,
                    datasets: datasets.map((ds, index) => {
                        const stroke = palette[index % palette.length];

                        return {
                            label: ds.label,
                            data: ds.data,
                            borderColor: stroke,
                            backgroundColor: stroke,
                            borderWidth: 2,
                            pointRadius: 3.5,
                            pointHoverRadius: 5.5,
                            spanGaps: true,
                            tension: 0.25,
                            fill: false,
                        };
                    }),
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: {
                            display: datasets.length > 1,
                            position: 'bottom',
                            labels: { color: colors.legend, boxWidth: 12, usePointStyle: true },
                        },
                        tooltip: {
                            callbacks: {
                                label: (context) => {
                                    if (context.parsed.y === null) return null;

                                    return `${context.dataset.label}: Rp${new Intl.NumberFormat('id-ID').format(context.parsed.y)}/g`;
                                },
                            },
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { color: colors.tick, maxRotation: 0, autoSkip: true },
                        },
                        y: {
                            beginAtZero: false,
                            grid: { color: colors.grid },
                            ticks: {
                                color: colors.tick,
                                callback: (value) => `Rp${new Intl.NumberFormat('id-ID', { notation: 'compact' }).format(value)}`,
                            },
                        },
                    },
                },
            });

            this.observer = new MutationObserver(() => this.applyTheme());
            this.observer.observe(document.documentElement, {
                attributes: true,
                attributeFilter: ['class'],
            });
        },

        destroy() {
            this.observer?.disconnect();
            this.chart?.destroy();
        },
    }));

    window.Alpine.data('qrScanner', () => ({
        scanner: null,
        starting: false,
        processing: false,
        isOpen: false,
        errorMessage: '',
        session: 0,

        init() {
            this.$wire.$watch('showQrScanner', (isOpen) => {
                this.isOpen = isOpen;
                if (isOpen) {
                    void this.start();
                } else {
                    void this.stop();
                }
            });
        },

        async start() {
            if (!this.isOpen || this.scanner || this.starting) return;

            const session = ++this.session;
            const isCurrent = () => this.isOpen && this.session === session;

            if (!navigator.mediaDevices?.getUserMedia) {
                this.errorMessage = 'Browser ini tidak mendukung akses kamera.';
                return;
            }

            this.starting = true;
            this.errorMessage = '';

            try {
                await new Promise((resolve) => window.setTimeout(resolve, 120));
                if (!isCurrent()) return;

                const { Html5Qrcode } = await import('html5-qrcode');
                if (!isCurrent()) return;

                const scanner = new Html5Qrcode(this.$refs.reader.id, { verbose: false });
                this.scanner = scanner;

                await scanner.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: { width: 220, height: 220 }, aspectRatio: 1 },
                    (decodedText) => void this.handleResult(decodedText, session),
                    () => {},
                );
                if (!isCurrent()) {
                    await this.dispose(scanner);
                }
            } catch {
                if (isCurrent()) {
                    this.errorMessage = 'Kamera tidak dapat dibuka. Periksa izin kamera dan gunakan koneksi HTTPS.';
                }
                await this.stop();
            } finally {
                if (this.session === session) this.starting = false;
            }
        },

        async handleResult(decodedText, session) {
            if (this.processing || !this.isOpen || this.session !== session) return;

            this.processing = true;
            await this.stop();

            try {
                await this.$wire.$set('identifier', decodedText);
                await this.$wire.$call('addByIdentifier');
                await this.$wire.$call('closeQrScanner');
            } catch {
                this.errorMessage = 'Kode QR tidak dapat diproses. Coba pindai kembali.';
            } finally {
                this.processing = false;
            }
        },

        async stop() {
            this.session++;
            this.starting = false;
            const scanner = this.scanner;
            this.scanner = null;

            if (!scanner) return;

            await this.dispose(scanner);
        },

        async dispose(scanner) {
            try {
                await scanner.stop();
            } catch {
                // The camera can already be stopped while the modal is closing.
            }

            try {
                scanner.clear();
            } catch {
                // The scanner DOM can already be removed during Livewire navigation.
            }
        },

        destroy() {
            this.isOpen = false;
            void this.stop();
        },
    }));
});
