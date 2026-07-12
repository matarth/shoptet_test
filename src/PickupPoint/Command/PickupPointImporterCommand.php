<?php

declare(strict_types=1);

namespace App\PickupPoint\Command;

use App\PickupPoint\Enum\PickupPointCarrierEnum;
use App\PickupPoint\Exception\PickupPointException;
use App\PickupPoint\Import\PickupPointDataProviderInterface;
use App\PickupPoint\Import\Service\ImportService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Lock\LockFactory;

#[AsCommand(name: 'app:pickup-point:import')]
final class PickupPointImporterCommand extends Command
{
    public const LOCK_NAME = 'pickup-point-import';

    /**
     * @param iterable<PickupPointDataProviderInterface> $dataProviders
     */
    public function __construct(
        private readonly iterable $dataProviders,
        private readonly ImportService $importService,
        private readonly LockFactory $lockFactory,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $lock = $this->lockFactory->createLock(self::LOCK_NAME);

        if (!$lock->acquire()) {
            $output->writeln('<error>Pickup point import is already running.</error>');

            return Command::FAILURE;
        }

        try {
            $output->writeln('Pickup point import started.');

            foreach (PickupPointCarrierEnum::cases() as $carrier) {
                $output->writeln(sprintf('Importing pickup points for carrier "%s".', $carrier->value));

                $dataProvider = $this->findDataProvider($carrier);

                if (null === $dataProvider) {
                    throw PickupPointException::byMissingDataProvider($carrier);
                }

                $this->importService->import($dataProvider->getData());

                $output->writeln(sprintf('Pickup points for carrier "%s" imported.', $carrier->value));
            }

            $output->writeln('Pickup point import finished.');

            return Command::SUCCESS;
        } finally {
            $lock->release();
        }
    }

    private function findDataProvider(PickupPointCarrierEnum $carrier): ?PickupPointDataProviderInterface
    {
        foreach ($this->dataProviders as $dataProvider) {
            if ($dataProvider->supports($carrier)) {
                return $dataProvider;
            }
        }

        return null;
    }
}
