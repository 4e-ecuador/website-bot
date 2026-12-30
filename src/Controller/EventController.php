<?php

namespace App\Controller;

use App\Entity\Event;
use App\Form\EventType;
use App\Repository\AgentStatRepository;
use App\Repository\EventRepository;
use App\Service\EventHelper;
use DateTime;
use DateTimeInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class EventController extends BaseController
{
    public function __construct(
        private readonly EventRepository $eventRepository,
        private readonly AgentStatRepository $statRepository,
        private readonly EventHelper $eventHelper,
        private readonly EntityManagerInterface $entityManager
    ) {
    }

    #[Route(path: '/event/', name: 'event_index', methods: ['GET'])]
    #[IsGranted('ROLE_AGENT')]
    public function index(): Response
    {
        return $this->render(
            'event/index.html.twig',
            [
                'events' => $this->eventRepository->findAll(),
            ]
        );
    }

    #[Route(path: '/event/new', name: 'event_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function new(
        Request $request
    ): Response {
        $event = new Event();
        $form = $this->createForm(EventType::class, $event);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($event);
            $this->entityManager->flush();

            return $this->redirectToRoute('event_index');
        }

        return $this->render(
            'event/new.html.twig',
            [
                'event' => $event,
                'form' => $form,
            ]
        );
    }

    #[Route(path: '/event/{id}', name: 'event_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted('ROLE_AGENT')]
    public function show(Event $event): Response
    {
        $dateStart = $event->getDateStart();
        $dateEnd = $event->getDateEnd();
        if (!$dateStart instanceof DateTimeInterface || !$dateEnd instanceof DateTimeInterface) {
            throw $this->createNotFoundException('The event has no dates.');
        }

        $entries = $this->statRepository->findByDate(
            $dateStart,
            $dateEnd
        );
        $values = $this->eventHelper->calculateResults($event, $entries);
        $now = new DateTime();
        if ($event->getDateStart() > $now) {
            $status = 'future';
        } elseif ($event->getDateEnd() < $now) {
            $status = 'past';
        } else {
            $status = 'current';
        }

        return $this->render(
            'event/show.html.twig',
            [
                'event' => $event,
                'values' => $values,
                'status' => $status,
            ]
        );
    }

    #[Route(path: '/event/{id}/edit', name: 'event_edit', requirements: ['id' => '\d+'], methods: [
        'GET',
        'POST',
    ])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(
        Request $request,
        Event $event
    ): Response {
        $form = $this->createForm(EventType::class, $event);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();

            return $this->redirectToRoute('event_index');
        }

        return $this->render(
            'event/edit.html.twig',
            [
                'event' => $event,
                'form' => $form,
            ]
        );
    }

    #[Route(path: '/event/{id}', name: 'event_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(
        Request $request,
        Event $event
    ): Response {
        if ($this->isSubmitTokenValid($request)) {
            $this->entityManager->remove($event);
            $this->entityManager->flush();
        }

        return $this->redirectToRoute('event_index');
    }
}
