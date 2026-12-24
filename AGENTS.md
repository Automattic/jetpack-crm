# Jetpack CRM

## Before you open a PR

### Review before you ask for review

Do not open a PR or mark the work complete until you have reviewed the entire branch against `trunk`. Repeat the review after each round of changes. If you cannot complete the review, explain what blocked it to the contributor and stop before opening the PR.

1. Simplify first, because simplifying can introduce bugs of its own. In Claude Code, run `/simplify`.
2. Then ask a separate reviewer subagent to review the full diff if one is available. Otherwise, review it yourself. Check the change against the linked issue or, if there is none, the contributor's request. Use the `requesting-code-review` skill from [superpowers](https://github.com/obra/superpowers/tree/main), which works in Claude Code, Codex and other agents. In Claude Code, `/code-review` also works.

Without these, use your tool's equivalents: a pass for needless complexity, then a code review for correctness, security, and whether the change does what the issue asks.

Repeat both steps until only minor findings, or none, are left. Fix the bugs your change introduces. If the review finds a bug that was there before your change, open an issue for it or mention it in the PR description; don't widen the PR to fix it. The exception is a security bug that was there before: issues and PRs are public, so tell the contributor to report it through [HackerOne](https://hackerone.com/automattic/) instead, and leave it out of the PR, commits and comments.

### Test your change

Set up the site as below, then run `make lint` and `make test`, plus `npm run test:js` if you changed JavaScript. `make lint` checks committed changes against your local `trunk`, so commit first and make sure `trunk` is up to date, or it reports other people's changes. Passing tests aren't enough, so try the change on a running site before you ask for review, and again after changes from review. For a bug, reproduce it first, then check that the fix makes it go away. For a feature, go through what the issue asks for. A change that can't affect a running site, such as tests or tooling, doesn't need the site check, but still needs the lint and test commands. Only a docs-only change can skip those too. Say so in the PR description if you skip either.

To set up the site, from the main checkout:

1. Run `make install`, then `npm run build`. Most built files aren't in git, and without them the plugin's styles and some third-party scripts don't load. Build again after changing Sass or CSS, or the site keeps the old styles. It loads the plugin's JavaScript unminified, so that doesn't need a rebuild.
2. Check `docker ps`. All checkouts share the `zero-bs-crm` Docker project name, so if `zero-bs-crm` containers are already running and you didn't start them from this checkout, ask the contributor first.
3. Run `make up`. The site is at http://localhost:8888 (admin/password), and the PHPUnit site is on port 8889. If another project is using either port, run `WP_ENV_PORT=8890 WP_ENV_TESTS_PORT=8891 make up` instead, and use the same variables every time you run `make up`. The other `make` commands don't need them.

Create git worktrees under `.claude/worktrees/` and run `make worktree-link` once in each. There, `make test` tests the worktree's code, but the site runs the main checkout's. Don't run `make up` in the worktree: `make test` can't find its files then. To try the change on the site, commit it, run `git checkout --detach <branch>` in the main checkout, and build there. If the main checkout has uncommitted changes, ask the contributor first. When you're done, switch it back to the branch it was on and build again.

If the contributor asks for help testing, set up the site for them, then give them the steps to check the change, and to reproduce the bug if there is one.

### Write the PR description

`gh pr create --body` skips the PR template, so copy its sections from `.github/pull_request_template.md` yourself. Under `### Release Notes`, write a line for site owners. Leave it empty only if they won't notice the change, because an empty section keeps the PR out of the changelog.

## Agent skills

### Issue tracker

Issues live in the repo's GitHub Issues (`Automattic/jetpack-crm`), managed via the `gh` CLI. See `docs/agents/issue-tracker.md`.

### Triage labels

The five canonical triage roles, each label string equal to its name. See `docs/agents/triage-labels.md`.

### Domain docs

Single-context — one `CONTEXT.md` and `docs/adr/` at the repo root. See `docs/agents/domain.md`.
