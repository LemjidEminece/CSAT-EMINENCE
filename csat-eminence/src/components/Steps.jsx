import { useEffect, useRef } from 'react'

// Étapes du questionnaire après la note globale (maquette « Eminence_CSAT_White ») :
//   1 / 2 — tableau des 4 critères, chacun noté 1 à 5 ou « Non applicable » ;
//   2 / 2 — commentaire libre + case d'autorisation de publication, puis envoi.

const TOTAL = 2

// Fait apparaître la zone des questions si elle sort de l'écran (comportement de la maquette).
function reveal(el) {
  requestAnimationFrame(() => {
    if (!el) return
    const r = el.getBoundingClientRect()
    if (r.top < 0 || r.bottom > window.innerHeight - 16) el.scrollIntoView({ block: 'start', behavior: 'auto' })
  })
}

function Progress({ t, step }) {
  return (
    <div className="question-progress">
      <span aria-live="polite">
        {t.question} {step + 1} / {TOTAL}
      </span>
      <span className="dots" aria-hidden="true">
        {Array.from({ length: TOTAL }, (_, i) => (
          <span key={i} className={i <= step ? 'on' : ''} />
        ))}
      </span>
    </div>
  )
}

function Actions({ t, step, label, onBack, onNext, sending }) {
  return (
    <div className="actions">
      {step > 0 && (
        <button type="button" className="back" onClick={onBack} disabled={sending}>
          ← {t.back}
        </button>
      )}
      <button type="button" className="primary" onClick={onNext} disabled={sending} aria-busy={sending ? 'true' : undefined}>
        {label}
      </button>
    </div>
  )
}

export function CriteriaStep({ t, keys, values, missing, missingToken, onChange, onNext, focusToken, revealToken }) {
  const areaRef = useRef(null)
  const headingRef = useRef(null)
  const firstMissingRef = useRef(null)
  const options = [1, 2, 3, 4, 5, 'na']
  const labels = [t.label1, t.label2, t.label3, t.label4, t.label5, t.na]

  useEffect(() => {
    if (!focusToken) return
    headingRef.current?.focus({ preventScroll: true })
    reveal(areaRef.current)
  }, [focusToken])

  useEffect(() => {
    if (revealToken) reveal(areaRef.current)
  }, [revealToken])

  // Après « Valider » : focus sur le premier critère sans réponse.
  const firstMissing = keys.find((k) => missing.includes(k))
  useEffect(() => {
    if (missingToken) firstMissingRef.current?.focus()
  }, [missingToken])

  return (
    <div id="questions" className="questions" ref={areaRef}>
      <Progress t={t} step={0} />
      <div className="step">
        <h3 className="criteria-heading" tabIndex={-1} ref={headingRef}>
          {t.criteriaTitle}
        </h3>
        <div className="matrix-wrap">
          <table className="criteria-matrix" aria-label={t.criteriaTitle}>
            <thead>
              <tr>
                <th className="matrix-corner" scope="col">
                  {t.criteriaColumn}
                </th>
                {labels.map((l, i) => (
                  <th key={i} className="matrix-scale" scope="col">
                    {l}
                  </th>
                ))}
              </tr>
            </thead>
            <tbody>
              {keys.map((key) => {
                const isMissing = missing.includes(key)
                const errorId = 'criterionError-' + key
                return (
                  <tr key={key} className={'matrix-row' + (isMissing ? ' missing' : '')} data-criterion={key}>
                    <th className="matrix-title" scope="row" id={'criterion-title-' + key}>
                      {t.criteria[key]}
                      <p className="error" id={errorId} role="alert" hidden={!isMissing}>
                        {isMissing ? t.errorRating : ''}
                      </p>
                    </th>
                    {options.map((v, i) => (
                      <td key={v} className="matrix-cell">
                        <label className="matrix-option">
                          <input
                            type="radio"
                            name={'criterion-' + key}
                            value={String(v)}
                            checked={values[key] === v}
                            aria-label={`${t.criteria[key]} — ${labels[i]}`}
                            aria-describedby={errorId}
                            ref={i === 0 && key === firstMissing ? firstMissingRef : undefined}
                            onChange={() => onChange(key, v)}
                          />
                          <span className="matrix-mobile-label">{labels[i]}</span>
                        </label>
                      </td>
                    ))}
                  </tr>
                )
              })}
            </tbody>
          </table>
        </div>
        <Actions t={t} step={0} label={t.validate + ' →'} onNext={onNext} />
      </div>
    </div>
  )
}

export function CommentStep({ t, value, showError, onChange, consent, onBack, onNext, sending, sendError, focusToken }) {
  const areaRef = useRef(null)
  const inputRef = useRef(null)

  useEffect(() => {
    if (!focusToken) return
    inputRef.current?.focus({ preventScroll: true })
    reveal(areaRef.current)
  }, [focusToken])

  return (
    <div id="questions" className="questions" ref={areaRef}>
      <Progress t={t} step={1} />
      <div className="step">
        <div className="field comment">
          <label htmlFor="comment">{t.commentTitle}</label>
          <textarea
            id="comment"
            name="comment"
            ref={inputRef}
            placeholder={t.placeholder}
            value={value}
            required
            maxLength={5000}
            aria-describedby="commentError"
            aria-invalid={showError ? 'true' : undefined}
            onChange={(e) => onChange(e.target.value)}
          />
          <p id="commentError" className="error" role="alert" hidden={!showError}>
            {showError ? t.error : ''}
          </p>
        </div>

        {consent && (
          <label className="consent">
            <input type="checkbox" id="testimonialAuthorization" checked={consent.checked} onChange={(e) => consent.onChange(e.target.checked)} />
            <span className="consent-copy">{t.consent}</span>
          </label>
        )}

        <Actions t={t} step={1} label={sending ? t.sending : t.submit} onBack={onBack} onNext={onNext} sending={sending} />
        {sendError && (
          <p className="send-error" role="alert">
            {t[sendError] || t.sendError}
          </p>
        )}
      </div>
    </div>
  )
}
