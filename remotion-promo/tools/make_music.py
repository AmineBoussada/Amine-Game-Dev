"""Synthesise a ~62 s modern promo bed: 110 BPM, Am-F-C-G, kick/clap/hats, sub bass,
plucked arpeggio and a side-chained pad. Writes 44.1 kHz stereo 16-bit WAV."""
import sys
import wave

import numpy as np

SR = 44100
BPM = 110
BEAT = 60 / BPM
BAR = 4 * BEAT
DUR = 62.0
N = int(SR * DUR)
rng = np.random.default_rng(7)

L = np.zeros(N)
R = np.zeros(N)


def add(sig, t, pan=0.0, gain=1.0):
    i = int(t * SR)
    if i >= N:
        return
    sig = sig[: N - i] * gain
    L[i : i + len(sig)] += sig * np.sqrt(0.5 * (1 - pan))
    R[i : i + len(sig)] += sig * np.sqrt(0.5 * (1 + pan))


def env(n, a=0.005, d=0.2, s=0.0, r=0.05, hold=None):
    t = np.arange(n) / SR
    e = np.minimum(1, t / max(a, 1e-4))
    dec = s + (1 - s) * np.exp(-(t - a) / max(d, 1e-4))
    e = np.where(t > a, dec, e)
    if hold is not None:
        rel = np.clip(1 - (t - hold) / r, 0, 1)
        e = np.where(t > hold, e * rel, e)
    return e


def midi(m):
    return 440 * 2 ** ((m - 69) / 12)


def kick():
    n = int(0.45 * SR)
    t = np.arange(n) / SR
    f = 45 + 110 * np.exp(-t * 35)
    ph = 2 * np.pi * np.cumsum(f) / SR
    return np.sin(ph) * np.exp(-t * 7) * 0.9


def clap():
    n = int(0.25 * SR)
    t = np.arange(n) / SR
    noise = rng.standard_normal(n)
    # band-ish: difference of smoothed noise
    k = np.convolve(noise, np.ones(4) / 4, "same") - np.convolve(noise, np.ones(40) / 40, "same")
    e = np.exp(-t * 22) + 0.5 * np.exp(-((t - 0.012) ** 2) / 1e-5)
    return k * e * 0.35


def hat(open_=False):
    n = int((0.18 if open_ else 0.05) * SR)
    t = np.arange(n) / SR
    noise = rng.standard_normal(n)
    hp = noise - np.convolve(noise, np.ones(6) / 6, "same")
    return hp * np.exp(-t * (18 if open_ else 70)) * 0.18


def saw(freq, n, detune=0.0):
    t = np.arange(n) / SR
    out = np.zeros(n)
    for d in (-detune, 0, detune):
        out += 2 * ((t * freq * (1 + d)) % 1) - 1
    return out / 3


def lowpass(x, cutoff):
    a = np.exp(-2 * np.pi * cutoff / SR)
    y = np.zeros_like(x)
    acc = 0.0
    for i, v in enumerate(x):
        acc = (1 - a) * v + a * acc
        y[i] = acc
    return y


# Chords (Am F C G), one per bar
CHORDS = [[57, 60, 64], [53, 57, 60], [48, 52, 55], [55, 59, 62]]
ROOTS = [45, 41, 36, 43]

n_bars = int(DUR / BAR) + 1
INTRO_BARS = 2  # pad + pluck only at the start

for b in range(n_bars):
    t0 = b * BAR
    ch = CHORDS[b % 4]
    root = ROOTS[b % 4]

    # warm pad (side-chained below)
    n = int(BAR * SR)
    pad = sum(saw(midi(m), n, 0.004) for m in ch) / 3
    pad = lowpass(pad, 1400) * env(n, a=0.25, d=10, s=1, r=0.3, hold=BAR - 0.3) * 0.22
    add(pad, t0, pan=-0.2)
    add(pad, t0 + 0.012, pan=0.2)

    # plucked arpeggio, 8th notes
    arp = ch + [ch[0] + 12]
    for k in range(8):
        m = arp[[0, 1, 2, 3, 2, 1, 2, 3][k]] + 12
        n2 = int(0.3 * SR)
        tt = np.arange(n2) / SR
        tone = (np.sin(2 * np.pi * midi(m) * tt) + 0.35 * np.sin(4 * np.pi * midi(m) * tt))
        add(tone * np.exp(-tt * 9) * 0.12, t0 + k * BEAT / 2, pan=0.35 if k % 2 else -0.35)

    if b < INTRO_BARS:
        continue

    # drums
    for beat in range(4):
        add(kick(), t0 + beat * BEAT, gain=0.9)
        if beat in (1, 3):
            add(clap(), t0 + beat * BEAT, pan=0.05)
        add(hat(), t0 + beat * BEAT + BEAT / 2, pan=0.25)
        add(hat(), t0 + beat * BEAT + BEAT / 4 * 3, pan=-0.25, gain=0.5)
    if b % 4 == 3:
        add(hat(True), t0 + 3.5 * BEAT, pan=0.3)

    # sub bass, off-beat pulses
    for k in range(8):
        n3 = int(BEAT / 2 * SR)
        tt = np.arange(n3) / SR
        f = midi(root)
        tone = np.sin(2 * np.pi * f * tt) + 0.25 * np.sin(4 * np.pi * f * tt)
        add(tone * env(n3, a=0.01, d=0.12, s=0.5, r=0.05, hold=BEAT / 2 - 0.05) * 0.28, t0 + k * BEAT / 2 + 0.0)

# side-chain pump on everything except kick: duck on each beat after the intro
t = np.arange(N) / SR
phase = (t % BEAT) / BEAT
pump = 1 - 0.35 * np.exp(-phase * 8)
pump[t < INTRO_BARS * BAR] = 1.0
L *= pump
R *= pump

# master: fade in/out, normalise, soft clip
fade = np.minimum(1, t / 1.5) * np.minimum(1, (DUR - t) / 3)
L *= fade
R *= fade
peak = max(np.abs(L).max(), np.abs(R).max())
L = np.tanh(L / peak * 1.2) * 0.89
R = np.tanh(R / peak * 1.2) * 0.89

out = np.stack([L, R], axis=1)
pcm = (out * 32767).astype(np.int16)
with wave.open(sys.argv[1], "wb") as w:
    w.setnchannels(2)
    w.setsampwidth(2)
    w.setframerate(SR)
    w.writeframes(pcm.tobytes())
print("wrote", sys.argv[1], DUR, "s")
