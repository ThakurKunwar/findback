# Business rules

All numbers are editable by an administrator in **Admin → Settings** (defaults in `config/findback.php`).

## Reports
- Published immediately. Phone numbers and email addresses are blocked in public text.
- Links or shouting in capitals are allowed but flagged for a moderator.
- At most 5 reports per hour per person; near-duplicate reports by the same person are blocked.
- Live for 90 days; the owner can renew.

## Matching
- Score out of 100: category 20, place 25 (city 10), time 15, wording 15, colour 10, brand 10, marks 5.
- Different colour families cost 15 points, different brands 20, and both are shown as warnings.
- 40 and above is suggested. 80 and above is a strong match.
- Dismissing a match needs a reason. Dismissing a strong match, or a finder rejecting a claimant whose own lost report strongly matches, sends it to **Admin → Matches** for review.
- Moderator verdicts ("score was wrong" / "score was right") are stored so weights can be tuned.

## Claims
- The finder decides. Claim risk is scored 0 to 100 from answer similarity, account age, claim frequency, earlier rejections, copied answers and links in the message.
- Medium risk shows a caution. High risk makes the finder tick a box before approving.
- Moderators see risk and status, never the private answers.
- 3 rejections in 24 hours pauses a claimant. Handover uses a 6-digit code, 5 wrong tries lock it.

## Accounts
- Moderators handle reports, matches and claims. Only administrators change roles, suspend accounts and edit settings.
- Suspending takes down the person's live reports, withdraws their open claims and signs them out.
