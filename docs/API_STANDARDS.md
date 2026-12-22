# REST API standards
Base `/api/v1`, HTTPS JSON UTF-8; file upload multipart, download authorized stream. Inertia handles web shell, business operations use same-origin API; mobile uses Bearer token. API must never redirect to HTML login; consistent 401/403/404 etc. All endpoints documented, validated, policy-checked, tested. Endpoint inventory `api/endpoints.csv` is planned, not live. `api/openapi-draft.json` is partial contract design for critical paths; full generated `api/openapi.json` produced at implementation gate, do not confuse them.

## Contract
- GET safe, POST create/command, PATCH permitted draft fields only, DELETE draft-only if allowed (never financial records). Workflow actions explicit `/submit`, `/approve`, `/post`, `/revise`, `/accept`, etc. POST commands use `Idempotency-Key` on financial, signing, creation and retry-sensitive operations; stable operation key/actor/hash. Conflict 409; replay same response for same key and payload. Version for mutable resources (`version` integer in body for mutations; 409 stale). For signature bind exact document version/hash.
- Resource IDs opaque string; date YYYY-MM-DD for business dates, with past/present and future calendar-day cutoffs evaluated in Asia/Jakarta; timestamps RFC3339 UTC; decimals strings e.g. `"1200000.00"` to avoid JS loss; status codes stable snake_case, localized label optional. Currency ISO 4217, IDR default subject to D16. Null explicit when unknown, not 0. No raw models or hidden fields exposed.
- Response single `{ "data": { ... } }`; collection `{ "data": [...], "meta": {"current_page":1,"per_page":25,"total":100,"last_page":4}, "links": {"next":null,"prev":null} }`; 204 only where documented. List filters allowlist, page 1+, per_page default25 max100, sort allowlist stable tie by id. No unbounded export; async export with owner check.
- Error `{ "message":"Data tidak valid.","code":"VALIDATION_FAILED","errors":{"field":["Pesan"]},"request_id":"..." }`. 400 malformed, 401 unauth, 403 forbidden, 404 missing or masked out-of-scope, 409 stale/conflict, 422 validation/domain guard, 429 rate limit (Retry-After), 500 generic no trace. Never reveal record existence via distinct error for out-of-scope. 201 creation, 200 command/read, 202 accepted background job.
- Include request id in headers/log; redaction. Rate limit user/token/IP by endpoint, stricter login/sign/upload. CORS allowlist only if cross-origin needed; same origin preferred.

## Example financial response
```json
{"data":{"project_id":"42","currency":"IDR","current_budget":"500000000.00","actual_po_cost":"120000000.00","formal_po_commitment":"120000000.00","available_budget":"380000000.00","outstanding_spp_estimate":"100000000.00","utilization_pct":"24.00","estimate_complete":true}}
```
Actual and formal commitment overlap; document semantic meaning. Client role never receives this response. No generic expense endpoint that increases actual separately.

## API feature completion
Update route, FormRequest, policy, action/service, Resource, status code examples and OpenAPI security metadata together. Scramble generation then explicit annotations/overrides where inference inadequate, validate against real responses and test examples. New field must be backward compatible; contract diff against last released v1. For web use typed client from approved contract (generator optional), keep auth flow documented separately; mobile generated SDK only when platform selected and tested. Every business change triggers API impact assessment; pure UI changes do not require contract changes.

## Kontrak handover1

[Kontrak implementasi](api/openapi-implemented-draft.json) mencakup179 operasi: +2dashboard biaya, +10BASTfinal, +11pemilihan pihak/penutupan/bukti/tindaklanjut. BAST sign mengikat party/version/document_hash/consent_version/consent/password. Versi mutasi rilis adalah document_version induk BAST; unggahan memerlukan canonical_hash, pemeriksaan EA juga document_hash unggahan. Bukti penutupan menaikkan project_version; muat ulang pemeriksaan sebelum submit dengan basis_hash. Followup multipart wajib note+file untuk semua tindakan; reassign wajib owner_id+due_on. Semua perintah tetap Idempotency-Key/CSRF atau token existing, upload6/menit. Readiness schema503, stale409, scope404/peran403. [Laporan](HANDOVER_IMPLEMENTATION.md).
