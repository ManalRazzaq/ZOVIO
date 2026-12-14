# ZOVIO Restaurant Ordering, Dine-In & AI Assistant System — Documentation Index

Welcome to the official engineering, architecture, security, and AI-agent documentation for **ZOVIO** (`c:\xampp\htdocs\restaurant_system`).

> [!IMPORTANT]
> **Documentation Scope & Distinction**
> - All files in `docs/` are **project documentation** derived strictly from static inspection of the existing ZOVIO PHP/MySQL/JS codebase.
> - `docs/agents/*.md` are **role blueprints and workflow specifications** for AI-assisted development. They are **not** active Antigravity workspace agent configurations or runtime rules (no `.agent/` or `.gemini/` workspace config files exist in this repository).
> - All 7 identified security vulnerabilities in `docs/security/SECURITY_AUDIT.md` remain **OPEN / UNRESOLVED** until remediated and verified in code.

---

## Navigation

### 1. Core Governance & Planning
| Document | Description |
|---|---|
| [BRAIN.md](BRAIN.md) | Master execution plan, project mission, current state, and phase roadmap |
| [AGENT_RULES.md](AGENT_RULES.md) | Global rules, evidence-only policy, and strict non-invention constraints |
| [TASKS.md](TASKS.md) | Feature & task tracker (Implemented, Partially Implemented, Missing, Needs Verification) |
| [DECISION_LOG.md](DECISION_LOG.md) | Recorded architectural and implementation decisions observed in the codebase |

### 2. Phase 1 — Agent Role Specifications (`docs/agents/`)
| Document | Role |
|---|---|
| [agents/README.md](agents/README.md) | Agent system overview, handoff protocol, and distinction from active IDE configs |
| [agents/01-master-orchestrator.md](agents/01-master-orchestrator.md) | Master Orchestrator Agent |
| [agents/02-software-architect.md](agents/02-software-architect.md) | Software Architect Agent |
| [agents/03-ui-ux-agent.md](agents/03-ui-ux-agent.md) | UI/UX Agent |
| [agents/04-php-backend-api-agent.md](agents/04-php-backend-api-agent.md) | PHP Backend & API Agent |
| [agents/05-database-agent.md](agents/05-database-agent.md) | Database Agent |
| [agents/06-security-agent.md](agents/06-security-agent.md) | Security Agent |
| [agents/07-zovio-ai-agent.md](agents/07-zovio-ai-agent.md) | ZOVIO AI Agent |
| [agents/08-testing-code-review-agent.md](agents/08-testing-code-review-agent.md) | Testing & Code Review Agent |

### 3. Phase 2 — Architecture & Engineering (`docs/architecture/`)
| Document | Description |
|---|---|
| [architecture/REQUIREMENTS.md](architecture/REQUIREMENTS.md) | Functional & non-functional requirements mapped to actual status |
| [architecture/ARCHITECTURE.md](architecture/ARCHITECTURE.md) | System architecture, module boundaries, and request flows |
| [architecture/DATABASE_SCHEMA.md](architecture/DATABASE_SCHEMA.md) | Actual MySQL `restaurant_db` schema (11 tables) & auto-seeding |
| [architecture/DATA_MODEL.md](architecture/DATA_MODEL.md) | Entities, relationships, enums, and cart-to-order transformations |
| [architecture/API_SPECIFICATIONS.md](architecture/API_SPECIFICATIONS.md) | Contracts for `api/zovio-ai.php` and `submit-review.php` |
| [architecture/AI_SEARCH_ALGORITHMS.md](architecture/AI_SEARCH_ALGORITHMS.md) | Problem formulation, state space, BFS, DFS, UCS, and A* route search |
| [architecture/DESIGN_SYSTEM.md](architecture/DESIGN_SYSTEM.md) | UI tokens, typography, Bootstrap 5, Dark Mode, and AI widget |
| [architecture/STATE_MANAGEMENT.md](architecture/STATE_MANAGEMENT.md) | PHP `$_SESSION`, `localStorage` (`foods_inn_cart`, `zovio_theme`), and AI context |
| [architecture/ERROR_HANDLING.md](architecture/ERROR_HANDLING.md) | Observed PDO/JSON error handling and gaps |
| [architecture/PERFORMANCE_GUIDELINES.md](architecture/PERFORMANCE_GUIDELINES.md) | Query, asset, image, and CDN performance guidelines |
| [architecture/DEPENDENCY_POLICY.md](architecture/DEPENDENCY_POLICY.md) | PHP extensions, external CDNs, and no-build policy |

### 4. Phase 3 — Security & Threat Model (`docs/security/`)
| Document | Description |
|---|---|
| [security/SECURITY_AUDIT.md](security/SECURITY_AUDIT.md) | All 7 discovered vulnerabilities with file & line references |
| [security/SECURITY_HARDENING.md](security/SECURITY_HARDENING.md) | Summary of implemented security hardening controls (Phases 5A–5D) |
| [security/THREAT_MODEL.md](security/THREAT_MODEL.md) | Attack surfaces, trust boundaries, and mitigation priorities |
| [security/SECURITY_CHECKLIST.md](security/SECURITY_CHECKLIST.md) | Actionable security verification checklist for PHP, Auth, Cart, and Admin |

### 5. Operations, Testing & Roadmap (`docs/operations/`)
| Document | Description |
|---|---|
| [operations/TESTING_STRATEGY.md](operations/TESTING_STRATEGY.md) | Verification plan (manual, security, API, E2E) |
| [operations/COMPREHENSIVE_TESTING_REPORT.md](operations/COMPREHENSIVE_TESTING_REPORT.md) | Observed runtime & security regression test results |
| [operations/CODE_REVIEW_CHECKLIST.md](operations/CODE_REVIEW_CHECKLIST.md) | Pre-merge and security code review checklist |
| [operations/MIGRATION_STRATEGY.md](operations/MIGRATION_STRATEGY.md) | Safe schema & codebase evolution beyond `config/db.php` |
| [operations/DEPLOYMENT.md](operations/DEPLOYMENT.md) | Local XAMPP setup and production deployment hardening |
| [operations/RELEASE_CHECKLIST.md](operations/RELEASE_CHECKLIST.md) | Pre-release gate and rollback checks |
| [operations/ROADMAP.md](operations/ROADMAP.md) | Feature roadmap (security fixes, payments, notifications, AI upgrades) |
| [operations/FUTURE_SCALABILITY.md](operations/FUTURE_SCALABILITY.md) | Long-term architectural & infrastructure scaling plan |

### 6. Phase 4 — Development Phase Prompts (`docs/prompts/`)
| Document | Description |
|---|---|
| [prompts/01-security-remediation-prompt.md](prompts/01-security-remediation-prompt.md) | Prompt for fixing the 7 open security vulnerabilities |
| [prompts/02-maintenance-and-bugfix-prompt.md](prompts/02-maintenance-and-bugfix-prompt.md) | Prompt for safe maintenance and bug fixes |
| [prompts/03-testing-and-verification-prompt.md](prompts/03-testing-and-verification-prompt.md) | Prompt for runtime XAMPP/MySQL verification and security testing |
| [prompts/04-feature-improvement-prompt.md](prompts/04-feature-improvement-prompt.md) | Prompt for implementing new features safely |
