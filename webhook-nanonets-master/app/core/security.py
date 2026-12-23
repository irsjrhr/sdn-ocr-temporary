import hashlib

def get_hash(key: str) -> str:
    return hashlib.sha256(key.encode()).hexdigest()

def verify_hash(plain: str, hashed: str) -> bool:
    return get_hash(plain) == hashed
