<?php

namespace Github\Tests\Api;

use Github\AuthMethod;
use Github\Client;
use Github\Exception\InvalidArgumentException;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Arguments must not be able to change which endpoint a request is sent to.
 */
class RequestPathTest extends TestCase
{
    private const NAME = '../a?b#c';
    private const ENCODED = '..%2Fa%3Fb%23c';

    /**
     * @test
     *
     * @dataProvider provideNameArguments
     */
    public function shouldEncodeNamesInPath(callable $call, string $expectedPath)
    {
        $uri = $this->send($call)->getUri();

        $this->assertSame($expectedPath, $uri->getPath());
        $this->assertStringNotContainsString('b', $uri->getQuery());
        $this->assertSame('', $uri->getFragment());
    }

    public static function provideNameArguments(): iterable
    {
        $n = self::NAME;
        $repo = '/repos/'.self::ENCODED.'/'.self::ENCODED;

        yield 'runners all' => [static function (Client $c) use ($n) { $c->repo()->selfHostedRunners()->all($n, $n); }, $repo.'/actions/runners'];
        yield 'runners show' => [static function (Client $c) use ($n) { $c->repo()->selfHostedRunners()->show($n, $n, 42); }, $repo.'/actions/runners/42'];
        yield 'runners remove' => [static function (Client $c) use ($n) { $c->repo()->selfHostedRunners()->remove($n, $n, 42); }, $repo.'/actions/runners/42'];
        yield 'repo milestones' => [static function (Client $c) use ($n) { $c->repo()->milestones($n, $n); }, $repo.'/milestones'];
        yield 'repo events' => [static function (Client $c) use ($n) { $c->repo()->events($n, $n); }, $repo.'/events'];
        yield 'repo communityProfile' => [static function (Client $c) use ($n) { $c->repo()->communityProfile($n, $n); }, $repo.'/community/profile'];
        yield 'repo codeOfConduct' => [static function (Client $c) use ($n) { $c->repo()->codeOfConduct($n, $n); }, $repo.'/community/code_of_conduct'];
        yield 'repo topics' => [static function (Client $c) use ($n) { $c->repo()->topics($n, $n); }, $repo.'/topics'];
        yield 'repo replaceTopics' => [static function (Client $c) use ($n) { $c->repo()->replaceTopics($n, $n, ['x']); }, $repo.'/topics'];
        yield 'repo transfer' => [static function (Client $c) use ($n) { $c->repo()->transfer($n, $n, 'x'); }, $repo.'/transfer'];
        yield 'repo createFromTemplate' => [static function (Client $c) use ($n) { $c->repo()->createFromTemplate($n, $n, ['name' => 'x']); }, $repo.'/generate'];
        yield 'repo org' => [static function (Client $c) use ($n) { $c->repo()->org($n); }, '/orgs/'.self::ENCODED.'/repos'];
        yield 'repo create' => [static function (Client $c) use ($n) { $c->repo()->create('x', '', '', true, $n); }, '/orgs/'.self::ENCODED.'/repos'];
        yield 'collaborators convert' => [static function (Client $c) use ($n) { $c->organization()->outsideCollaborators()->convert($n, $n); }, '/orgs/'.self::ENCODED.'/outside_collaborators/'.self::ENCODED];
        yield 'collaborators remove' => [static function (Client $c) use ($n) { $c->organization()->outsideCollaborators()->remove($n, $n); }, '/orgs/'.self::ENCODED.'/outside_collaborators/'.self::ENCODED];
        yield 'user suspend' => [static function (Client $c) use ($n) { $c->enterprise()->userAdmin()->suspend($n); }, '/users/'.self::ENCODED.'/suspended'];
        yield 'user unsuspend' => [static function (Client $c) use ($n) { $c->enterprise()->userAdmin()->unsuspend($n); }, '/users/'.self::ENCODED.'/suspended'];
        yield 'apps organization' => [static function (Client $c) use ($n) { $c->apps()->getInstallationForOrganization($n); }, '/orgs/'.self::ENCODED.'/installation'];
        yield 'apps repo' => [static function (Client $c) use ($n) { $c->apps()->getInstallationForRepo($n, $n); }, $repo.'/installation'];
        yield 'apps user' => [static function (Client $c) use ($n) { $c->apps()->getInstallationForUser($n); }, '/users/'.self::ENCODED.'/installation'];
        yield 'current user installation' => [static function (Client $c) use ($n) { $c->currentUser()->repositoriesByInstallation($n); }, '/user/installations/'.self::ENCODED.'/repositories'];
        yield 'organization addSecret' => [static function (Client $c) use ($n) { $c->organization()->secrets()->addSecret('o', $n, 's'); }, '/orgs/o/actions/secrets/s/repositories/'.self::ENCODED];
        yield 'organization removeSecret' => [static function (Client $c) use ($n) { $c->organization()->secrets()->removeSecret('o', $n, 's'); }, '/orgs/o/actions/secrets/s/repositories/'.self::ENCODED];
        yield 'artifacts format' => [static function (Client $c) use ($n) { $c->repo()->artifacts()->download('o', 'r', 1, $n); }, '/repos/o/r/actions/artifacts/1/'.self::ENCODED];
    }

    /**
     * @test
     */
    public function shouldNotDecodeAlreadyEncodedNames()
    {
        $request = $this->send(static function (Client $client) {
            $client->repo()->selfHostedRunners()->remove('acme', '%2e%2e%2fother', 42);
        });

        $this->assertSame('/repos/acme/%252e%252e%252fother/actions/runners/42', $request->getUri()->getPath());
    }

    /**
     * @test
     *
     * @dataProvider provideDotSegments
     */
    public function shouldRejectDotSegments(callable $call)
    {
        $this->expectException(InvalidArgumentException::class);

        $this->send($call);
    }

    public static function provideDotSegments(): iterable
    {
        yield 'GET' => [static function (Client $c) { $c->repo()->show('acme', '..'); }];
        yield 'POST' => [static function (Client $c) { $c->repo()->transfer('acme', '..', 'x'); }];
        yield 'PATCH' => [static function (Client $c) { $c->repo()->update('acme', '..', ['name' => 'x']); }];
        yield 'PUT' => [static function (Client $c) { $c->repo()->replaceTopics('acme', '..', ['x']); }];
        yield 'DELETE' => [static function (Client $c) { $c->repo()->collaborators()->remove('acme', 'app', '..'); }];
        yield 'single dot' => [static function (Client $c) { $c->repo()->show('acme', '.'); }];
        yield 'reference' => [static function (Client $c) { $c->gitData()->references()->remove('acme', 'app', '../../../../victim/prod'); }];
        yield 'numeric id given as string' => [static function (Client $c) { $c->issue()->show('acme', 'app', '../../../victim/prod'); }];
        yield 'encoded dots in numeric id' => [static function (Client $c) { $c->issue()->show('acme', 'app', '%2E%2e'); }];
        yield 'dots before a query string' => [static function (Client $c) { $c->issue()->show('acme', 'app', '..?x'); }];
    }

    /**
     * Contents::exists() turns every exception into false, so check that nothing is sent.
     *
     * @test
     */
    public function shouldNotSendHeadRequestWithDotSegments()
    {
        $httpClient = $this->createMock(ClientInterface::class);
        $httpClient->expects($this->never())->method('sendRequest');

        $this->assertFalse(Client::createWithHttpClient($httpClient)->repo()->contents()->exists('acme', 'app', '..'));
    }

    /**
     * @test
     *
     * @dataProvider provideNamesWithDots
     */
    public function shouldAllowDotsInsideNames(string $name)
    {
        $request = $this->send(static function (Client $client) use ($name) {
            $client->repo()->show('acme', $name);
        });

        $this->assertSame('/repos/acme/'.$name, $request->getUri()->getPath());
    }

    public static function provideNamesWithDots(): iterable
    {
        yield ['.github'];
        yield ['acme.github.io'];
        yield ['...'];
        yield ['a..b'];
    }

    /**
     * @test
     */
    public function shouldAllowDotsInQueryParameters()
    {
        $request = $this->send(static function (Client $client) {
            $client->repo()->commits()->all('acme', 'app', ['path' => '../x/..']);
        });

        $this->assertSame('/repos/acme/app/commits', $request->getUri()->getPath());
    }

    private function send(callable $call): RequestInterface
    {
        $httpClient = new class() implements ClientInterface {
            /** @var RequestInterface|null */
            public $request;

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->request = $request;

                return new Response(200, ['Content-Type' => 'application/json'], '[]');
            }
        };

        $client = Client::createWithHttpClient($httpClient);
        $client->authenticate('token', null, AuthMethod::ACCESS_TOKEN);
        $call($client);

        $this->assertNotNull($httpClient->request);

        return $httpClient->request;
    }
}
