import { describe, expect, test, vi } from 'vitest'
import * as drafts from '../../../../assets/controllers/grid/drafts'
import { element, jsonResponse, mockNavigation, flushDom } from '../../support/dom'

function draftContext(data = {}) {
    return {
        dragged: element({ source: 'grid', isManualDraft: 'true', draftId: '42', startsAt: '2026-10-07 14:00:00', ...data }),
        currentMode: 'special', hasTrashZoneTarget: false,
        canDropInTrash: drafts.canDropInTrash,
        getStartsAtFromDrop: () => '2026-10-08 15:00:00',
        saveCurrentMode: vi.fn(), saveScrollTarget: vi.fn(),
    }
}

describe('Déplacements et suppressions des drafts', () => {
    test('la corbeille accepte seulement les drafts manuels de grille en mode ponctuel', () => {
        const ctx = draftContext()
        expect(drafts.canDropInTrash.call(ctx)).toBe(true)
        ctx.currentMode = 'regular'
        expect(drafts.canDropInTrash.call(ctx)).toBe(false)
        ctx.currentMode = 'special'; ctx.dragged.dataset.isManualDraft = 'false'
        expect(drafts.canDropInTrash.call(ctx)).toBe(false)
    })

    test('un déplacement sauvegarde la position et attend la confirmation serveur', async () => {
        const navigation = mockNavigation(); const ctx = draftContext()
        fetch.mockResolvedValue(jsonResponse({ success: true }))
        await drafts.moveManualDraftFromDrop.call(ctx, element(), 60)
        expect(fetch.mock.calls[0][0]).toBe('/admin/grid-drafts/move')
        expect(Object.fromEntries(fetch.mock.calls[0][1].body)).toEqual({ draftId: '42', startsAt: '2026-10-08 15:00:00' })
        expect(ctx.saveScrollTarget).toHaveBeenCalledWith('2026-10-08 15:00:00')
        expect(navigation.reload).toHaveBeenCalledOnce()
    })

    test('un chevauchement refusé conserve le draft et ne navigue pas', async () => {
        const navigation = mockNavigation(); const ctx = draftContext()
        fetch.mockResolvedValue(jsonResponse({ success: false, error: 'Chevauchement' }, false))
        await drafts.moveManualDraftFromDrop.call(ctx, element(), 60)
        expect(window.alert).toHaveBeenCalledWith('Chevauchement')
        expect(navigation.reload).not.toHaveBeenCalled()
        expect(ctx.dragged.dataset.startsAt).toBe('2026-10-07 14:00:00')
    })

    test('une suppression confirmée dans un groupe recharge la semaine après succès', async () => {
        const navigation = mockNavigation()
        const ctx = draftContext({ assignmentGroupKey: 'rule_1' })
        fetch.mockResolvedValue(jsonResponse({ success: true }))
        const action = drafts.dropOnTrash.call(ctx, { preventDefault: vi.fn() })
        expect(fetch).not.toHaveBeenCalled()
        document.querySelector('[data-delete-mode="single"]').click()
        await action
        expect(fetch.mock.calls[0][0]).toBe('/admin/grid-drafts/delete')
        expect(JSON.parse(fetch.mock.calls[0][1].body)).toEqual({ draftId: '42', deleteMode: 'single' })
        expect(navigation.reload).toHaveBeenCalledOnce()
    })

    test('la suppression groupée en conflit mixte cible le brouillon déplacé', async () => {
        const navigation = mockNavigation()
        const ctx = draftContext({
            draftId: '42', draftType: 'manual_special', assignmentGroupKey: 'manual_42',
            nombreDiffusion: '1', broadcastRank: '1', duration: '30',
            startsAt: '2026-10-07 11:00:00', endsAt: '2026-10-07 11:30:00',
            hasConflict: 'true', conflictType: 'regular_manual_overlap', conflictSeverity: 'contained',
            conflictCount: '1', conflictWith: JSON.stringify([{
                kind: 'regular', sourceType: 'draft', draftId: 73, slotId: 8,
                startsAt: '2026-10-07 10:00:00', endsAt: '2026-10-07 11:30:00',
                conflictType: 'regular_manual_overlap', conflictSeverity: 'contained',
            }]),
        })
        ctx.selectedPostit = element({ draftId: '73', slotId: '8' })
        ctx.dragged.className = 'postit postit--conflict'
        document.body.append(ctx.selectedPostit, ctx.dragged)
        fetch.mockResolvedValue(jsonResponse({ success: true, draftId: 42, deleteMode: 'group', deletedCount: 1 }))

        const action = drafts.dropOnTrash.call(ctx, { preventDefault: vi.fn() })
        expect(fetch).not.toHaveBeenCalled()
        const choice = document.querySelector('[role="dialog"] [data-delete-mode="group"]')
        expect(choice.textContent.trim()).toBe('Supprimer la 1re diffusion et toutes les rediffs')
        choice.click()
        await action

        expect(fetch).toHaveBeenCalledOnce()
        const [url, options] = fetch.mock.calls[0]
        expect([options.method, url]).toEqual(['POST', '/admin/grid-drafts/delete'])
        expect(JSON.parse(options.body)).toEqual({ draftId: '42', deleteMode: 'group' })
        expect(window.alert).not.toHaveBeenCalled()
        expect(ctx.saveCurrentMode).toHaveBeenCalledOnce()
        expect(ctx.saveScrollTarget).toHaveBeenCalledWith('2026-10-07 11:00:00')
        expect(navigation.reload).toHaveBeenCalledOnce()
    })

    test('un refus serveur de suppression conserve le draft sans recharger la grille', async () => {
        const navigation = mockNavigation()
        const ctx = draftContext({
            assignmentGroupKey: 'rule_1'
        })

        fetch.mockResolvedValue(
            jsonResponse({
                success: false,
                error: 'Suppression refusée'
            }, false)
        )

        const action = drafts.dropOnTrash.call(ctx, {
            preventDefault: vi.fn()
        })

        document.querySelector('[data-delete-mode="single"]').click()

        await action

        expect(fetch).toHaveBeenCalledTimes(1)

        expect(JSON.parse(fetch.mock.calls[0][1].body)).toEqual({
            draftId: '42',
            deleteMode: 'single'
        })

        expect(window.alert).toHaveBeenCalledWith(
            'Suppression refusée'
        )

        expect(navigation.reload).not.toHaveBeenCalled()

        expect(ctx.dragged.dataset.draftId).toBe('42')
        expect(ctx.dragged.dataset.startsAt).toBe(
            '2026-10-07 14:00:00'
        )

        expect(document.querySelector('[role="dialog"]')).toBeNull()
    })

    test('une erreur réseau pendant la suppression ne recharge pas la grille', async () => {
        const navigation = mockNavigation()
        const ctx = draftContext({
            assignmentGroupKey: 'rule_1'
        })

        fetch.mockRejectedValue(
            new Error('Network error')
        )

        const action = drafts.dropOnTrash.call(ctx, {
            preventDefault: vi.fn()
        })

        document.querySelector('[data-delete-mode="single"]').click()

        await action

        expect(fetch).toHaveBeenCalledTimes(1)

        expect(navigation.reload).not.toHaveBeenCalled()

        expect(ctx.dragged.dataset.draftId).toBe('42')
        expect(ctx.dragged.dataset.startsAt).toBe(
            '2026-10-07 14:00:00'
        )

        expect(document.querySelector('[role="dialog"]')).toBeNull()
    })

    test('fermer la modale de suppression par le backdrop ne supprime rien', async () => {
        const ctx = draftContext({ assignmentGroupKey: 'group' })
        const action = drafts.dropOnTrash.call(ctx, { preventDefault: vi.fn() })
        document.querySelector('.rebroadcast-modal-overlay').click()
        await action
        expect(fetch).not.toHaveBeenCalled()
        expect(document.querySelector('[role="dialog"]')).toBeNull()
    })

    test.each([
        [{ specialItemType: 'manual_live', categoryId: '7' }, '/admin/grid-drafts/manual-live', { categoryId: '7', startsAt: '2026-10-08 15:00:00' }],
        [{ specialItemType: 'manual_emission', emissionId: '12', emissionDuration: '45' }, '/admin/grid-drafts/manual', { emissionId: '12', startsAt: '2026-10-08 15:00:00', durationMinutes: '45', draftType: 'manual_special' }],
    ])('le dépôt crée le bon type de ponctuel %j', async (data, url, payload) => {
        const navigation = mockNavigation(); const ctx = draftContext(data)
        fetch.mockResolvedValue(jsonResponse({ success: true, draftId: 99 }))
        await drafts.createSpecialDraftFromDrop.call(ctx, element(), 60)
        expect(fetch.mock.calls[0][0]).toBe(url)
        expect(Object.fromEntries(fetch.mock.calls[0][1].body)).toEqual(payload)
        expect(ctx.saveScrollTarget).toHaveBeenCalledWith(payload.startsAt, 99)
        expect(navigation.reload).toHaveBeenCalledOnce()
    })

    test('un refus serveur de création ponctuelle conserve le dépôt sans recharger la grille', async () => {
        const navigation = mockNavigation()

        const ctx = draftContext({
            source: 'sidebar',
            specialItemType: 'manual_emission',
            emissionId: '12',
            emissionDuration: '45'
        })

        fetch.mockResolvedValue(
            jsonResponse({
                success: false,
                error: 'Impossible de modifier une semaine validée.'
            }, false)
        )

        await drafts.createSpecialDraftFromDrop.call(
            ctx,
            element(),
            60
        )

        expect(fetch).toHaveBeenCalledTimes(1)

        expect(fetch.mock.calls[0][0]).toBe(
            '/admin/grid-drafts/manual'
        )

        expect(
            Object.fromEntries(fetch.mock.calls[0][1].body)
        ).toEqual({
            emissionId: '12',
            startsAt: '2026-10-08 15:00:00',
            durationMinutes: '45',
            draftType: 'manual_special'
        })

        expect(window.alert).toHaveBeenCalledWith(
            'Impossible de modifier une semaine validée.'
        )

        expect(ctx.saveScrollTarget).not.toHaveBeenCalled()
        expect(ctx.saveCurrentMode).not.toHaveBeenCalled()

        expect(navigation.reload).not.toHaveBeenCalled()

        expect(ctx.dragged.dataset.emissionId).toBe('12')
        expect(ctx.dragged.dataset.source).toBe('sidebar')
    })

    test('la modale de rediffusions valide uniquement les dates complètes', async () => {
        const navigation = mockNavigation()
        const ctx = { selectedPostit: element({ draftId: '42' }) }
        fetch.mockResolvedValueOnce(jsonResponse({ items: [] })).mockResolvedValueOnce(jsonResponse({ success: true }))
        await drafts.openRebroadcastModal.call(ctx)
        document.querySelector('[data-confirm-rebroadcasts]').click()
        expect(window.alert).toHaveBeenCalledWith('Ajoute au moins une rediffusion.')
        expect(fetch).toHaveBeenCalledTimes(1)
        document.querySelector('[data-rebroadcast-date]').value = '2026-10-08'
        document.querySelector('[data-rebroadcast-time]').value = '15:15'
        document.querySelector('[data-add-rebroadcast-row]').click()
        document.querySelector('[data-confirm-rebroadcasts]').click()
        await flushDom()
        expect(JSON.parse(fetch.mock.calls[1][1].body)).toEqual({ draftId: '42', rebroadcasts: ['2026-10-08 15:15:00'] })
        expect(document.querySelector('[role="dialog"]')).toBeNull()
        expect(navigation.reload).toHaveBeenCalledOnce()
    })

    test('supprimer une rediffusion depuis la modale mémorise son emplacement puis recharge la grille', async () => {
        const navigation = mockNavigation()
        window.confirm.mockReturnValue(true)

        const ctx = {
            selectedPostit: element({ draftId: '42' }),
            saveScrollTarget: vi.fn()
        }

        fetch
            .mockResolvedValueOnce(
                jsonResponse({
                    items: [
                        {
                            id: 43,
                            number: 1,
                            startsAt: '2026-10-08 15:00:00'
                        }
                    ]
                })
            )
            .mockResolvedValueOnce(
                jsonResponse({ success: true })
            )

        await drafts.openRebroadcastModal.call(ctx)

        document
            .querySelector('[data-delete-rebroadcast-id]')
            .click()

        await flushDom()

        expect(
            JSON.parse(fetch.mock.calls[1][1].body)
        ).toEqual({
            draftId: '43',
            deleteMode: 'single'
        })

        expect(ctx.saveScrollTarget).toHaveBeenCalledWith(
            '2026-10-08 15:00:00'
        )

        expect(window.alert).not.toHaveBeenCalled()

        expect(navigation.reload).toHaveBeenCalledOnce()
    })
})
