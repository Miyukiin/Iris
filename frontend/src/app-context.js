import { createContext, useContext } from 'react'

/** Things every page may need: the logged-in user and the message at the bottom. */
export const AppContext = createContext(null)
export const useApp = () => useContext(AppContext)
