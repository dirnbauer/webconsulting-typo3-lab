import assert from 'node:assert/strict';
import test from 'node:test';
import { COMMAND, LABEL, TEXT, isCommandLine, shownCommand, windowTitles } from '../../packages/site_package/Build/Film/lib/design.mjs';

test('a terminal command is the quiet part: 24 px, smaller than the result', () => {
    assert.equal(COMMAND.px, 24);
    assert.ok(COMMAND.px < TEXT.terminalMinPx);
    assert.equal(isCommandLine('$ ddev exec vendor/bin/typo3 cache:flush'), true);
    assert.equal(isCommandLine(['muted', '$ curl -sk https://example.org/']), true);
    assert.equal(isCommandLine('HTTP 500'), false);
    assert.equal(isCommandLine(['muted', '…']), false);
    assert.equal(isCommandLine({ text: 'ok   BE.lockSSL  true' }), false);
});

test('a command longer than two lines shows its first line and an ellipsis line', () => {
    assert.deepEqual(shownCommand('ls -la', 100), ['ls -la']);
    const two = 'x'.repeat(150);
    assert.deepEqual(shownCommand(two, 100), [two]);
    const three = 'abcdefghij'.repeat(25);
    assert.deepEqual(shownCommand(three, 100), [three.slice(0, 100), '…']);
    // The measured number of lines in the frame wins over the estimate (word wrapping breaks earlier).
    assert.deepEqual(shownCommand('short words '.repeat(15), 100, 3), [('short words '.repeat(15)).slice(0, 100), '…']);
    assert.deepEqual(shownCommand('short', 100, 2), ['short']);
});

test('each picture of a beat shows its own window title once the label has left', () => {
    const at = 10000;
    const parts = [
        { title: 'Claude Code · scratch TYPO3', at, end: at + 3000 },
        { title: 'labels.diff', at: at + 3000, end: at + 6000 },
        { title: '', at: at + 6000, end: at + 8000 },
    ];
    const titles = windowTitles(parts, at);
    assert.deepEqual(titles, [
        { title: 'Claude Code · scratch TYPO3', from: at + LABEL.leavesAfter, to: at + 3000 },
        // A picture without a title of its own keeps the one before it.
        { title: 'labels.diff', from: at + 3000, to: at + 8000 },
    ]);
    // A title that would show for 600 ms or less is left out.
    assert.deepEqual(windowTitles([{ title: 'a', at, end: at + 2700 }, { title: 'b', at: at + 2700, end: at + 5000 }], at),
        [{ title: 'b', from: at + 2700, to: at + 5000 }]);
});
