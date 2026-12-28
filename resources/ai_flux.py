#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""
ai_flux.py - generează O imagine cu FLUX.1 [schnell] prin API-ul Gradio public al
Space-ului Hugging Face „evalstate/flux1_schnell” (gratuit, fără cont, cotă ZeroGPU).
Script de probă de la începutul proiectului: nicio imagine din depozit nu provine de aici.

  python -I ai_flux.py <iesire.webp> "<prompt vizual în engleză>" [--w 1280 --h 720] [--seed 42]

Promptul conține numai descrierea vizuală, fără nume de persoane, jocuri, francize ori mărci.
Lățimea/înălțimea: 256..2048, multipli de 32 recomandați (1280x720 a mers).
Apoi: python -I imagini.py finalize <iesire.webp> <final.jpg> --kind banner|cover|shot

Folosește numai biblioteca standard Python.
Autor: Claude (asistent AI, Anthropic)
"""
import argparse
import json
import sys
import time
import urllib.request

BASE = "https://evalstate-flux1-schnell.hf.space/gradio_api"


def generate(prompt, out, w=1280, h=720, seed=42, timeout=300):
    body = json.dumps({"data": [prompt, seed, False, w, h, 4]}).encode("utf-8")
    req = urllib.request.Request(BASE + "/call/infer", data=body,
                                 headers={"Content-Type": "application/json"})
    with urllib.request.urlopen(req, timeout=60) as r:
        event_id = json.load(r)["event_id"]
    t0 = time.time()
    url = None
    with urllib.request.urlopen(BASE + "/call/infer/" + event_id, timeout=timeout) as r:
        event = None
        for raw in r:
            line = raw.decode("utf-8", "replace").strip()
            if line.startswith("event:"):
                event = line[6:].strip()
            elif line.startswith("data:") and event in ("complete", "error"):
                data = line[5:].strip()
                if event == "error":
                    raise SystemExit("Space-ul a răspuns cu eroare: " + data[:300])
                url = json.loads(data)[0]["url"]
                break
    if not url:
        raise SystemExit("Nu am primit adresa imaginii.")
    urllib.request.urlretrieve(url, out)
    return time.time() - t0, url


def main():
    try:
        sys.stdout.reconfigure(encoding="utf-8", errors="replace")
    except Exception:
        pass
    ap = argparse.ArgumentParser()
    ap.add_argument("iesire")
    ap.add_argument("prompt")
    ap.add_argument("--w", type=int, default=1280)
    ap.add_argument("--h", type=int, default=720)
    ap.add_argument("--seed", type=int, default=42)
    a = ap.parse_args()
    dt, url = generate(a.prompt, a.iesire, a.w, a.h, a.seed)
    print("OK %s (%.0f s)" % (a.iesire, dt))


if __name__ == "__main__":
    main()
