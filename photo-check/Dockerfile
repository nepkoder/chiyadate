FROM python:3.13-slim AS models
COPY scripts/get_models.py /build/scripts/
RUN python /build/scripts/get_models.py

FROM python:3.13-slim
WORKDIR /srv
ENV PYTHONUNBUFFERED=1 PYTHONDONTWRITEBYTECODE=1
COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt
COPY --from=models /build/models models
COPY app app
RUN useradd --system app && mkdir logs && chown app logs
USER app
EXPOSE 8100
HEALTHCHECK --start-period=20s CMD ["python", "-c", "import urllib.request as u; u.urlopen('http://127.0.0.1:8100/health', timeout=3)"]
CMD ["uvicorn", "app.main:app", "--host", "0.0.0.0", "--port", "8100", "--no-access-log"]
