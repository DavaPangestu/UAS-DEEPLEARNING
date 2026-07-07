<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - BINTRAX</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;500;700&family=Syne:wght@400;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --accent: #ccff00; /* Acid Green */
            --bg-color: #080808;
            --text-color: #fff;
            --border-color: #333;
        }

        body {
            background-color: var(--bg-color);
            color: var(--text-color);
            font-family: 'Space Grotesk', sans-serif;
            height: 100vh;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            cursor: none;
        }

        /* --- 1. BACKGROUND GAMBAR + GRADIASI GELAP --- */
        .bg-image {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            z-index: -2;
            
            /* RAHASIA GRADIASI GELAP DISINI */
            background: 
                /* Layer 1: Gradiasi Hitam (Atas Transparan -> Bawah Hitam Pekat) */
                linear-gradient(to bottom, rgba(0,0,0,0.6), #000000),
                /* Layer 2: Gambar Background (Ganti url di bawah ini) */
                url('assets/gambar gece.jpg') no-repeat center center/cover;
            
            /* Fallback kalau belum ada gambar lokal, pake gambar online */
            

            /* Filter biar gambarnya agak redup & artistik */
            filter: grayscale(100%) contrast(110%);
        }

        /* --- 2. MARQUEE TEXT (DI BELAKANG KARTU) --- */
        .bg-marquee {
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%) rotate(-5deg);
            width: 200vw;
            z-index: -1;
            opacity: 0.15; /* Sedikit lebih terang biar kelihatan di atas foto */
            pointer-events: none;
        }

        .marquee-text {
            font-family: 'Syne', sans-serif;
            font-size: 10vw;
            font-weight: 800;
            white-space: nowrap;
            color: transparent;
            -webkit-text-stroke: 2px #fff;
            animation: scrollText 20s linear infinite;
        }

        @keyframes scrollText {
            from { transform: translateX(0); }
            to { transform: translateX(-50%); }
        }

        /* --- 3. CUSTOM CURSOR --- */
        .cursor-dot {
            position: fixed; top: 0; left: 0; transform: translate(-50%, -50%);
            width: 10px; height: 10px; background: var(--accent); border-radius: 50%;
            pointer-events: none; z-index: 9999;
        }
        .cursor-circle { 
            position: fixed; top: 0; left: 0; transform: translate(-50%, -50%);
            width: 40px; height: 40px; border: 1px solid rgba(255,255,255,0.5); border-radius: 50%;
            pointer-events: none; z-index: 9998; transition: 0.1s;
        }
        body.hovering .cursor-circle {
            width: 60px; height: 60px; background: rgba(204, 255, 0, 0.1); border-color: var(--accent);
        }

        /* --- 4. LOGIN CARD --- */
        .login-card {
            background: rgba(0, 0, 0, 0.85); /* Agak transparan dikit */
            backdrop-filter: blur(10px); /* Efek kaca buram */
            border: 1px solid var(--border-color);
            padding: 50px 40px;
            width: 100%; max-width: 420px;
            position: relative;
            z-index: 10;
        }

        .sticker {
            position: absolute; top: -20px; right: -20px;
            background: var(--accent); color: #000;
            font-family: 'Syne', sans-serif; font-weight: 800; font-size: 0.8rem;
            padding: 10px 20px; border-radius: 50px;
            transform: rotate(15deg);
            box-shadow: 0 5px 15px rgba(0,0,0,0.5);
        }

        .brand-title {
            font-family: 'Syne', sans-serif; font-weight: 800; font-size: 3rem;
            text-align: center; margin-bottom: 0; letter-spacing: -2px; color: #fff;
        }

        .sub-title {
            text-align: center; color: #888; font-size: 0.8rem; letter-spacing: 2px;
            text-transform: uppercase; margin-bottom: 40px;
            border-bottom: 1px solid #333; padding-bottom: 20px;
        }

        .form-label {
            font-family: 'Syne', sans-serif; font-weight: 700; font-size: 0.9rem;
            color: #fff; text-transform: uppercase;
        }

        .form-control {
            background: rgba(255,255,255,0.05); border: 1px solid #333; color: #fff;
            padding: 15px; border-radius: 0; font-family: 'Space Grotesk', sans-serif;
            transition: 0.3s; cursor: none;
        }

        .form-control:focus {
            background: #000; border-color: var(--accent); color: #fff; box-shadow: none;
        }

        .btn-main {
            background: var(--accent); color: #000;
            font-family: 'Syne', sans-serif; font-weight: 800; text-transform: uppercase;
            width: 100%; padding: 15px; border: none; font-size: 1.2rem;
            margin-top: 20px; transition: 0.3s; cursor: none;
        }
        
        .btn-main:hover {
            background: #fff; transform: translateY(-3px); box-shadow: 0 10px 20px rgba(0,0,0,0.5);
        }

        .back-link {
            position: absolute; top: 40px; left: 40px;
            color: #aaa; text-decoration: none; font-weight: 700; text-transform: uppercase;
            font-size: 0.8rem; letter-spacing: 1px; transition: 0.3s; cursor: none;
        }
        .back-link:hover { color: #fff; }

        .register-link {
            display: block; text-align: center; margin-top: 20px;
            color: #666; font-size: 0.8rem; text-decoration: none; cursor: none;
        }
        .register-link span { color: var(--accent); border-bottom: 1px solid var(--accent); }

    </style>
</head>
<body>

    <div class="bg-image"></div>

    <div class="cursor-dot"></div>
    <div class="cursor-circle"></div>

    <div class="bg-marquee">
        <div class="marquee-text">
            BINTRAX SYSTEM // CLIENT ACCESS // SECURE LOGIN // FUTURE MOBILITY // BINTRAX SYSTEM // CLIENT ACCESS //
        </div>
    </div>

    <a href="index.php" class="back-link interact">
        <i class="fas fa-arrow-left me-2"></i> Back
    </a>

    <div class="login-card">
        
        <div class="sticker">SECURE V.2</div>

        <h1 class="brand-title interact">BINTRAX</h1>
        <p class="sub-title">Enter Your Credentials</p>

        <form action="api/login_process.php" method="POST">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control interact" required>
            </div>
            
            <div class="mb-4">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control interact" required>
            </div>

            <button type="submit" class="btn btn-main interact">LOGIN NOW</button>

            <a href="register.php" class="register-link interact">
                New to Bintrax? <span>Create Account</span>
            </a>
        </form>

    </div>

    <script>
        // SCRIPT CURSOR & HOVER
        const dot = document.querySelector('.cursor-dot');
        const circle = document.querySelector('.cursor-circle');
        const interactables = document.querySelectorAll('.interact');

        document.addEventListener('mousemove', (e) => {
            dot.style.left = e.clientX + 'px';
            dot.style.top = e.clientY + 'px';
            
            circle.style.left = e.clientX + 'px';
            circle.style.top = e.clientY + 'px';
        });

        interactables.forEach(el => {
            el.addEventListener('mouseenter', () => document.body.classList.add('hovering'));
            el.addEventListener('mouseleave', () => document.body.classList.remove('hovering'));
        });
    </script>

</body>
</html>