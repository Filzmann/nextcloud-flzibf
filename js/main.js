// flzibf Haupt-Bundle: guarded globals, die ibf.js mitnutzt (Fallback in ibf.js).
(function () {
    'use strict'
    // Z23: Deutsches Datumsformat tt.mm.jjjj als guarded global.
    globalThis.flzBqFormatDateDe = globalThis.flzBqFormatDateDe || ((iso) => {
        const m = /^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2}))?/.exec(String(iso || ''))
        if (!m) return String(iso || '')
        return `${m[3]}.${m[2]}.${m[1]}` + (m[4] ? ` ${m[4]}:${m[5]}` : '')
    })
})()
