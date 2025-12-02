import requests

BASE_PHP = "http://localhost/StayGenieAppDevelopmentKotlin"
BASE_FLASK = "http://127.0.0.1:5000"

def p(label, resp):
    try:
        print(label, resp.status_code, resp.json())
    except Exception:
        print(label, resp.status_code, resp.text)

def run():
    p("FLASK /health", requests.get(f"{BASE_FLASK}/health"))
    p("FLASK /api/get_ip", requests.get(f"{BASE_FLASK}/api/get_ip"))
    p("FLASK /search", requests.post(f"{BASE_FLASK}/search", json={"destination":"delhi"}))
    p("FLASK /classify_stay", requests.post(f"{BASE_FLASK}/classify_stay", json={"name":"Business Inn","amenities":["wifi","shuttle"]}))
    p("FLASK /chat_response", requests.post(f"{BASE_FLASK}/chat_response", json={"message":"show me hotels with pool"}))
    p("FLASK /voice_process", requests.post(f"{BASE_FLASK}/voice_process", json={"voice_input":"find resort with spa"}))
    p("FLASK /analyze_feedback", requests.post(f"{BASE_FLASK}/analyze_feedback", json={"text":"Great hotel but slow wifi"}))

    p("PHP hotels.php", requests.get(f"{BASE_PHP}/hotels.php", params={"destination":"mumbai"}))
    p("PHP resorts.php", requests.get(f"{BASE_PHP}/resorts.php"))
    p("PHP vacations.php", requests.get(f"{BASE_PHP}/vacations.php"))
    p("PHP businesstrips.php", requests.get(f"{BASE_PHP}/businesstrips.php"))

    p("PHP ai-genie_chatbox.php", requests.post(f"{BASE_PHP}/ai-genie_chatbox.php", json={"message":"show business hotels with wifi"}))
    p("PHP ai-genie_voicebox.php", requests.post(f"{BASE_PHP}/ai-genie_voicebox.php", json={"voice_input":"resort with spa"}))

if __name__ == "__main__":
    run()


