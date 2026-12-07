document.addEventListener('alpine:init', () => {
    window.Alpine.data('salesTrendChart', (labels, revenues) => ({
        chart: null,

        async init() {
            const { default: Chart } = await import('chart.js/auto');
            if (!this.$refs.canvas?.isConnected) return;

            this.chart = new Chart(this.$refs.canvas, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                        data: revenues,
                        backgroundColor: '#b08a45',
                        borderRadius: 5,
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
                        x: { grid: { display: false } },
                        y: {
                            beginAtZero: true,
                            ticks: { callback: (value) => `Rp${new Intl.NumberFormat('id-ID', { notation: 'compact' }).format(value)}` },
                        },
                    },
                },
            });
        },

        destroy() {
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
