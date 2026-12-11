export const workspaceDesigns = {
  compact: {
    label: 'design.compact',
    theme: { background: '#f5f7fb', tileBackground: '#ffffff', tileText: '#182433' },
  },
  wombrix: {
    label: 'design.wombrix',
    theme: { background: '#f5f1e9', tileBackground: '#fffcf6', tileText: '#173a39' },
  },
}

export function resolveDesign(id) {
  return Object.hasOwn(workspaceDesigns, id) ? id : 'wombrix'
}
