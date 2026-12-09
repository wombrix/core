export const defaultWorkspaceTheme = Object.freeze({
  background: '#ffffff',
  tileBackground: '#ffffff',
  tileText: '#202124',
})

export function themeStyles(theme = {}) {
  const values = { ...defaultWorkspaceTheme, ...theme }
  return {
    '--workspace-background': values.background,
    '--brix-background': values.tileBackground,
    '--brix-text': values.tileText,
  }
}
