# Student Budget Planner Landing Page Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace the Vite starter screen with a responsive, product-led landing page that presents Budget Planner as an approachable tool for students.

**Architecture:** Keep the page as a single React presentation surface in `App.tsx`, with all visual behavior in `App.css` and shared document defaults in `index.css`. Use static illustrative data and native HTML behavior so the page requires no new state-management, carousel, or animation dependency.

**Tech Stack:** React 19, TypeScript, Vite 8, Tailwind CSS 4 base layer, Lucide React, Geist Variable

**Spec:** `frontend/docs/superpowers/specs/2026-11-18-student-landing-page-design.md`

## Global Constraints

- Reuse the existing React/Vite frontend, installed Geist font, Lucide icons, and current CSS pipeline.
- Add no runtime dependencies and make no backend changes.
- Preserve `frontend/vercel.json` and `frontend/src/lib/api.ts` unchanged.
- Keep all frontend source and documentation inside `frontend/`.
- Use only illustrative sample values and label them `Sample student plan`.
- Signup and login remain links to `/signup` and `/login`; do not implement auth forms.
- Do not commit or stage files unless the user explicitly authorizes it.

## Review Focus

- A 320px viewport must have no horizontal overflow and must keep primary actions readable.
- Keyboard users must reach every link and see a visible focus indicator; the native mobile navigation must expose its open state.
- `prefers-reduced-motion: reduce` must remove entrance and smooth-scroll animation.
- Sample peso values must remain internally consistent and clearly illustrative, never presented as real user results.
- The landing-page rewrite must not alter or break the existing Vercel proxy, CSRF API helper, or API tests.

---

### Task 1: Replace Starter Content With Semantic Product-Led Landing Page

**Files:**
- Modify: `frontend/src/App.tsx`
- Modify: `frontend/index.html`

**Interfaces:**
- Consumes: Existing Lucide React package for decorative and category icons.
- Produces: `App(): JSX.Element`, semantic section IDs `how-it-works`, `student-toolkit`, and `why-it-helps`, plus future auth links `/signup` and `/login`.

- [ ] **Step 1: Record the failing presentation baseline**

Run: `npm run build`

Expected: PASS, but the rendered application still contains the Vite starter heading `Get started`; browser inspection establishes the missing landing-page behavior.

- [ ] **Step 2: Implement the semantic page structure in `App.tsx`**

Use exact primary copy `Built for student life`, `Make every peso count.`, and `Start planning free`. Include:

- header navigation and native `<details>` mobile menu;
- hero narrative and auth links;
- central `Sample student plan` dashboard preview;
- consistent sample values: allowance `₱8,000`, spent `₱4,860`, remaining `₱3,140`, planned spending `₱6,500`, savings goal `₱1,500`;
- Food, Transport, School, and Fun toolkit categories;
- monthly overview and Sunday-to-Saturday weekly-view benefits;
- three-step `How it works` section;
- closing CTA and restrained footer.

Keep disabled month controls as real disabled buttons with accessible labels. Mark decorative icons `aria-hidden="true"`.

- [ ] **Step 3: Update document metadata in `index.html`**

Set the title to `Budget Planner — Make every peso count` and add a concise student-budgeting meta description.

- [ ] **Step 4: Verify semantic compilation**

Run: `npm run build`

Expected: PASS with no TypeScript errors and no Vite starter assets referenced by `App.tsx`.

### Task 2: Implement Editorial Visual System and Responsive Layout

**Files:**
- Modify: `frontend/src/App.css`
- Modify: `frontend/src/index.css`

**Interfaces:**
- Consumes: The class names and section IDs emitted by Task 1.
- Produces: Responsive three-column desktop hero, two-column tablet layout, single-column mobile layout, keyboard focus treatment, and reduced-motion behavior.

- [ ] **Step 1: Capture the unstyled browser baseline**

Run the local Vite preview and inspect the page at 1440 by 1000 and 390 by 844.

Expected: Content is present, but the approved editorial composition, dashboard card, and responsive spacing are absent.

- [ ] **Step 2: Replace `App.css` with the landing-page visual system**

Implement:

- deep ink, soft cream, pale mint, teal accent, thin neutral borders, and Geist display typography;
- three-area hero grid matching the reference hierarchy;
- a CSS-built dashboard/phone preview with progress ring, expense rows, and consistent numeric alignment;
- toolkit grid, benefit blocks, process steps, CTA, and footer;
- hover and focus-visible states without animated layout movement;
- tablet breakpoint near 1024px and mobile breakpoint near 720px;
- 44px minimum interactive targets and overflow-safe sizing.

- [ ] **Step 3: Normalize shared document styles in `index.css`**

Retain Tailwind/shadcn/Geist imports and theme tokens. Add body margin reset, readable text rendering, `scroll-behavior: smooth`, selection colors, and global reduced-motion overrides.

- [ ] **Step 4: Verify responsive browser behavior**

At 1440 by 1000, confirm the asymmetrical three-column hero and complete lower content. At 768 by 1024, confirm the summary flows below without overlap. At 390 by 844 and 320 by 700, confirm one-column ordering, usable navigation, at least 44px targets, and zero horizontal overflow.

- [ ] **Step 5: Verify keyboard and reduced-motion behavior**

Tab through header, CTA, mobile summary, and footer links; confirm visible focus. Emulate reduced motion and confirm entrance/smooth-scroll animation is disabled.

### Task 3: Regression and Acceptance Verification

**Files:**
- Test: `frontend/tests/api.test.ts`
- Verify: `frontend/vercel.json`

**Interfaces:**
- Consumes: Landing page from Tasks 1–2 and existing deployment/auth integration.
- Produces: A verified production build ready for the user's Vercel deployment workflow.

- [ ] **Step 1: Run existing frontend tests**

Run: `npm test`

Expected: PASS, including the Vercel-proxied CSRF request and Google authentication redirect checks.

- [ ] **Step 2: Run production build and lint**

Run: `npm run build`

Expected: PASS.

Run: `npm run lint`

Expected: Exit 0; report any warnings by file instead of hiding them.

- [ ] **Step 3: Validate Vercel configuration remains parseable**

Run: `Get-Content -Raw vercel.json | ConvertFrom-Json | Out-Null`

Expected: Exit 0.

- [ ] **Step 4: Perform final visual acceptance**

Compare the desktop composition against the supplied reference for hierarchy—not pixel identity—and verify the student-focused product preview is the dominant visual. Capture desktop and mobile screenshots for review.

## Self-Review

- Spec coverage: Header, hero, dashboard preview, summary, toolkit, benefits, process, CTA, footer, responsive behavior, accessibility, and verification are each assigned to a task.
- Step scan: Each implementation step owns one file responsibility or one checkable verification result.
- Type consistency: Task 2 consumes only Task 1 class names; no cross-task runtime API is introduced.
- Review focus: All five risks are covered by browser inspection or the existing integration test.
- Proportion: The plan records exact copy, values, files, and acceptance checks without transcribing component or CSS bodies.
