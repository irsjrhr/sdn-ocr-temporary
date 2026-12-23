import requests
import json
import os
import time

BASE_URL = "http://127.0.0.1:8000/api/v1"
MASTER_KEY = "supersecretmasterkey"

def test_admin_create_key():
    print("Testing Admin: Create Key...")
    headers = {"x-admin-key": MASTER_KEY}
    data = {"name": f"test_client_{int(time.time())}"}
    response = requests.post(f"{BASE_URL}/admin/keys", json=data, headers=headers)
    if response.status_code == 200:
        print("Success:", response.json())
        return response.json()
    else:
        print("Failed:", response.text)
        return None

def test_webhook_send(api_key):
    print("\nTesting Webhook: Send Payload...")
    headers = {"x-api-key": api_key}
    data = {"event": "test_event", "data": {"foo": "bar"}}
    response = requests.post(f"{BASE_URL}/webhook", json=data, headers=headers)
    if response.status_code == 200:
        print("Success:", response.json())
    else:
        print("Failed:", response.text)

if __name__ == "__main__":
    print(f"Checking if server is up at {BASE_URL}...")
    try:
        requests.get("http://127.0.0.1:8000/")
    except requests.exceptions.ConnectionError:
        print("Server not running. Please start the server first.")
        exit(1)

    key_data = test_admin_create_key()
    if key_data:
        test_webhook_send(key_data["key"])
