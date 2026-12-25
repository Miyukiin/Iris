import { Component } from 'react'
import { createRoot } from 'react-dom/client'
import { BrowserRouter } from 'react-router'
import '@fontsource-variable/atkinson-hyperlegible-next'
import './styles.css'
import App from './App.jsx'

/** If a page crashes, show a message instead of a blank screen. */
class CrashGuard extends Component {
  state = { crashed: false }

  static getDerivedStateFromError() {
    return { crashed: true }
  }

  render() {
    if (!this.state.crashed) return this.props.children
    return (
      <main className="narrow">
        <h1>Something broke on this page</h1>
        <p>Your saved records are not affected. <a href="/">Reload Iris</a></p>
      </main>
    )
  }
}

createRoot(document.getElementById('root')).render(
  <CrashGuard>
    <BrowserRouter>
      <App />
    </BrowserRouter>
  </CrashGuard>,
)
