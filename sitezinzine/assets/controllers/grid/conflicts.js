import { escapeHtml } from './utils'

export function getConflictSeverityLabel(postit) {
  const severity = postit.dataset.conflictSeverity || ''

  switch (severity) {
    case 'total':
      return 'Conflit total'
    case 'contained':
      return 'Conflit inclus'
    case 'partial':
      return 'Conflit partiel'
    default:
      return 'Conflit'
  }
}

export function getConflictTypeLabel(postit) {
  const conflictType = postit.dataset.conflictType || ''

  switch (conflictType) {
    case 'same_slot_overlap':
      return 'Chevauchement sur le même slot'
    case 'same_rule_overlap':
      return 'Chevauchement dans la même règle'
    case 'rule_overlap':
      return 'Chevauchement entre règles'
    case 'regular_manual_overlap':
      return 'Chevauchement entre une programmation régulière et une programmation manuelle'
    case 'multiple':
      return 'Conflits multiples'
    default:
      return 'Conflit détecté'
  }
}

export function parseConflictWith(postit) {
  const raw = postit.dataset.conflictWith || '[]'

  try {
    const parsed = JSON.parse(raw)
    return Array.isArray(parsed) ? parsed : []
  } catch {
    return []
  }
}

export function buildConflictSummary(context, postit) {
  const hasConflict = postit.dataset.hasConflict === 'true'

  if (!hasConflict) {
    return ''
  }

  const conflictCount = parseInt(postit.dataset.conflictCount || '0', 10)
  const severityLabel = context.getConflictSeverityLabel(postit)
  const typeLabel = context.getConflictTypeLabel(postit)
  const conflicts = buildConflictGroup(context, postit).slice(1)

  let html = `
    <div style="margin-top:10px; padding-top:10px; border-top:1px solid #ececec;">
      <div><span class="label">Conflit :</span> ${escapeHtml(typeLabel)}</div>
      <div><span class="label">Niveau :</span> ${escapeHtml(severityLabel)}</div>
      <div><span class="label">Nombre :</span> ${escapeHtml(conflictCount)}</div>
  `

  if (conflicts.length > 0) {
    html += '<div style="margin-top:8px;"><span class="label">Créneaux concernés :</span></div>'
    html += '<ul style="margin:6px 0 0 18px; padding:0;">'

    conflicts.forEach((item) => {
      const categoryTitle = item.categoryTitle || 'Catégorie inconnue'
      const startsAt = item.startsAt || ''
      const endsAt = item.endsAt || ''
      const ruleDisplayName = item.ruleDisplayName || ''
      const broadcastRank = parseInt(item.broadcastRank || '1', 10)

      const typeLabelItem = broadcastRank > 1
        ? `Rediffusion ${broadcastRank - 1}`
        : '1re diffusion'

      html += `
        <li style="margin-bottom:6px;">
          <div>${escapeHtml(categoryTitle)}</div>
          ${ruleDisplayName ? `<div style="font-size:12px; color:#555;">${escapeHtml(ruleDisplayName)}</div>` : ''}
          <div style="font-size:12px; color:#555;">
            ${escapeHtml(startsAt)}${endsAt ? ` → ${escapeHtml(endsAt)}` : ''}
          </div>
          <div style="font-size:12px; color:#555;">${escapeHtml(typeLabelItem)}</div>
        </li>
      `
    })

    html += '</ul>'
  }

  html += '</div>'

  return html
}

export function buildConflictActionButton(
  label,
  action,
  slotId,
  startsAt
) {
  return `
    <button
      type="button"
      class="conflict-action-btn"
      data-action="${action}"
      data-slot-id="${slotId}"
      data-starts-at="${startsAt}"
    >
      ${label}
    </button>
  `
}

export function buildConflictHeader(context, postit) {
  const severity =
    context.getConflictSeverityLabel(postit)

  const type =
    context.getConflictTypeLabel(postit)

  return `
    <div class="conflict-panel__header">

      <div class="conflict-panel__title">
        ⚠ ${escapeHtml(type)}
      </div>

      <div class="conflict-panel__severity">
        ${escapeHtml(severity)}
      </div>

    </div>
  `
}

export function buildConflictArbitrationUI(context, postit) {
  const hasConflict = postit.dataset.hasConflict === 'true'

  if (!hasConflict) {
    return ''
  }

  const occurrences = context.buildConflictGroup(postit)

  if (!occurrences.length) {
    return ''
  }

  const readonly = context.isReadonly?.() || occurrences[0].sourceType === 'diffusion'
  const regularSelection = occurrences[0].kind === 'regular'
  let html = `
    <div class="conflict-section">
      <div class="conflict-title">⚠ ${readonly ? 'Consultation du conflit' : 'Résolution du conflit'}</div>
      <div class="conflict-help">
        Sélectionne une programmation pour la consulter dans la grille.
      </div>
  `

  let otherConflictIndex = 0

  occurrences.forEach((item) => {
    const categoryTitle = item.categoryTitle || 'Catégorie inconnue'
    const startsAt = item.startsAt || ''
    const endsAt = item.endsAt || ''
    const ruleDisplayName = item.ruleDisplayName || ''
    const typeLabel = context.buildOccurrenceTypeLabel(item)
    const isProjectedOverride = item.isProjectedOverride === true
    const isSelected = item.isSelectedOccurrence === true

    const badge = isSelected
      ? '<span class="conflict-card__badge">Sélectionné</span>'
      : '<span class="conflict-card__badge conflict-card__badge--other">En conflit</span>'

    let actionsHtml = ''

    const manual = item.kind === 'manual'
    const canArbitrate = !readonly && regularSelection && !manual && item.sourceType !== 'diffusion'
    if (canArbitrate && isSelected && isProjectedOverride) {
      actionsHtml = `
        <button type="button" class="btn-arbitration" data-action="click->grid#clearReschedule">
          Revenir au créneau d’origine
        </button>

        <button type="button" class="btn-arbitration btn-arbitration--danger" data-action="click->grid#cancelOccurrence">
          Annuler ce créneau
        </button>
      `
    } else if (canArbitrate && isSelected) {
      actionsHtml = `
        <button type="button" class="btn-arbitration" data-action="click->grid#reschedulePreviousWeek">
          Décaler à la semaine précédente
        </button>

        <button type="button" class="btn-arbitration" data-action="click->grid#rescheduleNextWeek">
          Décaler à la semaine suivante
        </button>

        <button type="button" class="btn-arbitration" data-action="click->grid#toggleCustomRescheduleForm">
          Choisir une autre date / heure
        </button>

        <div class="reschedule-form" data-grid-custom-reschedule-form style="display:none;">
          <input type="date" data-grid-custom-date>
          <input type="time" data-grid-custom-time step="900">
          <button type="button" class="btn-arbitration" data-action="click->grid#submitCustomReschedule">
            Confirmer le déplacement
          </button>
        </div>

        <button type="button" class="btn-arbitration btn-arbitration--danger" data-action="click->grid#cancelOccurrence">
          Annuler ce créneau
        </button>
      `
    } else if (canArbitrate) {
      actionsHtml = `
        <button type="button" class="btn-arbitration" data-action="click->grid#arbitratePreviousWeek" data-conflict-index="${otherConflictIndex}">
          Décaler -1 semaine
        </button>

        <button type="button" class="btn-arbitration" data-action="click->grid#arbitrateNextWeek" data-conflict-index="${otherConflictIndex}">
          Décaler +1 semaine
        </button>

        <button type="button" class="btn-arbitration btn-arbitration--danger" data-action="click->grid#arbitrateCancel" data-conflict-index="${otherConflictIndex}">
          Annuler ce créneau
        </button>
      `
    }

    // Même collection que getConflictItem, y compris les cartes sans arbitrage.
    if (!isSelected) {
      actionsHtml = `
        <button type="button" class="btn-arbitration" data-action="click->grid#selectConflictPostit" data-conflict-index="${otherConflictIndex}">
          Sélectionner le post-it
        </button>
      ` + actionsHtml
      otherConflictIndex++
    }

    html += `
      <div class="conflict-card ${isSelected ? 'conflict-card--selected' : ''}">
        <div class="conflict-card__header">
          <div class="conflict-card__title">${escapeHtml(categoryTitle)}</div>
          ${badge}
        </div>

        ${item.title ? `<div class="conflict-card__meta">${escapeHtml(item.title)}</div>` : ''}
        ${ruleDisplayName ? `<div class="conflict-card__meta">${escapeHtml(ruleDisplayName)}</div>` : ''}

        <div class="conflict-card__meta">
          ${escapeHtml(startsAt)}${endsAt ? ` → ${escapeHtml(endsAt)}` : ''}
        </div>

        <div class="conflict-card__meta">
          ${manual ? 'Manuelle' : 'Régulière'} · ${escapeHtml(typeLabel)}
          ${item.conflictSeverity ? ' · ' + getConflictSeverityLabel({ dataset: item }) : ''}
        </div>

        <div class="conflict-card__actions">
          ${actionsHtml}
        </div>
      </div>
    `
  })

  html += '</div>'

  return html
}

function postitReference({ dataset: data }) {
  const common = {
    // Une réservation régulière peut rester sans diffusion dans une semaine publiée.
    sourceType: data.diffusionId || data.sourceType === 'diffusion' ? 'diffusion' : 'draft',
    draftId: data.draftId || null,
    diffusionId: data.diffusionId || null,
    categoryTitle: data.categoryTitle || 'Catégorie inconnue',
    title: data.assignedEmissionTitle || '',
    broadcastRank: parseInt(data.broadcastRank || '1', 10),
    startsAt: data.startsAt || '',
    endsAt: data.endsAt || '',
    conflictType: data.conflictType,
    conflictSeverity: data.conflictSeverity,
  }
  if (data.isManualDraft === 'true') {
    return { ...common, kind: 'manual', draftType: data.draftType }
  }
  return {
    ...common, kind: 'regular',
    segmentKey: data.segmentKey || '',
    slotId: data.slotId || '',
    ruleId: data.ruleId || '',
    ruleDisplayName: data.ruleDisplayName || '',
    originalStartsAt: data.originalStartsAt || '',
    isProjectedOverride: data.isProjectedOverride === 'true',
    projectionType: data.projectionType || '',
  }
}

function sameOccurrence(a, b) {
  if ((a.kind ?? 'regular') !== (b.kind ?? 'regular')) return false
  if (a.sourceType && b.sourceType && a.sourceType !== b.sourceType) return false
  if (a.kind === 'manual') {
    const key = a.sourceType === 'diffusion' ? 'diffusionId' : 'draftId'
    return Boolean(a[key] && b[key] && String(a[key]) === String(b[key]))
  }

  if (a.segmentKey && b.segmentKey) return a.segmentKey === b.segmentKey
  const origin = a.originalStartsAt || a.startsAt
  return Boolean(a.slotId && b.slotId && String(a.slotId) === String(b.slotId) &&
    origin && origin === (b.originalStartsAt || b.startsAt))
}

export function matchesConflictPostit(postit, item) {
  const ref = postitReference(postit)
  if (!sameOccurrence(ref, item)) return false
  const id = ref.sourceType === 'diffusion' ? 'diffusionId' : 'draftId'
  return (!item[id] || ref[id] === String(item[id])) &&
    (!item.startsAt || ref.startsAt === item.startsAt)
}

export function buildConflictGroup(context, postit) {
  const group = [{ ...postitReference(postit), isSelectedOccurrence: true }]
  for (const item of context.parseConflictWith(postit)) {
    if (item && !group.some(existing => sameOccurrence(existing, item))) {
      group.push(item)
    }
  }
  return group
}

export function buildOccurrenceTypeLabel(item) {
  const broadcastRank = parseInt(item.broadcastRank || '1', 10)
  const isProjectedOverride = item.isProjectedOverride === true

  if (isProjectedOverride) {
    return 'Occurrence déplacée'
  }

  if (broadcastRank > 1) {
    return `Rediffusion ${broadcastRank - 1}`
  }

  return '1re diffusion'
}
