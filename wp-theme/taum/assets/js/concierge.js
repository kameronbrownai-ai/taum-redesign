/* TAUM concierge: a lightweight, in-browser help assistant.
   No network calls, no third parties. Everything a visitor types
   stays on their own device. */
(function () {
  /* Facts that change live in TAUM Info and arrive on window.TAUM_FACTS.
     The fallbacks only matter if the inline script failed to load. */
  var F = window.TAUM_FACTS || {};
  var HOURS = F.hours || 'Monday, Wednesday and Thursday, 10 am to 4 pm';
  var PHONE = F.phone || '(518) 274-5920';
  var TEL   = F.tel   || 'tel:+15182745920';
  var ADDR  = F.address || '392 2nd Street, Troy, NY 12180';
  var MONDAY = F.mealMonday || 'Monday evenings at 5:45';
  var THURS  = F.mealThu || 'Thursdays at noon';
  var OFFICE = F.office || 'lmalatesta@taum.org';

  var KB = [
    {
      id: 'food',
      from: 'food',
      /* `from` hands the answer over to the page's intro, which is right for
         the description and wrong for the times: "when is the meal" was coming
         back without one. `append` keeps the facts, and they come from TAUM
         Info, so an edited meal time still only has to be typed once. */
      /* The address goes first. The Thursday time ends in a clause now ("or
         until the food is gone"), and trailing "at 392 Second Street" onto
         that read as though the food ran out at the address. */
      append: "Meals are served at 392 Second Street: <strong>" + MONDAY + "</strong>, and <strong>" + THURS + "</strong>. Groceries go out with the Thursday meal, and the <strong>Free Food Fridge outside our building is open 24 hours a day</strong>. You don't need an ID or a referral.",
      keys: ['food','eat','eating','hungry','hunger','meal','meals','lunch','dinner','breakfast','pantry','grocery','groceries','fridge','refrigerator','feed','starving','free food'],
      answer: "Free food, no questions asked. Community meals are <strong>" + MONDAY + "</strong> and <strong>" + THURS + "</strong> at 392 Second Street. Groceries go out with the Thursday meal. The <strong>Free Food Fridge outside our building is open 24 hours a day</strong>, and we try to keep prepared food in it on other days. You don't need an ID or a referral. If we do not have what you need, Community Compass lists every pantry and meal in Troy.",
      links: [['See the food page','/food/'],['Other services in Troy','/community-compass/'],['Call ' + PHONE, TEL]]
    },
    {
      id: 'furniture-get',
      /* Claims the slug without taking the page's intro: the tuned answer
         about referrals and which number to call is better than the lede. */
      covers: 'furniture',
      keys: ['furniture','bed','beds','bedroom','mattress','dresser','table','chair','chairs','couch','sofa','need furniture','get furniture','sleep on','nothing to sit','caseworker','referral','referred','refer me'],
      answer: "TAUM's Furniture Program gives good, used furniture <strong>free of charge, with free delivery</strong>, to neighbors starting over. Most requests come through a referral, so if you are working with a caseworker at an agency, shelter or congregation, ask them to get in touch. If you are not working with anyone yet, call our main number, <strong>" + PHONE + "</strong>, and we will help you find the next step.",
      links: [['See the furniture page','/furniture/'],['Call ' + PHONE, TEL]]
    },
    {
      id: 'furniture-give',
      /* Multi-word keys score 3 against a single word's 2, which is what stops
         "can I donate a couch" matching the entry about receiving furniture
         on the word couch alone. */
      keys: ['tyara','burnett','donate furniture','give furniture','pick up','pickup','haul','get rid of','drop off furniture',
             'donate a couch','donate couch','donate a sofa','donate sofa','donate a bed','donate bed',
             'donate a dresser','donate dresser','donate a table','donate table','donate a chair',
             'donate my','give away','have furniture','got furniture','old furniture','unwanted furniture',
             'furniture to give','furniture to donate','collect it','come and get',
             'text photos','send photos','send a picture','send pictures','text a picture','text pictures'],
      answer: "Yes, and we come to you. We accept clean, good-condition <strong>beds, dressers, tables, chairs, and living room furniture</strong>. We cannot take sleeper sofas, china cabinets, heavily floral print upholstery, or anything needing repair. Every pickup costs us fuel, insurance and a crew, so we ask for a donation toward it. Call <strong>Tyara Burnett on " + PHONE + " ext. 204</strong>, or text photos of the furniture with your name and the best way to reach you to <strong>(838) 304-3982</strong>, which takes texts only.",
      links: [['Furniture details','/furniture/'],['Call ext. 204','tel:+15182745920,,204'],['Text photos','sms:+18383043982']]
    },
    {
      id: 'volunteer',
      keys: ['volunteer','volunteering','help out','get involved','give time','serve','sign up'],
      answer: "We'd love the help. There's kitchen crew, furniture moving, stocking the Free Food Fridge, gardening, mentoring teens, and event help. Tell us what interests you and we'll be in touch within a week.",
      links: [['Sign up to volunteer','/get-involved/#volunteer'],['Get involved','/get-involved/']]
    },
    {
      id: 'donate',
      keys: ['donate','donation','donating','give money','giving','contribute','support you','gift','tax','deductible','write a check','help with money','send money','fundraise','sponsor'],
      answer: "Thank you. You can give online, by mail (checks to Troy Area United Ministries, 392 2nd Street, Troy, NY 12180), or give furniture and food. TAUM is a 501(c)(3), so gifts are tax-deductible.",
      links: [['Ways to give','/donate/']]
    },
    {
      id: 'teens',
      from: 'tech-for-teens',
      keys: ['teen','teens','youth','summer job','summer program','laptop','coding','computer class','tech for teens','student job','job training'],
      answer: "Tech for Teens is a <strong>free summer program</strong> for Rensselaer County teens. Students earn a paycheck through the county's Summer Youth Employment Program, learn Office, web design, and coding, and every graduate keeps a refurbished laptop. Applications open each spring.",
      links: [['Tech for Teens','/tech-for-teens/'],['Call ext. 202','tel:+15182745920,,202']]
    },
    {
      id: 'scholarship',
      from: 'mlk',
      keys: ['scholarship','college','mlk','king','apply','tuition','financial aid','breakfast','worship'],
      answer: "TAUM has carried Dr. King's work in Rensselaer County since 1997. The <strong>Ronald J. Dukes Memorial MLK Scholarship</strong> supports Rensselaer County students heading to college, and applications open each spring. On MLK weekend there is a worship celebration on the Sunday and a <strong>breakfast at 8:30 am at Franklin Terrace</strong> on the holiday itself. Questions go to Rev. Abby Norton-Levering.",
      links: [['MLK programs','/mlk/']]
    },
    {
      id: 'damien',
      from: 'damien-center',
      keys: ['damien','illness','sick','hiv','aids','cancer','support group','peer support','diagnosis','barbara','healey'],
      answer: "The Damien Center is a hospitality center for neighbors living with serious illness: meals, friendship, peer support, and help finding services. Everyone is welcome at the table. Reach <strong>Barbara Healey at bhealey@taum.org</strong>, or call " + PHONE + " and leave her a message.",
      links: [['Damien Center','/damien-center/']]
    },
    {
      id: 'chaplain',
      from: 'chaplaincy',
      keys: ['chaplain','chaplaincy','sage','campus','spiritual','pray','prayer','counsel','someone to talk','darren','gundrum'],
      answer: "Darren Gundrum is the chaplain at Russell Sage College, and the Spirituality Center is open to every student and every tradition, including none at all. There are office hours, an open discussion table on Tuesdays, Mindfulness Mondays, meditation classes, and de-stress bags when finals come around. Contact <strong>Darren Gundrum at 518-244-4522</strong> or gundrd@sage.edu.",
      links: [['Campus chaplaincy','/chaplaincy/']]
    },
    {
      id: 'building',
      from: 'community-center',
      keys: ['building','room','space','rent','host','meeting','event space','use the building','venue'],
      answer: "Our community room, kitchen, and smaller meeting rooms at 392 Second Street are available to the neighborhood. <strong>Fifty dollars an hour</strong> for businesses and private hire; for nonprofits and community groups we ask for a donation rather than a rate. Tell us roughly how many people and when, and we will say which room fits.",
      links: [['About the space','/community-center/'],['Contact us','/contact/']]
    },
    {
      id: 'hours',
      /* Not a bare 'where': "where can I get help with housing" is not a
         request for our address, and a one-word key was winning it. */
      keys: ['hours','open','close','closed','today','what time','directions','address','location','parking','find you',
             'where are you','where is taum','where you located','how do i get there','get there'],
      answer: "We're at <strong>" + ADDR + "</strong>. Office hours are <strong>" + HOURS + "</strong>. Community meals are " + MONDAY + " and " + THURS + ", and the Free Food Fridge outside never closes.",
      links: [['Contact and directions','/contact/'],['Call ' + PHONE, TEL]]
    },
    {
      id: 'compass',
      keys: ['housing','rent help','evicted','eviction','legal','lawyer','veteran','veterans','english class','english classes','learn english','esl','mental health','addiction','recovery','senior','seniors','medicaid','benefits','other services','somewhere else','who else'],
      answer: "We may not run what you need, but we can point you at who does. Community Compass keeps lists of food pantries, community meals, veteran services, English classes, mental health and addiction support, and senior care across Troy and the Capital Region.",
      links: [['Other services in Troy','/community-compass/'],['Call ' + PHONE, TEL]]
    },
    {
      id: 'religion',
      keys: ['religious','religion','church','faith','christian','have to believe','preach','ministries'],
      answer: "No requirement at all. TAUM was founded by Troy-area congregations in 1986, but our services are for everyone, every faith or none. Nobody will preach at you, and help never comes with strings.",
      links: [['About TAUM','/about/']]
    },
    {
      id: 'contact',
      keys: ['contact','phone','call','email','talk to someone','staff','who do i','speak','lynn','malatesta','abby','norton','levering','front desk'],
      answer: "The front desk can point you to the right person: <strong>" + PHONE + "</strong>, or " + OFFICE + ". Office hours are " + HOURS + ". Each program also has its own contact listed on the programs page.",
      links: [['All programs and contacts','/programs/'],['Contact page','/contact/']]
    }
  ];

  /* ---- The site fills in the rest -------------------------------------
     window.TAUM_KB arrives from PHP carrying the program pages and the FAQ.
     Three things happen with it, in this order:

       1. An entry marked `from` swaps its hand-written answer for the intro
          of that page. The keys stay hand-written, because they describe how
          people ask, which does not change when the page is rewritten.
       2. A program page with no entry at all gets one, so adding a page to
          the site adds it to the concierge.
       3. Every FAQ pair becomes a low-priority entry, consulted only when
          nothing above it matched. The FAQ is the list of things people
          actually ask, so it makes a good long tail.
     If the data did not arrive, every hand-written answer is still there and
     the concierge works exactly as it did before. */
  var KBDATA = window.TAUM_KB || {};
  var PAGES = KBDATA.pages || {};

  function pageAnswer(p, extra) {
    var a = p.intro || '';
    if (extra) a += (a ? ' ' : '') + extra;
    if (p.contact) a += (a ? ' ' : '') + 'Who to ask: ' + p.contact + '.';
    return a;
  }

  KB.forEach(function (e) {
    var p = e.from && PAGES[e.from];
    if (!p || !p.intro) return;
    e.answer = pageAnswer(p, e.append);
    /* Compare by path: the generated link is absolute and the hand-written
       one is relative, so a plain string test leaves two links to the same
       page sitting next to each other. */
    var samePage = function (href) {
      if (href.indexOf('tel:') === 0 || href.indexOf('mailto:') === 0) return false;
      try { return new URL(href, location.origin).pathname.replace(/\/+$/, '')
               === new URL(p.url, location.origin).pathname.replace(/\/+$/, ''); }
      catch (err) { return false; }
    };
    e.links = [[p.cta || ('About ' + p.label), p.url]].concat(
      (e.links || []).filter(function (l) { return !samePage(l[1]); })
    );
  });

  var covered = {};
  KB.forEach(function (e) {
    if (e.from) covered[e.from] = true;
    if (e.covers) covered[e.covers] = true;
  });

  Object.keys(PAGES).forEach(function (slug) {
    if (covered[slug]) return;
    var p = PAGES[slug];
    if (!p.intro) return;
    /* Keys from what the thing is called. Short words are dropped so a
       one-letter fragment cannot match everything. */
    var keys = (p.label + ' ' + slug.replace(/-/g, ' ')).toLowerCase()
      .split(/[^a-z0-9]+/).filter(function (w) { return w.length > 3; });
    keys.push(p.label.toLowerCase());
    KB.push({ id: 'page-' + slug, keys: keys, answer: pageAnswer(p),
              links: [[p.cta || ('About ' + p.label), p.url]] });
  });

  var STOP = (' the a an and or of to for is are was were be been do does did done have has had get gets got give gives' +
    ' i you we us my your our me it its this that these those if not no any some all one two' +
    ' can could will would shall should may might must' +
    ' how what when where who whom whose why which' +
    ' with without from into onto about around over under on in at by as than then there their' +
    ' much many more most other another same such take takes make makes need needs want wants' +
    ' taum please thanks thank').split(' ');

  /* What is coming up, ahead of the FAQ and ahead of the index, because
     "when is the thanksgiving dinner" used to land on the Food page and
     "when is the holiday market" used to land on MLK Programs, matched on the
     word "holiday". An event drops off this list the day after it happens,
     so nothing here can go stale on the page. */
  /* An event may only be found by words that belong to it. Every single word
     already claimed by a hand-written or generated entry is off limits, so
     the Thanksgiving Feast cannot answer "when is the community meal" on the
     word "community", and the CROP Hunger Walk cannot answer a hungry person
     on the word "hunger". What is left is the distinctive part of a title:
     thanksgiving, osgood, holiday, market, flames. */
  var CLAIMED = {};
  KB.forEach(function (e) {
    (e.keys || []).forEach(function (k) {
      if (k.indexOf(' ') === -1) { CLAIMED[stem(k)] = true; }
    });
  });

  var eventEntries = [];
  (KBDATA.events || []).forEach(function (ev, i) {
    var keys = ev.title.toLowerCase().split(/[^a-z0-9]+/).filter(function (w) {
      return w.length > 3 && STOP.indexOf(w) === -1 && !CLAIMED[stem(w)];
    });
    if (!keys.length) {
      return;
    }
    /* The whole title as one key too. Multi-word keys score above single
       words, so "holiday market" beats a stray "holiday" somewhere else. */
    keys.push(ev.title.toLowerCase());

    var when = '<strong>' + ev.when + '</strong>';
    if (ev.time) { when += ', ' + ev.time; }
    if (ev.place) { when += ', at ' + ev.place; }
    var answer = ev.title + ' is on ' + when + '. ' + (ev.text || '');

    var links = [['See all events', '/news/#events']];
    if (ev.url) { links.unshift([ev.label || 'Sign up', ev.url]); }

    eventEntries.push({ id: 'event-' + i, keys: keys, answer: answer, links: links });
  });

  /* In front, so a tie goes to the event. "When is the thanksgiving dinner"
     scores the same on "thanksgiving" here as on "dinner" over in Food, and
     the person asking plainly means the Feast. Safe only because the keys
     above are words nothing else claims. */
  KB = eventEntries.concat(KB);

  /* The FAQ, as a fallback layer. */
  var FAQ = (KBDATA.faq || []).map(function (pair, i) {
    var keys = pair.q.toLowerCase().split(/[^a-z0-9]+/).filter(function (w) {
      return w.length > 3 && STOP.indexOf(w) === -1;
    });
    var a = pair.a.length > 420 ? pair.a.slice(0, 417).replace(/\s+\S*$/, '') + '…' : pair.a;
    return { id: 'faq-' + i, keys: keys, answer: a, links: [['Read the FAQ', '/faq/']] };
  });

  /* Who handles what. Each knowledge entry names a staff contact so the
     concierge can route a visitor to the right person. */
  var STAFF = {
    food:      { who: 'Barbara Healey', role: 'Damien Center Coordinator', ext: '', email: 'bhealey@taum.org', subject: 'Question about food and meals' },
    furniture: { who: 'Tyara Burnett',  role: 'Furniture Program Director', ext: '204', email: OFFICE, subject: 'Donating furniture' },
    furnreq:   { who: 'the front desk', role: 'main number, no extension', ext: '', email: OFFICE, subject: 'Requesting furniture' },
    teens:     { who: 'the Tech for Teens team', role: 'Program office', ext: '202', email: 'nortonlevering@taum.org', subject: 'Question about Tech for Teens' },
    abby:      { who: 'Rev. Abby Norton-Levering', role: 'Executive Director', ext: '202', email: 'nortonlevering@taum.org', subject: 'Question for TAUM' },
    chaplain:  { who: 'Darren Gundrum', role: 'Chaplain, Russell Sage College', phone: '5182444522', phoneLabel: '518-244-4522', email: 'gundrd@sage.edu', subject: 'Question about campus chaplaincy' },
    office:    { who: 'Lynn Malatesta', role: 'Office Administrator', ext: '', email: OFFICE, subject: 'Question for TAUM' }
  };

  var ROUTE = {
    food: 'food', 'furniture-get': 'furnreq', 'furniture-give': 'furniture',
    volunteer: 'office', donate: 'abby', teens: 'teens', scholarship: 'abby',
    compass: 'office',
    damien: 'food', chaplain: 'chaplain', building: 'abby', hours: 'office',
    religion: 'office', contact: 'office'
  };

  /* Matched against the stemmed sentence, so every entry here is written
     stemmed too. "hits me" silently stopped working when stemming arrived,
     because the sentence had become "hit me". A miss here costs far more
     than a false positive, so this list is deliberately generous. */
  var URGENT = ['emergency','suicide','suicidal','kill myself','killing myself','end my life','end it all',
                'want to die','better off dead','hurt myself','harm myself','self harm',
                'abuse','abusive','abusing me','being hit','hit me','hitting me','beat me','beating me',
                'hurt me','hurting me','hurts me','assault','assaulted','raped','rape',
                'danger','dangerous','crisis','overdose','overdosing','911',
                'unsafe','not safe','afraid of him','afraid of her','afraid of my','scared of him','scared of her',
                'domestic violence','threatening me','threatened me','threaten me','stalking me','stalker',
                'scared to go home','afraid to go home','nowhere to sleep','nowhere to go','no where to go',
                'homeless tonight','sleeping in my car','kicked me out','thrown out tonight'];

  var GREET = ['hi','hello','hey','good morning','good afternoon','thanks','thank you','ok','okay'];

  /* Singular and plural should not be different words. This is the same
     rule the PHP side uses when it builds the index, so the two agree. */
  function stem(w) {
    w = w.toLowerCase();
    if (w.length > 4 && w.slice(-3) === 'ies') return w.slice(0, -3) + 'y';
    if (w.length > 4 && w.slice(-2) === 'es' && 'aeiou'.indexOf(w.slice(-3, -2)) === -1) return w.slice(0, -2);
    if (w.length > 3 && w.slice(-1) === 's' && w.slice(-2) !== 'ss') return w.slice(0, -1);
    return w;
  }
  function words(s) {
    return s.toLowerCase().replace(/[^a-z0-9 ]/g, ' ').split(/\s+/).filter(Boolean).map(stem);
  }
  /* Keys are matched against the stemmed sentence, so "english classes"
     finds the key "english class" without anyone writing both. */
  function normalize(s) { return ' ' + words(s).join(' ') + ' '; }

  function score(text, entry) {
    var t = normalize(text), s = 0;
    entry.keys.forEach(function (k) {
      var key = ' ' + words(k).join(' ') + ' ';
      if (t.indexOf(key) !== -1) s += k.indexOf(' ') !== -1 ? 3 : 2;
      else if (t.indexOf(key.trim()) !== -1) s += 1;
    });
    return s;
  }

  function answerFor(text) {
    var t = normalize(text);
    for (var i = 0; i < URGENT.length; i++) {
      if (t.indexOf(URGENT[i]) !== -1) {
        return {
          id: 'urgent',
          /* The old wording called 518-689-4673 "the Samaritans hotline" and
             offered it for domestic violence. Samaritans is a listening and
             suicide-prevention line, not a domestic violence service, so that
             sent people to the wrong place, and the number itself could not be
             verified. These three are national, stable and checkable. A local
             Rensselaer County line should be added once Abby confirms it. */
          answer: "If you're in immediate danger, call <strong>911</strong>. For a crisis or if you're thinking about harming yourself, call or text <strong>988</strong>, the Suicide and Crisis Lifeline, free and open all day and night. For domestic violence, the <strong>National Domestic Violence Hotline</strong> is <strong>1-800-799-7233</strong>, or text START to 88788. TAUM's office is " + PHONE + " during office hours, and we will help however we can.",
          links: [['Call 988', 'tel:988'], ['Domestic violence hotline', 'tel:+18007997233'], ['Call TAUM', TEL]]
        };
      }
    }
    var best = null, bestScore = 0;
    KB.forEach(function (e) { var s = score(text, e); if (s > bestScore) { bestScore = s; best = e; } });
    if (best && bestScore >= 2) return best;

    /* Nothing curated matched. Before the FAQ, ask the index what page these
       words belong to. This is what lets a page be found by what it says
       rather than only by a keyword somebody remembered to write. */
    var INDEX = KBDATA.index || {};
    var tally = {};
    words(text).forEach(function (w) {
      var hits = INDEX[w];
      if (!hits) return;
      Object.keys(hits).forEach(function (slug) {
        tally[slug] = (tally[slug] || 0) + hits[slug];
      });
    });
    var topSlug = null, topScore = 0;
    Object.keys(tally).forEach(function (slug) {
      if (tally[slug] > topScore) { topScore = tally[slug]; topSlug = slug; }
    });
    /* Six is about two solid terms, or one that is strongly a page's own.
       Lower than that and it starts answering confidently about nothing. */
    if (topSlug && topScore >= 6 && PAGES[topSlug]) {
      var hit = PAGES[topSlug];
      return { id: 'index-' + topSlug, answer: pageAnswer(hit),
               links: [[hit.cta || ('About ' + hit.label), hit.url]] };
    }

    /* Then the FAQ, which is written from the questions people actually ask. */
    var fBest = null, fScore = 0;
    FAQ.forEach(function (e) { var s = score(text, e); if (s > fScore) { fScore = s; fBest = e; } });
    /* Three, not two: an FAQ entry's keys are all single words worth 2, so a
       threshold of 2 lets one incidental word answer the wrong question. */
    if (fBest && fScore >= 3) return fBest;

    if (GREET.indexOf(t.trim()) !== -1) {
      return { id: 'greet', answer: "Hello. Ask me about food, furniture, volunteering, donating, our programs, or our hours.", links: [] };
    }
    return {
      id: 'contact',
      answer: "I'm not sure about that one, and I'd rather connect you with a person than guess.",
      links: [['See all programs','/programs/']]
    };
  }

  var CHIPS = [
    ['I need food', 'I need food'],
    ['I need furniture', 'I need furniture'],
    ['I want to volunteer', 'I want to volunteer'],
    ['Hours and directions', 'What are your hours and where are you?'],
    ['How do I donate?', 'How do I donate?']
  ];

  var css = ''
    + '.tc-btn{position:fixed;right:18px;bottom:18px;z-index:900;display:flex;align-items:center;gap:9px;'
    + 'background:var(--coral,#F0765C);color:var(--ink,#20264C);border:2px solid var(--ink,#20264C);'
    + 'border-radius:999px;padding:12px 20px;font-family:inherit;font-weight:900;font-size:1rem;cursor:pointer;'
    + 'box-shadow:4px 4px 0 var(--ink,#20264C);transition:transform .15s,box-shadow .15s}'
    + '.tc-btn:hover{transform:translate(-2px,-2px);box-shadow:6px 6px 0 var(--ink,#20264C)}'
    + '.tc-btn svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round}'
    + '.tc-panel{position:fixed;right:18px;bottom:18px;z-index:901;width:370px;max-width:calc(100vw - 24px);'
    + 'max-height:min(620px,calc(100vh - 36px));display:none;flex-direction:column;overflow:hidden;'
    + 'background:var(--cream,#FBF7EC);border:2px solid var(--ink,#20264C);border-radius:16px;box-shadow:6px 6px 0 var(--ink,#20264C)}'
    + '.tc-panel.open{display:flex}'
    + '.tc-head{background:var(--indigo,#2A3060);color:var(--cream,#FBF7EC);padding:14px 16px;display:flex;align-items:center;gap:10px;flex-shrink:0}'
    + '.tc-head b{font-family:Fraunces,Georgia,serif;font-size:1.05rem;font-weight:700}'
    + '.tc-head span{font-size:.78rem;opacity:.85;display:block;font-weight:600}'
    + '.tc-x{margin-left:auto;background:none;border:none;color:var(--cream,#FBF7EC);font-size:1.5rem;line-height:1;cursor:pointer;padding:0 4px}'
    + '.tc-log{padding:16px;overflow-y:auto;flex:1;display:flex;flex-direction:column;gap:12px}'
    + '.tc-msg{max-width:88%;padding:11px 14px;border-radius:14px;font-size:.94rem;line-height:1.55}'
    + '.tc-bot{background:#fff;border:2px solid var(--ink,#20264C);align-self:flex-start;color:var(--ink,#20264C)}'
    + '.tc-me{background:var(--aqua,#7AD4E8);border:2px solid var(--ink,#20264C);align-self:flex-end;color:var(--ink,#20264C);font-weight:700}'
    + '.tc-links{display:flex;flex-wrap:wrap;gap:7px;margin-top:10px}'
    + '.tc-links a{background:var(--coral,#F0765C);color:var(--ink,#20264C);border:2px solid var(--ink,#20264C);'
    + 'border-radius:999px;padding:5px 12px;font-size:.82rem;font-weight:800;text-decoration:none}'
    + '.tc-chips{display:flex;flex-wrap:wrap;gap:7px;padding:0 16px 12px;flex-shrink:0}'
    + '.tc-chips button{background:#fff;border:2px solid var(--ink,#20264C);border-radius:999px;padding:6px 13px;'
    + 'font-family:inherit;font-size:.83rem;font-weight:800;color:var(--ink,#20264C);cursor:pointer}'
    + '.tc-chips button:hover{background:var(--aqua-pale,#DCF2F8)}'
    + '.tc-form{display:flex;gap:8px;padding:12px 16px;border-top:2px solid var(--ink,#20264C);background:#fff;flex-shrink:0}'
    + '.tc-form input{flex:1;min-width:0;padding:10px 14px;border:2px solid var(--ink,#20264C);border-radius:999px;font-family:inherit;font-size:.95rem}'
    + '.tc-form button{background:var(--indigo,#2A3060);color:var(--cream,#FBF7EC);border:2px solid var(--ink,#20264C);'
    + 'border-radius:999px;padding:10px 16px;font-family:inherit;font-weight:900;cursor:pointer}'
    + '.tc-icon{background:#fff !important;color:var(--ink,#20264C) !important;padding:10px 12px !important;display:flex;align-items:center;justify-content:center}'
    + '.tc-icon svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:2.1;stroke-linecap:round;stroke-linejoin:round}'
    + '.tc-icon.on{background:var(--coral,#F0765C) !important}'
    + '.tc-icon.rec{background:var(--coral,#F0765C) !important;animation:tcPulse 1.1s ease-in-out infinite}'
    + '@keyframes tcPulse{0%,100%{transform:scale(1)}50%{transform:scale(1.12)}}'
    + '@media (prefers-reduced-motion: reduce){.tc-icon.rec{animation:none}}'
    + '.tc-voicebar{display:flex;align-items:center;gap:8px;padding:0 16px 10px;font-size:.78rem;color:var(--indigo-soft,#4A5185);flex-shrink:0}'
    + '.tc-note{font-size:.72rem;color:var(--indigo-soft,#4A5185);text-align:center;padding:0 16px 10px;flex-shrink:0}'
    + '@media(max-width:480px){.tc-panel{right:8px;left:8px;bottom:8px;width:auto;max-height:calc(100vh - 16px)}'
    + '.tc-btn{right:12px;bottom:12px;padding:11px 17px;font-size:.94rem}}';

  var style = document.createElement('style');
  style.textContent = css;
  document.head.appendChild(style);

  var btn = document.createElement('button');
  btn.className = 'tc-btn';
  btn.setAttribute('aria-label', 'Open the TAUM help assistant');
  btn.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a8 8 0 1 1-3.2-6.4"/><path d="M8 11h8M8 15h5"/></svg> How can we help?';

  var panel = document.createElement('div');
  panel.className = 'tc-panel';
  panel.setAttribute('role', 'dialog');
  panel.setAttribute('aria-label', 'TAUM help assistant');
  panel.innerHTML =
      '<div class="tc-head"><div><b>TAUM Help Desk</b><span>Quick answers, any time</span></div>'
    + '<button class="tc-x" aria-label="Close">&times;</button></div>'
    + '<div class="tc-log" id="tcLog" aria-live="polite"></div>'
    + '<div class="tc-chips" id="tcChips"></div>'
    + '<form class="tc-form" id="tcForm">'
    + '<button type="button" class="tc-icon" id="tcMic" aria-label="Speak your question" title="Speak your question">'
    + '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg></button>'
    + '<button type="button" class="tc-icon" id="tcSpk" aria-label="Read answers aloud" aria-pressed="false" title="Read answers aloud">'
    + '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9v6h4l5 4V5L8 9H4z"/><path d="M17 8.5a5 5 0 0 1 0 7"/></svg></button>'
    + '<input id="tcInput" type="text" autocomplete="off" '
    + 'placeholder="Ask about food, furniture, hours..." aria-label="Type your question"><button type="submit">Ask</button></form>'
    + '<p class="tc-voicebar" id="tcVoiceBar"></p>'
    + '<p class="tc-note">Answers come from this website. Nothing you type or say leaves your device.</p>';

  document.body.appendChild(btn);
  document.body.appendChild(panel);

  var log = panel.querySelector('#tcLog');
  var chips = panel.querySelector('#tcChips');
  var form = panel.querySelector('#tcForm');
  var input = panel.querySelector('#tcInput');

  function add(html, who, links) {
    var d = document.createElement('div');
    d.className = 'tc-msg ' + (who === 'me' ? 'tc-me' : 'tc-bot');
    d.innerHTML = html;
    if (links && links.length) {
      var wrap = document.createElement('div');
      wrap.className = 'tc-links';
      links.forEach(function (l) {
        var a = document.createElement('a');
        a.href = l[1];
        a.textContent = l[0];
        wrap.appendChild(a);
      });
      d.appendChild(wrap);
    }
    log.appendChild(d);
    log.scrollTop = log.scrollHeight;
    if (who !== 'me' && typeof say === 'function') say(html);
  }

  var lastQuestion = '';

  function mailtoFor(staffKey, question) {
    var s = STAFF[staffKey] || STAFF.office;
    var body = "Hello " + s.who.replace('the ', '') + ",\n\n"
      + (question ? "I asked this on the TAUM website:\n\"" + question + "\"\n\n" : "")
      + "Could you help me with this?\n\nThank you,\n";
    return 'mailto:' + s.email
      + '?subject=' + encodeURIComponent(s.subject + ' (from the website)')
      + '&body=' + encodeURIComponent(body);
  }

  function handoff(staffKey, question) {
    var s = STAFF[staffKey] || STAFF.office;
    var phoneHref = s.phone
      ? 'tel:+1' + s.phone
      : ('tel:+15182745920' + (s.ext ? ',,' + s.ext : ''));
    var phoneText = s.phoneLabel ? s.phoneLabel : ('(518) 274-5920' + (s.ext ? ' ext. ' + s.ext : ''));
    var msg = "Want to talk to a person about this? <strong>" + s.who + "</strong>"
      + (s.role ? ', ' + s.role : '') + " handles this one.";
    var links = [
      ['Call ' + phoneText, phoneHref],
      ['Email ' + s.who.split(' ')[0], mailtoFor(staffKey, question)]
    ];
    add(msg, 'bot', links);
  }

  function ask(text) {
    lastQuestion = text;
    add(text.replace(/</g, '&lt;'), 'me');
    var r = answerFor(text);
    setTimeout(function () {
      add(r.answer, 'bot', r.links);
      var key = ROUTE[r.id];
      if (key) setTimeout(function () { handoff(key, text); }, 400);
    }, 260);
  }

  CHIPS.forEach(function (c) {
    var b = document.createElement('button');
    b.type = 'button';
    b.textContent = c[0];
    b.addEventListener('click', function () { ask(c[1]); });
    chips.appendChild(b);
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var v = input.value.trim();
    if (!v) return;
    input.value = '';
    ask(v);
  });

  /* ---- Voice: speak your question, and hear answers read aloud ----
     Uses the browser's own speech engines. No service, no account,
     and nothing spoken is sent anywhere. */
  var mic = panel.querySelector('#tcMic');
  var spk = panel.querySelector('#tcSpk');
  var voiceBar = panel.querySelector('#tcVoiceBar');
  var SR = window.SpeechRecognition || window.webkitSpeechRecognition;
  var canHear = !!SR;
  var canSpeak = 'speechSynthesis' in window;
  var speakOn = false;
  var rec = null, listening = false;

  function say(html) {
    if (!canSpeak || !speakOn) return;
    var tmp = document.createElement('div');
    tmp.innerHTML = html;
    var text = (tmp.textContent || '').replace(/\s+/g, ' ').trim();
    if (!text) return;
    try {
      window.speechSynthesis.cancel();
      var u = new SpeechSynthesisUtterance(text);
      u.rate = 0.98;
      u.pitch = 1;
      window.speechSynthesis.speak(u);
    } catch (e) { /* speech unavailable; text is still on screen */ }
  }

  if (!canHear) {
    mic.style.display = 'none';
  } else {
    mic.addEventListener('click', function () {
      if (listening) { try { rec.stop(); } catch (e) {} return; }
      try {
        rec = new SR();
        rec.lang = 'en-US';
        rec.interimResults = false;
        rec.maxAlternatives = 1;
        rec.onstart = function () {
          listening = true;
          mic.classList.add('rec');
          voiceBar.textContent = 'Listening. Speak your question.';
        };
        rec.onresult = function (e) {
          var said = e.results[0][0].transcript;
          voiceBar.textContent = '';
          if (said) ask(said);
        };
        rec.onerror = function (e) {
          voiceBar.textContent = e.error === 'not-allowed'
            ? 'Microphone blocked. You can allow it in your browser settings, or type instead.'
            : 'Sorry, I did not catch that. Try again or type your question.';
        };
        rec.onend = function () { listening = false; mic.classList.remove('rec'); };
        rec.start();
      } catch (err) {
        voiceBar.textContent = 'Voice input is not available in this browser. Please type instead.';
      }
    });
  }

  if (!canSpeak) {
    spk.style.display = 'none';
  } else {
    spk.addEventListener('click', function () {
      speakOn = !speakOn;
      spk.classList.toggle('on', speakOn);
      spk.setAttribute('aria-pressed', speakOn ? 'true' : 'false');
      if (speakOn) {
        voiceBar.textContent = 'Reading answers aloud.';
        var last = log.querySelector('.tc-bot:last-of-type');
        if (last) say(last.innerHTML);
      } else {
        voiceBar.textContent = '';
        try { window.speechSynthesis.cancel(); } catch (e) {}
      }
    });
  }

  var started = false;
  function open() {
    panel.classList.add('open');
    btn.style.display = 'none';
    if (!started) {
      started = true;
      add("Hi. I can help you find food, furniture, volunteer info, our hours, and more. What do you need?", 'bot');
    }
    setTimeout(function () { input.focus(); }, 60);
  }
  function close() {
    panel.classList.remove('open');
    btn.style.display = '';
    btn.focus();
    try { if (window.speechSynthesis) window.speechSynthesis.cancel(); } catch (e) {}
    try { if (listening && rec) rec.stop(); } catch (e) {}
  }

  btn.addEventListener('click', open);
  panel.querySelector('.tc-x').addEventListener('click', close);
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && panel.classList.contains('open')) close();
  });
})();
