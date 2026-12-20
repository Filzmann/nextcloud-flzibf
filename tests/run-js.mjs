import assert from 'node:assert/strict'
import { readFile } from 'node:fs/promises'
import { execFileSync } from 'node:child_process'
import { fileURLToPath } from 'node:url'
import path from 'node:path'
import vm from 'node:vm'

// flzibf JS-/Template-Vertragssuite: statische Kontrakte (Template/Partials/CSS/JS/Routen/l10n)
// + Verhaltens-Tests von js/ibf.js gegen einen Mini-DOM (Harness aus der BQ-Suite uebernommen).
const root = path.dirname(path.dirname(fileURLToPath(import.meta.url)))
const read = (rel) => readFile(path.join(root, rel), 'utf8')
const template = [
    await read('templates/index.php'),
    await read('templates/partials/frontend/hero.php'),
    await read('templates/partials/frontend/panel-ibf.php'),
    await read('templates/partials/frontend/admin-access-overlay.php'),
    await read('templates/partials/admin/demo.php'),
].join('\n')
// Das Admin-Access-Overlay wird als shared UI-Element (flz_shared) serverseitig gerendert;
// die Overlay-internen Marker werden am gerenderten Partial geprueft.
const overlayHtml = execFileSync('php', ['-r', 'require $argv[1] . "/vendor/flz-shared/php/vendor/autoload.php"; $l = new class { public function t(string $s): string { return $s; } }; $_["showMissingAdminGrant"] = true; $_["canManageAdminAccess"] = true; ob_start(); require $argv[1] . "/templates/partials/frontend/admin-access-overlay.php"; echo ob_get_clean();', root], { encoding: 'utf8' })
const css = await read('css/style.css')
const ibfScript = await read('js/ibf.js')
const adminAccessScript = await read('js/admin-access.js')
const adminDemoScript = await read('js/admin-demo.js')
const colorSwatchesScript = await read('js/color-swatches.js')
const overlayScript = await read('js/shared/overlay.js')
const mainScript = await read('js/main.js')
const routes = await read('appinfo/routes.php')
const infoXml = await read('appinfo/info.xml')
const l10nDe = JSON.parse(await read('l10n/de.json')).translations
const l10nEn = JSON.parse(await read('l10n/en.json')).translations

/* ---------- A: statische flzibf-Kontrakte ---------- */
// Template: IBF-only-Seite, kein BQ-Tab, orgsuite-Host auf flzibf
assert.match(template, /<main id="flzibf-app" class="bq-app flz-app-shell"/)
assert.match(template, /script\(Application::APP_ID, 'shared\/app-shell'\)/, 'shared/app-shell fehlt in der Vorlage.')
assert.match(template, /script\(Application::APP_ID, 'shared\/app-shell'\);\nscript\(Application::APP_ID, 'shared\/components'\);/, 'shared/components fehlt direkt nach shared/app-shell in der Vorlage.')
assert.match(template, /data-current-app="flzibf"/)
assert.match(template, /use OCA\\Flzibf\\AppInfo\\Application;/)
assert.doesNotMatch(template, /flzbqplanung|FlzBqPlanning|bq-tab-|hasBqAccess/, 'keine BQ-Reste im Template')
assert.match(template, /script\(Application::APP_ID, 'ibf'\)/)
assert.match(template, /script\(Application::APP_ID, 'admin-access'\)/)
assert.match(template, /\$flzDatumDe/)
// IBF-Karte: Formular/Pull/Views/Filter/RTE
assert.match(template, /data-ibf-fortbildung-form[^>]*data-endpoint="\/api\/ibf\/fortbildungen" data-method="POST"/)
assert.match(template, /data-ibf-pull[^>]*data-endpoint="\/api\/ibf\/sync\/pull"/)
assert.match(template, /data-ibf-view="overview"[^>]*aria-pressed="true"/)
assert.match(template, /data-ibf-view="anmeldungen"/)
assert.match(template, /data-ibf-view="form" data-ibf-new/)
assert.match(template, /data-ibf-filter="fortbildung"/)
assert.match(template, /data-ibf-filter="status"/)
assert.match(template, /data-ibf-teilnehmer-rows/)
assert.match(template, /name="kategorie"/)
assert.match(template, /name="farbe"/)
// Admin-Access-Overlay: gespiegelte flz-ibf-IDs im gerenderten Partial; Warn-Trigger (aria-controls) in der Vorlage
assert.match(overlayHtml, /id="flz-ibf-admin-access-overlay"/)
assert.match(overlayHtml, /class="flz-shared-overlay"/)
assert.match(overlayHtml, /id="flz-ibf-full-access-form"/)
assert.match(overlayHtml, /id="flz-ibf-full-access-history"/)
assert.match(template, /aria-controls="flz-ibf-admin-access-overlay"/)
assert.doesNotMatch(template, /flz-bq-/, 'keine flz-bq-Overlay-IDs mehr')
// Routen: page + ibf-sync Webhook/Health + IBF-API + Admin-Access; keine BQ-Routen
for (const needle of ["'name' => 'page#index'", "/api/ibf-sync/webhook", "/api/ibf-sync/health", "'name' => 'ibf#fortbildungen'", "'name' => 'ibf#pullInitial'", "/api/ibf/anmeldungen/{wpAnmeldungId}/status", "'name' => 'temporary_admin_access#status'", "'name' => 'temporary_admin_access#activate'", "'name' => 'temporary_admin_access#revoke'"]) {
    assert.ok(routes.includes(needle), 'Route fehlt: ' + needle)
}
assert.doesNotMatch(routes, /runs|curriculum|proposal|teaching|roleSettings/, 'keine BQ-Routen mehr in flzibf')
assert.match(infoXml, /<id>flzibf<\/id>/)
// JS: App-ID/Root/Endpunkte auf flzibf
assert.match(ibfScript, /getElementById\('flzibf-app'\)/)
assert.match(ibfScript, /\/apps\/flzibf/)
assert.match(ibfScript, /translate\('flzibf', /)
assert.doesNotMatch(ibfScript, /flzbqplanung|FlzBqPlanning/)
assert.doesNotMatch(adminAccessScript, /flzbqplanung|FlzBqPlanning/)
assert.match(adminAccessScript, /\/apps\/flzibf/)
assert.match(adminAccessScript, /flz-ibf-admin-access-overlay/)
assert.match(adminAccessScript, /window\.OCA\.Flzibf\?\.Shared\?\.ui/)
assert.match(mainScript, /flzBqFormatDateDe/)
// CSS: IBF- + Overlay-Regeln vorhanden
for (const rule of ['.bq-ibf-topnav', '[data-ibf-view-panel][hidden]', '.bq-ibf-icon-btn', '.bq-ibf-anmeldung-archived', '.bq-ibf-termin-row']) {
    assert.ok(css.includes(rule), 'CSS-Regel fehlt: ' + rule)
}
// Regression: hidden-Panels duerfen nicht an eine feste Container-ID gekoppelt sein
// (Container ist #flzibf-app; ein verwaistes #bq-panel-ibf liess alle Panels dauerhaft sichtbar).
assert.ok(!css.includes('#bq-panel-ibf'), 'CSS enthaelt veraltete Container-ID #bq-panel-ibf')
// Overlay-Styles werden zur Laufzeit von js/shared/overlay.js injiziert
assert.match(overlayScript, /\.flz-shared-overlay\{/)
assert.match(overlayScript, /flz-shared-overlay-styles/)
// l10n: jede im Template/JS verwendete Zeichenkette ist in de+en hinterlegt
{
    const used = new Set()
    for (const m of template.matchAll(/\$l->t\('((?:[^'\\]|\\.)*)'\)/g)) used.add(m[1].replace(/\\'/g, "'"))
    for (const src of [ibfScript, adminAccessScript, adminDemoScript]) {
        for (const m of src.matchAll(/translate\('flzibf', '((?:[^'\\]|\\.)*)'/g)) used.add(m[1].replace(/\\'/g, "'"))
    }
    const missing = [...used].filter(k => !(k in l10nDe) || !(k in l10nEn))
    assert.deepEqual(missing, [], 'fehlende l10n-Keys (de/en): ' + missing.join(' | '))
}
// Demo-Content (DC-01): Admin-Partial + admin-demo.js — semantisch, aria-live, CSRF-Token, confirmed:true
assert.match(template, /id="flzibf-admin-demo"/)
assert.match(template, /id="flzibf-demo-status" role="status" aria-live="polite"/)
assert.match(template, /id="flzibf-demo-notice" role="status" aria-live="polite" hidden/)
assert.match(template, /id="flzibf-demo-install" type="button" class="primary" disabled/)
assert.match(template, /id="flzibf-demo-cleanup" type="button" disabled/)
assert.match(template, /script\('flzibf', 'admin-demo'\)/)
assert.match(template, /data-install-url="<\?php p\(\$demoInstallUrl\); \?>"/)
assert.doesNotMatch(adminDemoScript, /flzbqplanung|FlzBqPlanning/)
assert.match(adminDemoScript, /\/apps\/flzibf\/api\/admin\/demo-pack\/install/)
assert.match(adminDemoScript, /\/apps\/flzibf\/api\/admin\/demo-pack\/cleanup/)
assert.match(adminDemoScript, /confirmed: true/)
assert.match(adminDemoScript, /'requesttoken': window\.OC\.requestToken/)
assert.match(adminDemoScript, /method: 'POST'/)
console.log('flzibf static template/css/js/routes/l10n contracts passed')

/* ---------- B: main.js + admin-access.js Smoke ---------- */
{
    // main.js: guarded global flzBqFormatDateDe (tt.mm.jjjj)
    // vm mit absolutem Dateinamen, damit c8 die Coverage js/main.js zuordnet.
    vm.runInThisContext(mainScript, { filename: path.join(root, 'js/main.js') })
    assert.equal(globalThis.flzBqFormatDateDe('2027-04-10'), '10.04.2027')
    assert.equal(globalThis.flzBqFormatDateDe('2027-04-10T09:30:00+02:00'), '10.04.2027 09:30')
    assert.equal(globalThis.flzBqFormatDateDe('kaputt'), 'kaputt')
    // admin-access.js: registriert Overlay via OCA.Flzibf.Shared.ui, Endpunkte /apps/flzibf
    const calls = []
    const fakeOverlay = class { constructor(cfg) { calls.push(cfg) } }
    globalThis.window = globalThis
    globalThis.OCA = { Flzibf: { Shared: { ui: { AdminAccessOverlay: fakeOverlay } } } }
    globalThis.OC = { requestToken: 'tok', generateUrl: v => '/nextcloud' + v }
    vm.runInThisContext(adminAccessScript, { filename: path.join(root, 'js/admin-access.js') })
    assert.equal(calls.length, 1, 'AdminAccessOverlay instanziiert')
    assert.equal(calls[0].overlayId, 'flz-ibf-admin-access-overlay')
    assert.equal(calls[0].formId, 'flz-ibf-full-access-form')
    assert.equal(calls[0].historyId, 'flz-ibf-full-access-history')
    globalThis.fetch = async (url, opts) => { calls.push({ url, opts }); return { ok: true, json: async () => ({ active: false, history: [] }) } }
    await calls[0].api.getState()
    assert.match(calls.at(-1).url, /\/nextcloud\/apps\/flzibf\/api\/admin\/full-access$/)
    await calls[0].api.activate('admin-b', 60)
    assert.equal(calls.at(-1).opts.method, 'POST')
    assert.match(calls.at(-1).url, /\/apps\/flzibf\/api\/admin\/full-access$/)
    assert.deepEqual(JSON.parse(calls.at(-1).opts.body), { targetUid: 'admin-b', durationMinutes: 60 })
    await calls[0].api.revoke('admin-b')
    assert.equal(calls.at(-1).opts.method, 'DELETE')
    assert.match(calls.at(-1).url, /\/apps\/flzibf\/api\/admin\/full-access\/admin-b$/)
}
console.log('flzibf main.js + admin-access.js smoke passed')

class MiniText {
    constructor(text) { this.text = text; this.parent = null }
    get textContent() { return this.text }
}
class MiniEl {
    constructor(tag) {
        this.tagName = String(tag).toUpperCase()
        this.children = []
        this.attributes = {}
        this.parent = null
        this.listeners = {}
        this.dataset = {}
        this.className = ''
        this.value = ''
        this.checked = false
        this.disabled = false
        this.focused = false
        this._text = ''
    }
    setAttribute(k, v) {
        this.attributes[k] = String(v)
        if (k === 'class') this.className = String(v)
        if (k === 'id') this.id = String(v)
        if (k.startsWith('data-')) this.dataset[k.slice(5).replace(/-([a-z])/g, (_, c) => c.toUpperCase())] = String(v)
    }
    getAttribute(k) { return k in this.attributes ? this.attributes[k] : null }
    appendChild(c) { c.parent = this; this.children.push(c); return c }
    remove() { if (this.parent) { const i = this.parent.children.indexOf(this); if (i >= 0) this.parent.children.splice(i, 1); this.parent = null } }
    get lastElementChild() { return this.children.filter(c => c instanceof MiniEl).pop() || null }
    set innerHTML(html) {
        this.children = []
        const stack = [this]
        const re = /<\/?[a-zA-Z][^>]*>|[^<]+/g
        let m
        while ((m = re.exec(html)) !== null) {
            const tok = m[0]
            if (tok.startsWith('</')) { if (stack.length > 1) stack.pop(); continue }
            if (tok.startsWith('<')) {
                const tagM = /^<([a-zA-Z0-9]+)([\s\S]*?)\/?>$/.exec(tok)
                if (!tagM) continue
                const el = new MiniEl(tagM[1])
                const attrRe = /([\w-]+)(?:\s*=\s*(?:"([^"]*)"|'([^']*)'|([^\s>]+)))?/g
                let a
                while ((a = attrRe.exec(tagM[2])) !== null) el.setAttribute(a[1], a[2] ?? a[3] ?? a[4] ?? '')
                stack[stack.length - 1].appendChild(el)
                if (!/\/>$/.test(tok) && !['input', 'br', 'img', 'hr'].includes(el.tagName.toLowerCase())) stack.push(el)
                continue
            }
            stack[stack.length - 1].appendChild(new MiniText(tok))
        }
    }
    get innerHTML() { return this.children.map(c => c instanceof MiniText ? c.text : c.outerHTML).join('') }
    get outerHTML() {
        const attrs = Object.entries(this.attributes).map(([k, v]) => v === '' ? k : `${k}="${v}"`).join(' ')
        return `<${this.tagName.toLowerCase()}${attrs ? ' ' + attrs : ''}>${this.innerHTML}</${this.tagName.toLowerCase()}>`
    }
    set textContent(t) { this._text = String(t); this.children = [] }
    get textContent() { return this._text + this.children.map(c => c.textContent).join('') }
    _walk(fn) { for (const c of this.children) { if (c instanceof MiniEl) { fn(c); c._walk(fn) } } }
    matches(sel) {
        const attrs = sel.match(/\[[a-zA-Z-]+(?:=(?:"[^"]*"|'[^']*'))?\]/g) || []
        let rest = sel
        for (const a of attrs) rest = rest.split(a).join('')
        const attrOk = attrs.every(a => {
            const m = /^\[([a-zA-Z-]+)(?:=(?:"([^"]*)"|'([^']*)'))?\]$/.exec(a)
            if (!m) return false
            if (m[2] !== undefined || m[3] !== undefined) return this.attributes[m[1]] === (m[2] ?? m[3])
            return m[1] in this.attributes
        })
        const tokens = rest.match(/[#.]?[\w-]+/g) || []
        const restOk = tokens.every(tok => {
            if (tok.startsWith('#')) return this.id === tok.slice(1)
            if (tok.startsWith('.')) return this.className.split(/\s+/).includes(tok.slice(1))
            return this.tagName === tok.toUpperCase()
        })
        return attrOk && restOk
    }
    closest(sel) { let n = this; while (n) { if (n instanceof MiniEl && n.matches(sel)) return n; n = n.parent } return null }
    querySelectorAll(sel) { const out = []; this._walk(n => { if (n.matches(sel)) out.push(n) }); return out }
    querySelector(sel) { return this.querySelectorAll(sel)[0] || null }
    hasAttribute(k) { return k in this.attributes }
    addEventListener(type, fn) { (this.listeners[type] = this.listeners[type] || []).push(fn) }
    dispatch(type, props = {}) {
        const event = { target: this, preventDefault() {}, ...props }
        let n = this
        while (n) { (n.listeners[type] || []).slice().forEach(fn => fn(event)); n = n.parent }
        return event
    }
    click() { return this.dispatch('click') }
    focus() { this.focused = true }
    reset() { this._walk(n => { n.value = ''; n.checked = false }) }
}
const miniEl = (tag, attrs = {}, children = []) => {
    const el = new MiniEl(tag)
    for (const [k, v] of Object.entries(attrs)) el.setAttribute(k, v)
    for (const c of children) el.appendChild(c)
    return el
}
const miniDocument = () => {
    const rootEl = new MiniEl('html')
    return {
        readyState: 'complete',
        root: rootEl,
        execCalls: [],
        createElement: t => new MiniEl(t),
        getElementById(id) { let found = null; rootEl._walk(n => { if (n.id === id) found = n }); return found },
        querySelector(s) { return rootEl.querySelector(s) },
        querySelectorAll(s) { return rootEl.querySelectorAll(s) },
        addEventListener() {},
        execCommand(cmd, _ui, val) { this.execCalls.push([cmd, val]); return true },
    }
}
const buildIbfFixture = () => {
    const doc = miniDocument()
    const feedback = miniEl('span', { id: 'bq-feedback' })
    const formStatus = miniEl('span', { id: 'bq-ibf-form-status' })
    const pullStatus = miniEl('span', { id: 'bq-ibf-pull-status' })
    const title = miniEl('input', { type: 'text', name: 'title', required: '' })
    const rteHidden = miniEl('input', { type: 'hidden', name: 'kurzbeschreibung' })
    const rte = miniEl('div', { id: 'bq-ibf-fb-kurzbeschreibung', 'data-ibf-rte': '', contenteditable: 'true', role: 'textbox', 'aria-multiline': 'true' })
    const tbBold = miniEl('button', { type: 'button', 'data-ibf-rte-cmd': 'bold' })
    const tbItalic = miniEl('button', { type: 'button', 'data-ibf-rte-cmd': 'italic' })
    const tbList = miniEl('button', { type: 'button', 'data-ibf-rte-cmd': 'insertUnorderedList' })
    const tbLink = miniEl('button', { type: 'button', 'data-ibf-rte-link': '' })
    const toolbar = miniEl('div', { role: 'toolbar' }, [tbBold, tbItalic, tbList, tbLink])
    const termineBox = miniEl('div', { 'data-ibf-termine': '' })
    const addBtn = miniEl('button', { type: 'button', 'data-ibf-termin-add': '' })
    const resetBtn = miniEl('button', { type: 'button', 'data-ibf-form-reset': '' })
    const saveNewBtn = miniEl('button', { type: 'submit', name: 'save_new', value: '1', 'data-ibf-save-new': '' })
    const ort = miniEl('input', { type: 'text', name: 'ort' })
    const zielgruppe = miniEl('input', { type: 'text', name: 'zielgruppe' })
    const kap = miniEl('input', { type: 'number', name: 'kapazitaet', value: '0' })
    const schluss = miniEl('input', { type: 'date', name: 'anmeldeschluss' })
    const sichtbar = miniEl('input', { type: 'checkbox', name: 'sichtbar', value: '1' })
    const form = miniEl('form', { id: 'bq-ibf-fortbildung-form', 'data-ibf-fortbildung-form': '', 'data-endpoint': '/api/ibf/fortbildungen', 'data-method': 'POST' }, [title, toolbar, rte, rteHidden, ort, zielgruppe, kap, schluss, sichtbar, termineBox, addBtn, resetBtn, saveNewBtn])
    const app = miniEl('div', { id: 'flzibf-app' }, [feedback, form, formStatus, pullStatus])
    doc.root.appendChild(app)
    return { doc, app, form, formStatus, termineBox, addBtn, rte, rteHidden, tbBold, tbItalic, tbList, tbLink, title, saveNewBtn }
}
const loadIbf = (doc, fetchCalls, oc, fetchImpl) => {
    const respond = fetchImpl || (async () => ({ ok: true, status: 200, json: async () => ({ ok: true, sync: { ok: true } }) }))
    const fetchStub = async (url, opts = {}) => {
        fetchCalls.push({ url, opts })
        return respond(url, opts)
    }
    class FormDataStub {
        constructor(formEl) {
            this.map = new Map()
            formEl._walk(n => {
                const name = n.getAttribute('name')
                if (name && ['INPUT', 'SELECT', 'TEXTAREA'].includes(n.tagName)) {
                    if (!this.map.has(name)) this.map.set(name, [])
                    this.map.get(name).push(n.tagName === 'INPUT' && n.getAttribute('type') === 'checkbox' ? (n.checked ? n.value : null) : n.value)
                }
            })
        }
        get(k) { const v = (this.map.get(k) || []).filter(x => x !== null); return v[0] ?? null }
        getAll(k) { return (this.map.get(k) || []).filter(x => x !== null) }
    }
    const t = (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)
    // vm.compileFunction mit absolutem Dateinamen: Parameter bleiben erhalten,
    // c8 ordnet die Coverage js/ibf.js zu (new Function wuerde als namenlos zaehlen).
    const run = vm.compileFunction(ibfScript, ['document', 't', 'OC', 'fetch', 'FormData'], { filename: path.join(root, 'js/ibf.js') })
    run(doc, t, oc, fetchStub, FormDataStub)
}


// Template-Marker RTE + Layout (Vertrag: bestehende IDs/Labels unverändert).
assert.match(template, /contenteditable="true"/)
assert.match(template, /data-ibf-rte\b/)
assert.match(template, /data-ibf-rte-cmd="bold"/)
assert.match(template, /data-ibf-rte-cmd="italic"/)
assert.match(template, /data-ibf-rte-cmd="insertUnorderedList"/)
assert.match(template, /data-ibf-rte-link/)
assert.match(template, /<input type="hidden"[^>]+name="kurzbeschreibung"/)
assert.match(template, /role="toolbar"/)
assert.match(template, /class="[^"]*bq-ibf-field-full/)
assert.match(css, /#bq-ibf-fortbildung-form\s*\{[^}]*display:\s*grid/s)
assert.match(css, /\.bq-ibf-field-full\s*\{[^}]*grid-column:\s*1\s*\/\s*-1/s)
// Semantische Gruppen: fieldset/legend je Gruppe, volle Breite, Rahmendaten kompakt.
assert.equal((template.match(/class="bq-ibf-group"/g) || []).length, 3, 'drei Gruppen-fieldsets (Allgemein/Rahmendaten/Terminblöcke)')
assert.match(template, /<legend><\?php p\(\$l->t\('Allgemein'\)\); \?><\/legend>/)
assert.match(template, /<legend><\?php p\(\$l->t\('Rahmendaten'\)\); \?><\/legend>/)
assert.match(template, /<legend><\?php p\(\$l->t\('Terminblöcke'\)\); \?><\/legend>/)
assert.match(template, /class="bq-ibf-rahmendaten">[\s\S]*name="ort"[\s\S]*name="zielgruppe"[\s\S]*name="kapazitaet"[\s\S]*name="anmeldeschluss"[\s\S]*name="sichtbar"/, 'Rahmendaten-Gruppe enthält Ort/Zielgruppe/Kapazität/Anmeldeschluss/Sichtbar')
assert.match(template, /class="bq-ibf-field-full"><label for="bq-ibf-fb-title"/, 'Titel volle Breite via Klasse')
assert.match(template, /class="bq-ibf-field-full"><label for="bq-ibf-fb-kurzbeschreibung"/, 'RTE volle Breite via Klasse')
assert.match(template, /bq-ibf-rte-toolbar[\s\S]*data-ibf-rte\b[\s\S]*<\/span>[\s\S]*contenteditable="true"/, 'Toolbar über der Editorflaeche')
assert.match(template, /class="bq-ibf-field-full bq-ibf-actions">[\s\S]*data-ibf-form-reset/, 'Aktionszeile volle Breite unten')
assert.match(css, /\.bq-ibf-rahmendaten\s*\{[^}]*display:\s*grid/s)
assert.match(css, /\.bq-ibf-termin-row\s*\{[^}]*flex-wrap:\s*nowrap/s)
assert.match(css, /@media \(max-width: 700px\)[\s\S]*\.bq-ibf-termin-row\s*\{[^}]*flex-wrap:\s*wrap/s)

{
    const fetchCalls = []
    const fx = buildIbfFixture()
    loadIbf(fx.doc, fetchCalls)
    // Terminblock-Button: Klick -> neue Zeile; Entfernen bis minimum 1.
    assert.equal(fx.termineBox.querySelectorAll('[data-ibf-termin-row]').length, 1, 'initial genau eine Termin-Zeile')
    fx.addBtn.click()
    assert.equal(fx.termineBox.querySelectorAll('[data-ibf-termin-row]').length, 2, 'Klick auf "Terminblock hinzufügen" fügt Zeile hinzu')
    {
        const row = fx.termineBox.querySelectorAll('[data-ibf-termin-row]')[1]
        assert.ok(row.querySelector('input[type="date"][name="termin_datum[]"]'), 'Termin-Zeile enthält Datum (date)')
        assert.equal(row.querySelectorAll('input[type="time"]').length, 2, 'Termin-Zeile enthält Beginn + Ende (time)')
        assert.ok(row.querySelector('[data-ibf-termin-remove]'), 'Termin-Zeile enthält Entfernen-Button')
    }
    fx.addBtn.click()
    assert.equal(fx.termineBox.querySelectorAll('[data-ibf-termin-row]').length, 3, 'zweites Hinzufügen -> 3 Zeilen')
    fx.termineBox.querySelector('[data-ibf-termin-remove]').click()
    assert.equal(fx.termineBox.querySelectorAll('[data-ibf-termin-row]').length, 2, 'Entfernen -> 2 Zeilen')
    fx.termineBox.querySelector('[data-ibf-termin-remove]').click()
    fx.termineBox.querySelector('[data-ibf-termin-remove]').click()
    assert.equal(fx.termineBox.querySelectorAll('[data-ibf-termin-row]').length, 1, 'nie weniger als eine Zeile')
    // RTE: Eingabe im contenteditable landet synchron im versteckten Input (FormData-Pfad).
    fx.rte.innerHTML = '<p>Hallo <b>Welt</b></p>'
    fx.rte.dispatch('input')
    assert.equal(fx.rteHidden.value, '<p>Hallo <b>Welt</b></p>', 'RTE-Inhalt wird in hidden input name=kurzbeschreibung gespiegelt')
    // RTE-Toolbar: bold/italic/list -> execCommand, Link -> createLink mit URL.
    fx.tbBold.click()
    assert.deepEqual(fx.doc.execCalls.at(-1)[0], 'bold', 'Toolbar Fett -> execCommand bold')
    fx.tbItalic.click()
    assert.equal(fx.doc.execCalls.at(-1)[0], 'italic')
    fx.tbList.click()
    assert.equal(fx.doc.execCalls.at(-1)[0], 'insertUnorderedList')
    assert.equal(fx.rte.focused, true, 'Fokus liegt nach Toolbar-Aktion im RTE')
    // Submit: Payload enthält HTML-Kurzbeschreibung + Terminblöcke.
    fx.title.value = 'RTE-Test'
    fx.rte.innerHTML = '<p>Hallo <b>Welt</b></p>'
    fx.rte.dispatch('input')
    fx.termineBox.querySelector('[name="termin_datum[]"]').value = '2027-04-10'
    fx.termineBox.querySelector('[name="termin_beginn[]"]').value = '09:00'
    fx.termineBox.querySelector('[name="termin_ende[]"]').value = '12:00'
    let reloaded = 0
    globalThis.location = { reload: () => { reloaded++ } }
    fx.form.dispatch('submit')
    await new Promise(r => setTimeout(r, 20))
    const post = fetchCalls.find(c => String(c.url).includes('/api/ibf/fortbildungen'))
    assert.ok(post, 'POST an /api/ibf/fortbildungen abgesetzt')
    const body = JSON.parse(post.opts.body)
    assert.equal(body.kurzbeschreibung, '<p>Hallo <b>Welt</b></p>', 'kurzbeschreibung als HTML im Payload')
    assert.equal(body.title, 'RTE-Test')
    assert.deepEqual(body.termine, [{ datum: '2027-04-10', beginn: '09:00', ende: '12:00' }], 'Terminblöcke im Payload')
    assert.match(fx.formStatus.textContent, /gespeichert/, 'sichtbares Erfolgs-Feedback')
    assert.equal(reloaded, 1, 'normaler Save lädt die Seite neu (zurück zur Übersicht mit frischen Daten)')

    // "Speichern und neu": kein Reload, Formular wird zurückgesetzt und bleibt offen.
    fx.title.value = 'Zweite FoBi'
    fx.form.dispatch('submit', { submitter: fx.saveNewBtn })
    await new Promise(r => setTimeout(r, 20))
    assert.equal(reloaded, 1, 'Speichern-und-neu lädt NICHT neu')
    assert.equal(fx.title.value, '', 'Formular wurde zurückgesetzt (Titel leer)')
    assert.equal(fx.form.dataset.method, 'POST', 'Formular bleibt auf Create-Modus')
    delete globalThis.location
}
console.log('IBF behavior contracts (terminblöcke + RTE) passed')

/* ---------- IBF-Tab: Ansichts-Struktur (4 Ansichten, Default = Übersicht) ---------- */
{
    const viewLine = (id) => (template.split('\n').find(l => l.includes(`id="${id}"`)) || '')
    const ov = viewLine('bq-ibf-view-overview')
    assert.ok(ov.includes('data-ibf-view-panel="overview"') && !/\shidden[\s>]/.test(ov), 'Übersicht ist Default (nicht hidden)')
    for (const [id, name] of [['bq-ibf-view-form', 'form'], ['bq-ibf-view-teilnehmer', 'teilnehmer'], ['bq-ibf-view-anmeldungen', 'anmeldungen']]) {
        const l = viewLine(id)
        assert.ok(l.includes(`data-ibf-view-panel="${name}"`) && /\shidden[\s>]/.test(l), `${name}-Ansicht initial hidden`)
    }
}
assert.match(template, /data-ibf-view="overview"[^>]*aria-pressed="true"/)
assert.match(template, /data-ibf-view="anmeldungen"/)
assert.match(template, /data-ibf-view="form" data-ibf-new/, 'Button Neue Fortbildung')
assert.match(template, /<button type="submit" name="save_new" value="1" data-ibf-save-new>/, 'Button Speichern und neu (submit)')
assert.match(ibfScript, /data-ibf-save-new/, 'JS wertet Speichern-und-neu-Button aus')
assert.match(ibfScript, /window\.location\?\.reload\?\.\(\)/, 'normaler Save lädt Seite neu (zurück zur Übersicht)')
assert.match(template, /data-ibf-teilnehmer="/)
assert.match(template, /data-ibf-edit/, 'Editieren-Button in Übersicht')
assert.match(template, /data-anmeldungen="/, 'Zeile trägt Anmeldungs-JSON')
assert.match(template, /data-ibf-teilnehmer-rows/)
assert.match(template, /data-ibf-filter="fortbildung"/)
assert.match(template, /data-ibf-filter="status"/)
assert.match(template, /id="bq-ibf-pull"[^>]*data-ibf-pull/, 'Pull-Button bleibt oben sichtbar')
assert.match(template, /Anzahl Anmeldungen/)
assert.match(template, /Teilnehmerverwaltung/)
assert.match(ibfScript, /data-ibf-view-panel/)
assert.match(ibfScript, /showView\('overview'\)/)
assert.match(ibfScript, /data-ibf-teilnehmer/)
assert.match(ibfScript, /applyAnmeldungenFilter/)
assert.match(css, /\.bq-ibf-topnav\s*\{[^}]*display:\s*flex/s)
assert.match(css, /\[data-ibf-view-panel\]\[hidden\]\s*\{[^}]*display:\s*none/s)

// Verhaltens-Test: Ansichtswechsel + Teilnehmerliste + Filter mit DOM-Stub.
const buildIbfViewsFixture = () => {
    const fx = buildIbfFixture()
    const { doc, app, form } = fx
    const mkView = (name, hidden) => {
        const s = miniEl('section', { id: 'bq-ibf-view-' + name, 'data-ibf-view-panel': name })
        if (hidden) s.setAttribute('hidden', '')
        s.hidden = hidden
        return s
    }
    const vOverview = mkView('overview', false)
    const vForm = mkView('form', true)
    const vTeilnehmer = mkView('teilnehmer', true)
    const vAnmeldungen = mkView('anmeldungen', true)
    vAnmeldungen.setAttribute('data-status-labels', '{"angemeldet":"Angemeldet","bestaetigt":"Bestätigt"}')
    // Topnav
    const navOverview = miniEl('button', { type: 'button', 'data-ibf-view': 'overview' })
    const navAnmeldungen = miniEl('button', { type: 'button', 'data-ibf-view': 'anmeldungen' })
    const navNew = miniEl('button', { type: 'button', 'data-ibf-view': 'form', 'data-ibf-new': '' })
    const topnav = miniEl('p', { class: 'bq-ibf-topnav' }, [navOverview, navAnmeldungen, navNew])
    // Übersichts-Zeile mit einer Anmeldung
    const editBtn = miniEl('button', { type: 'button', 'data-ibf-edit': '' })
    const teilnehmerBtn = miniEl('button', { type: 'button', 'data-ibf-teilnehmer': '42500' })
    const row = miniEl('tr', {
        'data-ibf-fortbildung': '',
        'data-wp-post-id': '42500',
        'data-title': 'Übersichts-FB',
        'data-kurzbeschreibung': '<p>Text</p>',
        'data-ort': 'Raum 1',
        'data-zielgruppe': 'Alle',
        'data-kapazitaet': '9',
        'data-anmeldeschluss': '2027-04-01',
        'data-sichtbar': '1',
        'data-termine': '[{"datum":"2027-04-10","beginn":"09:00","ende":"12:00"}]',
        'data-anmeldungen': '[{"wpAnmeldungId":9001,"name":"Anna","email":"anna@example.invalid","status":"angemeldet"}]',
    }, [miniEl('td', {}, []), editBtn, teilnehmerBtn])
    vOverview.appendChild(row)
    // Formular in die Formular-Ansicht verschieben
    app.children = app.children.filter(c => c !== form)
    vForm.appendChild(form)
    // Teilnehmer-Ansicht
    const tnTitle = miniEl('h3', { id: 'bq-ibf-teilnehmer-title' })
    const tnRows = miniEl('tbody', { 'data-ibf-teilnehmer-rows': '' })
    vTeilnehmer.appendChild(tnTitle)
    vTeilnehmer.appendChild(tnRows)
    // Anmeldungs-Ansicht: Filter + zwei Zeilen
    const fFb = miniEl('select', { id: 'bq-ibf-filter-fortbildung', 'data-ibf-filter': 'fortbildung' })
    const fSt = miniEl('select', { id: 'bq-ibf-filter-status', 'data-ibf-filter': 'status' })
    const anRow1 = miniEl('tr', { 'data-ibf-anmeldung': '', 'data-wp-anmeldung-id': '9001', 'data-fb': '42500', 'data-status': 'angemeldet' })
    const anRow2 = miniEl('tr', { 'data-ibf-anmeldung': '', 'data-wp-anmeldung-id': '9002', 'data-fb': '42501', 'data-status': 'bestaetigt' })
    vAnmeldungen.appendChild(fFb)
    vAnmeldungen.appendChild(fSt)
    vAnmeldungen.appendChild(anRow1)
    vAnmeldungen.appendChild(anRow2)
    app.appendChild(topnav)
    app.appendChild(vOverview)
    app.appendChild(vForm)
    app.appendChild(vTeilnehmer)
    app.appendChild(vAnmeldungen)
    return { ...fx, navOverview, navAnmeldungen, navNew, row, editBtn, teilnehmerBtn, vOverview, vForm, vTeilnehmer, vAnmeldungen, tnTitle, tnRows, fFb, fSt, anRow1, anRow2 }
}

{
    const fetchCalls = []
    const fx = buildIbfViewsFixture()
    loadIbf(fx.doc, fetchCalls)
    // Default: Übersicht sichtbar, andere Ansichten hidden.
    assert.equal(fx.vOverview.hidden, false, 'Default-Ansicht ist die Übersicht')
    assert.equal(fx.vForm.hidden, true)
    assert.equal(fx.vTeilnehmer.hidden, true)
    assert.equal(fx.vAnmeldungen.hidden, true)
    // "Neue Fortbildung" -> Formular-Ansicht, Formular zurückgesetzt.
    fx.title.value = 'Alt'
    fx.navNew.click()
    assert.equal(fx.vForm.hidden, false, 'Neue Fortbildung öffnet Formular-Ansicht')
    assert.equal(fx.vOverview.hidden, true, 'Übersicht ist dann hidden')
    assert.equal(fx.title.value, '', 'Formular wurde zurückgesetzt')
    // "Editieren" -> Formular mit vorausgefüllten Daten.
    fx.editBtn.click()
    assert.equal(fx.vForm.hidden, false, 'Editieren öffnet Formular-Ansicht')
    assert.equal(fx.title.value, 'Übersichts-FB', 'Titel vorausgefüllt')
    assert.equal(fx.rteHidden.value, '<p>Text</p>', 'Kurzbeschreibung vorausgefüllt')
    assert.equal(fx.termineBox.querySelectorAll('[data-ibf-termin-row]').length, 1, 'Terminzeile aus Daten')
    // "Teilnehmerverwaltung" -> Teilnehmer-Ansicht mit Anmeldungsliste.
    fx.teilnehmerBtn.click()
    assert.equal(fx.vTeilnehmer.hidden, false, 'Teilnehmerverwaltung öffnet Teilnehmer-Ansicht')
    assert.equal(fx.tnTitle.textContent, 'Übersichts-FB')
    assert.equal(fx.tnRows.querySelectorAll('[data-ibf-anmeldung]').length, 1, 'eine Anmeldungs-Zeile')
    const sel = fx.tnRows.querySelector('[data-ibf-status]')
    assert.ok(sel, 'Status-Select mit Rückkanal-Endpunkt vorhanden')
    assert.match(sel.getAttribute('data-endpoint'), /\/api\/ibf\/anmeldungen\/9001\/status/)
    // Zurück zur Übersicht.
    fx.navOverview.click()
    assert.equal(fx.vOverview.hidden, false, 'Zurück zur Übersicht')
    assert.equal(fx.vTeilnehmer.hidden, true)
    // Gesamtübersicht + Filter.
    fx.navAnmeldungen.click()
    assert.equal(fx.vAnmeldungen.hidden, false, 'Alle Anmeldungen sichtbar')
    assert.equal(fx.vOverview.hidden, true)
    fx.fSt.value = 'bestaetigt'
    fx.fSt.dispatch('change')
    assert.equal(fx.anRow1.hidden, true, 'Filter Status blendet angemeldet-Zeile aus')
    assert.equal(fx.anRow2.hidden, false, 'bestätigt-Zeile bleibt sichtbar')
    fx.fSt.value = ''
    fx.fFb.value = '42501'
    fx.fFb.dispatch('change')
    assert.equal(fx.anRow1.hidden, true, 'Filter Fortbildung blendet andere FB aus')
    assert.equal(fx.anRow2.hidden, false)
}
console.log('IBF view-switching contracts passed')

/* ---------- IBF-Löschen mit Nachfrage + Icon-Buttons (Konsequenz-Dialog, aria-label/title) ---------- */
assert.match(template, /class="flz-icon-btn bq-ibf-icon-btn" data-ibf-edit aria-label="[^"]+" title="[^"]+"/)
assert.match(template, /class="flz-icon-btn bq-ibf-icon-btn" data-ibf-teilnehmer="[^"]*" aria-label="[^"]+" title="[^"]+"/)
assert.match(template, /class="flz-icon-btn bq-ibf-icon-btn bq-ibf-icon-btn-danger flz-icon-btn--danger" data-ibf-delete aria-label="[^"]+" title="[^"]+"/)
assert.match(template, /<span class="icon icon-rename" aria-hidden="true"><\/span>/)
assert.doesNotMatch(template, /icon icon-edit/, 'ad-hoc icon-edit darf nicht mehr verwendet werden (kanonisch: icon-rename)')
assert.match(template, /<span class="icon icon-user" aria-hidden="true"><\/span>/)
assert.match(template, /<span class="icon icon-delete" aria-hidden="true"><\/span>/)
assert.match(ibfScript, /data-ibf-delete/)
assert.match(ibfScript, /OC\.dialogs\.confirmDestructive/)
assert.match(ibfScript, /endgültig gelöscht/)
assert.match(ibfScript, /Archiv/)
assert.match(ibfScript, /'DELETE'/)
assert.match(ibfScript, /\/api\/ibf\/fortbildungen\//)
assert.match(css, /\.flz-icon-btn\.bq-ibf-icon-btn\s*\{[^}]*width:\s*34px/s, 'flz-icon-btn: App-Ueberschreibung (34px) als .flz-icon-btn.bq-ibf-icon-btn fehlt')
assert.doesNotMatch(css, /\.flz-icon-btn\.bq-ibf-icon-btn\s*\{[^}]*cursor:\s*pointer/s, 'flz-icon-btn: cursor darf nicht mehr app-seitig gesetzt werden (kommt aus der Basis)')
assert.doesNotMatch(css, /\.bq-ibf-icon-btn:focus-visible/, 'flz-icon-btn: focus-visible-Outline darf nicht mehr app-seitig gesetzt werden')
assert.doesNotMatch(css, /\.bq-ibf-icon-btn-danger:hover/, 'flz-icon-btn: Danger-Hover darf nicht mehr app-seitig gesetzt werden')
assert.match(css, /\.bq-ibf-topnav button\[aria-pressed="true"\]/)
assert.match(css, /\.bq-ibf-topnav button:focus-visible/)

{
    const future = new Date(Date.now() + 86400000).toISOString().slice(0, 10)
    const past = new Date(Date.now() - 86400000).toISOString().slice(0, 10)
    const fetchCalls = []
    const fx = buildIbfViewsFixture()
    const dialogs = []
    const oc = { dialogs: { YES_NO_BUTTONS: ['yes-no'], confirmDestructive: (msg, heading, buttons, cb) => { dialogs.push({ msg, heading, buttons, cb }) } } }
    loadIbf(fx.doc, fetchCalls, oc)
    const mkRow = (id, title, termine, schluss) => {
        const del = miniEl('button', { type: 'button', 'data-ibf-delete': '', 'aria-label': 'Löschen' })
        const row = miniEl('tr', {
            'data-ibf-fortbildung': '',
            'data-wp-post-id': String(id),
            'data-title': title,
            'data-termine': JSON.stringify(termine),
            'data-anmeldeschluss': schluss,
        }, [del])
        fx.vOverview.appendChild(row)
        return { row, del }
    }
    const futureRow = mkRow(43001, 'Zukunfts-FB', [{ datum: future, beginn: '09:00', ende: '12:00' }], future)
    const pastRow = mkRow(43002, 'Vergangenheits-FB', [{ datum: past, beginn: '09:00', ende: '12:00' }], past)

    futureRow.del.click()
    assert.equal(dialogs.length, 1, 'Klick auf Löschen öffnet Bestätigungs-Dialog')
    assert.match(dialogs[0].msg, /Zukunfts-FB/, 'Dialog nennt die Fortbildung')
    assert.match(dialogs[0].msg, /endgültig gelöscht/, 'zukünftige FB: Dialogtext Total-Löschung inkl. Anmeldungen')
    assert.equal(dialogs[0].buttons, oc.dialogs.YES_NO_BUTTONS, 'NC-Standard-Buttons (Ja/Nein) als 3. Argument, Callback als 4.')

    pastRow.del.click()
    assert.equal(dialogs.length, 2, 'zweiter Klick öffnet zweiten Dialog')
    assert.match(dialogs[1].msg, /Vergangenheits-FB/)
    assert.match(dialogs[1].msg, /Archiv/, 'historische FB: Dialogtext Archiv (Anmeldungen bleiben)')

    // Bestätigen -> DELETE an NC-API; Abbrechen -> kein Request.
    dialogs[0].cb(true)
    await new Promise(r => setTimeout(r, 0))
    const delCall = fetchCalls.find(c => c.opts.method === 'DELETE')
    assert.ok(delCall, 'Bestätigen sendet DELETE-Request')
    assert.match(delCall.url, /\/api\/ibf\/fortbildungen\/43001$/, 'DELETE an /api/ibf/fortbildungen/{wpPostId}')
    const before = fetchCalls.length
    dialogs[1].cb(false)
    await new Promise(r => setTimeout(r, 0))
    assert.equal(fetchCalls.length, before, 'Abbrechen sendet kein DELETE')
}
console.log('IBF delete-dialog + icon-button contracts passed')

/* ---------- Sofort-Aktualisierung nach DELETE (kein Reload): Zeile weg / Archiv-Markierung + Zähler ---------- */
assert.match(template, /id="bq-ibf-overview-empty"/)
assert.match(template, /id="bq-ibf-overview-count"[^>]*>[^<]*%s Fortbildungen|id="bq-ibf-overview-count"/)
assert.match(template, /%s Fortbildungen/)
assert.match(template, /id="bq-ibf-anmeldungen-count"/)
assert.match(template, /%s Anmeldungen/)
assert.match(ibfScript, /\{count\} Fortbildungen/)
assert.match(ibfScript, /\{count\} Anmeldungen/)
assert.match(ibfScript, /applyDeleteToDom|updateIbfCounts/)
assert.match(ibfScript, /bq-ibf-anmeldung-archived/)
assert.match(css, /\.bq-ibf-anmeldung-archived/)

{
    const future = new Date(Date.now() + 86400000).toISOString().slice(0, 10)
    const past = new Date(Date.now() - 86400000).toISOString().slice(0, 10)
    const fetchCalls = []
    const fx = buildIbfViewsFixture()
    // Zähler + Leer-Zustand + Anmeldungs-Zeilen für die beiden Test-Fortbildungen ergänzen
    const ovCount = miniEl('p', { id: 'bq-ibf-overview-count', role: 'status' })
    const anCount = miniEl('p', { id: 'bq-ibf-anmeldungen-count', role: 'status' })
    const ovEmpty = miniEl('p', { id: 'bq-ibf-overview-empty' })
    fx.vOverview.appendChild(ovCount)
    fx.vOverview.appendChild(ovEmpty)
    fx.vAnmeldungen.appendChild(anCount)
    const mkAnRow = (id, fb) => {
        const tr = miniEl('tr', { 'data-ibf-anmeldung': '', 'data-wp-anmeldung-id': String(id), 'data-fb': String(fb), 'data-status': 'angemeldet' }, [miniEl('td', {}, []), miniEl('td', {}, [])])
        tr.children[0].textContent = 'FB-' + fb
        fx.vAnmeldungen.appendChild(tr)
        return tr
    }
    const anFuture = mkAnRow(44001, 44101)
    const anPast = mkAnRow(44002, 44102)
    const mkFbRow = (id, title, terminDatum, schluss) => {
        const del = miniEl('button', { type: 'button', 'data-ibf-delete': '', 'aria-label': 'Löschen' })
        const row = miniEl('tr', {
            'data-ibf-fortbildung': '',
            'data-wp-post-id': String(id),
            'data-title': title,
            'data-termine': JSON.stringify([{ datum: terminDatum, beginn: '09:00', ende: '12:00' }]),
            'data-anmeldeschluss': schluss,
        }, [del])
        fx.vOverview.appendChild(row)
        return { row, del }
    }
    const futureRow = mkFbRow(44101, 'Sofort-Delete-FB', future, future)
    const pastRow = mkFbRow(44102, 'Sofort-Archiv-FB', past, past)
    // Filter-Option für 44101 (muss mit entfernt werden)
    const opt = miniEl('option', { value: '44101' })
    fx.fFb.appendChild(opt)

    const dialogs = []
    const oc = { dialogs: { YES_NO_BUTTONS: ['yes-no'], confirmDestructive: (msg, heading, buttons, cb) => { dialogs.push({ msg, heading, buttons, cb }) } } }
    const fetchImpl = async (url) => ({
        ok: true,
        status: 200,
        json: async () => ({ ok: true, mode: url.endsWith('/44101') ? 'deleted' : 'archived', wp_post_id: 44101, sync: { ok: true } }),
    })
    loadIbf(fx.doc, fetchCalls, oc, fetchImpl)

    const overviewIds = () => fx.vOverview.querySelectorAll('[data-ibf-fortbildung]').map(r => r.dataset.wpPostId)
    const anIds = () => fx.vAnmeldungen.querySelectorAll('[data-ibf-anmeldung]').map(r => r.dataset.wpAnmeldungId + (r.getAttribute('data-archived') ? ' [archiv]' : ''))

    // Fall deleted: Zeile + Anmeldungs-Zeilen + Filter-Option sofort weg, Zähler aktualisiert
    futureRow.del.click()
    dialogs[0].cb(true)
    await new Promise(r => setTimeout(r, 0))
    assert.ok(!overviewIds().includes('44101'), 'DELETE deleted: Übersichts-Zeile sofort entfernt (kein Reload)')
    assert.ok(futureRow.row.parent === null, 'Row ist aus dem DOM entfernt')
    assert.ok(!anIds().some(s => s.startsWith('44001')), 'DELETE deleted: Anmeldungs-Zeilen dieser FB sofort aus Gesamtübersicht entfernt')
    assert.ok(anIds().some(s => s.startsWith('44002')), 'andere Anmeldungen bleiben sichtbar')
    assert.equal(ovCount.textContent, '2 Fortbildungen', 'Zähler Fortbildungen sofort aktualisiert (42500 + 44102 = 2)')
    assert.equal(anCount.textContent, '3 Anmeldungen', 'Zähler Anmeldungen sofort aktualisiert (9001, 9002, 44002 = 3)')
    assert.equal(fx.fFb.querySelectorAll('option').filter(o => o.getAttribute('value') === '44101').length, 0, 'Filter-Option der gelöschten FB entfernt')

    // Fall archived: Übersichts-Zeile weg, Anmeldungs-Zeilen bleiben mit Archiv-Markierung
    pastRow.del.click()
    dialogs[1].cb(true)
    await new Promise(r => setTimeout(r, 0))
    assert.ok(!overviewIds().includes('44102'), 'DELETE archived: Übersichts-Zeile sofort entfernt')
    const archivedRow = fx.vAnmeldungen.querySelectorAll('[data-ibf-anmeldung]').find(r => r.dataset.wpAnmeldungId === '44002')
    assert.ok(archivedRow, 'Anmeldungs-Zeile bleibt bei archived in der Gesamtübersicht')
    assert.equal(archivedRow.getAttribute('data-archived'), '1', 'Archiv-Markierung (data-archived) gesetzt')
    assert.match(archivedRow.textContent, /Archiv/, 'sichtbares Archiv-Badge im Text')
    assert.equal(ovCount.textContent, '1 Fortbildungen', 'Zähler nach Archiv aktualisiert (nur 42500)')
    assert.equal(ovEmpty.hidden, true, 'Leer-Zustand bleibt versteckt solange Zeilen existieren')
}
/* ---------- C: admin-demo.js + color-swatches.js Laufzeit-Smoke ---------- */
// Beide App-Skripte werden per vm mit absolutem Dateinamen ausgefuehrt, damit
// c8 die Coverage js/admin-demo.js bzw. js/color-swatches.js zuordnet.
{
    const tick = () => new Promise(resolve => setTimeout(resolve, 0))
    const node = (extra = {}) => ({
        textContent: '', className: '', checked: false, disabled: false, hidden: true,
        dataset: {}, handlers: {},
        addEventListener(type, fn) { this.handlers[type] = fn },
        ...extra,
    })
    const section = node({ dataset: { installUrl: '/apps/flzibf/api/admin/demo-pack/install', cleanupUrl: '/apps/flzibf/api/admin/demo-pack/cleanup' } })
    const statusEl = node()
    const noticeEl = node()
    const confirmInstall = node()
    const btnInstall = node({ disabled: true })
    const confirmCleanup = node()
    const btnCleanup = node({ disabled: true })
    const nodes = {
        'flzibf-admin-demo': section,
        'flzibf-demo-status': statusEl,
        'flzibf-demo-notice': noticeEl,
        'flzibf-demo-confirm': confirmInstall,
        'flzibf-demo-install': btnInstall,
        'flzibf-demo-cleanup-confirm': confirmCleanup,
        'flzibf-demo-cleanup': btnCleanup,
    }
    const calls = []
    const fetchStub = async (url, opts = {}) => {
        calls.push({ url, opts })
        return { ok: true, status: 200, json: async () => ({ result: { created: 3 } }) }
    }
    const demoCtx = {
        document: { getElementById: id => nodes[id] ?? null },
        window: { OC: { requestToken: 'synthetic-token', generateUrl: p => '/nextcloud' + p } },
        fetch: fetchStub,
        t: (_app, text) => text,
        console, JSON,
    }
    vm.runInNewContext(adminDemoScript, demoCtx, { filename: path.join(root, 'js/admin-demo.js') })

    // Ohne Bestaetigung: Klick sendet keinen Request
    btnInstall.handlers.click()
    await tick(); await tick(); await tick()
    assert.equal(calls.length, 0, 'Ohne bestätigte Checkbox darf kein Demo-Request auslöserlich sein.')
    assert.equal(btnInstall.disabled, true, 'Install-Button bleibt deaktiviert ohne Bestätigung.')

    // Bestätigen -> Button aktiv; Klick sendet POST mit confirmed:true + requesttoken
    confirmInstall.checked = true
    confirmInstall.handlers.change()
    assert.equal(btnInstall.disabled, false, 'Nach Bestätigung muss der Install-Button aktiv sein.')
    await btnInstall.handlers.click()
    await tick(); await tick(); await tick()
    const installCall = calls.find(c => c.url.endsWith('/api/admin/demo-pack/install'))
    assert.ok(installCall, 'Install-Request fehlt.')
    assert.equal(installCall.opts.method, 'POST')
    assert.equal(JSON.parse(installCall.opts.body).confirmed, true, 'Request muss confirmed:true senden.')
    assert.equal(installCall.opts.headers.requesttoken, 'synthetic-token', 'CSRF-Token fehlt am Request.')
    assert.equal(confirmInstall.checked, false, 'Checkbox wird nach Erfolg zurückgesetzt.')
    assert.match(statusEl.textContent, /aktiv/, 'Status meldet nach Install "aktiv".')

    // Cleanup analog
    confirmCleanup.checked = true
    confirmCleanup.handlers.change()
    assert.equal(btnCleanup.disabled, false)
    await btnCleanup.handlers.click()
    await tick(); await tick(); await tick()
    assert.ok(calls.some(c => c.url.endsWith('/api/admin/demo-pack/cleanup')), 'Cleanup-Request fehlt.')
    assert.match(statusEl.textContent, /nicht aktiv/, 'Status meldet nach Cleanup "nicht aktiv".')

    // Fehlerpfad: HTTP-Fehler landet als Meldung in der Notice
    demoCtx.fetch = async () => ({ ok: false, status: 403, json: async () => ({ error: 'Keine Berechtigung.' }) })
    confirmInstall.checked = true
    confirmInstall.handlers.change()
    await btnInstall.handlers.click()
    await tick(); await tick(); await tick()
    assert.match(noticeEl.textContent, /Keine Berechtigung/, 'Server-Fehlermeldung muss in der Notice landen.')
    console.log('flzibf admin-demo.js smoke passed')
}
{
    // color-swatches.js: Preset-Palette rendern, Klick setzt Hex-Wert + feuert input/change
    class FakeEvent { constructor(type) { this.type = type } }
    const el = (tag) => ({
        tagName: String(tag).toUpperCase(), children: [], dataset: {}, style: {},
        className: '', type: '', title: '', listeners: {},
        classList: { toggle() {} },
        setAttribute(k, v) { (this.attributes ??= {})[k] = String(v) },
        getAttribute(k) { return (this.attributes ??= {})[k] ?? null },
        addEventListener(t, fn) { this.listeners[t] = fn },
        append(c) { this.children.push(c) },
        querySelectorAll(sel) { return sel === '.bq-color-swatch' ? this.children : [] },
    })
    const input = el('input')
    input.value = '#0082c9'
    input.parentNode = { insertBefore: (wrap) => { input.inserted = wrap } }
    input.dispatchEvent = (ev) => { (input.fired ??= []).push(ev.type); return true }
    const swatchCtx = {
        document: { createElement: (tag) => el(tag) },
        Event: FakeEvent,
        t: (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text),
        console, JSON, Object,
    }
    vm.runInNewContext(colorSwatchesScript, swatchCtx, { filename: path.join(root, 'js/color-swatches.js') })
    const api = swatchCtx.OCA.Flzibf.ColorSwatches
    assert.ok(api, 'OCA.Flzibf.ColorSwatches muss registriert sein.')
    assert.equal(api.PRESETS.length, 8, 'acht Preset-Farben.')
    const wrap = api.attach(input)
    assert.ok(wrap, 'attach() liefert die Swatch-Leiste.')
    assert.equal(wrap.children.length, 8, 'acht Swatch-Buttons gerendert.')
    assert.equal(input.dataset.colorSwatches, '1', 'dataset-Guard gegen Doppel-Render.')
    assert.equal(api.attach(input), wrap, 'attach() ist idempotent.')
    wrap.children[3].listeners.click()
    assert.equal(input.value, '#e8862e', 'Klick auf Swatch setzt den Hex-Wert im Input.')
    assert.deepEqual(input.fired, ['input', 'change'], 'Klick feuert input+change am Input.')
    assert.equal(wrap.children[3].attributes['aria-pressed'], 'true', 'aktiver Swatch ist aria-pressed.')
    console.log('flzibf color-swatches.js smoke passed')
}
console.log('IBF delete instant-DOM-update contracts passed')
console.log('flzibf IBF tab/behavior/view/delete contracts passed')
console.log('flzibf JS suite: all contracts passed')
