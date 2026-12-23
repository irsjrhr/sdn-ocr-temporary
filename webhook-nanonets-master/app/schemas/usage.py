from datetime import datetime
from pydantic import BaseModel
from typing import Optional


class UsageStats(BaseModel):
    total_api_keys: int
    total_webhooks_received: int
    updated_at: Optional[datetime] = None

    class Config:
        from_attributes = True
