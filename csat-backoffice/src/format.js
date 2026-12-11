export const SEGMENTS = {
  dissatisfied: { label: 'Insatisfait', range: '1–2' },
  neutral: { label: 'Neutre', range: '3' },
  satisfied: { label: 'Satisfait', range: '4–5' },
}

export const SYNC = {
  pending: 'En attente',
  success: 'Synchronisée',
  error: 'Erreur',
  disabled: 'HubSpot désactivé',
}

// Case « J’autorise Eminence Group à publier … mon commentaire comme témoignage ».
export const TESTIMONIAL = {
  accepted: 'Autorise la publication',
  not_accepted: 'N’a pas autorisé',
}

// Critères notés dans le questionnaire (clés fixes, identiques à l’API).
export const CRITERIA = {
  understanding: 'Compréhension des enjeux',
  deliverables: 'Qualité des livrables',
  communication: 'Clarté des échanges',
  deadlines: 'Respect des délais',
}

export const fmtCriterion = (v) => (v === null || v === undefined ? 'Non applicable' : `${v} / 5`)

const dtf = new Intl.DateTimeFormat('fr-CH', { dateStyle: 'short', timeStyle: 'short', timeZone: 'Europe/Zurich' })
const df = new Intl.DateTimeFormat('fr-CH', { dateStyle: 'medium', timeZone: 'Europe/Zurich' })

export const fmtDateTime = (iso) => (iso ? dtf.format(new Date(iso)) : '—')
export const fmtDate = (iso) => (iso ? df.format(new Date(iso)) : '—')
export const fmtNum = (n, digits = 0) =>
  n === null || n === undefined ? '—' : Number(n).toLocaleString('fr-CH', { minimumFractionDigits: digits, maximumFractionDigits: digits })

// Répondant : nom du contact HubSpot (si le lien contient &contact=…), sinon son email ou son ID ; null sans contact.
export const contactName = (r) =>
  [r.contactFirstname, r.contactLastname].filter(Boolean).join(' ') || r.contactEmail || (r.contactId ? 'Contact ' + r.contactId : null)

// Deal HubSpot qui regroupe les réponses (nom rempli à la synchronisation).
export const dealName = (r) => r.dealName || (r.dealId ? 'Deal ' + r.dealId : 'Sans deal')

const range = (a, b) => (a === b ? `${a}` : `${a}–${b}`)

/** Segments recalculés avec les seuils courants pour les libellés de plage. */
export function segmentRanges(th) {
  if (!th) return SEGMENTS
  return {
    dissatisfied: { label: 'Insatisfait', range: range(1, th.dissatisfied_max) },
    neutral: { label: 'Neutre', range: range(th.dissatisfied_max + 1, th.neutral_max) },
    satisfied: { label: 'Satisfait', range: range(th.neutral_max + 1, 5) },
  }
}

export const segOfScore = (s, th) => (s <= th.dissatisfied_max ? 'dissatisfied' : s <= th.neutral_max ? 'neutral' : 'satisfied')
