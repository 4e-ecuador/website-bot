<?php

declare(strict_types=1);

namespace App\Type;

use App\Entity\Agent;
use App\Entity\User;
use App\Repository\IngressEventRepository;
use App\Service\EmojiService;
use App\Service\MedalChecker;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Translation\TranslatorInterface;

abstract class AbstractCustomMessage
{
    public function __construct(
        protected EmojiService $emojiService,
        protected TranslatorInterface $translator,
        protected MedalChecker $medalChecker,
        protected IngressEventRepository $ingressEventRepository,
        #[Autowire(env: 'ANNOUNCE_ADMIN_CC')]
        protected string $announceAdminCc,
        #[Autowire(env: 'PAGE_BASE_URL')]
        protected string $pageBaseUrl,
    ) {
    }

    /**
     * @return array<int, string>
     */
    abstract public function getMessage(): array;

    public function getText(): string
    {
        return implode("\n", $this->getMessage());
    }

    protected function getAgentTelegramName(Agent $agent): string
    {
        $telegramName = $agent->getTelegramName() ?? '';

        return str_replace(
            '_',
            '\\_',
            '' === $telegramName ? $agent->getNickname() : $telegramName
        );
    }

    /**
     * @return array<int, string>
     */
    protected function getAgentUserData(Agent $agent, User $user): array
    {
        return [
            'Agent: '.$agent->getNickname(),
            'ID: '.$agent->getId(),
            '',
            'User: '.$user->getUserAgentName(),
            'ID: '.$user->getId(),
            '',
            'Please verify!',
        ];
    }
}
