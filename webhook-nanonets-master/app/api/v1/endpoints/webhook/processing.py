from typing import Any, Dict, Optional

import requests

from app.core.storage import (
    get_storage_backend,
    join_storage_path,
    reserve_unique_storage_file_stem,
)
from app.db import usage as usage_repo
from app.db.session import SessionLocal

from .naming import (
    extract_invoice_number_ocr,
    make_fallback_folder_name,
    normalize_invoice_number,
    sanitize_source_type,
)
from .payload_utils import get_last_original_url, get_result_value, get_signed_urls
from .transform import build_transformed_export_payload


def process_webhook_payload(
    body: Dict[str, Any], source_type_header: Optional[str], include_pdf: bool = False
) -> None:
    storage = get_storage_backend()
    source_type = sanitize_source_type(source_type_header)
    storage_directory = source_type

    invoice_number_raw = extract_invoice_number_ocr(body)
    base_file_stem = normalize_invoice_number(invoice_number_raw) or make_fallback_folder_name()
    signed_urls = get_signed_urls(body)
    original_url, _signed_url_key = get_last_original_url(signed_urls)
    should_write_pdf = include_pdf and bool(original_url)

    file_stem = reserve_unique_storage_file_stem(
        storage, storage_directory, base_file_stem, should_write_pdf
    )
    pdf_filename = f"{file_stem}.pdf"
    json_filename = f"{file_stem}.json"
    pdf_path = join_storage_path(storage_directory, pdf_filename)

    if should_write_pdf:
        try:
            storage.save_url(original_url, pdf_path)
        except (requests.RequestException, OSError):
            pass

    document_file_name = (
        pdf_filename
        if should_write_pdf
        else str(get_result_value(body, "input") or pdf_filename)
    )
    document_file_url = original_url or str(get_result_value(body, "file_url") or "")

    transformed_payload = build_transformed_export_payload(
        body, document_file_name, document_file_url
    )
    transformed_json_path = join_storage_path(storage_directory, json_filename)
    storage.save_json(transformed_json_path, transformed_payload)

    db = SessionLocal()
    try:
        usage_repo.increment_webhook_usage(db)
    finally:
        db.close()
