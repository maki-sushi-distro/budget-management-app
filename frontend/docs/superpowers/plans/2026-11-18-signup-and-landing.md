# Sign-up and landing implementation plan

> **For agentic workers:** Use superpowers:executing-plans for this authorized implementation.

**Goal:** Implement manual/Google sign-up and verification, then restyle the existing landing page without changing its layout.

**Architecture:** Reuse Laravel's session-based auth and existing API helper. Add a small account view selected by pathname; keep the public landing markup and responsive grid. Use native forms, existing React/Lucide dependencies and local Vite forwarding.

**Tech stack:** React, TypeScript, CSS, Vite, Laravel Sanctum/Socialite.

**Spec:** `frontend/docs/superpowers/specs/2026-11-18-signup-design.md`, supplied product brief and subsequent instructions.

## Global constraints

- Both manual form and Google button; manual signup includes OTP verification.
- Preserve landing section order, columns and responsive layout.
- Restrained neutral page, white surfaces, dark teal sidebar; distinct nav icons and visible boundaries.
- Reduce excessive blank space; no gradients/glow/decorative shadows or new runtime packages.
- Keep the current landing page's Geist typography and cream/mint/teal identity, with tabular numerals and two-decimal peso examples (latest user direction).
- Preserve unrelated files; no staging, commits, deployment or credential changes.
- Work in the supplied checkout: user explicitly requested changes to this React frontend; keep all edits path-scoped.

## Review focus

CSRF initialization failure must prevent submission; expired/unauthenticated sessions must recover; 422/429/419/network errors must be readable; verification/resend must preserve six-digit codes and cooldown; Google success must reach a session-checked destination.

## Tasks

1. [x] Write and run failing auth client tests, then implement typed account loading and POST error handling against current Laravel responses.
2. [x] Add registration, existing-account login, verification and minimal account-success views with accessible fields, loading/error states, Google navigation, logout and compact account navigation.
3. [x] Restyle landing surfaces/type/spacing in place, update sample money, and configure local proxy. Preserve all structural grid areas and section IDs.
4. [ ] Run frontend tests/lint/build and browser desktop/mobile/keyboard/200% zoom checks. Keep real provider/mail delivery explicitly unverified.
5. [x] Save Figma completion work and handoff; live Figma edits remain blocked by the account's Starter MCP quota. Do not claim those changes were applied.

Verification: 7 frontend tests and production build passed; lint completed with one pre-existing warning. Initial backend baseline 69 passed. Browser observed desktop structure and synthetic registration/verification/account success, password mismatch and invalid OTP. Remaining repeated responsive/logout/200% checks were interrupted by browser session resets; task 4 is deliberately incomplete. Independent review found no confirmed blocking frontend regression but recorded existing backend URL/Sanctum configuration blockers. Fixture stopped after QA; no real account, email, provider authorization, deployment or Git mutation performed.
