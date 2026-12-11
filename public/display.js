document.addEventListener('DOMContentLoaded', function () {
    updateClock();
    window.setInterval(updateClock, 1000);
    loadSettings();
    syncQueue();
    window.setInterval(syncQueue, 1000);
    window.setInterval(loadSettings, 15000);
});

let slideshowTimer = null;
let currentSlide = 0;
let settingsSignature = '';
let lastSpokenCallEventId = null;
let announcementSoundEnabled = 'speechSynthesis' in window && 'SpeechSynthesisUtterance' in window;
let announcementFailure = '';
let displaySyncInProgress = false;

function updateClock() {
    const now = new Date();
    const time = document.getElementById('current-time');
    const date = document.getElementById('current-date');
    if (!time || !date) return;

    time.textContent = now.toLocaleTimeString('id-ID', { hour12: false });
    date.textContent = now.toLocaleDateString('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric'
    });
}

async function request(action) {
    const response = await fetch(`/api/${encodeURIComponent(action)}`, {
        headers: { Accept: 'application/json' },
        cache: 'no-store'
    });
    const result = await response.json();
    if (!response.ok) throw new Error(result.error || 'Permintaan gagal.');
    return result;
}

async function loadSettings() {
    try {
        const settings = await request('settings');
        const signature = JSON.stringify(settings);
        document.getElementById('instansi-nama').textContent = settings.instansiNama;
        document.getElementById('running-text').textContent = settings.runningText;
        document.getElementById('display-logo').src = settings.logoPath || 'assets/logo.png';
        if (signature !== settingsSignature) {
            settingsSignature = signature;
            renderSlideshow(settings.slides);
        }
    } catch (error) {
        document.getElementById('queue-sync-status').textContent = `Pengaturan gagal dimuat: ${error.message}`;
    }
}

function renderSlideshow(slides) {
    const container = document.getElementById('slideshow');
    const dotsContainer = document.getElementById('dots-container');
    const slideList = Array.isArray(slides) ? slides.filter(slide => slide && slide.src) : [];
    window.clearInterval(slideshowTimer);
    container.replaceChildren();
    dotsContainer.replaceChildren();
    currentSlide = 0;

    slideList.forEach((slide, index) => {
        const image = document.createElement('img');
        image.src = slide.src;
        image.alt = `Slide ${index + 1}`;
        image.className = index === 0 ? 'slide active' : 'slide';
        container.appendChild(image);

        const dot = document.createElement('button');
        dot.type = 'button';
        dot.className = index === 0 ? 'dot active' : 'dot';
        dot.setAttribute('aria-label', `Tampilkan slide ${index + 1}`);
        dot.addEventListener('click', () => showSlide(index));
        dotsContainer.appendChild(dot);
    });

    if (slideList.length > 1) {
        slideshowTimer = window.setInterval(() => {
            showSlide((currentSlide + 1) % slideList.length);
        }, 5000);
    }
}

function showSlide(index) {
    const slides = document.querySelectorAll('#slideshow .slide');
    const dots = document.querySelectorAll('#dots-container .dot');
    if (!slides.length) return;
    currentSlide = index;
    slides.forEach((slide, position) => slide.classList.toggle('active', position === index));
    dots.forEach((dot, position) => dot.classList.toggle('active', position === index));
}

function renderQueue(state) {
    document.getElementById('current-queue-number').textContent = state.currentQueue;
    document.getElementById('queue-note').textContent = state.queueNote;
    const queueList = Array.isArray(state.queueList) ? state.queueList : [];
    const queueListSection = document.getElementById('queue-list');
    queueListSection.hidden = queueList.length === 0;
    document.querySelectorAll('.queue-item').forEach((item, index) => {
        const number = queueList[index] || '';
        item.textContent = number;
        item.hidden = !number;
    });
}

async function syncQueue() {
    if (displaySyncInProgress) return;
    displaySyncInProgress = true;
    const status = document.getElementById('queue-sync-status');
    try {
        const state = await request('state');
        renderQueue(state);
        status.textContent = announcementFailure
            || (announcementSoundEnabled
                ? 'Sinkronisasi antrean aktif'
                : 'Browser ini tidak mendukung suara panggilan.');

        if (lastSpokenCallEventId === null) {
            lastSpokenCallEventId = state.callEventId;
        } else if (state.callEventId > lastSpokenCallEventId) {
            state.callEvents
                .filter(event => event.id > lastSpokenCallEventId)
                .forEach(event => announceQueue(event.number));
            lastSpokenCallEventId = state.callEventId;
        }
    } catch (error) {
        status.textContent = `Sinkronisasi gagal: ${error.message}`;
    } finally {
        displaySyncInProgress = false;
    }
}

function announceQueue(number) {
    if (!announcementSoundEnabled) {
        document.getElementById('queue-sync-status').textContent = 'Browser ini tidak mendukung suara panggilan.';
        return;
    }
    speakQueueNumber(number);
}

function speakQueueNumber(number) {
    const spokenNumber = numberToIndonesian(number);
    speakText(`Panggilan nomor antrian ${spokenNumber}. Silakan menuju ke tempat pendaftaran.`);
}

function numberToIndonesian(number) {
    const numericText = String(number).replace(/\D/g, '');
    if (!numericText) return String(number);

    const value = Number(numericText);
    if (!Number.isSafeInteger(value) || value < 0) return String(number);
    if (value === 0) return 'nol';

    const belowTen = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan'];
    const belowTwenty = ['sepuluh', 'sebelas', 'dua belas', 'tiga belas', 'empat belas', 'lima belas',
        'enam belas', 'tujuh belas', 'delapan belas', 'sembilan belas'];

    function underOneThousand(input) {
        if (input < 10) return belowTen[input];
        if (input < 20) return belowTwenty[input - 10];
        if (input < 100) {
            const tens = belowTen[Math.floor(input / 10)];
            const remainder = input % 10;
            return `${tens} puluh${remainder ? ` ${belowTen[remainder]}` : ''}`;
        }

        const hundreds = Math.floor(input / 100);
        const remainder = input % 100;
        const hundredText = hundreds === 1 ? 'seratus' : `${belowTen[hundreds]} ratus`;
        return `${hundredText}${remainder ? ` ${underOneThousand(remainder)}` : ''}`;
    }

    if (value < 1000) return underOneThousand(value);

    const scales = [
        { value: 1000000000, name: 'miliar' },
        { value: 1000000, name: 'juta' },
        { value: 1000, name: 'ribu' }
    ];

    for (const scale of scales) {
        if (value >= scale.value) {
            const scaleCount = Math.floor(value / scale.value);
            const prefix = scale.value === 1000 && scaleCount === 1
                ? 'se'
                : underOneThousand(scaleCount);
            const remainder = value % scale.value;
            return `${prefix}${scale.name}${remainder ? ` ${numberToIndonesian(remainder)}` : ''}`;
        }
    }

    return underOneThousand(value);
}

function speakText(text) {
    const speech = new SpeechSynthesisUtterance(text);
    speech.lang = 'id-ID';
    speech.rate = 1;
    speech.onstart = () => {
        announcementFailure = '';
    };
    speech.onerror = event => {
        announcementFailure = event.error === 'not-allowed'
            ? 'Browser memblokir suara otomatis. Izinkan suara untuk halaman ini.'
            : `Suara panggilan gagal: ${event.error}.`;
        document.getElementById('queue-sync-status').textContent = announcementFailure;
    };
    window.speechSynthesis.speak(speech);
}
