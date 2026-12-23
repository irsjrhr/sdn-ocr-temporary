from pydantic import BaseModel
from datetime import datetime
from typing import Optional

class APIKeyBase(BaseModel):
    name: str

class APIKeyCreate(APIKeyBase):
    pass

class APIKey(APIKeyBase):
    id: int
    key_prefix: str
    is_active: bool
    created_at: datetime

    class Config:
        from_attributes = True

class APIKeyNew(BaseModel):
    name: str
    key: str # The plain text key, shown only once
