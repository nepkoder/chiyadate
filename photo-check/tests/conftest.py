import io
import os
from pathlib import Path

import pytest
from PIL import Image, ImageFilter

KEY = "test-key-that-is-long-enough"
os.environ["PHOTO_CHECK_KEY"] = KEY


@pytest.fixture(scope="session")
def client(tmp_path_factory):
    os.environ["PHOTO_CHECK_LOGS"] = str(tmp_path_factory.mktemp("logs"))
    from fastapi.testclient import TestClient

    from app.main import app

    with TestClient(app, headers={"X-Api-Key": KEY}) as c:
        yield c


@pytest.fixture(scope="session")
def portrait() -> Image.Image:
    """Eileen Collins, NASA. In the public domain."""
    return Image.open(Path(__file__).parent / "pictures/astronaut.jpg").convert("RGB")


@pytest.fixture
def send(client):
    def _send(picture, **form):
        return client.post("/v1/scan", files={"photo": ("p", picture if isinstance(picture, bytes) else jpeg(picture))}, data=form)

    return _send


def jpeg(picture: Image.Image) -> bytes:
    out = io.BytesIO()
    picture.save(out, "JPEG", quality=88)
    return out.getvalue()


def blurred(picture: Image.Image, radius: float) -> Image.Image:
    return picture.filter(ImageFilter.GaussianBlur(radius))
