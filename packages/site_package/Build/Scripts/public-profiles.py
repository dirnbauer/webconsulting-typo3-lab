"""Public catalogue enrichment. Requires aiohttp, lxml, protego. No private records or guessed paths."""
import argparse
import asyncio
from collections import defaultdict
from datetime import date
import gzip
import ipaddress
import json
from pathlib import Path
import re
import socket
import time
from urllib.parse import urljoin, urlsplit, urlunsplit

import aiohttp
from lxml import html
from protego import Protego

DATA = Path(__file__).resolve().parents[2] / 'Resources/Private/Data'
BKA = 'https://www.bundeskanzleramt.gv.at/bundeskanzleramt/die-bundesregierung/bundesministerien.html'
UNIS = 'https://www.bmfwf.gv.at/wissenschaft/hochschulsystem/unis/unis-liste.html'
AGENT = 'WebconsultingDirectory'
TODAY = date.today().isoformat()
TOPICS = {
    'appointments': r'termin(?:vereinbarung|vergabe| buchen|buchung)',
    'forms': r'formulare|online-formular',
    'waste': r'abfuhrkalender|müllkalender|abfuhrtermine',
    'enrolment': r'schuleinschreibung|schulanmeldung|einschreib(?:ung|etermin)|aufnahmeverfahren',
    'vacancies': r'stellenausschreibungen|offene stellen|jobbörse|stellenangebote',
    'courses': r'studienangebot|studienwahl|studiengänge|vorlesungsverzeichnis',
    'events': r'veranstaltungskalender|veranstaltungen|terminkalender|schultermine',
    'hours': r'öffnungszeiten|parteienverkehr|amtsstunden|sprechstunden',
    'reports': r'tätigkeitsbericht|jahresbericht|publikationen|transparenzbericht',
    'news': r'aktuelle meldungen|neuigkeiten|aktuelle nachrichten|aktuelles',
}
# Restrict attribution to explicit publisher roles plus institutional names.
ROLE = re.compile(r'^(?:diensteanbieter(?:in)?|medieninhaber(?:in)?|medieneigentümer(?:in)?|herausgeber(?:in)?|betreiber(?:in)?(?: (?:dieser|der) (?:webseite|website|homepage))?|inhaber der website)(?:\s*[,/&+]| und |\s+sowie |\s+und )?.{0,55}?(?:\s*:\s*|$)', re.I)
BODY = re.compile(r'^(?:(?:republik österreich|land \w+)\s*[-–,]?\s*)?(?:gemeinde(?:amt|verband)?|(?:markt|stadt|landes|orts|schul|gemeinde|tourismus|gesundheits|bildungs|sozial|krankenhaus|kultur|schulzentrum|fach|berufs|volks|mittel|grund|haupt|hoch|handels|sonder|musik|bundes|wirtschafts|landwirtschafts|neue mittel|polytechnische )(?:gemeinde|amt|schule|verband|kammer|ministerium|akademie|gymnasium|kanzleramt|anstalt|direktion)|universität|medizinische universität|technische universität|bundesministerium|bundeskanzleramt|magistrat|stadt|amt der|bildungsdirektion|landesregierung|sozialversicherung|österreichische[sr]? |landespolizeidirektion|bezirkshauptmannschaft|klinikum|krankenhaus|schulverein|pädagogische hochschule|öffentliche volksschule|bundeshandelsakademie|bundesrealgymnasium|(?:VS|MS|NMS|BHAK|BRG|HTL|BG|PTS|BORG)\s+)[^\d:;@|]{2,100}$', re.I)
INVALID = re.compile(r'@|https?:|www\.|telefon|fax|privat|bürgermeister|direktor|vertretung|vertreten|verantwortlich|redaktion|betreuung|gestaltung|medieninhaber|herausgeber|funktionen|datenschutz|gemeindeamt:|impressum|inhaltlich|kontakt|offenlegung|\b(?:dr|mag|prof|ing|hr)\.', re.I)


def clean(s):
    return ' '.join(s.split())


def public(url):
    u = urlsplit(url)
    return (u.scheme in ('http', 'https') and u.hostname and '.' in u.hostname
            and u.port in (None, 80, 443) and u.username is None
            and not re.fullmatch(r'[.\d]+', u.hostname) and ':' not in u.hostname)


class PublicDNS(aiohttp.resolver.ThreadedResolver):
    async def resolve(self, host, port=0, family=socket.AF_INET):
        answers = await super().resolve(host, port, family)
        if not all(ipaddress.ip_address(a['host']).is_global for a in answers):
            raise OSError('Non-public address')
        return answers


def organization_label(value):
    # No names of staff, street addresses or contact information.
    value = clean(value).strip(' ,:–')
    if 'Ã' in value or 'Â' in value:
        try:
            value = value.encode('latin1').decode('utf-8')
        except UnicodeError:
            return ''
    value = re.split(r'\b(?:Bgm|Dir|Schulleit\w*|Obmann|Amtsleitung|Ansprechpartner|Kontakt|Name|vertreten|Telefon|Herr|Frau|Mag|Dr|Dipl|Ing|Prof|Direktor\w*|MSc|BEd|Tel)\b',value,flags=re.I)[0].strip(' ,:–')
    if not value.startswith('Bundesministerium'):
        value = value.split(', ')[0]
    if INVALID.search(value) or len(value.split()) < 2:
        return ''
    return value


def publisher(doc):
    main = doc.xpath('//main|//*[@role="main"]') or [doc]
    lines = [clean(s) for s in main[0].xpath('.//text()') if clean(s)]
    for i, line in enumerate(lines):
        match = ROLE.match(line)
        if not match:
            continue
        value = line[match.end():].strip(' :-–') or next((s for s in lines[i+1:i+4] if s != ':'), '')
        value = re.split(r' – | - |\s*\|\s*| \(|\s+vertreten\b', value, maxsplit=1, flags=re.I)[0].strip(' ,.:')
        value = organization_label(value)
        if BODY.fullmatch(value) or (value.startswith('Bundesministerium für ') and not re.search(r'[0-9;@]', value)):
            return value
    # Allow wrapping markup between a label and the institutional name.
    # Require publisher context and a complete institutional line.
    role = re.compile(r'medieninhaber|herausgeber|diensteanbieter|seitenbetreiber|websitebetreiber|inhaber (?:der|dieser) (?:homepage|webseite)|schulerhalter|herausgegeben von|für (?:den )?inhalt verantwortlich',re.I)
    school = re.compile(r'^(?:b?rg |bg |b?hak |htl |pts |[a-zäöüß-]*schule |n?ms |vs |gymnasium |institut |[a-zäöüß-]*schulzentrum |[a-zäöüß-]*universität |[a-zäöüß-]*verband |[a-zäöüß-]*kammer |[a-zäöüß-]*klinik(?:um)? |[a-zäöüß-]*akademie |[a-zäöüß-]*ministerium |[a-zäöüß-]*gemeinde |[a-zäöüß-]*amt |[a-zäöüß-]*stadt |landeshauptstadt |land |stadt |landesregierung )', re.I)
    for i, line in enumerate(lines):
        if len(line)>180 or not role.search(line):
            continue
        candidates = ([line.split(':',1)[1]] if ':' in line else []) + lines[i+1:i+5]
        for text in candidates:
            name = organization_label(text)
            if (school.search(name) or BODY.fullmatch(name)) and len(name) < 110 and not re.search(r'[0-9;@!?:]|\b(?:und|der|das|derzeit|für|nach|gemäß|laut|dieser|bzw|von|oder)$|\b(?:liegt|finden|wird|hat|ist|einer|dieser|diese|gesetz|mediengesetz|Webseite|Homepage|derzeit|ausführlich|Umsetzung)\b',name,re.I):
                return name
    return ''


class Reader:
    def __init__(self, client):
        self.client = client
        self.locks = defaultdict(asyncio.Lock)
        self.rules = {}
        self.last = defaultdict(float)
        self.cache = {}

    async def request(self, url):
        async with self.client.get(url, allow_redirects=False) as response:
            if response.status in (301, 302, 303, 307, 308) and response.headers.get('Location'):
                return urljoin(url, response.headers['Location']), None
            if response.status in (404, 410):
                return '', b''
            if response.status != 200 or 'text/' not in response.content_type:
                raise ValueError('Not public text')
            body = bytearray()
            async for chunk in response.content.iter_chunked(32768):
                body.extend(chunk)
                if len(body) >= 1_000_000:
                    break
            return '', bytes(body)

    async def get(self, url):
        for _ in range(6):
            if not public(url):
                return None, ''
            origin = urlunsplit((*urlsplit(url)[:2], '', '', ''))
            host = urlsplit(url).hostname
            async with self.locks[host]:
                if origin not in self.rules:
                    redirect, raw = await self.request(origin + '/robots.txt')
                    if redirect:
                        if urlsplit(redirect).path == '/robots.txt' and public(redirect):
                            if urlsplit(redirect).hostname in (host, 'www.' + host, host.removeprefix('www.')):
                                origin2 = urlunsplit((*urlsplit(redirect)[:2], '', '', ''))
                                if origin2 != origin:
                                    url = origin2 + url[len(origin):]
                                    continue
                        return None, ''
                    self.rules[origin] = Protego.parse(raw.decode('utf-8', 'replace'))
                    self.last[host] = time.monotonic()
                rules = self.rules[origin]
                if not rules.can_fetch(url, AGENT):
                    return None, ''
                delay = max(0.7, rules.crawl_delay(AGENT) or 0)
                if delay > 15:
                    return None, ''
                await asyncio.sleep(max(0, self.last[host] + delay - time.monotonic()))
                self.last[host] = time.monotonic()
                redirect, raw = await self.request(url)
            if redirect:
                url = redirect
                continue
            if raw:
                node = html.fromstring(raw, parser=html.HTMLParser(encoding='UTF-8' if b'utf-8' in raw[:5000].lower() else None))
                for hidden in node.xpath('//script|//style|//noscript|//svg|//template'):
                    hidden.drop_tree()
                return node, url
            break
        return None, ''

    async def profile(self, url):
        data = {}
        try:
            root, base = await self.get(url)
            if root is None:
                return data
            topics = ' '.join(clean(t) for t in root.xpath('//a//text()|//h2//text()|//h3//text()'))[:35000]
            data = {'checked': TODAY, 'topics': [k for k, pattern in TOPICS.items() if re.search(pattern, topics, re.I)][:3]}
            for a in root.xpath('//a[@href]'):
                if not re.fullmatch(r'(?:zum )?(?:impressum|imprint|offenlegung|anbieterkennzeichnung|legal notice)(?:\s*[/&|+–-]\s*.*| und .*)?', clean(a.text_content()), re.I):
                    continue
                link = urljoin(base, a.get('href')).split('#')[0]
                if (not public(link) or not re.sub('^www[.]', '', urlsplit(link).hostname) == re.sub('^www[.]', '', urlsplit(base).hostname)
                        or re.search(r'(?:session|token|sid=)',link,re.I)):
                    continue
                data['imprint'] = link
                if link not in self.cache:
                    imprint, final = await self.get(link)
                    self.cache[link] = publisher(imprint) if imprint is not None and urlsplit(final).hostname == urlsplit(link).hostname else ''
                data['operator'] = self.cache[link]
                break
        except (aiohttp.ClientError, OSError, TimeoutError, ValueError, UnicodeError, html.etree.Error):
            pass
        return data


async def references(reader):
    rows = []
    for source, url in [('bka', BKA), ('bmfwf', UNIS)]:
        root, _ = await reader.get(url)
        if root is None:
            raise RuntimeError(f'Cannot refresh {source}')
        for a in root.xpath('//main//a[starts-with(@href, "http")]'):
            link = a.get('href')
            name = clean(a.text_content())
            region = ''
            if source == 'bka':
                if not name.startswith('www.'):
                    continue
                name = clean(a.getparent().text)
                region = 'Wien'
            else:
                city = next((t for t in ['Wien','Graz','Leoben','Linz','Salzburg','Klagenfurt','Krems','Innsbruck'] if t in name), 'Linz' if 'IT:U' in name else '')
                region = {'Graz':'Steiermark','Leoben':'Steiermark','Klagenfurt':'Kärnten','Krems':'Niederösterreich','Innsbruck':'Tirol','Linz':'Oberösterreich'}.get(city,city)
            if not name or not public(link):
                continue
            rows.append(dict(name=name, canonicalUrl=link, source=source, evidenceUrl=url, bundesland=region,
                             domain=urlsplit(link).hostname.removeprefix('www.'), category='bildung' if source=='bmfwf' else 'bundesverwaltung',
                             relationship='official_homepage',sourceObservedAt=TODAY))
    if len(rows) < 35:
        raise ValueError('Source lists have changed')
    return rows


async def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('cache',type=Path,help='Local resumable JSONL cache for this run')
    parser.add_argument('--imprints',action='store_true',help='Recheck the linked imprint for records with incomplete attribution')
    args=parser.parse_args()
    base=json.load(gzip.open(DATA/'public-sites.json.gz'))
    records=list(base['records'].values())
    gathered = dict(json.loads(line) for line in args.cache.read_text().splitlines()) if args.cache.exists() else {}
    timeout=aiohttp.ClientTimeout(total=9, connect=5)
    async with aiohttp.ClientSession(connector=aiohttp.TCPConnector(resolver=PublicDNS(),limit=32,limit_per_host=1), timeout=timeout, headers={'User-Agent':AGENT+'/1.0 (+https://www.webconsulting.at/tools/austria-websites)'}, cookie_jar=aiohttp.DummyCookieJar()) as client:
        reader=Reader(client)
        extra=await references(reader)
        urls=list(dict.fromkeys(r['canonicalUrl'] for r in extra+records))
        print(len(urls),len(extra),flush=True)
        def save():
            payload=dict(extra=extra,profiles={u:p for u,p in gathered.items() if p and u in known})
            target=DATA/'public-profiles.json.gz'
            tmp=target.with_suffix('.tmp')
            tmp.write_bytes(gzip.compress(json.dumps(payload,ensure_ascii=False,sort_keys=True).encode(),mtime=0))
            tmp.replace(target)
        known=set(urls)
        for data in gathered.values():
            if data.get('operator'):
                data['operator']=organization_label(data['operator'])
        if args.imprints:
            from collections import deque
            queue = deque(sorted({p['imprint'] for p in gathered.values() if p.get('imprint') and (not p.get('operator') or p['operator'].startswith('Bundesministerium'))}))
            async def enrich():
                while queue:
                    link=queue.popleft()
                    try:
                        doc, final=await asyncio.wait_for(reader.get(link), timeout=28)
                        if doc is None or urlsplit(link).hostname != urlsplit(final).hostname:
                            continue
                        value=publisher(doc)
                        if value:
                            reader.cache[link]=value
                    except (aiohttp.ClientError, OSError, TimeoutError, ValueError, UnicodeError, html.etree.Error):
                        continue
            await asyncio.gather(*(enrich() for _ in range(24)))
            for data in gathered.values():
                if data.get('imprint') in reader.cache:
                    data['operator']=reader.cache[data['imprint']]
            with args.cache.open('w') as out:
                for record in gathered.items():
                    print(json.dumps(record,ensure_ascii=False),file=out)
            print('Reviewed',len(reader.cache),flush=True)
        save()
        queue=asyncio.Queue()
        for u in urls:
            if u not in gathered:
                queue.put_nowait(u)
        async def worker():
            while not queue.empty():
                u=queue.get_nowait()
                try:
                    p=await asyncio.wait_for(reader.profile(u), timeout=38)
                except (TimeoutError,ValueError):
                    p={}
                gathered[u]=p
                with args.cache.open('a') as out:
                    print(json.dumps([u,p],ensure_ascii=False),file=out)
                if len(gathered)%500==0:
                    print(len(gathered), sum('imprint' in v for v in gathered.values()),sum(bool(v.get('operator')) for v in gathered.values()),flush=True)
                    save()
        await asyncio.gather(*(worker() for _ in range(32)))
        save()
        print('Finished',len(gathered), flush=True)


if __name__=='__main__':
    asyncio.run(main())
