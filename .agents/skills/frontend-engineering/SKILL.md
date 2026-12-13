---
name: frontend-engineering
description: Build accessible, responsive, consistent Blade and Livewire interfaces integrated with real backend behavior.
---

# Frontend Engineering

## Purpose
Create usable, accessible interfaces for shop staff working at reception, in the workshop, inventory, and cashier areas.

## First steps
Inspect the existing frontend stack, layout, design tokens, components, CSS conventions, JavaScript build process, and responsive behavior. Preserve established patterns unless there is a reason to change them.

## UI principles
- Prioritize speed and clarity for operational workflows.
- Use consistent navigation, typography, spacing, colors, and status indicators.
- Make forms explicit, grouped, and validated.
- Use labels and helpful error messages.
- Support keyboard navigation and visible focus.
- Provide loading, empty, success, error, and disabled states.
- Use confirmation for destructive or consequential actions.
- Ensure tables work on smaller screens.
- Do not rely on color alone to communicate status.
- Avoid decorative animation that slows staff workflows.

## Key screens
- Dashboard and operational alerts.
- Customer profile and vehicle list.
- Vehicle intake and inspection.
- Diagnosis and quotation review.
- Job order detail, timeline, and mechanic work view.
- Appointment calendar/list.
- Parts catalog and stock ledger.
- Purchase orders and receiving.
- Invoice and payment screen.
- Reports and audit history.
- User/role administration.

## Interaction requirements
Every visible control must have a real action. Search, filters, sorting, pagination, modal forms, exports, and status updates must connect to backend functionality. Show validation feedback and prevent accidental double submission.

## Data display
Format money consistently with the configured currency. Show dates/time consistently with the shop's timezone. Distinguish estimated amount, posted charge, amount paid, and outstanding balance. Show clear status and timestamps.

## Testing
Test important screens at desktop, tablet, and mobile widths. Check keyboard operation, labels, contrast, focus states, error messages, and loading/empty states. Add browser tests for critical workflows when supported.

## Required outputs
Maintain UI conventions in `docs/FRONTEND_GUIDE.md` and document reusable components and design tokens.

## Guardrails
Do not display controls the current user cannot use as though they are active. Hiding a control is not a substitute for backend authorization. Do not hardcode business records in production views.
