import pandas as pd
from sklearn.linear_model import LinearRegression
import pickle
import os

# 1. Bikin Data Palsu
data = {
    'jarak_km': [1, 2, 3, 5, 8, 10, 15, 20],
    'biaya_rp': [4000, 6000, 7500, 10000, 14000, 18000, 25000, 32000]
}
df = pd.DataFrame(data)

# 2. Latih AI
model = LinearRegression()
model.fit(df[['jarak_km']], df['biaya_rp'])

# 3. Simpan jadi file .pkl
if not os.path.exists('models'):
    os.makedirs('models')

pickle.dump(model, open('models/cost_model.pkl', 'wb'))
print("✅ FILE AI BERHASIL DIBUAT!")