---
name: revue-securite
description: Audit security vulnerabilities in Prevarisc changes against the OWASP Top 10 and save a review report
---

# Security review

Use this skill when asked to review or audit security, including a request to find exploitable vulnerabilities. Use an available security-review agent for the audit when required by the environment.

Use the latest officially published OWASP Top 10 for web applications as the review baseline. Before each review, verify the latest released edition on the official OWASP website (https://owasp.org/www-project-top-ten/), excluding drafts and release candidates, and state the edition used in the report. If verification is unavailable, explicitly disclose this limitation and the edition used; do not claim it is the latest.

Audit the requested changes for exploitable security vulnerabilities, focusing on access control, SQL injection, XSS, CSRF, secrets, cryptography/password hashing, and unsafe environment/configuration settings.

Do not modify application code. Report only evidence-backed findings, prioritized by severity, with file/line, confidence, impact, and a concrete remediation. State explicitly when no issues were found.

Save each review report as a Markdown file in `../docs/security/` relative to the application repository root (`/home/dev/prevarisc-infra/docs/security/` in the local infrastructure checkout). Use the filename format `revue-securite-YYYY-MM-DD-HHhmm.md`, based on the review date and local time; for example, `revue-securite-2026-10-30-11h56.md`. Include the date and time in the report, preserve existing reports without overwriting them, and link to the saved report in the final response. If the destination is unavailable or not writable, explicitly report the blocker instead of silently choosing another location.
