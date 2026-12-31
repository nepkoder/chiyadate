"""What we make of a picture. Refuse only what is clear; doubts go to a person."""

from enum import StrEnum

from .config import Settings
from .engine import Compared, Seen


class Verdict(StrEnum):
    ok = "ok"
    review = "review"  # a person should look
    refuse = "refuse"


class Reason(StrEnum):
    """Known to Laravel, which has the words for them (App\\Enums\\PhotoProblem)."""

    nudity = "nudity"
    not_a_photo = "not_a_photo"
    no_face = "no_face"
    many_faces = "many_faces"
    face_small = "face_small"
    too_dark = "too_dark"
    blurry = "blurry"

    # Only for the face scan
    not_straight = "not_straight"
    not_turned = "not_turned"
    different_person = "different_person"
    same_picture = "same_picture"


def judge(seen: Seen, s: Settings) -> tuple[Verdict, list[Reason]]:
    """The verdict, and why. The most important reason comes first."""
    refuse: list[Reason] = []
    review: list[Reason] = []

    strongest = max(seen.explicit, seen.nudity)
    if strongest >= s.nudity_refuse or min(seen.explicit, seen.nudity) >= 0.5:
        refuse.append(Reason.nudity)
    elif strongest >= s.nudity_review or seen.revealing >= 0.6:
        review.append(Reason.nudity)

    if seen.drawing >= 0.9:
        refuse.append(Reason.not_a_photo)
    elif seen.drawing >= 0.5:
        review.append(Reason.not_a_photo)

    if not seen.faces:
        # On an almost black picture the light is the real problem.
        refuse.append(Reason.too_dark if seen.light < 30 else Reason.no_face)
    else:
        face = seen.faces[0]
        if face.score < 0.7:
            review.append(Reason.no_face)
        # Small faces in the background do not count.
        if any(f.score >= 0.7 and f.share >= 0.6 * face.share for f in seen.faces[1:]):
            refuse.append(Reason.many_faces)
        if face.share < 0.07:
            refuse.append(Reason.face_small)
        if seen.light < 50:
            (refuse if seen.light < 30 else review).append(Reason.too_dark)
        if face.sharpness < 40:
            (refuse if face.sharpness < 15 else review).append(Reason.blurry)

    if refuse:
        return Verdict.refuse, refuse
    return (Verdict.review, review) if review else (Verdict.ok, [])


def judge_faces(c: Compared) -> tuple[Verdict, list[Reason]]:
    """Whether the live person is the one on the photo."""
    for seen in (c.selfie, c.turned):
        if seen.light < 30:
            return Verdict.refuse, [Reason.too_dark]
        if not seen.faces:
            return Verdict.refuse, [Reason.no_face]
        face = seen.faces[0]
        if any(f.score >= 0.7 and f.share >= 0.6 * face.share for f in seen.faces[1:]):
            return Verdict.refuse, [Reason.many_faces]
        if face.share < 0.15:
            return Verdict.refuse, [Reason.face_small]
        if face.sharpness < 15:
            return Verdict.refuse, [Reason.blurry]

    # A printed or shown photo cannot turn its head. A film can: this makes cheating harder, not impossible.
    straight, turned = c.selfie.faces[0].turn, c.turned.faces[0].turn
    if abs(straight) > 0.2:
        return Verdict.refuse, [Reason.not_straight]
    if abs(turned - straight) < 0.18:
        return Verdict.refuse, [Reason.not_turned]

    if c.same < 0.30 or c.same_live < 0.25:
        return Verdict.refuse, [Reason.different_person]
    review = []
    if c.same < 0.42 or c.same_live < 0.33:
        review.append(Reason.different_person)
    if c.same > 0.975:
        review.append(Reason.same_picture)  # the profile photo itself, sent as the selfie
    return (Verdict.review, review) if review else (Verdict.ok, [])
