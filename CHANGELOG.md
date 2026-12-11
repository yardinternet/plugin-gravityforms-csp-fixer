# Changelog

## 0.2.0 - Dec 11, 2026

- Chore: declare Gravity Forms in the `Requires Plugins` plugin header

## 0.1.5 - Dec 10, 2026

- Fix: only convert real inline event handler and style attributes in Gravity Forms HTML, parsed with the HTML API, so kses-safe text can no longer become an inline script
- Fix: escape class and tag names in the selectors that `moveInlineStyles` writes to the inline stylesheet, so `</style>` can't break out

## 0.1.4 - Nov 5, 2026

- Fix: restore column widths by mirroring core flex-basis selectors
- Fix: build css to its own output dir so the js build can't remove it
- Chore: add composer.lock diff GitHub workflow

## 0.1.3 - Feb 18, 2026

- Fix: remove `!important` from block inline styles

## 0.1.2 - Feb 2, 2026

- Fix: append script tags within the `<form>` element so AJAX refreshes the HTML with the new scripts
- Chore: composer update and remove repo config

## 0.1.1 - Dec 12, 2025

- Fix: use document event delegation rather than querySelector for handler sharing
- Chore: add LICENSE and CODEOWNERS
- Chore: bump symfony/process from 5.4.28 to 5.4.47

## 0.1.0

- Chore: update moxie to latest wp variant
- Chore: update ua-parser dep inside moxie to latest v1

## 0.0.10

- Feat: add vite and refactor javascript into different snippets
- Feat: add GFCalc calculations monkey patch
- Refactor: move replacements javascript to /public/js folder

## 0.0.9

- Feat: allow mulit file uploads again

## 0.0.8

- Fix: hide Gravity Forms steps

## 0.0.7

- Feat: add inline style as data attribute

## 0.0.6

- Feat: exclude blocks from css-rules

## 0.0.5

- Feat: catch all inline block styling
- Feat: disable multi file upload option

## 0.0.4 - Aug 15, 2024

- Fix: fix race condition in JS
- Fix: use native wp function to build script tag

## 0.0.3 - Jul 23, 2024

- Fix: Catch all inline event handlers
- Fix: Catch upload delete button handlers

## 0.0.2 - Aug 30, 2023

- Chore: change the plugin name.

## 0.0.1 - Aug 30, 2023

- Init: plugin.
