"""Run with Python 3 against a seeded Tiketin demo on localhost."""
import argparse
import hashlib
import hmac
import html
import http.cookiejar
import io
import json
import re
import urllib.error
import urllib.parse
import urllib.request
import uuid
import zipfile
from pathlib import Path


class Client:
    def __init__(self, base):
        self.base = base.rstrip("/") + "/"
        self.opener = urllib.request.build_opener(
            urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar())
        )

    def request(self, path, *, form=None, body=None, headers=None, expected=200):
        data = urllib.parse.urlencode(form, doseq=True).encode() if form is not None else body
        request = urllib.request.Request(self.base + path, data=data, headers=headers or {})
        try:
            result = self.opener.open(request, timeout=20)
        except urllib.error.HTTPError as error:
            result = error
        payload = result.read()
        if result.status != expected:
            message = re.search(r"<title>(.*?)</title>", payload.decode("utf8", "replace"))
            raise AssertionError(f"{path}: expected {expected}, got {result.status}: {message and message[1]}")
        return result.geturl(), payload

    def page(self, path, expected=200):
        return self.request(path, expected=expected)[1].decode()

    def submit(self, path, source, **fields):
        page = self.page(source)
        token = re.search(r'name="([^"]*csrf[^"]*)"\s+value="([^"]+)"', page)
        assert token, (path, "CSRF token missing")
        fields[token[1]] = html.unescape(token[2])
        if path == "customer/bookings" and "request_id" not in fields:
            fields["request_id"] = re.search(r'name="request_id" value="([a-f0-9]{32})"', page)[1]
        url, body = self.request(path, form=fields, headers={"Referer": self.base + source})
        return url, body.decode()

    def login(self, role):
        url, _ = self.submit("auth/login", "login", email=role + "@tiketin.test", password="TiketinDemo!26")
        assert url.endswith("officer/check-in" if role == "officer" else role + "/dashboard"), url


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("base")
    parser.add_argument("--secret", help="Signing secret of the isolated demo under test")
    parser.add_argument("--documents", type=Path)
    args = parser.parse_args()

    guest = Client(args.base)
    assert 'id="directory-title"' in guest.page("")
    assert "Design Forward" in guest.page("events?q=Design")
    assert "Coba kata kunci" in guest.page("events?q=super-tidak-ada")
    guest.request("auth/login", form={"email": "customer@tiketin.test", "password": "wrong"}, expected=403)

    customer = Client(args.base)
    email = f"smoke-{uuid.uuid4().hex[:8]}@example.test"
    _, page = customer.submit("auth/register", "register", name="Peserta Uji", email=email, password="Testing!Tiketin26")
    assert "Halo, Peserta" in page
    customer.page("admin/dashboard", expected=403)
    detail = customer.page("events/suara-kota")
    tier = re.search(r'/customer/checkout/(\d+)">Pilih tiket Regular', detail)[1]
    checkout = "customer/checkout/" + tier
    page = customer.page(checkout)
    assert "Ringkasan pesanan" in page
    event = re.search(r'name="event_id" value="(\d+)"', page)[1]
    request_id = re.search(r'name="request_id" value="([a-f0-9]{32})"', page)[1]
    payload = {"event_id": event, "ticket_id": tier, "request_id": request_id,
               "attendee_name[]": ["Peserta Satu", "Peserta Dua"], "attendee_email[]": [email, email]}
    url, order = customer.submit("customer/bookings", checkout, **payload)
    retried, _ = customer.submit("customer/bookings", checkout, **payload)
    assert url == retried, (url, retried)

    code = re.search(r"customer/bookings/(TK-[A-F0-9]+)$", url)[1]
    order_path = "customer/bookings/" + code
    assert "Rp255.000" in order and "Menunggu" in order
    other = Client(args.base)
    other.login("customer")
    other.page(order_path, expected=404)

    _, order = customer.submit("customer/payments", order_path, booking_code=code)
    reference = re.search(r"PAY-[A-F0-9]{20}", order)[0]
    if args.secret:
        def callback(amount, valid=True, expected=200):
            payload = json.dumps({"reference": reference, "amount": amount, "status": "paid"}).encode()
            signature = hmac.new(args.secret.encode(), payload, hashlib.sha256).hexdigest() if valid else "invalid"
            return guest.request("webhooks/payment", body=payload, expected=expected,
                                 headers={"Content-Type": "application/json", "X-Tiketin-Signature": signature})[1]

        callback(255000, valid=False, expected=400)
        callback(10, expected=400)
        for _ in range(2):
            assert json.loads(callback(255000))["payment_status"] == "paid"
        order = customer.page(order_path)
    else:
        _, order = customer.submit("customer/payments/demo", order_path, booking_code=code)
    assert "Lunas" in order
    assert customer.request(order_path + "/receipt")[1].startswith(b"%PDF-")
    tickets = list(dict.fromkeys(re.findall(r"/customer/tickets/(ET-[A-F0-9]{16})", order)))
    assert len(tickets) == 2
    ticket_path = "customer/tickets/" + tickets[0]
    assert "data:image/svg+xml;base64," in html.unescape(customer.page(ticket_path))
    other.page(ticket_path + "/pdf", expected=404)
    _, pdf = customer.request(ticket_path + "/pdf")
    assert pdf.startswith(b"%PDF-")

    officer = Client(args.base)
    officer.login("officer")
    officer.page("admin/events", expected=403)
    check_in = "officer/check-in?event=" + event
    _, result = officer.submit("officer/check-in", check_in, event_id=event, token=tickets[0])
    assert "Check-in berhasil" in result and ("Peserta Satu" in result or "Peserta Dua" in result), re.findall(r'role="(?:alert|status)"[^>]*>.*?</div>', result, re.S)
    _, result = officer.submit("officer/check-in", check_in, event_id=event, token=tickets[0])
    assert "Tiket sudah digunakan" in result

    admin = Client(args.base)
    admin.login("admin")
    for path in ("users", "categories", "events", "bookings", "payments", "tickets"):
        admin.page("admin/" + path)
    report = "admin/reports"
    for kind in ("events", "sales", "payments", "revenue", "categories", "attendees", "attendance"):
        admin.page(report + "?type=" + kind)
    _, report_pdf = admin.request(report + "/pdf?type=attendance")
    assert report_pdf.startswith(b"%PDF-")
    _, excel = admin.request(report + "/xlsx?type=attendance")
    with zipfile.ZipFile(io.BytesIO(excel)) as book:
        assert b"Peserta " in book.read("xl/sharedStrings.xml")

    organizer = Client(args.base)
    organizer.login("organizer")
    assert "Suara Kota Live" in organizer.page("organizer/events")
    organizer.page("admin/users", expected=403)

    if args.documents:
        args.documents.mkdir(parents=True, exist_ok=True)
        (args.documents / "ticket.pdf").write_bytes(pdf)
        (args.documents / "attendance.pdf").write_bytes(report_pdf)
    print("PASS: catalog, registration, CSRF, RBAC, checkout, payment, tickets, check-in, PDF, Excel and reports.")


if __name__ == "__main__":
    main()
