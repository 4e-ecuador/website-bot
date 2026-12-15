<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

/**
 * @method User|null getUser()
 */
class BaseController extends AbstractController
{
    /**
     * Checks the stateless token, sent as a form field or (by fetch requests) as a header.
     */
    protected function isSubmitTokenValid(Request $request): bool
    {
        return $this->isCsrfTokenValid(
            'submit',
            (string) ($request->headers->get('X-CSRF-Token') ?? $request->request->get('_token'))
        );
    }
}
