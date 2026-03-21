## 2026-03-21 - Google Fonts Subsetting for Icon Fonts
**Learning:** For projects using large icon fonts like Material Symbols (which can be >1MB), the Google Fonts API `text` parameter allows for aggressive subsetting. By extracting the specific icon names (which are just text strings in the HTML) and passing them to the `text` parameter, we can reduce the font payload size by over 90% in most cases, significantly improving LCP and reducing bandwidth.
**Action:** Always scan HTML for `material-symbols-outlined` usage and subset the font request to only include the necessary glyphs.
