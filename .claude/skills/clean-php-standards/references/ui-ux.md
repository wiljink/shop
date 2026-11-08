# Uniform UI/UX

Before building UI, open one or two existing screens of the same kind and copy their patterns.

- **Reuse, don't reinvent:** storefront/Livewire pages use Flux UI (`<flux:*>`) and existing Blade components (e.g. `components/product-card`) with Tailwind 4. Admin uses Filament 5 resources split into `Pages/`, `Schemas/`, `Tables/`. Never add a second component library or hand-rolled duplicates. Extract a shared class/component on the second occurrence (`OrderStatusActions`, `DateRangeFilter`).
- **One design language:** use Tailwind theme tokens and the existing spacing, type, radius, and color scale. No ad-hoc hex colors, inline styles, or one-off pixel values. One icon set at consistent sizes. Light and dark variants wherever neighbouring screens have them.
- **Consistent formatting:** money in pesos (`₱`; admin `->money('PHP')`); dates in the same format as neighbouring screens; statuses as colored badges driven by the enum's `HasColor`/`HasLabel`, never hard-coded per view.
- **Consistent wording:** sentence case labels; the same verb for the same action everywhere (Mark as paid, Ship, Cancel); one tone for notifications, empty states, and validation messages. Reuse existing phrases before inventing new ones.
- **Consistent interaction:** destructive or irreversible actions always confirm (or offer undo); primary action in the same place and style; feedback through the same mechanism (Filament `Notification` in admin, flash/Flux toast on the storefront); every action gives feedback; loading, empty, and error states are explicit. Never hide critical actions behind hover only; touch targets at least 44px.
- **Accessibility (non-negotiable):** semantic HTML and roles, labels tied to inputs, keyboard navigation with visible focus, WCAG contrast, reduced-motion support, and never color alone for status (keep the text label).
- **Responsive:** works from phone width up; verify with `composer dev` in light and dark mode and at a narrow width, or say you could not.
