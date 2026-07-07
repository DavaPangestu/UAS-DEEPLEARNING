    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>BINTRAX - Hype Mobility</title>
        
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
        
        <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;500;700&family=Syne:wght@400;700;800&display=swap" rel="stylesheet">

        <style>
            :root {
                --bg-color: #080808;
                --text-color: #f0f0f0;
                --accent: #ccff00; /* ACID GREEN (Warna Gen Z banget) */
            }

            /* --- GLOBAL STYLE --- */
            body {
                background-color: var(--bg-color);
                color: var(--text-color);
                font-family: 'Space Grotesk', sans-serif;
                margin: 0;
                overflow-x: hidden;
            }

            /* Seleksi teks warna hijau stabilo */
            ::selection {
                background: var(--accent);
                color: #000;
            }

            /* --- TYPOGRAPHY --- */
            .hype-font {
                font-family: 'Syne', sans-serif;
                font-weight: 800;
                text-transform: uppercase;
                line-height: 0.9;
            }

            /* --- NAVBAR --- */
            .navbar {
                padding: 30px 40px;
                position: fixed;
                width: 100%;
                z-index: 999;
                mix-blend-mode: difference; /* Biar kontras di background apa aja */
                display: flex;
                justify-content: space-between;
                align-items: center;
            }

            .brand-logo {
                font-family: 'Syne', sans-serif;
                font-weight: 800;
                font-size: 2rem;
                color: #fff;
                text-decoration: none;
                letter-spacing: -2px; /* Huruf nempel-nempel dikit */
            }

            .login-btn {
                border: 1px solid #fff;
                padding: 10px 30px;
                border-radius: 50px;
                color: #fff;
                text-decoration: none;
                text-transform: uppercase;
                font-size: 0.8rem;
                font-weight: 700;
                transition: 0.3s;
            }

            .login-btn:hover {
                background: var(--accent);
                color: #000;
                border-color: var(--accent);
            }

            /* --- HERO SECTION (BRUTALIST) --- */
            .hero-section {
                height: 100vh;
                position: relative;
                display: flex;
                align-items: center;
                justify-content: center;
                overflow: hidden;
            }

            .hero-bg {
                position: absolute; top:0; left:0; width:100%; height:100%;
                /* Gambar Abstract Dark / Motion Blur dari Assets */
                background: url('assets/mcaetlay.jpg') no-repeat center center/cover;
                /* Fallback kalau belum ada gambar lokal: Pake Unsplash */
                
                
                filter: grayscale(100%) contrast(110%) brightness(40%);
                z-index: -1;
            }

            /* Teks Raksasa */
            .hero-title {
                font-size: 15vw; /* FONT SEGEDE GABAN */
                text-align: center;
                color: transparent;
                -webkit-text-stroke: 2px #fff; /* Cuma Outline */
                position: relative;
                z-index: 1;
                transition: 0.5s;
            }

            .hero-title:hover {
                color: #fff; /* Pas di hover jadi putih full */
                -webkit-text-stroke: 0px;
            }

            .hero-badge {
                position: absolute;
                bottom: 50px;
                right: 50px;
                background: var(--accent);
                color: #000;
                padding: 20px;
                border-radius: 50%;
                width: 120px;
                height: 120px;
                display: flex;
                align-items: center;
                justify-content: center;
                text-align: center;
                font-weight: 800;
                transform: rotate(-15deg);
                animation: float 3s ease-in-out infinite;
            }

            /* --- MARQUEE (RUNNING TEXT) --- */
            .marquee-strip {
                background: var(--accent);
                color: #000;
                padding: 15px 0;
                overflow: hidden;
                white-space: nowrap;
                font-family: 'Syne', sans-serif;
                font-weight: 800;
                font-size: 1.5rem;
                border-top: 1px solid #000;
                border-bottom: 1px solid #000;
            }

            .marquee-content {
                display: inline-block;
                animation: scroll 15s linear infinite;
            }

            /* --- FEATURES GRID (BENTO BOX STYLE) --- */
            .features-section {
                padding: 0;
                display: grid;
                grid-template-columns: repeat(2, 1fr); /* 2 Kolom */
            }

            .feature-card {
                height: 500px;
                position: relative;
                border: 1px solid #222; /* Garis tipis */
                overflow: hidden;
                display: flex;
                flex-direction: column;
                justify-content: flex-end;
                padding: 40px;
                transition: 0.3s;
                cursor: pointer;
            }

            .feature-card img {
                position: absolute; top:0; left:0; width:100%; height:100%;
                object-fit: cover;
                z-index: -1;
                opacity: 0.4;
                transition: 0.5s;
                filter: grayscale(100%);
            }

            .feature-card:hover img {
                opacity: 0.8;
                transform: scale(1.1);
                filter: grayscale(0%);
            }

            .f-num {
                font-family: 'Syne', sans-serif;
                font-size: 4rem;
                color: rgba(255,255,255,0.2);
                position: absolute;
                top: 20px; right: 40px;
            }

            .f-title {
                font-family: 'Syne', sans-serif;
                font-size: 2.5rem;
                margin: 0;
                text-transform: uppercase;
            }

            .f-desc {
                font-size: 0.9rem;
                color: #aaa;
                margin-top: 10px;
                max-width: 80%;
            }

            /* FOOTER */
            footer {
                border-top: 1px solid #333;
                padding: 80px 40px;
                display: flex;
                justify-content: space-between;
                align-items: flex-end;
            }

            .footer-logo {
                font-size: 5rem;
                font-family: 'Syne', sans-serif;
                font-weight: 800;
                color: #222;
            }

            /* ANIMATIONS */
            @keyframes scroll { 0% { transform: translateX(0); } 100% { transform: translateX(-50%); } }
            @keyframes float { 0%, 100% { transform: rotate(-15deg) translateY(0); } 50% { transform: rotate(-15deg) translateY(-10px); } }

            /* RESPONSIVE */
            @media (max-width: 768px) {
                .hero-title { font-size: 20vw; }
                .features-section { grid-template-columns: 1fr; }
                .hero-badge { display: none; }
            }
        </style>
    </head>
    <body>

        <nav class="navbar">
            <a href="#" class="brand-logo">BINTRAX®</a>
            <a href="login.php" class="login-btn">Start System</a>
        </nav>

        <section class="hero-section">
            <div class="hero-bg"></div>
            
            <h1 class="hero-title hype-font">FUTURE<br>MOBILITY</h1>
            
            <div class="hero-badge">
                SINCE<br>2025
            </div>
        </section>

        <div class="marquee-strip">
            <div class="marquee-content">
                ARTIFICIAL INTELLIGENCE &nbsp; // &nbsp; SMART ROUTING &nbsp; // &nbsp; ECO TRACKING &nbsp; // &nbsp; NO DELAYS &nbsp; // &nbsp; 
                ARTIFICIAL INTELLIGENCE &nbsp; // &nbsp; SMART ROUTING &nbsp; // &nbsp; ECO TRACKING &nbsp; // &nbsp; NO DELAYS &nbsp; // &nbsp;
            </div>
        </div>

    <section class="features-section">
            
            <div class="feature-card" onclick="window.location.href='login.php'">
                <img src="assets/GOJEKK.jpeg">
                <div class="f-num">01</div>
                <h2 class="f-title">NEURAL_NET</h2>
                <p class="f-desc">PREDICTIVE TRAFFIC FLOW // SYSTEM V.2.4</p>
            </div>

            <div class="feature-card" onclick="window.location.href='login.php'">
                <img src="assets/mapjkt.png">
                <div class="f-num">02</div>
                <h2 class="f-title">GEO_MATRIX</h2>
                <p class="f-desc">HIGH PRECISION NAVIGATION // URBAN SCAN</p>
            </div>

            <div class="feature-card" onclick="window.location.href='login.php'">
                <img src="assets/muralcantik.jpg">
                <div class="f-num">03</div>
                <h2 class="f-title">ZERO_CARBON</h2>
                <p class="f-desc">EMISSION TRACKING // SUSTAINABLE_PATH</p>
            </div>

            <div class="feature-card" onclick="window.location.href='login.php'" style="background: var(--accent);">
                <div class="f-num" style="color: #000;">04</div>
                <h2 class="f-title" style="color: #000;">ACCESS</h2>
                <p class="f-desc" style="color: #222; font-weight: 700;">INITIATE SYSTEM ENTRY ></p>
            </div>

        </section>

        <footer>
            <div style="font-size: 0.8rem; letter-spacing: 1px;">
                JAKARTA<br>INDONESIA
            </div>
            <div class="footer-logo">BTX</div>
        </footer>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>