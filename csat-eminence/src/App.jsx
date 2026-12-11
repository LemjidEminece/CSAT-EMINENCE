import { useEffect, useState } from 'react'
import { DEFAULT_CONFIG, A11Y } from './defaultContent.js'
import { getConfig, getStatus, submitResponse } from './api.js'
import { captchaToken, loadCaptcha } from './captcha.js'
import Header from './components/Header.jsx'
import Footer from './components/Footer.jsx'
import { CriteriaStep, CommentStep } from './components/Steps.jsx'
import StatusScreen from './components/StatusScreen.jsx'

// Lien envoyé par HubSpot :
//   ?id={{ deal.hs_object_id }}[&contact={{ contact.hs_object_id }}][&project={{ deal.dealname }}][&ref=…][&c=CAMPAGNE][&lang=en][&sig=…]
// id : le deal qui regroupe les réponses. contact (facultatif) : chaque contact du deal peut répondre une fois ;
// sans contact, une seule réponse par deal. project pré-remplit le nom du projet (modifiable).
const params = new URLSearchParams(window.location.search)
const LINK = {
  id: (params.get('id') || '').trim(),
  contact: (params.get('contact') || '').trim(),
  sig: params.get('sig') || '',
  ref: (params.get('ref') || '').trim(),
  lang: params.get('lang') || '',
  campaign: params.get('c') || '',
  preview: params.get('preview') === '1',
}
const INITIAL_PROJECT = (params.get('project') || '').slice(0, 120)

// Première langue préférée du navigateur parmi celles proposées (fr-CH → fr, en-US → en).
const browserLang = (available) => {
  const prefs = navigator.languages && navigator.languages.length ? navigator.languages : [navigator.language || '']
  for (const p of prefs) {
    const code = String(p).toLowerCase().split('-')[0]
    if (available.includes(code)) return code
  }
  return ''
}

const STAR = 'M24 4.5 29.9 17l13.6 1.8-9.9 9.5 2.5 13.6L24 35.4l-12.1 6.5 2.5-13.6-9.9-9.5L18.1 17 24 4.5Z'
const FOLDER = 'M3 7a2 2 0 0 1 2-2h5l2 3h7a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z'

export default function App() {
  const [config, setConfig] = useState(null)
  const [screen, setScreen] = useState('loading') // loading | survey | thanks | already | invalid | closed
  const [preview, setPreview] = useState(false)
  const [lang, setLang] = useState('en')
  const [project, setProject] = useState(INITIAL_PROJECT)
  const [projectError, setProjectError] = useState(false)
  const [score, setScore] = useState(null)
  const [step, setStep] = useState(0)
  const [criteria, setCriteria] = useState({}) // clé → 1..5 | 'na'
  const [missing, setMissing] = useState([])
  const [missingToken, setMissingToken] = useState(0)
  const [comment, setComment] = useState('')
  const [commentError, setCommentError] = useState(false)
  const [consentChecked, setConsentChecked] = useState(false)
  const [sending, setSending] = useState(false)
  const [sendError, setSendError] = useState(false)
  const [focusToken, setFocusToken] = useState(0)
  const [revealToken, setRevealToken] = useState(0)

  useEffect(() => {
    let cancelled = false
    ;(async () => {
      let cfg = DEFAULT_CONFIG
      try {
        const r = await getConfig()
        if (r.ok && r.data?.texts) cfg = r.data
      } catch {
        /* API injoignable : contenu de secours */
      }
      // Langue : ?lang= du lien, sinon langue du navigateur (si proposée), sinon langue par défaut.
      const startLang = cfg.languages.includes(LINK.lang) ? LINK.lang : browserLang(cfg.languages) || cfg.default_language
      let next = 'survey'
      let isPreview = false
      if (!LINK.id) {
        if (LINK.preview && cfg.allow_preview) isPreview = true
        else next = 'invalid'
      } else if (!/^[0-9]{1,20}$/.test(LINK.id) || !/^[0-9]{0,20}$/.test(LINK.contact) || !/^[A-Za-z0-9_.:-]{0,64}$/.test(LINK.ref)) {
        next = 'invalid'
      } else {
        try {
          const s = await getStatus(LINK)
          if (s.ok && s.data?.state === 'answered') next = 'already'
          else if (s.ok && s.data?.state === 'closed') next = 'closed'
          else if (s.ok && s.data?.state === 'invalid') next = 'invalid'
        } catch {
          /* statut inconnu : on affiche le questionnaire, le serveur refusera un doublon */
        }
      }
      if (cancelled) return
      setConfig(cfg)
      setLang(startLang)
      setPreview(isPreview)
      setScreen(next)
      // Protection anti-robot activée dans le back-office : reCAPTCHA v3 chargé dès l'ouverture.
      if (next === 'survey' && !isPreview && cfg.captcha?.siteKey) loadCaptcha(cfg.captcha.siteKey).catch(() => {})
    })()
    return () => {
      cancelled = true
    }
  }, [])

  const t = config ? config.texts[lang] : DEFAULT_CONFIG.texts.en
  const a11y = A11Y[lang] || A11Y.en
  const keys = config?.criteria || DEFAULT_CONFIG.criteria
  const consentOn = !!config?.consent?.enabled

  useEffect(() => {
    document.documentElement.lang = lang
    document.title = t.title
  }, [lang, t.title])

  function selectScore(n) {
    const first = score === null
    setScore(n)
    if (first) setRevealToken((x) => x + 1)
  }

  function changeProject(value) {
    setProject(value.slice(0, 120))
    setProjectError(false)
  }

  // Nom du projet obligatoire (comme dans la maquette) : vérifié à chaque étape.
  function validateProject() {
    if (project.trim()) return true
    setProjectError(true)
    document.getElementById('projectName')?.focus()
    return false
  }

  function changeCriterion(key, value) {
    setCriteria((c) => ({ ...c, [key]: value }))
    setMissing((m) => m.filter((k) => k !== key))
  }

  function validateCriteria() {
    if (!validateProject()) return
    const empty = keys.filter((k) => criteria[k] === undefined)
    setMissing(empty)
    if (empty.length) {
      setMissingToken((x) => x + 1)
      return
    }
    setStep(1)
    setFocusToken((x) => x + 1)
  }

  async function submit() {
    if (sending || !validateProject()) return
    if (!comment.trim()) {
      setCommentError(true)
      document.getElementById('comment')?.focus()
      return
    }
    if (preview) {
      setScreen('thanks')
      window.scrollTo(0, 0)
      return
    }
    setSending(true)
    setSendError(false)
    try {
      let token
      if (config.captcha?.siteKey) {
        try {
          token = await captchaToken(config.captcha.siteKey, config.captcha.action)
        } catch {
          // reCAPTCHA bloqué (bloqueur de publicité…) ou injoignable : message dédié, réponses conservées.
          setSendError('captchaError')
          return
        }
      }
      const r = await submitResponse({
        captchaToken: token,
        dealId: LINK.id,
        contactId: LINK.contact || undefined,
        sig: LINK.sig || undefined,
        campaign: LINK.campaign || undefined,
        ref: LINK.ref || undefined,
        language: lang,
        surveyVersion: config.version,
        score,
        project: project.trim(),
        criteria: Object.fromEntries(keys.map((k) => [k, criteria[k]])),
        comment: comment.trim(),
        testimonialChecked: consentOn ? consentChecked : undefined,
      })
      const code = r.data?.error
      if (r.ok) setScreen('thanks')
      else if (r.status === 409) setScreen('already')
      else if (r.status === 410) setScreen('closed')
      else if (code === 'invalid_link') setScreen('invalid')
      else if (code === 'captcha_failed') setSendError('captchaError')
      else setSendError(true)
      if (r.ok || r.status === 409 || r.status === 410 || code === 'invalid_link') window.scrollTo(0, 0)
    } catch {
      setSendError(true)
    } finally {
      setSending(false)
    }
  }

  const languages = config ? config.languages : []
  const labels = [t.label1, t.label2, t.label3, t.label4, t.label5]
  const projectName = project.trim() || t.projectFallback

  return (
    <main className="page">
      <Header lang={lang} languages={screen === 'loading' ? [] : languages} tagline={t.tagline} onLanguage={setLang} languageLabel={a11y.language} />

      {screen === 'loading' && <div className="loading" role="status" aria-label={a11y.loading} />}

      {screen === 'survey' && preview && <p className="preview-banner">{t.previewNotice}</p>}

      {screen === 'survey' && (
        <section id="survey" className="survey">
          <div className="intro">
            <h1 id="introTitle">{t.introTitle}</h1>
            <div className="delivery-fields">
              <div className="delivery-field">
                <label htmlFor="projectName">{t.projectLabel}</label>
                <div className="delivery-input-wrap">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                    <path d={FOLDER} />
                  </svg>
                  <input
                    id="projectName"
                    type="text"
                    maxLength={120}
                    autoComplete="off"
                    required
                    placeholder={t.projectPlaceholder}
                    value={project}
                    aria-describedby="projectError"
                    aria-invalid={projectError ? 'true' : undefined}
                    onChange={(e) => changeProject(e.target.value)}
                  />
                </div>
                <p className="error" id="projectError" role="alert" hidden={!projectError}>
                  {projectError ? t.error : ''}
                </p>
              </div>
            </div>
            <p className="description" id="introText">
              {t.description}
            </p>
          </div>

          <div className="panel">
            <div className="panel-top">
              <span id="scoreDisplay" className="score-display" aria-hidden="true">
                {score === null ? '— / 5' : `${score} / 5`}
              </span>
            </div>
            <h2 id="ratingTitle">
              {t.ratingBefore}
              {projectName}
              {t.ratingAfter}
            </h2>
            <div className="scores" id="scores" role="group" aria-labelledby="ratingTitle">
              {[1, 2, 3, 4, 5].map((n) => (
                <button
                  key={n}
                  type="button"
                  className={'rating' + (score !== null && n <= score ? ' filled' : '')}
                  data-score={n}
                  aria-pressed={score === n ? 'true' : 'false'}
                  aria-label={`${a11y.overall} — ${n} / 5 — ${labels[n - 1]}`}
                  onClick={() => selectScore(n)}
                  disabled={sending}
                >
                  <span className="star" aria-hidden="true">
                    <svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                      <path d={STAR} />
                    </svg>
                  </span>
                  <span className="rating-label">{labels[n - 1]}</span>
                </button>
              ))}
            </div>
            {score !== null && step === 0 && (
              <CriteriaStep
                t={t}
                keys={keys}
                values={criteria}
                missing={missing}
                missingToken={missingToken}
                onChange={changeCriterion}
                onNext={validateCriteria}
                focusToken={focusToken}
                revealToken={revealToken}
              />
            )}
            {score !== null && step === 1 && (
              <CommentStep
                t={t}
                value={comment}
                showError={commentError}
                onChange={(v) => {
                  setComment(v)
                  setCommentError(false)
                  setSendError(false)
                }}
                consent={consentOn ? { checked: consentChecked, onChange: setConsentChecked } : null}
                onBack={() => {
                  setStep(0)
                  setFocusToken((x) => x + 1)
                }}
                onNext={submit}
                sending={sending}
                sendError={sendError}
                focusToken={focusToken}
              />
            )}
          </div>
        </section>
      )}

      {screen === 'thanks' && <StatusScreen id="thanks" title={t.thanksTitle} text={t.thanksText} check />}
      {screen === 'already' && <StatusScreen id="already" title={t.alreadyTitle} text={t.alreadyText} check />}
      {screen === 'invalid' && <StatusScreen id="invalid" title={t.invalidTitle} text={t.invalidText} />}
      {screen === 'closed' && <StatusScreen id="closed" title={t.closedTitle} text={t.closedText} />}

      {screen === 'survey' && !preview && config?.captcha && <CaptchaNotice lang={lang} />}

      <Footer t={t} />
    </main>
  )
}

// Mention imposée par Google quand le badge reCAPTCHA est masqué (voir csat.css).
function CaptchaNotice({ lang }) {
  const fr = lang === 'fr'
  return (
    <p className="captcha-notice">
      {fr ? 'Ce questionnaire est protégé par reCAPTCHA. Les ' : 'This survey is protected by reCAPTCHA. The Google '}
      <a href="https://policies.google.com/privacy" target="_blank" rel="noreferrer">{fr ? 'règles de confidentialité' : 'Privacy Policy'}</a>
      {fr ? ' et les ' : ' and '}
      <a href="https://policies.google.com/terms" target="_blank" rel="noreferrer">{fr ? 'conditions d’utilisation' : 'Terms of Service'}</a>
      {fr ? ' de Google s’appliquent.' : ' apply.'}
    </p>
  )
}
