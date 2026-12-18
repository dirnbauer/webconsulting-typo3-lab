"""Fit a new reading to the presenter's speech, without mixing in the original audio."""

import subprocess

import numpy as np

# Mono 24 kHz. A 10 ms frame is short enough to follow the pauses between words.
HOP = 240


def features(x):
    frames = np.lib.stride_tricks.sliding_window_view(np.pad(x, HOP * 2), 4 * HOP)[::HOP]
    energy = np.sqrt(np.mean(frames**2, axis=1))
    level = np.maximum(20 * np.log10(np.maximum(energy / np.quantile(energy, 0.95), 1e-5)), -55)
    spectrum = abs(np.fft.rfft(frames * np.hanning(4 * HOP), n=1024))
    # Compare spectral shape across speakers, ignoring differences in pitch and volume.
    edges = np.geomspace(400, 9000, 29) - 320
    freq = np.fft.rfftfreq(1024, 1 / 24000)
    bands = np.maximum(
        0,
        np.minimum(
            (freq - edges[:-2, None]) / np.diff(edges)[:-1, None],
            (edges[2:, None] - freq) / np.diff(edges)[1:, None],
        ),
    )
    power = np.log(1e-4 + spectrum @ bands.T)
    cosine = np.cos(np.pi / power.shape[1] * (np.arange(power.shape[1]) + 0.5)[:, None] * np.arange(1, 13))
    shape = power @ cosine
    shape -= np.mean(shape[level > -26], axis=0)
    shape /= np.maximum(1e-4, np.linalg.norm(shape, axis=1, keepdims=True))
    return np.column_stack((shape * np.clip((level[:, None] + 42) / 18, 0, 1), level / 22)), level


def time_map(source, reference):
    # Dynamic time warping, restricted to the current subtitle and a small range
    # either side of the linear alignment. Map the reference clock to new speech.
    a, la = features(source)
    b, lb = features(reference)
    ia = np.flatnonzero(la > -27)
    ib = np.flatnonzero(lb > -27)
    duration = len(a) - 1
    if not len(ia) or not len(ib) or len(ib) < 3:
        return np.arange(duration + 1)
    left = max(0, ib[0] - ia[0])
    right = min(duration, ib[-1] + duration - ia[-1])
    right = min(duration, max(right, left + int(0.82 * duration)))
    left = min(left, max(0, right - int(0.82 * duration)))
    b = b[left : right + 1]
    n, m = len(b), len(a)
    linear = np.linspace(0, m - 1, n)
    dist = np.sum(a * a, axis=1) + np.sum(b * b, axis=1)[:, None] - 2 * b @ a.T
    dist += ((np.arange(m) - linear[:, None]) / 55) ** 2
    # Advance by one, two or half a frame. Avoid plateaus that lose a sound.
    acc = np.full((n + 2, m + 2), np.inf)
    acc[1, 1] = 0
    steps = np.zeros((n, m), dtype=np.int8)
    for i in range(n):
        choices = np.stack(
            (
                acc[i + 1, 1:-1],
                acc[i + 1, :-2] + np.roll(dist[i], 1) * 0.5 + 0.17,
                acc[i, 1:-1] + dist[i - 1] * 0.5 + 0.17,
            )
        )
        if i < 2:
            choices[2, :] = np.inf
        choices[1, :2] = np.inf
        acc[i + 2, 2:] = dist[i] + np.min(choices, axis=0)
        steps[i] = np.argmin(choices, axis=0)
    i, j = n - 1, m - 1
    path = []
    while i >= 0 and j >= 0:
        path.append((i, j))
        step = steps[i, j]
        i -= 2 if step == 2 else 1
        j -= 2 if step == 1 else 1
    if not path or path[-1] != (0, 0):
        return np.arange(duration + 1)
    x, y = np.array(path[::-1]).T
    offset = np.interp(np.arange(n), x, y) - linear
    # Smooth any jumps over a syllable and keep the original endpoints.
    w = np.hanning(41)
    delta = np.convolve(np.pad(offset, 20), w / w.sum(), 'valid')
    delta -= np.linspace(delta[0], delta[-1], len(delta))
    target = linear + delta
    mapping = np.interp(np.arange(duration + 1), np.arange(n) + left, target)
    return mapping


def align(source, reference):
    # Waveform similarity overlap-add. Use only samples from the new recording.
    # Place the next frame near the requested time, matching its overlap by
    # normalized cross-correlation to avoid phase jumps and preserve pitch.
    mapping = time_map(source, reference)
    hop = 2 * HOP
    search = HOP // 2
    wave = np.pad(source, (hop + search, 3 * hop + search)).astype('float64')
    mixed = np.zeros(len(source) + 3 * hop)
    fade = 0.5 - 0.5 * np.cos(np.linspace(0, np.pi, hop))
    for pos in range(0, len(source), hop):
        center = round(HOP * mapping[pos // HOP])
        if center < 1:
            continue
        block = wave[center : center + hop * 2 + 2 * search]
        overlap = mixed[pos : pos + hop]
        power = np.cumsum(np.r_[0.0, block[: hop + 2 * search] ** 2])
        score = np.correlate(block[: hop + 2 * search], overlap) / np.sqrt(power[hop:] - power[:-hop] + 1e-6)
        score -= 0.12 * np.linalg.norm(overlap) * np.linspace(-1, 1, len(score)) ** 2
        best = np.argmax(score) if np.max(abs(overlap)) > 0.003 else search
        frame = block[best : best + hop * 2]
        overlap += (frame[:hop] - overlap) * fade
        mixed[pos + hop : pos + 2 * hop] = frame[hop:]
    return mixed[hop : hop + len(source)].astype('float32')


def reader(presenter):
    """Use only the timing of the clean presenter render, never its audio in the mix."""
    data = subprocess.check_output(
        ['ffmpeg', '-v', 'error', '-i', presenter, '-vn', '-ar', '24000', '-ac', '1', '-f', 'f32le', '-']
    )
    guide = np.frombuffer(data, dtype='<f4')

    def speak(text, start, end, take):
        offset, limit = round(start * 24000), round(end * 24000)
        reference = guide[offset:limit]
        if len(reference) < HOP * 4:
            raise ValueError(f'No presenter timing for {text}')
        # The caption can include a long reading pause. For short utterances
        # record only the speaking interval before matching individual words.
        active = np.flatnonzero(abs(reference) > 0.035 * np.max(abs(reference)))
        if not len(active):
            raise ValueError(f'Check presenter audio at {start}')
        first, last = max(0, active[0] - 720), min(len(reference), active[-1] + 1920)
        if last - first < 0.82 * len(reference):
            length = max(last - first, round(0.7 * len(reference)))
            first = min(first, len(reference) - length)
            last = first + length
            seconds = int(length) / 24000
        else:
            first, last, seconds = 0, len(reference), end - start
        clip = take(text, seconds)
        result = np.zeros_like(reference)
        result[first : first + len(clip)] = align(clip, reference[first:last])
        return result

    return speak
