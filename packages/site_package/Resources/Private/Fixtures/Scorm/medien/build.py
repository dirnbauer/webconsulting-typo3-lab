"""Build standalone, deterministic SCORM 1.2 packages with no remote assets."""
import json
from pathlib import Path
from xml.sax.saxutils import escape
from zipfile import ZIP_DEFLATED, ZipFile, ZipInfo

root = Path(__file__).resolve().parent
assets = ['index.html', 'course.css', 'course.js', 'sponsor.js', 'sponsor.svg']
for source in sorted(root.glob('*.json')):
    course = json.loads(source.read_text(encoding='utf-8'))
    slug = source.stem
    title = escape(course['title'])
    files = {name: (root / name).read_bytes() for name in assets}
    files['data.js'] = ('const course = ' + json.dumps(dict(course, id=slug), ensure_ascii=False) + ';\n').encode()
    resources = ''.join(f'\n      <file href="{name}"/>' for name in files)
    files['imsmanifest.xml'] = f'''<?xml version="1.0" encoding="UTF-8"?>
<manifest identifier="MEDIEN-{slug}" version="1.0" xmlns="http://www.imsproject.org/xsd/imscp_rootv1p1p2" xmlns:adlcp="http://www.adlnet.org/xsd/adlcp_rootv1p2">
  <metadata><schema>ADL SCORM</schema><schemaversion>1.2</schemaversion></metadata>
  <organizations default="org"><organization identifier="org">
    <title>{title}</title>
    <item identifier="lesson" identifierref="course"><title>{title}</title></item>
  </organization></organizations>
  <resources>
    <resource identifier="course" type="webcontent" adlcp:scormtype="sco" href="index.html">{resources}
    </resource>
  </resources>
</manifest>
'''.encode()
    with ZipFile(root.parent / f'{slug}-v1.zip', 'w') as archive:
        for name, data in files.items():
            archive.writestr(ZipInfo(name), data, compress_type=ZIP_DEFLATED)
