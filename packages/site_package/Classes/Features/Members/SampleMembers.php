<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Members;

use Symfony\Component\Yaml\Yaml;

/**
 * The sample members of Resources/Private/Data/Content/members/members.yaml
 * as fe_users rows, without their password.
 */
final class SampleMembers
{
    public const string FILE = '/Resources/Private/Data/Content/members/members.yaml';

    /**
     * @return array<string, array<string, string>> Username => fields
     */
    public static function rows(): array
    {
        $source = Yaml::parseFile(dirname(__DIR__, 3) . self::FILE);
        $rows = [];
        foreach (is_array($source) && is_array($source['members'] ?? null) ? $source['members'] : [] as $member) {
            if (!is_array($member) || !is_string($member['username'] ?? null)) {
                throw new \RuntimeException('Every sample member needs a username.', 1797760001);
            }
            $row = ['title' => '', 'telephone' => ''];
            foreach ($member as $field => $value) {
                $row[(string)$field] = is_scalar($value) ? (string)$value : '';
            }
            $username = $member['username'];
            $row['name'] = trim($row['first_name'] . ' ' . $row['last_name']);
            $row['email'] = $username . '@example.org';
            $row['www'] = 'https://www.example.org/';
            unset($row['username']);
            $rows[$username] = $row;
        }

        return $rows;
    }
}
