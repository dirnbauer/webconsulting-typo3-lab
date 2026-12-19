<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Members;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Frontend\Authentication\FrontendUserAuthentication;

/**
 * The confirmation mail of the public demo, kept in the frontend session of
 * the visitor who registered. Nobody else can ask for it: there is no address
 * for it, and a mail is only kept when its account was created in this session.
 */
final class DemoMailbox
{
    private const string KEY = 'sitepackage_member_demo';

    /**
     * Remembers that this visitor creates the account with this username.
     */
    public function claim(ServerRequestInterface $request, string $username): void
    {
        $this->write($request, ['username' => $username, 'mail' => null]);
    }

    public function owns(ServerRequestInterface $request, string $username): bool
    {
        return $username !== '' && ($this->read($request)['username'] ?? null) === $username;
    }

    /**
     * @param array{to: string, subject: string, lines: list<array{text: string, url: string}>} $mail
     */
    public function keep(ServerRequestInterface $request, string $username, array $mail): void
    {
        if ($this->owns($request, $username)) {
            $this->write($request, ['username' => $username, 'mail' => $mail]);
        }
    }

    /**
     * @return array<mixed>|null
     */
    public function mail(ServerRequestInterface $request): ?array
    {
        $mail = $this->read($request)['mail'] ?? null;

        return is_array($mail) ? $mail : null;
    }

    public function clear(ServerRequestInterface $request): void
    {
        $this->write($request, null);
    }

    /**
     * The lines of a mail. A line that is nothing but a link of femanager's
     * registration on this site can be clicked, everything else is text. A
     * link a visitor typed as a name stays text.
     *
     * @return list<array{text: string, url: string}>
     */
    public static function lines(string $text, string $siteBase): array
    {
        $lines = [];
        foreach (explode("\n", trim($text)) as $line) {
            $line = trim($line);
            $isLink = $siteBase !== '' && str_starts_with($line, $siteBase) && str_contains($line, 'tx_femanager_registration') && !preg_match('/\s/', $line);
            $lines[] = [
                'text' => $isLink ? (string)strtok($line, '?') . '?…' : $line,
                'url' => $isLink ? $line : '',
            ];
        }

        return $lines;
    }

    /**
     * @return array<mixed>
     */
    private function read(ServerRequestInterface $request): array
    {
        $user = $request->getAttribute('frontend.user');
        $data = $user instanceof FrontendUserAuthentication ? $user->getKey('ses', self::KEY) : null;

        return is_array($data) ? $data : [];
    }

    /**
     * @param array<string, mixed>|null $data
     */
    private function write(ServerRequestInterface $request, ?array $data): void
    {
        $user = $request->getAttribute('frontend.user');
        if ($user instanceof FrontendUserAuthentication) {
            $user->setKey('ses', self::KEY, $data);
        }
    }
}
