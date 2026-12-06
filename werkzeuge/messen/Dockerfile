# Messumgebung: offizielles Playwright-Image (Chromium) + Python-Paket + axe-core.
# axe-core kommt aus der npm-Registry und wird gegen die dort veröffentlichte Prüfsumme geprüft.
FROM mcr.microsoft.com/playwright/python:v1.65.3-noble
ARG AXE_VERSION=4.14.1
COPY axe_laden.py /opt/axe_laden.py
RUN pip install --no-cache-dir --break-system-packages playwright==1.65.3 \
 && python3 /opt/axe_laden.py "$AXE_VERSION" /opt/axe/axe.min.js
