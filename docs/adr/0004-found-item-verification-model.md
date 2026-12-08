# ADR 0004: Public description vs private verification details

Status: Proposed. Needs business confirmation.

A found-item report has two kinds of information:
- **Public**: category, short description, approximate area, a sanitized photo.
- **Private (verification)**: details only the true owner would know (inner
  contents, serial number, a mark, the exact spot). Kept in a separate table
  and never serialized to claimants or the public.

A claim is verified by comparing the claimant's answers with the private
details. The claimant never sees them.

Photos: stored on a private disk, served through short-lived signed URLs,
re-encoded on upload, with EXIF removed. Phone photos carry GPS coordinates,
which would leak where the item was found or where the finder lives.
