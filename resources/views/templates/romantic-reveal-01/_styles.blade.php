<style>
    .template-romantic-reveal-01 {
        --rr-bg: #faf7f2;
        --rr-surface: #ffffff;
        --rr-surface-warm: #f2ece3;
        --rr-ink: #2b2523;
        --rr-muted: #6e645e;
        --rr-accent: #b8906e;
        --rr-accent-deep: #8f6b4b;
        --rr-border: rgba(43, 37, 35, 0.1);
        font-family: 'Inter', sans-serif;
        background-color: var(--rr-bg);
        color: var(--rr-ink);
        overflow-x: hidden;
    }

    .template-romantic-reveal-01 .rr-serif {
        font-family: 'Cormorant Garamond', 'Playfair Display', Georgia, serif;
    }

    .template-romantic-reveal-01 .rr-tracking {
        letter-spacing: 0.22em;
    }

    .template-romantic-reveal-01 .rr-accent {
        color: var(--rr-accent);
    }

    /* Cover & Background Photo */
    .template-romantic-reveal-01 .rr-cover {
        position: relative;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        color: #faf7f2;
        background: radial-gradient(circle at 50% 35%, #463a35 0%, #241d1b 75%);
        overflow: hidden;
    }

    .template-romantic-reveal-01 .rr-cover-bg {
        position: absolute;
        inset: 0;
        background-size: cover;
        background-position: center;
        transform: scale(1.06);
        animation: rr-kenburns 24s ease-in-out infinite alternate;
        z-index: 0;
    }

    .template-romantic-reveal-01 .rr-cover-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(
            180deg,
            rgba(24, 19, 17, 0.56) 0%,
            rgba(24, 19, 17, 0.45) 45%,
            rgba(24, 19, 17, 0.78) 100%
        );
        z-index: 1;
    }

    .template-romantic-reveal-01 .rr-cover-inner {
        position: relative;
        z-index: 2;
        max-width: 680px;
        padding: 2.5rem 1.25rem;
    }

    .template-romantic-reveal-01 .rr-guest-box {
        max-width: 380px;
        margin: 0 auto 2rem;
        padding: 1.1rem 1.5rem;
        border-radius: 0.75rem;
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.22);
        backdrop-filter: blur(8px);
    }

    .template-romantic-reveal-01 .rr-btn-open {
        background-color: var(--rr-accent);
        border-color: var(--rr-accent);
        color: #ffffff;
        border-radius: 999px;
        padding: 0.8rem 2rem;
        font-weight: 500;
        letter-spacing: 0.04em;
        transition: background-color 0.3s ease, transform 0.3s ease;
    }

    .template-romantic-reveal-01 .rr-btn-open:hover {
        background-color: var(--rr-accent-deep);
        border-color: var(--rr-accent-deep);
        color: #ffffff;
        transform: translateY(-2px);
    }

    /* Slow Staggered Cover Entrance */
    @keyframes rr-kenburns {
        from {
            transform: scale(1.02);
        }
        to {
            transform: scale(1.1);
        }
    }

    @keyframes rr-slow-fade-up {
        0% {
            opacity: 0;
            transform: translateY(24px);
            filter: blur(3px);
        }
        100% {
            opacity: 1;
            transform: translateY(0);
            filter: blur(0);
        }
    }

    .template-romantic-reveal-01 .rr-cover-el {
        opacity: 0;
        animation: rr-slow-fade-up 1.45s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        animation-delay: var(--rr-delay, 0.2s);
    }

    /* Slow Scroll & Open Reveal for Invitation Data */
    .template-romantic-reveal-01 .rr-reveal {
        opacity: 0;
        transform: translateY(28px);
        transition:
            opacity 1.3s cubic-bezier(0.22, 1, 0.36, 1),
            transform 1.3s cubic-bezier(0.22, 1, 0.36, 1);
        transition-delay: var(--rr-delay, 0s);
        will-change: opacity, transform;
    }

    .template-romantic-reveal-01 .rr-reveal.is-visible {
        opacity: 1;
        transform: translateY(0);
    }

    /* Sections & Cards */
    .template-romantic-reveal-01 .rr-section {
        padding: 4.5rem 0;
    }

    .template-romantic-reveal-01 .rr-section-warm {
        background-color: var(--rr-surface-warm);
    }

    .template-romantic-reveal-01 .rr-card {
        background-color: var(--rr-surface);
        border: 1px solid var(--rr-border);
        border-radius: 1rem;
        box-shadow: 0 12px 32px rgba(43, 37, 35, 0.05);
    }

    .template-romantic-reveal-01 .rr-divider {
        width: 64px;
        height: 1px;
        background-color: var(--rr-accent);
        margin: 1rem auto 1.5rem;
        opacity: 0.7;
    }

    .template-romantic-reveal-01 .rr-avatar {
        width: 148px;
        height: 148px;
        object-fit: cover;
        border-radius: 50%;
        border: 3px solid var(--rr-surface-warm);
        box-shadow: 0 10px 25px rgba(43, 37, 35, 0.12);
    }

    .template-romantic-reveal-01 .rr-countdown-box {
        background-color: var(--rr-surface);
        border: 1px solid var(--rr-border);
        border-radius: 0.85rem;
        padding: 1.1rem 0.75rem;
    }

    .template-romantic-reveal-01 .rr-gallery-img {
        width: 100%;
        height: 250px;
        object-fit: cover;
        border-radius: 0.85rem;
        transition: transform 0.6s ease;
    }

    .template-romantic-reveal-01 .rr-gallery-img:hover {
        transform: scale(1.02);
    }

    .template-romantic-reveal-01 .rr-closing {
        position: relative;
        color: #faf7f2;
        background: #241d1b;
        overflow: hidden;
    }

    .template-romantic-reveal-01 .rr-closing-bg {
        position: absolute;
        inset: 0;
        background-size: cover;
        background-position: center;
        opacity: 0.28;
    }

    .template-romantic-reveal-01 .rr-music-btn {
        position: fixed;
        bottom: 1.5rem;
        right: 1.5rem;
        z-index: 1040;
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background-color: var(--rr-ink);
        color: #faf7f2;
        border: 1px solid rgba(250, 247, 242, 0.25);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.22);
        display: flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.25s ease, background-color 0.25s ease;
    }

    .template-romantic-reveal-01 .rr-music-btn:hover {
        transform: scale(1.06);
        background-color: var(--rr-accent-deep);
    }

    @media (prefers-reduced-motion: reduce) {
        .template-romantic-reveal-01 .rr-cover-bg {
            animation: none;
            transform: none;
        }
        .template-romantic-reveal-01 .rr-cover-el {
            animation: none;
            opacity: 1;
            transform: none;
            filter: none;
        }
        .template-romantic-reveal-01 .rr-reveal {
            opacity: 1;
            transform: none;
            transition: none;
        }
    }
</style>
