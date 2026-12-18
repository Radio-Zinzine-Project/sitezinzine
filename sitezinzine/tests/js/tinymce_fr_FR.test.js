import { parseSync } from '@babel/core'
import { JSDOM } from 'jsdom'
import { readFileSync } from 'node:fs'
import { createRequire } from 'node:module'
import { Script } from 'node:vm'
import { describe, expect, test, vi } from 'vitest'
import expectedKeys from './fixtures/tinymce-fr-FR-keys.json'

// Inventaire anglais de 4.8A.2, indépendant des traductions et de leur ordre.
const require = createRequire(import.meta.url)
const source = readFileSync(require.resolve('../../assets/tinymce/langs/fr-FR.js'), 'utf8')

function register() {
    const addI18n = vi.fn()
    new Script(source, { filename: 'fr-FR.js' }).runInNewContext({ tinymce: { addI18n } })
    expect(addI18n).toHaveBeenCalledTimes(1)
    expect(addI18n).toHaveBeenCalledWith('fr-FR', expect.any(Object))
    return addI18n.mock.calls[0][1]
}

describe('Dictionnaire français TinyMCE', () => {
    test('analyse le script et contrôle les clés littérales avant tout écrasement par JavaScript', () => {
        const { program } = parseSync(source, {
            sourceType: 'script', babelrc: false, configFile: false,
        })
        expect(program.body).toHaveLength(1)
        const call = program.body[0].expression
        expect(call).toMatchObject({
            type: 'CallExpression',
            callee: { object: { name: 'tinymce' }, property: { name: 'addI18n' } },
        })
        const dictionary = call.arguments[1]
        expect(dictionary.type).toBe('ObjectExpression')
        const keys = new Set()
        const normalized = new Map()
        for (const entry of dictionary.properties) {
            // Refuser aussi les clés calculées et les décompositions qui masqueraient un doublon.
            expect(entry).toMatchObject({ type: 'ObjectProperty', computed: false, key: { type: 'StringLiteral' } })
            const key = entry.key.value
            expect(keys.has(key), key).toBe(false)
            expect(normalized.get(key.toLowerCase()), key).toBeUndefined()
            keys.add(key)
            normalized.set(key.toLowerCase(), key)
        }
    })

    test('enregistre une seule fois fr-FR avec les 286 clés exactes, ponctuation comprise', () => {
        expect(expectedKeys).toHaveLength(286)
        expect(new Set(expectedKeys).size).toBe(286)
        expect(Object.keys(register()).sort()).toEqual([...expectedKeys].sort())
    })

    test('fournit une traduction textuelle non vide pour chaque clé', () => {
        for (const [key, value] of Object.entries(register())) {
            expect(typeof value, key).toBe('string')
            expect(value.trim(), key).not.toBe('')
        }
    })

    test('conserve les paramètres des 13 messages et leur multiplicité, même si leur ordre change', () => {
        const translations = register()
        const tokens = text => (text.match(/\{\d+\}/g) ?? []).sort()
        expect(expectedKeys.filter(key => tokens(key).length)).toHaveLength(13)
        for (const key of expectedKeys) {
            expect(tokens(translations[key]), key).toEqual(tokens(key))
        }
    })

    test('distingue les annonces de zéro, une et plusieurs suggestions', () => {
        const translations = register()
        const variants = ['No suggestions', '1 suggestion is available', '{0} suggestions are available']
        const labels = variants.map(key => translations[key].trim())
        expect(new Set(labels).size).toBe(3)
    })

    test('préserve Ctrl+ pour la conversion des raccourcis du presse-papiers', () => {
        const key = expectedKeys.find(key => key.includes('Ctrl+X/C/V'))
        expect(register()[key]).toContain('Ctrl+')
    })

    test('demande le préfixe HTTPS et exclut le préfixe HTTP historique', () => {
        const key = expectedKeys.find(key => key.includes('required https:// prefix?'))
        const message = register()[key]
        expect(message).toContain('https://')
        expect(message).not.toContain('http://')
        expect(message.trim()).toMatch(/\?$/)
    })

    test('décrit la lettre initiale et les caractères autorisés dans une ancre', () => {
        const key = expectedKeys.find(key => key.startsWith('ID should start'))
        const message = register()[key]
        expect(message).toMatch(/(?:commenc|début|premi).*?lettre/i)
        expect(message).toMatch(/chiffre/i)
        expect(message).toMatch(/tirets?\b/i)
        expect(message).toMatch(/\bpoints?\b/i)
        expect(message).toMatch(/deux[-\s]points/i)
        expect(message).toMatch(/tirets?[-\s]bas|soulign|_/i)
        expect(message).not.toMatch(/virgule/i)
    })

    test('documente les licences, la provenance et les empreintes des sources WordPress', () => {
        const notice = source.match(/^\s*\/\*\*[\s\S]*?\*\//)?.[0]
        for (const reference of [
            'TinyMCE 8.12.0', 'Ephox Corporation', 'GPL-2.0-or-later', 'GPL-3.0-or-later',
            'WordPress 6.8', 'GlotPress', '23 avril 2025', 'fr_FR.po', 'class-wp-editor.php',
            'be6ab461eb731e3be12bc62ce3ba1125eca830fa0e7a6ef8327da3bbb163193f',
            '667a5696636966a0b6aed835243d8196e675e2cf5142059919ba0c13a85ad79a',
        ]) {
            expect(notice).toContain(reference)
        }
        expect(notice).toMatch(/origine historique/i)
        expect(source).toMatch(/\/\/ .*Reprises WordPress/)
        expect(source).toMatch(/\/\/ .*Adaptations .*WordPress/)
        expect(source).toMatch(/\/\/ .*Traductions originales/)
        expect(source).toContain('msgctxt "TinyMCE menu"')
        expect(source).toContain('msgid "Bulleted list"')
    })

    test('le moteur TinyMCE installé traduit une clé connue et conserve une clé anglaise absente', () => {
        // Fenêtre privée sans éditeur ni chargement de ressources. Seule l’API média manque à jsdom.
        const dom = new JSDOM('', { runScripts: 'outside-only', url: 'https://example.test/' })
        try {
            dom.window.matchMedia = () => ({ matches: false })
            const context = dom.getInternalVMContext()
            const core = readFileSync(require.resolve('tinymce/tinymce.js'), 'utf8')
            new Script(core, { filename: 'tinymce.js' }).runInContext(context)
            new Script(source, { filename: 'fr-FR.js' }).runInContext(context)
            const i18n = dom.window.tinymce.util.I18n
            i18n.setCode('fr-FR')
            expect(i18n.translate('Undo')).toBe(register().Undo)
            expect(i18n.translate('Undo')).not.toBe('Undo')
            expect(i18n.translate('List Properties')).toBe('List Properties')
        } finally {
            dom.window.close()
        }
    })
})
