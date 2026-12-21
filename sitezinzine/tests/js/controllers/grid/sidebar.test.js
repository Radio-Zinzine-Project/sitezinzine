import { describe, expect, test, vi } from 'vitest'
import * as sidebar from '../../../../assets/controllers/grid/sidebar'
import * as conflicts from '../../../../assets/controllers/grid/conflicts'
import GridController from '../../../../assets/controllers/grid_controller'
import { element, deferred, flushDom, jsonResponse, mountController } from '../../support/dom'

function selectionContext(readonly = false) {
    return {
        currentMode: 'regular', selectedPostit: null, isReadonly: () => readonly,
        emptyStateTarget: element(), sidebarPanelTarget: element(), slotSummaryTarget: element(),
        arbitrationActionsTarget: element(), slotActionsTarget: element(),
        buildSlotSummary: () => '<p>Résumé</p>', loadLinkedDiffusions: vi.fn().mockResolvedValue(),
        buildConflictArbitrationUI: vi.fn(() => '<button>Résoudre</button>'),
        buildArbitrationActions: vi.fn(() => '<button>Déplacer</button>'),
        setEmissionsListHtml: vi.fn(), clearRegularSearch: vi.fn(),
        loadCandidatesForSelectedPostit: vi.fn().mockResolvedValue(),
    }
}

describe('Sélection et données de la sidebar', () => {
    test('une semaine validée reste consultable sans proposer de mutations', async () => {
        const ctx = selectionContext(true)
        const postit = element({ assignedEmissionTitle: 'Émission', hasConflict: 'true' })
        await sidebar.selectSlot(ctx, { currentTarget: postit })
        expect(postit.classList.contains('is-selected')).toBe(true)
        expect(ctx.slotSummaryTarget.textContent).toBe('Résumé')
        expect(ctx.arbitrationActionsTarget.style.display).toBe('none')
        expect(ctx.slotActionsTarget.style.display).toBe('none')
        expect(ctx.loadCandidatesForSelectedPostit).not.toHaveBeenCalled()
        expect(ctx.buildConflictArbitrationUI).not.toHaveBeenCalled()
    })

    test.each([
        [{ isBlocking: 'false', canRestore: 'true' }, 'annulé ou déplacé'],
        [{ slotLocked: 'true' }, 'verrouillé'],
    ])('ghost/verrouillage empêche l’affectation %j', async (data, message) => {
        const ctx = selectionContext(); const previous = element()
        previous.classList.add('is-selected'); ctx.selectedPostit = previous
        await sidebar.selectSlot(ctx, { currentTarget: element(data) })
        expect(previous.classList.contains('is-selected')).toBe(false)
        expect(ctx.setEmissionsListHtml).toHaveBeenCalledWith(expect.stringContaining(message))
        expect(ctx.loadCandidatesForSelectedPostit).not.toHaveBeenCalled()
    })

    test('une sélection active en conflit propose les arbitrages et charge les candidats', async () => {
        const ctx = selectionContext()
        await sidebar.selectSlot(ctx, { currentTarget: element({ hasConflict: 'true', assignedEmissionTitle: 'A' }) })
        expect(ctx.arbitrationActionsTarget.textContent).toBe('Résoudre')
        expect(ctx.slotActionsTarget.style.display).toBe('block')
        expect(ctx.loadCandidatesForSelectedPostit).toHaveBeenCalledOnce()
    })

    test('le ghost recouvert reste une exception distincte de l’émission programmée', () => {
        const postit = element({ hasCoveredGhost: 'true', assignedEmissionTitle: 'Émission actuelle', categoryTitle: 'Catégorie' })
        postit.dataset.coveredGhost = JSON.stringify({ title: '<b>Ancienne</b>', isCancelled: true })
        const ctx = { getStatusLabel: sidebar.getStatusLabel, buildProjectionSummary: () => '', buildConflictSummary: () => '' }
        const root = element(); root.innerHTML = sidebar.buildSlotSummary(ctx, postit)
        expect(root.querySelector('.slot-summary__exception').textContent).toContain('annulée')
        expect(root.querySelector('.slot-summary__exception b')).toBeNull()
        expect(root.querySelector('.slot-summary__section').textContent).toContain('Émission actuelle')
    })

    test('un ancien chargement de groupe ne remplace pas une nouvelle sélection', async () => {
        const request = deferred(); fetch.mockReturnValue(request.promise)
        const postit = element({ draftId: '12' }); const root = element()
        root.innerHTML = '<div data-linked-diffusions-for="12">Chargement</div>'
        const ctx = { selectedPostit: postit, currentMode: 'regular', slotSummaryTarget: root }
        const loading = sidebar.loadLinkedDiffusions.call(ctx)
        ctx.selectedPostit = element({ draftId: '13' })
        request.resolve(jsonResponse({ success: true, assignmentGroupKey: 'ancien', items: [{ label: 'Ancienne émission' }] }))
        await loading
        expect(ctx.selectedPostit.dataset.assignmentGroupKey).toBeUndefined()
        expect(root.textContent).toBe('Chargement')
    })

    test('un groupe chargé rattache la clé et échappe les libellés', async () => {
        fetch.mockResolvedValue(jsonResponse({ success: true, assignmentGroupKey: 'rule_12', items: [{ label: '<img src=x>', startsAt: '2026-10-06 14:00:00' }] }))
        const postit = element({ draftId: '12' }); const root = element()
        root.innerHTML = '<div data-linked-diffusions-for="12"></div>'
        await sidebar.loadLinkedDiffusions.call({ selectedPostit: postit, currentMode: 'regular', slotSummaryTarget: root })
        expect(postit.dataset.assignmentGroupKey).toBe('rule_12')
        expect(root.querySelector('img')).toBeNull()
        expect(root.textContent).toContain('<img src=x>')
    })

    test('une ancienne sélection ne reprend pas la main après le chargement asynchrone des diffusions liées', async () => {
        const ctx = selectionContext()

        const firstRequest = deferred()
        const secondRequest = deferred()

        ctx.loadLinkedDiffusions = vi
            .fn()
            .mockImplementationOnce(() => firstRequest.promise)
            .mockImplementationOnce(() => secondRequest.promise)

        const firstPostit = element({
            assignedEmissionTitle: 'Émission A'
        })

        const secondPostit = element({
            assignedEmissionTitle: 'Émission B'
        })

        const firstSelection = sidebar.selectSlot(ctx, {
            currentTarget: firstPostit
        })

        const secondSelection = sidebar.selectSlot(ctx, {
            currentTarget: secondPostit
        })

        expect(ctx.selectedPostit).toBe(secondPostit)

        secondRequest.resolve()
        await secondSelection

        expect(
            ctx.loadCandidatesForSelectedPostit
        ).toHaveBeenCalledTimes(1)

        ctx.loadCandidatesForSelectedPostit.mockClear()
        ctx.clearRegularSearch.mockClear()

        firstRequest.resolve()
        await firstSelection

        expect(ctx.selectedPostit).toBe(secondPostit)

        expect(
            ctx.clearRegularSearch
        ).not.toHaveBeenCalled()

        expect(
            ctx.loadCandidatesForSelectedPostit
        ).not.toHaveBeenCalled()
    })

    test('un créneau manuel ouvre la sidebar ponctuelle sans charger les candidats réguliers', async () => {
        const ctx = selectionContext()

        ctx.specialEmptyStateTarget = element()
        ctx.specialSidebarPanelTarget = element()
        ctx.specialSlotSummaryTarget = element()
        ctx.buildSpecialSlotSummary = vi.fn(
            () => '<p>Résumé ponctuel</p>'
        )

        const postit = element({
            isManualDraft: 'true',
            assignedEmissionTitle: 'Émission ponctuelle',
            draftType: 'manual_special'
        })

        await sidebar.selectSlot(ctx, {
            currentTarget: postit
        })

        expect(ctx.selectedPostit).toBe(postit)
        expect(postit.classList.contains('is-selected')).toBe(true)

        expect(
            ctx.specialEmptyStateTarget.style.display
        ).toBe('none')

        expect(
            ctx.specialSidebarPanelTarget.style.display
        ).toBe('block')

        expect(
            ctx.buildSpecialSlotSummary
        ).toHaveBeenCalledWith(postit)

        expect(
            ctx.specialSlotSummaryTarget.textContent
        ).toBe('Résumé ponctuel')

        expect(
            ctx.loadLinkedDiffusions
        ).toHaveBeenCalledOnce()

        expect(
            ctx.loadCandidatesForSelectedPostit
        ).not.toHaveBeenCalled()
    })

    test.each([
        [
            {
                isManualDraft: 'true',
                draftType: 'manual_special',
                assignedEmissionTitle: 'Émission spéciale'
            },
            'Non régulière',
            true
        ],
        [
            {
                isManualDraft: 'true',
                draftType: 'manual_live',
                emissionIsAutoGenerated: 'true',
                assignedEmissionTitle: 'Direct'
            },
            'Direct non régulier',
            true
        ],
        [
            {
                isManualDraft: 'true',
                draftType: 'manual_rebroadcast',
                nombreDiffusion: '3',
                assignedEmissionTitle: 'Rediffusion'
            },
            'Rediffusion non régulière 2',
            false
        ],
    ])(
        'le résumé ponctuel distingue correctement les types de programmation %#',
        (data, expectedType, canAddRebroadcasts) => {
            const postit = element({
                startsAt: '2026-10-06 14:00:00',
                endsAt: '2026-10-06 15:00:00',
                categoryTitle: 'Catégorie test',
                draftId: '42',
                ...data
            })

            const ctx = {
                escapeHtml: sidebar.escapeHtml
            }

            const root = element()

            root.innerHTML = sidebar.buildSpecialSlotSummary(
                {
                    escapeHtml: value => String(value)
                        .replaceAll('&', '&amp;')
                        .replaceAll('<', '&lt;')
                        .replaceAll('>', '&gt;')
                        .replaceAll('"', '&quot;')
                        .replaceAll("'", '&#039;')
                },
                postit
            )

            expect(root.textContent).toContain(expectedType)

            expect(
                root.querySelector(
                    '[data-action="click->grid#openRebroadcastModal"]'
                ) !== null
            ).toBe(canAddRebroadcasts)

            expect(
                root.querySelector('[data-linked-diffusions-for="42"]')
            ).not.toBeNull()
        }
    )
})

// Contrat de consultation : le serveur résout les occurrences et leurs liens.
// Le navigateur affiche chaque item, sans rapprochement heuristique supplémentaire.
function consultationContext(readonly = false) {
    const ctx = selectionContext(readonly)
    Object.assign(ctx, {
        specialEmptyStateTarget: element(), specialSidebarPanelTarget: element(),
        specialSlotSummaryTarget: element(), escapeHtml: value => String(value ?? ''),
        getStatusLabel: sidebar.getStatusLabel,
        buildProjectionSummary: () => '',
        buildConflictSummary: postit => conflicts.buildConflictSummary(conflicts, postit),
    })
    ctx.buildSlotSummary = (postit, title) => sidebar.buildSlotSummary(ctx, postit, title)
    ctx.buildSpecialSlotSummary = postit => sidebar.buildSpecialSlotSummary(ctx, postit)
    ctx.specialSidebarPanelTarget.append(ctx.specialSlotSummaryTarget)
    ctx.loadLinkedDiffusions = vi.fn(() => sidebar.loadLinkedDiffusions.call(ctx))
    return ctx
}

const distinctOccurrences = [
    { draftId: 751, diffusionId: null, label: 'Draft seul', startsAt: '2026-10-11 22:00:00' },
    { draftId: null, diffusionId: 1867257, label: 'Diffusion seule', startsAt: '2026-10-11 22:00:00' },
    { draftId: 752, diffusionId: 1867483, label: 'Paire liée', startsAt: '2026-11-04 14:00:00' },
]

describe('Consultation exhaustive du groupe depuis la sidebar (RED)', () => {
    test.each([
        ['régulière non validée', false, false],
        ['régulière validée', false, true],
        ['manuelle non validée', true, false],
        ['manuelle validée', true, true],
    ])('%s : ouvre, consulte et termine le chargement', async (_name, manual, published) => {
        const ctx = consultationContext(published)
        const postit = element({
            ...(published ? { diffusionId: '42' } : { draftId: '42' }),
            isManualDraft: String(manual),
            draftType: published ? 'validated_diffusion' : (manual ? 'manual_special' : 'regular'),
            assignedEmissionTitle: 'Émission du groupe', assignmentGroupKey: 'groupe_test',
        })
        // Isoler le consommateur JS en fournissant les métadonnées que Twig omet actuellement.
        if (manual) {
            const regular = {
                kind: 'regular', sourceType: published ? 'diffusion' : 'draft',
                draftId: published ? null : 41, diffusionId: published ? 41 : null,
                segmentKey: '10_projected_20260911120000', slotId: 10, ruleId: 1,
                categoryTitle: 'Magazine régional', broadcastRank: 1,
                originalStartsAt: '2026-09-10 14:00:00', isProjectedOverride: true, projectionType: 'reschedule',
                startsAt: '2026-09-11 12:00:00', endsAt: '2026-09-11 13:30:00',
                conflictType: 'regular_manual_overlap', conflictSeverity: 'partial',
            }
            Object.assign(postit.dataset, {
                startsAt: '2026-09-11 13:15:00', endsAt: '2026-09-11 14:15:00',
                hasConflict: 'true', conflictType: regular.conflictType, conflictSeverity: regular.conflictSeverity,
                conflictCount: '1', conflictWith: JSON.stringify([regular]),
            })
        }
        const request = deferred()
        fetch.mockReturnValue(request.promise)
        const selection = sidebar.selectSlot(ctx, { currentTarget: postit })
        const panel = manual ? ctx.specialSidebarPanelTarget : ctx.sidebarPanelTarget
        const summary = manual ? ctx.specialSlotSummaryTarget : ctx.slotSummaryTarget

        expect(panel.style.display).toBe('block')
        expect(postit.classList.contains('is-selected')).toBe(true)
        expect.soft(fetch).toHaveBeenCalledOnce()
        expect.soft(summary.textContent).toContain('Chargement des diffusions liées')
        request.resolve(jsonResponse({ success: true, assignmentGroupKey: 'groupe_test', items: distinctOccurrences }))
        await selection

        expect.soft(summary.textContent).not.toContain('Chargement')
        expect.soft(summary.querySelectorAll('.linked-diffusions small')).toHaveLength(3)
        for (const item of distinctOccurrences) {
            expect.soft(Array.from(summary.querySelectorAll('.linked-diffusions strong'))
                .filter(node => node.textContent === item.label)).toHaveLength(1)
        }
        if (fetch.mock.calls.length) {
            const url = String(fetch.mock.calls[0][0])
            expect(url).toContain('42')
            if (published) expect(url).toBe('/admin/diffusions/42/group')
            else expect(url).toBe('/admin/grid-drafts/42/group')
        }
        if (published) expect(ctx.loadCandidatesForSelectedPostit).not.toHaveBeenCalled()
        if (manual) {
            expect(summary.textContent).toContain('Émission du groupe')
            expect(ctx.loadCandidatesForSelectedPostit).not.toHaveBeenCalled()
            const ref = conflicts.parseConflictWith(postit)[0]
            expect(ref).toMatchObject({
                slotId: 10, originalStartsAt: '2026-09-10 14:00:00',
                startsAt: '2026-09-11 12:00:00', endsAt: '2026-09-11 13:30:00',
            })
            const add = summary.querySelector('[data-action="click->grid#openRebroadcastModal"]:enabled')
            expect.soft(Boolean(add), 'Ajout de rediffusions ponctuelles disponible').toBe(!published)
            expect(summary.querySelector('[data-action*="#cancelOccurrence"], [data-action*="#reschedule"]')).toBeNull()
            expect.soft({
                conflit: /conflit|chevauchement/i.test(panel.textContent),
                régulière: panel.textContent.includes(ref.categoryTitle),
                début: panel.textContent.includes('12:00'),
                fin: panel.textContent.includes('13:30'),
            }).toEqual({ conflit: true, régulière: true, début: true, fin: true })
        }
    })

    test('deux sources sans relation et de même ID numérique gardent une identité HTTP différente', async () => {
        fetch.mockImplementation(async () => jsonResponse({ success: true, items: distinctOccurrences }))
        const ctx = consultationContext(true)
        for (const identity of [{ draftId: '42' }, { diffusionId: '42' }]) {
            await sidebar.selectSlot(ctx, {
                currentTarget: element({ ...identity, assignedEmissionTitle: 'Source' }),
            })
        }
        expect(fetch).toHaveBeenCalledTimes(2)
        const urls = fetch.mock.calls.map(([url]) => String(url))
        expect(urls[0]).toBe('/admin/grid-drafts/42/group')
        expect(urls[1]).toBe('/admin/diffusions/42/group')
    })

    test('première diffusion et rediffusion du même groupe affichent les mêmes trois occurrences', async () => {
        fetch.mockImplementation(async () => jsonResponse({ success: true, assignmentGroupKey: 'groupe_test', items: distinctOccurrences }))
        const ctx = consultationContext(true)
        const contents = []
        for (const draftId of ['751', '752']) {
            await sidebar.selectSlot(ctx, { currentTarget: element({ draftId, assignedEmissionTitle: 'Émission' }) })
            contents.push(ctx.slotSummaryTarget.querySelector('.linked-diffusions').textContent)
        }
        expect(fetch.mock.calls.map(([url]) => url)).toEqual([
            '/admin/grid-drafts/751/group', '/admin/grid-drafts/752/group',
        ])
        expect(contents[0]).toBe(contents[1])
        expect(ctx.slotSummaryTarget.querySelectorAll('.linked-diffusions small')).toHaveLength(3)
    })

    test.each([
        ['groupe vide', () => jsonResponse({ success: true, items: [] }), false],
        ['groupe introuvable', () => ({ ...jsonResponse({ success: false, error: 'Introuvable', items: [] }, false), status: 404 }), true],
        ['erreur HTTP', () => ({ ...jsonResponse({ error: 'Erreur serveur' }, false), status: 500 }), true],
        ['JSON invalide', () => ({ ok: true, json: async () => { throw new SyntaxError('JSON invalide') } }), true],
        ['success false', () => jsonResponse({ success: false, error: 'Consultation refusée', items: [] }), true],
        ['erreur réseau', () => Promise.reject(new TypeError('Réseau indisponible')), true],
    ])('%s : termine le chargement et distingue erreur et absence de résultat', async (_name, response, error) => {
        fetch.mockImplementation(async () => response())
        const ctx = consultationContext(true)
        await sidebar.selectSlot(ctx, { currentTarget: element({ draftId: '12', assignedEmissionTitle: 'Émission' }) })
        const root = ctx.slotSummaryTarget.querySelector('.linked-diffusions')
        expect(root.textContent).not.toContain('Chargement')
        if (error) expect(root.textContent).toMatch(/impossible|erreur|introuvable|refusée/i)
        else expect(root.querySelectorAll('small')).toHaveLength(0)
    })

    test('une réponse tardive ne remplace ni la liste ni la clé de la nouvelle sélection', async () => {
        const first = deferred()
        fetch.mockReturnValueOnce(first.promise).mockResolvedValueOnce(jsonResponse({
            success: true, assignmentGroupKey: 'nouveau', items: distinctOccurrences,
        }))
        const ctx = consultationContext(true)
        const oldPostit = element({ draftId: '12', assignedEmissionTitle: 'Ancienne' })
        const newPostit = element({ draftId: '13', assignedEmissionTitle: 'Nouvelle' })
        const oldSelection = sidebar.selectSlot(ctx, { currentTarget: oldPostit })
        await sidebar.selectSlot(ctx, { currentTarget: newPostit })
        const newHtml = ctx.slotSummaryTarget.innerHTML
        first.resolve(jsonResponse({ success: true, assignmentGroupKey: 'ancien', items: [{ label: 'Obsolète' }] }))
        await oldSelection
        expect(ctx.slotSummaryTarget.innerHTML).toBe(newHtml)
        expect(newPostit.dataset.assignmentGroupKey).toBe('nouveau')
        expect(ctx.slotSummaryTarget.textContent).not.toContain('Chargement')
        expect(ctx.slotSummaryTarget.querySelectorAll('.linked-diffusions small')).toHaveLength(3)
    })
})

describe('RM17 — superposition totale', () => {
    test.each([['brouillon', false], ['publication', true]])('%s — aller et retour depuis les cartes', async (_, published) => {
        const shared = {
            startsAt: '2026-09-11 12:00:00', endsAt: '2026-09-11 13:30:00',
            conflictType: 'regular_manual_overlap', conflictSeverity: 'total', broadcastRank: 1,
            sourceType: published ? 'diffusion' : 'draft',
        }
        const regular = {
            ...shared, kind: 'regular', categoryTitle: 'Magazine régional', slotId: 42, ruleId: 1,
            segmentKey: '42_projected_20260911120000', originalStartsAt: '2026-09-10 14:00:00',
            isProjectedOverride: true, projectionType: 'reschedule',
            draftId: published ? null : 41, diffusionId: published ? 41 : null,
        }
        const manual = {
            ...shared, kind: 'manual', categoryTitle: 'Reportages', title: 'Les vendanges',
            draftId: published ? null : 42, diffusionId: published ? 42 : null,
            draftType: published ? 'validated_diffusion' : 'manual_special',
        }
        // Comme dans Twig, la source publiée conserve le marqueur manuel mais aucun draftId.
        function postit(ref, other) {
            const node = element({
                startsAt: ref.startsAt, endsAt: ref.endsAt, categoryTitle: ref.categoryTitle,
                broadcastRank: '1', draftId: ref.draftId ?? '', diffusionId: ref.diffusionId ?? '',
                assignedEmissionTitle: ref.title ?? 'Le territoire', slotLocked: 'false', isBlocking: 'true',
                hasConflict: 'true', conflictType: ref.conflictType, conflictSeverity: ref.conflictSeverity,
                conflictCount: '1', conflictWith: JSON.stringify([other]), action: 'click->grid#selectSlot',
                ...(ref.kind === 'manual'
                    ? { isManualDraft: 'true', draftType: ref.draftType, assignmentGroupKey: 'manual_42', nombreDiffusion: '1' }
                    : { slotId: ref.slotId, segmentKey: ref.segmentKey, originalStartsAt: ref.originalStartsAt,
                        isProjectedOverride: 'true', projectionType: ref.projectionType, ruleId: ref.ruleId }),
            })
            node.className = 'postit postit--conflict'
            node.draggable = ref.kind === 'regular'
            return node.outerHTML
        }
        const { controller: grid, root } = await mountController('grid', GridController, `
            <div data-controller="grid" data-grid-readonly-value="${published}" data-grid-week-start-value="2026-09-08">
              <button data-grid-target="modeRegularBtn"></button><button data-grid-target="modeSpecialBtn"></button>
              <aside class="sidebar">
                <section data-grid-target="regularPanel">
                  <div data-grid-target="emptyState"></div><div data-grid-target="sidebarPanel">
                    <div data-grid-target="slotSummary"></div><div data-grid-target="arbitrationActions"></div>
                    <div data-grid-target="slotActions"></div></div><div data-grid-target="emissionsList"></div>
                </section>
                <section data-grid-target="specialPanel">
                  <button data-grid-target="specialShowAllBtn"></button><div data-grid-target="specialStatus"></div>
                  <div data-grid-target="specialEmptyState"></div><div data-grid-target="specialSidebarPanel">
                    <div data-grid-target="specialSlotSummary"></div></div><div data-grid-target="emissionsList"></div>
                  <div data-grid-target="trashZone"></div>
                </section>
              </aside>
              <div class="grid-area"><div class="schedule-grid" data-slot-minutes="15" data-slot-height="14"
                data-day-slots="96" data-break-start="4" data-break-end="26" data-break-height="28">
                <div class="day-col" data-grid-target="day" data-day-index="3">
                  ${postit(regular, manual)}${postit(manual, regular)}
                </div>
              </div></div>
            </div>`)
        const [first, second] = root.querySelectorAll('.postit')
        const groupUrl = id => `/admin/${published ? 'diffusions' : 'grid-drafts'}/${id}/group`
        fetch.mockImplementation(async url => jsonResponse({
            success: true, items: url === groupUrl(42) ? [{ label: 'Passage manuel', startsAt: manual.startsAt }] : [],
        }))
        const mutation = /#(arbitrate|reschedule|cancel|clearReschedule|submitCustom|toggleCustom|openRebroadcast|delete|move|remove)/i
        function checkSelection(target, mode, panel) {
            expect(grid.selectedPostit).toBe(target)
            expect(grid.currentMode).toBe(mode)
            expect(Array.from(root.querySelectorAll('.postit.is-selected'))).toEqual([target])
            expect(panel.style.display).not.toBe('none')
            expect(fetch.mock.calls.every(([, options]) => (options?.method ?? 'GET').toUpperCase() === 'GET')).toBe(true)
            if (published) {
                expect([first.draggable, second.draggable]).toEqual([false, false])
                expect(Array.from(panel.querySelectorAll('[data-action]:not(:disabled)'))
                    .filter(el => mutation.test(el.dataset.action))).toEqual([])
                expect(fetch.mock.calls.some(([url]) => String(url).includes('/grid-drafts/'))).toBe(false)
            }
        }
        async function selectOther(panel, ref) {
            const card = Array.from(panel.querySelectorAll('.conflict-card'))
                .find(el => el.textContent.includes(ref.categoryTitle))
            expect(card, 'Carte de ' + ref.categoryTitle).toBeDefined()
            const actions = Array.from(card.querySelectorAll('[data-action]:not(:disabled)'))
            if (ref.kind === 'manual') {
                expect.soft(actions.filter(el => mutation.test(el.dataset.action)).map(el => el.dataset.action)).toEqual([])
            }
            // Exercer le contrôle rendu, sans appeler de méthode de sélection hypothétique.
            const control = [card, ...actions].find(el => el.dataset.action && !mutation.test(el.dataset.action))
            expect(control, 'Accès depuis la carte de ' + ref.categoryTitle).toBeDefined()
            control.click()
            await flushDom()
        }

        first.click()
        await flushDom()
        checkSelection(first, 'regular', grid.regularPanelTarget)
        expect(grid.regularPanelTarget.textContent).toContain(regular.categoryTitle)
        expect(fetch.mock.calls.map(([url]) => url)).toContain(groupUrl(41))
        await selectOther(grid.regularPanelTarget, manual)
        checkSelection(second, 'special', grid.specialPanelTarget)
        expect(grid.specialSlotSummaryTarget.textContent).toContain(manual.title)
        expect(grid.specialSlotSummaryTarget.textContent).toContain('Passage manuel')
        expect(fetch.mock.calls.map(([url]) => url)).toContain(groupUrl(42))
        if (!published) {
            expect(second.draggable).toBe(true)
            expect(second.dataset.source).toBe('grid')
            expect(grid.specialSlotSummaryTarget.querySelector('[data-action*="#openRebroadcastModal"]:enabled')).not.toBeNull()
        }
        await selectOther(grid.specialPanelTarget, regular)
        checkSelection(first, 'regular', grid.regularPanelTarget)
        expect(grid.regularPanelTarget.textContent).toContain(regular.categoryTitle)
        expect(grid.regularPanelTarget.textContent).toContain(manual.categoryTitle)
        expect(grid.selectedPostit.dataset.originalStartsAt).toBe(regular.originalStartsAt)
        if (!published) {
            expect(grid.arbitrationActionsTarget.querySelector('[data-action*="#clearReschedule"]:enabled')).not.toBeNull()
        }
    })
})
