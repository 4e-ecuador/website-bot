<?php

namespace App\Controller;

use App\Entity\IngressEvent;
use App\Form\IngressEventType;
use App\Helper\Paginator\PaginatorTrait;
use App\Repository\AgentRepository;
use App\Repository\IngressEventRepository;
use App\Repository\UserRepository;
use App\Service\FcmHelper;
use App\Service\TelegramBotHelper;
use App\Type\CustomMessage\NotifyEventsMessage;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use RuntimeException;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class IngressEventController extends BaseController
{
    use PaginatorTrait;

    public function __construct(
        private readonly IngressEventRepository $ingressEventRepository,
        private readonly TelegramBotHelper $telegramBotHelper,
        private readonly AgentRepository $agentRepository,
        private readonly NotifyEventsMessage $notifyEventsMessage,
        private readonly FcmHelper $fbmHelper,
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager
    ) {
    }

    #[Route(path: '/ingress/event/', name: 'ingress_event_index', methods: [
        'GET',
        'POST',
    ])]
    #[IsGranted('ROLE_ADMIN')]
    public function index(
        Request $request
    ): Response {
        $paginatorOptions = $this->getPaginatorOptions($request);
        $events = $this->ingressEventRepository->getPaginatedList(
            $paginatorOptions
        );
        $paginatorOptions->setMaxPages(
            (int) ceil(\count($events) / $paginatorOptions->getLimit())
        );

        return $this->render(
            'ingress_event/index.html.twig',
            [
                'ingress_events' => $events,
                'paginatorOptions' => $paginatorOptions,
            ]
        );
    }

    #[Route(path: '/ingress/event/new', name: 'ingress_event_new', methods: [
        'GET',
        'POST',
    ])]
    #[IsGranted('ROLE_ADMIN')]
    public function new(
        Request $request
    ): Response {
        $ingressEvent = new IngressEvent();
        $form = $this->createForm(IngressEventType::class, $ingressEvent);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            if ($ingressEvent->getDateEnd() < $ingressEvent->getDateStart()) {
                $ingressEvent->setDateEnd($ingressEvent->getDateStart());
            }

            $this->entityManager->persist($ingressEvent);
            $this->entityManager->flush();

            return $this->redirectToRoute('ingress_event_index');
        }

        return $this->render(
            'ingress_event/new.html.twig',
            [
                'ingress_event' => $ingressEvent,
                'form' => $form,
            ]
        );
    }

    #[Route(path: '/ingress/event/show/{id}', name: 'ingress_event_public_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function publicShow(IngressEvent $ingressEvent): Response
    {
        return $this->render(
            'ingress_event/public_show.html.twig',
            [
                'ingress_event' => $ingressEvent,
            ]
        );
    }

    #[Route(path: '/ingress/event/{id}', name: 'ingress_event_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function show(IngressEvent $ingressEvent): Response
    {
        return $this->render(
            'ingress_event/show.html.twig',
            [
                'ingress_event' => $ingressEvent,
            ]
        );
    }

    #[Route(path: '/ingress/event/{id}/edit', name: 'ingress_event_edit', methods: [
        'GET',
        'POST',
    ])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(
        Request $request,
        IngressEvent $ingressEvent
    ): Response {
        $form = $this->createForm(IngressEventType::class, $ingressEvent);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();

            return $this->redirectToRoute('ingress_event_index');
        }

        return $this->render(
            'ingress_event/edit.html.twig',
            [
                'ingress_event' => $ingressEvent,
                'form' => $form,
            ]
        );
    }

    #[Route(path: '/ingress/event/{id}', name: 'ingress_event_delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(
        Request $request,
        IngressEvent $ingressEvent
    ): Response {
        if ($this->isSubmitTokenValid($request)) {
            $this->entityManager->remove($ingressEvent);
            $this->entityManager->flush();
        }

        return $this->redirectToRoute('ingress_event_index');
    }

    #[Route(path: '/ingress/event/announce', name: 'ingress_event_announce', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function announceTg(Request $request): RedirectResponse
    {
        if (!$this->isSubmitTokenValid($request)) {
            $this->addFlash('danger', 'The page has expired. Reload it and try again.');

            return $this->redirectToRoute('ingress_event_index');
        }

        $message = $this->notifyEventsMessage
            ->setFirstAnnounce(true)
            ->getText();
        if ('' === $message || '0' === $message) {
            $this->addFlash('warning', 'No events to announce ;(');

            return $this->redirectToRoute('ingress_event_index');
        }

        $count = $this->sendAnnouncements($message);

        if (0 !== $count) {
            $this->addFlash(
                'success',
                sprintf('Announcements sent to %d agents!', $count)
            );
        }

        return $this->redirectToRoute('ingress_event_index');
    }

    /**
     * Sends the message to every agent who wants event notifications and returns how many got it.
     */
    private function sendAnnouncements(string $message): int
    {
        $count = 0;

        foreach ($this->agentRepository->findNotifyAgents() as $agent) {
            $telegramId = $agent->getTelegramId();
            if (true !== $agent->getHasNotifyEvents() || null === $telegramId) {
                continue;
            }

            try {
                $this->telegramBotHelper->sendMessage(
                    $telegramId,
                    $message,
                    true
                );

                ++$count;
            } catch (Exception $exception) {
                $this->addFlash(
                    'warning',
                    $exception->getMessage().' - Agent: '
                    .$agent->getNickname()
                );
            }
        }

        return $count;
    }

    #[Route(path: '/ingress/event/announce-fbm', name: 'ingress_event_announce_fbm', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function announceFbm(Request $request): RedirectResponse
    {
        if (!$this->isSubmitTokenValid($request)) {
            $this->addFlash('danger', 'The page has expired. Reload it and try again.');

            return $this->redirectToRoute('ingress_event_index');
        }

        try {
            $message = $this->notifyEventsMessage
                ->setFirstAnnounce(true)
                ->getText();

            if ('' === $message || '0' === $message) {
                throw new RuntimeException('No events to announce ;(');
            }

            $title = 'Nuevos Eventos Ingress!';

            $this->fbmHelper->sendMessage($title, $message);
            $this->addFlash('success', 'Announcement has been sent.');
        } catch (Exception $exception) {
            $this->addFlash('danger', 'Error: '.$exception->getMessage());
        }

        return $this->redirectToRoute('ingress_event_index');
    }

    #[Route(path: '/ingress/event/announce-fbm-token', name: 'ingress_event_announce_fbm_token', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function announceFbmToken(Request $request): RedirectResponse
    {
        if (!$this->isSubmitTokenValid($request)) {
            $this->addFlash('danger', 'The page has expired. Reload it and try again.');

            return $this->redirectToRoute('ingress_event_index');
        }

        try {
            $message = $this->notifyEventsMessage
                ->setFirstAnnounce(true)
                ->getText();

            if ('' === $message || '0' === $message) {
                throw new RuntimeException('No events to announce ;(');
            }

            $users = $this->userRepository->getFireBaseUsers();
            $count = 0;
            $title = 'Nuevos Eventos Ingress!';
            $tokens = [];

            foreach ($users as $user) {
                $token = $user->getFireBaseToken();
                if (null === $token) {
                    continue;
                }

                $tokens[] = $token;
                ++$count;
            }

            if (!$this->fbmHelper->sendMessageWithTokens(
                'URG '.$title,
                $message,
                $tokens
            )
            ) {
                $this->addFlash(
                    'warning',
                    'Message not sent :'
                );
            }

            if (0 !== $count) {
                $this->addFlash(
                    'success',
                    sprintf('Announcements sent to %d agents!', $count)
                );
            } else {
                $this->addFlash('warning', 'No messages sent :(');
            }
        } catch (Exception $exception) {
            $this->addFlash('danger', 'Error: '.$exception->getMessage());
        }

        return $this->redirectToRoute('ingress_event_index');
    }
}
