// Direktif v-reveal: elemen muncul dengan animasi saat masuk layar.
export default {
    mounted(el) {
        el.classList.add('reveal');

        if (!('IntersectionObserver' in window)) {
            el.classList.add('is-visible');
            return;
        }

        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.12 }
        );

        observer.observe(el);
        el._revealObserver = observer;
    },

    unmounted(el) {
        el._revealObserver?.disconnect();
    },
};
