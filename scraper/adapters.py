from __future__ import annotations

import csv
import hashlib
import io
import json
import os
import re
import urllib.robotparser
from collections.abc import Callable, Iterable
from datetime import UTC, datetime
from typing import Any
from urllib.parse import parse_qsl, urlencode, urljoin, urlparse, urlunparse

import httpx
from bs4 import BeautifulSoup
from scrapling.fetchers import Fetcher

Record = dict[str, Any]
Adapter = Callable[[dict[str, Any]], list[Record]]

PUBLIC_DATA_GOV_API_KEY = "579b464db66ec23bdd000001"
USER_AGENT = "StartupIPRMonitor/1.0 public-data-ingestion"


def run_adapter(source: dict[str, Any]) -> list[Record]:
    adapter = ADAPTERS.get(source["adapter"], scrape_generic_source)
    return adapter(source)


def scrape_dpiit_ogd_startups(source: dict[str, Any]) -> list[Record]:
    page = fetch_page(source["source_url"])
    text = soup_text(page)
    links = extract_links(page, source["source_url"])
    records = source_notice_records(source, page, links)

    resource_links = [
        link["href"]
        for link in links
        if "api.data.gov.in/resource/" in link["href"]
        or "data.gov.in/apis/" in link["href"]
        or link["href"].endswith((".csv", ".json"))
        or "/download" in link["href"]
    ]

    for api_url in resource_links[:5]:
        records.extend(records_from_data_gov_resource(source, api_url))

    if not any(record["record_type"] in {"startup", "startup_metric"} for record in records):
        metric_value = first_number_near(text, ["startup", "recognized", "dpiit"]) or max(len(links), 1)
        records.append(
            startup_metric(
                source,
                metric_key="dpiit_catalog_public_observation",
                metric_label="DPIIT catalog public observation",
                metric_value=metric_value,
                unit="count",
                source_url=source["source_url"],
                metadata={"extraction": "catalog_page_text", "links_seen": len(links)},
            )
        )

    return records


def scrape_startup_india_public(source: dict[str, Any]) -> list[Record]:
    page = fetch_page(source["source_url"])
    links = extract_links(page, source["source_url"])
    records = source_notice_records(source, page, links)

    for link in meaningful_links(links, ["scheme", "challenge", "program", "startup", "fund"])[:25]:
        records.append(
            innovation_item(
                source,
                title=link["text"] or "Startup India public item",
                category="Startup India",
                organization="Startup India",
                summary=None,
                source_url=link["href"],
            )
        )

    records.append(
        startup_metric(
            source,
            metric_key="startup_india_public_links_seen",
            metric_label="Startup India public links seen",
            metric_value=max(len(links), 1),
            unit="count",
            source_url=source["source_url"],
            metadata={"extraction": "public_portal_links"},
        )
    )

    return records


def scrape_ipindia_public_search(source: dict[str, Any]) -> list[Record]:
    page = fetch_page(source["source_url"])
    links = extract_links(page, source["source_url"])
    records = source_notice_records(source, page, links)
    records.append(
        ipr_record(
            source,
            ipr_type="patent",
            title=page_title(page) or "IP India public patent search",
            applicant="Controller General of Patents, Designs and Trade Marks",
            status="public_search_available",
            source_url=source["source_url"],
            metadata={"links_seen": len(links), "requires_review": source.get("requires_review", False)},
        )
    )
    return records


def scrape_ipindia_dashboard(source: dict[str, Any]) -> list[Record]:
    page = fetch_page(source["source_url"])
    text = soup_text(page)
    links = extract_links(page, source["source_url"])
    records = source_notice_records(source, page, links)

    for label in ["patent", "trademark", "design", "copyright"]:
        value = first_number_near(text, [label])
        if value:
            records.append(
                startup_metric(
                    source,
                    metric_key=f"ipindia_{label}_indicator",
                    metric_label=f"IP India {label} indicator",
                    metric_value=value,
                    unit="count",
                    source_url=source["source_url"],
                    metadata={"category": "ipr"},
                )
            )

    if len(records) == 1:
        records.append(
            startup_metric(
                source,
                metric_key="ipindia_dashboard_links_seen",
                metric_label="IP India dashboard links seen",
                metric_value=max(len(links), 1),
                unit="count",
                source_url=source["source_url"],
            )
        )

    return records


def scrape_india_innovation_portal(source: dict[str, Any]) -> list[Record]:
    page = fetch_page(source["source_url"])
    links = extract_links(page, source["source_url"])
    records = source_notice_records(source, page, links)
    title = page_heading(page) or page_title(page) or "India Innovation Portal"
    records.append(
        innovation_item(
            source,
            title=title,
            category="Research and Development",
            organization="Government of India",
            summary=summary_text(page),
            source_url=source["source_url"],
        )
    )
    for link in meaningful_links(links, ["innovation", "research", "startup", "portal"])[:15]:
        records.append(
            innovation_item(
                source,
                title=link["text"] or "Innovation portal reference",
                category="Research and Development",
                organization="Government of India",
                summary=None,
                source_url=link["href"],
            )
        )
    return records


def scrape_msme_dashboard(source: dict[str, Any]) -> list[Record]:
    page = fetch_page(source["source_url"])
    links = extract_links(page, source["source_url"])
    return source_notice_records(source, page, links) + [
        startup_metric(
            source,
            metric_key="msme_dashboard_public_links_seen",
            metric_label="MSME dashboard public links seen",
            metric_value=max(len(links), 1),
            unit="count",
            source_url=source["source_url"],
            metadata={"optional": True},
        )
    ]


def scrape_generic_source(source: dict[str, Any]) -> list[Record]:
    page = fetch_page(source["source_url"])
    return source_notice_records(source, page, extract_links(page, source["source_url"]))


def fetch_page(url: str) -> BeautifulSoup:
    if os.getenv("SCRAPER_OBEY_ROBOTS", "true").lower() in {"1", "true", "yes"} and not robots_allowed(url):
        raise RuntimeError(f"Robots policy does not allow fetching {url}")

    response = Fetcher.get(
        url,
        stealthy_headers=True,
        headers={"User-Agent": USER_AGENT},
        timeout=30,
    )
    html = getattr(response, "html", None) or getattr(response, "text", None) or getattr(response, "body", b"")
    if isinstance(html, bytes):
        html = html.decode("utf-8", errors="replace")
    return BeautifulSoup(str(html), "html.parser")


def robots_allowed(url: str) -> bool:
    parsed = urlparse(url)
    robots_url = f"{parsed.scheme}://{parsed.netloc}/robots.txt"
    parser = urllib.robotparser.RobotFileParser()
    parser.set_url(robots_url)

    try:
        response = httpx.get(robots_url, timeout=10, headers={"User-Agent": USER_AGENT})
        if response.status_code >= 400:
            return True
        parser.parse(response.text.splitlines())
        return parser.can_fetch(USER_AGENT, url)
    except httpx.HTTPError:
        return True


def records_from_data_gov_resource(source: dict[str, Any], resource_url: str) -> list[Record]:
    records: list[Record] = []
    url = normalize_data_gov_api_url(resource_url)

    try:
        response = httpx.get(url, timeout=30, headers={"User-Agent": USER_AGENT})
        response.raise_for_status()
    except httpx.HTTPError:
        return records

    content_type = response.headers.get("content-type", "")
    if "json" in content_type or response.text.lstrip().startswith("{"):
        try:
            data = response.json()
        except json.JSONDecodeError:
            return records
        rows = data.get("records") if isinstance(data, dict) else data
    else:
        rows = list(csv.DictReader(io.StringIO(response.text)))

    if not isinstance(rows, list):
        return records

    for row in rows[:500]:
        if not isinstance(row, dict):
            continue
        normalized = normalize_startup_dataset_row(row, source, resource_url)
        records.append(
            {
                "record_type": normalized["record_type"],
                "external_id": normalized["external_id"],
                "source_url": resource_url,
                "fetched_at": utc_now(),
                "payload": {"row": row, "resource_url": resource_url},
                "normalized": normalized["data"],
            }
        )

    return records


def normalize_startup_dataset_row(row: dict[str, Any], source: dict[str, Any], source_url: str) -> dict[str, Any]:
    lower = {str(key).strip().lower().replace(" ", "_"): value for key, value in row.items()}
    name = value_for(lower, ["startup_name", "name", "entity_name", "company_name"])
    state = value_for(lower, ["state", "state_name"])
    sector = value_for(lower, ["sector", "industry", "industry_sector"])
    count = number_from_value(value_for(lower, ["number_of_startups", "startup_count", "count", "total"]))
    year = value_for(lower, ["year", "financial_year", "period"])

    if name:
        external_id = stable_id(source["key"], name, state, sector, source_url)
        return {
            "record_type": "startup",
            "external_id": external_id,
            "data": {
                "external_id": external_id,
                "name": str(name),
                "state": state,
                "sector": sector,
                "industry": value_for(lower, ["industry"]),
                "status": "dpiit_recognized",
                "source_url": source_url,
                "metadata": lower,
            },
        }

    metric_key = "dpiit_recognized_startups"
    external_id = stable_id(source["key"], metric_key, state, sector, year, source_url)
    return {
        "record_type": "startup_metric",
        "external_id": external_id,
        "data": {
            "external_id": external_id,
            "metric_key": metric_key,
            "metric_label": "DPIIT recognized startups",
            "metric_value": count or 1,
            "unit": "count",
            "period": year,
            "state": state,
            "sector": sector,
            "industry": value_for(lower, ["industry"]),
            "source_url": source_url,
            "observed_at": utc_now(),
            "metadata": lower,
        },
    }


def normalize_data_gov_api_url(resource_url: str) -> str:
    parsed = urlparse(resource_url)
    if parsed.netloc.endswith("data.gov.in") and "/apis/" in parsed.path:
        resource_id = parsed.path.rstrip("/").split("/")[-1]
        return (
            f"https://api.data.gov.in/resource/{resource_id}"
            f"?api-key={PUBLIC_DATA_GOV_API_KEY}&format=json&limit=500"
        )

    if "api.data.gov.in" not in parsed.netloc:
        return resource_url

    query = dict(parse_qsl(parsed.query))
    query.setdefault("api-key", PUBLIC_DATA_GOV_API_KEY)
    query.setdefault("format", "json")
    query.setdefault("limit", "500")
    return urlunparse(parsed._replace(query=urlencode(query)))


def source_notice_records(source: dict[str, Any], page: BeautifulSoup, links: list[dict[str, str]]) -> list[Record]:
    title = page_title(page) or source["name"]
    return [
        {
            "record_type": "source_notice",
            "external_id": stable_id(source["key"], title, source["source_url"]),
            "source_url": source["source_url"],
            "fetched_at": utc_now(),
            "payload": {
                "title": title,
                "heading": page_heading(page),
                "summary": summary_text(page),
                "links": links[:50],
            },
            "normalized": {},
        }
    ]


def startup_metric(
    source: dict[str, Any],
    metric_key: str,
    metric_label: str,
    metric_value: float,
    unit: str,
    source_url: str,
    metadata: dict[str, Any] | None = None,
) -> Record:
    external_id = stable_id(source["key"], metric_key, source_url, json.dumps(metadata or {}, sort_keys=True))
    return {
        "record_type": "startup_metric",
        "external_id": external_id,
        "source_url": source_url,
        "fetched_at": utc_now(),
        "payload": {"metric_key": metric_key, "source_url": source_url, "metadata": metadata or {}},
        "normalized": {
            "external_id": external_id,
            "metric_key": metric_key,
            "metric_label": metric_label,
            "metric_value": metric_value,
            "unit": unit,
            "source_url": source_url,
            "observed_at": utc_now(),
            "metadata": metadata or {},
        },
    }


def ipr_record(
    source: dict[str, Any],
    ipr_type: str,
    title: str,
    applicant: str | None,
    status: str,
    source_url: str,
    metadata: dict[str, Any] | None = None,
) -> Record:
    external_id = stable_id(source["key"], ipr_type, title, source_url)
    return {
        "record_type": "ipr_record",
        "external_id": external_id,
        "source_url": source_url,
        "fetched_at": utc_now(),
        "payload": {"title": title, "source_url": source_url, "metadata": metadata or {}},
        "normalized": {
            "external_id": external_id,
            "ipr_type": ipr_type,
            "title": title,
            "applicant": applicant,
            "status": status,
            "source_url": source_url,
            "metadata": metadata or {},
        },
    }


def innovation_item(
    source: dict[str, Any],
    title: str,
    category: str,
    organization: str,
    summary: str | None,
    source_url: str,
) -> Record:
    external_id = stable_id(source["key"], title, source_url)
    return {
        "record_type": "innovation_item",
        "external_id": external_id,
        "source_url": source_url,
        "fetched_at": utc_now(),
        "payload": {"title": title, "summary": summary, "source_url": source_url},
        "normalized": {
            "external_id": external_id,
            "title": clean_text(title),
            "category": category,
            "organization": organization,
            "summary": clean_text(summary) if summary else None,
            "source_url": source_url,
        },
    }


def extract_links(page: BeautifulSoup, base_url: str) -> list[dict[str, str]]:
    links: list[dict[str, str]] = []
    seen: set[str] = set()
    for tag in page.select("a[href]"):
        href = urljoin(base_url, tag.get("href", ""))
        text = clean_text(tag.get_text(" ", strip=True))
        if not href or href.startswith(("mailto:", "javascript:")) or href in seen:
            continue
        seen.add(href)
        links.append({"href": href, "text": text})
    return links


def meaningful_links(links: Iterable[dict[str, str]], keywords: list[str]) -> list[dict[str, str]]:
    lowered = [keyword.lower() for keyword in keywords]
    return [
        link
        for link in links
        if any(keyword in f"{link['text']} {link['href']}".lower() for keyword in lowered)
        and len(link["text"]) >= 4
    ]


def page_title(page: BeautifulSoup) -> str | None:
    return clean_text(page.title.get_text(" ", strip=True)) if page.title else None


def page_heading(page: BeautifulSoup) -> str | None:
    heading = page.select_one("h1, h2")
    return clean_text(heading.get_text(" ", strip=True)) if heading else None


def summary_text(page: BeautifulSoup) -> str | None:
    for tag in page.select("main p, article p, .field-item p, p"):
        text = clean_text(tag.get_text(" ", strip=True))
        if len(text) > 60:
            return text[:800]
    return None


def soup_text(page: BeautifulSoup) -> str:
    return clean_text(page.get_text(" ", strip=True))


def first_number_near(text: str, keywords: list[str]) -> float | None:
    lower = text.lower()
    for keyword in keywords:
        idx = lower.find(keyword.lower())
        if idx == -1:
            continue
        window = text[max(0, idx - 80): idx + 160]
        match = re.search(r"(\d[\d,]*(?:\.\d+)?)", window)
        if match:
            return float(match.group(1).replace(",", ""))
    return None


def number_from_value(value: Any) -> float | None:
    if value is None:
        return None
    match = re.search(r"(\d[\d,]*(?:\.\d+)?)", str(value))
    return float(match.group(1).replace(",", "")) if match else None


def value_for(row: dict[str, Any], keys: list[str]) -> Any:
    for key in keys:
        value = row.get(key)
        if value not in (None, ""):
            return clean_text(str(value)) if isinstance(value, str) else value
    return None


def clean_text(value: str | None) -> str:
    return re.sub(r"\s+", " ", value or "").strip()


def stable_id(*parts: Any) -> str:
    material = "|".join(str(part) for part in parts if part not in (None, ""))
    return hashlib.sha256(material.encode("utf-8")).hexdigest()


def utc_now() -> str:
    return datetime.now(UTC).isoformat()


ADAPTERS: dict[str, Adapter] = {
    "dpiit_ogd_startups": scrape_dpiit_ogd_startups,
    "startup_india_public": scrape_startup_india_public,
    "ipindia_public_search": scrape_ipindia_public_search,
    "ipindia_dashboard": scrape_ipindia_dashboard,
    "india_innovation_portal": scrape_india_innovation_portal,
    "msme_dashboard": scrape_msme_dashboard,
}
