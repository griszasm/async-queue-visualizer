<?php
namespace App\Tests\Functional;

use App\Entity\Task;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ApiControllerTest extends WebTestCase
{
    protected function setUp(): void
    {
        self::bootKernel();
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $schema = new SchemaTool($entityManager);
        $schema->dropSchema($entityManager->getMetadataFactory()->getAllMetadata());
        $schema->createSchema($entityManager->getMetadataFactory()->getAllMetadata());
        self::ensureKernelShutdown();
    }

    public function testRoundAndStateEndpointsAreScopedByRound(): void
    {
        $client = self::createClient();
        $client->jsonRequest('POST', '/api/round');
        self::assertResponseIsSuccessful();
        $firstRound = json_decode($client->getResponse()->getContent(), true)['roundId'];

        $client->jsonRequest('POST', '/api/tasks', ['roundId' => $firstRound, 'taskId' => 'task-1']);
        self::assertResponseIsSuccessful();
        self::assertSame('queued', json_decode($client->getResponse()->getContent(), true)['task']['status']);

        $client->request('GET', '/api/state/'.$firstRound);
        $state = json_decode($client->getResponse()->getContent(), true);
        self::assertCount(1, $state['tasks']);
        self::assertSame('task-1', $state['tasks'][0]['id']);

        $secondRound = 'cdd33a25-7d06-400b-8ca5-048d59ccab12';
        $client->jsonRequest('POST', '/api/tasks', ['roundId' => $secondRound, 'taskId' => 'task-1']);
        self::assertResponseIsSuccessful();
        $client->request('GET', '/api/state/'.$secondRound);
        self::assertCount(1, json_decode($client->getResponse()->getContent(), true)['tasks']);
        self::assertCount(2, static::getContainer()->get('doctrine')->getRepository(Task::class)->findAll());
    }

    public function testInvalidTaskRequestIsRejected(): void
    {
        $client = self::createClient();
        $client->jsonRequest('POST', '/api/tasks', ['roundId' => 'invalid', 'taskId' => 'task-1']);
        self::assertResponseStatusCodeSame(400);
    }
}
