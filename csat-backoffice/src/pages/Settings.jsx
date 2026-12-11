import { useEffect, useState } from 'react'
import { Navigate } from 'react-router-dom'
import { api } from '../api.js'
import { useAuth } from '../auth.jsx'
import { CRITERIA, segmentRanges } from '../format.js'
import CaptchaCard from './CaptchaCard.jsx'

const LANGS = { fr: 'Français', en: 'English' }
const TEXT_LABELS = [
  ['introTitle', 'Titre (colonne de gauche)'],
  ['projectLabel', 'Champ projet : libellé'],
  ['projectPlaceholder', 'Champ projet : texte indicatif'],
  ['projectFallback', 'Nom affiché si le projet est vide'],
  ['description', 'Description (sous le champ projet)'],
  ['ratingBefore', 'Question globale : début (avant le nom du projet)'],
  ['ratingAfter', 'Question globale : fin (après le nom du projet)'],
  ['label1', '1 étoile'],
  ['label2', '2 étoiles'],
  ['label3', '3 étoiles'],
  ['label4', '4 étoiles'],
  ['label5', '5 étoiles'],
  ['na', 'Option « Non applicable » (critères)'],
  ['criteriaTitle', 'Question 1 : titre du tableau des critères'],
  ['criteriaColumn', 'Question 1 : en-tête de la colonne des critères'],
  ['commentTitle', 'Question 2 : commentaire libre'],
  ['placeholder', 'Texte indicatif du commentaire'],
  ['validate', 'Bouton « question suivante »'],
  ['submit', 'Bouton d’envoi'],
  ['back', 'Bouton « précédent »'],
  ['question', 'Mot « Question » (progression)'],
  ['error', 'Message si champ vide (projet, commentaire)'],
  ['errorRating', 'Message si critère sans réponse'],
  ['consent', 'Case témoignage'],
  ['sending', 'Bouton pendant l’envoi'],
  ['sendError', 'Erreur d’envoi'],
  ['captchaError', 'Erreur de la protection anti-robot'],
  ['thanksTitle', 'Remerciement : titre'],
  ['thanksText', 'Remerciement : texte'],
  ['alreadyTitle', 'Déjà répondu : titre'],
  ['alreadyText', 'Déjà répondu : texte'],
  ['invalidTitle', 'Lien invalide : titre'],
  ['invalidText', 'Lien invalide : texte'],
  ['closedTitle', 'Enquête terminée : titre'],
  ['closedText', 'Enquête terminée : texte'],
  ['previewNotice', 'Bandeau du mode aperçu'],
  ['title', 'Titre de l’onglet du navigateur'],
  ['tagline', 'Signature à côté du logo'],
  ['footerAddress1', 'Pied de page : adresse ligne 1'],
  ['footerAddress2', 'Pied de page : adresse ligne 2'],
  ['footerPhone', 'Pied de page : téléphone'],
  ['footerCopy', 'Pied de page : copyright'],
]

const clone = (x) => JSON.parse(JSON.stringify(x))

export default function SettingsPage() {
  const { isAdmin, session } = useAuth()
  const [form, setForm] = useState(null)
  const [msg, setMsg] = useState(null)
  const [busy, setBusy] = useState(false)

  useEffect(() => {
    if (!isAdmin) return
    api('/admin/settings')
      .then((r) => {
        setForm(r.survey)
      })
      .catch((e) => setMsg({ type: 'error', text: e.message }))
  }, [isAdmin])

  // Compte « Lecture et export » : pas d'accès aux paramètres, même par l'adresse directe.
  if (!isAdmin) return <Navigate to="/" replace />
  if (!form) return msg ? <div className="alert error">{msg.text}</div> : <div className="page-loading" />

  const ro = !isAdmin
  const update = (fn) => {
    setForm((f) => {
      const n = clone(f)
      fn(n)
      return n
    })
    setMsg(null)
  }
  const ranges = segmentRanges(form.thresholds)

  async function save() {
    setBusy(true)
    setMsg(null)
    try {
      const r = await api('/admin/settings', { method: 'PUT', body: { survey: form } })
      setForm(r.survey)
      setMsg({ type: 'ok', text: 'Paramètres enregistrés. Le questionnaire en ligne utilise désormais ce contenu.' })
    } catch (e) {
      setMsg({ type: 'error', text: e.message })
    } finally {
      setBusy(false)
    }
  }

  const base = (session.publicUrl || '').replace(/\/?$/, '/')
  const sig = session.requireSignature ? '&sig={{ deal.csat_link_signature }}' : ''
  // Email envoyé par un workflow basé sur les deals : jetons du deal et du contact destinataire.
  const emailLink = `${base}?id={{ deal.hs_object_id }}&contact={{ contact.hs_object_id }}&project={{ deal.dealname }}${sig}`

  return (
    <>
      <div className="page-head">
        <div>
          <h1>Paramètres du questionnaire</h1>
          <p>
            Textes FR/EN, critères notés, seuils et case témoignage. Les réponses déjà reçues gardent le texte du commentaire affiché au client.
            {ro && ' Votre compte est en lecture seule.'}
          </p>
        </div>
      </div>

      {msg && <div className={'alert ' + msg.type} role="status">{msg.text}</div>}

      <section className="card">
        <div className="card-head"><h2>Lien à insérer dans l’email HubSpot</h2></div>
        <p className="muted">
          HubSpot remplace <code>{'{{ deal.hs_object_id }}'}</code> par l’ID du deal : toutes les réponses du projet sont regroupées sur ce deal
          (propriétés CSAT, nombre de réponses, note moyenne et une note par réponse sur sa timeline). L’email doit partir d’un workflow basé sur les deals.
          {session.requireSignature && ' Les liens signés sont activés : la propriété de deal csat_link_signature doit être remplie (tools/hubspot_sign_deals.php).'}
        </p>
        <div className="field">
          <span>Lien type</span>
          <div className="code">{emailLink}</div>
        </div>
        <ul className="small muted">
          <li><code>id</code> (obligatoire) : ID du deal HubSpot.</li>
          <li><code>contact</code> (facultatif) : ID du contact qui reçoit l’email. Chaque contact du deal peut alors répondre une fois ; sans <code>contact</code>, le deal ne reçoit qu’une seule réponse par campagne. Le contact doit être associé au deal.</li>
          <li><code>project</code> : pré-remplit le nom du projet, ici le nom du deal (modifiable par le client ; obligatoire pour envoyer l’avis).</li>
          <li><code>ref</code> (facultatif) : référence de livraison, pour interroger plusieurs fois le même deal pendant une campagne (une réponse par référence).</li>
          <li>Langue : celle du navigateur du client (français ou anglais), sinon la langue par défaut. Ajouter <code>&amp;lang=fr</code> ou <code>&amp;lang=en</code> pour l’imposer.</li>
        </ul>
        <p className="small muted">
          Aperçu sans enregistrement : <a href={`${base}?preview=1`} target="_blank" rel="noreferrer">{base}?preview=1</a> (si l’aperçu est autorisé dans config.php).
        </p>
      </section>

      <CaptchaCard />

      <section className="card">
        <div className="card-head"><h2>Général</h2></div>
        <div className="filters">
          <label className="field"><span>Version du questionnaire</span>
            <input id="s-version" type="text" value={form.version} disabled={ro} onChange={(e) => update((f) => { f.version = e.target.value })} />
            <small>Changez-la à chaque modification de contenu : elle est enregistrée avec chaque réponse.</small>
          </label>
          <label className="field"><span>Fin des insatisfaits (note ≤)</span>
            <input id="s-dmax" type="number" min="1" max="3" value={form.thresholds.dissatisfied_max} disabled={ro}
              onChange={(e) => update((f) => { f.thresholds.dissatisfied_max = parseInt(e.target.value || '0', 10) })} />
          </label>
          <label className="field"><span>Fin des neutres (note ≤)</span>
            <input id="s-nmax" type="number" min="2" max="4" value={form.thresholds.neutral_max} disabled={ro}
              onChange={(e) => update((f) => { f.thresholds.neutral_max = parseInt(e.target.value || '0', 10) })} />
          </label>
          <label className="field"><span>Langue par défaut</span>
            <select id="s-deflang" value={form.default_language} disabled={ro} onChange={(e) => update((f) => { f.default_language = e.target.value })}>
              {form.languages.map((l) => <option key={l} value={l}>{LANGS[l]}</option>)}
            </select>
          </label>
        </div>
        <p className="small muted">
          Segments actuels (notes sur 5) : insatisfaits {ranges.dissatisfied.range} · neutres {ranges.neutral.range} · satisfaits {ranges.satisfied.range}.
        </p>
        <div className="toolbar">
          {Object.entries(LANGS).map(([l, name]) => (
            <label key={l} className="check">
              <input type="checkbox" id={'s-lang-' + l} disabled={ro} checked={form.languages.includes(l)}
                onChange={(e) => update((f) => {
                  f.languages = e.target.checked ? [...new Set([...f.languages, l])] : f.languages.filter((x) => x !== l)
                  if (!f.languages.includes(f.default_language)) f.default_language = f.languages[0] || 'fr'
                })} />
              Proposer le {name.toLowerCase()}
            </label>
          ))}
        </div>
      </section>

      <section className="card">
        <div className="card-head"><h2>Case témoignage</h2><span>Affichée sous le commentaire, pour toutes les notes</span></div>
        <label className="check">
          <input type="checkbox" id="s-consent" disabled={ro} checked={form.consent.enabled} onChange={(e) => update((f) => { f.consent.enabled = e.target.checked })} />
          Afficher la case d’autorisation de publication
        </label>
        <small className="muted">Cochée = le client autorise la publication de son commentaire avec son nom et celui de son entreprise. Le texte se modifie plus bas (« Case témoignage »).</small>
      </section>

      <section className="card">
        <div className="card-head"><h2>Critères notés (question 1)</h2><span>Chaque critère est noté de 1 à 5 ou « Non applicable » ; tous sont obligatoires</span></div>
        <div className="texts-grid">
          <span className="head">Critère</span><span className="head">Français</span><span className="head">English</span>
          {Object.entries(CRITERIA).map(([k, label]) => (
            <CriterionRow key={k} k={k} label={label} form={form} ro={ro} update={update} />
          ))}
        </div>
        <small className="muted">Les 4 critères sont fixes (tableau de bord, export et propriétés HubSpot) ; seul leur libellé est modifiable.</small>
      </section>

      <section className="card">
        <div className="card-head"><h2>Textes de l’interface</h2></div>
        <div className="texts-grid">
          <span className="head">Élément</span><span className="head">Français</span><span className="head">English</span>
          {TEXT_LABELS.map(([k, label]) => (
            <TextRow key={k} k={k} label={label} form={form} ro={ro} update={update} />
          ))}
        </div>
      </section>

      {!ro && (
        <div className="sticky-actions">
          <button type="button" className="btn" onClick={save} disabled={busy}>{busy ? 'Enregistrement…' : 'Enregistrer'}</button>
        </div>
      )}
    </>
  )
}

function CriterionRow({ k, label, form, ro, update }) {
  return (
    <>
      <label className="key" htmlFor={`c-${k}-fr`}>{label}</label>
      {['fr', 'en'].map((l) => (
        <textarea key={l} id={`c-${k}-${l}`} rows="2" disabled={ro} value={form.texts[l].criteria[k]}
          onChange={(e) => update((f) => { f.texts[l].criteria[k] = e.target.value })} />
      ))}
    </>
  )
}

function TextRow({ k, label, form, ro, update }) {
  const long = ['description', 'ratingBefore', 'criteriaTitle', 'commentTitle', 'consent', 'captchaError', 'sendError', 'invalidText', 'closedText', 'alreadyText', 'thanksText'].includes(k)
  return (
    <>
      <label className="key" htmlFor={`t-${k}-fr`}>{label}</label>
      {['fr', 'en'].map((l) =>
        long ? (
          <textarea key={l} id={`t-${k}-${l}`} rows="3" disabled={ro} value={form.texts[l][k]} onChange={(e) => update((f) => { f.texts[l][k] = e.target.value })} />
        ) : (
          <input key={l} id={`t-${k}-${l}`} type="text" disabled={ro} value={form.texts[l][k]} onChange={(e) => update((f) => { f.texts[l][k] = e.target.value })} />
        ),
      )}
    </>
  )
}
