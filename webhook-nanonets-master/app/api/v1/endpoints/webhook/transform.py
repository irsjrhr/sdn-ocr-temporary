import re
from datetime import datetime, timezone
from typing import Any, Dict, List, Optional

from .payload_utils import get_field_prediction_value, get_predictions, get_result_value


def _iso_utc_now() -> str:
    return datetime.now(timezone.utc).isoformat(timespec="microseconds").replace(
        "+00:00", "Z"
    )


def _normalize_invoice_id_value(raw_value: str) -> str:
    without_spaces = re.sub(r"\s+", "", raw_value)
    return without_spaces


def _normalize_vendor_name(raw_value: str) -> str:
    compact = re.sub(r"\s*\.\s*", ".", raw_value.strip())
    return re.sub(r"\s{2,}", " ", compact)


def _to_iso_date(raw_value: str) -> str:
    value = raw_value.strip()
    if value == "":
        return ""

    formats = ("%Y-%m-%d", "%d.%m.%Y", "%m/%d/%Y", "%d/%m/%Y")
    for fmt in formats:
        try:
            parsed = datetime.strptime(value, fmt)
            return parsed.strftime("%Y-%m-%d")
        except ValueError:
            continue

    return value


def _to_compact_number(raw_value: str) -> str:
    value = raw_value.strip()
    if value == "":
        return ""

    negative = value.startswith("-")
    digits = "".join(ch for ch in value if ch.isdigit())
    if digits == "":
        return ""
    return f"-{digits}" if negative else digits


def _to_quantity_number(raw_value: str) -> str:
    value = re.sub(r"\s+", "", raw_value.strip())
    if value == "":
        return ""

    value = value.replace(",", ".")
    value = re.sub(r"[^0-9.\-]", "", value)
    value = re.sub(r"\.{2,}", ".", value)
    return value


def _to_currency_enum(raw_value: str) -> str:
    value = raw_value.strip()
    if value == "":
        return ""
    if value.upper() == "IDR":
        return "other"
    return value.lower()


def _make_datapoint(
    schema_id: str, value: str, value_type: str, confidence: Optional[float]
) -> Dict[str, Any]:
    return {
        "category": "datapoint",
        "schema_id": schema_id,
        "rir_confidence": confidence,
        "value": value,
        "type": value_type,
    }


def _build_line_items_children(payload: Dict[str, Any]) -> List[Dict[str, Any]]:
    table_cells = []
    for item in get_predictions(payload):
        if item.get("type") == "table" and isinstance(item.get("cells"), list):
            table_cells = [cell for cell in item["cells"] if isinstance(cell, dict)]
            break

    rows: Dict[int, Dict[str, str]] = {}
    for cell in table_cells:
        row = cell.get("row")
        label = cell.get("label")
        text = cell.get("text")
        if not isinstance(row, int) or row < 1:
            continue
        if not isinstance(label, str) or label == "":
            continue
        if not isinstance(text, str):
            text = ""

        if row not in rows:
            rows[row] = {}
        rows[row][label] = text.strip()

    line_items: List[Dict[str, Any]] = []
    for row_number in sorted(rows.keys()):
        row = rows[row_number]
        line_items.append(
            {
                "category": "tuple",
                "schema_id": "line_item",
                "children": [
                    _make_datapoint("item_code", row.get("Code", ""), "string", None),
                    _make_datapoint(
                        "item_description", row.get("Description", ""), "string", None
                    ),
                    _make_datapoint(
                        "item_quantity",
                        _to_quantity_number(row.get("Quantity", "")),
                        "number",
                        None,
                    ),
                    _make_datapoint("item_uom", row.get("UOM", ""), "string", None),
                    _make_datapoint("item_amount_base", "", "number", None),
                    _make_datapoint(
                        "item_amount",
                        _to_compact_number(row.get("Unit_Price", "")),
                        "number",
                        None,
                    ),
                    _make_datapoint("item_total_base", "", "number", None),
                    _make_datapoint(
                        "item_amount_total",
                        _to_compact_number(row.get("Total_Amount", "")),
                        "number",
                        None,
                    ),
                ],
            }
        )

    return line_items


def build_transformed_export_payload(
    payload: Dict[str, Any], document_file_name: str, document_file_url: str
) -> Dict[str, Any]:
    invoice_conf, invoice_value = get_field_prediction_value(payload, "Invoice_Number")
    po_conf, po_value = get_field_prediction_value(payload, "PO_Number")
    invoice_date_conf, invoice_date_value = get_field_prediction_value(
        payload, "Invoice_Date"
    )
    due_date_conf, due_date_value = get_field_prediction_value(payload, "Due_Date")
    subtotal_conf, subtotal_value = get_field_prediction_value(payload, "Sub_Total")
    total_conf, total_value = get_field_prediction_value(payload, "Total_Amount")
    due_amount_conf, due_amount_value = get_field_prediction_value(payload, "Due_Amount")
    currency_conf, currency_value = get_field_prediction_value(payload, "Currency")
    vendor_name_conf, vendor_name_value = get_field_prediction_value(
        payload, "Vendor_Name"
    )
    vendor_address_conf, vendor_address_value = get_field_prediction_value(
        payload, "Vendor_Address"
    )
    vendor_tax_conf, vendor_tax_value = get_field_prediction_value(
        payload, "Vendor_Tax_ID"
    )

    now_utc = _iso_utc_now()

    transformed = {
        "pagination": {
            "total": 1,
            "total_pages": 1,
            "next": None,
            "previous": None,
        },
        "results": [
            {
                "url": "",
                "status": "exporting",
                "arrived_at": now_utc,
                "exported_at": None,
                "export_failed_at": None,
                "document": {
                    "url": "",
                    "file_name": document_file_name,
                    "file": document_file_url,
                },
                "modifier": {
                    "url": "",
                    "username": "",
                },
                "schema": {
                    "url": "",
                },
                "metadata": {},
                "content": [
                    {
                        "category": "section",
                        "schema_id": "invoice_details_section",
                        "children": [
                            _make_datapoint(
                                "invoice_id",
                                _normalize_invoice_id_value(invoice_value),
                                "string",
                                invoice_conf,
                            ),
                            _make_datapoint("order_id", po_value, "string", po_conf),
                            _make_datapoint(
                                "date_issue",
                                _to_iso_date(invoice_date_value),
                                "date",
                                invoice_date_conf,
                            ),
                            _make_datapoint(
                                "date_due",
                                _to_iso_date(due_date_value),
                                "date",
                                due_date_conf,
                            ),
                        ],
                    },
                    {
                        "category": "section",
                        "schema_id": "payment_info_section",
                        "children": [],
                    },
                    {
                        "category": "section",
                        "schema_id": "totals_section",
                        "children": [
                            _make_datapoint(
                                "amount_total_base",
                                _to_compact_number(subtotal_value),
                                "number",
                                subtotal_conf,
                            ),
                            _make_datapoint("amount_total_tax", "", "number", None),
                            _make_datapoint(
                                "amount_total",
                                _to_compact_number(total_value),
                                "number",
                                total_conf,
                            ),
                            _make_datapoint(
                                "amount_due",
                                _to_compact_number(due_amount_value),
                                "number",
                                due_amount_conf,
                            ),
                            _make_datapoint(
                                "currency",
                                _to_currency_enum(currency_value),
                                "enum",
                                currency_conf,
                            ),
                            {
                                "category": "multivalue",
                                "schema_id": "tax_details",
                                "children": [],
                            },
                        ],
                    },
                    {
                        "category": "section",
                        "schema_id": "vendor_section",
                        "children": [
                            _make_datapoint(
                                "sender_name",
                                _normalize_vendor_name(vendor_name_value),
                                "string",
                                vendor_name_conf,
                            ),
                            _make_datapoint(
                                "sender_address",
                                vendor_address_value,
                                "string",
                                vendor_address_conf,
                            ),
                            _make_datapoint(
                                "sender_vat_id",
                                vendor_tax_value,
                                "string",
                                vendor_tax_conf,
                            ),
                        ],
                    },
                    {
                        "category": "section",
                        "schema_id": "Other_section",
                        "children": [],
                    },
                    {
                        "category": "section",
                        "schema_id": "line_items_section",
                        "children": [
                            {
                                "category": "multivalue",
                                "schema_id": "line_items",
                                "children": _build_line_items_children(payload),
                            }
                        ],
                    },
                ],
                "automated": False,
                "modified_at": now_utc,
                "assigned_at": now_utc,
            }
        ],
    }

    return transformed

