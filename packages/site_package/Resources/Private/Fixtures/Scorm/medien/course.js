'use strict';

const $ = selector => document.querySelector(selector);
const { steps } = course;
document.title = course.title;
document.body.className = course.id;
if (sponsor) {
    $('#sponsor small').textContent = sponsor.label;
    $('#sponsor b').textContent = sponsor.name;
    $('#sponsor').hidden = false;
}

// The lab has a same-origin SCORM 1.2 API. Keep the package usable offline, too.
function connect() {
    try {
        let host = window;
        while (!host.API && host !== host.parent) host = host.parent;
        if (host.API?.LMSInitialize('') === 'true') return host.API;
    } catch { /* Standalone preview inside an unrelated site. */ }
    $('#warning').textContent = 'Vorschau ohne Lernplattform. Beim Schließen geht der Fortschritt verloren.';
    $('#warning').hidden = false;
    return null;
}

const api = connect();
const saved = api?.LMSGetValue('cmi.suspend_data') || '';
// A prefix records the last screen, followed by one digit per decision.
const valid = /^[qfr][012]*$/.test(saved) && saved.length <= steps.length + 1;
let answers = valid ? Array.from(saved.slice(1), Number) : [];

function points() {
    return answers.filter((choice, index) => steps[index].answer === choice).length;
}

function save(screen) {
    if (!api) return;
    const complete = screen === 'r';
    const fields = {
        'cmi.suspend_data': screen + answers.join(''),
        'cmi.core.lesson_location': screen + answers.length,
        'cmi.core.exit': complete ? '' : 'suspend',
        'cmi.core.score.min': '0',
        'cmi.core.score.max': '100',
        'cmi.core.score.raw': String(Math.round(points() * 100 / steps.length)),
        'cmi.core.lesson_status': complete ? 'completed' : 'incomplete',
    };
    let ok = true;
    for (const [field, value] of Object.entries(fields)) {
        if (api.LMSSetValue(field, value) !== 'true') ok = false;
    }
    if (api.LMSCommit('') !== 'true' || !ok) {
        $('#warning').textContent = 'Der Lernstand konnte nicht vollständig gespeichert werden. Lassen Sie dieses Fenster geöffnet.';
        $('#warning').hidden = false;
    }
}

function show(screen, focus) {
    for (const section of document.querySelectorAll('main section')) section.hidden = section.id !== screen;
    window.scrollTo(0, 0);
    if (focus) $('#' + screen + ' h1').focus({ preventScroll: true });
}

function exercise(restoringFeedback = false, focus = true) {
    const index = answers.length - Number(restoringFeedback);
    const step = steps[index];
    $('#topic').textContent = step.topic;
    $('#counter').textContent = 'Situation ' + (index + 1) + ' von ' + steps.length;
    $('progress').max = steps.length;
    $('progress').value = answers.length;
    $('#exercise h1').textContent = step.title;
    $('#sender').textContent = step.sender;
    $('#message').textContent = step.message;
    $('#question').textContent = step.question;
    $('#feedback').hidden = true;
    $('#choices').replaceChildren();
    step.options.forEach(([text], i) => {
        const button = document.createElement('button');
        const letter = document.createElement('span');
        letter.textContent = 'ABC'[i];
        button.append(letter, text);
        button.onclick = () => {
            answers.push(i);
            save('f');
            feedback(step, i);
        };
        $('#choices').append(button);
    });
    show('exercise', focus);
    if (restoringFeedback) feedback(step, answers[index]);
}

function feedback(step, choice) {
    for (const button of $('#choices').children) button.disabled = true;
    $('#choices').children[choice].setAttribute('aria-pressed', 'true');
    $('progress').value = answers.length;
    const correct = choice === step.answer;
    $('#feedback strong').textContent = correct ? 'Gute Entscheidung' : 'Besser passt Antwort ' + 'ABC'[step.answer];
    $('#feedback p').textContent = step.options[choice][1];
    $('#next').textContent = answers.length === steps.length ? 'Zur Auswertung →' : 'Nächste Situation →';
    $('#feedback').hidden = false;
    $('#feedback').focus({ preventScroll: true });
    const box = $('#feedback').getBoundingClientRect();
    window.scrollBy(0, Math.max(0, box.bottom + 18 - innerHeight));
}

function finish(focus = true) {
    $('#score').textContent = 'Abgeschlossen · ' + points() + ' von ' + steps.length + ' passenden Entscheidungen';
    $('#result h1').textContent = course.tool;
    $('#action').textContent = course.action;
    $('ol').replaceChildren();
    for (const text of course.takeaway) {
        const item = document.createElement('li');
        item.textContent = text;
        $('ol').append(item);
    }
    $('details').open = false;
    $('#review').replaceChildren();
    steps.forEach((step, index) => {
        const title = document.createElement('h2');
        title.textContent = step.title;
        const chosen = document.createElement('p');
        chosen.textContent = 'Gewählt: ' + step.options[answers[index]][0];
        const advice = document.createElement('p');
        advice.textContent = (answers[index] === step.answer ? 'Richtig. ' : 'Empfehlung: ' + step.options[step.answer][0] + ' ') + step.options[step.answer][1];
        $('#review').append(title, chosen, advice);
    });
    show('result', focus);
}

$('#start').onclick = $('#again').onclick = () => {
    answers = [];
    save('q');
    exercise();
};
$('#next').onclick = () => {
    if (answers.length === steps.length) {
        save('r');
        finish();
    } else {
        save('q');
        exercise();
    }
};
$('#print').onclick = () => window.print();

if (valid && saved.startsWith('f') && answers.length) {
    exercise(true, false);
} else if (answers.length === steps.length) {
    finish(false);
} else if (valid) {
    exercise(false, false);
} else {
    $('#audience').textContent = course.audience;
    $('#intro h1').textContent = course.title;
    $('#introText').textContent = course.intro;
    $('#goal').textContent = course.goal;
    $('#duration').textContent = course.duration + ' · ' + steps.length + ' Situationen';
    show('intro', false);
}
