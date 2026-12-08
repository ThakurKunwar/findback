# ADR 0003: Public ULIDs for anything exposed in URLs or APIs

Status: Proposed

Internal primary keys stay auto-increment integers. Every model reachable from
a URL gets a unique `public_id` (lowercase ULID, `char(26)`) via
`HasPublicId`, and route model binding uses it.

This is not authorization. Every access still goes through a Policy. It only
removes enumeration (`/reports/1`, `/reports/2`) as a free attack.
