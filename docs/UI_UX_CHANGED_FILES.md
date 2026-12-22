# Inventaris perubahan UI/UX ux1

Perbandingan checksum terhadap manifest sebelum implementasi pada sesi ini. Ini mengidentifikasi berkas source yang berubah, bukan atribusi git; workspace ini tidak memiliki repository git aktif. Dependensi, rahasia, arsip, database dan aset build tidak dicantumkan. Manifest sendiri juga diperbarui.

Terdapat **72 berkas source baru/berubah** (di luar inventaris ini).

| Status | Berkas |
| --- | --- |
| Diubah | [AGENTS.md](../AGENTS.md) |
| Diubah | [CHANGELOG.md](../CHANGELOG.md) |
| Diubah | [README-SOURCE.md](../README-SOURCE.md) |
| Diubah | [README.md](../README.md) |
| Diubah | [VALIDATION.md](../VALIDATION.md) |
| Diubah | [app/Http/Controllers/Api/V1/ClientRequestController.php](../app/Http/Controllers/Api/V1/ClientRequestController.php) |
| Diubah | [app/Http/Controllers/Api/V1/IdentityController.php](../app/Http/Controllers/Api/V1/IdentityController.php) |
| Diubah | [app/Http/Controllers/Api/V1/ProjectController.php](../app/Http/Controllers/Api/V1/ProjectController.php) |
| Diubah | [app/Http/Controllers/Api/V1/ProjectPlanController.php](../app/Http/Controllers/Api/V1/ProjectPlanController.php) |
| Diubah | [app/Http/Controllers/Api/V1/ProjectTaskController.php](../app/Http/Controllers/Api/V1/ProjectTaskController.php) |
| Baru | `app/Http/Controllers/EngineeringWorkspaceController.php` (path historis, telah dihapus/diganti) |
| Diubah | [app/Http/Resources/Engineering/ProjectResource.php](../app/Http/Resources/Engineering/ProjectResource.php) |
| Diubah | [app/Models/EngineeringProject.php](../app/Models/EngineeringProject.php) |
| Diubah | [config/engineering.php](../config/engineering.php) |
| Diubah | [docs/API_SECURITY.md](../docs/API_SECURITY.md) |
| Diubah | [docs/DECISIONS.md](../docs/DECISIONS.md) |
| Diubah | [docs/DESIGN_SYSTEM.md](../docs/DESIGN_SYSTEM.md) |
| Diubah | [docs/DEVELOPMENT_PROGRESS.md](../docs/DEVELOPMENT_PROGRESS.md) |
| Diubah | [docs/DEV_TRIAL_SETUP.md](../docs/DEV_TRIAL_SETUP.md) |
| Diubah | [docs/ROADMAP_CHECKLIST.md](../docs/ROADMAP_CHECKLIST.md) |
| Diubah | [docs/SOURCE_SCOPE.md](../docs/SOURCE_SCOPE.md) |
| Baru | [docs/UI_UX_IMPLEMENTATION_REPORT.md](../docs/UI_UX_IMPLEMENTATION_REPORT.md) |
| Diubah | [docs/UI_UX_REDESIGN_REVIEW.md](../docs/UI_UX_REDESIGN_REVIEW.md) |
| Diubah | [docs/api/openapi-implemented-draft.json](../docs/api/openapi-implemented-draft.json) |
| Diubah | [docs/bootstrap/routes.json](../docs/bootstrap/routes.json) |
| Baru | [docs/decisions/ADR-028-workspace-ux-structure.md](../docs/decisions/ADR-028-workspace-ux-structure.md) |
| Diubah | [resources/css/app.css](../resources/css/app.css) |
| Diubah | [resources/js/api/engineering.ts](../resources/js/api/engineering.ts) |
| Diubah | [resources/js/components/appearance-tabs.tsx](../resources/js/components/appearance-tabs.tsx) |
| Diubah | [resources/js/components/delete-user.tsx](../resources/js/components/delete-user.tsx) |
| Diubah | `resources/js/components/engineering/bast-drafts.tsx` (path historis, telah dihapus/diganti) |
| Diubah | `resources/js/components/engineering/delivery-estimate.tsx` (path historis, telah dihapus/diganti) |
| Diubah | `resources/js/components/engineering/departments.tsx` (path historis, telah dihapus/diganti) |
| Diubah | [resources/js/components/engineering/documents.tsx](../resources/js/components/engineering/documents.tsx) |
| Diubah | `resources/js/components/engineering/leader-replacement.tsx` (path historis, telah dihapus/diganti) |
| Diubah | `resources/js/components/engineering/material-receipts.tsx` (path historis, telah dihapus/diganti) |
| Baru | `resources/js/components/engineering/my-work.tsx` (path historis, telah dihapus/diganti) |
| Diubah | `resources/js/components/engineering/procurement-aging-report.tsx` (path historis, telah dihapus/diganti) |
| Diubah | [resources/js/components/engineering/project-assets.tsx](../resources/js/components/engineering/project-assets.tsx) |
| Diubah | `resources/js/components/engineering/project-budget.tsx` (path historis, telah dihapus/diganti) |
| Diubah | `resources/js/components/engineering/project-members.tsx` (path historis, telah dihapus/diganti) |
| Diubah | `resources/js/components/engineering/project-planning.tsx` (path historis, telah dihapus/diganti) |
| Diubah | `resources/js/components/engineering/project-testing.tsx` (path historis, telah dihapus/diganti) |
| Diubah | `resources/js/components/engineering/purchase-orders.tsx` (path historis, telah dihapus/diganti) |
| Diubah | `resources/js/components/engineering/schedule-baseline.tsx` (path historis, telah dihapus/diganti) |
| Diubah | `resources/js/components/engineering/spp.tsx` (path historis, telah dihapus/diganti) |
| Baru | [resources/js/components/engineering/workspace/form.tsx](../resources/js/components/engineering/workspace/form.tsx) |
| Baru | `resources/js/components/engineering/workspace/list-toolbar.tsx` (path historis, telah dihapus/diganti) |
| Baru | `resources/js/components/engineering/workspace/location.ts` (path historis, telah dihapus/diganti) |
| Baru | `resources/js/components/engineering/workspace/navigation.tsx` (path historis, telah dihapus/diganti) |
| Baru | `resources/js/components/engineering/workspace/notification-inbox.tsx` (path historis, telah dihapus/diganti) |
| Baru | `resources/js/components/engineering/workspace/project-header.tsx` (path historis, telah dihapus/diganti) |
| Baru | [resources/js/components/engineering/workspace/record-location.ts](../resources/js/components/engineering/workspace/record-location.ts) |
| Baru | `resources/js/components/engineering/workspace/role-actions.tsx` (path historis, telah dihapus/diganti) |
| Baru pada ux1, dihapus 17 Desember 2026 | `resources/js/components/engineering/workspace/safety.tsx` |
| Baru | `resources/js/components/engineering/workspace/users.tsx` (path historis, telah dihapus/diganti) |
| Diubah | [resources/js/components/ui/dialog.tsx](../resources/js/components/ui/dialog.tsx) |
| Diubah | [resources/js/components/ui/sheet.tsx](../resources/js/components/ui/sheet.tsx) |
| Diubah | [resources/js/layouts/settings/layout.tsx](../resources/js/layouts/settings/layout.tsx) |
| Diubah | [resources/js/pages/auth/confirm-password.tsx](../resources/js/pages/auth/confirm-password.tsx) |
| Diubah | `resources/js/pages/engineering/index.tsx` (path historis, telah dihapus/diganti) |
| Diubah | [resources/js/pages/settings/appearance.tsx](../resources/js/pages/settings/appearance.tsx) |
| Diubah | [resources/js/pages/settings/profile.tsx](../resources/js/pages/settings/profile.tsx) |
| Diubah | [resources/js/pages/settings/security.tsx](../resources/js/pages/settings/security.tsx) |
| Diubah | [routes/engineering-api.php](../routes/engineering-api.php) |
| Diubah | [routes/engineering-web.php](../routes/engineering-web.php) |
| Diubah | [scripts/bootstrap.sh](../scripts/bootstrap.sh) |
| Baru | [scripts/check-ui.sh](../scripts/check-ui.sh) |
| Baru | [scripts/test-workspace-ui.mjs](../scripts/test-workspace-ui.mjs) |
| Diubah | [scripts/verify.sh](../scripts/verify.sh) |
| Baru | [tests/Feature/Engineering/WorkspaceUxTest.php](../tests/Feature/Engineering/WorkspaceUxTest.php) |
| Diubah | [vite.config.ts](../vite.config.ts) |
