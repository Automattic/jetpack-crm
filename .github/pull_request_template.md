Fixes #

## What

<!-- What the PR changes. -->

## Why

<!-- What was wrong or missing. -->

## Testing

<!--
Steps on a running site: what you did and what you see now. For a bug, also what you saw
before the fix.
Automated tests alone aren't enough. See "Test your change" in AGENTS.md, including how to
set up the Docker site. If the change can't affect a running site, such as docs or tests,
say so.
-->

## Checklist

- [ ] Ran a simplify pass, then a code review, and fixed everything my change introduced, apart from minor findings. See "Review before you ask for review" in AGENTS.md.
- [ ] Tested the change on a running site, as described above, or it can't affect one.
- [ ] `make lint` and `make test` pass (and `npm run test:js` for JavaScript changes), or this PR only changes docs.

<!--
The release note is copied into the changelog. Write one line for site owners. If they won't
notice the change, delete the line and leave the heading, and the PR is left out of the
changelog. Keep this section last.
-->
### Release Notes

* Replace this line with what site owners will notice.
