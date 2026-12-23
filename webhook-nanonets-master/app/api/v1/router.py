from fastapi import APIRouter
from app.api.v1.endpoints import admin, usage, webhook

api_router = APIRouter()
api_router.include_router(admin.router, prefix="/admin", tags=["admin"])
api_router.include_router(usage.router, prefix="/admin", tags=["admin"])
api_router.include_router(webhook.router, prefix="/webhook", tags=["webhook"])
