"""The whole service with the real models."""

from datetime import timedelta

import pytest
from conftest import blurred, jpeg
from PIL import Image

from app.main import app


def test_a_clear_portrait_is_fine(send, portrait):
    answer = send(portrait, source="profile", ref="01abc").json()
    assert (answer["verdict"], answer["reasons"]) == ("ok", [])
    assert answer["scores"]["faces"] == 1


@pytest.mark.parametrize(
    ("make", "reason"),
    [
        (lambda p: Image.new("RGB", (600, 600), "orange"), "no_face"),
        (lambda p: p.crop((0, 300, 512, 512)), "no_face"),
        (lambda p: blurred(p, 5), "blurry"),
        (lambda p: p.point(lambda v: v // 14), "too_dark"),
        (lambda p: _side_by_side(p, p), "many_faces"),
    ],
)
def test_unusable_photos_are_refused_with_the_reason(send, portrait, make, reason):
    answer = send(make(portrait)).json()
    assert answer["verdict"] == "refuse"
    assert reason in answer["reasons"]


def test_a_photo_taken_sideways_is_turned_first(send, portrait):
    exif = Image.Exif()
    exif[0x0112] = 6
    import io

    out = io.BytesIO()
    portrait.rotate(90, expand=True).save(out, "JPEG", exif=exif)
    assert send(out.getvalue()).json()["verdict"] == "ok"


@pytest.mark.parametrize("data", [b"", b"not a picture", b"GIF89a" + b"\0" * 50])
def test_other_files_are_refused(send, data):
    assert send(data).status_code == 422


def test_a_picture_that_unpacks_to_too_much_is_not_opened(send):
    import io

    out = io.BytesIO()
    Image.new("1", (9000, 9000)).save(out, "PNG")
    assert send(out.getvalue()).status_code == 422


def test_the_same_still_picture_is_no_face_scan(client, portrait):
    files = {name: ("p", jpeg(portrait)) for name in ("photo", "selfie", "turned")}
    answer = client.post("/v1/faces", files=files).json()
    assert (answer["verdict"], answer["reasons"]) == ("refuse", ["not_turned"])


def test_same_person(client, portrait):
    ask = lambda other: client.post("/v1/same", files={"photo": ("p", jpeg(portrait)), "known_photo": ("p", jpeg(other))}).json()  # noqa: E731
    assert ask(portrait.transpose(Image.Transpose.FLIP_LEFT_RIGHT))["same"] is True
    assert ask(Image.new("RGB", (300, 300), "orange"))["same"] is False


@pytest.mark.parametrize("path", ["/v1/status", "/v1/logs", "/v1/scan"])
def test_the_key_is_needed(client, path):
    ask = client.post if path == "/v1/scan" else client.get
    assert ask(path, headers={"X-Api-Key": "wrong"}).status_code == 401
    assert client.get("/health", headers={"X-Api-Key": ""}).json() == {"status": "ok"}
    assert client.get("/docs").status_code == 404


def test_everything_is_logged_and_counted_without_personal_details(client, send, portrait):
    before = client.get("/v1/status").json()["total"]
    send(portrait, source="google", ref="01abc")
    send(Image.new("RGB", (600, 600), "orange"))
    after = client.get("/v1/status?days=7").json()
    assert after["total"]["scans"] == before["scans"] + 2
    assert after["total"]["refuse"] == before["refuse"] + 1
    assert len(after["days"]) == 7
    assert after["sources"]["google"] >= 1

    lines = client.get("/v1/logs?limit=2").json()["lines"]
    assert [(line["event"], line["verdict"]) for line in lines] == [("scan", "refuse"), ("scan", "ok")]
    assert lines[1]["ref"] == "01abc"


def test_old_log_files_are_removed(client):
    journal = app.state.journal
    today = journal.now().date()
    old, recent = (journal._file(today - timedelta(days=n)) for n in (91, 5))
    for file in (old, recent):
        file.write_text("{}\n")
    (journal._folder / "notes.txt").write_text("mine")
    journal._pruned = None
    journal.write("started")
    assert not old.exists()
    assert recent.exists()
    assert (journal._folder / "notes.txt").exists()


def _side_by_side(a: Image.Image, b: Image.Image) -> Image.Image:
    both = Image.new("RGB", (a.width * 2, a.height))
    both.paste(a, (0, 0))
    both.paste(b, (a.width, 0))
    return both
