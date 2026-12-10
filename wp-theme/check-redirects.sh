#!/bin/bash
# Verify the old-taum.org redirects in inc/redirects.php.
#
#   ./wp-theme/check-redirects.sh                      # against the preview
#   ./wp-theme/check-redirects.sh https://taum.org     # after cutover
#
# Every rule, plus the two things that would be silent failures: a redirect
# shadowing a real page, and a rule that quietly stopped matching.

BASE="${1:-https://mediumslateblue-dolphin-566869.hostingersite.com}"
pass=0; fail=0

moved () { # old path, expected destination
  code=$(curl -s -o /dev/null -w '%{http_code}' "$BASE$1")
  loc=$(curl -s -o /dev/null -w '%{redirect_url}' "$BASE$1")
  if [ "$code" = "301" ] && [ "${loc%%\?*}" = "$BASE$2" ]; then
    printf '  ok    %-44s -> %s\n' "$1" "$2"; pass=$((pass+1))
  else
    printf '  FAIL  %-44s got %s %s\n' "$1" "$code" "$loc"; fail=$((fail+1))
  fi
}

lives () { # path that must keep serving its own content
  code=$(curl -s -o /dev/null -w '%{http_code}' "$BASE$1")
  if [ "$code" = "200" ]; then
    printf '  ok    %-44s 200\n' "$1"; pass=$((pass+1))
  else
    printf '  FAIL  %-44s got %s, expected 200\n' "$1" "$code"; fail=$((fail+1))
  fi
}

echo "==> Old URLs that must move  ($BASE)"
moved /about/our-team/                           /about/
moved /the-furniture-program/                    /furniture/
moved /troy-damien-center/                       /damien-center/
moved /galleries/                                /gallery/
moved /campus-ministry-at-russell-sage-college/  /chaplaincy/
moved /mlk-scholarship/                          /mlk/
moved /mlk-scholarships-and-events/              /mlk/
moved /rev-dr-martin-luther-king-jr-events-2021/ /mlk/
moved /mlk-2019-gallery/                         /gallery/
moved /crop-hunger-walk/                         /events/crop-hunger-walk/
moved /events/forty-flames-for-forty-years-2/    /events/forty-flames-for-forty-years/
moved /feast-5-28-2026/                          /events/feast-dining-for-a-cause/
moved /annual-dinner-payment-options/            /donate/
moved /calendar/                                 /news/
moved /recent-events/                            /news/
moved /blog-2/                                   /news/

echo "==> Prefix fallbacks"
moved /campaigns/poor-children-donation-3/       /
moved /campaigns/help-people-with-water/         /
moved /campaign_category/desert/                 /
moved /event/open-house/                         /news/
moved /events/                                   /news/

echo "==> Forgiving matching: no trailing slash, wrong case"
moved /the-furniture-program                     /furniture/
moved /MLK-Scholarship/                          /mlk/

echo "==> Real pages a rule must never shadow"
lives /furniture/
lives /gallery/
lives /mlk/
lives /news/
lives /about/
lives /donate/
lives /chaplaincy/
lives /damien-center/
lives /events/crop-hunger-walk/
lives /events/forty-flames-for-forty-years/

echo
echo "pass=$pass fail=$fail"
[ "$fail" -eq 0 ] || exit 1
