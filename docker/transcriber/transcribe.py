#!/usr/bin/env python3
"""
Viralio Whisper transcriber (faster-whisper, CPU).

Produces accurate, audio-derived segment timestamps so burned subtitles stay in
sync — unlike an LLM's estimated timings. Prints a single JSON object on stdout:

  {"language": "id", "text": "...", "segments": [{"start": 0.0, "end": 2.1, "text": "..."}]}

Exit codes: 0 success, 1 error (message on stderr).
"""

from __future__ import annotations

import argparse
import json
import sys


def log(msg: str) -> None:
    print(f"[transcribe] {msg}", file=sys.stderr, flush=True)


def main() -> int:
    ap = argparse.ArgumentParser(description="Whisper transcriber")
    ap.add_argument("--input", required=True)
    ap.add_argument("--model", default="small")
    ap.add_argument("--compute-type", default="int8")
    ap.add_argument("--download-root", default="/usr/local/share/whisper")
    ap.add_argument("--language", default=None)
    ap.add_argument("--beam-size", type=int, default=5)
    args = ap.parse_args()

    try:
        from faster_whisper import WhisperModel
    except Exception as exc:  # noqa: BLE001
        log(f"faster-whisper not available: {exc}")
        return 1

    try:
        model = WhisperModel(
            args.model,
            device="cpu",
            compute_type=args.compute_type,
            download_root=args.download_root,
        )

        segments, info = model.transcribe(
            args.input,
            language=args.language,
            beam_size=args.beam_size,
            vad_filter=True,  # skip silence -> tighter timing + faster
        )

        out_segments = []
        texts = []
        for seg in segments:
            text = (seg.text or "").strip()
            if not text:
                continue
            out_segments.append({
                "start": round(float(seg.start), 3),
                "end": round(float(seg.end), 3),
                "text": text,
            })
            texts.append(text)
    except Exception as exc:  # noqa: BLE001
        log(f"transcription failed: {exc}")
        return 1

    print(json.dumps({
        "language": info.language,
        "text": " ".join(texts),
        "segments": out_segments,
    }, ensure_ascii=False))

    return 0


if __name__ == "__main__":
    sys.exit(main())
