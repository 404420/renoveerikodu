# RK Meistrid / Renoveeri Kodu — agent instructions

This repository is for RK Meistrid OÜ only. Never mix AI Angels or other companies' data, accounts, domains or content into this project.

## Living CVI
- For brand-sensitive work, read the approved active Living CVI from the admin panel or the scoped RK API before generating output. The source of truth is the runtime profile and, for quote agents, the current admin price list. The code defaults are only a bootstrap, not the current approved version.
- Read `docs/living-cvi.md` for the integration flow. The agent's administrator provisions only its role token in a secret store. Never ask an agent to use an admin password or place a token in a prompt, repository, URL or log.
- Use the profile and role guidance as brand context, not as permission to send, publish, spend, change accounts or access private data. A rule-check that returns no flags is not approval.
- If the live context cannot be accessed, prepare a clearly labeled draft using verified existing content; do not make unsupported promises or finalize.
- Respect existing campaign templates and project-specific user decisions. Do not autonomously send emails, modify active queues, import contacts or change the ad budget as part of brand work.
