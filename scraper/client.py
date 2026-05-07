from __future__ import annotations

import os
from typing import Any

import httpx


class IngestionClient:
    def __init__(self) -> None:
        self.base_url = os.getenv("SCRAPER_BASE_URL", "http://web").rstrip("/")
        self.token = os.getenv("INTERNAL_API_TOKEN", "")
        self.timeout = float(os.getenv("SCRAPER_HTTP_TIMEOUT", "30"))

    @property
    def headers(self) -> dict[str, str]:
        return {
            "Authorization": f"Bearer {self.token}",
            "Accept": "application/json",
            "Content-Type": "application/json",
        }

    def sources(self) -> list[dict[str, Any]]:
        with httpx.Client(timeout=self.timeout, headers=self.headers) as client:
            response = client.get(f"{self.base_url}/internal/ingestion/sources")
            response.raise_for_status()
            return response.json()["data"]

    def start_run(self, source_key: str, metadata: dict[str, Any] | None = None) -> int:
        with httpx.Client(timeout=self.timeout, headers=self.headers) as client:
            response = client.post(
                f"{self.base_url}/internal/ingestion/runs",
                json={"source_key": source_key, "metadata": metadata or {}},
            )
            response.raise_for_status()
            return int(response.json()["data"]["id"])

    def store_record(self, run_id: int, record: dict[str, Any]) -> int:
        payload = {
            "run_id": run_id,
            "record_type": record["record_type"],
            "external_id": record.get("external_id"),
            "source_url": record.get("source_url"),
            "fetched_at": record.get("fetched_at"),
            "payload": record.get("payload", {}),
            "normalized": record.get("normalized", {}),
        }

        with httpx.Client(timeout=self.timeout, headers=self.headers) as client:
            response = client.post(f"{self.base_url}/internal/ingestion/records", json=payload)
            response.raise_for_status()
            return int(response.json()["data"]["id"])

    def complete_run(
        self,
        run_id: int,
        status: str,
        items_discovered: int,
        items_stored: int,
        error_message: str | None = None,
        metadata: dict[str, Any] | None = None,
    ) -> None:
        with httpx.Client(timeout=self.timeout, headers=self.headers) as client:
            response = client.post(
                f"{self.base_url}/internal/ingestion/runs/{run_id}/complete",
                json={
                    "status": status,
                    "items_discovered": items_discovered,
                    "items_stored": items_stored,
                    "error_message": error_message,
                    "metadata": metadata or {},
                },
            )
            response.raise_for_status()
