// --- 1. KONFIGURASI UTAMA ---
const PYTHON_BASE_URL = 'http://localhost:5000'; // Pastikan Python nyala
// Inisialisasi Map (Default view Jakarta)
var map = L.map('map', {
    zoomControl: false // Kita pindah zoom control biar rapi nanti
}).setView([-6.2088, 106.8456], 12); 

// Pindahkan Zoom Control ke pojok kanan bawah
L.control.zoom({ position: 'bottomright' }).addTo(map);

// Layer Group (Untuk menyimpan Pin & Garis Rute)
var routeLayer = L.layerGroup().addTo(map);

// Kamus Typo (Biar pencarian lebih pinter dikit)
const KAMUS_TYPO = {
    "stasiun juramangu": "Stasiun Jurang Mangu", "jurangmangu": "Stasiun Jurang Mangu",
    "bintaro plasa": "Bintaro Plaza", "bxchange": "Bintaro Xchange",
    "upj": "Universitas Pembangunan Jaya", "stan": "PKN STAN", 
    "pondok ranji": "Stasiun Pondok Ranji", "pim": "Pondok Indah Mall"
};

// --- [VISUAL] ICON MARKER GAYA GEN Z (KOTAK NEON) ---
function createCustomIcon(type) {
    let color = '#ccff00'; // Default Acid Green
    let iconClass = 'fa-map-marker-alt';

    if (type === 'start') {
        color = '#fff'; // Putih buat Start
        iconClass = 'fa-play';
    } else if (type === 'end') {
        color = '#ccff00'; // Hijau buat Finish
        iconClass = 'fa-flag-checkered';
    }

    // Desain Marker: Kotak Hitam, Border Neon, Font Syne
    const htmlMarker = `
        <div style="
            background-color: #000;
            border: 2px solid ${color};
            color: ${color};
            width: 40px; height: 40px;
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 0 15px ${color};
            font-size: 16px;
        ">
            <i class="fas ${iconClass}"></i>
        </div>
        <div style="
            width: 2px; height: 15px; background: ${color}; margin: 0 auto;
            box-shadow: 0 0 10px ${color};
        "></div>
    `;

    return L.divIcon({
        className: 'custom-brutalist-icon',
        html: htmlMarker,
        iconSize: [40, 60], // Ukuran total (kotak + tiang)
        iconAnchor: [20, 60], // Titik tumpu di bawah tiang
        popupAnchor: [0, -65]
    });
}

// --- 2. LOGIKA TOMBOL ANALISIS ---
const routeForm = document.getElementById('routeForm');
if(routeForm) {
    routeForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        let startName = document.getElementById('startInput').value;
        let endName = document.getElementById('endInput').value;
        let mode = document.getElementById('transportMode').value;

        if(!startName || !endName) return showSystemAlert("INPUT LOCATION DATA REQUIRED", "warning");
        
        showLoading(true);

        try {
            // Cari Koordinat (Geocoding)
            let startCoords = await getGeoFlexible(startName);
            let endCoords = await getGeoFlexible(endName);

            // Cek kalau pake data estimasi (random)
            if (startCoords.is_approx || endCoords.is_approx) {
                showSystemAlert("EXACT LOCATION NOT FOUND. USING ESTIMATED COORDINATES.", "warning");
            }

            // Proses Routing ke Python
            await processSmartRoute(startCoords, endCoords, mode);

        } catch (error) {
            console.error(error);
            showSystemAlert("SYSTEM ERROR: UNABLE TO LOCATE COORDINATES.", "error");
            showLoading(false);
        }
    });
}

// --- 3. FUNGSI PROSES RUTE (KE PYTHON) ---
async function processSmartRoute(start, end, mode) {
    try {
        routeLayer.clearLayers(); // Hapus rute lama

        // Marker Start (Putih) & End (Hijau)
        L.marker([start.lat, start.lon], {icon: createCustomIcon('start')})
            .addTo(routeLayer)
            .bindPopup(`<div style='font-family:"Space Grotesk"; color:#000'><b>ORIGIN:</b><br>${start.name}</div>`);

        L.marker([end.lat, end.lon], {icon: createCustomIcon('end')})
            .addTo(routeLayer)
            .bindPopup(`<div style='font-family:"Space Grotesk"; color:#000'><b>TARGET:</b><br>${end.name}</div>`);

        // Request ke Backend Python
        let response = await fetch(`${PYTHON_BASE_URL}/analyze_trip`, {
            method: 'POST', 
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                start: {lat: start.lat, lon: start.lon}, 
                end: {lat: end.lat, lon: end.lon}, 
                mode: mode 
            })
        });

        let result = await response.json();

        if(result.status === "success") {
            let data = result.data;

            // Gambar Garis Jalan (Polyline) - Gaya Neon
            let polyline = L.geoJSON(data.route_geometry, {
                style: { 
                    color: "#ccff00", // Acid Green
                    weight: 5, 
                    opacity: 0.9,
                    lineCap: 'square'
                } 
            }).addTo(routeLayer);
            
            // Efek Glow (Layer kedua di bawahnya)
            L.geoJSON(data.route_geometry, {
                style: { 
                    color: "#ccff00", 
                    weight: 15, 
                    opacity: 0.3 
                } 
            }).addTo(routeLayer);

            // Zoom ke rute
            map.fitBounds(polyline.getBounds(), {padding: [50, 50]});

            // Tampilkan Data ke Panel Kaca
            displayResults(data.prediction, data.distance_km);
            showSystemAlert("ROUTE CALCULATION COMPLETE.", "success");

        } else {
            showSystemAlert("ROUTING FAILED: " + result.message, "error");
        }

    } catch (e) {
        console.error(e);
        showSystemAlert("SERVER CONNECTION LOST.", "error");
    } finally {
        showLoading(false);
    }
}

// --- 4. GEOCODING (Cari Lokasi) ---
async function getGeoFlexible(query) {
    let clean = query.toLowerCase().trim();
    if (KAMUS_TYPO[clean]) query = KAMUS_TYPO[clean];

    try {
        let res = await fetch(`${PYTHON_BASE_URL}/get_coordinates`, {
            method: 'POST', headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ query: query })
        });
        let json = await res.json();
        if (json.status === "success") return { ...json.data, is_approx: false };
        throw new Error("Not Found");
    } catch (e) {
        // Fallback Estimasi (Bintaro Area)
        return { 
            lat: -6.28 + (Math.random()*0.02 - 0.01), 
            lon: 106.72 + (Math.random()*0.02 - 0.01), 
            name: query.toUpperCase() + " [EST]", 
            is_approx: true 
        };
    }
}

// --- 5. TAMPILKAN HASIL & LOGIKA UI ---
function displayResults(prediction, dist) {
    const resultPanel = document.getElementById('resultPanel');
    if(resultPanel) {
        resultPanel.classList.remove('d-none');
        resultPanel.classList.add('animate__fadeIn');
    }
    
    // Update Data Angka
    document.getElementById('timeRes').innerText = prediction.waktu_menit + " MIN";
    document.getElementById('distRes').innerText = dist.toFixed(1) + " KM";
    
    let rupiah = new Intl.NumberFormat('id-ID', {style: 'currency', currency: 'IDR', maximumSignificantDigits: 3}).format(prediction.biaya);
    document.getElementById('costRes').innerText = rupiah;
    
    // AI Advice (Efek Ketik/Typewriter effect bisa ditambahin ntar)
    let adviceBox = document.getElementById('aiAdviceText');
    if(adviceBox) adviceBox.innerHTML = prediction.rekomendasi.toUpperCase();

    // Eco Badge
    let ecoBadge = document.getElementById('ecoBadge');
    let co2Val = document.getElementById('co2Saved');
    
    if (prediction.hemat_co2 > 0) {
        ecoBadge.classList.remove('d-none');
        co2Val.innerText = prediction.hemat_co2;
    } else {
        ecoBadge.classList.add('d-none');
    }

    // Data untuk disimpan
    currentTripData = {
        origin: document.getElementById('startInput').value.toUpperCase(),
        destination: document.getElementById('endInput').value.toUpperCase(),
        distance: dist,
        cost: prediction.biaya
    };
    
    // Aktifkan Tombol Simpan
    let btn = document.getElementById('saveTripBtn');
    btn.disabled = false;
    btn.innerHTML = 'SAVE RECORD TO DATABASE';
}

function showLoading(active) {
    const loadingEl = document.getElementById('loading');
    const resPanel = document.getElementById('resultPanel');
    
    if(loadingEl) loadingEl.className = active ? "text-center my-4" : "d-none";
    if(active && resPanel) resPanel.classList.add('d-none');
}

// --- 6. SYSTEM NOTIFICATION (GANTI POPUP MODAL BIAR KEREN) ---
// Ini bakal bikin notifikasi kotak kecil muncul dari atas layar
function showSystemAlert(message, type = 'info') {
    // Cek kalo udah ada alert sebelumnya, hapus dulu
    let oldAlert = document.getElementById('sys-alert');
    if(oldAlert) oldAlert.remove();

    let color = type === 'error' ? '#ff3333' : type === 'success' ? '#ccff00' : '#ffffff';
    let bgColor = type === 'error' ? 'rgba(50,0,0,0.9)' : type === 'success' ? 'rgba(20,40,0,0.9)' : 'rgba(20,20,20,0.9)';

    let alertDiv = document.createElement('div');
    alertDiv.id = 'sys-alert';
    alertDiv.style.cssText = `
        position: fixed; top: 20px; left: 50%; transform: translateX(-50%);
        background: ${bgColor}; color: ${color};
        border: 1px solid ${color};
        padding: 15px 30px;
        font-family: 'Space Grotesk', monospace;
        text-transform: uppercase;
        font-weight: bold;
        z-index: 10000;
        box-shadow: 0 5px 20px rgba(0,0,0,0.5);
        min-width: 300px; text-align: center;
        opacity: 0; transition: 0.5s;
    `;
    
    // Icon Logic
    let icon = type === 'error' ? '⚠️' : type === 'success' ? '✅' : 'ℹ️';
    alertDiv.innerHTML = `${icon} ${message}`;

    document.body.appendChild(alertDiv);

    // Animasi Masuk
    setTimeout(() => { alertDiv.style.opacity = '1'; alertDiv.style.top = '100px'; }, 10);

    // Animasi Keluar Otomatis
    setTimeout(() => {
        alertDiv.style.opacity = '0';
        alertDiv.style.top = '20px';
        setTimeout(() => alertDiv.remove(), 500);
    }, 4000);
}

// --- 7. SIMPAN KE DATABASE ---
let currentTripData = null;

const saveBtn = document.getElementById('saveTripBtn');
if(saveBtn) {
    saveBtn.addEventListener('click', async function() {
        if(!currentTripData) return;
        
        saveBtn.innerHTML = 'SAVING DATA...';
        saveBtn.disabled = true;

        try {
            let res = await fetch('api/save_trip.php', {
                method: 'POST', 
                headers: {'Content-Type': 'application/json'}, 
                body: JSON.stringify(currentTripData)
            });
            let result = await res.json();
            
            if(result.status === "success") {
                showSystemAlert("TRIP LOGGED SUCCESSFULLY", "success");
                setTimeout(() => window.location.reload(), 2000);
            } else {
                showSystemAlert("SAVE FAILED: " + result.message, "error");
                saveBtn.innerHTML = 'SAVE RECORD';
                saveBtn.disabled = false;
            }
        } catch (e) {
            showSystemAlert("DATABASE CONNECTION ERROR", "error");
            saveBtn.innerHTML = 'SAVE RECORD';
            saveBtn.disabled = false;
        }
    });
}