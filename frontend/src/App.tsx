import {
  ArrowDown,
  ArrowRight,
  BarChart3,
  BookOpen,
  Bus,
  CalendarDays,
  ChevronDown,
  ChevronLeft,
  ChevronRight,
  Gamepad2,
  Menu,
  Receipt,
  Utensils,
  Wallet,
} from 'lucide-react'

import './App.css'
import AuthPage from './AuthPage'

const categories = [
  { name: 'Food', description: 'Meals, snacks, and coffee between classes.', icon: Utensils },
  { name: 'Transport', description: 'Daily fares, fuel, and campus commutes.', icon: Bus },
  { name: 'School', description: 'Projects, printing, books, and supplies.', icon: BookOpen },
  { name: 'Fun', description: 'Hangouts, hobbies, games, and small treats.', icon: Gamepad2 },
]

const recentExpenses = [
  { name: 'Campus lunch', category: 'Food', amount: '₱90.00' },
  { name: 'Jeepney fare', category: 'Transport', amount: '₱50.00' },
  { name: 'Printed handouts', category: 'School', amount: '₱120.00' },
]

const steps = [
  {
    number: '01',
    title: 'Set your monthly plan',
    description: 'Start with your allowance, then assign realistic amounts to the things you need.',
    icon: Wallet,
  },
  {
    number: '02',
    title: 'Record everyday spending',
    description: 'Log purchases in seconds and keep each expense in the right category.',
    icon: Receipt,
  },
  {
    number: '03',
    title: 'Review your patterns',
    description: 'See where your money goes and adjust before the month gets away from you.',
    icon: BarChart3,
  },
]

function Brand() {
  return (
    <a className="brand" href="#top" aria-label="Budget Planner home">
      <span className="brand-mark" aria-hidden="true"><span /><span /></span>
      <span>Budget Planner</span>
    </a>
  )
}

function LandingPage() {
  return (
    <div className="landing-page">
      <header className="site-header">
        <Brand />

        <nav className="desktop-nav" aria-label="Primary navigation">
          <a href="#how-it-works">How it works</a>
          <a href="#student-toolkit">Student toolkit</a>
          <a href="#why-it-helps">Why it helps</a>
        </nav>

        <div className="desktop-auth">
          <a className="text-link" href="/signup">Sign up</a>
          <a className="button button-dark button-small" href="/login">Log in</a>
        </div>

        <details className="mobile-nav">
          <summary aria-label="Open navigation menu"><Menu aria-hidden="true" /></summary>
          <nav aria-label="Mobile navigation">
            <a href="#how-it-works">How it works</a>
            <a href="#student-toolkit">Student toolkit</a>
            <a href="#why-it-helps">Why it helps</a>
            <a href="/signup">Sign up</a>
            <a href="/login">Log in</a>
          </nav>
        </details>
      </header>

      <main>
        <section className="hero" id="top" aria-labelledby="hero-title">
          <div className="hero-copy">
            <p className="eyebrow">Built for student life</p>
            <h1 id="hero-title">Make every peso count.</h1>
            <p className="hero-description">
              Plan your allowance, track everyday expenses, and know what is left before the month ends.
            </p>

            <div className="hero-actions">
              <a className="button button-accent" href="/signup">
                Start planning free
                <ArrowRight aria-hidden="true" />
              </a>
              <a className="button button-quiet" href="#how-it-works">See how it works</a>
            </div>

            <p className="hero-note">No spreadsheets. No finance jargon. Just a clearer view of your money.</p>
          </div>

          <div className="product-stage" aria-label="Sample student budget dashboard">
            <article className="phone-preview">
              <header className="phone-header">
                <div>
                  <p className="preview-label">Sample student plan</p>
                  <h2>June</h2>
                </div>
                <button className="avatar" type="button" aria-label="Sample profile" disabled>MJ</button>
              </header>

              <section className="balance-card" aria-label="Sample daily meal budget">
                <div>
                  <p>Safe to spend today</p>
                  <strong>₱60.00</strong>
                  <span>₱90.00 spent · ₱150.00 meal limit</span>
                </div>
                <div className="progress-ring" aria-label="60 percent of today's meal limit spent"><span>60%</span></div>
              </section>

              <div className="mini-stats">
                <div><span>Planning balance</span><strong>₱4,900.00</strong><small>Reserved for future needs</small></div>
                <div><span>Actual balance</span><strong>₱8,050.00</strong><small>₱1,950.00 already spent</small></div>
              </div>

              <section className="recent-spending" aria-labelledby="recent-title">
                <div className="section-heading"><h3 id="recent-title">Recent spending</h3><span>Today</span></div>
                <ul>
                  {recentExpenses.map((expense) => (
                    <li key={expense.name}>
                      <span className="expense-icon" aria-hidden="true">{expense.category.slice(0, 1)}</span>
                      <span className="expense-copy"><strong>{expense.name}</strong><span>{expense.category}</span></span>
                      <strong>{expense.amount}</strong>
                    </li>
                  ))}
                </ul>
              </section>

              <div className="preview-nav" aria-hidden="true"><span className="active" /><span /><span /><span /></div>
            </article>
          </div>

          <aside className="plan-summary" aria-labelledby="plan-summary-title">
            <div className="summary-top">
              <p className="summary-kicker">Your month at a glance</p>
              <h2 id="plan-summary-title">June plan</h2>
              <p>A sample month: ₱150.00 for meals on 22 eligible days. Planning reserves money; recording expenses changes your actual balance.</p>
            </div>

            <dl className="summary-values">
              <div><dt>Monthly allowance</dt><dd>₱10,000.00</dd></div>
              <div><dt>Planned meals</dt><dd>₱3,300.00</dd></div>
              <div><dt>Other allocations</dt><dd>₱1,800.00</dd></div>
              <div><dt>Planning balance</dt><dd>₱4,900.00</dd></div>
              <div><dt>Actual balance</dt><dd>₱8,050.00</dd></div>
            </dl>

            <div className="month-controls" aria-label="Sample month navigation">
              <button type="button" aria-label="Previous month" disabled><ChevronLeft aria-hidden="true" /></button>
              <button type="button" aria-label="Next month" disabled><ChevronRight aria-hidden="true" /></button>
            </div>

            <a className="scroll-cue" href="#student-toolkit">Explore the toolkit<ArrowDown aria-hidden="true" /></a>
          </aside>

          <div className="toolkit-band" id="student-toolkit">
            <div className="toolkit-intro">
              <p className="eyebrow">Student toolkit</p>
              <h2>Everyday money, sorted.</h2>
            </div>

            <div className="category-grid">
              {categories.map(({ name, description, icon: Icon }) => (
                <article className="category-card" key={name}>
                  <Icon aria-hidden="true" />
                  <div><h3>{name}</h3><p>{description}</p></div>
                </article>
              ))}
            </div>

            <div className="benefit-grid" id="why-it-helps">
              <article><CalendarDays aria-hidden="true" /><strong>Monthly overview</strong><span>Know what is left before month-end.</span></article>
              <article><ChevronDown aria-hidden="true" /><strong>Sunday–Saturday</strong><span>Review each week in the rhythm you already use.</span></article>
            </div>
          </div>
        </section>

        <section className="how-it-works" id="how-it-works" aria-labelledby="how-title">
          <div className="section-intro">
            <p className="eyebrow">How it works</p>
            <h2 id="how-title">A calmer way to handle your allowance.</h2>
            <p>Build a plan in minutes, then make small updates as student life happens.</p>
          </div>

          <div className="steps-grid">
            {steps.map(({ number, title, description, icon: Icon }) => (
              <article className="step-card" key={number}>
                <span className="step-number">{number}</span>
                <Icon aria-hidden="true" />
                <h3>{title}</h3>
                <p>{description}</p>
              </article>
            ))}
          </div>
        </section>

        <section className="closing-cta" aria-labelledby="closing-title">
          <div><p className="eyebrow">Start with what you have</p><h2 id="closing-title">Your allowance deserves a plan.</h2></div>
          <div>
            <p>See the month clearly, spend with intention, and keep room for the things that matter.</p>
            <div className="closing-actions">
              <a className="button button-light" href="/signup">Create your free plan<ArrowRight aria-hidden="true" /></a>
              <a className="footer-login" href="/login">Already have an account? Log in</a>
            </div>
          </div>
        </section>
      </main>

      <footer className="site-footer">
        <Brand />
        <p>Simple budgeting for busy student life.</p>
        <nav aria-label="Legal links"><a href="/privacy">Privacy</a><a href="/terms">Terms</a></nav>
      </footer>
    </div>
  )
}

export default function App() {
  const path = window.location.pathname.replace(/\/$/, '')
  return ['/signup', '/login', '/verify-email', '/dashboard'].includes(path) ? <AuthPage /> : <LandingPage />
}
