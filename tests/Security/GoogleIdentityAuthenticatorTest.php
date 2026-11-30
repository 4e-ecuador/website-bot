<?php

namespace App\Tests\Security;

use App\Repository\UserRepository;
use App\Security\GoogleIdentityAuthenticator;
use App\Service\TelegramAdminMessageHelper;
use App\Service\TelegramBotHelper;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

class GoogleIdentityAuthenticatorTest extends TestCase
{
    private GoogleIdentityAuthenticator $authenticator;

    protected function setUp(): void
    {
        $this->authenticator = new GoogleIdentityAuthenticator(
            $this->createStub(UserRepository::class),
            $this->createStub(EntityManagerInterface::class),
            $this->createStub(UrlGeneratorInterface::class),
            $this->createStub(TelegramBotHelper::class),
            $this->createStub(TelegramAdminMessageHelper::class),
            'test-google-client-id',
        );
    }

    public function testSupportsCorrectPath(): void
    {
        $request = Request::create('/connect/google/verify', Request::METHOD_POST);

        self::assertTrue($this->authenticator->supports($request));
    }

    public function testDoesNotSupportOtherPaths(): void
    {
        $request = Request::create('/login', Request::METHOD_POST);

        self::assertFalse($this->authenticator->supports($request));
    }

    public function testAuthenticateThrowsOnEmptyCredential(): void
    {
        $request = Request::create('/connect/google/verify', Request::METHOD_POST);

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessageIsOrContains('Missing credentials');

        $this->authenticator->authenticate($request);
    }

    public function testAuthenticateThrowsOnInvalidToken(): void
    {
        $request = $this->createVerifyRequest('invalid-token', 'csrf123', 'csrf123');

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessageIsOrContains('Token verification failed');

        $this->authenticator->authenticate($request);
    }

    public function testAuthenticateThrowsWithoutCsrfCookie(): void
    {
        $request = $this->createVerifyRequest('some-token', null, 'csrf123');

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessageIsOrContains('double-submit CSRF token');

        $this->authenticator->authenticate($request);
    }

    public function testAuthenticateThrowsWithoutCsrfField(): void
    {
        $request = $this->createVerifyRequest('some-token', 'csrf123', null);

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessageIsOrContains('double-submit CSRF token');

        $this->authenticator->authenticate($request);
    }

    public function testAuthenticateThrowsOnCsrfMismatch(): void
    {
        $request = $this->createVerifyRequest('some-token', 'csrf123', 'other456');

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessageIsOrContains('double-submit CSRF token');

        $this->authenticator->authenticate($request);
    }

    private function createVerifyRequest(string $credential, ?string $cookieToken, ?string $bodyToken): Request
    {
        $parameters = ['credential' => $credential];
        if (null !== $bodyToken) {
            $parameters['g_csrf_token'] = $bodyToken;
        }

        $cookies = null === $cookieToken ? [] : ['g_csrf_token' => $cookieToken];

        return Request::create('/connect/google/verify', Request::METHOD_POST, $parameters, $cookies);
    }

    public function testOnAuthenticationFailureRedirectsToLogin(): void
    {
        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')
            ->willReturn('/login');

        $authenticator = new GoogleIdentityAuthenticator(
            $this->createStub(UserRepository::class),
            $this->createStub(EntityManagerInterface::class),
            $urlGenerator,
            $this->createStub(TelegramBotHelper::class),
            $this->createStub(TelegramAdminMessageHelper::class),
            'test-google-client-id',
        );

        $request = Request::create('/connect/google/verify', Request::METHOD_POST);
        $request->setSession(new Session(
            new MockArraySessionStorage()
        ));

        $response = $authenticator->onAuthenticationFailure(
            $request,
            new AuthenticationException('Test error')
        );

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/login', $response->getTargetUrl());
    }
}
