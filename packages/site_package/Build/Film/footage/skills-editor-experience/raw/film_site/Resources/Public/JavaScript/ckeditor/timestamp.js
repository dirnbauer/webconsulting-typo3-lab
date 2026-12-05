// A CKEditor 5 plugin for TYPO3 14 (typo3-ckeditor5): one toolbar button that inserts the current
// date and time at the cursor. Class-based Plugin, ES module, no jQuery.
import { Plugin } from '@ckeditor/ckeditor5-core';
import { ButtonView } from '@ckeditor/ckeditor5-ui';

export class Timestamp extends Plugin {
    static get pluginName() {
        return 'Timestamp';
    }

    init() {
        const editor = this.editor;
        editor.ui.componentFactory.add('timestamp', (locale) => {
            const button = new ButtonView(locale);
            button.set({ label: 'Timestamp', withText: true, tooltip: 'Insert the current date and time' });
            button.on('execute', () => {
                const now = new Date();
                editor.model.change((writer) => {
                    const pad = (n) => String(n).padStart(2, '0');
                    const local = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}`;
                    editor.model.insertContent(writer.createText(local));
                });
                editor.editing.view.focus();
            });
            return button;
        });
    }
}
