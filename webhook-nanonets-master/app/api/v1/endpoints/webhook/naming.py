import os
import re
from datetime import datetime
import uuid
from typing import Any, Dict, Optional, Tuple
from urllib.parse import unquote, urlparse

from .payload_utils import get_field_prediction_value


def sanitize_source_type(raw_value: Optional[str]) -> Optional[str]:
    if raw_value is None or raw_value == "":
        return None

    if ".." in raw_value:
        return None
    if os.path.sep in raw_value:
        return None
    if os.path.altsep and os.path.altsep in raw_value:
        return None

    return raw_value


def extract_invoice_number_ocr(payload: Dict[str, Any]) -> Optional[str]:
    _, field_value = get_field_prediction_value(payload, "Invoice_Number")
    return field_value or None


def normalize_invoice_number(raw_value: Optional[str]) -> Optional[str]:
    if raw_value is None:
        return None

    without_spaces = re.sub(r"\s+", "", raw_value)
    with_dots = without_spaces.replace("-", ".").replace("/", ".").replace("\\", ".")
    normalized = re.sub(r"[^A-Za-z0-9._]", "_", with_dots)
    normalized = re.sub(r"_+", "_", normalized)
    normalized = re.sub(r"\.+", ".", normalized).strip("._")

    if normalized == "":
        return None

    return normalized


def reserve_unique_folder(storage_base: str, base_folder_name: str) -> Tuple[str, str]:
    candidate_name = base_folder_name
    suffix = 0

    while True:
        candidate_path = os.path.join(storage_base, candidate_name)
        try:
            os.mkdir(candidate_path)
            return candidate_name, candidate_path
        except FileExistsError:
            suffix += 1
            candidate_name = f"{base_folder_name}_{suffix}"


def reserve_unique_file_stem(
    storage_base: str, base_file_stem: str, include_pdf: bool
) -> str:
    candidate_name = base_file_stem
    suffix = 0

    while True:
        json_path = os.path.join(storage_base, f"{candidate_name}.json")
        pdf_path = os.path.join(storage_base, f"{candidate_name}.pdf")
        json_exists = os.path.exists(json_path)
        pdf_exists = os.path.exists(pdf_path) if include_pdf else False
        if not json_exists and not pdf_exists:
            return candidate_name

        suffix += 1
        candidate_name = f"{base_file_stem}_{suffix}"


def make_fallback_folder_name() -> str:
    timestamp = datetime.now().strftime("%Y%m%d_%H%M%S")
    unique_id = str(uuid.uuid4())[:8]
    return f"{timestamp}_{unique_id}"


def build_download_filename(download_url: str, signed_url_key: Optional[str]) -> str:
    if signed_url_key:
        key_basename = os.path.basename(signed_url_key)
        if key_basename:
            return key_basename

    parsed_path = unquote(urlparse(download_url).path)
    url_basename = os.path.basename(parsed_path)
    if url_basename:
        return url_basename

    return "downloaded_file"
