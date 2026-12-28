<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Check;

#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class AsCheck
{
    /**
     * @param string $id stable forever, for example "operation.scheduler"
     * @param int $ttl seconds a result stays current
     * @param list<string> $related ids of checks that belong together; drawn as lines on the screen
     */
    public function __construct(
        public string $id,
        public Area $area,
        public int $ttl = 600,
        public array $related = [],
        public bool $adminOnly = true,
    ) {}
}
