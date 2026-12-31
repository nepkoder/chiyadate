# Chiya Date: photo check

A small FastAPI service that Laravel asks about every new picture:

1. **Is this photo all right?** No nudity, a real photo, one clear face, enough light.
2. **Is it really this person?** A face scan of two live pictures (looking straight, head turned) is compared with the photo.

It answers in about a tenth of a second on a normal server, needs no graphics card, and sends nothing to other companies. Pictures and faces are only looked at in memory, never saved.

## Run it

```bash
python3 -m venv .venv && . .venv/bin/activate   # Python 3.11 or newer
pip install -r requirements.txt
python scripts/get_models.py                    # once, about 80 MB, checked by fingerprint
cp .env.example .env                            # set PHOTO_CHECK_KEY:  openssl rand -hex 32
uvicorn app.main:app --port 8100 --no-access-log
```

Or with Docker: `cp .env.example .env`, set the key, then `docker compose up -d --build`.
For a server without Docker there is a systemd file in `deploy/`.

Then put the same key into `backend/.env`:

```
PHOTO_CHECK_URL=http://127.0.0.1:8100
PHOTO_CHECK_KEY=the same key
```

The service listens on this machine only. Do not open its port to the internet.

## What happens to a profile

| Check says | Profile becomes | In the app |
| --- | --- | --- |
| Photo fine, face matches | **Approved** at once | Shown to others, can invite and accept |
| Not sure | **Review** | Hidden until an admin decides under Photo review |
| Clearly wrong | Nothing is saved | The person reads what was wrong and tries again |
| Admin rejects | **Rejected** | Hidden, asked for a new photo and scan |

If the service does not answer, nobody is approved by a computer: photos wait for an admin.

## Try your own pictures

```bash
python -m app.check photo.jpg folder/*.jpg
```

It prints the verdict and all scores. Do this with your own examples before going live, and move the limits in `.env` if needed. All rules are in `app/rules.py`.

## Requests

All need the header `X-Api-Key`, except `/health`.

| Request | Does |
| --- | --- |
| `GET /health` | For uptime checks |
| `POST /v1/scan` | `photo`: may this be a profile photo? |
| `POST /v1/faces` | `photo`, `selfie`, `turned`: is it the same, live person? |
| `POST /v1/same` | `photo`, `known_photo`: is the same person on both? For approved people who change their photo |
| `GET /v1/status?days=30` | Numbers for the admin panel |
| `GET /v1/logs?limit=50` | The latest log lines |

## Log files

One file a day in `logs/`, one JSON line per event: verdict, reasons, scores, time taken, wrong keys, start and stop. People appear only by their random ID. Files are removed after 90 days. The numbers in the admin panel are counted from these files, so they survive a restart.

## Models

| File | Finds | Licence |
| --- | --- | --- |
| [GantMan nsfw_model](https://github.com/GantMan/nsfw_model) | Nudity, underwear, drawings | MIT |
| [Yahoo open_nsfw](https://github.com/yahoo/open_nsfw) | Nudity, a second opinion | BSD 2 |
| [YuNet](https://github.com/opencv/opencv_zoo/tree/main/models/face_detection_yunet) | Faces | MIT |
| [SFace](https://github.com/opencv/opencv_zoo/tree/main/models/face_recognition_sface) | Same person or not | Apache 2.0 |

## What it cannot do

- No model is right every time. Reports from people and the admin's eyes still matter.
- Turning the head stops printed photos and pictures on a screen. A film of somebody, or a changed app that sends saved pictures, can still get through.
- It does not notice one person with two accounts, and does not know who is famous.

## Tests

`pip install -r requirements-dev.txt`, then `pytest` and `ruff check .`
