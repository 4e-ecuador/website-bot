<?php

/**
 * Created by PhpStorm.
 * User: test
 * Date: 25.05.18
 * Time: 15:08.
 */

namespace App\Helper\Paginator;

use Symfony\Component\HttpFoundation\Request;

/**
 * Class PaginatorTrait.
 */
trait PaginatorTrait
{
    /**
     * Get pagination options from request.
     */
    protected function getPaginatorOptions(Request $request): PaginatorOptions
    {
        // The paginator forms are submitted via POST; query values win, as with the old Request::get().
        /** @var array{page?: string, limit?: string, order?: string, orderDir?: string, criteria?: array<string, string>} $options */
        $options = array_replace(
            $request->request->all('paginatorOptions'),
            $request->query->all('paginatorOptions'),
        );

        return new PaginatorOptions()
            ->setPage(
                !\in_array($options['page'] ?? '', ['', '0'], true)
                    ? (int) $options['page'] : 1
            )
            ->setLimit(
                !\in_array($options['limit'] ?? '', ['', '0'], true)
                    ? (int) $options['limit'] : (int) getenv('list_limit')
            )
            ->setOrder(
                !\in_array($options['order'] ?? '', ['', '0'], true)
                    ? $options['order'] : 'id'
            )
            ->setOrderDir(
                !\in_array($options['orderDir'] ?? '', ['', '0'], true)
                    ? $options['orderDir'] : 'ASC'
            )
            ->setCriteria($options['criteria'] ?? []);
    }
}
