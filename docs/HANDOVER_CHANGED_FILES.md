# Inventaris perubahan handover1

Dibanding baseline sebelum sesi `20261214T235247Z-741a988e`. Tidak ada source dihapus; empat manifest/lockfile dependency dan specification asli dipastikan tidak berubah. File generated Wayfinder/build/runtime/private storage tidak masuk inventaris paket. [Laporan dan hasil QA](HANDOVER_IMPLEMENTATION.md).

## Backend

- [app/Engineering/AssetAccess.php](../app/Engineering/AssetAccess.php)
- [app/Engineering/AssetCosts.php](../app/Engineering/AssetCosts.php)
- [app/Engineering/AssetRegister.php](../app/Engineering/AssetRegister.php)
- [app/Engineering/BastBasis.php](../app/Engineering/BastBasis.php)
- [app/Engineering/BastFinal.php](../app/Engineering/BastFinal.php)
- [app/Engineering/BastPdf.php](../app/Engineering/BastPdf.php)
- [app/Engineering/FinancialDashboard.php](../app/Engineering/FinancialDashboard.php)
- [app/Engineering/MaterialReceiptWorkflow.php](../app/Engineering/MaterialReceiptWorkflow.php)
- [app/Engineering/PrivateDocument.php](../app/Engineering/PrivateDocument.php)
- [app/Engineering/ProjectCloseout.php](../app/Engineering/ProjectCloseout.php)
- [app/Engineering/PunchWorkflow.php](../app/Engineering/PunchWorkflow.php)
- [app/Engineering/RecordOfficialPurchaseOrder.php](../app/Engineering/RecordOfficialPurchaseOrder.php)
- [app/Engineering/RoleDashboard.php](../app/Engineering/RoleDashboard.php)
- [app/Engineering/TestingAccess.php](../app/Engineering/TestingAccess.php)
- [app/Engineering/WorkflowNotifications.php](../app/Engineering/WorkflowNotifications.php)
- [app/Http/Controllers/Api/V1/BastDraftController.php](../app/Http/Controllers/Api/V1/BastDraftController.php)
- [app/Http/Controllers/Api/V1/BastFinalController.php](../app/Http/Controllers/Api/V1/BastFinalController.php)
- [app/Http/Controllers/Api/V1/BusinessAuditController.php](../app/Http/Controllers/Api/V1/BusinessAuditController.php)
- [app/Http/Controllers/Api/V1/DocumentController.php](../app/Http/Controllers/Api/V1/DocumentController.php)
- [app/Http/Controllers/Api/V1/FinancialDashboardController.php](../app/Http/Controllers/Api/V1/FinancialDashboardController.php)
- [app/Http/Controllers/Api/V1/ProjectCloseoutController.php](../app/Http/Controllers/Api/V1/ProjectCloseoutController.php)
- [app/Http/Controllers/Api/V1/PunchListController.php](../app/Http/Controllers/Api/V1/PunchListController.php)
- [app/Http/Controllers/Api/V1/SppController.php](../app/Http/Controllers/Api/V1/SppController.php)
- [app/Http/Middleware/EngineeringApiGuard.php](../app/Http/Middleware/EngineeringApiGuard.php)
- [app/Http/Requests/Engineering/ReleaseBast.php](../app/Http/Requests/Engineering/ReleaseBast.php)
- [app/Http/Requests/Engineering/SignBast.php](../app/Http/Requests/Engineering/SignBast.php)
- [app/Http/Requests/Engineering/SubmitCloseout.php](../app/Http/Requests/Engineering/SubmitCloseout.php)

## Schema source

- [database/migrations/2026_12_15_000000_create_engineering_bast_finalization.php](../database/migrations/2026_12_15_000000_create_engineering_bast_finalization.php)
- [database/migrations/2026_12_15_010000_create_engineering_project_closeout.php](../database/migrations/2026_12_15_010000_create_engineering_project_closeout.php)

## UI

- [resources/js/components/engineering/bast-drafts.tsx](../resources/js/components/engineering/bast-drafts.tsx)
- [resources/js/components/engineering/bast-final.tsx](../resources/js/components/engineering/bast-final.tsx)
- [resources/js/components/engineering/bast-workspace.tsx](../resources/js/components/engineering/bast-workspace.tsx)
- [resources/js/components/engineering/final-workflow-ui.tsx](../resources/js/components/engineering/final-workflow-ui.tsx)
- [resources/js/components/engineering/financial-dashboard.tsx](../resources/js/components/engineering/financial-dashboard.tsx)
- [resources/js/components/engineering/project-closeout.tsx](../resources/js/components/engineering/project-closeout.tsx)
- [resources/js/components/engineering/reporting-dashboard.tsx](../resources/js/components/engineering/reporting-dashboard.tsx)
- [resources/js/components/engineering/task-notifications.tsx](../resources/js/components/engineering/task-notifications.tsx)
- [resources/js/components/engineering/workspace/project-header.tsx](../resources/js/components/engineering/workspace/project-header.tsx)
- [resources/js/pages/engineering/index.tsx](../resources/js/pages/engineering/index.tsx)

## Routes

- [routes/engineering-api.php](../routes/engineering-api.php)

## Tes

- [tests/Feature/Engineering/BastFinalTest.php](../tests/Feature/Engineering/BastFinalTest.php)
- [tests/Feature/Engineering/CloseoutConcurrencyTest.php](../tests/Feature/Engineering/CloseoutConcurrencyTest.php)
- [tests/Feature/Engineering/CloseoutCostRulesTest.php](../tests/Feature/Engineering/CloseoutCostRulesTest.php)
- [tests/Feature/Engineering/FinancialDashboardTest.php](../tests/Feature/Engineering/FinancialDashboardTest.php)
- [tests/Feature/Engineering/ProjectCloseoutTest.php](../tests/Feature/Engineering/ProjectCloseoutTest.php)
- [tests/Feature/Engineering/RoleDashboardTest.php](../tests/Feature/Engineering/RoleDashboardTest.php)
- [tests/Support/BastFinalFixtures.php](../tests/Support/BastFinalFixtures.php)
- [tests/Support/closeout-decision-worker.php](../tests/Support/closeout-decision-worker.php)

## Skrip

- [scripts/provision-dev.sh](../scripts/provision-dev.sh)
- [scripts/test-workspace-ui.mjs](../scripts/test-workspace-ui.mjs)

## Permission

- [spec/permissions.json](../spec/permissions.json)

## Konfigurasi

- [config/engineering.php](../config/engineering.php)

## Dokumentasi

- [docs/qa/2026-12-15-handover1.json](../docs/qa/2026-12-15-handover1.json)
- [docs/API_STANDARDS.md](../docs/API_STANDARDS.md)
- [docs/ARCHITECTURE_REGISTER.md](../docs/ARCHITECTURE_REGISTER.md)
- [docs/DATABASE_SCHEMA.md](../docs/DATABASE_SCHEMA.md)
- [docs/DECISIONS.md](../docs/DECISIONS.md)
- [docs/DEVELOPMENT_PROGRESS.md](../docs/DEVELOPMENT_PROGRESS.md)
- [docs/FINAL_DECISIONS_IMPLEMENTATION.md](../docs/FINAL_DECISIONS_IMPLEMENTATION.md)
- [docs/HANDOVER_CHANGED_FILES.md](../docs/HANDOVER_CHANGED_FILES.md)
- [docs/HANDOVER_IMPLEMENTATION.md](../docs/HANDOVER_IMPLEMENTATION.md)
- [docs/ROADMAP_CHECKLIST.md](../docs/ROADMAP_CHECKLIST.md)
- [docs/ROLE_PERMISSION_MATRIX.md](../docs/ROLE_PERMISSION_MATRIX.md)
- [docs/SECURITY.md](../docs/SECURITY.md)
- [docs/SESSION_HANDOFF.md](../docs/SESSION_HANDOFF.md)
- [docs/SESSION_NOTES.md](../docs/SESSION_NOTES.md)
- [docs/SOURCE_SCOPE.md](../docs/SOURCE_SCOPE.md)
- [docs/api/openapi-implemented-draft.json](../docs/api/openapi-implemented-draft.json)
- [docs/decisions/ADR-036-final-bast-and-closeout.md](../docs/decisions/ADR-036-final-bast-and-closeout.md)
- [docs/decisions/ADR-037-role-financial-dashboard.md](../docs/decisions/ADR-037-role-financial-dashboard.md)
- [docs/sessions/LOG.md](../docs/sessions/LOG.md)

## Root paket

- [CHANGELOG.md](../CHANGELOG.md)
- [README.md](../README.md)
- [SOURCE_MANIFEST.sha256](../SOURCE_MANIFEST.sha256)
- [VALIDATION.md](../VALIDATION.md)

