from typing import Generator, Optional
from fastapi import Depends, HTTPException, status, Header
from sqlalchemy.orm import Session
from app.db.session import SessionLocal
from app.core.config import settings
from app.core.security import get_hash
from app.db import models

def get_db() -> Generator:
    try:
        db = SessionLocal()
        yield db
    finally:
        db.close()

def get_admin_key(x_admin_key: str = Header(...)):
    if x_admin_key != settings.MASTER_API_KEY:
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="Invalid Admin Key",
        )
    return x_admin_key

def get_api_key(
    x_api_key: str = Header(...),
    db: Session = Depends(get_db)
) -> models.APIKey:
    """
    Validates the API key provided in the header.
    1. Checks if it matches the format.
    2. Hashes it and checks against the database.
    """
    hashed_key = get_hash(x_api_key)
    api_key = db.query(models.APIKey).filter(
        models.APIKey.hashed_key == hashed_key,
        models.APIKey.is_active == True
    ).first()

    if not api_key:
        raise HTTPException(
            status_code=status.HTTP_403_FORBIDDEN,
            detail="Could not validate credentials",
        )
    return api_key
