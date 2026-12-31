"""Settings, read from the environment or a .env file. See .env.example."""

from functools import lru_cache
from pathlib import Path

from pydantic import Field
from pydantic_settings import BaseSettings, SettingsConfigDict

ROOT = Path(__file__).resolve().parent.parent


class Settings(BaseSettings):
    model_config = SettingsConfigDict(env_prefix="PHOTO_CHECK_", env_file=ROOT / ".env", extra="ignore")

    # Shared with Laravel. Without it nobody may use the service, so it does not start.
    key: str = Field(min_length=24)

    models: Path = ROOT / "models"
    logs: Path = ROOT / "logs"
    log_days: int = Field(90, ge=1)
    timezone: str = "Asia/Kathmandu"

    max_mb: int = Field(8, ge=1)
    max_pixels: int = 40_000_000

    # 0 to 1. Lower is stricter.
    nudity_refuse: float = Field(0.80, gt=0, le=1)
    nudity_review: float = Field(0.25, gt=0, le=1)


@lru_cache
def settings() -> Settings:
    return Settings()
