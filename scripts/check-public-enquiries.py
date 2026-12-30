"""Read-only checks for the public TechCloud visitor enquiry paths."""
import concurrent.futures
from urllib.parse import urljoin, urlsplit
import requests
from bs4 import BeautifulSoup

BASE = "https://techcloud.sg"
SERVICES = {
    "managed-it-services": "managed-it",
    "end-user-it-support": "end-user-support",
    "it-staffing": "staffing",
    "it-installation-infrastructure-setup": "infrastructure",
    "project-management": "project-management",
}


def check(path, service=None):
    response = requests.get(BASE + path, timeout=22)
    response.raise_for_status()
    if response.url != BASE + path:
        raise ValueError("unexpected redirect")
    soup = BeautifulSoup(response.content, "html.parser")
    if not soup.h1:
        raise ValueError("missing page heading")
    if path == "/services/":
        links = {urlsplit(urljoin(BASE, a["href"])).path for a in soup.select("main a[href]")}
        if not all("/services/" + slug + "/" in links for slug in SERVICES):
            raise ValueError("missing service link")
        return
    if path == "/services/project-management/":
        link = soup.select_one('main a[href*="service=project-management"]')
        if not link or urljoin(BASE, link["href"]) != BASE + "/contact/?service=project-management#contact-form":
            raise ValueError("project management contact link missing")
        return
    form = soup.select_one("main form#contact-form")
    if not form or form.get("method", "").lower() != "post" or urljoin(BASE, form.get("action", "")) != BASE + "/wp-admin/admin-post.php":
        raise ValueError("enquiry form or destination missing")
    controls = {n.get("name"): n for n in form.select("input[name],select[name],textarea[name]")}
    expected = {"name", "email", "company", "phone", "message", "action", "submission_token", "tc_nonce"}
    expected.update({"item", "quantity", "needed_by", "request_type"} if path == "/shop/" else {"service"})
    if expected.difference(controls) or not all(controls[n].get("value") for n in ["tc_nonce", "submission_token"]):
        raise ValueError("missing enquiry fields")
    if controls["action"].get("value") != "tc_send_enquiry" or not form.select_one("button[type=submit]"):
        raise ValueError("submission control missing")
    if path == "/shop/" and controls["request_type"].get("value") != "equipment":
        raise ValueError("quote type missing")
    if service:
        chosen = controls["service"].select_one("option[selected]")
        if not chosen or chosen.get("value") != service:
            raise ValueError("wrong selected service")


if __name__ == "__main__":
    routes = {"/": None, "/contact/": None, "/services/": None, "/shop/": None, "/contact/?service=project-management": "project-management"}
    routes.update({"/services/" + slug + "/": value for slug, value in SERVICES.items()})
    with concurrent.futures.ThreadPoolExecutor(max_workers=3) as pool:
        jobs = {path: pool.submit(check, path, value) for path, value in routes.items()}
        failed = False
        for path, job in jobs.items():
            try:
                job.result()
                print("OK", path)
            except (requests.RequestException, ValueError) as error:
                print("FAIL", path, str(error))
                failed = True
        raise SystemExit(int(failed))
