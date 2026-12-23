from fastapi import APIRouter, Depends
from sqlalchemy.orm import Session
from app.api import deps
from app.schemas import usage as schemas
from app.db import usage as usage_repo

router = APIRouter()


@router.get("/usages", response_model=schemas.UsageStats, dependencies=[Depends(deps.get_admin_key)])
def get_usages(
    db: Session = Depends(deps.get_db)
):
    return usage_repo.get_or_create_usage_stats(db)
