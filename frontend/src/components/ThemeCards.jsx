import { THEMES } from '../theme.js'

/** Light, dark or system: one card each, with a small picture of Iris. */
export default function ThemeCards({ value, onChange }) {
  return (
    <div className="theme-cards" role="group" aria-label="Appearance">
      {Object.entries(THEMES).map(([key, text]) => (
        <button key={key} type="button" aria-pressed={value === key} onClick={() => onChange(key)}>
          {text}
          <svg viewBox="0 0 160 100" aria-hidden="true">
            <MiniPage dark={key === 'dark'} />
            {/* System: the right half of the dark page, laid over the light one. */}
            {key === 'system' && (
              <svg x="80" width="80" height="100" viewBox="80 0 80 100"><MiniPage dark /></svg>
            )}
          </svg>
        </button>
      ))}
    </div>
  )
}

/** Fixed colours, copied from styles.css: a picture must not change with the theme it shows. */
function MiniPage({ dark }) {
  const [bg, ink, soft, panel] = dark
    ? ['#14121f', '#edebf7', '#aaa5c4', '#332f4a']
    : ['#ffffff', '#1d1838', '#5a5475', '#dcd8ec']
  return (
    <>
      <rect width="160" height="100" fill={bg} />
      <rect width="160" height="18" fill="#3b2f8c" />
      <circle cx="13" cy="9" r="4" fill="#ffcf33" />
      <rect x="116" y="7" width="34" height="4" rx="2" fill="#fff" />
      <rect x="12" y="29" width="92" height="8" rx="4" fill={ink} />
      <rect x="12" y="43" width="124" height="4" rx="2" fill={soft} />
      <rect x="12" y="56" width="64" height="32" rx="5" fill={panel} />
      <rect x="84" y="56" width="64" height="32" rx="5" fill={panel} />
    </>
  )
}
