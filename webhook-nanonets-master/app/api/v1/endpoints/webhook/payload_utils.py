from typing import Any, Dict, List, Optional, Tuple


RESULT_CONTAINER_KEYS = ("prediction", "signed_urls", "input", "file_url")


def _is_result_container(value: Any) -> bool:
    return isinstance(value, dict) and any(key in value for key in RESULT_CONTAINER_KEYS)


def _iter_result_containers(value: Any) -> List[Dict[str, Any]]:
    if isinstance(value, dict):
        containers: List[Dict[str, Any]] = []
        if _is_result_container(value):
            containers.append(value)

        nested_result = value.get("result")
        if isinstance(nested_result, (dict, list)):
            containers.extend(_iter_result_containers(nested_result))

        return containers

    if isinstance(value, list):
        containers: List[Dict[str, Any]] = []
        for item in value:
            containers.extend(_iter_result_containers(item))
        return containers

    return []


def _result_container_score(container: Dict[str, Any]) -> int:
    prediction = container.get("prediction")
    if isinstance(prediction, list) and prediction:
        return 4
    if isinstance(prediction, list):
        return 3
    if "input" in container or "file_url" in container:
        return 2
    if "signed_urls" in container:
        return 1
    return 0


def get_result_container(payload: Dict[str, Any]) -> Dict[str, Any]:
    if not isinstance(payload, dict):
        return {}

    result = payload.get("result")
    if isinstance(result, (dict, list)):
        containers = _iter_result_containers(result)
        if containers:
            return max(containers, key=_result_container_score)

    if _is_result_container(payload):
        return payload

    return payload


def get_result_value(payload: Dict[str, Any], key: str) -> Any:
    result_container = get_result_container(payload)
    if key in result_container:
        return result_container.get(key)

    result = payload.get("result") if isinstance(payload, dict) else None
    if isinstance(result, (dict, list)):
        for container in _iter_result_containers(result):
            if key in container:
                return container.get(key)

    return payload.get(key) if isinstance(payload, dict) else None


def get_signed_urls(payload: Dict[str, Any]) -> Optional[Any]:
    direct = get_result_value(payload, "signed_urls")
    if direct:
        return direct
    return None


def get_last_original_url(signed_urls: Any) -> Tuple[Optional[str], Optional[str]]:
    if isinstance(signed_urls, dict) and signed_urls:
        last_key = list(signed_urls.keys())[-1]
        last_value = signed_urls[last_key]
        if isinstance(last_value, dict):
            original = last_value.get("original")
            if isinstance(original, str) and original:
                return original, last_key
        elif isinstance(last_value, str) and last_value:
            return last_value, last_key

    if isinstance(signed_urls, list) and signed_urls:
        last_item = signed_urls[-1]
        if isinstance(last_item, dict):
            original = last_item.get("original")
            if isinstance(original, str) and original:
                return original, None
        elif isinstance(last_item, str) and last_item:
            return last_item, None

    return None, None


def get_predictions(payload: Dict[str, Any]) -> List[Dict[str, Any]]:
    prediction = get_result_value(payload, "prediction")
    if not isinstance(prediction, list):
        return []
    return [item for item in prediction if isinstance(item, dict)]


def get_field_prediction_value(
    payload: Dict[str, Any], label: str
) -> Tuple[Optional[float], str]:
    for item in get_predictions(payload):
        if item.get("type") != "field":
            continue
        if item.get("label") != label:
            continue

        score = item.get("score")
        if not isinstance(score, (float, int)):
            score = None
        else:
            score = float(score)

        ocr_text = item.get("ocr_text")
        if not isinstance(ocr_text, str):
            ocr_text = ""
        return score, ocr_text.strip()

    return None, ""

