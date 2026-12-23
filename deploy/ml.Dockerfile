# UniCircle AI service (trust model and recommender) under gunicorn. Build context: ml/
FROM python:3.13-slim
WORKDIR /srv
# Exact versions: the saved models only load reliably with the versions that trained them.
RUN pip install --no-cache-dir "flask>=3.1,<4" gunicorn==23.0.0 scikit-learn==1.9.1 numpy==2.5.3 pandas==3.0.5 joblib==1.6.0
COPY unicircle_ml unicircle_ml
COPY models models
USER nobody
ENV PYTHONUNBUFFERED=1 OMP_NUM_THREADS=1
CMD ["gunicorn", "--bind", "0.0.0.0:5001", "--workers", "2", "--threads", "4", "--timeout", "20", "--worker-tmp", "/dev/shm", "unicircle_ml.service:create_app()"]
