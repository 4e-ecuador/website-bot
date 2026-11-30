<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;

class SecurityControllerTest extends WebTestCase
{
    public function testLoginRendersForAnonymous(): void
    {
        $client = static::createClient();
        $client->request(Request::METHOD_GET, '/login');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.login-card .g_id_signin[data-controller="google-button"]');
    }

    public function testLoginRedirectsForAuthenticatedUser(): void
    {
        $client = static::createClient();

        /** @var User $user */
        $user = static::getContainer()
            ->get('doctrine.orm.entity_manager')
            ->getRepository(User::class)
            ->findOneBy(['email' => 'admin@example.com']);

        $client->loginUser($user);
        $client->request(Request::METHOD_GET, '/login');
        self::assertResponseRedirects();
    }

    public function testLogoutWithGetIsRejected(): void
    {
        $client = static::createClient();
        $client->loginUser($this->getAdminUser());

        $client->request(Request::METHOD_GET, '/logout');
        self::assertResponseStatusCodeSame(405);

        $client->request(Request::METHOD_GET, '/login-attempt/');
        self::assertResponseIsSuccessful();
    }

    public function testLogoutWithoutCsrfTokenKeepsTheUserLoggedIn(): void
    {
        $client = static::createClient();
        $client->loginUser($this->getAdminUser());

        $client->request(Request::METHOD_POST, '/logout');
        self::assertResponseStatusCodeSame(403);

        $client->request(Request::METHOD_GET, '/login-attempt/');
        self::assertResponseIsSuccessful();
    }

    public function testLogoutFormInTheMenuLogsOut(): void
    {
        $client = static::createClient();
        $client->loginUser($this->getAdminUser());

        $crawler = $client->request(Request::METHOD_GET, '/login-attempt/');
        $form = $crawler->filter('form[action$="/logout"]')->form();
        $client->submit($form);
        self::assertResponseRedirects();

        $client->request(Request::METHOD_GET, '/login-attempt/');
        self::assertResponseRedirects();
    }

    private function getAdminUser(): User
    {
        /** @var User $user */
        $user = static::getContainer()
            ->get('doctrine.orm.entity_manager')
            ->getRepository(User::class)
            ->findOneBy(['email' => 'admin@example.com']);

        return $user;
    }
}
