import Swal from 'sweetalert2';
import Chart from 'chart.js/auto';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import 'sweetalert2/dist/sweetalert2.min.css';

if (import.meta.env.VITE_REVERB_APP_KEY) {
    window.Pusher = Pusher;
    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: import.meta.env.VITE_REVERB_APP_KEY,
        wsHost: import.meta.env.VITE_REVERB_HOST ?? window.location.hostname,
        wsPort: Number(import.meta.env.VITE_REVERB_PORT ?? 80),
        wssPort: Number(import.meta.env.VITE_REVERB_PORT ?? 443),
        forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
        enabledTransports: ['ws', 'wss'],
    });
}
import {
    AlertCircle,
    Activity,
    ArrowUpRight,
    BadgeCheck,
    BadgeDollarSign,
    BarChart3,
    Bell,
    BookOpen,
    CalendarClock,
    CalendarRange,
    Check,
    CheckCircle2,
    ChartNoAxesCombined,
    ChevronDown,
    ChevronRight,
    CircleUserRound,
    ClipboardCheck,
    CreditCard,
    FileQuestion,
    FileText,
    GraduationCap,
    Home,
    LayoutDashboard,
    LifeBuoy,
    ListChecks,
    ListFilter,
    LockKeyhole,
    LogOut,
    Menu,
    Mail,
    MessageCircle,
    MessageSquareWarning,
    Newspaper,
    Search,
    Send,
    ScrollText,
    Settings,
    ShieldCheck,
    Sparkles,
    Users,
    UsersRound,
    Video,
    X,
    createIcons,
} from 'lucide';

const iconSet = {
    AlertCircle,
    Activity,
    ArrowUpRight,
    BadgeCheck,
    BadgeDollarSign,
    BarChart3,
    Bell,
    BookOpen,
    CalendarClock,
    CalendarRange,
    Check,
    CheckCircle2,
    ChartNoAxesCombined,
    ChevronDown,
    ChevronRight,
    CircleUserRound,
    ClipboardCheck,
    CreditCard,
    FileQuestion,
    FileText,
    GraduationCap,
    Home,
    LayoutDashboard,
    LifeBuoy,
    ListChecks,
    ListFilter,
    LockKeyhole,
    LogOut,
    Menu,
    Mail,
    MessageCircle,
    MessageSquareWarning,
    Newspaper,
    Search,
    Send,
    ScrollText,
    Settings,
    ShieldCheck,
    Sparkles,
    Users,
    UsersRound,
    Video,
    X,
};

const renderIcons = () => createIcons({ icons: iconSet });

const confirmAction = async (trigger) => {
    const result = await Swal.fire({
        title: trigger.dataset.confirmTitle ?? 'Konfirmasi tindakan',
        text: trigger.dataset.confirmText ?? 'Pastikan Anda memahami dampak tindakan ini.',
        icon: trigger.dataset.confirmTone === 'danger' ? 'warning' : 'question',
        showCancelButton: true,
        confirmButtonText: trigger.dataset.confirmButton ?? 'Ya, lanjutkan',
        cancelButtonText: 'Batal',
        confirmButtonColor: trigger.dataset.confirmTone === 'danger' ? '#dc2626' : '#047857',
        cancelButtonColor: '#475569',
        reverseButtons: true,
        focusCancel: trigger.dataset.confirmTone === 'danger',
        returnFocus: true,
    });

    if (! result.isConfirmed) {
        return;
    }

    trigger.dispatchEvent(new CustomEvent('app:confirmed', { bubbles: true }));

    if (trigger.form) {
        trigger.form.requestSubmit();
    }
};

document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-confirm-action]');

    if (! trigger) {
        return;
    }

    event.preventDefault();
    void confirmAction(trigger);
});
document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-loading-form]');

    if (! form || event.defaultPrevented) {
        return;
    }

    const button = form.querySelector('[data-loading-button]');
    const idleLabel = button?.querySelector('[data-idle-label]');
    const loadingLabel = button?.querySelector('[data-loading-label]');

    if (button) {
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
    }

    idleLabel?.classList.add('hidden');
    loadingLabel?.classList.remove('hidden');
    loadingLabel?.classList.add('inline-flex');
});

const resetLoadingForm = (form) => {
    const button = form.querySelector('[data-loading-button]');
    const idleLabel = button?.querySelector('[data-idle-label]');
    const loadingLabel = button?.querySelector('[data-loading-label]');

    if (button) {
        button.disabled = false;
        button.setAttribute('aria-busy', 'false');
    }

    idleLabel?.classList.remove('hidden');
    loadingLabel?.classList.add('hidden');
    loadingLabel?.classList.remove('inline-flex');
};

document.addEventListener('submit', async (event) => {
    const form = event.target.closest('form[data-auth-login-form]');

    if (! form || event.defaultPrevented) {
        return;
    }

    event.preventDefault();
    const error = form.querySelector('[data-auth-login-error]');
    error?.classList.add('hidden');
    if (error) error.textContent = '';

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            redirect: 'follow',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        const payload = await response.json().catch(() => null);
        const redirectUrl = payload?.data?.redirect_url ?? payload?.meta?.redirect_url;

        if (response.ok && payload?.success === true && typeof redirectUrl === 'string' && redirectUrl !== '') {
            window.location.replace(redirectUrl);
            return;
        }

        if (response.status === 409 && typeof payload?.meta?.redirect_url === 'string') {
            window.location.replace(payload.meta.redirect_url);
            return;
        }

        throw new Error(payload?.message ?? 'Email atau password tidak sesuai, atau akun belum dapat digunakan.');
    } catch (loginError) {
        resetLoadingForm(form);
        if (error) {
            error.textContent = loginError instanceof Error && loginError.message
                ? loginError.message
                : 'Login belum dapat diproses. Periksa koneksi lalu coba lagi.';
            error.classList.remove('hidden');
        }
    }
});

window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-loading-form]:not([data-loading-preview])').forEach(resetLoadingForm);
});

document.addEventListener('input', (event) => {
    if (event.target.matches('input[autocomplete="one-time-code"]')) {
        event.target.value = event.target.value.replace(/\D/g, '').slice(0, 6);
    }
});

const examProtectedTarget = (event) => event.target instanceof Element
    ? event.target.closest('[data-exam-protected]')
    : null;

document.addEventListener('copy', (event) => {
    if (examProtectedTarget(event) && ! (event.target instanceof Element && event.target.closest('input, textarea'))) {
        event.preventDefault();
        window.AppUI?.toast('warning', 'Materi soal tidak dapat disalin dari area ujian.');
    }
});

document.addEventListener('cut', (event) => {
    if (examProtectedTarget(event) && ! (event.target instanceof Element && event.target.closest('input, textarea'))) {
        event.preventDefault();
    }
});

document.addEventListener('contextmenu', (event) => {
    if (examProtectedTarget(event)) {
        event.preventDefault();
    }
});

document.addEventListener('dragstart', (event) => {
    if (examProtectedTarget(event)) {
        event.preventDefault();
    }
});

document.addEventListener('keydown', (event) => {
    if (! examProtectedTarget(event)) return;
    const key = event.key.toLowerCase();
    if (event.key === 'F12' || (event.ctrlKey && ['c', 's', 'u', 'p'].includes(key)) || (event.ctrlKey && event.shiftKey && ['i', 'j'].includes(key))) {
        event.preventDefault();
    }
});

document.addEventListener('DOMContentLoaded', () => {
    const validationData = document.getElementById('server-field-errors');
    if (validationData) {
        try {
            const errors = JSON.parse(validationData.textContent ?? '{}');
            Object.entries(errors).forEach(([name, messages]) => {
                const field = document.querySelector(`[name="${CSS.escape(name)}"]`);
                if (! field || ! Array.isArray(messages) || messages.length === 0) return;
                field.setAttribute('aria-invalid', 'true');

                const existingIds = (field.getAttribute('aria-describedby') ?? '').split(/\s+/).filter(Boolean);
                if (existingIds.some((id) => document.getElementById(id)?.matches('[data-field-error], .text-red-700, .text-red-900'))) return;

                const error = document.createElement('span');
                error.id = `field-error-${name.replace(/[^a-z0-9_-]/gi, '-')}`;
                error.dataset.fieldError = name;
                error.className = 'mt-2 block text-sm font-semibold text-red-700';
                error.setAttribute('role', 'alert');
                error.textContent = String(messages[0]);
                field.insertAdjacentElement('afterend', error);
                field.setAttribute('aria-describedby', [...existingIds, error.id].join(' '));
            });
        } catch {
            // The server-side summary remains visible if enhancement data is malformed.
        }
    }

    document.querySelectorAll('dialog[data-device-dialog]').forEach((dialog) => {
        if (dialog.open && ! dialog.matches(':modal')) {
            dialog.close();
            dialog.showModal();
        }

        dialog.addEventListener('cancel', (event) => event.preventDefault());
    });
});

document.addEventListener('DOMContentLoaded', renderIcons);
document.addEventListener('livewire:navigated', renderIcons);

window.AppUI = {
    toast(type, message) {
        window.dispatchEvent(new CustomEvent('app:toast', { detail: { type, message } }));
    },
};

window.learningGroupModal = ({ endpoint, packageUrl }) => ({
    endpoint,
    packageUrl,
    groups: [],
    loading: false,
    error: false,
    loaded: false,
    opener: null,

    async open() {
        this.opener = document.activeElement;
        this.$refs.dialog.showModal();
        if (! this.loaded) await this.load();
        this.$nextTick(() => this.$refs.dialog.querySelector('[data-autofocus]')?.focus());
    },

    async load() {
        this.loading = true;
        this.error = false;
        try {
            const response = await fetch(this.endpoint, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });
            const payload = await response.json();
            if (! response.ok || payload.success !== true) throw new Error(payload.code ?? 'GROUP_LIST_FAILED');
            this.groups = Array.isArray(payload.data?.items) ? payload.data.items : [];
            this.loaded = true;
        } catch {
            this.error = true;
        } finally {
            this.loading = false;
        }
    },

    restoreFocus() {
        this.opener?.focus();
    },
});

window.profileForm = ({ cityEndpointTemplate, avatarKind, avatarPreview }) => ({
    cityEndpointTemplate,
    avatarKind,
    avatarPreview,
    cityLoading: false,

    async loadCities(provinceId) {
        const select = this.$refs.citySelect;
        select.replaceChildren(new Option(provinceId ? 'Memuat kota/kabupaten…' : 'Pilih provinsi terlebih dahulu', ''));

        if (! provinceId) {
            return;
        }

        this.cityLoading = true;

        try {
            const endpoint = this.cityEndpointTemplate.replace('__PROVINCE__', encodeURIComponent(provinceId));
            const response = await fetch(endpoint, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const payload = await response.json();

            if (! response.ok || payload.success !== true || ! Array.isArray(payload.data?.items)) {
                throw new Error('REFERENCE_UNAVAILABLE');
            }

            select.replaceChildren(new Option('Pilih kota/kabupaten', ''));
            payload.data.items.forEach((item) => select.add(new Option(item.name, item.id)));
        } catch {
            select.replaceChildren(new Option('Daftar gagal dimuat — pilih provinsi lagi', ''));
            window.AppUI.toast('error', 'Daftar kota/kabupaten belum dapat dimuat. Coba lagi.');
        } finally {
            this.cityLoading = false;
        }
    },

    selectPhoto(event) {
        const [file] = event.target.files ?? [];

        if (! file) {
            return;
        }

        this.avatarKind = 'photo';
        this.avatarPreview = URL.createObjectURL(file);
    },
});

window.rankingBoard = (config) => ({
    updatedAt: config.updatedAt ?? null,
    refreshLabel: 'HTTP fallback aktif',
    timerId: null,

    init() {
        if (! config.endpoint) return;
        this.timerId = setInterval(() => void this.refresh(), 15000);
        if (window.Echo && config.channel) {
            window.Echo.private(config.channel).listen('.leaderboard.updated', () => void this.refresh());
            this.refreshLabel = 'Realtime aktif · fallback HTTP siap';
        }
    },

    async refresh() {
        try {
            const response = await fetch(config.endpoint, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            const payload = await response.json();
            if (! response.ok || payload.success !== true) return;
            this.updatedAt = payload.data?.last_updated_at ?? this.updatedAt;
            this.refreshLabel = window.Echo ? 'Ranking tersinkron' : 'Diperbarui lewat HTTP';
        } catch {
            this.refreshLabel = 'Pembaruan tertunda · data terakhir tetap ditampilkan';
        }
    },
});

window.performanceCharts = (series) => ({
    charts: [],

    init() {
        this.destroy();

        if (! series?.labels?.length) return;
        const sharedOptions = {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 18 } },
                tooltip: { displayColors: true },
            },
            scales: {
                x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true } },
                y: { beginAtZero: true, grid: { color: '#e2e8f0' } },
            },
        };

        this.charts.push(new Chart(this.$refs.scoreChart, {
            type: 'line',
            data: {
                labels: series.labels,
                datasets: [
                    { label: 'Skormu', data: series.score, borderColor: '#126a62', backgroundColor: 'rgba(18, 106, 98, .12)', borderWidth: 3, pointRadius: 4, tension: .3, fill: true },
                    { label: 'Rata-rata peserta', data: series.average_score, borderColor: '#94a3b8', borderDash: [6, 5], borderWidth: 2, pointRadius: 3, tension: .3 },
                ],
            },
            options: { ...sharedOptions, scales: { ...sharedOptions.scales, y: { ...sharedOptions.scales.y, suggestedMax: 100 } } },
        }));

        this.charts.push(new Chart(this.$refs.durationChart, {
            type: 'bar',
            data: {
                labels: series.labels,
                datasets: [
                    { label: 'Durasi kamu (detik)', data: series.duration_seconds, backgroundColor: '#126a62', borderRadius: 7 },
                    { label: 'Rata-rata peserta (detik)', data: series.average_duration_seconds, backgroundColor: '#cbd5e1', borderRadius: 7 },
                ],
            },
            options: sharedOptions,
        }));
    },

    destroy() {
        this.charts.forEach((chart) => {
            chart.stop();
            chart.destroy();
        });
        this.charts = [];

        [this.$refs?.scoreChart, this.$refs?.durationChart]
            .filter(Boolean)
            .forEach((canvas) => Chart.getChart(canvas)?.destroy());
    },
});

window.examAttempt = (config) => ({
    data: config.initial,
    preview: config.preview === true,
    previewItems: config.initial?._preview_items ?? config.initial?.items ?? [],
    endpoints: config.endpoints ?? {},
    loading: true,
    error: false,
    online: navigator.onLine,
    saving: false,
    navigating: false,
    expired: false,
    syncLabel: 'Terhubung',
    saveLabel: 'Belum ada perubahan',
    drafts: {},
    deadlineMs: 0,
    remaining: 0,
    timerId: null,
    heartbeatId: null,
    reportReason: '',
    reportError: '',
    reportSubmitting: false,
    reportedItems: [],
    finishing: false,
    finishError: '',
    startingSubtest: false,

    async init() {
        if (config.loadingPreview) {
            return;
        }
        if (config.errorPreview) {
            this.loading = false;
            this.error = true;
            return;
        }
        await this.bootstrap();
    },

    async bootstrap() {
        this.loading = true;
        this.error = false;
        try {
            if (this.preview) {
                await new Promise((resolve) => setTimeout(resolve, 180));
            } else {
                const payload = await this.request(this.endpoints.bootstrap);
                this.data = payload.data;
            }
            this.hydrate();
            this.loading = false;
        } catch {
            this.loading = false;
            this.error = true;
        }
    },

    hydrate() {
        if (this.data?.mode === 'completion') {
            clearInterval(this.timerId);
            clearInterval(this.heartbeatId);
            this.expired = true;
            return;
        }
        (this.data?.items ?? []).forEach((item) => {
            this.drafts[item.item_id] = item.answer ?? '';
        });
        this.remaining = Number(this.data?.remaining_seconds ?? 0);
        this.deadlineMs = Date.now() + this.remaining * 1000;
        clearInterval(this.timerId);
        this.timerId = setInterval(() => this.tick(), 1000);
        if (! this.preview) {
            clearInterval(this.heartbeatId);
            this.heartbeatId = setInterval(() => void this.heartbeat(), 20000);
        }
    },

    tick() {
        this.remaining = Math.max(0, Math.ceil((this.deadlineMs - Date.now()) / 1000));
        if (this.remaining === 0) {
            this.expired = true;
            this.saveLabel = 'Waktu berakhir — menunggu finalisasi server';
        }
    },

    get clock() {
        const hours = Math.floor(this.remaining / 3600);
        const minutes = Math.floor((this.remaining % 3600) / 60);
        const seconds = this.remaining % 60;
        return [hours, minutes, seconds].map((value) => String(value).padStart(2, '0')).join(':');
    },

    get currentItem() {
        const position = Number(this.data?.subtest?.current_position ?? 1);
        return (this.data?.items ?? []).find((item) => Number(item.position) === position) ?? null;
    },

    get answerDraft() {
        return this.currentItem ? (this.drafts[this.currentItem.item_id] ?? '') : '';
    },

    set answerDraft(value) {
        if (this.currentItem) {
            this.drafts[this.currentItem.item_id] = value;
            this.saveLabel = 'Perubahan belum tersimpan';
        }
    },

    get questionTypeLabel() {
        return {
            single_choice: 'Pilihan tunggal', passage_single_choice: 'Bacaan', image_single_choice: 'Visual',
            speed_item: 'Kecepatan', multiple_choice: 'Pilihan jamak', numeric_input: 'Isian angka',
            tri_state_statement: 'Pernyataan',
        }[this.currentItem?.question?.type] ?? 'Soal';
    },

    get hasOptions() {
        return Array.isArray(this.currentItem?.question?.options) && this.currentItem.question.options.length > 0;
    },

    get isMultiple() {
        return this.currentItem?.question?.type === 'multiple_choice';
    },

    get isNumeric() {
        return this.currentItem?.question?.type === 'numeric_input';
    },

    get isTriState() {
        return this.currentItem?.question?.type === 'tri_state_statement';
    },

    get triStateChoices() {
        const labels = this.currentItem?.question?.renderer_metadata?.labels ?? ['Benar', 'Salah', 'Tidak dapat ditentukan'];
        return ['true', 'false', 'indeterminate'].map((value, index) => ({ value, label: labels[index] }));
    },

    get saveTone() {
        if (this.saving) return 'bg-amber-500 animate-pulse motion-reduce:animate-none';
        if (this.saveLabel.startsWith('Tersimpan')) return 'bg-brand-500';
        if (! this.online || this.saveLabel.includes('gagal')) return 'bg-red-500';
        return 'bg-slate-300';
    },

    get currentReported() {
        return this.currentItem ? this.reportedItems.includes(this.currentItem.item_id) : false;
    },

    optionSelected(optionId) {
        const value = this.answerDraft;
        return Array.isArray(value) ? value.includes(optionId) : value === optionId;
    },

    async selectOption(optionId, checked) {
        if (this.isMultiple) {
            const selected = Array.isArray(this.answerDraft) ? [...this.answerDraft] : [];
            this.answerDraft = checked ? [...new Set([...selected, optionId])] : selected.filter((id) => id !== optionId);
        } else {
            this.answerDraft = optionId;
        }
        await this.saveCurrent();
    },

    async saveCurrent() {
        const item = this.currentItem;
        if (! item || this.saving || this.expired) return false;
        const answer = this.answerDraft;
        if (answer === '' || answer === null || (Array.isArray(answer) && answer.length === 0)) {
            window.AppUI.toast('warning', 'Berikan jawaban terlebih dahulu.');
            return false;
        }

        this.saving = true;
        this.saveLabel = 'Menyimpan ke server…';
        const clientSeq = Number(item.client_seq ?? 0) + 1;
        try {
            let result;
            if (this.preview) {
                await new Promise((resolve) => setTimeout(resolve, 220));
                result = { answer, client_seq: clientSeq };
            } else {
                const endpoint = this.endpoints.answer.replace('__ITEM__', encodeURIComponent(item.item_id));
                const payload = await this.request(endpoint, { method: 'PUT', body: { answer, client_seq: clientSeq } });
                result = payload.data;
            }
            item.answer = result.answer;
            item.client_seq = result.client_seq;
            this.drafts[item.item_id] = result.answer;
            const nav = this.data.navigator.find((candidate) => candidate.item_id === item.item_id);
            if (nav && ! nav.answered) {
                nav.answered = true;
                this.data.subtest.answered_count += 1;
            }
            const next = this.data.navigator.find((candidate) => candidate.position === item.position + 1);
            if (next) next.accessible = true;
            this.data.subtest.can_next = item.position < this.data.subtest.question_count;
            this.saveLabel = 'Tersimpan di server';
            return true;
        } catch (error) {
            this.online = navigator.onLine;
            this.saveLabel = 'Penyimpanan gagal — jawaban tetap lokal';
            window.AppUI.toast('error', error.payload?.message ?? 'Jawaban belum tersimpan. Coba lagi.');
            return false;
        } finally {
            this.saving = false;
        }
    },

    async saveAndNext() {
        const item = this.currentItem;
        if (! item || this.saving || this.navigating) return;
        const dirty = JSON.stringify(this.answerDraft) !== JSON.stringify(item.answer ?? '');
        if ((dirty || item.answer === null || item.answer === '') && ! await this.saveCurrent()) return;
        const next = this.data.navigator.find((candidate) => candidate.position === item.position + 1);
        if (! next) {
            window.AppUI.toast('info', 'Ini soal terakhir. Gunakan tindakan akhiri setelah memeriksa jawaban.');
            return;
        }
        await this.moveTo(next);
    },

    async previous() {
        const previous = this.data.navigator.find((candidate) => candidate.position === this.data.subtest.current_position - 1);
        if (previous) await this.moveTo(previous);
    },

    async moveTo(target) {
        if (! target?.accessible || this.navigating) return;
        this.navigating = true;
        try {
            if (this.preview) {
                await new Promise((resolve) => setTimeout(resolve, 120));
                this.previewMove(target);
            } else {
                const payload = await this.request(this.endpoints.navigation, { method: 'POST', body: { target_item_id: target.item_id } });
                this.data = payload.data;
            }
            this.hydrate();
            this.saveLabel = this.currentItem?.answer ? 'Tersimpan di server' : 'Belum ada perubahan';
        } catch (error) {
            window.AppUI.toast('warning', error.payload?.message ?? 'Navigasi belum dapat dilakukan.');
        } finally {
            this.navigating = false;
        }
    },

    previewMove(target) {
        const mode = this.data.subtest.navigation_mode;
        this.data.subtest.current_position = target.position;
        this.data.subtest.highest_position = Math.max(this.data.subtest.highest_position, target.position);
        this.data.navigator.forEach((item) => {
            item.current = item.item_id === target.item_id;
            item.accessible = mode === 'free'
                || (mode === 'sequential_answer_required' && item.position <= this.data.subtest.highest_position)
                || (mode === 'sequential_no_backtrack' && item.position === target.position);
        });
        this.data.subtest.can_previous = target.position > 1 && mode !== 'sequential_no_backtrack';
        const current = this.previewItems.find((item) => item.item_id === target.item_id);
        this.data.items = mode === 'sequential_no_backtrack'
            ? [current]
            : this.previewItems.filter((item) => mode === 'free' || item.position <= this.data.subtest.highest_position);
    },

    navigatorClass(item) {
        if (item.current) return 'border-brand-700 bg-white text-brand-800 ring-2 ring-brand-200';
        if (item.answered) return 'border-brand-600 bg-brand-600 text-white';
        if (! item.accessible) return 'border-slate-200 bg-slate-100 text-slate-400';
        return 'border-slate-300 bg-white text-slate-700 hover:border-brand-400';
    },

    async heartbeat() {
        if (this.expired || ! this.endpoints.heartbeat) return;
        try {
            const payload = await this.request(this.endpoints.heartbeat, { method: 'POST' });
            this.remaining = Number(payload.data.remaining_seconds);
            this.deadlineMs = Date.now() + this.remaining * 1000;
            this.online = true;
            this.syncLabel = 'Terhubung';
        } catch (error) {
            if (error.payload?.code === 'EXAM_ATTEMPT_EXPIRED') this.expired = true;
            this.online = navigator.onLine;
            this.syncLabel = this.online ? 'Sinkronisasi tertunda' : 'Offline — jawaban belum terkirim';
        }
    },

    openReport() {
        this.reportError = '';
        this.$refs.reportDialog.showModal();
        this.$nextTick(() => this.$refs.reportReason.focus());
    },

    async submitReport() {
        const item = this.currentItem;
        const reason = this.reportReason.trim();
        if (! item || reason.length < 10 || reason.length > 1000) {
            this.reportError = 'Tulis alasan antara 10–1000 karakter.';
            return;
        }
        this.reportSubmitting = true;
        this.reportError = '';
        try {
            if (this.preview) {
                await new Promise((resolve) => setTimeout(resolve, 180));
            } else {
                await this.request(this.endpoints.report, { method: 'POST', body: { question_token: item.item_id, reason } });
            }
            this.reportedItems.push(item.item_id);
            this.reportReason = '';
            this.$refs.reportDialog.close();
            window.AppUI.toast('success', 'Laporan soal berhasil dikirim.');
        } catch (error) {
            this.reportError = error.payload?.message ?? 'Laporan belum dapat dikirim. Coba lagi.';
        } finally {
            this.reportSubmitting = false;
        }
    },

    openFinish() {
        this.finishError = '';
        this.$refs.finishDialog.showModal();
        this.$nextTick(() => this.$refs.finishCancel.focus());
    },

    async finishSubtest() {
        if (this.finishing || ! this.data?.subtest?.id) return;
        this.finishing = true;
        this.finishError = '';
        try {
            if (this.preview) {
                await new Promise((resolve) => setTimeout(resolve, 180));
                this.data = this.previewCompletion();
            } else {
                const endpoint = this.endpoints.finishSubtest.replace('__SUBTEST__', encodeURIComponent(this.data.subtest.id));
                const payload = await this.request(endpoint, { method: 'POST' });
                this.data = payload.data;
            }
            this.$refs.finishDialog.close();
            this.hydrate();
            window.AppUI.toast('success', 'Subtest berhasil difinalisasi.');
        } catch (error) {
            this.finishError = error.payload?.message ?? 'Subtest belum dapat difinalisasi. Coba lagi.';
        } finally {
            this.finishing = false;
        }
    },

    previewCompletion() {
        const completed = this.data.subtest;
        return {
            mode: 'completion', attempt_id: this.data.attempt_id, status: 'active', attempt_no: this.data.attempt_no,
            exam: this.data.exam, server_time: new Date().toISOString(), result_visibility: 'after_exam',
            result_code: 'EXAM_RESULT_NOT_AVAILABLE', result: null,
            next_subtest: { id: '01K3M9T7QK0000000000000912', title: 'Numerical', display_order: 2 },
            subtests: [
                { id: completed.id, title: completed.title, display_order: 1, status: 'submitted', answered_count: completed.answered_count, question_count: completed.question_count, duration_ms: 82000, finalization_reason: completed.answered_count < completed.question_count ? 'finished_early' : 'submitted', result: null },
                { id: '01K3M9T7QK0000000000000912', title: 'Numerical', display_order: 2, status: 'pending', answered_count: 0, question_count: 10, duration_ms: null, finalization_reason: null, result: null },
                { id: '01K3M9T7QK0000000000000913', title: 'Digit Symbol', display_order: 3, status: 'pending', answered_count: 0, question_count: 8, duration_ms: null, finalization_reason: null, result: null },
                { id: '01K3M9T7QK0000000000000914', title: 'Diagrammatical', display_order: 4, status: 'pending', answered_count: 0, question_count: 10, duration_ms: null, finalization_reason: null, result: null },
            ],
        };
    },

    async startNextSubtest() {
        const next = this.data?.next_subtest;
        if (! next || this.startingSubtest) return;
        this.startingSubtest = true;
        try {
            if (this.preview) {
                await new Promise((resolve) => setTimeout(resolve, 180));
                    window.location.assign(this.endpoints.preview_next ?? '/member/exams');
                return;
            }
            const endpoint = this.endpoints.startSubtest.replace('__SUBTEST__', encodeURIComponent(next.id));
            const payload = await this.request(endpoint, { method: 'POST' });
            this.data = payload.data;
            this.expired = false;
            this.hydrate();
            window.AppUI.toast('success', 'Subtest berikutnya dimulai.');
        } catch (error) {
            window.AppUI.toast('error', error.payload?.message ?? 'Subtest berikutnya belum dapat dimulai.');
        } finally {
            this.startingSubtest = false;
        }
    },

    subtestStatusLabel(subtest) {
        if (subtest.status === 'pending') return 'Belum dimulai';
        if (subtest.status === 'active') return 'Sedang dikerjakan';
        if (subtest.finalization_reason === 'finished_early') return 'Diakhiri lebih awal';
        if (subtest.status === 'auto_submitted') return 'Dikirim otomatis';
        return 'Selesai';
    },

    formatTime(value) {
        if (! value) return '—';
        return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value));
    },

    async request(url, options = {}) {
        const response = await fetch(url, {
            method: options.method ?? 'GET',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
            },
            body: options.body ? JSON.stringify(options.body) : undefined,
        });
        const payload = await response.json();
        if (! response.ok || payload.success !== true) {
            const error = new Error(payload.message ?? 'REQUEST_FAILED');
            error.payload = payload;
            throw error;
        }
        return payload;
    },
});
