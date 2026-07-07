<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// 1. Data Total Mingguan
$sql_total = "SELECT SUM(total_cost) as total FROM trip_history WHERE user_id = '$user_id' AND trip_date >= DATE_SUB(NOW(), INTERVAL 1 WEEK)";
$total_weekly = $conn->query($sql_total)->fetch_assoc()['total'] ?? 0;

// 2. Data Riwayat Tabel
$res_history = $conn->query("SELECT * FROM trip_history WHERE user_id = '$user_id' ORDER BY trip_date DESC LIMIT 5");

// 3. Data untuk Grafik (Pengeluaran per Hari)
$sql_chart = "SELECT DATE_FORMAT(trip_date, '%d %M') as tgl, SUM(total_cost) as total 
              FROM trip_history 
              WHERE user_id = '$user_id' 
              GROUP BY DATE(trip_date) 
              ORDER BY trip_date DESC LIMIT 7";
$res_chart = $conn->query($sql_chart);

$chart_labels = [];
$chart_data = [];

while($row = $res_chart->fetch_assoc()) {
    $chart_labels[] = $row['tgl']; // Sumbu X
    $chart_data[] = $row['total']; // Sumbu Y
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - BINTRAX</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;500;700&family=Syne:wght@400;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --accent: #ccff00; /* Acid Green */
            --bg-dark: #050505;
            --glass-bg: rgba(20, 20, 20, 0.6);
            --border-color: rgba(255, 255, 255, 0.1);
        }

        body {
            background-color: var(--bg-dark);
            color: #fff;
            font-family: 'Space Grotesk', sans-serif;
            overflow-x: hidden;
            cursor: none; /* Custom Cursor */
            position: relative;
            min-height: 100vh;
        }

        /* --- 1. GLOBAL ASSETS (BG Image, Grain, Marquee, Cursor) --- */
        
        /* [BARU] BACKGROUND IMAGE LAYER */
        .bg-image-layer {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            z-index: -3; /* Paling belakang */
            /* Gambar Kota Malam + Overlay Gelap biar konten kebaca */
            background: linear-gradient(to bottom, rgba(5,5,5,0.8), rgba(5,5,5,0.95)),
                         url('assets/akusuka.png') no-repeat center center/cover;
            /* Optional: kasih sedikit blur biar fokus ke konten */
            filter: blur(3px);
            transform: scale(1.02); /* Biar pinggiran blur gak keliatan putih */
        }

        .bg-marquee {
            position: fixed; top: 100px; left: 0; width: 100%; opacity: 0.05; z-index: -2; pointer-events: none;
        }
        .grain {
            position: fixed; inset: 0; pointer-events: none; z-index: -1; opacity: 0.05;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noiseFilter'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.65' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noiseFilter)'/%3E%3C/svg%3E");
        }

        .marquee-text {
            font-family: 'Syne', sans-serif; font-size: 8rem; font-weight: 800; white-space: nowrap;
            color: transparent; -webkit-text-stroke: 2px #fff; animation: scrollText 40s linear infinite;
        }
        @keyframes scrollText { from { transform: translateX(0); } to { transform: translateX(-50%); } }

        /* Cursor */
        .cursor-dot { position: fixed; width: 8px; height: 8px; background: var(--accent); border-radius: 50%; pointer-events: none; z-index: 9999; transform: translate(-50%, -50%); }
        .cursor-circle { position: fixed; width: 40px; height: 40px; border: 1px solid rgba(255,255,255,0.5); border-radius: 50%; pointer-events: none; z-index: 9998; transition: 0.1s; transform: translate(-50%, -50%); }
        body.hovering .cursor-circle { width: 60px; height: 60px; background: rgba(204, 255, 0, 0.1); border-color: var(--accent); }

        /* --- 2. COMPONENTS STYLE --- */
        
        /* Navbar */
        .navbar {
            background: rgba(0,0,0,0.8); backdrop-filter: blur(10px); border-bottom: 1px solid var(--border-color);
            padding: 15px 0;
        }
        .navbar-brand { font-family: 'Syne', sans-serif; font-weight: 800; color: #fff !important; font-size: 1.5rem; letter-spacing: -1px; }
        .nav-user { font-family: 'Space Grotesk', monospace; text-transform: uppercase; font-size: 0.8rem; letter-spacing: 1px; color: #888; }
        
        /* Cards (Glassmorphism) */
        .glass-card {
            background: var(--glass-bg); backdrop-filter: blur(10px); border: 1px solid var(--border-color);
            border-radius: 0; /* Brutalist: No Radius */
            padding: 20px; transition: 0.3s;
        }
        .glass-card:hover { border-color: var(--accent); box-shadow: 0 0 20px rgba(204, 255, 0, 0.1); }

        /* Typography */
        h4, h5, h6 { font-family: 'Syne', sans-serif; font-weight: 700; text-transform: uppercase; color: #fff; }
        .text-accent { color: var(--accent) !important; }
        
        /* Forms */
        .form-control, .form-select {
            background: rgba(255,255,255,0.05); border: 1px solid #333; color: #fff; border-radius: 0; padding: 12px;
        }
        .form-control:focus, .form-select:focus {
            background: #000; border-color: var(--accent); color: #fff; box-shadow: none;
        }
        ::placeholder { color: #555; text-transform: uppercase; font-size: 0.8rem; }

        /* Buttons */
        .btn-hype {
            background: var(--accent); color: #000; font-family: 'Syne', sans-serif; font-weight: 800;
            text-transform: uppercase; border-radius: 0; border: none; padding: 12px; transition: 0.3s;
        }
        .btn-hype:hover { background: #fff; transform: translateY(-2px); }
        .btn-outline-hype {
            border: 1px solid var(--accent); color: var(--accent); background: transparent; border-radius: 0;
        }
        .btn-outline-hype:hover { background: var(--accent); color: #000; }

        /* Map */
        #map { height: 500px; width: 100%; border: 1px solid var(--border-color); filter: grayscale(20%); }

        /* Table */
        .table { --bs-table-bg: transparent; --bs-table-color: #fff; border-color: #333; }
        .table thead th { font-family: 'Syne', sans-serif; color: var(--accent); font-size: 0.8rem; text-transform: uppercase; border-bottom: 2px solid #333; }
        .table td { border-bottom: 1px solid #222; font-size: 0.9rem; padding: 15px 10px; }

        /* Chart Container */
        canvas { filter: drop-shadow(0 0 5px rgba(204,255,0,0.2)); }

    </style>
</head>
<body>

    <div class="bg-image-layer"></div> <div class="grain"></div>
    <div class="cursor-dot"></div>
    <div class="cursor-circle"></div>
    <div class="bg-marquee">
        <div class="marquee-text">
            SYSTEM DASHBOARD // LIVE TRACKING // ANALYTICS // USER_ID: <?php echo $username; ?> // BINTRAX //
        </div>
    </div>

    <nav class="navbar sticky-top">
        <div class="container">
            <a class="navbar-brand interact" href="#">BINTRAX <span class="text-accent" style="font-size: 0.5em;">● LIVE</span></a>
            <div class="d-flex align-items-center">
                <span class="nav-user me-4 d-none d-md-block">Logged as: <span class="text-white"><?php echo htmlspecialchars($username); ?></span></span>
                <a href="api/logout.php" class="btn btn-sm btn-outline-hype interact">TERMINATE SESSION</a>
            </div>
        </div>
    </nav>

    <div class="container mt-5 mb-5">
        
        <div class="row g-4 mb-5">
            <div class="col-lg-4">
                <div class="glass-card h-100">
                    <h5 class="mb-4"><i class="fas fa-route text-accent me-2"></i> Route Calculator</h5>
                    
                    <form id="routeForm">
                        <div class="mb-3">
                            <label class="small text-muted text-uppercase fw-bold">Origin Point</label>
                            <input type="text" id="startInput" class="form-control interact" placeholder="CURRENT LOCATION" required>
                        </div>
                        <div class="mb-3">
                            <label class="small text-muted text-uppercase fw-bold">Target Destination</label>
                            <input type="text" id="endInput" class="form-control interact" placeholder="ENTER DESTINATION" required>
                        </div>
                        <div class="mb-4">
                            <label class="small text-muted text-uppercase fw-bold">Vehicle Mode</label>
                            <select id="transportMode" class="form-select interact">
                                <option value="ojol">⚡ E-BIKE / OJOL</option>
                                <option value="mobil">🚗 PRIVATE CAR / TAXI</option>
                                <option value="angkot">🚌 PUBLIC TRANSIT</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-hype w-100 interact">
                            INITIATE SCAN <i class="fas fa-arrow-right ms-2"></i>
                        </button>
                    </form>

                    <div id="loading" class="text-center d-none my-4">
                        <div class="spinner-border text-accent" role="status"></div>
                        <p class="small text-accent mt-2 blink">PROCESSING DATA...</p>
                    </div>

                    <div id="resultPanel" class="d-none mt-4 border-top border-secondary pt-4 animate__animated animate__fadeIn">
                        <div id="aiAdviceBox" class="p-3 mb-3" style="background: rgba(204,255,0,0.1); border-left: 3px solid var(--accent);">
                            <small class="text-accent fw-bold">AI_ADVISOR:</small><br>
                            <span id="aiAdviceText" class="small">...</span>
                        </div>

                        <div class="row text-center g-2">
                            <div class="col-4">
                                <small class="text-muted d-block" style="font-size:0.6rem;">ETA</small>
                                <strong class="text-white h5" id="timeRes">-</strong>
                            </div>
                            <div class="col-4">
                                <small class="text-muted d-block" style="font-size:0.6rem;">DIST</small>
                                <strong class="text-white h5" id="distRes">-</strong>
                            </div>
                            <div class="col-4">
                                <small class="text-muted d-block" style="font-size:0.6rem;">COST</small>
                                <strong class="text-accent h5" id="costRes">-</strong>
                            </div>
                        </div>

                        <div id="ecoBadge" class="mt-3 p-2 text-center d-none" style="border: 1px dashed var(--accent);">
                            <small class="text-accent"><i class="fas fa-leaf"></i> CARBON SAVED: <b id="co2Saved">0</b> kg</small>
                        </div>

                        <button id="saveTripBtn" class="btn btn-outline-light w-100 mt-3 btn-sm interact" disabled>
                            SAVE RECORD
                        </button>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="glass-card p-0" style="overflow: hidden;">
                    <div id="map"></div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            
            <div class="col-lg-5">
                <div class="glass-card h-100">
                    <div class="d-flex justify-content-between align-items-end mb-4">
                        <div>
                            <h6 class="text-muted mb-1">WEEKLY SPEND</h6>
                            <h2 class="text-accent fw-bold display-5 mb-0">Rp <?php echo number_format($total_weekly, 0, ',', '.'); ?></h2>
                        </div>
                        <i class="fas fa-chart-bar text-secondary" style="font-size: 2rem;"></i>
                    </div>
                    <div style="height: 250px;">
                        <canvas id="expenseChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="glass-card h-100">
                    <h5 class="mb-4 border-bottom border-secondary pb-2">DATA LOGS</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr><th>DATE</th><th>DESTINATION</th><th>DIST</th><th>COST</th></tr>
                            </thead>
                            <tbody>
                                <?php if ($res_history->num_rows > 0): ?>
                                    <?php while($row = $res_history->fetch_assoc()): ?>
                                        <tr class="interact">
                                            <td class="text-muted" style="font-family: monospace;"><?php echo date('d/m H:i', strtotime($row['trip_date'])); ?></td>
                                            <td>
                                                <div class="fw-bold text-white"><?php echo $row['destination']; ?></div>
                                                <small class="text-secondary" style="font-size: 0.7rem;">FROM: <?php echo $row['origin']; ?></small>
                                            </td>
                                            <td><?php echo number_format($row['distance_km'], 1); ?> km</td>
                                            <td class="text-accent fw-bold">Rp <?php echo number_format($row['total_cost'], 0, ',', '.'); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="text-center text-muted py-4">NO DATA FOUND</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="js/app.js"></script>
    
    <script>
        // 1. CHART CONFIG (ACID GREEN THEME)
        const chartLabels = <?php echo json_encode(array_reverse($chart_labels)); ?>;
        const chartData = <?php echo json_encode(array_reverse($chart_data)); ?>;

        const ctx = document.getElementById('expenseChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: chartLabels,
                datasets: [{
                    label: 'Cost (IDR)',
                    data: chartData,
                    backgroundColor: '#ccff00', // WARNA UTAMA
                    borderColor: '#ccff00',
                    borderWidth: 1,
                    barThickness: 20
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { 
                        beginAtZero: true, 
                        grid: { color: 'rgba(255,255,255,0.1)' },
                        ticks: { color: '#888', font: { family: 'Space Grotesk' } }
                    },
                    x: { 
                        grid: { display: false },
                        ticks: { color: '#fff', font: { family: 'Space Grotesk' } }
                    }
                }
            }
        });

        // 2. CURSOR SCRIPT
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

        // 3. OVERRIDE MAP TILES TO DARK MODE (Important!)
        window.addEventListener('load', function() {
            if(typeof map !== 'undefined') {
                L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
                    attribution: '&copy; OpenStreetMap &copy; CARTO',
                    subdomains: 'abcd',
                    maxZoom: 19
                }).addTo(map);
            }
        });
    </script>
</body>
</html>