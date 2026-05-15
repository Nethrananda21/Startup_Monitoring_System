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
    monkeypatch.setattr(
        adapters,
        "fetch_startup_india_search_page",
        lambda _: {
            "content": [
                {
                    "id": "startup-1",
                    "name": "Actual DPIIT Startup Private Limited",
                    "dippNumber": "DIPP12345",
                    "dippRecognitionStatus": "RECOGNISED",
                    "dippCertified": True,
                    "state": "Karnataka",
                    "city": "Bengaluru Urban",
                    "industries": ["AI"],
                    "sectors": ["Machine Learning"],
                    "stages": ["Prototype"],
                    "role": "Startup",
                    "published": True,
                }
            ],
            "facetResultPages": [],
            "totalElements": 1,
            "size": 9,
            "last": True,
        },
    )
    records = adapters.scrape_startup_india_public(source)

    startup_records = [record for record in records if record["record_type"] == "startup"]
    assert startup_records
    assert startup_records[0]["normalized"]["dpiit_number"] == "DIPP12345"
    assert startup_records[0]["normalized"]["sector"] == "Machine Learning"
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


def test_ipindia_dashboard_links_become_traceable_ipr_records(monkeypatch):
    html = """
    <html><head><title>IP India Dashboard</title></head>
    <body>
      <h1>IP India Dashboard</h1>
      <a href="/patents">Patent filings</a>
      <a href="/trade-marks">Trade Marks Registry</a>
      <a href="/designs">Design applications</a>
      <a href="/copyright">Copyright office</a>
    </body></html>
    """
    source = {
        "key": "ipindia_dashboard",
        "name": "IP India Dashboard",
        "source_url": "https://www.ipindia.gov.in/ip-dashboard",
        "adapter": "ipindia_dashboard",
    }

    monkeypatch.setattr(adapters, "fetch_page", lambda _: BeautifulSoup(html, "html.parser"))
    records = adapters.scrape_ipindia_dashboard(source)

    ipr_records = [record for record in records if record["record_type"] == "ipr_record"]
    assert len(ipr_records) >= 4
    assert {record["normalized"]["ipr_type"] for record in ipr_records} >= {"patent", "trademark", "design", "copyright"}
    assert all(record["normalized"]["status"] == "public_resource" for record in ipr_records)
