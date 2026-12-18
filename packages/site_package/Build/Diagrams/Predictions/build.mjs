import { buildWorkflow } from '../workflow.mjs';

buildWorkflow('review', local => ({
    title: local('From brief to approval in TYPO3', 'Vom Auftrag zur Freigabe in TYPO3', '从任务说明到 TYPO3 审批通过', 'A feladattól a jóváhagyásig a TYPO3-ban'),
    lanes: [
      { id: 'editor', label: local('Editorial team', 'Redaktion', '编辑团队', 'Szerkesztőség') },
      { id: 'draft', label: local('Draft', 'Entwurf', '草稿', 'Vázlat') },
    ],
    mainPath: ['brief', 'write', 'queue', 'review', 'approve'],
    nodes: [
      { id: 'brief', lane: 'editor', col: 0, type: 'external', icon: 'person',
        label: local('Set the task', 'Auftrag', '布置任务', 'Feladat'),
        sublabel: local('Ten page briefs', 'Zehn Briefings', '十份页面说明', 'Tíz oldalleírás') },
      { id: 'write', lane: 'draft', col: 0, type: 'backend', icon: 'clock',
        label: local('Write the draft', 'Text erstellen', '撰写初稿', 'Szövegírás'),
        sublabel: local('Time each model', 'Zeit je Modell', '记录各模型用时', 'Idő modellenként') },
      { id: 'queue', lane: 'draft', col: 1, type: 'frontend', icon: 'waiting',
        label: local('Await review', 'Warten auf Prüfung', '等待审核', 'Várakozás'),
        sublabel: local('Log the delay', 'Wartezeit messen', '记录等待时间', 'Várakozási idő') },
      { id: 'review', lane: 'editor', col: 1, type: 'external', icon: 'decision',
        label: local('Review the page', 'Seite prüfen', '审核页面', 'Ellenőrzés'),
        sublabel: local('Facts and links', 'Fakten und Links', '核实事实与链接', 'Tények és linkek') },
      { id: 'correct', lane: 'draft', col: 2, type: 'frontend', icon: 'active',
        label: local('Revise the draft', 'Überarbeiten', '修改草稿', 'Átdolgozás'),
        sublabel: local('Count corrections', 'Korrekturen zählen', '统计修改次数', 'Javítások száma') },
      { id: 'approve', lane: 'editor', col: 3, type: 'backend', icon: 'success',
        label: local('Approve', 'Freigeben', '批准发布', 'Jóváhagyás'),
        sublabel: local('Compare total time', 'Gesamtzeit vergleichen', '比较总用时', 'Teljes átfutási idő') },
    ],
    edges: [
      { id: 'start', from: 'brief', to: 'write', variant: 'emphasis' },
      { id: 'submit', from: 'write', to: 'queue', variant: 'emphasis' },
      { id: 'pickup', from: 'queue', to: 'review', variant: 'emphasis' },
      { id: 'ready', from: 'review', to: 'approve', label: local('ready', 'fertig', '通过', 'rendben'), variant: 'emphasis' },
      { id: 'changes', from: 'review', to: 'correct', role: 'branch', label: local('errors', 'Fehler', '有误', 'hiba') },
      { id: 'again', from: 'correct', to: 'queue', role: 'return', variant: 'dashed' },
    ],
}));
