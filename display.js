document.addEventListener('DOMContentLoaded', function () {
    updateClock();
    window.setInterval(updateClock, 1000);
    setupAnnouncementSound();
    loadSettings();
    syncQueue();
    window.setInterval(syncQueue, 3000);
    window.setInterval(loadSettings, 15000);
});

let slideshowTimer = null;
let currentSlide = 0;
let settingsSignature = '';
let lastSpokenCallEventId = null;
let announcementSoundEnabled = false;
let displaySyncInProgress = false;
const pendingAnnouncements = [];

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
    const response = await fetch(`api.php?action=${encodeURIComponent(action)}`, {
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
    document.querySelectorAll('.queue-item').forEach((item, index) => {
        item.textContent = state.queueList[index] || '-';
    });
}

async function syncQueue() {
    if (displaySyncInProgress) return;
    displaySyncInProgress = true;
    const status = document.getElementById('queue-sync-status');
    try {
        const state = await request('state');
        renderQueue(state);
        status.textContent = 'Sinkronisasi antrean aktif';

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

function setupAnnouncementSound() {
    const button = document.getElementById('enable-announcement-sound');
    button.addEventListener('click', function () {
        if (!('speechSynthesis' in window)) {
            document.getElementById('queue-sync-status').textContent = 'Browser ini tidak mendukung suara panggilan.';
            return;
        }
        announcementSoundEnabled = true;
        button.classList.add('hidden');
        if (pendingAnnouncements.length) {
            pendingAnnouncements.splice(0).forEach(speakQueueNumber);
        } else {
            speakText('Suara pemanggilan aktif.');
        }
    });
}

function announceQueue(number) {
    if (!announcementSoundEnabled) {
        pendingAnnouncements.push(number);
        document.getElementById('queue-sync-status').textContent = 'Tekan Aktifkan Suara agar panggilan terdengar.';
        return;
    }
    speakQueueNumber(number);
}

function speakQueueNumber(number) {
    const digits = ['nol', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan'];
    const spokenNumber = String(number).split('').map(digit => digits[Number(digit)] || digit).join(' ');
    speakText(`Panggilan nomor antrian ${spokenNumber}. Silakan menuju ke tempat pelayanan.`);
}

function speakText(text) {
    const speech = new SpeechSynthesisUtterance(text);
    speech.lang = 'id-ID';
    speech.rate = 1;
    window.speechSynthesis.speak(speech);
}
