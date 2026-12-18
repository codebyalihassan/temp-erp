# ERP API Answers — Round 3 (16 Dec 2026)

**Important — catalog filter for China AI**

`GET /api/mylar-products` now returns an extra field on each product:

- `eligible_for_china_ai` (`0` or `1`)

**Please only price / sync / proceed with products where `eligible_for_china_ai = 1`.**  
Do not send other products to `china-ai/unit-cost`.  
`unit-cost` now also rejects products that are not eligible (`eligible_for_china_ai` must be `1`).

---

## 1. Products 179, 210, 256 crash with HTTP 500 (blocking)

**a) Fix:** Yes. Fixed in `QueryPriceController::mylarProducts` (was crashing on missing empty `p_finish_id` parent key when pivots were empty / finishes had no root parents). Those product detail endpoints should now return finishes instead of HTTP 500.

**b)** They are mylar catalog products (`type=1`, `status=1` when listed). Whether they are intended for China AI pricing still depends on **`eligible_for_china_ai = 1`**. If that flag is `0`, do not use them for `unit-cost` even if finishes load.

**c)** `finish_ids: []` is **not** accepted today — `finish_ids` is required (array). Empty array fails validation. Send real finish option IDs from the product finishes response.

**Status:** Fix is in code now (deploy with this release).

---

## 2. Production shows full error details (security)

Production should have `APP_DEBUG=false` so clients get a generic error, not stack traces / server paths.

**Action on our side:** Confirm/set `APP_DEBUG=false` on the live server `.env` and clear config cache (`php artisan config:clear`).  
We will confirm once production is verified offline for this setting. Until then, treat verbose 500 bodies as a server config issue, not part of the API contract.

---

## 3. Shared quote ID 21772 (blocking the quotation PDF)

**a)** Today `unit-cost` still reuses fixed query **`DEFAULT_QUERY_ID = 21772`** (overwrites the same quote). Each successful call returns:

- `quote_id` (currently always that shared id)
- `query_ref`
- `log_id` (per call, in `china_ai_unit_cost_api_logs`)

`quote/pdf/{id}` currently takes the **quote id**, not `log_id`. A true per-call quote (or PDF-by-`log_id`) is **not** live yet.

**b)** With `?turnaround_time=…&tier=…`, PDF selection uses the **latest successful** `china_ai_unit_cost_api_logs` row for that `query_id` (`orderByDesc id`). It then picks the matching turnaround + tier from **that latest log’s** `calculation.pricing_options`.

So if B priced after A on the shared quote:

- PDF for A’s turnaround/tier uses **B’s latest log**.
- If A’s turnaround/tier is missing on B’s options → **409**.
- If present → **B’s data** (not A’s). Your decision to stop attaching PDFs until this is fixed is correct.

**c)** Per-call quote / PDF-by-`log_id` is planned; no committed date in this reply. Until then, do **not** rely on PDF for concurrent customers on this endpoint.

---

## 4. A request with no response (timeout)

**a)** There is **no** public China-AI helper “lookup customer by email” on this API today. Customer create in `unit-cost` does **not** dedupe by email (always inserts a new customer when `customer.customer_id` is null). After a lost response, you cannot safely discover `customer_id` from this API alone.

**b)** **No** idempotency key is supported on `unit-cost` today.

**c)** Timing varies with China AI v2 + shipment math. Typical successful calls are usually a few seconds; worst case can approach your client timeout under AI/network load. Prefer a client timeout ≥ 60–90s; do not auto-retry create-customer calls without a stored `customer_id`.

---

## 5. Only some prices come back

**a)** Not with a public flag today. Internally all turnarounds × tiers (1× / 2× / 4× qty) are calculated and saved on the quote / log, but the **public** `pricing_options` only returns **tier 1**, and hides slower turnarounds that are not cheaper than a faster one already shown.

**b)** To get a specific turnaround/tier on the quote PDF path: call  
`GET /api/quote/pdf/{quote_id}?turnaround_time=…&tier=1|2|3`  
(after a successful `unit-cost`). For a different base quantity, call `unit-cost` again with that `quantity`.

---

## 6. Turnaround and shipping options

**a)** Current labels used by the API:

- `12 - 15 Business Days` (shipment service **9**, default)
- `28 - 35 Business Days` (shipment service **2**)
- `20 - 22 Business Days` (conditional USA path when eligible)

There is no separate “list turnarounds” endpoint; treat this set as the contract for now (can change if shipping rules change).

**b)** `shipment_service_id`:

- **9** = 12–15 business days (default)
- **2** = 28–35 business days  
  `20–22` is not selected by sending a third shipment id; it appears when USA comparison qualifies.

**c)** Shipping cost is included in the priced unit/total via China shipment + premium. Destination outside USA is not a separate public parameter on this endpoint today — pricing assumes the China-AI / ERP shipment model used for these quotes (primarily US-oriented DAP flow). Non-US destinations are not fully modeled as a separate mode here.

---

## 7. Currency and rounding

**a)** Currency comes from China AI v2 (`data.currency`), otherwise **`USD`**. There is no request flag to force USD; in practice responses are USD. If you must display USD only, you can treat non-USD as unsupported until we add a force flag.

**b)** Yes — `total_price` is the customer-facing rounded **whole-dollar** total for that qty option. `unit_cost` is the higher-precision unit. Showing `total_price` as the pay amount and deriving unit from it is fine for customer display; for quoting math prefer the returned `unit_cost` + `total_price` pair as-is.

---

## 8. Thickness default

Allowed microns: **50, 70, 80, 90, 100, 110, 120, 130, 140, 150, 200**.

**100 micron is valid** in validation for every material on this endpoint (same allowed list for all). ERP default when omitted is **80**. Sending `micron: 100` is accepted and priced. Material-specific manufacturing constraints may still exist operationally, but the API does not reject 100 per material.

---

## 9. Full-colour printing option

**a)** Matching by option **name alone is not fully safe** across products — prefer **`finish_ids`** from that product’s finishes payload.

**b)** Use the finishes tree from `GET /mylar-products/{id}`: each group has `attribute_id` / `attribute_name`. Do not hard-code the string `"Printing Process"`. Prefer selecting the CMYK/full-colour option **id** for that product’s printing-related attribute.

---

## 10. Catalog changes

**a)** List endpoint fields today: `id`, `name`, `image`, `dimension`, `china_name`, **`eligible_for_china_ai`**. There is **no** public `updated_at` / version for incremental sync yet — daily full sync remains the supported approach.

**b)** No finishes-change webhook today.

**c)** No published hard rate limit. Please keep daily catalog sync reasonable (one request per product is fine); avoid tight parallel bursts on `unit-cost` (AI-backed, heavier).

---

## Summary

| # | Answer snapshot |
|---|-----------------|
| 1 | Fixed empty-parent finishes crash; use `eligible_for_china_ai=1`; empty `finish_ids` not allowed |
| 2 | Set/confirm `APP_DEBUG=false` on production |
| 3 | Still shared quote 21772; PDF uses latest log → do not attach PDF across customers yet |
| 4 | No email lookup / no idempotency on this API |
| 5 | Public response = tier 1 + cheaper turnarounds only |
| 6 | Services 9 and 2; 20–22 conditional |
| 7 | Currency from AI else USD; `total_price` is pay total (whole $) |
| 8 | 100 micron allowed |
| 9 | Prefer finish ids / attribute_id, not name assumptions |
| 10 | No incremental sync / webhook yet; filter catalog by `eligible_for_china_ai=1` |
