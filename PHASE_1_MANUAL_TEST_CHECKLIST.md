# Phase 1 Manual Accessibility Test Checklist

**Status:** Manual checks have not been performed as part of this repository review. Record the browser, OS, assistive technology version, tester, date, and result for each run. Do not mark a check passed until it has been observed.

## Automated checks (separate from this checklist)

The repository review runs syntax checks, Laravel tests, the Vite production build, and `git diff --check`. `AccessibilityFoundationTest` checks the rendered skip link. Those checks do not establish that keyboard flows, screen-reader output, contrast, zoom, or operating-system accessibility settings work correctly. Record actual command results in the Phase 1 review report.

## Manual checks

Use a staging or local environment with representative archive data. Avoid exposing sensitive archive data during screen sharing or spoken-output recordings.

### 1. Keyboard-only navigation

1. Open the public landing page and reload it. Do not use a mouse.
2. Press `Tab` once. Confirm the visible “Lewati ke konten utama” link appears before the page navigation.
3. Press `Enter`. Confirm focus moves to the main content landmark and the next `Tab` continues from there.
4. Continue with `Tab` and `Shift+Tab` through the header, navigation, forms, tables, pagination, and footer. Confirm focus is visible, follows a logical order, and is never hidden behind sticky content.
5. On an authenticated page, tab to the mobile menu control at a narrow viewport, open it, and confirm focus enters the menu. Press `Escape`; confirm the menu closes and focus returns to its opener. Repeat using its close control and a navigation link.
6. Open a dialog and verify keyboard behavior using the steps in “Modal focus behavior.”
7. Reach row actions and pagination without a pointer. Confirm every action has an understandable visible or announced name and that no keyboard trap exists.

**Result:** ______  **Notes:** ___________________________________________

### 2. NVDA (Windows)

1. Start NVDA and use a supported browser used by the deployment team. Open the landing page, then an authenticated archive list.
2. Use `NVDA+Space` as needed to switch browse/focus modes. Use landmark navigation (for example, `D`) and heading navigation (`H`) to inspect the page structure.
3. Confirm the skip link, main landmark, and named primary navigation are announced. On a current page, confirm the page link is identified as current.
4. Inspect a data table with table navigation. Confirm its caption is announced and column/row headers are associated with cell values.
5. Open a dialog and verify its name, description, focus entry, Escape dismissal, and focus return. Check that background content is not available while the native modal dialog is open.
6. Submit an invalid archive form. Confirm the first invalid field receives focus and its label, invalid state, and error are announced. Correct the field and confirm the error clears.
7. Trigger an available loading/status update. Confirm it is announced once and does not cause disruptive repeated speech.

**NVDA version/browser:** __________________  **Result:** ______  **Notes:** __________________

### 3. Windows Narrator

1. Start Narrator with `Windows+Ctrl+Enter`; open the same public and authenticated workflows in the supported browser.
2. Use Narrator navigation and scan mode to inspect landmarks, headings, navigation, current page state, and table structure.
3. Repeat the dialog, dropdown, and invalid-form steps below. Confirm names, states, error messages, focus entry, and return are conveyed.
4. Confirm loading and empty-state updates are announced without moving focus unexpectedly.

**Windows/browser:** __________________  **Result:** ______  **Notes:** __________________

### 4. Modal focus behavior

1. With the keyboard, activate each representative modal opener (archive create/edit, confirmation, and QR/label dialog where available).
2. Confirm focus moves into the dialog, preferably to its heading or first meaningful control. Confirm a screen reader announces a useful dialog name and any description.
3. Press `Tab` and `Shift+Tab` through all dialog controls. Confirm focus remains in the modal while it is open.
4. Press `Escape`. When the dialog is closeable, confirm it closes and focus returns to the exact opener. Repeat using the close button.
5. For non-closeable dialogs, confirm Escape does not silently discard the operation. Confirm background controls cannot be reached while the dialog is open.

**Result:** ______  **Dialogs checked:** __________________  **Notes:** __________________

### 5. Dropdown keyboard behavior

1. Tab to a representative action dropdown and confirm its trigger has a visible focus indicator.
2. Press `Enter` and repeat with `Space`. Confirm the menu opens, `aria-expanded` changes to true, and focus moves to its first available item.
3. Use `ArrowDown` and `ArrowUp` to move between items. Confirm movement wraps at either end.
4. Press `Home` and `End`; confirm focus moves to the first and last menu items.
5. Press `Escape`; confirm the menu closes and focus returns to the trigger. Open it again and use `Tab` to leave; confirm it closes without trapping focus.
6. Repeat near the bottom and edges of the viewport to confirm the menu remains visible and usable.

**Result:** ______  **Dropdowns checked:** __________________  **Notes:** __________________

### 6. Form error announcements

1. Open the archive create/edit form. Leave required fields empty and submit using the keyboard.
2. Confirm submission is not silently ignored; focus moves to the first invalid field.
3. Confirm each invalid control exposes an invalid state and references its visible error text. Verify the assistive technology announces the field label and relevant error.
4. Correct one field and submit again. Confirm its error clears and remaining errors remain associated with their fields.
5. Repeat on the login form and another form that receives server-side validation errors.

**Result:** ______  **Forms checked:** __________________  **Notes:** __________________

### 7. Contrast and non-color cues

1. Inspect normal text, large text, links, buttons, focus indicators, form errors, status badges, and disabled states using a contrast analyzer against their actual backgrounds.
2. Check text contrast against WCAG 2.2 AA targets: 4.5:1 for normal text and 3:1 for large text. Check meaningful non-text controls and focus indicators against the applicable 3:1 target.
3. Confirm status, error, selection, and current-page information is communicated by text or another cue in addition to color.
4. Record failing color pairs and the exact page/component; do not infer a pass from visual appearance alone.

**Tool/version:** __________________  **Result:** ______  **Failing pairs/notes:** __________________

### 8. Windows forced colors / contrast themes

1. In Windows Settings, open **Accessibility → Contrast themes**, select a theme, and apply it. Use a supported browser.
2. Reload the app and inspect the skip link, navigation, buttons, form controls, dialogs, tables, status text, and focus indicators.
3. Tab through each workflow. Confirm focus remains visible and controls/boundaries remain distinguishable.
4. Confirm no text or essential icon disappears, and all actions remain operable. Restore the original Windows theme after testing.

**Theme/browser:** __________________  **Result:** ______  **Notes:** __________________

### 9. Browser zoom at 200%

1. Set browser zoom to 200% using browser controls or `Ctrl++`.
2. Test public navigation, authentication, archive list/detail, forms, dialogs, and pagination at a typical desktop window size.
3. Confirm text and controls remain readable, focus is not obscured, and content/functionality is not lost. Record any horizontal scrolling and whether it is limited to data tables that require two-dimensional layout.

**Browser/window size:** __________________  **Result:** ______  **Notes:** __________________

### 10. Responsive reflow

1. Use browser developer tools or a narrow device viewport. Test at 320 CSS pixels wide and at a common phone width.
2. Check public and authenticated navigation, archive list, detail, forms, dropdowns, and dialogs.
3. Confirm content reflows without page-level horizontal scrolling, clipping, overlap, or inaccessible controls. Where a data table needs horizontal scrolling, confirm the table remains identifiable and can be scrolled without hiding surrounding controls.
4. Test portrait and landscape orientations when available.

**Viewport/browser:** __________________  **Result:** ______  **Notes:** __________________

### 11. Reduced motion

1. Enable the operating system’s reduced-motion preference.
2. Reload the app and trigger navigation, menu, dialog, skeleton/loading, and other animated UI states.
3. Confirm non-essential motion is removed or reduced, no content is lost, and state changes remain clear and usable.
4. Disable the preference and confirm the normal presentation still works.

**OS/browser:** __________________  **Result:** ______  **Notes:** __________________

## Completion record

**Tester:** __________________  **Date:** __________________  **Build/commit:** __________________

**Outstanding issues:**

- ______________________________________________________________________
- ______________________________________________________________________
