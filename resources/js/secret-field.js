const HIDE_AFTER_MS = 30000;

/** Shows a saved API key on demand. The key is only ever held in memory, never in the page source. */
export function secretField({ revealUrl, removeUrl, messages }) {
    return {
        value: '',
        password: '',
        asking: false,
        busy: false,
        removed: false,
        copied: false,
        error: '',
        timer: null,

        init() {
            this.onLeave = () => this.hide();
            window.addEventListener('pagehide', this.onLeave);
        },

        destroy() {
            window.removeEventListener('pagehide', this.onLeave);
            this.hide();
        },

        hide() {
            clearTimeout(this.timer);
            this.value = '';
            this.password = '';
            this.asking = false;
            this.copied = false;
        },

        async request(url, method, body = {}) {
            const response = await fetch(url, {
                method,
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                },
                body: JSON.stringify(body),
            });

            return { status: response.status, data: await response.json().catch(() => ({})) };
        },

        async toggle() {
            if (this.value !== '' || this.asking) {
                this.hide();
                this.error = '';

                return;
            }

            await this.reveal();
        },

        async reveal() {
            if (this.busy) {
                return;
            }

            this.busy = true;
            this.error = '';

            try {
                const { status, data } = await this.request(revealUrl, 'POST', this.password === '' ? {} : { secret_password: this.password });

                if (status === 200) {
                    this.hide();
                    this.value = data.value;
                    this.timer = setTimeout(() => this.hide(), HIDE_AFTER_MS);
                } else if (status === 423) {
                    this.asking = true;
                    this.$nextTick(() => this.$refs.password?.focus());
                } else {
                    this.password = '';
                    this.error = status === 422 ? messages.wrongPassword : status === 429 ? messages.tooMany : messages.failed;
                }
            } catch {
                this.error = messages.failed;
            } finally {
                this.busy = false;
            }
        },

        async copy() {
            try {
                await navigator.clipboard.writeText(this.value);
                this.copied = true;
            } catch {
                this.$refs.value?.select();
            }
        },

        async remove() {
            if (this.busy || ! window.confirm(messages.confirmRemove)) {
                return;
            }

            this.busy = true;
            this.error = '';

            try {
                const { status } = await this.request(removeUrl, 'DELETE');

                if (status === 200) {
                    this.hide();
                    this.removed = true;
                } else {
                    this.error = messages.failed;
                }
            } catch {
                this.error = messages.failed;
            } finally {
                this.busy = false;
            }
        },
    };
}
