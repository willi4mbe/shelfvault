const DRAG_THRESHOLD = 6;

/** Shelf view: slide along a plank, tap a case to take it out, tap its cover to open the page. */
export function libraryShelf() {
    return {
        openId: null,
        dragged: false,

        close() {
            this.openId = null;
        },

        toggle(id, element) {
            if (this.dragged) {
                return;
            }

            this.openId = this.openId === id ? null : id;

            if (this.openId !== null) {
                const instant = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const box = element.closest('.library-case');
                const plank = box.parentElement;

                // Wait for the case to widen, so its cover is centred rather than its spine.
                setTimeout(() => plank.scrollTo({
                    left: plank.scrollLeft + box.getBoundingClientRect().left - plank.getBoundingClientRect().left - (plank.clientWidth - box.offsetWidth) / 2,
                    behavior: instant ? 'auto' : 'smooth',
                }), instant ? 0 : 340);
            }
        },

        // Fingers already scroll natively; this gives the mouse the same gesture.
        grab(event) {
            this.dragged = false;

            if (event.pointerType !== 'mouse' || event.button !== 0) {
                return;
            }

            const plank = event.currentTarget;
            const startX = event.clientX;
            const startScroll = plank.scrollLeft;

            const move = (moveEvent) => {
                const distance = moveEvent.clientX - startX;

                if (Math.abs(distance) > DRAG_THRESHOLD) {
                    this.dragged = true;
                    plank.classList.add('is-dragging');
                }

                if (this.dragged) {
                    plank.scrollLeft = startScroll - distance;
                }
            };
            const block = (clickEvent) => {
                if (this.dragged) {
                    clickEvent.preventDefault();
                    clickEvent.stopPropagation();
                }
            };
            const stop = () => {
                window.removeEventListener('pointermove', move);
                window.removeEventListener('pointerup', stop);
                window.removeEventListener('pointercancel', stop);
                plank.classList.remove('is-dragging');
                setTimeout(() => {
                    plank.removeEventListener('click', block, true);
                    this.dragged = false;
                });
            };

            plank.addEventListener('click', block, true);
            window.addEventListener('pointermove', move);
            window.addEventListener('pointerup', stop);
            window.addEventListener('pointercancel', stop);
        },
    };
}
