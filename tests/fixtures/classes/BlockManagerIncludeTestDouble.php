<?php

namespace Winter\Blocks\Tests\Fixtures\Classes;

use Winter\Blocks\Classes\BlockManager;

/**
 * Test double for BlockManager that builds a single config from an include, so
 * that the cache's handling of included files can be tested without the CMS
 * Halcyon layer.
 */
class BlockManagerIncludeTestDouble extends BlockManager
{
    /**
     * @var string Path of the included file
     */
    public static string $include = '';

    protected function buildConfigs(string|array|null $tags = null): array
    {
        return ['including' => $this->resolveIncludes(['include' => static::$include])];
    }
}
