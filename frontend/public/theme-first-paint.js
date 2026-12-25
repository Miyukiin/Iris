// Applies the saved light or dark choice before the page is first drawn. React
// starts too late for that: a dark page would flash white on every load.
// It is a separate file because our security policy forbids inline scripts.
// src/theme.js saves the choice, under the same key.
try {
  const theme = localStorage.getItem('iris-theme')
  if (theme) document.documentElement.dataset.theme = theme
} catch {
  // The browser blocks storage: follow the system.
}
