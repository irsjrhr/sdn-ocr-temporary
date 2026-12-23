from typing import List
import secrets
import string
from fastapi import APIRouter, Depends, HTTPException
from sqlalchemy.orm import Session
from app.api import deps
from app.schemas import key as schemas
from app.db import models
from app.db import usage as usage_repo
from app.core.security import get_hash

router = APIRouter()

def generate_key(length=32):
    alphabet = string.ascii_letters + string.digits
    return ''.join(secrets.choice(alphabet) for i in range(length))

@router.post("/keys", response_model=schemas.APIKeyNew, dependencies=[Depends(deps.get_admin_key)])
def create_api_key(
    key_in: schemas.APIKeyCreate,
    db: Session = Depends(deps.get_db)
):
    # Check if name exists
    existing_key = db.query(models.APIKey).filter(models.APIKey.name == key_in.name).first()
    if existing_key:
        raise HTTPException(status_code=400, detail="Key name already registered")

    raw_key = generate_key()
    hashed_key = get_hash(raw_key)
    key_prefix = raw_key[:8]

    db_obj = models.APIKey(
        name=key_in.name,
        key_prefix=key_prefix,
        hashed_key=hashed_key,
    )
    db.add(db_obj)
    db.commit()
    db.refresh(db_obj)
    usage_repo.sync_api_key_usage(db)

    return {"name": db_obj.name, "key": raw_key}

@router.get("/keys", response_model=List[schemas.APIKey], dependencies=[Depends(deps.get_admin_key)])
def list_api_keys(
    skip: int = 0,
    limit: int = 100,
    db: Session = Depends(deps.get_db)
):
    keys = db.query(models.APIKey).offset(skip).limit(limit).all()
    return keys

@router.delete("/keys/{key_id}", dependencies=[Depends(deps.get_admin_key)])
def delete_api_key(
    key_id: int,
    db: Session = Depends(deps.get_db)
):
    key = db.query(models.APIKey).filter(models.APIKey.id == key_id).first()
    if not key:
        raise HTTPException(status_code=404, detail="Key not found")
    
    db.delete(key)
    db.commit()
    usage_repo.sync_api_key_usage(db)
    return {"ok": True}
