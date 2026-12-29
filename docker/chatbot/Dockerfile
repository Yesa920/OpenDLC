# Imagen del chatbot: Python con Flask (ya no hace falta flask-cors: el navegador no llama aqui)
FROM python:3.12-slim

WORKDIR /app
RUN pip install --no-cache-dir flask gunicorn

# server.py no se copia aqui: docker-compose.yml lo conecta desde tu carpeta
CMD ["gunicorn", "--workers", "1", "--threads", "4", "--bind", "0.0.0.0:5000", "server:app"]
