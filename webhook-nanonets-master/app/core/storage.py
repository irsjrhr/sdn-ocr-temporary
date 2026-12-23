import json
import os
import posixpath
from functools import lru_cache
from io import BytesIO
from typing import Any, Dict, Optional

import requests

from app.core.config import settings


class StorageBackend:
    def exists(self, relative_path: str) -> bool:
        raise NotImplementedError

    def save_json(self, relative_path: str, payload: Dict[str, Any]) -> None:
        raise NotImplementedError

    def save_url(self, download_url: str, relative_path: str) -> None:
        raise NotImplementedError


class LocalStorage(StorageBackend):
    def __init__(self, base_path: str) -> None:
        self.base_path = base_path
        os.makedirs(self.base_path, exist_ok=True)

    def _resolve_path(self, relative_path: str) -> str:
        normalized_path = os.path.normpath(relative_path)
        if normalized_path.startswith("..") or os.path.isabs(normalized_path):
            raise ValueError("Invalid storage path")
        return os.path.join(self.base_path, normalized_path)

    def exists(self, relative_path: str) -> bool:
        return os.path.exists(self._resolve_path(relative_path))

    def save_json(self, relative_path: str, payload: Dict[str, Any]) -> None:
        destination_path = self._resolve_path(relative_path)
        os.makedirs(os.path.dirname(destination_path), exist_ok=True)
        with open(destination_path, "w") as transformed_file:
            json.dump(payload, transformed_file, indent=4)

    def save_url(self, download_url: str, relative_path: str) -> None:
        destination_path = self._resolve_path(relative_path)
        os.makedirs(os.path.dirname(destination_path), exist_ok=True)
        with requests.get(download_url, stream=True, timeout=60) as response:
            response.raise_for_status()
            with open(destination_path, "wb") as file_handle:
                for chunk in response.iter_content(chunk_size=8192):
                    if chunk:
                        file_handle.write(chunk)


class MinioStorage(StorageBackend):
    def __init__(
        self,
        endpoint: str,
        access_key: str,
        secret_key: str,
        bucket: str,
        secure: bool,
        prefix: str = "",
    ) -> None:
        if not endpoint or not access_key or not secret_key or not bucket:
            raise ValueError(
                "MINIO_ENDPOINT, MINIO_ACCESS_KEY, MINIO_SECRET_KEY, and "
                "MINIO_BUCKET are required when STORAGE_DRIVER=minio"
            )

        try:
            from minio import Minio
        except ImportError as exc:
            raise RuntimeError(
                "Package 'minio' is required when STORAGE_DRIVER=minio. "
                "Install dependencies with: pip install -r requirements.txt"
            ) from exc

        self.client = Minio(
            endpoint,
            access_key=access_key,
            secret_key=secret_key,
            secure=secure,
        )
        self.bucket = bucket
        self.prefix = prefix.strip("/")
        self._ensure_bucket()

    def _ensure_bucket(self) -> None:
        if not self.client.bucket_exists(self.bucket):
            self.client.make_bucket(self.bucket)

    def _object_name(self, relative_path: str) -> str:
        normalized_path = posixpath.normpath(relative_path.replace("\\", "/").strip("/"))
        if (
            normalized_path in {"", "."}
            or normalized_path == ".."
            or normalized_path.startswith("../")
        ):
            raise ValueError("Invalid storage path")
        if self.prefix:
            return f"{self.prefix}/{normalized_path}"
        return normalized_path

    def exists(self, relative_path: str) -> bool:
        from minio.error import S3Error

        try:
            self.client.stat_object(self.bucket, self._object_name(relative_path))
            return True
        except S3Error as exc:
            if exc.code in {"NoSuchKey", "NoSuchObject", "NoSuchBucket"}:
                return False
            raise

    def save_json(self, relative_path: str, payload: Dict[str, Any]) -> None:
        payload_bytes = json.dumps(payload, indent=4).encode("utf-8")
        self.client.put_object(
            self.bucket,
            self._object_name(relative_path),
            BytesIO(payload_bytes),
            length=len(payload_bytes),
            content_type="application/json",
        )

    def save_url(self, download_url: str, relative_path: str) -> None:
        with requests.get(download_url, stream=True, timeout=60) as response:
            response.raise_for_status()
            response.raw.decode_content = True
            content_length = response.headers.get("content-length")
            try:
                length = int(content_length) if content_length else -1
            except ValueError:
                length = -1
            put_options: Dict[str, Any] = {
                "content_type": response.headers.get(
                    "content-type", "application/octet-stream"
                )
            }
            if length == -1:
                put_options["part_size"] = 10 * 1024 * 1024

            self.client.put_object(
                self.bucket,
                self._object_name(relative_path),
                response.raw,
                length=length,
                **put_options,
            )


def join_storage_path(*parts: Optional[str]) -> str:
    return "/".join(
        str(part).strip("/\\") for part in parts if part is not None and part != ""
    )


def reserve_unique_storage_file_stem(
    storage: StorageBackend,
    directory: Optional[str],
    base_file_stem: str,
    include_pdf: bool,
) -> str:
    candidate_name = base_file_stem
    suffix = 0

    while True:
        json_path = join_storage_path(directory, f"{candidate_name}.json")
        pdf_path = join_storage_path(directory, f"{candidate_name}.pdf")
        json_exists = storage.exists(json_path)
        pdf_exists = storage.exists(pdf_path) if include_pdf else False
        if not json_exists and not pdf_exists:
            return candidate_name

        suffix += 1
        candidate_name = f"{base_file_stem}_{suffix}"


@lru_cache
def get_storage_backend() -> StorageBackend:
    storage_driver = settings.STORAGE_DRIVER.lower()
    if storage_driver == "local":
        return LocalStorage(settings.STORAGE_PATH)
    if storage_driver == "minio":
        return MinioStorage(
            endpoint=settings.MINIO_ENDPOINT,
            access_key=settings.MINIO_ACCESS_KEY,
            secret_key=settings.MINIO_SECRET_KEY,
            bucket=settings.MINIO_BUCKET,
            secure=settings.MINIO_SECURE,
            prefix=settings.MINIO_PREFIX,
        )

    raise ValueError("STORAGE_DRIVER must be either 'local' or 'minio'")
