<?php

declare(strict_types=1);

namespace TapTap\Pay;

use Taptap\Common\V1\PageResponse;

/**
 * One chunk of items returned by a List endpoint plus the pagination
 * response. Produced by {@see Pagination::pages()}.
 */
final class Page
{
    /**
     * @param array             $items List of message objects on this page.
     * @param PageResponse|null $page  PageResponse or null when omitted.
     */
    public function __construct(
        public readonly array $items,
        public readonly ?PageResponse $page,
    ) {
    }
}
