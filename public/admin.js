let adminNoticeTimeout;

document.addEventListener('DOMContentLoaded', function () {
    updateAdminClock();
    window.setInterval(updateAdminClock, 1000);

    const loginForm = document.getElementById('login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', login);
        return;
    }

    initializeAdmin();
});

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]').content;
}

async function api(action, options = {}) {
    const headers = { Accept: 'application/json', 'X-CSRF-Token': csrfToken() };
    const request = { method: options.method || 'GET', headers, cache: 'no-store' };
    if (options.body instanceof FormData) {
        request.body = options.body;
    } else if (options.body !== undefined) {
        headers['Content-Type'] = 'application/json';
        request.body = JSON.stringify(options.body);
    }

    const response = await fetch(`/api/${encodeURIComponent(action)}`, request);
    const result = await response.json();
    if (!response.ok) throw new Error(result.error || 'Permintaan gagal.');
    return result;
}

async function login(event) {
    event.preventDefault();
    const error = document.getElementById('login-error');
    error.textContent = '';
    try {
        const result = await api('login', {
            method: 'POST',
            body: { password: document.getElementById('password').value }
        });
        document.querySelector('meta[name="csrf-token"]').content = result.csrfToken;
        window.location.reload();
    } catch (requestError) {
        error.textContent = requestError.message;
    }
}

function updateAdminClock() {
    const time = document.getElementById('admin-current-time');
    const date = document.getElementById('admin-current-date');
    if (!time || !date) return;
    const now = new Date();
    time.textContent = now.toLocaleTimeString('id-ID', { hour12: false });
    date.textContent = now.toLocaleDateString('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric'
    });
}

function showAdminNotice(message, isError = false) {
    const notice = document.getElementById('admin-notice');
    notice.textContent = message;
    notice.className = `admin-toast ${isError ? 'error' : 'success'}`;
    notice.setAttribute('role', isError ? 'alert' : 'status');
    notice.setAttribute('aria-live', isError ? 'assertive' : 'polite');
    notice.hidden = false;
    window.clearTimeout(adminNoticeTimeout);
    adminNoticeTimeout = window.setTimeout(() => {
        notice.hidden = true;
    }, isError ? 6000 : 4000);
}

async function initializeAdmin() {
    document.querySelectorAll('.sidebar-btn').forEach(button => {
        button.addEventListener('click', () => {
            document.querySelectorAll('.sidebar-btn').forEach(item => item.classList.remove('active'));
            document.querySelectorAll('.admin-section').forEach(item => item.classList.remove('active'));
            button.classList.add('active');
            document.getElementById(button.dataset.target).classList.add('active');
        });
    });

    document.getElementById('logout-btn').addEventListener('click', logout);
    document.getElementById('call-next-btn').addEventListener('click', callNext);
    document.getElementById('recall-queue-btn').addEventListener('click', recallQueue);
    document.getElementById('call-history-list').addEventListener('click', function (event) {
        const button = event.target.closest('[data-recall-number]');
        if (button) recallHistory(button.dataset.recallNumber);
    });
    document.getElementById('reset-queue-btn').addEventListener('click', resetQueue);
    document.getElementById('reset-confirm-dialog').addEventListener('click', function (event) {
        if (event.target === this) this.close('cancel');
    });
    document.getElementById('update-note-btn').addEventListener('click', updateNote);
    document.getElementById('save-display-settings').addEventListener('click', saveDisplaySettings);
    document.getElementById('save-slides-btn').addEventListener('click', saveSlides);
    document.getElementById('add-slide-url-btn').addEventListener('click', addSlideUrl);
    document.getElementById('slide-file-input').addEventListener('change', uploadSlide);
    document.getElementById('logo-upload').addEventListener('change', uploadLogo);
    document.getElementById('change-password-btn').addEventListener('click', changePassword);

    try {
        const [state, settings] = await Promise.all([api('state'), api('settings')]);
        renderAdminState(state);
        renderAdminSettings(settings);
        document.getElementById('admin-queue-sync-status').textContent = 'Sinkronisasi antrean aktif';
        window.setInterval(syncAdminQueue, 3000);
    } catch (error) {
        showAdminNotice(error.message, true);
    }
}

function renderAdminState(state) {
    document.getElementById('admin-current-number').textContent = state.currentQueue;
    document.getElementById('total-queue').textContent = state.totalQueue;
    document.getElementById('remaining-queue').textContent = state.remainingQueue;
    document.getElementById('processed-queue').textContent = state.processedQueue;
    document.getElementById('queue-note-input').value = state.queueNote;
    renderCallHistory(state.callEvents);
}

function renderCallHistory(events) {
    const list = document.getElementById('call-history-list');
    list.replaceChildren();
    const recentEvents = Array.isArray(events) ? [...events].reverse() : [];
    if (!recentEvents.length) {
        const empty = document.createElement('p');
        empty.textContent = 'Belum ada riwayat panggilan.';
        list.appendChild(empty);
        return;
    }

    recentEvents.forEach(callEvent => {
        const row = document.createElement('div');
        row.className = 'call-history-item';
        row.setAttribute('role', 'listitem');

        const number = document.createElement('strong');
        number.className = 'call-history-number';
        number.textContent = `Nomor ${callEvent.number}`;

        const time = document.createElement('time');
        time.className = 'call-history-time';
        time.dateTime = callEvent.createdAt.replace(' ', 'T');
        time.textContent = new Date(time.dateTime).toLocaleString('id-ID');

        const recallButton = document.createElement('button');
        recallButton.type = 'button';
        recallButton.className = 'secondary-btn';
        recallButton.dataset.recallNumber = callEvent.number;
        recallButton.textContent = 'Panggil Ulang';

        row.append(number, time, recallButton);
        list.appendChild(row);
    });
}

async function syncAdminQueue() {
    try {
        const state = await api('state');
        renderAdminState(state);
        document.getElementById('admin-queue-sync-status').textContent = 'Sinkronisasi antrean aktif';
    } catch (error) {
        document.getElementById('admin-queue-sync-status').textContent = `Sinkronisasi gagal: ${error.message}`;
    }
}

function renderAdminSettings(settings) {
    document.getElementById('admin-instansi-nama').textContent = settings.instansiNama;
    document.getElementById('instansi-name-input').value = settings.instansiNama;
    document.getElementById('running-text-input').value = settings.runningText;
    document.getElementById('admin-logo').src = settings.logoPath || 'assets/logo.png';
    document.getElementById('logo-preview').src = settings.logoPath || 'assets/logo.png';
    renderSlides(settings.slides);
}

function renderSlides(slides) {
    const list = document.getElementById('slideshow-list');
    list.replaceChildren();
    (Array.isArray(slides) ? slides : []).forEach(slide => {
        const item = document.createElement('div');
        item.className = 'slideshow-item';
        const image = document.createElement('img');
        image.className = 'slide-preview';
        image.alt = 'Pratinjau slide';
        const fallback = document.createElement('div');
        fallback.className = 'slide-preview-fallback';
        fallback.textContent = 'Pratinjau tidak tersedia';
        fallback.hidden = true;
        const input = document.createElement('input');
        input.type = 'url';
        input.className = 'slide-src';
        input.value = slide.src;
        input.setAttribute('aria-label', 'Alamat gambar slide');
        input.addEventListener('input', () => setSlidePreview(image, fallback, input.value.trim()));
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'danger-btn';
        remove.textContent = 'Hapus';
        remove.addEventListener('click', () => item.remove());
        image.addEventListener('load', () => {
            image.hidden = false;
            fallback.hidden = true;
        });
        image.addEventListener('error', () => {
            image.hidden = true;
            fallback.hidden = false;
        });
        item.append(image, fallback, input, remove);
        list.appendChild(item);
        setSlidePreview(image, fallback, slide.src);
    });
}

function setSlidePreview(image, fallback, src) {
    fallback.hidden = true;
    image.hidden = false;
    image.removeAttribute('src');
    if (src) image.src = src;
}

async function callNext() {
    try {
        const result = await api('call-next', { method: 'POST', body: {} });
        renderAdminState(result.state);
        showAdminNotice('Nomor antrian berikutnya dipanggil.');
    } catch (error) {
        showAdminNotice(error.message, true);
    }
}

async function recallQueue() {
    try {
        const result = await api('recall', { method: 'POST', body: {} });
        renderAdminState(result.state);
        showAdminNotice('Nomor antrian dipanggil ulang.');
    } catch (error) {
        showAdminNotice(error.message, true);
    }
}

async function recallHistory(number) {
    try {
        const result = await api('recall-history', {
            method: 'POST',
            body: { number }
        });
        renderAdminState(result.state);
        showAdminNotice(`Nomor ${number} dipanggil ulang dari riwayat.`);
    } catch (error) {
        showAdminNotice(error.message, true);
    }
}

async function resetQueue() {
    const dialog = document.getElementById('reset-confirm-dialog');
    dialog.returnValue = '';
    const confirmed = await new Promise(resolve => {
        dialog.addEventListener('close', () => resolve(dialog.returnValue === 'confirm'), { once: true });
        dialog.showModal();
    });
    if (!confirmed) return;
    try {
        const result = await api('reset', { method: 'POST', body: {} });
        renderAdminState(result.state);
        showAdminNotice('Antrian telah direset.');
    } catch (error) {
        showAdminNotice(error.message, true);
    }
}

async function updateNote() {
    try {
        const result = await api('note', {
            method: 'POST',
            body: { note: document.getElementById('queue-note-input').value }
        });
        renderAdminState(result.state);
        showAdminNotice('Catatan antrean berhasil diperbarui.');
    } catch (error) {
        showAdminNotice(error.message, true);
    }
}

async function saveDisplaySettings() {
    try {
        const result = await api('save-settings', {
            method: 'POST',
            body: {
                instansiNama: document.getElementById('instansi-name-input').value,
                runningText: document.getElementById('running-text-input').value
            }
        });
        renderAdminSettings(result.settings);
        showAdminNotice('Pengaturan tampilan berhasil disimpan.');
    } catch (error) {
        showAdminNotice(error.message, true);
    }
}

function addSlideUrl() {
    const input = document.getElementById('slide-url-input');
    if (!input.value.trim()) {
        showAdminNotice('Masukkan URL gambar slide.', true);
        return;
    }
    appendSlide(input.value.trim());
    input.value = '';
}

function appendSlide(src) {
    const list = document.getElementById('slideshow-list');
    const item = document.createElement('div');
    item.className = 'slideshow-item';
    const image = document.createElement('img');
    image.className = 'slide-preview';
    image.alt = 'Pratinjau slide';
    const fallback = document.createElement('div');
    fallback.className = 'slide-preview-fallback';
    fallback.textContent = 'Pratinjau tidak tersedia';
    fallback.hidden = true;
    const input = document.createElement('input');
    input.type = 'url';
    input.className = 'slide-src';
    input.value = src;
    input.setAttribute('aria-label', 'Alamat gambar slide');
    input.addEventListener('input', () => setSlidePreview(image, fallback, input.value.trim()));
    const remove = document.createElement('button');
    remove.type = 'button';
    remove.className = 'danger-btn';
    remove.textContent = 'Hapus';
    remove.addEventListener('click', () => item.remove());
    image.addEventListener('load', () => {
        image.hidden = false;
        fallback.hidden = true;
    });
    image.addEventListener('error', () => {
        image.hidden = true;
        fallback.hidden = false;
    });
    item.append(image, fallback, input, remove);
    list.appendChild(item);
    setSlidePreview(image, fallback, src);
}

async function saveSlides() {
    const slides = Array.from(document.querySelectorAll('.slide-src')).map(input => ({ src: input.value.trim() }));
    try {
        const result = await api('save-slides', { method: 'POST', body: { slides } });
        renderAdminSettings(result.settings);
        showAdminNotice('Daftar slide berhasil disimpan.');
    } catch (error) {
        showAdminNotice(error.message, true);
    }
}

async function uploadImage(file, type) {
    const data = new FormData();
    data.append('image', file);
    data.append('type', type);
    const result = await api('upload-image', { method: 'POST', body: data });
    renderAdminSettings(result.settings);
}

async function uploadSlide(event) {
    const file = event.target.files[0];
    if (!file) return;
    try {
        await uploadImage(file, 'slide');
        showAdminNotice('Gambar slide berhasil diunggah.');
    } catch (error) {
        showAdminNotice(error.message, true);
    } finally {
        event.target.value = '';
    }
}

async function uploadLogo(event) {
    const file = event.target.files[0];
    if (!file) return;
    try {
        await uploadImage(file, 'logo');
        showAdminNotice('Logo berhasil diperbarui.');
    } catch (error) {
        showAdminNotice(error.message, true);
    } finally {
        event.target.value = '';
    }
}

async function changePassword() {
    try {
        const result = await api('change-password', {
            method: 'POST',
            body: {
                currentPassword: document.getElementById('current-password').value,
                newPassword: document.getElementById('new-password').value,
                confirmPassword: document.getElementById('confirm-password').value
            }
        });
        ['current-password', 'new-password', 'confirm-password'].forEach(id => {
            document.getElementById(id).value = '';
        });
        showAdminNotice(result.message);
    } catch (error) {
        showAdminNotice(error.message, true);
    }
}

async function logout() {
    try {
        await api('logout', { method: 'POST', body: {} });
        window.location.reload();
    } catch (error) {
        showAdminNotice(error.message, true);
    }
}
