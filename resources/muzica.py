#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""
muzica.py - compune și sintetizează fragmentele muzicale originale ale magazinului Stream.

  python -I muzica.py <folder_iesire> [--wav]

Totul e calculat cu numpy (sinteză aditivă: fiecare notă e o sumă de sinusoide armonice
cu anvelopă), apoi codat MP3 stereo 128 kbps cu lameenc. Nu folosește eșantioane, fișiere
sau servicii externe: melodiile, acordurile și ritmurile sunt scrise mai jos, notă cu notă.

Piese (după câmpul soundtrackMood din jocuri.json):
  strajerii-bucegilor  re minor, 96 BPM: fluier + cobză + coarde grave, apoi cor și tobe
  delta-de-argint      sol major, 76 BPM: chitară acustică + nai, apă și păsări în fundal
  ultima-orbita        la minor, 84 BPM: pad-uri de sintetizator, pian discret, pulsuri
"""
import argparse
import sys
import wave
from pathlib import Path

import numpy as np

SR = 44100
F32 = np.float32

# Câștigul general al mixajului final (dB), aplicat după normalizarea din master() (vârf -1 dBFS).
# Decembrie 2026: piesele erau prea tari (tărie ~ -10...-11 LUFS); cu -5 dB vârful ajunge la
# -6 dBFS și tăria la ~ -16 LUFS, mai potrivit pentru o muzică de fundal pe o pagină web.
CASTIG_GENERAL_DB = -5.0
# Mică egalizare de tărie între piese (dB, adunată la câștigul general): delta-de-argint ieșea
# cu ~1 dB mai tare decât celelalte două la același vârf.
CORECTIE_TARIE_DB = {"delta-de-argint": -1.0}


def midi_hz(m):
    return 440.0 * 2 ** ((m - 69) / 12)


# ---------------------------------------------------------------------------
# Unelte de bază
# ---------------------------------------------------------------------------
class Mix:
    """Buffer stereo pe care se „lipesc” notele, cu poziționare stânga-dreapta."""

    def __init__(self, seconds):
        self.a = np.zeros((int(seconds * SR), 2), F32)

    def add(self, sig, t0, gain=1.0, pan=0.0):
        i0 = int(t0 * SR)
        n = min(len(sig), len(self.a) - i0)
        if n <= 0:
            return
        ang = (pan + 1) * np.pi / 4  # panoramare cu putere constantă
        self.a[i0:i0 + n, 0] += sig[:n] * gain * np.cos(ang)
        self.a[i0:i0 + n, 1] += sig[:n] * gain * np.sin(ang)


def fft_filter(x, lo=None, hi=None, slope=2.0):
    """Filtru trece-bandă lin în domeniul frecvenței (fără rezonanțe, fără zgomote)."""
    n = len(x)
    X = np.fft.rfft(x, axis=0)
    f = np.fft.rfftfreq(n, 1 / SR)
    g = np.ones_like(f)
    if hi:
        g /= np.sqrt(1 + (f / hi) ** (2 * slope))
    if lo:
        g /= np.sqrt(1 + (lo / np.maximum(f, 1e-3)) ** (2 * slope))
    if X.ndim == 2:
        g = g[:, None]
    return np.fft.irfft(X * g, n, axis=0).astype(F32)


def envelope(n, att, dur, rel):
    """Atac în cosinus, palier, coborâre în cosinus — fără „pocnituri”."""
    t = np.arange(n) / SR
    e = np.ones(n, F32)
    if att > 0:
        k = t < att
        e[k] = 0.5 - 0.5 * np.cos(np.pi * t[k] / att)
    k = t > dur
    e[k] *= 0.5 + 0.5 * np.cos(np.pi * np.clip((t[k] - dur) / rel, 0, 1))
    return e


def additive(f, dur, amps, decay=0.0, decay_k=0.0, att=0.01, rel=0.15,
             vib=0.0, vib_rate=5.0, vib_delay=0.3, cents=0.0, fmax=9000.0, phase0=0.0):
    """Notă aditivă: armonica k are amplitudinea amps[k-1] și se stinge cu decay*(1+decay_k*k)."""
    n = int((dur + rel) * SR)
    t = np.arange(n, dtype=np.float64) / SR
    f = f * 2 ** (cents / 1200)
    fr = np.full(n, f)
    if vib:
        fr *= 1 + vib * np.sin(2 * np.pi * vib_rate * t) * np.clip((t - vib_delay) / 0.4, 0, 1)
    ph = 2 * np.pi * np.cumsum(fr) / SR + phase0
    out = np.zeros(n)
    for k, a in enumerate(amps, 1):
        if a == 0 or k * f > fmax:
            continue
        s = a * np.sin(k * ph)
        if decay:
            s *= np.exp(-t * decay * (1 + decay_k * k))
        out += s
    return (out * envelope(n, att, dur, rel)).astype(F32)


def saw_amps(f, cutoff, count=40):
    """Armonicile unui dinte de fierăstrău, îndulcite de un filtru trece-jos."""
    k = np.arange(1, count + 1)
    return list((1 / k) / np.sqrt(1 + (k * f / cutoff) ** 4))


def formant_amps(f, formants, count=30):
    """Armonici ponderate de formanți (vocala „a” pentru cor)."""
    k = np.arange(1, count + 1)
    w = np.zeros(count)
    for fc, g, bw in formants:
        w += g * np.exp(-((k * f - fc) / bw) ** 2)
    return list(w / (k ** 0.3))


def noise(n, rng):
    return rng.standard_normal(n).astype(F32)


def reverb(x, rng, rt60=1.8, wet=0.25, hi=5000):
    """Reverberație prin convoluție cu un răspuns la impuls sintetic (zgomot care se stinge)."""
    m = int(rt60 * 1.3 * SR)
    t = np.arange(m) / SR
    ir = np.stack([noise(m, rng), noise(m, rng)], 1) * np.exp(-6.9 * t / rt60)[:, None]
    ir[: int(0.012 * SR)] = 0  # mică pre-întârziere
    ir = fft_filter(ir, hi=hi)
    ir /= np.sqrt((ir ** 2).sum(0, keepdims=True))
    n = len(x) + m
    nf = 1 << (n - 1).bit_length()
    y = np.fft.irfft(np.fft.rfft(x, nf, axis=0) * np.fft.rfft(ir, nf, axis=0), nf, axis=0)[: len(x)]
    return (x * (1 - wet) + y.astype(F32) * wet * 3.0).astype(F32)


def master(x, fade_in=1.2, fade_out=3.0, peak_db=-1.0):
    """Curăță basul foarte jos, comprimă blând, normalizează și pune intrare/ieșire line."""
    x = fft_filter(x, lo=35)
    x = x / (np.abs(x).max() + 1e-9)
    x = np.tanh(1.4 * x) / np.tanh(1.4)
    n = len(x)
    t = np.arange(n) / SR
    g = np.ones(n, F32)
    k = t < fade_in
    g[k] = np.sin(0.5 * np.pi * t[k] / fade_in) ** 2
    k = t > t[-1] - fade_out
    g[k] = np.cos(0.5 * np.pi * (t[k] - (t[-1] - fade_out)) / fade_out) ** 2
    x = x * g[:, None]
    x = x / (np.abs(x).max() + 1e-9) * 10 ** (peak_db / 20)
    return x.astype(F32)


# ---------------------------------------------------------------------------
# Instrumente
# ---------------------------------------------------------------------------
def pluck(f, dur=1.2, bright=1.0):
    """Coardă ciupită (chitară/cobză): armonicile înalte se sting mai repede."""
    amps = [1 / k ** (1.3 - 0.2 * bright) for k in range(1, 16)]
    return additive(f, dur, amps, decay=2.2, decay_k=0.45, att=0.003, rel=0.2, fmax=7000)


def piano(f, dur=1.6):
    amps = [1, 0.45, 0.28, 0.16, 0.1, 0.06, 0.04]
    return additive(f, dur, amps, decay=1.1, decay_k=0.5, att=0.004, rel=0.4, fmax=6000)


def flute(f, dur, rng, breath=0.035, vib=0.007):
    s = additive(f, dur, [1, 0.22, 0.09, 0.035], att=0.06, rel=0.12, vib=vib, vib_rate=5.2,
                 vib_delay=0.25, fmax=8000)
    nz = fft_filter(noise(len(s), rng), lo=f * 0.9, hi=f * 2.2, slope=4) * envelope(len(s), 0.04, dur, 0.1)
    nz = fft_filter(nz, hi=3500, slope=4)  # suflul rămâne moale, fără șuierat
    return s + nz * breath * 2


def pad(f, dur, cutoff=1400, att=0.9, rel=1.6):
    out = None
    for c, ph in ((-7, 0.0), (0, 1.3), (7, 2.6)):
        s = additive(f, dur, saw_amps(f, cutoff), att=att, rel=rel, cents=c, phase0=ph, fmax=6000)
        out = s if out is None else out + s
    return out / 3


def choir(f, dur, att=0.35, rel=0.8):
    fm = [(800, 1.0, 220), (1150, 0.6, 260), (2900, 0.18, 350)]
    out = None
    for c, ph in ((-9, 0.0), (0, 1.1), (8, 2.2)):
        s = additive(f, dur, formant_amps(f, fm), att=att, rel=rel, cents=c, phase0=ph,
                     vib=0.006, vib_rate=5.4 + c * 0.03, vib_delay=0.15, fmax=5000)
        out = s if out is None else out + s
    return out / 3


def drum(f0, f1, decay, rng, length=0.6, click=0.15):
    n = int(length * SR)
    t = np.arange(n) / SR
    fr = f1 + (f0 - f1) * np.exp(-t * 25)
    s = np.sin(2 * np.pi * np.cumsum(fr) / SR) * np.exp(-t * decay)
    nz = fft_filter(noise(n, rng), hi=1800) * np.exp(-t * 60) * click
    e = envelope(n, 0.002, length - 0.05, 0.05)
    return ((s + nz) * e).astype(F32)


# ---------------------------------------------------------------------------
# Piese
# ---------------------------------------------------------------------------
def play_melody(mix, notes, t0, beat, voice, gain, pan, legato=0.95, semiton_coada=None):
    """notes = [(midi | None, durată în timpi), ...]
    semiton_coada: dacă e dat (secunde), o notă urmată imediat de una aflată la un semiton
    se stinge în atâtea secunde, ca să nu se suprapună cu următoarea (ar produce bătăi)."""
    t = t0
    for i, (m, d) in enumerate(notes):
        if m is not None:
            s = voice(midi_hz(m), d * beat * legato)
            nxt = notes[i + 1][0] if i + 1 < len(notes) else None
            if semiton_coada and nxt is not None and abs(nxt - m) == 1:
                tt = np.arange(len(s)) / SR - d * beat * legato
                s = s * (0.5 + 0.5 * np.cos(np.pi * np.clip(tt / semiton_coada, 0, 1))).astype(F32)
            mix.add(s, t, gain, pan)
        t += d * beat
    return t


def strajerii(rng):
    bpm = 96
    beat = 60 / bpm
    bar = 4 * beat
    total = 11 * bar + 1.5
    mix, wetbus = Mix(total), Mix(total)
    # re minor: introducere Dm | C, apoi Dm | C | Bb | A de două ori (sub temă și sub variantă)
    # + acord final Dm.
    # Decembrie 2026: înainte progresia era Dm C Bb A Dm C Bb A Dm C + Dm, deci tema (care
    # începe în măsura 3) cădea cu două măsuri decalată față de acordurile pentru care e scrisă:
    # do natural peste La major (do diez în cobză), si bemol peste re minor (la în acord),
    # do diez peste Do major etc. — 13 note ținute la un semiton/triton de acord. De aici
    # venea disonanța de semiton a fluierului. Acum fiecare frază stă pe acordul ei.
    chords = [[50, 57, 62, 65], [48, 55, 60, 64], [46, 53, 58, 62], [45, 52, 57, 61]]
    prog = [chords[0], chords[1]] + [chords[i % 4] for i in range(8)] + [chords[0]]
    for b, ch in enumerate(prog):
        t = b * bar
        last = b == len(prog) - 1
        # coarde grave: rădăcina în două octave + cvinta
        for i, m in enumerate((ch[0] - 12, ch[0], ch[1])):
            wetbus.add(pad(midi_hz(m), bar * (1.6 if last else 1.0), cutoff=900, att=0.5, rel=0.9),
                       t, 0.16 if i else 0.2, [-0.3, 0.3, 0.0][i])
        # cobza: ciupituri pe optimi (bas pe 1 și 3)
        if b >= 0:
            pattern = [0, 2, 3, 2, 1, 2, 3, 2] if not last else [0]
            for k, idx in enumerate(pattern):
                m = ch[idx] + (0 if idx == 0 else 12)
                g = 0.2 if k % 4 == 0 else 0.12
                mix.add(pluck(midi_hz(m), 0.6 if not last else 2.5, 1.0), t + k * beat / 2, g, 0.35)
        # cor de munte în partea de „luptă” (măsurile 7-10) și la final
        if b >= 6:
            for i, m in enumerate((ch[0], ch[1], ch[2] + 12 if ch[2] < 60 else ch[2])):
                wetbus.add(choir(midi_hz(m), bar * (1.5 if last else 1.0)), t, 0.13, [-0.5, 0.5, 0.0][i])
        # tobe în partea de luptă
        if 6 <= b < 10:
            for x in (0, 1.5, 2, 3):
                mix.add(drum(120, 62, 7, rng), t + x * beat, 0.42 if x in (0, 2) else 0.26, 0.0)
            for x in (0.5, 1, 2.5, 3.5):
                mix.add(drum(260, 170, 16, rng, 0.3, 0.3), t + x * beat, 0.1, -0.2)
    # fluierul: tema (măsurile 3-6), apoi varianta mai sus (7-10)
    theme = [(69, 1), (74, 1), (72, .5), (69, .5), (67, 1),
             (67, 1.5), (64, .5), (67, 1), (72, 1),
             (70, 1), (69, .5), (67, .5), (65, 1), (62, 1),
             (64, 1), (61, 1), (64, 1), (69, 1)]
    # Decembrie 2026, două retușuri ale variantei (restul notelor sunt neschimbate):
    #  - măsura 9, timpul 4: la4 (69) -> sol4 (67): la ținut peste Si bemol era septimă mare;
    #    sol e sexta acordului și urcă tot spre la-ul din măsura următoare;
    #  - măsura 10: do diez 1 timp + re 5 timpi -> do diez 3 timpi + re 3 timpi: re-ul intra
    #    pe timpul 3 peste La major (cu do diez în cobză); acum do diez rămâne pe La și re-ul
    #    se rezolvă pe timpul 1 al măsurii 11, pe re minor.
    var = [(74, 1.5), (72, .5), (74, 1), (77, 1),
           (76, 1), (74, .5), (72, .5), (67, 2),
           (70, 1), (74, 1), (72, .5), (70, .5), (67, 1),
           (69, 1), (73, 3), (74, 3)]
    fl = lambda f, d: flute(f, d, rng)  # noqa: E731
    # vibrato-ul fluierului rămâne cel din flute(): ±12 cenți, 5,2 Hz, intrare după 0,25 s
    play_melody(wetbus, theme, 2 * bar, beat, fl, 0.3, -0.15, semiton_coada=0.04)
    play_melody(wetbus, var, 6 * bar, beat, fl, 0.3, -0.15, semiton_coada=0.04)
    out = mix.a + reverb(wetbus.a, rng, rt60=2.2, wet=0.35)
    return reverb(out, rng, rt60=1.2, wet=0.12)


def delta(rng):
    bpm = 76
    beat = 60 / bpm
    bar = 4 * beat
    total = 9 * bar + 1.0
    mix, wetbus = Mix(total), Mix(total)
    # sol major: G | Em | C | D, de două ori, apoi G final
    chords = [[43, 50, 55, 59, 62], [40, 47, 52, 55, 59], [48, 52, 55, 60, 64], [50, 54, 57, 62, 66]]
    prog = [chords[i % 4] for i in range(8)] + [chords[0]]
    for b, ch in enumerate(prog):
        t = b * bar
        last = b == len(prog) - 1
        # chitară acustică: arpegii pe optimi
        pattern = [0, 2, 3, 4, 3, 2, 1, 2] if not last else [0, 1, 2, 3, 4]
        step = beat / 2 if not last else beat / 4
        for k, idx in enumerate(pattern):
            dur = 1.4 if not last else 3.5
            mix.add(pluck(midi_hz(ch[idx]), dur, 0.8), t + k * step, 0.3 if k == 0 else 0.22,
                    -0.25 + 0.1 * (idx - 2))
    # naiul: melodie începând din măsura 3
    nai = [(76, 1.5), (74, .5), (72, 2),
           (74, 1), (76, .5), (74, .5), (69, 2),
           (71, 1.5), (74, .5), (79, 2),
           (76, 1), (74, 1), (71, 2),
           (72, 1), (76, 1), (74, 1), (72, 1),
           (71, 1), (69, 1), (67, 5)]
    nv = lambda f, d: flute(f, d, rng, breath=0.07, vib=0.004)  # noqa: E731
    play_melody(wetbus, nai, 2 * bar, beat, nv, 0.2, 0.2)
    # apa: zgomot filtrat foarte încet, cu valuri lente
    n = len(mix.a)
    t = np.arange(n) / SR
    w = fft_filter(np.stack([noise(n, rng), noise(n, rng)], 1), lo=180, hi=900, slope=1.5)
    mod = 0.65 + 0.35 * np.sin(2 * np.pi * 0.11 * t) * np.sin(2 * np.pi * 0.047 * t + 1)
    w = w / np.abs(w).max() * mod[:, None]
    mix.a += w * 0.035
    # picături: mici „blop”-uri care urcă în frecvență
    for _ in range(14):
        t0 = rng.uniform(0.5, total - 3)
        m = int(0.06 * SR)
        tt = np.arange(m) / SR
        fr = rng.uniform(700, 1100) * (1 + tt * 8)
        s = np.sin(2 * np.pi * np.cumsum(fr) / SR) * np.sin(np.pi * tt / tt[-1]) ** 2
        mix.add(s.astype(F32), t0, 0.03, rng.uniform(-0.8, 0.8))
    # păsări: triluri scurte, din când în când
    for t0 in (1.5, 6.2, 11.0, 15.8, 19.5, 23.0):
        pan = rng.uniform(-0.9, 0.9)
        f0 = rng.uniform(2600, 3200)
        for j in range(int(rng.integers(2, 5))):
            m = int(0.075 * SR)
            tt = np.arange(m) / SR
            fr = f0 + 900 * (tt / tt[-1]) + 200 * np.sin(2 * np.pi * 40 * tt)
            s = np.sin(2 * np.pi * np.cumsum(fr) / SR) * np.sin(np.pi * tt / tt[-1]) ** 2
            wetbus.add(s.astype(F32), t0 + j * 0.13, 0.035, pan)
    out = mix.a + reverb(wetbus.a, rng, rt60=1.8, wet=0.3)
    return reverb(out, rng, rt60=1.4, wet=0.15)


def orbita(rng):
    bpm = 84
    beat = 60 / bpm
    bar = 4 * beat
    total = 9 * bar + 1.5
    mix, wetbus = Mix(total), Mix(total)
    # la minor: Am | F | C | G, de două ori, apoi Am final
    chords = [[45, 57, 60, 64], [41, 57, 60, 65], [48, 55, 60, 64], [43, 55, 59, 62]]
    prog = [chords[i % 4] for i in range(8)] + [chords[0]]
    for b, ch in enumerate(prog):
        t = b * bar
        last = b == len(prog) - 1
        for i, m in enumerate(ch):
            wetbus.add(pad(midi_hz(m), bar * (1.5 if last else 1.05), cutoff=1100 + 120 * b,
                           att=1.2, rel=1.8), t, 0.14 if i else 0.17, [0, -0.4, 0.4, 0.1][i])
        # pulsuri electronice pe optimi, din măsura 3
        if 2 <= b < 8:
            for k in range(8):
                m = ch[0] + 12 + (7 if k % 4 == 3 else 0)
                f = midi_hz(m)
                s = additive(f, 0.12, saw_amps(f, 900 + 500 * (k % 2), 24), decay=6, att=0.004,
                             rel=0.08, fmax=5000)
                mix.add(s, t + k * beat / 2, 0.1, 0.5 if k % 2 else -0.5)
        # bătaie moale de „inimă” (măsurile 5-8)
        if 4 <= b < 8:
            for x in (0, 2, 2.75):
                mix.add(drum(85, 45, 6, rng, 0.7, 0.05), t + x * beat, 0.4 if x != 2.75 else 0.25, 0)
    # pianul discret
    mel = [(None, 4),
           (72, 1.5), (69, 1), (76, 1.5),
           (79, 2), (76, 2),
           (74, 1.5), (71, 1), (67, 1.5),
           (76, 1), (72, 1), (69, 2),
           (77, 1.5), (76, .5), (72, 2),
           (79, 1), (76, 1), (72, 2),
           (74, 2), (71, 2),
           (69, 4)]
    pv = lambda f, d: piano(f, max(d, 1.2))  # noqa: E731
    play_melody(wetbus, mel, 0, beat, pv, 0.3, 0.15, legato=1.0)
    out = mix.a + reverb(wetbus.a, rng, rt60=3.0, wet=0.4, hi=6000)
    return reverb(out, rng, rt60=1.5, wet=0.15)


PIESE = {
    "strajerii-bucegilor": (strajerii, 1),
    "delta-de-argint": (delta, 2),
    "ultima-orbita": (orbita, 3),
}


# ---------------------------------------------------------------------------
# Salvare
# ---------------------------------------------------------------------------
def to_int16(x):
    return (np.clip(x, -1, 1) * 32767).astype("<i2")


def save_mp3(x, path):
    import lameenc
    enc = lameenc.Encoder()
    enc.set_bit_rate(128)
    enc.set_in_sample_rate(SR)
    enc.set_channels(2)
    enc.set_quality(2)
    data = enc.encode(to_int16(x).tobytes()) + enc.flush()
    Path(path).write_bytes(data)


def save_wav(x, path, sr_out=22050):
    mono = x.mean(1)
    if sr_out != SR:
        idx = np.arange(0, len(mono), SR / sr_out)
        mono = np.interp(idx, np.arange(len(mono)), mono)
    with wave.open(str(path), "wb") as w:
        w.setnchannels(1)
        w.setsampwidth(2)
        w.setframerate(sr_out)
        w.writeframes(to_int16(mono).tobytes())


def main():
    sys.stdout.reconfigure(encoding="utf-8")
    ap = argparse.ArgumentParser()
    ap.add_argument("iesire")
    ap.add_argument("--wav", action="store_true", help="salvează WAV mono 22050 Hz în loc de MP3")
    ap.add_argument("--doar", help="un singur slug")
    a = ap.parse_args()
    out = Path(a.iesire)
    out.mkdir(parents=True, exist_ok=True)
    for slug, (fn, seed) in PIESE.items():
        if a.doar and slug != a.doar:
            continue
        x = master(fn(np.random.default_rng(seed)))
        x = (x * 10 ** ((CASTIG_GENERAL_DB + CORECTIE_TARIE_DB.get(slug, 0.0)) / 20)).astype(F32)
        dest = out / (slug + (".wav" if a.wav else ".mp3"))
        (save_wav if a.wav else save_mp3)(x, dest)
        rms = 20 * np.log10(np.sqrt((x ** 2).mean()) + 1e-12)
        print("OK %s  %.1f s  vârf %.1f dBFS  RMS %.1f dBFS  %d KB" % (
            dest, len(x) / SR, 20 * np.log10(np.abs(x).max()), rms, dest.stat().st_size // 1024))


if __name__ == "__main__":
    main()
