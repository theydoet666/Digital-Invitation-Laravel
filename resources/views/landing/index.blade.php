@extends('layouts.app')

@section('title', config('app.name', 'Digital Invitation') . ' — Undangan Pernikahan Digital Elegan')

@section('content')
{{-- 1. Hero Section --}}
<section class="py-5 bg-forest text-light">
    <div class="container py-lg-5">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="badge rounded-pill border border-warning text-gold px-3 py-2 mb-3">
                    <i class="bi bi-stars me-1"></i> Undangan Pernikahan Digital SaaS
                </span>
                <h1 class="display-4 font-serif fw-bold mb-3">
                    Bagikan Momen Bahagia dengan Undangan Digital yang Elegan
                </h1>
                <p class="lead text-white-50 mb-4">
                    Pilih template pilihan, isi data mempelai &amp; acara melalui form yang praktis, kelola daftar tamu personal, dan pantau RSVP secara real-time dalam satu URL unik.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="btn btn-gold btn-lg px-4">
                        <i class="bi bi-magic me-2"></i>Buat Undangan Sekarang
                    </a>
                    <a href="#template" class="btn btn-outline-light btn-lg px-4">
                        <i class="bi bi-grid me-2"></i>Lihat Template
                    </a>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card di-card bg-warm text-dark">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="font-serif fw-bold fs-5 text-primary">Contoh Tautan Undangan</span>
                            <span class="badge bg-success-subtle text-success">Live URL</span>
                        </div>
                        <div class="p-3 rounded-3 bg-white border mb-3 small">
                            <div class="text-muted mb-1">URL Publik</div>
                            <code class="text-primary fw-semibold">domain.com/andi-sari</code>
                            <hr class="my-2">
                            <div class="text-muted mb-1">Tautan Personal Tamu</div>
                            <code class="text-primary">domain.com/andi-sari?to=TOKEN_UNIK</code>
                        </div>
                        <div class="row g-2 text-center small">
                            <div class="col-4">
                                <div class="p-2 bg-white rounded border">
                                    <i class="bi bi-phone text-gold fs-5 d-block"></i>
                                    Mobile-First
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-2 bg-white rounded border">
                                    <i class="bi bi-calendar-check text-gold fs-5 d-block"></i>
                                    RSVP Tamu
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-2 bg-white rounded border">
                                    <i class="bi bi-gift text-gold fs-5 d-block"></i>
                                    Digital Gift
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- 2. Manfaat --}}
<section id="manfaat" class="py-5 bg-white">
    <div class="container py-lg-4">
        <x-section-heading
            eyebrow="Mengapa Digital Invitation"
            title="Praktis, Rapi, dan Siap Dibagikan"
            subtitle="Dirancang agar calon pengantin dapat menyiapkan undangan profesional tanpa kemampuan pemrograman."
        />
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card di-card h-100 bg-warm">
                    <div class="card-body p-4">
                        <i class="bi bi-ui-checks-grid fs-2 text-gold mb-3 d-inline-block"></i>
                        <h3 class="h5 font-serif fw-bold">Editor Form Terstruktur</h3>
                        <p class="text-muted small mb-0">Cukup isi form data mempelai, jadwal acara, cerita cinta, galeri, dan rekening hadiah tanpa pusing mengatur tata letak.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card di-card h-100 bg-warm">
                    <div class="card-body p-4">
                        <i class="bi bi-person-badge fs-2 text-gold mb-3 d-inline-block"></i>
                        <h3 class="h5 font-serif fw-bold">Tautan Personal Tamu</h3>
                        <p class="text-muted small mb-0">Setiap tamu mendapatkan tautan unik bertoken acak sehingga nama tamu tampil personal saat undangan dibuka.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card di-card h-100 bg-warm">
                    <div class="card-body p-4">
                        <i class="bi bi-graph-up-arrow fs-2 text-gold mb-3 d-inline-block"></i>
                        <h3 class="h5 font-serif fw-bold">Rekap RSVP &amp; Ucapan</h3>
                        <p class="text-muted small mb-0">Pantau konfirmasi kehadiran, jumlah tamu, dan moderasi ucapan doa dari satu dashboard yang mudah dipahami.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- 3. Cara Kerja --}}
<section id="cara-kerja" class="py-5 bg-warm">
    <div class="container py-lg-4">
        <x-section-heading
            eyebrow="Cara Kerja"
            title="Empat Langkah Mudah Menuju Hari Bahagia"
        />
        <div class="row g-4">
            @php
                $steps = [
                    ['num' => '01', 'title' => 'Daftar Akun', 'desc' => 'Buat akun customer secara gratis dan masuk ke dashboard Anda.'],
                    ['num' => '02', 'title' => 'Pilih Template & Paket', 'desc' => 'Tentukan desain undangan yang sesuai dengan tema pernikahan Anda.'],
                    ['num' => '03', 'title' => 'Isi Data & Preview', 'desc' => 'Lengkapi data mempelai, acara, galeri, dan pratinjau sebelum terbit.'],
                    ['num' => '04', 'title' => 'Terbitkan & Bagikan', 'desc' => 'Publikasikan ke URL unik dan kirim tautan personal ke seluruh tamu.'],
                ];
            @endphp
            @foreach ($steps as $step)
                <div class="col-sm-6 col-lg-3">
                    <div class="card di-card h-100">
                        <div class="card-body p-4">
                            <span class="font-serif fs-3 fw-bold text-gold d-block mb-2">{{ $step['num'] }}</span>
                            <h3 class="h6 font-serif fw-bold mb-2">{{ $step['title'] }}</h3>
                            <p class="text-muted small mb-0">{{ $step['desc'] }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- 4. Galeri Template (Dinamis dari DB) --}}
<section id="template" class="py-5 bg-white" x-data="{ activeCategory: 'all' }">
    <div class="container py-lg-4">
        <x-section-heading
            eyebrow="Katalog Desain"
            title="Galeri Template Undangan"
            subtitle="Template responsif yang dirancang khusus untuk kenyamanan tampilan di ponsel maupun desktop."
        />

        @if ($categories->isNotEmpty())
            <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
                <button type="button"
                        class="btn btn-sm"
                        :class="activeCategory === 'all' ? 'btn-primary' : 'btn-outline-primary'"
                        @click="activeCategory = 'all'">
                    Semua
                </button>
                @foreach ($categories as $category)
                    <button type="button"
                            class="btn btn-sm"
                            :class="activeCategory === '{{ $category->slug }}' ? 'btn-primary' : 'btn-outline-primary'"
                            @click="activeCategory = '{{ $category->slug }}'">
                        {{ $category->name }}
                    </button>
                @endforeach
            </div>
        @endif

        @if ($templates->isEmpty())
            <x-empty-state
                icon="bi-layout-text-window-reverse"
                title="Template belum tersedia"
                message="Template undangan akan segera ditambahkan oleh tim kami."
            />
        @else
            <div class="row g-4">
                @foreach ($templates as $template)
                    <div class="col-md-6 col-lg-4"
                         x-show="activeCategory === 'all' || activeCategory === '{{ $template->category?->slug }}'"
                         x-transition>
                        <div class="card di-card h-100 overflow-hidden">
                            <div class="di-template-thumb position-relative">
                                @if ($template->thumbnail_path)
                                    <img src="{{ asset('storage/' . $template->thumbnail_path) }}" alt="{{ $template->name }}" class="w-100 h-100 object-fit-cover">
                                @else
                                    <div class="text-center p-4">
                                        <i class="bi bi-envelope-paper-heart fs-1 d-block mb-2"></i>
                                        <span class="font-serif fs-5">{{ $template->name }}</span>
                                    </div>
                                @endif
                                @if ($template->is_featured)
                                    <span class="badge bg-warning text-dark position-absolute top-0 end-0 m-3">Featured</span>
                                @endif
                            </div>
                            <div class="card-body p-4 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-center mb-2 small">
                                    <span class="text-muted">{{ $template->category?->name ?? 'Umum' }}</span>
                                    @if ($template->minimumPackage)
                                        <span class="badge bg-light text-primary border">Min: {{ $template->minimumPackage->name }}</span>
                                    @endif
                                </div>
                                <h3 class="h5 font-serif fw-bold mb-2">{{ $template->name }}</h3>
                                <p class="text-muted small flex-grow-1 mb-3">{{ $template->description }}</p>
                                <a href="{{ route('register') }}" class="btn btn-outline-primary btn-sm w-100">
                                    Gunakan Template
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- 5. Fitur Platform --}}
<section id="fitur" class="py-5 bg-warm">
    <div class="container py-lg-4">
        <x-section-heading
            eyebrow="Fitur Lengkap"
            title="Semua yang Dibutuhkan dalam Satu Undangan"
        />
        <div class="row g-3">
            @php
                $features = [
                    ['icon' => 'bi-clock-history', 'title' => 'Countdown Acara', 'desc' => 'Hitung mundur otomatis menuju hari pernikahan.'],
                    ['icon' => 'bi-geo-alt', 'title' => 'Integrasi Google Maps', 'desc' => 'Tautan langsung menuju lokasi akad dan resepsi.'],
                    ['icon' => 'bi-images', 'title' => 'Galeri Foto', 'desc' => 'Tampilkan momen prewedding dengan batas sesuai paket.'],
                    ['icon' => 'bi-music-note-beamed', 'title' => 'Musik Latar', 'desc' => 'Musik otomatis diputar setelah tamu membuka undangan.'],
                    ['icon' => 'bi-chat-heart', 'title' => 'Ucapan & Moderasi', 'desc' => 'Tampilkan ucapan terbaik dengan kontrol moderasi penuh.'],
                    ['icon' => 'bi-wallet2', 'title' => 'Digital Gift', 'desc' => 'Informasi rekening atau amplop digital yang aman.'],
                ];
            @endphp
            @foreach ($features as $item)
                <div class="col-md-6 col-lg-4">
                    <div class="p-3 bg-white rounded-3 shadow-sm h-100 d-flex align-items-start gap-3">
                        <div class="rounded-2 bg-forest text-gold p-2 px-3 flex-shrink-0">
                            <i class="bi {{ $item['icon'] }} fs-5"></i>
                        </div>
                        <div>
                            <h3 class="h6 font-serif fw-bold mb-1">{{ $item['title'] }}</h3>
                            <p class="text-muted small mb-0">{{ $item['desc'] }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- 6. Paket Harga (Dinamis dari DB) --}}
<section id="paket" class="py-5 bg-white">
    <div class="container py-lg-4">
        <x-section-heading
            eyebrow="Paket Berlangganan"
            title="Pilih Paket yang Sesuai Kebutuhan"
            subtitle="Harga, durasi masa aktif, dan kuota fitur dikelola langsung dari sistem."
        />

        @if ($packages->isEmpty())
            <x-empty-state
                icon="bi-box-seam"
                title="Paket belum tersedia"
                message="Informasi paket akan segera ditampilkan."
            />
        @else
            <div class="row g-4 justify-content-center">
                @foreach ($packages as $package)
                    @php
                        $isHighlighted = $package->slug === 'premium';
                        $featureMap = $package->features->pluck('feature_value', 'feature_key');
                    @endphp
                    <div class="col-md-6 col-lg-4">
                        <div class="card di-card h-100 {{ $isHighlighted ? 'border border-2 border-gold' : '' }}">
                            <div class="card-body p-4 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h3 class="h4 font-serif fw-bold mb-0">{{ $package->name }}</h3>
                                    @if ($isHighlighted)
                                        <span class="badge btn-gold">Populer</span>
                                    @endif
                                </div>
                                <p class="text-muted small mb-3">{{ $package->description }}</p>
                                <div class="mb-4">
                                    <span class="display-6 font-serif fw-bold text-primary">
                                        @if ((float) $package->price <= 0)
                                            Gratis
                                        @else
                                            Rp {{ number_format((float) $package->price, 0, ',', '.') }}
                                        @endif
                                    </span>
                                    @if ($package->duration_days)
                                        <span class="text-muted small">/ {{ $package->duration_days }} hari</span>
                                    @endif
                                </div>

                                <ul class="list-unstyled small d-flex flex-column gap-2 mb-4 flex-grow-1">
                                    <li><i class="bi bi-check2 text-success me-2"></i>Maks. {{ $featureMap['max_invitations'] ?? '1' }} undangan</li>
                                    <li><i class="bi bi-check2 text-success me-2"></i>Maks. {{ $featureMap['max_guests'] ?? '25' }} tamu</li>
                                    <li><i class="bi bi-check2 text-success me-2"></i>Maks. {{ $featureMap['max_gallery'] ?? '3' }} foto galeri</li>
                                    <li>
                                        <i class="bi {{ ($featureMap['music'] ?? '0') === '1' ? 'bi-check2 text-success' : 'bi-x text-muted' }} me-2"></i>
                                        Musik Latar
                                    </li>
                                    <li>
                                        <i class="bi {{ ($featureMap['digital_gift'] ?? '0') === '1' ? 'bi-check2 text-success' : 'bi-x text-muted' }} me-2"></i>
                                        Digital Gift
                                    </li>
                                    <li>
                                        <i class="bi {{ ($featureMap['qr_code'] ?? '0') === '1' ? 'bi-check2 text-success' : 'bi-x text-muted' }} me-2"></i>
                                        QR Code Tamu
                                    </li>
                                </ul>

                                <a href="{{ route('register') }}" class="btn {{ $isHighlighted ? 'btn-gold' : 'btn-primary' }} w-100">
                                    Pilih {{ $package->name }}
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- 7. FAQ --}}
<section id="faq" class="py-5 bg-warm">
    <div class="container py-lg-4">
        <x-section-heading
            eyebrow="Pertanyaan Umum"
            title="FAQ"
        />
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="accordion" id="landingFaq">
                    <div class="accordion-item border-0 mb-2 shadow-sm rounded overflow-hidden">
                        <h3 class="accordion-header">
                            <button class="accordion-button fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                Apakah saya perlu keahlian coding untuk membuat undangan?
                            </button>
                        </h3>
                        <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#landingFaq">
                            <div class="accordion-body small text-muted">
                                Tidak. Anda cukup mengisi form data mempelai, acara, galeri, dan memilih template yang tersedia.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item border-0 mb-2 shadow-sm rounded overflow-hidden">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                Bagaimana cara membagikan undangan dengan nama tamu personal?
                            </button>
                        </h3>
                        <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#landingFaq">
                            <div class="accordion-body small text-muted">
                                Di menu Daftar Tamu, sistem menghasilkan tautan unik dengan token acak untuk setiap tamu yang Anda tambahkan.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item border-0 shadow-sm rounded overflow-hidden">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                Bagaimana proses pembayaran paket berbayar?
                            </button>
                        </h3>
                        <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#landingFaq">
                            <div class="accordion-body small text-muted">
                                Pembayaran awal dilakukan melalui transfer manual dengan mengunggah bukti transfer pada dashboard untuk diverifikasi admin.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- 8. CTA Registrasi --}}
<section class="py-5 bg-forest text-light text-center">
    <div class="container py-lg-3">
        <h2 class="font-serif fw-bold display-6 mb-3">Siap Membuat Undangan Pernikahan Anda?</h2>
        <p class="text-white-50 mx-auto mb-4" style="max-width: 560px;">
            Mulai buat draft undangan sekarang dan lihat pratinjaunya sebelum diterbitkan kepada tamu.
        </p>
        <a href="{{ route('register') }}" class="btn btn-gold btn-lg px-5">
            Daftar Akun Gratis
        </a>
    </div>
</section>
@endsection
