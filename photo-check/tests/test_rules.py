"""The rules, without the models: every doubt goes to a person, only clear cases are refused."""

from dataclasses import replace

import pytest

from app.config import Settings
from app.engine import Compared, Face, Seen
from app.rules import judge, judge_faces

S = Settings(key="x" * 24, _env_file=None)
FACE = Face(score=0.95, share=0.3, sharpness=300, turn=0.02)
GOOD = Seen(width=800, height=800, explicit=0.01, nudity=0.01, revealing=0.05, drawing=0.01, light=200, faces=(FACE,))


@pytest.mark.parametrize(
    ("change", "verdict", "reasons"),
    [
        ({}, "ok", []),
        ({"explicit": 0.9}, "refuse", ["nudity"]),
        ({"nudity": 0.9}, "refuse", ["nudity"]),
        ({"explicit": 0.55, "nudity": 0.55}, "refuse", ["nudity"]),
        ({"explicit": 0.55}, "review", ["nudity"]),
        ({"revealing": 0.9}, "review", ["nudity"]),
        ({"drawing": 0.95}, "refuse", ["not_a_photo"]),
        ({"drawing": 0.6}, "review", ["not_a_photo"]),
        ({"faces": ()}, "refuse", ["no_face"]),
        ({"faces": (), "light": 10}, "refuse", ["too_dark"]),
        ({"faces": (FACE, FACE)}, "refuse", ["many_faces"]),
        ({"faces": (FACE, replace(FACE, share=0.08))}, "ok", []),  # somebody far behind
        ({"faces": (replace(FACE, score=0.6),)}, "review", ["no_face"]),
        ({"faces": (replace(FACE, share=0.05),)}, "refuse", ["face_small"]),
        ({"faces": (replace(FACE, sharpness=8),)}, "refuse", ["blurry"]),
        ({"faces": (replace(FACE, sharpness=30),)}, "review", ["blurry"]),
        ({"light": 40}, "review", ["too_dark"]),
        ({"explicit": 0.95, "faces": ()}, "refuse", ["nudity", "no_face"]),  # nudity comes first
    ],
)
def test_photos(change, verdict, reasons):
    assert judge(replace(GOOD, **change), S) == (verdict, reasons)


LIVE = Compared(selfie=GOOD, turned=replace(GOOD, faces=(replace(FACE, turn=-0.4),)), same=0.7, same_live=0.6)


@pytest.mark.parametrize(
    ("change", "verdict", "reasons"),
    [
        ({}, "ok", []),
        ({"turned": replace(GOOD, faces=(replace(FACE, turn=0.4),))}, "ok", []),  # either side will do
        ({"turned": GOOD}, "refuse", ["not_turned"]),  # a photo held in front of the camera
        ({"selfie": replace(GOOD, faces=(replace(FACE, turn=0.3),))}, "refuse", ["not_straight"]),
        ({"selfie": replace(GOOD, faces=())}, "refuse", ["no_face"]),
        ({"turned": replace(GOOD, faces=(FACE, FACE))}, "refuse", ["many_faces"]),
        ({"same": 0.1}, "refuse", ["different_person"]),
        ({"same_live": 0.1}, "refuse", ["different_person"]),
        ({"same": 0.35}, "review", ["different_person"]),
        ({"same": 0.99}, "review", ["same_picture"]),
    ],
)
def test_face_scan(change, verdict, reasons):
    assert judge_faces(replace(LIVE, **change)) == (verdict, reasons)
