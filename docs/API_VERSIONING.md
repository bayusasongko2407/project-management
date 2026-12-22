# API lifecycle and versioning
Maintain `/api/v1` until explicit retirement. Add endpoint/optional response field if compatible; new enum values may break strict client, test unknown fallback. Removal, renamed field, type/format change, required request field, narrowed range, changed permission/financial semantics need review and potentially `/api/v2`. Security fixes may require immediate change with notice. Version serializers independent of domain service where possible. Do not duplicate business invariants.

## Release pipeline (future implementation)
1. Export actual `php artisan scramble:export --path=docs/api/openapi.json` in isolated environment, verify route coverage and auth annotations. Pin Scramble and CLI tools. Draft is never overwritten with fake generated output.
2. Validate OpenAPI 3.1 schema and runtime responses. Deterministic generation, compare tracked export to generated to detect drift. Compare last released contract via oasdiff breaking check (pin tool, verify CLI flags). Review semantic changes not caught by diff (financial formulas, permissions, status transitions).
3. Run tests for old mobile-like client, current web, auth and negative cases; no deploy on undocumented breaking change. If v2 needed, keep v1 adapter, document migration, deprecation and sunset after agreed support window. Policy D15/owner to approve actual dates; no invented guarantee.
4. Optionally generate TypeScript/Dart/Kotlin/Swift SDK from released spec (pin generator and test against staging). Release artifact/version and hash. SDK update does not update installed mobile clients.
5. Update API changelog, product changelog, route inventory, docs and deployment report. API docs internal authenticated developer access, no secrets or real data.
