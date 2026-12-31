"""The photo check of Chiya Date. Laravel sends a picture, and learns whether it can be a profile photo
and whether the person who sends it is the one on it.

Pictures and faces are looked at in memory and never kept.
"""

import hmac
import time
from contextlib import asynccontextmanager
from datetime import date
from typing import Annotated, Literal

import cv2
import numpy as np
from fastapi import Depends, FastAPI, File, Form, Header, HTTPException, Query, Request, UploadFile
from fastapi.responses import JSONResponse
from pydantic import BaseModel

from .config import settings
from .engine import BadPicture, Engine, read
from .journal import Journal
from .rules import Reason, Verdict, judge, judge_faces

VERSION = "1.0.0"


class Scan(BaseModel):
    verdict: Verdict
    reasons: list[Reason]
    scores: dict[str, float]
    ms: int


@asynccontextmanager
async def life(app: FastAPI):
    s = settings()
    app.state.journal = Journal(s.logs, s.log_days, s.timezone)
    app.state.engine = Engine(s.models)
    app.state.started = time.time()
    app.state.journal.write("started", version=VERSION)
    yield
    app.state.journal.write("stopped")


app = FastAPI(title="Chiya Date photo check", version=VERSION, lifespan=life, docs_url=None, redoc_url=None, openapi_url=None)


def known(request: Request, x_api_key: Annotated[str, Header()] = "") -> None:
    if not hmac.compare_digest(x_api_key.encode(), settings().key.encode()):
        request.app.state.journal.write("denied", path=request.url.path, ip=request.client.host if request.client else None)
        raise HTTPException(401, "Wrong or missing X-Api-Key.")


@app.get("/health")
def health() -> dict:
    """For uptime checks: says only that it works."""
    return {"status": "ok"}


Ref = Annotated[str, Form(max_length=40, pattern=r"^[A-Za-z0-9_-]*$")]


def pictures(request: Request, about: dict, *files: UploadFile) -> list[np.ndarray]:
    """Reads what was sent, or explains why that did not work."""
    s, journal = settings(), request.app.state.journal
    found = []
    for file in files:
        data = file.file.read(s.max_mb * 1024 * 1024 + 1)
        if len(data) > s.max_mb * 1024 * 1024:
            journal.write("failed", **about, problem="file too large")
            raise HTTPException(413, f"The file is larger than {s.max_mb} MB.")
        try:
            found.append(read(data, s.max_pixels))
        except BadPicture as e:
            journal.write("failed", **about, problem=str(e), kb=len(data) // 1024)
            raise HTTPException(422, f"This picture cannot be used: {e}.") from e
    return found


def finish(request: Request, event: str, about: dict, start: float, verdict: Verdict, reasons: list[Reason], scores: dict) -> Scan:
    result = Scan(verdict=verdict, reasons=reasons, scores={k: round(v, 3) for k, v in scores.items()}, ms=round((time.perf_counter() - start) * 1000))
    request.app.state.journal.write(event, **about, **result.model_dump(mode="json"))
    return result


@app.exception_handler(cv2.error)
def broken(request: Request, error: cv2.error) -> JSONResponse:
    request.app.state.journal.write("failed", path=request.url.path, problem="the models could not read it")
    return JSONResponse({"detail": "The check did not work."}, 500)


@app.post("/v1/scan", dependencies=[Depends(known)])
def scan(request: Request, photo: Annotated[UploadFile, File()], source: Annotated[Literal["profile", "google", "other"], Form()] = "other", ref: Ref = "") -> Scan:
    """Can this be a profile photo?"""
    start, about = time.perf_counter(), {"source": source, "ref": ref or None}
    seen = request.app.state.engine.look(*pictures(request, about, photo))
    face = seen.faces[0] if seen.faces else None
    return finish(
        request,
        "scan",
        about,
        start,
        *judge(seen, settings()),
        {
            "explicit": seen.explicit,
            "nudity": seen.nudity,
            "revealing": seen.revealing,
            "drawing": seen.drawing,
            "light": seen.light,
            "faces": len(seen.faces),
            **({"face_score": face.score, "face_share": face.share, "sharpness": face.sharpness} if face else {}),
        },
    )


@app.post("/v1/faces", dependencies=[Depends(known)])
def faces(request: Request, photo: Annotated[UploadFile, File()], selfie: Annotated[UploadFile, File()], turned: Annotated[UploadFile, File()], ref: Ref = "") -> Scan:
    """Is the live person, first looking straight and then turned, the one on the photo?"""
    start, about = time.perf_counter(), {"ref": ref or None}
    c = request.app.state.engine.compare(*pictures(request, about, photo, selfie, turned))
    turns = {name: seen.faces[0].turn for name, seen in (("turn", c.selfie), ("turned", c.turned)) if seen.faces}
    return finish(request, "faces", about, start, *judge_faces(c), {"same": c.same, "same_live": c.same_live, **turns})


@app.post("/v1/same", dependencies=[Depends(known)])
def same(request: Request, photo: Annotated[UploadFile, File()], known_photo: Annotated[UploadFile, File()], ref: Ref = "") -> dict:
    """Does a new photo show the person of an approved one? Then no new face scan is needed."""
    about = {"ref": ref or None}
    score = request.app.state.engine.same(*pictures(request, about, photo, known_photo))
    request.app.state.journal.write("same", **about, same=round(score, 3))
    return {"same": score >= 0.42, "score": round(score, 3)}


@app.get("/v1/status", dependencies=[Depends(known)])
def status(request: Request, days: Annotated[int, Query(ge=1, le=90)] = 30) -> dict:
    """Everything the admin panel shows about this service."""
    state = request.app.state
    return {"status": "ok", "version": VERSION, "uptime_seconds": round(time.time() - state.started), **state.journal.numbers(days)}


@app.get("/v1/logs", dependencies=[Depends(known)])
def logs(request: Request, day: date | None = None, limit: Annotated[int, Query(ge=1, le=500)] = 50) -> dict:
    return {"lines": request.app.state.journal.latest(limit, day)}
