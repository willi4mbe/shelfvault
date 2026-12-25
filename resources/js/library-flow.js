const DRAG_THRESHOLD = 6;

/** Shelf view: slide through the covers, the one in the centre faces you. Tap a cover to bring it forward, again to open it. */
export function libraryFlow() {
    return {
        active: -1,
        pressed: null,
        dragged: false,
        frame: null,
        items: [],
        title: '',
        meta: '',
        href: '',

        init() {
            this.items = [...this.$refs.track.children];
            this.active = Math.min(2, Math.floor((this.items.length - 1) / 2));
            this.describe();

            // Also runs when the view becomes visible and when the cover size changes.
            const observer = new ResizeObserver(() => {
                if (this.$refs.track.clientWidth > 0) {
                    this.goTo(this.active, false);
                    this.draw();
                }
            });
            observer.observe(this.$refs.track);
            observer.observe(this.items[0]);
        },

        queue() {
            this.frame ??= requestAnimationFrame(() => {
                this.frame = null;
                this.draw();
            });
        },

        draw() {
            const track = this.$refs.track;
            const centre = track.scrollLeft + track.clientWidth / 2;
            const slot = this.items[0].offsetWidth;

            if (slot === 0) {
                return;
            }

            const offsets = this.items.map((item) => (item.offsetLeft + slot / 2 - centre) / slot);

            this.items.forEach((item, index) => {
                const turn = Math.max(-1, Math.min(1, offsets[index]));
                item.style.setProperty('--turn', turn.toFixed(3));
                item.style.setProperty('--away', Math.abs(turn).toFixed(3));
                item.style.zIndex = String(1000 - Math.round(Math.abs(offsets[index]) * 10));
            });

            const nearest = this.nearest(offsets);

            if (nearest !== this.active) {
                this.active = nearest;
                this.describe();
            }
        },

        nearest(offsets) {
            return offsets.reduce((best, offset, index) => (Math.abs(offset) < Math.abs(offsets[best]) ? index : best), 0);
        },

        describe() {
            const { title, meta } = this.items[this.active].dataset;
            this.title = title;
            this.meta = meta;
            this.href = this.items[this.active].href;
        },

        goTo(index, smooth = true) {
            const track = this.$refs.track;
            const item = this.items[Math.max(0, Math.min(this.items.length - 1, index))];
            const still = !smooth || window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            track.scrollTo({
                left: item.offsetLeft + item.offsetWidth / 2 - track.clientWidth / 2,
                behavior: still ? 'instant' : 'smooth',
            });
        },

        // A side cover comes forward first; the one already in front opens its page.
        pick(event, index) {
            const front = event.detail === 0 ? this.active : this.pressed;

            if (this.dragged || index !== front) {
                event.preventDefault();
            }

            if (!this.dragged && index !== front) {
                this.goTo(index);
            }
        },

        focus(event, index) {
            if (event.target.matches(':focus-visible')) {
                this.goTo(index);
            }
        },

        // Fingers and trackpads already scroll natively; this gives the mouse the same gesture.
        grab(event) {
            this.pressed = this.active;
            this.dragged = false;

            if (event.pointerType !== 'mouse' || event.button !== 0) {
                return;
            }

            const track = this.$refs.track;
            const startX = event.clientX;
            const startScroll = track.scrollLeft;

            const move = (moveEvent) => {
                const distance = moveEvent.clientX - startX;

                if (Math.abs(distance) > DRAG_THRESHOLD) {
                    this.dragged = true;
                    track.classList.add('is-dragging');
                }

                if (this.dragged) {
                    track.scrollLeft = startScroll - distance;
                }
            };
            const stop = () => {
                window.removeEventListener('pointermove', move);
                window.removeEventListener('pointerup', stop);
                window.removeEventListener('pointercancel', stop);

                if (this.dragged) {
                    this.draw();
                    this.goTo(this.active);
                    // Snapping back on too early would cut the slide short.
                    setTimeout(() => track.classList.remove('is-dragging'), 450);
                }

                // The click that ends a drag must not open a page.
                setTimeout(() => { this.dragged = false; });
            };

            window.addEventListener('pointermove', move);
            window.addEventListener('pointerup', stop);
            window.addEventListener('pointercancel', stop);
        },
    };
}
