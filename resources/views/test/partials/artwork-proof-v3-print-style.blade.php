<style>
    /* Desktop sheet dimensions keep the same grid, fonts and proportions as V3.
       The interactive PDF viewer is replaced by all artwork pages for signing. */
    @page { size: 400mm 566mm; margin: 8mm; }
    html, body { min-width: 0; background: #fff; }
    body { padding: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .proof-sheet { width: 100%; margin: 0; padding: 24px 28px 0; border: 0; box-shadow: none; overflow: visible; }
    .proof-skip-link, .proof-toast { display: none !important; }
    .proof-sheet__masthead, .proof-sheet__meta, .proof-production-strip,
    .proof-spec-table, .proof-disclaimer-sheet, .proof-signoff, .proof-sheet__footer { break-inside: avoid; }
    .proof-artboard__caption { break-after: avoid; }
    .proof-artboard__printed-pages { background: #e9e9eb; border: 1px solid #d1d1d3; }
    .proof-artboard__printed-page { margin: 0; padding: 12px; text-align: center; break-inside: avoid; }
    .proof-artboard__printed-page img { display: block; width: 100%; height: 880px; object-fit: contain; }
    .proof-artboard__printed-page figcaption { padding: 6px 0; color: #626262; font: 11px Arial, sans-serif; }
    .proof-spec-table h2 { break-after: avoid; }
    .proof-spec-table dl div { break-inside: avoid; }
</style>
