document.addEventListener('DOMContentLoaded', function () {
    updatePatientClock();
    window.setInterval(updatePatientClock, 1000);
    loadPatientSettings();
    document.getElementById('take-number-btn').addEventListener('click', takeNumber);
    document.getElementById('close-result-btn').addEventListener('click', closeResult);
    document.getElementById('print-ticket-btn').addEventListener('click', printTicket);
});

let currentTicketNumber = '';

function updatePatientClock() {
    const now = new Date();
    document.getElementById('pasien-current-time').textContent =
        now.toLocaleTimeString('id-ID', { hour12: false });
    document.getElementById('pasien-current-date').textContent =
        now.toLocaleDateString('id-ID', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric'
        });
}

async function loadPatientSettings() {
    try {
        const response = await fetch('/api/settings', {
            headers: { Accept: 'application/json' },
            cache: 'no-store'
        });
        const settings = await response.json();
        if (!response.ok) throw new Error(settings.error || 'Pengaturan gagal dimuat.');
        document.getElementById('pasien-instansi-nama').textContent = settings.instansiNama;
        document.getElementById('pasien-logo').src = settings.logoPath || 'assets/logo.png';
    } catch (error) {
        document.getElementById('take-number-error').textContent = error.message;
    }
}

async function takeNumber() {
    const button = document.getElementById('take-number-btn');
    const error = document.getElementById('take-number-error');
    button.disabled = true;
    error.textContent = '';

    try {
        const response = await fetch('/api/ticket', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.error || 'Nomor antrean gagal dibuat.');

        currentTicketNumber = result.ticketNumber;
        document.getElementById('result-number').textContent = currentTicketNumber;
        document.getElementById('queue-result').classList.remove('hidden');
        speakPatientMessage(`Anda mendapatkan nomor antrian ${currentTicketNumber}. Terima kasih.`);
    } catch (requestError) {
        error.textContent = requestError.message;
    } finally {
        button.disabled = false;
    }
}

function closeResult() {
    document.getElementById('queue-result').classList.add('hidden');
}

function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, character => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    })[character]);
}

function printTicket() {
    if (!currentTicketNumber) return;
    const printWindow = window.open('', '_blank', 'width=420,height=320');
    if (!printWindow) {
        document.getElementById('take-number-error').textContent =
            'Jendela cetak diblokir browser. Izinkan pop-up untuk halaman ini.';
        return;
    }

    const institution = escapeHtml(document.getElementById('pasien-instansi-nama').textContent);
    const ticket = escapeHtml(currentTicketNumber);
    const date = new Date().toLocaleDateString('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric'
    });
    const time = new Date().toLocaleTimeString('id-ID');

    printWindow.document.write(`<!doctype html>
        <html lang="id">
        <head>
            <meta charset="utf-8">
            <title>Tiket Antrian</title>
            <style>
                @page { size: 80mm 40mm; margin: 0; }
                * { box-sizing: border-box; }
                html, body { width: 80mm; margin: 0; padding: 0; }
                body { font: 12px/1.2 Arial, sans-serif; text-align: center; }
                .ticket { width: 72mm; margin: 0 auto; padding: 3mm; border: 1px solid #000; overflow-wrap: anywhere; }
                .number { margin: 2mm 0; font-size: 38px; font-weight: 700; }
                .info { margin-top: 2mm; font-size: 10px; }
            </style>
        </head>
        <body>
            <main class="ticket">
                <div>${institution}</div>
                <div>NOMOR ANTRIAN</div>
                <div class="number">${ticket}</div>
                <div class="info">${escapeHtml(date)}<br>${escapeHtml(time)}</div>
            </main>
            <script>
                window.onload = function () {
                    window.print();
                    window.onafterprint = function () { window.close(); };
                };
            <\/script>
        </body>
        </html>`);
    printWindow.document.close();
}

function speakPatientMessage(text) {
    if (!('speechSynthesis' in window)) return;
    const speech = new SpeechSynthesisUtterance(text);
    speech.lang = 'id-ID';
    window.speechSynthesis.speak(speech);
}
