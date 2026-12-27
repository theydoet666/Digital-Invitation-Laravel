<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700&family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Great+Vibes&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">

<style>
    /* Scoped exclusively to template-editorial-dark-01 */
    body:has(.template-editorial-dark-01) {
        background-color: #000000 !important;
        color: #f5f5f5;
        margin: 0;
    }

    .template-editorial-dark-01[x-cloak],
    .template-editorial-dark-01 [x-cloak] {
        display: none !important;
    }

    .template-editorial-dark-01 {
        --ed-bg: #000000;
        --ed-surface: #111111;
        --ed-surface-soft: #161616;
        --ed-text: #ffffff;
        --ed-muted: rgba(255, 255, 255, 0.72);
        --ed-subtle: rgba(255, 255, 255, 0.48);
        --ed-border: rgba(255, 255, 255, 0.28);
        --ed-border-strong: rgba(255, 255, 255, 0.78);
        --ed-gold: #c8ad7f;
        --ed-display: 'Cinzel', 'Cormorant Garamond', Georgia, serif;
        --ed-serif: 'Cormorant Garamond', Georgia, serif;
        --ed-sans: 'Montserrat', 'Inter', system-ui, -apple-system, sans-serif;
        --ed-script: 'Great Vibes', 'Cormorant Garamond', cursive;

        background-color: var(--ed-bg);
        color: var(--ed-text);
        font-family: var(--ed-sans);
        min-height: 100vh;
        overflow-x: clip;
        position: relative;
        -webkit-font-smoothing: antialiased;
    }

    .template-editorial-dark-01 *,
    .template-editorial-dark-01 *::before,
    .template-editorial-dark-01 *::after {
        box-sizing: border-box;
    }

    .template-editorial-dark-01 .ed-font-display {
        font-family: var(--ed-display);
    }

    .template-editorial-dark-01 .ed-font-serif {
        font-family: var(--ed-serif);
    }

    .template-editorial-dark-01 .ed-font-script {
        font-family: var(--ed-script);
    }

    .template-editorial-dark-01 .ed-tracking {
        letter-spacing: 0.2em;
    }

    .template-editorial-dark-01 .ed-tracking-wide {
        letter-spacing: 0.28em;
    }

    .template-editorial-dark-01 .ed-preview-bar {
        background: rgba(17, 17, 17, 0.94);
        border-bottom: 1px solid rgba(200, 173, 127, 0.35);
        color: var(--ed-gold);
        font-size: 0.72rem;
        letter-spacing: 0.08em;
        padding: 0.5rem 0.85rem;
        position: sticky;
        text-align: center;
        top: 0;
        z-index: 1080;
    }

    /* Preloader */
    .template-editorial-dark-01 .ed-preloader {
        align-items: center;
        background-color: #000000;
        display: flex;
        flex-direction: column;
        inset: 0;
        justify-content: center;
        position: fixed;
        transition: opacity 0.5s ease, visibility 0.5s ease;
        z-index: 1200;
    }

    .template-editorial-dark-01 .ed-preloader.is-hidden {
        opacity: 0;
        pointer-events: none;
        visibility: hidden;
    }

    .template-editorial-dark-01 .ed-preloader-percent {
        color: var(--ed-gold);
        font-family: var(--ed-display);
        font-size: 2rem;
        font-weight: 400;
        letter-spacing: 0.14em;
        margin-bottom: 0.5rem;
    }

    .template-editorial-dark-01 .ed-preloader-title {
        color: var(--ed-muted);
        font-family: var(--ed-serif);
        font-size: 1.05rem;
        font-style: italic;
        letter-spacing: 0.08em;
    }

    .template-editorial-dark-01 .ed-preloader-bar {
        background: rgba(255, 255, 255, 0.14);
        height: 1px;
        margin-top: 1.25rem;
        overflow: hidden;
        width: 140px;
    }

    .template-editorial-dark-01 .ed-preloader-bar > span {
        background: var(--ed-gold);
        display: block;
        height: 100%;
        transition: width 0.15s linear;
    }

    /* Split-screen shell: clean mobile column on desktop, full width on mobile */
    .template-editorial-dark-01 .ed-shell {
        display: flex;
        min-height: 100vh;
        width: 100%;
    }

    .template-editorial-dark-01 .ed-desktop-showcase {
        display: none;
    }

    .template-editorial-dark-01 .ed-mobile-frame {
        background: var(--ed-bg);
        min-height: 100vh;
        position: relative;
        width: 100%;
    }

    @media (min-width: 992px) {
        .template-editorial-dark-01 .ed-desktop-showcase {
            align-items: center;
            background-color: #090909;
            display: flex;
            flex: 1 1 auto;
            height: 100vh;
            justify-content: center;
            overflow: hidden;
            position: sticky;
            top: 0;
        }

        .template-editorial-dark-01 .ed-desktop-showcase-bg {
            background-position: center;
            background-repeat: no-repeat;
            background-size: cover;
            filter: brightness(0.45);
            inset: 0;
            position: absolute;
            transform: scale(1.03);
        }

        .template-editorial-dark-01 .ed-desktop-showcase-overlay {
            background:
                radial-gradient(circle at center, rgba(0, 0, 0, 0.15) 0%, rgba(0, 0, 0, 0.78) 100%),
                linear-gradient(180deg, rgba(0, 0, 0, 0.4) 0%, rgba(0, 0, 0, 0.6) 100%);
            inset: 0;
            position: absolute;
        }

        .template-editorial-dark-01 .ed-desktop-showcase-content {
            color: #ffffff;
            padding: 3rem;
            position: relative;
            text-align: center;
            z-index: 2;
        }

        .template-editorial-dark-01 .ed-mobile-frame {
            border-left: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: -24px 0 64px rgba(0, 0, 0, 0.65);
            flex: 0 0 460px;
            max-width: 460px;
            width: 460px;
        }
    }

    @media (min-width: 1280px) {
        .template-editorial-dark-01 .ed-mobile-frame {
            flex: 0 0 480px;
            max-width: 480px;
            width: 480px;
        }
    }

    /* Full-screen Cover Overlay */
    .template-editorial-dark-01 .ed-cover {
        align-items: center;
        background-color: #050505;
        display: flex;
        flex-direction: column;
        inset: 0;
        justify-content: space-between;
        padding: 3.5rem 1.75rem 3.25rem;
        position: fixed;
        text-align: center;
        transition: opacity 0.65s ease, transform 0.65s ease, visibility 0.65s ease;
        z-index: 1100;
    }

    .template-editorial-dark-01 .ed-cover.is-opened {
        opacity: 0;
        pointer-events: none;
        transform: translateY(-28px);
        visibility: hidden;
    }

    @media (min-width: 992px) {
        .template-editorial-dark-01 .ed-cover {
            left: auto;
            right: 0;
            width: 460px;
        }
    }

    @media (min-width: 1280px) {
        .template-editorial-dark-01 .ed-cover {
            width: 480px;
        }
    }

    .template-editorial-dark-01 .ed-cover-bg,
    .template-editorial-dark-01 .ed-section-bg {
        background-position: center;
        background-repeat: no-repeat;
        background-size: cover;
        inset: 0;
        position: absolute;
        z-index: 0;
    }

    .template-editorial-dark-01 .ed-bg-fallback {
        background:
            radial-gradient(ellipse at 50% 25%, rgba(200, 173, 127, 0.14) 0%, rgba(18, 18, 18, 0.92) 55%, #000000 100%);
    }

    .template-editorial-dark-01 .ed-bg-overlay {
        background: linear-gradient(180deg, rgba(0, 0, 0, 0.56) 0%, rgba(0, 0, 0, 0.36) 45%, rgba(0, 0, 0, 0.84) 100%);
        inset: 0;
        position: absolute;
        z-index: 1;
    }

    .template-editorial-dark-01 .ed-bg-overlay-deep {
        background: linear-gradient(180deg, rgba(0, 0, 0, 0.72) 0%, rgba(0, 0, 0, 0.62) 50%, rgba(0, 0, 0, 0.86) 100%);
        inset: 0;
        position: absolute;
        z-index: 1;
    }

    .template-editorial-dark-01 .ed-layer {
        position: relative;
        z-index: 2;
    }

    /* Monogram Arch */
    .template-editorial-dark-01 .ed-monogram {
        align-items: center;
        display: inline-flex;
        flex-direction: column;
        height: 112px;
        justify-content: center;
        margin-bottom: 1.25rem;
        position: relative;
        width: 82px;
    }

    .template-editorial-dark-01 .ed-monogram svg {
        height: 100%;
        inset: 0;
        position: absolute;
        width: 100%;
    }

    .template-editorial-dark-01 .ed-monogram-initials {
        align-items: center;
        color: #ffffff;
        display: flex;
        flex-direction: column;
        font-family: var(--ed-display);
        font-size: 1.35rem;
        font-weight: 400;
        line-height: 1;
        position: relative;
        z-index: 1;
    }

    .template-editorial-dark-01 .ed-monogram-line {
        background: rgba(255, 255, 255, 0.8);
        height: 1px;
        margin: 0.35rem 0;
        width: 24px;
    }

    .template-editorial-dark-01 .ed-cover-title {
        color: #ffffff;
        font-family: var(--ed-display);
        font-size: clamp(1.65rem, 6vw, 2.15rem);
        font-weight: 400;
        letter-spacing: 0.14em;
        line-height: 1.25;
        margin: 0 0 0.5rem;
        text-transform: uppercase;
    }

    .template-editorial-dark-01 .ed-cover-date {
        color: rgba(255, 255, 255, 0.88);
        font-size: 0.72rem;
        font-weight: 400;
        letter-spacing: 0.28em;
        text-transform: uppercase;
    }

    .template-editorial-dark-01 .ed-guest-label {
        color: rgba(255, 255, 255, 0.76);
        font-size: 0.65rem;
        letter-spacing: 0.2em;
        margin-bottom: 0.35rem;
        text-transform: uppercase;
    }

    .template-editorial-dark-01 .ed-guest-name {
        color: #ffffff;
        font-size: 1.1rem;
        font-weight: 500;
        letter-spacing: 0.04em;
        margin-bottom: 1.35rem;
    }

    /* Buttons */
    .template-editorial-dark-01 .ed-btn-outline {
        background: rgba(0, 0, 0, 0.24);
        border: 1px solid rgba(255, 255, 255, 0.85);
        border-radius: 4px;
        color: #ffffff;
        cursor: pointer;
        display: inline-flex;
        font-family: var(--ed-sans);
        font-size: 0.7rem;
        font-weight: 500;
        gap: 0.5rem;
        justify-content: center;
        letter-spacing: 0.2em;
        padding: 0.78rem 1.75rem;
        text-decoration: none;
        text-transform: uppercase;
        transition: background-color 0.25s ease, color 0.25s ease, border-color 0.25s ease;
        align-items: center;
    }

    .template-editorial-dark-01 .ed-btn-outline:hover,
    .template-editorial-dark-01 .ed-btn-outline:focus-visible {
        background: #ffffff;
        border-color: #ffffff;
        color: #000000;
    }

    .template-editorial-dark-01 .ed-btn-outline-sm {
        font-size: 0.64rem;
        letter-spacing: 0.16em;
        padding: 0.55rem 1.2rem;
    }

    .template-editorial-dark-01 .ed-divider {
        background: rgba(255, 255, 255, 0.48);
        height: 1px;
        margin: 1.75rem auto;
        width: 100%;
    }

    .template-editorial-dark-01 .ed-divider-short {
        background: rgba(255, 255, 255, 0.5);
        height: 1px;
        margin: 1.25rem auto;
        width: 64px;
    }

    /* Sections */
    .template-editorial-dark-01 .ed-section {
        background-color: var(--ed-bg);
        overflow: hidden;
        padding: 4.25rem 1.65rem;
        position: relative;
        text-align: center;
    }

    .template-editorial-dark-01 .ed-section-photo {
        background-color: #0a0a0a;
        overflow: hidden;
        padding: 4.5rem 1.65rem;
        position: relative;
        text-align: center;
    }

    .template-editorial-dark-01 .ed-section-title {
        color: #ffffff;
        font-family: var(--ed-display);
        font-size: 1.65rem;
        font-weight: 400;
        letter-spacing: 0.14em;
        line-height: 1.25;
        margin: 0 0 0.75rem;
        text-transform: uppercase;
    }

    /* Hero Slideshow */
    .template-editorial-dark-01 .ed-hero {
        align-items: flex-end;
        background-color: #050505;
        display: flex;
        justify-content: center;
        min-height: 92svh;
        overflow: hidden;
        padding: 3.5rem 1.5rem 4.25rem;
        position: relative;
        text-align: center;
    }

    .template-editorial-dark-01 .ed-hero-slide {
        background-position: center;
        background-repeat: no-repeat;
        background-size: cover;
        inset: 0;
        opacity: 0;
        position: absolute;
        transform: scale(1.04);
        transition: opacity 1.6s ease, transform 5s ease;
        z-index: 0;
    }

    .template-editorial-dark-01 .ed-hero-slide.is-active {
        opacity: 1;
        transform: scale(1);
    }

    .template-editorial-dark-01 .ed-hero-name {
        color: #ffffff;
        font-family: var(--ed-serif);
        font-size: clamp(2.4rem, 10vw, 3.25rem);
        font-weight: 400;
        letter-spacing: 0.04em;
        line-height: 1.1;
        margin: 0 0 0.55rem;
    }

    .template-editorial-dark-01 .ed-hero-date {
        color: rgba(255, 255, 255, 0.9);
        font-size: 0.78rem;
        font-weight: 400;
        letter-spacing: 0.34em;
    }

    /* Quote Section */
    .template-editorial-dark-01 .ed-quote-mark {
        color: rgba(255, 255, 255, 0.92);
        display: inline-block;
        margin-bottom: 1.1rem;
    }

    .template-editorial-dark-01 .ed-quote-text {
        color: rgba(255, 255, 255, 0.9);
        font-family: var(--ed-serif);
        font-size: 1.18rem;
        font-style: italic;
        font-weight: 400;
        line-height: 1.7;
        margin: 0 auto 1.25rem;
        max-width: 360px;
    }

    .template-editorial-dark-01 .ed-quote-source {
        color: var(--ed-gold);
        font-size: 0.68rem;
        font-weight: 500;
        letter-spacing: 0.24em;
        text-transform: uppercase;
    }

    /* Couple Full-Bleed Portrait Cards */
    .template-editorial-dark-01 .ed-couple-card {
        align-items: flex-end;
        background-color: #0b0b0b;
        display: flex;
        justify-content: center;
        min-height: 540px;
        overflow: hidden;
        padding: 3.5rem 1.65rem 3rem;
        position: relative;
        text-align: center;
    }

    .template-editorial-dark-01 .ed-couple-card + .ed-couple-card {
        border-top: 1px solid rgba(255, 255, 255, 0.08);
    }

    .template-editorial-dark-01 .ed-couple-role {
        color: var(--ed-gold);
        font-size: 0.64rem;
        letter-spacing: 0.28em;
        margin-bottom: 0.4rem;
        text-transform: uppercase;
    }

    .template-editorial-dark-01 .ed-couple-name {
        color: #ffffff;
        font-family: var(--ed-serif);
        font-size: 1.85rem;
        font-weight: 500;
        line-height: 1.2;
        margin: 0 0 0.75rem;
    }

    .template-editorial-dark-01 .ed-couple-meta {
        color: rgba(255, 255, 255, 0.85);
        font-size: 0.78rem;
        line-height: 1.65;
        margin-bottom: 0.9rem;
    }

    .template-editorial-dark-01 .ed-ig-link {
        align-items: center;
        border: 1px solid rgba(255, 255, 255, 0.42);
        border-radius: 999px;
        color: #ffffff;
        display: inline-flex;
        font-size: 0.72rem;
        gap: 0.4rem;
        letter-spacing: 0.06em;
        padding: 0.35rem 0.9rem;
        text-decoration: none;
        transition: border-color 0.2s ease, background-color 0.2s ease, color 0.2s ease;
    }

    .template-editorial-dark-01 .ed-ig-link:hover {
        background: #ffffff;
        border-color: #ffffff;
        color: #000000;
    }

    /* Countdown */
    .template-editorial-dark-01 .ed-countdown {
        display: grid;
        gap: 0.5rem;
        grid-template-columns: repeat(4, 1fr);
        margin: 1.75rem auto 0;
        max-width: 340px;
    }

    .template-editorial-dark-01 .ed-countdown-item {
        background: rgba(0, 0, 0, 0.36);
        border: 1px solid rgba(255, 255, 255, 0.24);
        border-radius: 4px;
        padding: 0.75rem 0.25rem;
    }

    .template-editorial-dark-01 .ed-countdown-value {
        color: #ffffff;
        font-family: var(--ed-display);
        font-size: 1.35rem;
        line-height: 1.1;
    }

    .template-editorial-dark-01 .ed-countdown-label {
        color: rgba(255, 255, 255, 0.7);
        font-size: 0.58rem;
        letter-spacing: 0.14em;
        margin-top: 0.25rem;
        text-transform: uppercase;
    }

    /* Love Story */
    .template-editorial-dark-01 .ed-story-item {
        border-left: 1px solid rgba(200, 173, 127, 0.45);
        padding: 0 0 1.75rem 1.25rem;
        position: relative;
        text-align: left;
    }

    .template-editorial-dark-01 .ed-story-item::before {
        background: var(--ed-gold);
        border-radius: 50%;
        content: '';
        height: 7px;
        left: -4px;
        position: absolute;
        top: 6px;
        width: 7px;
    }

    .template-editorial-dark-01 .ed-story-item:last-child {
        padding-bottom: 0;
    }

    /* Justified-style Alternating Gallery */
    .template-editorial-dark-01 .ed-gallery-grid {
        display: grid;
        gap: 10px;
        grid-template-columns: repeat(2, 1fr);
    }

    .template-editorial-dark-01 .ed-gallery-item {
        aspect-ratio: 3 / 4;
        background: #141414;
        border: 0;
        cursor: pointer;
        display: block;
        overflow: hidden;
        padding: 0;
        position: relative;
        width: 100%;
    }

    .template-editorial-dark-01 .ed-gallery-item.is-wide {
        aspect-ratio: 16 / 10;
        grid-column: span 2;
    }

    .template-editorial-dark-01 .ed-gallery-item img {
        display: block;
        height: 100%;
        object-fit: cover;
        transition: transform 0.55s ease, filter 0.35s ease;
        width: 100%;
    }

    .template-editorial-dark-01 .ed-gallery-item:hover img {
        filter: brightness(1.06);
        transform: scale(1.04);
    }

    /* Lightbox */
    .template-editorial-dark-01 .ed-lightbox {
        align-items: center;
        background: rgba(0, 0, 0, 0.96);
        display: flex;
        flex-direction: column;
        inset: 0;
        justify-content: center;
        padding: 1.5rem;
        position: fixed;
        z-index: 1300;
    }

    .template-editorial-dark-01 .ed-lightbox-top {
        align-items: center;
        color: rgba(255, 255, 255, 0.85);
        display: flex;
        font-size: 0.78rem;
        justify-content: space-between;
        left: 0;
        letter-spacing: 0.14em;
        padding: 1rem 1.25rem;
        position: absolute;
        right: 0;
        top: 0;
    }

    .template-editorial-dark-01 .ed-lightbox-btn {
        align-items: center;
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.25);
        border-radius: 50%;
        color: #ffffff;
        cursor: pointer;
        display: inline-flex;
        height: 40px;
        justify-content: center;
        transition: background-color 0.2s ease;
        width: 40px;
    }

    .template-editorial-dark-01 .ed-lightbox-btn:hover {
        background: rgba(255, 255, 255, 0.22);
    }

    .template-editorial-dark-01 .ed-lightbox img {
        max-height: 76vh;
        max-width: min(92vw, 900px);
        object-fit: contain;
    }

    .template-editorial-dark-01 .ed-lightbox-caption {
        color: var(--ed-muted);
        font-family: var(--ed-serif);
        font-size: 1rem;
        margin-top: 0.85rem;
        text-align: center;
    }

    /* Underline Inputs (matching reference minimal RSVP & Wish forms) */
    .template-editorial-dark-01 .ed-field {
        margin-bottom: 1.25rem;
        text-align: left;
    }

    .template-editorial-dark-01 .ed-label {
        color: rgba(255, 255, 255, 0.8);
        display: block;
        font-size: 0.62rem;
        font-weight: 500;
        letter-spacing: 0.2em;
        margin-bottom: 0.35rem;
        text-transform: uppercase;
    }

    .template-editorial-dark-01 .ed-input,
    .template-editorial-dark-01 .ed-textarea {
        background: transparent;
        border: 0;
        border-bottom: 1px solid rgba(255, 255, 255, 0.55);
        border-radius: 0;
        color: #ffffff;
        font-family: var(--ed-sans);
        font-size: 0.85rem;
        outline: none;
        padding: 0.55rem 0;
        transition: border-color 0.2s ease;
        width: 100%;
    }

    .template-editorial-dark-01 .ed-input::placeholder,
    .template-editorial-dark-01 .ed-textarea::placeholder {
        color: rgba(255, 255, 255, 0.4);
        font-size: 0.78rem;
    }

    .template-editorial-dark-01 .ed-input:focus,
    .template-editorial-dark-01 .ed-textarea:focus {
        border-bottom-color: var(--ed-gold);
    }

    .template-editorial-dark-01 .ed-input.is-invalid,
    .template-editorial-dark-01 .ed-textarea.is-invalid {
        border-bottom-color: #f87171;
    }

    .template-editorial-dark-01 .ed-error {
        color: #fca5a5;
        font-size: 0.7rem;
        margin-top: 0.35rem;
    }

    .template-editorial-dark-01 .ed-alert-success {
        background: rgba(200, 173, 127, 0.14);
        border: 1px solid rgba(200, 173, 127, 0.48);
        border-radius: 4px;
        color: #f5ebd6;
        font-size: 0.78rem;
        line-height: 1.5;
        margin-bottom: 1.25rem;
        padding: 0.75rem 0.95rem;
        text-align: left;
    }

    .template-editorial-dark-01 .ed-alert-danger {
        background: rgba(239, 68, 68, 0.16);
        border: 1px solid rgba(248, 113, 113, 0.45);
        border-radius: 4px;
        color: #fecaca;
        font-size: 0.75rem;
        margin-bottom: 1rem;
        padding: 0.65rem 0.85rem;
        text-align: left;
    }

    .template-editorial-dark-01 .ed-radio-grid {
        display: grid;
        gap: 0.65rem;
        grid-template-columns: repeat(2, 1fr);
        margin-top: 0.45rem;
    }

    .template-editorial-dark-01 .ed-radio-pill input {
        opacity: 0;
        position: absolute;
        width: 1px;
    }

    .template-editorial-dark-01 .ed-radio-pill label {
        border: 1px solid rgba(255, 255, 255, 0.35);
        border-radius: 4px;
        color: rgba(255, 255, 255, 0.8);
        cursor: pointer;
        display: block;
        font-size: 0.7rem;
        letter-spacing: 0.12em;
        padding: 0.6rem 0.5rem;
        text-align: center;
        text-transform: uppercase;
        transition: all 0.2s ease;
    }

    .template-editorial-dark-01 .ed-radio-pill input:checked + label {
        background: rgba(255, 255, 255, 0.92);
        border-color: #ffffff;
        color: #000000;
        font-weight: 600;
    }

    /* Virtual Dark ATM Cards */
    .template-editorial-dark-01 .ed-atm-card {
        background: linear-gradient(145deg, #171717 0%, #0b0b0b 100%);
        border: 1px solid rgba(255, 255, 255, 0.34);
        border-radius: 12px;
        margin-bottom: 1rem;
        overflow: hidden;
        padding: 1.45rem 1.35rem;
        position: relative;
        text-align: left;
    }

    .template-editorial-dark-01 .ed-atm-card::before,
    .template-editorial-dark-01 .ed-atm-card::after {
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 50%;
        content: '';
        height: 180px;
        pointer-events: none;
        position: absolute;
        width: 180px;
    }

    .template-editorial-dark-01 .ed-atm-card::before {
        left: -70px;
        top: -90px;
    }

    .template-editorial-dark-01 .ed-atm-card::after {
        bottom: -95px;
        right: -55px;
    }

    .template-editorial-dark-01 .ed-atm-bank {
        color: #ffffff;
        font-family: var(--ed-display);
        font-size: 1.05rem;
        font-weight: 600;
        letter-spacing: 0.12em;
        text-transform: uppercase;
    }

    .template-editorial-dark-01 .ed-atm-label {
        color: rgba(255, 255, 255, 0.56);
        font-size: 0.58rem;
        letter-spacing: 0.2em;
        margin-bottom: 0.15rem;
        text-transform: uppercase;
    }

    .template-editorial-dark-01 .ed-atm-number {
        color: #ffffff;
        font-family: var(--ed-sans);
        font-size: 1.15rem;
        font-weight: 500;
        letter-spacing: 0.14em;
        margin-bottom: 0.85rem;
    }

    .template-editorial-dark-01 .ed-atm-holder {
        color: rgba(255, 255, 255, 0.92);
        font-size: 0.78rem;
        font-weight: 500;
        letter-spacing: 0.12em;
        text-transform: uppercase;
    }

    /* Wedding Wish Container */
    .template-editorial-dark-01 .ed-wish-box {
        background: rgba(10, 10, 10, 0.72);
        backdrop-filter: blur(6px);
        border: 1px solid rgba(255, 255, 255, 0.42);
        border-radius: 10px;
        padding: 1.5rem 1.25rem;
        text-align: left;
    }

    .template-editorial-dark-01 .ed-wish-count {
        border-bottom: 1px solid rgba(255, 255, 255, 0.16);
        color: rgba(255, 255, 255, 0.82);
        font-size: 0.72rem;
        font-weight: 500;
        letter-spacing: 0.14em;
        margin-bottom: 1.25rem;
        padding-bottom: 0.75rem;
        text-transform: uppercase;
    }

    .template-editorial-dark-01 .ed-comment-item {
        border-top: 1px solid rgba(255, 255, 255, 0.12);
        padding: 0.95rem 0;
    }

    .template-editorial-dark-01 .ed-comment-author {
        color: #ffffff;
        font-size: 0.8rem;
        font-weight: 600;
        letter-spacing: 0.03em;
    }

    .template-editorial-dark-01 .ed-comment-body {
        color: rgba(255, 255, 255, 0.82);
        font-size: 0.78rem;
        line-height: 1.55;
        margin: 0.35rem 0;
        white-space: pre-line;
        word-break: break-word;
    }

    .template-editorial-dark-01 .ed-comment-time {
        color: rgba(255, 255, 255, 0.5);
        font-size: 0.66rem;
    }

    .template-editorial-dark-01 .ed-pagination {
        align-items: center;
        border-top: 1px solid rgba(255, 255, 255, 0.12);
        display: flex;
        flex-wrap: wrap;
        gap: 0.45rem;
        justify-content: center;
        margin-top: 0.5rem;
        padding-top: 1rem;
    }

    .template-editorial-dark-01 .ed-page-btn {
        background: transparent;
        border: 1px solid rgba(255, 255, 255, 0.25);
        border-radius: 3px;
        color: rgba(255, 255, 255, 0.8);
        cursor: pointer;
        font-size: 0.68rem;
        min-width: 28px;
        padding: 0.3rem 0.55rem;
        transition: all 0.2s ease;
    }

    .template-editorial-dark-01 .ed-page-btn:disabled {
        cursor: not-allowed;
        opacity: 0.35;
    }

    .template-editorial-dark-01 .ed-page-btn.is-active {
        border-color: var(--ed-gold);
        color: var(--ed-gold);
        font-weight: 600;
    }

    /* Closing Footer */
    .template-editorial-dark-01 .ed-closing {
        align-items: flex-end;
        background-color: #050505;
        display: flex;
        justify-content: center;
        min-height: 82svh;
        overflow: hidden;
        padding: 4rem 1.75rem 3.25rem;
        position: relative;
        text-align: center;
    }

    .template-editorial-dark-01 .ed-closing-script {
        color: #ffffff;
        font-family: var(--ed-script);
        font-size: clamp(2.8rem, 11vw, 3.6rem);
        font-weight: 400;
        line-height: 1.1;
        margin-bottom: 0.75rem;
    }

    /* Floating Music Toggle */
    .template-editorial-dark-01 .ed-music-btn {
        align-items: center;
        background: rgba(15, 15, 15, 0.88);
        border: 1.5px solid var(--ed-gold);
        border-radius: 50%;
        bottom: 1.25rem;
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.55);
        color: var(--ed-gold);
        cursor: pointer;
        display: inline-flex;
        font-size: 1.05rem;
        height: 44px;
        justify-content: center;
        position: fixed;
        right: 1.25rem;
        transition: transform 0.25s ease, background-color 0.25s ease;
        width: 44px;
        z-index: 1090;
    }

    .template-editorial-dark-01 .ed-music-btn:hover {
        background: rgba(30, 30, 30, 0.95);
        transform: scale(1.06);
    }

    .template-editorial-dark-01 .ed-music-btn.is-playing i {
        animation: edSpin 5s linear infinite;
    }

    @keyframes edSpin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }

    /* Scroll Reveal Animations */
    .template-editorial-dark-01 .ed-reveal {
        opacity: 0;
        transform: translateY(22px);
        transition: opacity 0.8s ease, transform 0.8s ease;
    }

    .template-editorial-dark-01 .ed-reveal-zoom {
        opacity: 0;
        transform: scale(0.94);
        transition: opacity 0.8s ease, transform 0.8s ease;
    }

    .template-editorial-dark-01 .ed-reveal.is-visible,
    .template-editorial-dark-01 .ed-reveal-zoom.is-visible {
        opacity: 1;
        transform: none;
    }

    @media (prefers-reduced-motion: reduce) {
        .template-editorial-dark-01 .ed-reveal,
        .template-editorial-dark-01 .ed-reveal-zoom {
            opacity: 1;
            transform: none;
            transition: none;
        }
        .template-editorial-dark-01 .ed-hero-slide,
        .template-editorial-dark-01 .ed-music-btn.is-playing i {
            animation: none;
            transition: none;
        }
    }
</style>
