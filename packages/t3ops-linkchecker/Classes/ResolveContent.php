<?php
declare(strict_types=1);
namespace Webconsulting\T3opsLinkchecker;

use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

/** Runs only in the original frontend request, after native TypoScript/routing. */
final class ResolveContent
{
    private ContentObjectRenderer $cObj;
    public function __construct(private readonly RequestAuth $auth, private readonly Access $access) {}
    public function setContentObjectRenderer(ContentObjectRenderer $renderer): void { $this->cObj = $renderer; }
    #[\TYPO3\CMS\Core\Attribute\AsAllowedCallable]
    public function render(string $content, array $configuration): string
    {
        $input = [];
        try {
            $request = $this->cObj->getRequest();
            $input = $this->auth->verify($request);
            if (($input['action'] ?? '') !== 'resolve') throw new \RuntimeException('Invalid operation.');
            $this->access->authenticate();
            $record = $this->access->record((string)$input['table'], (int)$input['uid'], (string)$input['field']);
            $pageId = $input['table'] === 'pages' ? (int)$record['uid'] : (int)$record['pid'];
            $language = (int)$request->getAttribute('language')->getLanguageId();
            $routing = $request->getAttribute('routing');
            if ($pageId !== (int)$input['pageId'] || (int)$routing->getPageId() !== $pageId || $language !== (int)$input['language']) throw new \RuntimeException('The request context differs.');
            if (!in_array($input['target'], LinkField::targets((string)$record[$input['field']], $this->access->richText($input['table'], $input['field'], $record)), true)) throw new \RuntimeException('The target changed.');
            $this->cObj->start($record, $input['table']);
            $result = $this->cObj->createLink('', ['parameter' => $input['target'], 'forceAbsoluteUrl' => true]);
            $parameter = \TYPO3\CMS\Core\Utility\GeneralUtility::makeInstance(\TYPO3\CMS\Core\LinkHandling\TypoLinkCodecService::class)->decode((string)($result->getLinkConfiguration()['parameter'] ?? ''));
            $detail = \TYPO3\CMS\Core\Utility\GeneralUtility::makeInstance(\TYPO3\CMS\Core\LinkHandling\LinkService::class)->resolve($parameter['url'] ?? '');
            $detailPageId = ($detail['type'] ?? '') === 'page' && (int)($detail['pageuid'] ?? 0) > 0 ? (int)$detail['pageuid'] : null;
            return json_encode(['status' => 'resolved', 'target' => $input['target'], 'pageId' => $pageId, 'language' => $language, 'url' => $result->getUrl(), 'detailPageId' => $detailPageId], JSON_THROW_ON_ERROR);
        } catch (\TYPO3\CMS\Frontend\Typolink\UnableToLinkException) {
            return json_encode(['status' => 'broken', 'target' => $input['target'] ?? '', 'pageId' => $input['pageId'] ?? null, 'language' => $input['language'] ?? null], JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return json_encode(['status' => 'unavailable'], JSON_THROW_ON_ERROR);
        }
    }
}
