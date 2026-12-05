'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const ticketQr = document.getElementById('ticket-qr');
    document.querySelector('[data-open-ticket-qr]')?.addEventListener('click', () => ticketQr.showModal());
    const rupiah = new Intl.NumberFormat('id-ID', {
        style: 'currency', currency: 'IDR', maximumFractionDigits: 0,
    });

    document.querySelectorAll('[data-checkout]').forEach((form) => {
        const quantity = form.querySelector('[data-quantity]');
        const participants = form.querySelector('[data-participants]');
        const template = participants.firstElementChild;
        const cached = new Map();
        const price = Number(form.dataset.price);
        const fee = Number(form.dataset.fee);

        const update = () => {
            const count = Number(quantity.value);
            while (participants.children.length > count) {
                const entry = participants.lastElementChild;
                cached.set(participants.children.length, entry);
                entry.remove();
            }
            while (participants.children.length < count) {
                const position = participants.children.length + 1;
                const entry = cached.get(position) || template.cloneNode(true);
                if (!cached.has(position)) {
                    entry.querySelector('legend').textContent = 'Peserta ' + position;
                    entry.querySelectorAll('input').forEach((input) => {
                        input.value = '';
                        input.removeAttribute('autocomplete');
                    });
                }
                participants.append(entry);
                cached.delete(position);
            }
            form.querySelector('[data-subtotal]').textContent = rupiah.format(price * count);
            form.querySelector('[data-total]').textContent = rupiah.format(price * count + fee);
        };
        quantity.addEventListener('change', update);
        update();
    });

    document.querySelectorAll('[data-deadline]').forEach((label) => {
        const deadline = Number(label.dataset.deadline);
        const serverTime = Number(label.dataset.serverTime) || Math.floor(Date.now() / 1000);
        const startedAt = performance.now();
        let timer;
        const update = () => {
            const remaining = Math.max(0, deadline - serverTime - Math.floor((performance.now() - startedAt) / 1000));
            const minutes = String(Math.floor(remaining / 60)).padStart(2, '0');
            const seconds = String(remaining % 60).padStart(2, '0');
            label.textContent = remaining ? minutes + ':' + seconds + ' tersisa' : 'Batas waktu habis';
            if (!remaining) {
                clearInterval(timer);
                window.location.reload();
            }
        };
        timer = window.setInterval(update, 1000);
        update();
    });

    document.querySelectorAll('[data-password]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = button.parentElement.querySelector('input');
            const visible = input.type === 'password';
            input.type = visible ? 'text' : 'password';
            button.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            button.firstElementChild.className = visible ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    });

    document.querySelectorAll('[data-demo-account]').forEach((button) => {
        button.addEventListener('click', () => {
            const form = document.querySelector('.stack-form');
            form.elements.email.value = button.dataset.demoAccount + '@tiketin.test';
            form.elements.password.value = 'TiketinDemo!26';
            form.querySelector('[type="submit"]').focus();
        });
    });

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });

    document.querySelectorAll('[data-reveal]').forEach((link) => {
        link.addEventListener('click', () => {
            const details = document.getElementById(link.dataset.reveal);
            if (details) details.open = true;
        });
    });

    const sidebar = document.querySelector('[data-sidebar]');
    if (sidebar) {
        sidebar.addEventListener('click', () => {
            const open = document.getElementById('panel-nav').classList.toggle('is-open');
            sidebar.setAttribute('aria-expanded', String(open));
        });
    }

    if (window.DataTable) {
        document.querySelectorAll('[data-datatable]').forEach((table) => {
            new window.DataTable(table, {
                order: [],
                pageLength: 10,
                language: {
                    search: 'Cari:', lengthMenu: 'Tampilkan _MENU_ baris',
                    info: '_START_–_END_ dari _TOTAL_ hasil', infoEmpty: 'Belum ada hasil',
                    zeroRecords: 'Data tidak ditemukan', emptyTable: 'Belum ada data',
                    infoFiltered: '(dari _MAX_ baris)', paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' },
                },
            });
        });
    }

    const chart = document.querySelector('[data-sales-chart]');
    if (chart && window.Chart) {
        new window.Chart(chart, {
            type: 'line',
            data: {
                labels: JSON.parse(chart.dataset.labels),
                datasets: [{
                    label: 'Pendapatan', data: JSON.parse(chart.dataset.values),
                    borderColor: '#2563eb', backgroundColor: '#2563eb18', borderWidth: 2,
                    pointRadius: 3, pointHoverRadius: 5, pointBackgroundColor: '#2563eb', tension: 0.3, fill: 'origin',
                }],
            },
            options: {
                maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: {
                    callbacks: { label: ({ raw }) => rupiah.format(raw) },
                } },
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#56657b' } },
                    y: { beginAtZero: true, grid: { color: '#e4ecf6' }, min: 0, suggestedMax: 50000,
                        ticks: { callback: (value) => value ? 'Rp' + new Intl.NumberFormat('id-ID', { notation: 'compact' }).format(value) : 'Rp0',
                            color: '#56657b', maxTicksLimit: 5 } },
                },
            },
        });
    }

    const cameraButton = document.querySelector('[data-camera-toggle]');
    if (cameraButton) {
        const status = document.querySelector('[data-camera-status]');
        const idle = document.querySelector('[data-camera-idle]');
        const form = document.querySelector('[data-scan-form]');
        const readerElement = document.getElementById('camera-reader');
        let reader;
        let active = false;
        let submitted = false;

        const stop = async () => {
            const stream = readerElement.querySelector('video')?.srcObject;
            try {
                if (active && reader?.isScanning) await reader.stop();
            } catch {
                // A stream can stop before the reader finishes removing its canvas.
            } finally {
                stream?.getTracks().forEach(track => track.stop());
                reader = null;
                active = false;
                readerElement.replaceChildren();
                idle.hidden = false;
                cameraButton.textContent = 'Aktifkan kamera';
            }
        };

        cameraButton.addEventListener('click', async () => {
            if (!window.Html5Qrcode || !navigator.mediaDevices?.getUserMedia) {
                status.textContent = 'Kamera memerlukan localhost atau HTTPS. Anda dapat memasukkan kode tiket.';
                return;
            }
            cameraButton.disabled = true;
            try {
                if (active) {
                    await stop();
                    status.textContent = '';
                    return;
                }
                const scanner = new window.Html5Qrcode('camera-reader', {
                    formatsToSupport: [window.Html5QrcodeSupportedFormats.QR_CODE],
                });
                reader = scanner;
                await scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: { width: 160, height: 160 } }, (value) => {
                    if (reader !== scanner || submitted) return;
                    if (!/^(?:TIKETIN:1:)?[a-f0-9]{64}$/i.test(value.trim())) {
                        status.textContent = 'QR ini bukan kode tiket Tiketin.';
                        return;
                    }
                    submitted = true;
                    form.elements.token.value = value.trim();
                    form.requestSubmit();
                }, () => {});
                active = true;
                idle.hidden = true;
                cameraButton.textContent = 'Matikan kamera';
                status.textContent = 'Kamera menyala.';
            } catch (error) {
                await stop();
                status.textContent = 'Kamera tidak dapat dibuka. Periksa izin kamera atau masukkan kode tiket.';
            } finally {
                cameraButton.disabled = false;
            }
        });
    }
});
