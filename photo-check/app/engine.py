"""Looks at a picture with four small models and reports what is on it. Decides nothing: see rules.py."""

import io
import threading
from dataclasses import dataclass
from pathlib import Path

import cv2
import numpy as np
from PIL import Image, ImageOps

FILES = {"content": "nsfw_mobilenet_v2.pb", "nudity": "open_nsfw.caffemodel", "nudity_net": "open_nsfw.prototxt", "faces": "yunet.onnx", "match": "sface.onnx"}
_KINDS = ("drawing", "hentai", "neutral", "porn", "sexy")
_SIDE = 1280  # larger pictures are made smaller first


class BadPicture(ValueError):
    """Not a picture we can read."""


@dataclass(frozen=True)
class Face:
    score: float  # how sure the model is
    share: float  # width of the face, compared with the shorter side of the picture
    sharpness: float  # below 40 looks blurred, below 15 is unusable
    turn: float  # 0 looks straight ahead, beyond 0.2 to either side is turned


@dataclass(frozen=True)
class Seen:
    width: int
    height: int
    explicit: float  # nudity or sex, first opinion
    nudity: float  # the same, from a model trained by others on other pictures
    revealing: float  # underwear, swimwear, bare chest
    drawing: float
    light: float  # brightness of the lightest parts, 0 to 255
    faces: tuple[Face, ...]  # largest first


@dataclass(frozen=True)
class Compared:
    """A profile photo next to two live pictures: looking straight, then with the head turned."""

    selfie: Seen
    turned: Seen
    same: float  # photo and selfie, -1 to 1. Other people stay below 0.3
    same_live: float  # the two live pictures


def read(data: bytes, max_pixels: int) -> np.ndarray:
    """Decodes a JPEG, PNG or WebP. The size is checked before the pixels are unpacked."""
    try:
        with Image.open(io.BytesIO(data), formats=("JPEG", "PNG", "WEBP")) as picture:
            if picture.width * picture.height > max_pixels:
                raise BadPicture("too many pixels")
            if min(picture.size) < 32:
                raise BadPicture("too small")
            picture = ImageOps.exif_transpose(picture)
            picture.thumbnail((_SIDE, _SIDE))
            if picture.mode != "RGB":  # what is see-through becomes white, as in the app
                picture = picture.convert("RGBA")
                picture = Image.alpha_composite(Image.new("RGBA", picture.size, "white"), picture).convert("RGB")
            return cv2.cvtColor(np.asarray(picture), cv2.COLOR_RGB2BGR)
    except BadPicture:
        raise
    except Exception as e:  # Pillow raises many kinds of errors for broken files
        raise BadPicture("not a readable picture") from e


class Engine:
    def __init__(self, folder: Path):
        path = {name: folder / file for name, file in FILES.items()}
        missing = [str(p) for p in path.values() if not p.is_file()]
        if missing:
            raise RuntimeError(f"Models are missing: {', '.join(missing)}. Run: python scripts/get_models.py")
        self._content = cv2.dnn.readNetFromTensorflow(str(path["content"]))
        self._nudity = cv2.dnn.readNetFromCaffe(str(path["nudity_net"]), str(path["nudity"]))
        self._faces = cv2.FaceDetectorYN.create(str(path["faces"]), "", (320, 320), 0.5, 0.3, 500)
        self._match = cv2.FaceRecognizerSF.create(str(path["match"]), "")
        self._lock = threading.Lock()  # the models keep state while they work

    def look(self, picture: np.ndarray) -> Seen:
        height, width = picture.shape[:2]
        grey = cv2.cvtColor(picture, cv2.COLOR_BGR2GRAY)
        views = [picture]
        if max(height, width) > 1.2 * min(height, width):
            views.append(_middle(picture))  # a long picture is squeezed for the models; its middle is not
        with self._lock:
            kinds = [dict(zip(_KINDS, self._kinds(view), strict=True)) for view in views]
            nudity = max(self._yahoo(view) for view in views)
            faces = tuple(face for face, _ in self._find_faces(picture, grey))
        return Seen(
            width=width,
            height=height,
            faces=faces,
            nudity=nudity,
            explicit=max(k["porn"] + k["hentai"] for k in kinds),
            revealing=max(k["sexy"] for k in kinds),
            drawing=min(k["drawing"] for k in kinds),
            light=float(np.percentile(grey, 95)),
        )

    def compare(self, photo: np.ndarray, selfie: np.ndarray, turned: np.ndarray) -> Compared:
        marks = [self._mark(picture) for picture in (photo, selfie, turned)]
        return Compared(selfie=self.look(selfie), turned=self.look(turned), same=self._same(marks[0], marks[1]), same_live=self._same(marks[1], marks[2]))

    def same(self, one: np.ndarray, other: np.ndarray) -> float:
        return self._same(self._mark(one), self._mark(other))

    def _mark(self, picture: np.ndarray) -> np.ndarray | None:
        """The numbers that describe the largest face. They live only as long as the request."""
        with self._lock:
            faces = self._find_faces(picture, cv2.cvtColor(picture, cv2.COLOR_BGR2GRAY))
            return self._match.feature(self._match.alignCrop(picture, faces[0][1])).copy() if faces else None

    def _same(self, one: np.ndarray | None, other: np.ndarray | None) -> float:
        if one is None or other is None:
            return 0.0
        return float(self._match.match(one, other, cv2.FaceRecognizerSF_FR_COSINE))

    def _kinds(self, picture: np.ndarray) -> list[float]:
        self._content.setInput(cv2.dnn.blobFromImage(picture, 1 / 255, (224, 224), swapRB=True))
        return [float(v) for v in self._content.forward().ravel()]

    def _yahoo(self, picture: np.ndarray) -> float:
        small = cv2.resize(picture, (256, 256), interpolation=cv2.INTER_LINEAR)[16:240, 16:240]
        self._nudity.setInput(cv2.dnn.blobFromImage(small, 1, (224, 224), (104, 117, 123)))
        return float(self._nudity.forward()[0, 1])

    def _find_faces(self, picture: np.ndarray, grey: np.ndarray) -> list[tuple[Face, np.ndarray]]:
        """Largest first, each with its place in the picture and those of the eyes, nose and mouth."""
        height, width = grey.shape
        scale = min(1.0, 640 / max(height, width))
        small = cv2.resize(picture, None, fx=scale, fy=scale, interpolation=cv2.INTER_AREA)
        self._faces.setInputSize((small.shape[1], small.shape[0]))
        found = self._faces.detect(small)[1]
        faces = []
        for row in found if found is not None else ():
            row[:14] /= scale
            x, y, w, h = (float(v) for v in row[:4])
            part = grey[max(0, int(y)) : int(y + h), max(0, int(x)) : int(x + w)]
            if min(part.shape) >= 8:
                faces.append((Face(score=float(row[14]), share=w / min(height, width), sharpness=_sharpness(part), turn=_turn(row)), row))
        return sorted(faces, key=lambda f: -f[0].share)


def _middle(picture: np.ndarray) -> np.ndarray:
    height, width = picture.shape[:2]
    side = min(height, width)
    top, left = (height - side) // 2, (width - side) // 2
    return picture[top : top + side, left : left + side]


def _turn(row: np.ndarray) -> float:
    """Where the nose is between the eyes: in the middle on a face that looks straight ahead."""
    right, left, nose = row[4:6], row[6:8], row[8:10]
    line = left - right
    length = float(line @ line)
    return float((nose - (right + left) / 2) @ line) / length if length > 1 else 0.0


def _sharpness(face: np.ndarray) -> float:
    """Measured on a face of a fixed size and contrast, so neither the camera nor the skin tone matters."""
    face = cv2.resize(face, (128, 128), interpolation=cv2.INTER_AREA)
    face = cv2.normalize(face, None, 0, 255, cv2.NORM_MINMAX)
    return float(cv2.Laplacian(face, cv2.CV_64F).var())
