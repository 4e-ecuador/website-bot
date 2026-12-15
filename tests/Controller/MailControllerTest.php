<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;

class MailControllerTest extends WebTestCase
{
    private function getAdminUser(): User
    {
        /** @var User $user */
        $user = static::getContainer()
            ->get('doctrine.orm.entity_manager')
            ->getRepository(User::class)
            ->findOneBy(['email' => 'admin@example.com']);

        return $user;
    }

    public function testSendConfirmationMailRequiresAdmin(): void
    {
        $client = static::createClient();
        $user = $this->getAdminUser();
        $client->request(Request::METHOD_POST, '/mailer/send-confirmation-mail/'.$user->getId(), ['_token' => 'csrf-token'], server: ['HTTP_ORIGIN' => 'http://localhost']);
        self::assertResponseRedirects();
    }

    public function testSendConfirmationMailSendsEmail(): void
    {
        $client = static::createClient();
        $user = $this->getAdminUser();
        $client->loginUser($user);
        $client->request(Request::METHOD_POST, '/mailer/send-confirmation-mail/'.$user->getId(), ['_token' => 'csrf-token'], server: ['HTTP_ORIGIN' => 'http://localhost']);
        self::assertResponseIsSuccessful();
    }

    public function testSendConfirmationMailRejectsAMissingCsrfToken(): void
    {
        $client = static::createClient();
        $user = $this->getAdminUser();
        $client->loginUser($user);
        $client->request(Request::METHOD_POST, '/mailer/send-confirmation-mail/'.$user->getId(), server: ['HTTP_ORIGIN' => 'http://localhost']);
        self::assertResponseStatusCodeSame(403);
        self::assertEmailCount(0);
    }
}
