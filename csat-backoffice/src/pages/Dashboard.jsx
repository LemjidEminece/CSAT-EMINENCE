import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { api, qs } from '../api.js'
import { useCampaigns } from '../useCampaigns.js'
import { SEGMENTS, SYNC, TESTIMONIAL, CRITERIA, contactName, fmtDateTime, fmtNum, segOfScore } from '../format.js'

export default function Dashboard() {
  const { campaigns, defaultId } = useCampaigns()
  const [campaign, setCampaign] = useState(null)
  const [stats, setStats] = useState(null)
  const [thresholds, setThresholds] = useState({ dissatisfied_max: 2, neutral_max: 3 })
  const [unhappy, setUnhappy] = useState([])
  const [error, setError] = useState('')

  const selected = campaign ?? defaultId

  useEffect(() => {
    let off = false
    const f = { campaign: selected }
    Promise.all([
      api('/admin/stats' + qs(f)),
      api('/admin/responses' + qs({ ...f, segment: 'dissatisfied', perPage: 10 })),
    ])
      .then(([s, d]) => {
        if (off) return
        setStats(s)
        if (s.thresholds) setThresholds(s.thresholds)
        setUnhappy(d.items)
        setError('')
      })
      .catch((e) => !off && setError(e.message))
    return () => {
      off = true
    }
  }, [selected])

  const max = stats ? Math.max(1, ...stats.byScore.map((x) => x.count)) : 1
  const days = stats ? Object.entries(stats.daily) : []
  const dayMax = Math.max(1, ...days.map(([, n]) => n))
  const total = stats?.total || 0

  return (
    <>
      <div className="page-head">
        <div>
          <h1>Tableau de bord</h1>
          <p>Satisfaction client sur les projets (CSAT). Les chiffres se mettent à jour à chaque nouvelle réponse.</p>
        </div>
        <label className="field" style={{ minWidth: 220 }}>
          <span>Campagne</span>
          <select id="dash-campaign" value={selected} onChange={(e) => setCampaign(e.target.value)}>
            <option value="">Toutes les campagnes</option>
            {campaigns.map((c) => (
              <option key={c.id} value={c.id}>
                {c.name} ({c.code}){c.isActive ? ' — active' : ''}
              </option>
            ))}
          </select>
        </label>
      </div>

      {error && <div className="alert error">{error}</div>}

      {stats && (
        <>
          <div className="grid grid-4">
            <div className="card kpi">
              <span className="kpi-label">Réponses</span>
              <span className="kpi-value">{fmtNum(total)}</span>
              <span className="kpi-note">
                {stats.responseRate !== null ? `${fmtNum(stats.responseRate, 1)} % des ${fmtNum(stats.invited)} invités` : 'Renseignez le nombre d’invités dans Campagnes pour le taux de réponse'}
              </span>
            </div>
            <div className="card kpi">
              <span className="kpi-label">Score CSAT</span>
              <span className="kpi-value">{stats.csat === null ? '—' : fmtNum(stats.csat, 1) + ' %'}</span>
              <span className="kpi-note">Part des notes 4 et 5 sur 5</span>
            </div>
            <div className="card kpi">
              <span className="kpi-label">Note moyenne</span>
              <span className="kpi-value">{stats.averageScore === null ? '—' : fmtNum(stats.averageScore, 1)}</span>
              <span className="kpi-note">sur 5</span>
            </div>
            <Link to="/reponses?testimonial=accepted" className="card kpi">
              <span className="kpi-label">Témoignages autorisés</span>
              <span className="kpi-value">{fmtNum(stats.testimonial.accepted || 0)}</span>
              <span className="kpi-note">Commentaires publiables avec nom et entreprise</span>
            </Link>
          </div>

          <div className="grid grid-2">
            <div className="card">
              <div className="card-head">
                <h2>Répartition des notes</h2>
                <span>Nombre de réponses par note</span>
              </div>
              <div className="bars" role="img" aria-label="Histogramme des notes de 1 à 5">
                {stats.byScore.map(({ score: s, count: n }) => (
                  <div className="bar" key={s}>
                    <span className="bar-value">{n || ''}</span>
                    <div className={'bar-fill ' + segOfScore(s, thresholds)} style={{ height: `${(n / max) * 100}%` }} />
                    <span className="bar-label">{s} ★</span>
                  </div>
                ))}
              </div>
            </div>

            <div className="card">
              <div className="card-head">
                <h2>Segments</h2>
                <span>Classification du questionnaire</span>
              </div>
              <div className="stack" aria-hidden="true">
                {Object.keys(SEGMENTS).map((k) => (
                  <div key={k} className={k} style={{ width: `${stats.segmentsPct[k]}%` }} />
                ))}
              </div>
              <div className="rows">
                {Object.entries(SEGMENTS).map(([k, s]) => (
                  <div className="row" key={k}>
                    <span className={'pill ' + k}>{s.label}</span>
                    <span>
                      <b>{fmtNum(stats.segments[k])}</b> <span className="muted">({fmtNum(stats.segmentsPct[k], 1)} %)</span>
                    </span>
                  </div>
                ))}
              </div>
            </div>
          </div>

          <div className="card">
            <div className="card-head">
              <h2>Note moyenne par critère</h2>
              <span>Sur 5, hors « Non applicable »</span>
            </div>
            <div className="hbars">
              {stats.criteria.map((c) => (
                <div className="hbar" key={c.key}>
                  <span className="hbar-label">{CRITERIA[c.key] || c.label}</span>
                  <span className="hbar-track" aria-hidden="true">
                    <span className="hbar-fill" style={{ width: `${((c.average || 0) / 5) * 100}%` }} />
                  </span>
                  <span className="hbar-value">
                    <b>{c.average === null ? '—' : fmtNum(c.average, 1)}</b>
                    {c.notApplicable > 0 && <span className="muted small"> · {fmtNum(c.notApplicable)} N/A</span>}
                  </span>
                </div>
              ))}
            </div>
          </div>

          <div className="grid grid-2">
            <div className="card">
              <div className="card-head">
                <h2>Derniers insatisfaits</h2>
                <Link to="/reponses?segment=dissatisfied">Voir tous</Link>
              </div>
              {unhappy.length === 0 ? (
                <p className="muted">Aucun client insatisfait sur cette sélection.</p>
              ) : (
                <div className="rows">
                  {unhappy.slice(0, 6).map((r) => (
                    <div className="row" key={r.id}>
                      <span>
                        <span className={'score-badge ' + r.segment}>{r.score}</span>{' '}
                        <Link to={`/reponses?open=${r.id}`}>{contactName(r)}</Link>
                        {r.company && <span className="muted"> · {r.company}</span>}
                        {r.project && <span className="muted"> · {r.project}</span>}
                      </span>
                      <span className="muted small">{fmtDateTime(r.createdAt)}</span>
                    </div>
                  ))}
                </div>
              )}
            </div>

            <div className="card">
              <div className="card-head">
                <h2>Suivi</h2>
              </div>
              <div className="rows">
                <div className="row"><span>Réponses en français</span><b>{fmtNum(stats.byLanguage.fr || 0)}</b></div>
                <div className="row"><span>Réponses en anglais</span><b>{fmtNum(stats.byLanguage.en || 0)}</b></div>
                {Object.entries(TESTIMONIAL).map(([k, label]) =>
                  stats.testimonial[k] ? (
                    <div className="row" key={k}><span>Témoignage : {label.toLowerCase()}</span><b>{fmtNum(stats.testimonial[k])}</b></div>
                  ) : null,
                )}
                {Object.entries(SYNC).map(([k, label]) =>
                  stats.sync[k] ? (
                    <div className="row" key={k}><span>HubSpot : {label.toLowerCase()}</span><b>{fmtNum(stats.sync[k])}</b></div>
                  ) : null,
                )}
              </div>
              {days.length > 0 && (
                <>
                  <h3>Réponses par jour</h3>
                  <div className="daily" role="img" aria-label="Réponses par jour">
                    {days.map(([d, n]) => (
                      <div key={d} title={`${d} : ${n}`} style={{ height: `${(n / dayMax) * 100}%` }} />
                    ))}
                  </div>
                  <div className="row small muted"><span>{days[0][0]}</span><span>{days[days.length - 1][0]}</span></div>
                </>
              )}
            </div>
          </div>
        </>
      )}
    </>
  )
}
