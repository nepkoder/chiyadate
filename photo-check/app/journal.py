"""One line per event in a daily file, and the numbers for the admin panel made from them.

Never a picture, a name or an email: only the ID that Laravel sends along.
"""

import json
import logging
import os
import re
from collections import Counter, deque
from datetime import date, datetime, timedelta
from pathlib import Path
from typing import Any
from zoneinfo import ZoneInfo

log = logging.getLogger("uvicorn.error")
_NAME = re.compile(r"^photo-check-(\d{4}-\d{2}-\d{2})\.log$")


class Journal:
    def __init__(self, folder: Path, keep_days: int, timezone: str):
        self._folder, self._keep, self._zone = folder, keep_days, ZoneInfo(timezone)
        self._done: dict[Path, tuple[int, dict]] = {}  # counted files, and how long they were
        self._pruned: date | None = None
        folder.mkdir(parents=True, exist_ok=True)

    def now(self) -> datetime:
        return datetime.now(self._zone)

    def write(self, event: str, **details: Any) -> None:
        now = self.now()
        line = {"at": now.isoformat(timespec="milliseconds"), "event": event, **{k: v for k, v in details.items() if v is not None}}
        try:
            # Opened for adding and written at once, so several workers can share the file.
            file = os.open(self._file(now.date()), os.O_WRONLY | os.O_APPEND | os.O_CREAT, 0o640)
            try:
                os.write(file, (json.dumps(line, ensure_ascii=False) + "\n").encode())
            finally:
                os.close(file)
            if self._pruned != now.date():
                self._pruned = now.date()
                self._prune(now.date())
        except OSError as e:
            log.error("The log file could not be written: %s", e)  # a full disk must not stop the checks

    def latest(self, count: int, day: date | None = None) -> list[dict]:
        """The last lines of a day, newest first."""
        return list(reversed(deque(self._lines(self._file(day or self.now().date())), maxlen=count)))

    def numbers(self, days: int) -> dict:
        today = self.now().date()
        per_day, total, problems, sources = [], Counter(), Counter(), Counter()
        for ago in range(days - 1, -1, -1):
            day = today - timedelta(days=ago)
            counted = self._count(self._file(day))
            per_day.append({"day": day.isoformat(), **{k: counted["total"][k] for k in ("ok", "review", "refuse", "failed")}})
            total += counted["total"]
            problems += counted["reasons"]
            sources += counted["sources"]
        scans = total["ok"] + total["review"] + total["refuse"]
        return {
            "days": per_day,
            "total": {"scans": scans, **{k: total[k] for k in ("ok", "review", "refuse", "failed", "denied")}},
            "faces": {k: total["faces_" + k] for k in ("ok", "review", "refuse")},
            "average_ms": round(total["ms"] / scans) if scans else None,
            "reasons": dict(problems.most_common()),
            "sources": dict(sources.most_common()),
        }

    def _count(self, file: Path) -> dict:
        try:
            size = file.stat().st_size
        except OSError:
            size = 0
        known = self._done.get(file)
        if known and known[0] == size:
            return known[1]
        total, reasons, sources = Counter(), Counter(), Counter()
        for line in self._lines(file):
            match line.get("event"):
                case "scan":
                    total[line.get("verdict", "")] += 1
                    total["ms"] += line.get("ms", 0)
                    reasons.update(line.get("reasons", []))
                    sources[line.get("source") or "other"] += 1
                case "faces":
                    total["faces_" + line.get("verdict", "")] += 1
                    reasons.update(line.get("reasons", []))
                case "failed" | "denied" as event:
                    total[event] += 1
        counted = {"total": total, "reasons": reasons, "sources": sources}
        if len(self._done) > 400:
            self._done.clear()
        self._done[file] = (size, counted)
        return counted

    def _lines(self, file: Path):
        try:
            with file.open(encoding="utf-8") as lines:
                for line in lines:
                    try:
                        yield json.loads(line)
                    except ValueError:
                        continue  # cut off when the machine stopped
        except OSError:
            return

    def _file(self, day: date) -> Path:
        return self._folder / f"photo-check-{day.isoformat()}.log"

    def _prune(self, today: date) -> None:
        for file in self._folder.iterdir():
            if (found := _NAME.match(file.name)) and date.fromisoformat(found[1]) < today - timedelta(days=self._keep):
                file.unlink(missing_ok=True)
