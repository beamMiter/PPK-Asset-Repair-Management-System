# Changelog

All notable changes to the PPK Asset Repair Management System are documented
here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and the project uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- **Staff set how loud the new-job and the chat sounds are.** Both rang at the full volume of their file for everybody, and the only control
  was on / off. An arrow beside the speaker button in the top bar opens a panel with a slider (10–100%, steps of 5) and a "ทดสอบเสียง" button; the
  phone's menu has the same two under its speaker entry. The level is a person's own and is kept in the browser (next to the on / off switch, so
  a phone and an office computer can differ), is a percentage of the file's own volume (a page cannot make a sound louder than the file), and is
  applied to both sounds and to the admin's preview on the sound settings page the moment it moves and after every page visit. **It starts at
  50%: until somebody raises it, the sounds are half as loud as they were.** The sound settings page is the admin's alone, which is why the
  control is not there. iPhone and iPad keep the volume of a media element for themselves, so the slider does nothing there and the panel says
  so. A member has no sound button, so none of this. `NotifyVolumeControlTest`, `notify-volume.test.mjs`, and a case each in
  `notify-sound.test.mjs` and `chat-fab.test.mjs`.
- **A banner tells a reporter that a finished repair waits for their approval.** The reporter is the one who approves ("อนุมัติปิดงาน"), and only
  after that can they rate it, but nothing told them: they had to open the list and notice the status. On the dashboard and above "รายการงานซ่อม"
  a green note now says how many of THEIR requests are "ซ่อมบำรุงเสร็จสิ้น" and links to the list already filtered; it is not repeated when they are
  looking at exactly those, sits beside the banner for requests sent back, and the manual mentions it. The two banners share one wrapper above
  the list, so a page with neither keeps the one gap it had (the two "sent back" filters, which had none, now have it too). `ResolvedRequestsBannerTest`.
- **CI holds the PHP a pull request changes to Pint.** The check runs `vendor/bin/pint --test --diff=origin/<base>` before the suites, on pull
  requests only, and looks at the files the pull request changes, not the whole project: most of the code is older than Pint (202 of 330 files
  would be rewritten), so a file is brought in line when somebody next edits it. `vendor/bin/pint --diff=origin/dev` fixes them locally; the
  README says so. `CiWorkflowTest` keeps the step in place (the checkout has the whole history, which `--diff` needs to find the merge base; the branch name
  goes through `env`; it runs after `composer install` and before the suites).
- **`openapi.yaml` describes every API route, and a test keeps it so.** Twelve operations were missing, among them the three whose rules changed
  this week: `POST /repair-requests/{id}/cancel`, `…/rating` (only after the approval, 422 before) and `…/resubmit`, with `GET …/my-jobs`,
  `…/pending/evaluations`, `GET /user`, `PATCH /assets/{id}`, `GET /chat/my-updates`, `POST /threads/{id}/lock|unlock` and the two removed
  attachment routes (marked deprecated: they answer 410). Each was written from what the route really answers (probed), not from its name.
  `OpenApiMatchesRoutesTest`: every route is documented, nothing documented is gone, every operation has a tag, a summary and answers, every
  `$ref` resolves, and the file parses as strict YAML.
- **A banner tells a reporter their requests were sent back.** On the dashboard and above "รายการงานซ่อม" a reporter with requests sent back to them
  ("ส่งกลับแก้ไข") sees "มีใบงานของคุณถูกส่งกลับให้แก้ไข N รายการ", how many are close to being cancelled automatically (red, with the days
  left on the soonest) and links to the list already filtered ("ดูใบงานที่ต้องแก้ไข", "เฉพาะที่ใกล้หมดอายุ"). It counts only what *they* reported (an admin
  who sees every request is told about their own), shows nothing when nothing waits for them, and is not repeated on the list once they are
  looking at those requests. "Close to expiring" is the badge's and the filter's rule (3 days or fewer), so the three always agree.
  `ReturnedRequestsBannerTest`. Asked for 2026-11-18.
- **"ส่งกลับแก้ไข": a request can go back to its reporter to be fixed, instead of being rejected for good.** Before taking a request
  on, the staff now have two buttons that mean different things: **"ส่งกลับไปแก้ไข"** (the details are unclear or incomplete) and
  **"ไม่รับเรื่อง"** (a duplicate, or not the team's job; final, as before). Sending back needs a reason saying which part to fix,
  what and how, as a cancellation needs its reason (the server refuses an empty one). The request gets the new status
  `returned` (pending or acknowledged → returned), keeps its number and its history, and the reporter sees the reason on the job
  page, edits it (details, asset, files), and presses **"ส่งใบงานอีกครั้ง"**: it goes back to pending for the staff to take again.
  The reporter may also give it up (ยกเลิก); the staff may not cancel it for them. The SLA clock stops while it is with the
  reporter: the time away is added to the paused minutes and moves the deadlines when it is sent again (the response deadline
  only if nobody had responded yet). The asset stays "in repair" like for any pending request until it is cancelled. Who may send
  back is who may reject (staff and admin/supervisor, same moments); only the reporter (or admin/supervisor for them) may send it
  again. `POST /maintenance/requests/{req}/send-back` and `/resubmit`; the app: `POST /api/repair-requests/{req}/resubmit`, and
  `POST …/transition` with `status=returned` and a `note`. No schema change: the moment it went back is `status_updated_at`, the
  reason is in the job's history. The demo data has one. `SendBackToReporterTest` (13 cases). Not in this change: expiry after 14
  days and the countdown for the reporter (the next one).
- **A request sent back expires after 14 days, and the reporter sees the days count down.** The second half of "ส่งกลับแก้ไข": if the reporter
  does not fix it and send it again, the nightly `repair:expire-returned` (03:30 Thai time, after the chat sweeps) cancels it with the history
  saying "ยกเลิกอัตโนมัติ" and no person behind it (the asset is freed), so a request nobody comes back to is not left in the system.
  `config/repair.php`: `return_expires_after_days` (14, `REPAIR_RETURN_EXPIRES_AFTER_DAYS`, 0 = never) and `return_warning_days` (3). Days are Thai
  calendar days: sent back on the 2nd it has 14 left that day and is cancelled in the sweep of the 16th; sending it again and back
  again starts a new count. The job page says on which day it will be cancelled and how many days are left (staff see it too); **"รายการงานซ่อม"
  shows "เหลือ N วัน" on each such request** (red in the last 3 days) and its status filter has a new choice, **"ส่งกลับแก้ไข — ใกล้หมดอายุ"**,
  beside "ส่งกลับแก้ไข" (the app: `status=returned_expiring`). `--dry-run` says what it would cancel. `ReturnedRequestsExpireTest`. Decided 2026-11-17.
- **The tests run on every pull request.** `.github/workflows/tests.yml` runs `php artisan test` and `npm run test:js` on
  GitHub Actions for every pull request and every push to `dev`, on the Docker setup's PHP 8.4, Node 20 and MariaDB 11.
  `CiWorkflowTest` keeps the workflow in step with the Dockerfile, docker-compose and phpunit.xml.
- **The assets are built on every pull request, and Dependabot watches the dependencies.** The test workflow now ends with `npm run build`, the
  command `.docker/Dockerfile` runs when it makes the image: a change that broke the build (`vite.config.js`, a CSS file, an import) was green
  and failed only on deploy. `.github/dependabot.yml` has Dependabot open the update pull requests each Monday (06:00 Thai time) for `composer`,
  `npm` and the GitHub Actions, security fixes at once; minor and patch updates of a kind come as one pull request, at most 5 are open per
  ecosystem, they are named `chore(deps): …`, and **every entry targets `dev`** (the default branch is `main`, where they would go otherwise).
  Tailwind's next major is ignored: it is a rewrite of the styling, not an update. `CiWorkflowTest` and `DependabotConfigTest` keep both in shape.
- **A message can be edited, and the bin beside it is a "⋮" menu.** The little bin beside each bubble was odd, and there was no way to correct a typo.
  Each message you may act on now has a "⋮" (no circle or box: the icon just lights up under the pointer) that opens a menu: **แก้ไข** (`rate_review`: a speech bubble with a pencil) and **ลบ** (`chat_error`: a speech bubble with a cross), icons that say "this message" rather than a plain pencil and bin. Editing turns the bubble into a
  text box in place (Enter saves, Shift+Enter is a new line - not while a Thai input method is composing - Esc cancels; saving the same words does nothing),
  and the row says "แก้ไขแล้ว" for everybody, live (`message.updated`) and in every later load (`edited`, `edited_at` on the message; a deleted message carries
  neither). Only the author edits, and only while the thread is open: a moderator may delete somebody's message but not put other words under their name,
  and nobody edits in a locked thread (the menu follows a lock made while the page is open; a moderator keeps delete). An edit does not bring the thread to
  the top or restart its idle count, is written to the moderation record without the words (`edit_message`), and is throttled like sending.
  `PATCH /chat/threads/{thread}/messages/{message}` and `PATCH /api/threads/{thread}/messages/{message}` (both documented, with the delete that was not);
  `chat_messages.edited_at`. The poll now answers in the same shape as an older batch. `ChatEditMessageTest`, `ChatMessageMenuParityTest`, `chat-page.test.mjs`.

- **A conversation is not kept for ever: an idle thread is locked, a long-locked one is deleted.** A thread nobody wrote in stayed in the database
  indefinitely, and so did the personal data in it (PDPA). The nightly `php artisan chat:expire-idle` (03:00 Thai time, before the purge) **locks** a
  thread nobody has written in, or unlocked, for `CHAT_LOCK_IDLE_AFTER_DAYS` (90) - a moderator can open it again, which restarts the count - and
  **deletes** a thread that has stayed locked `CHAT_DELETE_LOCKED_AFTER_DAYS` (90); that is the ordinary delete (hidden, `chat:restore` brings it
  back, and `chat:purge-deleted` erases it 30 days later): about seven months from the last word to erasure. Both are written to the moderation
  record with no actor, the open pages see the lock / disappearance live, and the sweep is not a new word (a locked thread keeps its place in every
  list). Either rule is off at 0; `--dry-run` says what it would do. The chat says so ahead of time: the create dialog states the rule, an open
  thread in the last `CHAT_WARN_DAYS_BEFORE` (14) days before its lock says the date (and drops the note when somebody writes), a locked thread says
  the day it will be deleted (and, if it was locked while the page was open, the rule in days); the API thread has `locked_at`, `auto_lock_on`,
  `auto_delete_on`. Adds `chat_threads.locked_at` (in the `chat_threads` create migration; a seeded locked thread has it too). `ChatIdleLifecycleTest`.

- **What people delete from the chat is erased for good after 30 days.** Deleting a thread or a message only hid it (so it could be brought
  back), and nothing ever cleared it: a deleted conversation stayed in the database for ever, personal data kept for no reason (PDPA). The nightly
  `php artisan chat:purge-deleted` (03:10 Thai time; the scheduler must run, as for `sanctum:prune-expired`) erases a thread that has been deleted
  for 30 days with its messages and read marks, and single messages deleted from live threads; the days are `CHAT_PURGE_DELETED_AFTER_DAYS` (0 =
  off) or `--days=`, `--dry-run` only says what it would erase. What is erased is written to the moderation record (title, count - never the
  words). Until then `php artisan chat:restore {id}` brings a deleted thread back. Backups still hold what they held. Threads nobody has written in
  for months are NOT purged: that policy (lock first, erase much later) is still to be decided. `ChatPurgeTest`.
- **The chat can be scrolled back to its beginning.** The page drew the latest 50 messages and offered no way to the ones before, so a longer
  thread lost its start. Scrolling to the top (or the "โหลดข้อความก่อนหน้า" button, for a keyboard) loads the 30 before the first one drawn,
  oldest first, and keeps the reader where they were; the cursor is the message id, not a page number (a message that arrives meanwhile
  cannot shift what is loaded), as a messenger does it. A deleted one comes back as a placeholder. `GET .../messages?before_id=` with
  `X-Has-More`; the API has `before_id` and `meta.has_more`. `ChatOlderMessagesTest`.
- **A message sent twice by a dropped connection is saved once.** The page sends each message with an id it made for that attempt (a UUID); if
  the connection drops after the server saved it and before the answer arrived, the same words sent again carry the same id and get the
  message that already exists (200), not a second copy or a second announcement (an idempotency key; `chat_messages.client_uuid`,
  in the `chat_messages` create migration). The API takes `client_id` too. `ChatIdempotentSendTest`.
- **One chat message can be deleted, and every lock / unlock / delete is recorded.** A wrong or unsuitable message could only be removed by
  deleting its whole thread. Now its author (while the thread is open) or a moderator (admins and the IT / repair team, always) deletes it: it
  stays in the thread as "ข้อความนี้ถูกลบ" for everybody, its words are never sent to a page again, everyone with the thread open sees it change
  (`message.deleted`), the thread does not jump to the top of the list, and the counters drop. A bin appears only where the person may use it
  (page and live rows alike); `DELETE /chat/threads/{thread}/messages/{message}` and `DELETE /api/threads/{thread}/messages/{message}`. The
  new table `chat_moderation_logs` (its own create migration) records who locked, unlocked or deleted what - a thread or a message
  - from which address and when, with the thread's title and no message text; ids are plain numbers so the record outlives a purged thread
  (OWASP Logging). `ChatDeleteMessageTest`.
- **The chat is limited against a flood, and a person may start 5 threads a day.** Nothing limited posting or creating threads. What a person
  SENDS is now stopped when it is a flood, not for what it says: 8 messages in 10 seconds, or 60 in 5 minutes (a person writing normally is
  never near either); the answer is a 429 with `Retry-After`, the page says "รอ N วินาที" and keeps what was typed. New threads: 5 a day for
  each person, the day being the THAI calendar day (00:00 น., worked out from Asia/Bangkok whatever the server's clock says), a deleted
  thread still counting, admins unlimited, plus a short limit that stops a double click making the same thread twice. The page says how
  many are left ("ตั้งกระทู้ได้อีก 4 จาก 5 ครั้งวันนี้", in the dialog too, with when it starts again), the button goes off with the reason
  when none is left, and the API answers 429 `chat_thread_daily_limit` with the quota (`meta.thread_quota` in the list). Every number is in
  `config/chat.php` (env `CHAT_*`). `ChatFloodAndQuotaTest`.
- **The chat page's thread list shows "ใหม่ N" and has a "ซ่อนไว้" list.** Only the floating widget knew which threads had messages a
  person had not read; the page's list now says "ใหม่ 3" beside a thread they took part in with three unread (99+ at most; the open thread
  is read, a hidden one does not count, and a thread they have no part in shows nothing however many messages it has) - counted for a
  whole page of the list in one query. And the threads a person hid from "กระทู้ที่มีส่วนร่วม" were only findable by scanning "ทั้งหมด": a
  third tab, "ซ่อนไว้" (there only while something is hidden), lists them, and a thread opened from it carries the button that shows it
  again. `GET /api/threads?scope=hidden` for the app. `ChatListUnreadAndHiddenTabTest`.
- **The app can change its own password: `PUT /api/auth/password`.** A person an admin gave a password to gets 403 `password_change_required`
  from every API call, and nothing on the API could clear it (the e-mail reset is no use to somebody with no e-mail), so they had to
  find the website. The endpoint takes `current_password`, `password`, `password_confirmation` (the profile page's rules), clears the
  flag, keeps the token used and ends every other token; 6 calls a minute. Both paths share `PasswordChange`. `ApiChangePasswordTest`.
- **README says what the login is.** Self-registration on `/register` is a trial setup for local / internal testing (nothing verifies the
  citizen ID); the real login will be built on the hospital's personnel database once it is connected, and the HIS asset lookup stays a
  mock until the hospital's API is. Also noted on `RegisteredUserController`.
- **A person can hide a thread from "กระทู้ที่มีส่วนร่วม", and a locked thread they have read leaves the widget.** Whoever once wrote in
  a thread had it in the tab and the floating widget for good, its every new message counting toward their badge, and only an admin
  could delete it (for everybody). The button "ซ่อนจากกระทู้ที่มีส่วนร่วม" (the thread's header, and on each row of the widget) hides it
  for that person alone: it is read up to its last message, leaves the tab, its count, the widget and the badge, and stays in "ทั้งหมด",
  readable. It comes back when they write in it again (reading it, or somebody else writing, does not bring it back), or when they
  press "แสดงในกระทู้ที่มีส่วนร่วมอีกครั้ง". A locked thread that a person has read to the end also drops out of the widget - nobody can
  add to it - and returns when it is unlocked; the tab keeps listing it. `chat_thread_reads.hidden_at` (in the `chat_thread_reads`
  create migration), `POST` / `DELETE /api/threads/{id}/hide`, `hidden_by_me` in the API's list. `ChatHideThreadTest`.
- **The chat page can show only the threads I took part in.** The floating widget's "กระทู้ที่มีส่วนร่วม" was the only place that knew which
  threads a person had started or written in (and it shows the latest 15). The thread list on the chat page has two tabs now, "ทั้งหมด"
  and "กระทู้ที่มีส่วนร่วม", each with its count; the second is every thread I started or wrote in - opening a thread to read it does not
  make it mine. Search, paging and the links to a thread stay inside the tab that is open, and an empty list says "คุณยังไม่ได้ตั้งหรือตอบกระทู้ใดเลย".
  `GET /api/threads?scope=mine` does the same for the mobile app (`openapi.yaml`). One definition, `ChatThread::involving()`, serves the
  page, the API and the widget. `ChatMineScopeTest`.
- **A change-password form on the profile page.** `PUT /password` and its controller (which also ends the other sessions, API tokens and
  "remember me" cookies) were there and tested, but nothing on any page led to them: nobody could change the password they were first
  given, and a member with no e-mail could never rotate it. The form (current, new, confirm) sits under the profile form, states the rule
  (8+ characters with a letter and a digit) and prints its errors under the fields. `ChangeOwnPasswordFormTest`.
- **Suspending an account says how many open jobs are still in that person's hands.** A suspended technician keeps their jobs and nothing
  else looks at them; the toast now warns with the count (open statuses only, not jobs they left) so they are handed over.
  `SuspendWarnsOfOpenJobsTest`.
- **Choose which late jobs go in the printed SLA report, and a fuller report.** Printing every late job cannot always fit
  one page, so the print button now opens a dialog listing *every* late job (the panel on the page shows only the
  20 most overdue) with a tick box each, a search, select all / clear and a count. Ticking fewer prints only those, and
  the paper says so ("แสดง 8 จากงานที่เกินเวลาทั้งหมด 16 รายการ"): a cut list read as the whole picture would understate
  the backlog. Up to about ten jobs still end on one A4 page. The dialog also takes a note (ข้อสังเกต / ข้อเสนอแนะ)
  that is printed on the report. The report itself gains: the time the data is as of, who prepared it, the total number
  of jobs in the period, the person responsible and how late each job is (replacing the due date), a short "how the
  figures are worked out" so the numbers can be taken at face value, page numbers, and two signature blocks (the
  preparer's drawn on screen with their name under it, the approver's left for the paper). Long Thai text now breaks
  between words (`App\Support\ThaiText`) instead of in the middle of one. Covered by `SlaReportLayoutTest` and
  `ThaiFormattingTest`.

### Fixed

- **The test suite failed on every pull request opened in the first days of a month.** `SeederIntegrityTest` checks that the demo data
  has a rating dated in each of the last six months, this one included (the rating trend draws all six), but the newest seeded rating is
  about four days old, so on the 1st to the 3rd the current month was empty and the situations check failed, in CI too, for any change.
  The one scenario rated four days ago now takes its rating in the month the data is loaded in when it would otherwise fall in the last
  one (never later than now, never before its request was closed); on every other day nothing moves. A new case of the same test loads the
  data at six moments of the first days of a month (the first minute of the 1st included) and fails without the change.
- **`GET /api/stats/maintenance/technicians` left some of a person's requests out of both `open` and `closed`.** The same gap `/stats/summary`
  had: a request the person is on that was sent back to its reporter (`returned`) or had the old status `completed` was in `total` and in
  neither number, so a row's numbers did not add up and a person with sent-back work looked as if they had nothing outstanding. Each row has a
  new `returned`, and `completed` counts as closed (it is finished work); `open` is as before, so an app that only reads the old keys keeps
  working and sees `closed` grow by the old `completed` ones. Every request is now in exactly one of `open`, `returned` and `closed`, so they
  add up to `total`. Who may ask is unchanged (a plain member still gets 403). The cache key moved to
  `stats:technician_summary:v3`, so an answer cached by the previous version (60 seconds at most) is not handed out without the new key.
  `openapi.yaml` says so. `TechnicianStatsCountEveryStatusTest` (6 cases).
- **`GET /api/health` handed the failure's own message to anybody who asked.** The endpoint needs no sign-in, and when the database or Redis
  failed its answer carried the exception's message as `error`: a connection error names the host, the port, the database and the SQL, so a
  stranger learned them at exactly the moment the system was in trouble. The failing check now says `error: "check failed"` and the message
  goes to the server's log (`[health] the database check failed`, with the exception class). `status`, the 200 / 503 codes and the rest of the
  answer (including `meta`) are as before. `openapi.yaml` says so. Two cases in `HealthEndpointTest` (the Redis one runs where phpredis is
  installed, as in CI and the Docker image).
- **Staff who are not on a request could not take it from the app.** `POST /api/repair-requests/{id}/transition` let in only an admin, a
  supervisor or somebody already on the request, but a new request has nobody on it, so no ordinary staff member could acknowledge, accept,
  reject or send back a request through the API (403), although the web's buttons for those steps are open to every staff member. The endpoint
  now lets every staff member in and asks, for each move, what that step's own button asks: those four steps, and starting an accepted request
  nobody is on, are open to all staff (unless somebody else is in charge of the request); hold, resume and resolve stay with the people on it;
  only the reporter or an admin closes. Naming the person in charge (`technician_id`) stays with an admin, a supervisor or somebody already on
  the request (403 for the rest, nothing saved), and a member who only files requests is still turned away. `openapi.yaml` says so.
  `ApiTransitionFollowsEachStepsOwnRuleTest` (6 cases, one of which walks the whole state map and checks the endpoint refuses exactly what the
  buttons refuse).
- **`GET /api/stats/summary` left some requests out of both numbers.** `requests_open` and `requests_closed` did not count a request sent back
  to its reporter (`returned`) or one with the old status `completed`, so the two never added up to the requests there are. The answer has a
  new `requests_returned`, and `completed` counts as closed (it is finished work); `requests_open` is as before, so an app that only reads the
  old keys keeps working and sees `requests_closed` grow by the old `completed` ones. Every request is now in exactly one of the three numbers.
  The cache key moved to `stats:summary:v2`, so an answer cached by the previous version (60 seconds at most) is not handed out without the new
  key. `openapi.yaml` says so. Two cases in `ApiStatsTest`.
- **The chat widget's poll counted the unread messages one thread at a time.** `/chat/my-updates`, which every signed-in person's browser asks
  every 30 seconds, ran a query for each thread the person has a read pointer in: with 14 threads a poll cost 18 queries where 6 do (up to 15
  more on the web and 30 more on the API's `/api/chat/my-updates`; `GET /api/threads` did the same for its 15 rows). The counts now come from
  one query for the whole list (the one the chat page already used), and the two helpers that did it a thread at a time are gone.
  `ChatWidgetQueryCountTest`: the number of queries no longer grows with the threads, and the counts, the "nothing read yet" case, the case
  where the pointer is on the last message and deleted messages are as before.
- **`openapi.yaml` described answers the API does not give.** The operations written before the last round mostly said "Created" or "OK" with
  no body, and some described fields that were never there: a request was said to need a `priority` (it has none: it was ignored and is in no
  answer, nor is it a list filter), and `GET /stats/summary` listed `priority_counts`, which it does not return. The asset and request schemas
  named about a third of their fields, the login answer lacked `citizen_id` and `must_change_password`, `GET /user` was given as the short
  profile, and the error shapes (`{message, code, correlation_id}`, `errors`, `toast`), the 403 / 404 / 409 / 422 answers, the list filters and
  sorts, `thread_quota` and the edited-message answer were missing. Each is written from what the call really answers now.
  `OpenApiAnswersMatchTest` calls the main operations with real records and holds every answer to its schema: a status the document does not
  list, a key it does not name, or a value of another type fails it (against the old document all five of its cases fail).
- **Every page you opened asked the server for the chat list again.** The floating chat button asks `/chat/my-updates` every 30 seconds, and
  on top of that each Turbo visit (a new page) asked once more, because the new page's button had to be filled. A visit now draws its list and
  badge from the last answer while it is under 30 seconds old, so opening pages costs no request. It still asks on the chat pages (opening a
  thread marks it read, so the badge must not repeat the old total), after hiding a thread (the kept answer still lists it), after a failed
  poll, and when the answer is a whole interval old. Ringing is unchanged: it only follows a poll. Five cases in `chat-fab.test.mjs`.
- **The dashboard's status donut did not add up to the total.** "สถานะการทำงาน" had three groups and a fourth written as a hard-coded 0 under a
  label that was not its own ("อนุมัติแล้ว"; the cancelled slice was never counted), while "ใบแจ้งซ่อมสะสมทั้งหมด" counted every request, so a request
  that was cancelled, refused or sent back was in the total and in no slice. It has five slices now, **รอดำเนินการ, กำลังดำเนินการ,
  ซ่อมบำรุงเสร็จสิ้น, ส่งกลับแก้ไข, ยกเลิก/ไม่รับเรื่อง**, that add up to the total, and the labels travel with the numbers from the page (the five
  labels over four numbers had slid every slice after the missing one). Rows with the old status `completed` count as done, in the filter too.
  `RepairDashboardCountsEveryStatusTest` creates a request of every status the model knows, so a status added later and forgotten here fails it.
- **A line of `openapi.yaml` was read wrongly by a strict YAML parser.** `'422': { description: The current password is wrong, or the new one is
  weak, … }` has commas in an unquoted flow value: it ended at the first one and the rest became keys with no value. Quoted.
- **"ส่งกลับแก้ไข — ใกล้หมดอายุ" was offered when nothing expires.** With `REPAIR_RETURN_EXPIRES_AFTER_DAYS=0` the list's status filter still had the
  choice, and it could only show an empty list. It is offered only while the expiry rule is on.
- **The lists, the SLA page, the printed work order and the per-person stats follow the team, not only "the person in charge".** A request
  has two answers to "who is on it": `technician_id`, and the team rows, and the team dialog leaves the first empty on purpose. Places
  that read only `technician_id` therefore said nobody was on a job the team had been picked for, or missed it. **"งานของฉัน"** listed
  a job somebody had been *taken off* (its join did not look at the status) and its **staff filter** found only the person in charge:
  both use the rule the app's `/my-jobs` already had (in charge, or on the team and not taken off), and so do the counts above the
  list. The **SLA page** and its report said "ยังไม่ระบุเจ้าหน้าที่" for a job with a team: they name the team (one query for the page). The
  printed **work order** shows the team in the "เจ้าหน้าที่หลัก" cell and on the signature line when nobody is in charge, instead of
  "-" and a blank line. `GET /api/stats/maintenance/technicians` counts every person on a request's team (a person in charge with no
  team row still counts, once), cache key `v2`. Same owner rule as the dashboard chart and the ratings. `ListsAndReportsFollowTheTeamTest`.
- **A person added to a request whose repair is done was left "working".** The team dialog gave everybody it added (or brought back) the
  status `in_progress` whatever the request's own, so an admin correcting the team of a resolved request, the one case the policy allows,
  left a live "กำลังทำ" row on a finished job. It dates the row by the request's status now, as the transition service always has: done
  once the repair is done, working otherwise. Found by a random-lifecycle check. `TeamRowsTakeTheJobStatusTest`.
- **A rating counts for everybody on the team, not for the one person the system picked.** A request has one rating ("how was the
  work"), and it was credited to one person: the lead, and the team dialog clears every lead, so after any team edit it was
  whoever had been added last. Ann accepts a job, does it and resolves it, the supervisor adds Bob afterwards, and all the stars were
  Bob's. The owner chose (2026-11-16) one overall score per job, counted for **every person on the job's team** (not only the one who
  pressed accept), and for the past ratings too. A person taken off the job is not credited. The technician board, a person's own page
  (average, count, spread, trend, comments) and its JSON follow the team; the board's header counts each rating once (a team of three
  would have counted it three times); the reporter's list names the whole team and a search finds a job by any of them (it showed
  "-" after the team dialog); and the rating form says who the score is for ("คะแนนนี้นับให้ผู้ปฏิบัติงานทุกคนในงานนี้"). The rating
  row still stores one person in `technician_id` (the API shows it): the one who pressed "ซ่อมเสร็จ" if still on the team, else the first
  put on, but it no longer decides who is credited. No schema change. `RatingCountsTheWholeTeamTest`.
- **Two inputs made the app answer 500 instead of saying what was wrong.** A list sent as `current_password` (on the profile
  form and on `PUT /api/auth/password`) reached the hasher and was a TypeError: the field is now checked as text first
  (`bail`), so the answer is the usual validation error. And a maintenance-type page opened with an id that is not a number
  (`/settings/maintenance-types/abc/edit`, and the update and delete of it) was a TypeError on an `int` argument: the
  routes take only digits now, so it is a 404. Found by sending every route that changes something an empty, a junk and a
  list-valued payload, with ids that exist, are text, belong to a deleted row or to somebody else; that sweep is a test now
  (`MutationRoutesNeverAnswerWithAServerErrorTest`), beside `BadInputIsNotAServerErrorTest`.
- **`/api/health` answered 503 wherever phpredis is installed, the Docker image included.** It compared Redis's reply to
  PING with "pong", but phpredis answers `true` (since 5.0), so a healthy Redis read as "unexpected". Found by the new CI
  run, the first to test against phpredis and a real Redis. `HealthEndpointTest`.
- **Deleting an asset was a dead end.** It went with a repair still open on it, nothing could bring it back, and its
  code, serial and HIS number stayed taken (the database keeps them unique across deleted rows) behind a bare "already
  used". An asset with an open repair is now kept (API 409, a toast on the page); a value a deleted asset holds is named
  as such; and `php artisan assets:restore <code>` brings the asset back. `AssetDeleteLifecycleTest`.
- **A repair request could name a deleted asset, and the API answered 500.** `exists:assets,id` counted deleted assets.
  A new request must name a live one (422 with the reason); an edit may keep the asset the request already has, deleted
  or not. `RequestOnDeletedAssetTest`.
- **The dashboard counted deleted requests.** The repair dashboard and the `/api/stats` numbers read the tables directly,
  past the soft-delete scope, so a deleted request stayed in every total, chart and technician workload, and a deleted
  asset in the asset totals. The asset autocomplete (`/api/search/assets`) still offered a deleted asset to pick. Only
  live rows count now. `DeletedRowsAreNotCountedTest`.
- **A job a technician turned down stayed in their workload.** The dashboard counted every status but resolved, closed
  and cancelled, so a rejected job never left. It now counts the open statuses only. `TechnicianWorkloadTest`.
- **`php artisan test` no longer depends on this machine's Vite.** With Vite stopped and an old `public/build`, 327 of 1018
  tests failed on a missing manifest entry, and a fresh build failed 5 more that look for source paths. Tests now render
  their `@vite` tags from `tests/fixtures/vite-hot`, so the result is the same with Vite running, stopped or freshly built.
- **A Thai file name did not survive a download.** The header carried the raw UTF-8 bytes, and a line break in a name went
  straight into it. The name now travels as `filename*` beside a plain ASCII fallback. `PrivateAttachmentServeTest`.
- **A member refused a job's page could still get the address of its files.** `GET /attachments/{id}` redirected to a
  public file before it looked at who was asking, so counting up the id handed out other people's photos. Every file is
  now checked against what it is attached to (and against its expiry) first. `PublicAttachmentAccessTest`.
- **"At most 3 files per request" could be passed.** The job page only looked at the files already there, the edit form
  at nothing: 2 on the job and 3 more made 5. Both now count the two together, and a file removed in the same save makes
  room. A request already over the limit can still be edited. `AttachmentLimitTest`.
- **A photo that had been removed could not be put back.** Files are kept once per content, but the upload did not see
  the deleted row and hit the unique index. The same upload also wrote the bytes before it looked, leaving an unused copy
  on the disk at every repeat. `AttachmentReuploadTest`.
- **The job page never showed the delete button for a file.** Its address used a parameter name the route does not have,
  and a `try/catch` turned the error into "no button". `AttachmentDeleteButtonTest`.

- **On the chat page the floating widget drew its rows inside the messages of the open thread.** The page's message list and the widget's drawer list were
  both `id="chatList"`, and the widget looks its list up by id, so on `/chat` it found the page's list first: the open thread showed thread titles with
  "sender: text" and a hide button on each row instead of its messages (and so two hide buttons). The widget's list is `chatWidgetList`.
  `ChatPageMarkupTest` (no id used twice on the chat page) and `chat-fab.test.mjs`.

- **Behind a proxy or load balancer every user looked like the same caller.** Nothing told the app which proxies to believe, so the address it
  saw was the proxy's: the sign-in limit (30 wrong tries from one address) would lock the whole hospital together, the moderation record would
  name the proxy for every action, and an https page looked like plain http (no `Strict-Transport-Security`). `config/trustedproxy.php` reads
  `TRUSTED_PROXIES` (Laravel's own middleware already consults it): empty = nobody is a proxy, which is what a machine with none in front of it
  needs and changes nothing; the proxy's address(es), comma separated, CIDR allowed, or `*` only when the app can be reached through the proxy
  alone. `X-Forwarded-*` from any other address is ignored. `TrustedProxiesTest`.
- **The containers had no scheduler, no php.ini and an unlimited memory limit.** `docker-compose.yml` never ran the scheduler, so the chat purge
  and the token prune did not run: a `scheduler` service (`php artisan schedule:work`) does now. The image had no php.ini, so uploads were capped
  at PHP's 2 MB while the app promises 10 MB a file (a phone photo failed) and nginx allowed 20 MB while a form takes 3 files: `.docker/php.ini`
  sets `upload_max_filesize` 12M, `post_max_size` 40M (nginx `client_max_body_size` the same 40m), `memory_limit` 512M, no displayed errors,
  and opcache (installed now; re-checks files every 2 s until `PHP_OPCACHE_VALIDATE_TIMESTAMPS=0`). `public/.user.ini` (`memory_limit = -1`, no
  limit for any request, left from the first commit) is removed. Built `/build/*` files are cached for a year and gzipped (pages are not
  compressed). Rebuild the images (`docker compose build`) and start the new service (`docker compose up -d`). `DockerInfraTest`.
- **A throttled API answer said nothing about how long to wait.** The API's error renderer built its JSON answer without the headers the
  exception carries, so a 429 lost its `Retry-After` (and a 405 its `Allow`). They are kept.
- **A suspended person whose browser was still signed in got a 500 on any fetch.** The chat widget's poll, the channel authorisation and
  every other JSON call made from a page carry the SESSION, not a token; `EnsureAccountIsActive` called `->delete()` on the session's
  `TransientToken`, which has no such method. It answers 403 `account_suspended` and ends the session now. `AccountSuspensionTest`.
- **A job in the last day of its rating window is listed, and three tests that failed at random no longer do.** The rating guard counts
  whole days and accepts a job until it is 31 days old, and the page labels that day "วันสุดท้าย", but the list of jobs waiting to be
  rated stopped at 30 days: a job closed 30 days and a few hours ago could be rated by its link and was missing from the list. Also
  found while hunting the one full-suite run in ten that failed: `DepartmentFactory` ended its unique code in `rand(10,99)` (two names
  that begin alike collided 1 time in 90), and a rating-page test called the factory's people "Jan Batz" an English month. The factory
  counts now (`DepartmentFactoryTest`), the test looks for a month next to a day or a year, and the last day has a test with hours
  in it (`RatingPagesTest`).
- **`?q[]=x` in a URL no longer answers 500, and `%` / `_` in a search are text.** An array where a word is expected ("Array to string
  conversion") was a 500 on the chat, the assets, the requests (`q`, `status`), my jobs and two API lists. `IgnoreArrayQuery` drops
  array-valued query parameters on GET / HEAD once, for the whole app (nothing takes an array in a query string; the arrays of the
  forms are POSTed). And a `%` or `_` typed into any search was a LIKE wildcard (a lone `_` matched every row): every search of the
  app - requests, assets, departments, users, types, chat, the API lists, my jobs - goes through `App\Support\Like` now, as the rating
  page already did. `ArrayQueryAndLikeTest`.
- **Only the person who reported a job can rate it.** The rate button, the policy and the API already said so, but the web door
  (`rating/{job}/store`) let admins and supervisors in "to help rate", and their stars were counted in a technician's average
  beside the reporter's — a rating is the reporter's word on the service they received. Everyone else now gets a 403. Ratings already made
  by somebody else stay in the data; the reporter's lists ignore them (`RatingIsPerRaterTest`). `RatingIsReporterOnlyTest`.

- **An edit that did not send the operation report wiped it.** `PUT /maintenance/requests/{id}` or `PUT /api/repair-requests/{id}` with only
  a title rewrote the technician's report from nothing — method, remark, property code and flags became empty, under the caller's name.
  The edit form always sends its text fields (and leaves an unticked box out), so "one of them is here" still writes the whole report;
  a call that sends only flags changes only the flags; one that sends none of them leaves the report alone. Found walking a request
  end to end. `OperationReportKeptOnPartialEditTest`.
- **An admin who pressed "ดำเนินการ" on a job with no team became its technician.** The person who started a job was made its technician
  and lead whoever they were, so the reporter's rating was credited to an admin — a person the technician board never lists, so the
  score vanished from every figure about the staff. Accepting or starting is the process, not the repair (`joinTeam` already kept
  admins out of the team for that reason): the lead is now whoever presses start if they are a worker, otherwise the first worker of the
  team, on resume too; and a job with no worker on it **cannot be started** — "ต้องมอบหมายเจ้าหน้าที่ซ่อมบำรุงให้ใบงานนี้ก่อนเริ่มดำเนินการ". The
  same rule applies to accepting through the edit form. `StartNeedsAWorkerTest`.
- **One person's rating used up another's.** The reporter's waiting list, history and rate button counted a rating by *anyone*, while the
  rating guard and the unique key (request + rater) count per person: an admin's rating took the job off the reporter's list, showed the
  admin's stars in the reporter's history, and left the reporter free to rate it by URL. Each person's own rating now decides what is
  theirs. `RatingIsPerRaterTest`.
- **Two requests made at the same moment could be given the same number.** The number is worked out from the highest in the table when the
  row is created and the column is unique, so the second request failed; it now asks again (three tries). `RequestNumberCollisionTest`.

- **The team board and a person's own rating page disagreed about what a score is called, and a person nobody had rated was
  "ควรปรับปรุง".** The same 4.2 was "ดี" on the board and "ดีมาก" on the person's page (each page kept its own wording), and an
  average of no ratings at all was 0.00, which the board read as "needs improvement" and the person's page as a percentage. The
  wording is now one class (`App\Support\RatingLevel`: ≥ 4.5 ดีมาก · ≥ 4.0 ดี · ≥ 3.0 ปานกลาง · below that ควรปรับปรุง), a person
  with no ratings is "ยังไม่มีการประเมิน" with no score, and a single rater's 1–5 stars have their own names (ไม่พอใจ … พอใจมาก)
  in place of "เร่งด่วน/วิกฤต" on a 1–2 star review. On the person's page the "วันที่เสร็จสิ้น" column showed the day the
  assignment row was created, the job column showed the request's database id instead of its number, the month was English
  ("Sep 26"), and "ดูประวัติทั้งหมด" was a link to `#`; all four are fixed or gone. `RatingComponentsTest`, `RatingPagesTest`.

- **`POST /api/auth/logout` answered 500 to a call made with the browser's own session.** It called `delete()` on
  `currentAccessToken()`, which is a `TransientToken` (no such method) when the request is signed in by a session cookie
  rather than a bearer token — reachable from the same site, or from Swagger while signed in. A bearer token still ends that
  one token; a session-signed call now ends the session. No screen calls this endpoint and no test did, which is how it
  stayed unseen. `ApiTokenLifecycleTest`.

- **Text fields let you type past what the server takes, and a file was refused only after it was uploaded.** A text longer
  than the server's `max:` was sent, refused, and on a page that prints no errors the form came back with nothing said — or the
  browser cut a long paste silently, so text you thought you had written was not there. Every text field a form limits now
  carries the server's own `maxlength` (the request form and its edit page, the job modals and operation log, the asset form,
  the user, profile, sign-up, job-type and chat-title fields), read from the server's refusal in `FormFieldLimitsTest`, so a
  rule changed on one side and forgotten on the other is what fails. The long text areas (reasons, notes, the request
  description) also show "123 / 1000" and warn when a paste was cut (`layout/char-counter.js`, opt in with `data-counter`).
  The notification-sound input refuses a file over 2 MB or that is not .mp3 / .wav the moment it is chosen, with a toast,
  instead of after the upload (`layout/file-guard.js`, from `data-max-kb` / `data-ext`; the limit is
  `NotificationSettingController::SOUND_MAX_KB`, the same number the upload rule uses). Cancelling that file dialog no longer
  throws. `tests/js/char-counter.test.mjs`, `tests/js/file-guard.test.mjs`.
- **A form the server refused said nothing on most pages.** A form that fails validation is sent back with its errors, and only a
  handful of pages print them (login, register, the profile, the asset form…). The job modals (พักชั่วคราว / ซ่อมเสร็จ /
  ยกเลิก / ไม่รับเรื่อง), the notification-sound and SLA settings and the chat bounced back with nothing said — probing every
  web write route with bad input found no form left silent after this. `bootstrap/app.php` adds the first message as a toast
  to every such web refusal, with "(และมีอีก N ข้อ)" when there are more. Left alone: JSON / API requests (they get their
  422), and a request that already flashed a toast of its own this request (the profile form). The pause modal now calls its
  field "เหตุผลในการพักชั่วคราว", not "หมายเหตุ". `ValidationToastTest`.
- **Validation toasts were in English ("The title field is required.") in a system whose staff are Thai.** The app ran with
  locale `en`: `config/app.php` said `env('APP_LOCALE', 'th')` and a checkout's `.env` carried the framework's stock `en`, so
  `lang/th/validation.php` was never read — and that file lacked 46 of the framework's keys (among them `password.*`, so a
  weak password on the register / reset forms was refused in English) and had a Thai name for 15 fields only. The locale is
  `th` in the code now (`.env`'s `APP_LOCALE` is no longer read; remove it there if you like), the file has every key of
  the framework's own and a Thai name for every field a form can get wrong (technical terms — SLA, HIS, Serial — stay in
  English inside a Thai sentence). Same cause, smaller: the login toast said "Login successful"; a non-admin deleting a chat
  thread got a 403 page in English (now a Thai toast, like every other refusal); the asset form's "ข้อมูลไม่ถูกต้อง: …" named
  a field with no Thai name by its raw key (`brand`, `price`) and now looks the name up in the same file. Because Carbon
  follows the locale, dates read Thai too: the chat list's "5 นาทีที่แล้ว", the SLA trend chart's "ก.ย. 2026".
  `ValidationMessagesThaiTest` compares the file with the framework's, so a Laravel upgrade that adds a rule says so.
- **The SLA print dialog warned with a browser `alert()`, and said nothing at all when a print was refused.** A missing
  signature was an `alert()`; the server refusing a print (a signature that is not an image, a selection that is not a
  list of ids, a note over 1000 characters) bounced back to the page with errors that page never shows — nothing was said;
  and a report that failed to build was a 500 page. All of these are toasts now, in Thai: no signature (warning), a
  signature pad that never started (error, "refresh the page"), printing with no late job chosen (warning, asks to press
  again to confirm — a report with a summary alone is allowed, but rarely meant), "กำลังสร้างรายงาน PDF..." while the PDF
  is made (the page is still there for a second or two), a refused print (error with the reason), a failed build (error;
  the exception is reported, the user stays on the page). A second click while the PDF is being built no longer sends it
  twice. The dialog's script moved out of a 70-line Blade attribute into `resources/js/maintenance/sla/print-dialog.js`
  (an Alpine component, registered in `app.js` so it exists on a Turbo visit too) so it can be tested:
  `tests/js/sla-print-dialog.test.mjs`, and `SlaReportLayoutTest` for the server side.
- **The printed SLA report ran to four pages and its signature did not sit on the signature line.** The report is
  rebuilt to end on one A4 page for a normal report (the sample of 16 late jobs in 8 departments was four pages; about
  ten jobs fit one page, and the dialog above lets the user choose which): a smaller body, the status split shown as figures instead of a table, the departments in two columns, and column widths taken
  from the real values (Thai has no spaces to wrap at, so a value wider than its column printed over the next one). A
  really long list of late jobs still runs on to a second page rather than being cut, with its header row repeated and
  the signature block kept whole. The signature canvas hands over its whole area, so the strokes floated a hand's
  breadth above the line: the empty margin is now trimmed (`App\Support\ReportSignature`) and the picture sits on a
  dotted line after "ลงชื่อ", with the name, the role and the date under it. The report also now states the period
  it covers (the headings said "this month" while the default is the year so far), prints dates with Thai month names
  and the Buddhist year like the SLA page, and shows the status in Thai instead of the raw code (`In_progress`). Covered
  by `SlaReportLayoutTest` and `ReportSignatureTest`; `phpunit.xml` gets a 512M memory limit because the suite, run in one
  process, was already close to the 128M default and each PDF test builds a whole dompdf document.
- **Thai tone marks vanished in every PDF: "ที่" printed as "ที", "ทั้งหมด" as "ทังหมด", "เฉลี่ย" as "เฉลีย".** A browser
  puts a tone mark on an upper vowel with the font's GSUB/GPOS tables (a smaller mark, moved up and along); dompdf reads
  neither, so it drew the mark at its default place — inside the vowel, where it cannot be seen. The layout is now left to
  HarfBuzz once: `scripts/build-thai-pdf-fonts.py` builds `sarabunpdf_normal.ttf` / `sarabunpdf_bold.ttf` (Sarabun, SIL OFL,
  plus ~100 / ~160 ready-made glyphs for vowel + tone, tone + ำ, and a lone vowel or tone over ป ฝ ฟ, reached through
  private-use characters), and `App\Support\ThaiPdfText` swaps each such cluster for its character in the HTML before dompdf
  sees it. Used by the SLA report for now; the work order and asset sheet print the same way and can adopt it with one call
  and one font-family name. The font is registered by fixed names in `installed-fonts.json` (with its `.ufm`), not by
  `@font-face`: dompdf's own registration copies the font under a hash of the machine's path and left that absolute path in
  the tracked json. `ThaiPdfTextTest`.
- **Running the test suite reset every password and signed everyone out.** `phpunit.xml` had `RefreshDatabase` running
  `migrate:fresh` against the same MySQL database the app itself (and anyone logged in) uses — every test run wiped
  the `sessions` table and reset every user's password to the seeder's, so a login attempt right after tests ran
  could fail for a real reason (wrong password, or literally no account left) that had nothing to do with the login
  code. Tests now point at a separate database on the same MySQL server (same host/port/user); the dev database is
  untouched by a full test run.
- **Filter-bar selects (สถานะ, ประเภทงาน, บทบาท, หน่วยงาน, เรียงลำดับข้อมูล) had column widths that did not match what
  their own options needed** — worked out from Sarabun's advance widths against the pixel width each `lg:col-span-N`
  resolves to. The request list's สถานะ and ประเภทงาน had it backwards (สถานะ's longest label needed more room than
  ประเภทงาน's did); the user list's บทบาท had a column to spare that หน่วยงาน needed more than it did; the technician
  rating page's เรียงลำดับข้อมูล ("ผลงานดีที่สุด (Impact Score)") was in a row with 5+ columns going unused.
  `FilterSelectWidthTest`.
- **SLA dashboard: the quick date-range shortcuts never showed which one was applied, "แสดงข้อมูล:" was wrong about
  it too, and the icon-only tools were easy to miss.** "รายงานสรุป" and "ล่าสุด" were split buttons (icon block +
  label) of their own, which the shared `<x-ui.button icon="..." split>` already draws. They are bare icons now — no
  box of any size, not even a bordered square — sized the same as the live chat page's own refresh icon
  (`chat/index.blade.php`, `#btnHeaderRefresh`) and the paperclip/camera pair elsewhere, but in a new `ghost-brand`
  variant (navy icon, navy-tinted hover, still no border or background at rest) rather than plain `ghost`'s neutral
  grey — this whole page is navy (the apply button, the active shortcut pill, every focus ring), and grey read as too
  faint to notice against it. "แสดงผล" (apply the date range) was the one filter-submit button in the app that was a
  rectangle with a word on it; it is the same round, filled, magnifying-glass icon button the request/asset/user
  list pages already use for their own search-submit button. The three quick ranges (6 เดือน / 12 เดือน / ปีนี้) were
  plain underlined links; they are a small set of pills now, the one that's applied filled navy — which needed
  knowing which one is applied, and the page already computed that once, for the "แสดงข้อมูล:" summary below the
  filters, but compared `request('from')` against dates worked out a different way (`subMonths(5)->startOfMonth()` /
  `subMonths(11)->startOfMonth()`) than the ones the links themselves send (`subMonths(6)->addDay()` /
  `subYear()->addDay()`) — so that line read "ช่วงวันที่" even right after clicking "6 เดือน" or "12 เดือน", never the
  shortcut's own name. Both places now read the one `$activeShortcut` the links' own dates produce.
  `SlaShortcutsTest`, `ButtonComponentTest`.
- **Docker: an uploaded file landed in the project folder, not a separate store.** `app` (and `web`, `worker`) bind-mount the
  whole project (`./:/var/www/html`) for live-reload dev, so a file the app wrote to `storage/app/public` (or `/private`)
  came out at that same path on the host — inside the git checkout, next to `app/` and `resources/`, not a store decoupled
  from the source tree. Two named volumes (`storage_uploads`, `storage_private`) are now layered on that path in `app`,
  `worker` and `web` (nginx reads uploads from the same `storage_uploads`, matching `.docker/nginx.conf`'s
  `location ^~ /storage/`), so a container's uploads live in their own store, not the bind-mounted project folder.
  `Storage::disk()` and the request/asset attachment code are unchanged — this is a Docker volume fix, not an app one.
- **Opening a chat thread from the widget did not mark it read.** The web chat controller only advanced a user's read
  pointer when they posted a message; viewing one (`GET /chat?thread_id=…`, what the widget's "My Topics" links to) never
  did, so a thread you had just read stayed "unread" — the widget's badge and "ใหม่" label kept alerting on it until you
  replied. Opening a thread now advances the pointer to its newest message, the same way sending one already did.
  `ChatReadTrackingTest`.
- **The "ใหม่" label in the chat widget was a boxed green pill.** Every unread row got a filled, ringed badge, which read as
  loud on a list where most rows have one. It is blue text now, no fill, no border — blue rather than red so it does not
  compete with the FAB's own red unread dot. `tests/js/chat-fab.test.mjs`.
- **A long thread title in the chat widget could run under the "ใหม่" label instead of truncating.** The title's
  `truncate` class does nothing on a flex item that refuses to shrink, and it had no `min-w-0`: a title with no early
  break point kept its full width, and the label — `shrink-0`, pushed to the end with `ml-auto` — had nowhere left to
  sit but on top of it. `min-w-0 flex-1` on the title fixes it, the same pair its own parent row already used one
  level up. `tests/js/chat-fab.test.mjs`.
- **The unread count on the chat FAB was not quite round, and the digit sat low.** `#chatBadge` had a min-width but no
  height and no line-height, so at 11px the browser's default line box was taller than the 20px min-width —
  `rounded-full` drew an oval. A fixed height equal to the min-width plus flex centring made it a circle, but the digit
  still sat low even at `leading-none`: the page's default font is Sarabun, whose ascent is unusually tall (headroom for
  Thai marks stacked above a vowel), which pushes a plain digit's ink low within a line box built from its metrics. The
  badge never shows Thai, so it now uses `font-sans` (system-ui / Segoe UI / Roboto — ordinary, balanced metrics for a
  digit) instead of the page's Sarabun. It still optically sat a little low even in that normal font (a digit's ink is
  baseline-up, so the font's own em-box centre sits a touch above it): `pb-0.5` eats 2px off the bottom of the box only —
  its height stays a fixed 20px, so the circle itself does not move — which nudges the centred content up about 1px.
  `ChatBadgeShapeTest`.
- **The "closed" dialog's backdrop did not match every other dialog's.** Assign team, reject/cancel/hold/close confirm, the
  history log and the shared confirm dialog all dim the page with `bg-slate-900/40 backdrop-blur-sm`; the dialog that pops
  up right after approving a job's repair (`_modal_post_close`, "อนุมัติผลการซ่อมบำรุงเรียบร้อยแล้ว!") used a darker tint
  and a heavier blur of its own. It now matches. `ModalBackdropTest`.
- **Login feedback:** a failed sign-in was completely silent. The auth layout now renders the
  session toast (`<x-toast />` only consumed it), the messages under the CID / password fields
  are shown, and every login message is in Thai. A lock-out after 5 attempts now says to wait N
  seconds instead of looking like "wrong password", and an expired page (419) redirects back with
  a message instead of the bare "419 | Page Expired" screen.
- **"Login successful" toast appeared twice** — the intro-finished path and the 5 s safety timer
  both fired it; whichever fires first now cancels the other.
- **Chat FAB played its sound on every page load / when opening the drawer** (unread baseline
  reset to 0 each time). It now rings only when the unread total actually goes up.
- **`npm run dev` no longer collides with another project's Vite on port 5173** (styles and
  scripts came back as HTML). It picks the first free port itself; HMR follows it. `VITE_PORT`
  still sets the starting port.
- **Print PDF on a request was a 500.** The controller rendered a view that had been left under another name, dompdf
  ignored `config/dompdf.php` (`setOptions()` replaces the whole option object) and the committed
  `installed-fonts.json` held one machine's absolute path. Fixed all three; the template now uses the model's status
  labels (it printed the raw code for "acknowledged").
- **Dashboard "เวลาเฉลี่ยปิดงาน"** averaged an unordered `limit(3000)` sample; it is now one SQL `AVG` over every
  finished request. The dashboard controller also lost 17 cached `Schema::hasColumn` probes and a dead `monthCost`.
- **Password reset in the browser never worked:** both POST handlers returned raw JSON and the e-mailed link pointed
  at an undefined `app.frontend_url`. It now redirects with a message, the link opens `/reset-password/<token>`, and
  accounts without an e-mail are told to ask an admin (JSON clients unchanged).
- **Request-type dropdown was stale for up to an hour** after an admin added / renamed / disabled a type (cached with
  no invalidation, in four copies); a **suspended account could still be suggested as a type's default assignee**.
- **A mistyped URL was a 500:** `?from=garbage` on the SLA dashboard, `GET /api/stats/assets/by-department`
  (selected a column that does not exist — failed on every call) and `?limit=-1` / `0` on the technician rating board.
- **N+1 queries** on My Jobs (team members), the request list (department) and the SLA ticket table (type).
- **The sound bell stopped working after the first page change.** It was wired once, to the buttons of the page that
  loaded first; Turbo replaces the body on every visit, so from the second page on the bell did nothing and showed the
  default icon whatever was saved. Also fixed in the same flow: a first page without a bell disabled the feature for the
  session; after a reload with the sound saved as "on" the browser blocks audio until the user touches the page, so beeps
  were swallowed while the bell claimed "on" (and clicking it switched the sound *off*) — the first click / key press now
  unlocks it, and a bell click while locked unlocks instead of switching off; the setting changed in another tab is now
  followed. `npm run test:js` (`tests/js/notify-sound.test.mjs`, 12 cases) drives the real module through a model of the
  page and Turbo.
- **The notification sound you chose was saved but never played.** The settings page says "เสียงแจ้งเตือนที่ใช้งานอยู่"
  and stores the pick, but the layout's `<audio>` was hard-wired to `new-request.mp3` (only the preview used the choice).
  It now plays the user's pick (`User::notificationSoundUrl()`), falling back to the default when the file has since been
  removed from the library; file names with spaces / Thai are URL-encoded.
- **A Pusher outage broke saves that had already succeeded.** The push runs inside the user's request and after the row
  is written, but was unguarded: creating a request showed a warning toast with the raw cURL error (so people created
  it twice), `POST /api/repair-requests` and posting a chat message (web and API) answered 500 for records that
  existed. `SafeBroadcast` now logs the failure and carries on, and the Pusher connection ships with 2 s / 4 s timeouts
  instead of Laravel's 10 s / 30 s (`PUSHER_CONNECT_TIMEOUT`, `PUSHER_TIMEOUT`). Nothing changes while Pusher works.
- **The local Sarabun web font never loaded.** `public/fonts` was deleted in `a33f009`, but the layout kept asking for
  `/fonts/Sarabun-*.woff2` (8 files, all 404). It went unnoticed because the top bar also imports Sarabun from Google
  Fonts — on a network with no internet (a hospital intranet) every page fell back to the system font. The layout now
  points at `public/images/fonts` (where the files are; SemiBold has no `.woff`, so woff2 is its only source). The
  PDFs were not affected — they embed Sarabun through the family registered in `installed-fonts.json` — so the dead
  `@font-face` blocks in the work-order and asset-sheet templates are simply removed. `FontFilesTest` fails when any
  declared font file is missing, empty or not the kind of file its extension says, and when a PDF stops embedding
  Sarabun. Not changed: the top bar's Google Fonts `@import` (part of the CDN clean-up still to come).
- **`GET /api/repair-requests/my-jobs` answered 404 to everyone** — it was declared below `/{req}`, which took "my-jobs"
  for a request id. It now sits above it and returns the caller's own jobs; `RouteReachabilityTest` fails when any
  static route is shadowed by an earlier one.
- **The app layout stacked its listeners on every page you opened.** Its scripts were inline, and Turbo Drive re-runs inline
  scripts in the `<body>` on every visit, so each visit added another copy of 16 `document` / `window` listeners (the link
  spinner, the form spinner, the sidebar, the unsaved-changes guard, a media-query listener …) — none guarded. They now live
  in `resources/js/layout/` and are registered once when that module loads; each visit only re-applies the per-page work
  (saved sidebar state, TomSelect / dropdowns / auto-growing textareas on the new page, watching its forms). Behaviour is
  unchanged, apart from three side effects that went away: the "unsaved changes" flag no longer carries over to the next page,
  each form is watched once instead of once per visit, and blocked `localStorage` no longer aborts the whole layout script.
  Covered by `tests/js/layout.test.mjs` (23 tests; run `npm run test:js`) and `LayoutScriptsTest`.
- **Technician rating board: the sort dropdown and the name search did nothing after opening the page from the menu** (they
  were wired on `DOMContentLoaded`, which does not fire on a Turbo visit; a full reload worked). They are now bound from the
  page bundle on every `turbo:load` (`technician-board.js`, `tests/js/technician-board.test.mjs`). The page's inline script also
  left an Escape-key listener behind that threw `Cannot read properties of null` on every other page.
- **The chat button's poll timer was started again by every page you opened.** Its inline script ran on each Turbo visit and
  each run added another `setInterval`, so after N pages `/chat/my-updates` was fetched N times per interval. There is one
  timer for the whole session now (30 s, the interval that was in the working copy), started by
  `resources/js/layout/chat-fab.js`; each page load only wires the freshly rendered button and drawer. The endpoint and the
  notification icon reach the module as `data-*` attributes of `#chatWidgetRoot`. `tests/js/chat-fab.test.mjs` (19 tests).
- **The live chat page did not update the open thread when you opened it from the menu, and kept running after you left it.**
  Its inline script started on `DOMContentLoaded` and on Livewire's `livewire:navigated`; neither fires on a Turbo visit, so
  new messages only appeared after a full reload. Nothing ever stopped its 5 s poll timer, its Echo channel or its Pusher
  `state_change` handler either, so they went on (the handler stacking up) on every other page. The page now lives in
  `resources/js/chat/` (`boot.js` installs it once; each page load mounts the thread on screen and the page it replaces is
  torn down on `turbo:before-render`). `wire:navigate`, `data-navigate-once` and the `livewire:*` listeners are gone — Livewire
  was removed earlier — and the Alpine methods and the search form use the layout's `window.Loader`.
  `tests/js/chat-page.test.mjs` (20 tests).
- **Toast: script and styles moved out of the component** into `resources/js/toast.js` (evaluated once per session, like the
  layout) and `resources/css/toast.css` — the file the layout and `vite.config.js` were already loading but that was an empty
  placeholder, untracked, so a clean checkout could not build. The auth layout, which also renders toasts, now loads it too.
  `Escape` now closes the toasts on screen at any time (it used to work only if it was the very first key pressed, because each
  toast registered a `{ once: true }` listener), and two declarations that were a truncated `text-shadow` and never applied are
  gone. `tests/js/toast.test.mjs` (17 tests).
- **A job's status moves one way only — through the transition service, after the permission of that step's button.**
  `PUT /maintenance/requests/{id}` / `PUT /api/repair-requests/{id}` accept a `status` from the team and used to save it into
  the row *before* the service looked at it, so the service saw "no change" and checked nothing: the state map, the
  reporter-approves rule, the SLA pause and the history were all skipped. An assigned technician could send `status=closed`
  and close an in-progress job (no `resolved_at`, no approval by the reporter), an admin could reopen a closed job
  (`closed → pending`, history "pending → pending", nobody recorded), resuming from hold left `paused_duration_minutes` at 0 and
  the SLA deadline where it was, and a reporter could cancel a pending job the cancel button refuses. Now a `status` change
  needs `MaintenanceRequestPolicy::moveTo` (the same rule as the button for that step) and then goes through
  `applyTransition` (an illegal move = 409 and the rest of the edit is not saved). `POST /api/repair-requests/{id}/transition`
  had the same gap — any assigned worker could do any step, incl. closing a job for the reporter — and asks `moveTo` too. The
  edit form of the web UI has no status field, so no page changes. `PUT` also takes an optional `note` (the reason for the move;
  on hold needs one), and answers a refused move with the state map's 409 instead of 422. Also: the `acknowledge` policy now lets
  the worker a job is already assigned to acknowledge it (accept and reject already did; the transition tests relied on it).
  `tests/Feature/RequestStatusPathTest.php` (7 tests).
- **A technician who pressed "รับเรื่อง" was thrown off the job.** Accepting did not put him on the job's team, and the job page
  only opens for the reporter, the team and admins — so the redirect after the button went back to the dashboard with "no
  permission", and so did every other technician (he also could not put it on hold or resolve it later). Accepting now adds the
  technician who pressed it (admins and supervisors who accept on someone's behalf do not become the worker), and a job that is
  accepted with nobody on it can be opened by every technician, since every technician may start it (self-dispatch). No test
  drove the acknowledge / accept / hold / resume / cancel / reject buttons before; `RequestLifecycleEndpointsTest` does.
- **The assign-team dialog had no rules.** Any technician could change the team of any job in any status, and the dialog took
  any account and an empty list: a technician who was not on a *closed* job could put himself on it (the worker who did it
  was cancelled, the job showed "in progress" again, and the rating followed the newest assignment), submitting with every box
  unticked left an in-progress job with nobody on it (from then on only an admin could hold or resolve it), and a plain
  member account could be put on a team. Now: nobody — admins included — changes the team of a closed, cancelled or rejected
  job (it is the record of who did the work); on a resolved job only admins and supervisors do; a technician changes the team
  of a job he is on (hand-over) or of a job nobody is on yet (dispatch), not somebody else's; a job that is accepted, in
  progress, on hold or resolved refuses an empty list (`PUT /api/repair-requests/{id}` with `user_ids: []` too, 422);
  and only working staff (admin, supervisor, technician roles, not suspended) can be picked, also for a hand-made request.
  `RequestAssignmentRulesTest` (7 tests).
- **An asset stayed "in repair" for good when its request moved away or was deleted, and a deleted request's number was handed
  out again.** Changing a pending request's asset (the edit form lets the reporter do it) only marked the *new* asset busy; the
  one it left kept "in repair" although nothing was open on it any more. A deleted (trashed) request kept its asset busy, and
  `generateLegacyRequestNo()` read the highest number among non-deleted rows, so the next new request got the deleted one's number
  and failed on the unique key — every new request from then on. The asset it left / deleted is now released when no other open
  request is on it, a restored request takes its asset again, and numbering counts trashed rows (by the year's prefix rather than
  a scan of `created_at`). No screen deletes a request today (`DELETE /api/repair-requests/{id}` answers 403 to everybody — the
  policy has no `delete` method, so the admin bypass is never consulted), so the deletion half is a guard for when something
  does. `RequestAssetAndNumberingTest` (5 tests).
- **The SLA clock: the type chosen later, and a job on hold.** The deadlines were worked out once, when the request was made. A
  request made without a type (optional in the form) had no deadline for good — choosing the type afterwards did nothing, so the
  SLA page never listed it — and one moved to another type kept the old type's. The deadlines are now set whenever the type is
  chosen or changed on a job that is still open (resolution = request date + the type's minutes + the time already spent on
  hold; the response deadline only until the job is acknowledged); a finished job is history, and a type without minutes leaves
  the deadline as it is. And a job on hold, whose clock is stopped, was listed under "เกินเวลา" (list, KPI, chart) as soon as its
  raw deadline passed and flipped back after it resumed: `MaintenanceRequest::slaDeadline()` moves the deadline out with the
  time on hold, so it is late only if it was already late when it was put on hold. The job page's "เกินกำหนด SLA" banner uses it too
  and no longer calls a cancelled or rejected job overdue. `RequestSlaClockTest` (9 tests).
- **Loose ends around the job buttons.** *Resolve* was allowed on a job on hold by the policy while the state map only leaves
  "on hold" for in-progress / cancelled (the button was hidden, a hand-made POST got a 409); it now follows the map. A finished
  or cancelled job only settled its team rows (done / cancelled) when it had a `technician_id`, which the assign dialog leaves empty
  — the others kept "in progress" rows for good, so the work order printed the team of a cancelled job as still working; every
  finish / cancel now settles them (and the people who were on a cancelled or rejected job can still open its page — the
  technician who cancels one is not thrown back to the dashboard). An outsider posting an invalid body to reject / cancel / hold /
  resolve got a 422 before the permission check (telling him what a valid request looks like); permission now comes first.
  Failures that were not ours (SQL with table names, a PHP error) were shown as they are in the toast / JSON of the job buttons,
  the edit and the new-request form, and the assign dialog; they are logged and replaced by a plain message (our own refusals —
  409s, "asset already disposed" — still show). A repeated move to the status a job is already in (a double click that got past
  the gate) wrote an "in progress → in progress" history row; it is now refused with 409. `RequestLifecycleHygieneTest` (7 tests).
- **The default of a select ("— ไม่ระบุ —") stayed in the field like text you had typed.** Every form select that TomSelect wraps
  (`select.ts-basic` / `.ts-department`: the asset, department and type of the request form, the asset form, the user form, the
  job-type select of My Jobs) showed its empty option as an ordinary value, in the same colour, and it stayed there while you
  typed to search. It is still the default value — a real option, so picking it from the list gives "ไม่ระบุ" back, and the first
  row of the list, set apart by a hairline — but it is drawn like a placeholder: muted grey in the field and in the list, and
  hidden the moment you type (`is-typing` on the wrapper, set from the text box's own `input` event — TomSelect's `type` event
  waits 300 ms), back when the text is deleted, the list closes or a value is picked. No button inside the field. Checked against
  the real TomSelect (row order, the submitted value, one `change` per pick). `tests/js/layout.test.mjs`, `LayoutScriptsTest`.
  Needs `npm run build` in production.
- **The foot of the Thai lower vowel ู (and ุ) was cut off in the input fields.** Thai lower vowels hang further below the baseline
  than the font's own descent (Sarabun: ู reaches 0.332 em down against a descent of 0.232 em — 4.65px against 3px at 14px), so a box
  that clips its text needs to be taller than the font's ascent + descent. *Text inputs:* the inner editor is `overflow: scroll`, and
  Chromium (`text_control_inner_elements.cc`) removes its line-height — sets it to `normal`, the font's ascent + descent — when the input
  has a **fixed height** taller than the line-height. `.ui-input` (58 fields, every `<input>` of the forms) was `h-11`, so it was cut
  exactly 3px under the baseline whatever line-height it declared (measured on a screenshot of the request form: ู had 3 rows of ink
  inside the field and 5 outside it). It now has no `height` — Chromium only looks at that — and is clamped with `min-h-11` + `max-h-11` instead (and no
  vertical padding, a 1.5rem line): every kind of field, text, number, date or select, is exactly 44px whatever its own inner layout
  (a date input has padding of its own, a number input spin buttons; an automatic height had made them taller than a text field), the
  browser centres the text, and the line-height applies. *Other text inputs and selects* (the sign-in / register forms, the profile page, the filter
  bars) have an automatic height and take `line-height: 1.5rem` from `@tailwindcss/forms`, which is 24px on the default 16px font —
  0.19px of room, none for anti-aliasing; one base rule, `line-height: max(1.5rem, 1.625em)`, raises those to 1.625 em when the font is
  big enough for 24px to be too tight (16px → 26px, so the sign-in inputs are 44px tall like the rest) and never lowers it (13px
  fields stay 24px). *Select fields (TomSelect):* the item is `overflow: hidden` for the "…" on a long value and used a 1.25rem line; it
  and its text box use 1.5rem now. `ThaiTextRoomTest` reads Sarabun's metrics from the font file, lays a line out the way Chrome does
  (whole-pixel ascent / descent, half a pixel kept for anti-aliasing), pins the fixed-height mechanism (a 14px field on `normal` is cut
  1.65px short), checks each rule at every font size in use, and fails if an `<input>` gets a fixed height (class or inline style) or an
  `<input>` / `<select>` is written with `text-xs` / `text-sm` and no `leading-*`. Not changed: textareas (they do not clip) and the rows
  of the dropdown list. Needs `npm run build` in production.
- **"Attach a file" and "take a photo" are bare icons everywhere.** The request form had a paperclip and a camera as two boxed square
  buttons; the job page had a text button "เลือกไฟล์เพิ่ม", the camera, and a third "แนบไฟล์" beside them (two buttons that read as the
  same thing), and the asset form had text buttons "เลือกรูปภาพ" / "เลือกไฟล์แนบ" beside the camera. All four places now use one
  component, `<x-ui.attach-buttons>`: a paperclip and a camera, nothing else — no box, no border, no background, just the icon with a
  soft circle on hover (the `ghost` variant at `icon-lg`, the look of the icons in the chat header). They are still real `<button>`s
  underneath, so the keyboard and screen readers work, and each says what it is on hover (`title`) and to a screen reader (`aria-label`);
  the ids their scripts bind are unchanged. On the job page the upload button ("แนบไฟล์") moved into the "ไฟล์ที่เลือก" box, which is
  hidden until a file is chosen: with nothing to upload there is no button. `tests/Feature/Ui/AttachButtonsTest.php`.
- **Job page: the paperclip and camera sit top right, and "assign the team" is a bare icon too.** The two file icons used to be a row
  inside the "ไฟล์แนบ" section; they are now the right-hand end of that section's header, in the corner where "มอบหมายทีมเจ้าหน้าที่"
  sits in the section below (and only for someone who may attach). That green text button is now a bare `group_add` icon in the same
  style (`ghost`, `icon-lg`; `title` and `aria-label` "มอบหมายทีมเจ้าหน้าที่", same id, so the dialog opens as before), on the job page
  and on the edit page. Both section headers stay on one row on a phone (the text button used to drop under the title). The request
  form, the request edit page and the asset form (the picture and the files sections) do the same, so the paperclip and camera are in
  the same corner on every page: `<x-ui.section-head>` has a new `actions` slot for icon tools at the right-hand end of the heading
  (an empty slot leaves no gap). In the request form the hint "รองรับรูปภาพ / PDF" stays as a line under the heading; in the asset form
  the labels "เลือกรูปภาพครุภัณฑ์" / "เลือกไฟล์เอกสารเพิ่มเติม" that stood above the icons are gone (the section titles say it), and the
  hidden file inputs travel with the icons, still inside the form. `AttachButtonsTest`, `AssignIconTest`, `ButtonComponentTest`.
- **The button that sends a new repair request has a tick, not a paper plane.** "ส่งใบแจ้งซ่อมบำรุง" used the `send` icon; it is `check`
  now, like the confirming buttons of the other pages. Editing a request keeps the save icon. `RequestFormSubmitIconTest`.
- **Job page: the workflow buttons are the size and shape of the buttons beside them.** รับทราบ, รับเรื่อง, ดำเนินการ, หยุดชั่วคราว,
  กลับเข้าดำเนินการ, เสร็จสิ้น, อนุมัติปิดงาน, ประเมินความพึงพอใจ, ไม่รับเรื่อง and ยกเลิกการซ่อมบำรุง were `split` buttons (the icon in
  a darker block of its own on the left, so wider and heavier on a wide screen); they are plain buttons now, the icon in front of the
  label, exactly like แก้ไข, พิมพ์ PDF and กลับ in the same row. Same 44px height as before; nothing else about them changed (colours,
  ids, forms, dialogs). The save buttons of the forms and of the cards on the job page keep the split look. `JobHeaderButtonsTest`.
- **Changing page makes far fewer requests.** Turbo Drive replaces the `<body>` on every visit and re-creates what is in it, so a normal
  page asked for about 15 things each time (30+ on lists with avatars), and Turbo 8 also prefetched the page of every link the pointer
  rested on for 100 ms (17 links in the menu, each a full render). Four of the causes are gone (`NavigationCostTest`,
  `InitialsAvatarTest`, `tests/js/avatar.test.mjs`): **(1)** `<meta name="turbo-prefetch" content="false">` in the three layouts;
  **(2)** the avatar of someone with no photo was an image from `ui-avatars.com` — 4 per page, 23 on My Jobs, 34 on the user list, and
  a hospital network with no internet waited on each — it is now their initials on a coloured square as an SVG carried in the `src`
  (`App\Support\InitialsAvatar`, and `resources/js/avatar.js` for chat lines that arrive live), same colours as before, a leading
  Thai vowel (เ แ โ ใ ไ) is not taken as the initial; **(3)** both `<audio>` elements were `preload="auto"` (one an mp3 from
  `assets.mixkit.co`) — nothing is fetched now until a sound rings; **(4)** Bootstrap's bundle and TomSelect were `<script>`s at the end
  of the body, fetched and run again by every visit (Bootstrap stacking its document listeners once more each time) — they are in the
  `<head>` with `defer`, which Turbo keeps, and still run before the layout's modules. Not changed yet: the chat widget's poll on every
  visit, the sidebar / top bar images re-created each visit, gzip and cache headers in `.docker/nginx.conf`, the chat sound's host.
- **The × on the picture of the asset form did nothing.** A hidden, never-shown "ล้างรูปภาพ" button had the same id
  (`hero_image_remove_btn`) as the round × on the preview and came first in the page, so the script bound "remove picture" to the
  button nobody could see. The dead button is gone; the × is the only element with the id.
- **The asset picker of the request form could not be searched by HIS number.** It searches the option text, which was only
  "code - name"; the HIS registry number (รหัสทะเบียน รพจ) is now part of it — `AST-001 - name (รพจ. 6500123)`, not repeated when it
  is the asset code itself (an asset registered from HIS takes the number as its code). The list is still the assets registered in
  this system: HIS is only a *mock* (`HisAssetSyncService::getMockHisData`, used by the "ดึงข้อมูล HIS" button of the asset form) until
  the real HIS API is connected. The HIS part is drawn in the colour the HIS number has on the asset table (bold blue,
  `font-semibold text-blue-700`), in the list and in the chosen value: the option carries `data-his` and `initTomSelect` renders
  it apart, while the text stays whole so the search still finds it. `RequestFormAssetOptionTest` (2 tests), `tests/js/layout.test.mjs`.
- **A form's second select never turned yellow (and did not count as an unsaved edit).** The "edited field" highlight bound a
  select through `wrapper.parentElement.querySelector('select')` — the *first* select of the wrapper's parent. TomSelect puts its
  wrapper next to the select, and the request form keeps the asset and the department in one `<section>`, so the department's
  wrapper was matched to the asset select (already bound) and skipped: it never turned yellow, and changing it did not count as an
  unsaved edit either. Selects are now bound one by one, each to its own wrapper (`ts.wrapper`). The JS tests' fake TomSelect now
  puts its wrapper beside the select like the real one — the old fake wrapped the select, which hid this.

### Added

- **Suspend an account instead of deleting it.** `users.suspended_at` (in the `users` create migration). A suspended user keeps every record but cannot sign in (web or API; the
  message is shown only when the password is right), loses an open session / "remember me" cookie / API tokens on the
  next request (`EnsureAccountIsActive`), and is no longer offered or accepted as an assignee or in `/api/meta/users`.
  Admins suspend / reactivate from the user list and the user's edit page (not their own account); the list shows a
  "ระงับ" badge.
- **Shared UI components** (`resources/views/components/ui/`): `<x-ui.button>` (variant × size, one
  place to change a colour or height), `<x-ui.back-button>`, `<x-ui.form-actions>` (the cancel + save
  row), `<x-ui.section-head>` (numbered form section heading), and `.ui-input` / `.ui-textarea` /
  `.ui-label` / `.ui-hint` / `.ui-error` field classes in `app.css`.

### Changed

- **The front end is built with Node 24.** Node 20 has had no security fixes since 30 April 2026; 24 has them until 30 April 2028. The stage of
  `.docker/Dockerfile` that builds the assets, the `node` service of `docker-compose.yml` and the test workflow move together. Node only builds
  the front end (PHP serves the app), and no package changes. The image keeps the moving tag `node:24-alpine`, so a rebuild takes the newest 24.
  Its npm (11) warns that `esbuild`'s install script is not listed in `allowScripts`; the build succeeds. `CiWorkflowTest` keeps the build
  image at 24 or later and the development container on the same one.
- **npm packages brought up to their latest minor and patch releases** (`package-lock.json` only; `package.json` unchanged). `alpinejs`
  3.17.2 → 3.17.6, whose release notes announce security fixes for attribute binding and CSP expression evaluation (no advisory is published, so
  `npm audit` did not show it); `chart.js` 4.5.1 → 4.6.2 (bug fixes in scales, legends, tooltips and resizing) with `@kurkle/color` 0.3 → 0.6;
  `daisyui` 5.7 → 5.8; `laravel-echo` 2.5.0 → 2.6.3; `signature_pad` 5.1.4 → 5.1.8; and the build tools (`postcss`, `autoprefixer`, `rollup`,
  `browserslist` and their data). Two bundles every page loads grow: `app.js` by about 20 KB minified (`laravel-echo` now ships a Mercure
  connector, which the app does not use) and `app.css` by about 23 KB (new `daisyUI` component rules; of the restyled components the app writes
  only the top bar's `btn` and `btn-link`).
- **The test workflow's actions are made for Node 24.** `actions/checkout` v4 → v7, `actions/setup-node` v4 → v7 and `actions/cache` v4 → v6:
  every run warned that the old ones were made for Node 20 and were being forced onto 24. The Node the app is built with is not changed.
  `CiWorkflowTest` keeps each of the three at v5 or later and no longer names one `checkout` version where it checks the whole history is
  fetched, so a newer action does not turn it red.
- **Composer packages brought up to their latest minor and patch releases** (`composer.lock` only; `composer.json` unchanged; no advisory is
  involved). Used on the server: `laravel/framework` 13.43 → 13.45, `intervention/image` 4.3 → 4.4 with `intervention/gif` 5.0.1 → 5.0.2 (the
  avatar pictures), `laravel/tinker` 3.0 → 3.2 and its `nikic/php-parser` 5.8 → 5.10. Development only: `phpunit/phpunit` 13.3 → 13.4 with its
  parts (`php-code-coverage`, `php-text-template`, `sebastian/*`; `theseer/tokenizer` is no longer needed), `laravel/pint` 1.31 → 1.32,
  `laravel/sail` 1.67 → 1.71, `laravel/pail` 1.2 → 1.3, `nunomaduro/collision` 8.9.5 → 8.9.6 and `filp/whoops` 2.18 → 2.19. No Symfony
  package moves (updating with all dependencies would have taken several to 8.2.0). `composer audit` reports nothing, and a whole-repository
  `pint --test` gives the same result under the new Pint as under the old one.
- **The staff's sound button is a speaker, not a bell.** The button in the top bar (and the phone's bar and menu) that switches the sound which
  rings when a repair job comes in was a bell, which says "notifications" where it only controls the sound. It now shows a speaker (`volume-up`
  while the sound is on, `volume-mute` while it is off), its tooltip says "เสียงแจ้งเตือนงานใหม่", a screen reader is told it is the sound
  (`aria-label`), and the manual calls it the speaker button. Nothing about the sound itself changes, and members still do not see it. This frees
  the bell for the list of what needs a person's attention. `SoundToggleIsASpeakerTest`; the JS cases of `notify-sound.test.mjs` follow the icons.
- **A reporter can withdraw their own request until it is finished, not only after the staff accepted it.** The cancel button was only
  there once a request was accepted, in progress or on hold, so a request filed by mistake or twice had to wait for somebody to reject it:
  the junk the owner wants less of. It is there from the first moment now: while the request waits (รอดำเนินการ), once it is
  acknowledged, and (as before) when sent back, accepted, in progress or on hold; not when it is resolved, closed, cancelled or
  rejected. The reason is asked for as before, the asset is freed and a team somebody had been given is cleared. The staff still turn a
  request away with "ไม่รับเรื่อง" / "ส่งกลับไปแก้ไข" before taking it on. For the app: `POST /api/repair-requests/{req}/cancel` (it had no way
  to withdraw: `PUT` with a `status` answered 403, and since the update would have been silently ignored it is now refused with a 422).
  Decided 2026-11-17. `ReporterCanWithdrawTest`.
- **The dashboard's "ภาระงานเจ้าหน้าที่แต่ละคน" counts everybody on a job.** It counted only the person marked in charge
  (`technician_id`), and the team dialog leaves that empty on purpose: a job somebody had accepted counted for nobody until it
  started, and a job the supervisor put three people on disappeared from the chart altogether. Now every person on an open
  job's team carries it (a job with three people on it is in all three loads), a person in charge with no team row (older
  data) still counts, once, and someone taken off the job, a finished job and a deleted one do not. The owner chose this on
  2026-11-15. `/api/stats/maintenance/technicians` is unchanged: it is documented as per person in charge. `TechnicianWorkloadTest`.
- **A rating comes after the reporter's approval, on the web and in the app alike, and it closes nothing.** The manual and the web pages
  say: the reporter presses "อนุมัติปิดงาน", then may rate. The app's API let them rate a request that was still "ซ่อมเสร็จ" and closed it
  for them, so on that road the rating was also the approval, and the app's "waiting to be rated" list held requests the web list did not.
  `POST /api/repair-requests/{id}/rating` answers 422 ("ให้คะแนนได้หลังอนุมัติผลการซ่อมบำรุง (ปิดงาน) แล้วเท่านั้น") until the request is
  closed, `GET /api/repair-requests/pending/evaluations` lists closed requests only, and neither the web nor the app writes a
  "ปิดงานอัตโนมัติ" any more. **An app that rated a "ซ่อมเสร็จ" request has to ask the reporter to approve first.** Decided 2026-11-17.
  `RatingOnlyAfterApprovalTest`.
- **The asset form says that "ดึงข้อมูล HIS" gives made-up data.** The button fills the form from `getMockHisData()`, which
  invents a brand, a vendor, a price and a warranty for ANY number typed, and the toast said "สำเร็จ": the manual and the
  README said it was a mock, the form did not, so somebody could register made-up data believing the hospital system gave it.
  A line under the button now says so, the toast is a warning ("ดึงข้อมูลจำลองแล้ว (ยังไม่ใช่ข้อมูลจริงจาก HIS) กรุณาตรวจก่อนบันทึก"),
  and the answer carries `mock: true`. All three follow `HisAssetSyncService::IS_MOCK`: when the hospital's API takes over,
  set it false and the plain "สำเร็จ" comes back by itself. `HisFetchSaysItIsAMockTest`.
- **Every page loads about a fifth less JavaScript.** `app.js`, loaded by every page, went from 311 kB (97 kB gzipped) to
  244 kB (74 kB). It carried axios (50 kB), which nothing called (every request is `fetch()`), and the signature pad
  (15 kB), which only the SLA page's print dialog uses: that page's own script brings it now. `JsBundleTest`.
- **The pages need no internet.** Bootstrap, Bootstrap Icons and TomSelect (jsDelivr), Inter and Material Symbols (Google
  Fonts), Figtree (Bunny Fonts), Font Awesome (cdnjs), Cropper (unpkg) and the chat sound (mixkit) were loaded from other
  sites: on a hospital network closed to the internet the pages lost their layout, icons, fonts, menus and sound. The same
  files and versions are served from `public/vendor` (3 MB; its README gives each source and licence), in the same order,
  so nothing should look different. The report-only CSP preview names no CDN any more: Pusher is the one other site.
  `CdnAssetsTest`, `VendoredFilesTest`, `SecurityHeadersTest`.
- **A request's files no longer carry a "Private" / "Public" badge.** Every request file is private now, so the badge said
  nothing. **An asset's files open from its page** (each name links to `/attachments/{id}`; it was plain text). **A request
  whose asset was deleted keeps it on the edit form**, marked "(ถูกลบแล้ว)": the list left it out, so saving the form
  cleared the asset. The manual calls the staff "เจ้าหน้าที่" in the seven places it still said "ช่าง".
  `FilesAndDeletedAssetTest`, `ManualCallsTheStaffTest`.
- **The staff read every job; they change only their own.** The request list showed a staff member every job, but opening
  one somebody else had taken sent them back to the dashboard. They now open any job, read-only: editing, moving its status,
  files and team stay with the people on it. Two permissions that let anyone change somebody else's job are closed: starting
  an accepted job (it used to start another person's job, and still starts one nobody is on) and changing the job type, which
  moves the SLA deadlines (still open to all staff while nobody has taken the job). Every type change was and is written to
  the job's history with its author. The manual says so. `WorkersSeeEveryJobTest`.
- **The white "secondary" button ("ดูรายละเอียด" / "แก้ไข") darkens clearly on hover, the same way the status-change buttons on a job's page already do**
  (รับทราบ, รับเรื่อง, พักชั่วคราว, เสร็จสิ้น, ไม่รับเรื่อง, ยกเลิกการซ่อมบำรุง). Those already went a shade darker on hover (`bg-blue-600` →
  `hover:bg-blue-700` and so on) and needed nothing new; the white button's own hover (`hover:bg-slate-50`) was too close to white to notice, so it
  is now `hover:bg-slate-200` with a darker border and text, a jump as visible as the coloured buttons'. `danger-outline` (white, rose text) gets the
  same treatment. Because every one of these, and the dialog confirm/cancel pair and most page actions, already go through the shared `<x-ui.button>`,
  the change reaches all of them at once. Two false starts on the way here (an outward `shadow-md`, then an inset shadow) added a box-shadow nobody
  asked for; both are reverted - a plain, stronger colour change was the whole answer.

- **The "ดูรายละเอียด" button on the repair jobs list (รายการงานซ่อม) presses like every other button, not just darkens.** It is a hand-drawn full-width
  navy bar, not the shared `<x-ui.button>` (its own look was kept on purpose - see the "grey button" entry above), so it never had the
  `active:scale-95` press animation or a `focus:ring-2` outline that every button built from the shared component gets for free; clicking it looked
  and felt inert next to something like "รับทราบ". Adds the same `active:scale-95 focus:ring-2 focus:ring-[#0F2D5C]/30` to it, unrelated to its colour.

- **"ดูรายละเอียด" and "แก้ไข" in the requests list and the assets list are the standard grey button.** Both lists drew them by hand - view in indigo, edit in
  emerald, three slightly different sizes - while the Technician Rating page already used `<x-ui.button size="sm">` (white, grey border and text). The rows of
  the requests list and the assets list (table and mobile cards) now use that same button, so a change to it reaches them all. Left as they were: the repair jobs
  list (รายการงานซ่อม), the users list and the system management pages. `ListRowActionsAreGrayTest`.

- **Deleting a message asks with the app's own confirmation dialog.** The chat used the browser's `confirm()` box; it now uses the dialog every other page
  uses (`Confirm.show`, the red "ลบข้อความ" button), and falls back to the browser's only if that dialog is not on the page.

- **The schema changes of this branch are folded into the original migrations.** The project is not in production, so `users.suspended_at` and
  `users.must_change_password`, `chat_thread_reads.hidden_at`, `chat_threads.locked_at`, `chat_messages.client_uuid` (with its unique key) and `chat_messages.edited_at` are
  columns of their `create` migrations instead of four separate `add_*` files, and the seeded locked thread carries its `locked_at`. Only
  `chat_moderation_logs` (a new table) has a migration of its own. **An existing database has to be rebuilt: `php artisan migrate:fresh --seed`** -
  a plain `migrate` does not add a column to a table that already exists. `SeederIntegrityTest`.

- **The board shows how many of today's threads are left, as "5/5", for everybody.** The count was a small grey line under the "สร้างกระทู้" button (and in
  the create dialog), and an admin saw nothing at all. Under the board's title there is now one quiet line, "จำนวนการตั้งกระทู้ของคุณวันนี้คงเหลือ", with the
  fraction in bold and a dot for each thread of the day (filled = still yours, up to 10 a day): amber at the last one, "0/5" in red with when it starts again and
  the button off when none is left, "ไม่จำกัด" for an admin. The 5 is `CHAT_THREADS_PER_DAY`. `ChatFloodAndQuotaTest`.

- **The user manual describes the system as it is.** Read against the code, `help/manual` had drifted: it sent people to a menu that does not exist
  ("งานแจ้งซ่อมของฉัน"), promised a QR code that nothing produces, said an asset turns "In Repair" only when a technician accepts (it happens when
  the request is sent, and ends at "ซ่อมบำรุงเสร็จสิ้น", not only at the approval), called the chat private rooms tied to a job (it is a board
  every signed-in person reads), claimed types assign the team by themselves, named a button "อนุมัติผลการซ่อม" that is "อนุมัติปิดงาน", and
  knew nothing of accounts, the chat's rules and limits, the admin pages, notes on every dialog, or the rating rules. It is rewritten from the
  code: getting started (sign-in, register, forgotten password, profile, roles), the report form as it is (title is the only required field, 3 files),
  who may do each step and what each dialog asks, the two dashboards and the rating board, SLA targets and how the deadline is worked out (a paused
  job does not count), user / notification administration (admin only, shown only to admins), the chat (3 tabs, threads per day, hide, who may
  lock / delete, the thread lifetime, the widget) and the asset registry (HIS lookup is said to be test data). Numbers a setting controls
  (`chat.*`, the upload size, the rating window `MaintenanceRatingController::RATING_DEADLINE_DAYS`) are read from it. `ManualIsCurrentTest`
  pins every button and menu name to its page, every status, the asset rule and the numbers; the old manual fails 8 of its 11 tests. The README's
  one-line description of the chat is corrected too.

- **The last five hand-written close buttons are the standard one.** The chat's create / lock / delete dialogs, the profile picture cropper and the SLA
  print dialog closed with a bare grey icon; they use `<x-ui.button variant="ghost" size="icon" icon="close" aria-label="ปิด">` like every other
  dialog, so a change to it reaches them too. `DialogCloseButtonsTest`.

- **The chat's files sit together.** The four chat broadcast events moved to `app/Events/Chat/` (from beside the repair-request event), the
  thread-quota service from `app/Support/` (helpers) to `app/Services/` (it reads the database, as its neighbours do), and the thirteen chat test
  classes to `tests/Feature/Chat/`. Only the paths and namespaces change: the names the pages listen for (`message.sent`, `thread.lock`, ...) are
  set by each event and are the same, so nothing needs to be redeployed on the browser side.
- **The chat widget closes with the same X as every dialog.** Its close was a hand-drawn SVG in its own grey box; it is now
  `<x-ui.button variant="ghost" size="icon" icon="close">`, the button the job dialogs close with (and so is the bell beside it), so a change to that
  button is one change. `ChatWidgetCloseTest` compares its classes with a dialog's.
- **Opening a chat thread draws the latest 30 messages; the poll is a 15-second safety net that only counts when push really works.** The page
  drew 50 messages on opening; it draws 30 (`CHAT_INITIAL_MESSAGES`), and scrolling up loads 30 more each time (`CHAT_OLDER_BATCH`). While the
  websocket is healthy the open thread asks the server for new messages every 15 seconds (it was 5, then 60 in a first draft - too long for a
  conversation); it asks every 5 seconds whenever push is not certain: the connection is down or still connecting, or - new - the connection
  is up but this thread's private channel was not subscribed (its authorisation was refused), which would otherwise have left nothing
  arriving. When push comes back it asks at once for what it missed. `tests/js/chat-page.test.mjs`.
- **The chat polls as a safety net while the websocket is healthy, and screen readers hear new messages.** The open thread asked the server
  for new messages every 5 seconds even while the websocket was delivering them; while the socket is connected it now asks once a minute
  (every 5 seconds when it is down or still connecting, and at once when it comes back, to fetch what it missed). The message list is a
  `role="log"` region (`aria-live="polite"`) and the "locked" notice a `role="status"`, so a new message or a lock is announced (WCAG 2.2, 4.1.3);
  the region is switched off while an older batch loads, so it is not read out as if it were new.
- **Desktop notifications are asked for when the person presses the bell.** The widget asked the browser for permission on every page load, out
  of the blue - a browser asked like that mostly answers "block", for good. A bell in the widget's header asks, and only while the browser has
  not been asked yet.
- **A chat message's time is the server's, on the Thai clock, and a date when it is old.** A message that arrived live was stamped with the
  browser's own clock (so two people could see two times), and every message showed only a weekday and a time, so one from three weeks ago
  looked like one from this week. Now: today "15:45", yesterday "เมื่อวาน 15:45", the last few days "วันเสาร์ 15:45", older "26 ก.ย. 2569
  15:45" - the time the server stamped, worked out on Asia/Bangkok whatever the server's or the browser's timezone is (`ThaiDate::chatTime` and
  `resources/js/chat/time.js` follow the same rules, both tested).
- **Sending a chat message no longer reloads the page.** The composer submitted a form, so every message reloaded the whole page (losing the
  scroll position and the focus) even though the message also arrives live. It now posts with fetch: the box empties, the message is drawn
  from the server's answer (`201` with the message and who wrote it) and never twice (the broadcast and the poll carry the same id); a
  locked or deleted thread, a failure or a dropped connection says so and keeps what was typed. Enter and the send button do the same, a
  double press sends once, and a plain form post (no JavaScript) still works. `ChatSendJsonTest`, `tests/js/chat-page.test.mjs`.
- **Locking a chat thread, unlocking it or deleting it reaches everyone who has it open, with no refresh.** Before, the lock only
  showed after a reload (until then the composer was still there and a message came back "locked"), and the person who pressed the
  button watched the whole page reload. Now the lock button answers in JSON and the page flips at once; the server broadcasts
  `thread.lock` / `thread.deleted` on the thread's channel and the composer, the "Locked" badges, the lock button and its dialog
  follow (a toast says what happened, once). Browsers with no websocket learn of it from the 5-second poll, which now carries an
  `X-Thread-Locked` header (the body is still a bare array) and answers 404 for a deleted thread; whoever had a deleted thread open
  is told and taken back to the list.
- **Locking a chat thread is for admins and the IT / repair team.** Any signed-in non-member could lock or unlock a thread, which put it in
  the hands of supervisors as well. Now only admins, IT support, network, programmers and technicians can; a supervisor and a plain
  member cannot (no lock button, 403 on a direct call) - a member, the thread's author included, may still delete their own thread or hide
  it from their list, but cannot unlock one that staff locked. The rule is `ChatThread::canBeLockedBy()`, used by the page, the web
  actions and the API. `ChatLockPermissionTest`.
- **Deleting a chat thread is for whoever started it and for an admin; everybody else who took part hides it.** Only an admin could delete a
  thread; now the person who started it can too (any role), since it is theirs - the delete button and its dialog show for them and for
  admins, and the refusal reads "เฉพาะเจ้าของกระทู้และผู้ดูแลระบบเท่านั้นที่ลบกระทู้ได้". Someone who only wrote in it has "ซ่อนจากกระทู้ที่มีส่วนร่วม"
  (above) and no delete. The rule is `ChatThread::canBeDeletedBy()`. `ChatDeleteThreadTest`.
- **The chat speaks Thai.** It said "You", "Unknown user", "Send a message", "My Topics", "Go All topics" and, on a locked thread,
  "Thread locked" among Thai. They read คุณ, ไม่ทราบผู้ใช้งาน, พิมพ์ข้อความ..., กระทู้ที่มีส่วนร่วม, ไปที่กระทู้ทั้งหมด and
  กระทู้นี้ถูกล็อก... now. A message's time was English too ("Saturday 3:45pm", and the browser's own format in the drawer); it is the
  Thai weekday and a 24-hour clock ("วันเสาร์ 15:45") on the page and in a message that arrives live, and the drawer's list shows
  "26 ก.ย. 2569 15:45". Technical terms stay English on purpose: "Locked" on the badges, "Emoji" and its groups (Smileys, Hands & Hearts,
  Tasks & Objects), "Live Chat", "refresh".
- **"Nothing found" is one component, the same size on every page.** The evaluate page said it with a 48px icon and a 14px bold
  heading, the technician scores with a bare sentence, the job list with a 48px icon and 14px words, the chat with a 12px sentence
  and a paler icon, the job timeline with a 48px icon, the SLA panels with a green 36px one; the request and type lists had copied
  the document icon with a slip in its outline. They all use `<x-ui.empty-state>` now - a 40px icon and 13px words, an optional
  12px hint and an optional link - and only the icon and the sentence differ from page to page: the lists (requests, assets, users,
  types, evaluate, technician scores, my jobs, chat threads), the detail sections (attachments, timeline, team, repair history,
  the technician's jobs and comments), the SLA panels and print dialog, the chat's "no thread chosen" and "no messages" panes, the
  assign dialogs, and the chat drawer (built in JS with the same sizes). A note about a single cell or field ("ยังไม่ได้ประเมิน",
  "ยังไม่ได้มอบหมาย") is a value, not an empty state, and stays as it is; so does the amber "repairing, but no request" warning on the
  asset page, which is a call to act. The asset page's "no repair history" note had the same broken outline and is corrected.
- **One separator between facts on a line: a hyphen, not a dot.** Pages ran two facts together with a middle dot (·) or a bullet (•),
  and not the same one everywhere ("ประเมินได้ภายใน 30 วันหลังปิดงาน · …", "4.0 · พอใจ", the page subtitles of the request and asset
  lists, the reporter's position and phone in the request list, "บันทึกล่าสุดโดย … ·", the work order's role, the notes of the printed
  SLA report and its footer, the browser-tab titles). They all read " - " now, as does the note the system writes into a request's
  history when a technician accepts ("… - เจ้าหน้าที่: ชื่อ"; notes already written keep the bullet they were saved with).
  `NoDotSeparatorsTest` fails if either character comes back anywhere under `resources/`. Not checked in a browser.
- **The bar in the job page's header row is drawn only when there is a status button, and between the buttons that need it.**
  On "ทะเบียนแจ้งซ่อม" a thin vertical bar stood first in the row of action buttons on every job, whether or not there was a status
  button (รับทราบ, ดำเนินการ, เสร็จสิ้น, ประเมินความพึงพอใจ …) to press — with none it was a stray bar at the edge of the row — and
  since it stood *before* the status buttons it separated nothing. It now sits between the status buttons and the tools after them
  (แก้ไข, พิมพ์ PDF, กลับ) and is left out when there is no status button. `JobHeaderDividerTest`. Not checked in a browser.
- **The rating dialog is built like the other dialogs, and every popup card has one corner: `rounded-md`.** The dialog on the job
  page ("ประเมินความพึงพอใจ") was the odd one out: a darker backdrop (60% against 40%), a 2px square card with no border, `p-8`
  padding, an 18px bold title, upper-case letter-spaced labels, its own text box inside a grey frame — and no length limit on
  the comment (the server refuses over 1,000 characters, so a long one was sent, refused and only then said so; missed when
  `maxlength` was added everywhere else). It now uses the frame of reject / cancel / hold / close: the same dimming, a bordered
  card, a header with a close button (Escape and a click outside close it too), a body of `px-4 py-4 space-y-4`, the same
  footer and the same text box, with `maxlength="1000"` and the character counter. What stays its own: the five big stars, which
  now say what they mean as they are picked ("พอใจมาก" — the words of `RatingLevel`), and a 1–2 star rating shows the reason
  box as required and stops an empty submit in the browser (the server already refused it). The popup cards had drifted to five
  different radii over time (2px, 12px …); they are now all `rounded-md` (6px, the radius of the buttons and fields inside) —
  assign team (both copies), the history log, the four confirm dialogs, the "closed" dialog, the rating dialog, the shared
  confirm dialog, the SLA print dialog, the three chat dialogs, the photo cropper and the chat drawer — so a dialog stays a
  little square. `DialogRadiusTest` pins each card and scans every view that holds an overlay, so a popup added later with a
  corner of its own fails a test; `RatingDialogTest` pins the rating dialog. Not checked in a browser.
- **"ประเมินความพึงพอใจ" copes with a long list, and a status is coloured text, not a boxed label.** The waiting jobs and the
  history were two lists one under the other, ten to a page, each with its own pager: with a hundred jobs neither could be read
  or paged, and the second was a long scroll away. They are now two **tabs** (รอประเมิน / ประเมินแล้ว, each with its count,
  which is not narrowed by the search), **one list at a time, 20 to a page** (the asset list's size), with a **search**
  (number, title, place or technician's name — `%` and `_` typed into it are text, not wildcards) and one filter per list
  (the jobs about to run out; the score given). A result narrowed to nothing says so and offers to clear it, the pager keeps
  the search and the filter, "หน้า 2 จาก 5" says where you are, garbage in the query string is ignored, and the number of
  queries does not grow with the number of rows. The level label ("ปานกลาง" …), the days left and the counts lost their ring
  and tinted background: every other list writes a status as plain coloured text (the request list, the asset list), so a boxed
  one was the odd one out — and with no box there is no corner radius to decide about.
- **"ความคิดเห็นล่าสุด" on a person's rating page lists only ratings that have a comment, each worn by the system's own
  avatar, and the demo data now has the people to write them.** The section listed the latest six ratings, most of them
  without a word ("ไม่มีข้อความความคิดเห็น" on card after card), and drew each rater as a hand-made coloured circle with
  two letters; it now lists the latest six *comments* (a person with none says "ยังไม่มีความคิดเห็น") and shows the rater's
  photo, or the initials avatar every other page uses when there is none (`avatar_thumb_url`). The JSON of the same page is
  unchanged. The seeded data had 6 members and 10 comments in 31 ratings, and two technicians with no comment at all, so
  the section could not look like the real thing: `UserSeeder` now has **5 more members** (radiology, administration,
  personnel, and a second one in OPD and IPD — 20 people in all) and `DemoDataSeeder` **16 more closed jobs they
  reported**, spread over the last six months, each rated with a Thai comment of a different kind (praise, "fixed, but…",
  and two low scores with the reason a 1–2 star rating needs). Now 88 requests, 48 ratings, 27 with a comment; every
  technician has at least three, and the six-month trend has ratings in every month. `SeederIntegrityTest` pins all of that
  (the relationships of the new jobs are checked like every other), `RatingPagesTest` the section. Re-seed
  (`php artisan migrate:fresh --seed`) to see it.
- **The three rating pages follow the same pattern as the other list pages, and say more.** "ประเมินความพึงพอใจ", the team
  board and a person's summary each had a layout of their own (square-cornered cards and a sticky side column, an English
  heading with an image icon, a narrow centred page with hand-drawn icons). They now use the list pages' frame — the same
  header, full width, a table on a desktop and cards on a phone, the shared buttons and one star component — and carry what
  a reader needs to act on:
  - **ประเมินความพึงพอใจ:** every job shows who did it, where, when it closed and **how many days are left to rate it**
    (coloured text: green, amber inside a week, red inside three days, "วันสุดท้าย" on the last one); the waiting list starts
    with the job that runs out first (it was newest first), a banner counts the jobs with a week or less left over the whole
    list and links to just those, the statistics are visible on a phone too (they were hidden), and the history is ordered by
    when it was rated and shows the stars, their name and the date. The window is counted in one place (`ratingDaysLeft`),
    so the list's "N days left" and the guard's "too late" cannot disagree. How it copes with a long list is the next entry.
  - **A person's summary:** four figures instead of three — average with its level, ratings received (and what share of
    their finished jobs were rated), finished jobs with the **average repair time**, and how many ratings were 1–2 stars —
    beside the score distribution and a **six-month trend**; a notice when there are fewer than five ratings ("ยังไม่ควรใช้
    ตัดสินผลงาน"), which replaces the old generated "ประสิทธิภาพเชิงกลยุทธ์" paragraph that called one 5-star review
    "consistently above standard"; the recent jobs show the request number, close date and **what each was rated**; each
    comment links to its job.
  - **The team board:** Thai headings, a Material Symbols icon like the other pages, and the shared level / stars / button.
  Dates on these pages are Thai with the Buddhist year (`ThaiDate::short`, `monthYear`). The rating dialog itself is not
  touched. Not checked in a browser.
- **One password rule for a password a person chooses for themselves.** Sign-up, the reset page and changing your own
  password accepted 8 characters of anything, while the API's reset asked for 8 with a letter and a digit. All of them now
  ask for at least 8 characters with both a letter (Thai letters count) and a digit, the sign-up and reset forms say so
  under the field, and a refused password says why in Thai. It is one line in `AppServiceProvider` (`Password::defaults`)
  if the rule should be looser. A password an admin sets for someone else on the user form is still checked by that form
  (8 characters), and passwords already in use are not touched: sign-in never checks the rule.
- **Every popup card has a smaller corner radius.** Assign team (the job page's own copy and the edit page's), the
  history log, the four confirm dialogs, the "closed" dialog, the shared confirm dialog, the profile photo cropper and
  the chat widget's drawer were `rounded-2xl` (16px), and the "closed" dialog was `rounded-3xl` (24px, rounder than the
  rest). All of them are `rounded-xl` (12px) now — smaller than either, and the same as each other. The rating dialog
  (`rounded-sm`, 2px) is untouched: it was already smaller than the new size, and the ask was to shrink the ones that
  were too round, not round up the one that wasn't. `DialogRadiusTest`.
- Header icons restored on the request list, assets, chat, users, maintenance-types and
  notification-settings pages (Material Symbols, same style as My Jobs).
- **Buttons only have to match inside a pattern group** (form pages, list-page row actions, dialogs, back button) —
  detail pages, staff job cards, dashboards and auth pages may look different. The four spots that had drifted:
  the user list's row actions (36px → the ~32px of the other lists), the technician rating page's "กลับ" (now
  `<x-ui.back-button>`), the global confirm dialog and the technician-rating popup's "ปิด" (now `<x-ui.button>`, 44px;
  the confirm colour still follows the caller's `variant`), and the notification settings page (four buttons at
  38 / 40 / 40 → shared buttons, the save button keeps its navy, the select beside them is 44px; the full-width
  green "เพิ่มเข้าคลังเสียง" bar of the drop zone is left as it was).
- **Browser-tab titles follow one pattern:** `<English page name> • PPK Asset Repair` on every page (was a mix of Thai
  and English, with different or missing suffixes: "สรุปใบงานซ่อม #…", "Repair Dashboard", "กระดานสนทนา",
  "…• PPK Hospital System", "…• <APP_NAME>"). The suffix is `config('app.title_suffix')`; each view only sets
  `@section('title', 'Assets')`. Names match the sidebar (Dashboard, My Jobs, Maintenance Requests, Assets, Livechat,
  Users, Request Types, Notifications, …); detail pages add the identifier ("Request #691000001",
  "Edit Request Type: Software"). `PageTitleTest` covers every page and forbids Thai page names.
- **ประเมินความพึงพอใจ page:** the header image icon is now a Material Symbol like the other pages, and its
  buttons use the shared `<x-ui.button>` ("รายละเอียด" secondary, "ประเมินงาน" the amber star button used in the
  post-close dialog, "ดูรายการ" small secondary). Buttons keep their natural width and wrap instead of stretching.
- **Buttons and form fields look the same on every create / edit page** (assets, maintenance requests,
  users, maintenance types, profile), on the technician request-detail page and on the list-page
  "create" buttons: one 44px height (the same as a field), one corner radius, one weight. Colours that
  carry meaning (reject = red, hold = amber, cancel = grey, accept = blue) are kept as variants. The
  two indigo "save" buttons in the assign-team dialog are now the standard green.
  Buttons are only as wide as their label (no fixed or stretched widths). Note: the pages load Bootstrap
  from a CDN whose `!important` `.px-4` / `.px-5` / `.gap-3`… override Tailwind's same-named classes, so
  the shared button uses `px-[16px]`-style values that Bootstrap has no twin for.
  Row-level "ดูรายละเอียด / แก้ไข" links in tables and the round search buttons are unchanged.
  The maintenance-types list was the odd one out (grey "แก้ไข", solid red "ปิดใช้งาน", no icons); its row actions now
  match the other lists (outlined emerald edit + outlined rose disable, each with an icon).
- **Request history dialog:** the header now matches the assign-team dialog (plain 36px icon, 16px title, 13px
  subtitle) and the footer "ปิดหน้าต่าง" button is gone (× or a click outside closes it). The timeline cards were redesigned: every status has its own icon (resolved and approved no longer
  share look-alike ticks — approval is a filled paper-with-tick), the "เริ่มต้น -> x" chip is replaced by
  "เปลี่ยนจาก <status>", the creation card no longer repeats its own sentence, all text is ≥ 12px, and rows that
  only carry the status in the note prefix (seeded / legacy) now show the right title and icon.
- **Refactors with unchanged behaviour** (each pinned by tests written against the old code first):
  `MaintenanceRequestController` (list visibility / ordering became `visibleTo()` / `orderedForList()` scopes),
  `AssetController` 865 → 677 lines (one `AssetInput` for the rules, messages and the "not back to active while a repair
  is open" guard), `Repair\DashboardController` (small private methods, output identical on ten filter combinations)
  and the 1,199-line request detail view (`show.blade.php` → 171 lines + eight partials; the rendered HTML of 27 pages is
  identical). 16 files lost unused imports. Login / logout / register no longer answer 204 to browsers "when testing" —
  the real redirects are now what the tests exercise.
- **Less is loaded on every page** (measured with `vite build`): the JS every page fetches went from 511 kB to 300 kB
  (gzip 165 → 94 kB) because Chart.js — 200 kB — is now fetched with `import()` only on a page that has a chart, instead of
  being part of `app.js` for the login page and everything else (`JsBundleTest` guards it). Also gone from every page: the
  Lottie player (unpinned `@latest`, no view used it), a second Alpine on the manual page, Font Awesome (six icons on the
  sound-settings page, where it is now loaded), and the top bar's `@import` of Sarabun from Google Fonts (the local files
  are used since the font fix above; weights 400–700, same family). `CdnAssetsTest` fails on an unpinned or duplicated
  third-party asset. Still loaded from a CDN: Bootstrap (css + js) and Bootstrap Icons, TomSelect, Material Symbols and
  Inter from Google Fonts, Cropper on the profile page.

- **Controllers grouped by area:** 12 controllers moved from the root of `app/Http/Controllers` into `Maintenance/` (request,
  transition, assignment, attachment, operation log, log, print, rating, SLA), `Settings/` (request types, notification sounds)
  and `Repair/` (my jobs, next to the dashboard) to match the `/maintenance`, `/settings` and `/repair` URLs. Namespace only:
  no class, method, route, URL or route name changed (the route table is identical before and after). The SLA dashboard script
  moved from `resources/js/settings/sla/` to `resources/js/maintenance/sla/`, next to its view.
- **The app layout's CSS is a file now.** ~500 lines of plain CSS (page frame, sidebar / content widths, the form and
  dirty-field looks, TomSelect overrides) were an inline `<style>` in `layouts/app.blade.php`, sent again with every page. It is
  `resources/css/layout.css`, linked from the same place in `<head>` — after the page-level `@stack('styles')` and the CDN
  stylesheets — so the cascade is unchanged (`LayoutScriptsTest` pins the position). The four `@font-face` rules stay inline
  because their URLs come from `asset()`. The file is byte-for-byte the old CSS (whitespace aside); the layout goes from 648
  to 150 lines, and each page's HTML is 14 KB lighter (the stylesheet is 7.6 KB minified and cached).
- **The top bar's CSS is a file too** (`resources/css/topbar.css`, 207 lines with its header): the bar's styles, and the
  layout variables it defines (`--topbar-h`, `--side-w`, the `--ppk-*` palette). It was an inline `<style>` at the top of `<body>`
  in every page, so it is linked right after `layout.css` — after every head style, before every style a page body brings, the
  place it always had (`LayoutScriptsTest` pins the order). No page overrides the bar, so it always applied on the app layout.
  The component (387 → 174 lines) also lost a `<script>` that held two comment lines.
- **The sidebar's CSS is a file too** (`resources/css/sidebar.css`, 0.6 KB built): the hidden scrollbar, the press effect on the
  phone close button and the full-height phone drawer. Its `<style>` sat inside `<aside>`, after the top bar's, so the file is
  linked after `topbar.css` (`LayoutScriptsTest` pins the order). No page overrides the sidebar. With this the only inline
  `<style>` left on a page of the app layout is the four `@font-face` rules (they need `asset()`); a test says so.
- **"อนุมัติผลการซ่อมบำรุง" has one icon everywhere:** `task` (a page with a tick), the one the history timeline already
  used. It was `verified` on the my-jobs list and in the manual's status legend, `fact_check` in the dashboard's status map,
  a plain `check` on the "อนุมัติปิดงาน" button (the "เสร็จสิ้น" button already shares its icon with its status, `task_alt`)
  and `check_circle` in the "approved" dialog. The manual's guide section "การตรวจสอบและปิดงาน" (its side-menu link and its
  heading) keeps `verified`: it is a section of the guide, not the status. The SLA page's `verified` (on-time rate) and
  the manual's shield note about ratings are other things and stay.
  The icon is also the same green as "ซ่อมบำรุงเสร็จสิ้น" wherever a page colours both (it was one or two shades darker):
  the manual's status legend (`emerald-600`), the status chip beside a job on my-jobs (`emerald-700`, the icon and its label
  share the class) and the dashboard's status map (`emerald-500`). Places where the colour goes on a label, a dot or an
  accent bar rather than an icon (request list, asset page, the my-jobs card bar) are unchanged.
  `ApprovalIconTest` pins each place. (The dashboard's `$statusTH` / `$statusPill` / `$statusStyle` are declared but nothing
  calls them; only the glyph name and the icon colour were changed there.)
- **SLA page: the "เกินเวลา" / "ใกล้ครบกำหนด" lists have a stated limit.** Each tab cut its rows at 20 inside the view without a
  word, so a badge saying 45 sat over a list of 20, and the search box could not find the other 25. The limit is now one
  named constant (`SlaPerformanceController::TICKET_LIST_LIMIT`, still 20), used by both tabs, and a cut list says
  "แสดง 20 รายการที่เกินเวลานานที่สุด จากทั้งหมด 45 รายการ (ค้นหาได้เฉพาะรายการที่แสดง)" (the near-due tab: "ใกล้ครบกำหนดที่สุด").
  The most overdue / the soonest due are the rows kept. The badges, the KPI counts and the PDF report keep the full list — the
  cap is applied to the screen only (a test fails if the shared list is cut).

- **The floating chat widget is not drawn on the Livechat page itself.** Its round launcher sits fixed at the bottom-right of every page so a
  thread can be reached while doing something else; on `/chat` that same corner is where the open thread's own send button lives, so the widget
  sat on top of it and the button could not be clicked. The widget is now skipped on `route('chat.index')` only - nothing on that page used its
  elements anyway. `ChatPageMarkupTest`.

- **The last native browser popups are the app's own dialog and toast.** A form's `onsubmit="return confirm('...')"` (admin/users suspend and
  reactivate, a maintenance type's "ปิดใช้งาน", an attachment's delete) blocked the page until answered and looked nothing like the rest of the
  app; a plain `alert(...)` did the same for an empty chat-thread title, a browser refusing the notification sound, and a job-type-change error on
  the repair jobs page. The confirms now go through the shared dialog (`window.confirmSubmit(event, options)`, a small new module,
  `resources/js/layout/confirm-submit.js`); the alerts now go through the shared toast (`window.showToast`). `NativeDialogsReplacedTest`,
  `confirm-submit.test.mjs`.

- **A refused edit on the admin users page says why once, not twice.** The controller already flashes a toast on a validation failure
  (`อัพเดตข้อมูลผู้ใช้ไม่สำเร็จ: <the first error>`); the page also drew every error again in its own red box under "มีข้อผิดพลาดในการบันทึกข้อมูล:" -
  the same message, twice, in two different styles. The box is removed; the toast was already the whole answer.
  `ValidationToastTest`.

- **"ประเมินความพึงพอใจ" centres every table column, like the requests and assets lists already do.** Those two lists mark every header
  and cell "✅ Center" in their own source; this page's two tables (รอประเมิน / ประเมินแล้ว) had drifted to `text-left` on most columns,
  centring only the numeric and action ones. All `<th>`/`<td>` are now `text-center`, matching the pattern exactly - and the location
  line under a job's title (a pin icon beside the place, its own flex row) gets `justify-center` too, or `text-center` on the `<td>`
  only centres the title above it and the icon row stays pinned to the left underneath it. `RatingPagesTest`.

- **README.md is English-first.** Roughly half its sections (project overview, key features, design standards, access, technical stack)
  were Thai with an English gloss in parentheses on the heading; the other half (authentication, Docker, settings, tests, where things
  live) was already plain English from an earlier pass. Translated the Thai sections to match - same content, no section renamed or
  reordered; the hospital's own Thai name and the literal Thai menu label ("คู่มือการใช้งาน") are kept as-is since those are proper
  nouns / real UI text, not prose.

- **"ประวัติการแจ้งซ่อม" on an asset's own page moved to an icon button with a count, top-right of the header - opening the same
  timeline the job page's own "history" icon does.** It used to be an inline section, a hand-built card: English labels ("Job ID",
  "Problem Description", "Technician", "View Details") beside Thai ones everywhere else, three separate colour-map closures for one
  status badge, a hand-drawn crc32-hashed initials avatar, and `$mr->ticket_no` - not a real column, so the request number shown
  was always just the row's plain id, never the real `request_no`. Three inline redesigns of its own (a compact row, one spread
  into fixed-width columns, then the requests list's own `<table>`) were each still a design of their own, in the wrong place on
  the page. It is now `<x-ui.button icon="history">ประวัติการแจ้งซ่อม<span>{count}</span></x-ui.button>` beside "แก้ไข" and "กลับ",
  opening a dialog built exactly like `_modal_history.blade.php`'s, whose body is the same dot / connecting-line / card skeleton as
  `partials/_timeline.blade.php` - one item per repair request instead of per status change, no actor or note or duration, since
  none of those apply to a whole separate request. The 5 most recent, newest first; "ดูประวัติการแจ้งซ่อมทั้งหมด" for the rest.
  The header is wrapped in `sticky-under-topbar` (`layouts/app.blade.php`) - a stacking context of its own (`position: sticky`
  plus a `z-index`), so a modal merely nested inside it can never paint above the topbar (`z-index: 1030`) no matter what
  z-index the modal itself asks for. Rather than moving the modal out of the header into a different Blade section, it stays
  declared together with its trigger button, both sharing one `x-data="{ showHistory: false }"` scope, and is wrapped in
  `<template x-teleport="body">` - the same fix already used for the SLA page's own print dialog
  (`maintenance/sla/index.blade.php`), which physically relocates the modal's DOM node to be a direct child of `<body>` at
  runtime, sidestepping the ancestor stacking context entirely regardless of z-index. `AssetRepairHistoryTest`.

### Removed

- **The unused `axios` package.** The bundle stopped carrying it in the change above; now the package is gone too. Nothing in the
  app, the views or the tests calls it (every request is `fetch()`; Echo only looks for a global `axios` to add a header for
  `toOthers()`, which no broadcast uses, and lists axios as its own dev dependency, not one it hands on). It left `package.json`
  with the 23 packages only it needed (`follow-redirects`, `form-data`, `https-proxy-agent` and what they pull in): `npm ci`
  installs less, and `npm audit` no longer reports `follow-redirects` (high) in the production tree for a library the app never
  ran. `JsBundleTest` still pins that the bundle carries no HTTP client.
- **Creating a user on the admin pages.** Accounts are made by people signing themselves up, and an admin then sets the role, department and
  status on the edit-user page — so the "สร้างผู้ใช้ใหม่" button, `GET /admin/users/create`, `POST /admin/users`, the create view and
  the create branches of the shared form are gone (`admin.users.create` / `admin.users.store` no longer exist; the list, edit, suspend
  and reactivate stay). An admin no longer types a password for somebody who has not signed up, which is where the shared first password
  came from. The edit form still lets an admin set a password (the person must change it, see Security). Tests that used the create
  page use the edit page; `SystemManagementAccessTest` pins that the routes are gone.
- **The "สร้างทะเบียนแจ้งซ่อม" button in the Main Dashboard hero.** Every role lands on this dashboard after login
  (`RouteServiceProvider::HOME`, no role branching in `DashboardController::index`), and the button went to the same
  place ("+ สร้างใบแจ้งซ่อม") the request list page already offers, one click from the sidebar. A KPI overview page —
  charts, department/asset breakdowns, technician workload, no other action on it — is not where a create button
  belongs, and it duplicated one that already exists. The hero is now just the title and the "updated" line.
  `DashboardHeroTest`.
- **Deleting a user from the app** (route `admin.users.destroy`, `UserController::destroy`, the "ลบ" buttons in the
  user list and the "danger zone" on the edit page). Users are referenced by requests, logs, assignments, ratings and
  chat with `ON DELETE CASCADE` / `SET NULL`, so a delete destroyed other people's data (whole chat threads with every
  message, the ratings a person gave, job assignments) and orphaned requests. Removing an account is now a
  database-level operation; editing a user is unchanged, and accounts can be suspended instead (see Added).
- Unused files: `components/_form-standard.blade.php` (a template with `{{ page_title }}`
  placeholders), `maintenance/requests/partials/_form_submit.blade.php` and
  `_form_operation_log.blade.php` (nothing included them).
- **Dead code:** `/repair/queue` (its view was deleted in #8 — a guaranteed 500), `MaintenanceAssignmentService`,
  unrouted controller methods and 200 lines of commented-out controllers, the duplicated `GET|POST /register`, the
  unreachable confirm-password controller + view, the `tech-only` (defined twice, differently) and `admin-only` gates,
  and `DELETE /profile` — a hidden self-delete that still hard-deleted the caller and cascaded like the user-admin one.
- `DELETE /maintenance/requests/{req}/assignments/{assignment}`: it threw a TypeError on every call and nothing used it
  (the team is edited through `assignments.store`).
- **Seeders: 13 files / 2,700 lines → 5 files.** `DatabaseSeeder` now runs `ReferenceDataSeeder` (roles, 12 departments, 8 asset
  categories, 5 request types), `UserSeeder` (15 people), `DemoDataSeeder` (35 assets, 71 requests) and `ChatSeeder`
  (6 threads). Seven seeders that nothing called (`AssetSeeder`, `DepartmentSeeder`, `DevAdminSeeder`, …) and the
  overlapping ones (`MockUsers`, `DemoRating`, `AdminEvaluation`, …) are gone; the data is deterministic (no faker), relative
  to "now", and seeds in under a second instead of ~9 s. It fixes what was wrong in it: the Hardware type's default role was
  `support` (no such role), the chat was pinned to a hard-coded user id 409, and demo accounts with known passwords were
  seeded on any environment — production now gets the reference data only. The requests are built the way the app builds
  them (timeline by status, lead = `technician_id`, one log row per allowed transition, SLA dates from the type, ratings only
  on closed requests by their reporter, assets `in_repair` exactly while they have an open request) and cover the situations
  the screens handle: every status, SLA breached / about to breach / met, on hold and resumed, a three-person team, a
  hand-over, four unrated requests for the admin plus one whose rating window has passed, last year's requests, disposed
  assets, a suspended technician's history, a request with no asset / no type / a switched-off type, a member with no e-mail.
  `SeederIntegrityTest` checks all of that (and that production gets only reference data). Logins: `1234567890123` /
  `Dev12345!` (admin, the developer account) and `10000000000NN` / `12345678` for the other roles.
- **Dead front-end code:** the 350-line "SearchSelect" script in `app.js` and the two components it served
  (`search-select`, `searchable-select` — no view used them), `intro-frame-reveal.js` (imported by nothing) and
  `assets/_tomselect.blade.php` (included by nothing).
- **The unused queue leftovers:** `composer dev` no longer starts `php artisan queue:listen` (nothing in the app is queued —
  the push events are `ShouldBroadcastNow`, mail and notifications are sent inline), `/api/health` no longer reports a
  "queue" check (it only built the connection object, so it said ok whatever the queue's state), and the breadcrumb
  label of the removed `/repair/queue` page is gone. `HealthEndpointTest` also fails if a queued job / listener / mail is
  ever added, as a reminder to bring a worker and a real check back. The `jobs` tables from Laravel's default migration
  are left alone (empty, harmless).
- **Unused files (clean-up):** 18 Blade views and the `AppLayout` / `Icon` component classes that nothing rendered (Breeze's
  `modal`, `dropdown`, `nav-link` … , `app-icon`, `stat-card`, `layouts/layout`, `layouts/navigation`, `dynamic-search-dropdown`,
  `partials/repair-action`), the unregistered `app/Exceptions/Handler.php`, `config/reverb.php` (the reverb server package is
  not installed), the placeholder `tests/Unit/ExampleTest.php`, five Lottie animations (the toast has used inline SVG since
  2026-04-26), 19 Sarabun font files that no page or PDF loads (1.4 MB — both PDFs render identically without them), an
  unused icon, the README logo copy `imagesREADME/PPK.png` (byte-identical to `public/images/logoppk.png`) and `.styleci.yml`.
  Everything is in git history.
- **The technician board's "rating detail" modal** (markup, `openRatingModal` / `renderRatingModal` and their Escape listener):
  nothing ever called it — the rows link to the full rating page — and it wrote the rating comments and names it fetched
  into `innerHTML` unescaped, so it would have been a stored XSS the day something opened it. The JSON branch of
  `MaintenanceRatingController::summary()` that fed it is still there.
- **The e-mail verification scaffolding from Breeze:** three controllers, the `verified` middleware alias, the `verify-email`
  view and the three `verification.*` routes. Nothing ever sent a link (`User` is not `MustVerifyEmail`) or redirected to
  it, people sign in with the citizen id and some have no e-mail. Forgot / reset password are unchanged.
- **Unused packages:** `laravel/scout`, `spatie/laravel-query-builder`, `livewire/livewire`, `blade-ui-kit/blade-icons` and
  `codeat3/blade-simple-icons` (registered 3,413 icon components at every boot, none used), `laravel/breeze` (dev) and the
  npm `@tailwindcss/line-clamp` (Tailwind 3.4 has `line-clamp-*` built in and the plugin was never in the config). No other
  package changed version. Livewire also registered 9 routes on its own (`/livewire-…/update`, `/upload-file`,
  `/preview-file/{filename}`, its JS and source maps) — they are gone with it. **After pulling this: `composer install`, `npm install` and `php artisan view:clear`** — views
  compiled while Livewire was installed call its classes and answer 500 until the compiled-view cache is cleared.
  The layout's leftover `livewire:navigated` listeners went too (that event never fired: Livewire's JS was never on a page);
  the chat page still has its own.
- **21 model methods nobody called that were a trap or a copy** — `MaintenanceAssignment::mark*` (state changes that skip the
  transition rules, the log and the asset sync), `User::rating_average` / `rating_count` (an N+1 per read), `Toast::isSuccess`,
  a second copy of the asset sort whitelist and of the operation-log upsert, and pure wrappers. 21 other unused relations,
  predicates and one-line scopes were kept on purpose.
- **`DELETE /api/repair-requests/{req}`, which nobody could use.** The route comment said admin and supervisor may delete a
  request, but it answered 403 to everybody, admins included: `MaintenanceRequestPolicy` has no `delete` method, and Laravel
  does not run a policy's `before()` (the admin bypass) for a method that is not there. No page, no client and no test used
  it. A request is the record of who did what, so the owner chose to take the route and `destroy()` away rather than make it
  work; it answers 405 now and the comment says why. What a deleted request does to its asset and to numbering (the guard
  described under Fixed above) stays, for when something does delete one. `NoRequestDeleteRouteTest`.

### Security

- **Four Symfony packages updated for the advisories of 25 November** (`composer.lock` only; patch versions, `composer.json` unchanged):
  `http-foundation` and `http-kernel` 8.1.11 → 8.1.13, `routing` 8.1.11 → 8.1.12, `mailer` 8.1.10 → 8.1.12. Five advisories, all fixed in 8.1.12:
  two in `routing` (the URL generator can still produce URLs on another host; one of them is an incomplete fix of an earlier advisory), one in
  `http-kernel` (inline fragments let untrusted forwarded headers change the URLs of assets) and two in `mailer` (a man in the middle can get
  round `require_tls` and inject replies right after STARTTLS). The update stays in the 8.1 line: updating with their dependencies would have
  moved `http-foundation`, `mime`, `event-dispatcher` and `error-handler` to 8.2.0, which nothing here needs. `composer audit` goes from 3
  packages with advisories to none.
- **Laravel 13.31 → 13.43 and Sanctum 4.3 → 4.5** (`composer.lock` only, nothing in `composer.json` moved): the framework, Sanctum (the API tokens),
  `laravel/prompts` and `league/commonmark` 2.10.1 → 2.10.7, with the 42 packages they pull along (25 of them Symfony components, `guzzlehttp` 8.5,
  `nesbot/carbon` 3.15; one major, the transitive `brick/math` 0.18 → 1.0). `composer audit` goes from 3 advisories in 2 packages to none:
  the framework's (low, task-output injection in the `Concurrency` facade, fixed in 13.40.0; the app does not use it) and two in `league/commonmark`
  (denial of service in markdown parsing; the app renders no markdown). The suite passes unchanged in random order with no deprecation, warning or
  notice, and a random-lifecycle check of the repair requests is clean.
- **Three build tools updated for their security fixes** (`package-lock.json` only; patch versions, nothing else moved): `vite` 7.3.6 → 7.3.8
  (five advisories against 7.3.6, all fixed in 7.3.7; the ones I could read are about the dev server: files outside `server.fs.allow`, and three
  in `launch-editor`), `source-map-js` 1.2.1 → 1.2.2 (an event-loop denial of service through a crafted source map) and
  `postcss-selector-parser` 6.1.4 → 6.1.6 (CPU exhaustion on a long flat selector). All three run on a developer's machine or in CI while
  building, not on the server. A build before and after gives byte-identical files, `npm run test:js` passes. `npm audit` goes from 15 flagged
  packages to 13. **The 13 left cannot be fixed by upgrading:** all trace back to `picomatch` (ReDoS in extglob matching, used by Vite's file
  watching and by Tailwind), whose advisory covers every release up to the latest, 4.0.7 (`vite` is still on the list only through it); `npm
  audit fix --force` would only "fix" it by moving `vite` and `laravel-vite-plugin` back to older majors. They wait for a patched `picomatch`.
- **Five Symfony packages updated for their security fixes** (`composer.lock` only; patch versions, nothing else moved):
  `http-foundation`, `http-kernel` and `routing` 8.1.6 → 8.1.11, `yaml` 8.1.6 → 8.1.11, `mime` 8.1.6 → 8.1.10. The one that
  reaches every request is a ReDoS in `HeaderUtils::split()`, which anybody could trigger with a long `Cache-Control` request
  header and hold a PHP worker. The others are about host handling (the app pins its hosts: `TrustProductionHosts`,
  `APP_URL`), about path rules in front of PHP (nginx here has a few: dotfiles and `/storage/`, the kind one advisory
  says can be got round by appending the path to the script name) or about parts the app does not use (`security.access_control`,
  the YAML parser). `composer audit` goes from 7 packages with advisories to 2: `laravel/framework`
  (low, the `Concurrency` facade) and `league/commonmark` (markdown from users), neither of which the app uses.
- **A new repair request was announced on a public channel.** `maintenance-requests` carried each new request's number
  and title, and anybody holding the Pusher key (it is in the page's JavaScript) could read them live without signing in.
  It is a private channel now, like the chat's: only the staff who get the new-job bell (`view-my-jobs`: admins,
  supervisors and the staff) are given a signature. The bell sounds as before. `NewJobChannelIsPrivateTest`.

- **The sites allowed to call the app with a user's cookies were two developer addresses.** `config/cors.php` named
  `localhost:8000` and `127.0.0.1:8000`, in production too, and never the app's real address. The list now comes from
  `APP_URL`, plus `CORS_ALLOWED_ORIGINS` for a separate front end; a wildcard or anything that is not http(s) is dropped.
  The app's own pages and the mobile app are unaffected: neither goes through CORS. `CorsOriginsTest`.

- **A reporter was handed the technician's citizen ID.** `GET /api/repair-requests/pending/evaluations` loaded the whole
  user record of the technician on each job, and a user turned into JSON carried `citizen_id` - a national ID number and
  the name people sign in with - along with their email and account state. The list now names the technician only (id,
  name), and `citizen_id` is hidden from every JSON answer. The owner still reads their own through `/api/auth/me` and the
  sign-in answer. A test opens every page and API list as a member and as a technician and finds nobody else's citizen ID.
  `CitizenIdIsNotHandedOutTest`.

- **A new repair request file is private.** Files landed on the public disk, where the web server hands them to anybody
  holding the address, and a repair photo can show a patient's name on a screen. They now go to the private disk and are
  reached only through `GET /attachments/{id}`, which asks the request's own policy; no form field can choose otherwise.
  The same address serves the app, with its bearer token. Bytes an older upload left public move when they are attached
  again, and `php artisan attachments:make-private` (`--dry-run` first) moves the rest once after deploying: deleted
  requests and attachments included, an asset's files and a file shared with one left public, a file whose bytes are gone
  named and left alone (`MakeRequestFilesPrivateTest`). The file's type on record now comes
  from its content, and an unchanged file answers 304 so a job page does not fetch its photos again. `PrivateUploadsTest`.

- **An SVG or HTML file can no longer be uploaded as an attachment, and one that a browser could run is never shown as a page.** The repair
  request's "attach later" rule was `mimetypes:image/*`, which took an SVG - and an SVG with a `<script>`, opened directly, runs on the site's own
  address as whoever opened it; an asset took ANY file (`.html`, `.svg`, `.php`, `.exe`). `config/uploads.php` has two lists judged by what a
  file IS (its content): pictures and PDF for a repair request (the list the new-request form already used), and for an asset also the
  documents of equipment (doc / docx / xls / xlsx / ppt / pptx / txt / csv) - no SVG, HTML, XML, scripts, archives. A private attachment
  is shown inline only if it is a picture, a PDF or plain text; anything else (SVG, HTML, XML, unknown) is a download, and what is shown is
  sandboxed (`Content-Security-Policy: sandbox`, except a PDF, which Chrome's viewer will not open in a sandbox). **Files already uploaded are
  not deleted**: an old SVG still shows as a picture in a page, and opened directly it is sandboxed (nginx) or a download (private).
  `UploadTypesTest`.
- **nginx no longer serves dotfiles, and an uploaded file is never run as a page.** `/.user.ini` and `/.htaccess` (tracked in `public/`) could be
  read from outside, and files under `/storage/` (what people uploaded, served straight by nginx) carried no protection: an SVG or HTML file
  opened directly ran its script on the site's own address, as whoever opened it. Dotfiles answer 404 (except `/.well-known/`); `/storage/`
  now sends `X-Content-Type-Options: nosniff` and `Content-Security-Policy: sandbox` (a PDF is left out: Chrome's viewer will not open one in a
  sandbox); `server_tokens off`. `DockerInfraTest`.
- **The chat's live channels are private.** They were public: anybody holding the Pusher key (it is in the page's JavaScript) could subscribe
  to `chat.{id}` - the ids count 1, 2, 3 - and read every message, name and lock live, without ever signing in. Messages, locks and deletions
  are now announced on `private-chat.{id}`; the browser (session) and the app (bearer token) first ask `POST /broadcasting/auth`, and only a
  signed-in account that is not suspended and not waiting to change its password is given a signature, and only for a thread that exists
  (OWASP WebSocket Security: authenticate and authorise a subscription). Nothing to configure: the Pusher secret the server already uses
  signs it; the channel rules are registered when somebody asks to listen, not while the app boots (an unset key cannot take the whole app down), and the test suite never uses the developer's real Pusher app (`BROADCAST_CONNECTION=null` in `phpunit.xml`). An app that listens on the chat must switch to a private channel and authorise through `/broadcasting/auth`. The request-created
  channel (`maintenance-requests`, id / number / title / status) is still public. `ChatChannelAuthTest`.
- **A Content-Security-Policy that cannot break a page, and a report-only preview of the strict one.** The enforced policy is now
  `frame-ancestors 'self'; base-uri 'self'; object-src 'none'; form-action 'self'`: an injected `<form action="https://evil…">` cannot
  carry what somebody types (a password) to another host, and no plug-in content loads. Checked against every view and script: the app has
  no `<base>`, `<object>`, `<embed>`, `<iframe>`, no form that posts to another site, no navigation to another origin. What a full policy
  would add (`script-src` / `style-src`) is not enforced - the pages take scripts from three CDNs, carry inline Alpine (~60 inline
  handlers, 19 inline scripts) and come from the Vite dev server in development - but outside production the strict policy is sent as
  `Content-Security-Policy-Report-Only` (nothing is blocked; the browser console lists what a strict policy would refuse: the work list
  for moving the pages to nonces). Production sends no report-only header. `SecurityHeadersTest` also fails if a view starts using an
  external host the preview does not name.
- **Who carries how much, and how long each person takes, is for management, not for a plain member.** The technician rating board
  was closed to plain members for this reason (R6), and three doors to the same information were left open: `GET
  /api/stats/maintenance/technicians` (names, jobs open / closed, average hours), the dashboard's "Technician Workload" (names and open
  jobs per person, linking to their job board) and `GET /api/meta/users` (a directory of every user with role and department, other
  members included). The first is now behind `maintenance-type-manage` like the board, the second is not drawn for a member, and the
  third gives a member the staff they deal with, not other members (`?role=member` finds none); management sees everything as before, and the
  totals that are not about people (`stats/summary`, `status-counts`, `by-department`) stay open. `StaffPerformanceIsManagementOnlyTest`.
- **A password an admin chose for somebody must be changed before they use the system.** A password an admin sets for somebody else on the
  edit-user form is known to the admin and usually written on a slip of paper — and the seeded / documented defaults are the same for
  everybody. `users.must_change_password` (new column, default false, existing accounts untouched) is set then: every page sends the person
  to the profile page with the reason, every API call answers 403 `password_change_required` (the API sign-in returns
  `must_change_password: true` so a client knows); the profile page, the password form and signing out stay open. It is cleared when they change
  the password (the new one must differ from the old) or reset it through the e-mail link. An admin changing their own password, a self sign-up
  and the seeded demo accounts are not forced; the edit form says so under the password field. `users.must_change_password` is in the `users` create migration. `ForcedPasswordChangeTest`.

- **Choosing a file with a hostile name ran a script in the page.** The upload previews (new request, request attachments,
  asset form) put the file's name into `innerHTML` as it was, and `<img src=x onerror=…>.jpg` is a legal file name on macOS
  and Linux. It needed the person to pick such a file from their own disk, so the risk was small, but the name now goes in
  as text (`textContent`). `FileNamesAreTextTest` scans the views and scripts so a preview built the old way fails a test.

- **An API token worked for ever.** `sanctum.expiration` was `null`, so a token that leaked (a lost phone, a script left on a
  shared machine) kept its access until somebody thought to revoke it. Tokens now expire 30 days after they were issued
  (`SANCTUM_TOKEN_EXPIRATION_MINUTES`, `0` = never) and the client signs in again; expired rows are pruned daily
  (`sanctum:prune-expired`, needs the scheduler running — an expired token is refused whether or not it is pruned).
  **Tokens issued more than 30 days ago stop working when this is deployed.** `ApiTokenLifecycleTest`.
- **"Forgot my password" told anyone which e-mail addresses have an account, and a reset left the old way in open.** The
  browser page said "ไม่พบบัญชีที่ใช้อีเมลนี้" for an address without an account (the API answered 400 instead of 200), a
  second request within a minute said "wait" only for an address that has one, and setting a new password answered
  differently for an unknown address than for a wrong token — three ways to list the staff's addresses. All of them now
  answer the same: "หากอีเมลนี้มีบัญชีอยู่ในระบบ จะได้รับลิงก์…(บัญชีที่ไม่มีอีเมลให้ติดต่อผู้ดูแลระบบ)", the mail is sent
  after the answer has gone (so the time it takes says nothing either), and a mail server that is down is reported to us
  instead of shown to whoever asked. Setting a new password — and changing your own — now ends every other way into the
  account: API tokens, "remember me" cookies and, with database sessions, every other browser session (the device you
  change it on stays signed in). A password is reset because someone else may have it; before, their session simply
  carried on. The browser pages and the API shared no code for this and differed in wording and rules; both now go through
  `App\Services\PasswordRecovery` and `ActiveLogins`, and the API speaks Thai like the pages. `PasswordRecoverySecurityTest`
  (mutation-checked: the revoke on reset, the revoke on change and "mail after the answer" each fail a test when removed).
- **One password could be tried against every account from one machine, and the sign-in form and the API had drifted into
  two different checks.** Sign-in stopped a guesser only per account and address (5 wrong tries), so one likely password
  tried once against each citizen id never tripped it; the public forms (`/login`, `/register`, `/forgot-password`,
  `/reset-password`) had no request ceiling at all, and a refused browser saw the bare "429" page. Both sign-ins now go
  through one class, `App\Services\LoginAttempt`, with a second counter: 30 wrong tries in 5 minutes from one address, over
  any accounts, lock that address for the rest of the window — only wrong tries count, so a ward signing in behind one
  address at the start of a shift does not lock itself out, and a right password never clears it. Each form also has a
  per-address ceiling (login 60/min, register 5/min and 30/hour, password recovery 5/min), and a browser that hits one goes
  back to the form with what it typed and a toast that says how long to wait ("ส่งคำขอถี่เกินไป กรุณารอ N วินาที"). The
  API login stopped answering faster for a citizen id nobody has (one hash check either way, so the time no longer says which
  ids exist), stopped refusing a short password with a 422 before looking at the account (`min:6`; the form never did), and
  now sends `Retry-After` with its 429. A password stored with older hash settings is re-hashed when it is used, as
  `Auth::attempt` did. `LoginAttemptTest` (mutation-checked: each of the counters, the dummy hash and "a success does not
  clear the address counter" fails a test when removed).
- **The sign-in page could be put in an invisible frame on another site.** No response carried a framing rule, so a page
  on any other site could load `/login` in a transparent frame and have staff type their password "into" it. Every response
  (web, API, error pages) now carries `X-Frame-Options: SAMEORIGIN` and CSP `frame-ancestors 'self'`, `base-uri 'self'` (an
  injected `<base>` cannot redirect every relative link and form), `X-Content-Type-Options: nosniff`,
  `Referrer-Policy: strict-origin-when-cross-origin` (a reset link has its token in the path) and, in production over
  https only, `Strict-Transport-Security` for 180 days on this host. A header a response already sets is left alone.
  There is no full Content-Security-Policy yet — the pages take scripts from a CDN and carry inline Alpine, so one that
  forbids them would break every screen; that is its own piece of work. `SecurityHeadersTest`.
- **A password-reset e-mail could carry a link to somebody else's site.** The link was built by `route()`, which takes its
  address from the request's `Host` header, so a request that said `Host: evil.test` and named a victim's e-mail address got
  the victim a genuine message from this system whose button led to `evil.test/reset-password/<token>` — the token then
  reset the password on the real site. The link now starts with `APP_URL` whatever the request said, and in production a
  `Host` this app is not known by is refused with a 400 (`TrustProductionHosts`; known = the host of `APP_URL` plus
  `APP_TRUSTED_HOSTS`, comma separated, for an IP address or a second name). Left off in `local`, under test, and while
  `APP_URL` is still `localhost` — that is a setting nobody has filled in, and refusing every real host because of it would
  lock everyone out. Covered by `HostHeaderTest`.
- **`GET /debug/login` signed anyone in as user 410** — no middleware, no password (`Auth::loginUsingId(410)`), in the
  routes since the UI-polish merge. Removed together with `/debug/whoami`; `NoDebugRoutesTest` forbids any "debug"
  route from coming back.
- **A reporter could assign staff to, or wipe the team of, their own request — and back-date it.** In
  `MaintenanceRequestService::updateRequest` the "not a team member" branch read `user_ids` before stripping it and never
  stripped `request_date`, so `PUT /maintenance/requests/{id}` (or the API twin) with `user_ids` / `user_ids: []` /
  `request_date` changed the team and the date every SLA figure starts from. Both are now ignored for non-team users;
  staff behave as before and no screen sent these fields.
- **`GET /api/search/maintenance-requests` leaked every request's number, title and status to any signed-in user** (it
  read the table directly: no visibility rule, and soft-deleted rows included). It now follows the request list: a member
  only finds their own, deleted requests never appear.
- **Private attachments were readable by every signed-in user** (`GET /attachments/{id}` with a guessed id) and ignored
  `expires_at`. A file is now as visible as what it is attached to (request policy / asset policy; orphans: uploader or
  admin) and an expired one answers 410.
- **System management is admin-only.** The sidebar "การจัดการระบบ" pages — maintenance types, notification
  sounds and user admin — now sit behind one `manage-system` gate (admin role). Maintenance types and the
  notification settings used to be open to supervisors and every worker role, and the notification controller
  only turned `member` away (a deny-list of one), so any staff account could add or delete sound files in the
  shared `public/sounds` library. Route middleware, controller middleware, the type policy and the sidebar all use
  the same gate, and the SLA page's "จัดการประเภทงาน" shortcut is hidden for other roles. The SLA dashboard and
  technician rating board keep their existing `maintenance-type-manage` gate (supervisors / workers).
  Note: only admins can now choose their notification sound on the settings page.
- **Stored XSS in the chat button's "My Topics" drawer.** The drawer (on every page of the app) built its rows with
  `innerHTML` from `/chat/my-updates`, which returns thread titles, sender names and message text exactly as typed. Anyone who
  could post in a thread — every role — could run script in the browser of everyone who had taken part in it, on every page
  they opened, as that user. The rows are now built from DOM nodes with `textContent` (`buildItem` in `chat-fab.js`), and the
  test posts `<img onerror>` / `<script>` payloads through the title, sender, message and avatar URL. The chat page itself
  (`chat/index.blade.php`) was not part of this change.
- **Stored XSS through a display name on the live chat page.** A message that arrives while the page is open (Echo or the
  poll) was built with `innerHTML`, with the sender's name interpolated as-is. Users can change their own name on the profile
  page, so anyone could run script in the browser of everyone who had that thread open. Rows are DOM nodes with
  `textContent` now (`buildMessageRow`); message bodies were already set as text, and the messages the server renders were
  always escaped.

## [2.0.0] - 2026-09-10

Framework modernisation plus a full feature-by-feature logic and security audit.
No data migration is required beyond running `php artisan migrate`.

### Upgraded

- Laravel 11 → **13**, PHP requirement raised to **^8.3**.
- Livewire 3 → **4**.
- PHPUnit 12 → **13**.
- Carbon 2 → **3** — `diffIn*()` now returns a signed float; all SLA, rating
  and dashboard call sites were audited for direction and casting.
- `intervention/image` 3 → **4** (avatar pipeline now uses `decodePath()` +
  `encodeUsingFileExtension()`).
- `laravel/scout`, `laravel/tinker`, `spatie/laravel-query-builder`,
  `laravel/sanctum` moved to their current majors.
- Frontend stays on Tailwind CSS **3.4** + daisyUI 5 (a Tailwind 4 migration
  was attempted and reverted — it could not coexist with the CDN Bootstrap
  reset).

### Security

- **Notification sounds:** `destroySound()` built a filesystem path from the
  raw `file_name` request field, allowing directory traversal and deletion of
  files outside `public/sounds`. Input is now `basename()`d, extension-checked
  and confirmed to resolve inside the sounds directory. `updateSound()` no
  longer accepts an arbitrary string.
- **User admin:** the `manage-users` gate allowed every worker role — it is now
  admin-only, so `/admin/users` (full staff list incl. citizen IDs) is no
  longer exposed to IT staff.
- **Technician rating board:** `rating.technicians` and
  `technicians/{user}/rating-summary` had no authorization and leaked every
  technician's scores plus reviewer names and comments to any signed-in user;
  both now sit behind `maintenance-type-manage`.
- **SLA report:** the `signature` field is validated as an inline image data
  URI before it reaches the generated PDF.

### Fixed

- **Assets:** hero-image upload 500'd under MySQL strict mode
  (`attachments.order_column` was unsigned but the hero sentinel is `-1`;
  column is now signed). `POST /api/assets` validated uploads then dropped
  them. `warranty_start` was missing from the edit form. `hero_image_url`
  caused an N+1 on the asset list API. HIS sync could not create an asset
  (`asset_code` never mapped).
- **Rating:** the "pending evaluation" list showed jobs the rating guard then
  rejected (list filter now matches `withinRatingWindow()`). The API rating
  endpoint attributed scores to a nullable column and never auto-closed a
  resolved job — it now mirrors the web path. The eligibility window, the
  technician resolver and the score rules are shared via
  `App\Traits\HandlesMaintenanceRating`.
- **Maintenance requests:** an invalid status transition returned 500 instead
  of 409. Cancelling a job left its assignments `in_progress` instead of
  `cancelled`. `POST /api/repair-requests` returned a 302 redirect instead of
  a JSON 422 on validation failure. Team/technician pick-lists used a
  hard-coded role list instead of `User::teamRoles()`.
- **Stats:** `/api/stats/summary` and the technician summary counted neither
  `acknowledged` (open) nor `rejected` (terminal) requests.
- **SLA:** the distribution chart double-counted every SLA-compliant ticket.
- **Attachments:** `GET /attachments/{attachment}` read `path`/`disk`/`mime`
  from the `Attachment` row (those columns live on `File`), so every private
  download 404'd.
- **Chat:** the web controller predated `chat_thread_reads` — it never
  advanced a read pointer on send and always reported zero unread; the API
  controller never broadcast new messages. Both now share
  `App\Traits\HandlesChatReads`.
- **Repair dashboard:** the KPI cards read "this year / last year" and query
  year-to-date, but the payload keys were named `thisMonth` / `lastMonth`.
- **Auth:** login and registration tests still posted `email`; updated to
  `citizen_id`.

### Removed

- Orphaned, unrouted code: `AssetCategoryController` + its views,
  `AttachmentDownloadController`, the `admin.users.bulk` route, the unused
  `assets/_fields.blade.php` partial, dead state-machine methods on
  `MaintenanceRequest`, and a legacy top-level `UserController` /
  `Store|UpdateUserRequest`.
- Dead post-validation `str_replace` on the asset `price` field.

## [1.0.0]

- Initial internal release: asset register, maintenance request lifecycle,
  technician assignment, SLA tracking, satisfaction rating, live chat.
