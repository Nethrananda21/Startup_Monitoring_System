from __future__ import annotations

from bs4 import BeautifulSoup

from scraper import adapters


def test_startup_india_adapter_extracts_real_link_records(monkeypatch):
    html = """
    <html><head><title>Startup India</title></head>
    <body>
      <h1>Startup India Portal</h1>
      <p>Programs, schemes and challenges for startups across India.</p>
      <a href="/scheme/a">Seed Fund Scheme</a>
      <a href="/challenge/b">Innovation Challenge</a>
    </body></html>
    """
    source = {
        "key": "startup_india_public",
        "name": "Startup India public portal",
        "source_url": "https://www.startupindia.gov.in/content/sih/en/about_startup_portal.html",
        "adapter": "startup_india_public",
    }

    monkeypatch.setattr(adapters, "fetch_page", lambda _: BeautifulSoup(html, "html.parser"))
    records = adapters.scrape_startup_india_public(source)

    assert any(record["record_type"] == "innovation_item" for record in records)
    assert any(record["record_type"] == "startup_metric" for record in records)


def test_data_gov_rows_become_startup_metrics():
    row = {"State": "Maharashtra", "Sector": "FinTech", "Year": "2025", "Count": "123"}
    source = {"key": "dpiit_ogd_startups"}

    normalized = adapters.normalize_startup_dataset_row(row, source, "https://api.data.gov.in/resource/x")

    assert normalized["record_type"] == "startup_metric"
    assert normalized["data"]["state"] == "Maharashtra"
    assert normalized["data"]["metric_value"] == 123


def test_data_gov_catalog_api_link_becomes_resource_url():
    url = adapters.normalize_data_gov_api_url("https://www.data.gov.in/apis/b961c317-9fe7-4de2-bc25-9a15b2ec3782")

    assert url.startswith("https://api.data.gov.in/resource/b961c317-9fe7-4de2-bc25-9a15b2ec3782")
    assert "format=json" in url
