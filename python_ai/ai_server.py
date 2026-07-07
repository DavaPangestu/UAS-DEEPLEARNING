from flask import Flask, request, jsonify
from flask_cors import CORS
import numpy as np
import requests 
import os
import pickle
from datetime import datetime # <--- PENTING BUAT CEK JAM
from dotenv import load_dotenv

load_dotenv()

app = Flask(__name__)
CORS(app)

# ==========================================
# BAGIAN 1: LOGIKA REALISTIS (ANTI-HOAX)
# ==========================================

# [MODEL 1: TRAFFIC BERDASARKAN JAM ASLI] 🕒
def get_real_traffic():
    # Ambil jam sekarang di server (Laptop lu)
    current_hour = datetime.now().hour
    
    # Logika Rush Hour Jakarta/Tangsel
    # Pagi: 06:00 - 09:00
    # Sore: 16:00 - 19:00
    if (6 <= current_hour <= 9) or (16 <= current_hour <= 19):
        return "Macet Total 🔴", "Rush Hour"
    
    # Malam: 22:00 - 04:00
    elif (current_hour >= 22) or (current_hour <= 4):
        return "Lancar Jaya 🟢", "Midnight"
    
    # Siang/Normal
    else:
        return "Ramai Lancar 🟠", "Normal"

# [MODEL 2: HITUNG WAKTU TEMPUH (REALISTIS)]
def calculate_real_time(distance_km, traffic_status):
    # Kecepatan rata-rata (km/jam)
    speed = 40 # Standard
    
    if "Macet" in traffic_status:
        speed = 15 # Macet parah jalannya pelan
    elif "Lancar" in traffic_status:
        speed = 50 # Ngebut malem-malem
    else:
        speed = 30 # Normal
        
    # Rumus Fisika: Waktu = Jarak / Kecepatan
    hours = distance_km / speed
    minutes = int(hours * 60)
    
    # Tambah "Waktu Tunggu/Lampu Merah" (biar makin real)
    traffic_light_delay = int(distance_km * 1.5) # 1.5 menit delay per km
    
    return max(5, minutes + traffic_light_delay)

# [MODEL 3: HARGA FIX (SKEMA 2024)]
def calculate_fixed_price(distance_km, mode, time_category):
    # Biaya Jasa Aplikasi
    app_fee = 2000 
    
    base_fare = 0
    price_per_km = 0
    
    # 1. ANGKOT (Murah - Subsidi)
    if mode == 'angkot':
        total = 4000 + (distance_km * 1000)
        return int(total)

    # 2. MOTOR (Ojol)
    elif mode == 'ojol':
        base_fare = 8000 # 4km pertama
        if distance_km <= 4:
            return 10000 # Min payment
        
        # Tarif per km
        if time_category == "Rush Hour":
            price_per_km = 3000 # Mahal pas macet
        elif time_category == "Midnight":
            price_per_km = 2500
        else:
            price_per_km = 2000 # Normal

    # 3. MOBIL (Taksi Online)
    elif mode == 'mobil':
        base_fare = 15000
        if distance_km <= 4:
            return 20000
            
        if time_category == "Rush Hour":
            price_per_km = 6000
        elif time_category == "Midnight":
            price_per_km = 4500
        else:
            price_per_km = 4000

    # Rumus Utama
    subtotal = base_fare + ((distance_km - 4) * price_per_km)
    
    # Pastikan tidak minus (logic safety)
    if subtotal < base_fare: subtotal = base_fare
    
    total = subtotal + app_fee
    
    # Pembulatan ke 500 terdekat (biar kayak aplikasi beneran)
    return int(round(total / 500) * 500)

# [MODEL 4: EMISI KARBON]
def calculate_co2(distance_km, mode):
    # Baseline: Mobil Bensin (150g/km)
    baseline = distance_km * 0.150 
    actual = 0
    
    if mode == 'angkot': actual = distance_km * 0.040
    elif mode == 'ojol': actual = distance_km * 0.080
    elif mode == 'mobil': actual = distance_km * 0.150
    
    saved = max(0, baseline - actual)
    return round(saved, 3)

# [FITUR BARU: REKOMENDASI CERDAS] 💡
def give_recommendation(mode, traffic_status, distance_km):
    if "Macet" in traffic_status and mode == 'mobil':
        return "⚠️ Jalanan Macet! Disarankan ganti ke <b>Motor</b> biar lebih cepat 20%."
    
    if distance_km < 2 and mode == 'mobil':
        return "💡 Jarak dekat nih! Naik <b>Angkot</b> atau <b>Jalan Kaki</b> lebih hemat & sehat."
        
    if "Lancar" in traffic_status and mode == 'angkot':
        return "✅ Jalanan sepi. Kalau buru-buru, <b>Ojol</b> bisa jadi opsi kilat."

    return "👍 Pilihan moda transportasi kamu sudah oke!"

# ==========================================
# BAGIAN 2: API ENDPOINTS
# ==========================================

@app.route('/get_coordinates', methods=['POST'])
def get_coordinates():
    try:
        data = request.json
        query = f"{data.get('query', '')} Bintaro"
        headers = {'User-Agent': 'Bintrax/1.0'}
        url = f"https://nominatim.openstreetmap.org/search?format=json&q={query}&limit=1"
        res = requests.get(url, headers=headers).json()
        if res:
            return jsonify({"status": "success", "data": {"lat": float(res[0]['lat']), "lon": float(res[0]['lon']), "name": res[0]['display_name']}})
        return jsonify({"status": "empty"})
    except Exception as e:
        return jsonify({"status": "error", "message": str(e)})

@app.route('/analyze_trip', methods=['POST'])
def analyze_trip():
    try:
        data = request.json
        start = data.get('start')
        end = data.get('end')
        mode = data.get('mode', 'ojol')

        # 1. OSRM Routing (Jarak Asli)
        osrm_url = f"http://router.project-osrm.org/route/v1/driving/{start['lon']},{start['lat']};{end['lon']},{end['lat']}?overview=full&geometries=geojson"
        route_res = requests.get(osrm_url).json()
        
        if route_res.get('code') != 'Ok':
            return jsonify({"status": "error", "message": "Gagal routing."})

        route_data = route_res['routes'][0]
        real_distance_km = route_data['distance'] / 1000 # Meter ke KM
        geometry = route_data['geometry']

        # 2. Logic Realistis
        traffic_status, time_cat = get_real_traffic() # <--- Pake Jam Asli
        time = calculate_real_time(real_distance_km, traffic_status)
        cost = calculate_fixed_price(real_distance_km, mode, time_cat)
        co2 = calculate_co2(real_distance_km, mode)
        
        # 3. Rekomendasi AI
        advice = give_recommendation(mode, traffic_status, real_distance_km)

        print(f"✅ RUTE: {real_distance_km:.2f}km | {mode} | Rp {cost} | {traffic_status}")

        return jsonify({
            "status": "success",
            "data": {
                "route_geometry": geometry,
                "distance_km": real_distance_km,
                "prediction": {
                    "biaya": cost,
                    "waktu_menit": time,
                    "kondisi_lalu_lintas": traffic_status,
                    "moda": mode,
                    "hemat_co2": co2,
                    "rekomendasi": advice # <--- Dikirim ke Frontend
                }
            }
        })

    except Exception as e:
        print("Error:", e)
        return jsonify({"status": "error", "message": str(e)})

if __name__ == '__main__':
    print("🤖 BINTRAX SERVER (REAL-TIME LOGIC) RUNNING...")
    app.run(port=5000, debug=True)