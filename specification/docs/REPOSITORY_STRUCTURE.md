# Target repository (next session, not created in this documentation package)
```text
engineering-project-management/
  AGENTS.md, SKILL.md, README.md, CHANGELOG.md
  CLAUDE.md, GEMINI.md, .github/copilot-instructions.md
  .agents/skills/<domain>/SKILL.md
  composer.json, composer.lock          # official starter + resolved locks
  package.json, package-lock.json      # actual npm resolution
  .env.example, .nvmrc, .npmrc, components.json
  app/
    Actions/, Enums/, Events/, Models/, Policies/, Jobs/, Notifications/
    Http/Controllers/Web/, Http/Controllers/Api/V1/
    Http/Requests/, Http/Resources/V1/, Http/Middleware/
    Services/{Projects,Budget,Spp,Procurement,PurchaseOrder,CostControl,FixedAsset,Bast}/
  bootstrap/, config/, public/, storage/
  routes/web.php, routes/api.php, routes/api/v1.php
  resources/js/{components/ui,layouts,pages,api/client,api/generated,types}/
  resources/views/, resources/css/, lang/id/
  database/{migrations,factories,seeders}/
  tests/{Unit,Feature,Api,Contract,E2E}/
  docs/{modules,api,decisions}/
  spec/                              # machine-readable design inputs
  scripts/                           # preflight, contract/release checks later
```
Adapt to actual starter conventions; no empty code folders required yet. Do not overwrite starter README/AGENTS/config blindly; merge canonical business rules and keep Boost managed blocks. Generated SDK/contract path separate from draft. Lockfiles produced by real resolution, never written as guesses. No actual routes/controllers/migrations included in this ZIP.
