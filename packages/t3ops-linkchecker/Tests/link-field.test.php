<?php
declare(strict_types=1);
require dirname(__DIR__) . '/Classes/LinkField.php';
use Webconsulting\T3opsLinkchecker\LinkField;
function expect($actual, $expected, string $name): void {
    if ($actual !== $expected) throw new RuntimeException($name . ': ' . var_export($actual, true));
}
$before = 'https://old.example/a?x=1&y=2';
$after = 'https://new.example/b?x=3&y=4';
$html = '<p>Keep https://old.example/a?x=1&amp;y=2 <a data-href="untouched" title="2 > 1" href="https://old.example/a?x=1&amp;y=2" class="button"><strong>Read more</strong></a></p>';
$repaired = LinkField::replace($html, true, $before, $after);
expect($repaired['value'], str_replace('href="https://old.example/a?x=1&amp;y=2"', 'href="https://new.example/b?x=3&amp;y=4"', $html), 'Only destination bytes change');
expect($repaired['occurrences'], 1, 'Count changes');
expect(LinkField::targets('<a data-href="https://ignored.example">Text</a>', true), [], 'Do not match data-href');
expect(LinkField::targets('<a title="href=\'https://ignored.example\'" href="https://valid.example">Text</a>', true), ['https://valid.example'], 'Quoted attribute text is not a link');
expect(LinkField::targets('<!-- <a href="https://comment.example"> --><script>"<a href=\'https://script.example\'>"</script><textarea><a href="https://textarea.example"></textarea>', true), [], 'Ignore comments and raw text');
expect(LinkField::targets('<a href="one" href="two">ambiguous</a><a href="broken>unfinished', true), [], 'Fail closed on duplicate or unfinished attributes');
expect(LinkField::targets('<a HREF=mailto:one@example.com>one</a><a href=\'t3://record?identifier=news&amp;uid=42\'>news</a>', true), ['mailto:one@example.com', 't3://record?identifier=news&uid=42'], 'Link handlers and quoting');
$single = 't3://page?uid=42 _blank button "Title with spaces"';
expect(LinkField::replace($single, false, 't3://page?uid=42', 't3://page?uid=45')['value'], 't3://page?uid=45 _blank button "Title with spaces"', 'Keep typolink parameters');
foreach (['javascript:alert(1)', 'data:text/html,hi', 'https://example.org/" onmouseover="bad', 'https://example.org/ with spaces'] as $unsafe) {
    try { LinkField::replace($html, true, $before, $unsafe); throw new LogicException('Unsafe destination accepted'); }
    catch (RuntimeException) {}
}
expect(LinkField::classify('t3://record?identifier=press&uid=42'), 'record', 'Record classification');
expect(LinkField::classify('t3://folder?storage=1&identifier=x'), 'folder', 'Folder classification');
echo "Link-field replacement checks passed\n";
