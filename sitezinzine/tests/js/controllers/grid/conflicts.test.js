import { describe, expect, test } from 'vitest'
import * as conflicts from '../../../../assets/controllers/grid/conflicts'
import { element } from '../../support/dom'

const context = {
    ...conflicts,
    buildConflictGroup: postit => conflicts.buildConflictGroup(context, postit),
}

const manual = {
    kind: 'manual', sourceType: 'draft', draftId: 30, diffusionId: null,
    draftType: 'manual_rebroadcast', title: 'Journal', categoryTitle: 'Actualités', broadcastRank: 2,
    startsAt: '2026-09-18 13:00:00', endsAt: '2026-09-18 13:30:00',
    conflictType: 'regular_manual_overlap', conflictSeverity: 'contained',
}

describe('Conflits affichés et arbitrages proposés', () => {
    test('le résumé nomme le conflit mixte avec son compteur et sa sévérité', () => {
        const postit = element({
            hasConflict: 'true', conflictCount: '1', conflictType: manual.conflictType,
            conflictSeverity: manual.conflictSeverity, conflictWith: JSON.stringify([manual]),
            slotId: '12', startsAt: '2026-09-18 12:00:00', endsAt: '2026-09-18 13:30:00',
        })
        const root = element()
        root.innerHTML = conflicts.buildConflictSummary(context, postit)
        expect(root.textContent).toMatch(/Nombre\s*:\s*1\b/)
        expect(root.textContent).toContain('Conflit inclus')
        expect(root.textContent).not.toContain('Chevauchement entre règles')
        expect(conflicts.getConflictTypeLabel(postit)).toBe(
            'Chevauchement entre une programmation régulière et une programmation manuelle'
        )
    })

    test('le groupe mixte distingue les rediffusions du même journal et élimine la référence répétée', () => {
        const regular = {
            kind: 'regular', sourceType: 'draft', segmentKey: '13_20260918110000', slotId: 13, ruleId: 2,
            originalStartsAt: '2026-09-18 11:00:00', startsAt: '2026-09-18 11:00:00', endsAt: '2026-09-18 13:00:00',
            conflictType: 'rule_overlap', conflictSeverity: 'partial',
        }
        // Le détecteur ne sérialise ni emissionId ni assignmentGroupKey dans les références.
        const second = {
            ...manual, draftId: 31, broadcastRank: 3, conflictSeverity: 'partial',
            startsAt: '2026-09-18 13:15:00', endsAt: '2026-09-18 13:45:00',
        }
        const postit = element({
            slotId: '12', segmentKey: '12_projected_20260918120000', isProjectedOverride: 'true',
            originalStartsAt: '2026-09-17 14:00:00', startsAt: '2026-09-18 12:00:00', endsAt: '2026-09-18 13:30:00',
            hasConflict: 'true', conflictCount: '3', conflictType: 'multiple', conflictSeverity: 'contained',
            conflictWith: JSON.stringify([regular, manual, second, manual]),
        })
        const [selected, ...others] = conflicts.buildConflictGroup(context, postit)
        expect(selected).toMatchObject({
            originalStartsAt: postit.dataset.originalStartsAt, startsAt: postit.dataset.startsAt,
            endsAt: postit.dataset.endsAt, isSelectedOccurrence: true,
        })
        for (const ref of [regular, manual, second]) {
            expect(others).toContainEqual(expect.objectContaining(ref))
        }
        // A finit à 13 h, C commence à 13 h. Seule B chevauche les deux.
        const middle = {
            kind: 'regular', sourceType: 'draft', slotId: 12, segmentKey: postit.dataset.segmentKey,
            originalStartsAt: selected.originalStartsAt, startsAt: selected.startsAt, endsAt: selected.endsAt,
            isProjectedOverride: true, projectionType: 'reschedule',
        }
        const a = element({ slotId: regular.slotId, startsAt: regular.startsAt, endsAt: regular.endsAt,
            conflictWith: JSON.stringify([{ ...middle, conflictType: 'rule_overlap', conflictSeverity: 'partial' }]) })
        const b = element({ ...postit.dataset, conflictCount: '2', conflictWith: JSON.stringify([regular, manual]) })
        const c = element({ isManualDraft: 'true', draftId: manual.draftId, draftType: manual.draftType,
            startsAt: manual.startsAt, endsAt: manual.endsAt,
            conflictWith: JSON.stringify([{ ...middle, conflictType: manual.conflictType, conflictSeverity: 'contained' }]) })
        const neighbors = node => context.buildConflictGroup(node).filter(item => !item.isSelectedOccurrence)
        expect(neighbors(a)).toEqual([expect.objectContaining(middle)])
        expect(neighbors(b)).toEqual(expect.arrayContaining([expect.objectContaining(regular), expect.objectContaining(manual)]))
        expect(neighbors(b)).toHaveLength(2)
        expect(neighbors(c)).toEqual([expect.objectContaining(middle)])
        expect(neighbors(b).find(item => item.kind === 'manual').slotId).toBeFalsy()
        const drafts = others.filter(item => item.kind === 'manual').map(item => item.draftId).sort()
        expect({ count: others.length, drafts }).toEqual({ count: 3, drafts: [30, 31] })
    })

    test('les conflits invalides ne rendent pas la sidebar inutilisable', () => {
        for (const raw of ['malformed', '{}', 'null']) {
            expect(conflicts.parseConflictWith(element({ conflictWith: raw }))).toEqual([])
        }
    })

    test('regroupe une occurrence et ses conflits sans dupliquer la sélection', () => {
        const originalStartsAt = '2026-09-17 14:00:00'
        const startsAt = '2026-09-18 12:00:00'
        const postit = element({ slotId: '12', startsAt, originalStartsAt })
        postit.dataset.conflictWith = JSON.stringify([
            { slotId: '12', startsAt: originalStartsAt },
            { slotId: 12, startsAt, originalStartsAt },
            { slotId: '13', startsAt, originalStartsAt, segmentKey: 'other' },
            { slotId: '13', startsAt, originalStartsAt, segmentKey: 'other' },
        ])
        const group = conflicts.buildConflictGroup(context, postit)
        expect(group).toHaveLength(2)
        expect(group[0]).toMatchObject({ slotId: '12', originalStartsAt, startsAt, isSelectedOccurrence: true })
        expect(group[1]).toMatchObject({ slotId: '13', segmentKey: 'other', originalStartsAt, startsAt })
    })

    test.each([
        [{ broadcastRank: 1 }, '1re diffusion'],
        [{ broadcastRank: 3 }, 'Rediffusion 2'],
        [{ broadcastRank: 3, isProjectedOverride: true }, 'Occurrence déplacée'],
    ])('identifie le passage %j', (item, label) => {
        expect(conflicts.buildOccurrenceTypeLabel(item)).toBe(label)
    })

    test('le résumé échappe les titres et indique le rang de rediffusion', () => {
        const postit = element({ hasConflict: 'true', conflictSeverity: 'contained', conflictType: 'same_rule_overlap', conflictCount: '1' })
        postit.dataset.conflictWith = JSON.stringify([{ categoryTitle: '<img src=x>', ruleDisplayName: 'A & B', broadcastRank: 2 }])
        const root = element()
        root.innerHTML = conflicts.buildConflictSummary(context, postit)
        expect(root.querySelector('img')).toBeNull()
        expect(root.textContent).toContain('<img src=x>')
        expect(root.textContent).toContain('Conflit inclus')
        expect(root.textContent).toContain('Rediffusion 1')
        expect(conflicts.buildConflictSummary(context, element())).toBe('')
    })

    test('une occurrence déplacée propose un retour à l’origine et indexe les autres conflits', () => {
        const postit = element({
            hasConflict: 'true', isProjectedOverride: 'true', slotId: '12',
            originalStartsAt: '2026-09-17 14:00:00',
            startsAt: '2026-09-18 12:00:00',
            endsAt: '2026-09-18 13:30:00',
        })
        postit.dataset.conflictWith = JSON.stringify([
            { kind: 'regular', sourceType: 'draft', slotId: 13, ruleId: 2, segmentKey: '13_20260918110000',
                startsAt: '2026-09-18 11:00:00', endsAt: '2026-09-18 13:00:00',
                conflictType: 'rule_overlap', conflictSeverity: 'partial' },
            manual,
        ])
        const root = element()
        root.innerHTML = conflicts.buildConflictArbitrationUI(context, postit)
        const selected = root.querySelector('.conflict-card--selected')
        expect(selected.querySelector('[data-action="click->grid#clearReschedule"]')).not.toBeNull()
        expect(selected.querySelector('[data-action="click->grid#rescheduleNextWeek"]')).toBeNull()
        expect(root.querySelector('[data-action="click->grid#arbitrateCancel"]').dataset.conflictIndex).toBe('0')
        expect(postit.dataset.slotId).toBe('12')
        expect(postit.dataset.originalStartsAt).toBe('2026-09-17 14:00:00')
        const interval = Array.from(selected.querySelectorAll('.conflict-card__meta'))
            .map(meta => meta.textContent.trim())
            .find(text => text.includes(' → '))
        expect(interval).toBe('2026-09-18 12:00:00 → 2026-09-18 13:30:00')
        const card = Array.from(root.querySelectorAll('.conflict-card'))
            .find(node => node.textContent.includes(manual.startsAt) && node.textContent.includes(manual.endsAt))
        expect(card).toBeDefined()
        expect(card.textContent).toContain(manual.categoryTitle)
        const actions = Array.from(card.querySelectorAll('[data-action]'), button => button.dataset.action)
        expect(actions.filter(action => /#(arbitrate|reschedule|cancelOccurrence|clearReschedule)/.test(action))).toEqual([])
    })

    test('une occurrence sélectionnée normale propose toutes les actions de résolution', () => {
        const postit = element({
            hasConflict: 'true',
            slotId: '12',
            startsAt: '2026-10-07 17:00:00',
            categoryTitle: 'Émission sélectionnée',
            broadcastRank: '1'
        })

        postit.dataset.conflictWith = JSON.stringify([
            {
                slotId: '13',
                startsAt: '2026-10-07 17:30:00',
                categoryTitle: 'Émission en conflit',
                broadcastRank: 2
            }
        ])

        const root = element()

        root.innerHTML = conflicts.buildConflictArbitrationUI(
            context,
            postit
        )

        const selected = root.querySelector(
            '.conflict-card--selected'
        )

        expect(selected).not.toBeNull()

        expect(
            selected.querySelector(
                '[data-action="click->grid#reschedulePreviousWeek"]'
            )
        ).not.toBeNull()

        expect(
            selected.querySelector(
                '[data-action="click->grid#rescheduleNextWeek"]'
            )
        ).not.toBeNull()

        expect(
            selected.querySelector(
                '[data-action="click->grid#toggleCustomRescheduleForm"]'
            )
        ).not.toBeNull()

        expect(
            selected.querySelector(
                '[data-action="click->grid#submitCustomReschedule"]'
            )
        ).not.toBeNull()

        expect(
            selected.querySelector(
                '[data-action="click->grid#cancelOccurrence"]'
            )
        ).not.toBeNull()

        expect(
            selected.querySelector(
                '[data-action="click->grid#clearReschedule"]'
            )
        ).toBeNull()

        const other = root.querySelector(
            '.conflict-card:not(.conflict-card--selected)'
        )

        expect(other).not.toBeNull()

        expect(
            other.querySelector(
                '[data-action="click->grid#arbitratePreviousWeek"]'
            )
        ).not.toBeNull()

        expect(
            other.querySelector(
                '[data-action="click->grid#arbitrateNextWeek"]'
            )
        ).not.toBeNull()

        expect(
            other.querySelector(
                '[data-action="click->grid#arbitrateCancel"]'
            )
        ).not.toBeNull()
    })

    test('ne duplique pas la même occurrence si seul le segment sélectionné possède un segmentKey', () => {
        const postit = element({
            segmentKey: 'segment-12',
            slotId: '12',
            startsAt: '2026-10-07 17:00:00',
            categoryTitle: 'Émission sélectionnée'
        })

        postit.dataset.conflictWith = JSON.stringify([
            {
                slotId: '12',
                startsAt: '2026-10-07 17:00:00',
                categoryTitle: 'Même émission'
            },
            {
                segmentKey: 'segment-13',
                slotId: '13',
                startsAt: '2026-10-07 17:30:00',
                categoryTitle: 'Autre émission'
            }
        ])

        const group = conflicts.buildConflictGroup(
            context,
            postit
        )

        expect(group).toHaveLength(2)

        expect(group[0]).toMatchObject({
            segmentKey: 'segment-12',
            slotId: '12',
            startsAt: '2026-10-07 17:00:00',
            isSelectedOccurrence: true
        })

        expect(group[1]).toMatchObject({
            segmentKey: 'segment-13',
            slotId: '13'
        })
    })

    test('conserve deux occurrences du même slot lorsqu’elles ont des horaires différents', () => {
        const postit = element({
            segmentKey: 'segment-12-origin',
            slotId: '12',
            startsAt: '2026-10-07 17:00:00',
            categoryTitle: 'Occurrence sélectionnée'
        })

        postit.dataset.conflictWith = JSON.stringify([
            {
                slotId: '12',
                startsAt: '2026-10-14 17:00:00',
                categoryTitle: 'Autre occurrence du même slot'
            }
        ])

        const group = conflicts.buildConflictGroup(
            context,
            postit
        )

        expect(group).toHaveLength(2)

        expect(group[0]).toMatchObject({
            slotId: '12',
            startsAt: '2026-10-07 17:00:00',
            isSelectedOccurrence: true
        })

        expect(group[1]).toMatchObject({
            slotId: '12',
            startsAt: '2026-10-14 17:00:00'
        })
    })
})
