# Frontend Guide — CRSMS

## Stack & Layout
- **Templating & Interactivity:** Laravel Blade components + Livewire 4 (`NotificationBell`) + Tailwind CSS v4 (`@tailwindcss/vite`).
- **Layouts:**
  - [app.blade.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/resources/views/components/layouts/app.blade.php): Authenticated workshop shell with collapsible responsive sidebar (`256px` desktop, slide-out drawer on `<1024px`), skip-to-content link, role-filtered navigation, top bar with role badge and live staff alerts bell.
  - [guest.blade.php](file:///c:/Users/Student/Desktop/car-repair-shop-engineering-skills/app/resources/views/components/layouts/guest.blade.php): Centered dark-slate authentication shell.

## UI & Accessibility Conventions
- **Palette:** `slate-900`/`slate-950` structural chrome, `slate-50` canvas, white `rounded-xl` cards with `border-slate-200`, and semantic status pills (`emerald`, `amber`, `rose`, `indigo`, `purple`, `orange`) that always pair color with explicit status labels.
- **Form Safety:** All financial submission forms disable the submit button on submit and carry a single-use `idempotency_key`.
- **Currency & Timezone Formatting:** Driven by `ShopSetting::current()->formatMoney(...)` and `ShopSetting::current()->timezone`.
- **Security:** All template interpolation uses Blade `{{ }}` escaping; private intake photos are rendered only through the policy-protected `inspections.photo` route.
