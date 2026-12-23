import json
from typing import Any, Dict, Optional

from fastapi import APIRouter, BackgroundTasks, Depends, Request

from app.api import deps
from app.db import models

from .processing import process_webhook_payload

router = APIRouter()


def parse_include_pdf_header(raw_value: Optional[str]) -> bool:
    if raw_value is None:
        return False

    return raw_value.strip().lower() in {"1", "true", "yes", "on"}


@router.post("")
async def receive_webhook(
    request: Request,
    background_tasks: BackgroundTasks,
    _api_key: models.APIKey = Depends(deps.get_api_key),
) -> Dict[str, Any]:
    try:
        body = await request.json()
    except json.JSONDecodeError:
        return {"error": "Invalid JSON"}

    include_pdf = parse_include_pdf_header(request.headers.get("include-pdf"))
    background_tasks.add_task(
        process_webhook_payload,
        body,
        request.headers.get("source-type"),
        include_pdf,
    )

    return {
        "status": "accepted",
        "message": "Webhook accepted and processed in background.",
    }
