---
name: "Relay"
description: "A crisp, calm, engineering-first project management design system built around deep teal focus, clear role ownership, and soft modern tonal layering."
---

## Overview

Relay is a collaborative project management workspace built for software teams (Admin, Project Manager, Product Owner, Developer, QA). It prioritizes flow visibility, WIP discipline, and clean handoffs over decorative clutter. The aesthetic blends **Corporate / Modern** clarity with **Soft Modern** tonal container layering—using borderless surface steps, pill-shaped status badges, and high-contrast monospace ticket keys so dense sprint boards and backlogs remain calm and scannable.

## Colors

Relay uses a **Deep Teal** primary (`#005C55` / `#0F766E`) to anchor navigation and primary actions, paired with a **Crimson** accent (`#DC2626`) reserved strictly for S1 critical bugs, over-WIP alerts, and blocked items. Surfaces step outward through cool, subtle mint-slate neutrals (`#F7FAF8` → `#F1F4F3` → `#EBEFED`) with pure white (`#FFFFFF`) elevated cards.

- **Primary:** Anchors active navigation, primary CTAs ("Start Sprint", "New Project"), and active sprint progress.
- **Secondary:** Supports neutral-teal filter chips, role badges, and secondary actions.
- **Tertiary:** Highlights warm amber-terracotta states such as S2 bug flags and medium-risk indicators.
- **Semantic Status:** `success` (`#15803D`) for completed items and passing sprint readiness checks; `warning` (`#B45309`) for approaching capacity or unassigned warnings; `error` (`#BA1A1A`) and `critical-bug` (`#DC2626`) for S1 bugs, blocked cards, and exceeded WIP limits.

```yaml
colors:
  critical-bug: "#DC2626"
  success: "#15803D"
  on-success: "#FFFFFF"
  success-container: "#DCFCE7"
  on-success-container: "#14532D"
  warning: "#B45309"
  on-warning: "#FFFFFF"
  warning-container: "#FEF3C7"
  on-warning-container: "#78350F"
  light:
    primary: "#005C55"
    on-primary: "#FFFFFF"
    primary-container: "#0F766E"
    on-primary-container: "#A3FAEF"
    secondary: "#466460"
    on-secondary: "#FFFFFF"
    secondary-container: "#C5E6E1"
    on-secondary-container: "#173532"
    tertiary: "#7F4025"
    on-tertiary: "#FFFFFF"
    tertiary-container: "#FFDBCE"
    on-tertiary-container: "#552007"
    error: "#BA1A1A"
    on-error: "#FFFFFF"
    error-container: "#FFDAD6"
    on-error-container: "#93000A"
    background: "#F7FAF8"
    on-background: "#181C1C"
    surface: "#F7FAF8"
    surface-dim: "#D7DBD9"
    surface-bright: "#F7FAF8"
    surface-container-lowest: "#FFFFFF"
    surface-container-low: "#F1F4F3"
    surface-container: "#EBEFED"
    surface-container-high: "#E5E9E7"
    surface-container-highest: "#E0E3E1"
    on-surface: "#181C1C"
    surface-variant: "#D9E5E2"
    on-surface-variant: "#3E4947"
    outline: "#6E7977"
    outline-variant: "#BDC9C6"
    inverse-surface: "#2D3130"
    inverse-on-surface: "#EEF1F0"
    inverse-primary: "#80D5CB"
  dark:
    primary: "#80D5CB"
    on-primary: "#003733"
    primary-container: "#0F766E"
    on-primary-container: "#A3FAEF"
    secondary: "#ACCDC8"
    on-secondary: "#173532"
    secondary-container: "#304E4B"
    on-secondary-container: "#C8E9E4"
    tertiary: "#FFB598"
    on-tertiary: "#552007"
    tertiary-container: "#9C573A"
    on-tertiary-container: "#FFE5DB"
    error: "#FFB4AB"
    on-error: "#690005"
    error-container: "#93000A"
    on-error-container: "#FFDAD6"
    background: "#101414"
    on-background: "#E0E3E1"
    surface: "#101414"
    surface-dim: "#101414"
    surface-bright: "#363A39"
    surface-container-lowest: "#0B0F0E"
    surface-container-low: "#181C1C"
    surface-container: "#1C2020"
    surface-container-high: "#262B2A"
    surface-container-highest: "#313635"
    on-surface: "#E0E3E1"
    surface-variant: "#3E4947"
    on-surface-variant: "#BDC9C6"
    outline: "#889391"
    outline-variant: "#3E4947"
    inverse-surface: "#E0E3E1"
    inverse-on-surface: "#2D3130"
    inverse-primary: "#006A63"
```

## Typography

Relay pairs **Outfit** for crisp geometric headings, **Work Sans** for legible UI and body copy, and **Fira Code** for ticket keys (`TMP-14`), WIP counters (`4 / 3`), story points, and working-day ages. All numeric metrics and dates use `tabular-nums`.

```yaml
typography:
  display-lg:
    fontFamily: "Outfit"
    fontSize: 36px
    fontWeight: 700
    lineHeight: 42px
    letterSpacing: -0.5px
  display-lg-mobile:
    fontFamily: "Outfit"
    fontSize: 28px
    fontWeight: 700
    lineHeight: 34px
    letterSpacing: -0.25px
  headline-lg:
    fontFamily: "Outfit"
    fontSize: 24px
    fontWeight: 600
    lineHeight: 30px
    letterSpacing: -0.25px
  headline-md:
    fontFamily: "Outfit"
    fontSize: 18px
    fontWeight: 600
    lineHeight: 24px
    letterSpacing: -0.1px
  title-sm:
    fontFamily: "Outfit"
    fontSize: 15px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: 0px
  body-lg:
    fontFamily: "Work Sans"
    fontSize: 15px
    fontWeight: 400
    lineHeight: 22px
    letterSpacing: 0px
  body-md:
    fontFamily: "Work Sans"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: 0px
  body-sm:
    fontFamily: "Work Sans"
    fontSize: 12px
    fontWeight: 400
    lineHeight: 16px
    letterSpacing: 0px
  label-lg:
    fontFamily: "Work Sans"
    fontSize: 14px
    fontWeight: 500
    lineHeight: 20px
    letterSpacing: 0px
  label-md:
    fontFamily: "Work Sans"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0.1px
  label-sm:
    fontFamily: "Work Sans"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 14px
    letterSpacing: 0.2px
  mono-md:
    fontFamily: "Fira Code"
    fontSize: 13px
    fontWeight: 500
    lineHeight: 18px
    letterSpacing: 0px
  mono-sm:
    fontFamily: "Fira Code"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0px
```

## Layout & Spacing

Relay uses a **Fixed Left Rail + Fluid Workspace** shell on desktop (`1280px+`): a `224px` persistent sidebar for project navigation (`Board`, `Backlog`, `Sprints`, `Bug Triage`, `Projects & Rules`), a `56px` context top bar with project switcher and role badge, and a fluid main canvas. Spacing strictly follows a `4px` base unit (`8px`, `12px`, `16px`, `24px`, `32px`). On smaller viewports, the left rail collapses behind a menu toggle and multi-column boards stack into single-column scrollable lists.

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 12px
  gutter-lg: 16px
  gutter-xl: 24px
  section: 32px
  page-margin: 24px
```

## Elevation & Depth

Relay uses **Tonal Layering** as its primary depth model. Board columns and grouped panels sit on `surface-container-low` (`#F1F4F3`) or `surface-container` (`#EBEFED`) without heavy outer borders, while interactive cards sit on `surface-container-lowest` (`#FFFFFF`) with a hairline `outline-variant` stroke only on hover or focus. Modals and popovers use a subtle ambient shadow (`0 8px 24px -4px rgba(24, 28, 28, 0.08)`).

## Shapes

Relay follows a **Soft Modern** shape language: `12px` (`md`) for work item cards and board columns, `8px` (`DEFAULT`) for buttons and form inputs, `16px` (`lg`) for modals and summary panels, and `9999px` (`full`) for status pills, WIP counters, and user avatars.

```yaml
rounded:
  sm: 4px
  DEFAULT: 8px
  md: 12px
  lg: 16px
  xl: 24px
  full: 9999px
```

## Motion & Micro-interaction

Motion in Relay is crisp and purposeful. Interactive state changes (hovering a card, toggling a filter chip) respond in `100ms`. Drag-and-drop column highlights and checklist drawers settle in `200ms` with a decelerating curve. Nothing loops or bounces.

```yaml
motion:
  state-change:
    duration: 100ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 200ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  surface-exit:
    duration: 150ms
    delay: 0ms
    timingFunction: cubic-bezier(0.3, 0, 1, 1)
```

## Voice & Content Strategy

- **Tone of voice:** Direct, collaborative, and transparent about rules. Explain *why* a rule triggered (e.g., `"Suggested Formal: external customer selected"`) rather than showing opaque codes.
- **Capitalisation:** Sentence case for headings, form labels, and table headers; title case only for proper nouns and role names (`Product Owner`, `Project Manager`).
- **Terminology:** Use `Work Item` (or `Epic`, `Story`, `Task`, `Bug`), `WIP Limit`, `Working Days`, `Sprint`, and `Profile` (`Lite`, `Standard`, `Formal`) consistently.
- **Button and action labels:** Verb-first outcomes (`Create Project`, `Start Sprint`, `Log Bug Report`, `Complete Sprint`), never `Submit` or `OK`.
- **Empty & warning states:** State what is missing and the exact next step (`"No active sprint. Plan items in Backlog to start."`).
- **Numbers & dates:** Always use `tabular-nums` for story points, WIP ratios (`4 / 3`), working-day ages (`5d`), and dates (`Dec 26, 2026`).

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Badge** → `@components/badge.html` — `badge-numeric`, `badge-dot`
- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Table** → `@components/table.html` — `table-standard`, `table-interactive`, `table-selectable`
