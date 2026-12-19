<?php
$message_sent = false;
$error = '';
$name = '';
$email = '';
$subject = '';
$message = '';

$env_file = __DIR__ . '/.env';
if (is_readable($env_file)) {
    $env_values = parse_ini_file($env_file, false, INI_SCANNER_RAW);
    if (is_array($env_values)) {
        foreach (['TURNSTILE_SITE_KEY', 'TURNSTILE_SECRET_KEY'] as $env_key) {
            $current_value = getenv($env_key);
            if (($current_value === false || trim($current_value) === '') && isset($env_values[$env_key]) && is_string($env_values[$env_key])) {
                $env_value = trim($env_values[$env_key]);
                if ($env_value !== '') {
                    putenv($env_key . '=' . $env_value);
                    $_ENV[$env_key] = $env_value;
                    $_SERVER[$env_key] = $env_value;
                }
            }
        }
    }
}
$turnstile_site_key = (string) (getenv('TURNSTILE_SITE_KEY') ?: '');
$turnstile_secret_key = (string) (getenv('TURNSTILE_SECRET_KEY') ?: '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_value = static function (string $key): string {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    };
    $name = $post_value('name');
    $email = $post_value('email');
    $subject = $post_value('subject');
    $message = $post_value('message');
    $token = $post_value('cf-turnstile-response');

    if ($name === '' || $email === '' || $subject === '' || $message === '') {
        $error = 'All fields are required.';
    } elseif (strlen($name) > 200 || strlen($subject) > 200 || strlen($message) > 10000) {
        $error = 'Please shorten your message and try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($token === '' || $turnstile_site_key === '' || $turnstile_secret_key === '') {
        $error = 'Human verification is unavailable. Please try again later.';
    } else {
        $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
        $response = false;
        $http_status = 0;
        if ($ch !== false) {
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => [
                    'secret' => $turnstile_secret_key,
                    'response' => $token,
                    'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
                ],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 10,
            ]);
            $response = curl_exec($ch);
            $http_status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
        }
        $verification = is_string($response) ? json_decode($response, true) : null;

        if ($http_status !== 200 || !is_array($verification) || empty($verification['success'])) {
            $error = 'Human verification failed or could not be reached. Please try again.';
        } else {
            $safe_subject = preg_replace('/[\r\n]+/', ' ', $subject);
            $email_subject = 'Tick@Geek Contact Form: ' . $safe_subject;
            $email_body = "Name: {$name}\nEmail: {$email}\n\nMessage:\n{$message}";
            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
            $headers .= "From: Tick@Geek <noreply@tickageek.store>\r\n";
            $headers .= "Reply-To: {$email}\r\n";

            if (mail('admin@tickageek.store', $email_subject, $email_body, $headers)) {
                $message_sent = true;
                $name = $email = $subject = $message = '';
            } else {
                $error = 'Unable to send your message right now. Please try again later.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Custom Software Development | Tick@Geek</title>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <meta name="description"
          content="Tick@Geek builds custom software, web applications, SaaS platforms, WordPress websites, and mobile apps for businesses.">

    <link rel="canonical" href="https://tickageek.store/">

    <!-- Open Graph -->
    <meta property="og:title"
          content="Custom Software Development | Tick@Geek">
    <meta property="og:description"
          content="Helping businesses grow through custom software and web development.">
    <meta property="og:image"
          content="https://tickageek.store/images/og-image.png">
    <meta property="og:url"
          content="https://tickageek.store/">

    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image">
    
    
    <link rel="icon" href="images/favicon.ico" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    

    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-7863745722661609"
     crossorigin="anonymous"></script>

    <style>
        :root {
            --ink: #101828;
            --muted: #667085;
            --brand: #315efb;
            --brand-dark: #6847e8;
            --line: #e7eaf1;
            --surface: #f6f8fc;
            --navy: #091226;
        }

        html { scroll-behavior: smooth; scroll-padding-top: 88px; }
        body {
            color: var(--ink);
            background: #fff;
            font-family: Inter, "Segoe UI", system-ui, sans-serif;
            line-height: 1.65;
            -webkit-font-smoothing: antialiased;
        }
        a { text-decoration: none; }
        :focus-visible { outline: 3px solid #f5a623; outline-offset: 4px; }

        .navbar {
            min-height: 82px;
            background: rgba(9, 18, 38, .92);
            border-bottom: 1px solid rgba(255,255,255,.09);
            backdrop-filter: blur(16px);
        }
        .navbar-brand { gap: .3rem; font-size: 1.45rem; font-weight: 750; letter-spacing: -.04em; }
        .navbar-brand .text-primary { color: #aebeff !important; }
        .logo-sm { width: 48px; height: 48px; object-fit: contain; }
        .navbar-nav { gap: .25rem; }
        .navbar .nav-link {
            padding: .55rem .85rem !important;
            border-radius: 999px;
            color: #cbd5e1;
            font-size: .94rem;
            transition: color .2s ease, background .2s ease;
        }
        .navbar .nav-link:hover, .navbar .nav-link:focus-visible {
            color: #fff;
            background: rgba(255,255,255,.1);
        }
        .navbar .nav-contact { color:#fff; background:linear-gradient(110deg,var(--brand),var(--brand-dark)); }
        .navbar .nav-contact:hover { color:#fff; background:#526ff0; }

        .hero {
            position: relative;
            display: flex;
            align-items: center;
            min-height: min(820px, 94svh);
            padding: 132px 0 92px;
            overflow: hidden;
            isolation: isolate;
            background: var(--navy) url('images/hero-background-desktop.webp') center/cover no-repeat;
        }
        .hero-overlay {
            position: absolute;
            z-index: -1;
            inset: 0;
            background: linear-gradient(90deg, rgba(5,12,29,.97) 0%, rgba(5,12,29,.91) 43%, rgba(5,12,29,.5) 76%, rgba(5,12,29,.3) 100%);
        }
        .hero .container { position: relative; }
        .hero-copy { max-width: 680px; }
        .hero-eyebrow, .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: .55rem;
            margin-bottom: 1.25rem;
            color: #aebeff;
            font-size: .78rem;
            font-weight: 750;
            letter-spacing: .14em;
            text-transform: uppercase;
        }
        .hero-eyebrow::before {
            width: 8px; height: 8px; border-radius: 50%;
            background: #8bafff; box-shadow: 0 0 18px #668cff; content: "";
        }
        .hero h1 {
            max-width: 720px;
            margin: 0;
            color: #fff;
            font-size: clamp(3.25rem, 7.2vw, 6.3rem);
            font-weight: 800;
            letter-spacing: -.065em;
            line-height: .99;
        }
        .gradient-text {
            display: block;
            padding: .08em 0 .12em;
            background: linear-gradient(90deg, #8db4ff, #b49aff 85%);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .hero p {
            max-width: 590px;
            margin: 1.7rem 0 0;
            color: #c5cfdf;
            font-size: clamp(1.05rem, 1.7vw, 1.22rem);
            line-height: 1.75;
        }
        .hero-actions { margin-top: 2rem !important; }
        .btn-primary-custom, .btn-outline-custom {
            display: inline-flex;
            min-height: 52px;
            align-items: center;
            justify-content: center;
            gap: .55rem;
            padding: .8rem 1.35rem;
            border: 1px solid transparent;
            border-radius: 12px;
            font-weight: 700;
            transition: transform .2s ease, box-shadow .2s ease, background .2s ease;
        }
        .btn-primary-custom {
            color: #fff;
            background: linear-gradient(110deg, var(--brand), var(--brand-dark));
            box-shadow: 0 10px 28px rgba(49,94,251,.28);
        }
        .btn-primary-custom:hover { color: #fff; transform: translateY(-2px); box-shadow: 0 14px 32px rgba(49,94,251,.38); }
        .btn-outline-custom { color: #fff; border-color: rgba(255,255,255,.27); background: rgba(255,255,255,.045); }
        .btn-outline-custom:hover { color: #fff; border-color: rgba(255,255,255,.65); background: rgba(255,255,255,.1); }
        .hero-points { display:flex; flex-wrap:wrap; gap:.65rem 1.35rem; margin-top:2rem; color:#d1d9e8; font-size:.9rem; }
        .hero-points span { display:inline-flex; align-items:center; gap:.45rem; }
        .hero-points i { color:#91adff; }

        .section { padding: clamp(68px, 8vw, 112px) 0; }
        .section.bg-light { background: var(--surface) !important; }
        .section-heading { max-width: 710px; margin: 0 auto 3rem; }
        .eyebrow { margin-bottom: .65rem; color: var(--brand); }
        .section-title { margin-bottom: .8rem; color: var(--ink); font-size: clamp(2rem, 4vw, 3.15rem); font-weight: 780; letter-spacing: -.055em; line-height: 1.12; }
        .section-heading p, .section-intro { color: var(--muted); font-size: 1.05rem; }

        .feature-card, .service-card, .process-card, .tech-card {
            height: 100%;
            border: 1px solid var(--line);
            border-radius: 20px;
            background: #fff;
            box-shadow: 0 8px 28px rgba(16,24,40,.045);
            transition: transform .25s ease, box-shadow .25s ease, border-color .25s ease;
        }
        .feature-card, .service-card { padding: clamp(24px, 3vw, 34px); }
        .feature-card:hover, .service-card:hover, .process-card:hover, .tech-card:hover {
            transform: translateY(-5px);
            border-color: #cbd5ff;
            box-shadow: 0 18px 44px rgba(32,55,110,.11);
        }
        .feature-card h4, .service-card h4 { margin: 0 0 .65rem; font-size: 1.12rem; font-weight: 720; letter-spacing: -.02em; }
        .feature-card p, .service-card p { margin: 0; color: var(--muted); }
        .icon, .service-icon {
            display: grid;
            width: 54px; height: 54px;
            place-items: center;
            margin-bottom: 1.35rem;
            border: 1px solid #e2e9ff;
            border-radius: 16px;
            color: var(--brand);
            background: linear-gradient(145deg, #eff4ff, #f5f1ff);
            font-size: 1.45rem;
        }
        .service-icon { font-size: 1.35rem; }

        .project-card {
            overflow: hidden;
            border: 1px solid var(--line);
            border-radius: 22px;
            background: #fff;
            box-shadow: 0 18px 54px rgba(20,33,66,.09);
        }
        .project-card img {
            display: block;
            width: 100%;
            aspect-ratio: 16 / 8.5;
            object-fit: contain;
            background: #eef1f7;
        }
        .project-card .card-body { display:flex; min-height:200px; flex-direction:column; align-items:center; padding: clamp(24px, 4vw, 38px); }
        .project-card h4 { margin-bottom:.6rem; font-size:clamp(1.3rem, 2.5vw, 1.8rem); font-weight:750; letter-spacing:-.04em; }
        .project-card p { max-width:680px; color:var(--muted); }
        .project-card .btn { margin-top:auto; }
        .carousel-control-prev, .carousel-control-next { width:9%; opacity:1; }
        .carousel-control-prev-icon, .carousel-control-next-icon {
            width:44px; height:44px; border:1px solid rgba(255,255,255,.25); border-radius:50%;
            background-color:rgba(9,18,38,.7); background-size:45%; box-shadow:0 5px 18px rgba(0,0,0,.18);
        }

        .process-card { position:relative; padding:26px 18px 24px; text-align:center; }
        .process-number { position:absolute; top:14px; right:16px; color:#aeb8ca; font-size:.78rem; font-weight:800; }
        .process-icon { display:grid; width:62px; height:62px; place-items:center; margin:8px auto 18px; border-radius:18px; color:var(--brand); background:#eff3ff; font-size:1.65rem; transition:transform .2s ease; }
        .process-card:hover .process-icon { transform:scale(1.07); color:#fff; background:linear-gradient(135deg,var(--brand),var(--brand-dark)); }
        .process-card h5 { margin-bottom:.5rem; font-size:1rem; font-weight:750; }
        .process-card p { margin:0; color:var(--muted); font-size:.88rem; line-height:1.55; }

        .tech-card { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:.75rem; min-height:145px; padding:22px 12px; }
        .tech-card i { color:var(--brand); font-size:2.1rem; transition:transform .2s ease; }
        .tech-card span { color:#344054; font-size:.93rem; font-weight:680; }
        .tech-card:hover i { transform:scale(1.1); }

        .about-img { width:100%; max-width:280px; height:auto; border:5px solid #fff; border-radius:24px; box-shadow:0 18px 44px rgba(16,24,40,.13); transition:transform .25s ease; }
        #about img:hover { transform:translateY(-4px); }
        #about .display-5 { font-size:clamp(2rem, 4vw, 3rem); letter-spacing:-.055em; line-height:1.12; }

        .cta { padding:clamp(30px, 6vw, 72px); border:1px solid rgba(255,255,255,.12); border-radius:28px; color:#fff; background:radial-gradient(ellipse at 10% 0%, rgba(75,111,255,.27), transparent 42%), linear-gradient(135deg,#0b1530,#161b45 65%,#211b50); box-shadow:0 24px 70px rgba(16,24,52,.16); }
        .cta h2 { font-size:clamp(2rem, 4vw, 3.1rem); font-weight:780; letter-spacing:-.05em; }
        .cta .lead { color:#c5cee0; }
        .cta input, .cta textarea { width:100%; margin:0 0 1rem; padding:.85rem 1rem; border:1px solid rgba(255,255,255,.18); border-radius:11px; color:#fff; background:rgba(255,255,255,.08); }
        .cta input::placeholder, .cta textarea::placeholder { color:#b6c0d2; }
        .cta input:focus, .cta textarea:focus { border-color:#91aaff; background:rgba(255,255,255,.11); box-shadow:0 0 0 .2rem rgba(89,122,255,.18); }
        .cta .form-label { color:#e5eaf4; font-size:.9rem; font-weight:650; }
        .cta button.btn-primary { min-height:50px; padding:.75rem 1.3rem; border:0; border-radius:11px; font-weight:700; background:linear-gradient(110deg,var(--brand),var(--brand-dark)); }
        .cta .btn-secondary { margin-top:.5rem; }
        .success { color:#b7f7d0; }
        .error { color:#ffc2c2; }

        footer { padding:30px 0; color:#a9b3c5; background:#091226; }
        footer .container { font-size:.92rem; }

        @media (max-width: 991.98px) {
            .navbar { min-height:72px; }
            .navbar-collapse { padding: .8rem 0 1rem; }
            .navbar-nav { align-items:flex-start; }
            .hero { min-height:760px; background-image:url('images/hero-background-tablet.webp'); background-position:62% center; }
            .hero-overlay { background:linear-gradient(90deg,rgba(5,12,29,.97),rgba(5,12,29,.84) 64%,rgba(5,12,29,.62)); }
        }
        @media (max-width: 767.98px) {
            html { scroll-padding-top:72px; }
            .hero { min-height:680px; padding:120px 0 78px; text-align:center; background-image:url('images/hero-background-mobile.webp'); background-position:center; }
            .hero-overlay { background:rgba(5,12,29,.78); }
            .hero-copy { margin:0 auto; }
            .hero h1 { font-size:clamp(3rem, 13vw, 4.7rem); }
            .hero p { margin:1.25rem auto 0; }
            .hero-actions, .hero-points { justify-content:center; }
            .hero-points { gap:.55rem 1rem; font-size:.82rem; }
            .section-heading { margin-bottom:2rem; }
            .feature-card, .service-card { padding:24px; }
            .project-card img { aspect-ratio:4 / 3; }
            .project-card .card-body { min-height:230px; }
            .carousel-control-prev, .carousel-control-next { width:13%; }
            .carousel-control-prev-icon, .carousel-control-next-icon { width:36px; height:36px; }
            .cta { border-radius:22px; }
            .about-img { max-width:min(42vw, 240px); }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { scroll-behavior:auto !important; animation-duration:.01ms !important; transition-duration:.01ms !important; }
        }
        .lucaspms-modal .modal-content { overflow:hidden; border:0; border-radius:1.1rem; box-shadow:0 1.5rem 4rem rgba(9,18,38,.3); }
        .lucaspms-modal .modal-header { border:0; }
        .lucaspms-modal .modal-body { padding:0 1.5rem 1.5rem; }
        .lucaspms-modal-image { width:100%; max-height:240px; object-fit:cover; border-radius:.8rem; }
        .lucaspms-modal-eyebrow { color:var(--brand); font-size:.75rem; font-weight:800; letter-spacing:.12em; text-transform:uppercase; }
        @media (max-width: 767.98px) { .lucaspms-modal .modal-dialog { margin:1rem; } }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark fixed-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="#">
            <img src="images/tickageek-logo.webp" alt="TickaGeek logo" class="logo-sm me-2">
            Tick@<span class="text-primary">Geek</span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a href="#services" class="nav-link">Services</a></li>
                <li class="nav-item"><a href="#process" class="nav-link">Process</a></li>
                <li class="nav-item"><a href="#tech" class="nav-link">Technologies</a></li>
                <li class="nav-item"><a href="#projects" class="nav-link">Portfolio</a></li>
                <li class="nav-item"><a href="/blogs" class="nav-link">Blogs</a></li>
                <li class="nav-item"><a href="#contact" class="nav-link nav-contact">Contact</a></li>
                <li class="nav-item"><a href="#about" class="nav-link">About Us</a></li>
            </ul>
        </div>
    </div>
</nav>

<section class="hero">
   <div class="hero-overlay"></div>
        
    <div class="container">
        <div class="row align-items-center">

            <div class="col-lg-8 hero-copy">
                <span class="hero-eyebrow">Custom software &amp; digital products</span>
                <h1>
                    Build Smarter.
                    <span class="gradient-text">Launch Faster.</span>
                </h1>

                <p>
                    We design and develop custom websites,
                    web applications, SaaS platforms, and
                    mobile apps that help businesses grow,
                    automate, and scale.
                </p>

                <div class="hero-actions d-flex flex-wrap gap-3">
                    <a href="#contact" class="btn btn-primary-custom">
                        Start Your Project <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                    </a>

                    <a href="#services" class="btn btn-outline-custom">
                        Our Services
                    </a>
                </div>
                <div class="hero-points" aria-label="What we build">
                    <span><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Custom-built</span>
                    <span><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Mobile-ready</span>
                    <span><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Built to scale</span>
                </div>
            </div>

            <!-- <div class="col-lg-6 hero-image mt-5 mt-lg-0">
                <img src="hero-background.png" alt="TickaGeek Hero">
            </div> -->

        </div>
    </div>
</section>

<section class="section bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <span class="eyebrow">Why TickaGeek</span>
            <h2 class="section-title">Why Choose TickaGeek?</h2>
            <p class="section-intro">Thoughtful technology that makes everyday work simpler and helps your business move forward.</p>
        </div>

        <div class="row g-4">

            <div class="col-md-4">
                <div class="feature-card">
                    <div class="icon"><i class="bi bi-rocket-takeoff" aria-hidden="true"></i></div>
                    <h4>Fast Development</h4>
                    <p>Rapid delivery using modern development practices.</p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="feature-card">
                    <div class="icon"><i class="bi bi-phone" aria-hidden="true"></i></div>
                    <h4>Mobile First</h4>
                    <p>Fully responsive across all devices.</p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="feature-card">
                    <div class="icon"><i class="bi bi-shield-lock" aria-hidden="true"></i></div>
                    <h4>Secure & Reliable</h4>
                    <p>Built with security and scalability in mind.</p>
                </div>
            </div>

        </div>
    </div>
</section>

<section id="services" class="section">
    <div class="container">

        <div class="text-center mb-5">
            <span class="eyebrow">What we do</span>
            <h2 class="section-title">Our Services</h2>
            <p class="section-intro">From a first website to a complete business platform, get the right team for your next step.</p>
        </div>

        <div class="row g-4">

            <div class="col-lg-3">
                <div class="service-card">
                    <div class="service-icon"><i class="bi bi-window" aria-hidden="true"></i></div>
                    <h4>Website Development</h4>
                    <p>Corporate websites, portfolios, and business sites.</p>
                </div>
            </div>

            <div class="col-lg-3">
                <div class="service-card">
                    <div class="service-icon"><i class="bi bi-grid-1x2" aria-hidden="true"></i></div>
                    <h4>Web Applications</h4>
                    <p>Custom CRM, ERP, Inventory, and SaaS systems.</p>
                </div>
            </div>

            <div class="col-lg-3">
                <div class="service-card">
                    <div class="service-icon"><i class="bi bi-bag-check" aria-hidden="true"></i></div>
                    <h4>E-Commerce</h4>
                    <p>Online stores with payment integration.</p>
                </div>
            </div>

            <div class="col-lg-3">
                <div class="service-card">
                    <div class="service-icon"><i class="bi bi-phone" aria-hidden="true"></i></div>
                    <h4>Mobile Apps</h4>
                    <p>Android and iOS app development.</p>
                </div>
            </div>

        </div>

    </div>
</section>

<section id="projects" class="section bg-light">
    <div class="container">

        <div class="text-center mb-5">
            <span class="eyebrow">Selected work</span>
            <h2 class="section-title">Past Projects</h2>
            <p class="section-intro">A look at digital tools and experiences built for real business needs.</p>
        </div>

        <div id="projectsCarousel" class="carousel slide">
            <div class="carousel-inner">

                <!-- Project 1 -->
                <div class="carousel-item">
                    <div class="card project-card">
                        <img src="images/july4-carousel-1280x689.webp" alt="E-commerce storefront project">
                        <div class="card-body text-center">
                            <h4>E-Commerce Store</h4>
                            <p>
                                Complete online store with payment gateway
                                integration.
                            </p>

                            <a href="https://www.performasleep.com/"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="btn btn-primary-custom">
                               Visit Site
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Project 2 -->                
                <div class="carousel-item active">
                    <div class="card project-card">
                        <img src="images/hr-dashboard-optimized.webp" alt="Human resources management dashboard">
                        <div class="card-body text-center">
                            <h4>HR Management System</h4>
                            <p>
                                Employee records, payroll, leave management,
                                and attendance tracking.
                            </p>

                            <span class="btn btn-secondary" aria-disabled="true">Demo unavailable</span>
                        </div>
                    </div>
                </div>

                <!-- Project 3 -->
                <div class="carousel-item">
                    <div class="card project-card">
                        <img src="images/booking-system.webp" alt="Appointment booking platform">
                        <div class="card-body text-center">
                            <h4>Booking Platform</h4>
                            <p>
                                Appointment and reservation management
                                system.
                            </p>

                            <span class="btn btn-secondary" aria-disabled="true">Demo unavailable</span>
                        </div>
                    </div>
                </div>

                <!-- Project 4 -->
                <div class="carousel-item">
                    <div class="card project-card">
                        <img src="images/pms-rs-dashboard-optimized.webp" alt="Construction project monitoring dashboard">
                        <div class="card-body text-center">
                            <h4>Construction Project Monitoring & Cost Management System</h4>
                            <p>
                                A comprehensive cloud-based system designed specifically for construction 
                                companies to manage and monitor multiple projects in real time.
                            </p>

                            <span class="btn btn-secondary" aria-disabled="true">Demo unavailable</span>
                        </div>
                    </div>
                </div>

                <!-- Project 5 -->
                <!-- <div class="carousel-item">
                    <div class="card project-card">
                        <img src="images/hapilee.png" alt="Multi-branch inventory system screenshot">
                        <div class="card-body text-center">
                            <h4>Multi-branch Inventory System</h4>
                            <p>
                                A Multi-Branch Inventory System is a centralized software solution that enables businesses 
                                with multiple locations, warehouses, stores, or branches to efficiently manage and monitor 
                                inventory from a single platform. It provides real-time visibility into stock levels, 
                                product movement, purchasing, transfers, and sales across all branches, helping organizations 
                                maintain accurate inventory records while improving operational efficiency.
                            </p>

                            <span class="btn btn-secondary" aria-disabled="true">Demo unavailable</span>
                        </div>
                    </div>
                </div> -->

                <!-- Project 6 -->
                <div class="carousel-item">
                    <div class="card project-card">
                        <img src="images/the-cannabis-guys.webp" alt="Cannabis retail e-commerce website">
                        <div class="card-body text-center">
                            <h4>WooCommerce site in Wordpress</h4>
                            <p>
                                A secure and scalable online retail platform built on WordPress, designed for businesses that 
                                legally sell cannabis products in jurisdictions where such sales are permitted. The platform provides 
                                customers with a seamless shopping experience while offering store owners powerful tools to manage products, 
                                orders, inventory, promotions, and customer relationships.
                            </p>

                            <span class="btn btn-secondary" aria-disabled="true">Demo unavailable</span>
                        </div>
                    </div>
                </div>

            </div>

            <button class="carousel-control-prev"
                    type="button"
                    data-bs-target="#projectsCarousel"
                    data-bs-slide="prev"
                    aria-label="Previous project">
                <span class="carousel-control-prev-icon"></span>
            </button>

            <button class="carousel-control-next"
                    type="button"
                    data-bs-target="#projectsCarousel"
                    data-bs-slide="next"
                    aria-label="Next project">
                <span class="carousel-control-next-icon"></span>
            </button>

        </div>

    </div>
</section>

<!-- <section id="process" class="section bg-light">
    <div class="container">

        <div class="text-center mb-5">
            <h2 class="section-title">Our Process</h2>
        </div>

        <div class="row text-center">

            <div class="col-md-2">
                <h3>1</h3>
                <p>Discovery</p>
            </div>

            <div class="col-md-2">
                <h3>2</h3>
                <p>Planning</p>
            </div>

            <div class="col-md-2">
                <h3>3</h3>
                <p>Development</p>
            </div>

            <div class="col-md-2">
                <h3>4</h3>
                <p>Testing</p>
            </div>

            <div class="col-md-2">
                <h3>5</h3>
                <p>Launch</p>
            </div>

            <div class="col-md-2">
                <h3>6</h3>
                <p>Support</p>
            </div>

        </div>

    </div>
</section> -->

<section id="process" class="section py-5 bg-light">
    <div class="container">

        <div class="text-center mb-5">
            <span class="eyebrow">A clear path forward</span>
            <h2 class="section-title fw-bold">How We Build Your Project</h2>
            <p class="section-intro mx-auto" style="max-width:700px;">
                A proven development process that keeps your project on track from
                idea to launch.
            </p>
        </div>

        <div class="row g-4 justify-content-center">

            <div class="col-lg-2 col-md-4 col-6">
                <div class="process-card">
                    <div class="process-number">1</div>
                    <div class="process-icon">
                        <i class="bi bi-search"></i>
                    </div>
                    <h5>Discovery</h5>
                    <p>Understanding your business goals and requirements.</p>
                </div>
            </div>

            <div class="col-lg-2 col-md-4 col-6">
                <div class="process-card">
                    <div class="process-number">2</div>
                    <div class="process-icon">
                        <i class="bi bi-kanban"></i>
                    </div>
                    <h5>Planning</h5>
                    <p>Creating the roadmap, architecture, and timeline.</p>
                </div>
            </div>

            <div class="col-lg-2 col-md-4 col-6">
                <div class="process-card">
                    <div class="process-number">3</div>
                    <div class="process-icon">
                        <i class="bi bi-code-slash"></i>
                    </div>
                    <h5>Development</h5>
                    <p>Building clean, scalable, and secure solutions.</p>
                </div>
            </div>

            <div class="col-lg-2 col-md-4 col-6">
                <div class="process-card">
                    <div class="process-number">4</div>
                    <div class="process-icon">
                        <i class="bi bi-bug"></i>
                    </div>
                    <h5>Testing</h5>
                    <p>Ensuring everything works flawlessly before launch.</p>
                </div>
            </div>

            <div class="col-lg-2 col-md-4 col-6">
                <div class="process-card">
                    <div class="process-number">5</div>
                    <div class="process-icon">
                        <i class="bi bi-rocket-takeoff"></i>
                    </div>
                    <h5>Launch</h5>
                    <p>Deploying your project for customers and users.</p>
                </div>
            </div>

            <div class="col-lg-2 col-md-4 col-6">
                <div class="process-card">
                    <div class="process-number">6</div>
                    <div class="process-icon">
                        <i class="bi bi-headset"></i>
                    </div>
                    <h5>Support</h5>
                    <p>Continuous maintenance, updates, and improvements.</p>
                </div>
            </div>

        </div>

    </div>
</section>

<!-- <section id="tech" class="section">
    <div class="container">

        <div class="text-center mb-5">
            <h2 class="section-title">Technologies</h2>
        </div>

        <div class="text-center">
            <span class="tech-badge">PHP</span>
            <span class="tech-badge">CodeIgniter 4</span>
            <span class="tech-badge">Laravel</span>
            <span class="tech-badge">WordPress</span>
            <span class="tech-badge">Shopify</span>
            <span class="tech-badge">MySQL</span>
            <span class="tech-badge">Bootstrap</span>
            <span class="tech-badge">JavaScript</span>
            <span class="tech-badge">jQuery</span>
            <span class="tech-badge">Flutter</span>
            <span class="tech-badge">REST API</span>
        </div>

    </div>
</section> -->

<section id="tech" class="section bg-light">
    <div class="container">

        <div class="text-center mb-5">
            <!-- <span class="text-uppercase text-primary fw-semibold">Our Tech Stack</span> -->
            <span class="eyebrow">Tools we know</span>
            <h2 class="section-title mt-2">Built with Modern Technologies</h2>
            <p class="section-intro mx-auto" style="max-width:700px;">
                We use trusted, industry-standard technologies to build secure,
                scalable, and high-performance websites, web applications, SaaS
                platforms, and mobile apps.
            </p>
        </div>

        <div class="row g-4 justify-content-center">

            <div class="col-lg-2 col-md-3 col-6">
                <div class="tech-card">
                    <i class="bi bi-filetype-php"></i>
                    <span>PHP</span>
                </div>
            </div>

            <div class="col-lg-2 col-md-3 col-6">
                <div class="tech-card">
                    <i class="bi bi-fire"></i>
                    <span>CodeIgniter 4</span>
                </div>
            </div>

            <div class="col-lg-2 col-md-3 col-6">
                <div class="tech-card">
                    <i class="bi bi-layers"></i>
                    <span>Laravel</span>
                </div>
            </div>

            <div class="col-lg-2 col-md-3 col-6">
                <div class="tech-card">
                    <i class="bi bi-wordpress"></i>
                    <span>WordPress</span>
                </div>
            </div>

            <div class="col-lg-2 col-md-3 col-6">
                <div class="tech-card">
                    <i class="bi bi-bag"></i>
                    <span>Shopify</span>
                </div>
            </div>

            <div class="col-lg-2 col-md-3 col-6">
                <div class="tech-card">
                    <i class="bi bi-database"></i>
                    <span>MySQL</span>
                </div>
            </div>

            <div class="col-lg-2 col-md-3 col-6">
                <div class="tech-card">
                    <i class="bi bi-bootstrap"></i>
                    <span>Bootstrap</span>
                </div>
            </div>

            <div class="col-lg-2 col-md-3 col-6">
                <div class="tech-card">
                    <i class="bi bi-filetype-js"></i>
                    <span>JavaScript</span>
                </div>
            </div>

            <div class="col-lg-2 col-md-3 col-6">
                <div class="tech-card">
                    <i class="bi bi-braces"></i>
                    <span>jQuery</span>
                </div>
            </div>

            <div class="col-lg-2 col-md-3 col-6">
                <div class="tech-card">
                    <i class="bi bi-phone"></i>
                    <span>Flutter</span>
                </div>
            </div>

            <div class="col-lg-2 col-md-3 col-6">
                <div class="tech-card">
                    <i class="bi bi-plug"></i>
                    <span>REST API</span>
                </div>
            </div>

        </div>

    </div>
</section>

<section id="contact" class="section">
    <div class="container">
       <div class="cta text-center">

            <h2 class="mb-4">
                Ready to Build Something Amazing?
            </h2>

             <p class="lead mb-4">
                Let's turn your idea into a modern digital product.
            </p>

            <div class="row g-4">
                <div class="col-md-12 ">
                    <?php if ($message_sent): ?>
                        <p class="success" role="status">Your message was submitted for delivery. We’ll be in touch soon.</p>
                    <?php endif; ?>

                    <?php if (!empty($error)): ?>
                        <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>

                    <form method="post" class="text-left">

                        <label for="contact-name" class="form-label d-block text-start">Name</label>
                        <input id="contact-name" type="text" name="name" class="form-control" maxlength="200" autocomplete="name" value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" required>

                        <label for="contact-email" class="form-label d-block text-start">Email</label>
                        <input id="contact-email" type="email" name="email" class="form-control" autocomplete="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>

                        <label for="contact-subject" class="form-label d-block text-start">Subject</label>
                        <input id="contact-subject" type="text" name="subject" class="form-control" maxlength="200" value="<?= htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') ?>" required>

                        <label for="contact-message" class="form-label d-block text-start">Message</label>
                        <textarea id="contact-message" name="message" rows="6" maxlength="10000" class="form-control" required><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></textarea>

                         <div class="cf-turnstile"
                            data-sitekey="<?= htmlspecialchars($turnstile_site_key, ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <button type="submit" class="btn btn-primary">Send Message</button>

                    </form>


                </div>

            </div>

        </div> 

        
    </div>
</section>

<!-- About Us Section -->
<section id="about" class="py-5 bg-light">
    <div class="container">
        <div class="row align-items-center g-5">

            <!-- Image -->
            

            <div class="col-lg-6 text-center mb-4 mb-lg-0">
                <div class="d-flex justify-content-center gap-3 flex-wrap">
                    <img src="images/profile.webp"
                        class="img-fluid rounded-4 shadow about-img"
                        alt="TickaGeek team member"
                        style="max-width: 250px;">

                    <img src="images/glaiza.webp"
                        class="img-fluid rounded-4 shadow about-img"
                        alt="TickaGeek team member"
                        style="max-width: 250px;">
                </div>
            </div>

            <!-- Content -->
            <div class="col-lg-6">
                <span class="text-primary fw-bold text-uppercase">
                    About Us
                </span>

                <h2 class="display-5 fw-bold mt-2 mb-4">
                    Building Digital Solutions That Grow Your Business
                </h2>

                <p class="lead text-muted">
                    At <strong>Tick@Geek</strong>, we specialize in creating
                    modern websites and custom web applications that help
                    businesses streamline operations, improve customer
                    experiences, and increase online visibility.
                </p>

                <p class="text-muted">
                    From business websites and e-commerce platforms to inventory
                    systems, clinic management software, and custom enterprise
                    solutions, we transform ideas into powerful digital
                    experiences using the latest web technologies.
                </p>

                <div class="row mt-4">
                    <div class="col-sm-6 mb-3">
                        <div class="d-flex align-items-center">
                            <div class="me-3 fs-2 text-primary">
                                <i class="bi bi-code-slash"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1">Custom Development</h6>
                                <small class="text-muted">
                                    Tailored solutions for every business.
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-6 mb-3">
                        <div class="d-flex align-items-center">
                            <div class="me-3 fs-2 text-primary">
                                <i class="bi bi-phone"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1">Responsive Design</h6>
                                <small class="text-muted">
                                    Perfect on desktop, tablet, and mobile.
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-6 mb-3">
                        <div class="d-flex align-items-center">
                            <div class="me-3 fs-2 text-primary">
                                <i class="bi bi-lightning-charge"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1">Fast Performance</h6>
                                <small class="text-muted">
                                    Optimized for speed and reliability.
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-6 mb-3">
                        <div class="d-flex align-items-center">
                            <div class="me-3 fs-2 text-primary">
                                <i class="bi bi-headset"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1">Ongoing Support</h6>
                                <small class="text-muted">
                                    We're here even after launch.
                                </small>
                            </div>
                        </div>
                    </div>
                </div>

                <a href="#contact" class="btn btn-primary btn-lg mt-3">
                    Let's Build Together
                </a>

            </div>
        </div>
    </div>
</section>

<footer>
    <div class="container text-center">
        © 2010 TickaGeek.store • Custom Websites & Mobile Apps
    </div>
</footer>

<div class="modal fade lucaspms-modal" id="lucaspmsExitModal" tabindex="-1" aria-labelledby="lucaspmsExitTitle" aria-describedby="lucaspmsExitDescription" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header pb-0">
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row align-items-center g-4">
                    <div class="col-md-6">
                        <img class="lucaspms-modal-image" src="images/pms-rs-dashboard-optimized.webp" alt="Construction project monitoring dashboard" loading="lazy">
                    </div>
                    <div class="col-md-6">
                        <p class="lucaspms-modal-eyebrow mb-2">Meet LucasPMS</p>
                        <h2 class="h3 fw-bold" id="lucaspmsExitTitle">Keep your construction projects on track</h2>
                        <p class="text-secondary" id="lucaspmsExitDescription">Manage projects, purchasing, inventory, and costs together in one cloud-based workspace built for construction teams.</p>
                        <a class="btn btn-primary-custom" href="https://tickageek.store/pms/plans">Explore LucasPMS <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                        <button type="button" class="btn btn-link text-secondary ms-2" data-bs-dismiss="modal">Stay on this page</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
<script>
(() => {
    const modalElement = document.getElementById('lucaspmsExitModal');
    const dismissedKey = 'tickageek-lucaspms-exit-modal-dismissed';
    if (!modalElement || !window.bootstrap || !window.sessionStorage) return;

    let hasShown = false;
    const modal = bootstrap.Modal.getOrCreateInstance(modalElement);

    modalElement.addEventListener('hidden.bs.modal', () => {
        try { sessionStorage.setItem(dismissedKey, '1'); } catch (error) { /* Storage may be disabled. */ }
    });

    document.addEventListener('mouseout', (event) => {
        if (hasShown || event.relatedTarget !== null || event.clientY > 0) return;
        try {
            if (sessionStorage.getItem(dismissedKey)) return;
        } catch (error) { /* Continue without persistence when storage is disabled. */ }

        hasShown = true;
        modal.show();
    });
})();
</script>
<script type="application/ld+json">
{
  "@context":"https://schema.org",
  "@type":"Organization",
  "name":"Tick@Geek",
  "url":"https://tickageek.store/",
  "logo":"https://tickageek.store/images/tickageek-logo.webp"
}
</script>


<script src="https://challenges.cloudflare.com/turnstile/v0/api.js"
        async
        defer></script>

</body>
</html>
