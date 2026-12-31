<style>
    .template-nattaya-romantic-01 {
        --nr-bg: #faf6f0;
        --nr-surface: #ffffff;
        --nr-surface-sage: #eef2ec;
        --nr-ink: #2f352e;
        --nr-muted: #676d65;
        --nr-sage: #4c5d4a;
        --nr-terracotta: #b87356;
        --nr-border: rgba(76, 93, 74, 0.14);
        font-family: 'Inter', sans-serif;
        background-color: var(--nr-bg);
        color: var(--nr-ink);
        overflow-x: hidden;
    }

    .template-nattaya-romantic-01 .nr-serif {
        font-family: 'Playfair Display', 'Cormorant Garamond', Georgia, serif;
    }

    .template-nattaya-romantic-01 .nr-tracking {
        letter-spacing: 0.2em;
    }

    .template-nattaya-romantic-01 .nr-accent {
        color: var(--nr-terracotta);
    }

    .template-nattaya-romantic-01 .nr-sage {
        color: var(--nr-sage);
    }

    /* Cover */
    .template-nattaya-romantic-01 .nr-cover {
        position: relative;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        color: #ffffff;
        background: linear-gradient(155deg, #4c5d4a 0%, #2f352e 100%);
        overflow: hidden;
    }

    .template-nattaya-romantic-01 .nr-cover-bg {
        position: absolute;
        inset: 0;
        background-size: cover;
        background-position: center;
        z-index: 0;
    }

    .template-nattaya-romantic-01 .nr-cover-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(
            180deg,
            rgba(47, 53, 46, 0.5) 0%,
            rgba(47, 53, 46, 0.42) 45%,
            rgba(47, 53, 46, 0.78) 100%
        );
        z-index: 1;
    }

    .template-nattaya-romantic-01 .nr-cover-inner {
        position: relative;
        z-index: 2;
        max-width: 680px;
        padding: 3rem 1.25rem;
    }

    .template-nattaya-romantic-01 .nr-guest-box {
        max-width: 380px;
        margin: 0 auto 2rem;
        padding: 1.1rem 1.5rem;
        border-radius: 0.85rem;
        background: rgba(250, 246, 240, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.28);
        backdrop-filter: blur(8px);
    }

    .template-nattaya-romantic-01 .nr-btn-open {
        background-color: var(--nr-terracotta);
        border: none;
        color: #ffffff;
        border-radius: 999px;
        padding: 0.82rem 2.1rem;
        font-weight: 500;
        letter-spacing: 0.04em;
        transition: transform 0.3s ease, background-color 0.3s ease;
    }

    .template-nattaya-romantic-01 .nr-btn-open:hover {
        background-color: #9e5f45;
        color: #ffffff;
        transform: translateY(-2px);
    }

    /* Animations: fadeInDown, fadeInUp, zoomIn */
    @keyframes nr-fade-down {
        from { opacity: 0; transform: translateY(-20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    @keyframes nr-fade-up {
        from { opacity: 0; transform: translateY(24px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .template-nattaya-romantic-01 .nr-cover-down {
        opacity: 0;
        animation: nr-fade-down 1.15s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        animation-delay: var(--nr-delay, 0.2s);
    }

    .template-nattaya-romantic-01 .nr-cover-up {
        opacity: 0;
        animation: nr-fade-up 1.2s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        animation-delay: var(--nr-delay, 0.4s);
    }

    .template-nattaya-romantic-01 .nr-reveal {
        opacity: 0;
        transform: translateY(26px);
        transition:
            opacity 1.1s cubic-bezier(0.22, 1, 0.36, 1),
            transform 1.1s cubic-bezier(0.22, 1, 0.36, 1);
        transition-delay: var(--nr-delay, 0s);
    }

    .template-nattaya-romantic-01 .nr-reveal.nr-zoom {
        transform: scale(0.94);
    }

    .template-nattaya-romantic-01 .nr-reveal.is-visible {
        opacity: 1;
        transform: translateY(0) scale(1);
    }

    /* Sections & Tilted Polaroid Frames */
    .template-nattaya-romantic-01 .nr-section {
        padding: 4.5rem 0;
    }

    .template-nattaya-romantic-01 .nr-section-sage {
        background-color: var(--nr-surface-sage);
    }

    .template-nattaya-romantic-01 .nr-card {
        background-color: var(--nr-surface);
        border: 1px solid var(--nr-border);
        border-radius: 1rem;
        box-shadow: 0 12px 30px rgba(47, 53, 46, 0.06);
    }

    .template-nattaya-romantic-01 .nr-polaroid {
        display: inline-block;
        background: #ffffff;
        padding: 0.65rem 0.65rem 1.4rem;
        border-radius: 0.35rem;
        box-shadow: 0 14px 28px rgba(47, 53, 46, 0.14);
        margin-bottom: 1.25rem;
        transition: transform 0.45s ease;
    }

    .template-nattaya-romantic-01 .nr-polaroid-left {
        transform: rotate(-3deg);
    }

    .template-nattaya-romantic-01 .nr-polaroid-right {
        transform: rotate(3deg);
    }

    .template-nattaya-romantic-01 .nr-polaroid:hover {
        transform: rotate(0deg) scale(1.02);
    }

    .template-nattaya-romantic-01 .nr-polaroid img {
        width: 170px;
        height: 195px;
        object-fit: cover;
        border-radius: 0.2rem;
    }

    .template-nattaya-romantic-01 .nr-divider {
        width: 56px;
        height: 2px;
        background: var(--nr-terracotta);
        margin: 0.9rem auto 1.5rem;
        opacity: 0.65;
    }

    .template-nattaya-romantic-01 .nr-countdown-box {
        background-color: var(--nr-surface);
        border: 1px solid var(--nr-border);
        border-radius: 0.85rem;
        padding: 1.05rem 0.5rem;
    }

    /* Step-by-Step Story */
    .template-nattaya-romantic-01 .nr-step-num {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background-color: var(--nr-sage);
        color: #ffffff;
        font-size: 0.85rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    /* Justified Gallery */
    .template-nattaya-romantic-01 .nr-gallery-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 0.85rem;
    }

    .template-nattaya-romantic-01 .nr-gallery-item {
        overflow: hidden;
        border-radius: 0.75rem;
        cursor: pointer;
        height: 235px;
        box-shadow: 0 8px 20px rgba(47, 53, 46, 0.08);
    }

    .template-nattaya-romantic-01 .nr-gallery-item img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.6s ease;
    }

    .template-nattaya-romantic-01 .nr-gallery-item:hover img {
        transform: scale(1.05);
    }

    .template-nattaya-romantic-01 .nr-lightbox {
        position: fixed;
        inset: 0;
        z-index: 1060;
        background: rgba(28, 32, 27, 0.9);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1.5rem;
    }

    .template-nattaya-romantic-01 .nr-lightbox img {
        max-width: 100%;
        max-height: 85vh;
        border-radius: 0.65rem;
    }

    .template-nattaya-romantic-01 .nr-music-btn {
        position: fixed;
        bottom: 1.5rem;
        right: 1.5rem;
        z-index: 1040;
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background-color: var(--nr-sage);
        color: #ffffff;
        border: none;
        box-shadow: 0 10px 25px rgba(47, 53, 46, 0.25);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    @media (prefers-reduced-motion: reduce) {
        .template-nattaya-romantic-01 .nr-cover-down,
        .template-nattaya-romantic-01 .nr-cover-up {
            animation: none;
            opacity: 1;
            transform: none;
        }
        .template-nattaya-romantic-01 .nr-reveal {
            opacity: 1;
            transform: none;
            transition: none;
        }
    }
</style>
