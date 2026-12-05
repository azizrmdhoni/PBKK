"""Exercise staff event and stock workflows against the local demo."""
import argparse
from datetime import datetime, timedelta, timezone
import re
import uuid

from smoke import Client


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("base")
    args = parser.parse_args()
    staff = Client(args.base)
    staff.login("admin")
    event_name = "Uji Acara " + uuid.uuid4().hex[:8]
    path = "admin/events"
    now = datetime.now(timezone(timedelta(hours=7)))
    event = {
        "event_name": event_name,
        "category_id": "1",
        "organizer_id": "2",
        "status": "published",
        "description": "Acara pengujian TIKETIN",
        "event_date": (now + timedelta(days=10)).date().isoformat(),
        "start_time": "16:30",
        "end_time": "18:30",
        "venue": "Studio Tiketin",
        "city": "Jakarta",
        "address": "Jl. Contoh 14",
    }
    url, page = staff.submit(path, path + "/new", **event)
    event_id = re.search(r"/admin/events/(\d+)$", url)[1]
    edit = f"{path}/{event_id}"
    public_path = re.search(r'/events/(uji-acara-[\w-]+)">Lihat acara', page)[1]
    public_path = "events/" + public_path
    assert event_name in staff.page(path)
    _, page = staff.submit(edit, edit, **{**event, "venue": "Studio Utama", "_method": "PUT"})
    assert "Studio Utama" in page and "Acara tersimpan" in page

    window = (now - timedelta(minutes=2)).strftime("%Y-%m-%dT%H:%M")
    deadline = (now + timedelta(days=5)).strftime("%Y-%m-%dT%H:%M")
    _, page = staff.submit(edit + "/tickets", edit, ticket_name="Uji Regular", price="50000", quota="2",
                           max_per_order="2", sale_start=window, sale_end=deadline, status="active")
    assert "Tipe tiket tersimpan" in page
    _, page = staff.submit(edit + "/officers", edit, officer_id="3")
    assert "Petugas ditugaskan" in page

    customer = Client(args.base)
    customer.login("customer")
    source = customer.page(public_path)
    tier = re.search(r'/customer/checkout/(\d+)">Pilih tiket Uji Regular', source)[1]
    assert "2 tiket tersedia" in source
    checkout = f"customer/checkout/{tier}"
    payload = {"event_id": event_id, "ticket_id": tier, "attendee_name[]": ["Uji Satu", "Uji Dua"],
               "attendee_email[]": ["satu@example.test", "dua@example.test"]}
    url, _ = customer.submit("customer/bookings", checkout, **payload)
    order = re.search(r"/(customer/bookings/TK-[A-F0-9]+)$", url)[1]
    assert "Tiket habis" in customer.page(public_path)
    _, page = customer.submit(order + "/cancel", order)
    assert "Pemesanan dibatalkan" in page
    assert "2 tiket tersedia" in customer.page(public_path)

    staff.submit(edit + "/officers/3/remove", edit)
    officer = Client(args.base)
    officer.login("officer")
    officer.page("officer/check-in?event=" + event_id, expected=404)

    staff.submit(edit, edit, _method="DELETE")
    customer.page(public_path, expected=404)
    print("PASS: event create/edit/archive, ticket types, assignment, reservation capacity and cancellation.")


if __name__ == "__main__":
    main()
