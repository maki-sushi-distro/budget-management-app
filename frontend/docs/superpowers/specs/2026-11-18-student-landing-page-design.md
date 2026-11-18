# Student Budget Planner Landing Page Design

## Intent

Replace the Vite starter screen with a polished, student-focused landing page for Budget Planner. The page should explain the product quickly, make budgeting feel approachable, and guide students toward creating an account or logging in.

## Goals

- Translate the supplied editorial travel template into a student budgeting experience.
- Lead with the product interface rather than a lifestyle photograph.
- Communicate the core value: plan an allowance, understand spending, and build savings habits.
- Work cleanly on desktop, tablet, and mobile.
- Keep account entry points prominent without implementing authentication forms in this task.

## Non-goals

- Building signup, login, dashboard, or onboarding screens.
- Connecting the landing page to live financial data.
- Adding analytics, testimonials, pricing, or invented usage statistics.
- Reworking the existing backend or deployment proxy.

## Anti-goals

- Do not copy the reference literally or retain travel-specific content.
- Do not use fake customer counts, fake savings claims, or fabricated testimonials.
- Do not use a generic grid of repetitive marketing cards.
- Do not add a component library, carousel package, or animation dependency.

## Approaches Considered

### Product-led hero — selected

Use a purpose-built budget dashboard preview as the central visual. This makes the application concrete and explains the value faster than a stock image.

### Student lifestyle hero

Use a campus photograph in the center panel. This follows the reference most closely but says less about the product and would require sourcing or generating imagery.

### Hybrid hero

Combine a student photograph with floating product cards. This adds personality but introduces more visual layers and makes the composition less focused.

## Visual Direction

- The supplied travel landing-page screenshot is the visual reference for proportions and hierarchy. The written composition below is the acceptance baseline; implementation should echo it without attempting a pixel-perfect copy.
- Preserve the reference's asymmetrical editorial composition: narrative on the left, tall product visual in the center, compact account and summary content on the right, and a structured lower band.
- Use a calm student-friendly palette: deep ink, soft cream, pale mint, and teal accents. Avoid childish primary colors and corporate finance blue.
- Use the installed Geist variable font, large lightweight display type, thin borders, and generous whitespace.
- Build the product preview entirely with React and CSS. It should resemble a mobile budget dashboard, not a screenshot, so it remains sharp and responsive.
- Use Lucide icons already installed for navigation, categories, and status cues.
- Motion should be restrained: short hover/focus transitions and a subtle initial reveal that respects `prefers-reduced-motion`.

## Page Structure

### Header

- Budget Planner wordmark with a simple geometric mark.
- Anchor links: How it works, Student toolkit, and Why it helps.
- `Sign up` text link and a dark `Log in` button on desktop.
- Compact accessible menu on mobile, implemented without a new dependency.

### Hero narrative

- Eyebrow: `Built for student life`.
- Headline: `Make every peso count.`
- Supporting copy explains planning allowance, tracking everyday expenses, and seeing what remains before month-end.
- Primary CTA: `Start planning free`.
- Secondary CTA: `See how it works` linking to the explanatory section.
- Signup and login links point to `/signup` and `/login` as future auth entry points; auth forms are explicitly outside this task.

### Product preview

- Tall phone/dashboard card with an illustrative monthly allowance.
- Show a sample balance, a spending progress visualization, and a short recent-expense list.
- Label the preview `Sample student plan` so illustrative values are not presented as real user data.
- Use Philippine peso formatting to match the project's likely audience, but avoid claims about savings performance.

### Right summary panel

- Title: `November plan`.
- Short explanation of the sample plan.
- Three compact values: allowance, planned spending, and savings goal.
- Small previous/next month controls are visual only and marked disabled; do not imply working data navigation.

### Student toolkit band

- Four concrete categories: Food, Transport, School, and Fun.
- Each category includes a short practical description instead of invented counts.
- Adjacent product benefits: monthly overview and Sunday-to-Saturday weekly view, reflecting existing backend capabilities.

### How it works

- Three distinct steps: set a monthly plan, record expenses, review patterns.
- Use a horizontal sequence on desktop and stacked sequence on mobile.

### Closing CTA and footer

- Concise call to action focused on beginning with the current allowance.
- Repeat signup/login entry points.
- Footer contains the product name and simple Privacy and Terms placeholders without fabricated company details.

## Responsive Behavior

- Desktop: three-column editorial hero aligned to the reference.
- Tablet: two-column hero with the summary panel flowing below the narrative.
- Mobile: single-column order of header, narrative, product preview, summary, toolkit, steps, and closing CTA.
- No horizontal scrolling at 320 CSS pixels.
- Touch targets are at least 44 by 44 CSS pixels.

## Accessibility

- Semantic landmarks and heading hierarchy.
- Visible keyboard focus states and sufficient color contrast.
- Icons are decorative unless they convey unique information.
- The mobile menu exposes its expanded state to assistive technology.
- Reduced-motion users receive no entrance animation.

## Implementation Constraints

- Modify the existing React/Vite frontend in place.
- Reuse Tailwind CSS, Lucide React, Geist, and the existing shadcn button where useful.
- Avoid new runtime dependencies and external image requests.
- Preserve the Vercel proxy and API helper added for authentication integration.
- Keep frontend source inside `frontend/`.

## Verification

- Add focused component behavior coverage only where interactions require it.
- Run the frontend test command, production build, and linter.
- Perform browser checks at desktop and mobile widths, including keyboard navigation and overflow.

## Builder Calls

- Exact decorative shapes, sample peso values, and microcopy may be adjusted during implementation as long as they stay clearly illustrative and student-focused.
- Authentication links remain future route entry points; this task does not create auth forms.
