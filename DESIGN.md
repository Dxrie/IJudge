# Design System & UI Architecture Specification (`design.md`)

**Target Application:** Custom Competitive Programming & Online Judge Platform (DOMjudge Architecture, LeetCode UX/Aesthetic)  
**Primary Brand Accent:** Signal Orange (`#FF6B00` / `#F97316`)  
**Aesthetic Direction:** High-Precision Developer Tooling — Tactile, High-Density, Utilitarian-Modern.  

---

## 1. Anti-Slop Mandate (Strict Prohibitions)

To prevent generic, "AI-generated" SaaS aesthetics, **OpenCode MUST strictly avoid the following patterns:**

1. **NO Purple/Blue/Pink Gradients:** Zero `bg-gradient-to-r from-indigo-500 via-purple-500 to-pink-500`. Never use mesh gradients, aurora blurs, or glowing background blobs behind cards.
2. **NO Gratuitous Glassmorphism:** Do not use `backdrop-blur-md` with semi-transparent white/black backgrounds over noisy layers. Surfaces must be solid, crisp, and separated by 1px structural borders (`1px solid`), not hazy shadows.
3. **NO Oversized Border Radii:** Avoid `rounded-2xl` or `rounded-3xl` on functional containers. Stick to tight, engineered radii: `4px` (`rounded`) for buttons/badges/inputs, and `6px` to `8px` (`rounded-md` / `rounded-lg`) for panels and modals.
4. **NO Bouncy Micro-Animations:** No floating icons, pulsing CTA buttons, or spring-physics bounce transitions. Transitions must be snappy (`100ms–150ms cubic-bezier(0.2, 0, 0, 1)`), feeling like a native desktop IDE (e.g., Linear, Raycast, Zed).
5. **NO Marketing Hero Fluff on App Views:** Logged-in or contest views must immediately drop the user into the workspace/problem list. No "Welcome to the future of coding!" banners or stock 3D illustrations.
6. **NO Heavy Drop Shadows:** Elevation is communicated through surface luminance shifts (stepping up from `#0A0A0B` $\rightarrow$ `#121214` $\rightarrow$ `#1A1A1E`) and hairline borders, not `shadow-2xl`.

---

## 2. Color System & Tokens

The interface defaults to a **True Neutral Dark Mode** (optimized for long coding sessions, eliminating blue-light fatigue and highlighting syntax/verdicts) with a crisp **Light Mode** counterpart.

### Dark Mode (Default Workspace)
* **Canvas / Base Background:** `#0A0A0B` (Deep Obsidian — main viewport backdrop)
* **Surface 1 (Panels / Editor / Cards):** `#121214` (Primary container background)
* **Surface 2 (Headers / Toolbars / Hover):** `#1A1A1E` (Elevated interactive rows, tab bars)
* **Surface 3 (Active Selection / Inputs):** `#242429` (Code inputs, active tabs)
* **Border Subtle:** `#222226` (1px structural dividers between panes)
* **Border Strong:** `#323238` (Input borders, focus rings, split-pane handles)

### Primary Brand Accent (Signal Orange)
* **Primary Default:** `#FF6B00` (Primary CTAs, "Submit" button, active tab indicator)
* **Primary Hover:** `#FF8533`
* **Primary Active/Pressed:** `#E05E00`
* **Primary Muted / Tint:** `rgba(255, 107, 0, 0.12)` (Selected row highlight, active badge background)
* **Primary Border Tint:** `rgba(255, 107, 0, 0.35)`

### Typography Colors
* **Text Primary:** `#F4F4F5` (Problem titles, active code, primary metrics)
* **Text Secondary:** `#A1A1AA` (Descriptions, table metadata, inactive tabs)
* **Text Muted:** `#71717A` (Timestamps, line numbers, disabled states)

### Competitive Programming Verdict Semantics (High-Contrast, Unmistakable)
* **Accepted (`AC`):** Text `#22C55E` | Bg `rgba(34, 197, 94, 0.12)` | Border `rgba(34, 197, 94, 0.3)`
* **Wrong Answer (`WA`):** Text `#EF4444` | Bg `rgba(239, 68, 68, 0.12)` | Border `rgba(239, 68, 68, 0.3)`
* **Time Limit Exceeded (`TLE`):** Text `#F59E0B` | Bg `rgba(245, 158, 11, 0.12)` | Border `rgba(245, 158, 11, 0.3)`
* **Memory Limit Exceeded (`MLE`):** Text `#F97316` | Bg `rgba(249, 115, 22, 0.12)` | Border `rgba(249, 115, 22, 0.3)`
* **Runtime Error (`RTE`):** Text `#EC4899` | Bg `rgba(236, 72, 153, 0.12)` | Border `rgba(236, 72, 153, 0.3)`
* **Compile Error (`CE`):** Text `#A1A1AA` | Bg `rgba(161, 161, 170, 0.12)` | Border `rgba(161, 161, 170, 0.3)`
* **Judging / Pending:** Text `#FF6B00` | Pulsing minimal dot indicator (no giant spinners)

### Problem Difficulty Badges (LeetCode-Inspired, Refined)
* **Easy:** `#00B8A3` (Teal-Green)
* **Medium:** `#FFA116` (Amber-Orange)
* **Hard:** `#FF375F` (Crimson-Rose)

---

## 3. Typography & Hierarchy

Use a strict dual-font pairing: a clean geometric/grotesque sans-serif for UI chrome and a ligature-ready monospace font for code, constraints, and tabular telemetry.

* **UI Sans-Serif:** `Inter` or `Geist Sans` (`-apple-system, BlinkMacSystemFont, sans-serif`)
* **Code & Telemetry Monospace:** `JetBrains Mono` or `Geist Mono` (`monospace`)

### Type Scale & Rules
* **Tabular Figures (`font-variant-numeric: tabular-nums`):** MANDATORY on all scoreboard ranks, solve counts, penalty times, execution times (`142 ms`), and memory usage (`34.2 MB`) so columns align vertically with zero jitter.
* **Problem Statement Headings:** `1.25rem` (`20px`), `font-weight: 600`, tracking `-0.02em`.
* **Problem Body Text:** `0.9375rem` (`15px`), `line-height: 1.65`, max measure `68ch` inside the left pane for optimal reading comfort.
* **Inline Constraints & Variables:** Styled in monospace (`0.85em`), `#F4F4F5` text on `#1A1A1E` background with `1px solid #2A2A30` border and `3px` horizontal padding (e.g., `1 <= N <= 10^5`).
* **Table Headers & Micro-Labels:** `0.75rem` (`12px`), `font-weight: 500`, uppercase or sentence-case with `#71717A` color.

---

## 4. Layout & Spatial Architecture

### A. Global Navigation Bar (`48px` fixed height)
* **Ultra-compact single row** (`border-bottom: 1px solid #222226`, bg `#0A0A0B`).
* **Left:** Custom geometric brand mark (sharp orange bracket/anvil icon) + Contest Selector Dropdown + Top-level links (`Problems`, `Submissions`, `Scoreboard`, `Clarifications`).
* **Center (During Active Contest):** Live Contest Countdown Timer in `JetBrains Mono` (`02:41:19`), subtly accented when under 15 minutes remaining.
* **Right:** Quick Problem Drawer Trigger (`⌘K` / Problem List slide-over), Theme Toggle, and User Profile / Team Badge.

### B. The Problem Workspace (LeetCode Split-Pane Paradigm)
* **100vh Locked Viewport:** No outer page scrollbars; each pane scrolls independently.
* **Resizable Split Panes:** Draggable `4px` gutter handles (`hover:bg-[#FF6B00]`) separating:
  1. **Left Pane (45% width):** Tabbed container (`Description` | `Editorial` | `Submissions` | `Clarifications`).
     * Clean header showing Problem Code (`A`, `B`, `C`), Title, Time Limit (`1.0s`), and Memory Limit (`256 MB`) as crisp monospace pills.
     * Sample Input/Output blocks with one-click **Copy** buttons and side-by-side or stacked diff-friendly formatting.
  2. **Right Pane — Top (65% height):** Code Editor (Monaco Editor instance).
     * Editor Header Bar: Language Selector (`C++20 (GCC 13)`, `Python 3.12`, `Rust 1.78`, `Java 21`), Font Size toggle, Reset Code icon, and Vim/Emacs mode toggle.
  3. **Right Pane — Bottom (35% height):** Console / Testcase & Verdict Drawer.
     * Tabs: `Testcase` (custom stdin editor with sample tabs `Case 1`, `Case 2`, `+`) and `Test Result` (shows execution time, memory, stdout, stderr, and expected output diff).
* **Sticky Action Footer (Bottom of Right Pane, `48px` height):**
  * Left: `Console` collapse/expand toggle.
  * Right: **Run Sample** (Secondary button: `#1A1A1E` bg, `#323238` border, `#F4F4F5` text) and **Submit** (Primary button: `#FF6B00` bg, `#0A0A0B` or `#FFFFFF` bold text, `4px` radius).

### C. DOMjudge Scoreboard & Problemset Views
* **High-Density Data Tables:** Row height `40px–44px`. Subtle zebra striping or `1px solid #1C1C20` row dividers.
* **DOMjudge Matrix Scoreboard:**
  * Sticky Rank, Team/User Name, Solved Count, and Total Penalty columns on the left.
  * Problem columns (`A`, `B`, `C`, ...) showing compact status cells:
    * First-to-solve (First Blood): Deep emerald/gold border accent.
    * Solved: Solid muted green cell (`rgba(34, 197, 94, 0.16)`) with solve time in minutes and attempt count (e.g., `42` / `2 tries`).
    * Attempted (Failed): Muted red cell (`rgba(239, 68, 68, 0.14)`) with `-2`.
    * Untouched: Clean dark cell.

---

## 5. Component Styling Rules

### Buttons
* **Primary CTA (`Submit`):** `background: #FF6B00`, `color: #FFFFFF`, `font-weight: 600`, `font-size: 13px`, `padding: 6px 14px`, `border-radius: 4px`. Hover: `#FF8533`. No shadow.
* **Secondary Action (`Run`):** `background: #1A1A1E`, `border: 1px solid #323238`, `color: #E4E4E7`, `font-weight: 500`, `font-size: 13px`, `padding: 6px 14px`, `border-radius: 4px`. Hover: `border-color: #52525B`, `background: #222227`.
* **Ghost / Icon Button:** `color: #A1A1AA`, `padding: 6px`, `border-radius: 4px`. Hover: `color: #F4F4F5`, `background: #1A1A1E`.

### Cards & Panels
* `background: #121214`
* `border: 1px solid #222226`
* `border-radius: 6px`
* Header bars inside panels use `background: #161619` with `border-bottom: 1px solid #222226` and `36px` height.

### Inputs & Selects
* `background: #0E0E10`
* `border: 1px solid #2A2A30`
* `border-radius: 4px`
* **Focus State:** `border-color: #FF6B00`, `outline: none`, `box-shadow: 0 0 0 2px rgba(255, 107, 0, 0.2)`.

---

## 6. Interactive & UX Polish Details

1. **Keyboard-First Workflow:**
   * `Ctrl + '` or `Cmd + '` $\rightarrow$ Run Sample Testcases.
   * `Ctrl + Enter` or `Cmd + Enter` $\rightarrow$ Submit Solution.
   * `Ctrl + K` or `Cmd + K` $\rightarrow$ Quick-jump modal to switch problems (`A`–`Z`) or navigate routes.
2. **Optimistic Submission Feedback:**
   * Clicking **Submit** immediately switches the left pane to the `Submissions` tab (or opens the live verdict banner) showing real-time judging state transitions (`Queued` $\rightarrow$ `Compiling` $\rightarrow$ `Running on test 14/50` $\rightarrow$ `Accepted`).
3. **Custom Scrollbars:**
   * Thin (`6px`), unobtrusive scrollbars (`track: transparent`, `thumb: #2A2A30`, `thumb:hover: #3F3F46`) so split panes never look cluttered with OS default scrollbars.