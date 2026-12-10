function application(id, title, collapsedByDefault = false) {
  return {
    id,
    type: 'embedded-application',
    config: { title, url: '', frameStatus: 'empty' },
    collapsedByDefault,
  }
}

function sampleWorkspace() {
  return {
    revision: 0,
    settings: { title: 'Mein persönliches Dashboard', locale: 'de' },
    tabs: [
      {
        id: 'home',
        title: 'Startseite',
        brix: [{
          id: 'project-links',
          type: 'link-collection',
          config: {
            title: 'WomBrix-Links',
            links: [{ title: 'WomBrix Core auf GitHub', url: 'https://github.com/wombrix/core', icon: 'icon:link' }],
          },
        }],
      },
      { id: 'second', title: 'Zweiter Tab', brix: [] },
      {
        id: 'team-neusta',
        title: 'Team Neusta',
        columns: 3,
        brix: [
          application('local', 'Team Neusta lokal', true),
          application('ctest', 'Team Neusta CTest', true),
          application('prod', 'Team Neusta PROD', true),
          application('app-local', 'Anwendung'),
          application('app-ctest', 'Anwendung'),
        ],
      },
    ],
  }
}

export function previewRequest() {
  let document = sampleWorkspace()
  return async (url, options) => {
    if (url !== '/api/workspace') return new Response(null, { status: 501 })
    if (options?.method === 'PUT') {
      document = JSON.parse(options.body)
      document.revision += 1
      for (const tab of document.tabs) {
        for (const brix of tab.brix) {
          if (brix.type === 'embedded-application') {
            brix.config.frameStatus = brix.config.url ? 'blocked' : 'empty'
          }
        }
      }
    }
    return Response.json(document)
  }
}
