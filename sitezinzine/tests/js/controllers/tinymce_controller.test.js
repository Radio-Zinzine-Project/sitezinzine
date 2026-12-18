import { beforeEach, describe, expect, test, vi } from 'vitest'
import tinymce from 'tinymce'
import TinymceController from '../../../assets/controllers/tinymce_controller'
import { deferred, flushDom, mountController } from '../support/dom'

vi.mock('tinymce', () => ({
    default: { get: vi.fn(), init: vi.fn(), remove: vi.fn() },
}))

// L’enregistrement des extensions appartient à TinyMCE, hors de ces tests.
vi.mock('tinymce/themes/silver', () => ({}))
vi.mock('tinymce/icons/default', () => ({}))
vi.mock('tinymce/plugins/advlist', () => ({}))
vi.mock('tinymce/plugins/autolink', () => ({}))
vi.mock('tinymce/plugins/lists', () => ({}))
vi.mock('tinymce/plugins/link', () => ({}))
vi.mock('tinymce/plugins/image', () => ({}))
vi.mock('tinymce/plugins/charmap', () => ({}))
vi.mock('tinymce/plugins/preview', () => ({}))
vi.mock('tinymce/plugins/anchor', () => ({}))
vi.mock('tinymce/plugins/pagebreak', () => ({}))
vi.mock('tinymce/plugins/searchreplace', () => ({}))
vi.mock('tinymce/plugins/wordcount', () => ({}))
vi.mock('tinymce/plugins/visualblocks', () => ({}))
vi.mock('tinymce/plugins/visualchars', () => ({}))
vi.mock('tinymce/plugins/code', () => ({}))
vi.mock('tinymce/plugins/fullscreen', () => ({}))
vi.mock('tinymce/plugins/insertdatetime', () => ({}))
vi.mock('tinymce/plugins/media', () => ({}))
vi.mock('tinymce/plugins/nonbreaking', () => ({}))
vi.mock('tinymce/plugins/save', () => ({}))
vi.mock('tinymce/plugins/table', () => ({}))
vi.mock('tinymce/plugins/directionality', () => ({}))
vi.mock('tinymce/plugins/emoticons', () => ({}))

beforeEach(() => {
    vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] })
    tinymce.get.mockReset()
    tinymce.init.mockReset()
    tinymce.remove.mockReset()
})

describe('Montage du champ de texte riche', () => {
    test('diffère le montage et conserve l’identifiant du champ attendu', async () => {
        const { root } = await mountController('tinymce', TinymceController, `
            <form>
                <textarea id="autre-champ"></textarea>
                <div data-controller="tinymce"><textarea id="description"></textarea></div>
            </form>
        `)
        const textarea = root.querySelector('textarea')

        expect(tinymce.init).not.toHaveBeenCalled()
        vi.advanceTimersByTime(0)

        expect(textarea.id).toBe('description')
        expect(tinymce.init).toHaveBeenCalledOnce()
        expect(tinymce.init).toHaveBeenCalledWith(expect.objectContaining({ target: textarea }))
    })

    test('attribue un identifiant à un champ qui en est dépourvu', async () => {
        const { root } = await mountController('tinymce', TinymceController,
            '<div data-controller="tinymce"><textarea></textarea></div>')
        const textarea = root.querySelector('textarea')
        expect(textarea.id).toBe('')

        vi.advanceTimersByTime(0)

        expect(textarea.id).not.toBe('')
        expect(tinymce.get).toHaveBeenCalledWith(textarea.id)
        expect(tinymce.init).toHaveBeenCalledWith(expect.objectContaining({ target: textarea }))
    })

    test('ne monte pas l’éditeur sans champ de texte', async () => {
        vi.spyOn(console, 'warn').mockImplementation(() => {})
        await mountController('tinymce', TinymceController, '<div data-controller="tinymce"></div>')

        vi.advanceTimersByTime(0)

        expect(tinymce.init).not.toHaveBeenCalled()
    })

    test('retire l’instance déjà associée au champ avant le nouveau montage', async () => {
        const existing = { id: 'description' }
        tinymce.get.mockReturnValueOnce(existing)
        await mountController('tinymce', TinymceController,
            '<div data-controller="tinymce"><textarea id="description"></textarea></div>')

        vi.advanceTimersByTime(0)

        expect(tinymce.get).toHaveBeenCalledWith('description')
        expect(tinymce.remove).toHaveBeenCalledExactlyOnceWith(existing)
        expect(tinymce.init).toHaveBeenCalledOnce()
        expect(tinymce.remove).toHaveBeenCalledBefore(tinymce.init)
    })
})

describe('Options transmises à TinyMCE', () => {
    const frenchLanguage = {
        language: 'fr-FR',
        language_url: '/build/langs/fr-FR.js',
    }

    test('configure les ressources locales, la langue et les outils éditoriaux', async () => {
        await mountController('tinymce', TinymceController,
            '<div data-controller="tinymce"><textarea id="description"></textarea></div>')
        vi.advanceTimersByTime(0)

        const [options] = tinymce.init.mock.calls[0]
        expect(options).toMatchObject({
            base_url: '/build',
            skin_url: '/build/skins/ui/oxide',
            suffix: '.min',
            ...frenchLanguage,
            license_key: 'gpl',
            plugins: expect.arrayContaining(['lists', 'link', 'image', 'media', 'table', 'code', 'preview']),
            relative_urls: false,
            remove_script_host: true,
            convert_urls: true,
            document_base_url: window.location.origin + '/',
            automatic_uploads: true,
            file_picker_types: 'image',
            images_upload_handler: expect.any(Function),
        })
        expect(options.toolbar.split(/\s+/)).toEqual(expect.arrayContaining([
            'bold', 'italic', 'underline', 'bullist', 'numlist', 'link', 'image', 'media', 'table', 'code', 'preview',
        ]))
    })

    test.each([
        { name: 'formulaires sans surcharge', styles: [], bodyClass: 'page-content' },
        { name: 'création de page', styles: ['/build/app.css'], bodyClass: 'page-content' },
        { name: 'création publique d’annonce', styles: ['/build/app.css'], bodyClass: 'richtext' },
        {
            name: 'édition administrative d’annonce',
            styles: ['/build/annonce_show.css'],
            css: '',
            richtextCss: '/build/annonce_show.css',
            bodyClass: 'richtext',
            uploadUrl: '/admin/tinymce/upload',
        },
    ])('applique les styles de $name', async ({ styles, bodyClass, css = styles[0], richtextCss, uploadUrl }) => {
        const baseStyle = css ? `data-tinymce-css-value="${css}"` : ''
        const richtextStyle = richtextCss ? `data-tinymce-richtext-css-value="${richtextCss}"` : ''
        const upload = uploadUrl ? `data-tinymce-upload-url-value="${uploadUrl}"` : ''
        const body = bodyClass === 'richtext' ? 'data-tinymce-body-class-value="richtext"' : ''
        await mountController('tinymce', TinymceController,
            `<div data-controller="tinymce" ${baseStyle} ${richtextStyle} ${body} ${upload}><textarea></textarea></div>`)
        vi.advanceTimersByTime(0)

        const [options] = tinymce.init.mock.calls[0]
        expect(options).toMatchObject(frenchLanguage)
        expect(options.body_class).toBe(bodyClass)
        expect(options.content_css).toEqual([
            ...styles,
            expect.stringMatching(/^https:\/\/fonts\.googleapis\.com\/css2\?family=Montserrat:[^&]+&family=Montserrat\+Alternates:/),
        ])
    })
})

describe('Cycle de vie du champ de texte riche', () => {
    const markup = '<form><div data-controller="tinymce"><textarea id="description"></textarea></div></form>'

    test('retire l’éditeur et ses écouteurs à chaque déconnexion et remonte à la reconnexion', async () => {
        const { application, controller, root } = await mountController('tinymce', TinymceController, markup)
        const form = root.closest('form')
        const removeFormListener = vi.spyOn(form, 'removeEventListener')
        const removeRootListener = vi.spyOn(root, 'removeEventListener')
        const removeDocumentListener = vi.spyOn(document, 'removeEventListener')
        const triggerSave = vi.fn()
        vi.stubGlobal('tinymce', { triggerSave })

        for (let cycle = 1; cycle <= 2; cycle++) {
            vi.advanceTimersByTime(0)
            expect(tinymce.init).toHaveBeenCalledTimes(cycle)
            form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }))
            expect(triggerSave).toHaveBeenCalledTimes(cycle)
            const editor = { id: 'description' }
            tinymce.get.mockReturnValueOnce(editor)
            const { onSubmit, reloadEditor, beforeCache } = controller

            root.remove()
            await flushDom()
            expect(application.getControllerForElementAndIdentifier(root, 'tinymce')).toBeNull()
            expect(tinymce.remove).toHaveBeenCalledTimes(cycle)
            expect(tinymce.remove).toHaveBeenLastCalledWith(editor)
            expect(removeFormListener).toHaveBeenCalledWith('submit', onSubmit)
            expect(removeRootListener).toHaveBeenCalledWith('tinymce:reload', reloadEditor)
            expect(removeDocumentListener).toHaveBeenCalledWith('turbo:before-cache', beforeCache)

            const lookups = tinymce.get.mock.calls.length
            root.dispatchEvent(new Event('tinymce:reload'))
            document.dispatchEvent(new Event('turbo:before-cache'))
            form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }))
            expect(tinymce.get).toHaveBeenCalledTimes(lookups)
            expect(tinymce.init).toHaveBeenCalledTimes(cycle)
            expect(triggerSave).toHaveBeenCalledTimes(cycle)

            form.append(root)
            await flushDom()
            expect(application.getControllerForElementAndIdentifier(root, 'tinymce')).toBe(controller)
        }

        vi.advanceTimersByTime(0)
        form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }))
        expect(triggerSave).toHaveBeenCalledTimes(3)
        const lookups = tinymce.get.mock.calls.length
        root.dispatchEvent(new Event('tinymce:reload'))
        document.dispatchEvent(new Event('turbo:before-cache'))
        expect(tinymce.init).toHaveBeenCalledTimes(4)
        expect(tinymce.get).toHaveBeenCalledTimes(lookups + 2)
    })

    test('retire l’éditeur avant la mise en cache Turbo et le réinitialise au rechargement', async () => {
        const { root } = await mountController('tinymce', TinymceController, markup)
        const textarea = root.querySelector('textarea')
        vi.advanceTimersByTime(0)

        for (let cycle = 1; cycle <= 2; cycle++) {
            const editor = { id: textarea.id }
            tinymce.get.mockReturnValueOnce(editor)
            document.dispatchEvent(new Event('turbo:before-cache'))
            expect(tinymce.remove).toHaveBeenCalledTimes(cycle)
            expect(tinymce.remove).toHaveBeenLastCalledWith(editor)
            expect(tinymce.init).toHaveBeenCalledTimes(cycle)

            root.dispatchEvent(new Event('tinymce:reload'))
            expect(tinymce.init).toHaveBeenCalledTimes(cycle + 1)
            expect(tinymce.init).toHaveBeenLastCalledWith(expect.objectContaining({ target: textarea }))
        }
    })

    test('seul le contrôleur du formulaire de remplacement répond après navigation', async () => {
        const { application, controller, root } = await mountController('tinymce', TinymceController, markup)
        const next = root.cloneNode(true)
        next.querySelector('textarea').id = 'nouvelle-description'
        vi.advanceTimersByTime(0)

        root.replaceWith(next)
        await flushDom()
        expect(application.getControllerForElementAndIdentifier(root, 'tinymce')).toBeNull()
        const nextController = application.getControllerForElementAndIdentifier(next, 'tinymce')
        expect(nextController).not.toBeNull()
        expect(nextController).not.toBe(controller)
        vi.advanceTimersByTime(0)

        tinymce.get.mockClear()
        tinymce.init.mockClear()
        root.dispatchEvent(new Event('tinymce:reload'))
        document.dispatchEvent(new Event('turbo:before-cache'))
        next.dispatchEvent(new Event('tinymce:reload'))

        expect(tinymce.get.mock.calls).toEqual([['nouvelle-description'], ['nouvelle-description']])
        expect(tinymce.init).toHaveBeenCalledExactlyOnceWith(expect.objectContaining({
            target: next.querySelector('textarea'),
        }))
    })

    test('ignore un montage différé après déconnexion et permet une nouvelle connexion', async () => {
        const { application, root } = await mountController('tinymce', TinymceController, markup)
        const form = root.closest('form')
        expect(tinymce.init).not.toHaveBeenCalled()

        root.remove()
        await flushDom()
        expect(application.getControllerForElementAndIdentifier(root, 'tinymce')).toBeNull()

        vi.advanceTimersByTime(0)
        expect.soft(tinymce.init).not.toHaveBeenCalled()
        tinymce.init.mockClear()

        form.append(root)
        await flushDom()
        expect(application.getControllerForElementAndIdentifier(root, 'tinymce')).not.toBeNull()
        vi.advanceTimersByTime(0)
        expect(tinymce.init).toHaveBeenCalledExactlyOnceWith(expect.objectContaining({
            target: root.querySelector('textarea'),
        }))
    })

    test('remplace une instance déjà enregistrée dont le montage est encore en cours', async () => {
        const pending = deferred()
        const first = { id: 'description' }
        const replacement = { id: 'description' }
        tinymce.init.mockReturnValueOnce(pending.promise).mockResolvedValueOnce([replacement])
        const { root, application } = await mountController('tinymce', TinymceController, markup)
        vi.advanceTimersByTime(0)
        expect(tinymce.init).toHaveBeenCalledOnce()

        // TinyMCE 7.9.1 enregistre l’instance avant la fin du chargement. La
        // promesse contrôle ici la notification de fin, pas le registre interne.
        tinymce.get.mockReturnValueOnce(first)
        root.dispatchEvent(new Event('tinymce:reload'))
        expect(tinymce.remove).toHaveBeenCalledExactlyOnceWith(first)
        expect(tinymce.init).toHaveBeenCalledTimes(2)
        expect(tinymce.remove.mock.invocationCallOrder[0]).toBeLessThan(tinymce.init.mock.invocationCallOrder[1])

        tinymce.get.mockReturnValueOnce(replacement)
        root.remove()
        await flushDom()
        expect(application.getControllerForElementAndIdentifier(root, 'tinymce')).toBeNull()
        expect(tinymce.remove.mock.calls).toEqual([[first], [replacement]])

        pending.resolve([first])
        await pending.promise
        await flushDom()
        expect(tinymce.init).toHaveBeenCalledTimes(2)
        expect(tinymce.remove).toHaveBeenCalledTimes(2)
    })
})

describe('Synchronisation du contenu éditorial', () => {
    test('demande la sauvegarde lors des modifications successives', async () => {
        await mountController('tinymce', TinymceController,
            '<div data-controller="tinymce"><textarea></textarea></div>')
        vi.advanceTimersByTime(0)

        const listeners = new Map()
        const editor = {
            save: vi.fn(),
            on: vi.fn((events, callback) => {
                for (const event of events.split(/\s+/)) listeners.set(event, callback)
            }),
        }
        const [options] = tinymce.init.mock.calls[0]
        options.setup(editor)

        expect(listeners.has('change')).toBe(true)
        expect(listeners.has('keyup')).toBe(true)
        expect(editor.save).not.toHaveBeenCalled()
        for (const [index, event] of ['change', 'keyup', 'change', 'keyup'].entries()) {
            listeners.get(event)(new Event(event))
            expect(editor.save).toHaveBeenCalledTimes(index + 1)
        }
    })

    test.each([
        { name: 'avec le global TinyMCE', globalAvailable: true },
        { name: 'sans le global TinyMCE', globalAvailable: false },
    ])('laisse le formulaire se soumettre normalement $name', async ({ globalAvailable }) => {
        const triggerSave = vi.fn()
        vi.stubGlobal('tinymce', globalAvailable ? { triggerSave } : undefined)
        const { root } = await mountController('tinymce', TinymceController, `
            <form><div data-controller="tinymce"><textarea></textarea></div></form>
            <form id="other-form"></form>
        `)
        vi.advanceTimersByTime(0)

        const form = root.closest('form')
        const observedSubmit = vi.fn()
        form.addEventListener('submit', observedSubmit)
        const submit = vi.spyOn(form, 'submit').mockImplementation(() => {})
        const requestSubmit = vi.spyOn(form, 'requestSubmit').mockImplementation(() => {})

        const other = document.getElementById('other-form')
        expect(other.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }))).toBe(true)
        expect(triggerSave).not.toHaveBeenCalled()

        const event = new Event('submit', { bubbles: true, cancelable: true })
        expect(form.dispatchEvent(event)).toBe(true)
        expect(event.defaultPrevented).toBe(false)
        expect(triggerSave).toHaveBeenCalledTimes(globalAvailable ? 1 : 0)
        expect(observedSubmit).toHaveBeenCalledExactlyOnceWith(event)
        expect(submit).not.toHaveBeenCalled()
        expect(requestSubmit).not.toHaveBeenCalled()
    })

    test('transmet le champ avec son HTML éditorial initial intact', async () => {
        const initialHtml = '<p>Écouter <strong>l’émission</strong> dans <a href="/archives">les archives</a>.</p>'
        const { root } = await mountController('tinymce', TinymceController,
            `<div data-controller="tinymce"><textarea>${initialHtml}</textarea></div>`)
        const textarea = root.querySelector('textarea')
        expect(textarea.value).toBe(initialHtml)
        tinymce.init.mockImplementationOnce(({ target }) => {
            expect(target).toBe(textarea)
            expect(target.value).toBe(initialHtml)
        })

        vi.advanceTimersByTime(0)

        expect(tinymce.init).toHaveBeenCalledOnce()
        expect(textarea.value).toBe(initialHtml)
    })
})

describe('Téléversement d’images depuis le champ éditorial', () => {
    const bytes = new Uint8Array([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a])
    const filename = 'illustration-synthetique.png'

    async function startUpload(endpoint) {
        const xhr = { open: vi.fn(), send: vi.fn(), withCredentials: false }
        vi.stubGlobal('XMLHttpRequest', class {
            constructor() {
                return xhr
            }
        })
        const uploadUrl = endpoint === undefined ? '' : `data-tinymce-upload-url-value="${endpoint}"`
        await mountController('tinymce', TinymceController,
            `<div data-controller="tinymce" ${uploadUrl}><textarea></textarea></div>`)
        vi.advanceTimersByTime(0)

        const [options] = tinymce.init.mock.calls[0]
        const blob = new Blob([bytes], { type: 'image/png' })
        const upload = options.images_upload_handler({
            blob: () => blob,
            filename: () => filename,
        })

        // Observer les deux issues avant de simuler la réponse du serveur.
        const outcome = { status: 'pending' }
        upload.then(
            value => Object.assign(outcome, { status: 'resolved', value }),
            () => Object.assign(outcome, { status: 'rejected' }),
        )
        return {
            xhr, upload, outcome,
            respond(status, responseText) {
                Object.assign(xhr, { status, responseText })
                xhr.onload()
            },
        }
    }

    test.each([
        ['administratif par défaut', undefined, '/admin/tinymce/upload', 200],
        ['public explicite', '/tinymce/upload', '/tinymce/upload', 201],
        ['administratif explicite', '/admin/tinymce/upload', '/admin/tinymce/upload', 299],
    ])('envoie le fichier vers l’endpoint %s et restitue son URL', async (_label, endpoint, expectedUrl, status) => {
        const { xhr, upload, respond } = await startUpload(endpoint)
        const location = '/uploads/tinymce/illustration-synthetique-a1b2c3.png'
        respond(status, JSON.stringify({ location }))
        await expect(upload).resolves.toBe(location)

        expect(xhr.open).toHaveBeenCalledExactlyOnceWith('POST', expectedUrl)
        expect(xhr.withCredentials).toBe(true)
        expect(xhr.send).toHaveBeenCalledExactlyOnceWith(expect.any(FormData))
        const [formData] = xhr.send.mock.calls[0]
        const file = formData.get('file')
        expect(file).toBeInstanceOf(File)
        expect(file.name).toBe(filename)
        expect(file.type).toBe('image/png')
        const buffer = await new Promise((resolve, reject) => {
            const reader = new FileReader()
            reader.onload = () => resolve(reader.result)
            reader.onerror = () => reject(reader.error)
            reader.readAsArrayBuffer(file)
        })
        expect(new Uint8Array(buffer)).toEqual(bytes)
    })

    test.each([199, 300, 400, 403, 500])('rejette une réponse HTTP %i', async (status) => {
        const { upload, respond } = await startUpload()
        respond(status, '{"location":"/uploads/tinymce/illustration.png"}')
        await expect(upload).rejects.toBeDefined()
    })

    test.each([
        ['JSON invalide', '{'],
        ['location absente', '{}'],
        ['location vide', '{"location":""}'],
        ['location nulle', '{"location":null}'],
    ])('rejette une réponse de succès avec %s', async (_label, response) => {
        const { upload, respond } = await startUpload()
        respond(200, response)
        await expect(upload).rejects.toBeDefined()
    })

    test('rejette le téléversement en cas d’erreur réseau', async () => {
        const { xhr, upload } = await startUpload()
        xhr.onerror()
        await expect(upload).rejects.toBeDefined()
    })

    test.each([
        ['un JSON nul', 'null'],
        ['un nombre comme location', '{"location":123}'],
        ['un booléen comme location', '{"location":true}'],
        ['un objet comme location', '{"location":{}}'],
        ['un tableau comme location', '{"location":[]}'],
    ])('rejette explicitement %s sans exception dans le callback', async (_label, response) => {
        const { outcome, respond } = await startUpload()
        let callbackError
        try {
            respond(200, response)
        } catch (error) {
            callbackError = error.name
        }
        await flushDom()

        expect({ callbackError, outcome }).toEqual({
            callbackError: undefined,
            outcome: { status: 'rejected' },
        })
    })
})
