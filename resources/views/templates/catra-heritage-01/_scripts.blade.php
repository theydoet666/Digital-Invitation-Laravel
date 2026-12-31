<script>
function catraHeritagePlayer(targetIso, isPreviewMode, slideCount) {
    return {
        opened: Boolean(isPreviewMode),
        playing: false,
        activeSlide: 0,
        lightboxUrl: null,
        days: 0,
        hours: 0,
        minutes: 0,
        seconds: 0,
        observer: null,

        init() {
            this.updateCountdown();
            setInterval(() => this.updateCountdown(), 1000);

            if (slideCount > 1) {
                setInterval(() => {
                    this.activeSlide = (this.activeSlide + 1) % slideCount;
                }, 5000);
            }

            if (this.opened) {
                this.$nextTick(() => this.setupRevealObserver(true));
            }
        },

        openInvitation() {
            this.opened = true;
            if (this.$refs.bgMusic) {
                this.$refs.bgMusic.play().then(() => {
                    this.playing = true;
                }).catch(() => {
                    this.playing = false;
                });
            }
            this.$nextTick(() => {
                this.setupRevealObserver(false);
                document.getElementById('invitation-content')?.scrollIntoView({ behavior: 'smooth' });
            });
        },

        setupRevealObserver(immediatePreview) {
            const targets = document.querySelectorAll('.template-catra-heritage-01 .ch-reveal');
            if (!targets.length) return;

            if (immediatePreview || !('IntersectionObserver' in window)) {
                targets.forEach((el) => el.classList.add('is-visible'));
                return;
            }

            if (this.observer) {
                this.observer.disconnect();
            }

            this.observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        this.observer.unobserve(entry.target);
                    }
                });
            }, {
                threshold: 0.12,
                rootMargin: '0px 0px -35px 0px',
            });

            targets.forEach((el) => this.observer.observe(el));
        },

        toggleMusic() {
            if (!this.$refs.bgMusic) return;
            if (this.playing) {
                this.$refs.bgMusic.pause();
                this.playing = false;
            } else {
                this.$refs.bgMusic.play().then(() => {
                    this.playing = true;
                }).catch(() => {});
            }
        },

        updateCountdown() {
            const target = new Date(targetIso).getTime();
            const now = Date.now();
            const diff = Math.max(0, target - now);
            this.days = Math.floor(diff / (1000 * 60 * 60 * 24));
            this.hours = Math.floor((diff / (1000 * 60 * 60)) % 24);
            this.minutes = Math.floor((diff / (1000 * 60)) % 60);
            this.seconds = Math.floor((diff / 1000) % 60);
        },

        copyText(text) {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text);
            }
        }
    };
}
</script>
