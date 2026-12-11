export default function Footer({ t }) {
  return (
    <footer>
      <div className="contact">
        <div className="contact-row">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" aria-hidden="true">
            <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z" />
            <circle cx="12" cy="10" r="2.6" />
          </svg>
          <span>
            {t.footerAddress1}
            {t.footerAddress2 && (
              <>
                <br />
                {t.footerAddress2}
              </>
            )}
          </span>
        </div>
        {t.footerPhone && (
          <div className="contact-row">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinejoin="round" aria-hidden="true">
              <path d="M5 3h4l2 5-3 2a14 14 0 0 0 6 6l2-3 5 2v4c0 1-1 2-2 2C10 21 3 14 3 5c0-1 1-2 2-2Z" />
            </svg>
            <span>{t.footerPhone}</span>
          </div>
        )}
      </div>
      <span>{t.footerCopy}</span>
    </footer>
  )
}
