# Old taum.org URL inventory and redirect map

Captured 26 October 2026 from the live old site's sitemaps, before cutover.
**This had to happen while the old site was still up.** Once DNS moves and
SiteGround is eventually closed, this list is gone.

Source: `https://taum.org/sitemap.xml` (All in One SEO v5.0.4), six child
sitemaps. 46 URLs. New site compared against `wp-sitemap.xml`, 33 URLs.

## Why this matters

The old site has been at taum.org since 2001 and has nine years of indexed
pages. When the new site takes over the domain, every old URL that does not
exist on the new site returns a 404: Google's results, Abby's old email
signatures, other organizations' links, printed material, bookmarks.

Nineteen of the old URLs have no equivalent path on the new site. Without
redirects they all break on day one.

## Already fine, no work needed

Same path on both sites:

`/` `/about/` `/contact/` `/donate/` `/programs/` `/tech-for-teens/`

## Redirects needed

Confident mappings. These are the ones where the old page and a new page are
plainly the same thing.

| Old URL | Goes to |
|---|---|
| `/about/our-team/` | `/about/` |
| `/the-furniture-program/` | `/furniture/` |
| `/troy-damien-center/` | `/damien-center/` |
| `/galleries/` | `/gallery/` |
| `/mlk-2019-gallery/` | `/gallery/` |
| `/mlk-scholarship/` | `/mlk/` |
| `/mlk-scholarships-and-events/` | `/mlk/` |
| `/rev-dr-martin-luther-king-jr-events-2021/` | `/mlk/` |
| `/campus-ministry-at-russell-sage-college/` | `/chaplaincy/` |
| `/crop-hunger-walk/` | `/events/crop-hunger-walk/` |
| `/events/forty-flames-for-forty-years-2/` | `/events/forty-flames-for-forty-years/` |
| `/feast-5-28-2026/` | `/events/feast-dining-for-a-cause/` |
| `/annual-dinner-payment-options/` | `/donate/` |
| `/calendar/` | `/news/` |
| `/recent-events/` | `/news/` |
| `/blog-2/` | `/news/` |
| `/event/open-house/` | `/news/` |
| `/events/` | `/news/` |

On `/events/`: the new site uses `/events/<slug>/` for individual events but
has no `/events/` archive page in its sitemap. Needs checking on the preview
before the rule is written, because if an archive does render there, it should
not be redirected away.

## Needs a decision, not a guess

Five old pages I will not map without being told what they are. Guessing here
means silently sending a visitor to the wrong page, which is worse than a
clean 404.

| Old URL | Question |
|---|---|
| `/festival-of-music-chocolate/` | Still a thing? If it is an annual event it may deserve a page. |
| `/ten-thousand-villages/` | Still a partnership? Nothing on the new site covers it. |
| `/annual-report-2022/` | Is there a current annual report to point at? |
| `/celebrating-donna/` | Donna appears in David's email as someone still around. Worth keeping? |
| `/annual-meeting-2/` | One-off, or recurring? |

Worth looking at these four pages on the old site while it is still up and
asking Abby. Any that matter should become content on the new site rather than
a redirect.

## Theme demo junk, 17 URLs

The old site was built on a charity WordPress theme and the demo content was
never deleted. These are indexed:

```
/campaigns/green-energy-donation/            /campaign_category/africa/
/campaigns/green-energy-donation-2/          /campaign_category/children/
/campaigns/green-energy-donation-3/          /campaign_category/desert/
/campaigns/help-people-with-water/           /campaign_category/nation/
/campaigns/help-people-with-water-2/         /campaign_category/water/
/campaigns/help-people-with-water-3/
/campaigns/help-people-with-water-4/
/campaigns/new-campaign-1/
/campaigns/poor-children-donation/
/campaigns/poor-children-donation-2/
/campaigns/poor-children-donation-3/
/campaigns/poor-children-donation-4/
```

None of it is TAUM's. "Poor children donation" and "Help people with water"
are a theme author's placeholders that have been sitting on a Troy nonprofit's
domain for nine years.

Two wildcard rules send the lot to the homepage:

```
/campaigns/*         -> /
/campaign_category/* -> /
```

A 301 to the homepage is the right call rather than a 410. It costs nothing
and anyone who lands there gets somewhere useful.

Quietly, this is also a small SEO win: the new site stops being associated
with a dozen pages of irrelevant boilerplate.

## How to implement

Recommended: a new `inc/redirects.php` in the theme, a flat map array hooked
on `template_redirect`, issuing 301s.

Fits the existing architecture. The redirects are behaviour, so they belong in
the theme with the rest of it, version controlled, reviewable, and deployed by
the same script. Unlike a redirect plugin there is nothing for Abby to
accidentally change, and unlike `.htaccess` it is in the repo.

It is also **testable before cutover**: every rule can be verified against the
preview URL today, so none of it is discovered on launch day.

## Order of work

Redirects go live **before or with** the DNS change, not after. The moment
taum.org points at the new server, old URLs are being requested. Build and
deploy this first, then flip DNS into a site that is already ready for the
traffic.
