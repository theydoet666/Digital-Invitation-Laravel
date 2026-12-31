<style>
    .template-catra-heritage-01 {
        --ch-bg: #141210;
        --ch-surface: #1d1a17;
        --ch-surface-alt: #25211d;
        --ch-ink: #f4efe6;
        --ch-muted: #b8aea0;
        --ch-gold: #d4af6a;
        --ch-gold-soft: rgba(212, 175, 106, 0.25);
        --ch-border: rgba(212, 175, 106, 0.22);
        font-family: 'Inter', sans-serif;
        background-color: var(--ch-bg);
        color: var(--ch-ink);
        overflow-x: hidden;
    }

    .template-catra-heritage-01 .ch-serif {
        font-family: 'Cormorant Garamond', 'Playfair Display', Georgia, serif;
    }

    .template-catra-heritage-01 .ch-gold {
        color: var(--ch-gold);
    }

    .template-catra-heritage-01 .ch-tracking {
        letter-spacing: 0.24em;
    }

    /* Cover with Ken Burns Slideshow */
    .template-catra-heritage-01 .ch-cover {
        position: relative;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        background: radial-gradient(circle at 50% 35%, #2b241d 0%, #110f0d 80%);
        overflow: hidden;
    }

    .template-catra-heritage-01 .ch-slide {
        position: absolute;
        inset: 0;
        background-size: cover;
        background-position: center;
        opacity: 0;
        transform: scale(1);
        transition: opacity 2.6s ease-in-out;
        z-index: 0;
    }

    .template-catra-heritage-01 .ch-slide.is-active {
        opacity: 1;
        animation: ch-kenburns 14s ease-out forwards;
    }

    @keyframes ch-kenburns {
        from { transform: scale(1); }
        to { transform: scale(1.1); }
    }

    .template-catra-heritage-01 .ch-cover-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(
            180deg,
            rgba(16, 14, 12, 0.62) 0%,
            rgba(16, 14, 12, 0.48) 45%,
            rgba(16, 14, 12, 0.88) 100%
        );
        z-index: 1;
    }

    .template-catra-heritage-01 .ch-cover-inner {
        position: relative;
        z-index: 2;
        max-width: 680px;
        padding: 3rem 1.25rem;
    }

    .template-catra-heritage-01 .ch-arch-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 92px;
        height: 112px;
        border: 1px solid var(--ch-gold-soft);
        border-radius: 50px 50px 10px 10px;
        background: rgba(20, 18, 16, 0.55);
        backdrop-filter: blur(6px);
        margin-bottom: 1.5rem;
        font-size: 1.4rem;
        letter-spacing: 0.12em;
    }

    .template-catra-heritage-01 .ch-guest-box {
        max-width: 390px;
        margin: 0 auto 2rem;
        padding: 1.15rem 1.5rem;
        border-radius: 0.75rem;
        background: rgba(29, 26, 23, 0.72);
        border: 1px solid var(--ch-border);
        backdrop-filter: blur(8px);
    }

    .template-catra-heritage-01 .ch-btn-gold {
        background: linear-gradient(135deg, #d4af6a 0%, #b58c44 100%);
        color: #141210;
        border: none;
        border-radius: 999px;
        padding: 0.82rem 2.1rem;
        font-weight: 600;
        letter-spacing: 0.05em;
        transition: transform 0.3s ease, filter 0.3s ease;
    }

    .template-catra-heritage-01 .ch-btn-gold:hover {
        transform: translateY(-2px);
        filter: brightness(1.08);
        color: #141210;
    }

    /* Staggered Entrance Animations */
    @keyframes ch-fade-up {
        from { opacity: 0; transform: translateY(24px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .template-catra-heritage-01 .ch-cover-el {
        opacity: 0;
        animation: ch-fade-up 1.25s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        animation-delay: var(--ch-delay, 0.2s);
    }

    .template-catra-heritage-01 .ch-reveal {
        opacity: 0;
        transform: translateY(26px);
        transition:
            opacity 1.15s cubic-bezier(0.22, 1, 0.36, 1),
            transform 1.15s cubic-bezier(0.22, 1, 0.36, 1);
        transition-delay: var(--ch-delay, 0s);
    }

    .template-catra-heritage-01 .ch-reveal.is-visible {
        opacity: 1;
        transform: translateY(0);
    }

    /* Sections & Cards */
    .template-catra-heritage-01 .ch-section {
        padding: 4.5rem 0;
    }

    .template-catra-heritage-01 .ch-section-alt {
        background-color: var(--ch-surface);
    }

    .template-catra-heritage-01 .ch-card {
        background-color: var(--ch-surface-alt);
        border: 1px solid var(--ch-border);
        border-radius: 1rem;
        box-shadow: 0 18px 40px rgba(0, 0, 0, 0.35);
    }

    .template-catra-heritage-01 .ch-divider {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.75rem;
        margin: 0.9rem auto 1.6rem;
        color: var(--ch-gold);
    }

    .template-catra-heritage-01 .ch-divider::before,
    .template-catra-heritage-01 .ch-divider::after {
        content: "";
        width: 44px;
        height: 1px;
        background: var(--ch-gold-soft);
    }

    .template-catra-heritage-01 .ch-portrait {
        width: 164px;
        height: 204px;
        object-fit: cover;
        border-radius: 90px 90px 14px 14px;
        border: 2px solid var(--ch-gold-soft);
        box-shadow: 0 14px 30px rgba(0, 0, 0, 0.45);
    }

    .template-catra-heritage-01 .ch-countdown-box {
        background-color: var(--ch-surface-alt);
        border: 1px solid var(--ch-border);
        border-radius: 0.85rem;
        padding: 1.1rem 0.5rem;
    }

    /* Justified-style Gallery Grid */
    .template-catra-heritage-01 .ch-gallery-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 0.85rem;
    }

    .template-catra-heritage-01 .ch-gallery-item {
        position: relative;
        overflow: hidden;
        border-radius: 0.75rem;
        border: 1px solid var(--ch-border);
        cursor: pointer;
        height: 240px;
    }

    .template-catra-heritage-01 .ch-gallery-item img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.65s ease;
    }

    .template-catra-heritage-01 .ch-gallery-item:hover img {
        transform: scale(1.06);
    }

    /* ATM Card Style */
    .template-catra-heritage-01 .ch-atm-card {
        background: linear-gradient(135deg, #27211b 0%, #171411 100%);
        border: 1px solid var(--ch-gold-soft);
        border-radius: 1rem;
        padding: 1.5rem;
        text-align: left;
    }

    /* Dark Form Styling for Shared Partials */
    .template-catra-heritage-01 .ch-card .form-label {
        color: var(--ch-ink);
    }

    .template-catra-heritage-01 .ch-card .form-control,
    .template-catra-heritage-01 .ch-card .form-select {
        background-color: #141210;
        border-color: var(--ch-border);
        color: var(--ch-ink);
    }

    .template-catra-heritage-01 .ch-card .form-control:focus,
    .template-catra-heritage-01 .ch-card .form-select:focus {
        border-color: var(--ch-gold);
        box-shadow: 0 0 0 0.2rem rgba(212, 175, 106, 0.2);
    }

    .template-catra-heritage-01 .ch-card .text-muted {
        color: var(--ch-muted) !important;
    }

    /* Lightbox & Music */
    .template-catra-heritage-01 .ch-lightbox {
        position: fixed;
        inset: 0;
        z-index: 1060;
        background: rgba(10, 9, 8, 0.92);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1.5rem;
    }

    .template-catra-heritage-01 .ch-lightbox img {
        max-width: 100%;
        max-height: 85vh;
        border-radius: 0.75rem;
        border: 1px solid var(--ch-border);
    }

    .template-catra-heritage-01 .ch-music-btn {
        position: fixed;
        bottom: 1.5rem;
        right: 1.5rem;
        z-index: 1040;
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: linear-gradient(135deg, #d4af6a 0%, #b58c44 100%);
        color: #141210;
        border: none;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.45);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    @media (prefers-reduced-motion: reduce) {
        .template-catra-heritage-01 .ch-slide.is-active {
            animation: none;
        }
        .template-catra-heritage-01 .ch-cover-el {
            animation: none;
            opacity: 1;
            transform: none;
        }
        .template-catra-heritage-01 .ch-reveal {
            opacity: 1;
            transform: none;
            transition: none;
        }
    }
</style>
