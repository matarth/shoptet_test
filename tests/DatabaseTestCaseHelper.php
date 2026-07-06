<?php

declare(strict_types=1);

namespace App\Tests;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\ConsoleOutput;
use Symfony\Component\HttpKernel\KernelInterface;

class DatabaseTestCaseHelper
{
    public static bool $isDatabasePrepared = false;

    public static function prepareDatabaseIfNotPrepared(KernelInterface $kernel): void
    {
        if (!self::$isDatabasePrepared) {
            self::prepareDatabase($kernel);
            self::$isDatabasePrepared = true;
        }
    }

    public static function prepareDatabase(KernelInterface $kernel): void
    {
        $commandInputs = [
            [
                'command' => 'doctrine:cache:clear-metadata',
            ],
            [
                'command' => 'doctrine:database:create',
                '--if-not-exists' => true,
            ],
            [
                'command' => 'doctrine:schema:update',
                '--force' => true,
                '--complete' => true,
            ],
        ];

        try {
            $application = new Application($kernel);
            $application->setAutoExit(false);
            $output = new ConsoleOutput();

            foreach ($commandInputs as $input) {
                $command = $application->find($input['command']);

                $arrayInput = new ArrayInput($input);
                $arrayInput->setInteractive(false);

                $command->run($arrayInput, $output);

                /** @var EntityManagerInterface $doctrine */
                $doctrine = $kernel->getContainer()->get('doctrine');

                $connection = $doctrine->getConnection();

                if ($connection->isConnected()) {
                    $connection->close();
                }
            }
        } catch (\Exception $e) {
            \dd($e);
        }
    }
}
