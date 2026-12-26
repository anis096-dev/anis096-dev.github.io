/**
 * Recruiter demo: a backend-free Alpine sandbox for GitHub Pages plus the
 * small client session helpers shared with the Livewire login on localhost.
 */
const DEMO_SESSION_KEY = 'demo_session_expires_at';
const DEMO_DATA_KEY = 'demo_sandbox_data';
const DEMO_SEED_KEY = 'demo_sandbox_seed';
const DEMO_MINUTES = 10;

function startDemoSession(minutes = DEMO_MINUTES) {
    localStorage.setItem(DEMO_SESSION_KEY, String(Date.now() + minutes * 60 * 1000));
    localStorage.removeItem(DEMO_DATA_KEY);
    localStorage.removeItem(DEMO_SEED_KEY);
}

function clearDemoStorage() {
    localStorage.removeItem(DEMO_SESSION_KEY);
    localStorage.removeItem(DEMO_DATA_KEY);
    localStorage.removeItem(DEMO_SEED_KEY);
}

window.demoAdminStorage = {
    start: startDemoSession,
    clearAll: clearDemoStorage,
    sessionKey: DEMO_SESSION_KEY,
    dataKey: DEMO_DATA_KEY,
    seedKey: DEMO_SEED_KEY,
};

// Used by the one-click demo button on the Livewire login page.
window.beginDemoSession = () => startDemoSession(DEMO_MINUTES);

// Static /login page: no PHP, no Livewire, just the seeded demo credentials.
window.demoLoginForm = (config) => ({
    email: config.email,
    password: config.password,
    error: '',

    submit() {
        if (this.email !== config.email || this.password !== config.password) {
            this.error = 'Use the demo credentials shown below.';

            return;
        }

        startDemoSession(config.minutes || DEMO_MINUTES);
        window.location.assign(config.adminUrl);
    },

    fillAndEnter() {
        this.email = config.email;
        this.password = config.password;
        this.error = '';
        this.submit();
    },
});

function slugify(value) {
    return String(value || '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

function splitList(value) {
    return String(value || '')
        .split(',')
        .map((item) => item.trim())
        .filter(Boolean);
}

function monthYear(date) {
    if (! date) {
        return '';
    }

    const parsed = new Date(`${date}T00:00:00`);

    return Number.isNaN(parsed.getTime())
        ? ''
        : parsed.toLocaleDateString('en-US', { month: 'short', year: 'numeric' });
}

/**
 * The exported /admin page: tabbed CRUD over a localStorage copy of the
 * seeded CMS snapshot, guarded by a hard 10-minute expiry.
 */
window.demoAdminSandbox = (seed, config) => ({
    seed,
    config,
    data: {},
    activeTab: 'overview',
    editing: { type: null, id: null },
    form: {},
    notice: '',
    countdown: '10:00',
    messageFilter: 'all',
    messageSearch: '',
    timer: null,
    expiring: false,

    tabs: [
        { key: 'overview', label: 'Overview' },
        { key: 'projects', label: 'Projects' },
        { key: 'skills', label: 'Skills' },
        { key: 'experiences', label: 'Experience' },
        { key: 'educations', label: 'Education' },
        { key: 'messages', label: 'Messages' },
    ],

    get projectCategories() {
        return [...new Set([
            ...(config.projectCategories || []),
            ...(this.data.projects || []).map((item) => item.category),
        ].filter(Boolean))].sort();
    },

    get skillCategories() {
        return [...new Set([
            ...(config.skillCategories || []),
            ...(this.data.skills || []).map((item) => item.category),
        ].filter(Boolean))].sort();
    },

    init() {
        // On localhost the server already verified the demo account; a flash
        // message starts the timer at login rather than at first page load.
        if (config.startSession) {
            startDemoSession(config.minutes || DEMO_MINUTES);
        }

        if (! this.hasSession()) {
            window.location.replace(config.loginUrl);

            return;
        }

        this.restore();
        this.checkExpiry();

        this.timer = window.setInterval(() => this.checkExpiry(), 1000);
        window.addEventListener('focus', () => this.checkExpiry());
        document.addEventListener('visibilitychange', () => {
            if (! document.hidden) {
                this.checkExpiry();
            }
        });
    },

    get expiresAt() {
        return Number(localStorage.getItem(DEMO_SESSION_KEY));
    },

    get stats() {
        return [
            { label: 'Projects', value: this.data.projects.length, tab: 'projects' },
            { label: 'Skills', value: this.data.skills.length, tab: 'skills' },
            { label: 'Experience entries', value: this.data.experiences.length, tab: 'experiences' },
            { label: 'Education', value: this.data.educations.length, tab: 'educations' },
            { label: 'Unread messages', value: this.unreadMessages, tab: 'messages' },
        ];
    },

    get unreadMessages() {
        return this.data.messages.filter((message) => ! message.is_read).length;
    },

    get visibleMessages() {
        const term = String(this.messageSearch || '').trim().toLowerCase();

        return this.data.messages.filter((message) => {
            if (this.messageFilter === 'unread' && message.is_read) {
                return false;
            }

            if (this.messageFilter === 'read' && ! message.is_read) {
                return false;
            }

            if (! term) {
                return true;
            }

            return [message.subject, message.name, message.email, message.message]
                .join(' ')
                .toLowerCase()
                .includes(term);
        });
    },

    hasSession() {
        const expires = Number(localStorage.getItem(DEMO_SESSION_KEY));

        return Number.isFinite(expires) && expires > Date.now();
    },

    clone(value) {
        return JSON.parse(JSON.stringify(value));
    },

    restore() {
        const original = this.clone(this.seed);
        let stored = null;

        try {
            stored = JSON.parse(localStorage.getItem(DEMO_DATA_KEY) || 'null');
        } catch (error) {
            stored = null;
        }

        if (! stored || typeof stored !== 'object') {
            this.data = original;
            this.persist();

            return;
        }

        this.data = Object.fromEntries(
            Object.entries(original).map(([key, fallback]) => [
                key,
                Array.isArray(stored[key]) ? stored[key] : fallback,
            ]),
        );
    },

    persist() {
        try {
            localStorage.setItem(DEMO_DATA_KEY, JSON.stringify(this.data));
            localStorage.setItem(DEMO_SEED_KEY, JSON.stringify(this.seed));

            return true;
        } catch (error) {
            this.notice = 'Browser storage is full. Try a smaller image or reset the demo.';

            return false;
        }
    },

    resetData() {
        this.data = this.clone(this.seed);
        this.closeForm();
        this.persist();
        this.notice = 'Demo data restored to its original seeded state.';
    },

    nextId() {
        const ids = Object.values(this.data).flatMap((items) => items.map((item) => Number(item.id) || 0));

        return Math.max(0, ...ids) + 1;
    },

    defaultsFor(type) {
        const order = this.data[type] ? this.data[type].length + 1 : 1;

        switch (type) {
            case 'projects':
                return {
                    title: '', slug: '', category: config.projectCategories[0], short_summary: '',
                    case_study_markdown: '', techStack: '', thumbnail: '', gallery: [],
                    is_featured: false, sortOrder: order,
                };
            case 'skills':
                return { name: '', category: config.skillCategories[0], proficiency: '', sortOrder: order };
            case 'experiences':
                return {
                    role: '', company: '', location: '', start_date: '', end_date: '',
                    isCurrent: false, highlights: '', sortOrder: order,
                };
            case 'educations':
                return {
                    degree: '', institution: '', period_label: '', type: config.educationTypes[0],
                    details: '', sortOrder: order,
                };
            default:
                return {};
        }
    },

    openForm(type, item = null) {
        this.form = this.defaultsFor(type);

        if (item) {
            const copy = this.clone(item);

            if (type === 'projects') {
                copy.techStack = (item.tech_stack || []).join(', ');
            }

            if (type === 'experiences') {
                copy.highlights = (item.highlights || []).join('\n');
            }

            this.form = { ...this.form, ...copy };
        }

        this.editing = { type, id: item ? item.id : null };
        this.notice = '';
    },

    closeForm() {
        this.editing = { type: null, id: null };
        this.form = {};
    },

    invalid(message) {
        this.notice = message;

        return false;
    },

    save(type) {
        const form = this.form || {};
        let record = null;

        if (type === 'projects') {
            const title = String(form.title || '').trim();

            if (! title) {
                return this.invalid('A project title is required.');
            }

            record = {
                title,
                slug: String(form.slug || '').trim() || slugify(title),
                category: String(form.category || '').trim() || this.projectCategories[0] || '',
                short_summary: String(form.short_summary || ''),
                case_study_markdown: String(form.case_study_markdown || ''),
                tech_stack: splitList(form.techStack),
                thumbnail: String(form.thumbnail || ''),
                gallery: Array.isArray(form.gallery) ? form.gallery.slice() : [],
                is_featured: Boolean(form.is_featured),
                sort_order: Number(form.sortOrder) || 0,
            };
        } else if (type === 'skills') {
            const name = String(form.name || '').trim();

            if (! name) {
                return this.invalid('A skill name is required.');
            }

            record = {
                name,
                category: String(form.category || '').trim() || this.skillCategories[0] || '',
                proficiency: String(form.proficiency || ''),
                sort_order: Number(form.sortOrder) || 0,
            };
        } else if (type === 'experiences') {
            const role = String(form.role || '').trim();

            if (! role) {
                return this.invalid('A role is required.');
            }

            record = {
                role,
                company: String(form.company || ''),
                location: String(form.location || ''),
                start_date: form.start_date || null,
                end_date: form.isCurrent ? null : form.end_date || null,
                is_current: Boolean(form.isCurrent),
                highlights: String(form.highlights || '')
                    .split(/\r?\n/)
                    .map((line) => line.trim())
                    .filter(Boolean),
                sort_order: Number(form.sortOrder) || 0,
            };
        } else if (type === 'educations') {
            const degree = String(form.degree || '').trim();

            if (! degree) {
                return this.invalid('A degree or certification name is required.');
            }

            record = {
                degree,
                institution: String(form.institution || ''),
                period_label: String(form.period_label || ''),
                type: form.type || config.educationTypes[0],
                details: String(form.details || ''),
                sort_order: Number(form.sortOrder) || 0,
            };
        }

        if (! record) {
            return false;
        }

        const items = this.data[type];

        if (this.editing.id !== null) {
            const index = items.findIndex((item) => item.id === this.editing.id);

            if (index !== -1) {
                items[index] = { ...items[index], ...record };
            }
        } else {
            items.push({ id: this.nextId(), ...record });
        }

        if (this.persist()) {
            this.closeForm();
            this.notice = 'Saved in your browser only.';
        }

        return true;
    },

    remove(type, id) {
        if (! window.confirm('Remove this item from the demo sandbox?')) {
            return;
        }

        this.data[type] = this.data[type].filter((item) => item.id !== id);
        this.persist();
        this.notice = 'Removed from your browser only.';
    },

    move(type, index, direction) {
        const target = index + direction;

        if (target < 0 || target >= this.data[type].length) {
            return;
        }

        const items = this.data[type].slice();
        [items[index], items[target]] = [items[target], items[index]];
        items.forEach((item, position) => {
            item.sort_order = position + 1;
        });
        this.data[type] = items;
        this.persist();
    },

    periodLabel(experience) {
        const start = monthYear(experience.start_date);
        const end = experience.is_current ? 'Present' : monthYear(experience.end_date);

        return start && end ? `${start} – ${end}` : start || end || '';
    },

    markRead(id) {
        const message = this.data.messages.find((item) => item.id === id);

        if (message) {
            message.is_read = true;
            this.persist();
        }
    },

    markAllRead() {
        this.data.messages.forEach((message) => {
            message.is_read = true;
        });
        this.persist();
        this.notice = 'All sandbox messages marked as read.';
    },

    readImage(file, done) {
        if (! file || ! file.type.startsWith('image/')) {
            this.notice = 'Please choose an image file.';

            return done(null);
        }

        const reader = new FileReader();

        reader.onload = () => {
            const image = new Image();

            image.onload = () => {
                // Downscale data URLs so localStorage is not exhausted by a
                // single high-resolution photo.
                const scale = Math.min(1, 1200 / image.width, 1200 / image.height);
                const canvas = document.createElement('canvas');
                canvas.width = Math.max(1, Math.round(image.width * scale));
                canvas.height = Math.max(1, Math.round(image.height * scale));
                canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);

                return done(canvas.toDataURL('image/jpeg', 0.72));
            };
            image.onerror = () => done(reader.result);
            image.src = reader.result;
        };
        reader.onerror = () => done(null);
        reader.readAsDataURL(file);
    },

    onThumbnail(event) {
        const file = (event.target.files || [])[0];

        if (! file) {
            return;
        }

        this.readImage(file, (image) => {
            if (image) {
                this.form.thumbnail = image;
                this.notice = 'Cover preview ready (not uploaded anywhere).';
            }
        });
        event.target.value = '';
    },

    onGallery(event) {
        const files = Array.from(event.target.files || []);

        Promise.all(files.map((file) => new Promise((resolve) => this.readImage(file, resolve)))).then((images) => {
            this.form.gallery = (this.form.gallery || []).concat(images.filter(Boolean));
            this.notice = 'Gallery previews ready (not uploaded anywhere).';
        });
        event.target.value = '';
    },

    async serverLogout() {
        const body = new URLSearchParams();
        body.append('_token', this.config.csrfToken || '');

        try {
            await fetch(this.config.logoutUrl, {
                method: 'POST',
                body,
                headers: { 'X-CSRF-TOKEN': this.config.csrfToken || '' },
                credentials: 'same-origin',
                keepalive: true,
            });
        } catch (error) {
            // Navigation still clears the client-side demo session.
        }
    },

    checkExpiry() {
        if (this.expiring) {
            return;
        }

        if (! this.hasSession()) {
            void this.expire();

            return;
        }

        const remaining = Math.max(0, Math.ceil((this.expiresAt - Date.now()) / 1000));
        this.countdown = `${String(Math.floor(remaining / 60)).padStart(2, '0')}:${String(remaining % 60).padStart(2, '0')}`;
    },

    async expire() {
        if (this.expiring) {
            return;
        }

        this.expiring = true;
        window.clearInterval(this.timer);
        clearDemoStorage();

        if (! this.config.isStatic) {
            await this.serverLogout();
        }

        window.location.replace(`${this.config.loginUrl}?expired=1`);
    },

    async logout() {
        if (this.expiring) {
            return;
        }

        this.expiring = true;
        window.clearInterval(this.timer);
        clearDemoStorage();

        if (! this.config.isStatic) {
            await this.serverLogout();
        }

        window.location.replace(this.config.loginUrl);
    },
});
