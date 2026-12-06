# WP23 — Runbook: the search index after a data push

`Build/Scripts/sync-coolify.sh push` replaces production's database and fileadmin with the lab's. Neither the
push nor the image's start rebuilds the Solr index, and the live image runs no scheduler (no cron in the
container; production's Solr tasks last ran on 2026-09-13/20, `wp23-production-rehearsal.md`). After a push the
live search therefore shows the old index: documents of pages and news the pushed database no longer has, none
of the new ones, with links that lead nowhere.

**Since 2026-12-06 the push does this as its last step** (`push_search_index()` in `sync-coolify.sh`). It can
be skipped with `SKIP_SOLR_REINDEX=1` and fails loudly: the push exits 1 and says "PUSH DONE, SEARCH INDEX NOT"
when anything is missing. The database and fileadmin are replaced by then; only the index is incomplete.

## What it runs

On the production host, in the web container, as `www-data`, with the memory limit the entrypoint gives every
command-line step (`docker/coolify/entrypoint.sh`: `php -d memory_limit=1536M`; the web container has
`mem_limit: 5632m`, Solr `1536m`, `docker-compose.coolify.yml`):

```bash
WEB=$(docker ps --filter label=at.webconsulting.stack=typo3-lab --filter label=com.docker.compose.service=web --format '{{.Names}}')
docker exec -u www-data "$WEB" php -d memory_limit=1536M vendor/bin/typo3 sitepackage:solr:reindex --index --verify --no-interaction
```

`sitepackage:solr:reindex` (the lab's own command; `lab-update` runs it after every reseed):

1. For every site with Solr (`getEnabledIndexQueueConfigurationNames()` not empty): deletes the site's documents
   from each of its cores (`siteHash:<hash>`, every type, also types the site no longer indexes).
2. Queues every enabled indexing configuration again (`QueueInitializationService`: pages, news, skills, …), as
   the backend's "Index Queue" module does.
3. `--index`: works through the site's queue in batches of 50 (`IndexService::indexItems()`, what the
   scheduler's `IndexQueueWorkerTask` does), until nothing is pending or a batch makes no progress.
4. `--verify`: per site, the queue (indexed, failed, pending) against the documents of the site in each of its
   cores (one per language), as a table. Exit 1 when an item failed, items are still pending, or the site's
   cores hold no document although the queue indexed some.

The search is incomplete while it runs: a site's documents are deleted before it is indexed again.

## How long, measured on the lab

On 2026-12-06 against the lab's own Solr (DDEV, the same command with `memory_limit=1536M`, one site per call,
detached in the web container; the machine also ran a database rehearsal at the time):

| Site (root) | Queued and indexed | Failed | Pending | Seconds |
|---|---:|---:|---:|---:|
| 505 desiderio (pages, news, skills) | 221 | 0 | 0 | 1,126 |
| 1290 astryx-typo3 | 42 | 0 | 0 | 84 |
| 15 blog | 50 | 0 | 0 | 80 |
| 740 desiderio-corporate-starter (pages, news, skills) | 77 | 0 | 0 | 46 |
| 69 14lts | 29 | 0 | 0 | 19 |
| 933 mtug-camp-munich-2026 | 7 | 0 | 0 | 18 |
| 390 typo3-blog | 13 | 0 | 0 | 9 |
| 99 camino | 6 | 0 | 0 | 3 |
| 1400 agent-nexus (nothing enabled) | 0 | 0 | 0 | 0 |
| **All, then `--check`** | **445** | **0** | **0** | **1,386 (23 min) + 1** |

A page costs about 5 s (the page indexer renders it through the frontend); site 505's skills and pages carry
most of it. `--check` afterwards: every site "ok", exit 0. Production's numbers depend on what the push carries;
with the lab's content expect the same order, **about 25 minutes**, during which each site's search is empty
until its turn is over. Plan the push for a quiet hour.

## How to verify it

The table that `--verify` prints is the check: every site "ok". To look again later, without changing anything:

```bash
docker exec -u www-data "$WEB" php -d memory_limit=1536M vendor/bin/typo3 sitepackage:solr:reindex --check
```

Exit 0 and "Every Solr site is indexed" means: nothing failed, nothing pending, documents in the site's cores.
Right after indexing a core can show fewer documents than the queue indexed (Solr's soft commit follows within
seconds; seen on the lab: 3 of 6, a minute later 6), so the check fails only on an empty core, not on a lower
count; `--check` a minute later shows the settled numbers.

Tested on 2026-12-06 with a local stand-in for `ssh` (the lab's web container instead of production's): the
push step's success path (real command, exit 0, "Search index rebuilt and verified"), `SKIP_SOLR_REINDEX=1`
(prints the command to run later) and a failing index (prints "PUSH DONE, SEARCH INDEX NOT", exits 1).
Then by hand: the search page of each site with a word from a page that is new in the pushed data.

## When it fails

- **"N item(s) failed"**: the queue's error column says why (Web > Search > Index Queue in the backend, or
  `SELECT item_type, COUNT(*) FROM tx_solr_indexqueue_item WHERE errors <> '' GROUP BY item_type`). Pages fail
  when the page indexer's frontend request fails (basic auth, a page that throws); fix the cause, then run the
  same command again: it starts the site from scratch.
- **"N item(s) pending"**: a batch made no progress, or the run was interrupted (SSH dropped: the push uses
  keepalives, a manual run should use `tmux`). Run it again.
- **"no document in any core"**: the cores were not reachable or not committed; `--check` shows "not readable"
  with the message per core.
- **Skipped on purpose** (`SKIP_SOLR_REINDEX=1`): the push prints the command to run later.
