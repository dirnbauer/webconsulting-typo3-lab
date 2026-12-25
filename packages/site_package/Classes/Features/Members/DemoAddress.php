<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Members;

/**
 * E-mail addresses in the public demo. A visitor may type the address of
 * somebody else, so the demo keeps only addresses that belong to nobody: the
 * domains RFC 2606 and RFC 6761 reserve for examples.
 */
final class DemoAddress
{
    private const string RESERVED = '/^[^\s@]+@(?:[a-z0-9-]+\.)*(?:example\.(?:com|net|org)|example|test|invalid)$/iD';

    public static function isReserved(string $address): bool
    {
        return preg_match(self::RESERVED, trim($address)) === 1;
    }

    /**
     * A reserved address stays, every other one becomes <username>@example.org.
     */
    public static function for(string $address, string $username): string
    {
        if (self::isReserved($address)) {
            return $address;
        }
        $name = trim((string)preg_replace('/[^a-z0-9]+/', '-', strtolower($username)), '-');

        return ($name === '' ? 'member' : substr($name, 0, 60)) . '@example.org';
    }
}
