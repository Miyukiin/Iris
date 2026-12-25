/** Light or dark. The choice belongs to this browser, not to the account. */
const KEY = 'iris-theme' // public/theme-first-paint.js reads it too

export const THEMES = { light: 'Light', dark: 'Dark', system: 'System' }

/** What is on the page now. Without data-theme, styles.css follows the system. */
export const currentTheme = () => document.documentElement.dataset.theme ?? 'system'

export function setTheme(theme) {
  if (theme === 'system') delete document.documentElement.dataset.theme
  else document.documentElement.dataset.theme = theme
  try {
    if (theme === 'system') localStorage.removeItem(KEY)
    else localStorage.setItem(KEY, theme)
  } catch {
    // The browser blocks storage: the choice lasts until the page is reloaded.
  }
}
