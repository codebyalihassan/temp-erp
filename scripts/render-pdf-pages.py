import sys
from pathlib import Path

import pypdfium2 as pdfium


def main() -> int:
    if len(sys.argv) != 5:
        raise SystemExit("usage: render-pdf-pages.py INPUT OUTPUT_PREFIX DPI MAX_PIXELS")

    source = Path(sys.argv[1])
    prefix = Path(sys.argv[2])
    dpi = int(sys.argv[3])
    max_pixels = int(sys.argv[4])
    document = pdfium.PdfDocument(str(source))
    if len(document) < 1:
        raise RuntimeError("PDF contains no pages")

    scale = dpi / 72
    for index in range(len(document)):
        page = document[index]
        bitmap = page.render(scale=scale, rev_byteorder=True)
        image = bitmap.to_pil().convert("RGB")
        image.thumbnail((max_pixels, max_pixels))
        image.save(f"{prefix}-{index + 1}.png", format="PNG", optimize=True)
        bitmap.close()
        page.close()
    document.close()
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
