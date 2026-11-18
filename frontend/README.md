# Budget Planner frontend

React/TypeScript/Vite frontend with the student landing page and manual/Google account entry. Start Laravel from `backend/` on port 8000, then run `npm run dev` here and use the URL Vite prints. The default frontend port is 5173; occupied ports cause Vite to choose another.

Routes: `/` (landing), `/signup`, `/login`, `/verify-email`, `/dashboard` (minimal account success, not the financial dashboard).

Vite proxies `/api`, `/sanctum` and `/auth/google` to `http://127.0.0.1:8000`. Configure the backend's `FRONTEND_URL`, `GOOGLE_REDIRECT_URI` and `SANCTUM_STATEFUL_DOMAINS` for the exact hostname and frontend port you use. Use one browser hostname throughout: `localhost` and `127.0.0.1` cannot share cookies. Register the matching callback URI with your Google OAuth application. Preserve existing secrets; do not put a Google client secret in a Vite variable.

Manual registration sends a verification code through Laravel's configured mail transport. The Google button navigates through the existing Socialite redirect. Backend error recovery and production cookie/redirect configuration still require live verification.

Run `npm test`, `npm run lint` and `npm run build`. For isolated browser QA only, `node tests/browser-fixture.mjs` starts a memory-only synthetic backend on loopback port 8000 (the real backend must be stopped). Its OTP is `004821`; it does not send mail or contact Google. Stop it after testing. Its results are UI evidence, not Laravel/provider/security validation.

See [design handoff](docs/design/README.md) and [workflow audit](docs/audits/2026-11-18-signup-workflow-audit.md) for scope and known limits.

## Original scaffold reference

This template provides a minimal setup to get React working in Vite with HMR and some Oxlint rules.

Currently, two official plugins are available:

- [@vitejs/plugin-react](https://github.com/vitejs/vite-plugin-react/blob/main/packages/plugin-react) uses [Oxc](https://oxc.rs)
- [@vitejs/plugin-react-swc](https://github.com/vitejs/vite-plugin-react/blob/main/packages/plugin-react-swc) uses [SWC](https://swc.rs/)

## React Compiler

The React Compiler is not enabled on this template because of its impact on dev & build performances. To add it, see [this documentation](https://react.dev/learn/react-compiler/installation).

## Expanding the Oxlint configuration

If you are developing a production application, we recommend enabling type-aware lint rules by installing `oxlint-tsgolint` and editing `.oxlintrc.json`:

```json
{
  "$schema": "./node_modules/oxlint/configuration_schema.json",
  "plugins": ["react", "typescript", "oxc"],
  "options": {
    "typeAware": true
  },
  "rules": {
    "react/rules-of-hooks": "error",
    "react/only-export-components": ["warn", { "allowConstantExport": true }]
  }
}
```

See the [Oxlint rules documentation](https://oxc.rs/docs/guide/usage/linter/rules) for the full list of rules and categories.
