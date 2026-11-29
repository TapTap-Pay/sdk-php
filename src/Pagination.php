<?php

declare(strict_types=1);

namespace TapTap\Pay;

use Taptap\Common\V1\PageResponse;

/**
 * Cursor-based page iteration helpers for List endpoints.
 *
 * The fetch callback receives `$pageToken` (`""` for the first page) and
 * returns an array `[items, page]`:
 *
 *   - items: list<T> for the current page
 *   - page:  \Taptap\Common\V1\PageResponse|null
 *
 * Example:
 *
 *     foreach (Pagination::pages(function (string $pageToken) use ($client, $vendorId) {
 *         $resp = $client->subvendors->listSubvendors(
 *             (new ListSubvendorsRequest())
 *                 ->setVendorId($vendorId)
 *                 ->setPage((new PageRequest())->setPageToken($pageToken)->setPageSize(100)),
 *         );
 *         return [iterator_to_array($resp->getSubvendors()), $resp->getPage()];
 *     }) as $page) {
 *         foreach ($page->items as $subvendor) {
 *             echo $subvendor->getId(), "\n";
 *         }
 *     }
 */
final class Pagination
{
    private function __construct()
    {
    }

    /**
     * Walks every page of a List endpoint, yielding one {@see Page}
     * at a time.
     *
     * @param callable(string): array{0: array, 1: ?PageResponse} $fetch
     * @return \Generator<int, Page>
     */
    public static function pages(callable $fetch): \Generator
    {
        $pageToken = '';
        while (true) {
            [$items, $page] = $fetch($pageToken);
            yield new Page($items, $page);
            if ($page === null) {
                return;
            }
            $nextPageToken = $page->getNextPageToken();
            if ($nextPageToken === '') {
                return;
            }
            $pageToken = $nextPageToken;
        }
    }

    /**
     * Flattens a paged iterator to one item at a time.
     *
     * @param iterable<Page> $pages
     * @return \Generator
     */
    public static function items(iterable $pages): \Generator
    {
        foreach ($pages as $page) {
            foreach ($page->items as $item) {
                yield $item;
            }
        }
    }
}
