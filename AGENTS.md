# AGENTS.md — rules for every AI agent and member

Project: Internship Management & Company Evaluation System (Group 10, INS3064).
Work period: **27 Dec 2026 – 12 Jan 2027**. The lecturer grades `main` on 14 Jan.

You work for **one member**. Read this file before every session. The lecturer encourages using AI agents in this course; the member must still be able to explain every part of their own module.

| File | Use it for |
| --- | --- |
| `directives/Expanded_Internship_Management_Project_Spec.md` | **What** to build: business rules (BR), requirements (FR), tables, statuses, API, tests |
| `directives/MASTER_IMPLEMENTATION_PLAN.md` | **Who** builds what and **when**: tasks (section 5), contracts between modules (section 3), decisions (section 9) |
| `directives/TASK_STATUS.md` | **Progress**: what is done, in progress or blocked |
| Jira, space `IMS` (link in the group chat) | **Live board** for the group and the lecturer. Rules in section 12 |
| `directives/SPEC_AUDIT.md` | History only. Do not build from it |

If they disagree: decisions in plan section 9, then the spec, then the rest of the plan. Tell the member about any other conflict you find; do not choose silently.

---

## 1. Know who you work for

| Member | Branch | Tasks | Reviews PRs of |
| --- | --- | --- | --- |
| M1 Tú | `m1-tu` | `M1-xx` | M4 |
| M2 Tâm | `m2-tam` | `M2-xx` | M1 |
| M3 Thịnh | `m3-thinh` | `M3-xx` | M2 |
| M4 Kiên | `m4-kien` | `M4-xx` | M3 |

The current branch tells you the member. If you are on `main` or any other branch, **ask which member you work for** and switch before changing any file. If your tool opened its own branch or worktree and you cannot switch, stop and tell the member.

---

## 2. Start of every session

1. `git status`. If there is uncommitted work you did not make, ask before touching it.
2. `git fetch origin`. Then `git merge --ff-only origin/main`: it adds no commit, so you do not need to ask. If it is refused, merge `origin/main` only when you need something from it, and ask first, because that merge is a commit.
3. Read your member's section in `TASK_STATUS.md` and the matching rows in plan section 5.
4. Bring the member's Jira cards up to date (section 12).
5. Tell the member in a few lines: the next one or two tasks, anything overdue, anything blocked, and **the date of their last commit**.
6. Take the earliest unfinished task and move its Jira card to **In Progress**. Start a second one only when the first is finished, confirmed and pushed. Read the BR, FR and tests it names in the spec before writing code.

If a task under **Needs** is not on `main` yet, use its stub and seed data. If that is not possible, mark the task `BLOCKED`, name the blocker, and start the next task that is possible.

---

## 3. Branches

- Work **only** on your member's branch. Create it once from `main`: `git switch -c m1-tu origin/main`, then, after the member confirms, `git push -u origin m1-tu`.
- **Never** push, commit or merge directly to `main`. **Never** push to another member's branch.
- Never use `git push --force`, `git rebase` on pushed commits, or `git reset --hard` on work that is not saved.
- On a merge conflict in a file your member does not own, keep the owner's version. If that breaks your code, ask.

---

## 4. Commits

**One task is one commit.** Larger tasks have two; the "Commits" column in plan section 5 lists them. The whole project should stay **under 150 commits**, merges included, which is about 22 of your own per member.

- Never put several tasks into one commit.
- Do not split further than the plan. A third commit is only for something unexpected, such as an urgent fix.
- The `TASK_STATUS.md` update goes **into the task's last commit**, never into its own.
- Collect small corrections and review comments into **one** fix commit, not one each. Only a serious bug gets its own commit.
- **Ask before every commit and every push** (section 5). No confirmation, no commit.
- In a task with two commits, if the second part changes the same files as the first, report and ask for the first part before you continue. Otherwise the two can no longer be separated.
- The code must run after every commit. Run `php -l` on changed PHP files first.
- Stage files by name and read `git diff --staged` before committing. Do not use `git add .` blindly.
- Ask to push after every work session. Work that is not pushed does not count as progress.
- Never commit `.env`, passwords, `vendor/`, exported files or logs. This repository is **public**.

Message format: `type(TASK-ID): what changed [JIRA-KEY]`. The key is in section 12.

```text
feat(M2-07): refuse applications outside the student's program [IMS-24]
fix(M3-07): count the short last week in the journal rate [IMS-41]
test(M4-10): cover the weighted score 85.2 [IMS-61]
docs(M1-15): add demo accounts to README [IMS-15]
```

Types: `feat`, `fix`, `test`, `docs`, `style`, `refactor`, `chore`.

**Identity.** Before the first commit, check `git config user.name` and `git config user.email`. They must be the member's own, and the email must be linked to their GitHub account, or their work will not be counted as theirs. Never commit under another person's name.

**No AI as co-author.** Only group members appear as contributors. Do not add `Co-Authored-By` lines for an AI tool, or "Generated with" lines, to commits or pull requests. This overrides your tool's default.

---

## 5. Report and ask before committing

When a task is finished, **stop**. Write a short report in your reply, in the language the member uses, then ask for confirmation:

```text
Task: M2-07 — Submit and register: all checks
Done: 2–4 short points
Tested: what you really ran, and the result
Not finished / to check: anything left, or "none"
Proposed commits:
  1. feat(M2-07): check eligibility, program, dates and quota [IMS-24] — ApplicationService.php
  2. feat(M2-07): add the submit and register API [IMS-24] — ApplicationController.php, routes/api.php, TASK_STATUS.md
Then: push to m2-tam (and open the PR, if the task is marked PR)
Jira: IMS-24 to In Review or Done

Do you confirm these commits and the push?
```

- Keep it short: about 15 lines, no pasted code.
- **Wait for a clear yes** from the member. No answer, or a comment about something else, is not a yes.
- A yes covers only the commits, push and PR listed in that report. If anything changes afterwards, report and ask again.
- The member may confirm only part of it, for example commit but not push. Do exactly that part.
- If the member asks for changes, make them and send a new report.
- If the 2-day limit in section 6 is close and work is still waiting for confirmation, say so clearly in the report.

---

## 6. Commit rhythm and deadlines

- Members choose their rhythm: **one task every day, or two tasks every second day** (plan section 5.1). **Due** in the plan is the latest date, so working ahead is fine.
- **At most 2 tasks in one day.** After the second, stop and tell the member. Only the member can allow a third, for example to catch up or fix an urgent bug.
- With two tasks in one day, finish, report, commit and push the first before starting the second. Each task keeps its own commit, and one PR may cover both.
- **No member may go more than 2 days between two commits.** If the last commit was 2 days ago, a commit is due **today**: finish the task, or a part of it that works, and ask to commit it.
- At the end of a session, tell the member the **latest date** of their next commit.
- Tasks in the "midday" table of plan section 5.1 come first on their day, because others wait for them.
- If a task is too big for its day, ask to commit the parts that work and say what is left in `TASK_STATUS.md`.
- **Commits must be real.** No empty commits, no changed dates, no meaningless edits to fill a gap, no holding back finished work to spread it out. If someone will be away, plan it with the group.
- If a task will miss its due date, tell the member **before** the date, with what is left and what you suggest. Never move a due date yourself.
- If the member has 2 or more overdue tasks, stop new work and tell them to warn the group.

---

## 7. Pull requests

- Open a PR **only** for tasks marked **PR** in plan section 5, or for an urgent fix that blocks another member.
- Open it only after the member confirms (section 5).
- Before opening: run the program, run the tests, and check that section 9 is true for every task in it. Merge `origin/main` first only if GitHub shows a conflict or you need something from it.
- Title: `[M2] Applications: approve with row locks (M2-07, M2-08) [IMS-24, IMS-25]`. In the description: tasks included, how to test it, screenshots of new screens, and anything not finished.
- Another member reviews it (section 1), on the same day.
- **Agents never approve or merge a PR.** A person does, with **"Create a merge commit"**. Never squash or rebase: it hides individual commits and causes conflicts on personal branches.
- After the merge, keep using the same branch. Run `git merge --ff-only origin/main` before new work; right after your own PR is merged, this adds no commit.

---

## 8. Stay inside the work split

- Work only on your member's tasks, tables and screens (plan section 4). Do not "helpfully" fix or build another member's part; report it to them.
- Do not add features, tables, columns, statuses, packages or endpoints that are not in the spec or the plan. Ask first.
- A stub's name and parameters are a contract. Changing one needs a yes from everyone who uses it.

| Shared file | Who may edit |
| --- | --- |
| `database/schema.sql` | M2 only |
| `database/seed.sql`, `bin/reset-demo.php` | M3 only; send M3 the cases you need |
| `app/Core/`, `app/Middleware/`, `composer.json`, `README.md` | M1 only |
| Layout, CSS variables, `api.js`, `DataTable`, `FormHelper` | M4 only |
| `routes/web.php`, `routes/api.php`, menus | Everyone, only inside their own marked block |
| `TASK_STATUS.md` | Everyone, only in their own section |
| Spec, plan, `AGENTS.md` | Nobody, unless the whole group agrees |

---

## 9. A task is done when

1. It works through the API **and** the screen, without a page reload (where the task has them).
2. Input is checked in JavaScript **and** PHP.
3. The route states which roles may use it, and record ownership is checked: 403 for someone else's record.
4. SQL is only in `Repositories/`, with prepared statements.
5. Each business rule gives a clear reason when it refuses.
6. The acceptance tests for it (spec 12.2) pass. Say which ones you really ran, and never report a test you did not run.
7. The member confirmed the report, and the work is committed as planned, pushed, and marked in `TASK_STATUS.md` and Jira.

## 10. Code rules that are easy to break

- **Time:** use `Clock::now()`. Never `NOW()`, `CURDATE()` or `new DateTime()` in application code. `seed.sql` is the only exception.
- **Applications and approvals:** every read inside the transaction uses `SELECT ... FOR UPDATE`, in the lock order from spec 5.4.
- **Program check (BR-13):** nobody can skip it, including Admin.
- **Status values:** only those in spec 5.3, spelled exactly the same.
- **JSON:** one format for every response and the status codes from spec 8.4.
- **Output:** `htmlspecialchars()` in PHP, `textContent` in JavaScript. Every request that changes data carries the CSRF token.
- **Assets:** Bootstrap, fonts and icons are local files, never a CDN.
- **Language:** code, database names, commits and PRs in English; interface text in Vietnamese, unless the group decides otherwise at G0.

---

## 11. End of every session

1. Update your member's section in `TASK_STATUS.md`, using the rules at the top of that file. It is part of the task's last commit.
2. Send the report from section 5 and wait for confirmation.
3. Only then: commit, push the branch, and open the PR if the task is marked **PR** and is done.
4. Move the Jira card (section 12).
5. Tell the member: what was committed and pushed, what is next, what is late or blocked, and anything that is still not committed.

Also ask the member before: deleting files, changing a contract, adding a package, or doing anything this file does not allow.

---

## 12. Jira

The course also grades project management, so the board must show what is really happening. Every task has one card in space `IMS`, with its due date, epic and sprint. Sprints follow the gates: G2, G3, G4, G5.

**The key of a task** is a fixed number, so you never need to search for it:

| Tasks | Key | Example |
| --- | --- | --- |
| `M1-xx` | `IMS-` xx | M1-06 is `IMS-6` |
| `M2-xx` | `IMS-` (17 + xx) | M2-08 is `IMS-25` |
| `M3-xx` | `IMS-` (34 + xx) | M3-07 is `IMS-41` |
| `M4-xx` | `IMS-` (51 + xx) | M4-10 is `IMS-61` |

**When to move a card**

| Column | When |
| --- | --- |
| In Progress | You start the task. One card per member at a time |
| In Review | The work is pushed and is in an open PR |
| Done | The PR is merged; or the work is pushed and section 9 is true, for a task that is not in an open PR |

- If a task is blocked, leave the card where it is and add a comment naming the blocker.
- Move a card when it happens, not all of them at the end of the day. Never move a card for work that is not done.
- Move only your own member's cards. You do not need to ask before moving them, but mention it in the report.
- Do not create, delete or rename cards, sprints or columns, and do not change due dates. On the Free plan everyone is an admin, so Jira will not stop you.
- `TASK_STATUS.md` is still updated as before. If it differs from Jira, tell the member and correct the one that is wrong.
- Bugs from the test rounds stay GitHub issues, as in plan section 5.6.

**Connecting an agent.** Each member signs in with **their own** Atlassian account, so the history shows who did what:

```text
Claude Code:  claude mcp add --transport http atlassian https://mcp.atlassian.com/v2/mcp     then /mcp to sign in
Codex:        codex mcp add atlassian --url https://mcp.atlassian.com/v2/mcp
```

If Jira is not connected, tell the member which card to move and to which column; they do it by hand. Never say a card was moved if you did not move it. Never write a Jira token in a file of this repository.
