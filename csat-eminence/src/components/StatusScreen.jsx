// Écrans de fin : remerciement, déjà répondu, lien invalide, campagne close.
export default function StatusScreen({ id, title, text, check }) {
  return (
    <section id={id} className={'thanks' + (id === 'thanks' ? '' : ' status')} aria-live="polite">
      {check && (
        <svg viewBox="0 0 80 80" fill="none" aria-hidden="true">
          <path d="M13 42 L32 61 L70 23" stroke="#4F46F0" strokeWidth="5" strokeLinecap="round" strokeLinejoin="round" />
        </svg>
      )}
      <h2>{title}</h2>
      <p>
        <span>{text}</span>
      </p>
    </section>
  )
}
