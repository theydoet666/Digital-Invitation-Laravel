<script>
function invitationPlayer(targetIso) {
    return {
        opened: @json(!empty($isPreview)),
        playing: false,
        days: 0,
        hours: 0,
        minutes: 0,
        seconds: 0,
        init() {
            this.updateCountdown();
            setInterval(() => this.updateCountdown(), 1000);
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
                document.getElementById('invitation-content')?.scrollIntoView({ behavior: 'smooth' });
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
