#!/usr/bin/env python3
"""
Viralio speaker-aware vertical reframer.

Crops a horizontal clip to a vertical (9:16) frame that follows the person who is
speaking. Active-speaker detection is done on CPU without heavy ML models:

  1. Shot detection (PySceneDetect) so the crop never pans across hard cuts.
  2. Per sampled frame, MediaPipe FaceMesh gives face boxes + mouth openness.
  3. An energy VAD over the audio tells us *when* speech happens.
  4. The active speaker at time t = the visible face whose mouth moves most
     (windowed openness variance) while speech is present.
  5. A smoothed horizontal crop path follows that speaker; rendered with ffmpeg.

Exit codes:
  0   success (vertical clip written to --output)
  10  no usable faces found -> caller should fall back to blur-pad
  1   any other error
"""

from __future__ import annotations

import argparse
import json
import math
import subprocess
import sys
import tempfile
import wave
from dataclasses import dataclass, field

import cv2
import numpy as np


def log(msg: str) -> None:
    print(f"[reframe] {msg}", file=sys.stderr, flush=True)


# --------------------------------------------------------------------------- #
# Audio speech gate (simple energy VAD)
# --------------------------------------------------------------------------- #
def speech_envelope(input_path: str, ffmpeg: str, win: float = 0.03):
    """Return (times, is_speech[]) sampled every `win` seconds."""
    with tempfile.NamedTemporaryFile(suffix=".wav", delete=True) as tmp:
        cmd = [ffmpeg, "-y", "-i", input_path, "-vn", "-ac", "1", "-ar", "16000", "-f", "wav", tmp.name]
        subprocess.run(cmd, capture_output=True, check=False)
        try:
            wf = wave.open(tmp.name, "rb")
        except Exception:
            return np.array([]), np.array([])
        rate = wf.getframerate()
        n = wf.getnframes()
        raw = wf.readframes(n)
        wf.close()

    if not raw:
        return np.array([]), np.array([])

    samples = np.frombuffer(raw, dtype=np.int16).astype(np.float32) / 32768.0
    step = max(1, int(rate * win))
    rms = np.array([
        math.sqrt(float(np.mean(samples[i:i + step] ** 2)) + 1e-9)
        for i in range(0, len(samples), step)
    ])
    if rms.size == 0:
        return np.array([]), np.array([])

    # Adaptive threshold: a bit above the median energy.
    thr = max(float(np.median(rms)) * 1.6, float(np.percentile(rms, 60)) * 0.9, 0.01)
    times = np.arange(rms.size) * win
    return times, rms > thr


def is_speech_at(t: float, times, mask) -> bool:
    if times.size == 0:
        return True  # no audio info -> assume speech, rely on faces only
    idx = min(int(t / (times[1] - times[0])) if times.size > 1 else 0, mask.size - 1)
    return bool(mask[idx])


# --------------------------------------------------------------------------- #
# Shot detection
# --------------------------------------------------------------------------- #
def detect_shots(input_path: str, duration: float):
    try:
        from scenedetect import detect, ContentDetector

        scenes = detect(input_path, ContentDetector(threshold=27.0))
        shots = [(s.get_seconds(), e.get_seconds()) for s, e in scenes]
        if shots:
            return shots
    except Exception as exc:  # noqa: BLE001
        log(f"scene detection failed, treating as single shot: {exc}")
    return [(0.0, duration)]


# --------------------------------------------------------------------------- #
# Face sampling with MediaPipe FaceMesh
# --------------------------------------------------------------------------- #
@dataclass
class Sample:
    t: float
    faces: list = field(default_factory=list)  # list of dict(cx, cy, size, mouth)


# FaceMesh landmark indices.
UPPER_LIP, LOWER_LIP = 13, 14
FACE_TOP, FACE_CHIN = 10, 152


def sample_faces(input_path: str, fps_analyze: float, src_w: int, src_h: int, model_path: str) -> list[Sample]:
    # MediaPipe Tasks API (the legacy `solutions` API is gone in recent builds).
    import mediapipe as mp
    from mediapipe.tasks.python import vision
    from mediapipe.tasks.python.core.base_options import BaseOptions

    options = vision.FaceLandmarkerOptions(
        base_options=BaseOptions(model_asset_path=model_path),
        running_mode=vision.RunningMode.VIDEO,
        num_faces=5,
        min_face_detection_confidence=0.4,
        min_tracking_confidence=0.4,
    )
    landmarker = vision.FaceLandmarker.create_from_options(options)

    cap = cv2.VideoCapture(input_path)
    src_fps = cap.get(cv2.CAP_PROP_FPS) or 30.0
    total = int(cap.get(cv2.CAP_PROP_FRAME_COUNT) or 0)
    stride = max(1, int(round(src_fps / fps_analyze)))

    samples: list[Sample] = []
    frame_idx = 0
    while True:
        ok = cap.grab()
        if not ok:
            break
        if frame_idx % stride == 0:
            ok, frame = cap.retrieve()
            if ok:
                t = frame_idx / src_fps
                rgb = cv2.cvtColor(frame, cv2.COLOR_BGR2RGB)
                mp_image = mp.Image(image_format=mp.ImageFormat.SRGB, data=rgb)
                # VIDEO mode needs a monotonically increasing timestamp in ms.
                result = landmarker.detect_for_video(mp_image, int(t * 1000))
                faces = []
                for pts in (result.face_landmarks or []):
                    xs = [p.x for p in pts]
                    ys = [p.y for p in pts]
                    cx = (min(xs) + max(xs)) / 2 * src_w
                    cy = (min(ys) + max(ys)) / 2 * src_h
                    size = (max(ys) - min(ys)) * src_h
                    face_h = abs(pts[FACE_CHIN].y - pts[FACE_TOP].y) * src_h + 1e-6
                    mouth = abs(pts[LOWER_LIP].y - pts[UPPER_LIP].y) * src_h / face_h
                    faces.append({"cx": cx, "cy": cy, "size": size, "mouth": mouth})
                samples.append(Sample(t=t, faces=faces))
        frame_idx += 1
        if total and frame_idx >= total:
            break

    cap.release()
    landmarker.close()
    return samples


# --------------------------------------------------------------------------- #
# Active-speaker selection + crop path
# --------------------------------------------------------------------------- #
def build_targets(samples, shots, times, speech_mask, src_w, src_h, crop_w, window):
    """Per analysis sample, the *raw* crop target: (t, target_x, shot_index).

    Smoothing is applied later at the output frame rate so the motion is fluid.
    """
    default_x = (src_w - crop_w) / 2.0

    def shot_of(t):
        for i, (s, e) in enumerate(shots):
            if s <= t < e:
                return i
        return len(shots) - 1

    out = []
    last_target = default_x

    for i, smp in enumerate(samples):
        shot = shot_of(smp.t)

        target_x = None
        if smp.faces and is_speech_at(smp.t, times, speech_mask):
            best = None
            best_score = -1.0
            for face in smp.faces:
                activity = _local_mouth_activity(samples, i, face, window)
                centrality = 1.0 - abs(face["cx"] - src_w / 2) / (src_w / 2)
                score = activity * 3.0 + face["size"] / src_h * 0.5 + centrality * 0.2
                if score > best_score:
                    best_score = score
                    best = face
            if best is not None:
                target_x = best["cx"] - crop_w / 2.0
        elif smp.faces:
            face = max(smp.faces, key=lambda f: f["size"])
            target_x = face["cx"] - crop_w / 2.0

        if target_x is None:
            target_x = last_target

        target_x = max(0.0, min(src_w - crop_w, target_x))
        last_target = target_x
        out.append((smp.t, target_x, shot))

    return out


def densify_and_smooth(targets, src_fps, duration, src_w, crop_w, alpha):
    """Resample the sparse targets to every output frame and low-pass filter them
    so the crop pans smoothly. Motion is reset (hard cut) only at shot changes.

    Returns list of (t, x_left) at the output frame rate.
    """
    default_x = (src_w - crop_w) / 2.0
    if not targets:
        return [(0.0, int(round(default_x)))]

    fps = src_fps if src_fps and src_fps > 0 else 30.0
    n = max(1, int(round(duration * fps)))
    # Cap pan speed so a big speaker switch glides (~0.5s across the frame) rather
    # than whipping instantly.
    max_vel = max(6.0, (src_w - crop_w) / (0.5 * fps))
    alpha = min(0.6, max(0.03, float(alpha)))

    result = []
    x = targets[0][1]
    prev_shot = targets[0][2]
    j = 0

    for i in range(n + 1):
        t = i / fps

        # Advance to the target interval covering t.
        while j + 1 < len(targets) and targets[j + 1][0] <= t:
            j += 1

        if j + 1 < len(targets):
            t0, x0, s0 = targets[j]
            t1, x1, _ = targets[j + 1]
            frac = 0.0 if t1 <= t0 else max(0.0, min(1.0, (t - t0) / (t1 - t0)))
            target = x0 + (x1 - x0) * frac
            shot = s0
        else:
            target, shot = targets[j][1], targets[j][2]

        if shot != prev_shot:
            x = target  # instant at a scene cut (the video itself cuts here)
            prev_shot = shot
        else:
            nx = alpha * target + (1.0 - alpha) * x
            dv = max(-max_vel, min(max_vel, nx - x))
            x = x + dv

        xi = int(round(max(0.0, min(src_w - crop_w, x))))
        result.append((round(t, 3), xi))

    return result


def _local_mouth_activity(samples, i, face, window):
    """How much this face's mouth moves vs nearby samples (matched by proximity)."""
    vals = [face["mouth"]]
    for j in range(max(0, i - window), min(len(samples), i + window + 1)):
        if j == i:
            continue
        near = _nearest_face(samples[j].faces, face)
        if near is not None:
            vals.append(near["mouth"])
    if len(vals) < 2:
        return 0.0
    return float(np.std(vals))


def _nearest_face(faces, ref, max_dist=120.0):
    best, best_d = None, max_dist
    for f in faces:
        d = math.hypot(f["cx"] - ref["cx"], f["cy"] - ref["cy"])
        if d < best_d:
            best, best_d = f, d
    return best


# --------------------------------------------------------------------------- #
# Render
# --------------------------------------------------------------------------- #
def render(input_path, output_path, x_path, crop_w, crop_h, out_w, out_h, ffmpeg):
    with tempfile.NamedTemporaryFile("w", suffix=".cmd", delete=False) as cmds:
        for t, x in x_path:
            cmds.write(f"{t:.3f} crop x {x};\n")
        cmds_file = cmds.name

    x0 = x_path[0][1] if x_path else 0
    vf = (
        f"sendcmd=f={cmds_file},"
        f"crop=w={crop_w}:h={crop_h}:x={x0}:y=0,"
        f"scale={out_w}:{out_h}:flags=lanczos,setsar=1"
    )
    cmd = [
        ffmpeg, "-y", "-i", input_path,
        "-vf", vf,
        "-c:v", "libx264", "-preset", "veryfast", "-crf", "23",
        "-c:a", "aac", "-b:a", "128k",
        "-movflags", "+faststart",
        output_path,
    ]
    proc = subprocess.run(cmd, capture_output=True, check=False)
    if proc.returncode != 0:
        raise RuntimeError(proc.stderr.decode("utf-8", "ignore")[-1500:])


# --------------------------------------------------------------------------- #
def main() -> int:
    ap = argparse.ArgumentParser(description="Speaker-aware vertical reframer")
    ap.add_argument("--input", required=True)
    ap.add_argument("--output", required=True)
    ap.add_argument("--width", type=int, default=1080)
    ap.add_argument("--height", type=int, default=1920)
    ap.add_argument("--fps", type=float, default=8.0, help="analysis fps")
    ap.add_argument("--smoothing", type=float, default=0.12, help="per-frame pan EMA alpha (lower = smoother)")
    ap.add_argument("--window", type=int, default=4, help="mouth-activity window (samples)")
    ap.add_argument("--ffmpeg", default="ffmpeg")
    ap.add_argument("--model", default="/usr/local/share/mediapipe/face_landmarker.task")
    args = ap.parse_args()

    import os
    if not os.path.exists(args.model):
        log(f"face landmarker model not found: {args.model}")
        return 1

    cap = cv2.VideoCapture(args.input)
    if not cap.isOpened():
        log("cannot open input")
        return 1
    src_w = int(cap.get(cv2.CAP_PROP_FRAME_WIDTH) or 0)
    src_h = int(cap.get(cv2.CAP_PROP_FRAME_HEIGHT) or 0)
    src_fps = cap.get(cv2.CAP_PROP_FPS) or 30.0
    frames = int(cap.get(cv2.CAP_PROP_FRAME_COUNT) or 0)
    cap.release()
    duration = frames / src_fps if src_fps else 0.0
    if src_w <= 0 or src_h <= 0:
        log("invalid dimensions")
        return 1

    target_ar = args.width / args.height
    crop_h = src_h
    crop_w = int(round(crop_h * target_ar))
    crop_w -= crop_w % 2  # even for libx264
    if crop_w >= src_w:
        # Source is already >= as tall/narrow as target: nothing to crop horizontally.
        crop_w = src_w - (src_w % 2)

    log(f"src={src_w}x{src_h}@{src_fps:.1f} dur={duration:.1f}s crop={crop_w}x{crop_h}")

    shots = detect_shots(args.input, duration)
    log(f"shots={len(shots)}")

    times, speech_mask = speech_envelope(args.input, args.ffmpeg)
    samples = sample_faces(args.input, args.fps, src_w, src_h, args.model)
    faces_seen = sum(1 for s in samples if s.faces)
    log(f"samples={len(samples)} with_faces={faces_seen}")

    if faces_seen == 0:
        print(json.dumps({"fallback": True, "reason": "no_faces"}))
        return 10

    targets = build_targets(
        samples, shots, times, speech_mask, src_w, src_h, crop_w, window=args.window,
    )
    # Smooth at the output frame rate so panning is fluid, not stepped.
    x_path = densify_and_smooth(targets, src_fps, duration, src_w, crop_w, alpha=args.smoothing)
    if not x_path:
        print(json.dumps({"fallback": True, "reason": "no_path"}))
        return 10

    try:
        render(args.input, args.output, x_path, crop_w, crop_h, args.width, args.height, args.ffmpeg)
    except Exception as exc:  # noqa: BLE001
        log(f"render failed: {exc}")
        return 1

    print(json.dumps({
        "fallback": False,
        "shots": len(shots),
        "samples": len(samples),
        "faces_seen": faces_seen,
        "crop": [crop_w, crop_h],
    }))
    return 0


if __name__ == "__main__":
    sys.exit(main())
