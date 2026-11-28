#!/usr/bin/env python3
"""
Batch-convert PNG/JPEG images under assets/ to WebP sidecars.
Keeps originals for fallback; storefront helpers prefer .webp when present.

Run: py scripts/convert-all-images-to-webp.py
"""
from __future__ import annotations

import sys
from pathlib import Path

try:
    from PIL import Image
except ImportError:
    print("Pillow required: py -m pip install pillow")
    sys.exit(1)

ROOT = Path(__file__).resolve().parent.parent / "assets"
SOURCE_EXT = {".png", ".jpg", ".jpeg"}
QUALITY = 82

# Max (width, height) by path fragment; first match wins.
SIZE_RULES: list[tuple[str, tuple[int, int]]] = [
    ("images/login-couple", (720, 1400)),
    ("images/login-bg", (1920, 1080)),
    ("images/favicon", (64, 64)),
    ("images/logo", (280, 120)),
    ("images/logobottom", (280, 120)),
    ("images/pic02", (640, 640)),
    ("images/M01", (900, 1200)),
    ("images/about/ezymart-about-banner", (1600, 600)),
    ("images/contact/ezymart-contact-banner", (1600, 600)),
    ("uploads/banners", (1400, 600)),
    ("uploads/products", (900, 900)),
    ("uploads/categories", (600, 600)),
    ("uploads/", (1200, 1200)),
    ("images/", (1400, 1400)),
]


def limits_for(path: Path) -> tuple[int, int]:
    rel = path.relative_to(ROOT).as_posix().lower()
    stem = path.stem.lower()
    for fragment, lim in SIZE_RULES:
        if fragment.rstrip("/") in rel or fragment.rstrip("/") in stem:
            return lim
    return (1400, 1400)


def fit_size(w: int, h: int, max_w: int, max_h: int) -> tuple[int, int]:
    if w <= max_w and h <= max_h:
        return w, h
    ratio = min(max_w / w, max_h / h)
    return max(1, int(w * ratio)), max(1, int(h * ratio))


def process(path: Path) -> str | None:
    if path.suffix.lower() not in SOURCE_EXT:
        return None

    webp_path = path.with_suffix(".webp")
    try:
        with Image.open(path) as im:
            im.load()
            if im.mode in ("RGBA", "LA", "P"):
                im = im.convert("RGBA")
            else:
                im = im.convert("RGB")

            max_w, max_h = limits_for(path)
            nw, nh = fit_size(im.width, im.height, max_w, max_h)
            if (nw, nh) != (im.width, im.height):
                im = im.resize((nw, nh), Image.Resampling.LANCZOS)

            save_kw: dict = {"quality": QUALITY, "method": 6}
            if im.mode == "RGBA":
                save_kw["lossless"] = False
            im.save(webp_path, "WEBP", **save_kw)

        orig_kb = path.stat().st_size / 1024
        webp_kb = webp_path.stat().st_size / 1024
        return f"{path.relative_to(ROOT)} — {orig_kb:.1f} KB -> webp {webp_kb:.1f} KB"
    except Exception as exc:
        return f"ERROR {path.relative_to(ROOT)}: {exc}"


def main() -> None:
    if not ROOT.is_dir():
        print(f"Assets folder not found: {ROOT}")
        sys.exit(1)

    results: list[str] = []
    skipped = 0
    for path in sorted(ROOT.rglob("*")):
        if not path.is_file():
            continue
        if path.suffix.lower() not in SOURCE_EXT:
            continue
        line = process(path)
        if line:
            if line.startswith("ERROR"):
                results.append(line)
            else:
                results.append(line)
        else:
            skipped += 1

    print("EZYMART.LK — WebP conversion complete\n")
    print(f"Processed: {len(results)} file(s)\n")
    for line in results:
        print(line)
    if skipped:
        print(f"\nSkipped: {skipped}")


if __name__ == "__main__":
    main()
