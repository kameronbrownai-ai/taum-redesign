# TAUM content pack, 9 December 2026

Everything on taum.org, pulled off the live site and written in formats you can
rebuild from on any platform. Nothing here needs WordPress to open.

Taken while the WordPress site was live and correct, so this is the reference
for "did we lose anything."

## What is here

| File | What it is |
|---|---|
| `pages/` | 22 files, one per page and post. Readable text at the top, original HTML underneath. |
| `events.csv` | 10 events, with day, time, place, sign-up link, and which ones repeat weekly. |
| `partners.csv` | 4 partners with their tier and website. |
| `site-info.csv` | 48 settings: phone, address, hours, meal times, form links, homepage copy, impact numbers. |
| `images.csv` | 67 images with filename, alt text and current URL. |
| `redirects.csv` | 20 old taum.org URLs and where they point now. **Read the warning below.** |
| `content.json` | The same content, machine readable, if a tool can import it. |
| `partner-tiers.json` | Tier assignments, kept separate because they are a taxonomy not a field. |

The full restorable backup is one folder up in `backups/2026-12-09/`: database,
uploads and a WordPress export file. Keep both. This pack is for rebuilding, the
backup is for going back.

## Three things that will bite during the move

**1. The redirects.** `redirects.csv` holds 20 paths from the previous taum.org.
They currently work. The day you point the domain at a new site they stop
working unless the new platform is told about them. Old bookmarks, printed
flyers and Google results all land on those paths. Rebuild them first, not last.

**2. Email, which is not part of the website.** taum.org's MX records point at
Google Workspace, and the SPF and DKIM records sit on the same domain. When the
domain is repointed, change the A record only. Touch anything else and TAUM
stops receiving email, which is a worse outage than any website problem.

**3. The facts that live in one place.** `site-info.csv` is why changing the
Monday meal time currently updates every page at once. Most platforms have no
equivalent. On the new site those 48 values become copies scattered across
pages, and every future change is a hunt. Worth knowing before, not after.

## What is not in here, and cannot be

Lost on any move away from this theme:

- The structured data in `inc/seo.php`: Organization, the FAQ page built by
  reading the FAQ accordion, the weekly meal schedules, `llms.txt`, the AI
  crawler rules.
- Events removing themselves the day after they happen.
- Staff photos appearing on the About page from the filename alone.
- Revisions, the undo history behind every page.
- The in-admin guide written for Abby.

These are behaviours, not content, so there is nothing to export. They have to
be rebuilt, replaced with a manual habit, or done without.

## Checking nothing was missed

Counts here should match the live site:

- 19 pages, 3 posts, 10 events, 4 partners, 67 images, 48 settings, 20 redirects

If the new site has fewer of anything, something was dropped.
