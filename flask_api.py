from flask import Flask, jsonify, request
from flask_cors import CORS
import os, re, json, queue
import pandas as pd
import nltk
from joblib import load

# === Flask Setup ===
app = Flask(__name__)
CORS(app)

BASE_PATH = os.path.dirname(os.path.abspath(__file__))
CSV_PATH = r"C:\Users\DELL'\Desktop\pdd 2025 sse\Integration process\data_entries_with_addresses.csv"
VOSK_MODEL_PATH = r"C:\vosk-model-small-en-us-0.15\vosk-model-small-en-us-0.15"

# === Load stay_type_classifier.pkl ===
try:
    classifier_model = load(os.path.join(BASE_PATH, "stay_type_classifier.pkl"))
    print("[ML] stay_type_classifier.pkl loaded successfully.")
except Exception as e:
    classifier_model = None
    print(f"[ML] Failed to load stay_type_classifier.pkl: {e}")

# ============================================================
# 🔹 Load CSV Dynamically
# ============================================================
def load_rooms_from_csv(csv_path):
    try:
        if not os.path.exists(csv_path):
            raise FileNotFoundError(f"CSV not found: {csv_path}")
        df = pd.read_csv(csv_path)
        rooms = []
        for _, row in df.iterrows():
            features = []
            if 'features' in df.columns:
                features = [f.strip() for f in str(row['features']).split(',')]
            rooms.append({
                "name": row.get("name", "Unnamed"),
                "price": row.get("price", 0),
                "features": features,
                "address": row.get("address", "")
            })
        return rooms
    except Exception as e:
        print(f"[Loader] CSV load error: {e}")
        return []

# ============================================================
# 🔹 ML Prediction Helper
# ============================================================
def predict_stay_type(room):
    """Predict stay type using the trained ML model."""
    if classifier_model is None:
        return "unknown"
    text_input = room.get("name", "") + " " + " ".join(room.get("features", []))
    try:
        prediction = classifier_model.predict([text_input])[0]
        return str(prediction).lower()
    except Exception as e:
        print(f"[Predict] Error: {e}")
        return "unknown"

# ============================================================
# 🔹 Intelligent Catalogue Endpoints
# ============================================================
@app.route("/get_hotels", methods=["GET"])
def get_hotels():
    rooms = load_rooms_from_csv(CSV_PATH)
    hotels = [r for r in rooms if predict_stay_type(r) == "hotel"]
    return jsonify({"status": "success", "count": len(hotels), "data": hotels[:20]})

@app.route("/get_resorts", methods=["GET"])
def get_resorts():
    rooms = load_rooms_from_csv(CSV_PATH)
    resorts = [r for r in rooms if predict_stay_type(r) == "resort"]
    return jsonify({"status": "success", "count": len(resorts), "data": resorts[:20]})

@app.route("/get_vacations", methods=["GET"])
def get_vacations():
    rooms = load_rooms_from_csv(CSV_PATH)
    vacations = [r for r in rooms if predict_stay_type(r) == "vacation"]
    return jsonify({"status": "success", "count": len(vacations), "data": vacations[:20]})

@app.route("/get_business", methods=["GET"])
def get_business():
    rooms = load_rooms_from_csv(CSV_PATH)
    business = [r for r in rooms if predict_stay_type(r) == "business"]
    return jsonify({"status": "success", "count": len(business), "data": business[:20]})

# ============================================================
# 🔹 AI-Genie Chatbot
# ============================================================
import spacy
from fuzzywuzzy import fuzz

nltk.download('punkt')
nltk.download('stopwords')
nlp = spacy.load("en_core_web_sm")

def preprocess(text):
    doc = nlp(text.lower())
    return [token.lemma_ for token in doc if not token.is_stop and token.is_alpha]

def extract_keywords(user_input):
    return list(set(preprocess(user_input)))

def match_rooms(keywords, threshold=70):
    rooms = load_rooms_from_csv(CSV_PATH)
    matched_rooms = []
    for room in rooms:
        score = 0
        for feature in room["features"]:
            for keyword in keywords:
                if fuzz.partial_ratio(feature.lower(), keyword.lower()) > threshold:
                    score += 1
                    break
        if score > 0:
            matched_rooms.append((room, score))
    matched_rooms.sort(key=lambda x: x[1], reverse=True)
    return [room for room, _ in matched_rooms]

def ai_genie_chatbot(user_input):
    keywords = extract_keywords(user_input)
    matched = match_rooms(keywords)
    return matched

@app.route("/api/chatbot", methods=["POST"])
def chatbot_api():
    data = request.get_json()
    user_input = data.get("query", "")
    if not user_input:
        return jsonify({"error": "Missing user input"}), 400
    result = ai_genie_chatbot(user_input)
    return jsonify({"matches": result})

# ============================================================
# 🔹 Voicebox
# ============================================================
import vosk
import sounddevice as sd
from nltk.tokenize import word_tokenize
from nltk.corpus import stopwords

q = queue.Queue()

def callback(indata, frames, time, status):
    if status:
        print(status)
    q.put(bytes(indata))

def extract_voice_keywords(text):
    stop_words = set(stopwords.words('english'))
    tokens = word_tokenize(text.lower())
    return [word for word in tokens if word.isalpha() and word not in stop_words]

def voicebox_listen():
    model = vosk.Model(VOSK_MODEL_PATH)
    rec = vosk.KaldiRecognizer(model, 16000)

    with sd.RawInputStream(samplerate=16000, blocksize=8000, dtype='int16',
                           channels=1, callback=callback):
        print("🧞 Speak your room and feature requirements...")
        while True:
            data = q.get()
            if rec.AcceptWaveform(data):
                result = json.loads(rec.Result())
                user_input = result.get("text", "")
                return user_input

def ai_genie_voicebox():
    text = voicebox_listen()
    if not text:
        return {"error": "No speech detected"}
    keywords = extract_voice_keywords(text)
    matched_rooms = match_rooms(keywords)
    return {"spoken_text": text, "matches": matched_rooms}

@app.route("/api/voicebox", methods=["GET"])
def voicebox_api():
    result = ai_genie_voicebox()
    return jsonify(result)

# ============================================================
# 🔹 Feedback Analyzer
# ============================================================
from nltk.sentiment import SentimentIntensityAnalyzer
nltk.download('vader_lexicon')

emoji_dict = {"🤩": "very satisfied", "😊": "satisfied", "🙂": "okayish",
              "😐": "not so good", "😡": "very poor"}
EMOJI_MAP = {"🤩": 1.0, "😊": 0.6, "🙂": 0.2, "😐": -0.2, "😡": -1.0}

def star_to_score(star): return (star - 3) / 2.0

def compute_overall_score(text_score, emoji_score, star_score, eps=1e-2, label_thresh=0.05):
    scores = [text_score, emoji_score, star_score]
    neg_count = sum(1 for s in scores if s < 0)
    pos_count = sum(1 for s in scores if s > 0)
    forced_sign = 1.0 if pos_count >= neg_count else -1.0
    abs_vals = [max(abs(s), eps) for s in scores]
    magnitude = (abs_vals[0] * abs_vals[1] * abs_vals[2]) ** (1/3)
    overall = forced_sign * magnitude
    label = "Positive" if overall >= label_thresh else "Negative" if overall <= -label_thresh else "Neutral"
    return overall, label

def extract_suggestions(text):
    neg_words = ["not", "no", "poor", "bad", "dirty", "slow", "worst", "uncomfortable"]
    parts = re.split(r'\b(?:but|though|however)\b|[,;]', text, flags=re.IGNORECASE)
    suggestions = [p.strip().capitalize() for p in parts if any(n in p.lower() for n in neg_words)]
    return suggestions

def analyze_feedback(emoji_input, star_rating, text_feedback):
    sia = SentimentIntensityAnalyzer()
    sentiment_scores = sia.polarity_scores(text_feedback)
    compound = sentiment_scores['compound']
    emoji_score = EMOJI_MAP.get(emoji_input, 0.0)
    star_score = star_to_score(star_rating)
    cumulative_score, label = compute_overall_score(compound, emoji_score, star_score)
    suggestions = extract_suggestions(text_feedback) if label != "Positive" else []
    return {
        "emoji": emoji_input,
        "emoji_meaning": emoji_dict.get(emoji_input, "Unknown"),
        "text_sentiment": compound,
        "overall_label": label,
        "suggestions": suggestions
    }

@app.route("/api/feedback", methods=["POST"])
def feedback_api():
    data = request.get_json()
    emoji = data.get("emoji")
    stars = data.get("stars")
    text = data.get("feedback", "")
    if not (emoji and stars and text):
        return jsonify({"error": "Incomplete feedback data"}), 400
    result = analyze_feedback(emoji, int(stars), text)
    return jsonify(result)

# ============================================================
# 🔹 Root
# ============================================================
@app.route("/")
def home():
    return jsonify({
        "status": "AI-Genie Backend Running",
        "available_endpoints": [
            "/get_hotels", "/get_resorts", "/get_vacations", "/get_business",
            "/api/chatbot", "/api/voicebox", "/api/feedback"
        ]
    })

# ============================================================
# 🔹 Start App
# ============================================================
if __name__ == "__main__":
    try:
        rooms = load_rooms_from_csv(CSV_PATH)
        print(f"[Startup] Loaded {len(rooms)} rooms from CSV.")
    except Exception as e:
        print(f"[Startup] CSV load error: {e}")
    print("🚀 Flask backend running at: http://127.0.0.1:5000 or your LAN IP")
    app.run(host="0.0.0.0", port=5000, debug=True)
