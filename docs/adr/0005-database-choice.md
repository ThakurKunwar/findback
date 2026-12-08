# ADR 0005: Database

Status: DECIDED, MySQL

Reasons: team familiarity and simple, cheap hosting. Matching v1 runs in a
queued job behind the `MatchScorer` interface: SQL narrows candidates by
category, city and date window, then PHP scores a short list. FULLTEXT is used
for search on MySQL/MariaDB/PostgreSQL, with a LIKE fallback elsewhere.

If embeddings or image similarity are ever needed, add a vector/search service
behind the same `MatchScorer` interface instead of changing the database.

CI and local tests run on SQLite for speed. Add a MySQL service to the GitLab
pipeline before relying on the suite for release decisions (FULLTEXT and
locking behave differently).
