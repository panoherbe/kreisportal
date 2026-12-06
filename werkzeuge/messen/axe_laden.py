"""axe-core aus der npm-Registry laden und die SHA-512-Prüfsumme kontrollieren."""
import base64
import hashlib
import io
import json
import os
import sys
import tarfile
import urllib.request

version, ziel = sys.argv[1], sys.argv[2]
meta = json.load(urllib.request.urlopen(f"https://registry.npmjs.org/axe-core/{version}", timeout=60))
roh = urllib.request.urlopen(meta["dist"]["tarball"], timeout=120).read()
algo, soll = meta["dist"]["integrity"].split("-", 1)
if base64.b64encode(hashlib.new(algo, roh).digest()).decode() != soll:
    sys.exit("Prüfsumme von axe-core stimmt nicht")
with tarfile.open(fileobj=io.BytesIO(roh)) as archiv:
    daten = archiv.extractfile("package/axe.min.js").read()
os.makedirs(os.path.dirname(ziel), exist_ok=True)
with open(ziel, "wb") as f:
    f.write(daten)
print(f"axe-core {version}: {len(daten)} Byte, Prüfsumme {algo} stimmt")
