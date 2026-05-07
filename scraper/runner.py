from __future__ import annotations

import os
import sys
import time
from typing import Any

from scraper.adapters import run_adapter
from scraper.client import IngestionClient


def main() -> int:
    source_filter = set(filter(None, os.getenv("SCRAPER_SOURCES", "").split(",")))
    delay = float(os.getenv("SCRAPER_DELAY_SECONDS", "1.5"))
    client = IngestionClient()

    sources = client.sources()
    if source_filter:
        sources = [source for source in sources if source["key"] in source_filter]

    for source in sources:
        run_id = client.start_run(source["key"], metadata={"adapter": source["adapter"]})
        stored = 0
        discovered = 0
        try:
            records = run_adapter(source)
            discovered = len(records)
            for record in records:
                client.store_record(run_id, record)
                stored += 1
            status = "succeeded" if stored else "partial"
            client.complete_run(run_id, status, discovered, stored, metadata={"adapter": source["adapter"]})
            print(f"{source['key']}: {status}; stored={stored}; discovered={discovered}")
        except Exception as exc:  # noqa: BLE001 - failure must be persisted for source health.
            client.complete_run(run_id, "failed", discovered, stored, error_message=str(exc))
            print(f"{source['key']}: failed; {exc}", file=sys.stderr)
        time.sleep(delay)

    return 0


if __name__ == "__main__":
    raise SystemExit(main())
