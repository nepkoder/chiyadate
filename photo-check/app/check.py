"""Try the rules on pictures of your own:  python -m app.check photo.jpg folder/*.jpg"""

import sys
from pathlib import Path

from .config import ROOT, Settings
from .engine import BadPicture, Engine, read
from .rules import judge


def main(files: list[str]) -> None:
    if not files:
        sys.exit(__doc__)
    s = Settings(key="only-used-by-the-web-service")
    engine = Engine(ROOT / "models")
    for file in files:
        try:
            seen = engine.look(read(Path(file).read_bytes(), s.max_pixels))
        except BadPicture as e:
            print(f"{file}: {e}")
            continue
        verdict, reasons = judge(seen, s)
        face = seen.faces[0] if seen.faces else None
        print(
            f"{file}: {verdict.upper()} {' '.join(reasons)}\n   explicit {seen.explicit:.2f}, nudity {seen.nudity:.2f}, revealing {seen.revealing:.2f}, "
            f"drawing {seen.drawing:.2f}, light {seen.light:.0f}, faces {len(seen.faces)}"
            + (f" (sure {face.score:.2f}, share {face.share:.2f}, sharpness {face.sharpness:.0f})" if face else "")
        )


if __name__ == "__main__":
    main(sys.argv[1:])
