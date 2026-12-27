<script>
function editorialDarkInvitation(config) {
    return {
        loading: !config.skipPreloader,
        loadPercent: config.skipPreloader ? 100 : 12,
        opened: Boolean(config.startOpened),
        playing: false,
        activeSlide: 0,
        slidesCount: Number(config.slidesCount || 0),
        days: '00',
        hours: '00',
        minutes: '00',
        seconds: '00',
        copiedIndex: null,
        galleryItems: Array.isArray(config.galleryItems) ? config.galleryItems : [],
        lightboxOpen: false,
        lightboxIndex: 0,
        comments: Array.isArray(config.comments) ? config.comments : [],
        commentPage: 1,
        commentsPerPage: 5,
        _countdownTimer: null,
        _slideTimer: null,

        init() {
            this.startPreloader();
            this.updateCountdown();
            this._countdownTimer = setInterval(() => this.updateCountdown(), 1000);

            if (this.slidesCount > 1) {
                this._slideTimer = setInterval(() => {
                    this.activeSlide = (this.activeSlide + 1) % this.slidesCount;
                }, 4800);
            }

            if (this.opened) {
                this.$nextTick(() => this.observeReveals());
            }

            window.addEventListener('keydown', (event) => {
                if (!this.lightboxOpen) return;
                if (event.key === 'Escape') this.closeLightbox();
                if (event.key === 'ArrowRight') this.nextPhoto();
                if (event.key === 'ArrowLeft') this.prevPhoto();
            });
        },

        startPreloader() {
            if (!this.loading) return;
            const steps = [38, 67, 89, 100];
            let i = 0;
            const tick = () => {
                if (i >= steps.length) {
                    setTimeout(() => { this.loading = false; }, 220);
                    return;
                }
                this.loadPercent = steps[i++];
                setTimeout(tick, 140);
            };
            setTimeout(tick, 120);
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
                this.observeReveals();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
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
            const target = new Date(config.countdownTarget).getTime();
            if (Number.isNaN(target)) return;
            const diff = Math.max(0, target - Date.now());
            const pad = (n) => String(Math.floor(n)).padStart(2, '0');
            this.days = pad(diff / (1000 * 60 * 60 * 24));
            this.hours = pad((diff / (1000 * 60 * 60)) % 24);
            this.minutes = pad((diff / (1000 * 60)) % 60);
            this.seconds = pad((diff / 1000) % 60);
        },

        copyAccount(number, idx) {
            const onCopied = () => {
                this.copiedIndex = idx;
                setTimeout(() => {
                    if (this.copiedIndex === idx) this.copiedIndex = null;
                }, 2200);
            };

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(String(number)).then(onCopied).catch(() => this.fallbackCopy(number, onCopied));
            } else {
                this.fallbackCopy(number, onCopied);
            }
        },

        fallbackCopy(text, callback) {
            const input = document.createElement('textarea');
            input.value = String(text);
            input.setAttribute('readonly', '');
            input.style.position = 'fixed';
            input.style.left = '-9999px';
            document.body.appendChild(input);
            input.select();
            try {
                document.execCommand('copy');
                callback();
            } finally {
                document.body.removeChild(input);
            }
        },

        openLightbox(index) {
            if (!this.galleryItems.length) return;
            this.lightboxIndex = index;
            this.lightboxOpen = true;
        },

        closeLightbox() {
            this.lightboxOpen = false;
        },

        nextPhoto() {
            if (!this.galleryItems.length) return;
            this.lightboxIndex = (this.lightboxIndex + 1) % this.galleryItems.length;
        },

        prevPhoto() {
            if (!this.galleryItems.length) return;
            this.lightboxIndex = (this.lightboxIndex - 1 + this.galleryItems.length) % this.galleryItems.length;
        },

        get currentPhoto() {
            return this.galleryItems[this.lightboxIndex] || null;
        },

        get totalCommentPages() {
            return Math.max(1, Math.ceil(this.comments.length / this.commentsPerPage));
        },

        get pagedComments() {
            const start = (this.commentPage - 1) * this.commentsPerPage;
            return this.comments.slice(start, start + this.commentsPerPage);
        },

        goToCommentPage(page) {
            const next = Math.min(Math.max(1, page), this.totalCommentPages);
            this.commentPage = next;
        },

        observeReveals() {
            const nodes = this.$el.querySelectorAll('.ed-reveal, .ed-reveal-zoom');
            if (!('IntersectionObserver' in window)) {
                nodes.forEach((node) => node.classList.add('is-visible'));
                return;
            }
            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.14 });
            nodes.forEach((node) => observer.observe(node));
        },
    };
}
</script>
