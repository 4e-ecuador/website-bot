<?php

namespace App\Controller;

use App\Form\AgentAccountType;
use App\Service\MedalChecker;
use App\Service\TelegramBotHelper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\Map\Bridge\Leaflet\LeafletOptions;
use Symfony\UX\Map\Bridge\Leaflet\Option\TileLayer;
use Symfony\UX\Map\Map;
use Symfony\UX\Map\Point;
use UnexpectedValueException;

class AccountController extends BaseController
{
    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly MedalChecker $medalChecker,
        private readonly TelegramBotHelper $telegramBotHelper,
        private readonly EntityManagerInterface $entityManager
    ) {
    }

    #[Route(path: '/account', name: 'app_account', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function account(
        Request $request,
    ): Response {
        $user = $this->getUser();
        if (null === $user) {
            throw new UnexpectedValueException('User not found');
        }

        $agent = $user->getAgent();
        if (null === $agent) {
            throw $this->createAccessDeniedException($this->translator->trans('user.not.verified.2'));
        }

        $agentAccount = $request->request->all('agent_account');
        $customMedals = json_decode(
            (string) $agent->getCustomMedals(),
            true
        );
        if ([] !== $agentAccount) {
            $customMedals = $request->request->all('customMedals');

            $agentAccount['customMedals'] = json_encode(
                $customMedals,
                JSON_THROW_ON_ERROR
            );

            $request->request->set('agent_account', $agentAccount);
        }

        $form = $this->createForm(AgentAccountType::class, $agent);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();
            $this->addFlash(
                'success',
                $this->translator->trans('Your profile has been updated.')
            );

            return $this->redirectToRoute('default');
        }

        $lat = \in_array($agent->getLat(), [null, '', '0'], true) ? -1.262326 : (float) $agent->getLat();
        $lon = \in_array($agent->getLon(), [null, '', '0'], true) ? -79.09357 : (float) $agent->getLon();
        $zoom = (null !== $agent->getLat() && '' !== $agent->getLat()) ? 12 : 5;

        $map = new Map('default')
            ->center(new Point($lat, $lon))
            ->zoom($zoom)
            /*
        ->addMarker(
            new Marker(
                position: new Point($lat, $lon),
                title: 'Lyon',
                infoWindow: new InfoWindow(
                    content: '<p>Thank you <a href="https://github.com/Kocal">@Kocal</a> for this component!</p>',
                )
            )
        )
        */
            ->options(
                new LeafletOptions()
                    ->tileLayer(
                        new TileLayer(
                            url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                            attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
                            options: ['maxZoom' => 19]
                        )
                    )
            );

        return $this->render(
            'account/index.html.twig',
            [
                'agent' => $agent,
                'agentCustomMedals' => $customMedals,
                'form' => $form,
                'telegramConnectLink' => $this->telegramBotHelper->getConnectLink($agent),
                'telegramConnectLink2' => $this->telegramBotHelper->getConnectLink2($agent),
                // The anomaly seasons apart from the anomalies, stored under anomaly
                'customMedals' => $this->medalChecker->getCustomMedalSections(),
                'map' => $map,
            ]
        );
    }

    #[Route(path: '/account/tg-disconnect', name: 'tg_disconnect', methods: ['POST'])]
    #[IsGranted('ROLE_INTRO_AGENT')]
    public function telegramDisconnect(Request $request): RedirectResponse
    {
        if (!$this->isSubmitTokenValid($request)) {
            $this->addFlash('danger', $this->translator->trans('The page has expired. Reload it and try again.'));

            return $this->redirectToRoute('app_account');
        }

        $agent = $this->getUser()?->getAgent();
        if (null === $agent) {
            throw $this->createAccessDeniedException('not allowed');
        }

        $agent->setTelegramId(null);
        $this->entityManager->persist($agent);
        $this->entityManager->flush();

        return $this->redirectToRoute('app_account');
    }

    #[Route(path: '/account/tg-connect', name: 'tg_connect', methods: ['GET'])]
    #[IsGranted('ROLE_INTRO_AGENT')]
    public function telegramConnect(): RedirectResponse
    {
        $agent = $this->getUser()?->getAgent();
        if (null === $agent) {
            throw $this->createAccessDeniedException('not allowed');
        }

        return $this->redirect(
            $this->telegramBotHelper->getConnectLink($agent)
        );
    }
}
