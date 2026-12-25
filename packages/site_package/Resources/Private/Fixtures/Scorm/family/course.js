'use strict';

const scenarios = [
    {
        title: 'Das Foto vom Schulfest',
        story: 'Auf dem Bild lachen drei Kinder. Deine Tochter will es in ihrer Story teilen. Ein Freund auf dem Foto möchte das nicht. Was schlagt ihr vor?',
        options: ['Nur für enge Freunde posten.', 'Ein anderes Bild wählen und alle darauf vorher fragen.', 'Seinen Namen weglassen und das Foto teilen.'],
        answer: 1,
        why: 'Auch enge Freunde können einen Screenshot machen. Wer auf dem Bild zu sehen ist, soll selbst entscheiden, ob es geteilt wird.',
    },
    {
        title: 'Der neue Kontakt',
        story: 'Ein Mitspieler fragt deinen Sohn im Chat nach seiner Schule und dem Heimweg. Was könnt ihr gemeinsam tun?',
        options: ['Die Fragen offenlassen und gemeinsam prüfen, wer ihn anschreiben darf.', 'Nur die Haltestelle nennen.', 'Die Antwort als private Nachricht schicken.'],
        answer: 0,
        why: 'Auch eine Haltestelle verrät etwas über den Alltag. Sprecht darüber, wann ihr einen Kontakt blockieren oder melden würdet.',
    },
    {
        title: 'Im Klassenchat',
        story: 'Ein peinliches Video einer Mitschülerin macht die Runde. Deine Tochter möchte helfen. Was wäre ein guter erster Schritt?',
        options: ['Das Video in die Elterngruppe schicken.', 'Unter dem Video abstimmen lassen, wer es lustig findet.', 'Das Video nicht weiterleiten und die Mitschülerin privat fragen, was sie braucht.'],
        answer: 2,
        why: 'Jede Weiterleitung vergrößert das Publikum. Bietet Hilfe an und holt bei Bedarf eine Vertrauensperson dazu.',
    },
];

const api = window.parent.API;
const connected = api?.LMSInitialize('') === 'true';
const saved = connected ? api.LMSGetValue('cmi.suspend_data') : '';
const answers = /^[012]{1,3}$/.test(saved) ? Array.from(saved, Number) : [];
const heading = document.querySelector('h1');
const options = document.querySelector('#options');
const feedback = document.querySelector('[role=status]');
const next = document.querySelector('#next');
let step = answers.length;

function save() {
    if (!connected) return;
    api.LMSSetValue('cmi.suspend_data', answers.join(''));
    api.LMSSetValue('cmi.core.lesson_location', String(answers.length));
    if (answers.length === scenarios.length) {
        api.LMSSetValue('cmi.core.score.min', '0');
        api.LMSSetValue('cmi.core.score.max', '100');
        api.LMSSetValue('cmi.core.score.raw', String(Math.round(score() * 100 / scenarios.length)));
        api.LMSSetValue('cmi.core.lesson_status', 'completed');
    } else {
        api.LMSSetValue('cmi.core.lesson_status', 'incomplete');
    }
    api.LMSCommit('');
}

function score() {
    return answers.filter((answer, i) => answer === scenarios[i].answer).length;
}

function render() {
    feedback.textContent = '';
    options.replaceChildren();
    const scene = scenarios[step];
    document.querySelector('#count').textContent = scene ? 'Frage ' + (step + 1) + ' von 3' : 'Abgeschlossen';
    document.querySelector('progress').value = answers.length;
    heading.textContent = scene ? scene.title : score() + ' von 3 richtig';
    document.querySelector('#story').textContent = scene ? scene.story :
        'Welche Regel wollt ihr heute ausprobieren? Zum Beispiel: Wir fragen einander, bevor wir Fotos aus der Familie posten. Das gilt auch für Erwachsene.';
    next.hidden = !!scene;
    next.textContent = !scene ? 'Noch einmal üben' : step === 2 ? 'Zum Ergebnis →' : 'Weiter →';
    scene?.options.forEach((text, i) => {
        const button = document.createElement('button');
        button.textContent = text;
        button.onclick = () => {
            answers.push(i);
            for (const choice of options.children) choice.disabled = true;
            button.setAttribute('aria-pressed', 'true');
            feedback.textContent = (i === scene.answer ? 'Richtig. ' : 'Besser wäre: ' + scene.options[scene.answer] + ' ') + scene.why;
            document.querySelector('progress').value = answers.length;
            next.hidden = false;
            save();
        };
        options.append(button);
    });
}

next.onclick = () => {
    if (step === scenarios.length) {
        answers.length = 0;
        save();
    }
    step = answers.length;
    render();
    heading.focus();
};
render();
if (!answers.length) save();
