<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Service\MailerHelper;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

class MailController extends BaseController
{
    public function __construct(
        private readonly MailerHelper $mailerHelper,
        private readonly TranslatorInterface $translator
    ) {
    }

    #[Route(path: '/mailer/send-confirmation-mail/{id}', name: 'user_send_confirmation_mail', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function sendConfirmationMail(User $user, Request $request): Response
    {
        if (!$this->isSubmitTokenValid($request)) {
            return new Response($this->translator->trans('The page has expired. Reload it and try again.'), Response::HTTP_FORBIDDEN);
        }

        $subject = $this->translator->trans('email.confirmation.subject');
        $response = $this->mailerHelper->sendConfirmationMail($user, $subject);

        return new Response($response);
    }
}
